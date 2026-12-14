<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\HomeManagerController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShippingRateController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StatusOrderController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WilayahController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Kafa Advertising
|--------------------------------------------------------------------------
*/

// Public Landing Page
Route::get('/', [LandingController::class, 'index'])->name('home');

// Public Catalog Pages
Route::get('/katalog', [LandingController::class, 'categories'])->name('katalog');
Route::get('/katalog/{slug}', [LandingController::class, 'productsByCategory'])->name('katalog.kategori');
Route::get('/katalog/{slug}/{product}', [LandingController::class, 'productDetail'])->name('katalog.detail');
Route::post('/katalog/produk/{product}/hitung-dimensi', [LandingController::class, 'calculateDimensions'])->name('katalog.hitung_dimensi');

// Public Portfolio Page
Route::get('/portofolio', [LandingController::class, 'portfolio'])->name('portofolio');

// Public CMS Pages (Tentang Kami & Artikel)
Route::get('/tentang-kami', [LandingController::class, 'about'])->name('tentang_kami');
Route::get('/artikel', [LandingController::class, 'articles'])->name('artikel');
Route::get('/artikel/{slug}', [LandingController::class, 'articleDetail'])->name('artikel.detail');

// Sitemap XML
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// API Wilayah Indonesia (Emsifa Proxy, Local Cache & Fallback)
Route::prefix('api/wilayah')->name('api.wilayah.')->middleware('throttle:60,1')->group(function () {
    Route::get('/provinces', [WilayahController::class, 'getProvinces'])->name('provinces');
    Route::get('/regencies/{province}', [WilayahController::class, 'getRegencies'])->name('regencies');
    Route::get('/districts/{regency}', [WilayahController::class, 'getDistricts'])->name('districts');
    Route::get('/villages/{district}', [WilayahController::class, 'getVillages'])->name('villages');
    Route::get('/shipping-rate', [WilayahController::class, 'getShippingRate'])->name('shipping_rate');
});

// Alias for order.snap.token
Route::get('/order/{order}/snap-token', [MidtransController::class, 'getSnapToken'])->name('order.snap.token');

// Midtrans Payment Notification Webhook (CSRF exempt)
Route::match(['get', 'post'], '/midtrans/webhook', [MidtransController::class, 'webhook'])->name('midtrans.webhook');


