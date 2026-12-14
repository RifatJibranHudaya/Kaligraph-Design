<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Login admin/staf hanya tersedia di /admin dan tidak ditautkan dari
 * halaman publik maupun portal pelanggan.
 */
class AdminLoginHiddenTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $password = 'password123'): User
    {
        return User::create([
            'username'  => 'admin_login_' . uniqid(),
            'email'     => 'admin_login_' . uniqid() . '@example.com',
            'password'  => bcrypt($password),
            'level'     => 'admin',
            'user_type' => 'admin',
        ]);
    }

    public function test_public_login_redirects_to_customer_login(): void
    {
        $this->get('/login')->assertRedirect(route('login.customer'));
    }

    public function test_public_pages_do_not_link_to_admin_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee(route('login.admin'), false);

        $this->get(route('login.customer'))
            ->assertOk()
            ->assertDontSee(route('login.admin'), false);
    }

    public function test_legacy_admin_login_url_is_removed(): void
    {
        $this->get('/login/admin')->assertNotFound();
        $this->post('/login/admin', [
            'username' => 'admin',
            'password' => 'admin',
        ])->assertNotFound();
    }

    public function test_admin_login_form_is_available_at_admin_path(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee('Login Admin')
            ->assertSee(route('login.admin.post'), false);
    }

    public function test_admin_can_log_in_from_admin_path(): void
    {
        $admin = $this->makeAdmin();

        $this->post('/admin', [
            'username' => $admin->username,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_guest_admin_area_redirects_to_admin_login(): void
    {
        $this->assertStringEndsWith('/admin', route('login.admin'));

        $this->get('/dashboard')->assertRedirect(route('login.admin'));
    }
}
