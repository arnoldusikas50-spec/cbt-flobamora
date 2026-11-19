<?php

use App\Actions\Exam\MulaiUjianAction;
use App\Enums\QuestionType;
use App\Models\Classroom;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use App\Support\Agama;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return array{0: User, 1: Student}
 */
function penggunaSiswaAgama(string $agama, string $nis, string $username): array
{
    $user = User::create([
        'name' => 'Siswa '.$agama,
        'username' => $username,
        'email' => $username.'@sekolah.sch.id',
        'password' => bcrypt('rahasia123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    $student = Student::create([
        'user_id' => $user->id,
        'nis' => $nis,
        'name' => 'Siswa '.$agama,
        'religion' => $agama,
    ]);

    return [$user, $student];
}

/**
 * @return array{0: QuestionBank, 1: ExamSchedule, 2: Classroom}
 */
function bankUjianAgama(?string $kodeAgama, string $judul, string $kodeBank): array
{
    $classroom = Classroom::create([
        'name' => 'X-'.$kodeBank,
        'level' => '10',
    ]);

    $bank = QuestionBank::create([
        'code' => $kodeBank,
        'name' => $judul,
        'soal_agama' => $kodeAgama,
        'classrooms_scope' => [$classroom->id],
        'total_questions' => 1,
        'total_displayed' => 1,
        'is_active' => true,
    ]);

    Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => QuestionType::SINGLE_CHOICE,
        'number' => 1,
        'tampilkan' => true,
        'content' => 'Butir '.$judul,
        'options' => ['A' => 'Satu', 'B' => 'Dua'],
        'answer_key' => 'A',
    ]);

    $schedule = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'title' => $judul,
        'start_time' => now()->subMinutes(5),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'require_token' => false,
        'status' => 'active',
    ]);

    return [$bank, $schedule, $classroom];
}

it('menormalkan ejaan agama dari dapodik, master, dan bank soal', function () {
    expect(Agama::kode('Katholik'))->toBe('KATOLIK')
        ->and(Agama::kode('Katolik'))->toBe('KATOLIK')
        ->and(Agama::kode('KRISTEN'))->toBe('KRISTEN')
        ->and(Agama::kode('Khonghucu'))->toBe('KONGHUCU')
        ->and(Agama::kode('Lainnya'))->toBeNull()
        ->and(Agama::cocok('ISLAM', 'Islam'))->toBeTrue()
        ->and(Agama::cocok('KATOLIK', 'Katholik'))->toBeTrue()
        ->and(Agama::cocok('ISLAM', 'Kristen'))->toBeFalse()
        ->and(Agama::cocok(null, 'Islam'))->toBeTrue()
        ->and(Agama::cocok('-', 'Islam'))->toBeTrue();
});

it('hanya menampilkan jadwal agama yang cocok pada daftar siswa', function () {
    [$bank, $schedule, $classroom] = bankUjianAgama('KATOLIK', 'Ujian Agama Katolik', 'AGM-KAT');

    [$katolikUser, $katolik] = penggunaSiswaAgama('Katholik', '7101', 'siswa_katolik');
    [$islamUser, $islam] = penggunaSiswaAgama('Islam', '7102', 'siswa_islam');

    $katolik->update(['classroom_id' => $classroom->id]);
    $islam->update(['classroom_id' => $classroom->id]);

    $response = $this->actingAs($katolikUser)->get(route('cbt.siswa.jadwal'));
    $response->assertOk();
    expect($response->viewData('jadwalSaya')->pluck('id')->all())->toContain($schedule->id);

    $response = $this->actingAs($islamUser)->get(route('cbt.siswa.jadwal'));
    $response->assertOk();
    expect($response->viewData('jadwalSaya')->pluck('id')->all())->not->toContain($schedule->id);
});

it('menolak memulai ujian agama lain dan menerima agama yang cocok', function () {
    [$bank, $schedule, $classroom] = bankUjianAgama('KATOLIK', 'Ujian Agama Katolik', 'AGM-KAT');

    [$katolikUser, $katolik] = penggunaSiswaAgama('Katholik', '7201', 'siswa_katolik_start');
    [, $islam] = penggunaSiswaAgama('Islam', '7202', 'siswa_islam_start');

    $katolik->update(['classroom_id' => $classroom->id]);
    $islam->update(['classroom_id' => $classroom->id]);

    $action = app(MulaiUjianAction::class);

    expect(fn () => $action->execute($schedule, $islam))
        ->toThrow(InvalidArgumentException::class);

    $attempt = $action->execute($schedule, $katolik);

    expect($attempt->exists)->toBeTrue()
        ->and($attempt->question_order_seed)->toHaveCount(1);
});

it('membiarkan bank umum dipakai siswa dari agama mana pun', function () {
    [$bank, $schedule, $classroom] = bankUjianAgama(null, 'Ujian Umum', 'AGM-UMUM');

    [, $islam] = penggunaSiswaAgama('Islam', '7301', 'siswa_islam_umum');
    $islam->update(['classroom_id' => $classroom->id]);

    $attempt = app(MulaiUjianAction::class)->execute($schedule, $islam);

    expect($attempt->exists)->toBeTrue()
        ->and($attempt->question_order_seed)->toHaveCount(1);
});

it('menyembunyikan jadwal agama lain dari API siswa', function () {
    [$bank, $schedule, $classroom] = bankUjianAgama('KATOLIK', 'Ujian Agama Katolik', 'AGM-API');

    [$islamUser, $islam] = penggunaSiswaAgama('Islam', '7401', 'siswa_islam_api');
    $islam->update(['classroom_id' => $classroom->id]);

    $response = $this->withHeader('Authorization', 'Bearer '.$islamUser->generateApiToken())
        ->getJson(route('cbt.api.jadwal'));

    $response->assertOk();

    expect(collect($response->json('data'))->pluck('id')->all())->not->toContain($schedule->id);
});
