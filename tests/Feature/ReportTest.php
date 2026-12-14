<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(bool $withReportPermission = true): User
    {
        $admin = User::create([
            'username'  => 'report_admin_' . uniqid(),
            'email'     => 'report_' . uniqid() . '@example.com',
            'password'  => bcrypt('password'),
            'level'     => 'admin',
            'user_type' => 'admin',
        ]);

        if ($withReportPermission) {
            $admin->permissions()->create([
                'feature'    => 'laporan',
                'can_create' => false,
                'can_read'   => true,
                'can_update' => false,
                'can_delete' => false,
            ]);
        }

        return $admin;
    }

    private function makeOrder(array $overrides = []): Order
    {
        return Order::create(array_merge([
            'nama_pelanggan' => 'Pelanggan Laporan',
            'no_hp'          => '081234567890',
            'alamat'         => 'Jl. Laporan No. 1',
            'kategori'       => 'Neon Box',
            'total'          => 100000,
            'status'         => Order::STATUS_ORDER,
        ], $overrides));
    }

    public function test_report_shows_matching_totals_for_fixture(): void
    {
        $admin = $this->makeAdmin();

        $order = $this->makeOrder(['total' => 100000, 'shipping_cost' => 20000]);
        Payment::create([
            'order_id'      => $order->id,
            'user_id'       => $admin->id,
            'jumlah'        => 60000,
            'metode'        => 'transfer',
            'tanggal_bayar' => now()->toDateString(),
            'keterangan'    => 'DP',
        ]);

        $cancelled = $this->makeOrder([
            'nama_pelanggan' => 'Order Batal',
            'total'          => 50000,
            'status'         => Order::STATUS_CANCELLED,
        ]);

        $response = $this->actingAs($admin)->get('/laporan');

        $response->assertStatus(200);
        $response->assertSee('Total Pendapatan');
        $response->assertSee('Rp 60.000');
        $response->assertSee('Total Order');
        $response->assertSee('Sisa Tagihan');
        // grand_total 120.000 - dibayar 60.000 = 60.000 (order batal tidak dihitung)
        $response->assertSee('Rp 60.000');
        $response->assertSee('Pelanggan Laporan');
        $response->assertSee('Order Batal'); // order cancelled tetap tampil di tabel, tapi tidak dihitung sisa tagihan
    }

    public function test_user_without_report_permission_is_forbidden(): void
    {
        $admin = $this->makeAdmin(false);

        $this->actingAs($admin)->get('/laporan')
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
        $this->actingAs($admin)->get('/laporan/export-csv')
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_csv_export_has_header_and_order_rows(): void
    {
        $admin = $this->makeAdmin();

        $order = $this->makeOrder(['nama_pelanggan' => 'Pelanggan CSV', 'total' => 75000]);
        Payment::create([
            'order_id'      => $order->id,
            'user_id'       => $admin->id,
            'jumlah'        => 25000,
            'metode'        => 'qris',
            'tanggal_bayar' => now()->toDateString(),
        ]);

        $response = $this->actingAs($admin)->get('/laporan/export-csv');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();

        $this->assertStringContainsString('"ID Order",Tanggal,Pelanggan,"No HP"', $csv);
        $this->assertStringContainsString('Pelanggan CSV', $csv);
        $this->assertStringContainsString('75000', $csv);
        $this->assertStringContainsString('25000', $csv);
        $this->assertStringContainsString('50000', $csv);
    }

    public function test_report_filters_by_status(): void
    {
        $admin = $this->makeAdmin();

        $this->makeOrder(['nama_pelanggan' => 'Order Baru Filter', 'status' => Order::STATUS_ORDER]);
        $this->makeOrder(['nama_pelanggan' => 'Order Selesai Filter', 'status' => Order::STATUS_SELESAI]);

        $response = $this->actingAs($admin)->get('/laporan?status=selesai');

        $response->assertStatus(200);
        $response->assertSee('Order Selesai Filter');
        $response->assertDontSee('Order Baru Filter');
    }
}
