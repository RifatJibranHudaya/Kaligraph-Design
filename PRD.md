# Product Requirements Document (PRD)
## Kafa Advertising — Sistem Manajemen & Katalog Reklame

| Field | Keterangan |
|---|---|
| **Nama Produk** | Kafa Advertising |
| **Jenis** | Aplikasi web manajemen bisnis advertising/reklame |
| **Versi Dokumen** | 1.0 |
| **Tanggal** | 5 Desember 2026 |
| **Status** | Living document |
| **Tech Stack** | Laravel 10, PHP 8.1+, MySQL 8, Blade + CSS kustom, DataTables, Midtrans Snap |
| **Repositori** | `KaligraphAdvertasing-app-laravel` (nama historis: Kaligraph Design) |

> Dokumen ini menggantikan `report.md` (audit situs lama) sebagai acuan produk. `README.md` menjelaskan cara menjalankan aplikasi; dokumen ini menjelaskan **apa yang harus dibangun dan mengapa**.

---

## 1. Ringkasan Eksekutif

Kafa Advertising adalah platform terpadu yang menghubungkan **katalog publik**, **portal pelanggan**, dan **back-office operasional** untuk bisnis neon box, huruf timbul, pylon sign, signage, dan bengkel las konstruksi.

Produk harus mampu menangani dua model bisnis sekaligus:

1. **Pesanan kustom** — pelanggan berkonsultasi via WhatsApp, harga berupa estimasi rentang, produksi dikerjakan berdasarkan spesifikasi.
2. **Produk siap jual (e-commerce)** — produk dengan harga tetap dan stok terbatas, dapat dibeli langsung melalui keranjang atau tombol beli langsung.

---

## 2. Latar Belakang & Masalah

Sebelumnya, operasional bisnis reklame dikelola secara terpisah: katalog di situs statis, pesanan via WhatsApp, pembayaran dicatat manual, dan stok tidak terlacak. Masalah yang muncul:

- Pelanggan tidak bisa melihat status pengerjaan pesanan.
- Staf kesulitan melacak DP, pelunasan, dan bukti transfer.
- Stok produk siap jual tidak akurat dan rawan oversell.
- Tidak ada audit trail aktivitas staf.
- Tidak ada pembatasan akses berbasis peran.
- Data pelanggan dan pesanan tersebar.

Aplikasi ini menyatukan seluruh proses tersebut dalam satu sistem.

---

## 3. Tujuan & Metrik Keberhasilan

### Tujuan
1. Menyediakan katalog publik yang dapat diakses tanpa login.
2. Memungkinkan pelanggan memesan, membayar, dan memantau pesanan secara mandiri.
3. Memusatkan pengelolaan order, pembayaran, stok, dan pelanggan untuk staf.
4. Menjaga integritas data (harga, stok, pembayaran) melalui validasi server-side.
5. Menyediakan kontrol akses berbasis peran dan audit trail.

### Metrik keberhasilan (indikatif)
| Metrik | Target |
|---|---|
| Waktu checkout | < 3 menit |
| Kesalahan stok (oversell) | 0 |
| Pesanan tanpa status jelas | 0 |
| Aktivitas admin tercatat | 100% |
| Test suite lulus | 100% |
| Waktu muat halaman katalog | < 2 detik (data normal) |

---

## 4. Ruang Lingkup

### 4.1 In Scope
- Landing page & katalog publik.
- Portofolio publik.
- Registrasi/login pelanggan dan staf.
- Reset password via OTP email.
- Portal pelanggan: dashboard, katalog, keranjang, checkout, pembayaran, tracking, pembatalan.
- Back-office: produk, kategori, portofolio, order, pembayaran, stok, pelanggan, staf, hak akses, cabang, activity log, konten landing, settings WhatsApp.
- Integrasi Midtrans Snap + webhook.
- Test suite otomatis.

### 4.2 Out of Scope (saat ini)
- Aplikasi mobile native.
- Akuntansi/ledger lengkap.
- Manajemen produksi & operasional lanjutan (controller ada, route belum aktif).
- Google OAuth (konfigurasi ada, route belum diimplementasikan).
- Multi-bahasa.
- Notifikasi push/real-time.
- Sitemap SEO otomatis (controller ada, route belum aktif).

