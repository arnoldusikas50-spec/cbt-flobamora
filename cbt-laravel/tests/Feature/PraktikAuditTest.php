<?php

use App\Models\Classroom;
use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\PraktikNilaiAudit;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\PraktikAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Audit Praktik',
        'username' => 'adminauditpraktik',
        'email' => 'adminauditpraktik@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->pemilik = User::create([
        'name' => 'Pemilik Praktik Audit',
        'username' => 'pemilikauditpraktik',
        'email' => 'pemilikauditpraktik@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    Teacher::create([
        'user_id' => $this->pemilik->id,
        'nip' => '199001010001',
        'name' => 'Pemilik Praktik Audit',
        'email' => 'pemilikauditpraktik@sekolah.sch.id',
    ]);

    $this->guruLain = User::create([
        'name' => 'Guru Lain Audit',
        'username' => 'gurulainaudit',
        'email' => 'gurulainaudit@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    Teacher::create([
        'user_id' => $this->guruLain->id,
        'nip' => '199001010002',
        'name' => 'Guru Lain Audit',
        'email' => 'gurulainaudit@sekolah.sch.id',
    ]);

    $this->penilaiKedua = User::create([
        'name' => 'Penilai Dua Audit',
        'username' => 'penilaiduaaudit',
        'email' => 'penilaiduaaudit@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->mapel = Subject::create(['code' => 'MAP-AUD-01', 'name' => 'Praktik Audit']);
    $this->kelas = Classroom::create(['level' => '11', 'major' => 'IPA', 'name' => 'XI IPA 1']);

    $this->praktik = Praktik::create([
        'mapel_id' => $this->mapel->id,
        'kelas_id' => $this->kelas->id,
        'created_by' => $this->pemilik->id,
        'updated_by' => $this->pemilik->id,
        'judul' => 'Praktik Audit Nilai',
        'jenis_praktik' => 'coding',
        'format_pengumpulan' => 'file',
        'durasi_menit' => 60,
        'bobot' => 100,
        'kkm' => 75,
        'status' => 'aktif',
    ]);

    $this->siswa = Student::create([
        'user_id' => User::create([
            'name' => 'SISWA AUDIT',
            'username' => 'siswaaudit',
            'email' => 'siswaaudit@sekolah.sch.id',
            'password' => bcrypt('secret'),
            'role' => 'siswa',
            'is_active' => true,
        ])->id,
        'classroom_id' => $this->kelas->id,
        'nis' => '9201',
        'participant_number' => 'PESERTA-AUD-01',
        'name' => 'SISWA AUDIT',
    ]);

    $this->hasil = PraktikHasil::create([
        'praktik_id' => $this->praktik->id,
        'siswa_id' => $this->siswa->id,
        'kelas_id' => $this->kelas->id,
        'status_pengerjaan' => 'selesai',
        'status_penilaian' => 'sudah_dinilai',
        'nilai_akhir' => 82.5,
    ]);
});

/** Satu baris audit tanpa perlu mengulang daftar kolom. */
function auditBaris(PraktikHasil $hasil, array $isi = []): PraktikNilaiAudit
{
    return PraktikNilaiAudit::create(array_merge([
        'praktik_id' => $hasil->praktik_id,
        'hasil_id' => $hasil->id,
        'siswa_id' => $hasil->siswa_id,
        'tipe_aksi' => 'update',
        'field_yang_diubah' => 'nilai_akhir',
        'nilai_lama' => 70,
        'nilai_baru' => 80,
    ], $isi));
}

