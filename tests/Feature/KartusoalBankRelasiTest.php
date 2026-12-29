<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\ExamType;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function relasiUser(string $username, string $role): User
{
    return User::create([
        'name' => ucfirst($username),
        'username' => $username,
        'email' => $username.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function relasiKartu(User $owner, array $attrs = []): Kartusoal
{
    return Kartusoal::create(array_merge([
        'judul' => 'Kisi-Kisi Matematika',
        'created_by' => $owner->id,
        'updated_by' => $owner->id,
        'status' => 'approved',
    ], $attrs));
}

beforeEach(function () {
    $this->admin = relasiUser('adminrelasi', 'admin');
    $this->guru = relasiUser('gurelasi', 'guru');
    $this->guruLain = relasiUser('gurelasi2', 'guru');

    $this->teacher = Teacher::create([
        'user_id' => $this->guru->id,
        'nip' => '199001010010',
        'name' => 'Gurelasi',
        'email' => 'gurelasi@sekolah.sch.id',
    ]);
    Teacher::create([
        'user_id' => $this->guruLain->id,
        'nip' => '199001010011',
        'name' => 'Gurelasi2',
        'email' => 'gurelasi2@sekolah.sch.id',
    ]);

    $this->subject = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
    $this->subjectSepi = Subject::create(['code' => 'FIS', 'name' => 'Fisika']);
    $this->year = AcademicYear::create(['year' => '2026/2027', 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->year->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
    $this->examType = ExamType::create(['code' => 'UTS', 'name' => 'UTS', 'is_active' => true]);

    $this->tujuan = CapaianPembelajaran::create([
        'kode' => 'CP-001',
        'deskripsi' => 'Menyelesaikan operasi bilangan bulat',
        'tingkat' => 'C3',
        'mapel_id' => $this->subject->id,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-RELASI-01',
        'name' => 'Bank Soal Matematika',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->year->id,
        'academic_semester_id' => $this->semester->id,
        'exam_type_id' => $this->examType->id,
        'level' => '10',
        'is_active' => true,
    ]);

    $this->soalPg = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => '2 + 2 = ?',
        'options' => ['A' => '3', 'B' => '4', 'C' => '5'],
        'answer_key' => ['B'],
        'weight' => 1.0,
        'bloom_level' => 'C2',
    ]);

    $this->soalEsai = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'esai',
        'number' => 2,
        'content' => 'Jelaskan sifat komutatif.',
        'options' => [],
        'answer_key' => ['a + b = b + a'],
        'weight' => 2.0,
        'bloom_level' => 'C4',
    ]);
});

/**
 * Peta lengkap kartu soal approved milik guru dengan 2 PG + 1 Esai.
 */
function relasiKartuLengkap($ctx): Kartusoal
{
    $kartu = relasiKartu($ctx->guru, [
        'subject_id' => $ctx->subject->id,
        'teacher_id' => $ctx->teacher->id,
        'academic_year_id' => $ctx->year->id,
        'academic_semester_id' => $ctx->semester->id,
        'exam_type_id' => $ctx->examType->id,
        'level' => '10',
    ]);

    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $ctx->bank->id,
        'soal_id' => $ctx->soalPg->id,
        'question_type' => 'pg',
        'tujuan_pembelajaran_id' => $ctx->tujuan->id,
        'nomor' => 1,
        'materi' => 'Bilangan Bulat',
        'indikator_soal' => 'Disajikan operasi penjumlahan, siswa menentukan hasil',
        'level_kognitif' => 'C3',
        'tingkat_kesulitan' => 2,
        'estimated_minutes' => 5,
    ]);

    $pg2 = Question::create([
        'question_bank_id' => $ctx->bank->id,
        'question_type' => 'pg',
        'number' => 3,
        'content' => '7 - 4 = ?',
        'options' => ['A' => '1', 'B' => '2', 'C' => '3'],
        'answer_key' => ['C'],
        'weight' => 1.0,
        'bloom_level' => 'C1',
    ]);

    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $ctx->bank->id,
        'soal_id' => $pg2->id,
        'question_type' => 'pg',
        'tujuan_pembelajaran_id' => $ctx->tujuan->id,
        'nomor' => 2,
        'materi' => 'Bilangan Bulat',
        'indikator_soal' => 'Disajikan operasi pengurangan, siswa menentukan hasil',
        'level_kognitif' => 'C2',
        'estimated_minutes' => 4,
    ]);

    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $ctx->bank->id,
        'soal_id' => $ctx->soalEsai->id,
        'question_type' => 'esai',
        'tujuan_pembelajaran_id' => $ctx->tujuan->id,
        'nomor' => 3,
        'materi' => 'Sifat Operasi',
        'indikator_soal' => 'Siswa menjelaskan sifat komutatif',
        'level_kognitif' => 'C4',
        'estimated_minutes' => 10,
    ]);

    return $kartu;
}

/* ------------------------------------------------------------------
 | Bank Soal ↔ Kartu Soal
 ------------------------------------------------------------------ */

