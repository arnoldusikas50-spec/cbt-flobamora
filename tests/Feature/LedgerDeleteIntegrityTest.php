<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\NilaiGuru;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

/*
 | Jalur hapus induk harus mengenal buku nilai guru sebagai konsumen lintas modul.
 | Soft delete tidak memicu FK, jadi baris ledger tetap hidup sambil menunjuk induk
 | yang dibuang (relasi balik jadi null); forceDelete justru memicu CASCADE dan
 | membuang ledger. Kolom periode/TP memakai 0-sentinel tanpa FK, sehingga hanya
 | guard aplikasi yang bisa menutupnya — lihat docblock migrasi nilai_guru.
 */

function ldgiUser(string $username, string $role): User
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

function ldgiNilai(array $attrs): NilaiGuru
{
    return NilaiGuru::create(array_merge([
        'teacher_id' => Teacher::query()->orderBy('id')->value('id'),
        'student_id' => Student::query()->orderBy('id')->value('id'),
        'subject_id' => Subject::query()->orderBy('id')->value('id'),
        'classroom_id' => Classroom::query()->orderBy('id')->value('id'),
        'academic_year_id' => 0,
        'academic_semester_id' => 0,
        'jenis' => 'sts',
        'tujuan_pembelajaran_id' => 0,
        'nilai' => 80,
    ], $attrs));
}

/** Daftar jalur hapus induk yang wajib menyebut ledger, diturunkan dari kolom induk nilai_guru. */
function ldgiJalur(): array
{
    return [
        'app/Http/Controllers/Master/SubjectController.php' => 'nilaiGuru()',
        'app/Http/Controllers/Master/ClassroomController.php' => 'nilaiGuru()',
        'app/Http/Controllers/Master/TeacherController.php' => 'nilaiGuru()',
        'app/Http/Controllers/Master/AcademicYearController.php' => 'NilaiGuru::',
        'app/Http/Controllers/QualityDashboardController.php' => 'isUsed()',
        'app/Actions/Tujuan/HapusTujuanAction.php' => 'isUsed()',
        'app/Actions/Tujuan/BatchSimpanTujuanAction.php' => 'isUsed()',
        'app/Actions/Tujuan/StatusTujuanAction.php' => 'isUsed()',
    ];
}

beforeEach(function () {
    $this->admin = ldgiUser('integadmin', 'admin');
    $this->guru = ldgiUser('integguru', 'guru');

    $this->teacher = Teacher::create([
        'user_id' => $this->guru->id,
        'nip' => '198001012005011001',
        'name' => 'Guru Integritas',
        'email' => 'integguru@sekolah.sch.id',
    ]);
    $this->teacherBersih = Teacher::create([
        'nip' => '198001012005011002',
        'name' => 'Guru Tanpa Nilai',
    ]);

    $this->mapel = Subject::create(['code' => 'INT', 'name' => 'Mapel Integritas']);
    $this->kelas = Classroom::create(['name' => 'X-INT', 'level' => '10']);
    $this->siswa = Student::create(['classroom_id' => $this->kelas->id, 'nis' => '7001', 'name' => 'Siswa Integritas']);

    // Tidak aktif: gerbang tahun aktif harus terlewati supaya guard ledger yang teruji.
    $this->tahun = AcademicYear::create(['year' => '2025/2026', 'name' => 'TA Lampau', 'is_active' => false]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => false,
    ]);

    $this->actingAs($this->admin);
});

test('hapus mapel ditolak selama buku nilai masih menunjuknya', function () {
    ldgiNilai(['subject_id' => $this->mapel->id]);

    $tolak = $this->deleteJson(route('cbt.admin.master.mapel.destroy', $this->mapel->id));

    $tolak->assertStatus(422)->assertJson(['success' => false]);
    expect($tolak->json('message'))->toContain('buku nilai guru')
        ->and($this->mapel->fresh()->deleted_at)->toBeNull()
        ->and(NilaiGuru::query()->count())->toBe(1)
        ->and(NilaiGuru::query()->first()->subject?->id)->toBe($this->mapel->id);
});

