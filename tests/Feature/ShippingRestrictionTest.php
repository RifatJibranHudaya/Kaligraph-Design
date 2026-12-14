<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\ShippingRestriction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShippingRestrictionTest extends TestCase
{
    use RefreshDatabase;

    private const EMSIFA = 'https://emsifa.github.io/api-wilayah-indonesia/api';

    private User $admin;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username'  => 'admin_restriksi',
            'email'     => 'admin_restriksi@example.com',
            'password'  => bcrypt('password123'),
            'level'     => 'admin',
            'user_type' => 'admin',
        ]);

        $this->customer = User::create([
            'username'          => 'customer_restriksi',
            'email'             => 'customer_restriksi@example.com',
            'password'          => bcrypt('password123'),
            'level'             => 'customer',
            'user_type'         => 'customer',
            'email_verified_at' => now(),
        ]);
    }

    private function fakeWilayah(): void
    {
        Http::fake([
            self::EMSIFA . '/provinces.json' => Http::response([
                ['id' => '32', 'name' => 'JAWA BARAT'],
                ['id' => '33', 'name' => 'JAWA TENGAH'],
            ]),
            self::EMSIFA . '/regencies/32.json' => Http::response([
                ['id' => '3204', 'province_id' => '32', 'name' => 'KABUPATEN BANDUNG'],
                ['id' => '3273', 'province_id' => '32', 'name' => 'KOTA BANDUNG'],
            ]),
        ]);
    }

    private function makeOrder(): Order
    {
        $product = Product::create([
            'nama'          => 'Produk Restriksi Test',
            'tipe_produk'   => Product::TIPE_ECOMMERCE,
            'stock'         => 10,
            'harga_default' => 100000,
            'is_active'     => true,
        ]);

        $order = Order::create([
            'user_id'        => $this->customer->id,
            'total'          => 100000,
            'status'         => Order::STATUS_ORDER,
            'payment_status' => 'pending',
            'payment_method' => 'midtrans',
            'nama_pelanggan' => $this->customer->username,
        ]);

        OrderItem::create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'produk'     => $product->nama,
            'harga'      => 100000,
            'quantity'   => 1,
            'unit_price' => 100000,
        ]);

        return $order;
    }

    // ─── API wilayah publik ──────────────────────────────────────────────

    public function test_blocked_province_is_hidden_from_province_list(): void
    {
        $this->fakeWilayah();
        ShippingRestriction::toggleProvince('32', 'JAWA BARAT');

        $this->getJson(route('api.wilayah.provinces'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['id' => '33'])
            ->assertJsonMissing(['id' => '32']);
    }

    public function test_blocked_regency_is_hidden_from_regency_list(): void
    {
        $this->fakeWilayah();
        ShippingRestriction::toggleRegency('3273', 'KOTA BANDUNG', '32', 'JAWA BARAT');

        $this->getJson(route('api.wilayah.regencies', ['province' => '32']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['id' => '3204'])
            ->assertJsonMissing(['id' => '3273']);
    }

    public function test_blocked_province_hides_all_its_regencies(): void
    {
        $this->fakeWilayah();
        ShippingRestriction::toggleProvince('32', 'JAWA BARAT');

        $this->getJson(route('api.wilayah.regencies', ['province' => '32']))
            ->assertOk()
            ->assertJsonCount(0);
    }

    public function test_shipping_rate_rejects_blocked_regency(): void
    {
        ShippingRestriction::toggleRegency('3273', 'KOTA BANDUNG', '32', 'JAWA BARAT');

        $this->getJson(route('api.wilayah.shipping_rate', [
                'regency'     => 'KOTA BANDUNG',
                'regency_id'  => '3273',
                'province'    => 'JAWA BARAT',
                'province_id' => '32',
            ]))
            ->assertStatus(422)
            ->assertJsonFragment(['available' => false, 'blocked' => true]);
    }

    public function test_shipping_rate_rejects_blocked_province(): void
    {
        ShippingRestriction::toggleProvince('32', 'JAWA BARAT');

        $this->getJson(route('api.wilayah.shipping_rate', [
                'regency'     => 'KOTA BANDUNG',
                'province'    => 'JAWA BARAT',
                'province_id' => '32',
            ]))
            ->assertStatus(422)
            ->assertJsonFragment(['available' => false, 'blocked' => true]);
    }

    public function test_unblocked_area_still_gets_local_rate(): void
    {
        ShippingRestriction::toggleProvince('32', 'JAWA BARAT');

        ShippingRate::create([
            'area_name'       => 'Kota Semarang',
            'regency_keyword' => 'KOTA SEMARANG',
            'biaya_kirim'     => 15000,
            'is_active'       => true,
        ]);

        $this->getJson(route('api.wilayah.shipping_rate', [
                'regency'     => 'KOTA SEMARANG',
                'province'    => 'JAWA TENGAH',
                'province_id' => '33',
            ]))
            ->assertOk()
            ->assertJsonFragment(['available' => true, 'is_local' => true, 'biaya_kirim' => 15000]);
    }

    // ─── Checkout & pembayaran ───────────────────────────────────────────

    public function test_save_shipping_address_rejects_blocked_area(): void
    {
        $order = $this->makeOrder();
        ShippingRestriction::toggleProvince('32', 'JAWA BARAT');

        $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.order.shipping.save', $order->id), [
                'shipping_province'    => 'JAWA BARAT',
                'shipping_province_id' => '32',
                'shipping_regency'     => 'KOTA BANDUNG',
                'shipping_regency_id'  => '3273',
                'shipping_district'    => 'Bandung Kulon',
                'shipping_village'     => 'Gempol Sari',
                'shipping_detail'      => 'Jl. Contoh Alamat No. 99',
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['status' => 'error']);

        $order->refresh();
        $this->assertNull($order->shipping_province);
        $this->assertSame(0, (int) $order->shipping_cost);
    }

    public function test_snap_token_rejected_when_saved_address_is_blocked(): void
    {
        $order = $this->makeOrder();
        $order->update([
            'shipping_province' => 'JAWA BARAT',
            'shipping_regency'  => 'KOTA BANDUNG',
            'shipping_district' => 'Bandung Kulon',
            'shipping_village'  => 'Gempol Sari',
            'shipping_detail'   => 'Jl. Contoh Alamat No. 99',
            'shipping_cost'     => 35000,
        ]);
        ShippingRestriction::toggleProvince('32', 'JAWA BARAT');

        $this->actingAs($this->customer, 'customer')
            ->getJson(route('customer.order.snap.token', $order->id))
            ->assertStatus(422)
            ->assertJsonFragment(['status' => 'error']);
    }

    // ─── Pengaturan admin ────────────────────────────────────────────────

    public function test_admin_can_toggle_and_reset_wilayah(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('settings.shipping.wilayah.toggle'), [
                'scope'         => 'province',
                'province_id'   => '32',
                'province_name' => 'JAWA BARAT',
            ])
            ->assertOk()
            ->assertJsonFragment(['blocked' => true]);

        $this->assertDatabaseHas('shipping_restrictions', [
            'scope'       => 'province',
            'province_id' => '32',
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'toggle_shipping_restriction']);

        // Toggle kembali mengaktifkan wilayah.
        $this->actingAs($this->admin)
            ->postJson(route('settings.shipping.wilayah.toggle'), [
                'scope'         => 'province',
                'province_id'   => '32',
                'province_name' => 'JAWA BARAT',
            ])
            ->assertOk()
            ->assertJsonFragment(['blocked' => false]);

        $this->assertDatabaseCount('shipping_restrictions', 0);

        // Blokir lagi lalu reset semua.
        ShippingRestriction::toggleProvince('32', 'JAWA BARAT');
        ShippingRestriction::toggleRegency('3273', 'KOTA BANDUNG', '32', 'JAWA BARAT');

        $this->actingAs($this->admin)
            ->post(route('settings.shipping.wilayah.reset'))
            ->assertRedirect();

        $this->assertDatabaseCount('shipping_restrictions', 0);
        $this->assertDatabaseHas('activity_logs', ['action' => 'reset_shipping_restrictions']);
    }

    public function test_admin_regency_endpoint_returns_blocked_flags(): void
    {
        $this->fakeWilayah();
        ShippingRestriction::toggleRegency('3273', 'KOTA BANDUNG', '32', 'JAWA BARAT');

        $response = $this->actingAs($this->admin)
            ->getJson(route('settings.shipping.regencies', ['provinceId' => '32']))
            ->assertOk();

        $regencies = collect($response->json('regencies'))->keyBy('id');
        $this->assertTrue($regencies['3273']['blocked']);
        $this->assertFalse($regencies['3204']['blocked']);
    }

    public function test_guest_cannot_access_wilayah_admin_endpoints(): void
    {
        $this->getJson(route('settings.shipping.regencies', ['provinceId' => '32']))
            ->assertUnauthorized();
    }
}