test('bank soal menolak kartu soal yang belum disetujui', function () {
    $kartu = relasiKartu($this->admin, [
        'status' => 'draft',
        'subject_id' => $this->subject->id,
    ]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $this->soalPg->id,
        'nomor' => 1,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.store'), [
            'code' => 'BANK-DRAFT',
            'name' => 'Bank dari kartu draft',
            'kartu_soal_id' => $kartu->id,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['kartu_soal_id']);

    expect(QuestionBank::where('code', 'BANK-DRAFT')->exists())->toBeFalse();
});

test('bank soal menolak kartu soal tanpa item rencana', function () {
    $kartu = relasiKartu($this->admin, ['subject_id' => $this->subject->id]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.store'), [
            'code' => 'BANK-KOSONG',
            'name' => 'Bank tanpa item',
            'kartu_soal_id' => $kartu->id,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['kartu_soal_id']);
});

test('guru tidak dapat mengikat kartu soal milik guru lain', function () {
    $kartu = relasiKartuLengkap($this);
    $kartu->update(['created_by' => $this->guruLain->id]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.store'), [
            'code' => 'BANK-MILIK-LAIN',
            'name' => 'Bank guru lain',
            'kartu_soal_id' => $kartu->id,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['kartu_soal_id']);
});

test('bank soal menolak mapel yang berbeda dari kartu soal', function () {
    $kartu = relasiKartuLengkap($this);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.store'), [
            'code' => 'BANK-BEDA-MAPEL',
            'name' => 'Bank beda mapel',
            'subject_id' => $this->subjectSepi->id,
            'kartu_soal_id' => $kartu->id,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['subject_id']);
});

test('guru ditolak saat mapel kartu soal belum memiliki tujuan pembelajaran', function () {
    $kartu = relasiKartu($this->guru, [
        'subject_id' => $this->subjectSepi->id,
        'teacher_id' => $this->teacher->id,
    ]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $this->soalPg->id,
        'nomor' => 1,
    ]);

    $response = $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.store'), [
            'code' => 'BANK-TANPA-TP',
            'name' => 'Bank tanpa TP',
            'kartu_soal_id' => $kartu->id,
        ]);

    $response->assertStatus(422)->assertJsonValidationErrors(['subject_id']);
    expect(collect($response->json('errors.subject_id'))->implode(' '))
        ->toContain('Tujuan Pembelajaran');
});

test('bank soal mewarisi peta kartu soal saat field periode dikosongkan', function () {
    $kartu = relasiKartuLengkap($this);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.store'), [
            'code' => 'BANK-WARIS',
            'name' => 'Bank warisan peta',
            'kartu_soal_id' => $kartu->id,
        ])
        ->assertStatus(201);

    $bank = QuestionBank::where('code', 'BANK-WARIS')->firstOrFail();

    expect((int) $bank->subject_id)->toBe((int) $this->subject->id)
        ->and((int) $bank->exam_type_id)->toBe((int) $this->examType->id)
        ->and((int) $bank->academic_year_id)->toBe((int) $this->year->id)
        ->and((int) $bank->academic_semester_id)->toBe((int) $this->semester->id);
});

/* ------------------------------------------------------------------
 | Kuota per jenis soal
 ------------------------------------------------------------------ */

test('guru dibatasi kuota jenis soal sesuai kartu soal', function () {
    $kartu = relasiKartuLengkap($this);
    $bank = QuestionBank::create([
        'code' => 'BANK-KUOTA',
        'name' => 'Bank Kuota',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'kartu_soal_id' => $kartu->id,
        'level' => '10',
        'is_active' => true,
    ]);

    // Kartu hanya merencanakan 1 esai; guru mencoba menambah esai ke-2.
    Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => 'esai',
        'number' => 1,
        'content' => 'Esai pertama',
        'answer_key' => ['kunci'],
        'weight' => 1.0,
    ]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 2,
            'jenis' => 5,
            'soal' => 'Esai kedua yang melanggar kuota',
            'rubrik' => 'kunci esai',
        ])
        ->assertStatus(422)
        ->assertJsonPath('status', false);

    expect(Question::where('question_bank_id', $bank->id)->count())->toBe(1);
});

test('guru ditolak menambah jenis soal yang tidak direncanakan kartu soal', function () {
    $kartu = relasiKartuLengkap($this);
    $bank = QuestionBank::create([
        'code' => 'BANK-TIPE-BARU',
        'name' => 'Bank Tipe Baru',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'kartu_soal_id' => $kartu->id,
        'level' => '10',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 1,
            'jenis' => 3,
            'soal' => 'Soal menjodohkan tanpa rencana',
            'matching_pairs' => ['left' => ['a'], 'right' => ['b']],
        ]);

    $response->assertStatus(422)->assertJsonPath('status', false);
    expect($response->json('message'))->toContain('belum memiliki item rencana');
});

