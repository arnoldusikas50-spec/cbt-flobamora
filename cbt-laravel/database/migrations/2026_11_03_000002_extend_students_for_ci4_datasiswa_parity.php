<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'nik')) {
                $table->string('nik', 30)->nullable()->after('nisn');
            }
            if (!Schema::hasColumn('students', 'religion')) {
                $table->string('religion', 30)->nullable()->after('gender');
            }
            if (!Schema::hasColumn('students', 'address')) {
                $table->text('address')->nullable()->after('birth_date');
            }
            if (!Schema::hasColumn('students', 'rt')) {
                $table->string('rt', 10)->nullable()->after('address');
            }
            if (!Schema::hasColumn('students', 'rw')) {
                $table->string('rw', 10)->nullable()->after('rt');
            }
            if (!Schema::hasColumn('students', 'village')) {
                $table->string('village', 100)->nullable()->after('rw');
            }
            if (!Schema::hasColumn('students', 'district')) {
                $table->string('district', 100)->nullable()->after('village');
            }
            if (!Schema::hasColumn('students', 'city')) {
                $table->string('city', 100)->nullable()->after('district');
            }
            if (!Schema::hasColumn('students', 'province')) {
                $table->string('province', 100)->nullable()->after('city');
            }
            if (!Schema::hasColumn('students', 'postal_code')) {
                $table->string('postal_code', 10)->nullable()->after('province');
            }
            if (!Schema::hasColumn('students', 'phone')) {
                $table->string('phone', 25)->nullable()->after('postal_code');
            }
            if (!Schema::hasColumn('students', 'initial_class')) {
                $table->string('initial_class', 50)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('students', 'entry_year')) {
                $table->string('entry_year', 20)->nullable()->after('initial_class');
            }
            if (!Schema::hasColumn('students', 'previous_school')) {
                $table->string('previous_school', 100)->nullable()->after('entry_year');
            }
            if (!Schema::hasColumn('students', 'status')) {
                $table->string('status', 10)->default('1')->after('previous_school'); // 1: Aktif, 2: Lulus, 3: Pindah, 4: Keluar
            }
            if (!Schema::hasColumn('students', 'family_status')) {
                $table->string('family_status', 50)->nullable()->after('status');
            }
            if (!Schema::hasColumn('students', 'child_order')) {
                $table->integer('child_order')->nullable()->after('family_status');
            }
            if (!Schema::hasColumn('students', 'father_name')) {
                $table->string('father_name', 100)->nullable()->after('child_order');
            }
            if (!Schema::hasColumn('students', 'father_job')) {
                $table->string('father_job', 100)->nullable()->after('father_name');
            }
            if (!Schema::hasColumn('students', 'father_phone')) {
                $table->string('father_phone', 25)->nullable()->after('father_job');
            }
            if (!Schema::hasColumn('students', 'father_address')) {
                $table->text('father_address')->nullable()->after('father_phone');
            }
            if (!Schema::hasColumn('students', 'father_education')) {
                $table->string('father_education', 50)->nullable()->after('father_address');
            }
            if (!Schema::hasColumn('students', 'mother_name')) {
                $table->string('mother_name', 100)->nullable()->after('father_education');
            }
            if (!Schema::hasColumn('students', 'mother_job')) {
                $table->string('mother_job', 100)->nullable()->after('mother_name');
            }
            if (!Schema::hasColumn('students', 'mother_phone')) {
                $table->string('mother_phone', 25)->nullable()->after('mother_job');
            }
            if (!Schema::hasColumn('students', 'mother_address')) {
                $table->text('mother_address')->nullable()->after('mother_phone');
            }
            if (!Schema::hasColumn('students', 'mother_education')) {
                $table->string('mother_education', 50)->nullable()->after('mother_address');
            }
            if (!Schema::hasColumn('students', 'guardian_name')) {
                $table->string('guardian_name', 100)->nullable()->after('mother_education');
            }
            if (!Schema::hasColumn('students', 'guardian_job')) {
                $table->string('guardian_job', 100)->nullable()->after('guardian_name');
            }
            if (!Schema::hasColumn('students', 'guardian_phone')) {
                $table->string('guardian_phone', 25)->nullable()->after('guardian_job');
            }
            if (!Schema::hasColumn('students', 'guardian_address')) {
                $table->text('guardian_address')->nullable()->after('guardian_phone');
            }
            if (!Schema::hasColumn('students', 'guardian_education')) {
                $table->string('guardian_education', 50)->nullable()->after('guardian_address');
            }
            if (!Schema::hasColumn('students', 'photo')) {
                $table->string('photo')->nullable()->after('guardian_education');
            }
            if (!Schema::hasColumn('students', 'dapodik_id')) {
                $table->string('dapodik_id', 100)->nullable()->after('photo');
            }
            if (!Schema::hasColumn('students', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('dapodik_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $cols = [
                'nik', 'religion', 'address', 'rt', 'rw', 'village', 'district', 'city', 'province',
                'postal_code', 'phone', 'initial_class', 'entry_year', 'previous_school', 'status',
                'family_status', 'child_order', 'father_name', 'father_job', 'father_phone',
                'father_address', 'father_education', 'mother_name', 'mother_job', 'mother_phone',
                'mother_address', 'mother_education', 'guardian_name', 'guardian_job',
                'guardian_phone', 'guardian_address', 'guardian_education', 'photo', 'dapodik_id', 'is_active'
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('students', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
