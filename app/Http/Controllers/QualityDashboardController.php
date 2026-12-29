<?php

namespace App\Http\Controllers;

use App\Actions\Quality\GenerasiCpAiAction;
use App\Exports\ItemAnalysisExport;
use App\Exports\NationalReportExport;
use App\Models\AcademicSemester;
use App\Models\CapaianPembelajaran;
use App\Models\ExamSchedule;
use App\Models\Kartusoal;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\CpElemenSync;
use App\Services\Document\OfficeExportService;
use App\Services\TabularFileParser;
use App\Services\DuplicateDetectorService;
use App\Services\ItemAnalysisService;
use App\Support\StaffRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;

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
        $query = QuestionBank::withCount('questions')->reguler()->dapatDilihat($request->user());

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
        $bankIds = $banks->pluck('id');

        // Distribusi taksonomi Bloom dihitung dari butir bank yang terlihat user ini;
        // guru tidak ikut menghitung bank milik guru lain.
        $bloomRows = Question::query()
            ->whereIn('question_bank_id', $bankIds)
            ->whereNotNull('bloom_level')
            ->selectRaw('UPPER(TRIM(bloom_level)) as lvl, COUNT(*) as n')
            ->groupBy('lvl')
            ->pluck('n', 'lvl');

        $bloomMap = ['C1' => 0, 'C2' => 0, 'C3' => 0, 'C4' => 0, 'C5' => 0, 'C6' => 0];
        foreach ($bloomRows as $lvl => $n) {
            if (isset($bloomMap[$lvl])) {
                $bloomMap[$lvl] = (int) $n;
            }
        }
        $totalItemKisi = array_sum($bloomMap);
        $hots = $bloomMap['C4'] + $bloomMap['C5'] + $bloomMap['C6'];
        $hotsPct = $totalItemKisi > 0 ? round($hots / $totalItemKisi * 100, 1) : 0.0;

        // Butir dengan daya beda terkalibrasi di bawah ambang revisi (D < 0.20).
        $soalPerluRevisi = Question::with('questionBank.subject')
            ->whereIn('question_bank_id', $bankIds)
            ->whereNotNull('discrimination_index')
            ->where('discrimination_index', '<', 0.20)
            ->orderBy('discrimination_index')
            ->limit(50)
            ->get()
            ->map(function (Question $q) {
                $p = $q->facility_index !== null ? (float) $q->facility_index : null;

                return [
                    'bank_kode' => $q->questionBank?->code,
                    'nama_mapel' => $q->questionBank?->subject?->name,
                    'nomor_soal' => $q->number,
                    'stat_p' => $p !== null ? round($p, 3) : null,
                    'stat_d' => round((float) $q->discrimination_index, 3),
                    'tag_kesulitan' => $p === null ? 'sedang' : ($p >= 0.7 ? 'mudah' : ($p <= 0.3 ? 'sulit' : 'sedang')),
                ];
            })
            ->values()
            ->all();

        // Kartu soal: guru hanya menghitung kartunya sendiri; admin/panitia melihat semua.
        $kartusQuery = Kartusoal::query();
        if (StaffRole::isTeacher($request->user())) {
            $kartusQuery->where('created_by', $request->user()->id);
        }
        $kartus = [
            'kartu_approved' => (clone $kartusQuery)->where('status', 'approved')->count(),
            'kartu_pending' => (clone $kartusQuery)->where('status', 'submitted')->count(),
        ];

        $summary = [
            'total_banks' => $banks->count(),
            'total_questions' => $banks->sum('questions_count'),
            'total_displayed' => $banks->sum(function ($b) {
                return (int) ($b->total_displayed ?? $b->questions_count);
            }),
            'bank_siap' => $banks->filter(fn ($b) => $b->questions_count > 0
                && (($b->total_displayed ?? $b->questions_count) / $b->questions_count) >= 1)->count(),
            'kartus' => $kartus,
            'hots_pct' => $hotsPct,
            'total_item_kisi' => $totalItemKisi,
            'bloom_map' => $bloomMap,
            'soal_perlu_revisi' => $soalPerluRevisi,
            'guru_belum_tp' => $this->guruBelumTp($request->user()),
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
                'reliability' => $result['reliability'] ?? [],
                'summary' => [
                    'avg_difficulty' => $result['items'] !== []
                        ? round(array_sum(array_map(fn ($i) => (float) ($i['tingkat_kesukaran']['index'] ?? 0), $result['items'])) / count($result['items']), 3)
                        : 0,
                    'avg_discrimination' => $result['items'] !== []
                        ? round(array_sum(array_map(fn ($i) => (float) ($i['daya_beda']['index'] ?? 0), $result['items'])) / count($result['items']), 3)
                        : 0,
                    'avg_point_biserial' => $result['items'] !== []
                        ? round(array_sum(array_map(fn ($i) => (float) ($i['point_biserial']['index'] ?? 0), $result['items'])) / count($result['items']), 3)
                        : 0,
                    'difficulty_distribution' => $this->difficultyDistribution($result['items']),
                    'discrimination_distribution' => $this->discriminationDistribution($result['items']),
                ],
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | DIF - Differential Item Functioning (FR-AN-01, fairness asesmen nasional)
     ------------------------------------------------------------------ */

    public function difAnalysis(int $scheduleId, Request $request): JsonResponse
    {
        $schedule = ExamSchedule::with(['questionBank.questions', 'attempts.answers', 'attempts.student'])->findOrFail($scheduleId);

        $groupField = (string) $request->input('group', 'gender');
        if (! in_array($groupField, ['gender', 'classroom_id'], true)) {
            $groupField = 'gender';
        }
        $threshold = (float) $request->input('threshold', 0.10);

        $result = $this->itemAnalysis->analyzeDif($schedule, $groupField, $threshold);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'data' => [
                    'schedule_id' => $scheduleId,
                    'schedule_title' => $schedule->title,
                    'groups' => [],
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
                'group_field' => $result['group_field'],
                'threshold' => $result['threshold'],
                'groups' => $result['groups'],
                'total_students' => $result['total_students'],
                'items' => $result['items'],
                'flagged_question_ids' => $result['flagged_question_ids'],
                'flagged_count' => $result['flagged_count'],
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | Kalibrasi IRT Rasch (FR-AN-01, standar psikometri asesmen nasional)
     ------------------------------------------------------------------ */

    public function raschCalibration(int $scheduleId, Request $request): JsonResponse
    {
        $schedule = ExamSchedule::with(['questionBank.questions', 'attempts.answers'])->findOrFail($scheduleId);

        $result = $this->itemAnalysis->raschCalibration($schedule);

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
                'iterations' => $result['iterations'],
                'converged' => $result['converged'],
                'items' => $result['items'],
                'persons' => $result['persons'],
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | IRT Kalibrasi (FR-AN-01 Phase 1B): model 2PL / 3PL + standar error
     ------------------------------------------------------------------ */

    public function irtCalibration(int $scheduleId, Request $request): JsonResponse
    {
        $schedule = ExamSchedule::with(['questionBank.questions', 'attempts.answers'])->findOrFail($scheduleId);

        $model = strtolower((string) $request->input('model', '3pl'));
        if (! in_array($model, ['2pl', '3pl'], true)) {
            $model = '3pl';
        }

        $result = $this->itemAnalysis->irtCalibration($schedule, $model);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'data' => [
                    'schedule_id' => $scheduleId,
                    'schedule_title' => $schedule->title,
                    'model' => $model,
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
                'model' => $result['model'],
                'items' => $result['items'],
                'persons' => $result['persons'],
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | Kalibrasi bank soal (FR-AN-01, parameter empiris per butir)
     ------------------------------------------------------------------ */

    public function calibrateBank(int $scheduleId, Request $request): JsonResponse
    {
        $schedule = ExamSchedule::with(['questionBank.questions', 'attempts.answers'])->findOrFail($scheduleId);

        $result = $this->itemAnalysis->calibrateBank($schedule);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Kalibrasi gagal.',
                'data' => ['schedule_id' => $scheduleId],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Kalibrasi selesai: {$result['updated']} butir diperbarui.",
            'data' => [
                'schedule_id' => $scheduleId,
                'schedule_title' => $schedule->title,
                'bank_id' => $schedule->questionBank_id,
                'bank_name' => $schedule->questionBank?->name,
                'updated' => $result['updated'],
                'reliability' => $result['reliability'],
                'rasch_converged' => $result['rasch_converged'],
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | Ekspor analisis butir ke Excel (FR-AN-01)
     ------------------------------------------------------------------ */

    public function exportItemAnalysis(int $scheduleId, Request $request)
    {
        $schedule = ExamSchedule::with(['questionBank.questions', 'attempts.answers'])->findOrFail($scheduleId);
        $result = $this->itemAnalysis->analyzeSchedule($schedule);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        $headings = ['No', 'ID Butir', 'Tipe', 'TK (P)', 'Kategori TK', 'DB (D)', 'Kategori DB', 'Point-Biserial', 'Kunci'];

        $rows = [];
        foreach ($result['items'] as $item) {
            $rows[] = [
                $item['number'],
                $item['question_id'],
                $item['type'],
                $item['tingkat_kesukaran']['index'],
                $item['tingkat_kesukaran']['category'],
                $item['daya_beda']['index'],
                $item['daya_beda']['category'],
                $item['point_biserial']['index'],
                $item['distractors']['key'] ?? '-',
            ];
        }

        $fileName = 'analisis-butir-jadwal-'.$scheduleId.'.xlsx';

        return Excel::download(new ItemAnalysisExport($rows, $headings), $fileName);
    }

    /* ------------------------------------------------------------------
     | Laporan standar (FR-AN-01/FR-AN-02): rekap bank soal + psikometri
     ------------------------------------------------------------------ */

    public function nationalReport(Request $request)
    {
        $banks = QuestionBank::with('subject')
            ->dapatDilihat($request->user())
            ->withCount('questions')
            ->orderBy('code')
            ->get();

        $rows = [];
        foreach ($banks as $bank) {
            $qs = $bank->questions()->get();
            $calibrated = $qs->whereNotNull('facility_index');
            $rows[] = [
                'code' => $bank->code,
                'name' => $bank->name,
                'subject' => $bank->subject?->name ?? '-',
                'total' => $bank->questions_count,
                'calibrated' => $calibrated->count(),
                'avg_p' => $calibrated->count() > 0 ? round($calibrated->avg('facility_index'), 4) : null,
                'avg_d' => $calibrated->count() > 0 ? round($calibrated->avg('discrimination_index'), 4) : null,
                'avg_pbis' => $calibrated->count() > 0 ? round($calibrated->avg('point_biserial'), 4) : null,
                'last' => $qs->max('last_analyzed_at'),
            ];
        }

        if ($request->input('view') === 'html' || $request->header('X-Requested-View') === 'html') {
            return view('cbt.quality.national_report', compact('rows'));
        }

        // Excel export (default)
        $headings = ['Kode Bank', 'Nama Bank', 'Mata Pelajaran', 'Total Butir', 'Butir Terkalibrasi', 'Rata-rata TK (P)', 'Rata-rata DB (D)', 'Rata-rata Point-Biserial', 'Terakhir Dianalisis'];
        $exportRows = [];
        foreach ($rows as $r) {
            $exportRows[] = [
                $r['code'], $r['name'], $r['subject'], $r['total'], $r['calibrated'],
                $r['avg_p'] ?? '-', $r['avg_d'] ?? '-', $r['avg_pbis'] ?? '-',
                $r['last']?->format('Y-m-d H:i') ?? '-',
            ];
        }
        $fileName = 'laporan-standar-bank-soal.xlsx';

        return Excel::download(new NationalReportExport($exportRows, $headings, 'Laporan Standar'), $fileName);
    }

    /* ------------------------------------------------------------------
     | Laporan naratif kualitas butir (AI)
     ------------------------------------------------------------------ */

    public function generateReport(Request $request): JsonResponse
    {
        $scheduleId = (int) $request->input('schedule_id', 0);
        if ($scheduleId <= 0) {
            return response()->json(['success' => false, 'message' => 'schedule_id wajib diisi.'], 422);
        }

        $schedule = ExamSchedule::with(['questionBank.questions', 'attempts.answers'])->findOrFail($scheduleId);
        $result = $this->itemAnalysis->analyzeSchedule($schedule);

        if (! $result['success']) {
            return response()->json(['success' => false, 'message' => $result['message']], 422);
        }

        $itemsText = collect($result['items'])->map(fn ($it) => sprintf(
            'Butir %d: TK=%.2f (%s), DB=%.2f (%s), r_pbis=%.2f',
            $it['number'],
            $it['tingkat_kesukaran']['index'],
            $it['tingkat_kesukaran']['category'],
            $it['daya_beda']['index'],
            $it['daya_beda']['category'],
            $it['point_biserial']['index']
        ))->implode("\n");

        $rel = $result['reliability'] ?? [];
        $prompt = "PERAN: Anda adalah Ahli Psikometri & Asesmen Pendidikan.\n\n";
        $prompt .= "TUGAS: Buat laporan naratif singkat (3-5 paragraf) tentang kualitas butir soal jadwal '{$schedule->title}'.\n";
        $prompt .= "Data:\n- Jumlah peserta: {$result['total_students']}\n";
        $prompt .= '- Cronbach alpha: '.($rel['cronbach_alpha'] ?? '-').' ('.($rel['category'] ?? '-').")\n";
        $prompt .= '- SEM: '.($rel['sem'] ?? '-')."\n";
        $prompt .= "Butir:\n{$itemsText}\n\n";
        $prompt .= 'Sertakan: ringkasan kualitas, butir yang perlu direvisi, rekomendasi perbaikan, dan kesimpulan. Balas dalam bahasa Indonesia baku.';

        $report = $this->tanyaGemini($prompt, $request->user());

        if ($report === null || trim($report) === '') {
            return response()->json([
                'success' => false,
                'message' => 'AI tidak tersedia atau gagal. Periksa kunci Gemini.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'schedule_id' => $scheduleId,
                'schedule_title' => $schedule->title,
                'report' => $report,
                'reliability' => $rel,
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | Saran revisi butir dari analisis (AI)
     ------------------------------------------------------------------ */

    public function suggestRevision(Request $request): JsonResponse
    {
        $scheduleId = (int) $request->input('schedule_id', 0);
        if ($scheduleId <= 0) {
            return response()->json(['success' => false, 'message' => 'schedule_id wajib diisi.'], 422);
        }

        $schedule = ExamSchedule::with(['questionBank.questions', 'attempts.answers'])->findOrFail($scheduleId);
        $result = $this->itemAnalysis->analyzeSchedule($schedule);

        if (! $result['success']) {
            return response()->json(['success' => false, 'message' => $result['message']], 422);
        }

        $revisi = collect($result['items'])->filter(fn ($it) => $it['tingkat_kesukaran']['index'] < 0.3 || $it['daya_beda']['index'] < 0.2
        );

        if ($revisi->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'Tidak ada butir yang perlu direvisi.',
                'data' => ['saran' => 'Semua butir memiliki TK dan DB yang memadai.'],
            ]);
        }

        $itemsText = $revisi->map(fn ($it) => sprintf(
            'Butir %d (TK=%.2f %s, DB=%.2f %s): %s',
            $it['number'],
            $it['tingkat_kesukaran']['index'],
            $it['tingkat_kesukaran']['category'],
            $it['daya_beda']['index'],
            $it['daya_beda']['category'],
            mb_substr(strip_tags($it['content']), 0, 120)
        ))->implode("\n");

        $prompt = "PERAN: Anda adalah Ahli Psikometri & Asesmen Pendidikan.\n\n";
        $prompt .= "TUGAS: Berikan saran perbaikan untuk butir soal berikut (TK rendah = terlalu sukar, DB rendah = tidak membedakan).\n";
        $prompt .= "Jadwal: {$schedule->title}\n";
        $prompt .= "Butir yang perlu direvisi:\n{$itemsText}\n\n";
        $prompt .= 'Saran: perbaikan konten, distraktor, atau tingkat kesulitan per butir. Balas dalam bahasa Indonesia baku, 3-5 poin.';

        $saran = $this->tanyaGemini($prompt, $request->user());

        if ($saran === null || trim($saran) === '') {
            return response()->json(['success' => false, 'message' => 'AI tidak tersedia atau gagal.'], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'schedule_id' => $scheduleId,
                'revised_items' => $revisi->pluck('number')->values(),
                'saran' => $saran,
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | Laporan naratif kualitas bank soal (AI)
     | ------------------------------------------------------------------ */

    public function generateBankReport(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'bank_id' => ['required', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $bank = QuestionBank::dapatDilihat($request->user())
            ->with(['subject', 'kartuSoal'])
            ->findOrFail((int) $request->input('bank_id'));

        $stats = $this->statistikBank($bank);

        $perTipe = collect($stats['per_jenis'])->map(fn ($n, $t) => "{$t}: {$n}")->implode(', ');
        $bloom = collect($stats['bloom'])->map(fn ($n, $l) => "{$l}: {$n}")->implode(', ');
        $prompt = "PERAN: Anda adalah Ahli Psikometri & Asesmen Pendidikan.\n\n";
        $prompt .= "TUGAS: Buat laporan naratif singkat (3-5 paragraf) tentang kualitas bank soal '{$bank->name}' (kode {$bank->code}).\n";
        $prompt .= "Data bank:\n";
        $prompt .= '- Mapel: '.($bank->subject?->name ?? '-')."\n";
        $prompt .= '- Total butir: '.$stats['total']."\n";
        $prompt .= '- Per jenis: '.($perTipe !== '' ? $perTipe : '-')."\n";
        $prompt .= '- Distribusi Bloom: '.($bloom !== '' ? $bloom : '-')."\n";
        $prompt .= '- Butir tampil di bank: '.$stats['tampil'].'/'.$stats['total']."\n";
        $prompt .= '- Rencana kuota vs tersimpan: '.($stats['kelengkapan']['selesai'] ? 'selesai' : 'belum lengkap')."\n";
        $prompt .= '- Kartu soal induk: '.($stats['kartu_status'] ?? 'tidak tertaut')."\n";
        $prompt .= '- Butir terkalibrasi: '.$stats['terkalibrasi'].' (rata-rata P='.($stats['rata_p'] ?? '-').', D='.($stats['rata_d'] ?? '-').', r_pb='.($stats['rata_pbis'] ?? '-').")\n";
        $prompt .= '- Butir lemah (D<0.20): '.$stats['butir_lemah']."\n";
        $prompt .= '- Butir TK ekstrem (P<0.20 atau P>0.90): '.$stats['butir_p_ekstrem']."\n";
        $prompt .= '- Duplikat internal: '.$stats['duplikat_internal']."\n";
        $prompt .= '- Keterkaitan TP: '.$stats['ber_tp'].' butir ber-TP, '.$stats['ber_indikator'].' ber-indikator'."\n\n";
        $prompt .= 'Sertakan: gambaran struktur bank, keragaman taksonomi & jenis soal, kelengkapan kuota, duplikasi, cakupan kalibrasi, dan rekomendasi perbaikan. Balas dalam bahasa Indonesia baku.';;

        $report = $this->tanyaGemini($prompt, $request->user());

        if ($report === null || trim($report) === '') {
            return response()->json([
                'success' => false,
                'message' => 'AI tidak tersedia atau gagal. Periksa kunci Gemini.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'bank_id' => $bank->id,
                'bank_code' => $bank->code,
                'bank_name' => $bank->name,
                'report' => $report,
                'stats' => $stats,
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
        $mapelId = $request->filled('mapel_id') ? (int) $request->input('mapel_id') : null;

        // Hanya master CP. Tujuan Pembelajaran milik guru punya halaman sendiri
        // (Guru\TujuanController) dan tidak boleh campur di daftar induk ini.
        $query = CapaianPembelajaran::query()
            ->master()
            ->when($mapelId, fn ($q) => $q->where('mapel_id', $mapelId))
            ->when(! empty($search), function ($q) use ($search) {
                // Digabung dalam satu kurung: tanpa ini `OR deskripsi` juga melepas
                // penyaringan baris lain di luar halaman ini.
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->when(! empty($tingkat), fn ($q) => $q->untukFase($tingkat))
            ->orderBy('kode');

        if (! $request->wantsJson() || $request->input('view') === 'html' || $request->header('X-Requested-View') === 'html') {
            $capaians = $query->paginate(15)->withQueryString();
            $subjects = Subject::orderBy('name')->get();
            $mapelAktif = $mapelId ? $subjects->firstWhere('id', $mapelId) : null;

            // Angka kartu mengikuti filter mapel yang aktif agar konsisten dengan daftar.
            $scope = fn () => CapaianPembelajaran::query()
                ->master()
                ->when($mapelId, fn ($q) => $q->where('mapel_id', $mapelId));
            $stats = [
                'fase_d' => $scope()->untukFase('D')->count(),
                'fase_e' => $scope()->untukFase('E')->count(),
                'fase_f' => $scope()->untukFase('F')->count(),
                'total' => $scope()->count(),
            ];

            $tingkatList = \App\Support\TingkatKelas::daftar();

            $faseKelasMap = \App\Models\CapaianPembelajaran::petaFaseKelas();

            // Fase yang aktif untuk jenjang sekolah di `/cbt/admin/setting`.
            $jenjang = strtoupper(trim((string) \App\Models\AppSetting::instance()->jenjang));
            $faseJenjang = \App\Models\CapaianPembelajaran::faseAktif();
            $opsiFaseAktif = \App\Models\CapaianPembelajaran::opsiFaseAktif();
            $statsPerFase = [];
            foreach ($faseJenjang as $fAktif) {
                $statsPerFase[$fAktif] = $scope()->untukFase($fAktif)->count();
            }
            // Jumlah Master CP yang fasenya tidak sesuai jenjang sekolah saat ini.
            $cpTidakSesuai = $scope()->get(['fase', 'tingkat'])
                ->filter(function ($cp) use ($faseJenjang) {
                    $fase = \App\Models\CapaianPembelajaran::faseEfektif($cp->fase, $cp->tingkat);

                    return $fase !== null && ! in_array($fase, $faseJenjang, true);
                })->count();

            return view('cbt.quality.capaian_pembelajaran', compact('capaians', 'subjects', 'stats', 'statsPerFase', 'search', 'tingkat', 'mapelId', 'mapelAktif', 'tingkatList', 'faseKelasMap', 'jenjang', 'faseJenjang', 'opsiFaseAktif', 'cpTidakSesuai'));
        }

        $cp = $query->paginate($request->input('per_page', 15))->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $cp,
        ]);
    }

    /** Kode CP berikutnya per mapel (dan fase), untuk tombol Generate di form. */
    public function kodeCapaianBerikutnya(Request $request): JsonResponse
    {
        $mapelId = $request->filled('mapel_id') ? (int) $request->input('mapel_id') : null;
        if ($mapelId === null || ! Subject::query()->whereKey($mapelId)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih mata pelajaran terlebih dahulu agar kode CP dapat dibuat.',
            ], 422);
        }

        $fase = strtoupper(trim((string) $request->input('fase', '')));
        if (! in_array($fase, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
            $fase = null;
        }

        return response()->json([
            'success' => true,
            'kode' => CapaianPembelajaran::kodeCpBerikutnya($mapelId, $fase),
        ]);
    }

    public function simpanCapaian(Request $request): JsonResponse
    {
        // Form mengirim id=0 untuk CP baru; samakan dengan "tidak ada id".
        $id = (int) $request->input('id');
        if ($id <= 0) {
            $id = null;
            $request->merge(['id' => null]);
        }
        $mapelId = $request->filled('mapel_id') ? (int) $request->input('mapel_id') : null;
        $faseInput = $request->filled('fase') ? strtoupper((string) $request->input('fase')) : null;
        $kelasInput = trim((string) $request->input('tingkat', ''));
        $kelas = ctype_digit($kelasInput) ? (int) $kelasInput : null;

        if ($faseInput === null && $kelas !== null) {
            $faseInput = CapaianPembelajaran::faseDariTingkat($kelas);
        }

        // Kode kosong diisi otomatis per mapel & fase.
        if (empty($id) && trim((string) $request->input('kode', '')) === '') {
            $request->merge(['kode' => CapaianPembelajaran::kodeCpBerikutnya($mapelId, $faseInput)]);
        }

        // Unik per mata pelajaran & fase di antara baris master, sesuai petunjuk form.
        // TP milik guru memakai kode pendek seperti "10.1" dan tidak ikut dihitung.
        $unik = Rule::unique('capaian_pembelajaran', 'kode')
            ->where(function ($q) use ($mapelId, $faseInput) {
                $q->whereNull('teacher_id');
                $mapelId === null ? $q->whereNull('mapel_id') : $q->where('mapel_id', $mapelId);
                $faseInput === null ? $q->whereNull('fase') : $q->where('fase', $faseInput);
            })
            ->ignore($id);

        $ruleKode = ['required', 'string', 'max:20', $unik];

        $validated = Validator::make($request->all(), [
            'id' => ['sometimes', 'nullable', 'integer', 'exists:capaian_pembelajaran,id'],
            'kode' => $ruleKode,
            'deskripsi' => ['required', 'string'],
            'tingkat' => ['sometimes', 'nullable', 'string', 'max:50'],
            'fase' => ['sometimes', 'nullable', 'string', 'max:5', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'elemen_cp' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sumber_regulasi' => ['sometimes', 'nullable', 'string', 'max:500'],
            'mapel_id' => ['sometimes', 'nullable', 'integer', 'exists:subjects,id'],
        ])->validate();

        // Kelas yang dikirim harus cocok dengan fasenya; fase diturunkan dari kelas bila kosong.
        $faseValid = $validated['fase'] ?? null;
        if ($kelas !== null) {
            if ($kelas < 1 || $kelas > 13) {
                throw ValidationException::withMessages(['tingkat' => 'Kelas harus antara 1 dan 13.']);
            }
            $faseKelas = CapaianPembelajaran::faseDariTingkat($kelas);
            if ($faseKelas === null) {
                throw ValidationException::withMessages(['tingkat' => 'Kelas tidak dikenali.']);
            }
            if ($faseValid !== null && $faseValid !== $faseKelas) {
                throw ValidationException::withMessages(['tingkat' => "Kelas {$kelas} masuk Fase {$faseKelas}, bukan Fase {$faseValid}."]);
            }
            $faseValid = $faseValid ?? $faseKelas;
        }
        $kelasValid = $kelas !== null ? (string) $kelas : null;

        if ($faseValid !== null) {
            $faseAktif = CapaianPembelajaran::faseAktif();
            if (! in_array($faseValid, $faseAktif, true)) {
                $jenjangAktif = strtoupper(trim((string) \App\Models\AppSetting::instance()->jenjang)) ?: 'saat ini';
                throw ValidationException::withMessages([
                    'fase' => "Fase {$faseValid} tidak aktif untuk jenjang {$jenjangAktif} (fase aktif: ".implode(', ', $faseAktif).').',
                ]);
            }
        }

        // Hanya master CP milik sekolah yang boleh disunting dari halaman ini;
        // TP punyanya guru punya halamannya sendiri.
        $cpLama = ! empty($validated['id'])
            ? CapaianPembelajaran::query()->master()->findOrFail($validated['id'])
            : null;

        // Tolak Master CP ganda: mapel, fase, kelas, dan isi CP sama.
        $duplikat = CapaianPembelajaran::duplikatMaster([
            'mapel_id' => ($cpLama === null || $request->has('mapel_id')) ? ($validated['mapel_id'] ?? null) : $cpLama->mapel_id,
            'fase' => ($cpLama === null || $request->has('fase') || $request->has('tingkat')) ? $faseValid : $cpLama->fase,
            'tingkat' => ($cpLama === null || $request->has('fase') || $request->has('tingkat')) ? $kelasValid : $cpLama->tingkat,
            'deskripsi' => $validated['deskripsi'],
        ], $cpLama?->id);

        if ($duplikat !== null) {
            throw ValidationException::withMessages([
                'deskripsi' => "Master CP yang sama sudah ada (kode {$duplikat->kode}). Periksa mapel, fase, kelas, dan deskripsi.",
            ]);
        }

        if ($cpLama !== null) {
            $cp = $cpLama;
            $cp->update([
                'kode' => $validated['kode'],
                'deskripsi' => $validated['deskripsi'],
                // Kolom yang tidak dikirim tidak dikosongkan. Saat fase/kelas dikirim,
                // keduanya disimpan sinkron agar kelas tampil sesuai fasenya.
                'tingkat' => $request->has('fase') || $request->has('tingkat') ? $kelasValid : $cp->tingkat,
                'fase' => $request->has('fase') || $request->has('tingkat') ? $faseValid : $cp->fase,
                'elemen_cp' => $request->has('elemen_cp') ? ($validated['elemen_cp'] ?? null) : $cp->elemen_cp,
                'sumber_regulasi' => $request->has('sumber_regulasi') ? ($validated['sumber_regulasi'] ?? null) : $cp->sumber_regulasi,
                'mapel_id' => $request->has('mapel_id') ? ($validated['mapel_id'] ?? null) : $cp->mapel_id,
            ]);

            (new CpElemenSync)->sinkronkanMaster($cp->fresh());

            return response()->json([
                'success' => true,
                'message' => 'Capaian pembelajaran berhasil diperbarui.',
                'data' => $cp,
            ]);
        }

        $cp = CapaianPembelajaran::create([
            'kode' => $validated['kode'],
            'deskripsi' => $validated['deskripsi'],
            'tingkat' => $kelasValid,
            'fase' => $faseValid,
            'elemen_cp' => $validated['elemen_cp'] ?? null,
            'sumber_regulasi' => $validated['sumber_regulasi'] ?? null,
            'mapel_id' => $validated['mapel_id'] ?? null,
        ]);

        (new CpElemenSync)->sinkronkanMaster($cp->fresh());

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

    /** Hapus beberapa master CP sekaligus; CP yang masih dipakai dilewati. */
    public function hapusCapaianMassal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $list = CapaianPembelajaran::query()->master()->whereIn('id', $validated['ids'])->get();
        if ($list->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Data CP yang dipilih tidak ditemukan.',
            ], 422);
        }

        $dihapus = 0;
        $dilewati = 0;
        foreach ($list as $cp) {
            if ($cp->isUsed()) {
                $dilewati++;
                continue;
            }
            $cp->delete();
            $dihapus++;
        }

        if ($dihapus === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Semua CP terpilih masih dipakai kartu soal, bank soal, atau buku nilai guru.',
                'dilewati' => $dilewati,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $dihapus.' CP berhasil dihapus.'.
                ($dilewati > 0 ? ' '.$dilewati.' CP dilewati karena masih dipakai.' : ''),
            'dihapus' => $dihapus,
            'dilewati' => $dilewati,
        ]);
    }

    /** Ekspor master CP sesuai filter aktif halaman (mapel, fase, kata kunci). */
    public function eksporCapaian(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $search = $request->input('search', $request->input('q'));
        $tingkat = $request->input('tingkat', $request->input('fase'));
        $mapelId = $request->filled('mapel_id') ? (int) $request->input('mapel_id') : null;

        $list = CapaianPembelajaran::query()
            ->master()
            ->with('subject')
            ->when($mapelId, fn ($q) => $q->where('mapel_id', $mapelId))
            ->when(! empty($search), function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->when(! empty($tingkat), fn ($q) => $q->untukFase($tingkat))
            ->orderBy('kode')
            ->get();

        $rows = [];
        foreach ($list as $cp) {
            $kelas = trim((string) $cp->tingkat);
            $rows[] = [
                $cp->kode,
                $cp->subject->name ?? '',
                CapaianPembelajaran::faseEfektif($cp->fase, $cp->tingkat) ?? '',
                ctype_digit($kelas) ? $kelas : '',
                $cp->elemen_cp ?? '',
                $cp->deskripsi ?? '',
                $cp->sumber_regulasi ?? '',
            ];
        }

        return app(OfficeExportService::class)->xlsx(
            self::KOLOM_EXCEL_CP,
            $rows,
            'capaian-pembelajaran.xlsx',
            'Capaian Pembelajaran'
        );
    }

    /** Header kolom berkas Excel CP (dipakai ekspor, template, dan impor). */
    private const KOLOM_EXCEL_CP = [
        'Kode CP', 'Mata Pelajaran', 'Fase', 'Kelas', 'Elemen CP', 'Deskripsi', 'Sumber Regulasi',
    ];

    /** Unduh template impor CP berisi contoh baris. */
    public function templateCapaian(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return app(OfficeExportService::class)->xlsx(
            self::KOLOM_EXCEL_CP,
            [
                ['CP-EKO-E-001', 'Ekonomi', 'E', '10', 'Bilangan dan Operasi', 'Peserta didik mampu menjelaskan konsep dasar ekonomi dan penerapannya dalam kehidupan sehari-hari.', 'Permendikbudristek No. 56 Tahun 2022'],
            ],
            'template_import_capaian_pembelajaran.xlsx',
            'Template Import CP'
        );
    }

    /**
     * Impor CP dari .xlsx/.xls/.csv.
     * Baris dengan kode + mapel + fase yang sama diperbarui; kode kosong dibuat otomatis.
     */
    public function imporCapaian(Request $request): JsonResponse
    {
        $request->validate([
            'file_cp' => ['required', 'file', 'max:10240', 'mimes:csv,txt,xlsx,xls'],
        ]);

        try {
            $rows = app(TabularFileParser::class)->rows($request->file('file_cp'));
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas tidak dapat dibaca: '.$e->getMessage(),
            ], 422);
        }

        if (count($rows) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas kosong atau hanya berisi baris header.',
            ], 422);
        }

        $header = array_map(fn ($v) => mb_strtolower(trim((string) $v)), array_values(array_shift($rows)));
        $cariKolom = function (array $alias) use ($header): ?int {
            foreach ($alias as $a) {
                foreach ($header as $i => $nama) {
                    if ($nama === $a || str_contains($nama, $a)) {
                        return $i;
                    }
                }
            }

            return null;
        };
        $kolom = [
            'kode' => $cariKolom(['kode cp', 'kode']) ?? 0,
            'mapel' => $cariKolom(['mata pelajaran', 'mapel']) ?? 1,
            'fase' => $cariKolom(['fase']) ?? 2,
            'kelas' => $cariKolom(['kelas', 'tingkat']) ?? 3,
            'elemen' => $cariKolom(['elemen cp', 'elemen']) ?? 4,
            'deskripsi' => $cariKolom(['deskripsi cp', 'deskripsi']) ?? 5,
            'sumber' => $cariKolom(['sumber regulasi', 'sumber']) ?? 6,
        ];

        // Peta mapel: cocokkan berdasarkan nama, kode, atau singkatan.
        $mapelPeta = [];
        foreach (Subject::query()->get(['id', 'name', 'code', 'short_name']) as $s) {
            if (filled($s->name)) {
                $mapelPeta[mb_strtolower(trim((string) $s->name))] = $s->id;
            }
            if (filled($s->code)) {
                $mapelPeta[mb_strtoupper(trim((string) $s->code))] = $s->id;
            }
            if (filled($s->short_name)) {
                $mapelPeta[mb_strtoupper(trim((string) $s->short_name))] = $s->id;
            }
        }

        $baru = 0;
        $diperbarui = 0;
        $dilewati = 0;
        $galat = [];
        $sync = new CpElemenSync;

        foreach ($rows as $idx => $cols) {
            $cols = array_values($cols);
            $nomor = $idx + 2;
            $ambil = fn (string $key): string => trim((string) ($cols[$kolom[$key]] ?? ''));

            if (implode('', array_map(fn ($v) => trim((string) $v), $cols)) === '') {
                $dilewati++;
                continue;
            }

            $deskripsi = $ambil('deskripsi');
            if ($deskripsi === '') {
                $galat[] = "Baris {$nomor}: deskripsi CP kosong.";
                $dilewati++;
                continue;
            }

            $namaMapel = $ambil('mapel');
            $mapelId = null;
            if ($namaMapel !== '') {
                $mapelId = $mapelPeta[mb_strtolower($namaMapel)] ?? $mapelPeta[mb_strtoupper($namaMapel)] ?? null;
                if ($mapelId === null) {
                    $galat[] = "Baris {$nomor}: mata pelajaran \"{$namaMapel}\" tidak ditemukan.";
                    $dilewati++;
                    continue;
                }
            }

            $fase = mb_strtoupper($ambil('fase'));
            $kelasStr = $ambil('kelas');
            // Sel angka Excel kadang terbaca '10.0'.
            if (preg_match('/^(\d+)\.0+$/', $kelasStr, $m) === 1) {
                $kelasStr = $m[1];
            }
            $kelas = ctype_digit($kelasStr) ? (int) $kelasStr : null;
            if ($kelasStr !== '' && $kelas === null) {
                $galat[] = "Baris {$nomor}: kelas \"{$kelasStr}\" harus berupa angka.";
                $dilewati++;
                continue;
            }
            if ($kelas !== null) {
                if ($kelas < 1 || $kelas > 13) {
                    $galat[] = "Baris {$nomor}: kelas harus antara 1 dan 13.";
                    $dilewati++;
                    continue;
                }
                $faseKelas = CapaianPembelajaran::faseDariTingkat($kelas);
                if ($fase === '') {
                    $fase = (string) $faseKelas;
                } elseif ($faseKelas !== $fase) {
                    $galat[] = "Baris {$nomor}: kelas {$kelas} masuk Fase {$faseKelas}, bukan Fase {$fase}.";
                    $dilewati++;
                    continue;
                }
            }
            if (! in_array($fase, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
                $galat[] = "Baris {$nomor}: fase harus A-F.";
                $dilewati++;
                continue;
            }

            $kode = $ambil('kode');
            if ($kode === '') {
                $kode = CapaianPembelajaran::kodeCpBerikutnya($mapelId, $fase);
            }
            if (CapaianPembelajaran::sanitasiKodeCp($kode) === null) {
                $galat[] = "Baris {$nomor}: kode \"{$kode}\" hanya boleh huruf, angka, dash, titik, atau garis bawah.";
                $dilewati++;
                continue;
            }
            if (mb_strlen($kode) > 20) {
                $galat[] = "Baris {$nomor}: kode \"{$kode}\" maksimal 20 karakter.";
                $dilewati++;
                continue;
            }

            $elemen = mb_substr($ambil('elemen'), 0, 100) ?: null;
            $sumber = mb_substr($ambil('sumber'), 0, 500) ?: null;
            $kelasValid = $kelas !== null ? (string) $kelas : null;

            try {
                $cp = CapaianPembelajaran::query()
                    ->master()
                    ->where('kode', $kode)
                    ->where('fase', $fase)
                    ->where(function ($q) use ($mapelId) {
                        $mapelId === null ? $q->whereNull('mapel_id') : $q->where('mapel_id', $mapelId);
                    })
                    ->first();

                // Tolak baris yang isinya sama dengan Master CP lain, baik dari
                // berkas yang sama maupun data yang sudah ada.
                $duplikat = CapaianPembelajaran::duplikatMaster([
                    'mapel_id' => $mapelId,
                    'fase' => $fase,
                    'tingkat' => $kelasValid,
                    'deskripsi' => $deskripsi,
                ], $cp?->id);

                if ($duplikat !== null) {
                    $galat[] = "Baris {$nomor}: Master CP ganda dengan kode {$duplikat->kode} (mapel, fase, kelas, dan deskripsi sama).";
                    $dilewati++;
                    continue;
                }

                if ($cp !== null) {
                    $cp->update([
                        'deskripsi' => $deskripsi,
                        'tingkat' => $kelasValid,
                        'elemen_cp' => $elemen,
                        'sumber_regulasi' => $sumber,
                    ]);
                    $diperbarui++;
                } else {
                    $cp = CapaianPembelajaran::create([
                        'kode' => $kode,
                        'deskripsi' => $deskripsi,
                        'tingkat' => $kelasValid,
                        'fase' => $fase,
                        'elemen_cp' => $elemen,
                        'sumber_regulasi' => $sumber,
                        'mapel_id' => $mapelId,
                    ]);
                    $baru++;
                }

                $sync->sinkronkanMaster($cp->fresh());
            } catch (\Throwable $e) {
                $galat[] = "Baris {$nomor}: gagal disimpan ({$e->getMessage()}).";
                $dilewati++;
            }
        }

        $jumlah = $baru + $diperbarui;
        if ($jumlah === 0) {
            return response()->json([
                'success' => false,
                'message' => $galat !== [] ? 'Tidak ada CP yang diimpor.' : 'Tidak ada data CP yang bisa diimpor.',
                'errors' => $galat,
                'total' => 0,
                'dilewati' => $dilewati,
            ], 422);
        }

        $pesan = "Berhasil mengimpor {$jumlah} CP ({$baru} baru, {$diperbarui} diperbarui)"
            .($dilewati > 0 ? ", {$dilewati} baris dilewati" : '').'.';

        return response()->json([
            'success' => true,
            'message' => $pesan,
            'total' => $jumlah,
            'baru' => $baru,
            'diperbarui' => $diperbarui,
            'dilewati' => $dilewati,
            'errors' => $galat,
        ]);
    }

    /**
     * Validasi parameter cakupan CP AI (mapel, fase aktif sesuai jenjang, dan kelas).
     *
     * @param  array<string, mixed>  $validated
     * @return array{subject: Subject, fase: string, kelasValid: ?string, overrideAgama: ?bool}
     */
    private function validasiCakupanAi(array $validated): array
    {
        $fase = isset($validated['fase']) && trim((string) $validated['fase']) !== ''
            ? strtoupper(trim((string) $validated['fase']))
            : null;

        $kelasInput = trim((string) ($validated['tingkat'] ?? ''));
        if ($kelasInput !== '' && ! ctype_digit($kelasInput)) {
            throw ValidationException::withMessages(['tingkat' => 'Kelas harus berupa angka 1–13.']);
        }
        $kelas = $kelasInput !== '' ? (int) $kelasInput : null;

        if ($kelas !== null) {
            if ($kelas < 1 || $kelas > 13) {
                throw ValidationException::withMessages(['tingkat' => 'Kelas harus antara 1 dan 13.']);
            }
            $faseKelas = CapaianPembelajaran::faseDariTingkat($kelas);
            if ($faseKelas === null) {
                throw ValidationException::withMessages(['tingkat' => 'Kelas tidak dikenali.']);
            }
            if ($fase !== null && $fase !== $faseKelas) {
                throw ValidationException::withMessages(['tingkat' => "Kelas {$kelas} masuk Fase {$faseKelas}, bukan Fase {$fase}."]);
            }
            $fase ??= $faseKelas;
        }

        if ($fase === null) {
            throw ValidationException::withMessages(['fase' => 'Pilih Fase atau Kelas terlebih dahulu.']);
        }

        $faseAktif = CapaianPembelajaran::faseAktif();
        if (! in_array($fase, $faseAktif, true)) {
            $jenjangAktif = strtoupper(trim((string) \App\Models\AppSetting::instance()->jenjang)) ?: 'saat ini';
            throw ValidationException::withMessages([
                'fase' => "Fase {$fase} tidak aktif untuk jenjang {$jenjangAktif} (fase aktif: ".implode(', ', $faseAktif).').',
            ]);
        }

        $subject = Subject::query()->findOrFail((int) $validated['mapel_id']);
        $kelasValid = $kelas !== null ? (string) $kelas : null;
        $overrideAgama = array_key_exists('is_agama', $validated) && $validated['is_agama'] !== null
            ? (bool) $validated['is_agama']
            : null;

        return compact('subject', 'fase', 'kelasValid', 'overrideAgama');
    }

    /**
     * Format respons JSON setelah hasil CP AI disimpan/ditimpa ke database.
     *
     * @param  array<string, mixed>  $hasil
     */
    private function responSimpanCpAi(Subject $subject, string $fase, ?string $kelasValid, array $hasil, string $catatan = ''): JsonResponse
    {
        $cakupanLabel = $kelasValid !== null
            ? "Kelas {$kelasValid} (Fase {$fase})"
            : "Fase {$fase}";

        $ringkasanTimpa = [];
        if ($hasil['dihapus'] > 0) {
            $ringkasanTimpa[] = "{$hasil['dihapus']} CP lama dihapus";
        }
        if ($hasil['ditimpa_in_place'] > 0) {
            $ringkasanTimpa[] = "{$hasil['ditimpa_in_place']} CP terpakai diperbarui";
        }
        if ($hasil['dipertahankan'] > 0) {
            $ringkasanTimpa[] = "{$hasil['dipertahankan']} CP lama dipertahankan karena masih dipakai";
        }

        $pesan = "Berhasil menyimpan {$hasil['total']} CP {$subject->name} ({$cakupanLabel}) mengacu pada {$hasil['regulasi']}."
            .($ringkasanTimpa !== [] ? ' ('.implode(', ', $ringkasanTimpa).').' : '');

        return response()->json([
            'success' => true,
            'message' => $pesan,
            'data' => $hasil['items'],
            'regulasi' => $hasil['regulasi'],
            'is_agama' => $hasil['is_agama'],
            'fase' => $hasil['fase'],
            'tingkat' => $hasil['tingkat'],
            'baru' => $hasil['baru'],
            'ditimpa_in_place' => $hasil['ditimpa_in_place'],
            'dihapus' => $hasil['dihapus'],
            'dipertahankan' => $hasil['dipertahankan'],
            'total' => $hasil['total'],
            'catatan' => $catatan,
        ]);
    }

    /**
     * Generate Master CP mata pelajaran per kelas/fase menggunakan Gemini AI
     * sesuai Kepka BSKAP 046/H/KR/2025 atau Kepka BKPDM 020/2026 (mapel agama).
     * Jika `preview=1`, mengembalikan draf tanpa menyentuh database; selainnya
     * langsung menimpa data CP lama untuk mapel & kelas/fase terpilih.
     */
    public function generateCapaianAi(Request $request, GenerasiCpAiAction $generasiCp): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'fase' => ['nullable', 'string', 'max:5', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'tingkat' => ['nullable', 'string', 'max:10'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'is_agama' => ['nullable', 'boolean'],
            'preview' => ['nullable', 'boolean'],
        ])->validate();

        ['subject' => $subject, 'fase' => $fase, 'kelasValid' => $kelasValid, 'overrideAgama' => $overrideAgama] = $this->validasiCakupanAi($validated);

        $user = $request->user();
        if ($user === null) {
            return response()->json(['success' => false, 'message' => 'Harus login.'], 403);
        }

        $isPreview = (bool) ($validated['preview'] ?? false);

        try {
            if ($isPreview) {
                $hasil = $generasiCp->preview(
                    $user,
                    $subject,
                    $fase,
                    $kelasValid,
                    (string) ($validated['catatan'] ?? ''),
                    $overrideAgama
                );
            } else {
                $hasil = $generasiCp->execute(
                    $user,
                    $subject,
                    $fase,
                    $kelasValid,
                    (string) ($validated['catatan'] ?? ''),
                    $overrideAgama
                );
            }
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            Log::warning('Gemini generateCapaianAi failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi layanan Gemini AI. Silakan coba lagi.',
            ], 422);
        }

        if ($isPreview) {
            $cakupanLabel = $kelasValid !== null
                ? "Kelas {$kelasValid} (Fase {$fase})"
                : "Fase {$fase}";

            return response()->json([
                'success' => true,
                'preview' => true,
                'message' => 'Berhasil membuat '.count($hasil['items'])." pratinjau CP {$subject->name} ({$cakupanLabel}).",
                'data' => $hasil['items'],
                'regulasi' => $hasil['regulasi'],
                'is_agama' => $hasil['is_agama'],
                'fase' => $hasil['fase'],
                'tingkat' => $hasil['tingkat'],
                'catatan' => $hasil['catatan'],
                'lama_total' => $hasil['lama_total'],
                'lama_dipakai' => $hasil['lama_dipakai'],
            ]);
        }

        return $this->responSimpanCpAi($subject, $fase, $kelasValid, $hasil, (string) ($hasil['catatan'] ?? ''));
    }

    /**
     * Simpan hasil pratinjau CP AI (yang sudah ditinjau/diedit admin) dan timpa data lama.
     */
    public function simpanCapaianAi(Request $request, GenerasiCpAiAction $generasiCp): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'fase' => ['nullable', 'string', 'max:5', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'tingkat' => ['nullable', 'string', 'max:10'],
            'is_agama' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.elemen_cp' => ['nullable', 'string', 'max:100'],
            'items.*.deskripsi' => ['required', 'string'],
            'items.*.sumber_regulasi' => ['nullable', 'string', 'max:500'],
        ])->validate();

        ['subject' => $subject, 'fase' => $fase, 'kelasValid' => $kelasValid, 'overrideAgama' => $overrideAgama] = $this->validasiCakupanAi($validated);

        try {
            $hasil = $generasiCp->simpanDariPreview(
                $subject,
                $fase,
                $kelasValid,
                $validated['items'],
                $overrideAgama
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return $this->responSimpanCpAi($subject, $fase, $kelasValid, $hasil);
    }

    /**
     * Guru aktif yang belum punya Tujuan Pembelajaran (TP) pada semester aktif.
     * Guru biasa hanya melihat dirinya sendiri; admin/panitia melihat seluruh daftar.
     *
     * @return array<int, array{nama_guru: string, name: string}>
     */
    private function guruBelumTp(User $user): array
    {
        $semesterId = AcademicSemester::query()->where('is_active', true)->value('id');

        $denganTp = TujuanPembelajaran::query()
            ->tp()
            ->when($semesterId, fn ($q) => $q->where('academic_semester_id', $semesterId))
            ->distinct()
            ->pluck('teacher_id');

        $query = Teacher::query()
            ->where('is_active', true)
            ->whereNotIn('id', $denganTp);

        if (StaffRole::isTeacher($user)) {
            $query->where('user_id', $user->id);
        }

        return $query->orderBy('name')->limit(50)->get(['id', 'name'])
            ->map(fn (Teacher $t) => ['nama_guru' => $t->name, 'name' => $t->name])
            ->all();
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

    /**
     * Satu panggilan Gemini untuk ketiga endpoint laporan AI (generate-report,
     * suggest-revision, bank-report). Null bila kunci kosong, respons gagal,
     * atau exception — pemanggil yang memutuskan pesan errornya.
     */
    private function tanyaGemini(string $prompt, ?User $user): ?string
    {
        $apiKey = app(AiKeyResolver::class)->forUser($user);
        if ($apiKey === '') {
            return null;
        }

        try {
            $model = \App\Services\GeminiClient::resolveModel();
            $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
            $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
            $response = Http::timeout(45)->post($url, [
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => ['temperature' => 0.6],
            ]);

            if ($response->successful()) {
                return (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
            }
        } catch (\Throwable $e) {
            Log::warning('Gemini quality report failed: '.$e->getMessage());
        }

        return null;
    }

    /**
     * Statistik struktur bank untuk laporan naratif: komposisi jenis & taksonomi,
     * kelengkapan kuota, cakupan TP, status kalibrasi empiris, dan duplikasi
     * internal (fingerprint yang sama dihitung sekali per kemunculan ulang).
     */
    private function statistikBank(QuestionBank $bank): array
    {
        $base = Question::where('question_bank_id', $bank->id);
        $total = (clone $base)->count();

        $perJenis = (clone $base)
            ->selectRaw('question_type, COUNT(*) as n')
            ->groupBy('question_type')
            ->pluck('n', 'question_type')
            ->map(fn ($n) => (int) $n)
            ->all();

        $bloom = (clone $base)
            ->whereNotNull('bloom_level')
            ->selectRaw('UPPER(TRIM(bloom_level)) as lvl, COUNT(*) as n')
            ->groupBy('lvl')
            ->pluck('n', 'lvl')
            ->map(fn ($n) => (int) $n)
            ->all();

        $terkalibrasi = (clone $base)->whereNotNull('facility_index')->count();
        $lemah = (clone $base)->whereNotNull('discrimination_index')->where('discrimination_index', '<', 0.2)->count();
        $pEkstrem = (clone $base)->whereNotNull('facility_index')
            ->where(fn ($q) => $q->where('facility_index', '<', 0.2)->orWhere('facility_index', '>', 0.9))
            ->count();

        // Duplikat internal: fingerprint konten yang muncul lebih dari sekali.
        $fingerprints = [];
        $duplikat = 0;
        foreach ((clone $base)->whereNotNull('content')->limit(1000)->pluck('content') as $konten) {
            $fp = $this->duplicateDetector->fingerprint((string) $konten);
            if ($fp === '') {
                continue;
            }
            if (isset($fingerprints[$fp])) {
                $duplikat++;
            } else {
                $fingerprints[$fp] = true;
            }
        }

        $kelengkapan = $bank->periksaKelengkapanTampil();

        return [
            'total' => $total,
            'per_jenis' => $perJenis,
            'bloom' => $bloom,
            'tampil' => (int) ($bank->total_displayed ?? 0),
            'kelengkapan' => $kelengkapan,
            'kartu_status' => $bank->kartuSoal?->status,
            'terkalibrasi' => $terkalibrasi,
            'rata_p' => ($r = (clone $base)->whereNotNull('facility_index')->avg('facility_index')) !== null ? round((float) $r, 3) : null,
            'rata_d' => ($r = (clone $base)->whereNotNull('discrimination_index')->avg('discrimination_index')) !== null ? round((float) $r, 3) : null,
            'rata_pbis' => ($r = (clone $base)->whereNotNull('point_biserial')->avg('point_biserial')) !== null ? round((float) $r, 3) : null,
            'butir_lemah' => $lemah,
            'butir_p_ekstrem' => $pEkstrem,
            'duplikat_internal' => $duplikat,
            'ber_tp' => (clone $base)->whereNotNull('tujuan_pembelajaran_id')->count(),
            'ber_indikator' => (clone $base)->whereNotNull('competency_target')->where('competency_target', '!=', '')->count(),
        ];
    }
}