// Auth Routes (Guest only)
Route::middleware('guest')->group(function () {
    // Halaman login publik hanya untuk pelanggan. Admin/staf masuk lewat /admin.
    Route::get('/login', fn () => redirect()->route('login.customer'))->name('login');

    // Admin & Staff Login (Rate limited: 5/min) - sengaja hanya di /admin,
    // tidak ditautkan dari halaman publik mana pun.
    Route::get('/admin', [AuthController::class, 'showAdminLogin'])->name('login.admin');
    Route::post('/admin', [AuthController::class, 'loginAdmin'])->name('login.admin.post')
        ->middleware('throttle:login');

    // Customer Login & Register (Rate limited)
    Route::get('/login/customer', [AuthController::class, 'showCustomerLogin'])->name('login.customer');
    Route::post('/login/customer', [AuthController::class, 'loginCustomer'])->name('login.customer.post')
        ->middleware('throttle:login');

    Route::get('/register', [AuthController::class, 'showCustomerRegister'])->name('register');
    Route::get('/register/customer', [AuthController::class, 'showCustomerRegister'])->name('register.customer');
    Route::post('/register/customer', [AuthController::class, 'registerCustomer'])->name('register.customer.post')
        ->middleware('throttle:register');

    // Forgot Password OTP Flow (Rate limited: 3/min)
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendOtp'])->name('password.email')
        ->middleware('throttle:otp');

    Route::get('/forgot-password/verify', [ForgotPasswordController::class, 'showVerifyOtpForm'])->name('password.otp.verify');
    Route::post('/forgot-password/verify', [ForgotPasswordController::class, 'verifyOtp'])->name('password.otp.verify.post')
        ->middleware('throttle:otp');
    Route::post('/forgot-password/resend', [ForgotPasswordController::class, 'resendOtp'])->name('password.otp.resend')
        ->middleware('throttle:otp');

    Route::get('/forgot-password/reset', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/forgot-password/reset', [ForgotPasswordController::class, 'resetPassword'])->name('password.reset.update');
});

// Authenticated Routes - Admin/Staff (web guard)
Route::middleware(['auth:web', 'auth.session', 'prevent.back'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Admin Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Produk
    Route::prefix('produk')->name('produk.')->group(function () {
        Route::get('/', [ProdukController::class, 'index'])->name('index')->middleware('permission:produk,read');
        Route::post('/', [ProdukController::class, 'store'])->name('store')->middleware(['permission:produk,create', 'throttle:upload']);
        Route::put('/{product}', [ProdukController::class, 'update'])->name('update')->middleware(['permission:produk,update', 'throttle:upload']);
        Route::delete('/{product}', [ProdukController::class, 'destroy'])->name('destroy')->middleware('permission:produk,delete');
        Route::post('/{product}/toggle', [ProdukController::class, 'toggleActive'])->name('toggle')->middleware('permission:produk,update');
        Route::post('/{product}/adjust-stock', [ProdukController::class, 'adjustStock'])->name('adjust_stock')->middleware('permission:produk,update');
    });

    // Kategori Produk
    Route::prefix('kategori')->name('kategori.')->group(function () {
        Route::get('/', [CategoryController::class, 'index'])->name('index')->middleware('permission:kategori,read');
        Route::post('/', [CategoryController::class, 'store'])->name('store')->middleware(['permission:kategori,create', 'throttle:upload']);
        Route::put('/{category}', [CategoryController::class, 'update'])->name('update')->middleware(['permission:kategori,update', 'throttle:upload']);
        Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy')->middleware('permission:kategori,delete');
        Route::post('/{category}/toggle', [CategoryController::class, 'toggleActive'])->name('toggle')->middleware('permission:kategori,update');
    });

    // Portofolio
    Route::prefix('portfolio')->name('portfolio.')->group(function () {
        Route::get('/', [PortfolioController::class, 'index'])->name('index')->middleware('permission:portfolio,read');
        Route::post('/', [PortfolioController::class, 'store'])->name('store')->middleware(['permission:portfolio,create', 'throttle:upload']);
        Route::put('/{portfolio}', [PortfolioController::class, 'update'])->name('update')->middleware(['permission:portfolio,update', 'throttle:upload']);
        Route::delete('/{portfolio}', [PortfolioController::class, 'destroy'])->name('destroy')->middleware('permission:portfolio,delete');
        Route::post('/{portfolio}/toggle', [PortfolioController::class, 'toggleActive'])->name('toggle')->middleware('permission:portfolio,update');
    });

    // Data Pembayaran (Satu Pintu dengan Status Pengerjaan)
    Route::prefix('pembayaran')->name('pembayaran.')->group(function () {
        Route::get('/', fn() => redirect()->route('status_order.index'))->name('index')->middleware('permission:status_order,read');
        Route::post('/', [PaymentController::class, 'store'])->name('store')->middleware(['permission:status_order,create', 'throttle:checkout']);
        Route::get('/{payment}/nota', [PaymentController::class, 'nota'])->name('nota')->middleware('permission:status_order,read');
        Route::delete('/{payment}', [PaymentController::class, 'destroy'])->name('destroy')->middleware('permission:status_order,delete');
        Route::get('/order/{order}/detail', [PaymentController::class, 'detailOrder'])->name('detail.order')->middleware('permission:status_order,read');
        Route::get('/order/{order}/snap-token', [MidtransController::class, 'getSnapToken'])->name('order.snap.token')->middleware('permission:status_order,read');
        Route::post('/order/{order}/send-whatsapp', [PaymentController::class, 'sendWhatsapp'])->name('send.whatsapp')->middleware('permission:status_order,read');
        Route::post('/order/{order}/verify-receipt', [PaymentController::class, 'verifyReceipt'])->name('verify.receipt')->middleware('permission:status_order,update');
        Route::post('/order/{order}/reject-receipt', [PaymentController::class, 'rejectReceipt'])->name('reject.receipt')->middleware('permission:status_order,update');
    });

    // Status Pengerjaan Order
    Route::prefix('status-order')->name('status_order.')->group(function () {
        Route::get('/', [StatusOrderController::class, 'index'])->name('index')->middleware('permission:status_order,read');
        Route::post('/', [StatusOrderController::class, 'store'])->name('store')->middleware(['permission:status_order,create', 'throttle:checkout']);
        Route::get('/search-pelanggan', [StatusOrderController::class, 'searchPelanggan'])->name('search_pelanggan')->middleware('permission:status_order,read');
        Route::put('/{order}/status', [StatusOrderController::class, 'updateStatus'])->name('update_status')->middleware('permission:status_order,update');
        Route::post('/{order}/resi', [StatusOrderController::class, 'saveResi'])->name('save_resi')->middleware('permission:status_order,update');
        Route::get('/{order}/midtrans-status', [StatusOrderController::class, 'checkMidtransStatus'])->name('midtrans_status')->middleware('permission:status_order,read');
    });

    // Users Management (Staf & Internal)
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index')->middleware('permission:users,read');
        Route::post('/', [UserController::class, 'store'])->name('store')->middleware('permission:users,create');
        Route::put('/{user}', [UserController::class, 'update'])->name('update')->middleware('permission:users,update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy')->middleware('permission:users,delete');
    });

    // Pelanggan Management (Khusus Akun Customer)
    Route::prefix('pelanggan')->name('pelanggan.')->group(function () {
        Route::get('/', [PelangganController::class, 'index'])->name('index')->middleware('permission:users,read');
        Route::post('/', [PelangganController::class, 'store'])->name('store')->middleware('permission:users,create');
        Route::put('/{pelanggan}', [PelangganController::class, 'update'])->name('update')->middleware('permission:users,update');
        Route::delete('/{pelanggan}', [PelangganController::class, 'destroy'])->name('destroy')->middleware('permission:users,delete');
        Route::get('/{pelanggan}/orders', [PelangganController::class, 'orders'])->name('orders')->middleware('permission:users,read');
    });

    // Permissions Matrix
    Route::prefix('akses')->name('akses.')->group(function () {
        Route::get('/', [PermissionController::class, 'index'])->name('index')->middleware('permission:akses,read');
        Route::get('/pelanggan', [PermissionController::class, 'pelanggan'])->name('pelanggan')->middleware('permission:akses,read');
        Route::put('/pelanggan', [PermissionController::class, 'updatePelangganLevel'])->name('pelanggan.update')->middleware('permission:akses,update');
        Route::put('/{user}', [PermissionController::class, 'update'])->name('update')->middleware('permission:akses,update');
    });

    // Landing Page Manager
    Route::prefix('home-manager')->name('home_manager.')->group(function () {
        Route::get('/', [HomeManagerController::class, 'index'])->name('index')->middleware('permission:home_manager,read');
        Route::post('/', [HomeManagerController::class, 'store'])->name('store')->middleware('permission:home_manager,create');
        Route::put('/{homeContent}', [HomeManagerController::class, 'update'])->name('update')->middleware('permission:home_manager,update');
        Route::delete('/{homeContent}', [HomeManagerController::class, 'destroy'])->name('destroy')->middleware('permission:home_manager,delete');
        Route::post('/{homeContent}/toggle', [HomeManagerController::class, 'toggleActive'])->name('toggle')->middleware('permission:home_manager,update');
    });

    // Activity Log
    Route::prefix('activity-log')->name('activity_log.')->group(function () {
        Route::get('/', [ActivityLogController::class, 'index'])->name('index')->middleware('permission:activity_log,read');
        Route::post('/clear', [ActivityLogController::class, 'clear'])->name('clear')->middleware('permission:activity_log,delete');
        Route::get('/export-csv', [ActivityLogController::class, 'exportCsv'])->name('export_csv')->middleware('permission:activity_log,read');
        Route::post('/archive', [ActivityLogController::class, 'archive'])->name('archive')->middleware('permission:activity_log,delete');
        Route::get('/download-archive/{filename}', [ActivityLogController::class, 'downloadArchive'])->name('download_archive')->where('filename', '.+')->middleware('permission:activity_log,read');
    });

    // Laporan Penjualan & Keuangan (CSV)
    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index')->middleware('permission:laporan,read');
        Route::get('/export-csv', [ReportController::class, 'exportCsv'])->name('export_csv')->middleware('permission:laporan,read');
    });

    // WhatsApp Contact & Shipping Rate Settings
    Route::prefix('settings')->name('settings.')->middleware('role:superadmin,owner,admin')->group(function () {
        Route::get('/whatsapp', [SettingController::class, 'whatsapp'])->name('whatsapp');
        Route::post('/whatsapp', [SettingController::class, 'updateWhatsapp'])->name('whatsapp.update');

        // Pengaturan ongkos kirim dinamis (CMS)
        Route::get('/ongkir', [ShippingRateController::class, 'index'])->name('shipping');
        // Batasan wilayah pengiriman (harus didefinisikan sebelum route {shippingRate}).
        Route::get('/ongkir/wilayah/{provinceId}/regencies', [ShippingRateController::class, 'regencies'])->name('shipping.regencies');
        Route::post('/ongkir/wilayah/toggle', [ShippingRateController::class, 'toggleWilayah'])->name('shipping.wilayah.toggle');
        Route::post('/ongkir/wilayah/reset', [ShippingRateController::class, 'resetWilayah'])->name('shipping.wilayah.reset');
        Route::post('/ongkir', [ShippingRateController::class, 'store'])->name('shipping.store');
        Route::put('/ongkir/default', [ShippingRateController::class, 'updateDefaults'])->name('shipping.defaults');
        Route::put('/ongkir/{shippingRate}', [ShippingRateController::class, 'update'])->name('shipping.update');
        Route::delete('/ongkir/{shippingRate}', [ShippingRateController::class, 'destroy'])->name('shipping.destroy');
        Route::post('/ongkir/{shippingRate}/toggle', [ShippingRateController::class, 'toggle'])->name('shipping.toggle');
    });
});

