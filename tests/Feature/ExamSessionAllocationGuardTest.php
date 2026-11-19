<?php

use App\Actions\Exam\MulaiUjianAction;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ExamAttempt;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Major;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'code' => 'SCH001',
        'name' => 'SMK Negeri 1 Contoh',
        'is_active' => true,
    ]);

    $this->academicYear = AcademicYear::create([
        'year' => '2026/2027',
        'name' => '2026/2027',
        'is_active' => true,
    ]);

    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->academicYear->id,
        'semester' => 'ganjil',
        'is_active' => true,
    ]);

    $this->major = Major::create([
        'code' => 'RPL',
        'name' => 'Rekayasa Perangkat Lunak',
    ]);

    $this->classroom = Classroom::create([
        'level' => '12',
        'major_id' => $this->major->id,
        'major' => 'RPL',
        'name' => 'XII RPL 1',
    ]);

    $this->user = User::create([
        'name' => 'Budi Santoso',
        'username' => '10001',
        'email' => 'budi@test.local',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->user->id,
        'classroom_id' => $this->classroom->id,
        'nis' => '10001',
        'nisn' => '0012345678',
        'participant_number' => 'U26-001',
        'name' => 'Budi Santoso',
        'gender' => 'L',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BNK-MAT-12',
        'name' => 'Matematika Peminatan XII',
        'total_questions' => 25,
        'duration_minutes' => 60,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'academic_year_id' => $this->academicYear->id,
        'academic_semester_id' => $this->semester->id,
        'title' => 'STS Ganjil Matematika',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(4),
        'duration_minutes' => 60,
        'status' => 'active',
        'require_token' => false,
    ]);

    $this->room = ExamRoom::create([
        'code' => 'LAB-01',
        'name' => 'Laboratorium Komputer 1',
        'capacity' => 36,
    ]);

    $this->session = ExamSession::create([
        'code' => 'SESI-1',
        'name' => 'Sesi Pagi (Sesi 1)',
        'start_time' => '07:30:00',
        'end_time' => '09:30:00',
    ]);
});

test('exam attempt inherits allocated room and session upon starting', function () {
    // Allocate student to room & session
    $allocation = StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'seat_number' => 15,
    ]);

    $action = app(MulaiUjianAction::class);
    $attempt = $action->execute($this->schedule, $this->student);

    expect($attempt)->not->toBeNull()
        ->and($attempt->exam_room_id)->toBe($this->room->id)
        ->and($attempt->exam_session_id)->toBe($this->session->id)
        ->and($attempt->examRoom->name)->toBe('Laboratorium Komputer 1')
        ->and($attempt->examSession->name)->toBe('Sesi Pagi (Sesi 1)');
});

test('session window guard blocks student attempting exam outside session hours', function () {
    // Configure session enforcement
    config([
        'cbt.allocation.enforce_session_window' => true,
        'cbt.allocation.tolerance_minutes_before' => 10,
        'cbt.allocation.tolerance_minutes_after' => 10,
    ]);

    // Freeze time far outside session (e.g. 14:00)
    Carbon::setTestNow(Carbon::parse('2026-10-23 14:00:00'));

    // Update schedule window to cover this test time
    $this->schedule->update([
        'start_time' => Carbon::parse('2026-10-23 06:00:00'),
        'end_time' => Carbon::parse('2026-10-23 18:00:00'),
    ]);

    StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id, // 07:30 - 09:30
        'seat_number' => 5,
    ]);

    $action = app(MulaiUjianAction::class);

    expect(fn () => $action->execute($this->schedule, $this->student))
        ->toThrow(InvalidArgumentException::class, 'telah berakhir');

    Carbon::setTestNow(); // reset test now
});

test('session window guard allows student within session window with tolerance', function () {
    config([
        'cbt.allocation.enforce_session_window' => true,
        'cbt.allocation.tolerance_minutes_before' => 15,
        'cbt.allocation.tolerance_minutes_after' => 15,
    ]);

    // Freeze time within session tolerance (07:20 is within 15 min tolerance of 07:30)
    Carbon::setTestNow(Carbon::parse('2026-10-23 07:20:00'));

    // Update schedule window to cover this test time
    $this->schedule->update([
        'start_time' => Carbon::parse('2026-10-23 06:00:00'),
        'end_time' => Carbon::parse('2026-10-23 12:00:00'),
    ]);

    StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'seat_number' => 8,
    ]);

    $action = app(MulaiUjianAction::class);
    $attempt = $action->execute($this->schedule, $this->student);

    expect($attempt->status)->toBe('in_progress');

    Carbon::setTestNow();
});

test('konfirmasi ujian view displays allocated room, session, and seat number', function () {
    StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'seat_number' => 24,
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('cbt.view_konfirmasi', ['scheduleId' => $this->schedule->id]));

    $response->assertStatus(200);
    $response->assertSee('Laboratorium Komputer 1');
    $response->assertSee('Sesi Pagi (Sesi 1)');
    $response->assertSee('Meja 24');
});

test('proctor monitor filters real-time status by room and session correctly', function () {
    $room2 = ExamRoom::create([
        'code' => 'LAB-02',
        'name' => 'Laboratorium Komputer 2',
        'capacity' => 36,
    ]);

    // Student 1 in Room 1
    $attempt1 = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'session_token' => 'token-1',
        'status' => 'in_progress',
        'started_at' => Carbon::now(),
        'allocated_duration_minutes' => 60,
    ]);

    // Student 2 in Room 2
    $user2 = User::create([
        'name' => 'Dewi Sartika',
        'username' => '10002',
        'email' => 'dewi@test.local',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
    ]);
    $student2 = Student::create([
        'user_id' => $user2->id,
        'classroom_id' => $this->classroom->id,
        'nis' => '10002',
        'name' => 'Dewi Sartika',
    ]);
    $attempt2 = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $student2->id,
        'exam_room_id' => $room2->id,
        'exam_session_id' => $this->session->id,
        'session_token' => 'token-2',
        'status' => 'in_progress',
        'started_at' => Carbon::now(),
        'allocated_duration_minutes' => 60,
    ]);

    // Panitia melihat seluruh ruang; pembatasan per penugasan pengawas diuji di ProctorScopeTest.
    $proctorUser = User::create([
        'name' => 'Proktor Sekolah',
        'username' => 'proktor01',
        'email' => 'proktor@test.local',
        'password' => bcrypt('password123'),
        'role' => 'panitia',
        'is_active' => true,
    ]);

    // Filter by Room 1 only
    $response = $this->actingAs($proctorUser)
        ->getJson(route('cbt.proctor.monitor', [
            'scheduleId' => $this->schedule->id,
            'room_id' => $this->room->id,
        ]));

    $response->assertStatus(200);
    $data = $response->json('participants');

    expect($data)->toHaveCount(1)
        ->and($data[0]['student_id'])->toBe($this->student->id)
        ->and($data[0]['room_name'])->toBe('Laboratorium Komputer 1')
        ->and($data[0]['session_name'])->toBe('Sesi Pagi (Sesi 1)');
});
