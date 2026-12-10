# Kafa Advertising (Kaligraph Design) — Website Dagang & Sistem Manajemen Order

Solusi digital terintegrasi untuk operasional bisnis advertising visual (Neon Box, Signage LED, Huruf Timbul, Pylon Sign, Banner Custom) sekaligus penjualan produk siap kirim (*e-commerce*) menggunakan **Laravel 10**, **MySQL**, **Midtrans Snap**, **Bootstrap Icons**, dan **DataTables**.

---

## Arsitektur Jalur Transaksi Ganda (Dual-Track)

Aplikasi memisahkan dua jalur transaksi secara tegas dari katalog hingga pemantauan status order:

1. **Jalur Order Manual / Pesanan Kustom (`custom_wa` / `manual`)**
   - Untuk produk reklame & konstruksi kustom yang memerlukan konsultasi ukuran/spesifikasi via WhatsApp atau pencatatan langsung oleh admin.
   - Mendukung **3 Mode Tampilan Harga** per produk (`range_only`, `calculator_only`, `both`) lengkap dengan **Kalkulator Dimensi $P \times L$** (mendukung koma `,` dan titik `.`, serta luas minimum `min_area_m2` yang dihitung ulang di server).
   - Mendukung pembayaran bertahap (DP & pelunasan), upload bukti bayar pelanggan, verifikasi/penolakan bukti oleh admin, serta cetak **Nota Pembayaran**.
   - Alur status: `Order Baru` $\rightarrow$ `Sedang Dikerjakan` $\rightarrow$ `Selesai` (atau `Dibatalkan`).

2. **Jalur Order Online / E-Commerce (`ecommerce` / `midtrans`)**
   - Untuk produk siap kirim (*ready stock*) dengan manajemen stok atomik (`lockForUpdate`), SKU, keranjang belanja, dan fitur **Beli Langsung** via **Midtrans Snap** (QRIS, VA Bank, GoPay, Kartu Kredit/Debit).
   - Mendukung pengiriman **seluruh wilayah Indonesia** (API Wilayah Emsifa via proxy lokal + fallback cache): area lokal Jawa Tengah menggunakan tarif khusus dari master `shipping_rates`, dan seluruh wilayah Indonesia lainnya otomatis menggunakan tarif default nasional. **Seluruh tarif area maupun tarif nasional default dapat diubah kapan saja oleh admin melalui menu `Pengaturan Ongkir` (`/settings/ongkir`)** tanpa perlu mengubah file konfigurasi.
   - Tombol kembali pada halaman pembayaran Midtrans (baik tombol UI maupun tombol Back browser) diarahkan ke `/customer/dashboard`.
   - Alur status: `Menunggu Pembayaran` $\rightarrow$ `Perlu Dikemas` $\rightarrow$ `Sedang Dikirim` (input kurir & nomor resi) $\rightarrow$ `Selesai` (atau `Dibatalkan` / kedaluwarsa otomatis dengan pengembalian stok idempoten).

---

## Fitur Utama Sistem

- **Beranda & Katalog Publik (`/`, `/katalog`, `/portofolio`)**: Showcase layanan, filter submodul (*Ready Stock* vs *Custom WA*), galeri portofolio proyek, lokasi cabang Google Maps, dan tombol WhatsApp terpusat.
- **Manajemen Produk (`/produk`)**: CRUD produk dual-submodule, input Rupiah format pemisah ribuan titik (`.`), mode tampilan harga (`range_only`, `calculator_only`, `both`), tarif per $\text{m}^2$, luas minimum, spesifikasi berat/dimensi, serta penyesuaian stok cepat.
- **Status Pengerjaan & Pembayaran (`/status-order`, `/pembayaran`)**: Pemisahan submodul *Manual* vs *Midtrans*, pencatatan order manual beritem terstruktur (anti *phantom order*), pencatatan pembayaran DP/pelunasan, verifikasi bukti transfer, sinkronisasi status API Midtrans, input resi pengiriman, dan cetak nota.
- **Portal Pelanggan (`/customer/dashboard`, `/customer/cart`, `/customer/order/{order}/midtrans`)**: Riwayat pesanan, keranjang belanja, halaman checkout/pembayaran Midtrans khusus dengan alamat pengiriman nasional, upload bukti transfer untuk order manual, dan pembatalan pesanan belum dibayar (stok kembali otomatis).
- **Autentikasi Dual-Portal & Keamanan**: Login terpisah Pelanggan vs Admin/Staf, reset password via **OTP Email 6-digit** (disimpan sebagai hash, kedaluwarsa 10 menit, maksimum 5 percobaan, cooldown 60 detik, rate-limited), RBAC per user & level pelanggan dengan pembatasan eskalasi level, proteksi open redirect pada login pelanggan, sanitasi iframe peta Google Maps, security headers (CSP, `X-Frame-Options`, `nosniff`), trusted proxy yang dapat dikonfigurasi, dan audit trail **Activity Log** (export & auto-archive CSV).
- **Notifikasi Order (Telegram)**:
  - **Channel/Bot Telegram Admin**: Order baru (manual/online beserta rincian item & tautan detail admin), perubahan status, pembayaran masuk, bukti bayar diunggah/diverifikasi, resi diinput, dan order kedaluwarsa.
  - **Email transaksional HANYA untuk OTP reset password.** Email konfirmasi order, pembayaran, dan perubahan status tidak lagi dikirim agar pelanggan tidak menerima email transaksional non-esensial.
