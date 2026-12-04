<?php

use App\Actions\Exam\MulaiUjianAction;
use App\Actions\Exam\SelesaiUjianAction;
use App\Actions\Exam\SimpanJawabanAction;
use App\Enums\QuestionType;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use App\Services\AiGradingService;
use App\Services\RemedialService;
use App\Services\ScoringRecalculator;
use App\Services\ScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Integritas nilai: jawaban hanya untuk butir tugas attempt, dan penyebut nilai
 * selalu jumlah butir attempt di SEMUA jalur penilaian.
 *
 * CI4 berpatokan pada daftar butir (`CbtModel::hitungNilai` memakai soalList
 * bank bertanda tampil sebagai base of truth), jadi baris jawaban liar tidak
 * pernah ikut berjumlah. Port ini memperkenalkan seed per attempt tetapi hanya
 * menegakkannya di jalur BACA butir; jalur TULIS dan tiga jalur agregasi masih
 * menerima/menjumlahkan id butir mana pun.
 */
beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Integritas',
        'username' => 'adm_integritas',
        'email' => 'adm_integritas@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->siswaUser = User::create([
        'name' => 'Siswa Integritas',
        'username' => '7101',
        'email' => 'siswa.integritas@test.local',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->siswaUser->id,
        'nis' => '7101',
        'participant_number' => 'PES-INT-01',
        'name' => 'Siswa Integritas',
    ]);

    $this->plainToken = $this->siswaUser->generateApiToken();
    $this->tokenHeader = ['Authorization' => 'Bearer '.$this->plainToken];

    $this->bank = QuestionBank::create([
        'code' => 'INT-01',
        'name' => 'Bank Integritas',
        'total_questions' => 5,
        'total_displayed' => 4,
        'is_active' => true,
    ]);

    $pg = fn (int $nomor, string $kunci, bool $tampil = true) => Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => $nomor,
        'content' => "<p>Butir nomor {$nomor}</p>",
        'options' => ['A' => 'Alpha', 'B' => 'Beta'],
        'answer_key' => $kunci,
        'tampilkan' => $tampil,
    ]);

    $this->q1 = $pg(1, 'A');
    $this->q2 = $pg(2, 'B');
    $this->q3 = $pg(3, 'A');
    // Butir cadangan: tidak pernah dikirim ke ujian (tampilkan = 0).
    $this->qCadang = $pg(4, 'A', false);

    $this->qEsai = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::ESSAY,
        'number' => 5,
        'content' => '<p>Jelaskan gaya gesek.</p>',
        'tampilkan' => true,
    ]);

    $this->jadwal = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Integritas',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
        'require_token' => false,
        'kkm' => 75.00,
        'remedial_max_attempts' => 2,
        'show_results' => true,
        'randomize_options' => false,
    ]);

    // Seed = 4 butir tampil; qCadang tidak ikut.
    $this->attempt = (new MulaiUjianAction)->execute($this->jadwal, $this->student);
    $this->seedIds = collect($this->attempt->question_order_seed)->map(fn ($id) => (int) $id)->all();
});

function simpanJawabanIntegritas(ExamAttempt $attempt, int $questionId, mixed $answer): void
{
    (new SimpanJawabanAction(new ScoringService))->execute($attempt, $questionId, $answer);
}

function bukaRemedialIntegritas(ExamAttempt $attempt): ExamAttempt
{
    $attempt->update([
        'status' => 'completed',
        'completed_at' => Carbon::now(),
        'remedial_started_at' => Carbon::now()->subMinute(),
        'remedial_ended_at' => null,
        'remedial_attempts' => 1,
    ]);

    return $attempt->fresh();
}

it('menolak simpan jawaban untuk butir di luar set ujian lewat jalur web', function () {
    $this->actingAs($this->siswaUser)
        ->postJson(route('cbt.save_answer'), [
            'attempt_id' => $this->attempt->id,
            'question_id' => $this->qCadang->id,
            'answer' => 'A',
            'session_token' => $this->attempt->session_token,
        ])
        ->assertStatus(422)
        ->assertJson(['success' => false, 'message' => 'Butir soal ini bukan bagian ujian Anda.']);

    expect(ExamAnswer::where('exam_attempt_id', $this->attempt->id)->count())->toBe(0);
});

