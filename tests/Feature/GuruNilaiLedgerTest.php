<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\ExamType;
use App\Models\NilaiGuru;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

function ledgerUser(string $username, string $role): User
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

function ledgerSiswa(string $nama, int $classroomId, string $nis): Student
{
    return Student::create([
        'classroom_id' => $classroomId,
        'nis' => $nis,
        'name' => $nama,
    ]);
}

function ledgerJadwal(QuestionBank $bank, AcademicYear $tahun, AcademicSemester $semester, string $judul, string $kodeJenis = 'STS'): ExamSchedule
{
    $examType = ExamType::firstOrCreate(
        ['code' => strtoupper($kodeJenis)],
        ['name' => strtoupper($kodeJenis) === 'STS' ? 'Sumatif Tengah Semester' : 'Sumatif Akhir Semester', 'is_active' => true]
    );

    return ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'exam_type_id' => $examType->id,
        'academic_year_id' => $tahun->id,
        'academic_semester_id' => $semester->id,
        'title' => $judul,
        'start_time' => Carbon::now()->subDays(3),
        'end_time' => Carbon::now()->subDays(3)->addMinutes(90),
        'duration_minutes' => 90,
        'status' => 'closed',
    ]);
}

/**
 * Endpoint rekap mengekspor .xlsx (PhpSpreadsheet) — bongkar isi selnya
 * menjadi teks pipe-separated supaya assertion tetap membaca data, bukan biner.
 */
function rekapExportIsi(TestResponse $response): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'rekap');
    file_put_contents($tmp, (string) $response->streamedContent());

    try {
        $sheet = IOFactory::createReader('Xlsx')->load($tmp)->getActiveSheet();
    } finally {
        @unlink($tmp);
    }

    $sel = [];
    foreach ($sheet->toArray() as $baris) {
        foreach ($baris as $nilai) {
            $sel[] = (string) $nilai;
        }
    }

    return implode('|', $sel);
}

function ledgerHasil(ExamSchedule $jadwal, Student $siswa, float $nilai): ExamResult
{
    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $jadwal->id,
        'student_id' => $siswa->id,
        'started_at' => Carbon::now()->subDays(3),
        'allocated_duration_minutes' => 90,
        'status' => 'completed',
        'completed_at' => Carbon::now()->subDays(3)->addMinutes(80),
    ]);

    return ExamResult::create([
        'exam_attempt_id' => $attempt->id,
        'student_id' => $siswa->id,
        'exam_schedule_id' => $jadwal->id,
        'total_questions' => 10,
        'total_answered' => 10,
        'total_correct' => (int) round($nilai / 10),
        'raw_score' => $nilai,
        'final_score' => $nilai,
        'is_passed' => $nilai >= 75,
        'graded_at' => Carbon::now()->subDays(3),
    ]);
}

