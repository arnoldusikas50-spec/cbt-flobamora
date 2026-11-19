<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->enum('role', ['admin', 'guru', 'panitia', 'pengawas', 'siswa'])->default('siswa')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->string('current_session_id')->nullable()->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('current_session_id');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'role',
                'is_active',
                'current_session_id',
                'last_login_at',
                'last_login_ip',
            ]);
        });
    }
};
