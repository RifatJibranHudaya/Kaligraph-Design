# Product Requirements Document (PRD) — Kafa Advertising (Kaligraph Design)

**Versi Dokumen:** 2.1  
**Tanggal:** Desember 2026  
**Produk:** Website Dagang, Katalog Jasa Reklame & Sistem Manajemen Order Terintegrasi  
**Stack:** Laravel 10 (PHP 8.2+), MySQL 8.0+, Midtrans Snap API, Telegram Bot API, Bootstrap Icons v1.11.3

---

## 1. Ringkasan Eksekutif & Tujuan Bisnis

**Kafa Advertising (Kaligraph Design)** membutuhkan platform web terpadu yang menjalankan dua fungsi bisnis utama secara paralel tanpa saling mengganggu:

1. **Penjualan & Pencatatan Order Jasa Advertising Kustom (Jalur Manual / Custom WA)**:
   - Menampilkan katalog layanan reklame (Neon Box, Signage LED, Huruf Timbul, Pylon Sign, Kanopi/Konstruksi).
   - Membantu calon pelanggan menghitung estimasi biaya berdasarkan rentang harga maupun dimensi $P \times L$, lalu mengarahkan konsultasi ke WhatsApp.
   - Memberikan sistem pencatatan order terstruktur bagi admin/kasir, pembayaran bertahap (DP & pelunasan), verifikasi bukti transfer, cetak nota, serta pemantauan progres produksi (`Order Baru` $\rightarrow$ `Sedang Dikerjakan` $\rightarrow$ `Selesai`).

2. **Penjualan Produk Siap Kirim (Jalur Online / E-Commerce Midtrans)**:
   - Menjual aksesoris/produk ready stock (trafo, LED strip, lem akrilik, dll.) dengan harga pasti dan pengelolaan stok real-time.
   - Mendukung keranjang belanja, fitur *Beli Langsung*, pemilihan alamat pengiriman ke seluruh wilayah Indonesia dengan kalkulasi ongkos kirim otomatis, serta pembayaran otomatis via **Midtrans Snap**.
   - Memantau pemenuhan order (`Menunggu Pembayaran` $\rightarrow$ `Perlu Dikemas` $\rightarrow$ `Sedang Dikirim` + resi $\rightarrow$ `Selesai`).

---

## 2. Pengguna & Persona (Roles)

| Peran | Deskripsi | Hak Akses Utama |
|---|---|---|
| **Guest (Pengunjung)** | Calon pembeli sebelum login | Melihat beranda, katalog produk, kalkulator dimensi, portofolio, dan konsultasi WA. |
| **Customer (Pelanggan)** | Pembeli terdaftar (`guard: customer`) | Dashboard order, keranjang & beli langsung, pembayaran Midtrans, upload bukti bayar manual, pembatalan order belum dibayar, edit profil. |
| **Kasir / Admin Staf** | Staf operasional (`guard: web`) | Sesuai matriks izin (`UserPermission`): kelola produk, kategori, portofolio, status order, pembayaran, verifikasi bukti, cetak nota. |
| **Owner** | Pemilik bisnis | Seluruh fungsi operasional + manajemen cabang/showroom (`branches`) & switch cabang aktif. |
| **Superadmin** | Administrator sistem penuh | Akses tanpa batas ke seluruh modul, matriks hak akses, export/arsip/hapus Activity Log, dan pengaturan sistem. |

---

## 3. Persyaratan Fungsional (Functional Requirements)

### FR-01: Etalase Publik, Katalog Dual-Submodule & Portofolio
- Landing page menampilkan hero banner, daftar kategori aktif, keunggulan layanan, dan lokasi cabang (embed Google Maps).
- Katalog mendukung filter kategori dan filter tipe submodul (`ecommerce` vs `custom_wa`).
- Halaman portofolio menampilkan hasil karya proyek lengkap dengan filter kategori interaktif.

