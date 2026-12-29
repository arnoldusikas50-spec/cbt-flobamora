<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\ExamType;
use App\Models\Kartusoal;
use App\Models\KartusoalAudit;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\KartusoalValidasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function p1User(string $username, string $role, bool $aktif = true): User
{
    return User::create([
        'name' => ucfirst($username),
        'username' => $username,
        'email' => $username.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => $aktif,
    ]);
}

function p1Teacher(User $user, string $nip, bool $aktif = true): Teacher
{
    return Teacher::create([
        'user_id' => $user->id,
        'nip' => $nip,
        'name' => $user->name,
        'email' => $user->email,
        'is_active' => $aktif,
    ]);
}

function p1Kartu(User $owner, array $attrs = []): Kartusoal
{
    return Kartusoal::create(array_merge([
        'judul' => 'Kartu P1',
        'created_by' => $owner->id,
        'updated_by' => $owner->id,
        'status' => 'draft',
    ], $attrs));
}

function p1Item(Kartusoal $kartu, array $attrs = []): KartusoalItem
{
    return KartusoalItem::create(array_merge([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Butir contoh',
        'indikator_soal' => 'Indikator contoh',
    ], $attrs));
}

beforeEach(function () {
    $this->admin = p1User('adminp1', 'admin');
    $this->guru = p1User('gurup1', 'guru');
    $this->teacher = p1Teacher($this->guru, '199100000001');

    $this->guru2 = p1User('gurup1b', 'guru');
    $this->teacher2 = p1Teacher($this->guru2, '199100000002');

    $this->mapel = Subject::create(['code' => 'P1-MTK', 'name' => 'Matematika']);
    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
    $this->tahun2 = AcademicYear::create(['year' => 2027, 'name' => '2027/2028', 'is_active' => false]);
    $this->semester2 = AcademicSemester::create([
        'academic_year_id' => $this->tahun2->id,
        'semester' => 'Ganjil',
        'is_active' => false,
    ]);
    $this->examType = ExamType::create(['code' => 'P1-UTS', 'name' => 'UTS', 'is_active' => true]);

    $this->tp = CapaianPembelajaran::create([
        'kode' => 'TP-P1-1',
        'deskripsi' => 'TP master P1',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);
    $this->tpGuru = CapaianPembelajaran::create([
        'kode' => 'TP-P1-GURU-1',
        'deskripsi' => 'TP milik guru P1',
        'mapel_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);
});

/* ------------------------------------------------------------------
 | OT-02 Kepemilikan guru
 ------------------------------------------------------------------ */

test('guru tanpa profil teacher ditolak membuat kartu soal', function () {
    $guruTanpaProfil = p1User('gurutanpap1', 'guru');

    $this->actingAs($guruTanpaProfil)
        ->postJson(route('cbt.kartu_soal.store'), [
            'judul' => 'Kartu tanpa profil',
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(Kartusoal::where('judul', 'Kartu tanpa profil')->exists())->toBeFalse();
});

test('admin hanya dapat menugaskan guru aktif berakun guru sebagai teacher_id', function () {
    $bukanGuru = p1User('bukan_guru_p1', 'admin');
    $teacherBukanGuru = p1Teacher($bukanGuru, '199100000003');

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.store'), [
            'judul' => 'Kartu guru invalid 1',
            'teacher_id' => $teacherBukanGuru->id,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['teacher_id']);

    $teacherNonaktif = p1Teacher($this->guru2, '199100000004', false);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.store'), [
            'judul' => 'Kartu guru invalid 2',
            'teacher_id' => $teacherNonaktif->id,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['teacher_id']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.store'), [
            'judul' => 'Kartu guru valid',
            'teacher_id' => $this->teacher2->id,
        ])
        ->assertStatus(201);

    expect((int) Kartusoal::where('judul', 'Kartu guru valid')->value('teacher_id'))->toBe((int) $this->teacher2->id);
});

/* ------------------------------------------------------------------
 | OT-03/OT-04 Rekonsiliasi guru & duplikasi
 ------------------------------------------------------------------ */

test('mengganti guru pengampu melepas tp butir yang tidak lagi sah dan mencatat audit', function () {
    $kartu = p1Kartu($this->admin, [
        'judul' => 'Kartu Pindah Guru',
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'status' => 'draft',
    ]);
    $item = p1Item($kartu, ['tujuan_pembelajaran_id' => $this->tpGuru->id]);

    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.update', ['id' => $kartu->id]), [
            'judul' => 'Kartu Pindah Guru',
            'teacher_id' => $this->teacher2->id,
        ])
        ->assertStatus(200);

    expect((int) $kartu->fresh()->teacher_id)->toBe((int) $this->teacher2->id)
        ->and($item->fresh()->tujuan_pembelajaran_id)->toBeNull();

    $audit = KartusoalAudit::where('kartu_soal_id', $kartu->id)->where('aksi', 'UPDATE')->latest('id')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->detail)->toContain('TP butir dilepas')
        ->and($audit->detail)->toContain('teacher_id:');
});

