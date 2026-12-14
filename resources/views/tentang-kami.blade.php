@extends('layouts.guest')

@section('title', 'Tentang Kami - Kafa Advertising')
@section('meta_description', 'Profil Kafa Advertising: workshop spesialis neon box, huruf timbul, pylon sign, dan media reklame custom bergaransi resmi 12 bulan.')

@section('styles')
<style>
  .about-hero {
    background: linear-gradient(135deg, #09152a 0%, #0f2547 55%, #1d4ed8 100%);
    color: #fff;
    padding: 56px 6%;
    text-align: center;
  }
  .about-hero-badge {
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
  .about-hero h1 {
    font-size: clamp(28px, 4vw, 42px);
    font-weight: 800;
    letter-spacing: -0.6px;
    margin-bottom: 12px;
    line-height: 1.18;
  }
  .about-hero p {
    font-size: 15.5px;
    color: rgba(255,255,255,0.82);
    max-width: 680px;
    margin: 0 auto;
    line-height: 1.65;
  }

  .about-container {
    max-width: 1180px;
    margin: 0 auto;
    padding: 36px 24px 64px;
  }
  .breadcrumb-nav {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 28px;
  }
  .breadcrumb-nav a {
    color: var(--text-muted);
    text-decoration: none;
    font-weight: 600;
  }
  .breadcrumb-nav a:hover { color: var(--primary); }

  .story-card {
    background: #fff;
    border: 1px solid var(--border-color);
    border-radius: 22px;
    padding: 34px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(0, 0.85fr);
    gap: 32px;
    align-items: center;
    margin-bottom: 34px;
  }
  .story-card.single-col {
    grid-template-columns: minmax(0, 1fr);
  }
  .story-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 999px;
    background: var(--primary-light);
    color: var(--primary);
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 12px;
  }
  .story-title {
    font-size: 28px;
    font-weight: 800;
    color: var(--text-main);
    letter-spacing: -0.4px;
    margin-bottom: 8px;
    line-height: 1.25;
  }
  .story-subtitle {
    font-size: 15px;
    font-weight: 600;
    color: var(--primary);
    margin-bottom: 16px;
  }
  .story-body p {
    font-size: 14.5px;
    color: #475569;
    line-height: 1.75;
    margin-bottom: 12px;
  }
  .story-body p:last-child { margin-bottom: 0; }

  .story-media {
    width: 100%;
    border-radius: 18px;
    overflow: hidden;
    border: 1px solid var(--border-color);
    background: linear-gradient(135deg, #0f172a, #1e3a8a);
  }
  .story-media img {
    width: 100%;
    height: 320px;
    object-fit: cover;
    display: block;
  }
  .story-visual-box {
    padding: 34px 26px;
    color: #fff;
    text-align: center;
  }
  .story-visual-icon {
    width: 64px;
    height: 64px;
    border-radius: 18px;
    background: rgba(255,255,255,0.14);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    margin-bottom: 16px;
  }

  .stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 42px;
  }
  .stat-card {
    background: #fff;
    border: 1px solid var(--border-color);
    border-radius: 18px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
  }
  .stat-card-num {
    font-size: 26px;
    font-weight: 800;
    color: var(--primary);
    margin-bottom: 4px;
  }
  .stat-card-lbl {
    font-size: 13px;
    color: var(--text-muted);
    font-weight: 600;
  }

  .section-heading {
    margin-bottom: 22px;
  }
  .section-heading h2 {
    font-size: 24px;
    font-weight: 800;
    color: var(--text-main);
    margin-bottom: 6px;
  }
  .section-heading p {
    font-size: 14px;
    color: var(--text-muted);
  }

  .pillars-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 290px), 1fr));
    gap: 20px;
    margin-bottom: 48px;
  }
  .pillar-card {
    background: #fff;
    border: 1px solid var(--border-color);
    border-radius: 18px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
  }
  .pillar-img {
    width: 100%;
    height: 170px;
    object-fit: cover;
    border-radius: 12px;
    margin-bottom: 6px;
  }
  .pillar-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    background: var(--primary-light);
    color: var(--primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
  }
  .pillar-tag {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: var(--primary);
  }
  .pillar-title {
    font-size: 18px;
    font-weight: 800;
    color: var(--text-main);
  }
  .pillar-sub {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
  }
  .pillar-desc {
    font-size: 13.5px;
    color: #475569;
    line-height: 1.68;
    white-space: pre-line;
  }

  .branches-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
    gap: 18px;
    margin-bottom: 44px;
  }
  .branch-box {
    background: #fff;
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 20px;
  }
  .branch-box h3 {
    font-size: 16px;
    font-weight: 800;
    margin-bottom: 6px;
    color: var(--text-main);
  }
  .branch-box p {
    font-size: 13.5px;
    color: var(--text-muted);
    line-height: 1.55;
  }

  .cta-banner {
    background: linear-gradient(135deg, #0f172a, #1d4ed8);
    color: #fff;
    border-radius: 22px;
    padding: 34px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
  }
  .cta-banner h2 {
    font-size: 24px;
    font-weight: 800;
    margin-bottom: 6px;
  }
  .cta-banner p {
    font-size: 14px;
    color: rgba(255,255,255,0.82);
    max-width: 560px;
  }
  .cta-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
  }
  .btn-cta-wa {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 22px;
    border-radius: 999px;
    background: #25d366;
    color: #fff;
    font-weight: 700;
    font-size: 14px;
    text-decoration: none;
  }
  .btn-cta-light {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 22px;
    border-radius: 999px;
    background: rgba(255,255,255,0.14);
    border: 1px solid rgba(255,255,255,0.28);
    color: #fff;
    font-weight: 700;
    font-size: 14px;
    text-decoration: none;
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

  @media (max-width: 860px) {
    .story-card {
      grid-template-columns: minmax(0, 1fr);
      padding: 22px 18px;
      gap: 20px;
    }
    .stats-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  @media (max-width: 540px) {
    .about-hero { padding: 38px 16px; }
    .about-container { padding: 22px 14px 44px; }
    .story-title { font-size: 22px; }
    .story-media img { height: 220px; }
    .cta-banner { padding: 24px 18px; }
    .cta-banner h2 { font-size: 20px; }
    .site-footer { flex-direction: column; text-align: center; padding: 24px 14px; }
  }
</style>
@endsection

@section('content')
@include('partials.guest-navbar')

@php
  $leadSection = $aboutSections->first();
  $otherSections = $aboutSections->skip(1);
@endphp

<header class="about-hero">
  <div class="about-hero-badge">
    <i class="bi bi-info-circle-fill"></i> PROFIL & VISI MISI
  </div>
  <h1>Tentang Kafa Advertising</h1>
  <p>Workshop spesialis pembuatan neon box, huruf timbul 3D, signage LED, dan media promosi usaha dengan standar material premium serta garansi resmi.</p>
</header>

<main class="about-container">
  <nav class="breadcrumb-nav" aria-label="Breadcrumb">
    <a href="{{ route('home') }}"><i class="bi bi-house-door"></i> Beranda</a>
    <i class="bi bi-chevron-right" style="font-size:11px;"></i>
    <span>Tentang Kami</span>
  </nav>

  @if($leadSection)
    <section class="story-card">
      <div>
        @if($leadSection->category_label)
          <div class="story-pill">
            <i class="{{ $leadSection->icon_class }}"></i> {{ $leadSection->category_label }}
          </div>
        @endif
        <h2 class="story-title">{{ $leadSection->title }}</h2>
        @if($leadSection->subtitle)
          <div class="story-subtitle">{{ $leadSection->subtitle }}</div>
        @endif
        <div class="story-body">
          @foreach(preg_split("/\r?\n\r?\n/", trim((string) $leadSection->content)) as $paragraph)
            @if(trim($paragraph) !== '')
              <p>{!! nl2br(e(trim($paragraph))) !!}</p>
            @endif
          @endforeach
        </div>
      </div>

      <div class="story-media">
        @if($leadSection->image_url)
          <img src="{{ $leadSection->image_url }}" alt="{{ $leadSection->title }}">
        @else
          <div class="story-visual-box">
            <div class="story-visual-icon">
              <i class="{{ $leadSection->icon_class }}"></i>
            </div>
            <h3 style="font-size:20px; font-weight:800; margin-bottom:8px;">Workshop Produksi Mandiri</h3>
            <p style="font-size:13.5px; color:rgba(255,255,255,0.82); line-height:1.6;">
              Pengerjaan presisi, modul LED tahan cuaca, dan layanan pengiriman maupun pemasangan ke seluruh Indonesia.
            </p>
          </div>
        @endif
      </div>
    </section>
  @else
    <section class="story-card single-col">
      <div>
        <div class="story-pill"><i class="bi bi-building-check"></i> Profil Utama</div>
        <h2 class="story-title">Kafa Advertising</h2>
        <div class="story-subtitle">Spesialis Neon Box, Signage LED & Huruf Timbul Custom</div>
        <div class="story-body">
          <p>Kami melayani pembuatan berbagai kebutuhan media reklame komersial seperti neon box akrilik, neon box backlite, huruf timbul 3D, pylon sign, serta produk branding toko berkualitas tinggi.</p>
        </div>
      </div>
    </section>
  @endif

  <!-- Key Metrics -->
  <section class="stats-grid" aria-label="Ringkasan Pengalaman">
    <div class="stat-card">
      <div class="stat-card-num">500+</div>
      <div class="stat-card-lbl">Proyek Selesai</div>
    </div>
    <div class="stat-card">
      <div class="stat-card-num">8+ Tahun</div>
      <div class="stat-card-lbl">Pengalaman Produksi</div>
    </div>
    <div class="stat-card">
      <div class="stat-card-num">12 Bulan</div>
      <div class="stat-card-lbl">Garansi Konstruksi & LED</div>
    </div>
    <div class="stat-card">
      <div class="stat-card-num">Nasional</div>
      <div class="stat-card-lbl">Pengiriman Seluruh Indonesia</div>
    </div>
  </section>

  @if($otherSections->count() > 0)
    <div class="section-heading">
      <h2>Visi, Misi & Komitmen Kami</h2>
      <p>Nilai kerja yang kami jaga dalam setiap proyek advertising dan branding klien.</p>
    </div>

    <section class="pillars-grid">
      @foreach($otherSections as $item)
        <article class="pillar-card">
          @if($item->image_url)
            <img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="pillar-img">
          @else
            <div class="pillar-icon"><i class="{{ $item->icon_class }}"></i></div>
          @endif
          @if($item->category_label)
            <div class="pillar-tag">{{ $item->category_label }}</div>
          @endif
          <h3 class="pillar-title">{{ $item->title }}</h3>
          @if($item->subtitle)
            <div class="pillar-sub">{{ $item->subtitle }}</div>
          @endif
          @if($item->content)
            <p class="pillar-desc">{{ $item->content }}</p>
          @endif
        </article>
      @endforeach
    </section>
  @endif

  @if($location)
    <div class="section-heading">
      <h2>{{ $location->title ?: 'Workshop & Lokasi' }}</h2>
      <p>Anda dapat berkonsultasi langsung atau melihat sampel bahan di workshop kami.</p>
    </div>
    <section class="branches-grid">
      <div class="branch-box">
        <h3><i class="{{ $location->icon_class }}" style="color:var(--primary); margin-right:6px;"></i> {{ $location->title }}</h3>
        <p>{{ $location->subtitle ?: 'Showroom & Workshop Kafa Advertising' }}</p>
        @php($mapLink = \App\Helpers\MapEmbedHelper::extractSafeMapEmbedUrl($location->content))
        @if($mapLink)
          <a href="{{ $mapLink }}" target="_blank" style="display:inline-flex; align-items:center; gap:5px; margin-top:10px; font-size:12.5px; font-weight:700; color:var(--primary); text-decoration:none;">
            Buka Google Maps <i class="bi bi-arrow-right"></i>
          </a>
        @endif
      </div>
    </section>
  @endif

  @if($latestArticles->count() > 0)
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:18px;">
      <div class="section-heading" style="margin-bottom:0;">
        <h2>Artikel & Panduan Terbaru</h2>
        <p>Edukasi seputar pemilihan bahan, ukuran, dan perawatan signage.</p>
      </div>
      <a href="{{ route('artikel') }}" style="font-size:13.5px; font-weight:700; color:var(--primary); text-decoration:none;">
        Lihat Semua Artikel <i class="bi bi-arrow-right"></i>
      </a>
    </div>
    <section class="pillars-grid" style="margin-bottom:44px;">
      @foreach($latestArticles as $art)
        <a href="{{ route('artikel.detail', $art->slug) }}" class="pillar-card" style="text-decoration:none; color:inherit;">
          @if($art->image_url)
            <img src="{{ $art->image_url }}" alt="{{ $art->title }}" class="pillar-img">
          @endif
          <div class="pillar-tag">{{ $art->category_label ?: 'Artikel' }}</div>
          <h3 class="pillar-title" style="font-size:16.5px;">{{ $art->title }}</h3>
          <p class="pillar-desc">{{ $art->subtitle ?: Str::limit(strip_tags((string) $art->content), 110) }}</p>
          <span style="margin-top:auto; font-size:13px; font-weight:700; color:var(--primary);">
            Baca Selengkapnya <i class="bi bi-arrow-right"></i>
          </span>
        </a>
      @endforeach
    </section>
  @endif

  <section class="cta-banner">
    <div>
      <h2>Siap Wujudkan Signage Usaha Anda?</h2>
      <p>Diskusikan ukuran, material, hingga estimasi biaya bersama tim Kafa Advertising sekarang.</p>
    </div>
    <div class="cta-actions">
      <a href="{{ \App\Helpers\FormatHelper::whatsappUrl('Halo Kafa Advertising, saya ingin konsultasi kebutuhan advertising usaha saya') }}" target="_blank" class="btn-cta-wa">
        <i class="bi bi-whatsapp"></i> Konsultasi WhatsApp
      </a>
      <a href="{{ route('katalog') }}" class="btn-cta-light">
        <i class="bi bi-grid-fill"></i> Lihat Katalog
      </a>
    </div>
  </section>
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
