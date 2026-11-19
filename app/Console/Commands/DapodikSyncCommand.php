<?php

namespace App\Console\Commands;

use App\Models\DapodikSetting;
use App\Services\DapodikSyncService;
use Illuminate\Console\Command;

/**
 * Port dari CI4 `Cron::dapodik_sync` (FR-MD-03).
 *
 * Menjalankan sinkronisasi data Dapodik (GTK, peserta didik, rombongan
 * belajar, dan mata pelajaran) sesuai pengaturan pada tabel dapodik_settings.
 * Dilewati dengan sukses bila integrasi belum aktif atau auto-sync dimatikan,
 * agar cron harian tidak dianggap gagal pada sekolah yang tidak memakai Dapodik.
 */
class DapodikSyncCommand extends Command
{
    protected $signature = 'dapodik:sync
                            {entity=all : Entitas yang disinkronkan (all, gtk, peserta_didik, rombongan_belajar, mata_pelajaran)}
                            {--force : Jalankan meski auto-sync nonaktif}';

    protected $description = 'Sinkronisasi data master dari Dapodik (FR-MD-03) sesuai jadwal cron';

    public function handle(DapodikSyncService $service): int
    {
        $setting = DapodikSetting::instance();

        if (! $setting->is_active) {
            $this->warn('Integrasi Dapodik tidak aktif — sinkronisasi dilewati.');

            return self::SUCCESS;
        }

        if (! $setting->auto_sync && ! $this->option('force')) {
            $this->warn('Auto-sync Dapodik nonaktif (gunakan --force untuk memaksa) — dilewati.');

            return self::SUCCESS;
        }

        $entity = $this->argument('entity');
        $result = $service->sync($entity, $setting);

        if (! $result['status']) {
            $this->error('Sinkronisasi gagal: '.$result['message']);

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Sinkronisasi %s sukses — diproses: %d, baru: %d, diperbarui: %d, dilewati: %d.',
            $entity,
            $result['processed'],
            $result['added'],
            $result['updated'],
            $result['skipped'] ?? 0
        ));

        return self::SUCCESS;
    }
}
