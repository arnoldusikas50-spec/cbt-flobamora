<?php

use App\Models\AppSetting;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Deadline pengisian bank soal (port tabel `setting` CI4: ba_waktu + ba_aktif).
 *
 * Kartunya sudah ada di layar Bank Soal sejak awal port, tapi kolom sumbernya tidak
 * pernah dibuat, jadi $setting->ba_waktu selalu null: hitung mundur tidak pernah tampil
 * dan tidak ada satu pun jalur tulis yang memeriksa batas waktu — padahal CI4 menolak
 * simpan guru setelahnya (Cbtbanksoal::validateDeadline).
 */
beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Deadline',
        'username' => 'adm_deadline',
        'email' => 'adm_deadline@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guru = User::create([
        'name' => 'Guru Deadline',
        'username' => 'gru_deadline',
        'email' => 'gru_deadline@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->teacher = Teacher::create([
        'user_id' => $this->guru->id,
        'nip' => '199003032020031003',
        'name' => 'Guru Deadline',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'DDL-01',
        'name' => 'Bank Deadline',
        'teacher_id' => $this->teacher->id,
        'options_count' => 5,
        'total_questions' => 1,
        'is_active' => true,
    ]);
});

function setDeadline(?string $waktu): void
{
    AppSetting::instance()->update(['ba_waktu' => $waktu, 'ba_aktif' => $waktu === null ? null : 1]);
}

function payloadButir(QuestionBank $bank): array
{
    return [
        'bank_id' => $bank->id,
        'nomor_soal' => 1,
        'jenis' => 1,
        'soal' => '<p>SOAL-DEADLINE</p>',
        'opsi_a' => 'A1',
        'opsi_b' => 'B1',
        'jawaban' => 'A',
        'kesulitan' => 2,
        'bloom' => 'C2',
        'bobot' => 1,
    ];
}

it('tidak menampilkan kartu deadline ketika ba_waktu belum diisi', function () {
    setDeadline(null);

    $this->actingAs($this->admin)
        ->get(route('cbt.admin.bank_soal'))
        ->assertOk()
        ->assertDontSee('DEADLINE PENGISIAN SOAL');
});

it('menampilkan kartu hitung mundur dengan batas waktu ber-offset ketika ba_waktu diisi', function () {
    setDeadline(Carbon::now()->addDays(2)->startOfMinute()->toDateTimeString());

    $html = $this->actingAs($this->admin)
        ->get(route('cbt.admin.bank_soal'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('DEADLINE PENGISIAN SOAL');

    // data-deadline harus berisi ISO 8601 ber-offset; tanpa offset browser menafsirkan
    // nilai UTC sebagai waktu lokal dan hitungan mundurnya meleset.
    expect($html)->toMatch('/data-deadline="\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00"/');
    // Kelas only-on-expiry tidak dipakai di markup; CSS/JS memang menyebut stringnya.
    expect($html)->not->toContain('deadline-header is-expired');
});

it('menandai kartu kedaluwarsa dan menampilkan blok waktu habis', function () {
    setDeadline(Carbon::now()->subHour()->toDateTimeString());

    $html = $this->actingAs($this->admin)
        ->get(route('cbt.admin.bank_soal'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('deadline-header is-expired')
        ->and($html)->toContain('Waktu Telah Habis');

    // Skrip hitung mundur menulis pesan kedaluwarsa ke #deadline-alert-text. Kalau ia
    // kembali mengganti innerHTML wadahnya, jangkar label itu hilang saat berjalan dan
    // tidak ada test markup yang bisa melihatnya.
    expect($html)->toContain("getElementById('deadline-alert-text')")
        ->and($html)->not->toContain('alertMsg.innerHTML');
});

it('guru ditolak menyimpan butir setelah deadline lewat', function () {
    setDeadline(Carbon::now()->subHour()->toDateTimeString());

    $response = $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), payloadButir($this->bank))
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect($response->json('message'))->toStartWith('Maaf, deadline pengisian bank soal telah berakhir');

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(0);
});

it('guru ditolak menghapus butir setelah deadline lewat', function () {
    setDeadline(Carbon::now()->subHour()->toDateTimeString());

    $soal = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'content' => '<p>TERNOLONG</p>',
        'options' => ['A' => 'A1', 'B' => 'B1'],
        'answer_key' => 'A',
        'number' => 1,
        'order_num' => 1,
    ]);

    $this->actingAs($this->guru)
        ->deleteJson(route('cbt.question_banks.questions.destroy', $soal->id))
        ->assertStatus(422);

    expect($soal->fresh())->not->toBeNull();
});

it('guru tetap bisa menulis sebelum dan tanpa deadline', function () {
    setDeadline(Carbon::now()->addHours(6)->toDateTimeString());

    $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), payloadButir($this->bank))
        ->assertOk();

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(1);
});

it('admin tidak dibatasi deadline pengisian soal', function () {
    setDeadline(Carbon::now()->subHour()->toDateTimeString());

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), payloadButir($this->bank))
        ->assertOk();

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(1);
});

it('perhitungan tingkat peringatan mengikuti ambang CI4', function () {
    $setting = AppSetting::instance();

    $contoh = [
        ['-2 days', 'danger', true],
        ['-2 hours', 'danger', true],
        ['12 hours', 'danger', false],
        ['2 days', 'warning', false],
        ['5 days', 'info', false],
        ['40 days', 'none', false],
    ];

    foreach ($contoh as [$relatif, $tingkat, $lewat]) {
        $setting->update(['ba_waktu' => Carbon::now()->modify($relatif)->toDateTimeString()]);

        $info = $setting->infoDeadlineBankSoal();

        expect($info['warning_level'])->toBe($tingkat, "relatif {$relatif}")
            ->and($info['is_expired'])->toBe($lewat, "relatif {$relatif}");
    }

    $setting->update(['ba_waktu' => '0000-00-00 00:00:00']);
    expect($setting->infoDeadlineBankSoal()['has_deadline'])->toBeFalse();
});

it('halaman pengaturan menampilkan dan menyimpan batas waktu bank soal', function () {
    $batas = Carbon::now()->addDays(3)->startOfMinute();

    $this->actingAs($this->admin)
        ->get(route('cbt.admin.setting.index'))
        ->assertOk()
        ->assertSee('Deadline Bank Soal');

    $this->actingAs($this->admin)
        ->post(route('cbt.admin.setting.update'), [
            'app_name' => 'CBT Sekolah',
            'school_name' => 'SMA NEGERI 2 AMFOANG TIMUR',
            'ba_aktif' => '1',
            'ba_waktu' => $batas->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect();

    $setting = AppSetting::instance();

    expect($setting->deadlineBankSoal()->equalTo($batas))->toBeTrue()
        ->and($setting->ba_aktif)->toBe(1);
});
