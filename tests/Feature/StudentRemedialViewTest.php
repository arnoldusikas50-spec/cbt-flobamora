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

beforeEach(function () {
    $this->bank = QuestionBank::create([
        'code' => 'BANK-UI-REM-01',
        'name' => 'UI Remedial',
        'is_active' => true,
    ]);

    $this->q1 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Soal yang sudah benar?',
        'options' => ['A' => 'Satu', 'B' => 'Dua'],
        'answer_key' => 'A',
    ]);

    $this->q2 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 2,
        'content' => 'Soal yang perlu remedial?',
        'options' => ['A' => 'Salah', 'B' => 'Benar'],
        'answer_key' => 'B',
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Remedial UI',
        'start_time' => Carbon::now()->subHours(3),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
        'kkm' => 75.00,
        'remedial_max_attempts' => 2,
        'show_results' => true,
        'randomize_options' => false,
    ]);

    $this->studentUser = User::create([
        'name' => 'Remi Dial',
        'username' => 'rem101',
        'email' => 'rem101@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '9101',
        'participant_number' => 'PES-REM-01',
        'name' => 'Remi Dial',
    ]);

    // Attempt selesai dengan nilai 50 (1 dari 2 benar) → di bawah KKM
    $this->attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subHours(3),
        'allocated_duration_minutes' => 60,
        'status' => 'completed',
        'completed_at' => Carbon::now()->subHours(2),
    ]);

    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->q1->id,
        'answer' => 'A',
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now()->subHours(3),
    ]);

    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->q2->id,
        'answer' => 'A',
        'score' => 0.0,
        'is_correct' => false,
        'answered_at' => Carbon::now()->subHours(3),
    ]);

    ExamResult::create([
        'exam_attempt_id' => $this->attempt->id,
        'student_id' => $this->student->id,
        'exam_schedule_id' => $this->schedule->id,
        'total_questions' => 2,
        'total_answered' => 2,
        'total_correct' => 1,
        'raw_score' => 50.0,
        'final_score' => 50.0,
        'is_passed' => false,
        'graded_at' => Carbon::now()->subHours(2),
    ]);

    $this->actingAs($this->studentUser);
});

test('halaman hasil menampilkan panel remedial untuk nilai di bawah KKM (G18)', function () {
    $response = $this->get(route('cbt.view_hasil', ['attemptId' => $this->attempt->id]));

    $response->assertStatus(200)
        ->assertSee('PERLU REMEDIAL')
        ->assertSee('Program Remedial')
        ->assertSee('remedialPanel('.$this->attempt->id.')')
        ->assertSee(route('cbt.remedial.check'))
        ->assertSee(route('cbt.remedial.start'));
});

test('halaman hasil TIDAK menampilkan panel remedial untuk nilai tuntas', function () {
    ExamResult::where('exam_attempt_id', $this->attempt->id)->update([
        'final_score' => 90.0,
        'is_passed' => true,
    ]);

    $response = $this->get(route('cbt.view_hasil', ['attemptId' => $this->attempt->id]));

    $response->assertStatus(200)
        ->assertSee('TUNTAS / LULUS')
        ->assertDontSee('Program Remedial');
});

test('halaman ujian membuka mode remedial saat sesi remedial berjalan (G18)', function () {
    $this->attempt->update([
        'remedial_started_at' => Carbon::now()->subMinutes(5),
        'remedial_attempts' => 1,
    ]);

    $response = $this->get(route('cbt.view_ujian', ['attemptId' => $this->attempt->id]).'?mode=remedial');

    $response->assertStatus(200)
        ->assertSee('Mode Remedial', false)
        ->assertSee('isRemedial: true', false);
});

test('mode remedial ditolak (redirect hasil) bila sesi remedial tidak terbuka', function () {
    // Attempt completed, remedial belum dimulai
    $response = $this->get(route('cbt.view_ujian', ['attemptId' => $this->attempt->id]).'?mode=remedial');

    $response->assertRedirect(route('cbt.view_hasil', ['attemptId' => $this->attempt->id]));
});

test('tanpa ?mode=remedial, attempt completed tetap redirect ke halaman hasil', function () {
    $this->attempt->update([
        'remedial_started_at' => Carbon::now()->subMinutes(5),
    ]);

    $response = $this->get(route('cbt.view_ujian', ['attemptId' => $this->attempt->id]));

    $response->assertRedirect(route('cbt.view_hasil', ['attemptId' => $this->attempt->id]));
});

test('respons remedial/questions menyertakan opsi & jawaban tersimpan tanpa kunci (G18)', function () {
    $this->attempt->update([
        'status' => 'completed',
        'remedial_started_at' => Carbon::now()->subMinutes(5),
        'remedial_attempts' => 1,
    ]);

    $response = $this->postJson(route('cbt.remedial.questions'), [
        'attempt_id' => $this->attempt->id,
    ]);

    $response->assertStatus(200);

    $questions = collect($response->json('data.questions'));

    $q1 = $questions->firstWhere('id', $this->q1->id);
    $q2 = $questions->firstWhere('id', $this->q2->id);

    // Soal benar terkunci, opsi tampil, kunci tidak bocor
    expect($q1['editable'])->toBeFalse()
        ->and($q1['options'])->toBe(['A' => 'Satu', 'B' => 'Dua'])
        ->and($q1['saved_answer'])->toBe('A');

    // Soal salah editable + jawaban tersimpan ikut untuk ditampilkan ulang
    expect($q2['editable'])->toBeTrue()
        ->and($q2['saved_answer'])->toBe('A');

    // Kunci jawaban tidak pernah ikut dalam respons (PRD 9.3)
    expect(json_encode($response->json('data')))->not->toContain('answer_key');
});
