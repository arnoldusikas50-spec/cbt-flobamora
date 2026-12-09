<?php

use App\Models\Classroom;
use App\Models\Praktik;
use App\Models\PraktikFile;
use App\Models\PraktikHasil;
use App\Models\PraktikLog;
use App\Models\PraktikRubrik;
use App\Models\PraktikRubrikLevel;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\PraktikBerkasService;
use App\Services\PraktikKetersediaanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->mapel = Subject::create(['code' => 'MAP-PS-01', 'name' => 'Informatika']);
    $this->kelas = Classroom::create(['level' => '11', 'major' => 'RPL', 'name' => 'XI RPL 1']);
    $this->kelasLain = Classroom::create(['level' => '11', 'major' => 'TKJ', 'name' => 'XI TKJ 1']);

    $this->siswa = buatSiswa('siswa-a', 'Siswa A', $this->kelas->id);
    $this->siswaLain = buatSiswa('siswa-b', 'Siswa B', $this->kelas->id);
    $this->siswaBedakelas = buatSiswa('siswa-c', 'Siswa C', $this->kelasLain->id);

    $this->praktik = Praktik::create([
        'mapel_id' => $this->mapel->id,
        'kelas_id' => $this->kelas->id,
        'judul' => 'Praktik Membuat Fungsi',
        'instruksi' => 'Tulis fungsi penjumlahan.',
        'jenis_praktik' => 'coding',
        'format_pengumpulan' => 'kode',
        'tanggal_mulai' => Carbon::now()->subMinutes(10),
        'tanggal_selesai' => Carbon::now()->addDay(),
        'durasi_menit' => 60,
        'kkm' => 70,
        'aktifkan_penilaian_otomatis' => true,
        'aktifkan_anti_cheat' => true,
        'wajib_fullscreen' => true,
        'batas_tab_browser' => true,
        'batas_copy_paste' => false,
        'status' => 'aktif',
    ]);

    $rubrik = PraktikRubrik::create([
        'praktik_id' => $this->praktik->id,
        'kode_kriteria' => 'K1',
        'nama_kriteria' => 'Kebenaran kode',
        'bobot_persen' => 100,
        'tipe_penilaian' => 'otomatis',
        'urutan' => 1,
    ]);

    PraktikRubrikLevel::create([
        'rubrik_id' => $rubrik->id,
        'level' => 3,
        'nama_level' => 'Mahir',
        'nilai_min' => 86,
        'nilai_max' => 100,
        'indikator_otomatis' => ['contains_keywords' => ['function', 'return']],
    ]);
});

/**
 * Bersihkan unggahan yang tertinggal di folder publik setelah test berkas.
 */
afterEach(function () {
    $layanan = app(PraktikBerkasService::class);

    foreach (PraktikFile::all() as $file) {
        $layanan->delete($file->path_file);
    }
});

