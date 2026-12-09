<?php

use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use App\Services\Kurikulum\SebaranGeneratorService;

/**
 * Jalankan generator algoritmik (tanpa AI) untuk sejumlah TP.
 *
 * @return list<array<string, mixed>>
 */
function fallbackUnitsUntukTest(int $jumlahTp, int $totalMinggu, int $jpPerMinggu, int $nonEfektif = 0): array
{
    $tps = collect(range(1, max(1, $jumlahTp)))->map(function ($i) {
        $tp = new TujuanPembelajaran(['kode' => 'TP'.$i, 'deskripsi' => 'Deskripsi TP '.$i]);
        $tp->id = $i;

        return $tp;
    });

    $hasil = (new SebaranGeneratorService(new GeminiClient(), new AiKeyResolver()))->generate(
        new Subject(['name' => 'Matematika']),
        new User(),
        [
            'fase' => 'E',
            'tingkat' => '10',
            'semester' => 'ganjil',
            'jp_per_minggu' => $jpPerMinggu,
            'total_minggu_semester' => $totalMinggu,
            'minggu_tidak_efektif' => $nonEfektif,
            'fokus_materi' => '',
            'use_ai' => false,
        ],
        $jumlahTp === 0 ? collect() : $tps,
    );

    return $hasil['materi_units'];
}

it('tidak melebihi jp_efektif saat TP banyak dan JP sedikit', function () {
    // Dulu: 6 TP x lantai 2 JP = 12 JP, padahal jp_efektif hanya 10 JP.
    $units = fallbackUnitsUntukTest(6, 10, 1);

    expect(collect($units)->sum('alokasi_jp'))->toBe(10)
        ->and(collect($units)->count())->toBe(6);
});

it('membagi JP fallback sama persis dengan jp_efektif untuk TP yang sedikit', function () {
    $units = fallbackUnitsUntukTest(3, 13, 4); // 13 x 4 = 52 JP

    expect(collect($units)->sum('alokasi_jp'))->toBe(52)
        ->and(collect($units)->pluck('alokasi_jp')->all())->toBe([18, 17, 17]);
});

it('menjaga total JP fallback tetap sama saat sisa pembagian tidak bulat', function () {
    $units = fallbackUnitsUntukTest(7, 10, 1); // 10 JP untuk 7 TP

    expect(collect($units)->sum('alokasi_jp'))->toBe(10)
        ->and(collect($units)->every(fn ($u) => $u['alokasi_jp'] >= 1))->toBeTrue();
});

it('memberi seluruh jp_efektif ke satu unit saat tidak ada TP', function () {
    $units = fallbackUnitsUntukTest(0, 13, 4);

    expect($units)->toHaveCount(1)
        ->and($units[0]['alokasi_jp'])->toBe(52);
});

it('menghitung jumlah pertemuan fallback dari JP hasil pembagian', function () {
    $units = fallbackUnitsUntukTest(3, 13, 4);

    expect(collect($units)->pluck('jumlah_pertemuan')->all())->toBe([5, 5, 5]);
});
