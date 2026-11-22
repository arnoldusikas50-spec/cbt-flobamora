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

test('ItemAnalysisService analyzeDif detects differential functioning by group', function () {
    $analysis = new ItemAnalysisService;

    $bank = QuestionBank::create([
        'code' => 'BANK-DIF-01',
        'name' => 'DIF Test',
        'is_active' => true,
    ]);

    $q1 = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Butir uji DIF',
        'answer_key' => 'A',
    ]);

    $schedule = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ujian DIF',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    // 2 laki-laki, semua benar
    foreach (['M1', 'M2'] as $n) {
        $s = Student::create(['name' => $n, 'participant_number' => $n, 'gender' => 'M']);
        $a = ExamAttempt::create(['exam_schedule_id' => $schedule->id, 'student_id' => $s->id, 'allocated_duration_minutes' => 60, 'status' => 'completed']);
        ExamAnswer::create(['exam_attempt_id' => $a->id, 'question_id' => $q1->id, 'score' => 1.0, 'is_correct' => true]);
    }
    // 2 perempuan, semua salah
    foreach (['F1', 'F2'] as $n) {
        $s = Student::create(['name' => $n, 'participant_number' => $n, 'gender' => 'F']);
        $a = ExamAttempt::create(['exam_schedule_id' => $schedule->id, 'student_id' => $s->id, 'allocated_duration_minutes' => 60, 'status' => 'completed']);
        ExamAnswer::create(['exam_attempt_id' => $a->id, 'question_id' => $q1->id, 'score' => 0.0, 'is_correct' => false]);
    }

    $result = $analysis->analyzeDif($schedule, 'gender', 0.10);

    expect($result['success'])->toBeTrue()
        ->and($result['groups'])->toHaveKeys(['M', 'F'])
        ->and($result['groups']['M'])->toBe(2)
        ->and($result['groups']['F'])->toBe(2)
        ->and($result['flagged_count'])->toBe(1)
        ->and($result['items'][0]['is_dif'])->toBeTrue()
        ->and($result['items'][0]['delta_p'])->toBe(1.0);
});

test('ItemAnalysisService raschCalibration estimates item difficulty logits', function () {
    $analysis = new ItemAnalysisService;

    $bank = QuestionBank::create([
        'code' => 'BANK-RASCH-01',
        'name' => 'Rasch Test',
        'is_active' => true,
    ]);

    $q1 = Question::create(['question_bank_id' => $bank->id, 'question_type' => QuestionType::SINGLE_CHOICE, 'number' => 1, 'content' => 'Easy item', 'answer_key' => 'A', 'tampilkan' => true]);
    $q2 = Question::create(['question_bank_id' => $bank->id, 'question_type' => QuestionType::SINGLE_CHOICE, 'number' => 2, 'content' => 'Hard item', 'answer_key' => 'A', 'tampilkan' => true]);

    $schedule = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ujian Rasch',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    // 6 students: item1 mostly correct (5/6), item2 harder (2/6)
    $pattern = [true, true, true, true, false, false]; // item2
    foreach ($pattern as $i => $gotHard) {
        $gotEasy = ($i !== 5); // 5 correct, 1 wrong on item1
        $s = Student::create(['name' => 'S'.$i, 'participant_number' => 'R'.$i]);
        $a = ExamAttempt::create(['exam_schedule_id' => $schedule->id, 'student_id' => $s->id, 'allocated_duration_minutes' => 60, 'status' => 'completed']);
        ExamAnswer::create(['exam_attempt_id' => $a->id, 'question_id' => $q1->id, 'score' => $gotEasy ? 1.0 : 0.0, 'is_correct' => $gotEasy]);
        ExamAnswer::create(['exam_attempt_id' => $a->id, 'question_id' => $q2->id, 'score' => $gotHard ? 1.0 : 0.0, 'is_correct' => $gotHard]);
    }

    $result = $analysis->raschCalibration($schedule);

    expect($result['success'])->toBeTrue()
        ->and($result['converged'])->toBeTrue()
        ->and($result['items'])->toHaveCount(2);

    // item2 (harder, lower facility) should have higher (more positive) logit than item1
    $d1 = $result['items'][0]['difficulty_logit'];
    $d2 = $result['items'][1]['difficulty_logit'];
    expect($d2)->toBeGreaterThan($d1);
});

