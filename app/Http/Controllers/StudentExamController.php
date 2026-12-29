<?php

namespace App\Http\Controllers;

use App\Actions\Exam\CatatPelanggaranAction;
use App\Actions\Exam\MulaiUjianAction;
use App\Actions\Exam\SelesaiBagianAction;
use App\Actions\Exam\SelesaiUjianAction;
use App\Actions\Exam\SimpanJawabanAction;
use App\Actions\Exam\ToggleRaguAction;
use App\Enums\QuestionType;
use App\Events\ExamActivityChanged;
use App\Http\Controllers\Concerns\ResolvesStudent;
use App\Http\Requests\Exam\LeaveExamRequest;
use App\Http\Requests\Exam\LogViolationRequest;
use App\Http\Requests\Exam\SaveAnswerRequest;
use App\Http\Requests\Exam\SaveAnswersBatchRequest;
use App\Http\Requests\Exam\SaveRemedialAnswerRequest;
use App\Http\Requests\Exam\SaveSignatureRequest;
use App\Http\Requests\Exam\StartExamRequest;
use App\Http\Requests\Exam\ToggleRaguRequest;
use App\Jobs\RecalculateExamScheduleScore;
use App\Models\AppSetting;
use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\Student;
use App\Services\DocumentPdfService;
use App\Services\PengacakOpsi;
use App\Services\RemedialService;
use App\Support\Agama;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class StudentExamController extends Controller
{
    use ResolvesStudent;

    /**
     * Guard kepemilikan attempt (G16): siswa hanya boleh mengakses attempt miliknya sendiri.
     * Peran pengawas/panitia/admin/guru tetap diizinkan untuk kebutuhan operasional.
     */
    protected function authorizeAttempt(Request $request, ExamAttempt $attempt): void
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        if (! $user->isStudent()) {
            return; // staf (admin/guru/panitia/pengawas) — sudah lolos cbt.role di rute terkait
        }

        $student = $user->student ?? Student::where('user_id', $user->id)->first();

        if (! $student || $student->id !== $attempt->student_id) {
            abort(403, 'Unauthorized: ujian ini bukan milik Anda.');
        }
    }

    /**
     * Verifikasi session_token attempt (diterbitkan MulaiUjianAction dan di-rotate
     * setiap resume). Attempt lama tanpa token tetap boleh — token hanya ditegakkan
     * bila attempt memang memilikinya. Reset sesi oleh pengawas mengosongkan kolom
     * ini, sehingga attempt yang disita token-nya otomatis tertolak.
     */
    protected function authorizeAttemptToken(Request $request, ExamAttempt $attempt): void
    {
        if ($attempt->session_token === null) {
            return;
        }

        $token = $request->input('session_token')
            ?? $request->query('session_token')
            ?? $request->header('X-Exam-Token');

        if (! is_string($token) || ! hash_equals($attempt->session_token, $token)) {
            abort(403, 'Sesi ujian tidak valid atau telah direset. Muat ulang halaman ujian.');
        }
    }

    /**
     * Render Student Exam Portal Dashboard (Consistent with CI4 data_jadwal.php).
     */
    public function dashboard(Request $request): View
    {
        $student = $this->studentFor($request);

        $allocation = $student->studentExamAllocations()
            ->with(['examRoom', 'examSession'])
            ->latest('id')
            ->first();

        return view('cbt.siswa.index', compact('student', 'allocation'));
    }

    /**
     * Render Halaman Jadwal Ujian Siswa (Port CI4 data_jadwal.php).
     */
    public function jadwal(Request $request): View
    {
        $student = $this->studentFor($request);

        $allocation = $student->studentExamAllocations()
            ->with(['examRoom', 'examSession'])
            ->latest('id')
            ->first();

        $attempts = ExamAttempt::with(['examSchedule.questionBank', 'examSchedule.examType', 'result'])
            ->where('student_id', $student->id)
            ->orderBy('id', 'desc')
            ->get();

        $perJadwal = $attempts->groupBy('exam_schedule_id');

        $jadwalSaya = ExamSchedule::with([
            'examType',
            'activeSections.questionBank',
            // Hitungan butir yang benar-benar dikirim ujian, bukan kembali ke
            // total_questions bank yang dihitung sebelum butir disembunyikan.
            'questionBank' => fn ($q) => $q->with(['subject', 'teacher'])->withCount([
                'questions as jumlah_tampil' => fn ($qq) => $qq->ditampilkan(),
            ]),
        ])
            ->where('status', 'active')
            ->orderBy('start_time')
            ->get()
            ->filter(function (ExamSchedule $jadwal) use ($student, $perJadwal) {
                $masihBuka = $jadwal->end_time === null || $jadwal->end_time->greaterThanOrEqualTo(now());

                return $this->berlakuUntukKelas($jadwal, $student->classroom_id)
                    && $this->berlakuUntukAgama($jadwal, $student->religion)
                    && ($masihBuka || $perJadwal->get($jadwal->id)?->contains('status', 'in_progress'));
            })
            ->values();

        foreach ($jadwalSaya as $jadwal) {
            $jadwal->current_attempt = $perJadwal->get($jadwal->id)?->first();
        }

        return view('cbt.siswa.jadwal', compact('student', 'allocation', 'jadwalSaya', 'attempts'));
    }

    /**
     * Render Halaman Daftar Nilai Siswa (Port CI4 nilai/index.php & kbm/hasil).
     */
    public function nilai(Request $request): View
    {
        $student = $this->studentFor($request);

        $attempts = ExamAttempt::with(['examSchedule.questionBank.subject', 'examSchedule.examType', 'result'])
            ->where('student_id', $student->id)
            ->whereNotNull('completed_at')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Statistik ringkasan dihitung via query agregat — bukan memuat seluruh
        // riwayat ke memori hanya untuk four angka di header.
        $stat = [
            'total' => ExamAttempt::where('student_id', $student->id)->count(),
            'avg' => ExamResult::where('student_id', $student->id)->avg('final_score') ?? 0,
            'passed' => ExamResult::where('student_id', $student->id)->where('is_passed', true)->count(),
            'remedial' => ExamResult::where('student_id', $student->id)->where('is_passed', false)->count(),
        ];

        return view('cbt.siswa.nilai', compact('student', 'attempts', 'stat'));
    }

    /**
     * Apakah jadwal ini berlaku untuk kelas siswa.
     *
     * `classrooms_scope` kosong = bank berlaku untuk seluruh sekolah (semantik yang sama
     * dipakai DocumentRosterService::kelas()). Siswa tanpa kelas hanya melihat yang
     * sekolah-wide — kalau tidak, dia justru melihat semua kelas.
     */
    private function berlakuUntukKelas(ExamSchedule $jadwal, ?int $classroomId): bool
    {
        $cakupan = array_map('intval', array_filter((array) ($jadwal->questionBank?->classrooms_scope ?? [])));

        if ($cakupan === []) {
            return true;
        }

        return $classroomId !== null && in_array($classroomId, $cakupan, true);
    }

    /**
     * Bank soal yang khusus satu agama tidak ditampilkan kepada siswa agama lain.
     *
     * Data agama berasal dari Dapodik; bila kosong, hanya bank umum yang tampil
     * agar siswa tidak menerima ujian agama yang salah.
     */
    private function berlakuUntukAgama(ExamSchedule $jadwal, ?string $agama): bool
    {
        return Agama::cocok($jadwal->questionBank?->soal_agama, $agama);
    }

    /**
     * Siapkan sesi konfirmasi ujian tanpa mengekspos scheduleId di URL.
     */
    public function prepareKonfirmasi(Request $request): RedirectResponse
    {
        $scheduleId = (int) $request->input('schedule_id');
        ExamSchedule::findOrFail($scheduleId);

        if ($request->hasSession()) {
            $request->session()->put('cbt_konfirmasi_schedule_id', $scheduleId);
            $request->session()->put('cbt_konfirmasi_resume', $request->boolean('resume'));
        }

        return redirect()->route('cbt.view_konfirmasi_aktif');
    }

    /**
     * Render Halaman Konfirmasi Ujian dari sesi aktif (URL tanpa ID).
     */
    public function showActiveKonfirmasi(Request $request): View|Response|RedirectResponse
    {
        $scheduleId = (int) ($request->hasSession() ? $request->session()->get('cbt_konfirmasi_schedule_id') : 0);
        if ($scheduleId <= 0) {
            return redirect()->route('cbt.siswa.jadwal');
        }

        if ($request->hasSession() && $request->session()->get('cbt_konfirmasi_resume')) {
            $request->query->set('resume', '1');
        }

        return $this->showKonfirmasi($request, $scheduleId);
    }

    /**
     * Render Layar Ujian Interaktif dari sesi aktif (URL tanpa attemptId).
     */
    public function showActiveUjian(Request $request): View|Response|RedirectResponse
    {
        $attemptId = (int) ($request->hasSession() ? $request->session()->get('cbt_active_attempt_id') : 0);
        if ($attemptId <= 0) {
            return redirect()->route('cbt.siswa.jadwal');
        }

        return $this->showUjian($request, $attemptId);
    }

    /**
     * Render Halaman Hasil Ujian dari sesi terakhir (URL tanpa attemptId).
     */
    public function showActiveHasil(Request $request): View|RedirectResponse
    {
        $attemptId = (int) ($request->hasSession() ? $request->session()->get('cbt_last_result_attempt_id') : 0);
        if ($attemptId <= 0) {
            return redirect()->route('cbt.siswa.nilai');
        }

        return $this->showHasil($request, $attemptId);
    }

    /**
     * Render Konfirmasi Ujian View (UI Siswa).
     */
    public function showKonfirmasi(Request $request, int $scheduleId): View|Response|RedirectResponse
    {
        $schedule = ExamSchedule::with('questionBank')->findOrFail($scheduleId);

        // Hanya siswa milik user login (tanpa fallback demo — G15)
        $student = $this->studentFor($request);

        // Jika siswa sudah pernah memulai ujian untuk jadwal ini, cegah kembali ke
        // halaman konfirmasi — arahkan langsung ke layar ujian atau hasil.
        if ($student) {
            $existingAttempt = ExamAttempt::where('exam_schedule_id', $schedule->id)
                ->where('student_id', $student->id)
                ->latest('id')
                ->first();

            if ($existingAttempt) {
                if ($existingAttempt->status === 'completed') {
                    return redirect()->route('cbt.view_hasil', ['attemptId' => $existingAttempt->id]);
                }

                if ($existingAttempt->status === 'blocked') {
                    return redirect()->route('cbt.siswa.jadwal')
                        ->with('error', 'Sesi ujian Anda terkunci karena pelanggaran. Hubungi pengawas ruang.');
                }

                // Izinkan tampilkan ulang konfirmasi jika datang dari tombol "Lanjutkan" (?resume=1)
                // atau jika attempt baru direset pengawas (not_started / reset / belum started_at).
                $isActiveAttempt = $existingAttempt->status === 'in_progress' && $existingAttempt->started_at !== null;
                if ($isActiveAttempt && ! $request->boolean('resume')) {
                    return redirect()->route('cbt.view_ujian', ['attemptId' => $existingAttempt->id]);
                }
            }
        }

        // Load student allocation (Room & Session)
        $allocation = $student?->studentExamAllocations()
            ->with(['examRoom', 'examSession'])
            ->latest('id')
            ->first();

        $sessionStatus = [
            'is_allocated' => (bool) $allocation,
            'is_window_valid' => true,
            'message' => null,
        ];

        if ($allocation && $allocation->examSession) {
            $session = $allocation->examSession;
            $now = Carbon::now();
            $today = $now->toDateString();
            $toleranceBefore = (int) config('cbt.allocation.tolerance_minutes_before', 15);
            $toleranceAfter = (int) config('cbt.allocation.tolerance_minutes_after', 15);

            $startStr = strlen($session->start_time) === 5 ? $session->start_time.':00' : $session->start_time;
            $endStr = strlen($session->end_time) === 5 ? $session->end_time.':00' : $session->end_time;

            $sessionStart = Carbon::parse("{$today} {$startStr}")->subMinutes($toleranceBefore);
            $sessionEnd = Carbon::parse("{$today} {$endStr}")->addMinutes($toleranceAfter);

            if (config('cbt.allocation.enforce_session_window', false)) {
                if ($now->lt($sessionStart)) {
                    $sessionStatus['is_window_valid'] = false;
                    $sessionStatus['message'] = "Sesi ujian Anda ({$session->name}) belum dibuka. Waktu pengerjaan dibuka pukul ".$sessionStart->format('H:i');
                } elseif ($now->gt($sessionEnd)) {
                    $sessionStatus['is_window_valid'] = false;
                    $sessionStatus['message'] = "Sesi ujian Anda ({$session->name}) telah berakhir pada pukul ".substr($endStr, 0, 5);
                }
            }
        } elseif (config('cbt.allocation.require_allocation', false)) {
            $sessionStatus['is_window_valid'] = false;
            $sessionStatus['message'] = 'Anda belum terdaftar dalam alokasi ruang dan sesi ujian. Hubungi panitia.';
        }

        // Jadwal di luar jendela aktif (belum dibuka / sudah ditutup / non-aktif)
        // tidak boleh mulai — tombol Lanjut dimatikan sejak konfirmasi;
        // MulaiUjianAction tetap menolak di server sebagai penjaga akhir.
        if (! $schedule->isCurrentlyOpen()) {
            $sessionStatus['is_window_valid'] = false;
            $sessionStatus['message'] = $schedule->status === 'active'
                ? 'Jadwal ujian belum dibuka atau sudah melewati waktu berakhir.'
                : 'Jadwal ujian ini tidak sedang aktif.';
        }

        $schedule->loadMissing(['questionBank', 'activeSections.questionBank']);
        $rencanaBagian = collect($schedule->orderedSectionsPlan())->map(function (array $bag) {
            $count = \App\Models\Question::query()
                ->where('question_bank_id', $bag['question_bank_id'])
                ->ditampilkan()
                ->count();
            $bag['question_count'] = $count;

            return $bag;
        })->values()->all();

        $totalSoal = array_sum(array_column($rencanaBagian, 'question_count'));

        return response()
            ->view('cbt.konfirmasi', compact('schedule', 'student', 'allocation', 'sessionStatus', 'totalSoal', 'rencanaBagian'))
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
    }

    /**
     * Render Layar Ujian Interaktif View (UI Siswa / Alpine.js).
     */
    public function showUjian(Request $request, int $attemptId): View|Response|RedirectResponse
    {
        $attempt = ExamAttempt::with(['examSchedule.questionBank.subject', 'student.classroom', 'answers.question'])->findOrFail($attemptId);
        $this->authorizeAttempt($request, $attempt);

        // Mode remedial (G18): attempt sudah completed tetapi sesi remedial sedang terbuka
        // — pintu masuk dari halaman hasil via ?mode=remedial (FR-EX-05).
        $isRemedial = $request->query('mode') === 'remedial' && $attempt->isRemedialOpen();

        if ($attempt->status === 'completed' && ! $isRemedial) {
            return redirect()->route('cbt.view_hasil', ['attemptId' => $attempt->id]);
        }

        // Attempt terkunci: jangan render layar ujian yang semua endpointnya 403 —
        // arahkan ke jadwal dengan penjelasan. Sesi aktif dibersihkan agar
        // /cbt/ujian (tanpa ID) tidak terus me-resume attempt yang sama.
        if ($attempt->status === 'blocked') {
            if ($request->hasSession()) {
                $request->session()->forget('cbt_active_attempt_id');
            }

            return redirect()->route('cbt.siswa.jadwal')
                ->with('error', 'Sesi ujian Anda terkunci karena pelanggaran. Hubungi pengawas ruang.');
        }

        // Attempt yang belum pernah mulai (setelah "Ulang Ujian", atau baris
        // in_progress tanpa started_at) tidak boleh dirender: timer frontend
        // langsung menganggap waktu habis dan memicu finish pada attempt kosong,
        // menutup jalur ujian ulang dengan nilai nol. Kembali ke jadwal agar
        // siswa masuk ulang lewat konfirmasi → /start.
        if (! $isRemedial && ($attempt->status !== 'in_progress' || ! $attempt->started_at)) {
            if ($request->hasSession()) {
                $request->session()->forget('cbt_active_attempt_id');
            }

            return redirect()->route('cbt.siswa.jadwal')
                ->with('info', 'Sesi ujian ini belum dimulai atau baru direset pengawas. Silakan masuk kembali dari halaman jadwal.');
        }

        // Jika attempt multi-bagian dan bagian aktif saat ini adalah Survei
        // (Karakter / Sulingjar), tampilkan antarmuka reflektif khusus dengan timer
        // independen agar pengalaman siswa tenang dan tidak tercampur layar ujian PG.
        if (! $isRemedial && $attempt->isMultiSection()) {
            $activeSection = $attempt->activeSection();

            if (! $activeSection) {
                $transition = (new SelesaiBagianAction)->execute($attempt);
                if ($transition['finished_exam']) {
                    return redirect()->route('cbt.view_hasil', ['attemptId' => $attempt->id]);
                }
                $activeSection = $transition['next_section'];
            }

            if ($activeSection && $activeSection->isExpired()) {
                $transition = (new SelesaiBagianAction)->execute($attempt, $activeSection);
                if ($transition['finished_exam']) {
                    return redirect()->route('cbt.view_hasil', ['attemptId' => $attempt->id]);
                }
                $activeSection = $transition['next_section'];
            }

            if ($activeSection && $activeSection->isSurvey()) {
                $sectionIds = $activeSection->idButir();
                $surveyQuestions = Question::query()
                    ->whereIn('id', $sectionIds)
                    ->get()
                    ->sortBy(fn ($q) => array_search((int) $q->id, $sectionIds, true))
                    ->values();

                $savedSurveyAnswers = $attempt->answers
                    ->whereIn('question_id', $sectionIds)
                    ->mapWithKeys(fn ($ans) => [(int) $ans->question_id => is_array($ans->answer) ? ($ans->answer[0] ?? '') : (string) ($ans->answer ?? '')])
                    ->all();

                $allSections = $attempt->sections()->with('questionBank')->orderBy('urutan')->get();
                $nextSection = $allSections->first(fn ($s) => $s->status === 'not_started');
                $wajibSelesai = (bool) ($activeSection->scheduleSection?->wajib_selesai ?? true);

                return response()
                    ->view('cbt.ujian_survei', [
                        'attempt' => $attempt,
                        'activeSection' => $activeSection,
                        'allSections' => $allSections,
                        'nextSection' => $nextSection,
                        'surveyQuestions' => $surveyQuestions,
                        'savedSurveyAnswers' => $savedSurveyAnswers,
                        'remainingSeconds' => $activeSection->getRemainingSeconds(),
                        'wajibSelesai' => $wajibSelesai,
                    ])
                    ->withHeaders([
                        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                        'Pragma' => 'no-cache',
                        'Expires' => '0',
                    ]);
            }
        }

        // Jawaban PG/PGK tersimpan sebagai huruf kanonik; peta navigator dan
        // preselect opsi bekerja dalam huruf tampilan, jadi diterjemahkan di sini.
        $acakOpsi = (bool) $attempt->examSchedule?->randomize_options;
        $attempt->loadMissing(['answers.question.parent']);
        $savedAnswersMap = $attempt->answers->mapWithKeys(function ($ans) use ($attempt, $acakOpsi) {
            $answer = $ans->answer;
            $question = $ans->question;
            $interactionType = $question?->interaction_type ?: $question?->parent?->interaction_type;

            if ($acakOpsi
                && $question
                && in_array($question->question_type, [QuestionType::SINGLE_CHOICE, QuestionType::MULTIPLE_CHOICE], true)
                && ! in_array($interactionType, ['hotspot', 'numberline'], true)) {
                $answer = PengacakOpsi::keTampilan($answer, $question->options, $attempt->id.'-'.$question->id);
            }

            return [
                $ans->question_id => [
                    'answer' => $answer,
                    'is_doubtful' => (bool) $ans->is_doubtful,
                ],
            ];
        })->all();

        $activeSection = (! $isRemedial && $attempt->isMultiSection()) ? $attempt->activeSection() : null;
        $examQuestionIds = $activeSection
            ? $activeSection->idButir()
            : ($attempt->question_order_seed ?? []);
        $examRemainingSeconds = $isRemedial
            ? $attempt->getRemedialRemainingSeconds()
            : ($activeSection ? $activeSection->getRemainingSeconds() : $attempt->getRemainingSeconds());
        $examElapsedSeconds = $activeSection && $activeSection->started_at
            ? max(0, (int) $activeSection->started_at->diffInSeconds(now(), false))
            : ($attempt->started_at ? max(0, (int) $attempt->started_at->diffInSeconds(now(), false)) : 0);

        $stageAllSections = $activeSection
            ? $attempt->sections()->with('questionBank')->orderBy('urutan')->orderBy('id')->get()
            : collect();
        $stageNextSection = $stageAllSections->first(fn ($s) => $s->status === 'not_started');
        $stageInfo = $activeSection ? [
            'current_index' => max(1, (int) ($stageAllSections->search(fn ($s) => $s->id === $activeSection->id) + 1)),
            'total_stages' => $stageAllSections->count(),
            'has_next_stage' => $stageNextSection !== null,
            'next_stage_title' => $stageNextSection
                ? ($stageNextSection->questionBank?->kategori_bank === 'sulingjar' ? 'Sulingjar' : ($stageNextSection->questionBank?->kategori_bank === 'survei_karakter' ? 'Survei Karakter' : 'Ujian Utama'))
                : null,
        ] : null;

        return response()
            ->view('cbt.ujian', compact('attempt', 'isRemedial', 'savedAnswersMap', 'examQuestionIds', 'examRemainingSeconds', 'examElapsedSeconds', 'stageInfo'))
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
    }

    /**
     * Render Hasil Ujian Siswa View.
     */
    public function showHasil(Request $request, int $attemptId): View|Response
    {
        $attempt = ExamAttempt::with(['examSchedule.questionBank.subject', 'examSchedule.examType', 'examSchedule.sections.questionBank', 'student.classroom', 'result'])->findOrFail($attemptId);
        $this->authorizeAttempt($request, $attempt);
        $result = $attempt->result;

        if ($request->query('format') === 'pdf') {
            return app(DocumentPdfService::class)->download(
                view('documents.hasil_ujian', [
                    'attempt' => $attempt,
                    'result' => $result,
                    'app' => AppSetting::instance(),
                ]),
                'hasil-ujian-'.$attemptId.'.pdf'
            );
        }

        return view('cbt.hasil', compact('attempt', 'result'));
    }

    /**
     * Start or resume an exam session.
     */
    public function start(StartExamRequest $request, MulaiUjianAction $action): JsonResponse
    {
        $schedule = ExamSchedule::findOrFail($request->input('schedule_id'));

        // Siswa login hanya boleh memulai ujian untuk dirinya sendiri (G16).
        // Untuk klien eksternal (Exam Browser), gunakan /cbt/api/* dengan Bearer token.
        $student = $this->studentFor($request);

        if ($request->filled('student_id') && (int) $request->input('student_id') !== $student->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Anda hanya dapat memulai ujian untuk akun sendiri.',
            ], 403);
        }

        try {
            $attempt = $action->execute(
                $schedule,
                $student,
                $request->input('token'),
                $request->input('device_fingerprint'),
                $request->ip(),
                $request->userAgent()
            );

            if ($request->hasSession()) {
                $request->session()->forget(['cbt_konfirmasi_schedule_id', 'cbt_konfirmasi_resume']);
                $request->session()->put('cbt_active_attempt_id', $attempt->id);
            }

            $activeSection = $attempt->isMultiSection() ? $attempt->activeSection() : null;

            return response()->json([
                'success' => true,
                'message' => 'Sesi ujian berhasil dimulai.',
                'data' => [
                    'attempt_id' => $attempt->id,
                    'session_token' => $attempt->session_token,
                    'active_section_id' => $activeSection?->id,
                    'remaining_seconds' => $activeSection ? $activeSection->getRemainingSeconds() : $attempt->getRemainingSeconds(),
                    'question_order' => $activeSection ? $activeSection->idButir() : $attempt->question_order_seed,
                    'status' => $attempt->status,
                    'redirect' => route('cbt.view_ujian_aktif'),
                ],
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Retrieve a question by ID securely without exposing the answer key (PRD 9.3).
     */
    public function getQuestion(Request $request, int $attemptId, int $questionId): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        if ($attempt->status !== 'in_progress') {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ujian tidak aktif.',
            ], 403);
        }

        $activeSection = $attempt->isMultiSection() ? $attempt->activeSection() : null;
        if ($activeSection ? $activeSection->isExpired() : $attempt->isExpired()) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ujian tidak aktif atau waktu telah habis.',
            ], 403);
        }

        $question = Question::findOrFail($questionId);

        // Butir hanya boleh datang dari set tugas attempt ini. Seed dibuat saat ujian
        // mulai dan hanya berisi butir bertanda tampil, jadi butir cadangan di bank —
        // atau butir milik bank lain — tidak bisa diminta lewat URL.
        if (! $attempt->adakahButir((int) $question->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Butir soal ini bukan bagian ujian Anda.',
            ], 403);
        }

        // Pada jadwal multi-bagian, cegah siswa mengintip butir dari bagian lain
        // (mis. soal Ekonomi saat masih berada di bagian Sulingjar).
        if ($activeSection !== null && ! in_array((int) $question->id, $activeSection->idButir(), true)) {
            return response()->json([
                'success' => false,
                'message' => 'Butir soal ini bukan bagian yang sedang aktif Anda kerjakan.',
            ], 403);
        }

        $question->loadMissing('parent');

        // Fetch student's current saved answer if any
        $savedAnswer = $attempt->answers()->where('question_id', $question->id)->first();

        $interactionType = $question->interaction_type ?: $question->parent?->interaction_type;
        $isInteractive = in_array($interactionType, ['hotspot', 'numberline'], true);

        // Menjodohkan tidak punya options bermakna (['left'=>..,'right'=>..] hanya
        // bentuk simpan editor). Kirim bentuk tampilan supaya siswa bisa menjawab,
        // dan jangan bocorkan pasangan kuncinya.
        $menjodohkan = (! $isInteractive && $question->question_type === QuestionType::MATCHING)
            ? $question->tampilanMenjodohkan(
                (bool) $attempt->examSchedule?->randomize_options,
                $attempt->id.'-'.$question->id,
                $savedAnswer?->answer
            )
            : null;

        // Butir Benar/Salah per pernyataan (pgkk) juga tidak punya opsi bermakna untuk
        // dirender sebagai pilihan tunggal: setiap pernyataan punya penilaian sendiri.
        $pgkk = (! $isInteractive && $question->adalahBenarSalah())
            ? $question->tampilanBenarSalah($savedAnswer?->answer)
            : null;

        $isTeks = in_array($question->question_type, [QuestionType::SHORT_ANSWER, QuestionType::ESSAY], true);
        $tampilanKhusus = $menjodohkan !== null || $pgkk !== null || $isInteractive || $isTeks;

        // PG/PGK: acak opsi dengan huruf tampilan A, B, C, ... (huruf kanonik
        // tidak pernah dikirim). Jawaban tersimpan diterjemahkan ke huruf
        // tampilan supaya pilihan yang tampil tetap terpilih.
        $opsiPayload = empty($question->options) ? null : $question->options;
        $savedPayload = $savedAnswer?->answer;
        $benihOpsi = $attempt->id.'-'.$question->id;

        if (! $tampilanKhusus
            && ! $question->isSurvey()
            && (bool) $attempt->examSchedule?->randomize_options
            && in_array($question->question_type, [QuestionType::SINGLE_CHOICE, QuestionType::MULTIPLE_CHOICE], true)) {
            $opsiAcak = PengacakOpsi::opsiTampil($question->options, $benihOpsi);
            if ($opsiAcak !== null) {
                $opsiPayload = $opsiAcak;
                $savedPayload = PengacakOpsi::keTampilan($savedPayload, $question->options, $benihOpsi);
            }
        }

        $remainingSeconds = $activeSection ? $activeSection->getRemainingSeconds() : $attempt->getRemainingSeconds();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $question->id,
                'type' => $question->question_type->value,
                'is_survey' => $question->isSurvey(),
                'survey_options' => $question->isSurvey() ? $question->opsiSurveiNormal() : null,
                'number' => $question->number,
                'stimulus' => $question->stimulus ?: $question->parent?->stimulus,
                'has_stimulus_group' => $question->parent_id !== null,
                'simulation_url' => $this->safeSimulationUrl($question->simulation_url ?: $question->parent?->simulation_url),
                'interaction_type' => $interactionType,
                'interaction_data' => $this->safeInteractionData($question),
                'content' => $question->content,
                'options' => $tampilanKhusus ? null : $opsiPayload, // Options text only, answer_key is excluded
                'menjodohkan' => $menjodohkan,
                'pgkk' => $pgkk,
                'saved_answer' => $savedPayload,
                'is_doubtful' => (bool) $savedAnswer?->is_doubtful,
                'remaining_seconds' => $remainingSeconds,
            ],
        ]);
    }

    /**
     * Save/autosave an answer atomically with idempotency.
     */
    /**
     * Validasi URL simulasi agar hanya skema http/https atau path relatif lokal yang diizinkan.
     */
    protected function safeSimulationUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return $trimmed;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https'], true)) {
            return $trimmed;
        }

        return null;
    }

    /**
     * Data interaktif yang aman dikirim ke siswa (tanpa kunci jawaban).
     */
    protected function safeInteractionData(Question $question): ?array
    {
        $type = $question->interaction_type ?: $question->parent?->interaction_type;
        $data = $question->interaction_data ?: $question->parent?->interaction_data;
        $data = is_array($data) ? $data : (json_decode((string) $data, true) ?: null);
        if (! $type || ! is_array($data)) {
            return null;
        }

        if ($type === 'hotspot') {
            return [
                'image_url' => $data['image_url'] ?? null,
                'regions' => $data['regions'] ?? [],
            ];
        }

        if ($type === 'numberline') {
            return [
                'min' => $data['min'] ?? 0,
                'max' => $data['max'] ?? 10,
                'step' => $data['step'] ?? 1,
            ];
        }

        return $data;
    }

    public function saveAnswer(SaveAnswerRequest $request, SimpanJawabanAction $action): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($request->input('attempt_id'));
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        try {
            $saved = $action->execute(
                $attempt,
                (int) $request->input('question_id'),
                $request->input('answer'),
                $request->has('is_doubtful') ? $request->boolean('is_doubtful') : null
            );

            // Penyelarasan S5: beri sinyal ke monitoring real-time (Reverb).
            // Kegagalan siaran tidak boleh menggagalkan penyimpanan jawaban.
            try {
                ExamActivityChanged::dispatch(
                    (int) $attempt->exam_schedule_id,
                    'answered',
                    (int) $attempt->id,
                );
            } catch (\Throwable) {
                // abaikan — polling /live-stats tetap menjadi fallback
            }

            $activeSection = $attempt->isMultiSection() ? $attempt->activeSection() : null;
            $remainingSeconds = $activeSection ? $activeSection->getRemainingSeconds() : $attempt->getRemainingSeconds();

            return response()->json([
                'success' => true,
                'message' => 'Jawaban berhasil disimpan.',
                'data' => [
                    'question_id' => $saved->question_id,
                    'revision_version' => $saved->revision_version,
                    'is_doubtful' => $saved->is_doubtful,
                    'remaining_seconds' => $remainingSeconds,
                ],
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Simpan banyak jawaban dalam satu request (flush antrean offline / batched autosave).
     *
     * Setiap butir diproses lewat SimpanJawabanAction yang sama dengan jalur tunggal,
     * jadi idempotensi, skor instan, dan penjagaan butir-tugas tetap berlaku per item.
     * Kegagalan satu butir tidak membatalkan butir lain; hasil per-butir dikembalikan
     * agar klien tahu mana yang harus tetap diantre.
     */
    public function saveAnswersBatch(SaveAnswersBatchRequest $request, SimpanJawabanAction $action): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($request->input('attempt_id'));
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        $saved = [];
        $failed = [];

        foreach ($request->input('answers', []) as $item) {
            $questionId = (int) $item['question_id'];

            try {
                $action->execute(
                    $attempt,
                    $questionId,
                    $item['answer'] ?? null,
                    array_key_exists('is_doubtful', $item) ? (bool) $item['is_doubtful'] : null
                );
                $saved[] = $questionId;
            } catch (InvalidArgumentException $e) {
                $failed[$questionId] = $e->getMessage();
            }
        }

        // Seluruh batch gagal karena sebab level-attempt (sesi tutup/kedaluwarsa/diblokir)
        // → jawab 422 seperti jalur tunggal supaya klien memperlakukannya sebagai penolakan.
        if ($saved === [] && $failed !== []) {
            return response()->json([
                'success' => false,
                'message' => reset($failed) ?: 'Jawaban tidak dapat disimpan.',
                'data' => ['failed' => $failed],
            ], 422);
        }

        // Satu sinyal monitoring per batch — bukan per butir — agar flush massal
        // tidak membanjiri antrean broadcast.
        if ($saved !== []) {
            try {
                ExamActivityChanged::dispatch(
                    (int) $attempt->exam_schedule_id,
                    'answered',
                    (int) $attempt->id,
                );
            } catch (\Throwable) {
                // abaikan — polling /live-stats tetap menjadi fallback
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Jawaban berhasil disimpan.',
            'data' => [
                'saved' => $saved,
                'failed' => $failed,
                'remaining_seconds' => $attempt->getRemainingSeconds(),
            ],
        ]);
    }

    /**
     * Toggle the doubtful flag.
     */
    public function toggleRagu(ToggleRaguRequest $request, ToggleRaguAction $action): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($request->input('attempt_id'));
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        try {
            $updated = $action->execute(
                $attempt,
                (int) $request->input('question_id'),
                $request->has('is_doubtful') ? $request->boolean('is_doubtful') : null
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'question_id' => $updated->question_id,
                    'is_doubtful' => $updated->is_doubtful,
                ],
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Log anti-cheat violation (tab switch, fullscreen exit).
     */
    public function logViolation(LogViolationRequest $request, CatatPelanggaranAction $action): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($request->input('attempt_id'));
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        $hasil = $action->execute(
            $attempt,
            $request->input('event_type'),
            $request->input('payload', []),
            $request->ip()
        );

        $fresh = $attempt->fresh();

        return response()->json([
            'success' => true,
            'message' => $hasil['diblokir']
                ? 'Sesi ujian terkunci karena jumlah pelanggaran. Hubungi pengawas ruang.'
                : 'Aktivitas tercatat.',
            'dihitung' => $hasil['dihitung'],
            'tingkat' => $hasil['tingkat'],
            'violations' => $fresh->violationsSummary(),
            'violations_count' => $fresh->violations_count,
            'status' => $fresh->status,
            'diblokir' => $hasil['diblokir'],
        ]);
    }

    /**
     * Complete and finish the exam session idempotently.
     */
    public function finish(Request $request, int $attemptId, SelesaiUjianAction $action): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        // Attempt terkunci (pelanggaran/proctor) tidak boleh diselesaikan siswa —
        // dinilai hanya lewat jalur staf (PaksaSelesaiPesertaAction) atau dibuka blokirnya.
        if ($attempt->status === 'blocked') {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ujian terkunci. Hubungi pengawas ruang.',
            ], 422);
        }

        // Hanya sesi yang benar-benar berjalan yang boleh difinalisasi siswa.
        // Attempt not_started/reset (mis. habis di-"Ulang Ujian") atau in_progress
        // tanpa started_at akan menghasilkan ExamResult kosong dan menutup
        // jalur ujian ulang; completed tetap diizinkan untuk retry idempoten.
        if ($attempt->status === 'not_started' || $attempt->status === 'reset'
            || ($attempt->status === 'in_progress' && ! $attempt->started_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ujian belum dimulai. Silakan mulai ulang dari halaman jadwal.',
            ], 422);
        }

        // Durasi minimal pengerjaan soal: siswa belum boleh finalisasi selama
        // sisa waktu masih ada dan elapsed sejak mulai < min_answer_minutes.
        // Attempt yang sudah kedaluwarsa (sisa waktu 0) tetap boleh selesai —
        // auto-close dan retry idempoten tidak boleh terjebak ambang minimum.
        $minAnswerMinutes = (int) ($attempt->examSchedule?->min_answer_minutes ?? 0);
        if ($attempt->status === 'in_progress' && $minAnswerMinutes > 0 && $attempt->started_at) {
            $elapsedSeconds = (int) $attempt->started_at->diffInSeconds(now());
            if ($attempt->getRemainingSeconds() > 0 && $elapsedSeconds < $minAnswerMinutes * 60) {
                $sisaDetik = $minAnswerMinutes * 60 - $elapsedSeconds;

                return response()->json([
                    'success' => false,
                    'message' => 'Ujian belum mencapai durasi minimal pengerjaan. Sisa waktu tunggu ±'.ceil($sisaDetik / 60).' menit.',
                    'data' => ['sisa_detik' => $sisaDetik],
                ], 422);
            }
        }

        // Jika attempt multi-bagian dan masih ada bagian survei setelah ujian utama
        // (mis. Ekonomi 60m -> Sulingjar 20m), tutup bagian utama dan arahkan siswa
        // ke bagian survei berikutnya dengan timer penuh.
        if ($attempt->isMultiSection()) {
            $activeSection = $attempt->activeSection();
            $hasPendingAfter = $attempt->sections()
                ->where('status', 'not_started')
                ->when($activeSection, fn ($q) => $q->where('id', '!=', $activeSection->id))
                ->exists();

            if ($hasPendingAfter) {
                $transition = (new SelesaiBagianAction)->execute($attempt, $activeSection);
                if (! $transition['finished_exam']) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Ujian utama selesai. Melanjutkan ke bagian survei berikutnya.',
                        'data' => [
                            'attempt_id' => $attempt->id,
                            'status' => 'in_progress',
                            'finished_exam' => false,
                            'next_section_id' => $transition['next_section']?->id,
                            'redirect' => route('cbt.view_ujian', ['attemptId' => $attempt->id]),
                        ],
                    ]);
                }
            }
        }

        $result = $action->execute($attempt);

        // Hitung ulang nilai jadwal diantrekan ke worker `scoring` (G22/FR-SC-02)
        // — idempoten & unik per jadwal, sehingga submit serentak tidak menumpuk job.
        RecalculateExamScheduleScore::dispatch($attempt->exam_schedule_id);

        // Penyelarasan S5: sinyal selesai ujian untuk monitoring real-time.
        try {
            ExamActivityChanged::dispatch(
                (int) $attempt->exam_schedule_id,
                'finished',
                (int) $attempt->id,
            );
        } catch (\Throwable) {
            // abaikan — polling /live-stats tetap menjadi fallback
        }

        $schedule = $attempt->examSchedule;

        if ($request->hasSession()) {
            $request->session()->forget('cbt_active_attempt_id');
            $request->session()->put('cbt_last_result_attempt_id', $attempt->id);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ujian telah selesai.',
            'data' => [
                'attempt_id' => $attempt->id,
                'status' => 'completed',
                'completed_at' => $attempt->completed_at?->toIso8601String(),
                'total_answered' => $result->total_answered,
                'show_results' => (bool) $schedule?->show_results,
                'score' => $schedule?->show_results ? $result->final_score : null,
                'redirect' => route('cbt.view_hasil_aktif'),
            ],
        ]);
    }

    /**
     * Selesaikan bagian aktif pada jadwal multi-bagian (mis. Sulingjar selesai ->
     * mulai timer penuh Ekonomi 60 menit).
     */
    public function finishSection(Request $request, int $attemptId, SelesaiBagianAction $action): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        if ($attempt->status === 'blocked') {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ujian terkunci. Hubungi pengawas ruang.',
            ], 422);
        }

        $sectionId = (int) $request->input('section_id', 0);
        $targetSection = $sectionId > 0
            ? $attempt->sections()->with('scheduleSection', 'questionBank')->where('id', $sectionId)->first()
            : $attempt->activeSection();

        // S1: Tegakkan flag wajib_selesai pada bagian survei bila waktu masih tersisa.
        // Saat waktu bagian sudah habis, siswa tetap diizinkan lanjut otomatis.
        if ($targetSection
            && $targetSection->isSurvey()
            && ! $targetSection->isExpired()
            && (bool) ($targetSection->scheduleSection?->wajib_selesai ?? false)) {
            $requiredIds = $targetSection->idButir();
            $answeredIds = $attempt->answers()
                ->whereIn('question_id', $requiredIds)
                ->whereNotNull('answer')
                ->pluck('question_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $missingCount = count(array_diff($requiredIds, $answeredIds));

            if ($missingCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Masih ada {$missingCount} pernyataan yang wajib diisi sebelum melanjutkan ke bagian berikutnya.",
                    'data' => ['missing_count' => $missingCount],
                ], 422);
            }
        }

        $transition = $action->execute($attempt, $targetSection);

        if ($transition['finished_exam']) {
            RecalculateExamScheduleScore::dispatch($attempt->exam_schedule_id);
            if ($request->hasSession()) {
                $request->session()->forget('cbt_active_attempt_id');
                $request->session()->put('cbt_last_result_attempt_id', $attempt->id);
            }

            return response()->json([
                'success' => true,
                'message' => 'Seluruh rangkaian ujian telah selesai.',
                'data' => [
                    'finished_exam' => true,
                    'redirect' => route('cbt.view_hasil', ['attemptId' => $attempt->id]),
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Bagian selesai. Melanjutkan ke bagian berikutnya.',
            'data' => [
                'finished_exam' => false,
                'next_section_id' => $transition['next_section']?->id,
                'redirect' => route('cbt.view_ujian', ['attemptId' => $attempt->id]),
            ],
        ]);
    }

    /**
     * Status ringan attempt untuk polling layar ujian.
     *
     * Frontend memanggil ini berkala agar aksi pengawas (blokir, paksa selesai,
     * ulang ujian, reset waktu) terasa dalam hitungan detik — bukan baru saat
     * request tulis berikutnya kebetulan gagal.
     */
    public function attemptStatus(Request $request, int $attemptId): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        $isRemedial = $attempt->isRemedialOpen();
        $activeSection = (! $isRemedial && $attempt->isMultiSection()) ? $attempt->activeSection() : null;

        return response()->json([
            'success' => true,
            'data' => [
                'status' => $attempt->status,
                'is_remedial_open' => $isRemedial,
                'active_section_id' => $activeSection?->id,
                'remaining_seconds' => $isRemedial
                    ? $attempt->getRemedialRemainingSeconds()
                    : ($activeSection ? $activeSection->getRemainingSeconds() : $attempt->getRemainingSeconds()),
            ],
        ]);
    }

    /**
     * Blokir otomatis sesi ujian ketika siswa tidak kembali ke mode layar penuh
     * dalam batas waktu 15 detik.
     */
    public function fullscreenTimeoutBlock(Request $request, int $attemptId): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        if ($attempt->status !== 'in_progress') {
            return response()->json([
                'success' => true,
                'status' => $attempt->status,
                'message' => 'Status sesi saat ini bukan in_progress.',
            ]);
        }

        $attempt->update([
            'status' => 'blocked',
            'proctor_note' => 'Terkunci otomatis: tidak kembali ke mode layar penuh dalam 15 detik.',
        ]);

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'student_id' => $attempt->student_id,
            'event_type' => 'fullscreen_timeout_block',
            'payload' => [
                'reason' => 'Melebihi batas waktu 15 detik untuk kembali ke layar penuh.',
            ],
            'ip_address' => $request->ip(),
            'occurred_at' => Carbon::now(),
        ]);

        try {
            ExamActivityChanged::dispatch(
                (int) $attempt->exam_schedule_id,
                'blocked',
                (int) $attempt->id,
            );
        } catch (\Throwable) {
            // abaikan
        }

        return response()->json([
            'success' => true,
            'status' => 'blocked',
            'message' => 'Sesi ujian Anda otomatis diblokir karena tidak kembali ke mode layar penuh dalam 15 detik. Hubungi pengawas ruang.',
        ]);
    }

    /**
     * Halaman absensi ujian siswa (port Frontend\Cbt::absensi, layout siswa).
     * Menampilkan riwayat kehadiran + status tanda tangan per jadwal.
     */
    public function absensi(Request $request): View|RedirectResponse
    {
        $student = $request->user()?->student
            ?? ($request->user() ? Student::where('user_id', $request->user()->id)->first() : null);

        if (! $student) {
            return redirect()->route('login')->withErrors(['login' => 'Data siswa tidak ditemukan.']);
        }

        $attempts = ExamAttempt::with(['examSchedule.questionBank.subject', 'examSchedule.examType'])
            ->where('student_id', $student->id)
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Statistik via query agregat; has_signature (kolom DB) menggantikan
        // pengecekan filesystem per baris.
        $stat = [
            'total' => ExamAttempt::where('student_id', $student->id)->count(),
            'hadir' => ExamAttempt::where('student_id', $student->id)->whereIn('status', ['in_progress', 'completed'])->count(),
            'signed' => ExamAttempt::where('student_id', $student->id)->where('has_signature', true)->count(),
        ];

        foreach ($attempts as $attempt) {
            // Nama file deterministik per (siswa, jadwal) — satu flag cukup untuk
            // semua attempt jadwal itu.
            $attempt->signature_url = $attempt->has_signature
                ? route('cbt.ttd_siswa', ['attemptId' => $attempt->id])
                : null;
        }

        return view('cbt.siswa.absensi', [
            'student' => $student,
            'attempts' => $attempts,
            'stat' => $stat,
        ]);
    }

    /**
     * Simpan tanda tangan digital (canvas PNG base64)
     * — port Frontend\Cbt::saveSignature ke storage disk publik + jejak audit.
     */
    public function saveSignature(SaveSignatureRequest $request): JsonResponse
    {
        $attempt = ExamAttempt::with('examSchedule')->findOrFail($request->input('attempt_id'));
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        $binary = base64_decode((string) substr(
            $request->input('signature_data'),
            strlen('data:image/png;base64,')
        ), true);

        if ($binary === false || strlen($binary) < 64) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal meng-decode gambar tanda tangan.',
            ], 422);
        }

        $path = $this->signaturePath($attempt);
        Storage::disk('local')->put($path, $binary);
        $attempt->update(['has_signature' => true]);

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'student_id' => $attempt->student_id,
            'event_type' => 'SIGNATURE_SAVED',
            'payload' => [
                'path' => $path,
                'size' => strlen($binary),
                'exam_schedule_id' => $attempt->exam_schedule_id,
            ],
            'ip_address' => $request->ip(),
            'occurred_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tanda tangan tersimpan.',
            'data' => [
                'signature_url' => route('cbt.ttd_siswa', ['attemptId' => $attempt->id]),
            ],
        ]);
    }

    /**
     * Catat keluar dari layar ujian (audit belaka, BUKAN pelanggaran)
     * — port Frontend\Cbt::leavecbt.
     */
    public function leavecbt(LeaveExamRequest $request): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($request->input('attempt_id'));
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'student_id' => $attempt->student_id,
            'event_type' => 'LEAVE_CBT',
            'payload' => [
                'exam_schedule_id' => $attempt->exam_schedule_id,
                'reason' => $request->input('reason'),
            ],
            'ip_address' => $request->ip(),
            'occurred_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'redirect' => route('cbt.siswa.dashboard'),
        ]);
    }

    /**
     * Lokasi berkas tanda tangan konsisten dengan konvensi CI4 ttd_siswa:
     * student_{studentId}_schedule_{scheduleId}.png
     */
    protected function signaturePath(ExamAttempt $attempt): string
    {
        return sprintf('ttd_siswa/student_%d_schedule_%d.png', $attempt->student_id, $attempt->exam_schedule_id);
    }

    /**
     * Tanda tangan disimpan di disk private; berkas lama mungkin masih di disk
     * public dari sebelum migrasi — cek keduanya.
     */
    protected function signatureExists(string $path): bool
    {
        return Storage::disk('local')->exists($path) || Storage::disk('public')->exists($path);
    }

    /**
     * Sajikan berkas tanda tangan hanya untuk pemilik attempt / staf berwenang.
     * Nama file tidak lagi bisa ditebak untuk diunduh langsung dari disk publik.
     */
    public function tandaTangan(Request $request, int $attemptId)
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        $this->authorizeAttempt($request, $attempt);

        $path = $this->signaturePath($attempt);

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path, 'ttd.png', ['Content-Type' => 'image/png']);
        }

        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, 'ttd.png', ['Content-Type' => 'image/png']);
    }

    /* ---------------------------------------------------------------------
     | Alur Remedial (FR-EX-05) — port Frontend\Cbt::{cek|mulai|getSoal|
     | saveJawaban|selesai}Remedial
     --------------------------------------------------------------------- */

    /**
     * Cek kelayakan & sisa percobaan remedial (port cekRemedial).
     */
    public function cekRemedial(Request $request, RemedialService $service): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($request->input('attempt_id'));
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        $info = $service->check($attempt->examSchedule, $attempt);

        return response()->json([
            'success' => true,
            'eligible' => $info['eligible'],
            'nilai' => $info['nilai'],
            'kkm' => (float) $info['kkm'],
            'total_soal' => $info['total_soal'],
            'jumlah_benar' => $info['jumlah_benar'],
            'jumlah_salah' => $info['jumlah_salah'],
            'max_remedial' => $info['max_remedial'],
            'remedial_attempt' => $info['remedial_attempt'],
            'sisa_remedial' => $info['sisa_remedial'],
            'remedial_exhausted' => $info['remedial_exhausted'],
            'remedial_open' => $info['remedial_open'],
            'message' => $info['message'],
        ]);
    }

    /**
     * Mulai sesi remedial (port mulaiRemedial).
     */
    public function mulaiRemedial(Request $request, RemedialService $service): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($request->input('attempt_id'));
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        try {
            $started = $service->start($attempt);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Sesi remedial dimulai.',
            'data' => [
                'attempt_id' => $attempt->id,
                'remedial_attempt' => $started['remedial_attempt'],
                'sisa_remedial' => $started['sisa_remedial'],
                'remaining_seconds' => $attempt->fresh()->getRemedialRemainingSeconds(),
                'redirect' => route('cbt.view_ujian', ['attemptId' => $attempt->id]).'?mode=remedial',
            ],
        ]);
    }

    /**
     * Daftar butir + status benar/salah untuk mode remedial (port getSoalRemedial).
     * Tanpa kunci jawaban.
     */
    public function getSoalRemedial(Request $request, RemedialService $service): JsonResponse
    {
        $attempt = ExamAttempt::with('examSchedule.questionBank.questions')->findOrFail($request->input('attempt_id'));
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        if (! $attempt->isRemedialOpen()) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi remedial tidak aktif untuk jadwal ini.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $service->soalDenganStatus($attempt),
        ]);
    }

    /**
     * Simpan jawaban remedial — hanya soal salah/kosong (port saveJawabanRemedial).
     */
    public function saveJawabanRemedial(SaveRemedialAnswerRequest $request, RemedialService $service): JsonResponse
    {
        $attempt = ExamAttempt::findOrFail($request->input('attempt_id'));
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        try {
            $saved = $service->simpanJawaban(
                $attempt,
                (int) $request->input('question_id'),
                $request->input('answer'),
                $request->ip()
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'error' => str_contains($e->getMessage(), 'habis') ? 'expired' : 'blocked_or_locked',
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Jawaban tersimpan.',
            'is_remedial' => true,
            'data' => $saved,
        ]);
    }

    /**
     * Selesai remedial + hitung ulang nilai (port selesaiRemedial).
     */
    public function selesaiRemedial(Request $request, RemedialService $service): JsonResponse
    {
        $attempt = ExamAttempt::with('examSchedule')->findOrFail($request->input('attempt_id'));
        $this->authorizeAttempt($request, $attempt);
        $this->authorizeAttemptToken($request, $attempt);

        try {
            $outcome = $service->selesai($attempt);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        // Nilai remedial mengubah hasil akhir jadwal — hitung ulang diantrekan (G22)
        RecalculateExamScheduleScore::dispatch($attempt->exam_schedule_id);

        return response()->json([
            'success' => true,
            'message' => 'Remedial selesai. Nilai sudah dihitung.',
            'data' => [
                'attempt_id' => $attempt->id,
                'nilai_akhir' => $outcome['nilai_akhir'],
                'total_answered' => $outcome['result']->total_answered,
                'total_correct' => $outcome['result']->total_correct,
                'total_questions' => $outcome['result']->total_questions,
                'redirect' => route('cbt.view_hasil', ['attemptId' => $attempt->id]),
            ],
        ]);
    }
}
