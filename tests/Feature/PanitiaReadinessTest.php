<?php

use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Zona kesiapan hari-H (khusus panitia)
|--------------------------------------------------------------------------
| Panel "Kesiapan Hari-H" memeriksa empat syarat minimum per jadwal:
|   1. bank soal berisi butir,
|   2. ruang & sesi sudah dibagi (ada alokasi pengawas),
|   3. pengawas sudah tertugaskan pada alokasi itu,
|   4. token tersedia bila jadwal mewajibkannya.
|
| Test ini menjaga agar panel benar-benar membedakan jadwal siap dari yang
| belum, dan agar panel tidak bocor ke peran yang bukan pemilik kesiapan ujian.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->panitia = readinessUser('panitia', 'Panitia Kesiapan');
    $this->admin = readinessUser('admin', 'Admin Kesiapan');
    $this->guru = readinessUser('guru', 'Guru Kesiapan');
    $this->pengawas = readinessUser('pengawas', 'Pengawas Kesiapan');

    $this->teacher = Teacher::create([
        'user_id' => $this->pengawas->id,
        'nip' => 'NIP-READY',
        'name' => $this->pengawas->name,
    ]);

    $bankSiap = QuestionBank::create([
        'code' => 'READY-1',
        'name' => 'Bank Siap',
        'is_active' => true,
    ]);
    Question::create([
        'question_bank_id' => $bankSiap->id,
        'question_type' => 'pg',
        'content' => '<p>Butir kesiapan</p>',
        'options' => ['A' => 'Benar', 'B' => 'Salah'],
        'answer_key' => 'A',
        'weight' => 1.0,
        'order_num' => 1,
    ]);

    $bankKosong = QuestionBank::create([
        'code' => 'READY-2',
        'name' => 'Bank Kosong',
        'is_active' => true,
    ]);

    $this->jadwalSiap = ExamSchedule::create([
        'question_bank_id' => $bankSiap->id,
        'title' => 'Ujian Siap Jalan',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'require_token' => true,
        'token' => 'READY1',
        'status' => 'active',
    ]);
    $this->jadwalBelum = ExamSchedule::create([
        'question_bank_id' => $bankKosong->id,
        'title' => 'Ujian Belum Lengkap',
        'start_time' => Carbon::now()->subMinutes(5),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'require_token' => true,
        'token' => null,
        'status' => 'draft',
    ]);

    $ruang = ExamRoom::create(['code' => 'R-READY', 'name' => 'Lab Kesiapan', 'capacity' => 20]);
    $sesi = ExamSession::create([
        'code' => 'S-READY',
        'name' => 'Sesi Kesiapan',
        'start_time' => '07:00:00',
        'end_time' => '09:00:00',
    ]);
    ExamProctorAllocation::create([
        'exam_schedule_id' => $this->jadwalSiap->id,
        'exam_room_id' => $ruang->id,
        'exam_session_id' => $sesi->id,
        'teacher_id' => $this->teacher->id,
    ]);
});

test('panitia melihat panel kesiapan dengan status per syarat', function () {
    $html = $this->actingAs($this->panitia)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Kesiapan Hari-H')
        ->and($html)->toContain('Ujian Siap Jalan')
        ->and($html)->toContain('Ujian Belum Lengkap')
        // Ringkasan dua jadwal: satu siap, satu perlu tindakan.
        ->and($html)->toContain('2 jadwal terdekat')
        ->and($html)->toContain('1 siap')
        ->and($html)->toContain('1 perlu tindakan')
        // Syarat jadwal siap terbaca sebagai terpenuhi.
        ->and($html)->toContain('1 butir')
        ->and($html)->toContain('Dibagi')
        ->and($html)->toContain('READY1')
        // Jadwal yang belum lengkap menampilkan kekurangan, bukan angka 0.
        ->and($html)->toContain('Kosong')
        ->and($html)->toContain('Perlu tindakan')
        // Timeline sesi & okupansi ruang (§7.4) dari alokasi hari ini.
        ->and($html)->toContain('Timeline Sesi Hari Ini')
        ->and($html)->toContain('Ujian Siap Jalan')
        ->and($html)->toContain('Sesi Kesiapan')
        ->and($html)->toContain('Okupansi Ruang')
        ->and($html)->toContain('Lab Kesiapan')
        ->and($html)->toContain('Aksi Cetak');
});

test('panel kesiapan tidak dirender untuk peran selain panitia', function () {
    foreach ([$this->admin, $this->guru, $this->pengawas] as $user) {
        $html = $this->actingAs($user)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

        expect($html)->not->toContain('Kesiapan Hari-H')
            ->and($html)->not->toContain('Timeline Sesi Hari Ini')
            ->and($html)->not->toContain('Okupansi Ruang')
            ->and($html)->not->toContain('Aksi Cetak');
    }
});

test('jadwal tanpa soal dan tanpa pembagian ditandai belum siap', function () {
    // Kosongkan syarat milik jadwal yang tadinya siap: butir soal dihapus dan
    // alokasi pengawas dicabut. Kedua jadwal kini harus masuk "perlu tindakan".
    Question::where('question_bank_id', $this->jadwalSiap->question_bank_id)->delete();
    $this->jadwalSiap->proctorAllocations()->delete();

    $html = $this->actingAs($this->panitia)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Ujian Belum Lengkap')
        ->and($html)->toContain('0 siap')
        ->and($html)->toContain('2 perlu tindakan');
});

// ── helpers ───────────────────────────────────────────────────────────────────

function readinessUser(string $role, string $name): User
{
    static $n = 0;
    $n++;

    return User::create([
        'name' => $name,
        'username' => 'ready-'.$role.'-'.$n,
        'email' => 'ready-'.$role.'-'.$n.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}
