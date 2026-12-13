<?php

use App\Models\AiGenerationLog;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/** Bungkus data JSON seperti respons Gemini. */
function aiGeminiResponse(array $data)
{
    return Http::response([
        'candidates' => [[
            'content' => ['parts' => [['text' => json_encode($data)]]],
        ]],
    ]);
}

/**
 * Uji runtime controller hasil pecahan QuestionBankController: impor Word dan AI.
 * Test ini memastikan kelas, impor, dan helper benar-benar dapat dijalankan.
 */
beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Runtime',
        'username' => 'adm_runtime',
        'email' => 'adm_runtime@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-RT-01',
        'name' => 'Bank Runtime',
        'level' => '10',
    ]);

    $this->actingAs($this->admin);
});

test('halaman impor Word dapat dibuka', function () {
    $this->get(route('cbt.question_banks.questions.import', $this->bank->id))
        ->assertOk()
        ->assertSee('Bank Runtime');
});

test('impor soal Word menyimpan butir PG', function () {
    $res = $this->postJson(route('cbt.question_banks.questions.import_store', $this->bank->id), [
        'id_bank' => $this->bank->id,
        'soal' => [
            1 => [
                1 => [
                    'soal' => '<p>Ibu kota Indonesia?</p>',
                    'opsi' => ['A' => 'Jakarta', 'B' => 'Bandung', 'C' => 'Surabaya', 'D' => 'Medan', 'E' => 'Bogor'],
                    'kunci' => ['A'],
                ],
            ],
        ],
    ]);

    $res->assertOk()->assertJson(['success' => true]);

    $q = Question::where('question_bank_id', $this->bank->id)->first();
    expect($q)->not->toBeNull()
        ->and($q->content)->toContain('Ibu kota Indonesia')
        ->and($q->answer_key)->toBe('A');
});

test('impor menjodohkan membangun opsi dan kunci matriks', function () {
    $res = $this->postJson(route('cbt.question_banks.questions.import_store', $this->bank->id), [
        'id_bank' => $this->bank->id,
        'soal' => [
            3 => [
                1 => [
                    'soal' => '<p>Jodohkan</p>',
                    'baris' => ['A' => 'A1', 'B' => 'A2'],
                    'kolom' => ['X' => 'B1', 'Y' => 'B2', 'Z' => 'B3'],
                    'kunci' => ['A' => 'X', 'B' => 'Y'],
                ],
            ],
        ],
    ]);

    $res->assertOk()->assertJson(['success' => true]);
    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(1);
});

test('generate AI memakai fallback tanpa kunci API', function () {
    config(['ai.gemini.api_key' => '']);

    $res = $this->postJson(route('cbt.question_banks.generate_ai'), [
        'bank_id' => $this->bank->id,
        'topic' => 'Ekosistem',
        'tipe_soal' => 1,
        'jumlah_soal' => 2,
    ]);

    $res->assertOk()
        ->assertJson(['success' => true])
        ->assertJsonPath('fallback', true);

    expect($res->json('preview'))->toBeArray()->not->toBeEmpty();
});

test('generate AI memakai respons Gemini saat kunci tersedia', function () {
    config(['ai.gemini.api_key' => 'kunci-uji']);

    Http::fake([
        '*' => aiGeminiResponse([
            'items' => [[
                'soal' => 'Apa itu simbiosis?',
                'opsi_a' => 'Hubungan dua makhluk hidup',
                'opsi_b' => 'Satu makhluk hidup',
                'opsi_c' => 'Tanpa hubungan',
                'opsi_d' => 'Hanya tumbuhan',
                'opsi_e' => 'Hanya hewan',
                'jawaban' => 'A',
            ]],
        ]),
    ]);

    $res = $this->postJson(route('cbt.question_banks.generate_ai'), [
        'bank_id' => $this->bank->id,
        'topic' => 'Simbiosis',
        'tipe_soal' => 1,
        'jumlah_soal' => 1,
    ]);

    $res->assertOk()->assertJson(['success' => true]);
    expect($res->json('preview'))->toBeArray()->not->toBeEmpty();

    $log = AiGenerationLog::where('fitur', 'bank_soal_generate')->latest('id')->firstOrFail();
    expect($log->status)->toBe('ok')
        ->and($log->item_count)->toBe(1)
        ->and($log->model)->not->toBeEmpty();
});

