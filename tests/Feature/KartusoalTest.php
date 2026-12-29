<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Kartu',
        'username' => 'adminkartu',
        'email' => 'adminkartu@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guruOwner = User::create([
        'name' => 'Guru Kartu',
        'username' => 'gurukartu',
        'email' => 'gurukartu@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->teacherOwner = Teacher::create([
        'user_id' => $this->guruOwner->id,
        'nip' => '199001010001',
        'name' => 'Guru Kartu',
        'email' => 'gurukartu@sekolah.sch.id',
    ]);

    $this->guruOther = User::create([
        'name' => 'Guru Lain Kartu',
        'username' => 'gurukartu2',
        'email' => 'gurukartu2@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    Teacher::create([
        'user_id' => $this->guruOther->id,
        'nip' => '199001010002',
        'name' => 'Guru Lain Kartu',
        'email' => 'gurukartu2@sekolah.sch.id',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-KARTU-01',
        'name' => 'Bank Soal Matematika',
        'teacher_id' => $this->teacherOwner->id,
        'level' => '10',
        'total_questions' => 0,
        'is_active' => true,
    ]);

    $this->q1 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => '2 + 2 = ?',
        'options' => ['A' => '3', 'B' => '4', 'C' => '5'],
        'answer_key' => 'B',
        'weight' => 1.0,
    ]);

    $this->q2 = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 2,
        'content' => '5 - 3 = ?',
        'options' => ['A' => '1', 'B' => '2', 'C' => '3'],
        'answer_key' => 'B',
        'weight' => 1.0,
    ]);
});

test('admin creates kartu soal and adds items (FR-QB-07)', function () {
    $response = $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.store'), [
            'judul' => 'Kisi-Kisi UTS Matematika',
            'deskripsi' => 'Kisi-kisi untuk ujian semester genap',
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.judul', 'Kisi-Kisi UTS Matematika')
        ->assertJsonPath('data.status', 'draft');

    $kartu = Kartusoal::where('judul', 'Kisi-Kisi UTS Matematika')->first();
    expect($kartu)->not->toBeNull()
        ->and($kartu->created_by)->toBe($this->admin->id);

    // Add items
    $r1 = $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), [
            'bank_id' => $this->bank->id,
            'soal_id' => $this->q1->id,
            'nomor' => 1,
        ]);
    $r1->assertStatus(201)->assertJsonPath('success', true);

    $r2 = $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), [
            'bank_id' => $this->bank->id,
            'soal_id' => $this->q2->id,
            'nomor' => 2,
        ]);
    $r2->assertStatus(201);

    expect(KartusoalItem::where('kartu_soal_id', $kartu->id)->count())->toBe(2);
    $this->assertDatabaseHas('cbt_kartu_soal_audit', [
        'kartu_soal_id' => $kartu->id,
        'aksi' => 'ADD_ITEM',
    ]);
});

test('guru owner manages own kartu soal; other guru forbidden', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Kartu Guru',
        'deskripsi' => 'Sendiri',
        'created_by' => $this->guruOwner->id,
        'updated_by' => $this->guruOwner->id,
        'status' => 'draft',
    ]);

    // Guru owner can update
    $this->actingAs($this->guruOwner)
        ->put(route('cbt.kartu_soal.update', ['id' => $kartu->id]), [
            'judul' => 'Kartu Guru Diupdate',
        ])
        ->assertStatus(200);

    // Guru other cannot update
    $this->actingAs($this->guruOther)
        ->put(route('cbt.kartu_soal.update', ['id' => $kartu->id]), [
            'judul' => 'Hack',
        ])
        ->assertStatus(403);

    // Guru other cannot add item
    $this->actingAs($this->guruOther)
        ->post(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), [
            'bank_id' => $this->bank->id,
            'soal_id' => $this->q1->id,
        ])
        ->assertStatus(403);
});

