<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\ExamType;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamOrganizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Panitia Ujian',
            'username' => 'panitia_cbt',
            'email' => 'panitia@cbt.sch.id',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($this->adminUser);
    }

    public function test_exam_type_crud_lifecycle(): void
    {
        // 1. Index
        $response = $this->get(route('cbt.admin.exam.jenis.index'));
        $response->assertOk();
        $response->assertSee('Manajemen Jenis Ujian');

        // 2. Store
        $storeRes = $this->post(route('cbt.admin.exam.jenis.store'), [
            'code' => 'STS',
            'name' => 'Sumatif Tengah Semester',
            'is_active' => 1,
        ]);
        $storeRes->assertRedirect(route('cbt.admin.exam.jenis.index'));
        $this->assertDatabaseHas('exam_types', ['code' => 'STS', 'name' => 'Sumatif Tengah Semester']);

        $type = ExamType::where('code', 'STS')->first();

        // 3. Update
        $updateRes = $this->put(route('cbt.admin.exam.jenis.update', $type->id), [
            'code' => 'STS-GENAP',
            'name' => 'Sumatif Tengah Semester Genap',
            'is_active' => 1,
        ]);
        $updateRes->assertRedirect(route('cbt.admin.exam.jenis.index'));
        $this->assertDatabaseHas('exam_types', ['code' => 'STS-GENAP']);

        // 4. Destroy
        $destroyRes = $this->delete(route('cbt.admin.exam.jenis.destroy', $type->id));
        $destroyRes->assertRedirect(route('cbt.admin.exam.jenis.index'));
        $this->assertDatabaseMissing('exam_types', ['id' => $type->id]);
    }

    public function test_exam_room_crud_lifecycle(): void
    {
        // 1. Index
        $response = $this->get(route('cbt.admin.exam.ruang.index'));
        $response->assertOk();
        $response->assertSee('Manajemen Ruang Ujian');

        // 2. Store
        $storeRes = $this->post(route('cbt.admin.exam.ruang.store'), [
            'code' => 'LAB-KOMP-1',
            'name' => 'Laboratorium Komputer 1',
            'capacity' => 36,
        ]);
        $storeRes->assertRedirect(route('cbt.admin.exam.ruang.index'));
        $this->assertDatabaseHas('exam_rooms', ['code' => 'LAB-KOMP-1']);

        $room = ExamRoom::where('code', 'LAB-KOMP-1')->first();

        // 3. Update
        $updateRes = $this->put(route('cbt.admin.exam.ruang.update', $room->id), [
            'code' => 'LAB-KOMP-1',
            'name' => 'Laboratorium Komputer Multimedia 1',
            'capacity' => 40,
        ]);
        $updateRes->assertRedirect(route('cbt.admin.exam.ruang.index'));
        $this->assertDatabaseHas('exam_rooms', ['capacity' => 40]);

        // 4. Destroy
        $destroyRes = $this->delete(route('cbt.admin.exam.ruang.destroy', $room->id));
        $destroyRes->assertRedirect(route('cbt.admin.exam.ruang.index'));
        $this->assertDatabaseMissing('exam_rooms', ['id' => $room->id]);
    }

    public function test_exam_session_crud_lifecycle(): void
    {
        // 1. Index
        $response = $this->get(route('cbt.admin.exam.sesi.index'));
        $response->assertOk();
        $response->assertSee('Manajemen Sesi Ujian');

        // 2. Store
        $storeRes = $this->post(route('cbt.admin.exam.sesi.store'), [
            'code' => 'SESI-PAGI',
            'name' => 'Sesi 1 (Pagi)',
            'start_time' => '07:30',
            'end_time' => '09:30',
        ]);
        $storeRes->assertRedirect(route('cbt.admin.exam.sesi.index'));
        $this->assertDatabaseHas('exam_sessions', ['code' => 'SESI-PAGI']);

        $session = ExamSession::where('code', 'SESI-PAGI')->first();

        // 3. Update
        $updateRes = $this->put(route('cbt.admin.exam.sesi.update', $session->id), [
            'code' => 'SESI-PAGI',
            'name' => 'Sesi Pagi Utama',
            'start_time' => '07:30',
            'end_time' => '09:45',
        ]);
        $updateRes->assertRedirect(route('cbt.admin.exam.sesi.index'));
        $this->assertDatabaseHas('exam_sessions', ['name' => 'Sesi Pagi Utama']);

        // 4. Destroy
        $destroyRes = $this->delete(route('cbt.admin.exam.sesi.destroy', $session->id));
        $destroyRes->assertRedirect(route('cbt.admin.exam.sesi.index'));
        $this->assertDatabaseMissing('exam_sessions', ['id' => $session->id]);
    }

    public function test_student_allocation_and_auto_allocation(): void
    {
        $room = ExamRoom::create(['code' => 'R-01', 'name' => 'Ruang 01', 'capacity' => 30]);
        $session = ExamSession::create(['code' => 'S-1', 'name' => 'Sesi 1', 'start_time' => '08:00', 'end_time' => '10:00']);
        $classroom = Classroom::create(['level' => '10', 'name' => 'X MIPA 1']);

        $s1 = Student::create(['name' => 'Ahmad', 'nis' => '7001', 'classroom_id' => $classroom->id]);
        $s2 = Student::create(['name' => 'Bima', 'nis' => '7002', 'classroom_id' => $classroom->id]);

        // 1. Manual Bulk Allocation
        $allocRes = $this->post(route('cbt.admin.exam.sesi_siswa.store'), [
            'student_ids' => [$s1->id, $s2->id],
            'exam_room_id' => $room->id,
            'exam_session_id' => $session->id,
        ]);
        $allocRes->assertRedirect();
        $this->assertDatabaseHas('student_exam_allocations', ['student_id' => $s1->id, 'exam_room_id' => $room->id]);
        $this->assertDatabaseHas('student_exam_allocations', ['student_id' => $s2->id, 'exam_room_id' => $room->id]);

        // 2. Auto Allocation for classroom
        $autoRes = $this->post(route('cbt.admin.exam.sesi_siswa.auto'), [
            'classroom_id' => $classroom->id,
            'exam_room_id' => $room->id,
            'exam_session_id' => $session->id,
        ]);
        $autoRes->assertRedirect();
        $this->assertDatabaseHas('student_exam_allocations', ['student_id' => $s1->id, 'seat_number' => '01']);

        $allocation = StudentExamAllocation::where('student_id', $s1->id)->first();

        // 3. Delete allocation
        $delRes = $this->delete(route('cbt.admin.exam.sesi_siswa.destroy', $allocation->id));
        $delRes->assertRedirect();
        $this->assertDatabaseMissing('student_exam_allocations', ['id' => $allocation->id]);
    }

    public function test_proctor_allocation_workflow(): void
    {
        $bank = QuestionBank::create(['code' => 'BNK-TEST', 'name' => 'Bank Test']);
        $schedule = ExamSchedule::create([
            'question_bank_id' => $bank->id,
            'title' => 'Asesmen Harian Matematika',
            'start_time' => Carbon::now(),
            'end_time' => Carbon::now()->addHours(2),
            'duration_minutes' => 60,
            'status' => 'active',
        ]);
        $room = ExamRoom::create(['code' => 'R-02', 'name' => 'Ruang 02', 'capacity' => 30]);
        $session = ExamSession::create(['code' => 'S-2', 'name' => 'Sesi 2', 'start_time' => '10:00', 'end_time' => '12:00']);
        $teacher = Teacher::create(['name' => 'Drs. Supriyanto', 'nip' => '198001012005011001']);

        // 1. Assign Proctor
        $assignRes = $this->post(route('cbt.admin.exam.pengawas_ruang.store'), [
            'exam_schedule_id' => $schedule->id,
            'exam_room_id' => $room->id,
            'exam_session_id' => $session->id,
            'teacher_id' => $teacher->id,
        ]);
        $assignRes->assertRedirect();
        $this->assertDatabaseHas('exam_proctor_allocations', [
            'exam_schedule_id' => $schedule->id,
            'exam_room_id' => $room->id,
            'teacher_id' => $teacher->id,
        ]);

        $allocation = ExamProctorAllocation::first();

        // 2. Update Proctor Allocation (ganti guru, ruang, dan sesi)
        $room2 = ExamRoom::create(['code' => 'R-03', 'name' => 'Ruang 03', 'capacity' => 30]);
        $teacher2 = Teacher::create(['name' => 'Dra. Siti Aminah', 'nip' => '198203032006042002']);

        $updRes = $this->put(route('cbt.admin.exam.pengawas_ruang.update', $allocation->id), [
            'exam_schedule_id' => $schedule->id,
            'exam_room_id' => $room2->id,
            'exam_session_id' => $session->id,
            'teacher_id' => $teacher2->id,
        ]);
        $updRes->assertRedirect();
        $updRes->assertSessionHas('success');
        $this->assertDatabaseHas('exam_proctor_allocations', [
            'id' => $allocation->id,
            'exam_schedule_id' => $schedule->id,
            'exam_room_id' => $room2->id,
            'exam_session_id' => $session->id,
            'teacher_id' => $teacher2->id,
        ]);

        // 3. Update ke ruang lain pada jadwal & sesi sama untuk guru yang sama diperbolehkan (tidak konflik dengan dirinya sendiri)
        $updSelfRes = $this->put(route('cbt.admin.exam.pengawas_ruang.update', $allocation->id), [
            'exam_schedule_id' => $schedule->id,
            'exam_room_id' => $room->id,
            'exam_session_id' => $session->id,
            'teacher_id' => $teacher2->id,
        ]);
        $updSelfRes->assertRedirect();
        $updSelfRes->assertSessionHas('success');

        // 4. Konflik jadwal bentrok saat update & duplikat ditolak
        $otherAlloc = ExamProctorAllocation::create([
            'exam_schedule_id' => $schedule->id,
            'exam_room_id' => $room2->id,
            'exam_session_id' => $session->id,
            'teacher_id' => $teacher->id,
        ]);

        $dupRes = $this->put(route('cbt.admin.exam.pengawas_ruang.update', $otherAlloc->id), [
            'exam_schedule_id' => $schedule->id,
            'exam_room_id' => $room->id,
            'exam_session_id' => $session->id,
            'teacher_id' => $teacher2->id,
        ]);
        $dupRes->assertRedirect();
        $dupRes->assertSessionHas('error');

        $conflictRes = $this->put(route('cbt.admin.exam.pengawas_ruang.update', $otherAlloc->id), [
            'exam_schedule_id' => $schedule->id,
            'exam_room_id' => $room2->id,
            'exam_session_id' => $session->id,
            'teacher_id' => $teacher2->id,
        ]);
        $conflictRes->assertRedirect();
        $conflictRes->assertSessionHas('error');

        $otherAlloc->delete();

        // 5. Delete Proctor Allocation
        $delRes = $this->delete(route('cbt.admin.exam.pengawas_ruang.destroy', $allocation->id));
        $delRes->assertRedirect();
        $this->assertDatabaseMissing('exam_proctor_allocations', ['id' => $allocation->id]);
    }

    public function test_participant_number_generator(): void
    {
        $classroom = Classroom::create(['level' => '12', 'name' => 'XII MIPA 1']);
        $s1 = Student::create(['name' => 'Cantika', 'nis' => '8001', 'classroom_id' => $classroom->id]);
        $s2 = Student::create(['name' => 'Danu', 'nis' => '8002', 'classroom_id' => $classroom->id]);

        // 1. Bulk Generate
        $genRes = $this->post(route('cbt.admin.exam.nomor_peserta.generate'), [
            'classroom_id' => $classroom->id,
            'prefix' => '24-01-0045',
            'start_number' => 1,
            'digit_length' => 3,
            'overwrite' => 1,
        ]);
        $genRes->assertRedirect();

        $this->assertDatabaseHas('students', ['id' => $s1->id, 'participant_number' => '24-01-0045-001']);
        $this->assertDatabaseHas('students', ['id' => $s2->id, 'participant_number' => '24-01-0045-002']);

        // 2. Individual Update
        $updRes = $this->put(route('cbt.admin.exam.nomor_peserta.update', $s1->id), [
            'participant_number' => '24-01-0045-999',
        ]);
        $updRes->assertRedirect();
        $this->assertDatabaseHas('students', ['id' => $s1->id, 'participant_number' => '24-01-0045-999']);
    }
}
