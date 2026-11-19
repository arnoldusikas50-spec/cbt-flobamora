<?php

/**
 * Laporan harian Telegram (G11, FR-OP-05).
 *
 * Sebelum modul ini command membangun angkanya sendiri sehingga pesan di grup bisa
 * berbeda dari Laporan Harian di layar panitia. Sekarang seluruh bagian kehadiran
 * berasal dari DailyExamReportService::build() yang sama.
 */

use App\Models\AppSetting;
use App\Models\ExamAttempt;
use App\Models\ExamOfficialReport;
use App\Models\ExamResult;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\Subject;
use App\Models\User;
use App\Services\DailyExamReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Zona aplikasi UTC: tanggal selalu dieksplisitkan lewat --date agar
    // perbandingan hari tidak berubah bila test jalan lewat tengah malam.
    $this->hari = Carbon::today()->toDateString();

    AppSetting::instance()->update([
        'telegram_bot_token' => '123456:TEST-TOKEN',
        'telegram_chat_id' => '-100987654',
        'school_name' => 'SMA Harapan Bangsa',
    ]);

    $this->admin = User::create([
        'name' => 'Admin Laporan',
        'username' => 'adminlaptelegram',
        'email' => 'laptelegram@sekolah.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'TGLAP-1',
        'name' => 'Bank Telegram',
        'subject_id' => Subject::create(['code' => 'TGMUL', 'name' => 'Matematika Telegram'])->id,
        'is_active' => true,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Asesmen Harian Telegram',
        'start_time' => Carbon::today()->addHours(8),
        'end_time' => Carbon::today()->addHours(10),
        'duration_minutes' => 90,
        'status' => 'active',
    ]);

    $this->ruang = ExamRoom::create(['code' => 'TGR1', 'name' => 'Lab Telegram', 'capacity' => 20]);
    $this->sesi = ExamSession::create([
        'code' => 'TGS1',
        'name' => 'Sesi Telegram',
        'start_time' => '08:00:00',
        'end_time' => '10:00:00',
    ]);

    $this->amir = tgKursi('Amir Telegram');
    $this->bella = tgKursi('Bella Telegram');
    $this->candra = tgKursi('Candra Telegram');

    Http::preventStrayRequests();
});

test('kehadiran di pesan sama persis dengan laporan harian di layar panitia', function () {
    tgTelegramOK();

    tgBeritaAcara(['expected' => 3, 'present' => 2, 'absent' => 1]);

    $laporan = app(DailyExamReportService::class)->build($this->hari);

    $this->artisan('cbt:laporan-harian-telegram', ['--date' => $this->hari])->assertSuccessful();

    $pesan = tgPesan();

    expect($laporan['total']['total_hadir'])->toBe(2)
        ->and($pesan)->toContain('Laporan Harian CBT')
        ->and($pesan)->toContain('SMA Harapan Bangsa')
        ->and($pesan)->toContain('Sesi ujian: 1 (terisi 1, kosong 0)')
        ->and($pesan)->toContain('Hadir: 2 / 3 (66,7%)')
        ->and($pesan)->toContain('Tidak hadir: 1')
        ->and($pesan)->toContain('Ruang: Lab Telegram')
        ->and($pesan)->toContain('Sesi: Sesi Telegram')
        ->and($pesan)->toContain('Kondisi: Tertib')
        ->and($pesan)->toContain('Matematika Telegram: 2/3 hadir, 1/1 Berita Acara');
});

test('kendala, absen rinci, dan berita acara tanpa isian ikut tergambar', function () {
    tgTelegramOK();

    tgBeritaAcara([
        'expected' => 3,
        'present' => 1,
        'absent' => 2,
        'obstacles' => 'Jaringan putus 10 menit',
        'solutions' => 'Pindah ke hotspot cadangan',
        'absences' => [
            ['student_id' => $this->bella->id, 'name' => 'Bella Telegram', 'class_name' => 'XII-1', 'reason' => 'Sakit'],
            ['student_id' => $this->candra->id, 'name' => 'Candra Telegram', 'class_name' => 'XII-1', 'reason' => 'Alpa'],
        ],
    ]);

    $this->artisan('cbt:laporan-harian-telegram', ['--date' => $this->hari])->assertSuccessful();

    $pesan = tgPesan();

    expect($pesan)->toContain('Kondisi: Perlu perhatian')
        ->and($pesan)->toContain('Lab Telegram / Sesi Telegram (Matematika Telegram): Jaringan putus 10 menit')
        ->and($pesan)->toContain('Solusi: Pindah ke hotspot cadangan')
        ->and($pesan)->toContain('Bella Telegram [XII-1] — Sakit')
        ->and($pesan)->toContain('Candra Telegram [XII-1] — Alpa');
});

