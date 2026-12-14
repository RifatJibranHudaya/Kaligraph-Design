@extends('layouts.app')

@section('title', 'Laporan Penjualan & Keuangan')

@section('styles')
<style>
  .report-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 14px;
    margin-bottom: 20px;
  }
  .report-stat {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 14px;
    padding: 18px 20px;
  }
  .report-stat .lbl {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    margin-bottom: 6px;
  }
  .report-stat .val {
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.5px;
    color: var(--text-main);
  }
  .report-stat .sub {
    font-size: 11.5px;
    color: var(--text-muted);
    margin-top: 3px;
  }
  .report-filter {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    align-items: flex-end;
    padding: 16px 20px;
  }
  .report-filter .form-group { margin: 0; }
  .report-section-title {
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 12px;
  }
  .report-empty {
    text-align: center;
    color: var(--text-muted);
    padding: 26px 12px;
    font-size: 13px;
  }
</style>
@endsection

@section('content')
<div class="card" style="padding: 0; margin-bottom: 20px;">
  <form method="GET" action="{{ route('laporan.index') }}" class="report-filter">
    <div class="form-group">
      <label class="form-label">Dari Tanggal</label>
      <input type="date" name="dari" class="form-control" value="{{ $dari->format('Y-m-d') }}">
    </div>
    <div class="form-group">
      <label class="form-label">Sampai Tanggal</label>
      <input type="date" name="sampai" class="form-control" value="{{ $sampai->format('Y-m-d') }}">
    </div>
    <div class="form-group">
      <label class="form-label">Status Order</label>
      <select name="status" class="form-control">
        <option value="">Semua Status</option>
        @foreach($statuses as $key => $label)
          <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="form-group">
      <label class="form-label">Metode Pembayaran</label>
      <select name="metode" class="form-control">
        <option value="">Semua Metode</option>
        @foreach($metodeList as $m)
          <option value="{{ $m }}" {{ $metode === $m ? 'selected' : '' }}>{{ strtoupper($m) }}</option>
        @endforeach
      </select>
    </div>
    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
    <a href="{{ route('laporan.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
    <a href="{{ route('laporan.export_csv', request()->query()) }}" class="btn btn-success">
      <i class="bi bi-download"></i> Export CSV
    </a>
  </form>
</div>

<div class="report-stats">
  <div class="report-stat">
    <div class="lbl">Total Pendapatan</div>
    <div class="val">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
    <div class="sub">Pembayaran masuk pada periode</div>
  </div>
  <div class="report-stat">
    <div class="lbl">Total Order</div>
    <div class="val">{{ number_format($totalOrder) }}</div>
    <div class="sub">Order dibuat pada periode</div>
  </div>
  <div class="report-stat">
    <div class="lbl">Order Lunas</div>
    <div class="val">{{ number_format($orderLunas) }}</div>
    <div class="sub">Dari {{ number_format($totalOrder) }} order</div>
  </div>
  <div class="report-stat">
    <div class="lbl">Sisa Tagihan</div>
    <div class="val">Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</div>
    <div class="sub">Belum dibayar (non-cancelled)</div>
  </div>
</div>

<div class="grid grid-2" style="margin-bottom: 20px;">
  <div class="card">
    <h3 class="report-section-title">Pembayaran per Metode</h3>
    <div class="table-responsive" style="margin: 0;">
      <table class="table">
        <thead>
          <tr><th>Metode</th><th>Transaksi</th><th>Total</th></tr>
        </thead>
        <tbody>
          @forelse($pembayaranPerMetode as $row)
            <tr>
              <td>{{ strtoupper($row->metode ?: '-') }}</td>
              <td>{{ number_format($row->jumlah_transaksi) }}</td>
              <td>Rp {{ number_format($row->total, 0, ',', '.') }}</td>
            </tr>
          @empty
            <tr><td colspan="3" class="report-empty">Belum ada pembayaran pada periode ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h3 class="report-section-title">10 Produk Terlaris</h3>
    <div class="table-responsive" style="margin: 0;">
      <table class="table">
        <thead>
          <tr><th>Produk</th><th>Qty</th><th>Omzet</th></tr>
        </thead>
        <tbody>
          @forelse($produkTerlaris as $row)
            <tr>
              <td>{{ $row->produk ?: '-' }}</td>
              <td>{{ number_format($row->total_qty) }}</td>
              <td>Rp {{ number_format($row->total_omzet, 0, ',', '.') }}</td>
            </tr>
          @empty
            <tr><td colspan="3" class="report-empty">Belum ada penjualan produk pada periode ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card" style="padding: 0;">
  <div style="padding: 18px 20px 0;">
    <h3 class="report-section-title">Order per Periode</h3>
    <div style="font-size: 12px; color: var(--text-muted); margin-top: -6px; margin-bottom: 10px;">
      {{ $dari->format('d/m/Y') }} &mdash; {{ $sampai->format('d/m/Y') }}
    </div>
  </div>
  <div class="table-responsive" style="margin: 0;">
    <table class="table">
      <thead>
        <tr>
          <th>No. Order</th>
          <th>Tanggal</th>
          <th>Pelanggan</th>
          <th>Status</th>
          <th>Metode</th>
          <th>Grand Total</th>
          <th>Dibayar</th>
          <th>Sisa</th>
        </tr>
      </thead>
      <tbody>
        @forelse($orders as $order)
          <tr>
            <td>#{{ $order->id }}</td>
            <td>{{ $order->created_at ? $order->created_at->format('d/m/Y H:i') : '-' }}</td>
            <td>{{ $order->nama_pelanggan ?: ($order->user->username ?? '-') }}</td>
            <td>{{ $order->status_label }}</td>
            <td>{{ $order->payment_method ? strtoupper($order->payment_method) : '-' }}</td>
            <td>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
            <td>Rp {{ number_format($order->total_dibayar, 0, ',', '.') }}</td>
            <td>Rp {{ number_format($order->sisa_tagihan, 0, ',', '.') }}</td>
          </tr>
        @empty
          <tr><td colspan="8" class="report-empty">Tidak ada order pada periode/filter ini.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
