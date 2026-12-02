# Review Integrasi RajaOngkir pada Jalur Pembayaran Midtrans

**Proyek:** Kaligraph Advertising (`KaligraphAdvertasing-app-laravel`)
**Tanggal review:** 2 Desember 2026
**Revisi:** 3 — free shipping dibatalkan (tidak ada diskon ongkir)
**Ruang lingkup:** alur ongkos kirim order online + Midtrans Snap, analisis konflik fitur, dan rencana integrasi API RajaOngkir (by Komerce)
**Status kode:** telah diimplementasikan (Fase 0–7 selesai: `RajaOngkirService`, `ShippingQuoteService`, `ShippingController`, migrasi snapshot ongkir + `shipping_destinations`, penguncian alamat 409, perbaikan `markPaid`/`verifyReceipt`, dan suite test RajaOngkir + regresi)

---

## 1. Ringkasan Eksekutif

### 1.1 Jawaban singkat: apakah akan terjadi konflik?

**Ya, ada konflik nyata — dan sebagian sudah menjadi bug hari ini, bukan hanya risiko saat RajaOngkir dipasang.**

| Tingkat | Jumlah | Inti masalah |
| --- | --- | --- |
| 🔴 Kritis | 2 | (1) ongkir bisa berubah setelah Snap Token/VA terbit sehingga nominal Midtrans ≠ tagihan lokal; (2) sumber ID wilayah Emsifa tidak kompatibel dengan ID destination RajaOngkir |
| 🟠 Tinggi | 3 | kuota Starter hanya 100 hit/hari; berat paket belum siap; order & stok dibuat sebelum alamat/ongkir final |
| 🟡 Sedang | 4 | kolom `kurir` dipakai ganda; baseline test akan pecah; race condition dua request alamat; tarif flat 6 area menjadi usang |
| 🟢 Aman | 1 | jalur **Order Manual** tidak terpengaruh selama field ongkir tetap opsional |

### 1.2 Kesimpulan teknis

Arsitektur sekarang memakai **tarif flat per kabupaten/kota** (`shipping_rates`, 6 area Jawa Tengah) yang dicocokkan **berdasarkan nama wilayah dari API Emsifa**, lalu disimpan sebagai `orders.shipping_cost`. Nilai itu masuk ke `grand_total` → `sisa_tagihan` → `gross_amount` Midtrans.

RajaOngkir mengubah dua asumsi mendasar:

1. **Ongkir menjadi fungsi dari (origin, destination_id, berat, kurir)** — bukan lagi lookup nama kabupaten.
2. **Harga bisa berubah kapan saja** (tarif kurir, berat, tujuan), sementara Midtrans Snap token mengunci nominal pada saat token dibuat.

Artinya integrasi ini **bukan sekadar mengganti `ShippingRate::findByRegencyName()` dengan HTTP call**. Yang harus diubah adalah *urutan* alur: ongkir wajib **dibekukan (freeze) sebelum** order/token dibuat, dan **tidak boleh berubah** setelah ada transaksi Midtrans aktif atau pembayaran tercatat.

### 1.3 Rekomendasi utama

> Pindahkan pemilihan alamat + kurir ke **sebelum** order dibuat (step checkout), hitung ongkir **server-side**, simpan sebagai snapshot beku di order, baru buat Snap Token. Setelah `midtrans_order_id` ada, **kunci alamat & ongkir** secara permanen.

### 1.4 Keputusan Final Pemilik Proyek

| # | Keputusan | Konsekuensi teknis |
| --- | --- | --- |
| 1 | **RajaOngkir sebagai sumber wilayah + ongkir, dan hapus batasan wilayah** | Seluruh Indonesia terlayani (domestik). Guard 422 "hanya Jawa Tengah" dihapus. `shipping_rates` tidak lagi menjadi gerbang cakupan. |
| 2 | **Kunci alamat setelah Snap Token terbit** | `saveShippingAddress()` mengembalikan **409** bila `midtrans_order_id` sudah ada. Perubahan hanya lewat batal pesanan → order baru. |
| 3 | **Tidak ada free shipping / diskon ongkir** | Customer selalu membayar tarif penuh RajaOngkir. `shipping_cost = 0` **tidak sah** untuk order online → guard `> 0` dipertahankan, ditambah penanda `shipping_locked_at`. |
| 4 | **Kurir instan dihapus** | Opsi GoSend/GrabExpress di form resi admin dihapus. Semua pengiriman lewat kurir ekspedisi RajaOngkir. |
| 5 | **Paket RajaOngkir Starter (100 hit/hari)** | Strategi cache & kuota wajib ketat (§3.7). Sinkronisasi seluruh hierarki wilayah **tidak mungkin** di paket ini. |

> ⚠️ Keputusan #1 **menggantikan** ketentuan AGENTS.md §2.4 ("tolak wilayah di luar jangkauan dengan HTTP 422"). Dokumen `AGENTS.md` perlu diperbarui agar tidak menjadi konflik instruksi di kemudian hari.

---

