<?php

namespace App\Policies;

use App\Models\ExamResult;
use App\Models\User;

/**
 * Otorisasi hasil ujian: siapa yang boleh melihat dan mengubah nilai.
 *
 * Aturan pemiliknya adalah pemilik bank soal pada jadwal hasil ini — persis
 * pemeriksaan ExamGradeController::pastikanBolehMenilai() dan batchScore()
 * yang lama, kini satu rumah. Siswa hanya boleh melihat hasil miliknya
 * sendiri (exam_attempts.student_id), tidak pernah mengubah nilai.
 */
class ExamResultPolicy
{
    public function bebas(?User $user): bool
    {
        return $user?->hasRole(['admin', 'panitia']) ?? false;
    }

    /** Melihat hasil: staf pemilik jadwal, atau siswa pemilik attempt. */
    public function view(?User $user, ExamResult $result): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->bebas($user) || $this->milikGuru($user, $result)) {
            return true;
        }

        if ($user->hasRole('siswa')) {
            $studentId = (int) ($user->student?->id ?? 0);

            return $studentId > 0
                && (int) $result->examAttempt?->student_id === $studentId;
        }

        return false;
    }

    /** Mengubah nilai: hanya admin/panitia atau guru pemilik bank soal jadwal. */
    public function update(?User $user, ExamResult $result): bool
    {
        if (! $user) {
            return false;
        }

        return $this->bebas($user) || $this->milikGuru($user, $result);
    }

    public function milikGuru(?User $user, ExamResult $result): bool
    {
        if (! $user || ! $user->hasRole('guru')) {
            return false;
        }

        $teacherId = (int) ($user->teacher?->id ?? 0);
        $schedule = $result->examSchedule;

        return $teacherId > 0
            && $schedule !== null
            && (int) $schedule->questionBank?->teacher_id === $teacherId;
    }
}
