<?php

use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use App\Services\Document\ExcelExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('ekspor siswa format pdf menghasilkan berkas PDF asli (Penyelarasan S4)', function () {
    Storage::fake('local');

    $admin = User::create([
        'name' => 'PDF Admin',
        'username' => 'pdfadmin',
        'email' => 'pdfadmin@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $kelas = Classroom::create(['name' => 'X IPA 1', 'level' => 10]);
    Student::create([
        'name' => 'Siswa Uji PDF',
        'nis' => '99001',
        'classroom_id' => $kelas->id,
    ]);

    $result = app(ExcelExportService::class)->process([
        'user' => $admin,
        'module' => 'siswa',
        'format' => 'pdf',
        'filters' => [],
    ]);

    expect($result['success'])->toBeTrue()
        ->and($result['export'])->not->toBeNull()
        ->and($result['export']->status)->toBe('completed')
        ->and($result['export']->file_path)->toEndWith('.pdf');

    Storage::disk('local')->assertExists($result['export']->file_path);
    $isi = Storage::disk('local')->get($result['export']->file_path);
    expect(substr($isi, 0, 5))->toBe('%PDF-');
});
