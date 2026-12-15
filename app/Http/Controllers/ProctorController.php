<?php

namespace App\Http\Controllers;

use App\Actions\Proctor\BukaKunciPesertaAction;
use App\Actions\Proctor\PaksaSelesaiPesertaAction;
use App\Actions\Proctor\ResetLoginPesertaAction;
use App\Actions\Proctor\ResetTimerPesertaAction;
use App\Actions\Proctor\TambahWaktuPesertaAction;
use App\Actions\Proctor\UlangUjianPesertaAction;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Student;
use App\Services\LiveExamStatsService;
use App\Services\ProctorScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class ProctorController extends Controller
{
    /**
     * Get real-time status of all participants for a schedule or all active schedules (FR-OP-01).
     *
     * Mendukung $scheduleId = 'all' agar pengawas di ruang gabungan (beberapa kelas & mapel
     * berbeda pada jam yang sama) dapat memantau seluruh siswa dalam satu layar.
     */
    public function getMonitorStatus(Request $request, string $scheduleId): JsonResponse
    {
        $scope = ProctorScope::resolve($request->user());

        if ($scheduleId === 'all') {
            $schedules = ExamSchedule::with('questionBank.subject')
                ->whereIn('status', ['active', 'draft'])
                ->when(! $scope->unrestricted, fn ($q) => $q->whereIn('id', $scope->scheduleIds() ?: [0]))
                ->latest()
                ->get()
                ->keyBy('id');

            $scheduleIds = $schedules->keys()->all();

            $attempts = collect();
            $notStarted = collect();

            if ($scheduleIds !== []) {
                // Monitor dipoll tiap 5 detik per pengawas — jangan memuat seluruh baris
                // exam_answers (puluhan ribu baris saat ujian besar); cukup hitung agregatnya.
                $query = ExamAttempt::with([
                    'student.classroom',
                    'examRoom',
                    'examSession',
                    'examSchedule.questionBank.subject',
                ])->withCount([
                    'answers',
                    'answers as doubtful_answers_count' => fn ($q) => $q->where('is_doubtful', true),
                ]);

                $scope->constrainAttemptsAcrossSchedules($query, $scheduleIds);

                if ($request->filled('room_id')) {
                    $query->where('exam_room_id', $request->input('room_id'));
                }

                if ($request->filled('session_id')) {
                    $query->where('exam_session_id', $request->input('session_id'));
                }

                $attempts = $query->get();

                $attemptedBySchedule = ExamAttempt::whereIn('exam_schedule_id', $scheduleIds)
                    ->get(['exam_schedule_id', 'student_id'])
                    ->groupBy('exam_schedule_id')
                    ->map(fn ($rows) => $rows->pluck('student_id')->all());

                foreach ($schedules as $sch) {
                    $attemptedIds = $attemptedBySchedule->get($sch->id, []);
                    $notStarted = $notStarted->merge(
                        $this->notStartedRoster($sch, $request, $scope, $attemptedIds)
                    );
                }
            }

            $questionCounts = $this->questionCountsByBank($schedules->pluck('question_bank_id')->filter()->unique()->all());
            $participantsData = $attempts->map(function (ExamAttempt $attempt) use ($questionCounts) {
                $totalQuestions = $questionCounts[$attempt->examSchedule?->question_bank_id] ?? 0;

                return $this->formatParticipantRow($attempt, $attempt->examSchedule, $totalQuestions);
            })->values();

            return response()->json([
                'success' => true,
                'schedule_id' => 'all',
                'schedule_title' => 'Semua Jadwal Aktif (Gabungan)',
                'token' => null,
                'summary' => [
                    'total_registered' => $attempts->count() + $notStarted->count(),
                    'total_participants' => $attempts->count(),
                    'in_progress' => $attempts->where('status', 'in_progress')->whereNotNull('started_at')->count(),
                    'completed' => $attempts->where('status', 'completed')->count(),
                    'blocked' => $attempts->where('status', 'blocked')->count(),
                    'not_started' => $attempts->whereIn('status', ['not_started', 'reset'])->count()
                        + $attempts->where('status', 'in_progress')->whereNull('started_at')->count()
                        + $notStarted->count(),
                ],
                'participants' => $participantsData,
                'not_started' => $notStarted->values(),
            ]);
        }

        $schedule = ExamSchedule::with('questionBank.subject')->findOrFail((int) $scheduleId);

        $query = ExamAttempt::with(['student.classroom', 'examRoom', 'examSession', 'examSchedule.questionBank.subject'])
            ->withCount([
                'answers',
                'answers as doubtful_answers_count' => fn ($q) => $q->where('is_doubtful', true),
            ])
            ->where('exam_schedule_id', $schedule->id);

        $scope->constrainAttempts($query, $schedule->id);

        if ($request->filled('room_id')) {
            $query->where('exam_room_id', $request->input('room_id'));
        }

        if ($request->filled('session_id')) {
            $query->where('exam_session_id', $request->input('session_id'));
        }

        $attempts = $query->get();

        $attemptedIds = ExamAttempt::where('exam_schedule_id', $schedule->id)
            ->pluck('student_id')
            ->all();

        $notStarted = $this->notStartedRoster($schedule, $request, $scope, $attemptedIds);

        $totalQuestions = $schedule->questionBank?->questions()->ditampilkan()->count() ?? 0;

        $participantsData = $attempts->map(
            fn (ExamAttempt $attempt) => $this->formatParticipantRow($attempt, $schedule, $totalQuestions)
        )->values();

        return response()->json([
            'success' => true,
            'schedule_id' => $schedule->id,
            'schedule_title' => $schedule->title,
            'token' => $schedule->token,
            'summary' => [
                'total_registered' => $attempts->count() + $notStarted->count(),
                'total_participants' => $attempts->count(),
                'in_progress' => $attempts->where('status', 'in_progress')->whereNotNull('started_at')->count(),
                'completed' => $attempts->where('status', 'completed')->count(),
                'blocked' => $attempts->where('status', 'blocked')->count(),
                'not_started' => $attempts->whereIn('status', ['not_started', 'reset'])->count()
                    + $attempts->where('status', 'in_progress')->whereNull('started_at')->count()
                    + $notStarted->count(),
            ],
            'participants' => $participantsData,
            'not_started' => $notStarted,
        ]);
    }

    /**
     * Format satu baris data peserta untuk tabel monitoring.
     */
    private function formatParticipantRow(ExamAttempt $attempt, ?ExamSchedule $schedule, int $totalQuestions): array
    {
        $remainingSeconds = $attempt->getRemainingSeconds();
        $totalButir = $attempt->question_order_seed ? count($attempt->question_order_seed) : $totalQuestions;

        return [
            'attempt_id' => $attempt->id,
            'attempt_number' => (int) ($attempt->attempt_number ?? 1),
            'student_id' => $attempt->student_id,
            'schedule_id' => $attempt->exam_schedule_id,
            'schedule_title' => $schedule?->title,
            'schedule_status' => $schedule?->status,
            'schedule_token' => $schedule?->token,
            'mapel' => $schedule?->questionBank?->subject?->name
                ?? $schedule?->questionBank?->name
                ?? '—',
            'participant_number' => $attempt->student?->participant_number,
            'student_name' => $attempt->student?->name,
            'nis' => $attempt->student?->nis,
            'nisn' => $attempt->student?->nisn,
            'class_name' => $attempt->student?->classroom?->name,
            'status' => $attempt->status,
            'room_id' => $attempt->exam_room_id,
            'room_name' => $attempt->examRoom?->name,
            'room_code' => $attempt->examRoom?->code,
            'session_id' => $attempt->exam_session_id,
            'session_name' => $attempt->examSession?->name,
            'session_code' => $attempt->examSession?->code,
            'started_at' => $attempt->started_at?->toIso8601String(),
            'allocated_duration_minutes' => $attempt->allocated_duration_minutes,
            'remaining_seconds' => $remainingSeconds,
            'remaining_minutes' => $attempt->status === 'in_progress'
                ? (int) ceil($remainingSeconds / 60)
                : null,
            'answered_count' => (int) ($attempt->answers_count ?? $attempt->answers->count()),
            'doubtful_count' => (int) ($attempt->doubtful_answers_count ?? $attempt->answers->where('is_doubtful', true)->count()),
            'total_questions' => $totalButir,
            'violations_count' => $attempt->violations_count,
            'violations_ringan' => $attempt->violations_ringan,
            'violations_sedang' => $attempt->violations_sedang,
            'violations_berat' => $attempt->violations_berat,
            'extra_time_minutes' => $attempt->extra_time_minutes,
            'ip_address' => $attempt->ip_address,
            'user_agent' => $attempt->user_agent,
            'is_online' => $attempt->status === 'in_progress' && $attempt->started_at !== null && ! empty($attempt->session_token),
        ];
    }

    /**
     * Hitung jumlah soal aktif per bank dalam satu query.
     *
     * @param  array<int, int>  $bankIds
     * @return array<int, int>
     */
    private function questionCountsByBank(array $bankIds): array
    {
        if ($bankIds === []) {
            return [];
        }

        return \App\Models\Question::whereIn('question_bank_id', $bankIds)
            ->ditampilkan()
            ->selectRaw('question_bank_id, COUNT(*) as total')
            ->groupBy('question_bank_id')
            ->pluck('total', 'question_bank_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /**
     * Roster siswa yang seharusnya ikut jadwal ini tetapi belum memulai ujian (port CI4 getSiswaBelumUjian).
     *
     * Sumber daftar kelas diambil dari scope bank soal; untuk pengguna tanpa cakupan
     * penuh (pengawas/guru), penugasan ruang+sesi yang menjadi pembatas. Tanpa keduanya,
     * daftar dikosongkan supaya halaman tidak mengubah monitor menjadi seluruh isi buku siswa.
     */
    private function notStartedRoster(ExamSchedule $schedule, Request $request, ProctorScope $scope, array $attemptedStudentIds): Collection
    {
        $classroomIds = array_values(array_filter((array) ($schedule->questionBank?->classrooms_scope ?? [])));

        if ($scope->unrestricted && $classroomIds === [] && ! $request->filled('room_id') && ! $request->filled('session_id')) {
            return collect();
        }

        return Student::query()
            ->with(['classroom', 'examAllocation.examRoom', 'examAllocation.examSession'])
            ->when($classroomIds !== [], fn ($q) => $q->whereIn('classroom_id', $classroomIds))
            ->when($request->filled('room_id') || $request->filled('session_id'), function ($q) use ($request) {
                $q->whereHas('studentExamAllocations', function ($a) use ($request) {
                    if ($request->filled('room_id')) {
                        $a->where('exam_room_id', $request->input('room_id'));
                    }
                    if ($request->filled('session_id')) {
                        $a->where('exam_session_id', $request->input('session_id'));
                    }
                });
            })
            ->tap(fn ($q) => $scope->constrainStudents($q, $schedule->id))
            ->when($attemptedStudentIds !== [], fn ($q) => $q->whereNotIn('id', $attemptedStudentIds))
            ->orderBy('name')
            ->get()
            ->map(fn (Student $student) => [
                'student_id' => $student->id,
                'schedule_id' => $schedule->id,
                'schedule_title' => $schedule->title,
                'schedule_token' => $schedule->token,
                'mapel' => $schedule->questionBank?->subject?->name
                    ?? $schedule->questionBank?->name
                    ?? '—',
                'participant_number' => $student->participant_number,
                'student_name' => $student->name,
                'nis' => $student->nis,
                'class_name' => $student->classroom?->name,
                'room_name' => $student->examAllocation?->examRoom?->name,
                'session_name' => $student->examAllocation?->examSession?->name,
            ])
            ->values();
    }

    /**
     * Action: Reset Login (FR-OP-02).
     */
    public function resetLogin(Request $request, int $attemptId, ResetLoginPesertaAction $action): JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $attempt = $this->findScopedAttempt($request, $attemptId);

        try {
            $updated = $action->execute(
                $attempt,
                $request->input('reason'),
                $request->user()?->id,
                $request->ip()
            );

            return response()->json([
                'success' => true,
                'message' => 'Login peserta berhasil direset.',
                'data' => [
                    'attempt_id' => $updated->id,
                    'status' => $updated->status,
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
     * Action: Add extra time (FR-OP-02).
     */
    public function tambahWaktu(Request $request, int $attemptId, TambahWaktuPesertaAction $action): JsonResponse
    {
        $request->validate([
            'minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $attempt = $this->findScopedAttempt($request, $attemptId);

        try {
            $updated = $action->execute(
                $attempt,
                (int) $request->input('minutes'),
                $request->input('reason'),
                $request->user()?->id,
                $request->ip()
            );

            return response()->json([
                'success' => true,
                'message' => "Waktu pengerjaan berhasil ditambah {$request->input('minutes')} menit.",
                'data' => [
                    'attempt_id' => $updated->id,
                    'extra_time_minutes' => $updated->extra_time_minutes,
                    'remaining_seconds' => $updated->getRemainingSeconds(),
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
     * Action: Unblock student (FR-OP-02).
     */
    public function bukaKunci(Request $request, int $attemptId, BukaKunciPesertaAction $action): JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'reset_violations' => ['nullable', 'boolean'],
        ]);

        $attempt = $this->findScopedAttempt($request, $attemptId);

        try {
            $updated = $action->execute(
                $attempt,
                $request->input('reason'),
                $request->boolean('reset_violations', false),
                $request->user()?->id,
                $request->ip()
            );

            return response()->json([
                'success' => true,
                'message' => 'Sesi ujian peserta berhasil dibuka kunci.',
                'data' => [
                    'attempt_id' => $updated->id,
                    'status' => $updated->status,
                    'violations_count' => $updated->violations_count,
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
     * Action: Force finish (FR-OP-02).
     */
    public function paksaSelesai(Request $request, int $attemptId, PaksaSelesaiPesertaAction $action): JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $attempt = $this->findScopedAttempt($request, $attemptId);

        $result = $action->execute(
            $attempt,
            $request->input('reason'),
            $request->user()?->id,
            $request->ip()
        );

        return response()->json([
            'success' => true,
            'message' => 'Ujian berhasil diselesaikan secara paksa oleh pengawas.',
            'data' => [
                'attempt_id' => $attempt->id,
                'status' => 'completed',
                'final_score' => $result->final_score,
            ],
        ]);
    }

    /**
     * Action: Reset timer peserta (port Cbtstatus::resetTimer, FR-OP-02).
     *
     * CI4 tidak memeriksa peran pada endpoint ini — siapa pun yang login bisa memutar
     * ulang jam pengerjaan. Di sini dibatasi admin/panitia; pengawas tetap memakai
     * tambah-waktu yang tercatat sama.
     */
    public function resetTimer(Request $request, int $attemptId, ResetTimerPesertaAction $action): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user && $user->hasRole(['admin', 'panitia']),
            403,
            'Hanya admin atau panitia yang dapat mereset waktu pengerjaan.'
        );

        $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'reset_violations' => ['nullable', 'boolean'],
        ]);

        $attempt = $this->findScopedAttempt($request, $attemptId);

        try {
            $updated = $action->execute(
                $attempt,
                $request->input('reason'),
                $request->boolean('reset_violations', false),
                $user->id,
                $request->ip()
            );

            return response()->json([
                'success' => true,
                'message' => 'Waktu pengerjaan peserta dimulai ulang.',
                'data' => [
                    'attempt_id' => $updated->id,
                    'started_at' => $updated->started_at?->toIso8601String(),
                    'remaining_seconds' => $updated->getRemainingSeconds(),
                    'violations' => $updated->violationsSummary(),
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
     * Agregat ringan per jadwal untuk polling halaman pemantau (port getLiveStats, FR-OP-01).
     *
     * ETag dipakai agar polling 10 detik tidak mengirim ulang payload yang sama —
     * sama seperti CI4, klien menerima 304 kosong bila angka tidak berubah.
     */
    public function liveStats(Request $request, LiveExamStatsService $stats): JsonResponse
    {
        $validated = $request->validate(
            ['tanggal' => ['nullable', 'date_format:Y-m-d']],
            ['tanggal.date_format' => 'Tanggal wajib berpola yyyy-mm-dd.']
        );

        $payload = $stats->build(
            $validated['tanggal'] ?? now()->toDateString(),
            ProctorScope::resolve($request->user())
        );

        // Field volatil per-detik (disusun_pada, sisa_waktu_terlama_detik)
        // dikeluarkan dari hitungan: bila ikut, ETag berubah di setiap
        // polling 10 detik dan 304 tidak pernah terjadi.
        $etagPayload = $payload;
        unset($etagPayload['disusun_pada']);
        foreach ($etagPayload['jadwal'] as &$baris) {
            unset($baris['sisa_waktu_terlama_detik']);
        }
        unset($baris);

        $etag = '"'.md5(json_encode($etagPayload)).'"';
        $headers = ['ETag' => $etag, 'Cache-Control' => 'no-cache'];

        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->withHeaders($headers);
        }

        return response()->json($payload)->withHeaders($headers);
    }

    /**
     * Action: Ulang Ujian — reset jawaban & timer peserta ke nol (FR-OP-02).
     *
     * Hanya admin/panitia yang diizinkan; pengawas biasa tidak memiliki kuasa
     * untuk menghapus jawaban yang sudah tersimpan.
     */
    public function ulangUjian(Request $request, int $attemptId, UlangUjianPesertaAction $action): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user && $user->hasRole(['admin', 'panitia']),
            403,
            'Hanya admin atau panitia yang dapat mengulang ujian peserta.'
        );

        $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $attempt = $this->findScopedAttempt($request, $attemptId);

        try {
            $updated = $action->execute(
                $attempt,
                $request->input('reason'),
                $user->id,
                $request->ip()
            );

            return response()->json([
                'success' => true,
                'message' => "Ujian peserta berhasil diulang (Ujian ke-{$updated->attempt_number}). Semua jawaban dihapus, status dan waktu ujian direset.",
                'data' => [
                    'attempt_id' => $updated->id,
                    'status' => $updated->status,
                    'attempt_number' => (int) ($updated->attempt_number ?? 1),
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
     * Attempt hanya dapat diubah oleh pengawas yang ditugaskan pada ruang+sesinya (FR-OP-02).
     */
    private function findScopedAttempt(Request $request, int $attemptId): ExamAttempt
    {
        $attempt = ExamAttempt::findOrFail($attemptId);

        $allowed = ProctorScope::resolve($request->user())->allowsAttempt(
            (int) $attempt->exam_schedule_id,
            $attempt->exam_room_id === null ? null : (int) $attempt->exam_room_id,
            $attempt->exam_session_id === null ? null : (int) $attempt->exam_session_id,
        );

        abort_unless($allowed, 403, 'Peserta berada di luar ruang dan sesi yang ditugaskan kepada Anda.');

        return $attempt;
    }
}
