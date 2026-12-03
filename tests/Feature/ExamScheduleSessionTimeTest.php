<?php

use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('tanggal saja di-resolve ke jam sesi saat simpan jadwal', function () {
    ExamSession::create(['code' => 'S1', 'name' => 'Pagi', 'start_time' => '07:30', 'end_time' => '12:00']);
    ExamSession::create(['code' => 'S2', 'name' => 'Siang', 'start_time' => '12:00', 'end_time' => '16:00']);

    $admin = User::create([
        'name' => 'Admin', 'username' => 'adm', 'email' => 'a@t.t',
        'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => true,
    ]);
    $bank = QuestionBank::create(['code' => 'B1', 'name' => 'Bank', 'is_active' => true]);

    $this->actingAs($admin)->postJson(route('cbt.schedules.store'), [
        'question_bank_id' => $bank->id,
        'title' => 'Ujian Cek',
        'start_time' => '2026-12-10',
        'end_time' => '2026-12-10',
        'duration_minutes' => 60,
    ])->assertStatus(201);

    $jadwal = ExamSchedule::firstWhere('title', 'Ujian Cek');
    expect($jadwal->start_time->format('Y-m-d H:i:s'))->toBe('2026-12-10 07:30:00')
        ->and($jadwal->end_time->format('Y-m-d H:i:s'))->toBe('2026-12-10 16:00:00');
});

test('ubah sesi meresolve ulang jam semua jadwal', function () {
    ExamSession::create(['code' => 'S1', 'name' => 'Pagi', 'start_time' => '07:30', 'end_time' => '12:00']);
    $admin = User::create([
        'name' => 'Admin', 'username' => 'adm2', 'email' => 'a2@t.t',
        'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => true,
    ]);
    $bank = QuestionBank::create(['code' => 'B2', 'name' => 'Bank2', 'is_active' => true]);
    $jadwal = ExamSchedule::create([
        'question_bank_id' => $bank->id, 'title' => 'Lama',
        'start_time' => '2026-12-01 00:52:00', 'end_time' => '2026-12-02 00:52:00',
        'duration_minutes' => 60,
    ]);

    $this->actingAs($admin)->putJson(route('cbt.admin.exam.sesi.update', ['sesi' => 1]), [
        'code' => 'S1', 'name' => 'Pagi', 'start_time' => '08:00', 'end_time' => '11:00',
    ]);

    $jadwal->refresh();
    expect($jadwal->start_time->format('H:i:s'))->toBe('08:00:00')
        ->and($jadwal->end_time->format('H:i:s'))->toBe('11:00:00')
        ->and($jadwal->start_time->format('Y-m-d'))->toBe('2026-12-01');
});
