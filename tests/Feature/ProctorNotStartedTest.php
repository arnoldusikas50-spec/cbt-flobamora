<?php

use App\Actions\Exam\MulaiUjianAction;
use App\Models\Classroom;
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

/**
 * Stage 2 monitor: roster "belum ujian" (port CI4 getSiswaBelumUjian) dan filter ruang/sesi.
 */
beforeEach(function () {
    $this->kelasA = Classroom::create(['level' => '12', 'major' => 'IPA', 'name' => 'XII IPA 1']);
    $this->kelasB = Classroom::create(['level' => '12', 'major' => 'IPS', 'name' => 'XII IPS 2']);

    $this->bank = QuestionBank::create([
        'code' => 'MON-ROSTER',
        'name' => 'Bank Roster Monitor',
        'is_active' => true,
        'classrooms_scope' => [$this->kelasA->id],
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Roster Monitor',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'token' => 'ROSTER1',
        'status' => 'active',
    ]);

    $this->ruang = ExamRoom::create(['code' => 'R-01', 'name' => 'Lab 1', 'capacity' => 20]);
    $this->ruangLain = ExamRoom::create(['code' => 'R-02', 'name' => 'Lab 2', 'capacity' => 20]);
    $this->sesi = ExamSession::create([
        'code' => 'S-01',
        'name' => 'Sesi 1',
        'start_time' => '07:30:00',
        'end_time' => '09:00:00',
    ]);

    $this->siswaMulai = Student::create([
        'classroom_id' => $this->kelasA->id,
        'nis' => '5001',
        'participant_number' => 'PES-5001',
        'name' => 'Sudah Ujian',
    ]);
    $this->siswaBelum = Student::create([
        'classroom_id' => $this->kelasA->id,
        'nis' => '5002',
        'participant_number' => 'PES-5002',
        'name' => 'BELUM UJIAN',
    ]);
    $this->siswaLuarScope = Student::create([
        'classroom_id' => $this->kelasB->id,
        'nis' => '5003',
        'participant_number' => 'PES-5003',
        'name' => 'LUAR CAKUPAN',
    ]);

    foreach ([$this->siswaMulai, $this->siswaBelum] as $i => $siswa) {
        StudentExamAllocation::create([
            'student_id' => $siswa->id,
            'exam_room_id' => $i === 0 ? $this->ruang->id : $this->ruangLain->id,
            'exam_session_id' => $this->sesi->id,
            'seat_number' => $i + 1,
        ]);
    }
    StudentExamAllocation::create([
        'student_id' => $this->siswaLuarScope->id,
        'exam_room_id' => $this->ruang->id,
        'exam_session_id' => $this->sesi->id,
        'seat_number' => 9,
    ]);

    $this->attempt = (new MulaiUjianAction)->execute($this->schedule, $this->siswaMulai, 'ROSTER1');

    $this->pengawas = User::create([
        'name' => 'Pengawas Roster',
        'username' => 'pgwroster',
        'email' => 'pgwroster@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'pengawas',
        'is_active' => true,
    ]);

    $this->teacher = Teacher::create([
        'user_id' => $this->pengawas->id,
        'nip' => '198001012010011001',
        'name' => 'Pengawas Roster',
    ]);

    // Pengawas ini memegang kedua lab pada sesi 1 jadwal ini.
    foreach ([$this->ruang, $this->ruangLain] as $ruang) {
        ExamProctorAllocation::create([
            'exam_schedule_id' => $this->schedule->id,
            'exam_room_id' => $ruang->id,
            'exam_session_id' => $this->sesi->id,
            'teacher_id' => $this->teacher->id,
        ]);
    }

    $this->actingAs($this->pengawas);
});

function rosterMonitor(array $query = []): array
{
    return test()->getJson(route('cbt.proctor.monitor', array_merge(['scheduleId' => test()->schedule->id], $query)))
        ->assertOk()
        ->json();
}

test('daftar belum ujian hanya berisi siswa ber-cakupan yang belum punya attempt', function () {
    $data = rosterMonitor();

    expect(collect($data['not_started'])->pluck('student_name')->all())
        ->toBe(['BELUM UJIAN'])
        ->and($data['summary']['not_started'])->toBe(1)
        ->and($data['summary']['total_participants'])->toBe(1)
        ->and($data['summary']['total_registered'])->toBe(2);
});