---

## 5. Persona & Peran

| Persona | Deskripsi | Kebutuhan utama |
|---|---|---|
| **Superadmin** | Pemilik sistem | Akses penuh, kelola staf & hak akses, konfigurasi |
| **Owner** | Pemilik bisnis | Laporan, multi-cabang, order, pembayaran |
| **Admin** | Staf administrasi | Kelola produk, order, pembayaran, pelanggan |
| **Kasir** | Staf front-office | Buat order, catat pembayaran |
| **Pelanggan** | Pembeli terdaftar | Lihat katalog, pesan, bayar, tracking |
| **Guest** | Pengunjung | Lihat landing, katalog, portofolio, hubungi WhatsApp |

### 5.1 Tipe akun
- `user_type = 'admin'` → staf internal (guard `web`).
- `user_type = 'customer'` → pelanggan (guard `customer`).

### 5.2 Level staf
`superadmin`, `owner`, `admin`, `kasir` (model juga mengenal `admin_cadangan`).

---

## 6. Matriks Peran & Izin

### 6.1 Izin staf (target)
Setiap modul memiliki empat aksi: **read, create, update, delete**.

| Modul | Superadmin | Owner | Admin | Kasir |
|---|---|---|---|---|
| Dashboard | ✅ | ✅ | ✅ | ✅ |
| Produk | ✅ | ✅ | ✅ | 👁️ read |
| Kategori | ✅ | ✅ | ✅ | 👁️ read |
| Portofolio | ✅ | ✅ | ✅ | 👁️ read |
| Status order | ✅ | ✅ | ✅ | ✅ create/read/update |
| Pembayaran | ✅ | ✅ | ✅ | ✅ create/read |
| Users | ✅ | ✅ | ⚠️ terbatas | ❌ |
| Pelanggan | ✅ | ✅ | ✅ | 👁️ read |
| Hak akses | ✅ | ❌ | ❌ | ❌ |
| Cabang | ✅ | ✅ | ❌ | ❌ |
| Activity log | ✅ | ✅ | 👁️ read | ❌ |
| Home manager | ✅ | ✅ | ✅ | ❌ |
| Settings WhatsApp | ✅ | ✅ | ✅ | ❌ |

> **Status implementasi:** route saat ini hanya mengecek aksi `read` untuk seluruh CRUD. Penegakan `create/update/delete` masih menjadi pekerjaan (lihat §13).

### 6.2 Izin pelanggan (target)
Dikelola global per level pelanggan:

| Fitur | Kode | Deskripsi |
|---|---|---|
| Buat & checkout pesanan | `cust_create_order` | Membuat pesanan online |
| Tracking progres | `cust_order_tracking` | Melihat status pengerjaan |
| Upload bukti bayar | `cust_payment_confirm` | Konfirmasi pembayaran manual |
| Lihat katalog | `cust_catalog_view` | Melihat katalog & estimasi |
| Riwayat pesanan | `cust_order_history` | Melihat arsip transaksi |
| Unduh invoice | `cust_download_invoice` | Cetak/unduh nota |

> **Status implementasi:** UI pengaturan tersedia, tetapi pengecekan izin belum diterapkan di route/controller pelanggan.

---

## 7. Alur Bisnis Utama

### 7.1 Katalog & tipe produk
```
Pengunjung → Landing/Katalog → Pilih kategori → Detail produk
                                              ├─ custom_wa  → CTA WhatsApp (konsultasi)
                                              └─ ecommerce  → Keranjang / Beli Langsung
```

**Aturan:**
- Produk `custom_wa` menampilkan rentang harga (`harga_min`–`harga_max`) dan CTA WhatsApp.
- Produk `ecommerce` menampilkan harga tetap (`harga_default`), stok, dan tombol beli.
- Hanya produk `is_active = true` yang tampil di katalog publik.

### 7.2 Checkout keranjang
```
Pelanggan login → Tambah ke keranjang → Checkout
   → Validasi stok (lockForUpdate)
   → Hitung total di server
   → Buat Order + OrderItem
   → Potong stok
   → Tandai stock_deducted = true
   → Kosongkan keranjang
   → Arahkan ke detail order / pembayaran
```

