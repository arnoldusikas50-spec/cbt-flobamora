<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('app_settings', 'gemini_api_key')) {
                $table->text('gemini_api_key')->nullable()->after('telegram_chat_id');
            }
            if (! Schema::hasColumn('app_settings', 'gemini_model')) {
                $table->string('gemini_model', 80)->nullable()->after('gemini_api_key');
            }
        });
    }

    public function down(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('app_settings', 'gemini_api_key') ? 'gemini_api_key' : null,
                Schema::hasColumn('app_settings', 'gemini_model') ? 'gemini_model' : null,
            ]));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
