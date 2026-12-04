<?php

namespace Tests\Feature;

use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCbtViewsTest extends TestCase
{
    use RefreshDatabase;

    protected QuestionBank $bank;

    protected ExamSchedule $schedule;

    protected Student $student;

    protected ExamAttempt $attempt;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Admin Penguji',
            'username' => 'admin_test',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($this->adminUser);

        $this->bank = QuestionBank::create([
            'code' => 'BNK-MAT-XI',
            'name' => 'Bank Soal Matematika Kelas XI',
            'is_active' => true,
        ]);

        Question::create([
            'question_bank_id' => $this->bank->id,
            'question_type' => 'pg',
            'content' => '<p>Berapa 10 + 15?</p>',
            'options' => [
                'A' => '25',
                'B' => '20',
            ],
            'answer_key' => 'A',
            'weight' => 1.0,
            'order_num' => 1,
        ]);

        $this->schedule = ExamSchedule::create([
            'question_bank_id' => $this->bank->id,
            'title' => 'Penilaian Tengah Semester Genap',
            'status' => 'active',
            'token' => 'PTS2026',
            'duration_minutes' => 90,
            'start_time' => Carbon::now()->subHour(),
            'end_time' => Carbon::now()->addHours(2),
        ]);

        $this->student = Student::create([
            'nis' => '10001',
            'participant_number' => 'PES-10001',
            'name' => 'Budi Santoso',
        ]);

        $this->attempt = ExamAttempt::create([
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $this->student->id,
            'started_at' => Carbon::now()->subMinutes(30),
            'allocated_duration_minutes' => 90,
            'status' => 'in_progress',
        ]);

        ExamResult::create([
            'exam_attempt_id' => $this->attempt->id,
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $this->student->id,
            'total_questions' => 1,
            'raw_score' => 85.0,
            'final_score' => 85.0,
            'is_passed' => true,
        ]);
    }

    public function test_renders_admin_dashboard_with_metric_counts(): void
    {
        $response = $this->get(route('cbt.admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Jadwal Ujian Terkini');
        $response->assertSee('Bank Soal Matematika Kelas XI');
        $response->assertSee('Penilaian Tengah Semester Genap');
        $response->assertSee(route('cbt.admin.bank_soal'));
        $response->assertSee(route('cbt.quality.summary'));
        $response->assertSee(route('cbt.admin.jadwal'));
        $response->assertSee(route('cbt.status.index'));
    }

    public function test_kpi_redirect_routes_work(): void
    {
        $response = $this->get('/kpi');
        $response->assertRedirect(route('cbt.quality.summary'));

        $response = $this->get('/dashboard/kpi');
        $response->assertRedirect(route('cbt.quality.summary'));

        $response = $this->get('/cbt/kpi');
        $response->assertRedirect(route('cbt.quality.summary'));
    }

    /**
     * Beranda boleh dibuka pengawas, tetapi jejak log peserta bersifat lintas
     * sekolah dan halamannya sendiri dibatasi cbt.role: admin, guru, panitia.
     * Panel log (dan tautan KPI mutu) harus ikut hilang untuk pengawas —
     * bukan tampil lalu berakhir 403 saat diklik.
     */
    public function test_dashboard_hides_activity_log_for_roles_without_log_access(): void
    {
        $pengawas = User::create([
            'name' => 'Pengawas Ujian',
            'username' => 'pengawas_test',
            'email' => 'pengawas@test.com',
            'password' => bcrypt('password'),
            'role' => 'pengawas',
            'is_active' => true,
        ]);

        $response = $this->actingAs($pengawas)->get(route('cbt.admin.dashboard'));

        $response->assertOk();
        $response->assertDontSee('Log Aktivitas Terkini');
        $response->assertDontSee(route('cbt.admin.logs.index'));
        $response->assertDontSee(route('cbt.quality.summary'));
        // Panel pengumuman tetap ada dan memakai lebar penuh.
        $response->assertSee('Pengumuman');
    }

    public function test_dashboard_shows_activity_log_for_roles_with_log_access(): void
    {
        $guru = User::create([
            'name' => 'Guru Penguji',
            'username' => 'guru_test',
            'email' => 'guru@test.com',
            'password' => bcrypt('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $response = $this->actingAs($guru)->get(route('cbt.admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Log Aktivitas Terkini');
        $response->assertSee(route('cbt.admin.logs.index'));
    }

    /**
     * Panel log dibaca per baris: warna ikon diambil dari palet kategori per
     * event. Kalau palet dan warnanya memakai satu nama variabel, baris kedua
     * menimpa palet dengan string — halaman tetap 500 ("cannot access offset of
     * type string on string"). Karena itu Beranda wajib dirender dengan lebih
     * dari satu baris log.
     */
    public function test_dashboard_renders_several_activity_log_rows(): void
    {
        foreach ([
            ['LOGIN_SUCCESS', ['username' => 'budi']],
            ['ANSWER_SAVED', ['number' => 3]],
            ['VIOLATION_LOGGED', ['reason' => 'pindah tab']],
        ] as $index => [$tipe, $payload]) {
            ExamActivityLog::create([
                'student_id' => $this->student->id,
                'exam_attempt_id' => $this->attempt->id,
                'event_type' => $tipe,
                'payload' => $payload,
                'ip_address' => '10.0.0.'.($index + 1),
                'occurred_at' => Carbon::now()->subMinutes($index),
            ]);
        }

        $response = $this->get(route('cbt.admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Log Aktivitas Terkini');
        // Nama siswa memang disimpan huruf besar semua (mutator Student::
        // setNameAttribute, paritas CI4) — Beranda menampilkannya apa adanya.
        $response->assertSee('BUDI SANTOSO');
        $response->assertSee('10.0.0.1');
        $response->assertSee('10.0.0.3');
    }

    public function test_renders_admin_bank_soal_page(): void
    {
        $response = $this->get(route('cbt.admin.bank_soal'));

        $response->assertOk();
        $response->assertSee('Manajemen Bank Soal');
        $response->assertSee('BNK-MAT-XI');
        $response->assertSee('Bank Soal Matematika Kelas XI');
        // `:disabled` pada komponen Blade dikompilasi sebagai ekspresi PHP,
        // sehingga state Alpine harus lewat x-bind dan handler harus diteruskan.
        $response->assertSee('x-bind:disabled="selectedBanks.length === 0"', false);
        $response->assertSee('@click="bulkDeleteAction()"', false);
    }

    public function test_renders_admin_jadwal_page(): void
    {
        $response = $this->get(route('cbt.admin.jadwal'));

        $response->assertOk();
        $response->assertSee('Manajemen Jadwal Ujian');
        $response->assertSee('Penilaian Tengah Semester Genap');
        $response->assertSee('PTS2026');
    }

    public function test_renders_admin_pengawas_page(): void
    {
        $response = $this->followingRedirects()
            ->get(route('cbt.admin.pengawas', ['schedule_id' => $this->schedule->id]));

        $response->assertOk();
        $response->assertSee('Monitoring Ujian Realtime');
        $response->assertSee('PTS2026');
    }

    public function test_renders_admin_nilai_page(): void
    {
        $response = $this->get(route('cbt.admin.nilai', ['schedule_id' => $this->schedule->id]));

        $response->assertOk();
        $response->assertSee('Daftar Hasil Nilai Siswa');
        $response->assertSee('BUDI SANTOSO');
        $response->assertSee('85');
        $response->assertSee('LULUS');
        // Tombol hitung ulang: state Alpine harus lewat x-bind, bukan prop PHP.
        $response->assertSee('x-bind:disabled="calculating"', false);
        $response->assertSee('x-text="calculating ? \'Menghitung…\' : \'Hitung Ulang Nilai\'"', false);
    }

    public function test_rekap_nilai_memakai_kkm_jadwal_bukan_angka_75_tetap(): void
    {
        // Nilai 85 lulus pada KKM 75 bawaan bank, tetapi remedial saat jadwal
        // memakai KKM 90. Header, warna, dan badge harus ikut ambang jadwal.
        $this->schedule->update(['kkm' => 90]);

        $response = $this->get(route('cbt.admin.nilai', ['schedule_id' => $this->schedule->id]));

        $response->assertOk();
        $response->assertSee('KKM:');
        $response->assertSee('90');
        $response->assertSee('REMIDI');
        $response->assertDontSee('LULUS');
    }

    public function test_dropdown_jadwal_di_rekap_nilai_memakai_judul_bukan_kolom_yang_tidak_ada(): void
    {
        // ExamSchedule menyimpan `title`; `name` tidak ada, jadi opsi dropdown dulu
        // ter-render kosong dan admin memilih jadwal tanpa bisa membacanya.
        $html = $this->get(route('cbt.admin.nilai'))->getContent();

        $this->assertMatchesRegularExpression(
            '/<option value="'.$this->schedule->id.'"[^>]*>\s*Penilaian Tengah Semester Genap\s*<\/option>/',
            $html
        );
    }

    public function test_kolom_pg_objektif_dan_esai_dihitung_dari_jawaban_siswa(): void
    {
        // Kolom bentuk soal dipecah AgregasiNilaiService (bobot butir questions.weight
        // lintas butir tugas): PG berbobot 3 menjawab sempurna (skor 1.0) dan esai
        // berbobot 2 setengah benar (0.5); dua butir lain tidak dijawab tetapi tetap
        // masuk penyebut. Total bobot = 3 + 2 + 1 + 2 = 8, sehingga kolom PG/Objektif
        // = 3/8 = 37.5 dan kolom Esai = (0.5×2)/8 = 12.5.
        $pg = Question::where('question_bank_id', $this->bank->id)->where('question_type', 'pg')->first();
        $pg->update(['weight' => 3.0]);

        $esai = Question::create([
            'question_bank_id' => $this->bank->id,
            'question_type' => 'esai',
            'content' => 'Uraikan langkahmu.',
            'answer_key' => ['Rumus luas lingkaran.'],
            'weight' => 2.0,
        ]);

        Question::create([
            'question_bank_id' => $this->bank->id,
            'question_type' => 'pg',
            'content' => '<p>Butir PG kedua yang tidak dijawab.</p>',
            'options' => ['A' => '1', 'B' => '2'],
            'answer_key' => 'A',
            'weight' => 1.0,
        ]);

        Question::create([
            'question_bank_id' => $this->bank->id,
            'question_type' => 'isian',
            'content' => '<p>Isian yang tidak dijawab.</p>',
            'answer_key' => '42',
            'weight' => 2.0,
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $this->attempt->id,
            'question_id' => $pg->id,
            'answer' => 'A',
            'score' => 1.0,
            'is_correct' => true,
        ]);
        ExamAnswer::create([
            'exam_attempt_id' => $this->attempt->id,
            'question_id' => $esai->id,
            'answer' => 'L = pi r kuadrat',
            'score' => 0.5,
            'is_correct' => false,
        ]);

        ExamResult::where('exam_attempt_id', $this->attempt->id)->update(['total_questions' => 12]);

        $html = $this->get(route('cbt.admin.nilai', ['schedule_id' => $this->schedule->id]))->getContent();

        $this->assertStringContainsString('37.5', $html);
        $this->assertStringContainsString('12.5', $html);
    }

    public function test_renders_admin_cetak_hub_page(): void
    {
        $response = $this->get(route('cbt.admin.cetak'));

        $response->assertOk();
        $response->assertSee('Pusat Cetak Dokumen Ujian Resmi');
        $response->assertSee('Kartu Peserta Ujian');
        $response->assertSee('Daftar Hadir Peserta');
        $response->assertSee('Berita Acara Pelaksanaan');
    }
}
