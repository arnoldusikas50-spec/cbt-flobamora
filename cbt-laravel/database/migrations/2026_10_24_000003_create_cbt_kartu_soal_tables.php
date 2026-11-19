<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kartu soal / kisi-kisi (FR-QB-07).
 *
 * Port dari CI4 cbt_kartu_soal, cbt_kartu_soal_item, cbt_kartu_soal_audit.
 * Menyimpan paket soal (kisi-kisi) dengan alur persetujuan (draft → submit → approve/revisi)
 * dan audit trail perubahan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbt_kartu_soal', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->nullable()->index();
            $table->string('judul', 150);
            $table->text('deskripsi')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['draft', 'submitted', 'approved', 'revision', 'rejected'])->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('cbt_kartu_soal_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kartu_soal_id')->constrained('cbt_kartu_soal')->cascadeOnDelete();
            $table->foreignId('bank_id')->constrained('question_banks')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('questions')->cascadeOnDelete();
            $table->unsignedInteger('nomor')->default(1);
            $table->timestamps();

            $table->unique(['kartu_soal_id', 'bank_id', 'soal_id']);
            $table->index(['kartu_soal_id', 'nomor']);
        });

        Schema::create('cbt_kartu_soal_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kartu_soal_id')->nullable()->constrained('cbt_kartu_soal')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 50);
            $table->text('detail')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('waktu')->useCurrent();

            $table->index(['kartu_soal_id', 'waktu']);
            $table->index(['user_id', 'waktu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbt_kartu_soal_audit');
        Schema::dropIfExists('cbt_kartu_soal_item');
        Schema::dropIfExists('cbt_kartu_soal');
    }
};
