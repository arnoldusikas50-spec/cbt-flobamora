<?php

namespace App\Console\Commands;

use App\Jobs\RecalculateExamScheduleScore;
use App\Models\ExamSchedule;
use App\Services\ScoringRecalculator;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Port dari command CI4 `cbt:recalculate_jadwal` (FR-SC-02).
 * Menghitung ulang seluruh nilai peserta pada satu jadwal — default via
 * antrean `scoring`, atau inline dengan `--sync`.
 */
class RecalculateExamSchedule extends Command
{
    protected $signature = 'cbt:recalculate-jadwal
                            {scheduleId : ID jadwal yang nilainya dihitung ulang}
                            {--sync : Jalankan langsung tanpa antrean}';

    protected $description = 'Hitung ulang nilai seluruh peserta satu jadwal ujian (antrean `scoring` atau --sync)';

    public function handle(ScoringRecalculator $recalculator): int
    {
        $scheduleId = (int) $this->argument('scheduleId');

        if (! ExamSchedule::query()->whereKey($scheduleId)->exists()) {
            throw new InvalidArgumentException("Jadwal ujian #{$scheduleId} tidak ditemukan.");
        }

        if ($this->option('sync')) {
            $outcome = $recalculator->recalculateSchedule($scheduleId);

            if ($outcome['skipped']) {
                $this->warn('Bank soal jadwal ini tidak memiliki butir soal — tidak ada yang dihitung.');

                return self::SUCCESS;
            }

            $this->info("Nilai dihitung ulang untuk {$outcome['attempts']} peserta (jadwal #{$outcome['schedule_id']}).");

            return self::SUCCESS;
        }

        RecalculateExamScheduleScore::dispatch($scheduleId);

        $this->info("Job perhitungan ulang jadwal #{$scheduleId} dikirim ke antrean `scoring`.");

        return self::SUCCESS;
    }
}
