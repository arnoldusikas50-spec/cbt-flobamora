<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\ExamType;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\KartusoalValidasiService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Integrasi',
        'username' => 'admininteg',
        'email' => 'admininteg@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guru = User::create([
        'name' => 'Guru Integrasi',
        'username' => 'guruinteg',
        'email' => 'guruinteg@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->teacher = Teacher::create([
        'user_id' => $this->guru->id,
        'nip' => '199001010020',
        'name' => 'Guru Integrasi',
        'email' => 'guruinteg@sekolah.sch.id',
    ]);

    $this->guruLain = User::create([
        'name' => 'Guru Lain Integrasi',
        'username' => 'guruinteg2',
        'email' => 'guruinteg2@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->teacherLain = Teacher::create([
        'user_id' => $this->guruLain->id,
        'nip' => '199001010021',
        'name' => 'Guru Lain Integrasi',
        'email' => 'guruinteg2@sekolah.sch.id',
    ]);

    $this->mapel = Subject::create(['code' => 'MTK-INTEG', 'name' => 'Matematika']);
    $this->mapelLain = Subject::create(['code' => 'FIS-INTEG', 'name' => 'Fisika']);

    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
    $this->tahunDepan = AcademicYear::create(['year' => 2027, 'name' => '2027/2028', 'is_active' => false]);
    $this->semesterDepan = AcademicSemester::create([
        'academic_year_id' => $this->tahunDepan->id,
        'semester' => 'Genap',
        'is_active' => false,
    ]);
    $this->jenisUjian = ExamType::create(['code' => 'UTS-INTEG', 'name' => 'UTS', 'is_active' => true]);

    // TP aktif pada mapel + periode kartu (master sekolah: teacher_id null).
    $this->tp = CapaianPembelajaran::create([
        'kode' => 'TP-INTEG-1',
        'deskripsi' => 'Menyelesaikan operasi bilangan bulat',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);

    $this->kartu = Kartusoal::create([
        'judul' => 'Kisi Integrasi TP',
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'exam_type_id' => $this->jenisUjian->id,
        'level' => '10',
        'created_by' => $this->guru->id,
        'updated_by' => $this->guru->id,
        'status' => 'draft',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-INTEG-01',
        'name' => 'Bank Integrasi',
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'exam_type_id' => $this->jenisUjian->id,
        'level' => '10',
        'is_active' => true,
    ]);
});

function integSoal(QuestionBank $bank, string $jenis = 'pg', ?int $tujuanId = null): Question
{
    return Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => $jenis,
        'number' => 1,
        'content' => 'Butir '.$jenis.' integrasi',
        'options' => $jenis === 'pg' ? ['A' => '1', 'B' => '2'] : [],
        'answer_key' => $jenis === 'pg' ? ['A'] : ['kunci'],
        'weight' => 1.0,
        'tujuan_pembelajaran_id' => $tujuanId,
    ]);
}

/* ------------------------------------------------------------------
 | Gerbang TP pada jalur tulis butir kartu soal
 ------------------------------------------------------------------ */

