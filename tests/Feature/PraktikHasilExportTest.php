<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Unduhan kini selalu .xlsx (PhpSpreadsheet). Baca ulang selnya menjadi
 * baris teks agar assertion lama tetap memeriksa isi, bukan format bawaannya.
 */
function eksporXlsxKeCsv(\Illuminate\Testing\TestResponse $response): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
    file_put_contents($tmp, $response->streamedContent());

    $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp)->getActiveSheet();
    unlink($tmp);

    $handle = fopen('php://temp', 'r+');
    foreach ($sheet->toArray() as $sel) {
        fputcsv($handle, $sel);
    }
    rewind($handle);
    $isi = (string) stream_get_contents($handle);
    fclose($handle);

    return $isi;
}

/**
 * Baris data laporan = blok setelah header "DATA HASIL" + judul kolom.
 * Dicolok begitu saja supaya test memeriksa isi sel, bukan mencari substring.
 *
 * @return array<int, array<int, string>>
 */
function eksporBarisData(string $csv): array
{
    $baris = array_map(
        fn (string $l) => str_getcsv($l),
        array_filter(preg_split('/\R+/', $csv), fn (string $l) => trim($l) !== '')
    );

    foreach ($baris as $i => $sel) {
        if (($sel[0] ?? '') === 'DATA HASIL') {
            return array_values(array_slice($baris, $i + 2));
        }
    }

    return [];
}

function eksporSiswa(Classroom $kelas, string $nama, string $nis, string $nisn): Student
{
    $user = User::create([
        'name' => $nama,
        'username' => 'usr_'.$nis,
        'email' => 'usr_'.$nis.'@siswa.sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    return Student::create([
        'user_id' => $user->id,
        'classroom_id' => $kelas->id,
        'nis' => $nis,
        'nisn' => $nisn,
        'participant_number' => 'PESERTA-'.$nis,
        'name' => $nama,
    ]);
}

function eksporHasil(Praktik $praktik, Student $siswa, array $isi = []): PraktikHasil
{
    return PraktikHasil::create(array_merge([
        'praktik_id' => $praktik->id,
        'siswa_id' => $siswa->id,
        'kelas_id' => $praktik->kelas_id,
        'status_pengerjaan' => PraktikHasil::STATUS_SELESAI,
        'status_penilaian' => PraktikHasil::PENILAIAN_BELUM,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Ekspor-Test-Agent',
        'jawaban_teks' => 'JAWABAN-RAHASIA-SISWA',
    ], $isi));
}

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Ekspor Praktik',
        'username' => 'adminekspor',
        'email' => 'adminekspor@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->panitia = User::create([
        'name' => 'Panitia Ekspor Praktik',
        'username' => 'panitiaekspor',
        'email' => 'panitiaekspor@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'panitia',
        'is_active' => true,
    ]);

    $this->guruOwner = User::create([
        'name' => 'Guru Pemilik Praktik',
        'username' => 'guruowner',
        'email' => 'guruowner@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->guruOther = User::create([
        'name' => 'Guru Bukan Pemilik',
        'username' => 'guruother',
        'email' => 'guruother@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->mapel = Subject::create(['code' => 'MAP-EK-01', 'name' => 'Praktik Jaringan']);
    $this->kelas = Classroom::create(['level' => '12', 'major' => 'IPA', 'name' => 'XII IPA 1']);

    $tahun = AcademicYear::create(['year' => '2025/2026', 'name' => '2025/2026', 'is_active' => true]);
    $semester = AcademicSemester::create(['academic_year_id' => $tahun->id, 'semester' => 'Ganjil', 'is_active' => true]);

    $this->praktik = Praktik::create([
        'mapel_id' => $this->mapel->id,
        'kelas_id' => $this->kelas->id,
        'academic_year_id' => $tahun->id,
        'academic_semester_id' => $semester->id,
        'created_by' => $this->guruOwner->id,
        'judul' => 'Praktik Konfigurasi Router',
        'jenis_praktik' => 'hands_on',
        'format_pengumpulan' => 'file',
        'tanggal_mulai' => now()->subDays(3),
        'tanggal_selesai' => now()->subDay(),
        'durasi_menit' => 90,
        'bobot' => 100,
        'kkm' => 75,
        'status' => 'selesai',
    ]);

    $this->siswa = eksporSiswa($this->kelas, 'ANA WIBOWO', '9101', '0081001001');
});

