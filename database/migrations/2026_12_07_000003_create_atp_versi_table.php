<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat versi ATP yang diterapkan. ATP aktif tetap termaterialisasi pada
 * kolom urutan/jp/semester TP; tabel ini menyimpan dokumen versinya agar
 * penerapan ulang tidak menghapus jejak versi sebelumnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atp_versi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->string('nama', 150)->nullable();
            $table->string('status', 15)->default('applied');
            $table->string('fase', 5)->nullable();
            $table->unsignedSmallInteger('total_jp')->default(0);
            $table->json('alur');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['teacher_id', 'subject_id', 'created_at'], 'atp_versi_scope_index');
            $table->index(['teacher_id', 'subject_id', 'status'], 'atp_versi_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atp_versi');
    }
};
