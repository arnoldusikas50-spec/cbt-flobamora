<?php

use App\Models\Kurikulum\TujuanPembelajaran;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use App\Services\Kurikulum\SebaranGeneratorService;

function sebaranTpUji(int $id, string $kode, string $deskripsi): TujuanPembelajaran
{
    $tp = new TujuanPembelajaran();
    $tp->id = $id;
    $tp->kode = $kode;
    $tp->deskripsi = $deskripsi;

    return $tp;
}

function normalisasiDenganTp(array $units, $tpList, int $jpEfektif = 32): array
{
    $service = new SebaranGeneratorService(new GeminiClient(), new AiKeyResolver());
    $method = new ReflectionMethod($service, 'normalisasiUnits');

    return $method->invoke($service, $units, $jpEfektif, 4, $tpList);
}

it('membuang id TP karangan AI dan memakai rumusan resmi', function () {
    $tp = collect([
        sebaranTpUji(11, '10.1', 'Rumusan resmi satu'),
        sebaranTpUji(12, '10.2', 'Rumusan resmi dua'),
    ]);

    $hasil = normalisasiDenganTp([[
        'nama_unit' => 'Unit AI',
        'lingkup_materi' => '',
        'tingkat_kesulitan' => 'sedang',
        'alokasi_jp' => 8,
        'jumlah_pertemuan' => 2,
        'tp_ids' => [11, 999, 11],
        'daftar_tp' => [
            ['kode' => '10.2', 'deskripsi' => 'Teks karangan model'],
            ['kode' => '99.9', 'deskripsi' => 'TP yang tidak ada'],
        ],
    ]], $tp);

    expect($hasil[0]['tp_ids'])->toBe([11])
        ->and($hasil[0]['daftar_tp'])->toBe([
            ['kode' => '10.1', 'deskripsi' => 'Rumusan resmi satu'],
        ])
        ->and(array_sum(array_column($hasil, 'alokasi_jp')))->toBe(32);
});

it('mencocokkan TP lewat kode resmi saat AI hanya mengisi daftar_tp', function () {
    $tp = collect([
        sebaranTpUji(11, '10.1', 'Rumusan resmi satu'),
        sebaranTpUji(12, '10.2', 'Rumusan resmi dua'),
    ]);

    $hasil = normalisasiDenganTp([[
        'nama_unit' => 'Unit AI',
        'lingkup_materi' => '',
        'tingkat_kesulitan' => 'sedang',
        'alokasi_jp' => 4,
        'jumlah_pertemuan' => 1,
        'tp_ids' => ['bukan-angka'],
        'daftar_tp' => [
            ['kode' => '10.2', 'deskripsi' => 'Teks karangan model'],
        ],
    ]], $tp);

    expect($hasil[0]['tp_ids'])->toBe([12])
        ->and($hasil[0]['daftar_tp'])->toBe([
            ['kode' => '10.2', 'deskripsi' => 'Rumusan resmi dua'],
        ]);
});

it('mengosongkan TP unit yang seluruhnya di luar daftar resmi', function () {
    $tp = collect([sebaranTpUji(11, '10.1', 'Rumusan resmi satu')]);

    $hasil = normalisasiDenganTp([[
        'nama_unit' => 'Unit AI',
        'lingkup_materi' => '',
        'tingkat_kesulitan' => 'sedang',
        'alokasi_jp' => 4,
        'jumlah_pertemuan' => 1,
        'tp_ids' => [404],
        'daftar_tp' => [['kode' => '99.9', 'deskripsi' => 'Tidak ada']],
    ]], $tp);

    expect($hasil[0]['tp_ids'])->toBe([])
        ->and($hasil[0]['daftar_tp'])->toBe([]);
});
