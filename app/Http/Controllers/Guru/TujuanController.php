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
use App\Models\CapaianPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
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
    private const TINGKAT = ['7', '8', '9', '10', '11', '12'];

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

        return view('guru.tujuan.index', [
            'tujuanList' => $tujuanList,
            'stats' => $stats,
            'subjects' => Subject::query()->orderBy('name')->get(),
            'semesters' => AcademicSemester::query()->orderByDesc('id')->get(),
            'gurus' => $bebas ? Teacher::query()->orderBy('name')->get() : collect(),
            'idGuruSelected' => (int) ($guru?->id ?? 0),
            'isAdmin' => $request->user()?->role === 'admin',
            'isPanitia' => $request->user()?->role === 'panitia',
            'periode' => $this->tujuan->periode(),
            'activeYear' => $activeYear,
            'activeSemester' => $activeSemester,
            'tingkatList' => self::TINGKAT,
            'levels' => CapaianPembelajaran::LEVEL_KOGNITIF,
            'judul' => 'Tujuan Pembelajaran',
        ]);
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

        return $this->jalankan(fn () => $this->salin->execute(
            $this->guruTulis($request),
            (int) $input['mapel_id'],
            (int) $input['semester_asal']
        ));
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

        return $this->jalankan(fn () => $this->batch->execute(
            $this->guruTulis($request),
            $input['data'],
            filter_var($input['skip_duplicates'] ?? true, FILTER_VALIDATE_BOOLEAN),
            filter_var($input['replace'] ?? false, FILTER_VALIDATE_BOOLEAN)
        ));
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
     * Generate TP dari Capaian Pembelajaran (CP) / elemen via AI.
     * Integrasi AI Tahap 1 (TP): gap terbesar sebelumnya.
     */
    public function generateTpFromCp(Request $request): JsonResponse
    {
        $input = $request->validate([
            'mapel_id' => ['required', 'integer'],
            'cp' => ['required', 'string'],
            'tingkat' => ['nullable', 'string', 'max:5'],
            'jumlah' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $jumlah = (int) ($input['jumlah'] ?? 3);
        $tingkat = (string) ($input['tingkat'] ?? '');
        $fase = \App\Models\CapaianPembelajaran::faseDariTingkat($tingkat);

        $apiKey = app(\App\Services\AiKeyResolver::class)->forUser($request->user());

        $preview = [];
        if ($apiKey !== '') {
            try {
                $mapel = \App\Models\Subject::find((int) $input['mapel_id']);
                $mapelNama = $mapel?->name ?? 'Umum';
                $prompt = "PERAN: Anda adalah Pakar Kurikulum Merdeka Indonesia.\n\n";
                $prompt .= "TUGAS: Buat {$jumlah} Tujuan Pembelajaran (TP) dari Capaian Pembelajaran berikut.\n";
                $prompt .= "- Mata Pelajaran: {$mapelNama}\n";
                $prompt .= "- Tingkat: {$tingkat}\n";
                $prompt .= "- Fase: " . ($fase ?? '-') . "\n";
                $prompt .= "- CP/Elemen: {$input['cp']}\n\n";
                $prompt .= "Setiap TP berisi: kode (singkat), tujuan (diawali KKO + materi), level_kognitif (C1-C6 sesuai KKO), materi_pokok.\n\n";
                $prompt .= "ATURAN OUTPUT: Balas HANYA JSON array valid berisi {$jumlah} objek dengan properti: kode, tujuan, level_kognitif, materi_pokok. JANGAN sertakan teks pembuka.";

                $model = (string) config('ai.gemini.model', 'gemini-1.5-flash');
                $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
                $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
                $response = \Illuminate\Support\Facades\Http::timeout(30)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => 0.7],
                ]);
                if ($response->successful()) {
                    $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text));
                    $decoded = json_decode($text, true);
                    if (! is_array($decoded)) {
                        $start = strpos($text, '['); $end = strrpos($text, ']');
                        if ($start !== false && $end !== false) {
                            $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
                        }
                    }
                    if (is_array($decoded)) {
                        $preview = array_values(array_filter($decoded, 'is_array'));
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini generateTpFromCp failed: ' . $e->getMessage());
            }
        }

        if (empty($preview)) {
            foreach (range(1, $jumlah) as $i) {
                $preview[] = [
                    'kode' => ($tingkat ?: '10') . '.' . $i,
                    'tujuan' => 'Menganalisis materi pembelajaran ' . $i . ' melalui kegiatan belajar.',
                    'level_kognitif' => 'C4',
                    'materi_pokok' => 'Materi ' . $i,
                ];
            }
        }

        // Auto-detect level kognitif dari KKO bila kosong
        foreach ($preview as &$p) {
            if (empty($p['level_kognitif']) && ! empty($p['tujuan'])) {
                $p['level_kognitif'] = \App\Models\CapaianPembelajaran::deteksiLevelKognitif((string) $p['tujuan']);
            }
        }
        unset($p);

        return response()->json([
            'success' => true,
            'data' => $preview,
            'ai_used' => $apiKey !== '' && ! empty($preview),
        ]);
    }

    /**
     * Unduh template CSV — CI4 mengirim .xlsx lewat PhpSpreadsheet; dependensi itu tidak ada
     * di port ini, jadi kolomnya sama persis tetapi berkasnya CSV.
     */
    public function template(): Response
    {
        $baris = [
            ['Kode TP', 'Rumusan TP (diawali KKO + materi jelas)*', 'Tingkat Kelas (10-12)'],
            ['10.1', 'Menganalisis struktur teks eksplanasi dan menentukan hubungan kausalitas antar paragraf melalui diskusi kelompok', '10'],
        ];

        return $this->unduh($this->csv($baris), 'Template_Import_Tujuan_Pembelajaran.csv');
    }

    public function imporBerkas(Request $request): JsonResponse
    {
        $input = $request->validate([
            'mapel_id' => ['required', 'integer'],
            'file_csv' => ['required', 'file', 'max:'.(int) (config('cbt.import.max_upload_bytes') / 1024), 'mimes:csv,txt'],
        ]);

        return $this->jalankan(function () use ($request, $input) {
            $guru = $this->guruTulis($request);
            $isi = (string) file_get_contents($input['file_csv']->getRealPath());

            return $this->impor->execute($guru, (int) $input['mapel_id'], $isi);
        });
    }

    public function ekspor(Request $request): Response|View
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

        return $this->unduh($this->csv($baris), 'Export_Tujuan_Pembelajaran_'.date('Ymd_His').'.csv');
    }

    public function exportPdf(Request $request): View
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

        return view('guru.tujuan.export_pdf', [
            'list' => $list,
            'guru' => $guru,
            'mapel_nama' => $mapelNama,
            'tp' => $activeYear?->year ?? ($this->tujuan->periode()['tahun'] ?? '-'),
            'smt' => $activeSemester?->semester ?? ($this->tujuan->periode()['semester'] ?? '-'),
            'sekolah' => $sekolah,
        ]);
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
