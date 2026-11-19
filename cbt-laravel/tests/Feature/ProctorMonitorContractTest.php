<?php

use App\Actions\Exam\CatatPelanggaranAction;
use App\Actions\Exam\MulaiUjianAction;
use App\Actions\Exam\SimpanJawabanAction;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Guard kontrak view<->API monitoring. Bug lama: pengawas.blade.php membaca field
 * (student_nis, violation_count, remaining_minutes, dst) yang tidak pernah dikirim
 * ProctorController, sehingga seluruh kolom tampil kosong tanpa error apa pun.
 */
function monitorViewFields(): array
{
    $blade = file_get_contents(base_path('resources/views/cbt/admin/pengawas.blade.php'));
    preg_match_all('/\bp\.([a-z_]+[a-z])/i', $blade, $m);

    return array_values(array_unique($m[1]));
}

beforeEach(function () {
    $this->bank = QuestionBank::create([
        'code' => 'MON-CONTRACT',
        'name' => 'Bank Kontrak Monitor',
        'is_active' => true,
    ]);

    $this->question = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => 'Ibu kota Indonesia?',
        'options' => ['A' => 'Jakarta', 'B' => 'Bandung'],
        'answer_key' => 'A',
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Kontrak Monitor',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(2),
        'duration_minutes' => 60,
        'token' => 'MONITOR1',
        'status' => 'active',
    ]);

    $this->student = Student::create([
        'nis' => '4411',
        'nisn' => '0091234567',
        'participant_number' => 'PES-4411',
        'name' => 'DINDA PRAMESWARI',
    ]);

    // Pengawas hanya melihat penugasannya, jadi attempt harus punya ruang+sesi yang sama.
    $this->room = ExamRoom::create(['code' => 'R-K1', 'name' => 'Lab Kontrak', 'capacity' => 10]);
    $this->session = ExamSession::create([
        'code' => 'S-K1',
        'name' => 'Sesi Kontrak',
        'start_time' => '07:30:00',
        'end_time' => '09:30:00',
    ]);

    StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'seat_number' => 1,
    ]);

    $this->pengawas = User::create([
        'name' => 'Pengawas Kontrak',
        'username' => 'pgwmonitor',
        'email' => 'pgwmonitor@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'pengawas',
        'is_active' => true,
    ]);

    $teacher = Teacher::create([
        'user_id' => $this->pengawas->id,
        'nip' => '198801012020011001',
        'name' => 'Pengawas Kontrak',
    ]);

    ExamProctorAllocation::create([
        'exam_schedule_id' => $this->schedule->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'teacher_id' => $teacher->id,
    ]);

    $this->actingAs($this->pengawas);

    $this->mulai = new MulaiUjianAction;
    $this->attempt = $this->mulai->execute(
        $this->schedule,
        $this->student,
        'MONITOR1',
        'fingerprint-monitor',
        '203.0.113.9',
        'Mozilla/5.0 (Windows NT 10.0) Chrome/128'
    );
});

test('setiap field yang dibaca view tersedia di payload monitor', function () {
    (new SimpanJawabanAction(app(ScoringService::class)))
        ->execute($this->attempt, $this->question->id, 'B', true);
    (new CatatPelanggaranAction)->execute($this->attempt, 'fullscreen_exit');

    $participant = $this->getJson(route('cbt.proctor.monitor', ['scheduleId' => $this->schedule->id]))
        ->assertOk()
        ->json('participants.0');

    expect($participant)->toBeArray();

    $missing = array_values(array_diff(monitorViewFields(), array_keys($participant)));
    expect($missing)->toBe([], 'Field monitor dibaca view tapi tidak dikirim API: '.implode(', ', $missing));
});

test('payload monitor memuat identitas, waktu, ragu, pelanggaran dan perangkat', function () {
    (new SimpanJawabanAction(app(ScoringService::class)))
        ->execute($this->attempt, $this->question->id, 'B', true);
    (new CatatPelanggaranAction)->execute($this->attempt, 'tab_switch');

    $p = $this->getJson(route('cbt.proctor.monitor', ['scheduleId' => $this->schedule->id]))
        ->json('participants.0');

    expect($p['nis'])->toBe('4411')
        ->and($p['participant_number'])->toBe('PES-4411')
        ->and($p['student_name'])->toBe('DINDA PRAMESWARI')
        ->and($p['status'])->toBe('in_progress')
        ->and($p['doubtful_count'])->toBe(1)
        ->and($p['violations_count'])->toBe(1)
        ->and($p['ip_address'])->toBe('203.0.113.9')
        ->and($p['user_agent'])->toContain('Chrome')
        ->and($p['remaining_minutes'])->toBeGreaterThan(0)
        ->and((int) $p['remaining_minutes'])->toBe((int) ceil($p['remaining_seconds'] / 60));
});

