<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buku nilai guru — padanan tiga tabel CI4 (nilai_proses, nilai_sts, nilai_akhir_kurmer)
 * yang disatukan menjadi satu ledger.
 *
 * CI4 menyimpannya dalam tiga tabel berbeda bentuk sehingga `Guru\Nilai` harus punya tiga
 * jalur tulis; di sini satu tabel dengan kolom `jenis` menutup semuanya dan rerata
 * formatif cukup satu kueri.
 *
 * `academic_year_id`, `academic_semester_id`, dan `tujuan_pembelajaran_id` sengaja memakai
 * 0 dan bukan NULL karena ketiganya ikut indeks unik: di MySQL dan SQLite NULL membuat
 * indeks unik tidak pernah menabrak, sehingga save ganda menghasilkan baris kembar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_guru', function (Blueprint $table) {
            $table->id();

            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();

            $table->unsignedBigInteger('academic_year_id')->default(0);
            $table->unsignedBigInteger('academic_semester_id')->default(0);

            // proses = per Tujuan Pembelajaran, sts/sas = sumatif per siswa, akhir = nilai rapor.
            $table->enum('jenis', ['proses', 'sts', 'sas', 'akhir']);
            $table->unsignedBigInteger('tujuan_pembelajaran_id')->default(0);

            // Baris hasil tarikan exam_results; null berarti guru mengetik sendiri.
            $table->unsignedBigInteger('exam_result_id')->nullable();

            $table->decimal('nilai', 6, 2)->default(0);

            // Bobot hanya dipakai pada baris 'akhir'; default CI4 40/20/20/20.
            $table->unsignedTinyInteger('bobot_proses')->default(0);
            $table->unsignedTinyInteger('bobot_sts')->default(0);
            $table->unsignedTinyInteger('bobot_sas')->default(0);
            $table->unsignedTinyInteger('bobot_praktik')->default(0);

            $table->string('predikat', 5)->nullable();
            $table->text('deskripsi')->nullable();
            $table->enum('sumber', ['manual', 'cbt'])->default('manual');

            $table->timestamps();

            $table->unique(
                ['student_id', 'subject_id', 'classroom_id', 'academic_year_id', 'academic_semester_id', 'jenis', 'tujuan_pembelajaran_id'],
                'nilai_guru_kunci_unik'
            );
            $table->index(['teacher_id', 'subject_id', 'classroom_id'], 'nilai_guru_penugasan_index');
            $table->index(['academic_semester_id', 'jenis'], 'nilai_guru_smt_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_guru');
    }
};
