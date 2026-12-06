<?php

namespace App\Http\Controllers\Guru;

use App\Actions\Tujuan\GenerasiTpDariCpAction;
use App\Http\Controllers\Guru\Concerns\AtpAlurHelpers;
use App\Models\AcademicSemester;
use App\Models\CapaianPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
class TujuanAiController extends TujuanControllerBase
{
    use AtpAlurHelpers;

    public function generateKktp(Request $request): JsonResponse
    {
        $input = $request->validate([
            'deskripsi' => ['required', 'string'],
            'level_kognitif' => ['nullable', 'string', 'max:5'],
            'materi_pokok' => ['nullable', 'string', 'max:255'],
            'tujuan_id' => ['nullable', 'integer'],
        ]);

        return $this->jalankan(function () use ($request, $input) {
            $guru = $this->guruTulis($request);
            $tujuan = (string) $input['deskripsi'];
            $level = (string) ($input['level_kognitif'] ?? '');
            $materi = (string) ($input['materi_pokok'] ?? '');

            // Bila KKTP diminta untuk TP tersimpan, rumusan diambil dari baris
            // milik guru — bukan teks bebas klien yang bisa menunjuk TP orang lain.
            $tujuanId = (int) ($input['tujuan_id'] ?? 0);
            if ($tujuanId > 0) {
                $tp = CapaianPembelajaran::query()
                    ->whereKey($tujuanId)
                    ->where('teacher_id', $guru->id)
                    ->first();

                if ($tp === null) {
                    throw new InvalidArgumentException('TP tidak ditemukan atau bukan milik Anda.');
                }

                $tujuan = (string) $tp->deskripsi;
                $level = (string) ($tp->level_kognitif ?? $level);
                $materi = (string) ($tp->materi_pokok ?? $materi);
            }

            return [
                'kktp' => $this->kktp->execute($guru, $request->user(), $tujuan, $level, $materi),
            ];
        });
    }

    public function generateTpFromCp(Request $request): JsonResponse
    {
        $input = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'cp' => ['nullable', 'string', 'max:4000'],
            'elemen_cp' => ['nullable', 'string', 'max:255'],
            'kode_cp' => ['nullable', 'string', 'max:100'],
            'tingkat' => ['nullable', 'string', 'max:5', Rule::in(array_map('strval', $this->tingkatList()))],
            'fase' => ['nullable', 'string', 'max:10', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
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

        $faseKelas = $tingkat !== '' ? CapaianPembelajaran::faseDariTingkat($tingkat) : null;
        if ($fase !== '' && $faseKelas !== null && $fase !== $faseKelas) {
            return response()->json([
                'success' => false,
                'message' => "Fase {$fase} tidak sesuai dengan kelas {$tingkat} (Fase {$faseKelas}).",
            ], 422);
        }

        $semesterId = (int) ($input['semester_id'] ?? 0) ?: $this->tujuan->periode()['semester'];
        $semesterLabel = AcademicSemester::query()->whereKey($semesterId)->value('semester') ?? '';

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

        // TP harus bersumber CP resmi (teks CP 046 atau master CP sekolah).
        // Tanpa keduanya AI hanya bisa menebak dari ingatan model — hasilnya
        // tidak traceable dan berisiko halusinasi, jadi ditolak di muka.
        if ($cpText === '' && $masterCpKonteks === '') {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada sumber CP untuk mapel '.$mapelNama.' pada '.$faseDeskripsi.'. Isi teks CP manual atau daftarkan Master CP untuk mapel/fase ini terlebih dahulu.',
            ], 422);
        }

        $sumberCp = $cpText !== ''
            ? $cpText
            : "Referensi Master CP Sekolah:\n{$masterCpKonteks}";

