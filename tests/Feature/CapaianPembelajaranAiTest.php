<?php

use App\Actions\Quality\GenerasiCpAiAction;
use App\Models\AiGenerationLog;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\CpElemen;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\GeminiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['ai.gemini.api_key' => 'test-gemini-key']);

    $this->admin = User::create([
        'name' => 'Admin CP',
        'username' => 'admincp',
        'email' => 'admincp@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guru = User::create([
        'name' => 'Guru Biasa',
        'username' => 'gurucp',
        'email' => 'gurucp@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->mapelUmum = Subject::create([
        'code' => 'MAT',
        'name' => 'Matematika',
        'short_name' => 'MTK',
    ]);

    $this->mapelAgama = Subject::create([
        'code' => 'PAI',
        'name' => 'Pendidikan Agama Islam dan Budi Pekerti',
        'short_name' => 'PAI',
    ]);
});

function mockGeminiCp(array $responsePayload): object
{
    $mock = new class($responsePayload) extends GeminiClient
    {
        public string $lastPrompt = '';

        public string $lastSystem = '';

        public function __construct(private array $payload) {}

        public function kirimJson(string $apiKey, string $prompt, int $maxOutputTokens = 1024, ?string $systemInstruction = null): array
        {
            $this->lastPrompt = $prompt;
            $this->lastSystem = (string) $systemInstruction;
            $this->lastModel = 'gemini-2.5-flash';
            $this->lastUsage = [
                'promptTokenCount' => 120,
                'candidatesTokenCount' => 240,
                'totalTokenCount' => 360,
            ];

            return $this->payload;
        }
    };

    app()->instance(GeminiClient::class, $mock);

    return $mock;
}

test('deteksi mapel agama vs non-agama akurat', function () {
    expect(GenerasiCpAiAction::isMapelAgama($this->mapelUmum))->toBeFalse();
    expect(GenerasiCpAiAction::isMapelAgama($this->mapelAgama))->toBeTrue();

    $ipa = new Subject(['code' => 'IPA', 'name' => 'Ilmu Pengetahuan Alam', 'short_name' => 'IPA']);
    $pkwu = new Subject(['code' => 'PKWU', 'name' => 'Prakarya dan Kewirausahaan', 'short_name' => 'PKWU']);
    $pak = new Subject(['code' => 'PAK', 'name' => 'Pendidikan Agama Kristen', 'short_name' => 'PAK']);
    $fikih = new Subject(['code' => 'FIK', 'name' => 'Fikih', 'short_name' => 'FIK']);

    expect(GenerasiCpAiAction::isMapelAgama($ipa))->toBeFalse()
        ->and(GenerasiCpAiAction::isMapelAgama($pkwu))->toBeFalse()
        ->and(GenerasiCpAiAction::isMapelAgama($pak))->toBeTrue()
        ->and(GenerasiCpAiAction::isMapelAgama($fikih))->toBeTrue();
});

test('simpanCapaian menurunkan fase dan kode dari tingkat ketika fase kosong', function () {
    $res = $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.store'), [
        'mapel_id' => $this->mapelUmum->id,
        'tingkat' => '10',
        'deskripsi' => 'Peserta didik memahami konsep eksponen.',
    ]);

    $res->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.fase', 'E')
        ->assertJsonPath('data.tingkat', '10');

    expect($res->json('data.kode'))->toStartWith('CP-MTK-E-');
});

