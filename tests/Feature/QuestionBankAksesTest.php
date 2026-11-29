<?php

use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Guard kepemilikan bank soal.
 *
 * CI4 memaksa id_guru milik sesi pada daftar bank (Cbtbanksoal::index) dan menyimpan
 * id_guru saat bank dibuat, sehingga guru tidak pernah menyentuh bank guru lain. Port
 * Laravel ini semula hanya memeriksa kepemilikan di 4 dari ~25 titik, jadi satu id bank
 * di URL/body cukup untuk membaca, mengubah, atau menghapus work guru lain.
 */
beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Bank',
        'username' => 'adm_bank',
        'email' => 'adm_bank@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->panitia = User::create([
        'name' => 'Panitia Bank',
        'username' => 'pnt_bank',
        'email' => 'pnt_bank@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'panitia',
        'is_active' => true,
    ]);

    $this->guruPemilik = User::create([
        'name' => 'Guru Pemilik',
        'username' => 'gru_pemilik',
        'email' => 'gru_pemilik@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->guruLain = User::create([
        'name' => 'Guru Asing',
        'username' => 'gru_asing',
        'email' => 'gru_asing@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->teacherPemilik = Teacher::create([
        'user_id' => $this->guruPemilik->id,
        'nip' => '199001012020011001',
        'name' => 'Guru Pemilik',
    ]);

    $this->teacherAsing = Teacher::create([
        'user_id' => $this->guruLain->id,
        'nip' => '199001022020011002',
        'name' => 'Guru Asing',
    ]);

    $this->bankAsing = QuestionBank::create([
        'code' => 'AKS-ASING-01',
        'name' => 'Bank milik guru lain',
        'teacher_id' => $this->teacherAsing->id,
        'options_count' => 5,
        'total_questions' => 1,
        'is_active' => true,
    ]);

    $this->bankMilikku = QuestionBank::create([
        'code' => 'AKS-MILIKKU-01',
        'name' => 'Bank milik guru ini',
        'teacher_id' => $this->teacherPemilik->id,
        'options_count' => 5,
        'total_questions' => 1,
        'is_active' => true,
    ]);

    $this->bankTanpaPemilik = QuestionBank::create([
        'code' => 'AKS-ORPHAN-01',
        'name' => 'Bank tanpa teacher_id',
        'options_count' => 5,
        'total_questions' => 0,
        'is_active' => true,
    ]);

    $this->soalAsing = Question::create([
        'question_bank_id' => $this->bankAsing->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => '<p>RAHASIA-GURU-LAIN</p>',
        'options' => ['A' => 'Jakarta', 'B' => 'Bandung'],
        'answer_key' => 'A',
    ]);

    $this->soalMilikku = Question::create([
        'question_bank_id' => $this->bankMilikku->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => '<p>Soal sendiri</p>',
        'options' => ['A' => 'Sidoarjo', 'B' => 'Gresik'],
        'answer_key' => 'A',
    ]);

    // Kartu soal milik guruPemilik: jalur addItem/updateItem bisa menaut bank & butir.
    $this->kartu = Kartusoal::create([
        'judul' => 'Kisi Akses Bank',
        'created_by' => $this->guruPemilik->id,
        'updated_by' => $this->guruPemilik->id,
        'status' => 'draft',
    ]);
});

/**
 * Jalur yang berbasis id bank + daftar payload yang dibutuhkan tiap jalur.
 *
 * @return array<string, array{0: string, 1: string, 2: array}>
 */
