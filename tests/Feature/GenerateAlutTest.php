<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AiGenerationLog;
use App\Models\CapaianPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\GeminiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['ai.gemini.api_key' => 'test-gemini-key']);
    Cache::clear();

    $this->guru = User::create([
        'name' => 'Guru ALUT',
        'username' => 'gurualut',
        'email' => 'gurualut@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->teacher = Teacher::create([
        'user_id' => $this->guru->id,
        'nip' => '199001010099',
        'name' => 'Guru ALUT',
        'email' => 'guru.alut@sekolah.sch.id',
    ]);
    $this->mapel = Subject::create(['code' => 'IPA', 'name' => 'IPA']);
    $this->teacher->update(['assignments' => [
        'mapel_kelas' => [
            ['id_mapel' => $this->mapel->id, 'nama_mapel' => $this->mapel->name, 'kelas' => [], 'kelas_id' => []],
        ],
        'ekstra_kelas' => [],
    ]]);

    $tahun = AcademicYear::create(['year' => '2026/2027', 'name' => '2026/2027', 'is_active' => true]);
    $semester = AcademicSemester::create([
        'academic_year_id' => $tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $buatTp = function (string $kode, string $tujuan, string $level = 'C3') use ($semester, $tahun) {
        return CapaianPembelajaran::create([
            'teacher_id' => $this->teacher->id,
            'mapel_id' => $this->mapel->id,
            'academic_year_id' => $tahun->id,
            'academic_semester_id' => $semester->id,
            'tingkat' => '10',
            'fase' => 'E',
            'kode' => $kode,
            'deskripsi' => $tujuan,
            'level_kognitif' => $level,
            'elemen_cp' => 'Sistem Organ',
            'is_active' => true,
        ]);
    };

    $this->tp1 = $buatTp('10.1', 'Mengidentifikasi organel sel.', 'C2');
    $this->tp2 = $buatTp('10.2', 'Menganalisis fungsi mitokondria.', 'C4');
    $this->tp3 = $buatTp('10.3', 'Mengevaluasi dampak kerusakan sel.', 'C5');
});

function palsukanGeminiAlut(array $hasil): void
{
    app()->instance(GeminiClient::class, new class($hasil) extends GeminiClient
    {
        public function __construct(private array $hasil) {}

        public function kirimJson(string $apiKey, string $prompt, int $maxOutputTokens = 1024, ?string $systemInstruction = null): array
        {
            $this->lastModel = 'gemini-test';
            $this->lastUsage = ['promptTokenCount' => 10, 'candidatesTokenCount' => 20, 'totalTokenCount' => 30];

            return $this->hasil;
        }
    });
}

test('generate ALUT mengelompokkan TP ke semester dan menormalkan total JP', function () {
    palsukanGeminiAlut([
        'alur' => [
            [
                'semester' => 'Ganjil',
                'total_jp' => 10,
                'items' => [
                    ['kode' => '10.1', 'jp' => 4, 'urutan' => 1, 'alasan' => 'Prasyarat dulu'],
                    ['kode' => '10.2', 'jp' => 6, 'urutan' => 2, 'alasan' => 'Lebih kompleks'],
                ],
            ],
            [
                'semester' => 'Genap',
                'total_jp' => 10,
                'items' => [
                    ['kode' => '10.3', 'jp' => 10, 'urutan' => 1, 'alasan' => 'Sintesis akhir'],
                    ['kode' => '10.9-KARANGAN', 'jp' => 5, 'urutan' => 2, 'alasan' => 'Harus dibuang'],
                ],
            ],
        ],
        'catatan' => 'TP sedikit untuk setahun penuh',
    ]);

    $res = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut'), [
        'tp_ids' => [$this->tp1->id, $this->tp2->id, $this->tp3->id],
        'mapel_id' => $this->mapel->id,
        'jp_total' => 20,
        'catatan' => '',
    ]);

    $res->assertOk()->assertJsonPath('success', true);

    $data = $res->json('data');
    expect($data['total_jp'])->toBe(20);

    // TP karangan (kode tidak ada di input) dibuang.
    $semuaKode = collect($data['alur'])->flatMap->items->pluck('kode')->all();
    expect($semuaKode)->toBe(['10.1', '10.2', '10.3'])
        ->and($data['alur'])->toHaveCount(2)
        ->and($data['catatan'])->toContain('TP sedikit');

    // Tujuan TP dilampirkan untuk pratinjau.
    $item1 = $data['alur'][0]['items'][0];
    expect($item1['tujuan'])->toBe('Mengidentifikasi organel sel.');

    // Tercatat di log audit.
    expect(AiGenerationLog::where('fitur', 'generate_alut')->exists())->toBeTrue();
});

