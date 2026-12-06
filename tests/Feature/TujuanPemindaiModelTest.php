<?php

use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use Illuminate\Support\Facades\File;

/*
 | Penjaga kebocoran karena kedua model berbagi satu tabel (RENCANA_FASE1 §3.5).
 |
 | `capaian_pembelajaran` memuat dua peran: 600 baris master (teacher_id NULL) dan
 | 968 baris TP milik guru. Global scope sengaja TIDAK dipasang, karena 541 rujukan
 | kartu soal dan butir soal menunjuk baris master dan akan terputus bila model
 | menyaring dirinya sendiri (ANALISIS §4 F2). Gantinya: scope eksplisit `tp()` /
 | `milikGuru()` yang wajib menempel pada setiap query TP.
 |
 | Yang dijaga di sini adalah sisi gagalnya. Satu `TujuanPembelajaran::query()`
 | tanpa scope membuat daftar TP guru ikut memuat master, penomoran kode
 | menghitung baris master, dan salinan memakai kode yang bukan milik guru.
 | Uji fungsional isolasi (guru A tidak melihat TP guru B) tetap ada di
 | GuruTujuanTest sebagai jaring kedua.
 */

it('setiap query TujuanPembelajaran menyaring baris master', function () {
    $pelanggaran = [];

    foreach (File::allFiles(app_path()) as $berkas) {
        if ($berkas->getExtension() !== 'php') {
            continue;
        }

        // Komentar blok dibuangkan dulu (diganti spasi, panjang & baris tetap) supaya
        // contoh di docblock — termasuk docblock model ini sendiri — tidak dihitung
        // sebagai pemakaian nyata.
        $isi = preg_replace_callback(
            '#/\*.*?\*/#s',
            static fn (array $m): string => preg_replace('/[^\n]/', ' ', $m[0]),
            File::get($berkas->getPathname())
        );

        preg_match_all('/TujuanPembelajaran::(\w+)/', $isi, $cocok, PREG_OFFSET_CAPTURE);

        foreach ($cocok[1] as [$metode, $posisi]) {
            // `::class` dipakai relasi/whereHas; `::create`/`::find` sudah per baris.
            if (in_array($metode, ['class', 'create', 'find', 'findOrFail'], true)) {
                continue;
            }

            $baris = substr_count(substr($isi, 0, $posisi), "\n") + 1;
            $lokasi = str_replace(base_path().DIRECTORY_SEPARATOR, '', $berkas->getPathname()).':'.$baris;

            if ($metode !== 'query') {
                $pelanggaran[] = $lokasi.' — TujuanPembelajaran::'.$metode.'()';

                continue;
            }

            // Rantai satu pernyataan: dari `query()` sampai titik koma terdekat.
            $sisa = substr($isi, $posisi);
            $rantai = strstr($sisa, ';', true) ?: $sisa;

            if (! str_contains($rantai, '->tp(') && ! str_contains($rantai, '->milikGuru(')) {
                $pelanggaran[] = $lokasi.' — TujuanPembelajaran::query() tanpa ->tp()/->milikGuru()';
            }
        }
    }

    expect($pelanggaran)->toBe([], "Query TP yang bisa memuat baris master:\n".implode("\n", $pelanggaran));
});

it('tidak ada global scope peran pada kedua model', function () {
    // Global scope di salah satu model akan memutus 541 rujukan ke baris master
    // lewat relasi tujuanPembelajaran, tanpa cara memulihkannya di call site.
    expect((new TujuanPembelajaran)->newQuery()->toSql())->not->toContain('teacher_id');
    expect((new CapaianPembelajaran)->newQuery()->toSql())->not->toContain('teacher_id');
});
