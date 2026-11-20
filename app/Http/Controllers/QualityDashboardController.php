<?php

namespace App\Http\Controllers;

use App\Models\CapaianPembelajaran;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Services\DuplicateDetectorService;
use App\Services\ItemAnalysisService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class QualityDashboardController extends Controller
{
    protected ItemAnalysisService $itemAnalysis;

    protected DuplicateDetectorService $duplicateDetector;

    public function __construct(ItemAnalysisService $itemAnalysis, DuplicateDetectorService $duplicateDetector)
    {
        $this->itemAnalysis = $itemAnalysis;
        $this->duplicateDetector = $duplicateDetector;
    }

    /* ------------------------------------------------------------------
     | Ringkasan kualitas bank soal (FR-AN-02)
     ------------------------------------------------------------------ */

    public function summary(Request $request): JsonResponse|View
    {
        if (! $request->wantsJson() || $request->input('view') === 'html' || $request->header('X-Requested-View') === 'html') {
            return view('cbt.quality.dashboard');
        }

        // Kualitas dihitung per bank yang boleh dilihat user ini; guru tidak mendapat
        // angka (dan nama bank) milik guru lain.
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

        $banks = $query->orderBy('code')->get();

        $summary = [
            'total_banks' => $banks->count(),
            'total_questions' => $banks->sum('questions_count'),
            'total_displayed' => $banks->sum(function ($b) {
                return (int) ($b->total_displayed ?? $b->questions_count);
            }),
            'banks' => $banks->map(function ($bank) {
                return [
                    'id' => $bank->id,
                    'code' => $bank->code,
                    'name' => $bank->name,
                    'level' => $bank->level,
                    'total_questions' => $bank->questions_count,
                    'total_displayed' => (int) ($bank->total_displayed ?? $bank->questions_count),
                    'completeness' => $bank->questions_count > 0
                        ? round((($bank->total_displayed ?? $bank->questions_count) / $bank->questions_count) * 100, 1)
                        : 0,
                ];
            }),
        ];

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }

    /* ------------------------------------------------------------------
     | Analisis butir per jadwal ujian (FR-AN-01)
     ------------------------------------------------------------------ */

    public function itemAnalysis(int $scheduleId, Request $request): JsonResponse|View
    {
        $schedule = ExamSchedule::with(['questionBank.questions', 'attempts.answers'])->findOrFail($scheduleId);

        $result = $this->itemAnalysis->analyzeSchedule($schedule);

        if (! $request->wantsJson() || $request->input('view') === 'html' || $request->header('X-Requested-View') === 'html') {
            return view('cbt.quality.item_analysis', compact('schedule', 'result'));
        }

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'data' => [
                    'schedule_id' => $scheduleId,
                    'schedule_title' => $schedule->title,
                    'items' => [],
                ],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'schedule_id' => $scheduleId,
                'schedule_title' => $schedule->title,
                'bank_id' => $schedule->questionBank_id,
                'bank_name' => $schedule->questionBank?->name,
                'total_students' => $result['total_students'],
                'upper_lower_group_size' => $result['upper_lower_size'],
                'items' => $result['items'],
                'summary' => [
                    'avg_difficulty' => $result['items'] !== []
                        ? round(array_sum(array_map(fn ($i) => (float) ($i['tingkat_kesukaran']['index'] ?? 0), $result['items'])) / count($result['items']), 3)
                        : 0,
                    'avg_discrimination' => $result['items'] !== []
                        ? round(array_sum(array_map(fn ($i) => (float) ($i['daya_beda']['index'] ?? 0), $result['items'])) / count($result['items']), 3)
                        : 0,
                    'difficulty_distribution' => $this->difficultyDistribution($result['items']),
                    'discrimination_distribution' => $this->discriminationDistribution($result['items']),
                ],
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | Deteksi duplikasi lintas bank soal (FR-QB-05)
     ------------------------------------------------------------------ */

    public function duplikasi(Request $request): JsonResponse|View
    {
        if (! $request->wantsJson() || $request->input('view') === 'html' || $request->header('X-Requested-View') === 'html') {
            $banks = QuestionBank::dapatDilihat($request->user())->orderBy('code')->get();

            return view('cbt.quality.duplikasi', compact('banks'));
        }

        $bankId = $request->filled('bank_id') ? (int) $request->input('bank_id') : null;
        $limit = (int) $request->input('limit', 50);

        $query = Question::with('questionBank')
            ->whereNotNull('content')
            // Pratinjauan isi butir ikut terkirim di payload, jadi pembanding hanya boleh
            // membaca bank yang terlihat oleh user ini.
            ->whereIn('question_bank_id', QuestionBank::dapatDilihat($request->user())->select('id'));

        if ($bankId) {
            $query->where('question_bank_id', '!=', $bankId);
        }

        $questions = $query->limit(200)->get();

        $groups = [];
        foreach ($questions as $q) {
            $hash = $this->duplicateDetector->fingerprint($q->content);
            if (empty($hash)) {
                continue;
            }
            $groups[$hash][] = [
                'question_id' => $q->id,
                'number' => $q->number,
                'bank_code' => $q->questionBank?->code,
                'bank_name' => $q->questionBank?->name,
                'content_preview' => mb_strimwidth(strip_tags($q->content), 0, 80, '…'),
            ];
        }

        $duplicates = array_filter($groups, fn ($group) => count($group) > 1);
        usort($duplicates, fn ($a, $b) => count($b) <=> count($a));

        $duplicates = array_slice($duplicates, 0, $limit);

        return response()->json([
            'success' => true,
            'data' => [
                'total_groups_checked' => count($groups),
                'duplicate_groups' => count($duplicates),
                'duplicate_questions' => array_sum(array_map('count', $duplicates)),
                'groups' => array_values($duplicates),
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | Rehash fingerprint bank soal (port CI4 rehashBank)
     ------------------------------------------------------------------ */

    public function rehashBank(Request $request, int $bankId): JsonResponse
    {
        // Rehash menulis ulang data bank, jadi hanya bank milik user ini (atau semua bank
        // untuk admin/panitia) yang boleh disentuh.
        $bank = QuestionBank::dapatDilihat($request->user())->findOrFail($bankId);

        $questions = $bank->questions()->whereNotNull('content')->get();

        $rehashed = 0;
        foreach ($questions as $q) {
            // Fingerprint dihitung ulang secara otomatis oleh DuplicateDetectorService saat diperlukan;
            // di sini kami hanya mencatat ulang (tidak ada kolom fingerprint tersimpan di Laravel,
            // jadi ini adalah operasi no-op yang memvalidasi integritas konten).
            $hash = $this->duplicateDetector->fingerprint($q->content);
            if ($hash !== '') {
                $rehashed++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Fingerprint bank '{$bank->name}' berhasil diverifikasi untuk {$rehashed} butir soal.",
            'data' => [
                'bank_id' => $bank->id,
                'bank_name' => $bank->name,
                'rehashed' => $rehashed,
                'total' => $questions->count(),
            ],
        ]);
    }

    public function rehashMissing(Request $request): JsonResponse
    {
        $bankId = $request->filled('bank_id') ? (int) $request->input('bank_id') : null;

        $query = Question::whereNotNull('content');

        if ($bankId) {
            $query->where('question_bank_id', $bankId);
        }

        $questions = $query->get();

        $rehashed = 0;
        foreach ($questions as $q) {
            $hash = $this->duplicateDetector->fingerprint($q->content);
            if ($hash !== '') {
                $rehashed++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Verifikasi fingerprint selesai untuk {$rehashed} butir soal.",
            'data' => [
                'bank_id' => $bankId,
                'rehashed' => $rehashed,
                'total' => $questions->count(),
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | Capaian Pembelajaran (CP) - CRUD sederhana (FR-QB-06)
     ------------------------------------------------------------------ */

    public function capaianPembelajaran(Request $request): JsonResponse|View
    {
        $search = $request->input('search', $request->input('q'));
        $tingkat = $request->input('tingkat', $request->input('fase'));

        // Hanya master CP. Tujuan Pembelajaran milik guru punya halaman sendiri
        // (Guru\TujuanController) dan tidak boleh campur di daftar induk ini.
        $query = CapaianPembelajaran::query()
            ->master()
            ->when(! empty($search), function ($q) use ($search) {
                // Digabung dalam satu kurung: tanpa ini `OR deskripsi` juga melepas
                // penyaringan baris lain di luar halaman ini.
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->when(! empty($tingkat), fn ($q) => $q->where('tingkat', $tingkat))
            ->orderBy('kode');

        if (! $request->wantsJson() || $request->input('view') === 'html' || $request->header('X-Requested-View') === 'html') {
            $capaians = $query->paginate(15)->withQueryString();
            $subjects = Subject::orderBy('name')->get();
            $stats = [
                'fase_d' => CapaianPembelajaran::master()->where('tingkat', 'D')->count(),
                'fase_e' => CapaianPembelajaran::master()->whereIn('tingkat', ['10', 'E'])->count(),
                'fase_f' => CapaianPembelajaran::master()->whereIn('tingkat', ['11', '12', 'F'])->count(),
                'total' => CapaianPembelajaran::master()->count(),
            ];

            return view('cbt.quality.capaian_pembelajaran', compact('capaians', 'subjects', 'stats', 'search', 'tingkat'));
        }

        $cp = $query->paginate($request->input('per_page', 15))->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $cp,
        ]);
    }

    public function simpanCapaian(Request $request): JsonResponse
    {
        $id = $request->input('id');

        // Uniknya hanya dihitung di antara baris master: TP milik guru memakai kode pendek
        // seperti "10.1" dan tidak boleh memblokir master CP dengan kode yang sama.
        $unik = Rule::unique('capaian_pembelajaran', 'kode')
            ->where(fn ($q) => $q->whereNull('teacher_id'))
            ->ignore($id);

        $ruleKode = ['required', 'string', 'max:20', $unik];

        $validated = Validator::make($request->all(), [
            'id' => ['sometimes', 'nullable', 'integer', 'exists:capaian_pembelajaran,id'],
            'kode' => $ruleKode,
            'deskripsi' => ['required', 'string'],
            'tingkat' => ['sometimes', 'nullable', 'string', 'max:50'],
            'mapel_id' => ['sometimes', 'nullable', 'integer', 'exists:subjects,id'],
        ])->validate();

        if (! empty($validated['id'])) {
            // Hanya master CP milik sekolah yang boleh disunting dari halaman ini;
            // TP punyanya guru punya halamannya sendiri.
            $cp = CapaianPembelajaran::query()->master()->findOrFail($validated['id']);
            $cp->update([
                'kode' => $validated['kode'],
                'deskripsi' => $validated['deskripsi'],
                'tingkat' => $validated['tingkat'] ?? null,
                'mapel_id' => $validated['mapel_id'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Capaian pembelajaran berhasil diperbarui.',
                'data' => $cp,
            ]);
        }

        $cp = CapaianPembelajaran::create([
            'kode' => $validated['kode'],
            'deskripsi' => $validated['deskripsi'],
            'tingkat' => $validated['tingkat'] ?? null,
            'mapel_id' => $validated['mapel_id'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Capaian pembelajaran berhasil disimpan.',
            'data' => $cp,
        ], 201);
    }

    public function hapusCapaian(int $id): JsonResponse
    {
        // Batasi ke master CP: halaman ini bukan tempat menghapus TP punyanya guru.
        $cp = CapaianPembelajaran::query()->master()->findOrFail($id);

        if ($cp->isUsed()) {
            return response()->json([
                'success' => false,
                'message' => 'Capaian pembelajaran masih dipakai kartu soal, bank soal, atau buku nilai guru.',
            ], 422);
        }

        $cp->delete();

        return response()->json([
            'success' => true,
            'message' => 'Capaian pembelajaran berhasil dihapus.',
        ]);
    }

    public function seedCapaian(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'mapel_id' => ['sometimes', 'integer', 'exists:subjects,id'],
            'jumlah' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ])->validate();

        $mapelId = $validated['mapel_id'] ?? null;
        $jumlah = (int) ($request->input('jumlah') ?? 10);

        $created = 0;
        for ($i = 1; $i <= $jumlah; $i++) {
            $kode = 'CP'.str_pad($i, 3, '0', STR_PAD_LEFT);
            if (CapaianPembelajaran::query()->master()->where('kode', $kode)->exists()) {
                continue;
            }

            CapaianPembelajaran::create([
                'kode' => $kode,
                'deskripsi' => "Capaian pembelajaran {$kode}",
                'tingkat' => null,
                'mapel_id' => $mapelId,
            ]);
            $created++;
        }

        return response()->json([
            'success' => true,
            'message' => "Seeded {$created} capaian pembelajaran.",
            'data' => [
                'created' => $created,
                'mapel_id' => $mapelId,
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | Helper distribusi
     ------------------------------------------------------------------ */

    protected function difficultyDistribution(array $items): array
    {
        $dist = ['Mudah' => 0, 'Sedang' => 0, 'Sukar' => 0];
        foreach ($items as $item) {
            $cat = $item['tingkat_kesukaran']['category'] ?? 'Sukar';
            $dist[$cat] = ($dist[$cat] ?? 0) + 1;
        }

        return $dist;
    }

    protected function discriminationDistribution(array $items): array
    {
        $dist = ['Sangat Baik' => 0, 'Baik' => 0, 'Cukup' => 0, 'Jelek / Revisi' => 0];
        foreach ($items as $item) {
            $cat = $item['daya_beda']['category'] ?? 'Jelek / Revisi';
            $dist[$cat] = ($dist[$cat] ?? 0) + 1;
        }

        return $dist;
    }
}
