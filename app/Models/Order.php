<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    const STATUS_ORDER       = 'order';
    const STATUS_ON_PROGRESS = 'on_progress';
    const STATUS_DIKEMAS     = 'dikemas';   // Perlu Dikemas (khusus e-commerce/Midtrans)
    const STATUS_DIKIRIM     = 'dikirim';   // Sedang Dikirim (khusus e-commerce/Midtrans)
    const STATUS_SELESAI     = 'selesai';
    const STATUS_CANCELLED   = 'cancelled';

    // Status untuk order manual (WA & Nota)
    const STATUSES_MANUAL = [
        self::STATUS_ORDER       => 'Order Baru',
        self::STATUS_ON_PROGRESS => 'Sedang Dikerjakan',
        self::STATUS_SELESAI     => 'Selesai',
        self::STATUS_CANCELLED   => 'Dibatalkan',
    ];

    // Status untuk order e-commerce (Midtrans)
    const STATUSES_ECOMMERCE = [
        self::STATUS_ORDER       => 'Menunggu Pembayaran',
        self::STATUS_DIKEMAS     => 'Perlu Dikemas',
        self::STATUS_DIKIRIM     => 'Sedang Dikirim',
        self::STATUS_SELESAI     => 'Selesai',
        self::STATUS_CANCELLED   => 'Dibatalkan',
    ];

    // Semua status (gabungan untuk validasi)
    const STATUSES = [
        self::STATUS_ORDER       => 'Order Baru',
        self::STATUS_ON_PROGRESS => 'Sedang Dikerjakan',
        self::STATUS_DIKEMAS     => 'Perlu Dikemas',
        self::STATUS_DIKIRIM     => 'Sedang Dikirim',
        self::STATUS_SELESAI     => 'Selesai',
        self::STATUS_CANCELLED   => 'Dibatalkan',
    ];

    protected $fillable = [
        'user_id', 'branch_id', 'kategori', 'total', 'keterangan',
        'status', 'nama_pelanggan', 'no_hp', 'alamat',
        'shipping_province', 'shipping_regency', 'shipping_district', 'shipping_village', 'shipping_detail',
        'kurir', 'nomor_resi', 'shipping_cost',
        'shipping_courier', 'shipping_service', 'shipping_etd', 'shipping_weight_gram',
        'shipping_destination_id', 'shipping_postal_code', 'shipping_rate_source',
        'shipping_quote_ref', 'shipping_locked_at',
        'receipt_path', 'payment_status', 'payment_method', 'payment_verified_by', 'payment_verified_at',
        'snap_token', 'midtrans_order_id', 'midtrans_attempt', 'stock_deducted',
    ];

    protected $casts = [
        'total'                => 'integer',
        'shipping_cost'        => 'integer',
        'shipping_weight_gram' => 'integer',
        'shipping_locked_at'   => 'datetime',
        'payment_verified_at'  => 'datetime',
        'midtrans_attempt'     => 'integer',
        'stock_deducted'       => 'boolean',
    ];

    /**
     * Apakah ongkos kirim sudah dibekukan (snapshot final dan valid > 0).
     */
    public function hasFrozenShipping(): bool
    {
        return $this->shipping_locked_at !== null && (int) $this->shipping_cost > 0;
    }

    /**
     * Apakah alamat dan ongkir sudah dikunci sehingga tidak boleh diubah oleh customer.
     */
    public function isShippingLocked(): bool
    {
        if ($this->payment_status === 'verified' || $this->is_paid) {
            return true;
        }

        if ($this->shipping_locked_at !== null) {
            return true;
        }

        if (! empty($this->midtrans_order_id)
            && $this->status !== self::STATUS_CANCELLED
            && ! in_array($this->payment_status, ['expired', 'failed'], true)) {
            return true;
        }

        return false;
    }

    /**
     * Apakah order ini menggunakan pembayaran Midtrans (e-commerce)?
     */
    public function isMidtrans(): bool
    {
        return $this->payment_method === 'midtrans';
    }

    /**
     * Total tagihan sudah termasuk ongkos kirim.
     */
    public function getGrandTotalAttribute(): int
    {
        return (int) $this->total + (int) ($this->shipping_cost ?? 0);
    }

    /**
     * Check if this order contains only e-commerce products.
     */
    public function isEcommerce(): bool
    {
        $this->loadMissing('items.product');

        if ($this->items->isEmpty()) {
            return false;
        }

        return $this->items->every(function ($item) {
            return $item->product && $item->product->isEcommerce();
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Total amount already paid.
     */
    public function getTotalDibayarAttribute(): int
    {
        return (int) $this->payments()->sum('jumlah');
    }

    /**
     * Remaining balance (termasuk ongkos kirim).
     */
    public function getSisaTagihanAttribute(): int
    {
        return max(0, $this->grand_total - $this->total_dibayar);
    }

    /**
     * Apakah order sudah lunas.
     */
    public function getIsPaidAttribute(): bool
    {
        return $this->sisa_tagihan <= 0;
    }

    /**
     * Status pembayaran dalam bahasa manusia.
     */
    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'verified' => 'Lunas / Terverifikasi',
            'pending'  => 'Menunggu Verifikasi',
            'rejected' => 'Ditolak',
            'expired'  => 'Kedaluwarsa',
            default    => $this->is_paid ? 'Lunas' : 'Belum Bayar',
        };
    }

    /**
     * Status badge color helper - mendukung status e-commerce baru.
     */
    public function getStatusBadgeAttribute(): string
    {
        switch ($this->status) {
            case self::STATUS_ORDER:
                return 'badge-primary';
            case self::STATUS_ON_PROGRESS:
            case self::STATUS_DIKEMAS:
                return 'badge-warning';
            case self::STATUS_DIKIRIM:
                return 'badge-info';
            case self::STATUS_SELESAI:
                return 'badge-success';
            case self::STATUS_CANCELLED:
                return 'badge-danger';
            default:
                return 'badge-primary';
        }
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return $this->getStatusBadgeAttribute();
    }

    /**
     * Accessor for receipt URL (public storage path)
     */
    public function getReceiptUrlAttribute()
    {
        return $this->receipt_path ? asset('storage/receipts/' . $this->receipt_path) : null;
    }

    /**
     * Status label - untuk Midtrans pakai label e-commerce, untuk manual pakai label biasa.
     */
    public function getStatusLabelAttribute(): string
    {
        if ($this->isMidtrans()) {
            return self::STATUSES_ECOMMERCE[$this->status] ?? ucfirst($this->status);
        }
        return self::STATUSES_MANUAL[$this->status] ?? self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Scope: filter by status.
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }
}