test('ItemAnalysisService calibrateBank persists empirical psychometrics to questions', function () {
    $analysis = new ItemAnalysisService;

    $bank = QuestionBank::create([
        'code' => 'BANK-CAL-01',
        'name' => 'Calibration Test',
        'is_active' => true,
    ]);

    $q1 = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Item 1',
        'answer_key' => 'A',
        'tampilkan' => true,
    ]);

    $schedule = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ujian Kalibrasi',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    foreach (['S1', 'S2', 'S3', 'S4'] as $n) {
        $s = Student::create(['name' => $n, 'participant_number' => $n]);
        $a = ExamAttempt::create(['exam_schedule_id' => $schedule->id, 'student_id' => $s->id, 'allocated_duration_minutes' => 60, 'status' => 'completed']);
        ExamAnswer::create(['exam_attempt_id' => $a->id, 'question_id' => $q1->id, 'score' => 1.0, 'is_correct' => true]);
    }

    $result = $analysis->calibrateBank($schedule);

    expect($result['success'])->toBeTrue()
        ->and($result['updated'])->toBe(1);

    $q1->refresh();
    expect($q1->facility_index)->not->toBeNull()
        ->and($q1->last_analyzed_at)->not->toBeNull()
        ->and($q1->analysis_schedule_id)->toBe($schedule->id);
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

test('ItemAnalysisService irtCalibration 3PL fits params, c and per-item SE', function () {
    $analysis = new ItemAnalysisService;

    $bank = QuestionBank::create([
        'code' => 'BANK-IRT-3PL',
        'name' => 'IRT 3PL Test',
        'is_active' => true,
    ]);

    $q1 = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Butir IRT mudah',
        'answer_key' => 'A',
        'tampilkan' => true,
    ]);
    $q2 = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 2,
        'content' => 'Butir IRT sukar',
        'answer_key' => 'A',
        'tampilkan' => true,
    ]);

    $schedule = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ujian IRT 3PL',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    // 8 siswa: q1 mudah (seluruh benar), q2 sukar (benar hanya 2 atas).
    foreach (['S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8'] as $i => $n) {
        $s = Student::create(['name' => $n, 'participant_number' => $n]);
        $a = ExamAttempt::create(['exam_schedule_id' => $schedule->id, 'student_id' => $s->id, 'allocated_duration_minutes' => 60, 'status' => 'completed']);
        ExamAnswer::create(['exam_attempt_id' => $a->id, 'question_id' => $q1->id, 'score' => 1.0, 'is_correct' => true]);
        $gotHard = $i <= 1;
        ExamAnswer::create(['exam_attempt_id' => $a->id, 'question_id' => $q2->id, 'score' => $gotHard ? 1.0 : 0.0, 'is_correct' => $gotHard]);
    }

    $result = $analysis->irtCalibration($schedule, '3pl');

    expect($result['success'])->toBeTrue()
        ->and($result['model'])->toBe('3pl')
        ->and($result['items'])->toHaveCount(2)
        ->and($result['items'][0]['a'])->toBeGreaterThan(0)
        ->and($result['items'][0]['se_a'])->not->toBeNull()
        ->and($result['items'][0]['se_b'])->not->toBeNull()
        ->and($result['items'][0]['se_c'])->not->toBeNull()
        ->and($result['items'][0]['b'])->toBeLessThan($result['items'][1]['b'])
        ->and($result['persons']['count'])->toBe(8)
        ->and($result['persons']['mean_see'])->toBeGreaterThan(0);
});

