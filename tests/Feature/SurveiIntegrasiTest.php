<?php

use App\Actions\Exam\MulaiUjianAction;
use App\Actions\Exam\SelesaiBagianAction;
use App\Actions\Exam\SimpanJawabanAction;
use App\Enums\QuestionType;
use App\Models\ExamSchedule;
use App\Models\ExamScheduleSection;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\RincianJawabanService;
use App\Services\ScoringRecalculator;
use App\Services\ScoringService;
use App\Services\SurveiProfilService;
use App\Support\SurveiDimensi;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('scoring service never grades survey question types as right or wrong', function () {
    $scoring = app(ScoringService::class);

    foreach (QuestionType::surveyTypes() as $type) {
        $result = $scoring->skorSoal($type, 'D', 'D');
        expect($result['skor'])->toBe(0.0)
            ->and($result['is_correct'])->toBeFalse();
    }
});

test('integrated survey and regular schedule runs with independent timers and isolates exam score', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-29 08:00:00'));

    $subject = Subject::create(['code' => 'EKO', 'name' => 'Ekonomi']);
    $student = Student::create([
        'nis' => '2026001',
        'name' => 'Budi Santoso',
    ]);

    $surveyBank = QuestionBank::create([
        'code' => 'SULINGJAR-2026',
        'name' => 'Survei Lingkungan Belajar 2026',
        'kategori_bank' => SurveiDimensi::KATEGORI_SULINGJAR,
        'is_active' => true,
    ]);

    $s1 = Question::create([
        'question_bank_id' => $surveyBank->id,
        'question_type' => QuestionType::LIKERT,
        'number' => 1,
        'content' => 'Guru menjelaskan materi dengan mudah dipahami.',
        'options' => SurveiDimensi::presetOpsi()['likert'],
        'dimensi_survei' => 'kualitas_pembelajaran',
        'arah_pernyataan' => 'positif',
        'answer_key' => null,
        'tampilkan' => true,
    ]);

    $s2 = Question::create([
        'question_bank_id' => $surveyBank->id,
        'question_type' => QuestionType::LIKERT,
        'number' => 2,
        'content' => 'Saya merasa takut mengalami perundungan di sekolah.',
        'options' => SurveiDimensi::presetOpsi()['likert'],
        'dimensi_survei' => 'iklim_keamanan',
        'arah_pernyataan' => 'negatif',
        'answer_key' => null,
        'tampilkan' => true,
    ]);

    $s3 = Question::create([
        'question_bank_id' => $surveyBank->id,
        'question_type' => QuestionType::YA_TIDAK,
        'number' => 3,
        'content' => 'Apakah sekolah memiliki pojok baca?',
        'options' => SurveiDimensi::presetOpsi()['ya_tidak'],
        'dimensi_survei' => 'lingkungan_fasilitas',
        'arah_pernyataan' => 'positif',
        'answer_key' => null,
        'tampilkan' => true,
    ]);

    $ekoBank = QuestionBank::create([
        'code' => 'EKO-X-2026',
        'name' => 'Ujian Ekonomi X',
        'subject_id' => $subject->id,
        'kategori_bank' => SurveiDimensi::KATEGORI_REGULER,
        'kkm' => 75,
        'is_active' => true,
    ]);

    $e1 = Question::create([
        'question_bank_id' => $ekoBank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'content' => 'Apa hukum permintaan?',
        'options' => ['A' => 'Harga naik permintaan turun', 'B' => 'Harga naik permintaan naik'],
        'answer_key' => ['A'],
        'weight' => 1,
        'tampilkan' => true,
    ]);

    $schedule = ExamSchedule::create([
        'question_bank_id' => $ekoBank->id,
        'title' => 'Ekonomi',
        'start_time' => now()->subMinutes(10),
        'end_time' => now()->addHours(3),
        'duration_minutes' => 60,
        'randomize_questions' => false,
        'randomize_options' => false,
        'require_token' => false,
        'status' => 'active',
    ]);

    ExamScheduleSection::create([
        'exam_schedule_id' => $schedule->id,
        'question_bank_id' => $surveyBank->id,
        'urutan' => 0, // sebelum ujian utama
        'duration_minutes' => 20,
        'randomize_questions' => false,
        'wajib_selesai' => true,
        'is_active' => true,
    ]);

    $attempt = (new MulaiUjianAction)->execute($schedule, $student);

    // Pastikan 2 bagian terbentuk: Sulingjar aktif (20m), Ekonomi belum mulai (60m)
    $sections = $attempt->sections()->orderBy('urutan')->get();
    expect($sections)->toHaveCount(2)
        ->and($sections[0]->status)->toBe('in_progress')
        ->and($sections[0]->allocated_duration_minutes)->toBe(20)
        ->and($sections[1]->status)->toBe('not_started')
        ->and($sections[1]->allocated_duration_minutes)->toBe(60)
        ->and($sections[1]->started_at)->toBeNull();

    // Siswa menjawab Sulingjar (s1=D/4 positif -> 4, s2=A/1 negatif -> reverse menjadi 4)
    $simpan = app(SimpanJawabanAction::class);

    // M3: siswa tidak boleh mengirim jawaban soal Ekonomi saat masih di bagian Sulingjar
    expect(fn () => $simpan->execute($attempt, $e1->id, 'A'))
        ->toThrow(InvalidArgumentException::class);

    $simpan->execute($attempt, $s1->id, 'D');
    $simpan->execute($attempt, $s2->id, 'A');
    $simpan->execute($attempt, $s3->id, 'A'); // Tidak — tidak boleh menurunkan rata-rata indeks 1-4!

    // Simulasikan 12 menit berlalu, lalu siswa menyelesaikan Sulingjar
    Carbon::setTestNow(now()->addMinutes(12));
    $transition = (new SelesaiBagianAction)->execute($attempt, $sections[0]);

    expect($transition['finished_exam'])->toBeFalse()
        ->and($transition['next_section']->isMainExam())->toBeTrue()
        ->and($transition['next_section']->getRemainingSeconds())->toBe(60 * 60);

    // Siswa menjawab soal Ekonomi dengan benar (A) lalu menyelesaikan ujian utama
    $simpan->execute($attempt, $e1->id, 'A');
    $finish = (new SelesaiBagianAction)->execute($attempt, $transition['next_section']);

    expect($finish['finished_exam'])->toBeTrue();
    $result = $finish['result'];

    // Nilai Ekonomi harus 100.00 dan total_questions hanya menghitung 1 soal kognitif (bukan 3!)
    expect($result->total_questions)->toBe(1)
        ->and($result->total_answered)->toBe(1)
        ->and($result->total_correct)->toBe(1)
        ->and((float) $result->final_score)->toBe(100.0)
        ->and($result->is_passed)->toBeTrue();

    // K2: ScoringRecalculator tidak boleh memasukkan butir survei saat hitung ulang jadwal
    $recalculated = app(ScoringRecalculator::class)->recalculateAttempt($attempt->fresh(['answers.question', 'examSchedule.questionBank']));
    expect($recalculated->total_questions)->toBe(1)
        ->and($recalculated->total_answered)->toBe(1)
        ->and($recalculated->total_correct)->toBe(1)
        ->and((float) $recalculated->final_score)->toBe(100.0);

    // K4: RincianJawabanService tidak boleh menampilkan butir survei di layar koreksi guru
    $rincian = app(RincianJawabanService::class)->untukAttempt($attempt->fresh(['answers.question']));
    expect($rincian)->toHaveCount(1)
        ->and($rincian[0]['question_id'])->toBe($e1->id);

    // Profil Sulingjar menghitung reverse coding dengan benar (keduanya rata-rata 4.0)
    // dan butir Ya/Tidak dilaporkan terpisah tanpa memengaruhi rata-rata indeks Likert/Frekuensi.
    $profil = app(SurveiProfilService::class)->ringkasanJadwalBank($schedule, $surveyBank);
    expect($profil['total_responden'])->toBe(1)
        ->and($profil['rata_keseluruhan'])->toBe(4.0)
        ->and($profil['indikator_ya_tidak'])->toHaveCount(1)
        ->and($profil['indikator_ya_tidak'][0]['persen_ya'])->toBe(0.0);
    $byDim = collect($profil['dimensi'])->keyBy('kode');
    expect($byDim->has('lingkungan_fasilitas'))->toBeFalse()
        ->and($byDim['kualitas_pembelajaran']['rata_rata'])->toBe(4.0)
        ->and($byDim['iklim_keamanan']['rata_rata'])->toBe(4.0);
});

test('survey report route restricts pengawas and allows admin', function () {
    $subject = Subject::create(['code' => 'EKO', 'name' => 'Ekonomi']);
    $bank = QuestionBank::create([
        'code' => 'EKO-RBAC',
        'name' => 'Ekonomi RBAC',
        'subject_id' => $subject->id,
        'kategori_bank' => SurveiDimensi::KATEGORI_REGULER,
        'is_active' => true,
    ]);
    $schedule = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => 'Ekonomi RBAC',
        'start_time' => now()->subMinute(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'status' => 'active',
    ]);

    $pengawas = User::factory()->create(['role' => 'pengawas', 'is_active' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($pengawas)
        ->get(route('cbt.admin.jadwal.laporan_survei', $schedule->id))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('cbt.admin.jadwal.laporan_survei', $schedule->id))
        ->assertOk();
});
