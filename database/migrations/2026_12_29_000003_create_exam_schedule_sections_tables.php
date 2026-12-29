<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_schedule_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('question_bank_id')->constrained('question_banks')->cascadeOnDelete();
            // 0 = sebelum ujian utama, 2+ = sesudah ujian utama (ujian utama = urutan 1 secara konseptual)
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->unsignedInteger('duration_minutes')->default(20);
            $table->boolean('randomize_questions')->default(false);
            $table->boolean('wajib_selesai')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['exam_schedule_id', 'question_bank_id'], 'exam_sched_sec_unique');
            $table->index(['exam_schedule_id', 'urutan'], 'exam_sched_sec_order_idx');
        });

        Schema::create('exam_attempt_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            // null berarti bagian ujian utama (reguler) milik exam_schedule
            $table->foreignId('exam_schedule_section_id')->nullable()->constrained('exam_schedule_sections')->cascadeOnDelete();
            $table->foreignId('question_bank_id')->nullable()->constrained('question_banks')->nullOnDelete();
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->unsignedInteger('allocated_duration_minutes')->default(0);
            $table->unsignedInteger('extra_time_minutes')->default(0);
            $table->json('question_order_seed')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->string('status', 20)->default('not_started'); // not_started, in_progress, completed
            $table->timestamps();

            $table->index(['exam_attempt_id', 'urutan'], 'exam_att_sec_order_idx');
            $table->index(['exam_attempt_id', 'status'], 'exam_att_sec_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempt_sections');
        Schema::dropIfExists('exam_schedule_sections');
    }
};
