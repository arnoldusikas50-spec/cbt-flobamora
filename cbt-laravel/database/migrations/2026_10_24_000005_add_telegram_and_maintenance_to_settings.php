<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Port dari CI4 migration AddMaintenanceSetting + kolom Telegram.
 *
 * Menambah ke tabel `app_settings`:
 *   - telegram_bot_token, telegram_chat_id  (integrasi notifikasi Telegram)
 *   - maintenance_aktif, maintenance_pesan, maintenance_sampai  (mode pemeliharaan)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            // Integrasi Telegram (FR-G11 / port TelegramService)
            $table->string('telegram_bot_token', 255)->nullable()->after('signature');
            $table->string('telegram_chat_id', 255)->nullable()->after('telegram_bot_token');

            // Mode pemeliharaan (port MaintenanceService / MaintenanceFilter)
            $table->boolean('maintenance_aktif')->default(false)->after('telegram_chat_id');
            $table->text('maintenance_pesan')->nullable()->after('maintenance_aktif');
            $table->dateTime('maintenance_sampai')->nullable()->after('maintenance_pesan');
        });
    }

    public function down(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->dropColumn([
                'telegram_bot_token',
                'telegram_chat_id',
                'maintenance_aktif',
                'maintenance_pesan',
                'maintenance_sampai',
            ]);
        });
    }
};
