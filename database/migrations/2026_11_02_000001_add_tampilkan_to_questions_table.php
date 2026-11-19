<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Port flag `cbt_soal.tampilkan` (CI4): satu butir boleh tersimpan di bank tapi tidak
 * boleh dikirim ke ujian. Bank memakai kolom ini untuk membandingkan jumlah butir
 * terpilih dengan kuota per jenis (`tampil_pg`, `tampil_pgk`, ...) dan menyetujui
 * `status_soal`; perakitan ujian menyaring `tampilkan = 1`.
 *
 * Default 1 — bukan 0 seperti CI4. Port ini sudah berjalan dengan seluruh isi bank
 * terkirim ke ujian; memakai 0 akan membuat setiap jadwal yang ada mendadak berisi
 * nol butir begitu migrasi diterapkan.
 *
 * `question_banks.total_displayed` (tampil_pg) tetap kolom target manual; jumlah
 * aktual selalu dibaca dari hitungan butir, tidak pernah dari kolom itu.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('questions', 'tampilkan')) {
            return;
        }

        Schema::table('questions', function (Blueprint $table) {
            $table->boolean('tampilkan')->default(true)->after('number');
        });

        // Sama seperti idx_soal_bank_tampil_nomor di CI4: query ujian menyaring bank
        // + tampilkan lalu mengurutkan nomor.
        Schema::table('questions', function (Blueprint $table) {
            $table->index(['question_bank_id', 'tampilkan', 'number'], 'questions_bank_tampil_number_idx');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex('questions_bank_tampil_number_idx');
            $table->dropColumn('tampilkan');
        });
    }
};
