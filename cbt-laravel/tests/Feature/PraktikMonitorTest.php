<?php

use App\Models\Classroom;
use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

describe('Praktik Monitor & Hasil Siswa', function () {

    beforeEach(function () {
        $this->guru = User::create([
            'name' => 'Guru Praktik Monitor',
            'username' => 'gurumonitor',
            'email' => 'gurumonitor@sekolah.sch.id',
            'password' => bcrypt('secret'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->mapel = Subject::create([
            'name' => 'Pemrograman Berorientasi Objek',
            'code' => 'PBO-11',
            'is_active' => true,
        ]);

        $this->kelas = Classroom::create([
            'name' => 'XI RPL 1',
            'level' => '11',
            'is_active' => true,
        ]);

        $this->praktik = Praktik::create([
            'judul' => 'Ujian Praktik Java Framework',
            'deskripsi' => 'Merancang RESTful API Spring Boot',
            'jenis_praktik' => 'coding',
            'format_pengumpulan' => 'kode',
            'mapel_id' => $this->mapel->id,
            'kelas_id' => $this->kelas->id,
            'kkm' => 75,
            'status' => 'aktif',
            'created_by' => $this->guru->id,
        ]);

        $this->siswa = Student::create([
            'name' => 'AHMAD FAJAR',
            'nis' => '10293847',
            'nisn' => '0098765432',
            'classroom_id' => $this->kelas->id,
            'is_active' => true,
        ]);

        $this->hasil = PraktikHasil::create([
            'praktik_id' => $this->praktik->id,
            'siswa_id' => $this->siswa->id,
            'status_pengerjaan' => 'selesai',
            'status_penilaian' => 'sudah_dinilai',
            'nilai_akhir' => 88.5,
            'kode_jawaban' => 'public class Main { public static void main(String[] args){} }',
            'feedback_guru' => 'Struktur kelas sangat rapi.',
        ]);
    });

    it('route monitor dan monitor_data terdaftar', function () {
        expect(Route::has('cbt.praktik.monitor'))->toBeTrue();
        expect(Route::has('cbt.praktik.monitor_data'))->toBeTrue();
    });

    it('halaman monitor praktik dapat dibuka oleh guru', function () {
        $response = $this->actingAs($this->guru)->get(route('cbt.praktik.monitor', $this->praktik->id));

        $response->assertOk();
        $response->assertSee('Live Monitor Ujian Praktik');
        $response->assertSee('Ujian Praktik Java Framework');
        $response->assertSee('AHMAD FAJAR');
        $response->assertSee('88.5');
    });

    it('endpoint monitor_data mengembalikan json progress', function () {
        $response = $this->actingAs($this->guru)->getJson(route('cbt.praktik.monitor_data', $this->praktik->id));

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'statistics' => [
                'total_peserta' => 1,
                'total_selesai' => 1,
            ],
        ]);
    });

    it('halaman detail hasil siswa dapat dibuka dengan tampilan HTML', function () {
        $response = $this->actingAs($this->guru)->get(route('cbt.praktik.hasil.show', [
            'hasilId' => $this->hasil->id,
            'view' => 'html',
        ]));

        $response->assertOk();
        $response->assertSee('Hasil Ujian Praktik');
        $response->assertSee('AHMAD FAJAR');
        $response->assertSee('88.5');
        $response->assertSee('M (Mahir)');
        $response->assertSee('Struktur kelas sangat rapi.');
    });

    it('legacy redirect /cbtpraktik/monitor/{id} berjalan', function () {
        $response = $this->actingAs($this->guru)->get('/cbtpraktik/monitor/'.$this->praktik->id);
        $response->assertRedirect(route('cbt.praktik.monitor', $this->praktik->id));
    });
});