test('generate ALUT menolak TP milik guru lain atau mapel lain', function () {
    $guruLain = User::create([
        'name' => 'Guru Lain', 'username' => 'guralain', 'email' => 'guralain@sekolah.sch.id',
        'password' => bcrypt('secret'), 'role' => 'guru', 'is_active' => true,
    ]);
    $teacherLain = Teacher::create([
        'user_id' => $guruLain->id, 'nip' => '199001010098', 'name' => 'Guru Lain', 'email' => 'guru.lain@sekolah.sch.id',
    ]);
    $tpAsing = CapaianPembelajaran::create([
        'teacher_id' => $teacherLain->id,
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => AcademicYear::query()->value('id'),
        'academic_semester_id' => AcademicSemester::query()->value('id'),
        'tingkat' => '10', 'fase' => 'E', 'kode' => '10.1',
        'deskripsi' => 'TP milik guru lain', 'is_active' => true,
    ]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut'), [
        'tp_ids' => [$this->tp1->id, $tpAsing->id],
        'mapel_id' => $this->mapel->id,
        'jp_total' => 20,
    ])->assertStatus(422)->assertJsonPath('success', false);
});

test('generate ALUT menskala ulang JP bila total AI meleset', function () {
    palsukanGeminiAlut([
        'alur' => [[
            'semester' => 'Ganjil',
            'items' => [
                ['kode' => '10.1', 'jp' => 3, 'urutan' => 1, 'alasan' => 'a'],
                ['kode' => '10.2', 'jp' => 3, 'urutan' => 2, 'alasan' => 'b'],
                ['kode' => '10.3', 'jp' => 3, 'urutan' => 3, 'alasan' => 'c'],
            ],
        ]],
    ]);

    $res = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut'), [
        'tp_ids' => [$this->tp1->id, $this->tp2->id, $this->tp3->id],
        'mapel_id' => $this->mapel->id,
        'jp_total' => 30,
    ]);

    $res->assertOk();
    expect($res->json('data.total_jp'))->toBe(30);
});

test('apply ALUT mengisi urutan JP dan mengalokasikan semester ATP', function () {
    $tahun = AcademicYear::query()->where('is_active', true)->first();
    $genap = AcademicSemester::create([
        'academic_year_id' => $tahun->id,
        'semester' => 'genap',
        'is_active' => false,
    ]);
    $ganjil = AcademicSemester::query()->where('is_active', true)->first();
    $semesterAsal = $this->tp1->academic_semester_id;

    $res = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut_apply'), [
        'mapel_id' => $this->mapel->id,
        'jp_total' => 20,
        'alur' => [
            ['semester' => 'Ganjil', 'items' => [
                ['tp_id' => $this->tp1->id, 'kode' => '10.1', 'jp' => 4, 'urutan' => 1],
                ['tp_id' => $this->tp2->id, 'kode' => '10.2', 'jp' => 6, 'urutan' => 2],
            ]],
            ['semester' => 'Genap', 'items' => [
                ['tp_id' => $this->tp3->id, 'kode' => '10.3', 'jp' => 10, 'urutan' => 1],
            ]],
        ],
    ]);

    $res->assertOk()->assertJsonPath('success', true)->assertJsonPath('data.updated', 3);

    $this->tp1->refresh();
    $this->tp3->refresh();
    // Alokasi ATP disimpan di atp_semester_id; semester asal TP tidak ditimpa.
    expect($this->tp1->atp_semester_id)->toBe($ganjil->id)
        ->and($this->tp1->academic_semester_id)->toBe($semesterAsal)
        ->and($this->tp1->urutan)->toBe(1)
        ->and($this->tp1->jp)->toBe(4)
        ->and($this->tp3->atp_semester_id)->toBe($genap->id)
        ->and($this->tp3->academic_semester_id)->toBe($semesterAsal)
        ->and($this->tp3->jp)->toBe(10);
});

test('apply ALUT menolak TP di luar wewenang guru', function () {
    $res = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut_apply'), [
        'mapel_id' => $this->mapel->id,
        'jp_total' => 2,
        'alur' => [['semester' => 'Ganjil', 'items' => [
            ['tp_id' => 999999, 'kode' => 'X.1', 'jp' => 2, 'urutan' => 1],
        ]]],
    ]);

    $res->assertOk()->assertJsonPath('data.updated', 0)
        ->assertJsonPath('data.dilewati', fn ($v) => count($v) === 1);
});

