<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Memperkuat keterkaitan Sebaran Materi dengan Tujuan Pembelajaran.
 *
 * - `sebaran_materi.meta` menyimpan hasil kalibrasi (JP ATP vs JP sebaran,
 *   cakupan TP, penanda salinan) agar dapat ditampilkan dan diaudit.
 * - `sebaran_materi_tp` menyimpan tautan per unit ke baris TP. FK nullable +
 *   nullOnDelete: saat TP dihapus, tautan tetap ada sebagai snapshot dan
 *   dihitung sebagai "stale", bukan hilang diam-diam.
 * - `sebaran_materi_versi` menyimpan snapshot sebelum regenerate/pulihkan
 *   supaya dokumen resmi tidak pernah ditimpa tanpa jejak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sebaran_materi', function (Blueprint $t) {
            if (! Schema::hasColumn('sebaran_materi', 'meta')) {
                $t->json('meta')->nullable()->after('materi_units');
            }
        });

        if (! Schema::hasTable('sebaran_materi_tp')) {
            Schema::create('sebaran_materi_tp', function (Blueprint $t) {
                $t->id();
                $t->foreignId('sebaran_id')->constrained('sebaran_materi')->cascadeOnDelete();
                $t->unsignedSmallInteger('unit_index')->default(0);
                // Null = TP sumber sudah dihapus / di luar scope; snapshot teks tetap disimpan.
                $t->foreignId('tujuan_pembelajaran_id')->nullable()
                    ->constrained('tujuan_pembelajaran')->nullOnDelete();
                $t->string('kode_snapshot', 50)->nullable();
                $t->text('deskripsi_snapshot')->nullable();
                $t->timestamps();

                $t->index(['sebaran_id', 'unit_index'], 'sebaran_tp_unit_idx');
                $t->index('tujuan_pembelajaran_id', 'sebaran_tp_tujuan_idx');
            });
        }

        if (! Schema::hasTable('sebaran_materi_versi')) {
            Schema::create('sebaran_materi_versi', function (Blueprint $t) {
                $t->id();
                $t->foreignId('sebaran_id')->constrained('sebaran_materi')->cascadeOnDelete();
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('nama_dokumen');
                $t->json('rpe_data')->nullable();
                $t->json('materi_units')->nullable();
                $t->json('meta')->nullable();
                $t->string('alasan', 50)->nullable();
                $t->timestamps();

                $t->index(['sebaran_id', 'id'], 'sebaran_versi_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sebaran_materi_versi');
        Schema::dropIfExists('sebaran_materi_tp');

        Schema::table('sebaran_materi', function (Blueprint $t) {
            if (Schema::hasColumn('sebaran_materi', 'meta')) {
                $t->dropColumn('meta');
            }
        });
    }
};