test('generate AI CP untuk mapel umum mengacu BSKAP 046/H/KR/2025 dan mencatat log', function () {
    $mock = mockGeminiCp([
        'regulasi' => 'Keputusan Kepala BSKAP Nomor 046/H/KR/2025',
        'items' => [
            [
                'elemen_cp' => 'Bilangan',
                'deskripsi' => 'Pada akhir Fase E, peserta didik dapat menggeneralisasi sifat-sifat bilangan berpangkat.',
                'sumber_regulasi' => 'Keputusan Kepala BSKAP Nomor 046/H/KR/2025',
            ],
            [
                'elemen_cp' => 'Aljabar dan Fungsi',
                'deskripsi' => 'Pada akhir Fase E, peserta didik dapat menyelesaikan masalah berkaitan dengan sistem persamaan linear.',
                'sumber_regulasi' => '',
            ],
        ],
        'catatan' => '2 elemen Fase E Matematika',
    ]);

    $res = $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '10',
    ]);

    $res->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('regulasi', GenerasiCpAiAction::REGULASI_BSKAP_046)
        ->assertJsonPath('is_agama', false)
        ->assertJsonPath('total', 2)
        ->assertJsonPath('baru', 2);

    expect($mock->lastSystem)->toContain('046/H/KR/2025')
        ->and($mock->lastPrompt)->toContain('Kelas 10');

    $cps = CapaianPembelajaran::query()->master()->where('mapel_id', $this->mapelUmum->id)->orderBy('kode')->get();
    expect($cps)->toHaveCount(2)
        ->and($cps[0]->fase)->toBe('E')
        ->and($cps[0]->tingkat)->toBe('10')
        ->and($cps[0]->sumber_regulasi)->toBe(GenerasiCpAiAction::REGULASI_BSKAP_046)
        ->and($cps[1]->sumber_regulasi)->toBe(GenerasiCpAiAction::REGULASI_BSKAP_046);

    expect(CpElemen::where('capaian_pembelajaran_id', $cps[0]->id)->where('nama', 'Bilangan')->exists())->toBeTrue();

    $log = AiGenerationLog::latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->fitur)->toBe('generate_cp')
        ->and($log->status)->toBe('success')
        ->and($log->item_count)->toBe(2)
        ->and($log->total_tokens)->toBe(360);
});

test('generate AI CP untuk mapel agama otomatis mengacu BKPDM Nomor 020 Tahun 2026', function () {
    AppSetting::instance()->update(['jenjang' => 'SMP']);

    $mock = mockGeminiCp([
        'items' => [
            [
                'elemen_cp' => "Al-Qur'an dan Hadis",
                'deskripsi' => 'Peserta didik memahami ayat Al-Qur\'an dan hadis tentang perintah berlomba dalam kebaikan.',
                'sumber_regulasi' => 'Regulasi lama',
            ],
            [
                'elemen_cp' => 'Akhlak',
                'deskripsi' => 'Peserta didik membiasakan akhlak mulia dalam kehidupan bermasyarakat.',
            ],
        ],
    ]);

    $res = $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelAgama->id,
        'fase' => 'D',
    ]);

    $res->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('is_agama', true)
        ->assertJsonPath('regulasi', GenerasiCpAiAction::REGULASI_BKPDM_020)
        ->assertJsonPath('total', 2);

    expect($mock->lastSystem)->toContain('020 Tahun 2026')
        ->and($mock->lastPrompt)->toContain('Keputusan Kepala BKPDM Nomor 020 Tahun 2026');

    $cps = CapaianPembelajaran::query()->master()->where('mapel_id', $this->mapelAgama->id)->get();
    expect($cps)->toHaveCount(2);
    foreach ($cps as $cp) {
        expect($cp->sumber_regulasi)->toBe(GenerasiCpAiAction::REGULASI_BKPDM_020)
            ->and($cp->tingkat)->toBeNull()
            ->and($cp->fase)->toBe('D');
    }
});

