<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_banks', function (Blueprint $table) {
            if (!Schema::hasColumn('question_banks', 'kkm')) {
                $table->unsignedInteger('kkm')->default(75)->after('weight_pg');
            }
            if (!Schema::hasColumn('question_banks', 'exam_type_id')) {
                $table->foreignId('exam_type_id')->nullable()->after('academic_semester_id')->constrained('exam_types')->nullOnDelete();
            }
            if (!Schema::hasColumn('question_banks', 'subtes_code')) {
                $table->string('subtes_code', 50)->default('GENERAL')->after('level');
            }
            if (!Schema::hasColumn('question_banks', 'soal_agama')) {
                $table->string('soal_agama', 50)->nullable()->after('subtes_code');
            }
            if (!Schema::hasColumn('question_banks', 'kartu_soal_id')) {
                $table->foreignId('kartu_soal_id')->nullable()->after('teacher_id')->constrained('cbt_kartu_soal')->nullOnDelete();
            }
            if (!Schema::hasColumn('question_banks', 'status_soal')) {
                $table->tinyInteger('status_soal')->default(0)->after('is_active'); // 0=belum selesai, 1=sudah selesai
            }
            if (!Schema::hasColumn('question_banks', 'quota_config')) {
                $table->json('quota_config')->nullable()->after('options_count');
            }
        });

        Schema::table('questions', function (Blueprint $table) {
            if (!Schema::hasColumn('questions', 'audio_file')) {
                $table->string('audio_file')->nullable()->after('content');
            }
            if (!Schema::hasColumn('questions', 'difficulty')) {
                $table->unsignedTinyInteger('difficulty')->default(2)->after('bloom_level'); // 1=mudah, 2=sedang, 3=sulit
            }
            if (!Schema::hasColumn('questions', 'soal_hash')) {
                $table->string('soal_hash', 64)->nullable()->after('sync_uuid');
            }
        });
    }

    public function down(): void
    {
        Schema::table('question_banks', function (Blueprint $table) {
            $table->dropForeign(['kartu_soal_id']);
            $table->dropForeign(['exam_type_id']);
            $table->dropColumn([
                'kkm',
                'exam_type_id',
                'subtes_code',
                'soal_agama',
                'kartu_soal_id',
                'status_soal',
                'quota_config',
            ]);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn([
                'audio_file',
                'difficulty',
                'soal_hash',
            ]);
        });
    }
};