it('menolak simpan jawaban butir di luar set lewat API klien eksternal', function () {
    $this->postJson(route('cbt.api.save_jawaban'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->qCadang->id,
        'answer' => 'A',
        'session_token' => $this->attempt->session_token,
    ], $this->tokenHeader)
        ->assertStatus(403)
        ->assertJson(['success' => false, 'message' => 'Butir soal ini bukan bagian ujian Anda.']);

    expect(ExamAnswer::where('exam_attempt_id', $this->attempt->id)->count())->toBe(0);
});

it('menolak simpan jawaban remedial untuk butir yang tidak diujikan', function () {
    $attempt = bukaRemedialIntegritas($this->attempt);

    $this->actingAs($this->siswaUser)
        ->postJson(route('cbt.remedial.save_answer'), [
            'attempt_id' => $attempt->id,
            'question_id' => $this->qCadang->id,
            'answer' => 'A',
            'session_token' => $attempt->session_token,
        ])
        ->assertStatus(422)
        ->assertJson(['success' => false, 'message' => 'Butir soal ini bukan bagian ujian Anda.']);

    expect(ExamAnswer::where('exam_attempt_id', $attempt->id)->count())->toBe(0);
});

it('tetap menyimpan jawaban untuk butir yang memang ditugaskan', function () {
    $this->actingAs($this->siswaUser)
        ->postJson(route('cbt.save_answer'), [
            'attempt_id' => $this->attempt->id,
            'question_id' => $this->q1->id,
            'answer' => 'A',
            'session_token' => $this->attempt->session_token,
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(ExamAnswer::where('exam_attempt_id', $this->attempt->id)->count())->toBe(1);
});

it('tidak memasukkan baris jawaban yatim ke dalam nilai saat submit', function () {
    // Baris yatim: sisa migrasi data lama atau POST yang lolos sebelum penjaga ini ada.
    simpanJawabanIntegritas($this->attempt, $this->q1->id, 'A');
    simpanJawabanIntegritas($this->attempt, $this->q2->id, 'B');

    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->qCadang->id,
        'answer' => ['A'],
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now(),
    ]);

    $hasil = (new SelesaiUjianAction)->execute($this->attempt->fresh());

    // 2 benar dari 4 butir tugas = 50; baris cadangan tidak ikut berjumlah.
    expect($hasil->total_questions)->toBe(4)
        ->and($hasil->total_answered)->toBe(2)
        ->and($hasil->total_correct)->toBe(2)
        ->and((float) $hasil->final_score)->toBe(50.0);
});

it('memakai jumlah butir attempt sebagai penyebut saat hitung ulang jadwal', function () {
    simpanJawabanIntegritas($this->attempt, $this->q1->id, 'A');
    simpanJawabanIntegritas($this->attempt, $this->q2->id, 'B');
    (new SelesaiUjianAction)->execute($this->attempt->fresh());

    // Butir ketiga dicabut dari ujian SETELAH berjalan: bank kini mengirim 3 butir,
    // attempt ini tetap berpatokan pada 4 butir seed-nya.
    $this->q3->update(['tampilkan' => false]);

    $outcome = app(ScoringRecalculator::class)->recalculateSchedule($this->jadwal->id);

    expect($outcome['skipped'])->toBeFalse()
        ->and($outcome['attempts'])->toBe(1);

    $hasil = ExamResult::where('exam_attempt_id', $this->attempt->id)->first();

    expect($hasil->total_questions)->toBe(4)
        ->and((float) $hasil->final_score)->toBe(50.0);
});

