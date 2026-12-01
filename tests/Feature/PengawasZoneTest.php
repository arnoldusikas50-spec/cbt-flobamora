<?php

use App\Models\ExamAttempt;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Zona pengawasan (khusus pengawas)
|--------------------------------------------------------------------------
| Panel ini meringkas jadwal yang ditugaskan lewat ProctorScope. Angka
| "terdaftar / berjalan / belum mulai" harus dihitung pada pasangan ruang+sesi
| penugasan saja — peserta di ruang lain pada jadwal yang sama tidak boleh ikut.
|
| Batas yang sama dipakai halaman monitoring, jadi dashboard tidak boleh
| menampilkan angka yang lebih besar daripada yang bisa dipantau pengawas.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->pengawas = zoneUser('pengawas', 'Pengawas Zona');
    $this->admin = zoneUser('admin', 'Admin Zona');
    $this->guru = zoneUser('guru', 'Guru Zona');
    $this->panitia = zoneUser('panitia', 'Panitia Zona');

    $this->teacher = Teacher::create([
        'user_id' => $this->pengawas->id,
        'nip' => 'NIP-ZONA',
        'name' => $this->pengawas->name,
    ]);

    $bank = QuestionBank::create([
        'code' => 'ZONA-1',
        'name' => 'Bank Zona',
        'is_active' => true,
    ]);

    $this->jadwal = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ujian Lab Satu',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'token' => 'ZONA1',
        'status' => 'active',
    ]);

    $this->ruangSatu = ExamRoom::create(['code' => 'ZR1', 'name' => 'Lab Zona Satu', 'capacity' => 20]);
    $this->ruangDua = ExamRoom::create(['code' => 'ZR2', 'name' => 'Lab Zona Dua', 'capacity' => 20]);
    $this->sesiSatu = ExamSession::create(['code' => 'ZS1', 'name' => 'Sesi Zona Satu', 'start_time' => '07:00:00', 'end_time' => '09:00:00']);
    $this->sesiDua = ExamSession::create(['code' => 'ZS2', 'name' => 'Sesi Zona Dua', 'start_time' => '10:00:00', 'end_time' => '12:00:00']);

    // Pengawas hanya memegang (ruang satu, sesi satu).
    ExamProctorAllocation::create([
        'exam_schedule_id' => $this->jadwal->id,
        'exam_room_id' => $this->ruangSatu->id,
        'exam_session_id' => $this->sesiSatu->id,
        'teacher_id' => $this->teacher->id,
    ]);

    // Di dalam penugasan: satu sedang mengerjakan, satu belum mulai.
    zoneSeat('Zaki', $this->jadwal, $this->ruangSatu, $this->sesiSatu, true);
    zoneSeat('Zula', $this->jadwal, $this->ruangSatu, $this->sesiSatu, false);
    // Di luar penugasan: tidak boleh menambah angka dashboard pengawas.
    zoneSeat('Zaki Lain', $this->jadwal, $this->ruangDua, $this->sesiDua, true);
});

test('pengawas melihat ringkasan hanya untuk penugasannya', function () {
    $html = $this->actingAs($this->pengawas)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Zona Pengawasan')
        ->and($html)->toContain('Ujian Lab Satu')
        // Angka sekolah 3 peserta tidak boleh muncul; hanya 2 di ruang+sesi tugas.
        ->and($html)->toContain('1 jadwal dalam penugasan Anda · 2 peserta terdaftar · 1 sedang mengerjakan')
        ->and($html)->toContain('1 ruang/sesi · 2 terdaftar · 1 berjalan · 1 belum mulai')
        ->and($html)->not->toContain('3 peserta terdaftar')
        // Kolom Peserta tabel jadwal juga terskop: 2 attempt ada di jadwal,
        // tetapi hanya 1 yang berada pada pasangan ruang+sesi penugasan.
        ->and($html)->toContain('data-attempts="1"')
        ->and($html)->not->toContain('data-attempts="2"')
        // Konsol Ruang: hanya pasangan ruang+sesi penugasan yang tampil.
        ->and($html)->toContain('Konsol Ruang')
        ->and($html)->toContain('Lab Zona Satu')
        ->and($html)->not->toContain('Lab Zona Dua');
});

