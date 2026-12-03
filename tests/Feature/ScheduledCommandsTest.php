<?php

use App\Enums\QuestionType;
use App\Jobs\RecalculateExamScheduleScore;
use App\Models\AppSetting;
use App\Models\DapodikSetting;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->bank = QuestionBank::create([
        'code' => 'BANK-CRON-01',
        'name' => 'Bank Cron',
        'is_active' => true,
    ]);

    $this->question = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Soal untuk analisis cron?',
        'options' => ['A' => 'Salah', 'B' => 'Benar'],
        'answer_key' => 'B',
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Cron',
        'start_time' => Carbon::now()->subHours(3),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
        'kkm' => 75.00,
        'show_results' => true,
    ]);

    $this->student = Student::create([
        'nis' => '7701',
        'participant_number' => 'PES-CRON-01',
        'name' => 'Peserta Cron',
    ]);

    $this->attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subHours(3),
        'completed_at' => Carbon::now()->subHours(2),
        'allocated_duration_minutes' => 60,
        'status' => 'completed',
    ]);

    ExamAnswer::create([
        'exam_attempt_id' => $this->attempt->id,
        'question_id' => $this->question->id,
        'answer' => 'B',
        'score' => 1.0,
        'is_correct' => true,
        'answered_at' => Carbon::now()->subHours(3),
    ]);
});

/* ---------------------------------------------------------------------
 | cbt:hitung-nilai — backfill hasil attempt selesai tanpa ExamResult
 --------------------------------------------------------------------- */

test('cbt:hitung-nilai menemukan attempt tanpa hasil dan mengantrekan hitung ulang', function () {
    Queue::fake();

    $this->artisan('cbt:hitung-nilai')
        ->expectsOutputToContain('diantrekan')
        ->assertSuccessful();

    Queue::assertPushedOn('scoring', RecalculateExamScheduleScore::class);
});

test('cbt:hitung-nilai --sync membuat ExamResult yang hilang', function () {
    $this->assertDatabaseMissing('exam_results', [
        'exam_attempt_id' => $this->attempt->id,
    ]);

    $this->artisan('cbt:hitung-nilai', ['scheduleId' => $this->schedule->id, '--sync' => true])
        ->assertSuccessful();

    $this->assertDatabaseHas('exam_results', [
        'exam_attempt_id' => $this->attempt->id,
        'student_id' => $this->student->id,
        'final_score' => 100.0,
    ]);
});

test('cbt:hitung-nilai sukses tanpa pekerjaan bila semua hasil lengkap', function () {
    ExamResult::create([
        'exam_attempt_id' => $this->attempt->id,
        'student_id' => $this->student->id,
        'exam_schedule_id' => $this->schedule->id,
        'total_questions' => 1,
        'total_answered' => 1,
        'total_correct' => 1,
        'raw_score' => 100.0,
        'final_score' => 100.0,
        'is_passed' => true,
        'graded_at' => Carbon::now(),
    ]);

    $this->artisan('cbt:hitung-nilai')
        ->expectsOutputToContain('sudah lengkap')
        ->assertSuccessful();
});

/* ---------------------------------------------------------------------
 | cbt:item-analysis — analisis butir (FR-AN-01)
 --------------------------------------------------------------------- */

test('cbt:item-analysis menganalisis jadwal dengan peserta selesai', function () {
    // Attempt kedua agar memenuhi minimal 2 peserta
    $student2 = Student::create([
        'nis' => '7702',
        'participant_number' => 'PES-CRON-02',
        'name' => 'Peserta Cron Dua',
    ]);

    ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $student2->id,
        'started_at' => Carbon::now()->subHours(3),
        'completed_at' => Carbon::now()->subHours(2),
        'allocated_duration_minutes' => 60,
        'status' => 'completed',
    ]);

    $this->artisan('cbt:item-analysis')
        ->expectsOutputToContain('Ujian Cron — 2 peserta, 1 butir')
        ->expectsOutputToContain('Selesai: 1 jadwal dianalisis')
        ->assertSuccessful();
});

test('cbt:item-analysis melompati jadwal tanpa peserta selesai', function () {
    $this->attempt->update(['status' => 'in_progress']);

    $this->artisan('cbt:item-analysis')
        ->expectsOutputToContain('Belum ada jadwal')
        ->assertSuccessful();
});

/* ---------------------------------------------------------------------
 | cbt:quality-maintenance — rehash fingerprint + laporan duplikasi
 --------------------------------------------------------------------- */

test('cbt:quality-maintenance menulis laporan duplikasi lintas bank', function () {
    // Soal identik di bank kedua → satu kelompok duplikat
    $bank2 = QuestionBank::create([
        'code' => 'BANK-CRON-02',
        'name' => 'Bank Cron Dua',
        'is_active' => true,
    ]);

    Question::create([
        'question_bank_id' => $bank2->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Soal untuk analisis cron?',
        'options' => ['A' => 'Salah', 'B' => 'Benar'],
        'answer_key' => 'A',
    ]);

    $reportPath = storage_path('framework/testing/duplicate_report_test.json');

    $this->artisan('cbt:quality-maintenance', ['--report' => $reportPath])
        ->expectsOutputToContain('Rehash selesai')
        ->expectsOutputToContain('Duplikasi: 1 kelompok')
        ->assertSuccessful();

    expect(File::exists($reportPath))->toBeTrue();

    $report = json_decode(File::get($reportPath), true);

    expect($report['total_questions'])->toBe(2)
        ->and($report['duplicate_groups'])->toBe(1)
        ->and($report['duplicate_items'])->toBe(2);

    File::delete($reportPath);
});

