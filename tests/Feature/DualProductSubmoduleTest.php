<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DualProductSubmoduleTest extends TestCase
{
    use RefreshDatabase;
    /**
     * Test creating both custom_wa and ecommerce sub-module products.
     */
    public function test_can_create_custom_wa_and_ecommerce_products(): void
    {
        $uid = uniqid();
        $category = Category::create([
            'nama' => 'Category ' . $uid,
            'slug' => 'cat-' . $uid,
            'is_active' => true,
        ]);

        // 1. Create Custom WA Product
        $customProd = ProductService::createProduct([
            'nama' => 'Neon Box Custom Logo Perusahaan ' . $uid,
            'category_id' => $category->id,
            'tipe_produk' => Product::TIPE_CUSTOM_WA,
            'harga_min' => 750000,
            'harga_max' => 2500000,
            'deskripsi' => 'Ukuran dan bentuk bebas sesuai logo.',
            'is_active' => true,
        ]);

        $this->assertEquals(Product::TIPE_CUSTOM_WA, $customProd->tipe_produk);
        $this->assertTrue($customProd->isCustomWa());
        $this->assertFalse($customProd->isEcommerce());
        $this->assertEquals('Pesanan Kustom (WA)', $customProd->tipe_label);
        $this->assertStringContainsString('750.000', $customProd->harga_display);

        // 2. Create E-Commerce Product
        $ecommerceProd = ProductService::createProduct([
            'nama' => 'Trafo LED Waterproof 12V 400W ' . $uid,
            'category_id' => $category->id,
            'tipe_produk' => Product::TIPE_ECOMMERCE,
            'sku' => 'TF-' . strtoupper($uid),
            'stock' => 25,
            'harga_min' => 185000,
            'deskripsi' => 'Power supply trafo siap pakai.',
            'is_active' => true,
        ]);

        $this->assertEquals(Product::TIPE_ECOMMERCE, $ecommerceProd->tipe_produk);
        $this->assertTrue($ecommerceProd->isEcommerce());
        $this->assertFalse($ecommerceProd->isCustomWa());
        $this->assertEquals(25, $ecommerceProd->stock);
        $this->assertEquals('TF-' . strtoupper($uid), $ecommerceProd->sku);
        $this->assertEquals('E-Commerce (Ready Stock)', $ecommerceProd->tipe_label);

        // Clean up
        $customProd->delete();
        $ecommerceProd->delete();
        $category->delete();
    }

    /**
     * Test quick stock adjustment for e-commerce products.
     */
    public function test_quick_stock_adjustment(): void
    {
        $uid = uniqid();
        $product = Product::create([
            'nama' => 'Lampu Neon Flex LED ' . $uid,
            'tipe_produk' => Product::TIPE_ECOMMERCE,
            'sku' => 'NF-' . strtoupper($uid),
            'stock' => 10,
            'harga_default' => 85000,
            'harga_min' => 85000,
            'is_active' => true,
        ]);

        ProductService::adjustStock($product, 40, 'Restock kontainer');

        $product->refresh();
        $this->assertEquals(40, $product->stock);

        $product->delete();
    }

    /**
     * Test Catalog renders both types correctly with proper badge and CTA.
     */
    public function test_catalog_displays_submodule_badges_and_filters(): void
    {
        $uid = uniqid();
        $category = Category::create([
            'nama' => 'Huruf Timbul ' . $uid,
            'slug' => 'ht-' . $uid,
            'is_active' => true,
        ]);

        $pWa = Product::create([
            'category_id' => $category->id,
            'nama' => 'Huruf Timbul Custom ' . $uid,
            'tipe_produk' => Product::TIPE_CUSTOM_WA,
            'harga_default' => 15000,
            'harga_min' => 15000,
            'is_active' => true,
        ]);

        $pEc = Product::create([
            'category_id' => $category->id,
            'nama' => 'Lem Akrilik Khusus ' . $uid,
            'tipe_produk' => Product::TIPE_ECOMMERCE,
            'sku' => 'LEM-' . strtoupper($uid),
            'stock' => 50,
            'harga_default' => 45000,
            'harga_min' => 45000,
            'is_active' => true,
        ]);

        // Visit Category page
        $response = $this->get(route('katalog.kategori', $category->slug));
        $response->assertStatus(200);
        $response->assertSee('Huruf Timbul Custom ' . $uid);
        $response->assertSee('Lem Akrilik Khusus ' . $uid);
        $response->assertSee('Ready Stock');
        $response->assertSee('Custom WA');

        // Test filter ecommerce only
        $resEc = $this->get(route('katalog.kategori', ['slug' => $category->slug, 'tipe' => 'ecommerce']));
        $resEc->assertStatus(200);
        $resEc->assertSee('Lem Akrilik Khusus ' . $uid);
        $resEc->assertDontSee('Huruf Timbul Custom ' . $uid);

        // Test Detail Page of E-Commerce Product shows Instant Buy Midtrans button
        $resDetailEc = $this->get(route('katalog.detail', [$category->slug, $pEc->id]));
        $resDetailEc->assertStatus(200);
        $resDetailEc->assertSee('Bayar Sekarang via Midtrans');
        $resDetailEc->assertSee('Stok Tersedia: 50 pcs');

        // Test Detail Page of Custom WA Product shows WhatsApp Consultation button
        $resDetailWa = $this->get(route('katalog.detail', [$category->slug, $pWa->id]));
        $resDetailWa->assertStatus(200);
        $resDetailWa->assertSee('Konsultasi');
        $resDetailWa->assertSee('Pesan via WhatsApp');

        // Clean up
        $pWa->delete();
        $pEc->delete();
        $category->delete();
    }

    /**
     * Test Midtrans is only available for e-commerce orders and dedicated page works.
     */
    public function test_midtrans_only_available_for_ecommerce_orders(): void
    {
        $uid = uniqid();
        $customer = \App\Models\User::create([
            'username' => 'cust_' . $uid,
            'email'    => 'cust_' . $uid . '@example.com',
            'password' => bcrypt('password123'),
            'level'    => 'customer',
            'user_type'=> 'customer',
            'email_verified_at' => now(),
        ]);

        $ecProduct = Product::create([
            'nama'        => 'Lampu LED ' . $uid,
            'tipe_produk' => Product::TIPE_ECOMMERCE,
            'stock'       => 20,
            'harga_default' => 50000,
            'is_active'   => true,
        ]);

        $waProduct = Product::create([
            'nama'        => 'Neon Custom ' . $uid,
            'tipe_produk' => Product::TIPE_CUSTOM_WA,
            'harga_default' => 200000,
            'is_active'   => true,
        ]);

        // Create E-commerce Order
        $ecOrder = \App\Models\Order::create([
            'user_id'        => $customer->id,
            'total'          => 50000,
            'status'         => \App\Models\Order::STATUS_ORDER,
            'payment_status' => 'pending',
            'nama_pelanggan' => $customer->username,
        ]);
        \App\Models\OrderItem::create([
            'order_id'   => $ecOrder->id,
            'product_id' => $ecProduct->id,
            'produk'     => $ecProduct->nama,
            'harga'      => 50000,
            'quantity'   => 1,
            'unit_price' => 50000,
        ]);

        // Create Custom WA Order
        $waOrder = \App\Models\Order::create([
            'user_id'        => $customer->id,
            'total'          => 200000,
            'status'         => \App\Models\Order::STATUS_ORDER,
            'payment_status' => 'pending',
            'nama_pelanggan' => $customer->username,
        ]);
        \App\Models\OrderItem::create([
            'order_id'   => $waOrder->id,
            'product_id' => $waProduct->id,
            'produk'     => $waProduct->nama,
            'harga'      => 200000,
            'quantity'   => 1,
            'unit_price' => 200000,
        ]);

        $this->actingAs($customer, 'customer');

        // E-commerce order can access dedicated Midtrans page
        $resEc = $this->get(route('customer.order.midtrans', $ecOrder->id));
        $resEc->assertStatus(200);
        $resEc->assertSee('Pembayaran Online Midtrans #' . $ecOrder->id);

        // Custom WA order is blocked from Midtrans and redirected back with error
        $resWa = $this->get(route('customer.order.midtrans', $waOrder->id));
        $resWa->assertRedirect(route('customer.order.detail', $waOrder->id));
        $resWa->assertSessionHas('error');

        // Snap Token API is blocked for custom WA order
        $resSnap = $this->getJson(route('customer.order.snap.token', $waOrder->id));
        $resSnap->assertStatus(403);

        // Clean up
        $ecOrder->items()->delete();
        $ecOrder->delete();
        $waOrder->items()->delete();
        $waOrder->delete();
        $ecProduct->delete();
        $waProduct->delete();
        $customer->delete();
    }

    /**
     * Test customer can cancel an unpaid order and stock is returned properly.
     */
    public function test_customer_can_cancel_unpaid_order(): void
    {
        $uid = uniqid();
        $customer = \App\Models\User::create([
            'username' => 'cust_' . $uid,
            'email'    => 'cust_' . $uid . '@example.com',
            'password' => bcrypt('password123'),
            'level'    => 'customer',
            'user_type'=> 'customer',
            'email_verified_at' => now(),
        ]);

        $product = Product::create([
            'nama'          => 'Barang Ready ' . $uid,
            'tipe_produk'   => Product::TIPE_ECOMMERCE,
            'stock'         => 15,
            'harga_default' => 30000,
            'is_active'     => true,
        ]);

        $this->actingAs($customer, 'customer');

        // Customer uses Instant Buy for 2 pcs
        $instantRes = $this->postJson(route('customer.instant.buy', $product->id), ['quantity' => 2]);
        $instantRes->assertStatus(200);
        $orderId = $instantRes->json('order_id');

        // Verify stock decremented from 15 to 13
        $product->refresh();
        $this->assertEquals(13, $product->stock);

        // Verify Midtrans order redirects to dedicated Midtrans payment page (NOT manual payment page)
        $manualPage = $this->get(route('customer.order.detail', $orderId));
        $manualPage->assertRedirect(route('customer.order.midtrans', $orderId));

        $midtransPage = $this->get(route('customer.order.midtrans', $orderId));
        $midtransPage->assertStatus(200);
        $midtransPage->assertSee('Pembayaran Online Midtrans #' . $orderId);

        // Cancel the order
        $response = $this->post(route('customer.order.cancel', $orderId));
        $response->assertRedirect(route('customer.dashboard'));
        $response->assertSessionHas('success');

        // Verify stock is RESTORED from 13 back to 15!
        $product->refresh();
        $this->assertEquals(15, $product->stock);

        $order = \App\Models\Order::find($orderId);
        $this->assertEquals(\App\Models\Order::STATUS_CANCELLED, $order->status);

        // Clean up
        $order->items()->delete();
        $order->delete();
        $product->delete();
        $customer->delete();
    }

    /**
     * Test OTP rate limiter and 60-second cooldown.
     */
    public function test_otp_email_has_rate_limit_and_cooldown(): void
    {
        $uid = uniqid();
        $user = \App\Models\User::create([
            'username' => 'user_' . $uid,
            'email'    => 'user_' . $uid . '@example.com',
            'password' => bcrypt('password123'),
            'level'    => 'customer',
            'user_type'=> 'customer',
            'email_verified_at' => now(),
        ]);

        // First OTP request succeeds
        $res1 = $this->post(route('password.email'), ['email' => $user->email]);
        $res1->assertRedirect(route('password.otp.verify'));

        // Immediate second OTP request triggers 60s cooldown error
        $res2 = $this->post(route('password.email'), ['email' => $user->email]);
        $res2->assertSessionHasErrors(['email']);

        // Clean up
        \DB::table('password_otp_codes')->where('email', $user->email)->delete();
        $user->delete();
    }

    /**
     * Test Midtrans payment requires shipping address before snap payment can proceed.
     */
    public function test_midtrans_payment_requires_shipping_address(): void
    {
        $uid = uniqid();
        $customer = \App\Models\User::create([
            'username' => 'cust_ship_' . $uid,
            'email'    => 'cust_ship_' . $uid . '@example.com',
            'password' => bcrypt('password123'),
            'level'    => 'customer',
            'user_type'=> 'customer',
            'email_verified_at' => now(),
        ]);

        $product = Product::create([
            'nama'          => 'Produk Midtrans ' . $uid,
            'tipe_produk'   => Product::TIPE_ECOMMERCE,
            'stock'         => 10,
            'harga_default' => 50000,
            'is_active'     => true,
        ]);

        $order = \App\Models\Order::create([
            'user_id'        => $customer->id,
            'total'          => 50000,
            'status'         => \App\Models\Order::STATUS_ORDER,
            'payment_status' => 'pending',
            'payment_method' => 'midtrans',
            'nama_pelanggan' => $customer->username,
            'alamat'         => '',
        ]);
        \App\Models\OrderItem::create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'produk'     => $product->nama,
            'harga'      => 50000,
            'quantity'   => 1,
            'unit_price' => 50000,
        ]);

        $this->actingAs($customer, 'customer');

        // 1. Initial attempt to get snap token is blocked because address is empty
        $snapRes = $this->getJson(route('customer.order.snap.token', $order->id));
        $snapRes->assertStatus(422);
        $snapRes->assertJsonFragment(['status' => 'error']);

        // 2. Nationwide shipping: area outside Central Java uses default national rate (no 422 rejection, no Rp 0 loophole)
        $nationalRes = $this->postJson(route('customer.order.shipping.save', $order->id), [
            'shipping_province' => 'Jawa Barat',
            'shipping_regency'  => 'Kota Bandung',
            'shipping_district' => 'Bandung Kulon',
            'shipping_village'  => 'Gempol Sari',
            'shipping_detail'   => 'Jl. Contoh Alamat No. 99 RT 01 RW 02',
        ]);
        $nationalRes->assertStatus(200);
        $nationalRes->assertJsonFragment([
            'status'        => 'success',
            'shipping_cost' => (int) config('shop.default_shipping_cost', 35000),
        ]);

        // 3. Save shipping address with covered regency (Kota Semarang)
        $shipRes = $this->postJson(route('customer.order.shipping.save', $order->id), [
            'shipping_province' => 'Jawa Tengah',
            'shipping_regency'  => 'Kota Semarang',
            'shipping_district' => 'Semarang Tengah',
            'shipping_village'  => 'Pandansari',
            'shipping_detail'   => 'Jl. Pemuda No. 45',
        ]);
        $shipRes->assertStatus(200);
        $shipRes->assertJsonFragment(['status' => 'success']);

        // 4. Verify order address and shipping cost are now updated with covered rate
        $order->refresh();
        $this->assertEquals('Jawa Tengah', $order->shipping_province);
        $this->assertEquals('Kota Semarang', $order->shipping_regency);
        $this->assertEquals(15000, $order->shipping_cost);
        $this->assertStringContainsString('Pandansari', $order->alamat);
        $this->assertStringContainsString('Semarang Tengah', $order->alamat);

        // Clean up
        $order->items()->delete();
        $order->delete();
        $product->delete();
        $customer->delete();
    }

    /**
     * Test Midtrans payment success callback and status sync updates order to dikemas and records payment.
     */
    public function test_midtrans_payment_success_callback_tidak_mempercayai_payload_browser(): void
    {
        $customer = User::create([
            'username'   => 'midtrans_payer_' . uniqid(),
            'email'      => 'payer_' . uniqid() . '@example.com',
            'phone'      => '081234567890',
            'password'   => bcrypt('Secret123!'),
            'user_type'  => 'customer',
            'level'      => 'customer',
            'email_verified_at' => now(),
            'is_active'  => 1,
        ]);

        $product = Product::create([
            'nama'         => 'E-Commerce Item ' . uniqid(),
            'slug'         => 'e-commerce-item-' . uniqid(),
            'tipe_produk'  => Product::TIPE_ECOMMERCE,
            'harga'        => 200000,
            'stock'        => 5,
            'is_active'    => true,
        ]);

        $order = Order::create([
            'user_id'           => $customer->id,
            'nama_pelanggan'    => $customer->username,
            'no_hp'             => $customer->phone,
            'alamat'            => 'Jl. Test No. 1',
            'total'             => 200000,
            'status'            => Order::STATUS_ORDER,
            'payment_status'    => 'pending',
            'payment_method'    => 'midtrans',
            'stock_deducted'    => false,
            'shipping_province' => 'Jawa Tengah',
            'shipping_detail'   => 'Jl. Test No. 1',
        ]);

        \App\Models\OrderItem::create([
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'produk'     => $product->nama,
            'harga'      => 100000,
            'quantity'   => 2,
            'unit_price' => 100000,
        ]);

        $this->actingAs($customer, 'customer');

        // Tanpa konfigurasi Midtrans, endpoint tidak boleh mencatat pembayaran
        // hanya berdasarkan payload dari browser.
        config(['services.midtrans.server_key' => '']);

        $response = $this->postJson(route('customer.order.midtrans.success', $order->id), [
            'result' => [
                'transaction_id' => 'TEST-TRX-' . uniqid(),
                'payment_type'   => 'bank_transfer',
                'gross_amount'   => 200000,
            ],
        ]);

        $response->assertStatus(503);

        $order->refresh();
        $product->refresh();

        $this->assertEquals(0, $order->payments()->count());
        $this->assertEquals('pending', $order->payment_status);
        $this->assertEquals(Order::STATUS_ORDER, $order->status);
        $this->assertEquals(0, $order->total_dibayar);
        $this->assertEquals(5, $product->stock);

        // Clean up
        $order->payments()->delete();
        $order->items()->delete();
        $order->delete();
        $product->delete();
        $customer->delete();
    }

    /**
     * Test Status Pengerjaan has submodules (manual vs midtrans).
     */
    public function test_status_pengerjaan_submodules(): void
    {
        $uid = uniqid();
        $admin = \App\Models\User::create([
            'username' => 'admin_sub_' . $uid,
            'email'    => 'admin_sub_' . $uid . '@example.com',
            'password' => bcrypt('password123'),
            'level'    => 'superadmin',
            'user_type'=> 'admin',
        ]);

        $manualOrder = \App\Models\Order::create([
            'user_id'        => $admin->id,
            'total'          => 150000,
            'status'         => \App\Models\Order::STATUS_ORDER,
            'payment_status' => 'pending',
            'payment_method' => 'manual',
            'nama_pelanggan' => 'Pelanggan Manual ' . $uid,
            'alamat'         => 'Workshop Manual',
        ]);

        $midtransOrder = \App\Models\Order::create([
            'user_id'        => $admin->id,
            'total'          => 350000,
            'status'         => \App\Models\Order::STATUS_ORDER,
            'payment_status' => 'pending',
            'payment_method' => 'midtrans',
            'nama_pelanggan' => 'Pelanggan Midtrans ' . $uid,
            'alamat'         => 'Online Customer',
        ]);

        $this->actingAs($admin, 'web');

        // Submodule 'semua' renders both
        $resSemua = $this->get(route('status_order.index', ['submodule' => 'semua']));
        $resSemua->assertStatus(200);
        $resSemua->assertSee('Submodul Manual');
        $resSemua->assertSee('Submodul Midtrans');
        $resSemua->assertSee('Pelanggan Manual ' . $uid);
        $resSemua->assertSee('Pelanggan Midtrans ' . $uid);

        // Submodule 'manual' renders only manual order
        $resManual = $this->get(route('status_order.index', ['submodule' => 'manual']));
        $resManual->assertStatus(200);
        $resManual->assertSee('Pelanggan Manual ' . $uid);
        $resManual->assertDontSee('Pelanggan Midtrans ' . $uid);

        // Submodule 'midtrans' renders only midtrans order
        $resMidtrans = $this->get(route('status_order.index', ['submodule' => 'midtrans']));
        $resMidtrans->assertStatus(200);
        $resMidtrans->assertSee('Pelanggan Midtrans ' . $uid);
        $resMidtrans->assertDontSee('Pelanggan Manual ' . $uid);

        // Verify detail order page opens with 200 without route exception
        $resDetail = $this->get(route('pembayaran.detail.order', $midtransOrder->id));
        $resDetail->assertStatus(200);

        // Clean up
        $manualOrder->delete();
        $midtransOrder->delete();
        $admin->delete();
    }

    /**
     * Test local Wilayah Indonesia API endpoints (provinces, regencies, etc).
     */
    public function test_wilayah_api_endpoints(): void
    {
        $provRes = $this->getJson(route('api.wilayah.provinces'));
        $provRes->assertStatus(200);
        $this->assertNotEmpty($provRes->json());
        $this->assertGreaterThanOrEqual(34, count($provRes->json()));

        $regRes = $this->getJson(route('api.wilayah.regencies', 32));
        $regRes->assertStatus(200);
        $this->assertNotEmpty($regRes->json());
    }
}