### 7.3 Beli langsung (instant buy)
```
Pelanggan klik "Beli Langsung"
   → Validasi stok
   → Buat Order + OrderItem (stock_deducted = false)
   → Buat Snap Token Midtrans
   → Pembayaran sukses (webhook) → potong stok → stock_deducted = true
```

### 7.4 Pembayaran manual
```
Pelanggan upload bukti → Status pending
   → Staf verifikasi → Status verified
   → Stok dipotong (jika belum)
   → Nota dapat dicetak
```

### 7.5 Pembayaran Midtrans
```
Order → Snap Token → Pelanggan bayar di Snap
   → Midtrans mengirim webhook
   → Verifikasi signature SHA-512
   → Catat Payment
   → Potong stok (jika belum)
   → payment_status = verified
```

### 7.6 Status order
```
order → on_progress → selesai
   └──────────────→ cancelled (stok dikembalikan jika sudah dipotong)
```

### 7.7 Pembatalan
- Pelanggan hanya dapat membatalkan order miliknya yang **belum dibayar** dan **belum selesai**.
- Staf dapat mengubah status ke `cancelled`.
- Stok dikembalikan hanya jika `stock_deducted = true`.

### 7.8 Multi-cabang
- Setiap staf dapat ditugaskan ke satu cabang.
- Owner/superadmin dapat berpindah cabang aktif (disimpan di session).
- **Target:** data produksi, stok, dan order dibatasi berdasarkan cabang aktif.
- **Kondisi saat ini:** pembatasan baru ada di modul produksi & stok yang belum ter-routing; order dan produk belum difilter per cabang.

### 7.9 Activity log
- Setiap aksi penting dicatat: login/logout, CRUD, verifikasi pembayaran, perubahan hak akses.
- Log dapat difilter, diexport CSV, dan diarsipkan otomatis saat mencapai ambang 10.000 baris.

---

## 8. Functional Requirements

Legenda status: ✅ selesai · ⚠️ sebagian · ❌ belum.

### 8.1 Publik

| ID | Requirement | Status |
|---|---|---|
| PUB-01 | Landing page menampilkan hero, kategori aktif, keunggulan, cabang, dan CTA WhatsApp | ✅ |
| PUB-02 | Katalog menampilkan seluruh kategori aktif beserta jumlah produk | ✅ |
| PUB-03 | Halaman kategori menampilkan produk aktif, filter tipe, dan pencarian | ✅ |
| PUB-04 | Detail produk menampilkan foto, deskripsi, harga, stok (e-commerce), produk terkait | ✅ |
| PUB-05 | Detail produk memvalidasi slug kategori & status aktif produk | ⚠️ |
| PUB-06 | Portofolio publik dengan filter kategori | ✅ |
| PUB-07 | Nomor & pesan WhatsApp dapat dikonfigurasi dari back-office | ✅ |
| PUB-08 | Halaman 404 kustom dan meta SEO (description, OG, canonical, sitemap) | ❌ |

### 8.2 Autentikasi

| ID | Requirement | Status |
|---|---|---|
| AUTH-01 | Portal pilihan login (pelanggan/staf) | ✅ |
| AUTH-02 | Login staf menggunakan username/email + password | ✅ |
| AUTH-03 | Login pelanggan menggunakan email/username + password | ✅ |
| AUTH-04 | Registrasi pelanggan otomatis `level = customer` | ✅ |
| AUTH-05 | Reset password via OTP 6 digit (berlaku 10 menit) | ✅ |
| AUTH-06 | Rate limiting login, OTP, registrasi | ⚠️ (definisi ganda) |
| AUTH-07 | OTP disimpan ter-hash & verifikasi dibatasi jumlah percobaan | ❌ |
| AUTH-08 | Respons lupa password tidak membocorkan status email | ❌ |

### 8.3 Portal Pelanggan

