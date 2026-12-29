<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AiGenerationLog;
use App\Models\CapaianPembelajaran;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin AI Kartu',
        'username' => 'admin_ai_kartu',
        'email' => 'admin_ai_kartu@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->mapel = Subject::create(['code' => 'BIO-AIKARTU', 'name' => 'Biologi']);
    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $this->tp = CapaianPembelajaran::create([
        'kode' => 'TP-BIO-1',
        'deskripsi' => 'Menganalisis mekanisme fotosintesis pada tumbuhan hijau',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'tingkat' => 'X',
        'is_active' => true,
    ]);

    $this->kartu = Kartusoal::create([
        'judul' => 'Kartu Soal Biologi X',
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'level' => 'X',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'approved',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-AIKARTU-'.uniqid(),
        'name' => 'Bank AI Kartu',
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'level' => 'X',
        'kartu_soal_id' => $this->kartu->id,
        'options_count' => 5,
        'total_questions' => 0,
        'is_active' => true,
    ]);

    $this->item = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'tujuan_pembelajaran_id' => $this->tp->id,
        'materi' => 'Reaksi Terang dan Gelap Fotosintesis',
        'indikator_soal' => 'Disajikan data percobaan Ingenhousz, peserta didik dapat menyimpulkan pengaruh intensitas cahaya terhadap laju fotosintesis.',
        'level_kognitif' => 'C4',
        'tingkat_kesulitan' => 2,
    ]);
});

test('editor mempreload data TP dan indikator soal dari kartu soal terkait', function () {
    $response = $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $this->bank->id, 'no' => 1, 'tab' => 1]))
        ->assertOk();

    $response->assertViewHas('kartuItemsBySlot', function (array $slots) {
        return isset($slots['1_1'])
            && $slots['1_1']['item_id'] === $this->item->id
            && $slots['1_1']['tujuan_id'] === $this->tp->id
            && str_contains($slots['1_1']['tp_full'], 'TP-BIO-1')
            && str_contains($slots['1_1']['indikator_soal'], 'Ingenhousz')
            && $slots['1_1']['materi'] === 'Reaksi Terang dan Gelap Fotosintesis'
            && $slots['1_1']['level_kognitif'] === 'C4';
    });

    $response->assertSee('Tujuan Pembelajaran (TP)', false)
        ->assertSee('Indikator Soal', false)
        ->assertSee('Kartu Soal Tertaut', false);
});

test('generate AI menyertakan TP dan indikator soal dari kartu soal secara terpisah di prompt', function () {
    config(['ai.gemini.api_key' => 'kunci-uji']);

    Http::fake([
        '*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => json_encode([[
                    'stimulus' => '<p>Data percobaan Ingenhousz menunjukkan jumlah gelembung meningkat saat cahaya lebih terang.</p>',
                    'soal' => '<p>Apa kesimpulan yang paling tepat dari percobaan tersebut?</p>',
                    'opsi_a' => 'Intensitas cahaya meningkatkan laju fotosintesis',
                    'opsi_b' => 'Cahaya menghambat pembentukan oksigen',
                    'opsi_c' => 'Suhu air tidak memengaruhi reaksi gelap',
                    'opsi_d' => 'Klorofil hanya bekerja tanpa cahaya',
                    'opsi_e' => 'Karbon dioksida habis saat malam hari',
                    'jawaban' => 'a',
                ]])]]],
            ]],
        ]),
    ]);

    $response = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_ai'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 1,
            'tipe_soal' => 1,
            'jumlah_soal' => 1,
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('kartu_item_id', $this->item->id)
        ->assertJsonPath('tujuan_pembelajaran_id', $this->tp->id)
        ->assertJsonPath('indikator_soal', $this->item->indikator_soal);

    $log = AiGenerationLog::latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->prompt)->toContain('Tujuan Pembelajaran (TP — acuan kompetensi utama): TP-BIO-1 — Menganalisis mekanisme fotosintesis pada tumbuhan hijau')
        ->and($log->prompt)->toContain('Indikator Soal (WAJIB diukur secara spesifik oleh butir ini): Disajikan data percobaan Ingenhousz')
        ->and($log->prompt)->toContain('Topik / Materi: Reaksi Terang dan Gelap Fotosintesis')
        ->and($log->prompt)->toContain('C4');
});

