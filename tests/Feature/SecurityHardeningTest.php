<?php

namespace Tests\Feature;

use App\Helpers\MapEmbedHelper;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingRate;
use App\Models\User;
use App\Models\UserPermission;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function makeCustomer(array $overrides = []): User
    {
        return User::create(array_merge([
            'username' => 'cust_'.uniqid(),
            'email' => 'cust_'.uniqid().'@example.com',
            'phone' => '08123456789',
            'password' => bcrypt('password123'),
            'level' => 'customer',
            'user_type' => 'customer',
            'email_verified_at' => now(),
        ], $overrides));
    }

    private function makeStaff(string $level = 'admin', bool $withUsersPermission = true): User
    {
        $user = User::create([
            'username' => 'staff_'.uniqid(),
            'email' => 'staff_'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
            'level' => $level,
            'user_type' => 'admin',
        ]);

        if ($withUsersPermission) {
            UserPermission::create([
                'user_id' => $user->id,
                'feature' => 'users',
                'can_read' => true,
                'can_create' => true,
                'can_update' => true,
                'can_delete' => true,
            ]);
        }

        return $user;
    }

    public function test_login_customer_rejects_external_redirect(): void
    {
        $this->get('/login/customer?redirect=https://situs-phishing.test')
            ->assertStatus(200)
            ->assertSessionMissing('url.intended');

        $this->get('/login/customer?redirect=//evil.test/path')
            ->assertStatus(200)
            ->assertSessionMissing('url.intended');

        $this->get('/login/customer?redirect=/customer/dashboard')
            ->assertStatus(200)
            ->assertSessionHas('url.intended', '/customer/dashboard');
    }

    public function test_staff_cannot_escalate_own_level_to_superadmin(): void
    {
        $actor = $this->makeStaff('admin');

        $response = $this->actingAs($actor)->put('/users/'.$actor->id, [
            'username' => $actor->username,
            'email' => $actor->email,
            'level' => 'superadmin',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame('admin', $actor->fresh()->level);
    }

    public function test_staff_cannot_promote_other_user_to_owner_or_superadmin(): void
    {
        $actor = $this->makeStaff('admin');
        $target = $this->makeStaff('kasir', false);

        $response = $this->actingAs($actor)->put('/users/'.$target->id, [
            'username' => $target->username,
            'email' => $target->email,
            'level' => 'superadmin',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame('kasir', $target->fresh()->level);
    }

    public function test_pelanggan_menu_cannot_modify_non_customer_accounts(): void
    {
        $actor = $this->makeStaff('admin');
        $superadmin = User::create([
            'username' => 'root_'.uniqid(),
            'email' => 'root_'.uniqid().'@example.com',
            'password' => bcrypt('secret123'),
            'level' => 'superadmin',
            'user_type' => 'admin',
        ]);

        $originalHash = $superadmin->password;

        $this->actingAs($actor)->put('/pelanggan/'.$superadmin->id, [
            'username' => $superadmin->username,
            'email' => $superadmin->email,
            'phone' => '0800000000',
            'password' => 'hacked123',
        ])->assertSessionHas('error');

        $this->assertSame($originalHash, $superadmin->fresh()->password);

        $this->actingAs($actor)->delete('/pelanggan/'.$superadmin->id)
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $superadmin->id]);
    }

    public function test_map_embed_iframe_is_sanitized_against_stored_xss(): void
    {
        $malicious = '<iframe src="https://www.google.com/maps/embed?pb=abc" onload="alert(1)" srcdoc="<script>alert(2)</script>"></iframe><script>alert(3)</script>';

        $iframe = MapEmbedHelper::iframe($malicious);

        $this->assertNotNull($iframe);
        $this->assertStringContainsString('https://www.google.com/maps/embed?pb=abc', $iframe);
        $this->assertStringNotContainsString('onload', $iframe);
        $this->assertStringNotContainsString('srcdoc', $iframe);
        $this->assertStringNotContainsString('<script', $iframe);

        $this->assertNull(MapEmbedHelper::iframe('javascript:alert(document.cookie)'));
        $this->assertNull(MapEmbedHelper::iframe('https://evil.example.com/maps/embed'));
        $this->assertNull(MapEmbedHelper::iframe('http://www.google.com/maps/embed?pb=abc'));
    }

    public function test_shipping_rate_is_editable_from_admin_with_rupiah_format(): void
    {
        $admin = User::create([
            'username' => 'super_'.uniqid(),
            'email' => 'super_'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
            'level' => 'superadmin',
            'user_type' => 'admin',
        ]);

        $this->actingAs($admin)->get('/settings/ongkir')
            ->assertOk()
            ->assertSee('Pengaturan Ongkos Kirim')
            ->assertSee('Tarif Nasional Default');

        $this->actingAs($admin)->post('/settings/ongkir', [
            'area_name' => 'Kota Surabaya',
            'regency_keyword' => 'kota surabaya',
            'biaya_kirim' => '27.500',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('shipping_rates', [
            'regency_keyword' => 'KOTA SURABAYA',
            'biaya_kirim' => 27500,
        ]);

        $this->actingAs($admin)->put('/settings/ongkir/default', [
            'default_shipping_cost' => '45.000',
            'default_shipping_area' => 'Pengiriman Nasional',
        ])->assertSessionHasNoErrors();

        $this->assertSame('45000', (string) Setting::get('default_shipping_cost'));

        $resolved = ShippingRate::resolveForRegency('Kota Surabaya');
        $this->assertSame(27500, $resolved['biaya_kirim']);

        $fallback = ShippingRate::resolveForRegency('Kabupaten Banyuwangi');
        $this->assertSame(45000, $fallback['biaya_kirim']);
        $this->assertFalse($fallback['is_local']);
    }

    public function test_partial_midtrans_payment_does_not_mark_order_as_paid(): void
    {
        config(['services.midtrans.server_key' => 'test-key']);

        $product = Product::create([
            'nama' => 'Produk Parsial '.uniqid(),
            'tipe_produk' => Product::TIPE_ECOMMERCE,
            'stock' => 10,
            'harga_default' => 100000,
            'is_active' => true,
        ]);

        $order = Order::create([
            'total' => 100000,
            'shipping_cost' => 15000,
            'status' => Order::STATUS_ORDER,
            'payment_method' => 'midtrans',
            'payment_status' => 'pending',
            'stock_deducted' => true,
            'nama_pelanggan' => 'Pelanggan Parsial',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'produk' => $product->nama,
            'harga' => 100000,
            'quantity' => 1,
            'unit_price' => 100000,
        ]);

        $orderId = 'ORDER-'.$order->id;
        $serverKey = 'test-key';
        $grossAmount = '100000';

        $result = (new MidtransService())->handleNotification([
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $orderId.'200'.$grossAmount.$serverKey),
            'transaction_status' => 'settlement',
            'transaction_id' => 'tx-partial',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
        ]);

        $order->refresh();

        $this->assertSame('success', $result['status']);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame(Order::STATUS_ORDER, $order->status);
        $this->assertSame(15000, $order->sisa_tagihan);
        $this->assertSame(100000, $order->total_dibayar);
    }

    public function test_cancelling_order_without_deducted_stock_does_not_inflate_stock(): void
    {
        $product = Product::create([
            'nama' => 'Produk Tanpa Potong '.uniqid(),
            'tipe_produk' => Product::TIPE_ECOMMERCE,
            'stock' => 10,
            'harga_default' => 50000,
            'is_active' => true,
        ]);

        $order = Order::create([
            'total' => 100000,
            'status' => Order::STATUS_ORDER,
            'payment_status' => 'pending',
            'stock_deducted' => false,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'produk' => $product->nama,
            'harga' => 100000,
            'quantity' => 2,
            'unit_price' => 50000,
        ]);

        OrderService::updateStatus($order, Order::STATUS_CANCELLED);

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertFalse($order->fresh()->stock_deducted);
    }

    public function test_otp_is_stored_hashed_and_has_attempt_counter(): void
    {
        $user = $this->makeCustomer();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect(route('password.otp.verify'));

        $record = \DB::table('password_otp_codes')->where('email', $user->email)->latest('id')->first();

        $this->assertNotNull($record);
        $this->assertGreaterThan(6, strlen((string) $record->otp_code));
        $this->assertDoesNotMatchRegularExpression('/^\d{6}$/', (string) $record->otp_code);
        $this->assertSame(0, (int) $record->attempts);
    }
}