## 2. Kondisi Ongkir Saat Ini (Fakta Kode)

### 2.1 Komponen yang terlibat

| File | Peran | Catatan |
| --- | --- | --- |
| `app/Models/ShippingRate.php` | Master tarif flat | `findByRegencyName()` mencocokkan nama dengan `str_contains()` dua arah (fuzzy) |
| `app/Http/Controllers/WilayahController.php` | Proxy wilayah Emsifa + cek ongkir flat | `getShippingRate()` **publik, tanpa auth & throttle** |
| `database/migrations/2026_10_31_160001_create_shipping_rates_table.php` | Seed 6 area | Semarang, Kab. Semarang, Demak, Kudus, Jepara, Grobogan |
| `database/migrations/2026_10_31_160000_add_shipping_and_tracking_to_orders_table.php` | Kolom `kurir`, `nomor_resi`, `shipping_cost` | `shipping_cost` default `0` |
| `app/Http/Controllers/MidtransController.php` | Simpan alamat, hitung ongkir, buat token | Titik konflik utama |
| `app/Services/MidtransService.php` | Bangun Snap token, rekonsiliasi pembayaran | `gross_amount` = `sisa_tagihan` (termasuk ongkir) |
| `resources/views/customer/midtrans-payment.blade.php` | Form alamat 4 tingkat + `checkOngkir()` | Dropdown Emsifa, ongkir dihitung saat pilih kabupaten |
| `app/Services/CartService.php` + `CartController.php` | Checkout keranjang | Order dibuat **tanpa** ongkir |

### 2.2 Alur aktual (order online)

```mermaid
flowchart TD
    A[Customer checkout keranjang] --> B[Order dibuat + stok dipotong<br/>shipping_cost = 0]
    B --> C[Redirect halaman Midtrans]
    C --> D{Alamat lengkap dan ongkir lebih dari 0?}
    D -- belum --> E[Form alamat Emsifa 4 tingkat]
    E --> F[checkOngkir ke api/wilayah/shipping-rate]
    F --> G[POST shipping-address]
    G --> H[ShippingRate cari berdasarkan nama]
    H -- tidak ketemu --> I[HTTP 422 hanya Jawa Tengah]
    H -- ketemu --> J[update ongkir, reset token, token baru]
    J --> K[Snap bayar]
    B -. instantBuy .-> L[Token dibuat LANGSUNG tanpa ongkir]
    L --> K
```

### 2.3 Titik-titik yang mengunci perilaku sekarang

| Lokasi | Kode | Implikasi untuk RajaOngkir |
| --- | --- | --- |
| `MidtransController.php:58` | `$hasShippingAddress = ... && (int)$order->shipping_cost > 0` | Guard nominal; tetap dipakai, ditambah penanda status |
| `MidtransController.php:192-197` | tolak `shipping_cost <= 0` dengan 422 | Sesuai keputusan #3 (tanpa diskon ongkir) |
| `MidtransController.php:259-266` | lookup flat + 422 bila tak tercover | Batasan wilayah yang harus dihapus |
| `MidtransController.php:286-299` | `snap_token = null` lalu buat token baru | Token lama di-expire, nominal berubah |
| `MidtransService.php:66-74` | token dipakai ulang hanya jika `amount === sisa_tagihan` | Setiap perubahan ongkir = transaksi Midtrans baru (`-R2`) |
| `MidtransService.php:157-165` | baris `Ongkos Kirim` di `item_details` | Harus tetap sinkron dengan `shipping_cost` |
| `MidtransService.php:432-439` | `markPaid` set `payment_status = verified` + `status = dikemas` | **Tanpa cek apakah lunas** |
| `Order.php:72-75,124-127` | `grand_total = total + shipping_cost` | Ongkir mengubah tagihan kapan pun diubah |
| `CartService.php:152-164` | order dibuat tanpa `shipping_cost` | Checkout terbalik (AGENTS.md 2.4) masih tersisa |

---

## 3. Rencana Integrasi RajaOngkir

### 3.1 API yang dipakai (RajaOngkir API V2 by Komerce)

Base URL: `https://rajaongkir.komerce.id/api/v1/` — header `key: RAJAONGKIR_API_KEY`.

| Kebutuhan | Endpoint | Method | Catatan kuota |
| --- | --- | --- | --- |
| Cari tujuan (autocomplete) | `destination/domestic-destination?search=&limit=&offset=` | GET | **1 hit per pencarian**, hasil disimpan permanen |
| Hitung ongkir | `calculate/domestic-cost` | POST | **1 hit untuk semua kurir** (dipisah `:`) |
| Hierarki wilayah (opsional) | `destination/province`, `city/{id}`, `district/{id}`, `subdistrict/{id}` | GET | **Jangan di-sync penuh di paket Starter** |
| Lacak resi (fase lanjut) | `track/waybill` | POST | Opsional |

Contoh hitung ongkir:

```
POST https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost
key: <API_KEY>
Content-Type: application/x-www-form-urlencoded

origin=31555
destination=68423
weight=1200
courier=jne:sicepat:jnt:anteraja:pos
price=lowest
```

