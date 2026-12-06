<?php

namespace App\Http\Controllers;

use App\Actions\QuestionBank\BersihkanBerkasSoalAction;
use App\Enums\QuestionType;
use App\Http\Requests\QuestionBank\ImportQuestionsRequest;
use App\Http\Requests\QuestionBank\StoreQuestionBankRequest;
use App\Http\Requests\QuestionBank\StoreQuestionRequest;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\ExamType;
use App\Models\Kartusoal;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Rules\PeriodeSelaras;
use App\Services\AiKeyResolver;
use App\Services\BloomValidatorService;
use App\Services\DuplicateDetectorService;
use App\Services\KunciBenarSalah;
use App\Services\KunciMenjodohkan;
use App\Services\QuestionAssetService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class QuestionBankController extends Controller
{
    protected DuplicateDetectorService $duplicateDetector;

    protected BloomValidatorService $bloomValidator;

    protected AiKeyResolver $aiKeys;

    protected QuestionAssetService $assets;

    public function __construct(
        DuplicateDetectorService $duplicateDetector,
        BloomValidatorService $bloomValidator,
        AiKeyResolver $aiKeys,
        QuestionAssetService $assets
    ) {
        $this->duplicateDetector = $duplicateDetector;
        $this->bloomValidator = $bloomValidator;
        $this->aiKeys = $aiKeys;
        $this->assets = $assets;
    }

    /**
     * List Question Banks with search and filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = QuestionBank::withCount('questions')->dapatDilihat($request->user());

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('level')) {
            $query->where('level', $request->input('level'));
        }

        // Filter bank berdasarkan parameter kalibrasi butir (standar asesmen).
        if ($request->filled('calibrated') && $request->boolean('calibrated')) {
            $query->whereHas('questions', fn ($q) => $q->whereNotNull('facility_index'));
        }

        if ($request->filled('min_facility')) {
            $min = (float) $request->input('min_facility');
            $query->whereHas('questions', fn ($q) => $q->where('facility_index', '>=', $min));
        }

        if ($request->filled('max_facility')) {
            $max = (float) $request->input('max_facility');
            $query->whereHas('questions', fn ($q) => $q->where('facility_index', '<=', $max));
        }

        if ($request->filled('min_discrimination')) {
            $min = (float) $request->input('min_discrimination');
            $query->whereHas('questions', fn ($q) => $q->where('discrimination_index', '>=', $min));
        }

        if ($request->filled('bloom_level')) {
            $bloom = strtoupper(trim((string) $request->input('bloom_level')));
            $query->whereHas('questions', fn ($q) => $q->where('bloom_level', $bloom));
        }

        if ($request->filled('tujuan_id')) {
            $tp = (int) $request->input('tujuan_id');
            $query->whereHas('questions', fn ($q) => $q->where('tujuan_pembelajaran_id', $tp));
        }

        $banks = $query->latest()->paginate($request->input('per_page', 15))->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $banks,
        ]);
    }

    public function getSubtesOptions(): array
    {
        return [
            'GENERAL' => 'General / Mata Pelajaran Reguler',
            'BIN' => 'Bahasa Indonesia',
            'MTK' => 'Matematika',
            'BING' => 'Bahasa Inggris',
            'FIS' => 'Fisika',
            'KIM' => 'Kimia',
            'BIO' => 'Biologi',
            'GEO' => 'Geografi',
            'EKO' => 'Ekonomi',
            'SEJ' => 'Sejarah',
            'SOS' => 'Sosiologi',
            'PPN' => 'Pendidikan Pancasila',
            'INF' => 'Informatika',
            'KEAHLIAN' => 'Mapel Keahlian SMK',
            'VERBAL' => 'Penalaran Verbal (Analogi, Analitis, Sinonim)',
            'KUANTITATIF' => 'Penalaran Kuantitatif (Deret & Aljabar)',
            'LOGIS' => 'Penalaran Logis & Spasial (Silogisme, Pola)',
            'LITERASI' => 'Literasi Membaca (Bahasa Indonesia / Inggris)',
            'NUMERASI' => 'Literasi Numerasi & Data',
        ];
    }

    /**
     * Show form to create new Question Bank (CI4 parity: add.php).
     */
    public function createView(): View
    {
        $teachers = Teacher::orderBy('name')->get();
        $subjects = $this->subjectsDropdown();
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $levels = Classroom::select('level')->distinct()->orderBy('level')->pluck('level')->filter()->values()->all();
        if (empty($levels)) {
            $levels = ['10', '11', '12'];
        }
        $examTypes = ExamType::where('is_active', true)->get();
        [$kartuSoals, $kartuKuota] = $this->kartuOpsi();
        $bank = new QuestionBank;
        $subtesOptions = $this->getSubtesOptions();

        return view('cbt.banksoal.add', compact(
            'bank',
            'teachers',
            'subjects',
            'classrooms',
            'levels',
            'examTypes',
            'kartuSoals',
            'kartuKuota',
            'subtesOptions'
        ));
    }

    /**
     * Show form to edit Question Bank (CI4 parity: add.php in edit mode).
     */
    public function editView(int $id): View|RedirectResponse
    {
        $bank = QuestionBank::with(['kartuSoal', 'subject', 'teacher', 'examSchedules'])->findOrFail($id);

        if (! $this->canAccessBank($bank)) {
            return redirect()->route('cbt.admin.bank_soal')
                ->with('error', 'Akses ditolak untuk bank soal ini.');
        }

        $teachers = Teacher::orderBy('name')->get();
        $subjects = $this->subjectsDropdown();
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $levels = Classroom::select('level')->distinct()->orderBy('level')->pluck('level')->filter()->values()->all();
        if (empty($levels)) {
            $levels = ['10', '11', '12'];
        }
        $examTypes = ExamType::where('is_active', true)->get();
        [$kartuSoals, $kartuKuota] = $this->kartuOpsi();
        $subtesOptions = $this->getSubtesOptions();
        $isLocked = $this->isBankLockedBySchedule($bank);

        return view('cbt.banksoal.add', compact(
            'bank',
            'teachers',
            'subjects',
            'classrooms',
            'levels',
            'examTypes',
            'kartuSoals',
            'kartuKuota',
            'subtesOptions',
            'isLocked'
        ));
    }

    /**
     * Daftar mapel untuk dropdown form bank soal: guru hanya melihat mapel yang
     * diampukan (assignments.mapel_kelas); admin/panitia tetap melihat semua.
     *
     * @return Collection<int, Subject>
     */
    private function subjectsDropdown(): Collection
    {
        $subjects = Subject::orderBy('name')->get();
        $user = auth()->user();

        if ($user?->hasRole('guru') && ! $user->hasRole(['admin', 'panitia'])) {
            $subjects = $subjects->whereIn('id', $user->teacher?->mapelDiampuIds() ?? [])->values();
        }

        return $subjects;
    }

    /**
     * Daftar kartu soal untuk dropdown bank + kuota rencana per kartu.
     *
     * Kuota dihitung di server (bukan diketik ulang di browser) supaya tombol
     * "Ambil Kuota dari Kartu Soal" mengisi angka yang sama dengan yang dipakai
     * generator bank. Item di-eager load karena kuota dibaca dari jumlah item.
     *
     * @return array{0: Collection<int, Kartusoal>, 1: array<int, array<string, int>>}
     */
    protected function kartuOpsi(): array
    {
        $kartuSoals = Kartusoal::with('items')->orderBy('judul')->get();

        $kartuKuota = $kartuSoals
            ->mapWithKeys(fn (Kartusoal $k) => [(int) $k->id => $k->quotaConfigFromItems()])
            ->all();

        return [$kartuSoals, $kartuKuota];
    }

    /**
     * Store new Question Bank.
     */
    public function store(StoreQuestionBankRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        // CI4 menempelkan id_guru milik sesi pada bank baru (Cbtbanksoal::store), jadi guru
        // tidak bisa menitipkan bank ke guru lain — dan bank tanpa pemilik tidak akan pernah
        // terlihat oleh siapa pun setelah daftar dibatasi per pemilik.
        if (! $request->user()->hasRole(['admin', 'panitia'])) {
            $teacherId = $request->user()->teacher?->id;
            abort_if(
                $teacherId === null,
                422,
                'Akun Anda belum terhubung ke data guru (master). Hubungi admin untuk menautkan PTK/NUPTK sebelum membuat bank soal.'
            );
            $data['teacher_id'] = $teacherId;
        }

        if ($request->has('quota_config')) {
            $data['quota_config'] = $request->input('quota_config');
        }

        $bank = QuestionBank::create($data);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Bank Soal berhasil dibuat.',
                'data' => $bank,
            ], 201);
        }

        return redirect()->route('cbt.admin.bank_soal')->with('success', 'Bank Soal berhasil dibuat.');
    }

    /**
     * Show single Question Bank with questions.
     */
    public function show(int $id, Request $request): JsonResponse|View
    {
        $bank = $this->bankBerwenang($id, ['questions' => fn ($q) => $q->orderBy('number'), 'subject', 'teacher']);

        if ($request->input('view') === 'html' || $request->header('X-Requested-View') === 'html') {
            return view('cbt.banksoal.detail', $this->detailData($bank));
        }

        return response()->json([
            'success' => true,
            'data' => $bank,
        ]);
    }

    /**
     * Detail Question Bank View (CI4 parity: detail.php).
     */
    public function detailView(int $id): View
    {
        $bank = $this->bankBerwenang($id, [
            'questions' => fn ($q) => $q->orderBy('number'),
            'subject',
            'teacher',
            'kartuSoal',
            'examType',
            'examSchedules',
        ]);

        return view('cbt.banksoal.detail', $this->detailData($bank));
    }

    /**
     * Data yang selalu dibutuhkan halaman detail: gembok jadwal dan URL aksi untuk JS.
     *
     * Gembok harus sampai ke JavaScript penataan ulang butir — tanpa flag ini halaman
     * detail tetap mengizinkan drag-and-drop pada bank yang sedang diujikan. URL aksi
     * dikirim dari route() supaya tidak ada lagi perakitan path dengan string.
     *
     * @return array{bank: QuestionBank, isLocked: bool, endpoints: array<string, string>}
     */
    private function detailData(QuestionBank $bank): array
    {
        return [
            'bank' => $bank,
            'isLocked' => $this->isBankLockedBySchedule($bank),
            'endpoints' => [
                'deleteQuestion' => route('cbt.question_banks.questions.destroy', ['id' => '__ID__']),
                'reorderQuestions' => route('cbt.question_banks.reorder_questions'),
                'saveTampilkan' => route('cbt.question_banks.save_tampilkan'),
                'syncKartu' => route('cbt.question_banks.sync_kartu'),
            ],
        ];
    }

    /**
     * Interactive Question Authoring Suite (CI4 parity: soal.php / buatsoal).
     */
    public function editorView(int $id, Request $request): View|RedirectResponse
    {
        $bank = QuestionBank::with([
            'subject',
            'teacher',
            'questions' => fn ($q) => $q->orderBy('number'),
            'examSchedules',
        ])->findOrFail($id);

        if (! $this->canAccessBank($bank)) {
            return redirect()->route('cbt.admin.bank_soal')
                ->with('error', 'Akses ditolak untuk bank soal ini.');
        }

        $questions = $bank->questions;
        $activeType = (string) $request->query('tab', '1'); // 1=PG, 2=PGK, 3=Jodoh, 4=Isian, 5=Esai
        $activeNumber = (int) $request->query('no', 1);

        $allowedTypes = match ((int) $activeType) {
            1 => ['pg'],
            2 => ['pgk', 'pgkk'],
            3 => ['jodohkan'],
            4 => ['isian'],
            5 => ['esai'],
            default => ['pg'],
        };

        $currentQuestion = $questions->first(function ($q) use ($activeNumber, $allowedTypes) {
            return (int) $q->number === $activeNumber
                && in_array($q->question_type?->value ?? (string) $q->question_type, $allowedTypes, true);
        });

        $quotas = $bank->getPlannedQuotas();
        $targetTotal = $bank->getTotalTargetCount();
        if ($targetTotal <= 0) {
            $targetTotal = max(10, $questions->count());
        }

        $bloomLevels = [
            'C1' => 'C1 - Mengingat (Remember)',
            'C2' => 'C2 - Memahami (Understand)',
            'C3' => 'C3 - Mengaplikasikan (Apply)',
            'C4' => 'C4 - Menganalisis (Analyze)',
            'C5' => 'C5 - Mengevaluasi (Evaluate)',
            'C6' => 'C6 - Mencipta (Create)',
        ];

        $isLocked = $this->isBankLockedBySchedule($bank);

        $tujuanList = CapaianPembelajaran::query()
            ->cocokUntuk($bank->subject_id ?: null, $bank->academic_year_id ?: null, $bank->academic_semester_id ?: null)
            ->dipakaiOleh($bank->teacher_id ? (int) $bank->teacher_id : null)
            ->orderBy('kode')
            ->get(['id', 'kode', 'deskripsi']);

        return view('cbt.banksoal.soal', compact(
            'bank',
            'questions',
            'activeType',
            'activeNumber',
            'currentQuestion',
            'quotas',
            'targetTotal',
            'bloomLevels',
            'tujuanList',
            'isLocked'
        ));
    }

    /**
     * Get Question Data by Number for AJAX Palette Switching.
     */
    public function getSoalByNumber(int $id, Request $request): JsonResponse
    {
        $number = (int) $request->input('number', 1);
        $tab = (int) $request->input('tab', $request->input('jenis', 0));
        $bank = $this->bankBerwenang($id);
        $query = Question::where('question_bank_id', $bank->id)
            ->where('number', $number);

        if ($tab > 0) {
            $allowedTypes = match ($tab) {
                1 => ['pg'],
                2 => ['pgk', 'pgkk'],
                3 => ['jodohkan'],
                4 => ['isian'],
                5 => ['esai'],
                default => [],
            };
            if ($allowedTypes !== []) {
                $query->whereIn('question_type', $allowedTypes);
            }
        }

        $question = $query->first();

        return response()->json([
            'success' => true,
            'question' => $question,
            'options' => $question?->options ?? [],
            'answer_key' => $question?->answer_key ?? '',
            'audio_url' => $question?->audio_file ? asset($question->audio_file) : null,
        ]);
    }

    /**
     * Save Question from Interactive Authoring Suite via AJAX.
     */
    public function saveSoalAjax(Request $request): JsonResponse
    {
        $bankId = (int) $request->input('bank_id');
        $bank = $this->bankBerwenang($bankId);

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'status' => false,
                'message' => 'Bank soal sedang aktif dipakai ujian.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $number = (int) $request->input('nomor_soal', 1);
        $jenis = (int) $request->input('jenis', 1);
        $typeEnum = match ($jenis) {
            1 => QuestionType::SINGLE_CHOICE,
            2 => QuestionType::MULTIPLE_CHOICE,
            3 => QuestionType::MATCHING,
            4 => QuestionType::SHORT_ANSWER,
            5 => QuestionType::ESSAY,
            default => QuestionType::SINGLE_CHOICE,
        };

        // PG Kompleks punya dua bentuk: multikunci huruf (pgk) dan Benar/Salah per
        // pernyataan (pgkk, subtipe_pg2 sama seperti CI4). Yang membedakan aturan
        // kunci adalah enum-nya, jadi bentuk ini ditetapkan sebelum kunci dibangun.
        $bentukPg2 = $jenis === 2
            ? (strtolower(trim((string) $request->input('subtipe_pg2', 'pgk'))) === 'pgkk' ? 'pgkk' : 'pgk')
            : 'pgk';
        if ($bentukPg2 === 'pgkk') {
            $typeEnum = QuestionType::TRUE_FALSE_MATRIX;
        }

        $content = $request->input('soal', '');
        if (empty(trim(strip_tags($content)))) {
            return response()->json([
                'status' => false,
                'message' => 'Teks soal wajib diisi.',
            ], 422);
        }

        // Build options & answer keys
        $options = [];
        $rawJawaban = $request->input('jawaban');

        // Huruf yang benar-benar tersedia pada bank ini. Editor hanya menyembunyikan
        // baris di luar jumlah opsi (field-nya tetap terkirim), jadi batasnya ditegakkan
        // di server: opsi dan kunci di luar cakupan tidak boleh sampai ke DB karena
        // siswa tidak pernah ditawari opsi itu saat ujian.
        $hurufOpsi = ['A', 'B', 'C', 'D', 'E'];
        $opsiCount = max(1, min(count($hurufOpsi), (int) ($bank->options_count ?? count($hurufOpsi))));
        $hurufTersedia = array_slice($hurufOpsi, 0, $opsiCount);
        $batasOpsi = 'A-'.end($hurufTersedia);

        if ($jenis === 1) { // PG
            foreach ($hurufTersedia as $k) {
                $options[$k] = $request->input('opsi_'.strtolower($k), '');
            }
            if (empty($rawJawaban)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Kunci jawaban pilihan ganda wajib dipilih.',
                ], 422);
            }
            if (! in_array(strtoupper(trim((string) $rawJawaban)), $hurufTersedia, true)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Kunci jawaban pilihan ganda harus berada dalam rentang '.$batasOpsi.' sesuai jumlah opsi bank ini.',
                ], 422);
            }
        } elseif ($jenis === 2) { // PG Kompleks
            $pilihan = $request->input('options', []);
            foreach ($hurufTersedia as $k) {
                $options[$k] = is_array($pilihan) ? (string) ($pilihan[$k] ?? '') : '';
            }

            if ($bentukPg2 === 'pgkk') {
                $kunciBs = $this->kunciBenarSalahDariInput($request, $options);

                if ($kunciBs['kurang'] !== []) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Tandai Benar atau Salah pada setiap pernyataan: '.implode(', ', $kunciBs['kurang']).'.',
                    ], 422);
                }

                if (count($kunciBs['kunci']) < 2) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Soal Benar/Salah minimal memiliki 2 pernyataan yang terisi.',
                    ], 422);
                }

                $rawJawaban = $kunciBs['kunci'];
            } else {
                $kunciRaw = $request->input('jawaban_benar_pg2', $request->input('jawaban', []));
                $kunciTerpilih = array_values(array_filter(
                    array_map(fn ($v) => strtoupper(trim((string) $v)), (array) (is_array($kunciRaw) ? $kunciRaw : [$kunciRaw])),
                    fn (string $v): bool => $v !== ''
                ));
                $rawJawaban = array_values(array_intersect($kunciTerpilih, $hurufTersedia));
                if (empty($rawJawaban)) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Pilih setidaknya satu kunci jawaban benar pada opsi '.$batasOpsi.'.',
                    ], 422);
                }
            }
        } elseif ($jenis === 3) { // Menjodohkan
            $matchType = in_array($request->input('matching_match_type'), ['one_to_one', 'one_to_many'], true)
                ? (string) $request->input('matching_match_type')
                : 'one_to_one';
            $displayMode = in_array($request->input('matching_display_mode'), ['line', 'table'], true)
                ? (string) $request->input('matching_display_mode')
                : 'line';

            $matrixJson = $request->input('matching_matrix');
            $matrix = is_string($matrixJson) && $matrixJson !== '' ? json_decode($matrixJson, true) : null;

            if (is_array($matrix) && isset($matrix['left'], $matrix['pool'], $matrix['keys'])) {
                $left = array_values(array_filter(
                    array_map(static fn ($v) => trim((string) $v), (array) $matrix['left']),
                    static fn ($v) => $v !== ''
                ));
                $pool = array_values(array_filter(
                    array_map(static fn ($v) => trim((string) $v), (array) $matrix['pool']),
                    static fn ($v) => $v !== ''
                ));

                if ($left === [] || $pool === []) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Isi setidaknya satu pernyataan (kiri) dan satu pilihan jawaban (kanan).',
                    ], 422);
                }

                $poolBersih = array_values(array_unique(array_map(static fn ($v) => trim(strip_tags($v)), $pool)));
                $keysPerBaris = [];
                $rightRingkasan = [];

                foreach ($left as $idx => $teksKiri) {
                    $rawBarisKeys = (array) ($matrix['keys'][$idx] ?? []);
                    $validKeys = [];
                    foreach ($rawBarisKeys as $k) {
                        $kBersih = trim(strip_tags((string) $k));
                        if ($kBersih !== '' && in_array($kBersih, $poolBersih, true) && ! in_array($kBersih, $validKeys, true)) {
                            $validKeys[] = $kBersih;
                        }
                    }

                    if ($validKeys === []) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Setiap pernyataan menjodohkan harus memiliki minimal satu kunci jawaban yang dipilih.',
                        ], 422);
                    }

                    if ($matchType === 'one_to_one' && count($validKeys) > 1) {
                        $validKeys = [$validKeys[0]];
                    }

                    $keysPerBaris[] = $validKeys;
                    $rightRingkasan[] = implode(', ', $validKeys);
                }

                $options = [
                    'left' => $left,
                    'right' => $rightRingkasan,
                    'pool' => $pool,
                    'keys' => $keysPerBaris,
                    'match_type' => $matchType,
                    'display_mode' => $displayMode,
                ];
                $rawJawaban = KunciMenjodohkan::matriks($left, $rightRingkasan, $matchType, $displayMode, $pool, $keysPerBaris);
            } else {
                $options = $request->input('matching_pairs', []);
                $pasangan = $this->pasanganMenjodohkanDariInput($options);

                if ($pasangan['left'] === []) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Isi setidaknya satu pasangan menjodohkan.',
                    ], 422);
                }

                $options = array_merge($pasangan, [
                    'match_type' => $matchType,
                    'display_mode' => $displayMode,
                ]);
                // answer_key ditulis sebagai matriks, bukan salinan options: penilai hanya
                // mengerti matriks, jadi bentuk pasangan membuat semua jawaban siswa bernilai 0.
                $rawJawaban = KunciMenjodohkan::matriks($pasangan['left'], $pasangan['right'], $matchType, $displayMode);
            }
        }

        $interactionType = strtolower(trim((string) ($request->input('interaction_type') ?? '')));
        $interactionDataDecoded = $this->decodeJsonField($request->input('interaction_data'));
        $isInteractiveAkm = in_array($interactionType, ['hotspot', 'numberline'], true) && is_array($interactionDataDecoded);

        if ($jenis === 4) { // Isian Singkat
            $rawJawaban = $request->input('jawaban_isian', $rawJawaban);
            if (! $isInteractiveAkm && empty(trim((string) $rawJawaban))) {
                return response()->json([
                    'status' => false,
                    'message' => 'Kunci jawaban isian singkat wajib diisi.',
                ], 422);
            }
        } elseif ($jenis === 5) { // Esai
            $rawJawaban = $request->input('rubrik', '');
        }

        if ($isInteractiveAkm && (empty($rawJawaban) || (is_string($rawJawaban) && trim($rawJawaban) === ''))) {
            $rawJawaban = [(string) ($interactionDataDecoded['correct_region'] ?? $interactionDataDecoded['correct_value'] ?? 'interactive')];
        }

        $difficulty = (int) $request->input('kesulitan', 2);
        $bloom = $request->input('bloom', 'C2');
        $weight = (float) $request->input('bobot', 1.0);

        // Duplicate Check warning
        $confirmDuplikat = $request->input('confirm_duplikat') === '1';
        if (! $confirmDuplikat) {
            $existingDuplicate = Question::where('question_bank_id', $bankId)
                ->where('number', '!=', $number)
                ->where('content', $content)
                ->first();
            if ($existingDuplicate) {
                return response()->json([
                    'status' => 'warning',
                    'message' => 'Soal ini terdeteksi mirip/sama dengan butir No. '.$existingDuplicate->number.'. Kirim ulang untuk tetap menyimpan.',
                ]);
            }
        }

        // Handle Audio Upload
        $audioPath = null;
        if ($request->hasFile('audio_file')) {
            try {
                $audioPath = '/storage/'.$this->assets->simpanAudio($request->file('audio_file'));
            } catch (InvalidArgumentException $e) {
                return response()->json([
                    'status' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        }
        // Berkas lama tetap dipertahankan bila tidak ada unggahan baru, kecuali
        // operator memang menekan "Hapus audio" pada editor.
        $hapusAudio = ! $audioPath && (string) $request->input('hapus_audio') === '1';

        // Update or Create Question (match by bank_id, number, AND question_type group so PG #1 and Esai #1 never collide)
        $targetTypes = $jenis === 2 ? ['pgk', 'pgkk'] : [$typeEnum->value];
        $question = Question::where('question_bank_id', $bankId)
            ->where('number', $number)
            ->whereIn('question_type', $targetTypes)
            ->first();

        // Kuota Kartu Soal hanya menahan PENAMBAHAN butir. Menyunting butir yang
        // sudah ada di bucket yang sama tidak mengubah jumlah terisi, jadi bank
        // yang sudah terlanjur over-plan tetap bisa diperbaiki — bukan dibekukan.
        $bucketBaru = Kartusoal::quotaKey($typeEnum->value);
        $bucketLama = $question
            ? Kartusoal::quotaKey((string) ($question->question_type?->value ?? $question->question_type))
            : null;
        $menambahKuota = $question === null || $bucketLama !== $bucketBaru;

        if ($menambahKuota && ($violation = $this->quotaViolation($bank, $typeEnum, 1, $question?->id))) {
            return response()->json([
                'status' => false,
                'message' => $violation,
            ], 422);
        }

        $tujuanId = (int) $request->input('tujuan_pembelajaran_id');

        if ($tujuanId > 0 && ! $this->tujuanValidForBank($bank, $tujuanId)) {
            return response()->json([
                'status' => false,
                'message' => 'Tujuan Pembelajaran tidak sesuai dengan mapel atau periode bank soal.',
            ], 422);
        }

        $tujuanField = $request->has('tujuan_pembelajaran_id')
            ? ['tujuan_pembelajaran_id' => $tujuanId ?: null]
            : [];

        $parentId = (int) $request->input('parent_id');
        if ($parentId > 0) {
            $parentQuestion = Question::where('question_bank_id', $bankId)->where('id', $parentId)->first();
            if (! $parentQuestion) {
                return response()->json([
                    'status' => false,
                    'message' => 'Stimulus Group induk tidak ditemukan di bank soal ini.',
                ], 422);
            }
            if ($question && $parentQuestion->id === $question->id) {
                return response()->json([
                    'status' => false,
                    'message' => 'Butir soal tidak dapat merujuk dirinya sendiri sebagai Stimulus Group.',
                ], 422);
            }
            if ($parentQuestion->parent_id !== null) {
                return response()->json([
                    'status' => false,
                    'message' => 'Stimulus Group induk tidak boleh berupa butir anak dari grup lain.',
                ], 422);
            }
            if ($question && $question->children()->exists()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Butir soal ini sedang menjadi induk Stimulus Group untuk butir lain.',
                ], 422);
            }
        }

        $stimulusValue = $parentId > 0 ? null : $request->input('stimulus');

        if ($question) {
            $updateData = [
                'question_type' => $typeEnum,
                'parent_id' => $parentId > 0 ? $parentId : null,
                'content' => $content,
                'stimulus' => $stimulusValue,
                'simulation_url' => $request->input('simulation_url'),
                'interaction_type' => $request->input('interaction_type') ?: null,
                'interaction_data' => $this->decodeJsonField($request->input('interaction_data')),
                'options' => $options,
                'answer_key' => is_array($rawJawaban) ? $rawJawaban : [$rawJawaban],
                'weight' => $weight,
                'difficulty' => $difficulty,
                'bloom_level' => $bloom,
                ...$tujuanField,
            ];
            if ($audioPath) {
                $updateData['audio_file'] = $audioPath;
            } elseif ($hapusAudio) {
                $updateData['audio_file'] = null;
            }
            $question->update($updateData);
        } else {
            $createData = [
                'question_bank_id' => $bankId,
                'parent_id' => $parentId > 0 ? $parentId : null,
                'number' => $number,
                'question_type' => $typeEnum,
                'content' => $content,
                'stimulus' => $stimulusValue,
                'simulation_url' => $request->input('simulation_url'),
                'interaction_type' => $request->input('interaction_type') ?: null,
                'interaction_data' => $this->decodeJsonField($request->input('interaction_data')),
                'audio_file' => $audioPath,
                'options' => $options,
                'answer_key' => is_array($rawJawaban) ? $rawJawaban : [$rawJawaban],
                'weight' => $weight,
                'difficulty' => $difficulty,
                'bloom_level' => $bloom,
                ...$tujuanField,
            ];
            $question = Question::create($createData);
            $bank->increment('total_questions');
        }

        // Audit trail perubahan butir soal.
        try {
            \App\Models\QuestionAudit::create([
                'question_id' => $question->id,
                'user_id' => auth()->id(),
                'aksi' => $question->wasRecentlyCreated ? 'CREATE' : 'UPDATE',
                'detail' => 'Butir #' . $question->number . ' bank ' . $bank->code,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Audit gagal tidak boleh menggagalkan simpan.
        }

        // Sync bank status
        $totalCreated = $bank->questions()->count();
        $targetCount = $bank->getTotalTargetCount();
        if ($totalCreated >= $targetCount && $targetCount > 0) {
            $bank->update(['status_soal' => 1]);
        }

        // Fetch numbers of completed and incomplete questions
        $allQuestions = $bank->questions()->get(['id', 'number', 'question_type', 'options', 'answer_key']);
        $completedNumbers = [];
        $incompleteNumbers = [];

        foreach ($allQuestions as $q) {
            $hasKey = ! empty($q->answer_key);
            if ($hasKey) {
                $completedNumbers[] = $q->number;
            } else {
                $incompleteNumbers[] = $q->number;
            }
        }

        // Bentuk payload ini harus identik dengan $preloadedQuestions pada view
        // editor soal, karena editor menyimpannya sebagai cache butir soal untuk
        // perpindahan nomor. Bila ada field yang hilang (mis. type / pasangan
        // menjodohkan), editor akan menampilkan tipe yang salah saat nomor
        // tersebut dibuka kembali.
        $savedOptions = is_array($question->options) ? $question->options : [];
        $isMatching = $typeEnum === QuestionType::MATCHING;
        $isPgkk = $typeEnum === QuestionType::TRUE_FALSE_MATRIX;

        // Sama seperti $preloadedQuestions di view: pasangan dibaca lewat model supaya
        // butir bermatriks-jawaban tidak tersimpan sebagai pasangan kosong di cache editor.
        $pasangan = $isMatching ? $question->pasanganMenjodohkan() : ['left' => [], 'right' => []];
        $normalJodoh = $isMatching ? $question->menjodohkan() : null;

        return response()->json([
            'status' => true,
            'message' => 'Butir soal No. '.$number.' berhasil disimpan.',
            'question_id' => $question->id,
            'question' => [
                'id' => $question->id,
                'parent_id' => (int) ($question->parent_id ?? 0),
                'type' => $typeEnum->toLegacyId(),
                'subtipe' => $isPgkk ? 'pgkk' : 'pgk',
                'number' => $question->number,
                'content' => (string) $question->content,
                'stimulus' => (string) ($question->stimulus ?? ''),
                'simulation_url' => (string) ($question->simulation_url ?? ''),
                'interaction_type' => (string) ($question->interaction_type ?? ''),
                'interaction_data' => $question->interaction_data,
                'options' => $savedOptions,
                // Kunci pgkk adalah peta huruf → B/S. array_values() akan membuang
                // hurufnya, dan editor tidak bisa lagi tahu pernyataan mana yang Benar.
                'answer_key' => $isPgkk
                    ? (array) ($question->answer_key ?? [])
                    : array_values((array) ($question->answer_key ?? [])),
                'matching_left' => array_values((array) $pasangan['left']),
                'matching_right' => array_values((array) $pasangan['right']),
                'matching_pool' => $normalJodoh ? array_values((array) $normalJodoh['kanan']) : [],
                'matching_keys' => $normalJodoh ? array_values((array) $normalJodoh['kunci']) : [],
                'matching_match_type' => $normalJodoh['match_type'] ?? 'one_to_one',
                'matching_display_mode' => $normalJodoh['display_mode'] ?? 'line',
                'audio_url' => $question->audio_file ? asset($question->audio_file) : null,
                'bloom_level' => $question->bloom_level,
                'difficulty' => $question->difficulty,
                'weight' => $question->weight,
                'tujuan_id' => (int) ($question->tujuan_pembelajaran_id ?? 0),
            ],
            'completed_numbers' => $completedNumbers,
            'incomplete_numbers' => $incompleteNumbers,
            'total_created' => $totalCreated,
            'status_soal' => $bank->fresh()->status_soal,
        ]);
    }

    /**
     * Upload Image or Audio via AJAX (used by Summernote & file inputs).
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $berkas = $request->file('file') ?? $request->file('image');

        if (! $berkas instanceof UploadedFile) {
            return response()->json(['success' => false, 'message' => 'Tidak ada file diunggah.'], 400);
        }

        try {
            $path = $this->assets->simpanGambar($berkas);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $url = asset('storage/'.$path);

        return response()->json([
            'success' => true,
            'url' => $url,
            'location' => $url,
        ]);
    }

    /**
     * Unduh gambar dari URL eksternal (mis. hasil copy-paste web) lalu simpan
     * lokal lewat jalur yang sama — tervalidasi & terkompresi otomatis.
     */
    public function uploadRemoteImage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        $url = $validated['url'];
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return response()->json(['success' => false, 'message' => 'URL tidak valid.'], 422);
        }

        try {
            $res = Http::timeout(15)
                ->withOptions(['allow_redirects' => true])
                ->withHeaders(['Accept' => 'image/*,*/*;q=0.8'])
                ->get($url);

            if (! $res->successful() || strlen($res->body()) > 10 * 1024 * 1024) {
                return response()->json(['success' => false, 'message' => 'Gagal mengunduh gambar dari URL.'], 422);
            }

            $path = $this->assets->simpanGambarBytes($res->body());
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Gagal mengunduh gambar.'], 422);
        }

        $urlLokal = asset('storage/'.$path);

        return response()->json([
            'success' => true,
            'url' => $urlLokal,
            'location' => $urlLokal,
        ]);
    }

    /**
     * Cleanup Unused Images View (CI4 parity: cleanup_images).
     */
    public function cleanupView(): View
    {
        $pindaian = $this->assets->pindaian();

        $orphanedFiles = $pindaian['berkas'];
        $totalOrphanSize = $pindaian['total_ukuran'];
        $jumlahTerpakai = $pindaian['jumlah_terpakai'];

        return view('cbt.banksoal.cleanup', compact('orphanedFiles', 'totalOrphanSize', 'jumlahTerpakai'));
    }

    /**
     * Execute Cleanup of Unused Images.
     *
     * Yang boleh dihapus hanya berkas yatim hasil pindaian ulang di server (perilaku CI4
     * yang memakai basename() atas daftar hitungannya sendiri), bukan path kiriman klien.
     */
    public function cleanupDo(Request $request, BersihkanBerkasSoalAction $bersihkan): JsonResponse
    {
        $validated = $request->validate([
            'paths' => ['required', 'array', 'max:'.QuestionAssetService::MAKS_HAPUS],
            'paths.*' => ['required', 'string', 'max:1024'],
        ], [
            'paths.required' => 'Tidak ada berkas yang dipilih.',
            'paths.max' => 'Terlalu banyak berkas dalam satu permintaan (maks '.QuestionAssetService::MAKS_HAPUS.').',
        ]);

        $hasil = $bersihkan->execute($validated['paths']);

        Log::info('Cleanup berkas soal oleh user #'.($request->user()->id ?? 0)
            .": {$hasil['terhapus']} terhapus, ".count($hasil['ditolak']).' ditolak');

        $pesan = count($hasil['ditolak']) > 0
            ? "{$hasil['terhapus']} berkas terhapus, ".count($hasil['ditolak']).' berkas ditolak karena masih terpakai atau tidak dikenal.'
            : "Berhasil menghapus {$hasil['terhapus']} file media tidak terpakai.";

        return response()->json([
            'success' => true,
            'message' => $pesan,
            'terhapus' => $hasil['terhapus'],
            'ditolak' => $hasil['ditolak'],
        ]);
    }

    /**
     * Export Backup of Question Bank as JSON Download.
     */
    public function exportBackup(int $id)
    {
        $bank = $this->bankBerwenang($id, ['questions', 'subject', 'teacher']);
        $data = [
            'version' => '1.0',
            'exported_at' => now()->toIso8601String(),
            'bank' => $bank->toArray(),
            'questions' => $bank->questions->toArray(),
        ];

        $filename = 'backup_bank_'.str_replace([' ', '/', '\\'], '_', $bank->code).'_'.date('Ymd_His').'.json';

        return response()->json($data)
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    /**
     * Restore bank soal dari berkas backup hasil exportBackup().
     *
     * Modal restore dulu hanya mengirim header bank, jadi seluruh butir di dalam berkas
     * hilang tanpa pernah dilaporkan padahal UI menjanjikan "Restore Berhasil".
     */
    public function restoreBackup(Request $request): JsonResponse|RedirectResponse
    {
        // Setiap kolom yang dibaca di bawah harus ikut diberi aturan: validated() membuang
        // kunci array yang tidak memiliki aturan, jadi tanpa daftar ini bank hasil restore
        // hanya akan berisi code + name dan seluruh butirnya kehilangan opsi/kunci.
        $validated = $request->validate([
            'bank' => ['required', 'array'],
            'bank.code' => ['required', 'string', 'max:100', 'unique:question_banks,code'],
            'bank.name' => ['required', 'string', 'max:255'],
            'bank.subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'bank.teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'bank.academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'bank.academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id', new PeriodeSelaras('bank.academic_year_id')],
            'bank.exam_type_id' => ['nullable', 'integer', 'exists:exam_types,id'],
            'bank.level' => ['nullable', 'string', 'max:20'],
            'bank.classrooms_scope' => ['nullable', 'array'],
            'bank.quota_config' => ['nullable', 'array'],
            'bank.kkm' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bank.options_count' => ['nullable', 'integer', 'min:3', 'max:5'],
            'bank.total_displayed' => ['nullable', 'integer', 'min:0'],
            'bank.weight_pg' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bank.is_active' => ['nullable', 'boolean'],

            'questions' => ['present', 'array'],
            'questions.*.content' => ['required', 'string'],
            'questions.*.question_type' => ['nullable', 'string', 'max:20'],
            'questions.*.number' => ['nullable', 'integer', 'min:1'],
            'questions.*.audio_file' => ['nullable', 'string', 'max:1024'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.answer_key' => ['nullable'],
            'questions.*.weight' => ['nullable', 'numeric', 'min:0', 'max:99.99'],
            'questions.*.difficulty' => ['nullable', 'integer', 'min:1', 'max:5'],
            'questions.*.bloom_level' => ['nullable', 'string', 'max:20'],
            'questions.*.tujuan_pembelajaran_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'questions.*.content.required' => 'Ada butir tanpa teks soal; backup tidak dapat dipulihkan.',
            'questions.present' => 'Berkas backup tidak memuat bagian questions.',
            'bank.code.unique' => 'Kode bank pada berkas sudah dipakai. Ubah kode sebelum memulihkan.',
            'bank.subject_id.exists' => 'Mata pelajaran pada berkas backup tidak ditemukan lagi di sistem.',
            'bank.exam_type_id.exists' => 'Jenis ujian pada berkas backup tidak ditemukan lagi di sistem.',
            'bank.academic_year_id.exists' => 'Tahun pelajaran pada berkas backup tidak ditemukan lagi di sistem.',
            'bank.academic_semester_id.exists' => 'Semester pada berkas backup tidak ditemukan lagi di sistem.',
        ]);

        $header = $validated['bank'];
        $butir = array_values($validated['questions']);

        // Pemilik bank hasil restore mengikuti aturan pembuatan bank biasa: guru tidak
        // boleh menitipkan bank ke guru lain cukup dengan mengedit berkas JSON.
        $teacherId = $header['teacher_id'] ?? null;
        if (! $request->user()->hasRole(['admin', 'panitia'])) {
            $teacherId = $request->user()->teacher?->id;
            abort_if(
                $teacherId === null,
                422,
                'Akun Anda belum terhubung ke data guru (master). Hubungi admin sebelum memulihkan bank soal.'
            );

            // Mapel pada berkas backup tetap tunduk pada penugasan guru.
            $subjectId = (int) ($header['subject_id'] ?? 0);
            if ($subjectId > 0) {
                abort_unless(
                    in_array($subjectId, $request->user()->teacher?->mapelDiampuIds() ?? [], true),
                    422,
                    'Anda hanya dapat memulihkan bank soal untuk mata pelajaran yang diampukan.'
                );
            }
        }

        $bank = DB::transaction(function () use ($header, $butir, $teacherId) {
            $bank = QuestionBank::create([
                'code' => $header['code'],
                'name' => $header['name'],
                'subject_id' => $header['subject_id'] ?? null,
                'teacher_id' => $teacherId,
                'academic_year_id' => $header['academic_year_id'] ?? null,
                'academic_semester_id' => $header['academic_semester_id'] ?? null,
                'exam_type_id' => $header['exam_type_id'] ?? null,
                'level' => $header['level'] ?? null,
                'classrooms_scope' => $header['classrooms_scope'] ?? null,
                // total_displayed & weight_pg NOT NULL dengan default, jadi jangan pernah
                // dikirim null: backup lama bisa saja tidak memuat kolomnya sama sekali.
                'total_displayed' => (int) ($header['total_displayed'] ?? 0),
                'weight_pg' => (int) ($header['weight_pg'] ?? 100),
                'kkm' => $header['kkm'] ?? 75,
                'options_count' => $header['options_count'] ?? 5,
                'quota_config' => $header['quota_config'] ?? null,
                'is_active' => $header['is_active'] ?? true,
                'total_questions' => 0,
            ]);

            foreach ($butir as $i => $q) {
                Question::create([
                    'question_bank_id' => $bank->id,
                    'question_type' => QuestionType::fromLegacy($q['question_type'] ?? 'pg')
                        ?? QuestionType::SINGLE_CHOICE,
                    'number' => (int) ($q['number'] ?? ($i + 1)),
                    'content' => (string) $q['content'],
                    'audio_file' => $q['audio_file'] ?? null,
                    'options' => $q['options'] ?? null,
                    'answer_key' => $q['answer_key'] ?? null,
                    'weight' => $q['weight'] ?? 1.0,
                    'difficulty' => (int) ($q['difficulty'] ?? 2),
                    'bloom_level' => $q['bloom_level'] ?? null,
                    'tujuan_pembelajaran_id' => $q['tujuan_pembelajaran_id'] ?? null,
                ]);
            }

            $bank->update(['total_questions' => count($butir)]);

            return $bank;
        });

        $pesan = "Bank {$bank->code} dipulihkan bersama ".count($butir).' butir soal.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
                'data' => $bank->load('questions'),
            ], 201);
        }

        return redirect()->route('cbt.question_banks.detail', $bank->id)->with('success', $pesan);
    }

    /**
     * Bulk Delete Question Banks.
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada bank soal yang dipilih.'], 400);
        }

        $banks = QuestionBank::whereIn('id', $ids)->get();

        // Satu id bank milik guru lain membatalkan seluruh permintaan: membiarkannya
        // lolos berarti guru lain kehilangan bank tanpa ada yang memberi tahu operator.
        foreach ($banks as $b) {
            abort_unless($this->canAccessBank($b), 403, 'Anda tidak berhak menghapus bank soal milik guru lain.');
        }

        $deleted = 0;
        $failed = 0;

        foreach ($banks as $b) {
            if ($this->isBankLockedBySchedule($b)) {
                $failed++;

                continue;
            }
            $b->delete();
            $deleted++;
        }

        return response()->json([
            'success' => true,
            'message' => "{$deleted} bank soal berhasil dihapus.".($failed > 0 ? " ({$failed} dilewati karena sedang dipakai jadwal aktif)" : ''),
        ]);
    }

    /**
     * Update Question Bank (FR-QB-08: lock check).
     */
    public function update(StoreQuestionBankRequest $request, int $id): JsonResponse|RedirectResponse
    {
        $bank = $this->bankBerwenang($id);

        // Check if locked by an active exam schedule (FR-QB-08)
        if ($this->isBankLockedBySchedule($bank)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bank Soal sedang digunakan dalam jadwal ujian aktif dan tidak dapat diubah.',
                ], 422);
            }

            return redirect()->back()->with('error', 'Bank Soal sedang digunakan dalam jadwal ujian aktif dan tidak dapat diubah.');
        }

        $data = $request->validated();

        // Guru sudah lewat gerbang kepemilikan di atas; jangan biarkan ia memakai jalur
        // update yang sama untuk menjual banknya ke guru lain.
        if (! $request->user()->hasRole(['admin', 'panitia'])) {
            unset($data['teacher_id']);
        }

        if ($request->has('quota_config')) {
            $data['quota_config'] = $request->input('quota_config');
        }

        $bank->update($data);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Bank Soal berhasil diperbarui.',
                'data' => $bank,
            ]);
        }

        return redirect()->route('cbt.admin.bank_soal')->with('success', 'Bank Soal berhasil diperbarui.');
    }

    /**
     * Delete Question Bank (FR-QB-08: prevent deletion if schedule is active).
     */
    public function destroy(int $id): JsonResponse
    {
        $bank = $this->bankBerwenang($id);

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang digunakan dalam jadwal ujian aktif dan tidak dapat dihapus.',
            ], 422);
        }

        $bank->delete();

        return response()->json([
            'success' => true,
            'message' => 'Bank Soal berhasil dihapus (soft-delete).',
        ]);
    }

    /**
     * Clone / Copy Question Bank with all questions.
     */
    public function copyBank(int $id): JsonResponse
    {
        $bank = $this->bankBerwenang($id, ['questions']);

        return DB::transaction(function () use ($bank) {
            $newBank = $bank->replicate();
            $newBank->code = $bank->code.'-COPY-'.strtoupper(substr(uniqid(), -4));
            $newBank->name = $bank->name.' (Salinan)';
            $newBank->save();

            foreach ($bank->questions as $q) {
                $newQ = $q->replicate();
                $newQ->question_bank_id = $newBank->id;
                $newQ->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Bank Soal berhasil disalin.',
                'data' => $newBank->load('questions'),
            ], 201);
        });
    }

    /**
     * Store or update Question inside bank.
     */
    public function storeQuestion(StoreQuestionRequest $request): JsonResponse
    {
        $bank = $this->bankBerwenang((int) $request->input('question_bank_id'));

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang aktif dipakai ujian.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $validated = $request->validated();
        if (empty($validated['number'])) {
            $validated['number'] = ($bank->questions()->max('number') ?? 0) + 1;
        }

        $type = $validated['question_type'] instanceof QuestionType
            ? $validated['question_type']
            : QuestionType::from($validated['question_type']);

        if ($violation = $this->quotaViolation($bank, $type)) {
            return response()->json([
                'success' => false,
                'message' => $violation,
            ], 422);
        }

        $tujuanId = (int) ($validated['tujuan_pembelajaran_id'] ?? 0);

        if ($tujuanId > 0 && ! $this->tujuanValidForBank($bank, $tujuanId)) {
            return response()->json([
                'success' => false,
                'message' => 'Tujuan Pembelajaran tidak sesuai dengan mapel atau periode bank soal.',
            ], 422);
        }

        $question = Question::create($validated);
        $bank->increment('total_questions');

        return response()->json([
            'success' => true,
            'message' => 'Butir Soal berhasil disimpan.',
            'data' => $question,
        ], 201);
    }

    /**
     * Delete Question inside bank.
     */
    public function deleteQuestion(int $id): JsonResponse
    {
        $question = Question::findOrFail($id);
        $bank = $question->questionBank;

        // Butir tidak boleh dihapus dari bank guru lain: id soal saja tidak memberi tahu
        // pemiliknya, jadi gerbangnya diambil dari bank induknya.
        abort_if($bank === null, 404, 'Butir soal tidak lagi terhubung ke bank soal.');
        abort_unless(
            $this->canAccessBank($bank),
            403,
            'Anda tidak berhak mengakses bank soal ini.'
        );

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang aktif dipakai ujian.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $question->delete();
        if ($bank->total_questions > 0) {
            $bank->decrement('total_questions');
        }

        return response()->json([
            'success' => true,
            'message' => 'Butir Soal berhasil dihapus.',
        ]);
    }

    /**
     * Check question duplicate (FR-QB-05).
     */
    public function checkDuplicate(Request $request): JsonResponse
    {
        $request->validate(['content' => 'required|string']);

        // Pembanding duplikasi membaca isi bank, jadi bank acuan harus milik user ini.
        $this->bankBerwenangJikaAda((int) $request->input('bank_id'));

        $result = $this->duplicateDetector->checkDuplicate(
            $request->input('content'),
            $request->input('bank_id'),
            $request->input('exclude_question_id')
        );

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    /**
     * Validate Bloom level distribution of bank (FR-QB-06).
     */
    public function validateBloom(int $bankId, Request $request): JsonResponse
    {
        $bank = $this->bankBerwenang($bankId, ['questions']);
        $examType = $request->input('exam_type', 'uts');

        $result = $this->bloomValidator->validate($bank->questions->toArray(), $examType);

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    protected function isBankLockedBySchedule(QuestionBank $bank): bool
    {
        return $bank->examSchedules()
            ->where('status', 'active')
            ->exists();
    }

    /**
     * Cari bank lewat id klien lalu pasang gerbang kepemilikan — dipakai semua jalur
     * baca/tulis yang berbasis id bank, supaya tidak ada lagi titik yang lupa memeriksa.
     */
    protected function bankBerwenang(int $id, array $with = []): QuestionBank
    {
        $bank = $this->temukanBank($id, $with);

        abort_unless(
            $this->canAccessBank($bank),
            403,
            'Anda tidak berhak mengakses bank soal ini.'
        );

        return $bank;
    }

    /**
     * Versi yang boleh mengembalikan null, untuk jalur yang memang menangani bank
     * tanpa kartu induk (mis. generator soal AI tanpa bank).
     */
    protected function bankBerwenangJikaAda(?int $id, array $with = []): ?QuestionBank
    {
        if ($id === null || $id <= 0) {
            return null;
        }

        $bank = $this->temukanBank($id, $with, throws: false);

        if ($bank === null) {
            return null;
        }

        abort_unless(
            $this->canAccessBank($bank),
            403,
            'Anda tidak berhak mengakses bank soal ini.'
        );

        return $bank;
    }

    private function temukanBank(int $id, array $with, bool $throws = true): ?QuestionBank
    {
        $query = QuestionBank::with($with);

        return $throws ? $query->findOrFail($id) : $query->find($id);
    }

    /**
     * Cek hak akses guru/panitia terhadap bank soal.
     * Admin & panitia boleh semua bank; guru hanya bank miliknya sendiri.
     */
    protected function canAccessBank(QuestionBank $bank): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ($user->hasRole(['admin', 'panitia'])) {
            return true;
        }

        if ($user->hasRole('guru') && $user->teacher && $bank->teacher_id === $user->teacher->id) {
            return true;
        }

        return false;
    }

    /**
     * Penolakan tulis setelah deadline pengisian soal lewat — port
     * Cbtbanksoal::validateDeadline CI4. Hanya guru yang dibatasi; admin dan panitia
     * tetap bisa menulis supaya bisa memperbaiki isi paket yang sudah kedaluwarsa.
     *
     * Mengembalikan response JSON 422, atau null bila penulisan diizinkan.
     */
    protected function tolakLewatiDeadline(): ?JsonResponse
    {
        $user = auth()->user();

        if (! $user || $user->hasRole(['admin', 'panitia']) || ! $user->hasRole('guru')) {
            return null;
        }

        $info = AppSetting::instance()->infoDeadlineBankSoal();

        if (! ($info['has_deadline'] && $info['is_expired'])) {
            return null;
        }

        $batas = Carbon::parse($info['deadline_waktu'])->format('d M Y H:i');
        $pesan = "Maaf, deadline pengisian bank soal telah berakhir ({$batas}). Silakan hubungi administrator untuk informasi lebih lanjut.";

        return response()->json([
            'success' => false,
            'status' => false,
            'message' => $pesan,
        ], 422);
    }

    /**
     * Kuota butir per jenis soal dari kartu soal (port CI4 getPlannedQuotaByJenis +
     * ensurePlannedQuotaAvailable). Ditegakkan untuk guru pada bank yang terikat kartu soal.
     * Mengembalikan pesan penolakan, atau null bila penambahan diizinkan.
     */
    protected function quotaViolation(QuestionBank $bank, QuestionType $type, int $requested = 1, ?int $ignoreQuestionId = null): ?string
    {
        if (! $bank->kartu_soal_id || ! auth()->user()?->hasRole('guru')) {
            return null;
        }

        $kartu = $bank->kartuSoal;

        if (! $kartu) {
            return null;
        }

        // PG Kompleks dan subtipe Benar/Salah-nya berbagi satu kuota jenis 2.
        $bucket = Kartusoal::quotaKey($type->value);
        $planned = $kartu->plannedCountsByType()[$bucket] ?? 0;

        if ($planned <= 0) {
            return 'Jenis soal ini belum memiliki item rencana pada Kartu Soal.';
        }

        $satuBucket = $bucket === 'pgk' ? ['pgk', 'pgkk'] : [$type->value];

        $existing = $bank->questions()
            ->whereIn('question_type', $satuBucket)
            ->when($ignoreQuestionId, fn ($q) => $q->whereKeyNot($ignoreQuestionId))
            ->count();

        if ($existing + $requested > $planned) {
            return "Kuota soal jenis ini sudah penuh sesuai Kartu Soal (rencana: {$planned}, terisi: {$existing}).";
        }

        return null;
    }

    /**
     * Tujuan Pembelajaran hanya boleh dipakai pada bank soal dengan mapel dan periode
     * yang sama serta masih aktif (CI4 mengikat TP ke id_mapel + semester aktif).
     */
    protected function tujuanValidForBank(QuestionBank $bank, int $tujuanId): bool
    {
        $tujuan = CapaianPembelajaran::find($tujuanId);

        if (! $tujuan || ! $tujuan->bolehUntuk(
            $bank->subject_id ?: null,
            $bank->academic_year_id ?: null,
            $bank->academic_semester_id ?: null
        )) {
            return false;
        }

        return CapaianPembelajaran::whereKey($tujuanId)
            ->dipakaiOleh($bank->teacher_id ? (int) $bank->teacher_id : null)
            ->exists();
    }

    /* ------------------------------------------------------------------
     | Impor soal dari Word (.docx) — port CI4 Cbtbanksoal::uploadSoal
     | Format body: soal[<jenis>][<nomor>][...] (identik CI4)
     ------------------------------------------------------------------ */

    /**
     * Halaman impor soal (view Blade, siap dipakai dengan mammoth.js di klien).
     */
    public function importView(int $bankId): View|RedirectResponse
    {
        $bank = QuestionBank::findOrFail($bankId);

        if (! $this->canAccessBank($bank)) {
            return redirect()->route('cbt.admin.bank_soal')
                ->with('error', 'Akses ditolak untuk bank soal ini.');
        }

        return view('cbt.banksoal.import', [
            'bank' => $bank,
            'judul' => 'Import Bank Soal',
            'subjudul' => 'Import Soal dari Word (.docx)',
        ]);
    }

    /**
     * Proses impor soal yang sudah diparses di sisi klien (mammoth.js).
     *
     * Jenis soal (port 1:1 CI4):
     *   1 = pilihan ganda (pg), 2 = kompleks (pgk),
     *   3 = menjodohkan (jodohkan), 4 = isian singkat (isian),
     *   5 = uraian/esai (esai).
     */
    public function importQuestions(ImportQuestionsRequest $request, int $bankId): JsonResponse
    {
        $bank = QuestionBank::findOrFail($bankId);

        if (! $this->canAccessBank($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak untuk bank soal ini.',
            ], 403);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $replace = (bool) $request->boolean('replace', false);
        $rawSoal = $request->input('soal', []);

        $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        $inserted = 0;

        DB::transaction(function () use ($bank, $replace, $rawSoal, &$counts, &$inserted) {
            if ($replace) {
                $bank->questions()->delete();
                $bank->update(['total_questions' => 0]);
            }

            foreach ($rawSoal as $jenis => $nomors) {
                $jenisInt = (int) $jenis;

                if (! in_array($jenisInt, [1, 2, 3, 4, 5], true)) {
                    continue;
                }

                if (! is_array($nomors)) {
                    continue;
                }

                foreach ($nomors as $nomor => $v) {
                    if (! is_array($v)) {
                        continue;
                    }

                    $content = $this->extractImages(
                        isset($v['soal']) ? $v['soal'] : '',
                        $bank->id
                    );

                    if ($content === '' || $content === null) {
                        continue;
                    }

                    // Gambar pada sel opsi/baris/kolom ikut diekstrak; sebelumnya hanya kolom
                    // soal yang diproses sehingga data: URI base64 menumpuk utuh di JSON opsi.
                    $v['opsi'] = $this->ekstrakGambarSekelompok($v['opsi'] ?? [], $bank->id, true);
                    $v['baris'] = $this->ekstrakGambarSekelompok($v['baris'] ?? [], $bank->id);
                    $v['kolom'] = $this->ekstrakGambarSekelompok($v['kolom'] ?? [], $bank->id);

                    $questionType = match ($jenisInt) {
                        1 => QuestionType::SINGLE_CHOICE,
                        2 => QuestionType::MULTIPLE_CHOICE,
                        3 => QuestionType::MATCHING,
                        4 => QuestionType::SHORT_ANSWER,
                        5 => QuestionType::ESSAY,
                        default => null,
                    };

                    $data = [
                        'question_bank_id' => $bank->id,
                        'question_type' => $questionType,
                        'number' => (int) $nomor,
                        'content' => $content,
                        'options' => null,
                        'answer_key' => null,
                        'weight' => 1.0,
                    ];

                    switch ($jenisInt) {
                        case 1: // pilihan ganda — kunci disimpan STRING agar skor PG akurat
                            $data['options'] = [
                                'A' => $v['opsi']['A'] ?? '',
                                'B' => $v['opsi']['B'] ?? '',
                                'C' => $v['opsi']['C'] ?? '',
                                'D' => $v['opsi']['D'] ?? '',
                                'E' => $v['opsi']['E'] ?? '',
                            ];
                            $data['answer_key'] = isset($v['kunci'][0])
                                ? (string) $v['kunci'][0]
                                : '';
                            $counts[1]++;
                            break;

                        case 2: // pilihan ganda kompleks
                            $data['options'] = $v['opsi'];
                            $keys = [];
                            foreach ((array) ($v['kunci'] ?? []) as $k) {
                                $keys[] = strtolower((string) $k);
                            }
                            $data['answer_key'] = $keys;
                            $counts[2]++;
                            break;

                        case 3: // menjodohkan
                            // answer_key tetap matriks warisan CI4 (dipakai ScoringService),
                            // tapi options diisi pasangan kiri-kanan supaya butir ini tampil
                            // dan dapat disunting lagi di editor maupun tabel bank soal.
                            $data['options'] = $this->bangunOpsiMenjodohkan($v);
                            $data['answer_key'] = $this->buildMatchingKey($v);
                            $counts[3]++;
                            break;

                        case 4: // isian singkat
                            $data['answer_key'] = array_map(
                                'trim',
                                (array) ($v['kunci'] ?? [])
                            );
                            $counts[4]++;
                            break;

                        default: // 5 = esai
                            $data['answer_key'] = (string) ($v['kunci'] ?? '');
                            $counts[5]++;
                            break;
                    }

                    Question::create($data);
                    $inserted++;
                }
            }

            $bank->increment('total_questions', $inserted);
        });

        return response()->json([
            'success' => true,
            'message' => "{$inserted} butir soal berhasil diimpor.",
            'data' => [
                'total' => $inserted,
                'counts' => $counts,
                'bank_id' => $bank->id,
            ],
        ]);
    }

    /**
     * Ekstrak gambar data: URL dari HTML dan simpan ke storage publik,
     * lalu ganti src dengan URL storage. Port dari CI4 decode_data().
     */
    protected function extractImages(string $html, int $bankId): string
    {
        $search = ['<!DOCTYPE html>', '<html>', '<body>', '<?xml encoding="UTF-8">',
            '<!--?xml encoding="UTF-8"-->', '<meta charset="UTF-8">', "\r", "\n",
            // saveHTML() menutup tag yang dibuka oleh pembungkus di atas; tanpa ini,
            // setiap imporan meninggalkan '</body></html>' di akhir konten & opsi.
            '</body>', '</html>', '</head>', '<head>'];
        $replace = ['', '', '', '', '', '', '', '', '', '', '', ''];

        if ($html === '' || ! preg_match('/^<\s*\w+.*?>/', ltrim($html))) {
            return str_replace($search, $replace, $html);
        }

        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        @$dom->loadHTML('<!DOCTYPE html><html><body><meta charset="UTF-8">'.$html,
            LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED);

        $images = $dom->getElementsByTagName('img');

        foreach ($images as $image) {
            if (! $image instanceof \DOMElement) {
                continue;
            }

            $src = $image->getAttribute('src');

            if (substr((string) $src, 0, 5) === 'data:') {
                $splited = explode(',', substr((string) $src, 5), 2);

                if (count($splited) === 2) {
                    $isi = (string) base64_decode($splited[1], true);

                    // Ekstensi tidak lagi diambil dari MIME yang dideklarasikan dokumen:
                    // .docx bisa mengklaim image/svg+xml dan isinya skrip. Data URI yang
                    // bukan gambar raster ditinggal apa adanya — lewat <img> ia tidak
                    // bisa menjalankan skrip, sedangkan berkas di storage/ bisa.
                    try {
                        $path = $this->assets->simpanGambarBytes($isi, 'img_'.$bankId);
                        $image->setAttribute('src', Storage::disk('public')->url($path));
                    } catch (InvalidArgumentException) {
                        // Biarkan data URI apa adanya.
                    }
                }
            } else {
                $image->setAttribute('src', str_replace(url('/'), '', $src ?? ''));
            }
        }

        $res = $dom->saveHTML();

        return str_replace($search, $replace, $res ?? '');
    }

    /**
     * Terapkan extractImages pada sekumpulan teks HTML hasil impor (opsi A-E,
     * baris/kolom menjodohkan). Kunci dipertahankan; opsi dinormalisasi huruf besar
     * supaya sesuai bentuk yang dibaca editor.
     */
    protected function ekstrakGambarSekelompok(mixed $grup, int $bankId, bool $hurufBesar = false): array
    {
        $hasil = [];

        foreach ((array) $grup as $k => $teks) {
            $key = $hurufBesar ? strtoupper((string) $k) : (string) $k;

            $hasil[$key] = match (true) {
                is_string($teks) => $this->extractImages($teks, $bankId),
                is_scalar($teks) => trim((string) $teks),
                default => '',
            };
        }

        return $hasil;
    }

    /**
     * Ambil pasangan kiri-kanan dari bentuk apa pun yang dikirim layar editor:
     * `['left' => [...], 'right' => [...]]`, `['kiri' => .., 'kanan' => ..]`, atau
     * daftar pasangan. Baris yang salah satu sisinya kosong dibuang karena tidak bisa
     * dinilai.
     *
     * @return array{left: array<int, string>, right: array<int, string>}
     */
    protected function pasanganMenjodohkanDariInput(mixed $input): array
    {
        $arr = is_array($input) ? $input : [];
        $kiriList = $arr['left'] ?? $arr['kiri'] ?? null;
        $kananList = $arr['right'] ?? $arr['kanan'] ?? null;

        $pasangan = [];

        if (is_array($kiriList) || is_array($kananList)) {
            $kiriList = array_values((array) $kiriList);
            $kananList = array_values((array) $kananList);

            for ($i = 0; $i < max(count($kiriList), count($kananList)); $i++) {
                $pasangan[] = [$kiriList[$i] ?? '', $kananList[$i] ?? ''];
            }
        } else {
            foreach ($arr as $satu) {
                if (is_array($satu)) {
                    $pasangan[] = [
                        $satu['left'] ?? $satu['kiri'] ?? ($satu[0] ?? ''),
                        $satu['right'] ?? $satu['kanan'] ?? ($satu[1] ?? ''),
                    ];
                }
            }
        }

        $hasil = ['left' => [], 'right' => []];

        foreach ($pasangan as [$kiri, $kanan]) {
            $kiri = trim(strip_tags((string) $kiri));
            $kanan = trim(strip_tags((string) $kanan));

            if ($kiri === '' || $kanan === '') {
                continue;
            }

            $hasil['left'][] = $kiri;
            $hasil['right'][] = $kanan;
        }

        return $hasil;
    }

    /**
     * Kunci Benar/Salah per pernyataan untuk butir pgkk. Editor mengirim
     * `jawaban_pgkk[HURUF]`; CI4 lama mengirim `jawaban_pgkk` sebagai JSON
     * `{"A":"B",...}`, jadi keduanya diterima. Status hanya diminta untuk pernyataan
     * yang benar-benar terisi — baris kosong tidak pernah ditawarkan ke siswa.
     *
     * @param  array<string, string>  $options
     * @return array{kunci: array<string, string>, kurang: array<int, string>}
     */
    protected function kunciBenarSalahDariInput(Request $request, array $options): array
    {
        $input = $request->input('jawaban_pgkk', []);

        if (is_string($input)) {
            $decoded = json_decode($input, true);
            $input = is_array($decoded) ? $decoded : [];
        }

        $input = (array) $input;
        $kunci = [];
        $kurang = [];

        foreach ($options as $huruf => $teks) {
            $huruf = strtoupper((string) $huruf);

            if (trim(strip_tags((string) $teks)) === '') {
                continue;
            }

            $nilai = $input[$huruf] ?? $input[strtolower($huruf)] ?? null;
            $normal = KunciBenarSalah::normalisasi($nilai);

            if ($normal === null) {
                $kurang[] = $huruf;

                continue;
            }

            $kunci[$huruf] = $normal;
        }

        return ['kunci' => $kunci, 'kurang' => $kurang];
    }

    /**
     * Pasangkan tiap baris menjodohkan dengan nama kolom yang dituliskan pada kolom
     * KUNCI ("B,D,F"). Bentuknya disengaja sama dengan yang ditulis editor soal:
     * ['left' => [...], 'right' => [...]] — tanpa itu, butir hasil impor tampil tanpa
     * opsi sama sekali di tabel bank soal dan kosong saat dibuka di editor.
     */
    protected function bangunOpsiMenjodohkan(array $v): array
    {
        $kiri = [];
        $kanan = [];
        $kolom = (array) ($v['kolom'] ?? []);

        foreach ((array) ($v['baris'] ?? []) as $kodeBaris => $teksBaris) {
            $kodeList = preg_split(
                '/[,\s]+/',
                trim((string) ($v['kunci'][$kodeBaris] ?? '')),
                -1,
                PREG_SPLIT_NO_EMPTY
            ) ?: [];

            $pasangan = [];
            foreach ($kodeList as $kode) {
                // Dokumen sering menulis 'A,f'; cocokkan persis dulu, baru huruf besarnya.
                $isi = $kolom[$kode] ?? $kolom[strtoupper($kode)] ?? null;

                if (is_string($isi) && $isi !== '') {
                    $pasangan[] = trim(strip_tags($isi));
                }
            }

            $kiri[] = trim(strip_tags((string) $teksBaris));
            $kanan[] = $pasangan === [] ? '' : implode(', ', $pasangan);
        }

        return ['left' => $kiri, 'right' => $kanan];
    }

    /**
     * Bangun kunci jawaban jenis menjodohkan (matriks baris × kolom).
     * Port 1:1 dari logika CI4 jenis 3.
     */
    protected function buildMatchingKey(array $v): array
    {
        $baris = [];
        $kolom = [];
        $header = ['#'];
        $arrKol = [];

        if (isset($v['kolom']) && is_array($v['kolom'])) {
            foreach ($v['kolom'] as $kdKol => $kol) {
                $kolom[$kdKol] = $kol;
                $header[] = $kol;

                if (isset($v['kunci'])) {
                    foreach ((array) $v['kunci'] as $kdBar => $kdKolVal) {
                        if ($kdKolVal !== '') {
                            // Template mencampur besar-kecil huruf ("A,f"). Matriks harus
                            // sepakat dengan pasangan yang dibangun untuk editor, jadi
                            // kedua sisi dibandingkan dalam huruf besar.
                            $arrKol[$kdBar] = array_map(
                                fn ($kode) => strtoupper(trim((string) $kode)),
                                explode(',', $kdKolVal)
                            );
                        }
                    }
                }
            }
        }

        $baris[] = $header;
        $jwbnBaris = [];

        if (isset($v['baris']) && is_array($v['baris'])) {
            foreach ($v['baris'] as $kdBar => $bar) {
                $jwbn = [];

                if ($kdBar !== '') {
                    $jwbn[] = $bar;
                }

                foreach ($kolom as $kk => $val) {
                    if ($kdBar !== '' && $val !== '' && isset($arrKol[$kdBar])) {
                        $match = in_array(strtoupper((string) $kk), $arrKol[$kdBar], true);
                        $jwbn[] = $match ? '1' : '0';
                    }
                }

                if (count($jwbn) > 0) {
                    $baris[] = $jwbn;
                }

                if ($kdBar !== '') {
                    array_shift($jwbn);
                    $jwbnBaris[$kdBar] = $jwbn;
                }
            }
        }

        $types = [];

        foreach ($jwbnBaris as $brs => $jml) {
            $jmlType = array_count_values((array) $jml);

            if (isset($jmlType[1]) && $jmlType[1] > 1) {
                $types[] = 'checkbox';
            }
        }

        $type = count($types) > 0 ? 'checkbox' : 'radio';
        $jmlBaris = count($baris);
        $jmlKolom = count($baris[0] ?? []);
        $model = $jmlBaris === $jmlKolom ? '1' : '2';

        return [
            'model' => $model,
            'type' => $type,
            'jawaban' => $baris,
        ];
    }

    /**
     * Get Complete Detail of Question Bank (CI4 Parity: cbtbanksoal/get_detail)
     */
    public function getDetailJson(int $id): JsonResponse
    {
        $bank = $this->bankBerwenang($id, [
            'questions' => fn ($q) => $q->orderBy('number'),
            'subject',
            'teacher',
            'kartuSoal',
            'examType',
            'academicYear',
            'academicSemester',
        ]);

        $setting = AppSetting::instance();
        $classrooms = Classroom::all();

        $soalsData = [];
        foreach ($bank->questions as $q) {
            $options = $q->options ?? [];
            $opsiA = $options['a'] ?? ($options['opsi_a'] ?? ($options[0] ?? ''));
            $opsiB = $options['b'] ?? ($options['opsi_b'] ?? ($options[1] ?? ''));
            $opsiC = $options['c'] ?? ($options['opsi_c'] ?? ($options[2] ?? ''));
            $opsiD = $options['d'] ?? ($options['opsi_d'] ?? ($options[3] ?? ''));
            $opsiE = $options['e'] ?? ($options['opsi_e'] ?? ($options[4] ?? ''));

            $jawaban = $q->answer_key;
            if (is_array($jawaban) && count($jawaban) === 1 && isset($jawaban[0])) {
                $jawaban = $jawaban[0];
            }

            $soalsData[] = [
                'id_soal' => $q->id,
                'bank_id' => $q->question_bank_id,
                'nomor_soal' => $q->number,
                'jenis' => $q->question_type->toLegacyId(),
                'question_type' => $q->question_type->value,
                'soal' => $q->content,
                'opsi_a' => $opsiA,
                'opsi_b' => $opsiB,
                'opsi_c' => $opsiC,
                'opsi_d' => $opsiD,
                'opsi_e' => $opsiE,
                'options' => $options,
                'jawaban' => $jawaban,
                'answer_key' => $q->answer_key,
                'bobot' => (float) $q->weight,
                'tingkat' => $q->difficulty,
                'tampilkan' => (int) (bool) $q->tampilkan,
            ];
        }

        $quotas = $bank->getPlannedQuotas();

        $bankData = [
            'id_bank' => $bank->id,
            'id' => $bank->id,
            'bank_kode' => $bank->code,
            'code' => $bank->code,
            'nama_mapel' => $bank->subject?->name ?? 'Mata Pelajaran',
            'nama_guru' => $bank->teacher?->name ?? 'Admin',
            'bank_level' => $bank->level,
            'level' => $bank->level,
            'bank_kelas' => $bank->classrooms_scope,
            'alokasi_waktu' => $bank->duration ?? 90,
            'duration' => $bank->duration ?? 90,
            'opsi' => $bank->options_count ?? ($bank->total_options ?? 5),
            'total_options' => $bank->options_count ?? ($bank->total_options ?? 5),
            'kkm' => $bank->kkm ?? 75,
            'status_soal' => $bank->status_soal ?? 0,
            'tampil_pg' => $quotas['tampil_pg'] ?? ($quotas['pg']['tampil'] ?? 0),
            'bobot_pg' => $quotas['bobot_pg'] ?? ($quotas['pg']['bobot'] ?? 0),
            'tampil_kompleks' => $quotas['tampil_kompleks'] ?? ($quotas['pgk']['tampil'] ?? 0),
            'bobot_kompleks' => $quotas['bobot_kompleks'] ?? ($quotas['pgk']['bobot'] ?? 0),
            'tampil_jodohkan' => $quotas['tampil_jodohkan'] ?? ($quotas['jodohkan']['tampil'] ?? 0),
            'bobot_jodohkan' => $quotas['bobot_jodohkan'] ?? ($quotas['jodohkan']['bobot'] ?? 0),
            'tampil_isian' => $quotas['tampil_isian'] ?? ($quotas['isian']['tampil'] ?? 0),
            'bobot_isian' => $quotas['bobot_isian'] ?? ($quotas['isian']['bobot'] ?? 0),
            'tampil_esai' => $quotas['tampil_esai'] ?? ($quotas['esai']['tampil'] ?? 0),
            'bobot_esai' => $quotas['bobot_esai'] ?? ($quotas['esai']['bobot'] ?? 0),
            'subject' => $bank->subject,
            'teacher' => $bank->teacher,
        ];

        return response()->json([
            'success' => true,
            'bank' => $bankData,
            'soals' => $soalsData,
            'kelas' => $classrooms,
            'setting' => $setting,
            'tp' => [
                'id_tp' => $bank->academic_year_id ?? 1,
                'tahun' => $bank->academicYear?->name ?? '2025/2026',
            ],
            'smt' => [
                'id_smt' => $bank->academic_semester_id ?? 1,
                'nama_smt' => $bank->academicSemester?->name ?? 'SEMESTER GANJIL',
            ],
            'total_siswa' => 0,
        ]);
    }

    /**
     * POST handler for get_detail (CI4 legacy parity).
     */
    public function getDetailPost(Request $request): JsonResponse
    {
        $id = (int) ($request->input('id_bank') ?? $request->input('id'));
        if ($id <= 0) {
            return response()->json(['success' => false, 'message' => 'ID bank soal tidak valid.'], 400);
        }

        return $this->getDetailJson($id);
    }

    /**
     * Check sync status with Kartu Soal (CI4 Parity: api-check-sync)
     */
    public function checkSyncStatus(int $id): JsonResponse
    {
        $bank = $this->bankBerwenang($id, ['kartuSoal.items', 'questions']);
        $hasKartu = (bool) $bank->kartu_soal_id && $bank->kartuSoal;

        if (! $hasKartu) {
            return response()->json([
                'status' => true,
                'data' => [
                    'has_kartu_soal' => false,
                    'kartu_synced' => true,
                    'needs_sync' => false,
                    'message' => 'Bank soal tidak terhubung ke Kartu Soal.',
                ],
            ]);
        }

        $kartu = $bank->kartuSoal;
        $kartuItemsCount = $kartu->items ? $kartu->items->count() : 0;
        $actualQuestionsCount = $bank->questions->count();
        $needsSync = ($kartuItemsCount !== $actualQuestionsCount);

        return response()->json([
            'status' => true,
            'data' => [
                'has_kartu_soal' => true,
                'kartu_synced' => ! $needsSync,
                'kartu_judul' => $kartu->judul ?? 'Kartu Soal',
                'needs_sync' => $needsSync,
                'kartu_items_count' => $kartuItemsCount,
                'actual_questions_count' => $actualQuestionsCount,
            ],
        ]);
    }

    /**
     * Sync Question Bank items with Kartu Soal (CI4 Parity: api-sync-kartu)
     */
    public function syncKartu(Request $request): JsonResponse
    {
        $bankId = (int) ($request->input('id_bank') ?? $request->input('bank_id'));
        $bank = $this->bankBerwenang($bankId, ['kartuSoal.items.soal']);

        if (! $bank->kartu_soal_id || ! $bank->kartuSoal) {
            return response()->json([
                'status' => false,
                'message' => 'Bank soal ini belum dihubungkan dengan kartu soal.',
            ], 422);
        }

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'status' => false,
                'message' => 'Bank Soal sedang aktif dipakai ujian. Butir baru dari kartu soal tidak bisa ditambahkan.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $kartu = $bank->kartuSoal;
        $bertambah = 0;
        $sudahAda = 0;
        $tanpaIsi = 0;

        DB::beginTransaction();
        try {
            foreach ($kartu->items as $idx => $item) {
                // Nomor dan seluruh isi butir diambil dari item kisi-kisi lewat asQuestion(),
                // jalur yang sama dengan generator bank. Nomor dan bentuk soal yang dibaca versi
                // lama (nomor_soal/bentuk_soal) bukan kolom yang ada, jadi setiap butir hasil
                // sinkron lahir sebagai PG bernomor 1..N dengan konten "Soal belum diisi".
                $sumber = $item->asQuestion();
                $nomor = (int) ($item->nomor ?: $idx + 1);

                if (! $sumber || trim(strip_tags((string) $sumber->content)) === '') {
                    $tanpaIsi++;

                    continue;
                }

                $question = Question::firstOrNew([
                    'question_bank_id' => $bank->id,
                    'number' => $nomor,
                ]);

                // Nomor yang sudah terisi tidak pernah ditimpa: guru bisa saja sudah menyunting
                // butir itu, dan sinkronisasi bukan jalur koreksi.
                if ($question->exists) {
                    $sudahAda++;

                    continue;
                }

                $question->question_type = $sumber->question_type;
                $question->content = $sumber->content;
                $question->audio_file = $sumber->audio_file;
                $question->options = $sumber->options;
                $question->answer_key = $sumber->answer_key;
                $question->weight = $sumber->weight ?? 1.00;
                $question->difficulty = (int) ($sumber->difficulty ?? 2);
                $question->bloom_level = $sumber->bloom_level;
                $question->competency_target = $sumber->competency_target
                    ? mb_substr((string) $sumber->competency_target, 0, 255)
                    : null;
                $question->tujuan_pembelajaran_id = $sumber->tujuan_pembelajaran_id;
                $question->save();

                if (! $item->soal_id) {
                    $item->update(['bank_id' => $bank->id, 'soal_id' => $question->id]);
                }

                $bertambah++;
            }

            if ($bertambah > 0) {
                $bank->increment('total_questions', $bertambah);
            }

            DB::commit();

            $ringkasan = "Sinkronisasi selesai: {$bertambah} butir baru dibuat dari kisi-kisi.";

            if ($sudahAda > 0) {
                $ringkasan .= " {$sudahAda} nomor sudah terisi dan tidak diubah.";
            }

            if ($tanpaIsi > 0) {
                $ringkasan .= " {$tanpaIsi} item kisi-kisi belum punya isi butir.";
            }

            return response()->json([
                'status' => true,
                'success' => true,
                'message' => $ringkasan,
                'bertambah' => $bertambah,
                'sudah_ada' => $sudahAda,
                'tanpa_isi' => $tanpaIsi,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Gagal sinkronisasi: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reorder Questions (CI4 Parity: Drag-and-drop table row reorder)
     *
     * Nomor baru selalu hasil penataan ulang nomor yang sudah dipakai baris yang
     * diseret. Klien tidak lagi mengirim nomor: tab detail memuat satu tipe soal
     * saja, jadi nomor kiriman klien (idx + 1) dulu menabrak nomor butir tipe lain
     * di bank yang sama.
     */
    public function reorderQuestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_id' => ['required', 'integer', 'min:1'],
            'question_ids' => ['required', 'array', 'min:2', 'max:500'],
            'question_ids.*' => ['required', 'integer', 'min:1'],
        ], [
            'question_ids.min' => 'Pilih minimal dua butir soal untuk mengubah urutan.',
        ]);

        $bank = $this->bankBerwenang((int) $validated['bank_id']);

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang aktif dipakai ujian. Urutan butir tidak bisa diubah.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $idButir = collect($validated['question_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        // Hanya butir milik bank ini yang boleh ditata ulang; id asing membuat
        // jumlah hasil baca lebih kecil dari id yang diminta.
        $butir = Question::where('question_bank_id', $bank->id)
            ->whereIn('id', $idButir)
            ->get()
            ->keyBy('id');

        if ($butir->count() !== $idButir->count()) {
            return response()->json([
                'success' => false,
                'message' => 'Ada butir soal yang bukan milik bank soal ini.',
            ], 422);
        }

        $slotNomor = $butir->pluck('number')->map(fn ($n) => (int) $n)->sort()->values();

        DB::transaction(function () use ($idButir, $slotNomor, $butir) {
            foreach ($idButir as $i => $id) {
                $question = $butir->get($id);
                $nomorBaru = (int) $slotNomor[$i];

                if ((int) $question->number !== $nomorBaru) {
                    $question->update(['number' => $nomorBaru]);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Urutan butir soal berhasil diperbarui.',
            'questions' => $butir->map(fn (Question $q) => [
                'id' => $q->id,
                'number' => (int) $q->number,
            ])->values(),
        ]);
    }

    /**
     * Pilih butir yang dikirim ke ujian (port CI4 Cbtbanksoal::saveSelected).
     *
     * Bedanya dengan aslinya dan alasannya:
     * - Kesamaan jumlah terpilih dengan kuota tampil ditegakkan di server. CI4 hanya
     *   memeriksa di browser (detail.php: `checked !== parseInt(jmlPgTampil)`), jadi
     *   permintaan yang dikirim langsung bisa membuat bank "selesai" dengan jumlah
     *   butir ujian yang salah.
     * - Id yang bukan milik kelompok jenis ini ditolak. CI4 me-reset per (bank, jenis)
     *   lalu menyalakan id tanpa filter jenis, sehingga id silang bisa menyalakan
     *   butir jenis lain di atas kuotanya.
     * - Hanya `status_soal` yang disinkronkan; port ini tidak punya kolom `status`
     *   ganda pada question_banks.
     */
    public function saveTampilkan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_id' => ['required', 'integer', 'min:1'],
            'jenis' => ['required', 'integer'],
            'soal' => ['nullable', 'array', 'max:500'],
            'soal.*' => ['required', 'integer', 'min:1'],
        ]);

        $bank = $this->bankBerwenang((int) $validated['bank_id']);

        $kelompok = QuestionBank::kelompokTampilDariJenis((int) $validated['jenis']);

        if (! $kelompok) {
            return response()->json([
                'success' => false,
                'message' => 'Jenis soal tidak dikenal.',
            ], 422);
        }

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang aktif dipakai ujian. Butir yang dikirim ke ujian tidak bisa diubah.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $terpilih = collect($validated['soal'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $butirBank = Question::where('question_bank_id', $bank->id)
            ->whereIn('id', $terpilih)
            ->pluck('question_type', 'id');

        if ($butirBank->count() !== $terpilih->count()) {
            return response()->json([
                'success' => false,
                'message' => 'Ada butir soal yang bukan milik bank soal ini.',
            ], 422);
        }

        $salahJenis = $butirBank
            ->filter(fn ($tipe) => Kartusoal::quotaKey(QuestionBank::tipeNilai($tipe)) !== $kelompok['bucket'])
            ->count();

        if ($salahJenis > 0) {
            return response()->json([
                'success' => false,
                'message' => "Ada butir yang bukan jenis {$kelompok['nama']}. Pilih butir dari tab yang sama.",
            ], 422);
        }

        $tersimpan = Question::where('question_bank_id', $bank->id)
            ->whereIn('question_type', $kelompok['tipe'])
            ->count();

        $target = $bank->targetTampil((int) $kelompok['jenis']);

        if ($target > 0 && $target > $tersimpan) {
            return response()->json([
                'success' => false,
                'message' => "Kuota tampil {$kelompok['nama']} ({$target} butir) melebihi butir tersimpan ({$tersimpan}). Tambah butir dulu di editor soal.",
            ], 422);
        }

        if ($target > 0 && $terpilih->count() !== $target) {
            return response()->json([
                'success' => false,
                'message' => "Butir {$kelompok['nama']} terpilih harus tepat {$target} sesuai kuota tampil (terkirim: {$terpilih->count()}).",
            ], 422);
        }

        // Jangan pernah meninggalkan bank tanpa satu pun butir: jadwal yang menunjuk
        // bank ini akan mengirim ujian kosong, dan itu baru terlihat saat siswa masuk.
        $tampilSekarang = $bank->hitungTampil();
        $proyeksiTampil = array_sum($tampilSekarang)
            - ($tampilSekarang[$kelompok['bucket']] ?? 0)
            + $terpilih->count();

        if ($proyeksiTampil === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Setidaknya satu butir harus tetap dikirim ke ujian — jadwal pada bank ini akan berisi nol soal.',
            ], 422);
        }

        DB::transaction(function () use ($bank, $kelompok, $terpilih) {
            Question::where('question_bank_id', $bank->id)
                ->whereIn('question_type', $kelompok['tipe'])
                ->update(['tampilkan' => false]);

            if ($terpilih->isNotEmpty()) {
                Question::where('question_bank_id', $bank->id)
                    ->whereIn('id', $terpilih)
                    ->update(['tampilkan' => true]);
            }
        });

        $cek = $bank->periksaKelengkapanTampil();
        $bank->update(['status_soal' => $cek['selesai'] ? 1 : 0]);

        return response()->json([
            'success' => true,
            'status' => true,
            'message' => 'Butir yang dikirim ke ujian berhasil disimpan.',
            'check' => $terpilih->count(),
            'target' => $target,
            'bank_selesai' => $cek['selesai'],
            'status_soal' => $cek['selesai'] ? 1 : 0,
            'rincian' => $cek['rincian'],
            'total_tampil' => $bank->totalTampil(),
        ]);
    }

    /**
     * Generate Questions with AI (CI4 Parity: cbtbanksoal/generate_ai)
     */
    public function generateAi(Request $request): JsonResponse
    {
        $bankId = (int) $request->input('bank_id');
        $topik = trim((string) ($request->input('topic') ?? $request->input('topik') ?? ''));

        $tipeRaw = $request->input('tipe_soal', 1);
        $tipe = is_numeric($tipeRaw)
            ? (int) $tipeRaw
            : (QuestionType::fromLegacy($tipeRaw)?->toLegacyId() ?? 1);
        $tipe = max(1, min(5, $tipe));

        $subtipePg2 = strtolower(trim((string) ($request->input('subtipe_pg2') ?? 'pgk')));
        if (! in_array($subtipePg2, ['pgk', 'pgkk'], true)) {
            $subtipePg2 = 'pgk';
        }
        // Bentuk hanya bermakna untuk tipe 2; echoing subtipe untuk tipe lain akan
        // membuat editor membuka modal dengan bentuk yang tidak ada artinya.
        if ($tipe !== 2) {
            $subtipePg2 = 'pgk';
        }

        $jumlah = max(1, min(5, (int) ($request->input('jumlah_soal') ?? 1)));
        $kesulitan = $this->normalizeAiDifficulty($request->input('tingkat_kesulitan', 2));
        $stimulus = (string) ($request->input('tipe_stimulus') ?? $request->input('jenis_stimulus') ?? 'kasus_kontekstual');
        $fokus = trim((string) ($request->input('fokus_kompetensi') ?? ''));
        $indikator = trim((string) ($request->input('indikator') ?? ''));
        $levelAkm = trim((string) ($request->input('level_akm') ?? ''));
        $konteksAkm = trim((string) ($request->input('konteks_akm') ?? ''));
        $bloomLevel = trim((string) ($request->input('bloom_level') ?? ''));
        $modeSoal = trim((string) ($request->input('mode_soal') ?? ''));
        $interactionType = strtolower(trim((string) ($request->input('interaction_type') ?? '')));
        if (! in_array($interactionType, ['numberline', 'hotspot'], true)) {
            $interactionType = '';
        }
        $hotspotImageUrl = trim((string) ($request->input('hotspot_image_url') ?? ''));

        $bank = $this->bankBerwenangJikaAda($bankId, ['subject']);
        $mapelNama = $bank?->subject?->name ?? 'Umum';
        $tingkatKelas = trim((string) ($bank?->level ?? ''));

        $prompt = $this->buildAiQuestionPrompt(
            $mapelNama,
            $topik,
            $tipe,
            $jumlah,
            $kesulitan,
            $this->aiStimulusLabel($stimulus),
            $fokus,
            $subtipePg2,
            [
                'indikator' => $indikator,
                'level_akm' => $levelAkm,
                'konteks_akm' => $konteksAkm,
                'bloom_level' => $bloomLevel,
                'mode_soal' => $modeSoal,
                'tingkat' => $tingkatKelas,
                'interaction_type' => $interactionType,
                'hotspot_image_url' => $hotspotImageUrl,
            ]
        );

        $preview = [];
        $usedFallback = false;
        $fallbackReason = null;

        $aiModelChoice = trim((string) ($request->input('ai_model') ?? 'auto'));

        // Panggil Gemini bila API key tersedia. Bila gagal/kosong, editor tetap
        // diisi generator template (lihat fallbackAiItems) agar alur tidak putus.
        // Kunci pribadi guru (portal mandiri) dipakai bila ada; tanpa itu jatuh ke kunci sistem.
        $apiKey = $this->aiKeys->forUser($request->user());
        if ($apiKey === '') {
            $usedFallback = true;
            $fallbackReason = 'Kunci API Gemini belum diisi. Tambahkan AI_GEMINI_API_KEY di .env atau simpan kunci pribadi di menu Profil.';
        } else {
            try {
                $items = $this->callGeminiJson($apiKey, $prompt, $aiModelChoice);
                $preview = $this->normalizeAiItems($items, $tipe, $jumlah, $subtipePg2, $interactionType, $hotspotImageUrl);
                if (empty($preview)) {
                    $usedFallback = true;
                    $fallbackReason = 'Respons AI tidak menghasilkan butir soal yang valid.';
                }
            } catch (\Throwable $e) {
                $usedFallback = true;
                $fallbackReason = 'Gagal memanggil Gemini AI: '.$e->getMessage();
                Log::warning('Gemini AI generation failed, falling back to template generator: '.$e->getMessage());
            }
        }

        // Fallback: generator template agar editor tetap terisi saat AI belum siap.
        if (empty($preview)) {
            $usedFallback = true;
            $preview = $this->fallbackAiItems($mapelNama, $topik, $tipe, $jumlah, $kesulitan, $subtipePg2, $interactionType, $hotspotImageUrl);
        }

        return response()->json([
            'success' => true,
            'tipe_soal' => $tipe,
            'subtipe_pg2' => $subtipePg2,
            'fallback' => $usedFallback,
            'fallback_reason' => $fallbackReason,
            'preview' => $preview,
        ]);
    }

    /**
     * Save AI Generated Questions to Question Bank (CI4 Parity: cbtbanksoal/save_ai_generated)
     */
    public function saveAiGenerated(Request $request): JsonResponse
    {
        $bankId = (int) $request->input('bank_id');
        $bank = $this->bankBerwenang($bankId);

        $tipeRaw = $request->input('tipe_soal', 1);
        $tipe = is_numeric($tipeRaw) ? (int) $tipeRaw : (QuestionType::fromLegacy($tipeRaw)?->toLegacyId() ?? 1);

        // PG Kompleks punya dua bentuk; tipe numerik 2 saja tidak cukup karena
        // pgkk dan pgk sama-sama memakai legacy id 2.
        $bentukPg2 = $tipe === 2 && strtolower(trim((string) $request->input('subtipe_pg2', 'pgk'))) === 'pgkk'
            ? 'pgkk'
            : 'pgk';

        $qType = $bentukPg2 === 'pgkk'
            ? QuestionType::TRUE_FALSE_MATRIX
            : (QuestionType::fromLegacy($tipe) ?? QuestionType::SINGLE_CHOICE);

        $generated = $request->input('generated');
        if (is_string($generated)) {
            $generated = json_decode($generated, true) ?? [];
        }

        if (empty($generated)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada butir soal yang dapat disimpan.'], 400);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $nomorSoalPost = (int) ($request->input('nomor_soal') ?? 0);
        $replaceActive = (int) ($request->input('replace_active') ?? 0);
        $linkStimulusGroup = (int) ($request->input('link_stimulus_group') ?? 0) === 1;

        $newCount = count($generated) - (($replaceActive === 1 && $nomorSoalPost > 0) ? 1 : 0);

        if ($newCount > 0 && $violation = $this->quotaViolation($bank, $qType, $newCount)) {
            return response()->json(['success' => false, 'message' => $violation], 422);
        }

        DB::beginTransaction();
        try {
            $currentMaxNumber = Question::where('question_bank_id', $bankId)->max('number') ?? 0;
            $savedCount = 0;
            $firstSavedParentId = null;

            foreach ($generated as $idx => $item) {
                if (! is_array($item)) {
                    continue;
                }

                if ($idx === 0 && $replaceActive === 1 && $nomorSoalPost > 0) {
                    $question = Question::firstOrNew([
                        'question_bank_id' => $bankId,
                        'number' => $nomorSoalPost,
                    ]);
                } else {
                    $currentMaxNumber++;
                    $question = new Question;
                    $question->question_bank_id = $bankId;
                    $question->number = $currentMaxNumber;
                }

                $itemStimulus = trim((string) ($item['stimulus'] ?? ''));

                $question->question_type = $qType;
                $question->content = $item['soal'] ?? '<p>Butir soal AI</p>';
                if ($linkStimulusGroup && $idx > 0 && $firstSavedParentId !== null) {
                    $question->parent_id = $firstSavedParentId;
                    $question->stimulus = null;
                } else {
                    $question->parent_id = null;
                    $question->stimulus = $itemStimulus !== '' ? $itemStimulus : null;
                }
                if (! $question->exists) {
                    $question->weight = 1.0;
                }
                $question->difficulty = (int) ($item['kesulitan'] ?? 2);
                if ($request->filled('bloom_level')) {
                    $question->bloom_level = (string) $request->input('bloom_level');
                }
                if ($request->filled('tujuan_pembelajaran_id') && empty($question->tujuan_pembelajaran_id)) {
                    $question->tujuan_pembelajaran_id = (int) $request->input('tujuan_pembelajaran_id');
                }

                // Struktur options & answer_key menyesuaikan tipe soal sehingga
                // butir hasil AI dapat dibuka kembali dengan benar di editor.
                [$options, $answerKey] = $this->mapAiItemForStorage($tipe, $item, $bentukPg2);
                $question->options = $options;
                $question->answer_key = $answerKey;

                $itemInteractionType = strtolower(trim((string) ($item['interaction_type'] ?? '')));
                $itemInteractionData = $item['interaction_data'] ?? null;
                if (in_array($itemInteractionType, ['numberline', 'hotspot'], true) && is_array($itemInteractionData)) {
                    $question->interaction_type = $itemInteractionType;
                    $question->interaction_data = $itemInteractionData;
                    if (empty($question->answer_key)) {
                        $fallbackKey = (string) ($itemInteractionData['correct_value'] ?? $itemInteractionData['correct_region'] ?? 'interactive');
                        $question->answer_key = [$fallbackKey];
                    }
                } else {
                    $question->interaction_type = null;
                    $question->interaction_data = null;
                }

                $question->save();
                if ($idx === 0 && $itemStimulus !== '' && $question->parent_id === null) {
                    $firstSavedParentId = $question->id;
                }
                $savedCount++;
            }

            DB::commit();

            // Sinkronkan penghitung & status bank soal seperti alur simpan manual.
            $totalCreated = $bank->questions()->count();
            $targetCount = $bank->getTotalTargetCount();
            $bank->update([
                'total_questions' => $totalCreated,
                'status_soal' => ($targetCount > 0 && $totalCreated >= $targetCount) ? 1 : $bank->status_soal,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Berhasil menyimpan {$savedCount} butir soal ke dalam bank soal.",
                'total_created' => $totalCreated,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Gagal menyimpan soal AI: '.$e->getMessage()], 500);
        }
    }

    /**
     * Generate Similar Questions (CI4 Parity: cbtbanksoal/generate_similar_ai)
     */
    public function generateSimilarAi(Request $request): JsonResponse
    {
        $idSoal = (int) $request->input('id_soal');
        $sourceQuestion = Question::findOrFail($idSoal);

        // Butir sumber ikut terbaca di prompt, jadi cek dulu bank induknya; generator
        // serupa tidak boleh dipakai guru untuk mengintip soal bank guru lain.
        $this->bankBerwenang((int) $sourceQuestion->question_bank_id);

        $request->merge([
            'topic' => strip_tags(substr($sourceQuestion->content, 0, 150)),
            'tipe_soal' => $sourceQuestion->question_type->toLegacyId(),
            'subtipe_pg2' => $sourceQuestion->adalahBenarSalah() ? 'pgkk' : 'pgk',
            'tingkat_kesulitan' => $sourceQuestion->difficulty ?? 2,
        ]);

        return $this->generateAi($request);
    }

    /**
     * Normalisasi tingkat kesulitan AI menjadi skala 1..3.
     * Menerima angka, kata (mudah/sedang/sulit), maupun kode Bloom (C1..C6).
     */
    private function normalizeAiDifficulty(mixed $value): int
    {
        if (is_numeric($value)) {
            return max(1, min(3, (int) $value));
        }

        return match (strtolower(trim((string) $value))) {
            'mudah', 'rendah', 'dasar', 'low', 'c1', 'c2' => 1,
            'sulit', 'sukar', 'tinggi', 'hots', 'high', 'c5', 'c6' => 3,
            default => 2,
        };
    }

    /**
     * Label stimulus (bahasa manusia) yang disuntikkan ke prompt AI.
     */
    private function aiStimulusLabel(string $key): string
    {
        return match (strtolower(trim($key))) {
            'data_tabel', 'data_tabel_infografis' => 'Tabel Data & Statistika (wajib menyajikan tabel HTML rapi berjudul dan bersumber)',
            'grafik_diagram_svg' => 'Grafik / Diagram Vektor (wajib inline SVG dengan label nilai pada setiap data)',
            'teks_narasi', 'teks_info_dialog_grafik' => 'Teks Informasi, Narasi Ilmiah, atau Dialog Faktual',
            'teks_fiksi_sastra' => 'Teks Fiksi / Sastra',
            default => 'Kasus Kontekstual Dunia Nyata',
        };
    }

    /**
     * Susun prompt Gemini sesuai tipe soal 1..5 (parity CI4 constructPrompt).
     */
    private function buildAiQuestionPrompt(
        string $mapel,
        string $topik,
        int $tipe,
        int $jumlah,
        int $kesulitan,
        string $stimulusLabel,
        string $fokus = '',
        string $subtipePg2 = 'pgk',
        array $opsi = []
    ): string {
        $bloomMap = [
            'C1' => 'C1 (Mengingat — menyebutkan/mengidentifikasi fakta atau definisi)',
            'C2' => 'C2 (Memahami — menjelaskan, menafsirkan, atau menyimpulkan)',
            'C3' => 'C3 (Menerapkan — menggunakan konsep/prosedur pada situasi baru)',
            'C4' => 'C4 (Menganalisis — menguraikan hubungan, sebab-akibat, atau struktur)',
            'C5' => 'C5 (Mengevaluasi — menilai, membandingkan argumen, atau mengambil keputusan)',
            'C6' => 'C6 (Mencipta — merancang solusi, hipotesis, atau gagasan baru)',
        ];
        $bloomCode = strtoupper(trim((string) ($opsi['bloom_level'] ?? '')));
        $bloom = $bloomMap[$bloomCode]
            ?? ([1 => $bloomMap['C2'], 2 => $bloomMap['C4'], 3 => $bloomMap['C5']][$kesulitan] ?? $bloomMap['C4']);

        $level = [1 => 'Rendah / Mudah', 2 => 'Sedang / Standar Nasional', 3 => 'Tinggi / HOTS'][$kesulitan] ?? 'Sedang / Standar Nasional';
        $materi = $topik !== '' ? $topik : ('materi umum mata pelajaran '.$mapel);

        $levelAkmRaw = (string) ($opsi['level_akm'] ?? 'otomatis');
        $levelAkmLabel = match ($levelAkmRaw) {
            'L1' => 'L1 — Pemahaman (menemukan/menginterpretasi informasi tersurat)',
            'L2' => 'L2 — Penerapan (mengaplikasikan konsep pada konteks)',
            'L3' => 'L3 — Penalaran (menganalisis, mengevaluasi, dan menyimpulkan secara mendalam)',
            default => "Otomatis mengikuti level Bloom {$bloomCode}",
        };

        $konteksAkmRaw = (string) ($opsi['konteks_akm'] ?? 'otomatis');
        $konteksAkmLabel = match ($konteksAkmRaw) {
            'personal' => 'Personal (kehidupan sehari-hari, hobi, sekolah, keluarga)',
            'sosial_budaya' => 'Sosial Budaya (masyarakat, budaya, lingkungan sosial, kewarganegaraan)',
            'saintifik' => 'Saintifik (fenomena alam, sains, teknologi, data empiris)',
            default => 'Campuran seimbang antara konteks Personal, Sosial Budaya, dan Saintifik',
        };

        $modeSoal = (string) ($opsi['mode_soal'] ?? 'akm');
        $modeLabel = match ($modeSoal) {
            'akm' => 'Asesmen Nasional / AKM (wajib memuat stimulus kontekstual bermakna dengan pertanyaan berbasis penalaran)',
            'hots' => 'HOTS / Penalaran Tingkat Tinggi (menuntut transfer konsep, analisis multi-langkah, atau evaluasi kritis)',
            default => 'Reguler / Standar Sekolah (ringkas, jelas, kontekstual, langsung menguji indikator)',
        };

        $isEnglishSubject = str_contains(mb_strtolower($mapel), 'inggris') || str_contains(mb_strtolower($mapel), 'english');
        $bahasaInstruksi = $isEnglishSubject
            ? 'Karena mata pelajaran adalah Bahasa Inggris, seluruh teks stimulus, pertanyaan, dan opsi jawaban WAJIB ditulis dalam Bahasa Inggris yang alami dan gramatikal (kecuali jika indikator secara eksplisit meminta terjemahan).'
            : 'Gunakan Bahasa Indonesia baku (EYD V), jelas, komunikatif, dan tidak ambigu.';

        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan (Assessment Specialist) Kurikulum Merdeka & Asesmen Nasional (AKM).\n\n";
        $prompt .= "TUGAS: Buat {$jumlah} butir soal berkualitas tinggi yang TEPAT MENGUKUR indikator berikut.\n";
        $prompt .= "- Mata Pelajaran: {$mapel}\n";
        if (! empty($opsi['tingkat'])) {
            $prompt .= "- Tingkat / Kelas: Kelas {$opsi['tingkat']}\n";
        }
        $prompt .= "- Topik / Materi: {$materi}\n";
        if (! empty($opsi['indikator'])) {
            $prompt .= "- Indikator / Tujuan Pembelajaran (WAJIB menjadi acuan utama soal): {$opsi['indikator']}\n";
        }
        $prompt .= "- Taksonomi Bloom / Kesulitan: {$bloom} ({$level})\n";
        $prompt .= "- Level AKM: {$levelAkmLabel}\n";
        $prompt .= "- Konteks AKM: {$konteksAkmLabel}\n";
        $prompt .= "- Mode Soal: {$modeLabel}\n";
        $prompt .= "- Jenis Stimulus: {$stimulusLabel}\n";
        if ($fokus !== '') {
            $prompt .= "- Fokus Kompetensi: {$fokus}\n";
        }

        $prompt .= "\nSTANDAR KUALITAS:\n";
        $prompt .= "1. PISAHKAN 'stimulus' dan 'soal':\n";
        $prompt .= "   - Properti 'stimulus': berisi teks wacana, kasus, tabel, data, atau kutipan kontekstual dalam HTML rapi (tanpa kalimat pertanyaan) sesuai jenis stimulus ({$stimulusLabel}) dan konteks ({$konteksAkmLabel}). Jika soal tidak memerlukan wacana/konteks tambahan, isi dengan string kosong \"\".\n";
        $prompt .= "   - Properti 'soal': berisi HANYA kalimat pertanyaan atau perintah inti dalam HTML (misal <p>...</p>), TANPA mengulang teks stimulus.\n";
        $prompt .= "2. Soal HARUS mengukur ketercapaian Indikator / TP yang diberikan dan menggunakan kata kerja operasional sesuai {$bloom}.\n";
        $prompt .= "3. Pengecoh (distractor) harus logis, homogen, panjang kalimatnya seimbang dengan kunci jawaban, dan mewakili miskonsepsi yang realistis.\n";
        $prompt .= "4. {$bahasaInstruksi}\n\n";

        $prompt .= $this->aiTypeFormatInstruction($tipe, $subtipePg2)."\n\n";

        $interactionType = (string) ($opsi['interaction_type'] ?? '');
        if ($interactionType === 'numberline') {
            $prompt .= "MODE INTERAKTIF AKM: NUMBER LINE (GARIS BILANGAN).\n"
                ."Setiap objek JSON WAJIB menyertakan properti 'interaction_data' berisi: "
                ."{\"min\":0,\"max\":100,\"step\":5,\"correct_value\":45,\"tolerance\":0} (sesuaikan rentang angka & kunci dengan pertanyaan).\n"
                ."Pertanyaan harus meminta siswa menentukan/menempatkan nilai tepat pada garis bilangan.\n\n";
        } elseif ($interactionType === 'hotspot') {
            $imgHint = ! empty($opsi['hotspot_image_url']) ? $opsi['hotspot_image_url'] : 'https://placehold.co/600x360?text=Gambar+Hotspot';
            $prompt .= "MODE INTERAKTIF AKM: HOTSPOT (KLIK AREA PADA GAMBAR).\n"
                ."Setiap objek JSON WAJIB menyertakan properti 'interaction_data' berisi: "
                ."{\"image_url\":\"{$imgHint}\",\"regions\":[{\"id\":\"r1\",\"shape\":\"rect\",\"coords\":[30,30,140,110]},{\"id\":\"r2\",\"shape\":\"rect\",\"coords\":[180,30,290,110]},{\"id\":\"r3\",\"shape\":\"rect\",\"coords\":[330,30,440,110]}],\"correct_region\":\"r1\"}.\n"
                ."Pertanyaan harus meminta siswa mengklik area/bagian tertentu pada gambar.\n\n";
        }

        $prompt .= "ATURAN OUTPUT:\n";
        $prompt .= "1. Balas HANYA JSON array valid berisi {$jumlah} objek.\n";
        $prompt .= "2. JANGAN sertakan teks pembuka, penjelasan, atau markdown triple backticks.\n";

        return $prompt;
    }

    /**
     * Instruksi format JSON per tipe soal.
     */
    private function aiTypeFormatInstruction(int $tipe, string $subtipePg2 = 'pgk'): string
    {
        return match (true) {
            $tipe === 2 && $subtipePg2 === 'pgkk' => "TIPE SOAL: PG Kompleks Benar/Salah (setiap pernyataan dinilai terpisah).\n"
                ."Setiap objek berisi 'stimulus' (teks/konteks HTML atau \"\"), 'soal' (pertanyaan inti HTML), dan 4-5 pernyataan pada 'opsi'.\n"
                ."FORMAT JSON: [{\"stimulus\":\"<p>Teks stimulus...</p>\",\"soal\":\"<p>Pertanyaan inti...</p>\",\"opsi\":{\"a\":\"Pernyataan 1\",\"b\":\"Pernyataan 2\",\"c\":\"Pernyataan 3\",\"d\":\"Pernyataan 4\",\"e\":\"Pernyataan 5\"},\"jawaban\":{\"a\":\"B\",\"b\":\"S\",\"c\":\"B\",\"d\":\"S\",\"e\":\"B\"}}]\n"
                ."PENTING: 'jawaban' WAJIB objek yang memetakan SETIAP huruf opsi ke \"B\" (benar) atau \"S\" (salah); tidak boleh ada huruf yang terlewat, dan jangan isi seluruhnya dengan \"B\".",
            $tipe === 2 => "TIPE SOAL: PG Kompleks (pilih beberapa jawaban benar, minimal 2 kunci).\n"
                ."Setiap objek berisi 'stimulus' (teks/konteks HTML atau \"\"), 'soal' (pertanyaan inti HTML), dan 4-5 pernyataan pada 'opsi'.\n"
                ."FORMAT JSON: [{\"stimulus\":\"<p>Teks stimulus...</p>\",\"soal\":\"<p>Pertanyaan inti...</p>\",\"opsi\":{\"a\":\"Pernyataan 1\",\"b\":\"Pernyataan 2\",\"c\":\"Pernyataan 3\",\"d\":\"Pernyataan 4\",\"e\":\"Pernyataan 5\"},\"jawaban\":[\"a\",\"c\"]}]\n"
                ."PENTING: 'jawaban' WAJIB array huruf opsi yang benar (2-4 huruf).",
            $tipe === 3 => "TIPE SOAL: Menjodohkan.\n"
                ."Sajikan 'stimulus' (jika ada), 'soal' (perintah inti), dan 4-5 pasangan yang saling berkaitan.\n"
                .'FORMAT JSON: [{"stimulus":"<p>Teks stimulus...</p>","soal":"<p>Pasangkan istilah berikut...</p>","pairs":[{"kiri":"Istilah A","kanan":"Pasangan A"}]}]',
            $tipe === 4 => "TIPE SOAL: Isian Singkat.\n"
                ."KETENTUAN: Jawaban WAJIB terdiri dari TEPAT SATU KATA, singkat dan presisi.\n"
                .'FORMAT JSON: [{"stimulus":"<p>Teks stimulus...</p>","soal":"<p>Pertanyaan inti...</p>","jawaban":"satu kata"}]',
            $tipe === 5 => "TIPE SOAL: Uraian / Esai.\n"
                ."KETENTUAN: 'jawaban' berisi uraian jawaban dalam HTML; JANGAN sertakan rubrik atau pedoman penskoran.\n"
                .'FORMAT JSON: [{"stimulus":"<p>Teks stimulus...</p>","soal":"<p>Pertanyaan inti...</p>","jawaban":"<p>uraian jawaban</p>"}]',
            default => "TIPE SOAL: Pilihan Ganda (A-E).\n"
                ."ATURAN: Sebarkan kunci jawaban secara merata di antara a/b/c/d/e, jangan selalu 'c'.\n"
                .'FORMAT JSON: [{"stimulus":"<p>Teks stimulus...</p>","soal":"<p>Pertanyaan inti...</p>","opsi_a":"...","opsi_b":"...","opsi_c":"...","opsi_d":"...","opsi_e":"...","jawaban":"b"}]',
        };
    }

    /**
     * Panggil Gemini dan uraikan hasilnya menjadi array butir soal.
     * Retry mengikuti konfigurasi ai.gemini.*; melempar exception bila gagal.
     */
    private function callGeminiJson(string $apiKey, string $prompt, string $aiModelChoice = 'auto'): array
    {
        $settingModel = '';
        try {
            $settingModel = trim((string) (\App\Models\AppSetting::instance()->gemini_model ?? ''));
        } catch (\Throwable) {
            $settingModel = '';
        }
        $defaultModel = $settingModel !== '' ? $settingModel : (string) config('ai.gemini.model', 'gemini-2.5-flash');
        $model = match ($aiModelChoice) {
            'flash_lite' => 'gemini-2.5-flash-lite',
            'flash' => 'gemini-2.5-flash',
            default => $defaultModel,
        };
        $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";

        $timeout = (int) config('ai.gemini.timeout', 30);
        $maxRetries = max(1, (int) config('ai.gemini.max_retries', 3));
        $retryDelay = max(1, (int) config('ai.gemini.retry_base_delay', 2));

        $generationConfig = [
            'response_mime_type' => 'application/json',
            'temperature' => 0.8,
        ];

        if (str_starts_with($model, 'gemini-2.5')) {
            $generationConfig['thinkingConfig'] = ['thinkingBudget' => 0];
        }

        $payload = [
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => $generationConfig,
        ];

        $lastError = null;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = Http::timeout($timeout)->post($url, $payload);

                if ($response->successful()) {
                    $parts = $response->json('candidates.0.content.parts');
                    $text = is_array($parts)
                        ? collect($parts)
                            ->reject(fn ($part) => is_array($part) && ($part['thought'] ?? false) === true)
                            ->pluck('text')
                            ->filter(fn ($item) => is_string($item) && $item !== '')
                            ->implode('')
                        : (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $items = $this->parseAiJson($text);
                    if (! empty($items)) {
                        return $items;
                    }
                    throw new \RuntimeException('Respons AI tidak memuat butir soal yang valid.');
                }

                $lastError = 'HTTP '.$response->status().' - '.mb_substr($response->body(), 0, 300);
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
            }

            if ($attempt < $maxRetries) {
                sleep($retryDelay * $attempt);
            }
        }

        throw new \RuntimeException('Gagal memanggil Gemini AI: '.($lastError ?? 'penyebab tidak diketahui'));
    }

    /**
     * Uraikan teks JSON dari AI (toleran terhadap markdown fence & pembungkus objek).
     */
    private function parseAiJson(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            return [];
        }

        $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $text) ?? $text;

        $decoded = json_decode($text, true);
        if (! is_array($decoded)) {
            $start = strpos($text, '[');
            $end = strrpos($text, ']');
            if ($start !== false && $end !== false && $end > $start) {
                $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
            }
        }

        if (! is_array($decoded)) {
            return [];
        }

        if (isset($decoded['items']) && is_array($decoded['items'])) {
            return $decoded['items'];
        }
        if (isset($decoded['preview']) && is_array($decoded['preview'])) {
            return $decoded['preview'];
        }
        if (isset($decoded['soal'])) {
            return [$decoded];
        }

        return array_values(array_filter($decoded, 'is_array'));
    }

    /**
     * Normalisasi keluaran AI ke format baku per tipe (kontrak sama dengan view editor).
     */
    private function normalizeAiItems(
        array $items,
        int $tipe,
        int $jumlah,
        string $subtipePg2 = 'pgk',
        string $interactionType = '',
        string $hotspotImageUrl = ''
    ): array {
        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $stimulus = trim((string) ($item['stimulus'] ?? $item['wacana'] ?? ''));
            $soal = trim((string) ($item['soal'] ?? $item['question'] ?? ''));
            if ($soal === '') {
                continue;
            }

            // Fallback jika model membungkus stimulus di awal 'soal' dengan <div class="stimulus">...</div>
            if ($stimulus === '' && preg_match('/^\s*<div[^>]*class=["\'][^"\']*stimulus[^"\']*["\'][^>]*>(.*?)<\/div>\s*(.*)$/is', $soal, $m)) {
                $stimulus = trim($m[1]);
                $remainingSoal = trim($m[2]);
                if ($remainingSoal !== '') {
                    $soal = $remainingSoal;
                }
            }

            $entry = match (true) {
                $tipe === 2 && $subtipePg2 === 'pgkk' => $this->normalizeAiPgkkItem($item, $soal),
                $tipe === 2 => $this->normalizeAiPgkItem($item, $soal),
                $tipe === 3 => $this->normalizeAiMatchingItem($item, $soal),
                $tipe === 4 => ['soal' => $soal, 'jawaban' => $this->firstWord((string) ($item['jawaban'] ?? ''))],
                $tipe === 5 => ['soal' => $soal, 'jawaban' => (string) ($item['jawaban'] ?? '')],
                default => $this->normalizeAiPgItem($item, $soal),
            };
            $entry['stimulus'] = $stimulus;

            $effInteractionType = $interactionType !== ''
                ? $interactionType
                : strtolower(trim((string) ($item['interaction_type'] ?? '')));
            if (in_array($effInteractionType, ['numberline', 'hotspot'], true)) {
                $rawInteractionData = is_array($item['interaction_data'] ?? null) ? $item['interaction_data'] : [];
                $entry['interaction_type'] = $effInteractionType;
                $entry['interaction_data'] = $this->normalizeAiInteractionData($effInteractionType, $rawInteractionData, $hotspotImageUrl);
            }

            $normalized[] = $entry;

            if (count($normalized) >= $jumlah) {
                break;
            }
        }

        return $normalized;
    }

    private function normalizeAiInteractionData(string $type, array $raw, string $hotspotImageUrl = ''): array
    {
        if ($type === 'numberline') {
            $min = (float) ($raw['min'] ?? 0);
            $max = (float) ($raw['max'] ?? 100);
            if ($max <= $min) {
                $max = $min + 100;
            }
            $step = max(0.01, (float) ($raw['step'] ?? 1));
            $correct = (float) ($raw['correct_value'] ?? (($min + $max) / 2));
            $tolerance = max(0.0, (float) ($raw['tolerance'] ?? 0));

            return [
                'min' => $min,
                'max' => $max,
                'step' => $step,
                'correct_value' => $correct,
                'tolerance' => $tolerance,
            ];
        }

        $imageUrl = trim((string) ($hotspotImageUrl !== '' ? $hotspotImageUrl : ($raw['image_url'] ?? '')));
        $regions = [];
        foreach ((array) ($raw['regions'] ?? []) as $idx => $r) {
            if (! is_array($r)) {
                continue;
            }
            $coords = is_array($r['coords'] ?? null) ? $r['coords'] : [20 + ($idx * 120), 20, 110 + ($idx * 120), 100];
            $regions[] = [
                'id' => trim((string) ($r['id'] ?? ('r'.($idx + 1)))) ?: ('r'.($idx + 1)),
                'shape' => 'rect',
                'coords' => [
                    (int) ($coords[0] ?? 20),
                    (int) ($coords[1] ?? 20),
                    (int) ($coords[2] ?? 120),
                    (int) ($coords[3] ?? 100),
                ],
            ];
        }
        if (empty($regions)) {
            $regions = [
                ['id' => 'r1', 'shape' => 'rect', 'coords' => [30, 30, 130, 110]],
                ['id' => 'r2', 'shape' => 'rect', 'coords' => [170, 30, 270, 110]],
                ['id' => 'r3', 'shape' => 'rect', 'coords' => [310, 30, 410, 110]],
            ];
        }
        $correctRegion = trim((string) ($raw['correct_region'] ?? ($regions[0]['id'] ?? 'r1')));

        return [
            'image_url' => $imageUrl,
            'regions' => $regions,
            'correct_region' => $correctRegion,
        ];
    }

    private function normalizeAiPgItem(array $item, string $soal): array
    {
        $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
        $opsi = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $opsi[$k] = (string) ($item['opsi_'.$k] ?? $source[$k] ?? $source[strtoupper($k)] ?? '');
        }

        $kunci = strtolower(trim((string) ($item['jawaban'] ?? 'a')));
        $kunci = preg_replace('/[^a-e]/', '', $kunci) ?? '';

        return [
            'soal' => $soal,
            'opsi_a' => $opsi['a'],
            'opsi_b' => $opsi['b'],
            'opsi_c' => $opsi['c'],
            'opsi_d' => $opsi['d'],
            'opsi_e' => $opsi['e'],
            'jawaban' => $kunci !== '' ? substr($kunci, 0, 1) : 'a',
        ];
    }

    /**
     * Butir AI bentuk Benar/Salah: status B/S untuk setiap pernyataan yang terisi.
     * Kunci dikembalikan sebagai peta huruf → B/S supaya pratinjau editor dan
     * mapAiItemForStorage memakai bentuk yang sama dengan simpan manual.
     */
    private function normalizeAiPgkkItem(array $item, string $soal): array
    {
        $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
        $opsi = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $opsi[$k] = (string) ($source[$k] ?? $source[strtoupper($k)] ?? '');
        }

        $raw = $item['jawaban'] ?? $item['kunci'] ?? [];
        $raw = is_string($raw) ? (json_decode($raw, true) ?: []) : $raw;

        $jawaban = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $nilai = is_array($raw) ? ($raw[$k] ?? $raw[strtoupper($k)] ?? null) : null;
            $normal = KunciBenarSalah::normalisasi($nilai);
            $jawaban[$k] = $normal ?? 'B';
        }

        return ['soal' => $soal, 'opsi' => $opsi, 'jawaban' => $jawaban];
    }

    private function normalizeAiPgkItem(array $item, string $soal): array
    {
        $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
        $opsi = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $opsi[$k] = (string) ($source[$k] ?? $source[strtoupper($k)] ?? '');
        }

        $rawKeys = $item['jawaban'] ?? $item['kunci'] ?? [];
        if (is_string($rawKeys)) {
            $rawKeys = preg_split('/[^a-eA-E]+/', $rawKeys) ?: [];
        }

        $keys = [];
        foreach ((array) $rawKeys as $k) {
            $k = strtolower(trim((string) $k));
            if (in_array($k, ['a', 'b', 'c', 'd', 'e'], true) && ! in_array($k, $keys, true)) {
                $keys[] = $k;
            }
        }

        if (count($keys) < 2) {
            $keys = ['a', 'c'];
        }

        return ['soal' => $soal, 'opsi' => $opsi, 'jawaban' => array_values($keys)];
    }

    private function normalizeAiMatchingItem(array $item, string $soal): array
    {
        $pairs = [];
        $raw = $item['pairs'] ?? $item['pasangan'] ?? [];

        if (is_array($raw)) {
            foreach ($raw as $pair) {
                if (! is_array($pair)) {
                    continue;
                }
                $kiri = trim((string) ($pair['kiri'] ?? $pair['left'] ?? ''));
                $kanan = trim((string) ($pair['kanan'] ?? $pair['right'] ?? ''));
                if ($kiri !== '' && $kanan !== '') {
                    $pairs[] = ['kiri' => $kiri, 'kanan' => $kanan];
                }
            }
        }

        if (empty($pairs)) {
            $pairs = [
                ['kiri' => 'Istilah 1', 'kanan' => 'Pasangan 1'],
                ['kiri' => 'Istilah 2', 'kanan' => 'Pasangan 2'],
                ['kiri' => 'Istilah 3', 'kanan' => 'Pasangan 3'],
                ['kiri' => 'Istilah 4', 'kanan' => 'Pasangan 4'],
            ];
        }

        return ['soal' => $soal, 'pairs' => $pairs];
    }

    private function firstWord(string $value): string
    {
        $clean = trim(strip_tags($value));
        if ($clean === '') {
            return '';
        }

        $parts = preg_split('/\s+/', $clean) ?: [];

        return (string) ($parts[0] ?? '');
    }

    /**
     * Generator template cadangan: dipakai saat AI belum siap / gagal, agar
     * editor tetap terisi dengan format yang sesuai tipe soal yang dipilih.
     */
    private function fallbackAiItems(
        string $mapel,
        string $topik,
        int $tipe,
        int $jumlah,
        int $kesulitan,
        string $subtipePg2 = 'pgk',
        string $interactionType = '',
        string $hotspotImageUrl = ''
    ): array {
        $label = [1 => 'Mudah', 2 => 'Sedang', 3 => 'Sukar'][$kesulitan] ?? 'Sedang';
        $materi = $topik !== '' ? $topik : ($mapel !== '' ? $mapel : 'Materi Pembelajaran');
        $items = [];

        for ($i = 1; $i <= $jumlah; $i++) {
            $stimulus = "<p><strong>Stimulus {$label} &mdash; ".e($materi)." (butir {$i})</strong></p>"
                .'<p>Gantikan paragraf ini dengan kasus, teks, atau data kontekstual yang relevan.</p>';
            $soal = "<p>Pertanyaan {$i}: tuliskan pertanyaan {$label} terkait <em>".e($materi).'</em>.</p>';

            $entry = match (true) {
                $tipe === 2 && $subtipePg2 === 'pgkk' => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'opsi' => [
                        'a' => 'Pernyataan benar 1',
                        'b' => 'Pernyataan salah 1',
                        'c' => 'Pernyataan benar 2',
                        'd' => 'Pernyataan salah 2',
                        'e' => 'Pernyataan benar 3',
                    ],
                    'jawaban' => ['a' => 'B', 'b' => 'S', 'c' => 'B', 'd' => 'S', 'e' => 'B'],
                ],
                $tipe === 2 => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'opsi' => [
                        'a' => 'Pernyataan benar 1',
                        'b' => 'Pernyataan salah 1',
                        'c' => 'Pernyataan benar 2',
                        'd' => 'Pernyataan salah 2',
                        'e' => 'Pernyataan benar 3',
                    ],
                    'jawaban' => ['a', 'c', 'e'],
                ],
                $tipe === 3 => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'pairs' => [
                        ['kiri' => 'Istilah 1', 'kanan' => 'Pasangan 1'],
                        ['kiri' => 'Istilah 2', 'kanan' => 'Pasangan 2'],
                        ['kiri' => 'Istilah 3', 'kanan' => 'Pasangan 3'],
                        ['kiri' => 'Istilah 4', 'kanan' => 'Pasangan 4'],
                    ],
                ],
                $tipe === 4 => ['stimulus' => $stimulus, 'soal' => $soal, 'jawaban' => 'jawaban'],
                $tipe === 5 => ['stimulus' => $stimulus, 'soal' => $soal, 'jawaban' => '<p>Tuliskan uraian jawaban lengkap di sini.</p>'],
                default => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'opsi_a' => 'Pilihan jawaban A',
                    'opsi_b' => 'Pilihan jawaban B',
                    'opsi_c' => 'Pilihan jawaban C',
                    'opsi_d' => 'Pilihan jawaban D',
                    'opsi_e' => 'Pilihan jawaban E',
                    'jawaban' => 'a',
                ],
            };

            if (in_array($interactionType, ['numberline', 'hotspot'], true)) {
                $entry['interaction_type'] = $interactionType;
                $entry['interaction_data'] = $this->normalizeAiInteractionData($interactionType, [], $hotspotImageUrl);
            }

            $items[] = $entry;
        }

        return $items;
    }

    /**
     * Petakan satu butir AI ke struktur options & answer_key yang disimpan model.
     *
     * @return array{0: array, 1: array}
     */
    private function mapAiItemForStorage(int $tipe, array $item, string $subtipePg2 = 'pgk'): array
    {
        $letters = ['A', 'B', 'C', 'D', 'E'];

        switch ($tipe) {
            case 2: // PG Kompleks
                $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
                $options = [];
                foreach ($letters as $L) {
                    $options[$L] = (string) ($source[strtolower($L)] ?? $source[$L] ?? '');
                }

                if ($subtipePg2 === 'pgkk') {
                    $rawBs = $item['jawaban'] ?? [];
                    $rawBs = is_string($rawBs) ? (json_decode($rawBs, true) ?: []) : (array) $rawBs;

                    $kunciBs = [];
                    foreach ($letters as $L) {
                        if (trim($options[$L]) === '') {
                            continue;
                        }
                        $nilai = $rawBs[strtolower($L)] ?? $rawBs[$L] ?? null;
                        $kunciBs[$L] = KunciBenarSalah::normalisasi($nilai) ?? 'B';
                    }

                    return [$options, $kunciBs];
                }

                $rawKeys = $item['jawaban'] ?? [];
                if (is_string($rawKeys)) {
                    $rawKeys = preg_split('/[^a-eA-E]+/', $rawKeys) ?: [];
                }

                $keys = [];
                foreach ((array) $rawKeys as $k) {
                    $k = strtoupper(trim((string) $k));
                    if (in_array($k, $letters, true) && ! in_array($k, $keys, true)) {
                        $keys[] = $k;
                    }
                }

                return [$options, $keys];

            case 3: // Menjodohkan
                $left = [];
                $right = [];
                foreach ((array) ($item['pairs'] ?? []) as $pair) {
                    if (! is_array($pair)) {
                        continue;
                    }
                    $kiri = trim((string) ($pair['kiri'] ?? ''));
                    $kanan = trim((string) ($pair['kanan'] ?? ''));
                    if ($kiri === '' || $kanan === '') {
                        continue;
                    }
                    $left[] = $kiri;
                    $right[] = $kanan;
                }

                $pairs = ['left' => $left, 'right' => $right];

                return [$pairs, KunciMenjodohkan::matriks($left, $right)];

            case 4: // Isian Singkat
            case 5: // Esai / Uraian
                return [[], [(string) ($item['jawaban'] ?? '')]];

            default: // Pilihan Ganda
                $options = [];
                foreach ($letters as $L) {
                    $options[$L] = (string) ($item['opsi_'.strtolower($L)] ?? '');
                }

                $key = strtoupper(substr(trim((string) ($item['jawaban'] ?? 'A')), 0, 1));

                return [$options, [$key !== '' ? $key : 'A']];
        }
    }

    /**
     * Generate satu butir soal dari satu item kisi-kisi kartu soal (AI Tahap 3).
     */
    public function generateFromKartuItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_id' => ['required', 'integer', 'exists:question_banks,id'],
            'item_id' => ['required', 'integer', 'exists:cbt_kartu_soal_item,id'],
        ]);

        $bank = $this->bankBerwenang((int) $validated['bank_id']);
        $item = \App\Models\KartusoalItem::with(['kartuSoal', 'soal'])->findOrFail((int) $validated['item_id']);
        $kartu = $item->kartuSoal;
        $user = $request->user();

        abort_if($kartu === null, 404, 'Butir tidak lagi terhubung ke kartu soal.');

        // Butir kisi-kisi milik guru lain tidak boleh dibaca/disalin lewat id yang ditebak.
        if (! $user?->hasRole(['admin', 'panitia'])
            && (! $user?->hasRole('guru') || (int) $kartu->created_by !== (int) $user->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan memakai butir kartu soal ini.',
            ], 403);
        }

        // TP butir ikut disalin ke bank, jadi harus sah untuk mapel/periode/pemilik bank.
        $tujuanId = (int) ($item->tujuan_pembelajaran_id ?: $item->soal?->tujuan_pembelajaran_id);
        if ($tujuanId > 0 && ! $this->tujuanValidForBank($bank, $tujuanId)) {
            return response()->json([
                'success' => false,
                'message' => 'Tujuan Pembelajaran butir tidak sesuai dengan mapel atau periode bank soal.',
            ], 422);
        }

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json(['success' => false, 'message' => 'Bank soal sedang aktif dipakai ujian.'], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        // Jika item sudah punya butir_soal, buat Question langsung dari blueprint.
        $source = $item->asQuestion();
        if ($source && trim(strip_tags((string) $source->content)) !== '') {
            $number = (int) ($item->nomor ?: ($bank->questions()->max('number') ?? 0) + 1);
            $question = Question::create([
                'question_bank_id' => $bank->id,
                'number' => $number,
                'question_type' => $source->question_type,
                'content' => $source->content,
                'options' => $source->options,
                'answer_key' => $source->answer_key,
                'weight' => $source->weight ?? 1.00,
                'difficulty' => (int) ($source->difficulty ?? 2),
                'bloom_level' => $source->bloom_level,
                'competency_target' => $source->competency_target,
                'tujuan_pembelajaran_id' => $source->tujuan_pembelajaran_id,
                'stimulus' => $item->kartuSoal?->judul,
            ]);
            $bank->increment('total_questions');

            if (! $item->soal_id) {
                $item->update(['bank_id' => $bank->id, 'soal_id' => $question->id]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Butir soal dibuat dari kisi-kisi.',
                'question_id' => $question->id,
            ]);
        }

        // Fallback: AI generate dari materi/indikator item.
        $mapelNama = $bank->subject?->name ?? 'Umum';
        $materi = $item->materi ?: ($item->indikator_soal ?: 'materi umum');
        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan Kurikulum Merdeka.\n\n";
        $prompt .= "TUGAS: Buat 1 butir soal pilihan ganda (A-E) berkualitas.\n";
        $prompt .= "- Mata Pelajaran: {$mapelNama}\n";
        $prompt .= "- Materi/Indikator: {$materi}\n";
        $prompt .= "- Level kognitif: " . ($item->level_kognitif ?: 'C4') . "\n\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA JSON objek valid dengan properti: soal, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, jawaban (huruf). JANGAN sertakan teks pembuka.";

        $apiKey = $this->aiKeys->forUser($request->user());
        $generated = null;
        if ($apiKey !== '') {
            try {
                $model = (string) config('ai.gemini.model', 'gemini-2.5-flash');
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
                    if (is_array($decoded)) {
                        $generated = $decoded;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini generateFromKartuItem failed: ' . $e->getMessage());
            }
        }

        $content = $generated['soal'] ?? ('<p>Butir soal dari kisi-kisi: ' . e($materi) . '</p>');
        $options = [];
        foreach (['A', 'B', 'C', 'D', 'E'] as $L) {
            $options[$L] = (string) ($generated['opsi_' . strtolower($L)] ?? '');
        }
        $key = strtoupper(substr(trim((string) ($generated['jawaban'] ?? 'A')), 0, 1)) ?: 'A';

        $number = (int) ($item->nomor ?: ($bank->questions()->max('number') ?? 0) + 1);
        $question = Question::create([
            'question_bank_id' => $bank->id,
            'number' => $number,
            'question_type' => QuestionType::SINGLE_CHOICE,
            'content' => $content,
            'options' => $options,
            'answer_key' => [$key],
            'weight' => 1.00,
            'difficulty' => (int) ($item->tingkat_kesulitan ?? 2),
            'bloom_level' => $item->level_kognitif,
            'competency_target' => $item->indikator_soal,
            'tujuan_pembelajaran_id' => $item->tujuan_pembelajaran_id,
            'stimulus' => $item->materi,
        ]);
        $bank->increment('total_questions');

        if (! $item->soal_id) {
            $item->update(['bank_id' => $bank->id, 'soal_id' => $question->id]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Butir soal dibuat dari kisi-kisi (AI).',
            'question_id' => $question->id,
            'ai_used' => $generated !== null,
        ]);
    }

    /**
     * opsi_json kiriman client bisa berupa array atau string JSON.
     */
    /**
     * Saran perbaikan distraktor (pengecoh) berdasarkan analisis butir (AI).
     */
    public function improveDistractors(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
        ]);

        $question = Question::findOrFail((int) $validated['question_id']);
        $this->bankBerwenang((int) $question->question_bank_id);

        $options = is_array($question->options) ? $question->options : [];
        $optsText = '';
        foreach ($options as $k => $v) {
            $optsText .= "- {$k}: {$v}\n";
        }
        $key = is_array($question->answer_key) ? implode(', ', $question->answer_key) : (string) $question->answer_key;

        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan.\n\n";
        $prompt .= "TUGAS: Perbaiki pengecoh (distractor) soal berikut agar lebih efektif (homogen, mewakili miskonsepsi umum, panjang serupa dengan kunci).\n";
        $prompt .= "- Soal: " . strip_tags($question->content) . "\n";
        $prompt .= "- Opsi:\n{$optsText}";
        $prompt .= "- Kunci: {$key}\n\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA JSON objek valid dengan properti: opsi (objek huruf=>teks perbaikan), alasan (string). JANGAN sertakan teks pembuka.";

        $apiKey = $this->aiKeys->forUser($request->user());
        $saran = null;
        if ($apiKey !== '') {
            try {
                $model = (string) config('ai.gemini.model', 'gemini-2.5-flash');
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
                    if (is_array($decoded)) {
                        $saran = $decoded;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini improveDistractors failed: ' . $e->getMessage());
            }
        }

        if ($saran === null) {
            return response()->json([
                'success' => false,
                'message' => 'AI tidak tersedia atau gagal. Periksa kunci Gemini.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Saran perbaikan distraktor berhasil dibuat.',
            'data' => $saran,
        ]);
    }

    /**
     * Validasi kualitas butir soal (AI): ambiguitas, kesesuaian TP, level kognitif.
     */
    public function validateQuestion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
        ]);

        $question = Question::with('tujuanPembelajaran', 'questionBank.subject')->findOrFail((int) $validated['question_id']);
        $this->bankBerwenang((int) $question->question_bank_id);

        $tp = $question->tujuanPembelajaran?->tujuan ?? '-';
        $mapel = $question->questionBank?->subject?->name ?? 'Umum';
        $options = is_array($question->options) ? $question->options : [];
        $optsText = '';
        foreach ($options as $k => $v) {
            $optsText .= "- {$k}: {$v}\n";
        }

        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan.\n\n";
        $prompt .= "TUGAS: Validasi kualitas butir soal berikut.\n";
        $prompt .= "- Mata Pelajaran: {$mapel}\n";
        $prompt .= "- Tujuan Pembelajaran: {$tp}\n";
        $prompt .= "- Level Bloom butir: " . ($question->bloom_level ?? '-') . "\n";
        $prompt .= "- Soal: " . strip_tags($question->content) . "\n";
        $prompt .= "- Opsi:\n{$optsText}";
        $prompt .= "- Kunci: " . (is_array($question->answer_key) ? implode(', ', $question->answer_key) : (string) $question->answer_key) . "\n\n";
        $prompt .= "Cek: (1) ambiguitas/kejelasan, (2) kesesuaian dengan TP, (3) kesesuaian level kognitif, (4) kualitas distraktor.\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA JSON objek valid dengan properti: skor (0-100), ambiguitas (string), kesesuaian_tp (string), level_kognitif (string), distraktor (string), rekomendasi (array string). JANGAN sertakan teks pembuka.";

        $apiKey = $this->aiKeys->forUser($request->user());
        $hasil = null;
        if ($apiKey !== '') {
            try {
                $model = (string) config('ai.gemini.model', 'gemini-2.5-flash');
                $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
                $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
                $response = \Illuminate\Support\Facades\Http::timeout(30)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => 0.5],
                ]);
                if ($response->successful()) {
                    $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text));
                    $decoded = json_decode($text, true);
                    if (is_array($decoded)) {
                        $hasil = $decoded;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini validateQuestion failed: ' . $e->getMessage());
            }
        }

        if ($hasil === null) {
            return response()->json(['success' => false, 'message' => 'AI tidak tersedia atau gagal.'], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $hasil,
        ]);
    }

    protected function decodeJsonField(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Paraphrase/variant soal (anti-kebocoran): buat butir serupa dengan stimulus berbeda.
     */
    public function paraphraseQuestion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'bank_id' => ['nullable', 'integer', 'exists:question_banks,id'],
        ]);

        $source = Question::findOrFail((int) $validated['question_id']);
        $this->bankBerwenang((int) $source->question_bank_id);

        $bankId = (int) ($validated['bank_id'] ?? $source->question_bank_id);
        $bank = $this->bankBerwenang($bankId);

        $content = strip_tags($source->content);
        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan.\n\n";
        $prompt .= "TUGAS: Buat 1 butir soal PARAFRASE dari soal berikut, dengan stimulus/konteks BERBEDA tetapi mengukur kompetensi yang sama.\n";
        $prompt .= "- Soal asli: " . mb_substr($content, 0, 500) . "\n";
        $prompt .= "- Tipe: " . $source->question_type->value . "\n";
        $prompt .= "- Level Bloom: " . ($source->bloom_level ?? 'C4') . "\n\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA JSON objek valid dengan properti: soal, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, jawaban (huruf). JANGAN sertakan teks pembuka.";

        $apiKey = $this->aiKeys->forUser($request->user());
        $generated = null;
        if ($apiKey !== '') {
            try {
                $model = (string) config('ai.gemini.model', 'gemini-2.5-flash');
                $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
                $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
                $response = \Illuminate\Support\Facades\Http::timeout(30)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => 0.8],
                ]);
                if ($response->successful()) {
                    $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text));
                    $decoded = json_decode($text, true);
                    if (is_array($decoded)) {
                        $generated = $decoded;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini paraphraseQuestion failed: ' . $e->getMessage());
            }
        }

        $content = $generated['soal'] ?? ('<p>Paraphrase: ' . e(mb_substr($source->content, 0, 200)) . '</p>');
        $options = [];
        foreach (['A', 'B', 'C', 'D', 'E'] as $L) {
            $options[$L] = (string) ($generated['opsi_' . strtolower($L)] ?? '');
        }
        $key = strtoupper(substr(trim((string) ($generated['jawaban'] ?? 'A')), 0, 1)) ?: 'A';

        $number = (int) (($bank->questions()->max('number') ?? 0) + 1);
        $question = Question::create([
            'question_bank_id' => $bank->id,
            'number' => $number,
            'question_type' => $source->question_type,
            'content' => $content,
            'options' => $options,
            'answer_key' => [$key],
            'weight' => $source->weight ?? 1.00,
            'difficulty' => $source->difficulty,
            'bloom_level' => $source->bloom_level,
            'competency_target' => $source->competency_target,
            'tujuan_pembelajaran_id' => $source->tujuan_pembelajaran_id,
            'stimulus' => $source->stimulus,
        ]);
        $bank->increment('total_questions');

        return response()->json([
            'success' => true,
            'message' => 'Butir paraphrase berhasil dibuat.',
            'question_id' => $question->id,
            'ai_used' => $generated !== null,
        ]);
    }
}