function jalurBankSoal(QuestionBank $bank, Question $soal): array
{
    return [
        'show' => ['getJson', route('cbt.question_banks.show', $bank->id), []],
        'detail html' => ['getJson', route('cbt.question_banks.detail', $bank->id), []],
        'detail json' => ['getJson', route('cbt.question_banks.detail_json', $bank->id), []],
        'soal per nomor' => ['getJson', route('cbt.question_banks.soal_by_number', $bank->id), []],
        'ekspor backup' => ['getJson', route('cbt.question_banks.export_backup', $bank->id), []],
        'validasi bloom' => ['getJson', route('cbt.question_banks.validate_bloom', $bank->id), []],
        'cek sinkron kartu' => ['getJson', route('cbt.question_banks.check_sync', $bank->id), []],
        'get-detail POST' => ['postJson', route('cbt.question_banks.get_detail'), ['id_bank' => $bank->id]],
        'sinkron kartu' => ['postJson', route('cbt.question_banks.sync_kartu'), ['id_bank' => $bank->id]],
        'simpan butir ajax' => ['postJson', route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 2,
            'jenis' => 1,
            'soal' => '<p>Suntikan</p>',
        ]],
        'simpan butir API' => ['postJson', route('cbt.question_banks.questions.store'), [
            'question_bank_id' => $bank->id,
            'question_type' => 'pg',
            'number' => 9,
            'content' => '<p>Suntikan</p>',
            'answer_key' => 'A',
        ]],
        'simpan hasil AI' => ['postJson', route('cbt.question_banks.save_ai_generated'), [
            'bank_id' => $bank->id,
            'tipe_soal' => 1,
            'generated' => [['soal' => '<p>Suntikan</p>', 'opsi_a' => 'A', 'jawaban' => 'A']],
        ]],
        'generate AI' => ['postJson', route('cbt.question_banks.generate_ai'), [
            'bank_id' => $bank->id,
            'topic' => 'topik asing',
        ]],
        'generate serupa' => ['postJson', route('cbt.question_banks.generate_similar_ai'), [
            'id_soal' => $soal->id,
        ]],
        'urutkan butir' => ['postJson', route('cbt.question_banks.reorder_questions'), [
            'bank_id' => $bank->id,
            'question_ids' => [$soal->id, $soal->id + 1],
        ]],
        'hapus massal' => ['postJson', route('cbt.question_banks.bulk_delete'), [
            'ids' => [$bank->id],
        ]],
        'cek duplikasi' => ['postJson', route('cbt.question_banks.check_duplicate'), [
            'bank_id' => $bank->id,
            'content' => '<p>RAHASIA-GURU-LAIN</p>',
        ]],
        'ubah bank' => ['putJson', route('cbt.question_banks.update', $bank->id), [
            'code' => 'AKS-SUNTIK-'.$bank->id,
            'name' => 'Nama suntikan',
        ]],
        'hapus bank' => ['deleteJson', route('cbt.question_banks.destroy', $bank->id), []],
        'salin bank' => ['postJson', route('cbt.question_banks.copy', $bank->id), []],
        'hapus butir' => ['deleteJson', route('cbt.question_banks.questions.destroy', $soal->id), []],
    ];
}

test('guru ditolak di setiap jalur baca dan tulis bank guru lain', function () {
    $ditolak = [];

    foreach (jalurBankSoal($this->bankAsing, $this->soalAsing) as $nama => [$metode, $url, $body]) {
        $respons = $this->actingAs($this->guruPemilik)->{$metode}($url, $body);

        if ($respons->status() !== 403) {
            $ditolak[] = "{$nama} => {$respons->status()}";
        }
    }

    expect($ditolak)->toBe([], 'Jalur bank soal yang masih lolos dari gerbang kepemilikan: '.implode('; ', $ditolak));
});

test('guru tetap bebas memakai seluruh jalur bank miliknya sendiri', function () {
    $gagal = [];

    foreach (jalurBankSoal($this->bankMilikku, $this->soalMilikku) as $nama => [$metode, $url, $body]) {
        $respons = $this->actingAs($this->guruPemilik)->{$metode}($url, $body);

        // Jalur milik sendiri tidak boleh 403; penolakan lain (validasi, kuota, bank
        // terkunci jadwal) bukan urusan guard ini.
        if ($respons->status() === 403) {
            $gagal[] = "{$nama} => {$respons->status()} ".$respons->getContent();
        }
    }

    expect($gagal)->toBe([], 'Gerbang kepemilikan ikut menolak bank milik sendiri: '.implode('; ', $gagal));
});

