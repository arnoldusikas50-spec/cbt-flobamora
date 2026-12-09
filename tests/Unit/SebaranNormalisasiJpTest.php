<?php

use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use App\Services\Kurikulum\SebaranGeneratorService;

/**
 * Panggil normalisasiUnits (private) untuk menguji total JP hasil normalisasi.
 *
 * @param  list<int>  $alokasi  alokasi_jp mentah dari AI per unit
 * @return list<array<string, mixed>>
 */
function normalisasiUnitsUntukTest(array $alokasi, int $jpEfektif, int $jpMinggu = 4): array
{
    $service = new SebaranGeneratorService(new GeminiClient(), new AiKeyResolver());
    $method = new ReflectionMethod($service, 'normalisasiUnits');

    $units = array_map(fn ($jp, $i) => [
        'nama_unit' => 'Unit '.($i + 1),
        'lingkup_materi' => '',
        'tingkat_kesulitan' => 'sedang',
        'alokasi_jp' => $jp,
        'jumlah_pertemuan' => 1,
        'tp_ids' => [$i + 1],
        'daftar_tp' => [],
    ], $alokasi, array_keys($alokasi));

    return $method->invoke($service, $units, $jpEfektif, $jpMinggu);
}

it('menjaga total JP unit sama persis dengan jp_efektif', function () {
    $hasil = normalisasiUnitsUntukTest([8, 8, 8], 52);

    expect(collect($hasil)->sum('alokasi_jp'))->toBe(52);
});

it('membetulkan selisih pembulatan per unit yang dulu hilang', function () {
    // Pembulatan lama: round(3.33) = 3 untuk tiga unit -> total 9, bukan 10.
    $hasil = normalisasiUnitsUntukTest([1, 1, 1], 10);

    expect(collect($hasil)->sum('alokasi_jp'))->toBe(10)
        ->and(collect($hasil)->pluck('alokasi_jp')->sort()->values()->all())->toBe([3, 3, 4]);
});

it('membetulkan sisa JP saat lantai 2 JP membuat total kurang', function () {
    // Lima unit bobot 1, 11 JP: lantai 2 x 5 = 10, sisa 1 JP harus tetap terbagi.
    $hasil = normalisasiUnitsUntukTest([1, 1, 1, 1, 1], 11);

    expect(collect($hasil)->sum('alokasi_jp'))->toBe(11)
        ->and(collect($hasil)->min('alokasi_jp'))->toBeGreaterThanOrEqual(2);
});

it('menurunkan lantai JP bila jumlah unit melebihi total JP efektif', function () {
    $hasil = normalisasiUnitsUntukTest(array_fill(0, 12, 1), 10);

    expect(collect($hasil)->sum('alokasi_jp'))->toBe(10)
        ->and(collect($hasil)->max('alokasi_jp'))->toBe(1);
});

it('menghitung ulang jumlah pertemuan dari JP hasil normalisasi', function () {
    $hasil = normalisasiUnitsUntukTest([7, 3], 21, 4);

    expect(collect($hasil)->sum('alokasi_jp'))->toBe(21)
        ->and(collect($hasil)->pluck('jumlah_pertemuan')->all())
        ->toBe([4, 2]); // ceil(14/4) & ceil(7/4)
});
