<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak audit perubahan CP/TP. `capaian_pembelajaran_id` sengaja tanpa FK agar
 * baris audit tetap menyimpan id setelah TP dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capaian_pembelajaran_audit', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('capaian_pembelajaran_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 20);
            $table->json('perubahan')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('waktu')->useCurrent();

            $table->index(['capaian_pembelajaran_id', 'waktu']);
            $table->index(['user_id', 'waktu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capaian_pembelajaran_audit');
    }
};
