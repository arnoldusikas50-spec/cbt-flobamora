<?php

use App\Models\Classroom;
use App\Models\DapodikLog;
use App\Models\DapodikSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\DapodikSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->setting = DapodikSetting::instance();
    $this->setting->update([
        'server_url' => 'http://localhost:5774',
        'npsn' => '20301234',
        'secret_token' => 'token-uji',
        'semester_id' => '20261',
        'is_active' => true,
        'auto_sync' => true,
    ]);

    $this->service = app(DapodikSyncService::class);
});

function guruDapodik(array $overrides = []): array
{
    return array_merge([
        'ptk_id' => 'PTK-1',
        'nama' => 'Budi Santoso',
        'nip' => '198701012010011001',
        'nuptk' => '1234567890123456',
        'nik' => '3273010101870001',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Bandung',
        'tanggal_lahir' => '1987-01-01',
        'agama_id_str' => 'Islam',
        'jabatan_ptk_id_str' => 'Guru Mata Pelajaran',
        'alamat_jalan' => 'Jl. Merdeka 1',
        'nomor_telepon_seluler' => '081234567890',
        'email' => 'budi@sekolah.sch.id',
    ], $overrides);
}

test('sync gtk meng-upsert guru berdasarkan ptk_id dan idempoten', function () {
    Http::fake([
        '*/WebService/getGtk*' => Http::sequence()
            ->push(['rows' => [guruDapodik()]])
            ->push(['rows' => [guruDapodik(['nama' => 'Budi Santoso, S.Pd'])]]),
    ]);

    $first = $this->service->sync('gtk', $this->setting);

    expect($first['status'])->toBeTrue()
        ->and($first['processed'])->toBe(1)
        ->and($first['added'])->toBe(1)
        ->and($first['updated'])->toBe(0);

    $teacher = Teacher::where('dapodik_id', 'PTK-1')->first();
    expect($teacher)->not->toBeNull()
        ->and($teacher->name)->toBe('BUDI SANTOSO')
        ->and($teacher->nip)->toBe('198701012010011001')
        ->and($teacher->gender)->toBe('L')
        ->and($teacher->religion)->toBe('Islam')
        ->and($teacher->level)->toBe('Guru Mata Pelajaran')
        ->and($teacher->birth_date?->format('Y-m-d'))->toBe('1987-01-01')
        ->and($teacher->sync_uuid)->toBe('PTK-1');

    // Putaran kedua memakai respons berikutnya: satu baris diperbarui, bukan digandakan.
    $second = $this->service->sync('gtk', $this->setting);

    expect($second['status'])->toBeTrue()
        ->and($second['added'])->toBe(0)
        ->and($second['updated'])->toBe(1)
        ->and(Teacher::count())->toBe(1)
        ->and(Teacher::first()->name)->toBe('BUDI SANTOSO, S.PD');
});

test('sync gtk mengadopsi guru lokal lama tanpa dapodik_id berdasarkan nip', function () {
    $lokal = Teacher::create([
        'name' => 'Budi Santoso',
        'nip' => '198701012010011001',
    ]);

    Http::fake([
        '*/WebService/getGtk*' => Http::response(['rows' => [guruDapodik()]]),
    ]);

    $result = $this->service->sync('gtk', $this->setting);

    expect($result['status'])->toBeTrue()
        ->and($result['added'])->toBe(0)
        ->and($result['updated'])->toBe(1)
        ->and(Teacher::count())->toBe(1);

    $guru = Teacher::firstOrFail();
    expect($guru->id)->toBe($lokal->id)
        ->and($guru->dapodik_id)->toBe('PTK-1')
        ->and($guru->nuptk)->toBe('1234567890123456')
        ->and($guru->religion)->toBe('Islam');
});

