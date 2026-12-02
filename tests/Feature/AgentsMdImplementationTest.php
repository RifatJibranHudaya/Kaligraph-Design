<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\User;
use App\Services\OrderService;
use App\Services\TelegramService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AgentsMdImplementationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_agents_test@example.com'],
            [
                'username'  => 'admin_agents_test',
                'password'  => bcrypt('password123'),
                'level'     => 'superadmin',
                'user_type' => 'admin',
            ]
        );

        $this->customer = User::firstOrCreate(
            ['email' => 'customer_agents_test@example.com'],
            [
                'username'  => 'customer_agents_test',
                'password'  => bcrypt('password123'),
                'level'     => 'customer',
                'user_type' => 'customer',
            ]
        );
    }

    /**
     * 1. Test input nominal Rupiah dengan pemisah ribuan titik disanitasi di backend.
     */
    public function test_rupiah_input_with_thousand_separator_is_sanitized(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post('/produk', [
            'nama'         => 'Neon Box Test Rupiah Sanitasi',
            'tipe_produk'  => 'custom_wa',
            'price_mode'   => 'both',
            'harga_min'    => '350.000',
            'harga_max'    => '1.500.000',
            'price_per_m2' => '250.000',
            'min_area_m2'  => '1,5', // Format koma desimal
            'berat_gram'   => '2.500',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', [
            'nama'         => 'Neon Box Test Rupiah Sanitasi',
            'harga_min'    => 350000,
            'harga_max'    => 1500000,
            'price_per_m2' => 250000,
            'min_area_m2'  => 1.5,
            'berat_gram'   => 2500,
        ]);
    }

    /**
     * 2. Test kalkulasi dimensi P x L mendukung koma/titik dan aturan luas minimum.
     */
    public function test_dimension_calculator_supports_decimals_and_min_area(): void
    {
        $product = Product::create([
            'nama'         => 'Huruf Timbul Stainless Kalkulator',
            'tipe_produk'  => Product::TIPE_CUSTOM_WA,
            'price_mode'   => Product::PRICE_MODE_CALCULATOR_ONLY,
            'price_per_m2' => 300000,
            'min_area_m2'  => 1.0,
            'is_active'    => true,
            'stock'        => 99,
        ]);

        // Kasus A: Ukuran 0,5m x 1m = 0,5 m2 -> Dikenakan luas minimum 1.0 m2 (Rp 300.000)
        $resA = $this->postJson(route('katalog.hitung_dimensi', $product->id), [
            'panjang' => '0,5',
            'lebar'   => '1',
        ]);
        $resA->assertStatus(200);
        $this->assertEquals(0.5, $resA->json('data.actual_area_m2'));
        $this->assertEquals(1.0, $resA->json('data.billable_area_m2'));
        $this->assertEquals(300000, $resA->json('data.subtotal'));

        // Kasus B: Ukuran 1.5m x 2.0m = 3.0 m2 -> Luas 3.0 m2 x 300.000 = Rp 900.000
        $resB = $this->postJson(route('katalog.hitung_dimensi', $product->id), [
            'panjang' => '1.5',
            'lebar'   => '2.0',
        ]);
        $resB->assertStatus(200);
        $this->assertEquals(3.0, $resB->json('data.actual_area_m2'));
        $this->assertEquals(3.0, $resB->json('data.billable_area_m2'));
        $this->assertEquals(900000, $resB->json('data.subtotal'));
    }

    /**
     * 3. Test pembuatan order manual admin selalu menghasilkan baris item terstruktur (anti phantom order).
     */
    public function test_admin_manual_order_always_creates_structured_order_items(): void
    {
        $order = OrderService::createFromAdmin([
            'nama_pelanggan' => 'Ibu Siti Signage',
            'no_hp'          => '085712345678',
            'alamat'         => 'Jl. Pahlawan Demak',
            'kategori'       => 'Pylon Sign Advertising',
            'total'          => 4500000,
            'keterangan'     => 'Ukuran 2x1 meter tinggi 4 meter',
        ], $this->admin->id);

        $this->assertNotNull($order);
        $this->assertGreaterThan(0, $order->items()->count());

        $item = $order->items()->first();
        $this->assertEquals('Pylon Sign Advertising', $item->produk);
        $this->assertEquals(4500000, $item->harga);
        $this->assertEquals(1, $item->quantity);
        $this->assertStringContainsString('Ukuran 2x1 meter', $item->ukuran);
    }

    /**
     * 4. Test seluruh wilayah Indonesia terlayani dengan RajaOngkir (keputusan #1)
     *    dan Snap Token tetap diblokir jika ongkir belum dikunci (keputusan #3).
     */
    public function test_uncovered_shipping_area_rejected_with_422(): void
    {
        config([
            'shop.shipping.provider'        => 'rajaongkir',
            'services.rajaongkir.key'       => 'test-ro-key',
            'services.rajaongkir.base_url'  => 'https://rajaongkir.komerce.id/api/v1',
            'services.rajaongkir.origin_id' => '31555',
            'services.rajaongkir.couriers'  => ['jne', 'sicepat'],
        ]);

        Http::fake([
            'rajaongkir.komerce.id/api/v1/destination/domestic-destination*' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [[
                    'id'               => 68423,
                    'label'            => 'SENAYAN, KEBAYORAN BARU, JAKARTA SELATAN, DKI JAKARTA, 12190',
                    'province_name'    => 'DKI JAKARTA',
                    'city_name'        => 'JAKARTA SELATAN',
                    'district_name'    => 'KEBAYORAN BARU',
                    'subdistrict_name' => 'SENAYAN',
                    'zip_code'         => '12190',
                ]],
            ], 200),
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [[
                    'code'        => 'jne',
                    'name'        => 'JNE',
                    'service'     => 'REG',
                    'description' => 'Layanan Reguler',
                    'cost'        => 22000,
                    'etd'         => '2-3 day',
                ]],
            ], 200),
        ]);

        $product = Product::create([
            'nama'          => 'Produk Ready E-Commerce Test',
            'tipe_produk'   => Product::TIPE_ECOMMERCE,
            'stock'         => 10,
            'berat_gram'    => 1000,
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

        \App\Models\OrderItem::create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'produk'     => $product->nama,
            'harga'      => 100000,
            'quantity'   => 1,
            'unit_price' => 100000,
        ]);

        $this->actingAs($this->customer, 'customer');

        // Sebelum ongkir dikunci, snap token wajib diblokir 422
        $snapRes = $this->getJson(route('customer.order.snap.token', $order->id));
        $snapRes->assertStatus(422);

        // Jakarta Selatan kini terlayani via RajaOngkir
        $destRes = $this->getJson(route('customer.shipping.destinations', ['q' => 'kebayoran baru']));
        $destRes->assertStatus(200);

        $quoteRes = $this->postJson(route('customer.shipping.quote'), [
            'destination_id' => '68423',
            'order_id'       => $order->id,
        ]);
        $quoteRes->assertStatus(200);
        $quoteId = $quoteRes->json('quote_id');

        $response = $this->postJson(route('customer.order.shipping.save', $order->id), [
            'destination_id'  => '68423',
            'quote_id'        => $quoteId,
            'courier'         => 'jne',
            'service'         => 'REG',
            'shipping_detail' => 'Jl. Sudirman No. 1, Kebayoran Baru',
        ]);

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'status'        => 'success',
            'shipping_cost' => 22000,
        ]);

        $order->refresh();
        $this->assertEquals(22000, (int) $order->shipping_cost);
        $this->assertNotNull($order->shipping_locked_at);
    }

    /**
     * 5. Test notifikasi Telegram mencantumkan jalur order, ringkasan, dan tautan admin.
     */
    public function test_telegram_notification_contains_jalur_and_admin_link(): void
    {
        config([
            'services.telegram.bot_token'  => '123456:FAKE_TOKEN',
            'services.telegram.chat_id'    => '-100987654321',
            'services.telegram.channel_id' => '-100987654321',
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $product = Product::create([
            'nama'          => 'Neon Sign Acrylic Test',
            'tipe_produk'   => Product::TIPE_CUSTOM_WA,
            'harga_default' => 500000,
            'is_active'     => true,
            'stock'         => 10,
        ]);

        $order = OrderService::createFromAdmin([
            'nama_pelanggan' => 'Pak Joko Reklame',
            'no_hp'          => '081399887766',
            'kategori'       => 'Neon Sign Acrylic',
            'total'          => 500000,
            'keterangan'     => 'Panjang 100cm Lebar 50cm',
        ], $this->admin->id);

        $sent = app(TelegramService::class)->notifyOrderCreated($order, 'Input Admin');
        $this->assertTrue($sent);

        Http::assertSent(function ($request) use ($order) {
            $text = $request['text'];
            return $request['chat_id'] === '-100987654321'
                && str_contains($text, 'MANUAL (Pekerjaan Kustom)')
                && str_contains($text, 'Pak Joko Reklame')
                && str_contains($text, 'Neon Sign Acrylic')
                && str_contains($text, '/pembayaran/order/' . $order->id . '/detail');
        });
    }
}

