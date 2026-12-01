<?php

use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

uses(RefreshDatabase::class);

function adminImport(): User
{
    return User::create([
        'name' => 'Admin Import',
        'username' => 'adminimport',
        'email' => 'adminimport@sekolah.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'admin',
        'is_active' => true,
    ]);
}

function unggahXlsx(string $nama, array $rows): UploadedFile
{
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    foreach ($rows as $r => $row) {
        foreach (array_values($row) as $c => $value) {
            $sheet->setCellValue([$c + 1, $r + 1], $value);
        }
    }
    $path = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    $file = UploadedFile::fake()->create($nama, filesize($path));
    file_put_contents($file->getRealPath(), file_get_contents($path));
    unlink($path);

    return $file;
}

test('impor mapel dari xlsx membuat dan memperbarui mapel', function () {
    $this->actingAs(adminImport());

    $this->postJson(route('cbt.admin.master.mapel.import'), [
        'file_mapel' => unggahXlsx('mapel.xlsx', [
            ['Kode Mapel', 'Nama Mata Pelajaran', 'Singkatan'],
            ['MAT', 'Matematika', 'MTK'],
            ['BIN', 'Bahasa Indonesia', 'BIND'],
        ]),
    ])->assertOk()->assertJson(['success' => true, 'total' => 2]);

    $this->assertDatabaseHas('subjects', ['code' => 'MAT', 'name' => 'Matematika', 'short_name' => 'MTK']);
    $this->assertDatabaseHas('subjects', ['code' => 'BIN', 'name' => 'Bahasa Indonesia']);

    // Import ulang: kode sama memperbarui nama, bukan menggandakan.
    $this->postJson(route('cbt.admin.master.mapel.import'), [
        'file_mapel' => unggahXlsx('mapel2.xlsx', [
            ['Kode Mapel', 'Nama Mata Pelajaran', 'Singkatan'],
            ['MAT', 'Matematika SMA', 'MTK2'],
        ]),
    ])->assertOk()->assertJson(['success' => true, 'total' => 1]);

    expect(Subject::where('code', 'MAT')->count())->toBe(1)
        ->and(Subject::where('code', 'MAT')->value('name'))->toBe('Matematika SMA');
});

test('impor mapel menolak baris tanpa kode atau nama', function () {
    $this->actingAs(adminImport());

    $this->postJson(route('cbt.admin.master.mapel.import'), [
        'file_mapel' => unggahXlsx('mapel.xlsx', [
            ['Kode Mapel', 'Nama Mata Pelajaran', 'Singkatan'],
            ['', 'Tanpa Kode', ''],
            ['FIS', '', ''],
            ['BIO', 'Biologi', 'BIO'],
        ]),
    ])->assertOk()->assertJson(['success' => true, 'total' => 1]);

    $this->assertDatabaseHas('subjects', ['code' => 'BIO']);
    $this->assertDatabaseMissing('subjects', ['name' => 'Tanpa Kode']);
});

test('template mapel mengunduh xlsx', function () {
    $this->actingAs(adminImport());

    $res = $this->get(route('cbt.admin.master.mapel.template'))->assertOk();
    expect($res->headers->get('Content-Type'))->toContain('spreadsheetml');
});