test('sync gtk mengadopsi guru lokal bergelar berdasarkan nama tanpa gelar', function () {
    $lokal = Teacher::create([
        'name' => 'Budi Santoso, S.Pd',
        'nip' => 'TMP_1',
    ]);

    Http::fake([
        '*/WebService/getGtk*' => Http::response(['rows' => [guruDapodik()]]),
    ]);

    $result = $this->service->sync('gtk', $this->setting);

    expect($result['status'])->toBeTrue()
        ->and($result['added'])->toBe(0)
        ->and($result['updated'])->toBe(1)
        ->and(Teacher::count())->toBe(1);

    $guru = Teacher::firstOrFail();
    expect($guru->id)->toBe($lokal->id)
        ->and($guru->dapodik_id)->toBe('PTK-1')
        ->and($guru->name)->toBe('BUDI SANTOSO');
});

test('sync peserta didik mengadopsi siswa lokal lama tanpa dapodik_id berdasarkan nisn', function () {
    $lokal = Student::create([
        'name' => 'Ani Lestari',
        'nis' => '2026001',
        'nisn' => '0071234567',
    ]);

    Http::fake([
        '*/WebService/getPesertaDidik*' => Http::response(['rows' => [[
            'peserta_didik_id' => 'PD-1',
            'nama' => 'Ani Lestari',
            'nipd' => '2026001',
            'nisn' => '0071234567',
            'nik' => '3273015507080002',
            'jenis_kelamin' => 'P',
            'agama_id_str' => 'Islam',
        ]]]),
    ]);

    $result = $this->service->sync('pesertadidik', $this->setting);

    expect($result['status'])->toBeTrue()
        ->and($result['added'])->toBe(0)
        ->and($result['updated'])->toBe(1)
        ->and(Student::count())->toBe(1);

    $siswa = Student::firstOrFail();
    expect($siswa->id)->toBe($lokal->id)
        ->and($siswa->dapodik_id)->toBe('PD-1')
        ->and($siswa->nik)->toBe('3273015507080002')
        ->and($siswa->religion)->toBe('Islam');
});

test('sync peserta didik memulihkan siswa yang sudah di-soft-delete', function () {
    $lokal = Student::create([
        'name' => 'Ani Lestari',
        'nis' => '2026002',
        'nisn' => '0071234599',
    ]);
    $lokal->delete();

    expect(Student::where('nis', '2026002')->exists())->toBeFalse();

    Http::fake([
        '*/WebService/getPesertaDidik*' => Http::response(['rows' => [[
            'peserta_didik_id' => 'PD-2',
            'nama' => 'Ani Lestari',
            'nipd' => '2026002',
            'nisn' => '0071234599',
            'jenis_kelamin' => 'P',
            'agama_id_str' => 'Islam',
        ]]]),
    ]);

    $result = $this->service->sync('pesertadidik', $this->setting);

    expect($result['status'])->toBeTrue()
        ->and($result['added'])->toBe(0)
        ->and($result['updated'])->toBe(1)
        ->and(Student::withTrashed()->where('nis', '2026002')->count())->toBe(1);

    $siswa = Student::where('nis', '2026002')->first();
    expect($siswa)->not->toBeNull()
        ->and($siswa->id)->toBe($lokal->id)
        ->and($siswa->dapodik_id)->toBe('PD-2')
        ->and($siswa->gender)->toBe('P');
});