| ID | Requirement | Status |
|---|---|---|
| CUST-01 | Dashboard menampilkan katalog, filter, dan riwayat pesanan milik sendiri | ✅ |
| CUST-02 | Pelanggan dapat mengubah profil (username, email, phone) | ✅ |
| CUST-03 | Pelanggan hanya dapat mengakses order miliknya (anti-IDOR) | ✅ |
| CUST-04 | Pelanggan dapat membatalkan order yang belum dibayar | ✅ |
| CUST-05 | Pelanggan dapat mengunggah bukti pembayaran | ✅ |
| CUST-06 | Pelanggan dapat melihat rincian pembayaran & mengunggah bukti | ✅ |
| CUST-07 | Pelanggan dapat mencetak nota sendiri | ❌ (nota hanya tersedia untuk staf) |
| CUST-08 | Izin fitur `cust_*` ditegakkan | ❌ |

### 8.4 Keranjang & Checkout

| ID | Requirement | Status |
|---|---|---|
| CART-01 | Tambah produk e-commerce ke keranjang | ✅ |
| CART-02 | Ubah jumlah / hapus item (validasi kepemilikan) | ✅ |
| CART-03 | Harga & total dihitung ulang di server | ✅ |
| CART-04 | Checkout memvalidasi stok dengan `lockForUpdate` | ✅ |
| CART-05 | Checkout memotong stok & menandai `stock_deducted` | ✅ |
| CART-06 | Keranjang dikosongkan setelah checkout | ✅ |
| CART-07 | Checkout gagal jika stok tidak mencukupi | ✅ |
| CART-08 | Instant buy membuat order + Snap token | ✅ |

### 8.5 Pembayaran

| ID | Requirement | Status |
|---|---|---|
| PAY-01 | Staf mencatat pembayaran DP/pelunasan | ✅ |
| PAY-02 | Pembayaran tidak boleh melebihi sisa tagihan | ✅ |
| PAY-03 | Staf memverifikasi/menolak bukti pembayaran | ✅ |
| PAY-04 | Nota dapat dicetak/diunduh | ✅ |
| PAY-05 | Webhook Midtrans memverifikasi signature | ✅ |
| PAY-06 | Callback sukses dari klien tidak boleh menjadi sumber verifikasi | ⚠️ (perlu hardening) |
| PAY-07 | Stok tidak boleh minus saat pembayaran | ✅ |

### 8.6 Back Office

| ID | Requirement | Status |
|---|---|---|
| ADM-01 | Dashboard ringkasan order, pendapatan, produk, kategori | ✅ |
| ADM-02 | CRUD produk (custom WA & e-commerce) + upload foto | ✅ |
| ADM-03 | CRUD kategori + upload cover | ✅ |
| ADM-04 | CRUD portofolio + upload foto | ✅ |
| ADM-05 | Buat order manual + autocomplete pelanggan | ✅ |
| ADM-06 | Ubah status order | ✅ |
| ADM-07 | Manajemen staf & pelanggan | ⚠️ (otorisasi perlu diperketat) |
| ADM-08 | Matriks hak akses staf | ⚠️ (UI ada, penegakan aksi belum) |
| ADM-09 | Hak akses level pelanggan | ❌ (UI saja) |
| ADM-10 | Multi-cabang + Google Maps | ✅ (CRUD & peta; pembatasan data per cabang ⚠️) |
| ADM-11 | Activity log + export + archive | ✅ |
| ADM-12 | Home manager (konten landing) | ✅ |
| ADM-13 | Settings WhatsApp | ✅ |
| ADM-14 | Penyesuaian stok cepat dari halaman produk (tercatat di activity log) | ✅ |
| ADM-15 | Modul produksi, operasional, stok, sitemap ter-routing | ❌ |

---

## 9. Non-Functional Requirements

