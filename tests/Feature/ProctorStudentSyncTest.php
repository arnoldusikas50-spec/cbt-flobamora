<?php

use App\Actions\Exam\MulaiUjianAction;
use App\Actions\Proctor\PaksaSelesaiPesertaAction;
use App\Actions\Proctor\ResetLoginPesertaAction;
use App\Actions\Proctor\ResetTimerPesertaAction;
use App\Actions\Proctor\BukaKunciPesertaAction;
use App\Actions\Proctor\TambahWaktuPesertaAction;
use App\Actions\Proctor\UlangUjianPesertaAction;
use App\Enums\QuestionType;
use App\Events\ProctorActionApplied;
use Illuminate\Support\Facades\Event;
use App\Models\Classroom;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->classroom = Classroom::create([
        'name' => 'XII IPA 1',
        'level' => '12',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-SYNC-01',
        'name' => 'Fisika',
        'classrooms_scope' => [$this->classroom->id],
        'total_questions' => 2,
        'total_displayed' => 2,
        'is_active' => true,
    ]);

    Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Soal 1',
        'options' => ['A' => 'Benar', 'B' => 'Salah'],
        'answer_key' => 'A',
        'weight' => 1.0,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Sync Test',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addMinutes(50),
        'duration_minutes' => 60,
        'randomize_questions' => false,
        'require_token' => false,
        'status' => 'active',
        'kkm' => 75.00,
    ]);

    $this->studentUser = User::create([
        'name' => 'Siswa Sync',
        'username' => 'sync001',
        'email' => 'sync@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'classroom_id' => $this->classroom->id,
        'nis' => '12345',
        'name' => 'Siswa Sync',
    ]);

    $this->adminUser = User::create([
        'name' => 'Admin Sync',
        'username' => 'adminsync',
        'email' => 'adminsync@sch.id',
        'password' => bcrypt('password123'),
        'role' => 'admin',
        'is_active' => true,
    ]);
});

test('setelah ulang ujian siswa dapat masuk konfirmasi tanpa redirect loop dan token lama ditolak 403', function () {
    $attempt = (new MulaiUjianAction)->execute($this->schedule, $this->student);
    $oldToken = $attempt->session_token;

    (new UlangUjianPesertaAction)->execute($attempt->fresh(), 'Ulang uji loop', $this->adminUser->id, '127.0.0.1');

    // Token lama langsung tertolak 403 pada endpoint polling & simpan jawaban
    $this->actingAs($this->studentUser)
        ->withHeaders(['X-Exam-Token' => $oldToken])
        ->getJson(route('cbt.attempt_status', ['attemptId' => $attempt->id]))
        ->assertStatus(403);

    // Jadwal menampilkan tombol Mulai Ulang (ke-2)
    $this->actingAs($this->studentUser)
        ->get(route('cbt.siswa.jadwal'))
        ->assertOk()
        ->assertSee('Mulai Ulang (ke-2)');

    // Halaman konfirmasi dapat diakses langsung (tidak redirect loop ke view_ujian)
    $this->actingAs($this->studentUser)
        ->get(route('cbt.view_konfirmasi', ['scheduleId' => $this->schedule->id]))
        ->assertOk();

    // Monitor pengawas tidak menandai attempt not_started sebagai online
    $this->actingAs($this->adminUser)
        ->getJson(route('cbt.proctor.monitor', ['scheduleId' => $this->schedule->id]))
        ->assertOk()
        ->assertJsonPath('participants.0.is_online', false);
});

test('jadwal siswa menampilkan status terkunci untuk attempt blocked', function () {
    $attempt = (new MulaiUjianAction)->execute($this->schedule, $this->student);
    $attempt->update(['status' => 'blocked']);

    $this->actingAs($this->studentUser)
        ->get(route('cbt.siswa.jadwal'))
        ->assertOk()
        ->assertSee('Sesi Terkunci')
        ->assertDontSee('Masuk Ujian');
});

test('tambah waktu memperpanjang batas end_time jadwal sebesar extra_time_minutes', function () {
    $this->schedule->update([
        'start_time' => Carbon::now()->subMinutes(55),
        'end_time' => Carbon::now()->addMinutes(5),
        'duration_minutes' => 60,
    ]);

    $attempt = (new MulaiUjianAction)->execute($this->schedule, $this->student);
    $attempt->update(['started_at' => Carbon::now()->subMinutes(55)]);

    expect($attempt->fresh()->getRemainingSeconds())->toBeLessThanOrEqual(300);

    (new TambahWaktuPesertaAction)->execute($attempt->fresh(), 15, 'Kompensasi listrik padam', $this->adminUser->id);

    $remaining = $attempt->fresh()->getRemainingSeconds();
    expect($remaining)->toBeGreaterThan(900)
        ->and($remaining)->toBeLessThanOrEqual(1200)
        ->and($attempt->fresh()->isExpired())->toBeFalse();
});

