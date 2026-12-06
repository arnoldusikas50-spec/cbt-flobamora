<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cp_elemen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capaian_pembelajaran_id')
                ->constrained('capaian_pembelajaran')
                ->cascadeOnDelete();
            $table->string('nama', 100);
            $table->longText('teks')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->unique(['capaian_pembelajaran_id', 'nama'], 'cp_elemen_cp_nama_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cp_elemen');
    }
};