<?php

namespace App\Console\Commands;

use App\Models\ExamSchedule;
use App\Services\ItemAnalysisService;
use Illuminate\Console\Command;

/**
 * Port dari CI4 `Cron::item_analysis` (FR-AN-01, bagian dari G10).
 *
 * Menjalankan analisis parameter psikometrik (tingkat kesukaran & daya beda)
 * untuk jadwal-jadwal yang sudah selesai, lalu mencetak ringkasan ke konsol.
 * Service yang sama dipakai endpoint /cbt/quality/item-analysis.
 */
class ItemAnalysis extends Command
{
    protected $signature = 'cbt:item-analysis
                            {scheduleId? : Batasi ke satu jadwal ujian}
                            {--min-students=2 : Minimal peserta selesai agar analisis sah}';

    protected $description = 'Analisis butir soal: tingkat kesukaran & daya beda seluruh jadwal yang sudah selesai (FR-AN-01)';

    public function handle(ItemAnalysisService $analysis): int
    {
        $minStudents = (int) $this->option('min-students');

        $schedules = ExamSchedule::query()
            ->withCount(['attempts as peserta_selesai' => fn ($q) => $q->where('status', 'completed')])
            ->when(
                $this->argument('scheduleId'),
                fn ($q) => $q->whereKey((int) $this->argument('scheduleId'))
            )
            ->whereHas('attempts', fn ($q) => $q->where('status', 'completed'))
            ->orderBy('id')
            ->get();

        if ($schedules->isEmpty()) {
            $this->warn('Belum ada jadwal dengan peserta selesai untuk dianalisis.');

            return self::SUCCESS;
        }

        $analyzed = 0;
        $skipped = 0;

        foreach ($schedules as $schedule) {
            if ((int) $schedule->peserta_selesai < $minStudents) {
                $skipped++;
                $this->line(sprintf(
                    'Lewat  #%d %s — %d peserta (minimal %d).',
                    $schedule->id,
                    $schedule->title,
                    $schedule->peserta_selesai,
                    $minStudents
                ));

                continue;
            }

            $result = $analysis->analyzeSchedule($schedule);

            if (! $result['success']) {
                $skipped++;
                $this->line("Lewat  #{$schedule->id} {$schedule->title} — {$result['message']}");

                continue;
            }

            $weakItems = collect($result['items'])
                ->filter(fn ($item) => $item['daya_beda']['index'] < 0.20
                    || $item['tingkat_kesukaran']['index'] < 0.30
                    || $item['tingkat_kesukaran']['index'] > 0.90)
                ->count();

            $this->line(sprintf(
                'OK     #%d %s — %d peserta, %d butir, %d butir perlu ditinjau (daya beda rendah / terlalu mudah-sukar).',
                $schedule->id,
                $schedule->title,
                $result['total_students'],
                count($result['items']),
                $weakItems
            ));

            $analyzed++;
        }

        $this->info("Selesai: {$analyzed} jadwal dianalisis, {$skipped} dilewati.");

        return self::SUCCESS;
    }
}
