<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('mengarahkan tamu area staf ke login admin/guru', function () {
    $this->get('/cbt/admin/dashboard')->assertRedirect(route('login.admin'));
    $this->get('/cbt/praktik/templates')->assertRedirect(route('login.admin'));
    $this->get('/cbtbanksoal')->assertRedirect(route('login.admin'));
});

it('mengarahkan tamu portal siswa ke login siswa', function () {
    $this->get('/cbt/siswa')->assertRedirect(route('login'));
    $this->get('/cbt/siswa/jadwal')->assertRedirect(route('login'));
    $this->get('/cbt/praktik-siswa')->assertRedirect(route('login'));
});

it('mengarahkan tamu area netral sesuai cookie portal terakhir', function () {
    $this->withCookie('cbt_login_portal', 'staff')
        ->get('/pengumuman')
        ->assertRedirect(route('login.admin'));

    $this->withCookie('cbt_login_portal', 'student')
        ->get('/pengumuman')
        ->assertRedirect(route('login'));
});

it('tamu area netral tanpa cookie diarahkan ke login siswa (default historis)', function () {
    $this->get('/pengumuman')->assertRedirect('/login');
});

it('login staf menanam cookie portal staff', function () {
    User::create([
        'name' => 'Admin Portal',
        'username' => 'adminportal',
        'email' => 'adminportal@sekolah.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $response = $this->post(route('login'), [
        'identifier' => 'adminportal',
        'password' => 'password123',
        'role_type' => 'staff',
    ]);

    $response->assertCookie('cbt_login_portal');
});

it('login siswa menanam cookie portal student', function () {
    User::create([
        'name' => 'Siswa Portal',
        'username' => 'siswaportal',
        'email' => 'siswaportal@siswa.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $response = $this->post(route('login'), [
        'identifier' => 'siswaportal',
        'password' => 'password123',
        'role_type' => 'student',
    ]);

    $response->assertCookie('cbt_login_portal');
});

it('staf yang sesinya habis diarahkan ke login admin walau bagiannya netral', function () {
    $response = $this->withCookie('cbt_login_portal', 'staff')->get('/');

    $response->assertRedirect(route('login.admin'));
});
