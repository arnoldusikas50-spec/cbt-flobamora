<?php

use App\Models\CapaianPembelajaran;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Quality',
        'username' => 'adminquality',
        'email' => 'adminquality@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->guru = User::create([
        'name' => 'Guru Quality',
        'username' => 'guruquality',
        'email' => 'guruquality@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'guru',
        'is_active' => true,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-QUAL-01',
        'name' => 'Bank Soal Kualitas',
        'level' => '10',
        'total_questions' => 0,
        'is_active' => true,
    ]);

    // 3 soal PG dengan jawaban berbeda untuk analisis butir
    $this->qEasy = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => 'Soal mudah (semua benar)',
        'options' => ['A' => 'Benar', 'B' => 'Salah'],
        'answer_key' => 'A',
        'weight' => 1.0,
    ]);
    $this->qMedium = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 2,
        'content' => 'Soal sedang',
        'options' => ['A' => 'Benar', 'B' => 'Salah'],
        'answer_key' => 'A',
        'weight' => 1.0,
    ]);
    $this->qHard = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 3,
        'content' => 'Soal sulit (semua salah)',
        'options' => ['A' => 'Benar', 'B' => 'Salah'],
        'answer_key' => 'B',
        'weight' => 1.0,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Analisis Butir',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    // Buat 10 siswa dengan pola jawaban yang bervariasi untuk analisis daya beda
    for ($i = 1; $i <= 10; $i++) {
        $siswa = Student::create([
            'user_id' => User::create([
                'name' => "Siswa Quality {$i}",
                'username' => "siswaqual{$i}",
                'email' => "siswaqual{$i}@sekolah.sch.id",
                'password' => bcrypt('secret'),
                'role' => 'siswa',
                'is_active' => true,
            ])->id,
            'nis' => "930{$i}",
            'participant_number' => "PESERTA-QUAL-0{$i}",
            'name' => "Siswa Quality {$i}",
        ]);

        $attempt = ExamAttempt::create([
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $siswa->id,
            'started_at' => Carbon::now()->subMinutes(30),
            'allocated_duration_minutes' => 60,
            'status' => 'completed',
            'completed_at' => Carbon::now()->subMinutes(20),
        ]);

        // Siswa 1-7 (kelompok atas) benar soal 1 & 2, salah soal 3
        // Siswa 8-10 (kelompok bawah) benar soal 1, salah soal 2 & 3
        $benarQ1 = true;
        $benarQ2 = $i <= 7;
        $benarQ3 = $i <= 7;

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $this->qEasy->id,
            'answer' => 'A',
            'score' => $benarQ1 ? 1.0 : 0.0,
            'is_correct' => $benarQ1,
        ]);
        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $this->qMedium->id,
            'answer' => 'A',
            'score' => $benarQ2 ? 1.0 : 0.0,
            'is_correct' => $benarQ2,
        ]);
        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $this->qHard->id,
            'answer' => 'B',
            'score' => $benarQ3 ? 1.0 : 0.0,
            'is_correct' => $benarQ3,
        ]);
    }
});

test('summary quality dashboard returns bank stats', function () {
    QuestionBank::create([
        'code' => 'BANK-QUAL-02',
        'name' => 'Bank Soal Lain',
        'level' => '11',
        'total_questions' => 0,
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)
        ->getJson(route('cbt.quality.summary'));

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total_banks', 2)
        ->assertJsonPath('data.total_questions', 3);
});

test('item analysis per schedule returns difficulty & discrimination', function () {
    $response = $this->actingAs($this->admin)
        ->getJson(route('cbt.quality.item_analysis', ['scheduleId' => $this->schedule->id]));

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total_students', 10)
        ->assertJsonCount(3, 'data.items');

    // Soal 1: semua 10 siswa benar → TK = 1.0 (Mudah), DB = 0
    $q1 = collect($response->json('data.items'))->firstWhere('number', 1);
    expect((float) $q1['tingkat_kesukaran']['index'])->toBe(1.0)
        ->and($q1['tingkat_kesukaran']['category'])->toBe('Mudah')
        ->and((float) $q1['daya_beda']['index'])->toBe(0.0);

    // Soal 2: 7 dari 10 benar → TK = 0.7 (Sedang), DB = (7-0)/7 = 1.0 (Sangat Baik)
    $q2 = collect($response->json('data.items'))->firstWhere('number', 2);
    expect((float) $q2['tingkat_kesukaran']['index'])->toBe(0.7)
        ->and($q2['tingkat_kesukaran']['category'])->toBe('Sedang')
        ->and((float) $q2['daya_beda']['index'])->toBe(1.0);

    // Soal 3: 7 dari 10 benar → TK = 0.7 (Sedang), DB = 1.0 (Sangat Baik)
    $q3 = collect($response->json('data.items'))->firstWhere('number', 3);
    expect((float) $q3['tingkat_kesukaran']['index'])->toBe(0.7)
        ->and($q3['tingkat_kesukaran']['category'])->toBe('Sedang')
        ->and((float) $q3['daya_beda']['index'])->toBe(1.0);
});

test('item analysis rejects schedule without completed attempts', function () {
    $emptySchedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Kosong',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    $response = $this->actingAs($this->admin)
        ->getJson(route('cbt.quality.item_analysis', ['scheduleId' => $emptySchedule->id]));

    $response->assertStatus(422)
        ->assertJsonPath('success', false);
});

test('duplikasi deteksi returns duplicate groups', function () {
    // Buat 2 soal dengan konten identik di bank berbeda
    $bank2 = QuestionBank::create([
        'code' => 'BANK-QUAL-02',
        'name' => 'Bank Duplikat',
        'level' => '10',
        'total_questions' => 0,
        'is_active' => true,
    ]);

    Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 10,
        'content' => '<p>Ini adalah konten soal yang identik untuk tes duplikasi</p>',
        'answer_key' => 'A',
    ]);
    Question::create([
        'question_bank_id' => $bank2->id,
        'question_type' => 'pg',
        'number' => 20,
        'content' => '<p>Ini adalah konten soal yang identik untuk tes duplikasi</p>',
        'answer_key' => 'B',
    ]);

    $response = $this->actingAs($this->admin)
        ->getJson(route('cbt.quality.duplikasi'));

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.duplicate_groups', 1)
        ->assertJsonPath('data.duplicate_questions', 2);
});

