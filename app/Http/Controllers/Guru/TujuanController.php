<?php

namespace App\Http\Controllers\Guru;

use App\Actions\Tujuan\BatchSimpanTujuanAction;
use App\Actions\Tujuan\DuplikasiTujuanAction;
use App\Actions\Tujuan\GenerasiAlutDariTpAction;
use App\Actions\Tujuan\GenerasiKktpAction;
use App\Actions\Tujuan\GenerasiTpDariCpAction;
use App\Actions\Tujuan\HapusTujuanAction;
use App\Actions\Tujuan\ImporTujuanCsvAction;
use App\Actions\Tujuan\SalinTujuanAction;
use App\Actions\Tujuan\SimpanTujuanAction;
use App\Actions\Tujuan\StatusTujuanAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\DocumentPdfService;
use App\Services\PenugasanGuruService;
use App\Services\TujuanGuruService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Tujuan Pembelajaran per guru — port CI4 Controllers/Guru/Tujuan.php.
 *
 * Versi awal port ini memperlakukan `capaian_pembelajaran` sebagai daftar global: setiap
 * guru melihat (dan lewat `destroy` dapat menghapus) TP guru lain, hanya ada store/destroy,
 * dan field Kurikulum Merdeka (kode CP, elemen, tiga ranah, level kognitif, KKTP, status
 * aktif) tidak pernah dibaca. Kini satu guru bekerja di lingkup barisnya sendiri dan
 * seluruh aksi CI4 punya padanannya.
 */
class TujuanController extends Controller
{
    private const TINGKAT = ['7', '8', '9', '10', '11', '12', '13'];
    private const TINGKAT_SMA = ['10', '11', '12'];
    private const TINGKAT_SMP = ['7', '8', '9'];

    public function __construct(
        private TujuanGuruService $tujuan,
        private PenugasanGuruService $penugasan,
        private SimpanTujuanAction $simpan,
        private HapusTujuanAction $hapus,
        private StatusTujuanAction $status,
        private DuplikasiTujuanAction $duplikasi,
        private SalinTujuanAction $salin,
        private BatchSimpanTujuanAction $batch,
        private ImporTujuanCsvAction $impor,
        private GenerasiKktpAction $kktp,
        private GenerasiTpDariCpAction $generateTp,
        private GenerasiAlutDariTpAction $generateAlut
    ) {}

    public function index(Request $request): View
    {
        [$guru, $bebas, $idGuruDiabaikan] = $this->guruTerpilih($request);

        $filter = $this->filter($request);

        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $activeSemester = AcademicSemester::query()->where('is_active', true)->first();

        $subjects = Subject::query()->orderBy('name')->get();

        // Guru hanya memilih mapel yang diampukan (assignments.mapel_kelas via
        // Teacher::mapelDiampuIds()); admin/panitia tetap melihat seluruh mapel.
        // Catatan: sumber penugasan modul TP adalah tabel `assignments`, bukan
        // question_banks/kartu_soal seperti PenugasanGuruService (yang dipakai
        // modul Nilai). TP adalah perencanaan mengajar, jai assignments lebih tepat.
        if (! $bebas && $guru !== null) {
            $subjects = $subjects->whereIn('id', $guru->mapelDiampuIds())->values();
        }

        // Seluruh filter (semester/mapel/tingkat/status/pencarian) dijalankan di
        // query oleh TujuanGuruService::daftar() — aturan filter hanya punya satu
        // sumber, tidak lagi ditulis ulang di koleksi.
        // Pencarian langsung (live search), pengurutan, dan paginasi tetap di
        // sisi klien; paginasi server 25/halaman dahulu membuat baris ke-26 dst.
        // tidak pernah tampil sekaligus dan bertabrakan dengan paginasi klien.
        $tujuanList = $guru === null
            ? collect()
            : $this->tujuan->daftar($guru, $filter)->get()
                // Diurutkan per kelas (tingkat) lalu mapel lalu fase lalu kode
                // supaya tabel bisa dikelompokkan per kelas; TP tanpa tingkat
                // selalu di akhir. sortBy stabil — kriteria prioritas terendah
                // ditulis dulu.
                ->sortBy(fn ($tp) => (string) ($tp->kode ?? ''))
                ->sortBy(fn ($tp) => (string) ($tp->fase ?? ''))
                ->sortBy(fn ($tp) => (string) ($tp->subject?->name ?? ''))
                ->sortBy(fn ($tp) => ($tp->tingkat !== null && $tp->tingkat !== '') ? (int) $tp->tingkat : 999)
                ->values();

        // Statistik per mapel dihitung dengan satu query agregat ringan dalam
        // scope semester yang sama dengan daftar — jadi angka chip "Ringkasan"
        // konsisten dengan apa yang sedang dilihat. Filter lain (mapel/tingkat/
        // status/pencarian) sengaja tidak ikut: strip ini navigator antar-mapel.
        $stats = [];
        if ($guru !== null) {
            $semester = (string) ($filter['semester'] ?? '');
            $counts = CapaianPembelajaran::query()
                ->where('teacher_id', $guru->id)
                ->when($semester !== '' && $semester !== 'all',
                    fn ($q) => $q->where('academic_semester_id', (int) $semester))
                ->groupBy('mapel_id')
                ->selectRaw('mapel_id, COUNT(*) AS total')
                ->pluck('total', 'mapel_id');
            $namaMapel = $subjects->mapWithKeys(fn ($s) => [$s->id => $s->name]);
            foreach ($counts as $mid => $total) {
                $mid = (int) $mid;
                $stats[$mid] = ['nama' => $namaMapel[$mid] ?? 'Umum', 'count' => (int) $total];
            }
            ksort($stats);
        }

        return view('guru.tujuan.index', [
            'tujuanList' => $tujuanList,
            'stats' => $stats,
            'subjects' => $subjects,
            'semesters' => AcademicSemester::query()->orderByDesc('id')->get(),
            'gurus' => $bebas ? Teacher::query()->orderBy('name')->get() : collect(),
            'idGuruSelected' => (int) ($guru?->id ?? 0),
            'isAdmin' => $request->user()?->role === 'admin',
            'isPanitia' => $request->user()?->role === 'panitia',
            'peringatanGuru' => $idGuruDiabaikan
                ? 'Parameter id_guru diabaikan — Anda hanya dapat mengelola Tujuan Pembelajaran milik sendiri.'
                : null,
            'periode' => $this->tujuan->periode(),
            'activeYear' => $activeYear,
            'activeSemester' => $activeSemester,
            'tingkatList' => $this->tingkatList(),
            'levels' => CapaianPembelajaran::LEVEL_KOGNITIF,
            'judul' => 'Tujuan Pembelajaran',
        ]);
    }

