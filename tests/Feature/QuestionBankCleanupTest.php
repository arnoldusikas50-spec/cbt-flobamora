<?php

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use App\Services\QuestionAssetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Pembersihan berkas yatim di folder gambar soal (CI4 Cbtbanksoal::cleanup_images).
 *
 * Port lama melakukan dua kesalahan sekaligus: daftar "terpakai"-nya hanya membaca
 * questions.content + questions.options dan pola regex-nya tidak pernah cocok dengan kolom
 * JSON (json_encode meng-escape garis miring), lalu ia menghapus path apa pun yang dikirim
 * klien. Akibatnya gambar yang hanya hidup di kisi-kisi atau di jawaban siswa ikut
 * terhapus, dan satu permintaan berisi path lain bisa membuang berkas di luar folder gambar.
 */
beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Bersih',
        'username' => 'adm_bersih',
        'email' => 'adm_bersih@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->panitia = User::create([
        'name' => 'Panitia Bersih',
        'username' => 'pnt_bersih',
        'email' => 'pnt_bersih@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'panitia',
        'is_active' => true,
    ]);

    $this->guru = User::create([
        'name' => 'Guru Bersih',
        'username' => 'gru_bersih',
        'email' => 'gru_bersih@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'CLN-01',
        'name' => 'Bank Cleanup',
        'options_count' => 5,
        'total_questions' => 1,
        'is_active' => true,
    ]);

    $this->soal = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => '<p>Butir tanpa gambar</p>',
        'options' => ['A' => 'Satu', 'B' => 'Dua'],
        'answer_key' => 'A',
    ]);

    $this->kartu = Kartusoal::create([
        'judul' => 'Kisi Cleanup',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);

    Storage::fake('public');
});

function layanan(): QuestionAssetService
{
    return app(QuestionAssetService::class);
}

/**
 * @return list<string> path yatim yang ditawarkan layar
 */
function pathYatim(): array
{
    return collect(layanan()->pindaian()['berkas'])->pluck('path')->all();
}

function taruhBerkas(string $nama, string $isi = 'x'): string
{
    $path = QuestionAssetService::DIREKTORI.'/'.$nama;
    Storage::disk('public')->put($path, $isi);

    return $path;
}

it('melindungi gambar yang dirujuk isi butir', function () {
    $path = taruhBerkas('di-soal.png');
    $this->soal->update(['content' => '<p><img src="storage/cbt/questions/di-soal.png"></p>']);

    expect(layanan()->berkasTerpakai())->toHaveKey($path)
        ->and(pathYatim())->not->toContain($path);
});

it('melindungi gambar pada opsi yang tersimpan sebagai kolom JSON', function () {
    $path = taruhBerkas('di-opsi.png');
    $this->soal->update(['options' => [
        'A' => '<img src="storage/cbt/questions/di-opsi.png">',
        'B' => 'Dua',
    ]]);

    expect(layanan()->berkasTerpakai())->toHaveKey($path)
        ->and(pathYatim())->not->toContain($path);
});

it('melindungi gambar yang teksnya tersimpan dengan garis miring ter-escape', function () {
    // Data hasil migrasi CI4 ada yang menyimpan potongan JSON mentah bertanda \/ di kolom teks.
    $path = taruhBerkas('ter-escape.png');
    $this->soal->update(['content' => '<p>storage\/cbt\/questions\/ter-escape.png</p>']);

    expect(layanan()->rujukanDalam('storage\\/cbt\\/questions\\/ter-escape.png'))
        ->toBe(['ter-escape.png'])
        ->and(layanan()->berkasTerpakai())->toHaveKey($path);
});

it('melindungi berkas audio yang path-nya disimpan tanpa prefix storage', function () {
    $path = taruhBerkas('suara.mp3');
    $this->soal->update(['audio_file' => 'cbt/questions/suara.mp3']);

    expect(layanan()->berkasTerpakai())->toHaveKey($path)
        ->and(pathYatim())->not->toContain($path);
});