test('kuota tidak membatasi admin', function () {
    $kartu = relasiKartuLengkap($this);
    $bank = QuestionBank::create([
        'code' => 'BANK-ADMIN-KUOTA',
        'name' => 'Bank Admin',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'kartu_soal_id' => $kartu->id,
        'level' => '10',
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 1,
            'jenis' => 1,
            'soal' => 'Soal PG tambahan oleh admin',
            'opsi_a' => 'A1',
            'opsi_b' => 'B1',
            'opsi_c' => 'C1',
            'jawaban' => 'A',
        ])
        ->assertStatus(200)
        ->assertJsonPath('status', true);
});

test('tujuan pembelajaran lintas mapel ditolak saat menyimpan butir', function () {
    $tujuanLain = CapaianPembelajaran::create([
        'kode' => 'CP-999',
        'deskripsi' => 'Tujuan mapel lain',
        'mapel_id' => $this->subjectSepi->id,
    ]);

    $kartu = relasiKartuLengkap($this);
    $bank = QuestionBank::create([
        'code' => 'BANK-TP-SALAH',
        'name' => 'Bank TP Salah',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'kartu_soal_id' => $kartu->id,
        'level' => '10',
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 1,
            'jenis' => 1,
            'soal' => 'Soal dengan TP mapel lain',
            'opsi_a' => 'A',
            'opsi_b' => 'B',
            'jawaban' => 'A',
            'tujuan_pembelajaran_id' => $tujuanLain->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('status', false);
});

/* ------------------------------------------------------------------
 | Generate Bank dari Kartu Soal
 ------------------------------------------------------------------ */

test('generate bank menyalin peta, tujuan, dan kuota kartu soal', function () {
    $kartu = relasiKartuLengkap($this);

    $response = $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.generate_bank', ['id' => $kartu->id]), [
            'bank_kode' => 'BANK-GEN-01',
            'bank_nama' => 'Bank Hasil Generate',
            'subtes_code' => 'MTK-A',
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Berhasil membuat Bank Soal (BANK-GEN-01) dengan 3 butir soal.');

    $bankId = $response->json('bank_id');
    $bank = QuestionBank::findOrFail($bankId);

    expect((int) $bank->subject_id)->toBe((int) $this->subject->id)
        ->and((int) $bank->academic_year_id)->toBe((int) $this->year->id)
        ->and((int) $bank->academic_semester_id)->toBe((int) $this->semester->id)
        ->and((int) $bank->exam_type_id)->toBe((int) $this->examType->id)
        ->and($bank->level)->toBe('10')
        ->and((int) $bank->kartu_soal_id)->toBe((int) $kartu->id)
        ->and((int) $bank->teacher_id)->toBe((int) $this->teacher->id)
        ->and($bank->subtes_code)->toBe('MTK-A')
        ->and((int) $bank->total_questions)->toBe(3)
        ->and((int) $bank->total_displayed)->toBe(3);

    expect($bank->quota_config['jml_pg'])->toBe(2)
        ->and($bank->quota_config['tampil_pg'])->toBe(2)
        ->and($bank->quota_config['bobot_pg'])->toBe(0)
        ->and($bank->quota_config['bobot_esai'])->toBe(0)
        ->and($bank->quota_config['jml_esai'])->toBe(1)
        ->and($bank->quota_config['jml_jodohkan'])->toBe(0);

    $esai = Question::where('question_bank_id', $bank->id)->where('question_type', 'esai')->firstOrFail();
    expect((int) $esai->tujuan_pembelajaran_id)->toBe((int) $this->tujuan->id)
        ->and($esai->bloom_level)->toBe('C4')
        ->and($esai->content)->toBe('Jelaskan sifat komutatif.')
        ->and($esai->competency_target)->toBe('Siswa menjelaskan sifat komutatif');

    $this->assertDatabaseHas('cbt_kartu_soal_audit', [
        'kartu_soal_id' => $kartu->id,
        'aksi' => 'GENERATE_BANK',
    ]);
});

test('generate bank menolak kartu soal draft untuk guru', function () {
    $kartu = relasiKartuLengkap($this);
    $kartu->update(['status' => 'draft']);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.generate_bank', ['id' => $kartu->id]), [
            'bank_kode' => 'BANK-GEN-DRAFT',
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('status_kartu', 'draft');

    expect(QuestionBank::where('code', 'BANK-GEN-DRAFT')->exists())->toBeFalse();
});

test('generate bank menolak kode yang sudah dipakai', function () {
    $kartu = relasiKartuLengkap($this);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.generate_bank', ['id' => $kartu->id]), [
            'bank_kode' => 'BANK-RELASI-01',
        ])
        ->assertStatus(409)
        ->assertJsonPath('success', false);
});

test('generate bank melewatkan butir sumber yang sudah dihapus', function () {
    $kartu = relasiKartuLengkap($this);
    $this->soalEsai->delete();

    $response = $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.generate_bank', ['id' => $kartu->id]), [
            'bank_kode' => 'BANK-GEN-SKIP',
        ]);

    $response->assertStatus(200)->assertJsonPath('success', true);

    $bank = QuestionBank::where('code', 'BANK-GEN-SKIP')->firstOrFail();
    expect((int) $bank->total_questions)->toBe(2)
        ->and($bank->quota_config['jml_pg'])->toBe(2)
        ->and($bank->quota_config['jml_esai'])->toBe(0);
});