test('soal from different bank cannot be added', function () {
    $otherBank = QuestionBank::create([
        'code' => 'BANK-OTHER',
        'name' => 'Bank Lain',
        'teacher_id' => $this->teacherOwner->id,
        'level' => '10',
        'total_questions' => 0,
        'is_active' => true,
    ]);
    $qOther = Question::create([
        'question_bank_id' => $otherBank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => 'Soal bank lain',
        'answer_key' => 'A',
    ]);

    $kartu = Kartusoal::create([
        'judul' => 'Test',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);

    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), [
            'bank_id' => $this->bank->id,
            'soal_id' => $qOther->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
});

test('approved kartu cannot be edited or items changed', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Approved',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'approved',
    ]);

    $this->actingAs($this->admin)
        ->put(route('cbt.kartu_soal.update', ['id' => $kartu->id]), [
            'judul' => 'Diubah',
        ])
        ->assertStatus(422);

    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), [
            'bank_id' => $this->bank->id,
            'soal_id' => $this->q1->id,
        ])
        ->assertStatus(422);
});

test('workflow: submit → approve → cancel → revise flow (FR-QB-07)', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Workflow',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $this->q1->id,
        'nomor' => 1,
    ]);

    // Submit
    $r = $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.submit', ['id' => $kartu->id]));
    $r->assertStatus(200)->assertJsonPath('data.status', 'submitted');

    $kartu->refresh();
    expect($kartu->status)->toBe('submitted');

    // Pemisahan tugas: admin pembuat tidak boleh menyetujui kartunya sendiri.
    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.approve', ['id' => $kartu->id]))
        ->assertStatus(403);

    $reviewer = User::create([
        'name' => 'Admin Peninjau',
        'username' => 'adminpeninjau',
        'email' => 'adminpeninjau@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    // Approve oleh peninjau lain
    $r = $this->actingAs($reviewer)
        ->post(route('cbt.kartu_soal.approve', ['id' => $kartu->id]));
    $r->assertStatus(200)->assertJsonPath('data.status', 'approved');

    $kartu->refresh();
    expect($kartu->status)->toBe('approved')
        ->and($kartu->approved_at)->not->toBeNull()
        ->and($kartu->submitted_at)->toBeNull();

    // Cancel approval
    $r = $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.cancel_approval', ['id' => $kartu->id]));
    $r->assertStatus(200)->assertJsonPath('data.status', 'draft');

    // Submit again then return for revision
    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.submit', ['id' => $kartu->id]));
    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.return_revision', ['id' => $kartu->id]))
        ->assertStatus(422);
    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.return_revision', ['id' => $kartu->id]), ['catatan' => 'Perbaiki butir 1'])
        ->assertStatus(200)
        ->assertJsonPath('data.status', 'revision');

    $kartu->refresh();
    expect($kartu->approval_note)->toBe('Perbaiki butir 1');

    $kartu->refresh();
    expect($kartu->status)->toBe('revision');

    // Audit trail exists
    $this->assertDatabaseHas('cbt_kartu_soal_audit', [
        'kartu_soal_id' => $kartu->id,
        'aksi' => 'SUBMIT',
    ]);
    $this->assertDatabaseHas('cbt_kartu_soal_audit', [
        'kartu_soal_id' => $kartu->id,
        'aksi' => 'APPROVE',
    ]);
});

test('workflow check returns correct permissions', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Check',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'submitted',
    ]);

    $r = $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.workflow_check', ['id' => $kartu->id]));

    // Admin pembuat bukan penyetuju sah (SoD).
    $r->assertStatus(200)
        ->assertJsonPath('data.status', 'submitted')
        ->assertJsonPath('data.can_approve', false)
        ->assertJsonPath('data.can_edit', false)
        ->assertJsonPath('data.can_submit', false);

    $reviewer = User::create([
        'name' => 'Admin Peninjau Cek',
        'username' => 'adminpeninjaucek',
        'email' => 'adminpeninjaucek@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->actingAs($reviewer)
        ->get(route('cbt.kartu_soal.workflow_check', ['id' => $kartu->id]))
        ->assertStatus(200)
        ->assertJsonPath('data.can_approve', true)
        ->assertJsonPath('data.can_revise', true);
});

test('reorder items', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Reorder',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);
    $i1 = KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $this->q1->id,
        'nomor' => 1,
    ]);
    $i2 = KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $this->q2->id,
        'nomor' => 2,
    ]);

    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.items.reorder', ['id' => $kartu->id]), [
            'items' => [
                ['id' => $i2->id, 'nomor' => 1],
                ['id' => $i1->id, 'nomor' => 2],
            ],
        ])
        ->assertStatus(200);

    $i1->refresh();
    $i2->refresh();
    expect($i1->nomor)->toBe(2)
        ->and($i2->nomor)->toBe(1);
});

