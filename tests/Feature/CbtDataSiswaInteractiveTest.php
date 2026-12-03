<?php

namespace Tests\Feature;

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CbtDataSiswaInteractiveTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected AcademicYear $year;

    protected AcademicSemester $semester;

    protected Classroom $class1;

    protected Classroom $class2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Admin Siswa Test',
            'username' => 'adminsiswa',
            'email' => 'adminsiswa@sekolah.sch.id',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->year = AcademicYear::create([
            'year' => '2025/2026',
            'name' => 'TP 2025/2026',
            'is_active' => true,
        ]);

        $this->semester = AcademicSemester::create([
            'academic_year_id' => $this->year->id,
            'semester' => '1',
            'is_active' => true,
        ]);

        $this->class1 = Classroom::create([
            'level' => '10',
            'major' => 'RPL',
            'name' => 'X-RPL-1',
        ]);

        $this->class2 = Classroom::create([
            'level' => '10',
            'major' => 'TKJ',
            'name' => 'X-TKJ-1',
        ]);

        $this->actingAs($this->adminUser);
    }

    public function test_index_renders_and_passes_ci4_view_variables(): void
    {
        Student::create([
            'classroom_id' => $this->class1->id,
            'nis' => '2025001',
            'nisn' => '0081234567',
            'name' => 'Achmad Rifai',
            'gender' => 'L',
            'status' => '1',
        ]);

        $response = $this->get(route('cbt.admin.master.siswa.index'));

        $response->assertOk();
        $response->assertSee('Manajemen Data Siswa');
        $response->assertSee('Direktori Data Siswa');
        $response->assertSee('ACHMAD RIFAI');
        $response->assertSee('2025001');
        $response->assertSee('X-RPL-1');
        $response->assertSee('modalDetailSiswa');
        $response->assertSee('createSiswaModal');
    }

    public function test_index_filters_by_search_and_classroom(): void
    {
        Student::create(['classroom_id' => $this->class1->id, 'name' => 'Budi Santoso', 'nis' => '1001']);
        Student::create(['classroom_id' => $this->class2->id, 'name' => 'Citra Lestari', 'nis' => '1002']);

        // Search
        $searchRes = $this->get(route('cbt.admin.master.siswa.index', ['search' => 'Budi']));
        $searchRes->assertOk();
        $searchRes->assertSee('BUDI SANTOSO');
        $searchRes->assertDontSee('CITRA LESTARI');

        // Classroom
        $classRes = $this->get(route('cbt.admin.master.siswa.index', ['classroom_id' => $this->class2->id]));
        $classRes->assertOk();
        $classRes->assertSee('CITRA LESTARI');
        $classRes->assertDontSee('BUDI SANTOSO');
    }

    public function test_list_ajax_returns_ci4_json_structure(): void
    {
        Student::create([
            'classroom_id' => $this->class1->id,
            'nis' => '2025003',
            'name' => 'Dimas Anggara',
            'gender' => 'L',
            'status' => '1',
            'dapodik_id' => 'DAPO-999',
        ]);

        $response = $this->getJson(route('cbt.admin.master.siswa.list', ['page' => 1, 'limit' => 10]));

        $response->assertOk();
        $response->assertJsonStructure([
            'status',
            'lists' => [
                '*' => [
                    'id_siswa',
                    'nama',
                    'nis',
                    'nisn',
                    'nama_kelas',
                    'jenis_kelamin',
                    'status',
                    'dapo_id',
                ],
            ],
            'total',
            'total_all',
            'dapo_total',
            'aktif_total',
            'pages',
            'perpage',
        ]);
        $response->assertJsonPath('status', true);
        $this->assertEquals('DIMAS ANGGARA', $response->json('lists.0.nama'));
        $this->assertEquals('DAPO-999', $response->json('lists.0.dapo_id'));
    }

    public function test_show_detail_json_returns_complete_profile(): void
    {
        $student = Student::create([
            'classroom_id' => $this->class1->id,
            'nis' => '2025004',
            'nisn' => '0089998888',
            'nik' => '3201010101010002',
            'name' => 'Eka Pratiwi',
            'gender' => 'P',
            'religion' => 'Islam',
            'birth_place' => 'Jakarta',
            'phone' => '081234567890',
            'father_name' => 'Surya',
            'mother_name' => 'Nurul',
            'dapodik_id' => 'DAPO-EKA-123',
            'status' => '1',
        ]);

        $response = $this->getJson(route('cbt.admin.master.siswa.show', $student->id));

        $response->assertOk();
        $response->assertJsonPath('status', true);
        $response->assertJsonPath('data.nama', 'EKA PRATIWI');
        $response->assertJsonPath('data.nik', '3201010101010002');
        $response->assertJsonPath('data.nama_ayah', 'Surya');
        $response->assertJsonPath('data.dapo_id', 'DAPO-EKA-123');
    }

    public function test_add_view_renders_successfully(): void
    {
        $response = $this->get(route('cbt.admin.master.siswa.create'));

        $response->assertOk();
        $response->assertSee('Registrasi &amp; Import Siswa', false);
        $response->assertSee('Registrasi Manual');
        $response->assertSee('Impor Excel / CSV');
        $response->assertSee('formManualSiswa');
    }

    public function test_store_creates_student_and_user_account(): void
    {
        $payload = [
            'nama_siswa' => 'Fadli Rahman',
            'nis' => '2025005',
            'nisn' => '0081112223',
            'classroom_id' => $this->class1->id,
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'username' => '2025005',
            'password' => 'siswa123',
        ];

        $response = $this->post(route('cbt.admin.master.siswa.store'), $payload);

        $response->assertRedirect(route('cbt.admin.master.siswa.index'));

        $this->assertDatabaseHas('students', [
            'nis' => '2025005',
            'name' => 'FADLI RAHMAN',
            'classroom_id' => $this->class1->id,
        ]);

        $this->assertDatabaseHas('users', [
            'username' => '2025005',
            'role' => 'siswa',
        ]);
    }

    public function test_store_restores_soft_deleted_student_with_same_nis(): void
    {
        $student = Student::create([
            'classroom_id' => $this->class1->id,
            'name' => 'Siswa Lama',
            'nis' => '2025099',
            'nisn' => '0089990001',
        ]);
        $student->delete();

        $response = $this->post(route('cbt.admin.master.siswa.store'), [
            'nama_siswa' => 'Siswa Dipulihkan',
            'nis' => '2025099',
            'nisn' => '0089990001',
            'classroom_id' => $this->class1->id,
            'jenis_kelamin' => 'P',
            'username' => '2025099',
            'password' => 'siswa123',
        ]);

        $response->assertRedirect(route('cbt.admin.master.siswa.index'));
        $response->assertSessionHas('success', 'Data siswa berhasil dipulihkan.');

        // NIS milik baris terhapus dipulihkan, bukan ditolak indeks unik.
        $this->assertSame(1, Student::withTrashed()->where('nis', '2025099')->count());

        $restored = Student::where('nis', '2025099')->first();
        $this->assertNotNull($restored);
        $this->assertSame($student->id, $restored->id);
        $this->assertSame('SISWA DIPULIHKAN', $restored->name);
        $this->assertSame('P', $restored->gender);
    }

    public function test_edit_view_renders_successfully(): void
    {
        $student = Student::create([
            'classroom_id' => $this->class1->id,
            'nis' => '2025006',
            'name' => 'Gita Gutawa',
        ]);

        $response = $this->get(route('cbt.admin.master.siswa.edit', $student->id));

        $response->assertOk();
        $response->assertSee('Edit Data Siswa');
        $response->assertSee('GITA GUTAWA');
        $response->assertSee('formUploadFoto');
    }

    public function test_update_rejects_nis_of_soft_deleted_student(): void
    {
        $aktif = Student::create([
            'classroom_id' => $this->class1->id,
            'name' => 'Siswa Aktif',
            'nis' => '2025097',
        ]);

        $terhapus = Student::create([
            'classroom_id' => $this->class1->id,
            'name' => 'Siswa Terhapus',
            'nis' => '2025098',
        ]);
        $terhapus->delete();

        $response = $this->putJson(route('cbt.admin.master.siswa.update', $aktif->id), [
            'nis' => '2025098',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('insert', false);
        $this->assertStringContainsString('sudah dihapus', $response->json('text'));

        // NIS siswa aktif tidak berubah dan baris terhapus tetap satu-satunya pemilik NIS itu.
        $this->assertSame('2025097', $aktif->fresh()->nis);
        $this->assertSame(1, Student::withTrashed()->where('nis', '2025098')->count());
        $this->assertTrue(Student::withTrashed()->where('nis', '2025098')->first()->trashed());
    }

    public function test_update_student_details_and_syncs_user(): void
    {
        $user = User::create([
            'name' => 'Hariadi',
            'username' => '2025007',
            'email' => '2025007@siswa.sch.id',
            'password' => bcrypt('password123'),
            'role' => 'siswa',
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'classroom_id' => $this->class1->id,
            'nis' => '2025007',
            'name' => 'Hariadi',
        ]);

        $payload = [
            'nama' => 'Hariadi Pratama',
            'nis' => '2025007',
            'nisn' => '0087776655',
            'classroom_id' => $this->class2->id,
            'status' => '1',
            'tempat_lahir' => 'Bandung',
        ];

        $response = $this->put(route('cbt.admin.master.siswa.update', $student->id), $payload);

        $response->assertRedirect(route('cbt.admin.master.siswa.index'));

        $student->refresh();
        $this->assertEquals('HARIADI PRATAMA', $student->name);
        $this->assertEquals($this->class2->id, $student->classroom_id);
        $this->assertEquals('Bandung', $student->birth_place);

        $user->refresh();
        $this->assertEquals('HARIADI PRATAMA', $user->name);
    }

    public function test_update_handles_password_and_photo_deletion(): void
    {
        $user = User::create([
            'name' => 'Ilham',
            'username' => '2025008',
            'email' => '2025008@siswa.sch.id',
            'password' => bcrypt('oldpassword'),
            'role' => 'siswa',
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'nis' => '2025008',
            'name' => 'Ilham',
            'photo' => 'storage/uploads/foto_siswa/test.jpg',
        ]);

        // 1. Password update via JSON
        $passRes = $this->putJson(route('cbt.admin.master.siswa.update', $student->id), [
            'password' => 'newsecret123',
        ]);
        $passRes->assertOk();
        $passRes->assertJsonPath('insert', true);

        // 2. Photo deletion
        $delPhotoRes = $this->putJson(route('cbt.admin.master.siswa.update', $student->id), [
            'foto' => '',
        ]);
        $delPhotoRes->assertOk();
        $delPhotoRes->assertJsonPath('insert', true);

        $student->refresh();
        $this->assertNull($student->photo);
    }

    public function test_bulk_action_pindah_keluar_hapus(): void
    {
        $s1 = Student::create(['nis' => '3001', 'name' => 'Siswa Bulk 1', 'status' => '1']);
        $s2 = Student::create(['nis' => '3002', 'name' => 'Siswa Bulk 2', 'status' => '1']);
        $s3 = Student::create(['nis' => '3003', 'name' => 'Siswa Bulk 3', 'status' => '1']);

        // Set Pindah
        $resPindah = $this->postJson(route('cbt.admin.master.siswa.bulk_action'), [
            'checked' => [$s1->id],
            'aksi' => 'pindah',
        ]);
        $resPindah->assertOk();
        $this->assertEquals('3', $s1->fresh()->status);

        // Set Keluar
        $resKeluar = $this->postJson(route('cbt.admin.master.siswa.bulk_action'), [
            'checked' => [$s2->id],
            'aksi' => 'keluar',
        ]);
        $resKeluar->assertOk();
        $this->assertEquals('4', $s2->fresh()->status);

        // Hapus
        $resHapus = $this->postJson(route('cbt.admin.master.siswa.bulk_action'), [
            'checked' => [$s3->id],
            'aksi' => 'hapus',
        ]);
        $resHapus->assertOk();
        $this->assertSoftDeleted('students', ['id' => $s3->id]);
    }

    public function test_import_batch_students(): void
    {
        $batch = [
            [
                'nama' => 'Joko Widodo',
                'nis' => '4001',
                'nisn' => '0084001',
                'username' => '4001',
                'password' => 'pass123',
                'jenis_kelamin' => 'L',
            ],
            [
                'nama' => 'Kartika Sari',
                'nis' => '4002',
                'nisn' => '0084002',
                'username' => '4002',
                'password' => 'pass123',
                'jenis_kelamin' => 'P',
            ],
        ];

        $response = $this->postJson(route('cbt.admin.master.siswa.import'), [
            'classroom_id' => $this->class1->id,
            'siswa' => $batch,
        ]);

        $response->assertOk();
        $response->assertJsonPath('status', true);
        $response->assertJsonPath('total', 2);

        $this->assertDatabaseHas('students', ['nis' => '4001', 'name' => 'JOKO WIDODO', 'classroom_id' => $this->class1->id]);
        $this->assertDatabaseHas('students', ['nis' => '4002', 'name' => 'KARTIKA SARI', 'classroom_id' => $this->class1->id]);
        $this->assertDatabaseHas('users', ['username' => '4001', 'role' => 'siswa']);
    }

    public function test_download_template_and_download_data(): void
    {
        Student::create(['classroom_id' => $this->class1->id, 'nis' => '5001', 'name' => 'Lestari']);

        // Template download
        $templateRes = $this->get(route('cbt.admin.master.siswa.template'));
        $templateRes->assertOk();
        $templateRes->assertHeader('Content-Disposition', 'attachment; filename=format_import_siswa.xlsx');

        // Download data JSON
        $dataRes = $this->getJson(route('cbt.admin.master.siswa.download_data', $this->class1->id));
        $dataRes->assertOk();
        $dataRes->assertJsonPath('status', true);
        $this->assertNotEmpty($dataRes->json('siswa'));
        $this->assertEquals('LESTARI', $dataRes->json('siswa.0.nama'));
    }

    public function test_upload_photo_and_edit_login(): void
    {
        Storage::fake('public');

        $user = User::create([
            'name' => 'Mirna',
            'username' => '6001',
            'email' => '6001@siswa.sch.id',
            'password' => bcrypt('oldpass'),
            'role' => 'siswa',
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'nis' => '6001',
            'name' => 'Mirna',
        ]);

        // Upload photo
        $file = UploadedFile::fake()->image('avatar.jpg');
        $uploadRes = $this->postJson(route('cbt.admin.master.siswa.upload_foto', $student->id), [
            'foto' => $file,
        ]);
        $uploadRes->assertOk();
        $uploadRes->assertJsonPath('status', true);

        // Edit login password
        $loginRes = $this->postJson(route('cbt.admin.master.siswa.edit_login'), [
            'id_siswa' => $student->id,
            'password' => 'newpassword123',
        ]);
        $loginRes->assertOk();
        $loginRes->assertJsonPath('status', true);
    }

    public function test_legacy_ci4_routes_serve_datasiswa(): void
    {
        $student = Student::create(['nis' => '7001', 'name' => 'Siswa Legacy Test']);

        // /datasiswa
        $this->get('/datasiswa')->assertOk()->assertSee('Direktori Data Siswa');

        // /datasiswa/list
        $this->getJson('/datasiswa/list')->assertOk()->assertJsonPath('status', true);

        // /datasiswa/add
        $this->get('/datasiswa/add')->assertOk()->assertSee('Registrasi &amp; Import Siswa', false);

        // /datasiswa/edit/{id}
        $this->get("/datasiswa/edit/{$student->id}")->assertOk()->assertSee('SISWA LEGACY TEST');

        // /datasiswa/downloadData/{id_kelas}
        $this->getJson("/datasiswa/downloadData/{$this->class1->id}")->assertOk()->assertJsonPath('status', true);
    }
}