test('layar penilaian mengirim nama field yang diterima controller', function () {
    // Form ini dulu mengirim `nilai`/`catatan` sementara validasi mengharapkan
    // `nilai_manual`/`feedback_guru`, sehingga penilaian dari layar selalu 422 dan
    // tabel audit tidak pernah terisi.
    $this->actingAs($this->pemilik)
        ->get(route('cbt.praktik.hasil.index', ['id' => $this->praktik->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertSee('name="nilai_manual"', false)
        ->assertSee('name="feedback_guru"', false);

    $this->actingAs($this->pemilik)
        ->post(route('cbt.praktik.hasil.nilai', ['hasilId' => $this->hasil->id]), [
            'nilai_manual' => 88,
            'feedback_guru' => 'Kerapihan kode bagus',
        ])
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    expect(PraktikNilaiAudit::where('hasil_id', $this->hasil->id)->count())->toBe(1);
});

test('riwayat per hasil disusun terbaru lebih dulu dengan selisih dan nama penilai', function () {
    auditBaris($this->hasil, ['nilai_lama' => null, 'nilai_baru' => 60, 'tipe_aksi' => 'create']);
    auditBaris($this->hasil, ['nilai_lama' => 60, 'nilai_baru' => 82.5, 'alasan_perubahan' => 'Koreksi manual']);

    $riwayat = app(PraktikAuditService::class)->riwayatPerHasil($this->hasil->id);

    expect($riwayat)->toHaveCount(2)
        ->and($riwayat[0]['aksi'])->toBe('update')
        ->and($riwayat[0]['selisih'])->toBe(22.5)
        ->and($riwayat[0]['persen_selisih'])->toBe(37.5)
        ->and($riwayat[0]['alasan'])->toBe('Koreksi manual')
        ->and($riwayat[1]['aksi'])->toBe('create')
        // Nilai tanpa angka awal tidak punya selisih maupun persen.
        ->and($riwayat[1]['selisih'])->toBeNull()
        ->and($riwayat[1]['persen_selisih'])->toBeNull();

    $this->actingAs($this->pemilik)
        ->getJson(route('cbt.praktik.audit.hasil', ['hasilId' => $this->hasil->id]))
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.nama_siswa', 'SISWA AUDIT')
        ->assertJsonPath('data.nilai_akhir', 82.5)
        ->assertJsonPath('data.riwayat.0.penilai', 'Sistem')
        ->assertJsonPath('data.anomali', 1);
});

test('penilai nol membuat persen selisih tidak dilaporkan', function () {
    auditBaris($this->hasil, ['nilai_lama' => 0, 'nilai_baru' => 15]);

    $baris = app(PraktikAuditService::class)->riwayatPerHasil($this->hasil->id)[0];

    expect($baris['selisih'])->toBe(15.0)->and($baris['persen_selisih'])->toBeNull();
});

test('statistik per penilai dikelompokkan dan menghitung siswa unik', function () {
    auditBaris($this->hasil, ['assessor_id' => $this->pemilik->id]);
    auditBaris($this->hasil, ['assessor_id' => $this->pemilik->id, 'tipe_aksi' => 'verify', 'nilai_lama' => null, 'nilai_baru' => null]);
    auditBaris($this->hasil, ['assessor_id' => $this->penilaiKedua->id, 'tipe_aksi' => 'create']);
    auditBaris($this->hasil, ['assessor_id' => null]);

    $statistik = app(PraktikAuditService::class)->statistikPerAssessor($this->praktik->id);

    expect($statistik)->toHaveCount(3)
        ->and($statistik[0]['penilai'])->toBe('Pemilik Praktik Audit')
        ->and($statistik[0]['total_perubahan'])->toBe(2)
        ->and($statistik[0]['total_update'])->toBe(1)
        ->and($statistik[0]['total_verify'])->toBe(1)
        ->and($statistik[0]['total_siswa'])->toBe(1);

    $olehNama = collect($statistik)->keyBy('penilai');
    expect($olehNama['Sistem']['total_perubahan'])->toBe(1)
        ->and($olehNama['Penilai Dua Audit']['total_create'])->toBe(1);
});

test('anomali memakai ambang ketat dan mengurutkan selisih terbesar', function () {
    // Δ tepat 20 tidak termasuk; layanan hanya menandai yang lebih besar dari ambang.
    auditBaris($this->hasil, ['nilai_lama' => 40, 'nilai_baru' => 60]);
    auditBaris($this->hasil, ['nilai_lama' => 30, 'nilai_baru' => 60.5, 'alasan_perubahan' => 'Naik besar']);
    auditBaris($this->hasil, ['nilai_lama' => 95, 'nilai_baru' => 60, 'alasan_perubahan' => 'Turun besar']);
    auditBaris($this->hasil, ['nilai_lama' => 20, 'nilai_baru' => null, 'tipe_aksi' => 'delete']);

    $anomali = app(PraktikAuditService::class)->anomali($this->praktik->id);

    expect($anomali)->toHaveCount(2)
        ->and($anomali[0]['selisih'])->toBe(-35.0)
        ->and($anomali[0]['arah'])->toBe('turun')
        ->and($anomali[1]['selisih'])->toBe(30.5)
        ->and($anomali[1]['arah'])->toBe('naik');

    $respons = $this->actingAs($this->pemilik)
        ->getJson(route('cbt.praktik.audit.anomali', ['id' => $this->praktik->id]))
        ->assertStatus(200)
        ->assertJsonPath('count', 2)
        ->assertJsonPath('anomali.0.alasan', 'Turun besar');

    expect($respons->json('ambang_anomali'))->toEqual(PraktikAuditService::AMBANG_ANOMALI);
});

test('anomali ikut menangkap lompatan pada aksi create', function () {
    // CI4 membatasi pencarian anomali pada tipe 'update'; perubahan pertama justru yang
    // paling lebar, jadi penyaringnya di sini adalah ada tidaknya kedua nilai.
    auditBaris($this->hasil, ['tipe_aksi' => 'create', 'nilai_lama' => 10, 'nilai_baru' => 95]);

    $this->actingAs($this->pemilik)
        ->getJson(route('cbt.praktik.audit.anomali', ['id' => $this->praktik->id]))
        ->assertStatus(200)
        ->assertJsonPath('count', 1)
        ->assertJsonPath('anomali.0.aksi', 'create');
});

test('trail sepraktik bisa disaring tipe aksi dan batas baris divalidasi', function () {
    auditBaris($this->hasil, ['tipe_aksi' => 'create']);
    auditBaris($this->hasil, ['tipe_aksi' => 'verify', 'nilai_lama' => null, 'nilai_baru' => null]);

    $this->actingAs($this->pemilik)
        ->getJson(route('cbt.praktik.audit.index', ['id' => $this->praktik->id]).'?tipe_aksi=verify')
        ->assertStatus(200)
        ->assertJsonCount(1, 'audit')
        ->assertJsonPath('audit.0.aksi', 'verify');

    $this->actingAs($this->pemilik)
        ->getJson(route('cbt.praktik.audit.index', ['id' => $this->praktik->id]).'?tipe_aksi=bukan_aksi')
        ->assertStatus(422);

    $this->actingAs($this->pemilik)
        ->getJson(route('cbt.praktik.audit.index', ['id' => $this->praktik->id]).'?limit=9999')
        ->assertStatus(422);
});

test('halaman audit merender riwayat, rekap penilai, dan anomali', function () {
    auditBaris($this->hasil, ['assessor_id' => $this->penilaiKedua->id, 'nilai_lama' => 30, 'nilai_baru' => 92, 'alasan_perubahan' => 'Koreksi setelah banding']);

    $this->actingAs($this->pemilik)
        ->get(route('cbt.praktik.audit.index', ['id' => $this->praktik->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertSee('SISWA AUDIT')
        ->assertSee('Penilai Dua Audit')
        ->assertSee('Rekap per Penilai')
        ->assertSee('Koreksi setelah banding')
        ->assertSee('▲');
});

test('halaman audit meng-escape alasan yang berisi markup', function () {
    auditBaris($this->hasil, ['alasan_perubahan' => '<script>alert(1)</script>']);

    $this->actingAs($this->pemilik)
        ->get(route('cbt.praktik.audit.index', ['id' => $this->praktik->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

test('tiga jalur baca audit ditutup bagi guru bukan pemilik dan tamu', function () {
    auditBaris($this->hasil, ['assessor_id' => $this->pemilik->id]);

    $rute = [
        route('cbt.praktik.audit.index', ['id' => $this->praktik->id]),
        route('cbt.praktik.audit.anomali', ['id' => $this->praktik->id]),
        route('cbt.praktik.audit.hasil', ['hasilId' => $this->hasil->id]),
    ];

    // Tamu diuji lebih dulu: actingAs() di test yang sama masih membuat user berikutnya
    // ikut terautentikasi, jadi urutan ini yang membedakan 401 dan 403.
    foreach ($rute as $url) {
        $this->getJson($url)->assertStatus(401);
    }

    foreach ($rute as $url) {
        $this->actingAs($this->guruLain)->getJson($url)->assertStatus(403);
    }

    expect(PraktikNilaiAudit::count())->toBe(1);
});

test('admin membaca audit lintas pemilik', function () {
    auditBaris($this->hasil, ['assessor_id' => $this->pemilik->id]);

    $this->actingAs($this->admin)
        ->getJson(route('cbt.praktik.audit.index', ['id' => $this->praktik->id]))
        ->assertStatus(200)
        ->assertJsonCount(1, 'audit')
        ->assertJsonCount(1, 'statistik_assessor')
        ->assertJsonPath('statistik_assessor.0.penilai', 'Pemilik Praktik Audit');
});

test('hasil praktik milik ujian lain tidak bisa dibacakan lewat endpoint riwayat', function () {
    $praktikLain = Praktik::create([
        'mapel_id' => $this->mapel->id,
        'kelas_id' => $this->kelas->id,
        'created_by' => $this->guruLain->id,
        'judul' => 'Praktik Milik Guru Lain',
        'jenis_praktik' => 'coding',
        'format_pengumpulan' => 'file',
        'durasi_menit' => 60,
        'bobot' => 100,
        'kkm' => 75,
        'status' => 'aktif',
    ]);

    $hasilLain = PraktikHasil::create([
        'praktik_id' => $praktikLain->id,
        'siswa_id' => $this->siswa->id,
        'kelas_id' => $this->kelas->id,
        'status_pengerjaan' => 'selesai',
        'status_penilaian' => 'belum_dinilai',
    ]);

    $this->actingAs($this->pemilik)
        ->getJson(route('cbt.praktik.audit.hasil', ['hasilId' => $hasilLain->id]))
        ->assertStatus(403);
});
