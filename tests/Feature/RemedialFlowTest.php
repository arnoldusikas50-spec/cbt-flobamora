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
        'code' => 'BANK-REM-01',
        'name' => 'Fisika Kelas XI',
        'total_questions' => 3,
        'total_displayed' => 3,
        'is_active' => true,
    ]);

    $this->q1 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Satuan Koordinat gaya?',
        'options' => ['A' => 'Joule', 'B' => 'Newton', 'C' => 'Watt'],
        'answer_key' => 'B',
        'weight' => 1.0,
    ]);

    $this->q2 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 2,
        'content' => 'Satuan energi?',
        'options' => ['A' => 'Joule', 'B' => 'Newton', 'C' => 'Watt'],
        'answer_key' => 'A',
        'weight' => 1.0,
    ]);

    $this->q3 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SHORT_ANSWER,
        'number' => 3,
        'content' => 'Satuan daya?',
        'answer_key' => ['Watt'],
        'weight' => 1.0,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Try Out 1',
        'start_time' => Carbon::now()->subHours(3),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
        'remedial_max_attempts' => 2,
        'kkm' => 75.00,
        'show_results' => true,
        'randomize_options' => false,
    ]);

    $this->studentUser = User::create([
        'name' => 'Zaki Peserta',
        'username' => '7001',
        'email' => 'zaki@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '7001',
        'participant_number' => 'PESERTA-D-01',
        'name' => 'Zaki Peserta',
    ]);

    $this->actingAs($this->studentUser);

    // Ujian selesai dengan nilai RENDAH: 33.33 (1 benar / 3 soal)
    $this->attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subHours(2),
        'allocated_duration_minutes' => 60,
        'status' => 'completed',
        'completed_at' => Carbon::now()->subHour(),
    ]);

    // 1 benar (kunci B dijawab B), 1 salah, 1 salah
    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->q1->id,
        'answer' => 'B',
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now()->subHours(2)->addMinutes(10),
    ]);
    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->q2->id,
        'answer' => 'B',
        'score' => 0.0,
        'is_correct' => false,
        'answered_at' => Carbon::now()->subHours(2)->addMinutes(20),
    ]);
    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->q3->id,
        'answer' => 'Joule',
        'score' => 0.0,
        'is_correct' => false,
        'answered_at' => Carbon::now()->subHours(2)->addMinutes(30),
    ]);
    // Umumtrial hasil awal 1 benar / 3 soal = 33.33 (di bawah KKM 75)
    $this->result = ExamResult::create([
        'exam_attempt_id' => $this->attempt->id,
        'student_id' => $this->student->id,
        'exam_schedule_id' => $this->schedule->id,
        'total_questions' => 3,
        'total_answered' => 3,
        'total_correct' => 1,
        'raw_score' => 33.33,
        'final_score' => 33.33,
        'is_passed' => false,
        'graded_at' => Carbon::now()->subHour(),
    ]);
});

test('cekRemedial reports eligibility with quota info for failing student', function () {
    $response = $this->post(route('cbt.remedial.check'), ['attempt_id' => $this->attempt->id]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'eligible' => true,
            'nilai' => 33.33,
            'kkm' => 75.0,
            'max_remedial' => 2,
            'remedial_attempt' => 0,
            'sisa_remedial' => 2,
            'remedial_exhausted' => false,
        ]);
});

test('cekRemedial denies passing student and exhausted quota', function () {
    // Perbaiki nilai siswa (result eksisting) → lulus KKM
    foreach ([2, 3] as $n) {
        ExamAnswer::where('exam_attempt_id', $this->attempt->id)
            ->where('question_id', $n === 2 ? $this->q2->id : $this->q3->id)
            ->update(['score' => 1.0, 'is_correct' => true]);
    }
    $this->result->update(['final_score' => 90.0, 'is_passed' => true]);

    $response = $this->post(route('cbt.remedial.check'), ['attempt_id' => $this->attempt->id]);
    $response->assertJsonPath('eligible', false)
        ->assertJsonPath('message', function (string $m) {
            return str_contains($m, 'KKM');
        });

    // Habis kuota
    $this->attempt->update(['remedial_attempts' => 2]);
    $response = $this->post(route('cbt.remedial.check'), ['attempt_id' => $this->attempt->id]);
    $response->assertJsonPath('remedial_exhausted', true)
        ->assertJsonPath('eligible', false);
});

