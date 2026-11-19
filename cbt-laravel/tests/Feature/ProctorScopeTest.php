<?php

use App\Actions\Exam\MulaiUjianAction;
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
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/**
 * Pengawas CI4 hanya dibatasi di view; port ini menegakkannya pada query dan aksi.
 * CI4 reference: app/Controllers/Cbtstatus.php (assigned_ruangs / assigned_sesis).
 */
beforeEach(function () {
    $this->bank = QuestionBank::create([
        'code' => 'SCOPE-1',
        'name' => 'Bank Scope',
        'is_active' => true,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Monitor Bertingkat',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'token' => 'SCOPE1',
        'status' => 'active',
    ]);

    $this->ruangSatu = ExamRoom::create(['code' => 'R1', 'name' => 'Lab Satu', 'capacity' => 10]);
    $this->ruangDua = ExamRoom::create(['code' => 'R2', 'name' => 'Lab Dua', 'capacity' => 10]);
    $this->sesiPagi = ExamSession::create(['code' => 'S1', 'name' => 'Sesi Pagi', 'start_time' => '07:00:00', 'end_time' => '09:00:00']);
    $this->sesiSiang = ExamSession::create(['code' => 'S2', 'name' => 'Sesi Siang', 'start_time' => '10:00:00', 'end_time' => '12:00:00']);

    // (R1,S1) = Andi, (R2,S2) = Beta, (R1,S2) = Cici → pasangan silang uji kebocoran.
    $this->andi = scopeSeatAndStart('ANDI', $this->ruangSatu, $this->sesiPagi);
    $this->beta = scopeSeatAndStart('BETA', $this->ruangDua, $this->sesiSiang);
    $this->cici = scopeSeatAndStart('Cici', $this->ruangSatu, $this->sesiSiang);

    $this->panitia = scopeUser('ptmscope', 'panitia', 'Panitia Scope');
    $this->pengawasSatu = scopeUser('pgwsatu', 'pengawas', 'Pengawas Satu');
    $this->pengawasSilang = scopeUser('pgwsilang', 'pengawas', 'Pengawas Silang');
    $this->pengawasKosong = scopeUser('pgwkosong', 'pengawas', 'Pengawas Kosong');

    foreach ([$this->pengawasSatu, $this->pengawasSilang, $this->pengawasKosong] as $pgw) {
        Teacher::create(['user_id' => $pgw->id, 'nip' => 'NIP-'.$pgw->id, 'name' => $pgw->name]);
    }

    scopeAssign($this->pengawasSatu, $this->ruangSatu, $this->sesiPagi);
    scopeAssign($this->pengawasSilang, $this->ruangSatu, $this->sesiPagi);
    scopeAssign($this->pengawasSilang, $this->ruangDua, $this->sesiSiang);
});

function scopeMonitorAs(User $user): array
{
    $test = test();
    $test->actingAs($user);

    return $test->getJson(route('cbt.proctor.monitor', ['scheduleId' => $test->schedule->id]))
        ->assertOk()
        ->json();
}

test('pengawas hanya melihat peserta pada ruang dan sesi yang ditugaskan', function () {
    $data = scopeMonitorAs($this->pengawasSatu);

    expect(collect($data['participants'])->pluck('student_name')->all())->toBe(['ANDI'])
        ->and($data['summary']['total_participants'])->toBe(1);
});

test('penugasan ganda tidak membuka pasangan ruang sesi yang tidak ditugaskan', function () {
    $data = scopeMonitorAs($this->pengawasSilang);

    expect(collect($data['participants'])->pluck('student_name')->all())->toBe(['ANDI', 'BETA']);
});

test('panitia tetap melihat seluruh peserta sekolah', function () {
    $data = scopeMonitorAs($this->panitia);

    expect($data['participants'])->toHaveCount(3);
});

test('pengawas tanpa penugasan tidak menerima data apa pun', function () {
    $data = scopeMonitorAs($this->pengawasKosong);

    expect($data['participants'])->toBe([])
        ->and($data['not_started'])->toBe([])
        ->and($data['summary']['total_registered'])->toBe(0);

    $this->actingAs($this->pengawasKosong)
        ->get(route('cbt.admin.pengawas'))
        ->assertOk()
        ->assertSee('Anda belum ditugaskan sebagai pengawas ruang', false);
});

