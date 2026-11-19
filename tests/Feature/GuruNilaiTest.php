<?php

use App\Models\Classroom;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->guru = User::create([
        'name' => 'Guru Penilai',
        'username' => 'gurupenilai',
        'email' => 'gurupenilai@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->mapel = Subject::create([
        'code' => 'MAT-10',
        'name' => 'Matematika',
    ]);

    $this->kelas = Classroom::create([
        'name' => 'X-A',
        'level' => '10',
    ]);

    // Halaman nilai hanya menampilkan mapel × kelas yang benar-benar diampu, dan
    // penugasan itu diturunkan dari bank soal milik guru.
    $this->teacher = Teacher::create([
        'user_id' => $this->guru->id,
        'name' => 'Guru Penilai',
        'email' => 'gurupenilai@sekolah.sch.id',
    ]);

    QuestionBank::create([
        'code' => 'BANK-NILAI-SMOKE',
        'name' => 'Bank Matematika X-A',
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'classrooms_scope' => [$this->kelas->id],
        'is_active' => true,
    ]);
});

test('guru dapat mengakses halaman utama pengelolaan nilai', function () {
    $response = $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.index'));

    $response->assertOk();
    $response->assertSee('Pengelolaan Nilai');
    $response->assertSee('Penilaian Kurikulum Merdeka');
    $response->assertSee('Matematika');
    $response->assertSee('X-A');
});

test('guru dapat mengakses form input nilai proses formatif', function () {
    $response = $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.proses', [
            'mapel' => $this->mapel->id,
            'kelas' => $this->kelas->id,
        ]));

    $response->assertOk();
    $response->assertSee('Input Nilai Formatif');
    $response->assertSee('Matematika');
});

test('guru dapat mengakses form input nilai sts', function () {
    $response = $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.sts', [
            'mapel' => $this->mapel->id,
            'kelas' => $this->kelas->id,
        ]));

    $response->assertOk();
    $response->assertSee('Sumatif Tengah Semester');
    $response->assertSee('Ambil Nilai Ujian CBT');
});

test('guru dapat mengakses form input nilai akhir rapor', function () {
    $response = $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.akhir', [
            'mapel' => $this->mapel->id,
            'kelas' => $this->kelas->id,
        ]));

    $response->assertOk();
    $response->assertSee('Rekap Nilai & Rapor Akhir Semester');
});

test('guru tanpa penugasan tidak bisa mengisi nilai kelas lain', function () {
    $kelasLain = Classroom::create(['name' => 'XI-C', 'level' => '11']);

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.nilai.proses', ['mapel' => $this->mapel->id, 'kelas' => $kelasLain->id]))
        ->assertForbidden();
});

test('unauthenticated user diarahkan ke login saat akses nilai guru', function () {
    $this->get(route('cbt.guru.nilai.index'))->assertStatus(302);
});
