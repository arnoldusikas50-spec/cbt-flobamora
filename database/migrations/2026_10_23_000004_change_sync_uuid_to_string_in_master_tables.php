<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('majors', function (Blueprint $table) {
            $table->string('sync_uuid', 64)->nullable()->change();
        });

        Schema::table('classrooms', function (Blueprint $table) {
            $table->string('sync_uuid', 64)->nullable()->change();
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->string('sync_uuid', 64)->nullable()->change();
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->string('sync_uuid', 64)->nullable()->change();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('sync_uuid', 64)->nullable()->change();
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->string('sync_uuid', 64)->nullable()->change();
        });
    }

    public function down(): void
    {
        // No-op rollback
    }
};
