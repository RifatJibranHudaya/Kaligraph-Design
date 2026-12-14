<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmailVerificationController extends Controller
{
    /**
     * Tampilkan halaman pemberitahuan verifikasi email.
     */
    public function notice(Request $request)
    {
        $user = Auth::guard('customer')->user();

        if ($user && $user->hasVerifiedEmail()) {
            return redirect()->route('customer.dashboard');
        }

        return view('auth.verify-email');
    }

    /**
     * Verifikasi email dari tautan bertanda tangan.
     */
    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            abort(403, 'Tautan verifikasi tidak valid.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        if (Auth::guard('customer')->check() && Auth::guard('customer')->id() === $user->id) {
            return redirect()->route('customer.dashboard')
                ->with('success', 'Email berhasil diverifikasi.');
        }

        return redirect()->route('login.customer')
            ->with('success', 'Email berhasil diverifikasi. Silakan masuk ke akun Anda.');
    }

    /**
     * Kirim ulang tautan verifikasi.
     */
    public function send(Request $request)
    {
        $user = Auth::guard('customer')->user();

        if (! $user) {
            return redirect()->route('login.customer');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('customer.dashboard');
        }

        $user->sendEmailVerificationNotification();

        return back()->with('success', 'Tautan verifikasi telah dikirim ulang ke email Anda.');
    }
}
