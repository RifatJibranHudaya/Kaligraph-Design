---
version: 2.1.0
name: kafa-advertising-design-system
description: >
  Sistem desain resmi aplikasi web dagang & manajemen order Kafa Advertising (Kaligraph Design).
  Mengadopsi arsitektur visual modern bergaya clean-commerce: kanvas putih (#ffffff) dan soft cloud (#f1f4f7),
  aksen cobalt primary (#0064e0) untuk CTA transaksi & pembayaran, pill-shaped 100px buttons,
  tipografi Plus Jakarta Sans, dukungan tema terang/gelap (data-theme="dark"), serta standarisasi
  ikonografi tunggal menggunakan Bootstrap Icons (v1.11.3).
---

# Kafa Advertising — Design System v2 (`DESIGN2.md`)

## 1. Tokens & Palet Warna

### 1.1 Light Mode (`:root`)
Diimplementasikan pada `resources/views/layouts/app.blade.php` dan `resources/views/layouts/guest.blade.php`:

| Token CSS | Nilai Hex | Penggunaan |
|---|---|---|
| `--primary` | `#0064e0` | Buy-now CTA, tombol aksi utama commerce, link aktif, brand badge |
| `--primary-deep` / `--primary-hover` | `#0457cb` | State hover/pressed tombol cobalt |
| `--primary-soft` | `#0091ff` | Aksen highlight lembut & callout |
| `--primary-light` | `#e7f1fe` | Latar pill portal, badge primary, highlight row |
| `--ink-button` | `#000000` | Primary button di panel admin & marketing CTA |
| `--ink-deep` / `--text-main` | `#0a1317` | Judul utama, angka harga, active pagination pill |
| `--text-body` | `#1c1e21` | Teks isi standar |
| `--text-muted` | `#5d6c7b` | Label sekunder, subtitle, helper text |
| `--text-stone` | `#8595a4` | Caption, placeholder, label de-emphasized |
| `--bg-main` | `#f1f4f7` (admin) / `#ffffff` (guest) | Latar kanvas halaman |
| `--bg-card` | `#ffffff` | Permukaan card, modal, topbar, tabel |
| `--surface-soft` | `#f1f4f7` | Thumbnail placeholder, tech-spec box, search pill, table header |
| `--bg-sidebar` | `#0a1317` | Latar sidebar navigasi admin |
| `--hairline` | `#ced0d4` | Border input form & pill tab |
| `--hairline-soft` | `#dee3e9` | Divider card, footer, dan pemisah baris |
| `--accent` | `#1876f2` | Focus ring input form |
| `--success` | `#31a24c` | Status lunas, stok tersedia, verifikasi berhasil |
| `--warning` | `#f7b928` | Promo banner, status pending/on progress |
| `--attention` | `#f2a918` | Peringatan prioritas menengah |
| `--danger` | `#e41e3f` | Error validasi, stok habis, pembatalan, tombol hapus |
| `--purple` | `#a121ce` | Badge kategori/modul |

### 1.2 Dark Mode (`[data-theme="dark"]`)
Digunakan pada panel admin dan portal pelanggan melalui atribut `data-theme="dark"`:

| Token CSS | Nilai Hex | Penggunaan |
|---|---|---|
| `--bg-main` | `#0a1317` | Kanvas gelap utama |
| `--bg-card` | `#141f26` | Permukaan card & modal mode gelap |
| `--surface-soft` | `#1a2730` | Permukaan lembut, baris hover, pill input |
| `--bg-sidebar` | `#060b0d` | Sidebar mode gelap |
| `--text-main` | `#f1f4f7` | Teks judul & konten utama |
| `--text-body` | `#dee3e9` | Teks isi |
| `--text-muted` | `#8595a4` | Teks sekunder |
| `--border-color` / `--hairline-soft` | `#243542` | Divider & border card |
| `--hairline` | `#314656` | Border input form |
| `--primary-light` | `#0a2540` | Highlight lembut mode gelap |

---

## 2. Tipografi

- **Font Utama**: `'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif` (Google Fonts, bobot `300`–`800`).
- **Font Monospace (Nota & Kode)**: `'JetBrains Mono', 'Courier New', monospace` untuk nomor order (`#ORD-00001`), nomor nota (`#PAY-00001`), SKU, dan nominal angka pada struk cetak.
- **Letter Spacing Standar**: `-0.16px` pada body, `-0.14px` pada tombol dan label kecil, `-0.3px` hingga `-0.5px` pada judul halaman & PDP title.

---

## 3. Standar Ikonografi (Bootstrap Icons)

Seluruh antarmuka web aplikasi **wajib menggunakan Bootstrap Icons v1.11.3** (`bootstrap-icons.min.css`) secara konsisten agar tampilan seragam di desktop, mobile, dan tema terang/gelap.

### 3.1 Aturan Penggunaan Ikon
- **Dilarang** menggunakan emoji Unicode (`🛒`, `📱`, `✏️`, `🗑️`, `✅`, `❌`, `📦`, `⚡`, `⚠️`, `📐`, `💬`, `⏳`) atau inline `<svg>` custom sebagai ikon tombol/badge/navigasi pada view Blade UI web.
- Gunakan kelas `.bi` dengan global alignment rule pada layout:
  ```css
  .bi {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    vertical-align: middle;
    line-height: 1;
  }
  ```
- **Pengecualian Teknis**:
  - **Template Email HTML** (`resources/views/emails/*`): Klien email (Gmail/Outlook) memblokir stylesheet webfont eksternal, sehingga menggunakan simbol teks/Unicode atau HTML murni.
  - **Pesan Teks Telegram & WhatsApp** (`TelegramService.php`, `PaymentController::sendWhatsapp`): Berupa pesan teks datar/HTML Telegram di aplikasi chat pihak ketiga.
  - **Elemen `<option>` HTML**: Browser tidak merender tag HTML di dalam `<option>`, sehingga label `<option>` menggunakan teks bersih tanpa ikon.

### 3.2 Pemetaan Ikon Standar
| Konteks UI | Kelas Bootstrap Icon |
|---|---|
| E-Commerce / Keranjang | `bi-cart3`, `bi-cart-x`, `bi-bag-check-fill` |
| Konsultasi / Pesan WA | `bi-whatsapp`, `bi-chat-dots-fill` |
| Bayar Instan / Midtrans | `bi-lightning-charge-fill`, `bi-wallet2`, `bi-qr-code`, `bi-bank`, `bi-credit-card` |
| Status Sukses / Terverifikasi | `bi-check-circle-fill`, `bi-patch-check-fill`, `bi-check-lg` |
| Status Error / Batal / Tutup | `bi-x-circle-fill`, `bi-x-octagon-fill`, `bi-x-lg` |
| Peringatan / Pending / Loading | `bi-exclamation-triangle-fill`, `bi-hourglass-split`, `bi-clock-history` |
| Kalkulator Dimensi $P \times L$ | `bi-rulers` |
| Pengiriman / Alamat / Resi | `bi-truck`, `bi-geo-alt`, `bi-geo-alt-fill`, `bi-building`, `bi-house` |
| Aksi CRUD (Edit, Hapus, Cetak, Unduh) | `bi-pencil-square`, `bi-trash3`, `bi-printer-fill`, `bi-download`, `bi-archive-fill` |
| Navigasi Kembali & Panah | `bi-arrow-left`, `bi-arrow-right`, `bi-chevron-right`, `bi-chevron-down` |
| Role / Level User | `bi-star-fill` (Superadmin), `bi-award-fill` (Owner), `bi-shield-check` (Admin), `bi-cash-stack` (Kasir), `bi-bag-heart-fill` (Pelanggan) |

---

## 4. Skala Radius, Spacing & Elevasi

### 4.1 Border Radius
- `8px` (`--radius-lg` di guest): Input form, container radio option.
- `12px`–`16px` (`--radius`): Card standar admin, alert banner, kalkulator dimensi, tech specs box.
- `24px`–`32px` (`--radius-xxl`, `--radius-xxxl`): Kartu produk katalog, galeri foto PDP, modal dialog.
- `100px` (`--radius-full`): Seluruh tombol aksi (`.btn`, `.btn-pill`, `.btn-buy-rail`), badge status, tab filter, pagination pill, dan search pill.

### 4.2 Elevasi
- **Level 0 (Flat)**: Border `1px solid var(--border-color)` tanpa shadow berat (kartu tabel & grid).
- **Level 1 (Subtle)**: `0 1px 3px rgba(10, 19, 23, 0.05)` pada topbar & card admin.
- **Level 2 (Sticky Panel)**: `rgba(20, 22, 26, 0.3) 0px 1px 4px 0px` pada panel checkout kanan PDP & summary pembayaran Midtrans.

---

## 5. Komponen Utama Aplikasi

### 5.1 Product Detail Page (PDP) Dual-Track (`/katalog/{slug}/{product}`)
- **Layout 2 Kolom (`1.15fr 0.85fr`)**: Galeri foto hero & 4 kartu jaminan di kiri; sticky purchase rail di kanan.
- **Kalkulator Dimensi $P \times L$** (tampil bila `price_mode` = `calculator_only` atau `both`):
  - Input Panjang & Lebar dalam meter (mendukung desimal koma `,` dan titik `.`).
  - Sinkronisasi estimasi luas aktual, luas hitung minimum (`min_area_m2`), dan subtotal real-time via endpoint server `POST /katalog/produk/{product}/hitung-dimensi`.
- **CTA Jalur Transaksi**:
  - **E-Commerce (`ecommerce`)**: Pemilih kuantitas + tombol cobalt/indigo *Bayar Sekarang via Midtrans* + tombol *Tanya Penjual via WhatsApp*.
  - **Pesanan Kustom (`custom_wa`)**: Tombol *Konsultasi & Pesan via WhatsApp* yang otomatis menyisipkan ukuran & estimasi biaya dari kalkulator $P \times L$.

### 5.2 Halaman Pembayaran Online Midtrans (`/customer/order/{order}/midtrans`)
- **Navbar & Navigasi Kembali**:
  - Tombol *Kembali ke Dashboard* tersedia pada seluruh status pesanan (menunggu pembayaran, lunas, maupun dibatalkan).
  - Tombol Back browser (`popstate`) diarahkan otomatis ke `/customer/dashboard` agar pelanggan tidak tersesat kembali ke form pembelian dan membuat order ganda.
- **Formulir Alamat Pengiriman Seluruh Indonesia**:
  - Dropdown bertingkat Provinsi $\rightarrow$ Kabupaten/Kota $\rightarrow$ Kecamatan $\rightarrow$ Kelurahan/Desa (API Emsifa via proxy Laravel + cache).
  - Lookup ongkos kirim otomatis tanpa batasan wilayah: area lokal Jawa Tengah (Semarang, Demak, Kudus, Jepara, Grobogan) memakai tarif khusus di tabel `shipping_rates`, sedangkan seluruh kabupaten/kota lain di Indonesia otomatis menggunakan tarif default nasional. Kedua jenis tarif ini **dapat diubah admin dari menu `Pengaturan Ongkir`** (`/settings/ongkir`) tanpa mengubah kode/konfigurasi.
- **Panel Ringkasan & Snap Trigger**:
  - Menampilkan total produk, ongkos kirim, total terbayar, sisa tagihan, tombol *Bayar Sekarang via Midtrans*, tombol *Cek / Sinkronkan Status Pembayaran*, *Kembali ke Dashboard*, dan *Batalkan Pesanan*.

### 5.3 Panel Admin & Manajemen Order
- **Sidebar Gelap Fixed (`260px`)**: Collapse ke drawer slide-over pada layar `<= 768px`.
- **Input Nominal Rupiah**: Input harga/nominal menggunakan pemisah ribuan titik (`15.000`) di frontend (`.rupiah-mask`) dan disanitasi menjadi integer murni di server (`FormRequest::prepareForValidation`).
- **Status Order Terpisah**: Tab filter submodul `Semua`, `Manual (WA & Nota)`, dan `Online (Midtrans)` dengan badge counter akurat per status (`order`, `on_progress`, `dikemas`, `dikirim`, `selesai`, `cancelled`).
- **Pengaturan Ongkos Kirim (`/settings/ongkir`)**: Halaman admin bergaya kartu dua kolom untuk menambah tarif area (nama area, kata kunci kabupaten/kota, biaya) dan mengubah tarif nasional default. Seluruh input nominal memakai mask Rupiah `15.000`; daftar tarif ditampilkan dalam tabel dengan badge status aktif/nonaktif, aksi Edit (modal), Aktifkan/Nonaktifkan, dan Hapus. Ikon navigasi menggunakan `bi-truck`.

---

## 6. Perilaku Responsif
- **Desktop (`>= 901px` / `>= 1024px`)**: Navbar horizontal penuh, sidebar fixed `260px`, grid 2–4 kolom, PDP 2 kolom dengan sticky right rail.
- **Tablet & Mobile (`<= 900px` / `<= 768px`)**: Navbar publik beralih ke tombol `MENU` + side drawer; sidebar admin menjadi off-canvas; grid runtuh menjadi 1 kolom; tabel memiliki `.table-responsive` horizontal scroll agar bebas overflow.