        try {
            $hasil = $this->generateTp->execute($request->user(), [
                'mapel' => $mapelNama,
                'fase' => $faseDeskripsi,
                'tingkat' => $tingkat !== '' ? 'Kelas '.$tingkat : 'Umum',
                'kelas_list' => $tingkat !== '' ? 'Kelas '.$tingkat : 'Semua tingkat',
                'semester' => $semesterId,
                'semester_label' => $semesterLabel,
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
            Log::warning('Gemini generateTpFromCp failed: '.$e->getMessage());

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
            Log::warning('Gemini regenerateTp failed: '.$e->getMessage());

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

        // ATP hanya memuat TP pada tahun ajaran aktif (baris tanpa tahun = data
        // lama tetap berlaku). Mencegah TP stale tahun lalu ikut tersusun.
        $tahunId = $this->tahunAjaranAktifId();

        $baris = CapaianPembelajaran::query()
            ->whereIn('id', $input['tp_ids'])
            ->where('teacher_id', $guru->id)
            ->where('mapel_id', (int) $input['mapel_id'])
            ->where('is_active', true)
            ->when($tahunId > 0, fn ($q) => $this->batasiTahunAjaran($q, $tahunId))
            ->get()
            ->keyBy('id');

        // Semua TP terpilih harus milik guru ini pada mapel ini — tolak bila ada yang tidak cocok.
        $tpList = [];
        foreach ($input['tp_ids'] as $id) {
            $tp = $baris->get((int) $id);
            if ($tp === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sebagian TP terpilih bukan milik guru/mapel ini, sudah tidak aktif, atau berada di luar tahun ajaran aktif.',
                ], 422);
            }
            $tpList[] = [
                'id' => $tp->id,
                'kode' => trim((string) $tp->kode) !== '' ? $tp->kode : 'TP-'.$tp->id,
                'tujuan' => trim((string) $tp->deskripsi),
                'level_kognitif' => $tp->level_kognitif,
                'elemen_cp' => $tp->elemen_cp,
                'tingkat' => $tp->tingkat,
                'fase' => $tp->fase ?: CapaianPembelajaran::faseDariTingkat($tp->tingkat),
            ];
        }

        // ATP adalah rangkaian dalam SATU fase; campuran fase bukan ATP yang sah.
        $faseTerpilih = collect($tpList)
            ->pluck('fase')
            ->filter()
            ->map(fn ($f) => strtoupper(trim((string) $f)))
            ->unique()
            ->values();

        if ($faseTerpilih->count() > 1) {
            return response()->json([
                'success' => false,
                'message' => 'ATP harus disusun dalam satu fase. TP terpilih berasal dari fase '.$faseTerpilih->implode(', ').'.',
            ], 422);
        }

        // ATP disusun PER KELAS: satu tingkat saja, tanpa mencampur TP umum
        // (tanpa tingkat). TP lintas kelas (mis. 11 & 12 pada Fase F) bukan ATP sah.
        [$scopeTingkat, $campurUmum] = $this->scopeTingkatDariList($tpList);
        if ($scopeTingkat === false) {
            return response()->json([
                'success' => false,
                'message' => 'ATP harus disusun untuk satu kelas. TP terpilih berasal dari lebih dari satu tingkat.',
            ], 422);
        }
        if ($campurUmum) {
            return response()->json([
                'success' => false,
                'message' => 'ATP tidak boleh mencampur TP berkelas dengan TP umum (tanpa tingkat).',
            ], 422);
        }

        // ALUT hanya boleh disusun dari TP yang sudah disetujui. Draft
        // (menunggu review) dan rejected (ditolak reviewer) sama-sama belum sah.
        $belumApproved = $baris->only($input['tp_ids'])->where('status', '!=', 'approved')->count();
        if ($belumApproved > 0) {
            return response()->json([
                'success' => false,
                'message' => $belumApproved.' TP belum berstatus Disetujui (Draf/ditolak). Setujui dulu sebelum menyusun ALUT.',
            ], 422);
        }

        // Kelengkapan fase: TP yang belum dipilih tetap dilaporkan agar ATP tidak
        // dianggap tuntas padahal masih ada tujuan di fase yang sama.
        $cakupanFase = null;
        if ($faseTerpilih->count() === 1) {
            $fase = $faseTerpilih->first();
            $queryFase = CapaianPembelajaran::query()
                ->where('teacher_id', $guru->id)
                ->where('mapel_id', (int) $input['mapel_id'])
                ->where('status', 'approved')
                ->where('is_active', true)
                ->untukFase($fase)
                ->when($tahunId > 0, fn ($q) => $this->batasiTahunAjaran($q, $tahunId))
                ->when($scopeTingkat !== null && $scopeTingkat !== '',
                    fn ($q) => $q->where('tingkat', (string) $scopeTingkat),
                    fn ($q) => $q->where(fn ($q2) => $q2->whereNull('tingkat')->orWhere('tingkat', '')))
                ->orderBy('kode');
            $semuaFase = $queryFase->get(['id', 'kode', 'deskripsi']);

            $idTerpilih = collect($tpList)->pluck('id')->map(fn ($v) => (int) $v);
            $belum = $semuaFase->whereNotIn('id', $idTerpilih->all())->values();

            $cakupanFase = [
                'fase' => $fase,
                'tingkat' => $scopeTingkat,
                'total' => $semuaFase->count(),
                'terpilih' => $idTerpilih->count(),
                'belum' => $belum->map(fn ($t) => ['id' => $t->id, 'kode' => $t->kode, 'tujuan' => $t->deskripsi])->all(),
            ];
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
            Log::warning('Gemini generateAlut failed: '.$e->getMessage());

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

        $hasil['cakupan_fase'] = $cakupanFase;
        $hasil['tingkat'] = $scopeTingkat;

        return response()->json(['success' => true, 'data' => $hasil]);
    }

    public function applyAlut(Request $request): JsonResponse
    {
        $input = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'alur' => ['required', 'array', 'min:1'],
            'alur.*.semester' => ['nullable', 'string', 'max:30'],
            'alur.*.semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            'alur.*.items' => ['required', 'array', 'min:1'],
            'alur.*.items.*.tp_id' => ['nullable', 'integer'],
            'alur.*.items.*.kode' => ['nullable', 'string', 'max:50'],
            'alur.*.items.*.jp' => ['required', 'integer', 'min:1', 'max:60'],
            'alur.*.items.*.urutan' => ['nullable', 'integer', 'min:1'],
            'alur.*.items.*.alasan' => ['nullable', 'string', 'max:300'],
            'jp_total' => ['required', 'integer', 'min:2', 'max:60'],
            'allow_partial' => ['nullable', 'boolean'],
            'mode' => ['nullable', Rule::in(['apply', 'draft'])],
            'nama' => ['nullable', 'string', 'max:200'],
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

        // Satu TP tidak boleh muncul dua kali: penerapan berurutan akan menimpa
        // alokasi sebelumnya dan laporan "N TP diperbarui" menjadi menyesatkan.
        $idsKiriman = collect($input['alur'])
            ->flatMap(fn (array $semester) => collect($semester['items'] ?? [])->pluck('tp_id'))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->values();

        if ($idsKiriman->duplicates()->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Ada TP yang muncul lebih dari sekali pada alur. Setiap TP hanya boleh punya satu posisi.',
            ], 422);
        }

