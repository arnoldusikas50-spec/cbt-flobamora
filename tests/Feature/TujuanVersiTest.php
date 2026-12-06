<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaranVersi;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\TujuanVersiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

/*
|--------------------------------------------------------------------------
| Versi & approval TP (fase 5)
|--------------------------------------------------------------------------
|
| DoD fase 5: approve → ubah → pulihkan versi 1 menghasilkan konten identik.
| Snapshot dibuat pada dua pemicu: approve dan perubahan materi TP approved.
|
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::clear();

    $this->user = User::create([
        'name' => 'Guru Versi', 'username' => 'guru_versi',
        'email' => 'guru_versi@sekolah.sch.id', 'password' => bcrypt('secret'),
        'role' => 'guru', 'is_active' => true,
    ]);
    $this->userLain = User::create([
        'name' => 'Guru Versi Lain', 'username' => 'guru_versi_lain',
        'email' => 'guru_versi_lain@sekolah.sch.id', 'password' => bcrypt('secret'),
        'role' => 'guru', 'is_active' => true,
    ]);
    $this->userAdmin = User::create([
        'name' => 'Admin Versi', 'username' => 'admin_versi',
        'email' => 'admin_versi@sekolah.sch.id', 'password' => bcrypt('secret'),
        'role' => 'admin', 'is_active' => true,
    ]);

    $this->teacher = Teacher::create([
        'user_id' => $this->user->id, 'nip' => '199001010021',
        'name' => 'Guru Versi', 'email' => 'guru_versi@sekolah.sch.id',
    ]);
    $this->teacherLain = Teacher::create([
        'user_id' => $this->userLain->id, 'nip' => '199001010022',
        'name' => 'Guru Versi Lain', 'email' => 'guru_versi_lain@sekolah.sch.id',
    ]);

    $this->mapel = Subject::create(['code' => 'VR', 'name' => 'Mapel Versi']);

    // Gerbang pastikanMapelDiampu membaca assignments.mapel_kelas (JSON).
    $this->teacher->update(['assignments' => [
        'mapel_kelas' => [
            ['id_mapel' => $this->mapel->id, 'nama_mapel' => $this->mapel->name, 'kelas' => [], 'kelas_id' => []],
        ],
        'ekstra_kelas' => [],
    ]]);

    $this->tahun = AcademicYear::create([
        'year' => '2026/2027', 'name' => '2026/2027', 'is_active' => true,
    ]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id, 'semester' => 'Ganjil', 'is_active' => true,
    ]);

    $this->buatTp = function (string $kode, array $attrs = []): CapaianPembelajaran {
        return CapaianPembelajaran::create(array_merge([
            'teacher_id' => $this->teacher->id,
            'mapel_id' => $this->mapel->id,
            'academic_year_id' => $this->tahun->id,
            'academic_semester_id' => $this->semester->id,
            'tingkat' => '10',
            'fase' => 'E',
            'kode' => $kode,
            'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca siswa',
            'materi_pokok' => 'Teks eksplanasi',
            'level_kognitif' => 'C4',
            'is_active' => true,
            'status' => 'draft',
        ], $attrs));
    };

    // Payload minimum yang diterima SimpanTujuanRequest untuk update.
    $this->payloadUpdate = fn (CapaianPembelajaran $tp, array $ubah = []): array => array_merge([
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'academic_semester_id' => $this->semester->id,
        'fase' => 'E',
        'kode' => $tp->kode,
        'deskripsi' => $tp->deskripsi,
        'materi_pokok' => $tp->materi_pokok,
        'level_kognitif' => $tp->level_kognitif,
    ], $ubah);

    $this->approveSebagaiAdmin = function (CapaianPembelajaran $tp): void {
        $this->actingAs($this->userAdmin)
            ->post(route('cbt.guru.tujuan.approve', $tp->id), ['id_guru' => $this->teacher->id])
            ->assertOk();
    };
});

/* ------------------------------------------------------------------
 | Pemicu snapshot
 ------------------------------------------------------------------ */

test('approve mencatat snapshot versi 1 berisi konten approved', function () {
    $tp = ($this->buatTp)('10.1');

    ($this->approveSebagaiAdmin)($tp);

    $versi = TujuanPembelajaranVersi::where('tujuan_pembelajaran_id', $tp->id)->get();

    expect($versi)->toHaveCount(1)
        ->and($versi->first()->versi)->toBe(1)
        ->and($versi->first()->alasan)->toBe('approve')
        ->and($versi->first()->arsip)->toBeFalse()
        ->and($versi->first()->user_id)->toBe($this->userAdmin->id)
        ->and($versi->first()->snapshot['status'])->toBe('approved')
        ->and($versi->first()->snapshot['deskripsi'])->toBe($tp->deskripsi)
        // `versi` kolom TP-only — tidak ikut view union, baca lewat model TP.
        ->and(\App\Models\Kurikulum\TujuanPembelajaran::find($tp->id)->versi)->toBe(1);
});

test('perubahan materi pada TP approved mengarsipkan konten lama lalu draft', function () {
    $tp = ($this->buatTp)('10.1');
    ($this->approveSebagaiAdmin)($tp);

    $this->actingAs($this->user)
        ->put(route('cbt.guru.tujuan.update', $tp->id), ($this->payloadUpdate)($tp->fresh(), [
            'deskripsi' => 'Menjelaskan struktur teks eksplanasi melalui presentasi',
        ]))
        ->assertOk();

    $versi = TujuanPembelajaranVersi::where('tujuan_pembelajaran_id', $tp->id)
        ->orderBy('versi')->get();

    // v1 = approve, v2 = arsip konten approved pra-update.
    expect($versi)->toHaveCount(2)
        ->and($versi[1]->alasan)->toBe('perubahan_materi')
        ->and($versi[1]->arsip)->toBeTrue()
        ->and($versi[1]->snapshot['deskripsi'])->toBe($tp->deskripsi)
        ->and($tp->fresh()->status)->toBe('draft')
        ->and($tp->fresh()->deskripsi)->toBe('Menjelaskan struktur teks eksplanasi melalui presentasi');
});

