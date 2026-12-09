<?php

use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulAjarKegiatan;
use App\Models\Kurikulum\ModulAjarPertemuan;
use App\Models\Kurikulum\ModulAjarTp;
use App\Models\Kurikulum\ModulTemplate;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use App\Services\Kurikulum\ModulAjarPromptBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Lampiran dipecah menjadi empat panggilan kecil: materi ajar, LKPD, media,
 * serta refleksi + glosarium. Tiap panggilan hanya meminta satu bagian dan
 * hanya membawa skema bagian itu, supaya jawaban tidak kena batas token.
 */
function modulUntukLampiran(): ModulAjar
{
    $tp = (new TujuanPembelajaran())->forceFill([
        'deskripsi' => 'Menganalisis data cuaca lokal.',
        'materi_esensial' => 'Unsur cuaca dan iklim',
    ]);

    $pivot = (new ModulAjarTp())->forceFill(['urutan' => 1, 'jp_atp' => 2]);
    $pivot->setRelation('tujuanPembelajaran', $tp);

    $kegiatan = (new ModulAjarKegiatan())->forceFill([
        'urutan' => 2,
        'jenis' => 'inti',
        'tahap' => 'Menyelidiki',
        'isi' => ['produk' => 'Tabel data cuaca'],
    ]);

    $pertemuan = (new ModulAjarPertemuan())->forceFill(['nomor' => 1, 'judul' => 'Cuaca dan Iklim', 'jp' => 2]);
    $pertemuan->setRelation('kegiatan', collect([$kegiatan]));

    $template = (new ModulTemplate())->forceFill([
        'nama' => 'Dokumen Ajar Uji',
        'kerangka_profil' => 'profil_lulusan',
        'struktur' => ['bagian' => [['kunci' => 'lamp_materi', 'judul' => 'Lampiran Materi', 'sumber' => 'ai']]],
    ]);

    $model = (new ModelPembelajaran())->forceFill(['kode' => 'PBL', 'nama' => 'Problem Based Learning']);

    $modul = (new ModulAjar())->forceFill([
        'judul' => 'Cuaca Lokal',
        'fase' => 'E',
        'tingkat' => '10',
        'kktp' => 75,
        'konteks_tambahan' => 'Karakteristik siswa: beragam gaya belajar',
    ]);
    $modul->setRelation('subject', (new Subject())->forceFill(['name' => 'IPA']));
    $modul->setRelation('modulTp', collect([$pivot]));
    $modul->setRelation('pertemuan', collect([$pertemuan]));
    $modul->setRelation('modelPembelajaran', $model);
    $modul->setRelation('template', $template);

    return $modul;
}

test('setiap bagian lampiran punya prompt sendiri yang hanya meminta bagian itu', function () {
    $builder = new ModulAjarPromptBuilder();
    $modul = modulUntukLampiran();

    [$systemMateri, $materi] = $builder->materiAjar($modul);
    [, $lkpd] = $builder->lkpd($modul);
    [, $media] = $builder->media($modul);
    [, $refleksi] = $builder->refleksiGlosarium($modul);

    expect($materi)->toContain('"bagian"')
        ->and($materi)->not->toContain('"lkpd"')
        ->and($materi)->not->toContain('"media"')
        ->and($materi)->not->toContain('"refleksi"');

    expect($lkpd)->toContain('"lkpd"')
        ->and($lkpd)->not->toContain('"bagian"')
        ->and($lkpd)->not->toContain('"media"')
        ->and($lkpd)->not->toContain('"refleksi"');

    expect($media)->toContain('"media"')
        ->and($media)->not->toContain('"lkpd"')
        ->and($media)->not->toContain('"bagian"')
        ->and($media)->not->toContain('"refleksi"');

    expect($refleksi)->toContain('"refleksi"')
        ->and($refleksi)->toContain('"glosarium"')
        ->and($refleksi)->not->toContain('"lkpd"')
        ->and($refleksi)->not->toContain('"bagian"');

    // Empat panggilan berbeda, bukan satu prompt besar yang sama.
    expect(array_unique([$materi, $lkpd, $media, $refleksi]))->toHaveCount(4)
        ->and($systemMateri)->toBe(ModulAjarPromptBuilder::SYSTEM_KURIKULUM);
});

test('setiap prompt lampiran tetap membawa TP, standar template, dan konteks guru', function () {
    $builder = new ModulAjarPromptBuilder();
    $modul = modulUntukLampiran();

    $prompts = [
        $builder->materiAjar($modul)[1],
        $builder->lkpd($modul)[1],
        $builder->media($modul)[1],
        $builder->refleksiGlosarium($modul)[1],
    ];

    foreach ($prompts as $prompt) {
        expect($prompt)->toContain('Menganalisis data cuaca lokal.')
            ->and($prompt)->toContain('Dokumen Ajar Uji')
            ->and($prompt)->toContain('beragam gaya belajar');
    }

    // Data pertemuan hanya diperlukan LKPD, media, dan refleksi.
    expect($prompts[1])->toContain('Tabel data cuaca')
        ->and($prompts[2])->toContain('Tabel data cuaca')
        ->and($prompts[3])->toContain('tepat 5 pertanyaan guru dan 5 pertanyaan murid');
});
