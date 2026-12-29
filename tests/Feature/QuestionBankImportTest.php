<?php

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Teacher;
use App\Models\User;
use App\Services\QuestionAssetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function pngDataUrl(): string
{
    // PNG 1x1 piksel valid (base64)
    return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
}

beforeEach(function () {
    Storage::fake('public');

    $this->admin = User::create([
        'name' => 'Admin',
        'username' => 'admin',
        'email' => 'admin@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guruOwner = User::create([
        'name' => 'Guru Pemilik',
        'username' => 'guru1',
        'email' => 'guru1@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->teacherOwner = Teacher::create([
        'user_id' => $this->guruOwner->id,
        'nip' => '198001010001',
        'name' => 'Guru Pemilik',
        'email' => 'guru1@sekolah.sch.id',
    ]);

    $this->guruOther = User::create([
        'name' => 'Guru Lain',
        'username' => 'guru2',
        'email' => 'guru2@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    Teacher::create([
        'user_id' => $this->guruOther->id,
        'nip' => '198001010002',
        'name' => 'Guru Lain',
        'email' => 'guru2@sekolah.sch.id',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-IMP-01',
        'name' => 'Bank Soal IPA',
        'teacher_id' => $this->teacherOwner->id,
        'level' => '10',
        'total_questions' => 0,
        'is_active' => true,
    ]);
});

function postImport($test, array $soal, int $bankId, User $user, array $extra = [])
{
    return $test->actingAs($user)
        ->post(route('cbt.question_banks.questions.import_store', ['bankId' => $bankId]),
            array_merge(['id_bank' => $bankId, 'soal' => $soal], $extra));
}

test('admin mengimpor soal pilihan ganda dengan gambar (jenis 1)', function () {
    $soal = [
        1 => [
            1 => [
                'soal' => '<p>2 + 2 = <img src="'.pngDataUrl().'"></p>',
                'opsi' => ['A' => '3', 'B' => '4', 'C' => '5'],
                'kunci' => ['B'],
            ],
        ],
    ];

    $response = postImport($this, $soal, $this->bank->id, $this->admin);
    $response->assertStatus(200)->assertJsonPath('success', true)
        ->assertJsonPath('data.total', 1);

    $q = Question::where('question_bank_id', $this->bank->id)->first();
    expect($q->question_type->value)->toBe('pg')
        ->and($q->number)->toBe(1)
        ->and((array) $q->options)->toEqual([
            'A' => '3', 'B' => '4', 'C' => '5', 'D' => '', 'E' => '',
        ])
        ->and($q->answer_key)->toBe('B')
        ->and($q->content)->toContain('storage/')
        ->and($q->content)->not->toContain('data:image');

    preg_match('/src="([^"]*)"/', $q->content, $m);
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $m[1] ?? ''));
    expect($this->bank->fresh()->total_questions)->toBe(1);
});

test('guru pemilik bank dapat mengimpor soal pilihan ganda kompleks (jenis 2)', function () {
    $soal = [
        2 => [
            1 => [
                'soal' => 'Pilih bilangan genap:',
                'opsi' => ['A' => '2', 'B' => '3', 'C' => '6'],
                'kunci' => ['A', 'C'],
            ],
        ],
    ];

    $response = postImport($this, $soal, $this->bank->id, $this->guruOwner);
    $response->assertStatus(200)->assertJsonPath('success', true);

    $q = Question::where('question_bank_id', $this->bank->id)->first();
    expect($q->question_type->value)->toBe('pgk')
        ->and((array) $q->answer_key)->toEqual(['a', 'c']);
});

test('guru BUKAN pemilik bank ditolak (403)', function () {
    postImport($this, [1 => [1 => ['soal' => 'Test', 'kunci' => ['A']]]], $this->bank->id, $this->guruOther)
        ->assertStatus(403)->assertJsonPath('success', false);
});

test('bank tidak ditemukan → validasi gagal (422)', function () {
    $response = $this->actingAs($this->admin)
        ->withHeaders(['Accept' => 'application/json'])
        ->post(route('cbt.question_banks.questions.import_store', ['bankId' => 99999]), [
            'id_bank' => 99999,
            'soal' => [1 => [1 => ['soal' => 'x', 'kunci' => ['A']]]],
        ]);
    $response->assertStatus(422)
        ->assertJsonValidationErrors('id_bank');
});

