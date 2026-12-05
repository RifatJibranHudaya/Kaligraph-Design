@extends('layouts.app')

@section('title', 'Order')

@section('styles')
<style>
  .status-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 24px;
    overflow-x: auto;
    padding-bottom: 6px;
  }
  .status-tab {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 12px;
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    color: var(--text-main);
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.2s;
  }
  .status-tab:hover, .status-tab.active {
    background: var(--primary);
    color: #fff;
    border-color: var(--primary);
    box-shadow: 0 4px 12px rgba(37,99,235,0.25);
  }
  .status-tab .tab-badge {
    background: rgba(0,0,0,0.08);
    color: inherit;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
  }
  .status-tab.active .tab-badge {
    background: rgba(255,255,255,0.25);
  }

  /* Submodule Tabs */
  .submodule-tabs {
    display: flex;
    gap: 8px;
    margin-bottom: 20px;
  }
  .submodule-tab {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 22px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s;
    border: 2px solid transparent;
  }
  .submodule-tab.tab-semua {
    background: var(--bg-card);
    border-color: var(--border-color);
    color: var(--text-main);
  }
  .submodule-tab.tab-semua:hover, .submodule-tab.tab-semua.active {
    background: #334155;
    color: #fff;
    border-color: #334155;
    box-shadow: 0 4px 12px rgba(51,65,85,0.25);
  }
  .submodule-tab.tab-manual {
    background: var(--bg-card);
    border-color: var(--border-color);
    color: var(--text-main);
  }
  .submodule-tab.tab-manual:hover, .submodule-tab.tab-manual.active {
    background: #059669;
    color: #fff;
    border-color: #059669;
    box-shadow: 0 4px 12px rgba(5,150,105,0.25);
  }
  .submodule-tab.tab-midtrans {
    background: var(--bg-card);
    border-color: var(--border-color);
    color: var(--text-main);
  }
  .submodule-tab.tab-midtrans:hover, .submodule-tab.tab-midtrans.active {
    background: #4f46e5;
    color: #fff;
    border-color: #4f46e5;
    box-shadow: 0 4px 12px rgba(79,70,229,0.25);
  }
  .submodule-tab .tab-badge {
    background: rgba(0,0,0,0.08);
    color: inherit;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
  }
  .submodule-tab.active .tab-badge {
    background: rgba(255,255,255,0.25);
  }
  .badge-payment-method {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.3px;
  }
  .badge-pm-manual {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
  }
  .badge-pm-midtrans {
    background: #eef2ff;
    color: #4f46e5;
    border: 1px solid #c7d2fe;
  }

  .order-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 16px;
    box-shadow: var(--shadow-sm);
    transition: transform 0.2s;
  }
  .order-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
  }

  .status-select {
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    border: 1px solid var(--border-color);
    cursor: pointer;
    background: var(--bg-main);
    color: var(--text-main);
  }
</style>
@endsection

@section('content')

<!-- Header & Add Order Button -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:16px;">
  <div>
    <h2 style="font-size:22px; font-weight:800; color:var(--text-main);"><i class="bi bi-clipboard2-check-fill" style="color:var(--primary); margin-right:6px;"></i> Tracking Pengerjaan</h2>
    <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Pantau progres pengerjaan mulai dari pesanan masuk, on progress pengerjaan, selesai, hingga cancelled.</p>
  </div>
  <button type="button" class="btn btn-primary" onclick="document.getElementById('newOrderModal').style.display='flex'">
    <i class="bi bi-plus-lg"></i> Buat Pesanan / Order Baru
  </button>
</div>

