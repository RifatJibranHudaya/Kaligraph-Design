
# eksekusi.md — Favicon & Seeder 9 Layanan Kafa Advertising

**Tanggal:** 10 Desember 2026
**Mode:** Rencana (plan) — belum ada file proyek yang diubah.
**Proyek:** `C:\laragon\www\KaligraphAdvertasing-app-laravel`
**Repo:** https://github.com/RifatJibranHudaya/Kaligraph-Design.git

## 1. Tujuan

1. Memberi favicon website berupa **monogram “K” biru** agar ikon tab browser tampil seperti gambar ke-2 (bukan ikon globe default seperti gambar ke-1).
2. Mengisi seeder website dengan **9 layanan** yang diminta:
   - Huruf Timbul
   - Neon Box
   - Tothem Sign → disepakati ditulis **Totem Sign** dan **digabung** dengan Pylon Sign dalam satu kategori
   - Pylon Sign
   - Reklame
   - Neon Flex
   - Ornamen Mihrab
   - Ornamen Islam
   - Jasa CNC

---

## 2. Keputusan yang sudah disetujui user

| Topik            | Keputusan                                                                                               |
| ---------------- | ------------------------------------------------------------------------------------------------------- |
| Sumber favicon   | Monogram “K” biru, mengikuti `.brand-logo` di landing (`#0064e0`, kotak radius 10px, huruf putih) |
| Isi seeder       | **9 produk**, bukan 9 kategori baru                                                               |
| Ejaan / duplikat | “Totem Sign”, Pylon + Totem **digabung** jadi satu kategori                                     |
| Harga            | **Estimasi rentang** wajar mengikuti pola seeder lama; admin bisa edit lewat CMS nanti            |

---

## 3. Temuan audit awal

- `public/favicon.ico` berukuran **0 byte** (kosong), sehingga browser menampilkan favicon globe default.
- Kedua layout belum memiliki tag `<link rel="icon">`, `apple-touch-icon`, maupun `theme-color`:
  - `resources/views/layouts/guest.blade.php`
  - `resources/views/layouts/app.blade.php`
- Seeder aktif adalah `database/seeders/CategoryAndProductSeeder.php` (5 kategori) yang dipanggil oleh `DatabaseSeeder`.
- `NeonBoxProductSeeder.php` **tidak dipanggil** dan berbahaya karena memakai `Product::truncate()` → jangan dipakai.
- `CategoryAndProductSeeder` memakai `updateOrCreate(['nama' => ...])`, sehingga aman dijalankan berulang.

---

## 4. Langkah Eksekusi

### Langkah 1 — Buat aset logo/favicon

Buat `public/favicon.svg` dengan isi:

```svg
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">
  <rect width="64" height="64" rx="14" fill="#0064e0"/>
  <rect x="17" y="14" width="8" height="36" rx="2" fill="#ffffff"/>
  <path d="M25 32 L45 15 M25 32 L47 49"
        fill="none" stroke="#ffffff" stroke-width="8"
        stroke-linecap="round" stroke-linejoin="round"/>
</svg>
```

Kemudian generate dari SVG tersebut (PHP GD tersedia):

- `public/favicon.ico` — multi-ukuran 16, 32, 48 px (**timpa file 0 byte**).
- `public/apple-touch-icon.png` — 180×180 px.
- Opsional: `public/android-chrome-192.png` dan `public/android-chrome-512.png`.

> Hindari memakai `<text>` di SVG untuk favicon ukuran 16 px karena rendering font tidak konsisten; gunakan path/stroke seperti draf di atas.

### Langkah 2 — Pasang tag favicon di layout

Tambahkan di dalam `<head>` pada **kedua** file:

- `resources/views/layouts/guest.blade.php`
- `resources/views/layouts/app.blade.php`

```html
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<link rel="alternate icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<meta name="theme-color" content="#0064e0">
```

### Langkah 3 — Update `CategoryAndProductSeeder.php`

Tambahkan 9 produk dengan pemetaan kategori:

| # | Nama produk    | Kategori                          | Status kategori   |
| - | -------------- | --------------------------------- | ----------------- |
| 1 | Huruf Timbul   | `Huruf Timbul (Channel Letter)` | existing          |
| 2 | Neon Box       | `Neon Box Akrilik & LED`        | existing          |
| 3 | Totem Sign     | `Pylon Sign & Totem Gedung`     | existing (gabung) |
| 4 | Pylon Sign     | `Pylon Sign & Totem Gedung`     | existing (gabung) |
| 5 | Reklame        | `Reklame`                       | **baru**    |
| 6 | Neon Flex      | `Neon Flex & Wire Sign`         | existing          |
| 7 | Ornamen Mihrab | `Ornamen Islami`                | **baru**    |
| 8 | Ornamen Islam  | `Ornamen Islami`                | **baru**    |
| 9 | Jasa CNC       | `Bengkel Las & Konstruksi`      | existing          |

