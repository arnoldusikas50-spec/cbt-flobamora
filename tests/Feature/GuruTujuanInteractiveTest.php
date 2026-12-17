<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->guruUser = User::create([
        'name' => 'Guru Matematika',
        'username' => 'gurumtk',
        'email' => 'gurumtk@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->guru = Teacher::create([
        'user_id' => $this->guruUser->id,
        'nip' => '198501012010011001',
        'name' => 'BUDI SANTOSO, S.PD',
        'email' => 'budi@sekolah.sch.id',
    ]);

    $this->adminUser = User::create([
        'name' => 'Administrator',
        'username' => 'admincbt',
        'email' => 'admin@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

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

    $this->mapelMtk = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
    $this->mapelBindo = Subject::create(['code' => 'BIN', 'name' => 'Bahasa Indonesia']);

    $this->tp1 = CapaianPembelajaran::create([
        'teacher_id' => $this->guru->id,
        'mapel_id' => $this->mapelMtk->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'tingkat' => '10',
        'fase' => 'E',
        'deskripsi' => 'Menganalisis konsep eksponen dan logaritma dalam pemecahan masalah',
        'kode' => '10.1',
        'level_kognitif' => 'C4',
        'is_active' => true,
    ]);

    $this->tp2 = CapaianPembelajaran::create([
        'teacher_id' => $this->guru->id,
        'mapel_id' => $this->mapelBindo->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'tingkat' => '10',
        'fase' => 'E',
        'deskripsi' => 'Mengevaluasi gagasan dan pesan pada teks laporan hasil observasi',
        'kode' => '10.2',
        'level_kognitif' => 'C5',
        'is_active' => true,
    ]);
});

test('halaman index menampilkan elemen UI CI4 tanpa stats strip per mapel dan cakupan CP', function () {
    $response = $this->actingAs($this->guruUser)->get(route('cbt.guru.tujuan.index'));

    $response->assertOk()
        ->assertSee('Data Tujuan Pembelajaran')
        ->assertSee('Menganalisis konsep eksponen dan logaritma')
        ->assertSee('Mengevaluasi gagasan dan pesan pada teks')
        ->assertSee('Matematika')
        ->assertSee('Bahasa Indonesia')
        ->assertSee('Susun ATP')
        ->assertSee('ATP/Sebaran Materi')
        ->assertSee('ATP Manual')
        ->assertSee('id="bulk-actions"', false)
        ->assertDontSee('tp-stats-strip')
        ->assertDontSee('tp-cakupan-cp')
        ->assertSee('live-search-tp')
        ->assertSee('modalTp')
        ->assertSee('modalImport')
        ->assertSee('modalCopy')
        ->assertDontSee('modalBatchTP');

    // Chip filter aktif harus muncul sekali dan dekat toolbar, bukan di footer.
    $html = $response->getContent();
    expect(substr_count($html, 'id="tp-filter-chips"'))->toBe(1)
        ->and(strpos($html, 'id="tp-filter-chips"'))
        ->toBeLessThan(strpos($html, 'id="tpTable"'));
});

test('keadaan kosong membedakan hasil filter dari data yang belum ada', function () {
    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.tujuan.index', [
            'mapel_id' => $this->mapelBindo->id,
            'status' => 'rejected',
        ]))
        ->assertOk()
        ->assertSee('Tidak ada TP untuk filter ini')
        ->assertSee('Reset Filter')
        ->assertDontSee('Belum ada data Tujuan Pembelajaran');
});

test('export pdf menampilkan dokumen cetak resmi tujuan pembelajaran', function () {
    $response = $this->actingAs($this->guruUser)->get(route('cbt.guru.tujuan.export_pdf'));

    $response->assertOk()
        ->assertSee('DAFTAR TUJUAN PEMBELAJARAN (TP)')
        ->assertSee('BUDI SANTOSO, S.PD')
        ->assertSee('Menganalisis konsep eksponen')
        ->assertSee('198501012010011001')
        ->assertSee('Guru Mata Pelajaran');
});

test('ekspor format pdf menghasilkan tampilan yang sama dengan export_pdf', function () {
    $response = $this->actingAs($this->guruUser)->get(route('cbt.guru.tujuan.export', ['format' => 'pdf']));

    $response->assertOk()
        ->assertSee('DAFTAR TUJUAN PEMBELAJARAN (TP)')
        ->assertSee('BUDI SANTOSO, S.PD');
});

test('rute alias /guru/tujuan dan /guru/tujuan/export mengarahkan dengan benar', function () {
    $this->actingAs($this->guruUser)
        ->get('/guru/tujuan')
        ->assertRedirect(route('cbt.guru.tujuan.index'));

    $this->actingAs($this->guruUser)
        ->get('/guru/tujuan/export')
        ->assertRedirect(route('cbt.guru.tujuan.export_pdf'));
});

test('rute CI4 legacy /cbt/guru/tujuan melayani index dan export', function () {
    $this->actingAs($this->guruUser)
        ->get('/cbt/guru/tujuan')
        ->assertOk()
        ->assertSee('Data Tujuan Pembelajaran');

    $this->actingAs($this->guruUser)
        ->get('/cbt/guru/tujuan/export')
        ->assertOk()
        ->assertSee('DAFTAR TUJUAN PEMBELAJARAN (TP)');
});
