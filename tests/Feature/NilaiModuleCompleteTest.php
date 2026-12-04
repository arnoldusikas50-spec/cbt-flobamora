<?php

/**
 * Modul nilai /cbt/admin/nilai — pekerjaan lengkap atas hasil ujian:
 * koreksi manual isian singkat & uraian, katrol nilai, rekap per mapel/kelas,
 * dan unduhan Excel.
 */

use App\Enums\QuestionType;
use App\Models\Classroom;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;

uses(RefreshDatabase::class);

function nm_user(string $role, string $nama, string $username): User
{
    return User::create([
        'name' => $nama,
        'username' => $username,
        'email' => $username.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

/**
 * Satu jadwal: PG benar (1 poin), isian salah, esai belum dinilai → 1/3 = 33,33.
 *
 * @return array<string, mixed>
 */
function nm_fixture(): array
{
    $admin = nm_user('admin', 'Admin Nilai', 'adminnilai');
    $guruUser = nm_user('guru', 'Guru Nilai', 'gurunilai');
    $guru = Teacher::create(['user_id' => $guruUser->id, 'nip' => 'NIP-NILAI', 'name' => $guruUser->name]);

    $mapel = Subject::create(['code' => 'MAP-NILAI', 'name' => 'Biologi Nilai']);
    $kelas = Classroom::create(['level' => '11', 'major' => 'IPA', 'name' => 'XI IPA Nilai']);
    $siswa = Student::create([
        'classroom_id' => $kelas->id,
        'nis' => 'NIL001',
        'participant_number' => 'PES-NIL001',
        'name' => 'Siswa Nilai',
    ]);

    $bank = QuestionBank::create([
        'code' => 'BNK-NILAI',
        'name' => 'Bank Nilai',
        'subject_id' => $mapel->id,
        'teacher_id' => $guru->id,
        'is_active' => true,
    ]);

    $pg = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => '<p>Organel penghasil energi?</p>',
        'options' => ['A' => 'Mitokondria', 'B' => 'Ribosom'],
        'answer_key' => 'A',
    ]);

    $isian = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::SHORT_ANSWER,
        'number' => 2,
        'content' => '<p>Sebutkan organel penghasil energi.</p>',
        'answer_key' => ['mitokondria'],
    ]);

    $esai = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::ESSAY,
        'number' => 3,
        'content' => '<p>Jelaskan respirasi sel.</p>',
        'answer_key' => ['glikolisis', 'siklus krebs'],
    ]);

    $jadwal = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'PTS Biologi Nilai',
        'start_time' => Carbon::now()->subHours(3),
        'end_time' => Carbon::now()->subHour(),
        'duration_minutes' => 90,
        'status' => 'completed',
        'kkm' => 75,
    ]);

    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $jadwal->id,
        'student_id' => $siswa->id,
        'started_at' => Carbon::now()->subHours(2),
        'completed_at' => Carbon::now()->subHour(),
        'allocated_duration_minutes' => 90,
        'question_order_seed' => [$pg->id, $isian->id, $esai->id],
        'status' => 'completed',
    ]);

    $jawabanPg = ExamAnswer::create([
        'exam_attempt_id' => $attempt->id,
        'question_id' => $pg->id,
        'answer' => 'A',
        'score' => 1.0,
        'is_correct' => true,
    ]);

    $jawabanIsian = ExamAnswer::create([
        'exam_attempt_id' => $attempt->id,
        'question_id' => $isian->id,
        'answer' => 'respirasi',
        'score' => 0.0,
        'is_correct' => false,
    ]);

    $jawabanEsai = ExamAnswer::create([
        'exam_attempt_id' => $attempt->id,
        'question_id' => $esai->id,
        'answer' => 'Respirasi sel terjadi di mitokondria.',
        'score' => 0.0,
        'is_correct' => false,
    ]);

    $hasil = ExamResult::create([
        'exam_attempt_id' => $attempt->id,
        'student_id' => $siswa->id,
        'exam_schedule_id' => $jadwal->id,
        'total_questions' => 3,
        'total_answered' => 3,
        'total_correct' => 1,
        'raw_score' => 33.33,
        'final_score' => 33.33,
        'is_passed' => false,
        'graded_at' => Carbon::now()->subHour(),
    ]);

    return compact(
        'admin', 'guruUser', 'guru', 'mapel', 'kelas', 'siswa', 'bank',
        'pg', 'isian', 'esai', 'jadwal', 'attempt',
        'jawabanPg', 'jawabanIsian', 'jawabanEsai', 'hasil'
    );
}

