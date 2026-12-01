<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Kartusoal;
use App\Models\NilaiGuru;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Support\StaffMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Penjaga jangkauan menu staf
|--------------------------------------------------------------------------
| Menu dulu dirender di dalam sidebar.blade.php dan cabangnya dibaca dari
| session('role') warisan CI4 yang tidak pernah ditulis port, sehingga semua staf
| — termasuk pengawas — mendapat menu Administrator penuh: tautan yang 403 begitu
| diklik dan badge kartu soal yang mati. Sekarang menu dibangun App\Support\StaffMenu
| dari users.role, dan test ini menuntut dua hal:
|   1. setiap tautan yang dirender untuk peran R benar-benar bisa dibuka R;
|   2. peran yang lebih sempit tidak lagi melihat layar yang bukan miliknya.
*/

uses(RefreshDatabase::class);

/**
 * Rata semua tautan (item biasa + anak submenu) dari struktur menu.
 *
 * @return list<array{label: string, link: string}>
 */
function rbacTautanMenu(array $sections): array
{
    $tautan = [];

    foreach ($sections as $section) {
        foreach ($section['items'] as $item) {
            $children = $item['children'] ?? [];
            if ($children === []) {
                $tautan[] = ['label' => $item['label'], 'link' => $item['link'] ?? '#'];

                continue;
            }
            foreach ($children as $child) {
                $tautan[] = ['label' => $child['label'], 'link' => $child['link'] ?? '#'];
            }
        }
    }

    return $tautan;
}

beforeEach(function () {
    foreach (['admin', 'guru', 'panitia', 'pengawas'] as $role) {
        $this->{$role} = User::create([
            'name' => 'Menu '.$role,
            'username' => 'menu-'.$role,
            'email' => "menu-{$role}@sekolah.sch.id",
            'password' => bcrypt('secret'),
            'role' => $role,
            'is_active' => true,
        ]);
    }
});

test('setiap tautan menu yang dirender benar-benar terbuka untuk perannya', function () {
    foreach (['admin', 'guru', 'panitia', 'pengawas'] as $peran) {
        $tautan = rbacTautanMenu(StaffMenu::for($this->{$peran}));

        expect($tautan)->not->toBeEmpty();

        foreach ($tautan as $taut) {
            // Tautan '#' berarti nama route-nya tidak terdaftar — menu mati.
            expect($taut['link'])->not->toBe('#', "Tautan '{$taut['label']}' untuk {$peran} tidak punya route.");

            $response = $this->actingAs($this->{$peran})->get($taut['link']);

            // Pengumuman bisa 500 di sqlite (JSON_LENGTH hanya ada di MySQL); yang diuji
            // di sini adalah penolakan peran, bukan keterbatasan basis data uji.
            $terbuka = in_array($response->status(), [200, 301, 302, 303], true)
                || ($taut['label'] === 'Pengumuman' && $response->status() === 500);

            expect($terbuka)->toBeTrue(
                "Menu '{$taut['label']}' ({$taut['link']}) dirender untuk {$peran} tetapi mendapat {$response->status()}."
            );
        }
    }
});

test('guru dan pengawas tidak lagi melihat layar milik admin atau panitia', function () {
    $terlarang = [
        'Data User', 'Administrator', 'Panitia', 'Siswa',           // cbt.admin.users.*
        'Tahun Pelajaran', 'Mata Pelajaran', 'Kelas / Rombel',       // cbt.admin.master.*
        'Ruang', 'Sesi', 'Jenis Ujian', 'Nomor Peserta',             // cbt.admin.exam.*
        'Profile Sekolah', 'Backup', 'Data Manager', 'Integrasi Dapodik', 'Analisis TP',
    ];

    foreach (['guru', 'pengawas'] as $peran) {
        $label = array_column(rbacTautanMenu(StaffMenu::for($this->{$peran})), 'label');

        foreach ($terlarang as $item) {
            expect($label)->not->toContain($item, "Menu {$peran} masih memuat '{$item}'.");
        }
    }
});

test('menu pengawas lebih sempit dari menu panitia', function () {
    $panitia = array_column(rbacTautanMenu(StaffMenu::for($this->panitia)), 'label');
    $pengawas = array_column(rbacTautanMenu(StaffMenu::for($this->pengawas)), 'label');

    // CI4 memberi keduanya angka peran yang sama; port ini memisah, jadi pengawas tidak
    // memegang reset login peserta maupun daftar panitia.
    expect($panitia)->toContain('Data Siswa (Reset Login)', 'Data Panitia', 'Analisis TP')
        ->and($pengawas)->not->toContain('Data Siswa (Reset Login)', 'Data Panitia', 'Analisis TP');
});

test('badge kartu soal dihitung dari kolom status yang benar', function () {
    // Query lama memakai workflow_status — kolom itu tidak ada, exception-nya dulu ditelan
    // try/catch sehingga badge tidak pernah tampil.
    Kartusoal::create(['judul' => 'Kisi Revisi Milik Admin', 'status' => 'revision', 'created_by' => $this->admin->id]);
    Kartusoal::create(['judul' => 'Kisi Menunggu Review', 'status' => 'submitted', 'created_by' => $this->admin->id]);

    // Revisi orang lain bukan beban guru, jadi badge guru tetap kosong.
    expect(StaffMenu::kartuBadge($this->guru))->toBeNull();

    $badgeAdmin = StaffMenu::kartuBadge($this->admin);
    expect($badgeAdmin)->not->toBeNull()
        ->and($badgeAdmin['text'])->toBe('1')
        ->and($badgeAdmin['class'])->toBe('bg-info text-dark');

    $kartu = collect(StaffMenu::for($this->admin))
        ->flatMap(fn ($s) => collect($s['items'])->flatMap(
            fn ($i) => array_merge([$i], $i['children'] ?? [])
        ))
        ->firstWhere('label', 'Kartu Soal');

    expect($kartu['badge']['text'] ?? null)->toBe('1');
});

