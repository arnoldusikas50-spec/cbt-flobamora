<?php

use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

function buatAdmin(string $username = 'importadmin'): User
{
    return User::create([
        'name' => 'Admin Impor',
        'username' => $username,
        'email' => $username.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);
}

function buatKelas(): Classroom
{
    return Classroom::create(['name' => 'X IPA 1', 'level' => 10]);
}

/**
 * Bangkitkan berkas .xlsx murni (ZIP + XML) tanpa pustaka pihak ketiga.
 */
function buatXlsxSiswa(string $path, array $baris): void
{
    $shared = [];
    $sstXml = '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
    foreach ($baris as $barisData) {
        foreach ($barisData as $sel) {
            if (! is_string($sel) || ! array_key_exists($sel, $shared)) {
                if (is_string($sel)) {
                    $shared[$sel] = count($shared);
                    $sstXml .= '<si><t>'.htmlspecialchars($sel, ENT_XML1 | ENT_SUBSTITUTE | ENT_HTML401).'</t></si>';
                }
            }
        }
    }
    $sstXml .= '</sst>';

    $sheetXml = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
    foreach ($baris as $rIdx => $barisData) {
        $sheetXml .= '<row r="'.($rIdx + 1).'">';
        foreach ($barisData as $cIdx => $sel) {
            $col = substr('ABCDEFGHIJKLMNOPQRSTUVWXYZ', $cIdx, 1);
            $ref = $col.($rIdx + 1);
            if (is_string($sel) && array_key_exists($sel, $shared)) {
                $sheetXml .= '<c r="'.$ref.'" t="s"><v>'.$shared[$sel].'</v></c>';
            } elseif (is_string($sel) && $sel !== '') {
                $sheetXml .= '<c r="'.$ref.'" t="inlineStr"><is><t>'.htmlspecialchars($sel, ENT_XML1 | ENT_SUBSTITUTE | ENT_HTML401).'</t></is></c>';
            } elseif ($sel !== '' && $sel !== null) {
                $sheetXml .= '<c r="'.$ref.'"><v>'.$sel.'</v></c>';
            }
        }
        $sheetXml .= '</row>';
    }
    $sheetXml .= '</sheetData></worksheet>';

    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
 <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
 <Default Extension="xml" ContentType="application/xml"/>
 <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
 <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
 <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
</Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
 <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
 <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
 <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>');
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
 <sheets><sheet name="Sheet1" sheetId="1" r:id="rId1" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"/></sheets>
</workbook>');
    $zip->addFromString('xl/sharedStrings.xml', $sstXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
    $zip->close();
}

function unggahFile(string $path, string $nama): UploadedFile
{
    $content = file_get_contents($path);
    $file = UploadedFile::fake()->create($nama, strlen($content));
    file_put_contents($file->getRealPath(), $content);

    return $file;
}

describe('Impor siswa master (xlsx / csv / xls)', function () {
    beforeEach(function () {
        $this->admin = buatAdmin();
        $this->kelas = buatKelas();
        $this->actingAs($this->admin);
    });

    it('mengimpor berkas .xlsx dengan header nama kolom', function () {
        $path = sys_get_temp_dir().'/import_siswa.xlsx';
        buatXlsxSiswa($path, [
            ['No', 'ID Siswa (Opsional)', 'Nama Lengkap Siswa', 'NIS', 'NISN', 'Username', 'Password', 'Jenis Kelamin (L/P)'],
            ['1', '', 'ACHMAD RIFAI', '2025001', '0081234567', '2025001', 'siswa123', 'L'],
            ['2', '', 'Bella Ananda', '2025002', '0081234568', '2025002', 'siswa123', 'P'],
        ]);

        $response = $this->post(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->kelas->id,
            'file_siswa' => unggahFile($path, 'siswa.xlsx'),
        ]);

        $response->assertSessionHas('success');
        expect(Student::where('classroom_id', $this->kelas->id)->count())->toBe(2);
        expect(Student::where('nis', '2025001')->value('name'))->toBe('ACHMAD RIFAI');
        expect(Student::where('nis', '2025002')->value('gender'))->toBe('P');
        expect(User::where('username', '2025001')->exists())->toBeTrue();
    });

    it('mengimpor berkas .xlsx tanpa header (pakai posisi urutan template)', function () {
        $path = sys_get_temp_dir().'/import_siswa_nohdr.xlsx';
        buatXlsxSiswa($path, [
            ['', '', 'CICI HALIM', '2025003', '0081234569', 'cici', 'cici123', 'P'],
        ]);

        $this->post(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->kelas->id,
            'file_siswa' => unggahFile($path, 'siswa.xlsx'),
        ])->assertSessionHas('success');

        expect(Student::where('nis', '2025003')->value('name'))->toBe('CICI HALIM');
        expect(User::where('username', 'cici')->exists())->toBeTrue();
        expect(Student::where('nis', '2025003')->value('gender'))->toBe('P');
    });

    it('mengimpor berkas .csv', function () {
        $path = sys_get_temp_dir().'/import_siswa.csv';
        file_put_contents($path, "No,Nama Lengkap Siswa,NIS,NISN,Username,Password,Jenis Kelamin (L/P)\n1,Deni Setiawan,2025004,0081234570,deni,deni123,L\n");

        $this->post(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->kelas->id,
            'file_siswa' => unggahFile($path, 'siswa.csv'),
        ])->assertSessionHas('success');

        expect(Student::where('nis', '2025004')->value('name'))->toBe('DENI SETIAWAN');
    });

    it('menolak berkas .xls biner asli (BIFF) dengan pesan yang jelas', function () {
        $path = sys_get_temp_dir().'/import_siswa.xls';
        file_put_contents($path, "\xD0\xCF\x11\xE0\x1A\xE1\x00\x00".str_repeat("\0", 100));

        $this->post(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->kelas->id,
            'file_siswa' => unggahFile($path, 'siswa.xls'),
        ])->assertSessionHas('error');

        expect(Student::count())->toBe(0);
    });

    it('menolak impor tanpa berkas atau tanpa kelas', function () {
        $this->post(route('cbt.admin.master.siswa.import'), ['classroom_id' => $this->kelas->id])
            ->assertSessionHas('error');

        $tmpCsv = sys_get_temp_dir().'/import_x.csv';
        file_put_contents($tmpCsv, "No,Nama,NIS\n1,A,1\n");
        $this->post(route('cbt.admin.master.siswa.import'), ['file_siswa' => unggahFile($tmpCsv, 'x.csv')])
            ->assertSessionHasErrors('classroom_id');

        expect(Student::count())->toBe(0);
    });

    it('baris tanpa nama atau NIS dilewati, bukan gagal total', function () {
        $path = sys_get_temp_dir().'/import_siswa_partial.xlsx';
        buatXlsxSiswa($path, [
            ['No', 'Nama Lengkap Siswa', 'NIS'],
            ['1', '', ''], // dilewati
            ['2', 'EKA NUR', '2025005'],
        ]);

        $this->post(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->kelas->id,
            'file_siswa' => unggahFile($path, 'siswa.xlsx'),
        ])->assertSessionHas('success');

        expect(Student::count())->toBe(1);
        expect(Student::where('nis', '2025005')->value('name'))->toBe('EKA NUR');
    });

    it('memulihkan siswa terhapus saat NIS-nya diimpor ulang', function () {
        Student::create([
            'user_id' => null, 'classroom_id' => $this->kelas->id, 'name' => 'Lama',
            'nis' => '2025009', 'gender' => 'L', 'participant_number' => 'PES-2025009',
            'status' => '1', 'is_active' => true,
        ])->delete();

        expect(Student::where('nis', '2025009')->exists())->toBeFalse();

        $path = sys_get_temp_dir().'/import_siswa_pulih.xlsx';
        buatXlsxSiswa($path, [
            ['No', 'Nama Lengkap Siswa', 'NIS'],
            ['1', 'SISWA PULIH', '2025009'],
        ]);

        $this->post(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->kelas->id,
            'file_siswa' => unggahFile($path, 'siswa.xlsx'),
        ])->assertSessionHas('success');

        expect(Student::withTrashed()->where('nis', '2025009')->count())->toBe(1);
        expect(Student::where('nis', '2025009')->value('name'))->toBe('SISWA PULIH');
    });

    it('melewati baris yang nomor peserta otomatisnya sudah dipakai siswa lain', function () {
        // PES-2025010 sudah dipasang manual ke siswa dengan NIS berbeda.
        Student::create([
            'user_id' => null, 'classroom_id' => $this->kelas->id, 'name' => 'PEMILIK NOMOR',
            'nis' => '2025999', 'gender' => 'L', 'participant_number' => 'PES-2025010',
            'status' => '1', 'is_active' => true,
        ]);

        $path = sys_get_temp_dir().'/import_siswa_nomor_bentrok.xlsx';
        buatXlsxSiswa($path, [
            ['No', 'Nama Lengkap Siswa', 'NIS'],
            ['1', 'SISWA BENTROK', '2025010'],
            ['2', 'SISWA AMAN', '2025011'],
        ]);

        $this->post(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->kelas->id,
            'file_siswa' => unggahFile($path, 'siswa.xlsx'),
        ])->assertSessionHas('success');

        // Baris bentrok dilewati dengan pesan yang jelas, bukan QueryException,
        // dan akun login-nya tidak dibuat.
        expect(session('success'))->toContain('nomor peserta')
            ->and(Student::where('nis', '2025010')->exists())->toBeFalse()
            ->and(User::where('username', '2025010')->exists())->toBeFalse()
            ->and(Student::where('nis', '2025011')->exists())->toBeTrue()
            ->and(Student::withTrashed()->where('participant_number', 'PES-2025010')->count())->toBe(1);
    });

    it('tidak gagal saat nomor peserta otomatisnya dipegang siswa terhapus', function () {
        Student::create([
            'user_id' => null, 'classroom_id' => $this->kelas->id, 'name' => 'PEMILIK LAMA',
            'nis' => '2025998', 'gender' => 'L', 'participant_number' => 'PES-2025012',
            'status' => '1', 'is_active' => true,
        ])->delete();

        $path = sys_get_temp_dir().'/import_siswa_nomor_terhapus.xlsx';
        buatXlsxSiswa($path, [
            ['No', 'Nama Lengkap Siswa', 'NIS'],
            ['1', 'SISWA BENTROK', '2025012'],
        ]);

        $this->post(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->kelas->id,
            'file_siswa' => unggahFile($path, 'siswa.xlsx'),
        ])->assertSessionHas('warning');

        expect(session('warning'))->toContain('nomor peserta')
            ->and(Student::where('nis', '2025012')->exists())->toBeFalse()
            ->and(Student::withTrashed()->where('participant_number', 'PES-2025012')->count())->toBe(1);
    });

    it('menolak baris CSV yang kolomnya tidak sejajar dengan header', function () {
        $path = sys_get_temp_dir().'/import_siswa_geser.csv';
        // Header 7 kolom, baris data 8 kolom (kolom "No" tidak berjudul).
        file_put_contents($path, "nama,nis,nisn,username,password,jenis_kelamin,kelas\n1,Achmad Rifai,2025007,0081234571,2025007,siswa123,L,X IPA 1\n");

        $response = $this->post(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->kelas->id,
            'file_siswa' => unggahFile($path, 'siswa.csv'),
        ]);

        $response->assertSessionHas('warning');
        expect(session('warning'))->toContain('tidak sesuai header');
        expect(Student::count())->toBe(0);
        expect(User::where('username', '2025007')->exists())->toBeFalse();
    });

    it('menolak baris XLSX yang kolomnya tidak sejajar dengan header', function () {
        $path = sys_get_temp_dir().'/import_siswa_geser.xlsx';
        buatXlsxSiswa($path, [
            ['nama', 'nis', 'nisn', 'username', 'password', 'jenis_kelamin', 'kelas'],
            ['1', 'Achmad Rifai', '2025008', '0081234572', '2025008', 'siswa123', 'L', 'X IPA 1'],
        ]);

        $response = $this->post(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->kelas->id,
            'file_siswa' => unggahFile($path, 'siswa.xlsx'),
        ]);

        $response->assertSessionHas('warning');
        expect(session('warning'))->toContain('tidak sesuai header');
        expect(Student::count())->toBe(0);
    });

    it('impor ulang NIS yang sama memperbarui data (updateOrCreate)', function () {
        Student::create([
            'user_id' => null, 'classroom_id' => $this->kelas->id, 'name' => 'Lama',
            'nis' => '2025006', 'gender' => 'L', 'participant_number' => 'PES-2025006',
            'status' => '1', 'is_active' => true,
        ]);

        $path = sys_get_temp_dir().'/import_siswa_dup.xlsx';
        buatXlsxSiswa($path, [
            ['No', 'Nama Lengkap Siswa', 'NIS'],
            ['1', 'LAMA DIPERBARUI', '2025006'],
        ]);

        $this->post(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->kelas->id,
            'file_siswa' => unggahFile($path, 'siswa.xlsx'),
        ])->assertSessionHas('success');

        expect(Student::where('nis', '2025006')->count())->toBe(1);
        expect(Student::where('nis', '2025006')->value('name'))->toBe('LAMA DIPERBARUI');
    });
});
