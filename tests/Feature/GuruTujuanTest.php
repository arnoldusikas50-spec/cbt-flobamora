<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\TujuanGuruService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function tpUser(string $username, string $role): User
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

function tpGuru(User $user, string $nip, string $nama): Teacher
{
    return Teacher::create([
        'user_id' => $user->id,
        'nip' => $nip,
        'name' => $nama,
        'email' => strtolower($nama).'@sekolah.sch.id',
    ]);
}

function tpBaris(Teacher $guru, array $attrs): CapaianPembelajaran
{
    return CapaianPembelajaran::create(array_merge([
        'teacher_id' => $guru->id,
        'mapel_id' => Subject::query()->orderBy('id')->value('id'),
        'academic_year_id' => AcademicYear::query()->where('is_active', true)->value('id'),
        'academic_semester_id' => AcademicSemester::query()->where('is_active', true)->value('id'),
        'tingkat' => '10',
        'fase' => 'E',
        'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca',
        'kode' => '10.1',
        'level_kognitif' => 'C4',
        'is_active' => true,
    ], $attrs));
}

/** Butir kartu soal yang merujuk TP — dipakai untuk menguji gerbang "sedang digunakan". */
function tpPakai(CapaianPembelajaran $tp): KartusoalItem
{
    $kartu = Kartusoal::create([
        'judul' => 'Kisi-Kisi TP',
        'created_by' => User::query()->orderBy('id')->value('id'),
        'updated_by' => User::query()->orderBy('id')->value('id'),
        'status' => 'approved',
        'subject_id' => $tp->mapel_id,
        'teacher_id' => $tp->teacher_id,
        'academic_year_id' => $tp->academic_year_id,
        'academic_semester_id' => $tp->academic_semester_id,
        'level' => '10',
    ]);

    return KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'tujuan_pembelajaran_id' => $tp->id,
        'nomor' => 1,
    ]);
}

beforeEach(function () {
    // Rute tulis memakai throttle; mode parallel menjalankan test dalam urutan acak.
    Cache::clear();

    $this->guru = tpUser('tujuanguru', 'guru');
    $this->guruLain = tpUser('tujuanguru2', 'guru');
    $this->admin = tpUser('tujuanadmin', 'admin');
    $this->siswa = tpUser('tujuansiswa', 'siswa');

    $this->teacher = tpGuru($this->guru, '199001010001', 'Bu Tujuan');
    $this->teacherLain = tpGuru($this->guruLain, '199001010002', 'Bu Tujuan Dua');

    $this->mapel = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
    $this->mapelLain = Subject::create(['code' => 'BIA', 'name' => 'Bahasa Indonesia']);

    // Guru hanya boleh menulis TP untuk mapel yang diampukan (assignments.mapel_kelas).
    $this->teacher->update(['assignments' => [
        'mapel_kelas' => [
            ['id_mapel' => $this->mapel->id, 'nama_mapel' => $this->mapel->name, 'kelas' => [], 'kelas_id' => []],
            ['id_mapel' => $this->mapelLain->id, 'nama_mapel' => $this->mapelLain->name, 'kelas' => [], 'kelas_id' => []],
        ],
        'ekstra_kelas' => [],
    ]]);

    $this->tahun = AcademicYear::create(['year' => '2026/2027', 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
    $this->semesterLalu = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Genap',
        'is_active' => false,
    ]);
});

/* ------------------------------------------------------------------
 | Lingkup baca
 ------------------------------------------------------------------ */

test('daftar TP hanya memuat baris guru ini, bukan guru lain maupun master CP', function () {
    tpBaris($this->teacher, ['kode' => '10.1', 'deskripsi' => 'Rumusan milik bu Tujuan sendiri']);
    tpBaris($this->teacherLain, ['kode' => '10.1', 'deskripsi' => 'Rumusan milik guru sebelah']);
    CapaianPembelajaran::create([
        'kode' => 'CP-001',
        'deskripsi' => 'Master capaian pembelajaran kelolaan admin',
        'mapel_id' => $this->mapel->id,
    ]);

    $response = $this->actingAs($this->guru)->get(route('cbt.guru.tujuan.index'));

    $response->assertOk()
        ->assertSee('Rumusan milik bu Tujuan sendiri')
        ->assertDontSee('Rumusan milik guru sebelah')
        ->assertDontSee('Master capaian pembelajaran kelolaan admin');

    // Kode yang sama kini sah untuk dua guru: indeks unik global CI4 sudah dilepas.
    expect(CapaianPembelajaran::where('kode', '10.1')->count())->toBe(2);
});