test('ekspor csv memuat baris yang sama dengan layar penilaian', function () {
    eksporHasil($this->praktik, $this->siswa, ['nilai_akhir' => 90, 'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH]);
    eksporHasil($this->praktik, eksporSiswa($this->kelas, 'BUDI CAHYA', '9102', '0081001002'), ['nilai_akhir' => 50]);

    $this->actingAs($this->guruOwner)
        ->getJson(route('cbt.praktik.hasil.index', ['id' => $this->praktik->id]))
        ->assertOk()
        ->assertJsonPath('meta.total', 2);

    $isi = $this->actingAs($this->guruOwner)
        ->get(route('cbt.praktik.hasil.export', ['id' => $this->praktik->id]))
        ->assertOk();
    $isi = eksporXlsxKeCsv($isi);

    $nama = array_map(fn (array $sel) => $sel[3], eksporBarisData($isi));
    $nomor = array_map(fn (array $sel) => $sel[0], eksporBarisData($isi));

    expect($nama)->toContain('ANA WIBOWO')
        ->and($nama)->toContain('BUDI CAHYA')
        ->and($nomor)->toBe(['1', '2'])
        ->and(eksporBarisData($isi)[0][4])->toBe('XII IPA 1');
});

test('ekspor csv tidak membawa alamat ip, user agent, atau jawaban siswa', function () {
    eksporHasil($this->praktik, $this->siswa, ['nilai_akhir' => 88, 'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH]);

    $isi = $this->actingAs($this->admin)
        ->get(route('cbt.praktik.hasil.export', ['id' => $this->praktik->id]))
        ->assertOk();
    $isi = eksporXlsxKeCsv($isi);

    expect($isi)->not->toContain('127.0.0.1')
        ->and($isi)->not->toContain('Ekspor-Test-Agent')
        ->and($isi)->not->toContain('JAWABAN-RAHASIA-SISWA')
        ->and($isi)->not->toContain('ip_address');
});

test('ekspor csv mengikuti penyaring yang sedang aktif di layar', function () {
    eksporHasil($this->praktik, $this->siswa, ['nilai_akhir' => 70]);
    eksporHasil($this->praktik, eksporSiswa($this->kelas, 'CICI HALIM', '9103', '0081001003'), [
        'nilai_akhir' => 92,
        'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH,
    ]);

    $isi = $this->actingAs($this->guruOwner)
        ->get(route('cbt.praktik.hasil.export', [
            'id' => $this->praktik->id,
            'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH,
        ]))
        ->assertOk();
    $isi = eksporXlsxKeCsv($isi);

    $nama = array_map(fn (array $sel) => $sel[3], eksporBarisData($isi));

    expect($nama)->toBe(['CICI HALIM'])
        ->and($isi)->toContain('status penilaian: Sudah Dinilai');

    // Tanpa penyaring, keduanya kembali.
    $semua = $this->actingAs($this->guruOwner)
        ->get(route('cbt.praktik.hasil.export', ['id' => $this->praktik->id]))
        ->assertOk();
    $semua = eksporXlsxKeCsv($semua);

    expect(array_map(fn (array $sel) => $sel[3], eksporBarisData($semua)))->toHaveCount(2)
        ->and($semua)->toContain('Penyaring,"tanpa filter"');
});

test('ekspor csv memakai kktp dan kkm praktik', function () {
    // Ambang KKTP CI4 (KktpTrait): 86 M, 66 C, 41 L, di bawahnya BB. 70 = Cakap,
    // tetapi tetap tidak tuntas karena KKM praktik ini 75 — dua sumber berbeda.
    eksporHasil($this->praktik, $this->siswa, ['nilai_akhir' => 70, 'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH]);
    eksporHasil($this->praktik, eksporSiswa($this->kelas, 'DEWI LESTARI', '9104', '0081001004'), [
        'nilai_akhir' => 86,
        'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH,
    ]);
    eksporHasil($this->praktik, eksporSiswa($this->kelas, 'EKO PRABOWO', '9105', '0081001005'), [
        'nilai_akhir' => 60,
        'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH,
    ]);
    eksporHasil($this->praktik, eksporSiswa($this->kelas, 'FIRA ANGGRAINI', '9106', '0081001006'), [
        'nilai_akhir' => 30,
        'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH,
    ]);
    eksporHasil($this->praktik, eksporSiswa($this->kelas, 'GITA PERMATA', '9107', '0081001007'), [
        'durasi_pengerjaan_detik' => 3900,
    ]);

    $isi = $this->actingAs($this->admin)
        ->get(route('cbt.praktik.hasil.export', ['id' => $this->praktik->id]))
        ->assertOk();
    $isi = eksporXlsxKeCsv($isi);

    $perNama = [];

    foreach (eksporBarisData($isi) as $sel) {
        $perNama[$sel[3]] = $sel;
    }

    expect($perNama['DEWI LESTARI'][7])->toBe('86.00')
        ->and($perNama['DEWI LESTARI'][8])->toBe('M')
        ->and($perNama['DEWI LESTARI'][9])->toBe('Tuntas')
        ->and($perNama['ANA WIBOWO'][8])->toBe('C')
        ->and($perNama['ANA WIBOWO'][9])->toBe('Belum Tuntas')
        ->and($perNama['EKO PRABOWO'][8])->toBe('L')
        ->and($perNama['FIRA ANGGRAINI'][8])->toBe('BB')
        ->and($perNama['GITA PERMATA'][7])->toBe('-')
        ->and($perNama['GITA PERMATA'][8])->toBe('-')
        ->and($perNama['GITA PERMATA'][9])->toBe('-')
        ->and($perNama['GITA PERMATA'][10])->toBe('1j 05m')
        ->and($perNama['ANA WIBOWO'][10])->toBe('-')
        ->and($perNama['ANA WIBOWO'][12])->toBe('-');

    // Sebaran: M/C/L/BB masing-masing 1; yang belum dinilai tidak dihitung.
    expect($isi)->toContain('M,Mahir,1')
        ->and($isi)->toContain('C,Cakap,1')
        ->and($isi)->toContain('L,Layak,1')
        ->and($isi)->toContain('BB,"Baru Berkembang",1')
        ->and($isi)->toContain('"Total Baris",5')
        ->and($isi)->toContain('Tuntas,1');
});

test('sel csv yang dimulai tanda rumus dinetralkan', function () {
    eksporHasil($this->praktik, eksporSiswa($this->kelas, '=SUM(A1:A9)', '9108', '0081001008'), [
        'feedback_guru' => '=1+1',
    ]);

    $isi = $this->actingAs($this->admin)
        ->get(route('cbt.praktik.hasil.export', ['id' => $this->praktik->id]))
        ->assertOk();
    $isi = eksporXlsxKeCsv($isi);

    $sel = eksporBarisData($isi)[0];

    expect($sel[3])->toBe("'=SUM(A1:A9)")
        ->and($sel[12])->toBe("'=1+1")
        ->and($sel[5])->toBe('Selesai');
});

test('nama berkas unduhan dibersihkan dari karakter judul praktik', function () {
    $this->praktik->update(['judul' => 'Praktik/Jaringan #1']);

    $response = $this->actingAs($this->admin)
        ->get(route('cbt.praktik.hasil.export', ['id' => $this->praktik->id]))
        ->assertOk();

    $header = $response->headers->get('Content-Disposition');

    expect($header)->toStartWith('attachment; filename=Hasil_Praktik_Praktik_Jaringan_1_'.$this->praktik->id.'_')
        ->and($header)->toEndWith('.xlsx');
});

test('praktik tanpa hasil tetap mengekspor kepala laporan', function () {
    $isi = $this->actingAs($this->guruOwner)
        ->get(route('cbt.praktik.hasil.export', ['id' => $this->praktik->id]))
        ->assertOk();
    $isi = eksporXlsxKeCsv($isi);

    expect(eksporBarisData($isi))->toBe([])
        ->and($isi)->toContain('LAPORAN HASIL UJIAN PRAKTIK')
        ->and($isi)->toContain('DATA HASIL')
        ->and($isi)->toContain('"Rata-rata Nilai",-')
        ->and($isi)->not->toContain('ANA WIBOWO');
});

test('dokumen cetak memakai kop dari pengaturan aplikasi', function () {
    eksporHasil($this->praktik, $this->siswa, ['nilai_akhir' => 80, 'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH]);

    $this->actingAs($this->guruOwner)
        ->get(route('cbt.praktik.hasil.cetak', ['id' => $this->praktik->id]))
        ->assertOk()
        ->assertSee(AppSetting::instance()->namaSekolah(), false)
        ->assertSee('Laporan Hasil Ujian Praktik', false)
        ->assertSee('Praktik Konfigurasi Router', false)
        ->assertSee('ANA WIBOWO')
        ->assertSee('Guru Pemilik Praktik')
        ->assertDontSee('JAWABAN-RAHASIA-SISWA')
        ->assertDontSee('127.0.0.1')
        ->assertDontSee('Ekspor-Test-Agent');
});

test('nama peserta dengan karakter html dicetak terescape', function () {
    $this->siswa->update(['name' => 'Ani <script>alert(1)</script> & Co']);
    eksporHasil($this->praktik, $this->siswa->fresh(), ['nilai_akhir' => 75]);

    $this->actingAs($this->admin)
        ->get(route('cbt.praktik.hasil.cetak', ['id' => $this->praktik->id]))
        ->assertOk()
        ->assertSee('ANI &lt;SCRIPT&gt;ALERT(1)&lt;/SCRIPT&gt; &amp; CO', false)
        ->assertDontSee('<SCRIPT>ALERT(1)</SCRIPT>', false);
});

test('praktik tanpa hasil mencetak petunjuk kosong', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.praktik.hasil.cetak', ['id' => $this->praktik->id]))
        ->assertOk()
        ->assertSee('Belum ada hasil pengerjaan', false)
        ->assertSee('Sebaran Predikat KKTP', false);
});

test('guru bukan pemilik ditolak pada daftar, ekspor, dan cetak', function () {
    $hasil = eksporHasil($this->praktik, $this->siswa, ['nilai_akhir' => 80]);

    foreach ([
        route('cbt.praktik.hasil.index', ['id' => $this->praktik->id]),
        route('cbt.praktik.hasil.export', ['id' => $this->praktik->id]),
        route('cbt.praktik.hasil.cetak', ['id' => $this->praktik->id]),
        route('cbt.praktik.hasil.show', ['hasilId' => $hasil->id]),
    ] as $url) {
        $this->actingAs($this->guruOther)->get($url)->assertForbidden();
    }

    // Pemilik tetap membuka keempatnya.
    $this->actingAs($this->guruOwner)->get(route('cbt.praktik.hasil.show', ['hasilId' => $hasil->id]))->assertOk();

    expect($this->praktik->bolehDikelola($this->guruOther))->toBeFalse()
        ->and($this->praktik->bolehDikelola($this->guruOwner))->toBeTrue()
        ->and($this->praktik->bolehDikelola($this->panitia))->toBeTrue()
        ->and($this->praktik->bolehDikelola(null))->toBeFalse();
});

test('layar penilaian menautkan url ekspor dan cetak', function () {
    $this->actingAs($this->guruOwner)
        ->get(route('cbt.praktik.hasil.index', ['id' => $this->praktik->id, 'view' => 'html']))
        ->assertOk()
        ->assertSee('/cbt/praktik/'.$this->praktik->id.'/hasil/export', false)
        ->assertSee('/cbt/praktik/'.$this->praktik->id.'/hasil/cetak', false);
});

test('metrik sudah dinilai memakai nilai status yang benar', function () {
    eksporHasil($this->praktik, $this->siswa, ['nilai_akhir' => 80, 'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH]);

    $this->actingAs($this->guruOwner)
        ->get(route('cbt.praktik.hasil.index', ['id' => $this->praktik->id, 'view' => 'html']))
        ->assertOk()
        // Sebelum perbaikan, perbandingan 'dinilai' membuat kedua angka ini selalu 0 dan '-'.
        ->assertSee('text-amber-600">80<', false)
        ->assertSee('Sudah Dinilai');
});

test('tamu tidak dapat mengunduh laporan', function () {
    $this->app['auth']->forgetGuards();

    $this->get(route('cbt.praktik.hasil.export', ['id' => $this->praktik->id]))->assertRedirect();
    $this->get(route('cbt.praktik.hasil.cetak', ['id' => $this->praktik->id]))->assertRedirect();
});
