<?php

use App\Enums\QuestionType;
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
        'code' => 'BANK-VIEW-01',
        'name' => 'Fisika Terapan',
        'level' => '11',
        'is_active' => true,
    ]);

    $this->q1 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Hukum Newton II dirumuskan sebagai...',
        'options' => ['A' => 'F = m.a', 'B' => 'E = m.c2'],
        'answer_key' => 'A',
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Asesmen Fisika XI',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 90,
        'require_token' => true,
        'token' => 'FISIKA11',
        'status' => 'active',
        'show_results' => true,
    ]);

    $this->studentUser = User::create([
        'name' => 'GITA GUTAWA',
        'username' => '5001',
        'email' => 'gita@test.local',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '5001',
        'participant_number' => 'PES-FISIKA-01',
        'name' => 'GITA GUTAWA',
    ]);

    $this->attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'allocated_duration_minutes' => 90,
        'question_order_seed' => [$this->q1->id],
        'status' => 'in_progress',
        'started_at' => Carbon::now()->subMinutes(5),
    ]);
});

test('renders Konfirmasi Ujian View with schedule details & token input', function () {
    $this->attempt->delete();

    $response = $this->actingAs($this->studentUser)
        ->get(route('cbt.view_konfirmasi', ['scheduleId' => $this->schedule->id]));

    $response->assertStatus(200)
        ->assertSee('Konfirmasi Tes')
        ->assertSee('Asesmen Fisika XI')
        ->assertSee('Fisika Terapan')
        ->assertSee('90 Menit')
        ->assertSee('Masukkan Token Ujian')
        ->assertSee('GITA GUTAWA')
        ->assertSee('window.location.replace(');
});

test('in_progress student cannot return to konfirmasi view and is redirected to ujian', function () {
    $this->actingAs($this->studentUser)
        ->get(route('cbt.view_konfirmasi', ['scheduleId' => $this->schedule->id]))
        ->assertRedirect(route('cbt.view_ujian', ['attemptId' => $this->attempt->id]));
});

test('in_progress student resuming from jadwal via resume=1 sees konfirmasi view', function () {
    $this->actingAs($this->studentUser)
        ->get(route('cbt.view_konfirmasi', ['scheduleId' => $this->schedule->id, 'resume' => 1]))
        ->assertOk()
        ->assertSee('Konfirmasi Tes')
        ->assertSee('Asesmen Fisika XI');
});

test('completed student cannot return to konfirmasi view and is redirected to hasil', function () {
    $this->attempt->update([
        'status' => 'completed',
        'completed_at' => Carbon::now(),
    ]);

    $this->actingAs($this->studentUser)
        ->get(route('cbt.view_konfirmasi', ['scheduleId' => $this->schedule->id]))
        ->assertRedirect(route('cbt.view_hasil', ['attemptId' => $this->attempt->id]));
});

test('renders Layar Ujian Interaktif View with timer and question palette', function () {
    $response = $this->actingAs($this->studentUser)
        ->get(route('cbt.view_ujian', ['attemptId' => $this->attempt->id]));

    $response->assertStatus(200)
        ->assertSee('Fisika Terapan')
        ->assertSee('Daftar Soal')
        ->assertSee('Ragu-Ragu')
        ->assertSee('Selesai Ujian')
        ->assertSee('formatTime(remainingSeconds)');
});

test('completed exam redirects from ujian view to hasil view', function () {
    $this->attempt->update([
        'status' => 'completed',
        'completed_at' => Carbon::now(),
    ]);

    $response = $this->actingAs($this->studentUser)
        ->get(route('cbt.view_ujian', ['attemptId' => $this->attempt->id]));

    $response->assertRedirect(route('cbt.view_hasil', ['attemptId' => $this->attempt->id]));
});

