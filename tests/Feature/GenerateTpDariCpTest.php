<?php

use App\Exceptions\GeminiMaxTokensException;
use App\Models\AiGenerationLog;
use App\Models\CapaianPembelajaran;
use App\Models\Subject;
use App\Models\User;
use App\Services\GeminiClient;
use Illuminate\Support\Facades\Http;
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
                'bagian_cp_terkait' => 'faktor yang memengaruhi laju osmosis',
            ],
        ],
        'cakupan_cp' => 'Elemen Sistem Organ tercakup; Energi belum.',
        'catatan' => '',
    ]);

    $res = $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'cp' => 'Peserta didik menganalisis sistem organ dan fungsinya.',
        'jumlah' => 5,
    ]);

    $res->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('cakupan_cp', 'Elemen Sistem Organ tercakup; Energi belum.')
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.kode', '10.1')
        ->assertJsonPath('data.1.level_kognitif', 'C4');

    // Item pertama memakai "Memahami" → linter menandainya.
    // Item pertama juga tidak punya bagian_cp_terkait → peringatan ketertelusuran CP 046.
    $peringatan = collect($res->json('data.0.peringatan'));
    expect($peringatan->contains(fn ($w) => str_contains($w, 'memahami')))->toBeTrue()
        ->and($peringatan->contains(fn ($w) => str_contains($w, 'ditelusuri ke CP 046')))->toBeTrue();

    // Item kedua punya bagian_cp_terkait dan KKO terukur → hanya peringatan kosong.
    expect($res->json('data.1.peringatan'))->toBe([]);
});

test('setiap generate tercatat di ai_generation_logs dengan prompt, model, dan token', function () {
    palsukanGemini([
        'items' => [['tujuan' => 'Menganalisis pola data cuaca.', 'level_kognitif' => 'C4']],
    ]);

    $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'fase' => 'F',
        'cp' => 'Peserta didik menganalisis data cuaca.',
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

test('jumlah TP tidak dibatasi dan tanpa angka AI bebas menentukan sendiri', function () {
    palsukanGemini([
        'items' => [['tujuan' => 'Menganalisis pola data cuaca.', 'level_kognitif' => 'C4']],
    ]);

    // Lebih dari sepuluh TP tetap diterima: tidak ada batas atas jumlah TP.
    $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'cp' => 'Peserta didik menganalisis pola data cuaca.',
        'jumlah' => 25,
    ])->assertOk()->assertJsonPath('success', true);

    // Tanpa angka: AI yang menentukan berapa TP yang dibutuhkan, guru memilih yang disimpan.
    $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'cp' => 'Peserta didik menganalisis pola data cuaca.',
    ])->assertOk()->assertJsonPath('success', true);

    $log = AiGenerationLog::latest('id')->first();

    expect($log->prompt)->toContain('tentukan sendiri')
        ->and($log->prompt)->toContain('jangan membatasi jumlahnya')
        ->and($log->prompt)->not->toContain('Jumlah TP yang diinginkan');
});

/* ------------------------------------------------------------------
 | finishReason MAX_TOKENS
 ------------------------------------------------------------------ */

function tpTerpotong(): array
{
    return [
        'candidates' => [
            [
                'content' => [
                    'parts' => [
                        ['text' => '{"items":[{"kode":"E.1","tujuan":"Menganalisis'],
                    ],
                ],
                'finishReason' => 'MAX_TOKENS',
            ],
        ],
    ];
}

function tpBalasan(array $payload): array
{
    return [
        'candidates' => [
            [
                'content' => [
                    'parts' => [
                        ['text' => json_encode($payload, JSON_UNESCAPED_UNICODE)],
                    ],
                ],
                'finishReason' => 'STOP',
            ],
        ],
    ];
}

test('finishReason MAX_TOKENS dilempar sebagai GeminiMaxTokensException tanpa diulang', function () {
    config(['ai.gemini.max_retries' => 3]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(tpTerpotong()),
    ]);

    $client = app(GeminiClient::class);

    expect(fn () => $client->kirimJson('kunci-uji', 'prompt', 8192, 'sistem'))
        ->toThrow(GeminiMaxTokensException::class);

    // Permintaan yang sama akan terpotong di titik yang sama — tidak diulang.
    Http::assertSentCount(1);
    expect($client->lastFinishReason)->toBe('MAX_TOKENS');
});

test('MAX_TOKENS memecah CP per elemen lalu TP digabung dengan kode unik', function () {
    config(['ai.gemini.max_retries' => 1]);

    $cp = "- [CP-E1] Elemen Membaca dan Memirsa: Peserta didik memahami teks eksposisi analitis yang dibaca.\n"
        .'- [CP-E2] Elemen Menulis: Peserta didik menyusun teks eksposisi analitis tentang isu lokal.';

    // Kode kedua sengaja sama agar penggabungan wajib menomori ulang.
    $elemenSatu = [
        'items' => [[
            'kode' => 'E.1',
            'elemen_cp' => 'Membaca dan Memirsa',
            'tujuan' => 'Mengidentifikasi fungsi sosial teks eksposisi analitis',
            'level_kognitif' => 'C1',
            'materi_pokok' => 'teks eksposisi analitis',
            'kriteria_ketercapaian' => '',
            'bagian_cp_terkait' => 'teks eksposisi analitis',
        ]],
        'cakupan_cp' => 'Elemen Membaca dan Memirsa tercakup',
        'catatan' => '',
    ];

    $elemenDua = [
        'items' => [[
            'kode' => 'E.1',
            'elemen_cp' => 'Menulis',
            'tujuan' => 'Menyusun teks eksposisi analitis tentang isu lokal',
            'level_kognitif' => 'C6',
            'materi_pokok' => 'isu lokal',
            'kriteria_ketercapaian' => '',
            'bagian_cp_terkait' => 'isu lokal',
        ]],
        'cakupan_cp' => 'Elemen Menulis tercakup',
        'catatan' => '',
    ];

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(tpTerpotong())
            ->push(tpBalasan($elemenSatu))
            ->push(tpBalasan($elemenDua)),
    ]);

    $res = $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'cp' => $cp,
    ]);

    $res->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('terpotong', true)
        ->assertJsonPath('pecah_elemen', 2)
        ->assertJsonCount(2, 'data');

    expect($res->json('catatan'))->toContain('per elemen CP')
        ->and($res->json('cakupan_cp'))->toContain('Elemen Membaca dan Memirsa tercakup')
        ->and($res->json('cakupan_cp'))->toContain('Elemen Menulis tercakup')
        ->and(array_unique(array_column($res->json('data'), 'kode')))->toHaveCount(2);

    // Satu panggilan terpotong + dua panggilan per elemen.
    Http::assertSentCount(3);
});

