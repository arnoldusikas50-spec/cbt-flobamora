<?php

namespace App\Http\Controllers\Guru;

use App\Actions\Tujuan\BatchSimpanTujuanAction;
use App\Actions\Tujuan\DuplikasiTujuanAction;
use App\Actions\Tujuan\GenerasiKktpAction;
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
        private GenerasiKktpAction $kktp
    ) {}

    public function index(Request $request): View
    {
        [$guru, $bebas] = $this->guruTerpilih($request);

        $filter = $this->filter($request);

        // Seluruh baris terfilter dikirim ke view. Pencarian langsung (live search),
        // pengurutan, dan paginasi dijalankan di sisi klien; paginasi server 25/halaman
        // dahulu membuat baris ke-26 dst. tidak pernah tampil sekaligus bertabrakan
        // dengan paginasi klien (total "dari N" jadi menyesatkan).
        $tujuanList = $guru === null
            ? collect()
            : $this->tujuan->daftar($guru, $filter)->get();

        $stats = [];
        if ($guru !== null) {
            $allGuruTp = $this->tujuan->daftar($guru, [])->with('subject')->get();
            foreach ($allGuruTp as $tp) {
                $mid = $tp->mapel_id ?? 0;
                if (!isset($stats[$mid])) {
                    $stats[$mid] = ['nama' => $tp->subject?->name ?? 'Umum', 'count' => 0];
                }
                $stats[$mid]['count']++;
            }
        }

        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $activeSemester = AcademicSemester::query()->where('is_active', true)->first();

        $subjects = Subject::query()->orderBy('name')->get();

        // Guru hanya memilih mapel yang diampukan (assignments.mapel_kelas);
        // admin/panitia tetap melihat seluruh mapel.
        if (! $bebas && $guru !== null) {
            $subjects = $subjects->whereIn('id', $guru->mapelDiampuIds())->values();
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

        // Validasi KKO vs level kognitif (warning, tidak memblokir)
        $levelWarning = null;
        if (! empty($input['tujuan']) && ! empty($input['level_kognitif'])) {
            $detected = \App\Models\CapaianPembelajaran::deteksiLevelKognitif((string) $input['tujuan']);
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
        if (! empty($input['tujuan']) && ! empty($input['level_kognitif'])) {
            $detected = \App\Models\CapaianPembelajaran::deteksiLevelKognitif((string) $input['tujuan']);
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
            'jumlah' => ['nullable', 'integer', 'min:1', 'max:10'],
            'sertakan_kktp' => ['nullable', 'boolean'],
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

        $apiKey = app(\App\Services\AiKeyResolver::class)->forUser($request->user());
        if (trim($apiKey) === '') {
            return response()->json([
                'success' => false,
                'message' => 'API Key Gemini belum diatur di Profil Anda.',
            ], 422);
        }

        $jumlah = (int) ($input['jumlah'] ?? 5);
        $sertakanKktp = (bool) ($input['sertakan_kktp'] ?? true);

        $mapel = Subject::find((int) $input['mapel_id']);
        $mapelNama = $mapel?->name ?? 'Umum';
        $prefixKode = $tingkat !== '' ? $tingkat : ($fase !== '' ? 'F'.$fase : 'TP');

        // Jika teks CP belum diisi manual, ambil referensi Master CP aktif dari database (bila tersedia)
        $masterCpKonteks = '';
        if ($cpText === '') {
            $masterQuery = CapaianPembelajaran::master()
                ->where('mapel_id', $mapel->id)
                ->where('is_active', true);

            if ($fase !== '') {
                $masterQuery->where('fase', $fase);
            }

            $masterRows = $masterQuery->limit(6)->get(['kode', 'elemen_cp', 'deskripsi']);
            if ($masterRows->isNotEmpty()) {
                $masterCpKonteks = $masterRows->map(function ($row) {
                    $prefix = trim(($row->kode ? "[{$row->kode}] " : '').($row->elemen_cp ? "Elemen {$row->elemen_cp}: " : ''));

                    return '- '.$prefix.trim((string) $row->deskripsi);
                })->implode("\n");
            }
        }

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

        $kktpRule = $sertakanKktp
            ? 'dan kriteria_ketercapaian (KKTP singkat 2-3 poin terukur)'
            : 'dan kriteria_ketercapaian (kosongkan string "")';

        $prompt = <<<PROMPT
Anda adalah Pakar Kurikulum Merdeka Indonesia yang menguasai Capaian Pembelajaran terbaru sesuai Keputusan Kepala BSKAP Kemendikdasmen Nomor 046/H/KR/2025 (CP 046).

Susun {$jumlah} Tujuan Pembelajaran (TP) yang operasional, terukur, dan selaras dengan CP 046 serta pendekatan Pembelajaran Mendalam (berkesadaran, bermakna, menggembirakan) untuk konteks berikut:
- Mata Pelajaran: {$mapelNama}
- Tingkat Kelas: {$tingkat}
- Fase: {$faseDeskripsi}
- Kode CP: {$kodeCp}
- Elemen CP: {$elemenCp}
- Capaian Pembelajaran / Fokus Kompetensi:
{$sumberCp}

Ketentuan setiap TP:
1. kode: kode singkat berurutan diawali "{$prefixKode}.1", "{$prefixKode}.2", dst.
2. elemen_cp: nama elemen CP resmi sesuai CP 046 untuk {$mapelNama} {$faseDeskripsi} (pakai "{$elemenCp}" bila sudah diisi, atau tentukan elemen yang tepat).
3. tujuan: rumusan TP 1 kalimat efektif diawali Kata Kerja Operasional (KKO) Taksonomi Bloom revisi + kompetensi/konten esensial + konteks/pendekatan belajar.
4. level_kognitif: tepat satu kode dari C1, C2, C3, C4, C5, C6 yang sesuai dengan KKO pada rumusan TP.
5. materi_pokok: topik/materi esensial singkat (maks 8 kata).
6. {$kktpRule}.

Output WAJIB berupa JSON object MURNI dengan format:
{"items": [{"kode": "{$prefixKode}.1", "elemen_cp": "...", "tujuan": "...", "level_kognitif": "C4", "materi_pokok": "...", "kriteria_ketercapaian": "..."}]}
PROMPT;

        try {
            $hasil = app(\App\Services\GeminiClient::class)->kirimJson($apiKey, $prompt, 2048);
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

        $rawItems = $hasil['items'] ?? ($hasil['data'] ?? $hasil);
        if (! is_array($rawItems)) {
            $rawItems = [];
        }

        $preview = [];
        foreach (array_values(array_filter($rawItems, 'is_array')) as $idx => $item) {
            $tujuanTeks = trim((string) ($item['tujuan'] ?? ($item['deskripsi'] ?? '')));
            if ($tujuanTeks === '') {
                continue;
            }

            $level = CapaianPembelajaran::normalisasiLevelKognitif((string) ($item['level_kognitif'] ?? ''))
                ?? CapaianPembelajaran::deteksiLevelKognitif($tujuanTeks);

            $preview[] = [
                'kode' => mb_substr(trim((string) ($item['kode'] ?? ($prefixKode.'.'.($idx + 1)))), 0, 20),
                'elemen_cp' => trim((string) ($item['elemen_cp'] ?? $elemenCp)),
                'tujuan' => $tujuanTeks,
                'level_kognitif' => $level,
                'materi_pokok' => trim((string) ($item['materi_pokok'] ?? '')),
                'kriteria_ketercapaian' => $sertakanKktp ? trim((string) ($item['kriteria_ketercapaian'] ?? '')) : '',
            ];
        }

        if ($preview === []) {
            return response()->json([
                'success' => false,
                'message' => 'AI tidak mengembalikan rumusan TP yang valid. Coba perjelas teks CP atau elemen.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $preview,
            'fase' => $fase,
            'cp_ref' => 'Kepka BSKAP No. 046/H/KR/2025',
            'ai_used' => true,
        ]);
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

        $baris = [['No', 'Mata Pelajaran', 'Kelas', 'Kode TP', 'Rumusan TP', 'Level', 'Kode CP', 'Status']];

        if ($guru !== null) {
            foreach ($this->tujuan->daftar($guru, $this->filter($request))->get() as $idx => $tp) {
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
        $list = $this->tujuan->daftar($guru, $filter)->with('subject')->get();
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

    /* ------------------------------------------------------------------
     | Internal
     ------------------------------------------------------------------ */

    /**
     * @return array{0: ?Teacher, 1: bool}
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

            return [$guru, false];
        }

        if ($idGuru > 0) {
            $guru = Teacher::query()->find($idGuru);
            abort_if($guru === null, 404, 'Guru yang dipilih tidak ditemukan.');

            return [$guru, true];
        }

        return [Teacher::query()->where('user_id', $user->id)->first(), true];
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
            // 'all' = sengaja melihat gabungan dua semester; nilai kosong ikut semester aktif (CI4).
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

    private function csv(array $baris): string
    {
        $handle = fopen('php://temp', 'r+');

        foreach ($baris as $sel) {
            fputcsv($handle, $sel);
        }

        rewind($handle);
        $isi = (string) stream_get_contents($handle);
        fclose($handle);

        return $isi;
    }

    private function unduh(string $isi, string $nama): Response
    {
        return response($isi, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
        ]);
    }
}
