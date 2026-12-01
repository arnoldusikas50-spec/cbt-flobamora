<?php

use App\Enums\QuestionType;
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
        'code' => 'BANK-BATCH-01',
        'name' => 'Bahasa Indonesia',
        'level' => '10',
        'is_active' => true,
    ]);

    $this->q1 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Ibu kota Indonesia adalah?',
        'options' => ['A' => 'Bandung', 'B' => 'Jakarta', 'C' => 'Surabaya'],
        'answer_key' => 'B',
    ]);

    $this->q2 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SHORT_ANSWER,
        'number' => 2,
        'content' => 'Penulis novel Bumi Manusia adalah...',
        'answer_key' => ['Pramoedya Ananta Toer'],
    ]);

    // Butir non-tugas: ada di bank tetapi tidak ditampilkan → bukan bagian ujian.
    $this->qCadangan = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 3,
        'content' => 'Soal cadangan',
        'options' => ['A' => 'x'],
        'answer_key' => 'A',
        'tampilkan' => false,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'UTS Bahasa',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 90,
        'require_token' => true,
        'token' => 'BATCH2026',
        'status' => 'active',
    ]);

    $this->studentUser = User::create([
        'name' => 'Siti Aminah',
        'username' => '3001',
        'email' => 'siti@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '3001',
        'participant_number' => 'PESERTA-BATCH-01',
        'name' => 'Siti Aminah',
    ]);

    $this->actingAs($this->studentUser);

    $start = $this->postJson(route('cbt.start'), [
        'schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'token' => 'BATCH2026',
        'device_fingerprint' => 'batch-test',
    ]);

    $start->assertStatus(200);
    $this->attemptId = $start->json('data.attempt_id');
    $this->sessionToken = $start->json('data.session_token');
});

test('batch save menyimpan banyak jawaban sekaligus dengan skor instan', function () {
    $response = $this->postJson(route('cbt.save_answers_batch'), [
        'attempt_id' => $this->attemptId,
        'session_token' => $this->sessionToken,
        'answers' => [
            ['question_id' => $this->q1->id, 'answer' => 'B', 'is_doubtful' => false],
            ['question_id' => $this->q2->id, 'answer' => 'pramoedya ananta toer'],
        ],
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'saved' => [$this->q1->id, $this->q2->id],
                'failed' => [],
            ],
        ]);

    expect($response->json('data.remaining_seconds'))->toBeInt();

    $this->assertDatabaseHas('exam_answers', [
        'exam_attempt_id' => $this->attemptId,
        'question_id' => $this->q1->id,
        'is_correct' => true,
    ]);
    $this->assertDatabaseHas('exam_answers', [
        'exam_attempt_id' => $this->attemptId,
        'question_id' => $this->q2->id,
        'is_correct' => true,
    ]);
});

test('batch save melaporkan butir di luar tugas tanpa membatalkan yang lain', function () {
    $response = $this->postJson(route('cbt.save_answers_batch'), [
        'attempt_id' => $this->attemptId,
        'session_token' => $this->sessionToken,
        'answers' => [
            ['question_id' => $this->q1->id, 'answer' => 'B'],
            ['question_id' => $this->qCadangan->id, 'answer' => 'A'],
        ],
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.saved', [$this->q1->id]);

    expect($response->json('data.failed'))->toHaveKey((string) $this->qCadangan->id);

    $this->assertDatabaseMissing('exam_answers', [
        'exam_attempt_id' => $this->attemptId,
        'question_id' => $this->qCadangan->id,
    ]);
});

test('batch save menolak session token yang salah', function () {
    $this->postJson(route('cbt.save_answers_batch'), [
        'attempt_id' => $this->attemptId,
        'session_token' => 'token-ngawur',
        'answers' => [
            ['question_id' => $this->q1->id, 'answer' => 'B'],
        ],
    ])->assertStatus(403);
});
