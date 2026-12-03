<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin CBT',
        'email' => 'admin@cbt.local',
        'username' => 'admin_cbt',
        'password' => bcrypt('password'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->setting = AppSetting::create([
        'app_name' => 'Sumatif Akhir Semester (SAS)',
        'school_name' => 'SMK Negeri 1 Contoh',
        'headmaster_name' => 'Drs. H. Mulyadi, M.Pd.',
        'headmaster_nip' => '197001011995011001',
        'proctor_name' => 'Ahmad Proktor, S.Kom.',
        'proctor_nip' => '198501012010011002',
        'city' => 'Surabaya',
        'address' => 'Jl. Pendidikan No. 45',
        'npsn' => '20501234',
    ]);

    $this->classroom = Classroom::create([
        'name' => 'X RPL 1',
        'level' => '10',
    ]);

    $this->room = ExamRoom::create([
        'code' => 'R01',
        'name' => 'Lab Komputer 1',
        'capacity' => 36,
    ]);

    $this->session = ExamSession::create([
        'code' => 'SESI-1',
        'name' => 'Sesi 1 (Pagi)',
        'start_time' => '07:30',
        'end_time' => '09:30',
    ]);

    $this->studentUser = User::create([
        'name' => 'Budi Santoso',
        'email' => 'budi@cbt.local',
        'username' => 'budi123',
        'password' => bcrypt('secret123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'classroom_id' => $this->classroom->id,
        'name' => 'Budi Santoso',
        'nis' => '102030',
        'nisn' => '0081234567',
        'participant_number' => 'U01-001',
    ]);

    StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'seat_number' => '01',
    ]);

    $this->subject = Subject::create([
        'name' => 'Matematika',
        'code' => 'MTK',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'MTK-X-2026',
        'name' => 'Bank Soal Matematika Kelas X',
        'subject_id' => $this->subject->id,
        'total_questions' => 40,
    ]);

    $this->schedule = ExamSchedule::create([
        'title' => 'Ujian Akhir Semester Matematika',
        'question_bank_id' => $this->bank->id,
        'start_time' => now()->addHour(),
        'end_time' => now()->addHours(3),
        'duration_minutes' => 90,
    ]);
});

test('guest tidak dapat mengakses modul cetak interaktif', function () {
    $this->get(route('cbt.admin.cetak.kartu_peserta'))->assertRedirect(route('login.admin'));
    $this->get(route('cbt.admin.cetak.kartu_meja'))->assertRedirect(route('login.admin'));
    $this->get(route('cbt.admin.cetak.absen_peserta'))->assertRedirect(route('login.admin'));
    $this->get(route('cbt.admin.cetak.berita_acara'))->assertRedirect(route('login.admin'));
    $this->get(route('cbt.admin.cetak.pakta_integritas'))->assertRedirect(route('login.admin'));
    $this->get(route('cbt.admin.cetak.peserta_ujian'))->assertRedirect(route('login.admin'));
    $this->get(route('cbt.admin.cetak.kartu_pengawas'))->assertRedirect(route('login.admin'));
    $this->get(route('cbt.admin.cetak.pengawas'))->assertRedirect(route('login.admin'));
});

test('admin dapat merender layar interaktif cetak kartu peserta dengan UI CI4', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.cetak.kartu_peserta'))
        ->assertOk()
        ->assertSee('Cetak Kartu Peserta')
        ->assertSee('By Kelas')
        ->assertSee('By Ruang')
        ->assertSee('Setting Kartu')
        ->assertSee('Live Print Preview');
});

test('admin dapat merender layar interaktif cetak kartu meja dengan switch opsi CI4', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.cetak.kartu_meja'))
        ->assertOk()
        ->assertSee('Cetak Kartu Meja')
        ->assertSee('Tampilkan QR Code')
        ->assertSee('Tampilkan Foto Profil')
        ->assertSee('Tampilkan Username &amp; Password', false)
        ->assertSee('Live Print Preview');
});

test('admin dapat merender layar interaktif daftar hadir peserta', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.cetak.absen_peserta'))
        ->assertOk()
        ->assertSee('Cetak Daftar Hadir')
        ->assertSee('By Ruang')
        ->assertSee('By Kelas')
        ->assertSee('absen-filter-root')
        ->assertSee('Live Print Preview');
});

