<?php

use App\Actions\Exam\CatatPelanggaranAction;
use App\Actions\Exam\MulaiUjianAction;
use App\Actions\Exam\SimpanJawabanAction;
use App\Actions\Proctor\BukaKunciPesertaAction;
use App\Actions\Proctor\UlangUjianPesertaAction;
use App\Enums\QuestionType;
use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamProctorAction;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use App\Services\ScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->bank = QuestionBank::create([
        'code' => 'BANK-GAP-01',
        'name' => 'Kimia Dasar',
        'total_questions' => 3,
        'total_displayed' => 3,
        'is_active' => true,
    ]);

    $this->questions = collect([1, 2, 3])->map(fn ($n) => Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => $n,
        'content' => "Soal nomor {$n}",
        'options' => ['A' => 'Ya', 'B' => 'Tidak'],
        'answer_key' => 'A',
        'weight' => 1.0,
    ]));

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Gap Logic',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'randomize_questions' => false,
        'randomize_options' => false,
        'require_token' => false,
        'status' => 'active',
        'kkm' => 75.00,
    ]);

    $this->studentUser = User::create([
        'name' => 'Siswa Gap',
        'username' => 'gap001',
        'email' => 'gap@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '9001',
        'participant_number' => 'PESERTA-GAP-01',
        'name' => 'Siswa Gap',
    ]);

    $this->mulaiAction = new MulaiUjianAction;
    $this->simpanAction = new SimpanJawabanAction(new ScoringService);
});

test('ulang ujian oleh pengawas mereset field remedial dan seluruh jejak attempt', function () {
    $attempt = $this->mulaiAction->execute($this->schedule, $this->student);

    $this->simpanAction->execute($attempt, $this->questions[0]->id, 'A');

    $attempt->update([
        'violations_count' => 4,
        'violations_ringan' => 1,
        'violations_sedang' => 1,
        'violations_berat' => 2,
        'remedial_attempts' => 1,
        'remedial_started_at' => Carbon::now()->subMinutes(30),
        'remedial_ended_at' => Carbon::now()->subMinutes(10),
        'has_signature' => true,
    ]);

    ExamResult::create([
        'exam_attempt_id' => $attempt->id,
        'student_id' => $this->student->id,
        'exam_schedule_id' => $this->schedule->id,
        'total_questions' => 3,
        'total_answered' => 1,
        'total_correct' => 1,
        'raw_score' => 33.33,
        'final_score' => 33.33,
        'is_passed' => false,
        'graded_at' => Carbon::now(),
    ]);

    $reset = (new UlangUjianPesertaAction)->execute($attempt->fresh(), 'Reset uji', null, '127.0.0.1');

    expect($reset->status)->toBe('not_started')
        ->and($reset->attempt_number)->toBe(2)
        ->and($reset->remedial_attempts)->toBe(0)
        ->and($reset->remedial_started_at)->toBeNull()
        ->and($reset->remedial_ended_at)->toBeNull()
        ->and($reset->violations_count)->toBe(0)
        ->and($reset->violations_ringan)->toBe(0)
        ->and($reset->violations_sedang)->toBe(0)
        ->and($reset->violations_berat)->toBe(0)
        ->and($reset->has_signature)->toBeFalse()
        ->and(ExamAnswer::where('exam_attempt_id', $attempt->id)->count())->toBe(0)
        ->and(ExamResult::where('exam_attempt_id', $attempt->id)->count())->toBe(0);
});