test('update tanpa perubahan materi tidak membuat snapshot baru', function () {
    $tp = ($this->buatTp)('10.1');
    ($this->approveSebagaiAdmin)($tp);
    $sebelum = TujuanPembelajaranVersi::count();

    // Simpan ulang dengan konten identik — tidak ada bidangMateri yang berubah.
    $this->actingAs($this->user)
        ->put(route('cbt.guru.tujuan.update', $tp->id), ($this->payloadUpdate)($tp->fresh()))
        ->assertOk();

    expect(TujuanPembelajaranVersi::count())->toBe($sebelum);
});

test('edit TP draft tidak membuat snapshot', function () {
    $tp = ($this->buatTp)('10.1'); // draft

    $this->actingAs($this->user)
        ->put(route('cbt.guru.tujuan.update', $tp->id), ($this->payloadUpdate)($tp, [
            'deskripsi' => 'Mengidentifikasi gagasan pokok teks eksplanasi',
        ]))
        ->assertOk();

    expect(TujuanPembelajaranVersi::count())->toBe(0);
});

/* ------------------------------------------------------------------
 | DoD: approve → ubah → pulihkan versi 1 → konten identik
 ------------------------------------------------------------------ */

test('pulihkan versi approved mereproduksi konten semula (status draft)', function () {
    $tp = ($this->buatTp)('10.1');
    ($this->approveSebagaiAdmin)($tp);

    $approved = $tp->fresh()->getAttributes();
    $kolomCek = ['kode', 'deskripsi', 'materi_pokok', 'tp_sikap', 'tp_keterampilan',
        'level_kognitif', 'kriteria_ketercapaian', 'kode_cp', 'elemen_cp',
        'mapel_id', 'tingkat', 'fase', 'cp_id', 'elemen_id'];

    // Ubah materi → TP jadi draft, konten approved terarsip di v1.
    $this->actingAs($this->user)
        ->put(route('cbt.guru.tujuan.update', $tp->id), ($this->payloadUpdate)($tp->fresh(), [
            'deskripsi' => 'Menjelaskan struktur teks eksplanasi melalui presentasi',
            'materi_pokok' => 'Materi baru',
        ]))
        ->assertOk();

    // Pulihkan versi 1 (= snapshot approve).
    $this->actingAs($this->user)
        ->post(route('cbt.guru.tujuan.versi_pulihkan', ['id' => $tp->id, 'versi' => 1]), [
            'id_guru' => '',
        ])
        ->assertOk();

    $pulih = $tp->fresh();

    foreach ($kolomCek as $k) {
        expect((string) ($pulih->{$k} ?? ''))->toBe((string) ($approved[$k] ?? ''));
    }

    // Restore tidak membawa kembali persetujuan.
    expect($pulih->status)->toBe('draft')
        ->and($pulih->disetujui_oleh)->toBeNull()
        ->and($pulih->disetujui_at)->toBeNull();

    // State pra-restore ikut tersimpan sebagai versi baru.
    $alasan = TujuanPembelajaranVersi::where('tujuan_pembelajaran_id', $tp->id)
        ->pluck('alasan')->all();
    expect($alasan)->toContain('pra_pulihkan');
});

/* ------------------------------------------------------------------
 | Akses & dedup
 ------------------------------------------------------------------ */

test('guru lain tidak bisa melihat atau memulihkan versi TP', function () {
    $tp = ($this->buatTp)('10.1');
    ($this->approveSebagaiAdmin)($tp);

    $this->actingAs($this->userLain)
        ->getJson(route('cbt.guru.tujuan.versi', $tp->id))
        ->assertStatus(422);

    $this->actingAs($this->userLain)
        ->postJson(route('cbt.guru.tujuan.versi_pulihkan', ['id' => $tp->id, 'versi' => 1]))
        ->assertStatus(422);
});

test('endpoint daftar versi mengembalikan riwayat untuk pemilik', function () {
    $tp = ($this->buatTp)('10.1');
    ($this->approveSebagaiAdmin)($tp);

    $res = $this->actingAs($this->user)
        ->getJson(route('cbt.guru.tujuan.versi', $tp->id))
        ->assertOk();

    expect($res->json('data'))->toHaveCount(1)
        ->and($res->json('data.0.alasan'))->toBe('approve');
});

test('snapshot konten identik tidak menggandakan versi (dedup hash)', function () {
    $tp = ($this->buatTp)('10.1', ['status' => 'approved']);
    $model = \App\Models\Kurikulum\TujuanPembelajaran::find($tp->id);
    $svc = app(TujuanVersiService::class);

    $v1 = $svc->snapshot($model, 'approve', $this->userAdmin);
    $v2 = $svc->snapshot($model->fresh(), 'approve', $this->userAdmin);

    expect($v1)->not->toBeNull()
        ->and($v2)->toBeNull()
        ->and(TujuanPembelajaranVersi::where('tujuan_pembelajaran_id', $tp->id)->count())->toBe(1);
});

test('update alokasi ATP tidak membuat snapshot versi', function () {
    $tp = ($this->buatTp)('10.1', ['status' => 'approved']);

    $model = \App\Models\Kurikulum\TujuanPembelajaran::find($tp->id);
    $model->update(['urutan' => 3, 'jp' => 4]);

    expect(TujuanPembelajaranVersi::count())->toBe(0);
});
