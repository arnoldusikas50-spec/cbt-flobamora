<?php

use App\Actions\Exam\CatatPelanggaranAction;
use App\Actions\Exam\MulaiUjianAction;
use App\Actions\Exam\SimpanJawabanAction;
use App\Enums\QuestionType;
use App\Models\ExamProctorAction;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->scoring = new ScoringService;
    $this->mulaiAction = new MulaiUjianAction;
    $this->simpanAction = new SimpanJawabanAction($this->scoring);
    $this->pelanggaranAction = new CatatPelanggaranAction;

    $this->bank = QuestionBank::create([
        'code' => 'BANK-PROCTOR-01',
        'name' => 'Bank Soal Uji Pengawas',
        'is_active' => true,
    ]);

    $this->question = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Ibukota Indonesia baru adalah?',
        'options' => ['A' => 'Jakarta', 'B' => 'IKN Nusantara'],
        'answer_key' => 'B',
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Simulasi Ujian',
        'start_time' => Carbon::now()->subMinutes(15),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'token' => 'SIMULASI1',
        'status' => 'active',
        'randomize_options' => false,
    ]);

    $this->student = Student::create([
        'nis' => '3001',
        'participant_number' => 'PESERTA-PROCTOR-01',
        'name' => 'Citra Kirana',
    ]);

    // Pengawas hanya berlaku pada ruang+sesi yang ditugaskan, jadi peserta ditambat ke Lab 1 / Sesi 1.
    $room = ExamRoom::create(['code' => 'LAB1', 'name' => 'Lab 1', 'capacity' => 20]);
    $session = ExamSession::create([
        'code' => 'SESI1',
        'name' => 'Sesi 1',
        'start_time' => '07:00:00',
        'end_time' => '09:00:00',
    ]);

    StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $room->id,
        'exam_session_id' => $session->id,
        'seat_number' => 1,
    ]);

    // Student starts exam
    $this->attempt = $this->mulaiAction->execute(
        $this->schedule,
        $this->student,
        'SIMULASI1',
        'fingerprint-initial-device'
    );

    // Rute proctor kini wajib login peran pengawas/panitia (G17)
    $this->proctorUser = User::create([
        'name' => 'Panitia Pengawas',
        'username' => 'pgw01',
        'email' => 'pengawas@sekolah.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'pengawas',
        'is_active' => true,
    ]);

    ExamProctorAllocation::create([
        'exam_schedule_id' => $this->schedule->id,
        'exam_room_id' => $room->id,
        'exam_session_id' => $session->id,
        'teacher_id' => Teacher::create([
            'user_id' => $this->proctorUser->id,
            'nip' => '197705052005012003',
            'name' => 'Panitia Pengawas',
        ])->id,
    ]);

    $this->actingAs($this->proctorUser);
});

test('proctor routes reject guest and non-proctor roles (G17)', function () {
    auth()->guard()->logout();

    $this->getJson(route('cbt.proctor.monitor', ['scheduleId' => $this->schedule->id]))
        ->assertStatus(401);

    $siswa = User::create([
        'name' => 'Siswa Penyusup',
        'username' => 'evil1',
        'email' => 'evil@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->actingAs($siswa)
        ->postJson(route('cbt.proctor.add_time', ['attemptId' => $this->attempt->id]), ['minutes' => 99])
        ->assertStatus(403);
});

test('proctor monitors real-time participants accurately (FR-OP-01)', function () {
    $response = $this->getJson(route('cbt.proctor.monitor', ['scheduleId' => $this->schedule->id]));

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'summary' => [
                'total_participants' => 1,
                'in_progress' => 1,
                'completed' => 0,
                'blocked' => 0,
            ],
        ]);

    expect($response->json('participants.0.participant_number'))->toBe('PESERTA-PROCTOR-01')
        ->and($response->json('participants.0.is_online'))->toBeTrue();
});

test('proctor resets login session with audit trail (FR-OP-02 & FR-AU-01)', function () {
    expect($this->attempt->device_fingerprint)->toBe('fingerprint-initial-device');

    $initialToken = $this->attempt->session_token;

    $response = $this->postJson(route('cbt.proctor.reset_login', ['attemptId' => $this->attempt->id]), [
        'reason' => 'Perangkat siswa mati mendadak, berganti komputer ruang lab',
    ]);

    $response->assertStatus(200)
        ->assertJson(['success' => true]);

    $freshAttempt = $this->attempt->fresh();
    // Token dirotasi (bukan null): request sesi lama langsung ditolak 403,
    // sedangkan status attempt tidak diubah oleh reset login.
    expect($freshAttempt->device_fingerprint)->toBeNull()
        ->and($freshAttempt->session_token)->not->toBeNull()
        ->and($freshAttempt->session_token)->not->toBe($initialToken)
        ->and($freshAttempt->status)->toBe('in_progress');

    // Verify audit entry
    $audit = ExamProctorAction::where('exam_attempt_id', $this->attempt->id)
        ->where('action_type', 'reset_login')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->reason)->toContain('Perangkat siswa mati');
});

test('proctor adds extra time with audit trail (FR-OP-02)', function () {
    $initialRemaining = $this->attempt->getRemainingSeconds();

    $response = $this->postJson(route('cbt.proctor.add_time', ['attemptId' => $this->attempt->id]), [
        'minutes' => 15,
        'reason' => 'Kompensasi gangguan jaringan ruang selama 15 menit',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'extra_time_minutes' => 15,
            ],
        ]);

    $freshAttempt = $this->attempt->fresh();
    expect($freshAttempt->extra_time_minutes)->toBe(15)
        ->and($freshAttempt->getRemainingSeconds())->toBeGreaterThan($initialRemaining + 800);

    // Verify audit entry
    $audit = ExamProctorAction::where('exam_attempt_id', $this->attempt->id)
        ->where('action_type', 'add_time')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->parameters['minutes_added'])->toBe(15);
});

test('proctor unblocks locked student with audit trail (FR-OP-02)', function () {
    // Simulate auto-blocking due to violations — kunci otomatis menyala per jadwal.
    $this->attempt->examSchedule->update(['auto_block_violations' => true]);
    config(['cbt.security.violation_dedupe_seconds' => 0]);

    for ($i = 0; $i < 5; $i++) {
        $this->pelanggaranAction->execute($this->attempt->fresh(), 'fullscreen_exit');
    }

    expect($this->attempt->fresh()->status)->toBe('blocked')
        ->and($this->attempt->fresh()->violations_sedang)->toBe(5);

    // Proctor unblocks
    $response = $this->postJson(route('cbt.proctor.unblock', ['attemptId' => $this->attempt->id]), [
        'reason' => 'Siswa sudah ditegur dan diberikan peringatan keras',
        'reset_violations' => true,
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'in_progress',
                'violations_count' => 0,
            ],
        ]);

    expect($this->attempt->fresh()->status)->toBe('in_progress');
});

test('proctor forces completion when student leaves room without submitting', function () {
    $this->simpanAction->execute($this->attempt, $this->question->id, 'B');

    $response = $this->postJson(route('cbt.proctor.force_finish', ['attemptId' => $this->attempt->id]), [
        'reason' => 'Siswa keluar ruang ujian tanpa menekan tombol selesai',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'completed',
                'final_score' => '100.00',
            ],
        ]);

    expect($this->attempt->fresh()->status)->toBe('completed');
});
