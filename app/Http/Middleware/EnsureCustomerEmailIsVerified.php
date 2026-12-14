<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pastikan pelanggan pada guard "customer" sudah memverifikasi email.
 *
 * Middleware bawaan Laravel tidak menerima parameter guard, sehingga
 * akun pelanggan (guard terpisah) perlu middleware khusus ini.
 */
class EnsureCustomerEmailIsVerified
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('customer')->user();

        if (! $user || ($user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail())) {
            return $request->expectsJson()
                ? abort(403, 'Email Anda belum diverifikasi.')
                : redirect()->guest(route('verification.notice'));
        }

        return $next($request);
    }
}