test('ItemAnalysisService irtCalibration 2PL returns discrimination and no guessing', function () {
    $analysis = new ItemAnalysisService;

    $bank = QuestionBank::create([
        'code' => 'BANK-IRT-2PL',
        'name' => 'IRT 2PL Test',
        'is_active' => true,
    ]);

    $q1 = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Butir IRT 2PL mudah',
        'answer_key' => 'A',
        'tampilkan' => true,
    ]);
    $q2 = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 2,
        'content' => 'Butir IRT 2PL sedang',
        'answer_key' => 'A',
        'tampilkan' => true,
    ]);

    $schedule = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ujian IRT 2PL',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    // 8 siswa: q1 semua benar, q2 benar hanya 4 atas (p=0.5).
    foreach (['S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8'] as $i => $n) {
        $s = Student::create(['name' => $n, 'participant_number' => $n]);
        $a = ExamAttempt::create(['exam_schedule_id' => $schedule->id, 'student_id' => $s->id, 'allocated_duration_minutes' => 60, 'status' => 'completed']);
        ExamAnswer::create(['exam_attempt_id' => $a->id, 'question_id' => $q1->id, 'score' => 1.0, 'is_correct' => true]);
        $got = $i < 4;
        ExamAnswer::create(['exam_attempt_id' => $a->id, 'question_id' => $q2->id, 'score' => $got ? 1.0 : 0.0, 'is_correct' => $got]);
    }

    $result = $analysis->irtCalibration($schedule, '2pl');

    expect($result['success'])->toBeTrue()
        ->and($result['model'])->toBe('2pl')
        ->and($result['items'][0]['c'])->toBe(0.0)
        ->and($result['items'][0]['a'])->toBeGreaterThan(0)
        ->and($result['items'][0]['se_a'])->not->toBeNull()
        ->and($result['items'][0]['se_b'])->not->toBeNull()
        ->and($result['items'][0]['se_c'])->toBeNull()
        ->and($result['persons']['count'])->toBe(8)
        ->and($result['persons']['mean_see'])->toBeGreaterThan(0);
});

test('ItemAnalysisService calibrateBankIRT persists IRT params to questions', function () {
    $analysis = new ItemAnalysisService;

    $bank = QuestionBank::create([
        'code' => 'BANK-IRT-CAL',
        'name' => 'IRT Cal Test',
        'is_active' => true,
    ]);

    foreach ([1, 2] as $i) {
        Question::create([
            'question_bank_id' => $bank->id,
            'question_type' => QuestionType::SINGLE_CHOICE,
            'number' => $i,
            'content' => "Butir IRT kal $i",
            'answer_key' => 'A',
            'tampilkan' => true,
        ]);
    }

    $schedule = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ujian IRT Kalibrasi',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    $qs = Question::where('question_bank_id', $bank->id)->orderBy('number')->get();
    $q1 = $qs[0];
    $q2 = $qs[1];

    foreach (['S1', 'S2', 'S3', 'S4', 'S5', 'S6'] as $i => $n) {
        $s = Student::create(['name' => $n, 'participant_number' => $n]);
        $a = ExamAttempt::create(['exam_schedule_id' => $schedule->id, 'student_id' => $s->id, 'allocated_duration_minutes' => 60, 'status' => 'completed']);
        ExamAnswer::create(['exam_attempt_id' => $a->id, 'question_id' => $q1->id, 'score' => 1.0, 'is_correct' => true]);
        $got2 = $i < 3;
        ExamAnswer::create(['exam_attempt_id' => $a->id, 'question_id' => $q2->id, 'score' => $got2 ? 1.0 : 0.0, 'is_correct' => $got2]);
    }

    $result = $analysis->calibrateBankIRT($schedule, '3pl');

    expect($result['success'])->toBeTrue()
        ->and($result['updated'])->toBe(2)
        ->and($result['model'])->toBe('3pl');

    $q1->refresh();
    $q2->refresh();
    expect($q1->irt_model)->toBe('3pl')
        ->and($q1->a_param)->not->toBeNull()
        ->and($q1->b_param)->not->toBeNull()
        ->and($q1->c_param)->not->toBeNull()
        ->and($q1->a_se)->not->toBeNull()
        ->and($q1->b_se)->not->toBeNull()
        ->and($q2->a_param)->not->toBeNull();
});
