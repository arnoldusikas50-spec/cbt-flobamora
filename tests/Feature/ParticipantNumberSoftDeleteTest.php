<?php

use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Nomor Peserta',
        'username' => 'admin_nomor',
        'email' => 'admin_nomor@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);
    $this->kelas = Classroom::create(['name' => 'X IPA 1', 'level' => 10]);
    $this->actingAs($this->admin);
});

it('menolak update siswa ke nomor peserta milik siswa terhapus', function () {
    $aktif = Student::create([
        'classroom_id' => $this->kelas->id,
        'name' => 'Siswa Aktif',
        'nis' => '9001',
        'participant_number' => 'PES-9001',
    ]);

    $terhapus = Student::create([
        'classroom_id' => $this->kelas->id,
        'name' => 'Siswa Terhapus',
        'nis' => '9002',
        'participant_number' => 'PES-9002',
    ]);
    $terhapus->delete();

    $response = $this->putJson(route('cbt.admin.master.siswa.update', $aktif->id), [
        'participant_number' => 'PES-9002',
    ]);

    $response->assertStatus(422);
    $response->assertJsonPath('insert', false);
    expect($response->json('text'))->toContain('sudah dihapus');
    expect($aktif->fresh()->participant_number)->toBe('PES-9001');
});

it('menolak nomor peserta milik siswa terhapus pada generator nomor peserta', function () {
    $aktif = Student::create([
        'classroom_id' => $this->kelas->id,
        'name' => 'Siswa Aktif',
        'nis' => '9003',
        'participant_number' => 'PES-9003',
    ]);

    $terhapus = Student::create([
        'classroom_id' => $this->kelas->id,
        'name' => 'Siswa Terhapus',
        'nis' => '9004',
        'participant_number' => 'PES-9004',
    ]);
    $terhapus->delete();

    $response = $this->putJson(route('cbt.admin.exam.nomor_peserta.update', $aktif->id), [
        'participant_number' => 'PES-9004',
    ]);

    $response->assertStatus(422);
    expect($response->json('errors.participant_number.0'))->toContain('sudah dihapus');
    expect($aktif->fresh()->participant_number)->toBe('PES-9003');
});

it('menolak nomor peserta milik siswa terhapus saat menambah siswa', function () {
    $terhapus = Student::create([
        'classroom_id' => $this->kelas->id,
        'name' => 'Siswa Terhapus',
        'nis' => '9005',
        'participant_number' => 'PES-9005',
    ]);
    $terhapus->delete();

    $response = $this->postJson(route('cbt.admin.master.siswa.store'), [
        'nama_siswa' => 'Siswa Baru',
        'nis' => '9006',
        'participant_number' => 'PES-9005',
    ]);

    $response->assertStatus(422);
    expect($response->json('text'))->toContain('sudah dihapus');
    expect(Student::where('nis', '9006')->exists())->toBeFalse();
});

it('generator melewati nomor peserta milik siswa terhapus', function () {
    $terhapus = Student::create([
        'classroom_id' => $this->kelas->id,
        'name' => 'Siswa Terhapus',
        'nis' => '9007',
        'participant_number' => 'UJI-0001',
    ]);
    $terhapus->delete();

    $aktif = Student::create([
        'classroom_id' => $this->kelas->id,
        'name' => 'Siswa Aktif',
        'nis' => '9008',
    ]);

    $response = $this->postJson(route('cbt.admin.exam.nomor_peserta.generate'), [
        'scope' => 'kelas',
        'classroom_id' => $this->kelas->id,
        'prefix' => 'UJI',
        'start_number' => 1,
        'digit_length' => 4,
    ]);

    $response->assertOk();
    expect($aktif->fresh()->participant_number)->toBe('UJI-0002');
});
