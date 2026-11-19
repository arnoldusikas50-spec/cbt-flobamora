<?php

use App\Models\ExamActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * Buta test CSRF.
 *
 * `VerifyCsrfToken::runningUnitTests()` adalah `runningInConsole() && env === 'testing'`,
 * jadi SEMUA request di suite ini lolos tanpa token dan regresi CSRF tidak pernah terlihat.
 * Test di bawah memindahkan binding `env` di container ke nilai non-testing supaya middleware
 * benar-benar memeriksa — satu-satunya cara membuktikan pengecualian di bootstrap/app.php
 * benar-benar ada dan tetap sempit.
 */
function matikanBypassCsrf(): void
{
    app()->instance('env', 'production');
}

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Super Administrator',
        'username' => 'superadmin',
        'email' => 'superadmin@cbt.local',
        'password' => Hash::make('sandi-superadmin-1'),
        'role' => 'admin',
        'is_active' => true,
    ]);
});

afterEach(function () {
    // Kalau ada test yang gagal di tengah, jangan wariskan env 'production' ke berkas lain.
    app()->instance('env', 'testing');
});

test('kontrol: dengan env testing suite tidak diperiksa CSRF-nya', function () {
    $this->actingAs($this->admin)
        ->post(route('cbt.admin.users.admin.toggle_status', $this->admin->id))
        ->assertStatus(302);
});

test('rute web biasa tetap menuntut token CSRF begitu bypass test dimatikan', function () {
    matikanBypassCsrf();

    $this->actingAs($this->admin)
        ->post(route('cbt.admin.users.admin.toggle_status', $this->admin->id))
        ->assertStatus(419);
});

test('klien bearer /cbt/api/* tidak bisa dihentikan 419 karena tidak pernah memegang token CSRF', function () {
    matikanBypassCsrf();

    // Tanpa pengecualian, POST ini 419 sebelum ApiTokenMiddleware sempat bicara.
    // 401 = CSRF dilewati dan otentikasi token yang menolak — itu hasil yang benar.
    $this->postJson('/cbt/api/save-jawaban', ['attempt_id' => 1])
        ->assertStatus(401);

    $this->postJson('/cbt/api/submit', ['attempt_id' => 1])
        ->assertStatus(401);

    $this->postJson('/cbt/api/audit', ['attempt_id' => 1])
        ->assertStatus(401);
});

test('login klien /cbt/api/login dan /api/v1/auth/login tetap bisa dipanggil tanpa cookie sesi', function () {
    matikanBypassCsrf();

    foreach (['/cbt/api/login', '/api/v1/auth/login'] as $path) {
        $status = $this->postJson($path, [
            'identifier' => 'tidak-ada',
            'password' => 'bukan-sandi',
        ])->status();

        // Kredensial salah ditolak (401/422), tapi bukan oleh CSRF.
        expect($status)->not->toBe(419, "CSRF masih menutup {$path} untuk klien non-browser.");
    }
});

test('pengecualian CSRF tidak melebar ke rute administrasi', function () {
    matikanBypassCsrf();

    $this->actingAs($this->admin)
        ->postJson(route('cbt.admin.logs.hapus_log', ['id' => 'all']))
        ->assertStatus(419);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.admin.logs.clear'))
        ->assertStatus(419);
});

test('jejak audit tidak lagi bisa dimusnahkan lewat GET yang bebas CSRF', function () {
    ExamActivityLog::create([
        'exam_attempt_id' => null,
        'student_id' => null,
        'event_type' => 'LOGIN_SUCCESS',
        'ip_address' => '127.0.0.1',
        'payload' => ['sisa' => 'harus tetap ada'],
    ]);

    $this->actingAs($this->admin)->get('/datalogs/hapuslog/all')->assertStatus(405);
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.logs.hapus_log', ['id' => 'all']))
        ->assertStatus(405);
    $this->actingAs($this->admin)->get('/datalogs/hapuslog/selected?ids[]=1')->assertStatus(405);

    expect(ExamActivityLog::count())->toBe(1);
});

test('hapus log tetap bekerja lewat metode yang diperiksa CSRF', function () {
    $log = ExamActivityLog::create([
        'exam_attempt_id' => null,
        'student_id' => null,
        'event_type' => 'LOGIN_SUCCESS',
        'ip_address' => '127.0.0.1',
        'payload' => ['sisa' => 'boleh dihapus'],
    ]);

    $this->actingAs($this->admin)
        ->post(route('cbt.admin.logs.hapus_log', ['id' => $log->id]))
        ->assertOk();

    expect(ExamActivityLog::count())->toBe(0);
});
