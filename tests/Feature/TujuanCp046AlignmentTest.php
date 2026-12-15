<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AiGenerationLog;
use App\Models\CapaianPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\GeminiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Kesesuaian TP dengan CP 046: fase tersimpan eksplisit, alias kelas lama tetap
 * terbaca, fase TP diturunkan dari kelas, dan fase/kelas yang bertentangan ditolak.
 */

function cp046User(string $username, string $role): User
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

beforeEach(function () {
    $this->admin = cp046User('cp046admin', 'admin');
    $this->guru = cp046User('cp046guru', 'guru');
    $this->teacher = Teacher::create(['user_id' => $this->guru->id, 'nip' => '555', 'name' => 'Guru CP']);
    $this->mapel = Subject::create(['code' => 'CP046', 'name' => 'Matematika']);
    $this->teacher->update(['assignments' => [
        'mapel_kelas' => [['id_mapel' => $this->mapel->id, 'nama_mapel' => $this->mapel->name, 'kelas' => [], 'kelas_id' => []]],
        'ekstra_kelas' => [],
    ]]);

    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
});

test('master CP yang disimpan dengan fase eksplisit ditemukan cp-opsi', function () {
    $this->actingAs($this->admin)->post(route('cbt.quality.capaian.store'), [
        'kode' => 'MAT.E.1',
        'deskripsi' => 'CP fase E matematika',
        'fase' => 'E',
        'elemen_cp' => 'Bilangan',
        'mapel_id' => $this->mapel->id,
    ])->assertStatus(201);

    $cp = CapaianPembelajaran::firstOrFail();
    expect($cp->fase)->toBe('E')->and($cp->elemen_cp)->toBe('Bilangan');

    $this->actingAs($this->admin)
        ->getJson(route('cbt.guru.tujuan.cp_opsi', ['mapel_id' => $this->mapel->id, 'fase' => 'E']))
        ->assertOk()
        ->assertJsonPath('data.0.kode', 'MAT.E.1');
});

test('master CP lama dengan tingkat angka kelas tetap terbaca sebagai fasenya', function () {
    CapaianPembelajaran::create([
        'kode' => 'MAT.E.LAMA',
        'deskripsi' => 'CP lama fase E',
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
    ]);

    $this->actingAs($this->admin)
        ->getJson(route('cbt.guru.tujuan.cp_opsi', ['mapel_id' => $this->mapel->id, 'fase' => 'E']))
        ->assertOk()
        ->assertJsonPath('data.0.kode', 'MAT.E.LAMA');
});

test('kolom fase menang atas tingkat lama yang bertentangan', function () {
    CapaianPembelajaran::create([
        'kode' => 'MAT.F.1',
        'deskripsi' => 'CP fase F dengan tingkat lama 10',
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'F',
    ]);

    $this->actingAs($this->admin)
        ->getJson(route('cbt.guru.tujuan.cp_opsi', ['mapel_id' => $this->mapel->id, 'fase' => 'E']))
        ->assertOk()
        ->assertJsonPath('data', []);

    $this->actingAs($this->admin)
        ->getJson(route('cbt.guru.tujuan.cp_opsi', ['mapel_id' => $this->mapel->id, 'fase' => 'F']))
        ->assertOk()
        ->assertJsonPath('data.0.kode', 'MAT.F.1');
});

test('fase TP diturunkan dari kelas saat disimpan', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => 12,
        'deskripsi' => 'Menganalisis fungsi kuadrat pada kelas dua belas',
    ])->assertOk()->assertJsonPath('success', true);

    expect(CapaianPembelajaran::latest('id')->firstOrFail()->fase)->toBe('F');
});

test('store menolak fase yang bertentangan dengan kelas', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => 12,
        'fase' => 'E',
        'deskripsi' => 'Menganalisis fungsi kuadrat pada kelas dua belas',
    ])->assertStatus(422)->assertJsonPath('success', false);

    expect(CapaianPembelajaran::whereNotNull('teacher_id')->count())->toBe(0);
});

test('generate TP menolak fase yang tidak sesuai kelas', function () {
    $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '12',
        'fase' => 'E',
    ])->assertStatus(422)->assertJsonPath('success', false);
});

test('semester tujuan ikut dikirim ke prompt generator TP', function () {
    app()->instance(GeminiClient::class, new class extends GeminiClient
    {
        public function __construct() {}

        public function kirimJson(string $apiKey, string $prompt, int $maxOutputTokens = 1024, ?string $systemInstruction = null): array
        {
            $this->lastModel = 'gemini-test';

            return ['items' => [['tujuan' => 'Mengidentifikasi pola bilangan.']]];
        }
    });
    config(['ai.gemini.api_key' => 'kunci-uji']);

    $this->actingAs($this->admin)->postJson(route('cbt.guru.tujuan.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'cp' => 'Peserta didik mengidentifikasi pola bilangan.',
        'semester_id' => $this->semester->id,
    ])->assertOk();

    expect(AiGenerationLog::latest('id')->firstOrFail()->prompt)->toContain('Semester: Ganjil');
});

test('store mengembalikan peringatan linter dari server', function () {
    $res = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => 10,
        'deskripsi' => 'Memahami konsep bilangan bulat dalam kehidupan sehari-hari',
    ])->assertOk()->assertJsonPath('success', true);

    $peringatan = collect($res->json('peringatan'));

    expect($peringatan->contains(fn ($w) => str_contains($w, 'memahami')))->toBeTrue();
});

