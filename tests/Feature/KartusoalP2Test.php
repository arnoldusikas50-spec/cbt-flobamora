<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\ExamType;
use App\Models\Kartusoal;
use App\Models\KartusoalAudit;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function p2User(string $username, string $role): User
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

function p2Teacher(User $user, string $nip): Teacher
{
    return Teacher::create([
        'user_id' => $user->id,
        'nip' => $nip,
        'name' => $user->name,
        'email' => $user->email,
        'is_active' => true,
    ]);
}

function p2Kartu(User $owner, array $attrs = []): Kartusoal
{
    return Kartusoal::create(array_merge([
        'judul' => 'Kartu P2',
        'created_by' => $owner->id,
        'updated_by' => $owner->id,
        'status' => 'draft',
    ], $attrs));
}

function p2Item(Kartusoal $kartu, array $attrs = []): KartusoalItem
{
    return KartusoalItem::create(array_merge([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Butir contoh P2',
        'indikator_soal' => 'Indikator contoh P2',
    ], $attrs));
}

function p2Bank($ctx, Kartusoal $kartu, string $code, string $name): QuestionBank
{
    return QuestionBank::create([
        'code' => $code,
        'name' => $name,
        'subject_id' => $ctx->subject->id,
        'teacher_id' => $ctx->teacher->id,
        'academic_year_id' => $ctx->year->id,
        'academic_semester_id' => $ctx->semester->id,
        'exam_type_id' => $ctx->examType->id,
        'level' => '10',
        'kartu_soal_id' => $kartu->id,
        'is_active' => true,
    ]);
}

function p2Question(QuestionBank $bank, int $number, string $content): Question
{
    return Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => 'pg',
        'number' => $number,
        'content' => $content,
        'options' => ['A' => '1', 'B' => '2', 'C' => '3'],
        'answer_key' => ['A'],
        'weight' => 1.0,
        'bloom_level' => 'C2',
    ]);
}

beforeEach(function () {
    $this->admin = p2User('adminp2', 'admin');
    $this->reviewer = p2User('reviewerp2', 'admin');
    $this->guru = p2User('gurup2', 'guru');
    $this->teacher = p2Teacher($this->guru, '199200000001');

    $this->subject = Subject::create(['code' => 'P2-MTK', 'name' => 'Matematika']);
    $this->year = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->year->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
    $this->examType = ExamType::create(['code' => 'P2-UTS', 'name' => 'UTS', 'is_active' => true]);
});

test('reject: hanya peninjau lain, wajib catatan, tercatat audit, dan rejected dapat diperbaiki lalu diajukan ulang', function () {
    $kartu = p2Kartu($this->admin);
    p2Item($kartu);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.submit', ['id' => $kartu->id]))
        ->assertOk()
        ->assertJsonPath('data.status', 'submitted');

    // Guru bukan peninjau.
    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.reject', ['id' => $kartu->id]), ['catatan' => 'Tidak layak'])
        ->assertStatus(403);

    // Catatan penolakan wajib.
    $this->actingAs($this->reviewer)
        ->postJson(route('cbt.kartu_soal.reject', ['id' => $kartu->id]))
        ->assertStatus(422);
    $this->actingAs($this->reviewer)
        ->postJson(route('cbt.kartu_soal.reject', ['id' => $kartu->id]), ['catatan' => '   '])
        ->assertStatus(422);

    // Penyusun (pembuat kartu) tidak boleh menolak kartunya sendiri.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.reject', ['id' => $kartu->id]), ['catatan' => 'Tolak sendiri'])
        ->assertStatus(403);
    expect($kartu->fresh()->status)->toBe('submitted');

    // Peninjau lain menolak dengan catatan.
    $this->actingAs($this->reviewer)
        ->postJson(route('cbt.kartu_soal.reject', ['id' => $kartu->id]), ['catatan' => 'Indikator belum sesuai TP'])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected');

    $kartu->refresh();
    expect($kartu->status)->toBe('rejected')
        ->and($kartu->submitted_at)->toBeNull()
        ->and($kartu->approved_at)->toBeNull()
        ->and($kartu->approval_note)->toBe('Indikator belum sesuai TP');

    $this->assertDatabaseHas('cbt_kartu_soal_audit', [
        'kartu_soal_id' => $kartu->id,
        'aksi' => 'REJECT',
        'user_id' => $this->reviewer->id,
    ]);
    expect(KartusoalAudit::where('kartu_soal_id', $kartu->id)->where('aksi', 'REJECT')->count())->toBe(1);

    // UI detail & index menampilkan status Ditolak beserta catatannya.
    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $kartu->id]).'?view=html')
        ->assertOk()
        ->assertSee('Ditolak')
        ->assertSee('Catatan penolakan:')
        ->assertSee('Indikator belum sesuai TP');

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.index', ['status' => 'rejected']))
        ->assertOk()
        ->assertSee('Indikator belum sesuai TP');

    // workflow-check: peninjau melihat can_reject=false, pemilik bisa submit ulang.
    $this->actingAs($this->reviewer)
        ->getJson(route('cbt.kartu_soal.workflow_check', ['id' => $kartu->id]))
        ->assertOk()
        ->assertJsonPath('data.can_reject', false)
        ->assertJsonPath('data.can_approve', false)
        ->assertJsonPath('data.can_revise', false);

    $this->actingAs($this->admin)
        ->getJson(route('cbt.kartu_soal.workflow_check', ['id' => $kartu->id]))
        ->assertOk()
        ->assertJsonPath('data.can_edit', true)
        ->assertJsonPath('data.can_submit', true)
        ->assertJsonPath('data.can_approve', false)
        ->assertJsonPath('data.can_reject', false);

    // Kartu rejected dapat diperbaiki dan diajukan ulang.
    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.update', ['id' => $kartu->id]), ['judul' => 'Kartu P2 Diperbaiki'])
        ->assertOk();

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.submit', ['id' => $kartu->id]))
        ->assertOk()
        ->assertJsonPath('data.status', 'submitted');

    $kartu->refresh();
    expect($kartu->judul)->toBe('Kartu P2 Diperbaiki')
        ->and($kartu->status)->toBe('submitted')
        ->and($kartu->approval_note)->toBeNull();
});