test('butir kartu menolak TP dari mapel lain', function () {
    $tpLintasMapel = CapaianPembelajaran::create([
        'kode' => 'TP-FIS-LAIN',
        'deskripsi' => 'Tujuan mapel fisika',
        'mapel_id' => $this->mapelLain->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 1,
            'question_type' => 'pg',
            'butir_soal' => 'Hitung 3 + 4.',
            'tujuan_pembelajaran_id' => $tpLintasMapel->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Tujuan Pembelajaran tidak valid untuk mapel dan periode kartu soal ini.');

    expect(KartusoalItem::where('kartu_soal_id', $this->kartu->id)->count())->toBe(0);
});

test('butir kartu menolak TP dari periode lain dan TP nonaktif', function () {
    $tpPeriodeLain = CapaianPembelajaran::create([
        'kode' => 'TP-PERIODE-LAIN',
        'deskripsi' => 'Tujuan tahun depan',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahunDepan->id,
        'academic_semester_id' => $this->semesterDepan->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 1,
            'question_type' => 'pg',
            'butir_soal' => 'Hitung 3 + 4.',
            'tujuan_pembelajaran_id' => $tpPeriodeLain->id,
        ])
        ->assertStatus(422);

    $tpNonaktif = CapaianPembelajaran::create([
        'kode' => 'TP-NONAKTIF',
        'deskripsi' => 'Tujuan sudah berhenti',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => false,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 1,
            'question_type' => 'pg',
            'butir_soal' => 'Hitung 3 + 4.',
            'tujuan_pembelajaran_id' => $tpNonaktif->id,
        ])
        ->assertStatus(422);

    expect(KartusoalItem::where('kartu_soal_id', $this->kartu->id)->count())->toBe(0);
});

test('guru menolak TP buatan guru lain tetapi menerima master cp sekolah', function () {
    $tpGuruLain = CapaianPembelajaran::create([
        'kode' => 'TP-GURU-LAIN',
        'deskripsi' => 'Tujuan punya guru lain',
        'mapel_id' => $this->mapel->id,
        'teacher_id' => $this->teacherLain->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 1,
            'question_type' => 'pg',
            'butir_soal' => 'Hitung 3 + 4.',
            'tujuan_pembelajaran_id' => $tpGuruLain->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Tujuan Pembelajaran bukan milik guru pemilik kartu, bukan master CP sekolah, atau tingkatnya tidak cocok dengan kartu.');

    // Admin juga terikat: TP ini tidak masuk penyebut cakupan kartu (milik guru lain),
    // jadi menuliskannya ke butir akan membuat pembilang melebihi penyebut.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 1,
            'question_type' => 'pg',
            'butir_soal' => 'Hitung 3 + 4.',
            'tujuan_pembelajaran_id' => $tpGuruLain->id,
        ])
        ->assertStatus(422);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 2,
            'question_type' => 'pg',
            'butir_soal' => 'Hitung 5 - 2.',
            'tujuan_pembelajaran_id' => $this->tp->id,
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.tujuan_pembelajaran_id', $this->tp->id);
});

test('tp butir harus sama dengan tp soal bank yang ditaut', function () {
    $tpKartuTetap = CapaianPembelajaran::create([
        'kode' => 'TP-INTEG-2',
        'deskripsi' => 'Tujuan sah lain pada periode kartu',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);
    $soal = integSoal($this->bank, 'pg', $this->tp->id);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 1,
            'bank_id' => $this->bank->id,
            'soal_id' => $soal->id,
            'tujuan_pembelajaran_id' => $tpKartuTetap->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Tujuan Pembelajaran butir berbeda dari tujuan pada soal bank yang ditaut. Pilih tujuan yang sama.');

    expect(KartusoalItem::where('kartu_soal_id', $this->kartu->id)->count())->toBe(0);
});

test('butir tanpa tp warisi tujuan soal bank yang ditaut', function () {
    $soal = integSoal($this->bank, 'esai', $this->tp->id);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 1,
            'soal_id' => $soal->id,
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.tujuan_pembelajaran_id', $this->tp->id);

    $item = KartusoalItem::where('kartu_soal_id', $this->kartu->id)->firstOrFail();

    expect((int) $item->tujuan_pembelajaran_id)->toBe((int) $this->tp->id)
        ->and((int) $item->asQuestion()->tujuan_pembelajaran_id)->toBe((int) $this->tp->id);
});

test('ubah butir menolak tp lintas mapel lalu mewarisi tp soal saat menaut ulang', function () {
    $item = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Butir blueprint',
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);
    $tpLintasMapel = CapaianPembelajaran::create([
        'kode' => 'TP-FIS-LAIN-2',
        'deskripsi' => 'Tujuan mapel lain',
        'mapel_id' => $this->mapelLain->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.items.update', ['id' => $this->kartu->id, 'itemId' => $item->id]), [
            'tujuan_pembelajaran_id' => $tpLintasMapel->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect((int) $item->fresh()->tujuan_pembelajaran_id)->toBe((int) $this->tp->id);

    // Menaut soal yang tujuannya sama tidak boleh mengubah apa pun.
    $soalSenada = integSoal($this->bank, 'pg', $this->tp->id);
    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.items.update', ['id' => $this->kartu->id, 'itemId' => $item->id]), [
            'bank_id' => $this->bank->id,
            'soal_id' => $soalSenada->id,
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.tujuan_pembelajaran_id', $this->tp->id);
});

test('ubah butir menolak tautan soal yang tujuannya beda lalu mengizinkan pengosongan tp', function () {
    $item = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Butir blueprint',
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);
    $soalTpLain = integSoal($this->bank, 'pg', CapaianPembelajaran::create([
        'kode' => 'TP-INTEG-3',
        'deskripsi' => 'Tujuan sah berbeda',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ])->id);

    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.items.update', ['id' => $this->kartu->id, 'itemId' => $item->id]), [
            'soal_id' => $soalTpLain->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Tujuan Pembelajaran butir berbeda dari tujuan pada soal bank yang ditaut. Pilih tujuan yang sama.');

    // Nilai kosong pada field yang dikirim berarti kosongkan, bukan tolak.
    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.items.update', ['id' => $this->kartu->id, 'itemId' => $item->id]), [
            'tujuan_pembelajaran_id' => '',
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.tujuan_pembelajaran_id', null);

    expect($item->fresh()->tujuan_pembelajaran_id)->toBeNull();
});

test('butir pada kartu tanpa mapel tetap boleh menaut soal tanpa tujuan', function () {
    $kartuPolos = Kartusoal::create([
        'judul' => 'Kisi Tanpa Mapel',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);
    $soal = integSoal($this->bank, 'pg', null);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $kartuPolos->id]), [
            'nomor' => 1,
            'soal_id' => $soal->id,
        ])
        ->assertStatus(201);

    // Namun tujuan yang benar-benar dipilih tidak bisa divalidasi tanpa mapel.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $kartuPolos->id]), [
            'nomor' => 2,
            'butir_soal' => 'Butir manual',
            'tujuan_pembelajaran_id' => $this->tp->id,
        ])
        ->assertStatus(422);
});

