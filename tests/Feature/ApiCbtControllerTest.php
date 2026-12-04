<?php

use App\Jobs\RecalculateExamScheduleScore;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::create([
        'name' => 'Api Siswa',
        'username' => 'apiswa',
        'email' => 'api@siswa.sch.id',
        'password' => bcrypt('rahasia123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->user->id,
        'nis' => '8001',
        'participant_number' => 'PESERTA-E-01',
        'name' => 'Api Siswa',
    ]);

    $this->plainToken = $this->user->generateApiToken();
    $this->tokenHeader = ['Authorization' => 'Bearer '.$this->plainToken];

    $this->bank = QuestionBank::create([
        'code' => 'BANK-API-01',
        'name' => 'Bahasa Inggris API',
        'total_questions' => 3,
        'total_displayed' => 3,
        'is_active' => true,
    ]);

    $this->q1 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => 'What is 2 + 2?',
        'options' => ['A' => '3', 'B' => '4', 'C' => '5'],
        'answer_key' => 'B',
        'weight' => 1.0,
    ]);

    $this->q2 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 2,
        'content' => 'Planet terdekat dari matahari?',
        'options' => ['A' => 'Venus', 'B' => 'Earth', 'C' => 'Mars'],
        'answer_key' => 'B',
        'weight' => 1.0,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian API Demo',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'status' => 'active',
        'require_token' => true,
        'token' => 'API-TOKEN-123',
        'kkm' => 75.00,
        'remedial_max_attempts' => 1,
        'show_results' => true,
        'randomize_options' => false,
    ]);

    $this->room = ExamRoom::create([
        'code' => 'API-R1',
        'name' => 'Ruang API 1',
        'capacity' => 40,
    ]);

    $this->session = ExamSession::create([
        'code' => 'API-S1',
        'name' => 'Sesi API 1',
        'start_time' => '08:00',
        'end_time' => '09:30',
    ]);

    StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'seat_number' => 5,
    ]);

    $this->attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'allocated_duration_minutes' => 60,
        'status' => 'in_progress',
    ]);
});

test('login via /cbt/api/login returns bearer token (FR-API-01)', function () {
    $response = $this->post(route('cbt.api.login'), [
        'identifier' => 'apiswa',
        'password' => 'rahasia123',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['token', 'token_type', 'user' => ['role']]])
        ->assertJsonPath('data.token_type', 'Bearer');

    $this->assertDatabaseHas('users', [
        'id' => $this->user->id,
        'api_token' => hash('sha256', $response->json('data.token')),
    ]);
});

test('login gagal untuk kredensial salah', function () {
    $this->post(route('cbt.api.login'), [
        'identifier' => 'apiswa',
        'password' => 'salah',
    ])->assertStatus(401)->assertJsonPath('success', false);
});

test('me menolak akun yang baru dinonaktifkan', function () {
    // Token issued sebelum penonaktifan tidak boleh tetap dipakai membaca profil —
    // ApiTokenMiddleware sudah menyaring is_active, me() harus sama.
    $this->get(route('api.v1.auth.me'), $this->tokenHeader)->assertStatus(200);

    $this->user->update(['is_active' => false]);

    $this->get(route('api.v1.auth.me'), $this->tokenHeader)->assertStatus(401);
});

test('jadwal dikembalikan untuk siswa yang teralokasi', function () {
    $response = $this->get(route('cbt.api.jadwal'), $this->tokenHeader);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.id', $this->schedule->id)
        ->assertJsonPath('data.0.title', 'Ujian API Demo')
        ->assertJsonPath('data.0.allocation.seat_number', '5')
        ->assertJsonPath('data.0.current_attempt.id', $this->attempt->id);
});

test('jadwal tanpa token diblokir', function () {
    $this->get(route('cbt.api.jadwal'))->assertStatus(401);
});

