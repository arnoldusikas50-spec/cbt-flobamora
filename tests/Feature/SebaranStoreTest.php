<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Kurikulum\SebaranMateri;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->tahun = AcademicYear::create(['year' => '2026/2027', 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'ganjil',
        'is_active' => true,
    ]);

    $this->guruUser = User::create([
        'name' => 'Guru Sebaran',
        'username' => 'gurusebaran',
        'email' => 'gurusebaran@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->guru = Teacher::create([
        'user_id' => $this->guruUser->id,
        'nip' => '198001012006041001',
        'name' => 'Guru Sebaran',
        'email' => 'gurusebaran@sekolah.sch.id',
    ]);

    $this->mapel = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
});

function kirimSebaran(User $user, Subject $mapel, array $override = [])
{
    return test()->actingAs($user)->postJson(route('cbt.guru.sebaran.store'), array_merge([
        'subject_id' => $mapel->id,
        'nama_dokumen' => 'Promes Matematika Kelas X',
        'fase' => 'E',
        'tingkat' => '10',
        'semester' => 'ganjil',
        'jp_per_minggu' => 4,
        'total_minggu_semester' => 18,
        'minggu_tidak_efektif' => 2,
        'fokus_materi' => '',
        'use_ai' => false,
    ], $override));
}

it('menyimpan periode aktif pada sebaran baru, bukan id 0', function () {
    $response = kirimSebaran($this->guruUser, $this->mapel);

    $response->assertCreated();

    $sebaran = SebaranMateri::query()->firstOrFail();

    expect((int) $sebaran->academic_year_id)->toBe($this->tahun->id)
        ->and((int) $sebaran->academic_semester_id)->toBe($this->semester->id);
});

it('menolak semester yang belum terdaftar alih-alih menyimpan periode 0', function () {
    kirimSebaran($this->guruUser, $this->mapel, ['semester' => 'genap'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('semester');

    expect(SebaranMateri::query()->count())->toBe(0);
});

it('memberi kode unik berbasis id untuk sebaran baru dan salinannya', function () {
    $asal = kirimSebaran($this->guruUser, $this->mapel)->assertCreated()->json('sebaran');
    expect($asal['kode_sebaran'])->toMatch('/^SEB-MTK-\d{4}-\d{4,}$/')
        ->and($asal['kode_sebaran'])->toEndWith(sprintf('%04d', $asal['id']));

    $kode = [$asal['kode_sebaran']];
    foreach (range(1, 3) as $_) {
        $salinan = $this->actingAs($this->guruUser)
            ->postJson(route('cbt.guru.sebaran.duplicate', $asal['id']))
            ->assertCreated()
            ->json('sebaran');

        // Pola sama dengan store, dan kode memakai id baris salinan.
        expect($salinan['kode_sebaran'])->toMatch('/^SEB-MTK-\d{4}-\d{4,}$/')
            ->and($salinan['kode_sebaran'])->toEndWith(sprintf('%04d', $salinan['id']));

        $kode[] = $salinan['kode_sebaran'];
    }

    expect(array_unique($kode))->toHaveCount(4);
});

it('menyimpan total JP unit dan pekan efektif yang konsisten', function () {
    kirimSebaran($this->guruUser, $this->mapel)->assertCreated();

    $sebaran = SebaranMateri::query()->firstOrFail();
    $jpUnit = collect($sebaran->materi_units)->sum('alokasi_jp');
    $mingguEfektif = collect($sebaran->rpe_data)->sum('minggu_efektif');

    expect($jpUnit)->toBe($sebaran->jp_efektif)
        ->and($mingguEfektif)->toBe($sebaran->minggu_efektif)
        ->and($sebaran->jp_efektif)->toBe(16 * 4);
});
