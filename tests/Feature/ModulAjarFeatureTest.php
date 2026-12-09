<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulTemplate;
use App\Models\Kurikulum\Referensi;
use App\Models\Kurikulum\SebaranMateri;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Kurikulum\ModulAjarPromptBuilder;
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

test('menolak sebaran milik guru lain dan TP yang tidak aktif', function () {
    $subject = Subject::create(['code' => 'EKO', 'name' => 'Ekonomi', 'short_name' => 'EKO', 'kktp' => 75]);

    $model = ModelPembelajaran::create([
        'kode' => 'pjbl',
        'nama' => 'PjBL',
        'sintaks' => [],
        'diverifikasi' => true,
    ]);

    $template = ModulTemplate::create([
        'kode' => 'pm-ubd',
        'nama' => 'UbD',
        'struktur' => [],
        'aktif' => true,
    ]);

    $userA = User::create(['name' => 'Guru A', 'username' => 'gurua2', 'email' => 'gurua2@test.id', 'password' => bcrypt('x'), 'role' => 'guru', 'is_active' => true]);
    $guruA = Teacher::create(['user_id' => $userA->id, 'name' => 'Guru A']);

    $userB = User::create(['name' => 'Guru B', 'username' => 'gurub2', 'email' => 'gurub2@test.id', 'password' => bcrypt('x'), 'role' => 'guru', 'is_active' => true]);
    $guruB = Teacher::create(['user_id' => $userB->id, 'name' => 'Guru B']);

    $tpAktif = TujuanPembelajaran::create([
        'teacher_id' => $guruA->id,
        'mapel_id' => $subject->id,
        'kode' => 'EKO-10-01',
        'deskripsi' => 'TP aktif dan disetujui.',
        'jp' => 4,
        'status' => 'approved',
        'is_active' => true,
    ]);

    $tpNonaktif = TujuanPembelajaran::create([
        'teacher_id' => $guruA->id,
        'mapel_id' => $subject->id,
        'kode' => 'EKO-10-02',
        'deskripsi' => 'TP sudah dinonaktifkan.',
        'jp' => 4,
        'status' => 'approved',
        'is_active' => false,
    ]);

    $sebaranB = SebaranMateri::create([
        'kode_sebaran' => 'SEB-EKO-2026-9001',
        'nama_dokumen' => 'Sebaran Guru B',
        'teacher_id' => $guruB->id,
        'subject_id' => $subject->id,
    ]);

    $payload = [
        'subject_id' => $subject->id,
        'model_pembelajaran_id' => $model->id,
        'modul_template_id' => $template->id,
        'judul' => 'Modul Uji Relasi',
        'blok_jadwal' => [2],
    ];

    $this->actingAs($userA)
        ->postJson('/cbt/modul-ajar', $payload + ['tp_ids' => [$tpAktif->id], 'sebaran_id' => $sebaranB->id])
        ->assertStatus(422);

    $this->actingAs($userA)
        ->postJson('/cbt/modul-ajar', $payload + ['tp_ids' => [$tpNonaktif->id]])
        ->assertStatus(422);

    $modulRes = $this->actingAs($userA)
        ->postJson('/cbt/modul-ajar', $payload + ['tp_ids' => [$tpAktif->id]])
        ->assertCreated();

    $tahun = AcademicYear::create(['year' => '2026/2027', 'name' => '2026/2027', 'is_active' => true]);
    $ganjil = AcademicSemester::create(['academic_year_id' => $tahun->id, 'semester' => 'ganjil', 'is_active' => true]);
    $genap = AcademicSemester::create(['academic_year_id' => $tahun->id, 'semester' => 'genap', 'is_active' => false]);

    $tpAktif->update([
        'academic_year_id' => $tahun->id,
        'academic_semester_id' => $ganjil->id,
        'tingkat' => '10',
        'fase' => 'E',
    ]);

    // Kode TP tidak unik lintas semester: prefill generator harus memilih baris
    // pada semester dokumen, bukan kembarannya di semester lain.
    TujuanPembelajaran::create([
        'teacher_id' => $guruA->id,
        'mapel_id' => $subject->id,
        'academic_year_id' => $tahun->id,
        'academic_semester_id' => $genap->id,
        'tingkat' => '10',
        'fase' => 'E',
        'kode' => $tpAktif->kode,
        'deskripsi' => 'TP kembar di semester lain.',
        'status' => 'approved',
        'is_active' => true,
    ]);

    $sebaranA = SebaranMateri::create([
        'kode_sebaran' => 'SEB-EKO-2026-9002',
        'nama_dokumen' => 'Sebaran Guru A',
        'teacher_id' => $guruA->id,
        'subject_id' => $subject->id,
        'academic_year_id' => $tahun->id,
        'academic_semester_id' => $ganjil->id,
        'fase' => 'E',
        'tingkat' => '10',
        'materi_units' => [[
            'urutan' => 1,
            'nama_unit' => 'Unit Kembar',
            'alokasi_jp' => 8,
            'jumlah_pertemuan' => 2,
            'tp_ids' => [$tpAktif->id],
            'daftar_tp' => [['kode' => $tpAktif->kode, 'deskripsi' => $tpAktif->deskripsi]],
        ]],
    ]);

    $res = $this->actingAs($userA)
        ->get(route('cbt.guru.modul_ajar.generator', ['sebaran_id' => $sebaranA->id, 'unit' => 0]))
        ->assertOk();

    expect($res->viewData('sebaranPrefill')['tp_ids'])->toBe([(string) $tpAktif->id]);

    // Modul menyimpan semester 0, tetapi TP utamanya punya semester: prasyarat
    // harus tetap dicari pada semester efektif TP, bukan pada 0.
    $prasyarat = TujuanPembelajaran::create([
        'teacher_id' => $guruA->id,
        'mapel_id' => $subject->id,
        'academic_year_id' => $tahun->id,
        'academic_semester_id' => $ganjil->id,
        'tingkat' => '10',
        'fase' => 'E',
        'kode' => 'EKO-10-00',
        'deskripsi' => 'TP prasyarat sebelum topik ini.',
        'urutan' => 1,
        'status' => 'approved',
        'is_active' => true,
    ]);
    $tpAktif->update(['urutan' => 2]);

    $modul = ModulAjar::with('modulTp.tujuanPembelajaran')->findOrFail($modulRes->json('modul.id'));
    $prompt = (new ModulAjarPromptBuilder())->unitMateri($modul)[1];

    expect($prompt)->toContain($prasyarat->kode);
});