test('ekspor ALUT menampilkan TP teralokasi per semester', function () {
    $this->tp1->update(['urutan' => 1, 'jp' => 4]);
    $this->tp2->update(['urutan' => 2, 'jp' => 6]);
    $this->tp3->update(['urutan' => 1, 'jp' => 10]);

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.tujuan.alut_export'))
        ->assertOk()
        ->assertSee('ATP / SEBARAN MATERI')
        ->assertSee('Mengidentifikasi organel sel.')
        ->assertSee('Total JP');
});

test('ekspor ALUT 404 bila belum ada TP teralokasi', function () {
    $this->actingAs($this->guru)
        ->get(route('cbt.guru.tujuan.alut_export'))
        ->assertNotFound();
});

test('TP hasil batch berstatus draf, ditolak ALUT, lalu bisa disetujui', function () {
    // Simpan TP baru lewat batch dengan status draft (jalur simpan hasil AI).
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.batch'), [
        'data' => [[
            'mapel_id' => $this->mapel->id,
            'tingkat' => 10,
            'fase' => 'E',
            'deskripsi' => 'Menyusun hipotesis sederhana tentang osmosis.',
            'status' => 'draft',
        ]],
    ])->assertOk();

    $draft = CapaianPembelajaran::where('deskripsi', 'like', '%hipotesis%')->first();
    expect($draft)->not->toBeNull()->and($draft->status)->toBe('draft');

    // ALUT menolak campuran TP draf.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut'), [
        'tp_ids' => [$this->tp1->id, $draft->id],
        'mapel_id' => $this->mapel->id,
        'jp_total' => 20,
    ])->assertStatus(422)->assertJsonPath('success', false);

    // Setujui → status approved. Guru bukan reviewer, admin/panitia yang menyetujui.
    $this->actingAs($this->guru)
        ->postJson(route('cbt.guru.tujuan.approve', $draft->id))
        ->assertStatus(403);

    $admin = User::create([
        'name' => 'Admin ALUT', 'username' => 'adminalut', 'email' => 'adminalut@sekolah.sch.id',
        'password' => bcrypt('secret'), 'role' => 'admin', 'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->postJson(route('cbt.guru.tujuan.approve', $draft->id), ['id_guru' => $this->teacher->id])
        ->assertOk();
    expect($draft->fresh()->status)->toBe('approved');
});

test('ekspor tidak memuat TP berstatus draf', function () {
    $this->tp1->update(['status' => 'draft']);
    $this->tp2->update(['status' => 'approved']);

    $this->actingAs($this->guru)
        ->get(route('cbt.guru.tujuan.export', ['format' => 'pdf']))
        ->assertOk()
        ->assertDontSee('Mengidentifikasi organel sel.')
        ->assertSee('Menganalisis fungsi mitokondria.');
});

test('generate ALUT menolak TP nonaktif', function () {
    $this->tp1->update(['is_active' => false]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut'), [
        'tp_ids' => [$this->tp1->id, $this->tp2->id],
        'mapel_id' => $this->mapel->id,
        'jp_total' => 20,
    ])->assertStatus(422)->assertJsonPath('success', false);
});

test('ekspor ALUT tidak memuat TP nonaktif', function () {
    $this->tp1->update(['urutan' => 1, 'jp' => 4, 'is_active' => false]);
    $this->tp2->update(['urutan' => 2, 'jp' => 6]);

    $this->actingAs($this->guru)->get(route('cbt.guru.tujuan.alut_export'))
        ->assertOk()
        ->assertDontSee('Mengidentifikasi organel sel.')
        ->assertSee('Menganalisis fungsi mitokondria.');
});

test('apply ALUT menolak TP yang muncul ganda', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut_apply'), [
        'mapel_id' => $this->mapel->id,
        'jp_total' => 5,
        'alur' => [['semester' => 'Ganjil', 'items' => [
            ['tp_id' => $this->tp1->id, 'jp' => 2, 'urutan' => 1],
            ['tp_id' => $this->tp1->id, 'jp' => 3, 'urutan' => 2],
        ]]],
    ])->assertStatus(422)->assertJsonPath('success', false);
});

test('apply ALUT menolak total JP yang tidak sama dengan yang disetujui', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut_apply'), [
        'mapel_id' => $this->mapel->id,
        'jp_total' => 10,
        'alur' => [['semester' => 'Ganjil', 'items' => [
            ['tp_id' => $this->tp1->id, 'jp' => 2, 'urutan' => 1],
            ['tp_id' => $this->tp2->id, 'jp' => 3, 'urutan' => 2],
        ]]],
    ])->assertStatus(422)->assertJsonPath('success', false);
});

