<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mode ujian aman (lockdown) — integritas asesmen nasional (ANBK).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('exam_schedules', 'lockdown_browser')) {
            return;
        }

        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->boolean('lockdown_browser')->default(true)->after('monitor_pelanggaran');
            $table->boolean('disable_copy_paste')->default(true)->after('lockdown_browser');
            $table->boolean('require_fullscreen')->default(true)->after('disable_copy_paste');
        });
    }

    public function down(): void
    {
        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->dropColumn(['lockdown_browser', 'disable_copy_paste', 'require_fullscreen']);
        });
    }
};
