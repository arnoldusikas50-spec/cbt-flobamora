<?php

use App\Actions\Exam\CatatPelanggaranAction;
use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Ingest /cbt/api/audit adalah satu-satunya jalur masuk pelanggaran untuk siswa yang memakai
 * Exam Browser, dan seluruh isinya (id attempt, nama peristiwa, jam perangkat) dikirim klien.
 * Test di bawah menjaga agar hanya id milik pemegang token yang boleh menulis ke attempt, jam
 * klien tidak pernah bisa menaruh peristiwa di masa depan, dan pelanggaran jalur itu ikut
 * dihitung — bukan cuma jadi baris log.
 */
beforeEach(function () {
    $this->bank = QuestionBank::create([
        'code' => 'BANK-AUDIT-01',
        'name' => 'Bank Audit',
        'total_questions' => 1,
        'total_displayed' => 1,
        'is_active' => true,
    ]);

    $this->jadwal = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Audit Ingest',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'status' => 'active',
        'require_token' => true,
        'token' => 'AUDIT-TOKEN-1',
        'kkm' => 75.00,
        'show_results' => true,
    ]);

    $buat = function (string $nama, string $nis): array {
        $user = User::create([
            'name' => $nama,
            'username' => $nis,
            'email' => "{$nis}@siswa.sch.id",
            'password' => bcrypt('rahasia-audit'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'participant_number' => "PESERTA-{$nis}",
            'name' => $nama,
        ]);

        $attempt = ExamAttempt::create([
            'exam_schedule_id' => $this->jadwal->id,
            'student_id' => $student->id,
            'started_at' => Carbon::now()->subMinutes(10),
            'allocated_duration_minutes' => 60,
            'status' => 'in_progress',
        ]);

        return [$user, $student, $attempt];
    };

    [$this->userPenyerang, $this->siswaPenyerang, $this->attempt] = $buat('Anon Penyerang', '9001');
    [$this->userKorban, $this->siswaKorban, $this->attemptKorban] = $buat('Anon Korban', '9002');

    $this->tokenHeader = ['Authorization' => 'Bearer '.$this->userPenyerang->generateApiToken()];
});

test('kontrol: pelanggaran milik sendiri dihitung, bukan hanya disimpan', function () {
    $ts = Carbon::now()->subMinutes(5)->getTimestamp() * 1000;

    $this->post(route('cbt.api.audit'), [
        'activities' => [
            ['type' => 'tab_switch', 'attempt_id' => $this->attempt->id, 'ts' => $ts, 'payload' => ['dari' => 'exam-browser']],
        ],
    ], $this->tokenHeader)->assertStatus(200)->assertJsonPath('data.written', 1);

    $this->attempt->refresh();
    expect($this->attempt->violations_count)->toBe(1)
        ->and($this->attempt->violations_berat)->toBe(1)
        ->and(ExamActivityLog::where('exam_attempt_id', $this->attempt->id)->count())->toBe(1);
});

test('batch berisi pelanggaran berjeda waktu nyata dihitung semuanya dan bisa mengunci sesi', function () {
    $this->jadwal->update(['auto_block_violations' => true]);

    // Lima tab_switch berjarak 90 detik — semua masih di dalam jendela pengerjaan attempt.
    $activities = [];
    for ($i = 0; $i < 5; $i++) {
        $activities[] = [
            'type' => 'tab_switch',
            'attempt_id' => $this->attempt->id,
            'ts' => (Carbon::now()->subMinutes(9)->addSeconds($i * 90)->getTimestamp()) * 1000,
        ];
    }

    $this->post(route('cbt.api.audit'), ['activities' => $activities], $this->tokenHeader)
        ->assertStatus(200)
        ->assertJsonPath('data.written', 5);

    $this->attempt->refresh();
    expect($this->attempt->violations_count)->toBe(5)
        ->and($this->attempt->status)->toBe('blocked');
});

test('attempt milik siswa lain tidak bisa ditulisi jejak dari token kita', function () {
    $this->post(route('cbt.api.audit'), [
        'activities' => [
            ['type' => 'tab_switch', 'attempt_id' => $this->attemptKorban->id],
        ],
    ], $this->tokenHeader)
        ->assertStatus(200)
        ->assertJsonPath('data.written', 1)
        ->assertJsonPath('data.attempt_id_ditolak', 1);

    $log = ExamActivityLog::where('student_id', $this->siswaPenyerang->id)->sole();
    expect($log->exam_attempt_id)->toBeNull()
        ->and($log->payload['attempt_id_ditolak'])->toBe($this->attemptKorban->id);

    $this->attemptKorban->refresh();
    expect($this->attemptKorban->violations_count)->toBe(0)
        ->and(ExamActivityLog::where('exam_attempt_id', $this->attemptKorban->id)->count())->toBe(0);
});

