<?php

use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\ProfilBerkasService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Throttle pada rute akun/kunci dihitung per proses; array store harus bersih
    // agar test yang mengirim beberapa permintaan beruntun tidak kena 429.
    Cache::clear();

    $this->guru = buatAkun('guru.portal', 'Guru Portal', 'guru');
    $this->admin = buatAkun('admin.portal', 'Admin Portal', 'admin');
    $this->panitia = buatAkun('panitia.portal', 'Panitia Portal', 'panitia');

    $this->barisGuru = Teacher::create([
        'user_id' => $this->guru->id,
        'name' => 'Guru Portal',
        'nip' => '198501012010011001',
    ]);
});

afterEach(function () {
    $folder = public_path('uploads/profil');

    if (File::exists($folder)) {
        File::deleteDirectory($folder);
    }
});

function buatAkun(string $username, string $nama, string $role): User
{
    return User::create([
        'name' => $nama,
        'username' => $username,
        'email' => strtolower($username).'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function pngKecil(): string
{
    return 'data:image/png;base64,'
        .'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAAC0lEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
}

test('halaman profil guru memuat tab biodata, berkas, akun, dan kunci ai', function () {
    $this->actingAs($this->guru)
        ->get(route('cbt.profil.index'))
        ->assertOk()
        ->assertSee('Identitas &amp; Biodata', false)
        ->assertSee('Keamanan Akun')
        ->assertSee('Kunci API Gemini')
        ->assertSee($this->barisGuru->nip);
});

test('halaman profil staff non-guru hanya menampilkan keamanan akun', function () {
    $this->actingAs($this->panitia)
        ->get(route('cbt.profil.index'))
        ->assertOk()
        ->assertSee('Keamanan Akun')
        ->assertDontSee('Kunci API Gemini')
        ->assertDontSee('Identitas &amp; Biodata', false);
});

test('biodata guru tersimpan dan hanya kolom yang diizinkan yang berubah', function () {
    $this->actingAs($this->guru)->post(route('cbt.profil.identitas'), [
        'name' => 'GURU PORTAL BARU',
        'email' => 'BARU@sekolah.sch.id',
        'phone' => '081234567890',
        'gender' => 'L',
        'religion' => 'Islam',
        'birth_place' => 'Bandung',
        'birth_date' => '1985-01-01',
        'address' => 'Jl. Cikutra No. 1',
        'nip' => 'HACKED',
        'sync_uuid' => 'uuid-orang-lain',
        'gemini_api_key' => 'AIzaJANGAN_TERSIMPAN_DISINI',
    ])->assertRedirect();

    $this->barisGuru->refresh();

    expect($this->barisGuru->name)->toBe('GURU PORTAL BARU')
        ->and($this->barisGuru->email)->toBe('baru@sekolah.sch.id')
        ->and($this->barisGuru->gender)->toBe('L')
        ->and($this->barisGuru->birth_date->format('Y-m-d'))->toBe('1985-01-01')
        // nip & sync_uuid adalah milik admin/Dapodik, tidak boleh tertimpa dari portal.
        ->and($this->barisGuru->nip)->toBe('198501012010011001')
        ->and($this->barisGuru->sync_uuid)->toBeNull()
        ->and($this->barisGuru->gemini_api_key)->toBeNull();

    expect($this->guru->refresh()->email)->toBe('baru@sekolah.sch.id');
});

test('peran selain guru tidak dapat menulis biodata master', function () {
    $this->actingAs($this->admin)->post(route('cbt.profil.identitas'), [
        'name' => 'Admin Jadi Guru',
    ])->assertForbidden();

    expect(Teacher::count())->toBe(1);
});

test('tanggal lahir kosong disimpan sebagai null bukan string kosong', function () {
    $this->actingAs($this->guru)->post(route('cbt.profil.identitas'), [
        'name' => 'Guru Portal',
        'birth_date' => '',
    ])->assertRedirect();

    expect($this->barisGuru->refresh()->birth_date)->toBeNull();
});

test('ganti password menuntut password lama yang benar', function () {
    $this->actingAs($this->guru)->post(route('cbt.profil.akun'), [
        'current_password' => 'salah',
        'new_password' => 'rahasia-baru-9',
    ])->assertRedirect();

    expect(Hash::check('secret', $this->guru->refresh()->password))->toBeTrue();

    $this->actingAs($this->guru)->post(route('cbt.profil.akun'), [
        'current_password' => 'secret',
        'new_password' => 'rahasia-baru-9',
    ])->assertRedirect();

    expect(Hash::check('rahasia-baru-9', $this->guru->refresh()->password))->toBeTrue();
});

test('password baru menolak sandi lemah, sandi sama, dan tanpa perubahan', function () {
    $this->actingAs($this->guru)->post(route('cbt.profil.akun'), [
        'current_password' => 'secret',
        'new_password' => 'pendek',
    ]);

    expect(Hash::check('secret', $this->guru->refresh()->password))->toBeTrue();

    $this->actingAs($this->guru)->post(route('cbt.profil.akun'), [
        'current_password' => 'secret',
        'new_password' => 'secret',
    ]);

    expect(Hash::check('secret', $this->guru->refresh()->password))->toBeTrue();

    $this->actingAs($this->guru)->post(route('cbt.profil.akun'), [
        'current_password' => 'secret',
    ]);

    expect(Hash::check('secret', $this->guru->refresh()->password))->toBeTrue();
});

test('username yang sudah dipakai akun lain ditolak', function () {
    $this->actingAs($this->guru)->post(route('cbt.profil.akun'), [
        'username' => 'admin.portal',
        'current_password' => 'secret',
    ]);

    expect($this->guru->refresh()->username)->toBe('guru.portal');

    $this->actingAs($this->guru)->post(route('cbt.profil.akun'), [
        'username' => 'guru.baru',
        'current_password' => 'secret',
    ]);

    expect($this->guru->refresh()->username)->toBe('guru.baru');
});

test('foto tersimpan di folder milik user sendiri dan penggantiannya menghapus berkas lama', function () {
    $this->actingAs($this->guru)
        ->post(route('cbt.profil.foto.unggah'), ['berkas' => UploadedFile::fake()->image('saya.jpg', 80, 80)])
        ->assertRedirect();

    $path = $this->barisGuru->refresh()->photo;

    expect($path)->toBeString()
        ->and($path)->toStartWith('uploads/profil/'.$this->guru->id.'/foto/');
    expect(File::exists(public_path($path)))->toBeTrue();

    $this->actingAs($this->guru)
        ->post(route('cbt.profil.foto.unggah'), ['berkas' => UploadedFile::fake()->image('saya2.png', 80, 80)])
        ->assertRedirect();

    $baru = $this->barisGuru->refresh()->photo;

    expect($baru)->not->toBe($path)->and(File::exists(public_path($baru)))->toBeTrue();
    // berkas lama tidak boleh tertinggal di folder publik
    expect(File::exists(public_path($path)))->toBeFalse();

    $this->actingAs($this->guru)->delete(route('cbt.profil.foto.hapus'))->assertRedirect();

    expect($this->barisGuru->refresh()->photo)->toBeNull()
        ->and(File::exists(public_path($baru)))->toBeFalse();
});

test('bukan guru dan ekstensi yang tidak diizinkan ditolak tanpa menulis berkas', function () {
    $this->actingAs($this->admin)
        ->post(route('cbt.profil.foto.unggah'), ['berkas' => UploadedFile::fake()->image('x.jpg')])
        ->assertForbidden();

    $this->actingAs($this->guru)
        ->post(route('cbt.profil.foto.unggah'), ['berkas' => UploadedFile::fake()->create('shell.php', 8, 'application/x-php')])
        ->assertRedirect();

    $folder = public_path('uploads/profil/'.$this->guru->id);

    expect($this->barisGuru->refresh()->photo)->toBeNull()
        ->and(is_dir($folder) ? File::allFiles($folder) : [])->toBe([]);
});

test('tanda tangan disimpan dari data uri png dan kosong berarti hapus', function () {
    $this->actingAs($this->guru)->post(route('cbt.profil.tanda_tangan'), [
        'data_uri' => pngKecil(),
    ])->assertRedirect();

    $path = $this->barisGuru->refresh()->signature;

    expect($path)->toStartWith('uploads/profil/'.$this->guru->id.'/ttd/');
    expect(substr(file_get_contents(public_path($path)), 0, 8))->toBe("\x89PNG\r\n\x1a\n");

    $this->actingAs($this->guru)->post(route('cbt.profil.tanda_tangan'), [])->assertRedirect();

    expect($this->barisGuru->refresh()->signature)->toBeNull()
        ->and(File::exists(public_path($path)))->toBeFalse();
});

test('tanda tangan menolak data uri yang bukan png', function () {
    $svg = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');

    $this->actingAs($this->guru)->post(route('cbt.profil.tanda_tangan'), ['data_uri' => $svg])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($this->barisGuru->refresh()->signature)->toBeNull();
});

test('dokumen hanya pada kelompok yang dikenal dan tercatat kuota totalnya', function () {
    $this->actingAs($this->guru)->post(route('cbt.profil.dokumen.unggah'), [
        'kelompok' => 'ijazah',
        'berkas' => UploadedFile::fake()->create('ijazah.pdf', 12, 'application/pdf'),
    ])->assertSessionHasErrors('kelompok');

    expect($this->barisGuru->refresh()->documents)->toBeNull();

    config()->set('cbt.profile.document_max_per_folder', 2);

    foreach (['ktp', 'kk'] as $kelompok) {
        $this->actingAs($this->guru)->post(route('cbt.profil.dokumen.unggah'), [
            'kelompok' => $kelompok,
            'berkas' => UploadedFile::fake()->create($kelompok.'.pdf', 12, 'application/pdf'),
        ])->assertSessionHas('success');
    }

    expect($this->barisGuru->refresh()->documents)->toHaveCount(2);

    $this->actingAs($this->guru)->post(route('cbt.profil.dokumen.unggah'), [
        'kelompok' => 'sertifikat',
        'berkas' => UploadedFile::fake()->create('sertifikat.pdf', 12, 'application/pdf'),
    ])->assertSessionHas('error');

    expect($this->barisGuru->refresh()->documents)->toHaveCount(2);
});

test('penghapusan dokumen hanya bisa mengenai berkas yang tercatat milik sendiri', function () {
    $this->actingAs($this->guru)->post(route('cbt.profil.dokumen.unggah'), [
        'kelompok' => 'ktp',
        'berkas' => UploadedFile::fake()->create('ktp.png', 12, 'image/png'),
    ])->assertSessionHas('success');

    $guru = $this->barisGuru->refresh();
    $tercatat = $guru->documents['ktp'][0];

    // path fiktif: harus ditolak dan tidak unlink apa pun.
    $this->actingAs($this->guru)->post(route('cbt.profil.dokumen.hapus'), [
        'path' => 'uploads/profil/'.$this->guru->id.'/dokumen/punya-orang-lain.png',
    ])->assertSessionHas('error');

    expect(File::exists(public_path($tercatat)))->toBeTrue();

    $this->actingAs($this->guru)->post(route('cbt.profil.dokumen.hapus'), ['path' => $tercatat])
        ->assertSessionHas('success');

    expect($this->barisGuru->refresh()->documents)->toBe([])
        ->and(File::exists(public_path($tercatat)))->toBeFalse();
});

test('kunci gemini tersimpan terenkripsi dan hanya samarannya yang tampil', function () {
    $kunci = 'AIzaSyDUMMYKEY-0123456789_abcdefghij';

    $this->actingAs($this->guru)->post(route('cbt.profil.kunci_gemini'), ['api_key' => $kunci])
        ->assertRedirect();

    // Baca mentah dari tabel: kueri builder model sudah mengenakan cast sehingga
    // nilainya kembali terang — hanya DB::table yang membuktikan isi kolom.
    $mentah = DB::table('teachers')->where('id', $this->barisGuru->id)->value('gemini_api_key');

    expect($mentah)->not->toBe($kunci);
    expect($this->barisGuru->refresh()->gemini_api_key)->toBe($kunci);

    $halaman = $this->actingAs($this->guru)->get(route('cbt.profil.index'))->assertOk()->getContent();

    expect($halaman)->not->toContain($kunci)
        ->and($halaman)->toContain(str_repeat('*', strlen($kunci) - 8).substr($kunci, -8));
});

test('kunci gemini pendek ditolak dan kolom kosong mengembalikan kunci sistem', function () {
    $this->actingAs($this->guru)->post(route('cbt.profil.kunci_gemini'), ['api_key' => 'pendek'])
        ->assertSessionHas('error');

    expect($this->barisGuru->refresh()->gemini_api_key)->toBeNull();

    $kunci = 'AIzaSyDUMMYKEY-0123456789_abcdefghij';
    $this->actingAs($this->guru)->post(route('cbt.profil.kunci_gemini'), ['api_key' => $kunci]);

    $this->actingAs($this->guru)->post(route('cbt.profil.kunci_gemini'), ['api_key' => ''])
        ->assertSessionHas('success');

    expect($this->barisGuru->refresh()->gemini_api_key)->toBeNull();
});

test('resolusi kunci ai memakai kunci guru lalu kunci sistem', function () {
    $resolver = app(AiKeyResolver::class);

    config()->set('ai.gemini.api_key', 'kunci-sistem');

    expect($resolver->forUser($this->guru))->toBe('kunci-sistem')
        ->and($resolver->forUser($this->admin))->toBe('kunci-sistem');

    $this->barisGuru->update(['gemini_api_key' => 'kunci-milik-guru']);

    expect($resolver->forUser($this->guru->refresh()))->toBe('kunci-milik-guru');
});

test('panduan pengawas terbuka bagi staff dan tertutup bagi siswa', function () {
    $this->actingAs($this->panitia)
        ->get(route('cbt.panduan.pengawas'))
        ->assertOk()
        ->assertSee('Timeline Pengawasan')
        ->assertSee(route('cbt.admin.cetak'), false);

    $siswa = buatAkun('siswa.portal', 'Siswa Portal', 'siswa');

    $this->actingAs($siswa)->get(route('cbt.panduan.pengawas'))->assertForbidden();
});

test('akun siswa memuat form dan mengganti password sendiri', function () {
    $siswa = buatAkun('siswa.portal', 'Siswa Portal', 'siswa');
    Student::create(['user_id' => $siswa->id, 'nis' => '9001', 'name' => 'Siswa Portal']);

    $this->actingAs($siswa)->get(route('cbt.akun_siswa.index'))
        ->assertOk()
        ->assertSee('Password Saat Ini');

    $this->actingAs($siswa)->post(route('cbt.akun_siswa.update'), [
        'current_password' => 'secret',
        'new_password' => 'rahasia-siswa-9',
    ])->assertSessionHas('success');

    expect(Hash::check('rahasia-siswa-9', $siswa->refresh()->password))->toBeTrue();

    $this->actingAs($this->guru)->get(route('cbt.akun_siswa.index'))->assertForbidden();
});

test('sumber daya profil menolak peran siswa', function () {
    $siswa = buatAkun('siswa.portal', 'Siswa Portal', 'siswa');

    $this->actingAs($siswa)->get(route('cbt.profil.index'))->assertForbidden();
    $this->actingAs($siswa)->post(route('cbt.profil.akun'), [
        'current_password' => 'secret',
        'new_password' => 'rahasia-siswa-9',
    ])->assertForbidden();
});

test('guru tanpa baris master tetap bisa membuka profil dan menyimpan biodata', function () {
    $guru = buatAkun('guru.tanpa.baris', 'GURU TANPA BARIS', 'guru');

    $this->actingAs($guru)->get(route('cbt.profil.index'))
        ->assertOk()
        ->assertSee('Belum ada foto');

    $this->actingAs($guru)->post(route('cbt.profil.identitas'), [
        'name' => 'GURU TANPA BARIS',
        'phone' => '08111222333',
    ])->assertRedirect();

    $baris = Teacher::query()->where('user_id', $guru->id)->sole();

    expect($baris->name)->toBe('GURU TANPA BARIS')->and($baris->phone)->toBe('08111222333');
});

test('kolom profil guru tersedia sehingga kueri avatar audit log tidak gagal', function () {
    foreach (['gender', 'religion', 'birth_place', 'birth_date', 'address', 'photo', 'signature', 'documents', 'gemini_api_key'] as $kolom) {
        expect(Schema::hasColumn('teachers', $kolom))->toBeTrue($kolom);
    }

    expect(Teacher::select('id', 'name', 'photo as foto')->get())->toHaveCount(1)
        ->and(Student::select('id', 'name')->get())->toHaveCount(0);
});

test('layanan berkas menolak path di luar folder profil pemiliknya', function () {
    $layanan = app(ProfilBerkasService::class);
    $luar = public_path('../web.config');

    file_put_contents($luar, '<configuration/>');

    expect($layanan->hapus('../web.config', $this->guru->id))->toBeFalse()
        ->and($layanan->hapus('uploads/profil/999999/foto/x.jpg', $this->guru->id))->toBeFalse()
        ->and(file_exists($luar))->toBeTrue();

    unlink($luar);
});
