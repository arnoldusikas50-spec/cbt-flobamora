<?php

namespace App\Actions\Exam;

use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Student;
use App\Support\Agama;
use Carbon\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MulaiUjianAction
{
    /**
     * Start or resume an exam attempt for a student.
     */
    public function execute(
        ExamSchedule $schedule,
        Student $student,
        ?string $token = null,
        ?string $deviceFingerprint = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): ExamAttempt {
        // 1. Validate schedule availability
        if (! $schedule->isCurrentlyOpen()) {
            throw new InvalidArgumentException('Ujian tidak sedang aktif atau berada di luar jendela waktu.');
        }

        // 2. Validate token
        if (! $schedule->validateToken($token)) {
            throw new InvalidArgumentException('Token ujian tidak valid atau sudah kedaluwarsa.');
        }

        // 3. Resolve student allocation & validate session window (FR-EX)
        $allocation = $student->studentExamAllocations()
            ->with(['examRoom', 'examSession'])
            ->latest('id')
            ->first();

        $this->validateStudentSession($allocation?->examSession);

        // 4. Find existing attempt or create new one
        $attempt = ExamAttempt::firstOrNew([
            'exam_schedule_id' => $schedule->id,
            'student_id' => $student->id,
        ]);

        if ($attempt->exists) {
            // Already completed or blocked?
            if ($attempt->status === 'completed') {
                throw new InvalidArgumentException('Ujian ini sudah diselesaikan.');
            }
            if ($attempt->status === 'blocked') {
                throw new InvalidArgumentException('Sesi ujian terkunci. Hubungi pengawas ruang.');
            }

            // Peserta baru mulai atau baru saja direset lewat aksi "Ulang Ujian".
            // Diperlakukan seperti attempt baru: seed soal dibangun ulang dari bank
            // saat ini (butir tampil bisa berubah sejak attempt dibuat), counter
            // pelanggaran/remedial dinolkan, dan validasi agama dijalankan ulang.
            if (in_array($attempt->status, ['not_started', 'reset'], true) || ! $attempt->started_at) {
                $questionIds = $this->idButirTugas($schedule, $student);

                $attempt->exam_room_id = $attempt->exam_room_id ?? $allocation?->exam_room_id;
                $attempt->exam_session_id = $attempt->exam_session_id ?? $allocation?->exam_session_id;
                $attempt->session_token = (string) Str::uuid();
                $attempt->device_fingerprint = $deviceFingerprint;
                $attempt->ip_address = $ipAddress;
                $attempt->user_agent = $userAgent;
                $attempt->started_at = Carbon::now();
                $attempt->completed_at = null;
                $attempt->allocated_duration_minutes = $schedule->duration_minutes;
                $attempt->extra_time_minutes = 0;
                $attempt->question_order_seed = $questionIds;
                $attempt->violations_count = 0;
                $attempt->violations_ringan = 0;
                $attempt->violations_sedang = 0;
                $attempt->violations_berat = 0;
                $attempt->remedial_attempts = 0;
                $attempt->remedial_started_at = null;
                $attempt->remedial_ended_at = null;
                $attempt->has_signature = false;
                $attempt->status = 'in_progress';
                $attempt->save();

                $this->syncAttemptSections($attempt, $schedule, $student);

                return $attempt;
            }

            if ($attempt->isExpired()) {
                // Jika multi-bagian dan masih ada bagian berikutnya, jangan langsung tutup seluruh ujian.
                $activeSec = $attempt->activeSection();
                if ($activeSec && $activeSec->isExpired()) {
                    $transition = (new SelesaiBagianAction)->execute($attempt, $activeSec);
                    if ($transition['finished_exam']) {
                        throw new InvalidArgumentException('Waktu pengerjaan ujian telah habis.');
                    }

                    return $attempt->fresh();
                }

                if (! $attempt->isMultiSection()) {
                    // Finalisasi idempoten (paritas AutoCloseExpiredExams): selain menutup
                    // sesi, nilai langsung dihitung — attempt 'completed' tanpa ExamResult
                    // tidak akan pernah disentuh scheduler lagi.
                    (new SelesaiUjianAction)->execute($attempt);
                    throw new InvalidArgumentException('Waktu pengerjaan ujian telah habis.');
                }
            }

            // Resume session & ensure room/session backfilled if missing
            $attempt->exam_room_id = $attempt->exam_room_id ?? $allocation?->exam_room_id;
            $attempt->exam_session_id = $attempt->exam_session_id ?? $allocation?->exam_session_id;
            $attempt->session_token = (string) Str::uuid();
            $attempt->device_fingerprint = $deviceFingerprint ?? $attempt->device_fingerprint;
            $attempt->ip_address = $ipAddress ?? $attempt->ip_address;
            $attempt->user_agent = $userAgent ?? $attempt->user_agent;
            $attempt->save();

            return $attempt;
        }

        // 5–6. Snapshot butir tugas & initialize attempt baru
        $questionIds = $this->idButirTugas($schedule, $student);

        // 6. Initialize new attempt with room & session allocation
        $attempt->fill([
            'exam_room_id' => $allocation?->exam_room_id,
            'exam_session_id' => $allocation?->exam_session_id,
            'session_token' => (string) Str::uuid(),
            'device_fingerprint' => $deviceFingerprint,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'started_at' => Carbon::now(),
            'allocated_duration_minutes' => $schedule->duration_minutes,
            'extra_time_minutes' => 0,
            'question_order_seed' => $questionIds,
            'violations_count' => 0,
            'status' => 'in_progress',
        ]);
        $attempt->save();

        $this->syncAttemptSections($attempt, $schedule, $student);

        return $attempt;
    }

    /**
     * Inisialisasi baris `exam_attempt_sections` bila jadwal memiliki bagian survei terintegrasi.
     * Hanya bagian pertama yang langsung diberi `started_at` sehingga timer bagian berikutnya
     * (mis. Ekonomi 60 menit) baru berjalan setelah bagian sebelumnya (mis. Sulingjar 20 menit) selesai.
     */
    protected function syncAttemptSections(ExamAttempt $attempt, ExamSchedule $schedule, Student $student): void
    {
        $plan = $schedule->orderedSectionsPlan();
        if (count($plan) <= 1) {
            return;
        }

        // Reset bagian lama saat attempt dimulai ulang (status reset / not_started).
        $attempt->sections()->delete();

        $allQuestionIds = [];
        $totalAllocated = 0;

        foreach ($plan as $index => $item) {
            $qIds = $this->idButirBank(
                (int) $item['question_bank_id'],
                $student,
                (int) $schedule->id + ($index * 17),
                (bool) $item['randomize_questions']
            );

            $isFirst = $index === 0;
            $attempt->sections()->create([
                'exam_schedule_section_id' => $item['schedule_section_id'],
                'question_bank_id' => $item['question_bank_id'],
                'urutan' => $index,
                'allocated_duration_minutes' => (int) $item['duration_minutes'],
                'extra_time_minutes' => 0,
                'question_order_seed' => $qIds,
                'started_at' => $isFirst ? Carbon::now() : null,
                'status' => $isFirst ? 'in_progress' : 'not_started',
            ]);

            $allQuestionIds = array_merge($allQuestionIds, $qIds);
            $totalAllocated += (int) $item['duration_minutes'];
        }

        // Simpan gabungan seed agar penjaga adakahButir() dan penyimpanan jawaban tetap valid,
        // sementara agregasi nilai menyaring hanya butir kognitif lewat idButirKognitif().
        $attempt->question_order_seed = array_values(array_unique($allQuestionIds));
        $attempt->allocated_duration_minutes = $totalAllocated;
        $attempt->save();
    }

    /**
     * Ambil & acak deterministik ID butir aktif dari satu bank soal tertentu.
     *
     * @return list<int>
     */
    protected function idButirBank(int $bankId, Student $student, int $seedSalt, bool $randomize): array
    {
        $questions = \App\Models\Question::query()
            ->where('question_bank_id', $bankId)
            ->ditampilkan()
            ->orderBy('display_order')
            ->orderBy('number')
            ->get(['id', 'parent_id', 'number', 'display_order']);

        if ($questions->isEmpty()) {
            return [];
        }

        $groups = [];
        foreach ($questions as $q) {
            $groupKey = $q->parent_id ? (int) $q->parent_id : (int) $q->id;
            $groups[$groupKey][] = (int) $q->id;
        }
        $blocks = array_values($groups);

        if ($randomize) {
            mt_srand($student->id * 1000 + $seedSalt);
            shuffle($blocks);
            mt_srand();
        }

        $ids = [];
        foreach ($blocks as $block) {
            foreach ($block as $id) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Daftar ID butir tugas attempt: hanya butir bertanda `tampilkan`, di-snapshot
     * saat mulai dan di-shuffle deterministik (seed = siswa × jadwal) bila
     * randomize_questions aktif (FR-DL-05).
     *
     * Bank yang ditandai untuk satu agama hanya boleh diberikan kepada siswa
     * beragama sama; bank umum (kosong/'0') tetap berlaku untuk semua.
     *
     * @return list<int>
     */
    protected function idButirTugas(ExamSchedule $schedule, Student $student): array
    {
        if (! Agama::cocok($schedule->questionBank?->soal_agama, $student->religion)) {
            throw new InvalidArgumentException('Ujian ini ditujukan untuk agama lain. Hubungi panitia bila data agama Anda tidak sesuai.');
        }

        // Hanya butir bertanda `tampilkan` yang dikirim (port cbt_soal.tampilkan):
        // butir yang masih dikerjakan di bank tapi tidak dipilih tidak boleh muncul
        // di ujian.
        $questions = $schedule->questionBank
            ? $schedule->questionBank->questions()
                ->ditampilkan()
                ->orderBy('display_order')
                ->orderBy('number')
                ->get(['id', 'parent_id', 'number', 'display_order'])
            : collect();

        if ($questions->isEmpty()) {
            return [];
        }

        // Kelompokkan butir dalam satu Stimulus Group (parent_id) agar tetap berurutan
        // meski mode pengacakan soal diaktifkan (standar item set AKM).
        $groups = [];
        foreach ($questions as $q) {
            $groupKey = $q->parent_id ? (int) $q->parent_id : (int) $q->id;
            $groups[$groupKey][] = (int) $q->id;
        }
        $blocks = array_values($groups);

        if ($schedule->randomize_questions) {
            // Seed deterministically with student ID and schedule ID
            mt_srand($student->id * 1000 + $schedule->id);
            shuffle($blocks);
            mt_srand(); // reset seed
        }

        $questionIds = [];
        foreach ($blocks as $block) {
            foreach ($block as $id) {
                $questionIds[] = $id;
            }
        }

        return $questionIds;
    }

    /**
     * Validate student allocation and session time window (FR-EX).
     */
    protected function validateStudentSession(?ExamSession $session): void
    {
        if (! $session) {
            if (config('cbt.allocation.require_allocation', false)) {
                throw new InvalidArgumentException('Anda belum terdaftar dalam alokasi ruang dan sesi ujian. Silakan hubungi proktor/pengawas.');
            }

            return;
        }

        if (! config('cbt.allocation.enforce_session_window', false)) {
            return;
        }

        $now = Carbon::now();
        $todayDate = $now->toDateString();

        $toleranceBefore = (int) config('cbt.allocation.tolerance_minutes_before', 15);
        $toleranceAfter = (int) config('cbt.allocation.tolerance_minutes_after', 15);

        // Normalize time strings (e.g. "07:30", "07:30:00")
        $startStr = strlen($session->start_time) === 5 ? $session->start_time.':00' : $session->start_time;
        $endStr = strlen($session->end_time) === 5 ? $session->end_time.':00' : $session->end_time;

        $sessionStart = Carbon::parse("{$todayDate} {$startStr}")->subMinutes($toleranceBefore);
        $sessionEnd = Carbon::parse("{$todayDate} {$endStr}")->addMinutes($toleranceAfter);

        if ($now->lt($sessionStart)) {
            throw new InvalidArgumentException(sprintf(
                'Sesi ujian Anda (%s: %s - %s) belum dimulai. Akses dibuka mulai pukul %s.',
                $session->name,
                substr($startStr, 0, 5),
                substr($endStr, 0, 5),
                $sessionStart->format('H:i')
            ));
        }

        if ($now->gt($sessionEnd)) {
            throw new InvalidArgumentException(sprintf(
                'Sesi ujian Anda (%s: %s - %s) telah berakhir pada pukul %s.',
                $session->name,
                substr($startStr, 0, 5),
                substr($endStr, 0, 5),
                substr($endStr, 0, 5)
            ));
        }
    }
}