<!-- Submodule Tabs (Manual vs Midtrans) -->
<div class="submodule-tabs">
  <a href="{{ route('status_order.index', array_merge(request()->query(), ['submodule' => 'semua', 'page' => 1])) }}"
     class="submodule-tab tab-semua {{ (!request('submodule') || request('submodule') === 'semua') ? 'active' : '' }}">
    <i class="bi bi-collection-fill"></i>
    <span>Semua Submodul</span>
    <span class="tab-badge">{{ $submoduleCounts['semua'] ?? 0 }}</span>
  </a>
  <a href="{{ route('status_order.index', array_merge(request()->query(), ['submodule' => 'manual', 'page' => 1])) }}"
     class="submodule-tab tab-manual {{ request('submodule') === 'manual' ? 'active' : '' }}">
    <i class="bi bi-cash-stack"></i>
    <span>Submodul Manual (WA & Nota)</span>
    <span class="tab-badge">{{ $submoduleCounts['manual'] ?? 0 }}</span>
  </a>
  <a href="{{ route('status_order.index', array_merge(request()->query(), ['submodule' => 'midtrans', 'page' => 1])) }}"
     class="submodule-tab tab-midtrans {{ request('submodule') === 'midtrans' ? 'active' : '' }}">
    <i class="bi bi-wallet2"></i>
    <span>Submodul Midtrans (E-Commerce)</span>
    <span class="tab-badge">{{ $submoduleCounts['midtrans'] ?? 0 }}</span>
  </a>
</div>

<!-- Status Tabs Filter -->
<div class="status-tabs">
  <a href="{{ route('status_order.index', array_merge(request()->query(), ['status' => 'semua', 'page' => 1])) }}" class="status-tab {{ !request('status') || request('status') === 'semua' ? 'active' : '' }}">
    <i class="bi bi-grid-fill"></i>
    <span>Semua</span>
    <span class="tab-badge">{{ $statusCounts['semua'] }}</span>
  </a>
  <a href="{{ route('status_order.index', array_merge(request()->query(), ['status' => 'order', 'page' => 1])) }}" class="status-tab {{ request('status') === 'order' ? 'active' : '' }}">
    <i class="bi bi-hourglass"></i>
    <span>Order Baru</span>
    <span class="tab-badge">{{ $statusCounts['order'] }}</span>
  </a>
  @if(request('submodule') !== 'midtrans')
  <a href="{{ route('status_order.index', array_merge(request()->query(), ['status' => 'on_progress', 'page' => 1])) }}" class="status-tab {{ request('status') === 'on_progress' ? 'active' : '' }}">
    <i class="bi bi-gear-wide-connected"></i>
    <span>Dikerjakan</span>
    <span class="tab-badge">{{ $statusCounts['on_progress'] }}</span>
  </a>
  @endif
  @if(request('submodule') === 'midtrans')
  <a href="{{ route('status_order.index', array_merge(request()->query(), ['status' => 'dikemas', 'page' => 1])) }}" class="status-tab {{ request('status') === 'dikemas' ? 'active' : '' }}">
    <i class="bi bi-box-seam"></i>
    <span>Perlu Dikemas</span>
    <span class="tab-badge">{{ $statusCounts['dikemas'] ?? 0 }}</span>
  </a>
  <a href="{{ route('status_order.index', array_merge(request()->query(), ['status' => 'dikirim', 'page' => 1])) }}" class="status-tab {{ request('status') === 'dikirim' ? 'active' : '' }}">
    <i class="bi bi-truck"></i>
    <span>Dikirim</span>
    <span class="tab-badge">{{ $statusCounts['dikirim'] ?? 0 }}</span>
  </a>
  @endif
  <a href="{{ route('status_order.index', array_merge(request()->query(), ['status' => 'selesai', 'page' => 1])) }}" class="status-tab {{ request('status') === 'selesai' ? 'active' : '' }}">
    <i class="bi bi-check2-all"></i>
    <span>Selesai</span>
    <span class="tab-badge">{{ $statusCounts['selesai'] }}</span>
  </a>
  <a href="{{ route('status_order.index', array_merge(request()->query(), ['status' => 'cancelled', 'page' => 1])) }}" class="status-tab {{ request('status') === 'cancelled' ? 'active' : '' }}">
    <i class="bi bi-x-octagon"></i>
    <span>Dibatalkan</span>
    <span class="tab-badge">{{ $statusCounts['cancelled'] }}</span>
  </a>
</div>

