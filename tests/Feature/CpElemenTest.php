<?php

use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\CpElemen;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CakupanCpService;
use App\Services\CpElemenSync;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->mapel = Subject::create(['code' => 'CE', 'name' => 'Matematika']);
    $user = User::create([
        'name' => 'Guru CE',
        'username' => 'guru_ce',
        'email' => 'guru_ce@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->teacher = Teacher::create(['user_id' => $user->id, 'nip' => '999', 'name' => 'Guru CE']);
});

test('sinkronkanMaster membuat satu cp_elemen per nama elemen', function () {
    $cp = CapaianPembelajaran::create([
        'kode' => 'CP.1',
        'deskripsi' => 'CP bilangan',
        'elemen_cp' => 'Bilangan',
        'mapel_id' => $this->mapel->id,
    ]);

    (new CpElemenSync)->sinkronkanMaster($cp);

    expect(CpElemen::where('capaian_pembelajaran_id', $cp->id)->count())->toBe(1)
        ->and(CpElemen::first()->nama)->toBe('Bilangan');
});

test('sinkronkanMaster tidak menduplikasi elemen yang sama', function () {
    $cp = CapaianPembelajaran::create([
        'kode' => 'CP.1',
        'deskripsi' => 'CP bilangan',
        'elemen_cp' => 'Bilangan',
        'mapel_id' => $this->mapel->id,
    ]);

    (new CpElemenSync)->sinkronkanMaster($cp);
    (new CpElemenSync)->sinkronkanMaster($cp->fresh());

    expect(CpElemen::where('capaian_pembelajaran_id', $cp->id)->count())->toBe(1);
});

test('sinkronkanMaster merename in-place bila hanya satu elemen dan nama berubah', function () {
    $cp = CapaianPembelajaran::create([
        'kode' => 'CP.1',
        'deskripsi' => 'CP bilangan',
        'elemen_cp' => 'Bilangan',
        'mapel_id' => $this->mapel->id,
    ]);

    (new CpElemenSync)->sinkronkanMaster($cp);
    $elemenId = CpElemen::first()->id;

    $cp->update(['elemen_cp' => 'Aljabar']);
    (new CpElemenSync)->sinkronkanMaster($cp->fresh());

    expect(CpElemen::first()->id)->toBe($elemenId)
        ->and(CpElemen::first()->nama)->toBe('Aljabar');
});

test('sinkronkanMaster melewati elemen kosong', function () {
    $cp = CapaianPembelajaran::create([
        'kode' => 'CP.1',
        'deskripsi' => 'CP tanpa elemen',
        'elemen_cp' => null,
        'mapel_id' => $this->mapel->id,
    ]);

    (new CpElemenSync)->sinkronkanMaster($cp);

    expect(CpElemen::count())->toBe(0);
});

test('backfillSemua menautkan elemen_id hanya bila cp_id menunjuk master dan nama cocok', function () {
    $master = CapaianPembelajaran::create([
        'kode' => 'CP.M',
        'deskripsi' => 'CP master',
        'elemen_cp' => 'Bilangan',
        'mapel_id' => $this->mapel->id,
    ]);

    (new CpElemenSync)->sinkronkanMaster($master);

    $tp = CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_semester_id' => 0,
        'kode' => '10.1',
        'deskripsi' => 'TP',
        'cp_id' => $master->id,
        'elemen_cp' => 'Bilangan',
        'status' => 'approved',
        'is_active' => true,
    ]);

    (new CpElemenSync)->backfillSemua();

    expect($tp->fresh()->elemen_id)->toBe(CpElemen::first()->id);
});

test('backfillSemua tidak menautkan TP tanpa cp_id', function () {
    CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_semester_id' => 0,
        'kode' => '10.1',
        'deskripsi' => 'TP',
        'elemen_cp' => 'Bilangan',
        'status' => 'approved',
        'is_active' => true,
    ]);

    (new CpElemenSync)->backfillSemua();

    expect(CapaianPembelajaran::whereNotNull('teacher_id')->first()->elemen_id)->toBeNull();
});

test('backfillSemua tidak menautkan TP bila nama elemen tidak cocok', function () {
    $master = CapaianPembelajaran::create([
        'kode' => 'CP.M',
        'deskripsi' => 'CP master',
        'elemen_cp' => 'Aljabar',
        'mapel_id' => $this->mapel->id,
    ]);

    (new CpElemenSync)->sinkronkanMaster($master);

    $tp = CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_semester_id' => 0,
        'kode' => '10.1',
        'deskripsi' => 'TP',
        'cp_id' => $master->id,
        'elemen_cp' => 'Bilangan',
        'status' => 'approved',
        'is_active' => true,
    ]);

    (new CpElemenSync)->backfillSemua();

    expect($tp->fresh()->elemen_id)->toBeNull();
});

test('backfillSemua idempoten', function () {
    $master = CapaianPembelajaran::create([
        'kode' => 'CP.M',
        'deskripsi' => 'CP master',
        'elemen_cp' => 'Bilangan',
        'mapel_id' => $this->mapel->id,
    ]);

    (new CpElemenSync)->sinkronkanMaster($master);

    $tp = CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_semester_id' => 0,
        'kode' => '10.1',
        'deskripsi' => 'TP',
        'cp_id' => $master->id,
        'elemen_cp' => 'Bilangan',
        'status' => 'approved',
        'is_active' => true,
    ]);

    (new CpElemenSync)->backfillSemua();
    $first = $tp->fresh()->elemen_id;
    (new CpElemenSync)->backfillSemua();

    expect($tp->fresh()->elemen_id)->toBe($first)
        ->and(CpElemen::count())->toBe(1);
});

test('menghapus master CP menghapus cp_elemen terkait (cascade)', function () {
    $cp = CapaianPembelajaran::create([
        'kode' => 'CP.1',
        'deskripsi' => 'CP',
        'elemen_cp' => 'Bilangan',
        'mapel_id' => $this->mapel->id,
    ]);

    (new CpElemenSync)->sinkronkanMaster($cp);
    expect(CpElemen::count())->toBe(1);

    $cp->delete();

    expect(CpElemen::count())->toBe(0);
});
test('cakupan CP mengenali TP lewat elemen_id', function () {
    $master = CapaianPembelajaran::create(['kode' => 'CP.M', 'deskripsi' => 'CP master', 'elemen_cp' => 'Bilangan', 'fase' => 'E', 'mapel_id' => $this->mapel->id]);
    (new CpElemenSync)->sinkronkanMaster($master);
    $elemen = CpElemen::first();

    CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_semester_id' => 0,
        'kode' => '10.1',
        'deskripsi' => 'TP',
        'elemen_id' => $elemen->id,
        'status' => 'approved',
        'is_active' => true,
    ]);

    $hasil = app(CakupanCpService::class)->untuk($this->teacher, $this->mapel->id, 'E');

    expect($hasil['total'])->toBe(1)
        ->and($hasil['tercakup'])->toBe(1)
        ->and($hasil['baris'][0]['elemen'])->toBe('Bilangan');
});
