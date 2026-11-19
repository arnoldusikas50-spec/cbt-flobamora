<?php

namespace App\Actions\Proctor;

use App\Models\ExamAttempt;
use App\Models\ExamProctorAction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BukaKunciPesertaAction
{
    /**
     * Unblock a locked/blocked student session with audit (FR-OP-02).
     */
    public function execute(
        ExamAttempt $attempt,
        string $reason,
        bool $resetViolations = false,
        ?int $proctorUserId = null,
        ?string $ipAddress = null
    ): ExamAttempt {
        if ($attempt->status === 'completed') {
            throw new InvalidArgumentException('Ujian sudah selesai.');
        }

        return DB::transaction(function () use ($attempt, $reason, $resetViolations, $proctorUserId, $ipAddress) {
            $previousViolations = $attempt->violations_count;

            $attempt->status = 'in_progress';
            if ($resetViolations) {
                $attempt->violations_count = 0;
                $attempt->violations_ringan = 0;
                $attempt->violations_sedang = 0;
                $attempt->violations_berat = 0;
            }
            $attempt->proctor_note = "Dibuka oleh pengawas: {$reason}";
            $attempt->save();

            ExamProctorAction::create([
                'exam_attempt_id' => $attempt->id,
                'proctor_user_id' => $proctorUserId,
                'action_type' => 'unblock',
                'reason' => $reason,
                'parameters' => [
                    'violations_reset' => $resetViolations,
                    'previous_violations' => $previousViolations,
                ],
                'ip_address' => $ipAddress,
                'created_at' => Carbon::now(),
            ]);

            return $attempt;
        });
    }
}