### 3.2 Sumber wilayah: direct search, bukan unduh hierarki

Keputusan #1 adalah memakai RajaOngkir, tetapi keputusan #5 (Starter 100 hit/hari) membuat **sinkronisasi penuh hierarki tidak layak**:

| Data | Jumlah perkiraan | Hit jika di-sync penuh |
| --- | --- | --- |
| Provinsi | 34 | 1 |
| Kota/kabupaten | ±514 | 34 |
| Kecamatan | ±7.200 | 514 |
| Kelurahan/desa | ±83.000 | 7.200 |
| **Total** | | **± 7.749 hit** (≈ 78 hari kuota Starter) |

Karena itu rancangan yang dipakai:

**Alur final — pencarian tujuan langsung (Direct Search Method):**

1. Customer mengetik nama kota/kecamatan (min. 4 karakter, debounce 600 ms).
2. Server memanggil `destination/domestic-destination?search=<q>&limit=10`.
3. Hasil disimpan permanen ke tabel `shipping_destinations` (ID, provinsi, kota, kecamatan, kelurahan, kode pos).
4. Customer memilih satu hasil → sistem otomatis mengisi provinsi/kota/kecamatan/kelurahan + kode pos (read-only) + alamat detail.
5. Hit berikutnya untuk tujuan yang sama **tidak memanggil API lagi** (cache DB).

Efek kuota: **1 hit per tujuan unik**, bukan 1 hit per kunjungan. Ini satu-satunya cara realistis di paket Starter sambil tetap melayani seluruh Indonesia.

> `WilayahController` (Emsifa) **tidak dihapus**, tetapi diturunkan menjadi jalur cadangan bila kuota RajaOngkir habis / API down, agar customer tetap bisa menyimpan alamat (ongkir diselesaikan admin atau menunggu kuota reset).

### 3.3 Arsitektur target

```mermaid
flowchart TD
    A[Checkout: cari tujuan + pilih kurir] --> B[POST /customer/shipping/quote<br/>auth + throttle]
    B --> C[ShippingQuoteService]
    C --> D{Quote cache hit?}
    D -- ya --> E[Kembalikan opsi ongkir]
    D -- tidak --> F{Kuota harian aman?}
    F -- tidak --> G[503 mode cache-only<br/>customer diarahkan coba lagi]
    F -- ya --> H[RajaOngkirService cost<br/>1 hit semua kurir]
    H -- sukses --> I[Simpan cache + opsi]
    H -- gagal --> J[Log + 503, bukan ongkir 0]
    E --> K[Ongkir = tarif penuh, tanpa diskon]
    I --> K
    K --> L[Checkout: order + ongkir BEKU<br/>shipping_locked_at]
    L --> M[Snap Token dibuat SEKALI]
    M --> N[Alamat & ongkir terkunci]
```

### 3.4 Service yang dibuat

**`app/Services/RajaOngkirService.php`**

```php
class RajaOngkirService
{
    public static function isConfigured(): bool;
    public function searchDestination(string $keyword, int $limit = 10): array;

    /**
     * @param string $destinationId  district/subdistrict id RajaOngkir
     * @param int    $weightGram
     * @param array  $couriers       ['jne','sicepat','jnt']
     * @return array<int, array{code:string,name:string,service:string,cost:int,etd:string}>
     */
    public function cost(string $destinationId, int $weightGram, array $couriers): array;
}
```

Ketentuan wajib:

- `Http::timeout(10)->retry(2, 300)` — **jangan** pakai `withoutVerifying()` seperti di `WilayahController`.
- API key hanya dari `config('services.rajaongkir.key')`, tidak pernah dikirim ke browser.
- Kegagalan → `Log::warning` + `ShippingRateUnavailableException`, **tidak pernah** mengembalikan `0` diam-diam.
- Tarif `<= 0` dari API dianggap kegagalan (bukan ongkir gratis).
- Cache biaya: `ro:cost:{origin}:{dest}:{weightBucket}:{couriers}` TTL 6 jam.
- Cache tujuan: tabel `shipping_destinations` (permanen).

**`app/Services/ShippingQuoteService.php`** — orkestrasi: hitung berat, panggil RajaOngkir, hasilkan `quote_id` (UUID) di cache berisi opsi + harga **resmi server**. Client hanya mengirim `quote_id` + `courier` + `service`; server yang menentukan harga. **Tidak ada penyesuaian/diskon** — `shipping_cost` = tarif kurir apa adanya.

### 3.5 Perubahan skema

```php
// orders
$table->string('shipping_courier', 30)->nullable();       // jne, sicepat, ...
$table->string('shipping_service', 40)->nullable();       // REG, YES, OKE, ...
$table->string('shipping_etd', 30)->nullable();           // "2-3 hari"
$table->unsignedInteger('shipping_weight_gram')->nullable();
$table->string('shipping_destination_id', 30)->nullable();
$table->string('shipping_postal_code', 10)->nullable();
$table->string('shipping_rate_source', 20)->default('rajaongkir');
$table->string('shipping_quote_ref', 64)->nullable();
$table->timestamp('shipping_locked_at')->nullable();      // penanda ongkir dibekukan

// products (perketat untuk e-commerce)
$table->unsignedInteger('berat_gram')->default(1000)->change();

// tabel cache wilayah
shipping_destinations(
    id, rajaongkir_id, type, province_name, city_name,
    district_name, subdistrict_name, postal_code, raw_name,
    timestamps, unique(rajaongkir_id)
)
```

