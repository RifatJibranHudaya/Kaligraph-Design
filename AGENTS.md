```markdown
# AGENTS.md — Panduan Arsitektur, Standar Fitur & Instruksi Eksekusi

> **Dokumen ini adalah satu-satunya acuan eksekusi untuk AI Agent, Developer, dan Pemilik Proyek.**  
> Berisi tujuan bisnis aktual, temuan masalah teknis & inkonsistensi fitur yang harus dibenahi, spesifikasi fitur baru yang harus dibangun, peta arsitektur, serta instruksi kerja langsung untuk eksekusi kode.

---

## 1. Tujuan Bisnis & Ringkasan Status Proyek

### 1.1 Tujuan Utama Sistem
Aplikasi ini adalah **website dagang sekaligus sistem pencatatan dan pemantauan order** dengan **dua jalur transaksi yang terpisah tegas**[cite: 1]:
1. **Jalur Order Manual (Pekerjaan Kustom / Advertising)**:
   - Digunakan untuk mencatat dan memantau pekerjaan manual (seperti Neon Box, Signage, Huruf Timbul, Banner/Cetak kustom)[cite: 1].
   - Mendukung pencatatan ukuran/spesifikasi, konsultasi/alur manual, pembayaran bertahap (DP & pelunasan), serta pemantauan status pengerjaan (*Order Baru* $\rightarrow$ *Sedang Dikerjakan* $\rightarrow$ *Selesai*)[cite: 1].
2. **Jalur Order Online (Produk Non-Advertising)**:
   - Digunakan khusus untuk menjual produk siap kirim di luar kategori advertising melalui pembayaran gateway otomatis (**Midtrans Snap**)[cite: 1].
   - Fokus pada alur pencatatan dan pemantauan transaksi online yang rapi, jelas statusnya, dan tervalidasi ongkirnya[cite: 1].

### 1.2 Stack & Baseline Test Otomatis
- **Framework**: Laravel 10 (PHP 8.2+ / MySQL pada Laragon Windows)[cite: 1]
- **Baseline Test Otomatis**: **41 Tests Passed (188 Assertions)** — `Duration: ~51s`[cite: 1]
  - `Tests\Unit\ExampleTest`: 1 passed[cite: 1]
  - `Tests\Feature\CatalogAndAdminTest`: 19 passed[cite: 1]
  - `Tests\Feature\DualProductSubmoduleTest`: 10 passed[cite: 1]
  - `Tests\Feature\ExampleTest`: 1 passed[cite: 1]
  - `Tests\Feature\OrderPaymentHardeningTest`: 7 passed[cite: 1]
  - `Tests\Feature\PhaseOneAndTwoTest`: 3 passed[cite: 1]

---

## 2. Masalah & Inkonsistensi yang Wajib Dibenahi

### 2.1 Inkonsistensi Format Input & Tampilan Rupiah
- **Masalah**: Terdapat ketidakkonsistenan format angka pada form input (misalnya form yang meminta atau menampilkan `150000` tanpa pemisah ribuan, padahal format Rupiah seharusnya tampil `15.000` atau `150.000`). Ini rawan menyebabkan kesalahan input nominal oleh admin maupun pengguna.
- **Perbaikan Wajib**:
  - Terapkan format input Rupiah dengan pemisah ribuan titik (`.`), contoh `15.000`, secara seragam pada input nominal uang di frontend.
  - Sanitasi nilai input di backend menjadi integer murni (`15000`) sebelum validasi numerik, kalkulasi, maupun penyimpanan ke database.

### 2.2 Pemisahan Jalur & Konsistensi Status Order
- **Masalah**: Penyatuan alur pekerjaan manual dan produk online dalam satu tabel `orders` berisiko memicu tabrakan status (`order`, `on_progress`, `dikemas`, `dikirim`, `selesai`, `cancelled`), keranjang campuran yang mendegradasi alur secara tidak transparan, serta kalkulasi badge/filter tab yang keliru pada dashboard pemantauan[cite: 1].
- **Perbaikan Wajib**:
  - Jaga pemisahan alur dan status antara **Order Manual** dan **Order Online** agar tidak saling menimpa pada filter tab, badge counter, maupun transisi status[cite: 1].
  - Pastikan perilaku checkout untuk produk non-advertising dan pencatatan pekerjaan manual tidak saling merusak alur masing-masing.

### 2.3 Order Manual Tanpa Rincian Item ("Phantom Orders")
- **Masalah**: Pembuatan order dari sisi admin (`StatusOrderController::store` & `OrderService::createFromAdmin`) dapat menghasilkan record `orders` dengan nominal bebas tanpa baris item pada `order_items`, sehingga rincian pekerjaan, nota, dan rekap tidak terstruktur[cite: 1].
- **Perbaikan Wajib**:
  - Pastikan setiap order manual memiliki rincian item/pekerjaan terstruktur (nama produk/pekerjaan, ukuran jika berbasis dimensi, qty, harga satuan, dan subtotal) agar pencatatan dan pemantauan order konsisten.

### 2.4 Alur Checkout Terbalik & Celah Ongkir Rp 0 di Luar Area Layanan
- **Masalah**:
  - Pada alur pembayaran online, order dapat terbuat sebelum alamat pengiriman divalidasi, sehingga berpotensi menyisakan order tanpa alamat atau mengubah nilai tagihan setelah record order dibuat[cite: 1].
  - Di `MidtransController::saveShippingAddress()`, jika kabupaten/kota berada di luar area layanan aktif (`ShippingRate::findByRegencyName()` mengembalikan `null`), `$shippingCost` jatuh menjadi `0` dan proses tetap berlanjut ke Snap Token[cite: 1].
- **Perbaikan Wajib**:
  - Validasi alamat dan ongkos kirim sebelum transaksi/Snap Token diproses.
  - Tolak wilayah di luar jangkauan dengan HTTP `422` dan jangan pernah meloloskan ongkir `Rp 0` secara diam-diam untuk area yang tidak ter-cover[cite: 1].

### 2.5 Pengembalian Stok & Penanganan Order Kedaluwarsa
- **Masalah**: Pengurangan stok saat order dibuat dan ketergantungan pada cron CLI `orders:expire-unpaid` (setiap 5 menit) dapat membuat order menggantung atau stok tidak kembali jika scheduler tidak berjalan di lingkungan lokal/hosting[cite: 1].
- **Perbaikan Wajib**:
  - Pastikan pengembalian stok bersifat idempoten di dalam `DB::transaction()` dengan `lockForUpdate()`.
  - Sediakan pengecekan kedaluwarsa saat order diakses/disinkronkan selain mengandalkan scheduler CLI.

---

## 3. Fitur Baru yang Harus Diimplementasikan

### 3.1 Manajemen Produk: Pilihan Tampilan Harga (Kalkulator $P \times L$ & Range Harga)
Di halaman **Manajemen Produk**, sediakan pengaturan mode tampilan harga per produk (khususnya untuk produk manual/kustom) dengan pilihan:
1. **`range_only` (Range Harga)**: Menampilkan kisaran harga minimum – maksimum (contoh: `Rp 500.000 – Rp 2.500.000`).
2. **`calculator_only` (Kalkulator Dimensi)**: Menampilkan kalkulator berdasarkan panjang ($P$) dan lebar ($L$) dalam meter—contoh: panjang `1` meter dan lebar `0,5` meter menghasilkan luas `0,5` $\text{m}^2$ dikalikan tarif per $\text{m}^2$.
3. **`both` (Kalkulator + Range Harga)**: Menampilkan kisaran harga sekaligus kalkulator dimensi $P \times L$ agar pengguna/admin bisa melihat estimasi rentang dan menghitung ukuran tertentu.

**Ketentuan Eksekusi Fitur Ini**:
- Mendukung input desimal menggunakan koma (`,`) maupun titik (`.`), misalnya `0,5` atau `0.5`.
- Mendukung aturan luas minimum (jika ditetapkan pada produk, misal minimum $1\text{ m}^2$).
- Kalkulasi di frontend hanya untuk pratinjau; **perhitungan akhir wajib dihitung ulang di backend** menggunakan data produk dari database.

### 3.2 Notifikasi Order Masuk ke Channel Telegram
- **Kebutuhan**: Setiap ada order baru masuk—baik dari **Order Manual** maupun **Order Online**—kirimkan ringkasan order otomatis ke **Channel Telegram**.
- **Ketentuan Eksekusi Fitur Ini**:
  - Integrasikan melalui `App\Services\OrderNotifier` menggunakan konfigurasi channel Telegram (`TELEGRAM_CHANNEL_ID`, misal `-100xxxxxxxxxx` atau `@username_channel`, dengan bot sudah dijadikan admin channel).
  - Sertakan informasi inti order: jalur order (`MANUAL` / `ONLINE`), kode order, nama pelanggan, rincian item/ukuran, total/nominal, status pembayaran/order, dan link detail order di admin.
  - Bungkus pemanggilan notifikasi dengan `try-catch` (dan log error jika gagal) agar gangguan jaringan ke Telegram tidak membatalkan transaksi database order.

---

## 4. Peta Arsitektur Sistem

### 4.1 Skema Database & Relasi Kunci

```mermaid
erDiagram
    users ||--o{ orders : "places (user_id)"
    users ||--o{ payments : "records/pays (user_id)"
    branches ||--o{ orders : "assigned (branch_id)"
    categories ||--o{ products : "contains (category_id)"
    products ||--o{ order_items : "referenced (product_id)"
    products ||--o{ cart_items : "referenced (product_id)"
    carts ||--o{ cart_items : "contains (cart_id)"
    users ||--o| carts : "owns (user_id)"
    orders ||--o{ order_items : "has (order_id)"
    orders ||--o{ payments : "receives (order_id)"
    shipping_rates {
        string area_name
        string regency_keyword
        int biaya_kirim
        bool is_active
    }
```

### 4.2 Diagram Alur Status Order (2 Jalur Terpisah)

```mermaid
stateDiagram-v2
    [*] --> OrderManual: Catat Order Manual
    [*] --> OrderOnline: Checkout Order Online

    state "Jalur Order Manual" as JalurManual {
        OrderManual: Order Baru / Menunggu DP
        OnProgress: Sedang Dikerjakan
        SelesaiManual: Selesai
        OrderManual --> OnProgress: Mulai Dikerjakan / Verifikasi DP
        OnProgress --> SelesaiManual: Pekerjaan Selesai
    }

    state "Jalur Order Online" as JalurOnline {
        OrderOnline: Menunggu Pembayaran
        Dikemas: Perlu Dikemas
        Dikirim: Sedang Dikirim
        SelesaiOnline: Selesai
        OrderOnline --> Dikemas: Pembayaran Terkonfirmasi
        Dikemas --> Dikirim: Input Resi
        Dikirim --> SelesaiOnline: Diterima
    }

    state "Dibatalkan / Kedaluwarsa" as Cancelled
    OrderManual --> Cancelled: Dibatalkan
    OnProgress --> Cancelled: Dibatalkan
    OrderOnline --> Cancelled: Batal / Kedaluwarsa

```

---

## 5. File Utama & Tanggung Jawab

| File Path                | Komponen | Tanggung Jawab                                                                                  |
| ------------------------ | -------- | ----------------------------------------------------------------------------------------------- |
| `app/Models/Order.php` | Model    | Relasi order, pemisahan jalur `manual` vs `online`, kalkulasi total & sisa tagihan, status. |

 |
| `app/Models/Product.php` | Model | Jenis produk (`manual` vs `online`), mode tampilan harga (`range_only`, `calculator_only`, `both`, `fixed`), harga/tarif per $\text{m}^2$, range harga. |
| `app/Models/ShippingRate.php` | Model | Master tarif pengiriman aktif & pencocokan wilayah untuk order online.

 |
| `app/Services/CartService.php` | Service | Manajemen keranjang order online, kalkulasi server-side, proses checkout.

 |
| `app/Services/MidtransService.php` | Service | Pembuatan Snap token, validasi signature, penanganan webhook & sinkronisasi status transaksi.

 |
| `app/Services/OrderNotifier.php` | Service | Pengiriman notifikasi order masuk ke **Channel Telegram** & email.

 |
| `app/Services/StockService.php` | Service | Pengurangan stok atomik & pengembalian stok idempoten.

 |
| `app/Http/Controllers/MidtransController.php` | Controller | Alur pembayaran online, validasi alamat & ongkir, callback & webhook.

 |
| `app/Http/Controllers/StatusOrderController.php` | Controller | Pencatatan order manual beritem, pemantauan status, filter tab per jalur order.

 |
| `app/Http/Controllers/WilayahController.php` | Controller | Penyediaan data wilayah & lookup tarif ongkir.

 |
| `app/Console/Commands/ExpireUnpaidOrders.php` | Artisan CLI | Penanganan order online belum dibayar yang kedaluwarsa & pengembalian stok.

 |

---

## 6. Instruksi Eksekusi untuk AI Agent

Saat menjalankan tugas di repositori ini, ikuti langkah dan aturan berikut secara berurutan:

1. **Audit Kode Terkait Sebelum Mengubah**: Periksa implementasi aktual di controller, model, service, view/form, migration, dan test sebelum melakukan editing agar sesuai struktur kode yang sudah ada.
2. **Pertahankan 2 Jalur Order**: Jangan menghapus fitur order manual maupun order online; pastikan keduanya terpisah secara jelas dan aman.
3. **Standarisasi Format Rupiah**: Pastikan input nominal uang menampilkan pemisah ribuan titik (`15.000`) di form/UI dan dikonversi menjadi integer murni (`15000`) di backend.
4. **Bangun Mode Tampilan Harga & Kalkulator $P \times L$**: Tambahkan opsi `range_only`, `calculator_only`, dan `both` pada manajemen produk, sertakan kalkulator panjang $\times$ lebar (mendukung koma/titik desimal), dan hitung ulang subtotal final di server.
5. **Kirim Notifikasi Order Baru ke Channel Telegram**: Pastikan order manual maupun order online yang baru dibuat memicu pengiriman ringkasan ke Channel Telegram via `OrderNotifier` dengan penanganan error yang aman (`try-catch`).
6. **Tutup Celah Validasi & Jaga Idempotensi**: Tolak wilayah di luar area pengiriman aktif dengan HTTP `422` sebelum pembayaran online diproses, pastikan order manual memiliki rincian item, dan jaga idempotensi webhook Midtrans serta pengembalian stok menggunakan `DB::transaction()` dan `lockForUpdate()`.
7. **Jalankan & Perbarui Test**: Jalankan `php artisan test` setelah perubahan untuk memastikan seluruh test lulus (minimal mempertahankan baseline 41 test / 188 assertion plus test baru yang relevan), lalu laporkan ringkasan perubahan beserta file yang dimodifikasi.

```
```
