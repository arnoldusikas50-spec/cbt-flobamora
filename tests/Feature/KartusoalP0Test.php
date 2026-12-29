<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\ExamSchedule;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function p0User(string $username, string $role): User
{
    return User::create([
        'name' => ucfirst($username),
        'username' => $username,
        'email' => $username.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function p0Kartu(User $owner, array $attrs = []): Kartusoal
{
    return Kartusoal::create(array_merge([
        'judul' => 'Kartu P0',
        'created_by' => $owner->id,
        'updated_by' => $owner->id,
        'status' => 'draft',
    ], $attrs));
}

function p0Item(Kartusoal $kartu, array $attrs = []): KartusoalItem
{
    return KartusoalItem::create(array_merge([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Butir contoh',
        'indikator_soal' => 'Indikator contoh',
    ], $attrs));
}

beforeEach(function () {
    $this->admin = p0User('adminp0', 'admin');
    $this->reviewer = p0User('reviewerp0', 'admin');
    $this->guru = p0User('gurup0', 'guru');
    $this->teacher = Teacher::create([
        'user_id' => $this->guru->id,
        'nip' => '199000000001',
        'name' => 'Guru P0',
        'email' => 'gurup0@sekolah.sch.id',
    ]);
    $this->mapel = Subject::create(['code' => 'P0-MTK', 'name' => 'Matematika']);
    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
    $this->tp = CapaianPembelajaran::create([
        'kode' => 'TP-P0-1',
        'deskripsi' => 'TP P0',
        'mapel_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);
});

test('kartu submitted menolak semua mutasi', function () {
    $kartu = p0Kartu($this->admin, ['status' => 'submitted', 'submitted_at' => now()]);
    $item = p0Item($kartu);

    $this->actingAs($this->admin)->put(route('cbt.kartu_soal.update', ['id' => $kartu->id]), ['judul' => 'Ubah'])
        ->assertStatus(422);
    $this->actingAs($this->admin)->post(route('cbt.kartu_soal.items.store', ['id' => $kartu->id]), ['butir_soal' => 'Baru'])
        ->assertStatus(422);
    $this->actingAs($this->admin)->put(route('cbt.kartu_soal.items.update', ['id' => $kartu->id, 'itemId' => $item->id]), ['butir_soal' => 'Ubah'])
        ->assertStatus(422);
    $this->actingAs($this->admin)->delete(route('cbt.kartu_soal.items.destroy', ['id' => $kartu->id, 'itemId' => $item->id]))
        ->assertStatus(422);
    $this->actingAs($this->admin)->post(route('cbt.kartu_soal.items.reorder', ['id' => $kartu->id]), ['order' => []])
        ->assertStatus(422);
    $this->actingAs($this->admin)->post(route('cbt.kartu_soal.items.clone', ['id' => $kartu->id, 'itemId' => $item->id]))
        ->assertStatus(422);
    $this->actingAs($this->admin)->post(route('cbt.kartu_soal.generate_items_from_tp', ['id' => $kartu->id]), [])
        ->assertStatus(422);
    $this->actingAs($this->admin)->post(route('cbt.kartu_soal.generate_indikator_from_tp', ['id' => $kartu->id]), [])
        ->assertStatus(422);
    $this->actingAs($this->admin)->delete(route('cbt.kartu_soal.destroy', ['id' => $kartu->id]))
        ->assertStatus(422);

    expect($kartu->fresh()->status)->toBe('submitted')
        ->and($kartu->items()->count())->toBe(1)
        ->and($kartu->items()->first()->butir_soal)->toBe('Butir contoh');
});

test('approve menolak penyusun, menolak kartu kosong, dan reviewer lain berhasil', function () {
    $kartu = p0Kartu($this->admin, ['status' => 'submitted', 'submitted_at' => now()]);
    p0Item($kartu);

    // Admin pembuat = penyusun.
    $this->actingAs($this->admin)->postJson(route('cbt.kartu_soal.approve', ['id' => $kartu->id]))
        ->assertStatus(403);
    expect($kartu->fresh()->status)->toBe('submitted');

    // Reviewer lain (bukan pembuat/pengampu) berhasil.
    $this->actingAs($this->reviewer)->postJson(route('cbt.kartu_soal.approve', ['id' => $kartu->id]), ['catatan' => 'Layak'])
        ->assertOk();
    $kartu->refresh();
    expect($kartu->status)->toBe('approved')
        ->and($kartu->submitted_at)->toBeNull()
        ->and($kartu->approval_note)->toBe('Layak');

    // Kartu kosong (tanpa mapel → gerbang TP dilewati) tetap tidak bisa disetujui.
    $kosong = p0Kartu($this->guru, [
        'teacher_id' => $this->teacher->id,
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);
    $this->actingAs($this->reviewer)->postJson(route('cbt.kartu_soal.approve', ['id' => $kosong->id]))
        ->assertStatus(422);
    expect($kosong->fresh()->status)->toBe('submitted');
});

test('return for revision hanya peninjau dan wajib catatan', function () {
    $kartu = p0Kartu($this->guru, [
        'teacher_id' => $this->teacher->id,
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);
    p0Item($kartu);

    // Guru penyusun tidak boleh mengembalikan kartunya sendiri ke revisi.
    $this->actingAs($this->guru)->postJson(route('cbt.kartu_soal.return_revision', ['id' => $kartu->id]), ['catatan' => 'x'])
        ->assertStatus(403);

    $this->actingAs($this->reviewer)->postJson(route('cbt.kartu_soal.return_revision', ['id' => $kartu->id]))
        ->assertStatus(422);

    $this->actingAs($this->reviewer)
        ->postJson(route('cbt.kartu_soal.return_revision', ['id' => $kartu->id]), ['catatan' => 'Perbaiki nomor 1'])
        ->assertOk();

    $kartu->refresh();
    expect($kartu->status)->toBe('revision')
        ->and($kartu->submitted_at)->toBeNull()
        ->and($kartu->approval_note)->toBe('Perbaiki nomor 1');
});

test('admin tidak bisa generate bank dari kartu non-approved dan input bank tervalidasi', function () {
    $kartu = p0Kartu($this->admin, ['status' => 'draft']);
    p0Item($kartu);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.generate_bank', ['id' => $kartu->id]), ['bank_kode' => 'P0-ADMIN-DRAFT'])
        ->assertStatus(422)
        ->assertJsonPath('status_kartu', 'draft');
    expect(QuestionBank::where('code', 'P0-ADMIN-DRAFT')->exists())->toBeFalse();

    $kartu->update(['status' => 'approved']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.generate_bank', ['id' => $kartu->id]), ['bank_kode' => 'kode tidak valid!'])
        ->assertStatus(422);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.generate_bank', ['id' => $kartu->id]), ['bank_kode' => 'P0-ADMIN-OK'])
        ->assertOk();
});

test('validate coverage hanya menerima POST', function () {
    $kartu = p0Kartu($this->admin);
    expect(\Illuminate\Support\Facades\Route::has('cbt.kartu_soal.validate_coverage'))->toBeTrue();

    $this->actingAs($this->admin)
        ->getJson(route('cbt.kartu_soal.validate_coverage', ['id' => $kartu->id]))
        ->assertStatus(405);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.validate_coverage', ['id' => $kartu->id]))
        ->assertOk()
        ->assertJsonPath('success', true);
});

test('generate item dari TP tanpa API key jujur menyebut template', function () {
    config(['ai.gemini.api_key' => '']);
    $kartu = p0Kartu($this->guru, [
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
    ]);

    $res = $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.generate_items_from_tp', ['id' => $kartu->id]), [
            'tp_ids' => [$this->tp->id],
            'jumlah_per_tp' => 1,
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('source', 'template')
        ->assertJsonPath('created', 1);

    expect($res->json('message'))->not->toContain('via AI')
        ->and(KartusoalItem::where('kartu_soal_id', $kartu->id)->count())->toBe(1);
});

test('generate per TP melebihi batas ditolak, bukan dipotong diam-diam', function () {
    $kartu = p0Kartu($this->guru, [
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
    ]);
    $banyak = [];
    for ($i = 2; $i <= 8; $i++) {
        $banyak[] = CapaianPembelajaran::create([
            'kode' => 'TP-P0-'.$i,
            'deskripsi' => 'TP tambahan '.$i,
            'mapel_id' => $this->mapel->id,
            'teacher_id' => $this->teacher->id,
            'academic_year_id' => $this->tahun->id,
            'academic_semester_id' => $this->semester->id,
            'is_active' => true,
        ])->id;
    }

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.generate_items_from_tp', ['id' => $kartu->id]), [
            'tp_ids' => array_merge([$this->tp->id], $banyak),
            'jumlah_per_tp' => 10,
        ])
        ->assertStatus(422);

    expect(KartusoalItem::where('kartu_soal_id', $kartu->id)->count())->toBe(0);
});

test('force delete menolak memutus bank yang terkunci jadwal aktif', function () {
    $kartu = p0Kartu($this->admin);
    $bank = QuestionBank::create([
        'code' => 'P0-BANK-LOCK',
        'name' => 'Bank Terkunci',
        'kartu_soal_id' => $kartu->id,
        'is_active' => true,
    ]);
    ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Jadwal Aktif',
        'status' => 'active',
        'token' => 'P0TOKEN',
        'duration_minutes' => 60,
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.delete'), ['uuid' => (string) $kartu->id, 'force' => 1])
        ->assertStatus(422);

    expect($kartu->fresh())->not->toBeNull()
        ->and((int) $bank->fresh()->kartu_soal_id)->toBe((int) $kartu->id);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.bulk_delete'), ['uuids' => [(string) $kartu->id], 'force' => 1])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect($kartu->fresh())->not->toBeNull()
        ->and((int) $bank->fresh()->kartu_soal_id)->toBe((int) $kartu->id);
});

test('quota config dari kartu tidak memberi bobot 100 seragam', function () {
    $q = Kartusoal::quotaConfigFromCounts(['pg' => 2, 'esai' => 1]);

    expect($q['jml_pg'])->toBe(2)
        ->and($q['jml_esai'])->toBe(1)
        ->and($q['bobot_pg'])->toBe(0)
        ->and($q['bobot_esai'])->toBe(0)
        ->and($q['bobot_kompleks'])->toBe(0)
        ->and($q['bobot_jodohkan'])->toBe(0)
        ->and($q['bobot_isian'])->toBe(0);
});
