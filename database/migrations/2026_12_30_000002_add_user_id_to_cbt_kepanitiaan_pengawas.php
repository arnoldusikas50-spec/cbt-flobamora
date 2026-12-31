<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cbt_kepanitiaan_pengawas', function (Blueprint $table) {
            if (! Schema::hasColumn('cbt_kepanitiaan_pengawas', 'user_id')) {
                $table->foreignId('user_id')
                    ->nullable()
                    ->after('teacher_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('cbt_kepanitiaan_pengawas', function (Blueprint $table) {
            if (Schema::hasColumn('cbt_kepanitiaan_pengawas', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
        });
    }
};
