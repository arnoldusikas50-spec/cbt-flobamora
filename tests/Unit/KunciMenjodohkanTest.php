<?php

use App\Services\KunciMenjodohkan;
use App\Services\ScoringService;

beforeEach(function () {
    $this->skor = new ScoringService;
});

/** Matriks kanonik seperti yang ditulis impor .docx dan migrasi CI4. */
function matriksKota(): array
{
    return [
        'model' => '1',
        'type' => 'radio',
        'jawaban' => [
            ['#', 'Jakarta', 'Tokyo', 'Wellington'],
            ['Indonesia', '1', '0', '0'],
            ['Jepang', '0', '1', '0'],
            ['Selandia Baru', '0', '0', '1'],
        ],
    ];
}

test('matriks dinormalkan jadi daftar kiri, kumpulan kanan, dan kunci per baris', function () {
    $normal = KunciMenjodohkan::normalisasi(matriksKota());

    expect($normal['kiri'])->toBe([1 => 'Indonesia', 2 => 'Jepang', 3 => 'Selandia Baru'])
        ->and($normal['kanan'])->toBe(['Jakarta', 'Tokyo', 'Wellington'])
        ->and($normal['kunci'])->toBe([1 => ['Jakarta'], 2 => ['Tokyo'], 3 => ['Wellington']])
        ->and($normal['type'])->toBe('radio')
        ->and($normal['model'])->toBe('1');
});

test('satu baris yang menyalakan beberapa kolom menjadi tipe checkbox', function () {
    $normal = KunciMenjodohkan::normalisasi([
        'model' => '2',
        'type' => 'checkbox',
        'jawaban' => [
            ['#', 'Pisau', 'Spatula', 'Cangkul'],
            ['Dapur', '1', '1', '0'],
            ['Kebun', '0', '0', '1'],
        ],
    ]);

    expect($normal['type'])->toBe('checkbox')
        ->and($normal['kunci'][1])->toBe(['Pisau', 'Spatula'])
        ->and($normal['model'])->toBe('2');
});

test('bentuk pasangan editor dinormalkan dengan memisah jawaban berganda', function () {
    $normal = KunciMenjodohkan::normalisasi([
        'left' => ['Dapur', 'Kebun'],
        'right' => ['Pisau, Spatula', 'Cangkul'],
    ]);

    expect($normal['kiri'])->toBe([1 => 'Dapur', 2 => 'Kebun'])
        ->and($normal['kanan'])->toBe(['Pisau', 'Spatula', 'Cangkul'])
        ->and($normal['kunci'])->toBe([1 => ['Pisau', 'Spatula'], 2 => ['Cangkul']])
        ->and($normal['type'])->toBe('checkbox');
});

test('penulisan pasangan dari editor menghasilkan matriks yang terbaca kembali', function () {
    $matriks = KunciMenjodohkan::matriks(['Dapur', 'Kebun'], ['Pisau', 'Cangkul']);
    $normal = KunciMenjodohkan::normalisasi($matriks);

    expect($matriks['jawaban'][0])->toBe(['#', 'Pisau', 'Cangkul'])
        ->and($matriks['jawaban'][1])->toBe(['Dapur', '1', '0'])
        ->and($matriks['jawaban'][2])->toBe(['Kebun', '0', '1'])
        ->and($matriks['type'])->toBe('radio')
        ->and($normal['kunci'])->toBe([1 => ['Pisau'], 2 => ['Cangkul']]);
});

test('jawaban siswa dipetakan dari semua bentuk yang beredar', function () {
    // Peta nomor -> kode.
    expect(KunciMenjodohkan::petakanJawaban(['1' => 'Jakarta', '2' => 'Tokyo']))
        ->toBe([1 => ['Jakarta'], 2 => ['Tokyo']])
        // Pembungkus {jawaban, model, type} seperti yang dikirim CI4.
        ->and(KunciMenjodohkan::petakanJawaban(['jawaban' => ['1' => 'Jakarta'], 'model' => '1', 'type' => 'radio']))
        ->toBe([1 => ['Jakarta']])
        // Daftar pasangan memakai teks kirinya sebagai kunci.
        ->and(KunciMenjodohkan::petakanJawaban([['left' => 'Indonesia', 'right' => 'Jakarta']]))
        ->toBe(['Indonesia' => ['Jakarta']])
        // JSON string dari kolom text.
        ->and(KunciMenjodohkan::petakanJawaban('{"1":"Jakarta","2":["Tokyo","Kyoto"]}'))
        ->toBe([1 => ['Jakarta'], 2 => ['Tokyo', 'Kyoto']])
        // Teks bebas bukan pasangan.
        ->and(KunciMenjodohkan::petakanJawaban('Jakarta'))->toBe([]);
});

