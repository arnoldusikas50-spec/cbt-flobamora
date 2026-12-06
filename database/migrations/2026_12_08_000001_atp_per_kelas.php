<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ATP (Alur Tujuan Pembelajaran) kini dimodelkan per kelas: alokasi semester
 * disimpan terpisah dari semester asal TP, dan setiap versi ATP membawa
 * identitas tingkat kelasnya.
 *
 * - `capaian_pembelajaran.atp_semester_id`: semester Ganjil/Genap hasil ATP.
 *   `academic_semester_id` tetap semester asal/pembuatan TP dan tidak lagi
 *   ditimpa saat ATP diterapkan.
 * - `atp_versi.tingkat`: tingkat kelas pemilik versi (NULL = ATP berbasis
 *   fase untuk TP tanpa tingkat, atau versi lama sebelum scope per kelas).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->unsignedBigInteger('atp_semester_id')->nullable()->after('academic_semester_id')->index();
        });

        Schema::table('atp_versi', function (Blueprint $table) {
            $table->string('tingkat', 10)->nullable()->after('fase')->index();
        });
    }

    public function down(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->dropIndex(['atp_semester_id']);
            $table->dropColumn('atp_semester_id');
        });

        Schema::table('atp_versi', function (Blueprint $table) {
            $table->dropIndex(['tingkat']);
            $table->dropColumn('tingkat');
        });
    }
};