        $totalJpKiriman = collect($input['alur'])
            ->flatMap(fn (array $semester) => collect($semester['items'] ?? [])->pluck('jp'))
            ->sum(fn ($jp) => (int) $jp);

        // jp_total wajib: ATP harus memuat alokasi JP yang disetujui, bukan
        // jumlah apa pun yang terkirim klien.
        if ((int) $input['jp_total'] !== $totalJpKiriman) {
            return response()->json([
                'success' => false,
                'message' => "Total JP pada alur ({$totalJpKiriman}) tidak sama dengan total yang disetujui ({$input['jp_total']}).",
            ], 422);
        }

        $updated = 0;
        $dilewati = [];

        // Kumpulan TP guru mapel ini (tahun ajaran aktif) untuk pencocokan
        // by-kode saat tp_id kosong. Scope per kelas diverifikasi setelah
        // rencana tersusun, bukan dari input klien.
        $tahunId = $this->tahunAjaranAktifId();
        $kandidat = CapaianPembelajaran::query()
            ->where('teacher_id', $guru->id)
            ->where('mapel_id', $mapelId)
            ->where('status', 'approved')
            ->where('is_active', true)
            ->when($tahunId > 0, fn ($q) => $this->batasiTahunAjaran($q, $tahunId))
            ->get();
        $perKode = $kandidat->groupBy(fn ($tp) => (string) $tp->kode);

        $susunan = $this->susunRencanaAlur($kandidat, $perKode, $input['alur']);
        $rencana = $susunan['rencana'];
        $dilewati = $susunan['dilewati'];
        $semesterDilewati = $susunan['semester_dilewati'];

        $dibersihkan = 0;