function buatSiswa(string $username, string $nama, int $kelasId): Student
{
    $user = User::create([
        'name' => $nama,
        'username' => $username,
        'email' => "$username@sekolah.sch.id",
        'password' => bcrypt('secret'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    // NIS acak 4 digit bisa bentrok antar pemanggilan dalam satu test;
    // penghitung statis menjamin unik (DB di-reset tiap test).
    static $nisUrut = 0;
    $nisUrut++;

    return Student::create([
        'user_id' => $user->id,
        'classroom_id' => $kelasId,
        'nis' => '9'.str_pad((string) $nisUrut, 4, '0', STR_PAD_LEFT),
        'name' => $nama,
    ]);
}

function mulaiPengerjaan(Praktik $praktik, Student $siswa, ?Carbon $waktuMulai = null): PraktikHasil
{
    return PraktikHasil::create([
        'praktik_id' => $praktik->id,
        'siswa_id' => $siswa->id,
        'kelas_id' => $siswa->classroom_id,
        'waktu_mulai' => $waktuMulai ?? Carbon::now(),
        'status_pengerjaan' => PraktikHasil::STATUS_SEDANG_MENGERJAKAN,
    ]);
}

test('daftar ujian praktik hanya menampilkan praktik aktif kelas siswa', function () {
    $tertutup = Praktik::create([
        'mapel_id' => $this->mapel->id,
        'kelas_id' => $this->kelas->id,
        'judul' => 'Praktik Selesai',
        'jenis_praktik' => 'hands_on',
        'format_pengumpulan' => 'teks',
        'tanggal_mulai' => Carbon::now()->subDays(5),
        'tanggal_selesai' => Carbon::now()->subDay(),
        'status' => 'selesai',
    ]);

    $lainKelas = Praktik::create([
        'mapel_id' => $this->mapel->id,
        'kelas_id' => $this->kelasLain->id,
        'judul' => 'Praktik Kelas TKJ',
        'jenis_praktik' => 'hands_on',
        'format_pengumpulan' => 'teks',
        'tanggal_mulai' => Carbon::now()->subMinutes(5),
        'tanggal_selesai' => Carbon::now()->addDay(),
        'status' => 'aktif',
    ]);

    $akanMendatang = Praktik::create([
        'mapel_id' => $this->mapel->id,
        'kelas_id' => $this->kelas->id,
        'judul' => 'Praktik Besok',
        'jenis_praktik' => 'hands_on',
        'format_pengumpulan' => 'teks',
        'tanggal_mulai' => Carbon::now()->addDay(),
        'tanggal_selesai' => Carbon::now()->addDays(2),
        'status' => 'aktif',
    ]);

    $daftar = app(PraktikKetersediaanService::class)->daftar($this->siswa);
    $judul = $daftar->pluck('judul')->all();

    expect($judul)->toContain($this->praktik->judul)
        ->and($judul)->toContain('Praktik Besok')
        ->and($judul)->not->toContain($tertutup->judul)
        ->and($judul)->not->toContain($lainKelas->judul);

    expect($daftar->firstWhere('id', $akanMendatang->id)->status_siswa)->toBe('belum_dimulai')
        ->and($daftar->firstWhere('id', $this->praktik->id)->status_siswa)->toBe('belum_mulai');
});

test('submisi yang sudah lewat tenggat kelas tetap muncul agar hasil bisa dibuka', function () {
    $hasil = mulaiPengerjaan($this->praktik, $this->siswa);
    $hasil->update(['status_pengerjaan' => PraktikHasil::STATUS_SELESAI, 'waktu_submit' => Carbon::now()]);
    $this->praktik->update(['tanggal_selesai' => Carbon::now()->subHour()]);

    $daftar = app(PraktikKetersediaanService::class)->daftar($this->siswa->fresh());

    expect($daftar->pluck('id')->all())->toContain($this->praktik->id)
        ->and($daftar->first()->status_siswa)->toBe('selesai')
        ->and($hasil->fresh()->status_pengerjaan)->toBe('selesai');
});

test('siswa kelas lain tidak bisa membuka konfirmasi atau memulai', function () {
    $this->actingAs($this->siswaBedakelas->user)
        ->get(route('cbt.praktik_siswa.konfirmasi', $this->praktik->id))
        ->assertRedirect(route('cbt.praktik_siswa.index'))
        ->assertSessionHasErrors('praktik');

    $this->actingAs($this->siswaBedakelas->user)
        ->postJson(route('cbt.praktik_siswa.mulai'), ['praktik_id' => $this->praktik->id])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Anda tidak termasuk dalam kelas peserta ujian ini.');

    expect(PraktikHasil::count())->toBe(0);
});

test('peran non siswa ditolak pada rute praktik siswa', function () {
    $guru = User::create([
        'name' => 'Guru',
        'username' => 'guru-praktik-siswa',
        'email' => 'guru-ps@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->actingAs($guru)->get(route('cbt.praktik_siswa.index'))->assertForbidden();
});

test('Beranda siswa menautkan daftar ujian praktik', function () {
    $this->actingAs($this->siswa->user)
        ->get(route('cbt.siswa.dashboard'))
        ->assertOk()
        ->assertSee(route('cbt.praktik_siswa.index'), false);
});

test('blok konfigurasi halaman mengerjakan berisi kunci yang lengkap', function () {
    $this->praktik->update(['batas_copy_paste' => true, 'batas_screenshot' => true]);

    $hasil = mulaiPengerjaan($this->praktik, $this->siswa);

    $html = $this->actingAs($this->siswa->user)
        ->get(route('cbt.praktik_siswa.ujian', $this->praktik->id))
        ->assertOk()
        ->getContent();

    expect(preg_match('/<script type="application\/json" id="konfigurasi">(.*?)<\/script>/s', $html, $cocok))->toBe(1);

    $konfig = json_decode($cocok[1], true);

    expect($konfig)->toBeArray()
        ->and($konfig['hasilId'])->toBe($hasil->id)
        ->and(array_keys($konfig['awasi']))->toBe(['fullscreen', 'tab', 'salin', 'tangkap'])
        ->and($konfig['url'])->toHaveKeys(['draft', 'submit', 'autoSubmit', 'waktu', 'aktivitas', 'berkas', 'hapusBerkas', 'daftar', 'hasil']);
});

test('mulai membuat hasil dan melanjutkannya tidak menggeser waktu mulai', function () {
    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.mulai'), ['praktik_id' => $this->praktik->id])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('redirect', route('cbt.praktik_siswa.ujian', $this->praktik->id));

    $hasil = PraktikHasil::query()->where('praktik_id', $this->praktik->id)->sole();
    $waktuMulai = $hasil->waktu_mulai->copy();

    Carbon::setTestNow(Carbon::now()->addMinutes(5));

    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.mulai'), ['praktik_id' => $this->praktik->id])
        ->assertOk();

    expect(PraktikHasil::count())->toBe(1)
        ->and(PraktikHasil::first()->waktu_mulai->equalTo($waktuMulai))->toBeTrue()
        ->and(PraktikLog::where('tipe_aktivitas', 'mulai_ujian')->count())->toBe(2);

    Carbon::setTestNow();
});

test('halaman mengerjakan menyubmit otomatis saat durasi habis', function () {
    $hasil = mulaiPengerjaan($this->praktik, $this->siswa, Carbon::now()->subMinutes(90));

    $this->actingAs($this->siswa->user)
        ->get(route('cbt.praktik_siswa.ujian', $this->praktik->id))
        ->assertRedirect(route('cbt.praktik_siswa.index'))
        ->assertSessionHasErrors('praktik');

    $hasil->refresh();

    expect($hasil->status_pengerjaan)->toBe(PraktikHasil::STATUS_SELESAI)
        ->and($hasil->durasi_pengerjaan_detik)->toBe(90 * 60)
        ->and(PraktikLog::where('tipe_aktivitas', 'submit_ujian')->value('detail'))->toBe([
            'otomatis' => true,
            'alasan' => 'waktu_habis',
        ]);
});

test('draf hanya menulis kolom milik siswa', function () {
    $hasil = mulaiPengerjaan($this->praktik, $this->siswa);

    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.draft'), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $hasil->id,
            'kode_jawaban' => 'function tambah(a, b) { return a + b; }',
            'bahasa_pemrograman' => 'php',
            'nilai_manual' => 100,
            'feedback_guru' => 'nilai dari siswa',
            'status_penilaian' => 'sudah_dinilai',
        ])
        ->assertOk();

    $hasil->refresh();

    expect($hasil->kode_jawaban)->toStartWith('function tambah')
        ->and($hasil->bahasa_pemrograman)->toBe('php')
        ->and($hasil->nilai_manual)->toBeNull()
        ->and($hasil->feedback_guru)->toBeNull()
        ->and($hasil->status_penilaian)->toBe(PraktikHasil::PENILAIAN_BELUM);
});

test('bahasa pemrograman di luar daftar ditolak', function () {
    $hasil = mulaiPengerjaan($this->praktik, $this->siswa);

    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.draft'), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $hasil->id,
            'bahasa_pemrograman' => 'brainfuck',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('bahasa_pemrograman');
});

test('hasil milik siswa lain tidak bisa disentuh', function () {
    $hasil = mulaiPengerjaan($this->praktik, $this->siswa);

    $this->actingAs($this->siswaLain->user)
        ->postJson(route('cbt.praktik_siswa.draft'), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $hasil->id,
            'kode_jawaban' => 'curang',
        ])
        ->assertForbidden();

    $this->actingAs($this->siswaLain->user)
        ->postJson(route('cbt.praktik_siswa.submit', $this->praktik->id), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $hasil->id,
        ])
        ->assertForbidden();

    expect(PraktikHasil::query()->where('praktik_id', $this->praktik->id)->sole()->kode_jawaban)->toBeNull();
});

test('submit menutup pengerjaan dan menilai otomatis', function () {
    $hasil = mulaiPengerjaan($this->praktik, $this->siswa);

    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.submit', $this->praktik->id), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $hasil->id,
            'kode_jawaban' => 'function tambah(a, b) { return a + b; }',
            'bahasa_pemrograman' => 'php',
        ])
        ->assertOk()
        ->assertJsonPath('redirect', route('cbt.praktik_siswa.hasil', $this->praktik->id));

    $hasil->refresh();

    expect($hasil->status_pengerjaan)->toBe(PraktikHasil::STATUS_SELESAI)
        ->and((float) $hasil->nilai_otomatis)->toBe(100.0)
        ->and((float) $hasil->nilai_akhir)->toBe(100.0)
        ->and($hasil->rincian_nilai_rubrik[0]['nama_level'])->toBe('Mahir')
        ->and($hasil->waktu_submit)->not->toBeNull();

    // Submit ulang ditolak, jawaban tidak berubah.
    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.submit', $this->praktik->id), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $hasil->id,
            'kode_jawaban' => 'diubah',
        ])
        ->assertStatus(422);

    expect(PraktikHasil::query()->where('praktik_id', $this->praktik->id)->sole()->kode_jawaban)->toStartWith('function tambah');
});