test('full remedial flow: start, fetch with editable flags, save wrong-only, finish recalculates score', function () {
    // 1. Mulai remedial
    $this->post(route('cbt.remedial.start'), ['attempt_id' => $this->attempt->id])
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.remedial_attempt', 1)
        ->assertJsonPath('data.sisa_remedial', 1);

    $this->attempt->refresh();
    expect($this->attempt->isRemedialOpen())->toBeTrue()
        ->and($this->attempt->remedial_attempts)->toBe(1);

    $this->assertDatabaseHas('exam_activity_logs', [
        'exam_attempt_id' => $this->attempt->id,
        'event_type' => 'REMEDIAL_STARTED',
    ]);

    // 2. Ambil status soal — soal benar terkunci (editable=false)
    $response = $this->post(route('cbt.remedial.questions'), ['attempt_id' => $this->attempt->id]);
    $response->assertStatus(200);

    $questions = collect($response->json('data.questions'));
    expect($response->json('data.total'))->toBe(3)
        ->and($response->json('data.total_benar'))->toBe(1)
        ->and($response->json('data.total_salah'))->toBe(2)
        ->and($questions->firstWhere('id', $this->q1->id)['editable'])->toBeFalse()
        ->and($questions->firstWhere('id', $this->q2->id)['editable'])->toBeTrue()
        ->and($questions->firstWhere('id', $this->q3->id)['editable'])->toBeTrue()
        ->and($response->json('data.questions.0.content'))->not->toContain('answer_key'); // kunci tidak bocor

    // 3. Coba simpan jawaban untuk soal yang SUDAH BENAR → ditolak
    $this->post(route('cbt.remedial.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->q1->id,
        'answer' => 'A',
    ])->assertStatus(422);

    // 4. Simpan jawaban benar untuk q2 & q3
    $this->post(route('cbt.remedial.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->q2->id,
        'answer' => 'A',
    ])->assertStatus(200)->assertJsonPath('success', true);

    $this->post(route('cbt.remedial.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->q3->id,
        'answer' => 'watt',
    ])->assertStatus(200);

    // 5. Selesai remedial — nilai dihitung ulang: 3/3 = 100
    $this->post(route('cbt.remedial.finish'), ['attempt_id' => $this->attempt->id])
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total_correct', 3);

    $this->attempt->refresh();
    expect($this->attempt->remedial_ended_at)->not->toBeNull()
        ->and($this->attempt->isRemedialOpen())->toBeFalse();

    $result = ExamResult::where('exam_attempt_id', $this->attempt->id)->first();
    expect((float) $result->final_score)->toBe(100.0)
        ->and($result->is_passed)->toBeTrue();

    $this->assertDatabaseHas('exam_activity_logs', [
        'exam_attempt_id' => $this->attempt->id,
        'event_type' => 'REMEDIAL_FINISHED',
    ]);

    // 6. Remedial kedua ditolak: nilai sudah ≥ KKM (paritas cekEligibleRemedial CI4)
    $this->post(route('cbt.remedial.start'), ['attempt_id' => $this->attempt->id])
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', function (string $m) {
            return str_contains($m, 'KKM');
        });
});

test('remedial save answer is rejected when no remedial session is open', function () {
    $this->post(route('cbt.remedial.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->q2->id,
        'answer' => 'A',
    ])->assertStatus(422)
        ->assertJsonPath('message', 'Sesi remedial tidak aktif untuk jadwal ini.');
});

test('remedial server timer expires the session and refuses late answers', function () {
    // Simulasi remedial dimulai 2 jam lalu (durasi 60 mnt) → sudah lewat
    $this->attempt->update([
        'remedial_started_at' => Carbon::now()->subHours(2),
        'remedial_attempts' => 1,
    ]);

    $this->post(route('cbt.remedial.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->q2->id,
        'answer' => 'A',
    ])->assertStatus(422)
        ->assertJsonPath('error', 'expired')
        ->assertJsonPath('message', 'Waktu remedial telah habis.');

    // Sesi otomatis ditutup + jejak audit
    $this->attempt->refresh();
    expect($this->attempt->remedial_ended_at)->not->toBeNull();
    $this->assertDatabaseHas('exam_activity_logs', [
        'exam_attempt_id' => $this->attempt->id,
        'event_type' => 'REMEDIAL_AUTO_CLOSED',
    ]);
});
