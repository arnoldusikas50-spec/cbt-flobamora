<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('short_name', 50)->nullable();
            $table->text('description')->nullable();
            $table->uuid('sync_uuid')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('classrooms', function (Blueprint $table) {
            $table->foreignId('major_id')->nullable()->after('level')->constrained('majors')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropForeign(['major_id']);
            $table->dropColumn('major_id');
        });

        Schema::dropIfExists('majors');
    }
};