/* ------------------------------------------------------------------
 | Editor bank soal ↔ Tujuan Pembelajaran
 ------------------------------------------------------------------ */

test('editor bank soal menyediakan pilihan tujuan pembelajaran sesuai mapel', function () {
    CapaianPembelajaran::create([
        'kode' => 'CP-888',
        'deskripsi' => 'Tujuan mapel lain',
        'mapel_id' => $this->subjectSepi->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $this->bank->id, 'no' => 1]))
        ->assertStatus(200)
        ->assertSee('name="tujuan_pembelajaran_id"', false)
        ->assertSee('CP-001')
        ->assertDontSee('CP-888');
});

test('tujuan pembelajaran tersimpan saat guru menyimpan butir soal', function () {
    $kartu = relasiKartuLengkap($this);
    $bank = QuestionBank::create([
        'code' => 'BANK-TP-SIMPAN',
        'name' => 'Bank TP',
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'kartu_soal_id' => $kartu->id,
        'level' => '10',
        'is_active' => true,
    ]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 1,
            'jenis' => 1,
            'soal' => 'Soal PG dengan tujuan pembelajaran',
            'opsi_a' => 'A',
            'opsi_b' => 'B',
            'opsi_c' => 'C',
            'jawaban' => 'B',
            'tujuan_pembelajaran_id' => $this->tujuan->id,
        ])
        ->assertStatus(200)
        ->assertJsonPath('status', true);

    $question = Question::where('question_bank_id', $bank->id)->where('number', 1)->firstOrFail();
    expect((int) $question->tujuan_pembelajaran_id)->toBe((int) $this->tujuan->id);
});

/* ------------------------------------------------------------------
 | Cetak Kartu Soal
 ------------------------------------------------------------------ */

test('cetak kartu soal menampilkan peta, tujuan, dan butir soal', function () {
    $kartu = relasiKartuLengkap($this);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf', ['id' => $kartu->id]))
        ->assertStatus(200)
        ->assertSee('KISI-KISI PENULISAN SOAL UJIAN', false)
        ->assertSee('Matematika')
        ->assertSee('UTS')
        ->assertSee('2026/2027')
        ->assertSee('Ganjil')
        ->assertSee('CP-001')
        ->assertSee('Menyelesaikan operasi bilangan bulat')
        ->assertSee('Bilangan Bulat')
        ->assertSee('Uraian / Essay')
        ->assertSee('2 + 2 = ?')
        ->assertSee('Kunci Jawaban:', false)
        ->assertSee('19 Menit');
});

/** Bank yang lahir dari kartu ini — itu yang dihitung sebagai paket oleh layar cetak. */
function paketBank($ctx, Kartusoal $kartu, array $attrs = []): QuestionBank
{
    return QuestionBank::create(array_merge([
        'code' => 'PAKET-'.strtoupper(Str::random(6)),
        'name' => 'Paket Soal',
        'subject_id' => $ctx->subject->id,
        'teacher_id' => $ctx->teacher->id,
        'academic_year_id' => $ctx->year->id,
        'academic_semester_id' => $ctx->semester->id,
        'exam_type_id' => $ctx->examType->id,
        'level' => '10',
        'kartu_soal_id' => $kartu->id,
        'is_active' => true,
    ], $attrs));
}

test('cetak paket bersumber dari butir bank paket itu, bukan seluruh kartu', function () {
    $kartu = relasiKartuLengkap($this);
    $paket = paketBank($this, $kartu, ['code' => 'PAKET-UJIAN-A', 'name' => 'Paket Ujian A']);

    // Butir milik paket: satu soal baru yang tidak ada di item kisi lain.
    $soalPaket = Question::create([
        'question_bank_id' => $paket->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => 'Ibu membeli 5 apel lalu memberi 2.',
        'options' => ['A' => '2', 'B' => '3', 'C' => '4'],
        'answer_key' => ['B'],
        'bloom_level' => 'C3',
    ]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $paket->id,
        'soal_id' => $soalPaket->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'materi' => 'Bilangan Bulat',
        'indikator_soal' => 'Siswa menentukan sisa benda',
        'level_kognitif' => 'C3',
        'estimated_minutes' => 4,
    ]);

    $warta = $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf_paket', ['id' => $kartu->id, 'bank' => $paket->id]))
        ->assertStatus(200)
        ->assertSee('PAKET A', false)
        ->assertSee('Paket Ujian A', false)
        ->assertSee('PAKET-UJIAN-A')
        ->assertSee('Ibu membeli 5 apel lalu memberi 2.')
        ->assertSee('1 Soal')
        ->assertSee('4 Menit');

    // Butir kartu yang tidak menjadi isi paket ini tidak boleh ikut tercetak.
    $warta->assertDontSee('7 - 4 = ?');
    $warta->assertDontSee('Jelaskan sifat komutatif.');
});