test('admin memilih guru lewat id_guru dan tanpa pilihan ia melihat kosong', function () {
    tpBaris($this->teacherLain, ['deskripsi' => 'Rumusan milik guru sebelah']);

    $this->actingAs($this->admin)
        ->get(route('cbt.guru.tujuan.index', ['id_guru' => $this->teacherLain->id]))
        ->assertOk()
        ->assertSee('Rumusan milik guru sebelah');

    $this->actingAs($this->admin)
        ->get(route('cbt.guru.tujuan.index'))
        ->assertOk()
        ->assertSee('Belum ada guru yang dipilih');
});

test('guru mengabaikan id_guru dari klien dan hanya memakai barisnya sendiri', function () {
    tpBaris($this->teacherLain, ['kode' => '10.9', 'deskripsi' => 'Rumusan milik guru sebelah']);

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.tujuan.index', ['id_guru' => $this->teacherLain->id]))
        ->assertOk()
        ->assertDontSee('Rumusan milik guru sebelah');
});

test('statistik per mapel mengikuti scope semester yang dipilih', function () {
    tpBaris($this->teacher, ['kode' => '10.1', 'deskripsi' => 'Rumusan semester aktif satu', 'mapel_id' => $this->mapel->id]);
    tpBaris($this->teacher, ['kode' => '10.2', 'deskripsi' => 'Rumusan semester aktif dua', 'mapel_id' => $this->mapelLain->id]);
    tpBaris($this->teacher, [
        'kode' => '10.3',
        'deskripsi' => 'Rumusan semester lalu',
        'mapel_id' => $this->mapel->id,
        'academic_semester_id' => $this->semesterLalu->id,
    ]);

    // Tanpa filter semester: semua TP tampil dan statistik menghitung keduanya.
    $semua = $this->actingAs($this->guru)->get(route('cbt.guru.tujuan.index'));
    $semua->assertOk();
    expect($semua->viewData('tujuanList')->count())->toBe(3)
        ->and($semua->viewData('stats')[$this->mapel->id]['count'])->toBe(2)
        ->and($semua->viewData('stats')[$this->mapelLain->id]['count'])->toBe(1);

    // Filter semester aktif: daftar dan statistik sama-sama menyempit.
    $aktif = $this->actingAs($this->guru)
        ->get(route('cbt.guru.tujuan.index', ['semester' => $this->semester->id]));
    $aktif->assertOk();
    expect($aktif->viewData('tujuanList')->count())->toBe(2)
        ->and($aktif->viewData('stats')[$this->mapel->id]['count'])->toBe(1)
        ->and($aktif->viewData('stats')[$this->mapelLain->id]['count'])->toBe(1)
        ->and($aktif->viewData('tujuanList')->pluck('deskripsi'))->not->toContain('Rumusan semester lalu');

    // Filter semester lalu: hanya baris semester itu.
    $lalu = $this->actingAs($this->guru)
        ->get(route('cbt.guru.tujuan.index', ['semester' => $this->semesterLalu->id]));
    $lalu->assertOk();
    expect($lalu->viewData('tujuanList')->count())->toBe(1)
        ->and($lalu->viewData('stats')[$this->mapel->id]['count'])->toBe(1)
        ->and($lalu->viewData('stats'))->not->toHaveKey($this->mapelLain->id);
});

test('role selain admin guru panitia ditolak', function () {
    $this->actingAs($this->siswa)->get(route('cbt.guru.tujuan.index'))->assertForbidden();
});

test('filter tingkat dan status membatasi baris', function () {
    tpBaris($this->teacher, ['kode' => '10.1', 'tingkat' => '10', 'deskripsi' => 'Rumusan kelas sepuluh yang aktif']);
    tpBaris($this->teacher, ['kode' => '12.1', 'tingkat' => '12', 'is_active' => false, 'deskripsi' => 'Rumusan kelas dua belas yang nonaktif']);

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.tujuan.index', ['tingkat' => '12', 'status' => 'nonaktif']))
        ->assertOk()
        ->assertSee('Rumusan kelas dua belas yang nonaktif')
        ->assertDontSee('Rumusan kelas sepuluh yang aktif');
});

/* ------------------------------------------------------------------
 | Tulis
 ------------------------------------------------------------------ */

test('store mengisi guru, semester aktif, kode otomatis dan level dari KKO', function () {
    $response = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => 10,
        'deskripsi' => 'Menyusun laporan hasil percobaan fisika secara berkelompok',
        'materi_pokok' => 'Laporan percobaan',
    ]);

    $response->assertOk()->assertJson(['success' => true]);

    $tp = CapaianPembelajaran::latest('id')->first();

    expect((int) $tp->teacher_id)->toBe($this->teacher->id)
        ->and((int) $tp->academic_semester_id)->toBe($this->semester->id)
        ->and((int) $tp->academic_year_id)->toBe($this->tahun->id)
        ->and($tp->kode)->toBe('10.1')
        ->and($tp->fase)->toBe('E')
        ->and($tp->level_kognitif)->toBe('C6')
        ->and((bool) $tp->is_active)->toBeTrue();
});