test('mulai ulang setelah retake membangun ulang seed soal dari bank saat ini', function () {
    $attempt = $this->mulaiAction->execute($this->schedule, $this->student);
    $seedLama = $attempt->question_order_seed;

    // Sembunyikan satu butir & tambah butir baru setelah attempt dibuat
    $this->questions[2]->update(['tampilkan' => false]);
    $qBaru = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 4,
        'content' => 'Soal baru',
        'options' => ['A' => 'Ya', 'B' => 'Tidak'],
        'answer_key' => 'B',
        'weight' => 1.0,
    ]);

    (new UlangUjianPesertaAction)->execute($attempt->fresh(), 'Reset untuk uji seed');

    // Beri counter kotor untuk memastikan ikut dinolkan saat mulai ulang
    $attempt->fresh()->update([
        'violations_count' => 7,
        'remedial_attempts' => 1,
        'remedial_started_at' => Carbon::now()->subHour(),
    ]);

    $baru = $this->mulaiAction->execute($this->schedule->fresh(), $this->student);

    $seedBaru = collect($baru->question_order_seed)->map(fn ($id) => (int) $id)->sort()->values()->all();
    $expected = collect([$this->questions[0]->id, $this->questions[1]->id, $qBaru->id])->sort()->values()->all();

    expect($baru->status)->toBe('in_progress')
        ->and($seedBaru)->toBe($expected)
        ->and($seedBaru)->not->toBe(collect($seedLama)->sort()->values()->all())
        ->and($baru->violations_count)->toBe(0)
        ->and($baru->remedial_attempts)->toBe(0)
        ->and($baru->remedial_started_at)->toBeNull();
});

test('attempt yang kedaluwarsa saat menyimpan jawaban tetap menghasilkan ExamResult', function () {
    $attempt = $this->mulaiAction->execute($this->schedule, $this->student);
    $this->simpanAction->execute($attempt, $this->questions[0]->id, 'A');

    // Mundurkan waktu mulai melewati durasi (60 mnt) namun masih dalam jendela jadwal
    $attempt->update(['started_at' => Carbon::now()->subMinutes(90)]);

    expect(fn () => $this->simpanAction->execute($attempt->fresh(), $this->questions[1]->id, 'A'))
        ->toThrow(InvalidArgumentException::class, 'Waktu pengerjaan ujian telah habis');

    $attempt->refresh();
    expect($attempt->status)->toBe('completed')
        ->and($attempt->completed_at)->not->toBeNull();

    $result = ExamResult::where('exam_attempt_id', $attempt->id)->first();
    expect($result)->not->toBeNull()
        ->and((float) $result->final_score)->toBeGreaterThan(0)
        ->and($result->total_answered)->toBe(1);
});

test('attempt yang kedaluwarsa saat resume/start tetap menghasilkan ExamResult', function () {
    $attempt = $this->mulaiAction->execute($this->schedule, $this->student);
    $attempt->update(['started_at' => Carbon::now()->subMinutes(90)]);

    expect(fn () => $this->mulaiAction->execute($this->schedule->fresh(), $this->student))
        ->toThrow(InvalidArgumentException::class, 'Waktu pengerjaan ujian telah habis');

    expect(ExamResult::where('exam_attempt_id', $attempt->id)->exists())->toBeTrue();
});

