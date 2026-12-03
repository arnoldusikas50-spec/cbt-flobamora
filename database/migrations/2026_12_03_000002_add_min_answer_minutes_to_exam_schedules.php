<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Durasi minimal (menit) pengerjaan soal per jadwal.
 *
 * Selama sisa waktu ujian masih ada, siswa tidak dapat menekan "Selesai Ujian"
 * sebelum elapsed sejak started_at mencapai nilai ini. NULL/0 = tanpa batas
 * minimum (perilaku lama).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('exam_schedules', 'min_answer_minutes')) {
            return;
        }

        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->unsignedSmallInteger('min_answer_minutes')->nullable()->default(null)->after('duration_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->dropColumn('min_answer_minutes');
        });
    }
};