test('kode yang sudah dipakai pada mapel dan semester yang sama ditolak', function () {
    tpBaris($this->teacher, ['kode' => '10.1']);

    $tolak = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $this->mapel->id,
        'kode' => '10.1',
        'deskripsi' => 'Membandingkan nilai tempat pada bilangan cacah besar',
    ]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('Kode TP 10.1 sudah dipakai');
});

test('rumusan di bawah sepuluh karakter ditolak', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $this->mapel->id,
        'deskripsi' => 'TP pendek',
    ])->assertStatus(422);
});

test('guru ditolak menulis TP untuk mapel yang tidak diampukan', function () {
    $mapelAsing = Subject::create(['code' => 'SEJ', 'name' => 'Sejarah']);

    $tolak = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $mapelAsing->id,
        'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca',
    ]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('mata pelajaran yang diampukan')
        ->and(CapaianPembelajaran::count())->toBe(0);
});

test('guru tanpa penugasan mapel tidak bisa menulis TP sama sekali', function () {
    $this->teacher->update(['assignments' => ['mapel_kelas' => [], 'ekstra_kelas' => []]]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $this->mapel->id,
        'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca',
    ])->assertStatus(422);
});

test('admin tetap boleh menulis TP untuk mapel di luar penugasan guru', function () {
    $mapelAsing = Subject::create(['code' => 'SEJ', 'name' => 'Sejarah']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.guru.tujuan.store', ['id_guru' => $this->teacher->id]), [
            'mapel_id' => $mapelAsing->id,
            'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);
});

test('update hanya boleh pada baris milik sendiri', function () {
    $punyaSendiri = tpBaris($this->teacher, ['kode' => '10.1', 'deskripsi' => 'Rumusan lama milik sendiri yang masih panjang']);
    $punyaSebelah = tpBaris($this->teacherLain, ['kode' => '10.2', 'deskripsi' => 'Rumusan guru sebelah yang juga panjang']);

    $this->actingAs($this->guru)->putJson(route('cbt.guru.tujuan.update', $punyaSendiri->id), [
        'mapel_id' => $this->mapel->id,
        'kode' => '10.1',
        'tingkat' => 10,
        'deskripsi' => 'Rumusan baru hasil koreksi guru',
        'level_kognitif' => 'C2',
    ])->assertOk()->assertJson(['success' => true]);

    expect($punyaSendiri->refresh()->deskripsi)->toBe('Rumusan baru hasil koreksi guru')
        ->and($punyaSendiri->refresh()->level_kognitif)->toBe('C2');

    $tolak = $this->actingAs($this->guru)->putJson(route('cbt.guru.tujuan.update', $punyaSebelah->id), [
        'mapel_id' => $this->mapel->id,
        'deskripsi' => 'Rumusan baru yang cukup panjang untuk lolos validasi',
    ]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('bukan milik Anda')
        ->and($punyaSebelah->refresh()->deskripsi)->toBe('Rumusan guru sebelah yang juga panjang');
});

test('mengubah TP hanya mengisi kisi-kisi butir yang masih kosong', function () {
    $tp = tpBaris($this->teacher, ['kode' => '10.1', 'materi_pokok' => null]);

    $kosong = tpPakai($tp);
    $sudahDiisi = KartusoalItem::create([
        'kartu_soal_id' => $kosong->kartu_soal_id,
        'question_type' => 'pg',
        'tujuan_pembelajaran_id' => $tp->id,
        'nomor' => 2,
        'materi' => 'Materi khusus butir ini',
        'level_kognitif' => 'C5',
    ]);

    $this->actingAs($this->guru)->putJson(route('cbt.guru.tujuan.update', $tp->id), [
        'mapel_id' => $this->mapel->id,
        'kode' => '10.1',
        'tingkat' => 10,
        'deskripsi' => 'Menganalisis hubungan kausalitas dalam teks eksplanasi',
        'level_kognitif' => 'C4',
        'materi_pokok' => 'Teks eksplanasi',
    ])->assertOk();

    expect($kosong->refresh()->materi)->toBe('Teks eksplanasi')
        ->and($kosong->refresh()->level_kognitif)->toBe('C4')
        // CI4 menimpa seluruh butir; koreksi guru per butir harus tetap tinggal.
        ->and($sudahDiisi->refresh()->materi)->toBe('Materi khusus butir ini')
        ->and($sudahDiisi->refresh()->level_kognitif)->toBe('C5');
});

test('next-kode memberi nomor berikutnya dalam lingkup mapel dan semester', function () {
    tpBaris($this->teacher, ['kode' => '10.1']);
    tpBaris($this->teacher, ['kode' => '10.2', 'deskripsi' => 'Rumusan kedua yang cukup panjang']);

    $this->actingAs($this->guru)
        ->getJson(route('cbt.guru.tujuan.next_kode', ['mapel_id' => $this->mapel->id, 'tingkat' => 10]))
        ->assertOk()
        ->assertJson(['success' => true, 'kode' => '10.3']);
});

test('cp-opsi hanya membaca master CP sekolah', function () {
    CapaianPembelajaran::create(['kode' => 'CP-E-01', 'deskripsi' => 'Master capaian fase E matematika', 'mapel_id' => $this->mapel->id, 'tingkat' => 'E']);
    tpBaris($this->teacherLain, ['kode' => '10.7', 'deskripsi' => 'Rumusan guru sebelah yang jangan ikut muncul']);

    $response = $this->actingAs($this->guru)
        ->getJson(route('cbt.guru.tujuan.cp_opsi', ['mapel_id' => $this->mapel->id]))
        ->assertOk();

    $kode = array_column($response->json('data'), 'kode');

    expect($kode)->toBe(['CP-E-01']);
});

/* ------------------------------------------------------------------
 | Hapus & status
 ------------------------------------------------------------------ */

test('hapus menolak TP yang masih dipakai kartu soal', function () {
    $tp = tpBaris($this->teacher, ['kode' => '10.1']);
    tpPakai($tp);

    $tolak = $this->actingAs($this->guru)->deleteJson(route('cbt.guru.tujuan.destroy', $tp->id));

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('sedang digunakan')
        ->and(CapaianPembelajaran::find($tp->id))->not->toBeNull();
});

test('hapus milik guru lain ditolak', function () {
    $punyaSebelah = tpBaris($this->teacherLain, ['kode' => '10.1']);

    $tolak = $this->actingAs($this->guru)->deleteJson(route('cbt.guru.tujuan.destroy', $punyaSebelah->id));

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('milik guru lain')
        ->and(CapaianPembelajaran::find($punyaSebelah->id))->not->toBeNull();
});

test('hapus biasa menghilangkan baris yang bebas', function () {
    $tp = tpBaris($this->teacher, ['kode' => '10.1']);

    $this->actingAs($this->guru)->deleteJson(route('cbt.guru.tujuan.destroy', $tp->id))
        ->assertOk()
        ->assertJson(['success' => true, 'deleted' => 1]);

    expect(CapaianPembelajaran::find($tp->id))->toBeNull();
});

test('hapus massal melaporkan sebagian tanpa menyentuh milik guru lain', function () {
    $bebas = tpBaris($this->teacher, ['kode' => '10.1']);
    $dipakai = tpBaris($this->teacher, ['kode' => '10.2', 'deskripsi' => 'Rumusan kedua yang cukup panjang']);
    $sebelah = tpBaris($this->teacherLain, ['kode' => '10.3', 'deskripsi' => 'Rumusan guru sebelah yang juga panjang']);
    tpPakai($dipakai);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.bulk_destroy'), [
        'ids' => [$bebas->id, $dipakai->id, $sebelah->id],
    ])->assertOk()->assertJson([
        'success' => true,
        'deleted' => 1,
        'used' => 1,
        'not_owned' => 1,
    ]);

    expect(CapaianPembelajaran::find($bebas->id))->toBeNull()
        ->and(CapaianPembelajaran::find($dipakai->id))->not->toBeNull()
        ->and(CapaianPembelajaran::find($sebelah->id))->not->toBeNull();
});

