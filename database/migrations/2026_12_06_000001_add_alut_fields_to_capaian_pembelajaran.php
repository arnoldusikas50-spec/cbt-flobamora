<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom hasil ALUT (Alur Tujuan Pembelajaran): posisi urut TP dalam alur
 * dan alokasi jam pelajaran per TP. Diisi lewat endpoint alut-apply setelah
 * guru menyetujui hasil susunan AI — NULL berarti TP belum dialokasikan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->unsignedSmallInteger('urutan')->nullable()->after('is_active');
            $table->unsignedTinyInteger('jp')->nullable()->after('urutan');
        });
    }

    public function down(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->dropColumn(['urutan', 'jp']);
        });
    }
};
