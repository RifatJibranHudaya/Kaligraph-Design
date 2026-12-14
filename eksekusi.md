# EKSEKUSI.md — Rencana Eksekusi Kafa Advertising (Kaligraph)

**Status:** Rancangan final untuk direview. Belum ada kode yang diubah.
**Tanggal:** 13 Desember 2026
**Catatan:** File ini adalah versi konsolidasi terbaru (menggantikan `rencana-perbaikan-kaligraph.md`).
**Lokasi file:** karena Plan Mode hanya boleh menulis di folder plan, file ini dibuat di
`C:\Users\Rifat Jibran Hudaya\.opencode\plan\eksekusi.md`.
Setelah Anda pindah ke agent yang bisa menulis file, isi file ini dapat dipindahkan ke root proyek.

---

## 0. Keputusan yang sudah final

| Area | Keputusan |
|---|---|
| Produksi & Stok | Hapus fitur |
| Google OAuth / Socialite | Hapus |
| Email verification | Tambahkan; akun lama langsung dianggap terverifikasi |
| 2FA admin | Dilewati (akan diganti di production) |
| Laporan | Tambahkan; **export CSV saja** |
| Sitemap | Aktifkan |
| Log data terhapus | Simpan JSON; bisa dibackup; prune otomatis setelah 7 hari |
| Cabang | Hapus total; alamat/peta tetap sama lewat CMS untuk landing page |
| Kredensial default | Tidak diubah (khusus local) |
| Permission matrix | Tegakkan per aksi; Superadmin & Owner tetap punya semua izin |
| Verifikasi pembayaran manual | Tidak diubah (skala masih kecil) |
| Reset password | Perbaiki: sesi lama harus putus |
| Password pelanggan | Tidak diubah dulu |
| Perubahan email pelanggan | Perbaiki: wajib verifikasi ulang |
| Email aplikasi | Hanya 3 jenis: OTP, verifikasi email, bukti bayar Midtrans |
| Spesifikasi berat/dimensi produk | Hapus |
| Cek ongkir di halaman produk | Tambahkan |

---

## 1. Urutan eksekusi yang disarankan

```
0. Backup database (mysqldump)
1. WP-02  Hapus Socialite
2. WP-01  Hapus modul Produksi & Stok
3. WP-07  Pasang log penghapusan JSON
4. WP-03  Hapus konsep Cabang
5. WP-04  Email verification
6. WP-10  Perubahan email pelanggan
7. WP-05  Laporan penjualan (CSV)
8. WP-06  Sitemap XML
9. WP-11  Kebijakan email (3 jenis) + email Midtrans
10. WP-12 Hapus spesifikasi berat/dimensi produk
11. WP-13 Cek ongkir di halaman produk
12. WP-08 Tegakkan permission per aksi
13. WP-09 Reset password memutus sesi
14. WP-14 Regression test & dokumentasi
```

Alasan urutan: cabang dihapus setelah modul Produksi/Stok (keduanya punya `branch_id`), dan log penghapusan dipasang sebelum pembersihan besar.

---

# WP-01 — Hapus modul Produksi & Stok

**Tujuan:** membersihkan fitur yang tidak punya route dan tidak dipakai.

- [ ] Hapus `app/Http/Controllers/ProduksiController.php`
- [ ] Hapus `app/Http/Controllers/StokController.php`
- [ ] Hapus `app/Models/Production.php`
- [ ] Hapus `app/Models/StockRecord.php`
- [ ] Hapus folder `resources/views/produksi/` dan `resources/views/stok/`
- [ ] Migrasi baru: drop tabel `production`
- [ ] Migrasi baru: drop tabel `stock_records`

**Jangan dihapus:** `app/Services/StockService.php` (dipakai alur order e-commerce).

**Acceptance criteria**
- [ ] Tidak ada referensi `Production`, `StockRecord`, `ProduksiController`, `StokController`.
- [ ] `php artisan test` hijau.

