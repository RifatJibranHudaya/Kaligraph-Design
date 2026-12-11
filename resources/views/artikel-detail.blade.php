@extends('layouts.guest')

@section('title', $article->title . ' - Artikel Kafa Advertising')
@section('meta_description', $article->subtitle ?: Str::limit(strip_tags((string) $article->content), 155))

@section('styles')
<style>
  .article-detail-wrap {
    max-width: 860px;
    margin: 0 auto;
    padding: 32px 24px 64px;
  }
  .breadcrumb-nav {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 22px;
  }
  .breadcrumb-nav a {
    color: var(--text-muted);
    text-decoration: none;
    font-weight: 600;
  }
  .breadcrumb-nav a:hover { color: var(--primary); }

  .article-paper {
    background: #fff;
    border: 1px solid var(--border-color);
    border-radius: 22px;
    padding: 36px;
    box-shadow: 0 10px 30px rgba(15,23,42,0.05);
    margin-bottom: 34px;
  }
  .article-meta-top {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 14px;
  }
  .article-badge {
    padding: 4px 12px;
    border-radius: 999px;
    background: var(--primary-light);
    color: var(--primary);
    font-weight: 700;
    font-size: 12px;
  }
  .article-headline {
    font-size: clamp(24px, 3.5vw, 34px);
    font-weight: 800;
    color: var(--text-main);
    line-height: 1.25;
    letter-spacing: -0.5px;
    margin-bottom: 14px;
  }
  .article-lead {
    font-size: 16px;
    color: #334155;
    line-height: 1.65;
    font-weight: 500;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--border-color);
    margin-bottom: 24px;
  }
  .article-cover {
    width: 100%;
    max-height: 420px;
    object-fit: cover;
    border-radius: 16px;
    margin-bottom: 26px;
    border: 1px solid var(--border-color);
  }
  .article-content p {
    font-size: 15.5px;
    line-height: 1.82;
    color: #334155;
    margin-bottom: 18px;
  }
  .article-content p:last-child { margin-bottom: 0; }

  .article-cta-box {
    background: linear-gradient(135deg, #0f172a, #1d4ed8);
    color: #fff;
    border-radius: 18px;
    padding: 26px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 40px;
  }
  .article-cta-box h3 {
    font-size: 19px;
    font-weight: 800;
    margin-bottom: 4px;
  }
  .article-cta-box p {
    font-size: 13.5px;
    color: rgba(255,255,255,0.82);
  }
  .cta-wa-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 20px;
    border-radius: 999px;
    background: #25d366;
    color: #fff;
    font-weight: 700;
    font-size: 13.5px;
    text-decoration: none;
    white-space: nowrap;
  }

  .related-title {
    font-size: 20px;
    font-weight: 800;
    margin-bottom: 16px;
    color: var(--text-main);
  }
  .related-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr));
    gap: 16px;
  }
  .related-card {
    background: #fff;
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 18px;
    text-decoration: none;
    color: inherit;
    display: flex;
    flex-direction: column;
    gap: 8px;
    transition: transform 0.2s ease;
  }
  .related-card:hover { transform: translateY(-2px); }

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

  @media (max-width: 640px) {
    .article-detail-wrap { padding: 20px 14px 44px; }
    .article-paper { padding: 20px 16px; border-radius: 18px; }
    .article-cta-box { padding: 20px 18px; }
    .site-footer { flex-direction: column; text-align: center; padding: 24px 14px; }
  }
</style>
@endsection

@section('content')
@include('partials.guest-navbar')

<main class="article-detail-wrap">
  <nav class="breadcrumb-nav" aria-label="Breadcrumb">
    <a href="{{ route('home') }}"><i class="bi bi-house-door"></i> Beranda</a>
    <i class="bi bi-chevron-right" style="font-size:11px;"></i>
    <a href="{{ route('artikel') }}">Artikel</a>
    <i class="bi bi-chevron-right" style="font-size:11px;"></i>
    <span>{{ Str::limit($article->title, 50) }}</span>
  </nav>

  <article class="article-paper">
    <div class="article-meta-top">
      <span class="article-badge">{{ $article->category_label ?: 'Panduan' }}</span>
      <span><i class="bi bi-calendar3"></i> {{ ($article->published_at ?? $article->created_at)->format('d M Y') }}</span>
      <span><i class="bi bi-clock"></i> {{ $article->read_time_minutes }} menit baca</span>
    </div>

    <h1 class="article-headline">{{ $article->title }}</h1>

    @if($article->subtitle)
      <p class="article-lead">{{ $article->subtitle }}</p>
    @endif

    @if($article->image_url)
      <img src="{{ $article->image_url }}" alt="{{ $article->title }}" class="article-cover">
    @endif

    <div class="article-content">
      @foreach(preg_split("/\r?\n\r?\n/", trim((string) $article->content)) as $paragraph)
        @if(trim($paragraph) !== '')
          <p>{!! nl2br(e(trim($paragraph))) !!}</p>
        @endif
      @endforeach
    </div>

    <div style="margin-top:28px; padding-top:18px; border-top:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
      <a href="{{ route('artikel') }}" style="font-size:13.5px; font-weight:700; color:var(--primary); text-decoration:none;">
        <i class="bi bi-arrow-left"></i> Kembali ke Semua Artikel
      </a>
      <a href="{{ route('katalog') }}" style="font-size:13.5px; font-weight:700; color:#334155; text-decoration:none;">
        Jelajahi Katalog Produk <i class="bi bi-arrow-right"></i>
      </a>
    </div>
  </article>

  <section class="article-cta-box">
    <div>
      <h3>Butuh Saran Bahan & Estimasi Ukuran?</h3>
      <p>Konsultasikan kebutuhan neon box atau huruf timbul bisnis Anda bersama tim Kafa Advertising.</p>
    </div>
    <a href="{{ \App\Helpers\FormatHelper::whatsappUrl('Halo Kafa Advertising, saya membaca artikel "' . $article->title . '" dan ingin konsultasi produk') }}" target="_blank" class="cta-wa-btn">
      <i class="bi bi-whatsapp"></i> Tanya Tim Kami
    </a>
  </section>

  @if($relatedArticles->count() > 0)
    <section>
      <h2 class="related-title">Artikel & Panduan Lainnya</h2>
      <div class="related-grid">
        @foreach($relatedArticles as $rel)
          <a href="{{ route('artikel.detail', $rel->slug) }}" class="related-card">
            <span class="article-badge" style="align-self:flex-start;">{{ $rel->category_label ?: 'Panduan' }}</span>
            <h3 style="font-size:15.5px; font-weight:800; line-height:1.35; color:var(--text-main);">{{ $rel->title }}</h3>
            <p style="font-size:13px; color:var(--text-muted); line-height:1.55;">
              {{ Str::limit($rel->subtitle ?: strip_tags((string) $rel->content), 95) }}
            </p>
            <span style="margin-top:auto; font-size:12.5px; font-weight:700; color:var(--primary);">
              Baca Artikel <i class="bi bi-arrow-right"></i>
            </span>
          </a>
        @endforeach
      </div>
    </section>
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
