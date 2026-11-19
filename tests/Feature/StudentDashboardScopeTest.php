<?php

/**
 * Penjaga lingkup dashboard siswa (/cbt/siswa).
 *
 * Alasan putaran ini: `StudentExamController::dashboard()` dulu mengambil SEMUA
 * jadwal ber-status active se-sekolah — tanpa klausa kelas dan tanpa klausa tanggal
 * — sementara judul kartunya "Daftar Ujian Hari Ini" dan pesan kosongnya berkata
 * "untuk kelas Anda". Jadi siswa kelas XI melihat (dan bisa menekan "Masuk Ujian"
 * pada) ujian milik kelas lain. Yang menahan penyalahgunaan itu hanyalah flag
 * `cbt.allocation.require_allocation` / `enforce_session_window`, dan keduanya
 * default-nya false (config/cbt.php), jadi di instalasi bawaan jalurnya terbuka.
 *
 * Fungsi di berkas test ini bersifat global untuk proses Pest — namanya harus unik
 * di seluruh suite (lihat LocalCssAssetTest yang dulu bertabrakan dengan
 * PageChromeConsistencyTest).
 */

use App\Models\Classroom;
use App\Models\ExamAttempt;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

/** Siswa + user login; $kelas null berarti siswa tidak punya kelas. */
function ds_siswa(string $nis, string $nama, ?Classroom $kelas = null): Student
{
    $user = User::create([
        'name' => $nama,
        'username' => $nis,
        'email' => $nis.'@test.local',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    return Student::create([
        'user_id' => $user->id,
        'nis' => $nis,
        'name' => $nama,
        'classroom_id' => $kelas?->id,
    ]);
}

/** Jadwal active; $cakupan = array id kelas (kosong = seluruh sekolah). */
function ds_jadwal(string $kode, string $judul, array $cakupan = [], ?Carbon $mulai = null, ?Carbon $selesai = null): ExamSchedule
{
    $bank = QuestionBank::create([
        'code' => $kode,
        'name' => 'Bank '.$kode,
        'level' => '11',
        'is_active' => true,
        'classrooms_scope' => $cakupan === [] ? null : $cakupan,
    ]);

    return ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => $judul,
        'start_time' => ($mulai ?? Carbon::now()->subMinutes(10))->toDateTimeString(),
        'end_time' => ($selesai ?? Carbon::now()->addHours(2))->toDateTimeString(),
        'duration_minutes' => 90,
        'status' => 'active',
        'show_results' => true,
    ]);
}

test('jadwal yang di-scope ke kelas lain tidak muncul di dashboard siswa kelas lain', function () {
    $kelasA = Classroom::create(['level' => 11, 'name' => 'XI-A']);
    $kelasB = Classroom::create(['level' => 11, 'name' => 'XI-B']);

    $milikA = ds_jadwal('SC-A', 'Ujian Khusus Kelas A', [$kelasA->id]);
    $milikB = ds_jadwal('SC-B', 'Ujian Khusus Kelas B', [$kelasB->id]);

    $siswaB = ds_siswa('9101', 'Budi Kelas B', $kelasB);

    $response = $this->actingAs($siswaB->user)->get(route('cbt.siswa.jadwal'));

    $response->assertStatus(200)
        ->assertSee('Ujian Khusus Kelas B')
        ->assertDontSee('Ujian Khusus Kelas A');

    // Penjaga ini tidak ada artinya kalau kedua jadwal sebenarnya tidak ter-render
    // sama sekali (misalnya karena query-nya salah): pastikan keduanya memang aktif.
    expect($milikA->status)->toBe('active')->and($milikB->status)->toBe('active');
});

test('jadwal tanpa classrooms_scope tetap sekolah-wide dan tampil untuk semua kelas', function () {
    $kelasA = Classroom::create(['level' => 12, 'name' => 'XII-A']);
    $kelasB = Classroom::create(['level' => 12, 'name' => 'XII-B']);

    ds_jadwal('PLUAS', 'Try School Wide', []);

    foreach ([$kelasA, $kelasB] as $kls) {
        $siswa = ds_siswa('91'.$kls->id, 'Siswa '.$kls->name, $kls);
        $this->actingAs($siswa->user)
            ->get(route('cbt.siswa.jadwal'))
            ->assertStatus(200)
            ->assertSee('Try School Wide');
    }
});