### FR-02: Manajemen Produk & Mode Tampilan Harga (Kalkulator $P \times L$)
- Setiap produk memiliki tipe (`custom_wa` atau `ecommerce`) dan **3 mode tampilan harga** (`price_mode`):
  1. `range_only`: Menampilkan kisaran harga minimum–maksimum (`harga_min` – `harga_max`).
  2. `calculator_only`: Menampilkan kalkulator dimensi Panjang ($P$) $\times$ Lebar ($L$) dalam meter berdasarkan tarif `price_per_m2`.
  3. `both`: Menampilkan rentang harga sekaligus kalkulator dimensi $P \times L$.
- Kalkulator mendukung input desimal koma (`,`) dan titik (`.`), menerapkan luas minimum (`min_area_m2`), serta **wajib menghitung ulang subtotal akhir di backend** (`POST /katalog/produk/{product}/hitung-dimensi`).
- Seluruh input nominal Rupiah di form admin memakai format pemisah ribuan titik (`15.000`) di UI dan disanitasi menjadi integer murni (`15000`) di backend.

### FR-03: Alur Order Online (Keranjang, Instant Buy & Midtrans Snap)
- Pelanggan terautentikasi dapat membeli produk `ecommerce` melalui Keranjang (`/customer/cart`) atau tombol *Bayar Sekarang via Midtrans* di halaman detail produk (`/katalog/{slug}/{product}`).
- Stok dikurangi secara atomik dalam transaksi database (`DB::transaction` + `lockForUpdate`) saat order dibuat.
- **Instant Buy tidak membuat Snap token di halaman katalog**: order + item dibuat terlebih dahulu, lalu pelanggan diarahkan ke halaman pembayaran (`/customer/order/{order}/midtrans`). Token Snap baru dibuat setelah alamat dan ongkir tersimpan, sehingga nominal tagihan selalu final (produk + ongkir) dan tidak pernah berbeda dari nilai order.
- Pada halaman pembayaran, pelanggan wajib mengisi alamat pengiriman sebelum tombol bayar Midtrans diaktifkan. Wilayah yang tidak ter-cover tetap dikenakan tarif default nasional (tidak pernah `Rp 0`).
- **Navigasi Kembali**: Pelanggan dapat kembali ke `/customer/dashboard` melalui tombol *Kembali ke Dashboard* maupun tombol *Back* browser (`popstate` redirect ke `/customer/dashboard`), mencegah pembuatan order duplikat.
- Pembayaran diverifikasi melalui webhook Midtrans (`SHA512` signature) dan/atau sinkronisasi aktif ke API Midtrans (`syncStatusFromMidtrans`); payload sukses dari browser **tidak pernah dipercaya** secara langsung.
- Order baru ditandai **lunas** dan berpindah ke `Perlu Dikemas` hanya jika total pembayaran telah menutup `grand_total` (produk + ongkir). Pembayaran sebagian tetap berstatus `pending`.

### FR-04: Pengiriman Seluruh Wilayah Indonesia (Tanpa Batasan Daerah)
- Formulir alamat pengiriman mendukung seluruh Provinsi, Kabupaten/Kota, Kecamatan, dan Kelurahan/Desa di Indonesia (API Emsifa via proxy Laravel + cache 24 jam + fallback statis provinsi).
- Tidak ada penolakan wilayah untuk alamat di luar Jawa Tengah.
- Perhitungan ongkos kirim (`ShippingRate::resolveForRegency`):
  - Wilayah yang cocok di tabel `shipping_rates` (mis. Kota/Kab. Semarang, Demak, Kudus, Jepara, Grobogan) menggunakan tarif flat lokal.
  - Wilayah lain di seluruh Indonesia otomatis menggunakan tarif default nasional, sehingga ongkos kirim tidak pernah bernilai `Rp 0`.
- **Tarif ongkir dikelola melalui CMS**: Admin/Superadmin dapat menambah, mengubah, menghapus, dan mengaktifkan/menonaktifkan tarif area serta mengubah tarif nasional default pada halaman `Pengaturan Ongkir` (`/settings/ongkir`). Nilai tarif default disimpan di tabel `settings` (`default_shipping_cost`, `default_shipping_area`) sehingga perubahan langsung berlaku tanpa deploy ulang.