test('guru dengan kartu yang dikembalikan menerima badge revisi', function () {
    Kartusoal::create(['judul' => 'Kisi Revisi', 'status' => 'revision', 'created_by' => $this->guru->id]);
    Kartusoal::create(['judul' => 'Kisi Revisi Guru Lain', 'status' => 'revision', 'created_by' => $this->admin->id]);

    $badge = StaffMenu::kartuBadge($this->guru);

    expect($badge)->not->toBeNull()
        ->and($badge['text'])->toBe('1')
        ->and($badge['class'])->toBe('bg-warning text-dark');
});

test('badge bank soal menghitung bank kosong sesuai scope user', function () {
    // Guru tanpa profil Teacher tidak punya bank — badge null, bukan nol palsu.
    expect(StaffMenu::bankBadge($this->guru))->toBeNull();

    $teacherGuru = Teacher::create(['user_id' => $this->guru->id, 'nip' => 'NIP-B1', 'name' => $this->guru->name]);
    $teacherLain = Teacher::create(['user_id' => $this->admin->id, 'nip' => 'NIP-B2', 'name' => $this->admin->name]);

    QuestionBank::create(['code' => 'BANK-KOSONG-G', 'name' => 'Bank Kosong Guru', 'teacher_id' => $teacherGuru->id, 'is_active' => true]);
    QuestionBank::create(['code' => 'BANK-KOSONG-A', 'name' => 'Bank Kosong Admin', 'teacher_id' => $teacherLain->id, 'is_active' => true]);
    $berisi = QuestionBank::create(['code' => 'BANK-BERISI', 'name' => 'Bank Berisi', 'teacher_id' => $teacherGuru->id, 'is_active' => true]);
    Question::create([
        'question_bank_id' => $berisi->id,
        'question_type' => 'pg',
        'content' => 'Butir uji',
        'answer_key' => 'A',
    ]);

    // Instance baru: relasi teacher sempat ter-cache null oleh panggilan pertama.
    $guru = User::findOrFail($this->guru->id);

    // Guru hanya melihat bank kosong miliknya — bank admin dan bank berisi tidak ikut.
    $badgeGuru = StaffMenu::bankBadge($guru);
    expect($badgeGuru)->not->toBeNull()
        ->and($badgeGuru['text'])->toBe('1');

    // Admin/panitia memakai scope dapatDilihat penuh: dua bank kosong terlihat.
    $badgeAdmin = StaffMenu::bankBadge($this->admin);
    expect($badgeAdmin['text'])->toBe('2');
});

test('badge nilai guru menghitung mapel-kelas yang nilai akhirnya belum lengkap', function () {
    // Tanpa periode akademik aktif, ledger tidak punya acuan — badge null.
    expect(StaffMenu::nilaiBadge($this->guru))->toBeNull();

    $tahun = AcademicYear::create(['year' => '2026/2027', 'is_active' => true]);
    $semester = AcademicSemester::create(['academic_year_id' => $tahun->id, 'semester' => 'ganjil', 'is_active' => true]);

    $teacher = Teacher::create(['user_id' => $this->guru->id, 'nip' => 'NIP-N1', 'name' => $this->guru->name]);
    $mapel = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
    $kelas = Classroom::create(['level' => '10', 'name' => 'X-A']);
    $siswaSatu = Student::create(['nis' => 'NIS-N1', 'name' => 'Siswa Satu', 'classroom_id' => $kelas->id]);
    $siswaDua = Student::create(['nis' => 'NIS-N2', 'name' => 'Siswa Dua', 'classroom_id' => $kelas->id]);

    // Penugasan guru diturunkan dari bank soal miliknya (mapel × scope kelas).
    QuestionBank::create([
        'code' => 'BANK-NILAI',
        'name' => 'Bank Nilai',
        'subject_id' => $mapel->id,
        'teacher_id' => $teacher->id,
        'classrooms_scope' => [$kelas->id],
        'is_active' => true,
    ]);

    // 1 dari 2 siswa punya nilai akhir → pasangan ini "belum lengkap".
    NilaiGuru::create([
        'teacher_id' => $teacher->id,
        'student_id' => $siswaSatu->id,
        'subject_id' => $mapel->id,
        'classroom_id' => $kelas->id,
        'academic_year_id' => $tahun->id,
        'academic_semester_id' => $semester->id,
        'jenis' => 'akhir',
        'nilai' => 80,
    ]);

    // Instance baru: relasi teacher sempat ter-cache null oleh panggilan pertama.
    $guru = User::findOrFail($this->guru->id);

    $badge = StaffMenu::nilaiBadge($guru);
    expect($badge)->not->toBeNull()
        ->and($badge['text'])->toBe('1');

    // Nilai akhir lengkap untuk semua siswa → badge hilang.
    NilaiGuru::create([
        'teacher_id' => $teacher->id,
        'student_id' => $siswaDua->id,
        'subject_id' => $mapel->id,
        'classroom_id' => $kelas->id,
        'academic_year_id' => $tahun->id,
        'academic_semester_id' => $semester->id,
        'jenis' => 'akhir',
        'nilai' => 85,
    ]);

    expect(StaffMenu::nilaiBadge(User::findOrFail($this->guru->id)))->toBeNull();
});
