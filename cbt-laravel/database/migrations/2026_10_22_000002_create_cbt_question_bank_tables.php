<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Question Banks (cbt_bank_soal)
        Schema::create('question_banks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique(); // bank_kode
            $table->string('name'); // bank_nama
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('academic_semester_id')->nullable()->constrained('academic_semesters')->nullOnDelete();
            $table->string('level', 20)->nullable(); // bank_level (10, 11, 12)
            $table->json('classrooms_scope')->nullable(); // structured list of classroom IDs (fixes T4 bank_kelas)
            $table->unsignedInteger('total_questions')->default(0); // jml_soal
            $table->unsignedInteger('total_displayed')->default(0); // tampil_pg
            $table->unsignedInteger('weight_pg')->default(100); // bobot_pg
            $table->unsignedTinyInteger('options_count')->default(5); // 4 or 5 options
            $table->boolean('is_active')->default(true);
            $table->uuid('sync_uuid')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. Questions (cbt_soal)
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_bank_id')->constrained('question_banks')->cascadeOnDelete();
            $table->string('question_type', 20)->default('pg'); // pg, pgk, pgkk, jodohkan, isian, esai
            $table->unsignedInteger('number')->default(1);
            $table->longText('content'); // soal
            $table->json('options')->nullable(); // structured options {A:..., B:..., C:...}
            $table->json('answer_key')->nullable(); // structured keys (fixes T6)
            $table->decimal('weight', 5, 2)->default(1.00);
            $table->string('bloom_level', 20)->nullable(); // C1 - C6
            $table->string('competency_target')->nullable(); // Capaian / Tujuan Pembelajaran
            $table->uuid('sync_uuid')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['question_bank_id', 'question_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
        Schema::dropIfExists('question_banks');
    }
};