test('sesi tanpa berita acara dilaporkan sebagai kosong, bukan nol tanpa keterangan', function () {
    tgTelegramOK();

    $this->artisan('cbt:laporan-harian-telegram', ['--date' => $this->hari])->assertSuccessful();

    $pesan = tgPesan();

    expect($pesan)->toContain('Sesi ujian: 1 (terisi 0, kosong 1)')
        ->and($pesan)->toContain('1 sesi belum memiliki Berita Acara.')
        ->and($pesan)->toContain('Kondisi: Perlu perhatian');
});

test('tanggal tanpa sesi tetap mengirim laporan singkat', function () {
    tgTelegramOK();

    $besok = Carbon::today()->addDay()->toDateString();

    $this->artisan('cbt:laporan-harian-telegram', ['--date' => $besok])->assertSuccessful();

    expect(tgPesan())->toContain('Tidak ada sesi ujian terjadwal pada tanggal ini.')
        ->and(tgPesan())->not->toContain('Kehadiran');
});

test('statistik attempt, rata-rata nilai, dan pelanggaran menyusul di bagian sistem', function () {
    tgTelegramOK();

    tgSelesai($this->amir, 80.0, 2);
    tgSelesai($this->bella, 85.0, 1);

    $this->artisan('cbt:laporan-harian-telegram', ['--date' => $this->hari])->assertSuccessful();

    $pesan = tgPesan();

    expect($pesan)->toContain('Ujian diselesaikan: 2 attempt')
        ->and($pesan)->toContain('Rata-rata nilai: 82,50')
        ->and($pesan)->toContain('Pelanggaran tercatat: 3');
});

test('teks isian bebas di-escape supaya HTML Telegram tidak pecah', function () {
    tgTelegramOK();

    tgBeritaAcara([
        'expected' => 3,
        'present' => 3,
        'absent' => 0,
        'obstacles' => 'Server <b>down</b> & listrik <script>alert(1)</script> padam',
    ]);

    $this->artisan('cbt:laporan-harian-telegram', ['--date' => $this->hari])->assertSuccessful();

    $pesan = tgPesan();

    expect($pesan)->toContain('Server down &amp; listrik alert(1) padam')
        ->and($pesan)->not->toContain('<script>');
});

test('data master yang sangat panjang dipotong, tidak pernah melewati batas 4096 karakter', function () {
    tgTelegramOK();

    $panjang = str_repeat('A', 900);

    tgBeritaAcara([
        'expected' => 3,
        'present' => 3,
        'absent' => 0,
        'absences' => array_map(fn (int $i) => [
            'student_id' => $i,
            'name' => $panjang,
            'class_name' => $panjang,
            'reason' => $panjang,
        ], range(1, 5)),
    ]);

    $this->artisan('cbt:laporan-harian-telegram', ['--date' => $this->hari])->assertSuccessful();

    $pesan = tgPesan();

    expect(mb_strlen($pesan))->toBeLessThanOrEqual(4096)
        ->and($pesan)->toContain('dipotong')
        // bagian pertama tidak pernah dikorbankan
        ->and($pesan)->toContain('Laporan Harian CBT');
});

test('free-text kendala diringkas, bukan dikirim utuh ratusan baris', function () {
    tgTelegramOK();

    tgBeritaAcara([
        'expected' => 3,
        'present' => 3,
        'absent' => 0,
        'obstacles' => str_repeat('B', 800),
    ]);

    $this->artisan('cbt:laporan-harian-telegram', ['--date' => $this->hari])->assertSuccessful();

    $pesan = tgPesan();

    expect($pesan)->toContain(str_repeat('B', 200).' …')
        ->and($pesan)->not->toContain(str_repeat('B', 300));
});