test('renders Hasil Ujian View with score and pass badge', function () {
    $this->attempt->update([
        'status' => 'completed',
        'completed_at' => Carbon::now(),
    ]);

    ExamResult::create([
        'exam_attempt_id' => $this->attempt->id,
        'student_id' => $this->student->id,
        'exam_schedule_id' => $this->schedule->id,
        'total_questions' => 1,
        'total_answered' => 1,
        'total_correct' => 1,
        'raw_score' => 100.0,
        'final_score' => 100.0,
        'is_passed' => true,
    ]);

    $response = $this->actingAs($this->studentUser)
        ->get(route('cbt.view_hasil', ['attemptId' => $this->attempt->id]));

    $response->assertStatus(200)
        ->assertSee('Ujian Telah Selesai!')
        ->assertSee('GITA GUTAWA')
        ->assertSee('PES-FISIKA-01')
        ->assertSee('100.0')
        ->assertSee('TUNTAS / LULUS');
});

test('renders Student Dashboard View with active exams and student profile', function () {
    $response = $this->actingAs($this->studentUser)
        ->get(route('cbt.siswa.dashboard'));

    $response->assertStatus(200)
        ->assertSee('ABSENSI')
        ->assertSee('ASESMEN CBT')
        ->assertSee('DAFTAR NILAI')
        ->assertSee('PRAKTIKUM');
});

test('renders Student Schedule View (data_jadwal parity) with active exams and history', function () {
    $response = $this->actingAs($this->studentUser)
        ->get(route('cbt.siswa.jadwal'));

    $response->assertStatus(200)
        ->assertSee('Daftar Ujian Saya')
        ->assertSee('Asesmen Fisika XI')
        ->assertSee('Fisika Terapan')
        ->assertSee('Riwayat Ujian &amp; Hasil Nilai', false);
});

test('renders Student Nilai View (grades and report summary parity)', function () {
    $response = $this->actingAs($this->studentUser)
        ->get(route('cbt.siswa.nilai'));

    $response->assertStatus(200)
        ->assertSee('Laporan Capaian Belajar Siswa')
        ->assertSee('Daftar Nilai Asesmen & Ujian', false);
});

test('halaman nilai membaca is_passed sehingga status Tuntas tidak jatuh ke Remedial', function () {
    $this->attempt->update([
        'status' => 'completed',
        'completed_at' => Carbon::now(),
    ]);

    ExamResult::create([
        'exam_attempt_id' => $this->attempt->id,
        'student_id' => $this->student->id,
        'exam_schedule_id' => $this->schedule->id,
        'total_questions' => 1,
        'total_answered' => 1,
        'total_correct' => 1,
        'raw_score' => 100.0,
        'final_score' => 100.0,
        'is_passed' => true,
    ]);

    $html = $this->actingAs($this->studentUser)
        ->get(route('cbt.siswa.nilai'))
        ->assertOk()
        ->getContent();

    // Badge baris "Tuntas" memakai emerald-700; badge statistik memakai -600.
    $this->assertStringContainsString('bg-emerald-50 text-emerald-700', $html);
    $this->assertStringNotContainsString('bg-rose-50 text-rose-700', $html);

    ExamResult::where('exam_attempt_id', $this->attempt->id)->update(['is_passed' => false]);

    $html = $this->actingAs($this->studentUser)
        ->get(route('cbt.siswa.nilai'))
        ->assertOk()
        ->getContent();

    $this->assertStringContainsString('bg-rose-50 text-rose-700', $html);
    $this->assertStringNotContainsString('bg-emerald-50 text-emerald-700', $html);
});

test('ujian view renders security hardening and Alpine caching helpers', function () {
    $html = $this->actingAs($this->studentUser)
        ->get(route('cbt.view_ujian', ['attemptId' => $this->attempt->id]))
        ->assertOk()
        ->getContent();

    $this->assertStringContainsString('sandbox="allow-scripts allow-same-origin allow-forms"', $html);
    $this->assertStringContainsString('sanitizeHtml(', $html);
    $this->assertStringContainsString('questionCache:', $html);
    $this->assertStringContainsString('prefetchNextQuestion()', $html);
    $this->assertStringContainsString('X-Exam-Token', $html);
});

