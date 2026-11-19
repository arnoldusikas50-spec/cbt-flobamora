<?php

use App\Actions\Exam\CatatPelanggaranAction;
use App\Actions\Exam\MulaiUjianAction;
use App\Actions\Exam\SelesaiUjianAction;
use App\Actions\Exam\SimpanJawabanAction;
use App\Actions\Exam\ToggleRaguAction;
use App\Enums\QuestionType;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Services\ScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->scoring = new ScoringService;
    $this->mulaiAction = new MulaiUjianAction;
    $this->simpanAction = new SimpanJawabanAction($this->scoring);
    $this->raguAction = new ToggleRaguAction;
    $this->pelanggaranAction = new CatatPelanggaranAction;
    $this->selesaiAction = new SelesaiUjianAction;

    // 1. Setup Question Bank with 3 questions
    $this->bank = QuestionBank::create([
        'code' => 'BANK-MAT-01',
        'name' => 'Matematika Dasar',
        'level' => '10',
        'total_questions' => 3,
        'total_displayed' => 3,
        'is_active' => true,
    ]);

    // Question 1: PG (Single Choice) -> Key: B
    $this->q1 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => '2 + 2 = ?',
        'options' => ['A' => '3', 'B' => '4', 'C' => '5'],
        'answer_key' => 'B',
        'weight' => 1.0,
    ]);

    // Question 2: PGK (Multiple Choice) -> Key: A, C
    $this->q2 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::MULTIPLE_CHOICE,
        'number' => 2,
        'content' => 'Pilih bilangan genap:',
        'options' => ['A' => '2', 'B' => '3', 'C' => '6'],
        'answer_key' => ['A', 'C'],
        'weight' => 1.0,
    ]);

    // Question 3: Isian Singkat -> Key: Segitiga
    $this->q3 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SHORT_ANSWER,
        'number' => 3,
        'content' => 'Bangun datar dengan 3 sisi disebut...',
        'answer_key' => ['Segitiga', 'Segi Tiga'],
        'weight' => 1.0,
    ]);

    // 2. Setup Active Schedule
    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'UTS Matematika X',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'randomize_questions' => true,
        'require_token' => true,
        'token' => 'TOKEN123',
        'status' => 'active',
    ]);

    // 3. Setup Student
    $this->student = Student::create([
        'nis' => '1001',
        'participant_number' => 'PESERTA-001',
        'name' => 'Ahmad Siswa',
    ]);
});

test('student starts exam with token validation and deterministic shuffle', function () {
    // 1. Rejects invalid token
    expect(fn () => $this->mulaiAction->execute(
        $this->schedule,
        $this->student,
        'WRONG_TOKEN'
    ))->toThrow(InvalidArgumentException::class, 'Token ujian tidak valid');

    // 2. Successfully starts with valid token
    $attempt = $this->mulaiAction->execute(
        $this->schedule,
        $this->student,
        'TOKEN123',
        'device-fingerprint-abc'
    );

    expect($attempt->exists)->toBeTrue()
        ->and($attempt->status)->toBe('in_progress')
        ->and($attempt->getRemainingSeconds())->toBeGreaterThan(3500)
        ->and(count($attempt->question_order_seed))->toBe(3);

    // 3. Resuming gives identical question order seed
    $resumed = $this->mulaiAction->execute(
        $this->schedule,
        $this->student,
        'TOKEN123'
    );

    expect($resumed->id)->toBe($attempt->id)
        ->and($resumed->question_order_seed)->toBe($attempt->question_order_seed);
});

test('student saves answers with atomic upsert, auto-grading, and revision versioning', function () {
    $attempt = $this->mulaiAction->execute($this->schedule, $this->student, 'TOKEN123');

    // Answer Q1 with correct answer 'B'
    $ans1 = $this->simpanAction->execute($attempt, $this->q1->id, 'B');

    expect($ans1->score)->toBe('1.0000')
        ->and($ans1->is_correct)->toBeTrue()
        ->and($ans1->revision_version)->toBe(1);

    // Update Q1 with wrong answer 'A' (atomic revision update)
    $ans1Updated = $this->simpanAction->execute($attempt, $this->q1->id, 'A');

    expect($ans1Updated->id)->toBe($ans1->id)
        ->and($ans1Updated->score)->toBe('0.0000')
        ->and($ans1Updated->is_correct)->toBeFalse()
        ->and($ans1Updated->revision_version)->toBe(2);

    // Answer Q2 with partial PGK answer (A only, where key is A & C) -> 0.5 score
    $ans2 = $this->simpanAction->execute($attempt, $this->q2->id, ['A']);
    expect($ans2->score)->toBe('0.5000')
        ->and($ans2->is_correct)->toBeFalse();

    // Answer Q3 with short answer 'segitiga' (normalized matching) -> 1.0 score
    $ans3 = $this->simpanAction->execute($attempt, $this->q3->id, '  segitiga. ');
    expect($ans3->score)->toBe('1.0000')
        ->and($ans3->is_correct)->toBeTrue();
});

test('student toggles doubtful flag and records violations', function () {
    $attempt = $this->mulaiAction->execute($this->schedule, $this->student, 'TOKEN123');

    $this->simpanAction->execute($attempt, $this->q1->id, 'B');

    // Toggle ragu to true
    $ans = $this->raguAction->execute($attempt, $this->q1->id, true);
    expect($ans->is_doubtful)->toBeTrue();

    // Toggle ragu to false
    $ans = $this->raguAction->execute($attempt, $this->q1->id, false);
    expect($ans->is_doubtful)->toBeFalse();

    // Log anti-cheat violation (tab switch)
    $log = $this->pelanggaranAction->execute($attempt, 'tab_switch', ['count' => 1])['log'];
    expect($log->event_type)->toBe('tab_switch')
        ->and($attempt->fresh()->violations_count)->toBe(1)
        ->and($attempt->fresh()->violations_berat)->toBe(1);
});

test('student finishes exam idempotently and computes correct aggregate scores', function () {
    $attempt = $this->mulaiAction->execute($this->schedule, $this->student, 'TOKEN123');

    // Q1: Correct (1.0)
    $this->simpanAction->execute($attempt, $this->q1->id, 'B');

    // Q2: Full Correct (1.0)
    $this->simpanAction->execute($attempt, $this->q2->id, ['A', 'C']);

    // Q3: Correct (1.0)
    $this->simpanAction->execute($attempt, $this->q3->id, 'Segitiga');

    // Finish exam: all 3 questions answered correctly out of 3 -> raw_score = 100.00
    $result = $this->selesaiAction->execute($attempt);

    expect($result->total_questions)->toBe(3)
        ->and($result->total_answered)->toBe(3)
        ->and($result->total_correct)->toBe(3)
        ->and($result->raw_score)->toBe('100.00')
        ->and($result->is_passed)->toBeTrue()
        ->and($attempt->fresh()->status)->toBe('completed');

    // Idempotency: finishing again yields identical result without creating duplicates
    $secondResult = $this->selesaiAction->execute($attempt);
    expect($secondResult->id)->toBe($result->id);
});