test('setiap generate menimpa data lama sesuai cakupan kelas dan fase', function () {
    // Siapkan CP awal Kelas 11 dan Kelas 12 pada Fase F, serta Kelas 10 Fase E.
    $cp11Lama = CapaianPembelajaran::create([
        'kode' => 'CP-MTK-F-001',
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'F',
        'tingkat' => '11',
        'elemen_cp' => 'Elemen Lama 11',
        'deskripsi' => 'Deskripsi lama kelas 11.',
    ]);
    $cp12Tetap = CapaianPembelajaran::create([
        'kode' => 'CP-MTK-F-002',
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'F',
        'tingkat' => '12',
        'elemen_cp' => 'Elemen Kelas 12',
        'deskripsi' => 'Deskripsi kelas 12 tidak boleh terhapus.',
    ]);
    $cp10Tetap = CapaianPembelajaran::create([
        'kode' => 'CP-MTK-E-001',
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '10',
        'elemen_cp' => 'Elemen Kelas 10',
        'deskripsi' => 'Deskripsi kelas 10 tidak boleh terhapus.',
    ]);

    // Generate ulang khusus Kelas 11 (Fase F) -> hanya menimpa CP Kelas 11.
    mockGeminiCp([
        'items' => [
            [
                'elemen_cp' => 'Aljabar dan Fungsi Baru',
                'deskripsi' => 'Deskripsi baru kelas 11 sesuai 046/H/KR/2025.',
            ],
        ],
    ]);

    $resKelas = $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'F',
        'tingkat' => '11',
    ]);

    $resKelas->assertOk()
        ->assertJsonPath('dihapus', 1)
        ->assertJsonPath('baru', 1);

    expect(CapaianPembelajaran::find($cp11Lama->id))->toBeNull()
        ->and(CapaianPembelajaran::find($cp12Tetap->id))->not->toBeNull()
        ->and(CapaianPembelajaran::find($cp10Tetap->id))->not->toBeNull();

    // Generate per Fase F (tanpa kelas) -> menimpa seluruh data Fase F (11 dan 12), Fase E tetap aman.
    mockGeminiCp([
        'items' => [
            [
                'elemen_cp' => 'Analisis Data dan Peluang',
                'deskripsi' => 'Deskripsi baru seluruh Fase F.',
            ],
        ],
    ]);

    $resFase = $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'F',
    ]);

    $resFase->assertOk()
        ->assertJsonPath('dihapus', 2)
        ->assertJsonPath('baru', 1);

    expect(CapaianPembelajaran::query()->master()->where('mapel_id', $this->mapelUmum->id)->untukFase('F')->count())->toBe(1)
        ->and(CapaianPembelajaran::find($cp10Tetap->id))->not->toBeNull();
});

test('generate AI memperbarui in-place CP lama yang masih dipakai soal agar referensi tidak putus', function () {
    $teacher = Teacher::create(['user_id' => $this->guru->id, 'nip' => '999', 'name' => 'Guru Soal']);
    $bank = QuestionBank::create([
        'code' => 'BANK-CP',
        'name' => 'Bank CP',
        'subject_id' => $this->mapelUmum->id,
        'teacher_id' => $teacher->id,
    ]);

    $cpDipakai = CapaianPembelajaran::create([
        'kode' => 'CP-MTK-E-001',
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '10',
        'elemen_cp' => 'Bilangan',
        'deskripsi' => 'Deskripsi lama yang sudah dipakai soal.',
    ]);
    $cpBebas = CapaianPembelajaran::create([
        'kode' => 'CP-MTK-E-002',
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '10',
        'elemen_cp' => 'Geometri Lama',
        'deskripsi' => 'Deskripsi lama yang tidak dipakai.',
    ]);

    $soal = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => 'Soal terkait CP',
        'answer_key' => 'A',
        'tujuan_pembelajaran_id' => $cpDipakai->id,
    ]);

    mockGeminiCp([
        'items' => [
            [
                'elemen_cp' => 'Bilangan',
                'deskripsi' => 'Deskripsi terbaru Bilangan sesuai BSKAP 046/H/KR/2025.',
            ],
            [
                'elemen_cp' => 'Geometri Baru',
                'deskripsi' => 'Deskripsi terbaru Geometri sesuai BSKAP 046/H/KR/2025.',
            ],
        ],
    ]);

    $res = $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '10',
    ]);

    $res->assertOk()
        ->assertJsonPath('dihapus', 1)
        ->assertJsonPath('ditimpa_in_place', 1)
        ->assertJsonPath('baru', 1);

    expect(CapaianPembelajaran::find($cpBebas->id))->toBeNull();
    $cpDipakai->refresh();
    expect($cpDipakai->deskripsi)->toBe('Deskripsi terbaru Bilangan sesuai BSKAP 046/H/KR/2025.')
        ->and($cpDipakai->sumber_regulasi)->toBe(GenerasiCpAiAction::REGULASI_BSKAP_046);
    expect($soal->fresh()->tujuan_pembelajaran_id)->toBe($cpDipakai->id);
});

test('data lama tidak dihapus jika AI gagal atau mengembalikan item kosong', function () {
    $cpLama = CapaianPembelajaran::create([
        'kode' => 'CP-MTK-E-001',
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '10',
        'deskripsi' => 'Harus tetap ada jika AI gagal.',
    ]);

    mockGeminiCp(['items' => []]);

    $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '10',
    ])->assertStatus(422)->assertJsonPath('success', false);

    expect(CapaianPembelajaran::find($cpLama->id))->not->toBeNull();
});

