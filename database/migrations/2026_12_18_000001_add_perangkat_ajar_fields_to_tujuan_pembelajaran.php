<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom perangkat ajar Pembelajaran Mendalam pada tabel `tujuan_pembelajaran`:
 * - `dimensi_profil`: 1–2+ Dimensi Profil Lulusan (8 dimensi Pembelajaran Mendalam)
 * - `kktp_rubrik`: rubrik 4 level (Belum Layak, Layak, Cakap, Mahir) + teknik asesmen
 * - `pengalaman_belajar`: tahapan Memahami, Mengaplikasikan, Merefleksikan, Kemitraan
 *
 * Kolom khusus TP ini tidak diekspos ke view union `v_cakupan_pembelajaran` agar
 * kontrak tabel master CP tetap ringkas (pola sama dengan materi_esensial/versi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tujuan_pembelajaran', function (Blueprint $t): void {
            if (! Schema::hasColumn('tujuan_pembelajaran', 'dimensi_profil')) {
                $t->json('dimensi_profil')->nullable()->after('materi_esensial');
            }
            if (! Schema::hasColumn('tujuan_pembelajaran', 'kktp_rubrik')) {
                $t->json('kktp_rubrik')->nullable()->after('kriteria_ketercapaian');
            }
            if (! Schema::hasColumn('tujuan_pembelajaran', 'pengalaman_belajar')) {
                $t->json('pengalaman_belajar')->nullable()->after('kktp_rubrik');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tujuan_pembelajaran', function (Blueprint $t): void {
            $cols = array_values(array_filter(
                ['dimensi_profil', 'kktp_rubrik', 'pengalaman_belajar'],
                fn (string $c): bool => Schema::hasColumn('tujuan_pembelajaran', $c)
            ));
            if ($cols !== []) {
                $t->dropColumn($cols);
            }
        });
    }
};
