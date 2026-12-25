<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\Kurikulum\CpElemen;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\SebaranMateri;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CpElemenSync;
use App\Services\GeminiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['ai.gemini.api_key' => 'test-gemini-key']);

    School::create([
        'name' => 'SMAN Uji Studio',
        'jenjang' => 'SMA',
        'menit_per_jp' => 45,
        'maks_jp_per_pertemuan' => 5,
    ]);

    $this->tahun = AcademicYear::create(['year' => '2026/2027', 'name' => '2026/2027', 'is_active' => true]);
    $this->ganjil = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'ganjil',
        'is_active' => true,
    ]);

    $this->guruUser = User::create([
        'name' => 'Guru Studio',
        'username' => 'gurustudio',
        'email' => 'gurustudio@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $this->guru = Teacher::create([
        'user_id' => $this->guruUser->id,
        'nip' => '198801012015041001',
        'name' => 'Guru Studio',
        'email' => 'gurustudio@sekolah.sch.id',
    ]);

    $this->mapel = Subject::create(['code' => 'EKO', 'name' => 'Ekonomi', 'short_name' => 'EKO']);
    $this->mapelLain = Subject::create(['code' => 'FIS', 'name' => 'Fisika', 'short_name' => 'FIS']);

    $this->guru->update([
        'assignments' => [
            'mapel_kelas' => [[
                'id_mapel' => $this->mapel->id,
                'nama_mapel' => $this->mapel->name,
                'kelas' => ['10'],
                'kelas_id' => [],
            ]],
            'ekstra_kelas' => [],
        ],
    ]);

    $this->cp = CapaianPembelajaran::create([
        'kode' => 'CP-EKO-E-001',
        'mapel_id' => $this->mapel->id,
        'fase' => 'E',
        'tingkat' => '10',
        'elemen_cp' => 'Pemahaman Konsep',
        'deskripsi' => 'Peserta didik memahami kelangkaan, biaya peluang, dan kegiatan ekonomi.',
        'sumber_regulasi' => 'Keputusan Kepala BSKAP Nomor 046/H/KR/2025',
        'is_active' => true,
    ]);
    (new CpElemenSync)->sinkronkanMaster($this->cp);
});

function mockStudioGemini(callable $handler): object
{
    $mock = new class($handler) extends GeminiClient
    {
        public array $prompts = [];

        public function __construct(private $handler) {}

        public function kirimJson(string $apiKey, string $prompt, int $maxOutputTokens = 1024, ?string $systemInstruction = null): array
        {
            $this->prompts[] = $prompt;
            $this->lastModel = 'gemini-3.5-flash-lite';
            $this->lastUsage = ['promptTokenCount' => 100, 'candidatesTokenCount' => 150, 'totalTokenCount' => 250];

            return ($this->handler)($prompt, (string) $systemInstruction, count($this->prompts));
        }
    };

    app()->instance(GeminiClient::class, $mock);

    return $mock;
}

test('halaman alur kurikulum memuat studio perangkat ajar 5 tab', function () {
    $res = $this->actingAs($this->guruUser)->get(route('cbt.guru.kurikulum.index', [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'semester_id' => $this->ganjil->id,
    ]));

    $res->assertOk()
        ->assertSee('Studio Perangkat Ajar AI Terpadu')
        ->assertSee('1. Input &amp; CP', false)
        ->assertSee('2. TP &amp; ATP (80% JP)', false)
        ->assertSee('3. KKTP Rubrik 4 Level')
        ->assertSee('4. Pengalaman Belajar PM')
        ->assertSee('5. Modul Ajar AI')
        ->assertSee('Buka Sebaran Materi')
        ->assertDontSee('Susun Sebaran Materi (AI)')
        ->assertSee('Buka Generator Modul Ajar')
        ->assertDontSee('Susun Modul Ajar Lengkap (AI)')
        ->assertDontSee('6. Dimensi &amp; Ekspor Excel', false)
        ->assertDontSee('Unduh Excel (.xlsx)');
});

