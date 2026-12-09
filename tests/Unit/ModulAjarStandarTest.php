<?php

use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulTemplate;
use App\Services\Kurikulum\ModulAjarLinter;
use App\Services\Kurikulum\ModulAjarPromptBuilder;

function modulUji(string $konteks = ''): ModulAjar
{
    $modul = new ModulAjar([
        'judul' => 'Ekonomi Kelas X',
        'subject_id' => 1,
        'konteks_tambahan' => $konteks,
        'bagian' => [],
    ]);

    $modul->setRelation('template', new ModulTemplate([
        'kode' => 'pm-ubd',
        'nama' => 'Modul Ajar Pembelajaran Mendalam (UbD)',
        'kerangka_profil' => 'profil_lulusan',
        'struktur' => [
            'bagian' => [
                ['kunci' => 'identifikasi', 'judul' => 'B. IDENTIFIKASI', 'sumber' => 'ai'],
                ['kunci' => 'glosarium', 'judul' => 'G. GLOSARIUM', 'sumber' => 'ai'],
                ['kunci' => 'lamp_soal', 'judul' => 'Lampiran 1.c Soal Sumatif', 'sumber' => 'bank_soal'],
            ],
        ],
    ]));
    $modul->setRelation('pertemuan', collect());
    $modul->setRelation('lampiran', collect());

    return $modul;
}

it('menyisipkan struktur template ke blok standar prompt', function () {
    $standar = (new ModulAjarPromptBuilder())->standar(modulUji());

    expect($standar)->toContain('Modul Ajar Pembelajaran Mendalam (UbD)')
        ->and($standar)->toContain('profil_lulusan')
        ->and($standar)->toContain('B. IDENTIFIKASI')
        ->and($standar)->toContain('G. GLOSARIUM');
});

it('mengurai konteks tambahan menjadi kunci dan nilai', function () {
    $konteks = (new ModulAjarPromptBuilder())->konteks(
        modulUji('Standar: Pembelajaran Mendalam 2026 | Karakteristik siswa: visual | catatan bebas')
    );

    expect($konteks['standar'])->toBe('Pembelajaran Mendalam 2026')
        ->and($konteks['karakteristik siswa'])->toBe('visual')
        ->and($konteks['catatan'])->toBe('catatan bebas');
});

it('mengembalikan teks konteks kosong bila tidak ada data guru', function () {
    expect((new ModulAjarPromptBuilder())->konteksTeks(modulUji()))
        ->toBe('Tidak ada konteks tambahan dari guru.');
});

it('melaporkan bagian template yang belum terisi dan melewati bagian bank soal', function () {
    $masalah = (new ModulAjarLinter())->periksa(modulUji());

    expect($masalah)->toHaveCount(2)
        ->and($masalah[0])->toContain("'B. IDENTIFIKASI'")
        ->and($masalah[1])->toContain("'G. GLOSARIUM'");
});
