<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Relasi eksplisit TP → CP induk.
 *
 * Sebelumnya TP hanya menyimpan `kode_cp` sebagai teks, sehingga ketercakupan CP
 * tidak bisa dihitung dan rujukan bisa yatim saat master CP diganti. `cp_id`
 * menunjuk baris master (teacher_id NULL) pada tabel yang sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->foreignId('cp_id')->nullable()->after('teacher_id');
            $table->foreign('cp_id')->references('id')->on('capaian_pembelajaran')->nullOnDelete();
            $table->index('cp_id');
        });

        // Backfill dari data lama: cocokkan kode_cp teks ke kode master CP pada mapel yang sama.
        DB::table('capaian_pembelajaran')
            ->whereNotNull('teacher_id')
            ->whereNotNull('kode_cp')
            ->where('kode_cp', '!=', '')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $cpId = DB::table('capaian_pembelajaran')
                        ->whereNull('teacher_id')
                        ->where('mapel_id', $row->mapel_id)
                        ->where('kode', $row->kode_cp)
                        ->value('id');

                    if ($cpId) {
                        DB::table('capaian_pembelajaran')->where('id', $row->id)->update(['cp_id' => $cpId]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->dropForeign(['cp_id']);
            $table->dropIndex(['cp_id']);
            $table->dropColumn('cp_id');
        });
    }
};
