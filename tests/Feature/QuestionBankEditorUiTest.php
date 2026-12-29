<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin UI Editor',
        'username' => 'admin_ui_editor',
        'email' => 'admin_ui_editor@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->mapel = Subject::create(['code' => 'IPS-EDITORUI', 'name' => 'IPS']);

    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $this->tp = CapaianPembelajaran::create([
        'kode' => 'TP-EDITORUI-1',
        'deskripsi' => 'Menganalisis aktivitas ekonomi regional',
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);
});

function editorBank(array $attr = []): QuestionBank
{
    return QuestionBank::create(array_merge([
        'code' => 'BANK-EDITOR-UI-'.uniqid(),
        'name' => 'Bank Editor UI',
        'options_count' => 5,
        'total_questions' => 0,
        'is_active' => true,
    ], $attr));
}

test('halaman editor memuat kontrak UI baru: pasangan dinamis, flag hapus audio, validasi lokal', function () {
    $bank = editorBank();

    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $bank->id, 'no' => 1, 'tab' => 3]))
        ->assertStatus(200)
        ->assertSee('x-for="(item, i) in matchingPreviewLefts"', false)
        ->assertSee('x-for="(pItem, pi) in matchingPoolItems"', false)
        ->assertSee('buatKomponenEditorSoal(', false)
        ->assertSee('uploadHotspotImage($event)', false)
        ->assertSee('name="hapus_audio"', false)
        ->assertSee('audioDihapus', false)
        ->assertSee('validasiSebelumSimpan', false)
        ->assertSee('tanpaLacak', false);
});

test('seluruh pasangan menjodohkan ikut terbaca walau lebih banyak dari baris template', function () {
    $bank = editorBank();
    Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => 'jodohkan',
        'number' => 1,
        'content' => '<p>Butir jodoh 6 pasangan</p>',
        'options' => [
            'left' => ['PREMIS-1', 'PREMIS-2', 'PREMIS-3', 'PREMIS-4', 'PREMIS-5', 'PREMIS-6'],
            'right' => ['JAWAB-1', 'JAWAB-2', 'JAWAB-3', 'JAWAB-4', 'JAWAB-5', 'JAWAB-6'],
        ],
        'answer_key' => ['model' => '1', 'type' => 'radio', 'jawaban' => []],
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $bank->id, 'no' => 1, 'tab' => 3]))
        ->assertStatus(200);

    // Baris tidak lagi dipatok pada jumlah baris template; keenam pasangan harus ada
    // di state, kalau tidak simpan ulang butir ini membuang pasangan ke-5 dan ke-6.
    foreach (['PREMIS-5', 'PREMIS-6', 'JAWAB-5', 'JAWAB-6'] as $teks) {
        $response->assertSee($teks, false);
    }

    // Js::from menuliskan kutip sebagai \u0022, jadi state pasangan terbaca seperti
    // [{\u0022id\u0022:1,\u0022kiri\u0022:...}] pada HTML-nya.
    $html = $response->getContent();
    expect(substr_count($html, '\u0022kiri\u0022:'))->toBe(6)
        ->and(substr_count($html, '\u0022kanan\u0022:'))->toBe(6);
});

test('baris opsi di luar jumlah opsi bank dinonaktifkan, bukan hanya disembunyikan', function () {
    $bank = editorBank(['options_count' => 4]);

    $response = $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $bank->id, 'no' => 1, 'tab' => 1]))
        ->assertStatus(200);

    // Baris kelima (indeks 4) harus ikut mati sehingga nilainya tidak terkirim.
    // PG memakai batas opsi bank (opsiCount); PG Kompleks memakai pg2OptionCount
    // yang selalu <= opsiCount agar guru bisa menghapus opsi hingga minimal 3.
    $html = $response->getContent();
    $response->assertSee(':disabled="4 >= opsiCount"', false);
    expect(substr_count($html, ':disabled="4 >= opsiCount"'))->toBe(2)
        ->and(substr_count($html, ':disabled="4 >= pg2OptionCount'))->toBe(3);
});