- **Standar UI Konsisten & Identitas Brand**: Menggunakan desain bersih berbasis `Plus Jakarta Sans`, mode terang/gelap, **100% Bootstrap Icons v1.11.3** di seluruh antarmuka web, serta favicon monogram **“K”** biru (`#0064e0`) dalam format SVG (`favicon.svg`), multi-size ICO (`favicon.ico`), dan touch icon (`apple-touch-icon.png`, `android-chrome-192.png`, `android-chrome-512.png`).
- **Seeder Katalog 9 Layanan Utama (`CategoryAndProductSeeder`)**: Mengisi 7 kategori (termasuk kategori baru `Reklame` dan `Ornamen Islami`) dan 9 layanan utama (`Huruf Timbul`, `Neon Box`, `Totem Sign`, `Pylon Sign`, `Reklame`, `Neon Flex`, `Ornamen Mihrab`, `Ornamen Islam`, dan `Jasa CNC`) secara idempoten.

---

## Kebutuhan Sistem

- **PHP**: `8.1+` / `8.2+` (ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `gd`)
- **Database**: MySQL `8.0+` / MariaDB `10.4+`
- **Composer**: `2.x`
- **Node.js & NPM**: (opsional untuk asset bundling Vite)
- **Web Server**: Apache / Nginx (Laragon / XAMPP)

---

## Panduan Instalasi & Konfigurasi

1. **Clone & Install Dependensi**
   ```bash
   git clone https://github.com/RifatJibranHudaya/Kaligraph-Design.git
   cd KaligraphAdvertasing-app-laravel
   composer install
   ```

2. **Konfigurasi `.env`**
   Salin `.env.example` menjadi `.env`, lalu atur database, mail, Midtrans, dan Telegram:
   ```env
   APP_NAME="Kafa Advertising"
   APP_URL=http://kaligraphadvertasing-app-laravel.test

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kaligraph_advertising
   DB_USERNAME=root
   DB_PASSWORD=

   MAIL_MAILER=smtp
   MAIL_HOST=127.0.0.1
   MAIL_PORT=1025
   MAIL_FROM_ADDRESS="noreply@kaligraphdesign.com"
   MAIL_FROM_NAME="Kafa Advertising"

   # Midtrans Snap (Sandbox / Production)
   MIDTRANS_SERVER_KEY=
   MIDTRANS_CLIENT_KEY=
   MIDTRANS_IS_PRODUCTION=false

   # Pengiriman & Batas Waktu Order Online
   ORDER_PAYMENT_TTL_MINUTES=120
   DEFAULT_SHIPPING_COST=35000
   DEFAULT_SHIPPING_AREA="Pengiriman Nasional"

   # Notifikasi Bot / Channel Telegram
   TELEGRAM_BOT_TOKEN=
   TELEGRAM_CHANNEL_ID=
   TELEGRAM_CHAT_ID=
   # Email transaksional order dinonaktifkan permanen; email hanya untuk OTP.
   ORDER_EMAIL_NOTIFICATIONS=false

   # Daftar IP reverse proxy/load balancer tepercaya (opsional, pisah koma).
   # Jangan isi '*' kecuali aplikasi hanya diakses melalui proxy tepercaya.
   TRUSTED_PROXIES=
   ```

3. **Generate Key, Storage Link & Migrasi Database**
   ```bash
   php artisan key:generate
   php artisan storage:link
   php artisan migrate --seed
   ```

4. **Scheduler Otomatis (Kedaluwarsa Order Midtrans)**
   ```bash
   # Jalankan via cron / Task Scheduler setiap menit
   php artisan schedule:run

   # Atau jalankan manual:
   php artisan orders:expire-unpaid --minutes=120
   ```

5. **Uji Koneksi Telegram**
   ```bash
   php artisan telegram:test
   ```

---

## Kredensial Akun Default (Seeder)

| Peran | Username | Email | Password |
|---|---|---|---|
| Superadmin | `admin` | `admin@kaligraphdesign.com` | `admin` |
| Owner | `owner` | `owner@kaligraphdesign.com` | `owner` |
| Kasir | `kasir` | `kasir@kaligraphdesign.com` | `kasir` |
| Pelanggan | *(Daftar mandiri)* | *(Email terdaftar)* | *(Password terdaftar)* |

