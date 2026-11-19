<?php

namespace App\Jobs;

use App\Services\ScoringRecalculator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Hitung ulang seluruh nilai satu jadwal ujian di antrean `scoring`
 * (FR-SC-02, port dari command CI4 `cbt:recalculate_jadwal`).
 *
 * Unik per jadwal selagi masih antre (G22): saat ratusan siswa submit
 * serentak, hanya satu job per jadwal yang menunggu di antrean — dispatch
 * berikutnya menunggu job yang sama, bukan menduplikasi pekerjaan.
 * Kunci dilepas saat pemrosesan dimulai, sehingga submit yang masuk saat
 * job sedang berjalan tetap mengantre job baru (tidak ada yang hilang).
 */
class RecalculateExamScheduleScore implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Antrean khusus agar tidak membebani jalur simpan jawaban siswa.
     */
    public function __construct(public int $scheduleId)
    {
        $this->onQueue('scoring');
    }

    public int $tries = 3;

    public int $timeout = 900;

    /**
     * TTL kunci unik — jaring pengaman jika worker mati sebelum melepas kunci.
     */
    public int $uniqueFor = 600;

    /**
     * Satu antrean hitung-ulang per jadwal ujian.
     */
    public function uniqueId(): string
    {
        return 'cbt-recalc-schedule-'.$this->scheduleId;
    }

    public function handle(ScoringRecalculator $recalculator): void
    {
        $outcome = $recalculator->recalculateSchedule($this->scheduleId);

        Log::info('cbt.recalculate_schedule', $outcome);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('cbt.recalculate_schedule.failed', [
            'schedule_id' => $this->scheduleId,
            'error' => $exception->getMessage(),
        ]);
    }
}
