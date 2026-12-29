<?php

use App\Models\ExamActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Matriks peran × modul (penguatan RBAC)
|--------------------------------------------------------------------------
| Lebarnya tiap grup rute diambil dari matriks filter CI4:
|   - data induk, organisasi ujian, akun user : admin,panitia
|   - pengaturan aplikasi (Settings.php)      : tulis admin; baca admin,panitia
|   - profil sekolah (baca)                   : admin,panitia
|   - log aktivitas (baca)                    : admin,guru,panitia
|   - hapus jejak audit                       : admin,panitia
|   - kualitas: ringkasan/duplikasi bank sendiri : admin,guru,panitia
|   - kualitas: analisis butir & CRUD Capaian    : admin,panitia (CI4 cbt-quality)
|   - delivery ujian                          : siswa
| Yang diuji dua lapis: middleware grup rute DAN penjaga di controller, karena CI4
| membuka alias global (/datalogs/hapuslog, /cbt-quality/item-analysis) yang di port
| ini dulu hanya dibungkus 'auth' sehingga melewati seluruh penjaga peran.
*/

uses(RefreshDatabase::class);

/** Peran yang tidak boleh menghapus jejak audit maupun menyentuh data induk. */
function rbacPenolak(): array
{
    return [
        'guru' => test()->guru,
        'pengawas' => test()->pengawas,
        'siswa' => test()->siswa,
    ];
}