it('mengabaikan jawaban yatim saat hitung ulang jadwal dan penilaian esai AI', function () {
    simpanJawabanIntegritas($this->attempt, $this->q1->id, 'A');

    $essay = ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->qEsai->id,
        'answer' => ['Gaya gesek melawan arah gerak.'],
        'answered_at' => Carbon::now(),
    ]);

    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->qCadang->id,
        'answer' => ['A'],
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now(),
    ]);

    (new SelesaiUjianAction)->execute($this->attempt->fresh());

    // Guru menyetujui saran AI 100 untuk esai → agregat berjalan lewat AiGradingService.
    app(AiGradingService::class)->acceptAiGrade($essay, 100.0, $this->admin->id);

    $hasil = ExamResult::where('exam_attempt_id', $this->attempt->id)->first();

    // (1 butir PG benar + esai 1.0) / 4 butir tugas = 50, bukan 2/5 bank = 40.
    expect($hasil->total_questions)->toBe(4)
        ->and((float) $hasil->final_score)->toBe(50.0)
        ->and($hasil->total_answered)->toBe(2)
        ->and($hasil->total_correct)->toBe(2);
});

it('hanya menampilkan butir tugas attempt pada daftar remedial', function () {
    $attempt = bukaRemedialIntegritas($this->attempt);

    $this->actingAs($this->siswaUser)
        ->postJson(route('cbt.remedial.questions'), [
            'attempt_id' => $attempt->id,
            'session_token' => $attempt->session_token,
        ])
        ->assertOk()
        ->assertJsonPath('data.total', 4);

    $ids = collect($this->postJson(route('cbt.remedial.questions'), [
        'attempt_id' => $attempt->id,
        'session_token' => $attempt->session_token,
    ])->json('data.questions'))
        ->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->sort()
        ->values()
        ->all();

    $harap = collect($this->seedIds)->sort()->values()->all();

    expect($ids)->toBe($harap)
        ->and($ids)->not->toContain($this->qCadang->id);
});

it('memakai penyebut attempt saat remedial menghitung ulang nilai', function () {
    simpanJawabanIntegritas($this->attempt, $this->q1->id, 'A');
    (new SelesaiUjianAction)->execute($this->attempt->fresh());

    $attempt = bukaRemedialIntegritas($this->attempt->fresh());

    // Butir cadangan dan butir ke-3 tidak tampil lagi: penyebut tetap seed attempt.
    $this->q3->update(['tampilkan' => false]);
    $this->q2->update(['tampilkan' => false]);

    $this->actingAs($this->siswaUser)
        ->postJson(route('cbt.remedial.save_answer'), [
            'attempt_id' => $attempt->id,
            'question_id' => $this->q2->id,
            'answer' => 'B',
            'session_token' => $attempt->session_token,
        ])
        ->assertOk();

    $this->actingAs($this->siswaUser)
        ->postJson(route('cbt.remedial.finish'), [
            'attempt_id' => $attempt->id,
            'session_token' => $attempt->session_token,
        ])
        ->assertOk();

    $hasil = ExamResult::where('exam_attempt_id', $attempt->id)->first();

    expect($hasil->total_questions)->toBe(4)
        ->and((float) $hasil->final_score)->toBe(50.0);
});

it('menyekor ulang jawaban bentuk scalar maupun array tanpa menjatuhkan nilainya', function () {
    // Bentuk yang sama masuk lewat tiga jalur berbeda: API klien mengirim 'A',
    // SimpanJawabanAction pernah membungkusnya jadi ['A'], dan baris migrasi lama
    // sudah tersimpan sebagai array. Ketiganya harus tetap bernilai 1 saat nilai
    // dihitung ulang — kalau tidak, rekap guru menghapus nilai yang sudah didapat.
    $this->postJson(route('cbt.api.save_jawaban'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->q1->id,
        'answer' => 'A',
        'session_token' => $this->attempt->session_token,
    ], $this->tokenHeader)->assertOk();

    simpanJawabanIntegritas($this->attempt->fresh(), $this->q2->id, 'B');

    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->q3->id,
        'answer' => ['A'],
        'answered_at' => Carbon::now(),
    ]);

    (new SelesaiUjianAction)->execute($this->attempt->fresh());

    // Submit hanya menjumlahkan skor yang sudah tersimpan; saat ini baru jawaban
    // jalur web yang menyekor langsung, sedangkan jawaban API dan baris migrasi
    // dievaluasi antrean scoring — nilainya baru lengkap setelah hitung ulang.
    expect((float) ExamResult::where('exam_attempt_id', $this->attempt->id)->value('final_score'))->toBe(25.0);

    $outcome = app(ScoringRecalculator::class)->recalculateSchedule($this->jadwal->id);

    $hasil = ExamResult::where('exam_attempt_id', $this->attempt->id)->first();

    expect($outcome['attempts'])->toBe(1)
        ->and($hasil->total_correct)->toBe(3)
        ->and((float) $hasil->final_score)->toBe(75.0);
});

