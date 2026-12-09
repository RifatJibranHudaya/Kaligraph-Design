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

    /*
    |--------------------------------------------------------------------------
    | Tarif Ongkos Kirim Default Nasional
    |--------------------------------------------------------------------------
    |
    | Digunakan apabila kabupaten/kota tujuan tidak termasuk daftar tarif lokal
    | khusus di tabel shipping_rates, sehingga seluruh wilayah Indonesia tetap
    | dapat dilayani tanpa celah ongkir Rp 0.
    |
    */
    'default_shipping_cost' => (int) env('DEFAULT_SHIPPING_COST', 35000),
    'default_shipping_area' => env('DEFAULT_SHIPPING_AREA', 'Pengiriman Nasional'),

    'notifications' => [
        // Email transaksional order tidak lagi dipakai. Email HANYA untuk OTP.
        // Key dipertahankan agar konfigurasi lama tidak error saat config di-cache.
        'email' => (bool) env('ORDER_EMAIL_NOTIFICATIONS', false),
    ],

];