test('impor jurusan dari xlsx membuat dan memperbarui jurusan', function () {
    $this->actingAs(adminImport());

    $this->postJson(route('cbt.admin.master.jurusan.import'), [
        'file_jurusan' => unggahXlsx('jurusan.xlsx', [
            ['Kode Jurusan', 'Nama Jurusan', 'Singkatan', 'Deskripsi'],
            ['TKJ', 'Teknik Komputer dan Jaringan', 'TKJ', 'Program keahlian TKJ'],
            ['MM', 'Multimedia', 'MM', ''],
        ]),
    ])->assertOk()->assertJson(['success' => true, 'total' => 2]);

    $this->assertDatabaseHas('majors', ['code' => 'TKJ', 'name' => 'Teknik Komputer dan Jaringan']);

    $this->postJson(route('cbt.admin.master.jurusan.import'), [
        'file_jurusan' => unggahXlsx('jurusan2.xlsx', [
            ['Kode Jurusan', 'Nama Jurusan', 'Singkatan', 'Deskripsi'],
            ['TKJ', 'TKJ Rekayasa Perangkat Lunak', 'TKJRPL', 'Update'],
        ]),
    ])->assertOk()->assertJson(['success' => true, 'total' => 1]);

    expect(\App\Models\Major::where('code', 'TKJ')->count())->toBe(1)
        ->and(\App\Models\Major::where('code', 'TKJ')->value('name'))->toBe('TKJ Rekayasa Perangkat Lunak');
});

test('impor kelas dari xlsx mencocokkan jurusan dan memperbarui kelas', function () {
    $this->actingAs(adminImport());
    \App\Models\Major::create(['code' => 'TKJ', 'name' => 'Teknik Komputer dan Jaringan']);

    $this->postJson(route('cbt.admin.master.kelas.import'), [
        'file_kelas' => unggahXlsx('kelas.xlsx', [
            ['Nama Kelas', 'Level', 'Jurusan'],
            ['X-A', '10', 'TKJ'],
            ['XI-B', '11', 'Tidak Ada'],
        ]),
    ])->assertOk()->assertJson(['success' => true, 'total' => 2]);

    $kelas = \App\Models\Classroom::where('name', 'X-A')->first();
    expect($kelas)->not->toBeNull()
        ->and($kelas->level)->toBe('10')
        ->and($kelas->major)->toBe('Teknik Komputer dan Jaringan');

    // Jurusan tak dikenal tetap membuat kelas tanpa major.
    $kelasB = \App\Models\Classroom::where('name', 'XI-B')->first();
    expect($kelasB->major_id)->toBeNull();
});

test('impor tahun pelajaran membuat tahun dengan dua semester', function () {
    $this->actingAs(adminImport());

    $this->post(route('cbt.admin.master.tahun.import'), [
        'file_tahun' => unggahXlsx('tahun.xlsx', [
            ['Tahun Pelajaran', 'Nama Tahun'],
            ['2025/2026', 'TP 2025/2026'],
        ]),
    ])->assertRedirect(route('cbt.admin.master.tahun.index'));

    $tahun = \App\Models\AcademicYear::where('year', '2025/2026')->first();
    expect($tahun)->not->toBeNull()
        ->and($tahun->semesters()->count())->toBe(2)
        ->and($tahun->semesters()->pluck('semester')->sort()->values()->all())->toBe(['ganjil', 'genap']);

    // Import ulang tahun yang sama tidak menggandakan.
    $this->post(route('cbt.admin.master.tahun.import'), [
        'file_tahun' => unggahXlsx('tahun2.xlsx', [
            ['Tahun Pelajaran', 'Nama Tahun'],
            ['2025/2026', 'TP 2025/2026'],
        ]),
    ]);
    expect(\App\Models\AcademicYear::where('year', '2025/2026')->count())->toBe(1);
});

test('impor guru dari file xlsx langsung', function () {
    $this->actingAs(adminImport());

    $this->postJson(route('cbt.admin.master.guru.import'), [
        'file_guru' => unggahXlsx('guru.xlsx', [
            ['No', 'ID Guru (Opsional)', 'Nama Lengkap Guru', 'NIP / NUPTK', 'Kode Guru', 'Username', 'Password'],
            ['1', '', 'Drs. Budi Santoso', '197001011990011001', 'BS', 'budisantoso', 'guru123'],
        ]),
    ])->assertOk()->assertJson(['success' => true, 'total' => 1]);

    $this->assertDatabaseHas('teachers', ['name' => 'DRS. BUDI SANTOSO', 'code' => 'BS']);
    $this->assertDatabaseHas('users', ['username' => 'budisantoso', 'role' => 'guru']);
});