---

# WP-02 — Hapus Socialite / Google OAuth

**Tujuan:** membuang dependensi dan kolom yang tidak dipakai.

- [ ] Jalankan `composer remove laravel/socialite`
- [ ] Hapus `google_id` dari `$fillable` di `app/Models/User.php`
- [ ] Migrasi baru: drop kolom `google_id` dari `users`
- [ ] Hapus `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` dari `.env.example`
- [ ] Hapus nilainya dari `.env` lokal (manual, jangan commit)
- [ ] Tidak ada route/controller/view Google yang perlu dihapus (sudah dipastikan tidak ada)

**Acceptance criteria**
- [ ] `composer why laravel/socialite` tidak menemukan paket.
- [ ] `grep -ri socialite app config routes resources` kosong.

---

# WP-03 — Hapus konsep Cabang (Branch)

**Tujuan:** menghapus manajemen/penugasan/switch cabang. Alamat & peta tetap tampil, dikelola lewat CMS.

## 3.1 Sumber alamat & peta (keputusan)
- Section CMS baru `location` di `home_contents`:
  - `title` → judul section (contoh: "Cabang & Workshop Kami")
  - `subtitle` → alamat lengkap (tetap alamat yang sekarang)
  - `content` → URL/embed Google Maps
  - `icon` → `bi-geo-alt-fill`
  - `is_active` → true
- Dikelola dari menu `home-manager` yang sudah ada.
- Landing page dan halaman tentang kami membaca section ini.
- Nota memakai alamat/telepon dari section CMS atau config kontak.

## 3.2 Migrasi database
- [ ] Drop FK + kolom `users.branch_id`
- [ ] Drop FK + kolom `orders.branch_id`
- [ ] Drop tabel `branches`
- [ ] `down()` membangun ulang struktur; data hanya bisa kembali dari backup

## 3.3 Model & service
- [ ] Hapus `app/Models/Branch.php`
- [ ] `User`: hapus `branch_id` dari fillable dan relasi `branch()`
- [ ] `Order`: hapus `branch_id` dari fillable dan relasi `branch()`
- [ ] `CartService` / `CartController`: hapus pengisian `branch_id` saat order dibuat

## 3.4 Controller
- [ ] Hapus `app/Http/Controllers/BranchController.php`
- [ ] `AuthController`: hapus `switchBranch()` dan semua `Session::put('active_branch_id', ...)`
- [ ] `UserController`: hapus import `Branch`, `$branches`, validasi `branch_id`
- [ ] `LandingController`: ganti `$branches = Branch::all()` dengan section CMS `location`
- [ ] `CustomerController`, `StatusOrderController`, `DashboardController`, `PaymentController`, `PelangganController`, `MidtransController`: hapus eager load `branch` dan variabel terkait

## 3.5 Route & view
- [ ] Hapus grup route `branches.*`
- [ ] Hapus route `POST /switch-branch`
- [ ] Hapus `resources/views/branches/index.blade.php`
- [ ] `layouts/app.blade.php`: hapus menu "Cabang & Showroom", CSS `.branch-selector`, dan elemen selector
- [ ] `users/index.blade.php`: hapus field & kolom "Cabang Penugasan"
- [ ] `landing.blade.php`, `tentang-kami.blade.php`: render satu kartu lokasi dari CMS `location`
- [ ] `customer/dashboard.blade.php`, `partials/guest-navbar.blade.php`: anchor `#cabang` dipertahankan ke section lokasi
- [ ] `pembayaran/detail-order.blade.php`, `pembayaran/nota.blade.php`: ganti info cabang dengan alamat/telepon perusahaan
- [ ] `auth/login.blade.php`: ubah copy "administrasi cabang" menjadi "administrasi"

