<?php

use App\Models\AppSetting;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\User;
use App\Services\ExamReportService;
use App\Services\QuestionAssetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/**
 * Byte PNG/JPEG/MP3 sungguhan: yang diuji adalah jenis yang dibaca server dari ISI
 * berkas, jadi isinya harus nyata. Nama sengaja dibuat menyesatkan di tiap test.
 */
function uploadBytesPng(int $sisi = 24): string
{
    $img = imagecreatetruecolor($sisi, $sisi);
    ob_start();
    imagepng($img);
    imagedestroy($img);

    return (string) ob_get_clean();
}

function uploadBytesJpg(int $sisi = 24): string
{
    $img = imagecreatetruecolor($sisi, $sisi);
    ob_start();
    imagejpeg($img);
    imagedestroy($img);

    return (string) ob_get_clean();
}

function uploadBytesMp3(): string
{
    // Header frame MPEG-1 Layer III; teks polos akan terbaca sebagai text/html.
    return "\xFF\xFB\x90\x64".str_repeat("\0", 300);
}

function uploadBytesWav(): string
{
    return 'RIFF'.pack('V', 36).'WAVEfmt '.pack('V', 16).pack('v', 1).pack('v', 1)
        .pack('V', 8000).pack('V', 8000).pack('v', 1).pack('v', 8)
        .'data'.pack('V', 4)."\0\0\0\0";
}

function uploadPayloadSoal(int $bankId): array
{
    return [
        'bank_id' => $bankId,
        'nomor_soal' => 1,
        'jenis' => 1,
        'soal' => '<p>SOAL-UPLOAD</p>',
        'opsi_a' => 'OPSI-A',
        'opsi_b' => 'OPSI-B',
        'opsi_c' => '',
        'opsi_d' => '',
        'opsi_e' => '',
        'jawaban' => 'A',
        'kesulitan' => 2,
        'bloom' => 'C2',
        'bobot' => 1,
    ];
}

/** Path relatif storage/ dari URL absolut yang dikembalikan endpoint unggah. */
function uploadRelatif(string $url): string
{
    return Str::after((string) parse_url($url, PHP_URL_PATH), '/storage/');
}

beforeEach(function () {
    Storage::fake('public');

    $this->tmpBerkas = [];

    /**
     * `UploadedFile::fake()->createWithContent()` menampung isinya di tmpfile() yang di
     * Windows tidak bisa dibuka ulang melalui path — padahal penjaga jenis berkas
     * membaca isi dari path itu. Berkas sementara biasa memberi perilaku unggahan
     * sungguhan: mime dan ekstensi ditebak dari isi, nama klien tetap seperti asalnya.
     */
    $this->berkas = function (string $nama, string $isi): UploadedFile {
        $path = (string) tempnam(sys_get_temp_dir(), 'cbt-unggah');
        File::put($path, $isi);
        $this->tmpBerkas[] = $path;

        return new UploadedFile($path, $nama, null, null, true);
    };

    $this->admin = User::create([
        'name' => 'Admin Unggah',
        'username' => 'admin_unggah',
        'email' => 'admin_unggah@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-UPLOAD-01',
        'name' => 'Bank Soal Unggah',
        'options_count' => 5,
        'total_questions' => 0,
        'is_active' => true,
    ]);

    $this->assets = app(QuestionAssetService::class);
});

afterEach(function () {
    foreach ($this->tmpBerkas as $path) {
        File::delete($path);
    }
});

// ── Gambar editor butir ──

it('menetapkan ekstensi gambar dari isi berkas, bukan dari nama yang dikirim klien', function () {
    $respons = $this->actingAs($this->admin)->postJson(route('cbt.question_banks.upload_image'), [
        'file' => ($this->berkas)('palsu.png', uploadBytesJpg()),
    ]);

    $respons->assertOk()->assertJsonPath('success', true);

    $relatif = uploadRelatif((string) $respons->json('url'));
    expect($relatif)->toStartWith('cbt/questions/img_')
        ->and($relatif)->toEndWith('.jpeg')
        ->and(Storage::disk('public')->exists($relatif))->toBeTrue();
});

it('menolak berkas HTML yang menyamar sebagai PNG tanpa menulis apa pun ke disk', function () {
    $respons = $this->actingAs($this->admin)->postJson(route('cbt.question_banks.upload_image'), [
        'file' => ($this->berkas)('suntik.png', '<html><body><script>alert(1)</script></body></html>'),
    ]);

    $respons->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', fn ($pesan) => str_contains(strtolower((string) $pesan), 'gambar'));

    expect(Storage::disk('public')->files(QuestionAssetService::DIREKTORI))->toBe([]);
});

it('menolak SVG meskipun berkas itu terbaca sebagai gambar', function () {
    $svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><script>alert(1)</script></svg>';

    $respons = $this->actingAs($this->admin)->postJson(route('cbt.question_banks.upload_image'), [
        'file' => ($this->berkas)('vektor.png', $svg),
    ]);

    $respons->assertStatus(422);

    expect(Storage::disk('public')->files(QuestionAssetService::DIREKTORI))->toBe([]);
});

it('menolak gambar yang melewati batas ukuran dari konfigurasi', function () {
    config(['cbt.banksoal.image_max_size' => 1024]);

    $respons = $this->actingAs($this->admin)->postJson(route('cbt.question_banks.upload_image'), [
        'file' => ($this->berkas)('besar.png', uploadBytesPng(80).str_repeat('A', 4096)),
    ]);

    $respons->assertStatus(422)
        ->assertJsonPath('message', fn ($pesan) => str_contains(strtolower((string) $pesan), 'maksimal'));

    expect(Storage::disk('public')->files(QuestionAssetService::DIREKTORI))->toBe([]);
});

