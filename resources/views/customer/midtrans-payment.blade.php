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
    position: sticky;
    top: 0;
    z-index: 100;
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
    grid-template-columns: 1fr 380px;
    gap: 24px;
    align-items: start;
  }

  @media(max-width: 860px) {
    .mt-grid {
      grid-template-columns: 1fr;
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
                  <div class="mt-item-thumb-box">📦</div>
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

        <!-- Shipping Address & RajaOngkir Form -->
        <div class="mt-card" id="shipping-form-card">
          <div class="mt-card-header">
            <i class="bi bi-truck" style="color:#4f46e5;"></i>
            <span>Alamat &amp; Layanan Pengiriman (Nasional)</span>
          </div>
          <div class="mt-card-body">
            @if($hasShippingAddress)
              {{-- Address already saved & frozen - show read-only display --}}
              <div id="shipping-display">
                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; padding:16px; margin-bottom:12px;">
                  <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:8px; flex-wrap:wrap;">
                    <div style="display:flex; align-items:center; gap:8px;">
                      <i class="bi bi-check-circle-fill" style="color:#16a34a; font-size:18px;"></i>
                      <strong style="color:#166534; font-size:14px;">Alamat &amp; Ongkir Tersimpan</strong>
                    </div>
                    @if($isShippingLocked)
                      <span style="display:inline-flex; align-items:center; gap:4px; padding:3px 10px; background:#dcfce7; border:1px solid #86efac; color:#166534; border-radius:999px; font-size:11px; font-weight:700;">
                        <i class="bi bi-lock-fill"></i> Terkunci
                      </span>
                    @endif
                  </div>
                  <div style="font-size:13px; color:#1e293b; line-height:1.7;">
                    <div><strong>Provinsi:</strong> {{ $order->shipping_province }}</div>
                    <div><strong>Kabupaten/Kota:</strong> {{ $order->shipping_regency }}</div>
                    <div><strong>Kecamatan:</strong> {{ $order->shipping_district }}</div>
                    <div><strong>Kelurahan:</strong> {{ $order->shipping_village }}</div>
                    @if($order->shipping_postal_code)
                      <div><strong>Kode Pos:</strong> {{ $order->shipping_postal_code }}</div>
                    @endif
                    <div><strong>Alamat Detail:</strong> {{ $order->shipping_detail }}</div>
                    @if($order->shipping_courier || $order->shipping_service)
                      <div>
                        <strong>Kurir Dipilih:</strong>
                        {{ strtoupper($order->shipping_courier ?? '-') }} {{ $order->shipping_service ?? '' }}
                        @if($order->shipping_etd)
                          <span style="color:#64748b;">(Estimasi {{ $order->shipping_etd }})</span>
                        @endif
                      </div>
                    @endif
                  </div>
                </div>
                @if($isShippingLocked && !$isLunas && $order->status !== \App\Models\Order::STATUS_CANCELLED)
                  <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:10px 14px; font-size:12px; color:#1e40af; line-height:1.5;">
                    <i class="bi bi-info-circle-fill"></i>
                    Alamat tidak dapat diubah karena ongkos kirim &amp; transaksi pembayaran sudah dikunci. Jika ingin mengubah alamat, silakan batalkan pesanan lalu buat ulang.
                  </div>
                @elseif(!$isShippingLocked && !$isLunas && $order->status !== \App\Models\Order::STATUS_CANCELLED)
                  <button type="button" onclick="toggleEditAddress()" class="btn-edit-address" style="width:100%; padding:8px 14px; background:#eff6ff; border:1px solid #bfdbfe; color:#2563eb; border-radius:10px; font-size:13px; font-weight:700; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:6px; transition:all 0.2s;">
                    <i class="bi bi-pencil-square"></i> Ubah Alamat
                  </button>
                @endif
              </div>
            @endif

            @if(!$isShippingLocked)
            <div id="shipping-form-wrapper" style="{{ $hasShippingAddress ? 'display:none;' : '' }}">
              <p style="font-size:13px; color:#64748b; margin-bottom:14px; line-height:1.5;">
                <i class="bi bi-info-circle" style="margin-right:4px;"></i>
                Cari kecamatan / kota tujuan di seluruh Indonesia (min. 4 karakter), pilih layanan kurir ekspedisi, lalu isi alamat detail.
              </p>

              <div style="display:grid; gap:14px;">
                <!-- Direct Search Destinasi RajaOngkir -->
                <div class="ship-field" style="position:relative;">
                  <label class="ship-label"><i class="bi bi-search"></i> Cari Kecamatan / Kota / Kode Pos Tujuan <span class="req">*</span></label>
                  <input type="text" id="ship-dest-search" class="ship-select" placeholder="Ketik min. 4 huruf, mis: Kebayoran Baru atau Demak..." autocomplete="off">
                  <div id="ship-dest-results" style="display:none; position:absolute; top:100%; left:0; right:0; z-index:50; background:#fff; border:1.5px solid #cbd5e1; border-radius:10px; box-shadow:0 12px 28px rgba(15,23,42,0.14); max-height:240px; overflow-y:auto; margin-top:4px;"></div>
                  <input type="hidden" id="ship-dest-id" value="{{ $order->shipping_destination_id }}">
                </div>

                <!-- Ringkasan Wilayah Terpilih (Read-only) -->
                <div id="ship-dest-summary" style="display:none; background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:12px 14px; font-size:12.5px; color:#334155; line-height:1.6;">
                  <div style="font-weight:700; color:#1e293b; margin-bottom:4px;"><i class="bi bi-geo-alt-fill" style="color:#4f46e5;"></i> Wilayah Tujuan Terpilih</div>
                  <div id="ship-dest-summary-text"></div>
                </div>

                <!-- Pilihan Kurir & Layanan -->
                <div class="ship-field" id="ship-courier-wrapper" style="display:none;">
                  <label class="ship-label">
                    <i class="bi bi-truck"></i> Pilih Layanan Pengiriman ({{ number_format($orderWeightGram, 0, ',', '.') }} gram) <span class="req">*</span>
                  </label>
                  <div id="ship-courier-list" style="display:grid; gap:8px;"></div>
                  <input type="hidden" id="ship-quote-id" value="">
                  <input type="hidden" id="ship-courier-code" value="">
                  <input type="hidden" id="ship-courier-service" value="">
                </div>

                <!-- Alamat Detail -->
                <div class="ship-field">
                  <label class="ship-label"><i class="bi bi-card-text"></i> Alamat Detail / Jalan / Patokan <span class="req">*</span></label>
                  <textarea id="ship-detail" class="ship-textarea" rows="3" placeholder="Jl. Contoh No. 123, RT/RW, Blok/Gang, Patokan dekat...">{{ $order->shipping_detail }}</textarea>
                </div>
              </div>

              <button type="button" id="btn-save-address" onclick="saveShippingAddress()" class="btn-save-address" disabled>
                <i class="bi bi-lock-fill"></i> Simpan &amp; Kunci Alamat Pengiriman
              </button>

              <div id="ship-alert" style="display:none; padding:10px 14px; border-radius:10px; font-size:13px; font-weight:600; margin-top:10px;"></div>
            </div>
            @endif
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
        <div class="mt-card" style="position:sticky; top:84px;">
          <div class="mt-card-header">
            <i class="bi bi-receipt" style="color:#4f46e5;"></i>
            <span>Ringkasan Tagihan</span>
          </div>
          <div class="mt-card-body">
            <div class="summary-row">
              <span class="summary-label">Total Produk</span>
              <span class="summary-val">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
              <span class="summary-label">Berat Paket</span>
              <span class="summary-val">{{ number_format($orderWeightGram, 0, ',', '.') }} gram</span>
            </div>
            <div class="summary-row" id="ongkir-row" style="{{ $order->shipping_cost ? '' : 'display:none;' }}">
              <span class="summary-label">
                <i class="bi bi-truck" style="color:#6366f1;"></i> Ongkos Kirim
                <span id="ongkir-area" style="font-size:11px; color:#6b7280;">
                  @if($order->shipping_courier)
                    ({{ strtoupper($order->shipping_courier) }} {{ $order->shipping_service }})
                  @elseif($order->shipping_regency)
                    ({{ $order->shipping_regency }})
                  @endif
                </span>
              </span>
              <span class="summary-val" id="ongkir-val">Rp {{ number_format($order->shipping_cost ?? 0, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
              <span class="summary-label">Grand Total</span>
              <span class="summary-val" id="grand-total-val">Rp {{ number_format($orderTotal, 0, ',', '.') }}</span>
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
              @if(!$hasShippingAddress)
                <div id="address-warning" style="background:#fef3c7; border:1px solid #fcd34d; border-radius:12px; padding:14px; text-align:center; margin-top:14px;">
                  <i class="bi bi-exclamation-triangle-fill" style="font-size:20px; color:#d97706; display:block; margin-bottom:4px;"></i>
                  <strong style="color:#92400e; font-size:13px;">Lengkapi alamat &amp; pilih kurir dahulu</strong>
                  <p style="font-size:12px; color:#92400e; margin:4px 0 0;">Tombol bayar akan aktif setelah ongkos kirim dihitung dan dikunci.</p>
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

              <!-- Cancel Order Option -->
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
  // ─── RajaOngkir Direct Search & Shipping Quote Logic ───
  const DEST_SEARCH_URL = "{{ route('customer.shipping.destinations') }}";
  const QUOTE_URL       = "{{ route('customer.shipping.quote') }}";
  const ORDER_BASE_TOTAL = {{ (int) $order->total }};
  const ORDER_TOTAL_PAID = {{ (int) $totalPaid }};
  const ORDER_ID         = {{ (int) $order->id }};

  const destSearchInput = document.getElementById('ship-dest-search');
  const destResultsBox  = document.getElementById('ship-dest-results');
  const destIdInput     = document.getElementById('ship-dest-id');
  const destSummaryBox  = document.getElementById('ship-dest-summary');
  const destSummaryText = document.getElementById('ship-dest-summary-text');
  const courierWrapper  = document.getElementById('ship-courier-wrapper');
  const courierList     = document.getElementById('ship-courier-list');
  const quoteIdInput    = document.getElementById('ship-quote-id');
  const courierCodeInp  = document.getElementById('ship-courier-code');
  const courierServInp  = document.getElementById('ship-courier-service');
  const shipDetail      = document.getElementById('ship-detail');
  const btnSaveAddr     = document.getElementById('btn-save-address');
  const shipAlert       = document.getElementById('ship-alert');

  let searchTimer = null;
  let searchAbortController = null;

  function showShipAlert(msg, type = 'error') {
    if (!shipAlert) return;
    shipAlert.style.display = 'block';
    shipAlert.style.background = type === 'success' ? '#d1fae5' : type === 'warning' ? '#fef3c7' : '#fee2e2';
    shipAlert.style.color = type === 'success' ? '#065f46' : type === 'warning' ? '#92400e' : '#991b1b';
    shipAlert.style.border = '1px solid ' + (type === 'success' ? '#86efac' : type === 'warning' ? '#fcd34d' : '#fca5a5');
    shipAlert.innerHTML = msg;
  }

  function formatIdr(n) {
    return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
  }

  function checkAddressComplete() {
    if (!btnSaveAddr) return;
    const hasDest    = destIdInput && destIdInput.value.trim() !== '';
    const hasQuote   = quoteIdInput && quoteIdInput.value.trim() !== '';
    const hasCourier = courierCodeInp && courierCodeInp.value.trim() !== '';
    const hasService = courierServInp && courierServInp.value.trim() !== '';
    const hasDet     = shipDetail && shipDetail.value.trim().length >= 5;
    btnSaveAddr.disabled = !(hasDest && hasQuote && hasCourier && hasService && hasDet);
  }

  if (destSearchInput) {
    destSearchInput.addEventListener('input', function () {
      const q = this.value.trim();
      clearTimeout(searchTimer);

      if (q.length < 4) {
        if (destResultsBox) destResultsBox.style.display = 'none';
        return;
      }

      searchTimer = setTimeout(() => searchDestinations(q), 600);
    });
  }

  async function searchDestinations(q) {
    if (!destResultsBox) return;
    if (searchAbortController) searchAbortController.abort();
    searchAbortController = new AbortController();

    destResultsBox.style.display = 'block';
    destResultsBox.innerHTML = '<div style="padding:12px 14px; font-size:13px; color:#64748b;"><i class="bi bi-hourglass-split"></i> Mencari wilayah...</div>';

    try {
      const res = await fetch(DEST_SEARCH_URL + '?q=' + encodeURIComponent(q) + '&limit=10', {
        headers: { 'Accept': 'application/json' },
        signal: searchAbortController.signal
      });
      const json = await res.json();

      if (!res.ok || json.status === 'error') {
        throw new Error(json.message || 'Gagal mencari tujuan.');
      }

      const items = Array.isArray(json.data) ? json.data : [];
      if (items.length === 0) {
        destResultsBox.innerHTML = '<div style="padding:12px 14px; font-size:13px; color:#64748b;">Wilayah tidak ditemukan. Coba kata kunci kecamatan atau kota lain.</div>';
        return;
      }

      destResultsBox.innerHTML = '';
      items.forEach(item => {
        const row = document.createElement('button');
        row.type = 'button';
        row.style.cssText = 'display:block; width:100%; text-align:left; padding:10px 14px; border:none; border-bottom:1px solid #f1f5f9; background:#fff; cursor:pointer; font-size:13px; color:#1e293b;';
        row.innerHTML = '<div style="font-weight:700;">' + (item.subdistrict_name ? item.subdistrict_name + ', ' : '') + (item.district_name || '') + '</div>'
          + '<div style="font-size:11.5px; color:#64748b;">' + item.city_name + ', ' + item.province_name + (item.postal_code ? ' (' + item.postal_code + ')' : '') + '</div>';
        row.addEventListener('mouseenter', () => row.style.background = '#eff6ff');
        row.addEventListener('mouseleave', () => row.style.background = '#fff');
        row.addEventListener('click', () => selectDestination(item));
        destResultsBox.appendChild(row);
      });
    } catch (e) {
      if (e.name === 'AbortError') return;
      destResultsBox.innerHTML = '<div style="padding:12px 14px; font-size:12.5px; color:#dc2626;">' + e.message + '</div>';
    }
  }

  async function selectDestination(item) {
    if (destResultsBox) destResultsBox.style.display = 'none';
    if (destSearchInput) destSearchInput.value = item.label;
    if (destIdInput) destIdInput.value = item.rajaongkir_id;

    if (destSummaryBox && destSummaryText) {
      destSummaryBox.style.display = 'block';
      destSummaryText.innerHTML = '<div><strong>' + (item.subdistrict_name || '-') + '</strong>, Kec. ' + (item.district_name || '-') + '</div>'
        + '<div>' + item.city_name + ', ' + item.province_name + (item.postal_code ? ' — Kode Pos ' + item.postal_code : '') + '</div>';
    }

    if (quoteIdInput) quoteIdInput.value = '';
    if (courierCodeInp) courierCodeInp.value = '';
    if (courierServInp) courierServInp.value = '';
    checkAddressComplete();

    await fetchShippingQuote(item.rajaongkir_id);
  }

  async function fetchShippingQuote(destinationId) {
    if (!courierWrapper || !courierList) return;
    courierWrapper.style.display = 'block';
    courierList.innerHTML = '<div style="padding:12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; font-size:13px; color:#475569;"><i class="bi bi-hourglass-split"></i> Menghitung tarif pengiriman...</div>';

    try {
      const res = await fetch(QUOTE_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
          destination_id: destinationId,
          order_id: ORDER_ID
        })
      });
      const data = await res.json();

      if (!res.ok || data.status === 'error') {
        throw new Error(data.message || 'Tarif pengiriman sedang tidak tersedia. Silakan coba lagi atau hubungi admin.');
      }

      if (quoteIdInput) quoteIdInput.value = data.quote_id;

      const options = Array.isArray(data.options) ? data.options : [];
      if (options.length === 0) {
        courierList.innerHTML = '<div style="padding:12px; background:#fee2e2; border-radius:10px; font-size:13px; color:#991b1b;">Tidak ada layanan ekspedisi tersedia untuk rute ini.</div>';
        return;
      }

      courierList.innerHTML = '';
      options.forEach((opt, idx) => {
        const card = document.createElement('label');
        card.style.cssText = 'display:flex; justify-content:space-between; align-items:center; gap:10px; padding:11px 14px; border:1.5px solid #cbd5e1; border-radius:10px; cursor:pointer; background:#fff; transition:all 0.15s;';
        card.innerHTML = `
          <div style="display:flex; align-items:center; gap:10px;">
            <input type="radio" name="shipping_option_radio" value="${idx}" style="accent-color:#4f46e5;">
            <div>
              <div style="font-weight:700; font-size:13px; color:#1e293b;">${opt.code.toUpperCase()} — ${opt.service}</div>
              <div style="font-size:11.5px; color:#64748b;">${opt.description || opt.name} • Est. ${opt.etd || '-'}</div>
            </div>
          </div>
          <div style="font-weight:800; font-size:14px; color:#4f46e5; white-space:nowrap;">${opt.cost_formatted || formatIdr(opt.cost)}</div>
        `;

        card.querySelector('input').addEventListener('change', () => {
          document.querySelectorAll('#ship-courier-list label').forEach(el => {
            el.style.borderColor = '#cbd5e1';
            el.style.background = '#fff';
          });
          card.style.borderColor = '#4f46e5';
          card.style.background = '#eef2ff';

          if (courierCodeInp) courierCodeInp.value = opt.code;
          if (courierServInp) courierServInp.value = opt.service;

          const ongkirRow = document.getElementById('ongkir-row');
          const ongkirVal = document.getElementById('ongkir-val');
          const ongkirArea = document.getElementById('ongkir-area');
          const grandVal = document.getElementById('grand-total-val');
          const sisaVal = document.getElementById('sisa-tagihan-val');

          if (ongkirRow) ongkirRow.style.display = '';
          if (ongkirArea) ongkirArea.textContent = '(' + opt.code.toUpperCase() + ' ' + opt.service + ')';
          if (ongkirVal) ongkirVal.textContent = formatIdr(opt.cost);
          const newGrand = ORDER_BASE_TOTAL + Number(opt.cost);
          const newSisa = Math.max(0, newGrand - ORDER_TOTAL_PAID);
          if (grandVal) grandVal.textContent = formatIdr(newGrand);
          if (sisaVal) sisaVal.textContent = formatIdr(newSisa);

          checkAddressComplete();
        });

        courierList.appendChild(card);
      });
    } catch (e) {
      courierList.innerHTML = '<div style="padding:12px; background:#fef3c7; border:1px solid #fcd34d; border-radius:10px; font-size:12.5px; color:#92400e;">'
        + '<i class="bi bi-exclamation-triangle-fill"></i> ' + e.message
        + ' <br><span style="font-size:11.5px;">Anda dapat mencoba kembali beberapa saat lagi atau menghubungi admin.</span></div>';
    }
  }

  if (shipDetail) {
    shipDetail.addEventListener('input', checkAddressComplete);
  }

  async function saveShippingAddress() {
    if (!btnSaveAddr) return;
    btnSaveAddr.disabled = true;
    btnSaveAddr.innerHTML = '<i class="bi bi-hourglass-split"></i> Mengunci &amp; Menyimpan...';

    const payload = {
      destination_id:  destIdInput ? destIdInput.value : '',
      quote_id:        quoteIdInput ? quoteIdInput.value : '',
      courier:         courierCodeInp ? courierCodeInp.value : '',
      service:         courierServInp ? courierServInp.value : '',
      shipping_detail: shipDetail ? shipDetail.value.trim() : '',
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

      const payBtn = document.getElementById('btn-snap-trigger');
      if (payBtn) payBtn.disabled = false;

      const addrWarn = document.getElementById('address-warning');
      if (addrWarn) addrWarn.style.display = 'none';

      setTimeout(() => window.location.reload(), 1000);
    } catch (e) {
      showShipAlert('<i class="bi bi-exclamation-triangle"></i> ' + e.message, 'error');
      btnSaveAddr.disabled = false;
      btnSaveAddr.innerHTML = '<i class="bi bi-lock-fill"></i> Simpan &amp; Kunci Alamat Pengiriman';
    }
  }

  function toggleEditAddress() {
    const display = document.getElementById('shipping-display');
    const form = document.getElementById('shipping-form-wrapper');
    if (display) display.style.display = 'none';
    if (form) form.style.display = 'block';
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

</script>
@endsection
