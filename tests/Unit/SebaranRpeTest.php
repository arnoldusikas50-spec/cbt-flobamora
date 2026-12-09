<?php

use App\Models\Subject;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use App\Services\Kurikulum\SebaranGeneratorService;

function sebaranRpe(int $nonEfektif, int $totalMinggu = 18, int $jpPerMinggu = 4): array
{
    $service = new SebaranGeneratorService(new GeminiClient(), new AiKeyResolver());

    return $service->generate(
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
        collect(),
    );
}

it('menyusun RPE tanpa pekan non-efektif', function () {
    $rpe = sebaranRpe(0)['rpe_data'];

    expect(collect($rpe)->sum('total_minggu'))->toBe(18)
        ->and(collect($rpe)->sum('minggu_efektif'))->toBe(18)
        ->and(collect($rpe)->where('kegiatan_non_efektif', '!=', '-'))->toBeEmpty();
});

it('menempatkan dua pekan non-efektif di awal dan akhir semester', function () {
    $rpe = sebaranRpe(2)['rpe_data'];

    expect(collect($rpe)->sum('total_minggu'))->toBe(18)
        ->and(collect($rpe)->sum('minggu_efektif'))->toBe(16)
        ->and($rpe[0]['kegiatan_non_efektif'])->toContain('MPLS')
        ->and($rpe[count($rpe) - 1]['kegiatan_non_efektif'])->toContain('Asesmen Akhir Semester');
});

it('menyebarkan seluruh lima pekan non-efektif tanpa ada yang terbuang', function () {
    $hasil = sebaranRpe(5);
    $rpe = $hasil['rpe_data'];

    $totalMinggu = collect($rpe)->sum('total_minggu');
    $mingguEfektif = collect($rpe)->sum('minggu_efektif');
    $mingguNonEfektif = collect($rpe)->sum(fn ($row) => (int) $row['total_minggu'] - (int) $row['minggu_efektif']);

    expect($totalMinggu)->toBe(18)
        ->and($mingguEfektif)->toBe(13)
        ->and($mingguNonEfektif)->toBe(5)
        // Konsisten dengan kolom sebaran: jp_efektif = minggu_efektif x jp/pekan.
        ->and($mingguEfektif * 4)->toBe(52)
        // Tidak lagi menumpuk di dua bulan saja.
        ->and(collect($rpe)->filter(fn ($row) => (int) $row['minggu_efektif'] < (int) $row['total_minggu'])->count())->toBe(5);

    foreach ($rpe as $row) {
        expect((int) $row['minggu_efektif'])->toBeGreaterThanOrEqual(0)
            ->and((int) $row['minggu_efektif'])->toBeLessThanOrEqual((int) $row['total_minggu']);
    }
});

it('menjaga minimal satu pekan efektif saat seluruh pekan ditandai non-efektif', function () {
    $rpe = sebaranRpe(10, 10, 2)['rpe_data'];

    expect(collect($rpe)->sum('total_minggu'))->toBe(10)
        ->and(collect($rpe)->sum('minggu_efektif'))->toBe(1);
});