test('apply ALUT mengganti alokasi lama dan menerima JP di atas dua puluh', function () {
    $this->tp1->update(['urutan' => 1, 'jp' => 4]);
    $this->tp3->update(['urutan' => 2, 'jp' => 6]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut_apply'), [
        'mapel_id' => $this->mapel->id,
        'jp_total' => 30,
        'allow_partial' => true,
        'alur' => [['semester' => 'Ganjil', 'items' => [
            ['tp_id' => $this->tp2->id, 'jp' => 30, 'urutan' => 1],
        ]]],
    ])->assertOk()
        ->assertJsonPath('data.updated', 1)
        ->assertJsonPath('data.dibersihkan', 2);

    expect($this->tp1->fresh()->urutan)->toBeNull()
        ->and($this->tp1->fresh()->jp)->toBeNull()
        ->and($this->tp3->fresh()->urutan)->toBeNull()
        ->and($this->tp2->fresh()->jp)->toBe(30);
});

test('apply ALUT melaporkan TP yang semester tujuannya tidak ditemukan', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut_apply'), [
        'mapel_id' => $this->mapel->id,
        'jp_total' => 2,
        'allow_partial' => true,
        'alur' => [['semester' => 'Genap', 'items' => [
            ['tp_id' => $this->tp1->id, 'jp' => 2, 'urutan' => 1],
        ]]],
    ])->assertOk()
        ->assertJsonPath('data.semester_dilewati', ['10.1']);

    expect((int) $this->tp1->fresh()->atp_semester_id)->toBe(0)
        ->and($this->tp1->fresh()->jp)->toBe(2);
});

test('generate ALUT menolak TP dari fase berbeda', function () {
    $tpFaseF = CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => AcademicYear::query()->value('id'),
        'academic_semester_id' => AcademicSemester::query()->value('id'),
        'tingkat' => '11',
        'fase' => 'F',
        'kode' => '11.1',
        'deskripsi' => 'Menganalisis sistem gerak manusia.',
        'status' => 'approved',
        'is_active' => true,
    ]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut'), [
        'tp_ids' => [$this->tp1->id, $tpFaseF->id],
        'mapel_id' => $this->mapel->id,
        'jp_total' => 20,
    ])->assertStatus(422)->assertJsonPath('success', false);
});

test('generate ALUT melaporkan TP fase yang belum dipilih', function () {
    palsukanGeminiAlut([
        'alur' => [[
            'semester' => 'Ganjil',
            'items' => [
                ['kode' => '10.1', 'jp' => 5, 'urutan' => 1],
                ['kode' => '10.2', 'jp' => 5, 'urutan' => 2],
            ],
        ]],
    ]);

    $res = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut'), [
        'tp_ids' => [$this->tp1->id, $this->tp2->id],
        'mapel_id' => $this->mapel->id,
        'jp_total' => 10,
    ])->assertOk();

    $cakupan = $res->json('data.cakupan_fase');

    expect($cakupan['fase'])->toBe('E')
        ->and($cakupan['total'])->toBe(3)
        ->and($cakupan['terpilih'])->toBe(2)
        ->and(array_column($cakupan['belum'], 'kode'))->toBe(['10.3']);
});

test('apply ALUT menolak ATP parsial tanpa allow_partial', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut_apply'), [
        'mapel_id' => $this->mapel->id,
        'jp_total' => 4,
        'alur' => [['semester' => 'Ganjil', 'items' => [
            ['tp_id' => $this->tp2->id, 'jp' => 4, 'urutan' => 1],
        ]]],
    ])->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('data.fase', 'E')
        ->assertJsonPath('data.tp_belum_masuk', ['10.1', '10.3']);
});

test('apply ALUT mencatat versi ATP dan riwayatnya dapat dibaca', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut_apply'), [
        'mapel_id' => $this->mapel->id,
        'jp_total' => 9,
        'alur' => [['semester' => 'Ganjil', 'items' => [
            ['tp_id' => $this->tp1->id, 'jp' => 2, 'urutan' => 1],
            ['tp_id' => $this->tp2->id, 'jp' => 3, 'urutan' => 2],
            ['tp_id' => $this->tp3->id, 'jp' => 4, 'urutan' => 3],
        ]]],
    ])->assertOk();

    $versi = App\Models\AtpVersi::where('teacher_id', $this->teacher->id)->firstOrFail();

    expect((int) $versi->total_jp)->toBe(9)
        ->and($versi->fase)->toBe('E')
        ->and($versi->alur[0]['semester'])->toBe('Ganjil');

    $this->actingAs($this->guru)
        ->getJson(route('cbt.guru.tujuan.atp_riwayat', ['mapel_id' => $this->mapel->id]))
        ->assertOk()
        ->assertJsonPath('data.0.id', $versi->id)
        ->assertJsonPath('data.0.total_jp', 9);
});