        // Dua entri bisa menunjuk TP yang sama lewat tp_id dan kode berbeda.
        if (collect($rencana)->map(fn (array $baris) => (int) $baris[0]->id)->duplicates()->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Ada TP yang muncul lebih dari sekali pada alur. Setiap TP hanya boleh punya satu posisi.',
            ], 422);
        }

        // Satu ATP = satu kelas dan satu fase (ATP Kurikulum Merdeka disusun
        // per tingkat). Kedua syarat diverifikasi dari baris TP yang benar-
        // benar terselesaikan, bukan dari label kiriman klien.
        try {
            $scope = $this->scopeDariRencana($rencana);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        $tingkatAtp = $scope['tingkat'];
        $faseAtp = $scope['fase'] ?? CapaianPembelajaran::faseDariTingkat($tingkatAtp);
        $modeDraft = ($input['mode'] ?? 'apply') === 'draft';

        // Mode draft: alur divalidasi penuh (scope, duplikat, total JP) tetapi
        // TP tidak disentuh — guru bisa menyimpan ATP sebagai kerja sama sebelum
        // menerapkannya lewat riwayat versi.
        if ($modeDraft) {
            if ($rencana === []) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada TP yang dapat disusun menjadi ATP. Periksa kode/TP terpilih.',
                    'data' => ['dilewati' => $dilewati, 'semester_dilewati' => $semesterDilewati],
                ], 422);
            }

            $versi = $this->simpanVersiAtp(
                $guru->id,
                $mapelId,
                $faseAtp !== '' ? $faseAtp : null,
                $tingkatAtp,
                $totalJpKiriman,
                $this->susunAlurTersimpan($rencana),
                (int) $user->id,
                $request->input('nama'),
                'draft'
            );

            return response()->json([
                'success' => true,
                'message' => 'ATP draft tersimpan ('.count($rencana).' TP, '.$totalJpKiriman.' JP). Terapkan dari Riwayat ATP bila sudah siap.',
                'data' => [
                    'mode' => 'draft',
                    'versi_id' => $versi?->id,
                    'updated' => 0,
                    'dilewati' => $dilewati,
                    'semester_dilewati' => $semesterDilewati,
                    'tingkat' => $tingkatAtp,
                    'fase' => $faseAtp !== '' ? $faseAtp : null,
                ],
            ]);
        }

        // Bila fase sudah diketahui dan guru tidak memilih parsial, seluruh TP
        // aktif pada scope ATP ini harus masuk alur (ATP tuntas).
        if ($faseAtp !== null && $faseAtp !== '' && ! $request->boolean('allow_partial')) {
            $idRencana = collect($rencana)->map(fn (array $baris) => (int) $baris[0]->id)->all();

            $belumMasuk = $this->batasiScopeAtp(
                CapaianPembelajaran::query()
                    ->where('teacher_id', $guru->id)
                    ->where('mapel_id', $mapelId)
                    ->where('status', 'approved')
                    ->where('is_active', true),
                $tingkatAtp,
                $faseAtp,
                $tahunId
            )
                ->whereNotIn('id', $idRencana)
                ->orderBy('kode')
                ->pluck('kode')
                ->all();

            if ($belumMasuk !== []) {
                $labelScope = $tingkatAtp !== null ? 'kelas '.$tingkatAtp : 'fase '.$faseAtp;

                return response()->json([
                    'success' => false,
                    'message' => 'ATP belum tuntas '.$labelScope.': '.count($belumMasuk).' TP belum masuk alur ('
                        .implode(', ', array_slice($belumMasuk, 0, 5)).(count($belumMasuk) > 5 ? ', ...' : '')
                        .'). Sertakan semuanya atau kirim allow_partial.',
                    'data' => ['fase' => $faseAtp, 'tingkat' => $tingkatAtp, 'tp_belum_masuk' => $belumMasuk],
                ], 422);
            }
        }

        if ($rencana !== []) {
            DB::transaction(function () use ($guru, $mapelId, $rencana, $tingkatAtp, $faseAtp, $tahunId, &$updated, &$dibersihkan) {
                // Hanya alokasi pada scope ATP ini (kelas/fase + tahun ajaran)
                // yang dibersihkan — ATP untuk kelas/fase lain tidak tersentuh.
                $dibersihkan = $this->batasiScopeAtp(
                    CapaianPembelajaran::query()
                        ->where('teacher_id', $guru->id)
                        ->where('mapel_id', $mapelId)
                        ->where(fn ($q) => $q->whereNotNull('urutan')->orWhereNotNull('jp')->orWhereNotNull('atp_semester_id')),
                    $tingkatAtp,
                    $faseAtp,
                    $tahunId
                )->update(['urutan' => null, 'jp' => null, 'atp_semester_id' => null]);

                foreach ($rencana as [$tp, $data]) {
                    $tp->update($data);
                    $updated++;
                }
            });
        }

        $pesan = $updated.' TP diperbarui';
        if ($dilewati !== []) {
            $pesan .= ', '.count($dilewati).' dilewati';
        }
        if ($semesterDilewati !== []) {
            $pesan .= ', '.count($semesterDilewati).' semester tujuan tidak ditemukan';
        }

        // Versi ATP disimpan (alur ternormalisasi, bukan payload mentah klien)
        // agar penerapan berikutnya tidak menghapus dokumen lama.
        if ($updated > 0) {
            $this->simpanVersiAtp(
                $guru->id,
                $mapelId,
                $faseAtp !== '' ? $faseAtp : null,
                $tingkatAtp,
                $totalJpKiriman,
                $this->susunAlurTersimpan($rencana),
                (int) $user->id,
                $request->input('nama')
            );
        }

        return response()->json([
            'success' => true,
            'message' => $pesan.'.',
            'data' => [
                'updated' => $updated,
                'dilewati' => $dilewati,
                'semester_dilewati' => $semesterDilewati,
                'dibersihkan' => $dibersihkan,
                'tingkat' => $tingkatAtp,
                'fase' => $faseAtp !== '' ? $faseAtp : null,
            ],
        ]);
    }
}
