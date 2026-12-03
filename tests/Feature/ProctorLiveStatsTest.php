<?php

use App\Actions\Exam\MulaiUjianAction;
use App\Actions\Exam\SelesaiUjianAction;
use App\Models\Classroom;
use App\Models\ExamAttempt;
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
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/**
 * Sisa port Cbtstatus CI4 yang belum pernah dipindah: getLiveStats (agregat ringan per
 * jadwal + ETag) dan resetTimer. Dua hal yang dijaga di sini: polling tidak boleh
 * membocorkan token jadwal, dan reset waktu tidak boleh dilakukan pengawas biasa.
 */
beforeEach(function () {
    $this->hari = Carbon::today()->toDateString();

    $this->kelas = Classroom::create([
        'level' => 11,
        'name' => 'XI IPA 1',
        'major' => 'IPA',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'LVS-BANK',
        'name' => 'Bank Laporan Langsung',
        'is_active' => true,
    ]);

    $this->question = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => 'Siapa penulis Bumi Manusia?',
        'options' => ['A' => 'Pramoedya', 'B' => 'Mochtar'],
        'answer_key' => 'A',
    ]);

    $this->jadwal = liveSchedule('Jadwal Hari Ini', 'LVTOKEN1');
    $this->jadwalLain = liveSchedule('Jadwal Kemarin', 'LVTOKEN2', Carbon::today()->subDay()->addHours(9));

    $this->ruang = ExamRoom::create(['code' => 'R-L1', 'name' => 'Lab Langsung', 'capacity' => 10]);
    $this->sesi = ExamSession::create([
        'code' => 'S-L1',
        'name' => 'Sesi Langsung',
        'start_time' => '07:30:00',
        'end_time' => '09:30:00',
    ]);

    $this->admin = liveUser('lv_admin', 'admin', 'Admin Laporan');
    $this->panitia = liveUser('lv_panitia', 'panitia', 'Panitia Laporan');
    $this->pengawas = liveUser('lv_pengawas', 'pengawas', 'Pengawas Laporan');
    $this->guru = liveUser('lv_guru', 'guru', 'Guru Laporan');

    $this->ruangLain = ExamRoom::create(['code' => 'R-L2', 'name' => 'Lab Lain', 'capacity' => 10]);
    liveAssign($this->pengawas, $this->ruang, $this->sesi);

    config(['cbt.security.violation_dedupe_seconds' => 0]);
});

// ── live stats ────────────────────────────────────────────────────────────────

test('tamu dan siswa ditolak pada laporan langsung', function () {
    $this->getJson(route('cbt.proctor.live_stats'))->assertUnauthorized();

    $siswa = liveUser('lv_siswa', 'siswa', 'Siswa');
    $this->actingAs($siswa)->getJson(route('cbt.proctor.live_stats'))->assertForbidden();
});

test('agregat per jadwal dihitung dari attempts dan master alokasi', function () {
    $sudah = collect(['Andi', 'Bima', 'Citra'])->map(fn (string $n) => liveSeat($n));
    $belum = collect(['Dewi', 'Eko'])->map(fn (string $n) => liveSeat($n));

    foreach ($sudah as $i => $student) {
        $attempt = (new MulaiUjianAction)->execute($this->jadwal, $student, 'LVTOKEN1');
        if ($i === 0) {
            (new SelesaiUjianAction(app(ScoringService::class)))->execute($attempt);
        }
    }

    $this->jadwal->fresh()->update(['status' => 'active']);
    $blocked = ExamAttempt::where('exam_schedule_id', $this->jadwal->id)->where('student_id', $sudah[2]->id)->first();
    $blocked->update(['status' => 'blocked']);

    $baris = $this->actingAs($this->admin)
        ->getJson(route('cbt.proctor.live_stats', ['tanggal' => $this->hari]))
        ->assertOk()
        ->assertHeader('ETag')
        ->json('jadwal');

    $hariIni = collect($baris)->firstWhere('schedule_id', $this->jadwal->id);
    $kemarin = collect($baris)->firstWhere('schedule_id', $this->jadwalLain->id);

    expect($hariIni)->not->toBeNull()
        ->and($kemarin)->toBeNull('jadwal di tanggal lain tidak boleh ikut hari ini')
        ->and($hariIni['terdaftar'])->toBe(5)
        ->and($hariIni['total'])->toBe(3)
        ->and($hariIni['sedang'])->toBe(1)
        ->and($hariIni['selesai'])->toBe(1)
        ->and($hariIni['diblokir'])->toBe(1)
        ->and($hariIni['belum'])->toBe(2)
        ->and($hariIni['pct_selesai'])->toBe(20)
        ->and($hariIni['expired'])->toBeFalse()
        ->and($hariIni['sisa_waktu_terlama_detik'])->toBeGreaterThanOrEqual(0);
});

