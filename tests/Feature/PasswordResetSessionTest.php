<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordResetSessionTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $password = 'password123'): User
    {
        return User::create([
            'username'  => 'admin_sesi_' . uniqid(),
            'email'     => 'sesi_' . uniqid() . '@example.com',
            'password'  => bcrypt($password),
            'level'     => 'admin',
            'user_type' => 'admin',
        ]);
    }

    private function makeCustomer(string $password = 'password123'): User
    {
        return User::create([
            'username'          => 'cust_sesi_' . uniqid(),
            'email'             => 'cust_sesi_' . uniqid() . '@example.com',
            'password'          => bcrypt($password),
            'level'             => 'customer',
            'user_type'         => 'customer',
            'email_verified_at' => now(),
        ]);
    }

    public function test_reset_password_clears_remember_token(): void
    {
        $user = $this->makeAdmin();
        $user->forceFill(['remember_token' => 'token-lama'])->save();

        $response = $this->withSession([
                'reset_email' => $user->email,
                'reset_token' => 'token-reset-valid',
            ])
            ->post('/forgot-password/reset', [
                'password'              => 'passwordBaru123',
                'password_confirmation' => 'passwordBaru123',
            ]);

        $response->assertRedirect();

        $user->refresh();
        $this->assertNull($user->remember_token);
        $this->assertTrue(password_verify('passwordBaru123', $user->password));
    }

    public function test_old_admin_session_is_rejected_after_password_changed(): void
    {
        $user = $this->makeAdmin('passwordLama123');
        $oldHash = $user->getAuthPassword();

        // Sesi lama yang masih memegang hash password lama.
        $this->withSession(['password_hash_web' => $oldHash])
            ->actingAs($user)
            ->get('/dashboard')
            ->assertStatus(200);

        // Password diganti dari perangkat/sesi lain.
        $user->forceFill([
            'password'       => bcrypt('passwordBaru456'),
            'remember_token' => null,
        ])->save();

        $this->withSession(['password_hash_web' => $oldHash])
            ->actingAs($user->fresh())
            ->get('/dashboard')
            ->assertRedirect(route('login.admin'));

        $this->assertGuest('web');
    }

    public function test_old_customer_session_is_rejected_after_password_changed(): void
    {
        $customer = $this->makeCustomer('passwordLama123');
        $oldHash = $customer->getAuthPassword();

        $this->withSession(['password_hash_customer' => $oldHash])
            ->actingAs($customer, 'customer')
            ->get('/customer/dashboard')
            ->assertStatus(200);

        $customer->forceFill([
            'password'       => bcrypt('passwordBaru456'),
            'remember_token' => null,
        ])->save();

        $this->withSession(['password_hash_customer' => $oldHash])
            ->actingAs($customer->fresh(), 'customer')
            ->get('/customer/dashboard')
            ->assertRedirect(route('login.customer'));
    }

    public function test_current_session_keeps_working_with_matching_hash(): void
    {
        $customer = $this->makeCustomer();

        $this->withSession(['password_hash_customer' => $customer->getAuthPassword()])
            ->actingAs($customer, 'customer')
            ->get('/customer/dashboard')
            ->assertStatus(200);
    }
}
