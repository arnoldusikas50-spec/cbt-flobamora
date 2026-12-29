<?php

namespace App\Actions\Proctor;

use App\Events\ProctorActionApplied;
use App\Models\ExamAttempt;
use App\Models\ExamProctorAction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TambahWaktuPesertaAction
{
    /**
     * Add extra minutes to a student's attempt with audit trail (FR-OP-02).
     */
    public function execute(
        ExamAttempt $attempt,
        int $minutesToAdd,
        string $reason,
        ?int $proctorUserId = null,
        ?string $ipAddress = null
    ): ExamAttempt {
        if ($minutesToAdd <= 0) {
            throw new InvalidArgumentException('Penambahan waktu harus lebih dari 0 menit.');
        }

        if ($attempt->status === 'completed') {
            throw new InvalidArgumentException('Tidak dapat menambah waktu untuk ujian yang sudah selesai.');
        }

        $updated = DB::transaction(function () use ($attempt, $minutesToAdd, $reason, $proctorUserId, $ipAddress) {
            $attempt->increment('extra_time_minutes', $minutesToAdd);

            // Pada jadwal multi-bagian (Survei + Ujian Utama), timer membaca bagian aktif.
            $activeSection = $attempt->isMultiSection() ? $attempt->activeSection() : null;
            if ($activeSection) {
                $activeSection->increment('extra_time_minutes', $minutesToAdd);
            }

            ExamProctorAction::create([
                'exam_attempt_id' => $attempt->id,
                'proctor_user_id' => $proctorUserId,
                'action_type' => 'add_time',
                'reason' => $reason,
                'parameters' => [
                    'minutes_added' => $minutesToAdd,
                    'total_extra_minutes' => $attempt->extra_time_minutes,
                    'active_section_id' => $activeSection?->id,
                ],
                'ip_address' => $ipAddress,
                'created_at' => Carbon::now(),
            ]);

            return $attempt;
        });

        ProctorActionApplied::notify((int) $updated->id, 'add_time');

        return $updated;
    }
}