/* ------------------------------------------------------------------
 | Sisi bank soal
 ------------------------------------------------------------------ */

test('simpan butir bank menolak tp dari periode lain', function () {
    $tpPeriodeLain = CapaianPembelajaran::create([
        'kode' => 'TP-BANK-LAIN-PERIODE',
        'deskripsi' => 'Tujuan tahun depan',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahunDepan->id,
        'academic_semester_id' => $this->semesterDepan->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 1,
            'jenis' => 1,
            'soal' => 'Soal PG dengan TP beda periode',
            'opsi_a' => 'A',
            'opsi_b' => 'B',
            'jawaban' => 'A',
            'tujuan_pembelajaran_id' => $tpPeriodeLain->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('status', false);

    expect(Question::where('question_bank_id', $this->bank->id)->count())->toBe(0);
});

test('editor bank tidak menawarkan tp periode lain atau tp nonaktif', function () {
    integSoal($this->bank, 'pg', $this->tp->id);

    CapaianPembelajaran::create([
        'kode' => 'TP-BANK-PERIODE-LAIN',
        'deskripsi' => 'Jangan ditawarkan',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahunDepan->id,
        'academic_semester_id' => $this->semesterDepan->id,
        'is_active' => true,
    ]);
    CapaianPembelajaran::create([
        'kode' => 'TP-BANK-NONAKTIF',
        'deskripsi' => 'Jangan ditawarkan juga',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => false,
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $this->bank->id, 'no' => 1]))
        ->assertStatus(200)
        ->assertSee('name="tujuan_pembelajaran_id"', false)
        ->assertSee('TP-INTEG-1')
        ->assertDontSee('TP-BANK-PERIODE-LAIN')
        ->assertDontSee('TP-BANK-NONAKTIF');
});

test('mengikat bank ke kartu menuntut tp aktif pada periode kartu', function () {
    $mapelSunyi = Subject::create(['code' => 'BIO-INTEG', 'name' => 'Biologi']);
    // Guru harus mengampu mapel kartu — penugasan ini memisahkan kegagalan
    // "mapel bukan hak guru" dari kegagalan "TP belum aktif" yang sedang diuji.
    $this->teacher->update(['assignments' => [
        'mapel_kelas' => [
            ['id_mapel' => $mapelSunyi->id, 'nama_mapel' => $mapelSunyi->name, 'kelas' => [], 'kelas_id' => []],
        ],
        'ekstra_kelas' => [],
    ]]);
    $tpNonaktif = CapaianPembelajaran::create([
        'kode' => 'TP-BIO-TUTUP',
        'deskripsi' => 'Tujuan biologi yang sudah dinonaktifkan',
        'mapel_id' => $mapelSunyi->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'teacher_id' => $this->teacher->id,
        'is_active' => false,
    ]);

    $kartu = Kartusoal::create([
        'judul' => 'Kisi Biologi',
        'subject_id' => $mapelSunyi->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'created_by' => $this->guru->id,
        'updated_by' => $this->guru->id,
        'status' => 'approved',
    ]);
    KartusoalItem::create([
        'kartu_soal_id' => $kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Butir biologi',
    ]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.store'), [
            'code' => 'BANK-INTEG-TUTUP',
            'name' => 'Bank biologi tanpa TP aktif',
            'kartu_soal_id' => $kartu->id,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['subject_id']);

    $tpNonaktif->update(['is_active' => true]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.store'), [
            'code' => 'BANK-INTEG-HIDUP',
            'name' => 'Bank biologi dengan TP aktif',
            'kartu_soal_id' => $kartu->id,
        ])
        ->assertStatus(201);
});