test('aksi pengawas pada peserta di luar tugasnya ditolak 403', function () {
    $this->actingAs($this->pengawasSatu);

    $this->postJson("/cbt/proctor/attempts/{$this->andi->id}/reset-login", ['reason' => 'x'])
        ->assertOk();

    $this->postJson("/cbt/proctor/attempts/{$this->beta->id}/reset-login", ['reason' => 'x'])
        ->assertStatus(403);

    $this->postJson("/cbt/proctor/attempts/{$this->cici->id}/force-finish", ['reason' => 'x'])
        ->assertStatus(403);

    expect($this->beta->fresh()->status)->toBe('in_progress')
        ->and($this->beta->fresh()->extra_time_minutes)->toBe(0)
        ->and($this->cici->fresh()->status)->toBe('in_progress');
});

test('panitia boleh mengambil aksi di luar penugasan', function () {
    $this->actingAs($this->panitia)
        ->postJson("/cbt/proctor/attempts/{$this->beta->id}/add-time", ['minutes' => 10, 'reason' => 'x'])
        ->assertOk();

    expect($this->beta->fresh()->extra_time_minutes)->toBe(10);
});

test('mencoba membuka jadwal orang lain lewat query string ditolak', function () {
    $foreign = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Jadwal Milik Orang Lain',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'token' => 'SCOPE2',
        'status' => 'active',
    ]);

    $this->actingAs($this->pengawasSatu)
        ->get(route('cbt.admin.pengawas', ['schedule_id' => $foreign->id]))
        ->assertForbidden();
});

test('halaman hanya menawarkan ruang dan sesi milik penugasan', function () {
    $this->actingAs($this->pengawasSatu)
        ->get(route('cbt.admin.pengawas', ['schedule_id' => $this->schedule->id]))
        ->assertOk()
        ->assertSee('Lab Satu', false)
        ->assertDontSee('Lab Dua', false)
        ->assertSee('Sesi Pagi', false)
        ->assertDontSee('Sesi Siang', false)
        ->assertSee('dibatasi pada ruang dan sesi sesuai pembagian pengawas Anda', false);
});

test('daftar belum ujian ikut dibatasi pada penugasan', function () {
    scopeSeat('DITA', $this->ruangDua, $this->sesiSiang);
    scopeSeat('EDEN', $this->ruangSatu, $this->sesiPagi);
    scopeSeat('Fara', $this->ruangSatu, $this->sesiSiang);

    expect(collect(scopeMonitorAs($this->pengawasSatu)['not_started'])->pluck('student_name')->all())
        ->toBe(['EDEN'])
        ->and(collect(scopeMonitorAs($this->pengawasSilang)['not_started'])->pluck('student_name')->all())
        ->toBe(['DITA', 'EDEN'])
        ->and(collect(scopeMonitorAs($this->pengawasKosong)['not_started'])->pluck('student_name')->all())
        ->toBe([]);
});

// ── helpers ───────────────────────────────────────────────────────────────────

function scopeUser(string $username, string $role, string $name): User
{
    return User::create([
        'name' => $name,
        'username' => $username,
        'email' => "{$username}@sekolah.sch.id",
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function scopeAssign(User $user, ExamRoom $room, ExamSession $session): void
{
    ExamProctorAllocation::create([
        'exam_schedule_id' => test()->schedule->id,
        'exam_room_id' => $room->id,
        'exam_session_id' => $session->id,
        'teacher_id' => Teacher::where('user_id', $user->id)->value('id'),
    ]);
}

function scopeSeat(string $name, ExamRoom $room, ExamSession $session): Student
{
    $test = test();

    $student = Student::create([
        'nis' => 'NIS-'.Str::random(5),
        'participant_number' => 'PES-'.Str::random(5),
        'name' => $name,
    ]);

    StudentExamAllocation::create([
        'student_id' => $student->id,
        'exam_room_id' => $room->id,
        'exam_session_id' => $session->id,
        'seat_number' => 1,
    ]);

    return $student;
}

function scopeSeatAndStart(string $name, ExamRoom $room, ExamSession $session): ExamAttempt
{
    $test = test();
    $student = scopeSeat($name, $room, $session);

    return (new MulaiUjianAction)->execute($test->schedule, $student, 'SCOPE1');
}
