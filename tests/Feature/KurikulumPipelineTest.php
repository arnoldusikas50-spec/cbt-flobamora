<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->tahun = AcademicYear::create(['year' => '2026/2027', 'name' => '2026/2027', 'is_active' => true]);
    $this->ganjil = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'ganjil',
        'is_active' => true,
    ]);

    $this->guruUser = User::create([
        'name' => 'Guru Pipeline',
        'username' => 'gurupipeline',
        'email' => 'gurupipeline@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->guru = Teacher::create([
        'user_id' => $this->guruUser->id,
        'nip' => '198202022008011002',
        'name' => 'Guru Pipeline',
        'email' => 'guru.pipeline@sekolah.sch.id',
    ]);
    $this->mapel = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
});

function pipelineTp(Teacher $guru, Subject $mapel, CapaianPembelajaran $cp, array $attrs = []): TujuanPembelajaran
{
    static $urut = 0;
    $urut++;

    return TujuanPembelajaran::create(array_merge([
        'teacher_id' => $guru->id,
        'mapel_id' => $mapel->id,
        'cp_id' => $cp->id,
        'academic_year_id' => AcademicYear::query()->where('is_active', true)->value('id'),
        'academic_semester_id' => AcademicSemester::query()->where('is_active', true)->value('id'),
        'tingkat' => '10',
        'fase' => 'E',
        'kode' => '10.'.(300 + $urut),
        'deskripsi' => 'TP pipeline '.$urut,
        'status' => 'approved',
        'is_active' => true,
        'urutan' => $urut,
        'jp' => 2,
        'atp_semester_id' => AcademicSemester::query()->where('is_active', true)->value('id'),
    ], $attrs));
}

it('menampilkan alur CP-TP-ATP-Sebaran untuk guru', function () {
    $cp = CapaianPembelajaran::create([
        'kode' => 'CP-MTK-1',
        'deskripsi' => 'CP uji pipeline',
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'is_active' => true,
    ]);
    pipelineTp($this->guru, $this->mapel, $cp);

    $res = $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.kurikulum.index', [
            'mapel_id' => $this->mapel->id,
            'tingkat' => '10',
            'semester_id' => $this->ganjil->id,
        ]))
        ->assertOk()
        ->assertSee('Alur Kurikulum')
        ->assertSee('Capaian Pembelajaran')
        ->assertSee('Tujuan Pembelajaran')
        ->assertSee('Sebaran Materi');

    $data = $res->viewData('data');
    expect($data['cp']['total'])->toBe(1)
        ->and($data['cp']['tercakup'])->toBe(1)
        ->and($data['tp']['total'])->toBe(1)
        ->and($data['tp']['approved'])->toBe(1)
        ->and($data['atp']['atp_lengkap'])->toBe(1)
        ->and($data['sebaran']['total'])->toBe(0);

    $status = collect($data['tahap'])->keyBy('key');
    expect($status['cp']['status'])->toBe('selesai')
        ->and($status['tp']['status'])->toBe('selesai')
        ->and($status['atp']['status'])->toBe('selesai')
        ->and($status['sebaran']['status'])->toBe('kosong');
});

it('meminta admin/panitia memilih guru dan menghormati scope lain', function () {
    $admin = User::create([
        'name' => 'Admin Pipeline',
        'username' => 'adminpipeline',
        'email' => 'adminpipeline@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('cbt.guru.kurikulum.index'))
        ->assertOk()
        ->assertSee('Pilih');

    // TP di luar kelas terpilih tidak boleh masuk hitungan.
    $cp = CapaianPembelajaran::create([
        'kode' => 'CP-MTK-2',
        'deskripsi' => 'CP uji scope',
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'is_active' => true,
    ]);
    pipelineTp($this->guru, $this->mapel, $cp, ['tingkat' => '11', 'fase' => 'F', 'kode' => '11.301']);

    $res = $this->actingAs($admin)
        ->get(route('cbt.guru.kurikulum.index', [
            'id_guru' => $this->guru->id,
            'mapel_id' => $this->mapel->id,
            'tingkat' => '10',
            'semester_id' => $this->ganjil->id,
        ]))
        ->assertOk();

    expect($res->viewData('data')['tp']['total'])->toBe(0);
});

it('menampilkan indikator alur pada halaman TP saat mapel dan semester dipilih', function () {
    $cp = CapaianPembelajaran::create([
        'kode' => 'CP-MTK-3',
        'deskripsi' => 'CP uji indikator',
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'is_active' => true,
    ]);
    pipelineTp($this->guru, $this->mapel, $cp);

    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.tujuan.index', [
            'mapel_id' => $this->mapel->id,
            'tingkat' => '10',
            'semester' => $this->ganjil->id,
        ]))
        ->assertOk()
        ->assertSee('Alur Kurikulum');
});

it('menolak tamu', function () {
    $this->get(route('cbt.guru.kurikulum.index'))->assertRedirect();
});
