<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Major;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $teacherUser;

    protected Teacher $teacher;

    protected User $studentUser;

    protected Student $student;

    protected Classroom $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Super Administrator',
            'username' => 'superadmin',
            'email' => 'admin@cbt.local',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->teacherUser = User::create([
            'name' => 'GURU MATEMATIKA',
            'username' => 'gurumat',
            'email' => 'gurumat@cbt.local',
            'password' => Hash::make('password123'),
            'role' => 'guru',
            'is_active' => true,
            'current_session_id' => 'session_guru_123',
        ]);

        $this->teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'name' => 'GURU MATEMATIKA',
            'nip' => '198501012010011001',
            'email' => 'gurumat@cbt.local',
        ]);

        $major = Major::create([
            'code' => 'MIPA',
            'name' => 'Matematika dan IPA',
        ]);

        $this->classroom = Classroom::create([
            'level' => '10',
            'major_id' => $major->id,
            'major' => 'MIPA',
            'name' => 'X MIPA 1',
        ]);

        $this->studentUser = User::create([
            'name' => 'AHMAD SISWA',
            'username' => '1001',
            'email' => '1001@siswa.cbt',
            'password' => Hash::make('1001'),
            'role' => 'siswa',
            'is_active' => true,
            'current_session_id' => 'session_siswa_456',
            'api_token' => hash('sha256', 'token-exam-browser-lama'),
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'classroom_id' => $this->classroom->id,
            'nis' => '1001',
            'participant_number' => 'PES-1001',
            'name' => 'AHMAD SISWA',
            'gender' => 'L',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 1. User Administrator Tests
    |--------------------------------------------------------------------------
    */
    public function test_admin_can_view_administrator_list(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('cbt.admin.users.admin.index'));

        $response->assertOk();
        $response->assertSee('Manajemen User Administrator');
        $response->assertSee('Super Administrator');
    }

    public function test_admin_can_create_new_administrator(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('cbt.admin.users.admin.store'), [
            'name' => 'Admin Baru',
            'username' => 'adminbaru',
            'email' => 'adminbaru@cbt.local',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('cbt.admin.users.admin.index'));
        $this->assertDatabaseHas('users', [
            'username' => 'adminbaru',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_toggle_active_status_and_cannot_toggle_self(): void
    {
        $this->actingAs($this->admin);

        $otherAdmin = User::create([
            'name' => 'Second Admin',
            'username' => 'secadmin',
            'email' => 'secadmin@cbt.local',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Toggle other admin to inactive
        $response = $this->post(route('cbt.admin.users.admin.toggle_status', $otherAdmin->id));
        $response->assertRedirect(route('cbt.admin.users.admin.index'));
        $this->assertFalse($otherAdmin->fresh()->is_active);

        // Cannot toggle self
        $selfResponse = $this->post(route('cbt.admin.users.admin.toggle_status', $this->admin->id));
        $selfResponse->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_admin_can_change_admin_password(): void
    {
        $this->actingAs($this->admin);

        $otherAdmin = User::create([
            'name' => 'Target Admin',
            'username' => 'targetadmin',
            'email' => 'targetadmin@cbt.local',
            'password' => Hash::make('oldpassword'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->post(route('cbt.admin.users.admin.change_password', $otherAdmin->id), [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect(route('cbt.admin.users.admin.index'));
        $this->assertTrue(Hash::check('newpassword123', $otherAdmin->fresh()->password));
    }

    /*
    |--------------------------------------------------------------------------
    | 2. User Guru Tests
    |--------------------------------------------------------------------------
    */
    public function test_admin_can_view_teacher_user_list(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('cbt.admin.users.guru.index'));

        $response->assertOk();
        $response->assertSee('Manajemen User Guru');
        $response->assertSee('GURU MATEMATIKA');
        $response->assertSee('gurumat');
    }

    public function test_admin_can_activate_teacher_without_user_account(): void
    {
        $this->actingAs($this->admin);

        $newTeacher = Teacher::create([
            'name' => 'Guru Biologi',
            'nip' => '199002022015012002',
            'email' => 'biologi@cbt.local',
        ]);

        $response = $this->post(route('cbt.admin.users.guru.activate', $newTeacher->id));

        $response->assertSessionHas('success');
        $newTeacher->refresh();
        $this->assertNotNull($newTeacher->user_id);
        $this->assertEquals('guru', $newTeacher->user->role);
        $this->assertTrue($newTeacher->user->is_active);
    }

    public function test_admin_can_reset_teacher_login_session(): void
    {
        $this->actingAs($this->admin);

        $this->assertNotNull($this->teacherUser->current_session_id);

        $response = $this->post(route('cbt.admin.users.guru.reset_login', $this->teacherUser->id));

        $response->assertSessionHas('success');
        // 'null' akan MELEPAS penjaga sesi; penanda dicabut yang membuat sesi lama ditolak.
        $this->assertTrue($this->teacherUser->fresh()->sesiDicabut());
    }

    public function test_admin_can_batch_activate_and_deactivate_teachers(): void
    {
        $this->actingAs($this->admin);

        // Deactivate all
        $response = $this->post(route('cbt.admin.users.guru.batch_activate'), [
            'action' => 'deactivate_all',
        ]);
        $response->assertSessionHas('success');
        $this->assertFalse($this->teacherUser->fresh()->is_active);

        // Activate all
        $response = $this->post(route('cbt.admin.users.guru.batch_activate'), [
            'action' => 'activate_all',
        ]);
        $response->assertSessionHas('success');
        $this->assertTrue($this->teacherUser->fresh()->is_active);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. User Siswa Tests
    |--------------------------------------------------------------------------
    */
    public function test_admin_can_view_student_user_list_with_filters(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('cbt.admin.users.siswa.index', [
            'classroom_id' => $this->classroom->id,
        ]));

        $response->assertOk();
        $response->assertSee('Manajemen User Siswa');
        $response->assertSee('AHMAD SISWA');
        $response->assertSee('1001');
    }

    public function test_admin_can_reset_student_login_session_fr_op_02(): void
    {
        $this->actingAs($this->admin);

        $this->assertNotNull($this->studentUser->current_session_id);

        $response = $this->post(route('cbt.admin.users.siswa.reset_login', $this->studentUser->id));

        $response->assertSessionHas('success');
        $this->assertTrue($this->studentUser->fresh()->sesiDicabut());
        // Paksa logout harus menutup Exam Browser juga, bukan hanya cookie web.
        $this->assertNull($this->studentUser->fresh()->api_token);
    }

    public function test_admin_can_reset_student_password(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('cbt.admin.users.siswa.reset_password', $this->studentUser->id), [
            'password' => 'newpassword999',
        ]);

        $response->assertSessionHas('success');
        $this->assertTrue(Hash::check('newpassword999', $this->studentUser->fresh()->password));
    }

    public function test_admin_can_batch_reset_all_student_sessions(): void
    {
        $this->actingAs($this->admin);

        $this->assertNotNull($this->studentUser->current_session_id);

        $response = $this->post(route('cbt.admin.users.siswa.batch_reset_login'));

        $response->assertSessionHas('success');
        $this->assertTrue($this->studentUser->fresh()->sesiDicabut());
    }

    /*
    |--------------------------------------------------------------------------
    | 4. User Panitia & Pengawas Tests
    |--------------------------------------------------------------------------
    */
    public function test_admin_can_create_and_manage_panitia_pengawas(): void
    {
        $this->actingAs($this->admin);

        // Create Pengawas
        $createResponse = $this->post(route('cbt.admin.users.panitia.store'), [
            'name' => 'Pengawas Ruang 01',
            'username' => 'pengawas01',
            'email' => 'pengawas01@cbt.local',
            'role' => 'pengawas',
            'password' => 'pengawas123',
        ]);

        $createResponse->assertRedirect(route('cbt.admin.users.panitia.index'));
        $pengawas = User::where('username', 'pengawas01')->first();
        $this->assertNotNull($pengawas);
        $this->assertEquals('pengawas', $pengawas->role);

        // View list
        $listResponse = $this->get(route('cbt.admin.users.panitia.index'));
        $listResponse->assertOk();
        $listResponse->assertSee('Pengawas Ruang 01');

        // Toggle active
        $toggleResponse = $this->post(route('cbt.admin.users.panitia.toggle_status', $pengawas->id));
        $toggleResponse->assertRedirect(route('cbt.admin.users.panitia.index'));
        $this->assertFalse($pengawas->fresh()->is_active);

        // Delete
        $deleteResponse = $this->delete(route('cbt.admin.users.panitia.destroy', $pengawas->id));
        $deleteResponse->assertRedirect(route('cbt.admin.users.panitia.index'));
        $this->assertDatabaseMissing('users', ['id' => $pengawas->id]);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Legacy Route Aliases
    |--------------------------------------------------------------------------
    */
    public function test_legacy_ci4_route_aliases_redirect_correctly(): void
    {
        $this->actingAs($this->admin);

        $this->get('/cbt/admin/useradmin')->assertRedirect(route('cbt.admin.users.admin.index'));
        $this->get('/cbt/admin/userguru')->assertRedirect(route('cbt.admin.users.guru.index'));
        $this->get('/cbt/admin/usersiswa')->assertRedirect(route('cbt.admin.users.siswa.index'));
        $this->get('/cbt/admin/userpanitia')->assertRedirect(route('cbt.admin.users.panitia.index'));

        // G20: /cbtstatus dulu mengarah ke route name tak ada (RouteNotFoundException)
        $this->get('/cbtstatus')->assertRedirect(route('cbt.status.index'));
        $this->get(route('cbt.status.index'))->assertOk();
    }
}