test('submit manual setelah tenggat praktik berakhir ditolak', function () {
    $hasil = mulaiPengerjaan($this->praktik, $this->siswa);
    $this->praktik->update(['tanggal_selesai' => Carbon::now()->subMinutes(5)]);

    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.submit', $this->praktik->id), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $hasil->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Ujian praktik sudah berakhir.');

    // Jalur otomatis tetap menutup pengerjaan.
    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.auto_submit', $this->praktik->id))
        ->assertOk();

    expect($hasil->fresh()->status_pengerjaan)->toBe(PraktikHasil::STATUS_SELESAI);
});

test('jawaban yang sama antar siswa ditandai plagiasi', function () {
    $teks = 'function hitungLuasSegitiga(alas, tinggi) { return 0.5 * alas * tinggi; } '.str_repeat('dan seterusnya ', 10);

    $satu = mulaiPengerjaan($this->praktik, $this->siswa);
    $this->actingAs($this->siswa->user)->postJson(route('cbt.praktik_siswa.submit', $this->praktik->id), [
        'praktik_id' => $this->praktik->id, 'hasil_id' => $satu->id, 'jawaban_teks' => $teks,
    ])->assertOk();

    $dua = mulaiPengerjaan($this->praktik, $this->siswaLain);
    $this->actingAs($this->siswaLain->user)->postJson(route('cbt.praktik_siswa.submit', $this->praktik->id), [
        'praktik_id' => $this->praktik->id, 'hasil_id' => $dua->id, 'jawaban_teks' => $teks,
    ])->assertOk();

    $dua->refresh();

    expect($dua->status_plagiasi)->toBe('terindikasi')
        ->and((float) $dua->persentase_plagiasi)->toBeGreaterThan(80);
});

