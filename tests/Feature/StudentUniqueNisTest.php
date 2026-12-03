<?php

use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menolak NIS ganda di tingkat database', function () {
    Student::create(['name' => 'Siswa Satu', 'nis' => '12345']);

    expect(fn () => Student::create(['name' => 'Siswa Dua', 'nis' => '12345']))
        ->toThrow(QueryException::class);

    expect(Student::where('nis', '12345')->count())->toBe(1);
});

it('mengizinkan beberapa siswa tanpa NIS', function () {
    Student::create(['name' => 'Tanpa NIS Satu', 'nis' => null]);
    Student::create(['name' => 'Tanpa NIS Dua', 'nis' => null]);

    expect(Student::whereNull('nis')->count())->toBe(2);
});

it('menyimpan NIS yang berbeda-beda', function () {
    Student::create(['name' => 'Siswa A', 'nis' => '1001']);
    Student::create(['name' => 'Siswa B', 'nis' => '1002']);

    expect(Student::count())->toBe(2);
});

it('tetap menolak NIS yang dipegang siswa ter-soft-delete', function () {
    $lama = Student::create(['name' => 'Siswa Lama', 'nis' => '12346']);
    $lama->delete();

    // Soft delete tidak mengosongkan indeks unik, jadi NIS itu belum bebas.
    expect(fn () => Student::create(['name' => 'Siswa Baru', 'nis' => '12346']))
        ->toThrow(QueryException::class);

    expect(Student::withTrashed()->where('nis', '12346')->count())->toBe(1);
});

it('memulihkan baris terhapus lewat saveOrRestore', function () {
    $lama = Student::create(['name' => 'Siswa Lama', 'nis' => '12347']);
    $lama->delete();

    $baris = Student::withTrashed()->firstOrNew(['nis' => '12347']);
    $baris->fill(['name' => 'Siswa Pulih']);
    $baris->saveOrRestore();

    expect($baris->id)->toBe($lama->id)
        ->and(Student::withTrashed()->where('nis', '12347')->count())->toBe(1)
        ->and(Student::where('nis', '12347')->value('name'))->toBe('SISWA PULIH');
});