test('perhatian hanya memuat attempt berskor pelanggaran dalam penugasan', function () {
    // ZAKI (di dalam penugasan) punya pelanggaran; ZAKI LAIN (di luar) lebih banyak.
    ExamAttempt::where('student_id', Student::where('name', 'ZAKI')->value('id'))
        ->update(['violations_count' => 2]);
    ExamAttempt::where('student_id', Student::where('name', 'ZAKI LAIN')->value('id'))
        ->update(['violations_count' => 5]);

    $html = $this->actingAs($this->pengawas)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Perlu Perhatian')
        ->and($html)->toContain('2 pelanggaran')
        ->and($html)->not->toContain('5 pelanggaran')
        ->and($html)->not->toContain('ZAKI LAIN');
});

test('zona pengawasan tidak dirender untuk peran lain', function () {
    foreach ([$this->admin, $this->guru, $this->panitia] as $user) {
        $html = $this->actingAs($user)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

        expect($html)->not->toContain('Zona Pengawasan')
            ->and($html)->not->toContain('Konsol Ruang')
            ->and($html)->not->toContain('Perlu Perhatian');
    }
});

test('dashboard pengawas tidak kembali ke kueri per jadwal', function () {
    // S4: zona pengawasan diagregasi menjadi tiga kueri total. Tanpa batas ini,
    // refactor berikutnya bisa diam-diam mengembalikan pola N+1 (3 kueri/jadwal).
    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($this->pengawas)->get(route('cbt.admin.dashboard'))->assertOk();

    $jumlah = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Aktual saat ini 32 (zona 3 + konsol ruang 3 + nama ruang/sesi 2 +
    // perhatian 1 di atas baseline 23); regresi ke 3 kueri per jadwal
    // melewati batas ini.
    expect($jumlah)->toBeLessThanOrEqual(36);
});

test('pengawas tanpa penugasan mendapat arahan, bukan angka kosong palsu', function () {
    $kosong = zoneUser('pengawas', 'Pengawas Tanpa Tugas');
    Teacher::create(['user_id' => $kosong->id, 'nip' => 'NIP-ZONA-K', 'name' => $kosong->name]);

    $html = $this->actingAs($kosong)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Zona Pengawasan')
        ->and($html)->toContain('Belum Ada Penugasan Pengawasan')
        ->and($html)->toContain('0 jadwal dalam penugasan Anda');
});

// ── helpers ───────────────────────────────────────────────────────────────────

function zoneUser(string $role, string $name): User
{
    static $n = 0;
    $n++;

    return User::create([
        'name' => $name,
        'username' => 'zona-'.$role.'-'.$n,
        'email' => 'zona-'.$role.'-'.$n.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function zoneSeat(string $name, ExamSchedule $jadwal, ExamRoom $ruang, ExamSession $sesi, bool $mulai): Student
{
    static $n = 0;
    $n++;

    $siswa = Student::create([
        'nis' => 'NIS-ZONA-'.$n,
        'participant_number' => 'PES-ZONA-'.$n,
        'name' => $name,
    ]);

    StudentExamAllocation::create([
        'student_id' => $siswa->id,
        'exam_room_id' => $ruang->id,
        'exam_session_id' => $sesi->id,
        'seat_number' => 1,
    ]);

    if ($mulai) {
        ExamAttempt::create([
            'exam_schedule_id' => $jadwal->id,
            'student_id' => $siswa->id,
            'exam_room_id' => $ruang->id,
            'exam_session_id' => $sesi->id,
            'started_at' => Carbon::now()->subMinutes(5),
            'allocated_duration_minutes' => 60,
            'status' => 'in_progress',
        ]);
    }

    return $siswa;
}