test('jenis 3 (menjodohkan), 4 (isian), 5 (esai) tersimpan dengan benar', function () {
    $soal = [
        3 => [
            1 => [
                'soal' => 'Cocokkan hewan dengan kelas:',
                'baris' => ['B1' => 'Harimau'],
                'kolom' => ['K1' => 'Mamalia'],
                'kunci' => ['B1' => 'K1'],
            ],
        ],
        4 => [
            2 => [
                'soal' => 'Ibu kota Indonesia adalah...',
                'kunci' => ['Jakarta', 'DKI Jakarta'],
            ],
        ],
        5 => [
            3 => [
                'soal' => 'Jelaskan fotosintesis.',
                'kunci' => 'Proses pembuatan makanan oleh tumbuhan.',
            ],
        ],
    ];

    $response = postImport($this, $soal, $this->bank->id, $this->admin);
    $response->assertStatus(200)->assertJsonPath('success', true)
        ->assertJsonPath('data.total', 3);

    $qs = Question::where('question_bank_id', $this->bank->id)->get()->keyBy('number');
    expect($qs[1]->question_type->value)->toBe('jodohkan')
        ->and((array) $qs[1]->answer_key)->toHaveKey('model')
        ->and($qs[2]->question_type->value)->toBe('isian')
        ->and((array) $qs[2]->answer_key)->toEqual(['Jakarta', 'DKI Jakarta'])
        ->and($qs[3]->question_type->value)->toBe('esai')
        ->and($qs[3]->answer_key)->toBe('Proses pembuatan makanan oleh tumbuhan.');
});

test('replace=true mengganti semua soal lama di bank', function () {
    Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => 'Lama',
    ]);
    Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 2,
        'content' => 'Lama 2',
    ]);
    $this->bank->increment('total_questions', 2);

    expect($this->bank->fresh()->total_questions)->toBe(2);

    $soal = [1 => [1 => ['soal' => 'Baru', 'kunci' => ['A']]]];
    postImport($this, $soal, $this->bank->id, $this->admin, ['replace' => true])
        ->assertStatus(200)->assertJsonPath('data.total', 1);

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(1)
        ->and($this->bank->fresh()->total_questions)->toBe(1);
});

/* ----------------------------------------------------------------------
 * Kontrak halaman impor (.docx) — parser mammoth mengirim JSON ke endpoint
 * ini, jadi bentuk payload di bawah meniru persis hasil baca template
 * format_soal_akm.docx: NO | SOAL | JENIS | OPSI | JAWABAN | KUNCI.
 * ---------------------------------------------------------------------- */

function postImporJson($test, array $soal, int $bankId, User $user, array $extra = [])
{
    return $test->actingAs($user)
        ->withHeaders(['Accept' => 'application/json'])
        ->postJson(route('cbt.question_banks.questions.import_store', ['bankId' => $bankId]),
            array_merge(['id_bank' => $bankId, 'soal' => $soal], $extra));
}

test('gambar di dalam sel opsi ikut dipindah ke storage', function () {
    $soal = [
        1 => [
            7 => [
                'soal' => '<p>Gambar manakah?</p>',
                'opsi' => [
                    'A' => '<p><img src="'.pngDataUrl().'"></p>',
                    'B' => '<p>Poligon</p>',
                ],
                'kunci' => ['A'],
            ],
        ],
    ];

    postImporJson($this, $soal, $this->bank->id, $this->admin)
        ->assertStatus(200)->assertJsonPath('data.total', 1);

    $q = Question::where('question_bank_id', $this->bank->id)->first();
    $opsi = (array) $q->options;

    expect($opsi['A'])->toStartWith('<p><img src="/storage/'.QuestionAssetService::DIREKTORI.'/')
        ->and($opsi['A'])->not->toContain('data:image')
        ->and($opsi['B'])->toBe('<p>Poligon</p>');

    preg_match('/src="([^"]*)"/', $opsi['A'], $m);
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $m[1] ?? ''));
});

test('menjodohkan menyimpan pasangan kiri-kanan di samping matriks warisan', function () {
    $soal = [
        3 => [
            1 => [
                'soal' => '<p>Cocokkan peralatan dengan namanya.</p>',
                'baris' => ['1' => 'Peralatan Dapur', '2' => 'Peralatan Kebun', '3' => 'Peralatan Tukang'],
                'kolom' => ['A' => 'Cangkul', 'B' => 'Pisau', 'C' => 'Obeng', 'D' => 'Spatula', 'F' => 'Talenan'],
                'kunci' => ['1' => 'B,D', '2' => 'A,f', '3' => 'C'],
            ],
        ],
    ];

    postImporJson($this, $soal, $this->bank->id, $this->admin)
        ->assertStatus(200)->assertJsonPath('data.total', 1);

    $q = Question::where('question_bank_id', $this->bank->id)->first();

    // Kode kolom huruf kecil ('f') diterjemahkan ke kolom 'F'; kode yang benar-benar
    // tidak ada di daftar kolom dilewati, bukan menyisakan pasangan kosong.
    expect($q->pasanganMenjodohkan())->toBe([
        'left' => ['Peralatan Dapur', 'Peralatan Kebun', 'Peralatan Tukang'],
        'right' => ['Pisau, Spatula', 'Cangkul, Talenan', 'Obeng'],
    ])
        // Matriks yang dipakai ScoringService harus sepakat dengan pasangan di atas,
        // kalau tidak butir ini tampil benar di editor tapi dinilai dari kunci yang lain.
        ->and($q->answer_key['jawaban'][2])->toEqual(['Peralatan Kebun', '1', '0', '0', '0', '1'])
        ->and((array) $q->answer_key)->toHaveKey('model')
        ->and($q->question_type->value)->toBe('jodohkan');
});

