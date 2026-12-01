<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index untuk jalur panas saat ujian massal:
 * - auto-close tiap menit memindai attempt in_progress (status + started_at)
 * - log aktivitas difilter per rentang waktu (occurred_at)
 * - analisis butir / rekap menelusuri jawaban per question_id
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->index(['status', 'started_at'], 'exam_attempts_status_started_idx');
        });

        Schema::table('exam_activity_logs', function (Blueprint $table) {
            $table->index('occurred_at', 'exam_activity_logs_occurred_at_idx');
        });

        Schema::table('exam_answers', function (Blueprint $table) {
            $table->index('question_id', 'exam_answers_question_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropIndex('exam_attempts_status_started_idx');
        });

        Schema::table('exam_activity_logs', function (Blueprint $table) {
            $table->dropIndex('exam_activity_logs_occurred_at_idx');
        });

        Schema::table('exam_answers', function (Blueprint $table) {
            $table->dropIndex('exam_answers_question_id_idx');
        });
    }
};
