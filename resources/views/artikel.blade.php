@extends('layouts.guest')

@section('title', 'Artikel & Panduan Signage - Kafa Advertising')
@section('meta_description', 'Kumpulan artikel, panduan memilih neon box akrilik, huruf timbul 3D, perawatan LED, dan tips branding toko dari Kafa Advertising.')

@section('styles')
<style>
  .article-hero {
    background: linear-gradient(135deg, #09152a 0%, #0f2547 55%, #1e40af 100%);
    color: #fff;
    padding: 54px 6%;
    text-align: center;
  }
  .article-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    background: rgba(255,255,255,0.12);
    color: #93c5fd;
    margin-bottom: 14px;
  }
  .article-hero h1 {
    font-size: clamp(28px, 4vw, 40px);
    font-weight: 800;
    letter-spacing: -0.6px;
    margin-bottom: 10px;
  }
  .article-hero p {
    font-size: 15px;
    color: rgba(255,255,255,0.82);
    max-width: 660px;
    margin: 0 auto;
    line-height: 1.65;
  }

  .article-container {
    max-width: 1180px;
    margin: 0 auto;
    padding: 34px 24px 64px;
  }
  .breadcrumb-nav {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 24px;
  }
  .breadcrumb-nav a {
    color: var(--text-muted);
    text-decoration: none;
    font-weight: 600;
  }
  .breadcrumb-nav a:hover { color: var(--primary); }

  .filter-toolbar {
    background: #fff;
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 16px 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 28px;
  }
  .cat-chips {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
  }
  .cat-chip {
    padding: 7px 14px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
    border: 1px solid var(--border-color);
    color: #475569;
    background: #f8fafc;
    transition: all 0.2s;
  }
  .cat-chip:hover,
  .cat-chip.active {
    background: var(--primary);
    border-color: var(--primary);
    color: #fff;
  }

  .search-form {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1;
    max-width: 340px;
    min-width: 220px;
  }
  .search-input {
    width: 100%;
    min-width: 0;
    padding: 9px 14px;
    border: 1px solid var(--border-color);
    border-radius: 999px;
    font-size: 13px;
    font-family: inherit;
    outline: none;
  }
  .search-input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(0,100,224,0.12);
  }
  .search-btn {
    padding: 9px 16px;
    border-radius: 999px;
    border: none;
    background: var(--primary);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
  }

  .articles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 330px), 1fr));
    gap: 22px;
  }
  .article-card {
    background: #fff;
    border: 1px solid var(--border-color);
    border-radius: 20px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 6px 20px rgba(15,23,42,0.04);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    text-decoration: none;
    color: inherit;
  }
  .article-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 32px rgba(15,23,42,0.09);
  }
  .article-thumb {
    width: 100%;
    height: 200px;
    object-fit: cover;
    display: block;
  }
  .article-thumb-fallback {
    height: 200px;
    background: linear-gradient(135deg, #eff6ff, #e0e7ff);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 44px;
  }
  .article-body {
    padding: 22px;
    display: flex;
    flex-direction: column;
    flex: 1;
  }
  .article-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    font-size: 12px;
    color: var(--text-muted);
    margin-bottom: 10px;
  }
  .article-cat-badge {
    padding: 3px 10px;
    border-radius: 999px;
    background: var(--primary-light);
    color: var(--primary);
    font-weight: 700;
    font-size: 11px;
  }
  .article-title {
    font-size: 18px;
    font-weight: 800;
    color: var(--text-main);
    line-height: 1.35;
    margin-bottom: 10px;
  }
  .article-excerpt {
    font-size: 13.5px;
    color: #475569;
    line-height: 1.65;
    margin-bottom: 18px;
    flex: 1;
  }
  .article-read-more {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: var(--primary);
  }

  .empty-state {
    background: #fff;
    border: 1px dashed var(--border-color);
    border-radius: 20px;
    padding: 50px 20px;
    text-align: center;
    color: var(--text-muted);
  }

  .site-footer {
    background: #060d1f;
    color: #94a3b8;
    padding: 28px 6%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    font-size: 13.5px;
  }
  .site-footer a { color: #cbd5e1; text-decoration: none; }
  .site-footer a:hover { color: #fff; }

  @media (max-width: 640px) {
    .article-hero { padding: 38px 16px; }
    .article-container { padding: 22px 14px 44px; }
    .filter-toolbar { padding: 14px; }
    .search-form { max-width: 100%; width: 100%; }
    .article-thumb, .article-thumb-fallback { height: 175px; }
    .article-body { padding: 18px 16px; }
    .site-footer { flex-direction: column; text-align: center; padding: 24px 14px; }
  }
</style>
@endsection

@section('content')
@include('partials.guest-navbar')

<header class="article-hero">
  <div class="article-hero-badge">
    <i class="bi bi-journal-richtext"></i> ARTIKEL & PANDUAN
  </div>
  <h1>Artikel, Tips & Inspirasi Signage</h1>
  <p>Wawasan praktis seputar material neon box, huruf timbul 3D, perawatan lampu LED, serta tips memperkuat identitas visual bisnis Anda.</p>
</header>

<main class="article-container">
  <nav class="breadcrumb-nav" aria-label="Breadcrumb">
    <a href="{{ route('home') }}"><i class="bi bi-house-door"></i> Beranda</a>
    <i class="bi bi-chevron-right" style="font-size:11px;"></i>
    <span>Artikel</span>
  </nav>

  <div class="filter-toolbar">
    <div class="cat-chips">
      <a href="{{ route('artikel', $search !== '' ? ['q' => $search] : []) }}"
         class="cat-chip {{ $selectedCategory === '' ? 'active' : '' }}">
        Semua Topik
      </a>
      @foreach($categories as $catName)
        <a href="{{ route('artikel', array_filter(['kategori' => $catName, 'q' => $search])) }}"
           class="cat-chip {{ $selectedCategory === $catName ? 'active' : '' }}">
          {{ $catName }}
        </a>
      @endforeach
    </div>

    <form method="GET" action="{{ route('artikel') }}" class="search-form">
      @if($selectedCategory !== '')
        <input type="hidden" name="kategori" value="{{ $selectedCategory }}">
      @endif
      <input type="text" name="q" value="{{ $search }}" class="search-input" placeholder="Cari judul atau topik artikel...">
      <button type="submit" class="search-btn"><i class="bi bi-search"></i> Cari</button>
    </form>
  </div>

  @if($articles->count() > 0)
    <section class="articles-grid">
      @foreach($articles as $article)
        <a href="{{ route('artikel.detail', $article->slug) }}" class="article-card">
          @if($article->image_url)
            <img src="{{ $article->image_url }}" alt="{{ $article->title }}" class="article-thumb">
          @else
            <div class="article-thumb-fallback">
              <i class="{{ $article->icon_class }}"></i>
            </div>
          @endif

          <div class="article-body">
            <div class="article-meta">
              <span class="article-cat-badge">{{ $article->category_label ?: 'Panduan' }}</span>
              <span>
                <i class="bi bi-calendar3"></i>
                {{ ($article->published_at ?? $article->created_at)->format('d M Y') }}
              </span>
              <span>
                <i class="bi bi-clock"></i>
                {{ $article->read_time_minutes }} mnt baca
              </span>
            </div>

            <h2 class="article-title">{{ $article->title }}</h2>

            <p class="article-excerpt">
              {{ $article->subtitle ?: Str::limit(strip_tags((string) $article->content), 130) }}
            </p>

            <span class="article-read-more">
              Baca Selengkapnya <i class="bi bi-arrow-right"></i>
            </span>
          </div>
        </a>
      @endforeach
    </section>
  @else
    <div class="empty-state">
      <i class="bi bi-journal-x" style="font-size:40px; display:block; margin-bottom:10px;"></i>
      <h3 style="font-size:18px; font-weight:700; color:var(--text-main); margin-bottom:6px;">Belum Ada Artikel Ditemukan</h3>
      <p style="font-size:14px; margin-bottom:16px;">
        @if($search !== '' || $selectedCategory !== '')
          Coba reset pencarian atau pilih kategori topik lainnya.
        @else
          Artikel dan panduan sedang disiapkan oleh tim Kafa Advertising.
        @endif
      </p>
      @if($search !== '' || $selectedCategory !== '')
        <a href="{{ route('artikel') }}" class="search-btn" style="text-decoration:none; display:inline-block;">Tampilkan Semua Artikel</a>
      @endif
    </div>
  @endif
</main>

<footer class="site-footer">
  <div>© {{ date('Y') }} <strong>Kafa Advertising</strong>. Seluruh hak cipta dilindungi.</div>
  <div style="display:flex; gap:18px; flex-wrap:wrap; justify-content:center;">
    <a href="{{ route('home') }}">Beranda</a>
    <a href="{{ route('tentang_kami') }}">Tentang Kami</a>
    <a href="{{ route('katalog') }}">Katalog</a>
    <a href="{{ route('portofolio') }}">Portofolio</a>
    <a href="{{ route('artikel') }}">Artikel</a>
  </div>
</footer>
@endsection
