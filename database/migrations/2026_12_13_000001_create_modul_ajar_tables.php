<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $t) {
            if (! Schema::hasColumn('schools', 'jenjang')) {
                $t->string('jenjang', 5)->default('SMA')->after('npsn');
            }
            if (! Schema::hasColumn('schools', 'kota_tanda_tangan')) {
                $t->string('kota_tanda_tangan')->nullable()->after('address');
            }
            if (! Schema::hasColumn('schools', 'potensi_lokal')) {
                $t->longText('potensi_lokal')->nullable()->after('kota_tanda_tangan');
            }
            if (! Schema::hasColumn('schools', 'lingkungan_belajar')) {
                $t->longText('lingkungan_belajar')->nullable()->after('potensi_lokal');
            }
            if (! Schema::hasColumn('schools', 'sarana_digital')) {
                $t->json('sarana_digital')->nullable()->after('lingkungan_belajar');
            }
            if (! Schema::hasColumn('schools', 'menit_per_jp')) {
                $t->unsignedTinyInteger('menit_per_jp')->default(45)->after('sarana_digital');
            }
            if (! Schema::hasColumn('schools', 'maks_jp_per_pertemuan')) {
                $t->unsignedTinyInteger('maks_jp_per_pertemuan')->default(5)->after('menit_per_jp');
            }
        });

        Schema::table('subjects', function (Blueprint $t) {
            if (! Schema::hasColumn('subjects', 'kktp')) {
                $t->unsignedTinyInteger('kktp')->default(75)->after('short_name');
            }
        });

        Schema::create('model_pembelajaran', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 30)->unique();
            $t->string('nama');
            $t->json('sintaks');
            $t->text('cocok_untuk')->nullable();
            $t->string('sumber_sintaks')->nullable();
            $t->boolean('diverifikasi')->default(false);
            $t->timestamps();
        });

        Schema::create('modul_template', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 30)->unique();
            $t->string('nama');
            $t->text('deskripsi')->nullable();
            $t->json('struktur');
            $t->string('kerangka_profil', 30)->default('profil_lulusan');
            $t->string('docx_template_path')->nullable();
            $t->string('exporter', 50)->default('generic');
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('referensi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $t->string('jenis', 30);
            $t->text('sitasi');
            $t->boolean('diverifikasi')->default(false);
            $t->timestamps();
        });

        Schema::create('dimensi_profil', function (Blueprint $t) {
            $t->id();
            $t->string('kerangka', 30)->default('profil_lulusan');
            $t->string('nama');
            $t->text('deskripsi')->nullable();
            $t->timestamps();
        });

        Schema::create('modul_ajar', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $t->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $t->unsignedBigInteger('academic_year_id')->default(0);
            $t->unsignedBigInteger('academic_semester_id')->default(0);
            $t->string('fase', 5)->nullable();
            $t->string('tingkat', 20)->nullable();
            $t->json('blok_jadwal')->nullable();
            $t->foreignId('model_pembelajaran_id')->constrained('model_pembelajaran');
            $t->foreignId('modul_template_id')->constrained('modul_template');
            $t->string('judul');
            $t->string('kode_topik', 30)->nullable();
            $t->unsignedTinyInteger('menit_per_jp')->default(45);
            $t->unsignedTinyInteger('kktp')->default(75);
            $t->decimal('total_jp', 5, 1)->default(0);
            $t->foreignId('question_bank_id')->nullable()->constrained('question_banks')->nullOnDelete();
            $t->text('konteks_tambahan')->nullable();
            $t->json('bagian')->nullable();
            $t->unsignedSmallInteger('versi')->default(1);
            $t->string('kode_dokumen')->nullable()->unique();
            $t->string('status', 20)->default('draft');
            $t->timestamp('finalized_at')->nullable();
            $t->timestamps();

            $t->index(['teacher_id', 'subject_id', 'academic_year_id', 'academic_semester_id'], 'modul_ajar_scope_idx');
        });

        Schema::create('modul_ajar_tp', function (Blueprint $t) {
            $t->id();
            $t->foreignId('modul_ajar_id')->constrained('modul_ajar')->cascadeOnDelete();
            $t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajaran');
            $t->unsignedSmallInteger('urutan');
            $t->unsignedSmallInteger('jp_atp')->nullable();
            $t->unsignedSmallInteger('jp_usulan')->nullable();
            $t->text('alasan_penyesuaian')->nullable();
            $t->unique(['modul_ajar_id', 'tujuan_pembelajaran_id'], 'modul_ajar_tp_unique');
        });

        Schema::create('modul_ajar_unit_materi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('modul_ajar_id')->constrained('modul_ajar')->cascadeOnDelete();
            $t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajaran');
            $t->unsignedSmallInteger('urutan');
            $t->text('uraian');
            $t->string('jenis', 20);
            $t->unsignedTinyInteger('kompleksitas');
            $t->decimal('estimasi_jp_ai', 4, 1)->nullable();
            $t->unsignedSmallInteger('jp')->nullable();
            $t->boolean('dikunci_guru')->default(false);
            $t->timestamps();
        });

        Schema::create('modul_ajar_pertemuan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('modul_ajar_id')->constrained('modul_ajar')->cascadeOnDelete();
            $t->unsignedSmallInteger('nomor');
            $t->string('judul');
            $t->unsignedSmallInteger('jp');
            $t->text('catatan_antar_pertemuan')->nullable();
            $t->unsignedSmallInteger('estimasi_menit_mandiri')->nullable();
            $t->timestamps();
        });

        Schema::create('modul_ajar_pertemuan_unit', function (Blueprint $t) {
            $t->foreignId('pertemuan_id')->constrained('modul_ajar_pertemuan')->cascadeOnDelete();
            $t->foreignId('unit_materi_id')->constrained('modul_ajar_unit_materi')->cascadeOnDelete();
            $t->primary(['pertemuan_id', 'unit_materi_id']);
        });

        Schema::create('modul_ajar_kegiatan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pertemuan_id')->constrained('modul_ajar_pertemuan')->cascadeOnDelete();
            $t->unsignedSmallInteger('urutan');
            $t->string('jenis', 20);
            $t->string('tahap')->nullable();
            $t->string('pengalaman', 30)->nullable();
            $t->unsignedSmallInteger('menit');
            $t->json('isi');
            $t->boolean('disetujui')->default(false);
            $t->boolean('usang')->default(false);
            $t->timestamps();
        });

        Schema::create('modul_ajar_lampiran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('modul_ajar_id')->constrained('modul_ajar')->cascadeOnDelete();
            $t->string('jenis', 30);
            $t->string('judul');
            $t->longText('isi');
            $t->boolean('disetujui')->default(false);
            $t->timestamps();
        });

        Schema::create('pengesahan', function (Blueprint $t) {
            $t->id();
            $t->morphs('dokumen');
            $t->unsignedSmallInteger('versi');
            $t->string('kode_dokumen');
            $t->string('hash_isi', 64);
            $t->string('status', 20)->default('menunggu_ttd');
            $t->timestamp('dicetak_at')->nullable();
            $t->foreignId('dicetak_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->string('file_scan_path')->nullable();
            $t->date('tanggal_pengesahan')->nullable();
            $t->string('nama_pengesah')->nullable();
            $t->string('jabatan_pengesah')->nullable();
            $t->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('diunggah_at')->nullable();
            $t->text('catatan')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengesahan');
        Schema::dropIfExists('modul_ajar_lampiran');
        Schema::dropIfExists('modul_ajar_kegiatan');
        Schema::dropIfExists('modul_ajar_pertemuan_unit');
        Schema::dropIfExists('modul_ajar_pertemuan');
        Schema::dropIfExists('modul_ajar_unit_materi');
        Schema::dropIfExists('modul_ajar_tp');
        Schema::dropIfExists('modul_ajar');
        Schema::dropIfExists('dimensi_profil');
        Schema::dropIfExists('referensi');
        Schema::dropIfExists('modul_template');
        Schema::dropIfExists('model_pembelajaran');

        Schema::table('subjects', function (Blueprint $t) {
            if (Schema::hasColumn('subjects', 'kktp')) {
                $t->dropColumn('kktp');
            }
        });

        Schema::table('schools', function (Blueprint $t) {
            $cols = array_filter([
                'jenjang', 'kota_tanda_tangan', 'potensi_lokal',
                'lingkungan_belajar', 'sarana_digital', 'menit_per_jp', 'maks_jp_per_pertemuan',
            ], fn (string $c) => Schema::hasColumn('schools', $c));
            if ($cols !== []) {
                $t->dropColumn($cols);
            }
        });
    }
};
