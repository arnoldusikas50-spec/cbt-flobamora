<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dukungan item set (stimulus majemuk) — format butir AKM/asesmen nasional.
 *
 * Satu butir "induk" dapat membawa stimulus bersama (teks/tabel/grafik) dan
 * beberapa butir "anak" yang merujuk kepadanya lewat parent_id. Butir anak
 * memakai tipe soal yang ada (pg, pgk, isian, esai, ...); stimulus induk
 * ditampilkan sekali untuk seluruh kelompok.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('questions', 'stimulus')) {
            return;
        }

        Schema::table('questions', function (Blueprint $table) {
            $table->longText('stimulus')->nullable()->after('content');
            $table->foreignId('parent_id')->nullable()->after('question_bank_id')
                ->constrained('questions')->nullOnDelete();
            $table->unsignedInteger('display_order')->default(0)->after('number');

            $table->index(['question_bank_id', 'parent_id', 'display_order'], 'questions_bank_parent_order_idx');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex('questions_bank_parent_order_idx');
            $table->dropForeign(['parent_id']);
            $table->dropColumn(['stimulus', 'parent_id', 'display_order']);
        });
    }
};