test('kunci pg di luar jumlah opsi bank ditolak dan tidak menulis apa pun', function () {
    $bank = editorBank(['options_count' => 4]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 1,
            'jenis' => 1,
            'soal' => '<p>Soal PG kunci E</p>',
            'opsi_a' => 'A-1',
            'opsi_b' => 'B-1',
            'opsi_c' => 'C-1',
            'opsi_d' => 'D-1',
            'opsi_e' => 'E-1',
            'jawaban' => 'E',
        ])
        ->assertStatus(422)
        ->assertJsonPath('status', false)
        ->assertJsonPath('message', 'Kunci jawaban pilihan ganda harus berada dalam rentang A-D sesuai jumlah opsi bank ini.');

    expect(Question::where('question_bank_id', $bank->id)->count())->toBe(0);
});

test('hanya opsi dalam cakupan bank yang tersimpan untuk pg', function () {
    $bank = editorBank(['options_count' => 4]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 1,
            'jenis' => 1,
            'soal' => '<p>Soal PG empat opsi</p>',
            'opsi_a' => 'A-1',
            'opsi_b' => 'B-1',
            'opsi_c' => 'C-1',
            'opsi_d' => 'D-1',
            'opsi_e' => 'E-SISA',
            'jawaban' => 'A',
        ])
        ->assertOk();

    $soal = Question::where('question_bank_id', $bank->id)->where('number', 1)->firstOrFail();

    expect(array_keys($soal->options))->toBe(['A', 'B', 'C', 'D'])
        ->and($soal->options)->not->toHaveKey('E');
});

test('pg kompleks hanya menyimpan opsi dan kunci dalam cakupan bank', function () {
    $bank = editorBank(['options_count' => 3]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 2,
            'jenis' => 2,
            'soal' => '<p>Soal PGK tiga opsi</p>',
            'options' => ['A' => 'P-1', 'B' => 'P-2', 'C' => 'P-3', 'D' => 'P-4', 'E' => 'P-5'],
            'jawaban_benar_pg2' => ['A', 'C', 'E'],
        ])
        ->assertOk();

    $soal = Question::where('question_bank_id', $bank->id)->where('number', 2)->firstOrFail();

    // Kunci E tidak pernah bisa dicentang siswa pada bank 3 opsi.
    expect(array_keys($soal->options))->toBe(['A', 'B', 'C'])
        ->and($soal->answer_key)->toBe(['A', 'C']);
});

test('pg kompleks tanpa satu pun kunci dalam cakupan bank ditolak', function () {
    $bank = editorBank(['options_count' => 3]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 3,
            'jenis' => 2,
            'soal' => '<p>Soal PGK kunci di luar cakupan</p>',
            'options' => ['A' => 'P-1', 'B' => 'P-2', 'C' => 'P-3', 'D' => '', 'E' => ''],
            'jawaban_benar_pg2' => ['D', 'E'],
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Pilih setidaknya satu kunci jawaban benar pada opsi A-C.');

    expect(Question::where('question_bank_id', $bank->id)->count())->toBe(0);
});

test('respons simpan membawa tujuan_id agar cache editor tidak menampilkan tp basi', function () {
    $bank = editorBank(['subject_id' => $this->mapel->id, 'academic_year_id' => $this->tahun->id, 'academic_semester_id' => $this->semester->id]);

    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 4,
            'jenis' => 4,
            'soal' => '<p>Isian dengan TP</p>',
            'jawaban_isian' => 'KUNCI',
            'tujuan_pembelajaran_id' => $this->tp->id,
        ])
        ->assertOk()
        ->assertJsonPath('question.tujuan_id', $this->tp->id);

    expect((int) Question::where('question_bank_id', $bank->id)->where('number', 4)->firstOrFail()->tujuan_pembelajaran_id)
        ->toBe($this->tp->id);
});

test('flag hapus_audio melepas tautan berkas audio dan tanpanya berkas lama tetap ada', function () {
    $bank = editorBank();
    $soal = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => 'isian',
        'number' => 5,
        'content' => '<p>Butir listening</p>',
        'audio_file' => '/storage/cbt/audio/lama.wav',
        'options' => [],
        'answer_key' => ['KUNCI-LAMA'],
    ]);

    // Simpan biasa: berkas lama tidak boleh hilang hanya karena tidak ada unggahan baru.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 5,
            'jenis' => 4,
            'soal' => '<p>Butir listening disunting</p>',
            'jawaban_isian' => 'KUNCI-LAMA',
            'hapus_audio' => '0',
        ])
        ->assertOk()
        ->assertJsonPath('question.audio_url', fn ($url) => str_contains((string) $url, 'lama.wav'));

    expect($soal->fresh()->audio_file)->toBe('/storage/cbt/audio/lama.wav');

    // Guru menandai hapus lewat tombol di baris audio.
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 5,
            'jenis' => 4,
            'soal' => '<p>Butir listening tanpa audio</p>',
            'jawaban_isian' => 'KUNCI-LAMA',
            'hapus_audio' => '1',
        ])
        ->assertOk();

    expect($soal->fresh()->audio_file)->toBeNull();
});