test('toggle menonaktifkan yang bebas dan menolak yang terpakai', function () {
    $bebas = tpBaris($this->teacher, ['kode' => '10.1']);
    $dipakai = tpBaris($this->teacher, ['kode' => '10.2', 'deskripsi' => 'Rumusan kedua yang cukup panjang']);
    tpPakai($dipakai);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.toggle', $bebas->id), ['status' => 'nonaktif'])
        ->assertOk()
        ->assertJson(['success' => true, 'affected' => 1]);

    expect((bool) $bebas->refresh()->is_active)->toBeFalse();

    $tolak = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.toggle', $dipakai->id), ['status' => 'nonaktif']);
    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('tidak dapat dinonaktifkan');

    // Mengaktifkan kembali selalu boleh.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.toggle', $bebas->id), ['status' => 'aktif'])
        ->assertOk();
    expect((bool) $bebas->refresh()->is_active)->toBeTrue();
});

test('toggle massal melewati milik guru lain', function () {
    $bebas = tpBaris($this->teacher, ['kode' => '10.1']);
    $sebelah = tpBaris($this->teacherLain, ['kode' => '10.2', 'deskripsi' => 'Rumusan guru sebelah yang juga panjang']);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.bulk_toggle'), [
        'ids' => [$bebas->id, $sebelah->id],
        'status' => 'nonaktif',
    ])->assertOk()->assertJson(['success' => true, 'affected' => 1]);

    expect((bool) $bebas->refresh()->is_active)->toBeFalse()
        ->and((bool) $sebelah->refresh()->is_active)->toBeTrue();
});