test('id layar CI4 lama diterjemahkan ke teks kunci', function () {
    $normal = KunciMenjodohkan::normalisasi(matriksKota());

    expect(KunciMenjodohkan::petakanJawaban(['L1' => 'R0', 'L2' => 'R1'], $normal))
        ->toBe(['Indonesia' => ['Jakarta'], 'Jepang' => ['Tokyo']])
        // Nomor baris 0-based ala layar hasil (L0) tetap menunjuk baris pertama,
        // dan kode kanan di luar kumpulan tidak menghasilkan pasangan palsu.
        ->and(KunciMenjodohkan::petakanJawaban(['L0' => 'R7'], $normal))
        ->toBe(['Indonesia' => []])
        // Tanpa kumpulan kanan, bentuk umum tidak diubah.
        ->and(KunciMenjodohkan::petakanJawaban(['L1' => 'R0']))
        ->toBe(['L1' => ['R0']]);
});

test('kunci matriks dinilai dari peta jawaban, bukan dari urutan teks', function () {
    $kunci = matriksKota();

    $sempurna = $this->skor->skorSoal('jodohkan', ['jawaban' => ['1' => 'Jakarta', '2' => 'Tokyo', '3' => 'Wellington']], $kunci);
    expect($sempurna['skor'])->toBe(1.0)
        ->and($sempurna['is_correct'])->toBeTrue();

    $satuSalah = $this->skor->skorSoal('jodohkan', ['jawaban' => ['1' => 'Tokyo', '2' => 'Tokyo', '3' => 'Wellington']], $kunci);
    expect($satuSalah['skor'])->toBe(0.6667)
        ->and($satuSalah['is_correct'])->toBeFalse();

    // Butir warisan CI4: id L{n} 1-based dan R{n} 0-based.
    $warisan = $this->skor->skorSoal('jodohkan', ['jawaban' => ['L1' => 'R0', 'L2' => 'R2', 'L3' => 'R2']], $kunci);
    expect($warisan['skor'])->toBe(0.6667);

    $kosong = $this->skor->skorSoal('jodohkan', ['jawaban' => []], $kunci);
    expect($kosong['skor'])->toBe(0.0)
        ->and($kosong['is_correct'])->toBeFalse();
});

test('jawaban berganda sama meski urutan dan penulisannya berbeda', function () {
    $kunci = [
        'model' => '2',
        'type' => 'checkbox',
        'jawaban' => [
            ['#', 'Pisau', 'Spatula', 'Cangkul'],
            ['Dapur', '1', '1', '0'],
            ['Kebun', '0', '0', '1'],
        ],
    ];

    // Teks gabungan vs daftar: keduanya satu baris yang sama.
    expect($this->skor->skorSoal('jodohkan', ['jawaban' => ['1' => 'Spatula,Pisau', '2' => ['Cangkul']]], $kunci)['skor'])
        ->toBe(1.0)
        // one_to_many dinilai parsial per kolom (plus penalti tebakan), bukan
        // biner per baris: baris 1 menjawab 1 dari 2 kunci (0.5), baris 2 benar
        // (1.0) → (0.5 + 1.0) / 2 = 0.75. Flag `benar` per baris tetap biner.
        ->and($this->skor->skorSoal('jodohkan', ['jawaban' => ['1' => 'Pisau', '2' => 'Cangkul']], $kunci)['skor'])
        ->toBe(0.75);
});

test('baris tanpa kunci tetap dihitung salah meski dijawab', function () {
    $kunci = [
        'model' => '2',
        'type' => 'radio',
        'jawaban' => [
            ['#', 'Pisau', 'Cangkul'],
            ['Dapur', '1', '0'],
            ['Kosong', '0', '0'],
        ],
    ];

    $hasil = $this->skor->skorSoal('jodohkan', ['jawaban' => ['1' => 'Pisau', '2' => 'Cangkul']], $kunci);

    expect($hasil['skor'])->toBe(0.5)
        ->and($hasil['is_correct'])->toBeFalse();
});

test('tampilan siswa memberi kode huruf dan memetakan jawaban tersimpan ke kode itu', function () {
    $tampilan = KunciMenjodohkan::tampilanSiswa(
        KunciMenjodohkan::normalisasi(matriksKota()),
        ['jawaban' => ['1' => 'Tokyo', '2' => 'Jakarta'], 'type' => 'radio'],
        false,
        'benih'
    );

    expect(collect($tampilan['pool'])->map->kode->all())->toBe(['A', 'B', 'C'])
        ->and(collect($tampilan['rows'])->map->text->all())
        ->toBe(['Indonesia', 'Jepang', 'Selandia Baru'])
        // Nomor baris → kode huruf tampilannya, bukan indeks kumpulan kunci.
        ->and($tampilan['terpilih'])->toBe(['1' => ['B'], '2' => ['A']])
        ->and($tampilan)->not->toHaveKey('kunci');
});

