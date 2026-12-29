<?php

use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use App\Support\KelengkapanProfilSiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function buatSiswaProfilTest(array $overrides = []): array
{
    $kelas = Classroom::create(['name' => 'X-1', 'level' => 'X']);

    $user = User::create([
        'name' => 'BUDI SANTOSO',
        'username' => 'siswa_profil_'.uniqid(),
        'email' => 'siswa_'.uniqid().'@sekolah.sch.id',
        'password' => bcrypt('secret123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $siswa = Student::create(array_merge([
        'user_id' => $user->id,
        'classroom_id' => $kelas->id,
        'nis' => '100'.random_int(100, 999),
        'name' => 'BUDI SANTOSO',
    ], $overrides));

    return [$user, $siswa];
}

test('siswa dengan profil belum lengkap melihat popup pemaksaan di beranda dan jadwal', function () {
    [$user, $siswa] = buatSiswaProfilTest();

    expect(KelengkapanProfilSiswa::kurang($siswa))
        ->toBe([
            'birth_place',
            'birth_date',
            'phone',
            'gender',
            'child_order',
            'total_siblings',
            'weight',
            'height',
            'distance_to_school',
            'travel_time',
        ]);

    $this->actingAs($user)
        ->get(route('cbt.siswa.dashboard'))
        ->assertOk()
        ->assertSee('id="wajib-profil-siswa"', false)
        ->assertSee('Lengkapi Profil Dulu', false)
        ->assertSee('Tempat lahir', false)
        ->assertSee('Tanggal lahir', false)
        ->assertSee('Nomor HP', false)
        ->assertSee('Jenis kelamin', false)
        ->assertSee(route('cbt.akun_siswa.index'), false);

    $this->actingAs($user)
        ->get(route('cbt.siswa.jadwal'))
        ->assertOk()
        ->assertSee('id="wajib-profil-siswa"', false);
});

test('popup pemaksaan disembunyikan di halaman akun siswa agar form bisa diisi', function () {
    [$user] = buatSiswaProfilTest();

    $this->actingAs($user)
        ->get(route('cbt.akun_siswa.index'))
        ->assertOk()
        ->assertDontSee('id="wajib-profil-siswa"', false)
        ->assertSee('Profil Anda belum lengkap', false);
});

test('popup pemaksaan hilang setelah siswa melengkapi profil wajib', function () {
    [$user, $siswa] = buatSiswaProfilTest();

    // Simpan parsial harus ditolak validasi server.
    $this->actingAs($user)
        ->post(route('cbt.akun_siswa.update_profile'), [
            'name' => 'BUDI SANTOSO',
            'birth_place' => 'Kupang',
            'birth_date' => '2009-05-14',
            'phone' => '081234567890',
            'gender' => 'L',
        ])
        ->assertSessionHasErrors([
            'child_order',
            'total_siblings',
            'weight',
            'height',
            'distance_to_school',
            'travel_time',
        ]);

    // Simpan lengkap (termasuk jumlah saudara = 0) harus lolos & menghilangkan popup.
    $this->actingAs($user)
        ->post(route('cbt.akun_siswa.update_profile'), [
            'name' => 'BUDI SANTOSO',
            'birth_place' => 'Kupang',
            'birth_date' => '2009-05-14',
            'phone' => '081234567890',
            'gender' => 'L',
            'child_order' => 1,
            'total_siblings' => 0,
            'weight' => 52.5,
            'height' => 165,
            'distance_to_school' => 3,
            'travel_time' => 15,
        ])
        ->assertRedirect();

    $siswa->refresh();
    expect(KelengkapanProfilSiswa::lengkap($siswa))->toBeTrue();

    $this->actingAs($user)
        ->get(route('cbt.siswa.dashboard'))
        ->assertOk()
        ->assertDontSee('id="wajib-profil-siswa"', false);
});
