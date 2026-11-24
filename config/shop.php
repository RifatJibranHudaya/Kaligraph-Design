<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas Waktu Pembayaran
    |--------------------------------------------------------------------------
    |
    | Order e-commerce yang belum dibayar akan dibatalkan otomatis setelah
    | batas waktu ini (dalam menit) dan stoknya dikembalikan. Nilai ini juga
    | dipakai sebagai masa berlaku transaksi Midtrans Snap.
    |
    */

    'payment_ttl_minutes' => (int) env('ORDER_PAYMENT_TTL_MINUTES', 120),

    'notifications' => [
        // Kirim email transaksional ke pelanggan (jika alamat email tersedia).
        'email' => (bool) env('ORDER_EMAIL_NOTIFICATIONS', true),
    ],

];