test('sync all menarik rombel lebih dulu lalu menautkan peserta didik ke kelasnya', function () {
    Http::fake([
        '*/WebService/getGtk*' => Http::response(['rows' => [guruDapodik()]]),
        '*/WebService/getRombonganBelajar*' => Http::response(['rows' => [[
            'rombongan_belajar_id' => 'ROMBEL-1',
            'nama' => 'X RPL 1',
            'tingkat_pendidikan_id' => '10',
            'semester_id' => '20261',
            'ptk_id' => 'PTK-1',
            'pembelajaran' => [[
                'mata_pelajaran_id' => 'MP-1',
                'nama_mata_pelajaran' => 'Matematika',
                'kode_mata_pelajaran' => 'MAT',
                'ptk_id' => 'PTK-1',
            ]],
        ]]]),
        '*/WebService/getPesertaDidik*' => Http::response(['rows' => [[
            'peserta_didik_id' => 'PD-1',
            'nama' => 'Ani Lestari',
            'nipd' => '2026001',
            'nisn' => '0071234567',
            'nik' => '3273015507080002',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2008-05-04',
            'agama_id_str' => 'Islam',
            'nama_ayah' => 'Ahmad',
            'nama_ibu' => 'Siti',
            'tanggal_masuk_sekolah' => '2026-07-01',
            'sekolah_asal' => 'SMP Negeri 1',
            'anak_keberapa' => '2',
            'rombongan_belajar_id' => 'ROMBEL-1',
            'nama_rombel' => 'X RPL 1',
        ]]]),
    ]);

    $result = $this->service->sync('all', $this->setting);

    expect($result['status'])->toBeTrue()
        ->and($result['processed'])->toBe(4)
        ->and($result['added'])->toBe(4);

    $classroom = Classroom::where('sync_uuid', 'ROMBEL-1')->first();
    expect($classroom)->not->toBeNull()
        ->and($classroom->name)->toBe('X RPL 1')
        ->and($classroom->level)->toBe('10');

    $student = Student::where('dapodik_id', 'PD-1')->first();
    expect($student)->not->toBeNull()
        ->and($student->name)->toBe('ANI LESTARI')
        ->and($student->nis)->toBe('2026001')
        ->and($student->gender)->toBe('P')
        ->and($student->religion)->toBe('Islam')
        ->and($student->classroom_id)->toBe($classroom->id)
        ->and($student->initial_class)->toBe('X RPL 1')
        ->and($student->entry_year)->toBe('2026-07-01')
        ->and($student->previous_school)->toBe('SMP Negeri 1')
        ->and($student->child_order)->toBe(2);

    $subject = Subject::where('sync_uuid', 'MP-1')->first();
    expect($subject)->not->toBeNull()
        ->and($subject->name)->toBe('Matematika')
        ->and($subject->code)->toBe('MAT');

    // Relasi pembelajaran mengisi wali kelas dan penugasan mapel guru.
    $teacher = Teacher::where('dapodik_id', 'PTK-1')->first();
    expect($teacher)->not->toBeNull()
        ->and($teacher->classroom_id)->toBe($classroom->id)
        ->and($teacher->assignments['mapel_kelas'])->toHaveCount(1)
        ->and($teacher->assignments['mapel_kelas'][0]['id_mapel'])->toBe($subject->id)
        ->and($teacher->assignments['mapel_kelas'][0]['kelas'])->toBe([$classroom->name])
        ->and($teacher->assignments['mapel_kelas'][0]['kelas_id'])->toBe([$classroom->id]);

    expect(DapodikLog::where('status', 'sukses')->count())->toBe(4);
    expect($this->setting->fresh()->last_sync_at)->not->toBeNull();

    // Rombongan belajar memakai semester yang tersimpan di konfigurasi.
    Http::assertSent(fn ($request) => str_contains($request->url(), 'getRombonganBelajar')
        && str_contains($request->url(), 'semester_id=20261'));

    // Mapel dibaca dari respons rombel yang sama, bukan request kedua.
    Http::assertSentCount(3);
});

test('sync all dua kali memperbarui data tanpa menggandakan baris', function () {
    $responses = [
        '*/WebService/getGtk*' => Http::response(['rows' => [guruDapodik()]]),
        '*/WebService/getRombonganBelajar*' => Http::response(['rows' => [[
            'rombongan_belajar_id' => 'ROMBEL-1',
            'nama' => 'X RPL 1',
            'tingkat_pendidikan_id' => '10',
            'pembelajaran' => [[
                'mata_pelajaran_id' => 'MP-1',
                'nama_mata_pelajaran' => 'Matematika',
                'kode_mata_pelajaran' => 'MAT',
            ]],
        ]]]),
        '*/WebService/getPesertaDidik*' => Http::response(['rows' => [[
            'peserta_didik_id' => 'PD-1',
            'nama' => 'Ani Lestari',
            'rombongan_belajar_id' => 'ROMBEL-1',
        ]]]),
    ];

    Http::fake($responses);
    $this->service->sync('all', $this->setting);

    Http::fake($responses);
    $second = $this->service->sync('all', $this->setting);

    expect($second['status'])->toBeTrue()
        ->and($second['added'])->toBe(0)
        ->and($second['updated'])->toBe(4)
        ->and(Teacher::count())->toBe(1)
        ->and(Classroom::count())->toBe(1)
        ->and(Subject::count())->toBe(1)
        ->and(Student::count())->toBe(1);
});

