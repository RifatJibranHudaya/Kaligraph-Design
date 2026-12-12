<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductService
{
    /**
     * Create a product (custom_wa or ecommerce).
     */
    public static function createProduct(array $data, ?UploadedFile $file = null): Product
    {
        if (!isset($data['urutan'])) {
            $data['urutan'] = Product::max('urutan') + 1;
        }

        $data['tipe_produk'] = $data['tipe_produk'] ?? Product::TIPE_CUSTOM_WA;
        $data['harga_default'] = (int) ($data['harga_min'] ?? 0);

        // Auto-generate SKU for ecommerce if left empty
        if ($data['tipe_produk'] === Product::TIPE_ECOMMERCE && empty($data['sku'])) {
            $data['sku'] = 'EC-' . strtoupper(Str::random(6));
        }

        // Handle photo upload
        if ($file) {
            $filename = 'prod_' . Str::uuid() . '.webp';
            ImageUploadService::compressAndStore($file, 'products/' . $filename);
            $data['foto'] = $filename;
        }

        $product = Product::create($data);

        ActivityLogService::log(
            'create_product',
            'produk',
            "Produk '{$product->nama}' (" . $product->tipe_label . ") ditambahkan",
            $product->id
        );

        return $product;
    }

    /**
     * Update product details.
     */
    public static function updateProduct(Product $product, array $data, ?UploadedFile $file = null): Product
    {
        $data['tipe_produk'] = $data['tipe_produk'] ?? $product->tipe_produk;
        $data['harga_default'] = (int) ($data['harga_min'] ?? 0);

        if ($file) {
            // Delete old photo
            if ($product->foto) {
                Storage::disk('public')->delete('products/' . $product->foto);
                $legacy = public_path('uploads/products/' . $product->foto);
                if (file_exists($legacy)) {
                    @unlink($legacy);
                }
            }

            $filename = 'prod_' . Str::uuid() . '.webp';
            ImageUploadService::compressAndStore($file, 'products/' . $filename);
            $data['foto'] = $filename;
        }

        $product->update($data);

        ActivityLogService::log(
            'update_product',
            'produk',
            "Produk '{$product->nama}' (" . $product->tipe_label . ") diperbarui",
            $product->id
        );

        return $product;
    }

    /**
     * Adjust stock for e-commerce products.
     */
    public static function adjustStock(Product $product, int $newStock, ?string $reason = null): Product
    {
        $oldStock = $product->stock;
        $product->stock = max(0, $newStock);
        $product->save();

        $detail = "Penyesuaian stok produk '{$product->nama}' dari {$oldStock} menjadi {$product->stock}";
        if ($reason) {
            $detail .= " (Alasan: {$reason})";
        }

        ActivityLogService::log('adjust_stock', 'produk', $detail, $product->id);

        return $product;
    }

    /**
     * Delete product & cleanup storage.
     */
    public static function deleteProduct(Product $product): void
    {
        $nama = $product->nama;
        $id = $product->id;

        if ($product->foto) {
            Storage::disk('public')->delete('products/' . $product->foto);
            $legacy = public_path('uploads/products/' . $product->foto);
            if (file_exists($legacy)) {
                @unlink($legacy);
            }
        }

        $product->delete();

        ActivityLogService::log('delete_product', 'produk', "Produk '{$nama}' dihapus", $id);
    }

    /**
     * Compress image to WebP/JPEG for storage.
     */
    public static function compressAndStore(UploadedFile|string $sourcePath, string $storagePath, int $maxKB = 1024): void
    {
        ImageUploadService::compressAndStore($sourcePath, $storagePath, $maxKB);
    }
}
