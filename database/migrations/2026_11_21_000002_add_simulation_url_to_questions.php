<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dukungan simulasi interaktif (STEM) — embed PhET / virtual lab pada butir soal.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('questions', 'simulation_url')) {
            return;
        }

        Schema::table('questions', function (Blueprint $table) {
            $table->string('simulation_url', 500)->nullable()->after('stimulus');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn('simulation_url');
        });
    }
};
