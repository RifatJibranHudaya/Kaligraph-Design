<?php echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach($staticPages as $page)
  <url>
    <loc>{{ $page['loc'] }}</loc>
    <lastmod>{{ $page['lastmod']->toAtomString() }}</lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
  </url>
@endforeach
@foreach($categories as $category)
  <url>
    <loc>{{ route('katalog.kategori', $category->slug) }}</loc>
    <lastmod>{{ $category->updated_at ? $category->updated_at->toAtomString() : now()->toAtomString() }}</lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.7</priority>
  </url>
@endforeach
@foreach($products as $product)
  @if($product->category)
  <url>
    <loc>{{ route('katalog.detail', ['slug' => $product->category->slug, 'product' => $product->id]) }}</loc>
    <lastmod>{{ $product->updated_at ? $product->updated_at->toAtomString() : now()->toAtomString() }}</lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.6</priority>
  </url>
  @endif
@endforeach
@foreach($articles as $article)
  @if($article->slug)
  <url>
    <loc>{{ route('artikel.detail', $article->slug) }}</loc>
    <lastmod>{{ $article->updated_at ? $article->updated_at->toAtomString() : now()->toAtomString() }}</lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.5</priority>
  </url>
  @endif
@endforeach
</urlset>
