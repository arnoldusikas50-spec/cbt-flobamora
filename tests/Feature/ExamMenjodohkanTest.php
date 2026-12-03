<?php

use App\Enums\QuestionType;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Kunci matriks warisan CI4: baris pertama = ['#', nama kolom...], baris berikut =
 * [nama baris, '1'/'0' per kolom]. Butir semacam ini tidak punya options, jadi tanpa
 * cabang tampilan tersendiri siswa tidak bisa menjawabnya sama sekali.
 */
function menjodohkanMatrixKunci(): array
{
    return [
        'model' => '1',
        'type' => 'radio',
        'jawaban' => [
            ['#', 'Jakarta', 'Tokyo', 'Seoul'],
            ['Indonesia', '1', '0', '0'],
            ['Jepang', '0', '1', '0'],
            ['Korea Selatan', '0', '0', '1'],
        ],
    ];
}

beforeEach(function () {
    $this->bank = QuestionBank::create([
        'code' => 'BANK-JOD-01',
        'name' => 'IPS Menjodohkan',
        'level' => '10',
        'is_active' => true,
    ]);

    $this->question = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::MATCHING,
        'number' => 1,
        'content' => '<p>Jodohkan negara dengan ibu kotanya.</p>',
        'answer_key' => menjodohkanMatrixKunci(),
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian IPS',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 90,
        'status' => 'active',
        'show_results' => true,
        'randomize_options' => false,
    ]);

    $this->studentUser = User::create([
        'name' => 'Siswa Jodoh',
        'username' => '7001',
        'email' => 'jodoh@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '7001',
        'participant_number' => 'PES-JOD-01',
        'name' => 'Siswa Jodoh',
    ]);

    $this->admin = User::create([
        'name' => 'Admin Koreksi',
        'username' => 'adminjodoh',
        'email' => 'adminjodoh@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'allocated_duration_minutes' => 90,
        'question_order_seed' => [$this->question->id],
        'status' => 'in_progress',
        'started_at' => Carbon::now()->subMinutes(5),
    ]);
});

function ambilSoal(ExamAttempt $attempt, Question $question): array
{
    $response = test()->actingAs($attempt->student->user)
        ->getJson(route('cbt.question', ['attemptId' => $attempt->id, 'questionId' => $question->id]));

    $response->assertOk();

    return $response->json('data');
}

test('layar ujian menerima baris dan kumpulan pilihan untuk butir bermatriks tanpa options', function () {
    $data = ambilSoal($this->attempt, $this->question);

    expect($data['options'])->toBeNull()
        ->and($data['menjodohkan']['type'])->toBe('radio')
        ->and(collect($data['menjodohkan']['rows'])->map->text->all())->toBe(['Indonesia', 'Jepang', 'Korea Selatan'])
        ->and(collect($data['menjodohkan']['pool'])->map->kode->all())->toBe(['A', 'B', 'C'])
        ->and(collect($data['menjodohkan']['pool'])->map->text->all())->toBe(['Jakarta', 'Tokyo', 'Seoul'])
        ->and($data['menjodohkan']['terpilih'])->toBe([]);
});

test('payload siswa tidak pernah memuat kunci pasangan', function () {
    $data = ambilSoal($this->attempt, $this->question);

    $json = json_encode($data);

    // Bentuk kunci lama (matriks '1'/'0' dan pembungkus jawabannya) tidak ikut terkirim.
    expect(str_contains($json, '"jawaban"'))->toBeFalse()
        ->and(str_contains($json, '"answer_key"'))->toBeFalse()
        ->and($data['menjodohkan'])->not->toHaveKey('kunci')
        // Setiap pasangan kunci tetap ada di kumpulan pilihan (tidak bisa dibedakan
        // dari tampilannya), jadi tidak ada baris yang menyingkap jawaban benar.
        ->and(count($data['menjodohkan']['pool']))->toBe(3)
        ->and(count($data['menjodohkan']['terpilih']))->toBe(0);
});