test('versi ATP lama dapat diterapkan ulang dan versi aktif diarsipkan', function () {
    $terapkan = function (array $jp) {
        $items = [];
        foreach ([$this->tp1, $this->tp2, $this->tp3] as $i => $tp) {
            $items[] = ['tp_id' => $tp->id, 'jp' => $jp[$i], 'urutan' => $i + 1];
        }

        $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut_apply'), [
            'mapel_id' => $this->mapel->id,
            'jp_total' => array_sum($jp),
            'alur' => [['semester' => 'Ganjil', 'items' => $items]],
        ])->assertOk();
    };

    $terapkan([2, 3, 4]);
    $versi1 = App\Models\AtpVersi::latest('id')->firstOrFail();

    $terapkan([5, 5, 5]);
    $versi2 = App\Models\AtpVersi::whereKeyNot($versi1->id)->latest('id')->firstOrFail();

    // Terapkan ulang versi lama: versi sumber dipromosikan applied lagi,
    // versi yang sebelumnya aktif menjadi arsip — identitas versi terjaga.
    $this->actingAs($this->guru)
        ->postJson(route('cbt.guru.tujuan.atp_terapkan_versi', ['versi' => $versi1->id]))
        ->assertOk()
        ->assertJsonPath('data.updated', 3);

    expect($versi1->fresh()->status)->toBe('applied')
        ->and($versi2->fresh()->status)->toBe('arsip')
        ->and(App\Models\AtpVersi::where('status', 'applied')->count())->toBe(1);

    expect($this->tp1->fresh()->jp)->toBe(2)
        ->and($this->tp2->fresh()->jp)->toBe(3)
        ->and($this->tp3->fresh()->jp)->toBe(4);
});

test('apply ALUT mode draft menyimpan versi tanpa mengubah TP lalu bisa diterapkan', function () {
    $res = $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut_apply'), [
        'mapel_id' => $this->mapel->id,
        'jp_total' => 9,
        'mode' => 'draft',
        'alur' => [['semester' => 'Ganjil', 'items' => [
            ['tp_id' => $this->tp1->id, 'jp' => 2, 'urutan' => 1],
            ['tp_id' => $this->tp2->id, 'jp' => 3, 'urutan' => 2],
            ['tp_id' => $this->tp3->id, 'jp' => 4, 'urutan' => 3],
        ]]],
    ])->assertOk()->assertJsonPath('data.mode', 'draft');

    $versi = App\Models\AtpVersi::latest('id')->firstOrFail();

    expect($versi->status)->toBe('draft')
        ->and($this->tp1->fresh()->urutan)->toBeNull()
        ->and($this->tp1->fresh()->jp)->toBeNull()
        ->and($this->tp1->fresh()->atp_semester_id)->toBeNull();

    // Draft tidak menyingkirkan versi applied yang sudah ada.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.alut_apply'), [
        'mapel_id' => $this->mapel->id,
        'jp_total' => 6,
        'alur' => [['semester' => 'Ganjil', 'items' => [
            ['tp_id' => $this->tp1->id, 'jp' => 2, 'urutan' => 1],
            ['tp_id' => $this->tp2->id, 'jp' => 4, 'urutan' => 2],
        ]]],
        'allow_partial' => true,
    ])->assertOk();

    expect($versi->fresh()->status)->toBe('draft')
        ->and(App\Models\AtpVersi::where('status', 'applied')->count())->toBe(1);

    // Draft diterapkan lewat riwayat: versi itu sendiri menjadi applied,
    // versi applied sebelumnya diarsipkan.
    $versiApplied = App\Models\AtpVersi::where('status', 'applied')->latest('id')->firstOrFail();

    $this->actingAs($this->guru)
        ->postJson(route('cbt.guru.tujuan.atp_terapkan_versi', ['versi' => $versi->id]))
        ->assertOk();

    expect($versi->fresh()->status)->toBe('applied')
        ->and($versiApplied->fresh()->status)->toBe('arsip')
        ->and(App\Models\AtpVersi::where('status', 'applied')->count())->toBe(1)
        ->and($this->tp3->fresh()->jp)->toBe(4);
});
