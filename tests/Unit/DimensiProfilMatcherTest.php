<?php

use App\Services\Kurikulum\DimensiProfilMatcher;

function dimensiSah(): array
{
    return [
        ['nama' => 'Penalaran Kritis', 'deskripsi' => 'Menganalisis informasi dan bukti.'],
        ['nama' => 'Kreativitas', 'deskripsi' => 'Menghasilkan gagasan baru.'],
        ['nama' => 'Kolaborasi', 'deskripsi' => 'Bekerja sama dalam kelompok.'],
        ['nama' => 'Kemandirian', 'deskripsi' => 'Bertanggung jawab atas belajarnya.'],
        ['nama' => 'Komunikasi', 'deskripsi' => 'Menyampaikan gagasan dengan jelas.'],
    ];
}

it('mempertahankan nama resmi dan isi AI saat nama persis sama', function () {
    $hasil = (new DimensiProfilMatcher())->saring([
        ['dimensi' => 'Kolaborasi', 'indikator_pemilihan' => 'Bekerja dalam kelompok', 'alasan' => 'Aktivitas inti berkelompok'],
    ], dimensiSah());

    expect($hasil)->toHaveCount(1)
        ->and($hasil[0]['dimensi'])->toBe('Kolaborasi')
        ->and($hasil[0]['indikator_pemilihan'])->toBe('Bekerja dalam kelompok')
        ->and($hasil[0]['alasan'])->toBe('Aktivitas inti berkelompok');
});

it('memetakan nama yang mirip ke nama resmi', function () {
    $hasil = (new DimensiProfilMatcher())->saring([
        ['dimensi' => 'Penalar Kritis', 'indikator_pemilihan' => 'Menilai argumen', 'alasan' => 'Analisis bukti'],
        ['dimensi' => '  kolaborasi ', 'indikator_pemilihan' => 'Berbagi peran', 'alasan' => 'Kerja tim'],
    ], dimensiSah());

    expect($hasil[0]['dimensi'])->toBe('Penalaran Kritis')
        ->and($hasil[0]['indikator_pemilihan'])->toBe('Menilai argumen')
        ->and($hasil[1]['dimensi'])->toBe('Kolaborasi');
});

it('memakai cadangan dimensi resmi bila tidak ada nama yang cocok', function () {
    $hasil = (new DimensiProfilMatcher())->saring([
        ['dimensi' => 'Wawasan Global', 'indikator_pemilihan' => 'Membuka usaha', 'alasan' => 'Jiwa usaha'],
    ], dimensiSah(), 'Ekonomi Kelas X');

    expect($hasil)->toHaveCount(3)
        ->and($hasil[0]['dimensi'])->toBe('Penalaran Kritis')
        ->and($hasil[0]['indikator_pemilihan'])->toContain('Ekonomi Kelas X')
        ->and($hasil[0]['alasan'])->toBe('Menganalisis informasi dan bukti.');
});

it('menerima variasi ejaan yang dekat', function () {
    $hasil = (new DimensiProfilMatcher())->saring([
        ['dimensi' => 'Berpikir Kritis', 'indikator_pemilihan' => 'Menilai argumen', 'alasan' => 'Analisis bukti'],
    ], dimensiSah());

    expect($hasil[0]['dimensi'])->toBe('Penalaran Kritis')
        ->and($hasil[0]['indikator_pemilihan'])->toBe('Menilai argumen');
});

it('tidak mengembalikan daftar kosong saat semua nama ditolak', function () {
    $hasil = (new DimensiProfilMatcher())->saring([
        ['dimensi' => 'Wawasan Global', 'indikator_pemilihan' => 'A', 'alasan' => 'B'],
        ['dimensi' => 'Nalar Bebas', 'indikator_pemilihan' => 'C', 'alasan' => 'D'],
    ], dimensiSah());

    expect($hasil)->not->toBeEmpty();
});

it('membatasi hasil paling banyak lima dimensi', function () {
    $mentah = array_map(fn ($d) => [
        'dimensi' => $d['nama'],
        'indikator_pemilihan' => 'Indikator',
        'alasan' => 'Alasan',
    ], dimensiSah());

    expect((new DimensiProfilMatcher())->saring($mentah, dimensiSah()))->toHaveCount(5);
});

it('mempertahankan keluaran AI bila daftar resmi kosong', function () {
    $hasil = (new DimensiProfilMatcher())->saring([
        ['dimensi' => 'Wirausaha Mandiri', 'indikator_pemilihan' => 'A', 'alasan' => 'B'],
    ], []);

    expect($hasil)->toHaveCount(1)
        ->and($hasil[0]['dimensi'])->toBe('Wirausaha Mandiri');
});
