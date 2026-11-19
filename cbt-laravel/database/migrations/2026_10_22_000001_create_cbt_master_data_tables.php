<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Schools
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('npsn', 20)->nullable()->unique();
            $table->string('address')->nullable();
            $table->string('headmaster_name')->nullable();
            $table->string('headmaster_nip', 30)->nullable();
            $table->uuid('sync_uuid')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. Academic Years (Tahun Pelajaran)
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('year', 20); // e.g. 2025/2026
            $table->string('name', 50)->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        // 3. Academic Semesters (Semester)
        Schema::create('academic_semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('semester', 20); // e.g. Ganjil / Genap
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        // 4. Subjects (Mata Pelajaran)
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('short_name', 50)->nullable();
            $table->uuid('sync_uuid')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        // 5. Classrooms (Kelas & Rombel)
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->string('level', 10); // e.g. 10, 11, 12
            $table->string('major', 50)->nullable(); // e.g. IPA, IPS, RPL
            $table->string('name', 50); // e.g. X-A, XII-MIPA-1
            $table->uuid('sync_uuid')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        // 6. Teachers (Guru)
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nip', 50)->nullable()->index();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 25)->nullable();
            $table->uuid('sync_uuid')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        // 7. Students (Siswa)
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->string('nis', 30)->nullable()->index();
            $table->string('nisn', 30)->nullable()->index();
            $table->string('participant_number', 50)->nullable()->unique(); // Nomor Peserta Ujian
            $table->string('name');
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->uuid('sync_uuid')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('academic_semesters');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('schools');
    }
};