test('objek x-data editor ter-render utuh tanpa tanda kutip ganda di dalamnya', function () {
    $bank = editorBank();

    $html = $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $bank->id, 'no' => 1, 'tab' => 3]))
        ->assertStatus(200)
        ->getContent();

    $penanda = 'id="soalEditorRoot" x-data="';
    $awal = strpos($html, $penanda);
    expect($awal)->not->toBeFalse();

    // Nilai atribut HTML berhenti pada tanda kutip ganda pertama. Satu " di dalam
    // komentar objek Alpine memotong atributnya, komponen tidak terparse, dan
    // seluruh bindings editor mati tanpa pesan error yang terlihat.
    $mulai = $awal + strlen($penanda);
    $isi = substr($html, $mulai, strpos($html, '"', $mulai) - $mulai);

    expect($isi)->toStartWith('buatKomponenEditorSoal(')
        ->and($isi)->toContain('matchingPairs');

    $komponen = (string) file_get_contents(base_path('resources/js/cbt/banksoal/editor-component.js'));
    expect($komponen)->toContain('pasanganSeparuh')
        ->and($komponen)->toContain('togglePreviewKey')
        ->and($komponen)->toContain('tambahPasangan()')
        ->and($komponen)->toContain('uploadHotspotImage(event');
});

test('baris menjodohkan hanya separuh bila salah satu sisinya kosong', function () {
    $bank = editorBank();

    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $bank->id, 'no' => 1, 'tab' => 3]))
        ->assertStatus(200);

    // Membandingkan isi kiri dengan isi kanan akan menandai setiap pasangan benar
    // sebagai belum lengkap, dan validasi itu memblokir simpan semua butir menjodohkan.
    $komponen = (string) file_get_contents(base_path('resources/js/cbt/banksoal/editor-component.js'));
    expect($komponen)->toContain("const adaKiri = (p.kiri || '').trim() !== ''")
        ->and($komponen)->toContain("const adaKanan = (p.kanan || '').trim() !== ''");
});

test('pg kompleks dapat menghapus atau menambah opsi dengan batas minimal 3 opsi', function () {
    $bank = editorBank(['options_count' => 5]);

    $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.editor', ['id' => $bank->id, 'no' => 1, 'tab' => 2]))
        ->assertOk()
        ->assertSee('pg2OptionCount', false)
        ->assertSee('hapusOpsiPg2(', false)
        ->assertSee('tambahOpsiPg2()', false)
        ->assertSee('pg2MinOptions()', false);

    // 2 opsi terisi harus ditolak server
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 1,
            'jenis' => 2,
            'subtipe_pg2' => 'pgk',
            'soal' => '<p>PGK hanya 2 opsi</p>',
            'options' => ['A' => 'P-1', 'B' => 'P-2', 'C' => '', 'D' => '', 'E' => ''],
            'jawaban_benar_pg2' => ['A'],
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Soal PG Kompleks minimal memiliki 3 opsi yang terisi.');

    // 3 opsi terisi diperbolehkan
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $bank->id,
            'nomor_soal' => 1,
            'jenis' => 2,
            'subtipe_pg2' => 'pgk',
            'soal' => '<p>PGK tepat 3 opsi</p>',
            'options' => ['A' => 'P-1', 'B' => 'P-2', 'C' => 'P-3', 'D' => '', 'E' => ''],
            'jawaban_benar_pg2' => ['A', 'C'],
        ])
        ->assertOk();

    // Opsi kosong (D, E) tidak ikut disimpan dan tidak tampil di halaman detail bank.
    $soal = Question::where('question_bank_id', $bank->id)->where('number', 1)->firstOrFail();
    expect(array_keys($soal->options))->toBe(['A', 'B', 'C']);

    $detailHtml = $this->actingAs($this->admin)
        ->get(route('cbt.question_banks.detail', $bank->id))
        ->assertOk()
        ->getContent();
    expect($detailHtml)->toContain('P-1')
        ->and($detailHtml)->toContain('P-3')
        ->and($detailHtml)->not->toContain('>D</span>')
        ->and($detailHtml)->not->toContain('>E</span>');
});