test('halaman html bank memberi tahu penolakan tanpa membuka isinya', function () {
    $this->actingAs($this->guruPemilik)
        ->get(route('cbt.question_banks.edit', $this->bankAsing->id))
        ->assertRedirect(route('cbt.admin.bank_soal'))
        ->assertSessionHas('error');

    $this->actingAs($this->guruPemilik)
        ->get(route('cbt.question_banks.editor', $this->bankAsing->id))
        ->assertRedirect(route('cbt.admin.bank_soal'));

    $this->actingAs($this->guruPemilik)
        ->get(route('cbt.question_banks.questions.import', $this->bankAsing->id))
        ->assertRedirect();
});

test('admin dan panitia menembus semua bank lintas pemilik', function () {
    foreach ([$this->admin, $this->panitia] as $petugas) {
        $this->actingAs($petugas)
            ->getJson(route('cbt.question_banks.show', $this->bankAsing->id))
            ->assertOk()
            ->assertJsonPath('data.code', 'AKS-ASING-01');

        $this->actingAs($petugas)
            ->getJson(route('cbt.question_banks.detail_json', $this->bankAsing->id))
            ->assertOk();
    }
});

test('daftar bank JSON hanya berisi bank milik guru yang login', function () {
    $kodes = function (User $user): array {
        $this->actingAs($user);

        return collect($this->getJson(route('cbt.question_banks.index'))->json('data.data'))
            ->pluck('code')
            ->all();
    };

    $terurut = fn (User $user): array => collect($kodes($user))->sort()->values()->all();

    expect($kodes($this->guruPemilik))->toBe(['AKS-MILIKKU-01'])
        ->and($kodes($this->guruLain))->toBe(['AKS-ASING-01'])
        ->and($terurut($this->admin))->toBe([
            'AKS-ASING-01', 'AKS-MILIKKU-01', 'AKS-ORPHAN-01',
        ]);
});

test('halaman bank soal admin tidak lagi menampilkan bank guru lain', function () {
    $this->actingAs($this->guruPemilik)
        ->get(route('cbt.admin.bank_soal'))
        ->assertOk()
        ->assertSee('AKS-MILIKKU-01')
        ->assertDontSee('AKS-ASING-01', false)
        ->assertDontSee('AKS-ORPHAN-01', false);

    $this->actingAs($this->admin)
        ->get(route('cbt.admin.bank_soal'))
        ->assertOk()
        ->assertSee('AKS-ASING-01')
        ->assertSee('AKS-ORPHAN-01');
});

test('filter guru pada halaman bank tidak bisa dipakai membaca bank guru lain', function () {
    $this->actingAs($this->guruPemilik)
        ->get(route('cbt.admin.bank_soal', ['guru' => $this->teacherAsing->id]))
        ->assertOk()
        ->assertDontSee('AKS-ASING-01', false);
});

test('guru yang membuat bank dipaksa memakai teacher_id miliknya sendiri', function () {
    $respons = $this->actingAs($this->guruPemilik)->postJson(route('cbt.question_banks.store'), [
        'code' => 'AKS-BARU-01',
        'name' => 'Bank baru guru',
        'teacher_id' => $this->teacherAsing->id,
    ]);

    $respons->assertStatus(201)
        ->assertJsonPath('data.code', 'AKS-BARU-01');

    expect(QuestionBank::where('code', 'AKS-BARU-01')->value('teacher_id'))
        ->toBe($this->teacherPemilik->id);
});

test('guru tanpa baris master tidak bisa membuat bank yang tidak terlihat siapa pun', function () {
    $guruTanpaMaster = User::create([
        'name' => 'Guru Belum Tertaut',
        'username' => 'gru_kosong',
        'email' => 'gru_kosong@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $respons = $this->actingAs($guruTanpaMaster)->postJson(route('cbt.question_banks.store'), [
        'code' => 'AKS-TANPA-MASTER',
        'name' => 'Bank yatim',
    ]);

    $respons->assertStatus(422);
    expect($respons->getContent())->toContain('belum terhubung');

    expect(QuestionBank::where('code', 'AKS-TANPA-MASTER')->exists())->toBeFalse();
});