/* ------------------------------------------------------------------
 | Validasi mutu kisi-kisi (port apiValidasiMateri)
 ------------------------------------------------------------------ */

test('validasi materi menandai materi dominan, cakupan tp rendah, dan item sedikit', function () {
    foreach ([1, 2, 3] as $nomor) {
        KartusoalItem::create([
            'kartu_soal_id' => $this->kartu->id,
            'question_type' => 'pg',
            'nomor' => $nomor,
            'materi' => 'Bilangan Bulat',
            'tujuan_pembelajaran_id' => $this->tp->id,
        ]);
    }
    CapaianPembelajaran::create([
        'kode' => 'TP-INTEG-BANYAK',
        'deskripsi' => 'Tujuan lain pada periode yang sama',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);

    $analisis = KartusoalValidasiService::analisis($this->kartu->fresh());
    $pesan = collect($analisis['warnings'])->pluck('pesan')->implode(' | ');

    expect($analisis['total_soal'])->toBe(3)
        ->and($analisis['tp_tercover'])->toBe(1)
        ->and($analisis['tp_total'])->toBe(2)
        ->and($analisis['pct_tp_cover'])->toBe(50.0)
        ->and($analisis['per_materi'][0])->toBe([
            'materi' => 'Bilangan Bulat',
            'jumlah' => 3,
            'persen' => 100.0,
        ])
        ->and($analisis['valid'])->toBeFalse()
        ->and($pesan)->toContain('mendominasi 100% soal')
        ->and($pesan)->toContain('Hanya 50% Tujuan Pembelajaran tercakup (1 dari 2 TP aktif)')
        ->and($pesan)->toContain('Jumlah item kisi-kisi (3) masih sedikit');
});

test('validasi materi lulus saat distribusi rata dan tp tercakup penuh', function () {
    $tpDua = CapaianPembelajaran::create([
        'kode' => 'TP-INTEG-DUA',
        'deskripsi' => 'Tujuan kedua',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);

    // Sebagian butir diberi level kognitif HOTS (C4-C6) agar lolos ambang minimal 30%.
    $sebaran = [
        ['A', $this->tp->id, 'C4'], ['A', $this->tp->id, 'C4'],
        ['B', $tpDua->id, 'C3'], ['B', $tpDua->id, 'C3'],
        ['C', $this->tp->id, 'C2'],
    ];

    foreach ($sebaran as $i => [$materi, $tujuanId, $level]) {
        KartusoalItem::create([
            'kartu_soal_id' => $this->kartu->id,
            'question_type' => 'pg',
            'nomor' => $i + 1,
            'materi' => 'Materi '.$materi,
            'tujuan_pembelajaran_id' => $tujuanId,
            'level_kognitif' => $level,
        ]);
    }

    $analisis = KartusoalValidasiService::analisis($this->kartu->fresh());

    expect($analisis['pct_tp_cover'])->toBe(100.0)
        ->and(array_column($analisis['per_materi'], 'persen'))->toBe([40.0, 40.0, 20.0])
        ->and($analisis['warnings'])->toBe([])
        ->and($analisis['valid'])->toBeTrue();
});

test('distribusi jenis memakai jenis efektif butir bertaut dan cakupan tidak dihitung dari periode lain', function () {
    $soalEsai = integSoal($this->bank, 'esai', $this->tp->id);
    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'soal_id' => $soalEsai->id,
        'bank_id' => $this->bank->id,
        'nomor' => 1,
        'materi' => 'Sifat Operasi',
    ]);

    // TP periode lain tidak boleh menjadi penyebut cakupan.
    CapaianPembelajaran::create([
        'kode' => 'TP-LAIN-PERIODE',
        'deskripsi' => 'Tidak dihitung',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahunDepan->id,
        'academic_semester_id' => $this->semesterDepan->id,
        'is_active' => true,
    ]);

    $analisis = KartusoalValidasiService::analisis($this->kartu->fresh());

    expect($analisis['per_jenis'])->toBe([['jenis_soal' => 'esai', 'jumlah' => 1]])
        ->and($analisis['tp_total'])->toBe(1)
        ->and($analisis['tp_tercover'])->toBe(1)
        ->and($analisis['pct_tp_cover'])->toBe(100.0);
});

