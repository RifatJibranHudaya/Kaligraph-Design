<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\TelegramService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderPaymentHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Jangan pernah mengirim notifikasi sungguhan saat test.
        config([
            'services.telegram.bot_token' => null,
            'services.telegram.chat_id' => null,
            'shop.notifications.email' => false,
        ]);
    }

    public function test_sisa_tagihan_termasuk_ongkos_kirim(): void
    {
        $order = $this->makeOrder([
            'total' => 100000,
            'shipping_cost' => 15000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'jumlah' => 50000,
            'metode' => 'transfer',
            'tanggal_bayar' => now()->toDateString(),
        ]);

        $order->refresh();

        $this->assertSame(115000, $order->grand_total);
        $this->assertSame(50000, $order->total_dibayar);
        $this->assertSame(65000, $order->sisa_tagihan);
    }

    public function test_command_membatalkan_order_midtrans_kadaluwarsa_dan_mengembalikan_stok(): void
    {
        $product = $this->makeProduct(stock: 10);
        $order = $this->makeOrder([
            'total' => 100000,
            'status' => Order::STATUS_ORDER,
            'payment_method' => 'midtrans',
            'payment_status' => 'pending',
            'stock_deducted' => true,
            'created_at' => now()->subHours(3),
        ], $product, 2);

        $this->artisan('orders:expire-unpaid', ['--minutes' => 120])
            ->assertExitCode(0);

        $order->refresh();
        $product->refresh();

        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertSame('expired', $order->payment_status);
        $this->assertFalse($order->stock_deducted);
        $this->assertSame(12, $product->stock);
    }

    public function test_webhook_menolak_signature_palsu(): void
    {
        config(['services.midtrans.server_key' => 'test-key']);

        $order = $this->makeOrder([
            'total' => 100000,
            'payment_method' => 'midtrans',
            'stock_deducted' => true,
        ]);

        $payload = $this->midtransPayload($order, 'settlement', 100000, 'tx-fake');
        $payload['signature_key'] = 'signature-palsu';

        $result = (new MidtransService)->handleNotification($payload);

        $this->assertSame('error', $result['status']);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_webhook_mencatat_pembayaran_sekali_saja(): void
    {
        config(['services.midtrans.server_key' => 'test-key']);

        $order = $this->makeOrder([
            'total' => 100000,
            'payment_method' => 'midtrans',
            'stock_deducted' => true,
        ]);

        $payload = $this->midtransPayload($order, 'settlement', 100000, 'tx-abc');
        $service = new MidtransService;

        $service->handleNotification($payload);
        $service->handleNotification($payload);

        $order->refresh();

        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'midtrans_transaction_id' => 'tx-abc',
            'jumlah' => 100000,
        ]);
        $this->assertSame('verified', $order->payment_status);
        $this->assertSame(Order::STATUS_DIKEMAS, $order->status);
        $this->assertSame(0, $order->sisa_tagihan);
    }

    public function test_webhook_expire_membatalkan_order_dan_mengembalikan_stok(): void
    {
        config(['services.midtrans.server_key' => 'test-key']);

        $product = $this->makeProduct(stock: 10);
        $order = $this->makeOrder([
            'total' => 100000,
            'payment_method' => 'midtrans',
            'stock_deducted' => true,
        ], $product, 2);

        $result = (new MidtransService)->handleNotification(
            $this->midtransPayload($order, 'expire', 100000, 'tx-expired')
        );

        $order->refresh();
        $product->refresh();

        $this->assertSame('success', $result['status']);
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertSame('expired', $order->payment_status);
        $this->assertFalse($order->stock_deducted);
        $this->assertSame(12, $product->stock);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_telegram_mengirim_detail_order(): void
    {
        config([
            'services.telegram.bot_token' => '123:ABC',
            'services.telegram.chat_id' => '999',
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $product = $this->makeProduct(stock: 5, price: 50000);
        $order = $this->makeOrder([
            'total' => 100000,
            'shipping_cost' => 15000,
            'nama_pelanggan' => 'Budi <Test>',
        ], $product, 2);

        $sent = app(TelegramService::class)->notifyOrderCreated($order, 'Checkout Online');

        $this->assertTrue($sent);

        Http::assertSent(function ($request) use ($order) {
            return str_contains($request->url(), '/bot123:ABC/sendMessage')
                && (string) $request['chat_id'] === '999'
                && str_contains($request['text'], 'ORDER BARU')
                && str_contains($request['text'], '#'.$order->id)
                && str_contains($request['text'], 'ongkir')
                && str_contains($request['text'], 'Budi &lt;Test&gt;');
        });
    }

    public function test_callback_sukses_tidak_membuat_pembayaran_dari_payload_browser(): void
    {
        config(['services.midtrans.server_key' => '']);

        $customer = User::create([
            'username' => 'customer_test',
            'email' => 'customer_test@example.com',
            'phone' => '08123456789',
            'password' => bcrypt('password'),
            'level' => 'customer',
            'user_type' => 'customer',
            'email_verified_at' => now(),
        ]);

        $order = $this->makeOrder([
            'user_id' => $customer->id,
            'total' => 100000,
            'payment_method' => 'midtrans',
            'stock_deducted' => true,
        ]);

        $this->actingAs($customer, 'customer')
            ->postJson(route('customer.order.midtrans.success', $order->id), [
                'result' => [
                    'transaction_id' => 'tx-palsu',
                    'gross_amount' => 100000,
                    'payment_type' => 'qris',
                ],
            ])
            ->assertStatus(503);

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    private function makeProduct(int $stock = 10, int $price = 50000): Product
    {
        $suffix = uniqid();

        return Product::create([
            'nama' => 'Produk Uji '.$suffix,
            'sku' => 'TEST-'.strtoupper($suffix),
            'tipe_produk' => Product::TIPE_ECOMMERCE,
            'harga_default' => $price,
            'harga_min' => $price,
            'harga_max' => $price,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }

    private function makeOrder(array $overrides = [], ?Product $product = null, int $quantity = 1): Order
    {
        $createdAt = $overrides['created_at'] ?? null;
        unset($overrides['created_at']);

        $order = Order::create(array_merge([
            'user_id' => null,
            'total' => 100000,
            'status' => Order::STATUS_ORDER,
            'payment_method' => 'midtrans',
            'payment_status' => 'pending',
            'stock_deducted' => false,
            'nama_pelanggan' => 'Pelanggan Uji',
            'no_hp' => '081200000000',
            'alamat' => 'Jl. Uji No. 1',
            'shipping_cost' => 0,
        ], $overrides));

        if ($createdAt) {
            $order->forceFill(['created_at' => $createdAt])->saveQuietly();
            $order->refresh();
        }

        if ($product) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'produk' => $product->nama,
                'harga' => (int) $product->harga_default * $quantity,
                'quantity' => $quantity,
                'unit_price' => (int) $product->harga_default,
            ]);
        }

        return $order;
    }

    private function midtransPayload(Order $order, string $transactionStatus, int $grossAmount, string $transactionId): array
    {
        $orderId = 'ORDER-'.$order->id;
        $statusCode = '200';
        $serverKey = config('services.midtrans.server_key');

        return [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => (string) $grossAmount,
            'signature_key' => hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey),
            'transaction_status' => $transactionStatus,
            'transaction_id' => $transactionId,
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
        ];
    }
}
