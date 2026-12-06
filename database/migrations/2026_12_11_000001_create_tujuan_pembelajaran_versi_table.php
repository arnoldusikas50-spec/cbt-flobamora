<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5 (versi & approval) langkah 1 — tabel snapshot versi TP.
 *
 * `tujuan_pembelajaran_id` TANPA FK: riwayat harus tahan terhadap penghapusan
 * TP (batch timpa DELETE+CREATE, hapus massal). `hash` dipakai dedup konten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tujuan_pembelajaran_versi', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tujuan_pembelajaran_id')->index();
            $t->unsignedSmallInteger('versi');
            $t->json('snapshot');
            $t->char('hash', 64)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('alasan', 200)->nullable();
            $t->boolean('arsip')->default(false);
            $t->timestamps();

            $t->unique(['tujuan_pembelajaran_id', 'versi'], 'tp_versi_unik');
            $t->index(['tujuan_pembelajaran_id', 'hash'], 'tp_versi_hash_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tujuan_pembelajaran_versi');
    }
};
