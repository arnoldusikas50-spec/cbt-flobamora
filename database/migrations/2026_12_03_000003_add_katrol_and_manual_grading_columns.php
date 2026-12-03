<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_answers', function (Blueprint $table) {
            // Koreksi manual guru (isian singkat / uraian) adalah sumber kebenaran:
            // penyekoran otomatis saat hitung ulang tidak boleh menimpanya.
            $table->boolean('manually_graded')->default(false)->after('is_doubtful');
            $table->foreignId('graded_by')->nullable()->after('manually_graded')->constrained('users')->nullOnDelete();
            $table->dateTime('graded_at')->nullable()->after('graded_by');
        });

        Schema::table('exam_results', function (Blueprint $table) {
            // Katrol nilai: nilai akhir = nilai dasar (raw_score) + poin katrol,
            // dijepit 0–100. raw_score tetap nilai asli hasil penyekoran.
            $table->decimal('katrol_points', 5, 2)->default(0.00)->after('final_score');
            $table->string('katrol_note', 255)->nullable()->after('katrol_points');
            $table->foreignId('katrol_by')->nullable()->after('katrol_note')->constrained('users')->nullOnDelete();
            $table->dateTime('katrol_at')->nullable()->after('katrol_by');
        });
    }

    public function down(): void
    {
        Schema::table('exam_answers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('graded_by');
            $table->dropColumn(['manually_graded', 'graded_at']);
        });

        Schema::table('exam_results', function (Blueprint $table) {
            $table->dropConstrainedForeignId('katrol_by');
            $table->dropColumn(['katrol_points', 'katrol_note', 'katrol_at']);
        });
    }
};