test('cetak paket memakai salinan butir bank saat item kisi hanya menunjuk bank lain', function () {
    $kartu = relasiKartuLengkap($this);

    // generateBank menyalin seluruh butir kisi ke bank baru milik kartu ini.
    $wartaJson = $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.generate_bank', ['id' => $kartu->id]), [
            'bank_kode' => 'PAKET-SALINAN',
            'bank_nama' => 'Paket Salinan',
        ])
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->json();

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf_paket', ['id' => $kartu->id, 'bank' => $wartaJson['bank_id']]))
        ->assertStatus(200)
        ->assertSee('PAKET A', false)
        ->assertSee('3 Soal')
        ->assertSee('2 + 2 = ?')
        ->assertSee('7 - 4 = ?')
        ->assertSee('Jelaskan sifat komutatif.')
        ->assertSee('Disajikan operasi penjumlahan, siswa menentukan hasil');
});

test('cetak paket menolak bank yang bukan milik kartu ini', function () {
    $kartu = relasiKartuLengkap($this);

    // Bank sumber butir bukan paket kartu (kartu_soal_id null).
    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf_paket', ['id' => $kartu->id, 'bank' => $this->bank->id]))
        ->assertStatus(404);

    $punyaKartuLain = paketBank($this, relasiKartu($this->admin, ['subject_id' => $this->subject->id]));

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf_paket', ['id' => $kartu->id, 'bank' => $punyaKartuLain->id]))
        ->assertStatus(404);
});

test('huruf paket dibaca dari pola kode atau nama, sisanya berurutan', function () {
    $kartu = relasiKartu($this->admin, ['subject_id' => $this->subject->id]);

    $asing = paketBank($this, $kartu, ['code' => 'MTK-XI-2', 'name' => 'Bank tanpa pola']);
    $berpola = paketBank($this, $kartu, ['code' => 'EKONOMI-XI-A', 'name' => 'Bank berpola']);

    $daftar = collect($kartu->paketBanks())->keyBy('id');

    // 'EKONOMI-XI-A' → huruf eksplisit A; 'MTK-XI-2' tidak berpola → huruf berurutan.
    expect($daftar[$berpola->id]['letter'])->toBe('A')
        ->and($daftar[$asing->id]['letter'])->toBe('B');

    $olehNama = paketBank($this, $kartu, ['code' => 'BANK-NAMA-1', 'name' => 'Paket Soal C - Try Out']);
    $kartu->unsetRelation('questionBanks');
    $daftar = collect($kartu->paketBanks())->keyBy('id');

    expect($daftar[$olehNama->id]['letter'])->toBe('C')
        ->and($daftar[$olehNama->id]['label'])->toBe('Try Out');
});

test('cetak paket kosong memberi tahu bahwa paket belum berisi butir', function () {
    $kartu = relasiKartu($this->admin, ['subject_id' => $this->subject->id]);
    $paket = paketBank($this, $kartu, ['code' => 'PAKET-KOSONG']);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf_paket', ['id' => $kartu->id, 'bank' => $paket->id]))
        ->assertStatus(200)
        ->assertSee('PAKET A', false)
        ->assertSee('belum berisi butir soal', false)
        ->assertSee('0 Soal');
});

test('daftar cetak di layar detail menyediakan satu tautan per paket', function () {
    $kartu = relasiKartu($this->admin, ['subject_id' => $this->subject->id]);
    $paket = paketBank($this, $kartu, ['code' => 'PAKET-DETAIL', 'name' => 'Paket Detail']);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $kartu->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertSee(route('cbt.kartu_soal.print_pdf', $kartu->id), false)
        ->assertSee(route('cbt.kartu_soal.print_pdf_paket', ['id' => $kartu->id, 'bank' => $paket->id]), false)
        ->assertSee('Paket A', false)
        ->assertSee('PAKET-DETAIL');

    $laman = $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $kartu->id, 'view' => 'html']))
        ->content();

    // Menu cetak harus tetap dapat dibuka tanpa JavaScript: Alpine pada layout ini datang dari CDN,
    // jadi kontrol yang menyembunyikan tautan cetak dengan x-cloak akan hilang bersama Alpine-nya.
    //
    // probes dipilih dengan mencocokkan isinya, bukan "details pertama di halaman": sidebar kini
    // juga memakai <details> untuk grup menunya, jadi posisi tidak lagi stabil.
    $blok = [];
    preg_match_all('/<details\b[^>]*>(.*?)<\/details>/s', $laman, $blok);

    $menuCetak = collect($blok[1])
        ->first(fn ($isi) => str_contains($isi, route('cbt.kartu_soal.print_pdf', $kartu->id)));

    expect($menuCetak)->not->toBeNull('Layar detail tidak punya blok <details> berisi tautan cetak.');
    expect($menuCetak)->toContain(route('cbt.kartu_soal.print_pdf_paket', ['id' => $kartu->id, 'bank' => $paket->id]));
    expect($menuCetak)->not->toContain('x-cloak');

    $kartuLain = relasiKartu($this->admin, ['subject_id' => $this->subject->id]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $kartuLain->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertSee('Belum ada paket soal', false);
});

