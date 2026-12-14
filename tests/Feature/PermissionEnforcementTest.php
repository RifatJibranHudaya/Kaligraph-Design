<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionEnforcementTest extends TestCase
{
    use RefreshDatabase;

    private function makeStaff(string $level, array $permissions = []): User
    {
        $user = User::create([
            'username'  => 'perm_' . uniqid(),
            'email'     => 'perm_' . uniqid() . '@example.com',
            'password'  => bcrypt('password'),
            'level'     => $level,
            'user_type' => 'admin',
        ]);

        foreach ($permissions as $feature => $actions) {
            UserPermission::create([
                'user_id'    => $user->id,
                'feature'    => $feature,
                'can_create' => ! empty($actions['create']),
                'can_read'   => ! empty($actions['read']),
                'can_update' => ! empty($actions['update']),
                'can_delete' => ! empty($actions['delete']),
            ]);
        }

        return $user;
    }

    private function makeProduct(string $name = 'Produk Izin Test'): Product
    {
        return Product::create([
            'nama'        => $name,
            'tipe_produk' => Product::TIPE_CUSTOM_WA,
            'harga_min'   => 100000,
            'is_active'   => true,
        ]);
    }

    private function productPayload(string $name): array
    {
        return [
            'nama'        => $name,
            'tipe_produk' => Product::TIPE_CUSTOM_WA,
            'price_mode'  => 'range_only',
            'harga_min'   => '100.000',
        ];
    }

    public function test_read_only_staff_can_list_but_cannot_create_update_or_delete(): void
    {
        $staff = $this->makeStaff('admin', ['produk' => ['read' => true]]);
        $product = $this->makeProduct('Produk Read Only');

        $this->actingAs($staff)->get('/produk')->assertStatus(200);

        $this->actingAs($staff)
            ->post('/produk', $this->productPayload('Produk Dibuat Read Only'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('products', ['nama' => 'Produk Dibuat Read Only']);

        $this->actingAs($staff)
            ->put('/produk/' . $product->id, $this->productPayload('Produk Diubah Read Only'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'nama' => 'Produk Read Only']);

        $this->actingAs($staff)
            ->delete('/produk/' . $product->id)
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_staff_with_create_permission_can_create(): void
    {
        $staff = $this->makeStaff('admin', ['produk' => ['read' => true, 'create' => true]]);

        $this->actingAs($staff)
            ->post('/produk', $this->productPayload('Produk Dengan Izin Create'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', ['nama' => 'Produk Dengan Izin Create']);
    }

    public function test_staff_with_update_permission_can_update_but_not_delete(): void
    {
        $staff = $this->makeStaff('admin', ['produk' => ['read' => true, 'update' => true]]);
        $product = $this->makeProduct('Produk Update Awal');

        $this->actingAs($staff)
            ->put('/produk/' . $product->id, $this->productPayload('Produk Update Berhasil'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'nama' => 'Produk Update Berhasil']);

        $this->actingAs($staff)
            ->delete('/produk/' . $product->id)
            ->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_superadmin_and_owner_always_allowed_without_permission_rows(): void
    {
        foreach (['superadmin', 'owner'] as $level) {
            $user = $this->makeStaff($level);

            $this->actingAs($user)->get('/produk')->assertStatus(200);

            $name = 'Produk Milik ' . $level;
            $this->actingAs($user)
                ->post('/produk', $this->productPayload($name))
                ->assertSessionHasNoErrors();
            $this->assertDatabaseHas('products', ['nama' => $name]);

            // Mulai sesi bersih untuk pengguna berikutnya.
            $this->flushSession();
        }
    }

    public function test_user_with_only_read_cannot_post_new_user(): void
    {
        $staff = $this->makeStaff('admin', ['users' => ['read' => true]]);

        $this->actingAs($staff)
            ->post('/users', [
                'username' => 'tidak_boleh_' . uniqid(),
                'password' => 'secret123',
                'level'    => 'kasir',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_report_export_requires_read_permission(): void
    {
        $staff = $this->makeStaff('admin', ['laporan' => ['read' => true]]);

        $this->actingAs($staff)->get('/laporan')->assertStatus(200);
        $this->actingAs($staff)->get('/laporan/export-csv')->assertStatus(200);
    }
}
