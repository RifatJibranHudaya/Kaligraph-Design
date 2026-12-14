@extends('layouts.guest')

@section('title', 'Verifikasi Email - Kafa Advertising')

@section('styles')
<style>
  .verify-wrap {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 30px 20px;
    background: radial-gradient(circle at top right, rgba(37, 99, 235, 0.12), transparent 50%),
                radial-gradient(circle at bottom left, rgba(124, 58, 237, 0.1), transparent 50%),
                var(--bg-main);
  }
  .verify-card {
    width: 100%;
    max-width: 480px;
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 24px;
    padding: 38px 34px;
    box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.08);
    text-align: center;
  }
  .verify-icon {
    width: 72px;
    height: 72px;
    margin: 0 auto 18px;
    border-radius: 20px;
    background: linear-gradient(135deg, rgba(37, 99, 235, 0.12), rgba(124, 58, 237, 0.12));
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
  }
  .verify-title { font-size: 22px; font-weight: 800; margin-bottom: 8px; }
  .verify-text { font-size: 14px; color: var(--text-muted); line-height: 1.6; margin-bottom: 22px; }
  .verify-email { font-weight: 700; color: var(--text-main); }
  .verify-actions { display: flex; flex-direction: column; gap: 10px; }
  .verify-note { font-size: 12px; color: var(--text-muted); margin-top: 18px; }
</style>
@endsection

@section('content')
<div class="verify-wrap">
  <div class="verify-card">
    <div class="verify-icon">
      <i class="bi bi-envelope-check-fill"></i>
    </div>
    <h1 class="verify-title">Verifikasi Email Anda</h1>

    @if(session('success'))
      <div class="alert alert-success" style="text-align:left; margin-bottom:16px;">{{ session('success') }}</div>
    @endif

    <p class="verify-text">
      Kami telah mengirim tautan verifikasi ke
      <span class="verify-email">{{ auth('customer')->user()->email ?? 'email Anda' }}</span>.
      Buka email tersebut dan klik tautan untuk mengaktifkan akses transaksi.
    </p>

    <div class="verify-actions">
      <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn btn-primary" style="width:100%;">
          <i class="bi bi-send-fill"></i> Kirim Ulang Tautan Verifikasi
        </button>
      </form>

      <form method="POST" action="{{ route('customer.logout') }}">
        @csrf
        <button type="submit" class="btn btn-secondary" style="width:100%;">
          Keluar
        </button>
      </form>
    </div>

    <p class="verify-note">
      Anda tetap dapat menjelajahi katalog. Verifikasi diperlukan sebelum checkout,
      pembayaran, atau mengunggah bukti bayar.
    </p>
  </div>
</div>
@endsection
