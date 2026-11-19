<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema yang dibutuhkan alur siswa ujian praktik (port CI4 Frontend\CbtPraktikSiswa).
 *
 * Tabel cbt_praktik* sudah ada sejak pemindahan awal, tetapi seluruhnya hanya dibaca
 * sisi admin — tidak ada satu pun kolom tempat siswa menyimpan catatan, dan tidak ada
 * jejak aktivitas anti-criat untuk praktik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cbt_praktik_hasil', function (Blueprint $table) {
            // Catatan siswa terpisah dari jawaban; feedback_guru milik guru.
            $table->text('catatan_siswa')->nullable()->after('feedback_guru');

            // CI4 memakai VARCHAR bebas; dibatasi enum supaya nilai kiriman klien
            // tidak bisa berisi apa pun yang kemudian dirender di halaman guru.
            $table->enum('status_plagiasi', ['belum_diperiksa', 'aman', 'dicurigai', 'terindikasi'])
                ->default('belum_diperiksa')
                ->after('catatan_siswa');
            $table->decimal('persentase_plagiasi', 5, 2)->default(0)->after('status_plagiasi');
        });

        Schema::create('cbt_praktik_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('praktik_id')->constrained('cbt_praktik')->cascadeOnDelete();
            $table->foreignId('hasil_id')->nullable()->constrained('cbt_praktik_hasil')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('students')->cascadeOnDelete();
            $table->string('tipe_aktivitas', 40);
            $table->json('detail')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['praktik_id', 'siswa_id']);
            $table->index(['hasil_id', 'tipe_aktivitas']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbt_praktik_log');

        Schema::table('cbt_praktik_hasil', function (Blueprint $table) {
            $table->dropColumn(['catatan_siswa', 'status_plagiasi', 'persentase_plagiasi']);
        });
    }
};