test('siswa tanpa kelas hanya melihat jadwal sekolah-wide, bukan jadwal kelas tertentu', function () {
    $kelas = Classroom::create(['level' => 10, 'name' => 'X-A']);

    ds_jadwal('MILIKKLS', 'Hanya Kelas X-A', [$kelas->id]);
    ds_jadwal('SEMUA', 'Jadwal Seluruh Sekolah', []);

    $siswa = ds_siswa('9110', 'Siswa Tanpa Kelas', null);

    $this->actingAs($siswa->user)
        ->get(route('cbt.siswa.jadwal'))
        ->assertStatus(200)
        ->assertSee('Jadwal Seluruh Sekolah')
        ->assertDontSee('Hanya Kelas X-A');
});

test('jadwal yang jendelanya sudah lewat disembunyikan, kecuali siswa masih mengerjakannya', function () {
    $siswa = ds_siswa('9111', 'Siswa Jendela', Classroom::create(['level' => 11, 'name' => 'XI-J']));

    ds_jadwal('LEWAT', 'Ujian Yang Sudah Tutup', [], Carbon::now()->subHours(5), Carbon::now()->subHour());

    $this->actingAs($siswa->user)
        ->get(route('cbt.siswa.jadwal'))
        ->assertStatus(200)
        ->assertDontSee('Ujian Yang Sudah Tutup');

    // Attempt in_progress pada jadwal yang sama → kartunya harus tetap ada,
    // kalau tidak, siswa kehilangan jalan kembali ke ujian yang sedang ia kerjakan.
    $tutup = ExamSchedule::where('title', 'Ujian Yang Sudah Tutup')->firstOrFail();
    ExamAttempt::create([
        'exam_schedule_id' => $tutup->id,
        'student_id' => $siswa->id,
        'allocated_duration_minutes' => 90,
        'question_order_seed' => [],
        'status' => 'in_progress',
        'started_at' => Carbon::now()->subMinutes(30),
    ]);

    $this->actingAs($siswa->user)
        ->get(route('cbt.siswa.jadwal'))
        ->assertStatus(200)
        ->assertSee('Ujian Yang Sudah Tutup')
        ->assertSee('Mengerjakan');
});

test('dashboard menampilkan penugasan ruang sesi kursi dan jujur saat siswa belum dialokasikan', function () {
    $ruang = ExamRoom::create(['code' => 'R-07', 'name' => 'Lab 7', 'capacity' => 20]);
    $sesi = ExamSession::create(['code' => 'S-01', 'name' => 'Sesi 1', 'start_time' => '07:30', 'end_time' => '09:00']);
    $siswa = ds_siswa('9112', 'Siswa Ada Alokasi', Classroom::create(['level' => 11, 'name' => 'XI-K']));

    // Tanpa alokasi: pesan yang sama dengan gerbang di showKonfirmasi(), bukan pesan baru.
    $this->actingAs($siswa->user)
        ->get(route('cbt.siswa.dashboard'))
        ->assertSee('belum terdaftar dalam alokasi ruang dan sesi ujian');

    StudentExamAllocation::create([
        'student_id' => $siswa->id,
        'exam_room_id' => $ruang->id,
        'exam_session_id' => $sesi->id,
        'seat_number' => 'A-12',
    ]);

    $this->actingAs($siswa->user)
        ->get(route('cbt.siswa.dashboard'))
        ->assertStatus(200)
        ->assertSee('Lab 7')
        ->assertSee('Sesi 1')
        ->assertSee('A-12')
        ->assertDontSee('belum terdaftar dalam alokasi ruang dan sesi ujian');
});

