<?php

use App\Enums\QuestionType;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * pgkk (PG Kompleks Benar/Salah per pernyataan) adalah subtipe jenis 2 di CI4. Port
 * Laravel sebelumnya tidak punya satu jalur pun yang menulis tipe ini, jadi alurnya
 * diuji sekaligus: editor menulis kunci peta → layar ujian menawarkan pernyataannya →
 * penilai memberi kredit per baris → layar tinjauan menampilkan kunci di sisi baris
 * yang sama.
 */
beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin pgkk',
        'username' => 'adminpgkk',
        'email' => 'adminpgkk@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-PGKK-01',
        'name' => 'IPA Benar Salah',
        'level' => '10',
        'options_count' => 5,
        'total_questions' => 0,
        'is_active' => true,
    ]);

    $this->studentUser = User::create([
        'name' => 'Siswa pgkk',
        'username' => '7101',
        'email' => 'pgkk@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '7101',
        'participant_number' => 'PES-PGKK-01',
        'name' => 'Siswa pgkk',
    ]);
});

function buatButirPgkk(QuestionBank $bank): Question
{
    return Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::TRUE_FALSE_MATRIX,
        'number' => 1,
        'content' => '<p>Tandai benar atau salah tiap pernyataan.</p>',
        'options' => [
            'A' => 'Air mendidih pada 100 C di tekanan normal',
            'B' => 'Batuap adalah wujud cair air',
            'C' => 'Panas jenis air lebih besar dari besi',
        ],
        'answer_key' => ['A' => 'B', 'B' => 'S', 'C' => 'B'],
    ]);
}

function attemptPgkk(ExamSchedule $schedule, Student $student, Question $question): ExamAttempt
{
    return ExamAttempt::create([
        'exam_schedule_id' => $schedule->id,
        'student_id' => $student->id,
        'allocated_duration_minutes' => 90,
        'question_order_seed' => [$question->id],
        'status' => 'in_progress',
        'started_at' => Carbon::now()->subMinutes(5),
    ]);
}

function buatJadwal(QuestionBank $bank): ExamSchedule
{
    // Jadwal aktif mengunci bank soal dari editor, jadi sesi hanya dibuat oleh tes
    // yang benar-benar mengerjakan ujian.
    return ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ujian IPA',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 90,
        'status' => 'active',
        'show_results' => true,
        'randomize_options' => false,
    ]);
}

/* ── Authoring ─────────────────────────────────────────────────────────────── */

test('editor menulis butir jenis 2 subtipe pgkk sebagai tipe pgkk dengan kunci per huruf', function () {
    $response = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 1,
            'jenis' => 2,
            'subtipe_pg2' => 'pgkk',
            'soal' => '<p>SOAL-PGKK</p>',
            'options' => ['A' => 'PERNYATAAN-A', 'B' => 'PERNYATAAN-B', 'C' => '', 'D' => '', 'E' => ''],
            'jawaban_pgkk' => ['A' => 'B', 'B' => 'salah'],
            'kesulitan' => 2,
            'bloom' => 'C3',
            'bobot' => 1,
        ]);

    $response->assertOk()
        ->assertJsonPath('status', true)
        ->assertJsonPath('question.type', 2)
        // Bentuk kunci pgkk adalah peta; response jadi cache editor, jadi hurufnya
        // tidak boleh hilang seperti kunci multikunci.
        ->assertJsonPath('question.subtipe', 'pgkk')
        ->assertJsonPath('question.answer_key', ['A' => 'B', 'B' => 'S']);

    $tersimpan = Question::where('question_bank_id', $this->bank->id)->first();

    expect($tersimpan->question_type)->toBe(QuestionType::TRUE_FALSE_MATRIX)
        ->and($tersimpan->answer_key)->toBe(['A' => 'B', 'B' => 'S'])
        ->and($tersimpan->pernyataanBenarSalah())->toHaveCount(2);
});

