<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ujian Praktik (FR-PR-01 / FR-PR-02).
 *
 * Port dari CI4: cbt_praktik, cbt_praktik_rubrik, cbt_praktik_rubrik_level,
 * cbt_praktik_hasil, cbt_praktik_multi_assessor, cbt_praktik_nilai_audit,
 * cbt_praktik_file, cbt_praktik_portofolio.
 *
 * Versi MVP — fitur lanjutan (presentasi, umpan balik real-time, analisis
 * remedial) dapat ditambahkan di fase berikutnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Header ujian praktik
        Schema::create('cbt_praktik', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->nullable()->index();
            $table->foreignId('mapel_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('academic_semester_id')->nullable()->constrained('academic_semesters')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('judul', 255);
            $table->text('deskripsi')->nullable();
            $table->text('instruksi')->nullable();
            $table->enum('jenis_praktik', ['coding', 'simulasi', 'hands_on', 'upload_file', 'mixed'])->default('hands_on');
            $table->enum('format_pengumpulan', ['file', 'url', 'teks', 'kode', 'screenshot', 'mixed'])->default('file');
            $table->string('batasan_file', 100)->nullable(); // JSON: extensions, max_size
            $table->dateTime('tanggal_mulai')->nullable();
            $table->dateTime('tanggal_selesai')->nullable();
            $table->unsignedInteger('durasi_menit')->default(0); // 0 = tidak dibatasi
            $table->unsignedInteger('bobot')->default(100);
            $table->unsignedInteger('kkm')->default(70);
            $table->boolean('aktifkan_penilaian_otomatis')->default(false);
            $table->boolean('aktifkan_anti_cheat')->default(true);
            $table->boolean('batas_tab_browser')->default(true);
            $table->boolean('batas_copy_paste')->default(true);
            $table->boolean('batas_screenshot')->default(false);
            $table->boolean('wajib_webcam')->default(false);
            $table->boolean('wajib_fullscreen')->default(true);
            $table->enum('status', ['draft', 'aktif', 'sedang_berlangsung', 'selesai', 'arsip'])->default('draft');
            $table->softDeletes();
            $table->timestamps();

            $table->index(['mapel_id', 'kelas_id', 'status']);
            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });

        // 2. Rubrik penilaian (kriteria utama)
        Schema::create('cbt_praktik_rubrik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('praktik_id')->constrained('cbt_praktik')->cascadeOnDelete();
            $table->string('kode_kriteria', 20)->nullable();
            $table->string('nama_kriteria', 255);
            $table->text('deskripsi')->nullable();
            $table->decimal('bobot_persen', 5, 2)->default(0);
            $table->enum('tipe_penilaian', ['manual', 'otomatis', 'hybrid'])->default('manual');
            $table->enum('dimensi_penilaian', ['keterampilan_praktis', 'proses_kerja', 'pemahaman_konsep', 'kreativitas', 'kolaborasi', 'komunikasi', 'hasil_akhir'])->default('hasil_akhir');
            $table->enum('tahap_penilaian', ['pra_praktik', 'selama_praktik', 'pasca_praktik', 'keseluruhan'])->default('keseluruhan');
            $table->boolean('izinkan_revisi')->default(false);
            $table->unsignedInteger('maksimum_revisi')->default(0);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->index('praktik_id');
        });

        // 3. Detail level rubrik (skala penilaian)
        Schema::create('cbt_praktik_rubrik_level', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubrik_id')->constrained('cbt_praktik_rubrik')->cascadeOnDelete();
            $table->unsignedInteger('level')->default(1);
            $table->string('nama_level', 50);
            $table->text('deskripsi')->nullable();
            $table->decimal('nilai_min', 5, 2)->default(0);
            $table->decimal('nilai_max', 5, 2)->default(0);
            $table->text('indikator_otomatis')->nullable(); // JSON
            $table->timestamps();

            $table->index('rubrik_id');
        });

        // 4. Hasil ujian praktik (submisi siswa)
        Schema::create('cbt_praktik_hasil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('praktik_id')->constrained('cbt_praktik')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->text('file_path')->nullable(); // JSON array jika multiple file
            $table->longText('jawaban_teks')->nullable();
            $table->string('url_simulasi', 500)->nullable();
            $table->longText('kode_jawaban')->nullable(); // untuk coding
            $table->string('bahasa_pemrograman', 50)->nullable();
            $table->dateTime('waktu_mulai')->nullable();
            $table->dateTime('waktu_submit')->nullable();
            $table->unsignedInteger('durasi_pengerjaan_detik')->default(0);
            $table->enum('status_pengerjaan', ['belum_mulai', 'sedang_mengerjakan', 'selesai', 'terlambat', 'dibatalkan'])->default('belum_mulai');
            $table->enum('status_penilaian', ['belum_dinilai', 'sedang_dinilai', 'sudah_dinilai', 'diajukan_revisi'])->default('belum_dinilai');
            $table->decimal('nilai_otomatis', 5, 2)->nullable();
            $table->decimal('nilai_manual', 5, 2)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->longText('rincian_nilai_rubrik')->nullable(); // JSON
            $table->text('feedback_guru')->nullable();
            $table->enum('status_revisi', ['tidak_ada', 'bisa_revisi', 'sedang_revisi', 'sudah_revisi', 'revisi_ditolak'])->default('tidak_ada');
            $table->unsignedInteger('sisa_kesempatan_revisi')->default(0);
            $table->dateTime('batas_waktu_revisi')->nullable();
            $table->text('instruksi_revisi')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['praktik_id', 'siswa_id']);
            $table->index(['siswa_id', 'status_pengerjaan']);
        });

        // 5. Multi-assessor penilaian
        Schema::create('cbt_praktik_multi_assessor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hasil_id')->constrained('cbt_praktik_hasil')->cascadeOnDelete();
            $table->foreignId('praktik_id')->constrained('cbt_praktik')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('assessor_id')->nullable()->constrained('users')->nullOnDelete(); // guru penilai
            $table->decimal('nilai_manual', 5, 2)->nullable();
            $table->longText('rincian_nilai_rubrik')->nullable(); // JSON {rubrik_id: {nilai, catatan}}
            $table->text('feedback')->nullable();
            $table->decimal('bobot_penilai', 5, 2)->default(100.00);
            $table->enum('status_penilaian', ['draft', 'submitted', 'verified', 'rejected'])->default('draft');
            $table->dateTime('waktu_penilaian')->nullable();
            $table->timestamps();

            $table->unique(['hasil_id', 'assessor_id']);
            $table->index('praktik_id');
        });

        // 6. Audit trail perubahan nilai
        Schema::create('cbt_praktik_nilai_audit', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('praktik_id')->constrained('cbt_praktik')->cascadeOnDelete();
            $table->foreignId('hasil_id')->constrained('cbt_praktik_hasil')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('assessor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('tipe_aksi', ['create', 'update', 'delete', 'verify', 'approve', 'reject'])->default('update');
            $table->string('field_yang_diubah', 100)->nullable();
            $table->decimal('nilai_lama', 5, 2)->nullable();
            $table->decimal('nilai_baru', 5, 2)->nullable();
            $table->longText('rincian_lama')->nullable(); // JSON
            $table->longText('rincian_baru')->nullable(); // JSON
            $table->text('alasan_perubahan')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['praktik_id', 'hasil_id', 'siswa_id']);
            $table->index('created_at');
        });

        // 7. File attachment per submission
        Schema::create('cbt_praktik_file', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hasil_id')->nullable()->constrained('cbt_praktik_hasil')->nullOnDelete();
            $table->foreignId('praktik_id')->nullable()->constrained('cbt_praktik')->nullOnDelete();
            $table->foreignId('siswa_id')->constrained('students')->cascadeOnDelete();
            $table->string('nama_file', 255);
            $table->string('nama_file_asli', 255);
            $table->string('tipe_file', 50);
            $table->unsignedInteger('ukuran_file')->default(0); // bytes
            $table->text('path_file');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['hasil_id', 'praktik_id']);
        });

        // 8. Portofolio (project-based collection)
        Schema::create('cbt_praktik_portofolio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hasil_id')->nullable()->constrained('cbt_praktik_hasil')->nullOnDelete();
            $table->foreignId('praktik_id')->nullable()->constrained('cbt_praktik')->nullOnDelete();
            $table->foreignId('siswa_id')->constrained('students')->cascadeOnDelete();
            $table->string('judul_item', 255);
            $table->text('deskripsi_item')->nullable();
            $table->enum('tipe_item', ['file', 'url', 'teks', 'gambar', 'video', 'dokumentasi'])->default('file');
            $table->text('path_item')->nullable();
            $table->text('thumbnail_path')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('is_highlight')->default(false);
            $table->text('catatan_siswa')->nullable();
            $table->timestamps();

            $table->index(['hasil_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbt_praktik_portofolio');
        Schema::dropIfExists('cbt_praktik_file');
        Schema::dropIfExists('cbt_praktik_nilai_audit');
        Schema::dropIfExists('cbt_praktik_multi_assessor');
        Schema::dropIfExists('cbt_praktik_hasil');
        Schema::dropIfExists('cbt_praktik_rubrik_level');
        Schema::dropIfExists('cbt_praktik_rubrik');
        Schema::dropIfExists('cbt_praktik');
    }
};
