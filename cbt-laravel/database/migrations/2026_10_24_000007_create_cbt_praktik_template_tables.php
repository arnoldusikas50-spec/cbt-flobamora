<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cbt_praktik_template_rubrik')) {
            Schema::create('cbt_praktik_template_rubrik', function (Blueprint $table) {
                $table->id();
                $table->string('nama_template', 255);
                $table->text('deskripsi')->nullable();
                $table->string('jenis_praktik', 50)->default('semua');
                $table->foreignId('mapel_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_public')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cbt_praktik_template_rubrik_item')) {
            Schema::create('cbt_praktik_template_rubrik_item', function (Blueprint $table) {
                $table->id();
                $table->foreignId('template_id')->constrained('cbt_praktik_template_rubrik')->cascadeOnDelete();
                $table->string('kode_kriteria', 50)->nullable();
                $table->string('nama_kriteria', 255);
                $table->text('deskripsi')->nullable();
                $table->decimal('bobot_persen', 5, 2)->default(0);
                $table->string('tipe_penilaian', 50)->default('manual');
                $table->unsignedInteger('urutan')->default(0);
                $table->longText('level_detail')->nullable(); // JSON levels
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cbt_praktik_template_rubrik_item');
        Schema::dropIfExists('cbt_praktik_template_rubrik');
    }
};
