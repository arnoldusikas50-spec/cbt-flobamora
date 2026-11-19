<?php

use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('nama guru dan siswa disimpan dalam huruf kapital', function () {
    $guru = Teacher::create(['name' => '  budi santoso, s.pd  ']);
    $siswa = Student::create(['name' => 'ani lestari']);

    expect($guru->fresh()->name)->toBe('BUDI SANTOSO, S.PD')
        ->and($siswa->fresh()->name)->toBe('ANI LESTARI');

    $guru->update(['name' => 'Budi Santoso']);
    $siswa->update(['name' => 'Ani Lestari']);

    expect($guru->fresh()->name)->toBe('BUDI SANTOSO')
        ->and($siswa->fresh()->name)->toBe('ANI LESTARI');
});
