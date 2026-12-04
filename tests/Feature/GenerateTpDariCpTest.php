<?php

use App\Models\AiGenerationLog;
use App\Models\Subject;
use App\Models\User;
use App\Services\GeminiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Generator TP dari CP 046: prompt dipisah system+user, hasil dinormalisasi,
 * linter lokal memberi peringatan, dan setiap panggilan tercatat di
 * ai_generation_logs untuk audit.
 */
beforeEach(function () {
    config(['ai.gemini.api_key' => 'test-gemini-key']);

    $this->admin = User::create([
        'name' => 'Admin TP',
        'username' => 'admintp',
        'email' => 'admintp@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->mapel = Subject::create(['code' => 'IPA', 'name' => 'IPA']);
});

function palsukanGemini(array $hasil): void
{
    app()->instance(GeminiClient::class, new class($hasil) extends GeminiClient
    {
        public string $systemTerakhir = '';

        public function __construct(private array $hasil) {}

        public function kirimJson(string $apiKey, string $prompt, int $maxOutputTokens = 1024, ?string $systemInstruction = null): array
        {
            $this->systemTerakhir = (string) $systemInstruction;
            $this->lastModel = 'gemini-test';
            $this->lastUsage = ['promptTokenCount' => 10, 'candidatesTokenCount' => 20, 'totalTokenCount' => 30];

            return $this->hasil;
        }
    });
}

test('generate TP mengembalikan item ternormalisasi lengkap dengan peringatan linter', function () {
    palsukanGemini([
        'items' => [
            [
                'kode' => '10.1',
                'elemen_cp' => 'Sistem Organ',
                'tujuan' => 'Memahami konsep osmosis pada sel.',
                'level_kognitif' => 'C2',
                'materi_pokok' => 'osmosis',
                'kriteria_ketercapaian' => 'Siswa menjelaskan osmosis',
            ],
            [
                'kode' => '10.2',
                'elemen_cp' => 'Sistem Organ',
                'tujuan' => 'Menganalisis faktor yang memengaruhi laju osmosis.',
                'level_kognitif' => 'C4',
                'materi_pokok' => 'faktor osmosis',
                'kriteria_ketercapaian' => '',
            ],
        ],
        'cakupan_cp' => 'Elemen Sistem Organ tercakup; Energi belum.',
        'catatan' => '',
    ]);

    $res = $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'jumlah' => 5,
    ]);

    $res->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('cakupan_cp', 'Elemen Sistem Organ tercakup; Energi belum.')
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.kode', '10.1')
        ->assertJsonPath('data.1.level_kognitif', 'C4');

    // Item pertama memakai "Memahami" → linter menandainya.
    $peringatan = collect($res->json('data.0.peringatan'));
    expect($peringatan->contains(fn ($w) => str_contains($w, 'memahami')))->toBeTrue()
        ->and($res->json('data.1.peringatan'))->toBe([]);
});

test('setiap generate tercatat di ai_generation_logs dengan prompt, model, dan token', function () {
    palsukanGemini([
        'items' => [['tujuan' => 'Menganalisis pola data cuaca.', 'level_kognitif' => 'C4']],
    ]);

    $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'fase' => 'F',
        'jumlah' => 3,
    ])->assertOk();

    $log = AiGenerationLog::latest('id')->first();

    expect($log)->not->toBeNull()
        ->and($log->fitur)->toBe('generate_tp')
        ->and($log->user_id)->toBe($this->admin->id)
        ->and($log->model)->toBe('gemini-test')
        ->and($log->total_tokens)->toBe(30)
        ->and(mb_strtoupper($log->system_instruction))->toContain('KAIDAH PENULISAN TP')
        ->and($log->prompt)->toContain('<capaian_pembelajaran>')
        ->and($log->response)->toContain('Menganalisis pola data cuaca');
});

test('system prompt melarang AI menambah kompetensi di luar CP', function () {
    palsukanGemini(['items' => [['tujuan' => 'Membaca puisi rakyat.']]]);

    $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'cp' => 'Peserta didik menganalisis struktur teks eksplanasi.',
    ])->assertOk();

    $log = AiGenerationLog::latest('id')->first();
    expect($log->system_instruction)->toContain('Jangan menambah kompetensi')
        ->and($log->prompt)->toContain('Peserta didik menganalisis struktur teks eksplanasi');
});

test('regenerate satu TP memakai instruksi guru dan kaidah CP yang sama', function () {
    palsukanGemini([
        'items' => [[
            'kode' => '10.1',
            'elemen_cp' => 'Sistem Organ',
            'tujuan' => 'Mengidentifikasi organel sel dan fungsinya.',
            'level_kognitif' => 'C2',
            'materi_pokok' => 'organel sel',
            'kriteria_ketercapaian' => '',
        ]],
    ]);

    $res = $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.regenerate_tp'), [
        'tujuan' => 'Memahami organel sel.',
        'instruksi' => 'naikkan ke C3 dan pakai KKO terukur',
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'cp' => 'Peserta didik menganalisis struktur sel.',
    ]);

    $res->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.tujuan', 'Mengidentifikasi organel sel dan fungsinya.');

    $log = AiGenerationLog::where('fitur', 'regenerate_tp')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->prompt)->toContain('naikkan ke C3')
        ->and($log->prompt)->toContain('Memahami organel sel.');
});

test('generate TP membawa bagian_cp_terkait untuk panel cakupan', function () {
    palsukanGemini([
        'items' => [[
            'kode' => '10.1',
            'elemen_cp' => 'Sistem Organ',
            'tujuan' => 'Mengidentifikasi organel sel dan fungsinya.',
            'level_kognitif' => 'C2',
            'materi_pokok' => 'organel sel',
            'kriteria_ketercapaian' => '',
            'bagian_cp_terkait' => 'struktur dan fungsi organel',
        ]],
    ]);

    $res = $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'cp' => 'Peserta didik menganalisis struktur sel.',
        'jumlah' => 1,
    ]);

    $res->assertOk()
        ->assertJsonPath('data.0.bagian_cp_terkait', 'struktur dan fungsi organel');
});