beforeEach(function () {
    // Rute simpan memakai throttle:30,1; store array per proses cukup, tapi bersihkan
    // supaya urutan test acak di mode parallel tidak kena 429.
    Cache::clear();

    $this->guru = ledgerUser('bukunilai1', 'guru');
    $this->guruLain = ledgerUser('bukunilai2', 'guru');
    $this->admin = ledgerUser('bukunilaiadmin', 'admin');

    $this->teacher = Teacher::create([
        'user_id' => $this->guru->id,
        'nip' => '198501012010011001',
        'name' => 'Bu Nilai Satu',
        'email' => 'bukunilai1@sekolah.sch.id',
    ]);
    $this->teacherLain = Teacher::create([
        'user_id' => $this->guruLain->id,
        'nip' => '198501012010011002',
        'name' => 'Bu Nilai Dua',
        'email' => 'bukunilai2@sekolah.sch.id',
    ]);

    $this->mapel = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
    $this->mapelLain = Subject::create(['code' => 'FIS', 'name' => 'Fisika']);

    $this->kelas = Classroom::create(['name' => 'X-A', 'level' => '10']);
    $this->kelasDrift = Classroom::create(['name' => 'X-B', 'level' => '10']);
    $this->kelasAsing = Classroom::create(['name' => 'XII-A', 'level' => '12']);

    $this->tahun = AcademicYear::create(['year' => '2026/2027', 'name' => 'TA 2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
    $this->examType = ExamType::create(['code' => 'STS', 'name' => 'Sumatif Tengah Semester', 'is_active' => true]);

    $this->tp1 = CapaianPembelajaran::create([
        'kode' => 'CP-NL-001',
        'deskripsi' => 'Menyelesaikan operasi bilangan bulat',
        'tingkat' => 'C3',
        'mapel_id' => $this->mapel->id,
    ]);
    $this->tp2 = CapaianPembelajaran::create([
        'kode' => 'CP-NL-002',
        'deskripsi' => 'Menggambar diagram garis',
        'tingkat' => 'C4',
        'mapel_id' => $this->mapel->id,
    ]);
    $this->tpFisika = CapaianPembelajaran::create([
        'kode' => 'CP-NL-009',
        'deskripsi' => 'Menerapkan hukum Newton',
        'mapel_id' => $this->mapelLain->id,
    ]);

    // Penugasan guru = apa yang ia buat sendiri: bank Matematika untuk X-A dan X-B.
    $this->bank = QuestionBank::create([
        'code' => 'BANK-NL-01',
        'name' => 'Bank Matematika Kelas X',
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'exam_type_id' => $this->examType->id,
        'classrooms_scope' => [$this->kelas->id, $this->kelasDrift->id],
        'kkm' => 75,
        'is_active' => true,
    ]);
    $this->bankLain = QuestionBank::create([
        'code' => 'BANK-NL-02',
        'name' => 'Bank Fisika Kelas XII',
        'subject_id' => $this->mapelLain->id,
        'teacher_id' => $this->teacherLain->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'exam_type_id' => $this->examType->id,
        'classrooms_scope' => [$this->kelasAsing->id],
        'kkm' => 70,
        'is_active' => true,
    ]);

    $this->s1 = ledgerSiswa('ANDI CERIA', $this->kelas->id, '9001');
    $this->s2 = ledgerSiswa('BINA LARAS', $this->kelas->id, '9002');
    $this->sAsing = ledgerSiswa('Cipta Asing', $this->kelasAsing->id, '9003');
});

test('index hanya memuat mapel × kelas yang benar-benar diampu guru', function () {
    $response = $this->actingAs($this->guru)->get(route('cbt.guru.nilai.index'));

    $response->assertOk()
        ->assertSee('Matematika')
        ->assertSee('X-A')
        ->assertSee('X-B');

    $response->assertDontSee('Fisika', false)
        ->assertDontSee('XII-A', false);
});

test('index menghitung progres harian dari baris ledger yang ada', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->s1->id => [$this->tp1->id => '85.5']],
    ])->assertOk();

    $response = $this->actingAs($this->guru)->get(route('cbt.guru.nilai.index'));

    // 1 dari 2 siswa X-A sudah punya nilai formatif → 50%; X-B masih 0%.
    $response->assertOk()->assertSee('50%', false);
});

test('guru ditolak pada mapel atau kelas di luar penugasannya', function () {
    $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.proses', ['mapel' => $this->mapel->id, 'kelas' => $this->kelasAsing->id]))
        ->assertForbidden();

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.sts', ['mapel' => $this->mapelLain->id, 'kelas' => $this->kelas->id]))
        ->assertForbidden();

    $tolak = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapelLain->id,
        'kelas' => $this->kelasAsing->id,
        'nilai' => [$this->sAsing->id => [$this->tpFisika->id => '90']],
    ]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('Anda tidak memegang mapel ini pada kelas tersebut');
});

test('halaman tanpa mapel atau kelas memberi 404, bukan matriks kosong', function () {
    $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.proses'))
        ->assertNotFound();
});

test('save proses menulis nilai per tujuan pembelajaran dan menghapus saat dikosongkan', function () {
    $kirim = [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->s1->id => [$this->tp1->id => '85.5', $this->tp2->id => '70']],
    ];

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), $kirim)
        ->assertOk()
        ->assertJson(['success' => true, 'tersimpan' => 2]);

    expect(NilaiGuru::where('jenis', 'proses')->count())->toBe(2);

    $baris = NilaiGuru::query()
        ->where('jenis', 'proses')
        ->where('student_id', $this->s1->id)
        ->where('tujuan_pembelajaran_id', $this->tp1->id)
        ->first();

    expect((float) $baris->nilai)->toBe(85.5)
        ->and((int) $baris->teacher_id)->toBe($this->teacher->id)
        ->and((int) $baris->academic_year_id)->toBe($this->tahun->id)
        ->and((int) $baris->academic_semester_id)->toBe($this->semester->id)
        ->and($baris->sumber)->toBe('manual');

    // Kosong = hapus, dan simpan ulang tidak pernah melahirkan baris ganda.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->s1->id => [$this->tp1->id => '', $this->tp2->id => '70']],
    ])->assertOk();

    expect(NilaiGuru::where('jenis', 'proses')->count())->toBe(1)
        ->and(NilaiGuru::where('tujuan_pembelajaran_id', $this->tp1->id)->exists())->toBeFalse();

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), $kirim)->assertOk();

    expect(NilaiGuru::where('jenis', 'proses')->count())->toBe(2);
});