beforeEach(function () {
    foreach (['admin', 'guru', 'panitia', 'pengawas', 'siswa'] as $role) {
        $this->{$role} = User::create([
            'name' => 'Uji '.$role,
            'username' => 'rbac-'.$role,
            'email' => "rbac-{$role}@sekolah.sch.id",
            'password' => bcrypt('secret'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    $this->log = ExamActivityLog::create([
        'event_type' => 'LOGIN_SUCCESS',
        'payload' => ['role' => 'guru'],
        'ip_address' => '127.0.0.1',
        'occurred_at' => now(),
    ]);
});

test('data induk hanya untuk admin dan panitia', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.master.guru.index'))
        ->assertOk();
    $this->actingAs($this->panitia)
        ->get(route('cbt.admin.master.guru.index'))
        ->assertOk();

    // Sebelum pemisahan ini, guru dan pengawas ikut payung admin,guru,panitia,pengawas
    // dan bisa menulis data induk lewat layar CRUD yang sama.
    foreach (rbacPenolak() as $peran => $user) {
        $this->actingAs($user)
            ->get(route('cbt.admin.master.guru.index'))
            ->assertStatus(403, "{$peran} tidak boleh membaca data induk");

        $this->actingAs($user)
            ->post(route('cbt.admin.master.siswa.store'), ['nis' => '999', 'name' => 'Siswa Selundupan'])
            ->assertStatus(403, "{$peran} tidak boleh menulis data induk");
    }
});

test('manajemen akun user hanya untuk admin dan panitia', function () {
    // Reset/ubah sandi peserta adalah pintu masuk akun — guru tidak memegangnya.
    foreach (rbacPenolak() as $peran => $user) {
        $this->actingAs($user)
            ->get(route('cbt.admin.users.siswa.index'))
            ->assertStatus(403, "{$peran} tidak boleh membuka daftar akun peserta");

        $this->actingAs($user)
            ->post(route('cbt.admin.users.siswa.reset_password', ['user' => $this->siswa->id]), ['password' => 'rahasia123'])
            ->assertStatus(403, "{$peran} tidak boleh menyetel ulang sandi peserta");

        $this->actingAs($user)
            ->delete(route('cbt.admin.users.admin.destroy', ['user' => $this->admin->id]))
            ->assertStatus(403, "{$peran} tidak boleh menghapus administrator");
    }

    expect(User::find($this->admin->id))->not->toBeNull();

    $this->actingAs($this->panitia)
        ->get(route('cbt.admin.users.siswa.index'))
        ->assertOk();
});

test('organisasi ujian dan analitik lintas jadwal tertutup untuk guru dan pengawas', function () {
    foreach (rbacPenolak() as $peran => $user) {
        $this->actingAs($user)
            ->get(route('cbt.admin.exam.jenis.index'))
            ->assertStatus(403, "{$peran} tidak boleh mengelola organisasi ujian");

        // Analisis butir menyingkap hasil per jadwal — bukan hanya bank milik sendiri.
        $this->actingAs($user)
            ->get(route('cbt.quality.item_analysis', ['scheduleId' => 1]))
            ->assertStatus(403, "{$peran} tidak boleh membaca analisis butir");

        // Pemeliharaan lintas bank + CRUD Capaian Pembelajaran: CI4 `cbt-quality` = admin,panitia.
        $this->actingAs($user)
            ->getJson(route('cbt.quality.capaian.index'))
            ->assertStatus(403, "{$peran} tidak boleh membuka daftar Capaian Pembelajaran");

        $this->actingAs($user)
            ->postJson(route('cbt.quality.rehash_missing'))
            ->assertStatus(403, "{$peran} tidak boleh me-rehash capaian lintas bank");
    }

    $this->actingAs($this->panitia)
        ->get(route('cbt.admin.exam.jenis.index'))
        ->assertOk();
});

test('dashboard kualitas yang berlingkup kepemilikan terbuka untuk guru, tapi bukan untuk pengawas', function () {
    // Ringkasan/duplikasi/rehash per bank disaring QuestionBank::dapatDilihat: guru hanya
    // menerima bank miliknya. Pengawas tidak punya kepemilikan butir sama sekali, jadi
    // jalur ini tertutup — termasuk lewat menu, yang tidak pernah menautkannya.
    $this->actingAs($this->guru)
        ->getJson(route('cbt.quality.summary'))
        ->assertOk();

    $this->actingAs($this->guru)
        ->getJson(route('cbt.quality.duplikasi'))
        ->assertOk();

    foreach (['pengawas' => $this->pengawas, 'siswa' => $this->siswa] as $peran => $user) {
        $this->actingAs($user)
            ->getJson(route('cbt.quality.summary'))
            ->assertStatus(403, "{$peran} tidak boleh membuka dashboard kualitas");
    }
});

test('pengaturan aplikasi ditulis hanya oleh admin dan panitia hanya membaca profil sekolah', function () {
    // ba_waktu/ba_aktif dibaca penjaga tenggat Berita Acara: bila guru boleh menulis
    // halaman ini, tenggat itu bisa dilepas dari akun guru.
    foreach (rbacPenolak() as $peran => $user) {
        $this->actingAs($user)
            ->post(route('cbt.admin.setting.update'), ['nama_sekolah' => 'Disetel Diam-diam'])
            ->assertStatus(403, "{$peran} tidak boleh menulis pengaturan aplikasi");
    }

    $this->actingAs($this->panitia)
        ->get(route('cbt.admin.setting.index'))
        ->assertOk();
});

test('log aktivitas bisa dibaca guru tetapi hanya admin dan panitia yang menghapusnya', function () {
    // CI4: group datalogs = auth:admin,guru,panitia. Menu "Log Aktivitas" guru dulu 403
    // karena grup rute port membatasi seluruh logs ke admin,panitia.
    $this->actingAs($this->guru)
        ->get(route('cbt.admin.logs.index'))
        ->assertOk();
    $this->actingAs($this->guru)
        ->getJson(route('cbt.admin.logs.get_log'))
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->actingAs($this->pengawas)
        ->get(route('cbt.admin.logs.index'))
        ->assertStatus(403);

    foreach ([$this->guru, $this->pengawas, $this->siswa] as $user) {
        $this->actingAs($user)
            ->delete(route('cbt.admin.logs.destroy', ['id' => $this->log->id]))
            ->assertStatus(403);

        $this->actingAs($user)
            ->post(route('cbt.admin.logs.hapus_log', ['id' => 'all']))
            ->assertStatus(403);

        $this->actingAs($user)
            ->post(route('cbt.admin.logs.clear'), ['days' => 0])
            ->assertStatus(403);
    }

    expect(ExamActivityLog::count())->toBe(1);
});

test('jejak feed log tidak lagi bocor exception', function () {
    // getLog dulu memanggil relasi User::roles() yang tidak ada, lalu memantulkan
    // pesan dan baris exception ke klien lewat catch (\Throwable).
    $response = $this->actingAs($this->admin)
        ->getJson(route('cbt.admin.logs.get_log'))
        ->assertOk();

    expect($response->json())->not->toHaveKey('line');
});

test('alias CI4 global tidak lagi melewati penjaga peran', function () {
    // /datalogs/hapuslog dan /cbt-quality/item-analysis dulu hanya dibungkus 'auth'.
    foreach ([$this->siswa, $this->guru, $this->pengawas] as $user) {
        $this->actingAs($user)
            ->post('/datalogs/hapuslog/all')
            ->assertStatus(403);
    }
    expect(ExamActivityLog::count())->toBe(1);

    $this->actingAs($this->siswa)->get('/cbt-quality/item-analysis/1')->assertStatus(403);
    $this->actingAs($this->siswa)->post('/cbtbanksoal/generate_ai', ['bank_id' => 1])->assertStatus(403);
    $this->actingAs($this->siswa)->post('/cbtkartusoal/generate_bank/1')->assertStatus(403);

    // Klien remedial CI4 mengirim ke /cbt/*Remedial — hanya peserta yang berhak.
    $this->actingAs($this->guru)->post('/cbt/cekRemedial', ['attempt_id' => 1])->assertStatus(403);
    $this->actingAs($this->guru)->post('/cbt/selesaiRemedial', ['attempt_id' => 1])->assertStatus(403);

    // Panitia tetap boleh memakai alias datalogs (parity CI4).
    $this->actingAs($this->panitia)
        ->getJson('/datalogs/getlog')
        ->assertOk()
        ->assertJsonPath('success', true);
});

test('jalur delivery ujian dikhususkan untuk peran siswa', function () {
    // Staf pernah bisa POST jawaban atas nama attempt siswa; kepemilikan attempt tidak
    // pernah diuji lewat jalur ini sebelumnya.
    foreach ([$this->admin, $this->guru, $this->panitia, $this->pengawas] as $user) {
        $this->actingAs($user)
            ->postJson(route('cbt.save_answer'), ['attempt_id' => 1, 'question_id' => 1, 'answer' => 'A'])
            ->assertStatus(403);

        $this->actingAs($user)->get(route('cbt.siswa.dashboard'))->assertStatus(403);

        // Alias CI4 tanpa nama route.
        $this->actingAs($user)->postJson('/cbt/validasi', [])->assertStatus(403);
        $this->actingAs($user)->postJson('/cbt/save_jawaban', [])->assertStatus(403);
        $this->actingAs($user)->postJson('/cbt/selesai_ujian', [])->assertStatus(403);
    }

    // Monitoring ujian tetap layar staf: siswa tidak ikut masuk.
    $this->actingAs($this->siswa)
        ->get(route('cbt.admin.pengawas'))
        ->assertStatus(403);
});

test('layar yang memang dibuka untuk pengawas tetap bisa dipakai', function () {
    // Port ini sengaja melebarkan layar baca (Beranda, jadwal, monitoring, hasil, cetak,
    // laporan) ke pengawas, yang di CI4 berbagi angka peran 4 dengan panitia.
    $nama = ['cbt.admin.dashboard', 'cbt.admin.jadwal', 'cbt.admin.pengawas', 'cbt.admin.nilai',
        'cbt.admin.cetak', 'cbt.laporan.index', 'cbt.profil.index', 'cbt.panduan.pengawas',
        'cbt.pengumuman.index', 'cbt.status.index'];

    foreach ($nama as $route) {
        $response = $this->actingAs($this->pengawas)->get(route($route));

        // Tidak 403 = perannya diterima; tidak 404 = rute menu masih menunjuk ke sesuatu.
        // (Pengumuman bisa 500 di sqlite karena JSON_LENGTH hanya ada di MySQL — itu
        // keterbatasan basis data uji, bukan penolakan peran.)
        expect([403, 404])->not->toContain($response->status())
            ->and($route === 'cbt.pengumuman.index' || in_array($response->status(), [200, 302], true))
            ->toBeTrue("Jalur {$route} harus terbuka untuk pengawas, dapat {$response->status()}.");
    }
});
