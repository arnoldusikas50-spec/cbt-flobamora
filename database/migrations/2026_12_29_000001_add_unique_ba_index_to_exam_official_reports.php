<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu Berita Acara per jadwal+ruang+sesi+tanggal sebelumnya hanya dijaga cek
 * aplikasi (findDuplicateBeritaAcara), sehingga dua request paralel dapat lolos.
 *
 * Unique index komposit langsung pada kolom-kolom tersebut tidak bisa dipakai:
 * kolomnya nullable dan jenis dokumen lain (unggahan, Pakta) boleh berulang
 * pada kunci yang sama. Karena itu keunikan ditegakkan lewat `dedup_key` yang
 * hanya diisi untuk Berita Acara ("jadwal-ruang-sesi-tanggal"); baris lain
 * NULL dan otomatis dikecualikan SQL.
 *
 * Catatan: migrasi akan gagal bila sudah ada duplikat BA di data existing;
 * bersihkan dulu lewat konsol sebelum menjalankannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_official_reports', function (Blueprint $table) {
            $table->string('dedup_key', 80)->nullable()->after('exam_date');
        });

        // Backfill Berita Acara lama agar ikut dijaga unique index.
        DB::table('exam_official_reports')
            ->where('document_type', 'Berita Acara')
            ->whereNull('dedup_key')
            ->whereNotNull('exam_schedule_id')
            ->whereNotNull('exam_room_id')
            ->whereNotNull('exam_session_id')
            ->whereNotNull('exam_date')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('exam_official_reports')->where('id', $row->id)->update([
                        'dedup_key' => implode('-', [
                            $row->exam_schedule_id,
                            $row->exam_room_id,
                            $row->exam_session_id,
                            substr((string) $row->exam_date, 0, 10),
                        ]),
                    ]);
                }
            });

        Schema::table('exam_official_reports', function (Blueprint $table) {
            $table->unique('dedup_key', 'exam_reports_dedup_unique');
        });
    }

    public function down(): void
    {
        Schema::table('exam_official_reports', function (Blueprint $table) {
            $table->dropUnique('exam_reports_dedup_unique');
            $table->dropColumn('dedup_key');
        });
    }
};
