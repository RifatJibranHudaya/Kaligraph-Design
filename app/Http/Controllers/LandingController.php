<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\HomeContent;
use App\Models\Portfolio;
use App\Models\Product;

class LandingController extends Controller
{
    public function index()
    {
        $homeContents = HomeContent::active()->ordered()->get()->groupBy('section');
        $location = HomeContent::active()->location()->ordered()->first();
        $categories = Category::active()->ordered()->withCount(['activeProducts as products_count'])->get();

        return view('landing', compact('homeContents', 'location', 'categories'));
    }

    /**
     * Public catalog — all categories.
     */
    public function categories()
    {
        $categories = Category::active()->ordered()->withCount(['activeProducts as products_count'])->get();
        return view('katalog.kategori', compact('categories'));
    }

    /**
     * Public catalog — products by category.
     */
    public function productsByCategory(string $slug)
    {
        $tipe = request('tipe');

        if ($slug === 'semua' || $slug === 'all') {
            $category = (object)[
                'id' => 0,
                'nama' => 'Semua Produk',
                'slug' => 'semua',
                'deskripsi' => 'Pilihan lengkap seluruh produk dan varian advertising custom dari Kafa Advertising.'
            ];
            $query = Product::with('category')->active()->ordered();
            if ($tipe === 'custom_wa') {
                $query->customWa();
            } elseif ($tipe === 'ecommerce') {
                $query->ecommerce();
            }
            $products = $query->get();
            $categories = Category::active()->ordered()->get();

            return view('katalog.produk', compact('category', 'products', 'categories', 'tipe'));
        }

        $category = Category::where('slug', $slug)->firstOrFail();
        $query = Product::with('category')
            ->where('category_id', $category->id)
            ->active()
            ->ordered();
        if ($tipe === 'custom_wa') {
            $query->customWa();
        } elseif ($tipe === 'ecommerce') {
            $query->ecommerce();
        }
        $products = $query->get();
        $categories = Category::active()->ordered()->get();

        return view('katalog.produk', compact('category', 'products', 'categories', 'tipe'));
    }

    /**
     * Public catalog — product detail.
     */
    public function productDetail(string $slug, Product $product)
    {
        $product->load('category');
        $relatedProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->active()
            ->ordered()
            ->take(4)
            ->get();

        return view('katalog.detail', compact('product', 'relatedProducts'));
    }

    /**
     * Hitung harga custom P x L secara server-side.
     */
    public function calculateDimensions(\Illuminate\Http\Request $request, Product $product)
    {
        $validated = $request->validate([
            'panjang' => 'required',
            'lebar'   => 'required',
        ]);

        $calculation = $product->calculatePriceByDimensions($validated['panjang'], $validated['lebar']);

        return response()->json([
            'status' => 'success',
            'data'   => $calculation,
        ]);
    }

    /**
     * Public portfolio page.
     */
    public function portfolio()
    {
        $portfolios = Portfolio::with('category')->active()->ordered()->get();
        $categories = Category::active()->ordered()->get();

        return view('portofolio', compact('portfolios', 'categories'));
    }

    /**
     * Public Tentang Kami (About Us) page powered by CMS.
     */
    public function about()
    {
        $aboutSections = HomeContent::active()->about()->ordered()->get();
        $location = HomeContent::active()->location()->ordered()->first();
        $latestArticles = HomeContent::active()
            ->articles()
            ->orderByDesc('published_at')
            ->orderBy('order_index')
            ->take(3)
            ->get();

        return view('tentang-kami', compact('aboutSections', 'location', 'latestArticles'));
    }

    /**
     * Public Artikel listing page powered by CMS.
     */
    public function articles(\Illuminate\Http\Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $selectedCategory = trim((string) $request->query('kategori', ''));

        $categories = HomeContent::active()
            ->articles()
            ->whereNotNull('category_label')
            ->where('category_label', '!=', '')
            ->distinct()
            ->pluck('category_label');

        $articlesQuery = HomeContent::active()
            ->articles()
            ->when($selectedCategory !== '', fn ($q) => $q->where('category_label', $selectedCategory))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('subtitle', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('published_at')
            ->orderBy('order_index')
            ->orderByDesc('id');

        $articles = $articlesQuery->get();

        return view('artikel', compact('articles', 'categories', 'selectedCategory', 'search'));
    }

    /**
     * Public single Artikel detail page powered by CMS.
     */
    public function articleDetail(string $slug)
    {
        $article = HomeContent::active()
            ->articles()
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedArticles = HomeContent::active()
            ->articles()
            ->where('id', '!=', $article->id)
            ->orderByDesc('published_at')
            ->orderBy('order_index')
            ->take(3)
            ->get();

        return view('artikel-detail', compact('article', 'relatedArticles'));
    }
}
