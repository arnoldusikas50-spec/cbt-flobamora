<?php

use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\QuestionBank;
use App\Models\Teacher;
use App\Models\User;
use App\Policies\ExamResultPolicy;
use App\Policies\ExamSchedulePolicy;
use App\Policies\QuestionBankPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function qbPolicyUser(string $role, ?int $teacherId = null): User
{
    $user = User::create([
        'name' => 'Uji '.$role,
        'username' => 'uji'.$role.uniqid(),
        'email' => 'uji'.uniqid().'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);

    if ($teacherId !== null) {
        Teacher::create([
            'user_id' => $user->id,
            'name' => 'Guru '.$role,
            'nip' => (string) random_int(100000, 999999),
        ]);
    }

    return $user->fresh('teacher');
}

test('QuestionBankPolicy: admin/panitia bebas, guru hanya bank miliknya', function () {
    $guruA = qbPolicyUser('guru', 1);
    $guruB = qbPolicyUser('guru', 1);
    $admin = qbPolicyUser('admin');
    $panitia = qbPolicyUser('panitia');
    $siswa = qbPolicyUser('siswa');

    $bankA = QuestionBank::create([
        'code' => 'BANK-A-'.uniqid(), 'name' => 'Bank A', 'teacher_id' => $guruA->teacher->id,
    ]);
    $bankB = QuestionBank::create([
        'code' => 'BANK-B-'.uniqid(), 'name' => 'Bank B', 'teacher_id' => $guruB->teacher->id,
    ]);

    $policy = app(QuestionBankPolicy::class);

    expect($policy->view($guruA, $bankA))->toBeTrue()
        ->and($policy->view($guruA, $bankB))->toBeFalse()
        ->and($policy->update($guruB, $bankB))->toBeTrue()
        ->and($policy->view($admin, $bankB))->toBeTrue()
        ->and($policy->delete($panitia, $bankA))->toBeTrue()
        ->and($policy->view($siswa, $bankA))->toBeFalse()
        ->and($policy->view(null, $bankA))->toBeFalse();
});

test('ExamSchedulePolicy dan ExamResultPolicy mengikuti pemilik bank soal', function () {
    $guruA = qbPolicyUser('guru', 1);
    $guruB = qbPolicyUser('guru', 1);

    $bankA = QuestionBank::create([
        'code' => 'BANK-S-'.uniqid(), 'name' => 'Bank S', 'teacher_id' => $guruA->teacher->id,
    ]);
    $schedule = ExamSchedule::create([
        'question_bank_id' => $bankA->id,
        'title' => 'Ujian S',
        'start_time' => now(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
    ]);

    $sp = app(ExamSchedulePolicy::class);
    expect($sp->milik($guruA, $schedule))->toBeTrue()
        ->and($sp->milik($guruB, $schedule))->toBeFalse()
        ->and($sp->milik(null, $schedule))->toBeFalse();

    $siswaUser = qbPolicyUser('siswa');
    $siswa = \App\Models\Student::create([
        'user_id' => $siswaUser->id,
        'name' => 'Siswa Uji',
        'nis' => 'NIS-'.uniqid(),
        'nisn' => 'NISN-'.uniqid(),
    ]);
    $attempt = \App\Models\ExamAttempt::create([
        'exam_schedule_id' => $schedule->id,
        'student_id' => $siswa->id,
        'status' => 'completed',
        'allocated_duration_minutes' => 60,
        'started_at' => now(),
    ]);

    $result = ExamResult::create([
        'exam_attempt_id' => $attempt->id,
        'student_id' => $siswa->id,
        'exam_schedule_id' => $schedule->id,
        'total_questions' => 10,
    ]);

    $rp = app(ExamResultPolicy::class);
    expect($rp->update($guruA, $result))->toBeTrue()
        ->and($rp->update($guruB, $result))->toBeFalse()
        ->and($rp->view($guruA, $result))->toBeTrue()
        ->and($rp->view(null, $result))->toBeFalse();
});

test('trait MenjagaBankSoal menolak guru lain lewat bankBerwenang', function () {
    $guruA = qbPolicyUser('guru', 1);
    $guruB = qbPolicyUser('guru', 1);

    $bankA = QuestionBank::create([
        'code' => 'BANK-T-'.uniqid(), 'name' => 'Bank T', 'teacher_id' => $guruA->teacher->id,
    ]);

    $guard = new class extends \App\Http\Controllers\Controller
    {
        use \App\Http\Controllers\Concerns\MenjagaBankSoal;

        public function coba(int $id): QuestionBank
        {
            return $this->bankBerwenang($id);
        }
    };

    $this->actingAs($guruA);
    expect($guard->coba($bankA->id)->id)->toBe($bankA->id);

    $this->actingAs($guruB);
    $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    $guard->coba($bankA->id);
});
