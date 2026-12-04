<?php

use App\Enums\QuestionType;
use App\Models\ExamAttempt;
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
        'code' => 'BANK-IPA-01',
        'name' => 'Ilmu Pengetahuan Alam',
        'level' => '10',
        'is_active' => true,
    ]);

    $this->question = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Organ tubuh manusia untuk memompa darah adalah?',
        'options' => ['A' => 'Paru-paru', 'B' => 'Jantung', 'C' => 'Hati'],
        'answer_key' => 'B', // MUST NEVER be leaked in API response
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Akhir IPA',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 90,
        'require_token' => true,
        'token' => 'IPA2026',
        'status' => 'active',
        'show_results' => true,
        'randomize_options' => false,
    ]);

    $this->studentUser = User::create([
        'name' => 'Budi Santoso',
        'username' => '2001',
        'email' => 'budi@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '2001',
        'participant_number' => 'PESERTA-IPA-01',
        'name' => 'Budi Santoso',
    ]);

    $this->actingAs($this->studentUser);
});

test('HTTP API: start exam, fetch question without leaking answer key, autosave, and finish', function () {
    // 1. Start Exam
    $startResponse = $this->postJson(route('cbt.start'), [
        'schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'token' => 'IPA2026',
        'device_fingerprint' => 'browser-hash-xyz',
    ]);

    $startResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'in_progress',
            ],
        ]);

    $attemptId = $startResponse->json('data.attempt_id');
    $sessionToken = $startResponse->json('data.session_token');
    expect($attemptId)->not->toBeNull();

    // 2. Fetch Question: MUST NOT contain answer_key (PRD 9.3)
    $qResponse = $this->getJson(route('cbt.question', [
        'attemptId' => $attemptId,
        'questionId' => $this->question->id,
        'session_token' => $sessionToken,
    ]));

    $qResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'id' => $this->question->id,
                'content' => 'Organ tubuh manusia untuk memompa darah adalah?',
                'options' => [
                    'A' => 'Paru-paru',
                    'B' => 'Jantung',
                    'C' => 'Hati',
                ],
            ],
        ])
        ->assertJsonMissing(['answer_key' => 'B']);

    // 3. Save Answer via Autosave
    $saveResponse = $this->postJson(route('cbt.save_answer'), [
        'attempt_id' => $attemptId,
        'question_id' => $this->question->id,
        'answer' => 'B',
        'is_doubtful' => false,
        'session_token' => $sessionToken,
    ]);

    $saveResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'question_id' => $this->question->id,
                'revision_version' => 1,
                'is_doubtful' => false,
            ],
        ]);

    // 4. Toggle Ragu
    $raguResponse = $this->postJson(route('cbt.toggle_ragu'), [
        'attempt_id' => $attemptId,
        'question_id' => $this->question->id,
        'is_doubtful' => true,
        'session_token' => $sessionToken,
    ]);

    $raguResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'is_doubtful' => true,
            ],
        ]);

    // 5. Log Anti-cheat Violation
    $violationResponse = $this->postJson(route('cbt.log_violation'), [
        'attempt_id' => $attemptId,
        'event_type' => 'fullscreen_exit',
        'session_token' => $sessionToken,
        'payload' => ['client_time' => time()],
    ]);

    $violationResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'violations_count' => 1,
        ]);

    // 6. Finish Exam
    $finishResponse = $this->postJson(route('cbt.finish', ['attemptId' => $attemptId]), [
        'session_token' => $sessionToken,
    ]);

    $finishResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'attempt_id' => $attemptId,
                'status' => 'completed',
                'show_results' => true,
                'score' => '100.00',
            ],
        ]);
});

test('attempt status endpoint melaporkan status dan sisa waktu untuk polling', function () {
    $startResponse = $this->postJson(route('cbt.start'), [
        'schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'token' => 'IPA2026',
        'device_fingerprint' => 'browser-hash-xyz',
    ])->assertOk();

    $attemptId = $startResponse->json('data.attempt_id');
    $sessionToken = $startResponse->json('data.session_token');

    $res = $this->getJson(route('cbt.attempt_status', ['attemptId' => $attemptId]).'?session_token='.$sessionToken);

    $res->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'in_progress',
                'is_remedial_open' => false,
            ],
        ]);

    expect($res->json('data.remaining_seconds'))->toBeGreaterThan(0);
});

test('finish ditolak untuk attempt yang belum dimulai (regresi ulang ujian)', function () {
    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'status' => 'not_started',
        'allocated_duration_minutes' => 90,
    ]);

    $this->postJson(route('cbt.finish', ['attemptId' => $attempt->id]))
        ->assertStatus(422)
        ->assertJson(['success' => false]);

    expect($attempt->fresh()->status)->toBe('not_started')
        ->and($attempt->fresh()->completed_at)->toBeNull();
});

test('finish ditolak sebelum durasi minimal pengerjaan tercapai', function () {
    $this->schedule->update(['min_answer_minutes' => 30]);

    $startResponse = $this->postJson(route('cbt.start'), [
        'schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'token' => 'IPA2026',
        'device_fingerprint' => 'browser-hash-xyz',
    ])->assertOk();

    $attemptId = $startResponse->json('data.attempt_id');
    $sessionToken = $startResponse->json('data.session_token');

    $this->postJson(route('cbt.finish', ['attemptId' => $attemptId]), [
        'session_token' => $sessionToken,
    ])->assertStatus(422)
        ->assertJson(['success' => false]);

    expect(ExamAttempt::find($attemptId)->status)->toBe('in_progress');
});

test('finish diizinkan setelah durasi minimal pengerjaan tercapai', function () {
    $this->schedule->update(['min_answer_minutes' => 30]);

    $startResponse = $this->postJson(route('cbt.start'), [
        'schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'token' => 'IPA2026',
        'device_fingerprint' => 'browser-hash-xyz',
    ])->assertOk();

    $attemptId = $startResponse->json('data.attempt_id');
    $sessionToken = $startResponse->json('data.session_token');

    // Majukan started_at 31 menit agar elapsed ≥ ambang minimum.
    ExamAttempt::find($attemptId)->update(['started_at' => Carbon::now()->subMinutes(31)]);

    $this->postJson(route('cbt.finish', ['attemptId' => $attemptId]), [
        'session_token' => $sessionToken,
    ])->assertStatus(200)
        ->assertJson(['success' => true]);

    expect(ExamAttempt::find($attemptId)->status)->toBe('completed');
});

test('halaman ujian mengalihkan attempt not_started ke jadwal (regresi ulang ujian)', function () {
    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'status' => 'not_started',
        'allocated_duration_minutes' => 90,
    ]);

    $this->get(route('cbt.view_ujian', ['attemptId' => $attempt->id]))
        ->assertRedirect(route('cbt.siswa.jadwal'));
});