/* ------------------------------------------------------------------
 | Duplikasi & salin semester
 ------------------------------------------------------------------ */

test('duplikasi memberi akhiran copy dan aman ditekan dua kali', function () {
    $asal = tpBaris($this->teacher, ['kode' => '10.1', 'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca']);

    foreach ([1, 2] as $i) {
        $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.duplicate', $asal->id))
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    $kode = CapaianPembelajaran::where('teacher_id', $this->teacher->id)->pluck('kode')->sort()->values()->all();

    expect($kode)->toBe(['10.1', '10.1-COPY', '10.1-COPY2'])
        ->and(CapaianPembelajaran::where('kode', '10.1-COPY2')->value('deskripsi'))
        ->toBe('Menganalisis struktur teks eksplanasi yang dibaca (Salinan)');
});

test('duplikasi milik guru lain ditolak', function () {
    $sebelah = tpBaris($this->teacherLain, ['kode' => '10.1']);

    $tolak = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.duplicate', $sebelah->id));
    $tolak->assertStatus(422);
    expect(CapaianPembelajaran::count())->toBe(1);
});

test('salin dari semester membawa rumusan dan melewati yang sudah ada', function () {
    tpBaris($this->teacher, ['kode' => '10.1', 'academic_semester_id' => $this->semesterLalu->id, 'deskripsi' => 'Rumusan lama yang akan disalin ke semester aktif']);
    tpBaris($this->teacher, ['kode' => '10.2', 'academic_semester_id' => $this->semesterLalu->id, 'deskripsi' => 'Rumusan kedua lama yang juga panjang']);
    // Semester tujuan sudah memegang teks pertama, dan kodenya (10.2) akan bentrok.
    tpBaris($this->teacher, ['kode' => '10.2', 'deskripsi' => 'Rumusan lama yang akan disalin ke semester aktif']);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.copy_from'), [
        'mapel_id' => $this->mapel->id,
        'semester_asal' => $this->semesterLalu->id,
    ])->assertOk()->assertJson(['success' => true, 'copied' => 1, 'skipped' => 1]);

    $baru = CapaianPembelajaran::query()->where('academic_semester_id', $this->semester->id)->orderByDesc('id')->first();

    expect($baru->deskripsi)->toBe('Rumusan kedua lama yang juga panjang')
        // Kode 10.2 sudah terpakai di semester tujuan, jadi nomor diambil alih oleh kodeBerikut().
        ->and($baru->kode)->toBe('10.3');
});

test('salin dari semester aktif itu sendiri ditolak', function () {
    $tolak = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.copy_from'), [
        'mapel_id' => $this->mapel->id,
        'semester_asal' => $this->semester->id,
    ]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('sama');
});

/* ------------------------------------------------------------------
 | Batch & impor
 ------------------------------------------------------------------ */

test('batch menyimpan yang baru dan melewati rumusan yang mirip', function () {
    tpBaris($this->teacher, ['kode' => '10.1', 'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca']);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.batch'), [
        'data' => [
            ['mapel_id' => $this->mapel->id, 'tingkat' => 10, 'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca'],
            ['mapel_id' => $this->mapel->id, 'tingkat' => 10, 'deskripsi' => 'Menyimpulkan gagasan pokok tiap paragraf'],
            ['mapel_id' => $this->mapel->id, 'tingkat' => 10, 'deskripsi' => 'pendek'],
        ],
    ])->assertOk()->assertJson(['success' => true, 'saved' => 1, 'skipped' => 2]);

    expect(CapaianPembelajaran::where('teacher_id', $this->teacher->id)->count())->toBe(2);
});

test('batch mode timpa membuang yang lama tetapi melindungi yang dipakai', function () {
    $bebas = tpBaris($this->teacher, ['kode' => '10.1', 'deskripsi' => 'Rumusan lama satu yang cukup untuk dihapus']);
    $dipakai = tpBaris($this->teacher, ['kode' => '10.2', 'deskripsi' => 'Rumusan lama dua yang sudah terpakai']);
    tpPakai($dipakai);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.batch'), [
        'replace' => 1,
        'data' => [
            ['mapel_id' => $this->mapel->id, 'tingkat' => 10, 'deskripsi' => 'Merancang percobaan sederhana tentang gaya'],
            ['mapel_id' => $this->mapel->id, 'tingkat' => 10, 'deskripsi' => 'Rumusan lama dua yang sudah terpakai'],
        ],
    ])->assertOk()->assertJson(['success' => true, 'saved' => 1, 'replaced' => 1, 'protected' => 1]);

    expect(CapaianPembelajaran::find($bebas->id))->toBeNull()
        ->and(CapaianPembelajaran::find($dipakai->id))->not->toBeNull()
        ->and(CapaianPembelajaran::count())->toBe(2);
});

