<?php

use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

/**
 * Pelanggaran bertingkat (port kolom {ringan,sedang,berat} CI4 pada cbt_siswa.pelanggaran
 * dan saklar cbt_jadwal.pelanggaran).
 *
 * Divergensi yang sengaja dipertahankan dari CI4: tingkat ditentukan server dari jenis
 * peristiwa, dan kunci-otomatis berdasarkan jumlah bukan lagi perilaku diam-diam —
 * CI4 tidak pernah memblokir sendiri, selalu manual oleh pengawas.
 */
beforeEach(function () {
    $this->bank = QuestionBank::create([
        'code' => 'TIER-BANK',
        'name' => 'Bank Tingkat Pelanggaran',
        'is_active' => true,
    ]);

    $this->question = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => 'Planet terdekat dengan matahari?',
        'options' => ['A' => 'Merkurius', 'B' => 'Venus'],
        'answer_key' => 'A',
    ]);

    $this->jadwal = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Tingkat Pelanggaran',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 90,
        'token' => 'TIER1',
        'status' => 'active',
    ]);

    $this->siswaUser = User::create([
        'name' => 'Budi Bertingkat',
        'username' => 'tier-siswa',
        'email' => 'tier@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->siswa = Student::create([
        'user_id' => $this->siswaUser->id,
        'nis' => '9001',
        'participant_number' => 'PES-TIER-01',
        'name' => 'Budi Bertingkat',
    ]);

    $this->actingAs($this->siswaUser);

    $this->attemptId = $this->postJson(route('cbt.start'), [
        'schedule_id' => $this->jadwal->id,
        'student_id' => $this->siswa->id,
        'token' => 'TIER1',
    ])->json('data.attempt_id');

    config(['cbt.security.violation_dedupe_seconds' => 0]);
});

function catatPelanggaran(int $attemptId, string $event): TestResponse
{
    return test()->postJson(route('cbt.log_violation'), [
        'attempt_id' => $attemptId,
        'event_type' => $event,
        'session_token' => ExamAttempt::find($attemptId)?->session_token,
        'payload' => ['client_time' => time()],
    ]);
}

test('tingkat pelanggaran ditentukan server dari jenis peristiwa', function () {
    catatPelanggaran($this->attemptId, 'window_blur')->assertOk()->assertJsonPath('tingkat', 'ringan');
    catatPelanggaran($this->attemptId, 'fullscreen_exit')->assertOk()->assertJsonPath('tingkat', 'sedang');
    catatPelanggaran($this->attemptId, 'tab_switch')->assertOk()->assertJsonPath('tingkat', 'berat');

    $attempt = ExamAttempt::find($this->attemptId);

    expect($attempt->violations_ringan)->toBe(1)
        ->and($attempt->violations_sedang)->toBe(1)
        ->and($attempt->violations_berat)->toBe(1)
        ->and($attempt->violations_count)->toBe(3)
        ->and($attempt->violationsSummary())->toBe([
            'ringan' => 1, 'sedang' => 1, 'berat' => 1, 'total' => 3,
        ]);
});

test('peristiwa yang tidak dikenal ditolak sebelum sempat dihitung', function () {
    catatPelanggaran($this->attemptId, 'tidur_di_kelas')
        ->assertStatus(422)
        ->assertJsonPath('errors.event_type.0', 'Jenis pelanggaran tidak dikenal.');

    expect(ExamAttempt::find($this->attemptId)->violations_count)->toBe(0)
        ->and(ExamActivityLog::where('exam_attempt_id', $this->attemptId)->count())->toBe(0);
});

test('satu kali pindah jendela tidak dihitung dua kali', function () {
    config(['cbt.security.violation_dedupe_seconds' => 3]);

    catatPelanggaran($this->attemptId, 'window_blur')->assertOk()->assertJsonPath('dihitung', true);
    catatPelanggaran($this->attemptId, 'tab_switch')->assertOk()->assertJsonPath('dihitung', false);

    $attempt = ExamAttempt::find($this->attemptId);

    expect($attempt->violations_count)->toBe(1)
        ->and($attempt->violations_ringan)->toBe(1)
        ->and($attempt->violations_berat)->toBe(0)
        // Jejak audit tetap utuh — pengawas masih melihat kedua peristiwanya.
        ->and(ExamActivityLog::where('exam_attempt_id', $attempt->id)->count())->toBe(2);
});

