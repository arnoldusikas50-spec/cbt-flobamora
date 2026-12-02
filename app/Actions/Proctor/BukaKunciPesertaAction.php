<?php

namespace App\Actions\Proctor;

use App\Events\ProctorActionApplied;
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
        // Attempt yang belum pernah berjalan (not_started/reset) tidak boleh
        // dipaksa jadi in_progress tanpa started_at — state zombie. in_progress
        // tetap boleh: pengawas dapat memakainya untuk mereset counter pelanggaran.
        if (in_array($attempt->status, ['completed', 'not_started', 'reset'], true)) {
            throw new InvalidArgumentException('Hanya sesi yang terkunci yang dapat dibuka kembali.');
        }

        $updated = DB::transaction(function () use ($attempt, $reason, $resetViolations, $proctorUserId, $ipAddress) {
            $previousViolations = $attempt->violations_count;

            // Pulihkan ke status semula: attempt yang diblokir sebelum sempat
            // mulai (started_at kosong) kembali ke not_started — memaksanya
            // in_progress menciptakan zombie tanpa jam mulai.
            $attempt->status = $attempt->started_at ? 'in_progress' : 'not_started';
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

        ProctorActionApplied::notify((int) $updated->id, 'unblock');

        return $updated;
    }
}
