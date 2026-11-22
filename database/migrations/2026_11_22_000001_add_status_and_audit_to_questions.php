<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Status butir (aktif/retired/draft) + audit trail perubahan butir soal.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('questions', 'status')) {
            Schema::table('questions', function (Blueprint $table) {
                $table->string('status', 20)->default('active')->after('tampilkan');
                $table->index(['question_bank_id', 'status'], 'questions_bank_status_idx');
            });
        }

        if (! Schema::hasTable('question_audits')) {
            Schema::create('question_audits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('question_id')->nullable()->constrained('questions')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('aksi', 50);
                $table->text('detail')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('waktu')->useCurrent();

                $table->index(['question_id', 'waktu']);
                $table->index(['user_id', 'waktu']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('question_audits');
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex('questions_bank_status_idx');
            $table->dropColumn('status');
        });
    }
};
