<?php

use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulTemplate;
use App\Models\Kurikulum\Referensi;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guru dapat membuat modul ajar, guru lain ditolak 403, dan revisi membuat versi baru', function () {
    School::create(['name' => 'SMAN 2 Amfoang Timur', 'jenjang' => 'SMA', 'menit_per_jp' => 45, 'maks_jp_per_pertemuan' => 5]);
    $subject = Subject::create(['code' => 'EKO', 'name' => 'Ekonomi', 'short_name' => 'EKO', 'kktp' => 75]);

    $model = ModelPembelajaran::create([
        'kode' => 'pjbl',
        'nama' => 'PjBL',
        'sintaks' => [
            ['urutan' => 1, 'nama' => 'Pertanyaan mendasar', 'pengalaman' => ['memahami'], 'bobot_waktu' => 50],
            ['urutan' => 2, 'nama' => 'Evaluasi', 'pengalaman' => ['merefleksi'], 'bobot_waktu' => 50],
        ],
        'diverifikasi' => true,
    ]);

    $template = ModulTemplate::create([
        'kode' => 'pm-ubd',
        'nama' => 'UbD',
        'struktur' => ['bagian' => [['kunci' => 'identitas', 'judul' => 'Identitas']]],
        'aktif' => true,
    ]);

    Referensi::create(['subject_id' => $subject->id, 'jenis' => 'regulasi', 'sitasi' => 'BSKAP 2025', 'diverifikasi' => true]);

    $userA = User::create(['name' => 'Guru A', 'username' => 'gurua', 'email' => 'gurua@test.id', 'password' => bcrypt('x'), 'role' => 'guru', 'is_active' => true]);
    $guruA = Teacher::create(['user_id' => $userA->id, 'name' => 'Guru A']);

    $userB = User::create(['name' => 'Guru B', 'username' => 'gurub', 'email' => 'gurub@test.id', 'password' => bcrypt('x'), 'role' => 'guru', 'is_active' => true]);
    Teacher::create(['user_id' => $userB->id, 'name' => 'Guru B']);

    $tp = TujuanPembelajaran::create([
        'teacher_id' => $guruA->id,
        'mapel_id' => $subject->id,
        'kode' => 'EKO-10-01',
        'deskripsi' => 'Murid dapat menganalisis fenomena ekonomi lokal.',
        'jp' => 4,
        'status' => 'approved',
        'is_active' => true,
    ]);

    $res = $this->actingAs($userA)->postJson('/cbt/modul-ajar', [
        'subject_id' => $subject->id,
        'model_pembelajaran_id' => $model->id,
        'modul_template_id' => $template->id,
        'judul' => 'Proyek Fenomena Ekonomi',
        'blok_jadwal' => [2, 2],
        'tp_ids' => [$tp->id],
    ]);

    $res->assertCreated();
    $modulId = $res->json('modul.id');

    $this->actingAs($userB)->getJson("/cbt/modul-ajar/{$modulId}")->assertForbidden();

    $modul = ModulAjar::findOrFail($modulId);
    $modul->update(['status' => 'disahkan', 'kode_dokumen' => 'MA/EKO/X/2026/0001-v1']);

    $rev = $this->actingAs($userA)->postJson("/cbt/modul-ajar/{$modulId}/revisi");
    $rev->assertCreated()->assertJsonPath('modul.versi', 2);
});

test('daftar modul mengarah ke generator, bukan modal form kedua', function () {
    ModelPembelajaran::create([
        'kode' => 'pjbl',
        'nama' => 'PjBL',
        'sintaks' => [['urutan' => 1, 'nama' => 'Pertanyaan mendasar', 'pengalaman' => ['memahami'], 'bobot_waktu' => 100]],
        'diverifikasi' => true,
    ]);
    ModulTemplate::create([
        'kode' => 'pm-ubd',
        'nama' => 'UbD',
        'struktur' => ['bagian' => [['kunci' => 'identitas', 'judul' => 'Identitas']]],
        'aktif' => true,
    ]);

    $user = User::create(['name' => 'Guru Index', 'username' => 'guruindex', 'email' => 'guruindex@test.id', 'password' => bcrypt('x'), 'role' => 'guru', 'is_active' => true]);
    Teacher::create(['user_id' => $user->id, 'name' => 'Guru Index']);

    $this->actingAs($user)
        ->get(route('cbt.guru.modul_ajar.index'))
        ->assertOk()
        ->assertSee('Buat Modul Ajar Baru')
        ->assertSee('/cbt/modul-ajar/generator', false)
        // Form pembuatan kedua sudah dihapus; satu-satunya jalur adalah generator.
        ->assertDontSee('Buat Modul Ajar / RPM Baru');
});