## 3.6 Sanitasi peta (XSS)
- [ ] Pindahkan logika `Branch::clean_iframe` ke `app/Helpers/MapEmbedHelper.php`
- [ ] Helper hanya menerima URL `https` dari host Google Maps/OpenStreetMap/Bing
- [ ] Helper membuang atribut event, `srcdoc`, dan `<script>`, lalu membangun ulang `<iframe>` di server
- [ ] Ganti test stored-XSS lama dengan unit test `MapEmbedHelper` memakai input jahat yang sama

## 3.7 Seeder & test
- [ ] `DatabaseSeeder`: hapus pembuatan branch dan `branch_id` pada akun awal
- [ ] Update fixture branch di `ImageUploadTest`, `CmsPagesTest`, `CatalogAndAdminTest`
- [ ] Ganti test branch XSS di `SecurityHardeningTest` dengan test `MapEmbedHelper`

**Acceptance criteria**
- [ ] Halaman publik, tentang kami, customer dashboard, nota, dan detail order tetap tampil.
- [ ] Tidak ada `Branch::`, `branch_id`, atau `active_branch_id` di kode aplikasi.
- [ ] Test pengganti XSS tetap ada dan hijau.

---

# WP-04 — Email Verification Pelanggan

**Tujuan:** pelanggan membuktikan kepemilikan email. Akun lama langsung dianggap terverifikasi.

- [ ] Migrasi baru: tambah `email_verified_at` nullable timestamp di `users`
- [ ] `User implements MustVerifyEmail`
- [ ] Registrasi: setelah `User::create`, panggil `event(new Registered($user))`
- [ ] Setelah registrasi, redirect ke `verification.notice`
- [ ] Route baru (customer guard):
  - [ ] `GET /email/verify` → notice
  - [ ] `GET /email/verify/{id}/{hash}` (signed + throttle) → verifikasi
  - [ ] `POST /email/verification-notification` (throttle) → kirim ulang
- [ ] Middleware `verified` pada route transaksi pelanggan:
  - [ ] grup `customer/cart`, checkout, instant buy
  - [ ] detail order, upload bukti, pembayaran Midtrans, simpan alamat, pembatalan
- [ ] Dashboard dan browsing katalog tetap boleh tanpa verifikasi
- [ ] View baru `resources/views/auth/verify-email.blade.php`
- [ ] Migrasi data lama: `email_verified_at = now()` untuk seluruh user existing
- [ ] Seeder: akun admin/owner/kasir dibuat dengan `email_verified_at = now()`

**Catatan**
- SMTP production harus valid. Di local, `MAIL_MAILER=log` akan menulis link ke `storage/logs/laravel.log`.
- Bila email production gagal, pertimbangkan aksi admin "verifikasi manual" (belum termasuk scope).

**Acceptance criteria**
- [ ] Registrasi mengirim email verifikasi.
- [ ] Pelanggan belum verifikasi ditolak saat checkout, tetapi bisa membuka dashboard.
- [ ] Link signed memverifikasi; link rusak ditolak.
- [ ] Resend dibatasi rate limit.

---

# WP-05 — Laporan Penjualan & Keuangan (CSV saja)

**Tujuan:** laporan yang bisa difilter dan diekspor CSV.

**Batasan:** modul biaya produksi dihapus, jadi laporan **tidak menghitung laba bersih**. Yang dilaporkan: pendapatan masuk, nilai order, sisa tagihan, jumlah order per status, produk terlaris, rekap harian/bulanan.

- [ ] Controller baru `app/Http/Controllers/ReportController.php`
  - [ ] `index(Request)` dengan filter `dari`, `sampai`, `status`, `metode`
  - [ ] `exportCsv(Request)`
- [ ] Route admin:
  - [ ] `GET /laporan` → `laporan.index`
  - [ ] `GET /laporan/export-csv` → `laporan.export_csv`
