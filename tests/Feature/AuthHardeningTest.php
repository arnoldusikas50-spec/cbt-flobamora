<?php

use App\Models\ExamActivityLog;
use App\Models\Student;
use App\Models\User;
use App\Support\AuthRedirect;
use App\Support\StaffRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * Regresi tiga perbaikan auth:
 * 1) satu jalur verifikasi kredensial (VerifikasiLoginAction) untuk web+API
 *    dan satu sumber daftar peran staf (StaffRole::STAFF_ROLES);
 * 3) penjaga satu-sesi siswa kini berlaku di semua rute web, bukan hanya
 *    rute ujian;
 * 4) verifikasi sandi lewat UserProvider + hash dummy anti timing-oracle,
 *    sehingga identifier tak dikenal dan sandi salah dibalas identik.
 */
beforeEach(function () {
    $this->siswa = User::create([
        'name' => 'Siswa Sesi Ganda',
        'username' => 'siswa-ganda',
        'email' => 'ganda@siswa.cbt',
        'password' => Hash::make('sandi-siswa-ganda'),
        'role' => 'siswa',
        'is_active' => true,
        'current_session_id' => 'sesi-di-perangkat-lain',
    ]);

    Student::create([
        'user_id' => $this->siswa->id,
        'nis' => '3001',
        'participant_number' => 'PES-3001',
        'name' => 'Siswa Sesi Ganda',
        'gender' => 'L',
    ]);

    $this->admin = User::create([
        'name' => 'Admin Biasa',
        'username' => 'admin-biasa',
        'email' => 'admin-biasa@cbt.local',
        'password' => Hash::make('sandi-admin-biasa'),
        'role' => 'admin',
        'is_active' => true,
        'current_session_id' => 'sesi-staf-di-perangkat-lain',
    ]);
});

test('sesi siswa lama diusir dari halaman akun mandiri, bukan hanya rute ujian', function () {
    $this->actingAs($this->siswa)
        ->getJson(route('cbt.akun_siswa.index'))
        ->assertStatus(401)
        ->assertJsonPath('code', 'DUPLICATE_SESSION_DETECTED');
});

test('sesi siswa lama diusir dari area praktik siswa', function () {
    $this->actingAs($this->siswa)
        ->getJson(route('cbt.praktik_siswa.index'))
        ->assertStatus(401)
        ->assertJsonPath('code', 'DUPLICATE_SESSION_DETECTED');
});

test('sesi siswa lama pada request web biasa dialihkan ke portal login siswa', function () {
    $this->actingAs($this->siswa)
        ->get(route('cbt.akun_siswa.index'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('identifier');
});

test('sesi siswa lama diusir juga dari rute tanpa alias cbt.single_session (jalur global)', function () {
    // cbt.pengumuman.index hanya memasang auth — pengusiran di sini murni
    // dari EnsureActiveAccount global di grup web.
    $this->actingAs($this->siswa)
        ->getJson(route('cbt.pengumuman.index'))
        ->assertStatus(401)
        ->assertJsonPath('code', 'DUPLICATE_SESSION_DETECTED');
});

test('penanda sesi dicabut tetap ACCOUNT_ACCESS_REVOKED, bukan tertukar duplikat', function () {
    $this->siswa->update(['current_session_id' => User::SESI_DICABUT]);

    $this->actingAs($this->siswa->fresh())
        ->getJson(route('cbt.akun_siswa.index'))
        ->assertStatus(401)
        ->assertJsonPath('code', 'ACCOUNT_ACCESS_REVOKED');
});

test('satu-sesi tidak berlaku untuk staf: admin dengan sesi tersimpan berbeda tetap jalan', function () {
    $this->actingAs($this->admin)
        ->getJson(route('cbt.admin.users.admin.index'))
        ->assertOk();
});

test('daftar peran staf hanya hidup di StaffRole', function () {
    expect(AuthRedirect::STAFF_ROLES)->toBe(StaffRole::STAFF_ROLES)
        ->and(StaffRole::STAFF_ROLES)->toBe(['admin', 'guru', 'panitia', 'pengawas']);
});

test('identifier tak dikenal dan sandi salah dibalas sama di login web', function () {
    $this->post(route('login'), [
        'identifier' => 'tidak-terdaftar-sama-sekali',
        'password' => 'sandi-apa-saja',
    ])->assertSessionHasErrors([
        'identifier' => 'Kombinasi identitas pengguna atau kata sandi tidak valid.',
    ]);

    $this->post(route('login'), [
        'identifier' => 'siswa-ganda',
        'password' => 'sandi-yang-salah',
    ])->assertSessionHasErrors([
        'identifier' => 'Kombinasi identitas pengguna atau kata sandi tidak valid.',
    ]);

    $this->assertGuest();
});

test('login API mencatat audit sukses melalui jalur verifikasi bersama', function () {
    $this->postJson(route('api.v1.auth.login'), [
        'identifier' => '3001',
        'password' => 'sandi-siswa-ganda',
    ])->assertOk()->assertJsonPath('data.user.username', 'siswa-ganda');

    expect(ExamActivityLog::where('event_type', 'LOGIN_SUCCESS')
        ->where('payload->user_id', $this->siswa->id)
        ->exists())->toBeTrue();
});

test('login API identifier tak dikenal tetap 401 generik', function () {
    $this->postJson(route('api.v1.auth.login'), [
        'identifier' => 'tidak-terdaftar-sama-sekali',
        'password' => 'sandi-apa-saja',
    ])
        ->assertStatus(401)
        ->assertJsonPath('message', 'Kombinasi kredensial tidak valid.');
});