test('alur lengkap studio: CP -> TP+ATP(80%) -> KKTP Rubrik -> Pengalaman PM -> Sebaran -> Modul Ajar -> Excel 8 sheet', function () {
    // 1. Generate Draf TP + ATP dari CP
    mockStudioGemini(function (string $prompt) {
        return [
            'items' => [
                [
                    'kode' => 'E.1.1',
                    'elemen_cp' => 'Pemahaman Konsep',
                    'tujuan' => 'Peserta didik mampu menganalisis konsep kelangkaan dalam kehidupan sehari-hari.',
                    'level_kognitif' => 'C4',
                    'materi_pokok' => 'Kelangkaan & Biaya Peluang',
                    'dimensi_profil' => ['Penalaran Kritis', 'Kemandirian'],
                    'bagian_cp_terkait' => 'memahami kelangkaan, biaya peluang',
                ],
                [
                    'kode' => 'E.1.2',
                    'elemen_cp' => 'Pemahaman Konsep',
                    'tujuan' => 'Peserta didik mampu mengevaluasi pilihan biaya peluang dalam keputusan ekonomi rumah tangga.',
                    'level_kognitif' => 'C5',
                    'materi_pokok' => 'Kelangkaan & Biaya Peluang',
                    'dimensi_profil' => ['Komunikasi'],
                    'bagian_cp_terkait' => 'biaya peluang, dan kegiatan ekonomi',
                ],
            ],
            'cakupan_cp' => 'Seluruh CP Pemahaman Konsep tercakup.',
            'catatan' => '',
        ];
    });

    $genTp = $this->actingAs($this->guruUser)->postJson(route('cbt.guru.kurikulum.studio.generate_tp'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'semester_id' => $this->ganjil->id,
        'cp_ids' => [$this->cp->id],
        'jp_per_minggu' => 3,
        'minggu_efektif' => 18,
    ]);

    $genTp->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.jp_tersedia', 54)
        ->assertJsonPath('data.jp_maks_tp', 43)
        ->assertJsonCount(2, 'data.items');

    $itemsDraft = $genTp->json('data.items');
    expect(array_sum(array_column($itemsDraft, 'jp')))->toBeLessThanOrEqual(43)
        ->and($itemsDraft[0]['cp_id'])->toBe($this->cp->id)
        ->and($itemsDraft[0]['dimensi_profil'])->toBe(['Penalaran Kritis', 'Kemandirian']);

    // 2. Simpan TP & ATP ke Database
    $simpanTp = $this->actingAs($this->guruUser)->postJson(route('cbt.guru.kurikulum.studio.simpan_tp'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'tahun_id' => $this->tahun->id,
        'semester_id' => $this->ganjil->id,
        'items' => $itemsDraft,
    ]);

    $simpanTp->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.saved', 2);

    $tpModels = TujuanPembelajaran::query()->tp()->milikGuru($this->guru->id)->orderBy('urutan')->get();
    expect($tpModels)->toHaveCount(2);
    $elemenMaster = CpElemen::where('capaian_pembelajaran_id', $this->cp->id)->first();
    expect($tpModels[0]->cp_id)->toBe($this->cp->id)
        ->and($tpModels[0]->elemen_id)->toBe($elemenMaster->id)
        ->and($tpModels[0]->dimensiProfilList())->toBe(['Penalaran Kritis', 'Kemandirian']);

    // 3. Generate KKTP Rubrik 4 Level (Batch)
    mockStudioGemini(fn () => [
        'kktp' => [
            [
                'kode' => 'E.1.1',
                'belum_layak' => 'Menyebutkan contoh kelangkaan dengan bantuan guru.',
                'layak' => 'Menjelaskan kelangkaan secara mandiri namun contohnya belum beragam.',
                'cakap' => 'Menganalisis penyebab kelangkaan secara tepat dan mandiri.',
                'mahir' => 'Menganalisis kelangkaan dan merumuskan solusi alokasi sumber daya.',
                'teknik_asesmen' => 'Tes tertulis & studi kasus',
            ],
            [
                'kode' => 'E.1.2',
                'belum_layak' => 'Mengidentifikasi pilihan dengan bimbingan.',
                'layak' => 'Menghitung biaya peluang sederhana secara mandiri.',
                'cakap' => 'Mengevaluasi keputusan biaya peluang secara akurat.',
                'mahir' => 'Membandingkan skenario biaya peluang lintas konteks.',
                'teknik_asesmen' => 'Penugasan & presentasi',
            ],
        ],
    ]);

    $genKktp = $this->actingAs($this->guruUser)->postJson(route('cbt.guru.kurikulum.studio.generate_kktp'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'tahun_id' => $this->tahun->id,
        'semester_id' => $this->ganjil->id,
    ]);

    $genKktp->assertOk()->assertJsonPath('success', true);
    $tp1 = $tpModels[0]->fresh();
    expect($tp1->kktpRubrikTerstruktur()['cakap'])->toContain('Menganalisis penyebab kelangkaan')
        ->and($tp1->kriteria_ketercapaian)->toContain('Belum Layak:');

    // 4. Generate Pengalaman Belajar PM (Batch)
    mockStudioGemini(fn () => [
        'pb' => [[
            'topik' => 'Kelangkaan & Biaya Peluang',
            'memahami' => 'Murid mengamati fenomena kelangkaan barang kebutuhan pokok lokal.',
            'mengaplikasikan' => 'Murid menyusun skala prioritas dan menghitung biaya peluang.',
            'merefleksikan' => 'Murid menuliskan refleksi pilihan konsumsi harian.',
            'kemitraan' => 'Diskusi bersama pelaku UMKM sekitar sekolah.',
        ]],
    ]);

    $genPm = $this->actingAs($this->guruUser)->postJson(route('cbt.guru.kurikulum.studio.generate_pengalaman'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'tahun_id' => $this->tahun->id,
        'semester_id' => $this->ganjil->id,
    ]);

    $genPm->assertOk()->assertJsonPath('success', true);
    expect($tp1->fresh()->pengalamanBelajarTerstruktur()['memahami'])->toContain('kelangkaan barang kebutuhan pokok');

    // 5. Generate Sebaran Materi RPE
    mockStudioGemini(fn () => [
        'materi_units' => [[
            'nama_unit' => 'Kelangkaan & Biaya Peluang',
            'lingkup_materi' => 'Kelangkaan, skala prioritas, biaya peluang',
            'tingkat_kesulitan' => 'sedang',
            'alokasi_jp' => 12,
            'jumlah_pertemuan' => 4,
            'tp_ids' => $tpModels->pluck('id')->all(),
            'daftar_tp' => $tpModels->map(fn ($t) => ['kode' => $t->kode, 'deskripsi' => $t->deskripsi])->all(),
        ]],
    ]);

    $genSeb = $this->actingAs($this->guruUser)->postJson(route('cbt.guru.kurikulum.studio.generate_sebaran'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'tahun_id' => $this->tahun->id,
        'semester_id' => $this->ganjil->id,
        'jp_per_minggu' => 3,
        'total_minggu_semester' => 18,
        'minggu_tidak_efektif' => 2,
    ]);

    $genSeb->assertStatus(201)->assertJsonPath('success', true);
    $sebaran = SebaranMateri::firstOrFail();
    expect($sebaran->materi_units[0]['dimensi_profil'])->toContain('Penalaran Kritis')
        ->and($sebaran->materi_units[0]['pengalaman_belajar']['memahami'])->toContain('kelangkaan');

    // 6. Generate Modul Ajar AI Terpadu
    $modulMock = mockStudioGemini(function (string $prompt) use ($tpModels) {
        if (str_contains($prompt, 'Uraikan materi TP berikut menjadi unit materi')) {
            return ['unit' => [[
                'tp_id' => $tpModels[0]->id,
                'uraian' => 'Konsep Kelangkaan & Biaya Peluang',
                'jenis' => 'konsep',
                'kompleksitas' => 3,
                'estimasi_jp' => 4,
                'alasan' => 'Materi inti',
            ]]];
        }
        if (str_contains($prompt, 'Susun identifikasi untuk modul ajar')) {
            return [
                'karakteristik' => [
                    'pengetahuan_awal' => 'Memahami kebutuhan harian.',
                    'karakteristik_murid' => 'Heterogen.',
                    'tingkat_kesulitan' => 'Sedang',
                    'struktur_materi' => 'Bertahap',
                ],
                'dimensi' => [[
                    'dimensi' => 'Penalaran Kritis',
                    'indikator_pemilihan' => 'Menganalisis pilihan ekonomi',
                    'alasan' => 'Sesuai TP',
                ]],
            ];
        }
        if (str_contains($prompt, 'Susun bagian desain pembelajaran')) {
            return [
                'topik_per_pertemuan' => [
                    ['nomor' => 1, 'judul' => 'Eksplorasi Kelangkaan', 'catatan_antar_pertemuan' => 'Siapkan studi kasus'],
                    ['nomor' => 2, 'judul' => 'Analisis Biaya Peluang', 'catatan_antar_pertemuan' => ''],
                ],
                'alasan_pemilihan_model' => 'PBL cocok untuk kasus ekonomi nyata.',
                'lingkungan' => ['fisik' => 'Kelas', 'virtual' => 'LMS', 'budaya' => 'Kolaboratif'],
            ];
        }
        if (str_contains($prompt, 'Tulis kegiatan pembelajaran Pertemuan')) {
            return ['kegiatan' => [
                ['urutan' => 1, 'jenis' => 'awal', 'tahap' => 'Pendahuluan', 'menit' => 15, 'isi' => ['butir' => ['Salam & apersepsi'], 'pertanyaan_pemantik' => 'Mengapa barang langka?']],
                ['urutan' => 2, 'jenis' => 'inti', 'tahap' => 'Orientasi siswa pada masalah', 'menit' => 60, 'isi' => ['aktivitas_guru' => ['Memfasilitasi diskusi'], 'aktivitas_murid' => ['Menganalisis kasus'], 'pertanyaan_pemandu' => 'Apa faktor utama?', 'produk' => 'Lembar analisis', 'strategi_diferensiasi' => 'Pendampingan bertahap', 'aktivitas_refleksi' => 'Menulis jurnal refleksi']],
                ['urutan' => 3, 'jenis' => 'penutup', 'tahap' => 'Penutup', 'menit' => 15, 'isi' => ['butir' => ['Refleksi & simpulan']]],
            ]];
        }
        if (str_contains($prompt, 'pertanyaan diagnostik lisan')) {
            return [
                'diagnostik' => [['pertanyaan' => 'Apa itu biaya peluang?', 'kunci' => 'Nilai alternatif terbaik yang dikorbankan']],
                'rubrik' => [
                    'sikap' => [['aspek' => 'Kritis', 'skor1' => '1', 'skor2' => '2', 'skor3' => '3', 'skor4' => '4']],
                    'pengetahuan' => [['aspek' => 'Konsep', 'skor1' => '1', 'skor2' => '2', 'skor3' => '3', 'skor4' => '4']],
                    'keterampilan' => [['aspek' => 'Analisis', 'skor1' => '1', 'skor2' => '2', 'skor3' => '3', 'skor4' => '4']],
                ],
            ];
        }
        if (str_contains($prompt, 'HANYA materi ajar')) {
            return ['bagian' => [['judul' => 'Kelangkaan', 'paragraf' => ['Kelangkaan adalah kondisi ketidakseimbangan kebutuhan dan alat pemuas.']]]];
        }
        if (str_contains($prompt, 'HANYA LKPD')) {
            return ['lkpd' => [['pertemuan' => 1, 'judul' => 'LKPD 1', 'tujuan' => 'Analisis', 'petunjuk' => ['Baca kasus'], 'tugas_tahap' => [['tahap' => 'Orientasi', 'instruksi' => 'Diskusikan', 'produk' => 'Ringkasan']]]]];
        }
        if (str_contains($prompt, 'HANYA daftar media')) {
            return ['media' => [['jenis' => 'nondigital', 'nama' => 'Kartu Kasus', 'fungsi' => 'Stimulus', 'tahap_kegiatan' => 'Orientasi']]];
        }

        return [
            'refleksi' => ['guru' => ['1', '2', '3', '4', '5'], 'murid' => ['1', '2', '3', '4', '5']],
            'glosarium' => [['istilah' => 'Kelangkaan', 'definisi' => 'Keterbatasan sumber daya dibanding kebutuhan.']],
        ];
    });

    $genMod = $this->actingAs($this->guruUser)->postJson(route('cbt.guru.kurikulum.studio.generate_modul'), [
        'mapel_id' => $this->mapel->id,
        'sebaran_id' => $sebaran->id,
        'tingkat' => '10',
        'fase' => 'E',
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->ganjil->id,
        'jumlah_pertemuan' => 2,
        'tp_ids' => $tpModels->pluck('id')->all(),
    ]);

    $genMod->assertStatus(201)->assertJsonPath('success', true);
    $modul = ModulAjar::firstOrFail();
    expect($modul->status)->toBe('review')
        ->and($modul->sebaran_id)->toBe($sebaran->id)
        ->and($modul->modulTp)->toHaveCount(2);

    // Pastikan prompt Modul Ajar membawa konteks Dimensi, Pengalaman Belajar PM, dan KKTP Rubrik dari TP!
    $allPrompts = implode("\n", $modulMock->prompts);
    expect($allPrompts)->toContain('Penalaran Kritis')
        ->and($allPrompts)->toContain('kelangkaan barang kebutuhan pokok')
        ->and($allPrompts)->toContain('Menganalisis penyebab kelangkaan');

    // 7. Ekspor Excel 8-sheet lengkap dengan nama siswa dari kelas
    $kelas = Classroom::create(['level' => '10', 'name' => 'X-1']);
    Student::create(['classroom_id' => $kelas->id, 'nis' => '1001', 'name' => 'Ani Lestari']);
    Student::create(['classroom_id' => $kelas->id, 'nis' => '1002', 'name' => 'Budi Pratama']);

    $dl = $this->actingAs($this->guruUser)->post(route('cbt.guru.kurikulum.studio.export_excel'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'tahun_id' => $this->tahun->id,
        'semester_id' => $this->ganjil->id,
        'jp_per_minggu' => 3,
        'minggu_efektif' => 18,
        'classroom_id' => $kelas->id,
        'level_minimal' => 2,
    ]);

    $dl->assertOk();
    expect($dl->headers->get('content-disposition'))->toContain('Perangkat_Ajar_Ekonomi_Fase_E.xlsx');

    $tmp = tempnam(sys_get_temp_dir(), 'perangkat').'.xlsx';
    file_put_contents($tmp, $dl->streamedContent());
    $wb = IOFactory::load($tmp);

    expect($wb->getSheetNames())->toBe([
        'CP', 'TP', 'ATP', 'KKTP', 'Pengalaman Belajar PM', 'Sebaran Dimensi', 'Rekap KKTP', 'Catatan',
    ]);
    expect((string) $wb->getSheetByName('Rekap KKTP')->getCell('B5')->getValue())->toBe('ANI LESTARI')
        ->and((string) $wb->getSheetByName('Rekap KKTP')->getCell('B6')->getValue())->toBe('BUDI PRATAMA')
        ->and((string) $wb->getSheetByName('ATP')->getCell('F6')->getValue())->toContain('SUMIFS')
        ->and((string) $wb->getSheetByName('Sebaran Dimensi')->getCell('C2')->getValue())->toContain('COUNTIF');

    @unlink($tmp);
});

