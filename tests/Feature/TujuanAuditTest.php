<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\CapaianPembelajaranAudit;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

/*
|--------------------------------------------------------------------------
| Audit trail Tujuan Pembelajaran
|--------------------------------------------------------------------------
|
| Audit dipasang pada model event CapaianPembelajaran (created/updated/deleted).
| Sebelum perbaikan ini, toggle aktif/nonaktif dan hapus memakai mass update /
| mass delete lewat query builder, yang TIDAK memicu model event — jadi dua
| operasi paling penting (menonaktifkan dan menghapus TP) justru tidak pernah
| tercatat. Uji di sini mengunci perilaku yang benar: setiap jalur tulis harus
| meninggalkan baris di capaian_pembelajaran_audit.
|
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    // Rute tulis memakai throttle; mode parallel menjalankan test dalam urutan acak.
    Cache::clear();

    $this->user = User::create([
        'name' => 'Guru Audit',
        'username' => 'guru_audit',
        'email' => 'guru_audit@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->userLain = User::create([
        'name' => 'Guru Audit Lain',
        'username' => 'guru_audit_lain',
        'email' => 'guru_audit_lain@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->teacher = Teacher::create([
        'user_id' => $this->user->id,
        'nip' => '199001010011',
        'name' => 'Guru Audit',
        'email' => 'guru_audit@sekolah.sch.id',
    ]);

    $this->teacherLain = Teacher::create([
        'user_id' => $this->userLain->id,
        'nip' => '199001010012',
        'name' => 'Guru Audit Lain',
        'email' => 'guru_audit_lain@sekolah.sch.id',
    ]);

    $this->mapel = Subject::create(['code' => 'AUD', 'name' => 'Mapel Audit']);

    // Jalur massal (batch/salin/impor) memeriksa mapel yang diampukan lewat
    // assignments.mapel_kelas (kolom JSON), bukan relasi tabel.
    $this->teacher->update(['assignments' => [
        'mapel_kelas' => [
            ['id_mapel' => $this->mapel->id, 'nama_mapel' => $this->mapel->name, 'kelas' => [], 'kelas_id' => []],
        ],
        'ekstra_kelas' => [],
    ]]);

    $this->tahun = AcademicYear::create([
        'year' => '2026/2027',
        'name' => '2026/2027',
        'is_active' => true,
    ]);

    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    // Closure, bukan fungsi global: berkas uji lain sudah memakai nama seperti tpBaris.
    $this->buatTp = function (Teacher $guru, string $kode, array $attrs = []): CapaianPembelajaran {
        return CapaianPembelajaran::create(array_merge([
            'teacher_id' => $guru->id,
            'mapel_id' => $this->mapel->id,
            'academic_year_id' => $this->tahun->id,
            'academic_semester_id' => $this->semester->id,
            'tingkat' => '10',
            'fase' => 'E',
            'kode' => $kode,
            'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca',
            'level_kognitif' => 'C4',
            'is_active' => true,
            'status' => 'approved',
        ], $attrs));
    };

    $this->audit = fn (int $tpId, string $aksi) => CapaianPembelajaranAudit::query()
        ->where('capaian_pembelajaran_id', $tpId)
        ->where('aksi', $aksi)
        ->orderBy('id')
        ->get();
});

/* ------------------------------------------------------------------
 | Toggle aktif/nonaktif
 ------------------------------------------------------------------ */

test('menonaktifkan satu TP mencatat audit UPDATE beserta nilai barunya', function () {
    $tp = ($this->buatTp)($this->teacher, '10.1');

    $this->actingAs($this->user)
        ->post(route('cbt.guru.tujuan.toggle', $tp->id), ['status' => 'nonaktif'])
        ->assertOk();

    $update = ($this->audit)($tp->id, 'UPDATE');

    expect($tp->fresh()->is_active)->toBeFalse()
        ->and($update)->toHaveCount(1)
        ->and((bool) $update->last()->perubahan['baru']['is_active'])->toBeFalse()
        ->and((bool) $update->last()->perubahan['lama']['is_active'])->toBeTrue()
        // Pencatat audit harus orang yang menekan tombol, bukan null.
        ->and($update->last()->user_id)->toBe($this->user->id);
});