test('admin dapat merender layar interaktif berita acara pelaksanaan', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.cetak.berita_acara'))
        ->assertOk()
        ->assertSee('Cetak Berita Acara')
        ->assertSee('Live Print Preview');
});

test('admin dapat merender layar pakta integritas', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.cetak.pakta_integritas'))
        ->assertOk()
        ->assertSee('Cetak Pakta Integritas')
        ->assertSee('PAKTA INTEGRITAS')
        ->assertSee('Live Print Preview');
});

test('admin dapat merender layar data nominasi peserta ujian', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.cetak.peserta_ujian', ['mode' => '1']))
        ->assertOk()
        ->assertSee('Cetak Data Peserta Ujian')
        ->assertSee('By Ruang')
        ->assertSee('By Kelas');
});

test('admin dapat merender layar kartu pengawas ruang', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.cetak.kartu_pengawas'))
        ->assertOk()
        ->assertSee('Cetak Kartu Pengawas')
        ->assertSee('Muat Seluruh Guru &amp; Pengawas', false);
});

test('admin dapat merender layar jadwal pengawas', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.cetak.pengawas'))
        ->assertOk()
        ->assertSee('Cetak Jadwal Pengawas')
        ->assertSee('Live Print Preview');
});

test('endpoint ajax siswa_data mengembalikan data terstruktur untuk kartu peserta dan kartu meja', function () {
    $response = $this->actingAs($this->admin)
        ->getJson(route('cbt.admin.cetak.siswa_data', ['kelas_id' => $this->classroom->id]));

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.siswa.0.nama', 'BUDI SANTOSO')
        ->assertJsonPath('data.siswa.0.nomor_peserta', 'U01-001')
        ->assertJsonPath('data.siswa.0.nama_kelas', 'X RPL 1')
        ->assertJsonPath('data.siswa.0.ruang_kelas', 'Lab Komputer 1')
        ->assertJsonPath('data.siswa.0.nomor_meja', '01');
});

test('endpoint ajax absen_data mengembalikan rekap presensi dan pengawas', function () {
    $response = $this->actingAs($this->admin)
        ->getJson(route('cbt.admin.cetak.absen_data', [
            'schedule_id' => $this->schedule->id,
            'room_id' => $this->room->id,
            'session_id' => $this->session->id,
        ]));

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.schedule.title', 'Ujian Akhir Semester Matematika')
        ->assertJsonPath('data.room', 'Lab Komputer 1')
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.students.0.nama', 'BUDI SANTOSO');
});

test('endpoint ajax absen_data mendukung filter berdasarkan kelas_id', function () {
    $response = $this->actingAs($this->admin)
        ->getJson(route('cbt.admin.cetak.absen_data', [
            'schedule_id' => $this->schedule->id,
            'kelas_id' => $this->classroom->id,
        ]));

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.classroom', 'X RPL 1')
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.students.0.nama', 'BUDI SANTOSO');
});

test('endpoint ajax berita_data mengembalikan statistik kehadiran dan proktor', function () {
    $response = $this->actingAs($this->admin)
        ->getJson(route('cbt.admin.cetak.berita_data', [
            'schedule_id' => $this->schedule->id,
            'room_id' => $this->room->id,
            'session_id' => $this->session->id,
        ]));

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total_registered', 1)
        ->assertJsonPath('data.total_present', 1)
        ->assertJsonPath('data.total_absent', 0)
        ->assertJsonPath('data.proctor_name', 'Ahmad Proktor, S.Kom.');
});

test('endpoint ajax save_kop menyimpan preferensi kop di sesi', function () {
    $response = $this->actingAs($this->admin)
        ->postJson(route('cbt.admin.cetak.save_kop'), [
            'type' => 'kartu',
            'header_1' => 'KARTU UJIAN KHUSUS',
            'header_2' => 'SUMATIF 2026',
            'header_3' => 'TAHUN PELAJARAN 2025/2026',
            'header_4' => 'SMK Negeri 1 Contoh',
            'tanggal' => '15 Desember 2026',
        ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.header_1', 'KARTU UJIAN KHUSUS');

    $this->assertEquals('KARTU UJIAN KHUSUS', session('cbt_kop_kartu.header_1'));
});
