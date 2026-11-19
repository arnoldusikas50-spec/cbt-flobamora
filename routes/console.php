<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| CBT Scheduler (ports of CI4 Cron controller — FR-EX-04, FR-SC-02)
|--------------------------------------------------------------------------
| Jalankan worker antrean di server:
|   php artisan queue:work --queue=scoring,documents,default --tries=3
| Lihat CUTOVER_RUNBOOK.md bagian 4.1.
*/

// Tutup otomatis sesi ujian kedaluwarsa + finalisasi attempt yang waktunya habis
// (pemutaran CI4: cron/auto_close_expired — dijalankan tiap 1 menit).
Schedule::command('cbt:auto-close-expired')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();

/*
| ---------------------------------------------------------------------------
| Port berikutnya dari Cron.php CI4 (G21) — semuanya sudah terdaftar:
*/

// Konsumsi antrean penilaian — jaring pengaman bila worker permanen mati (FR-SC-02).
Schedule::command('cbt:proses-scoring-queue')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();

// Penilaian belakang: attempt selesai yang belum punya baris hasil (FR-SC-02).
Schedule::command('cbt:hitung-nilai')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();

// Analisis butir harian (tingkat kesukaran & daya beda — FR-AN-01).
Schedule::command('cbt:item-analysis')
    ->dailyAt('18:00')
    ->timezone('Asia/Jakarta')
    ->onOneServer();

// Pemeliharaan kualitas: rehash fingerprint + laporan duplikasi (FR-QB-05).
Schedule::command('cbt:quality-maintenance')
    ->dailyAt('01:00')
    ->timezone('Asia/Jakarta')
    ->onOneServer();

// Laporan harian Telegram (FR-OP-05) — lewati otomatis bila belum dikonfigurasi.
Schedule::command('cbt:laporan-harian-telegram')
    ->dailyAt('17:00')
    ->timezone('Asia/Jakarta')
    ->onOneServer();

// Sinkronisasi Dapodik (FR-MD-03) — lewati otomatis bila integrasi nonaktif.
Schedule::command('dapodik:sync')
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->onOneServer();

// Bersihkan berkas export yang sudah lewat masa retensi (24 jam).
Schedule::job(new \App\Jobs\CleanupDocumentExports(24))
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();