test('pernyataan yang belum ditandai ditolak server beserta hurufnya', function () {
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 1,
            'jenis' => 2,
            'subtipe_pg2' => 'pgkk',
            'soal' => '<p>SOAL-PGKK</p>',
            'options' => ['A' => 'P1', 'B' => 'P2', 'C' => 'P3', 'D' => '', 'E' => ''],
            'jawaban_pgkk' => ['A' => 'B'],
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Tandai Benar atau Salah pada setiap pernyataan: B, C.');
});

test('butir benar/salah dengan satu pernyataan ditolak', function () {
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 1,
            'jenis' => 2,
            'subtipe_pg2' => 'pgkk',
            'soal' => '<p>SOAL-PGKK</p>',
            'options' => ['A' => 'P1', 'B' => '', 'C' => '', 'D' => '', 'E' => ''],
            'jawaban_pgkk' => ['A' => 'B'],
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Soal Benar/Salah minimal memiliki 2 pernyataan yang terisi.');
});

test('pgkk memakai kuota PG Kompleks pada kartu soal, bukan kuota pilihan ganda', function () {
    expect(Kartusoal::quotaKey('pgkk'))->toBe('pgk')
        ->and(Kartusoal::quotaKey('pgk'))->toBe('pgk');
});

/* ── Delivery ──────────────────────────────────────────────────────────────── */

test('layar ujian mengirim pernyataan beserta jawaban tersimpan tanpa kunci', function () {
    $question = buatButirPgkk($this->bank);
    $attempt = attemptPgkk(buatJadwal($this->bank), $this->student, $question);

    $data = $this->actingAs($this->studentUser)
        ->getJson(route('cbt.question', ['attemptId' => $attempt->id, 'questionId' => $question->id]))
        ->assertOk()
        ->json('data');

    expect($data['type'])->toBe('pgkk')
        ->and($data['options'])->toBeNull()
        ->and($data['pgkk'])->not->toBeNull()
        ->and($data['pgkk']['total'])->toBe(3)
        ->and(collect($data['pgkk']['pernyataan'])->pluck('kode')->all())->toBe(['A', 'B', 'C'])
        ->and(collect($data['pgkk']['pernyataan'])->pluck('teks')->all())->toBe([
            'Air mendidih pada 100 C di tekanan normal',
            'Batuap adalah wujud cair air',
            'Panas jenis air lebih besar dari besi',
        ])
        ->and($data['pgkk']['terpilih'])->toBe([])
        // Kunci 'B'/'S' hanya beda huruf dengan kunci multikunci, jadi pastikan
        // tidak ada satu pun bentuk kunci yang ikut terkirim (PRD 9.3).
        ->and($data['pgkk'])->not->toHaveKey('kunci')
        ->and(json_encode($data['pgkk']['pernyataan'][0]))->not->toMatch('/"answer_key"/');
});

test('jawaban siswa tersimpan sebagai peta huruf dan dimuat kembali utuh', function () {
    $question = buatButirPgkk($this->bank);
    $attempt = attemptPgkk(buatJadwal($this->bank), $this->student, $question);

    $this->actingAs($this->studentUser)->postJson(route('cbt.save_answer'), [
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer' => ['A' => 'B', 'B' => 'S'],
    ])->assertOk();

    $tersimpan = ExamAnswer::where('exam_attempt_id', $attempt->id)->first();

    expect($tersimpan->answer)->toBe(['A' => 'B', 'B' => 'S'])
        ->and((float) $tersimpan->score)->toBe(0.6667)
        ->and($tersimpan->is_correct)->toBeFalse();

    $terpilih = $this->actingAs($this->studentUser)
        ->getJson(route('cbt.question', ['attemptId' => $attempt->id, 'questionId' => $question->id]))
        ->assertOk()
        ->json('data.pgkk.terpilih');

    expect($terpilih)->toBe(['A' => 'B', 'B' => 'S']);
});

