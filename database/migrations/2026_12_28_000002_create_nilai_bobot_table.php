<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nilai_bobot')) {
            return;
        }

        Schema::create('nilai_bobot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->unsignedBigInteger('academic_year_id')->default(0);
            $table->unsignedBigInteger('academic_semester_id')->default(0);

            $table->unsignedTinyInteger('bobot_proses')->default(40);
            $table->unsignedTinyInteger('bobot_sts')->default(20);
            $table->unsignedTinyInteger('bobot_sas')->default(20);
            $table->unsignedTinyInteger('bobot_praktik')->default(20);

            $table->timestamps();

            $table->unique(
                ['subject_id', 'classroom_id', 'academic_year_id', 'academic_semester_id'],
                'nilai_bobot_kunci_unik'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_bobot');
    }
};