- [ ] Permission baru `laporan` di `$features` `PermissionController`
- [ ] Menu sidebar "Laporan Keuangan" (`bi-graph-up-arrow`)
- [ ] View `resources/views/laporan/index.blade.php`:
  - [ ] kartu ringkasan: total pendapatan, total order, order lunas, sisa tagihan
  - [ ] tabel order per periode
  - [ ] tabel pembayaran per metode
  - [ ] tabel 10 produk terlaris
  - [ ] tombol Export CSV
- [ ] Query:
  - [ ] pendapatan: `Payment::whereBetween('tanggal_bayar', [$dari, $sampai])->sum('jumlah')`
  - [ ] order: `Order::whereBetween('created_at', ...)`
  - [ ] sisa tagihan: `grand_total - sum(payments)`
  - [ ] produk terlaris: agregasi `order_items` untuk order non-cancelled
- [ ] Export CSV memakai stream (pola `ActivityLogController@exportCsv`)

**Acceptance criteria**
- [ ] Hanya user dengan izin `laporan` yang bisa membuka.
- [ ] Total pendapatan dan sisa tagihan sesuai fixture.
- [ ] CSV punya header dan baris yang benar.
- [ ] Tidak ada tombol/route PDF.

---

# WP-06 — Aktifkan Sitemap XML

**Temuan:** `SitemapController@index` ada, tetapi belum ada route dan view `resources/views/sitemap/index.blade.php` tidak ada.

- [ ] Buat `resources/views/sitemap/index.blade.php` (XML `urlset`)
- [ ] Route publik: `Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap')`
- [ ] Query hanya kategori/produk aktif
- [ ] Tambahkan halaman statis: `/`, `/katalog`, `/portofolio`, `/tentang-kami`, `/artikel`
- [ ] Tambahkan artikel/portfolio bila modelnya tersedia
- [ ] Sertakan `lastmod`
- [ ] Dokumentasikan penambahan `Sitemap:` di `public/robots.txt` untuk production

**Acceptance criteria**
- [ ] `GET /sitemap.xml` → 200, `Content-Type: text/xml`.
- [ ] Berisi URL produk aktif dan tidak berisi produk nonaktif.

---

# WP-07 — Log Penghapusan Data (JSON) + Prune 7 Hari

**Keputusan:** data yang dihapus disimpan dulu sebagai JSON. File otomatis dipruning setelah 7 hari bila belum dibackup. Bukan soft delete; restore lewat aplikasi tidak tersedia.

- [ ] Service `app/Services/DeletionLogService.php`
  - [ ] Tulis JSONL ke `storage/app/deletion-logs/YYYY-MM-DD.jsonl`
  - [ ] Isi: timestamp, actor id/username, IP, model, model id, attributes
  - [ ] Kecualikan `password`, `remember_token`
- [ ] Daftarkan listener `deleting` di `AppServiceProvider::boot()` untuk:
  - [ ] `Order`, `OrderItem`, `Payment`, `Product`, `Category`, `Portfolio`, `HomeContent`, `User`, `ShippingRate`
- [ ] Command `app/Console/Commands/BackupDeletionLogs.php`
  - [ ] `php artisan deletion-logs:backup`
  - [ ] Pindahkan file JSONL ke `storage/app/deletion-logs-backup/`
- [ ] Command `app/Console/Commands/PruneDeletionLogs.php`
  - [ ] `php artisan deletion-logs:prune --days=7`
  - [ ] Hapus file di folder utama yang lebih tua dari 7 hari
- [ ] Jadwalkan prune harian di `app/Console/Kernel.php`
- [ ] (Opsional) Route Superadmin untuk mengunduh file JSON sebelum dipruning

**Batasan**
- `ActivityLog::truncate()` dan mass delete tidak memicu event model, jadi tidak tercatat.
- File JSON 7 hari tetap perlu dibackup bila ingin audit jangka panjang.

**Acceptance criteria**
- [ ] Menghapus produk menghasilkan file JSONL berisi id dan atribut.
- [ ] Password user yang dihapus tidak tertulis.
- [ ] Backup memindahkan file ke folder backup.
- [ ] Prune menghapus file 8 hari yang belum dibackup dan mempertahankan file 2 hari.