<!-- Search Bar -->
<div class="card" style="padding:16px; margin-bottom:24px;">
  <form method="GET" action="{{ route('status_order.index') }}" style="display:flex; gap:12px; align-items:center;">
    @if(request('submodule'))
      <input type="hidden" name="submodule" value="{{ request('submodule') }}">
    @endif
    @if(request('status'))
      <input type="hidden" name="status" value="{{ request('status') }}">
    @endif
    <input type="text" name="search" class="form-control" placeholder="Cari nama pelanggan, nomor HP, atau ID Order..." value="{{ request('search') }}" style="flex:1;">
    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
    @if(request('search'))
      <a href="{{ route('status_order.index', array_filter(['submodule' => request('submodule'), 'status' => request('status')])) }}" class="btn btn-secondary"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
    @endif
  </form>
</div>

<!-- Order List -->
<div class="card" style="padding:0; overflow:hidden;">
  <div class="table-responsive" style="margin-bottom:0;">
    <table class="table">
      <thead>
        <tr>
          <th>No. Order & Pelanggan</th>
          <th>Alamat & Kategori</th>
          <th>Nilai Proyek</th>
          <th>Status Pembayaran</th>
          <th>Status Pengerjaan</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse($orders as $ord)
          <tr>
            <td>
              <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                <span style="font-weight:800; font-size:15px; color:var(--text-main);">
                  Order #{{ $ord->id }}
                </span>
                @if($ord->payment_method === 'midtrans')
                  <span class="badge-payment-method badge-pm-midtrans"><i class="bi bi-wallet2"></i> Midtrans</span>
                @else
                  <span class="badge-payment-method badge-pm-manual"><i class="bi bi-cash-stack"></i> Manual</span>
                @endif
              </div>
              <div style="font-size:13px; font-weight:600; color:var(--primary); margin-top:3px;">
                <i class="bi bi-person-fill" style="font-size:12px;"></i> {{ $ord->nama_pelanggan }}
              </div>
              @if($ord->no_hp)
                <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
                  <i class="bi bi-telephone" style="font-size:11px;"></i> {{ $ord->no_hp }}
                </div>
              @endif
              <div style="font-size:11px; color:var(--text-muted); margin-top:4px;">
                <i class="bi bi-calendar3" style="font-size:10px;"></i> {{ $ord->created_at ? $ord->created_at->format('d/m/Y H:i') : '-' }}
              </div>
            </td>
            <td>
              @if($ord->kategori)
                <span class="badge badge-purple" style="margin-bottom:4px;"><i class="bi bi-tag-fill" style="font-size:10px; margin-right:3px;"></i>{{ $ord->kategori }}</span>
              @endif
              @if($ord->shipping_province)
                <div style="margin-bottom:4px;">
                  <span style="font-size:11px; font-weight:700; color:#047857; background:#d1fae5; border:1px solid #86efac; border-radius:6px; padding:2px 6px; display:inline-flex; align-items:center; gap:3px;">
                    <i class="bi bi-truck"></i> Emsifa: {{ $ord->shipping_district }}, {{ $ord->shipping_regency }}
                  </span>
                </div>
              @endif
              <div style="font-size:12px; color:var(--text-muted); max-width:240px; line-height:1.4;">
                <i class="bi bi-geo-alt" style="font-size:11px;"></i> {{ $ord->alamat ?: '-' }}
              </div>
              @if($ord->keterangan)
                <div style="font-size:11px; color:var(--text-muted); margin-top:4px; font-style:italic;">
                  Catatan: {{ Str::limit($ord->keterangan, 50) }}
                </div>
              @endif
            </td>
            <td>
              <div style="font-weight:800; font-size:15px; color:var(--text-main);">
                Rp {{ number_format($ord->total, 0, ',', '.') }}
              </div>
            </td>
            <td>
              @php
                $dibayar = $ord->total_dibayar;
                $total = $ord->total;
                $sisa = $ord->sisa_tagihan;
              @endphp
              @if($dibayar >= $total && $total > 0)
                <span class="badge badge-success"><i class="bi bi-check-circle-fill" style="margin-right:3px;"></i> Lunas (100%)</span>
              @elseif($dibayar > 0)
                <span class="badge badge-warning"><i class="bi bi-clock-history" style="margin-right:3px;"></i> DP Rp {{ number_format($dibayar, 0, ',', '.') }}</span>
                <div style="font-size:11px; color:var(--danger); font-weight:600; margin-top:2px;">
                  Sisa: Rp {{ number_format($sisa, 0, ',', '.') }}
                </div>
              @else
                <span class="badge badge-danger"><i class="bi bi-exclamation-circle" style="margin-right:3px;"></i> Belum Bayar</span>
              @endif
            </td>
            <td>
              <form method="POST" action="{{ route('status_order.update_status', $ord->id) }}">
                @csrf
                @method('PUT')
                @php
                  // Warna select berdasarkan status
                  $selStyle = match($ord->status) {
                    'selesai'    => 'background:#d1fae5; color:#065f46; border-color:#a7f3d0;',
                    'on_progress'=> 'background:#dbeafe; color:#1e40af; border-color:#bfdbfe;',
                    'dikemas'    => 'background:#ede9fe; color:#4c1d95; border-color:#c4b5fd;',
                    'dikirim'    => 'background:#e0f2fe; color:#075985; border-color:#7dd3fc;',
                    'cancelled'  => 'background:#fee2e2; color:#991b1b; border-color:#fecaca;',
                    default      => 'background:#fef3c7; color:#92400e; border-color:#fde68a;',
                  };
                @endphp
                <select name="status" class="status-select" onchange="this.form.submit()" style="{{ $selStyle }}">
                  @if($ord->payment_method === 'midtrans')
                    {{-- Status e-commerce khusus Midtrans --}}
                    <option value="order"    {{ $ord->status === 'order'    ? 'selected' : '' }}>Menunggu Pembayaran</option>
                    <option value="dikemas"  {{ $ord->status === 'dikemas'  ? 'selected' : '' }}>Perlu Dikemas</option>
                    <option value="dikirim"  {{ $ord->status === 'dikirim'  ? 'selected' : '' }}>Sedang Dikirim</option>
                    <option value="selesai"  {{ $ord->status === 'selesai'  ? 'selected' : '' }}>Selesai</option>
                    <option value="cancelled"{{ $ord->status === 'cancelled'? 'selected' : '' }}>Dibatalkan</option>
                  @else
                    {{-- Status order manual / WA & Nota --}}
                    <option value="order"       {{ $ord->status === 'order'       ? 'selected' : '' }}>Order (Baru)</option>
                    <option value="on_progress" {{ $ord->status === 'on_progress' ? 'selected' : '' }}>Sedang Dikerjakan</option>
                    <option value="selesai"     {{ $ord->status === 'selesai'     ? 'selected' : '' }}>Selesai</option>
                    <option value="cancelled"   {{ $ord->status === 'cancelled'   ? 'selected' : '' }}>Dibatalkan</option>
                  @endif
                </select>
              </form>
            </td>
            <td>
              <a href="{{ route('pembayaran.detail.order', $ord->id) }}" class="btn btn-sm btn-primary" style="font-size:12px; font-weight:700; padding:6px 12px; white-space:nowrap; display:inline-flex; align-items:center; gap:4px;">
                <i class="bi bi-eye"></i> Detail & Bayar
              </a>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" style="text-align:center; color:var(--text-muted); padding:40px;">
              <i class="bi bi-folder2-open" style="font-size:36px; color:var(--text-muted); display:block; margin-bottom:8px;"></i>
              Tidak ada data order untuk filter ini.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div style="margin-top:20px;">
  {{ $orders->withQueryString()->links() }}