test('seluruh pernyataan benar memberi nilai penuh dan huruf tak dikenal diabaikan', function () {
    $question = buatButirPgkk($this->bank);
    $attempt = attemptPgkk(buatJadwal($this->bank), $this->student, $question);

    $this->actingAs($this->studentUser)->postJson(route('cbt.save_answer'), [
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer' => ['A' => 'benar', 'B' => 'salah', 'C' => 'B', 'Z' => 'S'],
    ])->assertOk();

    $tersimpan = ExamAnswer::where('exam_attempt_id', $attempt->id)->first();

    expect((float) $tersimpan->score)->toBe(1.0)->and($tersimpan->is_correct)->toBeTrue();
});

test('layar ujian merender cabang benar/salah, bukan opsi tunggal maupun textarea', function () {
    $question = buatButirPgkk($this->bank);
    $attempt = attemptPgkk(buatJadwal($this->bank), $this->student, $question);

    $this->actingAs($this->studentUser)
        ->get(route('cbt.view_ujian', ['attemptId' => $attempt->id]))
        ->assertOk()
        ->assertSee('currentQuestion.pgkk', false)
        ->assertSee('pilihPgkk', false)
        ->assertSee('pernyataan ditandai');
});

test('editor memuat butir pgkk dengan bentuk dan kunci yang benar', function () {
    $question = buatButirPgkk($this->bank);

    $html = $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $this->bank->id, 'no' => 1, 'tab' => 2]))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('"subtipe":"pgkk"')
        ->and($html)->toContain('bentukPg2')
        ->and($html)->toContain('selectedBs');
});

/* ── Generator AI ──────────────────────────────────────────────────────────── */

test('butir AI bentuk pgkk disimpan sebagai pgkk dengan kunci peta huruf', function () {
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_ai_generated'), [
            'bank_id' => $this->bank->id,
            'tipe_soal' => 2,
            'subtipe_pg2' => 'pgkk',
            'nomor_soal' => 0,
            'replace_active' => 0,
            'generated' => json_encode([[
                'soal' => '<p>AI PGKK</p>',
                'opsi' => ['a' => 'P1', 'b' => 'P2', 'c' => '', 'd' => '', 'e' => ''],
                'jawaban' => ['a' => 'B', 'b' => 'salah', 'c' => 'B'],
            ]]),
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    $tersimpan = Question::where('question_bank_id', $this->bank->id)->first();

    expect($tersimpan->question_type)->toBe(QuestionType::TRUE_FALSE_MATRIX)
        ->and($tersimpan->options)->toBe(['A' => 'P1', 'B' => 'P2', 'C' => '', 'D' => '', 'E' => ''])
        // Huruf tanpa teks pernyataan tidak boleh ikut jadi kunci: siswa tidak pernah
        // ditawari barisnya, jadi ia akan selalu terhitung salah.
        ->and($tersimpan->answer_key)->toBe(['A' => 'B', 'B' => 'S']);
});

test('butir AI jenis 2 tanpa subtipe tetap dinilai sebagai multikunci', function () {
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_ai_generated'), [
            'bank_id' => $this->bank->id,
            'tipe_soal' => 2,
            'nomor_soal' => 0,
            'replace_active' => 0,
            'generated' => json_encode([[
                'soal' => '<p>AI PGK</p>',
                'opsi' => ['a' => 'P1', 'b' => 'P2', 'c' => 'P3', 'd' => '', 'e' => ''],
                'jawaban' => ['a', 'c'],
            ]]),
        ])
        ->assertOk();

    expect(Question::where('question_bank_id', $this->bank->id)->first()->question_type)
        ->toBe(QuestionType::MULTIPLE_CHOICE);
});

