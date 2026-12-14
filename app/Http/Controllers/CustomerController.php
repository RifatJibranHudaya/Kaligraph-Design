<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderNotifier;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /**
     * Display customer portal dashboard (orders, products catalog, and profile).
     */
    public function index(Request $request)
    {
        $user = Auth::guard('customer')->user();
        
        if (!$user) {
            return redirect()->route('login.customer');
        }
        
        // Fetch customer's orders - only orders belonging to this authenticated customer
        $orders = Order::where('user_id', $user->id)
            ->with(['items.product'])
            ->latest()
            ->paginate(10);

        // Fetch categories for option value select dropdown
        $categories = Category::where('is_active', true)->orderBy('nama')->get();

        // Query products with category relation
        $productQuery = Product::where('is_active', true)->with('category');

        // Filter by category slug/id if provided
        if ($request->filled('kategori') && $request->kategori !== 'semua') {
            $catSlug = $request->kategori;
            $productQuery->whereHas('category', function ($q) use ($catSlug) {
                $q->where('slug', $catSlug)->orWhere('id', $catSlug);
            });
        }

        // Filter by sub-module type (ecommerce or custom_wa) if provided
        if ($request->filled('tipe')) {
            if ($request->tipe === 'ecommerce') {
                $productQuery->ecommerce();
            } elseif ($request->tipe === 'custom_wa') {
                $productQuery->customWa();
            }
        }

        // Sorting
        $sort = $request->get('sort', 'default');
        switch ($sort) {
            case 'price-asc':
                $productQuery->orderBy('harga_min', 'asc');
                break;
            case 'price-desc':
                $productQuery->orderBy('harga_min', 'desc');
                break;
            case 'name-asc':
                $productQuery->orderBy('nama', 'asc');
                break;
            case 'name-desc':
                $productQuery->orderBy('nama', 'desc');
                break;
            default:
                $productQuery->orderBy('urutan');
                break;
        }

        $products = $productQuery->get();

        return view('customer.dashboard', compact('user', 'orders', 'products', 'categories'));
    }

    /**
     * Cancel an unpaid order by customer.
     */
    public function cancelOrder(Order $order)
    {
        $user = Auth::guard('customer')->user();
        if (!$user || $order->user_id !== $user->id) {
            return redirect()->route('customer.dashboard')->with('error', 'Akses ditolak.');
        }

        if ($order->payment_status === 'verified' || $order->status === Order::STATUS_SELESAI) {
            return back()->with('error', 'Pesanan yang sudah dibayar atau selesai tidak dapat dibatalkan.');
        }

        $oldStatus = $order->status_label;
        $order = OrderService::updateStatus($order, Order::STATUS_CANCELLED);

        OrderNotifier::statusUpdated($order->fresh(), $oldStatus, $order->status_label);

        return redirect()->route('customer.dashboard')->with('success', "Pesanan #{$order->id} berhasil dibatalkan.");
    }

    /**
     * Update customer profile (username, email, phone).
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::guard('customer')->user();
        
        if (!$user) {
            return redirect()->route('login.customer');
        }

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $emailChanged = strcasecmp((string) $user->email, $validated['email']) !== 0;

        $payload = [
            'username' => $validated['username'],
            'email'    => $validated['email'],
            'phone'    => $validated['phone'] ?? $user->phone,
        ];

        if ($emailChanged) {
            $payload['email_verified_at'] = null;
        }

        $user->update($payload);

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice')
                ->with('success', 'Email berhasil diubah. Silakan verifikasi email baru Anda.');
        }

        return redirect()->route('customer.dashboard')->with('success', 'Profil berhasil diperbarui!');
    }
}