test('soal dikembalikan TANPA kunci jawaban (PRD 9.3)', function () {
    $response = $this->get(route('cbt.api.soal', ['jadwalId' => $this->schedule->id]), $this->tokenHeader);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total', 2);

    $questions = collect($response->json('data.questions'));
    $questions->each(function ($q) {
        expect($q)->not->toHaveKey('answer_key')
            ->and($q)->not->toHaveKey('jawaban_benar');
        expect($q)->toHaveKeys(['id', 'nomor', 'tipe', 'butir_soal', 'opsi']);
    });

    expect($questions->count())->toBe(2);
    expect($questions->firstWhere('id', $this->q1->id)['opsi'])
        ->toEqual([
            ['kode' => 'A', 'label' => '3'],
            ['kode' => 'B', 'label' => '4'],
            ['kode' => 'C', 'label' => '5'],
        ]);
});

test('soal menolak siswa yang tidak teralokasi', function () {
    $otherUser = User::create([
        'name' => 'Lain', 'username' => 'lain', 'email' => 'lain@siswa.sch.id',
        'password' => bcrypt('x'), 'role' => 'siswa', 'is_active' => true,
    ]);
    $otherStudent = Student::create([
        'user_id' => $otherUser->id,
        'nis' => '8002',
        'participant_number' => 'PESERTA-E-02',
        'name' => 'Lain',
    ]);
    $token = $otherUser->generateApiToken();

    $this->get(route('cbt.api.soal', ['jadwalId' => $this->schedule->id]),
        ['Authorization' => 'Bearer '.$token])->assertStatus(403);
});

test('soal tidak membocorkan butir jadwal yang belum dibuka', function () {
    // Penjaga hanya perlu dilalui siswa yang sudah punya attempt; tanpa attempt,
    // jalur ini membaca seluruh butir bank bertanda tampil.
    $this->attempt->delete();
    $this->schedule->update([
        'start_time' => Carbon::now()->addDay(),
        'end_time' => Carbon::now()->addDays(2),
    ]);

    $this->get(route('cbt.api.soal', ['jadwalId' => $this->schedule->id]), $this->tokenHeader)
        ->assertStatus(403)
        ->assertJsonPath('message', 'Jadwal ujian ini belum dibuka atau sudah ditutup.')
        ->assertDontSee('What is 2 + 2?', false);
});

test('soal menolak jadwal yang masih draft walau jendelanya sekarang', function () {
    $this->attempt->delete();
    $this->schedule->update(['status' => 'draft']);

    $this->get(route('cbt.api.soal', ['jadwalId' => $this->schedule->id]), $this->tokenHeader)
        ->assertStatus(403)
        ->assertDontSee('Planet terdekat', false);

    // Setelah dibuka, butir yang sama memang boleh diambil.
    $this->schedule->update(['status' => 'active']);

    $this->get(route('cbt.api.soal', ['jadwalId' => $this->schedule->id]), $this->tokenHeader)
        ->assertStatus(200)
        ->assertJsonPath('data.total', 2);
});

test('attempt milik sendiri tetap dilayani meski jendela jadwal sudah lewat', function () {
    // Seed siswa ini sudah dibagikan saat ujian mulai, jadi membacanya kembali
    // tidak menambah butir baru — penolakan di sini akan merusak klien yang
    // menyelesaikan ujian lewat antrean offline.
    $this->schedule->update(['end_time' => Carbon::now()->subMinutes(5)]);
    $this->attempt->update(['question_order_seed' => [$this->q1->id]]);

    $response = $this->get(route('cbt.api.soal', ['jadwalId' => $this->schedule->id]), $this->tokenHeader)
        ->assertStatus(200)
        ->assertJsonPath('data.total', 1);

    expect(collect($response->json('data.questions'))->pluck('id')->all())->toBe([$this->q1->id]);
});

test('save-jawaban upsert idempoten & rate limit', function () {
    $payload = [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->q2->id,
        'answer' => 'B',
        'is_doubtful' => false,
    ];

    $r1 = $this->post(route('cbt.api.save_jawaban'), $payload, $this->tokenHeader);
    $r1->assertStatus(200)->assertJsonPath('success', true);

    $r2 = $this->post(route('cbt.api.save_jawaban'), array_merge($payload, ['answer' => 'A']), $this->tokenHeader);
    $r2->assertStatus(200);

    $this->assertDatabaseHas('exam_answers', [
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->q2->id,
        'answer' => '"A"', // kolom answer bertipe JSON di SQLite
    ]);
    expect(ExamAnswer::where('exam_attempt_id', $this->attempt->id)
        ->where('question_id', $this->q2->id)->count())->toBe(1); // 1 baris, upsert
});

