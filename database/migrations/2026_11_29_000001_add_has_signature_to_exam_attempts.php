<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->boolean('has_signature')->default(false)->after('status');
        });

        // Backfill satu kali: halaman absensi dulu mengecek filesystem per baris.
        // Cukup per schedule — nama file ttd deterministik per (student, schedule),
        // jadi cukup satu probe per pasangan unik.
        $pairs = DB::table('exam_attempts')
            ->select('student_id', 'exam_schedule_id')
            ->distinct()
            ->get();

        foreach ($pairs as $pair) {
            $path = sprintf('ttd_siswa/student_%d_schedule_%d.png', $pair->student_id, $pair->exam_schedule_id);
            $ada = Storage::disk('local')->exists($path) || Storage::disk('public')->exists($path);

            if ($ada) {
                DB::table('exam_attempts')
                    ->where('student_id', $pair->student_id)
                    ->where('exam_schedule_id', $pair->exam_schedule_id)
                    ->update(['has_signature' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropColumn('has_signature');
        });
    }
};
