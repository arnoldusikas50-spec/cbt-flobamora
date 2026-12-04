<?php

use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Beranda terskop per peran
|--------------------------------------------------------------------------
| P1 memindahkan batas pandang dari Blade ke kueri controller:
|   - guru    : bank soal, jadwal, attempt, dan log miliknya (teacher_id);
|   - pengawas: hanya jadwal pada ProctorScope-nya, tanpa angka sekolah;
|   - admin/panitia: seluruh sekolah.
|
| Yang dijaga test ini adalah kebocoran data, bukan tampilan: angka agregat dan
| baris jadwal tidak boleh memuat data peran lain, dan kartu KPI yang modulnya
| tidak dimiliki peran harus hilang — bukan tampil dengan angka 0.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = dashUser('admin', 'Admin Sekolah');
    $this->panitia = dashUser('panitia', 'Panitia Sekolah');
    $this->guruA = dashUser('guru', 'Guru Alpha');
    $this->guruB = dashUser('guru', 'Guru Beta');
    $this->pengawas = dashUser('pengawas', 'Pengawas Alpha');

    $this->teacherA = Teacher::create([
        'user_id' => $this->guruA->id,
        'nip' => 'NIP-A',
        'name' => $this->guruA->name,
    ]);
    $this->teacherB = Teacher::create([
        'user_id' => $this->guruB->id,
        'nip' => 'NIP-B',
        'name' => $this->guruB->name,
    ]);
    Teacher::create([
        'user_id' => $this->pengawas->id,
        'nip' => 'NIP-P',
        'name' => $this->pengawas->name,
    ]);

    $this->bankA = QuestionBank::create([
        'code' => 'BANK-A',
        'name' => 'Bank Alpha',
        'teacher_id' => $this->teacherA->id,
        'is_active' => true,
    ]);
    $this->bankB = QuestionBank::create([
        'code' => 'BANK-B',
        'name' => 'Bank Beta',
        'teacher_id' => $this->teacherB->id,
        'is_active' => true,
    ]);

    $this->jadwalA = ExamSchedule::create([
        'question_bank_id' => $this->bankA->id,
        'title' => 'Ujian Alpha',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'token' => 'ALPHA1',
        'status' => 'active',
    ]);
    $this->jadwalB = ExamSchedule::create([
        'question_bank_id' => $this->bankB->id,
        'title' => 'Ujian Beta',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'token' => 'BETA1',
        'status' => 'active',
    ]);

    // Pengawas hanya ditugaskan pada jadwal Alpha.
    $ruang = ExamRoom::create(['code' => 'R-A', 'name' => 'Lab Alpha', 'capacity' => 20]);
    $sesi = ExamSession::create([
        'code' => 'S-A',
        'name' => 'Sesi Alpha',
        'start_time' => '07:00:00',
        'end_time' => '09:00:00',
    ]);
    ExamProctorAllocation::create([
        'exam_schedule_id' => $this->jadwalA->id,
        'exam_room_id' => $ruang->id,
        'exam_session_id' => $sesi->id,
        'teacher_id' => Teacher::where('user_id', $this->pengawas->id)->value('id'),
    ]);

    // Dua peserta dengan log masing-masing, satu per jadwal.
    $this->alfa = dashPeserta('Alfa', $this->jadwalA, '10.0.0.11');
    $this->beta = dashPeserta('Beta', $this->jadwalB, '10.0.0.22');
});

test('admin melihat seluruh jadwal dan kartu data sekolah', function () {
    $html = $this->actingAs($this->admin)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Ujian Alpha')
        ->and($html)->toContain('Ujian Beta')
        ->and($html)->toContain('Jumlah Siswa')
        ->and($html)->toContain('Jumlah Ruangan')
        ->and($html)->toContain('ALFA')
        ->and($html)->toContain('BETA');
});

test('panitia memakai skop sekolah dengan subjudul kesiapan hari-H', function () {
    $html = $this->actingAs($this->panitia)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Ujian Alpha')
        ->and($html)->toContain('Ujian Beta')
        ->and($html)->toContain('Jumlah Siswa')
        ->and($html)->toContain('Kesiapan ujian sekolah');
});

test('guru hanya menerima bank, jadwal, dan log miliknya', function () {
    $html = $this->actingAs($this->guruA)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Ujian Alpha')
        ->and($html)->not->toContain('Ujian Beta')
        ->and($html)->toContain('Butir Soal')
        ->and($html)->not->toContain('Jumlah Siswa')
        ->and($html)->not->toContain('Jumlah Ruangan')
        // Log lintas sekolah tidak boleh ikut: hanya jejak peserta jadwal Alpha.
        ->and($html)->toContain('ALFA')
        ->and($html)->not->toContain('BETA');
});

test('pengawas hanya menerima jadwal penugasannya tanpa angka sekolah', function () {
    $html = $this->actingAs($this->pengawas)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Ujian Alpha')
        ->and($html)->not->toContain('Ujian Beta')
        ->and($html)->toContain('Ruang Tugas')
        ->and($html)->not->toContain('Jumlah Siswa')
        ->and($html)->not->toContain('Jumlah Ruangan')
        ->and($html)->not->toContain('Butir Soal')
        ->and($html)->not->toContain('Log Aktivitas Terkini')
        ->and($html)->toContain('Penugasan pengawasan Anda');
});

test('pengawas tanpa penugasan tidak melihat jadwal mana pun', function () {
    $kosong = dashUser('pengawas', 'Pengawas Kosong');
    Teacher::create(['user_id' => $kosong->id, 'nip' => 'NIP-K', 'name' => $kosong->name]);

    $html = $this->actingAs($kosong)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->not->toContain('Ujian Alpha')
        ->and($html)->not->toContain('Ujian Beta')
        ->and($html)->toContain('Belum ada penugasan pengawasan');
});

// ── helpers ───────────────────────────────────────────────────────────────────

function dashUser(string $role, string $name): User
{
    static $n = 0;
    $n++;

    return User::create([
        'name' => $name,
        'username' => 'dash-'.$role.'-'.$n,
        'email' => 'dash-'.$role.'-'.$n.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function dashPeserta(string $name, ExamSchedule $jadwal, string $ip): Student
{
    static $n = 0;
    $n++;

    $siswa = Student::create([
        'nis' => 'NIS-DASH-'.$n,
        'participant_number' => 'PES-DASH-'.$n,
        'name' => $name,
    ]);

    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $jadwal->id,
        'student_id' => $siswa->id,
        'started_at' => Carbon::now()->subMinutes(5),
        'allocated_duration_minutes' => 60,
        'status' => 'in_progress',
    ]);

    ExamActivityLog::create([
        'student_id' => $siswa->id,
        'exam_attempt_id' => $attempt->id,
        'event_type' => 'LOGIN_SUCCESS',
        'payload' => ['username' => $siswa->nis],
        'ip_address' => $ip,
        'occurred_at' => Carbon::now(),
    ]);

    return $siswa;
}
