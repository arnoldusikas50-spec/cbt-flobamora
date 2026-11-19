<?php

namespace App\Http\Controllers;

use App\Actions\Proctor\BukaKunciPesertaAction;
use App\Actions\Proctor\PaksaSelesaiPesertaAction;
use App\Actions\Proctor\ResetLoginPesertaAction;
use App\Actions\Proctor\ResetTimerPesertaAction;
use App\Actions\Proctor\TambahWaktuPesertaAction;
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
     * Get real-time status of all participants for a schedule (FR-OP-01).
     */
    public function getMonitorStatus(Request $request, int $scheduleId): JsonResponse
    {
        $schedule = ExamSchedule::findOrFail($scheduleId);
        $scope = ProctorScope::resolve($request->user());

        $query = ExamAttempt::with(['student.classroom', 'answers', 'examRoom', 'examSession'])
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

        $participantsData = $attempts->map(function (ExamAttempt $attempt) use ($totalQuestions) {
            $remainingSeconds = $attempt->getRemainingSeconds();
            // Attempt yang sudah mulai membawa seed butirnya sendiri; yang belum
            // (baru dialokasikan) memakai jumlah butir bank yang dikirim ke ujian.
            $totalButir = $attempt->question_order_seed ? count($attempt->question_order_seed) : $totalQuestions;

            return [
                'attempt_id' => $attempt->id,
                'student_id' => $attempt->student_id,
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
                'remaining_seconds' => $remainingSeconds,
                'remaining_minutes' => $attempt->status === 'in_progress'
                    ? (int) ceil($remainingSeconds / 60)
                    : null,
                'answered_count' => $attempt->answers->count(),
                'doubtful_count' => $attempt->answers->where('is_doubtful', true)->count(),
                'total_questions' => $totalButir,
                'violations_count' => $attempt->violations_count,
                'violations_ringan' => $attempt->violations_ringan,
                'violations_sedang' => $attempt->violations_sedang,
                'violations_berat' => $attempt->violations_berat,
                'extra_time_minutes' => $attempt->extra_time_minutes,
                'ip_address' => $attempt->ip_address,
                'user_agent' => $attempt->user_agent,
                'is_online' => ! empty($attempt->session_token),
            ];
        });

        return response()->json([
            'success' => true,
            'schedule_id' => $schedule->id,
            'schedule_title' => $schedule->title,
            'token' => $schedule->token,
            'summary' => [
                'total_registered' => $attempts->count() + $notStarted->count(),
                'total_participants' => $attempts->count(),
                'in_progress' => $attempts->where('status', 'in_progress')->count(),
                'completed' => $attempts->where('status', 'completed')->count(),
                'blocked' => $attempts->where('status', 'blocked')->count(),
                'not_started' => $notStarted->count(),
            ],
            'participants' => $participantsData,
            'not_started' => $notStarted,
        ]);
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

        $etag = '"'.md5(json_encode($payload)).'"';
        $headers = ['ETag' => $etag, 'Cache-Control' => 'no-cache'];

        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->withHeaders($headers);
        }

        return response()->json($payload)->withHeaders($headers);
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