test('workflow check mengekspos cakupan tp dan peringatan', function () {
    $kartu = Kartusoal::create([
        'judul' => 'Kisi Workflow',
        'subject_id' => $this->mapel->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'created_by' => $this->guru->id,
        'updated_by' => $this->guru->id,
        'status' => 'submitted',
    ]);

    $this->actingAs($this->admin)
        ->getJson(route('cbt.kartu_soal.workflow_check', ['id' => $kartu->id]))
        ->assertStatus(200)
        ->assertJsonPath('data.item_count', 0)
        ->assertJsonPath('data.pct_tp_cover', 0)
        ->assertJsonPath('data.tp_total', 1)
        ->assertJsonPath('data.valid', false)
        ->assertJsonPath('data.warnings.0.pesan', 'Belum ada item kisi-kisi untuk divalidasi.')
        ->assertJsonPath('data.can_approve', true)
        ->assertJsonPath('data.can_submit', false);
});

/* ------------------------------------------------------------------
 | Tampilan
 ------------------------------------------------------------------ */

test('detail kartu menyediakan pemilih tp sebatas lingkup kartu dan menampilkan tujuan butir', function () {
    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Hitung 3 + 4.',
        'materi' => 'Bilangan Bulat',
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);
    CapaianPembelajaran::create([
        'kode' => 'TP-FIS-TIDAK-KELUAR',
        'deskripsi' => 'Tujuan mapel lain',
        'mapel_id' => $this->mapelLain->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->guru)
        ->get(route('cbt.kartu_soal.detail', ['id' => $this->kartu->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertSee('name="tujuan_pembelajaran_id"', false)
        ->assertSee('TP-INTEG-1')
        ->assertDontSee('TP-FIS-TIDAK-KELUAR')
        ->assertSee('Cakupan TP 100%');
});

test('detail kartu menandai butir yang tujuannya berbeda dari soal banknya', function () {
    $tpBeda = CapaianPembelajaran::create([
        'kode' => 'TP-INTEG-BEDA',
        'deskripsi' => 'Tujuan sah namun berbeda',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);
    $soal = integSoal($this->bank, 'pg', $tpBeda->id);

    // Baris lama boleh tertinggal dalam keadaan berbeda; yang penting kini terlihat di layar.
    $item = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $soal->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $this->kartu->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertSee('beda dari tujuan soal bank');

    expect((int) $item->tujuan_pembelajaran_id)->toBe((int) $this->tp->id);
});

test('detail kartu memperingatkan kartu yang belum punya mapel', function () {
    $kartuPolos = Kartusoal::create([
        'judul' => 'Kisi Tanpa Mapel',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'draft',
    ]);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $kartuPolos->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertSee('Kartu soal ini belum memiliki mapel');
});

test('guru tidak dapat menyetujui atau membatalkan persetujuan kartu soalnya sendiri', function () {
    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Hitung 3 + 4.',
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);
    $this->kartu->update(['status' => 'submitted', 'submitted_at' => now()]);

    // Penyusun bukan peninjau: persetujuan sendiri ditolak.
    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.approve', ['id' => $this->kartu->id]))
        ->assertStatus(403)
        ->assertJsonPath('success', false);

    expect($this->kartu->fresh()->status)->toBe('submitted');

    // Admin menyetujui, lalu guru tetap tidak boleh membuka kuncinya.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.approve', ['id' => $this->kartu->id]))
        ->assertOk();

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.cancel_approval', ['id' => $this->kartu->id]))
        ->assertStatus(403);

    expect($this->kartu->fresh()->status)->toBe('approved');
});

test('mengosongkan tp butir ditolak bila soal bank yang ditaut masih ber-tp', function () {
    $soal = integSoal($this->bank, 'pg', $this->tp->id);
    $item = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $soal->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);

    $this->actingAs($this->admin)
        ->putJson(route('cbt.kartu_soal.items.update', ['id' => $this->kartu->id, 'itemId' => $item->id]), [
            'tujuan_pembelajaran_id' => '',
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect((int) $item->fresh()->tujuan_pembelajaran_id)->toBe((int) $this->tp->id);
});

test('kartu bermapel tanpa tp approved tidak dapat diajukan', function () {
    $this->tp->update(['status' => 'draft']);
    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Hitung 3 + 4.',
    ]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.submit', ['id' => $this->kartu->id]))
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect($this->kartu->fresh()->status)->toBe('draft');
});

test('master cp lama berstatus kosong tetap dapat diajukan dan disetujui', function () {
    // Data impor CI4 lama dapat membawa status kosong. bolehUntuk() membacanya
    // sebagai approved, jadi penyebut cakupan harus menerima nilai yang sama.
    $this->tp->update(['status' => '']);

    $analisis = KartusoalValidasiService::analisis($this->kartu->fresh());

    expect($analisis['tp_total'])->toBe(1)
        ->and(CapaianPembelajaran::find($this->tp->id)->bolehUntuk($this->mapel->id, $this->tahun->id, $this->semester->id))->toBeTrue();

    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Hitung 3 + 4.',
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.submit', ['id' => $this->kartu->id]))
        ->assertOk();

    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.approve', ['id' => $this->kartu->id]))
        ->assertOk();

    expect($this->kartu->fresh()->status)->toBe('approved');
});

test('master cp lama berstatus null tetap dihitung dan tidak memblokir gerbang', function () {
    // Skema uji menolak NULL, padahal data impor CI4 bisa membawanya. View union
    // harus dilepas sementara: sqlite menolak rename tabel yang masih dirujuk view.
    $sqlView = DB::table('sqlite_master')->where('name', 'v_cakupan_pembelajaran')->value('sql');
    DB::statement('DROP VIEW IF EXISTS v_cakupan_pembelajaran');
    Schema::table('capaian_pembelajaran', function (Blueprint $table) {
        $table->string('status', 10)->nullable()->change();
    });
    DB::statement($sqlView);
    $this->tp->update(['status' => null]);

    $analisis = KartusoalValidasiService::analisis($this->kartu->fresh());

    expect($analisis['tp_total'])->toBe(1)
        ->and(CapaianPembelajaran::find($this->tp->id)->bolehUntuk($this->mapel->id, $this->tahun->id, $this->semester->id))->toBeTrue();

    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Hitung 3 + 4.',
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.submit', ['id' => $this->kartu->id]))
        ->assertOk();

    expect($this->kartu->fresh()->status)->toBe('submitted');
});

test('penyebut cakupan, daftar tp detail, dan generate ai memakai definisi tp yang sama', function () {
    $tpTingkatLain = CapaianPembelajaran::create([
        'kode' => 'TP-TINGKAT-LAIN',
        'deskripsi' => 'Tujuan untuk kelas 11',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'tingkat' => '11',
        'is_active' => true,
    ]);
    $tpGuruLain = CapaianPembelajaran::create([
        'kode' => 'TP-GURU-LAIN',
        'deskripsi' => 'Tujuan buatan guru lain',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'teacher_id' => $this->teacherLain->id,
        'is_active' => true,
    ]);

    // Satu definisi: hanya TP kartu ini (master + milik guru pemilik, tingkat cocok).
    expect(KartusoalValidasiService::tujuanQuery($this->kartu)->pluck('id')->map(fn ($id) => (int) $id)->all())
        ->toBe([(int) $this->tp->id]);

    // Daftar pilihan di halaman detail memakai himpunan yang sama, termasuk untuk admin.
    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $this->kartu->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertSee('TP-INTEG-1')
        ->assertDontSee($tpTingkatLain->kode)
        ->assertDontSee($tpGuruLain->kode);

    // Generate item AI menolak TP di luar himpunan itu, walau pemanggilnya admin.
    foreach ([$tpTingkatLain, $tpGuruLain] as $tpLuar) {
        $this->actingAs($this->admin)
            ->postJson(route('cbt.kartu_soal.generate_items_from_tp', ['id' => $this->kartu->id]), [
                'tp_ids' => [$tpLuar->id],
                'jumlah' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    expect(KartusoalItem::where('kartu_soal_id', $this->kartu->id)->count())->toBe(0);

    // Butir lama yang menunjuk TP di luar daftar tidak dihitung dalam pembilang
    // maupun penyebut; TP tidak sah dilaporkan terpisah dan memicu peringatan.
    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Hitung 3 + 4.',
        'tujuan_pembelajaran_id' => $tpGuruLain->id,
    ]);

    $analisis = KartusoalValidasiService::analisis($this->kartu->fresh());
    $pesan = collect($analisis['warnings'])->pluck('pesan')->implode(' | ');

    expect($analisis['tp_total'])->toBe(1)
        ->and($analisis['tp_tercover'])->toBe(0)
        ->and($analisis['pct_tp_cover'])->toBe(0.0)
        ->and($analisis['tp_tidak_sah'])->toBe(1)
        ->and($pesan)->toContain('tidak sah untuk kartu ini');
});

test('butir kartu menolak TP dengan tingkat berbeda walau pemanggilnya admin', function () {
    $tpTingkatLain = CapaianPembelajaran::create([
        'kode' => 'TP-TINGKAT-11',
        'deskripsi' => 'Tujuan untuk kelas 11',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'tingkat' => '11',
        'is_active' => true,
    ]);

    // Kartu berlevel 10, jadi TP kelas 11 tidak ikut penyebut cakupan dan harus ditolak.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
            'nomor' => 1,
            'question_type' => 'pg',
            'butir_soal' => 'Hitung 3 + 4.',
            'tujuan_pembelajaran_id' => $tpTingkatLain->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(KartusoalItem::where('kartu_soal_id', $this->kartu->id)->count())->toBe(0);
});

test('validate coverage memakai tp efektif yang sama dengan analisis', function () {
    // Butir tidak menyimpan TP sendiri; TP-nya hanya ada di soal bank yang ditaut.
    $soal = integSoal($this->bank, 'pg', $this->tp->id);
    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'bank_id' => $this->bank->id,
        'soal_id' => $soal->id,
        'question_type' => 'pg',
        'nomor' => 1,
    ]);

    $analisis = KartusoalValidasiService::analisis($this->kartu->fresh());

    $res = $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.validate_coverage', ['id' => $this->kartu->id]))
        ->assertStatus(200)
        ->assertJsonPath('data.covered_count', $analisis['tp_tercover'])
        ->assertJsonPath('data.total_tp', $analisis['tp_total'])
        ->assertJsonPath('data.covered.0.kode', 'TP-INTEG-1')
        ->assertJsonPath('data.missing_count', 0);

    expect((float) $res->json('data.coverage_pct'))->toBe((float) $analisis['pct_tp_cover']);
});

test('kode tp yang sama hanya dihitung dan ditawarkan sekali', function () {
    // Master CP dan TP guru memakai kode yang sama dengan deskripsi berbeda.
    $tpGuru = CapaianPembelajaran::create([
        'kode' => 'TP-INTEG-1',
        'deskripsi' => 'Versi guru untuk operasi bilangan bulat',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'teacher_id' => $this->teacher->id,
        'is_active' => true,
    ]);

    // Butir 1 menaut baris master; penyebut memilih baris guru untuk kode yang sama.
    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
    ])->forceFill(['tujuan_pembelajaran_id' => $this->tp->id])->save();

    // Butir 2 menaut TP guru pada kode yang sama: dua butir, satu TP unik.
    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 2,
    ])->forceFill(['tujuan_pembelajaran_id' => $tpGuru->id])->save();

    $semua = KartusoalValidasiService::tujuanUntukKartu($this->kartu);
    expect($semua)->toHaveCount(1)
        ->and((int) $semua->first()->id)->toBe((int) $tpGuru->id);

        $analisis = KartusoalValidasiService::analisis($this->kartu->fresh());

    expect($analisis['tp_total'])->toBe(1)
        ->and($analisis['tp_tercover'])->toBe(1)
        ->and($analisis['pct_tp_cover'])->toBe(100.0);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.validate_coverage', ['id' => $this->kartu->id]))
        ->assertStatus(200)
        ->assertJsonPath('data.total_tp', 1)
        ->assertJsonPath('data.covered_count', 1)
        ->assertJsonPath('data.missing_count', 0);

    // linked_item_count menghitung butir ber-TP, bukan TP unik (tp_tercover).
    $this->actingAs($this->guru)
        ->getJson(route('cbt.kartu_soal.workflow_check', ['id' => $this->kartu->id]))
        ->assertStatus(200)
        ->assertJsonPath('data.linked_item_count', 2)
        ->assertJsonPath('data.tp_tercover', 1)
        ->assertJsonPath('data.tp_total', 1);

    $this->actingAs($this->admin)
        ->get(route('cbt.kartu_soal.detail', ['id' => $this->kartu->id, 'view' => 'html']))
        ->assertStatus(200)
        ->assertViewHas('daftarTujuan', fn ($daftar) => $daftar->count() === 1
            && (int) $daftar->first()->id === (int) $tpGuru->id);
});
