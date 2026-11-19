<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('document_exports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('module'); // siswa, hasil_ujian, rekap_nilai, analisis_soal
            $table->string('format'); // xlsx, docx, pdf
            $table->json('filters')->nullable(); // export filters applied
            $table->string('file_path')->nullable(); // stored file path
            $table->string('status')->default('pending'); // pending, processing, completed, failed
            $table->timestamps();

            $table->index('module');
            $table->index('format');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_exports');
    }
};
