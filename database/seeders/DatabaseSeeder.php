<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\HomeContent;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Default Branch
        $branchUtama = Branch::firstOrCreate(
            ['nama_cabang' => 'Showroom Utama - Pusat'],
            ['alamat' => 'Plosokrajan, Ploso, Kec. Karangtengah, Kabupaten Demak, Jawa Tengah 59561',
             'map_url' => 'https://maps.app.goo.gl/s3bop6MTSWfp8yCt8']
        );

        Branch::firstOrCreate(
            ['nama_cabang' => 'Workshop Kaligraph - Cabang Barat'],
            ['alamat' => '', 'map_url' => null]
        );

        // 2. Create Initial Accounts
        $superadmin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'email'     => 'admin@kaligraphdesign.com',
                'phone'     => '082242871692',
                'password'  => Hash::make('admin'),
                'level'     => 'superadmin',
                'branch_id' => $branchUtama->id,
            ]
        );

        $owner = User::firstOrCreate(
            ['username' => 'owner'],
            [
                'email'     => 'owner@kaligraphdesign.com',
                'phone'     => '082242871692',
                'password'  => Hash::make('owner'),
                'level'     => 'owner',
                'branch_id' => $branchUtama->id,
            ]
        );

        $kasir = User::firstOrCreate(
            ['username' => 'kasir'],
            [
                'email'     => 'kasir@kaligraphdesign.com',
                'phone'     => '082242871692',
                'password'  => Hash::make('kasir'),
                'level'     => 'kasir',
                'branch_id' => $branchUtama->id,
            ]
        );

        // 3. Create Sample Categories & Products
        $this->call(CategoryAndProductSeeder::class);
        $this->call(PortfolioSeeder::class);
        $this->call(CmsContentSeeder::class);

        // 4. Create Initial Home Content
        HomeContent::firstOrCreate(
            ['section' => 'hero'],
            [
                'title'       => 'Solusi Neon Box Custom Terbaik',
                'subtitle'    => 'Spesialis Neon Box & Signage Custom',
                'content'     => 'Kafa Advertising menghadirkan neon box akrilik, flexy, LED, huruf timbul, dan signage custom berkualitas premium. Garansi terpasang, harga bersaing, layanan seluruh Indonesia.',
                'icon'        => '💡',
                'order_index' => 1,
                'is_active'   => true,
            ]
        );

        HomeContent::firstOrCreate(
            ['section' => 'about'],
            [
                'title'       => 'Tentang Kafa Advertising',
                'subtitle'    => 'Pengalaman 8+ Tahun di Industri Advertising',
                'content'     => 'Kami berkomitmen menghadirkan solusi neon box dan signage berkualitas tinggi dengan material premium, pengerjaan presisi, dan layanan purna jual terpercaya.',
                'icon'        => '🏪',
                'order_index' => 2,
                'is_active'   => true,
            ]
        );
    }
}
