<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;

/**
 * Padanan AuthenticateSession bawaan Laravel untuk guard "customer".
 *
 * Middleware bawaan hanya memeriksa guard default (web), sehingga sesi
 * pelanggan tidak pernah diputus saat password diganti. Middleware ini
 * menyimpan hash password di sesi dan memaksa logout bila hash berubah
 * (mis. setelah reset password) atau cookie remember-me sudah tidak valid.
 */
class AuthenticateCustomerSession
{
    private const SESSION_KEY = 'password_hash_customer';

    public function __construct(private AuthFactory $auth)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $guard = $this->auth->guard('customer');

        if (! $request->hasSession() || ! $guard->check()) {
            return $next($request);
        }

        if ($guard->viaRemember()) {
            $passwordHash = explode('|', (string) $request->cookies->get($guard->getRecallerName()))[2] ?? null;

            if (! $passwordHash || ! hash_equals((string) $guard->user()->getAuthPassword(), $passwordHash)) {
                $this->logout($request, $guard);
            }
        }

        if (! $request->session()->has(self::SESSION_KEY)) {
            $request->session()->put(self::SESSION_KEY, $guard->user()->getAuthPassword());
        }

        if (! hash_equals((string) $request->session()->get(self::SESSION_KEY), (string) $guard->user()->getAuthPassword())) {
            $this->logout($request, $guard);
        }

        return tap($next($request), function () use ($request, $guard) {
            if ($guard->user()) {
                $request->session()->put(self::SESSION_KEY, $guard->user()->getAuthPassword());
            }
        });
    }

    private function logout(Request $request, $guard): void
    {
        $guard->logoutCurrentDevice();
        $request->session()->flush();

        throw new AuthenticationException('Unauthenticated.', ['customer'], route('login.customer'));
    }
}
