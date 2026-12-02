<?php

use App\Enums\QuestionType;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->ay = AcademicYear::create([
        'year' => '2026/2027',
        'is_active' => true,
    ]);

    $this->sem = AcademicSemester::create([
        'academic_year_id' => $this->ay->id,
        'semester' => 'ganjil',
        'is_active' => true,
    ]);

    $this->admin = User::factory()->create([
        'name' => 'Admin Test',
        'username' => 'admin_test',
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->pengawas = User::factory()->create([
        'name' => 'Pengawas Test',
        'username' => 'pengawas_test',
        'role' => 'pengawas',
        'is_active' => true,
    ]);

    $this->subject = Subject::create([
        'code' => 'MAT-01',
        'name' => 'Matematika',
    ]);

    $this->classroom = Classroom::create([
        'name' => 'X-A',
        'level' => '10',
    ]);

    $this->room = ExamRoom::create([
        'code' => 'R01',
        'name' => 'Ruang 01',
        'capacity' => 30,
    ]);

    $this->session = ExamSession::create([
        'code' => 'S1',
        'name' => 'Sesi 1',
        'start_time' => '07:30:00',
        'end_time' => '09:30:00',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-STATUS-01',
        'name' => 'Bank Soal Status Test',
        'subject_id' => $this->subject->id,
        'classrooms_scope' => [$this->classroom->id],
        'is_active' => true,
    ]);

    $this->question = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => '2 + 2 = ?',
        'options' => ['A' => '3', 'B' => '4'],
        'answer_key' => 'B',
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Matematika Harian',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'token' => 'MATH01',
        'require_token' => true,
        'status' => 'active',
        'jam_ke' => 1,
    ]);

    $this->student = Student::create([
        'nis' => '1001',
        'nisn' => '0011223344',
        'name' => 'Budi Santoso',
        'classroom_id' => $this->classroom->id,
        'academic_year_id' => $this->ay->id,
    ]);

    $this->allocation = StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'academic_year_id' => $this->ay->id,
    ]);
});

test('monitoring index page renders successfully for admin and pengawas', function () {
    $this->actingAs($this->admin);
    $resAdmin = $this->get(route('cbt.status.index'));
    $resAdmin->assertOk();
    $resAdmin->assertSee('Monitoring Ujian Realtime');
    $resAdmin->assertSee('Pilih Jadwal:');

    $this->actingAs($this->pengawas);
    $resPengawas = $this->get(route('cbt.status.index'));
    $resPengawas->assertOk();
});

test('monitoring index page rejects guests', function () {
    $this->get(route('cbt.status.index'))->assertRedirect(route('login.admin'));
});

test('getTglJadwalUjian returns schedule, room, session, and classroom cascades', function () {
    $this->actingAs($this->admin);

    $res = $this->get(route('cbt.status.tgl_jadwal'));
    $res->assertOk();
    $res->assertJsonStructure([
        'jadwal',
        'ruang',
        'sesi',
        'kelas',
        'all_jadwal',
    ]);

    $data = $res->json();
    expect($data['jadwal'])->not->toBeEmpty();
});

test('getJadwalKelas returns classroom list for given date', function () {
    $this->actingAs($this->admin);

    $date = $this->schedule->start_time->format('Y-m-d');
    $res = $this->get(route('cbt.status.jadwal_kelas', ['tgl' => $date]));
    $res->assertOk();

    $json = $res->json();
    expect($json)->toBeArray();
    expect(count($json))->toBeGreaterThanOrEqual(1);
    expect($json[0]['nama_kelas'])->toBe('X-A');
});

test('getStatusSiswa returns empty structure when no date provided', function () {
    $this->actingAs($this->admin);

    $res = $this->get(route('cbt.status.data'));
    $res->assertOk();
    $res->assertJson([
        'jadwals' => [],
        'sesisiswa' => [],
        'is_empty' => true,
    ]);
});

test('getStatusSiswa returns formatted students and schedule data', function () {
    $this->actingAs($this->admin);

    $this->bank->update(['soal_agama' => 'ISLAM']);
    $this->student->update(['religion' => 'Islam']);

    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'status' => 'in_progress',
        'session_token' => 'active-token-123',
        'allocated_duration_minutes' => 60,
    ]);

    $date = $this->schedule->start_time->format('Y-m-d');
    $res = $this->get(route('cbt.status.data', [
        'tgl' => $date,
        'ruang' => $this->room->id,
        'sesi' => $this->session->id,
    ]));

    $res->assertOk();
    $data = $res->json();

    expect($data['jadwals'])->not->toBeEmpty();
    expect($data['sesisiswa'])->not->toBeEmpty();
    expect($data['sesisiswa'][0]['siswa']['nama'])->toBe('BUDI SANTOSO');
    expect($data['sesisiswa'][0]['cbtsiswa'][0]['id_cbt_siswa'])->toBe($attempt->id);
    expect($data['jadwals'][0]['bank']['soal_agama'])->toBe('ISLAM');
    expect($data['sesisiswa'][0]['siswa']['agama_kode'])->toBe('ISLAM');
});