test('tombol unduhan exam browser hanya dirender kalau berkasnya benar-benar ada', function () {
    $folder = public_path('downloads');
    $exe = $folder.'/TKA-Exam-Browser-Setup-2.0.1-x64.exe';
    $adaFolderSebelumnya = is_dir($folder);

    $siswa = ds_siswa('9113', 'Siswa Unduhan', Classroom::create(['level' => 11, 'name' => 'XI-L']));
    $this->actingAs($siswa->user)->get(route('cbt.siswa.dashboard'));

    try {
        // Kondisi awal repo: folder tidak ada → tidak ada tautan yang mengirim 404,
        // dan banner tetap menjelaskan cara mendapatkan aplikasinya.
        $this->actingAs($siswa->user)
            ->get(route('cbt.siswa.dashboard'))
            ->assertSee('Gunakan Aplikasi Resmi CBT Exam Browser')
            ->assertDontSee('TKA-Exam-Browser-Setup-2.0.1-x64.exe')
            ->assertSee('Unduh installer melalui panitia / TIK sekolah');

        File::ensureDirectoryExists($folder);
        File::put($exe, 'isi palsu untuk test');

        $this->actingAs($siswa->user)
            ->get(route('cbt.siswa.dashboard'))
            ->assertStatus(200)
            ->assertSee('TKA-Exam-Browser-Setup-2.0.1-x64.exe', false)
            ->assertDontSee('Unduh installer melalui panitia / TIK sekolah');
    } finally {
        @unlink($exe);
        if (! $adaFolderSebelumnya && is_dir($folder) && count(File::files($folder)) === 0) {
            File::deleteDirectory($folder);
        }
    }
});

test('judul dan pesan kosong dashboard tidak lagi mengklaim hal yang tidak dilakukan query', function () {
    $siswa = ds_siswa('9114', 'Siswa Judul', Classroom::create(['level' => 11, 'name' => 'XI-M']));

    $this->actingAs($siswa->user)
        ->get(route('cbt.siswa.dashboard'))
        ->assertStatus(200)
        ->assertDontSee('Daftar Ujian Hari Ini');

    $this->actingAs($siswa->user)
        ->get(route('cbt.siswa.jadwal'))
        ->assertStatus(200)
        ->assertSee('Daftar Ujian Saya');

    // Kondisi tanpa jadwal apa pun: kalimat "untuk kelas Anda" harus benar-benar benar di jadwal.
    $kosong = ds_siswa('9115', 'Siswa Kosong', Classroom::create(['level' => 11, 'name' => 'XI-N']));
    $this->actingAs($kosong->user)
        ->get(route('cbt.siswa.jadwal'))
        ->assertSee('Tidak ada jadwal ujian aktif untuk kelas Anda saat ini');
});

test('setiap variabel yang dikirim controller ke dashboard dipakai view', function () {
    // $appSetting dan $allocation dulu dikirim lalu menganggur selamanya: view tidak
    // pernah menyebutnya, sehingga "sudah ada alokasi siswa" tidak pernah tampil di
    // mana pun meski datanya dimuat ke layar. Nama dibaca dari compact() milik
    // controller — bukan daftar hardcode — supaya guard ini ikut menangkap variabel
    // baru yang dikirim tanpa dipakai.
    $controller = (string) file_get_contents(base_path('app/Http/Controllers/StudentExamController.php'));
    preg_match("/return view\('cbt\.siswa\.index', compact\(([^)]*)\)\)/s", $controller, $m);

    $dikirim = array_values(array_filter(array_map(
        fn (string $x) => trim($x, " \t\n\r\0\x0B'\""),
        explode(',', $m[1] ?? '')
    )));

    // Anti "hijau kosong": kalau polanya tidak cocok, $dikirim kosong dan test
    // berikut tidak memeriksa apa pun.
    expect($dikirim)->not->toBeEmpty('Pola compact() di dashboard() tidak terbaca — perbaiki penjaganya, bukan view-nya.')
        ->and(in_array('allocation', $dikirim, true))->toBeTrue('allocation harus ikut terkirim');

    $view = (string) file_get_contents(base_path('resources/views/cbt/siswa/index.blade.php'));
    $tidakDipakai = array_values(array_filter(
        $dikirim,
        fn (string $v) => ! str_contains($view, '$'.$v)
    ));

    expect($tidakDipakai)->toBe([], 'view tidak memakai variabel yang dikirim controller: '.implode(', ', $tidakDipakai));

    // Nama lama yang sudah tidak ada artinya tidak boleh bangkit kembali.
    expect($view)->not->toContain('$todaySchedules')->not->toContain('$historyAttempts');
});