test('update mencatat diff sebelum dan sesudah pada audit', function () {
    $kartu = p1Kartu($this->admin, ['judul' => 'Judul Lama']);

    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.update', ['id' => $kartu->id]), [
            'judul' => 'Judul Baru',
        ])
        ->assertStatus(200);

    $audit = KartusoalAudit::where('kartu_soal_id', $kartu->id)->where('aksi', 'UPDATE')->latest('id')->first();

    expect($audit)->not->toBeNull()
        ->and($audit->detail)->toContain('judul: Judul Lama → Judul Baru');
});

test('duplikasi oleh guru memakai teacher sendiri dan admin mempertahankan guru sumber', function () {
    // Kartu lama milik guru dengan teacher_id kosong (data warisan).
    $legacy = p1Kartu($this->guru, [
        'judul' => 'Kartu Warisan',
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'teacher_id' => null,
    ]);
    p1Item($legacy, ['tujuan_pembelajaran_id' => $this->tp->id]);

    $resGuru = $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.duplicate', ['id' => $legacy->id]), [
            'academic_year_id' => $this->tahun2->id,
            'academic_semester_id' => $this->semester2->id,
        ])
        ->assertStatus(201);

    $salinanGuru = Kartusoal::findOrFail($resGuru->json('data.id'));
    expect((int) $salinanGuru->teacher_id)->toBe((int) $this->teacher->id)
        ->and((int) $salinanGuru->created_by)->toBe((int) $this->guru->id);

    // Admin menduplikasi kartu guru: guru pengampu sumber dipertahankan.
    $milikGuru = p1Kartu($this->guru, [
        'judul' => 'Kartu Guru Sumber',
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
    ]);

    $resAdmin = $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.duplicate', ['id' => $milikGuru->id]), [
            'academic_year_id' => $this->tahun2->id,
            'academic_semester_id' => $this->semester2->id,
        ])
        ->assertStatus(201);

    $salinanAdmin = Kartusoal::findOrFail($resAdmin->json('data.id'));
    expect((int) $salinanAdmin->teacher_id)->toBe((int) $this->teacher->id)
        ->and((int) $salinanAdmin->created_by)->toBe((int) $this->admin->id);
});

/* ------------------------------------------------------------------
 | IT-01/IT-02/IT-03/IT-04 Item & penomoran
 ------------------------------------------------------------------ */

function p1Bank(Subject $mapel, AcademicYear $tahun, AcademicSemester $semester, ?int $teacherId = null, string $kode = 'BANK-P1'): QuestionBank
{
    return QuestionBank::create([
        'code' => $kode.'-'.uniqid(),
        'name' => 'Bank '.$kode,
        'subject_id' => $mapel->id,
        'teacher_id' => $teacherId,
        'academic_year_id' => $tahun->id,
        'academic_semester_id' => $semester->id,
        'is_active' => true,
    ]);
}

