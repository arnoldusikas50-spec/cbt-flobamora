<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Status review TP: 'draft' (hasil AI / belum disetujui guru) → 'approved'
 * (disetujui). Default 'approved' agar seluruh baris existing tidak berubah
 * perilaku; hanya TP baru yang eksplisit dikirim status draft.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->string('status', 10)->default('approved')->after('jp');
        });
    }

    public function down(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