test('save proses menolak angka di luar rentang dan tujuan pembelajaran mapel lain', function () {
    $diLuar = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->s1->id => [$this->tp1->id => '101']],
    ]);
    $diLuar->assertStatus(422);
    expect($diLuar->json('message'))->toContain('harus di antara 0 dan 100');

    $huruf = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->s1->id => [$this->tp1->id => 'delapan puluh']],
    ]);
    $huruf->assertStatus(422);
    expect($huruf->json('message'))->toContain('bukan angka');

    $tpSalah = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->s1->id => [$this->tpFisika->id => '80']],
    ]);
    $tpSalah->assertStatus(422);
    expect($tpSalah->json('message'))->toContain('Tujuan Pembelajaran tidak terdaftar pada mapel ini');

    expect(NilaiGuru::count())->toBe(0);
});

test('save menolak id siswa yang bukan anggota kelas', function () {
    $proses = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->sAsing->id => [$this->tp1->id => '80']],
    ]);
    $proses->assertStatus(422);
    expect($proses->json('message'))->toContain('bukan anggota kelas ini');

    $sts = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_sts'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai_sts' => [$this->sAsing->id => '80'],
    ]);
    $sts->assertStatus(422);
    expect($sts->json('message'))->toContain('bukan anggota kelas ini');

    expect(NilaiGuru::count())->toBe(0);
});

test('save sts meng-upsert satu baris per siswa tanpa duplikat', function () {
    $kirim = fn (string $angka) => [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai_sts' => [$this->s1->id => $angka, $this->s2->id => '78'],
    ];

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_sts'), $kirim('82'))
        ->assertOk()
        ->assertJson(['success' => true, 'tersimpan' => 2]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_sts'), $kirim('90'))
        ->assertOk();

    $baris = NilaiGuru::query()->where('jenis', 'sts')->get();

    expect($baris)->toHaveCount(2)
        ->and((float) $baris->firstWhere('student_id', $this->s1->id)->nilai)->toBe(90.0);
});

test('jadwal cbt hanya memuat ujian dari bank milik guru pada kelas itu', function () {
    $milikku = ledgerJadwal($this->bank, $this->tahun, $this->semester, 'STS Matematika X');
    $punOrangLain = ledgerJadwal($this->bankLain, $this->tahun, $this->semester, 'STS Fisika XII');

    $response = $this->actingAs($this->guru)->getJson(route('cbt.guru.nilai.jadwal_cbt', [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
    ]));

    $response->assertOk()->assertJson(['success' => true]);

    $ids = collect($response->json('jadwal'))->pluck('id')->all();

    expect($ids)->toContain($milikku->id);
    expect($ids)->not->toContain($punOrangLain->id);
});

test('impor cbt mengambil nilai ujian dan melewati isian manual tanpa centang timpa', function () {
    $jadwal = ledgerJadwal($this->bank, $this->tahun, $this->semester, 'STS Matematika X');
    ledgerHasil($jadwal, $this->s1, 95.0);
    ledgerHasil($jadwal, $this->s2, 88.0);

    // Nilai STS isian guru lebih dulu.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_sts'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai_sts' => [$this->s1->id => '50', $this->s2->id => '55'],
    ])->assertOk();

    $kirim = ['mapel' => $this->mapel->id, 'kelas' => $this->kelas->id, 'jenis' => 'sts', 'jadwal' => $jadwal->id];

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), $kirim)
        ->assertOk()
        ->assertJson([
            'success' => true,
            'hasil' => ['diambil' => 0, 'tanpa_hasil' => 0, 'dilewati' => 2],
        ]);

    expect((float) NilaiGuru::query()->where('jenis', 'sts')->where('student_id', $this->s1->id)->value('nilai'))
        ->toBe(50.0);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), $kirim + ['timpa' => 1])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'hasil' => ['diambil' => 2, 'tanpa_hasil' => 0, 'dilewati' => 0],
        ]);

    $baris = NilaiGuru::query()->where('jenis', 'sts')->get()->keyBy('student_id');

    expect((float) $baris[$this->s1->id]->nilai)->toBe(95.0)
        ->and((float) $baris[$this->s2->id]->nilai)->toBe(88.0)
        ->and($baris[$this->s1->id]->sumber)->toBe('cbt')
        ->and((int) $baris[$this->s1->id]->exam_result_id)->toBeGreaterThan(0);
});

test('impor cbt menolak jadwal yang bukan milik guru pada mapel ini', function () {
    $jadwal = ledgerJadwal($this->bankLain, $this->tahun, $this->semester, 'STS Fisika XII');

    $tolak = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sts',
        'jadwal' => $jadwal->id,
    ]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('bukan milik Anda pada mapel/kelas ini');

    expect(NilaiGuru::count())->toBe(0);
});

