<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4D.2 — buang kolom sisa TP dari `capaian_pembelajaran` (murni master CP).
 *
 * Ketujuh kolom ini 0 nilainya di seluruh 600 baris master dan hanya dibaca
 * domain TP (audit RENCANA_FASE6 §B.1). `teacher_id` SENGAJA dipertahankan —
 * ia diskriminator view union dan penentu tabel fisik tulisan.
 *
 * View union dibuat ulang dalam migrasi yang sama: cabang master mengeluarkan
 * literal NULL untuk kolom yang dibuang, cabang TP tetap membaca nilai nyata —
 * kontrak baca `v_cakupan_pembelajaran` tidak berubah.
 */
return new class extends Migration
{
    /** Kolom yang dibuang dari tabel master (urutan mengikuti KOLOM_VIEW). */
    private const KOLOM_BUANG = ['cp_id', 'elemen_id', 'atp_semester_id', 'urutan', 'jp', 'disetujui_oleh', 'disetujui_at'];

    /** Kolom view union lengkap, sesuai KOLOM_VIEW migrasi fase 4. */
    private const KOLOM_VIEW = [
        'id', 'teacher_id', 'cp_id', 'elemen_id',
        'academic_year_id', 'academic_semester_id', 'atp_semester_id',
        'kode', 'kode_cp', 'elemen_cp', 'deskripsi',
        'tp_sikap', 'tp_keterampilan', 'level_kognitif', 'materi_pokok',
        'kriteria_ketercapaian', 'is_active', 'urutan', 'jp', 'status',
        'disetujui_oleh', 'disetujui_at', 'tingkat', 'fase', 'mapel_id',
        'created_at', 'updated_at',
    ];

    public function up(): void
    {
        // Guard: jangan hapus kolom bila masih ada baris TP tersisa.
        $sisaTp = (int) DB::table('capaian_pembelajaran')->whereNotNull('teacher_id')->count();

        if ($sisaTp > 0) {
            throw new RuntimeException("4D.2 dibatalkan: {$sisaTp} baris TP masih ada di capaian_pembelajaran.");
        }

        DB::statement('DROP VIEW IF EXISTS v_cakupan_pembelajaran');

        Schema::table('capaian_pembelajaran', function (Blueprint $t): void {
            $t->dropForeign(['cp_id']);
            $t->dropForeign(['elemen_id']);
            $t->dropForeign(['disetujui_oleh']);
            // Index mandiri pada kolom buangan harus dilepas dulu — sqlite
            // menolak DROP COLUMN selama index masih menunjuknya (MySQL
            // menghapusnya sendiri, dropIndex di sini no-op yang aman).
            $t->dropIndex(['cp_id']);
            $t->dropIndex(['atp_semester_id']);
            $t->dropColumn(self::KOLOM_BUANG);
        });

        $this->buatViewUnion();
    }

    /**
     * View union pasca-cleanup: cabang master mengeluarkan NULL literal untuk
     * kolom yang dibuang; cabang TP membaca kolom nyata dari tujuannya.
     */
    private function buatViewUnion(): void
    {
        $masterSelect = [];
        $tpSelect = [];

        foreach (self::KOLOM_VIEW as $kolom) {
            if (in_array($kolom, self::KOLOM_BUANG, true)) {
                $masterSelect[] = "NULL AS {$kolom}";
                $tpSelect[] = $kolom;
            } else {
                $masterSelect[] = $kolom;
                $tpSelect[] = $kolom;
            }
        }

        $sql = "CREATE VIEW v_cakupan_pembelajaran AS
            SELECT " . implode(', ', $masterSelect) . ", 'cp' AS peran
              FROM capaian_pembelajaran
             WHERE teacher_id IS NULL
            UNION ALL
            SELECT " . implode(', ', $tpSelect) . ", 'tp' AS peran
              FROM tujuan_pembelajaran";

        DB::statement($sql);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_cakupan_pembelajaran');

        Schema::table('capaian_pembelajaran', function (Blueprint $t): void {
            $t->foreignId('cp_id')->nullable()->after('teacher_id')
                ->constrained('capaian_pembelajaran')->nullOnDelete();
            $t->foreignId('elemen_id')->nullable()->after('cp_id')
                ->constrained('cp_elemen')->nullOnDelete();
            $t->unsignedBigInteger('atp_semester_id')->nullable()->after('academic_semester_id');
            $t->unsignedSmallInteger('urutan')->nullable()->after('is_active');
            $t->unsignedTinyInteger('jp')->nullable()->after('urutan');
            $t->foreignId('disetujui_oleh')->nullable()->after('status')
                ->constrained('users')->nullOnDelete();
            $t->timestamp('disetujui_at')->nullable()->after('disetujui_oleh');

            // Index mandiri yang dibuang up() harus dikembalikan — tanpa ini
            // migrate ulang gagal di dropIndex (index sudah tidak ada).
            $t->index('cp_id');
            $t->index('atp_semester_id');
        });

        // View lama: kedua cabang membaca kolom nyata (kolom master NULL karena
        // tidak pernah diisi — sama seperti keadaan sebelum cleanup).
        $kolom = implode(', ', self::KOLOM_VIEW);

        DB::statement("
            CREATE VIEW v_cakupan_pembelajaran AS
            SELECT {$kolom}, 'cp' AS peran
              FROM capaian_pembelajaran
             WHERE teacher_id IS NULL
            UNION ALL
            SELECT {$kolom}, 'tp' AS peran
              FROM tujuan_pembelajaran
        ");
    }
};
