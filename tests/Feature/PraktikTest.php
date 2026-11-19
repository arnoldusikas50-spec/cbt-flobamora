<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\PraktikMultiAssessor;
use App\Models\PraktikRubrik;
use App\Models\PraktikRubrikLevel;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Praktik',
        'username' => 'adminpraktik',
        'email' => 'adminpraktik@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guruOwner = User::create([
        'name' => 'Guru Praktik',
        'username' => 'gurupraktik',
        'email' => 'gurupraktik@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->teacherOwner = Teacher::create([
        'user_id' => $this->guruOwner->id,
        'nip' => '199201010001',
        'name' => 'Guru Praktik',
        'email' => 'gurupraktik@sekolah.sch.id',
    ]);

    $this->guruOther = User::create([
        'name' => 'Guru Lain Praktik',
        'username' => 'gurupraktik2',
        'email' => 'gurupraktik2@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    Teacher::create([
        'user_id' => $this->guruOther->id,
        'nip' => '199201010002',
        'name' => 'Guru Lain Praktik',
        'email' => 'gurupraktik2@sekolah.sch.id',
    ]);

    $this->mapel = Subject::create([
        'code' => 'MAP-PR-01',
        'name' => 'Praktik Komputer',
    ]);

    $this->kelas = Classroom::create([
        'level' => '10',
        'major' => 'IPA',
        'name' => 'X IPA 1',
    ]);

    $this->tahun = AcademicYear::create([
        'year' => '2025/2026',
        'name' => '2025/2026',
        'is_active' => true,
    ]);

    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Genap',
        'is_active' => true,
    ]);

    $this->praktik = Praktik::create([
        'mapel_id' => $this->mapel->id,
        'kelas_id' => $this->kelas->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'created_by' => $this->guruOwner->id,
        'updated_by' => $this->guruOwner->id,
        'judul' => 'Praktik Pemrograman Web',
        'deskripsi' => 'Buat halaman website sederhana',
        'jenis_praktik' => 'coding',
        'format_pengumpulan' => 'file',
        'durasi_menit' => 90,
        'bobot' => 100,
        'kkm' => 75,
        'status' => 'draft',
    ]);

    $this->siswa = Student::create([
        'user_id' => User::create([
            'name' => 'SISWA PRAKTIK',
            'username' => 'siswapraktik',
            'email' => 'siswapraktik@sekolah.sch.id',
            'password' => bcrypt('secret'),
            'role' => 'siswa',
            'is_active' => true,
        ])->id,
        'nis' => '9101',
        'participant_number' => 'PESERTA-PR-01',
        'name' => 'SISWA PRAKTIK',
    ]);
});