test('save-jawaban ditolak bila attempt tidak milik siswa atau sudah selesai', function () {
    $otherStudent = Student::create([
        'nis' => '8003',
        'participant_number' => 'PESERTA-E-03',
        'name' => 'Bukan Saya',
    ]);
    $otherAttempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $otherStudent->id,
        'allocated_duration_minutes' => 60,
        'status' => 'in_progress',
    ]);

    $this->post(route('cbt.api.save_jawaban'), [
        'attempt_id' => $otherAttempt->id,
        'question_id' => $this->q1->id,
        'answer' => 'B',
    ], $this->tokenHeader)->assertStatus(403);

    // Sudah selesai: gunakan attempt yang sudah ada, tandai completed
    $this->attempt->update(['status' => 'completed', 'completed_at' => Carbon::now(), 'allocated_duration_minutes' => 60]);

    $this->post(route('cbt.api.save_jawaban'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->q1->id,
        'answer' => 'B',
    ], $this->tokenHeader)->assertStatus(403);
});

test('submit finalisasi attempt & antrekan scoring (FR-SC-02)', function () {
    Queue::fake();

    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->q1->id,
        'answer' => 'B',
        'score' => 1.0,
        'is_correct' => true,
    ]);
    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->q2->id,
        'answer' => 'B',
        'score' => 1.0,
        'is_correct' => true,
    ]);

    $response = $this->post(route('cbt.api.submit'), [
        'attempt_id' => $this->attempt->id,
    ], $this->tokenHeader);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'completed');

    $this->attempt->refresh();
    expect($this->attempt->status)->toBe('completed');

    Queue::assertPushedOn('scoring', RecalculateExamScheduleScore::class);
});

test('submit ditolak sebelum durasi minimal pengerjaan tercapai', function () {
    Queue::fake();
    $this->schedule->update(['min_answer_minutes' => 30]);

    // Attempt baru berjalan 10 menit (< 30) dan sisa waktu masih ada.
    $this->post(route('cbt.api.submit'), [
        'attempt_id' => $this->attempt->id,
        'auto_from_timer' => true, // flag klien tidak dipercaya selama sisa waktu > 0
    ], $this->tokenHeader)->assertStatus(422)
        ->assertJsonPath('success', false);

    expect($this->attempt->fresh()->status)->toBe('in_progress');

    // Setelah elapsed ≥ ambang, submit boleh finalisasi.
    $this->attempt->update(['started_at' => Carbon::now()->subMinutes(31)]);

    $this->post(route('cbt.api.submit'), [
        'attempt_id' => $this->attempt->id,
    ], $this->tokenHeader)->assertStatus(200)
        ->assertJsonPath('success', true);

    expect($this->attempt->fresh()->status)->toBe('completed');
});

test('audit menerima batch aktivitas (offline queue klien)', function () {
    $response = $this->post(route('cbt.api.audit'), [
        'activities' => [
            ['type' => 'tab_switch', 'payload' => ['detail' => 'keluar tab'], 'ts' => now()->timestamp * 1000],
            ['type' => 'answer_saved', 'payload' => ['question_id' => 1]],
        ],
        'session' => ['userId' => $this->user->id, 'jadwalId' => $this->schedule->id],
    ], $this->tokenHeader);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.written', 2);

    $this->assertDatabaseHas('exam_activity_logs', [
        'student_id' => $this->student->id,
        'event_type' => 'tab_switch',
    ]);
});

test('ping mengembalikan status sehat', function () {
    $this->get(route('cbt.api.ping'), $this->tokenHeader)
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('pong', true);
});

test('logout mencabut token', function () {
    $this->post(route('cbt.api.logout'), [], $this->tokenHeader)
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $this->user->refresh();
    expect($this->user->api_token)->toBeNull();
});