test('impor cbt menghitung siswa yang belum punya hasil ujian', function () {
    $jadwal = ledgerJadwal($this->bank, $this->tahun, $this->semester, 'SAS Matematika X', 'SAS');
    ledgerHasil($jadwal, $this->s1, 92.0);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sas',
        'jadwal' => $jadwal->id,
    ])->assertOk()->assertJson([
        'success' => true,
        'hasil' => ['diambil' => 1, 'tanpa_hasil' => 1, 'dilewati' => 0],
    ]);

    expect(NilaiGuru::query()->where('jenis', 'sas')->pluck('student_id')->all())
        ->toBe([$this->s1->id]);
});

test('impor cbt hanya menarik nilai yang sudah selesai dikoreksi', function () {
    $jadwal = ledgerJadwal($this->bank, $this->tahun, $this->semester, 'STS Koreksi Wajib');

    $soalEsai = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'esai',
        'number' => 1,
        'content' => 'Jelaskan konsep fungsi linear.',
        'weight' => 1,
    ]);

    // s1 sudah dikoreksi (graded_at terisi dan esai sudah manually_graded).
    $hasil1 = ledgerHasil($jadwal, $this->s1, 90.0);
    ExamAnswer::create([
        'exam_attempt_id' => $hasil1->exam_attempt_id,
        'question_id' => $soalEsai->id,
        'answer' => 'Fungsi linear berbentuk y = mx + c.',
        'score' => 1,
        'is_correct' => true,
        'manually_graded' => true,
    ]);

    // s2 masih punya esai yang belum dikoreksi manual.
    $hasil2 = ledgerHasil($jadwal, $this->s2, 60.0);
    ExamAnswer::create([
        'exam_attempt_id' => $hasil2->exam_attempt_id,
        'question_id' => $soalEsai->id,
        'answer' => 'Belum tahu.',
        'score' => 0,
        'is_correct' => false,
        'manually_graded' => false,
    ]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sts',
        'jadwal' => $jadwal->id,
    ])->assertOk()->assertJson([
        'success' => true,
        'hasil' => [
            'diambil' => 1,
            'tanpa_hasil' => 0,
            'dilewati' => 0,
            'belum_koreksi' => 1,
            'sumber_nilai' => 'katrol',
        ],
    ]);

    expect(NilaiGuru::query()->where('jenis', 'sts')->pluck('student_id')->all())
        ->toBe([$this->s1->id]);

    // Jika graded_at null pada s1 juga, tidak boleh ada yang ditarik.
    $hasil1->update(['graded_at' => null]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sts',
        'jadwal' => $jadwal->id,
    ])->assertOk()->assertJson([
        'success' => true,
        'hasil' => [
            'diambil' => 0,
            'belum_koreksi' => 2,
        ],
    ]);
});

test('impor cbt mendukung pilihan nilai asli atau nilai katrol', function () {
    $jadwal = ledgerJadwal($this->bank, $this->tahun, $this->semester, 'STS Katrol');

    $hasil1 = ledgerHasil($jadwal, $this->s1, 65.0);
    $hasil1->update(['raw_score' => 65.0, 'final_score' => 78.0, 'katrol_points' => 13.0]);

    // Tarik nilai asli.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sts',
        'jadwal' => $jadwal->id,
        'sumber_nilai' => 'asli',
    ])->assertOk()->assertJson([
        'success' => true,
        'hasil' => ['diambil' => 1, 'sumber_nilai' => 'asli'],
    ]);

    expect((float) NilaiGuru::query()->where('jenis', 'sts')->where('student_id', $this->s1->id)->value('nilai'))
        ->toBe(65.0);

    // Tarik nilai katrol.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sts',
        'jadwal' => $jadwal->id,
        'sumber_nilai' => 'katrol',
    ])->assertOk()->assertJson([
        'success' => true,
        'hasil' => ['diambil' => 1, 'sumber_nilai' => 'katrol'],
    ]);

    expect((float) NilaiGuru::query()->where('jenis', 'sts')->where('student_id', $this->s1->id)->value('nilai'))
        ->toBe(78.0);
});

test('halaman input sts menampilkan pilihan nilai asli atau katrol dan status koreksi', function () {
    $jadwal = ledgerJadwal($this->bank, $this->tahun, $this->semester, 'STS Tampilan');
    $hasil1 = ledgerHasil($jadwal, $this->s1, 70.0);
    $hasil1->update(['raw_score' => 70.0, 'final_score' => 82.0, 'katrol_points' => 12.0]);

    $hasil2 = ledgerHasil($jadwal, $this->s2, 55.0);
    $hasil2->update(['graded_at' => null]);

    $this->actingAs($this->guru)->get(route('cbt.guru.nilai.sts', [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'id_guru' => $this->teacher->id,
    ]))
        ->assertOk()
        ->assertSee('Khusus Ujian STS', false)
        ->assertSee('Nilai Katrol', false)
        ->assertSee('Nilai Asli', false)
        ->assertSee('Tarik Nilai CBT', false)
        ->assertSee('1/2 dikoreksi', false)
        ->assertSee('Belum dikoreksi', false);
});