test('simpan hasil AI menyimpan TP, indikator soal ke competency_target, dan menautkan item kartu soal', function () {
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_ai_generated'), [
            'bank_id' => $this->bank->id,
            'tipe_soal' => 1,
            'nomor_soal' => 1,
            'replace_active' => 1,
            'generated' => [[
                'stimulus' => '<p>Hasil percobaan Hydrilla pada berbagai intensitas cahaya.</p>',
                'soal' => '<p>Kesimpulan yang sesuai dengan data percobaan adalah?</p>',
                'opsi_a' => 'Laju fotosintesis berbanding lurus dengan intensitas cahaya hingga titik jenuh',
                'opsi_b' => 'Oksigen hanya terbentuk di tempat gelap',
                'opsi_c' => 'Intensitas cahaya tidak berpengaruh',
                'opsi_d' => 'Semakin redup semakin banyak gelembung',
                'opsi_e' => 'Air mendidih memperbanyak oksigen',
                'jawaban' => 'a',
            ]],
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    $question = Question::where('question_bank_id', $this->bank->id)->where('number', 1)->first();
    expect($question)->not->toBeNull()
        ->and($question->tujuan_pembelajaran_id)->toBe($this->tp->id)
        ->and($question->competency_target)->toBe($this->item->indikator_soal);

    $this->item->refresh();
    expect($this->item->soal_id)->toBe($question->id)
        ->and($this->item->bank_id)->toBe($this->bank->id);
});

test('editor menampilkan opsi stimulus grafik diagram SVG dan pratinjau SVG', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $this->bank->id, 'no' => 1, 'tab' => 1]))
        ->assertOk()
        ->assertSee('value="grafik_diagram_svg"', false)
        ->assertSee('Grafik / Diagram Vektor (SVG)', false)
        ->assertSee('extended_valid_elements', false);
});

test('generate AI stimulus SVG menambahkan panduan SVG dan membersihkan elemen berbahaya', function () {
    config(['ai.gemini.api_key' => 'kunci-uji']);

    Http::fake([
        '*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => json_encode([[
                    'stimulus' => '<svg viewBox="0 0 600 320" onload="alert(1)"><script>alert(2)</script><rect x="20" y="20" width="80" height="100" fill="#3b82f6"/><text x="60" y="140">Data</text></svg>',
                    'soal' => '<p onclick="evil()">Berdasarkan diagram di atas, berapa nilai batang pertama?</p>',
                    'opsi_a' => '10',
                    'opsi_b' => '20',
                    'opsi_c' => '30',
                    'opsi_d' => '40',
                    'opsi_e' => '50',
                    'jawaban' => 'a',
                ]])]]],
            ]],
        ]),
    ]);

    $response = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_ai'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 1,
            'tipe_soal' => 1,
            'tipe_stimulus' => 'grafik_diagram_svg',
            'jumlah_soal' => 1,
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    $stimulus = (string) $response->json('preview.0.stimulus');
    $soal = (string) $response->json('preview.0.soal');

    expect($stimulus)->toContain('<svg')
        ->and($stimulus)->toContain('<rect')
        ->and($stimulus)->toContain('paint-order="stroke"')
        ->and($stimulus)->toContain('stroke="#ffffff"')
        ->and($stimulus)->not->toContain('<script')
        ->and($stimulus)->not->toContain('onload=')
        ->and($soal)->not->toContain('onclick=');

    $log = AiGenerationLog::latest('id')->first();
    expect($log->prompt)->toContain('ATURAN KERAPIAN & ANTI-TABRAKAN SVG');
});

