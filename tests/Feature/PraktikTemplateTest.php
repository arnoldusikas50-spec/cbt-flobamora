<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

describe('PraktikTemplateController', function () {

    it('route cbt.praktik.templates.index terdaftar', function () {
        expect(Route::has('cbt.praktik.templates.index'))->toBeTrue();
    });

    it('route cbt.praktik.templates.create terdaftar', function () {
        expect(Route::has('cbt.praktik.templates.create'))->toBeTrue();
    });

    it('route cbt.praktik.templates.store terdaftar', function () {
        expect(Route::has('cbt.praktik.templates.store'))->toBeTrue();
    });

    it('route cbt.praktik.templates.show terdaftar', function () {
        expect(Route::has('cbt.praktik.templates.show'))->toBeTrue();
    });

    it('route cbt.praktik.templates.edit terdaftar', function () {
        expect(Route::has('cbt.praktik.templates.edit'))->toBeTrue();
    });

    it('route cbt.praktik.templates.update terdaftar', function () {
        expect(Route::has('cbt.praktik.templates.update'))->toBeTrue();
    });

    it('route cbt.praktik.templates.destroy terdaftar', function () {
        expect(Route::has('cbt.praktik.templates.destroy'))->toBeTrue();
    });

    it('route cbt.praktik.templates.generate_ai terdaftar', function () {
        expect(Route::has('cbt.praktik.templates.generate_ai'))->toBeTrue();
    });

    it('menolak tamu yang belum login', function () {
        $response = $this->get('/cbt/praktik/templates');
        $response->assertRedirect(route('login.admin'));
    });

    it('dapat diakses oleh admin', function () {
        $admin = User::create([
            'name' => 'Admin Praktik',
            'username' => 'adminpraktik',
            'email' => 'adminpraktik@sekolah.sch.id',
            'password' => bcrypt('secret'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get('/cbt/praktik/templates');
        $response->assertOk();
        $response->assertSee('Template Rubrik');
    });

    it('dapat diakses oleh guru', function () {
        $guru = User::create([
            'name' => 'Guru Praktik',
            'username' => 'gurupraktik',
            'email' => 'gurupraktik@sekolah.sch.id',
            'password' => bcrypt('secret'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $response = $this->actingAs($guru)->get('/cbt/praktik/templates');
        $response->assertOk();
    });

    it('dapat membuat template rubrik dengan kriteria dan skor', function () {
        $guru = User::create([
            'name' => 'Guru Penilai',
            'username' => 'gurupenilai_tpl',
            'email' => 'gurupenilai_tpl@sekolah.sch.id',
            'password' => bcrypt('secret'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $kriteria = [
            [
                'kode' => 'K01',
                'nama' => 'Persiapan Alat',
                'bobot' => 40,
                'deskripsi' => 'Alat dipersiapkan sesuai SOP',
                'levels' => [
                    ['level' => 1, 'nilai_min' => 0, 'nilai_max' => 69, 'nama_level' => 'Kurang'],
                    ['level' => 2, 'nilai_min' => 70, 'nilai_max' => 100, 'nama_level' => 'Baik'],
                ],
            ],
            [
                'kode' => 'K02',
                'nama' => 'Hasil Kerja',
                'bobot' => 60,
                'deskripsi' => 'Fungsi produk berjalan normal',
                'levels' => [
                    ['level' => 1, 'nilai_min' => 0, 'nilai_max' => 69, 'nama_level' => 'Kurang'],
                    ['level' => 2, 'nilai_min' => 70, 'nilai_max' => 100, 'nama_level' => 'Baik'],
                ],
            ],
        ];

        $response = $this->actingAs($guru)->postJson('/cbt/praktik/templates', [
            'nama_template' => 'Rubrik Perakitan PC',
            'deskripsi' => 'Rubrik untuk ujian kejuruan TKJ',
            'jenis_praktik' => 'hands_on',
            'is_public' => 1,
            'items_raw' => json_encode($kriteria),
        ]);

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'message' => 'Template rubrik berhasil disimpan',
        ]);

        $this->assertDatabaseHas('cbt_praktik_template_rubrik', [
            'nama_template' => 'Rubrik Perakitan PC',
            'jenis_praktik' => 'hands_on',
        ]);

        $this->assertDatabaseHas('cbt_praktik_template_rubrik_item', [
            'kode_kriteria' => 'K01',
            'nama_kriteria' => 'Persiapan Alat',
        ]);
    });

    it('dapat menghasilkan kriteria dengan AI generator', function () {
        $admin = User::create([
            'name' => 'Admin AI',
            'username' => 'admin_ai',
            'email' => 'admin_ai@sekolah.sch.id',
            'password' => bcrypt('secret'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->postJson('/cbt/praktik/templates/generate-ai', [
            'jenis_praktik' => 'coding',
            'topik' => 'Aplikasi Web Laravel',
        ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'nama_template',
                'deskripsi',
                'jenis_praktik',
                'items' => [
                    '*' => ['kode', 'nama', 'bobot', 'levels'],
                ],
            ],
        ]);
    });

    it('legacy redirect /cbtpraktik/templates berjalan', function () {
        $admin = User::create([
            'name' => 'Admin Redir',
            'username' => 'admin_redir',
            'email' => 'admin_redir@sekolah.sch.id',
            'password' => bcrypt('secret'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get('/cbtpraktik/templates');
        $response->assertRedirect(route('cbt.praktik.templates.index'));
    });
});
