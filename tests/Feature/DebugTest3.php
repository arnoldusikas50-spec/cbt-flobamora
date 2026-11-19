<?php

use App\Models\User;
use App\Models\Classroom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

function debugCsvSiswa(string $path, array $baris): void
{
    $handle = fopen($path, 'w');
    fputcsv($handle, ['nama', 'nis', 'nisn', 'username', 'password', 'jenis_kelamin', 'kelas']);
    foreach ($baris as $barisData) {
        fputcsv($handle, $barisData);
    }
    fclose($handle);
}

function debugUnggahFile(string $path, string $nama): \Illuminate\Http\UploadedFile
{
    $content = file_get_contents($path);
    $file = \Illuminate\Http\UploadedFile::fake()->create($nama, strlen($content));
    file_put_contents($file->getRealPath(), $content);
    return $file;
}

it('mengimpor berkas CSV siswa berhasil', function () {
    $user = User::create([
        'name' => 'Doc Admin',
        'username' => 'debugadmin3',
        'email' => 'debugadmin3@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);
    $classroom = Classroom::create(['name' => 'X IPA 1', 'level' => 10]);
    $this->actingAs($user);

    $path = sys_get_temp_dir().'/debug_doc_import_siswa3.csv';
    debugCsvSiswa($path, [
        ['1', 'Achmad Rifai', '999001', '0081234567', '999001', 'siswa123', 'L', 'X IPA 1'],
    ]);

    // Check CSV content before upload
    echo "CSV file exists: ".(file_exists($path) ? 'yes' : 'no')."\n";
    echo "CSV content: ".file_get_contents($path)."\n";

    $file = debugUnggahFile($path, 'siswa.csv');

    echo "UploadedFile real path: ".$file->getRealPath()."\n";
    echo "UploadedFile size: ".$file->getSize()."\n";
    echo "UploadedFile content: ".file_get_contents($file->getRealPath())."\n";

    $response = $this->post(route('cbt.documents.import'), [
        'module' => 'siswa',
        'file' => $file,
    ]);

    echo "Session success: ".var_export(session('success'), true)."\n";
    echo "Session error: ".var_export(session('error'), true)."\n";

    $response->assertSessionHas('success');
});