function p1Soal(QuestionBank $bank, array $attrs = []): Question
{
    return Question::create(array_merge([
        'question_bank_id' => $bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => '<p>Soal P1</p>',
        'options' => ['A' => '1', 'B' => '2'],
        'answer_key' => ['A'],
        'weight' => 1.0,
    ], $attrs));
}

test('update item blueprint tidak dapat dikosongkan total dan perubahan valid tercatat di audit', function () {
    $kartu = p1Kartu($this->admin);
    $item = p1Item($kartu, ['butir_soal' => 'Isi awal', 'indikator_soal' => 'Indikator awal']);

    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.items.update', ['id' => $kartu->id, 'itemId' => $item->id]), [
            'butir_soal' => '',
            'indikator_soal' => '',
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect($item->fresh()->indikator_soal)->toBe('Indikator awal');

    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.items.update', ['id' => $kartu->id, 'itemId' => $item->id]), [
            'indikator_soal' => 'Indikator baru',
        ])
        ->assertStatus(200);

    $audit = KartusoalAudit::where('kartu_soal_id', $kartu->id)->where('aksi', 'UPDATE_ITEM')->latest('id')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->detail)->toContain('Indikator awal → Indikator baru');
});

test('menaut butir bank dan soal yang sama dua kali ditolak ramah 409 di tambah dan ubah', function () {
    $kartu = p1Kartu($this->admin);
    $bank = p1Bank($this->mapel, $this->tahun, $this->semester, $this->teacher->id);
    $soal = p1Soal($bank);

    $res = $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), [
            'nomor' => 1,
            'bank_id' => $bank->id,
            'soal_id' => $soal->id,
        ])
        ->assertStatus(201);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), [
            'nomor' => 2,
            'bank_id' => $bank->id,
            'soal_id' => $soal->id,
        ])
        ->assertStatus(409)
        ->assertJsonPath('success', false);

    $itemLain = p1Item($kartu, ['nomor' => 3]);

    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.items.update', ['id' => $kartu->id, 'itemId' => $itemLain->id]), [
            'bank_id' => $bank->id,
            'soal_id' => $soal->id,
        ])
        ->assertStatus(409)
        ->assertJsonPath('success', false);

    expect(KartusoalItem::where('kartu_soal_id', $kartu->id)->count())->toBe(2);
});

test('reorder menolak daftar tidak lengkap, butir asing, nomor ganda, dan celah', function () {
    $kartu = p1Kartu($this->admin);
    $i1 = p1Item($kartu, ['nomor' => 1]);
    $i2 = p1Item($kartu, ['nomor' => 2, 'butir_soal' => 'Kedua']);

    $lain = p1Kartu($this->admin, ['judul' => 'Kartu lain']);
    $iAsing = p1Item($lain, ['nomor' => 1]);

    $url = route('cbt.kartu_soal.items.reorder', ['id' => $kartu->id]);
    $kirim = fn (array $items) => $this->actingAs($this->admin)->postJson($url, ['items' => $items]);

    $kirim([['id' => $i1->id, 'nomor' => 1]])->assertStatus(422);
    $kirim([
        ['id' => $i1->id, 'nomor' => 1],
        ['id' => $iAsing->id, 'nomor' => 2],
    ])->assertStatus(422);
    $kirim([
        ['id' => $i1->id, 'nomor' => 1],
        ['id' => $i2->id, 'nomor' => 1],
    ])->assertStatus(422);
    $kirim([
        ['id' => $i1->id, 'nomor' => 1],
        ['id' => $i2->id, 'nomor' => 3],
    ])->assertStatus(422);

    $kirim([
        ['id' => $i2->id, 'nomor' => 1],
        ['id' => $i1->id, 'nomor' => 2],
    ])->assertStatus(200);

    expect($i1->fresh()->nomor)->toBe(2)
        ->and($i2->fresh()->nomor)->toBe(1)
        ->and((int) $iAsing->fresh()->nomor)->toBe(1);

    $audit = KartusoalAudit::where('kartu_soal_id', $kartu->id)->where('aksi', 'REORDER')->latest('id')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->detail)->toContain("#{$i1->id}: 1 → 2");
});

