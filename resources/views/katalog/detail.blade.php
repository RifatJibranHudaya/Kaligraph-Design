@extends('layouts.guest')

@section('title', $product->nama . ' - Kafa Advertising')

@section('styles')
<style>
  /* ─── Navbar ─── */
  .navbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 8%;
    background: #ffffff;
    border-bottom: 1px solid var(--hairline-soft);
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: 0 1px 3px rgba(10, 19, 23, 0.04);
  }

  .nav-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 19px;
    font-weight: 800;
    color: var(--ink-deep);
    text-decoration: none;
    letter-spacing: -0.4px;
  }

  .nav-brand .brand-logo {
    width: 36px;
    height: 36px;
    background: var(--primary);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: 800;
    color: #ffffff;
  }

  .nav-pills-center {
    display: none;
    gap: 8px;
    align-items: center;
  }
  @media(min-width: 900px) {
    .nav-pills-center {
      display: flex;
    }
  }

  .nav-pill-btn {
    padding: 8px 18px;
    border-radius: var(--radius-full);
    font-size: 13.5px;
    font-weight: 700;
    letter-spacing: -0.14px;
    text-decoration: none;
    color: var(--text-body);
    background: var(--bg-card);
    border: 1px solid var(--hairline);
    transition: all 0.2s ease;
  }
  .nav-pill-btn:hover {
    background: var(--surface-soft);
    border-color: var(--text-muted);
  }

  .nav-right-wrap {
    display: flex;
    align-items: center;
    gap: 12px;
  }



  /* ─── Breadcrumbs ─── */
  .breadcrumb-nav {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px 8px;
    font-size: 13px;
    color: var(--text-muted);
    padding: 24px 8% 12px;
    background: var(--bg-main);
  }
  .breadcrumb-nav a {
    color: var(--text-muted);
    text-decoration: none;
  }
  .breadcrumb-nav a:hover {
    color: var(--primary);
  }
  .breadcrumb-nav .active {
    color: var(--ink-deep);
    font-weight: 700;
  }

  /* ─── PDP 2-Column Split Layout ─── */
  .pdp-container {
    padding: 12px 8% 80px;
    max-width: 1320px;
    margin: 0 auto;
  }

  .pdp-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
    gap: 48px;
    align-items: flex-start;
  }

  .pdp-grid > * {
    min-width: 0;
    max-width: 100%;
  }

  /* Gallery Hero */
  .pdp-gallery-card {
    background: var(--surface-soft);
    border: 1px solid var(--hairline-soft);
    border-radius: var(--radius-xxxl);
    overflow: hidden;
    height: 520px;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .pdp-gallery-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  /* Sticky Right Rail (card-checkout-summary) */
  .pdp-summary-rail {
    position: sticky;
    top: 90px;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    background: var(--bg-card);
    border: 1px solid var(--hairline-soft);
    border-radius: var(--radius-xl);
    padding: 36px;
    box-shadow: var(--shadow-sticky);
  }

  .pdp-badge-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    background: var(--surface-soft);
    color: var(--primary);
    border: 1px solid var(--hairline-soft);
    border-radius: var(--radius-full);
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .pdp-title {
    font-size: 32px;
    font-weight: 500;
    color: var(--ink-deep);
    line-height: 1.2;
    margin-bottom: 14px;
    letter-spacing: -0.5px;
    overflow-wrap: break-word;
  }

  .pdp-price-row {
    margin-bottom: 24px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--hairline-soft);
  }

  .pdp-price-label {
    font-size: 12px;
    font-weight: 600;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .pdp-price-value {
    font-size: 30px;
    font-weight: 700;
    color: var(--ink-deep);
    margin-top: 4px;
    letter-spacing: -0.5px;
    overflow-wrap: break-word;
  }

  .pdp-desc {
    font-size: 14.5px;
    color: var(--text-body);
    line-height: 1.6;
    margin-bottom: 28px;
    overflow-wrap: break-word;
  }

  /* Tech Specs Table (2-column minimal key/value) */
  .tech-specs-box {
    margin-bottom: 28px;
    border: 1px solid var(--hairline-soft);
    border-radius: var(--radius-lg);
    background: var(--surface-soft);
    padding: 18px 20px;
  }

  .tech-specs-title {
    font-size: 13px;
    font-weight: 700;
    color: var(--ink-deep);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 12px;
  }

  .spec-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    padding: 8px 0;
    font-size: 13px;
    border-bottom: 1px solid var(--hairline-soft);
  }
  .spec-row:last-child {
    border-bottom: none;
  }
  .spec-label {
    color: var(--text-muted);
    font-weight: 500;
    flex-shrink: 0;
  }
  .spec-val {
    color: var(--ink-deep);
    font-weight: 700;
    text-align: right;
    overflow-wrap: anywhere;
  }

  /* Cobalt Buy CTA Button */
  .btn-buy-rail {
    width: 100%;
    padding: 16px 28px;
    background: var(--primary);
    color: #ffffff;
    border-radius: var(--radius-full);
    font-size: 15px;
    font-weight: 700;
    letter-spacing: -0.14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    text-decoration: none;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
  }
  .btn-buy-rail:hover {
    background: var(--primary-deep);
  }

  /* Feature reassurance cards (4-up) */
  .pdp-reassurance-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-top: 24px;
  }

  .reassurance-chip {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    background: var(--surface-soft);
    border-radius: var(--radius-lg);
    font-size: 12px;
    font-weight: 600;
    color: var(--text-body);
  }

  /* Related Products */
  .related-section {
    margin-top: 80px;
    padding-top: 48px;
    border-top: 1px solid var(--hairline-soft);
  }

  .related-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 24px;
  }

  .related-card {
    background: var(--bg-card);
    border: 1px solid var(--hairline-soft);
    border-radius: var(--radius-xxl);
    padding: 20px;
    text-decoration: none;
    display: flex;
    flex-direction: column;
    transition: all 0.2s ease;
  }
  .related-card:hover {
    border-color: var(--hairline);
    box-shadow: var(--shadow-sm);
    transform: translateY(-4px);
  }

  .related-img {
    width: 100%;
    height: 160px;
    object-fit: cover;
    border-radius: var(--radius-xl);
    margin-bottom: 14px;
    background: var(--surface-soft);
  }

  .related-title {
    font-size: 16px;
    font-weight: 700;
    color: var(--ink-deep);
    margin-bottom: 4px;
  }

  .related-price {
    font-size: 14px;
    font-weight: 700;
    color: var(--primary);
  }

  /* ─── Footer ─── */
  .footer-region {
    background: #ffffff;
    border-top: 1px solid var(--hairline-soft);
    padding: 48px 8% 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    font-size: 13px;
    color: var(--text-stone);
  }

  @media (max-width: 960px) {
    .pdp-grid { grid-template-columns: minmax(0, 1fr); gap: 20px; }
    .pdp-gallery-card { height: 260px; border-radius: var(--radius-xl); }
    .pdp-summary-rail { position: static; padding: 20px 16px; border-radius: var(--radius-xl); }
    .pdp-container { padding: 12px 14px 40px; }
    .breadcrumb-nav { padding: 14px 14px 8px; font-size: 12px; }
    .navbar { padding: 10px 14px; }
    .pdp-title { font-size: 22px; }
    .pdp-price-value { font-size: 22px; line-height: 1.3; }
    .pdp-desc { font-size: 13.5px; margin-bottom: 18px; }
    .tech-specs-box { padding: 14px; }
    .calculator-card { padding: 14px !important; }
    .pdp-reassurance-grid { gap: 8px; margin-top: 14px; }
    .reassurance-chip { padding: 9px 10px; font-size: 11.5px; gap: 7px; }
    .btn-buy-rail { padding: 13px 16px; font-size: 14px; text-align: center; }
    .related-section { margin-top: 40px; padding-top: 28px; }
    .related-grid { grid-template-columns: 1fr; gap: 14px; }
    .footer-region { padding: 24px 14px; flex-direction: column; text-align: center; gap: 8px; font-size: 12px; }
  }

  @media (max-width: 480px) {
    .spec-row { flex-direction: column; gap: 2px; }
    .spec-val { text-align: left; }
  }
