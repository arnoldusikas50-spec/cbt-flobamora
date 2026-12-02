<?php

namespace App\Actions\Proctor;

use App\Events\ProctorActionApplied;
use App\Models\ExamAttempt;
use App\Models\ExamProctorAction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Port Cbtstatus::resetTimer CI4.
 *
 * CI4 menulis kolom reset_waktu 1/2/3 lalu mengosongkan mulai/lama_ujian; model Laravel
 * tidak menyimpan kolom itu dan hitungan sisanya selalu diturunkan dari started_at, jadi
 * reset dilakukan dengan memutar jam mulai ke sekarang. Jawaban peserta sengaja tidak
 * disentuh — menghapus jawaban adalah aksi berbeda (dan destruktif) dari memperbaiki timer.
 */
class ResetTimerPesertaAction
{
    public function execute(
        ExamAttempt $attempt,
        string $reason,
        bool $resetViolations = false,
        ?int $proctorUserId = null,
        ?string $ipAddress = null
    ): ExamAttempt {
        if ($attempt->status === 'completed') {
            throw new InvalidArgumentException('Ujian sudah selesai. Gunakan Ulang Ujian jika peserta perlu mengerjakan kembali.');
        }

        if ($attempt->status === 'blocked') {
            throw new InvalidArgumentException('Sesi terkunci. Buka kunci peserta lebih dulu sebelum mereset waktu.');
        }

        $updated = DB::transaction(function () use ($attempt, $reason, $resetViolations, $proctorUserId, $ipAddress) {
            $sebelum = [
                'started_at' => $attempt->started_at?->toIso8601String(),
                'extra_time_minutes' => (int) $attempt->extra_time_minutes,
                'violations_count' => (int) $attempt->violations_count,
            ];

            $attrut = [
                'started_at' => Carbon::now(),
                'extra_time_minutes' => 0,
            ];

            if ($resetViolations) {
                $attrut += [
                    'violations_count' => 0,
                    'violations_ringan' => 0,
                    'violations_sedang' => 0,
                    'violations_berat' => 0,
                ];
            }

            $attempt->update($attrut);

            ExamProctorAction::create([
                'exam_attempt_id' => $attempt->id,
                'proctor_user_id' => $proctorUserId,
                'action_type' => 'reset_timer',
                'reason' => $reason,
                'parameters' => [
                    'sebelum' => $sebelum,
                    'violations_reset' => $resetViolations,
                    'durasi_penuh_menit' => (int) $attempt->allocated_duration_minutes,
                ],
                'ip_address' => $ipAddress,
                'created_at' => Carbon::now(),
            ]);

            return $attempt;
        });

        ProctorActionApplied::notify((int) $updated->id, 'reset_timer');

        return $updated;
    }
}
