<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel fitur Pengumuman (port dari tabel legacy CI4: post, komentar, balasan,
 * post_likes) yang belum pernah dimigrasikan ke skema Laravel.
 *
 * Audience (kolom `audience`) menyimpan daftar tujuan pengumuman, diisi dari
 * form multi-select "Kepada": 'guru', 'siswa', dan/atau id rombel (classrooms).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->json('audience')->nullable(); // ['guru','siswa','<classroom_id>']
            $table->timestamps();

            $table->index('created_at');
        });

        Schema::create('announcement_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('announcement_comments')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['announcement_id', 'parent_id']);
        });

        Schema::create('announcement_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
            $table->foreignId('comment_id')->nullable()->constrained('announcement_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            // comment_id NULL = like pada pengumuman (bukan komentar).
            $table->unique(['announcement_id', 'comment_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_likes');
        Schema::dropIfExists('announcement_comments');
        Schema::dropIfExists('announcements');
    }
};