### FR-05: Alur Order Manual, Rincian Item & Pembayaran Bertahap
- Admin dapat membuat order manual melalui `/status-order` dengan pencatatan item terstruktur di `order_items` (mencegah *phantom orders* tanpa rincian).
- Mendukung pencatatan multi-pembayaran (DP, transfer, tunai), upload bukti pembayaran oleh pelanggan (kompresi gambar otomatis $\le 1\text{ MB}$), verifikasi/penolakan bukti oleh admin, pengiriman ringkasan nota via WhatsApp, dan cetak nota (`/pembayaran/{payment}/nota`).

### FR-06: Pemisahan Status Order & Pembatalan/Kedaluwarsa Otomatis
- Dashboard admin (`/status-order`) memisahkan filter tab submodul (`Semua`, `Manual`, `Midtrans`) dengan penghitung badge akurat per status:
  - **Manual**: `order`, `on_progress`, `selesai`, `cancelled`.
  - **E-Commerce/Midtrans**: `order`, `dikemas`, `dikirim`, `selesai`, `cancelled`.
- Order Midtrans yang belum dibayar melewati batas waktu (`ORDER_PAYMENT_TTL_MINUTES`, default 120 menit) dibatalkan oleh command `orders:expire-unpaid`, transaksi Midtrans di-expire, dan stok dikembalikan secara idempoten (`stock_deducted` guard + `lockForUpdate`). Pengecekan kedaluwarsa juga dijalankan saat order diakses/di-sinkronkan agar tidak hanya bergantung pada scheduler CLI.

### FR-07: Sistem Notifikasi (Email OTP & Telegram)
- **Email (`Mail` / SMTP) — HANYA untuk OTP**:
  1. `OtpMail`: Pengiriman kode OTP 6-digit untuk reset password. Kode disimpan sebagai hash (bcrypt) di `password_otp_codes.otp_code`, dengan kolom `attempts` dan penguncian setelah 5 percobaan gagal.
  - Email konfirmasi order, pembayaran diterima, dan perubahan status **tidak dikirim lagi** (fitur dinonaktifkan melalui `config('shop.notifications.email')` = `false`).
- **Telegram (`TelegramService` via `OrderNotifier`)**:
  - Mengirim ringkasan real-time ke grup/channel admin untuk event: order baru (jalur Manual/Online + daftar item + link detail admin), update status, pembayaran masuk, bukti transfer diunggah, bukti transfer diverifikasi, input resi pengiriman, dan order kedaluwarsa.
  - Seluruh pengiriman notifikasi dibungkus `try-catch` agar kegagalan jaringan eksternal tidak menggagalkan transaksi database.

### FR-08: Keamanan, Hak Akses & Audit Log
- Dual guard autentikasi (`web` untuk admin/staf, `customer` untuk pelanggan).
- Rate limiting pada login (`5/menit`), registrasi (`5/menit`), OTP (`3/menit` IP, `2/menit` email + cooldown 60 detik), checkout (`10/menit`), dan upload (`15/menit`).
- **Anti open redirect**: parameter `redirect` pada `/login/customer` hanya diterima bila berupa path internal (`/...`) atau URL dengan host yang sama; URL eksternal diabaikan.
- **Pencegahan eskalasi hak akses**: hanya Superadmin yang dapat membuat/mengubah akun level `superadmin`/`owner`; akun tidak dapat mengubah levelnya sendiri; menu Data Pelanggan hanya dapat mengubah/menghapus akun bertipe `customer`.
- **Sanitasi iframe peta**: input `map_iframe`/`map_url` cabang hanya menerima URL `http(s)` dari host peta yang diizinkan (Google Maps, OpenStreetMap, Bing); semua atribut event handler/`srcdoc`/`<script>` dibuang dan iframe dibangun ulang di server (anti stored XSS).
- **Trusted proxy eksplisit**: `TRUSTED_PROXIES` hanya berisi IP proxy tepercaya (default localhost), mencegah pemalsuan `X-Forwarded-For` untuk melewati rate limiter. Route sukses/sinkronisasi Midtrans pelanggan kembali dilindungi CSRF.
- Pencatatan seluruh aksi kritikal ke `activity_logs` dengan fitur filter, export CSV, arsip otomatis/manual ke `storage/app/activity_log_archives`, dan clear log khusus Superadmin.

