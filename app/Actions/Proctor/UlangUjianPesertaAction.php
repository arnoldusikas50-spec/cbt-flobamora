<?php

namespace App\Actions\Proctor;

use App\Events\ProctorActionApplied;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamProctorAction;
use App\Models\ExamResult;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Ulang Ujian: Reset penuh attempt peserta agar dapat mengikuti ujian dari awal.
 *
 * Logika bisnis saat Ulang Ujian diaktifkan:
 *   1. Menghapus seluruh jawaban siswa (exam_answers) pada attempt ini
 *   2. Menghapus nilai/hasil ujian sebelumnya (exam_results) jika sudah selesai
 *   3. Mereset status ujian ke 'not_started'
 *   4. Menghapus waktu ujian (started_at = null, completed_at = null, extra_time_minutes = 0,
 *      allocated_duration_minutes dikembalikan ke durasi jadwal)
 *   5. Menolkan seluruh hitungan pelanggaran, menghapus sesi/device aktif,
 *      dan mereset kuota remedial (attempt baru = kesempatan remedial baru)
 *   6. Menaikkan penanda ujian ke-n (attempt_number = attempt_number + 1)
 */
class UlangUjianPesertaAction
{
    public function execute(
        ExamAttempt $attempt,
        string $reason,
        ?int $proctorUserId = null,
        ?string $ipAddress = null
    ): ExamAttempt {
        if ($attempt->status === 'not_started' && ! $attempt->started_at) {
            throw new InvalidArgumentException('Peserta belum pernah memulai ujian.');
        }

        $updated = DB::transaction(function () use ($attempt, $reason, $proctorUserId, $ipAddress) {
            $previousAttemptNumber = (int) ($attempt->attempt_number ?? 1);
            $nextAttemptNumber = $previousAttemptNumber + 1;

            $sebelum = [
                'status' => $attempt->status,
                'attempt_number' => $previousAttemptNumber,
                'started_at' => $attempt->started_at?->toIso8601String(),
                'completed_at' => $attempt->completed_at?->toIso8601String(),
                'answered_count' => $attempt->answers()->count(),
                'violations_count' => (int) $attempt->violations_count,
            ];

            // 1. Hapus seluruh data jawaban siswa & progres bagian multi-bagian
            ExamAnswer::where('exam_attempt_id', $attempt->id)->delete();
            $attempt->sections()->delete();

            // 2. Hapus hasil ujian sebelumnya agar tidak bentrok atau menyisakan nilai lama
            ExamResult::where('exam_attempt_id', $attempt->id)->delete();

            // 3. Reset status ujian, hapus waktu ujian, nolkan pelanggaran, dan naikkan tanda ujian ke-n
            $scheduleDuration = $attempt->examSchedule?->duration_minutes ?? $attempt->allocated_duration_minutes;

            $attempt->update([
                'status' => 'not_started',
                'started_at' => null,
                'completed_at' => null,
                'allocated_duration_minutes' => $scheduleDuration,
                'extra_time_minutes' => 0,
                'attempt_number' => $nextAttemptNumber,
                'remedial_attempts' => 0,
                'remedial_started_at' => null,
                'remedial_ended_at' => null,
                'violations_count' => 0,
                'violations_ringan' => 0,
                'violations_sedang' => 0,
                'violations_berat' => 0,
                // Rotasi token agar tab/perangkat lama yang masih terbuka langsung tertolak 403
                // sebelum polling berjalan; token baru akan diterbitkan lagi saat /start.
                'session_token' => (string) Str::uuid(),
                'device_fingerprint' => null,
                'ip_address' => null,
                'user_agent' => null,
                'has_signature' => false,
                'proctor_note' => "Ulang ujian (ke-{$nextAttemptNumber}) oleh pengawas: {$reason}",
            ]);

            ExamProctorAction::create([
                'exam_attempt_id' => $attempt->id,
                'proctor_user_id' => $proctorUserId,
                'action_type' => 'retake',
                'reason' => $reason,
                'parameters' => [
                    'sebelum' => $sebelum,
                    'attempt_number' => $nextAttemptNumber,
                    'answers_deleted' => $sebelum['answered_count'],
                ],
                'ip_address' => $ipAddress,
                'created_at' => Carbon::now(),
            ]);

            return $attempt->fresh();
        });

        ProctorActionApplied::notify((int) $attempt->id, 'retake');

        return $updated;
    }
}