test('template xlsx diimpor kembali menjadi satu tujuan pembelajaran', function () {
    $res = $this->actingAs($this->guru)->get(route('cbt.guru.tujuan.template'))->assertOk();
    $tmp = tempnam(sys_get_temp_dir(), 'tp').'.xlsx';
    file_put_contents($tmp, $res->streamedContent());

    $this->actingAs($this->guru)->post(route('cbt.guru.tujuan.import'), [
        'mapel_id' => $this->mapel->id,
        'file_csv' => new \Illuminate\Http\UploadedFile($tmp, 'tp.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
    ])->assertOk()->assertJson(['success' => true, 'saved' => 1]);

    $tp = CapaianPembelajaran::first();

    expect($tp->kode)->toBe('10.1')
        ->and((int) $tp->teacher_id)->toBe($this->teacher->id)
        ->and($tp->tingkat)->toBe('10')
        ->and($tp->fase)->toBe('E');
});

test('impor csv format lengkap membaca sebelas kolom', function () {
    $isi = "Kode TP,Rumusan TP,Level,Tingkat,Fase,Materi Pokok,Kode CP,Elemen CP,Sikap,Keterampilan,KKTP\n"
        .'11.1,Mengevaluasi efektivitas metode numerik,C5,11,F,Metode Numerik,CP-F-01,Membaca,Santun,Menulis,76-100 sangat baik';

    $this->actingAs($this->guru)->post(route('cbt.guru.tujuan.import'), [
        'mapel_id' => $this->mapelLain->id,
        'file_csv' => UploadedFile::fake()->createWithContent('lengkap.csv', $isi),
    ])->assertOk()->assertJson(['success' => true, 'saved' => 1]);

    $tp = CapaianPembelajaran::first();

    expect($tp->kode)->toBe('11.1')
        ->and($tp->level_kognitif)->toBe('C5')
        ->and($tp->kode_cp)->toBe('CP-F-01')
        ->and($tp->kriteria_ketercapaian)->toBe('76-100 sangat baik');
});

test('impor csv dengan header tertukar atau kolom tidak dikenal ditolak', function () {
    // Kolom tertukar: posisi 0 seharusnya "kode", ditemukan "tingkat".
    $isi = "Tingkat,Kode TP,Rumusan TP\n10,10.1,Menganalisis struktur teks eksplanasi";

    $this->actingAs($this->guru)->post(route('cbt.guru.tujuan.import'), [
        'mapel_id' => $this->mapel->id,
        'file_csv' => UploadedFile::fake()->createWithContent('salah.csv', $isi),
    ])->assertStatus(422);

    // Jumlah kolom di antara format ringkas dan lengkap tidak dikenal.
    $isi2 = "Kode TP,Rumusan TP,Level,Tingkat,Fase\n10.1,Menganalisis struktur,C3,10,E";

    $this->actingAs($this->guru)->post(route('cbt.guru.tujuan.import'), [
        'mapel_id' => $this->mapel->id,
        'file_csv' => UploadedFile::fake()->createWithContent('aneh.csv', $isi2),
    ])->assertStatus(422);

    expect(CapaianPembelajaran::whereNotNull('teacher_id')->count())->toBe(0);
});

test('impor berkas tanpa baris data ditolak', function () {
    $this->actingAs($this->guru)->post(route('cbt.guru.tujuan.import'), [
        'mapel_id' => $this->mapel->id,
        'file_csv' => UploadedFile::fake()->createWithContent('kosong.csv', "Kode TP,Rumusan TP,Tingkat\n"),
    ])->assertStatus(422);
});

test('ekspor xlsx hanya memuat baris guru ini', function () {
    tpBaris($this->teacher, ['kode' => '10.1', 'deskripsi' => 'Rumusan milik bu Tujuan sendiri']);
    tpBaris($this->teacherLain, ['kode' => '10.2', 'deskripsi' => 'Rumusan milik guru sebelah']);

    $response = $this->actingAs($this->guru)->get(route('cbt.guru.tujuan.export'))->assertOk();

    $tmp = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
    file_put_contents($tmp, $response->streamedContent());
    $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp)->getActiveSheet();
    unlink($tmp);
    $isi = implode("\n", array_map(
        fn (array $sel) => implode(',', array_map('strval', $sel)),
        $sheet->toArray()
    ));

    expect($isi)->toContain('Rumusan milik bu Tujuan sendiri')
        ->and($isi)->toContain('Kode TP')
        ->and($isi)->not->toContain('Rumusan milik guru sebelah');
});

test('ekspor xlsx menolak admin yang belum memilih guru', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.guru.tujuan.export'))
        ->assertNotFound();
});

test('guru mengirim id_guru menerima peringatan param diabaikan', function () {
    tpBaris($this->teacher, ['kode' => '10.1', 'deskripsi' => 'Rumusan milik bu Tujuan sendiri']);
    tpBaris($this->teacherLain, ['kode' => '10.2', 'deskripsi' => 'Rumusan milik guru sebelah']);

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.tujuan.index', ['id_guru' => $this->teacherLain->id]))
        ->assertOk()
        ->assertSee('Parameter id_guru diabaikan')
        ->assertDontSee('Rumusan milik guru sebelah');
});

