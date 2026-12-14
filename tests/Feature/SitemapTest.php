<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_returns_xml_with_active_categories_and_products(): void
    {
        $category = Category::create([
            'nama'      => 'Neon Box Sitemap',
            'is_active' => true,
        ]);

        $active = Product::create([
            'nama'        => 'Produk Aktif Sitemap',
            'category_id' => $category->id,
            'tipe_produk' => Product::TIPE_ECOMMERCE,
            'harga_min'   => 100000,
            'is_active'   => true,
        ]);

        $inactive = Product::create([
            'nama'        => 'Produk Nonaktif Sitemap',
            'category_id' => $category->id,
            'tipe_produk' => Product::TIPE_ECOMMERCE,
            'harga_min'   => 100000,
            'is_active'   => false,
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/xml', $response->headers->get('Content-Type'));

        $xml = $response->getContent();

        $this->assertStringContainsString('<urlset', $xml);
        $this->assertStringContainsString(route('home'), $xml);
        $this->assertStringContainsString(route('katalog'), $xml);
        $this->assertStringContainsString(route('portofolio'), $xml);
        $this->assertStringContainsString(route('tentang_kami'), $xml);
        $this->assertStringContainsString(route('artikel'), $xml);
        $this->assertStringContainsString(route('katalog.kategori', $category->slug), $xml);
        $this->assertStringContainsString(route('katalog.detail', ['slug' => $category->slug, 'product' => $active->id]), $xml);
        $this->assertStringNotContainsString(route('katalog.detail', ['slug' => $category->slug, 'product' => $inactive->id]), $xml);
        $this->assertStringContainsString('<lastmod>', $xml);
    }

    public function test_sitemap_excludes_inactive_categories(): void
    {
        $inactive = Category::create([
            'nama'      => 'Kategori Nonaktif Sitemap',
            'is_active' => false,
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $this->assertStringNotContainsString(route('katalog.kategori', $inactive->slug), $response->getContent());
    }
}