test('validasi fase-kelas dan otorisasi role ditegakkan pada generate AI CP', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
    ])->assertStatus(403);

    $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '12',
    ])->assertStatus(422);
});

test('halaman capaian pembelajaran menampilkan tombol dan modal generate AI', function () {
    $res = $this->actingAs($this->admin)->get(route('cbt.quality.capaian.index', ['view' => 'html']));

    $res->assertOk()
        ->assertSee('btn-generate-ai-cp', false)
        ->assertSee('modalAiCp', false)
        ->assertSee('046/H/KR/2025')
        ->assertSee('020 Tahun 2026');
});

test('fase aktif mengikuti pengaturan jenjang di AppSetting untuk SMA dan SMP', function () {
    // Default SMA -> hanya Fase E dan F yang aktif.
    AppSetting::instance()->update(['jenjang' => 'SMA']);
    expect(CapaianPembelajaran::faseAktif())->toBe(['E', 'F']);

    $htmlSma = $this->actingAs($this->admin)->get(route('cbt.quality.capaian.index', ['view' => 'html']));
    $htmlSma->assertOk()
        ->assertSee('Fase E (Kelas 10 SMA/SMK/MA)')
        ->assertSee('Fase F (Kelas 11-12 SMA/SMK/MA)')
        ->assertDontSee('Fase D (Kelas 7-9 SMP/MTs)')
        ->assertDontSee('Fase A (Kelas 1-2 SD)');

    $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'D',
    ])->assertStatus(422)->assertJsonValidationErrors('fase');

    $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.store'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'D',
        'deskripsi' => 'CP di luar jenjang SMA harus ditolak.',
    ])->assertStatus(422)->assertJsonValidationErrors('fase');

    // Ubah jenjang menjadi SMP -> hanya Fase D yang aktif.
    AppSetting::instance()->update(['jenjang' => 'SMP']);
    expect(CapaianPembelajaran::faseAktif())->toBe(['D']);

    $htmlSmp = $this->actingAs($this->admin)->get(route('cbt.quality.capaian.index', ['view' => 'html']));
    $htmlSmp->assertOk()
        ->assertSee('Fase D (Kelas 7-9 SMP/MTs)')
        ->assertDontSee('Fase E (Kelas 10 SMA/SMK/MA)')
        ->assertDontSee('Fase F (Kelas 11-12 SMA/SMK/MA)');

    $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
    ])->assertStatus(422)->assertJsonValidationErrors('fase');
});

test('GeminiClient memakai default gemini-3.5-flash-lite dan fallback saat model lama mengembalikan 404', function () {
    expect(GeminiClient::resolveModel())->toBe('gemini-3.5-flash-lite');

    AppSetting::instance()->update(['gemini_model' => 'gemini-2.5-flash']);

    Http::fake([
        '*/models/gemini-2.5-flash:generateContent' => Http::response([
            'error' => ['code' => 404, 'message' => 'This model models/gemini-2.5-flash is no longer available to new users.'],
        ], 404),
        '*/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => '{"items":[{"elemen_cp":"Bilangan","deskripsi":"CP uji fallback"}]}']]],
                'finishReason' => 'STOP',
            ]],
            'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 20, 'totalTokenCount' => 30],
        ], 200),
    ]);

    $client = new GeminiClient;
    $hasil = $client->kirimJson('kunci-uji', 'uji prompt', 512);

    expect($client->lastModel)->toBe('gemini-3.5-flash-lite')
        ->and($hasil['items'][0]['elemen_cp'])->toBe('Bilangan');
});