test('impor dan daftar jadwal sts hanya menerima ujian berjenis sts', function () {
    $jadwalSts = ledgerJadwal($this->bank, $this->tahun, $this->semester, 'Ujian STS Matematika', 'STS');
    $jadwalSas = ledgerJadwal($this->bank, $this->tahun, $this->semester, 'Ujian SAS Matematika', 'SAS');
    ledgerHasil($jadwalSts, $this->s1, 88.0);
    ledgerHasil($jadwalSas, $this->s1, 91.0);

    // Halaman STS hanya menampilkan jadwal STS, bukan SAS.
    $this->actingAs($this->guru)->get(route('cbt.guru.nilai.sts', [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'id_guru' => $this->teacher->id,
    ]))
        ->assertOk()
        ->assertSee('Ujian STS Matematika', false)
        ->assertDontSee('Ujian SAS Matematika', false);

    // Endpoint jadwal-cbt?jenis=sts hanya mengembalikan STS.
    $this->actingAs($this->guru)->getJson(route('cbt.guru.nilai.jadwal_cbt', [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sts',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'jadwal')
        ->assertJsonPath('jadwal.0.id', $jadwalSts->id)
        ->assertJsonPath('jadwal.0.exam_type_code', 'STS');

    // Tarik nilai STS dari jadwal SAS harus ditolak 422.
    $tolak = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sts',
        'jadwal' => $jadwalSas->id,
    ]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('hanya jadwal ujian berjenis STS');
    expect(NilaiGuru::query()->where('jenis', 'sts')->count())->toBe(0);
});

test('impor dan daftar jadwal sas hanya menerima ujian berjenis sas dan mendukung asli atau katrol', function () {
    $jadwalSts = ledgerJadwal($this->bank, $this->tahun, $this->semester, 'Ujian STS Matematika', 'STS');
    $jadwalSas = ledgerJadwal($this->bank, $this->tahun, $this->semester, 'Ujian SAS Matematika', 'SAS');
    ledgerHasil($jadwalSts, $this->s1, 88.0);
    $hasilSas = ledgerHasil($jadwalSas, $this->s1, 70.0);
    $hasilSas->update(['raw_score' => 70.0, 'final_score' => 84.0, 'katrol_points' => 14.0]);

    // Halaman nilai akhir hanya menampilkan jadwal SAS, bukan STS.
    $this->actingAs($this->guru)->get(route('cbt.guru.nilai.akhir', [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'id_guru' => $this->teacher->id,
    ]))
        ->assertOk()
        ->assertSee('Khusus Ujian SAS', false)
        ->assertSee('Nilai Katrol', false)
        ->assertSee('Nilai Asli', false)
        ->assertSee('Tarik Nilai CBT', false)
        ->assertSee('Ujian SAS Matematika', false)
        ->assertDontSee('Ujian STS Matematika', false);

    // Endpoint jadwal-cbt?jenis=sas hanya mengembalikan SAS.
    $this->actingAs($this->guru)->getJson(route('cbt.guru.nilai.jadwal_cbt', [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sas',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'jadwal')
        ->assertJsonPath('jadwal.0.id', $jadwalSas->id)
        ->assertJsonPath('jadwal.0.exam_type_code', 'SAS');

    // Tarik nilai SAS dari jadwal STS harus ditolak 422.
    $tolak = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sas',
        'jadwal' => $jadwalSts->id,
    ]);
    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('hanya jadwal ujian berjenis SAS');

    // Tarik nilai SAS asli.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sas',
        'jadwal' => $jadwalSas->id,
        'sumber_nilai' => 'asli',
    ])->assertOk()->assertJson([
        'success' => true,
        'hasil' => ['diambil' => 1, 'sumber_nilai' => 'asli'],
    ]);
    expect((float) NilaiGuru::query()->where('jenis', 'sas')->where('student_id', $this->s1->id)->value('nilai'))
        ->toBe(70.0);

    // Tarik nilai SAS katrol.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.impor_cbt'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'jenis' => 'sas',
        'jadwal' => $jadwalSas->id,
        'sumber_nilai' => 'katrol',
    ])->assertOk()->assertJson([
        'success' => true,
        'hasil' => ['diambil' => 1, 'sumber_nilai' => 'katrol'],
    ]);
    expect((float) NilaiGuru::query()->where('jenis', 'sas')->where('student_id', $this->s1->id)->value('nilai'))
        ->toBe(84.0);
});

