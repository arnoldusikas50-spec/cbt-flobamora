<?php

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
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
        'name' => 'Admin Nilai',
        'username' => 'adminnilai',
        'email' => 'adminnilai@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->panitia = User::create([
        'name' => 'Panitia Nilai',
        'username' => 'panitianilai',
        'email' => 'panitianilai@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'panitia',
        'is_active' => true,
    ]);

    $this->guruOwner = User::create([
        'name' => 'Guru Nilai',
        'username' => 'gurunilai',
        'email' => 'gurunilai@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->teacherOwner = Teacher::create([
        'user_id' => $this->guruOwner->id,
        'nip' => '199301010001',
        'name' => 'Guru Nilai',
        'email' => 'gurunilai@sekolah.sch.id',
    ]);

    $this->guruOther = User::create([
        'name' => 'Guru Lain Nilai',
        'username' => 'gurunilai2',
        'email' => 'gurunilai2@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    Teacher::create([
        'user_id' => $this->guruOther->id,
        'nip' => '199301010002',
        'name' => 'Guru Lain Nilai',
        'email' => 'gurunilai2@sekolah.sch.id',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-G8-01',
        'name' => 'Bank Soal G8',
        'teacher_id' => $this->teacherOwner->id,
        'level' => '10',
        'total_questions' => 2,
        'is_active' => true,
    ]);

    $this->q1 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => 'Soal 1',
        'options' => ['A' => 'a', 'B' => 'b'],
        'answer_key' => 'A',
        'weight' => 1.0,
    ]);
    $this->q2 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 2,
        'content' => 'Soal 2',
        'options' => ['A' => 'a', 'B' => 'b'],
        'answer_key' => 'B',
        'weight' => 1.0,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Batch Nilai',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
        'kkm' => 75.00,
        'show_results' => true,
    ]);

    $this->students = [];
    $this->attempts = [];
    for ($i = 1; $i <= 3; $i++) {
        $s = Student::create([
            'user_id' => User::create([
                'name' => "Siswa G8 {$i}",
                'username' => "siswag8{$i}",
                'email' => "siswag8{$i}@sekolah.sch.id",
                'password' => bcrypt('secret'),
                'role' => 'siswa',
                'is_active' => true,
            ])->id,
            'nis' => "920{$i}",
            'participant_number' => "PESERTA-G8-0{$i}",
            'name' => "Siswa G8 {$i}",
        ]);
        $a = ExamAttempt::create([
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $s->id,
            'started_at' => Carbon::now()->subMinutes(20),
            'allocated_duration_minutes' => 60,
            'status' => 'completed',
            'completed_at' => Carbon::now()->subMinutes(10),
        ]);
        ExamAnswer::create([
            'exam_attempt_id' => $a->id,
            'question_id' => $this->q1->id,
            'answer' => 'A',
            'score' => 1.0,
            'is_correct' => true,
        ]);
        ExamAnswer::create([
            'exam_attempt_id' => $a->id,
            'question_id' => $this->q2->id,
            'answer' => 'B',
            'score' => 1.0,
            'is_correct' => true,
        ]);
        ExamResult::create([
            'exam_attempt_id' => $a->id,
            'student_id' => $s->id,
            'exam_schedule_id' => $this->schedule->id,
            'total_questions' => 2,
            'total_answered' => 2,
            'total_correct' => 2,
            'raw_score' => 100.00,
            'final_score' => 100.00,
            'is_passed' => true,
            'graded_at' => Carbon::now()->subMinutes(10),
        ]);
        $this->students[] = $s;
        $this->attempts[] = $a;
    }
});

test('admin batch updates scores for multiple students (FR-G8)', function () {
    $scores = [];
    foreach ($this->attempts as $idx => $attempt) {
        $scores[] = [
            'attempt_id' => $attempt->id,
            'score' => 50 + ($idx * 25),
            'feedback' => 'Nilai batch '.($idx + 1),
        ];
    }

    $response = $this->actingAs($this->admin)
        ->post(route('cbt.grades.batch_score', ['scheduleId' => $this->schedule->id]), [
            'schedule_id' => $this->schedule->id,
            'scores' => $scores,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.updated', 3);

    foreach ($this->attempts as $idx => $attempt) {
        $expectedScore = 50 + ($idx * 25);
        $result = ExamResult::where('exam_attempt_id', $attempt->id)->first();
        expect((float) $result->final_score)->toBe((float) $expectedScore)
            ->and($result->is_passed)->toBe($expectedScore >= 75);
    }

    $this->assertDatabaseHas('exam_activity_logs', [
        'event_type' => 'BATCH_GRADE_UPDATED',
    ]);
});

test('batch score rejects non-authorized roles', function () {
    $siswa = User::create([
        'name' => 'Siswa',
        'username' => 'siswag8',
        'email' => 'siswag8@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->actingAs($siswa)
        ->post(route('cbt.grades.batch_score', ['scheduleId' => $this->schedule->id]), [
            'schedule_id' => $this->schedule->id,
            'scores' => [['attempt_id' => $this->attempts[0]->id, 'score' => 90]],
        ])
        ->assertStatus(403);
});

test('guru other (not owner of mapel) is rejected for batch score', function () {
    $this->actingAs($this->guruOther)
        ->post(route('cbt.grades.batch_score', ['scheduleId' => $this->schedule->id]), [
            'schedule_id' => $this->schedule->id,
            'scores' => [['attempt_id' => $this->attempts[0]->id, 'score' => 90]],
        ])
        ->assertStatus(403);
});

test('batch violations update violations_count and block status', function () {
    $violations = [];
    foreach ($this->attempts as $attempt) {
        $violations[] = [
            'attempt_id' => $attempt->id,
            'violations_count' => 3,
            'blocked' => true,
            'reason' => 'Terlalu banyak pelanggaran',
        ];
    }

    $response = $this->actingAs($this->panitia)
        ->post(route('cbt.grades.batch_violations', ['scheduleId' => $this->schedule->id]), [
            'schedule_id' => $this->schedule->id,
            'violations' => $violations,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.updated', 3);

    foreach ($this->attempts as $attempt) {
        $attempt->refresh();
        expect($attempt->violations_count)->toBe(3)
            ->and($attempt->status)->toBe('blocked');
    }

    $this->assertDatabaseHas('exam_activity_logs', [
        'event_type' => 'BATCH_VIOLATION_UPDATED',
    ]);
});

test('batch mark-all marks completed attempts', function () {
    $response = $this->actingAs($this->admin)
        ->post(route('cbt.grades.batch_mark', ['scheduleId' => $this->schedule->id]), [
            'schedule_id' => $this->schedule->id,
            'marked' => true,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.updated', 3);

    foreach ($this->attempts as $attempt) {
        $attempt->refresh();
        expect($attempt->status)->toBe('completed');
    }
});

test('batch mark-all with specific attempt ids only updates selected', function () {
    $this->actingAs($this->admin)
        ->post(route('cbt.grades.batch_mark', ['scheduleId' => $this->schedule->id]), [
            'schedule_id' => $this->schedule->id,
            'marked' => false,
            'attempt_ids' => [$this->attempts[0]->id, $this->attempts[1]->id],
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.updated', 2);

    $this->attempts[0]->refresh();
    $this->attempts[2]->refresh();
    expect($this->attempts[0]->status)->toBe('in_progress')
        ->and($this->attempts[2]->status)->toBe('completed'); // not in attempt_ids, untouched
});
