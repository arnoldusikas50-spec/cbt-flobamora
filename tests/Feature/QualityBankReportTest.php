<?php

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Bank Report',
        'username' => 'admin_bank_report',
        'email' => 'admin_bank_report@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guru = User::create([
        'name' => 'Guru Bank Report',
        'username' => 'guru_bank_report',
        'email' => 'guru_bank_report@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-RPT-01',
        'name' => 'Bank Laporan Naratif',
        'total_questions' => 0,
        'total_displayed' => 0,
        'is_active' => true,
    ]);
});

function soalBankReport(QuestionBank $bank, array $attr = []): Question
{
    return Question::create(array_merge([
        'question_bank_id' => $bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => '<p>Soal unik '.uniqid().'</p>',
        'options' => ['A' => 'Satu', 'B' => 'Dua'],
        'answer_key' => 'A',
        'weight' => 1.0,
        'tampilkan' => true,
    ], $attr));
}

function fakeGeminiNarasi(): void
{
    Http::fake([
        '*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => "Laporan kualitas bank:\n\nParagraf satu.\n\nParagraf dua.\n\nParagraf tiga.\n\nKesimpulan."]]],
            ]],
        ]),
    ]);
}

test('bank report menghasilkan narasi AI beserta statistik bank', function () {
    config(['ai.gemini.api_key' => 'kunci-uji']);
    fakeGeminiNarasi();

    soalBankReport($this->bank, [
        'number' => 1,
        'bloom_level' => 'C3',
        'facility_index' => 0.55,
        'discrimination_index' => 0.35,
        'point_biserial' => 0.4,
        'competency_target' => 'Menghitung pecahan',
    ]);
    soalBankReport($this->bank, [
        'number' => 2,
        'question_type' => 'esai',
        'content' => '<p>Soal uraian unik</p>',
        'options' => null,
        'answer_key' => 'Uraian',
    ]);
    // Duplikat internal: konten identik dengan butir lain.
    soalBankReport($this->bank, [
        'number' => 3,
        'content' => '<p>Soal kembar persis</p>',
        'options' => ['A' => 'Ya', 'B' => 'Tidak'],
    ]);
    soalBankReport($this->bank, [
        'number' => 4,
        'content' => '<p>Soal kembar persis</p>',
        'options' => ['A' => 'Ya', 'B' => 'Tidak'],
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.quality.bank_report'), ['bank_id' => $this->bank->id])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.bank_code', 'BANK-RPT-01')
        ->assertJsonPath('data.stats.total', 4)
        ->assertJsonPath('data.stats.per_jenis.pg', 3)
        ->assertJsonPath('data.stats.per_jenis.esai', 1)
        ->assertJsonPath('data.stats.bloom.C3', 1)
        ->assertJsonPath('data.stats.terkalibrasi', 1)
        ->assertJsonPath('data.stats.butir_lemah', 0)
        ->assertJsonPath('data.stats.duplikat_internal', 1)
        ->assertJsonPath('data.stats.ber_indikator', 1);

    expect($this->bank->fresh()->questions()->count())->toBe(4);
});

test('bank report menolak bank_id kosong dan bank yang tidak ada', function () {
    config(['ai.gemini.api_key' => 'kunci-uji']);
    fakeGeminiNarasi();

    $this->actingAs($this->admin)
        ->postJson(route('cbt.quality.bank_report'), [])
        ->assertStatus(422);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.quality.bank_report'), ['bank_id' => 9999])
        ->assertStatus(404);
});

test('bank report gagal sopan bila AI tidak tersedia', function () {
    config(['ai.gemini.api_key' => '']);

    soalBankReport($this->bank);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.quality.bank_report'), ['bank_id' => $this->bank->id])
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'AI tidak tersedia atau gagal. Periksa kunci Gemini.');
});

test('bank report hanya untuk admin dan panitia', function () {
    config(['ai.gemini.api_key' => 'kunci-uji']);
    fakeGeminiNarasi();
    soalBankReport($this->bank);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.quality.bank_report'), ['bank_id' => $this->bank->id])
        ->assertForbidden();
});