test('guru ditolak mengakses studio untuk mapel yang tidak diampu', function () {
    $this->actingAs($this->guruUser)->postJson(route('cbt.guru.kurikulum.studio.generate_tp'), [
        'mapel_id' => $this->mapelLain->id,
        'tingkat' => '10',
        'fase' => 'E',
    ])->assertStatus(403);
});

test('halaman CP, Learning Objectives, ATP, dan Sebaran terintegrasi penuh dengan alur Pembelajaran Mendalam', function () {
    $admin = User::create([
        'name' => 'Admin Kurikulum',
        'username' => 'adminkur',
        'email' => 'adminkur@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    // 1. Halaman Master CP menampilkan banner Alur Perangkat Ajar
    $this->actingAs($admin)
        ->get(route('cbt.quality.capaian.index', ['mapel_id' => $this->mapel->id, 'fase' => 'E', 'view' => 'html']))
        ->assertOk()
        ->assertSee('Alur Perangkat Ajar')
        ->assertSee('2. TP &amp; Dimensi', false)
        ->assertSee('3. ATP (80% JP)')
        ->assertSee('Buka Studio Kurikulum');

    // 2. Simpan & perbarui TP melalui CRUD learning-objectives membawa dimensi_profil, kktp_rubrik, pengalaman_belajar
    $store = $this->actingAs($this->guruUser)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'academic_semester_id' => $this->ganjil->id,
        'kode' => '10.1',
        'deskripsi' => 'Menganalisis masalah kelangkaan sumber daya ekonomi di lingkungan sekitar',
        'dimensi_profil_submitted' => '1',
        'dimensi_profil' => ['Penalaran Kritis', 'Kreativitas'],
        'kktp_rubrik' => [
            'belum_layak' => 'Belum mengenali faktor kelangkaan.',
            'layak' => 'Menjelaskan kelangkaan secara umum.',
            'cakap' => 'Menganalisis akar masalah kelangkaan dengan data.',
            'mahir' => 'Merancang solusi alokasi sumber daya secara kreatif.',
            'teknik_asesmen' => 'Studi kasus & presentasi',
        ],
        'pengalaman_belajar' => [
            'topik' => 'Kelangkaan Lokal',
            'memahami' => 'Murid mengobservasi kelangkaan barang lokal.',
            'mengaplikasikan' => 'Murid menyusun skala prioritas kelompok.',
            'merefleksikan' => 'Murid menuliskan jurnal refleksi.',
            'kemitraan' => 'Wawancara pedagang setempat.',
        ],
    ]);

    $store->assertOk()->assertJsonPath('success', true);
    $tp = TujuanPembelajaran::query()->where('teacher_id', $this->guru->id)->where('kode', '10.1')->firstOrFail();
    expect($tp->dimensiProfilList())->toBe(['Penalaran Kritis', 'Kreativitas'])
        ->and($tp->kktpRubrikTerstruktur()['cakap'])->toContain('Menganalisis akar masalah kelangkaan')
        ->and($tp->pengalamanBelajarTerstruktur()['memahami'])->toContain('mengobservasi kelangkaan');

    // Mengosongkan dimensi_profil via checkbox submit kosong harus tersimpan bersih
    $this->actingAs($this->guruUser)->putJson(route('cbt.guru.tujuan.update', $tp->id), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'academic_semester_id' => $this->ganjil->id,
        'kode' => '10.1',
        'deskripsi' => 'Menganalisis masalah kelangkaan sumber daya ekonomi di lingkungan sekitar',
        'dimensi_profil_submitted' => '1',
        'dimensi_profil' => ['Kolaborasi'],
    ])->assertOk();
    expect($tp->fresh()->dimensiProfilList())->toBe(['Kolaborasi']);

    // 3. Halaman /cbt/learning-objectives menampilkan tombol batch AI, kalkulator 80% JP, paket 8-sheet, dan lencana TP
    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.tujuan.index', [
            'mapel_id' => $this->mapel->id,
            'semester' => $this->ganjil->id,
            'tingkat' => '10',
        ]))
        ->assertOk()
        ->assertSee('KKTP 4-Level (AI)')
        ->assertSee('Pengalaman PM (AI)')
        ->assertSee('Paket Perangkat 8-Sheet (.xlsx)')
        ->assertSee('Kuota JP Alokasi TP (80%)')
        ->assertSee('Rubrik 4-Level')
        ->assertSee('Pengalaman PM')
        ->assertSee('Kolaborasi');

    // 4. ATP endpoint meneruskan jp_tersedia (kuota 80%) ke AI prompt
    $tp->update(['status' => 'approved', 'is_active' => true]);
    $tp2 = TujuanPembelajaran::create([
        'teacher_id' => $this->guru->id,
        'mapel_id' => $this->mapel->id,
        'cp_id' => $this->cp->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->ganjil->id,
        'tingkat' => '10',
        'fase' => 'E',
        'kode' => '10.2',
        'deskripsi' => 'Mengevaluasi biaya peluang dalam pengambilan keputusan ekonomi rumah tangga',
        'level_kognitif' => 'C5',
        'status' => 'approved',
        'is_active' => true,
        'dimensi_profil' => ['Penalaran Kritis'],
        'pengalaman_belajar' => [
            'topik' => 'Biaya Peluang',
            'memahami' => 'Konsep opportunity cost.',
            'mengaplikasikan' => 'Simulasi anggaran keluarga.',
            'merefleksikan' => 'Refleksi keputusan finansial.',
            'kemitraan' => 'Diskusi orang tua.',
        ],
    ]);

    $alutMock = mockStudioGemini(fn () => [
        'alur' => [[
            'semester' => 'Ganjil',
            'items' => [
                ['urutan' => 1, 'kode' => '10.1', 'jp' => 20, 'alasan' => 'Konsep dasar'],
                ['urutan' => 2, 'kode' => '10.2', 'jp' => 24, 'alasan' => 'Aplikasi lanjutan'],
            ],
        ]],
        'catatan' => 'Kuota 80% terjaga.',
    ]);

    $this->actingAs($this->guruUser)->postJson(route('cbt.guru.tujuan.alut'), [
        'tp_ids' => [$tp->id, $tp2->id],
        'mapel_id' => $this->mapel->id,
        'jp_total' => 44,
        'jp_tersedia' => 54,
        'tingkat' => '10',
        'fase' => 'E',
    ])->assertOk()->assertJsonPath('success', true);

    expect(implode("\n", $alutMock->prompts))->toContain('Total JP tersedia: 54 JP');

    // 5. Halaman /cbt/sebaran dan detail sebaran menampilkan alur, estimasi 80% JP, dimensi, & pengalaman belajar PM
    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.index', ['mapel_id' => $this->mapel->id, 'tingkat' => '10', 'fase' => 'E']))
        ->assertOk()
        ->assertSee('Alur Kurikulum')
        ->assertSee('Rekomendasi materi (80%):')
        ->assertSee('Studio Kurikulum');

    $sebaran = SebaranMateri::create([
        'kode_sebaran' => 'SBR-EKO-X-01',
        'teacher_id' => $this->guru->id,
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->ganjil->id,
        'nama_dokumen' => 'Sebaran Ekonomi Terintegrasi',
        'fase' => 'E',
        'tingkat' => '10',
        'semester' => 'ganjil',
        'jp_per_minggu' => 3,
        'total_minggu_semester' => 20,
        'minggu_tidak_efektif' => 2,
        'minggu_efektif' => 18,
        'jp_total' => 60,
        'jp_tidak_efektif' => 6,
        'jp_efektif' => 54,
        'rpe_data' => [],
        'materi_units' => [[
            'urutan' => 1,
            'nama_unit' => 'Kelangkaan & Biaya Peluang',
            'lingkup_materi' => 'Kelangkaan dan pilihan rasional',
            'tingkat_kesulitan' => 'sedang',
            'alokasi_jp' => 54,
            'jumlah_pertemuan' => 18,
            'tp_ids' => [$tp->id, $tp2->id],
            'daftar_tp' => [
                ['kode' => '10.1', 'deskripsi' => $tp->deskripsi],
                ['kode' => '10.2', 'deskripsi' => $tp2->deskripsi],
            ],
            'dimensi_profil' => ['Kolaborasi', 'Penalaran Kritis'],
            'pengalaman_belajar' => [
                'memahami' => 'Murid mengobservasi kelangkaan barang lokal.',
                'mengaplikasikan' => 'Murid menyusun skala prioritas kelompok.',
                'merefleksikan' => 'Murid menuliskan jurnal refleksi.',
                'kemitraan' => 'Wawancara pedagang setempat.',
            ],
        ]],
        'status' => 'disetujui',
        'ai_generated' => true,
    ]);

    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.show', $sebaran))
        ->assertOk()
        ->assertSee('Paket 8-Sheet (.xlsx)')
        ->assertSee('Pengalaman Belajar PM')
        ->assertSee('Murid mengobservasi kelangkaan barang lokal.')
        ->assertSee('Kolaborasi')
        ->assertSee('Generate AI Langsung');
});