test('deteksi level kognitif mengutamakan KKO utama di awal rumusan', function () {
    expect(CapaianPembelajaran::deteksiLevelKognitif('Menganalisis data dengan menyebutkan pola'))
        ->toBe('C4')
        ->and(CapaianPembelajaran::deteksiLevelKognitif('Membuat laporan dari hasil yang dianalisis'))
        ->toBe('C6');
});

/* ------------------------------------------------------------------
 | Relasi TP ? CP dan cakupan
 ------------------------------------------------------------------ */

test('batch menyimpan cp_id dan mengisi kode serta elemen dari master CP', function () {
    $master = CapaianPembelajaran::create([
        'kode' => 'MAT.CP.1',
        'deskripsi' => 'CP bilangan fase E',
        'elemen_cp' => 'Bilangan',
        'fase' => 'E',
        'mapel_id' => $this->mapel->id,
    ]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.batch'), [
        'skip_duplicates' => false,
        'data' => [[
            'mapel_id' => $this->mapel->id,
            'tingkat' => 10,
            'deskripsi' => 'Mengidentifikasi pola bilangan melalui tabel',
            'cp_id' => $master->id,
        ]],
    ])->assertOk();

    $tp = CapaianPembelajaran::whereNotNull('teacher_id')->latest('id')->firstOrFail();

    expect((int) $tp->cp_id)->toBe((int) $master->id)
        ->and($tp->kode_cp)->toBe('MAT.CP.1')
        ->and($tp->elemen_cp)->toBe('Bilangan');
});

test('batch menolak cp_id dari mapel lain', function () {
    $mapelLain = Subject::create(['code' => 'CP046-LAIN', 'name' => 'Fisika']);
    $master = CapaianPembelajaran::create([
        'kode' => 'FIS.CP.1',
        'deskripsi' => 'CP fisika',
        'fase' => 'E',
        'mapel_id' => $mapelLain->id,
    ]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.batch'), [
        'skip_duplicates' => false,
        'data' => [[
            'mapel_id' => $this->mapel->id,
            'tingkat' => 10,
            'deskripsi' => 'Mengidentifikasi pola bilangan melalui tabel',
            'cp_id' => $master->id,
        ]],
    ])->assertStatus(422);

    expect(CapaianPembelajaran::whereNotNull('teacher_id')->count())->toBe(0);
});

test('cakupan CP menghitung TP approved dan mengabaikan draft', function () {
    $cpA = CapaianPembelajaran::create(['kode' => 'MAT.CP.A', 'deskripsi' => 'CP A', 'elemen_cp' => 'Aljabar', 'fase' => 'E', 'mapel_id' => $this->mapel->id]);
    $cpB = CapaianPembelajaran::create(['kode' => 'MAT.CP.B', 'deskripsi' => 'CP B', 'elemen_cp' => 'Geometri', 'fase' => 'E', 'mapel_id' => $this->mapel->id]);

    CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_semester_id' => $this->semester->id,
        'kode' => '10.1',
        'deskripsi' => 'TP yang menutup CP A',
        'cp_id' => $cpA->id,
        'status' => 'approved',
        'is_active' => true,
    ]);
    CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_semester_id' => $this->semester->id,
        'kode' => '10.2',
        'deskripsi' => 'TP draft yang menutup CP B',
        'cp_id' => $cpB->id,
        'status' => 'draft',
        'is_active' => true,
    ]);

    $hasil = app(App\Services\CakupanCpService::class)->untuk($this->teacher, $this->mapel->id, 'E');

    expect($hasil['total'])->toBe(2)
        ->and($hasil['tercakup'])->toBe(1)
        ->and($hasil['persen'])->toBe(50.0)
        ->and($hasil['baris'][0]['oleh'])->toBe(['10.1'])
        ->and($hasil['baris'][1]['tercakup'])->toBeFalse();
});

test('halaman TP menampilkan cakupan CP saat mapel difilter', function () {
    $master = CapaianPembelajaran::create(['kode' => 'MAT.CP.1', 'deskripsi' => 'CP A', 'elemen_cp' => 'Bilangan', 'fase' => 'E', 'mapel_id' => $this->mapel->id]);
    CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_semester_id' => $this->semester->id,
        'kode' => '10.1',
        'deskripsi' => 'TP yang menutup CP A',
        'cp_id' => $master->id,
        'status' => 'approved',
        'is_active' => true,
    ]);

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.tujuan.index', ['mapel_id' => $this->mapel->id]))
        ->assertOk()
        ->assertSee('Cakupan CP 046')
        ->assertSee('1/1 CP (100%)')
        // Label elemen dirakit server; dulu @endphp yang menempel pada {{ }}
        // membuat placeholder Blade tampil mentah di chip.
        ->assertSee('Bilangan')
        ->assertDontSee('@__raw_block', false)
        ->assertDontSee('$elemenTampil', false);
});

test('master CP yang punya TP turunan tidak dapat dihapus', function () {
    $master = CapaianPembelajaran::create(['kode' => 'MAT.CP.1', 'deskripsi' => 'CP A', 'fase' => 'E', 'mapel_id' => $this->mapel->id]);
    CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_semester_id' => $this->semester->id,
        'kode' => '10.1',
        'deskripsi' => 'TP turunan',
        'cp_id' => $master->id,
    ]);

    $this->actingAs($this->admin)
        ->deleteJson(route('cbt.quality.capaian.destroy', ['id' => $master->id]))
        ->assertStatus(422);

    expect(CapaianPembelajaran::find($master->id))->not->toBeNull();
});
