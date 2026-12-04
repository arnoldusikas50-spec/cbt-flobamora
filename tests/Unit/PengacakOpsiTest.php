<?php

use App\Services\PengacakOpsi;

$opsi = ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat', 'E' => 'Lima'];

test('opsi tampil mengacak huruf secara deterministik per benih', function () use ($opsi) {
    $tampil = PengacakOpsi::opsiTampil($opsi, '1-10');

    expect($tampil)->not->toBeNull()
        ->and(array_keys($tampil))->toBe(['A', 'B', 'C', 'D', 'E'])
        ->and(array_values($tampil))->toHaveCount(5)
        ->and(PengacakOpsi::opsiTampil($opsi, '1-10'))->toBe($tampil)
        ->and(PengacakOpsi::opsiTampil($opsi, '1-11'))->not->toBe($tampil);
});

test('opsi kanonik tidak pernah hilang atau bertambah saat diacak', function () use ($opsi) {
    $tampil = PengacakOpsi::opsiTampil($opsi, '7-99');

    expect(array_values($tampil))->toEqualCanonicalizing(array_values($opsi));
});

test('jawaban huruf tampilan terpetakan balik ke huruf kanonik', function () use ($opsi) {
    $benih = '3-42';
    $tampil = PengacakOpsi::opsiTampil($opsi, $benih);

    // Setiap posisi tampilan menampilkan teks kanonik tertentu; jawaban siswa
    // memakai huruf posisi itu dan harus kembali ke huruf pemilik teksnya.
    foreach ($opsi as $hurufKanonik => $teks) {
        $hurufTampil = array_search($teks, $tampil, true);

        expect(PengacakOpsi::keKanonik($hurufTampil, $opsi, $benih))->toBe($hurufKanonik)
            ->and(PengacakOpsi::keTampilan($hurufKanonik, $opsi, $benih))->toBe($hurufTampil);
    }
});

test('pgk daftar huruf ikut terpetakan dua arah', function () use ($opsi) {
    $benih = '5-7';
    $tampil = PengacakOpsi::opsiTampil($opsi, $benih);

    // Ambil dua huruf kanonik pertama yang tampil di posisi berapa pun.
    $kanonikDipilih = ['B', 'D'];
    $tampilDipilih = array_map(
        fn ($h) => PengacakOpsi::keTampilan($h, $opsi, $benih),
        $kanonikDipilih
    );

    expect(PengacakOpsi::keKanonik($tampilDipilih, $opsi, $benih))->toBe($kanonikDipilih)
        ->and($tampilDipilih)->not->toBe($kanonikDipilih);
});

test('jawaban non-huruf dan opsi terlalu sedikit dibiarkan apa adanya', function () {
    $opsi = ['A' => 'Satu'];

    expect(PengacakOpsi::opsiTampil($opsi, '1-1'))->toBeNull()
        ->and(PengacakOpsi::keKanonik('r2', $opsi, '1-1'))->toBe('R2')
        ->and(PengacakOpsi::keKanonik('A', $opsi, '1-1'))->toBe('A');
});
