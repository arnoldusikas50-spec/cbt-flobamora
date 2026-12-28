<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Cetak',
        'username' => 'admin_cetak',
        'email' => 'admin_cetak@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->mapel = Subject::create(['code' => 'GEO-CETAK', 'name' => 'Geografi']);
    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => 'Tahun Pelajaran 2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'ganjil',
        'is_active' => true,
    ]);

    $this->tp = CapaianPembelajaran::create([
        'kode' => 'F.1.1',
        'elemen' => '[]',
        'deskripsi' => 'Menganalisis pola permukiman desa dan kota',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'tingkat' => 'XII',
        'is_active' => true,
    ]);

    $this->kartu = Kartusoal::create([
        'judul' => 'Kartu Soal Geografi XII',
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'level' => 'XII',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'approved',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'SAS-GEO-XII',
        'name' => 'Sumatif Akhir Semester Geografi Kelas XII',
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'level' => 'XII',
        'kartu_soal_id' => $this->kartu->id,
        'options_count' => 5,
        'total_questions' => 2,
        'is_active' => true,
    ]);

    $this->q1 = Question::create([
        'question_bank_id' => $this->bank->id,
        'number' => 1,
        'question_type' => 'pg',
        'stimulus' => '<p>Kawasan dataran tinggi berlereng terjal.</p>',
        'content' => '<p>Faktor geografis pembentuk pola permukiman desa tersebut adalah?</p>',
        'options' => ['A' => 'Jalan tol', 'B' => 'Topografi dan mata air', 'C' => 'Industri', 'D' => 'Pelabuhan'],
        'answer_key' => ['B'],
        'weight' => 1,
        'difficulty' => 2,
        'bloom_level' => 'C4',
        'competency_target' => 'Peserta didik dapat menganalisis pola permukiman desa.',
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);

    $this->q2 = Question::create([
        'question_bank_id' => $this->bank->id,
        'number' => 2,
        'question_type' => 'pgk',
        'content' => '<p>Pilih ciri kawasan perkotaan.</p>',
        'options' => ['A' => 'Kepadatan tinggi', 'B' => 'Non-agraris', 'C' => 'Sawah luas', 'D' => 'Fasilitas lengkap', 'E' => ''],
        'answer_key' => ['A', 'B', 'D'],
        'weight' => 2,
        'difficulty' => 2,
        'bloom_level' => 'C3',
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);

    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $this->q1->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'tujuan_pembelajaran_id' => $this->tp->id,
        'materi' => 'Pola Permukiman Desa',
        'indikator_soal' => 'Disajikan deskripsi wilayah, peserta didik dapat menganalisis pola permukiman desa.',
        'level_kognitif' => 'C4',
        'pembahasan' => 'Mata air dan topografi menentukan persebaran permukiman.',
    ]);
});

test('halaman admin bank soal menampilkan tautan pratinjau cetak', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.bank_soal'))
        ->assertOk()
        ->assertSee('Pratinjau Naskah Soal', false)
        ->assertSee('Pratinjau Kisi-Kisi', false)
        ->assertSee('Pratinjau Kartu Soal', false)
        ->assertSee('cetak-naskah', false)
        ->assertSee('cetak-kisi-kisi', false)
        ->assertSee('cetak-kartu-soal', false);
});

test('halaman pratinjau naskah soal, kisi-kisi, dan kartu soal memakai layout admin lengkap seperti modul ajar', function () {
    foreach (['cetak_naskah', 'cetak_kisi_kisi', 'cetak_kartu_soal'] as $route) {
        $this->actingAs($this->admin)
            ->get(route('cbt.question_banks.'.$route, $this->bank->id))
            ->assertOk()
            ->assertSee('id="cbt-preview-frame-wrap"', false)
            ->assertSee('PRATINJAU', false)
            ->assertSee('Tab Baru', false)
            ->assertSee('Cetak', false)
            ->assertSee('embed=1', false);
    }
});

test('dokumen naskah soal merender kop, tahun ajaran tanpa duplikat, petunjuk umum, dan menyembunyikan opsi kosong', function () {
    $html = $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.cetak_naskah', ['id' => $this->bank->id, 'embed' => 1]))
        ->assertOk()
        ->assertSee('NASKAH SOAL', false)
        ->assertSee('TAHUN AJARAN 2026/2027 Ganjil', false)
        ->assertDontSee('Tahun Pelajaran 2026/2027', false)
        ->assertSee('SAS-GEO-XII', false)
        ->assertSee('Petunjuk Umum', false)
        ->assertSee('PILIHAN GANDA', false)
        ->assertSee('PILIHAN GANDA KOMPLEKS', false)
        ->assertSee('Topografi dan mata air', false)
        ->assertSee('Selamat Mengerjakan', false)
        ->assertDontSee('class="preview-toolbar no-print"', false)
        ->getContent();

    expect($html)->not->toContain('<span class="q-opt-letter">E.</span>');
});

test('dokumen kisi-kisi membersihkan prefiks elemen kosong dan merender tabel kurikulum merdeka', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.cetak_kisi_kisi', ['id' => $this->bank->id, 'standalone' => 1]))
        ->assertOk()
        ->assertSee('KISI-KISI PENULISAN SOAL ASESMEN STANDAR KURIKULUM MERDEKA', false)
        ->assertDontSee('[[]]', false)
        ->assertSee('Pola Permukiman Desa', false)
        ->assertSee('L3 (C4 - Menganalisis)', false)
        ->assertSee('Kepala Sekolah', false)
        ->assertSee('Guru Mata Pelajaran', false);
});

test('dokumen kartu soal merender kartu telaah lengkap dengan kunci dan pembahasan', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.cetak_kartu_soal', ['id' => $this->bank->id, 'embed' => 1]))
        ->assertOk()
        ->assertSee('KARTU TELAAH SOAL ASESMEN (STANDAR AKREDITASI)', false)
        ->assertSee('KARTU SOAL NOMOR 1 [SAS-GEO-XII]', false)
        ->assertSee('Pola Permukiman Desa', false)
        ->assertSee('Kunci Jawaban:', false)
        ->assertSee('Pedoman Penskoran / Pembahasan:', false)
        ->assertSee('Mata air dan topografi menentukan persebaran permukiman.', false);
});
