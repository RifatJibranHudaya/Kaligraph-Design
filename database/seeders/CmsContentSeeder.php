<?php

namespace Database\Seeders;

use App\Models\HomeContent;
use Illuminate\Database\Seeder;

class CmsContentSeeder extends Seeder
{
    public function run(): void
    {
        // Clean up legacy restaurant template placeholders if untouched
        HomeContent::where('section', 'about')
            ->where('title', 'Tentang Kafa Advertising')
            ->where('icon', '🏪')
            ->update([
                'category_label' => 'Profil Utama',
                'icon'           => 'bi-building-check',
                'order_index'    => 1,
            ]);

        $aboutEntries = [
            [
                'title'          => 'Tentang Kafa Advertising',
                'category_label' => 'Profil Utama',
                'subtitle'       => 'Pengalaman 8+ Tahun di Industri Signage & Reklame Indonesia',
                'content'        => "Kafa Advertising adalah workshop dan penyedia jasa pembuatan media promosi visual komersial yang berfokus pada kualitas konstruksi, presisi desain, dan ketahanan pencahayaan LED.\n\nDengan workshop produksi mandiri serta tim teknisi berpengalaman, kami melayani pembuatan neon box akrilik, huruf timbul 3D, pylon sign, hingga perlengkapan branding toko untuk UMKM, korporasi, instansi, dan franchise di seluruh Indonesia.\n\nSetiap pesanan custom ditangani mulai dari konsultasi konsep, simulasi ukuran, pemilihan material terbaik, quality control ketat, hingga dukungan pengiriman atau pemasangan bergaransi resmi.",
                'icon'           => 'bi-building-check',
                'order_index'    => 1,
                'is_active'      => true,
            ],
            [
                'title'          => 'Visi Kami',
                'category_label' => 'Visi',
                'subtitle'       => 'Menjadi Mitra Signage & Reklame Paling Terpercaya di Indonesia',
                'content'        => "Menghadirkan standar baru industri advertising custom melalui perpaduan desain modern, material tahan cuaca outdoor, transparansi biaya, dan layanan purna jual yang responsif.",
                'icon'           => 'bi-eye-fill',
                'order_index'    => 2,
                'is_active'      => true,
            ],
            [
                'title'          => 'Misi Kami',
                'category_label' => 'Misi',
                'subtitle'       => 'Kualitas Workshop Mandiri & Pengiriman Nasional',
                'content'        => "1. Memproduksi neon box, huruf timbul, dan papan reklame menggunakan akrilik, stainless, serta modul LED bermutu tinggi.\n2. Memberikan konsultasi desain dan estimasi biaya yang jujur sesuai kebutuhan brand pelanggan.\n3. Menjamin ketepatan waktu pengerjaan dengan garansi konstruksi dan kelistrikan hingga 12 bulan.",
                'icon'           => 'bi-bullseye',
                'order_index'    => 3,
                'is_active'      => true,
            ],
            [
                'title'          => 'Mengapa Memilih Workshop Kami?',
                'category_label' => 'Komitmen Mutu',
                'subtitle'       => 'Produksi Langsung Tanpa Perantara & Quality Control Berlapis',
                'content'        => "Seluruh proses pemotongan laser/CNC, bending plat, perakitan kelistrikan LED anti-air (IP65/IP68), hingga uji nyala dilakukan langsung di workshop kami sebelum dikirim atau dipasang di lokasi usaha Anda.",
                'icon'           => 'bi-shield-check',
                'order_index'    => 4,
                'is_active'      => true,
            ],
        ];

        foreach ($aboutEntries as $entry) {
            HomeContent::firstOrCreate(
                ['section' => 'about', 'title' => $entry['title']],
                $entry
            );
        }

        $articles = [
            [
                'title'          => 'Panduan Memilih Bahan Neon Box: Akrilik vs Backlite Flexy',
                'slug'           => 'panduan-memilih-bahan-neon-box-akrilik-vs-backlite-flexy',
                'category_label' => 'Tips & Panduan',
                'subtitle'       => 'Ketahui perbedaan ketahanan, tampilan cahaya malam hari, dan efisiensi anggaran sebelum memesan neon box untuk toko Anda.',
                'content'        => "Memilih material utama neon box adalah langkah penting agar media promosi usaha terlihat profesional sekaligus awet menghadapi cuaca panas dan hujan.\n\n1. Neon Box Akrilik\nMaterial akrilik susu (milk acrylic) dengan stiker cutting atau UV printing memberikan permukaan rata, halus, dan pendar cahaya LED yang merata. Sangat cocok untuk cafe, klinik, apotek, dan outlet retail modern dengan ukuran kecil hingga menengah.\n\n2. Neon Box Backlite Flexy\nMenggunakan kain vinyl khusus yang ditembus cahaya lampu dari dalam. Keunggulannya terletak pada fleksibilitas ukuran besar seperti papan nama ruko lebar 3 meter ke atas dengan biaya lebih ekonomis.\n\nTips Pemilihan:\nJika toko Anda mengutamakan tampilan elegan jarak dekat dengan ketahanan warna jangka panjang, pilih akrilik 3mm + modul LED Samsung/setara. Jika membutuhkan bidang sangat lebar dengan budget efisien, backlite flexy Jerman/Korea menjadi pilihan ideal.",
                'icon'           => 'bi-lightbulb-fill',
                'order_index'    => 1,
                'is_active'      => true,
                'published_at'   => now()->subDays(6),
            ],
            [
                'title'          => 'Mengenal Jenis Huruf Timbul 3D untuk Branding Toko Modern',
                'slug'           => 'mengenal-jenis-huruf-timbul-3d-untuk-branding-toko-modern',
                'category_label' => 'Signage Custom',
                'subtitle'       => 'Dari akrilik LED frontlit, stainless steel mirror, hingga galvanis finishing duco — pilih karakter yang pas untuk identitas bisnis Anda.',
                'content'        => "Huruf timbul (3D channel letter) semakin populer digunakan untuk fasad kantor, restoran, hingga booth pameran karena memberi kesan eksklusif dan mudah terbaca dari berbagai sudut.\n\nPilihan Material Populer:\n- Akrilik Full / Frontlit: Memberikan efek nyala penuh dari sisi depan, warna cerah, dan bobot ringan.\n- Stainless Steel (Mirror / Hairline): Tampil mewah dan kokoh, cocok dipadukan pencahayaan backlit (pendar cahaya ke dinding belakang).\n- Galvanis Cat Duco: Kuat dan fleksibel terhadap pilihan warna corporate spesifik.\n\nSebelum produksi, pastikan tim desain menyesuaikan ketebalan huruf serta ketinggian pemasangan agar tetap proporsional dengan lebar fasad bangunan.",
                'icon'           => 'bi-type-bold',
                'order_index'    => 2,
                'is_active'      => true,
                'published_at'   => now()->subDays(3),
            ],
            [
                'title'          => 'Cara Merawat Neon Box LED Agar Awet dan Tetap Terang Maksimal',
                'slug'           => 'cara-merawat-neon-box-led-agar-awet-dan-tetap-terang-maksimal',
                'category_label' => 'Perawatan',
                'subtitle'       => 'Langkah perawatan berkala sederhana untuk menjaga kelistrikan power supply, kebersihan permukaan akrilik, dan daya tahan LED.',
                'content'        => "Meskipun menggunakan modul LED hemat daya dan power supply outdoor, perawatan berkala tetap membantu memperpanjang usia pakai papan nama usaha hingga bertahun-tahun.\n\n1. Bersihkan Permukaan Secara Rutin\nGunakan kain microfiber lembut dengan air sabun netral untuk membersihkan debu pada akrilik. Hindari cairan berbahan tiner atau alkohol keras agar cetakan dan kilap akrilik tidak kusam.\n\n2. Gunakan Timer Otomatis\nMengatur jam nyala neon box pukul 17.30 hingga 23.00 atau sesuai jam operasional membuat umur LED dan trafo jauh lebih panjang serta menghemat listrik.\n\n3. Cek Sambungan & Sealant Setiap Musim Hujan\nPastikan karet penutup sambungan kabel serta sealant sisi atas frame tetap rapat agar air tidak merembes ke bagian power supply.",
                'icon'           => 'bi-tools',
                'order_index'    => 3,
                'is_active'      => true,
                'published_at'   => now()->subDay(),
            ],
        ];

        foreach ($articles as $article) {
            HomeContent::firstOrCreate(
                ['section' => 'article', 'slug' => $article['slug']],
                $article
            );
        }
    }
}
