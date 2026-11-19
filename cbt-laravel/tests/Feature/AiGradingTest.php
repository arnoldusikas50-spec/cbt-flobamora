<?php

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin AI',
        'username' => 'adminai',
        'email' => 'adminai@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guruOwner = User::create([
        'name' => 'Guru AI',
        'username' => 'guruai',
        'email' => 'guruai@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->teacherOwner = Teacher::create([
        'user_id' => $this->guruOwner->id,
        'nip' => '198501010001',
        'name' => 'Guru AI',
        'email' => 'guruai@sekolah.sch.id',
    ]);

    $this->guruOther = User::create([
        'name' => 'Guru Lain AI',
        'username' => 'guruai2',
        'email' => 'guruai2@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    Teacher::create([
        'user_id' => $this->guruOther->id,
        'nip' => '198501010002',
        'name' => 'Guru Lain AI',
        'email' => 'guruai2@sekolah.sch.id',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-AI-01',
        'name' => 'Bank Soal AI',
        'teacher_id' => $this->teacherOwner->id,
        'level' => '10',
        'total_questions' => 1,
        'is_active' => true,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Essay AI',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
        'show_results' => true,
    ]);

    $this->student = Student::create([
        'user_id' => User::create([
            'name' => 'Siswa AI',
            'username' => 'siswai',
            'email' => 'siswai@sekolah.sch.id',
            'password' => bcrypt('secret'),
            'role' => 'siswa',
            'is_active' => true,
        ])->id,
        'nis' => '9001',
        'participant_number' => 'PESERTA-F-01',
        'name' => 'Siswa AI',
    ]);

    $this->essayQuestion = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'esai',
        'number' => 1,
        'content' => 'Jelaskan fotosintesis.',
        'answer_key' => 'Proses pembuatan makanan oleh tumbuhan dengan cahaya matahari.',
        'weight' => 1.0,
    ]);

    $this->attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'allocated_duration_minutes' => 60,
        'status' => 'completed',
        'completed_at' => Carbon::now()->subMinutes(5),
    ]);

    $this->essayAnswer = ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->essayQuestion->id,
        'answer' => 'Fotosintesis adalah proses tumbuhan membuat makanan.',
        'score' => 0.0,
        'is_correct' => false,
        'answered_at' => Carbon::now()->subMinutes(5),
    ]);
});

test('guru pemilik bank meminta saran AI — fallback saat tidak ada API key (FR-SC-06)', function () {
    $response = $this->actingAs($this->guruOwner)
        ->post(route('cbt.grades.ai_grade', ['answerId' => $this->essayAnswer->id]));

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.ai_score', null)
        ->assertJsonPath('data.fallback', true);

    expect($response->json('data.history_id'))->not->toBeNull();
    expect($response->json('message'))->not->toBeNull();

    $this->assertDatabaseHas('cbt_ai_grading_history', [
        'exam_answer_id' => $this->essayAnswer->id,
        'ai_provider' => 'gemini',
        'accepted' => false,
    ]);
});

test('guru menerima saran AI dan menyetujui nilai (FR-SC-05)', function () {
    // Buat riwayat AI dulu (ai-grade), baru disetujui guru
    $this->actingAs($this->guruOwner)
        ->post(route('cbt.grades.ai_grade', ['answerId' => $this->essayAnswer->id]))
        ->assertStatus(200);

    $response = $this->actingAs($this->guruOwner)
        ->post(route('cbt.grades.ai_accept', ['answerId' => $this->essayAnswer->id]), [
            'score' => 80,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.score', '0.8000')
        ->assertJsonPath('data.is_correct', true);

    $this->essayAnswer->refresh();
    expect((float) $this->essayAnswer->score)->toBe(0.8)
        ->and($this->essayAnswer->is_correct)->toBeTrue();

    $this->assertDatabaseHas('cbt_ai_grading_history', [
        'exam_answer_id' => $this->essayAnswer->id,
        'accepted' => true,
        'accepted_score' => '80.00',
        'accepted_by' => $this->guruOwner->id,
    ]);

    // Nilai akhir peserta diperbarui (80/1 soal = 80)
    $this->assertDatabaseHas('exam_results', [
        'student_id' => $this->student->id,
        'exam_schedule_id' => $this->schedule->id,
        'final_score' => 80.00,
        'is_passed' => true,
    ]);
});

test('guru bukan pemilik bank ditolak (403)', function () {
    $this->actingAs($this->guruOther)
        ->post(route('cbt.grades.ai_grade', ['answerId' => $this->essayAnswer->id]))
        ->assertStatus(403)
        ->assertJsonPath('success', false);

    $this->actingAs($this->guruOther)
        ->post(route('cbt.grades.ai_accept', ['answerId' => $this->essayAnswer->id]), ['score' => 80])
        ->assertStatus(403);
});

test('admin dapat menilai essay siapa saja (FR-SC-05)', function () {
    $this->actingAs($this->admin)
        ->post(route('cbt.grades.ai_accept', ['answerId' => $this->essayAnswer->id]), ['score' => 60])
        ->assertStatus(200)
        ->assertJsonPath('data.score', '0.6000')
        ->assertJsonPath('data.is_correct', false);
});

test('riwayat AI tersedia untuk audit (FR-AU-01)', function () {
    $this->actingAs($this->guruOwner)
        ->post(route('cbt.grades.ai_grade', ['answerId' => $this->essayAnswer->id]));

    $this->actingAs($this->guruOwner)
        ->post(route('cbt.grades.ai_accept', ['answerId' => $this->essayAnswer->id]), ['score' => 70]);

    $response = $this->actingAs($this->guruOwner)
        ->get(route('cbt.grades.ai_history', ['answerId' => $this->essayAnswer->id]));

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data') // accept memperbarui history yang sama (satu jawaban = satu riwayat)
        ->assertJsonPath('data.0.accepted', true)
        ->assertJsonPath('data.0.accepted_score', '70.00')
        ->assertJsonPath('data.0.accepted_by', $this->guruOwner->name);
});

test('non-esai question ditolak untuk penilaian AI', function () {
    $pgQuestion = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 2,
        'content' => 'PG?',
        'options' => ['A' => 'a', 'B' => 'b'],
        'answer_key' => 'A',
    ]);
    $pgAnswer = ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $pgQuestion->id,
        'answer' => 'A',
        'score' => 1.0,
        'is_correct' => true,
    ]);

    $this->actingAs($this->guruOwner)
        ->post(route('cbt.grades.ai_grade', ['answerId' => $pgAnswer->id]))
        ->assertStatus(422);
});
