<?php

namespace App\Console\Commands;

use App\Actions\Exam\SelesaiBagianAction;
use App\Actions\Exam\SelesaiUjianAction;
use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Throwable;

/**
 * Port dari command CI4 `cbt:auto_close_expired` + endpoint Cron::auto_close_expired.
 *
 * FR-EX-04 (P0): menutup otomatis sesi yang waktunya habis dan memastikan
 * "penyelesaian paksa jawaban terakhir" — attempt yang masih `in_progress`
 * namun melewati batas waktunya difinalisasi idempoten lewat SelesaiUjianAction
 * sehingga selalu menghasilkan tepat satu catatan nilai (FR-DL-08).
 */
class AutoCloseExpiredExams extends Command
{
    protected $signature = 'cbt:auto-close-expired
                            {--dry-run : Hanya tampilkan yang akan ditutup tanpa mengubah data}';

    protected $description = 'Tutup otomatis sesi ujian kedaluwarsa dan finalisasi attempt yang waktunya habis (FR-EX-04)';

    public function handle(SelesaiUjianAction $selesaiAction): int
    {
        $now = Carbon::now();
        $dryRun = (bool) $this->option('dry-run');

        // ---------------- 1. Tutup jadwal yang masa waktunya habis ---------------
        $closedSchedules = ExamSchedule::query()
            ->where('status', 'active')
            ->where('end_time', '<', $now)
            ->get();

        if ($dryRun) {
            $this->line("[dry-run] Jadwal yang akan ditutup: {$closedSchedules->count()}");
        } else {
            foreach ($closedSchedules as $schedule) {
                $schedule->status = 'closed';
                $schedule->save();

                $this->line("Jadwal ditutup: #{$schedule->id} {$schedule->title}");
            }
        }

        // ---------------- 2. Finalisasi attempt yang waktunya habis --------------
        $finalized = 0;
        $failed = 0;

        ExamAttempt::query()
            ->where('status', 'in_progress')
            ->whereNotNull('started_at')
            ->with(['examSchedule.questionBank', 'answers'])
            ->orderBy('id')
            ->chunkById(200, function ($attempts) use ($now, $dryRun, $selesaiAction, &$finalized, &$failed) {
                $selesaiBagian = new SelesaiBagianAction;
                foreach ($attempts as $attempt) {
                    // Pada jadwal multi-bagian (mis. Sulingjar 20m -> Ekonomi 60m),
                    // bagian yang habis waktunya dialihkan dulu ke bagian berikutnya
                    // sebelum seluruh attempt ditutup paksa.
                    if ($attempt->isMultiSection()) {
                        $activeSection = $attempt->activeSection();
                        if ($activeSection && $activeSection->isExpired()) {
                            if ($dryRun) {
                                $this->line("[dry-run] Bagian aktif attempt #{$attempt->id} akan dialihkan.");

                                continue;
                            }

                            try {
                                $transition = $selesaiBagian->execute($attempt, $activeSection);
                                if ($transition['finished_exam']) {
                                    $finalized++;
                                    $this->line("Attempt multi-bagian selesai: #{$attempt->id}");
                                } else {
                                    $this->line("Attempt #{$attempt->id} beralih ke bagian berikutnya.");
                                }
                            } catch (Throwable $e) {
                                $failed++;
                                $this->error("Gagal transisi bagian attempt #{$attempt->id}: {$e->getMessage()}");
                            }

                            continue;
                        }
                    }

                    if (! $this->isExpired($attempt, $now)) {
                        continue;
                    }

                    if ($dryRun) {
                        $this->line("[dry-run] Attempt #{$attempt->id} (siswa {$attempt->student_id}, jadwal {$attempt->exam_schedule_id}) akan difinalisasi.");

                        continue;
                    }

                    try {
                        // Idempoten: attempt yang sudah pernah selesai tetap mengembalikan hasil lama,
                        // tapi default-nya hanya dipanggil untuk attempt yang masih in_progress.
                        $result = $selesaiAction->execute($attempt);

                        ExamActivityLog::create([
                            'exam_attempt_id' => $attempt->id,
                            'student_id' => $attempt->student_id,
                            'event_type' => 'EXAM_AUTO_CLOSED',
                            'payload' => [
                                'exam_schedule_id' => $attempt->exam_schedule_id,
                                'exam_result_id' => $result->id,
                                'final_score' => $result->final_score,
                                'reason' => 'Waktu pengerjaan habis; difinalisasi otomatis oleh scheduler.',
                            ],
                        ]);

                        $finalized++;
                        $this->line("Attempt difinalisasi: #{$attempt->id} → nilai {$result->final_score}");
                    } catch (Throwable $e) {
                        $failed++;
                        $this->error("Gagal finalisasi attempt #{$attempt->id}: {$e->getMessage()}");
                    }
                }
            });

        $this->info(sprintf(
            'Selesai — jadwal ditutup: %d, attempt difinalisasi: %d, gagal: %d%s',
            $closedSchedules->count(),
            $finalized,
            $failed,
            $dryRun ? ' (dry-run)' : ''
        ));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Batas akhir attempt = started_at + (durasi + waktu ekstra),
     * dibatasi (cap) oleh end_time jadwal — konsisten dengan ExamAttempt::getRemainingSeconds().
     */
    protected function isExpired(ExamAttempt $attempt, Carbon $now): bool
    {
        if ($attempt->status !== 'in_progress' || ! $attempt->started_at) {
            return false;
        }

        $totalMinutes = $attempt->allocated_duration_minutes + $attempt->extra_time_minutes;
        $deadline = $attempt->started_at->copy()->addMinutes($totalMinutes);

        if ($attempt->examSchedule?->end_time) {
            $scheduleCap = $attempt->examSchedule->end_time->copy()->addMinutes((int) $attempt->extra_time_minutes);
            if ($deadline->gt($scheduleCap)) {
                $deadline = $scheduleCap;
            }
        }

        return $now->gt($deadline);
    }
}
