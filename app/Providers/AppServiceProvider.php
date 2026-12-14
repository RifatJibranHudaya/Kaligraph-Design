<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\HomeContent;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Portfolio;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\User;
use App\Services\DeletionLogService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        if (request()->server('HTTP_X_FORWARDED_PROTO') === 'https') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        $this->configureRateLimiting();
        $this->configureDeletionLogging();
    }

    /**
     * Catat atribut model ke log JSON setiap kali data dihapus.
     */
    protected function configureDeletionLogging(): void
    {
        $models = [
            Order::class,
            OrderItem::class,
            Payment::class,
            Product::class,
            Category::class,
            Portfolio::class,
            HomeContent::class,
            User::class,
            ShippingRate::class,
        ];

        foreach ($models as $model) {
            $model::deleting(function ($instance) use ($model) {
                DeletionLogService::record($model, $instance->getAttributes(), $instance->getKey());
            });
        }
    }

    /**
     * Configure custom rate limiters for sensitive endpoints.
     */
    protected function configureRateLimiting(): void
    {
        // Login endpoints: 5 attempts per minute per IP
        RateLimiter::for('login', function (Request $request) {
            $key = $request->input('username', $request->input('email', ''));
            return Limit::perMinute(5)
                ->by($key . '|' . $request->ip())
                ->response(function () {
                    return back()->withErrors([
                        'username' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam 1 menit.',
                    ]);
                });
        });

        // OTP endpoints: 3 attempts per minute per IP
        RateLimiter::for('otp', function (Request $request) {
            return Limit::perMinute(3)
                ->by($request->input('email', '') . '|' . $request->ip())
                ->response(function () {
                    return back()->withErrors([
                        'email' => 'Terlalu banyak permintaan OTP. Silakan tunggu 1 menit.',
                    ]);
                });
        });

        // Registration: 3 per 10 minutes per IP
        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinutes(10, 3)
                ->by($request->ip())
                ->response(function () {
                    return back()->withErrors([
                        'email' => 'Terlalu banyak percobaan registrasi. Silakan coba lagi nanti.',
                    ]);
                });
        });

        // Checkout/Payment: 10 attempts per minute per user
        RateLimiter::for('checkout', function (Request $request) {
            $userId = $request->user()?->id ?? $request->ip();
            return Limit::perMinute(10)->by('checkout|' . $userId);
        });

        // File upload: 10 per minute per user
        RateLimiter::for('upload', function (Request $request) {
            $userId = $request->user()?->id ?? $request->ip();
            return Limit::perMinute(10)->by('upload|' . $userId);
        });
    }
}
