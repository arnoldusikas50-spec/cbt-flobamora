<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Berapa butir soal yang dihasilkan satu pemanggilan AI. Berguna untuk memisahkan
 * panggilan yang berhasil dari segi proses dengan panggilan yang benar-benar berisi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ai_generation_logs', 'item_count')) {
            return;
        }

        Schema::table('ai_generation_logs', function (Blueprint $table) {
            $table->unsignedInteger('item_count')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('ai_generation_logs', 'item_count')) {
            return;
        }

        Schema::table('ai_generation_logs', function (Blueprint $table) {
            $table->dropColumn('item_count');
        });
    }
};