test('guru tidak bisa memindahkan kepemilikan bank lewat jalur update', function () {
    $this->actingAs($this->guruPemilik)
        ->putJson(route('cbt.question_banks.update', $this->bankMilikku->id), [
            'code' => $this->bankMilikku->code,
            'name' => 'Nama diperbarui',
            'teacher_id' => $this->teacherAsing->id,
        ])
        ->assertOk();

    expect($this->bankMilikku->fresh()->teacher_id)->toBe($this->teacherPemilik->id)
        ->and($this->bankMilikku->fresh()->name)->toBe('Nama diperbarui');
});

test('hapus massal membatalkan seluruh pilihan bila satu bank milik guru lain', function () {
    $this->actingAs($this->guruPemilik)
        ->postJson(route('cbt.question_banks.bulk_delete'), [
            'ids' => [$this->bankMilikku->id, $this->bankAsing->id],
        ])
        ->assertStatus(403);

    expect(QuestionBank::whereKey([$this->bankMilikku->id, $this->bankAsing->id])->count())->toBe(2);
});

test('urutkan butir menolak permintaan yang menyisipkan butir bank lain', function () {
    // Kontrak baru: klien mengirim id saja dan bank-nya eksplisit, jadi penyisipan id
    // asing tertangkap sebagai "bukan milik bank ini" (422) alih-alih lolos ditata ulang.
    $this->actingAs($this->guruPemilik)
        ->postJson(route('cbt.question_banks.reorder_questions'), [
            'bank_id' => $this->bankMilikku->id,
            'question_ids' => [$this->soalMilikku->id, $this->soalAsing->id],
        ])
        ->assertStatus(422)
        ->assertJson(['success' => false, 'message' => 'Ada butir soal yang bukan milik bank soal ini.']);

    // Tidak satu pun nomor berubah: penolakan terjadi sebelum transaksi.
    expect($this->soalMilikku->fresh()->number)->toBe(1)
        ->and($this->soalAsing->fresh()->number)->toBe(1);

    // Bank guru lain tetap tidak boleh ditata ulang sama sekali.
    $this->actingAs($this->guruPemilik)
        ->postJson(route('cbt.question_banks.reorder_questions'), [
            'bank_id' => $this->bankAsing->id,
            'question_ids' => [$this->soalAsing->id, $this->soalAsing->id + 1],
        ])
        ->assertStatus(403);

    expect($this->soalAsing->fresh()->number)->toBe(1);
});

test('generate soal serupa tidak menjadi saluran baca butir guru lain', function () {
    $this->actingAs($this->guruPemilik)
        ->postJson(route('cbt.question_banks.generate_similar_ai'), ['id_soal' => $this->soalAsing->id])
        ->assertStatus(403)
        ->assertDontSee('RAHASIA-GURU-LAIN', false);
});

test('tamu tidak mendapat akses apa pun ke bank soal', function () {
    // Ditempatkan sebelum actingAs apa pun: actingAs bertahan sampai akhir test.
    $tanpaAkses = [];

    foreach (jalurBankSoal($this->bankAsing, $this->soalAsing) as $nama => [$metode, $url, $body]) {
        $status = $this->{$metode}($url, $body)->status();

        if (! in_array($status, [302, 401], true)) {
            $tanpaAkses[] = "{$nama} => {$status}";
        }
    }

    expect($tanpaAkses)->toBe([], 'Jalur bank soal masih terbuka untuk tamu: '.implode('; ', $tanpaAkses));
});

test('kartu soal menolak bank dan butir milik guru lain sebagai bahan', function () {
    // Taut bank asing di atas butir blueprint yang ditulis sendiri.
    $this->actingAs($this->guruPemilik)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 1,
            'bank_id' => $this->bankAsing->id,
            'butir_soal' => '<p>Butir blueprint sendiri</p>',
        ])
        ->assertStatus(403);

    // Tanpa bank_id pun, id soal guru lain tidak boleh ditarik masuk.
    $this->actingAs($this->guruPemilik)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 1,
            'soal_id' => $this->soalAsing->id,
        ])
        ->assertStatus(403)
        ->assertDontSee('RAHASIA-GURU-LAIN', false);

    expect($this->kartu->items()->count())->toBe(0);
});