test('tanggal dengan format salah ditolak sebelum ada panggilan ke Telegram', function () {
    $this->artisan('cbt:laporan-harian-telegram', ['--date' => '31-10-2026'])
        ->expectsOutputToContain('YYYY-MM-DD')
        ->assertFailed();

    Http::assertNothingSent();
});

test('belum dikonfigurasi berarti lewat, bukan gagal', function () {
    AppSetting::instance()->update(['telegram_bot_token' => null, 'telegram_chat_id' => null]);

    $this->artisan('cbt:laporan-harian-telegram', ['--date' => $this->hari])
        ->expectsOutputToContain('belum dikonfigurasi')
        ->assertSuccessful();
});

test('telegram menolak pesan membuat command gagal supaya cron terdengar', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'chat not found'])]);
    $this->artisan('cbt:laporan-harian-telegram', ['--date' => $this->hari])->assertFailed();
});

// ── helper ────────────────────────────────────────────────────────────────────

/** Bot diterima; tanpa hal ini Http::preventStrayRequests() membuat test gagal keras. */
function tgTelegramOK(): void
{
    Http::fake(['api.telegram.org/*' => Http::response([
        'ok' => true,
        'result' => ['username' => 'cbt_test_bot'],
    ])]);
}

function tgKursi(string $nama): Student
{
    $test = test();

    $student = Student::create([
        'nis' => 'TG'.random_int(10000, 99999),
        'participant_number' => 'TGP-'.random_int(1000, 9999),
        'name' => $nama,
    ]);

    StudentExamAllocation::create([
        'student_id' => $student->id,
        'exam_room_id' => $test->ruang->id,
        'exam_session_id' => $test->sesi->id,
        'seat_number' => random_int(1, 30),
    ]);

    return $student;
}

/** Berita Acara pada sesi fixture; isian content sengaja ditulis langsung. */
function tgBeritaAcara(array $content = []): ExamOfficialReport
{
    $test = test();

    return ExamOfficialReport::create([
        'exam_schedule_id' => $test->schedule->id,
        'exam_room_id' => $test->ruang->id,
        'exam_session_id' => $test->sesi->id,
        'user_id' => $test->admin->id,
        'document_type' => ExamOfficialReport::TYPE_BERITA_ACARA,
        'title' => 'Berita Acara Telegram',
        'status' => ExamOfficialReport::STATUS_CHECKING,
        'exam_date' => $test->hari,
        'expected_count' => $content['expected'] ?? 3,
        'present_count' => $content['present'] ?? 0,
        'absent_count' => $content['absent'] ?? 0,
        'proctor_name' => 'Pengawas Telegram',
        'reported_at' => Carbon::now(),
        'content' => array_merge(['start_time' => '08:00', 'end_time' => '09:30'], $content),
    ]);
}

/** Attempt selesai + hasil, untuk bagian statistik sistem. */
function tgSelesai(Student $student, float $nilai, int $pelanggaran): ExamAttempt
{
    $test = test();

    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $test->schedule->id,
        'student_id' => $student->id,
        'exam_room_id' => $test->ruang->id,
        'exam_session_id' => $test->sesi->id,
        'started_at' => Carbon::now()->subMinutes(40),
        'completed_at' => Carbon::now(),
        'allocated_duration_minutes' => 90,
        'violations_count' => $pelanggaran,
        'status' => 'completed',
    ]);

    ExamResult::create([
        'exam_attempt_id' => $attempt->id,
        'student_id' => $student->id,
        'exam_schedule_id' => $test->schedule->id,
        'total_questions' => 1,
        'total_answered' => 1,
        'total_correct' => 1,
        'raw_score' => $nilai,
        'final_score' => $nilai,
    ]);

    return $attempt;
}

/** Isi pesan sendMessage yang benar-benar dikirim. */
function tgPesan(): string
{
    $tercatat = Http::recorded(fn (Request $request) => str_contains($request->url(), 'sendMessage'));

    expect($tercatat)->toHaveCount(1);

    return (string) $tercatat[0][0]['text'];
}