test('rehash-bank verifies fingerprints', function () {
    Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 30,
        'content' => '<p>Soal untuk rehash test</p>',
        'answer_key' => 'A',
    ]);

    $response = $this->actingAs($this->admin)
        ->post(route('cbt.quality.rehash_bank', ['bankId' => $this->bank->id]));

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.rehashed', 4); // 3 existing + 1 new
});

test('capaian pembelajaran CRUD', function () {
    // Create
    $create = $this->actingAs($this->admin)
        ->post(route('cbt.quality.capaian.store'), [
            'kode' => 'CP-001',
            'deskripsi' => 'Mampu menjelaskan konsep dasar',
            'tingkat' => 'C2',
        ]);
    $create->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.kode', 'CP-001');

    // Index
    $index = $this->actingAs($this->admin)
        ->getJson(route('cbt.quality.capaian.index'));

    $index->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.data.0.kode', 'CP-001');

    // Delete
    $cp = CapaianPembelajaran::first();
    $delete = $this->actingAs($this->admin)
        ->delete(route('cbt.quality.capaian.destroy', ['id' => $cp->id]));
    $delete->assertStatus(200)
        ->assertJsonPath('success', true);

    expect(CapaianPembelajaran::count())->toBe(0);
});

test('capaian pembelajaran baru dengan id=0 dari form tetap tersimpan', function () {
    $this->actingAs($this->admin)
        ->post(route('cbt.quality.capaian.store'), [
            'id' => '0',
            'kode' => 'CP-BARU-01',
            'deskripsi' => 'CP baru dari form tambah',
            'fase' => 'E',
            'tingkat' => '10',
        ])
        ->assertStatus(201)
        ->assertJsonPath('success', true);
});

test('master CP ganda ditolak saat disimpan', function () {
    $data = [
        'kode' => 'CP-GANDA-01',
        'deskripsi' => 'Mampu menjelaskan konsep dasar',
        'fase' => 'E',
        'tingkat' => '10',
    ];

    $this->actingAs($this->admin)
        ->post(route('cbt.quality.capaian.store'), $data)
        ->assertStatus(201);

    $res = $this->actingAs($this->admin)
        ->postJson(route('cbt.quality.capaian.store'), [
            'kode' => 'CP-GANDA-02',
            'deskripsi' => "  MAMPU menjelaskan   konsep dasar ",
            'fase' => 'E',
            'tingkat' => '10',
        ])
        ->assertStatus(422);

    expect($res->json('errors.deskripsi.0'))->toContain('CP-GANDA-01');

    expect(CapaianPembelajaran::master()->count())->toBe(1);
});

