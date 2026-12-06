<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sebaran_materi', function (Blueprint $t) {
            $t->id();
            $t->string('kode_sebaran', 40)->unique();
            $t->string('nama_dokumen');
            $t->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $t->unsignedBigInteger('academic_year_id')->default(0);
            $t->unsignedBigInteger('academic_semester_id')->default(0);
            $t->string('fase', 5)->default('E');
            $t->string('tingkat', 20)->default('10');
            $t->unsignedTinyInteger('jp_per_minggu')->default(4);
            $t->unsignedTinyInteger('total_minggu_semester')->default(18);
            $t->unsignedTinyInteger('minggu_tidak_efektif')->default(2);
            $t->unsignedTinyInteger('minggu_efektif')->default(16);
            $t->unsignedSmallInteger('jp_total')->default(72);
            $t->unsignedSmallInteger('jp_tidak_efektif')->default(8);
            $t->unsignedSmallInteger('jp_efektif')->default(64);
            $t->json('rpe_data')->nullable();
            $t->json('materi_units')->nullable();
            $t->string('status', 20)->default('draft');
            $t->boolean('ai_generated')->default(false);
            $t->timestamps();

            $t->index(['teacher_id', 'subject_id', 'academic_year_id', 'academic_semester_id'], 'sebaran_scope_idx');
        });

        Schema::table('modul_ajar', function (Blueprint $t) {
            if (! Schema::hasColumn('modul_ajar', 'sebaran_id')) {
                $t->foreignId('sebaran_id')->nullable()->after('id')->constrained('sebaran_materi')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('modul_ajar', function (Blueprint $t) {
            if (Schema::hasColumn('modul_ajar', 'sebaran_id')) {
                $t->dropConstrainedForeignId('sebaran_id');
            }
        });

        Schema::dropIfExists('sebaran_materi');
    }
};