test('perbarui item kartu soal tidak menjadi jalur belakang menaut butir asing', function () {
    $item = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'nomor' => 1,
        'butir_soal' => '<p>Blueprint awal</p>',
    ]);

    $this->actingAs($this->guruPemilik)
        ->putJson(route('cbt.kartu_soal.items.update', ['id' => $this->kartu->id, 'itemId' => $item->id]), [
            'bank_id' => $this->bankAsing->id,
            'soal_id' => $this->soalAsing->id,
        ])
        ->assertStatus(403);

    expect($item->fresh()->soal_id)->toBeNull()
        ->and($item->fresh()->bank_id)->toBeNull();
});

test('admin bebas menaut bank mana pun ke kartu soal', function () {
    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 1,
            'soal_id' => $this->soalAsing->id,
        ])
        ->assertStatus(201);
});

test('dashboard kualitas hanya menghitung bank milik guru yang login', function () {
    $respons = $this->actingAs($this->guruPemilik)
        ->getJson(route('cbt.quality.summary'))
        ->assertOk();

    $kodes = collect($respons->json('data.banks'))->pluck('code')->all();

    expect($kodes)->toBe(['AKS-MILIKKU-01'])
        ->and($respons->json('data.total_banks'))->toBe(1);
});

test('deteksi duplikasi tidak mengirim pratinjauan butir guru lain', function () {
    $this->actingAs($this->guruPemilik)
        ->getJson(route('cbt.quality.duplikasi'))
        ->assertOk()
        ->assertDontSee('RAHASIA-GURU-LAIN', false)
        ->assertDontSee('AKS-ASING-01', false);
});

test('rehash fingerprint hanya untuk bank milik guru yang login', function () {
    $this->actingAs($this->guruPemilik)
        ->postJson(route('cbt.quality.rehash_bank', $this->bankAsing->id))
        ->assertStatus(404);

    $this->actingAs($this->guruPemilik)
        ->postJson(route('cbt.quality.rehash_bank', $this->bankMilikku->id))
        ->assertOk();

    $this->actingAs($this->admin)
        ->postJson(route('cbt.quality.rehash_bank', $this->bankAsing->id))
        ->assertOk();
});

test('guru hanya boleh memilih mapel yang diampukan saat membuat bank soal', function () {
    $mapel = Subject::create(['code' => 'BNK-DAMP', 'name' => 'Mapel Diampu Bank']);
    $mapelAsing = Subject::create(['code' => 'BNK-ASG', 'name' => 'Mapel Asing Bank']);

    $this->teacherPemilik->update(['assignments' => [
        'mapel_kelas' => [
            ['id_mapel' => $mapel->id, 'nama_mapel' => $mapel->name, 'kelas' => [], 'kelas_id' => []],
        ],
        'ekstra_kelas' => [],
    ]]);

    $this->actingAs($this->guruPemilik)
        ->postJson(route('cbt.question_banks.store'), [
            'code' => 'BNK-DAMP-01',
            'name' => 'Bank mapel diampu',
            'subject_id' => $mapel->id,
        ])
        ->assertStatus(201);

    $tolak = $this->actingAs($this->guruPemilik)
        ->postJson(route('cbt.question_banks.store'), [
            'code' => 'BNK-ASG-01',
            'name' => 'Bank mapel asing',
            'subject_id' => $mapelAsing->id,
        ]);

    $tolak->assertStatus(422)
        ->assertJsonValidationErrors('subject_id');

    expect(QuestionBank::where('code', 'BNK-ASG-01')->exists())->toBeFalse();
});

test('guru tidak bisa memulihkan bank untuk mapel di luar penugasannya', function () {
    $mapelAsing = Subject::create(['code' => 'RST-ASG', 'name' => 'Mapel Asing Restore']);

    $this->teacherPemilik->update(['assignments' => ['mapel_kelas' => [], 'ekstra_kelas' => []]]);

    $this->actingAs($this->guruPemilik)
        ->postJson(route('cbt.question_banks.restore_backup'), [
            'bank' => [
                'code' => 'RST-ASG-01',
                'name' => 'Bank restore mapel asing',
                'subject_id' => $mapelAsing->id,
            ],
            'questions' => [['content' => 'Soal hasil restore']],
        ])
        ->assertStatus(422);

    expect(QuestionBank::where('code', 'RST-ASG-01')->exists())->toBeFalse();
});
