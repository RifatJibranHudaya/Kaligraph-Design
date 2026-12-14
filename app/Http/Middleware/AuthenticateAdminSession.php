<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

/**
 * AuthenticateSession untuk guard admin (web).
 *
 * Middleware bawaan Laravel memutus sesi bila hash password di sesi tidak
 * cocok lagi (mis. setelah reset password), tetapi redirect tujuan default-nya
 * adalah route('login') yang kini milik portal pelanggan. Subclass ini
 * mengarahkan admin kembali ke halaman login admin di /admin.
 */
class AuthenticateAdminSession extends AuthenticateSession
{
    protected function redirectTo(Request $request)
    {
        return $request->expectsJson() ? null : route('login.admin');
    }
}