test('capaian pembelajaran export dan import excel', function () {
    $mapel = Subject::create(['code' => 'EKO', 'name' => 'Ekonomi', 'short_name' => 'EKO']);

    CapaianPembelajaran::create([
        'kode' => 'CP-EKO-E-001',
        'mapel_id' => $mapel->id,
        'fase' => 'E',
        'tingkat' => '10',
        'deskripsi' => 'CP lama',
    ]);

    $export = $this->actingAs($this->admin)->get(route('cbt.quality.capaian.export'));
    $export->assertOk();
    expect($export->headers->get('content-disposition'))->toContain('capaian-pembelajaran.xlsx');

    $this->actingAs($this->admin)->get(route('cbt.quality.capaian.template'))->assertOk();

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['Kode CP', 'Mata Pelajaran', 'Fase', 'Kelas', 'Elemen CP', 'Deskripsi', 'Sumber Regulasi'],
        ['CP-EKO-E-001', 'Ekonomi', 'E', '10', 'Pasar', 'CP diperbarui dari Excel', 'Permendikbudristek 56/2022'],
        ['', 'EKO', 'E', '10', 'Bilangan', 'CP baru dari Excel', ''],
        ['CP-X-F-009', 'Mapel Tidak Ada', 'F', '11', '', 'Harus dilewati', ''],
    ], null, 'A1');
    $path = tempnam(sys_get_temp_dir(), 'cp').'.xlsx';
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($path);
    $upload = new UploadedFile($path, 'cp.xlsx', null, null, true);

    $import = $this->actingAs($this->admin)
        ->post(route('cbt.quality.capaian.import'), ['file_cp' => $upload], ['Accept' => 'application/json']);
    $import->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('total', 2)
        ->assertJsonPath('baru', 1)
        ->assertJsonPath('diperbarui', 1)
        ->assertJsonPath('dilewati', 1);

    expect(CapaianPembelajaran::query()->master()->count())->toBe(2);
    $lama = CapaianPembelajaran::query()->master()->where('kode', 'CP-EKO-E-001')->first();
    expect($lama->deskripsi)->toBe('CP diperbarui dari Excel');
    expect(CapaianPembelajaran::query()->master()->where('kode', '!=', 'CP-EKO-E-001')->value('kode'))
        ->toStartWith('CP-EKO-E-');

    @unlink($path);
});

test('impor excel melewati master CP ganda', function () {
    $mapel = Subject::create(['code' => 'EKO', 'name' => 'Ekonomi', 'short_name' => 'EKO']);

    CapaianPembelajaran::create([
        'kode' => 'CP-EKO-E-001',
        'mapel_id' => $mapel->id,
        'fase' => 'E',
        'tingkat' => '10',
        'deskripsi' => 'Mampu menjelaskan konsep dasar',
    ]);

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['Kode CP', 'Mata Pelajaran', 'Fase', 'Kelas', 'Elemen CP', 'Deskripsi', 'Sumber Regulasi'],
        ['CP-EKO-E-002', 'Ekonomi', 'E', '10', 'Konsep', '  mampu MENJELASKAN   konsep dasar ', ''],
        ['CP-EKO-E-003', 'Ekonomi', 'E', '10', 'Konsep', 'CP unik dari Excel', ''],
    ], null, 'A1');
    $path = tempnam(sys_get_temp_dir(), 'cp').'.xlsx';
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($path);
    $upload = new UploadedFile($path, 'cp-ganda.xlsx', null, null, true);

    $import = $this->actingAs($this->admin)
        ->post(route('cbt.quality.capaian.import'), ['file_cp' => $upload], ['Accept' => 'application/json']);

    $import->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('total', 1)
        ->assertJsonPath('baru', 1)
        ->assertJsonPath('dilewati', 1);

    expect($import->json('errors.0'))->toContain('Master CP ganda');
    expect(CapaianPembelajaran::query()->master()->count())->toBe(2);
    expect(CapaianPembelajaran::query()->master()->where('deskripsi', 'CP unik dari Excel')->exists())->toBeTrue();

    @unlink($path);
});

test('capaian pembelajaran bulk delete melewati CP yang dipakai', function () {
    $cp1 = CapaianPembelajaran::create(['kode' => 'CP-BULK-001', 'deskripsi' => 'CP satu']);
    $cp2 = CapaianPembelajaran::create(['kode' => 'CP-BULK-002', 'deskripsi' => 'CP dua']);
    $cp3 = CapaianPembelajaran::create(['kode' => 'CP-BULK-003', 'deskripsi' => 'CP tiga']);

    // cp3 dipakai soal -> harus dilewati
    Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 40,
        'content' => 'Soal terkait CP',
        'answer_key' => 'A',
        'tujuan_pembelajaran_id' => $cp3->id,
    ]);

    $response = $this->actingAs($this->admin)
        ->post(route('cbt.quality.capaian.bulk_delete'), ['ids' => [$cp1->id, $cp2->id, $cp3->id]]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('dihapus', 2)
        ->assertJsonPath('dilewati', 1);

    expect(CapaianPembelajaran::query()->master()->pluck('id')->all())->toBe([$cp3->id]);
});

test('quality routes require authentication', function () {
    $this->get(route('cbt.quality.summary'))->assertStatus(302);
    $this->get(route('cbt.quality.item_analysis', ['scheduleId' => $this->schedule->id]))->assertStatus(302);
    $this->get(route('cbt.quality.duplikasi'))->assertStatus(302);
});
