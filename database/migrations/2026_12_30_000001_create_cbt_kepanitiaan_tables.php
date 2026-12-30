<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbt_kepanitiaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('academic_semester_id')->nullable()->constrained('academic_semesters')->nullOnDelete();
            $table->foreignId('exam_type_id')->nullable()->constrained('exam_types')->nullOnDelete();
            $table->string('nomor_sk', 150)->nullable();
            $table->string('judul_sk');
            $table->string('singkatan_kegiatan', 30)->default('SAS-BK');
            $table->text('memperhatikan')->nullable();
            $table->json('menimbang')->nullable();
            $table->json('mengingat')->nullable();
            $table->text('menetapkan')->nullable();
            $table->json('diktum')->nullable();
            $table->string('sumber_anggaran')->nullable();
            $table->string('tempat_ditetapkan', 120)->nullable();
            $table->date('tanggal_ditetapkan')->nullable();
            $table->string('jabatan_penandatangan', 150)->nullable();
            $table->string('nama_penandatangan', 150)->nullable();
            $table->string('pangkat_penandatangan', 100)->nullable();
            $table->string('nip_penandatangan', 60)->nullable();
            $table->string('status', 20)->default('draft'); // draft, ditetapkan, arsip
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cbt_kepanitiaan_anggota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kepanitiaan_id')->constrained('cbt_kepanitiaan')->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('nama');
            $table->string('nip_nuptk', 60)->nullable();
            $table->string('jabatan_kedinasan', 120)->nullable();
            $table->string('status_kepegawaian', 40)->default('PNS'); // PNS, PPPK, Honor, GTT, PTT
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['kepanitiaan_id', 'urutan']);
        });

        Schema::create('cbt_kepanitiaan_susunan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kepanitiaan_id')->constrained('cbt_kepanitiaan')->cascadeOnDelete();
            $table->string('kelompok', 20)->default('inti'); // inti | koordinator
            $table->string('kode', 10)->nullable(); // 1, 2, ... atau A, B, ...
            $table->string('tugas_kepanitiaan', 180);
            $table->json('anggota_ids')->nullable(); // list of cbt_kepanitiaan_anggota.id
            $table->json('uraian_tugas')->nullable(); // list of bullet strings
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['kepanitiaan_id', 'kelompok', 'urutan']);
        });

        Schema::create('cbt_kepanitiaan_pengawas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kepanitiaan_id')->constrained('cbt_kepanitiaan')->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('nama');
            $table->string('nip_nuptk', 60)->nullable();
            $table->string('keterangan', 120)->default('Pengawas Ruang Ujian');
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['kepanitiaan_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbt_kepanitiaan_pengawas');
        Schema::dropIfExists('cbt_kepanitiaan_susunan');
        Schema::dropIfExists('cbt_kepanitiaan_anggota');
        Schema::dropIfExists('cbt_kepanitiaan');
    }
};
