<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Metadata psikometrik empiris per butir soal — standar bank soal asesmen nasional.
 *
 * Nilai ini dihitung dari pelaksanaan ujian (ItemAnalysisService) dan disimpan
 * agar bank soal membawa parameter kalibrasi (TK, DB, point-biserial) yang dapat
 * dipakai untuk pemilihan butir, perakitan tes adaptif, dan pelaporan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('questions', 'facility_index')) {
            return;
        }

        Schema::table('questions', function (Blueprint $table) {
            $table->decimal('facility_index', 6, 4)->nullable()->after('bloom_level');
            $table->decimal('discrimination_index', 6, 4)->nullable()->after('facility_index');
            $table->decimal('point_biserial', 6, 4)->nullable()->after('discrimination_index');
            $table->decimal('rasch_difficulty', 8, 4)->nullable()->after('point_biserial');
            $table->timestamp('last_analyzed_at')->nullable()->after('rasch_difficulty');
            $table->foreignId('analysis_schedule_id')->nullable()->after('last_analyzed_at')
                ->constrained('exam_schedules')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropForeign(['analysis_schedule_id']);
            $table->dropColumn([
                'facility_index', 'discrimination_index', 'point_biserial',
                'rasch_difficulty', 'last_analyzed_at', 'analysis_schedule_id',
            ]);
        });
    }
};