test('kegagalan HTTP dicatat gagal dan tidak memperbarui last_sync_at', function () {
    Http::fake([
        '*/WebService/getGtk*' => Http::response('Server sedang sibuk', 503),
    ]);

    $result = $this->service->sync('gtk', $this->setting);

    expect($result['status'])->toBeFalse()
        ->and($result['message'])->toContain('503');

    $this->assertDatabaseHas('dapodik_logs', [
        'entity' => 'gtk',
        'status' => 'gagal',
    ]);

    expect(Teacher::count())->toBe(0)
        ->and($this->setting->fresh()->last_sync_at)->toBeNull();
});

test('token kosong gagal jujur tanpa memanggil server', function () {
    $this->setting->update(['secret_token' => null]);
    Http::fake();

    $result = $this->service->sync('all', $this->setting);

    expect($result['status'])->toBeFalse()
        ->and($result['message'])->toContain('Token Web Service');

    Http::assertNothingSent();

    $this->assertDatabaseHas('dapodik_logs', [
        'entity' => 'all',
        'status' => 'gagal',
    ]);
});

test('integrasi nonaktif tidak menjalankan sinkronisasi', function () {
    $this->setting->update(['is_active' => false]);
    Http::fake();

    $result = $this->service->sync('gtk', $this->setting);

    expect($result['status'])->toBeFalse()
        ->and($result['message'])->toContain('nonaktif');

    Http::assertNothingSent();
});

test('entitas tidak dikenal ditolak tanpa menyentuh jaringan', function () {
    Http::fake();

    $result = $this->service->sync('mock', $this->setting);

    expect($result['status'])->toBeFalse()
        ->and($result['message'])->toContain('tidak dikenal');

    Http::assertNothingSent();

    $this->assertDatabaseHas('dapodik_logs', [
        'entity' => 'mock',
        'status' => 'gagal',
    ]);
});

test('alias nama entitas dari layar dapodik diterima', function () {
    Http::fake([
        '*/WebService/getPesertaDidik*' => Http::response(['rows' => []]),
    ]);

    $result = $this->service->sync('pesertaDidik', $this->setting);

    expect($result['status'])->toBeTrue();

    Http::assertSent(fn ($request) => str_contains($request->url(), 'getPesertaDidik'));

    $this->assertDatabaseHas('dapodik_logs', [
        'entity' => 'pesertadidik',
        'status' => 'sukses',
    ]);
});

test('sync mapel mengambil pembelajaran unik dari seluruh rombel', function () {
    Http::fake([
        '*/WebService/getRombonganBelajar*' => Http::response(['rows' => [
            [
                'rombongan_belajar_id' => 'ROMBEL-1',
                'nama' => 'X RPL 1',
                'pembelajaran' => [
                    ['mata_pelajaran_id' => 'MP-1', 'nama_mata_pelajaran' => 'Matematika', 'kode_mata_pelajaran' => 'MAT'],
                    ['mata_pelajaran_id' => 'MP-2', 'nama_mata_pelajaran' => 'Bahasa Indonesia', 'kode_mata_pelajaran' => 'BIND'],
                ],
            ],
            [
                'rombongan_belajar_id' => 'ROMBEL-2',
                'nama' => 'X RPL 2',
                'pembelajaran' => [
                    // Mapel yang sama di rombel lain tidak boleh dihitung dua kali.
                    ['mata_pelajaran_id' => 'MP-1', 'nama_mata_pelajaran' => 'Matematika', 'kode_mata_pelajaran' => 'MAT'],
                    ['mata_pelajaran_id' => 'MP-3', 'nama_mata_pelajaran' => 'Pemrograman', 'kode_mata_pelajaran' => 'PEM'],
                ],
            ],
        ]]),
    ]);

    $result = $this->service->sync('mapel', $this->setting);

    expect($result['status'])->toBeTrue()
        ->and($result['processed'])->toBe(3)
        ->and($result['added'])->toBe(3)
        ->and($result['skipped'])->toBe(0)
        ->and(Subject::count())->toBe(3);

    $matematika = Subject::where('sync_uuid', 'MP-1')->first();
    expect($matematika)->not->toBeNull()
        ->and($matematika->name)->toBe('Matematika')
        ->and($matematika->code)->toBe('MAT')
        ->and($matematika->short_name)->toBe('MAT');

    $this->assertDatabaseHas('dapodik_logs', [
        'entity' => 'matapelajaran',
        'status' => 'sukses',
        'processed_count' => 3,
    ]);

    Http::assertSent(fn ($request) => str_contains($request->url(), 'getRombonganBelajar')
        && str_contains($request->url(), 'semester_id=20261'));
});