it('meminta berkas sebelum mencoba menyimpan gambar', function () {
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.upload_image'), ['file' => 'bukan-berkas'])
        ->assertStatus(400)
        ->assertJsonPath('success', false);
});

// ── Audio butir soal ──

it('menyimpan audio butir di folder audio dengan nama hasil server', function () {
    $respons = $this->actingAs($this->admin)->postJson(route('cbt.question_banks.save_soal_ajax'), uploadPayloadSoal($this->bank->id) + [
        'audio_file' => ($this->berkas)('narasi.mp3', uploadBytesMp3()),
    ]);

    $respons->assertOk()->assertJsonPath('status', true);

    $audio = (string) Question::where('question_bank_id', $this->bank->id)->where('number', 1)->value('audio_file');
    expect($audio)->toStartWith('/storage/cbt/audio/audio_')
        ->and($audio)->toEndWith('.mp3')
        ->and(Storage::disk('public')->exists(Str::after($audio, '/storage/')))->toBeTrue();
});

it('menetapkan ekstensi audio dari isi berkas saat nama klien menyebut format lain', function () {
    $respons = $this->actingAs($this->admin)->postJson(route('cbt.question_banks.save_soal_ajax'), uploadPayloadSoal($this->bank->id) + [
        'audio_file' => ($this->berkas)('narasi.mp3', uploadBytesWav()),
    ]);

    $respons->assertOk()->assertJsonPath('status', true);

    $audio = (string) Question::where('question_bank_id', $this->bank->id)->where('number', 1)->value('audio_file');
    expect($audio)->toStartWith('/storage/cbt/audio/audio_')
        ->and($audio)->toEndWith('.wav');
});

it('menolak skrip yang menyamar sebagai audio dan tidak menciptakan butir', function () {
    // Isi HTML, bukan sumber PHP: pemindai waktu-nyata di mesin pengembangan menolak
    // berkas berawalan `<?php` dibaca ulang dari folder temp, sehingga kegagalannya
    // akan tampak seperti cacat I/O alih-alih penolakan berdasarkan sniff isi.
    $respons = $this->actingAs($this->admin)->postJson(route('cbt.question_banks.save_soal_ajax'), uploadPayloadSoal($this->bank->id) + [
        'audio_file' => ($this->berkas)('narasi.mp3', '<html><body><script>alert(1)</script></body></html>'),
    ]);

    $respons->assertStatus(422)->assertJsonPath('status', false);

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(0)
        ->and(Storage::disk('public')->files(QuestionAssetService::DIREKTORI_AUDIO))->toBe([]);
});

// ── Gambar hasil ekstrak impor .docx ──

it('menyimpan gambar hasil ekstrak hanya bila isinya raster yang diizinkan', function () {
    $relatif = $this->assets->simpanGambarBytes(uploadBytesPng(30), 'img_'.$this->bank->id);

    expect($relatif)->toStartWith('cbt/questions/img_'.$this->bank->id.'_')
        ->and($relatif)->toEndWith('.png');
});

it('menolak data URI yang isinya bukan gambar raster saat ekstrak impor', function () {
    expect(fn () => $this->assets->simpanGambarBytes('<html><body>papan</body></html>', 'img_1'))
        ->toThrow(InvalidArgumentException::class);

    expect(Storage::disk('public')->files(QuestionAssetService::DIREKTORI))->toBe([]);
});

// ── Berkas lampiran arsip laporan ──

it('menamai lampiran laporan dari isi berkas', function () {
    $layanan = new ExamReportService;
    $relatif = $layanan->store(($this->berkas)('lampiran.html', uploadBytesPng()), 'laporan');

    expect($relatif)->toStartWith(ExamReportService::UPLOAD_DIR.'/laporan_')
        ->and($relatif)->toEndWith('.png');

    $layanan->delete($relatif);
});

it('menolak menyimpan berkas HTML sebagai lampiran laporan', function () {
    $direktori = public_path(ExamReportService::UPLOAD_DIR);
    $sebelum = File::isDirectory($direktori) ? File::files($direktori) : [];

    expect(fn () => (new ExamReportService)->store(
        ($this->berkas)('lampiran.pdf', '<html><body><script>alert(1)</script></body></html>'),
        'laporan'
    ))->toThrow(InvalidArgumentException::class);

    $sesudah = File::isDirectory($direktori) ? File::files($direktori) : [];
    expect($sesudah)->toHaveCount(count($sebelum));
});

// ── Berkas pengaturan (logo/stempel/tanda tangan) ──

it('menyimpan berkas pengaturan dengan ekstensi dari isi walau nama klien HTML', function () {
    $respons = $this->actingAs($this->admin)->postJson(route('cbt.admin.setting.upload'), [
        'field' => 'logo_left',
        'file' => ($this->berkas)('logo.html', uploadBytesPng()),
    ]);

    $respons->assertOk()->assertJsonPath('success', true);

    $relatif = (string) AppSetting::instance()->logo_left;
    expect($relatif)->toStartWith('uploads/settings/logo_left_')
        ->and($relatif)->toEndWith('.png');

    File::delete(public_path($relatif));
});
