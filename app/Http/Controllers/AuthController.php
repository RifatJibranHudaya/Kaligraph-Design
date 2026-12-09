<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginAdminRequest;
use App\Http\Requests\LoginCustomerRequest;
use App\Http\Requests\RegisterCustomerRequest;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Show the login choice portal (Customer vs Admin).
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Show Admin / Staff Login form.
     */
    public function showAdminLogin()
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login-admin');
    }

    /**
     * Process Admin / Staff Login.
     */
    public function loginAdmin(LoginAdminRequest $request)
    {
        $credentials = $request->validated();
        $remember = $request->boolean('remember');

        // Check if user exists & is an admin/staff
        $user = User::where('username', $credentials['username'])
            ->orWhere('email', $credentials['username'])
            ->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors([
                'username' => 'Username atau password salah.',
            ])->onlyInput('username');
        }

        if ($user->isCustomer()) {
            return back()->withErrors([
                'username' => 'Akun ini terdaftar sebagai Akun Pelanggan. Silakan masuk melalui Halaman Login Pelanggan.',
            ])->onlyInput('username');
        }

        // Clear any existing customer session before logging in as admin
        if (Auth::guard('customer')->check()) {
            Auth::guard('customer')->logout();
        }

        Auth::guard('web')->login($user, $remember);

        // Regenerate session to prevent fixation attacks and clear old session data
        $request->session()->regenerate();

        if ($user->branch_id) {
            Session::put('active_branch_id', $user->branch_id);
        }

        ActivityLogService::log('login_admin', 'auth', 'Admin/Staff logged in: ' . $user->username);

        return redirect()->intended(route('dashboard'))->with('success', 'Selamat datang kembali, ' . $user->username . '!');
    }

    /**
     * Show Customer Login form.
     */
    public function showCustomerLogin(Request $request)
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('customer.dashboard');
        }
        if ($request->filled('redirect')) {
            $redirect = trim((string) $request->query('redirect'));

            // Cegah open redirect: hanya terima path internal atau URL absolut
            // dengan host yang sama dengan aplikasi ini.
            if ($this->isSafeRedirect($redirect)) {
                session(['url.intended' => $redirect]);
            }
        }
        return view('auth.login-customer');
    }

    /**
     * Validasi tujuan redirect agar tidak mengarah ke domain eksternal
     * (mencegah open redirect / phishing setelah login).
     */
    private function isSafeRedirect(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        // Path relatif internal: /path, tetapi bukan //evil.test atau /\evil
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//') && ! str_starts_with($url, '/\\');
        }

        $parts = parse_url($url);

        if ($parts === false || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        return strcasecmp($parts['host'], request()->getHost()) === 0;
    }

    /**
     * Process Customer Login.
     */
    public function loginCustomer(LoginCustomerRequest $request)
    {
        $credentials = $request->validated();
        $remember = $request->boolean('remember');

        // Check if user exists by email or username
        $user = User::where('email', $credentials['email'])
            ->orWhere('username', $credentials['email'])
            ->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ])->onlyInput('email');
        }

        if (!$user->isCustomer()) {
            // Clear any existing web session before logging in as admin via customer form
            if (Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
            }
            
            // If an admin logs in here, log them into web guard and redirect to admin dashboard
            Auth::guard('web')->login($user, $remember);
            $request->session()->regenerate();
            
            if ($user->branch_id) {
                Session::put('active_branch_id', $user->branch_id);
            }
            return redirect()->intended(route('dashboard'))->with('success', 'Selamat datang kembali, ' . $user->username . '!');
        }

        // Clear any existing web session before logging in as customer
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        Auth::guard('customer')->login($user, $remember);

        // Regenerate session to prevent fixation attacks and clear old session data
        $request->session()->regenerate();

        ActivityLogService::log('login_customer', 'auth', 'Customer logged in: ' . $user->username);

        $usernameDisplay = $user->username ?: 'Pelanggan';
        return redirect()->intended(route('customer.dashboard'))->with('success', 'Selamat datang di Portal Pelanggan, ' . $usernameDisplay . '!');
    }

    /**
     * Show Customer Registration form.
     */
    public function showCustomerRegister()
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('customer.dashboard');
        }
        return view('auth.register-customer');
    }

    /**
     * Process Customer Registration.
     */
    public function registerCustomer(RegisterCustomerRequest $request)
    {
        $validated = $request->validated();

        // Generate username from email or name
        $baseUsername = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $validated['email'])[0]));
        $username = $baseUsername;
        $counter = 1;
        while (User::where('username', $username)->exists()) {
            $username = $baseUsername . $counter;
            $counter++;
        }

        $user = User::create([
            'username'  => $username,
            'email'     => strtolower(trim($validated['email'])),
            'phone'     => $validated['phone'],
            'password'  => Hash::make($validated['password']),
            'level'     => 'customer',
            'user_type' => 'customer',
        ]);

        Auth::guard('customer')->login($user);

        ActivityLogService::log('register_customer', 'auth', "New customer registered: {$user->username} ({$user->email})");

        return redirect()->route('customer.dashboard')->with('success', 'Pendaftaran berhasil! Selamat datang di Kafa Advertising.');
    }

    /**
     * Logout Admin / Staff user.
     */
    public function logout(Request $request)
    {
        if (Auth::guard('web')->check()) {
            ActivityLogService::log('logout', 'auth', 'Admin/Staff logged out: ' . Auth::guard('web')->user()->username);
            Auth::guard('web')->logout();
        }

        // Invalidate session and regenerate to prevent back button issues
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah berhasil keluar.');
    }

    /**
     * Logout Customer user.
     */
    public function customerLogout(Request $request)
    {
        if (Auth::guard('customer')->check()) {
            ActivityLogService::log('logout_customer', 'auth', 'Customer logged out: ' . Auth::guard('customer')->user()->username);
            Auth::guard('customer')->logout();
        }

        // Invalidate session and regenerate to prevent back button issues
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah berhasil keluar dari Portal Pelanggan.');
    }

    /**
     * Switch Active Branch for Admin/Owner.
     */
    public function switchBranch(Request $request)
    {
        $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        $user = Auth::guard('web')->user();
        if (!$user || !$user->isOwner()) {
            return back()->with('error', 'Hanya Owner/Superadmin yang dapat mengubah cabang aktif.');
        }

        Session::put('active_branch_id', $request->branch_id ?: null);

        return back()->with('success', 'Cabang aktif berhasil diubah.');
    }
}
