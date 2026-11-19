<?php

use App\Enums\QuestionType;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Services\BloomValidatorService;
use App\Services\DuplicateDetectorService;
use App\Services\ItemAnalysisService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('DuplicateDetectorService calculates robust fingerprint and ignores HTML/case/punctuation', function () {
    $detector = new DuplicateDetectorService;

    $html1 = '<p>Siapakah <b>Presiden</b> Republik Indonesia yang pertama?</p>';
    $html2 = 'siapakah presiden republik indonesia yang pertama.';

    $hash1 = $detector->fingerprint($html1);
    $hash2 = $detector->fingerprint($html2);

    expect($hash1)->toBe($hash2)
        ->and($hash1)->not->toBeEmpty();
});

test('BloomValidatorService validates cognitive distribution and detects low HOTS', function () {
    $validator = new BloomValidatorService;

    // 10 items all LOTS (C1 and C2)
    $items = [
        ['bloom_level' => 'C1'],
        ['bloom_level' => 'C1'],
        ['bloom_level' => 'C1'],
        ['bloom_level' => 'C2'],
        ['bloom_level' => 'C2'],
        ['bloom_level' => 'C2'],
        ['bloom_level' => 'C2'],
        ['bloom_level' => 'C3'],
        ['bloom_level' => 'C3'],
        ['bloom_level' => 'C3'],
    ];

    $result = $validator->validate($items, 'uts');

    expect($result['valid'])->toBeFalse()
        ->and($result['skor_hots'])->toBe(0.0)
        ->and(count($result['rekomendasi']))->toBeGreaterThanOrEqual(1);

    // Now balanced with HOTS (C4, C5, C6)
    $balancedItems = [
        ['bloom_level' => 'C1'],
        ['bloom_level' => 'C2'],
        ['bloom_level' => 'C3'],
        ['bloom_level' => 'C4'],
        ['bloom_level' => 'C4'],
        ['bloom_level' => 'C4'],
        ['bloom_level' => 'C5'],
        ['bloom_level' => 'C5'],
        ['bloom_level' => 'C6'],
        ['bloom_level' => 'C6'],
    ];

    $balancedResult = $validator->validate($balancedItems, 'uts');
    expect($balancedResult['valid'])->toBeTrue()
        ->and($balancedResult['skor_hots'])->toBe(70.0);
});

test('ItemAnalysisService calculates difficulty index (TK) and discrimination index (DB)', function () {
    $analysis = new ItemAnalysisService;

    $bank = QuestionBank::create([
        'code' => 'BANK-ANALYTICS-01',
        'name' => 'Fisika Dasar',
        'is_active' => true,
    ]);

    $q1 = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Satuan gaya dalam SI adalah?',
        'answer_key' => 'Newton',
    ]);

    $schedule = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ujian Analitik',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    // Student A (Upper group: answers correctly)
    $studentA = Student::create(['name' => 'Siswa Pintar', 'participant_number' => 'PES-A']);
    $attA = ExamAttempt::create([
        'exam_schedule_id' => $schedule->id,
        'student_id' => $studentA->id,
        'allocated_duration_minutes' => 60,
        'status' => 'completed',
    ]);
    ExamAnswer::create([
        'exam_attempt_id' => $attA->id,
        'question_id' => $q1->id,
        'score' => 1.0,
        'is_correct' => true,
    ]);

    // Student B (Lower group: answers wrongly)
    $studentB = Student::create(['name' => 'Siswa Belajar', 'participant_number' => 'PES-B']);
    $attB = ExamAttempt::create([
        'exam_schedule_id' => $schedule->id,
        'student_id' => $studentB->id,
        'allocated_duration_minutes' => 60,
        'status' => 'completed',
    ]);
    ExamAnswer::create([
        'exam_attempt_id' => $attB->id,
        'question_id' => $q1->id,
        'score' => 0.0,
        'is_correct' => false,
    ]);

    $report = $analysis->analyzeSchedule($schedule);

    expect($report['success'])->toBeTrue()
        ->and($report['total_students'])->toBe(2)
        ->and($report['items'][0]['tingkat_kesukaran']['index'])->toBe(0.5)
        ->and($report['items'][0]['tingkat_kesukaran']['category'])->toBe('Sedang')
        ->and($report['items'][0]['daya_beda']['index'])->toBe(1.0)
        ->and($report['items'][0]['daya_beda']['category'])->toBe('Sangat Baik');
});
