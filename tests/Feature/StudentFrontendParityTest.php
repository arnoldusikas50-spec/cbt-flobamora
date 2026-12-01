<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentFrontendParityTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;

    protected Student $student;

    protected QuestionBank $bank;

    protected ExamSchedule $schedule;

    protected ExamAttempt $attempt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bank = QuestionBank::create([
            'code' => 'BANK-FRONT-01',
            'name' => 'Matematika Terapan',
            'level' => '12',
            'is_active' => true,
        ]);

        $this->q1 = Question::create([
            'question_bank_id' => $this->bank->id,
            'question_type' => QuestionType::SINGLE_CHOICE,
            'number' => 1,
            'content' => 'Tentukan nilai x dari 2x + 4 = 10',
            'options' => ['A' => 'x = 3', 'B' => 'x = 5'],
            'answer_key' => 'A',
        ]);

        $this->schedule = ExamSchedule::create([
            'question_bank_id' => $this->bank->id,
            'title' => 'Asesmen Sumatif Matematika XII',
            'start_time' => Carbon::now()->subMinutes(15),
            'end_time' => Carbon::now()->addHours(2),
            'duration_minutes' => 90,
            'require_token' => true,
            'token' => 'MTK120',
            'status' => 'active',
            'show_results' => true,
        ]);

        $this->studentUser = User::create([
            'name' => 'FARHAN SISWA PARITAS',
            'username' => '8001',
            'email' => 'farhan@test.local',
            'password' => bcrypt('password123'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'nis' => '8001',
            'nisn' => '0081234567',
            'participant_number' => 'PES-MTK-01',
            'name' => 'FARHAN SISWA PARITAS',
            'gender' => 'L',
            'birth_date' => '2008-05-15',
            'phone' => '081234567890',
        ]);

        $this->attempt = ExamAttempt::create([
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $this->student->id,
            'allocated_duration_minutes' => 90,
            'question_order_seed' => [$this->q1->id],
            'status' => 'in_progress',
            'started_at' => Carbon::now()->subMinutes(10),
        ]);
    }

    public function test_student_dashboard_renders_ci4_hero_menu_grid_and_schedules(): void
    {
        $response = $this->actingAs($this->studentUser)
            ->get(route('cbt.siswa.dashboard'));

        $response->assertStatus(200)
            ->assertSee('Halo,')
            ->assertSee('FARHAN!')
            ->assertSee('Siswa Aktif')
            ->assertSee('Selamat datang di Portal Ujian')
            ->assertSee('ABSENSI')
            ->assertSee('ASESMEN CBT')
            ->assertSee('DAFTAR NILAI')
            ->assertSee('PRAKTIKUM')
            ->assertSee('Gunakan Aplikasi Resmi CBT Exam Browser');
    }

    public function test_legacy_global_aliases_redirect_student_to_appropriate_views(): void
    {
        // /dashboard redirects student to /cbt/siswa
        $this->actingAs($this->studentUser)
            ->get('/dashboard')
            ->assertRedirect(route('cbt.siswa.dashboard'));

        // /cbt redirects to /cbt/siswa
        $this->actingAs($this->studentUser)
            ->get('/cbt')
            ->assertRedirect(route('cbt.siswa.dashboard'));

        // /cbtsiswa/cbt redirects to /cbt/siswa
        $this->actingAs($this->studentUser)
            ->get('/cbtsiswa/cbt')
            ->assertRedirect(route('cbt.siswa.dashboard'));

        // /siswa/profil redirects to student account
        $this->actingAs($this->studentUser)
            ->get('/siswa/profil')
            ->assertRedirect(route('cbt.akun_siswa.index'));

        // /cbt/siswa/profil redirects to student account
        $this->actingAs($this->studentUser)
            ->get('/cbt/siswa/profil')
            ->assertRedirect(route('cbt.akun_siswa.index'));
    }

    public function test_student_profile_page_renders_biodata_and_password_form(): void
    {
        $response = $this->actingAs($this->studentUser)
            ->get(route('cbt.akun_siswa.index'));

        $response->assertStatus(200)
            ->assertSee('Profil Saya')
            ->assertSee('FARHAN SISWA PARITAS')
            ->assertSee('8001')
            ->assertSee('0081234567')
            ->assertSee('Laki-laki')
            ->assertSee('081234567890')
            ->assertSee('Ganti Password')
            ->assertSee('Password Saat Ini')
            ->assertSee('Password Baru')
            ->assertSee('Simpan Password Baru')
            ->assertSee('Informasi Lembaga');
    }

    public function test_student_konfirmasi_view_renders_details_and_token_form(): void
    {
        // Attempt in_progress dari setUp mengarahkan ke layar ujian; resume=1
        // meniru alur "Lanjutkan Pengerjaan" yang memang boleh membuka konfirmasi.
        $response = $this->actingAs($this->studentUser)
            ->get(route('cbt.view_konfirmasi', ['scheduleId' => $this->schedule->id, 'resume' => 1]));

        $response->assertStatus(200)
            ->assertSee('Konfirmasi Tes')
            ->assertSee('Matematika Terapan')
            ->assertSee('Asesmen Sumatif Matematika XII')
            ->assertSee('FARHAN SISWA PARITAS')
            ->assertSee('PES-MTK-01')
            ->assertSee('90 Menit')
            ->assertSee('Masukkan Token Ujian')
            ->assertSee('Daftar Ujian')
            ->assertSee('Mulai Mengerjakan Tes');
    }

    public function test_jumlah_soal_menghitung_butir_yang_dikirim_bukan_penghitung_bank(): void
    {
        // total_questions adalah penghitung kumulatif bank yang tidak dikurangi
        // saat butir disembunyikan; yang benar-benar dikirim ujian adalah 1 butir.
        $this->bank->update(['total_questions' => 7]);

        $konfirmasi = $this->actingAs($this->studentUser)
            ->get(route('cbt.view_konfirmasi', ['scheduleId' => $this->schedule->id, 'resume' => 1]));
        $konfirmasi->assertOk()
            ->assertSee('1 Butir Soal')
            ->assertDontSee('7 Butir Soal');

        $jadwal = $this->actingAs($this->studentUser)->get(route('cbt.siswa.jadwal'));
        $jadwal->assertOk()
            ->assertSee('1 Butir Soal')
            ->assertDontSee('7 Butir Soal');
    }

    public function test_student_layout_renders_ci4_header_and_mobile_bottom_nav(): void
    {
        $response = $this->actingAs($this->studentUser)
            ->get(route('cbt.siswa.dashboard'));

        $response->assertStatus(200)
            ->assertSee('FARHAN SISWA PARITAS')
            ->assertSee('NISN: 0081234567')
            ->assertSee('Keluar')
            ->assertSee('Beranda')
            ->assertSee('Ujian')
            ->assertSee('Akun')
            ->assertSee('confirmLogout()');
    }
}