it('memecah rekap PG dan esai pada lingkup butir yang sama dengan nilai akhir', function () {
    simpanJawabanIntegritas($this->attempt, $this->q1->id, 'A');

    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->qEsai->id,
        'answer' => ['Gaya gesek melawan arah gerak.'],
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now(),
    ]);

    // Baris yatim PG (skor penuh) — yang membuat kolom PG + Esai melampaui Nilai Akhir.
    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->qCadang->id,
        'answer' => ['A'],
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now(),
    ]);

    $hasil = (new SelesaiUjianAction)->execute($this->attempt->fresh());

    $results = $this->actingAs($this->admin)
        ->get(route('cbt.admin.nilai', ['schedule_id' => $this->jadwal->id]))
        ->assertOk()
        ->viewData('results');

    $breakdown = collect($results->items())->firstWhere('id', $hasil->id)->breakdown;

    // 1 PG + 1 esai dari 4 butir = 25 + 25, dan kedua angka itu harus menjumlah
    // persis ke Nilai Akhir (50), bukan 50 + 25 = 75 seperti sebelumnya.
    expect($breakdown['multiple_choice_score'])->toBe(25.0)
        ->and($breakdown['essay_score'])->toBe(25.0)
        ->and($breakdown['multiple_choice_score'] + $breakdown['essay_score'])
        ->toBe((float) $hasil->final_score);
});

it('tidak menghitung baris yatim sebagai jawaban benar di layar kelayakan remedial', function () {
    simpanJawabanIntegritas($this->attempt, $this->q1->id, 'A');
    (new SelesaiUjianAction)->execute($this->attempt->fresh());

    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->qCadang->id,
        'answer' => ['A'],
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now(),
    ]);

    $info = app(RemedialService::class)->check($this->jadwal, $this->attempt->fresh());

    expect($info['total_soal'])->toBe(4)
        ->and($info['jumlah_benar'])->toBe(1)
        ->and($info['jumlah_salah'])->toBe(3);
});

it('tidak menyertakan baris di luar butir tugas pada layar tinjauan guru', function () {
    simpanJawabanIntegritas($this->attempt, $this->q1->id, 'A');

    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->qCadang->id,
        'answer' => ['A'],
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now(),
    ]);

    (new SelesaiUjianAction)->execute($this->attempt->fresh());

    $jawaban = $this->actingAs($this->admin)
        ->getJson(route('cbt.grades.student_answers', $this->attempt->id))
        ->assertOk()
        ->json('answers');

    // Lingkup tinjauan = lingkup nilai: guru tidak menilai baris yang tidak berjumlah,
    // dan jawaban PG tersimpan apa adanya (scalar, bukan ['A']).
    expect(collect($jawaban)->pluck('question_id')->map(fn ($id) => (int) $id)->all())->toBe([$this->q1->id])
        ->and($jawaban[0]['student_answer'])->toBe('A');
});

it('ikut menulis penyebut attempt saat guru mengoreksi esai tanpa baris hasil', function () {
    $essay = ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->qEsai->id,
        'answer' => ['Gaya gesek melawan arah gerak.'],
        'answered_at' => Carbon::now(),
    ]);

    $this->attempt->update(['status' => 'completed', 'completed_at' => Carbon::now()]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.grades.koreksi_esai', $essay->id), ['score' => 80])
        ->assertOk();

    $hasil = ExamResult::where('exam_attempt_id', $this->attempt->id)->first();

    // Baris hasil dibuat oleh koreksi ini: tanpa total_questions, rekap nilai
    // kehilangan penyebutnya (max(1, (int) null) = 1).
    expect($hasil->total_questions)->toBe(4)
        ->and($hasil->total_answered)->toBe(1)
        ->and((float) $hasil->final_score)->toBe(20.0);
});
