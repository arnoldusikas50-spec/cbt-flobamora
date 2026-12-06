<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Koreksi pasca-contract: `tujuan_pembelajaran.tingkat` sempat dibuat
 * `unsignedTinyInteger` pada versi awal migration 2026_12_10_000001 yang sudah
 * terlanjur jalan di database dev. View union `v_cakupan_pembelajaran` mewarisi
 * afinitas kolom dari cabang master (`varchar`), dan banyak query membandingkan
 * tingkat sebagai string ('10', '' untuk TP umum) — tinyint membuat perbandingan
 * itu gagal di sqlite dan mengaburkan kontrak data lama, jadi diubah ke varchar.
 *
 * Pada instalasi baru (migration 000001 sudah benar) perintah ini no-op secara
 * semantik.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite tidak mendukung ALTER COLUMN; rebuild tabel tidak sepadan
            // dengan manfaatnya karena afinitas sqlite dinamis per nilai.
            return;
        }

        DB::statement('ALTER TABLE tujuan_pembelajaran MODIFY tingkat VARCHAR(20) NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement('ALTER TABLE tujuan_pembelajaran MODIFY tingkat TINYINT UNSIGNED NULL');
    }
};