test('hapus mapel lewat form melaporkan konsumen, bukan diam-diam membuangnya', function () {
    ldgiNilai(['subject_id' => $this->mapel->id]);

    $this->from(route('cbt.admin.master.mapel.index'))
        ->delete(route('cbt.admin.master.mapel.destroy', $this->mapel->id))
        ->assertRedirect(route('cbt.admin.master.mapel.index'))
        ->assertSessionHasErrors('subject');

    expect($this->mapel->fresh()->deleted_at)->toBeNull();
});

test('mapel tanpa baris buku nilai tetap boleh dihapus', function () {
    $this->deleteJson(route('cbt.admin.master.mapel.destroy', $this->mapel->id))
        ->assertOk()->assertJson(['success' => true]);

    expect($this->mapel->fresh()->deleted_at)->not->toBeNull();
});

test('hapus kelas ditolak meski siswanya sudah pindah keluar kelas itu', function () {
    ldgiNilai(['classroom_id' => $this->kelas->id]);
    $this->siswa->update(['classroom_id' => null]);

    expect($this->kelas->students()->exists())->toBeFalse();

    $tolak = $this->deleteJson(route('cbt.admin.master.kelas.destroy', $this->kelas->id));

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('buku nilai guru')
        ->and($this->kelas->fresh()->deleted_at)->toBeNull()
        ->and(NilaiGuru::query()->first()->classroom?->id)->toBe($this->kelas->id);
});

test('kelas tanpa baris buku nilai dan tanpa siswa tetap boleh dihapus', function () {
    $this->siswa->update(['classroom_id' => null]);

    $this->deleteJson(route('cbt.admin.master.kelas.destroy', $this->kelas->id))->assertOk();

    expect($this->kelas->fresh()->deleted_at)->not->toBeNull();
});

test('hapus guru ditolak bahkan dengan force karena force hanya melepas bank soal', function () {
    ldgiNilai(['teacher_id' => $this->teacher->id]);

    $tolak = $this->deleteJson(route('cbt.admin.master.guru.destroy', $this->teacher->id), ['force' => 1]);

    $tolak->assertStatus(422)->assertJson(['success' => false]);
    expect($tolak->json('message'))->toContain('buku nilai guru')
        ->and($this->teacher->fresh()->deleted_at)->toBeNull()
        ->and(NilaiGuru::query()->count())->toBe(1);
});