</div>

<!-- Modal Tambah Order Baru -->
<div id="newOrderModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:9999; align-items:center; justify-content:center; padding:20px;">
  <div class="card modal-scroll-container" style="width:100%; max-width:540px; background:var(--bg-card); margin:0; border-radius:20px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
    <div class="card-header" style="margin-bottom:12px; padding-bottom:12px; border-bottom:1px solid var(--border-color);">
      <h3 class="card-title">Buat Pesanan / Order Baru</h3>
      <button type="button" onclick="document.getElementById('newOrderModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:var(--text-main);" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
    </div>
    <form method="POST" action="{{ route('status_order.store') }}" style="display:flex; flex-direction:column; flex:1; overflow:hidden;">
      @csrf
      
      <div class="modal-scroll-body">
        <!-- Nama Pelanggan with AJAX Auto Complete -->
        <div class="form-group" style="position:relative;">
          <label class="form-label" style="display:flex; justify-content:space-between; align-items:center;">
            <span>Nama Pelanggan *</span>
            <span style="font-size:11px; font-weight:normal; color:var(--primary); display:inline-flex; align-items:center; gap:4px;">
              Auto-complete Pelanggan
            </span>
          </label>
          <div style="position:relative;">
            <input type="text" name="nama_pelanggan" id="order_nama_pelanggan" class="form-control" placeholder="Ketik nama atau no HP pelanggan..." autocomplete="off" required>
            <div id="cust_search_spinner" style="display:none; position:absolute; right:12px; top:50%; transform:translateY(-50%); font-size:11px; color:var(--primary); font-weight:600;">
              Mencari...
            </div>
          </div>

          <!-- Autocomplete Suggestions Box -->
          <div id="cust_autocomplete_box" style="display:none; position:absolute; top:100%; left:0; right:0; background:var(--bg-card); border:1px solid var(--border-color); border-radius:12px; box-shadow:0 12px 30px rgba(0,0,0,0.18); z-index:10000; max-height:180px; overflow-y:auto; margin-top:4px;">
          </div>
        </div>

        <div class="grid grid-2">
          <div class="form-group">
            <label class="form-label">Nomor WhatsApp / HP</label>
            <input type="text" name="no_hp" id="order_no_hp" class="form-control" placeholder="cth. 081234567890">
          </div>
          <div class="form-group">
            <label class="form-label">Kategori Pekerjaan</label>
            <select name="kategori" class="form-control">
              <option value="">-- Pilih Kategori --</option>
              @foreach($categories as $cat)
                <option value="{{ $cat->nama }}">{{ $cat->nama }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Total Nilai Tagihan (Rp) *</label>
          <input type="text" id="order_total_display" class="form-control" placeholder="cth. 1.500.000" autocomplete="off" required>
          <input type="hidden" name="total" id="order_total_raw" value="">
        </div>

        <div class="form-group">
          <label class="form-label">Alamat / Lokasi Pemasangan</label>
          <textarea name="alamat" id="order_alamat" class="form-control" rows="2" placeholder="Alamat lengkap tujuan kirim atau survey lokasi..."></textarea>
        </div>

        <div class="form-group">
          <label class="form-label">Catatan Spesifikasi / Ukuran</label>
          <textarea name="keterangan" class="form-control" rows="2" placeholder="cth. Ukuran 120x60cm, LED putih super bright, bracket siku besi..."></textarea>
        </div>
      </div>

      <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:14px; padding-top:12px; border-top:1px solid var(--border-color);">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('newOrderModal').style.display='none'">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Order</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const inputNama = document.getElementById('order_nama_pelanggan');
  const inputNoHp = document.getElementById('order_no_hp');
  const inputAlamat = document.getElementById('order_alamat');
  const autocompleteBox = document.getElementById('cust_autocomplete_box');
  const spinner = document.getElementById('cust_search_spinner');

  let debounceTimer = null;

  if (inputNama && autocompleteBox) {
    inputNama.addEventListener('input', function() {
      const query = this.value.trim();
      clearTimeout(debounceTimer);

      if (query.length < 2) {
        autocompleteBox.style.display = 'none';
        autocompleteBox.innerHTML = '';
        if (spinner) spinner.style.display = 'none';
        return;
      }

      if (spinner) spinner.style.display = 'block';

      debounceTimer = setTimeout(() => {
        fetch(`{{ route('status_order.search_pelanggan') }}?q=${encodeURIComponent(query)}`, {
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        })
        .then(res => res.json())
        .then(data => {
          if (spinner) spinner.style.display = 'none';
          if (!data || data.length === 0) {
            autocompleteBox.innerHTML = `
              <div style="padding:12px 16px; font-size:12px; color:var(--text-muted); text-align:center;">
                Tidak ada data pelanggan yang cocok. Anda dapat langsung mengetik nama baru.
              </div>
            `;
            autocompleteBox.style.display = 'block';
            return;
          }

          let html = '';
          data.forEach((item, index) => {
            const isReg = item.type === 'Pelanggan Terdaftar';
            const badgeBg = isReg ? 'rgba(99, 102, 241, 0.15)' : 'rgba(245, 158, 11, 0.15)';
            const badgeColor = isReg ? 'var(--primary)' : 'var(--warning)';

            html += `
              <div class="cust-autocomplete-item" 
                   data-index="${index}" 
                   style="padding:10px 14px; cursor:pointer; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center; transition:background 0.15s;"
                   onmouseover="this.style.background='var(--bg-hover, rgba(99, 102, 241, 0.08))'"
                   onmouseout="this.style.background='transparent'">
                <div>
                  <div style="font-weight:700; font-size:13px; color:var(--text-main); display:flex; align-items:center; gap:6px;">
                    <span>${escapeHtml(item.nama)}</span>
                  </div>
                  <div style="font-size:11px; color:var(--text-muted); margin-top:2px; display:flex; gap:10px; flex-wrap:wrap;">
                    ${item.no_hp ? `<span>${escapeHtml(item.no_hp)}</span>` : ''}
                    ${item.email ? `<span>${escapeHtml(item.email)}</span>` : ''}
                    ${item.alamat ? `<span>${escapeHtml(item.alamat)}</span>` : ''}
                  </div>
                </div>
                <span style="font-size:10px; font-weight:700; padding:2px 8px; border-radius:6px; background:${badgeBg}; color:${badgeColor}; white-space:nowrap;">
                  ${escapeHtml(item.type)}
                </span>
              </div>
            `;
          });

          autocompleteBox.innerHTML = html;
          autocompleteBox.style.display = 'block';

          // Attach click listeners to generated items
          const items = autocompleteBox.querySelectorAll('.cust-autocomplete-item');
          items.forEach(el => {
            el.addEventListener('click', function() {
              const idx = this.getAttribute('data-index');
              const selected = data[idx];
              if (selected) {
                inputNama.value = selected.nama;
                if (selected.no_hp && inputNoHp) {
                  inputNoHp.value = selected.no_hp;
                }
                if (selected.alamat && inputAlamat) {
                  inputAlamat.value = selected.alamat;
                }
              }
              autocompleteBox.style.display = 'none';
            });
          });
        })
        .catch(err => {
          if (spinner) spinner.style.display = 'none';
          console.error('Error fetching customers:', err);
        });
      }, 250);
    });

    // Close suggestions box on outside click
    document.addEventListener('click', function(e) {
      if (!inputNama.contains(e.target) && !autocompleteBox.contains(e.target)) {
        autocompleteBox.style.display = 'none';
      }
    });

    // Close on Escape key
    inputNama.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        autocompleteBox.style.display = 'none';
      }
    });
  }

  const totalDisplay = document.getElementById('order_total_display');
  const totalRaw = document.getElementById('order_total_raw');

  if (totalDisplay && totalRaw) {
    totalDisplay.addEventListener('input', function() {
      let rawVal = this.value.replace(/\D/g, '');
      if (rawVal === '') {
        this.value = '';
        totalRaw.value = '';
        return;
      }
      totalRaw.value = rawVal;
      this.value = rawVal.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    });
  }

  function escapeHtml(text) {
    if (!text) return '';
    const map = {
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;'
    };
    return text.toString().replace(/[&<>"']/g, m => map[m]);
  }
});
</script>

@endsection
