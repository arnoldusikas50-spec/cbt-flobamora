<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Port dari CI4 `Cron::proses_scoring_queue` (FR-SC-02).
 *
 * Konsumsi antrean `scoring` lewat cron tiap menit — jaring pengaman bila
 * worker `queue:work` permanen (CUTOVER_RUNBOOK §4.1) tidak berjalan.
 * Aman berdampingan dengan worker permanen: driver database queue melakukan
 * reservasi job yang atomik, sehingga job hanya diproses satu kali.
 */
class ProsesScoringQueue extends Command
{
    protected $signature = 'cbt:proses-scoring-queue
                            {--queue=scoring : Nama antrean yang dikonsumsi}
                            {--memory=0 : Batas memori worker (MB); 0 menonaktifkan pemeriksaan daemon}
                            {--max-time=55 : Batas detik kerja worker agar tidak tumpang tindih dengan cron berikutnya}';

    protected $description = 'Konsumsi antrean penilaian (scoring) sekali jalan sampai kosong — cron fallback worker permanen';

    public function handle(): int
    {
        // `--stop-when-empty` membuat worker keluar begitu antrean kosong, jadi
        // ia tidak perlu pengaman memori daemon (batas 128 MB bawaan `queue:work`).
        // Batas bawaan itu justru bisa membunuh worker dengan kode 12 saat proses
        // induk — mis. cron pemanggil atau proses test — sudah memakai banyak memori,
        // padahal tidak ada job yang tersisa. Default 0 = pemeriksaan dimatikan.
        $exit = $this->call('queue:work', [
            '--queue' => $this->option('queue'),
            '--tries' => 3,
            '--sleep' => 1,
            '--memory' => (int) $this->option('memory'),
            '--max-time' => (int) $this->option('max-time'),
            '--stop-when-empty' => true,
        ]);

        if ($exit !== 0) {
            $this->error('Worker antrean berhenti dengan error kode '.$exit.'.');

            return self::FAILURE;
        }

        $this->info("Antrean `{$this->option('queue')}` sudah habis diproses.");

        return self::SUCCESS;
    }
}
