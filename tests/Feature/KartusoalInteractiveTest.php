<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\ExamType;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

/* ────────────────────────────────────────────────────────────────────────── */
/*  Helpers                                                                   */
/* ────────────────────────────────────────────────────────────────────────── */

function kiMakeUser(string $role = 'admin'): User
{
    static $counter = 0;
    $counter++;
    $user = User::create([
        'name'      => ucfirst($role) . " Ki{$counter}",
        'username'  => "{$role}ki{$counter}",
        'email'     => "{$role}ki{$counter}@sekolah.test",
        'password'  => bcrypt('secret'),
        'role'      => $role,
        'is_active' => true,
    ]);

    if ($role === 'guru') {
        Teacher::create([
            'user_id' => $user->id,
            'nip'     => '19800101' . str_pad((string)$counter, 6, '0', STR_PAD_LEFT),
            'name'    => $user->name,
            'email'   => $user->email,
        ]);
    }

    return $user;
}

function kiMakeKartu(User $user, array $attrs = []): Kartusoal
{
    // Counter deterministik: rand() bisa menabrak UNIQUE subjects.code
    // bila satu test membuat lebih dari satu kartu.
    static $counter = 0;
    $counter++;
    $suffix = str_pad((string) $counter, 4, '0', STR_PAD_LEFT);

    $tp  = AcademicYear::firstOrCreate(['year' => '2025/2026'], ['is_active' => true]);
    $smt = AcademicSemester::firstOrCreate(['academic_year_id' => $tp->id, 'semester' => '1'], ['is_active' => true]);
    $sb  = Subject::create(['name' => 'Mapel Ki ' . $suffix, 'code' => 'MKI' . $suffix]);
    $et  = ExamType::firstOrCreate(['name' => 'PAS'], ['code' => 'PAS']);
    AppSetting::firstOrCreate(['id' => 1], [
        'academic_year_id'     => $tp->id,
        'academic_semester_id' => $smt->id,
    ]);

    return Kartusoal::create(array_merge([
        'judul'                => 'Kartu Test Ki',
        'status'               => 'draft',
        'created_by'           => $user->id,
        'subject_id'           => $sb->id,
        'academic_year_id'     => $tp->id,
        'academic_semester_id' => $smt->id,
        'exam_type_id'         => $et->id,
        'sync_uuid'            => (string) \Illuminate\Support\Str::uuid(),
    ], $attrs));
}

/* ────────────────────────────────────────────────────────────────────────── */
/*  1. Index – renders dengan full CI4 variables                              */
/* ────────────────────────────────────────────────────────────────────────── */