test('fallback stimulus SVG menghasilkan diagram SVG valid saat kunci API kosong', function () {
    config(['ai.gemini.api_key' => '']);

    $response = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_ai'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 1,
            'tipe_soal' => 1,
            'tipe_stimulus' => 'grafik_diagram_svg',
            'jumlah_soal' => 1,
        ])
        ->assertOk()
        ->assertJsonPath('fallback', true);

    expect((string) $response->json('preview.0.stimulus'))
        ->toContain('<svg')
        ->toContain('<rect')
        ->toContain('</svg>');
});

test('generate AI dengan sertakan_visual menambahkan panduan visual lengkap dan menyimpan gambar hasil AI', function () {
    config(['ai.gemini.api_key' => 'kunci-uji', 'ai.gemini.image_model' => 'imagen-3.0-generate-002']);
    \Illuminate\Support\Facades\Storage::fake('public');

    // PNG 1x1 transparan valid
    $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    Http::fake([
        '*:generateContent*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => json_encode([[
                    'stimulus' => '<p>Perhatikan ilustrasi alat percobaan Ingenhousz berikut.</p>',
                    'image_prompt' => 'Clean educational biology illustration of Ingenhousz photosynthesis experiment with Hydrilla plant in a beaker under light',
                    'image_alt' => 'Ilustrasi percobaan Ingenhousz',
                    'soal' => '<p>Gas apa yang muncul pada tabung reaksi percobaan tersebut?</p>',
                    'opsi_a' => 'Oksigen',
                    'opsi_b' => 'Karbon dioksida',
                    'opsi_c' => 'Nitrogen',
                    'opsi_d' => 'Metana',
                    'opsi_e' => 'Uap air',
                    'jawaban' => 'a',
                ]])]]],
            ]],
        ]),
        '*:predict*' => Http::response([
            'predictions' => [
                ['bytesBase64Encoded' => $pngBase64],
            ],
        ]),
    ]);

    $response = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_ai'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 1,
            'tipe_soal' => 1,
            'sertakan_visual' => 1,
            'jumlah_soal' => 1,
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    $stimulus = (string) $response->json('preview.0.stimulus');
    $imgUrl = (string) $response->json('preview.0.generated_image_url');

    expect($imgUrl)->toContain('cbt/questions/ai_')
        ->and($stimulus)->toContain('<img')
        ->and($stimulus)->toContain('Ilustrasi percobaan Ingenhousz');

    $log = AiGenerationLog::latest('id')->first();
    expect($log->prompt)->toContain('PANDUAN VISUAL OTOMATIS');
});

test('generate AI dengan reference_image mengirim inlineData multimodal dan menyematkan gambar ke stimulus', function () {
    config(['ai.gemini.api_key' => 'kunci-uji']);
    \Illuminate\Support\Facades\Storage::fake('public');

    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('diagram_percobaan.png', $pngBytes);

    $capturedPayload = null;
    Http::fake(function ($request) use (&$capturedPayload) {
        $capturedPayload = $request->data();

        return Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => json_encode([[
                    'stimulus' => '<p>Amati diagram percobaan berikut.</p>',
                    'soal' => '<p>Variabel bebas pada gambar tersebut adalah?</p>',
                    'opsi_a' => 'Intensitas cahaya',
                    'opsi_b' => 'Jenis tabung',
                    'opsi_c' => 'Warna meja',
                    'opsi_d' => 'Tinggi ruangan',
                    'opsi_e' => 'Volume udara',
                    'jawaban' => 'a',
                ]])]]],
            ]],
        ]);
    });

    $response = $this->actingAs($this->admin)
        ->post(route('cbt.question_banks.generate_ai'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 1,
            'tipe_soal' => 1,
            'jumlah_soal' => 1,
            'reference_image' => $file,
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('success', true);

    $parts = $capturedPayload['contents'][0]['parts'] ?? [];
    expect($parts)->toHaveCount(2)
        ->and($parts[1]['inlineData']['mimeType'] ?? '')->toBe('image/png')
        ->and($parts[1]['inlineData']['data'] ?? '')->not->toBe('');

    $stimulus = (string) $response->json('preview.0.stimulus');
    $imgUrl = (string) $response->json('preview.0.generated_image_url');
    expect($imgUrl)->toContain('cbt/questions/ai_ref_')
        ->and($stimulus)->toContain('<img')
        ->and($stimulus)->toContain($imgUrl);

    $log = AiGenerationLog::latest('id')->first();
    expect($log->prompt)->toContain('GAMBAR REFERENSI TERLAMPIR (MULTIMODAL)');
});