test('jejak aktivitas hanya menerima tipe yang diawasi dan dihitung sekali', function () {
    $hasil = mulaiPengerjaan($this->praktik, $this->siswa);

    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.aktivitas'), [
            'praktik_id' => $this->praktik->id,
            'tipe_aktivitas' => 'submit_ujian',
        ])
        ->assertStatus(422);

    // batas_copy_paste dimatikan pada praktik ini.
    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.aktivitas'), [
            'praktik_id' => $this->praktik->id,
            'tipe_aktivitas' => 'copy_paste',
            'detail' => ['aksi' => 'copy'],
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Aktivitas tersebut tidak diawasi pada ujian ini.');

    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.aktivitas'), [
            'praktik_id' => $this->praktik->id,
            'tipe_aktivitas' => 'keluar_fullscreen',
        ])
        ->assertOk()
        ->assertJsonPath('data.dicatat', true);

    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.aktivitas'), [
            'praktik_id' => $this->praktik->id,
            'tipe_aktivitas' => 'keluar_fullscreen',
        ])
        ->assertOk()
        ->assertJsonPath('data.dicatat', false);

    expect(PraktikLog::where('tipe_aktivitas', 'keluar_fullscreen')->count())->toBe(1)
        ->and(PraktikLog::where('tipe_aktivitas', 'submit_ujian')->count())->toBe(0)
        ->and($hasil->logs()->count())->toBe(1);
});

