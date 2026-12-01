<?php

use App\Models\Classroom;
use App\Models\Major;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * Siklus kredensial & sesi.
 *
 * Sebelum ronde ini, `is_active` dan kolom `current_session_id` hanya dibaca saat login:
 * menonaktifkan akun atau menekan "reset login" tidak menghentikan apa pun, dan
 * `resetLogin` menulis `null` — yang justru MEMATIKAN penjaga sesi tunggal. Tests di
 * bawah mengunci dua arah: penanda `User::SESI_DICABUT` dan middleware EnsureActiveAccount.
 */
beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Super Administrator',
        'username' => 'superadmin',
        'email' => 'superadmin@cbt.local',
        'password' => Hash::make('sandi-superadmin-1'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->korban = User::create([
        'name' => 'Admin Korban',
        'username' => 'admin-korban',
        'email' => 'korban@cbt.local',
        'password' => Hash::make('sandi-lama-korban'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->siswa = User::create([
        'name' => 'AHMAD TERPUTUS',
        'username' => '2001',
        'email' => '2001@siswa.cbt',
        'password' => Hash::make('2001'),
        'role' => 'siswa',
        'is_active' => true,
        'current_session_id' => 'sesi-siswa-di-lab',
    ]);

    $kelas = Classroom::create([
        'level' => '11',
        'major_id' => Major::create(['code' => 'IPS', 'name' => 'Ilmu Sosial'])->id,
        'major' => 'IPS',
        'name' => 'XI IPS 1',
    ]);

    Student::create([
        'user_id' => $this->siswa->id,
        'classroom_id' => $kelas->id,
        'nis' => '2001',
        'participant_number' => 'PES-2001',
        'name' => 'AHMAD TERPUTUS',
        'gender' => 'L',
    ]);
});

test('sesi web akun yang sehat tidak diusir — kontrol positif middleware', function () {
    $this->actingAs($this->korban)
        ->getJson(route('cbt.admin.users.admin.index'))
        ->assertOk();
});

test('menonaktifkan akun mengusir sesi web yang sedang berjalan', function () {
    $this->actingAs($this->admin)
        ->post(route('cbt.admin.users.admin.toggle_status', $this->korban->id))
        ->assertSessionHas('success');

    expect($this->korban->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->korban->fresh())
        ->getJson(route('cbt.admin.users.admin.index'))
        ->assertStatus(401)
        ->assertJsonPath('code', 'ACCOUNT_ACCESS_REVOKED');
});

test('penanda sesi dicabut diusir lebih dulu sebelum penjaga sesi tunggal bicara', function () {
    // Urutan penting: EnsureSingleStudentSession hanya berbunyi untuk siswa DAN hanya
    // saat kolom terisi. Tanpa middleware, penanda 'sesi-dicabut' akan dibaca sebagai
    // "sesi di perangkat lain", dan siswa nonaktif lolos sama sekali.
    $this->siswa->update(['current_session_id' => User::SESI_DICABUT]);

    $this->actingAs($this->siswa->fresh())
        ->withHeaders(['Accept' => 'application/json'])
        ->getJson(route('cbt.siswa.dashboard'))
        ->assertStatus(401)
        ->assertJsonPath('code', 'ACCOUNT_ACCESS_REVOKED');
});

test('reset login siswa benar-benar memutus sesi dan Exam Browser-nya', function () {
    $token = $this->siswa->generateApiToken();

    $this->actingAs($this->admin)
        ->post(route('cbt.admin.users.siswa.reset_login', $this->siswa->id))
        ->assertSessionHas('success');

    $sekarang = $this->siswa->fresh();
    expect($sekarang->sesiDicabut())->toBeTrue()
        ->and($sekarang->api_token)->toBeNull();

    $this->withHeaders(['Authorization' => "Bearer {$token}"])
        ->getJson(route('cbt.api.jadwal'))
        ->assertStatus(401);

    $this->actingAs($sekarang)
        ->withHeaders(['Accept' => 'application/json'])
        ->getJson(route('cbt.siswa.dashboard'))
        ->assertStatus(401)
        ->assertJsonPath('code', 'ACCOUNT_ACCESS_REVOKED');
});

test('reset kata sandi siswa mencabut sesi dan token, lalu sandi baru hanya berlaku sekali sesi', function () {
    $this->siswa->generateApiToken();

    $this->actingAs($this->admin)
        ->post(route('cbt.admin.users.siswa.reset_password', $this->siswa->id), [
            'password' => 'sandi-baru-siswa',
        ])
        ->assertSessionHas('success');

    $sekarang = $this->siswa->fresh();
    expect(Hash::check('sandi-baru-siswa', $sekarang->password))->toBeTrue()
        ->and($sekarang->api_token)->toBeNull()
        ->and($sekarang->sesiDicabut())->toBeTrue();
});

test('reset login massal mematikan token Exam Browser seluruh siswa sekelas', function () {
    $token = $this->siswa->generateApiToken();

    $this->actingAs($this->admin)
        ->post(route('cbt.admin.users.siswa.batch_reset_login'), [
            'classroom_id' => $this->siswa->student->classroom_id,
        ])
        ->assertSessionHas('success');

    expect($this->siswa->fresh()->sesiDicabut())->toBeTrue()
        ->and($this->siswa->fresh()->api_token)->toBeNull();

    $this->withHeaders(['Authorization' => "Bearer {$token}"])
        ->getJson(route('cbt.api.jadwal'))
        ->assertStatus(401);
});

test('kata sandi yang ditulis dari layar akun admin mencabut sesi dan token korban', function () {
    $this->korban->generateApiToken();

    $this->actingAs($this->admin)
        ->post(route('cbt.admin.users.admin.change_password', $this->korban->id), [
            'password' => 'sandi-reset-korban',
            'password_confirmation' => 'sandi-reset-korban',
        ])
        ->assertSessionHas('success');

    $sekarang = $this->korban->fresh();
    expect($sekarang->sesiDicabut())->toBeTrue()
        ->and($sekarang->api_token)->toBeNull();

    $this->actingAs($sekarang)
        ->getJson(route('cbt.admin.users.admin.index'))
        ->assertStatus(401)
        ->assertJsonPath('code', 'ACCOUNT_ACCESS_REVOKED');
});

test('ganti sandi mandiri menahan sesi sendiri tapi mencabut kunci API', function () {
    $this->korban->update(['current_session_id' => 'sesi-milik-sendiri']);
    $this->korban->generateApiToken();

    $this->actingAs($this->korban)
        ->post(route('cbt.profil.akun'), [
            'current_password' => 'sandi-lama-korban',
            'new_password' => 'sandi-mandiri-baru',
        ])
        ->assertSessionHas('success');

    $sekarang = $this->korban->fresh();
    expect($sekarang->api_token)->toBeNull()
        ->and($sekarang->current_session_id)->toBe('sesi-milik-sendiri')
        ->and($sekarang->sesiDicabut())->toBeFalse();

    // Sesi pemiliknya TIDAK diputus: dialah yang baru membuktikan password lama.
    $this->actingAs($sekarang)
        ->getJson(route('cbt.admin.users.admin.index'))
        ->assertOk();
});

test('akun yang disesikan ulang boleh login lagi dan penanda dicabut tergantikan', function () {
    $this->actingAs($this->admin)
        ->post(route('cbt.admin.users.admin.change_password', $this->korban->id), [
            'password' => 'sandi-reset-korban',
            'password_confirmation' => 'sandi-reset-korban',
        ])
        ->assertSessionHas('success');

    $this->post(route('login.staff'), [
        'identifier' => 'admin-korban',
        'password' => 'sandi-reset-korban',
    ])->assertRedirect();

    $sekarang = $this->korban->fresh();
    expect($sekarang->sesiDicabut())->toBeFalse()
        ->and($sekarang->current_session_id)->not->toBeNull()
        ->and($sekarang->current_session_id)->not->toBe(User::SESI_DICABUT);

    $this->assertAuthenticated();
    $this->getJson(route('cbt.admin.users.admin.index'))->assertOk();
});

test('penanda dicabut tidak dihitung sebagai sesi hidup di daftar user siswa', function () {
    $this->siswa->update(['current_session_id' => User::SESI_DICABUT]);

    $this->actingAs($this->admin)
        ->get(route('cbt.admin.users.siswa.index', ['session_filter' => 'has_session']))
        ->assertOk()
        ->assertDontSee('AHMAD TERPUTUS');

    $this->actingAs($this->admin)
        ->get(route('cbt.admin.users.siswa.index', ['session_filter' => 'no_session']))
        ->assertOk()
        ->assertSee('AHMAD TERPUTUS');
});
