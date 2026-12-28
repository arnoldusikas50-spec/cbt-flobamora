<?php

use App\Models\ExamSchedule;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * UI/UX modul bank soal dan layar turunannya.
 *
 * Empat kelas cacat yang dikunci di sini:
 * 1. Tabel butir menampilkan "Array, Array" dan blob JSON untuk butir menjodohkan karena
 *    kolom opsi/kunci memperlakukan array bersarang seperti teks.
 * 2. Seret-urut mengirim nomor 1..n hasil hitungan browser atas satu tab tipe saja, jadi
 *    nomor butir tipe lain bisa tertimpa dan bank kehilangan penomoran uniknya.
 * 3. Layar daftar/form menjanjikan kunci jadwal dan restore yang tidak ditegakkan server:
 *    mode grid mengabaikan kunci dan modal restore mengirim header saja sehingga seluruh
 *    butir di berkas backup hilang tanpa laporan.
 * 4. Tombol "Ambil Kuota dari Kartu Soal" hanya menampilkan toast sukses tanpa pernah
 *    mengisi kolom kuota.
 */
beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Tampil',
        'username' => 'adm_tampil',
        'email' => 'adm_tampil@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guru = User::create([
        'name' => 'Guru Tampil',
        'username' => 'gru_tampil',
        'email' => 'gru_tampil@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->teacher = Teacher::create([
        'user_id' => $this->guru->id,
        'nip' => '199003032020031003',
        'name' => 'Guru Tampil',
    ]);

    $this->teacherLain = Teacher::create([
        'nip' => '199003042020031004',
        'name' => 'Guru Lain',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'UIX-01',
        'name' => 'Bank UIX',
        'teacher_id' => $this->teacher->id,
        'options_count' => 5,
        'total_questions' => 4,
        'is_active' => true,
    ]);

    $this->pgSatu = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => '<p>Ibu kota Jawa Timur adalah …</p>',
        'options' => ['A' => 'Surabaya', 'B' => 'Malang'],
        'answer_key' => ['A'],
    ]);

    $this->pgDua = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 2,
        'content' => '<p>Butir kedua</p>',
        'options' => ['A' => 'Satu', 'B' => 'Dua'],
        'answer_key' => ['B'],
    ]);

    $this->pgk = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pgk',
        'number' => 3,
        'content' => '<p>Pilih dua pernyataan benar</p>',
        'options' => ['A' => 'Benar satu', 'B' => 'Benar dua', 'C' => 'Salah'],
        'answer_key' => ['A', 'B'],
    ]);

    $this->jodoh = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'jodohkan',
        'number' => 4,
        'content' => '<p>Jodohkan kota dengan provinsinya</p>',
        'options' => [
            'left' => ['Surabaya', 'Bandung'],
            'right' => ['Jawa Timur', 'Jawa Barat'],
        ],
        'answer_key' => [
            'left' => ['Surabaya', 'Bandung'],
            'right' => ['Jawa Timur', 'Jawa Barat'],
        ],
    ]);
});

/**
 * @return array{0: int, 1: string} status & HTML mentah
 */
function renderDetail(User $user, QuestionBank $bank): array
{
    $response = test()->actingAs($user)->get(route('cbt.question_banks.detail', $bank->id));

    return [$response->getStatusCode(), $response->getContent()];
}

/**
 * URL di dalam blok @json ditulis dengan garis miring ter-escape (http:\/\/...), jadi
 * pembandingannya perlu bentuk mentah supaya assertion tidak gagal palsu.
 */
function urlSiapCocok(string $html): string
{
    return str_replace('\/', '/', $html);
}