</style>
@endsection

@section('content')

<!-- ─── Navbar: Desktop (Gambar 1) & Mobile (Gambar 2) ─── -->
@include('partials.guest-navbar')

<!-- Breadcrumb -->
<div class="breadcrumb-nav">
  <a href="{{ route('home') }}">Beranda</a>
  <span>›</span>
  <a href="{{ route('katalog') }}">Katalog</a>
  <span>›</span>
  <a href="{{ route('katalog.kategori', $product->category->slug ?? 'kategori') }}">{{ $product->category->nama ?? 'Kategori' }}</a>
  <span>›</span>
  <span class="active">{{ $product->nama }}</span>
</div>

<!-- Main PDP Content -->
<div class="pdp-container">
  <div class="pdp-grid">
    
    <!-- Gallery Column Left -->
    <div>
      <div class="pdp-gallery-card">
        @if($product->foto_url)
          <img src="{{ $product->foto_url }}" alt="{{ $product->nama }}">
        @else
          <div style="font-size: 64px; color: var(--text-muted); font-weight: 800;">
            K
          </div>
        @endif
      </div>

      <!-- Feature reassurance row below hero photo -->
      <div class="pdp-reassurance-grid">
        <div class="reassurance-chip">
          <i class="bi bi-check-circle-fill" style="color:var(--primary);"></i>
          <span>Garansi 12 Bln</span>
        </div>
        <div class="reassurance-chip">
          <i class="bi bi-check-circle-fill" style="color:var(--primary);"></i>
          <span>Custom Desain</span>
        </div>
        <div class="reassurance-chip">
          <i class="bi bi-check-circle-fill" style="color:var(--primary);"></i>
          <span>Kirim Nasional</span>
        </div>
        <div class="reassurance-chip">
          <i class="bi bi-check-circle-fill" style="color:var(--primary);"></i>
          <span>Teknisi Pasang</span>
        </div>
      </div>
    </div>

    <!-- Sticky Purchase Rail Column Right (card-checkout-summary) -->
    <div class="pdp-summary-rail">
      <div style="display:flex; align-items:center; gap:8px; margin-bottom:12px; flex-wrap:wrap;">
        <div class="pdp-badge-pill" style="margin-bottom:0;">
          {{ $product->category->nama ?? 'Advertising & Signage' }}
        </div>
        @if($product->isEcommerce())
          <span style="display:inline-flex; align-items:center; gap:5px; padding:3px 10px; background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; border-radius:20px; font-size:11px; font-weight:700;">
            <i class="bi bi-cart3"></i> E-Commerce (Ready Stock)
          </span>
        @else
          <span style="display:inline-flex; align-items:center; gap:5px; padding:3px 10px; background:#ecfdf5; color:#059669; border:1px solid #a7f3d0; border-radius:20px; font-size:11px; font-weight:700;">
            <i class="bi bi-whatsapp"></i> Pesanan Kustom (Konsultasi WA)
          </span>
        @endif
      </div>

      <h1 class="pdp-title">{{ $product->nama }}</h1>

      <div class="pdp-price-row">
        <div class="pdp-price-label">
          {{ $product->isEcommerce() ? 'Harga Jual Satuan' : 'Estimasi Biaya Mulai' }}
        </div>
        <div class="pdp-price-value">
          {{ $product->harga_display }}
        </div>
        @if($product->isEcommerce())
          <div style="margin-top:6px; font-size:12px;">
            @if($product->stock > 0)
              <span style="color:#059669; font-weight:700;"><i class="bi bi-check-circle-fill"></i> Stok Tersedia: {{ $product->stock }} pcs</span>
            @else
              <span style="color:#dc2626; font-weight:700;"><i class="bi bi-x-circle-fill"></i> Stok Habis (Out of Stock)</span>
            @endif
            @if($product->sku)
              <span style="color:var(--text-muted); margin-left:8px;">SKU: {{ $product->sku }}</span>
            @endif
          </div>
        @endif
      </div>

      <p class="pdp-desc">
        {{ $product->deskripsi ?: 'Produk signage neon box berkualitas premium dengan material akrilik terbaik dan modul pencahayaan LED berdaya tahan tinggi.' }}
      </p>

      <!-- Tech Specs Box -->
      <div class="tech-specs-box">
        <div class="tech-specs-title">Spesifikasi Material & Layanan</div>
        <div class="spec-row">
          <span class="spec-label">Kategori</span>
          <span class="spec-val">{{ $product->category->nama ?? '-' }}</span>
        </div>
        <div class="spec-row">
          <span class="spec-label">Tipe Pembelian</span>
          <span class="spec-val">{{ $product->isEcommerce() ? 'Beli Langsung (E-Commerce)' : 'Custom Order (Konsultasi)' }}</span>
        </div>
        <div class="spec-row">
          <span class="spec-label">Garansi & Quality</span>
          <span class="spec-val">Garansi Kualitas 100% Kafa Advertising</span>
        </div>
      </div>

      <!-- Cek Estimasi Ongkir -->
      <div id="ongkir-card" style="background:#f8fafc; border:1.5px solid #cbd5e1; border-radius:16px; padding:18px 20px; margin-bottom:24px;">
        <div style="font-size:13px; font-weight:800; color:var(--ink-deep); text-transform:uppercase; letter-spacing:0.5px; display:flex; align-items:center; gap:6px; margin-bottom:6px;">
          <i class="bi bi-truck" style="color:var(--primary);"></i>
          <span>Cek Estimasi Ongkir</span>
        </div>
        <p style="font-size:12px; color:var(--text-muted); line-height:1.5; margin-bottom:12px;">
          Tarif flat per kabupaten/kota sesuai Pengaturan Ongkir.
        </p>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; margin-bottom:12px;">
          <select id="ongkir-province" class="form-control" style="font-size:13px;">
            <option value="">Memuat provinsi...</option>
          </select>
          <select id="ongkir-regency" class="form-control" style="font-size:13px;" disabled>
            <option value="">Pilih kabupaten/kota</option>
          </select>
        </div>

        <div id="ongkir-result" style="display:none; background:#ffffff; border:1px solid #d1fae5; border-radius:12px; padding:12px 14px; margin-bottom:10px;">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
            <div>
              <div style="font-size:11px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.4px;">Estimasi Ongkir</div>
              <div id="ongkir-amount" style="font-size:20px; font-weight:800; color:#047857; margin-top:2px;">-</div>
            </div>
            <span id="ongkir-badge" style="display:none; font-size:10.5px; font-weight:800; padding:3px 9px; border-radius:20px;">-</span>
          </div>
          <div id="ongkir-area" style="font-size:12px; color:var(--text-muted); margin-top:6px;"></div>
        </div>

        <div id="ongkir-message" style="display:none; font-size:12px; line-height:1.5; padding:10px 12px; border-radius:10px; margin-bottom:10px;"></div>

        <div style="font-size:10.5px; color:var(--text-muted); line-height:1.4;">
          * Estimasi untuk seluruh isi keranjang. Ongkir final dihitung ulang saat checkout.
        </div>
      </div>

      @if($product->hasCalculator())
        <!-- Kalkulator Dimensi P x L -->
        <div class="calculator-card" style="background:#f8fafc; border:1.5px solid #cbd5e1; border-radius:16px; padding:18px 20px; margin-bottom:24px; max-width:100%; overflow:hidden;">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
            <div style="font-size:13px; font-weight:800; color:var(--ink-deep); text-transform:uppercase; letter-spacing:0.5px; display:flex; align-items:center; gap:6px;">
              <i class="bi bi-rulers" style="color:var(--primary);"></i>
              <span>Kalkulator Dimensi P × L</span>
            </div>
            @if($product->price_per_m2 > 0)
              <span style="font-size:12px; font-weight:700; color:#2563eb; background:#eff6ff; padding:2px 8px; border-radius:6px; white-space:nowrap;">
                Rp {{ number_format($product->price_per_m2, 0, ',', '.') }} / m²
              </span>
            @endif
          </div>

          <div style="display:grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap:12px; margin-bottom:14px;">
            <div style="min-width:0;">
              <label style="display:block; font-size:12px; font-weight:700; color:var(--text-muted); margin-bottom:4px;">
                Panjang (Meter)
              </label>
              <input type="text" id="calc-panjang" class="form-control" placeholder="cth. 1 atau 1.5" value="1.0" style="width:100%; min-width:0; box-sizing:border-box; font-size:14px; font-weight:700; text-align:center; border-radius:10px; border:1px solid #cbd5e1; padding:8px 10px;">
            </div>
            <div style="min-width:0;">
              <label style="display:block; font-size:12px; font-weight:700; color:var(--text-muted); margin-bottom:4px;">
                Lebar (Meter)
              </label>
              <input type="text" id="calc-lebar" class="form-control" placeholder="cth. 0.5 atau 0,5" value="0.5" style="width:100%; min-width:0; box-sizing:border-box; font-size:14px; font-weight:700; text-align:center; border-radius:10px; border:1px solid #cbd5e1; padding:8px 10px;">
            </div>
          </div>

          <!-- Rincian Hasil Hitungan -->
          <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:12px 14px; margin-bottom:14px; font-size:12px;">
            <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
              <span style="color:var(--text-muted);">Luas Aktual:</span>
              <span id="calc-actual-area" style="font-weight:700; color:var(--ink-deep);">0,50 m²</span>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
              <span style="color:var(--text-muted);">Luas Hitung (Min. {{ $product->min_area_m2 ?: '1.0' }} m²):</span>
              <span id="calc-billable-area" style="font-weight:700; color:var(--ink-deep);">1,00 m²</span>
            </div>
            <div style="display:flex; justify-content:space-between; padding-top:6px; border-top:1px dashed #e2e8f0; font-size:13px;">
              <span style="font-weight:700; color:var(--ink-deep);">Estimasi Biaya:</span>
              <span id="calc-subtotal-display" style="font-weight:800; color:#059669; font-size:15px;">Rp 250.000</span>
            </div>
          </div>

          <div style="font-size:11px; color:var(--text-muted); line-height:1.4;">
            * Input desimal mendukung koma (<code>0,5</code>) maupun titik (<code>0.5</code>). Perhitungan final otomatis dihitung ulang di server.
          </div>
        </div>
      @endif

      <!-- Action Buttons depending on Sub-Modul -->
      @if($product->isEcommerce())
        @if($product->stock > 0)
          <div style="margin-top: 20px;">
            <div style="display: flex; gap: 12px; align-items: center; margin-bottom: 14px;">
              <label style="font-size: 13px; font-weight: 700; color: var(--ink-deep);">Jumlah:</label>
              <input type="number" id="product-quantity" value="1" min="1" max="{{ $product->stock }}" style="width: 80px; padding: 9px 12px; border: 1.5px solid var(--hairline-soft); border-radius: 10px; font-weight: 800; font-size: 15px; text-align: center; color: var(--ink-deep);">
              <span style="font-size: 12px; color: var(--text-muted);">Maks: {{ $product->stock }} pcs</span>
            </div>

            <!-- Tombol 1: Beli Langsung via Midtrans -->
            <button type="button" id="btn-midtrans-pay" class="btn-buy-rail" style="background: linear-gradient(135deg, #4f46e5, #4338ca); border: none; cursor: pointer; width: 100%; justify-content: center; font-size: 15px; font-weight: 800; margin-bottom: 8px; box-shadow: 0 4px 14px rgba(79, 70, 229, 0.35); transition: all 0.2s;">
              <i class="bi bi-lightning-charge-fill"></i> Bayar Sekarang via Midtrans
            </button>
            <div style="font-size: 11.5px; text-align: center; color: var(--text-muted); margin-top: 2px; margin-bottom: 12px;">
              QRIS, GoPay, Transfer Bank (Virtual Account) & E-Wallet
            </div>
            <div id="midtrans-alert-msg" style="display:none; padding:12px; border-radius:10px; font-size:13px; margin-top:12px; text-align:center;"></div>
          </div>
        @else
          <div style="padding: 14px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; color: #dc2626; font-weight: 700; text-align: center; margin-top: 18px;">
            <i class="bi bi-exclamation-triangle-fill"></i> Maaf, Stok Produk Ini Sedang Habis
          </div>
        @endif

        <a href="{{ \App\Helpers\FormatHelper::whatsappUrl('Halo Kafa Advertising, saya ingin tanya produk ready stock ' . $product->nama . ' (SKU: ' . ($product->sku ?? '-') . ')') }}" target="_blank" style="display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 12px; padding: 10px 16px; border: 1.5px solid #22c55e; color: #15803d; border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 13px; transition: all 0.2s;">
          <i class="bi bi-chat-dots-fill"></i>
          <span>Tanya Penjual via WhatsApp</span>
        </a>
      @else
        <!-- Pesanan Kustom WA Button -->
        <a id="btn-custom-wa-order" href="{{ \App\Helpers\FormatHelper::whatsappUrl('Halo Kafa Advertising, saya berminat konsultasi & memesan produk custom ' . $product->nama . ' (Estimasi: ' . $product->harga_display . ')') }}" target="_blank" class="btn-buy-rail" style="background: linear-gradient(135deg, #059669, #047857); margin-top: 20px;">
          <i class="bi bi-whatsapp"></i>
          <span>Konsultasi & Pesan via WhatsApp</span>
        </a>
      @endif
    </div>

  </div>

  <!-- Related Products Section -->
  @if(isset($relatedProducts) && $relatedProducts->count() > 0)
    <div class="related-section">
      <h2 style="font-size: 24px; font-weight: 500; color: var(--ink-deep); margin-bottom: 24px; letter-spacing: -0.4px;">
        Pilihan Produk Terkait
      </h2>
      <div class="related-grid">
        @foreach($relatedProducts as $rel)
          <a href="{{ route('katalog.detail', [$rel->category->slug, $rel->id]) }}" class="related-card">
            @if($rel->foto_url)
              <img src="{{ $rel->foto_url }}" alt="{{ $rel->nama }}" class="related-img">
            @else
              <div class="related-img" style="display:flex; align-items:center; justify-content:center; font-size:24px; color:var(--text-muted);">K</div>
            @endif
            <div class="related-title">{{ $rel->nama }}</div>
            <div class="related-price">Rp {{ number_format($rel->harga, 0, ',', '.') }}</div>
          </a>
        @endforeach
      </div>
    </div>
  @endif
