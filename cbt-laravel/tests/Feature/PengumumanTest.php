<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

/**
 * Tests for Pengumuman module
 * Port dari CI4 Pengumuman Controller
 */

describe('PengumumanController', function () {

    it('route cbt.pengumuman.index terdaftar', function () {
        expect(Route::has('cbt.pengumuman.index'))->toBeTrue();
    });

    it('route cbt.pengumuman.store terdaftar', function () {
        expect(Route::has('cbt.pengumuman.store'))->toBeTrue();
    });

    it('route cbt.pengumuman.getComments terdaftar', function () {
        expect(Route::has('cbt.pengumuman.getComments'))->toBeTrue();
    });

    it('route cbt.pengumuman.komentar terdaftar', function () {
        expect(Route::has('cbt.pengumuman.komentar'))->toBeTrue();
    });

    it('route cbt.pengumuman.toggleLike terdaftar', function () {
        expect(Route::has('cbt.pengumuman.toggleLike'))->toBeTrue();
    });

    it('halaman pengumuman menolak tamu', function () {
        $response = $this->get('/cbt/pengumuman');
        $response->assertRedirect('/login');
    });

    it('store pengumuman ditolak non-admin', function () {
        $guru = User::create([
            'name'      => 'Guru Test',
            'username'  => 'gurutest',
            'email'     => 'guru@test.sch.id',
            'password'  => bcrypt('secret'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $response = $this->actingAs($guru)->postJson('/cbt/pengumuman', [
            'text'   => 'Test pengumuman',
            'kepada' => ['guru'],
        ]);

        // Guru tidak boleh buat pengumuman
        $response->assertStatus(403);
        expect($response->json('status'))->toBeFalse();
    });

    it('destroy pengumuman ditolak non-admin', function () {
        $guru = User::create([
            'name'      => 'Guru Test 2',
            'username'  => 'gurutest2',
            'email'     => 'guru2@test.sch.id',
            'password'  => bcrypt('secret'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $response = $this->actingAs($guru)->deleteJson('/cbt/pengumuman/999');
        $response->assertStatus(403);
    });

    it('view blade pengumuman.index ada', function () {
        expect(view()->exists('pengumuman.index'))->toBeTrue();
    });

    it('legacy redirect /pengumuman berjalan', function () {
        $admin = User::create([
            'name'      => 'Admin Test',
            'username'  => 'admintest',
            'email'     => 'admin@test.sch.id',
            'password'  => bcrypt('secret'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get('/pengumuman');
        $response->assertRedirect(route('cbt.pengumuman.index'));
    });
});
