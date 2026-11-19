<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel riwayat keputusan penilaian AI (FR-SC-05 / cbt_ai_grading_history).
 *
 * Setiap saran AI untuk jawaban esai dicatat di sini sebelum disetujui guru,
 * untuk jejak audit yang dapat dipertanggungjawabkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbt_ai_grading_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_answer_id')->constrained('exam_answers')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('exam_schedule_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();

            // Saran AI
            $table->decimal('ai_score', 5, 2)->nullable();   // 0 - 100 (null saat penyedia AI tidak tersedia)
            $table->text('ai_feedback')->nullable();
            $table->string('ai_provider', 32);          // 'gemini'
            $table->string('ai_model', 64);
            $table->longText('ai_raw_response')->nullable(); // respons mentah untuk audit

            // Keputusan guru (nullable = belum ditinjau)
            $table->boolean('accepted')->default(false);
            $table->decimal('accepted_score', 5, 2)->nullable(); // skor akhir setelah revisi guru
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();

            $table->timestamps();

            $table->index(['exam_answer_id', 'created_at']);
            $table->index(['student_id', 'exam_schedule_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbt_ai_grading_history');
    }
};
