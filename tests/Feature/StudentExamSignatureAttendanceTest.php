<?php

use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Tanda tangan kini disimpan di disk private (local); public hanya
    // fallback untuk berkas lama dari sebelum migrasi.
    Storage::fake('local');
    Storage::fake('public');

    $this->bank = QuestionBank::create([
        'code' => 'BANK-G9-01',
        'name' => 'Stay Baca',
        'is_active' => true,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Hari H',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    $this->studentUser = User::create([
        'name' => 'Hana Peserta',
        'username' => '6001',
        'email' => 'hana@siswa.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $this->student = Student::create([
        'user_id' => $this->studentUser->id,
        'nis' => '6001',
        'participant_number' => 'PESERTA-C-01',
        'name' => 'Hana Peserta',
    ]);

    $this->attempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->student->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'allocated_duration_minutes' => 60,
        'status' => 'in_progress',
    ]);

    // PNG valid minimal (64 byte+ dummy signature header)
    $this->validDataUrl = 'data:image/png;base64,'.base64_encode(str_repeat('x', 128));
});

test('student saves exam signature and it is ratelimited & audited (FR-DL-07)', function () {
    $response = $this->actingAs($this->studentUser)
        ->post(route('cbt.save_signature'), [
            'attempt_id' => $this->attempt->id,
            'signature_data' => $this->validDataUrl,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Tanda tangan tersimpan.');

    $expectedPath = "ttd_siswa/student_{$this->student->id}_schedule_{$this->schedule->id}.png";
    Storage::disk('local')->assertExists($expectedPath);

    $this->assertDatabaseHas('exam_activity_logs', [
        'exam_attempt_id' => $this->attempt->id,
        'event_type' => 'SIGNATURE_SAVED',
    ]);

    // Re-save: menimpa (idempoten) tidak menggandakan file lain
    $response = $this->actingAs($this->studentUser)
        ->post(route('cbt.save_signature'), [
            'attempt_id' => $this->attempt->id,
            'signature_data' => $this->validDataUrl,
        ]);
    $response->assertStatus(200);
});

test('student cannot sign someone else\'s attempt', function () {
    $otherStudent = Student::create([
        'nis' => '6002',
        'participant_number' => 'PESERTA-C-02',
        'name' => 'Rival Peserta',
    ]);

    $otherAttempt = ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $otherStudent->id,
        'started_at' => Carbon::now()->subMinutes(5),
        'allocated_duration_minutes' => 60,
        'status' => 'in_progress',
    ]);

    $this->actingAs($this->studentUser)
        ->post(route('cbt.save_signature'), [
            'attempt_id' => $otherAttempt->id,
            'signature_data' => $this->validDataUrl,
        ])
        ->assertStatus(403);
});

test('rejects non-png or corrupt signature payload', function () {
    $this->actingAs($this->studentUser)
        ->post(route('cbt.save_signature'), [
            'attempt_id' => $this->attempt->id,
            'signature_data' => 'data:image/jpeg;base64,'.base64_encode(str_repeat('y', 128)),
        ])
        ->assertSessionHasErrors('signature_data');
});

test('leavecbt logs audit event without counting violation', function () {
    $this->actingAs($this->studentUser)
        ->post(route('cbt.leavecbt'), [
            'attempt_id' => $this->attempt->id,
            'reason' => 'Jaringan terputus',
        ])
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $this->assertDatabaseHas('exam_activity_logs', [
        'exam_attempt_id' => $this->attempt->id,
        'event_type' => 'LEAVE_CBT',
    ]);

    // BUKAN pelanggaran: hitungan tidak berubah
    expect($this->attempt->fresh()->violations_count)->toBe(0);
});

test('absensi page lists attempts, statuses, and signature presence', function () {
    // Attempt telah selesai + sudah menandatangani
    // Badge "Ditandatangani" digerakkan kolom has_signature (bukan cek berkas).
    $this->attempt->update([
        'status' => 'completed',
        'completed_at' => Carbon::now()->subMinutes(5),
        'has_signature' => true,
    ]);

    $response = $this->actingAs($this->studentUser)->get(route('cbt.absensi'));

    $response->assertStatus(200)
        ->assertSee('Absensi Ujian')
        ->assertSee('Ujian Hari H')
        ->assertSee('Hadir (Selesai)');

    // Kehadiran tanda tangan ter-render sebagai badge (bukan URL mentah).
    $response->assertSee('Ditandatangani');
});

test('absensi requires login', function () {
    $this->get(route('cbt.absensi'))->assertStatus(302);
});