test('applyAction reset rotates student session token without touching status', function () {
    $this->actingAs($this->admin);

    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(15),
        'status' => 'in_progress',
        'session_token' => 'jwt-session-xyz',
        'allocated_duration_minutes' => 60,
    ]);

    $payload = [
        'data' => json_encode([
            'reset' => [
                [
                    'id_jadwal' => $this->schedule->id,
                    'id_cbt_siswa' => [$attempt->id],
                ],
            ],
            'force' => [],
            'ulang' => [],
            'blokir' => [],
            'unblokir' => [],
        ]),
    ];

    $res = $this->post(route('cbt.status.apply_action'), $payload);
    $res->assertOk();
    $res->assertJson(['status' => true]);

    $attempt->refresh();
    // Token dirotasi (bukan null): token lama langsung ditolak, status tetap in_progress.
    expect($attempt->session_token)->not->toBeNull();
    expect($attempt->session_token)->not->toBe('jwt-session-xyz');
    expect($attempt->status)->toBe('in_progress');
});

test('applyAction force marks attempt as completed', function () {
    $this->actingAs($this->admin);

    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(20),
        'status' => 'in_progress',
        'allocated_duration_minutes' => 60,
    ]);

    $payload = [
        'data' => json_encode([
            'reset' => [],
            'force' => [
                [
                    'id_jadwal' => $this->schedule->id,
                    'id_cbt_siswa' => [$attempt->id],
                    'id_siswa' => [$this->student->id],
                ],
            ],
            'ulang' => [],
            'blokir' => [],
            'unblokir' => [],
        ]),
    ];

    $res = $this->post(route('cbt.status.apply_action'), $payload);
    $res->assertOk();

    $attempt->refresh();
    expect($attempt->status)->toBe('completed');
    expect($attempt->completed_at)->not->toBeNull();
});

test('applyAction ulang resets attempt in place instead of deleting it', function () {
    $this->actingAs($this->admin);

    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(30),
        'completed_at' => Carbon::now()->subMinutes(5),
        'status' => 'completed',
        'allocated_duration_minutes' => 60,
    ]);

    ExamAnswer::create([
        'exam_attempt_id' => $attempt->id,
        'question_id' => $this->question->id,
        'answer' => 'B',
        'is_correct' => true,
        'score' => 100,
    ]);

    ExamResult::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'exam_attempt_id' => $attempt->id,
        'score' => 100,
        'total_questions' => 1,
        'correct_answers' => 1,
        'wrong_answers' => 0,
    ]);

    $payload = [
        'data' => json_encode([
            'reset' => [],
            'force' => [],
            'ulang' => [
                [
                    'id_jadwal' => $this->schedule->id,
                    'id_cbt_siswa' => [$attempt->id],
                    'id_siswa' => [$this->student->id],
                ],
            ],
            'blokir' => [],
            'unblokir' => [],
        ]),
    ];

    $res = $this->post(route('cbt.status.apply_action'), $payload);
    $res->assertOk();

    // Attempt dipertahankan (bukan dihapus) agar audit & attempt_number utuh;
    // jawaban & hasil dihapus, status kembali ke not_started.
    $attempt->refresh();
    expect($attempt)->not->toBeNull();
    expect($attempt->status)->toBe('not_started');
    expect($attempt->started_at)->toBeNull();
    expect(ExamAnswer::where('exam_attempt_id', $attempt->id)->count())->toBe(0);
    expect(ExamResult::where('exam_schedule_id', $this->schedule->id)->where('student_id', $this->student->id)->count())->toBe(0);
});

