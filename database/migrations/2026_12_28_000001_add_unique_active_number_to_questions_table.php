<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            if (! Schema::hasColumn('questions', 'active_number')) {
                Schema::table('questions', function (Blueprint $table) {
                    $table->unsignedInteger('active_number')
                        ->nullable()
                        ->virtualAs('IF(deleted_at IS NULL, number, NULL)')
                        ->after('number');
                });
            }

            Schema::table('questions', function (Blueprint $table) {
                $table->unique(['question_bank_id', 'active_number'], 'questions_bank_active_number_unique');
            });
        } elseif ($driver === 'sqlite') {
            DB::statement(
                'CREATE UNIQUE INDEX IF NOT EXISTS questions_bank_active_number_unique ON questions (question_bank_id, number) WHERE deleted_at IS NULL'
            );
        } elseif ($driver === 'pgsql') {
            DB::statement(
                'CREATE UNIQUE INDEX IF NOT EXISTS questions_bank_active_number_unique ON questions (question_bank_id, number) WHERE deleted_at IS NULL'
            );
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            Schema::table('questions', function (Blueprint $table) {
                $table->dropUnique('questions_bank_active_number_unique');
                if (Schema::hasColumn('questions', 'active_number')) {
                    $table->dropColumn('active_number');
                }
            });
        } else {
            DB::statement('DROP INDEX IF EXISTS questions_bank_active_number_unique');
        }
    }
};
