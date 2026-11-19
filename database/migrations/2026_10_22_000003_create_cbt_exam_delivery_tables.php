<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Exam Rooms (cbt_ruang)
        Schema::create('exam_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->unsignedInteger('capacity')->default(40);
            $table->timestamps();
        });

        // 2. Exam Sessions (cbt_sesi)
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->timestamps();
        });

        // 3. Exam Schedules (cbt_jadwal - fixes T4 with proper datetimes)
        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_bank_id')->constrained('question_banks')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('academic_semester_id')->nullable()->constrained('academic_semesters')->nullOnDelete();
            $table->string('title');
            $table->dateTime('start_time'); // fixes T4 varchar to datetime
            $table->dateTime('end_time');   // fixes T4 varchar to datetime
            $table->unsignedInteger('duration_minutes'); // durasi_ujian
            $table->boolean('randomize_questions')->default(true); // acak_soal
            $table->boolean('randomize_options')->default(true);   // acak_opsi
            $table->boolean('show_results')->default(false);       // hasil_tampil
            $table->boolean('require_token')->default(true);
            $table->string('token', 10)->nullable();
            $table->dateTime('token_expires_at')->nullable();
            $table->enum('status', ['draft', 'active', 'closed'])->default('draft');
            $table->unsignedTinyInteger('remedial_max_attempts')->default(0); // remedial limit
            $table->uuid('sync_uuid')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['start_time', 'end_time', 'status']);
        });

        // 4. Exam Attempts / Sessions per student (cbt_siswa)
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('exam_room_id')->nullable()->constrained('exam_rooms')->nullOnDelete();
            $table->foreignId('exam_session_id')->nullable()->constrained('exam_sessions')->nullOnDelete();
            $table->string('session_token', 64)->nullable()->index(); // student active session token
            $table->string('device_fingerprint', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->unsignedInteger('allocated_duration_minutes'); // can be extended by proctor
            $table->unsignedInteger('extra_time_minutes')->default(0);
            $table->json('question_order_seed')->nullable(); // deterministic shuffle per student (FR-DL-05)
            $table->unsignedInteger('violations_count')->default(0); // pindah tab, exit full screen
            $table->enum('status', ['not_started', 'in_progress', 'completed', 'blocked', 'reset'])->default('not_started');
            $table->text('proctor_note')->nullable();
            $table->uuid('sync_uuid')->nullable()->index();
            $table->timestamps();

            $table->unique(['exam_schedule_id', 'student_id']);
        });

        // 5. Exam Answers (cbt_jawaban - canonical single source of truth, fixes T5)
        Schema::create('exam_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->json('answer')->nullable(); // structured student answer (fixes T6)
            $table->decimal('score', 6, 4)->default(0.0000); // normalized score (0.0000 to 1.0000)
            $table->boolean('is_correct')->default(false);
            $table->boolean('is_doubtful')->default(false); // ragu-ragu
            $table->unsignedInteger('revision_version')->default(1); // optimistic lock & idempotency
            $table->dateTime('answered_at')->nullable();
            $table->timestamps();

            // Crucial unique index for atomic idempotent upserts
            $table->unique(['exam_attempt_id', 'question_id']);
        });

        // 6. Exam Results (cbt_nilai - canonical aggregated results)
        Schema::create('exam_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('exam_schedule_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->unsignedInteger('total_questions')->default(0);
            $table->unsignedInteger('total_answered')->default(0);
            $table->unsignedInteger('total_correct')->default(0);
            $table->decimal('raw_score', 6, 2)->default(0.00); // 0 - 100
            $table->decimal('final_score', 6, 2)->default(0.00); // weighted / adjusted
            $table->boolean('is_passed')->default(false);
            $table->dateTime('graded_at')->nullable();
            $table->uuid('sync_uuid')->nullable()->index();
            $table->timestamps();

            $table->unique(['student_id', 'exam_schedule_id']);
        });

        // 7. Activity & Anti-cheat Event Logs (cbt_log_aktivitas)
        Schema::create('exam_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->nullable()->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->string('event_type', 50); // tab_switch, fullscreen_exit, answer_saved, proctor_unlock, ping
            $table->json('payload')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('occurred_at')->useCurrent();

            $table->index(['exam_attempt_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_activity_logs');
        Schema::dropIfExists('exam_results');
        Schema::dropIfExists('exam_answers');
        Schema::dropIfExists('exam_attempts');
        Schema::dropIfExists('exam_schedules');
        Schema::dropIfExists('exam_sessions');
        Schema::dropIfExists('exam_rooms');
    }
};