---

# WP-08 — Tegakkan Permission per Aksi

**Masalah:** route hanya memakai `permission:fitur` (aksi default `read`); checkbox `create/update/delete` di matriks tidak berpengaruh.

- [ ] Ubah middleware per route di `routes/web.php`:
  - [ ] `GET` daftar/detail → `permission:fitur,read`
  - [ ] `POST` buat → `permission:fitur,create`
  - [ ] `PUT/PATCH` ubah, verifikasi, tolak, resi, toggle → `permission:fitur,update`
  - [ ] `DELETE` hapus, clear, archive → `permission:fitur,delete`
  - [ ] Export CSV → `read`
- [ ] Terapkan untuk `produk`, `kategori`, `portfolio`, `pembayaran`, `status-order`, `users`, `pelanggan`, `akses`, `home-manager`, `activity-log`, `laporan`
- [ ] `User::hasPermission()` mengembalikan `true` untuk Owner dan Superadmin (sesuai keputusan "tetap semua izin")
- [ ] Test:
  - [ ] staf `can_read` saja: `GET` sukses, `POST/PUT/DELETE` ditolak
  - [ ] staf `can_create`: `POST` boleh
  - [ ] Superadmin & Owner selalu boleh

**Acceptance criteria**
- [ ] Matriks akses benar-benar mengontrol aksi, bukan hanya tampilan.
- [ ] Tidak ada route admin yang lolos hanya dengan izin baca padahal melakukan perubahan data.

---

# WP-09 — Reset Password Memutus Sesi Lama

**Masalah:** `ForgotPasswordController@resetPassword()` hanya mengganti hash password; sesi lama dan remember-me tetap valid.

- [ ] Tambahkan middleware `auth.session` ke grup `auth:web` dan `auth:customer` di `routes/web.php`
- [ ] Di `resetPassword()` setelah update: `$user->forceFill(['remember_token' => null])->save();`
- [ ] Test:
  - [ ] login → reset password dari sesi lain → sesi lama ditolak pada request berikutnya
  - [ ] cookie remember-me lama tidak bisa dipakai lagi

---

# WP-10 — Perubahan Email Pelanggan Wajib Verifikasi Ulang

**Masalah:** `CustomerController@updateProfile()` mengizinkan email diganti tanpa verifikasi.

- [ ] Bila email berubah:
  - [ ] set `email_verified_at = null`
  - [ ] simpan
  - [ ] kirim ulang email verifikasi
  - [ ] redirect ke `verification.notice`
- [ ] Bila email tidak berubah, alur tetap.
- [ ] Middleware `verified` memblokir transaksi sampai email baru diverifikasi.
- [ ] Test:
  - [ ] ganti email → `email_verified_at` null dan email terkirim
  - [ ] checkout ditolak sampai diverifikasi
  - [ ] ganti username/phone tidak memicu verifikasi

---

# WP-11 — Kebijakan Email: Hanya 3 Jenis + Email Bukti Bayar Midtrans

**Keputusan:** email aplikasi hanya untuk:
1. OTP reset password
2. Verifikasi email
3. Bukti bayar Midtrans

**Temuan audit saat ini**
- OTP reset password: `App\Mail\OtpMail`, dikirim di `ForgotPasswordController@sendOtp()` dan `resendOtp()`, template `resources/views/emails/otp.blade.php`.
- Verifikasi email: belum pernah terkirim; baru aktif setelah WP-04.
- Notifikasi order: Telegram saja (`OrderNotifier` / `TelegramService`), `ORDER_EMAIL_NOTIFICATIONS=false`.
- Tidak ada email invoice, nota, kontak, atau newsletter.
- `config/mail.php` SMTP memakai `'verify_peer' => false` (verifikasi sertifikat TLS mati). Pertimbangkan mengaktifkannya di production.

