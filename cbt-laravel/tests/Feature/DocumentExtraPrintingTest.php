<?php

use App\Models\AppSetting;
use App\Models\ExamAttempt;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adminUser = User::create([
        'name' => 'Admin Cetakan',
        'username' => 'admincet',
        'email' => 'cet@sekolah.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'admin',
        'is_active' => true,
    ]);
    $this->actingAs($this->adminUser);

    AppSetting::instance()->update([
        'school_name' => 'SMA Harapan Bangsa',
        'npsn' => '1234567',
        'proctor_name' => 'Randy Pratama, S.Kom',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-DOC2-01',
        'name' => 'Matematika Akhir',
        'is_active' => true,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Simulasi ANBK',
        'start_time' => Carbon::now()->subMinutes(15),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 90,
        'status' => 'active',
    ]);

    $this->room = ExamRoom::create([
        'code' => 'R01',
        'name' => 'Ruang Lab 1',
        'capacity' => 20,
    ]);

    $this->session = ExamSession::create([
        'code' => 'S1',
        'name' => 'Sesi 1',
        'start_time' => '08:00',
        'end_time' => '09:30',
    ]);

    $this->student = Student::create([
        'nis' => '5001',
        'participant_number' => 'PESERTA-B-01',
        'name' => 'Fitri Aulia',
    ]);

    StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'seat_number' => 7,
    ]);
});

test('prints Kartu Meja with seat number and room (FR-OP-03)', function () {
    $response = $this->get(route('cbt.documents.kartu_meja', [
        'scheduleId' => $this->schedule->id,
        'school_name' => 'SMA Nusantara Jaya',
    ]));

    $response->assertStatus(200)
        ->assertSee('KARTU MEJA UJIAN')
        ->assertSee('SMA Harapan Bangsa')
        ->assertDontSee('SMA Nusantara Jaya')
        ->assertSee('FITRI AULIA')
        ->assertSee('PESERTA-B-01')
        ->assertSee('Meja: 7')
        ->assertSee('Ruang Lab 1');
});

test('kartu meja dan daftar hadir memfilter sesi', function () {
    $sesiLain = ExamSession::create([
        'code' => 'S2',
        'name' => 'Sesi 2',
        'start_time' => '10:00',
        'end_time' => '11:30',
    ]);

    StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $sesiLain->id,
        'seat_number' => 12,
    ]);

    $dalamSesi = $this->get(route('cbt.documents.kartu_meja', [
        'scheduleId' => $this->schedule->id,
        'room_id' => $this->room->id,
        'session_id' => $this->session->id,
    ]));
    $dalamSesi->assertStatus(200)->assertSee('Meja: 7')->assertDontSee('Meja: 12');

    $this->get(route('cbt.documents.daftar_hadir', [
        'scheduleId' => $this->schedule->id,
        'session_id' => $sesiLain->id,
    ]))->assertStatus(200)->assertSee('Belum ada data peserta untuk sesi/ruang ini.');
});

test('prints Pakta Integritas with participant signature rows (FR-OP-03)', function () {
    $response = $this->get(route('cbt.documents.pakta_integritas', [
        'scheduleId' => $this->schedule->id,
        'koordinator_name' => 'Dra. Wahyuni, M.Pd.',
    ]));

    $response->assertStatus(200)
        ->assertSee('PAKTA INTEGRITAS PESERTA UJIAN')
        ->assertSee('Ujian Simulasi ANBK')
        ->assertSee('FITRI AULIA')
        ->assertSee('PESERTA-B-01')
        ->assertSee('Dra. Wahyuni, M.Pd.');
});

test('prints Kartu Pengawas derived from proctor allocation (FR-OP-03)', function () {
    $teacher = Teacher::create([
        'nip' => '197902032005012005',
        'name' => 'Agus Salim, S.Pd.',
        'email' => 'agus@sekolah.sch.id',
    ]);

    ExamProctorAllocation::create([
        'exam_schedule_id' => $this->schedule->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'teacher_id' => $teacher->id,
    ]);

    $response = $this->get(route('cbt.documents.kartu_pengawas', [
        'scheduleId' => $this->schedule->id,
    ]));

    $response->assertStatus(200)
        ->assertSee('KARTU PENGAWAS RUANG')
        ->assertSee('AGUS SALIM, S.PD.')
        ->assertSee('Ruang Lab 1')
        ->assertSee('Sesi 1')
        ->assertSee('Matematika Akhir');
});

test('prints Peserta Ujian per room and session with filters (FR-OP-03)', function () {
    $otherRoom = ExamRoom::create(['code' => 'R02', 'name' => 'Ruang Kelas 2', 'capacity' => 20]);
    $otherStudent = Student::create([
        'nis' => '5002',
        'participant_number' => 'PESERTA-B-02',
        'name' => 'Gilang Ramadhan',
    ]);

    StudentExamAllocation::create([
        'student_id' => $otherStudent->id,
        'exam_room_id' => $otherRoom->id,
        'exam_session_id' => $this->session->id,
        'seat_number' => 3,
    ]);

    $response = $this->get(route('cbt.documents.peserta_ujian', [
        'scheduleId' => $this->schedule->id,
        'room_id' => $this->room->id,
        'session_id' => $this->session->id,
    ]));

    $response->assertStatus(200)
        ->assertSee('DAFTAR PESERTA UJIAN')
        ->assertSee('FITRI AULIA')
        ->assertSee('1 Orang')
        ->assertDontSee('GILANG RAMADHAN');
});

test('peserta ujian fallback to attempts when no allocation exists', function () {
    // Hapus semua alokasi → harus fallback data attempt
    StudentExamAllocation::query()->delete();

    ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'started_at' => Carbon::now()->subMinutes(5),
        'allocated_duration_minutes' => 90,
        'status' => 'in_progress',
    ]);

    $response = $this->get(route('cbt.documents.peserta_ujian', ['scheduleId' => $this->schedule->id]));

    $response->assertStatus(200)
        ->assertSee('FITRI AULIA')
        ->assertSee('PESERTA-B-01');
});

test('unauthenticated users cannot access new print documents', function () {
    auth()->logout();

    $this->get(route('cbt.documents.kartu_meja', ['scheduleId' => $this->schedule->id]))
        ->assertStatus(302);
});
