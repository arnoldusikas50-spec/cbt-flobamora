<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parameter IRT 2PL/3PL + standar error per butir — kalibrasi bank soal level
 * psikometri asesmen nasional.
 *
 * - irt_model: '2pl' atau '3pl'; null/default tetap Rasch (rasch_difficulty).
 * - a_param: diskriminasi (slope). b_param: kesukaran logit (b di IRT).
 * - c_param: tebakan (hanya 3PL).
 * - a_se/b_se/c_se: standar error per parameternya (dari Fisher info).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('questions', 'irt_model')) {
            Schema::table('questions', function (Blueprint $table) {
                $table->string('irt_model', 3)->nullable()->after('rasch_difficulty');
                $table->decimal('a_param', 8, 4)->nullable()->after('irt_model');
                $table->decimal('b_param', 8, 4)->nullable()->after('a_param');
                $table->decimal('c_param', 8, 4)->nullable()->after('b_param');
                $table->decimal('a_se', 8, 4)->nullable()->after('c_param');
                $table->decimal('b_se', 8, 4)->nullable()->after('a_se');
                $table->decimal('c_se', 8, 4)->nullable()->after('b_se');
                $table->index(['irt_model', 'a_param'], 'questions_irt_model_a_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex('questions_irt_model_a_idx');
            $table->dropColumn(['irt_model', 'a_param', 'b_param', 'c_param', 'a_se', 'b_se', 'c_se']);
        });
    }
};
