<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel capaian pembelajaran (Capaian Pembelajaran / CP)
 * untuk pemetaan butir soal terhadap tujuan belajar (FR-QB-06).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capaian_pembelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique(); // mis. CP-001
            $table->text('deskripsi');
            $table->string('tingkat', 50)->nullable(); // mis. C1-C6, atau tingkat pendidikan
            $table->foreignId('mapel_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->timestamps();

            $table->index(['mapel_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capaian_pembelajaran');
    }
};