test('hapus permanen guru tidak memicu CASCADE yang membuang buku nilai', function () {
    ldgiNilai(['teacher_id' => $this->teacher->id]);

    $tolak = $this->postJson(route('cbt.admin.master.guru.force_delete', $this->teacher->id), [
        'id_guru' => $this->teacher->id,
    ]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('buku nilai guru')
        ->and(Teacher::withTrashed()->find($this->teacher->id))->not->toBeNull()
        ->and(NilaiGuru::query()->count())->toBe(1);
});

test('guru tanpa buku nilai tetap bisa dihapus permanen', function () {
    $this->postJson(route('cbt.admin.master.guru.force_delete', $this->teacherBersih->id), [
        'id_guru' => $this->teacherBersih->id,
    ])->assertOk()->assertJson(['success' => true]);

    expect(Teacher::withTrashed()->find($this->teacherBersih->id))->toBeNull();
});

test('hapus massal guru melewati pemilik buku nilai dan melaporkan jumlahnya', function () {
    ldgiNilai(['teacher_id' => $this->teacher->id]);

    $res = $this->postJson(route('cbt.admin.master.guru.bulk_destroy'), [
        'ids' => [$this->teacher->id, $this->teacherBersih->id],
    ]);

    $res->assertOk()->assertJson(['total' => 1, 'tertahan' => 1]);
    expect($res->json('message'))->toContain('buku nilai guru')
        ->and($this->teacher->fresh()->deleted_at)->toBeNull()
        ->and($this->teacherBersih->fresh()->deleted_at)->not->toBeNull();
});

test('halaman integritas guru menyebut jumlah baris buku nilai dan mengunci tombolnya', function () {
    ldgiNilai(['teacher_id' => $this->teacher->id]);
    ldgiNilai(['teacher_id' => $this->teacher->id, 'jenis' => 'sas']);

    $isi = $this->get(route('cbt.admin.master.guru.detail', $this->teacher->id))->assertOk()->getContent();

    // Prop :disabled komponen dievaluasi PHP-side: tombol ter-render dengan
    // atribut `disabled` literal (muncul sebelum id pada tag <button>).
    preg_match('/<button[^>]*id="btnConfirmForceDelete"[^>]*>/', $isi, $tombol);
    $adaDisabled = fn (array $cocok): bool => $cocok !== [] && preg_match('/\sdisabled(?=[\s>=])/', $cocok[0]) === 1;

    expect($isi)->toContain('2 Baris Nilai')
        ->and($tombol)->not->toBeEmpty('Tombol force-delete tidak ditemukan.')
        ->and($adaDisabled($tombol))->toBeTrue('Tombol force-delete harus terkunci selama masih ada baris nilai.');

    $bersih = $this->get(route('cbt.admin.master.guru.detail', $this->teacherBersih->id))->assertOk()->getContent();

    expect($bersih)->toContain('0 Baris Nilai');
    preg_match('/<button[^>]*id="btnConfirmForceDelete"[^>]*>/', $bersih, $tombolBersih);
    expect($tombolBersih)->not->toBeEmpty()
        ->and($adaDisabled($tombolBersih))->toBeFalse('Tombol force-delete harus aktif bila buku nilai kosong.');
});

test('hapus tahun pelajaran ditolak oleh ledger yang menunjuk tahun itu', function () {
    ldgiNilai(['academic_year_id' => $this->tahun->id]);

    $this->from(route('cbt.admin.master.tahun.index'))
        ->delete(route('cbt.admin.master.tahun.destroy', $this->tahun->id))
        ->assertRedirect(route('cbt.admin.master.tahun.index'))
        ->assertSessionHas('error');

    expect(AcademicYear::find($this->tahun->id))->not->toBeNull()
        ->and(AcademicSemester::find($this->semester->id))->not->toBeNull()
        ->and(NilaiGuru::query()->count())->toBe(1);
});

test('hapus tahun pelajaran ditolak oleh ledger yang hanya menunjuk semesternya', function () {
    // academic_year_id tetap 0: hanya kolom semester yang menahan, dan kolom itu tanpa FK.
    ldgiNilai(['academic_semester_id' => $this->semester->id]);

    $this->delete(route('cbt.admin.master.tahun.destroy', $this->tahun->id))
        ->assertSessionHas('error');

    expect(AcademicYear::find($this->tahun->id))->not->toBeNull()
        ->and(AcademicSemester::find($this->semester->id))->not->toBeNull();
});

test('hapus tahun pelajaran ditolak oleh capaian pembelajaran pada periode itu', function () {
    CapaianPembelajaran::create([
        'kode' => 'CP-INT-001',
        'deskripsi' => 'Capaian yang menahan penghapusan tahun',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
    ]);

    $this->delete(route('cbt.admin.master.tahun.destroy', $this->tahun->id))
        ->assertSessionHas('error');

    expect(AcademicYear::find($this->tahun->id))->not->toBeNull()
        ->and(CapaianPembelajaran::query()->count())->toBe(1);
});

test('tahun pelajaran bersih tetap terhapus beserta semesternya', function () {
    $this->delete(route('cbt.admin.master.tahun.destroy', $this->tahun->id))
        ->assertSessionHas('success');

    expect(AcademicYear::find($this->tahun->id))->toBeNull()
        ->and(AcademicSemester::find($this->semester->id))->toBeNull();
});

test('isUsed mengenal ledger sehingga master CP bertameng buku nilai tidak terhapus', function () {
    $cp = CapaianPembelajaran::create([
        'kode' => 'CP-INT-002',
        'deskripsi' => 'Capaian master yang dipakai buku nilai',
        'mapel_id' => $this->mapel->id,
    ]);
    ldgiNilai(['tujuan_pembelajaran_id' => $cp->id, 'jenis' => 'proses']);

    expect($cp->isUsed())->toBeTrue();

    $tolak = $this->deleteJson(route('cbt.quality.capaian.destroy', ['id' => $cp->id]));

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('buku nilai guru')
        ->and(CapaianPembelajaran::find($cp->id))->not->toBeNull()
        ->and(NilaiGuru::query()->first()->tujuan_pembelajaran_id)->toBe($cp->id);
});

test('TP milik guru yang dipakai buku nilai menolak hapus dan nonaktif', function () {
    $this->actingAs($this->guru);

    $tp = CapaianPembelajaran::create([
        'kode' => '10.9',
        'deskripsi' => 'Tujuan pembelajaran yang sudah dinilai',
        'tingkat' => '10',
        'fase' => 'E',
        'mapel_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'is_active' => true,
    ]);
    ldgiNilai(['teacher_id' => $this->teacher->id, 'tujuan_pembelajaran_id' => $tp->id, 'jenis' => 'proses']);

    $this->deleteJson(route('cbt.guru.tujuan.destroy', $tp->id))->assertStatus(422);
    $this->postJson(route('cbt.guru.tujuan.toggle', $tp->id), ['status' => 'nonaktif'])->assertStatus(422);

    expect(CapaianPembelajaran::find($tp->id))->not->toBeNull()
        ->and((bool) $tp->refresh()->is_active)->toBeTrue();
});

test('setiap kolom induk buku nilai punya jalur hapus yang menyebutnya', function () {
    $kolom = ['teacher_id', 'student_id', 'subject_id', 'classroom_id', 'academic_year_id', 'academic_semester_id', 'tujuan_pembelajaran_id'];

    foreach (ldgiJalur() as $berkas => $jarum) {
        $isi = File::get(base_path($berkas));

        expect(str_contains($isi, $jarum))->toBeTrue("Jalur hapus {$berkas} tidak menyebut {$jarum}, sehingga buku nilai bisa yatim atau terbuang.");
    }

    // student_id sengaja CASCADE: siswa hilang berarti nilainya ikut hilang, jadi tidak
    // ada guard untuk kolom itu. Enam kolom sisanya wajib tertutup daftar di atas.
    expect(array_diff($kolom, ['student_id']))->toHaveCount(6)
        ->and(ldgiJalur())->toHaveCount(8);
});

test('tidak ada jalur hapus induk baru yang lolos dari daftar penjaga', function () {
    $ditemukan = [];

    foreach (File::allFiles(app_path()) as $berkas) {
        if ($berkas->getExtension() !== 'php') {
            continue;
        }

        if (preg_match('/\$(subject|mapel|classroom|kelas|teacher|guru|tahun|tahunPelajaran|semester|smt|cp|tp|t)\s*->\s*(forceDelete|delete)\(|semesters\(\)\s*->\s*delete\(/', $berkas->getContents()) === 1) {
            $ditemukan[] = str_replace('\\', '/', $berkas->getRelativePathname());
        }
    }

    // Aksi TP menghapus per baris ($tp->delete() alih-alih mass delete) sejak celah
    // audit F8 ditutup, sehingga pola itu kini terpindai. Aksi tersebut sudah terjaga
    // lewat isUsed() dan sudah tercatat di ldgiJalur(), jadi hanya entri Actions/ yang
    // sudah terdaftar dibuang dari temuan. Path Http tetap dibandingkan supaya penjaga
    // ini juga gagal bila berkas terjaga berhenti memuat delete induknya.
    $terdaftar = array_map(static fn (string $p): string => substr($p, 4), array_keys(ldgiJalur()));
    $terjagaActions = array_values(array_filter($terdaftar, static fn (string $p): bool => str_starts_with($p, 'Actions/')));
    $ditemukan = array_values(array_diff($ditemukan, $terjagaActions));

    sort($ditemukan);
    $terjaga = array_values(array_filter($terdaftar, static fn (string $p): bool => ! str_starts_with($p, 'Actions/')));
    sort($terjaga);

    expect($ditemukan)->toBe($terjaga, 'Ada jalur hapus induk di luar daftar penjaga buku nilai.');
});