test('baris belum ujian memakai field persis seperti yang dibaca view', function () {
    $blade = file_get_contents(base_path('resources/views/cbt/admin/status/index.blade.php'));

    // Ambil hanya blok baris not_started — blade juga memakai variabel `s`
    // untuk segmen status dan state Alpine di tempat lain.
    $start = strpos($blade, 'x-for="s in filteredNotStarted"');
    expect($start)->not->toBeFalse();
    $block = substr($blade, $start, strpos($blade, '</template>', $start) - $start);

    preg_match_all('/\bs\.([a-z_]+[a-z])/i', $block, $m);
    $fields = array_values(array_unique($m[1]));

    expect($fields)->not->toBeEmpty();

    $row = rosterMonitor()['not_started'][0];
    $missing = array_values(array_diff($fields, array_keys($row)));
    expect($missing)->toBe([], 'Field belum-ujian dibaca view tapi tidak dikirim API: '.implode(', ', $missing));

    expect($row['participant_number'])->toBe('PES-5002')
        ->and($row['nis'])->toBe('5002')
        ->and($row['class_name'])->toBe('XII IPA 1')
        ->and($row['room_name'])->toBe('Lab 2')
        ->and($row['session_name'])->toBe('Sesi 1');
});

test('bank tanpa cakupan kelas tidak membuat monitor panitia memuat seluruh buku siswa', function () {
    $this->bank->update(['classrooms_scope' => null]);

    $panitia = User::create([
        'name' => 'Panitia Monitor',
        'username' => 'ptmmonitor',
        'email' => 'ptmmonitor@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'panitia',
        'is_active' => true,
    ]);
    $this->actingAs($panitia);

    $data = rosterMonitor();

    expect($data['not_started'])->toBe([])
        ->and($data['summary']['not_started'])->toBe(0);
});

test('pengawas tanpa cakupan kelas tetap hanya melihat siswa di ruangnya', function () {
    $this->bank->update(['classrooms_scope' => null]);

    $names = collect(rosterMonitor()['not_started'])->pluck('student_name')->all();

    expect($names)->toBe(['BELUM UJIAN', 'LUAR CAKUPAN']);
});

test('filter ruang menyaring peserta yang sedang ujian dan yang belum ujian', function () {
    $all = rosterMonitor();
    expect($all['participants'])->toHaveCount(1)
        ->and($all['not_started'])->toHaveCount(1);

    // Siswa yang sudah ujian duduk di Lab 1; yang belum duduk di Lab 2.
    $lab1 = rosterMonitor(['room_id' => $this->ruang->id]);
    expect($lab1['participants'])->toHaveCount(1)
        ->and($lab1['participants'][0]['room_name'])->toBe('Lab 1')
        ->and($lab1['not_started'])->toBe([]);

    $lab2 = rosterMonitor(['room_id' => $this->ruangLain->id]);
    expect($lab2['participants'])->toBe([])
        ->and(collect($lab2['not_started'])->pluck('student_name')->all())->toBe(['BELUM UJIAN']);
});

test('filter sesi menyaring kedua daftar', function () {
    $data = rosterMonitor(['session_id' => $this->sesi->id]);
    expect($data['participants'])->toHaveCount(1)
        ->and($data['not_started'])->toHaveCount(1);

    $sesiKosong = ExamSession::create([
        'code' => 'S-09',
        'name' => 'Sesi Cadangan',
        'start_time' => '10:00:00',
        'end_time' => '11:30:00',
    ]);

    $data = rosterMonitor(['session_id' => $sesiKosong->id]);
    expect($data['participants'])->toBe([])
        ->and($data['not_started'])->toBe([]);
});

test('halaman monitor menyajikan filter ruang, sesi dan panel belum ujian', function () {
    $this->get(route('cbt.status.index', ['schedule_id' => $this->schedule->id, 'room_id' => $this->ruang->id]))
        ->assertOk()
        ->assertSee('Belum Mulai Ujian', false)
        ->assertSee('aria-label="Filter ruang"', false)
        ->assertSee('aria-label="Filter sesi"', false)
        ->assertSee('x-model="roomId"', false)
        ->assertSee('x-model="sessionId"', false)
        ->assertSee('name="room_id"', false)
        ->assertSee('name="session_id"', false);
});