test('print pdf returns kartu with items', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Print',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'approved',
    ]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $this->q1->id,
        'nomor' => 1,
    ]);

    $this->actingAs($this->admin)
        ->getJson(route('cbt.kartu_soal.print_pdf', ['id' => $kartu->id]))
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.kartu.judul', 'Print')
        ->assertJsonCount(1, 'data.items');
});

test('unauthenticated cannot access kartu soal routes', function () {
    $this->get(route('cbt.kartu_soal.index'))->assertStatus(302);
    $this->post(route('cbt.kartu_soal.store', ['judul' => 'X']))->assertStatus(302);
});

/* ------------------------------------------------------------------
 | Duplikasi kartu, kloning butir, penomoran ulang (Cbtkartusoal parity)
 ------------------------------------------------------------------ */

function periodeKartu(int $tahun, string $semester): array
{
    $y = AcademicYear::create(['year' => $tahun, 'name' => "{$tahun}/".($tahun + 1), 'is_active' => false]);
    $s = AcademicSemester::create(['academic_year_id' => $y->id, 'semester' => $semester, 'is_active' => false]);

    return [$y, $s];
}

test('duplicate copies header and blueprint items into target period', function () {
    [$tahunAsal, $semAsal] = periodeKartu(2025, 'Ganjil');
    [$tahunTujuan, $semTujuan] = periodeKartu(2026, 'Genap');

    $kartu = Kartusoal::create([
        'judul' => 'Kisi Matematika',
        'deskripsi' => 'Asal',
        'subject_id' => null,
        'academic_year_id' => $tahunAsal->id,
        'academic_semester_id' => $semAsal->id,
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'approved',
        'approved_at' => now(),
        'approval_note' => 'disetujui',
    ]);

    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $this->q1->id,
        'question_type' => 'pg',
        'nomor' => 1,
    ]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => null,
        'soal_id' => null,
        'question_type' => 'esai',
        'nomor' => 2,
        'butir_soal' => 'Jelaskan konsep limit.',
        'indikator_soal' => 'Peserta dapat menjelaskan limit',
    ]);

    $res = $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.duplicate', ['id' => $kartu->id]), [
            'academic_year_id' => $tahunTujuan->id,
            'academic_semester_id' => $semTujuan->id,
            'judul' => 'Kisi Matematika (2026)',
        ]);

    $res->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.item_count', 2);

    $baru = Kartusoal::where('judul', 'Kisi Matematika (2026)')->firstOrFail();

    expect($baru->id)->not->toBe($kartu->id)
        ->and((int) $baru->academic_year_id)->toBe($tahunTujuan->id)
        ->and((int) $baru->academic_semester_id)->toBe($semTujuan->id)
        ->and($baru->status)->toBe('draft')
        ->and($baru->approved_at)->toBeNull()
        ->and($baru->approval_note)->toBeNull()
        ->and($baru->created_by)->toBe($this->admin->id)
        ->and($baru->sync_uuid)->not->toBeNull();

    $items = KartusoalItem::where('kartu_soal_id', $baru->id)->orderBy('nomor')->get();

    expect($items)->toHaveCount(2)
        // Tautan bank/soal lama sengaja dikosongkan agar salinan jadi blueprint.
        ->and($items[0]->bank_id)->toBeNull()
        ->and($items[0]->soal_id)->toBeNull()
        ->and($items[0]->question_type)->toBe('pg')
        ->and($items[1]->butir_soal)->toBe('Jelaskan konsep limit.')
        ->and($items[1]->indikator_soal)->toBe('Peserta dapat menjelaskan limit');

    $this->assertDatabaseHas('cbt_kartu_soal_audit', [
        'kartu_soal_id' => $baru->id,
        'aksi' => 'DUPLICATE',
    ]);
});

