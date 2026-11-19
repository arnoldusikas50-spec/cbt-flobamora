<?php

use App\Enums\QuestionType;
use App\Jobs\RecalculateExamScheduleScore;
use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->bank = QuestionBank::create([
        'code' => 'BANK-IPP-01',
        'name' => 'IPA Terpadu',
        'level' => '10',
        'total_questions' => 2,
        'total_displayed' => 2,
        'is_active' => true,
    ]);

    $this->q1 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Volume kerucut dengan r=3 t=4 adalah...',
        'options' => ['A' => '12π', 'B' => '24π', 'C' => '36π'],
        'answer_key' => 'A',
        'weight' => 1.0,
    ]);

    $this->q2 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 2,
        'content' => 'Grafik fungsi y=x^2 disebut...',
        'options' => ['A' => 'Garis', 'B' => 'Parabola', 'C' => 'Hiperbola'],
        'answer_key' => 'B',
        'weight' => 1.0,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Latihan IPA',
        'start_time' => Carbon::now()->subHours(3),
        'end_time' => Carbon::now()->subHour(), // jendela jadwal sudah lewat
        'duration_minutes' => 60,
        'randomize_questions' => false,
        'require_token' => false,
        'status' => 'active',
    ]);

    $this->student = Student::create([
        'nis' => '2001',
        'participant_number' => 'PESERTA-201',
        'name' => 'Budi Peserta',
    ]);
});

test('auto-close finalizes expired in-progress attempt, produces single result, and closes schedule', function () {
    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subHours(2),
        'allocated_duration_minutes' => 60,
        'extra_time_minutes' => 0,
        'status' => 'in_progress',
    ]);

    // Jawaban sudah tersimpan prestansi bermula dari siswa (skor hex):
    // kedua soal dijawab benar → nilai akhir 100
    ExamAnswer::create([
        'exam_attempt_id' => $attempt->id,
        'question_id' => $this->q1->id,
        'answer' => 'A',
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now()->subHours(2)->addMinutes(10),
    ]);
    ExamAnswer::create([
        'exam_attempt_id' => $attempt->id,
        'question_id' => $this->q2->id,
        'answer' => 'B',
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now()->subHours(2)->addMinutes(20),
    ]);

    $this->artisan('cbt:auto-close-expired')->assertSuccessful();

    $attempt->refresh();

    // Attempt difinalisasi + tepat satu hasil (FR-DL-08)
    expect($attempt->status)->toBe('completed')
        ->and($attempt->completed_at)->not->toBeNull()
        ->and(ExamResult::where('exam_schedule_id', $this->schedule->id)->count())->toBe(1)
        ->and(ExamResult::where('exam_attempt_id', $attempt->id)->where('final_score', 100.0)->exists())->toBeTrue()
        ->and(ExamActivityLog::where('exam_attempt_id', $attempt->id)->where('event_type', 'EXAM_AUTO_CLOSED')->count())->toBe(1);

    // Jadwal selesai (end_time lewat)
    $this->schedule->refresh();
    expect($this->schedule->status)->toBe('closed');

    // Idempoten: eksekusi kedua tidak menggandakan hasil/log
    $this->artisan('cbt:auto-close-expired')->assertSuccessful();

    expect(ExamResult::where('exam_schedule_id', $this->schedule->id)->count())->toBe(1)
        ->and(ExamActivityLog::where('exam_attempt_id', $attempt->id)->where('event_type', 'EXAM_AUTO_CLOSED')->count())->toBe(1);
});

test('auto-close leaves still-running attempt and other schedule untouched', function () {
    // Jadwal aktif yang belum berakhir
    $openSchedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Malam',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 90,
        'status' => 'active',
        'require_token' => false,
    ]);

    $student2 = Student::create([
        'nis' => '2002',
        'participant_number' => 'PESERTA-202',
        'name' => 'Sari Peserta',
    ]);

    // Attempt masih punya sisa waktu (di disciplines kenang-kenangan dari jadwal terbuka)
    $activeAttempt = ExamAttempt::create([
        'exam_schedule_id' => $openSchedule->id,
        'student_id' => $student2->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'allocated_duration_minutes' => 90,
        'status' => 'in_progress',
    ]);

    $this->artisan('cbt:auto-close-expired')->assertSuccessful();

    $activeAttempt->refresh();
    $openSchedule->refresh();

    expect($activeAttempt->status)->toBe('in_progress')
        ->and($activeAttempt->completed_at)->toBeNull()
        ->and($openSchedule->status)->toBe('active')
        ->and(ExamResult::where('exam_attempt_id', $activeAttempt->id)->exists())->toBeFalse();
});

test('sync recalculate re-scores answers against updated answer key and updates aggregate result', function () {
    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subHours(2),
        'allocated_duration_minutes' => 60,
        'status' => 'completed',
        'completed_at' => Carbon::now()->subHour(),
    ]);

    // Siswa menjawab "A" untuk soal 2 — awalnya salah (kunci B)
    ExamAnswer::create([
        'exam_attempt_id' => $attempt->id,
        'question_id' => $this->q2->id,
        'answer' => 'B',
        'score' => 0.0,
        'is_correct' => false,
        'answered_at' => Carbon::now()->subHour(),
    ]);

    $result = ExamResult::create([
        'exam_attempt_id' => $attempt->id,
        'student_id' => $this->student->id,
        'exam_schedule_id' => $this->schedule->id,
        'total_questions' => 2,
        'total_answered' => 1,
        'total_correct' => 0,
        'raw_score' => 0.00,
        'final_score' => 0.00,
        'is_passed' => false,
        'graded_at' => Carbon::now()->subHour(),
    ]);

    // Kunci diperbaiki: kunci soal 2 sekarang B ✓ jawaban siswa benar → 50
    $this->q2->update(['answer_key' => 'B']);
    $this->q1->update(['answer_key' => 'C']); // kunci match kemudian: A salah

    $this->artisan('cbt:recalculate-jadwal', ['scheduleId' => $this->schedule->id, '--sync' => true])
        ->assertSuccessful();

    $result->refresh();

    expect((float) $result->final_score)->toBe(50.0)
        ->and($result->total_correct)->toBe(1)
        ->and($result->is_passed)->toBeFalse()
        ->and(ExamResult::where('exam_schedule_id', $this->schedule->id)->count())->toBe(1);

    $answer = ExamAnswer::where('exam_attempt_id', $attempt->id)->where('question_id', $this->q2->id)->first();
    expect((float) $answer->score)->toBe(1.0)
        ->and($answer->is_correct)->toBeTrue();
});

test('dispatch mode enqueues job on scoring queue without inline recalculation', function () {
    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(90),
        'allocated_duration_minutes' => 60,
        'status' => 'completed',
        'completed_at' => Carbon::now()->subMinutes(30),
    ]);

    ExamAnswer::create([
        'exam_attempt_id' => $attempt->id,
        'question_id' => $this->q1->id,
        'answer' => 'A',
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now()->subMinutes(60),
    ]);

    // Fake queue agar dispatch tidak berjalan inline (QUEUE_CONNECTION=sync saat testing)
    Queue::fake();

    $this->artisan('cbt:recalculate-jadwal', ['scheduleId' => $this->schedule->id])->assertSuccessful();

    Queue::assertPushed(
        RecalculateExamScheduleScore::class,
        fn (RecalculateExamScheduleScore $job) => $job->scheduleId === $this->schedule->id
    );
});
