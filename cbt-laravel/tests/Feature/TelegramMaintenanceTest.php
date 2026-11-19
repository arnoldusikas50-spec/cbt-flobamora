<?php

use App\Models\AppSetting;
use App\Models\Student;
use App\Models\User;
use App\Services\MaintenanceService;
use App\Services\TelegramService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

function setSetting(array $attributes): void
{
    AppSetting::instance()->update($attributes);
}

beforeEach(function () {
    Cache::flush();

    AppSetting::instance()->update([
        'telegram_bot_token' => null,
        'telegram_chat_id' => null,
        'maintenance_aktif' => false,
        'maintenance_pesan' => null,
        'maintenance_sampai' => null,
    ]);
});

/* ------------------------------------------------------------------
 | TelegramService (port CI4 TelegramService)
 ------------------------------------------------------------------ */

test('TelegramService tidak aktif bila token/chat id kosong', function () {
    $svc = new TelegramService(AppSetting::instance());

    expect($svc->isEnabled())->toBeFalse();

    $result = $svc->send('Halo tes');

    expect($result['ok'])->toBeFalse()
        ->and($result['message'])->toContain('belum dikonfigurasi');
});

test('TelegramService getMe tanpa token gagal dengan aman', function () {
    $svc = new TelegramService(AppSetting::instance());

    $result = $svc->getMe();

    expect($result['ok'])->toBeFalse()
        ->and($result['message'])->toContain('Bot token belum diisi');
});

/* ------------------------------------------------------------------
 | MaintenanceService (port CI4 MaintenanceService)
 ------------------------------------------------------------------ */

test('MaintenanceService nonaktif secara default', function () {
    $svc = new MaintenanceService;

    expect($svc->isActive())->toBeFalse()
        ->and($svc->getMessage())->toContain('pemeliharaan');
});

test('MaintenanceService aktif bila maintenance_aktif = 1', function () {
    setSetting(['maintenance_aktif' => true]);

    $svc = new MaintenanceService;

    expect($svc->isActive())->toBeTrue()
        ->and($svc->getEndTime())->toBeNull();
});

test('MaintenanceService tidak aktif bila jendela waktu sudah lewat (expired)', function () {
    setSetting([
        'maintenance_aktif' => true,
        'maintenance_sampai' => '2020-01-01 00:00:00',
    ]);

    $svc = new MaintenanceService;
    $status = $svc->getStatus();

    expect($svc->isActive())->toBeFalse()
        ->and($status['expired'])->toBeTrue();
});

test('MaintenanceService aktif hingga batas waktu maintenance_sampai', function () {
    setSetting([
        'maintenance_aktif' => true,
        'maintenance_sampai' => now()->addHours(3)->format('Y-m-d H:i:s'),
        'maintenance_pesan' => 'Ujian sedang dalam maintenance.',
    ]);

    $svc = new MaintenanceService;

    expect($svc->isActive())->toBeTrue()
        ->and($svc->getMessage())->toBe('Ujian sedang dalam maintenance.')
        ->and($svc->getEndTimeDisplay())->not->toBeNull();
});

test('MaintenanceService roleCanBypass membolehkan admin/guru/panitia/pengawas', function () {
    $svc = new MaintenanceService;

    foreach (['admin', 'guru', 'panitia', 'pengawas'] as $role) {
        expect($svc->roleCanBypass($role))->toBeTrue();
    }

    expect($svc->roleCanBypass('siswa'))->toBeFalse()
        ->and($svc->roleCanBypass(null))->toBeFalse();
});

test('MaintenanceService clearCache menghapus cache status', function () {
    setSetting(['maintenance_aktif' => true]);

    $svc = new MaintenanceService;
    $svc->getStatus(); // isi cache

    expect(Cache::has(MaintenanceService::CACHE_KEY))->toBeTrue();

    $svc->clearCache();

    expect(Cache::has(MaintenanceService::CACHE_KEY))->toBeFalse();
});

/* ------------------------------------------------------------------
 | MaintenanceMiddleware
 ------------------------------------------------------------------ */

test('MaintenanceMiddleware memblokir siswa saat maintenance aktif', function () {
    setSetting(['maintenance_aktif' => true]);

    $siswa = User::create([
        'name' => 'Siswa',
        'username' => 'siswa_maint',
        'email' => 'siswa_maint@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    // Dashboard siswa kini menolak akun tanpa profil siswa (G15), jadi uji via absensi view
    // yang juga berada di grup rute siswa di bawah MaintenanceMiddleware.
    $student = Student::create([
        'user_id' => $siswa->id,
        'nis' => '9901',
        'participant_number' => 'PES-MAINT-01',
        'name' => 'Siswa Maint',
    ]);

    $response = $this->actingAs($siswa)
        ->withHeaders(['Accept' => 'application/json'])
        ->get(route('cbt.siswa.dashboard'));

    $response->assertStatus(503)
        ->assertJson(['maintenance' => true]);
});

test('MaintenanceMiddleware mengizinkan admin saat maintenance aktif', function () {
    setSetting(['maintenance_aktif' => true]);

    $admin = User::create([
        'name' => 'Admin',
        'username' => 'admin_maint',
        'email' => 'admin_maint@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('cbt.admin.dashboard'));

    $response->assertStatus(200);
});

test('MaintenanceMiddleware mengizinkan guru saat maintenance aktif (bypass role)', function () {
    setSetting(['maintenance_aktif' => true]);

    $guru = User::create([
        'name' => 'Guru',
        'username' => 'guru_maint',
        'email' => 'guru_maint@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $response = $this->actingAs($guru)
        ->get(route('cbt.admin.dashboard'));

    $response->assertStatus(200);
});

test('MaintenanceMiddleware tidak mengganggu saat maintenance nonaktif', function () {
    setSetting(['maintenance_aktif' => false]);

    $siswa = User::create([
        'name' => 'Siswa',
        'username' => 'siswa_maint2',
        'email' => 'siswa_maint2@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    Student::create([
        'user_id' => $siswa->id,
        'nis' => '9902',
        'participant_number' => 'PES-MAINT-02',
        'name' => 'Siswa Maint Dua',
    ]);

    $response = $this->actingAs($siswa)
        ->get(route('cbt.siswa.dashboard'));

    $response->assertStatus(200);
});

/* ------------------------------------------------------------------
 | AppSettingController::telegramTest
 ------------------------------------------------------------------ */

test('telegramTest gagal saat tidak ada token yang dikonfigurasi', function () {
    $admin = User::create([
        'name' => 'Admin',
        'username' => 'admin_tg',
        'email' => 'admin_tg@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin)
        ->post(route('cbt.admin.setting.telegram_test'));

    $response->assertStatus(200)
        ->assertJson(['success' => false])
        ->assertJsonFragment(['message' => 'Integrasi Telegram belum dikonfigurasi (token/chat id kosong).']);
});

test('telegramTest membutuhkan autentikasi admin', function () {
    $response = $this->post(route('cbt.admin.setting.telegram_test'));

    $response->assertStatus(302); // redirect ke login
});