// Customer Portal Routes (customer guard)
Route::middleware(['auth:customer', 'auth.customer.session', 'prevent.back'])->group(function () {
    Route::post('/customer/logout', [AuthController::class, 'customerLogout'])->name('customer.logout');
    Route::get('/customer/dashboard', [CustomerController::class, 'index'])->name('customer.dashboard');
    Route::post('/customer/profile/update', [CustomerController::class, 'updateProfile'])->name('customer.profile.update');

    // Verifikasi email pelanggan
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:otp')
        ->name('verification.send');

    // Detail pembayaran manual (upload bukti) untuk pelanggan
    Route::get('/customer/order/{order}/detail', [PaymentController::class, 'detailOrder'])
        ->middleware('verified.customer')
        ->name('customer.order.detail');
    Route::get('/customer/order/{order}/snap-token', [MidtransController::class, 'getSnapToken'])
        ->middleware('verified.customer')
        ->name('customer.order.snap.token');
    Route::post('/customer/order/{order}/payment-upload', [PaymentController::class, 'customerUploadReceipt'])
        ->middleware(['verified.customer', 'throttle:upload'])
        ->name('customer.payment.upload');
    // Halaman Khusus Pembayaran Online Midtrans (E-Commerce Products Only)
    Route::get('/customer/order/{order}/midtrans', [MidtransController::class, 'showPaymentPage'])
        ->middleware('verified.customer')
        ->name('customer.order.midtrans');
    Route::post('/customer/order/{order}/midtrans-success', [MidtransController::class, 'paymentSuccessCallback'])
        ->middleware('verified.customer')
        ->name('customer.order.midtrans.success');
    Route::post('/customer/order/{order}/midtrans-sync', [MidtransController::class, 'syncCustomerPaymentStatus'])
        ->middleware('verified.customer')
        ->name('customer.order.midtrans.sync');
    Route::post('/customer/order/{order}/shipping-address', [MidtransController::class, 'saveShippingAddress'])
        ->middleware('verified.customer')
        ->name('customer.order.shipping.save');
    Route::post('/customer/order/{order}/cancel', [CustomerController::class, 'cancelOrder'])
        ->middleware('verified.customer')
        ->name('customer.order.cancel');
    // Existing routes
    Route::post('/customer/order/{order}/send-whatsapp', [PaymentController::class, 'sendWhatsapp'])
        ->middleware('verified.customer')
        ->name('customer.order.send.whatsapp');

    // Cart Routes
    Route::prefix('customer/cart')->name('cart.')->middleware('verified.customer')->group(function () {
        Route::get('/', [CartController::class, 'index'])->name('index');
        Route::post('/add', [CartController::class, 'addItem'])->name('add');
        Route::put('/item/{cartItem}', [CartController::class, 'updateItem'])->name('update');
        Route::delete('/item/{cartItem}', [CartController::class, 'removeItem'])->name('remove');
        Route::post('/checkout', [CartController::class, 'checkout'])->name('checkout')
            ->middleware('throttle:checkout');
    });
});

// Verifikasi email via tautan bertanda tangan (bisa dibuka tanpa login).
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

// Instant Direct Checkout via Midtrans (E-Commerce Products)
Route::post('/customer/instant-buy/{product}', [CartController::class, 'instantBuy'])
    ->middleware(['auth:customer', 'verified.customer', 'throttle:checkout'])
    ->name('customer.instant.buy');
