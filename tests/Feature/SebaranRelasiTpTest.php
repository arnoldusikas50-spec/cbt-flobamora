<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulTemplate;
use App\Models\Kurikulum\SebaranMateri;
use App\Models\Kurikulum\SebaranMateriTp;
use App\Models\Kurikulum\SebaranMateriVersi;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->tahun = AcademicYear::create(['year' => '2026/2027', 'name' => '2026/2027', 'is_active' => true]);
    $this->ganjil = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'ganjil',
        'is_active' => true,
    ]);
    $this->genap = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'genap',
        'is_active' => false,
    ]);

    $this->guruUser = User::create([
        'name' => 'Guru Relasi TP',
        'username' => 'gururelasitp',
        'email' => 'gururelasitp@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->guru = Teacher::create([
        'user_id' => $this->guruUser->id,
        'nip' => '198202022008011002',
        'name' => 'Guru Relasi TP',
        'email' => 'guru.relasitp@sekolah.sch.id',
    ]);
    $this->mapel = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
    $this->mapelLain = Subject::create(['code' => 'BIN', 'name' => 'Bahasa Indonesia']);
});

function sebaranRelasiTp(Teacher $guru, Subject $mapel, array $attrs = []): TujuanPembelajaran
{
    static $urut = 0;
    $urut++;

    return TujuanPembelajaran::create(array_merge([
        'teacher_id' => $guru->id,
        'mapel_id' => $mapel->id,
        'academic_year_id' => AcademicYear::query()->where('is_active', true)->value('id'),
        'academic_semester_id' => AcademicSemester::query()->where('is_active', true)->value('id'),
        'tingkat' => '10',
        'fase' => 'E',
        'kode' => '10.'.(200 + $urut),
        'deskripsi' => 'TP uji relasi '.$urut,
        'materi_pokok' => 'Materi '.$urut,
        'status' => 'approved',
        'is_active' => true,
        'urutan' => $urut,
    ], $attrs));
}

function sebaranRelasiKirim(User $user, Subject $mapel, array $override = [])
{
    return test()->actingAs($user)->postJson(route('cbt.guru.sebaran.store'), array_merge([
        'subject_id' => $mapel->id,
        'nama_dokumen' => 'Sebaran Relasi TP',
        'fase' => 'E',
        'tingkat' => '10',
        'semester' => 'ganjil',
        'jp_per_minggu' => 4,
        'total_minggu_semester' => 18,
        'minggu_tidak_efektif' => 2,
        'fokus_materi' => '',
        'use_ai' => false,
    ], $override));
}

function sebaranRelasiIds(SebaranMateri $sebaran): array
{
    return collect((array) ($sebaran->materi_units ?? []))
        ->flatMap(fn ($unit) => (array) ($unit['tp_ids'] ?? []))
        ->map(fn ($id) => (int) $id)
        ->unique()
        ->sort()
        ->values()
        ->all();
}

/** Dokumen Sebaran langsung ke tabel, untuk menguji data lama/tepi tanpa lewat generator. */
function sebaranRelasiDokumen(Teacher $guru, Subject $mapel, array $units, array $attrs = []): SebaranMateri
{
    static $urut = 0;
    $urut++;

    return SebaranMateri::create(array_merge([
        'kode_sebaran' => sprintf('SEB-UJI-%04d', $urut),
        'nama_dokumen' => 'Dokumen Uji '.$urut,
        'teacher_id' => $guru->id,
        'subject_id' => $mapel->id,
        'academic_year_id' => AcademicYear::query()->where('is_active', true)->value('id'),
        'academic_semester_id' => AcademicSemester::query()->where('is_active', true)->value('id'),
        'fase' => 'E',
        'tingkat' => '10',
        'jp_per_minggu' => 4,
        'total_minggu_semester' => 18,
        'minggu_tidak_efektif' => 2,
        'minggu_efektif' => 16,
        'jp_total' => 72,
        'jp_tidak_efektif' => 8,
        'jp_efektif' => 64,
        'rpe_data' => [],
        'materi_units' => $units,
        'status' => 'draft',
    ], $attrs));
}