test('halaman khusus ATP menampilkan pemetaan Ganjil/Genap, kuota 80% JP, editor manual, AI, dan riwayat versi', function () {
    $genap = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'genap',
        'is_active' => false,
    ]);

    $tpGanjil = TujuanPembelajaran::create([
        'teacher_id' => $this->guru->id,
        'mapel_id' => $this->mapel->id,
        'cp_id' => $this->cp->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->ganjil->id,
        'atp_semester_id' => $this->ganjil->id,
        'tingkat' => '10',
        'fase' => 'E',
        'kode' => 'E.1.1',
        'deskripsi' => 'Menganalisis kelangkaan dan kebutuhan manusia',
        'level_kognitif' => 'C4',
        'urutan' => 1,
        'jp' => 12,
        'dimensi_profil' => ['Penalaran Kritis'],
        'status' => 'approved',
        'is_active' => true,
    ]);

    TujuanPembelajaran::create([
        'teacher_id' => $this->guru->id,
        'mapel_id' => $this->mapel->id,
        'cp_id' => $this->cp->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->ganjil->id,
        'atp_semester_id' => $genap->id,
        'tingkat' => '10',
        'fase' => 'E',
        'kode' => 'E.1.2',
        'deskripsi' => 'Mengevaluasi mekanisme pasar dan harga keseimbangan',
        'level_kognitif' => 'C5',
        'urutan' => 1,
        'jp' => 16,
        'status' => 'approved',
        'is_active' => true,
    ]);

    TujuanPembelajaran::create([
        'teacher_id' => $this->guru->id,
        'mapel_id' => $this->mapel->id,
        'cp_id' => $this->cp->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->ganjil->id,
        'tingkat' => '10',
        'fase' => 'E',
        'kode' => 'E.1.3',
        'deskripsi' => 'Merancang literasi keuangan sederhana',
        'status' => 'approved',
        'is_active' => true,
    ]);

    TujuanPembelajaran::create([
        'teacher_id' => $this->guru->id,
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->ganjil->id,
        'tingkat' => '10',
        'fase' => 'E',
        'kode' => 'E.1.D',
        'deskripsi' => 'TP draf menunggu persetujuan',
        'status' => 'draft',
        'is_active' => true,
    ]);

    \App\Models\AtpVersi::create([
        'teacher_id' => $this->guru->id,
        'subject_id' => $this->mapel->id,
        'nama' => 'ATP Ekonomi Awal',
        'status' => 'applied',
        'fase' => 'E',
        'tingkat' => '10',
        'total_jp' => 28,
        'alur' => [],
        'user_id' => $this->guruUser->id,
    ]);

    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.atp.index', ['mapel_id' => $this->mapel->id, 'tingkat' => '10', 'tahun_id' => $this->tahun->id]))
        ->assertOk()
        ->assertSee('Alur Tujuan Pembelajaran (ATP)')
        ->assertSee('Semester Ganjil')
        ->assertSee('Semester Genap')
        ->assertSee('Belum Teralokasi ke ATP')
        ->assertSee('E.1.1')
        ->assertSee('E.1.2')
        ->assertSee('E.1.3')
        ->assertSee('28 JP')
        ->assertDontSee('Ketuntasan TP Masuk ATP')
        ->assertSee('ATP Ekonomi Awal')
        ->assertSee('Kuota JP Alokasi TP (80%)')
        ->assertSee('Susun ATP dengan AI')
        ->assertSee('Lanjut Sebaran Materi');

    // Siswa ditolak (403), tamu diarahkan ke login
    $siswaUser = User::create([
        'name' => 'Siswa Uji',
        'username' => 'siswauji',
        'email' => 'siswauji@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'siswa',
        'is_active' => true,
    ]);
    $this->actingAs($siswaUser)->get(route('cbt.guru.atp.index'))->assertStatus(403);
    auth()->logout();
    $this->get(route('cbt.guru.atp.index'))->assertRedirect();

    // Halaman Modul Ajar & Sebaran tanpa snapshot PM terhubung ke alur lengkap
    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.modul_ajar.index'))
        ->assertOk()
        ->assertSee('Alur Kurikulum')
        ->assertSee('3. ATP (80% JP)');

    $sebaranKosongPm = SebaranMateri::create([
        'kode_sebaran' => 'SBR-PM-EMPTY',
        'teacher_id' => $this->guru->id,
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->ganjil->id,
        'nama_dokumen' => 'Sebaran Belum Ada PM',
        'fase' => 'E',
        'tingkat' => '10',
        'semester' => 'ganjil',
        'jp_per_minggu' => 3,
        'total_minggu_semester' => 20,
        'minggu_tidak_efektif' => 2,
        'minggu_efektif' => 18,
        'jp_total' => 60,
        'jp_tidak_efektif' => 6,
        'jp_efektif' => 54,
        'rpe_data' => [],
        'materi_units' => [[
            'urutan' => 1,
            'nama_unit' => 'Unit Tanpa PM',
            'lingkup_materi' => 'Materi uji',
            'tingkat_kesulitan' => 'sedang',
            'alokasi_jp' => 54,
            'jumlah_pertemuan' => 18,
            'tp_ids' => [$tpGanjil->id],
            'daftar_tp' => [['kode' => 'E.1.1', 'deskripsi' => $tpGanjil->deskripsi]],
        ]],
        'status' => 'draft',
        'ai_generated' => true,
    ]);

    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.show', $sebaranKosongPm))
        ->assertOk()
        ->assertSee('Susun Pengalaman PM (AI)')
        ->assertSee('Penalaran Kritis');
});

