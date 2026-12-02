@extends('layouts.guest')

@section('title', 'Keranjang Belanja - Kafa Advertising')

@section('styles')
<style>
  .customer-navbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 6%;
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(14px);
    border-bottom: 1px solid var(--border-color);
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
  }
  .nav-brand {
    display: flex; align-items: center; gap: 12px;
    font-size: 19px; font-weight: 800; color: var(--primary);
    text-decoration: none;
  }
  .brand-icon {
    width: 38px; height: 38px; background: var(--primary);
    border-radius: 10px; display: flex; align-items: center;
    justify-content: center; font-size: 18px; color: #fff;
    box-shadow: 0 4px 12px rgba(0, 100, 224, 0.25);
  }

  .cart-container { max-width: 900px; margin: 2rem auto; padding: 0 20px; }
  .cart-title { font-size: 1.6rem; font-weight: 700; margin-bottom: 1.5rem; color: #1e293b; }
  
  .cart-item {
    display: flex; align-items: center; gap: 16px;
    padding: 16px; background: #fff; border-radius: 12px;
    border: 1px solid #e2e8f0; margin-bottom: 12px;
    transition: box-shadow 0.2s;
  }
  .cart-item:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
  
  .cart-item-img {
    width: 80px; height: 80px; border-radius: 10px;
    object-fit: cover; background: #f1f5f9; flex-shrink: 0;
  }
  .cart-item-img-placeholder {
    width: 80px; height: 80px; border-radius: 10px;
    background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%);
    display: flex; align-items: center; justify-content: center;
    font-size: 28px; flex-shrink: 0;
  }
  
  .cart-item-info { flex: 1; min-width: 0; }
  .cart-item-name { font-weight: 600; font-size: 1rem; color: #1e293b; margin-bottom: 4px; }
  .cart-item-price { color: #0064E0; font-weight: 700; font-size: 0.95rem; }
  
  .cart-item-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
  .qty-input {
    width: 60px; text-align: center; padding: 6px 8px;
    border: 1px solid #e2e8f0; border-radius: 8px;
    font-size: 0.9rem; font-weight: 600;
  }
  .qty-input:focus { outline: none; border-color: #0064E0; box-shadow: 0 0 0 3px rgba(0,100,224,0.1); }

  .btn-remove {
    background: #fee2e2; color: #dc2626; border: none;
    padding: 8px 12px; border-radius: 8px; cursor: pointer;
    font-size: 0.85rem; font-weight: 600; transition: all 0.2s;
  }
  .btn-remove:hover { background: #fecaca; }
  
  .cart-summary {
    background: #fff; border-radius: 14px; border: 1px solid #e2e8f0;
    padding: 24px; margin-top: 24px;
  }
  .cart-total {
    display: flex; justify-content: space-between; align-items: center;
    font-size: 1.2rem; font-weight: 700; color: #1e293b;
    padding-bottom: 16px; border-bottom: 2px solid #f1f5f9; margin-bottom: 16px;
  }
  .cart-total-value { color: #0064E0; font-size: 1.4rem; }

  .btn-checkout {
    display: block; width: 100%; padding: 14px;
    background: linear-gradient(135deg, #0064E0 0%, #0052b8 100%);
    color: #fff; border: none; border-radius: 12px;
    font-size: 1rem; font-weight: 700; cursor: pointer;
    transition: all 0.3s; text-align: center;
  }
  .btn-checkout:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(0,100,224,0.35); }
  .btn-checkout:disabled { background: #94a3b8; cursor: not-allowed; transform: none; box-shadow: none; }
  
  .btn-back {
    display: inline-flex; align-items: center; gap: 6px;
    color: #64748b; text-decoration: none; font-weight: 600;
    font-size: 0.9rem; margin-bottom: 1rem; transition: color 0.2s;
  }
  .btn-back:hover { color: #0064E0; }
  
  .empty-cart {
    text-align: center; padding: 60px 20px;
    color: #94a3b8;
  }
  .empty-cart i { font-size: 48px; margin-bottom: 16px; display: block; }
  .empty-cart p { font-size: 1.1rem; margin-bottom: 20px; }
  .btn-shop {
    display: inline-block; padding: 12px 28px;
    background: var(--primary); color: #fff;
    border-radius: 10px; text-decoration: none;
    font-weight: 600; transition: all 0.3s;
  }
  .btn-shop:hover { transform: translateY(-2px); box-shadow: 0 4px 16px rgba(0,100,224,0.3); color: #fff; }
  
  .checkout-form { margin-top: 16px; }
  .checkout-form label { display: block; font-weight: 600; margin-bottom: 6px; color: #475569; font-size: 0.9rem; }
  .checkout-form textarea {
    width: 100%; padding: 10px 14px; border: 1px solid #e2e8f0;
    border-radius: 10px; font-size: 0.9rem; resize: vertical; min-height: 70px;
    margin-bottom: 16px;
  }
  .checkout-form textarea:focus { outline: none; border-color: #0064E0; box-shadow: 0 0 0 3px rgba(0,100,224,0.1); }
</style>
@endsection

@section('content')
<!-- Navbar -->
<nav class="customer-navbar">
  <a href="{{ route('customer.dashboard') }}" class="nav-brand">
    <div class="brand-icon">K</div>
    Kafa Advertising
  </a>
  <a href="{{ route('customer.dashboard') }}" class="btn-back">
    <i class="bi bi-arrow-left"></i> Kembali
  </a>
</nav>

<div class="cart-container">
  <h1 class="cart-title">🛒 Keranjang Belanja</h1>
  
  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius:10px;">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif
  
  @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius:10px;">
      {{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  @if($cart->items->count() > 0)
    @foreach($cart->items as $item)
      <div class="cart-item">
        @if($item->product && $item->product->foto_url)
          <img src="{{ $item->product->foto_url }}" alt="{{ $item->product->nama }}" class="cart-item-img">
        @else
          <div class="cart-item-img-placeholder">📦</div>
        @endif
        
        <div class="cart-item-info">
          <div class="cart-item-name">{{ $item->product->nama ?? 'Produk dihapus' }}</div>
          <div class="cart-item-price">
            Rp {{ number_format($item->unit_price, 0, ',', '.') }} × {{ $item->quantity }}
            = <strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong>
          </div>
          @if($item->product && $item->product->stock < $item->quantity)
            <small style="color: #dc2626;">⚠️ Stok tersisa: {{ $item->product->stock }}</small>
          @endif
        </div>
        
        <div class="cart-item-actions">
          <form action="{{ route('cart.update', $item->id) }}" method="POST" style="display:inline;">
            @csrf @method('PUT')
            <input type="number" name="quantity" value="{{ $item->quantity }}" min="0" max="{{ $item->product->stock ?? 999 }}" class="qty-input" onchange="this.form.submit()">
          </form>
          
          <form action="{{ route('cart.remove', $item->id) }}" method="POST" style="display:inline;">
            @csrf @method('DELETE')
            <button type="submit" class="btn-remove" title="Hapus">🗑️</button>
          </form>
        </div>
      </div>
    @endforeach

    @php
      $hasEcommerceItems = $cart->items->every(fn($i) => $i->product && $i->product->isEcommerce());
    @endphp
    <div class="cart-summary">
      <div class="cart-total">
        <span>Subtotal Produk ({{ number_format($cartWeightGram ?? 1000, 0, ',', '.') }} gram)</span>
        <span class="cart-total-value">Rp {{ number_format($cart->total, 0, ',', '.') }}</span>
      </div>

      <form action="{{ route('cart.checkout') }}" method="POST" class="checkout-form" id="cart-checkout-form">
        @csrf

        @if($hasEcommerceItems)
          <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:12px; padding:16px; margin-bottom:16px;">
            <div style="font-weight:700; color:#1e293b; font-size:0.95rem; margin-bottom:10px;">
              🚚 Tujuan &amp; Ongkos Kirim Nasional (Opsional di Keranjang)
            </div>
            <p style="font-size:0.82rem; color:#64748b; margin-bottom:12px;">
              Anda dapat langsung memilih tujuan &amp; kurir sekarang agar ongkir terkunci saat checkout, atau melengkapinya di halaman pembayaran.
            </p>

            <div style="position:relative; margin-bottom:12px;">
              <label for="cart-dest-search">Cari Kecamatan / Kota Tujuan (min. 4 huruf)</label>
              <input type="text" id="cart-dest-search" placeholder="cth. Demak, Semarang Tengah, Kebayoran..." autocomplete="off"
                     style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:10px; font-size:0.9rem;">
              <div id="cart-dest-results" style="display:none; position:absolute; top:100%; left:0; right:0; z-index:40; background:#fff; border:1px solid #cbd5e1; border-radius:10px; box-shadow:0 10px 25px rgba(15,23,42,0.12); max-height:220px; overflow-y:auto; margin-top:4px;"></div>
            </div>

            <input type="hidden" name="destination_id" id="cart-dest-id" value="{{ old('destination_id') }}">
            <input type="hidden" name="quote_id" id="cart-quote-id" value="{{ old('quote_id') }}">
            <input type="hidden" name="courier" id="cart-courier" value="{{ old('courier') }}">
            <input type="hidden" name="service" id="cart-service" value="{{ old('service') }}">

            <div id="cart-courier-box" style="display:none; margin-bottom:12px;">
              <label>Pilih Layanan Kurir</label>
              <div id="cart-courier-list" style="display:grid; gap:8px;"></div>
            </div>

            <div id="cart-shipping-detail-box" style="display:none;">
              <label for="shipping_detail">Detail Alamat (Jalan / RT / RW / Patokan) *</label>
              <textarea name="shipping_detail" id="shipping_detail" placeholder="Jl. Contoh No. 12, RT 01/RW 02...">{{ old('shipping_detail') }}</textarea>
            </div>
          </div>

          <div id="cart-ongkir-summary" style="display:none; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px dashed #e2e8f0; margin-bottom:10px; font-size:0.95rem;">
            <span>Ongkos Kirim (<span id="cart-ongkir-courier-label">-</span>)</span>
            <strong id="cart-ongkir-val" style="color:#4f46e5;">Rp 0</strong>
          </div>
          <div id="cart-grand-summary" style="display:none; justify-content:space-between; align-items:center; padding-bottom:14px; font-size:1.15rem; font-weight:800; color:#0f172a;">
            <span>Total Tagihan (termasuk Ongkir)</span>
            <span id="cart-grand-val" style="color:#0064E0;">Rp {{ number_format($cart->total, 0, ',', '.') }}</span>
          </div>
        @else
          <label for="alamat">📍 Alamat Pengiriman (Opsional)</label>
          <textarea name="alamat" id="alamat" placeholder="Masukkan alamat pengiriman...">{{ old('alamat') }}</textarea>
        @endif

        <label for="keterangan">📝 Catatan Pesanan (Opsional)</label>
        <textarea name="keterangan" id="keterangan" placeholder="Catatan tambahan untuk pesanan Anda..." style="min-height:50px;">{{ old('keterangan') }}</textarea>

        <button type="submit" class="btn-checkout" id="checkoutBtn">
          🛍️ Checkout — <span id="checkout-btn-total">Rp {{ number_format($cart->total, 0, ',', '.') }}</span>
        </button>
      </form>
    </div>
  @else
    <div class="empty-cart">
      <i class="bi bi-cart-x"></i>
      <p>Keranjang belanja Anda masih kosong</p>
      <a href="{{ route('katalog') }}" class="btn-shop">🛍️ Mulai Belanja</a>
    </div>
  @endif
</div>
@endsection

@section('scripts')
@if($cart->items->count() > 0 && $cart->items->every(fn($i) => $i->product && $i->product->isEcommerce()))
<script>
document.addEventListener('DOMContentLoaded', function () {
  const DEST_URL = "{{ route('customer.shipping.destinations') }}";
  const QUOTE_URL = "{{ route('cart.shipping_quote') }}";
  const CART_BASE_TOTAL = {{ (int) $cart->total }};

  const searchInp = document.getElementById('cart-dest-search');
  const resultsBox = document.getElementById('cart-dest-results');
  const destIdInp = document.getElementById('cart-dest-id');
  const quoteIdInp = document.getElementById('cart-quote-id');
  const courierInp = document.getElementById('cart-courier');
  const serviceInp = document.getElementById('cart-service');
  const courierBox = document.getElementById('cart-courier-box');
  const courierList = document.getElementById('cart-courier-list');
  const detailBox = document.getElementById('cart-shipping-detail-box');
  const detailInput = document.getElementById('shipping_detail');

  let timer = null;
  let abortCtrl = null;

  function formatIdr(n) {
    return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
  }

  if (searchInp) {
    searchInp.addEventListener('input', function () {
      const q = this.value.trim();
      clearTimeout(timer);
      if (q.length < 4) {
        if (resultsBox) resultsBox.style.display = 'none';
        return;
      }
      timer = setTimeout(async () => {
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();
        resultsBox.style.display = 'block';
        resultsBox.innerHTML = '<div style="padding:10px 12px; font-size:0.85rem; color:#64748b;">Mencari wilayah...</div>';
        try {
          const res = await fetch(DEST_URL + '?q=' + encodeURIComponent(q) + '&limit=10', {
            headers: { 'Accept': 'application/json' },
            signal: abortCtrl.signal
          });
          const json = await res.json();
          const items = Array.isArray(json.data) ? json.data : [];
          if (!res.ok || items.length === 0) {
            resultsBox.innerHTML = '<div style="padding:10px 12px; font-size:0.85rem; color:#64748b;">' + (json.message || 'Wilayah tidak ditemukan.') + '</div>';
            return;
          }
          resultsBox.innerHTML = '';
          items.forEach(item => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.style.cssText = 'display:block; width:100%; text-align:left; padding:9px 12px; border:none; border-bottom:1px solid #f1f5f9; background:#fff; cursor:pointer; font-size:0.85rem;';
            btn.innerHTML = '<strong>' + (item.subdistrict_name || item.district_name || item.city_name) + '</strong> — ' + item.city_name + ', ' + item.province_name;
            btn.addEventListener('click', () => chooseCartDest(item));
            resultsBox.appendChild(btn);
          });
        } catch (e) {
          if (e.name !== 'AbortError') {
            resultsBox.innerHTML = '<div style="padding:10px 12px; font-size:0.85rem; color:#dc2626;">' + e.message + '</div>';
          }
        }
      }, 600);
    });
  }

  async function chooseCartDest(item) {
    resultsBox.style.display = 'none';
    searchInp.value = item.label;
    destIdInp.value = item.rajaongkir_id;
    quoteIdInp.value = '';
    courierInp.value = '';
    serviceInp.value = '';
    detailBox.style.display = 'block';
    if (detailInput) detailInput.required = true;

    courierBox.style.display = 'block';
    courierList.innerHTML = '<div style="padding:10px; font-size:0.85rem; color:#64748b;">Menghitung ongkir...</div>';

    try {
      const res = await fetch(QUOTE_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ destination_id: item.rajaongkir_id })
      });
      const data = await res.json();
      if (!res.ok || data.status === 'error') {
        throw new Error(data.message || 'Tarif sementara tidak tersedia.');
      }

      quoteIdInp.value = data.quote_id;
      courierList.innerHTML = '';
      (data.options || []).forEach((opt, i) => {
        const lbl = document.createElement('label');
        lbl.style.cssText = 'display:flex; justify-content:space-between; align-items:center; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; background:#fff; cursor:pointer; margin:0; font-size:0.85rem;';
        lbl.innerHTML = '<span><input type="radio" name="cart_ship_opt" value="' + i + '" style="margin-right:8px;"><strong>' + opt.code.toUpperCase() + ' ' + opt.service + '</strong> (' + (opt.etd || '-') + ')</span><strong style="color:#4f46e5;">' + (opt.cost_formatted || formatIdr(opt.cost)) + '</strong>';
        lbl.querySelector('input').addEventListener('change', () => {
          courierInp.value = opt.code;
          serviceInp.value = opt.service;
          document.getElementById('cart-ongkir-summary').style.display = 'flex';
          document.getElementById('cart-grand-summary').style.display = 'flex';
          document.getElementById('cart-ongkir-courier-label').textContent = opt.code.toUpperCase() + ' ' + opt.service;
          document.getElementById('cart-ongkir-val').textContent = formatIdr(opt.cost);
          const grand = CART_BASE_TOTAL + Number(opt.cost);
          document.getElementById('cart-grand-val').textContent = formatIdr(grand);
          document.getElementById('checkout-btn-total').textContent = formatIdr(grand);
        });
        courierList.appendChild(lbl);
      });
    } catch (e) {
      courierList.innerHTML = '<div style="padding:10px; background:#fef3c7; border-radius:8px; font-size:0.82rem; color:#92400e;">' + e.message + '</div>';
    }
  }
});
</script>
@endif
@endsection