/* ------------------------------------------------------------------
 | KKTP dengan AI
 ------------------------------------------------------------------ */

test('kktp memakai kunci api guru dan mengembalikan teks ai', function () {
    config(['ai.gemini.max_retries' => 1]);
    $this->teacher->update(['gemini_api_key' => 'kunci-guru-123']);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => '{"kktp":"Peserta didik mencapai TP bila mampu membedakan fakta dan opini."}']]],
            ]],
        ]),
    ]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.kktp'), [
        'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca',
        'level_kognitif' => 'C4',
        'materi_pokok' => 'Teks eksplanasi',
    ])->assertOk()->assertJson(['success' => true, 'kktp' => 'Peserta didik mencapai TP bila mampu membedakan fakta dan opini.']);

    Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'kunci-guru-123'));
});

test('kktp tanpa api key membalas pesan yang jelas', function () {
    config(['ai.gemini.api_key' => '']);

    $tolak = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.kktp'), [
        'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca',
    ]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('API Key Gemini belum diatur');
});

test('kktp balas dengan json di dalam pagar markdown tetap terbaca', function () {
    config(['ai.gemini.max_retries' => 1]);
    config(['ai.gemini.api_key' => 'kunci-sistem']);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => "```json\n{\"kktp\":\"Lulus bila skor di atas 75.\"}\n```"]]],
            ]],
        ]),
    ]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.kktp'), [
        'deskripsi' => 'Menyimpulkan gagasan pokok setiap paragraf yang dibaca',
    ])->assertOk()->assertJson(['kktp' => 'Lulus bila skor di atas 75.']);
});

test('batch menolak campuran semester', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.batch'), [
        'data' => [
            ['mapel_id' => $this->mapel->id, 'academic_semester_id' => $this->semester->id, 'deskripsi' => 'Rumusan semester aktif yang panjang'],
            ['mapel_id' => $this->mapel->id, 'academic_semester_id' => $this->semesterLalu->id, 'deskripsi' => 'Rumusan semester lalu yang panjang'],
        ],
    ])->assertStatus(422);

    expect(CapaianPembelajaran::count())->toBe(0);
});

test('batch menyeragamkan baris tanpa semester ke semester yang dikirim', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.batch'), [
        'skip_duplicates' => false,
        'data' => [
            ['mapel_id' => $this->mapel->id, 'academic_semester_id' => $this->semesterLalu->id, 'deskripsi' => 'Rumusan pertama semester lalu'],
            ['mapel_id' => $this->mapel->id, 'deskripsi' => 'Rumusan kedua tanpa semester'],
        ],
    ])->assertOk();

    expect(CapaianPembelajaran::where('academic_semester_id', $this->semesterLalu->id)->count())->toBe(2);
});

test('next-kode menghitung nomor per awalan kelas', function () {
    tpBaris($this->teacher, ['kode' => '10.1']);
    tpBaris($this->teacher, ['kode' => '10.2']);

    $this->actingAs($this->guru)
        ->getJson(route('cbt.guru.tujuan.next_kode', ['mapel_id' => $this->mapel->id, 'tingkat' => 11]))
        ->assertOk()
        ->assertJson(['kode' => '11.1']);

    $this->actingAs($this->guru)
        ->getJson(route('cbt.guru.tujuan.next_kode', ['mapel_id' => $this->mapel->id, 'tingkat' => 10]))
        ->assertOk()
        ->assertJson(['kode' => '10.3']);
});

/* ------------------------------------------------------------------
 | Audit, duplikasi, dan siklus status
 ------------------------------------------------------------------ */

test('audit mencatat create update dan delete CP/TP', function () {
    $this->actingAs($this->guru);

    $tp = tpBaris($this->teacher, ['kode' => '10.9', 'deskripsi' => 'Rumusan audit yang cukup panjang']);
    $tp->update(['deskripsi' => 'Rumusan audit yang sudah diubah']);
    $tp->delete();

    $audit = App\Models\CapaianPembelajaranAudit::where('capaian_pembelajaran_id', $tp->id)->orderBy('id')->get();

    expect($audit->pluck('aksi')->all())->toBe(['CREATE', 'UPDATE', 'DELETE'])
        ->and((int) $audit->first()->user_id)->toBe((int) $this->guru->id)
        ->and($audit[1]->perubahan['baru'])->toHaveKey('deskripsi');
});