test('prefill kode paket pada layar detail menawarkan huruf berikutnya', function () {
    $kartu = relasiKartu($this->admin, ['subject_id' => $this->subject->id, 'judul' => 'Kisi PAS 1']);
    paketBank($this, $kartu, ['code' => 'PAKET-LAMA-A', 'name' => 'Paket Lama A']);

    $kode = 'PAKET-'.$kartu->id.'-'.date('Y').'-B';

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $kartu->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertSee('value="'.$kode.'"', false)
        ->assertSee('value="Paket Soal B - Kisi PAS 1"', false);

    // Huruf hasil prefill dibaca kembali oleh menu cetak sebagai B, bukan A yang bentrok.
    paketBank($this, $kartu, ['code' => $kode, 'name' => 'Paket Soal B - Kisi PAS 1']);
    $daftar = collect($kartu->fresh()->paketBanks())->keyBy('code');
    expect($daftar[$kode]['letter'])->toBe('B');
});

test('cetak kartu tanpa butir berhenti pada kisi-kisi', function () {
    $kartu = relasiKartu($this->admin, ['subject_id' => $this->subject->id]);

    // Collection eloquent tidak pernah "empty()" — cabang ini dulu tidak pernah tercapai.
    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf', ['id' => $kartu->id]))
        ->assertStatus(200)
        ->assertSee('Belum ada item soal', false)
        ->assertDontSee('Butir Soal No.');
});

test('cetak kartu memakai kop lengkap dari pengaturan aplikasi', function () {
    AppSetting::instance()->update([
        'school_name' => 'SMK NEGERI 1 KUPANG',
        'npsn' => '50212345',
        'address' => 'Jl. Merdeka 17',
        'headmaster_name' => 'Kepala Sungguh',
        'headmaster_nip' => '197001011995011001',
    ]);

    $kartu = relasiKartu($this->admin, ['subject_id' => $this->subject->id]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'isian',
        'nomor' => 1,
        'butir_soal' => 'Ibu kota Indonesia adalah ...',
        'jawaban_benar_json' => 'Jakarta',
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf', ['id' => $kartu->id]))
        ->assertStatus(200)
        ->assertSee('SMK NEGERI 1 KUPANG')
        ->assertSee('NPSN 50212345', false)
        ->assertSee('Jl. Merdeka 17')
        ->assertSee('Kepala Sungguh')
        ->assertSee('NIP. 197001011995011001', false)
        ->assertDontSee(str_repeat('.', 20));

    // Kunci isian dicetak apa adanya, bukan sebagai huruf opsi yang dibesarkan.
    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf', ['id' => $kartu->id]))
        ->assertSee('Kunci Jawaban:', false)
        ->assertSee('Jakarta', false)
        ->assertDontSee('JAKARTA');
});

test('cetak kisi memuat kode CP, materi pokok, dan ranah TP', function () {
    $tp = CapaianPembelajaran::create([
        'kode' => 'TP-RANAH-1',
        'deskripsi' => 'Menganalisis dampak pencemaran air',
        'kode_cp' => 'CP-EKONOMI-3',
        'materi_pokok' => 'Pencemaran Lingkungan',
        'tp_sikap' => 'Menunjukkan tanggung jawab terhadap lingkungan',
        'tp_keterampilan' => 'Menyajikan hasil analisis dalam laporan tertulis',
        'mapel_id' => $this->subject->id,
    ]);

    $kartu = relasiKartu($this->admin, ['subject_id' => $this->subject->id]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'esai',
        'tujuan_pembelajaran_id' => $tp->id,
        'nomor' => 1,
        'indikator_soal' => 'Siswa menjabarkan dampak pencemaran',
        'butir_soal' => 'Jelaskan dua dampak pencemaran air.',
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf', ['id' => $kartu->id]))
        ->assertStatus(200)
        ->assertSee('Kode CP / TP', false)
        ->assertSee('CP-EKONOMI-3')
        ->assertSee('TP-RANAH-1')
        ->assertSee('Pencemaran Lingkungan')
        ->assertSee('Menunjukkan tanggung jawab terhadap lingkungan')
        ->assertSee('Menyajikan hasil analisis dalam laporan tertulis')
        ->assertSee('Kode TP:', false)
        ->assertSee('Sikap', false)
        ->assertSee('Keterampilan', false);
});

test('cetak butir menjodohkan warisan matriks tetap menampilkan pasangannya', function () {
    // Nomor aktif unik per bank: bank uji sudah memakai nomor 1 dan 2, jadi butir
    // baru memakai nomor bebas berikutnya.
    $soal = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'jodohkan',
        'number' => (int) $this->bank->questions()->max('number') + 1,
        'content' => 'Pasangkan negara dengan ibukotanya.',
        'options' => [],
        'answer_key' => [
            'model' => '1',
            'type' => 'radio',
            'jawaban' => [['#', 'Jakarta', 'Bern'], ['Indonesia', '1', '0'], ['Swiss', '0', '1']],
        ],
    ]);

    $kartu = relasiKartu($this->admin, ['subject_id' => $this->subject->id]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $soal->id,
        'question_type' => 'jodohkan',
        'nomor' => 1,
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf', ['id' => $kartu->id]))
        ->assertStatus(200)
        ->assertSee('Pasangkan negara dengan ibukotanya.')
        ->assertSee('Swiss')
        ->assertSee('Bern')
        ->assertSee('Menjodohkan');
});

test('cetak butir benar/salah menampilkan kunci tiap pernyataan', function () {
    // Nomor aktif unik per bank: bank uji sudah memakai nomor 1 dan 2, jadi butir
    // baru memakai nomor bebas berikutnya.
    $soal = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pgkk',
        'number' => (int) $this->bank->questions()->max('number') + 1,
        'content' => 'Tentukan benar atau salah tiap pernyataan.',
        'options' => ['A' => 'Matahari adalah bintang', 'B' => 'Bulan adalah planet'],
        'answer_key' => ['A' => 'B', 'B' => 'S'],
    ]);

    $kartu = relasiKartu($this->admin, ['subject_id' => $this->subject->id]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $soal->id,
        'question_type' => 'pgkk',
        'nomor' => 1,
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf', ['id' => $kartu->id]))
        ->assertStatus(200)
        ->assertSee('Matahari adalah bintang')
        ->assertSee('Benar')
        ->assertSee('Salah')
        ->assertDontSee('Kunci Jawaban: B, S');
});

