<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Metadata persetujuan TP: siapa yang menyetujui dan kapan. Status approved
 * tanpa jejak penyetuju tidak dapat diaudit, apalagi bila disetujui sendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->foreignId('disetujui_oleh')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_at')->nullable()->after('disetujui_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->dropForeign(['disetujui_oleh']);
            $table->dropColumn(['disetujui_oleh', 'disetujui_at']);
        });
    }
};
