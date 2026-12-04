<?php

use App\Actions\Exam\MulaiUjianAction;
use App\Actions\Exam\SelesaiUjianAction;
use App\Actions\Exam\SimpanJawabanAction;
use App\Enums\QuestionType;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Flag `tampilkan` per butir (port CI4 cbt_soal.tampilkan).
 *
 * Lima kelas cacat yang dikunci di sini:
 * 1. Port ini selalu mengirim seluruh butir tersimpan ke ujian; kuota tampil hanya
 *    angka di header dan tidak pernah ditegakkan.
 * 2. CI4 memeriksa kesamaan jumlah terpilih-vs-kuota hanya di browser, jadi permintaan
 *    yang dikirim langsung bisa menghasilkan bank "selesai" dengan jumlah butir salah.
 * 3. CI4 me-reset per (bank, jenis) lalu menyalakan id tanpa filter jenis, sehingga id
 *    silang bisa menyalakan butir jenis lain di atas kuotanya.
 * 4. Menandai nol butir bisa lolos dan jadwalnya berisi ujian kosong.
 * 5. Penyebut nilai dibaca dari isi bank hari ini, sehingga menghapus satu butir dari
 *    ujian mengubah nilai ujian yang sudah berjalan.
 */
beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Tampil',
        'username' => 'adm_tampil_api',
        'email' => 'adm_tampil_api@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guruLainUser = User::create([
        'name' => 'Guru Lain',
        'username' => 'gru_lain_api',
        'email' => 'gru_lain_api@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    Teacher::create([
        'user_id' => $this->guruLainUser->id,
        'nip' => '199005052020051005',
        'name' => 'Guru Lain',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'TAMP-01',
        'name' => 'Bank Tampil',
        'options_count' => 5,
        'total_questions' => 3,
        // Kuota tampil PG = 2: penegasan kesamaan jumlah berlaku sejak awal.
        'total_displayed' => 2,
        'is_active' => true,
        'status_soal' => 0,
    ]);

    $this->pgSatu = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => '<p>Butir PG satu</p>',
        'options' => ['A' => 'Satu', 'B' => 'Dua'],
        'answer_key' => 'A',
    ]);

    $this->pgDua = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 2,
        'content' => '<p>Butir PG dua</p>',
        'options' => ['A' => 'Satu', 'B' => 'Dua'],
        'answer_key' => ['B'],
    ]);

    $this->pgk = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => QuestionType::MULTIPLE_CHOICE,
        'number' => 3,
        'content' => '<p>Butir kompleks</p>',
        'options' => ['A' => 'Benar satu', 'B' => 'Salah', 'C' => 'Benar dua'],
        'answer_key' => ['A', 'C'],
    ]);
});

function simpanTampil(User $user, QuestionBank $bank, int $jenis, array $soal)
{
    return test()->actingAs($user)->postJson(route('cbt.question_banks.save_tampilkan'), [
        'bank_id' => $bank->id,
        'jenis' => $jenis,
        'soal' => $soal,
    ]);
}

/** Jadwal aktif tanpa token, siap dipakai untuk menguji seed attempt. */
function jadwalTampil(QuestionBank $bank): ExamSchedule
{
    return ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ujian Tampil',
        'start_time' => now()->subMinutes(5),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'require_token' => false,
        'status' => 'active',
        'randomize_options' => false,
    ]);
}

it('hanya menyalakan butir terpilih pada jenisnya dan menyinkron status bank', function () {
    // Reset per (bank, jenis): butir yang sudah tersimpan tapi pernah dinyalakan lalu
    // dimatikan harus bisa menyala lagi lewat permintaan ini.
    $this->pgDua->update(['tampilkan' => false]);
    $this->pgk->update(['tampilkan' => false]);

    $response = simpanTampil($this->admin, $this->bank, 1, [$this->pgSatu->id, $this->pgDua->id]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'check' => 2,
            'target' => 2,
            // PG sudah memenuhi kuota; kompleks belum bertanda dan tak ber-target.
            'bank_selesai' => true,
            'status_soal' => 1,
            'total_tampil' => 2,
        ]);

    expect($this->pgSatu->fresh()->tampilkan)->toBeTrue()
        ->and($this->pgDua->fresh()->tampilkan)->toBeTrue()
        // Kelompok jenis lain tidak tersentuh reset-per-jenis.
        ->and($this->pgk->fresh()->tampilkan)->toBeFalse()
        ->and($this->bank->fresh()->status_soal)->toBe(1);
});

