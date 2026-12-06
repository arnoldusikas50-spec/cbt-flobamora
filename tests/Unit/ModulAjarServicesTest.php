<?php

use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulAjarPertemuan;
use App\Services\Kurikulum\AlokasiWaktuService;
use App\Services\Kurikulum\SintaksPlanner;

it('membagi tahap sintaks dan mengunci total menit sama persis dengan JP kali menit per JP', function () {
    $planner = new SintaksPlanner();

    $model = new ModelPembelajaran([
        'kode' => 'pjbl',
        'nama' => 'Project-Based Learning (PjBL)',
        'sintaks' => [
            ['urutan' => 1, 'nama' => 'Pertanyaan mendasar', 'pengalaman' => ['memahami'], 'bobot_waktu' => 15],
            ['urutan' => 2, 'nama' => 'Desain rencana proyek', 'pengalaman' => ['memahami'], 'bobot_waktu' => 15],
            ['urutan' => 3, 'nama' => 'Menyusun jadwal', 'pengalaman' => ['memahami'], 'bobot_waktu' => 10],
            ['urutan' => 4, 'nama' => 'Memonitor proyek', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 25],
            ['urutan' => 5, 'nama' => 'Menguji hasil', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 20],
            ['urutan' => 6, 'nama' => 'Evaluasi pengalaman', 'pengalaman' => ['merefleksi'], 'bobot_waktu' => 15],
        ],
    ]);

    $p1 = new ModulAjarPertemuan(['nomor' => 1, 'jp' => 2]);
    $p1->id = 1;
    $p2 = new ModulAjarPertemuan(['nomor' => 2, 'jp' => 3]);
    $p2->id = 2;

    $pembagian = $planner->bagiTahapKePertemuan(collect([$p1, $p2]), $model);

    expect($pembagian[1])->not->toBeEmpty()
        ->and($pembagian[2])->not->toBeEmpty()
        ->and(count($pembagian[1]) + count($pembagian[2]))->toBe(6);

    $slotP1 = $planner->susunAnggaranMenit(2, 45, $pembagian[1]);
    $slotP2 = $planner->susunAnggaranMenit(3, 45, $pembagian[2]);

    expect(collect($slotP1)->sum('menit'))->toBe(90)
        ->and(collect($slotP1)->where('jenis', 'selingan')->count())->toBe(1)
        ->and(collect($slotP2)->sum('menit'))->toBe(135)
        ->and(collect($slotP2)->where('jenis', 'selingan')->count())->toBe(2);
});

it('memformat identitas alokasi waktu dari daftar pertemuan modul', function () {
    $alokasi = new AlokasiWaktuService();

    $modul = new ModulAjar(['menit_per_jp' => 45, 'total_jp' => 5]);
    $p1 = new ModulAjarPertemuan(['nomor' => 1, 'jp' => 2]);
    $p2 = new ModulAjarPertemuan(['nomor' => 2, 'jp' => 3]);
    $modul->setRelation('pertemuan', collect([$p1, $p2]));

    expect($alokasi->formatIdentitasAlokasi($modul))
        ->toBe('5 JP × 45 menit (2 pertemuan: 2 JP + 3 JP)');
});
