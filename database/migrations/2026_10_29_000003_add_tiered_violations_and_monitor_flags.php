<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pelanggaran bertingkat (port kolom JSON {ringan,sedang,berat} pada cbt_siswa.pelanggaran
 * dan saklar cbt_jadwal.pelanggaran/reset_login) dipecah menjadi kolom sendiri supaya
 * bisa diagregat tanpa unserialize di query.
 *
 * violations_count tetap dipertahankan sebagai total — laporan harian Telegram, monitor
 * dan koreksi nilai sudah membacanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->unsignedInteger('violations_ringan')->default(0)->after('violations_count');
            $table->unsignedInteger('violations_sedang')->default(0)->after('violations_ringan');
            $table->unsignedInteger('violations_berat')->default(0)->after('violations_sedang');
        });

        Schema::table('exam_schedules', function (Blueprint $table) {
            // Matikan monitoring = peristiwa siswa tidak dihitung sama sekali (CI4: JS berhenti mengirim).
            $table->boolean('monitor_pelanggaran')->default(true)->after('show_results');

            // CI4 tidak pernah mengunci otomatis berdasarkan jumlah; pengawalan tetap manual
            // oleh pengawas. Auto-block dijadikan pilihan eksplisit per jadwal.
            $table->boolean('auto_block_violations')->default(false)->after('monitor_pelanggaran');
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropColumn(['violations_ringan', 'violations_sedang', 'violations_berat']);
        });

        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->dropColumn(['monitor_pelanggaran', 'auto_block_violations']);
        });
    }
};