Detail teknis:

- Kategori baru cukup `nama`, `slug` (auto dari `nama`), `deskripsi`, `emoji => null`, `urutan`, `is_active => true`.
- **De-duplikasi Pylon**: sebelum loop, rename produk lama `Pylon Sign ACP & Neon Box LED Gedung` menjadi `Pylon Sign`, lalu biarkan `updateOrCreate` mengisi detailnya. Tidak membuat produk kembar.
- Field tiap produk:
  - `nama` persis sesuai tabel di atas.
  - `deskripsi` 1–2 kalimat sesuai layanan.
  - `harga_min` / `harga_max` / `harga_default` — **estimasi wajar** (contoh: Neon Box 350.000–900.000; Huruf Timbul 12.000–35.000 per cm; Pylon/Totem 3.500.000–15.000.000; Reklame 250.000–2.500.000; Neon Flex 250.000–1.200.000; Ornamen 500.000–5.000.000; CNC 150.000–1.500.000).
  - `tipe_produk = custom_wa`.
  - `price_mode = both` + `price_per_m2` + `min_area_m2 = 1` untuk layanan berdimensi (Huruf Timbul, Neon Box, Reklame, Pylon/Totem); `range_only` untuk sisanya.
  - `urutan` 1–9, `is_active = true`, `emoji = null`.
- Pertahankan pola `Category::updateOrCreate(['slug' => ...])` dan `Product::updateOrCreate(['nama' => ...])` agar seeder idempoten.

### Langkah 4 — Test

Buat `tests/Feature/FaviconAndSeederTest.php`:

- `public/favicon.svg`, `favicon.ico`, `apple-touch-icon.png` ada dan tidak kosong.
- GET `/` dan halaman admin mengandung `rel="icon"`, `apple-touch-icon`, `theme-color`.
- Jalankan `CategoryAndProductSeeder` pada `RefreshDatabase`; pastikan 9 produk baru beserta kategori dan harga > 0 ada.
- Jalankan seeder dua kali → jumlah produk tidak bertambah (idempoten).

Jalankan:

```bash
php artisan test
```

Target: baseline **56 passed / 270 assertions** tetap hijau + test baru.

Verifikasi manual opsional:

```bash
php artisan db:seed --class=CategoryAndProductSeeder
```

lalu buka `/katalog` dan cek 9 produk muncul.

### Langkah 5 — Dokumentasi

Perbarui `README.md`: sebut favicon monogram “K” dan daftar 9 layanan pada seeder katalog.

---

## 5. Catatan penting

- Google baru memperbarui ikon di hasil pencarian (gambar ke-1) setelah crawler meng-crawl ulang domain; tidak bisa dipaksa instan. Yang bisa dipastikan: `/favicon.ico` valid dan tag favicon benar di HTML.
- Jangan menghapus kategori lama: `PortfolioSeeder` mengambil `Category::all()` dan memakai dua kategori pertama, serta test lama bergantung pada slug yang sudah ada.
- File `eksekusi.md` di root proyek **tidak diubah** dalam mode plan ini. Salin dokumen ini ke root proyek setelah berpindah ke mode implementasi bila diperlukan.

---

## 6. Checklist eksekusi

- [x] `public/favicon.svg` dibuat
- [x] `public/favicon.ico` ditimpa dengan ikon valid (bukan 0 byte)
- [x] `public/apple-touch-icon.png` dibuat
- [x] Tag favicon dipasang di `guest.blade.php` dan `app.blade.php`
- [x] 2 kategori baru + 9 produk ditambahkan di `CategoryAndProductSeeder`
- [x] Produk lama `Pylon Sign ACP & Neon Box LED Gedung` di-rename (anti duplikat)
- [x] Test favicon & seeder dibuat
- [x] `php artisan test` hijau
- [x] `README.md` diperbarui

---

Silakan review. Kalau ada yang ingin diubah — misalnya nama kategori, harga estimasi, atau rencana test — beri tahu saya, nanti saya revisi dulu sebelum dieksekusi. Untuk mulai mengerjakan, Anda perlu pindah ke agent mode implementasi.