it('memindaikan folder audio tempat saveSoalAjax menyimpan rekaman', function () {
    // Pindaian lama hanya membaca cbt/questions, jadi sampah audio tidak pernah muncul
    // di layar cleanup padahal kolom audio_file menyimpan path di folder lain.
    $dipakai = 'cbt/audio/rekaman-dipakai.mp3';
    $yatim = 'cbt/audio/rekaman-yatim.mp3';
    Storage::disk('public')->put($dipakai, 'audio');
    Storage::disk('public')->put($yatim, 'audio');

    $this->soal->update(['audio_file' => '/storage/cbt/audio/rekaman-dipakai.mp3']);

    $daftar = pathYatim();

    expect(layanan()->berkasTerpakai())->toHaveKey($dipakai)
        ->and($daftar)->toContain($yatim)
        ->and($daftar)->not->toContain($dipakai);
});

it('melindungi audio yatim bernama sama dengan berkas gambar yang dipakai', function () {
    // Perlindungan berlaku per folder: rujukan di cbt/questions tidak boleh
    // melindungi berkas bernama identik di cbt/audio.
    $gambar = taruhBerkas('sama.mp3');
    $audio = 'cbt/audio/sama.mp3';
    Storage::disk('public')->put($audio, 'audio');

    $this->soal->update(['content' => '<audio src="storage/cbt/questions/sama.mp3"></audio>']);

    expect(layanan()->berkasTerpakai())->toHaveKey($gambar)
        ->and(pathYatim())->toBe([$audio]);
});

it('menawarkan berkas audio yatim ke layar pembersihan', function () {
    Storage::disk('public')->put('cbt/audio/yatim.mp3', 'audio');
    $terpakai = 'cbt/audio/terpakai.mp3';
    Storage::disk('public')->put($terpakai, 'audio');
    $this->soal->update(['audio_file' => 'storage/cbt/audio/terpakai.mp3']);

    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.cleanup'))
        ->assertOk()
        // Daftar berkas disuntik lewat @js(JSON.parse) — path di-escape berlapis
        // (\u0022, \\/), jadi assertion memakai nama file yang tetap utuh.
        ->assertSee('yatim.mp3', false)
        ->assertDontSee('terpakai.mp3', false);
});

it('melindungi berkas yang hanya hidup di butir kartu soal', function () {
    $butir = taruhBerkas('kisi-butir.png');
    $opsi = taruhBerkas('kisi-opsi.png');
    $bahas = taruhBerkas('kisi-bahas.png');

    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => '<img src="storage/cbt/questions/kisi-butir.png">',
        'opsi_json' => ['A' => '<img src="storage/cbt/questions/kisi-opsi.png">'],
        'pembahasan' => 'Lihat storage/cbt/questions/kisi-bahas.png',
    ]);

    $terpakai = layanan()->berkasTerpakai();
    $yatim = pathYatim();

    foreach ([$butir, $opsi, $bahas] as $path) {
        expect($terpakai)->toHaveKey($path)->and($yatim)->not->toContain($path);
    }
});

it('melindungi gambar yang baru muncul di jawaban siswa', function () {
    $path = taruhBerkas('jawaban-siswa.png');

    $jadwal = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Cleanup',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    $attempt = ExamAttempt::create([
        'exam_schedule_id' => $jadwal->id,
        'student_id' => Student::create(['name' => 'Siswa Cleanup', 'participant_number' => 'PES-CLN'])->id,
        'allocated_duration_minutes' => 60,
        'status' => 'in_progress',
    ]);

    ExamAnswer::create([
        'exam_attempt_id' => $attempt->id,
        'question_id' => $this->soal->id,
        'answer' => ['text' => '<img src="storage/cbt/questions/jawaban-siswa.png">'],
    ]);

    expect(layanan()->berkasTerpakai())->toHaveKey($path)
        ->and(pathYatim())->not->toContain($path);
});