it('merender butir menjodohkan sebagai pasangan kiri-kanan, bukan blob array', function () {
    [$status, $html] = renderDetail($this->admin, $this->bank);

    expect($status)->toBe(200)
        // Sebelum diperbaiki: implode() atas array bersarang mencetak "Array" di sel opsi.
        ->and($html)->not->toMatch('/>\s*Array\s*</')
        ->and($html)->not->toContain('{"left":')
        // Pasangan dicetak berurutan: nomor kiri, huruf kanan.
        ->and($html)->toContain('Jodohkan kota dengan provinsinya')
        ->and($html)->toContain('Surabaya')
        ->and($html)->toContain('Jawa Barat')
        // Lencana jenis kecocokan membuktikan panel pasangan menjodohkan ter-render.
        ->and($html)->toContain('1 Pernyataan 1 Jawaban');
});

it('menampilkan ringkasan kunci tiap butir tanpa peduli besar-kecil huruf', function () {
    // saveSoalAjax menulis kunci PGK huruf besar, tapi data migrasi CI4 ada yang lowercase.
    $this->pgk->update(['answer_key' => ['a', 'b']]);

    [, $html] = renderDetail($this->admin, $this->bank);

    // Tiga butir bergaya PG/PGK (pgSatu, pgDua, pgk) masing-masing membawa blok "Kunci:".
    expect($html)->toContain('Kunci:')
        ->and(substr_count($html, 'Kunci:'))->toBeGreaterThanOrEqual(3);
});

it('menyembunyikan sel kunci kosong dengan tanda hubung, bukan array', function () {
    $this->jodoh->update(['answer_key' => null]);
    $this->pgSatu->update(['answer_key' => null]);

    [, $html] = renderDetail($this->admin, $this->bank);

    expect($html)->not->toMatch('/>\s*Array\s*</')
        // Kunci kosong tidak boleh merusak render — pasangan tetap tampil.
        ->and($html)->toContain('Surabaya')
        ->and($html)->toContain('Bandung');
});

it('membawa kunci jadwal dan URL aksi ke halaman detail', function () {
    ExamSchedule::create([
        'question_bank_id' => $bankId = $this->bank->id,
        'title' => 'Ujian Sedang Berjalan',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    [, $html] = renderDetail($this->admin, $this->bank);
    $cari = urlSiapCocok($html);

    expect($cari)->toContain('BANK_TERKUNCI = true')
        ->and($cari)->toContain('dikunci oleh server')
        ->and($cari)->toContain(route('cbt.question_banks.reorder_questions'))
        ->and($cari)->toContain('__ID__');

    // Bank tanpa jadwal aktif harus mengirim false, kalau tidak UI mengunci selamanya.
    $jadwal = ExamSchedule::where('question_bank_id', $bankId)->first();
    $jadwal->update(['status' => 'finished']);

    [, $htmlBuka] = renderDetail($this->admin, $this->bank);
    expect(urlSiapCocok($htmlBuka))->toContain('BANK_TERKUNCI = false');
});

it('menata ulang nomor hanya di slot yang sudah dipegang butir terpilih', function () {
    // Urutan lama dihitung browser atas satu tab saja (1..n), sehingga menyeret dua butir
    // PG bisa menulis ulang nomor ke 1-2 dan bertabrakan dengan tipe lain.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.reorder_questions'), [
            'bank_id' => $this->bank->id,
            'question_ids' => [$this->pgDua->id, $this->pgSatu->id],
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(Question::find($this->pgDua->id)->number)->toBe(1)
        ->and(Question::find($this->pgSatu->id)->number)->toBe(2)
        // Butir di luar permintaan tidak boleh tersentuh.
        ->and(Question::find($this->pgk->id)->number)->toBe(3)
        ->and(Question::find($this->jodoh->id)->number)->toBe(4);
});

it('menolak menata ulang dengan butir milik bank lain', function () {
    $bankLain = QuestionBank::create([
        'code' => 'UIX-02',
        'name' => 'Bank Lain',
        'options_count' => 5,
        'is_active' => true,
    ]);

    $butirLain = Question::create([
        'question_bank_id' => $bankLain->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => '<p>Punya bank lain</p>',
        'answer_key' => ['A'],
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.reorder_questions'), [
            'bank_id' => $this->bank->id,
            'question_ids' => [$this->pgSatu->id, $butirLain->id],
        ])
        ->assertStatus(422)
        ->assertJson(['success' => false, 'message' => 'Ada butir soal yang bukan milik bank soal ini.']);

    expect(Question::find($this->pgSatu->id)->number)->toBe(1)
        ->and(Question::find($butirLain->id)->number)->toBe(1);
});

it('menolak menata ulang bank yang sedang dipakai ujian aktif', function () {
    ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Kunci Urutan',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.reorder_questions'), [
            'bank_id' => $this->bank->id,
            'question_ids' => [$this->pgDua->id, $this->pgSatu->id],
        ])
        ->assertStatus(422)
        ->assertJson(['success' => false]);

    expect(Question::find($this->pgDua->id)->number)->toBe(2);
});