test('duplicate drops TP that is not valid in the target period', function () {
    [$tahunAsal, $semAsal] = periodeKartu(2025, 'Ganjil');
    [$tahunTujuan, $semTujuan] = periodeKartu(2026, 'Ganjil');

    $mapel = Subject::create(['code' => 'MTK-01', 'name' => 'Matematika']);

    $kartu = Kartusoal::create([
        'judul' => 'TP Period',
        'subject_id' => $mapel->id,
        'academic_year_id' => $tahunAsal->id,
        'academic_semester_id' => $semAsal->id,
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);

    $tpTujuan = CapaianPembelajaran::create([
        'kode' => 'TP-TUJUAN',
        'deskripsi' => 'Berlaku di periode tujuan',
        'mapel_id' => $mapel->id,
        'academic_year_id' => $tahunTujuan->id,
        'academic_semester_id' => $semTujuan->id,
        'is_active' => true,
    ]);
    $tpAsal = CapaianPembelajaran::create([
        'kode' => 'TP-ASAL',
        'deskripsi' => 'Hanya berlaku di periode asal',
        'mapel_id' => $mapel->id,
        'academic_year_id' => $tahunAsal->id,
        'academic_semester_id' => $semAsal->id,
        'is_active' => true,
    ]);

    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'tujuan_pembelajaran_id' => $tpTujuan->id,
        'nomor' => 1,
    ]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'tujuan_pembelajaran_id' => $tpAsal->id,
        'nomor' => 2,
    ]);

    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.duplicate', ['id' => $kartu->id]), [
            'academic_year_id' => $tahunTujuan->id,
            'academic_semester_id' => $semTujuan->id,
        ])
        ->assertStatus(201);

    $baru = Kartusoal::where('judul', 'TP Period')->where('id', '!=', $kartu->id)->firstOrFail();
    $items = KartusoalItem::where('kartu_soal_id', $baru->id)->orderBy('nomor')->get();

    expect((int) $items[0]->tujuan_pembelajaran_id)->toBe($tpTujuan->id)
        ->and($items[1]->tujuan_pembelajaran_id)->toBeNull();
});

test('duplicate rejects a semester outside the chosen year', function () {
    [$tahunA] = periodeKartu(2025, 'Ganjil');
    [, $semesterB] = periodeKartu(2026, 'Genap');

    $kartu = Kartusoal::create([
        'judul' => 'Beda Periode',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);

    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.duplicate', ['id' => $kartu->id]), [
            'academic_year_id' => $tahunA->id,
            'academic_semester_id' => $semesterB->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(Kartusoal::where('judul', 'Beda Periode')->count())->toBe(1);
});

test('cloneItem duplicates a blueprint and refuses a linked copy outside template mode', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Klon',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);

    $tertaut = KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $this->q1->id,
        'nomor' => 1,
        'materi' => 'Aljabar',
    ]);

    // Tanpa mode template, unique (kartu, bank, soal) sudah ditempati butir sumber.
    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.items.clone', ['id' => $kartu->id, 'itemId' => $tertaut->id]))
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(KartusoalItem::where('kartu_soal_id', $kartu->id)->count())->toBe(1);

    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.items.clone', ['id' => $kartu->id, 'itemId' => $tertaut->id]), [
            'as_template' => 1,
        ])
        ->assertStatus(201)
        ->assertJsonPath('success', true);

    $salinan = KartusoalItem::where('kartu_soal_id', $kartu->id)->orderByDesc('id')->firstOrFail();

    expect($salinan->id)->not->toBe($tertaut->id)
        ->and($salinan->nomor)->toBe(2)
        ->and($salinan->bank_id)->toBeNull()
        ->and($salinan->soal_id)->toBeNull()
        ->and($salinan->materi)->toBe('Aljabar');

    $this->assertDatabaseHas('cbt_kartu_soal_audit', [
        'kartu_soal_id' => $kartu->id,
        'aksi' => 'CLONE_ITEM',
    ]);
});

test('autoReorder groups by question type and renumbers sequentially', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Urut',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);

    $esai = KartusoalItem::create(['kartu_soal_id' => $kartu->id, 'question_type' => 'esai', 'nomor' => 1]);
    $pg = KartusoalItem::create(['kartu_soal_id' => $kartu->id, 'question_type' => 'pg', 'nomor' => 2]);
    $pgk = KartusoalItem::create(['kartu_soal_id' => $kartu->id, 'question_type' => 'pgk', 'nomor' => 3]);
    $isian = KartusoalItem::create(['kartu_soal_id' => $kartu->id, 'question_type' => 'isian', 'nomor' => 4]);

    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.items.auto_reorder', ['id' => $kartu->id]))
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total', 4)
        ->assertJsonPath('data.per_jenis.pg', 1);

    expect($pg->fresh()->nomor)->toBe(1)
        ->and($pgk->fresh()->nomor)->toBe(2)
        ->and($isian->fresh()->nomor)->toBe(3)
        ->and($esai->fresh()->nomor)->toBe(4);

    $this->assertDatabaseHas('cbt_kartu_soal_audit', [
        'kartu_soal_id' => $kartu->id,
        'aksi' => 'AUTO_REORDER',
    ]);
});