test('reject ditolak 422 untuk status selain submitted', function () {
    foreach (['draft', 'revision', 'rejected', 'approved'] as $status) {
        $kartu = p2Kartu($this->admin, ['status' => $status]);

        $this->actingAs($this->reviewer)
            ->postJson(route('cbt.kartu_soal.reject', ['id' => $kartu->id]), ['catatan' => 'Tidak boleh'])
            ->assertStatus(422);

        expect($kartu->fresh()->status)->toBe($status);
    }
});

test('paketRows mencocokkan metadata per (bank_id, soal_id) tanpa bocor dari paket lain bernomor sama', function () {
    $kartu = p2Kartu($this->admin, [
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->year->id,
        'academic_semester_id' => $this->semester->id,
        'exam_type_id' => $this->examType->id,
        'level' => '10',
        'status' => 'approved',
    ]);
    $bankA = p2Bank($this, $kartu, 'P2-PAKET-A', 'Paket Soal A');
    $bankB = p2Bank($this, $kartu, 'P2-PAKET-B', 'Paket Soal B');

    $soalA = p2Question($bankA, 1, 'Soal milik paket A');
    $soalB = p2Question($bankB, 1, 'Soal milik paket B');

    p2Item($kartu, [
        'bank_id' => $bankA->id,
        'soal_id' => $soalA->id,
        'nomor' => 1,
        'materi' => 'Materi Paket A',
        'indikator_soal' => 'Indikator Paket A',
    ]);

    $kartu->load('items');

    $rowsA = $kartu->paketRows($bankA->id);
    expect($rowsA)->toHaveCount(1);
    expect($rowsA->first()->materi)->toBe('Materi Paket A');
    expect($rowsA->first()->soal->content)->toBe('Soal milik paket A');

    // Paket B belum punya item kisi bernomor 1; metadata paket A tidak boleh dipinjam.
    $rowsB = $kartu->paketRows($bankB->id);
    expect($rowsB)->toHaveCount(1);
    expect($rowsB->first()->materi)->toBeNull();
    expect($rowsB->first()->indikator_soal)->toBeNull();
    expect($rowsB->first()->soal->content)->toBe('Soal milik paket B');

    // Setelah paket B punya item sendiri di nomor yang sama, keduanya tetap terpisah.
    p2Item($kartu, [
        'bank_id' => $bankB->id,
        'soal_id' => $soalB->id,
        'nomor' => 1,
        'materi' => 'Materi Paket B',
        'indikator_soal' => 'Indikator Paket B',
    ]);

    $kartu->unsetRelation('items');
    $kartu->load('items');

    expect($kartu->paketRows($bankA->id)->first()->materi)->toBe('Materi Paket A');
    expect($kartu->paketRows($bankB->id)->first()->materi)->toBe('Materi Paket B');
});

test('cetak kartu soal bank memetakan metadata paket berdasarkan bank sendiri, bukan paket lain bernomor sama', function () {
    $kartu = p2Kartu($this->admin, [
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->year->id,
        'academic_semester_id' => $this->semester->id,
        'exam_type_id' => $this->examType->id,
        'level' => '10',
        'status' => 'approved',
    ]);
    $bankA = p2Bank($this, $kartu, 'P2-CETAK-A', 'Paket Cetak A');
    $bankB = p2Bank($this, $kartu, 'P2-CETAK-B', 'Paket Cetak B');

    $soalA = p2Question($bankA, 1, 'Soal cetak paket A');
    $soalB = p2Question($bankB, 1, 'Soal cetak paket B');

    p2Item($kartu, [
        'bank_id' => $bankA->id,
        'soal_id' => $soalA->id,
        'nomor' => 1,
        'materi' => 'Materi Cetak A',
        'indikator_soal' => 'Indikator Cetak A',
    ]);

    // Bank B belum punya item kisi: cetak bank B tidak boleh menampilkan materi/indikator paket A.
    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.cetak_kartu_soal', ['id' => $bankB->id, 'embed' => 1]))
        ->assertOk()
        ->assertSee('Soal cetak paket B')
        ->assertDontSee('Materi Cetak A')
        ->assertDontSee('Indikator Cetak A');

    // Setelah bank B punya item sendiri di nomor yang sama, masing-masing bank memakai metadatanya sendiri.
    p2Item($kartu, [
        'bank_id' => $bankB->id,
        'soal_id' => $soalB->id,
        'nomor' => 1,
        'materi' => 'Materi Cetak B',
        'indikator_soal' => 'Indikator Cetak B',
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.cetak_kartu_soal', ['id' => $bankA->id, 'embed' => 1]))
        ->assertOk()
        ->assertSee('Materi Cetak A')
        ->assertDontSee('Materi Cetak B');

    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.cetak_kartu_soal', ['id' => $bankB->id, 'embed' => 1]))
        ->assertOk()
        ->assertSee('Materi Cetak B')
        ->assertDontSee('Materi Cetak A');
});
