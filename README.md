# Kafa Advertising — Sistem Manajemen & Katalog Reklame

<p align="center">
  <strong>Katalog publik, portal pelanggan, dan back-office terintegrasi untuk bisnis neon box, huruf timbul, signage, dan bengkel las.</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-10.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 10">
  <img src="https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL 8">
  <img src="https://img.shields.io/badge/DataTables-1.13-0369A1?style=for-the-badge" alt="DataTables">
  <img src="https://img.shields.io/badge/Midtrans-Snap-002B5B?style=for-the-badge" alt="Midtrans">
</p>

> **Catatan nama:** Repositori ini secara historis bernama *Kaligraph Design*. Produk yang berjalan saat ini menggunakan nama **Kafa Advertising**. Dokumen ini mengikuti nama produk yang aktif.

---

## 📖 Tentang Aplikasi

**Kafa Advertising** adalah aplikasi web untuk mengelola bisnis advertising/reklame secara end-to-end:

- **Sisi publik** — landing page, katalog kategori & produk, galeri portofolio, dan kontak WhatsApp.
- **Sisi pelanggan** — registrasi/login, katalog, keranjang, checkout, pembayaran (manual atau Midtrans), pelacakan status, dan pembatalan pesanan.
- **Sisi staf** — dashboard, master produk/kategori/portofolio, pembuatan & pemrosesan order, pencatatan pembayaran, stok, multi-cabang, hak akses, konten landing page, dan audit log.

Aplikasi mendukung **dua tipe produk**:

| Tipe | Kode | Alur |
|---|---|---|
| Pesanan kustom | `custom_wa` | Konsultasi & pemesanan via WhatsApp, harga berupa rentang (`harga_min`–`harga_max`) |
| Produk siap jual | `ecommerce` | Harga tetap (`harga_default`), dikelola stok/SKU, bisa dibeli via keranjang atau beli langsung |

---

## ✨ Fitur

### 1. Publik
- Landing page dinamis (hero, kategori, keunggulan, cabang, CTA WhatsApp).
- Katalog semua kategori (`/katalog`) dan per kategori (`/katalog/{slug}`).
- Detail produk dengan foto, spesifikasi, rentang harga, produk terkait, dan CTA WhatsApp.
- Galeri portofolio dengan filter kategori (`/portofolio`).
- Navigasi side drawer responsif dan floating WhatsApp.

### 2. Portal Pelanggan
- Registrasi mandiri (`/register/customer`) dan login pelanggan (`/login/customer`).
- Dashboard pelanggan: katalog, filter tipe produk, riwayat & tracking pesanan, edit profil.
- Keranjang belanja dan checkout dengan **perhitungan harga di server**.
- Beli langsung (instant buy) untuk produk e-commerce via Midtrans Snap.
- Upload bukti transfer/pembayaran manual.
- Pembatalan pesanan yang belum dibayar/selesai (stok otomatis dikembalikan).

### 3. Back Office (Admin/Staf)
- Dashboard ringkasan order, produk, kategori, pendapatan, dan status.
- CRUD produk (dua sub-modul: custom WA & e-commerce), kategori, dan portofolio.
- Penyesuaian stok cepat dari halaman produk (setiap perubahan tercatat di activity log). Modul riwayat stok belum ter-routing.
- Pembuatan order manual + autocomplete pelanggan.
- Alur status: **Order → On Progress → Selesai → Cancelled**.
- Pencatatan pembayaran DP/pelunasan, verifikasi bukti, dan cetak nota.
- Manajemen akun staf (`/users`) dan data pelanggan (`/pelanggan`).
- Matriks hak akses staf dan hak akses level pelanggan (`/akses`).
- Manajemen multi-cabang + Google Maps (`/branches`).
- Kelola konten landing page (`/home-manager`).
- Pengaturan nomor & pesan WhatsApp (`/settings/whatsapp`).
- Activity log dengan export CSV dan arsip otomatis (`/activity-log`).
- Reset password via OTP email (6 digit, berlaku 10 menit).

### 4. Keamanan & Operasional
- Dua guard autentikasi: `web` (staf) dan `customer` (pelanggan).
- Middleware security headers (CSP, X-Frame-Options, Referrer-Policy, dll.).
- Proteksi CSRF, rate limiting login/OTP/register/checkout/upload.
- Webhook Midtrans dengan verifikasi signature SHA-512.
- Perhitungan total & harga selalu di server (tidak mempercayai input klien).
- Stok dipotong secara atomik dengan `lockForUpdate` di dalam transaksi database.
- Test suite terisolasi dengan SQLite in-memory.

---