test('clone and auto reorder are refused on an approved kartu', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Final',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'approved',
    ]);
    $item = KartusoalItem::create(['kartu_soal_id' => $kartu->id, 'question_type' => 'pg', 'nomor' => 1]);

    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.items.clone', ['id' => $kartu->id, 'itemId' => $item->id]), ['as_template' => 1])
        ->assertStatus(422);

    $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.items.auto_reorder', ['id' => $kartu->id]))
        ->assertStatus(422);
});

test('detail view exposes duplicate, clone, and auto reorder controls', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Tampilan Kontrol',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);
    $item = KartusoalItem::create(['kartu_soal_id' => $kartu->id, 'question_type' => 'pg', 'nomor' => 1]);

    // Status revisi juga harus dianggap editable (enum memakai 'revision', bukan 'revisi').
    $revisi = Kartusoal::create([
        'judul' => 'Kartu Revisi',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'revision',
    ]);
    KartusoalItem::create(['kartu_soal_id' => $revisi->id, 'question_type' => 'pg', 'nomor' => 1]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $kartu->id]).'?view=html')
        ->assertStatus(200)
        ->assertSee('modalDuplikat', false)
        ->assertSee('Urut Otomatis')
        ->assertSee('cloneItem('.$item->id.')', false);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $revisi->id]).'?view=html')
        ->assertStatus(200)
        ->assertSee('Urut Otomatis');
});

test('guru that does not own the kartu cannot duplicate, clone, or auto reorder', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Milik Orang Lain',
        'created_by' => $this->guruOwner->id,
        'updated_by' => $this->guruOwner->id,
        'status' => 'draft',
    ]);
    $item = KartusoalItem::create(['kartu_soal_id' => $kartu->id, 'question_type' => 'pg', 'nomor' => 1]);
    [$tahun, $semester] = periodeKartu(2026, 'Ganjil');

    $this->actingAs($this->guruOther)
        ->post(route('cbt.kartu_soal.duplicate', ['id' => $kartu->id]), [
            'academic_year_id' => $tahun->id,
            'academic_semester_id' => $semester->id,
        ])
        ->assertStatus(403);

    $this->actingAs($this->guruOther)
        ->post(route('cbt.kartu_soal.items.clone', ['id' => $kartu->id, 'itemId' => $item->id]), ['as_template' => 1])
        ->assertStatus(403);

    $this->actingAs($this->guruOther)
        ->post(route('cbt.kartu_soal.items.auto_reorder', ['id' => $kartu->id]))
        ->assertStatus(403);

    expect(Kartusoal::where('judul', 'Milik Orang Lain')->count())->toBe(1)
        ->and(KartusoalItem::where('kartu_soal_id', $kartu->id)->count())->toBe(1);
});

test('pilihan tingkat kelas pada form kartu soal memakai kolom level, bukan tingkat', function () {
    Classroom::create(['level' => '11', 'major' => 'IPA', 'name' => 'XI IPA 1']);
    Classroom::create(['level' => '12', 'major' => 'IPA', 'name' => 'XII IPA 1']);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.create'))
        ->assertStatus(200)
        ->assertSee('name="level"', false)
        ->assertDontSee('name="tingkat"', false)
        ->assertSee('value="11"', false)
        ->assertSee('value="12"', false);

    // Nama field harus sama dengan yang dibaca pembuat judul otomatis (vanilla JS,
    // tanpa jQuery — lihat form.blade.php btnAutoJudul).
    $form = file_get_contents(resource_path('views/cbt/kartusoal/form.blade.php'));
    expect($form)->toContain("getElementById('level')")
        ->not->toContain("getElementById('tingkat')");
});