test('sync mapel mengadopsi mapel lokal lama yang kodenya sama', function () {
    Subject::create(['code' => 'MAT', 'name' => 'Matematika Lama']);

    Http::fake([
        '*/WebService/getRombonganBelajar*' => Http::response(['rows' => [[
            'rombongan_belajar_id' => 'ROMBEL-1',
            'nama' => 'X RPL 1',
            'pembelajaran' => [
                ['mata_pelajaran_id' => 'MP-1', 'nama_mata_pelajaran' => 'Matematika', 'kode_mata_pelajaran' => 'MAT'],
            ],
        ]]]),
    ]);

    $result = $this->service->sync('matapelajaran', $this->setting);

    expect($result['status'])->toBeTrue()
        ->and($result['added'])->toBe(0)
        ->and($result['updated'])->toBe(1)
        ->and(Subject::count())->toBe(1)
        ->and(Subject::first()->name)->toBe('Matematika')
        ->and(Subject::first()->sync_uuid)->toBe('MP-1');
});

test('kode mapel yang sudah dipakai baris lain tidak melanggar unique constraint', function () {
    Subject::create(['code' => 'MAT', 'name' => 'Mapel Lain', 'sync_uuid' => 'MP-LAIN']);

    Http::fake([
        '*/WebService/getRombonganBelajar*' => Http::response(['rows' => [[
            'rombongan_belajar_id' => 'ROMBEL-1',
            'nama' => 'X RPL 1',
            'pembelajaran' => [
                ['mata_pelajaran_id' => 'MP-1', 'nama_mata_pelajaran' => 'Matematika', 'kode_mata_pelajaran' => 'MAT'],
            ],
        ]]]),
    ]);

    $result = $this->service->sync('matapelajaran', $this->setting);

    expect($result['status'])->toBeTrue()
        ->and($result['added'])->toBe(1)
        ->and(Subject::count())->toBe(2);

    $subject = Subject::where('sync_uuid', 'MP-1')->first();
    expect($subject)->not->toBeNull()
        ->and($subject->code)->not->toBe('MAT');
});

test('sync mapel gagal jujur bila rombel tidak membawa data pembelajaran', function () {
    Http::fake([
        '*/WebService/getRombonganBelajar*' => Http::response(['rows' => [[
            'rombongan_belajar_id' => 'ROMBEL-1',
            'nama' => 'X RPL 1',
            'tingkat_pendidikan_id' => '10',
        ]]]),
    ]);

    $result = $this->service->sync('matapelajaran', $this->setting);

    expect($result['status'])->toBeFalse()
        ->and($result['message'])->toContain('pembelajaran');

    expect(Subject::count())->toBe(0)
        ->and($this->setting->fresh()->last_sync_at)->toBeNull();

    $this->assertDatabaseHas('dapodik_logs', [
        'entity' => 'matapelajaran',
        'status' => 'gagal',
    ]);
});

test('statistik keterkaitan memakai kolom yang benar per tabel', function () {
    Teacher::create(['name' => 'Guru Dapodik', 'dapodik_id' => 'PTK-9']);
    Teacher::create(['name' => 'Guru Lokal']);

    Student::create(['name' => 'Siswa Dapodik', 'dapodik_id' => 'PD-9']);
    Student::create(['name' => 'Siswa Lokal']);

    Classroom::create(['name' => 'X RPL 1', 'level' => '10', 'sync_uuid' => 'ROMBEL-9']);
    Classroom::create(['name' => 'X RPL 2', 'level' => '10']);

    $stats = $this->service->getSyncStats();

    expect($stats['total_guru'])->toBe(2)
        ->and($stats['guru_dapo'])->toBe(1)
        ->and($stats['total_siswa'])->toBe(2)
        ->and($stats['siswa_dapo'])->toBe(1)
        ->and($stats['total_kelas'])->toBe(2)
        ->and($stats['kelas_dapo'])->toBe(1);
});