test('jejak palsu tidak lagi bisa membuat pelanggaran asli korban dianggap ganda', function () {
    // Sebelum perbaikan, baris 'window_blur' atas nama attempt korban membuat
    // CatatPelanggaranAction::baruSajaDicatat() mengembalikan true untuk korban berikutnya.
    $this->post(route('cbt.api.audit'), [
        'activities' => [
            ['type' => 'window_blur', 'attempt_id' => $this->attemptKorban->id],
            ['type' => 'window_blur', 'attempt_id' => $this->attemptKorban->id],
        ],
    ], $this->tokenHeader)->assertStatus(200);

    $hasil = app(CatatPelanggaranAction::class)->execute($this->attemptKorban, 'fullscreen_exit');

    expect($hasil['dihitung'])->toBeTrue()
        ->and($this->attemptKorban->fresh()->violations_count)->toBe(1);
});

test('attempt id yang tidak ada tidak menjatuhkan seluruh batch', function () {
    // Kolom exam_attempt_id ber-foreign key; id hantu dulu melempar QueryException (500)
    // dan antrean offline siswa — termasuk peristiwa jujurnya — tidak pernah ter-flush.
    $this->post(route('cbt.api.audit'), [
        'activities' => [
            ['type' => 'answer_saved', 'attempt_id' => 999999],
            ['type' => 'tab_switch', 'attempt_id' => $this->attempt->id],
        ],
    ], $this->tokenHeader)
        ->assertStatus(200)
        ->assertJsonPath('data.written', 2)
        ->assertJsonPath('data.attempt_id_ditolak', 1);

    expect(ExamActivityLog::whereNull('exam_attempt_id')->count())->toBe(1);
});

test('waktu perangkat di masa depan dipotong ke jam server lalu deduplikasi pulih', function () {
    $akhirZaman = (Carbon::now()->addYears(50)->getTimestamp()) * 1000;

    $this->post(route('cbt.api.audit'), [
        'activities' => [
            ['type' => 'window_blur', 'attempt_id' => $this->attempt->id, 'ts' => $akhirZaman],
        ],
    ], $this->tokenHeader)->assertStatus(200);

    $log = ExamActivityLog::sole();
    expect(Carbon::parse($log->occurred_at)->greaterThan(Carbon::now()))->toBeFalse();

    // Baris di masa depan dulu membuat jendela deduplikasi terisi selamanya; sekarang paling
    // lama seukuran jendela itu sendiri (3 detik).
    $this->travel(11)->seconds();

    $hasil = app(CatatPelanggaranAction::class)->execute($this->attempt, 'fullscreen_exit');
    expect($hasil['dihitung'])->toBeTrue();
});

test('waktu yang lebih tua dari awal attempt dipotong ke mulai pengerjaan', function () {
    $zamanBatik = (Carbon::now()->subYears(5)->getTimestamp()) * 1000;

    $this->post(route('cbt.api.audit'), [
        'activities' => [
            ['type' => 'tab_switch', 'attempt_id' => $this->attempt->id, 'ts' => $zamanBatik],
        ],
    ], $this->tokenHeader)->assertStatus(200);

    $log = ExamActivityLog::sole();
    // Kolom timestamp menyimpan detik; model attempt di memori masih membawa mikrodetik
    // dari Carbon::now(), jadi bandingkan pada resolusi yang sama.
    expect(Carbon::parse($log->occurred_at)->equalTo($this->attempt->started_at->copy()->startOfSecond()))->toBeTrue();
});

test('nama peristiwa harus muat di kolom dan epoch liar tidak menggagalkan request', function () {
    $panjang = str_repeat('x', 51);

    $this->postJson(route('cbt.api.audit'), [
        'activities' => [['type' => $panjang, 'attempt_id' => $this->attempt->id]],
    ], $this->tokenHeader)->assertStatus(422);

    $this->postJson(route('cbt.api.audit'), [
        'activities' => [
            ['type' => 'ping', 'ts' => 'bukan-angka'],
            ['type' => 'ping', 'ts' => -99999999999999],
            ['type' => 'ping', 'attempt_id' => 'abc'],
        ],
    ], $this->tokenHeader)->assertStatus(422);
});

test('peristiwa untuk attempt yang sudah selesai dicatat tanpa menaikkan hitungan', function () {
    $this->attempt->update(['status' => 'completed', 'completed_at' => Carbon::now()]);

    $this->post(route('cbt.api.audit'), [
        'activities' => [
            ['type' => 'tab_switch', 'attempt_id' => $this->attempt->id],
        ],
    ], $this->tokenHeader)->assertStatus(200)->assertJsonPath('data.written', 1);

    $this->attempt->refresh();
    expect($this->attempt->violations_count)->toBe(0)
        ->and(ExamActivityLog::where('exam_attempt_id', $this->attempt->id)->count())->toBe(1);
});