test('laporan langsung tidak pernah memuat token jadwal', function () {
    $this->actingAs($this->admin)
        ->getJson(route('cbt.proctor.live_stats', ['tanggal' => $this->hari]))
        ->assertOk()
        ->assertJsonMissingPath('jadwal.0.token')
        ->assertDontSee('LVTOKEN1');
});

test('polling kedua tanpa perubahan dibalas 304 kosong', function () {
    $respons = $this->actingAs($this->admin)
        ->getJson(route('cbt.proctor.live_stats', ['tanggal' => $this->hari]));

    $etag = $respons->headers->get('ETag');
    expect($etag)->not->toBeNull();

    $this->actingAs($this->admin)
        ->withHeaders(['If-None-Match' => $etag])
        ->getJson(route('cbt.proctor.live_stats', ['tanggal' => $this->hari]))
        ->assertNoContent(304);

    // Angka berubah → ETag berubah → klien kembali menerima payload penuh.
    liveSeat('Fira');

    $baru = $this->actingAs($this->admin)
        ->withHeaders(['If-None-Match' => $etag])
        ->getJson(route('cbt.proctor.live_stats', ['tanggal' => $this->hari]))
        ->assertOk();

    expect($baru->headers->get('ETag'))->not->toBe($etag)
        ->and($baru->json('jadwal.0.terdaftar'))->toBe(1);
});

test('pengawas hanya melihat jadwal dan kursinya sendiri', function () {
    liveSeat('Gita');                                   // ruang penugasan pengawas
    $liar = liveSeat('Hana', $this->ruangLain);          // di luar penugasan
    (new MulaiUjianAction)->execute($this->jadwal, $liar, 'LVTOKEN1');

    $baris = $this->actingAs($this->pengawas)
        ->getJson(route('cbt.proctor.live_stats', ['tanggal' => $this->hari]))
        ->assertOk()
        ->json('jadwal');

    expect($baris)->toHaveCount(1)
        ->and($baris[0]['schedule_id'])->toBe($this->jadwal->id)
        ->and($baris[0]['terdaftar'])->toBe(1)
        ->and($baris[0]['belum'])->toBe(1)
        ->and($baris[0]['total'])->toBe(0);
});

test('tanggal laporan wajib berpola yyyy-mm-dd', function () {
    $this->actingAs($this->admin)
        ->getJson(route('cbt.proctor.live_stats', ['tanggal' => '29-10-2026']))
        ->assertStatus(422)
        ->assertJsonPath('message', 'Tanggal wajib berpola yyyy-mm-dd.');
});

// ── reset timer ───────────────────────────────────────────────────────────────

test('reset waktu dimulai ulang dari sekarang tanpa menghapus jawaban', function () {
    $student = liveSeat('Ina');
    $attempt = (new MulaiUjianAction)->execute($this->jadwal, $student, 'LVTOKEN1');
    $attempt->update(['started_at' => Carbon::now()->subMinutes(50), 'extra_time_minutes' => 20]);

    $this->actingAs($this->panitia)
        ->postJson(route('cbt.proctor.reset_timer', $attempt->id), ['reason' => 'Ujian server mati 40 menit.'])
        ->assertOk()
        ->assertJsonPath('data.attempt_id', $attempt->id);

    $attempt->refresh();

    expect($attempt->started_at->diffInMinutes(now()))->toBeLessThan(1)
        ->and($attempt->extra_time_minutes)->toBe(0)
        ->and($attempt->status)->toBe('in_progress')
        ->and($attempt->getRemainingSeconds())->toBeBetween(3540, 3600)
        ->and($attempt->answers()->count())->toBe(0);

    $this->assertDatabaseHas('exam_proctor_actions', [
        'exam_attempt_id' => $attempt->id,
        'action_type' => 'reset_timer',
        'reason' => 'Ujian server mati 40 menit.',
    ]);
});

