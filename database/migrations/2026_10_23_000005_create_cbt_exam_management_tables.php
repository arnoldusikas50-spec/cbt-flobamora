<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Exam Types (cbt_jenis)
        Schema::create('exam_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Add exam_type_id to exam_schedules
        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->foreignId('exam_type_id')->nullable()->after('question_bank_id')->constrained('exam_types')->nullOnDelete();
        });

        // 2. Student Exam Allocations (cbt_sesi_siswa: Pembagian Sesi & Ruang Siswa)
        Schema::create('student_exam_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('exam_room_id')->constrained('exam_rooms')->cascadeOnDelete();
            $table->foreignId('exam_session_id')->constrained('exam_sessions')->cascadeOnDelete();
            $table->string('seat_number', 20)->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'exam_room_id', 'exam_session_id'], 'stu_room_ses_uniq');
        });

        // 3. Proctor Allocations (cbt_pengawas: Pembagian Pengawas Ruang)
        Schema::create('exam_proctor_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('exam_room_id')->constrained('exam_rooms')->cascadeOnDelete();
            $table->foreignId('exam_session_id')->constrained('exam_sessions')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['exam_schedule_id', 'exam_room_id', 'exam_session_id', 'teacher_id'], 'sch_room_ses_tea_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_proctor_allocations');
        Schema::dropIfExists('student_exam_allocations');

        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->dropForeign(['exam_type_id']);
            $table->dropColumn('exam_type_id');
        });

        Schema::dropIfExists('exam_types');
    }
};