    /**
     * Daftar tingkat kelas menyesuaikan pengaturan jenjang sekolah di `/cbt/admin/setting`.
     */
    private function tingkatList(): array
    {
        $jenjang = strtoupper(trim((string) AppSetting::instance()->jenjang));

        if (in_array($jenjang, ['SMA', 'SMK', 'MA'], true)) {
            return self::TINGKAT_SMA;
        }

        if ($jenjang === 'SMP') {
            return self::TINGKAT_SMP;
        }

        return self::TINGKAT;
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->filled('id_tujuan')) {
            return $this->update($request, (int) $request->input('id_tujuan'));
        }

        $input = $this->validasiTujuan($request);

        // Validasi KKO vs level kognitif (warning, tidak memblokir).
        // Field rumusan TP di model adalah `deskripsi` (bukan `tujuan`); sebelumnya
        // pengecekan membaca $input['tujuan'] yang tidak pernah ada setelah validate(),
        // sehingga level_warning tidak pernah terisi.
        $levelWarning = null;
        if (! empty($input['deskripsi']) && ! empty($input['level_kognitif'])) {
            $detected = \App\Models\CapaianPembelajaran::deteksiLevelKognitif((string) $input['deskripsi']);
            if ($detected !== strtoupper(trim((string) $input['level_kognitif']))) {
                $levelWarning = "Level kognitif yang dipilih ({$input['level_kognitif']}) tidak sesuai dengan KKO (terdeteksi {$detected}).";
            }
        }

