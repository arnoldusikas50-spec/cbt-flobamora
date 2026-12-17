<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah `sumber_regulasi` ke master CP.
 *
 * Kolom ini sudah ada di `tujuan_pembelajaran` sejak fase 4 (kolom spekulatif)
 * tetapi belum pernah diekspos view union `v_cakupan_pembelajaran`, sehingga
 * `$cp->sumber_regulasi` selalu NULL di modul ajar ("Mengacu pada …") dan eager
 * load `cp:...,sumber_regulasi` melempar "Unknown column". Migrasi ini menambah
 * kolom ke tabel master dan membuat ulang view dengan kolom tersebut di kedua
 * cabang — kontrak baca view tetap sama, hanya bertambah satu kolom.
 *
 * Cabang master tetap mengeluarkan NULL literal untuk kolom yang dibuang fase
 * 4D.2 (cp_id, elemen_id, atp_semester_id, urutan, jp, disetujui_*) — tabel
 * master sudah tidak memilikinya.
 */
return new class extends Migration
{
    /** Kolom yang dibuang dari tabel master oleh migrasi 4D.2. */
    private const KOLOM_BUANG = ['cp_id', 'elemen_id', 'atp_semester_id', 'urutan', 'jp', 'disetujui_oleh', 'disetujui_at'];

    /** Kolom view union lengkap, sesuai KOLOM_VIEW migrasi fase 4 + sumber_regulasi. */
    private const KOLOM_VIEW = [
        'id', 'teacher_id', 'cp_id', 'elemen_id',
        'academic_year_id', 'academic_semester_id', 'atp_semester_id',
        'kode', 'kode_cp', 'elemen_cp', 'deskripsi',
        'tp_sikap', 'tp_keterampilan', 'level_kognitif', 'materi_pokok',
        'kriteria_ketercapaian', 'is_active', 'urutan', 'jp', 'status',
        'disetujui_oleh', 'disetujui_at', 'tingkat', 'fase', 'mapel_id',
        'created_at', 'updated_at', 'sumber_regulasi',
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('capaian_pembelajaran', 'sumber_regulasi')) {
            Schema::table('capaian_pembelajaran', function (Blueprint $t): void {
                $t->text('sumber_regulasi')->nullable()->after('elemen_cp');
            });
        }

        $this->buatViewUnion(self::KOLOM_VIEW);
    }

    private function buatViewUnion(array $kolomView): void
    {
        DB::statement('DROP VIEW IF EXISTS v_cakupan_pembelajaran');

        $masterSelect = [];
        $tpSelect = [];

        foreach ($kolomView as $kolom) {
            $masterSelect[] = in_array($kolom, self::KOLOM_BUANG, true) ? "NULL AS {$kolom}" : $kolom;
            $tpSelect[] = $kolom;
        }

        DB::statement('
            CREATE VIEW v_cakupan_pembelajaran AS
            SELECT ' . implode(', ', $masterSelect) . ", 'cp' AS peran
              FROM capaian_pembelajaran
             WHERE teacher_id IS NULL
            UNION ALL
            SELECT " . implode(', ', $tpSelect) . ", 'tp' AS peran
              FROM tujuan_pembelajaran
        ");
    }

    public function down(): void
    {
        // View harus dilepas dulu — MySQL menolak DROP COLUMN yang masih
        // dirujuk view union.
        DB::statement('DROP VIEW IF EXISTS v_cakupan_pembelajaran');

        Schema::table('capaian_pembelajaran', function (Blueprint $t): void {
            $t->dropColumn('sumber_regulasi');
        });

        $this->buatViewUnion(array_values(array_diff(self::KOLOM_VIEW, ['sumber_regulasi'])));
    }
};
