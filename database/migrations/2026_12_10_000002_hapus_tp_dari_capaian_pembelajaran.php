<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fase 4 (contract) langkah terakhir — DESTRUKTIF.
 *
 * Menghapus baris TP dari `capaian_pembelajaran`. **Hanya dijalankan setelah**
 * migrasi 000001 + deploy kode model baru terverifikasi (view union sudah
 * melayani semua pembaca; baris TP sudah tersalin dengan id utuh).
 *
 * Sampai migrasi ini jalan, view `v_cakupan_pembelajaran` tetap benar karena
 * sisi master sudah difilter `teacher_id IS NULL` — penghapusan ini murni
 * pembersihan fisik, bukan syarat kebenaran baca.
 *
 * Rollback migrasi ini TIDAK mengembalikan baris — kontrak satu arah,
 * rollback resmi = restore backup (RENCANA_FASE4_MODUL_TP.md §4).
 */
return new class extends Migration
{
    public function up(): void
    {
        $jumlah = (int) DB::table('capaian_pembelajaran')->whereNotNull('teacher_id')->count();
        $diTabelBaru = (int) DB::table('tujuan_pembelajaran')->count();

        if ($jumlah !== $diTabelBaru) {
            throw new RuntimeException(
                "Contract TP: penolakan hapus — {$jumlah} baris TP di tabel lama vs {$diTabelBaru} di tabel baru."
            );
        }

        DB::table('capaian_pembelajaran')->whereNotNull('teacher_id')->delete();

        fwrite(STDERR, "contract TP: {$jumlah} baris TP dihapus dari capaian_pembelajaran\n");
    }

    public function down(): void
    {
        // Sengaja kosong: baris yang dihapus tidak dapat direkonstruksi.
        // Lihat docblock — rollback resmi adalah restore backup.
    }
};
