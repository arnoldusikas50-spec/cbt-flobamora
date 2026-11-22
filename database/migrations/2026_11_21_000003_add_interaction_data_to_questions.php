<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tipe butir interaktif AKM/STEM: hotspot (klik pada gambar) dan number line.
 * interaction_type: null|'hotspot'|'numberline'
 * interaction_data: konfigurasi (image_url, regions, correct region; atau number line range, correct value, tolerance).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('questions', 'interaction_type')) {
            return;
        }

        Schema::table('questions', function (Blueprint $table) {
            $table->string('interaction_type', 30)->nullable()->after('simulation_url');
            $table->json('interaction_data')->nullable()->after('interaction_type');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['interaction_type', 'interaction_data']);
        });
    }
};