---

## Rute Utama Aplikasi

### Publik & Katalog
- `GET /` — Landing page beranda & showcase kategori
- `GET /katalog`, `/katalog/{slug}`, `/katalog/{slug}/{product}` — Katalog kategori, daftar produk, & detail produk
- `POST /katalog/produk/{product}/hitung-dimensi` — Kalkulator dimensi $P \times L$ server-side
- `GET /portofolio` — Galeri portofolio proyek
- `GET /api/wilayah/{provinces|regencies|districts|villages|shipping-rate}` — Proxy API wilayah Indonesia & cek ongkir
- `MATCH GET/POST /midtrans/webhook` — Webhook notifikasi pembayaran Midtrans

### Portal Pelanggan (`auth:customer`)
- `GET /customer/dashboard` — Dashboard pesanan, katalog mini, & profil
- `GET /customer/cart` & `POST /customer/cart/*` — Keranjang belanja & checkout
- `POST /customer/instant-buy/{product}` — Beli langsung produk e-commerce via Midtrans
- `GET /customer/order/{order}/midtrans` — Halaman pembayaran Midtrans + alamat pengiriman nasional
- `GET /customer/order/{order}/detail` — Detail order manual & upload bukti transfer
- `POST /customer/order/{order}/cancel` — Pembatalan order belum dibayar

### Admin & Staf (`auth:web`)
- `GET /dashboard` — Dashboard analitik
- `RESOURCE /produk`, `/kategori`, `/portfolio`, `/branches`, `/users`, `/pelanggan`, `/home-manager`
- `GET/POST /status-order` — Daftar order (filter submodul manual/midtrans), buat order manual, update status, input resi
- `GET/POST /pembayaran` — Riwayat pembayaran, catat DP/pelunasan, verifikasi/tolak bukti, cetak `/pembayaran/{payment}/nota`
- `GET /akses` — Matriks hak akses staf & level pelanggan
- `GET /activity-log` — Audit log, export CSV, dan arsip log
- `GET/POST /settings/whatsapp` — Pengaturan nomor WhatsApp global
- `GET/POST/PUT/DELETE /settings/ongkir` — Pengaturan ongkos kirim dinamis (tarif area + tarif nasional default, toggle aktif/nonaktif, input Rupiah `15.000`)

---

## Pengujian Otomatis (Automated Testing)

Test suite menggunakan database terpisah `kaligraph_testing` (dikonfigurasi di `phpunit.xml`):

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS kaligraph_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan test
```

Mencakup pengujian di `tests/Feature/`:
- `AgentsMdImplementationTest.php` — Sanitasi Rupiah, kalkulator dimensi $P \times L$, order manual beritem, ongkir nasional tanpa celah Rp 0, notifikasi Telegram.
- `CatalogAndAdminTest.php` — Rute publik, katalog, portofolio, CRUD admin, status order, nota, hak akses.
- `DualProductSubmoduleTest.php` — Submodul `custom_wa` vs `ecommerce`, stok, Midtrans guard, pembatalan order, OTP rate limit, alamat pengiriman, filter submodul.
- `FaviconAndSeederTest.php` — Verifikasi aset favicon monogram “K” (`favicon.svg`, `favicon.ico`, `apple-touch-icon.png`), tag `<link rel="icon">` & `theme-color` pada layout publik/admin, serta idempotensi `CategoryAndProductSeeder` untuk 9 layanan utama.
- `OrderPaymentHardeningTest.php` — Signature webhook Midtrans, idempotensi pembayaran, verifikasi server-side, expiry & pengembalian stok.
- `PhaseOneAndTwoTest.php` — Keamanan upload, validasi nominal, transaksi atomik.
- `SecurityHardeningTest.php` — Anti open redirect login pelanggan, pembatasan eskalasi level staf, proteksi akun non-pelanggan, sanitasi iframe peta (stored XSS), pengaturan ongkir admin berformat Rupiah, pembayaran Midtrans sebagian tidak menandai lunas, anti inflasi stok, dan OTP tersimpan sebagai hash dengan penghitung percobaan.

**Total baseline:** `59 tests passed / 354 assertions`.

---

## Dokumentasi Pendukung

- [`PRD.md`](PRD.md) — Dokumen Persyaratan Produk (*Product Requirements Document*)
- [`DESIGN2.md`](DESIGN2.md) — Spesifikasi Design System v2 & Standar Bootstrap Icons
- [`AGENTS.md`](AGENTS.md) — Panduan arsitektur & standar eksekusi teknis

## Lisensi

Proyek ini dilisensikan di bawah [MIT License](LICENSE). © 2026 **Kafa Advertising (Kaligraph Design)**.
