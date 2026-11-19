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
        if (! Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->id();
                $table->string('app_name')->default('Sumatif Akhir Semester (SAS)');
                $table->string('school_code', 20)->nullable();
                $table->string('school_name', 150)->default('SMK/SMA Negeri');
                $table->string('npsn', 20)->nullable();
                $table->string('nss', 30)->nullable();
                $table->string('jenjang', 20)->nullable()->default('SMA');
                $table->string('headmaster_name', 100)->nullable();
                $table->string('headmaster_nip', 40)->nullable();
                $table->string('proctor_name', 100)->nullable();
                $table->string('proctor_nip', 40)->nullable();
                $table->text('address')->nullable();
                $table->string('village', 100)->nullable();
                $table->string('district', 100)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('province', 100)->nullable();
                $table->string('postal_code', 15)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('email', 100)->nullable();
                $table->string('website', 150)->nullable();
                $table->string('logo_right')->nullable();
                $table->string('logo_left')->nullable();
                $table->string('school_header')->nullable();
                $table->string('stamp')->nullable();
                $table->string('signature')->nullable();
                $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
                $table->foreignId('academic_semester_id')->nullable()->constrained('academic_semesters')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dapodik_settings')) {
            Schema::create('dapodik_settings', function (Blueprint $table) {
                $table->id();
                $table->string('server_url')->default('http://localhost:5774');
                $table->string('npsn', 20)->nullable();
                $table->string('secret_token')->nullable();
                $table->string('semester_id', 15)->default('20251');
                $table->boolean('auto_sync')->default(false);
                $table->boolean('is_active')->default(false);
                $table->timestamp('last_sync_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dapodik_logs')) {
            Schema::create('dapodik_logs', function (Blueprint $table) {
                $table->id();
                $table->string('entity', 30)->default('all');
                $table->string('method', 30)->default('api');
                $table->string('status', 30)->default('sukses');
                $table->integer('processed_count')->default(0);
                $table->integer('added_count')->default(0);
                $table->integer('updated_count')->default(0);
                $table->text('note')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dapodik_logs');
        Schema::dropIfExists('dapodik_settings');
        Schema::dropIfExists('app_settings');
    }
};
