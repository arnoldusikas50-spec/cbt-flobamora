<?php

namespace App\Actions\Proctor;

use App\Actions\Exam\SelesaiUjianAction;
use App\Events\ProctorActionApplied;
use App\Models\ExamAttempt;
use App\Models\ExamProctorAction;
use App\Models\ExamResult;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PaksaSelesaiPesertaAction
{
    protected SelesaiUjianAction $selesaiAction;

    public function __construct(SelesaiUjianAction $selesaiAction)
    {
        $this->selesaiAction = $selesaiAction;
    }

    /**
     * Proctor forces completion of student exam with audit log (FR-OP-02).
     */
    public function execute(
        ExamAttempt $attempt,
        string $reason,
        ?int $proctorUserId = null,
        ?string $ipAddress = null
    ): ExamResult {
        $result = DB::transaction(function () use ($attempt, $reason, $proctorUserId, $ipAddress) {
            $result = $this->selesaiAction->execute($attempt);

            $attempt->update([
                'proctor_note' => "Diselesaikan paksa oleh pengawas: {$reason}",
            ]);

            ExamProctorAction::create([
                'exam_attempt_id' => $attempt->id,
                'proctor_user_id' => $proctorUserId,
                'action_type' => 'force_finish',
                'reason' => $reason,
                'parameters' => [
                    'final_score' => $result->final_score,
                    'total_answered' => $result->total_answered,
                ],
                'ip_address' => $ipAddress,
                'created_at' => Carbon::now(),
            ]);

            return $result;
        });

        ProctorActionApplied::notify((int) $attempt->id, 'force_finish');

        return $result;
    }
}