test('cbt:quality-maintenance merapikan kunci esai warisan secara idempoten', function () {
    // Kunci warisan CI4 tersimpan sebagai dokumen HTML utuh — layar koreksi
    // mencetaknya sebagai teks, jadi pemeliharaan ini harus merapikannya.
    $esai = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::ESSAY,
        'number' => 2,
        'content' => '<p>Terapkan lima langkah keputusan.</p>',
        'answer_key' => '<div><p>Kenali masalah &amp; pilihan.</p></div></body></html>',
    ]);

    $isian = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SHORT_ANSWER,
        'number' => 3,
        'content' => '<p>Sebutkan organel penghasil energi.</p>',
        'answer_key' => ['<p>mitokondria</p>', '   '],
    ]);

    // Butir pilihan ganda tidak ikut dirapikan — lingkupnya hanya esai/isian.
    $pg = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 4,
        'content' => '<p>Ibu kota Indonesia?</p>',
        'options' => ['A' => 'Jakarta', 'B' => 'Bandung'],
        'answer_key' => '<p>A</p>',
    ]);

    $reportPath = storage_path('framework/testing/quality_kunci_report.json');

    $this->artisan('cbt:quality-maintenance', ['--report' => $reportPath])
        ->expectsOutputToContain('Kunci jawaban dirapikan: 2 butir')
        ->assertSuccessful();

    expect($esai->fresh()->answer_key)->toBe('Kenali masalah & pilihan.')
        ->and($isian->fresh()->answer_key)->toBe(['mitokondria'])
        ->and($pg->fresh()->answer_key)->toBe('<p>A</p>');

    // Putaran kedua tidak mengubah apa pun — langkah ini idempoten.
    $this->artisan('cbt:quality-maintenance', ['--report' => $reportPath])
        ->expectsOutputToContain('Kunci jawaban dirapikan: 0 butir')
        ->assertSuccessful();

    File::delete($reportPath);
});

/* ---------------------------------------------------------------------
 | cbt:laporan-harian-telegram — laporan harian (FR-OP-05)
 --------------------------------------------------------------------- */

test('cbt:laporan-harian-telegram dilewati tanpa kegagalan bila belum dikonfigurasi', function () {
    $this->artisan('cbt:laporan-harian-telegram')
        ->expectsOutputToContain('belum dikonfigurasi')
        ->assertSuccessful();
});

test('cbt:laporan-harian-telegram mengirim ringkasan bila token tersedia', function () {
    Http::fake([
        'api.telegram.org/*' => Http::response([
            'ok' => true,
            'result' => ['username' => 'cbt_test_bot'],
        ]),
    ]);

    AppSetting::instance()->update([
        'telegram_bot_token' => '123456:TEST-TOKEN',
        'telegram_chat_id' => '-100123456',
        'school_name' => 'SMK Negeri Uji Coba',
    ]);

    $this->artisan('cbt:laporan-harian-telegram')
        ->assertSuccessful();

    Http::assertSent(function (HttpRequest $request) {
        return str_contains($request->url(), 'sendMessage')
            && $request['chat_id'] === '-100123456'
            && str_contains($request['text'], 'Laporan Harian CBT')
            && str_contains($request['text'], 'SMK Negeri Uji Coba');
    });
});

test('cbt:laporan-harian-telegram gagal dengan kode error bila Telegram menolak', function () {
    Http::fake([
        'api.telegram.org/*' => Http::response([
            'ok' => false,
            'description' => 'chat not found',
        ]),
    ]);

    AppSetting::instance()->update([
        'telegram_bot_token' => '123456:TEST-TOKEN',
        'telegram_chat_id' => '-999',
    ]);

    $this->artisan('cbt:laporan-harian-telegram')
        ->assertFailed();
});

/* ---------------------------------------------------------------------
 | dapodik:sync — sinkronisasi master (FR-MD-03)
 --------------------------------------------------------------------- */

test('dapodik:sync dilewati bila integrasi tidak aktif', function () {
    $this->artisan('dapodik:sync')
        ->expectsOutputToContain('tidak aktif')
        ->assertSuccessful();
});

test('dapodik:sync dijalankan paksa dan mencatat log', function () {
    $setting = DapodikSetting::instance();
    $setting->update([
        'server_url' => 'http://localhost:5774',
        'npsn' => '69772544',
        'secret_token' => 'DAPO_SECRET_KEY_123',
        'is_active' => true,
        'auto_sync' => false,
    ]);

    Http::fake([
        '*/WebService/getGtk*' => Http::response(['rows' => [[
            'ptk_id' => 'PTK-CRON-1',
            'nama' => 'Guru Cron',
        ]]]),
    ]);

    $this->artisan('dapodik:sync', ['entity' => 'gtk', '--force' => true])
        ->expectsOutputToContain('sukses')
        ->assertSuccessful();

    $this->assertDatabaseHas('dapodik_logs', [
        'entity' => 'gtk',
        'status' => 'sukses',
    ]);
});

/* ---------------------------------------------------------------------
 | cbt:proses-scoring-queue — konsumsi antrean sekali jalan
 --------------------------------------------------------------------- */

test('cbt:proses-scoring-queue berjalan hingga antrean kosong tanpa menggantung', function () {
    // QUEUE_CONNECTION=sync: tidak ada job tertunda — worker langsung berhenti
    // berkat --stop-when-empty (diverifikasi tidak melebihi batas waktu test).
    $this->artisan('cbt:proses-scoring-queue')
        ->expectsOutputToContain('sudah habis diproses')
        ->assertSuccessful();
});