**Implementasi email Midtrans**
- [ ] Mailable baru `app/Mail/MidtransPaymentMail.php`
- [ ] Template baru `resources/views/emails/midtrans-payment.blade.php`
- [ ] Method baru `OrderNotifier::midtransPaymentReceived(Order, Payment)`:
  - [ ] kirim Telegram (existing)
  - [ ] kirim email ke `$order->user->email` bila ada
  - [ ] bungkus try-catch + log
- [ ] Panggil method ini dari `MidtransService` hanya ketika `$result['recorded'] === true` (webhook dan sync), agar tidak dobel.
- [ ] Isi email: nomor order, nominal dibayar, metode, transaction id, waktu, sisa tagihan, link detail order.
- [ ] Jangan ubah email manual payment (tetap Telegram saja).
- [ ] Update docblock `OrderNotifier` dan dokumentasi agar menyebut 3 jenis email.
- [ ] Pastikan tidak ada pemanggilan `Mail::` lain di luar 3 jenis tersebut.

**Acceptance criteria**
- [ ] Pembayaran Midtrans sukses mengirim tepat satu email per transaksi baru.
- [ ] Pembayaran parsial tetap mengirim email bukti bayar (nominal sesuai yang masuk), tanpa menandai lunas.
- [ ] Webhook berulang tidak mengirim email ganda.
- [ ] `grep -rn "Mail::" app` hanya menemukan OTP, verifikasi (via event), dan Midtrans.

---

# WP-12 — Hapus Spesifikasi Berat & Dimensi Fisik Produk

**Tujuan:** menghapus field berat/P/L/T karena ongkir sekarang flat per wilayah di modul Pengaturan Ongkir.

- [ ] Migrasi baru: drop `berat_gram`, `panjang_cm`, `lebar_cm`, `tinggi_cm` dari `products`
- [ ] `app/Models/Product.php`: hapus dari `$fillable` dan `$casts`
- [ ] `StoreProductRequest` & `UpdateProductRequest`:
  - [ ] hapus field dari loop `prepareForValidation()`
  - [ ] hapus 4 aturan validasi
- [ ] `resources/views/produk/index.blade.php`:
  - [ ] hapus blok create `#boxSpecsShipping` (baris ±208–232)
  - [ ] hapus blok edit `#editBoxSpecsShipping` (baris ±480–504)
  - [ ] hapus JS `boxSpecs`, `editSpecs`, `edit_berat_gram`, `edit_panjang_cm`, `edit_lebar_cm`, `edit_tinggi_cm` (baris ±638–720)
- [ ] `tests/Feature/AgentsMdImplementationTest.php`: hapus input & assertion `berat_gram` (baris ±62, 72)

**Catatan:** tidak ada pemakaian berat/dimensi di perhitungan ongkir atau order; aman dihapus.

**Acceptance criteria**
- [ ] Form create/edit produk tidak lagi menampilkan field berat/dimensi.
- [ ] Tidak ada referensi `berat_gram`, `panjang_cm`, `lebar_cm`, `tinggi_cm` di app, resources, tests.
- [ ] Produk tetap bisa dibuat/diubah dan ongkir tetap dihitung dari tarif wilayah.

---

# WP-13 — Cek Ongkir di Halaman Produk (PDP)

**Tujuan:** customer bisa melihat estimasi ongkir sebelum checkout, memakai master tarif di Pengaturan Ongkir.

**Endpoint yang sudah ada:** `GET /api/wilayah/shipping-rate?regency=NAMA_KABUPATEN` (`WilayahController@getShippingRate`) mengembalikan `biaya_kirim`, `biaya_formatted`, `area_name`, `is_local`.