test('editor dan generate AI menemukan indikator kartu soal untuk PGK, menjodohkan, isian, dan uraian walau penomoran global', function () {
    $pgk = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pgk',
        'nomor' => 21,
        'tujuan_pembelajaran_id' => $this->tp->id,
        'materi' => 'Materi PGK',
        'indikator_soal' => 'Indikator khusus soal PG Kompleks nomor global 21.',
        'level_kognitif' => 'C4',
    ]);
    $jodoh = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'jodohkan',
        'nomor' => 26,
        'tujuan_pembelajaran_id' => $this->tp->id,
        'materi' => 'Materi Menjodohkan',
        'indikator_soal' => 'Indikator khusus soal Menjodohkan nomor global 26.',
        'level_kognitif' => 'C3',
    ]);
    $isian = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'isian',
        'nomor' => 31,
        'tujuan_pembelajaran_id' => $this->tp->id,
        'materi' => 'Materi Isian',
        'indikator_soal' => 'Indikator khusus soal Isian Singkat nomor global 31.',
        'level_kognitif' => 'C2',
    ]);
    $esai = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'esai',
        'nomor' => 36,
        'tujuan_pembelajaran_id' => $this->tp->id,
        'materi' => 'Materi Uraian',
        'indikator_soal' => 'Indikator khusus soal Uraian nomor global 36.',
        'level_kognitif' => 'C5',
    ]);

    // Editor membuka tab 2/3/4/5 pada slot lokal no=1
    $response = $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $this->bank->id, 'no' => 1, 'tab' => 2]))
        ->assertOk();

    $response->assertViewHas('kartuItemsBySlot', function (array $slots) use ($pgk, $jodoh, $isian, $esai) {
        return ($slots['2_1']['item_id'] ?? null) === $pgk->id
            && ($slots['2_21']['item_id'] ?? null) === $pgk->id
            && ($slots['3_1']['item_id'] ?? null) === $jodoh->id
            && ($slots['3_26']['item_id'] ?? null) === $jodoh->id
            && ($slots['4_1']['item_id'] ?? null) === $isian->id
            && ($slots['4_31']['item_id'] ?? null) === $isian->id
            && ($slots['5_1']['item_id'] ?? null) === $esai->id
            && ($slots['5_36']['item_id'] ?? null) === $esai->id;
    });

    // Generate AI pada tab 5 no=1 tanpa mengirim indikator manual tetap mengambil indikator uraian #36
    config(['ai.gemini.api_key' => '']);
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_ai'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 1,
            'tipe_soal' => 5,
            'jumlah_soal' => 1,
        ])
        ->assertOk()
        ->assertJsonPath('kartu_item_id', $esai->id)
        ->assertJsonPath('indikator_soal', 'Indikator khusus soal Uraian nomor global 36.');
});