test('tampilan siswa yang diacak stabil untuk benih yang sama dan berbeda untuk benih lain', function () {
    $normal = KunciMenjodohkan::normalisasi(matriksKota());

    $a = collect(KunciMenjodohkan::tampilanSiswa($normal, null, true, '7-1')['pool'])->pluck('text')->all();
    $b = collect(KunciMenjodohkan::tampilanSiswa($normal, null, true, '7-1')['pool'])->pluck('text')->all();
    $tanpaAcak = collect(KunciMenjodohkan::tampilanSiswa($normal, null, false, '7-1')['pool'])->pluck('text')->all();

    expect($a)->toBe($b)->and($tanpaAcak)->toBe(['Jakarta', 'Tokyo', 'Wellington']);

    // Sedikitnya satu dari 3! susunan harus berbeda; kalau tidak, acakan tidak berfungsi.
    $semua = [];
    foreach (range(1, 12) as $benih) {
        $semua[implode(',', collect(KunciMenjodohkan::tampilanSiswa($normal, null, true, '7-'.$benih)['pool'])->pluck('text')->all())] = true;
    }

    expect(count($semua))->toBeGreaterThan(1);
});

test('kode baris gaya CI4 dipetakan ke kode huruf tampilan, bukan ke indeks', function () {
    $normal = KunciMenjodohkan::normalisasi(matriksKota());

    $tampilan = KunciMenjodohkan::tampilanSiswa($normal, '{"L2":"R1"}', false, 'benih');

    // L2 = baris ke-2 (Jepang), R1 = kumpulan indeks 1 (Tokyo) → kode huruf B.
    expect($tampilan['terpilih'])->toBe(['2' => ['B']]);
});

test('tinjauan menandai pasangan yang benar per baris, termasuk jawaban berganda', function () {
    $kunci = [
        'model' => '2',
        'type' => 'checkbox',
        'jawaban' => [
            ['#', 'Pisau', 'Spatula', 'Cangkul'],
            ['Dapur', '1', '1', '0'],
            ['Kebun', '0', '0', '1'],
        ],
    ];

    $tinjauan = KunciMenjodohkan::tinjauan($kunci, [
        'jawaban' => ['1' => ['Spatula', 'Pisau'], '2' => 'Pisau'],
    ]);

    expect($tinjauan['total'])->toBe(2)
        ->and($tinjauan['total_benar'])->toBe(1)
        ->and($tinjauan['rows'][0]['benar'])->toBeTrue()
        ->and($tinjauan['rows'][1]['benar'])->toBeFalse()
        ->and($tinjauan['rows'][1]['dipilih'])->toBe(['Pisau'])
        ->and($tinjauan['rows'][1]['kunci'])->toBe(['Cangkul']);
});

test('tinjauan sesuai dengan skor: baris benar sama dengan bagian skor', function () {
    $kunci = matriksKota();
    $jawab = ['jawaban' => ['1' => 'Jakarta', '2' => 'Wellington', '3' => 'Wellington']];

    $tinjauan = KunciMenjodohkan::tinjauan($kunci, $jawab);
    $skor = (new ScoringService)->skorSoal('jodohkan', $jawab, $kunci);

    expect($tinjauan['total_benar'])->toBe(2)
        ->and($skor['skor'])->toBe(round($tinjauan['total_benar'] / $tinjauan['total'], 4));
});

test('teks pilihan yang mengandung koma tidak dipecah saat dibaca kembali', function () {
    $kunci = [
        'model' => '1',
        'type' => 'radio',
        'jawaban' => [
            ['#', 'PT. Intel, Tbk', 'PT. Telkom'],
            ['Prodesor', '1', '0'],
            ['Telekomunikasi', '0', '1'],
        ],
    ];

    $normal = KunciMenjodohkan::normalisasi($kunci);

    expect(KunciMenjodohkan::petakanJawaban(['1' => 'PT. Intel, Tbk'], $normal))
        ->toBe(['1' => ['PT. Intel, Tbk']])
        ->and((new ScoringService)->skorSoal('jodohkan', ['jawaban' => ['1' => 'PT. Intel, Tbk', '2' => 'PT. Telkom']], $kunci)['skor'])
        ->toBe(1.0);
});