/**
 * Formatif 80 & 90 → rerata 85; STS 70; SAS 60; tidak ada praktik sehingga bobotnya
 * ikut keluar dari perhitungan: (85·40 + 70·20 + 60·20) / 80 = 75.
 */
test('nilai akhir dihitung ulang di server tanpa memakai angka kiriman browser', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->s1->id => [$this->tp1->id => '80', $this->tp2->id => '90']],
    ])->assertOk();

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_sts'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai_sts' => [$this->s1->id => '70'],
    ])->assertOk();

    $respons = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_akhir'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'bobot' => ['proses' => '40', 'sts' => '20', 'sas' => '20', 'praktik' => '20'],
        'nilai_sas' => [$this->s1->id => '60'],
        // Percobaan menyuap angka rapor lewat POST — harus diabaikan.
        'nilai_formatif' => [$this->s1->id => '100'],
        'nilai_akhir' => [$this->s1->id => '100'],
    ]);

    $respons->assertOk()->assertJson(['success' => true]);

    $akhir = NilaiGuru::query()->where('jenis', 'akhir')->get();

    expect($akhir)->toHaveCount(1)
        ->and((float) $akhir->first()->nilai)->toBe(75.0)
        ->and($akhir->first()->predikat)->toBe('C')
        ->and($akhir->first()->bobot_proses)->toBe(40)
        ->and($akhir->first()->bobot_praktik)->toBe(20);

    expect($akhir->first()->deskripsi)
        ->toContain('ANDI CERIA')
        ->toContain('cukup mampu memahami')   // predikat C, TP tertinggi
        ->toContain('perlu bimbingan intensif pada'); // TP terendah

    // Siswa tanpa komponen sama sekali tidak punya baris rapor.
    expect(NilaiGuru::query()->where('jenis', 'akhir')->where('student_id', $this->s2->id)->exists())->toBeFalse();
});

test('bobot yang tidak berjumlah 100 ditolak dan tidak menulis apa pun', function () {
    $kurang = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_akhir'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'bobot' => ['proses' => '40', 'sts' => '20', 'sas' => '20', 'praktik' => '10'],
        'nilai_sas' => [$this->s1->id => '60'],
    ]);
    $kurang->assertStatus(422);
    expect($kurang->json('message'))->toBe('Total bobot harus 100 (sekarang 90).');

    $kosong = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_akhir'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'bobot' => ['proses' => '40', 'sts' => '20'],
    ]);
    $kosong->assertStatus(422);
    expect($kosong->json('message'))->toBe('Bobot sas wajib diisi.');

    expect(NilaiGuru::count())->toBe(0);
});

test('bobot tersimpan ikut dipakai saat rapor dihitung ulang', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->s1->id => [$this->tp1->id => '100']],
    ])->assertOk();

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_akhir'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'bobot' => ['proses' => '100', 'sts' => '0', 'sas' => '0', 'praktik' => '0'],
        'nilai_sas' => [$this->s1->id => '20'],
    ])->assertOk()->assertJson(['success' => true, 'tersimpan' => 1]);

    // SAS 20 ikut tertulis, tapi bobotnya 0 → tidak berkontribusi pada rapor.
    $akhir = NilaiGuru::query()->where('jenis', 'akhir')->first();

    expect((float) $akhir->nilai)->toBe(100.0)->and($akhir->predikat)->toBe('A');
});

test('halaman rapor menampilkan komponen nyata dan rekap bisa dicetak', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->s1->id => [$this->tp1->id => '80', $this->tp2->id => '90']],
    ])->assertOk();

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_sts'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai_sts' => [$this->s1->id => '70'],
    ])->assertOk();

    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_akhir'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai_sas' => [$this->s1->id => '60'],
    ])->assertOk();

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.akhir', ['mapel' => $this->mapel->id, 'kelas' => $this->kelas->id]))
        ->assertOk()
        ->assertSee('ANDI CERIA')
        ->assertSee('85'); // rerata formatif, bukan 0 bawaan view lama

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.rekap', ['mapel' => $this->mapel->id, 'kelas' => $this->kelas->id]))
        ->assertOk()
        ->assertSee('ANDI CERIA')
        ->assertSee('TA 2026/2027')
        ->assertSee('Ganjil');

    $csv = $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.rekap_csv', ['mapel' => $this->mapel->id, 'kelas' => $this->kelas->id]));

    $csv->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $isi = rekapExportIsi($csv);

    expect($isi)
        ->toContain('REKAPITULASI NILAI AKHIR SEMESTER')
        ->toContain('Bobot Penilaian')
        ->toContain('Nama Siswa')
        ->toContain('Nilai Rapor')
        ->toContain('Capaian Tertinggi')
        ->toContain('Perlu Bimbingan')
        ->toContain('ANDI CERIA')
        ->toContain('BINA LARAS');
});

