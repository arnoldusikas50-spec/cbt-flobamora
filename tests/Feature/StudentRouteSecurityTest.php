<?php

use App\Enums\QuestionType;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->bank = QuestionBank::create([
        'code' => 'BANK-SEC-01',
        'name' => 'Keamanan CBT',
        'is_active' => true,
    ]);

    $this->question = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Soal uji keamanan?',
        'options' => ['A' => 'Salah', 'B' => 'Benar'],
        'answer_key' => 'B',
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Keamanan',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
        'kkm' => 75.00,
        'show_results' => true,
    ]);

    $this->ownerUser = User::create([
        'name' => 'Pemilik Attempt',
        'username' => 'sec101',
        'email' => 'sec101@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->owner = Student::create([
        'user_id' => $this->ownerUser->id,
        'nis' => '10001',
        'participant_number' => 'PES-SEC-01',
        'name' => 'Pemilik Attempt',
    ]);

    $this->attackerUser = User::create([
        'name' => 'Siswa Penyusup',
        'username' => 'sec102',
        'email' => 'sec102@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->attacker = Student::create([
        'user_id' => $this->attackerUser->id,
        'nis' => '10002',
        'participant_number' => 'PES-SEC-02',
        'name' => 'Siswa Penyusup',
    ]);

    $this->attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->owner->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'allocated_duration_minutes' => 60,
        'status' => 'in_progress',
    ]);
});

test('guest ditolak dari seluruh rute delivery ujian siswa (G14)', function () {
    $guestRoutes = [
        ['get', route('cbt.siswa.dashboard')],
        ['get', route('cbt.view_konfirmasi', ['scheduleId' => $this->schedule->id])],
        ['get', route('cbt.view_ujian', ['attemptId' => $this->attempt->id])],
        ['get', route('cbt.view_hasil', ['attemptId' => $this->attempt->id])],
        ['get', route('cbt.absensi')],
        ['get', route('cbt.question', ['attemptId' => $this->attempt->id, 'questionId' => $this->question->id])],
        ['post', route('cbt.start')],
        ['post', route('cbt.save_answer')],
        ['post', route('cbt.toggle_ragu')],
        ['post', route('cbt.log_violation')],
        ['post', route('cbt.leavecbt')],
        ['post', route('cbt.save_signature')],
        ['post', route('cbt.finish', ['attemptId' => $this->attempt->id])],
        ['post', route('cbt.remedial.check')],
        ['post', route('cbt.remedial.start')],
        ['post', route('cbt.remedial.questions')],
        ['post', route('cbt.remedial.save_answer')],
        ['post', route('cbt.remedial.finish')],
        // Alias legacy CI4 tanpa nama route (web.php compatibility)
        ['post', url('/cbt/validasi')],
        ['post', url('/cbt/save_jawaban')],
        ['post', url('/cbt/toggle_ragu')],
        ['post', url('/cbt/selesai_ujian')],
    ];

    foreach ($guestRoutes as [$method, $uri]) {
        $response = $this->{$method.'Json'}($uri, []);
        expect(in_array($response->status(), [401, 422], true))
            ->toBeTrue("Rute tamu $method $uri harus ditolak, dapat {$response->status()}.");
    }
});

test('guest ditolak (redirect login) pada halaman web siswa', function () {
    $this->get(route('cbt.siswa.dashboard'))->assertRedirect(route('login'));
    $this->get(route('cbt.absensi'))->assertRedirect(route('login'));
});

