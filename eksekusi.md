
1. ubah pengiriman email hanya untuk otp, setelah bayar via midtrans dan batalkan pesanan midtrans
2. harga ongkir bisa dirubah lewat admin(cms/dinamis)
3. hapus route yang tidak terpakai seperti oprasional dan kasir
4. lakukan penambalan pada celah kritis, dan celah lain
5. update prd.md, design2.md readme.md



6. Review Celah Kritis (Temuan Keamanan & Integritas Sistem)

Berikut hasil audit pada kode aplikasi saat ini (diurutkan berdasarkan tingkat keparahan):

[CRITICAL] Open Redirect pada Portal Login Pelanggan — AuthController.php#L89-L91
showCustomerLogin() langsung memasukkan query ?redirect=... ke session(['url.intended' => $request->query('redirect')]) tanpa validasi host/origin. Penyerang dapat membuat tautan /login/customer?redirect=https://situs-phishing.test dan mengarahkan korban ke domain eksternal setelah login berhasil.
[CRITICAL] Privilege Escalation & Cross-Account Takeover di Manajemen User/Pelanggan — PelangganController.php#L64-L104, UserController.php#L26-L68
PelangganController::update() dan destroy() tidak memverifikasi $pelanggan->isCustomer(), sehingga staf dengan izin users dapat mengubah password atau menghapus akun superadmin/owner melalui /pelanggan/{id}.
UserController::store() dan update() mengizinkan 'level' => 'required|in:superadmin,owner,admin,kasir' tanpa memeriksa apakah pengguna yang login adalah superadmin, sehingga staf dengan izin users dapat mempromosikan akunnya menjadi superadmin atau mengambil alih akun superadmin.
[CRITICAL] Stored XSS pada Embed Iframe Cabang — Branch.php#L27-L54, branches/index.blade.php#L86
Branch::getCleanIframeAttribute() meneruskan tag <iframe ...> beserta atribut event JS atau string HTML non-URL secara mentah dan dirender unescaped dengan {!! $b->clean_iframe !!} di admin dan landing page.
[HIGH] Ketidakcocokan Tagihan Snap pada instantBuy & Validasi Pelunasan di markPaid — CartController.php#L229-L245, MidtransService.php#L432-L439
CartController::instantBuy() memanggil createSnapToken($order, $serverTotal) sebelum alamat & ongkir diisi (dan di luar DB::transaction). Jika pemanggilan API Midtrans gagal, endpoint melempar HTTP 500 padahal order, pengurangan stok, dan notifikasi Telegram sudah terlanjur dieksekusi.
MidtransService::markPaid() langsung menetapkan payment_status = 'verified' dan status = STATUS_DIKEMAS tanpa memvalidasi $lockedOrder->fresh()->sisa_tagihan <= 0 — sehingga jika pelanggan membayar Snap token lama yang belum termasuk ongkir, order tetap dianggap lunas.
[HIGH] Risiko Inflasi Stok pada Pembatalan Order Manual — OrderService.php#L81-L85
OrderService::updateStatus() memanggil StockService::returnStock($order) saat status diubah menjadi cancelled tanpa memeriksa if ($order->stock_deducted) terlebih dahulu.
[MEDIUM–HIGH] Bypass Rate Limiter (TrustProxies = '*') & Pengecualian CSRF Berlebih — TrustProxies.php#L15, VerifyCsrfToken.php#L18-L19
TrustProxies mempercayai semua IP ('*'), sehingga rate limiter IP pada login/register/OTP dapat dilewati dengan memalsukan header X-Forwarded-For jika server tidak berada di balik reverse proxy terpercaya.
VerifyCsrfToken::$except mengecualikan customer/order/*/midtrans-success dan customer/order/*/midtrans-sync meski keduanya adalah endpoint POST terautentikasi sesi web.
[MEDIUM] Verifikasi TLS Dinonaktifkan & Penyimpanan OTP Plaintext — WilayahController.php#L21, ForgotPasswordController.php#L66-L136
Http::withoutVerifying() menonaktifkan verifikasi sertifikat SSL pada API Emsifa.
Kode OTP di tabel password_otp_codes disimpan plaintext dan tidak langsung dihanguskan setelah batas percobaan verifikasi gagal berulang.
