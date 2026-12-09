<?php

use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulTemplate;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Kanvas A4 di halaman generator memakai partial dokumen yang sama,
 * jadi halaman embed harus bisa dirender untuk modul milik guru.
 */
test('halaman kanvas A4 menampilkan dokumen nyata modul', function () {
    School::create(['name' => 'SMAN Uji', 'jenjang' => 'SMA', 'menit_per_jp' => 45, 'maks_jp_per_pertemuan' => 5]);
    $subject = Subject::create(['code' => 'IPA', 'name' => 'IPA', 'short_name' => 'IPA', 'kktp' => 75]);
    $model = ModelPembelajaran::create([
        'kode' => 'pbl',
        'nama' => 'Problem Based Learning',
        'sintaks' => [['urutan' => 1, 'nama' => 'Orientasi', 'pengalaman' => ['memahami'], 'bobot_waktu' => 100]],
        'diverifikasi' => true,
    ]);
    $template = ModulTemplate::create([
        'kode' => 'ma-klasik',
        'nama' => 'Modul Ajar Klasik',
        'struktur' => ['bagian' => [['kunci' => 'lamp_materi', 'judul' => 'Lampiran Materi', 'sumber' => 'ai']]],
        'aktif' => true,
    ]);

    $user = User::create([
        'name' => 'Guru Uji',
        'username' => 'guruuji',
        'email' => 'guruuji@test.id',
        'password' => bcrypt('x'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $teacher = Teacher::create(['user_id' => $user->id, 'name' => 'Guru Uji']);

    $tp = TujuanPembelajaran::create([
        'teacher_id' => $teacher->id,
        'mapel_id' => $subject->id,
        'kode' => 'IPA-10-01',
        'deskripsi' => 'Menganalisis unsur cuaca dan iklim.',
        'jp' => 2,
        'status' => 'approved',
        'is_active' => true,
    ]);

    $modul = ModulAjar::create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'model_pembelajaran_id' => $model->id,
        'modul_template_id' => $template->id,
        'judul' => 'Cuaca dan Iklim',
        'fase' => 'E',
        'tingkat' => '10',
        'kktp' => 75,
        'status' => 'review',
        'bagian' => [
            'refleksi' => ['guru' => ['Apa yang berhasil?'], 'murid' => ['Apa yang kamu pelajari?']],
            'glosarium' => [['istilah' => 'Iklim', 'definisi' => 'Rata-rata cuaca jangka panjang.']],
        ],
    ]);
    $modul->modulTp()->create(['tujuan_pembelajaran_id' => $tp->id, 'urutan' => 1, 'jp_atp' => 2]);
    $modul->lampiran()->create([
        'jenis' => 'materi',
        'judul' => 'Lampiran 2 Materi Ajar',
        'isi' => ['bagian' => [['judul' => 'Unsur Cuaca', 'paragraf' => ['Cuaca adalah keadaan atmosfer harian.']]]],
    ]);

    $res = $this->actingAs($user)->get(route('cbt.guru.modul_ajar.canvas', $modul));

    $res->assertOk()
        ->assertSee('MODUL AJAR', false)
        ->assertSee('Cuaca dan Iklim', false)
        ->assertSee('id="bagian-identitas"', false)
        ->assertSee('id="lampiran-2"', false)
        ->assertSee('Rata-rata cuaca jangka panjang.', false);
});
