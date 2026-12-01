<?php

use App\Models\Classroom;
use App\Models\ExportHistory;
use App\Models\ImportHistory;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

uses(RefreshDatabase::class);

function documentAdmin(string $username = 'docadmin'): User
{
    return User::create([
        'name' => 'Doc Admin',
        'username' => $username,
        'email' => $username.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);
}

function documentKelas(): Classroom
{
    return Classroom::create(['name' => 'X IPA 1', 'level' => 10]);
}

function documentCsvSiswa(string $path, array $baris): void
{
    $handle = fopen($path, 'w');
    fputcsv($handle, ['nama', 'nis', 'nisn', 'username', 'password', 'jenis_kelamin', 'kelas']);
    foreach ($baris as $barisData) {
        fputcsv($handle, $barisData);
    }
    fclose($handle);
}

function documentUnggahFile(string $path, string $nama): \Illuminate\Http\UploadedFile
{
    $content = file_get_contents($path);
    $file = \Illuminate\Http\UploadedFile::fake()->create($nama, strlen($content));
    file_put_contents($file->getRealPath(), $content);
    return $file;
}

describe('Manajemen Dokumen - Import & Export', function () {
    beforeEach(function () {
        $this->admin = documentAdmin();
        $this->kelas = documentKelas();
        $this->actingAs($this->admin);
    });

    it('halaman manajemen dokumen dapat diakses admin', function () {
        $response = $this->get(route('cbt.documents.index'));
        $response->assertOk();
        $response->assertSee('Manajemen Dokumen');
    });

    it('mengimpor berkas CSV siswa berhasil', function () {
        \Illuminate\Support\Facades\DB::table('students')->delete();
        \Illuminate\Support\Facades\DB::table('users')->where('role', 'siswa')->delete();
        $path = sys_get_temp_dir().'/doc_import_siswa.csv';
        documentCsvSiswa($path, [
            ['1', 'Achmad Rifai', '999991', '0081234567', '999991', 'siswa123', 'L', 'X IPA 1'],
            ['2', 'Bella Ananda', '999992', '0081234568', '999992', 'siswa123', 'P', 'X IPA 1'],
        ]);

        $response = $this->post(route('cbt.documents.import'), [
            'module' => 'siswa',
            'file_siswa' => documentUnggahFile($path, 'siswa.csv'),
            '_token' => csrf_token(),
            'classroom_id' => $this->kelas->id,
        ]);

        $response->assertSessionHas('success');
        expect(ImportHistory::where('module', 'siswa')->count())->toBe(1);
    });

    it('menolak impor tanpa berkas', function () {
        $response = $this->post(route('cbt.documents.import'), [
            'module' => 'siswa',
        ]);
        $response->assertSessionHasErrors('file_siswa');
    });

    it('unduh template import siswa berhasil', function () {
        $response = $this->get(route('cbt.documents.templates.import', ['module' => 'siswa']));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->assertHeader('Content-Disposition', 'attachment; filename=template_import_siswa.xlsx');
    });

    it('unduh template import modul yang tidak ada ditolak', function () {
        $response = $this->get(route('cbt.documents.templates.import', ['module' => 'tidak_ada']));
        $response->assertSessionHas('error');
    });

    it('ekspor data siswa ke Excel berhasil', function () {
        $response = $this->post(route('cbt.documents.export'), [
            'module' => 'siswa',
            'format' => 'xlsx',
            'filters' => [],
        ]);
        $response->assertSessionHas('success');
        expect(ExportHistory::where('module', 'siswa')->count())->toBe(1);
    });

    it('riwayat ekspor mencatat user dan format', function () {
        $this->post(route('cbt.documents.export'), [
            'module' => 'siswa',
            'format' => 'xlsx',
            'filters' => [],
        ]);

        $export = ExportHistory::where('module', 'siswa')->first();
        expect($export)->not->toBeNull();
        expect($export->user_id)->toBe($this->admin->id);
        expect($export->format)->toBe('xlsx');
        expect($export->status)->toBe('completed');
    });

    it('unduh file hasil ekspor berhasil', function () {
        $export = ExportHistory::create([
            'user_id' => $this->admin->id,
            'module' => 'siswa',
            'format' => 'xlsx',
            'filters' => [],
            'file_path' => 'document-exports/test_export.xlsx',
            'status' => 'completed',
        ]);

        \Storage::disk('local')->put('document-exports/test_export.xlsx', 'dummy content');

        $response = $this->get(route('cbt.documents.download', $export));
        $response->assertOk();
        // Unduhan Storage adalah StreamedResponse: isinya tidak terbaca lewat
        // assertSee/getContent, harus lewat streamedContent().
        expect($response->streamedContent())->toContain('dummy content');
    });

    it('unduh file ekspor yang tidak ada ditolak', function () {
        $export = ExportHistory::create([
            'user_id' => $this->admin->id,
            'module' => 'siswa',
            'format' => 'xlsx',
            'filters' => [],
            'file_path' => 'document-exports/nonexistent.xlsx',
            'status' => 'completed',
        ]);

        $response = $this->get(route('cbt.documents.download', $export));
        $response->assertRedirect(route('cbt.documents.index'));
        $response->assertSessionHas('error');
    });

    it('detail impor menampilkan rincian kesalahan', function () {
        $import = ImportHistory::create([
            'user_id' => $this->admin->id,
            'module' => 'siswa',
            'file_name' => 'test.csv',
            'total_rows' => 2,
            'success_rows' => 1,
            'failed_rows' => 1,
            'status' => 'completed_with_errors',
            'error_summary' => [
                ['row' => 2, 'field' => 'nama/nis', 'message' => 'Nama dan NIS wajib diisi'],
            ],
        ]);

        $response = $this->get(route('cbt.documents.import_detail', $import));
        $response->assertOk();
        $response->assertSee('test.csv');
        $response->assertSee('Nama dan NIS wajib diisi');
    });

    it('upload template Word berhasil', function () {
        $path = sys_get_temp_dir().'/doc_template.docx';
        file_put_contents($path, 'dummy docx content');

        $response = $this->post(route('cbt.documents.templates.upload'), [
            'template' => documentUnggahFile($path, 'template.docx'),
        ]);

        $response->assertSessionHas('success');
    });

    it('generate dokumen dari template berhasil', function () {
        // TemplateProcessor menolak berkas yang bukan OOXML sungguhan; template uji
        // harus dibuat utuh oleh PhpWord, bukan sekadar kepala ZIP palsu.
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->addSection()->addText('Nama sekolah: ${nama_sekolah}');
        $dummyTpl = sys_get_temp_dir().'/doc_tpl.docx';
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($dummyTpl);
        \Storage::disk('local')->put('document-templates/berita-acara.docx', file_get_contents($dummyTpl));

        $response = $this->post(route('cbt.documents.templates.generate'), [
            'template' => 'berita-acara.docx',
            'output_name' => 'surat.docx',
            'nama_sekolah' => 'SMA Contoh',
            'nama_ujian' => 'Ujian Akhir',
        ]);

        $response->assertSessionHas('success');
    });
});