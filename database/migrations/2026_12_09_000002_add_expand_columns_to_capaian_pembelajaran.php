<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->foreignId('elemen_id')->nullable()->after('cp_id')
                ->constrained('cp_elemen')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('capaian_pembelajaran', function (Blueprint $table) {
            $table->dropForeign(['elemen_id']);
            $table->dropColumn('elemen_id');
        });
    }
};