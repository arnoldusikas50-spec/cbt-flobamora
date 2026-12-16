<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\ExamSchedule;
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
        'name' => 'Admin Generate Kartu',
        'username' => 'admin_gen_kartu',
        'email' => 'admin_gen_kartu@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->mapel = Subject::create(['code' => 'GEN-MTK', 'name' => 'Matematika']);
    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $this->kartu = Kartusoal::create([
        'judul' => 'Kisi Generate Massal',
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'approved',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-GEN-'.uniqid(),
        'name' => 'Bank Generate Massal',
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'kartu_soal_id' => $this->kartu->id,
        'options_count' => 5,
        'total_questions' => 0,
        'is_active' => true,
    ]);
});

function itemKartuGen(Kartusoal $kartu, array $attr = []): KartusoalItem
{
    return KartusoalItem::create(array_merge([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => '<p>Butir blueprint</p>',
    ], $attr));
}

function fakeGeminiSatuSoal(): void
{
    // Tiap call Gemini mengembalikan soal dengan kosakata berbeda — fingerprint
    // duplikat menormalisasi kata, jadi variasi angka saja tidak cukup.
    $bankSoal = [
        ['soal' => 'Ibu membeli lima kilogram beras seharga dua puluh ribu rupiah per kilogram. Berapa total belanja?', 'opsi' => ['100000', '90000', '80000', '110000'], 'jawaban' => 'A'],
        ['soal' => 'Sebuah persegi memiliki panjang sisi delapan sentimeter. Berapakah kelilingnya?', 'opsi' => ['16', '24', '32', '64'], 'jawaban' => 'C'],
        ['soal' => 'Jika suhu pagi hari dua belas derajat dan naik lima derajat siang hari, berapa suhu siang?', 'opsi' => ['15', '17', '7', '20'], 'jawaban' => 'B'],
    ];
    $nomor = 0;

    Http::fake(function () use (&$nomor, $bankSoal) {
        $item = $bankSoal[$nomor % count($bankSoal)];
        $nomor++;

        return Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => json_encode([
                    'soal' => $item['soal'],
                    'opsi_a' => $item['opsi'][0],
                    'opsi_b' => $item['opsi'][1],
                    'opsi_c' => $item['opsi'][2],
                    'opsi_d' => $item['opsi'][3],
                    'opsi_e' => '',
                    'jawaban' => $item['jawaban'],
                ])]]],
            ]],
        ]);
    });
}

test('generate massal menyalin blueprint semua item dan menautkan soal', function () {
    $item1 = itemKartuGen($this->kartu, ['nomor' => 1, 'butir_soal' => '<p>Soal pertama</p>']);
    $item2 = itemKartuGen($this->kartu, ['nomor' => 2, 'question_type' => 'esai', 'butir_soal' => '<p>Soal uraian</p>']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_from_kartu'), ['bank_id' => $this->bank->id])
        ->assertOk()
        ->assertJsonPath('data.dibuat', 2)
        ->assertJsonPath('data.dari_blueprint', 2)
        ->assertJsonPath('data.dari_ai', 0);

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(2)
        ->and($item1->fresh()->soal_id)->not->toBeNull()
        ->and($item2->fresh()->soal_id)->not->toBeNull()
        ->and($this->bank->fresh()->total_questions)->toBe(2);
});

test('generate massal mengisi item tanpa blueprint lewat AI sesuai batas', function () {
    config(['ai.gemini.api_key' => 'kunci-uji']);
    fakeGeminiSatuSoal();

    itemKartuGen($this->kartu, ['nomor' => 1, 'butir_soal' => '<p>Sudah blueprint</p>']);
    $kosong1 = itemKartuGen($this->kartu, ['nomor' => 2, 'butir_soal' => null, 'materi' => ' Pecahan ']);
    $kosong2 = itemKartuGen($this->kartu, ['nomor' => 3, 'butir_soal' => '   ', 'indikator_soal' => 'Menghitung']);

    // Batas 1: hanya satu item kosong yang digenerate AI per panggilan.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_from_kartu'), [
            'bank_id' => $this->bank->id,
            'batas_ai' => 1,
        ])
        ->assertOk()
        ->assertJsonPath('data.dibuat', 2)
        ->assertJsonPath('data.dari_blueprint', 1)
        ->assertJsonPath('data.dari_ai', 1)
        ->assertJsonPath('data.sisa_ai', 1);

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(2);

    // Panggilan ulang melanjutkan sisa item AI.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_from_kartu'), [
            'bank_id' => $this->bank->id,
            'batas_ai' => 5,
        ])
        ->assertOk()
        ->assertJsonPath('data.dibuat', 1)
        ->assertJsonPath('data.dari_ai', 1)
        ->assertJsonPath('data.sisa_ai', 0);

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(3)
        ->and($kosong1->fresh()->soal_id)->not->toBeNull()
        ->and($kosong2->fresh()->soal_id)->not->toBeNull();
});

test('generate massal tidak menduplikasi butir yang sudah tertaut ke bank', function () {
    $item = itemKartuGen($this->kartu, ['nomor' => 1, 'butir_soal' => '<p>Blueprint</p>']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_from_kartu'), ['bank_id' => $this->bank->id])
        ->assertOk()
        ->assertJsonPath('data.dibuat', 1);

    $soalId = $item->fresh()->soal_id;

    // Panggilan kedua: item sudah tertaut ke soal bank ini → dilewati.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_from_kartu'), ['bank_id' => $this->bank->id])
        ->assertOk()
        ->assertJsonPath('data.dibuat', 0)
        ->assertJsonPath('data.sudah_ada', 1);

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(1)
        ->and($item->fresh()->soal_id)->toBe($soalId);
});

test('generate massal menolak bank tanpa kartu dan bank yang sedang dipakai ujian', function () {
    $bankLepas = QuestionBank::create([
        'code' => 'BANK-GEN-LEPAS',
        'name' => 'Bank Tanpa Kartu',
        'subject_id' => $this->mapel->id,
        'options_count' => 5,
        'total_questions' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_from_kartu'), ['bank_id' => $bankLepas->id])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    itemKartuGen($this->kartu, ['nomor' => 1]);

    ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Berjalan',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.generate_from_kartu'), ['bank_id' => $this->bank->id])
        ->assertStatus(422);

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(0);
});