it('meminta minimal dua butir dan menolak bank milik guru lain', function () {
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.reorder_questions'), [
            'bank_id' => $this->bank->id,
            'question_ids' => [$this->pgSatu->id],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['question_ids']);

    // Guru tanpa kepemilikan tidak boleh menata ulang bank guru lain.
    $guruLain = User::create([
        'name' => 'Guru Sebelah',
        'username' => 'gru_sebelah',
        'email' => 'gru_sebelah@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->actingAs($guruLain)
        ->postJson(route('cbt.question_banks.reorder_questions'), [
            'bank_id' => $this->bank->id,
            'question_ids' => [$this->pgDua->id, $this->pgSatu->id],
        ])
        ->assertForbidden();
});

it('memulihkan bank beserta seluruh butir backup, bukan header saja', function () {
    // Modal restore lama mengirim header bank saja, jadi "Restore Berhasil" berarti
    // bank kosong dan seluruh butir di berkas JSON dibuang tanpa laporan.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.restore_backup'), [
            'bank' => [
                'code' => 'RST-01',
                'name' => 'Bank Hasil Restore',
                'kkm' => 80,
                'options_count' => 4,
                'quota_config' => ['jml_pg' => 2, 'tampil_pg' => 2, 'bobot_pg' => 100],
            ],
            'questions' => [
                [
                    'question_type' => '1',
                    'number' => 1,
                    'content' => '<p>Butir satu</p>',
                    'options' => ['A' => 'Satu', 'B' => 'Dua'],
                    'answer_key' => ['A'],
                    'difficulty' => 3,
                ],
                [
                    'question_type' => 'esai',
                    'number' => 2,
                    'content' => '<p>Butir dua</p>',
                    'answer_key' => ['jawaban panjang'],
                ],
            ],
        ])
        ->assertCreated()
        ->assertJson(['success' => true]);

    $bank = QuestionBank::where('code', 'RST-01')->firstOrFail();

    expect($bank->total_questions)->toBe(2)
        ->and($bank->kkm)->toBe(80)
        ->and($bank->quota_config['jml_pg'])->toBe(2)
        ->and($bank->questions()->count())->toBe(2);

    $pulih = $bank->questions()->orderBy('number')->get();

    expect($pulih[0]->question_type->value)->toBe('pg')
        ->and($pulih[0]->number)->toBe(1)
        ->and($pulih[0]->difficulty)->toBe(3)
        ->and($pulih[0]->options)->toBe(['A' => 'Satu', 'B' => 'Dua'])
        ->and($pulih[1]->question_type->value)->toBe('esai')
        ->and($pulih[1]->content)->toBe('<p>Butir dua</p>');
});

it('mengalihkan kepemilikan bank hasil restore ke guru yang login', function () {
    // teacher_id pada berkas JSON tidak boleh dipakai menitipkan bank ke guru lain.
    $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.restore_backup'), [
            'bank' => [
                'code' => 'RST-GURU',
                'name' => 'Restore Guru',
                'teacher_id' => $this->teacherLain->id,
            ],
            'questions' => [['content' => '<p>Satu</p>', 'question_type' => 'pg', 'number' => 1]],
        ])
        ->assertCreated();

    expect(QuestionBank::where('code', 'RST-GURU')->firstOrFail()->teacher_id)
        ->toBe($this->teacher->id);
});