test('jawaban siswa bentuk CI4 dinilai dan dipetakan kembali ke kode saat dimuat ulang', function () {
    $this->actingAs($this->studentUser)->postJson(route('cbt.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->question->id,
        'answer' => [
            'jawaban' => ['1' => 'Jakarta', '2' => 'Tokyo', '3' => 'Seoul'],
            'model' => '1',
            'type' => 'radio',
        ],
    ])->assertOk();

    $tersimpan = ExamAnswer::where('exam_attempt_id', $this->attempt->id)->first();

    expect((float) $tersimpan->score)->toBe(1.0)->and($tersimpan->is_correct)->toBeTrue();

    // Kode huruf di payload mengikuti urutan tampilan; reload harus mencentang
    // kotak yang sama, bukan kosong melompong.
    $data = ambilSoal($this->attempt, $this->question);

    expect($data['menjodohkan']['terpilih'])
        ->toBe(['1' => ['A'], '2' => ['B'], '3' => ['C']]);
});

test('sebagian baris benar memberi kredit per baris, bukan nol', function () {
    $this->actingAs($this->studentUser)->postJson(route('cbt.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->question->id,
        'answer' => ['jawaban' => ['1' => 'Jakarta', '2' => 'Seoul'], 'type' => 'radio'],
    ])->assertOk();

    $tersimpan = ExamAnswer::where('exam_attempt_id', $this->attempt->id)->first();

    expect(round((float) $tersimpan->score, 4))->toBe(0.3333)->and($tersimpan->is_correct)->toBeFalse();
});

test('kumpulan pilihan diacak secara deterministik bila jadwal mengacak opsi', function () {
    $this->schedule->update(['randomize_options' => true]);

    $pertama = ambilSoal($this->attempt, $this->question)['menjodohkan']['pool'];
    $kedua = ambilSoal($this->attempt, $this->question)['menjodohkan']['pool'];

    expect(collect($kedua)->pluck('text')->all())->toBe(collect($pertama)->pluck('text')->all());

    // Acakan harus benar-benar memindah urutan dibanding urutan kunci.
    expect(collect($pertama)->pluck('text')->all())->not->toBe(['Jakarta', 'Tokyo', 'Seoul']);
});

test('jawaban tersimpan dipetakan ke kode meski urutannya diacak', function () {
    $this->schedule->update(['randomize_options' => true]);

    $this->actingAs($this->studentUser)->postJson(route('cbt.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->question->id,
        'answer' => ['jawaban' => ['1' => 'Jakarta'], 'type' => 'radio'],
    ])->assertOk();

    $pool = ambilSoal($this->attempt, $this->question)['menjodohkan']['pool'];
    $kodeJakarta = collect($pool)->firstWhere('text', 'Jakarta')['kode'];

    expect(ambilSoal($this->attempt, $this->question)['menjodohkan']['terpilih'])->toBe(['1' => [$kodeJakarta]]);
});

test('layar ujian merender cabang menjodohkan, bukan opsi PG kosong', function () {
    $this->actingAs($this->studentUser)
        ->get(route('cbt.view_ujian', ['attemptId' => $this->attempt->id]))
        ->assertOk()
        ->assertSee('currentQuestion.menjodohkan', false)
        ->assertSee('pilihJodoh', false)
        ->assertSee('baris terjawab');
});

test('layar penilaian mendapat pasangan jawaban siswa dan kuncinya, bukan array mentah', function () {
    $this->actingAs($this->studentUser)->postJson(route('cbt.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->question->id,
        'answer' => ['jawaban' => ['1' => 'Jakarta', '2' => 'Seoul'], 'type' => 'radio'],
    ])->assertOk();

    $jawaban = $this->actingAs($this->admin)
        ->getJson(route('cbt.grades.student_answers', $this->attempt->id))
        ->assertOk()
        ->json('answers.0');

    expect($jawaban['menjodohkan']['total'])->toBe(3)
        ->and($jawaban['menjodohkan']['total_benar'])->toBe(1)
        ->and($jawaban['menjodohkan']['rows'][0])->toMatchArray([
            'no' => 1,
            'text' => 'Indonesia',
            'dipilih' => ['Jakarta'],
            'kunci' => ['Jakarta'],
            'benar' => true,
        ])
        ->and($jawaban['menjodohkan']['rows'][1]['benar'])->toBeFalse()
        // Baris tanpa jawaban tetap muncul, dengan kunci yang benar.
        ->and($jawaban['menjodohkan']['rows'][2]['dipilih'])->toBe([])
        ->and($jawaban['menjodohkan']['rows'][2]['kunci'])->toBe(['Seoul']);
});