        return $this->jalankan(function () use ($request, $input, $levelWarning) {
            $guru = $this->guruTulis($request);
            $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);

            return [
                'message' => 'Berhasil disimpan',
                'data' => $this->simpan->execute($guru, $input)->load('subject'),
                'level_warning' => $levelWarning,
            ];
        });
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $input = $this->validasiTujuan($request);

        $levelWarning = null;
        if (! empty($input['deskripsi']) && ! empty($input['level_kognitif'])) {
            $detected = \App\Models\CapaianPembelajaran::deteksiLevelKognitif((string) $input['deskripsi']);
            if ($detected !== strtoupper(trim((string) $input['level_kognitif']))) {
                $levelWarning = "Level kognitif yang dipilih ({$input['level_kognitif']}) tidak sesuai dengan KKO (terdeteksi {$detected}).";
            }
        }

        return $this->jalankan(function () use ($request, $input, $id, $levelWarning) {
            $guru = $this->guruTulis($request);
            $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);

            return [
                'message' => 'Berhasil diperbarui',
                'data' => $this->simpan->execute($guru, $input, $id)->load('subject'),
                'level_warning' => $levelWarning,
            ];
        });
    }

    public function destroy(Request $request, ?int $id = null): JsonResponse
    {
        $id = $id ?? (int) ($request->input('id') ?? 0);
        if ($id <= 0 && $request->has('ids')) {
            return $this->bulkDestroy($request);
        }

        return $this->jalankan(function () use ($request, $id) {
            $hasil = $this->hapus->execute($this->guruTulis($request), [$id]);

            return ['message' => $hasil['message'], 'deleted' => $hasil['deleted']];
        });
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $ids = $this->validasiIds($request);

        return $this->jalankan(fn () => $this->hapus->execute($this->guruTulis($request), $ids));
    }

    public function toggleStatus(Request $request, ?int $id = null): JsonResponse
    {
        $id = $id ?? (int) ($request->input('id') ?? 0);
        $statusVal = $request->input('status');
        $aktif = in_array($statusVal, ['aktif', true, 1, '1'], true);

        return $this->jalankan(fn () => $this->status->execute($this->guruTulis($request), [$id], $aktif));
    }

    public function bulkToggleStatus(Request $request): JsonResponse
    {
        $ids = $this->validasiIds($request);
        $statusVal = $request->input('status');
        $aktif = in_array($statusVal, ['aktif', true, 1, '1'], true);

        return $this->jalankan(fn () => $this->status->execute($this->guruTulis($request), $ids, $aktif));
    }

    /**
     * Setujui TP berstatus draft — prasyarat ALUT & ekspor resmi.
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        return $this->jalankan(function () use ($request, $id) {
            $guru = $this->guruTulis($request);
            $tp = CapaianPembelajaran::query()
                ->where('id', $id)
                ->where('teacher_id', $guru->id)
                ->firstOrFail();
            $tp->update(['status' => 'approved']);

            return ['message' => 'TP disetujui.', 'id' => $tp->id];
        });
    }

    public function duplicate(Request $request, ?int $id = null): JsonResponse
    {
        $id = $id ?? (int) ($request->input('id') ?? 0);

        return $this->jalankan(function () use ($request, $id) {
            $baru = $this->duplikasi->execute($this->guruTulis($request), $id);

            return ['message' => 'Berhasil menduplikasi TP', 'id' => $baru->id];
        });
    }

    public function salinSemester(Request $request): JsonResponse
    {
        if (!$request->has('mapel_id') && $request->has('id_mapel')) {
            $request->merge(['mapel_id' => $request->input('id_mapel')]);
        }
        if (!$request->has('semester_asal') && $request->has('id_smt_source')) {
            $request->merge(['semester_asal' => $request->input('id_smt_source')]);
        }

        $input = $request->validate([
            'mapel_id' => ['required', 'integer'],
            'semester_asal' => ['required', 'integer'],
        ]);

        return $this->jalankan(function () use ($request, $input) {
            $guru = $this->guruTulis($request);
            $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);

            return $this->salin->execute(
                $guru,
                (int) $input['mapel_id'],
                (int) $input['semester_asal']
            );
        });
    }

    public function batchStore(Request $request): JsonResponse
    {
        // Semua kolom yang dibaca BatchSimpanTujuanAction/AksiTujuan::kolom harus lolos
        // validate(); Laravel membuang kunci yang tidak dideklarasikan di sini, yang
        // dulu membuat academic_semester_id/tingkat/fase baris batch hilang diam-diam
        // dan batch mendarat di periode aktif.
        $input = $request->validate([
            'data' => ['required', 'array'],
            'data.*.mapel_id' => ['required', 'integer'],
            'data.*.deskripsi' => ['required', 'string'],
            'data.*.tujuan' => ['nullable', 'string'],
            'data.*.academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            'data.*.tingkat' => ['nullable', 'integer', 'between:1,99'],
            'data.*.fase' => ['nullable', 'string', 'max:5'],
            'data.*.kode' => ['nullable', 'string', 'max:20'],
            'data.*.kode_cp' => ['nullable', 'string', 'max:30'],
            'data.*.elemen_cp' => ['nullable', 'string', 'max:255'],
            'data.*.level_kognitif' => ['nullable', 'string', 'max:20'],
            'data.*.materi_pokok' => ['nullable', 'string', 'max:255'],
            'data.*.kriteria_ketercapaian' => ['nullable', 'string'],
            'data.*.tp_sikap' => ['nullable', 'string'],
            'data.*.tp_keterampilan' => ['nullable', 'string'],
            'data.*.is_active' => ['nullable', 'boolean'],
            'data.*.status' => ['nullable', 'string', Rule::in(['draft', 'approved'])],
            'skip_duplicates' => ['nullable', 'boolean'],
            'replace' => ['nullable', 'boolean'],
        ]);

        return $this->jalankan(function () use ($request, $input) {
            $guru = $this->guruTulis($request);

            foreach ($input['data'] as $baris) {
                $this->pastikanMapelDiampu($request, $guru, (int) ($baris['mapel_id'] ?? 0));
            }

            return $this->batch->execute(
                $guru,
                $input['data'],
                filter_var($input['skip_duplicates'] ?? true, FILTER_VALIDATE_BOOLEAN),
                filter_var($input['replace'] ?? false, FILTER_VALIDATE_BOOLEAN)
            );
        });
    }

    public function nextKode(Request $request): JsonResponse
    {
        if (!$request->has('mapel_id') && $request->has('id_mapel')) {
            $request->merge(['mapel_id' => $request->input('id_mapel')]);
        }

        $input = $request->validate([
            'mapel_id' => ['required', 'integer'],
            'tingkat' => ['nullable', 'integer', 'between:1,99'],
            'semester_id' => ['nullable', 'integer'],
        ]);

        try {
            $guru = $this->guruTulis($request);
            $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'status' => false, 'kode' => '', 'message' => $e->getMessage()], 422);
        }

        $semester = (int) ($input['semester_id'] ?? 0) ?: $this->tujuan->periode()['semester'];

        return response()->json([
            'success' => true,
            'status' => true,
            'kode' => $this->tujuan->kodeBerikut($guru, (int) $input['mapel_id'], $semester, (int) ($input['tingkat'] ?? 0)),
        ]);
    }

    /**
     * Master CP (baris tanpa teacher_id) untuk dropdown kode CP — padanan getCpByMapel().
     */
    public function cpOpsi(Request $request): JsonResponse
    {
        $input = $request->validate([
            'mapel_id' => ['nullable', 'integer'],
            'fase' => ['nullable', 'string', 'max:5'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->tujuan->opsiCp(
                isset($input['mapel_id']) ? (int) $input['mapel_id'] : null,
                $input['fase'] ?? null
            )->get(['id', 'kode', 'deskripsi', 'tingkat', 'fase', 'elemen_cp']),
        ]);
    }

    /**
     * Generate KKTP dengan Gemini. CI4 menutup generator TP massal (modul Perangkat dihapus),
     * jadi hanya KKTP satu TP yang tetap hidup.
     */
    public function generateKktp(Request $request): JsonResponse
    {
        $input = $request->validate([
            'deskripsi' => ['required', 'string'],
            'level_kognitif' => ['nullable', 'string', 'max:5'],
            'materi_pokok' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->jalankan(fn () => [
            'kktp' => $this->kktp->execute(
                $this->guruTulis($request),
                $request->user(),
                $input['deskripsi'],
                (string) ($input['level_kognitif'] ?? ''),
                (string) ($input['materi_pokok'] ?? '')
            ),
        ]);
    }

    /**
     * Generate TP dari Capaian Pembelajaran (CP 046 / Kepka BSKAP No. 046/H/KR/2025) via Gemini AI.
     * Cukup memilih Mata Pelajaran dan Fase (atau Tingkat); teks CP/Elemen bersifat opsional.
     */
    public function generateTpFromCp(Request $request): JsonResponse
    {
        $input = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'cp' => ['nullable', 'string', 'max:4000'],
            'elemen_cp' => ['nullable', 'string', 'max:255'],
            'kode_cp' => ['nullable', 'string', 'max:100'],
            'tingkat' => ['nullable', 'string', 'max:5'],
            'fase' => ['nullable', 'string', 'max:10'],
            // Jumlah TP tidak dibatasi; `jumlah` hanya permintaan opsional dari guru.
            'jumlah' => ['nullable', 'integer', 'min:1'],
            'sertakan_kktp' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $cpText = trim((string) ($input['cp'] ?? ''));
        $elemenCp = trim((string) ($input['elemen_cp'] ?? ''));
        $kodeCp = trim((string) ($input['kode_cp'] ?? ''));
        $tingkat = trim((string) ($input['tingkat'] ?? ''));
        $fase = strtoupper(trim((string) ($input['fase'] ?? '')))
            ?: (CapaianPembelajaran::faseDariTingkat($tingkat) ?? '');

        if ($fase === '' && $tingkat === '') {
            return response()->json([
                'success' => false,
                'message' => 'Pilih Fase atau Tingkat Kelas terlebih dahulu.',
            ], 422);
        }

        // Preview AI tidak menyimpan TP, jadi tidak wajib ada baris guru —
        // pembatasan mapel hanya ditegakkan untuk guru (non admin/panitia).
        $user = $request->user();
        if ($user !== null && ! $this->penugasan->bebas($user)) {
            $guru = Teacher::query()->where('user_id', $user->id)->first();

            try {
                $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);
            } catch (InvalidArgumentException $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
        }

        // 0 = AI bebas menentukan berapa TP yang dibutuhkan agar CP tercakup penuh;
        // guru memilih TP mana yang ingin disimpan dari pratinjau.
        $jumlah = (int) ($input['jumlah'] ?? 0);
        $sertakanKktp = (bool) ($input['sertakan_kktp'] ?? true);

        $mapel = Subject::find((int) $input['mapel_id']);
        $mapelNama = $mapel?->name ?? 'Umum';
        $prefixKode = $tingkat !== '' ? $tingkat : ($fase !== '' ? 'F'.$fase : 'TP');

        // Jika teks CP belum diisi manual, ambil referensi Master CP aktif dari database (bila tersedia)
        $masterCpKonteks = $cpText === '' ? $this->konteksCpMaster($mapel, $fase) : '';

        $faseDeskripsi = match ($fase) {
            'D' => 'Fase D (SMP/MTs Kelas VII–IX)',
            'E' => 'Fase E (SMA/MA/SMK Kelas X)',
            'F' => 'Fase F (SMA/MA/SMK Kelas XI–XII)',
            default => $fase !== '' ? "Fase {$fase}" : '-',
        };

        $sumberCp = $cpText !== ''
            ? $cpText
            : ($masterCpKonteks !== ''
                ? "Referensi Master CP Sekolah:\n{$masterCpKonteks}"
                : "Tidak ada teks CP manual. Gunakan pengetahuan resmi Anda atas Capaian Pembelajaran (CP 046 / Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025) untuk mata pelajaran {$mapelNama} pada {$faseDeskripsi} guna menyusun TP dari elemen-elemen esensialnya secara proporsional.");

        try {
            $hasil = $this->generateTp->execute($request->user(), [
                'mapel' => $mapelNama,
                'fase' => $faseDeskripsi,
                'tingkat' => $tingkat !== '' ? 'Kelas '.$tingkat : 'Umum',
                'kelas_list' => $tingkat !== '' ? 'Kelas '.$tingkat : 'Semua tingkat',
                'semester' => 0,
                'elemen_cp' => $elemenCp,
                'kode_cp' => $kodeCp,
                'jumlah' => $jumlah,
                'sertakan_kktp' => $sertakanKktp,
                'catatan' => (string) ($input['catatan'] ?? ''),
                'prefix_kode' => $prefixKode,
                'sumber_cp' => $sumberCp,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gemini generateTpFromCp failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi layanan Gemini AI. Silakan coba lagi.',
            ], 422);
        }

        $preview = $hasil['items'];

        if ($preview === []) {
            return response()->json([
                'success' => false,
                'message' => 'AI tidak mengembalikan rumusan TP yang valid. Coba perjelas teks CP atau elemen.'
                    .($hasil['catatan'] !== '' ? ' Catatan AI: '.$hasil['catatan'] : ''),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $preview,
            'fase' => $fase,
            'cakupan_cp' => $hasil['cakupan_cp'],
            'catatan' => $hasil['catatan'],
            // true = JSON AI terpotong (MAX_TOKENS) lalu TP disusun per elemen CP.
            'terpotong' => (bool) ($hasil['terpotong'] ?? false),
            'pecah_elemen' => (int) ($hasil['pecah_elemen'] ?? 0),
            'cp_ref' => GenerasiTpDariCpAction::RUJUKAN_CP,
            'ai_used' => true,
        ]);
    }

    /**
     * Susun ulang satu TP hasil generate sesuai instruksi guru — padanan fitur
     * "regenerate per baris". Memakai kaidah & teks CP yang sama dengan generate massal.
     */
    public function regenerateTp(Request $request): JsonResponse
    {
        $input = $request->validate([
            'tujuan' => ['required', 'string', 'max:2000'],
            'instruksi' => ['required', 'string', 'max:500'],
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'cp' => ['nullable', 'string', 'max:4000'],
            'elemen_cp' => ['nullable', 'string', 'max:255'],
            'kode_cp' => ['nullable', 'string', 'max:100'],
            'tingkat' => ['nullable', 'string', 'max:5'],
            'fase' => ['nullable', 'string', 'max:10'],
        ]);

        $tingkat = trim((string) ($input['tingkat'] ?? ''));
        $fase = strtoupper(trim((string) ($input['fase'] ?? '')))
            ?: (CapaianPembelajaran::faseDariTingkat($tingkat) ?? '');

        $user = $request->user();
        if ($user !== null && ! $this->penugasan->bebas($user)) {
            $guru = Teacher::query()->where('user_id', $user->id)->first();

            try {
                $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);
            } catch (InvalidArgumentException $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
        }

        $mapel = Subject::find((int) $input['mapel_id']);
        $mapelNama = $mapel?->name ?? 'Umum';
        $prefixKode = $tingkat !== '' ? $tingkat : ($fase !== '' ? 'F'.$fase : 'TP');
        $cpText = trim((string) ($input['cp'] ?? ''));

        $sumberCp = $cpText !== ''
            ? $cpText
            : ($this->konteksCpMaster($mapel, $fase) ?: 'Gunakan pengetahuan resmi CP 046 untuk '.$mapelNama);

        try {
            $item = $this->generateTp->regenerate($user, [
                'mapel' => $mapelNama,
                'fase' => $fase !== '' ? 'Fase '.$fase : '-',
                'elemen_cp' => trim((string) ($input['elemen_cp'] ?? '')),
                'kode_cp' => trim((string) ($input['kode_cp'] ?? '')),
                'prefix_kode' => $prefixKode,
                'sumber_cp' => $sumberCp,
                'tujuan' => (string) $input['tujuan'],
                'instruksi' => (string) $input['instruksi'],
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gemini regenerateTp failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi layanan Gemini AI. Silakan coba lagi.',
            ], 422);
        }

        if ($item === []) {
            return response()->json([
                'success' => false,
                'message' => 'AI tidak mengembalikan TP yang valid untuk instruksi tersebut.',
            ], 422);
        }

        return response()->json(['success' => true, 'data' => $item]);
    }

    /**
     * Susun ALUT/ATP dari TP yang sudah ada — AI hanya mengurutkan dan mengalokasikan
     * JP per semester, tidak menulis ulang rumusan TP.
     */
    public function generateAlut(Request $request): JsonResponse
    {
        $input = $request->validate([
            'tp_ids' => ['required', 'array', 'min:2', 'max:60'],
            'tp_ids.*' => ['integer', 'exists:capaian_pembelajaran,id'],
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'jp_total' => ['required', 'integer', 'min:2', 'max:60'],
            'tingkat' => ['nullable', 'string', 'max:5'],
            'fase' => ['nullable', 'string', 'max:10'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();
        if ($user === null) {
            return response()->json(['success' => false, 'message' => 'Harus login.'], 403);
        }

        $guru = $this->guruTulis($request);

        if (! $this->penugasan->bebas($user)) {
            try {
                $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);
            } catch (InvalidArgumentException $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
        }

        $tingkat = trim((string) ($input['tingkat'] ?? ''));
        $fase = strtoupper(trim((string) ($input['fase'] ?? '')))
            ?: (CapaianPembelajaran::faseDariTingkat($tingkat) ?? '');

        $baris = CapaianPembelajaran::query()
            ->whereIn('id', $input['tp_ids'])
            ->where('teacher_id', $guru->id)
            ->where('mapel_id', (int) $input['mapel_id'])
            ->get()
            ->keyBy('id');

        // Semua TP terpilih harus milik guru ini pada mapel ini — tolak bila ada yang tidak cocok.
        $tpList = [];
        foreach ($input['tp_ids'] as $id) {
            $tp = $baris->get((int) $id);
            if ($tp === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sebagian TP terpilih bukan milik guru/mapel ini atau sudah tidak ada.',
                ], 422);
            }
            $tpList[] = [
                'id' => $tp->id,
                'kode' => trim((string) $tp->kode) !== '' ? $tp->kode : 'TP-'.$tp->id,
                'tujuan' => trim((string) $tp->deskripsi),
                'level_kognitif' => $tp->level_kognitif,
                'elemen_cp' => $tp->elemen_cp,
            ];
        }

        // ALUT hanya boleh disusun dari TP yang sudah disetujui guru.
        $jumlahDraft = $baris->only($input['tp_ids'])->where('status', 'draft')->count();
        if ($jumlahDraft > 0) {
            return response()->json([
                'success' => false,
                'message' => $jumlahDraft.' TP masih berstatus Draf. Setujui dulu sebelum menyusun ALUT.',
            ], 422);
        }

        $mapel = Subject::find((int) $input['mapel_id']);

        try {
            $hasil = $this->generateAlut->execute($user, [
                'mapel' => $mapel?->name ?? 'Umum',
                'fase' => $fase !== '' ? 'Fase '.$fase : '-',
                'jp_total' => (int) $input['jp_total'],
                'tp' => $tpList,
                'catatan' => trim((string) ($input['catatan'] ?? '')),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gemini generateAlut failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi layanan Gemini AI. Silakan coba lagi.',
            ], 422);
        }

        if ($hasil['alur'] === []) {
            return response()->json([
                'success' => false,
                'message' => 'AI tidak mengembalikan ALUT yang valid.',
            ], 422);
        }

        // Lampirkan rumusan TP agar pratinjau menampilkan konteks, bukan kode saja.
        // tp_id hanya diisi bila kode unik dalam daftar — kode boleh sama antar
        // semester, jadi kode ganda dibiarkan kosong dan applyAlut mencocokkan ulang.
        $tujuanByKode = [];
        $kodeCount = [];
        $tpIdByKode = [];
        foreach ($tpList as $tp) {
            $tujuanByKode[$tp['kode']] = $tp['tujuan'];
            $kodeCount[$tp['kode']] = ($kodeCount[$tp['kode']] ?? 0) + 1;
            $tpIdByKode[$tp['kode']] = $tp['id'];
        }
        foreach ($hasil['alur'] as &$sem) {
            foreach ($sem['items'] as &$it) {
                $it['tujuan'] = $tujuanByKode[$it['kode']] ?? '';
                $it['tp_id'] = ($kodeCount[$it['kode']] ?? 0) === 1 ? $tpIdByKode[$it['kode']] : null;
            }
            unset($it);
        }
        unset($sem);

        return response()->json(['success' => true, 'data' => $hasil]);
    }

    /**
     * Terapkan hasil ALUT ke baris TP: mengisi `urutan`, `jp`, dan memindahkan
     * `academic_semester_id` ke semester Ganjil/Genap yang sesuai dalam tahun
     * ajaran yang sama. Baris TP tidak diubah rumusannya.
     */
    public function applyAlut(Request $request): JsonResponse
    {
        $input = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'alur' => ['required', 'array', 'min:1'],
            'alur.*.semester' => ['nullable', 'string', 'max:30'],
            'alur.*.items' => ['required', 'array', 'min:1'],
            'alur.*.items.*.tp_id' => ['nullable', 'integer'],
            'alur.*.items.*.kode' => ['nullable', 'string', 'max:50'],
            'alur.*.items.*.jp' => ['required', 'integer', 'min:1', 'max:20'],
            'alur.*.items.*.urutan' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        if ($user === null) {
            return response()->json(['success' => false, 'message' => 'Harus login.'], 403);
        }

        try {
            $guru = $this->guruTulis($request);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        if (! $this->penugasan->bebas($user)) {
            try {
                $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);
            } catch (InvalidArgumentException $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
        }

        $mapelId = (int) $input['mapel_id'];
        $updated = 0;
        $dilewati = [];

        // Kumpulan TP guru pada mapel ini untuk pencocokan by-kode saat tp_id kosong.
        $kandidat = CapaianPembelajaran::query()
            ->where('teacher_id', $guru->id)
            ->where('mapel_id', $mapelId)
            ->where('status', 'approved')
            ->get();
        $perKode = $kandidat->groupBy(fn ($tp) => (string) $tp->kode);

        foreach ($input['alur'] as $semester) {
            $label = strtolower(trim((string) ($semester['semester'] ?? '')));
            $labelSemester = in_array($label, ['ganjil', 'genap'], true) ? $label : null;

            foreach ($semester['items'] as $it) {
                $tp = null;
                $tpId = (int) ($it['tp_id'] ?? 0);
                if ($tpId > 0) {
                    $tp = $kandidat->firstWhere('id', $tpId);
                }
                if ($tp === null) {
                    $kode = trim((string) ($it['kode'] ?? ''));
                    $cocok = $kode !== '' ? ($perKode->get($kode) ?? collect()) : collect();
                    // Kode boleh sama antar semester — hanya terapkan bila tepat satu.
                    $tp = $cocok->count() === 1 ? $cocok->first() : null;
                }
                if ($tp === null) {
                    $dilewati[] = $it['kode'] ?? ('#'.$tpId);
                    continue;
                }

                $data = [
                    'urutan' => max(1, (int) ($it['urutan'] ?? 1)),
                    'jp' => max(1, (int) $it['jp']),
                ];

                // Pindahkan ke semester Ganjil/Genap dalam tahun ajaran yang sama.
                if ($labelSemester !== null) {
                    $target = AcademicSemester::query()
                        ->where('academic_year_id', $tp->academic_year_id)
                        ->whereRaw('LOWER(semester) = ?', [$labelSemester])
                        ->first();
                    if ($target !== null) {
                        $data['academic_semester_id'] = $target->id;
                    }
                    // Semester Ganjil/Genap tidak ditemukan → urutan & JP tetap
                    // diisi, hanya periode TP tidak dipindah.
                }

                $tp->update($data);
                $updated++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => $updated.' TP diperbarui'.($dilewati !== [] ? ', '.count($dilewati).' dilewati' : '').'.',
            'data' => ['updated' => $updated, 'dilewati' => $dilewati],
        ]);
    }

    /**
     * Ringkasan master CP aktif untuk mapel+fase — dipakai bersama generate massal
     * dan regenerate agar keduanya melihat sumber CP yang sama.
     */
    private function konteksCpMaster(?Subject $mapel, string $fase): string
    {
        if (! $mapel) {
            return '';
        }

        $rows = CapaianPembelajaran::master()
            ->where('mapel_id', $mapel->id)
            ->where('is_active', true)
            ->when($fase !== '', fn ($q) => $q->where('fase', $fase))
            ->limit(6)
            ->get(['kode', 'elemen_cp', 'deskripsi']);

        if ($rows->isEmpty()) {
            return '';
        }

        return $rows->map(function ($row) {
            $prefix = trim(($row->kode ? "[{$row->kode}] " : '').($row->elemen_cp ? "Elemen {$row->elemen_cp}: " : ''));

            return '- '.$prefix.trim((string) $row->deskripsi);
        })->implode("\n");
    }

    /**
     * Unduh template Excel (.xlsx) untuk impor Tujuan Pembelajaran.
     */
    public function template(): Response|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $baris = [
            ['Kode TP', 'Rumusan TP (diawali KKO + materi jelas)*', 'Tingkat Kelas (10-12)'],
            ['10.1', 'Menganalisis struktur teks eksplanasi dan menentukan hubungan kausalitas antar paragraf melalui diskusi kelompok', '10'],
        ];

        return app(\App\Services\Document\OfficeExportService::class)->xlsx(
            $baris[0],
            array_slice($baris, 1),
            'Template_Import_Tujuan_Pembelajaran.xlsx',
            'Template Import Tujuan Pembelajaran'
        );
    }

    public function imporBerkas(Request $request): JsonResponse
    {
        $input = $request->validate([
            'mapel_id' => ['required', 'integer'],
            'file_csv' => ['required', 'file', 'max:'.(int) (config('cbt.import.max_upload_bytes') / 1024), 'mimes:csv,txt,xlsx,xls'],
        ]);

        return $this->jalankan(function () use ($request, $input) {
            $guru = $this->guruTulis($request);
            $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);
            $file = $input['file_csv'];
            $ext = strtolower($file->getClientOriginalExtension());

            if (in_array($ext, ['xlsx', 'xls'], true)) {
                // Ubah baris spreadsheet menjadi CSV string agar aksi impor
                // yang sama tetap dipakai tanpa duplikasi logika.
                $rows = app(\App\Services\TabularFileParser::class)->rows($file);
                $handle = fopen('php://temp', 'r+');
                foreach ($rows as $row) {
                    fputcsv($handle, $row);
                }
                rewind($handle);
                $isi = (string) stream_get_contents($handle);
                fclose($handle);
            } else {
                $isi = (string) file_get_contents($file->getRealPath());
            }

            return $this->impor->execute($guru, (int) $input['mapel_id'], $isi);
        });
    }

    public function ekspor(Request $request): Response|View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        if ($request->input('format') === 'pdf') {
            return $this->exportPdf($request);
        }

        [$guru] = $this->guruTerpilih($request);

        if ($guru === null) {
            abort(404, 'Guru belum dipilih');
        }

        $baris = [['No', 'Mata Pelajaran', 'Kelas', 'Kode TP', 'Rumusan TP', 'Level', 'Kode CP', 'Status']];

        foreach ($this->tujuan->daftar($guru, $this->filter($request))->where('status', 'approved')->get() as $idx => $tp) {
            $baris[] = [
                $idx + 1,
                $tp->subject?->name ?? '',
                $tp->tingkat ?: '-',
                $tp->kode ?? '',
                $tp->deskripsi,
                $tp->level_kognitif ?? '',
                $tp->kode_cp ?? '',
                $tp->is_active ? 'Aktif' : 'Nonaktif',
            ];
        }

        // Unduhan selalu Excel (.xlsx); format=pdf tetap ke halaman cetak browser.
        $head = array_shift($baris);

        return app(\App\Services\Document\OfficeExportService::class)
            ->xlsx($head, $baris, 'tujuan-pembelajaran.xlsx', 'Tujuan Pembelajaran');
    }

    public function exportPdf(Request $request): View|Response
    {
        [$guru] = $this->guruTerpilih($request);
        if ($guru === null) {
            abort(404, 'Guru belum dipilih');
        }

        $filter = $this->filter($request);
        $list = $this->tujuan->daftar($guru, $filter)->where('status', 'approved')->with('subject')->get();
        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $activeSemester = AcademicSemester::query()->where('is_active', true)->first();

        $mapelId = $request->input('mapel_id') ?: $request->input('mapel');
        $mapelNama = 'Semua Mata Pelajaran';
        if ($mapelId) {
            $subj = Subject::find($mapelId);
            $mapelNama = $subj?->name ?? 'Mata Pelajaran';
        }

        $sekolah = \App\Models\AppSetting::instance();

        $view = view('guru.tujuan.export_pdf', [
            'list' => $list,
            'guru' => $guru,
            'mapel_nama' => $mapelNama,
            'tp' => $activeYear?->year ?? ($this->tujuan->periode()['tahun'] ?? '-'),
            'smt' => $activeSemester?->semester ?? ($this->tujuan->periode()['semester'] ?? '-'),
            'sekolah' => $sekolah,
        ]);

        // ?unduh=pdf menghasilkan berkas PDF sungguhan; tanpa itu halaman cetak
        // browser (tombol "Cetak / Simpan PDF") tetap seperti semula.
        if ($request->query('unduh') === 'pdf') {
            return app(DocumentPdfService::class)->download($view, 'tujuan-pembelajaran.pdf', 'landscape');
        }

        return $view;
    }

    /**
     * Dokumen ALUT/ATP: TP yang sudah dialokasikan JP & urutan (lewat alut-apply),
     * dikelompokkan per semester Ganjil/Genap. ?unduh=pdf menghasilkan PDF.
     */
    public function alutExport(Request $request): View|Response
    {
        [$guru] = $this->guruTerpilih($request);
        abort_if($guru === null, 404, 'Guru belum dipilih');

        $mapelId = (int) $request->input('mapel_id');
        if (! $this->penugasan->bebas($request->user()) && $mapelId > 0) {
            try {
                $this->pastikanMapelDiampu($request, $guru, $mapelId);
            } catch (InvalidArgumentException $e) {
                abort(422, $e->getMessage());
            }
        }
        $mapelNama = 'Semua Mata Pelajaran';
        if ($mapelId > 0) {
            $subj = Subject::find($mapelId);
            $mapelNama = $subj?->name ?? 'Mata Pelajaran';
        }

        $list = CapaianPembelajaran::query()
            ->with(['subject', 'academicSemester'])
            ->where('teacher_id', $guru->id)
            ->when($mapelId > 0, fn ($q) => $q->where('mapel_id', $mapelId))
            ->where('status', 'approved')
            ->whereNotNull('urutan')
            ->orderBy('mapel_id')
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();

        abort_if($list->isEmpty(), 404, 'Belum ada TP dengan alokasi ALUT. Susun ALUT lalu terapkan terlebih dahulu.');

        $sekolah = \App\Models\AppSetting::instance();
        $activeYear = AcademicYear::query()->where('is_active', true)->first();

        $view = view('guru.tujuan.alut_pdf', [
            'list' => $list,
            'guru' => $guru,
            'mapel_nama' => $mapelNama,
            'tp' => $activeYear?->year ?? ($this->tujuan->periode()['tahun'] ?? '-'),
            'sekolah' => $sekolah,
        ]);

        if ($request->query('unduh') === 'pdf') {
            return app(DocumentPdfService::class)->download($view, 'alut-tujuan-pembelajaran.pdf', 'landscape');
        }

        return $view;
    }

    /* ------------------------------------------------------------------
     | Internal
     ------------------------------------------------------------------ */

    /**
     * @return array{0: ?Teacher, 1: bool, 2: bool}
     *   [guru, bebas, idGuruDiabaikan] — elemen ketiga true bila guru biasa
     *   mengirim id_guru yang ditolak diam-diam.
     */
    private function guruTerpilih(Request $request): array
    {
        $user = $request->user();
        abort_if($user === null, 403, 'Harus login untuk membuka Tujuan Pembelajaran.');

        $bebas = $this->penugasan->bebas($user);
        $idGuru = (int) ($request->input('id_guru') ?? 0);

        if (! $bebas) {
            // Guru selalu memakai barisnya sendiri; id_guru dari klien diabaikan.
            $guru = Teacher::query()->where('user_id', $user->id)->first();

            return [$guru, false, $idGuru > 0];
        }

        if ($idGuru > 0) {
            $guru = Teacher::query()->find($idGuru);
            abort_if($guru === null, 404, 'Guru yang dipilih tidak ditemukan.');

            return [$guru, true, false];
        }

        // Admin/panitia tanpa id_guru eksplisit → guru=null agar view menampilkan
        // prompt "pilih guru". Sebelumnya jatuh ke record Teacher sendiri yang
        // bisa membingungkan admin (mengira melihat semua, padahal lihat TP sendiri).
        return [null, true, false];
    }

    /**
     * Aksi tulis butuh guru yang jelas: CI4 membalas "Silakan pilih Guru terlebih dahulu"
     * bila tidak ada. Admin boleh memilih guru mana pun, tetapi penulisannya tetap atas nama
     * guru itu — kepemilikan baris diperiksa di aksi, bukan di sini.
     */
    private function guruTulis(Request $request): Teacher
    {
        [$guru] = $this->guruTerpilih($request);

        if ($guru === null) {
            throw new InvalidArgumentException('Silakan pilih Guru terlebih dahulu');
        }

        return $guru;
    }

    /**
     * Guru dibatasi ke mapel yang diampukan; admin/panitia (bebas) tidak.
     * Berbeda dengan CI4 yang jatuh ke "semua mapel" saat penugasan kosong —
     * di sini guru tanpa penugasan tidak bisa memilih mapel sama sekali.
     */
    private function pastikanMapelDiampu(Request $request, ?Teacher $guru, int $mapelId): void
    {
        $user = $request->user();

        if ($user !== null && $this->penugasan->bebas($user)) {
            return;
        }

        if ($guru === null || ! in_array($mapelId, $guru->mapelDiampuIds(), true)) {
            throw new InvalidArgumentException('Anda hanya dapat memilih mata pelajaran yang diampukan.');
        }
    }

    /**
     * @return array{semester: string|null, mapel: string|null, tingkat: string|null, status: string|null, search: string|null}
     */
    private function filter(Request $request): array
    {
        return [
            // 'all' atau kosong = semua semester (opsi default "— Semua Semester —"
            // di view); nilai lain = id academic_semesters.
            'semester' => $request->input('semester'),
            'mapel' => $request->input('mapel_id') ?: $request->input('mapel'),
            'tingkat' => $request->input('tingkat'),
            'status' => $request->input('status'),
            'search' => $request->input('search'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiTujuan(Request $request): array
    {
        if (!$request->has('mapel_id') && $request->has('id_mapel')) {
            $request->merge(['mapel_id' => $request->input('id_mapel')]);
        }
        if (!$request->has('deskripsi') && $request->has('tujuan')) {
            $request->merge(['deskripsi' => $request->input('tujuan')]);
        }
        if (!$request->has('academic_semester_id') && $request->has('id_smt')) {
            $request->merge(['academic_semester_id' => $request->input('id_smt')]);
        }

        return $request->validate([
            'kode' => ['nullable', 'string', 'max:20'],
            'deskripsi' => ['required', 'string'],
            'tingkat' => ['nullable', 'integer', 'between:1,99'],
            'fase' => ['nullable', 'string', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            'kode_cp' => ['nullable', 'string', 'max:30'],
            'elemen_cp' => ['nullable', 'string', 'max:100'],
            'tp_sikap' => ['nullable', 'string', 'max:2000'],
            'tp_keterampilan' => ['nullable', 'string', 'max:2000'],
            'level_kognitif' => ['nullable', 'string', Rule::in(CapaianPembelajaran::LEVEL_KOGNITIF)],
            'materi_pokok' => ['nullable', 'string', 'max:255'],
            'kriteria_ketercapaian' => ['nullable', 'string', 'max:5000'],
            'id_guru' => ['nullable', 'integer'],
        ]);
    }

    /**
     * @return array<int, mixed>
     */
    private function validasiIds(Request $request): array
    {
        if ($request->has('ids')) {
            $input = $request->validate([
                'ids' => ['required', 'array', 'min:1'],
                'ids.*' => ['integer'],
            ]);

            return $input['ids'];
        }

        if ($request->has('id')) {
            $input = $request->validate([
                'id' => ['required', 'integer'],
            ]);

            return [(int) $input['id']];
        }

        $input = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        return $input['ids'];
    }

    private function jalankan(callable $aksi): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'status' => true] + $aksi());
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
