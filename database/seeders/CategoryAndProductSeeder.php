<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CategoryAndProductSeeder extends Seeder
{
    public function run(): void
    {
        // De-duplikasi Pylon: rename produk lama sebelum updateOrCreate agar tidak membuat produk kembar.
        $oldPylon = Product::where('nama', 'Pylon Sign ACP & Neon Box LED Gedung')->first();
        if ($oldPylon && ! Product::where('nama', 'Pylon Sign')->exists()) {
            $oldPylon->update(['nama' => 'Pylon Sign']);
        }

        $categories = [
            [
                'nama' => 'Neon Box Akrilik & LED',
                'slug' => 'neon-box-akrilik-led',
                'deskripsi' => 'Solusi neon box modern berbahan akrilik berkualitas tinggi dengan pencahayaan modul LED super terang dan hemat daya.',
                'emoji' => null,
                'urutan' => 1,
                'is_active' => true,
                'products' => [
                    [
                        'nama' => 'Neon Box',
                        'tipe_produk' => Product::TIPE_CUSTOM_WA,
                        'price_mode' => Product::PRICE_MODE_BOTH,
                        'harga_min' => 350000,
                        'harga_max' => 900000,
                        'harga_default' => 350000,
                        'price_per_m2' => 850000,
                        'min_area_m2' => 1,
                        'emoji' => null,
                        'deskripsi' => 'Pembuatan neon box custom akrilik, flexy backlite, maupun frame aluminium dengan pencahayaan modul LED hemat daya dan tahan cuaca.',
                        'urutan' => 2,
                    ],
                    [
                        'nama' => 'Neon Box Akrilik Bulat / Round',
                        'harga_min' => 450000,
                        'harga_max' => 900000,
                        'harga_default' => 450000,
                        'deskripsi' => 'Neon box bulat diameter 40-80cm dengan frame aluminium profile, visual akrilik 3mm cutting sticker/flatbed printing, pencahayaan LED modul waterproof.',
                        'urutan' => 10,
                    ],
                    [
                        'nama' => 'Neon Box Akrilik Kotak / Persegi',
                        'harga_min' => 350000,
                        'harga_max' => 750000,
                        'harga_default' => 350000,
                        'deskripsi' => 'Neon box standar persegi berbagai ukuran custom. Frame galvanis anti-karat / aluminium, cover akrilik susu dengan stiker oracal transparan.',
                        'urutan' => 11,
                    ],
                    [
                        'nama' => 'Neon Box Slim / Frame Tipis',
                        'harga_min' => 400000,
                        'harga_max' => 850000,
                        'harga_default' => 400000,
                        'deskripsi' => 'Neon box tipis ultra-slim modern untuk interior toko, mall, atau menu board restoran fast food. Elegan & hemat tempat.',
                        'urutan' => 12,
                    ],
                ],
            ],
            [
                'nama' => 'Huruf Timbul (Channel Letter)',
                'slug' => 'huruf-timbul',
                'deskripsi' => 'Huruf 3D timbul berbahan stainless steel, akrilik, galvanis, atau kuningan dengan pencahayaan LED menyala depan (frontlit) atau belakang (backlit/halo).',
                'emoji' => null,
                'urutan' => 2,
                'is_active' => true,
                'products' => [
                    [
                        'nama' => 'Huruf Timbul',
                        'tipe_produk' => Product::TIPE_CUSTOM_WA,
                        'price_mode' => Product::PRICE_MODE_BOTH,
                        'harga_min' => 12000,
                        'harga_max' => 35000,
                        'harga_default' => 12000,
                        'price_per_m2' => 950000,
                        'min_area_m2' => 1,
                        'emoji' => null,
                        'deskripsi' => 'Pembuatan huruf timbul 3D berbahan akrilik, stainless steel, galvanis, atau kuningan dengan opsi pencahayaan LED frontlit maupun backlit.',
                        'urutan' => 1,
                    ],
                    [
                        'nama' => 'Huruf Timbul Stainless Mirror / Hairline',
                        'harga_min' => 12000,
                        'harga_max' => 25000,
                        'harga_default' => 12000,
                        'deskripsi' => 'Huruf timbul stainless steel plat 0.8mm - 1.2mm anti karat, finishing mirror (mengkilap) atau hairline (doff). Dihitung per cm tinggi huruf.',
                        'urutan' => 10,
                    ],
                    [
                        'nama' => 'Huruf Timbul Akrilik LED Nyala Depan',
                        'harga_min' => 15000,
                        'harga_max' => 30000,
                        'harga_default' => 15000,
                        'deskripsi' => 'Huruf timbul akrilik 3mm dengan pencahayaan modul LED di dalam huruf. Cahaya terang merata, sangat menarik di malam hari.',
                        'urutan' => 11,
                    ],
                    [
                        'nama' => 'Huruf Timbul Backlit Halo Light',
                        'harga_min' => 18000,
                        'harga_max' => 35000,
                        'harga_default' => 18000,
                        'deskripsi' => 'Kombinasi bodi logam stainless dengan efek pendaran cahaya LED dari belakang huruf memantul ke dinding (halo effect). Mewah & eksklusif.',
                        'urutan' => 12,
                    ],
                ],
            ],
            [
                'nama' => 'Neon Flex & Wire Sign',
                'slug' => 'neon-flex-wire-sign',
                'deskripsi' => 'Lampu tulisan atau logo artistik fleksibel berbasis LED flex silicon. Cocok untuk kafe, kamar tidur, photobooth, bar, dan backdrop estetis.',
                'emoji' => null,
                'urutan' => 3,
                'is_active' => true,
                'products' => [
                    [
                        'nama' => 'Neon Flex',
                        'tipe_produk' => Product::TIPE_CUSTOM_WA,
                        'price_mode' => Product::PRICE_MODE_RANGE_ONLY,
                        'harga_min' => 250000,
                        'harga_max' => 1200000,
                        'harga_default' => 250000,
                        'emoji' => null,
                        'deskripsi' => 'Layanan custom lampu tulisan dan logo neon flex LED 12V di atas alas akrilik bening, lengkap dengan adaptor dan pengaturan kecerahan.',
                        'urutan' => 6,
                    ],
                    [
                        'nama' => 'Custom Neon Flex Quote / Tulisan Estetik',
                        'harga_min' => 250000,
                        'harga_max' => 600000,
                        'harga_default' => 250000,
                        'deskripsi' => 'Custom font tulisan aesthetic neon flex 12V dengan alas akrilik bening 4mm + adaptor + dimmer controller. Bebas request kata-kata.',
                        'urutan' => 10,
                    ],
                    [
                        'nama' => 'Neon Flex Logo Cafe & Coffee Shop',
                        'harga_min' => 450000,
                        'harga_max' => 1200000,
                        'harga_default' => 450000,
                        'deskripsi' => 'Neon flex desain logo kafe, restoran, studio gym, atau barbershop dengan perpaduan warna neon kontras dan tahan lama.',
                        'urutan' => 11,
                    ],
                ],
            ],
            [
                'nama' => 'Bengkel Las & Konstruksi',
                'slug' => 'bengkel-las-konstruksi',
                'deskripsi' => 'Layanan pengerjaan las besi, kanopi galvalum/kaca tempered, pagar minimalis, tralis jendela, rolling door, railing tangga, dan jasa potong CNC.',
                'emoji' => null,
                'urutan' => 4,
                'is_active' => true,
                'products' => [
                    [
                        'nama' => 'Jasa CNC',
                        'tipe_produk' => Product::TIPE_CUSTOM_WA,
                        'price_mode' => Product::PRICE_MODE_RANGE_ONLY,
                        'harga_min' => 150000,
                        'harga_max' => 1500000,
                        'harga_default' => 150000,
                        'emoji' => null,
                        'deskripsi' => 'Jasa potong dan ukir CNC Router / Laser presisi untuk material ACP, akrilik, PVC board, kayu, hingga plat logam sesuai desain custom.',
                        'urutan' => 9,
                    ],
                    [
                        'nama' => 'Kanopi Besi Hollow & Atap Alderon / Galvalum',
                        'harga_min' => 350000,
                        'harga_max' => 650000,
                        'harga_default' => 350000,
                        'deskripsi' => 'Pemasangan kanopi carport rangka besi hollow galvanis finishing cat semprot anti karat, atap uPVC alderon dingin & peredam suara hujan.',
                        'urutan' => 10,
                    ],
                    [
                        'nama' => 'Pagar Minimalis Modern & Woodplank',
                        'harga_min' => 400000,
                        'harga_max' => 750000,
                        'harga_default' => 400000,
                        'deskripsi' => 'Pagar rumah minimalis perpaduan besi hollow galvanis dan papan woodplank motif kayu tahan cuaca & rayap.',
                        'urutan' => 11,
                    ],
                    [
                        'nama' => 'Tralis Jendela & Pintu Pengaman Besi',
                        'harga_min' => 200000,
                        'harga_max' => 450000,
                        'harga_default' => 200000,
                        'deskripsi' => 'Tralis pengaman jendela besi nako / square hollow motif minimalis kokoh dan presisi.',
                        'urutan' => 12,
                    ],
                ],
            ],
            [
                'nama' => 'Pylon Sign & Totem Gedung',
                'slug' => 'pylon-sign-totem',
                'deskripsi' => 'Papan petunjuk & signage berdiri vertikal (freestanding) untuk pom bensin SPBU, gedung perkantoran, perbankan, dealer mobil, dan ruko.',
                'emoji' => null,
                'urutan' => 5,
                'is_active' => true,
                'products' => [
                    [
                        'nama' => 'Totem Sign',
                        'tipe_produk' => Product::TIPE_CUSTOM_WA,
                        'price_mode' => Product::PRICE_MODE_BOTH,
                        'harga_min' => 3500000,
                        'harga_max' => 15000000,
                        'harga_default' => 3500000,
                        'price_per_m2' => 2500000,
                        'min_area_m2' => 1,
                        'emoji' => null,
                        'deskripsi' => 'Totem sign freestanding berbahan rangka besi kokoh, cladding ACP, dan aksen huruf timbul atau neon box LED untuk area komersial dan perkantoran.',
                        'urutan' => 3,
                    ],
                    [
                        'nama' => 'Pylon Sign',
                        'tipe_produk' => Product::TIPE_CUSTOM_WA,
                        'price_mode' => Product::PRICE_MODE_BOTH,
                        'harga_min' => 3500000,
                        'harga_max' => 15000000,
                        'harga_default' => 3500000,
                        'price_per_m2' => 2500000,
                        'min_area_m2' => 1,
                        'emoji' => null,
                        'deskripsi' => 'Struktur tiang pylon kokoh besi WF/UNP, cladding aluminium composite panel (ACP), dilengkapi lampu neon box akrilik bergaransi.',
                        'urutan' => 4,
                    ],
                ],
            ],
            [
                'nama' => 'Reklame',
                'slug' => 'reklame',
                'deskripsi' => 'Pembuatan papan reklame, billboard, baliho, shop sign, dan media promosi luar ruang dengan konstruksi rangka kuat dan visual tahan cuaca.',
                'emoji' => null,
                'urutan' => 6,
                'is_active' => true,
                'products' => [
                    [
                        'nama' => 'Reklame',
                        'tipe_produk' => Product::TIPE_CUSTOM_WA,
                        'price_mode' => Product::PRICE_MODE_BOTH,
                        'harga_min' => 250000,
                        'harga_max' => 2500000,
                        'harga_default' => 250000,
                        'price_per_m2' => 450000,
                        'min_area_m2' => 1,
                        'emoji' => null,
                        'deskripsi' => 'Layanan pembuatan dan pemasangan papan reklame toko, billboard, baliho rangka besi, hingga signage fasad custom sesuai kebutuhan bisnis.',
                        'urutan' => 5,
                    ],
                ],
            ],
            [
                'nama' => 'Ornamen Islami',
                'slug' => 'ornamen-islami',
                'deskripsi' => 'Pembuatan ornamen mihrab masjid, kaligrafi timbul, kisi-kisi laser cutting motif geometris Islami berbahan ACP, PVC, kayu, maupun kuningan.',
                'emoji' => null,
                'urutan' => 7,
                'is_active' => true,
                'products' => [
                    [
                        'nama' => 'Ornamen Mihrab',
                        'tipe_produk' => Product::TIPE_CUSTOM_WA,
                        'price_mode' => Product::PRICE_MODE_RANGE_ONLY,
                        'harga_min' => 500000,
                        'harga_max' => 5000000,
                        'harga_default' => 500000,
                        'emoji' => null,
                        'deskripsi' => 'Desain dan produksi ornamen mihrab masjid serta mushola dengan motif Islami presisi laser cutting, finishing elegan, dan opsi pencahayaan LED.',
                        'urutan' => 7,
                    ],
                    [
                        'nama' => 'Ornamen Islam',
                        'tipe_produk' => Product::TIPE_CUSTOM_WA,
                        'price_mode' => Product::PRICE_MODE_RANGE_ONLY,
                        'harga_min' => 500000,
                        'harga_max' => 5000000,
                        'harga_default' => 500000,
                        'emoji' => null,
                        'deskripsi' => 'Pembuatan ornamen Islam dan panel kaligrafi dekoratif untuk dinding masjid, fasad bangunan, partisi, serta plafon bernuansa Islami.',
                        'urutan' => 8,
                    ],
                ],
            ],
        ];

        foreach ($categories as $catData) {
            $products = $catData['products'] ?? [];
            unset($catData['products']);

            $category = Category::updateOrCreate(
                ['slug' => $catData['slug']],
                $catData
            );

            foreach ($products as $prodData) {
                $prodData['category_id'] = $category->id;
                $prodData['is_active'] = true;
                Product::updateOrCreate(
                    ['nama' => $prodData['nama']],
                    $prodData
                );
            }
        }
    }
}
