<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_banks', function (Blueprint $table) {
            if (! Schema::hasColumn('question_banks', 'kategori_bank')) {
                $table->string('kategori_bank', 30)->default('reguler')->after('subtes_code')->index();
            }
        });

        Schema::table('questions', function (Blueprint $table) {
            if (! Schema::hasColumn('questions', 'dimensi_survei')) {
                $table->string('dimensi_survei', 60)->nullable()->after('competency_target')->index();
            }
            if (! Schema::hasColumn('questions', 'arah_pernyataan')) {
                $table->string('arah_pernyataan', 10)->nullable()->after('dimensi_survei');
            }
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('questions', 'dimensi_survei')) {
                $cols[] = 'dimensi_survei';
            }
            if (Schema::hasColumn('questions', 'arah_pernyataan')) {
                $cols[] = 'arah_pernyataan';
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('question_banks', function (Blueprint $table) {
            if (Schema::hasColumn('question_banks', 'kategori_bank')) {
                $table->dropColumn('kategori_bank');
            }
        });
    }
};