test('butir blueprint dapat ditambahkan tanpa menaut bank soal', function () {
    $kartu = relasiKartu($this->admin, ['status' => 'draft', 'subject_id' => $this->subject->id]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), [
            'question_type' => 'pg',
            'nomor' => 1,
            'materi' => 'Bilangan Bulat',
            'indikator_soal' => 'Disajikan operasi campuran, siswa menentukan hasil',
            'level_kognitif' => 'C3',
            'tujuan_pembelajaran_id' => $this->tujuan->id,
            'butir_soal' => '3 + 4 x 2 = ?',
            'opsi_json' => ['A' => '14', 'B' => '11', 'C' => '10'],
            'jawaban_benar_json' => 'B',
            'pembahasan' => 'Perkalian dikerjakan lebih dahulu.',
            'estimated_minutes' => 4,
        ])
        ->assertStatus(201)
        ->assertJsonPath('success', true);

    $item = KartusoalItem::where('kartu_soal_id', $kartu->id)->firstOrFail();
    expect($item->bank_id)->toBeNull()
        ->and($item->soal_id)->toBeNull()
        ->and($item->butir_soal)->toBe('3 + 4 x 2 = ?')
        ->and($item->jawaban_benar_json)->toBe(['B'])
        ->and($item->pembahasan)->toBe('Perkalian dikerjakan lebih dahulu.');

    $effective = $item->asQuestion();
    expect($effective->content)->toBe('3 + 4 x 2 = ?')
        ->and($effective->options)->toBe(['A' => '14', 'B' => '11', 'C' => '10'])
        ->and($effective->answer_key)->toBe(['B'])
        ->and($effective->question_type->value)->toBe('pg')
        ->and($effective->bloom_level)->toBe('C3')
        ->and((int) $effective->tujuan_pembelajaran_id)->toBe((int) $this->tujuan->id);
});

test('item tanpa tautan soal dan tanpa isi butir ditolak', function () {
    $kartu = relasiKartu($this->admin, ['status' => 'draft']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), [
            'nomor' => 1,
            'materi' => 'Bilangan Bulat',
        ])
        ->assertStatus(422)
        // Item kisi-kisi wajib punya indikator soal, tautan soal_id, atau butir soal.
        ->assertJsonValidationErrors('indikator_soal');

    expect(KartusoalItem::where('kartu_soal_id', $kartu->id)->count())->toBe(0);
});