it('menolak restore dengan kode kembar, tanpa bagian questions, atau butir tanpa teks', function () {
    $payload = [
        'bank' => ['code' => 'UIX-01', 'name' => 'Kode Kembar'],
        'questions' => [['content' => '<p>Satu</p>']],
    ];

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.restore_backup'), $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['bank.code']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.restore_backup'), [
            'bank' => ['code' => 'RST-02', 'name' => 'Tanpa Butir'],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['questions']);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.restore_backup'), [
            'bank' => ['code' => 'RST-03', 'name' => 'Butir Kosong'],
            'questions' => [['content' => '   ', 'number' => 1]],
        ])
        ->assertStatus(422);

    // Butir tanpa teks soal tidak boleh meninggalkan bank separuh jadi.
    expect(QuestionBank::where('code', 'RST-03')->exists())->toBeFalse();
});

it('guru tanpa data master ditolak memulihkan bank', function () {
    $yatim = User::create([
        'name' => 'Guru Tanpa Master',
        'username' => 'gru_nomaster',
        'email' => 'gru_nomaster@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->actingAs($yatim)
        ->postJson(route('cbt.question_banks.restore_backup'), [
            'bank' => ['code' => 'RST-04', 'name' => 'Tanpa Master'],
            'questions' => [['content' => '<p>Satu</p>']],
        ])
        ->assertStatus(422);

    expect(QuestionBank::where('code', 'RST-04')->exists())->toBeFalse();
});

it('menyediakan kuota kartu soal hasil hitungan server ke form bank', function () {
    // Form bank guru hanya menampilkan kartu milik guru itu sendiri (created_by /
    // teacher_id), jadi kartu pada skenario ini harus dibuat oleh guru tersebut.
    $kartu = Kartusoal::create([
        'judul' => 'Kisi UIX',
        'created_by' => $this->guru->id,
        'updated_by' => $this->admin->id,
        'status' => 'approved',
    ]);

    foreach ([['pg', 1], ['pg', 2], ['esai', 3]] as [$jenis, $nomor]) {
        KartusoalItem::create([
            'kartu_soal_id' => $kartu->id,
            'question_type' => $jenis,
            'nomor' => $nomor,
            'butir_soal' => '<p>Rencana nomor '.$nomor.'</p>',
        ]);
    }

    $html = $this->actingAs($this->guru)
        ->get(route('cbt.question_banks.create'))
        ->assertOk()
        ->getContent();

    // Tombol "Ambil Kuota" mengisi kolom dari peta ini; sebelumnya tombolnya palsu.
    expect($html)->toContain('KARTU_QUOTA')
        ->and($html)->toContain('"jml_pg":2')
        ->and($html)->toContain('"jml_esai":1')
        ->and($html)->toContain('"jml_kompleks":0')
        ->and($html)->toContain('"bobot_pg":100');
});

it('menampilkan pesan error per kolom pada form bank yang ditolak', function () {
    $this->actingAs($this->guru)
        ->from(route('cbt.question_banks.create'))
        ->post(route('cbt.question_banks.store'), [
            'code' => 'UIX-01',
            'name' => 'Kode Duplikat',
            'kkm' => 75,
        ])
        ->assertSessionHasErrors('code');

    // Sebelum diperbaiki hanya banner global di layout yang berisi error, jadi admin
    // tidak tahu kolom mana yang salah pada form empat kolom seukuran layar ini.
    $html = $this->actingAs($this->guru)
        ->get(route('cbt.question_banks.create'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('text-danger-500 font-semibold mt-0.5')
        ->and($html)->toContain('already been taken');
});

it('menyediakan URL aksi daftar bank dari route, bukan konkatensi string', function () {
    $cari = urlSiapCocok(
        $this->actingAs($this->admin)
            ->get(route('cbt.admin.bank_soal'))
            ->assertOk()
            ->getContent()
    );

    expect($cari)->toContain('BANK_EP')
        ->and($cari)->toContain(route('cbt.question_banks.restore_backup'))
        ->and($cari)->toContain(route('cbt.question_banks.bulk_delete'));
});

it('memberi tombol tipe butir di halaman detail status tab yang benar', function () {
    [$status, $html] = renderDetail($this->admin, $this->bank);

    expect($status)->toBe(200)
        // Wadahnya role="tablist", jadi anaknya harus role="tab" dan menyatakan
        // tab mana yang aktif; tanpa itu pembaca layar tidak tahu ada lima tab.
        ->and($html)->toContain('role="tablist" aria-label="Pilih tipe butir soal"')
        ->and($html)->toContain('role="tab"')
        ->and($html)->toContain(":aria-selected=\"tab === 'pg' ? 'true' : 'false'\"");
});

it('menautkan setiap tab ke panelnya supaya navigasi keyboard dan pembaca layar bekerja', function () {
    [$status, $html] = renderDetail($this->admin, $this->bank);

    $tab = ['pg', 'kompleks', 'jodoh', 'isian', 'esai'];

    foreach ($tab as $key) {
        // role="tab" tanpa aria-controls + role="tabpanel" hanya separuh pola ARIA:
        // pembaca layar melaporkan tab yang tidak mengarah ke mana-mana.
        expect($status)->toBe(200)
            ->and($html)->toContain('id="tab-'.$key.'" aria-controls="panel-'.$key.'"')
            ->and($html)->toContain('id="panel-'.$key.'" aria-labelledby="tab-'.$key.'"')
            ->and($html)->toContain('role="tabpanel" id="panel-'.$key.'"');
    }

    // Roving tabindex: hanya tab aktif yang berhenti pada Tab pertama; sisanya
    // dijangkau dengan panah. Binding Alpine, bukan nilai mentah.
    expect($html)->toContain(":tabindex=\"tab === 'pg' ? '0' : '-1'\"")
        ->and($html)->toContain("getElementById('tabSoal')")
        ->and($html)->toContain("'ArrowRight'");
});

it('menyebut butir yang benar-benar dikirim ke ujian, bukan kuota yang direncanakan', function () {
    // Angka lama ("Kuota Ditampilkan (Rencana)") hanya rencana: ujian mengirim seluruh
    // butir tersimpan. Sekarang flag tampilkan per butir yang dibaca, jadi yang tampil
    // di statistik adalah hitungan butir bertanda.
    [$status, $html] = renderDetail($this->admin, $this->bank);

    expect($status)->toBe(200)
        ->and($html)->toContain('Dikirim ke Ujian:')
        ->and($html)->not->toContain('Kuota Ditampilkan (Rencana):')
        // Tanpa kuota tampil (total_displayed kosong) halaman tidak boleh berpura-pura
        // ada target; ia menyebut seluruh butir bertanda.
        ->and($html)->toContain('Kuota tampil belum ditetapkan, jadi 4 butir bertanda dikirim ke ujian.');

    // Kuota 2 dari 4 butir bertanda: selisih disebut, bukan disembunyikan.
    $this->bank->update(['total_displayed' => 2]);
    $this->pgDua->update(['tampilkan' => false]);

    [$beda, $htmlBeda] = renderDetail($this->admin, $this->bank->fresh());

    expect($beda)->toBe(200)
        ->and($htmlBeda)->toContain('Kuota tampil seluruh jenis adalah <strong>2</strong> butir, baru')
        ->and($htmlBeda)->not->toContain('Kuota tampil belum ditetapkan')
        // Lencana tab muncul hanya untuk jenis yang kuotanya belum cocok.
        ->and($htmlBeda)->toContain('title="Kuota tampil 2 butir, baru 1 yang dikirim ke ujian"')
        ->and($htmlBeda)->toContain('id="tampil-count-1"');

    $this->pgDua->update(['tampilkan' => true]);
    $this->bank->update(['total_displayed' => 4]);

    [$selaras, $htmlSelaras] = renderDetail($this->admin, $this->bank->fresh());

    expect($selaras)->toBe(200)
        // Kuota sama dengan jumlah butir bertanda: tidak ada catatan yang perlu muncul.
        ->and($htmlSelaras)->not->toContain('Kuota tampil seluruh jenis adalah')
        ->and($htmlSelaras)->not->toContain('Kuota tampil belum ditetapkan')
        ->and($htmlSelaras)->not->toContain('baru 1 yang dikirim ke ujian');
});

it('memberi setiap butir kotak centang kirim-ke-ujian dan bar kuota per jenis', function () {
    [$status, $html] = renderDetail($this->admin, $this->bank);

    expect($status)->toBe(200)
        // Kolom pertama tiap tabel jenis, satu per butir.
        ->and(substr_count($html, 'class="tampil-soal '))->toBe(4)
        ->and($html)->toContain('id="tampil-all-1"')
        ->and($html)->toContain("value=\"{$this->pgSatu->id}\"")
        // Bar bawah menyebut target, aktual, dan konsekuensi butir tanpa tanda.
        ->and($html)->toContain('id="tampil-bar-1"')
        ->and($html)->toContain('id="tampil-count-1"')
        ->and($html)->toContain('id="tampil-status-1"')
        ->and($html)->toContain('tetap tersimpan di bank dan tercetak di kartu soal, tapi tidak muncul di ujian')
        // Status halaman dibaca dari server lewat kuota yang di-@json, bukan asumsi browser.
        ->and(urlSiapCocok($html))->toContain('const KUOTA_TAMPIL =');
});

it('mengunci kotak centang tampil ketika bank sedang dipakai ujian', function () {
    ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Sedang Berjalan',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    [, $html] = renderDetail($this->admin, $this->bank);

    preg_match_all('/<input[^>]*tampil-soal[^>]*>/s', $html, $kotak);

    // Empat butir, seluruhnya ber-centang (default tampilkan) dan seluruhnya mati.
    expect($kotak[0])->toHaveCount(4);
    foreach ($kotak[0] as $input) {
        expect($input)->toContain('checked')
            ->and($input)->toContain('disabled');
    }
});

it('menjaga blok skrip halaman detail tetap dapat diparse browser', function () {
    [$status, $html] = renderDetail($this->admin, $this->bank);
    expect($status)->toBe(200);

    // Hanya <script> tanpa atribut src: blok aksi halaman (sinkron, hapus, urut, ekspor Word).
    preg_match_all('/<script>(.*?)<\/script>/s', $html, $blok);
    $aksi = array_values(array_filter(
        $blok[1],
        fn (string $s): bool => str_contains($s, 'const idBank')
    ));

    expect($aksi)->toHaveCount(1);
    $naskah = $aksi[0];

    // SyntaxError di dalam blok ini tidak terlihat dari PHP: seluruh fungsi di blok
    // tidak pernah terdefinisi, tapi halaman tetap ter-render 200 dan hijau di suite.
    if (trim((string) shell_exec('node --version 2>&1')) === '') {
        $this->markTestSkipped('node tidak tersedia di lingkungan ini');
    }

    $berkas = sys_get_temp_dir().'/detail-skrip-'.uniqid().'.js';
    file_put_contents($berkas, $naskah);

    try {
        exec('node --check '.escapeshellarg($berkas).' 2>&1', $keluaran, $kode);
        expect($kode)->toBe(0, 'Skrip detail tidak dapat diparse: '.implode(' ', $keluaran));

        // Penanda regressi: kata kunci PHP tidak boleh menyelinap ke JavaScript.
        expect($naskah)->not->toMatch('/^\s*elseif\b/m')
            ->and($naskah)->toContain("e.key === 'ArrowRight'");
    } finally {
        @unlink($berkas);
    }
});
