<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\DapodikLog;
use App\Models\DapodikSetting;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Major;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\DatabaseBackupService;
use App\Services\DataCleanupService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'code' => 'SCH001',
        'name' => 'SMK Negeri 1 Contoh',
        'is_active' => true,
    ]);

    $this->academicYear = AcademicYear::create([
        'year' => '2026/2027',
        'name' => '2026/2027',
        'is_active' => true,
    ]);

    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->academicYear->id,
        'semester' => 'ganjil',
        'is_active' => true,
    ]);

    $this->adminUser = User::create([
        'name' => 'Administrator CBT',
        'username' => 'admin_test',
        'email' => 'admin@test.local',
        'password' => bcrypt('adminsecret123'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->studentUser = User::create([
        'name' => 'Siswa Test',
        'username' => 'siswa_test',
        'email' => 'siswa@test.local',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);
});

/*
|--------------------------------------------------------------------------
| Module 1: Pengaturan (Settings) Tests
|--------------------------------------------------------------------------
*/
test('admin can view and update application & school settings', function () {
    $response = $this->actingAs($this->adminUser)
        ->get(route('cbt.admin.setting.index'));

    $response->assertStatus(200);
    $response->assertSee('Pengaturan Aplikasi');
    $response->assertSee('absolute left-3 top-1/2', false);

    $postData = [
        'app_name' => 'Asesmen Sumatif Terpadu (AST)',
        'school_name' => 'SMA NEGERI 1 KUPANG',
        'npsn' => '50301234',
        'headmaster_name' => 'Dr. H. Ahmad Sudrajat, M.Pd',
        'proctor_name' => 'Randy Pratama, S.Kom',
        'academic_year_id' => $this->academicYear->id,
        'academic_semester_id' => $this->semester->id,
    ];

    $updateResponse = $this->actingAs($this->adminUser)
        ->post(route('cbt.admin.setting.update'), $postData);

    $updateResponse->assertRedirect();
    $updateResponse->assertSessionHas('success');

    $setting = AppSetting::instance();
    expect($setting->app_name)->toBe('Asesmen Sumatif Terpadu (AST)')
        ->and($setting->school_name)->toBe('SMA NEGERI 1 KUPANG')
        ->and($setting->npsn)->toBe('50301234')
        ->and($setting->headmaster_name)->toBe('Dr. H. Ahmad Sudrajat, M.Pd');
});

test('admin can upload settings asset file', function () {
    $file = UploadedFile::fake()->image('logo_sekolah.png', 100, 100);

    $response = $this->actingAs($this->adminUser)
        ->postJson(route('cbt.admin.setting.upload'), [
            'field' => 'logo_right',
            'file' => $file,
        ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'field' => 'logo_right',
    ]);

    $setting = AppSetting::instance();
    expect($setting->logo_right)->not->toBeNull();

    // Bersihkan artefak unggahan agar tidak menumpuk di public/uploads/settings.
    if ($setting->logo_right) {
        File::delete(public_path($setting->logo_right));
    }
});

/*
|--------------------------------------------------------------------------
| Module 2: Backup & Restore Tests
|--------------------------------------------------------------------------
*/
test('admin can view backup list and create a new database backup', function () {
    $response = $this->actingAs($this->adminUser)
        ->get(route('cbt.admin.backup.index'));

    $response->assertStatus(200);
    $response->assertSee('Backup');

    $createResponse = $this->actingAs($this->adminUser)
        ->post(route('cbt.admin.backup.create'));

    $createResponse->assertRedirect();
    $createResponse->assertSessionHas('success');

    $service = app(DatabaseBackupService::class);
    $backups = $service->getBackupsList();

    expect(count($backups))->toBeGreaterThan(0);

    // Clean up created file
    $first = $backups[0]['filename'];
    $service->deleteBackup($first);
});

test('non-admin role is blocked from accessing backup and cleanup', function () {
    $response = $this->actingAs($this->studentUser)
        ->get(route('cbt.admin.backup.index'));

    $response->assertStatus(403);

    $cleanupResponse = $this->actingAs($this->studentUser)
        ->get(route('cbt.admin.cleanup.index'));

    $cleanupResponse->assertStatus(403);
});

/*
|--------------------------------------------------------------------------
| Module 3: Integrasi Dapodik Tests
|--------------------------------------------------------------------------
*/
test('admin can view and configure dapodik integration settings', function () {
    $response = $this->actingAs($this->adminUser)
        ->get(route('cbt.admin.dapodik.index'));

    $response->assertStatus(200);
    $response->assertSee('Integrasi Web Service Dapodik');

    $saveResponse = $this->actingAs($this->adminUser)
        ->post(route('cbt.admin.dapodik.save_settings'), [
            'server_url' => 'http://192.168.1.100:5774',
            'npsn' => '69772544',
            'secret_token' => 'DAPO_SECRET_KEY_123',
            'semester_id' => '20261',
            'is_active' => '1',
            'auto_sync' => '1',
        ]);

    $saveResponse->assertRedirect();
    $saveResponse->assertSessionHas('success');

    $setting = DapodikSetting::instance();
    expect($setting->server_url)->toBe('http://192.168.1.100:5774')
        ->and($setting->npsn)->toBe('69772544')
        ->and($setting->is_active)->toBeTrue()
        ->and($setting->auto_sync)->toBeTrue();
});

test('dapodik sync records execution in dapodik_logs', function () {
    $setting = DapodikSetting::instance();
    $setting->update([
        'server_url' => 'http://localhost:5774',
        'npsn' => '69772544',
        'secret_token' => 'DAPO_SECRET_KEY_123',
        'is_active' => true,
    ]);

    Http::fake([
        '*/WebService/getGtk*' => Http::response(['rows' => [[
            'ptk_id' => 'PTK-SYNC-1',
            'nama' => 'Guru Sinkron',
            'nip' => '198701012010011001',
        ]]]),
    ]);

    $response = $this->actingAs($this->adminUser)
        ->post(route('cbt.admin.dapodik.sync'), [
            'entity' => 'gtk',
        ]);

    $response->assertRedirect();

    $log = DapodikLog::latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->entity)->toBe('gtk')
        ->and($log->status)->toBe('sukses')
        ->and($log->processed_count)->toBe(1);

    expect(Teacher::where('dapodik_id', 'PTK-SYNC-1')->exists())->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Module 4: Pembersihan Data (Cleanup) Tests
|--------------------------------------------------------------------------
*/
test('admin can view cleanup dashboard with accurate scopes', function () {
    $response = $this->actingAs($this->adminUser)
        ->get(route('cbt.admin.cleanup.index'));

    $response->assertStatus(200);
    $response->assertSee('Pusat Pembersihan');
    $response->assertSee('Data Hasil');
});

test('cleanup blocks execution when admin password is wrong', function () {
    $service = app(DataCleanupService::class);

    expect(fn () => $service->executeCleanup('hasil_ujian', 'wrongpassword', $this->adminUser))
        ->toThrow(Exception::class, 'Kata sandi administrator salah');
});

test('cleanup safely deletes selected scope while strictly protecting master tables', function () {
    $major = Major::create(['code' => 'RPL', 'name' => 'Rekayasa Perangkat Lunak']);
    $classroom = Classroom::create(['level' => '12', 'major_id' => $major->id, 'major' => 'RPL', 'name' => 'XII RPL 1']);
    $student = Student::create(['user_id' => $this->studentUser->id, 'classroom_id' => $classroom->id, 'nis' => '9901', 'name' => 'Budi']);
    $bank = QuestionBank::create(['code' => 'BNK-1', 'name' => 'Bank Soal 1']);
    $schedule = ExamSchedule::create([
        'question_bank_id' => $bank->id,
        'academic_year_id' => $this->academicYear->id,
        'academic_semester_id' => $this->semester->id,
        'title' => 'STS 1',
        'start_time' => Carbon::now()->subHour(),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 60,
    ]);

    // Create attempt
    ExamAttempt::create([
        'exam_schedule_id' => $schedule->id,
        'student_id' => $student->id,
        'status' => 'completed',
        'allocated_duration_minutes' => 60,
    ]);

    expect(ExamAttempt::count())->toBe(1);
    expect(Student::count())->toBe(1);
    expect(User::count())->toBeGreaterThanOrEqual(2);

    $service = app(DataCleanupService::class);
    $result = $service->executeCleanup('hasil_ujian', 'adminsecret123', $this->adminUser);

    expect($result['total_cleared'])->toBeGreaterThanOrEqual(1)
        ->and(ExamAttempt::count())->toBe(0) // Attempt is cleared
        ->and(Student::count())->toBe(1) // Student master data remains untouched!
        ->and(User::count())->toBeGreaterThanOrEqual(2); // Users preserved!
});
