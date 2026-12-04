<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak pemanggilan AI (generate TP, KKTP, dsb.) agar hasil bisa diaudit:
 * prompt apa yang dikirim, respons mentah apa yang diterima, model & token.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_generation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('fitur', 50)->index();
            $table->longText('prompt')->nullable();
            $table->longText('system_instruction')->nullable();
            $table->longText('response')->nullable();
            $table->string('model', 100)->nullable();
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->unsignedInteger('total_tokens')->nullable();
            $table->string('status', 20)->default('success');
            $table->timestamps();

            $table->index(['fitur', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_generation_logs');
    }
};