test('monitoring yang dimatikan pada jadwal tidak menilai peserta', function () {
    $this->jadwal->update(['monitor_pelanggaran' => false]);

    catatPelanggaran($this->attemptId, 'tab_switch')
        ->assertOk()
        ->assertJsonPath('dihitung', false)
        ->assertJsonPath('tingkat', null)
        ->assertJsonPath('violations.total', 0);

    expect(ExamActivityLog::where('exam_attempt_id', $this->attemptId)->count())->toBe(1)
        ->and(ExamAttempt::find($this->attemptId)->violations_count)->toBe(0);
});

test('jumlah pelanggaran tidak mengunci peserta kecuali jadwal mengizinkan', function () {
    for ($i = 0; $i < 8; $i++) {
        catatPelanggaran($this->attemptId, 'window_blur')->assertOk();
    }

    $attempt = ExamAttempt::find($this->attemptId);

    expect($attempt->violations_count)->toBe(8)
        ->and($attempt->status)->toBe('in_progress');

    $this->jadwal->update(['auto_block_violations' => true]);

    catatPelanggaran($this->attemptId, 'window_blur')
        ->assertOk()
        ->assertJsonPath('diblokir', true)
        ->assertJsonPath('status', 'blocked');

    $attempt->refresh();

    expect($attempt->status)->toBe('blocked')
        ->and($attempt->proctor_note)->toContain('9 pelanggaran')
        ->and($attempt->proctor_note)->toContain('9 ringan');
});

test('peserta yang terkunci otomatis tidak dapat menyimpan jawaban lagi', function () {
    $this->jadwal->update(['auto_block_violations' => true]);
    config(['cbt.security.max_violations' => 2]);

    catatPelanggaran($this->attemptId, 'window_blur');
    catatPelanggaran($this->attemptId, 'fullscreen_exit')->assertJsonPath('status', 'blocked');

    $this->postJson(route('cbt.save_answer'), [
        'attempt_id' => $this->attemptId,
        'question_id' => $this->question->id,
        'answer' => 'A',
        'session_token' => ExamAttempt::find($this->attemptId)?->session_token,
    ])->assertStatus(422);
});

test('buka kunci pengawas menghapus tingkat hanya bila diminta', function () {
    $this->jadwal->update(['auto_block_violations' => true]);
    config(['cbt.security.max_violations' => 1]);

    catatPelanggaran($this->attemptId, 'tab_switch');
    expect(ExamAttempt::find($this->attemptId)->status)->toBe('blocked');

    $pengawas = User::create([
        'name' => 'Pengawas Tingkat',
        'username' => 'tier-pengawas',
        'email' => 'tierpgw@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'panitia',
        'is_active' => true,
    ]);

    $this->actingAs($pengawas)->postJson(route('cbt.proctor.unblock', $this->attemptId), [
        'reason' => 'Sudah diberi peringatan lisan',
    ])->assertOk()->assertJsonPath('data.violations_count', 1);

    expect(ExamAttempt::find($this->attemptId)->violations_berat)->toBe(1);

    $this->actingAs($pengawas)->postJson(route('cbt.proctor.unblock', $this->attemptId), [
        'reason' => 'Pindah ruang, anggap nol kembali',
        'reset_violations' => true,
    ])->assertOk();

    $attempt = ExamAttempt::find($this->attemptId);

    expect($attempt->violations_count)->toBe(0)
        ->and($attempt->violations_ringan)->toBe(0)
        ->and($attempt->violations_sedang)->toBe(0)
        ->and($attempt->violations_berat)->toBe(0)
        ->and($attempt->status)->toBe('in_progress');
});

test('halaman ujian membawa saklar pemantauan dari jadwal', function () {
    $this->get(route('cbt.view_ujian', ['attemptId' => $this->attemptId]))
        ->assertOk()
        ->assertSee('monitorPelanggaran: true', false);

    $this->jadwal->update(['monitor_pelanggaran' => false]);

    $this->get(route('cbt.view_ujian', ['attemptId' => $this->attemptId]))
        ->assertOk()
        ->assertSee('monitorPelanggaran: false', false);
});