test('admin creates praktik and activates it (FR-PR-01)', function () {
    $response = $this->actingAs($this->admin)
        ->post(route('cbt.praktik.store'), [
            'judul' => 'Praktik Baru',
            'mapel_id' => $this->mapel->id,
            'kelas_id' => $this->kelas->id,
            'jenis_praktik' => 'hands_on',
            'format_pengumpulan' => 'file',
            'durasi_menit' => 60,
            'kkm' => 70,
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.judul', 'Praktik Baru')
        ->assertJsonPath('data.status', 'draft');

    $praktik = Praktik::where('judul', 'Praktik Baru')->first();
    expect($praktik)->not->toBeNull();

    // Activate
    $this->actingAs($this->admin)
        ->post(route('cbt.praktik.activate', ['id' => $praktik->id]), [
            'status' => 'aktif',
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.status', 'aktif');
});

test('guru owner manages own praktik; other guru forbidden', function () {
    // Guru owner can update
    $this->actingAs($this->guruOwner)
        ->put(route('cbt.praktik.update', ['id' => $this->praktik->id]), [
            'judul' => 'Praktik Diupdate',
        ])
        ->assertStatus(200);

    // Guru other cannot update
    $this->actingAs($this->guruOther)
        ->put(route('cbt.praktik.update', ['id' => $this->praktik->id]), [
            'judul' => 'Hack',
        ])
        ->assertStatus(403);
});

test('rubrik and level CRUD (FR-PR-01)', function () {
    // Add rubrik
    $r = $this->actingAs($this->guruOwner)
        ->post(route('cbt.praktik.rubriks.store', ['id' => $this->praktik->id]), [
            'nama_kriteria' => 'Kualitas Kode',
            'deskripsi' => 'Kode bersih dan terstruktur',
            'bobot_persen' => 40.00,
            'tipe_penilaian' => 'manual',
            'urutan' => 1,
        ]);
    $r->assertStatus(201)->assertJsonPath('success', true);

    $rubrikId = $r->json('data.id');

    // Add level
    $l = $this->actingAs($this->guruOwner)
        ->post(route('cbt.praktik.rubriks.levels.store', ['rubrikId' => $rubrikId]), [
            'level' => 1,
            'nama_level' => 'Kurang',
            'nilai_min' => 0.00,
            'nilai_max' => 49.99,
        ]);
    $l->assertStatus(201)->assertJsonPath('success', true);

    // List rubriks
    $list = $this->actingAs($this->guruOwner)
        ->get(route('cbt.praktik.rubriks.index', ['id' => $this->praktik->id]));
    $list->assertStatus(200)
        ->assertJsonCount(1, 'data');

    // Update rubrik
    $this->actingAs($this->guruOwner)
        ->put(route('cbt.praktik.rubriks.update', ['rubrikId' => $rubrikId]), [
            'bobot_persen' => 50.00,
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.bobot_persen', '50.00');

    // Update level
    $levelId = $l->json('data.id');
    $this->actingAs($this->guruOwner)
        ->put(route('cbt.praktik.rubriks.levels.update', ['levelId' => $levelId]), [
            'nilai_max' => 59.99,
        ])
        ->assertStatus(200);

    // Destroy level then rubrik
    $this->actingAs($this->guruOwner)
        ->delete(route('cbt.praktik.rubriks.levels.destroy', ['levelId' => $levelId]))
        ->assertStatus(200);

    $this->actingAs($this->guruOwner)
        ->delete(route('cbt.praktik.rubriks.destroy', ['rubrikId' => $rubrikId]))
        ->assertStatus(200);

    expect(PraktikRubrik::where('praktik_id', $this->praktik->id)->count())->toBe(0);
    expect(PraktikRubrikLevel::where('rubrik_id', $rubrikId)->count())->toBe(0);
});

test('hasil index and detail (FR-PR-02)', function () {
    $hasil = PraktikHasil::create([
        'praktik_id' => $this->praktik->id,
        'siswa_id' => $this->siswa->id,
        'kelas_id' => $this->kelas->id,
        'status_pengerjaan' => 'selesai',
        'status_penilaian' => 'belum_dinilai',
        'file_path' => ['file1.pdf'],
        'jawaban_teks' => 'Ini jawaban praktik',
    ]);

    // Index
    $r = $this->actingAs($this->guruOwner)
        ->get(route('cbt.praktik.hasil.index', ['id' => $this->praktik->id]));

    $r->assertStatus(200)
        ->assertJsonPath('data.0.id', $hasil->id)
        ->assertJsonPath('data.0.siswa.name', 'SISWA PRAKTIK');

    // Detail
    $d = $this->actingAs($this->guruOwner)
        ->get(route('cbt.praktik.hasil.show', ['hasilId' => $hasil->id]));
    $d->assertStatus(200)
        ->assertJsonPath('data.jawaban_teks', 'Ini jawaban praktik');
});

test('guru gives manual grade and multi-assessor (FR-PR-02)', function () {
    $hasil = PraktikHasil::create([
        'praktik_id' => $this->praktik->id,
        'siswa_id' => $this->siswa->id,
        'kelas_id' => $this->kelas->id,
        'status_pengerjaan' => 'selesai',
        'status_penilaian' => 'belum_dinilai',
    ]);

    // Guru manual grade
    $r = $this->actingAs($this->guruOwner)
        ->post(route('cbt.praktik.hasil.nilai', ['hasilId' => $hasil->id]), [
            'nilai_manual' => 85,
            'feedback_guru' => 'Bagus, kode berjalan.',
        ]);
    $r->assertStatus(200)
        ->assertJsonPath('data.nilai_akhir', '85.00')
        ->assertJsonPath('data.is_passed', true);

    $hasil->refresh();
    expect((float) $hasil->nilai_akhir)->toBe(85.0)
        ->and($hasil->status_penilaian)->toBe('sudah_dinilai');

    // Multi-assessor: another teacher assesses
    $a = $this->actingAs($this->admin) // admin can be assessor
        ->post(route('cbt.praktik.hasil.assessor', ['hasilId' => $hasil->id]), [
            'assessor_id' => $this->guruOther->id,
            'nilai_manual' => 80,
            'feedback' => 'Perlu perbaikan pada bagian fungsi.',
            'bobot_penilai' => 50.00,
            'status_penilaian' => 'submitted',
        ]);
    $a->assertStatus(200)->assertJsonPath('success', true);

    expect(PraktikMultiAssessor::where('hasil_id', $hasil->id)
        ->where('assessor_id', $this->guruOther->id)
        ->count())->toBe(1);

    // Audit trail exists
    $this->assertDatabaseHas('cbt_praktik_nilai_audit', [
        'hasil_id' => $hasil->id,
        'tipe_aksi' => 'update',
        'nilai_baru' => 85.00,
    ]);
});

test('guru bukan pemilik tidak boleh menulis nilai atau assessor', function () {
    $hasil = PraktikHasil::create([
        'praktik_id' => $this->praktik->id,
        'siswa_id' => $this->siswa->id,
        'kelas_id' => $this->kelas->id,
        'status_pengerjaan' => 'selesai',
        'status_penilaian' => 'belum_dinilai',
    ]);

    $this->actingAs($this->guruOther)
        ->post(route('cbt.praktik.hasil.nilai', ['hasilId' => $hasil->id]), ['nilai_manual' => 100])
        ->assertStatus(403)
        ->assertJsonPath('success', false);

    $this->actingAs($this->guruOther)
        ->post(route('cbt.praktik.hasil.assessor', ['hasilId' => $hasil->id]), [
            'assessor_id' => $this->guruOther->id,
            'nilai_manual' => 100,
        ])
        ->assertStatus(403)
        ->assertJsonPath('success', false);

    // Tidak ada baris yang tertinggal: penolakan terjadi sebelum tulis apa pun.
    $hasil->refresh();
    expect($hasil->nilai_akhir)->toBeNull()
        ->and($hasil->status_penilaian)->toBe('belum_dinilai');

    $this->assertDatabaseCount('cbt_praktik_nilai_audit', 0);
    $this->assertDatabaseCount('cbt_praktik_multi_assessor', 0);
});

test('kkm kosong tidak membuat semua nilai tuntas', function () {
    // Kolomnya `unsignedInteger default 70` (tidak nullable), jadi 0 adalah bentuk
    // "kkm tidak diisi" yang benar-benar ada di pangkalan data.
    $this->praktik->update(['kkm' => 0]);

    $hasil = PraktikHasil::create([
        'praktik_id' => $this->praktik->id,
        'siswa_id' => $this->siswa->id,
        'kelas_id' => $this->kelas->id,
        'status_pengerjaan' => 'selesai',
        'status_penilaian' => 'belum_dinilai',
    ]);

    // 60 dibandingkan fallback 70; sebelumnya `$nilai >= $praktik->kkm` (0) selalu benar
    // sehingga peserta 60 poin dilaporkan tuntas.
    $this->actingAs($this->guruOwner)
        ->post(route('cbt.praktik.hasil.nilai', ['hasilId' => $hasil->id]), ['nilai_manual' => 60])
        ->assertStatus(200)
        ->assertJsonPath('data.is_passed', false);
});

test('unauthenticated cannot access praktik routes', function () {
    $this->get(route('cbt.praktik.index'))->assertStatus(302);
    $this->post(route('cbt.praktik.store', ['judul' => 'X']))->assertStatus(302);
});
