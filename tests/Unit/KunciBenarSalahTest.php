<?php

use App\Services\KunciBenarSalah;

/**
 * pgkk dipakai bersama oleh editor bank soal, layar ujian, remedial, API, dan layar
 * penilaian. Bentuk kuncinya sendiri ada dua di basis data (peta huruf dan daftar
 * posisional warisan), jadi perataan bentuk harus diuji sebelum layar mana pun
 * memakainya.
 */
test('pernyataan dibaca dari peta kunci huruf dengan kunci yang menempel pada barisnya', function () {
    $pernyataan = KunciBenarSalah::pernyataan(
        ['A' => 'Fotosintesis butuh cahaya', 'B' => 'Foto responsif terjadi di stroma'],
        ['A' => 'B', 'B' => 'S']
    );

    expect($pernyataan)->toBe([
        ['kode' => 'A', 'teks' => 'Fotosintesis butuh cahaya', 'kunci' => 'B'],
        ['kode' => 'B', 'teks' => 'Foto responsif terjadi di stroma', 'kunci' => 'S'],
    ]);
});

test('kunci daftar posisional tetap terbaca oleh huruf opsi yang sama', function () {
    $pernyataan = KunciBenarSalah::pernyataan(
        ['A' => 'satu', 'B' => 'dua', 'C' => 'tiga'],
        ['B', 'S', 'B']
    );

    expect(collect($pernyataan)->pluck('kunci')->all())->toBe(['B', 'S', 'B']);
});

test('opsi yang tersimpan sebagai daftar tanpa huruf tetap dapat dinilai', function () {
    $pernyataan = KunciBenarSalah::pernyataan(['satu', 'dua'], ['A' => 'B', 'B' => 'S']);

    expect(collect($pernyataan)->pluck('kode')->all())->toBe(['A', 'B'])
        ->and(collect($pernyataan)->pluck('kunci')->all())->toBe(['B', 'S']);
});

test('pernyataan kosong dibuang dan pernyataan tanpa kunci tetap tampil', function () {
    $pernyataan = KunciBenarSalah::pernyataan(
        ['A' => 'berisi', 'B' => '   ', 'C' => '<p>berisi juga</p>'],
        ['A' => 'B']
    );

    expect(collect($pernyataan)->pluck('kode')->all())->toBe(['A', 'C'])
        ->and($pernyataan[1]['kunci'])->toBeNull();
});

test('semua ejaan benar/salah yang pernah dipakai sistem lama dinormalkan', function () {
    foreach (['B', 'b', ' benar ', 'ya', 'Y', true, 1] as $ejaanBenar) {
        expect(KunciBenarSalah::normalisasi($ejaanBenar))->toBe('B');
    }

    foreach (['S', 's', 'salah', 'tidak', 'NO', false, 0] as $ejaanSalah) {
        expect(KunciBenarSalah::normalisasi($ejaanSalah))->toBe('S');
    }

    expect(KunciBenarSalah::normalisasi('mungkin'))->toBeNull()
        ->and(KunciBenarSalah::normalisasi(null))->toBeNull();
});

test('payload siswa memuat pernyataan dan jawabannya saja', function () {
    $pernyataan = KunciBenarSalah::pernyataan(['A' => 'satu', 'B' => 'dua'], ['A' => 'B', 'B' => 'S']);

    $tampilan = KunciBenarSalah::tampilanSiswa($pernyataan, ['A' => 'S', 'Z' => 'B']);

    expect($tampilan['pernyataan'])->toBe([['kode' => 'A', 'teks' => 'satu'], ['kode' => 'B', 'teks' => 'dua']])
        // Huruf di luar pernyataan dibuang; kunci tidak pernah ikut.
        ->and($tampilan['terpilih'])->toBe(['A' => 'S'])
        ->and($tampilan['total'])->toBe(2)
        ->and($tampilan)->not->toHaveKey('kunci');
});

test('jawaban siswa bentuk string ikut teruraikan', function () {
    expect(KunciBenarSalah::petaJawaban('{"A":"benar","B":"salah"}'))->toBe(['A' => 'B', 'B' => 'S'])
        ->and(KunciBenarSalah::petaJawaban('B,S'))->toBe(['A' => 'B', 'B' => 'S'])
        ->and(KunciBenarSalah::petaJawaban(null))->toBe([]);
});

test('tinjauan menilai per pernyataan dan menyingkap pernyataan tanpa kunci', function () {
    $tinjauan = KunciBenarSalah::tinjauan(
        ['A' => '<p>satu</p>', 'B' => 'dua'],
        ['A' => 'B'],
        ['A' => 'B', 'B' => 'S']
    );

    expect($tinjauan['total'])->toBe(2)
        ->and($tinjauan['total_benar'])->toBe(1)
        ->and($tinjauan['pernyataan'][0])->toBe([
            'kode' => 'A',
            'teks' => 'satu',
            'dinilai' => 'B',
            'kunci' => 'B',
            'benar' => true,
        ])
        // Baris tanpa kunci tidak boleh disamarkan jadi jawaban siswa yang salah.
        ->and($tinjauan['pernyataan'][1])->toBe([
            'kode' => 'B',
            'teks' => 'dua',
            'dinilai' => 'S',
            'kunci' => null,
            'benar' => false,
        ]);
});

test('tinjauan membandingkan ejaan lama dengan kunci secara setara', function () {
    $tinjauan = KunciBenarSalah::tinjauan(['A' => 'satu', 'B' => 'dua'], ['A' => 'B', 'B' => 'S'], ['a' => 'benar', 'b' => 'tidak']);

    expect($tinjauan['total_benar'])->toBe(2);
});
