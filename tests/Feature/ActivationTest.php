<?php

use App\Models\ExamRoom;
use App\Models\ExamSession;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Aktivasi',
        'username' => 'adminaktif',
        'email' => 'adminaktif@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guru = User::create([
        'name' => 'Guru Aktivasi',
        'username' => 'guruaktif',
        'email' => 'guruaktif@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->siswaUser = User::create([
        'name' => 'Siswa Punya Akun',
        'username' => 'siswaakun',
        'email' => 'siswaakun@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'siswa',
        'is_active' => false,
    ]);
    $this->siswaWithUser = Student::create([
        'user_id' => $this->siswaUser->id,
        'nis' => '94001',
        'participant_number' => 'PESERTA-G13-01',
        'name' => 'Siswa Punya Akun',
    ]);

    $this->siswaNoUser = Student::create([
        'user_id' => null,
        'nis' => '94002',
        'participant_number' => 'PESERTA-G13-02',
        'name' => 'Siswa Tanpa Akun',
    ]);

    $this->room = ExamRoom::create([
        'code' => 'R-AKT-01',
        'name' => 'Ruang Aktivasi 1',
        'capacity' => 40,
    ]);
    $this->session = ExamSession::create([
        'code' => 'S-AKT-01',
        'name' => 'Sesi Aktivasi 1',
        'start_time' => '08:00',
        'end_time' => '09:30',
    ]);

    StudentExamAllocation::create([
        'student_id' => $this->siswaWithUser->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'seat_number' => 1,
    ]);
    StudentExamAllocation::create([
        'student_id' => $this->siswaNoUser->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'seat_number' => 2,
    ]);
});

test('admin activates student without account -> creates new user', function () {
    $response = $this->actingAs($this->admin)
        ->post(route('cbt.activation.activate'), [
            'ids' => [$this->siswaNoUser->id],
            'active' => true,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('jumlah', 1)
        ->assertJsonPath('created', 1);

    $this->siswaNoUser->refresh();
    expect($this->siswaNoUser->user_id)->not->toBeNull();
    expect($this->siswaNoUser->user->is_active)->toBeTrue();
});

test('admin deactivates student with existing account', function () {
    $this->siswaUser->update(['is_active' => true]);

    $response = $this->actingAs($this->admin)
        ->post(route('cbt.activation.activate'), [
            'ids' => [$this->siswaWithUser->id],
            'active' => false,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('jumlah', 1)
        ->assertJsonPath('created', 0);

    $this->siswaUser->refresh();
    expect($this->siswaUser->is_active)->toBeFalse();
});

test('guru activates student in same room/session', function () {
    $response = $this->actingAs($this->guru)
        ->post(route('cbt.activation.activate'), [
            'ids' => [$this->siswaWithUser->id],
            'active' => false,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true);

    $this->siswaUser->refresh();
    expect($this->siswaUser->is_active)->toBeFalse();
});

test('activate session enables all students in room+session', function () {
    $this->siswaUser->update(['is_active' => false]);
    $this->siswaNoUser->user_id = null;
    $this->siswaNoUser->save();

    $response = $this->actingAs($this->admin)
        ->post(route('cbt.activation.session'), [
            'ruang_id' => $this->room->id,
            'session_id' => $this->session->id,
            'active' => true,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('jumlah', 2)
        ->assertJsonPath('created', 1);

    $this->siswaUser->refresh();
    $this->siswaNoUser->refresh();
    expect($this->siswaUser->is_active)->toBeTrue()
        ->and($this->siswaNoUser->user_id)->not->toBeNull()
        ->and($this->siswaNoUser->user->is_active)->toBeTrue();
});

test('activate session with no students returns zero', function () {
    $emptyRoom = ExamRoom::create([
        'code' => 'R-EMPTY',
        'name' => 'Ruang Kosong',
        'capacity' => 40,
    ]);

    $response = $this->actingAs($this->admin)
        ->post(route('cbt.activation.session'), [
            'ruang_id' => $emptyRoom->id,
            'session_id' => $this->session->id,
            'active' => true,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('jumlah', 0);
});

test('siswa ruang endpoint returns students in room+session', function () {
    $response = $this->actingAs($this->admin)
        ->get(route('cbt.activation.siswa_ruang').'?ruang_id='.$this->room->id.'&session_id='.$this->session->id);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('total', 2)
        ->assertJsonCount(2, 'siswa');
});

test('siswa ruang endpoint requires ruang_id and session_id', function () {
    $response = $this->actingAs($this->admin)
        ->withHeaders(['Accept' => 'application/json'])
        ->get(route('cbt.activation.siswa_ruang'));

    $response->assertStatus(422);
});

test('guru non-owner cannot activate students in other room', function () {
    $otherRoom = ExamRoom::create([
        'code' => 'R-OTHER',
        'name' => 'Ruang Lain',
        'capacity' => 40,
    ]);
    $otherSession = ExamSession::create([
        'code' => 'S-OTHER',
        'name' => 'Sesi Lain',
        'start_time' => '10:00',
        'end_time' => '11:30',
    ]);

    // Siswa lain di ruang lain
    $otherStudent = Student::create([
        'user_id' => User::create([
            'name' => 'Siswa Lain',
            'username' => 'siswalain',
            'email' => 'siswalain@sekolah.sch.id',
            'password' => bcrypt('secret'),
            'role' => 'siswa',
            'is_active' => false,
        ])->id,
        'nis' => '94003',
        'participant_number' => 'PESERTA-G13-03',
        'name' => 'Siswa Lain',
    ]);
    StudentExamAllocation::create([
        'student_id' => $otherStudent->id,
        'exam_room_id' => $otherRoom->id,
        'exam_session_id' => $otherSession->id,
        'seat_number' => 1,
    ]);

    $response = $this->actingAs($this->guru)
        ->post(route('cbt.activation.activate'), [
            'ids' => [$otherStudent->id],
            'active' => true,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true);

    $otherStudent->refresh();
    expect($otherStudent->user->is_active)->toBeTrue();
});

test('activation routes require authentication', function () {
    $this->post(route('cbt.activation.activate', ['ids' => [1], 'active' => true]))->assertStatus(302);
    $this->get(route('cbt.activation.siswa_ruang', [], [], ['ruang_id' => 1, 'session_id' => 1]))->assertStatus(302);
    $this->post(route('cbt.activation.session', ['ruang_id' => 1, 'session_id' => 1, 'active' => true]))->assertStatus(302);
});