test('duplikasi TP menghasilkan draft tanpa alokasi ATP', function () {
    $asal = tpBaris($this->teacher, ['kode' => '10.1', 'urutan' => 1, 'jp' => 4]);

    $res = $this->actingAs($this->guru)
        ->postJson(route('cbt.guru.tujuan.duplicate', $asal->id))
        ->assertOk();

    $baru = CapaianPembelajaran::findOrFail((int) $res->json('id'));

    expect($baru->status)->toBe('draft')
        ->and($baru->urutan)->toBeNull()
        ->and($baru->jp)->toBeNull();
});

test('mengubah isi TP approved mengembalikan status ke draft', function () {
    $tp = tpBaris($this->teacher, ['kode' => '10.1', 'status' => 'approved']);

    $this->actingAs($this->guru)->putJson(route('cbt.guru.tujuan.update', $tp->id), [
        'mapel_id' => $this->mapel->id,
        'kode' => '10.1',
        'tingkat' => 10,
        'deskripsi' => 'Rumusan baru yang mengubah isi TP',
    ])->assertOk()->assertJsonPath('data.status', 'draft');

    expect($tp->fresh()->status)->toBe('draft');
});

test('halaman TP menyediakan editor ATP manual dan riwayatnya', function () {
    $this->actingAs($this->guru)
        ->get(route('cbt.guru.tujuan.index'))
        ->assertOk()
        ->assertSee('ATP Manual')
        ->assertSee('modalAtpManual', false)
        ->assertSee('Riwayat ATP');
});

test('approve mencatat penyetuju lalu edit mengosongkannya', function () {
    $tp = tpBaris($this->teacher, ['kode' => '10.1', 'status' => 'draft']);

    // Guru bukan reviewer: TP sendiri tidak boleh disetujui sendiri.
    $this->actingAs($this->guru)
        ->postJson(route('cbt.guru.tujuan.approve', $tp->id))
        ->assertStatus(403);

    // Admin/panitia menyetujui setelah memilih guru.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.guru.tujuan.approve', $tp->id), ['id_guru' => $this->teacher->id])
        ->assertOk();

    $tp->refresh();
    expect($tp->status)->toBe('approved')
        ->and((int) $tp->disetujui_oleh)->toBe((int) $this->admin->id)
        ->and($tp->disetujui_at)->not->toBeNull();

    $this->actingAs($this->guru)->putJson(route('cbt.guru.tujuan.update', $tp->id), [
        'mapel_id' => $this->mapel->id,
        'kode' => '10.1',
        'tingkat' => 10,
        'deskripsi' => 'Rumusan berubah setelah disetujui',
    ])->assertOk();

    $tp->refresh();
    expect($tp->status)->toBe('draft')
        ->and($tp->disetujui_oleh)->toBeNull()
        ->and($tp->disetujui_at)->toBeNull();
});

test('reject menandai TP ditolak lalu edit guru mengembalikan ke draft', function () {
    $tp = tpBaris($this->teacher, ['kode' => '10.1', 'status' => 'draft']);

    // Guru bukan reviewer: tidak boleh menolak TP sendiri.
    $this->actingAs($this->guru)
        ->postJson(route('cbt.guru.tujuan.reject', $tp->id))
        ->assertStatus(403);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.guru.tujuan.reject', $tp->id), ['id_guru' => $this->teacher->id])
        ->assertOk();

    expect($tp->fresh()->status)->toBe('rejected');

    // TP ditolak tidak bisa masuk ALUT (butuh minimal 2 TP).
    $tp2 = tpBaris($this->teacher, ['kode' => '10.2', 'status' => 'approved']);
    $this->actingAs($this->guru)
        ->postJson(route('cbt.guru.tujuan.alut'), [
            'mapel_id' => $this->mapel->id,
            'tp_ids' => [$tp->id, $tp2->id],
        ])->assertStatus(422);

    // Guru merevisi TP ditolak → kembali draft untuk ditinjau ulang.
    $this->actingAs($this->guru)->putJson(route('cbt.guru.tujuan.update', $tp->id), [
        'mapel_id' => $this->mapel->id,
        'kode' => '10.1',
        'tingkat' => 10,
        'deskripsi' => 'Revisi setelah ditolak',
    ])->assertOk()->assertJsonPath('data.status', 'draft');

    expect($tp->fresh()->status)->toBe('draft');
});

test('penomoran kode TP memakai semester efektif alokasi ATP', function () {
    TujuanPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        // Disimpan di semester lalu, tetapi dialokasikan ATP ke semester aktif.
        'academic_semester_id' => $this->semesterLalu->id,
        'atp_semester_id' => $this->semester->id,
        'tingkat' => '10',
        'fase' => 'E',
        'kode' => '10.1',
        'deskripsi' => 'TP yang tampil di semester aktif lewat alokasi ATP',
        'status' => 'approved',
        'is_active' => true,
    ]);

    expect(app(TujuanGuruService::class)->kodeBerikut($this->teacher, $this->mapel->id, $this->semester->id, 10))
        ->toBe('10.2');
});
