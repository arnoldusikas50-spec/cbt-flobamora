<?php

namespace App\Policies;

use App\Models\ExamSchedule;
use App\Models\User;

/**
 * Otorisasi jadwal ujian: admin/panitia bebas; guru hanya jadwal yang bank
 * soalnya miliknya sendiri. Aturan ini sebelumnya hanya hidup implisit di
 * ExamGradeController::pastikanBolehMenilai(), kini satu rumah yang dapat
 * dipakai ExamScheduleController dan controller nilai mana pun lewat Gate.
 *
 * Identik dengan pemeriksaan lama: guru tanpa baris master_guru tidak punya
 * jadwal sama sekali (teacher_id 0 tidak pernah cocok).
 */
class ExamSchedulePolicy
{
    public function bebas(?User $user): bool
    {
        return $user?->hasRole(['admin', 'panitia']) ?? false;
    }

    public function view(?User $user, ExamSchedule $schedule): bool
    {
        return $this->milik($user, $schedule);
    }

    public function update(?User $user, ExamSchedule $schedule): bool
    {
        return $this->milik($user, $schedule);
    }

    public function delete(?User $user, ExamSchedule $schedule): bool
    {
        return $this->milik($user, $schedule);
    }

    public function milik(?User $user, ExamSchedule $schedule): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->bebas($user)) {
            return true;
        }

        $teacherId = (int) ($user->teacher?->id ?? 0);

        return $teacherId > 0
            && (int) $schedule->questionBank?->teacher_id === $teacherId;
    }
}