## 🛠️ Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 10, PHP 8.1+ |
| Database | MySQL 8 / MariaDB 10.4+ (produksi), SQLite in-memory (test) |
| Frontend | Blade, CSS design system kustom, Bootstrap Icons, DataTables, jQuery, Google Fonts |
| Pembayaran | Midtrans Snap + webhook |
| PDF | barryvdh/laravel-dompdf |
| Testing | PHPUnit 10, Laravel Test Suite |

---

## ✅ Kebutuhan Sistem

- PHP **8.1+** dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `curl`.
- MySQL **8.0+** / MariaDB **10.4+**.
- Composer 2.x; Node.js 18+ hanya jika ingin memakai Vite (opsional).
- Mail catcher (Mailpit/Mailtrap) untuk menguji OTP.
- Akun Midtrans Sandbox (opsional, untuk pembayaran online).

---

## 🚀 Instalasi

```bash
# 1. Clone repositori
git clone https://github.com/RifatJibranHudaya/Kaligraph-Design.git
cd Kaligraph-Design

# 2. Dependensi PHP
composer install

# 3. Environment
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate

# 4. Sesuaikan .env (lihat tabel di bawah), lalu:
php artisan storage:link
php artisan migrate --seed

# 5. Asset frontend (opsional)
# View memuat CSS/JS secara inline dan via CDN (jQuery, DataTables,
# Bootstrap Icons). Vite tersedia tetapi belum dipakai di Blade.
npm install && npm run build   # opsional

# 6. Jalankan
php artisan serve
```

Buka `http://127.0.0.1:8000`.

### Variabel `.env` penting

| Variabel | Keterangan |
|---|---|
| `APP_NAME` | Nama aplikasi (default: `Kafa Advertising`) |
| `APP_URL` | URL aplikasi, dipakai untuk link storage & callback |
| `DB_*` | Koneksi MySQL |
| `MAIL_*` | SMTP untuk OTP (Mailpit: `127.0.0.1:1025`) |
| `MIDTRANS_SERVER_KEY` | Server key Midtrans (rahasia) |
| `MIDTRANS_CLIENT_KEY` | Client key Midtrans (dipakai Snap.js) |
| `MIDTRANS_IS_PRODUCTION` | `false` untuk Sandbox, `true` untuk produksi |
| `MIDTRANS_IS_SANITIZED` | Sanitasi parameter Snap |
| `MIDTRANS_IS_3DS` | Aktifkan 3DS |

> Webhook Midtrans diarahkan ke `POST {APP_URL}/midtrans/webhook`.

---

## 🔑 Akun Default

Dibuat oleh `php artisan migrate --seed`:

| Peran | Username | Email | Password |
|---|---|---|---|
| Superadmin | `admin` | `admin@kaligraphdesign.com` | `admin` |
| Owner | `owner` | `owner@kaligraphdesign.com` | `owner` |
| Kasir | `kasir` | `kasir@kaligraphdesign.com` | `kasir` |

> ⚠️ **Segera ganti password default sebelum deploy ke produksi.**

Pelanggan mendaftar sendiri melalui `/register/customer`.

---

## 📋 Aturan Bisnis Penting

1. **Harga tidak pernah dipercaya dari klien.** Checkout dan instant buy menghitung ulang harga dari database (`harga_default`).
2. **Stok produk e-commerce:**
   - Checkout keranjang memotong stok saat order dibuat (dalam transaksi).
   - Instant buy memotong stok saat pembayaran berhasil dikonfirmasi.
   - Pembatalan order mengembalikan stok **hanya jika** order ditandai `stock_deducted`.
   - Stok tidak boleh minus: jika stok kurang, transaksi ditolak (tidak ada lagi penjualan melebihi stok).
3. **Status order:** `order` → `on_progress` → `selesai`, atau `cancelled`.
4. **Status pembayaran:** `pending`, `verified`, `rejected`.
5. **Pembayaran manual** diverifikasi oleh staf; **Midtrans** diverifikasi melalui webhook bertanda tangan.
6. **Multi-cabang:** cabang dikelola di `/branches` dan owner/superadmin dapat berpindah cabang aktif (disimpan di session). Saat ini pembatasan data per cabang baru diterapkan di modul produksi & stok yang **belum ter-routing**; order dan produk masih bersifat global.

---

## 🧭 Ringkasan Rute

### Publik
| Method | URI | Nama |
|---|---|---|
| GET | `/` | `home` |
| GET | `/katalog` | `katalog` |
| GET | `/katalog/{slug}` | `katalog.kategori` |
| GET | `/katalog/{slug}/{product}` | `katalog.detail` |
| GET | `/portofolio` | `portofolio` |
| GET | `/login`, `/login/admin`, `/login/customer` | portal login |
| GET | `/register/customer` | registrasi pelanggan |
| GET | `/forgot-password` | reset password OTP |
| GET/POST | `/midtrans/webhook` | webhook Midtrans |

