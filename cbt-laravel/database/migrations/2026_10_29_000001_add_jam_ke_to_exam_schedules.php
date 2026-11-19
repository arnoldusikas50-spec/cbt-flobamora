<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom jam_ke (slot jam pelajaran) pada jadwal ujian.
 *
 * Port dari CI4 `cbt_jadwal.jam_ke` — dipakai halaman Alokasi Waktu untuk
 * menentukan slot ke-N milik sebuah ujian di dalam satu sesi. Nilainya dipakai
 * bersama jendela waktu sesi (exam_sessions.start_time/end_time) untuk
 * menghitung perkiraan waktu pelaksanaan per mapel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->unsignedTinyInteger('jam_ke')->default(1)->after('duration_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->dropColumn('jam_ke');
        });
    }
};
