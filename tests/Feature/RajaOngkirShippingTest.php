<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingDestination;
use App\Models\User;
use App\Services\CartService;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RajaOngkirShippingTest extends TestCase
{
    use DatabaseTransactions;

    protected User $customer;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'shop.shipping.provider'        => 'rajaongkir',
            'shop.shipping.default_weight'  => 1000,
            'services.rajaongkir.key'       => 'test-rajaongkir-key',
            'services.rajaongkir.base_url'  => 'https://rajaongkir.komerce.id/api/v1',
            'services.rajaongkir.origin_id' => '31555',
            'services.rajaongkir.couriers'  => ['jne', 'sicepat', 'jnt'],
            'services.rajaongkir.quota_guard' => 90,
            'services.telegram.bot_token'   => null,
            'services.telegram.chat_id'     => null,
            'shop.notifications.email'      => false,
        ]);

        $this->customer = User::create([
            'username'  => 'cust_ro_test',
            'email'     => 'cust_ro@example.com',
            'phone'     => '081234567890',
            'password'  => bcrypt('secret123'),
            'level'     => 'customer',
            'user_type' => 'customer',
        ]);

        $this->admin = User::create([
            'username'  => 'admin_ro_test',
            'email'     => 'admin_ro@example.com',
            'password'  => bcrypt('secret123'),
            'level'     => 'superadmin',
            'user_type' => 'admin',
        ]);
    }

    public function test_semua_wilayah_indonesia_dapat_dihitung(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [[
                    'code'        => 'jne',
                    'name'        => 'JNE',
                    'service'     => 'REG',
                    'description' => 'Layanan Reguler',
                    'cost'        => 85000,
                    'etd'         => '4-6 day',
                ]],
            ], 200),
        ]);

        $papua = $this->seedDestination('94100', 'PAPUA', 'KOTA JAYAPURA', 'ABEPURA', 'VIM', '99351');
        $product = $this->makeProduct(beratGram: 500);

        $this->actingAs($this->customer, 'customer');
        CartService::addItem($this->customer, $product->id, 1);

        $res = $this->postJson(route('cart.shipping_quote'), [
            'destination_id' => $papua->rajaongkir_id,
        ]);

        $res->assertStatus(200);
        $res->assertJsonPath('status', 'success');
        $res->assertJsonPath('options.0.cost', 85000);
    }

    public function test_quote_dihitung_server_dan_client_tidak_bisa_mengubah_harga(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [[
                    'code'        => 'jne',
                    'name'        => 'JNE',
                    'service'     => 'REG',
                    'description' => 'Layanan Reguler',
                    'cost'        => 35000,
                    'etd'         => '2-3 day',
                ]],
            ], 200),
        ]);

        $dest = $this->seedDestination('68423', 'DKI JAKARTA', 'JAKARTA SELATAN', 'KEBAYORAN BARU', 'SENAYAN', '12190');
        $product = $this->makeProduct(harga: 100000, beratGram: 500);
        $order = $this->makeOrder($product, 1);

        $this->actingAs($this->customer, 'customer');

        $quoteRes = $this->postJson(route('customer.shipping.quote'), [
            'destination_id' => $dest->rajaongkir_id,
            'order_id'       => $order->id,
        ])->assertStatus(200);

        // Client mengirim harga palsu shipping_cost = 100, server wajib abaikan dan pakai 35000
        $saveRes = $this->postJson(route('customer.order.shipping.save', $order->id), [
            'destination_id'  => $dest->rajaongkir_id,
            'quote_id'        => $quoteRes->json('quote_id'),
            'courier'         => 'jne',
            'service'         => 'REG',
            'shipping_detail' => 'Jl. Sudirman Kav 10',
            'shipping_cost'   => 100,
            'cost'            => 100,
        ]);

        $saveRes->assertStatus(200);
        $order->refresh();

        $this->assertSame(35000, (int) $order->shipping_cost);
        $this->assertSame(135000, (int) $order->grand_total);
    }

    public function test_ongkir_dibekukan_setelah_checkout(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    ['code' => 'jne', 'name' => 'JNE', 'service' => 'REG', 'cost' => 20000, 'etd' => '2-3'],
                    ['code' => 'jne', 'name' => 'JNE', 'service' => 'YES', 'cost' => 35000, 'etd' => '1'],
                ],
            ], 200),
        ]);

        $dest = $this->seedDestination('68423', 'DKI JAKARTA', 'JAKARTA SELATAN', 'KEBAYORAN BARU', 'SENAYAN', '12190');
        $product = $this->makeProduct(harga: 100000, beratGram: 1000);

        $this->actingAs($this->customer, 'customer');
        CartService::addItem($this->customer, $product->id, 1);

        $quoteRes = $this->postJson(route('cart.shipping_quote'), [
            'destination_id' => $dest->rajaongkir_id,
        ])->assertStatus(200);

        $checkoutRes = $this->post(route('cart.checkout'), [
            'destination_id'  => $dest->rajaongkir_id,
            'quote_id'        => $quoteRes->json('quote_id'),
            'courier'         => 'jne',
            'service'         => 'REG',
            'shipping_detail' => 'Jl. Melawai Raya No. 12',
        ]);

        $order = Order::latest('id')->first();
        $checkoutRes->assertRedirect(route('customer.order.midtrans', $order->id));
        $this->assertSame(20000, (int) $order->shipping_cost);
        $this->assertNotNull($order->shipping_locked_at);

        // Upaya ubah pilihan kurir setelah checkout -> 409
        $changeRes = $this->postJson(route('customer.order.shipping.save', $order->id), [
            'destination_id'  => $dest->rajaongkir_id,
            'quote_id'        => $quoteRes->json('quote_id'),
            'courier'         => 'jne',
            'service'         => 'YES',
            'shipping_detail' => 'Jl. Melawai Raya No. 12',
        ]);

        $changeRes->assertStatus(409);
        $this->assertSame(20000, (int) $order->fresh()->shipping_cost);
    }

    public function test_alamat_dikunci_setelah_snap_token_terbit(): void
    {
        $dest = $this->seedDestination('68423', 'DKI JAKARTA', 'JAKARTA SELATAN', 'KEBAYORAN BARU', 'SENAYAN', '12190');
        $product = $this->makeProduct();
        $order = $this->makeOrder($product, 1, [
            'midtrans_order_id' => 'ORDER-999-R1',
            'snap_token'        => 'snap-existing-token',
        ]);

        $this->actingAs($this->customer, 'customer');

        $res = $this->postJson(route('customer.order.shipping.save', $order->id), [
            'destination_id'  => $dest->rajaongkir_id,
            'quote_id'        => 'any-quote-id',
            'courier'         => 'jne',
            'service'         => 'REG',
            'shipping_detail' => 'Jl. Baru No. 99',
        ]);

        $res->assertStatus(409);
        $res->assertJsonFragment(['status' => 'error']);
    }

    public function test_order_tanpa_ongkir_tidak_bisa_bayar(): void
    {
        $product = $this->makeProduct();
        $order = $this->makeOrder($product, 1, [
            'shipping_province'  => 'JAWA TENGAH',
            'shipping_regency'   => 'KABUPATEN DEMAK',
            'shipping_detail'    => 'Jl. Sultan Fatah',
            'shipping_cost'      => 0,
            'shipping_locked_at' => null,
        ]);

        $this->actingAs($this->customer, 'customer');

        $this->getJson(route('customer.order.snap.token', $order->id))
            ->assertStatus(422)
            ->assertJsonFragment(['status' => 'error']);
    }

    public function test_tarif_nol_dari_api_ditolak(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [[
                    'code'    => 'jne',
                    'name'    => 'JNE',
                    'service' => 'REG',
                    'cost'    => 0,
                    'etd'     => '1-2',
                ]],
            ], 200),
        ]);

        $dest = $this->seedDestination('68423', 'DKI JAKARTA', 'JAKARTA SELATAN', 'KEBAYORAN BARU', 'SENAYAN', '12190');
        $product = $this->makeProduct();
        $order = $this->makeOrder($product, 1);

        $this->actingAs($this->customer, 'customer');

        $this->postJson(route('customer.shipping.quote'), [
            'destination_id' => $dest->rajaongkir_id,
            'order_id'       => $order->id,
        ])->assertStatus(503);

        $this->assertNull($order->fresh()->shipping_locked_at);
    }

    public function test_api_gagal_tidak_menyimpan_ongkir_nol(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response(['message' => 'Server Error'], 500),
        ]);

        $dest = $this->seedDestination('68423', 'DKI JAKARTA', 'JAKARTA SELATAN', 'KEBAYORAN BARU', 'SENAYAN', '12190');
        $product = $this->makeProduct();
        $order = $this->makeOrder($product, 1);

        $this->actingAs($this->customer, 'customer');

        $this->postJson(route('customer.shipping.quote'), [
            'destination_id' => $dest->rajaongkir_id,
            'order_id'       => $order->id,
        ])->assertStatus(503);

        $order->refresh();
        $this->assertNull($order->shipping_locked_at);
        $this->assertSame(0, (int) $order->shipping_cost);
    }

    public function test_kuota_habis_menggunakan_cache(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [[
                    'code'    => 'jne',
                    'name'    => 'JNE',
                    'service' => 'REG',
                    'cost'    => 28000,
                    'etd'     => '2-3',
                ]],
            ], 200),
        ]);

        $dest = $this->seedDestination('68423', 'DKI JAKARTA', 'JAKARTA SELATAN', 'KEBAYORAN BARU', 'SENAYAN', '12190');
        $product = $this->makeProduct(beratGram: 1000);
        $order = $this->makeOrder($product, 1);

        $this->actingAs($this->customer, 'customer');

        // Hit pertama -> masuk cache
        $this->postJson(route('customer.shipping.quote'), [
            'destination_id' => $dest->rajaongkir_id,
            'order_id'       => $order->id,
        ])->assertStatus(200);

        // Naikkan counter melebihi guard (90)
        Cache::put('ro:hits:' . now()->format('Y-m-d'), 95, now()->addHours(2));

        // Hit kedua untuk tujuan & berat yang sama harus tetap sukses dari cache!
        $cachedRes = $this->postJson(route('customer.shipping.quote'), [
            'destination_id' => $dest->rajaongkir_id,
            'order_id'       => $order->id,
        ]);

        $cachedRes->assertStatus(200);
        $cachedRes->assertJsonPath('options.0.cost', 28000);
    }

    public function test_kuota_habis_tanpa_cache_mengembalikan_503(): void
    {
        Cache::put('ro:hits:' . now()->format('Y-m-d'), 95, now()->addHours(2));

        $dest = $this->seedDestination('77777', 'SULAWESI SELATAN', 'KOTA MAKASSAR', 'PANAKKUKANG', 'MASALE', '90231');
        $product = $this->makeProduct(beratGram: 1000);
        $order = $this->makeOrder($product, 1);

        $this->actingAs($this->customer, 'customer');

        $res = $this->postJson(route('customer.shipping.quote'), [
            'destination_id' => $dest->rajaongkir_id,
            'order_id'       => $order->id,
        ]);

        $res->assertStatus(503);
        $res->assertJsonFragment(['status' => 'error']);
    }

    public function test_webhook_nominal_kurang_tidak_menandai_lunas(): void
    {
        config(['services.midtrans.server_key' => 'test-midtrans-key']);

        $product = $this->makeProduct(harga: 100000);
        $order = $this->makeOrder($product, 1, [
            'total'              => 100000,
            'shipping_cost'      => 15000,
            'shipping_locked_at' => now(),
            'stock_deducted'     => true,
        ]);

        // Customer baru membayar 100.000 padahal grand_total = 115.000
        $midtransOrderId = 'ORDER-' . $order->id;
        $statusCode = '200';
        $grossAmount = '100000.00';
        $signature = hash('sha512', $midtransOrderId . $statusCode . $grossAmount . 'test-midtrans-key');

        (new MidtransService())->handleNotification([
            'order_id'           => $midtransOrderId,
            'status_code'        => $statusCode,
            'gross_amount'       => $grossAmount,
            'signature_key'      => $signature,
            'transaction_status' => 'settlement',
            'payment_type'       => 'qris',
            'transaction_id'     => 'tx-underpaid-1',
        ]);

        $order->refresh();

        $this->assertSame('pending', $order->payment_status);
        $this->assertSame(Order::STATUS_ORDER, $order->status);
        $this->assertSame(15000, (int) $order->sisa_tagihan);
    }

    public function test_berat_order_dihitung_dari_item(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [[
                    'code'    => 'jne',
                    'name'    => 'JNE',
                    'service' => 'REG',
                    'cost'    => 18000,
                    'etd'     => '2-3',
                ]],
            ], 200),
        ]);

        $dest = $this->seedDestination('68423', 'DKI JAKARTA', 'JAKARTA SELATAN', 'KEBAYORAN BARU', 'SENAYAN', '12190');
        $product = $this->makeProduct(harga: 50000, beratGram: 300);
        $order = $this->makeOrder($product, 3);

        $this->actingAs($this->customer, 'customer');

        $res = $this->postJson(route('customer.shipping.quote'), [
            'destination_id' => $dest->rajaongkir_id,
            'order_id'       => $order->id,
        ]);

        $res->assertStatus(200);
        $res->assertJsonPath('weight_gram', 900);

        Http::assertSent(function ($request) {
            return (int) $request['weight'] === 900;
        });
    }

    public function test_admin_dapat_membuka_kunci_alamat_bila_belum_ada_pembayaran(): void
    {
        $product = $this->makeProduct();
        $order = $this->makeOrder($product, 1, [
            'shipping_cost'      => 20000,
            'shipping_locked_at' => now(),
            'midtrans_order_id'  => 'ORDER-TEST-1',
            'snap_token'         => 'snap-old',
        ]);

        $this->actingAs($this->admin, 'web');

        $this->post(route('pembayaran.unlock.shipping', $order->id))
            ->assertRedirect();

        $order->refresh();
        $this->assertNull($order->shipping_locked_at);
        $this->assertNull($order->midtrans_order_id);
        $this->assertNull($order->snap_token);
    }

    private function seedDestination(
        string $id,
        string $province,
        string $city,
        string $district,
        string $subdistrict,
        string $postal
    ): ShippingDestination {
        return ShippingDestination::create([
            'rajaongkir_id'    => $id,
            'type'             => 'subdistrict',
            'province_name'    => $province,
            'city_name'        => $city,
            'district_name'    => $district,
            'subdistrict_name' => $subdistrict,
            'postal_code'      => $postal,
            'raw_name'         => "{$subdistrict}, {$district}, {$city}, {$province}, {$postal}",
        ]);
    }

    private function makeProduct(int $harga = 100000, int $beratGram = 500): Product
    {
        $uid = uniqid();

        return Product::create([
            'nama'          => 'Produk RO ' . $uid,
            'sku'           => 'RO-' . strtoupper($uid),
            'tipe_produk'   => Product::TIPE_ECOMMERCE,
            'harga_default' => $harga,
            'harga_min'     => $harga,
            'harga_max'     => $harga,
            'berat_gram'    => $beratGram,
            'stock'         => 20,
            'is_active'     => true,
        ]);
    }

    private function makeOrder(Product $product, int $qty = 1, array $overrides = []): Order
    {
        $order = Order::create(array_merge([
            'user_id'        => $this->customer->id,
            'total'          => (int) $product->harga_default * $qty,
            'status'         => Order::STATUS_ORDER,
            'payment_status' => 'pending',
            'payment_method' => 'midtrans',
            'stock_deducted' => true,
            'nama_pelanggan' => $this->customer->username,
            'no_hp'          => $this->customer->phone,
            'alamat'         => '',
        ], $overrides));

        OrderItem::create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'produk'     => $product->nama,
            'harga'      => (int) $product->harga_default * $qty,
            'quantity'   => $qty,
            'unit_price' => (int) $product->harga_default,
        ]);

        return $order;
    }
}

