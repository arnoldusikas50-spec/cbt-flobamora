<?php

namespace App\Actions\Proctor;

use App\Events\ProctorActionApplied;
use App\Models\ExamAttempt;
use App\Models\ExamProctorAction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

        $updated = DB::transaction(function () use ($attempt, $reason, $proctorUserId, $ipAddress) {
            $oldFingerprint = $attempt->device_fingerprint;

            // Rotasi token sesi (bukan null): authorizeAttemptToken meloloskan
            // attempt tanpa token, jadi men-null-kan tidak mengeluarkan perangkat
            // lama. Token baru yang tidak diketahui klien membuat semua request
            // sesi berjalan ditolak 403 sampai halaman ujian dimuat ulang.
            // Status sengaja tidak disentuh — reset login bukan unblock dan
            // bukan resume; memaksa 'in_progress' pada attempt blocked/not_started
            // menciptakan state zombie.
            $attempt->session_token = (string) Str::uuid();
            $attempt->device_fingerprint = null;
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

        ProctorActionApplied::notify((int) $updated->id, 'reset_login');

        return $updated;
    }
}