test('generate AI tanpa kunci tetap tercatat sebagai fallback beserta jumlah butir', function () {
    config(['ai.gemini.api_key' => '']);

    $this->postJson(route('cbt.question_banks.generate_ai'), [
        'bank_id' => $this->bank->id,
        'topic' => 'Ekosistem',
        'tipe_soal' => 1,
        'jumlah_soal' => 2,
    ])->assertOk()->assertJsonPath('fallback', true);

    $log = AiGenerationLog::where('fitur', 'bank_soal_generate')->latest('id')->firstOrFail();
    expect($log->status)->toBe('fallback')
        ->and($log->item_count)->toBe(2)
        ->and($log->prompt)->toContain('Ekosistem')
        ->and($log->response)->not->toBeNull();
});

test('simpan hasil AI menambah butir ke bank', function () {
    $res = $this->postJson(route('cbt.question_banks.save_ai_generated'), [
        'bank_id' => $this->bank->id,
        'tipe_soal' => 1,
        'generated' => [[
            'soal' => 'Hasil AI?',
            'opsi_a' => 'A1',
            'opsi_b' => 'B1',
            'opsi_c' => 'C1',
            'opsi_d' => 'D1',
            'opsi_e' => 'E1',
            'jawaban' => 'B',
        ]],
    ]);

    $res->assertOk()->assertJson(['success' => true]);
    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(1);
});

test('simpan hasil AI menolak TP di luar lingkup bank', function () {
    $res = $this->postJson(route('cbt.question_banks.save_ai_generated'), [
        'bank_id' => $this->bank->id,
        'tipe_soal' => 1,
        'tujuan_pembelajaran_id' => 999999,
        'generated' => [[
            'soal' => 'Hasil AI?',
            'opsi_a' => 'A1',
            'opsi_b' => 'B1',
            'opsi_c' => 'C1',
            'opsi_d' => 'D1',
            'opsi_e' => 'E1',
            'jawaban' => 'B',
        ]],
    ]);

    $res->assertStatus(422)->assertJsonPath('success', false);
    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(0);
});

test('generate AI membuang butir yang kuncinya menunjuk opsi kosong', function () {
    config(['ai.gemini.api_key' => 'kunci-uji']);

    Http::fake([
        '*' => aiGeminiResponse([
            'items' => [
                [
                    'soal' => 'Butir sah?',
                    'opsi_a' => 'Ya',
                    'opsi_b' => 'Tidak',
                    'opsi_c' => 'Mungkin',
                    'opsi_d' => 'Ragu',
                    'opsi_e' => 'Lain',
                    'jawaban' => 'B',
                ],
                [
                    'soal' => 'Butir dengan kunci kosong?',
                    'opsi_a' => 'Ya',
                    'opsi_b' => '',
                    'opsi_c' => '',
                    'opsi_d' => '',
                    'opsi_e' => '',
                    'jawaban' => 'B',
                ],
            ],
        ]),
    ]);

    $res = $this->postJson(route('cbt.question_banks.generate_ai'), [
        'bank_id' => $this->bank->id,
        'topic' => 'Simbiosis',
        'tipe_soal' => 1,
        'jumlah_soal' => 2,
    ]);

    $res->assertOk()->assertJsonPath('fallback', false);
    expect($res->json('preview'))->toHaveCount(1)
        ->and($res->json('preview.0.jawaban'))->toBe('b');
});

test('simpan hasil AI menolak kunci PG di luar opsi yang terisi', function () {
    $res = $this->postJson(route('cbt.question_banks.save_ai_generated'), [
        'bank_id' => $this->bank->id,
        'tipe_soal' => 1,
        'generated' => [[
            'soal' => 'Kunci menunjuk opsi kosong?',
            'opsi_a' => 'A1',
            'opsi_b' => 'B1',
            'opsi_c' => 'C1',
            'opsi_d' => 'D1',
            'opsi_e' => '',
            'jawaban' => 'E',
        ]],
    ]);

    $res->assertStatus(422)->assertJsonPath('success', false);
    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(0);
});

test('simpan hasil AI menolak PGK yang kuncinya kurang dari dua opsi terisi', function () {
    $res = $this->postJson(route('cbt.question_banks.save_ai_generated'), [
        'bank_id' => $this->bank->id,
        'tipe_soal' => 2,
        'generated' => [[
            'soal' => 'Pilih dua jawaban benar?',
            'opsi' => ['a' => 'A1', 'b' => '', 'c' => 'C1', 'd' => '', 'e' => ''],
            'jawaban' => ['a', 'b'],
        ]],
    ]);

    $res->assertStatus(422)->assertJsonPath('success', false);
    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(0);
});

