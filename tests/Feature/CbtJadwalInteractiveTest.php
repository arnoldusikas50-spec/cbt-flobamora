<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\ExamSchedule;
use App\Models\ExamType;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/* ────────────────────────────────────────────────────────────────────────── */
/*  Helpers                                                                   */
/* ────────────────────────────────────────────────────────────────────────── */

function cjMakeUser(string $role = 'admin'): User
{
    static $counter = 0;
    $counter++;
    $user = User::create([
        'name'      => ucfirst($role) . " Jdw{$counter}",
        'username'  => "{$role}jdw{$counter}",
        'email'     => "{$role}jdw{$counter}@sekolah.test",
        'password'  => bcrypt('secret'),
        'role'      => $role,
        'is_active' => true,
    ]);

    if ($role === 'guru') {
        Teacher::create([
            'user_id' => $user->id,
            'nip'     => '19850101' . str_pad((string)$counter, 6, '0', STR_PAD_LEFT),
            'name'    => $user->name,
            'email'   => $user->email,
        ]);
    }

    return $user;
}

function cjMakeSchedule(array $attrs = []): ExamSchedule
{
    // Counter deterministik: rand() bisa menabrak UNIQUE subjects.code /
    // question_banks.code bila satu test membuat lebih dari satu jadwal.
    static $counter = 0;
    $counter++;
    $suffix = str_pad((string) $counter, 4, '0', STR_PAD_LEFT);

    $tp  = AcademicYear::firstOrCreate(['year' => '2025/2026'], ['is_active' => true]);
    $smt = AcademicSemester::firstOrCreate(['academic_year_id' => $tp->id, 'semester' => '1'], ['is_active' => true]);
    $sub = Subject::create(['name' => 'Biologi Jdw ' . $suffix, 'code' => 'BIO' . $suffix]);
    $et  = ExamType::firstOrCreate(['name' => 'PTS'], ['code' => 'PTS']);

    $bank = QuestionBank::create([
        'code'                 => 'BNK-JDW-' . $suffix,
        'name'                 => 'Bank Soal Biologi',
        'subject_id'           => $sub->id,
        'level'                => '11',
        'academic_year_id'     => $tp->id,
        'academic_semester_id' => $smt->id,
        'status_soal'          => 1,
    ]);

    return ExamSchedule::create(array_merge([
        'title'                => 'Penilaian Tengah Semester Biologi',
        'question_bank_id'     => $bank->id,
        'exam_type_id'         => $et->id,
        'academic_year_id'     => $tp->id,
        'academic_semester_id' => $smt->id,
        'start_time'           => Carbon::now()->subHour(),
        'end_time'             => Carbon::now()->addHours(2),
        'duration_minutes'     => 90,
        'jam_ke'               => 1,
        'kkm'                  => 75,
        'token'                => 'PTSBIO',
        'status'               => 'active',
        'require_token'        => true,
        'randomize_questions'  => true,
        'randomize_options'    => true,
        'show_results'         => false,
    ], $attrs));
}

/* ────────────────────────────────────────────────────────────────────────── */
/*  1. Render View Mode 1 (List) & Mode 2 (Grid)                              */
/* ────────────────────────────────────────────────────────────────────────── */

it('renders jadwal page in mode 1 list and passes CI4 view variables', function () {
    $admin = cjMakeUser('admin');
    $sch   = cjMakeSchedule();

    $res = $this->actingAs($admin)->get(route('cbt.admin.jadwal', ['mode' => '1']));

    $res->assertStatus(200)
        ->assertViewHas('schedules')
        ->assertViewHas('banks')
        ->assertViewHas('examTypes')
        ->assertViewHas('academicYears')
        ->assertViewHas('academicSemesters')
        ->assertViewHas('mode', '1')
        ->assertViewHas('levels')
        ->assertViewHas('mapels')
        ->assertViewHas('gurus')
        ->assertSee('Manajemen Jadwal Ujian')
        ->assertSee('Kode Warna Jadwal')
        ->assertSee('Sedang dilaksanakan / Aktif')
        ->assertSee('Jadwal Ujian')
        ->assertSee($sch->title)
        ->assertSee('PTSBIO');
});

it('renders jadwal page in mode 2 grid', function () {
    $admin = cjMakeUser('admin');
    $sch   = cjMakeSchedule();

    $res = $this->actingAs($admin)->get(route('cbt.admin.jadwal', ['mode' => '2']));

    $res->assertStatus(200)
        ->assertViewHas('mode', '2')
        ->assertSee($sch->title)
        ->assertDontSee('Daftar Jadwal Penyelenggaraan Ujian');
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  2. Filter jadwal by search / q                                            */
/* ────────────────────────────────────────────────────────────────────────── */

it('filters schedules by search query', function () {
    $admin = cjMakeUser('admin');
    cjMakeSchedule(['title' => 'UJIAN_FISIKA_LANGKA']);
    cjMakeSchedule(['title' => 'Ujian Kimia Biasa']);

    $res = $this->actingAs($admin)->get(route('cbt.admin.jadwal', ['q' => 'UJIAN_FISIKA_LANGKA']));

    $res->assertStatus(200);
    $schedules = $res->viewData('schedules');
    expect($schedules->count())->toBe(1);
    expect($schedules->first()->title)->toBe('UJIAN_FISIKA_LANGKA');
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  3. Toggle status via AJAX (aktifkanJadwal)                                */
/* ────────────────────────────────────────────────────────────────────────── */

it('toggles schedule status via aktifkan_jadwal endpoint', function () {
    $admin = cjMakeUser('admin');
    $sch   = cjMakeSchedule(['status' => 'active']);

    $res = $this->actingAs($admin)->postJson(route('cbtjadwal.aktifkan'), [
        'id_jadwal' => $sch->id,
        'method'    => 1, // CI4 convention: method 1 disables active schedule
    ]);

    $res->assertStatus(200)->assertJson(['status' => true]);
    expect($sch->fresh()->status)->toBe('closed');

    // Toggle back
    $res2 = $this->actingAs($admin)->postJson(route('cbtjadwal.aktifkan'), [
        'id_jadwal' => $sch->id,
        'method'    => 0, // method 0 activates schedule
    ]);

    $res2->assertStatus(200)->assertJson(['status' => true]);
    expect($sch->fresh()->status)->toBe('active');
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  4. Bulk delete schedules (deleteAllJadwal)                                */
/* ────────────────────────────────────────────────────────────────────────── */

it('bulk deletes schedules via deleteAllJadwal', function () {
    $admin = cjMakeUser('admin');
    $s1    = cjMakeSchedule();
    $s2    = cjMakeSchedule();

    $res = $this->actingAs($admin)->postJson(route('cbtjadwal.delete_all'), [
        'checked' => json_encode([$s1->id, $s2->id]),
    ]);

    $res->assertStatus(200)
        ->assertJson(['status' => true])
        ->assertJsonPath('data.deleted', 2);

    $this->assertSoftDeleted('exam_schedules', ['id' => $s1->id]);
    $this->assertSoftDeleted('exam_schedules', ['id' => $s2->id]);
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  5. Legacy URL /cbtjadwal serves schedule page                             */
/* ────────────────────────────────────────────────────────────────────────── */

it('serves legacy /cbtjadwal URL', function () {
    $admin = cjMakeUser('admin');
    $sch   = cjMakeSchedule();

    $res = $this->actingAs($admin)->get('/cbtjadwal?mode=1');

    $res->assertStatus(200)
        ->assertSee('Jadwal Penilaian')
        ->assertSee($sch->title);
});
