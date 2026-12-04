<?php

use App\Actions\Exam\SelesaiUjianAction;
use App\Actions\Exam\SimpanJawabanAction;
use App\Enums\QuestionType;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use App\Services\ScoringRecalculator;
use App\Services\ScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Ambang lulus mengikuti KKM yang berlaku, bukan angka 75 yang ditanam di kode.
 * Satu nilai 66,67 harus LULUS pada KKM 60 dan REMEDIAL pada KKM 80.
 */
beforeEach(function () {
    $user = User::create([
        'name' => 'Siswa KKM',
        'username' => '7201',
        'email' => 'siswa.kkm@test.local',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $user->id,
        'nis' => '7201',
        'participant_number' => 'PES-KKM-01',
        'name' => 'Siswa KKM',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'KKM-01',
        'name' => 'Bank KKM',
        'kkm' => 75,
        'is_active' => true,
    ]);

    $this->questions = collect([1, 2, 3])->map(fn (int $nomor) => Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => $nomor,
        'content' => "<p>Butir {$nomor}</p>",
        'options' => ['A' => 'Benar', 'B' => 'Salah'],
        'answer_key' => 'A',
    ]));

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian KKM',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
        'require_token' => false,
        'kkm' => 60,
        'show_results' => true,
        'randomize_options' => false,
    ]);

    $this->attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'allocated_duration_minutes' => 60,
        'question_order_seed' => $this->questions->pluck('id')->all(),
        'status' => 'in_progress',
        'started_at' => Carbon::now()->subMinutes(5),
    ]);

    $simpan = new SimpanJawabanAction(new ScoringService);

    // Dua benar dari tiga butir = 66,67 — di antara KKM 60 dan 75.
    foreach ($this->questions as $i => $question) {
        $simpan->execute($this->attempt, $question->id, $i < 2 ? 'A' : 'B');
    }
});

test('nilai 66,67 lulus pada KKM jadwal 60 tanpa diubah menjadi 75', function () {
    $result = (new SelesaiUjianAction)->execute($this->attempt->fresh());

    expect((float) $result->final_score)->toBe(66.67)
        ->and($result->is_passed)->toBeTrue();
});

test('KKM jadwal berlaku juga saat guru menghitung ulang seluruh nilai', function () {
    $result = (new SelesaiUjianAction)->execute($this->attempt->fresh());
    expect($result->is_passed)->toBeTrue();

    $this->schedule->update(['kkm' => 80]);
    app(ScoringRecalculator::class)->recalculateSchedule($this->schedule->id);

    expect($result->fresh()->is_passed)->toBeFalse();
});

test('KKM jadwal kosong jatuh ke KKM bank soal', function () {
    $this->schedule->update(['kkm' => 0]);
    $this->bank->update(['kkm' => 60]);

    $result = (new SelesaiUjianAction)->execute($this->attempt->fresh());

    expect($result->is_passed)->toBeTrue();
});
