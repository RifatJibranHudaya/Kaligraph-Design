<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_verification_email_and_redirects_to_notice(): void
    {
        Notification::fake();

        $email = 'verify_' . uniqid() . '@example.com';

        $response = $this->post('/register/customer', [
            'name'                  => 'Pelanggan Verifikasi',
            'email'                 => $email,
            'phone'                 => '081234567890',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', $email)->firstOrFail();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_unverified_customer_cannot_open_cart(): void
    {
        $user = User::create([
            'username'  => 'belum_verif_' . uniqid(),
            'email'     => 'belum_' . uniqid() . '@example.com',
            'password'  => bcrypt('password'),
            'level'     => 'customer',
            'user_type' => 'customer',
        ]);

        $this->actingAs($user, 'customer')
            ->get('/customer/cart')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_signed_link_verifies_email(): void
    {
        $user = User::create([
            'username'  => 'link_verif_' . uniqid(),
            'email'     => 'link_' . uniqid() . '@example.com',
            'password'  => bcrypt('password'),
            'level'     => 'customer',
            'user_type' => 'customer',
        ]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id'   => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)->assertRedirect(route('login.customer'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_invalid_hash_is_rejected(): void
    {
        $user = User::create([
            'username'  => 'bad_hash_' . uniqid(),
            'email'     => 'bad_' . uniqid() . '@example.com',
            'password'  => bcrypt('password'),
            'level'     => 'customer',
            'user_type' => 'customer',
        ]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id'   => $user->id,
            'hash' => sha1('email-lain@example.com'),
        ]);

        $this->get($url)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_changing_email_requires_reverification(): void
    {
        Notification::fake();

        $user = User::create([
            'username'          => 'ganti_email_' . uniqid(),
            'email'             => 'lama_' . uniqid() . '@example.com',
            'password'          => bcrypt('password'),
            'level'             => 'customer',
            'user_type'         => 'customer',
            'email_verified_at' => now(),
        ]);

        $newEmail = 'baru_' . uniqid() . '@example.com';

        $this->actingAs($user, 'customer')
            ->post('/customer/profile/update', [
                'username' => $user->username,
                'email'    => $newEmail,
                'phone'    => '081234567890',
            ])
            ->assertRedirect(route('verification.notice'));

        $user->refresh();
        $this->assertSame($newEmail, $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);

        // Transaksi diblokir sampai email baru diverifikasi.
        $this->actingAs($user->fresh(), 'customer')
            ->get('/customer/cart')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_changing_only_username_or_phone_keeps_verified_status(): void
    {
        Notification::fake();

        $user = User::create([
            'username'          => 'ganti_nama_' . uniqid(),
            'email'             => 'tetap_' . uniqid() . '@example.com',
            'password'          => bcrypt('password'),
            'level'             => 'customer',
            'user_type'         => 'customer',
            'email_verified_at' => now(),
        ]);

        $verifiedAt = $user->email_verified_at;

        $this->actingAs($user, 'customer')
            ->post('/customer/profile/update', [
                'username' => 'nama_baru_' . uniqid(),
                'email'    => $user->email,
                'phone'    => '089999999999',
            ])
            ->assertRedirect(route('customer.dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertEquals($verifiedAt, $user->fresh()->email_verified_at);
        Notification::assertNotSentTo($user, VerifyEmail::class);
    }
}
