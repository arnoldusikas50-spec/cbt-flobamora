<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Port kolom remedial dari CI4 (cbt_siswa.remedial_attempt, mulai reset,
 * jadwal.kkm & max_remedial) ke skema Laravel — FR-EX-05.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_schedules', function (Blueprint $table) {
            // KKM threshold remedial (CI4: jadwal.kkm default 70; Laravel memakai 75 sebagai default lulus)
            $table->decimal('kkm', 5, 2)->default(75.00)->after('remedial_max_attempts');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->unsignedTinyInteger('remedial_attempts')->default(0)->after('extra_time_minutes');
            $table->dateTime('remedial_started_at')->nullable()->after('remedial_attempts');
            $table->dateTime('remedial_ended_at')->nullable()->after('remedial_started_at');

            $table->index(['exam_schedule_id', 'student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropIndex(['exam_schedule_id', 'student_id', 'status']);
            $table->dropColumn(['remedial_attempts', 'remedial_started_at', 'remedial_ended_at']);
        });

        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->dropColumn('kkm');
        });
    }
};