### FR-09: Konsistensi Desain & Ikonografi
- Seluruh antarmuka web wajib mematuhi spesifikasi `DESIGN2.md` dan menggunakan **Bootstrap Icons v1.11.3** secara konsisten tanpa mencampur ikon emoji/SVG pada komponen UI web.

---

## 4. Persyaratan Non-Fungsional (Non-Functional Requirements)

1. **Integritas Transaksi & Konkurensi**: Operasi pengurangan/pengembalian stok, pencatatan pembayaran, dan perubahan status wajib berjalan di dalam `DB::transaction()` dengan `lockForUpdate()`.
2. **Keamanan Aplikasi**: Perlindungan CSRF, validasi signature webhook Midtrans, sanitasi input numerik di server, security headers (`CSP`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`), dan pemisahan kepemilikan order per pelanggan.
3. **Ketersediaan & Ketahanan Eksternal**: Proxy API Wilayah memakai cache 24 jam + fallback daftar provinsi statis; kegagalan SMTP atau API Telegram dicatat di log tanpa memblokir proses checkout.
4. **Responsivitas**: Mendukung tampilan desktop, tablet, dan mobile (`<= 768px`) dengan tabel scrollable horizontal dan navigasi drawer.

---

## 5. Model Data Inti

- `users`: Akun internal (`superadmin`, `owner`, `admin`, `kasir`) & pelanggan (`customer`), relasi `branch_id`, `user_permissions`.
- `categories` & `products`: Katalog produk dengan `tipe_produk`, `price_mode`, `price_per_m2`, `min_area_m2`, `harga_min/max/default`, `stock`, `sku`.
- `carts` & `cart_items`: Keranjang belanja pelanggan.
- `orders` & `order_items`: Pesanan manual & online lengkap dengan kolom alamat terstruktur (`shipping_province`, `shipping_regency`, `shipping_district`, `shipping_village`, `shipping_detail`), `shipping_cost`, `kurir`, `nomor_resi`, `midtrans_order_id`, `snap_token`, `stock_deducted`.
- `payments`: Riwayat pembayaran per order beserta `midtrans_transaction_id` (unik/idempoten) dan bukti transfer.
- `shipping_rates`: Master tarif pengiriman lokal aktif per kabupaten/kota (CRUD via `Pengaturan Ongkir`).
- `settings`: Termasuk `default_shipping_cost` & `default_shipping_area` yang dapat diubah admin untuk tarif ongkir nasional, serta pengaturan kontak WhatsApp.
- `branches`, `portfolios`, `home_contents`, `role_permissions`, `user_permissions`, `activity_logs`, `password_otp_codes` (OTP ter-hash + `attempts`).

---

## 6. Kriteria Keberhasilan & Rencana Verifikasi

- Seluruh skenario pada test suite PHPUnit (`AgentsMdImplementationTest`, `CatalogAndAdminTest`, `DualProductSubmoduleTest`, `OrderPaymentHardeningTest`, `PhaseOneAndTwoTest`, `SecurityHardeningTest`) berjalan hijau pada database `kaligraph_testing` — **56 tests / 270 assertions**.
- Pelanggan di provinsi mana pun di Indonesia dapat menyimpan alamat pengiriman dan melanjutkan pembayaran Midtrans tanpa ditolak 422 serta tanpa celah ongkir `Rp 0`.
- Navigasi kembali dari halaman pembayaran Midtrans mengarahkan pelanggan ke `/customer/dashboard`.
- Seluruh UI web menggunakan Bootstrap Icons secara konsisten.