test('generate bank menulis butir baru dari blueprint dan menautkan kembali', function () {
    $kartu = relasiKartuLengkap($this);

    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'tujuan_pembelajaran_id' => $this->tujuan->id,
        'nomor' => 4,
        'materi' => 'Bilangan Bulat',
        'indikator_soal' => 'Disajikan soal cerita, siswa menentukan hasil',
        'level_kognitif' => 'C4',
        'tingkat_kesulitan' => 3,
        'estimated_minutes' => 6,
        'butir_soal' => 'Ibu membeli 5 apel lalu diberikan 2. Sisa apel Ibu?',
        'opsi_json' => ['A' => '2', 'B' => '3', 'C' => '4'],
        'jawaban_benar_json' => ['raw' => 'B'],
    ]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.generate_bank', ['id' => $kartu->id]), [
            'bank_kode' => 'PAKET-BLUEPRINT-01',
            'bank_nama' => 'Paket Blueprint',
            'subtes_code' => 'MTK',
        ])
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $bank = QuestionBank::where('code', 'PAKET-BLUEPRINT-01')->firstOrFail();
    expect($bank->total_questions)->toBe(4)
        ->and($bank->quota_config['jml_pg'])->toBe(3);

    $baru = Question::where('question_bank_id', $bank->id)
        ->where('content', 'Ibu membeli 5 apel lalu diberikan 2. Sisa apel Ibu?')
        ->firstOrFail();

    expect($baru->number)->toBe(4)
        ->and($baru->question_type->value)->toBe('pg')
        ->and($baru->options)->toBe(['A' => '2', 'B' => '3', 'C' => '4'])
        ->and($baru->answer_key)->toBe(['B'])
        ->and($baru->difficulty)->toBe(3)
        ->and($baru->bloom_level)->toBe('C4')
        ->and($baru->competency_target)->toBe('Disajikan soal cerita, siswa menentukan hasil')
        ->and((int) $baru->tujuan_pembelajaran_id)->toBe((int) $this->tujuan->id);

    $itemBlueprint = KartusoalItem::where('kartu_soal_id', $kartu->id)->where('nomor', 4)->firstOrFail();
    expect((int) $itemBlueprint->bank_id)->toBe((int) $bank->id)
        ->and((int) $itemBlueprint->soal_id)->toBe((int) $baru->id);
});

test('cetak kartu soal menampilkan isi blueprint dan pembahasan', function () {
    $kartu = relasiKartu($this->admin, [
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->year->id,
        'academic_semester_id' => $this->semester->id,
        'exam_type_id' => $this->examType->id,
        'level' => '10',
    ]);

    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'esai',
        'tujuan_pembelajaran_id' => $this->tujuan->id,
        'nomor' => 1,
        'materi' => 'Sifat Operasi',
        'indikator_soal' => 'Siswa menuliskan sifat asosiatif',
        'level_kognitif' => 'C4',
        'estimated_minutes' => 8,
        'butir_soal' => 'Tuliskan sifat asosiatif pada penjumlahan.',
        'jawaban_benar_json' => '(a + b) + c = a + (b + c)',
        'pembahasan' => 'Pengelompokan tidak mengubah hasil.',
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf', ['id' => $kartu->id]))
        ->assertStatus(200)
        ->assertSee('Tuliskan sifat asosiatif pada penjumlahan.')
        ->assertSee('(a + b) + c = a + (b + c)')
        ->assertSee('Pengelompokan tidak mengubah hasil.')
        ->assertSee('Uraian / Essay');

    // Butir blueprint harus lebih dulu menjadi bank paket agar bisa dicetak per paket.
    $paketId = $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.generate_bank', ['id' => $kartu->id]), [
            'bank_kode' => 'PAKET-BLUEPRINT-CETAK',
            'bank_nama' => 'Paket Blueprint Cetak',
        ])
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->json('bank_id');

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.print_pdf_paket', ['id' => $kartu->id, 'bank' => $paketId]))
        ->assertStatus(200)
        ->assertSee('Paket Blueprint Cetak', false)
        ->assertSee('Tuliskan sifat asosiatif pada penjumlahan.')
        ->assertSee('Pengelompokan tidak mengubah hasil.');
});

test('halaman kisi-kisi menandai item blueprint yang belum masuk bank dan menyediakan tambah indikator', function () {
    $kartu = relasiKartu($this->admin, ['status' => 'draft']);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'indikator_soal' => 'Disajikan operasi campuran, siswa menentukan hasil',
        'butir_soal' => 'Butir hasil tulisan guru',
        'opsi_json' => ['A' => '1', 'B' => '2'],
        'jawaban_benar_json' => 'A',
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.show', ['id' => $kartu->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertSee('Indikator Kisi-kisi')
        ->assertSee('Disajikan operasi campuran, siswa menentukan hasil')
        // Item belum tertaut ke butir bank, jadi ditandai menunggu pengisian di Bank Soal.
        ->assertSee('Menunggu')
        ->assertSee('Tambah Indikator');
});

test('isi butir blueprint dapat diperbarui dan tautan lintas bank ditolak', function () {
    $kartu = relasiKartu($this->admin, ['status' => 'draft']);
    $item = KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Draf awal',
    ]);

    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.items.update', ['id' => $kartu->id, 'itemId' => $item->id]), [
            'butir_soal' => 'Versi revisi',
            'jawaban_benar_json' => 'A,C',
        ])
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $item->refresh();
    expect($item->butir_soal)->toBe('Versi revisi')
        ->and($item->jawaban_benar_json)->toBe(['A,C']);

    $soalBankLain = Question::create([
        'question_bank_id' => QuestionBank::create(['code' => 'BANK-LAIN-BP', 'name' => 'Bank Lain'])->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => 'Soal bank lain',
    ]);

    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.items.update', ['id' => $kartu->id, 'itemId' => $item->id]), [
            'bank_id' => $this->bank->id,
            'soal_id' => $soalBankLain->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
});