test('menaut butir yang bank soalnya sudah dihapus ditolak 422', function () {
    $kartu = p1Kartu($this->admin);
    $bank = p1Bank($this->mapel, $this->tahun, $this->semester, $this->teacher->id);
    $soal = p1Soal($bank);
    $bank->delete();

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), [
            'nomor' => 1,
            'soal_id' => $soal->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(KartusoalItem::where('kartu_soal_id', $kartu->id)->count())->toBe(0);
});

/* ------------------------------------------------------------------
 | IT-05 Field nullable dapat dikosongkan
 ------------------------------------------------------------------ */

test('field nullable dapat dikosongkan eksplisit lewat update dan pasangan periode harus lengkap', function () {
    $kartu = p1Kartu($this->admin, [
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'exam_type_id' => $this->examType->id,
        'level' => '10',
    ]);

    // Mengosongkan tahun tanpa semester ditolak karena pasangan periode tidak lengkap.
    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.update', ['id' => $kartu->id]), [
            'judul' => 'Kartu Umum',
            'academic_year_id' => null,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['academic_year_id']);

    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.update', ['id' => $kartu->id]), [
            'judul' => 'Kartu Umum',
            'subject_id' => null,
            'academic_year_id' => null,
            'academic_semester_id' => null,
            'exam_type_id' => null,
            'level' => null,
        ])
        ->assertStatus(200);

    $fresh = $kartu->fresh();
    expect($fresh->subject_id)->toBeNull()
        ->and($fresh->academic_year_id)->toBeNull()
        ->and($fresh->academic_semester_id)->toBeNull()
        ->and($fresh->exam_type_id)->toBeNull()
        ->and($fresh->level)->toBeNull();
});

/* ------------------------------------------------------------------
 | TP-02/TP-03 & BK-03/BK-06
 ------------------------------------------------------------------ */

