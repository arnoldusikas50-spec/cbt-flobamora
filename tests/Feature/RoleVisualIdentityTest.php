<?php

use App\Models\User;
use App\Support\StaffMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Penjaga identitas visual per peran
|--------------------------------------------------------------------------
| P0 memperkenalkan tiga kanal identitas tanpa memecah shell:
|   1. data-role di <html> (sumber token aksen),
|   2. chip peran di navbar (warna + ikon + LABEL),
|   3. aksi cepat dashboard yang wajib berasal dari menu peran itu sendiri.
|
| Yang dijaga di sini bukan "warnanya bagus", melainkan bahwa ketiga kanal
| benar-benar ter-render untuk keempat peran dan bahwa jalan pintas dashboard
| tidak pernah menawarkan modul yang tidak ada di menu peran (dulu pengawas
| mendapat tautan Bank Soal dari dashboard walau menunya tidak memuatnya).
*/

uses(RefreshDatabase::class);

function rvi_pengguna(string $role): User
{
    return User::create([
        'name' => 'Uji '.$role,
        'username' => 'rvi-'.$role,
        'email' => 'rvi-'.$role.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

test('setiap peran memasang data-role dan chip labelnya di halaman', function (string $role, string $label) {
    $user = rvi_pengguna($role);

    $html = $this->actingAs($user)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('data-role="'.$role.'"')
        ->and($html)->toContain('class="role-chip"')
        ->and($html)->toContain($label);
})->with([
    ['admin', 'Administrator'],
    ['guru', 'Guru'],
    ['panitia', 'Panitia'],
    ['pengawas', 'Pengawas'],
]);

test('aksi cepat dashboard selalu berasal dari menu peran', function (string $role) {
    $user = rvi_pengguna($role);
    $html = $this->actingAs($user)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    preg_match('/<nav[^>]*aria-label="Akses cepat"[^>]*>(.*?)<\/nav>/s', $html, $nav);
    expect($nav[1] ?? '')->not->toBe('');

    preg_match_all('/href="([^"]+)"/', $nav[1], $tautan);
    expect($tautan[1])->not->toBeEmpty();

    $menu = StaffMenu::tautan(StaffMenu::sections($user));

    foreach ($tautan[1] as $href) {
        expect($menu)->toContain(html_entity_decode($href));
    }
})->with(['admin', 'guru', 'panitia', 'pengawas']);

test('angka peserta sekolah tidak bocor ke pengawas', function () {
    $pengawas = rvi_pengguna('pengawas');
    $html = $this->actingAs($pengawas)->get(route('cbt.admin.dashboard'))->assertOk()->getContent();

    expect($html)->not->toContain('siswa terdaftar');
});
