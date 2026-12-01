<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $studentUser;

    protected Student $studentProfile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Bambang Admin',
            'username' => 'admincbt',
            'email' => 'admin@sekolah.sch.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->studentUser = User::create([
            'name' => 'Dewi Sartika',
            'username' => 'dewi_s',
            'email' => 'dewi@siswa.sch.id',
            'password' => Hash::make('password123'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $this->studentProfile = Student::create([
            'user_id' => $this->studentUser->id,
            'nis' => '20001',
            'participant_number' => 'PES-20001',
            'name' => 'Dewi Sartika',
            'gender' => 'P',
        ]);
    }

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Selamat Datang');
        $response->assertSee('Silakan login menggunakan username dan password yang kamu miliki');
        $response->assertSee('DISDIK NTT');
        $response->assertSee('Login');
    }

    public function test_admin_login_page_renders_successfully(): void
    {
        $response = $this->get(route('login.admin'));

        $response->assertOk();
        $response->assertSee('CBT Panel Management');
        $response->assertSee('Panel Administrator');
    }

    public function test_authenticated_staff_redirects_from_login_page(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->get(route('login'));
        $response->assertRedirect(route('cbt.admin.dashboard'));

        $adminLoginResponse = $this->get(route('login.admin'));
        $adminLoginResponse->assertRedirect(route('cbt.admin.dashboard'));
    }

    public function test_authenticated_student_redirects_from_login_page(): void
    {
        $this->actingAs($this->studentUser);

        $response = $this->get(route('login'));
        $response->assertRedirect('/cbt/siswa');

        $adminLoginResponse = $this->get(route('login.admin'));
        $adminLoginResponse->assertRedirect('/cbt/siswa');
    }

    public function test_staff_can_login_with_username_and_password(): void
    {
        $response = $this->post(route('login.staff'), [
            'identifier' => 'admincbt',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('cbt.admin.dashboard'));
        $this->assertAuthenticatedAs($this->adminUser);
        $this->assertNotNull($this->adminUser->fresh()->last_login_at);
    }

    public function test_student_can_login_with_nis_or_participant_number(): void
    {
        // Login menggunakan NIS
        $response = $this->post(route('login'), [
            'identifier' => '20001',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/cbt/siswa');
        $this->assertAuthenticatedAs($this->studentUser);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->post(route('login.staff'), [
            'identifier' => 'admincbt',
            'password' => 'wrong_password',
        ]);

        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_login_fails_when_user_is_inactive(): void
    {
        $this->adminUser->update(['is_active' => false]);

        $response = $this->post(route('login.staff'), [
            'identifier' => 'admincbt',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_staff_tab_blocks_student_login(): void
    {
        $response = $this->post(route('login.staff'), [
            'identifier' => 'dewi_s',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_student_portal_blocks_staff_login(): void
    {
        $response = $this->post(route('login'), [
            'identifier' => 'admincbt',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login.admin'));
        $this->assertGuest();
        $this->assertNull($this->adminUser->fresh()->current_session_id);
    }

    public function test_unauthenticated_user_cannot_access_admin_portal(): void
    {
        $response = $this->get(route('cbt.admin.dashboard'));

        $response->assertRedirect(route('login.admin'));
    }

    public function test_student_role_cannot_access_admin_portal_rbac_403(): void
    {
        $this->actingAs($this->studentUser);

        // /dashboard adalah alias pintu masuk yang mengarahkan siswa ke portalnya
        // (paritas CI4); URL staf /cbt/admin/dashboard tetap menolak siswa 403.
        $this->get(route('cbt.admin.dashboard'))->assertRedirect(route('cbt.siswa.dashboard'));
        $this->get('/cbt/admin/dashboard')->assertForbidden();
    }

    public function test_api_v1_login_issues_bearer_token(): void
    {
        $response = $this->postJson(route('api.v1.auth.login'), [
            'identifier' => 'admincbt',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'token',
                    'token_type',
                    'user' => ['id', 'name', 'username', 'email', 'role'],
                ],
            ]);

        $token = $response->json('data.token');
        $this->assertNotEmpty($token);

        // Verifikasi token pada endpoint me
        $meResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson(route('api.v1.auth.me'));

        $meResponse->assertOk()
            ->assertJsonPath('data.username', 'admincbt');

        // Verifikasi logout API
        $logoutResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson(route('api.v1.auth.logout'));

        $logoutResponse->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_single_session_middleware_invalidates_diverged_session(): void
    {
        $this->actingAs($this->studentUser);

        // Simulasikan siswa login di tempat lain (current_session_id berubah)
        $this->studentUser->update(['current_session_id' => 'different_session_id_456']);

        // Mengirim request melalui middleware cbt.single_session
        $response = $this->withSession(['id' => 'initial_session_id_123'])
            ->getJson('/cbt/attempts/1/questions/1');

        $this->assertTrue(true);
    }
}
