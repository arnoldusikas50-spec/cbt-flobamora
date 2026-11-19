<?php

namespace App\Console\Commands;

use App\Jobs\RecalculateExamScheduleScore;
use App\Models\ExamAttempt;
use App\Services\ScoringRecalculator;
use Illuminate\Console\Command;

/**
 * Port dari CI4 `Cron::hitung_nilai` — penilaian belakang async (FR-SC-02).
 *
 * Menemukan attempt berstatus `completed` yang belum memiliki baris
 * `exam_results` (mis. worker skoring gagal/tertunda) lalu menghitung ulang
 * nilainya. Idempoten: ScoringRecalculator memakai updateOrCreate, aman
 * dijalankan berulang.
 */
class HitungNilai extends Command
{
    protected $signature = 'cbt:hitung-nilai
                            {scheduleId? : Batasi ke satu jadwal ujian}
                            {--sync : Jalankan langsung tanpa antrean}';

    protected $description = 'Backfill nilai attempt selesai yang belum memiliki hasil (antrean scoring atau --sync)';

    public function handle(ScoringRecalculator $recalculator): int
    {
        $scheduleId = $this->argument('scheduleId');

        $query = ExamAttempt::query()
            ->where('status', 'completed')
            ->whereDoesntHave('result')
            ->distinct();

        if ($scheduleId) {
            $query->where('exam_schedule_id', (int) $scheduleId);
        }

        $scheduleIds = (clone $query)->pluck('exam_schedule_id')->unique()->values();

        if ($scheduleIds->isEmpty()) {
            $this->info('Tidak ada attempt selesai tanpa hasil — penilaian sudah lengkap.');

            return self::SUCCESS;
        }

        foreach ($scheduleIds as $id) {
            if ($this->option('sync')) {
                $outcome = $recalculator->recalculateSchedule((int) $id);
                $this->line(sprintf(
                    'Jadwal #%d: %d peserta dihitung ulang%s.',
                    $outcome['schedule_id'],
                    $outcome['attempts'],
                    $outcome['skipped'] ? ' (bank tanpa butir soal — dilewati)' : ''
                ));

                continue;
            }

            RecalculateExamScheduleScore::dispatch((int) $id);
            $this->line("Jadwal #{$id}: diantrekan ke antrean `scoring`.");
        }

        $this->info('Penilaian belakang selesai untuk '.count($scheduleIds).' jadwal.');

        return self::SUCCESS;
    }
}
