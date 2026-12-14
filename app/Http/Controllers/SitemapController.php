<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\HomeContent;
use App\Models\Product;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    public function index()
    {
        $now = Carbon::now();

        $categories = Category::active()->ordered()->get();
        $products   = Product::active()
            ->with('category')
            ->ordered()
            ->get();

        $articles = HomeContent::active()
            ->articles()
            ->orderByDesc('published_at')
            ->orderBy('order_index')
            ->orderByDesc('id')
            ->get();

        $staticPages = [
            ['loc' => route('home'),           'lastmod' => $now],
            ['loc' => route('katalog'),        'lastmod' => $now],
            ['loc' => route('portofolio'),     'lastmod' => $now],
            ['loc' => route('tentang_kami'),   'lastmod' => $now],
            ['loc' => route('artikel'),        'lastmod' => $now],
        ];

        return response()->view('sitemap.index', [
            'staticPages' => $staticPages,
            'categories'  => $categories,
            'products'    => $products,
            'articles'    => $articles,
        ])->header('Content-Type', 'text/xml; charset=UTF-8');
    }
}