test('IDOR: siswa lain tidak bisa membaca/menulis attempt milik siswa lain (G16)', function () {
    $this->actingAs($this->attackerUser);

    // Ambil soal attempt orang lain
    $this->getJson(route('cbt.question', [
        'attemptId' => $this->attempt->id,
        'questionId' => $this->question->id,
    ]))->assertStatus(403);

    // Autosave jawaban attempt orang lain
    $this->postJson(route('cbt.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->question->id,
        'answer' => 'A',
    ])->assertStatus(403);

    // Submit attempt orang lain
    $this->postJson(route('cbt.finish', ['attemptId' => $this->attempt->id]))
        ->assertStatus(403);

    // Remedial attempt orang lain
    $this->postJson(route('cbt.remedial.check'), ['attempt_id' => $this->attempt->id])
        ->assertStatus(403);
    $this->postJson(route('cbt.remedial.start'), ['attempt_id' => $this->attempt->id])
        ->assertStatus(403);
    $this->postJson(route('cbt.remedial.questions'), ['attempt_id' => $this->attempt->id])
        ->assertStatus(403);
    $this->postJson(route('cbt.remedial.finish'), ['attempt_id' => $this->attempt->id])
        ->assertStatus(403);

    // Halaman web ujian/hasil attempt orang lain
    $this->get(route('cbt.view_ujian', ['attemptId' => $this->attempt->id]))->assertStatus(403);
    $this->get(route('cbt.view_hasil', ['attemptId' => $this->attempt->id]))->assertStatus(403);

    // Tanda tangan attempt orang lain
    $this->postJson(route('cbt.save_signature'), [
        'attempt_id' => $this->attempt->id,
        'signature_data' => 'data:image/png;base64,'.base64_encode(str_repeat('x', 128)),
    ])->assertStatus(403);

    // Attempt tetap utuh
    expect($this->attempt->fresh()->status)->toBe('in_progress');
});

test('pemilik attempt tetap bisa akses penuh (guard tidak memblokir yang sah)', function () {
    $this->actingAs($this->ownerUser);

    $this->getJson(route('cbt.question', [
        'attemptId' => $this->attempt->id,
        'questionId' => $this->question->id,
    ]))->assertStatus(200);

    $this->postJson(route('cbt.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->question->id,
        'answer' => 'B',
    ])->assertStatus(200);
});

test('siswa tidak bisa memulai ujian atas nama siswa lain (G16 start)', function () {
    $this->actingAs($this->attackerUser);

    $this->postJson(route('cbt.start'), [
        'schedule_id' => $this->schedule->id,
        'student_id' => $this->owner->id,
        'token' => null,
        'device_fingerprint' => 'evil-fp',
    ])->assertStatus(403);
});

test('siswa tanpa profil Student ditolak dari dashboard (G15)', function () {
    $user = User::create([
        'name' => 'Tanpa Profil',
        'username' => 'sec103',
        'email' => 'sec103@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('cbt.siswa.dashboard'))
        ->assertStatus(403);
});

test('satu-sesi aktif: session id kedua mengakhiri sesi pertama (G19)', function () {
    $user = User::create([
        'name' => 'Sesi Ganda',
        'username' => 'sec104',
        'email' => 'sec104@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
        'current_session_id' => 'session-id-lama-lain-perangkat',
    ]);

    Student::create([
        'user_id' => $user->id,
        'nis' => '10004',
        'participant_number' => 'PES-SEC-04',
        'name' => 'Sesi Ganda',
    ]);

    $this->actingAs($user)
        ->withHeaders(['Accept' => 'application/json'])
        ->getJson(route('cbt.siswa.dashboard'))
        ->assertStatus(401)
        ->assertJsonPath('code', 'DUPLICATE_SESSION_DETECTED');
});

test('finish hasilkan ExamResult idempoten untuk pemilik (regresi guard)', function () {
    $this->actingAs($this->ownerUser);

    $this->postJson(route('cbt.finish', ['attemptId' => $this->attempt->id]))
        ->assertStatus(200)
        ->assertJsonPath('data.status', 'completed');

    // Finish kedua tetap idempoten
    $this->postJson(route('cbt.finish', ['attemptId' => $this->attempt->id]))
        ->assertStatus(200);

    expect(ExamResult::where('exam_attempt_id', $this->attempt->id)->count())->toBe(1);
});
