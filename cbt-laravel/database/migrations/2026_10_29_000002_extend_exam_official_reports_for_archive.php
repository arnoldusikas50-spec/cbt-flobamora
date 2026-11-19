<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel exam_official_reports sebelumnya terbentuk dari pemindahan awal tapi tidak pernah
 * dipakai (tidak ada model, tidak ada rute). Arkip laporan CI4 (cbt_laporan) lebih luas dari
 * bentuk semula: dokumen generik dengan status checking/approved/correction dan isi formulir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_official_reports', function (Blueprint $table) {
            // Jadwal wajib dilepas: arsip juga menampung Pakta Integritas & dokumen lain.
            $table->foreignId('exam_schedule_id')->nullable()->change();

            $table->foreignId('user_id')->nullable()->after('exam_session_id')->constrained('users')->nullOnDelete();
            $table->string('document_type', 40)->default('Laporan Pelaksanaan')->after('user_id');
            $table->string('title')->nullable()->after('document_type');
            $table->text('description')->nullable()->after('title');

            // 0 = perlu diperiksa, 1 = disetujui, 2 = perlu perbaikan (paritas CI4 cbt_laporan.status).
            $table->unsignedTinyInteger('status')->default(0)->after('notes');
            $table->date('exam_date')->nullable()->after('status');
            $table->unsignedInteger('expected_count')->default(0)->after('absent_count');

            $table->string('attachment_path')->nullable()->after('notes');
            $table->string('photo_1')->nullable()->after('attachment_path');
            $table->string('photo_2')->nullable()->after('photo_1');
            $table->string('photo_3')->nullable()->after('photo_2');
            $table->json('content')->nullable()->after('photo_3');

            $table->foreignId('approved_by')->nullable()->after('content')->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable()->after('approved_by');
            $table->text('correction_reason')->nullable()->after('approved_at');

            $table->index(['document_type', 'status']);
            $table->index('exam_date');

            // Catatan: satu Berita Acara per jadwal+ruang+sesi+tanggal dijaga
            // ExamReportService::findDuplicateBeritaAcara, bukan lewat unique index,
            // karena arsip jenis lain boleh berulang pada sesi yang sama.
        });
    }

    public function down(): void
    {
        Schema::table('exam_official_reports', function (Blueprint $table) {
            $table->dropIndex(['document_type', 'status']);
            $table->dropIndex(['exam_date']);

            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn([
                'document_type', 'title', 'description', 'status', 'exam_date', 'expected_count',
                'attachment_path', 'photo_1', 'photo_2', 'photo_3', 'content',
                'approved_at', 'correction_reason',
            ]);

            $table->foreignId('exam_schedule_id')->nullable(false)->change();
        });
    }
};
