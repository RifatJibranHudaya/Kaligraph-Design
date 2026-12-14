<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\DeletionLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeletionLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_deleting_product_writes_jsonl_with_attributes(): void
    {
        $product = Product::create([
            'nama'        => 'Produk Uji Hapus',
            'tipe_produk' => Product::TIPE_ECOMMERCE,
            'harga_min'   => 100000,
            'is_active'   => true,
            'stock'       => 5,
        ]);

        $product->delete();

        $path = DeletionLogService::DIRECTORY . '/' . now()->format('Y-m-d') . '.jsonl';
        $this->assertTrue(Storage::disk('local')->exists($path));

        $lines = array_filter(explode("\n", Storage::disk('local')->get($path)));
        $this->assertCount(1, $lines);

        $entry = json_decode($lines[0], true);
        $this->assertSame(Product::class, $entry['model']);
        $this->assertSame($product->getKey(), $entry['model_id']);
        $this->assertSame('Produk Uji Hapus', $entry['attributes']['nama']);
        $this->assertArrayHasKey('timestamp', $entry);
    }

    public function test_password_is_not_written_to_deletion_log(): void
    {
        $user = User::create([
            'username'  => 'user_hapus_' . uniqid(),
            'email'     => 'hapus_' . uniqid() . '@example.com',
            'password'  => 'rahasia123',
            'level'     => 'kasir',
            'user_type' => 'admin',
        ]);

        $user->delete();

        $path = DeletionLogService::DIRECTORY . '/' . now()->format('Y-m-d') . '.jsonl';
        $content = Storage::disk('local')->get($path);

        $entry = json_decode(trim($content), true);
        $this->assertArrayNotHasKey('password', $entry['attributes']);
        $this->assertArrayNotHasKey('remember_token', $entry['attributes']);
        $this->assertStringNotContainsString('rahasia123', $content);
    }

    public function test_backup_command_moves_logs_to_backup_directory(): void
    {
        $path = DeletionLogService::DIRECTORY . '/2026-12-13.jsonl';
        Storage::disk('local')->put($path, "{\"model\":\"X\"}\n");

        $this->artisan('deletion-logs:backup')->assertSuccessful();

        $this->assertFalse(Storage::disk('local')->exists($path));
        $this->assertTrue(
            Storage::disk('local')->exists(DeletionLogService::BACKUP_DIRECTORY . '/2026-12-13.jsonl')
        );
    }

    public function test_prune_command_removes_old_files_and_keeps_recent(): void
    {
        $old = DeletionLogService::DIRECTORY . '/old.jsonl';
        $recent = DeletionLogService::DIRECTORY . '/recent.jsonl';

        Storage::disk('local')->put($old, "{}\n");
        Storage::disk('local')->put($recent, "{}\n");

        touch(Storage::disk('local')->path($old), now()->subDays(8)->getTimestamp());
        touch(Storage::disk('local')->path($recent), now()->subDays(2)->getTimestamp());

        $this->artisan('deletion-logs:prune', ['--days' => 7])->assertSuccessful();

        $this->assertFalse(Storage::disk('local')->exists($old));
        $this->assertTrue(Storage::disk('local')->exists($recent));
    }
}
