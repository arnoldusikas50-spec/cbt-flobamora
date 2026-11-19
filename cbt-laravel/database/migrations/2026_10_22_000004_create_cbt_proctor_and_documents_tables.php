<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Proctor Audit Actions (FR-OP-02 & FR-AU-01)
        Schema::create('exam_proctor_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('proctor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action_type', 50); // reset_login, add_time, unblock, force_finish
            $table->string('reason');
            $table->json('parameters')->nullable(); // e.g. {"minutes_added": 15}
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['exam_attempt_id', 'action_type']);
        });

        // 2. Official Exam Reports / Berita Acara (FR-OP-03)
        Schema::create('exam_official_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('exam_room_id')->nullable()->constrained('exam_rooms')->nullOnDelete();
            $table->foreignId('exam_session_id')->nullable()->constrained('exam_sessions')->nullOnDelete();
            $table->string('proctor_name')->nullable();
            $table->string('supervisor_nip', 50)->nullable();
            $table->unsignedInteger('present_count')->default(0);
            $table->unsignedInteger('absent_count')->default(0);
            $table->text('notes')->nullable();
            $table->dateTime('reported_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_official_reports');
        Schema::dropIfExists('exam_proctor_actions');
    }
};