test('tingkat kelas tersimpan bertahan lewat simpan dan terisi ulang saat edit', function () {
    $response = $this->actingAs($this->admin)
        ->post(route('cbt.kartu_soal.store'), [
            'judul' => 'Kisi Kelas 11',
            'level' => '11',
        ]);
    $response->assertStatus(201)->assertJsonPath('data.level', '11');

    $kartu = Kartusoal::where('judul', 'Kisi Kelas 11')->first();
    expect($kartu->level)->toBe('11');

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.edit', $kartu->id))
        ->assertStatus(200)
        ->assertSee('value="11" selected', false);

    $this->actingAs($this->admin)
        ->put(route('cbt.kartu_soal.update', $kartu->id), [
            'judul' => 'Kisi Kelas 12',
            'level' => '12',
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.level', '12');

    expect($kartu->fresh()->level)->toBe('12');
});

test('tingkat warisan tanpa rombel tetap ditawarkan supaya tidak hilang saat edit', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Kisi Warisan',
        'level' => '9',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.edit', $kartu->id))
        ->assertStatus(200)
        ->assertSee('value="9" selected', false)
        ->assertSee('value="10"', false);

    // Menyimpan tanpa menyentuh pilihan tidak boleh menghapus tingkat.
    $this->actingAs($this->admin)
        ->put(route('cbt.kartu_soal.update', $kartu->id), [
            'judul' => 'Kisi Warisan',
            'level' => '9',
        ])
        ->assertStatus(200);

    expect($kartu->fresh()->level)->toBe('9');
});

test('detail kartu soal menampilkan mapel dan tingkat yang baru disimpan', function () {
    $mapel = Subject::create(['code' => 'VER-IP', 'name' => 'Ilmu Pengetahuan Sosial']);
    $kartu = Kartusoal::create([
        'judul' => 'Kisi Terlihat',
        'subject_id' => $mapel->id,
        'level' => '11',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);
    KartusoalItem::create(['kartu_soal_id' => $kartu->id, 'question_type' => 'pg', 'nomor' => 1]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $kartu->id]).'?view=html')
        ->assertStatus(200)
        ->assertSee('Kelas 11')
        ->assertSee('Ilmu Pengetahuan Sosial')
        ->assertDontSee('Tingkat belum diatur', false);

    // Kartu tanpa tingkat harus mengatakannya, bukan menempelkan "Kelas ".
    $tanpaLevel = Kartusoal::create([
        'judul' => 'Kisi Tanpa Tingkat',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);
    KartusoalItem::create(['kartu_soal_id' => $tanpaLevel->id, 'question_type' => 'pg', 'nomor' => 1]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $tanpaLevel->id]).'?view=html')
        ->assertStatus(200)
        ->assertSee('Tingkat belum diatur')
        ->assertSee('Lintas mapel');
});

test('guru hanya boleh memilih mapel yang diampukan saat membuat kartu soal', function () {
    $mapel = Subject::create(['code' => 'KRT-DAMP', 'name' => 'Mapel Diampu Kartu']);
    $mapelAsing = Subject::create(['code' => 'KRT-ASG', 'name' => 'Mapel Asing Kartu']);

    $this->teacherOwner->update(['assignments' => [
        'mapel_kelas' => [
            ['id_mapel' => $mapel->id, 'nama_mapel' => $mapel->name, 'kelas' => [], 'kelas_id' => []],
        ],
        'ekstra_kelas' => [],
    ]]);

    $this->actingAs($this->guruOwner)
        ->postJson(route('cbt.kartu_soal.store'), [
            'judul' => 'Kartu Mapel Diampu',
            'subject_id' => $mapel->id,
        ])
        ->assertStatus(201)
        ->assertJsonPath('success', true);

    $tolak = $this->actingAs($this->guruOwner)
        ->postJson(route('cbt.kartu_soal.store'), [
            'judul' => 'Kartu Mapel Asing',
            'subject_id' => $mapelAsing->id,
        ]);

    $tolak->assertStatus(422)
        ->assertJsonValidationErrors('subject_id');

    expect(Kartusoal::where('judul', 'Kartu Mapel Asing')->exists())->toBeFalse();
});

test('admin tetap boleh membuat kartu soal untuk mapel di luar penugasan guru', function () {
    $mapelAsing = Subject::create(['code' => 'KRT-ADM', 'name' => 'Mapel Bebas Admin']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.store', ['id_guru' => $this->teacherOwner->id]), [
            'judul' => 'Kartu Bebas Admin',
            'subject_id' => $mapelAsing->id,
        ])
        ->assertStatus(201);
});
