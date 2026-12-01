<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Admin Master',
            'username' => 'adminmaster',
            'email' => 'admin@master.sch.id',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($this->adminUser);
    }

    public function test_teacher_crud_lifecycle(): void
    {
        // 1. Index
        $response = $this->get(route('cbt.admin.master.guru.index'));
        $response->assertOk();
        $response->assertSee('Manajemen Data Guru');

        // 2. Store with user creation
        $storeRes = $this->post(route('cbt.admin.master.guru.store'), [
            'name' => 'Drs. Hendro Wibowo',
            'nip' => '197505122000031002',
            'email' => 'hendro@sekolah.sch.id',
            'phone' => '081234567890',
            'create_user' => 1,
        ]);
        $storeRes->assertRedirect(route('cbt.admin.master.guru.index'));

        $this->assertDatabaseHas('teachers', ['nip' => '197505122000031002']);
        $this->assertDatabaseHas('users', ['username' => '197505122000031002', 'role' => 'guru']);

        $teacher = Teacher::where('nip', '197505122000031002')->first();

        // 3. Update
        $updateRes = $this->put(route('cbt.admin.master.guru.update', $teacher->id), [
            'name' => 'DRS. HENDRO WIBOWO, M.PD.',
            'nip' => '197505122000031002',
            'email' => 'hendro.mpd@sekolah.sch.id',
            'phone' => '081234567899',
        ]);
        $updateRes->assertRedirect(route('cbt.admin.master.guru.index'));
        $this->assertDatabaseHas('teachers', ['name' => 'DRS. HENDRO WIBOWO, M.PD.']);

        // 4. Destroy
        $destroyRes = $this->delete(route('cbt.admin.master.guru.destroy', $teacher->id));
        $destroyRes->assertRedirect(route('cbt.admin.master.guru.index'));
        $this->assertSoftDeleted('teachers', ['id' => $teacher->id]);
    }

    public function test_major_crud_lifecycle(): void
    {
        // 1. Index
        $response = $this->get(route('cbt.admin.master.jurusan.index'));
        $response->assertOk();
        $response->assertSee('Manajemen Data Jurusan');

        // 2. Store
        $storeRes = $this->post(route('cbt.admin.master.jurusan.store'), [
            'code' => 'RPL',
            'name' => 'Rekayasa Perangkat Lunak',
            'short_name' => 'RPL',
            'description' => 'Program Keahlian Software',
        ]);
        $storeRes->assertRedirect(route('cbt.admin.master.jurusan.index'));
        $this->assertDatabaseHas('majors', ['code' => 'RPL']);

        $major = Major::where('code', 'RPL')->first();

        // 3. Update
        $updateRes = $this->put(route('cbt.admin.master.jurusan.update', $major->id), [
            'code' => 'RPL',
            'name' => 'Pengembangan Perangkat Lunak dan Gim',
            'short_name' => 'PPLG',
        ]);
        $updateRes->assertRedirect(route('cbt.admin.master.jurusan.index'));
        $this->assertDatabaseHas('majors', ['name' => 'Pengembangan Perangkat Lunak dan Gim']);

        // 4. Destroy
        $destroyRes = $this->delete(route('cbt.admin.master.jurusan.destroy', $major->id));
        $destroyRes->assertRedirect(route('cbt.admin.master.jurusan.index'));
        $this->assertSoftDeleted('majors', ['id' => $major->id]);
    }

    public function test_subject_crud_lifecycle(): void
    {
        // 1. Index
        $response = $this->get(route('cbt.admin.master.mapel.index'));
        $response->assertOk();
        $response->assertSee('Manajemen Mata Pelajaran');

        // 2. Store
        $storeRes = $this->post(route('cbt.admin.master.mapel.store'), [
            'code' => 'FIS-01',
            'name' => 'Fisika Terapan',
            'short_name' => 'FIS',
        ]);
        $storeRes->assertRedirect(route('cbt.admin.master.mapel.index'));
        $this->assertDatabaseHas('subjects', ['code' => 'FIS-01']);

        $subject = Subject::where('code', 'FIS-01')->first();

        // 3. Update
        $updateRes = $this->put(route('cbt.admin.master.mapel.update', $subject->id), [
            'code' => 'FIS-01',
            'name' => 'Fisika Peminatan',
            'short_name' => 'FIS',
        ]);
        $updateRes->assertRedirect(route('cbt.admin.master.mapel.index'));
        $this->assertDatabaseHas('subjects', ['name' => 'Fisika Peminatan']);

        // 4. Protect against deletion if question banks exist
        QuestionBank::create([
            'subject_id' => $subject->id,
            'code' => 'BNK-FIS-01',
            'name' => 'Bank Fisika',
        ]);
        $failDestroy = $this->delete(route('cbt.admin.master.mapel.destroy', $subject->id));
        $failDestroy->assertSessionHasErrors('subject');

        // Hapus bank soal dulu baru hapus mapel
        QuestionBank::where('subject_id', $subject->id)->delete();
        $destroyRes = $this->delete(route('cbt.admin.master.mapel.destroy', $subject->id));
        $destroyRes->assertRedirect(route('cbt.admin.master.mapel.index'));
        $this->assertSoftDeleted('subjects', ['id' => $subject->id]);
    }

    public function test_classroom_crud_lifecycle(): void
    {
        $major = Major::create([
            'code' => 'TKJ',
            'name' => 'Teknik Komputer dan Jaringan',
        ]);

        // 1. Index
        $response = $this->get(route('cbt.admin.master.kelas.index'));
        $response->assertOk();
        $response->assertSee('Manajemen Kelas');

        // 2. Store
        $storeRes = $this->post(route('cbt.admin.master.kelas.store'), [
            'level' => '10',
            'major_id' => $major->id,
            'name' => 'X TKJ 1',
        ]);
        $storeRes->assertRedirect(route('cbt.admin.master.kelas.index'));
        $this->assertDatabaseHas('classrooms', ['name' => 'X TKJ 1']);

        $classroom = Classroom::where('name', 'X TKJ 1')->first();

        // 3. Update
        $updateRes = $this->put(route('cbt.admin.master.kelas.update', $classroom->id), [
            'level' => '10',
            'major_id' => $major->id,
            'name' => 'X TKJ A (Unggulan)',
        ]);
        $updateRes->assertRedirect(route('cbt.admin.master.kelas.index'));
        $this->assertDatabaseHas('classrooms', ['name' => 'X TKJ A (Unggulan)']);

        // 4. Destroy
        $destroyRes = $this->delete(route('cbt.admin.master.kelas.destroy', $classroom->id));
        $destroyRes->assertRedirect(route('cbt.admin.master.kelas.index'));
        $this->assertSoftDeleted('classrooms', ['id' => $classroom->id]);
    }

    public function test_student_crud_lifecycle(): void
    {
        $classroom = Classroom::create([
            'level' => '11',
            'name' => 'XI IPA 1',
        ]);

        // 1. Index
        $response = $this->get(route('cbt.admin.master.siswa.index'));
        $response->assertOk();
        $response->assertSee('Manajemen Data Siswa');

        // 2. Store with user creation
        $storeRes = $this->post(route('cbt.admin.master.siswa.store'), [
            'name' => 'Siti Aisyah',
            'nis' => '30001',
            'nisn' => '0098765432',
            'classroom_id' => $classroom->id,
            'gender' => 'P',
            'create_user' => 1,
        ]);
        $storeRes->assertRedirect(route('cbt.admin.master.siswa.index'));

        $this->assertDatabaseHas('students', ['nis' => '30001', 'participant_number' => 'PES-30001']);
        // Username akun siswa diutamakan dari NISN (fallback NIS) — lihat StudentController.
        $this->assertDatabaseHas('users', ['username' => '0098765432', 'role' => 'siswa']);

        $student = Student::where('nis', '30001')->first();

        // 3. Update
        $updateRes = $this->put(route('cbt.admin.master.siswa.update', $student->id), [
            'name' => 'SITI AISYAH PUTRI',
            'nis' => '30001',
            'nisn' => '0098765432',
            'participant_number' => 'PES-30001',
            'classroom_id' => $classroom->id,
            'gender' => 'P',
        ]);
        $updateRes->assertRedirect(route('cbt.admin.master.siswa.index'));
        $this->assertDatabaseHas('students', ['name' => 'SITI AISYAH PUTRI']);

        // 4. Destroy
        $destroyRes = $this->delete(route('cbt.admin.master.siswa.destroy', $student->id));
        $destroyRes->assertRedirect(route('cbt.admin.master.siswa.index'));
        $this->assertSoftDeleted('students', ['id' => $student->id]);
    }

    public function test_academic_year_crud_and_activation_lifecycle(): void
    {
        // 1. Index
        $response = $this->get(route('cbt.admin.master.tahun.index'));
        $response->assertOk();
        $response->assertSee('Tahun Pelajaran');

        // 2. Store
        $storeRes = $this->post(route('cbt.admin.master.tahun.store'), [
            'year' => '2028/2029',
            'name' => 'Tahun Pelajaran 2028/2029',
        ]);
        $storeRes->assertRedirect(route('cbt.admin.master.tahun.index'));

        $this->assertDatabaseHas('academic_years', ['year' => '2028/2029']);
        $year = AcademicYear::where('year', '2028/2029')->first();
        $this->assertEquals(2, $year->semesters()->count());

        // 3. Set Active Year
        $activeRes = $this->post(route('cbt.admin.master.tahun.set_active', $year->id));
        $activeRes->assertRedirect(route('cbt.admin.master.tahun.index'));
        $this->assertTrue($year->fresh()->is_active);

        // 4. Set Semester Active
        $genap = $year->semesters()->where('semester', 'genap')->first();
        $smtRes = $this->post(route('cbt.admin.master.tahun.set_semester_active', $genap->id));
        $smtRes->assertRedirect(route('cbt.admin.master.tahun.index'));
        $this->assertTrue($genap->fresh()->is_active);

        // 5. Update
        $updateRes = $this->put(route('cbt.admin.master.tahun.update', $year->id), [
            'year' => '2028/2029',
            'name' => 'TP 2028/2029 Unggulan',
        ]);
        $updateRes->assertRedirect(route('cbt.admin.master.tahun.index'));
        $this->assertDatabaseHas('academic_years', ['name' => 'TP 2028/2029 Unggulan']);

        // 6. Legacy redirect
        $this->get('/cbt/admin/datatahun')->assertRedirect(route('cbt.admin.master.tahun.index'));
    }
}