test('toggle massal mencatat audit untuk setiap TP yang berubah', function () {
    $a = ($this->buatTp)($this->teacher, '10.1');
    $b = ($this->buatTp)($this->teacher, '10.2');

    $this->actingAs($this->user)
        ->post(route('cbt.guru.tujuan.bulk_toggle'), [
            'ids' => [$a->id, $b->id],
            'status' => 'nonaktif',
        ])
        ->assertOk();

    expect($a->fresh()->is_active)->toBeFalse()
        ->and($b->fresh()->is_active)->toBeFalse()
        ->and(($this->audit)($a->id, 'UPDATE'))->toHaveCount(1)
        ->and(($this->audit)($b->id, 'UPDATE'))->toHaveCount(1);
});

/* ------------------------------------------------------------------
 | Hapus
 ------------------------------------------------------------------ */

test('menghapus satu TP mencatat audit DELETE setelah barisnya hilang', function () {
    $tp = ($this->buatTp)($this->teacher, '10.1');
    $id = $tp->id;

    $this->actingAs($this->user)
        ->delete(route('cbt.guru.tujuan.destroy', $id))
        ->assertOk()
        ->assertJsonPath('deleted', 1);

    expect(CapaianPembelajaran::query()->whereKey($id)->exists())->toBeFalse();

    $hapus = ($this->audit)($id, 'DELETE');

    expect($hapus)->toHaveCount(1)
        // Audit tanpa FK: id TP tetap tersimpan sebagai penanda baris yang sudah tidak ada.
        ->and($hapus->last()->perubahan['kode'])->toBe('10.1')
        ->and($hapus->last()->user_id)->toBe($this->user->id);
});

test('hapus massal hanya mencatat TP milik sendiri', function () {
    $milik = ($this->buatTp)($this->teacher, '10.1');
    $milik2 = ($this->buatTp)($this->teacher, '10.2');
    $guruLain = ($this->buatTp)($this->teacherLain, '10.1');

    $this->actingAs($this->user)
        ->post(route('cbt.guru.tujuan.bulk_destroy'), [
            'ids' => [$milik->id, $milik2->id, $guruLain->id],
        ])
        ->assertOk()
        ->assertJsonPath('deleted', 2);

    expect(CapaianPembelajaran::query()->whereKey($guruLain->id)->exists())->toBeTrue()
        ->and(($this->audit)($milik->id, 'DELETE'))->toHaveCount(1)
        ->and(($this->audit)($milik2->id, 'DELETE'))->toHaveCount(1)
        // TP guru lain tidak boleh tersentuh, jadi tidak ada jejak audit untuknya.
        ->and(($this->audit)($guruLain->id, 'DELETE'))->toHaveCount(0);
});

/* ------------------------------------------------------------------
 | Jalur tulis massal
 ------------------------------------------------------------------ */

test('batch mode timpa mencatat audit DELETE untuk TP lama dan CREATE untuk penggantinya', function () {
    $lama = ($this->buatTp)($this->teacher, '10.1', ['deskripsi' => 'Rumusan lama yang akan diganti seluruhnya']);
    $idLama = $lama->id;

    $this->actingAs($this->user)->postJson(route('cbt.guru.tujuan.batch'), [
        'data' => [[
            'mapel_id' => $this->mapel->id,
            'tingkat' => 10,
            'academic_semester_id' => $this->semester->id,
            'deskripsi' => 'Mengevaluasi keefektifan langkah pemecahan masalah',
        ]],
        'replace' => true,
    ])->assertOk()->assertJsonPath('replaced', 1);

    expect(CapaianPembelajaran::query()->whereKey($idLama)->exists())->toBeFalse();

    $hapus = ($this->audit)($idLama, 'DELETE');

    expect($hapus)->toHaveCount(1)
        ->and($hapus->last()->perubahan['kode'])->toBe('10.1')
        ->and($hapus->last()->user_id)->toBe($this->user->id);

    $baru = CapaianPembelajaran::query()
        ->where('deskripsi', 'Mengevaluasi keefektifan langkah pemecahan masalah')
        ->first();

    expect($baru)->not->toBeNull()
        ->and(($this->audit)($baru->id, 'CREATE'))->toHaveCount(1);
});

