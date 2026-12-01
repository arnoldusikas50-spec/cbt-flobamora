<?php

use App\Enums\QuestionType;
use App\Models\ExamAnswer;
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

test('QuestionBankController handles CRUD, clone, and schedule protection (FR-QB)', function () {
    $this->actingAs(User::create([
        'name' => 'Admin QB',
        'username' => 'adminqb',
        'email' => 'adminqb@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]));

    // 1. Store Bank
    $storeRes = $this->postJson(route('cbt.question_banks.store'), [
        'code' => 'BANK-BIO-01',
        'name' => 'Biologi Kelas X',
        'level' => '10',
    ]);
    $storeRes->assertStatus(201)
        ->assertJson(['success' => true]);

    $bankId = $storeRes->json('data.id');

    // 2. Store Question
    $qRes = $this->postJson(route('cbt.question_banks.questions.store'), [
        'question_bank_id' => $bankId,
        'question_type' => 'pg',
        'content' => 'Bagian sel terkecil adalah?',
        'options' => ['A' => 'Mitokondria', 'B' => 'Ribosom'],
        'answer_key' => 'B',
        'bloom_level' => 'C1',
    ]);
    $qRes->assertStatus(201)
        ->assertJson(['success' => true]);

    // 3. Copy Bank
    $copyRes = $this->postJson(route('cbt.question_banks.copy', ['id' => $bankId]));
    $copyRes->assertStatus(201)
        ->assertJson(['success' => true]);
    expect($copyRes->json('data.questions'))->toHaveCount(1);

    // 4. Validate Bloom
    $bloomRes = $this->getJson(route('cbt.question_banks.validate_bloom', ['id' => $bankId]));
    $bloomRes->assertStatus(200)
        ->assertJson(['success' => true]);

    // 5. Schedule Lock Protection (FR-QB-08)
    ExamSchedule::create([
        'question_bank_id' => $bankId,
        'title' => 'Ujian Biologi Sedang Berjalan',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    // Deleting locked bank must fail with 422
    $delRes = $this->deleteJson(route('cbt.question_banks.destroy', ['id' => $bankId]));
    $delRes->assertStatus(422)
        ->assertJson(['success' => false]);
});

test('ExamScheduleController handles schedule management & token rotation (FR-EX)', function () {
    $this->actingAs(User::create([
        'name' => 'Admin Jadwal',
        'username' => 'adminjdw',
        'email' => 'adminjdw@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]));

    $bank = QuestionBank::create([
        'code' => 'BANK-KIM-01',
        'name' => 'Kimia Dasar',
    ]);

    // 1. Create Schedule
    $res = $this->postJson(route('cbt.schedules.store'), [
        'question_bank_id' => $bank->id,
        'title' => 'UTS Kimia X',
        'start_time' => Carbon::now()->toDateTimeString(),
        'end_time' => Carbon::now()->addHours(2)->toDateTimeString(),
        'duration_minutes' => 90,
        'require_token' => true,
    ]);
    $res->assertStatus(201)
        ->assertJson(['success' => true]);

    $scheduleId = $res->json('data.id');
    $initialToken = $res->json('data.token');
    expect($initialToken)->not->toBeEmpty();

    // 2. Rotate Token
    $tokenRes = $this->postJson(route('cbt.schedules.generate_token', ['id' => $scheduleId]), [
        'validity_minutes' => 60,
    ]);
    $tokenRes->assertStatus(200);
    expect($tokenRes->json('data.token'))->not->toBe($initialToken);

    // 3. Toggle Status to active
    $statusRes = $this->postJson(route('cbt.schedules.toggle_status', ['id' => $scheduleId]), [
        'status' => 'active',
    ]);
    $statusRes->assertStatus(200)
        ->assertJson(['data' => ['status' => 'active']]);
});

test('ExamGradeController handles essay manual grading, recalculation & export (FR-SC)', function () {
    $admin = User::create([
        'name' => 'Admin',
        'username' => 'admin1',
        'email' => 'admin1@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);
    $this->actingAs($admin);

    $bank = QuestionBank::create(['code' => 'BANK-SEJ-01', 'name' => 'Sejarah']);
    $qEssay = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::ESSAY,
        'number' => 1,
        'content' => 'Jelaskan latar belakang peristiwa Rengasdengklok!',
        'answer_key' => 'Penculikan Soekarno Hatta oleh pemuda',
    ]);

    $schedule = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ujian Sejarah',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    $student = Student::create(['name' => 'Fajar Pratama', 'participant_number' => 'PES-SEJ-01']);
    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $schedule->id,
        'student_id' => $student->id,
        'allocated_duration_minutes' => 60,
        'status' => 'completed',
    ]);

    $answer = ExamAnswer::create([
        'exam_attempt_id' => $attempt->id,
        'question_id' => $qEssay->id,
        'answer' => 'Para pemuda mendesak Soekarno segera proklamasi tanpa campur tangan Jepang.',
        'score' => 0.0,
        'is_correct' => false,
    ]);

    // 1. Teacher gives manual essay grade: 85 / 100
    $koreksiRes = $this->postJson(route('cbt.grades.koreksi_esai', ['answerId' => $answer->id]), [
        'score' => 85,
        'feedback' => 'Penjelasan sangat komprehensif.',
    ]);

    $koreksiRes->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'score' => '0.8500',
                'is_correct' => true,
            ],
        ]);

    // Verify student ExamResult was updated
    $result = ExamResult::where('student_id', $student->id)->first();
    expect($result)->not->toBeNull()
        ->and($result->final_score)->toBe('85.00')
        ->and($result->is_passed)->toBeTrue();

    // 2. Recalculate schedule
    $recalcRes = $this->postJson(route('cbt.grades.recalculate', ['scheduleId' => $schedule->id]));
    $recalcRes->assertStatus(200)
        ->assertJson(['success' => true]);

    // 3. Export (xlsx via OfficeExportService — konvensi seluruh endpoint unduh)
    $csvRes = $this->get(route('cbt.grades.export_csv', ['scheduleId' => $schedule->id]));
    $csvRes->assertStatus(200)
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});