/* ── Tinjauan ──────────────────────────────────────────────────────────────── */
test('layar penilaian melihat kunci pada baris pernyataan yang tepat', function () {
    $question = buatButirPgkk($this->bank);
    $attempt = attemptPgkk(buatJadwal($this->bank), $this->student, $question);

    $this->actingAs($this->studentUser)->postJson(route('cbt.save_answer'), [
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer' => ['A' => 'S', 'B' => 'S'],
    ])->assertOk();

    $item = $this->actingAs($this->admin)
        ->getJson(route('cbt.grades.student_answers', $attempt->id))
        ->assertOk()
        ->json('answers.0');

    expect($item['options'])->toBeNull()
        ->and($item['menjodohkan'])->toBeNull()
        ->and($item['pgkk']['total'])->toBe(3)
        ->and($item['pgkk']['total_benar'])->toBe(1)
        ->and($item['pgkk']['pernyataan'])->toBe([
            ['kode' => 'A', 'teks' => 'Air mendidih pada 100 C di tekanan normal', 'dinilai' => 'S', 'kunci' => 'B', 'benar' => false],
            ['kode' => 'B', 'teks' => 'Batuap adalah wujud cair air', 'dinilai' => 'S', 'kunci' => 'S', 'benar' => true],
            ['kode' => 'C', 'teks' => 'Panas jenis air lebih besar dari besi', 'dinilai' => null, 'kunci' => 'B', 'benar' => false],
        ]);
});

test('halaman koreksi punya tabel benar/salah per pernyataan', function () {
    $jadwal = buatJadwal($this->bank);
    $soal = buatButirPgkk($this->bank);
    $attempt = attemptPgkk($jadwal, $this->student, $soal);

    // Tabel benar/salah dibangun dari jawaban tersimpan dan kuncinya ditinjau
    // per pernyataan, jadi jawaban disimpan lebih dulu.
    $this->actingAs($this->studentUser)->postJson(route('cbt.save_answer'), [
        'attempt_id' => $attempt->id,
        'question_id' => $soal->id,
        'answer' => ['A' => 'B', 'B' => 'S'],
    ])->assertOk();

    $html = $this->actingAs($this->admin)
        ->get(route('cbt.admin.nilai.koreksi', ['id' => $jadwal->id, 'attempt' => $attempt->id]))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Benar / Salah per Pernyataan')
        ->and($html)->toContain('Air mendidih pada 100 C')
        ->and($html)->toContain('pernyataan benar');
});

test('daftar butir bank soal tidak menukar nilai Benar dengan huruf opsi B', function () {
    buatButirPgkk($this->bank);

    $html = $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.detail', ['id' => $this->bank->id]))
        ->assertOk()
        ->getContent();

    // 'B' sebagai kunci berarti "Benar"; ia tidak boleh membuat opsi B berkelas
    // option-correct seperti kunci multikunci.
    expect(substr_count($html, '<li class="option-correct">'))->toBe(0);
});

