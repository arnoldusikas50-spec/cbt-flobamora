<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\ExamType;
use App\Models\IndikatorSoal;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Indikator soal sebagai entitas (fase 6, expand)
|--------------------------------------------------------------------------
|
| Dual-write: KartusoalItem::saving menyelesaikan indikator_soal_id dari
| (tujuan_pembelajaran_id TP, teks indikator_soal). Item ber-rujukan master
| CP tidak membuat entitas (keputusan E1).
|
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::create([
        'name' => 'Guru Indikator', 'username' => 'guru_indikator',
        'email' => 'guru_indikator@sekolah.sch.id', 'password' => bcrypt('secret'),
        'role' => 'guru', 'is_active' => true,
    ]);
    $this->teacher = Teacher::create([
        'user_id' => $this->user->id, 'nip' => '199001010031',
        'name' => 'Guru Indikator', 'email' => 'guru_indikator@sekolah.sch.id',
    ]);

    $this->mapel = Subject::create(['code' => 'IND-MTK', 'name' => 'Matematika Indikator']);

    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id, 'semester' => 'Ganjil', 'is_active' => true,
    ]);
    $this->jenisUjian = ExamType::create(['code' => 'UTS-IND', 'name' => 'UTS', 'is_active' => true]);

    $this->tp = CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'tingkat' => '10', 'fase' => 'E',
        'kode' => 'TP-IND-1',
        'deskripsi' => 'Menganalisis data statistik',
        'is_active' => true, 'status' => 'approved',
    ]);

    // Master CP — rujukan non-TP untuk skenario negatif.
    $this->masterCp = CapaianPembelajaran::create([
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'tingkat' => '10', 'fase' => 'E',
        'kode' => 'CP-IND-1',
        'deskripsi' => 'Capaian pembelajaran master',
        'is_active' => true, 'status' => 'approved',
    ]);

    $this->kartu = Kartusoal::create([
        'judul' => 'Kisi Indikator',
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'exam_type_id' => $this->jenisUjian->id,
        'level' => '10',
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
        'status' => 'draft',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-IND-01', 'name' => 'Bank Indikator',
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'exam_type_id' => $this->jenisUjian->id,
        'level' => '10', 'is_active' => true,
    ]);

    $this->buatItem = function (array $attrs = []): KartusoalItem {
        $soal = Question::create([
            'question_bank_id' => $this->bank->id,
            'question_type' => 'pg',
            'number' => fake()->unique()->numberBetween(1, 999999),
            'content' => 'Butir soal indikator',
            'options' => ['A' => '1', 'B' => '2'],
            'answer_key' => ['A'],
            'weight' => 1.0,
        ]);

        return KartusoalItem::create(array_merge([
            'kartu_soal_id' => $this->kartu->id,
            'bank_id' => $this->bank->id,
            'soal_id' => $soal->id,
            'question_type' => 'pg',
            'nomor' => 1,
            'indikator_soal' => 'Menentukan rata-rata data',
            'level_kognitif' => 'C3',
        ], $attrs));
    };
});

test('item TP dengan indikator membuat entitas dan menautkannya', function () {
    $item = ($this->buatItem)(['tujuan_pembelajaran_id' => $this->tp->id]);

    $entitas = IndikatorSoal::sole();

    expect($entitas->tujuan_pembelajaran_id)->toBe($this->tp->id)
        ->and($entitas->rumusan)->toBe('Menentukan rata-rata data')
        ->and($entitas->level_kognitif)->toBe('C3')
        ->and($entitas->asal)->toBe('guru')
        ->and($entitas->disetujui)->toBeFalse()
        ->and($item->fresh()->indikator_soal_id)->toBe($entitas->id)
        ->and($item->fresh()->indikator->rumusan)->toBe('Menentukan rata-rata data');
});

test('rumusan sama pada TP yang sama di-dedup menjadi satu entitas', function () {
    ($this->buatItem)(['tujuan_pembelajaran_id' => $this->tp->id, 'nomor' => 1]);
    $kedua = ($this->buatItem)(['tujuan_pembelajaran_id' => $this->tp->id, 'nomor' => 2]);

    expect(IndikatorSoal::count())->toBe(1)
        ->and($kedua->fresh()->indikator_soal_id)->toBe(IndikatorSoal::sole()->id);
});

test('rumusan sama pada TP berbeda menghasilkan entitas terpisah', function () {
    $tpLain = CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10', 'fase' => 'E',
        'kode' => 'TP-IND-2',
        'deskripsi' => 'TP kedua',
        'is_active' => true, 'status' => 'draft',
    ]);

    ($this->buatItem)(['tujuan_pembelajaran_id' => $this->tp->id]);
    ($this->buatItem)(['tujuan_pembelajaran_id' => $tpLain->id]);

    expect(IndikatorSoal::count())->toBe(2);
});

test('item ber-rujukan master CP tidak membuat entitas', function () {
    $item = ($this->buatItem)(['tujuan_pembelajaran_id' => $this->masterCp->id]);

    expect(IndikatorSoal::count())->toBe(0)
        ->and($item->fresh()->indikator_soal_id)->toBeNull()
        // Kolom teks tetap tersimpan — kontrak baca tidak berubah.
        ->and($item->fresh()->indikator_soal)->toBe('Menentukan rata-rata data');
});

test('item tanpa indikator atau tanpa tujuan tidak membuat entitas', function () {
    ($this->buatItem)(['tujuan_pembelajaran_id' => $this->tp->id, 'indikator_soal' => null]);
    ($this->buatItem)(['tujuan_pembelajaran_id' => null]);
    ($this->buatItem)(['tujuan_pembelajaran_id' => $this->tp->id, 'indikator_soal' => '   ']);

    expect(IndikatorSoal::count())->toBe(0);
});

test('mengubah teks indikator memindahkan tautan ke entitas baru', function () {
    $item = ($this->buatItem)(['tujuan_pembelajaran_id' => $this->tp->id]);
    $lama = $item->indikator_soal_id;

    $item->update(['indikator_soal' => 'Menghitung simpangan baku']);
    $item->refresh();

    expect(IndikatorSoal::count())->toBe(2)
        ->and($item->indikator_soal_id)->not->toBe($lama)
        ->and($item->indikator->rumusan)->toBe('Menghitung simpangan baku');
});

test('id TP yang tidak resolve ke tabel TP tidak membuat entitas', function () {
    // id mustahil — mis. sisa rujukan lama ke baris yang sudah dihapus.
    $item = ($this->buatItem)(['tujuan_pembelajaran_id' => 999999]);

    expect($item->fresh()->indikator_soal_id)->toBeNull()
        ->and(IndikatorSoal::count())->toBe(0);
});