</div>

<!-- Footer -->
<footer class="footer-region">
  <div><strong>Kafa Advertising</strong> — Spesialis Reklame & Signage Modern</div>
  <div>© {{ date('Y') }} Hak Cipta Dilindungi.</div>
</footer>

@endsection

@section('scripts')
@if($product->isEcommerce() && \App\Services\MidtransService::isConfigured())
  <script src="{{ \App\Services\MidtransService::getSnapUrl() }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
  // P x L Dimension Calculator Live Sync
  const calcP = document.getElementById('calc-panjang');
  const calcL = document.getElementById('calc-lebar');
  const actualAreaSpan = document.getElementById('calc-actual-area');
  const billableAreaSpan = document.getElementById('calc-billable-area');
  const subtotalSpan = document.getElementById('calc-subtotal-display');
  const btnCustomWa = document.getElementById('btn-custom-wa-order');

  let calcTimer = null;
  const baseWaPhone = "6281228020275";
  const productName = @json($product->nama);

  // ─── Cek Estimasi Ongkir (PDP) ───────────────────────────
  const ongkirProvince = document.getElementById('ongkir-province');
  const ongkirRegency = document.getElementById('ongkir-regency');
  const ongkirResult = document.getElementById('ongkir-result');
  const ongkirAmount = document.getElementById('ongkir-amount');
  const ongkirArea = document.getElementById('ongkir-area');
  const ongkirBadge = document.getElementById('ongkir-badge');
  const ongkirMessage = document.getElementById('ongkir-message');
  const ONGKIR_STORAGE_KEY = 'kafa_ongkir_choice';
  let selectedOngkir = null;

  function setOngkirMessage(text, type) {
    if (!ongkirMessage) return;
    if (!text) {
      ongkirMessage.style.display = 'none';
      ongkirMessage.textContent = '';
      return;
    }
    const styles = {
      info:    { bg: '#eff6ff', color: '#1e40af', border: '#bfdbfe' },
      error:   { bg: '#fef2f2', color: '#b91c1c', border: '#fecaca' },
      success: { bg: '#ecfdf5', color: '#047857', border: '#a7f3d0' }
    };
    const s = styles[type] || styles.info;
    ongkirMessage.style.display = 'block';
    ongkirMessage.style.background = s.bg;
    ongkirMessage.style.color = s.color;
    ongkirMessage.style.border = '1px solid ' + s.border;
    ongkirMessage.innerHTML = text;
  }

  function updateCustomWaForOngkir(areaName, biayaFormatted) {
    if (!btnCustomWa) return;
    if (calcP && calcL && calcP.value.trim() && calcL.value.trim()) {
      syncCalculation();
      return;
    }
    const msg = `Halo Kafa Advertising, saya berminat konsultasi & memesan produk custom ${productName}. Tujuan pengiriman: ${areaName} (estimasi ongkir ${biayaFormatted})`;
    btnCustomWa.href = `https://wa.me/${baseWaPhone}?text=${encodeURIComponent(msg)}`;
  }

  async function loadOngkirRate(regencyName) {
    if (!regencyName) return;
    setOngkirMessage('Menghitung estimasi ongkir...', 'info');
    if (ongkirResult) ongkirResult.style.display = 'none';

    try {
      const provinceOpt  = ongkirProvince ? ongkirProvince.options[ongkirProvince.selectedIndex] : null;
      const provinceId   = ongkirProvince ? ongkirProvince.value : '';
      const provinceName = provinceOpt ? (provinceOpt.dataset.name || provinceOpt.textContent || '') : '';

      const res = await fetch(`{{ route('api.wilayah.shipping_rate') }}?regency=${encodeURIComponent(regencyName)}`
        + `&province_id=${encodeURIComponent(provinceId)}`
        + `&province=${encodeURIComponent(provinceName)}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();

      if (!res.ok || !data.available) {
        throw new Error(data.message || 'Tarif ongkir belum tersedia untuk area ini.');
      }

      selectedOngkir = data;
      setOngkirMessage('');

      if (ongkirResult) ongkirResult.style.display = 'block';
      if (ongkirAmount) ongkirAmount.textContent = data.biaya_formatted;
      if (ongkirArea) ongkirArea.textContent = data.area_name;

      if (ongkirBadge) {
        ongkirBadge.style.display = 'inline-block';
        if (data.is_local) {
          ongkirBadge.textContent = 'Tarif Lokal';
          ongkirBadge.style.background = '#ecfdf5';
          ongkirBadge.style.color = '#047857';
          ongkirBadge.style.border = '1px solid #a7f3d0';
        } else {
          ongkirBadge.textContent = 'Tarif Nasional';
          ongkirBadge.style.background = '#eff6ff';
          ongkirBadge.style.color = '#1d4ed8';
          ongkirBadge.style.border = '1px solid #bfdbfe';
        }
      }

      updateCustomWaForOngkir(data.area_name, data.biaya_formatted);
    } catch (err) {
      if (ongkirResult) ongkirResult.style.display = 'none';
      setOngkirMessage(err.message || 'Gagal memuat estimasi ongkir. Silakan coba lagi.', 'error');
    }
  }

  async function loadOngkirRegencies(provinceId, restoreRegency) {
    if (!ongkirRegency) return;
    ongkirRegency.disabled = true;
    ongkirRegency.innerHTML = '<option value="">Memuat kabupaten/kota...</option>';

    try {
      const res = await fetch(`{{ url('/api/wilayah/regencies') }}/${provinceId}`, {
        headers: { 'Accept': 'application/json' }
      });
      const list = await res.json();

      ongkirRegency.innerHTML = '<option value="">Pilih kabupaten/kota</option>';
      (list || []).forEach(item => {
        const opt = document.createElement('option');
        opt.value = item.id;
        opt.textContent = item.name;
        opt.dataset.name = item.name;
        ongkirRegency.appendChild(opt);
      });
      ongkirRegency.disabled = false;

      if (restoreRegency) {
        const match = Array.from(ongkirRegency.options).find(o => o.dataset.name === restoreRegency);
        if (match) {
          ongkirRegency.value = match.value;
          loadOngkirRate(restoreRegency);
        }
      }
    } catch (err) {
      ongkirRegency.innerHTML = '<option value="">Gagal memuat kabupaten/kota</option>';
      setOngkirMessage('Gagal memuat data wilayah. Silakan coba lagi.', 'error');
    }
  }

  async function initOngkir() {
    if (!ongkirProvince) return;

    let saved = null;
    try { saved = JSON.parse(localStorage.getItem(ONGKIR_STORAGE_KEY) || 'null'); } catch (e) {}

    ongkirProvince.addEventListener('change', function () {
      const opt = this.options[this.selectedIndex];
      const provinceId = this.value;
      selectedOngkir = null;
      if (ongkirResult) ongkirResult.style.display = 'none';
      setOngkirMessage('');

      if (!provinceId) {
        ongkirRegency.disabled = true;
        ongkirRegency.innerHTML = '<option value="">Pilih kabupaten/kota</option>';
        localStorage.removeItem(ONGKIR_STORAGE_KEY);
        return;
      }

      localStorage.setItem(ONGKIR_STORAGE_KEY, JSON.stringify({
        provinceId: provinceId,
        provinceName: opt ? opt.textContent : '',
        regencyName: ''
      }));

      loadOngkirRegencies(provinceId, null);
    });

    if (ongkirRegency) {
      ongkirRegency.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        const name = opt ? (opt.dataset.name || '') : '';
        if (!name) return;

        const provinceOpt = ongkirProvince.options[ongkirProvince.selectedIndex];
        localStorage.setItem(ONGKIR_STORAGE_KEY, JSON.stringify({
          provinceId: ongkirProvince.value,
          provinceName: provinceOpt ? provinceOpt.textContent : '',
          regencyName: name
        }));

        loadOngkirRate(name);
      });
    }

    try {
      const res = await fetch("{{ route('api.wilayah.provinces') }}", {
        headers: { 'Accept': 'application/json' }
      });
      const list = await res.json();

      ongkirProvince.innerHTML = '<option value="">Pilih Provinsi</option>';
      (list || []).forEach(item => {
        const opt = document.createElement('option');
        opt.value = item.id;
        opt.textContent = item.name;
        opt.dataset.name = item.name;
        ongkirProvince.appendChild(opt);
      });

      if (saved && saved.provinceId) {
        ongkirProvince.value = saved.provinceId;
        if (ongkirProvince.value === saved.provinceId) {
          loadOngkirRegencies(saved.provinceId, saved.regencyName || null);
        }
      }
    } catch (err) {
      ongkirProvince.innerHTML = '<option value="">Gagal memuat provinsi</option>';
      setOngkirMessage('Gagal memuat data wilayah. Silakan coba lagi.', 'error');
    }
  }

  initOngkir();

  function syncCalculation() {
    if (!calcP || !calcL) return;

    const pVal = calcP.value.trim();
    const lVal = calcL.value.trim();

    if (!pVal || !lVal) return;

    fetch("{{ route('katalog.hitung_dimensi', $product->id) }}", {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
      },
      body: JSON.stringify({
        panjang: pVal,
        lebar: lVal
      })
    })
    .then(res => res.json())
    .then(data => {
      if (data && data.status === 'success' && data.data) {
        const d = data.data;
        if (actualAreaSpan) actualAreaSpan.textContent = d.actual_area_m2.toFixed(2).replace('.', ',') + ' m²';
        if (billableAreaSpan) billableAreaSpan.textContent = d.billable_area_m2.toFixed(2).replace('.', ',') + ' m²';
        if (subtotalSpan) subtotalSpan.textContent = d.subtotal_formatted;

        if (btnCustomWa) {
          const msg = `Halo Kafa Advertising, saya berminat memesan custom ${productName} dengan ukuran ${pVal}m x ${lVal}m (Estimasi Luas: ${d.actual_area_m2} m², ${d.subtotal_formatted})${selectedOngkir ? `, Tujuan: ${selectedOngkir.area_name} (estimasi ongkir ${selectedOngkir.biaya_formatted})` : ''}`;
          btnCustomWa.href = `https://wa.me/${baseWaPhone}?text=${encodeURIComponent(msg)}`;
        }
      }
    })
    .catch(err => console.debug('Calc sync error:', err));
  }

  if (calcP && calcL) {
    calcP.addEventListener('input', () => {
      clearTimeout(calcTimer);
      calcTimer = setTimeout(syncCalculation, 300);
    });
    calcL.addEventListener('input', () => {
      clearTimeout(calcTimer);
      calcTimer = setTimeout(syncCalculation, 300);
    });
    // Trigger initial calculation
    syncCalculation();
  }
  const qtyInput = document.getElementById('product-quantity');
  const cartQtyVal = document.getElementById('cart-quantity-val');
  const btnMidtrans = document.getElementById('btn-midtrans-pay');
  const alertBox = document.getElementById('midtrans-alert-msg');

  // Sync quantity with cart form
  if (qtyInput && cartQtyVal) {
    qtyInput.addEventListener('input', function () {
      cartQtyVal.value = qtyInput.value;
    });
  }

  // Handle Instant Buy via Midtrans
  if (btnMidtrans) {
    btnMidtrans.addEventListener('click', async function () {
      @guest('customer')
        const currentUrl = encodeURIComponent(window.location.href);
        const loginUrl = "{{ route('login.customer') }}?redirect=" + currentUrl;
        if (confirm("Silakan login akun pelanggan terlebih dahulu untuk melakukan pembayaran online via Midtrans.\n\nKlik OK untuk masuk ke halaman login.")) {
          window.location.href = loginUrl;
        }
        return;
      @endguest

      const qty = parseInt(qtyInput ? qtyInput.value : 1) || 1;
      const originalText = btnMidtrans.innerHTML;
      btnMidtrans.disabled = true;
      btnMidtrans.innerHTML = '<i class="bi bi-hourglass-split" style="margin-right:6px;"></i> Menyiapkan Midtrans...';
      
      if (alertBox) {
        alertBox.style.display = 'none';
      }

      try {
        const response = await fetch("{{ route('customer.instant.buy', $product->id) }}", {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({ quantity: qty })
        });

        const data = await response.json();

        if (response.status === 401 && data.login_url) {
          window.location.href = data.login_url;
          return;
        }

        if (!response.ok || data.status === 'error' || !data.redirect_url) {
          throw new Error(data.message || 'Gagal menyiapkan pesanan untuk pembayaran Midtrans.');
        }

        // Arahkan langsung ke Halaman Khusus Pembayaran Midtrans
        window.location.href = data.redirect_url;

      } catch (err) {
        console.error('Midtrans Instant Checkout Error:', err);
        if (alertBox) {
          alertBox.style.display = 'block';
          alertBox.style.background = '#fef2f2';
          alertBox.style.color = '#dc2626';
          alertBox.style.border = '1px solid #fecaca';
          alertBox.textContent = err.message || 'Terjadi kesalahan saat memproses pembayaran.';
        } else {
          alert(err.message || 'Terjadi kesalahan saat memproses pembayaran.');
        }
      } finally {
        btnMidtrans.disabled = false;
        btnMidtrans.innerHTML = originalText;
      }
    });
  }
});
</script>
@endsection
