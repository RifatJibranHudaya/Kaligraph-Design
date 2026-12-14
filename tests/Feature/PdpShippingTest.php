<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ShippingRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PdpShippingTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(): Product
    {
        $category = Category::create([
            'nama'      => 'Kategori Ongkir PDP',
            'is_active' => true,
        ]);

        return Product::create([
            'nama'        => 'Produk Cek Ongkir PDP',
            'category_id' => $category->id,
            'tipe_produk' => Product::TIPE_ECOMMERCE,
            'harga_min'   => 100000,
            'is_active'   => true,
        ]);
    }

    public function test_product_detail_page_contains_shipping_estimate_card(): void
    {
        $product = $this->makeProduct();

        $response = $this->get(route('katalog.detail', [
            'slug'    => $product->category->slug,
            'product' => $product->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Cek Estimasi Ongkir');
        $response->assertSee('ongkir-province', false);
        $response->assertSee('ongkir-regency', false);
        $response->assertSee('ongkir-result', false);
        $response->assertSee('Ongkir final dihitung ulang saat checkout');
    }

    public function test_shipping_rate_returns_local_rate_from_master(): void
    {
        ShippingRate::create([
            'area_name'       => 'Kota Semarang',
            'regency_keyword' => 'KOTA SEMARANG',
            'biaya_kirim'     => 15000,
            'is_active'       => true,
        ]);

        $response = $this->getJson(route('api.wilayah.shipping_rate', ['regency' => 'KOTA SEMARANG']));

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'available'   => true,
            'is_local'    => true,
            'area_name'   => 'Kota Semarang',
            'biaya_kirim' => 15000,
        ]);
    }

    public function test_shipping_rate_falls_back_to_default_national_rate(): void
    {
        $response = $this->getJson(route('api.wilayah.shipping_rate', ['regency' => 'KOTA BANDUNG']));

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'available'   => true,
            'is_local'    => false,
            'biaya_kirim' => (int) config('shop.default_shipping_cost', 35000),
        ]);
    }
}
