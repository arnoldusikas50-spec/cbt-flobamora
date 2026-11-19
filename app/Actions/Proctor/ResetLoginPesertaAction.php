<?php

namespace App\Actions\Proctor;

use App\Models\ExamAttempt;
use App\Models\ExamProctorAction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ResetLoginPesertaAction
{
    /**
     * Reset student active device and session with audit log (FR-OP-02).
     */
    public function execute(
        ExamAttempt $attempt,
        string $reason,
        ?int $proctorUserId = null,
        ?string $ipAddress = null
    ): ExamAttempt {
        if ($attempt->status === 'completed') {
            throw new InvalidArgumentException('Tidak dapat mereset ujian yang sudah selesai.');
        }

        return DB::transaction(function () use ($attempt, $reason, $proctorUserId, $ipAddress) {
            $oldFingerprint = $attempt->device_fingerprint;

            // Reset session credentials
            $attempt->session_token = null;
            $attempt->device_fingerprint = null;
            $attempt->status = 'in_progress';
            $attempt->save();

            // Record append-only proctor audit
            ExamProctorAction::create([
                'exam_attempt_id' => $attempt->id,
                'proctor_user_id' => $proctorUserId,
                'action_type' => 'reset_login',
                'reason' => $reason,
                'parameters' => [
                    'previous_fingerprint' => $oldFingerprint,
                ],
                'ip_address' => $ipAddress,
                'created_at' => Carbon::now(),
            ]);

            return $attempt;
        });
    }
}