test('MAX_TOKENS tanpa elemen yang bisa dipecah memberi pesan yang jelas', function () {
    config(['ai.gemini.max_retries' => 1]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(tpTerpotong()),
    ]);

    $tolak = $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'cp' => 'Peserta didik mampu memahami teks eksposisi analitis yang dibaca pada berbagai konteks.',
    ]);

    $tolak->assertStatus(422);

    expect($tolak->json('message'))
        ->toContain('MAX_TOKENS')
        ->toContain('Elemen CP');
});

test('MAX_TOKENS memecah CP maksimal 5 elemen per klik', function () {
    config(['ai.gemini.max_retries' => 1]);

    // Tujuh elemen: lima diproses pada klik ini, dua menunggu generate berikutnya.
    $cp = collect(range(1, 7))
        ->map(fn (int $i): string => "- [CP-E{$i}] Elemen Bagian {$i}: Peserta didik memahami teks eksposisi analitis bagian {$i} pada konteks lokal.")
        ->implode("\n");

    $satuElemen = [
        'items' => [[
            'kode' => 'E.1',
            'elemen_cp' => 'Membaca dan Memirsa',
            'tujuan' => 'Mengidentifikasi fungsi sosial teks eksposisi analitis',
            'level_kognitif' => 'C1',
            'materi_pokok' => 'teks eksposisi analitis',
            'kriteria_ketercapaian' => '',
            'bagian_cp_terkait' => 'teks eksposisi analitis',
        ]],
        'cakupan_cp' => 'Elemen tercakup',
        'catatan' => '',
    ];

    $urutan = Http::sequence()->push(tpTerpotong());
    foreach (range(1, 5) as $abaikan) {
        $urutan->push(tpBalasan($satuElemen));
    }

    Http::fake(['generativelanguage.googleapis.com/*' => $urutan]);

    $res = $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'cp' => $cp,
    ]);

    $res->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('terpotong', true)
        ->assertJsonPath('pecah_elemen', 5)
        ->assertJsonCount(5, 'data');

    expect($res->json('catatan'))
        ->toContain('batas 5 bagian per klik')
        ->toContain('2 elemen belum diproses')
        ->toContain('[CP-E6] Elemen Bagian 6')
        ->toContain('[CP-E7] Elemen Bagian 7')
        ->toContain('memproses bagian yang sama lagi')
        ->toContain('Master CP');

    // Satu panggilan terpotong + lima panggilan per elemen; sisa elemen tidak diminta.
    Http::assertSentCount(6);
});

test('generate TP memakai Master CP sesuai kelas yang dipilih', function () {
    palsukanGemini([
        'items' => [['tujuan' => 'Menganalisis struktur sel.', 'level_kognitif' => 'C4']],
    ]);

    CapaianPembelajaran::create(['kode' => 'CP-10', 'deskripsi' => 'CP KHUSUS KELAS SEPULUH', 'mapel_id' => $this->mapel->id, 'fase' => 'E', 'tingkat' => '10', 'is_active' => true]);
    CapaianPembelajaran::create(['kode' => 'CP-11', 'deskripsi' => 'CP KHUSUS KELAS SEBELAS', 'mapel_id' => $this->mapel->id, 'fase' => 'F', 'tingkat' => '11', 'is_active' => true]);
    CapaianPembelajaran::create(['kode' => 'CP-FE', 'deskripsi' => 'CP UMUM FASE E', 'mapel_id' => $this->mapel->id, 'fase' => 'E', 'is_active' => true]);
    CapaianPembelajaran::create(['kode' => 'CP-LAMA', 'deskripsi' => 'CP LAMA FASE E', 'mapel_id' => $this->mapel->id, 'tingkat' => 'E', 'is_active' => true]);

    $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
    ])->assertOk();

    $prompt = AiGenerationLog::latest('id')->first()->prompt;
    expect($prompt)->toContain('CP KHUSUS KELAS SEPULUH')
        ->toContain('CP UMUM FASE E')
        ->toContain('CP LAMA FASE E')
        ->not->toContain('CP KHUSUS KELAS SEBELAS');
});

test('regenerate TP menolak bila tidak ada sumber CP', function () {
    $res = $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.regenerate_tp'), [
        'tujuan' => 'Memahami organel sel.',
        'instruksi' => 'naikkan ke C3',
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
    ]);

    $res->assertStatus(422)->assertJsonPath('success', false);
    expect($res->json('message'))->toContain('Tidak ada sumber CP');
});
