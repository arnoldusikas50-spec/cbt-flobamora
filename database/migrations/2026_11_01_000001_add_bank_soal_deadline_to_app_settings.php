<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Port kolom deadline Bank Soal dari tabel `setting` CI4 (SettingsModel::ba_aktif/ba_waktu).
 *
 * View cbt/admin/bank_soal.blade.php sudah membaca $setting->ba_waktu untuk kartu
 * "DEADLINE PENGISIAN SOAL", tapi kolomnya belum pernah dibuat di sisi Laravel,
 * jadi kartu itu tidak pernah tampil dan gerbang tulis guru CI4 tidak punya sumber data.
 *
 * ba_aktif mengikuti kosakata CI4: 1 = Aktif, 2 = Non-Aktif (bukan boolean).
 *
 * Urutan pasang: form Pengaturan Aplikasi mengirim ba_aktif/ba_waktu untuk setiap tab,
 * jadi kode ini harus dijalankan BERSAMA migrasinya — simpan pengaturan di database yang
 * belum punya kolom berakhir "Unknown column", bukan hanya fitur yang hilang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('ba_aktif')->nullable()->after('maintenance_sampai');
            $table->dateTime('ba_waktu')->nullable()->after('ba_aktif');
        });
    }

    public function down(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->dropColumn(['ba_aktif', 'ba_waktu']);
        });
    }
};