it('index renders and passes CI4 view variables', function () {
    $admin = kiMakeUser('admin');
    kiMakeKartu($admin);

    $res = $this->actingAs($admin)->get(route('cbt.kartu_soal.index'));

    $res->assertStatus(200)
        ->assertViewHas('cards')
        ->assertViewHas('kartus')
        ->assertViewHas('mapels')
        ->assertViewHas('jenis_ujian')
        ->assertViewHas('tp_options')
        ->assertViewHas('smt_options')
        ->assertViewHas('tp_active')
        ->assertViewHas('smt_active')
        ->assertViewHas('can_manage')
        ->assertViewHas('per_page')
        ->assertViewHas('q');
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  2. Filter by status                                                       */
/* ────────────────────────────────────────────────────────────────────────── */

it('index filters by status', function () {
    $admin = kiMakeUser('admin');
    kiMakeKartu($admin, ['status' => 'draft']);
    kiMakeKartu($admin, ['status' => 'approved']);

    $res = $this->actingAs($admin)->get(route('cbt.kartu_soal.index', ['status' => 'approved']));

    $res->assertStatus(200);
    $cards = $res->viewData('cards');
    expect($cards->every(fn ($c) => $c->status === 'approved'))->toBeTrue();
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  3. Filter by q (search)                                                   */
/* ────────────────────────────────────────────────────────────────────────── */

it('index filters by q search term', function () {
    $admin = kiMakeUser('admin');
    kiMakeKartu($admin, ['judul' => 'UNIK_JUDUL_XYZ']);
    kiMakeKartu($admin, ['judul' => 'Kartu Lain']);

    $res = $this->actingAs($admin)->get(route('cbt.kartu_soal.index', ['q' => 'UNIK_JUDUL_XYZ']));

    $cards = $res->viewData('cards');
    expect($cards->count())->toBe(1);
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  4. Guru hanya melihat kartunya sendiri                                    */
/* ────────────────────────────────────────────────────────────────────────── */

it('guru only sees own kartus on index', function () {
    $guru1 = kiMakeUser('guru');
    $guru2 = kiMakeUser('guru');
    $admin = kiMakeUser('admin');
    kiMakeKartu($guru1);
    kiMakeKartu($guru2);
    // Kartu buatan admin yang ditugaskan ke guru1 sebagai guru pengampu (teacher_id)
    // juga harus terlihat oleh guru1 — sama dengan izin canManageKartu().
    $ditugaskan = kiMakeKartu($admin, ['judul' => 'Kartu Tugas Guru1', 'teacher_id' => $guru1->teacher->id]);

    $res = $this->actingAs($guru1)->get(route('cbt.kartu_soal.index'));
    $cards = $res->viewData('cards');
    $ids = $cards->pluck('id')->all();
    expect($ids)->toContain($ditugaskan->id)
        ->and($cards->every(fn ($c) => $c->created_by === $guru1->id || (int) $c->teacher_id === (int) $guru1->teacher->id))->toBeTrue()
        ->and($cards->every(fn ($c) => $c->created_by !== $guru2->id))->toBeTrue();
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  5. Per-page pagination                                                    */
/* ────────────────────────────────────────────────────────────────────────── */

it('index respects per_page parameter', function () {
    $admin = kiMakeUser('admin');
    for ($i = 0; $i < 5; $i++) {
        kiMakeKartu($admin);
    }

    $res = $this->actingAs($admin)->get(route('cbt.kartu_soal.index', ['per_page' => 10]));
    $cards = $res->viewData('cards');
    expect($cards->perPage())->toBe(10);
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  6. Destroy via POST + UUID (CI4 legacy route)                             */
/* ────────────────────────────────────────────────────────────────────────── */

it('delete via POST uuid (legacy CI4 endpoint)', function () {
    $admin = kiMakeUser('admin');
    $kartu = kiMakeKartu($admin);
    $uuid  = $kartu->sync_uuid;

    $res = $this->actingAs($admin)->postJson(route('cbtkartusoal.delete'), [
        'uuid' => $uuid,
    ]);

    $res->assertStatus(200)->assertJson(['status' => true]);
    $this->assertSoftDeleted('cbt_kartu_soal', ['id' => $kartu->id]);
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  7. Destroy returns 422 with can_force when kartu dipakai bank             */
/* ────────────────────────────────────────────────────────────────────────── */

it('delete returns 422 can_force when kartu has active banks', function () {
    $admin = kiMakeUser('admin');
    $kartu = kiMakeKartu($admin);
    QuestionBank::create([
        'code'          => 'BANK-KI-FORCE-001',
        'name'          => 'Bank Force Test',
        'kartu_soal_id' => $kartu->id,
        'status_soal'   => 1,
    ]);

    $res = $this->actingAs($admin)->postJson(route('cbtkartusoal.delete'), [
        'uuid' => $kartu->sync_uuid,
    ]);

    $res->assertStatus(422)->assertJsonPath('data.can_force', true);
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  8. Destroy force=1 memutus relasi bank dan menghapus kartu               */
/* ────────────────────────────────────────────────────────────────────────── */

it('delete force=1 detaches banks and soft-deletes kartu', function () {
    $admin = kiMakeUser('admin');
    $kartu = kiMakeKartu($admin);
    $bank  = QuestionBank::create([
        'code'          => 'BANK-KI-FRC-002',
        'name'          => 'Bank Force 2',
        'kartu_soal_id' => $kartu->id,
        'status_soal'   => 1,
    ]);

    $res = $this->actingAs($admin)->postJson(route('cbtkartusoal.delete'), [
        'uuid'  => $kartu->sync_uuid,
        'force' => 1,
    ]);

    $res->assertStatus(200)->assertJson(['status' => true]);
    $this->assertSoftDeleted('cbt_kartu_soal', ['id' => $kartu->id]);
    $this->assertDatabaseHas('question_banks', ['id' => $bank->id, 'kartu_soal_id' => null]);
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  9. Bulk Delete                                                            */
/* ────────────────────────────────────────────────────────────────────────── */

it('bulk delete removes selected kartus', function () {
    $admin = kiMakeUser('admin');
    $k1    = kiMakeKartu($admin);
    $k2    = kiMakeKartu($admin);

    $res = $this->actingAs($admin)->postJson(route('cbtkartusoal.bulk_delete'), [
        'uuids' => [$k1->sync_uuid, $k2->sync_uuid],
    ]);

    $res->assertStatus(200)->assertJsonPath('data.deleted', 2);
    $this->assertSoftDeleted('cbt_kartu_soal', ['id' => $k1->id]);
    $this->assertSoftDeleted('cbt_kartu_soal', ['id' => $k2->id]);
});

it('bulk delete skips kartus dipakai bank saat force=0', function () {
    $admin = kiMakeUser('admin');
    $k1    = kiMakeKartu($admin);
    $k2    = kiMakeKartu($admin);
    QuestionBank::create([
        'code'          => 'BANK-KI-SKIP-001',
        'name'          => 'Bank Skip',
        'kartu_soal_id' => $k2->id,
        'status_soal'   => 1,
    ]);

    $res = $this->actingAs($admin)->postJson(route('cbtkartusoal.bulk_delete'), [
        'uuids' => [$k1->sync_uuid, $k2->sync_uuid],
        'force' => 0,
    ]);

    $res->assertStatus(200);
    expect($res->json('data.deleted'))->toBe(1);
    expect($res->json('data.skipped_locked'))->toHaveCount(1);
    $this->assertSoftDeleted('cbt_kartu_soal', ['id' => $k1->id]);
    $this->assertDatabaseHas('cbt_kartu_soal', ['id' => $k2->id, 'deleted_at' => null]);
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  10. generateBankFromKartu alias CI4                                       */
/* ────────────────────────────────────────────────────────────────────────── */

it('generateBankFromKartu creates bank and returns url_detail', function () {
    $admin = kiMakeUser('admin');
    $kartu = kiMakeKartu($admin, ['status' => 'approved']);
    KartusoalItem::create([
        'kartu_soal_id'  => $kartu->id,
        'question_type'  => 'pg',
        'nomor'          => 1,
        'butir_soal'     => 'Apa ibukota Indonesia?',
        'indikator_soal' => 'Peserta dapat menyebutkan ibukota',
        'opsi_jawaban'   => json_encode(['A' => 'Jakarta', 'B' => 'Bandung']),
        'kunci_jawaban'  => 'A',
    ]);

    $res = $this->actingAs($admin)->postJson(route('cbtkartusoal.generate_bank_from_kartu'), [
        'kartu_id'    => $kartu->id,
        'bank_kode'   => 'BANK-KI-GEN-001',
        'bank_nama'   => 'Paket Test Ki Gen',
        'subtes_code' => 'GENERAL',
        'mode_soal'   => 'all',
    ]);

    $res->assertStatus(200)
        ->assertJson(['status' => true])
        ->assertJsonPath('data.url_detail', fn ($v) => str_contains((string)$v, 'question-banks'));
});

it('generateBankFromKartu returns 422 when kartu_id missing', function () {
    $admin = kiMakeUser('admin');

    $this->actingAs($admin)->postJson(route('cbtkartusoal.generate_bank_from_kartu'), [
        'bank_kode' => 'KODE-VALID',
    ])->assertStatus(422);
});

/* ────────────────────────────────────────────────────────────────────────── */
/*  11. Legacy GET redirect routes                                            */
/* ────────────────────────────────────────────────────────────────────────── */

it('legacy GET /cbtkartusoal redirects to cbt.kartu_soal.index', function () {
    $admin = kiMakeUser('admin');
    $this->actingAs($admin)->get('/cbtkartusoal')
        ->assertRedirect(route('cbt.kartu_soal.index'));
});

it('legacy GET /cbtkartusoal/create redirects to cbt.kartu_soal.create', function () {
    $admin = kiMakeUser('admin');
    $this->actingAs($admin)->get('/cbtkartusoal/create')
        ->assertRedirect(route('cbt.kartu_soal.create'));
});

it('legacy GET /cbtkartusoal/detail/{id} redirects to show', function () {
    $admin = kiMakeUser('admin');
    $kartu = kiMakeKartu($admin);
    $this->actingAs($admin)->get("/cbtkartusoal/detail/{$kartu->id}")
        ->assertRedirect(route('cbt.kartu_soal.show', ['id' => $kartu->id, 'view' => 'html']));
});