test('tinjauan esai memakai nama field yang benar sehingga koreksi manual dapat dipakai', function () {
    $esai = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::ESSAY,
        'number' => 2,
        'content' => 'Jelaskan perbedaan peta dan atlas.',
        'answer_key' => ['Perbedaan utama terletak pada fungsinya.'],
        'weight' => 20,
    ]);

    // Jalur tulis jawaban menegakkan seed attempt, jadi esai ini harus benar-benar
    // menjadi bagian dari butir yang diujikan kepada siswa tersebut.
    $this->attempt->update(['question_order_seed' => [$this->question->id, $esai->id]]);

    $this->actingAs($this->studentUser)->postJson(route('cbt.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $esai->id,
        'answer' => 'Peta menunjukkan satu wilayah, atlas kumpulan peta.',
    ])->assertOk();

    $items = $this->actingAs($this->admin)
        ->getJson(route('cbt.grades.student_answers', $this->attempt->id))
        ->assertOk()
        ->json('answers');

    $esaiItem = collect($items)->firstWhere('question_id', $esai->id);

    // Modal koreksi menyaring pada question_type dan membaca answer_id + question_content.
    expect($esaiItem['question_type'])->toBe('esai')
        ->and($esaiItem['answer_id'])->toBeInt()
        ->and($esaiItem['question_content'])->toContain('atlas')
        ->and((float) $esaiItem['question_weight'])->toBe(20.0)
        ->and($esaiItem['menjodohkan'])->toBeNull();
});

test('halaman koreksi merender tabel pasangan menjodohkan per baris', function () {
    // Koreksi jawaban kini punya halaman sendiri; tabel pasangan dibangun dari
    // jawaban yang tersimpan, jadi jawaban disimpan lebih dulu.
    $this->actingAs($this->studentUser)->postJson(route('cbt.save_answer'), [
        'attempt_id' => $this->attempt->id,
        'question_id' => $this->question->id,
        'answer' => ['jawaban' => ['1' => 'Jakarta', '2' => 'Seoul'], 'type' => 'radio'],
    ])->assertOk();

    $html = $this->actingAs($this->admin)
        ->get(route('cbt.admin.nilai.koreksi', ['id' => $this->schedule->id, 'attempt' => $this->attempt->id]))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Menjodohkan')
        ->and($html)->toContain('Indonesia')
        ->and($html)->toContain('Jakarta')
        ->and($html)->toContain('baris benar');
});

test('timer dan tombol daftar soal di header berada dalam scope komponen ujian', function () {
    // Header dirender layout di luar section 'content'. Kalau x-data hanya dipasang
    // pada div konten, x-text timer dan @click palette tidak pernah aktif: siswa
    // melihat 00:00:00 dan tidak bisa membuka daftar soal di layar kecil.
    $html = $this->actingAs($this->studentUser)
        ->get(route('cbt.view_ujian', ['attemptId' => $this->attempt->id]))
        ->assertOk()
        ->getContent();

    $akar = strpos($html, 'x-data="ujianSiswa()"');
    $timer = strpos($html, 'formatTime(remainingSeconds)');
    $palette = strpos($html, 'paletteOpen = true') ?: strpos($html, 'paletteOpen = !paletteOpen');

    expect($akar)->not->toBeFalse()
        ->and($timer)->not->toBeFalse()
        ->and($palette)->not->toBeFalse()
        ->and($timer)->toBeGreaterThan($akar)
        ->and($palette)->toBeGreaterThan($akar);
});