test('status peserta terkunci memakai nilai blocked yang dikenali view', function () {
    // Kunci otomatis hanya berlaku bila jadwal mengaktifkannya (CI4 tidak punya auto-block).
    $this->schedule->update(['auto_block_violations' => true]);
    config(['cbt.security.violation_dedupe_seconds' => 0]);

    for ($i = 0; $i < 5; $i++) {
        (new CatatPelanggaranAction)->execute($this->attempt->fresh(), 'fullscreen_exit');
    }

    $response = $this->getJson(route('cbt.proctor.monitor', ['scheduleId' => $this->schedule->id]));

    expect($response->json('participants.0.status'))->toBe('blocked')
        ->and($response->json('summary.blocked'))->toBe(1);
});

test('sisa menit kosong untuk peserta yang sudah selesai', function () {
    $this->attempt->update(['status' => 'completed', 'completed_at' => Carbon::now()]);

    $p = $this->getJson(route('cbt.proctor.monitor', ['scheduleId' => $this->schedule->id]))
        ->json('participants.0');

    expect($p['remaining_minutes'])->toBeNull()
        ->and($p['remaining_seconds'])->toBe(0);
});

test('aksi pengawas menerima payload persis seperti yang dikirim view', function () {
    // reset-login: view mengirim { reason: <teks prompt> }
    $this->postJson("/cbt/proctor/attempts/{$this->attempt->id}/reset-login", [
        'reason' => 'Peserta ganti perangkat / gagal login',
    ])->assertOk()->assertJson(['success' => true]);

    // add-time: view mengirim { minutes: <int>, reason: ... }
    $this->postJson("/cbt/proctor/attempts/{$this->attempt->id}/add-time", [
        'minutes' => 15,
        'reason' => 'Kompensasi pengawas',
    ])->assertOk()->assertJson(['success' => true]);

    expect($this->attempt->fresh()->extra_time_minutes)->toBe(15);
});

test('action tanpa alasan wajib ditolak dengan validasi, bukan sukses semu', function () {
    $this->postJson("/cbt/proctor/attempts/{$this->attempt->id}/reset-login", [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');

    $this->postJson("/cbt/proctor/attempts/{$this->attempt->id}/add-time", [
        'extra_minutes' => 15,
        'reason' => 'x',
    ])->assertStatus(422)->assertJsonValidationErrors('minutes');
});

test('halaman pengawas menampilkan judul jadwal bukan nilai kosong', function () {
    $this->get(route('cbt.admin.pengawas', ['schedule_id' => $this->schedule->id]))
        ->assertOk()
        ->assertSee('Daftar Status Peserta — '.$this->schedule->title, false)
        ->assertSee('<option value="'.$this->schedule->id.'" selected>', false)
        ->assertSee('Kontrak Monitor');
});

test('setiap baris ringkasan live yang dibaca view tersedia di payload live-stats', function () {
    $blade = file_get_contents(base_path('resources/views/cbt/admin/pengawas.blade.php'));
    preg_match_all('/\bj\.([a-z_]+[a-z])/i', $blade, $m);
    $dibaca = array_values(array_unique($m[1]));
    expect($dibaca)->not->toBeEmpty('Tabel live-stats tidak lagi membaca field j.* — periksa guard ini.');

    // Tanggal diambil dari jadwal itu sendiri: mulai ujian 10 menit lalu bisa jatuh ke
    // hari sebelumnya ketika suite dijalankan tepat lewat tengah malam (app.timezone=UTC).
    $baris = $this->getJson(route('cbt.proctor.live_stats', ['tanggal' => $this->schedule->start_time->toDateString()]))
        ->assertOk()
        ->json('jadwal.0');

    expect($baris)->toBeArray();

    $missing = array_values(array_diff($dibaca, array_keys($baris)));
    expect($missing)->toBe([], 'Field live-stats dibaca view tapi tidak dikirim API: '.implode(', ', $missing));
});

test('reset waktu hanya memakai payload yang benar-benar dikirim modal', function () {
    $panitia = User::create([
        'name' => 'Panitia Kontrak',
        'username' => 'pntkontrak',
        'email' => 'pntkontrak@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'panitia',
        'is_active' => true,
    ]);

    $this->actingAs($panitia)
        ->postJson(route('cbt.proctor.reset_timer', $this->attempt->id), [
            'reason' => 'Server ruang lab mati 20 menit.',
            'reset_violations' => true,
        ])
        ->assertOk()
        ->assertJsonStructure(['data' => ['violations' => ['ringan', 'sedang', 'berat', 'total']]]);

    $this->attempt->refresh();

    expect($this->attempt->violations_count)->toBe(0)
        ->and($this->attempt->violations_sedang)->toBe(0);
});