Tidak ada kolom subsidi/diskon. `shipping_cost` menyimpan tarif penuh yang dibayar customer dan dipakai sebagai `gross_amount` Midtrans.

`kurir` dan `nomor_resi` **tetap** milik admin saat input resi — jangan ditimpa pilihan kurir checkout (lihat K7).

### 3.6 Konfigurasi

```php
// config/services.php
'rajaongkir' => [
    'key'        => env('RAJAONGKIR_API_KEY'),
    'base_url'   => env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'),
    'origin_id'  => env('RAJAONGKIR_ORIGIN_ID'),   // subdistrict ID gudang Demak
    'couriers'   => explode(',', env('RAJAONGKIR_COURIERS', 'jne,sicepat,jnt,anteraja,pos')),
    'cache_ttl'  => (int) env('RAJAONGKIR_CACHE_TTL', 21600),
    'timeout'    => (int) env('RAJAONGKIR_TIMEOUT', 10),
    'daily_quota'=> (int) env('RAJAONGKIR_DAILY_QUOTA', 100),
    'quota_guard'=> (int) env('RAJAONGKIR_QUOTA_GUARD', 90), // berhenti di 90%
],

// config/shop.php
'shipping' => [
    'provider'       => env('SHIPPING_PROVIDER', 'rajaongkir'), // rajaongkir|flat (flat hanya untuk test)
    'default_weight' => (int) env('SHIPPING_DEFAULT_WEIGHT', 1000),
],
```

> `SHIPPING_PROVIDER=flat` tetap disediakan **hanya** agar test lama tidak memanggil API sungguhan.

### 3.7 Strategi Kuota Starter (100 hit/hari)

| Mekanisme | Detail |
| --- | --- |
| **Anggaran harian** | 100 hit. Target pemakaian: 40 hit quote + 15 hit pencarian tujuan + 30 hit cadangan. |
| **Cache quote** | TTL 6 jam, key `origin+destination+berat(dibulatkan 250 g)+courier`. Order berulang ke kota sama = 0 hit. |
| **Cache tujuan** | Permanen di tabel `shipping_destinations`. Pencarian kedua untuk kata kunci sama = 0 hit. |
| **Satu hit semua kurir** | `courier=jne:sicepat:jnt:anteraja:pos` — bukan loop. |
| **Debounce** | 600 ms, minimal 4 karakter, batalkan request lama (`AbortController`). |
| **Quota counter** | `Cache::increment('ro:hits:'.date('Y-m-d'))`; bila ≥ `quota_guard` → mode *cache-only*: hanya layani quote dari cache, selain itu 503 dengan pesan jelas. |
| **Tanpa fallback flat** | Karena cakupan kini seluruh Indonesia, tarif flat tidak bisa menjadi cadangan yang adil. Jika kuota habis: tampilkan "Sedang memuat tarif, coba beberapa saat lagi" + opsi hubungi admin. |
| **Monitoring** | Log harian jumlah hit + alert Telegram bila > 80% kuota. |

### 3.8 Kebijakan Kunci Alamat (Keputusan #2)

```mermaid
stateDiagram-v2
    [*] --> Draft: order dibuat (belum ada token)
    Draft --> Quoted: quote ongkir disimpan
    Quoted --> Locked: Snap Token dibuat
    Locked --> Paid: settlement
    Locked --> Batal: expire / cancel
    Batal --> [*]: customer buat order baru
```

Aturan implementasi:

- `saveShippingAddress()` mengembalikan **409** bila `shipping_locked_at` sudah terisi atau `midtrans_order_id` ada dan status bukan `cancelled`/`expired`.
- Pesan: *"Alamat tidak dapat diubah karena transaksi pembayaran sudah dibuat. Batalkan pesanan lalu buat ulang."*
- Admin punya aksi khusus **"Buka Kunci & Hitung Ulang"** yang: (1) memverifikasi tidak ada pembayaran, (2) `expireTransaction()` ke Midtrans, (3) mengosongkan `midtrans_order_id`/`snap_token`, (4) baru mengizinkan edit. Setiap aksi dicatat di activity log.
- Setelah `settlement`, kunci bersifat permanen.

---

## 4. Matriks Konflik Fitur