it('menolak jumlah terpilih yang berbeda dari kuota tampil', function () {
    // CI4 hanya memeriksa ini di browser; jalur langsung bisa membuat bank cacat.
    $tolak = simpanTampil($this->admin, $this->bank, 1, [$this->pgSatu->id]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('harus tepat 2');

    // Flag tidak berubah sedikit pun.
    expect($this->pgSatu->fresh()->tampilkan)->toBeTrue()
        ->and($this->pgDua->fresh()->tampilkan)->toBeTrue()
        ->and($this->bank->fresh()->status_soal)->toBe(0);
});

it('menolak butir yang bukan milik bank soal ini', function () {
    $bankLain = QuestionBank::create([
        'code' => 'TAMP-02',
        'name' => 'Bank Lain',
        'total_questions' => 1,
        'is_active' => true,
    ]);

    $punyaOrang = Question::create([
        'question_bank_id' => $bankLain->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => '<p>Butir bank lain</p>',
        'options' => ['A' => 'X', 'B' => 'Y'],
        'answer_key' => ['A'],
    ]);

    simpanTampil($this->admin, $this->bank, 1, [$this->pgSatu->id, $punyaOrang->id])
        ->assertStatus(422)
        ->assertJson(['message' => 'Ada butir soal yang bukan milik bank soal ini.']);

    expect($punyaOrang->fresh()->tampilkan)->toBeTrue();
});

it('menolak butir silang jenis', function () {
    // Reset dilakukan per (bank, jenis); id kompleks yang disisipkan ke tab PG akan
    // menyalakan butir di luar kuota jenisnya sendiri.
    $tolak = simpanTampil($this->admin, $this->bank, 1, [$this->pgSatu->id, $this->pgk->id]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('bukan jenis Pilihan Ganda');

    expect($this->pgk->fresh()->tampilkan)->toBeTrue()
        ->and($this->pgDua->fresh()->tampilkan)->toBeTrue();
});

it('menolak mengubah butir yang sedang dipegang jadwal aktif', function () {
    ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Berjalan',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    $tolak = simpanTampil($this->admin, $this->bank, 1, [$this->pgSatu->id, $this->pgDua->id]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('sedang aktif dipakai ujian');

    expect($this->pgk->fresh()->tampilkan)->toBeTrue();
});

it('menolak meninggalkan bank tanpa satu pun butir ujian', function () {
    // Tanpa kuota tampil, penanda bebas memilih jumlah — tapi tidak boleh noltotal.
    $this->bank->update(['total_displayed' => 0]);

    simpanTampil($this->admin, $this->bank, 2, [])
        ->assertOk()
        ->assertJson(['total_tampil' => 2]);

    expect($this->pgk->fresh()->tampilkan)->toBeFalse();

    // ... tapi langkah berikutnya yang menghapus seluruh butir ditahan.
    $tolak = simpanTampil($this->admin, $this->bank, 1, []);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('berisi nol soal');

    expect($this->bank->fresh()->totalTampil())->toBe(2);
});

it('menolak kuota tampil yang melebihi butir tersimpan', function () {
    $this->bank->update(['total_displayed' => 5]);

    $tolak = simpanTampil($this->admin, $this->bank, 1, [$this->pgSatu->id, $this->pgDua->id]);

    $tolak->assertStatus(422);
    expect($tolak->json('message'))->toContain('melebihi butir tersimpan');
});

it('menolak guru yang bukan pemilik bank', function () {
    simpanTampil($this->guruLainUser, $this->bank, 1, [$this->pgSatu->id, $this->pgDua->id])
        ->assertForbidden();

    expect($this->pgDua->fresh()->tampilkan)->toBeTrue();
});

it('mengembalikan nilai tampilkan per butir pada data detail, bukan angka satu tetap', function () {
    // Data ini dipakai editor dan ekspor: pernah di-hardcode 1 untuk semua butir,
    // jadi butir cadangan terlihat seolah-olah ikut ujian.
    $this->pgDua->update(['tampilkan' => false]);

    $payload = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.get_detail'), ['id_bank' => $this->bank->id])
        ->assertOk()
        ->json();

    $tampil = collect($payload['soals'])->pluck('tampilkan', 'nomor_soal');

    expect((int) $tampil[1])->toBe(1)
        ->and((int) $tampil[2])->toBe(0)
        ->and((int) $tampil[3])->toBe(1);
});

it('hanya me-seed butir bertanda saat ujian dimulai', function () {
    $this->pgDua->update(['tampilkan' => false]);

    $jadwal = jadwalTampil($this->bank);

    $siswa = Student::create([
        'nis' => '7001',
        'participant_number' => 'PES-TAMP-01',
        'name' => 'Siswa Tampil',
    ]);

    $attempt = (new MulaiUjianAction)->execute($jadwal, $siswa);
    $seed = collect($attempt->question_order_seed)->map(fn ($id) => (int) $id)->sort()->values()->all();

    expect($seed)->toBe([$this->pgSatu->id, $this->pgk->id])
        ->and($attempt->jumlahButir())->toBe(2);
});

it('menolak permintaan butir yang tidak ada di set ujian siswa', function () {
    $this->pgDua->update(['tampilkan' => false]);

    $jadwal = jadwalTampil($this->bank);

    $siswaUser = User::create([
        'name' => 'Siswa Tampil',
        'username' => '7002',
        'email' => 'siswa.tampil@test.local',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $siswa = Student::create([
        'user_id' => $siswaUser->id,
        'nis' => '7002',
        'participant_number' => 'PES-TAMP-02',
        'name' => 'Siswa Tampil',
    ]);

    $attempt = (new MulaiUjianAction)->execute($jadwal, $siswa);

    // Butir cadangan di bank yang sama tetap ada, tapi bukan bagian ujian ini.
    $this->actingAs($siswaUser)
        ->getJson(route('cbt.question', [
            'attemptId' => $attempt->id,
            'questionId' => $this->pgDua->id,
            'session_token' => $attempt->session_token,
        ]))
        ->assertStatus(403)
        ->assertJson(['success' => false, 'message' => 'Butir soal ini bukan bagian ujian Anda.']);

    $this->actingAs($siswaUser)
        ->getJson(route('cbt.question', [
            'attemptId' => $attempt->id,
            'questionId' => $this->pgSatu->id,
            'session_token' => $attempt->session_token,
        ]))
        ->assertOk();
});

it('membagi nilai dengan jumlah butir attempt, bukan isi bank', function () {
    $this->pgDua->update(['tampilkan' => false]);

    $jadwal = jadwalTampil($this->bank);

    $siswa = Student::create([
        'nis' => '7003',
        'participant_number' => 'PES-TAMP-03',
        'name' => 'Siswa Nilai',
    ]);

    $attempt = (new MulaiUjianAction)->execute($jadwal, $siswa);
    $simpan = new SimpanJawabanAction(new ScoringService);

    // Menjawab tepat satu dari dua butir tugas → 50, bukan 33 hasil bagi isi bank (3).
    $simpan->execute($attempt, $this->pgSatu->id, 'A');

    $hasil = (new SelesaiUjianAction)->execute($attempt->fresh());

    expect($hasil->total_questions)->toBe(2)
        ->and((float) $hasil->final_score)->toBe(50.0);
});
