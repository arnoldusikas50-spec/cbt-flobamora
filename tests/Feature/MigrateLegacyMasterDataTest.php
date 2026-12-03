<?php

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('memulihkan siswa terhapus saat migrasi legacy memakai NIS yang sama', function () {
    $lama = Student::create([
        'name' => 'Siswa Lama',
        'nis' => '2025100',
    ]);
    $lama->delete();

    expect(Student::where('nis', '2025100')->exists())->toBeFalse();

    $path = sys_get_temp_dir().'/legacy_master_siswa.sql';
    file_put_contents(
        $path,
        "INSERT INTO `master_siswa` VALUES (1,NULL,NULL,NULL,'2025100','Siswa Legacy','L','legacy1',NULL,NULL,NULL,NULL,'Bandung');\n"
    );

    $this->artisan('cbt:migrate-master-legacy', ['--sql-file' => $path])->assertSuccessful();

    // Baris terhapus dipulihkan dan diperbarui, bukan digandakan atau gagal indeks.
    expect(Student::withTrashed()->where('nis', '2025100')->count())->toBe(1);

    $siswa = Student::where('nis', '2025100')->first();
    expect($siswa)->not->toBeNull()
        ->and($siswa->id)->toBe($lama->id)
        ->and($siswa->name)->toBe('SISWA LEGACY')
        ->and($siswa->birth_place)->toBe('Bandung');
});

it('memberi nomor peserta alternatif bila nomor dari data legacy milik siswa terhapus', function () {
    $terhapus = Student::create([
        'name' => 'Siswa Terhapus',
        'nis' => '2025102',
        'participant_number' => 'PES-2025101',
    ]);
    $terhapus->delete();

    $path = sys_get_temp_dir().'/legacy_master_siswa_nomor.sql';
    file_put_contents(
        $path,
        "INSERT INTO `master_siswa` VALUES (2,NULL,NULL,NULL,'2025101','Siswa Legacy','L','legacy2',NULL,NULL,NULL,NULL,'Kupang');\n"
    );

    $this->artisan('cbt:migrate-master-legacy', ['--sql-file' => $path])->assertSuccessful();

    // Nomor peserta 'PES-2025101' masih dipegang baris terhapus lain, jadi migrasi
    // memakai varian bebas alih-alih gagal di indeks unik.
    $siswa = Student::where('nis', '2025101')->first();
    expect($siswa)->not->toBeNull()
        ->and($siswa->participant_number)->toBe('PES-2025101-1')
        ->and(Student::withTrashed()->where('participant_number', 'PES-2025101')->count())->toBe(1);
});