| # | Fitur existing | Benturan dengan RajaOngkir | Dampak | Level | Mitigasi |
| --- | --- | --- | --- | --- | --- |
| K1 | Snap token & `gross_amount` | Ongkir dinamis bisa berubah setelah token/VA terbit | Bayar kurang/lebih, order "verified" tapi belum lunas | 🔴 Kritis | Freeze ongkir sebelum token; kunci alamat (409); perbaiki `markPaid` |
| K2 | Guard `shipping_cost > 0` | Tarif 0 dari API bisa disalahartikan sebagai ongkir gratis | Order dengan ongkir palsu | 🟡 Sedang | Tolak `cost <= 0` dari API; pakai `shipping_locked_at` sebagai penanda |
| K3 | Dropdown Emsifa (ID numerik) | ID RajaOngkir berbeda | Salah kota / ongkir salah | 🔴 Kritis | Direct search + tabel `shipping_destinations` |
| K4 | `GET /api/wilayah/shipping-rate` publik | Setiap ganti kabupaten = 1 hit API | Kuota 100/hari habis | 🟠 Tinggi | Endpoint baru: auth + throttle + cache + quota guard |
| K5 | `products.berat_gram` nullable/0 | Cost API butuh `weight > 0` | Error 400 / ongkir 0 | 🟠 Tinggi | Default weight + validasi produk e-commerce |
| K6 | Checkout membuat order sebelum alamat | Ongkir final belum diketahui | Order menggantung, stok terpotong | 🟠 Tinggi | Quote di checkout (pra-order) |
| K7 | `orders.kurir` untuk resi admin | Butuh field kurir pilihan customer | Data resi tertimpa | 🟡 Sedang | Kolom `shipping_courier` terpisah |
| K8 | 41 test baseline | Test mengunci flat rate & 422 luar Jawa Tengah | Test merah | 🟡 Sedang | `SHIPPING_PROVIDER=flat` + `Http::fake` + update ekspektasi |
| K9 | Dua request `saveShippingAddress` bersamaan | Dua Snap token / dua quote | Duplikasi transaksi | 🟡 Sedang | `DB::transaction` + `lockForUpdate` |
| K10 | Order manual | — | Tidak ada | 🟢 Aman | Field ongkir tetap opsional untuk manual |
| K11 | Tarif flat 6 area | Cakupan kini nasional | Tabel usang | 🟡 Sedang | `shipping_rates` dinonaktifkan sebagai gerbang, lalu dihapus |
| K12 | Opsi kurir instan di form resi | Keputusan #4: dihapus | — | 🟢 Selesai | Hapus GoSend/GrabExpress dari view admin |

---

## 5. Analisis Konflik Kritis

### K1 — Ongkir berubah setelah Snap Token terbit (🔴 paling berbahaya)

**Bukti kode:**

- `CartController::instantBuy()` (baris 232-233) membuat Snap token **segera**, saat `shipping_cost` masih `0`.
- `MidtransController::saveShippingAddress()` (baris 271-299) lalu mengubah `shipping_cost`, mengosongkan `snap_token`, dan membuat token baru `ORDER-{id}-R2`.
- `MidtransService::createSnapToken()` (baris 72-74) mencoba `expireTransaction()` transaksi lama — tapi **gagal diam-diam** jika transaksi sudah dibayar.
- `MidtransService::markPaid()` (baris 432-439) menandai `payment_status = 'verified'` dan `status = 'dikemas'` **tanpa memeriksa apakah `sisa_tagihan <= 0`**.

**Skenario nyata hari ini (tanpa RajaOngkir pun bisa terjadi):**

1. Customer beli langsung → Snap token Rp 100.000 (produk saja).
2. Customer scan QRIS Rp 100.000 → settlement.
3. Customer isi alamat → `shipping_cost = 15.000`, token lama di-expire (gagal, sudah settle), token baru Rp 115.000 dibuat.
4. Webhook settlement Rp 100.000 masuk → `markPaid` → status **verified + dikemas**, padahal `sisa_tagihan = 15.000`.

Hasil: order tampil "Lunas / Terverifikasi" tapi masih punya sisa tagihan; laporan keuangan melenceng.

**Dengan RajaOngkir risikonya membesar** karena selisih ongkir bisa puluhan ribu (antar provinsi) dan tarif bisa berubah antar pemanggilan.

**Mitigasi (wajib, berurutan):**