test('mode preview mengembalikan draf tanpa menyentuh database lalu simpan-ai menimpa data lama', function () {
    $cpLama = CapaianPembelajaran::create([
        'kode' => 'CP-MTK-E-001',
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '10',
        'elemen_cp' => 'Elemen Lama',
        'deskripsi' => 'CP lama sebelum ditinjau.',
    ]);

    mockGeminiCp([
        'items' => [
            [
                'elemen_cp' => 'Bilangan',
                'deskripsi' => 'Draf CP Bilangan hasil AI.',
            ],
            [
                'elemen_cp' => 'Aljabar',
                'deskripsi' => 'Draf CP Aljabar hasil AI.',
            ],
        ],
        'catatan' => '2 elemen siap ditinjau.',
    ]);

    // 1. Preview tidak mengubah atau menghapus data lama.
    $resPreview = $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '10',
        'preview' => true,
    ]);

    $resPreview->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('preview', true)
        ->assertJsonPath('lama_total', 1)
        ->assertJsonPath('lama_dipakai', 0)
        ->assertJsonCount(2, 'data');

    expect(CapaianPembelajaran::find($cpLama->id))->not->toBeNull()
        ->and(CapaianPembelajaran::query()->master()->count())->toBe(1);

    // 2. Simpan dari preview (dengan suntingan admin) baru menimpa data lama.
    $resSimpan = $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.store_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '10',
        'items' => [
            [
                'elemen_cp' => 'Bilangan (Disunting)',
                'deskripsi' => 'CP Bilangan final setelah ditinjau admin.',
                'sumber_regulasi' => 'Regulasi lain yang harus dinormalisasi',
            ],
        ],
    ]);

    $resSimpan->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('dihapus', 1)
        ->assertJsonPath('baru', 1)
        ->assertJsonPath('total', 1);

    expect(CapaianPembelajaran::find($cpLama->id))->toBeNull();
    $tersimpan = CapaianPembelajaran::query()->master()->where('mapel_id', $this->mapelUmum->id)->firstOrFail();
    expect($tersimpan->elemen_cp)->toBe('Bilangan (Disunting)')
        ->and($tersimpan->deskripsi)->toBe('CP Bilangan final setelah ditinjau admin.')
        ->and($tersimpan->sumber_regulasi)->toBe(GenerasiCpAiAction::REGULASI_BSKAP_046);
});

test('halaman capaian pembelajaran merender loader dan langkah preview AI', function () {
    $res = $this->actingAs($this->admin)->get(route('cbt.quality.capaian.index', ['view' => 'html']));

    $res->assertOk()
        ->assertSee('aiCpLoader', false)
        ->assertSee('aiCpStep2', false)
        ->assertSee('aiCpPreviewList', false)
        ->assertSee('btn-save-ai-cp', false);
});

test('generate dan simpan fase F tidak menghapus atau menimpa hasil generate fase E', function () {
    // 1. Generate & simpan Fase E (per fase)
    mockGeminiCp([
        'items' => [
            ['elemen_cp' => 'Pemahaman Konsep', 'deskripsi' => 'CP Ekonomi Fase E elemen 1.'],
            ['elemen_cp' => 'Keterampilan Proses', 'deskripsi' => 'CP Ekonomi Fase E elemen 2.'],
        ],
    ]);

    $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'E',
        'tingkat' => '10',
    ])->assertOk()->assertJsonPath('total', 2);

    // 2. Generate & simpan Fase F (per fase maupun per kelas)
    mockGeminiCp([
        'items' => [
            ['elemen_cp' => 'Pemahaman Konsep', 'deskripsi' => 'CP Ekonomi Fase F elemen 1.'],
            ['elemen_cp' => 'Keterampilan Proses', 'deskripsi' => 'CP Ekonomi Fase F elemen 2.'],
        ],
    ]);

    $this->actingAs($this->admin)->postJson(route('cbt.quality.capaian.generate_ai'), [
        'mapel_id' => $this->mapelUmum->id,
        'fase' => 'F',
    ])->assertOk()->assertJsonPath('total', 2);

    // 3. Pastikan Fase E tetap utuh (2 baris) bersama Fase F (2 baris)
    $faseE = CapaianPembelajaran::query()->master()->where('mapel_id', $this->mapelUmum->id)->untukFase('E')->get();
    $faseF = CapaianPembelajaran::query()->master()->where('mapel_id', $this->mapelUmum->id)->untukFase('F')->get();

    expect($faseE)->toHaveCount(2)
        ->and($faseF)->toHaveCount(2)
        ->and($faseE->pluck('deskripsi')->all())->toBe([
            'CP Ekonomi Fase E elemen 1.',
            'CP Ekonomi Fase E elemen 2.',
        ]);
});