### Portal Pelanggan (`auth:customer`)
| Method | URI |
|---|---|
| GET | `/customer/dashboard` |
| POST | `/customer/profile/update` |
| GET | `/customer/order/{order}/detail` |
| GET | `/customer/order/{order}/midtrans` |
| POST | `/customer/order/{order}/midtrans-success` |
| POST | `/customer/order/{order}/payment-upload` |
| POST | `/customer/order/{order}/cancel` |
| GET/POST/PUT/DELETE | `/customer/cart*` |
| POST | `/customer/instant-buy/{product}` |

### Back Office (`auth:web` + permission/role)
| Area | Prefix |
|---|---|
| Dashboard | `/dashboard` |
| Produk | `/produk` |
| Kategori | `/kategori` |
| Portofolio | `/portfolio` |
| Status order | `/status-order` |
| Pembayaran | `/pembayaran` |
| Users staf | `/users` |
| Pelanggan | `/pelanggan` |
| Hak akses | `/akses` |
| Cabang | `/branches` |
| Home manager | `/home-manager` |
| Activity log | `/activity-log` |
| Settings WhatsApp | `/settings/whatsapp` |

Daftar lengkap: `php artisan route:list`.

---

## 🧪 Pengujian

```bash
php artisan test
```

Test berjalan pada **SQLite in-memory** (lihat `phpunit.xml`), sehingga **tidak menyentuh database development**. `doctrine/dbal` dibutuhkan sebagai dev dependency agar migrasi `->change()` kompatibel dengan SQLite.

Status saat ini:

```
Tests: 28 passed (113 assertions)
```

Cakupan meliputi landing/katalog/portofolio, autentikasi & registrasi pelanggan, CRUD admin, alur order & stok, pembatalan order, IDOR pelanggan, hak akses, security headers, dan penolakan stok tidak mencukupi.

---

## 📂 Struktur Proyek

```
app/
├── Helpers/                     # FormatHelper (Rupiah, tanggal, WhatsApp)
├── Http/
│   ├── Controllers/             # Auth, Landing, Produk, Cart, Payment, Midtrans, dll.
│   ├── Middleware/              # CheckRole, CheckPermission, SecurityHeaders, PreventBackHistory
│   └── Requests/                # Form request validasi
├── Models/                      # User, Product, Order, Payment, Cart, dll.
├── Policies/                    # OrderPolicy, PaymentPolicy, ProductPolicy
├── Providers/
└── Services/                    # CartService, OrderService, StockService,
                                 # MidtransService, PaymentService, ProductService,
                                 # ActivityLogService
database/
├── migrations/                  # 32 migrasi
└── seeders/                     # DatabaseSeeder, CategoryAndProductSeeder, PortfolioSeeder
resources/
├── views/                       # landing, katalog, customer, dashboard, admin, dll.
├── css/
└── js/
routes/
└── web.php                      # seluruh route web
tests/
└── Feature/                     # CatalogAndAdminTest, PhaseOneAndTwoTest,
                                 # DualProductSubmoduleTest, ExampleTest
```

---

## 📚 Dokumentasi

| Dokumen | Isi |
|---|---|
| [`PRD.md`](PRD.md) | Product Requirements Document: persona, role matrix, alur bisnis, functional & non-functional requirements, acceptance criteria, roadmap |
| [`DESIGN.md`](DESIGN.md) | Design system, pedoman UI, dan ERD |
| `report.md` | **Arsip/legacy** — audit untuk situs kaligrafi statis lama, **bukan** untuk aplikasi ini |

---

## 🗺️ Status & Roadmap

Sudah berjalan: katalog, portal pelanggan, cart/checkout, pembayaran manual, Midtrans Snap, manajemen stok, multi-cabang, activity log, dan test suite terisolasi.

Yang masih perlu dibenahi (lihat detail di `PRD.md`):

- Hardening callback pembayaran Midtrans (jadikan webhook bertanda tangan sebagai satu-satunya sumber verifikasi).
- Penegakan permission level aksi (`create/update/delete`) pada route staf.
- Penegakan izin fitur pelanggan (`cust_*`) atau penghapusan UI-nya.
- Menghubungkan atau menghapus controller yang belum ter-routing: `ProduksiController`, `OperasionalController`, `StokController`, `SitemapController`.
- Meta SEO (description, Open Graph, canonical) dan route sitemap.

---

## 📄 Lisensi

Dirilis di bawah [MIT License](LICENSE).

© 2026 **Kafa Advertising**. Hak cipta dilindungi.
