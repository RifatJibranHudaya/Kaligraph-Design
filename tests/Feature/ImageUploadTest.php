<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\User;
use App\Services\ImageUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::firstOrCreate(
            ['nama_cabang' => 'Cabang Test Upload'],
            ['alamat' => 'Jl. Test No. 1', 'telepon' => '08123456789']
        );

        $this->superadmin = User::create([
            'username'  => 'superadmin_upload',
            'email'     => 'upload_admin@test.local',
            'password'  => bcrypt('password'),
            'level'     => 'superadmin',
            'user_type' => 'admin',
            'branch_id' => $branch->id,
        ]);
    }

    public function test_image_upload_service_falls_back_when_get_real_path_returns_false(): void
    {
        Storage::fake('public');

        $fake = UploadedFile::fake()->image('sample.png', 120, 120);
        $pathname = $fake->getPathname();

        $fileWithFalseRealPath = new class($pathname, 'sample.png', 'image/png', UPLOAD_ERR_OK, true) extends UploadedFile {
            public function getRealPath(): string|false
            {
                return false;
            }
        };

        ImageUploadService::compressAndStore($fileWithFalseRealPath, 'categories/test_fallback.webp');

        Storage::disk('public')->assertExists('categories/test_fallback.webp');
    }

    public function test_image_upload_service_throws_validation_exception_for_empty_path_instead_of_value_error(): void
    {
        Storage::fake('public');

        $this->expectException(ValidationException::class);

        ImageUploadService::compressAndStore('', 'categories/empty.webp');
    }

    public function test_category_store_with_image_upload_succeeds(): void
    {
        Storage::fake('public');
        $this->actingAs($this->superadmin);

        $response = $this->post(route('kategori.store'), [
            'nama'      => 'Kategori Upload Foto',
            'deskripsi' => 'Deskripsi kategori',
            'foto'      => UploadedFile::fake()->image('kategori.jpg', 200, 200),
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $category = Category::where('nama', 'Kategori Upload Foto')->first();
        $this->assertNotNull($category);
        $this->assertNotNull($category->foto);
        Storage::disk('public')->assertExists('categories/' . $category->foto);
    }
}