test('tp warisan dari soal bank yang tidak sah untuk kartu ditolak saat menaut', function () {
    $kartu = p1Kartu($this->admin, [
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
    ]);

    $tpGuruLain = CapaianPembelajaran::create([
        'kode' => 'TP-P1-GURU-LAIN',
        'deskripsi' => 'TP milik guru lain',
        'mapel_id' => $this->mapel->id,
        'teacher_id' => $this->teacher2->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);
    $bankLain = p1Bank($this->mapel, $this->tahun, $this->semester, $this->teacher2->id);
    $soal = p1Soal($bankLain, ['tujuan_pembelajaran_id' => $tpGuruLain->id]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), [
            'nomor' => 1,
            'bank_id' => $bankLain->id,
            'soal_id' => $soal->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(KartusoalItem::where('kartu_soal_id', $kartu->id)->count())->toBe(0);
});

test('fase mismatch menghitung tp efektif dari soal bank yang ditaut', function () {
    $tpTingkat11 = CapaianPembelajaran::create([
        'kode' => 'TP-P1-11',
        'deskripsi' => 'TP tingkat 11',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'tingkat' => '11',
        'is_active' => true,
    ]);
    $kartu = p1Kartu($this->admin, [
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'level' => '10',
    ]);
    $bank = p1Bank($this->mapel, $this->tahun, $this->semester, $this->teacher->id);
    $soal = p1Soal($bank, ['tujuan_pembelajaran_id' => $tpTingkat11->id]);
    p1Item($kartu, ['bank_id' => $bank->id, 'soal_id' => $soal->id, 'tujuan_pembelajaran_id' => null]);

    $analisis = KartusoalValidasiService::analisis($kartu->fresh());

    expect($analisis['fase_mismatch'])->toBe(1);
});

test('sync kartu menolak kartu belum approved dan mencatat audit di kartu', function () {
    $kartu = p1Kartu($this->admin, [
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'status' => 'draft',
    ]);
    p1Item($kartu, ['butir_soal' => '<p>Butir draft</p>']);
    $bank = p1Bank($this->mapel, $this->tahun, $this->semester, null);
    $bank->update(['kartu_soal_id' => $kartu->id]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.sync_kartu'), ['bank_id' => $bank->id])
        ->assertStatus(422)
        ->assertJsonPath('status', false);

    expect(Question::where('question_bank_id', $bank->id)->count())->toBe(0);

    $kartu->update(['status' => 'approved']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.sync_kartu'), ['bank_id' => $bank->id])
        ->assertOk();

    $audit = KartusoalAudit::where('kartu_soal_id', $kartu->id)->where('aksi', 'SYNC_BANK')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->detail)->toContain($bank->code);
});

test('sync kartu tidak menganggap isi sama untuk tp berbeda sebagai duplikat', function () {
    $tpDua = CapaianPembelajaran::create([
        'kode' => 'TP-P1-2',
        'deskripsi' => 'TP kedua',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);
    $kartu = p1Kartu($this->admin, [
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'status' => 'approved',
    ]);
    p1Item($kartu, [
        'nomor' => 1,
        'butir_soal' => '<p>Isi sama</p>',
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);
    p1Item($kartu, [
        'nomor' => 2,
        'butir_soal' => '<p>Isi sama</p>',
        'tujuan_pembelajaran_id' => $tpDua->id,
    ]);
    $bank = p1Bank($this->mapel, $this->tahun, $this->semester, null);
    $bank->update(['kartu_soal_id' => $kartu->id]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.sync_kartu'), ['bank_id' => $bank->id])
        ->assertOk()
        ->assertJsonPath('bertambah', 2)
        ->assertJsonPath('sudah_ada', 0);

    $tujuanTersimpan = Question::where('question_bank_id', $bank->id)
        ->orderBy('number')
        ->pluck('tujuan_pembelajaran_id')
        ->map(fn ($v) => (int) $v)
        ->all();

    expect($tujuanTersimpan)->toBe([(int) $this->tp->id, (int) $tpDua->id]);
});

test('sync kartu membuat butir baru dan menautkan ulang item yang soal_id-nya hidup di bank lain', function () {
    $kartu = p1Kartu($this->admin, [
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'status' => 'approved',
    ]);
    $bankLain = p1Bank($this->mapel, $this->tahun, $this->semester, null, 'BANK-LAIN');
    $soalLain = p1Soal($bankLain, ['content' => '<p>Soal pindah bank</p>']);

    $item = p1Item($kartu, [
        'nomor' => 1,
        'butir_soal' => '<p>Soal pindah bank</p>',
        'bank_id' => $bankLain->id,
        'soal_id' => $soalLain->id,
    ]);

    $bankTujuan = p1Bank($this->mapel, $this->tahun, $this->semester, null, 'BANK-TUJUAN');
    $bankTujuan->update(['kartu_soal_id' => $kartu->id]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.sync_kartu'), ['bank_id' => $bankTujuan->id])
        ->assertOk()
        ->assertJsonPath('bertambah', 1)
        ->assertJsonPath('sudah_ada', 0);

    $itemFresh = $item->fresh();
    $soalBaru = Question::where('question_bank_id', $bankTujuan->id)->first();

    expect($soalBaru)->not->toBeNull()
        ->and((int) $soalBaru->id)->not->toBe((int) $soalLain->id)
        ->and((int) $itemFresh->bank_id)->toBe((int) $bankTujuan->id)
        ->and((int) $itemFresh->soal_id)->toBe((int) $soalBaru->id)
        ->and(Question::where('question_bank_id', $bankLain->id)->count())->toBe(1);
});

