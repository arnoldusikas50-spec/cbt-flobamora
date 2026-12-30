<?php

use App\Models\Kepanitiaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin can create SK panitia with default template, manage anggota/susunan/pengawas, and download PDF', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->post(route('cbt.admin.kepanitiaan.store'), [
            'judul_sk' => 'Panitia Sumatif Akhir Semester (SAS)',
            'nomor_sk' => '423.7/158/SMAN2.AT/XI/2026',
            'singkatan_kegiatan' => 'SAS-BK',
        ])
        ->assertRedirect();

    $sk = Kepanitiaan::firstOrFail();
    expect($sk->menimbang)->toBeArray()->not->toBeEmpty()
        ->and($sk->mengingat)->toBeArray()->not->toBeEmpty()
        ->and($sk->susunan()->count())->toBe(12);

    // Tambah anggota panitia (Lampiran I)
    $this->actingAs($admin)
        ->post(route('cbt.admin.kepanitiaan.anggota.store', $sk->id), [
            'nama' => 'Eni Adriana Nepa Rassi, S.Pd.',
            'nip_nuptk' => '197904082008012028',
            'jabatan_kedinasan' => 'Kepala Sekolah',
            'status_kepegawaian' => 'PNS',
        ])
        ->assertRedirect();

    expect($sk->anggota()->count())->toBe(1);

    // Salin anggota ke daftar pengawas (Lampiran III)
    $this->actingAs($admin)
        ->post(route('cbt.admin.kepanitiaan.pengawas.sync', $sk->id))
        ->assertRedirect();

    expect($sk->pengawas()->count())->toBe(1);

    // Download PDF SK lengkap (Batang Tubuh + Lampiran I–III)
    $pdfRes = $this->actingAs($admin)
        ->get(route('cbt.admin.kepanitiaan.pdf', $sk->id))
        ->assertOk();

    expect($pdfRes->headers->get('content-type'))->toContain('application/pdf');
});

test('guru and siswa cannot access SK kepanitiaan module', function () {
    $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
    $siswa = User::factory()->create(['role' => 'siswa', 'is_active' => true]);

    $this->actingAs($guru)
        ->get(route('cbt.admin.kepanitiaan.index'))
        ->assertForbidden();

    $this->actingAs($siswa)
        ->get(route('cbt.admin.kepanitiaan.index'))
        ->assertForbidden();
});