it('hanya memakai TP yang cocok semester, tingkat, status, dan tahun ajaran', function () {
    $dipakai = sebaranRelasiTp($this->guru, $this->mapel);
    $tanpaTahun = sebaranRelasiTp($this->guru, $this->mapel, ['academic_year_id' => 0]);

    sebaranRelasiTp($this->guru, $this->mapel, ['academic_semester_id' => $this->genap->id, 'kode' => '10.301']);
    sebaranRelasiTp($this->guru, $this->mapel, ['tingkat' => '11', 'kode' => '10.302']);
    sebaranRelasiTp($this->guru, $this->mapel, ['fase' => 'F', 'kode' => '10.307']);
    sebaranRelasiTp($this->guru, $this->mapel, ['status' => 'draft', 'kode' => '10.303']);
    sebaranRelasiTp($this->guru, $this->mapel, ['is_active' => false, 'kode' => '10.304']);
    sebaranRelasiTp($this->guru, $this->mapel, ['atp_semester_id' => $this->genap->id, 'kode' => '10.305']);
    sebaranRelasiTp($this->guru, $this->mapelLain);
    sebaranRelasiTp(Teacher::create([
        'nip' => '198303032009011003',
        'name' => 'Guru Lain',
        'email' => 'guru.lain@sekolah.sch.id',
    ]), $this->mapel, ['kode' => '10.306']);

    sebaranRelasiKirim($this->guruUser, $this->mapel)->assertCreated();

    $sebaran = SebaranMateri::query()->firstOrFail();

    expect(sebaranRelasiIds($sebaran))->toBe(
        collect([$dipakai->id, $tanpaTahun->id])->sort()->values()->all()
    )->and($sebaran->tpLinks()->whereNotNull('tujuan_pembelajaran_id')->count())->toBe(2);
});

it('menandai TP snapshot yang sudah dihapus sebagai stale dan menghitung cakupan dari tautan', function () {
    $tetap = sebaranRelasiTp($this->guru, $this->mapel);
    $dihapus = sebaranRelasiTp($this->guru, $this->mapel);

    sebaranRelasiKirim($this->guruUser, $this->mapel)->assertCreated();

    $sebaran = SebaranMateri::query()->firstOrFail();
    $dihapus->delete();

    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.show', $sebaran))
        ->assertOk()
        ->assertViewHas('tpTotal', 1)
        ->assertViewHas('tpCovered', 1)
        ->assertViewHas('tpStale', 1)
        ->assertViewHas('stalePerUnit', fn ($map) => collect($map)->sum() === 1);

    expect(SebaranMateriTp::query()->whereNull('tujuan_pembelajaran_id')->count())->toBe(1)
        ->and(SebaranMateriTp::query()->where('tujuan_pembelajaran_id', $tetap->id)->exists())->toBeTrue();
});

it('mengambil label semester dari relasi, bukan dari nilai id', function () {
    $sebaran = new SebaranMateri(['academic_semester_id' => 9]);
    $sebaran->setRelation('academicSemester', new AcademicSemester(['semester' => 'genap']));

    expect($sebaran->labelSemester())->toBe('Genap');

    $lain = new SebaranMateri(['academic_semester_id' => 1]);
    $lain->setRelation('academicSemester', new AcademicSemester(['semester' => 'genap']));

    expect($lain->labelSemester())->toBe('Genap');
});

it('menolak guru membuat sebaran untuk mapel di luar penugasan', function () {
    $this->guru->update(['assignments' => ['mapel_kelas' => [['id_mapel' => $this->mapelLain->id]]]]);

    sebaranRelasiKirim($this->guruUser, $this->mapel)
        ->assertStatus(422)
        ->assertJsonValidationErrors('subject_id');

    sebaranRelasiKirim($this->guruUser, $this->mapelLain)->assertCreated();
});

