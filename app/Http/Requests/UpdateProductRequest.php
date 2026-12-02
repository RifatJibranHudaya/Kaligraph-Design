<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     * Strip thousand separators and format currency and decimal inputs.
     */
    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['harga_min', 'harga_max', 'price_per_m2', 'berat_gram', 'panjang_cm', 'lebar_cm', 'tinggi_cm', 'stock'] as $field) {
            if ($this->has($field) && $this->input($field) !== null && $this->input($field) !== '') {
                $raw = preg_replace('/[^\d]/', '', (string) $this->input($field));
                $merge[$field] = $raw !== '' ? (int) $raw : null;
            }
        }

        if ($this->has('min_area_m2') && $this->input('min_area_m2') !== null && $this->input('min_area_m2') !== '') {
            $raw = trim(str_replace(',', '.', (string) $this->input('min_area_m2')));
            $raw = preg_replace('/[^\d.]/', '', $raw);
            $merge['min_area_m2'] = is_numeric($raw) ? (float) $raw : 1.0;
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product ? $product->id : null;
        $tipe = $this->input('tipe_produk', $product?->tipe_produk);
        $isEcommerce = $tipe === 'ecommerce';

        return [
            'nama'         => 'required|string|max:100',
            'category_id'  => 'nullable|integer|exists:categories,id',
            'tipe_produk'  => 'nullable|string|in:custom_wa,ecommerce',
            'price_mode'   => 'nullable|string|in:range_only,calculator_only,both',
            'harga_min'    => 'required|numeric|min:0|max:999999999999',
            'harga_max'    => 'nullable|numeric|min:0|max:999999999999',
            'price_per_m2' => 'nullable|numeric|min:0|max:999999999999',
            'min_area_m2'  => 'nullable|numeric|min:0.01|max:9999',
            'berat_gram'   => ($isEcommerce ? 'required' : 'nullable') . '|integer|min:' . ($isEcommerce ? '1' : '0') . '|max:99999999',
            'panjang_cm'   => 'nullable|integer|min:0|max:99999',
            'lebar_cm'     => 'nullable|integer|min:0|max:99999',
            'tinggi_cm'    => 'nullable|integer|min:0|max:99999',
            'deskripsi'    => 'nullable|string|max:5000',
            'foto'         => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'urutan'       => 'nullable|integer|min:0|max:9999',
            'stock'        => 'nullable|integer|min:0|max:999999',
            'sku'          => 'nullable|string|max:50|unique:products,sku,' . $productId,
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'       => 'Nama produk wajib diisi.',
            'harga_min.required'  => 'Harga minimum wajib diisi.',
            'berat_gram.required' => 'Berat produk (gram) wajib diisi untuk produk e-commerce.',
            'berat_gram.min'      => 'Berat produk e-commerce minimal 1 gram.',
            'foto.image'          => 'File yang diupload harus berupa gambar.',
            'foto.mimes'          => 'Format foto harus JPEG, PNG, atau WebP.',
            'foto.max'            => 'Ukuran foto maksimal 3 MB.',
            'sku.unique'          => 'SKU sudah digunakan produk lain.',
        ];
    }
}