1. **Bekukan ongkir sebelum token**: hitung di checkout, simpan `shipping_cost` + `shipping_locked_at`.
2. **Kunci alamat** (keputusan #2) — 409 bila token sudah ada (§3.8).
3. **Perbaiki `markPaid`** agar hanya `verified` bila lunas:
   ```php
   $isFullyPaid = ($lockedOrder->grand_total - $lockedOrder->total_dibayar) <= 0;
   $lockedOrder->payment_status = $isFullyPaid ? 'verified' : 'pending';
   if ($isFullyPaid && $lockedOrder->status === Order::STATUS_ORDER) {
       $lockedOrder->status = Order::STATUS_DIKEMAS;
   }
   ```
4. **Validasi nominal webhook**: jika `paidAmount < sisa_tagihan` → jangan tandai lunas, kirim notifikasi admin; jika `paidAmount > grand_total` → catat kelebihan + alert refund.
5. Terapkan aturan yang sama pada `PaymentController::verifyReceipt()` (baris 331-334) yang juga menandai `verified` tanpa cek sisa.

### K2 — Guard `shipping_cost > 0` (🟡)

Karena tidak ada diskon ongkir (keputusan #3), `shipping_cost = 0` **tidak sah** untuk order online. Guard di `MidtransController.php:58` dan `:192` justru benar dan dipertahankan.

Celah yang tersisa: nilai `0` bisa berarti "belum dihitung" **atau** "API mengembalikan 0". Keduanya harus dibedakan.

**Mitigasi:**

- `RajaOngkirService` menolak tarif `<= 0` → lempar `ShippingRateUnavailableException`.
- Gunakan `shipping_locked_at` sebagai penanda status ongkir sudah final, dan `shipping_rate_source` untuk asal tarif.
- Endpoint bayar memvalidasi: `shipping_locked_at !== null` **dan** `shipping_cost > 0`.

### K3 — ID wilayah Emsifa ≠ ID RajaOngkir (🔴)

Dropdown sekarang memakai ID Emsifa; `shipping_rates` mencocokkan **nama**. Bila `destination_id` dikirim dari client apa adanya, ongkir bisa dihitung untuk kota yang salah (contoh: `KOTA SEMARANG` vs `KABUPATEN SEMARANG`).

**Mitigasi:**

- Direct search RajaOngkir → simpan hasil ke `shipping_destinations` → **validasi ulang ID di server** (`exists` pada tabel).
- Jangan pernah menerima `shipping_cost` dari client.
- `ShippingRate::findByRegencyName()` tidak lagi dipakai untuk order online (hanya untuk data lama/mode test).

---

## 6. Konflik Tinggi & Sedang

### K4 — Kuota API vs endpoint publik

`WilayahController::getShippingRate()` dipanggil `checkOngkir()` pada **setiap** perubahan kabupaten (`midtrans-payment.blade.php:1178-1203`), tanpa auth, tanpa throttle, tanpa cache. Bila diteruskan ke RajaOngkir, siapa pun bisa menghabiskan kuota harian (Starter 100 hit/hari).

**Mitigasi:** endpoint quote baru wajib `auth:customer`, `throttle:shipping-quote` (20/menit), `Cache::remember` 6 jam, debounce 600 ms, dan quota guard (§3.7). Endpoint lama dihapus setelah migrasi selesai.

### K5 — Berat paket belum siap

`products.berat_gram` ada (`Product.php:33,66`) tetapi nullable dan tidak divalidasi untuk produk e-commerce. `CartService` dan `OrderService` tidak menghitung total berat. RajaOngkir menolak `weight <= 0`.

**Mitigasi:**

- Validasi `berat_gram >= 1` untuk `tipe_produk = ecommerce` (`Store/UpdateProductRequest`).
- `total_weight = Σ(berat_gram × qty)`, fallback `default_weight` 1000 g.
- Opsional berat volumetrik: `P×L×T (cm) / 6000`.
- Tampilkan berat total di halaman pembayaran.

### K6 — Checkout terbalik

`CartService::checkout()` (baris 152-164) membuat order + memotong stok dengan `shipping_cost = 0`, alamat opsional. Ini sisa masalah AGENTS.md §2.4. Dengan ongkir dinamis, urutan ini membuat harga final tidak diketahui saat order lahir.

**Mitigasi (bertahap, tetap backward-compatible):**

1. `POST /customer/cart/shipping-quote` (tanpa order) untuk pratinjau ongkir di keranjang.
2. `CartService::checkout()` menerima `shipping_destination_id`, `shipping_courier`, `shipping_service`, `shipping_quote_ref`; server memvalidasi quote lalu menyimpan ongkir beku + `shipping_locked_at`.
3. Order lama / tanpa quote tetap boleh checkout, tetapi halaman Midtrans **wajib** menyelesaikan quote sebelum token dibuat.

### K7 — Kolom `kurir` dipakai ganda

`StatusOrderController::saveResi()` (baris 181-203) mewajibkan `kurir` + `nomor_resi`, dan form admin (`pembayaran/detail-order.blade.php:953-961`) berisi daftar kurir manual. `TelegramService` (baris 80-81) membaca keduanya.

Bila kurir pilihan checkout ditulis ke `orders.kurir`, input resi admin akan menimpanya.

**Mitigasi:** gunakan `shipping_courier`/`shipping_service` untuk pilihan checkout; `kurir`/`nomor_resi` tetap milik admin. Form resi diperbarui: hapus GoSend & GrabExpress (keputusan #4), sisakan JNE, J&T, SiCepat, AnterAja, POS, Lainnya.

### K8 — Baseline test akan pecah

| Test | Ekspektasi sekarang | Setelah keputusan baru |
| --- | --- | --- |
| `AgentsMdImplementationTest::test_uncovered_shipping_area_rejected_with_422` | Jakarta Selatan → **422** | Jakarta Selatan **terlayani** → harus diubah menjadi ekspektasi sukses |
| `DualProductSubmoduleTest::test_midtrans_payment_requires_shipping_address` | Kota Semarang → `15000`, Kota Bandung → **422** | Nominal dari API (fake) & Bandung terlayani → ekspektasi harus diperbarui |

**Mitigasi:** set `SHIPPING_PROVIDER=flat` di `phpunit.xml`, tambahkan `Http::fake()` untuk endpoint RajaOngkir, dan tulis test baru untuk provider `rajaongkir`. Baseline 41 test / 188 assertion harus tetap hijau.

### K9 — Race condition alamat

`saveShippingAddress()` melakukan dua `update()` terpisah + reset token + pembuatan token, tanpa `DB::transaction`/lock. Dua request beruntun bisa menghasilkan dua transaksi Midtrans.

**Mitigasi:** bungkus dengan `DB::transaction` + `Order::lockForUpdate()`, idempotensi berdasarkan `shipping_quote_ref`, dan pengecekan `shipping_locked_at` di dalam lock.

### K10 — `shipping_rates` menjadi usang

Dengan cakupan nasional dan penghapusan kurir instan, tarif flat 6 area kehilangan fungsi. Tabel juga tidak punya UI admin.

**Mitigasi:** nonaktifkan sebagai gerbang cakupan; pertahankan sementara sebagai *override manual* oleh admin (mis. cargo khusus), lalu hapus pada migrasi lanjutan setelah yakin tidak ada order lama yang bergantung.

---

## 7. Rencana Implementasi Bertahap

| Fase | Pekerjaan | Output | Estimasi |
| --- | --- | --- | --- |
| 0 | Feature flag, config `services.rajaongkir`, `.env.example` | Provider bisa di-switch tanpa deploy ulang | 0,5 hari |
| 1 | `RajaOngkirService` + `ShippingQuoteService` + unit test `Http::fake` | Service teruji, gagal dengan rapi | 1,5 hari |
| 2 | Migrasi `orders` (snapshot ongkir) + `products.berat_gram` + `shipping_destinations` | Skema siap | 0,5 hari |
| 3 | Endpoint tujuan + quote (auth, throttle, cache, quota guard) | API internal aman | 1,5 hari |
| 4 | Checkout: cari tujuan + pilih kurir sebelum order, freeze ongkir | K6 tertutup | 1,5 hari |
| 5 | Guard Midtrans: kunci alamat (409), perbaiki `markPaid`/`verifyReceipt` | K1 + keputusan #2 tertutup | 1 hari |
| 6 | Hapus batasan wilayah + hapus kurir instan + rapikan UI admin | Keputusan #1 & #4 tertutup | 0,5 hari |
| 7 | Test end-to-end + update 2 test lama + dokumentasi (termasuk AGENTS.md) | Baseline hijau + test baru | 1 hari |
| | **Total** | | **± 8 hari kerja** |

Urutan ini menaruh **Fase 5 sebelum rilis**: mengaktifkan RajaOngkir tanpa memperbaiki K1 berisiko menciptakan transaksi dengan nominal tidak konsisten.

---

## 8. File yang Akan Berubah / Dibuat

**Baru**

- `app/Services/RajaOngkirService.php`
- `app/Services/ShippingQuoteService.php`
- `app/Http/Controllers/ShippingController.php` (destinations + quote)
- `app/Exceptions/ShippingRateUnavailableException.php`
- `app/Console/Commands/WarmShippingDestinations.php` (opsional, pra-cache kota populer)
- `database/migrations/xxxx_add_shipping_snapshot_to_orders.php`
- `database/migrations/xxxx_create_shipping_destinations_table.php`
- `tests/Feature/RajaOngkirShippingTest.php`
- `tests/Unit/RajaOngkirServiceTest.php`

**Dimodifikasi**

- `config/services.php`, `config/shop.php`, `.env.example`, `phpunit.xml`
- `app/Http/Controllers/MidtransController.php` (kunci alamat 409, validasi `shipping_locked_at`, transaksi DB)
- `app/Services/MidtransService.php` (`markPaid` lunas-sebagian, item ongkir berlabel kurir)
- `app/Services/CartService.php` + `app/Http/Controllers/CartController.php` (quote pra-order, ongkir beku)
- `app/Models/Order.php` (`shipping_locked_at`, helper `hasFrozenShipping()`)
- `app/Models/Product.php` + `app/Http/Requests/{Store,Update}ProductRequest.php` (berat wajib)
- `app/Http/Controllers/WilayahController.php` (hapus `getShippingRate`, jadikan fallback)
- `app/Http/Controllers/StatusOrderController.php` (tampilkan sumber ongkir; hapus kurir instan)
- `resources/views/customer/midtrans-payment.blade.php` (autocomplete tujuan, pilih layanan, kunci alamat)
- `resources/views/customer/cart.blade.php` (cari tujuan + kurir sebelum checkout)
- `resources/views/pembayaran/detail-order.blade.php` (kurir/layanan/ETD/berat; hapus GoSend & GrabExpress)
- `routes/web.php`
- `AGENTS.md` (§2.4 diperbarui: cakupan nasional, bukan lagi 422 luar Jawa Tengah)

---

## 9. Rencana Pengujian

| Test | Skenario |
| --- | --- |
| `test_semua_wilayah_indonesia_dapat_dihitung` | Jakarta/Papua → quote 200, bukan 422 |
| `test_quote_dihitung_server_dan_client_tidak_bisa_mengubah_harga` | Kirim `cost` palsu dari client → server tetap memakai harga quote |
| `test_ongkir_dibekukan_setelah_checkout` | Ubah pilihan kurir setelah order → 409 |
| `test_alamat_dikunci_setelah_snap_token_terbit` | `saveShippingAddress` → 409 |
| `test_order_tanpa_ongkir_tidak_bisa_bayar` | `shipping_locked_at` null → Snap token 422 |
| `test_tarif_nol_dari_api_ditolak` | API mengembalikan `cost = 0` → 503, tidak disimpan sebagai ongkir gratis |
| `test_api_gagal_tidak_menyimpan_ongkir_nol` | `Http::fake` 500 → 503, `shipping_locked_at` tetap null |
| `test_kuota_habis_menggunakan_cache` | Hit counter > guard → quote dari cache tetap jalan |
| `test_kuota_habis_tanpa_cache_mengembalikan_503` | Tidak ada cache → 503, pesan jelas |
| `test_webhook_nominal_kurang_tidak_menandai_lunas` | Settlement < `grand_total` → `payment_status` tetap pending |
| `test_berat_order_dihitung_dari_item` | 3 item × 300 g → `weight = 900` |
| Regresi | 41 test baseline tetap hijau dengan `SHIPPING_PROVIDER=flat` |

---

## 10. Keputusan Final & Sisa Parameter

### 10.1 Sudah final

| # | Keputusan | Status |
| --- | --- | --- |
| 1 | RajaOngkir + hapus batasan wilayah (nasional) | ✅ final |
| 2 | Kunci alamat setelah Snap token | ✅ final |
| 3 | Tanpa free shipping / diskon ongkir | ✅ final |
| 4 | Kurir instan dihapus | ✅ final |
| 5 | Paket Starter + cache agresif | ✅ final |

### 10.2 Parameter yang perlu diisi sebelum implementasi

| Parameter | Usulan default | Perlu konfirmasi |
| --- | --- | --- |
| `RAJAONGKIR_ORIGIN_ID` | subdistrict ID gudang Demak | ID persisnya (bisa dicari saat implementasi) |
| Daftar kurir aktif | jne, sicepat, jnt, anteraja, pos | Tambah/kurangi? |
| `SHIPPING_DEFAULT_WEIGHT` | 1000 g | Sesuai produk |
| Kebijakan kuota habis | 503 + arahkan ke admin | Setuju? |

---

## Lampiran A — Contoh Respons Cost (bentuk umum)

```json
{
  "meta": { "code": 200, "status": "success" },
  "data": [
    { "code": "jne",     "name": "JNE",     "service": "REG", "description": "Layanan Reguler", "cost": 18000, "currency": "IDR", "etd": "2-3 day" },
    { "code": "jne",     "name": "JNE",     "service": "YES", "description": "Yakin Esok Sampai", "cost": 32000, "currency": "IDR", "etd": "1-1 day" },
    { "code": "sicepat", "name": "SiCepat", "service": "REG", "description": "Reguler", "cost": 17000, "currency": "IDR", "etd": "2-3 day" }
  ]
}
```

> Bentuk final dapat berbeda antar versi API — verifikasi di dashboard Komerce sebelum menulis parser.

## Lampiran B — Anggaran Kuota Harian (Starter 100 hit)

| Komponen | Hit/hari (estimasi) |
| --- | --- |
| Pencarian tujuan baru (15 tujuan unik) | 15 |
| Quote ongkir (20 order × 2 percobaan, sisanya cache) | 40 |
| Cadangan (retry, prewarm, admin) | 30 |
| **Total** | **85** (guard di 90) |

## Lampiran C — Catatan Keamanan

- API key RajaOngkir **hanya** di server; jangan pernah dirender ke Blade/JS.
- Jangan meniru `Http::withoutVerifying()` di `WilayahController` — itu mematikan verifikasi TLS.
- Endpoint quote wajib: `auth`, `throttle`, validasi `exists` pada tabel destinasi, dan rate limit per user.
- Log error tanpa menyertakan API key.
- Harga **selalu** dihitung ulang di server dari `quote_id`; nominal dari client diabaikan.

## Lampiran D — Temuan Sampingan (di luar scope)

- `MidtransController::saveShippingAddress()` tidak memeriksa `payment_method === 'midtrans'`, `isEcommerce()`, maupun status `cancelled` — order manual/batal masih bisa menerima alamat dan pembuatan token.
- `PaymentController::verifyReceipt()` (baris 331-334) menandai `verified` tanpa cek `sisa_tagihan` — masalah yang sama dengan K1.
- Branding tidak konsisten: nama folder `KaligraphAdvertising`, tampilan memakai "Kafa Advertising", `report.md` memakai "Kaligraph Design".
