<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 6 (expand) — `indikator_soal` sebagai entitas, paralel dengan kolom
 * teks `cbt_kartu_soal_item.indikator_soal` yang tetap menjadi kontrak baca.
 *
 * `tujuan_pembelajaran_id` FK cascade: indikator adalah bagian dari TP;
 * 370 item yang merujuk master CP tidak dapat memiliki entitas (keputusan
 * E1 — mereka tetap teks-saja sampai kontrak R5/master-CP diputuskan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indikator_soal', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajaran')->cascadeOnDelete();
            $t->string('rumusan', 500);
            $t->string('level_kognitif', 4)->nullable();
            $t->string('bentuk_disarankan', 20)->nullable();
            $t->string('asal', 10)->default('guru');
            $t->boolean('disetujui')->default(false);
            $t->timestamps();

            $t->unique(['tujuan_pembelajaran_id', 'rumusan'], 'indikator_tp_rumusan_unik');
        });

        Schema::table('cbt_kartu_soal_item', function (Blueprint $t) {
            $t->foreignId('indikator_soal_id')->nullable()->after('indikator_soal')
                ->constrained('indikator_soal')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cbt_kartu_soal_item', function (Blueprint $t) {
            $t->dropConstrainedForeignId('indikator_soal_id');
        });

        Schema::dropIfExists('indikator_soal');
    }
};