test('bank over-plan tetap bisa menyunting butir pgkk yang sudah ada, tapi penambahan baru tetap ditolak', function () {
    // Bank 26 nyata: rencana Kartu Soal hanya 5 butir kompleks, tetapi bank sudah
    // berisi 10 — kuota hanya boleh menahan PENAMBAHAN, bukan menyunting yang ada.
    $guru = User::create([
        'name' => 'Guru pgkk',
        'username' => 'gurupgkk',
        'email' => 'gurupgkk@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $teacher = Teacher::create([
        'user_id' => $guru->id,
        'nip' => '199001019999',
        'name' => 'Guru pgkk',
        'email' => 'gurupgkk@sekolah.sch.id',
    ]);

    $bank = QuestionBank::create([
        'code' => 'BANK-PGKK-OVER',
        'name' => 'Bank Over Plan',
        'level' => '10',
        'options_count' => 5,
        'total_questions' => 0,
        'teacher_id' => $teacher->id,
        'is_active' => true,
    ]);

    // Tiga butir pgk/pgkk lebih banyak daripada rencana (2 item → kuota pgk = 2).
    $pgk1 = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::MULTIPLE_CHOICE,
        'number' => 1,
        'content' => '<p>PGK 1</p>',
        'options' => ['A' => 'a', 'B' => 'b'],
        'answer_key' => ['A'],
    ]);
    $pgk2 = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::MULTIPLE_CHOICE,
        'number' => 2,
        'content' => '<p>PGK 2</p>',
        'options' => ['A' => 'a', 'B' => 'b'],
        'answer_key' => ['B'],
    ]);
    $pgkk = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::TRUE_FALSE_MATRIX,
        'number' => 3,
        'content' => '<p>PGKK ada</p>',
        'options' => ['A' => 'P1', 'B' => 'P2'],
        'answer_key' => ['A' => 'B', 'B' => 'S'],
    ]);

    $kartu = Kartusoal::create([
        'judul' => 'Kisi-Kisi PGK',
        'created_by' => $guru->id,
        'updated_by' => $guru->id,
        'status' => 'approved',
        'teacher_id' => $teacher->id,
    ]);
    foreach ([$pgk1, $pgk2] as $i => $soal) {
        KartusoalItem::create([
            'kartu_soal_id' => $kartu->id,
            'bank_id' => $bank->id,
            'soal_id' => $soal->id,
            'question_type' => 'pgk',
            'nomor' => $i + 1,
        ]);
    }
    $bank->update(['kartu_soal_id' => $kartu->id]);

    $payload = [
        'bank_id' => $bank->id,
        'nomor_soal' => 3,
        'jenis' => 2,
        'subtipe_pg2' => 'pgkk',
        'soal' => '<p>PGKK disunting</p>',
        'options' => ['A' => 'P1', 'B' => 'P2', 'C' => '', 'D' => '', 'E' => ''],
        'jawaban_pgkk' => ['A' => 'B', 'B' => 'B'],
    ];

    // Sunting butir pgkk yang sudah ada: jumlah terisi tidak berubah → lolos.
    $this->actingAs($guru)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), $payload)
        ->assertOk()
        ->assertJsonPath('question.subtipe', 'pgkk');

    // Tambah butir pgkk baru: kuota pgk memang penuh → tetap ditolak.
    $payloadBaru = array_merge($payload, [
        'nomor_soal' => 4,
        'soal' => '<p>PGKK baru berbeda</p>',
        'options' => ['A' => 'PX', 'B' => 'PY', 'C' => '', 'D' => '', 'E' => ''],
    ]);
    $this->actingAs($guru)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), $payloadBaru)
        ->assertStatus(422)
        ->assertJsonPath('message', 'Kuota soal jenis ini sudah penuh sesuai Kartu Soal (rencana: 2, terisi: 3).');
});

test('memindahkan bentuk pgk ke pgkk dan kembali pada nomor yang sama mengonversi kunci dengan benar', function () {
    $bank = $this->bank;

    // Mulai dari pgkk lalu ubah jadi pgk pada nomor yang sama.
    buatButirPgkk($bank);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 1,
            'jenis' => 2,
            'subtipe_pg2' => 'pgk',
            'soal' => '<p>Tandai benar atau salah tiap pernyataan.</p>',
            'options' => ['A' => 'P1', 'B' => 'P2', 'C' => 'P3', 'D' => '', 'E' => ''],
            'jawaban_benar_pg2' => ['A', 'C'],
        ])
        ->assertOk()
        ->assertJsonPath('question.subtipe', 'pgk')
        ->assertJsonPath('question.answer_key', ['A', 'C']);

    $q = Question::where('question_bank_id', $bank->id)->where('number', 1)->first();
    expect($q->question_type)->toBe(QuestionType::MULTIPLE_CHOICE)
        ->and($q->answer_key)->toBe(['A', 'C']);

    // Kembali ke pgkk: kunci multikunci tidak lagi relevan, pgkk menuntut peta B/S.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 1,
            'jenis' => 2,
            'subtipe_pg2' => 'pgkk',
            'soal' => '<p>Tandai benar atau salah tiap pernyataan.</p>',
            'options' => ['A' => 'P1', 'B' => 'P2', 'C' => 'P3', 'D' => '', 'E' => ''],
            'jawaban_pgkk' => ['A' => 'B', 'B' => 'S', 'C' => 'B'],
        ])
        ->assertOk()
        ->assertJsonPath('question.subtipe', 'pgkk')
        ->assertJsonPath('question.answer_key', ['A' => 'B', 'B' => 'S', 'C' => 'B']);

    $q->refresh();
    expect($q->question_type)->toBe(QuestionType::TRUE_FALSE_MATRIX)
        ->and($q->answer_key)->toBe(['A' => 'B', 'B' => 'S', 'C' => 'B']);
});
