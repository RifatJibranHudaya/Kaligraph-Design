<?php

namespace Database\Seeders;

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
        // 1. Create Initial Accounts
        $superadmin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'email'     => 'admin@kaligraphdesign.com',
                'phone'     => '082242871692',
                'password'  => Hash::make('admin'),
                'level'     => 'superadmin',
                'email_verified_at' => now(),
            ]
        );

        $owner = User::firstOrCreate(
            ['username' => 'owner'],
            [
                'email'     => 'owner@kaligraphdesign.com',
                'phone'     => '082242871692',
                'password'  => Hash::make('owner'),
                'level'     => 'owner',
                'email_verified_at' => now(),
            ]
        );

        $kasir = User::firstOrCreate(
            ['username' => 'kasir'],
            [
                'email'     => 'kasir@kaligraphdesign.com',
                'phone'     => '082242871692',
                'password'  => Hash::make('kasir'),
                'level'     => 'kasir',
                'email_verified_at' => now(),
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

        HomeContent::firstOrCreate(
            ['section' => 'location'],
            [
                'title'       => 'Cabang & Workshop Kami',
                'subtitle'    => 'Plosokrajan, Ploso, Kec. Karangtengah, Kabupaten Demak, Jawa Tengah 59561',
                'content'     => 'https://www.google.com/maps?q=' . urlencode('Plosokrajan, Ploso, Karangtengah, Demak, Jawa Tengah') . '&output=embed',
                'icon'        => 'bi-geo-alt-fill',
                'order_index' => 3,
                'is_active'   => true,
            ]
        );
    }
}
