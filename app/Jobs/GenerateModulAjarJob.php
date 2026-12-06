<?php

namespace App\Jobs;

use App\Models\Kurikulum\ModulAjar;
use App\Models\User;
use App\Services\Kurikulum\ModulAjarGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Menjalankan pipeline AI Modul Ajar di antrean latar belakang agar tidak timeout.
 */
class GenerateModulAjarJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public function __construct(
        public int $modulAjarId,
        public int $userId,
    ) {}

    public function handle(ModulAjarGenerator $generator): void
    {
        $modul = ModulAjar::findOrFail($this->modulAjarId);
        $user = User::findOrFail($this->userId);

        $modul->update(['status' => 'generating']);

        try {
            if ($modul->unitMateri()->count() === 0) {
                $generator->generateUnitMateri($modul, $user);
            }
            $generator->generateIdentifikasi($modul, $user);
            $generator->generateDesain($modul, $user);
            $generator->generatePengalamanSemuaPertemuan($modul, $user);
            $generator->generateAsesmenNonSoal($modul, $user);
            $generator->generateLampiranPelengkap($modul, $user);

            $modul->update(['status' => 'review']);
        } catch (\Throwable $e) {
            $modul->update(['status' => 'failed']);
            report($e);
            throw $e;
        }
    }
}
