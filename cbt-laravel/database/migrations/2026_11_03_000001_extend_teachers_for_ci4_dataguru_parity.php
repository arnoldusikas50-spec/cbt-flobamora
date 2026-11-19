<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            if (!Schema::hasColumn('teachers', 'code')) {
                $table->string('code', 30)->nullable()->after('nip'); // kode_guru
            }
            if (!Schema::hasColumn('teachers', 'nuptk')) {
                $table->string('nuptk', 30)->nullable()->after('code');
            }
            if (!Schema::hasColumn('teachers', 'nik')) {
                $table->string('nik', 30)->nullable()->after('nuptk');
            }
            if (!Schema::hasColumn('teachers', 'district')) {
                $table->string('district', 100)->nullable()->after('address'); // kecamatan
            }
            if (!Schema::hasColumn('teachers', 'city')) {
                $table->string('city', 100)->nullable()->after('district'); // kabupaten
            }
            if (!Schema::hasColumn('teachers', 'province')) {
                $table->string('province', 100)->nullable()->after('city'); // provinsi
            }
            if (!Schema::hasColumn('teachers', 'postal_code')) {
                $table->string('postal_code', 10)->nullable()->after('province'); // kode_pos
            }
            if (!Schema::hasColumn('teachers', 'level')) {
                $table->string('level', 50)->nullable()->after('postal_code'); // id_level / jabatan
            }
            if (!Schema::hasColumn('teachers', 'classroom_id')) {
                $table->foreignId('classroom_id')->nullable()->after('level')->constrained('classrooms')->nullOnDelete(); // wali kelas
            }
            if (!Schema::hasColumn('teachers', 'assignments')) {
                $table->json('assignments')->nullable()->after('classroom_id'); // mapel_kelas & ekstra_kelas
            }
            if (!Schema::hasColumn('teachers', 'dapodik_id')) {
                $table->string('dapodik_id', 100)->nullable()->after('assignments'); // dapo_id / ptk_id
            }
            if (!Schema::hasColumn('teachers', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('dapodik_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $cols = [
                'code', 'nuptk', 'nik', 'district', 'city', 'province',
                'postal_code', 'level', 'classroom_id', 'assignments',
                'dapodik_id', 'is_active'
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('teachers', $col)) {
                    if ($col === 'classroom_id') {
                        $table->dropForeign(['classroom_id']);
                    }
                    $table->dropColumn($col);
                }
            }
        });
    }
};