test('header editor (kesulitan, bloom, TP) otomatis terisi dari kartu soal saat slot belum memiliki butir', function () {
    $jodoh = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'jodohkan',
        'nomor' => 26,
        'tujuan_pembelajaran_id' => $this->tp->id,
        'materi' => 'Materi Menjodohkan',
        'indikator_soal' => 'Indikator menjodohkan otomatis.',
        'level_kognitif' => 'C5',
        'tingkat_kesulitan' => 3,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $this->bank->id, 'no' => 1, 'tab' => 3]))
        ->assertOk();

    $html = $response->getContent();
    // State awal komponen Alpine ditulis Blade lewat @js($editorState), jadi
    // kutip JSON muncul sebagai \u0022 di atribut x-data.
    expect($html)->toContain('\u0022currentBloom\u0022:\u0022C5\u0022')
        ->and($html)->toContain('\u0022currentDifficulty\u0022:3')
        ->and($html)->toContain('\u0022currentTujuan\u0022:'.$this->tp->id);
});

test('grid nomor soal mengikuti kuota kartu soal dan tidak dipaksa menjadi 5 tombol', function () {
    // Tambahkan tepat 2 item Menjodohkan dan 2 item Isian Singkat
    KartusoalItem::create(['kartu_soal_id' => $this->kartu->id, 'question_type' => 'jodohkan', 'nomor' => 2, 'tujuan_pembelajaran_id' => $this->tp->id]);
    KartusoalItem::create(['kartu_soal_id' => $this->kartu->id, 'question_type' => 'jodohkan', 'nomor' => 3, 'tujuan_pembelajaran_id' => $this->tp->id]);
    KartusoalItem::create(['kartu_soal_id' => $this->kartu->id, 'question_type' => 'isian', 'nomor' => 4, 'tujuan_pembelajaran_id' => $this->tp->id]);
    KartusoalItem::create(['kartu_soal_id' => $this->kartu->id, 'question_type' => 'isian', 'nomor' => 5, 'tujuan_pembelajaran_id' => $this->tp->id]);

    $response = $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $this->bank->id, 'no' => 1, 'tab' => 3]))
        ->assertOk();

    $html = $response->getContent();
    expect($html)->toContain('\u00223\u0022:[1,2]')
        ->and($html)->toContain('\u00224\u0022:[1,2]')
        ->and($html)->not->toContain('\u00223\u0022:[1,2,3,4,5]')
        ->and($html)->not->toContain('\u00224\u0022:[1,2,3,4,5]');
});

test('simpan AI menjodohkan nomor 1 tidak menimpa PG nomor 1 dan tidak memicu duplicate unique constraint', function () {
    $pgQuestion = Question::create([
        'question_bank_id' => $this->bank->id,
        'number' => 1,
        'question_type' => 'pg',
        'content' => '<p>Soal PG nomor 1 yang sudah ada</p>',
        'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat', 'E' => 'Lima'],
        'answer_key' => ['A'],
        'weight' => 1,
        'difficulty' => 2,
    ]);
    $this->item->update([
        'bank_id' => $this->bank->id,
        'soal_id' => $pgQuestion->id,
    ]);

    $jodohItem = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'jodohkan',
        'nomor' => 26,
        'tujuan_pembelajaran_id' => $this->tp->id,
        'indikator_soal' => 'Indikator menjodohkan #26',
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_ai_generated'), [
            'bank_id' => $this->bank->id,
            'tipe_soal' => 3,
            'nomor_soal' => 1,
            'replace_active' => 1,
            'kartu_item_id' => $jodohItem->id,
            'generated' => [[
                'stimulus' => '<p>Pasangkan istilah berikut.</p>',
                'soal' => '<p>Cocokkan istilah dan pengertiannya.</p>',
                'pairs' => [
                    ['kiri' => 'Klorofil', 'kanan' => 'Zat hijau daun'],
                    ['kiri' => 'Stomata', 'kanan' => 'Mulut daun'],
                ],
            ]],
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($pgQuestion->fresh()->question_type->value)->toBe('pg');

    $jodohQuestion = Question::where('question_bank_id', $this->bank->id)
        ->where('question_type', 'jodohkan')
        ->first();

    expect($jodohQuestion)->not->toBeNull()
        ->and($jodohQuestion->id)->not->toBe($pgQuestion->id)
        ->and($jodohQuestion->number)->toBe(26)
        ->and($jodohItem->fresh()->soal_id)->toBe($jodohQuestion->id);
});