test('opsi yang bukan teks ditolak sebelum menyentuh database', function () {
    $soal = [
        1 => [
            1 => [
                'soal' => '<p>Apa itu?</p>',
                'opsi' => ['A' => ['nested' => 'blob']],
                'kunci' => ['A'],
            ],
        ],
    ];

    postImporJson($this, $soal, $this->bank->id, $this->admin)
        ->assertStatus(422)
        ->assertJsonValidationErrors('soal.1.1.opsi.A');

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(0);
});

test('kunci isian dan esai datang sebagai teks polos dari kolom JAWABAN', function () {
    // Pembaca .docx hanya menemukan satu sel JAWABAN per baris, jadi jenis 4 dan 5
    // dikirim sebagai string — bukan daftar seperti pada impor lewat JSON manual.
    $soal = [
        4 => [1 => ['soal' => '<p>Ibu kota Indonesia.</p>', 'kunci' => 'Jakarta']],
        5 => [1 => ['soal' => '<p>Jelaskan fotosintesis.</p>', 'kunci' => 'Proses tumbuhan membuat makanan.']],
    ];

    postImporJson($this, $soal, $this->bank->id, $this->admin)
        ->assertStatus(200)->assertJsonPath('data.total', 2);

    $bankId = $this->bank->id;
    $isian = Question::where('question_bank_id', $bankId)->where('question_type', 'isian')->first();
    $esai = Question::where('question_bank_id', $bankId)->where('question_type', 'esai')->first();

    expect($isian->answer_key)->toBe(['Jakarta'])
        ->and((array) $esai->answer_key)->toEqual(['Proses tumbuhan membuat makanan.'])
        // Nomor aktif unik per bank: isian dan esai memakai NO yang sama di dokumen,
        // jadi esai digeser ke nomor bebas berikutnya alih-alih dilewati.
        ->and($isian->number)->toBe(1)
        ->and($esai->number)->toBe(2);
});

test('halaman impor memakai pustaka lokal dan template yang benar-benar ada', function () {
    // Jaringan sekolah tidak selalu bisa menjangkau CDN, dan tautan template yang
    // 404 membuat pengguna menebak format tabel sendiri.
    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.questions.import', ['bankId' => $this->bank->id]))
        ->assertOk()
        ->assertSee('assets/app/js/mammoth.browser.min.js', false)
        ->assertSee('assets/plugins/jszip/jszip.min.js', false)
        ->assertSee('assets/format/format_soal_akm.docx', false)
        ->assertDontSee('cdnjs.cloudflare.com', false);

    expect(base_path('public/assets/format/format_soal_akm.docx'))->toBeFile();
});

test('butir menjodohkan warisan tanpa options tetap tampil berpasangan di tabel', function () {
    // Bentuk yang sudah ada di basis data lama: hanya matriks jawaban, options kosong.
    Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'jodohkan',
        'number' => 1,
        'content' => '<p>Cocokkan kota dengan provinsinya.</p>',
        'answer_key' => [
            'model' => '1',
            'type' => 'radio',
            'jawaban' => [
                ['#', 'Jawa Timur', 'Jawa Barat'],
                ['Surabaya', '1', '0'],
                ['Bandung', '0', '1'],
            ],
        ],
    ]);

    $response = $this->actingAs($this->admin)->get(route('cbt.question_banks.detail', $this->bank->id));
    $html = $response->getContent();

    $response->assertOk();
    expect($html)->toContain('Surabaya')
        ->and($html)->toContain('Jawa Barat')
        ->and($html)->toContain('1 Pernyataan 1 Jawaban')
        ->and($html)->not->toMatch('/>\s*Array\s*</');
});

test('pasanganMenjodohkan mendahulukan options lalu matriks jawaban', function () {
    $dariOptions = new Question([
        'question_type' => 'jodohkan',
        'options' => ['left' => ['Aik'], 'right' => ['B'], 'jawaban' => null],
        'answer_key' => ['left' => ['Aik'], 'right' => ['B']],
    ]);

    $dariMatriks = new Question([
        'question_type' => 'jodohkan',
        'answer_key' => [
            'jawaban' => [
                ['#', 'Benar'],
                ['Soal 1', '1'],
            ],
        ],
    ]);

    expect($dariOptions->pasanganMenjodohkan())->toBe(['left' => ['Aik'], 'right' => ['B']])
        ->and($dariMatriks->pasanganMenjodohkan())->toBe(['left' => ['Soal 1'], 'right' => ['Benar']])
        ->and((new Question(['answer_key' => null]))->pasanganMenjodohkan())->toBe(['left' => [], 'right' => []]);
});
