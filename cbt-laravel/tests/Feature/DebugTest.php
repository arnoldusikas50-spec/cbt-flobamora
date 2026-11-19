<?php

use App\Models\User;
use App\Models\Classroom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

it('debug: check config and import flow', function () {
    $user = User::create([
        'name' => 'Debug',
        'username' => 'debug',
        'email' => 'debug@test.com',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);
    $classroom = Classroom::create(['name' => 'X IPA 1', 'level' => 10]);
    $this->actingAs($user);

    // Check config
    $importModules = config('document.import_modules');
    echo "Import modules: ".json_encode($importModules)."\n";
    echo "Max import size: ".config('document.max_import_size')."\n";
    echo "Use queue: ".var_export(config('document.use_queue'), true)."\n";

    // Create CSV file
    $path = sys_get_temp_dir().'/debug_test_csv.csv';
    $handle = fopen($path, 'w');
    fputcsv($handle, ['nama', 'nis', 'nisn', 'username', 'password', 'jenis_kelamin', 'kelas']);
    fputcsv($handle, ['Achmad Rifai', 999001, '0081234567', '999001', 'siswa123', 'L', 'X IPA 1']);
    fclose($handle);

    $content = file_get_contents($path);
    $file = \Illuminate\Http\UploadedFile::fake()->create('siswa.csv', strlen($content));
    file_put_contents($file->getRealPath(), $content);

    // Make the request
    $response = $this->post(route('cbt.documents.import'), [
        'module' => 'siswa',
        'file' => $file,
    ]);

    echo "Response status: ".$response->getStatusCode()."\n";
    echo "Session success: ".var_export(session('success'), true)."\n";
    echo "Session error: ".var_export(session('error'), true)."\n";
    echo "Session input: ".var_export(session('input'), true)."\n";
    echo "Students count: ".\App\Models\Student::count()."\n";

    $response->assertStatus(302);
});
