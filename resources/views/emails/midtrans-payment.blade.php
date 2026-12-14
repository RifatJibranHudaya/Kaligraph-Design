<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bukti Pembayaran Midtrans</title>
  <style>
    body {
      font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
      background-color: #f1f5f9;
      margin: 0;
      padding: 30px 15px;
      color: #1e293b;
    }
    .email-container {
      max-width: 520px;
      margin: 0 auto;
      background: #ffffff;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 10px 25px rgba(0,0,0,0.05);
      border: 1px solid #e2e8f0;
    }
    .email-header {
      background: linear-gradient(135deg, #2563eb, #7c3aed);
      padding: 32px 24px;
      text-align: center;
      color: #ffffff;
    }
    .email-header .logo-icon {
      font-size: 36px;
      margin-bottom: 8px;
    }
    .email-header h1 {
      margin: 0;
      font-size: 22px;
      font-weight: 800;
      letter-spacing: -0.5px;
    }
    .email-header p {
      margin: 6px 0 0;
      font-size: 13px;
      color: rgba(255,255,255,0.85);
    }
    .email-body {
      padding: 30px 28px;
    }
    .email-body h2 {
      font-size: 18px;
      color: #0f172a;
      margin-top: 0;
      margin-bottom: 10px;
    }
    .email-body p {
      font-size: 14px;
      color: #64748b;
      line-height: 1.6;
      margin-bottom: 18px;
    }
    .amount-box {
      text-align: center;
      padding: 18px;
      background: #ecfdf5;
      border: 2px solid #34d399;
      border-radius: 12px;
      margin-bottom: 20px;
    }
    .amount-box .label {
      font-size: 12px;
      color: #047857;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-weight: 700;
      margin-bottom: 4px;
    }
    .amount-box .value {
      font-size: 28px;
      font-weight: 800;
      color: #065f46;
    }
    .detail-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 13.5px;
      margin-bottom: 22px;
    }
    .detail-table td {
      padding: 8px 0;
      border-bottom: 1px solid #e2e8f0;
      color: #334155;
    }
    .detail-table td:first-child {
      color: #64748b;
      width: 45%;
    }
    .detail-table td:last-child {
      text-align: right;
      font-weight: 600;
    }
    .detail-table tr:last-child td { border-bottom: none; }
    .btn {
      display: block;
      text-align: center;
      background: #2563eb;
      color: #ffffff !important;
      text-decoration: none;
      padding: 13px 20px;
      border-radius: 10px;
      font-weight: 700;
      font-size: 14px;
    }
    .email-footer {
      background: #f8fafc;
      padding: 20px 24px;
      text-align: center;
      font-size: 12px;
      color: #94a3b8;
      border-top: 1px solid #e2e8f0;
    }
  </style>
</head>
<body>
  <div class="email-container">
    <div class="email-header">
      <div class="logo-icon">K</div>
      <h1>Kafa Advertising</h1>
      <p>Spesialis Neon Box & Signage Custom</p>
    </div>
    <div class="email-body">
      <h2>Pembayaran Midtrans Berhasil</h2>
      <p>Halo {{ $order->nama_pelanggan ?: ($order->user->username ?? 'Pelanggan') }}, pembayaran untuk pesanan Anda telah kami terima.</p>

      <div class="amount-box">
        <div class="label">Nominal Dibayar</div>
        <div class="value">Rp {{ number_format((int) $payment->jumlah, 0, ',', '.') }}</div>
      </div>

      <table class="detail-table">
        <tr>
          <td>Nomor Order</td>
          <td>#{{ $order->id }}</td>
        </tr>
        <tr>
          <td>Metode</td>
          <td>{{ strtoupper(str_replace('midtrans_', '', (string) $payment->metode)) }}</td>
        </tr>
        <tr>
          <td>Transaction ID</td>
          <td>{{ $payment->midtrans_transaction_id ?: '-' }}</td>
        </tr>
        <tr>
          <td>Waktu</td>
          <td>{{ $payment->tanggal_bayar ? $payment->tanggal_bayar->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }} WIB</td>
        </tr>
        <tr>
          <td>Sisa Tagihan</td>
          <td>Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</td>
        </tr>
      </table>

      <a href="{{ $detailUrl }}" class="btn">Lihat Detail Order</a>
    </div>
    <div class="email-footer">
      © {{ date('Y') }} Kafa Advertising. Hak cipta dilindungi undang-undang.
    </div>
  </div>
</body>
</html>
