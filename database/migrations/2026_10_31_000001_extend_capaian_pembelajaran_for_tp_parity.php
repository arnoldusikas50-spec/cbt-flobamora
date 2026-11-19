<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paritas CI4 `e_tujuan_pembelajaran` (Controllers/Guru/Tujuan.php).
 *
 * Port ini memakai satu tabel untuk dua peran: baris tanpa `teacher_id` adalah master CP
 * yang dikelola admin (halaman Quality), sedangkan baris ber-`teacher_id` adalah Tujuan
 * Pembelajaran milik satu guru pada satu semester. CI4 memisahkan keduanya ke dua tabel;
 * di sini peran dibedakan lewat kepemilikan supaya relasi `tujuan_pembelajaran_id` pada
 * kartu soal, soal, dan ledger nilai tetap satu rujukan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->foreignId('teacher_id')->nullable()->after('id')->constrained('teachers')->nullOnDelete();
            $table->unsignedBigInteger('academic_year_id')->default(0)->after('teacher_id');
            $table->unsignedBigInteger('academic_semester_id')->default(0)->after('academic_year_id');
            $table->string('kode_cp', 30)->nullable()->after('kode');
            $table->string('elemen_cp', 100)->nullable()->after('kode_cp');
            $table->string('fase', 5)->nullable()->after('tingkat');
            $table->text('tp_sikap')->nullable()->after('deskripsi');
            $table->text('tp_keterampilan')->nullable()->after('tp_sikap');
            $table->string('level_kognitif', 5)->nullable()->after('tp_keterampilan');
            $table->string('materi_pokok', 255)->nullable()->after('level_kognitif');
            $table->text('kriteria_ketercapaian')->nullable()->after('materi_pokok');
            $table->boolean('is_active')->default(true)->after('kriteria_ketercapaian');
        });

        /*
         * Indeks unik global pada `kode` tidak bisa dipertahankan: CI4 memberi kode TP
         * bernomor per guru ("10.1", "10.2") sehingga dua guru di mapel dan semester yang sama
         * sah memakai kode yang identik. Uniknya diturunkan ke lingkup kepemilikan; baris master
         * (teacher_id null) tidak ikut terbentur karena MySQL/SQLite tidak menganggap NULL
         * sama — keunikan master tetap dijaga di layer validasi.
         */
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->dropUnique(['kode']);
        });

        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->unique(['teacher_id', 'academic_semester_id', 'mapel_id', 'kode'], 'capaian_pembelajaran_tp_kode_unik');
            $table->index(['teacher_id', 'mapel_id', 'academic_semester_id'], 'capaian_pembelajaran_tp_scope_index');
            $table->index('kode_cp', 'capaian_pembelajaran_kode_cp_index');
        });
    }

    public function down(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->dropUnique('capaian_pembelajaran_tp_kode_unik');
            $table->dropIndex('capaian_pembelajaran_tp_scope_index');
            $table->dropIndex('capaian_pembelajaran_kode_cp_index');
        });

        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
            $table->dropColumn([
                'teacher_id',
                'academic_year_id',
                'academic_semester_id',
                'kode_cp',
                'elemen_cp',
                'fase',
                'tp_sikap',
                'tp_keterampilan',
                'level_kognitif',
                'materi_pokok',
                'kriteria_ketercapaian',
                'is_active',
            ]);
            $table->unique(['kode']);
        });
    }
};