test('berkas divalidasi jenisnya dan tidak bisa dihapus setelah submit', function () {
    $hasil = mulaiPengerjaan($this->praktik, $this->siswa);
    $this->praktik->update(['jenis_praktik' => 'upload_file', 'batasan_file' => '{"extensions":["pdf"],"max_size":1048576}']);

    $this->actingAs($this->siswa->user)
        ->post(route('cbt.praktik_siswa.berkas.store'), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $hasil->id,
            'berkas' => UploadedFile::fake()->create('virus.php', 20, 'application/x-php'),
        ])
        ->assertStatus(422);

    $this->actingAs($this->siswa->user)
        ->post(route('cbt.praktik_siswa.berkas.store'), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $hasil->id,
            'berkas' => UploadedFile::fake()->create('laporan.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])
        ->assertStatus(422);

    $respons = $this->actingAs($this->siswa->user)
        ->post(route('cbt.praktik_siswa.berkas.store'), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $hasil->id,
            'berkas' => UploadedFile::fake()->create('laporan.pdf', 300, 'application/pdf'),
        ]);

    $respons->assertOk()->assertJsonPath('success', true);

    $berkas = PraktikFile::query()->where('hasil_id', $hasil->id)->sole();
    expect($berkas->path_file)->toStartWith('uploads/praktik/'.$this->praktik->id.'/'.$hasil->id.'/')
        ->and(PraktikLog::where('tipe_aktivitas', 'unggah_berkas')->count())->toBe(1);

    // Berkas siswa lain tidak bisa dihapus.
    $this->actingAs($this->siswaLain->user)
        ->deleteJson(route('cbt.praktik_siswa.berkas.hapus', $berkas->id))
        ->assertForbidden();

    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.submit', $this->praktik->id), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $hasil->id,
        ])
        ->assertOk();

    $this->actingAs($this->siswa->user)
        ->deleteJson(route('cbt.praktik_siswa.berkas.hapus', $berkas->id))
        ->assertStatus(422);

    expect(PraktikFile::count())->toBe(1);
});

test('halaman hasil hanya terbuka setelah submit', function () {
    $mulai = mulaiPengerjaan($this->praktik, $this->siswa);

    $this->actingAs($this->siswa->user)
        ->get(route('cbt.praktik_siswa.hasil', $this->praktik->id))
        ->assertRedirect(route('cbt.praktik_siswa.index'));

    $this->actingAs($this->siswa->user)
        ->postJson(route('cbt.praktik_siswa.submit', $this->praktik->id), [
            'praktik_id' => $this->praktik->id,
            'hasil_id' => $mulai->id,
            'kode_jawaban' => 'function tambah(a, b) { return a + b; }',
        ])
        ->assertOk();

    $this->actingAs($this->siswa->user)
        ->get(route('cbt.praktik_siswa.hasil', $this->praktik->id))
        ->assertOk()
        ->assertSee('Praktik Membuat Fungsi')
        ->assertSee('100.00');

    // Siswa lain tidak bisa membaca hasil lewat halaman hasil maupun timer.
    $this->actingAs($this->siswaLain->user)
        ->get(route('cbt.praktik_siswa.waktu', $this->praktik->id))
        ->assertOk()
        ->assertJsonPath('ended', true);
});

test('timer dibaca dari server dan berakhir saat pengerjaan selesai', function () {
    $hasil = mulaiPengerjaan($this->praktik, $this->siswa, Carbon::now()->subMinutes(10));

    $respons = $this->actingAs($this->siswa->user)
        ->getJson(route('cbt.praktik_siswa.waktu', $this->praktik->id))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('warning', false);

    expect($respons->json('sisa_waktu'))->toBeBetween(2990, 3000);

    $this->praktik->update(['durasi_menit' => 5]);

    $this->actingAs($this->siswa->user)
        ->getJson(route('cbt.praktik_siswa.waktu', $this->praktik->id))
        ->assertOk()
        ->assertJsonPath('ended', true);

    expect($hasil->fresh()->status_pengerjaan)->toBe(PraktikHasil::STATUS_SEDANG_MENGERJAKAN);
});