test('getStatusSiswa memetakan not_started ke 0 dan reset_izin ke 1 setelah reset login', function () {
    $attempt = (new MulaiUjianAction)->execute($this->schedule, $this->student);
    $attempt->update(['device_fingerprint' => 'fp-lama']);

    (new ResetLoginPesertaAction)->execute($attempt->fresh(), 'Ganti perangkat', $this->adminUser->id);

    $tgl = $this->schedule->start_time->format('Y-m-d');
    $res = $this->actingAs($this->adminUser)
        ->getJson(route('cbt.status.data', ['tgl' => $tgl]))
        ->assertOk();

    $row = collect($res->json('sesisiswa'))->firstWhere('siswa_id', $this->student->id);
    expect($row['cbtsiswa'][0]['status'])->toBe('1')
        ->and($row['cbtsiswa'][0]['reset_izin'])->toBe('1');

    (new UlangUjianPesertaAction)->execute($attempt->fresh(), 'Reset ke awal', $this->adminUser->id);

    $res2 = $this->actingAs($this->adminUser)
        ->getJson(route('cbt.status.data', ['tgl' => $tgl]))
        ->assertOk();

    $row2 = collect($res2->json('sesisiswa'))->firstWhere('siswa_id', $this->student->id);
    expect($row2['cbtsiswa'][0]['status'])->toBe('0');
});

test('halaman hasil menampilkan catatan pengawas saat ujian diselesaikan paksa', function () {
    $attempt = (new MulaiUjianAction)->execute($this->schedule, $this->student);
    app(PaksaSelesaiPesertaAction::class)->execute($attempt, 'Waktu ruang habis', $this->adminUser->id);

    $this->actingAs($this->studentUser)
        ->get(route('cbt.view_hasil', ['attemptId' => $attempt->id]))
        ->assertOk()
        ->assertSee('Diselesaikan paksa oleh pengawas: Waktu ruang habis');
});

test('aksi pengawas menyiarkan ProctorActionApplied ke channel privat attempt', function () {
    Event::fake([ProctorActionApplied::class]);

    $attempt = (new MulaiUjianAction)->execute($this->schedule, $this->student);

    (new TambahWaktuPesertaAction)->execute($attempt->fresh(), 10, 'Tambah', $this->adminUser->id);
    (new ResetTimerPesertaAction)->execute($attempt->fresh(), 'Reset', false, $this->adminUser->id);
    (new ResetLoginPesertaAction)->execute($attempt->fresh(), 'Reset login', $this->adminUser->id);

    $attempt->update(['status' => 'blocked']);
    (new BukaKunciPesertaAction)->execute($attempt->fresh(), 'Unblock', true, $this->adminUser->id);

    app(PaksaSelesaiPesertaAction::class)->execute($attempt->fresh(), 'Force', $this->adminUser->id);
    (new UlangUjianPesertaAction)->execute($attempt->fresh(), 'Retake', $this->adminUser->id);

    foreach (['add_time', 'reset_timer', 'reset_login', 'unblock', 'force_finish', 'retake'] as $type) {
        Event::assertDispatched(ProctorActionApplied::class, function (ProctorActionApplied $e) use ($attempt, $type) {
            return $e->attemptId === $attempt->id && $e->actionType === $type;
        });
    }
});

test('fullscreenTimeoutBlock memblokir attempt in_progress setelah 15 detik dan menolak token salah', function () {
    $attempt = (new MulaiUjianAction)->execute($this->schedule, $this->student);

    // Token salah ditolak 403
    $this->actingAs($this->studentUser)
        ->withHeaders(['X-Exam-Token' => 'wrong-token'])
        ->postJson(route('cbt.fullscreen_timeout_block', ['attemptId' => $attempt->id]))
        ->assertStatus(403);

    // Token valid memblokir attempt
    $this->actingAs($this->studentUser)
        ->withHeaders(['X-Exam-Token' => $attempt->session_token])
        ->postJson(route('cbt.fullscreen_timeout_block', ['attemptId' => $attempt->id]))
        ->assertOk()
        ->assertJsonPath('status', 'blocked');

    expect($attempt->fresh()->status)->toBe('blocked');
});