it('melindungi gambar milik butir yang baru dihapus sementara', function () {
    $path = taruhBerkas('soal-terhapus.png');
    $this->soal->update(['content' => '<img src="storage/cbt/questions/soal-terhapus.png">']);
    $this->soal->delete();

    expect(layanan()->berkasTerpakai())->toHaveKey($path)
        ->and(pathYatim())->not->toContain($path);
});

it('tidak menawarkan berkas pelindung folder maupun isi subfolder', function () {
    $index = taruhBerkas('index.html');
    $htaccess = taruhBerkas('.htaccess');
    $diSub = 'cbt/questions/arsip/lama.png';
    Storage::disk('public')->put($diSub, 'x');
    $yatim = taruhBerkas('yatim.png');

    $daftar = pathYatim();

    expect($daftar)->toBe([$yatim])
        ->and($daftar)->not->toContain($index)
        ->and($daftar)->not->toContain($htaccess)
        ->and($daftar)->not->toContain($diSub);
});

it('menghapus berkas yatim dan menolak berkas yang masih terpakai', function () {
    $yatim = taruhBerkas('yatim.png', 'sampah');
    $terpakai = taruhBerkas('dipakai.png', 'penting');
    $this->soal->update(['content' => '<img src="storage/cbt/questions/dipakai.png">']);

    $respons = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.cleanup.do'), ['paths' => [$yatim, $terpakai]]);

    $respons->assertOk()->assertJson(['success' => true, 'terhapus' => 1]);
    expect($respons->json('ditolak'))->toBe([$terpakai])
        ->and(Storage::disk('public')->exists($yatim))->toBeFalse()
        ->and(Storage::disk('public')->exists($terpakai))->toBeTrue();
});

it('menolak path di luar folder gambar soal dan upaya traversal', function () {
    $diLuar = 'cbt/lampiran/lain.png';
    Storage::disk('public')->put($diLuar, 'asing');
    $diFolderLain = 'cbt/praktik/berkas.png';
    Storage::disk('public')->put($diFolderLain, 'asing');
    $pelindung = taruhBerkas('.htaccess', 'jangan-hapus');
    $sub = 'cbt/questions/arsip/lama.png';
    Storage::disk('public')->put($sub, 'jangan-hapus');

    $kandidat = [
        $diLuar,
        $diFolderLain,
        'cbt/questions/../../cbt/lampiran/lain.png',
        '../cbt/lampiran/lain.png',
        '../../../../cbt/lampiran/lain.png',
        'cbt/questions/.htaccess',
        'cbt/questions/arsip/lama.png',
        'cbt/questions',
        'cbt/questions/',
        'cbt/questions/../../cbt/questions/.htaccess',
    ];

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.cleanup.do'), ['paths' => $kandidat])
        ->assertOk()
        ->assertJson(['success' => true, 'terhapus' => 0])
        ->assertJsonCount(count($kandidat), 'ditolak');

    foreach ([$diLuar, $diFolderLain, $pelindung, $sub] as $path) {
        expect(Storage::disk('public')->exists($path))->toBeTrue();
    }
});

it('menerima bentuk url dan prefix storage dari layar namun tetap hanya menghapus yatim', function () {
    $yatim = taruhBerkas('yatim.png');
    $terpakai = taruhBerkas('dipakai.png');
    $this->soal->update(['content' => '<img src="storage/cbt/questions/dipakai.png">']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.cleanup.do'), [
            'paths' => [
                'storage/cbt/questions/yatim.png',
                url('storage/cbt/questions/yatim.png'),
                'storage/cbt/questions/dipakai.png',
            ],
        ])
        ->assertOk()
        ->assertJson(['terhapus' => 1]);

    expect(Storage::disk('public')->exists($yatim))->toBeFalse()
        ->and(Storage::disk('public')->exists($terpakai))->toBeTrue();
});