### 9.1 Keamanan
- Password di-hash (bcrypt/argon).
- CSRF protection aktif; pengecualian hanya untuk webhook Midtrans.
- Security headers: CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`.
- Rate limiting pada login, OTP, registrasi, checkout, upload.
- Otorisasi berbasis guard, role, permission, dan policy.
- Webhook Midtrans diverifikasi dengan signature SHA-512.
- Tidak menampilkan detail exception internal ke pengguna.
- Upload file divalidasi tipe & ukuran, disimpan dengan nama acak.

### 9.2 Performa
- Query daftar menggunakan pagination/limit.
- DataTables untuk tabel admin.
- Activity log diarsipkan otomatis pada 10.000 baris.
- CSS/JS dimuat inline dan via CDN (jQuery, DataTables, Bootstrap Icons); Vite tersedia tetapi belum dipakai di view.

### 9.3 UX & Aksesibilitas
- Responsif (mobile, tablet, desktop).
- Navigasi konsisten (side drawer di halaman publik).
- Pesan sukses/error yang jelas.
- Target: WCAG 2.1 AA (audit masih diperlukan).

### 9.4 SEO
- Title dinamis per halaman.
- Target: meta description, Open Graph, Twitter Card, canonical, sitemap, structured data.

### 9.5 Kompatibilitas
- Browser modern: Chrome, Edge, Firefox, Safari.
- PHP 8.1+, MySQL 8+.

### 9.6 Maintainability
- Pemisahan controller/service/model.
- Test suite terisolasi (SQLite in-memory).
- Dokumentasi README + PRD.

---

## 10. Aturan Bisnis (Business Rules)

| ID | Aturan |
|---|---|
| BR-01 | Harga dan total **selalu** dihitung di server; input harga dari klien diabaikan. |
| BR-02 | Produk `custom_wa` tidak dapat dibeli via keranjang; hanya konsultasi WhatsApp. |
| BR-03 | Produk `ecommerce` wajib memiliki stok; pembelian melebihi stok ditolak. |
| BR-04 | Checkout keranjang memotong stok saat order dibuat dan menandai `stock_deducted = true`. |
| BR-05 | Instant buy memotong stok saat pembayaran sukses. |
| BR-06 | Pembatalan mengembalikan stok hanya jika `stock_deducted = true`. |
| BR-07 | Order yang sudah `verified` atau `selesai` tidak dapat dibatalkan pelanggan. |
| BR-08 | Pembayaran tidak boleh melebihi sisa tagihan. |
| BR-09 | Status order hanya boleh berpindah sesuai alur yang ditetapkan. |
| BR-10 | Hanya superadmin yang boleh membuat/mengubah akun superadmin. |
| BR-11 | Setiap perubahan data penting dicatat di activity log. |
| BR-12 | **Target:** data cabang dibatasi sesuai cabang aktif staf (saat ini baru modul produksi/stok yang belum ter-routing). |

---

## 11. Model Data Ringkas

| Entitas | Fungsi | Relasi utama |
|---|---|---|
| `users` | Staf & pelanggan | branch, orders, permissions |
| `branches` | Cabang/showroom | users, orders |
| `categories` | Kategori produk | products |
| `products` | Produk (custom/e-commerce) | category, order_items, cart_items |
| `orders` | Pesanan | user, branch, items, payments |
| `order_items` | Rincian pesanan | order, product |
| `payments` | Pembayaran | order, user |
| `carts` / `cart_items` | Keranjang pelanggan | user, product |
| `portfolios` | Portofolio proyek | category |
| `home_content` | Konten landing page | — |
| `production` | Data produksi | user, branch, editor |
| `operational` | Data operasional | user |
| `stock_records` | Riwayat stok | user, branch |
| `user_permissions` | Izin per staf | user |
| `role_permissions` | Izin global per role | — |
| `activity_logs` | Audit trail | user |
| `settings` | Konfigurasi aplikasi | — |
| `password_otp_codes` | OTP reset password | — |

---

## 12. Acceptance Criteria

### AC-01 — Harga dihitung di server
**Given** pelanggan menambahkan produk seharga Rp 500.000 sebanyak 2 ke keranjang  
**When** pelanggan checkout  
**Then** total order = Rp 1.000.000, terlepas dari nilai harga yang dikirim klien.

### AC-02 — Stok dipotong & dikembalikan
**Given** stok produk = 10 dan pelanggan checkout 2 unit  
**When** checkout berhasil  
**Then** stok = 8 dan `stock_deducted = true`  
**When** order dibatalkan  
**Then** stok = 10 dan `stock_deducted = false`.

### AC-03 — Tidak boleh oversell
**Given** stok produk = 1 dan order meminta 3 unit  
**When** sistem memproses pengurangan stok  
**Then** transaksi ditolak dengan pesan stok tidak mencukupi dan stok tetap 1.

### AC-04 — Webhook Midtrans
**Given** notifikasi Midtrans dengan signature valid dan status `settlement`  
**When** webhook diterima  
**Then** payment dicatat, stok dipotong, dan `payment_status = verified`.  
**Given** signature tidak valid  
**Then** notifikasi ditolak.

### AC-05 — Anti-IDOR pelanggan
**Given** pelanggan A login  
**When** A mengakses order milik pelanggan B  
**Then** akses ditolak (403/redirect) dan data B tidak tampil.

### AC-06 — Permission aksi
**Given** staf dengan izin `read` saja pada modul produk  
**When** staf mengirim request `POST/PUT/DELETE`  
**Then** request ditolak (403).

### AC-07 — Test terisolasi
**Given** database development berisi data  
**When** `php artisan test` dijalankan  
**Then** seluruh test berjalan di SQLite in-memory dan database development tidak berubah.

---

## 13. Risiko & Isu Diketahui

| ID | Risiko | Dampak | Mitigasi |
|---|---|---|---|
| R-01 | Callback sukses Midtrans dari klien dipercaya | Pembayaran bisa dipalsukan | Hapus/verifikasi ke API Midtrans; jadikan webhook satu-satunya sumber |
| R-02 | Permission aksi staf tidak ditegakkan | Staf read-only bisa mengubah data | Tambahkan aksi pada middleware `permission:fitur,aksi` |
| R-03 | Izin `cust_*` hanya UI | Toggle tidak berefek | Terapkan di route pelanggan atau hapus UI |
| R-04 | Privilege escalation via manajemen user | Akun bisa naik ke superadmin | Batasi assign role & lindungi akun superadmin |
| R-05 | IDOR pada `PelangganController` | Data pelanggan lain bisa diubah/dihapus | Scope query ke `user_type=customer` + policy |
| R-06 | Email enumeration & OTP plaintext | Akun bisa diserang | Respons generik, hash OTP, batasi percobaan |
| R-07 | Rate limiter terdefinisi ganda | Limit tidak konsisten | Satukan di satu service provider |
| R-08 | Controller produksi/operasional/stok/sitemap belum ter-routing | Fitur tidak dapat diakses | Daftarkan route + permission atau hapus |
| R-09 | Detail katalog memakai ID, slug diabaikan | SEO & akses produk nonaktif | Bind by slug + validasi kategori/status |

---

## 14. Roadmap

### P0 — Sebelum produksi
1. Hardening pembayaran Midtrans (R-01).
2. Penegakan permission aksi staf (R-02).
3. Perbaikan otorisasi user/pelanggan (R-04, R-05).
4. Test suite terisolasi (selesai).

### P1 — Sprint berikutnya
5. Penegakan izin `cust_*` (R-03).
6. Hash OTP & anti-enumerasi email (R-06).
7. Satukan rate limiter (R-07).
8. Validasi slug & status produk di detail katalog (R-09).
9. Seed permission default untuk owner/kasir.

### P2 — Pengembangan
10. Aktifkan modul produksi/operasional/stok/sitemap (R-08).
11. SEO: meta description, OG, canonical, sitemap.
12. Audit aksesibilitas & SRI untuk CDN.
13. Laporan analitik lanjutan.

---

## 15. Glosarium

| Istilah | Definisi |
|---|---|
| **custom_wa** | Produk pesanan kustom yang diproses via konsultasi WhatsApp |
| **ecommerce** | Produk siap jual dengan harga tetap dan stok |
| **stock_deducted** | Flag yang menandakan stok order sudah dipotong |
| **DP** | Down payment / uang muka |
| **Sisa tagihan** | Total order dikurangi total pembayaran |
| **Snap** | Halaman pembayaran Midtrans |
| **Webhook** | Notifikasi server-ke-server dari Midtrans |
| **Guard** | Mekanisme autentikasi Laravel (`web` / `customer`) |
| **Policy** | Aturan otorisasi per model di Laravel |

---

*Dokumen ini bersifat hidup dan diperbarui seiring perkembangan produk. Untuk instruksi instalasi dan struktur teknis, lihat [`README.md`](README.md).*