test('getQuestion accepts X-Exam-Token header and strips unsafe simulation_url schemes', function () {
    $this->attempt->update(['session_token' => 'secret-exam-token-123']);
    $this->q1->update(['simulation_url' => 'javascript:alert(1)']);

    $this->actingAs($this->studentUser)
        ->withHeader('X-Exam-Token', 'secret-exam-token-123')
        ->getJson(route('cbt.question', ['attemptId' => $this->attempt->id, 'questionId' => $this->q1->id]))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.simulation_url', null);

    $this->q1->update(['simulation_url' => 'https://phet.colorado.edu/sims/html/example.html']);

    $this->actingAs($this->studentUser)
        ->withHeader('X-Exam-Token', 'secret-exam-token-123')
        ->getJson(route('cbt.question', ['attemptId' => $this->attempt->id, 'questionId' => $this->q1->id]))
        ->assertOk()
        ->assertJsonPath('data.simulation_url', 'https://phet.colorado.edu/sims/html/example.html');
});

test('session-bound URLs /cbt/konfirmasi and /cbt/ujian hide IDs and block direct access without active session', function () {
    // Akses langsung tanpa sesi diarahkan kembali ke jadwal
    $this->actingAs($this->studentUser)
        ->get(route('cbt.view_konfirmasi_aktif'))
        ->assertRedirect(route('cbt.siswa.jadwal'));

    $this->actingAs($this->studentUser)
        ->get(route('cbt.view_ujian_aktif'))
        ->assertRedirect(route('cbt.siswa.jadwal'));

    // Masuk lewat prepare_konfirmasi + resume=1 membuka /cbt/konfirmasi tanpa ID di URL
    $this->actingAs($this->studentUser)
        ->post(route('cbt.prepare_konfirmasi'), [
            'schedule_id' => $this->schedule->id,
            'resume' => 1,
        ])
        ->assertRedirect(route('cbt.view_konfirmasi_aktif'));

    $this->actingAs($this->studentUser)
        ->get(route('cbt.view_konfirmasi_aktif'))
        ->assertOk()
        ->assertSee('Konfirmasi Tes');

    // Dengan sesi cbt_active_attempt_id, /cbt/ujian merender layar ujian tanpa ID di URL
    $this->actingAs($this->studentUser)
        ->withSession(['cbt_active_attempt_id' => $this->attempt->id])
        ->get(route('cbt.view_ujian_aktif'))
        ->assertOk()
        ->assertSee('Fisika Terapan');
});

test('getQuestion returns null options for isian and esai even when db stores empty or leftover array', function () {
    $qIsian = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SHORT_ANSWER,
        'number' => 2,
        'content' => 'Ibu kota Indonesia adalah...',
        'options' => [],
        'answer_key' => ['Jakarta'],
    ]);

    $qEsai = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::ESSAY,
        'number' => 3,
        'content' => 'Jelaskan hukum Newton II!',
        'options' => [],
        'answer_key' => 'Rubrik penilaian',
    ]);

    $this->attempt->update([
        'question_order_seed' => [$this->q1->id, $qIsian->id, $qEsai->id],
    ]);

    $this->actingAs($this->studentUser)
        ->getJson(route('cbt.question', ['attemptId' => $this->attempt->id, 'questionId' => $qIsian->id]))
        ->assertOk()
        ->assertJsonPath('data.type', 'isian')
        ->assertJsonPath('data.options', null);

    $this->actingAs($this->studentUser)
        ->getJson(route('cbt.question', ['attemptId' => $this->attempt->id, 'questionId' => $qEsai->id]))
        ->assertOk()
        ->assertJsonPath('data.type', 'esai')
        ->assertJsonPath('data.options', null);
});

test('ujian view initializes positive elapsedSeconds so Selesai Ujian unlocks after min_answer_minutes', function () {
    $this->schedule->update(['min_answer_minutes' => 1]);
    $this->attempt->update(['started_at' => Carbon::now()->subMinutes(5)]);

    $html = $this->actingAs($this->studentUser)
        ->get(route('cbt.view_ujian', ['attemptId' => $this->attempt->id]))
        ->assertOk()
        ->getContent();

    expect($html)->toMatch('/elapsedSeconds:\s*[1-9]\d*,/');
    expect($html)->not->toMatch('/elapsedSeconds:\s*-\d+/');
});
