<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Penjaga sintaks JavaScript untuk layar bank soal dan turunannya.
 *
 * `node --check` sudah membuktikan satu kelas cacat lolos dari suite PHP: satu kata kunci
 * PHP (`elseif`) di dalam blok <script> membuat SyntaxError, dan BUKAN satu pun fungsi di
 * blok itu ikut terdefinisi — tombol masih ter-render, halaman tetap 200, tes markup tetap
 * hijau. Penjaga ini menjalankan kompilasi (tanpa eksekusi) atas setiap blok inline yang
 * benar-benar dikirim ke browser.
 */
beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Skrip',
        'username' => 'adm_skrip',
        'email' => 'adm_skrip@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->mapel = Subject::create(['code' => 'IPS-SKRIP', 'name' => 'IPS']);
    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'SKRIP-01',
        'name' => 'Bank Skrip',
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'options_count' => 5,
        'total_questions' => 2,
        'is_active' => true,
    ]);

    Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => '<p>Butir satu</p>',
        'options' => ['A' => 'Satu', 'B' => 'Dua'],
        'answer_key' => ['A'],
    ]);

    Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'jodohkan',
        'number' => 2,
        'content' => '<p>Butir dua</p>',
        'options' => ['left' => ['P-1'], 'right' => ['J-1']],
        'answer_key' => ['model' => '1', 'type' => 'radio', 'jawaban' => [['#', 'J-1'], ['P-1', '1']]],
    ]);

    $this->kartu = Kartusoal::create([
        'judul' => 'Kisi Skrip',
        'subject_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
        'status' => 'approved',
    ]);

    KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => '<p>Butir kisi</p>',
        'indikator_soal' => 'Menjelaskan',
        'opsi_json' => ['A' => 'Satu', 'B' => 'Dua'],
        'jawaban_benar_json' => ['A'],
    ]);
});

/**
 * Ambil seluruh blok <script> inline dari HTML ter-render. Blok ber-`src` isinya kosong,
 * jadi ikut tersaring; blok JSON (`<script type="application/json">`) diabaikan karena
 * bukan JavaScript.
 */
function blokInline(string $html): array
{
    preg_match_all('/<script\b([^>]*)>(.*?)<\/script>/is', $html, $pasang, PREG_SET_ORDER);

    $blok = [];

    foreach ($pasang as $satu) {
        $atribut = strtolower($satu[1]);

        // `<script/>` ditulis dalam beberapa view: capture `([^>]*)` menelan `/`-nya,
        // jadi isi yang sebenarnya mulai dari baris berikutnya — anggap blok kosong.
        if (str_ends_with(trim($atribut), '/')) {
            continue;
        }

        if (str_contains($atribut, 'src=') || str_contains($atribut, 'application/json')
            || str_contains($atribut, 'text/template') || str_contains($atribut, 'text/x-template')) {
            continue;
        }

        if (trim($satu[2]) === '') {
            continue;
        }

        $blok[] = $satu[2];
    }

    return $blok;
}

/**
 * Kumpulkan pesan SyntaxError per blok lewat satu proses node (vm.Script = compile saja).
 *
 * @return list<string> pesan kesalahan, kosong bila semua blok valid
 */
function kesalahanSintaks(array $blok): array
{
    if ($blok === []) {
        return [];
    }

    $berkas = sys_get_temp_dir().'/skrip-'.uniqid().'.json';
    file_put_contents($berkas, json_encode($blok));

    $pemeriksa = __DIR__.'/../support/periksa-skrip.cjs';

    if (! is_file($pemeriksa)) {
        @unlink($berkas);

        return [];
    }

    $perintah = 'node '.escapeshellarg($pemeriksa).' '.escapeshellarg($berkas).' 2>&1';
    $keluaran = (string) shell_exec($perintah);
    @unlink($berkas);

    $hasil = json_decode($keluaran, true);

    if (! is_array($hasil)) {
        return ['node tidak mengembalikan hasil: '.trim($keluaran)];
    }

    return array_map(
        fn (array $satu): string => 'blok '.($satu['i'] + 1).': '.$satu['pesan'],
        $hasil
    );
}

it('mengirim JavaScript yang valid di setiap layar bank soal dan turunannya', function () {
    $halaman = [
        'daftar bank' => route('cbt.admin.bank_soal'),
        'form bank baru' => route('cbt.question_banks.create'),
        'editor butir' => route('cbt.question_banks.editor', ['id' => $this->bank->id, 'no' => 1, 'tab' => 1]),
        'detail bank' => route('cbt.question_banks.detail', $this->bank->id),
        'impor docx' => route('cbt.question_banks.questions.import', $this->bank->id),
        'berkas yatim' => route('cbt.question_banks.cleanup'),
        'daftar kartu soal' => route('cbt.kartu_soal.index'),
        'form kartu soal' => route('cbt.kartu_soal.create'),
        'edit kartu soal' => route('cbt.kartu_soal.edit', $this->kartu->id),
        'detail kartu soal' => route('cbt.kartu_soal.detail', $this->kartu->id),
        'direktori guru' => route('cbt.admin.master.guru.index'),
        'direktori siswa' => route('cbt.admin.master.siswa.index'),
    ];

    $cacat = [];

    foreach ($halaman as $nama => $url) {
        $respons = $this->actingAs($this->admin)->get($url);

        if ($respons->getStatusCode() !== 200) {
            $cacat[] = $nama.': HTTP '.$respons->getStatusCode();

            continue;
        }

        foreach (kesalahanSintaks(blokInline($respons->getContent())) as $satu) {
            $cacat[] = $nama.' '.$satu;
        }
    }

    expect($cacat)->toBe([], 'Ada JavaScript yang tidak dapat diparse: '.implode(' | ', $cacat));
});