it('mewajibkan admin memilih guru pengampu secara eksplisit', function () {
    $admin = User::create([
        'name' => 'Admin Sebaran',
        'username' => 'adminsebaran',
        'email' => 'adminsebaran@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    sebaranRelasiTp($this->guru, $this->mapel);

    sebaranRelasiKirim($admin, $this->mapel)
        ->assertStatus(422)
        ->assertJsonValidationErrors('teacher_id');

    sebaranRelasiKirim($admin, $this->mapel, ['teacher_id' => $this->guru->id])->assertCreated();
});

it('menyusun ulang dokumen dari TP yang sah dan menyimpan versi lama', function () {
    sebaranRelasiTp($this->guru, $this->mapel);

    sebaranRelasiKirim($this->guruUser, $this->mapel)->assertCreated();
    $sebaran = SebaranMateri::query()->firstOrFail();

    $this->actingAs($this->guruUser)
        ->postJson(route('cbt.guru.sebaran.regenerate', $sebaran), ['use_ai' => false])
        ->assertOk()
        ->assertJson(['ok' => true]);

    expect(SebaranMateriVersi::query()->where('sebaran_id', $sebaran->id)->count())->toBe(1)
        ->and(SebaranMateriVersi::query()->firstOrFail()->alasan)->toBe('sebelum_regenerate')
        ->and($sebaran->fresh()->status)->toBe('draft');

    $this->actingAs($this->guruUser)
        ->getJson(route('cbt.guru.sebaran.versi', $sebaran))
        ->assertOk()
        ->assertJsonPath('data.0.alasan_label', 'Disusun ulang')
        ->assertJsonPath('data.0.alasan', 'sebelum_regenerate');
});

it('mengalirkan status draf ke pengajuan guru lalu persetujuan admin', function () {
    sebaranRelasiTp($this->guru, $this->mapel);
    sebaranRelasiKirim($this->guruUser, $this->mapel)->assertCreated();
    $sebaran = SebaranMateri::query()->firstOrFail();

    $this->actingAs($this->guruUser)
        ->putJson(route('cbt.guru.sebaran.update', $sebaran), ['status' => 'diajukan'])
        ->assertOk();

    $this->actingAs($this->guruUser)
        ->putJson(route('cbt.guru.sebaran.update', $sebaran), ['status' => 'disetujui'])
        ->assertForbidden();

    $admin = User::create([
        'name' => 'Panitia Sebaran',
        'username' => 'panitiasebaran',
        'email' => 'panitiasebaran@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'panitia',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->putJson(route('cbt.guru.sebaran.update', $sebaran), ['status' => 'disetujui'])
        ->assertOk();

    expect($sebaran->fresh()->status)->toBe('disetujui');
});

it('mereset periode salinan ke tahun ajaran aktif', function () {
    $tahunLama = AcademicYear::create(['year' => '2025/2026', 'name' => '2025/2026', 'is_active' => false]);
    $semesterLama = AcademicSemester::create([
        'academic_year_id' => $tahunLama->id,
        'semester' => 'genap',
        'is_active' => false,
    ]);
    $tp = sebaranRelasiTp($this->guru, $this->mapel);

    $asal = SebaranMateri::create([
        'kode_sebaran' => 'SEB-MTK-2025-0001',
        'nama_dokumen' => 'Sebaran Lama',
        'teacher_id' => $this->guru->id,
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $tahunLama->id,
        'academic_semester_id' => $semesterLama->id,
        'fase' => 'E',
        'tingkat' => '10',
        'jp_per_minggu' => 4,
        'total_minggu_semester' => 18,
        'minggu_tidak_efektif' => 2,
        'minggu_efektif' => 16,
        'jp_total' => 72,
        'jp_tidak_efektif' => 8,
        'jp_efektif' => 64,
        'rpe_data' => [],
        'materi_units' => [[
            'urutan' => 1,
            'nama_unit' => 'Unit Lama',
            'lingkup_materi' => '',
            'tingkat_kesulitan' => 'sedang',
            'alokasi_jp' => 64,
            'jumlah_pertemuan' => 16,
            'tp_ids' => [$tp->id],
            'daftar_tp' => [['kode' => $tp->kode, 'deskripsi' => $tp->deskripsi]],
        ]],
        'meta' => [
            'status_meta' => ['status' => 'disetujui', 'oleh' => 'Admin Lama'],
            'catatan_revisi' => 'Catatan dari dokumen asal',
            'dipulihkan_dari_versi' => 7,
        ],
        'status' => 'disetujui',
    ]);

    $salinan = $this->actingAs($this->guruUser)
        ->postJson(route('cbt.guru.sebaran.duplicate', $asal))
        ->assertCreated()
        ->json('sebaran');

    expect((int) $salinan['academic_year_id'])->toBe($this->tahun->id)
        ->and((int) $salinan['academic_semester_id'])->toBe($this->ganjil->id)
        ->and($salinan['status'])->toBe('draft')
        ->and((int) $salinan['meta']['disalin_dari'])->toBe($asal->id)
        ->and($salinan['meta']['periode_direset'])->toBeTrue()
        // Metadata persetujuan dokumen asal tidak boleh menempel pada salinan draft.
        ->and($salinan['meta'])->not->toHaveKey('status_meta')
        ->and($salinan['meta'])->not->toHaveKey('catatan_revisi')
        ->and($salinan['meta'])->not->toHaveKey('dipulihkan_dari_versi');
});

it('membatasi hapus dokumen sesuai status dan peran', function () {
    sebaranRelasiTp($this->guru, $this->mapel);

    $idDraft = sebaranRelasiKirim($this->guruUser, $this->mapel)->assertCreated()->json('sebaran.id');
    $draft = SebaranMateri::findOrFail($idDraft);

    $this->actingAs($this->guruUser)
        ->deleteJson(route('cbt.guru.sebaran.destroy', $draft))
        ->assertOk();

    expect(SebaranMateri::find($idDraft))->toBeNull();

    $idDiajukan = sebaranRelasiKirim($this->guruUser, $this->mapel)->assertCreated()->json('sebaran.id');
    $diajukan = SebaranMateri::findOrFail($idDiajukan);

    $this->actingAs($this->guruUser)
        ->putJson(route('cbt.guru.sebaran.update', $diajukan), ['status' => 'diajukan'])
        ->assertOk();

    $this->actingAs($this->guruUser)
        ->deleteJson(route('cbt.guru.sebaran.destroy', $diajukan))
        ->assertForbidden();

    $admin = User::create([
        'name' => 'Admin Hapus Sebaran',
        'username' => 'adminhapussebaran',
        'email' => 'adminhapussebaran@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->putJson(route('cbt.guru.sebaran.update', $diajukan), ['status' => 'disetujui'])
        ->assertOk();

    $this->actingAs($this->guruUser)
        ->deleteJson(route('cbt.guru.sebaran.destroy', $diajukan))
        ->assertForbidden();

    $this->actingAs($admin)
        ->deleteJson(route('cbt.guru.sebaran.destroy', $diajukan))
        ->assertOk();

    expect(SebaranMateri::find($idDiajukan))->toBeNull();
});

it('membatasi pemulihan versi dokumen yang sudah disetujui', function () {
    sebaranRelasiTp($this->guru, $this->mapel);
    sebaranRelasiKirim($this->guruUser, $this->mapel)->assertCreated();
    $sebaran = SebaranMateri::query()->firstOrFail();

    $this->actingAs($this->guruUser)
        ->postJson(route('cbt.guru.sebaran.regenerate', $sebaran), ['use_ai' => false])
        ->assertOk();

    $versi = SebaranMateriVersi::query()->firstOrFail();

    $this->actingAs($this->guruUser)
        ->putJson(route('cbt.guru.sebaran.update', $sebaran), ['status' => 'diajukan'])
        ->assertOk();

    $admin = User::create([
        'name' => 'Admin Versi Sebaran',
        'username' => 'adminversisebaran',
        'email' => 'adminversisebaran@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->putJson(route('cbt.guru.sebaran.update', $sebaran), ['status' => 'disetujui'])
        ->assertOk();

    $this->actingAs($this->guruUser)
        ->postJson(route('cbt.guru.sebaran.versi_pulihkan', ['sebaran' => $sebaran, 'versi' => $versi]))
        ->assertForbidden();

    expect($sebaran->fresh()->status)->toBe('disetujui');

    $this->actingAs($admin)
        ->postJson(route('cbt.guru.sebaran.versi_pulihkan', ['sebaran' => $sebaran, 'versi' => $versi]))
        ->assertOk();

    $segar = $sebaran->fresh();

    expect($segar->status)->toBe('draft')
        ->and($segar->meta['status_meta'] ?? null)->toBeNull()
        ->and($segar->meta['catatan_revisi'] ?? null)->toBeNull()
        ->and((int) ($segar->meta['dipulihkan_dari_versi'] ?? 0))->toBe($versi->id);
});

it('menandai TP yang dipakai sebaran di daftar tujuan', function () {
    $tp = sebaranRelasiTp($this->guru, $this->mapel);
    sebaranRelasiKirim($this->guruUser, $this->mapel)->assertCreated();

    $res = $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.tujuan.index'))
        ->assertOk()
        ->assertSee('Dipakai di Sebaran');

    $baris = $res->viewData('tujuanList')->firstWhere('id', $tp->id);
    expect($baris)->not->toBeNull()
        ->and((int) $baris->sebaran_links_count)->toBeGreaterThan(0);
});

it('menyertakan TP dan tanda tangan pada ekspor PDF dan Word', function () {
    $tp = sebaranRelasiTp($this->guru, $this->mapel);
    sebaranRelasiKirim($this->guruUser, $this->mapel)->assertCreated();
    $sebaran = SebaranMateri::query()->firstOrFail();

    $html = view('guru.sebaran.export_pdf', [
        'sebaran' => $sebaran,
        'rpeData' => (array) ($sebaran->rpe_data ?? []),
        'materiUnits' => (array) ($sebaran->materi_units ?? []),
        'ringkasan' => [
            'tp_tercatat' => 1,
            'tp_tercakup' => 1,
            'tp_total' => 1,
            'jp_atp' => null,
            'jp_selisih' => null,
        ],
        'namaSekolah' => 'Sekolah Uji',
        'kepalaSekolah' => 'Kepala Sekolah',
        'nipKepala' => '123',
        'kotaTtd' => 'Nunuanah',
    ])->render();

    expect($html)
        ->toContain('Tujuan Pembelajaran (TP)')
        ->toContain($tp->kode)
        ->toContain('Mengetahui');

    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.export_pdf', $sebaran))
        ->assertOk();

    $res = $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.export_word', $sebaran))
        ->assertOk();

    $path = $res->baseResponse->getFile()->getPathname();
    $zip = new \ZipArchive();
    expect($zip->open($path))->toBeTrue();

    $xml = $zip->getFromName('word/document.xml');
    $zip->close();

    expect($xml)
        ->toContain($tp->kode)
        ->toContain('Mengetahui')
        ->toContain('Guru Mata Pelajaran');

    @unlink($path);
});

it('memfilter daftar sebaran berdasarkan status dan menghitung tab', function () {
    sebaranRelasiTp($this->guru, $this->mapel);

    sebaranRelasiKirim($this->guruUser, $this->mapel, ['nama_dokumen' => 'Dokumen Draf'])->assertCreated();
    $draf = SebaranMateri::query()->where('nama_dokumen', 'Dokumen Draf')->firstOrFail();

    sebaranRelasiKirim($this->guruUser, $this->mapel, ['nama_dokumen' => 'Dokumen Diajukan'])->assertCreated();
    $diajukan = SebaranMateri::query()->where('nama_dokumen', 'Dokumen Diajukan')->firstOrFail();
    $diajukan->update(['status' => 'diajukan']);

    $res = $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.index', ['status' => 'diajukan']))
        ->assertOk()
        ->assertViewHas('statusFilter', 'diajukan')
        ->assertViewHas('statusCounts', fn ($counts) => (int) ($counts['draft'] ?? 0) === 1
            && (int) ($counts['diajukan'] ?? 0) === 1
            && (int) ($counts['disetujui'] ?? 0) === 0);

    $daftar = $res->viewData('list');
    expect($daftar->pluck('id')->all())->toBe([$diajukan->id]);
});

it('mewajibkan alasan penolakan dan menampilkannya kepada guru', function () {
    sebaranRelasiTp($this->guru, $this->mapel);
    sebaranRelasiKirim($this->guruUser, $this->mapel)->assertCreated();
    $sebaran = SebaranMateri::query()->firstOrFail();

    $admin = User::create([
        'name' => 'Admin Penolakan Sebaran',
        'username' => 'adminpenolakansebaran',
        'email' => 'adminpenolakansebaran@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->putJson(route('cbt.guru.sebaran.update', $sebaran), ['status' => 'ditolak'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('catatan');

    $this->actingAs($admin)
        ->putJson(route('cbt.guru.sebaran.update', $sebaran), [
            'status' => 'ditolak',
            'catatan' => 'JP pekan 3–4 belum sesuai kalender akademik.',
        ])
        ->assertOk();

    $sebaran->refresh();
    expect($sebaran->status)->toBe('ditolak')
        ->and($sebaran->meta['catatan_revisi'] ?? null)->toBe('JP pekan 3–4 belum sesuai kalender akademik.')
        ->and($sebaran->meta['status_meta']['oleh'] ?? null)->toBe('Admin Penolakan Sebaran');

    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.show', $sebaran))
        ->assertOk()
        ->assertSee('Dokumen ditolak')
        ->assertSee('JP pekan 3–4 belum sesuai kalender akademik.');

    // Catatan revisi lama tidak boleh menempel setelah dokumen disetujui.
    $this->actingAs($admin)
        ->putJson(route('cbt.guru.sebaran.update', $sebaran), ['status' => 'disetujui'])
        ->assertOk();

    expect($sebaran->fresh()->meta['catatan_revisi'] ?? null)->toBeNull();
});

it('melaporkan jumlah TP pada preflight sebelum generate', function () {
    sebaranRelasiTp($this->guru, $this->mapel);
    sebaranRelasiTp($this->guru, $this->mapel, ['kode' => '10.998']);

    $this->actingAs($this->guruUser)
        ->getJson(route('cbt.guru.sebaran.preflight', [
            'subject_id' => $this->mapel->id,
            'fase' => 'E',
            'tingkat' => '10',
            'semester' => 'ganjil',
        ]))
        ->assertOk()
        ->assertJson(['ok' => true, 'tp_total' => 2, 'siap' => true]);

    $this->actingAs($this->guruUser)
        ->getJson(route('cbt.guru.sebaran.preflight', [
            'subject_id' => $this->mapelLain->id,
            'fase' => 'E',
            'tingkat' => '10',
            'semester' => 'ganjil',
        ]))
        ->assertOk()
        ->assertJson(['ok' => true, 'tp_total' => 0, 'siap' => false]);
});

it('memakai label status Draf dan menampilkan TP yang belum tercakup', function () {
    sebaranRelasiTp($this->guru, $this->mapel);
    sebaranRelasiKirim($this->guruUser, $this->mapel)->assertCreated();
    $sebaran = SebaranMateri::query()->firstOrFail();

    // TP yang ditambahkan setelah dokumen dibuat tidak mungkin sudah tercatat
    // di snapshot, jadi pasti muncul sebagai "belum tercakup".
    sebaranRelasiTp($this->guru, $this->mapel, ['kode' => '10.997']);

    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.index'))
        ->assertOk()
        ->assertSee('Draf')
        ->assertDontSee('>Draft<', false);

    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.show', $sebaran))
        ->assertOk()
        ->assertSee('10.997')
        ->assertSee('TP resmi belum masuk dokumen')
        ->assertViewHas('tpBelumTercakup', fn ($rows) => collect($rows)->pluck('kode')->contains('10.997'));
});

it('menautkan TP sah lewat kode saat id snapshot sudah tidak berlaku', function () {
    $tp = sebaranRelasiTp($this->guru, $this->mapel);

    $asal = sebaranRelasiDokumen($this->guru, $this->mapel, [[
        'urutan' => 1,
        'nama_unit' => 'Unit dengan id basi',
        'lingkup_materi' => '',
        'tingkat_kesulitan' => 'sedang',
        'alokasi_jp' => 64,
        'jumlah_pertemuan' => 16,
        'tp_ids' => [999999],
        'daftar_tp' => [['kode' => $tp->kode, 'deskripsi' => $tp->deskripsi]],
    ]]);

    $this->actingAs($this->guruUser)
        ->postJson(route('cbt.guru.sebaran.duplicate', $asal))
        ->assertCreated();

    $salinan = SebaranMateri::query()->whereKeyNot($asal->id)->firstOrFail();

    expect($salinan->tpLinks()->where('tujuan_pembelajaran_id', $tp->id)->exists())->toBeTrue()
        ->and($salinan->tpLinks()->whereNull('tujuan_pembelajaran_id')->count())->toBe(0);
});

it('menghitung cakupan dokumen lama dari kode TP walau tautan belum ada', function () {
    $tp = sebaranRelasiTp($this->guru, $this->mapel);

    $sebaran = sebaranRelasiDokumen($this->guru, $this->mapel, [[
        'urutan' => 1,
        'nama_unit' => 'Unit lama',
        'lingkup_materi' => '',
        'tingkat_kesulitan' => 'sedang',
        'alokasi_jp' => 32,
        'jumlah_pertemuan' => 8,
        'tp_ids' => [],
        'daftar_tp' => [['kode' => $tp->kode, 'deskripsi' => $tp->deskripsi]],
    ]]);

    expect($sebaran->tpLinks()->count())->toBe(0);

    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.show', $sebaran))
        ->assertOk()
        ->assertViewHas('tpCovered', 1)
        ->assertViewHas('tpBelumTercakup', fn ($rows) => collect($rows)->isEmpty());
});

it('menghitung TP dari daftar_tp pada ringkasan ekspor dokumen lama', function () {
    $tp = sebaranRelasiTp($this->guru, $this->mapel);

    $sebaran = sebaranRelasiDokumen($this->guru, $this->mapel, [[
        'urutan' => 1,
        'nama_unit' => 'Unit lama tanpa id',
        'lingkup_materi' => '',
        'tingkat_kesulitan' => 'sedang',
        'alokasi_jp' => 32,
        'jumlah_pertemuan' => 8,
        'tp_ids' => [],
        'daftar_tp' => [['kode' => $tp->kode, 'deskripsi' => $tp->deskripsi]],
    ]]);

    $res = $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.export_word', $sebaran))
        ->assertOk();

    $path = $res->baseResponse->getFile()->getPathname();
    $zip = new \ZipArchive();
    expect($zip->open($path))->toBeTrue();

    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    @unlink($path);

    expect($xml)->toContain('1 TP tercatat di unit materi');
});

it('menolak hapus sebaran yang masih menjadi sumber modul ajar', function () {
    $tp = sebaranRelasiTp($this->guru, $this->mapel);

    $sebaran = sebaranRelasiDokumen($this->guru, $this->mapel, [[
        'urutan' => 1,
        'nama_unit' => 'Unit Sumber Modul',
        'lingkup_materi' => '',
        'tingkat_kesulitan' => 'sedang',
        'alokasi_jp' => 32,
        'jumlah_pertemuan' => 8,
        'tp_ids' => [$tp->id],
        'daftar_tp' => [['kode' => $tp->kode, 'deskripsi' => $tp->deskripsi]],
    ]]);

    $model = ModelPembelajaran::create(['kode' => 'uji', 'nama' => 'Uji', 'sintaks' => [], 'diverifikasi' => true]);
    $template = ModulTemplate::create(['kode' => 'uji', 'nama' => 'Uji', 'struktur' => [], 'aktif' => true]);

    ModulAjar::create([
        'teacher_id' => $this->guru->id,
        'subject_id' => $this->mapel->id,
        'sebaran_id' => $sebaran->id,
        'model_pembelajaran_id' => $model->id,
        'modul_template_id' => $template->id,
        'judul' => 'Modul Turunan Sebaran',
        'status' => 'draft',
    ]);

    $this->actingAs($this->guruUser)
        ->deleteJson(route('cbt.guru.sebaran.destroy', $sebaran))
        ->assertStatus(422)
        ->assertJson(['ok' => false]);

    expect(SebaranMateri::find($sebaran->id))->not->toBeNull();
});