test('reset waktu khusus admin dan panitia', function () {
    $attempt = (new MulaiUjianAction)->execute($this->jadwal, liveSeat('Joko'), 'LVTOKEN1');

    $this->actingAs($this->pengawas)
        ->postJson(route('cbt.proctor.reset_timer', $attempt->id), ['reason' => 'tolong'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Hanya admin atau panitia yang dapat mereset waktu pengerjaan.');

    $this->actingAs($this->guru)
        ->postJson(route('cbt.proctor.reset_timer', $attempt->id), ['reason' => 'tolong'])
        ->assertForbidden();

    $expectMulai = $attempt->fresh()->started_at->getTimestamp();

    $this->actingAs($this->admin)
        ->postJson(route('cbt.proctor.reset_timer', $attempt->id))
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');

    expect($attempt->fresh()->started_at->getTimestamp())->toBe($expectMulai);
});

test('reset waktu menolak attempt selesai, terkunci, dan milik penugasan lain', function () {
    $selesai = (new MulaiUjianAction)->execute($this->jadwal, liveSeat('Kiki'), 'LVTOKEN1');
    $selesai->update(['status' => 'completed', 'completed_at' => Carbon::now()]);

    $terkunci = (new MulaiUjianAction)->execute($this->jadwal, liveSeat('Lala'), 'LVTOKEN1');
    $terkunci->update(['status' => 'blocked']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.proctor.reset_timer', $selesai->id), ['reason' => 'salah'])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Ujian sudah selesai. Gunakan Ulang Ujian jika peserta perlu mengerjakan kembali.');

    $this->actingAs($this->admin)
        ->postJson(route('cbt.proctor.reset_timer', $terkunci->id), ['reason' => 'salah'])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Sesi terkunci. Buka kunci peserta lebih dulu sebelum mereset waktu.');

    // Panitia tetap terikat lingkup? Admin bebas; pengawas dibatasi penugasan ruang+sesi.
    $luar = (new MulaiUjianAction)->execute(
        $this->jadwal,
        liveSeat('Mima', $this->ruangLain),
        'LVTOKEN1'
    );

    $this->actingAs($this->pengawas)
        ->postJson(route('cbt.proctor.reset_timer', $luar->id), ['reason' => 'nyoba'])
        ->assertForbidden();
});

test('reset violations hanya terjadi bila diminta', function () {
    $attempt = (new MulaiUjianAction)->execute($this->jadwal, liveSeat('Nina'), 'LVTOKEN1');
    $attempt->update(['violations_count' => 4, 'violations_ringan' => 2, 'violations_sedang' => 1, 'violations_berat' => 1]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.proctor.reset_timer', $attempt->id), ['reason' => 'perbaikan timer'])
        ->assertOk();

    $attempt->refresh();
    expect($attempt->violations_count)->toBe(4)->and($attempt->violations_berat)->toBe(1);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.proctor.reset_timer', $attempt->id), [
            'reason' => 'peserta diminta memulihkan layar',
            'reset_violations' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.violations.total', 0);

    $attempt->refresh();
    expect($attempt->violations_count)->toBe(0)
        ->and($attempt->violations_ringan)->toBe(0)
        ->and($attempt->violations_sedang)->toBe(0)
        ->and($attempt->violations_berat)->toBe(0);
});

// ── helpers ───────────────────────────────────────────────────────────────────

function liveUser(string $username, string $role, string $name): User
{
    return User::create([
        'name' => $name,
        'username' => $username,
        'email' => "{$username}@sekolah.sch.id",
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function liveSchedule(string $title, string $token, ?Carbon $mulai = null): ExamSchedule
{
    // Attempt hanya bisa dibuat saat jendela ujian terbuka, tetapi jadwalnya harus tetap
    // jatuh pada tanggal yang sama dengan "hari ini" — sejam lalu bisa menyeret ke kemarin
    // kalau datangnya tepat lewat tengah malam.
    if ($mulai === null) {
        $mulai = Carbon::now()->subHour();

        if ($mulai->lt(Carbon::today())) {
            $mulai = Carbon::today();
        }
    }

    return ExamSchedule::create([
        'question_bank_id' => test()->bank->id,
        'title' => $title,
        'start_time' => $mulai,
        'end_time' => $mulai->copy()->addHours(2),
        'duration_minutes' => 60,
        'token' => $token,
        'status' => 'active',
    ]);
}

function liveAssign(User $user, ExamRoom $room, ExamSession $session): void
{
    $teacher = Teacher::firstOrCreate(
        ['user_id' => $user->id],
        ['nip' => '1988'.Str::random(12), 'name' => $user->name]
    );

    ExamProctorAllocation::create([
        'exam_schedule_id' => test()->jadwal->id,
        'exam_room_id' => $room->id,
        'exam_session_id' => $session->id,
        'teacher_id' => $teacher->id,
    ]);
}

/**
 * Kursi ujian dibuat lewat alokasi ruang+sesi dan kelasnya didaftarkan sebagai lingkup
 * bank soal — dua sumber yang dipakai LiveExamStatsService untuk angka "terdaftar".
 */
function liveSeat(string $name, ?ExamRoom $room = null): Student
{
    $test = test();

    $student = Student::create([
        'nis' => 'NIS-'.Str::random(5),
        'participant_number' => 'PES-'.Str::random(5),
        'name' => $name,
        'classroom_id' => $test->kelas->id,
    ]);

    $test->bank->update([
        'classrooms_scope' => collect($test->bank->classrooms_scope ?? [])
            ->push($test->kelas->id)->unique()->values()->all(),
    ]);

    StudentExamAllocation::create([
        'student_id' => $student->id,
        'exam_room_id' => ($room ?? $test->ruang)->id,
        'exam_session_id' => $test->sesi->id,
        'seat_number' => 1,
    ]);

    return $student;
}