test('rekap hanya memuat siswa kelas yang dipilih', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_sts'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelasDrift->id,
        'nilai_sts' => [ledgerSiswa('Dwi X-B', $this->kelasDrift->id, '9004')->id => '77'],
    ])->assertOk();

    $res = $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.rekap_csv', ['mapel' => $this->mapel->id, 'kelas' => $this->kelas->id]));

    $csv = rekapExportIsi($res);

    expect($csv)->not->toContain('Dwi X-B');
    expect($csv)->toContain('ANDI CERIA');
});

test('admin membuka buku nilai guru lewat id_guru dan guru tidak bisa menumpang', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.guru.nilai.index', ['id_guru' => $this->teacher->id]))
        ->assertOk()
        ->assertSee('X-A')
        ->assertSee('Pilih Guru');

    // Admin/panitia tidak dibatasi penugasan saat membuka view (seperti CI4).
    $this->actingAs($this->admin)
        ->get(route('cbt.guru.nilai.sts', [
            'mapel' => $this->mapelLain->id,
            'kelas' => $this->kelasAsing->id,
            'id_guru' => $this->teacherLain->id,
        ]))
        ->assertOk();

    // Guru mengirim id_guru guru lain: parameter diabaikan, penugasan tetap miliknya.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_sts'), [
        'mapel' => $this->mapelLain->id,
        'kelas' => $this->kelasAsing->id,
        'id_guru' => $this->teacherLain->id,
        'nilai_sts' => [$this->sAsing->id => '99'],
    ])->assertStatus(422)->assertJsonFragment(['success' => false]);

    expect(NilaiGuru::count())->toBe(0);
});

test('admin tanpa baris guru dan guru tanpa penugasan mendapat daftar kosong', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.guru.nilai.index'))
        ->assertOk()
        ->assertSee('Pilih Guru');

    $pendatangBaru = ledgerUser('bukunilai3', 'guru');

    $this->actingAs($pendatangBaru)
        ->get(route('cbt.guru.nilai.index'))
        ->assertOk()
        ->assertSee('Belum ada penugasan');

    $this->actingAs($pendatangBaru)
        ->get(route('cbt.guru.nilai.proses', ['mapel' => $this->mapel->id, 'kelas' => $this->kelas->id]))
        ->assertForbidden();
});

test('id_guru admin yang tidak dikenal memberi 404 pada halaman input', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.guru.nilai.proses', [
            'mapel' => $this->mapel->id,
            'kelas' => $this->kelas->id,
            'id_guru' => 999999,
        ]))
        ->assertNotFound();
});

test('matriks kosong ditolak supaya tidak ada baris yang diam-diam terhapus', function () {
    $kosong = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [],
    ]);
    $kosong->assertStatus(422);
    expect($kosong->json('message'))->toBe('Tidak ada nilai yang dikirim.');

    expect(NilaiGuru::count())->toBe(0);
});

test('satu angka buruk membatalkan seluruh matriks, bukan hanya barisnya', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [
            $this->s1->id => [$this->tp1->id => '50'],          // valid, tapi ikut batal
            $this->s2->id => [$this->tpFisika->id => '50'],     // TP milik mapel lain
        ],
    ])->assertStatus(422);

    expect(NilaiGuru::count())->toBe(0);
});

test('penugasan bank soal hanya berlaku pada periode barisnya', function () {
    $tahunLalu = AcademicYear::create(['year' => '2025/2026', 'name' => 'TA 2025/2026', 'is_active' => false]);
    $semesterLalu = AcademicSemester::create([
        'academic_year_id' => $tahunLalu->id,
        'semester' => 'Ganjil',
        'is_active' => false,
    ]);

    // Bank Fisika XII-A milik guru yang sama, tapi dibuat untuk semester lalu.
    QuestionBank::create([
        'code' => 'BANK-NL-LALU',
        'name' => 'Bank Fisika lama',
        'subject_id' => $this->mapelLain->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $tahunLalu->id,
        'academic_semester_id' => $semesterLalu->id,
        'classrooms_scope' => [$this->kelasAsing->id],
        'is_active' => true,
    ]);

    $this->actingAs($this->guru)->get(route('cbt.guru.nilai.index'))
        ->assertOk()
        ->assertDontSee('Fisika', false)
        ->assertDontSee('XII-A', false);

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.sts', ['mapel' => $this->mapelLain->id, 'kelas' => $this->kelasAsing->id]))
        ->assertForbidden();
});