test('siswa tidak dapat menyelesaikan attempt yang diblokir lewat jalur web', function () {
    $this->actingAs($this->studentUser);

    $attempt = $this->mulaiAction->execute($this->schedule, $this->student);
    $sessionToken = $attempt->session_token;
    $attempt->update(['status' => 'blocked']);

    $this->post(route('cbt.finish', ['attemptId' => $attempt->id]), [
        'session_token' => $sessionToken,
    ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect($attempt->fresh()->status)->toBe('blocked')
        ->and(ExamResult::where('exam_attempt_id', $attempt->id)->exists())->toBeFalse();
});

test('siswa tidak dapat submit attempt yang diblokir lewat API', function () {
    $plainToken = $this->studentUser->generateApiToken();

    $attempt = $this->mulaiAction->execute($this->schedule, $this->student);
    $sessionToken = $attempt->session_token;
    $attempt->update(['status' => 'blocked']);

    $this->postJson(route('cbt.api.submit'), [
        'attempt_id' => $attempt->id,
        'session_token' => $sessionToken,
    ], ['Authorization' => 'Bearer '.$plainToken])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect($attempt->fresh()->status)->toBe('blocked')
        ->and(ExamResult::where('exam_attempt_id', $attempt->id)->exists())->toBeFalse();
});

test('pelanggaran pada attempt non-in_progress dicatat audit tetapi tidak mengubah counter', function () {
    $catat = new CatatPelanggaranAction;

    // Attempt selesai: pelanggaran pasca-ujian tidak boleh menodai statistik.
    $selesai = $this->mulaiAction->execute($this->schedule, $this->student);
    $selesai->update(['status' => 'completed', 'completed_at' => Carbon::now()]);

    $hasil = $catat->execute($selesai->fresh(), 'tab_switch');

    expect($hasil['dihitung'])->toBeFalse()
        ->and($hasil['diblokir'])->toBeFalse()
        ->and($selesai->fresh()->violations_count)->toBe(0)
        ->and(ExamActivityLog::where('exam_attempt_id', $selesai->id)->count())->toBe(1);

    // Attempt terkunci: counter tidak boleh naik tanpa batas oleh spam klien.
    $terkunci = $this->mulaiAction->execute(
        ExamSchedule::create([
            'question_bank_id' => $this->bank->id,
            'title' => 'Ujian Gap Logic 2',
            'start_time' => Carbon::now()->subHour(),
            'end_time' => Carbon::now()->addHours(2),
            'duration_minutes' => 60,
            'status' => 'active',
        ]),
        Student::create([
            'nis' => '9002',
            'participant_number' => 'PESERTA-GAP-02',
            'name' => 'Siswa Kedua',
        ])
    );
    $terkunci->update(['status' => 'blocked', 'violations_count' => 5]);

    $catat->execute($terkunci->fresh(), 'tab_switch');

    expect($terkunci->fresh()->violations_count)->toBe(5)
        ->and($terkunci->fresh()->status)->toBe('blocked');
});

test('halaman ujian siswa yang terkunci dialihkan ke jadwal, bukan merender layar ujian', function () {
    $this->actingAs($this->studentUser);

    $attempt = $this->mulaiAction->execute($this->schedule, $this->student);
    $attempt->update(['status' => 'blocked']);

    $this->get(route('cbt.view_ujian', ['attemptId' => $attempt->id]))
        ->assertRedirect(route('cbt.siswa.jadwal'));
});

test('buka kunci pengawas hanya berlaku untuk attempt yang benar-benar terkunci', function () {
    $bukaKunci = new BukaKunciPesertaAction;

    // Attempt in_progress boleh di-unblock ulang untuk mereset counter — status
    // tidak berubah dan tidak menciptakan state zombie.
    $biasa = $this->mulaiAction->execute($this->schedule, $this->student);
    $biasa->update(['violations_count' => 3]);

    $hasil = $bukaKunci->execute($biasa->fresh(), 'Reset counter', true, null, '127.0.0.1');

    expect($hasil->status)->toBe('in_progress')
        ->and($hasil->violations_count)->toBe(0);

    // Attempt not_started juga ditolak — tidak boleh jadi in_progress tanpa started_at.
    $belum = $this->mulaiAction->execute(
        ExamSchedule::create([
            'question_bank_id' => $this->bank->id,
            'title' => 'Ujian Gap Logic 3',
            'start_time' => Carbon::now()->subHour(),
            'end_time' => Carbon::now()->addHours(2),
            'duration_minutes' => 60,
            'status' => 'active',
        ]),
        Student::create([
            'nis' => '9003',
            'participant_number' => 'PESERTA-GAP-03',
            'name' => 'Siswa Ketiga',
        ])
    );
    $belum->update(['status' => 'not_started', 'started_at' => null]);

    expect(fn () => $bukaKunci->execute($belum->fresh(), 'uji', false, null, '127.0.0.1'))
        ->toThrow(InvalidArgumentException::class, 'terkunci');

    // Attempt blocked normal: dibuka kembali ke in_progress dengan audit.
    $terkunci = $this->mulaiAction->execute(
        ExamSchedule::create([
            'question_bank_id' => $this->bank->id,
            'title' => 'Ujian Gap Logic 4',
            'start_time' => Carbon::now()->subHour(),
            'end_time' => Carbon::now()->addHours(2),
            'duration_minutes' => 60,
            'status' => 'active',
        ]),
        Student::create([
            'nis' => '9004',
            'participant_number' => 'PESERTA-GAP-04',
            'name' => 'Siswa Keempat',
        ])
    );
    $terkunci->update(['status' => 'blocked']);

    $dibuka = $bukaKunci->execute($terkunci->fresh(), 'Diverifikasi pengawas', true, null, '127.0.0.1');

    expect($dibuka->status)->toBe('in_progress')
        ->and($dibuka->violations_count)->toBe(0)
        ->and(ExamProctorAction::where('exam_attempt_id', $terkunci->id)->where('action_type', 'unblock')->exists())->toBeTrue();
});