test('applyAction blokir and unblokir toggles attempt status', function () {
    $this->actingAs($this->admin);

    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'status' => 'in_progress',
        'allocated_duration_minutes' => 60,
    ]);

    // Blokir
    $resBlokir = $this->post(route('cbt.status.apply_action'), [
        'data' => json_encode([
            'reset' => [], 'force' => [], 'ulang' => [],
            'blokir' => [['id_jadwal' => $this->schedule->id, 'id_cbt_siswa' => [$attempt->id]]],
            'unblokir' => [],
        ]),
    ]);
    $resBlokir->assertOk();

    $attempt->refresh();
    expect($attempt->status)->toBe('blocked');

    // Unblokir
    $resUnblokir = $this->post(route('cbt.status.apply_action'), [
        'data' => json_encode([
            'reset' => [], 'force' => [], 'ulang' => [], 'blokir' => [],
            'unblokir' => [['id_jadwal' => $this->schedule->id, 'id_cbt_siswa' => [$attempt->id]]],
        ]),
    ]);
    $resUnblokir->assertOk();

    $attempt->refresh();
    expect($attempt->status)->toBe('in_progress');
});

test('individual resetLogin endpoint rotates session token', function () {
    $this->actingAs($this->admin);

    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(5),
        'status' => 'in_progress',
        'session_token' => 'user-session-token',
        'allocated_duration_minutes' => 60,
    ]);

    $res = $this->post(route('cbt.status.reset_login'), [
        'id_cbt_siswa' => $attempt->id,
    ]);

    $res->assertOk();
    $res->assertJson(['status' => true]);

    $attempt->refresh();
    expect($attempt->session_token)->not->toBeNull();
    expect($attempt->session_token)->not->toBe('user-session-token');
});

test('individual resetWaktu increments extra_time_minutes', function () {
    $this->actingAs($this->admin);

    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(30),
        'status' => 'in_progress',
        'extra_time_minutes' => 0,
        'allocated_duration_minutes' => 60,
    ]);

    $res = $this->post(route('cbt.status.reset_waktu'), [
        'id_cbt_siswa' => $attempt->id,
        'tambah_menit' => 15,
    ]);

    $res->assertOk();
    $attempt->refresh();
    expect($attempt->extra_time_minutes)->toBe(15);
});

test('resetTimer mode 1 updates started_at to now', function () {
    $this->actingAs($this->admin);

    $past = Carbon::now()->subMinutes(45);
    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => $past,
        'status' => 'in_progress',
        'extra_time_minutes' => 10,
        'allocated_duration_minutes' => 60,
    ]);

    $res = $this->post(route('cbt.status.reset_timer'), [
        'id_cbt_siswa' => $attempt->id,
        'reset' => '1',
    ]);

    $res->assertOk();
    $attempt->refresh();
    expect($attempt->started_at->isAfter($past))->toBeTrue();
    expect($attempt->extra_time_minutes)->toBe(0);
});

test('getSiswaUjian returns students in progress and completed', function () {
    $this->actingAs($this->admin);

    ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'status' => 'in_progress',
        'allocated_duration_minutes' => 60,
    ]);

    $res = $this->get(route('cbt.status.siswa_ujian', ['id_jadwal' => $this->schedule->id]));
    $res->assertOk();

    $json = $res->json();
    expect($json['sedang_ujian'])->not->toBeEmpty();
    expect($json['sedang_ujian'][0]['nama'])->toBe('BUDI SANTOSO');
});

test('getSiswaBelumUjian returns allocated students without attempt', function () {
    $this->actingAs($this->admin);

    $res = $this->get(route('cbt.status.siswa_belum', ['id_jadwal' => $this->schedule->id]));
    $res->assertOk();

    $json = $res->json();
    expect($json['belum_ujian'])->not->toBeEmpty();
    expect($json['belum_ujian'][0]['nama'])->toBe('BUDI SANTOSO');
});

test('getLiveStats returns exam statistics structure', function () {
    $this->actingAs($this->admin);

    $date = $this->schedule->start_time->format('Y-m-d');
    $res = $this->get(route('cbt.status.live_stats', ['tgl' => $date]));
    $res->assertOk();

    $json = $res->json();
    expect($json)->toHaveKeys(['status', 'today', 'jadwals']);
    expect($json['jadwals'])->toBeArray();
});

test('legacy CI4 /cbtstatus endpoints operate correctly', function () {
    $this->actingAs($this->admin);

    // Legacy date endpoint
    $resDate = $this->get('/cbtstatus/gettgljadwalujian');
    $resDate->assertOk();
    $resDate->assertJsonStructure(['jadwal', 'ruang', 'sesi', 'kelas']);

    // Legacy status endpoint
    $date = $this->schedule->start_time->format('Y-m-d');
    $resStatus = $this->get('/cbtstatus/getstatussiswa?tgl='.$date);
    $resStatus->assertOk();
    $resStatus->assertJsonStructure(['jadwals', 'sesisiswa']);

    // Legacy live stats
    $resLive = $this->get('/cbtstatus/live_stats?tgl='.$date);
    $resLive->assertOk();
});
