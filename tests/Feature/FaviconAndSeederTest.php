<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategoryAndProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaviconAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_favicon_assets_exist_and_are_not_empty(): void
    {
        foreach (['favicon.svg', 'favicon.ico', 'apple-touch-icon.png'] as $asset) {
            $path = public_path($asset);
            $this->assertFileExists($path);
            $this->assertGreaterThan(0, filesize($path), "File {$asset} tidak boleh 0 byte.");
        }
    }

    public function test_guest_and_admin_layouts_render_favicon_and_theme_color_tags(): void
    {
        $guestRes = $this->get('/');
        $guestRes->assertStatus(200);
        $guestRes->assertSee('rel="icon"', false);
        $guestRes->assertSee('favicon.svg', false);
        $guestRes->assertSee('favicon.ico', false);
        $guestRes->assertSee('apple-touch-icon', false);
        $guestRes->assertSee('name="theme-color" content="#0064e0"', false);

        $admin = User::create([
            'username'  => 'admin_favicon_' . uniqid(),
            'email'     => 'admin_favicon_' . uniqid() . '@example.com',
            'password'  => bcrypt('password123'),
            'level'     => 'superadmin',
            'user_type' => 'admin',
        ]);

        $adminRes = $this->actingAs($admin, 'web')->get(route('dashboard'));
        $adminRes->assertStatus(200);
        $adminRes->assertSee('rel="icon"', false);
        $adminRes->assertSee('favicon.svg', false);
        $adminRes->assertSee('favicon.ico', false);
        $adminRes->assertSee('apple-touch-icon', false);
        $adminRes->assertSee('name="theme-color" content="#0064e0"', false);
    }

    public function test_category_and_product_seeder_creates_nine_services_idempotently(): void
    {
        // Simulasikan data produk Pylon lama untuk memastikan de-duplikasi berjalan
        $pylonCat = Category::create([
            'nama'      => 'Pylon Sign & Totem Gedung',
            'slug'      => 'pylon-sign-totem',
            'is_active' => true,
        ]);
        Product::create([
            'category_id'   => $pylonCat->id,
            'nama'          => 'Pylon Sign ACP & Neon Box LED Gedung',
            'tipe_produk'   => Product::TIPE_CUSTOM_WA,
            'harga_min'     => 3500000,
            'harga_default' => 3500000,
            'is_active'     => true,
        ]);

        $this->seed(CategoryAndProductSeeder::class);

        $expected = [
            'Huruf Timbul'   => 'huruf-timbul',
            'Neon Box'       => 'neon-box-akrilik-led',
            'Totem Sign'     => 'pylon-sign-totem',
            'Pylon Sign'     => 'pylon-sign-totem',
            'Reklame'        => 'reklame',
            'Neon Flex'      => 'neon-flex-wire-sign',
            'Ornamen Mihrab' => 'ornamen-islami',
            'Ornamen Islam'  => 'ornamen-islami',
            'Jasa CNC'       => 'bengkel-las-konstruksi',
        ];

        $this->assertDatabaseMissing('products', [
            'nama' => 'Pylon Sign ACP & Neon Box LED Gedung',
        ]);

        foreach ($expected as $productName => $categorySlug) {
            $category = Category::where('slug', $categorySlug)->first();
            $this->assertNotNull($category, "Kategori {$categorySlug} harus ada.");

            $product = Product::where('nama', $productName)->first();
            $this->assertNotNull($product, "Produk {$productName} harus ada.");
            $this->assertEquals($category->id, $product->category_id);
            $this->assertGreaterThan(0, $product->harga_min);
            $this->assertGreaterThan(0, $product->harga_max);
            $this->assertGreaterThan(0, $product->harga_default);
            $this->assertEquals(Product::TIPE_CUSTOM_WA, $product->tipe_produk);
        }

        $countAfterFirstRun = Product::count();
        $catCountAfterFirstRun = Category::count();

        // Jalankan seeder kedua kalinya — jumlah kategori & produk harus tetap sama (idempoten)
        $this->seed(CategoryAndProductSeeder::class);

        $this->assertSame($countAfterFirstRun, Product::count());
        $this->assertSame($catCountAfterFirstRun, Category::count());
    }
}