test('simpan AI PGK, isian singkat, dan uraian nomor 1 tidak menimpa PG nomor 1 dan tertaut aman ke item kartu masing-masing', function () {
    $pgQuestion = Question::create([
        'question_bank_id' => $this->bank->id,
        'number' => 1,
        'question_type' => 'pg',
        'content' => '<p>Soal PG nomor 1 utama</p>',
        'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat', 'E' => 'Lima'],
        'answer_key' => ['A'],
        'weight' => 1,
        'difficulty' => 2,
    ]);
    $this->item->update(['bank_id' => $this->bank->id, 'soal_id' => $pgQuestion->id]);

    $pgkItem = KartusoalItem::create(['kartu_soal_id' => $this->kartu->id, 'question_type' => 'pgk', 'nomor' => 21, 'tujuan_pembelajaran_id' => $this->tp->id]);
    $isianItem = KartusoalItem::create(['kartu_soal_id' => $this->kartu->id, 'question_type' => 'isian', 'nomor' => 31, 'tujuan_pembelajaran_id' => $this->tp->id]);
    $esaiItem = KartusoalItem::create(['kartu_soal_id' => $this->kartu->id, 'question_type' => 'esai', 'nomor' => 36, 'tujuan_pembelajaran_id' => $this->tp->id]);

    // PGK (tipe 2)
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_ai_generated'), [
            'bank_id' => $this->bank->id,
            'tipe_soal' => 2,
            'subtipe_pg2' => 'pgk',
            'nomor_soal' => 1,
            'replace_active' => 1,
            'kartu_item_id' => $pgkItem->id,
            'generated' => [[
                'soal' => '<p>Pilih dua pernyataan benar terkait fotosintesis.</p>',
                'opsi' => ['a' => 'Menghasilkan oksigen', 'b' => 'Memerlukan cahaya', 'c' => 'Terjadi di akar', 'd' => 'Menghasilkan nitrogen'],
                'jawaban' => ['a', 'b'],
            ]],
        ])->assertOk()->assertJsonPath('success', true);

    // Isian singkat (tipe 4)
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_ai_generated'), [
            'bank_id' => $this->bank->id,
            'tipe_soal' => 4,
            'nomor_soal' => 1,
            'replace_active' => 1,
            'kartu_item_id' => $isianItem->id,
            'generated' => [[
                'soal' => '<p>Pigmen hijau daun disebut ...</p>',
                'jawaban' => 'klorofil',
            ]],
        ])->assertOk()->assertJsonPath('success', true);

    // Uraian / esai (tipe 5)
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_ai_generated'), [
            'bank_id' => $this->bank->id,
            'tipe_soal' => 5,
            'nomor_soal' => 1,
            'replace_active' => 1,
            'kartu_item_id' => $esaiItem->id,
            'generated' => [[
                'soal' => '<p>Jelaskan perbedaan reaksi terang dan reaksi gelap.</p>',
                'jawaban' => '<p>Reaksi terang memerlukan cahaya, reaksi gelap terjadi di stroma.</p>',
            ]],
        ])->assertOk()->assertJsonPath('success', true);

    expect($pgQuestion->fresh()->question_type->value)->toBe('pg')
        ->and($pgkItem->fresh()->soal_id)->not->toBeNull()
        ->and($pgkItem->fresh()->soal_id)->not->toBe($pgQuestion->id)
        ->and($isianItem->fresh()->soal_id)->not->toBeNull()
        ->and($isianItem->fresh()->soal_id)->not->toBe($pgQuestion->id)
        ->and($esaiItem->fresh()->soal_id)->not->toBeNull()
        ->and($esaiItem->fresh()->soal_id)->not->toBe($pgQuestion->id);
});