test('penugasan dari assignments.mapel_kelas membuka buku nilai tanpa bank soal', function () {
    $this->teacher->assignments = [
        'mapel_kelas' => [[
            'id_mapel' => $this->mapelLain->id,
            'nama_mapel' => 'Fisika',
            'kelas' => ['XII-A'],
        ]],
        'ekstra_kelas' => [],
    ];
    $this->teacher->save();

    $this->actingAs($this->guru)->get(route('cbt.guru.nilai.index'))
        ->assertOk()
        ->assertSee('Fisika')
        ->assertSee('XII-A');

    // Penugasan cukup untuk menulis nilai — tidak mensyaratkan bank soal CBT.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_sts'), [
        'mapel' => $this->mapelLain->id,
        'kelas' => $this->kelasAsing->id,
        'nilai_sts' => [$this->sAsing->id => '88'],
    ])->assertOk()->assertJson(['success' => true]);
});

test('kolom TP difilter periode aktif, status aktif, dan tingkat kelas', function () {
    $tahunLalu = AcademicYear::create(['year' => '2025/2026', 'name' => 'TA 2025/2026', 'is_active' => false]);
    $semesterLalu = AcademicSemester::create([
        'academic_year_id' => $tahunLalu->id,
        'semester' => 'Genap',
        'is_active' => false,
    ]);

    $tpSemesterLalu = CapaianPembelajaran::create([
        'kode' => 'TP-LALU-01',
        'deskripsi' => 'TP semester lalu yang tidak boleh tampil',
        'mapel_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $tahunLalu->id,
        'academic_semester_id' => $semesterLalu->id,
        'tingkat' => '10',
        'is_active' => true,
    ]);

    $tpTingkatLain = CapaianPembelajaran::create([
        'kode' => 'TP-TINGKAT-11',
        'deskripsi' => 'TP untuk kelas sebelas, bukan kelas sepuluh',
        'mapel_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_semester_id' => $this->semester->id,
        'academic_year_id' => $this->tahun->id,
        'tingkat' => '11',
        'is_active' => true,
    ]);

    $tpNonaktif = CapaianPembelajaran::create([
        'kode' => 'TP-NONAKTIF-01',
        'deskripsi' => 'TP yang sudah dinonaktifkan',
        'mapel_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_semester_id' => $this->semester->id,
        'academic_year_id' => $this->tahun->id,
        'tingkat' => '10',
        'is_active' => false,
    ]);

    // Baris tanpa mapel adalah TP mapel lain yang kehilangan rujukan — tidak boleh
    // bocor sebagai kolom di buku nilai mapel mana pun.
    $tpTanpaMapel = CapaianPembelajaran::create([
        'kode' => 'TP-TANPA-MAPEL',
        'deskripsi' => 'TP tanpa rujukan mapel yang tidak boleh tampil',
        'mapel_id' => null,
        'academic_semester_id' => $this->semester->id,
        'academic_year_id' => $this->tahun->id,
        'tingkat' => '10',
        'is_active' => true,
    ]);

    $tpPeriodeIni = CapaianPembelajaran::create([
        'kode' => 'TP-SMT-INI-01',
        'deskripsi' => 'TP periode aktif tingkat sepuluh',
        'mapel_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_semester_id' => $this->semester->id,
        'academic_year_id' => $this->tahun->id,
        'tingkat' => '10',
        'is_active' => true,
    ]);

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.proses', ['mapel' => $this->mapel->id, 'kelas' => $this->kelas->id]))
        ->assertOk()
        ->assertSee('TP-SMT-INI-01')
        ->assertSee('CP-NL-001') // TP lama tanpa periode tetap berlaku
        ->assertDontSee('TP-LALU-01')
        ->assertDontSee('TP-TINGKAT-11')
        ->assertDontSee('TP-NONAKTIF-01')
        ->assertDontSee('TP-TANPA-MAPEL');

    // TP di luar periode/tingkat juga ditolak saat disimpan.
    $tolak = $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->s1->id => [$tpSemesterLalu->id => '80', $tpTingkatLain->id => '80', $tpTanpaMapel->id => '80', $tpPeriodeIni->id => '80']],
    ]);

    $tolak->assertStatus(422)->assertJsonFragment(['success' => false]);

    // Hanya TP yang tampil sebagai kolom yang boleh menerima nilai.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.nilai.save_proses'), [
        'mapel' => $this->mapel->id,
        'kelas' => $this->kelas->id,
        'nilai' => [$this->s1->id => [$tpPeriodeIni->id => '80']],
    ])->assertOk()->assertJson(['success' => true, 'tersimpan' => 1]);
});