test('koreksi manual isian singkat menyimpan skor dan memperbarui nilai akhir', function () {
    ['admin' => $admin, 'jawabanIsian' => $jawabanIsian, 'attempt' => $attempt] = nm_fixture();

    $this->actingAs($admin)
        ->postJson(route('cbt.grades.koreksi_jawaban', $jawabanIsian->id), ['score' => 100])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.manually_graded', true);

    $segar = $jawabanIsian->fresh();

    expect((float) $segar->score)->toBe(1.0)
        ->and($segar->manually_graded)->toBeTrue()
        ->and($segar->is_correct)->toBeTrue();

    // PG 1 + isian 1 dari 3 butir = 66,67 — esai masih 0.
    expect((float) ExamResult::where('exam_attempt_id', $attempt->id)->value('final_score'))->toBe(66.67);
});

test('hitung ulang jadwal tidak menimpa koreksi manual isian singkat', function () {
    ['admin' => $admin, 'jadwal' => $jadwal, 'jawabanIsian' => $jawabanIsian, 'attempt' => $attempt] = nm_fixture();

    $this->actingAs($admin)
        ->postJson(route('cbt.grades.koreksi_jawaban', $jawabanIsian->id), ['score' => 100])
        ->assertOk();

    $this->actingAs($admin)
        ->postJson(route('cbt.grades.recalculate', ['scheduleId' => $jadwal->id]))
        ->assertOk()
        ->assertJsonPath('success', true);

    expect((float) $jawabanIsian->fresh()->score)->toBe(1.0)
        ->and((float) ExamResult::where('exam_attempt_id', $attempt->id)->value('final_score'))->toBe(66.67);
});

test('koreksi manual menolak butir pilihan ganda', function () {
    ['admin' => $admin, 'jawabanPg' => $jawabanPg] = nm_fixture();

    $this->actingAs($admin)
        ->postJson(route('cbt.grades.koreksi_jawaban', $jawabanPg->id), ['score' => 100])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
});

test('koreksi esai memakai endpoint yang sama dengan label lama', function () {
    ['admin' => $admin, 'esai' => $esai, 'attempt' => $attempt] = nm_fixture();

    $jawabanEsai = ExamAnswer::where('exam_attempt_id', $attempt->id)->where('question_id', $esai->id)->firstOrFail();

    $this->actingAs($admin)
        ->postJson(route('cbt.grades.koreksi_esai', $jawabanEsai->id), ['score' => 80])
        ->assertOk()
        ->assertJsonPath('data.manually_graded', true);
});

test('katrol nilai menambah poin, idempoten, bertahan saat hitung ulang, dan bisa direset', function () {
    ['admin' => $admin, 'jadwal' => $jadwal, 'hasil' => $hasil] = nm_fixture();

    $this->actingAs($admin)
        ->postJson(route('cbt.grades.katrol', ['scheduleId' => $jadwal->id]), ['mode' => 'tambah', 'nilai' => 10])
        ->assertOk()
        ->assertJsonPath('success', true);

    $hasil->refresh();
    expect((float) $hasil->final_score)->toBe(43.33)
        ->and((float) $hasil->katrol_points)->toBe(10.0)
        ->and($hasil->is_passed)->toBeFalse();

    // Tambah 10 lagi: dihitung dari nilai dasar, jadi tidak menumpuk menjadi 20.
    $this->actingAs($admin)
        ->postJson(route('cbt.grades.katrol', ['scheduleId' => $jadwal->id]), ['mode' => 'tambah', 'nilai' => 10])
        ->assertOk();

    expect((float) $hasil->fresh()->final_score)->toBe(43.33);

    // Hitung ulang mempertahankan katrol: 33,33 + 10.
    $this->actingAs($admin)
        ->postJson(route('cbt.grades.recalculate', ['scheduleId' => $jadwal->id]))
        ->assertOk();

    $hasil->refresh();
    expect((float) $hasil->raw_score)->toBe(33.33)
        ->and((float) $hasil->final_score)->toBe(43.33);

    // Nilai minimal 75: tuntas.
    $this->actingAs($admin)
        ->postJson(route('cbt.grades.katrol', ['scheduleId' => $jadwal->id]), ['mode' => 'minimal', 'nilai' => 75])
        ->assertOk();

    $hasil->refresh();
    expect((float) $hasil->final_score)->toBe(75.0)
        ->and($hasil->is_passed)->toBeTrue();

    // Reset: kembali ke nilai dasar.
    $this->actingAs($admin)
        ->postJson(route('cbt.grades.katrol', ['scheduleId' => $jadwal->id]), ['mode' => 'reset'])
        ->assertOk();

    $hasil->refresh();
    expect((float) $hasil->final_score)->toBe(33.33)
        ->and((float) $hasil->katrol_points)->toBe(0.0)
        ->and($hasil->is_passed)->toBeFalse();
});

