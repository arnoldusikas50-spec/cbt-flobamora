<?php

use App\Models\AppSetting;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adminUser = User::create([
        'name' => 'Admin Dokumen',
        'username' => 'admindok',
        'email' => 'dok@sekolah.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'admin',
        'is_active' => true,
    ]);
    $this->actingAs($this->adminUser);

    AppSetting::instance()->update([
        'school_name' => 'SMA Harapan Bangsa',
        'npsn' => '1234567',
        'address' => 'Jl. Merdeka 1',
        'city' => 'Amfoang Timur',
        'proctor_name' => 'Randy Pratama, S.Kom',
        'proctor_nip' => '198810052015041001',
        'headmaster_name' => 'Eni Adriana, S.Pd',
        'headmaster_nip' => '197904082008012028',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-DOC-01',
        'name' => 'Bahasa Indonesia',
        'is_active' => true,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Asesmen Akhir Semester',
        'start_time' => Carbon::now()->subMinutes(30),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 90,
        'status' => 'active',
    ]);

    $this->student1 = Student::create([
        'nis' => '4001',
        'participant_number' => 'PESERTA-A-01',
        'name' => 'DEWI SARTIKA',
    ]);

    $this->student2 = Student::create([
        'nis' => '4002',
        'participant_number' => 'PESERTA-A-02',
        'name' => 'EKO PRASETYO',
    ]);

    // Student 1 has started
    ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student1->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'allocated_duration_minutes' => 90,
        'status' => 'in_progress',
    ]);
});

test('prints Kartu Peserta Ujian correctly (FR-OP-03)', function () {
    $response = $this->get(route('cbt.documents.kartu_peserta', [
        'student_ids' => [$this->student1->id, $this->student2->id],
        'school_name' => 'SMA Merdeka Belajar',
    ]));

    $response->assertStatus(200)
        ->assertSee('KARTU PESERTA UJIAN')
        ->assertSee('SMA Harapan Bangsa')
        ->assertSee('NPSN 1234567')
        // Nama sekolah dari Pengaturan Aplikasi: tidak bisa ditimpa lewat URL cetak.
        ->assertDontSee('SMA Merdeka Belajar')
        ->assertSee('DEWI SARTIKA')
        ->assertSee('PESERTA-A-01')
        ->assertSee('EKO PRASETYO');
});

test('prints Daftar Hadir Peserta Ujian correctly (FR-OP-03)', function () {
    $response = $this->get(route('cbt.documents.daftar_hadir', ['scheduleId' => $this->schedule->id]));

    $response->assertStatus(200)
        ->assertSee('DAFTAR HADIR PESERTA UJIAN')
        ->assertSee('Asesmen Akhir Semester')
        ->assertSee('SMA Harapan Bangsa')
        ->assertSee('Jl. Merdeka 1')
        ->assertSee('DEWI SARTIKA')
        ->assertSee('PESERTA-A-01')
        ->assertSee('Hadir (Mengerjakan)')
        // Tanpa penugasan pengawas, kolom tanda tangan terisi proktor dari Pengaturan Aplikasi.
        ->assertSee('Randy Pratama, S.Kom')
        ->assertSee('Amfoang Timur');
});

test('prints Berita Acara Pelaksanaan Ujian correctly (FR-OP-03)', function () {
    $response = $this->get(route('cbt.documents.berita_acara', [
        'scheduleId' => $this->schedule->id,
        'proctor_name' => 'Drs. Supriyadi, M.Pd.',
        'supervisor_nip' => '197501012000031001',
        'notes' => 'Seluruh peserta hadir dan tertib.',
    ]));

    $response->assertStatus(200)
        ->assertSee('BERITA ACARA PELAKSANAAN UJIAN')
        ->assertSee('Asesmen Akhir Semester')
        ->assertSee('SMA Harapan Bangsa')
        ->assertSee('Drs. Supriyadi, M.Pd.')
        ->assertSee('197501012000031001')
        ->assertSee('Seluruh peserta hadir dan tertib.')
        // Kepala Sekolah dibaca dari pengaturan, bukan dibiarkan kosong.
        ->assertSee('Eni Adriana, S.Pd')
        ->assertSee('1 Orang'); // 1 present
});

test('format pdf mengunduh Kartu Peserta sebagai berkas PDF (Dompdf)', function () {
    $response = $this->get(route('cbt.documents.kartu_peserta', [
        'student_ids' => [$this->student1->id],
        'format' => 'pdf',
    ]));

    $response->assertStatus(200)
        ->assertHeader('content-type', 'application/pdf');

    expect($response->getContent())->toStartWith('%PDF');
});

test('format pdf mengunduh Daftar Hadir sebagai berkas PDF (Dompdf)', function () {
    $response = $this->get(route('cbt.documents.daftar_hadir', [
        'scheduleId' => $this->schedule->id,
        'format' => 'pdf',
    ]));

    $response->assertStatus(200)
        ->assertHeader('content-type', 'application/pdf');

    expect($response->getContent())->toStartWith('%PDF');
});