test('sync all menaut guru wali & siswa ke rombel via sync_uuid', function () {
    Http::fake([
        '*/WebService/getGtk*' => Http::sequence()
            ->push(['rows' => [guruDapodik(), guruDapodik(['ptk_id' => 'PTK-WALI', 'nama' => 'Ibu Wati'])]]),
        '*/WebService/getRombonganBelajar*' => Http::sequence()
            ->push(['rows' => [
                [
                    'rombongan_belajar_id' => 'RB-1',
                    'nama' => 'XII RPL 1',
                    'tingkat' => 12,
                    'ptk_id' => 'PTK-WALI',
                    'pembelajaran' => [['mata_pelajaran_id' => 'MP-1', 'nama' => 'Matematika']],
                ],
            ]]),
        '*/WebService/getPesertaDidik*' => Http::sequence()
            ->push(['rows' => [
                ['peserta_didik_id' => 'PD-1', 'nama' => 'Andi Pratama', 'jenis_kelamin' => 'L', 'rombongan_belajar_id' => 'RB-1', 'nama_rombel' => 'XII RPL 1'],
            ]]),
    ]);

    $result = $this->service->sync('all', $this->setting);

    expect($result['status'])->toBeTrue();

    $classroom = Classroom::where('sync_uuid', 'RB-1')->first();
    expect($classroom)->not->toBeNull()
        ->and($classroom->name)->toBe('XII RPL 1');

    $wali = Teacher::where('dapodik_id', 'PTK-WALI')->first();
    expect($wali)->not->toBeNull()
        ->and($wali->classroom_id)->toBe($classroom->id);

    $student = Student::where('dapodik_id', 'PD-1')->first();
    expect($student)->not->toBeNull()
        ->and($student->classroom_id)->toBe($classroom->id);
});

test('syncGuruById menghasilkan guru baru dan update berikutnya', function () {
    Http::fake([
        '*/WebService/getGtk*' => Http::sequence()
            ->push(['rows' => [guruDapodik()]])
            ->push(['rows' => [guruDapodik()]]),
    ]);

    $first = $this->service->syncGuruById('PTK-1', $this->setting);
    expect($first['status'])->toBeTrue()
        ->and($first['added'])->toBe(1);
    expect(Teacher::where('dapodik_id', 'PTK-1')->exists())->toBeTrue();

    $second = $this->service->syncGuruById('PTK-1', $this->setting);
    expect($second['status'])->toBeTrue()
        ->and($second['updated'])->toBe(1)
        ->and(Teacher::where('dapodik_id', 'PTK-1')->count())->toBe(1);
});

test('syncGuruById gagal jujur bila guru tidak ditemukan di Dapodik', function () {
    Http::fake(['*/WebService/getGtk*' => Http::sequence()->push(['rows' => [guruDapodik()]])]);

    $result = $this->service->syncGuruById('PTK-NOPE', $this->setting);

    expect($result['status'])->toBeFalse()
        ->and($result['added'])->toBe(0)
        ->and($result['updated'])->toBe(0);
});

test('syncSiswaById menghasilkan siswa baru', function () {
    Http::fake([
        '*/WebService/getPesertaDidik*' => Http::sequence()
            ->push(['rows' => [
                ['peserta_didik_id' => 'PD-1', 'nama' => 'Andi Pratama', 'jenis_kelamin' => 'L'],
            ]]),
    ]);

    $result = $this->service->syncSiswaById('PD-1', $this->setting);

    expect($result['status'])->toBeTrue()
        ->and($result['added'])->toBe(1);
    expect(Student::where('dapodik_id', 'PD-1')->exists())->toBeTrue();
});