test('halaman nilai menampilkan rekap per mapel dan kelas dalam lingkup guru', function () {
    ['admin' => $admin, 'jadwal' => $jadwal] = nm_fixture();

    $html = $this->actingAs($admin)
        ->get(route('cbt.admin.nilai', ['schedule_id' => $jadwal->id]))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Rekap Nilai Per Mapel')
        ->and($html)->toContain('Biologi Nilai')
        ->and($html)->toContain('XI IPA Nilai');

    // Guru tanpa bank soal tidak menerima baris rekap sekolah.
    $guruLain = nm_user('guru', 'Guru Lain Nilai', 'gurulainnilai');
    Teacher::create(['user_id' => $guruLain->id, 'nip' => 'NIP-LAIN', 'name' => $guruLain->name]);

    $rekap = $this->actingAs($guruLain)
        ->get(route('cbt.admin.nilai'))
        ->assertOk()
        ->viewData('rekap');

    expect($rekap)->toHaveCount(0);
});

test('unduhan nilai per jadwal dan rekap per mapel kelas memakai Excel', function () {
    ['admin' => $admin, 'jadwal' => $jadwal] = nm_fixture();

    $this->actingAs($admin)
        ->get(route('cbt.grades.export_csv', ['scheduleId' => $jadwal->id]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $this->actingAs($admin)
        ->get(route('cbt.grades.rekap_export'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('pengawas boleh membaca halaman nilai tetapi tidak boleh mengubah nilai', function () {
    ['jadwal' => $jadwal] = nm_fixture();
    $pengawas = nm_user('pengawas', 'Pengawas Nilai', 'pengawasnilai');

    $this->actingAs($pengawas)->get(route('cbt.admin.nilai'))->assertOk();

    $this->actingAs($pengawas)
        ->postJson(route('cbt.grades.katrol', ['scheduleId' => $jadwal->id]), ['mode' => 'tambah', 'nilai' => 5])
        ->assertStatus(403);
});

test('koreksi jawaban punya halaman sendiri yang ditautkan dari rekap nilai', function () {
    ['admin' => $admin, 'jadwal' => $jadwal, 'attempt' => $attempt] = nm_fixture();

    $tautan = route('cbt.admin.nilai.koreksi', ['id' => $jadwal->id, 'attempt' => $attempt->id]);

    $rekap = $this->actingAs($admin)
        ->get(route('cbt.admin.nilai', ['schedule_id' => $jadwal->id]))
        ->assertOk()
        ->getContent();

    // Rekap nilai menautkan halaman koreksi; modal jawaban siswa tidak ada lagi.
    expect($rekap)->toContain($tautan)
        ->and($rekap)->not->toContain('openAnswersModal');

    $this->actingAs($admin)
        ->get($tautan)
        ->assertOk()
        ->assertSee('Koreksi Jawaban Siswa')
        ->assertSee('SISWA NILAI')
        ->assertSee('Isian Singkat')
        ->assertSee('data-koreksi-simpan', false)
        ->assertSee('Nilai Akhir');
});

test('kolom PG / Objektif jatuh ke 0 saat breakdown attempt tidak tersedia', function () {
    ['admin' => $admin, 'jadwal' => $jadwal, 'hasil' => $hasil] = nm_fixture();

    // Baris hasil yang belum diperkaya rincian bentuk soal (breakdown kosong):
    // nilai akhirnya 33,33, tetapi kolom PG tidak boleh meminjam angka itu.
    $tanpaRincian = ExamResult::with('student.classroom')->findOrFail($hasil->id);
    expect($tanpaRincian->breakdown)->toBeNull();

    $this->actingAs($admin);

    $html = view('cbt.admin.nilai', [
        'schedules' => collect([$jadwal]),
        'selectedSchedule' => $jadwal,
        'results' => new LengthAwarePaginator([$tanpaRincian], 1, 20),
        'filter' => ['q' => '', 'kelas' => '', 'mapel' => ''],
        'rekap' => collect(),
        'jumlahPerluKoreksi' => 0,
        'kelasOpsi' => collect(),
        'mapelOpsi' => collect(),
        'bolehKelola' => true,
    ])->render();

    // Tiga sel memakai kelas yang sama: PG/objektif, esai, lalu isian.
    preg_match_all(
        '/<td class="px-4 py-3 text-center font-mono font-semibold text-slate-700 dark:text-slate-300">\s*([^<]*)</',
        $html,
        $cocok
    );

    expect($cocok[1])->toHaveCount(3)
        // Kolom PG/objektif 0 — bukan 33,33 milik nilai akhir.
        ->and(trim($cocok[1][0]))->toBe('0')
        ->and(trim($cocok[1][1]))->toBe('0')
        ->and(trim($cocok[1][2]))->toBe('0')
        // Nilai akhir tetap tampil di kolomnya sendiri.
        ->and($html)->toContain('33.33');
});

test('kolom PG / Objektif tidak ikut menjumlah skor isian singkat', function () {
    ['admin' => $admin, 'jadwal' => $jadwal, 'jawabanIsian' => $jawabanIsian] = nm_fixture();

    // Isian singkat dinilai penuh: poinnya milik kolom Isian, bukan PG/objektif.
    $this->actingAs($admin)
        ->postJson(route('cbt.grades.koreksi_jawaban', $jawabanIsian->id), ['score' => 100])
        ->assertOk();

    $html = $this->actingAs($admin)
        ->get(route('cbt.admin.nilai', ['schedule_id' => $jadwal->id]))
        ->assertOk()
        ->getContent();

    // Tiga sel memakai kelas yang sama: PG/objektif, esai, lalu isian.
    preg_match_all(
        '/<td class="px-4 py-3 text-center font-mono font-semibold text-slate-700 dark:text-slate-300">\s*([^<]*)</',
        $html,
        $cocok
    );

    // 1 PG dari 3 butir = 33,3 (bukan 66,7). Isian 1 poin tampil di kolomnya
    // sendiri dan esai belum dinilai — butir yang sama tidak dihitung dua kali.
    expect($cocok[1])->toHaveCount(3)
        ->and(trim($cocok[1][0]))->toBe('33.3')
        ->and(trim($cocok[1][1]))->toBe('0')
        ->and(trim($cocok[1][2]))->toBe('33.3');
});

test('halaman koreksi menolak jadwal di luar lingkup guru', function () {
    ['jadwal' => $jadwal, 'attempt' => $attempt] = nm_fixture();

    $guruLain = nm_user('guru', 'Guru Asing Koreksi', 'guruasingkoreksi');
    Teacher::create(['user_id' => $guruLain->id, 'nip' => 'NIP-ASING', 'name' => $guruLain->name]);

    $this->actingAs($guruLain)
        ->get(route('cbt.admin.nilai.koreksi', ['id' => $jadwal->id, 'attempt' => $attempt->id]))
        ->assertNotFound();
});

test('rambu-rambu kunci esai tampil polos, bukan dokumen html', function () {
    ['admin' => $admin, 'jadwal' => $jadwal, 'attempt' => $attempt, 'esai' => $esai] = nm_fixture();

    // Data warisan CI4: kunci esai tersimpan sebagai dokumen HTML utuh.
    $esai->update([
        'answer_key' => '<div><p>Jawaban memuat lima langkah: kenali, pikirkan, dengarkan, putuskan, periksa.</p></div></body></html>',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('cbt.admin.nilai.koreksi', ['id' => $jadwal->id, 'attempt' => $attempt->id]))
        ->assertOk();

    $kunci = collect($response->viewData('rincian'))
        ->firstWhere('question_type', 'esai')['answer_key'];

    expect($kunci)->toBe('Jawaban memuat lima langkah: kenali, pikirkan, dengarkan, putuskan, periksa.');

    $response->assertSee('Jawaban memuat lima langkah', false)
        ->assertDontSee('&lt;/body&gt;', false)
        ->assertDontSee('&lt;div&gt;', false);
});

test('penilaian menerapkan bobot per jenis soal lalu bobot per butir soal', function () {
    ['admin' => $admin, 'bank' => $bank, 'pg' => $pg, 'isian' => $isian, 'esai' => $esai, 'jadwal' => $jadwal, 'attempt' => $attempt, 'jawabanEsai' => $jawabanEsai] = nm_fixture();

    // Atur bobot jenis soal: PG 50%, Isian 20%, Esai 30%.
    $bank->update([
        'quota_config' => [
            'bobot_pg' => 50,
            'bobot_isian' => 20,
            'bobot_esai' => 30,
        ],
    ]);

    // Tambah 1 soal esai berbobot 3 (esai lama berbobot 1 -> total bobot esai = 4).
    $esai2 = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::ESSAY,
        'number' => 4,
        'content' => '<p>Jelaskan fotosintesis.</p>',
        'answer_key' => ['klorofil'],
        'weight' => 3.0,
    ]);
    $attempt->update(['question_order_seed' => [$pg->id, $isian->id, $esai->id, $esai2->id]]);

    // Esai 1 (bobot 1) skor 100%, Esai 2 (bobot 3) skor 0% -> capaian esai = 1/4 = 25% dari porsi 30% = 7.5
    // PG skor 100% dari porsi 50% = 50.0; Isian skor 0% dari porsi 20% = 0.0 -> total = 57.5
    $this->actingAs($admin)
        ->postJson(route('cbt.grades.koreksi_jawaban', $jawabanEsai->id), ['score' => 100])
        ->assertOk();

    $hasil = ExamResult::where('exam_attempt_id', $attempt->id)->firstOrFail();
    expect((float) $hasil->raw_score)->toBe(57.5);
    expect((float) $hasil->final_score)->toBe(57.5);
});
