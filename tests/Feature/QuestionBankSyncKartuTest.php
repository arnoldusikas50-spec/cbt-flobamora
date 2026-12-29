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

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Sinkron Kartu',
        'username' => 'admin_sync_kartu',
        'email' => 'admin_sync_kartu@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->mapel = Subject::create(['code' => 'IPS-SYNC', 'name' => 'IPS']);
    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $this->kartu = Kartusoal::create([
        'judul' => 'Kisi Sinkron',
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'approved',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-SYNC-'.uniqid(),
        'name' => 'Bank Sinkron',
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'kartu_soal_id' => $this->kartu->id,
        'options_count' => 5,
        'total_questions' => 0,
        'is_active' => true,
    ]);
});

function itemKartu(Kartusoal $kartu, array $attr = []): KartusoalItem
{
    return KartusoalItem::create(array_merge([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => '<p>Butir dari kisi-kisi</p>',
        'indikator_soal' => 'Menjelaskan konsep',
    ], $attr));
}

test('sinkron menulis nomor, tipe, konten, opsi, dan kunci dari item kisi-kisi', function () {
    itemKartu($this->kartu, [
        'nomor' => 7,
        'question_type' => 'pgk',
        'butir_soal' => '<p>Pilih dua pernyataan benar</p>',
        'opsi_json' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga'],
        'jawaban_benar_json' => ['A', 'C'],
        'tingkat_kesulitan' => 3,
        'level_kognitif' => 'C4',
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.sync_kartu'), ['bank_id' => $this->bank->id])
        ->assertOk()
        ->assertJsonPath('bertambah', 1)
        ->assertJsonPath('sudah_ada', 0)
        ->assertJsonPath('tanpa_isi', 0);

    $soal = Question::where('question_bank_id', $this->bank->id)->firstOrFail();

    expect($soal->number)->toBe(7)
        ->and($soal->question_type->value)->toBe('pgk')
        ->and($soal->content)->toBe('<p>Pilih dua pernyataan benar</p>')
        ->and($soal->options)->toBe(['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga'])
        ->and($soal->answer_key)->toBe(['A', 'C'])
        ->and($soal->difficulty)->toBe(3)
        ->and($soal->bloom_level)->toBe('C4')
        ->and($this->bank->fresh()->total_questions)->toBe(1);

    // Butir kisi-kisi ditautkan ke soal hasil sinkron, sama seperti generator bank.
    expect($this->kartu->items()->firstOrFail()->soal_id)->toBe($soal->id);
});

test('nomor yang sudah terisi tidak ditimpa dan dilaporkan apa adanya', function () {
    itemKartu($this->kartu, ['nomor' => 4, 'butir_soal' => '<p>Rencana kisi-kisi</p>']);

    // Nomor aktif unik per bank: PG #4 sudah menempati nomor 4, jadi butir
    // kisi-kisi PG tidak boleh menimpanya.
    $punya = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 4,
        'content' => '<p>Hasil sunting guru</p>',
        'answer_key' => ['A'],
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.sync_kartu'), ['bank_id' => $this->bank->id])
        ->assertOk()
        ->assertJsonPath('bertambah', 0)
        ->assertJsonPath('sudah_ada', 1)
        ->assertJsonPath('message', 'Sinkronisasi selesai: 0 butir baru dibuat dari kisi-kisi. 1 nomor sudah terisi dan tidak diubah.');

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(1)
        ->and($punya->fresh()->content)->toBe('<p>Hasil sunting guru</p>')
        // Counter bank ikut disegarkan dari isi aktual — bukan dibiarkan 0.
        ->and($this->bank->fresh()->total_questions)->toBe(1);
});

test('nomor yang sama pada bucket jenis berbeda tidak saling menutupi', function () {
    itemKartu($this->kartu, ['nomor' => 4, 'butir_soal' => '<p>Rencana kisi-kisi PG</p>']);

    // Nomor aktif unik per bank: Esai #4 tetap di tempatnya, jadi PG hasil sinkron
    // mendapat nomor bebas berikutnya (5) dan item kisi-kisi ditautkan ke sana.
    Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'esai',
        'number' => 4,
        'content' => '<p>Esai guru</p>',
        'answer_key' => ['jawaban panjang'],
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.sync_kartu'), ['bank_id' => $this->bank->id])
        ->assertOk()
        ->assertJsonPath('bertambah', 1)
        ->assertJsonPath('sudah_ada', 0);

    $item = $this->kartu->items()->firstOrFail();
    $soalPg = Question::findOrFail($item->soal_id);

    expect(Question::where('question_bank_id', $this->bank->id)->orderBy('number')->pluck('number')->all())->toBe([4, 5])
        ->and($soalPg->number)->toBe(5)
        ->and($soalPg->question_type->value)->toBe('pg')
        ->and($this->bank->fresh()->total_questions)->toBe(2);
});

test('item kisi-kisi tanpa isi butir tidak menulis baris dan dilaporkan terpisah', function () {
    itemKartu($this->kartu, ['nomor' => 1, 'butir_soal' => '   ']);
    itemKartu($this->kartu, ['nomor' => 2, 'butir_soal' => '<p>Butir yang siap</p>']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.sync_kartu'), ['bank_id' => $this->bank->id])
        ->assertOk()
        ->assertJsonPath('bertambah', 1)
        ->assertJsonPath('tanpa_isi', 1);

    expect(Question::where('question_bank_id', $this->bank->id)->pluck('number')->all())->toBe([2])
        // Item kisi-kisi tanpa tingkat kesulitan: kolom difficulty NOT NULL, jadi nilai
        // default kolom (2) yang dipakai, bukan null yang membuat insert pecah.
        ->and(Question::where('question_bank_id', $this->bank->id)->firstOrFail()->difficulty)->toBe(2);
});

test('bank yang dipakai ujian aktif menolak sinkron dan tidak menambah butir', function () {
    itemKartu($this->kartu, ['nomor' => 1]);

    ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Sinkron',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.sync_kartu'), ['bank_id' => $this->bank->id])
        ->assertStatus(422)
        ->assertJson(['status' => false]);

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(0);
});

test('bank tanpa kartu induk ditolak sinkron', function () {
    $bankLepas = QuestionBank::create([
        'code' => 'BANK-SYNC-LEPAS',
        'name' => 'Bank Tanpa Kartu',
        'subject_id' => $this->mapel->id,
        'options_count' => 5,
        'total_questions' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.sync_kartu'), ['bank_id' => $bankLepas->id])
        ->assertStatus(422)
        ->assertJson(['message' => 'Bank soal ini belum dihubungkan dengan kartu soal.']);
});

test('kartu induk dibaca dari kolom judul, bukan title', function () {
    itemKartu($this->kartu, ['nomor' => 1]);

    // Kartusoal tidak punya kolom `title`; membaca yang tidak ada membuat kartu
    // selalu tampil sebagai teks cadangan dan guru tidak tahu kisi mana yang terhubung.
    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.detail', $this->bank->id))
        ->assertOk()
        ->assertSee('Kisi Sinkron', false)
        ->assertDontSee('Kartu Soal Terhubung', false);

    $this->actingAs($this->admin)
        ->getJson(route('cbt.question_banks.check_sync', $this->bank->id))
        ->assertOk()
        ->assertJsonPath('data.kartu_judul', 'Kisi Sinkron')
        ->assertJsonPath('data.kartu_items_count', 1)
        ->assertJsonPath('data.actual_questions_count', 0);
});
