<?php

use App\Enums\QuestionType;
use App\Jobs\RecalculateExamScheduleScore;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->bank = QuestionBank::create([
        'code' => 'BANK-QUEUE-01',
        'name' => 'Antrean Skoring',
        'is_active' => true,
    ]);

    $this->question = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Soal antrean skoring?',
        'options' => ['A' => 'Salah', 'B' => 'Benar'],
        'answer_key' => 'B',
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Antrean Skoring',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
        'show_results' => true,
        'randomize_options' => false,
    ]);

    $this->studentUser = User::create([
        'name' => 'Peserta Antrean',
        'username' => 'q201',
        'email' => 'q201@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '2001',
        'participant_number' => 'PES-Q-01',
        'name' => 'Peserta Antrean',
    ]);

    $this->attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'allocated_duration_minutes' => 60,
        'status' => 'in_progress',
    ]);

    $this->actingAs($this->studentUser);
});

test('finish web mengantrekan hitung ulang nilai ke antrean scoring (G22)', function () {
    Queue::fake();

    $this->postJson(route('cbt.finish', ['attemptId' => $this->attempt->id]))
        ->assertStatus(200)
        ->assertJsonPath('data.status', 'completed');

    Queue::assertPushedOn('scoring', RecalculateExamScheduleScore::class);
    Queue::assertPushed(
        RecalculateExamScheduleScore::class,
        fn (RecalculateExamScheduleScore $job) => $job->scheduleId === $this->schedule->id
    );
});

test('selesaiRemedial juga mengantrekan hitung ulang nilai (G22)', function () {
    Queue::fake();

    // Attempt sudah completed + sesi remedial sedang berjalan (remedial_started_at terisi)
    $this->attempt->update([
        'status' => 'completed',
        'remedial_started_at' => Carbon::now()->subMinutes(10),
    ]);

    $this->postJson(route('cbt.remedial.finish'), ['attempt_id' => $this->attempt->id]);

    Queue::assertPushedOn('scoring', RecalculateExamScheduleScore::class);
});

test('job recalculate unik per jadwal — submit serentak tidak menumpuk job (G22 dedupe)', function () {
    Queue::fake();

    // 30 siswa berbeda submit pada jadwal yang sama
    $attempts = [$this->attempt];

    for ($i = 2; $i <= 30; $i++) {
        $user = User::create([
            'name' => "Peserta {$i}",
            'username' => "q2{$i}",
            'email' => "q2{$i}@siswa.sch.id",
            'password' => bcrypt('password123'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'nis' => (string) (2000 + $i),
            'participant_number' => "PES-Q-{$i}",
            'name' => "Peserta {$i}",
        ]);

        $attempts[] = ExamAttempt::create([
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $student->id,
            'started_at' => Carbon::now()->subMinutes(5),
            'allocated_duration_minutes' => 60,
            'status' => 'in_progress',
        ]);
    }

    foreach ($attempts as $index => $attempt) {
        $this->actingAs(Student::with('user')->find($attempt->student_id)->user)
            ->postJson(route('cbt.finish', ['attemptId' => $attempt->id]))
            ->assertStatus(200);
    }

    // Karena job unik per jadwal, hanya SATU job yang menunggu di antrean,
    // bukan 30 job identik.
    Queue::assertPushed(RecalculateExamScheduleScore::class, 1);
});

test('finish web tetap menghasilkan nilai tersimpan meski queue fake (idempoten)', function () {
    Queue::fake();

    $this->postJson(route('cbt.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->question->id,
        'answer' => 'B',
    ])->assertStatus(200);

    $this->postJson(route('cbt.finish', ['attemptId' => $this->attempt->id]))
        ->assertStatus(200)
        ->assertJsonPath('data.score', '100.00');

    // Finish kedua idempoten — tidak duplikasi hasil
    $this->postJson(route('cbt.finish', ['attemptId' => $this->attempt->id]))
        ->assertStatus(200);

    expect(ExamResult::where('exam_attempt_id', $this->attempt->id)->count())->toBe(1);
});
