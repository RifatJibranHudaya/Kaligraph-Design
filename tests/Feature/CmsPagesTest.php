<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\HomeContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsPagesTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::firstOrCreate(
            ['nama_cabang' => 'Cabang Test CMS'],
            ['alamat' => 'Jl. Raya Demak No. 1', 'telepon' => '08123456789']
        );

        $this->superadmin = User::create([
            'username'  => 'superadmin_cms',
            'email'     => 'cms_admin@test.local',
            'password'  => bcrypt('password'),
            'level'     => 'superadmin',
            'user_type' => 'admin',
            'branch_id' => $branch->id,
        ]);
    }

    public function test_tentang_kami_page_renders_only_active_about_sections(): void
    {
        HomeContent::create([
            'section'        => 'about',
            'category_label' => 'Profil Utama',
            'title'          => 'Profil Workshop Kafa',
            'subtitle'       => 'Berpengalaman Lebih Dari 8 Tahun',
            'content'        => 'Produksi neon box dan huruf timbul presisi tinggi.',
            'icon'           => 'bi-building-check',
            'order_index'    => 1,
            'is_active'      => true,
        ]);

        HomeContent::create([
            'section'        => 'about',
            'category_label' => 'Draft Internal',
            'title'          => 'Bagian Draft Rahasia',
            'content'        => 'Konten ini belum dipublikasikan.',
            'order_index'    => 2,
            'is_active'      => false,
        ]);

        $response = $this->get('/tentang-kami');
        $response->assertStatus(200);
        $response->assertSee('Profil Workshop Kafa');
        $response->assertDontSee('Bagian Draft Rahasia');
    }

    public function test_artikel_listing_search_filter_and_detail_work(): void
    {
        $activeArticle = HomeContent::create([
            'section'        => 'article',
            'category_label' => 'Tips & Panduan',
            'title'          => 'Tips Memilih Akrilik Neon Box',
            'slug'           => 'tips-memilih-akrilik-neon-box',
            'subtitle'       => 'Ringkasan memilih ketebalan akrilik.',
            'content'        => "Paragraf pertama tentang akrilik 3mm.\n\nParagraf kedua tentang LED.",
            'icon'           => 'bi-lightbulb-fill',
            'order_index'    => 1,
            'is_active'      => true,
            'published_at'   => now(),
        ]);

        HomeContent::create([
            'section'        => 'article',
            'category_label' => 'Perawatan',
            'title'          => 'Draft Perawatan Signage',
            'slug'           => 'draft-perawatan-signage',
            'content'        => 'Draft artikel.',
            'order_index'    => 2,
            'is_active'      => false,
            'published_at'   => now(),
        ]);

        $indexResponse = $this->get('/artikel');
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Tips Memilih Akrilik Neon Box');
        $indexResponse->assertDontSee('Draft Perawatan Signage');

        $filterResponse = $this->get('/artikel?kategori=Tips+%26+Panduan&q=Akrilik');
        $filterResponse->assertStatus(200);
        $filterResponse->assertSee('Tips Memilih Akrilik Neon Box');

        $detailResponse = $this->get('/artikel/' . $activeArticle->slug);
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Tips Memilih Akrilik Neon Box');
        $detailResponse->assertSee('Paragraf pertama tentang akrilik 3mm.');

        $this->get('/artikel/draft-perawatan-signage')->assertStatus(404);
    }

    public function test_admin_can_crud_tentang_kami_and_artikel_in_cms_module(): void
    {
        $this->actingAs($this->superadmin);

        // View CMS tabs
        $this->get('/home-manager?tab=about')->assertStatus(200)->assertSee('CMS Halaman Website');
        $this->get('/home-manager?tab=article')->assertStatus(200)->assertSee('Artikel');

        // Store Tentang Kami block
        $this->post('/home-manager', [
            'section'        => 'about',
            'category_label' => 'Visi',
            'title'          => 'Visi Kafa Test',
            'subtitle'       => 'Menjadi pilihan utama',
            'content'        => 'Isi visi perusahaan.',
            'icon'           => 'bi-eye-fill',
            'order_index'    => 1,
            'is_active'      => '1',
        ])->assertRedirect(route('home_manager.index', ['tab' => 'about']));

        $this->assertDatabaseHas('home_content', [
            'section'        => 'about',
            'title'          => 'Visi Kafa Test',
            'category_label' => 'Visi',
            'is_active'      => true,
        ]);

        // Store Artikel with auto-generated slug
        $this->post('/home-manager', [
            'section'        => 'article',
            'category_label' => 'Signage Custom',
            'title'          => 'Mengenal Huruf Timbul Stainless',
            'subtitle'       => 'Keunggulan stainless mirror dan hairline.',
            'content'        => 'Isi lengkap huruf timbul.',
            'is_active'      => '1',
        ])->assertRedirect(route('home_manager.index', ['tab' => 'article']));

        $article = HomeContent::where('section', 'article')->where('title', 'Mengenal Huruf Timbul Stainless')->first();
        $this->assertNotNull($article);
        $this->assertEquals('mengenal-huruf-timbul-stainless', $article->slug);
        $this->assertTrue($article->is_active);

        // Update Artikel
        $this->put("/home-manager/{$article->id}", [
            'section'        => 'article',
            'category_label' => 'Signage Custom',
            'title'          => 'Mengenal Huruf Timbul Stainless Update',
            'slug'           => 'mengenal-huruf-timbul-stainless-update',
            'subtitle'       => 'Subtitle updated.',
            'content'        => 'Konten updated.',
            'is_active'      => '1',
        ])->assertRedirect(route('home_manager.index', ['tab' => 'article']));

        $this->assertDatabaseHas('home_content', [
            'id'    => $article->id,
            'title' => 'Mengenal Huruf Timbul Stainless Update',
            'slug'  => 'mengenal-huruf-timbul-stainless-update',
        ]);

        // Toggle draft/active
        $this->post("/home-manager/{$article->id}/toggle")->assertRedirect(route('home_manager.index', ['tab' => 'article']));
        $this->assertFalse($article->fresh()->is_active);

        // Delete Artikel
        $this->delete("/home-manager/{$article->id}")->assertRedirect(route('home_manager.index', ['tab' => 'article']));
        $this->assertDatabaseMissing('home_content', ['id' => $article->id]);
    }

    public function test_public_navigation_exposes_tentang_kami_and_artikel_routes(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee(route('tentang_kami'), false);
        $response->assertSee(route('artikel'), false);
    }
}