it('bersifat idempoten saat berkas sudah terhapus', function () {
    $yatim = taruhBerkas('yatim.png');

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.cleanup.do'), ['paths' => [$yatim]])
        ->assertOk()->assertJson(['terhapus' => 1]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.cleanup.do'), ['paths' => [$yatim]])
        ->assertOk()->assertJson(['terhapus' => 0])
        ->assertJsonCount(1, 'ditolak');
});

it('memeriksa ulang pemakaian sebelum menghapus', function () {
    // Berkas sempat yatim saat layar dibuka, lalu dipakai butir sebelum tombol ditekan.
    $path = taruhBerkas('baru-dipakai.png');
    $this->soal->update(['content' => '<img src="storage/cbt/questions/baru-dipakai.png">']);

    $this->actingAs($this->panitia)
        ->postJson(route('cbt.question_banks.cleanup.do'), ['paths' => [$path]])
        ->assertOk()->assertJson(['terhapus' => 0]);

    expect(Storage::disk('public')->exists($path))->toBeTrue();
});

it('menolak permintaan tanpa berkas atau berisi terlalu banyak berkas', function () {
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.cleanup.do'), ['paths' => []])
        ->assertStatus(422);

    $banyak = array_fill(0, QuestionAssetService::MAKS_HAPUS + 1, 'cbt/questions/a.png');
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.cleanup.do'), ['paths' => $banyak])
        ->assertStatus(422);
});

it('menutup layar dan aksi hapus bagi guru', function () {
    $path = taruhBerkas('yatim.png');

    $this->actingAs($this->guru)
        ->getJson(route('cbt.question_banks.cleanup'))
        ->assertStatus(403);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.cleanup.do'), ['paths' => [$path]])
        ->assertStatus(403);

    expect(Storage::disk('public')->exists($path))->toBeTrue();
});

it('mengizinkan admin dan panitia membuka layar serta menolak tamu', function () {
    $yatim = taruhBerkas('yatim.png', 'isi yatim');
    $terpakai = taruhBerkas('dipakai.png');
    $this->soal->update(['content' => '<img src="storage/cbt/questions/dipakai.png">']);

    // Diuji sebelum actingAs: login bertahan sampai akhir test.
    $this->postJson(route('cbt.question_banks.cleanup.do'), ['paths' => [$yatim]])
        ->assertStatus(401);

    expect(Storage::disk('public')->exists($yatim))->toBeTrue();

    foreach ([$this->admin, $this->panitia] as $user) {
        $this->actingAs($user)
            ->get(route('cbt.question_banks.cleanup'))
            ->assertOk()
            ->assertSee('yatim.png')
            ->assertDontSee('dipakai.png');
    }

    $this->actingAs($this->panitia)
        ->postJson(route('cbt.question_banks.cleanup.do'), ['paths' => [$yatim]])
        ->assertOk()->assertJson(['terhapus' => 1]);

    expect(Storage::disk('public')->exists($yatim))->toBeFalse();
});

it('menyimpan unggahan baru pada folder yang dipindai', function () {
    // Daftar yatim hanya dibangun dari DIREKTORI; berkas yang ditulis ke folder lain
    // tidak akan pernah terlihat oleh pembersihan dan sampah menumpuk diam-diam.
    // Gambar sungguhan: endpoint unggah kini menetapkan jenis dari isi berkas, jadi
    // berkas acak ber-nama .png akan ditolak dan tidak menguji penempatan folder.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.upload_image'), [
            'file' => UploadedFile::fake()->image('grafik.png'),
        ])
        ->assertOk();

    $tertinggi = collect(Storage::disk('public')->files(QuestionAssetService::DIREKTORI))
        ->map(fn (string $p) => basename($p));

    expect($tertinggi)->toHaveCount(1)
        ->and(Storage::disk('public')->exists(QuestionAssetService::DIREKTORI.'/'.$tertinggi->first()))
        ->toBeTrue();
});