test('batch mode tambah mencatat audit CREATE untuk setiap baris baru', function () {
    $this->actingAs($this->user)->postJson(route('cbt.guru.tujuan.batch'), [
        'data' => [[
            'mapel_id' => $this->mapel->id,
            'tingkat' => 10,
            'deskripsi' => 'Menyusun laporan hasil pengamatan lapangan',
        ]],
    ])->assertOk()->assertJsonPath('saved', 1);

    $tp = CapaianPembelajaran::query()
        ->where('deskripsi', 'Menyusun laporan hasil pengamatan lapangan')
        ->first();

    expect($tp)->not->toBeNull()
        ->and(($this->audit)($tp->id, 'CREATE'))->toHaveCount(1);
});

test('duplikasi TP mencatat audit CREATE pada salinannya', function () {
    $tp = ($this->buatTp)($this->teacher, '10.1');

    $res = $this->actingAs($this->user)
        ->post(route('cbt.guru.tujuan.duplicate', $tp->id))
        ->assertOk();

    $idBaru = (int) $res->json('id');
    $create = ($this->audit)($idBaru, 'CREATE');

    expect($idBaru)->not->toBe($tp->id)
        ->and($create)->toHaveCount(1)
        ->and($create->last()->perubahan['kode'])->toBe('10.1-COPY')
        // Baris asal hanya punya jejak CREATE-nya sendiri, tidak ikut ter-UPDATE.
        ->and(($this->audit)($tp->id, 'UPDATE'))->toHaveCount(0);
});

test('salin dari semester lain mencatat audit CREATE untuk tiap TP tersalin', function () {
    $semesterLalu = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Genap',
        'is_active' => false,
    ]);

    $asal = ($this->buatTp)($this->teacher, '10.1', [
        'academic_semester_id' => $semesterLalu->id,
        'deskripsi' => 'Rumusan semester lalu yang akan disalin ke semester aktif',
    ]);

    $this->actingAs($this->user)->postJson(route('cbt.guru.tujuan.copy_from'), [
        'mapel_id' => $this->mapel->id,
        'semester_asal' => $semesterLalu->id,
    ])->assertOk()->assertJsonPath('copied', 1);

    $baru = CapaianPembelajaran::query()
        ->where('academic_semester_id', $this->semester->id)
        ->where('deskripsi', 'Rumusan semester lalu yang akan disalin ke semester aktif')
        ->first();

    expect($baru)->not->toBeNull()
        ->and(($this->audit)($baru->id, 'CREATE'))->toHaveCount(1)
        ->and(($this->audit)($asal->id, 'CREATE'))->toHaveCount(1);
});

test('impor CSV mencatat audit CREATE untuk tiap baris tersimpan', function () {
    $isi = "Kode TP,Rumusan TP,Tingkat\n10.1,Menganalisis pola bilangan pada barisan aritmetika,10";

    $this->actingAs($this->user)->post(route('cbt.guru.tujuan.import'), [
        'mapel_id' => $this->mapel->id,
        'file_csv' => UploadedFile::fake()->createWithContent('tp.csv', $isi),
    ])->assertOk()->assertJsonPath('saved', 1);

    $tp = CapaianPembelajaran::query()
        ->where('deskripsi', 'Menganalisis pola bilangan pada barisan aritmetika')
        ->first();

    expect($tp)->not->toBeNull()
        ->and(($this->audit)($tp->id, 'CREATE'))->toHaveCount(1);
});

/* ------------------------------------------------------------------
 | Jalur lain (kontrol): sudah memakai model event
 ------------------------------------------------------------------ */

test('menyetujui TP tetap mencatat audit UPDATE', function () {
    $this->userAdmin = User::create([
        'name' => 'Admin Audit',
        'username' => 'admin_audit',
        'email' => 'admin_audit@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $tp = ($this->buatTp)($this->teacher, '10.1', ['status' => 'draft']);

    // Admin/panitia menulis atas nama guru yang dipilih lewat id_guru.
    $this->actingAs($this->userAdmin)
        ->post(route('cbt.guru.tujuan.approve', $tp->id), ['id_guru' => $this->teacher->id])
        ->assertOk();

    $update = ($this->audit)($tp->id, 'UPDATE');

    expect($tp->fresh()->status)->toBe('approved')
        ->and($update)->not->toBeEmpty()
        ->and($update->last()->perubahan['baru']['status'])->toBe('approved');
});
