@extends('layouts.guest')

@section('title', 'Bayar Online Midtrans Order #' . $order->id . ' — Kafa Advertising')

@section('styles')
<style>
  .mt-wrap {
    min-height: 100vh;
    background: #f4f7fb;
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: #0f172a;
  }

  .mt-nav {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid #e2e8f0;
    padding: 0 6%;
    height: 64px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    width: 100%;
    z-index: 1000;
  }
  .mt-nav-spacer {
    height: 64px;
    width: 100%;
  }

  .mt-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 18px;
    font-weight: 800;
    color: #0064e0;
    text-decoration: none;
  }

  .mt-brand-badge {
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, #2563eb, #4f46e5);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-weight: 800;
  }

  .mt-nav-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    font-size: 13.5px;
    font-weight: 700;
    color: #475569;
    background: #fff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    text-decoration: none;
    transition: all 0.2s;
  }
  .mt-nav-link:hover {
    color: #0064e0;
    border-color: #93c5fd;
    background: #eff6ff;
  }

  .mt-container {
    max-width: 1080px;
    margin: 0 auto;
    padding: 32px 20px 80px;
  }

  /* Hero header */
  .mt-hero {
    background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #4338ca 100%);
    color: #fff;
    border-radius: 20px;
    padding: 28px 32px;
    margin-bottom: 24px;
    box-shadow: 0 12px 30px rgba(49, 46, 129, 0.25);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
  }

  .mt-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.25);
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .mt-hero-title {
    font-size: 24px;
    font-weight: 800;
    margin: 0 0 6px;
    letter-spacing: -0.5px;
  }

  .mt-hero-sub {
    font-size: 13.5px;
    color: rgba(255,255,255,0.8);
    margin: 0;
  }

  .mt-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 18px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 0.5px;
  }
  .status-pill-pending {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fcd34d;
  }
  .status-pill-lunas {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #6ee7b7;
  }

  /* Grid layout */
  .mt-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 380px;
    gap: 24px;
    align-items: start;
  }
  .mt-grid > * {
    min-width: 0;
  }
  .mt-sticky-card {
    position: sticky;
    top: 84px;
  }

  @media(max-width: 860px) {
    .mt-grid {
      grid-template-columns: minmax(0, 1fr);
    }
    .mt-sticky-card {
      position: static;
    }
    .mt-nav {
      padding: 0 14px;
      height: 60px;
    }
    .mt-nav-spacer {
      height: 60px;
    }
    .mt-brand span {
      font-size: 15px;
    }
    .mt-nav-link {
      padding: 6px 10px;
      font-size: 12px;
    }
    .mt-container {
      padding: 18px 14px 48px;
    }
    .mt-hero {
      padding: 20px 16px;
    }
    .mt-hero-title {
      font-size: 20px;
    }
    .mt-card-body {
      padding: 16px 14px;
    }
  }

  @media(max-width: 540px) {
    .mt-item-row {
      flex-wrap: wrap;
      gap: 10px;
    }
    .mt-item-subtotal {
      width: 100%;
      text-align: left;
    }
  }

  /* Cards */
  .mt-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    margin-bottom: 20px;
    overflow: hidden;
  }

  .mt-card-header {
    padding: 16px 22px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 15px;
    font-weight: 800;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 8px;
    background: #fafbfc;
  }

  .mt-card-body {
    padding: 22px;
  }

  /* Items Table */
  .mt-item-row {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 14px 0;
    border-bottom: 1px solid #f1f5f9;
  }
  .mt-item-row:last-child {
    border-bottom: none;
    padding-bottom: 0;
  }
  .mt-item-row:first-child {
    padding-top: 0;
  }

  .mt-item-thumb {
    width: 64px;
    height: 64px;
    border-radius: 12px;
    background: #f1f5f9;
    object-fit: cover;
    flex-shrink: 0;
    border: 1px solid #e2e8f0;
  }
  .mt-item-thumb-box {
    width: 64px;
    height: 64px;
    border-radius: 12px;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    flex-shrink: 0;
  }

  .mt-item-info {
    flex: 1;
    min-width: 0;
  }
  .mt-item-title {
    font-weight: 700;
    font-size: 14.5px;
    color: #1e293b;
    margin-bottom: 2px;
  }
  .mt-item-meta {
    font-size: 12px;
    color: #64748b;
  }

  .mt-item-subtotal {
    text-align: right;
    font-weight: 800;
    font-size: 15px;
    color: #0f172a;
    flex-shrink: 0;
  }

  /* Channels reassurance badge */
  .payment-channels-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 16px;
    margin-top: 18px;
  }
  .payment-channels-title {
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    color: #64748b;
    letter-spacing: 0.5px;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .payment-badges-list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }
  .p-badge {
    background: #fff;
    border: 1px solid #cbd5e1;
    padding: 5px 10px;
    border-radius: 8px;
    font-size: 11.5px;
    font-weight: 700;
    color: #334155;
    display: inline-flex;
    align-items: center;
    gap: 5px;
  }

  /* Right Column Summary */
  .summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    font-size: 14px;
    border-bottom: 1px dashed #e2e8f0;
  }
  .summary-row:last-child {
    border-bottom: none;
  }
  .summary-label {
    color: #64748b;
  }
  .summary-val {
    font-weight: 700;
    color: #1e293b;
  }
  .summary-val.highlight {
    font-size: 18px;
    font-weight: 800;
    color: #4338ca;
  }

  .btn-pay-midtrans {
    width: 100%;
    padding: 14px 20px;
    background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 6px 20px rgba(79, 70, 229, 0.35);
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 18px;
  }
  .btn-pay-midtrans:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(79, 70, 229, 0.45);
  }
  .btn-pay-midtrans:disabled {
    background: #94a3b8;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
  }

  .btn-cancel-order {
    width: 100%;
    padding: 10px 14px;
    background: transparent;
    border: 1px solid #cbd5e1;
    color: #64748b;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
    text-align: center;
    margin-top: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
  }
  .btn-cancel-order:hover {
    background: #fee2e2;
    border-color: #fca5a5;
    color: #dc2626;
  }

  .notice-safe-pay {
    font-size: 11.5px;
    color: #64748b;
    text-align: center;
    margin-top: 12px;
    line-height: 1.5;
  }

  .alert-mt {
    padding: 12px 16px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
    margin-top: 14px;
    display: none;
  }
  .alert-mt-success { background:#d1fae5; color:#065f46; border:1px solid #86efac; }
  .alert-mt-warning { background:#fef3c7; color:#92400e; border:1px solid #fcd34d; }
  .alert-mt-error   { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }

  /* ─── Shipping Address Form ─── */
  .ship-field { display:flex; flex-direction:column; gap:5px; }
  .ship-label {
    font-size:13px; font-weight:700; color:#334155;
    display:flex; align-items:center; gap:6px;
  }
  .ship-label .req { color:#ef4444; }
  .ship-select, .ship-textarea {
    width:100%; padding:10px 14px; border:1.5px solid #cbd5e1; border-radius:10px;
    font-size:14px; font-weight:500; color:#1e293b; background:#fff;
    transition: border-color 0.2s, box-shadow 0.2s;
    font-family: inherit;
  }
  .ship-select:focus, .ship-textarea:focus {
    outline:none; border-color:#4f46e5; box-shadow:0 0 0 3px rgba(79,70,229,0.12);
  }
  .ship-select:disabled {
    background:#f1f5f9; color:#94a3b8; cursor:not-allowed;
  }
  .ship-textarea { resize:vertical; min-height:60px; }
  .btn-save-address {
    width:100%; padding:12px 20px; background:linear-gradient(135deg, #059669, #047857);
    color:#fff; border:none; border-radius:12px; font-size:14px; font-weight:800;
    cursor:pointer; margin-top:16px; display:flex; align-items:center; justify-content:center; gap:8px;
    box-shadow:0 6px 20px rgba(5,150,105,0.3); transition:all 0.2s;
  }
  .btn-save-address:hover:not(:disabled) { transform:translateY(-2px); box-shadow:0 8px 25px rgba(5,150,105,0.4); }
  .btn-save-address:disabled { background:#94a3b8; cursor:not-allowed; transform:none; box-shadow:none; }
</style>
@endsection

@section('content')
<div class="mt-wrap">
  <!-- Navbar -->
  <nav class="mt-nav">
    <a href="{{ route('customer.dashboard') }}" class="mt-brand">
      <div class="mt-brand-badge">K</div>
      <span>Kafa Advertising</span>
    </a>
    <div style="display:flex; align-items:center; gap:10px;">
      <a href="{{ route('customer.dashboard') }}" class="mt-nav-link">
        <i class="bi bi-grid"></i> Dashboard
      </a>
      <a href="{{ route('katalog') }}" class="mt-nav-link">
        <i class="bi bi-bag"></i> Katalog
      </a>
    </div>
  </nav>
  <div class="mt-nav-spacer" aria-hidden="true"></div>

  <div class="mt-container">
    <!-- Hero Header -->
    <div class="mt-hero">
      <div>
        <div class="mt-hero-badge"><i class="bi bi-shield-check"></i> Gateway Pembayaran Otomatis</div>
        <h1 class="mt-hero-title">Pembayaran Online Midtrans #{{ $order->id }}</h1>
        <p class="mt-hero-sub">
          Dipesan pada {{ $order->created_at->format('d M Y, H:i') }} • Pelanggan: <strong>{{ $order->nama_pelanggan }}</strong>
        </p>
      </div>
      <div>
        @if($order->status === \App\Models\Order::STATUS_CANCELLED)
          <div class="mt-status-pill" style="background:#fee2e2; color:#991b1b; border:1px solid #fca5a5;">
            <i class="bi bi-x-circle-fill"></i> DIBATALKAN
          </div>
        @elseif($isLunas)
          <div class="mt-status-pill status-pill-lunas">
            <i class="bi bi-check-circle-fill"></i> LUNAS (TERVERIFIKASI)
          </div>
        @else
          <div class="mt-status-pill status-pill-pending">
            <i class="bi bi-hourglass-split"></i> MENUNGGU PEMBAYARAN
          </div>
        @endif
      </div>
    </div>

    @if(session('success'))
      <div style="padding:14px 18px; border-radius:12px; background:#d1fae5; color:#065f46; font-size:14px; font-weight:700; margin-bottom:20px; border:1px solid #86efac;">
        <i class="bi bi-check-circle-fill" style="margin-right:6px;"></i> {{ session('success') }}
      </div>
    @endif

    @if(session('error'))
      <div style="padding:14px 18px; border-radius:12px; background:#fee2e2; color:#991b1b; font-size:14px; font-weight:700; margin-bottom:20px; border:1px solid #fca5a5;">
        <i class="bi bi-exclamation-triangle-fill" style="margin-right:6px;"></i> {{ session('error') }}
      </div>
    @endif

    <div class="mt-grid">
      <!-- Left Column: Items & Customer Details -->
      <div>
        <!-- Order Items Card -->
        <div class="mt-card">
          <div class="mt-card-header">
            <i class="bi bi-box-seam" style="color:#4f46e5;"></i>
            <span>Daftar Produk E-Commerce ({{ $order->items->count() }} Item)</span>
          </div>
          <div class="mt-card-body">
            @foreach($order->items as $item)
              <div class="mt-item-row">
                @if($item->product && $item->product->foto_url)
                  <img src="{{ $item->product->foto_url }}" alt="{{ $item->produk }}" class="mt-item-thumb">
                @else
                  <div class="mt-item-thumb-box"><i class="bi bi-box-seam" style="color:#64748b;"></i></div>
                @endif
                <div class="mt-item-info">
                  <div class="mt-item-title">{{ $item->produk }}</div>
                  <div class="mt-item-meta">
                    @if($item->product && $item->product->sku)
                      <span style="margin-right:8px;">SKU: {{ $item->product->sku }}</span>
                    @endif
                    <span>Rp {{ number_format($item->unit_price, 0, ',', '.') }} × {{ $item->quantity }} pcs</span>
                  </div>
                </div>
                <div class="mt-item-subtotal">
                  Rp {{ number_format($item->harga, 0, ',', '.') }}
                </div>
              </div>
            @endforeach

            <!-- Payment channels reassurance -->
            <div class="payment-channels-box">
              <div class="payment-channels-title">
                <i class="bi bi-shield-lock-fill" style="color:#4f46e5;"></i>
                <span>Metode Pembayaran Didukung via Midtrans</span>
              </div>
              <div class="payment-badges-list">
                <span class="p-badge"><i class="bi bi-qr-code"></i> QRIS (Semua E-Wallet & Bank)</span>
                <span class="p-badge"><i class="bi bi-bank"></i> BCA Virtual Account</span>
                <span class="p-badge"><i class="bi bi-bank"></i> Mandiri Bill</span>
                <span class="p-badge"><i class="bi bi-bank"></i> BNI / BRI VA</span>
                <span class="p-badge"><i class="bi bi-wallet2"></i> GoPay & ShopeePay</span>
                <span class="p-badge"><i class="bi bi-credit-card"></i> Kartu Kredit / Debit</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Shipping Address Form (Emsifa API) -->
        <div class="mt-card" id="shipping-form-card">
          <div class="mt-card-header">
            <i class="bi bi-truck" style="color:#4f46e5;"></i>
            <span>Alamat Pengiriman Produk</span>
          </div>
          <div class="mt-card-body">
            @if($order->shipping_province && $order->shipping_detail)
              {{-- Address already saved - show read-only display --}}
              <div id="shipping-display">
                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; padding:16px; margin-bottom:12px;">
                  <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                    <i class="bi bi-check-circle-fill" style="color:#16a34a; font-size:18px;"></i>
                    <strong style="color:#166534; font-size:14px;">Alamat Pengiriman Tersimpan</strong>
                  </div>
                  <div style="font-size:13px; color:#1e293b; line-height:1.6;">
                    <div><strong>Provinsi:</strong> {{ $order->shipping_province }}</div>
                    <div><strong>Kabupaten/Kota:</strong> {{ $order->shipping_regency }}</div>
                    <div><strong>Kecamatan:</strong> {{ $order->shipping_district }}</div>
                    <div><strong>Kelurahan:</strong> {{ $order->shipping_village }}</div>
                    <div><strong>Alamat Detail:</strong> {{ $order->shipping_detail }}</div>
                  </div>
                </div>
                @if(!$isLunas && $order->status !== \App\Models\Order::STATUS_CANCELLED)
                  <button type="button" onclick="toggleEditAddress()" class="btn-edit-address" style="width:100%; padding:8px 14px; background:#eff6ff; border:1px solid #bfdbfe; color:#2563eb; border-radius:10px; font-size:13px; font-weight:700; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:6px; transition:all 0.2s;">
                    <i class="bi bi-pencil-square"></i> Ubah Alamat
                  </button>
                @endif
              </div>
            @endif

            <div id="shipping-form-wrapper" style="{{ ($order->shipping_province && $order->shipping_detail) ? 'display:none;' : '' }}">
              <p style="font-size:13px; color:#64748b; margin-bottom:16px; line-height:1.5;">
                <i class="bi bi-info-circle" style="margin-right:4px;"></i>
                Isi alamat pengiriman lengkap di bawah ini. Tombol bayar akan aktif setelah alamat tersimpan.
              </p>

              <div style="display:grid; gap:14px;">
                <!-- Provinsi -->
                <div class="ship-field">
                  <label class="ship-label"><i class="bi bi-geo-alt"></i> Provinsi <span class="req">*</span></label>
                  <select id="ship-province" class="ship-select" onchange="loadRegencies(this.value)">
                    <option value="">-- Pilih Provinsi --</option>
                  </select>
                  <input type="hidden" id="ship-province-name" value="{{ $order->shipping_province }}">
                </div>

                <!-- Kabupaten/Kota -->
                <div class="ship-field">
                  <label class="ship-label"><i class="bi bi-building"></i> Kabupaten / Kota <span class="req">*</span></label>
                  <select id="ship-regency" class="ship-select" onchange="loadDistricts(this.value)" disabled>
                    <option value="">-- Pilih Kabupaten/Kota --</option>
                  </select>
                  <input type="hidden" id="ship-regency-name" value="{{ $order->shipping_regency }}">
                </div>

                <!-- Kecamatan -->
                <div class="ship-field">
                  <label class="ship-label"><i class="bi bi-signpost-split"></i> Kecamatan <span class="req">*</span></label>
                  <select id="ship-district" class="ship-select" onchange="loadVillages(this.value)" disabled>
                    <option value="">-- Pilih Kecamatan --</option>
                  </select>
                  <input type="hidden" id="ship-district-name" value="{{ $order->shipping_district }}">
                </div>

                <!-- Kelurahan -->
                <div class="ship-field">
                  <label class="ship-label"><i class="bi bi-house"></i> Kelurahan / Desa <span class="req">*</span></label>
                  <select id="ship-village" class="ship-select" disabled>
                    <option value="">-- Pilih Kelurahan --</option>
                  </select>
                  <input type="hidden" id="ship-village-name" value="{{ $order->shipping_village }}">
                </div>

                <!-- Alamat Detail -->
                <div class="ship-field">
                  <label class="ship-label"><i class="bi bi-card-text"></i> Alamat Detail / Patokan <span class="req">*</span></label>
                  <textarea id="ship-detail" class="ship-textarea" rows="3" placeholder="Jl. Contoh No. 123, RT/RW, Blok/Gang, Patokan dekat...">{{ $order->shipping_detail }}</textarea>
                </div>
              </div>

              <button type="button" id="btn-save-address" onclick="saveShippingAddress()" class="btn-save-address" disabled>
                <i class="bi bi-check2-circle"></i> Simpan Alamat Pengiriman
              </button>

              <div id="ship-alert" style="display:none; padding:10px 14px; border-radius:10px; font-size:13px; font-weight:600; margin-top:10px;"></div>
            </div>
          </div>
        </div>

        <!-- Customer & Order Info Card -->
        <div class="mt-card">
          <div class="mt-card-header">
            <i class="bi bi-info-circle" style="color:#4f46e5;"></i>
            <span>Informasi Pemesan</span>
          </div>
          <div class="mt-card-body">
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:16px;">
              <div>
                <span style="font-size:12px; color:#64748b; font-weight:600; display:block;">Nama Pemesan</span>
                <strong style="font-size:14px; color:#1e293b;">{{ $order->nama_pelanggan }}</strong>
              </div>
              <div>
                <span style="font-size:12px; color:#64748b; font-weight:600; display:block;">Nomor WhatsApp / HP</span>
                <strong style="font-size:14px; color:#1e293b;">{{ $order->no_hp ?: '-' }}</strong>
              </div>
              <div>
                <span style="font-size:12px; color:#64748b; font-weight:600; display:block;">Catatan</span>
                <strong style="font-size:14px; color:#1e293b;">{{ $order->keterangan ?: '-' }}</strong>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Sticky Summary & Pay Button -->
      <div>
        <div class="mt-card mt-sticky-card">
          <div class="mt-card-header">
            <i class="bi bi-receipt" style="color:#4f46e5;"></i>
            <span>Ringkasan Tagihan</span>
          </div>
          <div class="mt-card-body">
            <div class="summary-row">
              <span class="summary-label">Total Pesanan</span>
              <span class="summary-val">Rp {{ number_format($orderTotal, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row" id="ongkir-row" style="{{ $order->shipping_cost ? '' : 'display:none;' }}">
              <span class="summary-label">
                <i class="bi bi-truck" style="color:#6366f1;"></i> Ongkos Kirim
                <span id="ongkir-area" style="font-size:11px; color:#6b7280;">{{ $order->shipping_regency ? '('.$order->shipping_regency.')' : '' }}</span>
              </span>
              <span class="summary-val" id="ongkir-val">Rp {{ number_format($order->shipping_cost ?? 0, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row" id="ongkir-warning-row" style="display:none;">
              <span style="font-size:12px; color:#dc2626; font-weight:600;">
                <i class="bi bi-exclamation-triangle-fill"></i> Gagal menghitung ongkos kirim
              </span>
            </div>
            <div class="summary-row">
              <span class="summary-label">Sudah Dibayar</span>
              <span class="summary-val" style="color:#059669;">Rp {{ number_format($totalPaid, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row" style="border-top:2px solid #e5e7eb; padding-top:10px; margin-top:4px;">
              <span class="summary-label" style="font-weight:700;">Sisa Pembayaran</span>
              <span class="summary-val highlight" id="sisa-tagihan-val">
                Rp {{ number_format($sisaTagihan, 0, ',', '.') }}
              </span>
            </div>

            @if($order->status === \App\Models\Order::STATUS_CANCELLED)
              <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:12px; padding:18px; text-align:center; margin-top:18px;">
                <i class="bi bi-x-octagon-fill" style="font-size:36px; color:#dc2626; display:block; margin-bottom:6px;"></i>
                <strong style="color:#991b1b; font-size:15px; display:block;">Pesanan Telah Dibatalkan</strong>
                <span style="font-size:12px; color:#b91c1c;">Pesanan ini telah dibatalkan. Tagihan pembayaran tidak berlaku lagi dan stok produk telah dikembalikan.</span>
              </div>
              <a href="{{ route('customer.dashboard') }}" class="btn-pay-midtrans" style="background:#4b5563; text-decoration:none; margin-top:14px;">
                <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
              </a>
            @elseif($isLunas)
              <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; padding:16px; text-align:center; margin-top:18px;">
                <i class="bi bi-patch-check-fill" style="font-size:36px; color:#16a34a; display:block; margin-bottom:6px;"></i>
                <strong style="color:#166534; font-size:15px; display:block;">Pesanan Telah Lunas</strong>
                <span style="font-size:12px; color:#15803d;">Terima kasih atas pembayaran Anda! Pesanan Anda sedang diproses oleh tim kami.</span>
              </div>
              <a href="{{ route('customer.dashboard') }}" class="btn-pay-midtrans" style="background:#16a34a; text-decoration:none; margin-top:14px;">
                <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
              </a>
            @else
              @php
                $hasShippingAddress = $order->shipping_province && $order->shipping_detail;
              @endphp

              @if(!$hasShippingAddress)
                <div id="address-warning" style="background:#fef3c7; border:1px solid #fcd34d; border-radius:12px; padding:14px; text-align:center; margin-top:14px;">
                  <i class="bi bi-exclamation-triangle-fill" style="font-size:20px; color:#d97706; display:block; margin-bottom:4px;"></i>
                  <strong style="color:#92400e; font-size:13px;">Isi alamat pengiriman terlebih dahulu</strong>
                  <p style="font-size:12px; color:#92400e; margin:4px 0 0;">Tombol bayar akan aktif setelah alamat pengiriman disimpan.</p>
                </div>
              @endif

              <button type="button" id="btn-snap-trigger" class="btn-pay-midtrans" {{ !$hasShippingAddress ? 'disabled' : '' }}>
                <i class="bi bi-wallet2"></i> Bayar Sekarang via Midtrans
              </button>

              @if(!empty($order->midtrans_order_id) || !empty($order->snap_token))
              <button type="button" id="btn-sync-status" onclick="syncPaymentStatus()" class="btn-pay-midtrans" style="background:#4b5563; margin-top:8px;">
                <i class="bi bi-arrow-repeat"></i> Cek / Sinkronkan Status Pembayaran
              </button>
              @endif

              <div id="mt-alert-box" class="alert-mt"></div>

              <div class="notice-safe-pay">
                <i class="bi bi-lock-fill"></i> Pembayaran instan & terverifikasi otomatis secara real-time via Payment Gateway Midtrans.
              </div>

              <!-- Back & Cancel Order Options -->
              <a href="{{ route('customer.dashboard') }}" class="btn-cancel-order" style="text-decoration:none; background:#f8fafc; color:#334155; border-color:#cbd5e1;">
                <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
              </a>
              <form action="{{ route('customer.order.cancel', $order->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?');">
                @csrf
                <button type="submit" class="btn-cancel-order">
                  <i class="bi bi-x-circle"></i> Batalkan Pesanan
                </button>
              </form>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

@if(!$isLunas && \App\Services\MidtransService::isConfigured())
  <script src="{{ \App\Services\MidtransService::getSnapUrl() }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
@endif

<script>
  // ─── Emsifa API for Indonesian Regions (Local Proxy & Fallback) ───
  const EMSIFA_BASE = "{{ url('api/wilayah') }}";
  const EMSIFA_FALLBACK = 'https://emsifa.github.io/api-wilayah-indonesia/api';

  const shipProvince = document.getElementById('ship-province');
  const shipRegency  = document.getElementById('ship-regency');
  const shipDistrict = document.getElementById('ship-district');
  const shipVillage  = document.getElementById('ship-village');
  const shipDetail   = document.getElementById('ship-detail');
  const btnSaveAddr  = document.getElementById('btn-save-address');
  const shipAlert    = document.getElementById('ship-alert');

  // ─── Wilayah pengiriman yang dinonaktifkan admin ───
  const BLOCKED_SHIPPING = @json($blockedShipping);

  function normWilayah(value) {
    return String(value || '').trim().toUpperCase();
  }

  function isProvinceBlocked(id, name) {
    return (id && BLOCKED_SHIPPING.province_ids.map(String).includes(String(id)))
        || (normWilayah(name) && BLOCKED_SHIPPING.province_names.includes(normWilayah(name)));
  }

  function isRegencyBlocked(id, name) {
    return (id && BLOCKED_SHIPPING.regency_ids.map(String).includes(String(id)))
        || (normWilayah(name) && BLOCKED_SHIPPING.regency_names.includes(normWilayah(name)));
  }

  function showShipAlert(msg, type = 'error') {
    if (!shipAlert) return;
    shipAlert.style.display = 'block';
    shipAlert.style.background = type === 'success' ? '#d1fae5' : type === 'warning' ? '#fef3c7' : '#fee2e2';
    shipAlert.style.color = type === 'success' ? '#065f46' : type === 'warning' ? '#92400e' : '#991b1b';
    shipAlert.style.border = '1px solid ' + (type === 'success' ? '#86efac' : type === 'warning' ? '#fcd34d' : '#fca5a5');
    shipAlert.innerHTML = msg;
  }

  function checkAddressComplete() {
    if (!btnSaveAddr) return;
    const hasProv = shipProvince && shipProvince.value;
    const hasReg  = shipRegency && shipRegency.value;
    const hasDist = shipDistrict && shipDistrict.value;
    const hasVil  = shipVillage && shipVillage.value;
    const hasDet  = shipDetail && shipDetail.value.trim().length >= 5;
    btnSaveAddr.disabled = !(hasProv && hasReg && hasDist && hasVil && hasDet);
  }

  function titleCase(str) {
    if (!str) return '';
    return str.toLowerCase().replace(/\b\w/g, l => l.toUpperCase());
  }

  async function fetchEmsifa(endpoint, fallbackFile) {
    // 1. Try local proxy first (Cached in Laravel & same-origin)
    try {
      const res = await fetch(EMSIFA_BASE + endpoint, {
        headers: { 'Accept': 'application/json' }
      });
      if (res.ok) {
        const data = await res.json();
        if (Array.isArray(data) && data.length > 0) return data;
      }
    } catch (e) {
      console.warn('Local proxy fetch failed, trying direct fallback:', e);
    }

    // 2. Direct fallback to static GitHub Pages
    if (fallbackFile) {
      try {
        const fbRes = await fetch(EMSIFA_FALLBACK + fallbackFile);
        if (fbRes.ok) return await fbRes.json();
      } catch (err) {
        console.error('Fallback fetch error:', err);
      }
    }
    return [];
  }

  function populateSelect(selectEl, data, placeholder) {
    selectEl.innerHTML = '<option value="">' + placeholder + '</option>';
    if (Array.isArray(data)) {
      data.forEach(item => {
        const opt = document.createElement('option');
        opt.value = item.id;
        opt.textContent = titleCase(item.name || '');
        opt.dataset.name = titleCase(item.name || '');
        selectEl.appendChild(opt);
      });
    }
    selectEl.disabled = false;
  }

  async function loadProvinces() {
    if (shipProvince) {
      shipProvince.innerHTML = '<option value="">Memuat data provinsi...</option>';
      shipProvince.disabled = true;
    }
    const data = await fetchEmsifa('/provinces', '/provinces.json');
    if (shipProvince) {
      const allowed = (data || []).filter(p => !isProvinceBlocked(p.id, p.name));
      populateSelect(shipProvince, allowed, '-- Pilih Provinsi --');
    }
  }

  async function loadRegencies(provinceId) {
    if (shipRegency) {
      shipRegency.innerHTML = '<option value="">Memuat data kabupaten/kota...</option>';
      shipRegency.disabled = true;
    }
    if (shipDistrict) { shipDistrict.innerHTML = '<option value="">-- Pilih Kecamatan --</option>'; shipDistrict.disabled = true; }
    if (shipVillage) { shipVillage.innerHTML = '<option value="">-- Pilih Kelurahan --</option>'; shipVillage.disabled = true; }
    
    if (shipProvince) {
      const sel = shipProvince.options[shipProvince.selectedIndex];
      document.getElementById('ship-province-name').value = sel ? sel.dataset.name || '' : '';

      // Provinsi dinonaktifkan: hentikan di sini (tidak ada kabupaten yang bisa dipilih).
      if (shipProvince.value && isProvinceBlocked(shipProvince.value, document.getElementById('ship-province-name').value)) {
        if (shipRegency) {
          shipRegency.innerHTML = '<option value="">Wilayah belum terjangkau</option>';
          shipRegency.disabled = true;
        }
        showShipAlert('<i class="bi bi-exclamation-triangle-fill"></i> Wilayah ini belum terjangkau layanan pengiriman kami.', 'error');
        checkAddressComplete();
        return;
      }
    }
    checkAddressComplete();

    if (!provinceId) {
      if (shipRegency) {
        shipRegency.innerHTML = '<option value="">-- Pilih Kabupaten/Kota --</option>';
        shipRegency.disabled = true;
      }
      return;
    }

    const data = await fetchEmsifa('/regencies/' + provinceId, '/regencies/' + provinceId + '.json');
    if (shipRegency) {
      const allowed = (data || []).filter(r => !isRegencyBlocked(r.id, r.name));
      populateSelect(shipRegency, allowed, '-- Pilih Kabupaten/Kota --');
    }
  }

  async function loadDistricts(regencyId) {
    if (shipDistrict) {
      shipDistrict.innerHTML = '<option value="">Memuat data kecamatan...</option>';
      shipDistrict.disabled = true;
    }
    if (shipVillage) { shipVillage.innerHTML = '<option value="">-- Pilih Kelurahan --</option>'; shipVillage.disabled = true; }
    
    if (shipRegency) {
      const sel = shipRegency.options[shipRegency.selectedIndex];
      document.getElementById('ship-regency-name').value = sel ? sel.dataset.name || '' : '';
    }
    checkAddressComplete();

    // ─── Cek ongkir otomatis setelah pilih kabupaten/kota ───
    const regencyName = document.getElementById('ship-regency-name').value;
    if (regencyName) {
      checkOngkir(regencyName);
    } else {
      document.getElementById('ongkir-row').style.display = 'none';
      document.getElementById('ongkir-warning-row').style.display = 'none';
    }

    if (!regencyId) {
      if (shipDistrict) {
        shipDistrict.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
        shipDistrict.disabled = true;
      }
      return;
    }

    const data = await fetchEmsifa('/districts/' + regencyId, '/districts/' + regencyId + '.json');
    if (shipDistrict) {
      populateSelect(shipDistrict, data, '-- Pilih Kecamatan --');
    }
  }

  async function loadVillages(districtId) {
    if (shipVillage) {
      shipVillage.innerHTML = '<option value="">Memuat data kelurahan/desa...</option>';
      shipVillage.disabled = true;
    }
    
    if (shipDistrict) {
      const sel = shipDistrict.options[shipDistrict.selectedIndex];
      document.getElementById('ship-district-name').value = sel ? sel.dataset.name || '' : '';
    }
    checkAddressComplete();

    if (!districtId) {
      if (shipVillage) {
        shipVillage.innerHTML = '<option value="">-- Pilih Kelurahan --</option>';
        shipVillage.disabled = true;
      }
      return;
    }

    const data = await fetchEmsifa('/villages/' + districtId, '/villages/' + districtId + '.json');
    if (shipVillage) {
      populateSelect(shipVillage, data, '-- Pilih Kelurahan / Desa --');
    }
  }

  // Track village name selection
  if (shipVillage) {
    shipVillage.addEventListener('change', function() {
      const sel = this.options[this.selectedIndex];
      document.getElementById('ship-village-name').value = sel ? sel.dataset.name || '' : '';
      checkAddressComplete();
    });
  }

  // Track detail textarea input
  if (shipDetail) {
    shipDetail.addEventListener('input', checkAddressComplete);
  }

  function initShippingForm() {
    const formWrapper = document.getElementById('shipping-form-wrapper');
    if (formWrapper && formWrapper.style.display !== 'none') {
      loadProvinces();
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initShippingForm);
  } else {
    initShippingForm();
  }

  async function saveShippingAddress() {
    if (!btnSaveAddr) return;
    btnSaveAddr.disabled = true;
    btnSaveAddr.innerHTML = '<i class="bi bi-hourglass-split"></i> Menyimpan...';

    const payload = {
      shipping_province: document.getElementById('ship-province-name').value,
      shipping_regency:  document.getElementById('ship-regency-name').value,
      shipping_district: document.getElementById('ship-district-name').value,
      shipping_village:  document.getElementById('ship-village-name').value,
      shipping_detail:   shipDetail ? shipDetail.value.trim() : '',
      shipping_province_id: shipProvince ? shipProvince.value : '',
      shipping_regency_id:  shipRegency ? shipRegency.value : '',
    };

    try {
      const res = await fetch("{{ route('customer.order.shipping.save', $order->id) }}", {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(payload)
      });
      const data = await res.json();

      if (!res.ok || data.status === 'error') {
        throw new Error(data.message || 'Gagal menyimpan alamat.');
      }

      showShipAlert('<i class="bi bi-check-circle-fill"></i> ' + data.message, 'success');

      if (data.snap_token) {
        currentSnapToken = data.snap_token;
      }

      // Enable pay button
      const payBtn = document.getElementById('btn-snap-trigger');
      if (payBtn) {
        payBtn.disabled = false;
      }
      // Hide address warning
      const addrWarn = document.getElementById('address-warning');
      if (addrWarn) addrWarn.style.display = 'none';

      // After a moment, reload to show saved state
      setTimeout(() => window.location.reload(), 1200);

    } catch (e) {
      showShipAlert('<i class="bi bi-exclamation-triangle"></i> ' + e.message, 'error');
      btnSaveAddr.disabled = false;
      btnSaveAddr.innerHTML = '<i class="bi bi-check2-circle"></i> Simpan Alamat Pengiriman';
    }
  }

  function toggleEditAddress() {
    const display = document.getElementById('shipping-display');
    const form = document.getElementById('shipping-form-wrapper');
    if (display) display.style.display = 'none';
    if (form) {
      form.style.display = 'block';
      loadProvinces();
    }
  }

  // ─── Midtrans Payment Logic ───
  const payBtn = document.getElementById('btn-snap-trigger');
  const alertBox = document.getElementById('mt-alert-box');
  let currentSnapToken = @json($snapToken);

  function showAlert(message, type = 'error') {
    if (!alertBox) return;
    alertBox.style.display = 'block';
    alertBox.className = 'alert-mt alert-mt-' + type;
    alertBox.innerHTML = message;
  }

  function handleSnapSuccess(result) {
    showAlert('<i class="bi bi-hourglass-split"></i> Memverifikasi pembayaran Anda...', 'warning');
    if (payBtn) payBtn.disabled = true;

    // Server akan memverifikasi langsung ke API Midtrans (payload browser tidak dipercaya).
    fetch("{{ route('customer.order.midtrans.success', $order->id) }}", {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
      },
      body: JSON.stringify({ result: result })
    })
    .then(async res => {
      const data = await res.json().catch(() => null);
      if (!res.ok && res.status !== 202) {
        throw new Error((data && data.message) ? data.message : 'Gagal memverifikasi pembayaran.');
      }
      return data;
    })
    .then(data => {
      if (data && data.is_lunas) {
        showAlert('<i class="bi bi-check-circle-fill"></i> Pembayaran terverifikasi LUNAS! Mengalihkan...', 'success');
        setTimeout(() => window.location.reload(), 1200);
        return;
      }

      showAlert('<i class="bi bi-hourglass-split"></i> ' + ((data && data.message) || 'Pembayaran belum terkonfirmasi. Kami akan memeriksa ulang.'), 'warning');
      if (payBtn) payBtn.disabled = false;
      syncPaymentStatus(true);
    })
    .catch(err => {
      console.error('Success callback error:', err);
      showAlert('<i class="bi bi-exclamation-triangle"></i> ' + err.message + ' Status akan dicek ulang.', 'warning');
      if (payBtn) payBtn.disabled = false;
      // Webhook tetap menjadi sumber utama; coba sinkronkan ulang.
      syncPaymentStatus(true);
    });
  }

  function syncPaymentStatus(silent = false) {
    const syncBtn = document.getElementById('btn-sync-status');
    if (syncBtn && !silent) {
      syncBtn.disabled = true;
      syncBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Memeriksa status...';
    }

    if (!silent) {
      showAlert('<i class="bi bi-hourglass-split"></i> Menghubungi Midtrans untuk memeriksa status pembayaran...', 'warning');
    }

    fetch("{{ route('customer.order.midtrans.sync', $order->id) }}", {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
      }
    })
    .then(res => res.json())
    .then(data => {
      if (syncBtn && !silent) {
        syncBtn.disabled = false;
        syncBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Cek / Sinkronkan Status Pembayaran';
      }

      if (data.is_lunas) {
        showAlert('<i class="bi bi-check-circle-fill"></i> Pembayaran Terverifikasi LUNAS! Memperbarui halaman...', 'success');
        setTimeout(() => window.location.reload(), 1500);
      } else {
        if (!silent) {
          showAlert('<i class="bi bi-info-circle"></i> ' + (data.message || 'Pembayaran belum terdeteksi. Silakan selesaikan pembayaran terlebih dahulu.'), 'warning');
        }
      }
    })
    .catch(err => {
      if (syncBtn && !silent) {
        syncBtn.disabled = false;
        syncBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Cek / Sinkronkan Status Pembayaran';
      }
      if (!silent) {
        showAlert('<i class="bi bi-exclamation-triangle"></i> Gagal mengecek status: ' + err.message, 'error');
      }
    });
  }

  function launchSnap(token) {
    if (!window.snap || typeof window.snap.pay !== 'function') {
      showAlert('<i class="bi bi-exclamation-circle"></i> Library Midtrans Snap belum siap. Silakan refresh halaman.', 'error');
      if (payBtn) payBtn.disabled = false;
      return;
    }

    window.snap.pay(token, {
      onSuccess: function (result) {
        handleSnapSuccess(result);
      },
      onPending: function (result) {
        let extraInfo = '';
        if (result && result.va_numbers && result.va_numbers.length > 0) {
          extraInfo = '<br><strong style="font-size:14px; color:#1e3a8a;">Nomor ' + (result.va_numbers[0].bank || 'Bank').toUpperCase() + ' VA: ' + result.va_numbers[0].va_number + '</strong>';
        } else if (result && result.bill_key) {
          extraInfo = '<br><strong style="font-size:14px; color:#1e3a8a;">Biller Code: ' + result.biller_code + ' | Bill Key: ' + result.bill_key + '</strong>';
        }

        @if(!config('services.midtrans.is_production'))
        extraInfo += '<br><span style="font-size:12px;">Untuk Sandbox test, bayar nomor di atas via: <a href="https://simulator.sandbox.midtrans.com/" target="_blank" style="color:#2563eb; font-weight:bold; text-decoration:underline;">Midtrans Simulator</a></span>';
        @endif

        showAlert('<i class="bi bi-clock-history"></i> Instruksi pembayaran dibuat.' + extraInfo + '<br>Setelah Anda membayar, klik tombol <strong>Cek / Sinkronkan Status</strong>.', 'warning');
        if (payBtn) payBtn.disabled = false;

        // Auto-check setelah 4 detik
        setTimeout(() => syncPaymentStatus(true), 4000);
      },
      onError: function (result) {
        showAlert('<i class="bi bi-x-circle"></i> Pembayaran gagal atau dibatalkan.', 'error');
        if (payBtn) payBtn.disabled = false;
      },
      onClose: function () {
        // Customer closed modal without paying
        if (payBtn) payBtn.disabled = false;
        // Check in case payment went through just before closing
        syncPaymentStatus(true);
      }
    });
  }

  if (payBtn) {
    payBtn.addEventListener('click', function () {
      payBtn.disabled = true;
      payBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Menyiapkan Midtrans...';

      if (currentSnapToken) {
        payBtn.innerHTML = '<i class="bi bi-wallet2"></i> Bayar Sekarang via Midtrans';
        launchSnap(currentSnapToken);
        return;
      }

      // Fetch snap token if not yet loaded
      fetch("{{ route('customer.order.snap.token', $order->id) }}", {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      .then(async res => {
        const data = await res.json().catch(() => null);
        if (!res.ok || !data || data.status === 'error') {
          throw new Error((data && data.message) ? data.message : 'Gagal memuat token pembayaran Midtrans.');
        }
        return data;
      })
      .then(data => {
        currentSnapToken = data.snap_token;
        payBtn.innerHTML = '<i class="bi bi-wallet2"></i> Bayar Sekarang via Midtrans';
        launchSnap(currentSnapToken);
      })
      .catch(err => {
        payBtn.disabled = false;
        payBtn.innerHTML = '<i class="bi bi-wallet2"></i> Bayar Sekarang via Midtrans';
        showAlert('<i class="bi bi-exclamation-triangle"></i> ' + err.message, 'error');
      });
    });
  }

  // ─── Cek Ongkir Seluruh Indonesia ───
  async function checkOngkir(regencyName) {
    const ongkirRow    = document.getElementById('ongkir-row');
    const ongkirWarRow = document.getElementById('ongkir-warning-row');
    const ongkirVal    = document.getElementById('ongkir-val');
    const ongkirArea   = document.getElementById('ongkir-area');
    if (!ongkirRow) return;

    try {
      const res  = await fetch(`{{ url('api/wilayah/shipping-rate') }}?regency=` + encodeURIComponent(regencyName)
        + '&province_id=' + encodeURIComponent(shipProvince ? shipProvince.value : '')
        + '&province=' + encodeURIComponent(document.getElementById('ship-province-name').value || ''));
      const data = await res.json();

      if (data.available) {
        if (ongkirVal)  ongkirVal.textContent  = data.biaya_formatted;
        if (ongkirArea) ongkirArea.textContent  = '(' + data.area_name + ')';
        ongkirRow.style.display    = '';
        if (ongkirWarRow) ongkirWarRow.style.display = 'none';
      } else {
        ongkirRow.style.display = 'none';
        if (ongkirWarRow) ongkirWarRow.style.display = '';
        showAlert('<i class="bi bi-exclamation-triangle-fill"></i> ' + (data.message || 'Gagal menghitung ongkos kirim.'), 'error');
      }
    } catch (e) {
      console.warn('Gagal cek ongkir:', e.message);
    }
  }

  // ─── Arahkan tombol Kembali browser ke Dashboard Pelanggan ───
  (function setupBackToDashboardRedirect() {
    if (window.history && window.history.pushState) {
      window.history.pushState({ page: 'midtrans-payment' }, '', window.location.href);
      window.addEventListener('popstate', function () {
        window.location.href = "{{ route('customer.dashboard') }}";
      });
    }
  })();
</script>
@endsection