test('simpan hasil AI hanya menyimpan butir yang lolos cek kualitas', function () {
    $res = $this->postJson(route('cbt.question_banks.save_ai_generated'), [
        'bank_id' => $this->bank->id,
        'tipe_soal' => 1,
        'generated' => [
            [
                'soal' => 'Hasil AI yang baik?',
                'opsi_a' => 'Pilihan pertama',
                'opsi_b' => 'Pilihan kedua',
                'opsi_c' => 'Pilihan kedua',
                'opsi_d' => 'Pilihan keempat',
                'opsi_e' => 'Pilihan kelima',
                'jawaban' => 'B',
            ],
            [
                'soal' => 'Hasil AI yang baik?',
                'opsi_a' => 'Jawaban satu',
                'opsi_b' => 'Jawaban dua',
                'opsi_c' => 'Jawaban tiga',
                'opsi_d' => 'Jawaban empat',
                'opsi_e' => 'Jawaban lima',
                'jawaban' => 'A',
            ],
            [
                'soal' => 'HASIL AI yang baik?',
                'opsi_a' => 'Jawaban satu',
                'opsi_b' => 'Jawaban dua',
                'opsi_c' => 'Jawaban tiga',
                'opsi_d' => 'Jawaban empat',
                'opsi_e' => 'Jawaban lima',
                'jawaban' => 'A',
            ],
        ],
    ]);

    $res->assertOk()->assertJsonPath('success', true);
    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(1)
        ->and($res->json('message'))->toContain('2 butir dilewati')
        ->and($res->json('message'))->toContain('opsi duplikat')
        ->and($res->json('message'))->toContain('soal sama dengan butir yang sudah ada');
});

test('simpan hasil AI menolak bila semua butir duplikat dengan bank yang ada', function () {
    Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => \App\Enums\QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => '<p>Apa ibu kota negara Indonesia?</p>',
        'options' => ['A' => 'Jakarta', 'B' => 'Bandung', 'C' => 'Surabaya', 'D' => 'Medan', 'E' => 'Bogor'],
        'answer_key' => 'A',
        'weight' => 1.0,
    ]);

    $res = $this->postJson(route('cbt.question_banks.save_ai_generated'), [
        'bank_id' => $this->bank->id,
        'tipe_soal' => 1,
        'generated' => [[
            'soal' => 'Apa ibu kota negara Indonesia?',
            'opsi_a' => 'Jakarta',
            'opsi_b' => 'Bandung',
            'opsi_c' => 'Surabaya',
            'opsi_d' => 'Medan',
            'opsi_e' => 'Bogor',
            'jawaban' => 'A',
        ]],
    ]);

    $res->assertStatus(422)->assertJsonPath('success', false);
    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(1)
        ->and($res->json('message'))->toContain('soal sama dengan butir yang sudah ada');
});

test('validasi dan parafrase AI memakai respons Gemini', function () {
    $question = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => \App\Enums\QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => '<p>Soal uji</p>',
        'options' => ['A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd', 'E' => 'e'],
        'answer_key' => 'A',
        'weight' => 1.0,
    ]);

    config(['ai.gemini.api_key' => 'kunci-uji']);

    Http::fake([
        '*' => aiGeminiResponse([
            'skor' => 80,
            'ambiguitas' => 'jelas',
            'kesesuaian_tp' => 'sesuai',
            'level_kognitif' => 'C2',
            'distraktor' => 'baik',
            'rekomendasi' => ['perbaiki opsi E'],
            'soal' => 'Soal parafrase',
            'opsi_a' => 'a', 'opsi_b' => 'b', 'opsi_c' => 'c', 'opsi_d' => 'd', 'opsi_e' => 'e',
            'jawaban' => 'A',
        ]),
    ]);

    $this->postJson(route('cbt.question_banks.validate_question'), ['question_id' => $question->id])
        ->assertOk()
        ->assertJson(['success' => true]);

    $this->postJson(route('cbt.question_banks.paraphrase_question'), ['question_id' => $question->id])
        ->assertOk()
        ->assertJson(['success' => true]);
});