## 13.1 Implementasi
- [ ] Tambah card "Cek Estimasi Ongkir" di `resources/views/katalog/detail.blade.php` (sticky rail, mis. setelah tech specs / sebelum kalkulator):
  - [ ] dropdown Provinsi (`#ongkir-province`)
  - [ ] dropdown Kabupaten/Kota (`#ongkir-regency`, disabled sampai provinsi dipilih)
  - [ ] area hasil (`#ongkir-result`): nominal, nama area, badge "Tarif Lokal" / "Tarif Nasional"
  - [ ] disclaimer "Ongkir final dihitung ulang saat checkout"
- [ ] JS di blok script PDP:
  - [ ] fetch `/api/wilayah/provinces` saat halaman siap
  - [ ] fetch `/api/wilayah/regencies/{id}` saat provinsi berubah
  - [ ] fetch `/api/wilayah/shipping-rate?regency={name}` saat kabupaten berubah
  - [ ] tampilkan loading/error/fallback
  - [ ] simpan pilihan terakhir di `localStorage`
- [ ] Tambahkan `throttle:60,1` pada grup route `api/wilayah` untuk melindungi proxy Emsifa.
- [ ] Test: endpoint shipping-rate mengembalikan tarif lokal dan tarif nasional default; halaman PDP memuat elemen card.

## 13.2 Rekomendasi penggunaan fitur
1. **Gunakan cascading dropdown**, bukan input teks bebas, agar nama kabupaten/kota cocok dengan master tarif.
2. **Tampilkan dua informasi:** nominal dan sumber tarif ("Lokal" vs "Nasional default") supaya customer paham.
3. **Jangan menghitung per berat/dimensi/quantity.** Tarif sekarang flat per kabupaten/kota; satu hasil berlaku untuk seluruh isi keranjang. Ini konsisten dengan keputusan menghapus spesifikasi berat.
4. **Simpan pilihan terakhir** di `localStorage` dan prefill saat customer kembali.
5. **Untuk produk custom_wa**, sisipkan area yang dipilih ke pesan WhatsApp agar admin langsung tahu tujuan.
6. **Untuk produk e-commerce**, tampilkan hasil sebagai estimasi dan dorong ke tombol pembayaran; ongkir final tetap dihitung di halaman Midtrans setelah alamat lengkap diisi.
7. **Beri fallback** bila API wilayah gagal: tampilkan pesan dan arahkan ke checkout/WhatsApp.
8. **Mobile-first:** dropdown full-width, hasil ringkas, tidak menambah tinggi berlebihan.
9. **Jangan menampilkan tarif di kartu katalog** (terlalu ramai); cukup PDP, cart, dan checkout.
10. **Rate limit + cache**: endpoint wilayah sudah cache 24 jam; throttle mencegah penyalahgunaan.

**Acceptance criteria**
- [ ] Customer memilih provinsi → kabupaten → melihat nominal ongkir.
- [ ] Area lokal (contoh Semarang/Demak) menampilkan tarif lokal; area lain menampilkan tarif nasional.
- [ ] Perubahan tarif di `/settings/ongkir` langsung tercermin di PDP.
- [ ] Tidak ada perhitungan ongkir berbasis berat/dimensi.

---

# WP-14 — Regression Test & Dokumentasi

- [ ] Jalankan `php artisan test`.
- [ ] Tambah/ubah test untuk setiap WP.
- [ ] Update dokumentasi:
  - [ ] `README.md`: hapus cabang, produksi/stok, Google OAuth, spesifikasi berat; tambah laporan, sitemap, email verification, 3 jenis email, log penghapusan, cek ongkir PDP.
  - [ ] `PRD.md` dan `DESIGN2.md`: sesuaikan bagian yang masih menyebut cabang/produksi/stok/2FA/berat produk.
  - [ ] `AGENTS.md`: perbarui arsitektur bila ada.
- [ ] Checklist manual:
  - [ ] landing page + peta lokasi dari CMS
  - [ ] daftar → verifikasi email → checkout
  - [ ] login admin → staf read-only tidak bisa CRUD
  - [ ] laporan + export CSV
  - [ ] cek ongkir di PDP
  - [ ] hapus produk → cek JSONL
  - [ ] reset password → sesi lama keluar
  - [ ] pembayaran Midtrans → email bukti bayar tepat sekali

