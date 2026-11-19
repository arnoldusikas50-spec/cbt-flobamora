<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cbt_kartu_soal', function (Blueprint $table) {
            if (! Schema::hasColumn('cbt_kartu_soal', 'subject_id')) {
                $table->foreignId('subject_id')->nullable()->after('deskripsi')->constrained('subjects')->nullOnDelete();
            }
            if (! Schema::hasColumn('cbt_kartu_soal', 'teacher_id')) {
                $table->foreignId('teacher_id')->nullable()->after('subject_id')->constrained('teachers')->nullOnDelete();
            }
            if (! Schema::hasColumn('cbt_kartu_soal', 'level')) {
                $table->string('level', 20)->nullable()->after('teacher_id');
            }
            if (! Schema::hasColumn('cbt_kartu_soal', 'academic_year_id')) {
                $table->foreignId('academic_year_id')->nullable()->after('level')->constrained('academic_years')->nullOnDelete();
            }
            if (! Schema::hasColumn('cbt_kartu_soal', 'academic_semester_id')) {
                $table->foreignId('academic_semester_id')->nullable()->after('academic_year_id')->constrained('academic_semesters')->nullOnDelete();
            }
            if (! Schema::hasColumn('cbt_kartu_soal', 'exam_type_id')) {
                $table->foreignId('exam_type_id')->nullable()->after('academic_semester_id')->constrained('exam_types')->nullOnDelete();
            }
            if (! Schema::hasColumn('cbt_kartu_soal', 'approval_note')) {
                $table->text('approval_note')->nullable()->after('approved_at');
            }
        });

        Schema::table('cbt_kartu_soal_item', function (Blueprint $table) {
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'question_type')) {
                $table->string('question_type', 20)->nullable()->after('soal_id');
            }
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'tujuan_pembelajaran_id')) {
                $table->foreignId('tujuan_pembelajaran_id')->nullable()->after('question_type')->constrained('capaian_pembelajaran')->nullOnDelete();
            }
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'materi')) {
                $table->string('materi')->nullable()->after('tujuan_pembelajaran_id');
            }
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'indikator_soal')) {
                $table->text('indikator_soal')->nullable()->after('materi');
            }
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'level_kognitif')) {
                $table->string('level_kognitif', 20)->nullable()->after('indikator_soal');
            }
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'tingkat_kesulitan')) {
                $table->unsignedTinyInteger('tingkat_kesulitan')->nullable()->after('level_kognitif');
            }
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'estimated_minutes')) {
                $table->unsignedInteger('estimated_minutes')->nullable()->after('tingkat_kesulitan');
            }
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'catatan')) {
                $table->text('catatan')->nullable()->after('estimated_minutes');
            }
        });

        Schema::table('questions', function (Blueprint $table) {
            if (! Schema::hasColumn('questions', 'tujuan_pembelajaran_id')) {
                $table->foreignId('tujuan_pembelajaran_id')->nullable()->after('competency_target')->constrained('capaian_pembelajaran')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            if (Schema::hasColumn('questions', 'tujuan_pembelajaran_id')) {
                $table->dropForeign(['tujuan_pembelajaran_id']);
                $table->dropColumn('tujuan_pembelajaran_id');
            }
        });

        Schema::table('cbt_kartu_soal_item', function (Blueprint $table) {
            if (Schema::hasColumn('cbt_kartu_soal_item', 'tujuan_pembelajaran_id')) {
                $table->dropForeign(['tujuan_pembelajaran_id']);
            }

            $columns = array_values(array_filter([
                Schema::hasColumn('cbt_kartu_soal_item', 'question_type') ? 'question_type' : null,
                Schema::hasColumn('cbt_kartu_soal_item', 'tujuan_pembelajaran_id') ? 'tujuan_pembelajaran_id' : null,
                Schema::hasColumn('cbt_kartu_soal_item', 'materi') ? 'materi' : null,
                Schema::hasColumn('cbt_kartu_soal_item', 'indikator_soal') ? 'indikator_soal' : null,
                Schema::hasColumn('cbt_kartu_soal_item', 'level_kognitif') ? 'level_kognitif' : null,
                Schema::hasColumn('cbt_kartu_soal_item', 'tingkat_kesulitan') ? 'tingkat_kesulitan' : null,
                Schema::hasColumn('cbt_kartu_soal_item', 'estimated_minutes') ? 'estimated_minutes' : null,
                Schema::hasColumn('cbt_kartu_soal_item', 'catatan') ? 'catatan' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('cbt_kartu_soal', function (Blueprint $table) {
            foreach (['subject_id', 'teacher_id', 'academic_year_id', 'academic_semester_id', 'exam_type_id'] as $foreignKey) {
                if (Schema::hasColumn('cbt_kartu_soal', $foreignKey)) {
                    $table->dropForeign([$foreignKey]);
                }
            }

            $columns = array_values(array_filter([
                Schema::hasColumn('cbt_kartu_soal', 'subject_id') ? 'subject_id' : null,
                Schema::hasColumn('cbt_kartu_soal', 'teacher_id') ? 'teacher_id' : null,
                Schema::hasColumn('cbt_kartu_soal', 'level') ? 'level' : null,
                Schema::hasColumn('cbt_kartu_soal', 'academic_year_id') ? 'academic_year_id' : null,
                Schema::hasColumn('cbt_kartu_soal', 'academic_semester_id') ? 'academic_semester_id' : null,
                Schema::hasColumn('cbt_kartu_soal', 'exam_type_id') ? 'exam_type_id' : null,
                Schema::hasColumn('cbt_kartu_soal', 'approval_note') ? 'approval_note' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