test('relasi penuh CP -> TP -> Elemen -> ATP Versi -> Sebaran -> KKTP konsisten di semua jalur', function () {
    // 1. CP -> TP -> Elemen melalui jalur store learning-objectives hanya bermodalkan elemen_cp + fase
    $this->actingAs($this->guruUser)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'academic_semester_id' => $this->ganjil->id,
        'kode' => 'REL.1',
        'elemen_cp' => 'Pemahaman Konsep',
        'deskripsi' => 'Menganalisis hubungan permintaan dan penawaran pasar',
    ])->assertOk()->assertJsonPath('success', true);

    $tpRel = TujuanPembelajaran::query()->where('teacher_id', $this->guru->id)->where('kode', 'REL.1')->firstOrFail();
    $elemenMaster = CpElemen::where('capaian_pembelajaran_id', $this->cp->id)->firstOrFail();
    expect($tpRel->cp_id)->toBe($this->cp->id)
        ->and($tpRel->elemen_id)->toBe($elemenMaster->id)
        ->and($tpRel->kode_cp)->toBe($this->cp->kode);

    // 2. Studio susunAtpAi mencatat AtpVersi dengan status canonical 'applied' dan mengarsipkan versi lama
    \App\Models\AtpVersi::create([
        'teacher_id' => $this->guru->id,
        'subject_id' => $this->mapel->id,
        'nama' => 'Versi Sebelumnya',
        'status' => 'applied',
        'fase' => 'E',
        'tingkat' => '10',
        'total_jp' => 10,
        'alur' => [],
        'user_id' => $this->guruUser->id,
    ]);

    mockStudioGemini(fn () => [
        'alur' => [[
            'semester' => 'Ganjil',
            'items' => [['urutan' => 1, 'kode' => 'REL.1', 'jp' => 16, 'alasan' => 'Konsep inti']],
        ]],
        'catatan' => 'Sesuai 80% JP.',
    ]);

    $tpRel->update(['status' => 'approved', 'is_active' => true]);

    $this->actingAs($this->guruUser)->postJson(route('cbt.guru.kurikulum.studio.susun_atp'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'semester_id' => $this->ganjil->id,
        'jp_per_minggu' => 3,
        'minggu_efektif' => 18,
    ])->assertOk()->assertJsonPath('success', true);

    $versiTerbaru = \App\Models\AtpVersi::query()->where('teacher_id', $this->guru->id)->latest('id')->firstOrFail();
    $versiLama = \App\Models\AtpVersi::query()->where('teacher_id', $this->guru->id)->where('nama', 'Versi Sebelumnya')->firstOrFail();
    expect($versiTerbaru->status)->toBe('applied')
        ->and($versiTerbaru->total_jp)->toBe(43)
        ->and($versiLama->status)->toBe('archived');

    // 3. Generate KKTP menyimpan rubrik 4-level & ringkasan kriteria_ketercapaian sekaligus
    mockStudioGemini(fn () => [
        'kktp' => [[
            'kode' => 'REL.1',
            'belum_layak' => 'Belum mengenali hukum permintaan.',
            'layak' => 'Menjelaskan hukum permintaan.',
            'cakap' => 'Menganalisis keseimbangan pasar.',
            'mahir' => 'Mengevaluasi pergeseran kurva pasar.',
            'teknik_asesmen' => 'Tes tulis & studi kasus',
        ]],
    ]);

    $this->actingAs($this->guruUser)->postJson(route('cbt.guru.kurikulum.studio.generate_kktp'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => '10',
        'fase' => 'E',
        'semester_id' => $this->ganjil->id,
        'tp_ids' => [$tpRel->id],
    ])->assertOk();

    expect($tpRel->fresh()->kktpRubrikTerstruktur()['cakap'])->toContain('Menganalisis keseimbangan pasar')
        ->and($tpRel->fresh()->kriteria_ketercapaian)->toContain('Teknik Asesmen: Tes tulis & studi kasus');

    // 4. Unit Sebaran lama yang hanya memuat kode TP tetap menautkan TP & mewarisi dimensi_profil/pengalaman_belajar
    $tpRel->update([
        'dimensi_profil' => ['Kemandirian'],
        'pengalaman_belajar' => ['topik' => 'Pasar', 'memahami' => 'Konsep pasar.', 'mengaplikasikan' => 'Simulasi.', 'merefleksikan' => 'Refleksi.', 'kemitraan' => 'Pasar lokal.'],
    ]);

    $sebLegacy = SebaranMateri::create([
        'kode_sebaran' => 'SEB-LEGACY-KODE',
        'teacher_id' => $this->guru->id,
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->ganjil->id,
        'nama_dokumen' => 'Sebaran Unit Kode',
        'fase' => 'E',
        'tingkat' => '10',
        'semester' => 'ganjil',
        'jp_per_minggu' => 3,
        'total_minggu_semester' => 18,
        'minggu_tidak_efektif' => 2,
        'minggu_efektif' => 16,
        'jp_total' => 54,
        'jp_tidak_efektif' => 6,
        'jp_efektif' => 48,
        'rpe_data' => [],
        'materi_units' => [[
            'urutan' => 1,
            'nama_unit' => 'Unit Kode Saja',
            'lingkup_materi' => 'Pasar',
            'tingkat_kesulitan' => 'sedang',
            'alokasi_jp' => 48,
            'jumlah_pertemuan' => 16,
            'tp_ids' => [],
            'daftar_tp' => [['kode' => 'REL.1', 'deskripsi' => $tpRel->deskripsi]],
        ]],
        'status' => 'draft',
    ]);

    $this->actingAs($this->guruUser)
        ->get(route('cbt.guru.sebaran.show', $sebLegacy))
        ->assertOk()
        ->assertSee('Kemandirian')
        ->assertSee('Konsep pasar.');
});