---

## 2. Daftar file kunci yang tersentuh

| Area | File |
|---|---|
| Produksi/Stok | `app/Http/Controllers/ProduksiController.php`, `StokController.php`, `app/Models/Production.php`, `StockRecord.php` |
| Socialite | `composer.json`, `app/Models/User.php`, migrasi `add_google_auth_to_users_table` |
| Cabang | `app/Models/Branch.php`, `app/Http/Controllers/BranchController.php`, `AuthController.php`, `UserController.php`, `LandingController.php`, `routes/web.php`, `resources/views/branches/` |
| Email verification | `app/Models/User.php`, `app/Http/Controllers/AuthController.php`, `routes/web.php`, `resources/views/auth/verify-email.blade.php` |
| Laporan | `app/Http/Controllers/ReportController.php`, `resources/views/laporan/`, `routes/web.php`, `PermissionController.php` |
| Sitemap | `app/Http/Controllers/SitemapController.php`, `resources/views/sitemap/index.blade.php`, `routes/web.php` |
| Log hapus | `app/Services/DeletionLogService.php`, `app/Providers/AppServiceProvider.php`, `app/Console/Commands/`, `app/Console/Kernel.php` |
| Permission | `routes/web.php`, `app/Models/User.php`, `tests/Feature/` |
| Reset password | `app/Http/Controllers/ForgotPasswordController.php`, `routes/web.php` |
| Email berubah | `app/Http/Controllers/CustomerController.php` |
| Email Midtrans | `app/Services/OrderNotifier.php`, `app/Services/MidtransService.php`, `app/Mail/MidtransPaymentMail.php`, `resources/views/emails/midtrans-payment.blade.php` |
| Spesifikasi produk | `app/Models/Product.php`, `app/Http/Requests/StoreProductRequest.php`, `UpdateProductRequest.php`, `resources/views/produk/index.blade.php`, migrasi produk |
| Cek ongkir PDP | `resources/views/katalog/detail.blade.php`, `routes/web.php`, `app/Http/Controllers/WilayahController.php` |

---

## 3. Risiko & mitigasi

| WP | Risiko | Mitigasi |
|---|---|---|
| WP-01 | Rendah | Tidak ada route |
| WP-02 | Rendah | Tidak ada pemakaian runtime |
| WP-03 | **Tinggi** | Backup DB, migrasi `down()`, test menyeluruh |
| WP-04 | Sedang | SMTP production valid; pertimbangkan verifikasi manual admin |
| WP-05 | Rendah | Angka harus cocok dengan `payments` |
| WP-06 | Rendah | Buat view sebelum route |
| WP-07 | Rendah | Folder log tidak boleh public |
| WP-08 | Sedang | Bisa mengunci staf; test matrix |
| WP-09 | Rendah | Middleware bawaan Laravel |
| WP-10 | Rendah | Bergantung WP-04 |
| WP-11 | Sedang | Jangan kirim email berulang; test idempotensi |
| WP-12 | Rendah | Tidak dipakai di ongkir/order |
| WP-13 | Rendah | Endpoint sudah ada; throttle + fallback |
| WP-14 | — | Regression penuh |

---

## 4. Prasyarat eksekusi

- [ ] Backup database: `mysqldump -u root kaligraph_advertising > backup_sebelum_refactor.sql`
- [ ] Pastikan `.env` production punya `MAIL_*` valid dan `APP_DEBUG=false`
- [ ] Pastikan `php artisan storage:link` aktif
- [ ] Siapkan database testing `kaligraph_testing` untuk `php artisan test`
- [ ] Review bagian "Keputusan" di atas; tidak ada pertanyaan terbuka yang tersisa selain konfirmasi drop permanen tabel `branches` (sudah disetujui: hapus selama tidak mengganggu fitur lain)
