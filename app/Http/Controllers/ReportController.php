<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    /**
     * Ambil rentang tanggal dari request beserta filter lain.
     */
    protected function filters(Request $request): array
    {
        $validated = $request->validate([
            'dari'   => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
            'status' => 'nullable|in:' . implode(',', array_keys(Order::STATUSES)),
            'metode' => 'nullable|string|max:50',
        ]);

        $dari   = ! empty($validated['dari']) ? Carbon::parse($validated['dari'])->startOfDay() : now()->startOfMonth();
        $sampai = ! empty($validated['sampai']) ? Carbon::parse($validated['sampai'])->endOfDay() : now()->endOfDay();

        return [
            'dari'   => $dari,
            'sampai' => $sampai,
            'status' => $validated['status'] ?? null,
            'metode' => $validated['metode'] ?? null,
        ];
    }

    /**
     * Query order sesuai filter periode/status/metode.
     */
    protected function orderQuery(array $filters)
    {
        return Order::with(['user', 'payments'])
            ->whereBetween('created_at', [$filters['dari'], $filters['sampai']])
            ->when($filters['status'], fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['metode'], fn ($q) => $q->where('payment_method', $filters['metode']));
    }

    public function index(Request $request)
    {
        $filters = $this->filters($request);

        $orders = $this->orderQuery($filters)->latest('id')->get();

        // Ringkasan
        $totalPendapatan = Payment::query()
            ->whereBetween('tanggal_bayar', [$filters['dari']->toDateString(), $filters['sampai']->toDateString()])
            ->when($filters['metode'], fn ($q) => $q->where('metode', $filters['metode']))
            ->sum('jumlah');

        $totalOrder  = $orders->count();
        $orderLunas  = $orders->filter(fn (Order $o) => $o->is_paid)->count();
        $sisaTagihan = $orders
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->sum(fn (Order $o) => $o->sisa_tagihan);

        // Pembayaran per metode
        $pembayaranPerMetode = Payment::query()
            ->whereBetween('tanggal_bayar', [$filters['dari']->toDateString(), $filters['sampai']->toDateString()])
            ->when($filters['metode'], fn ($q) => $q->where('metode', $filters['metode']))
            ->selectRaw('metode, COUNT(*) as jumlah_transaksi, SUM(jumlah) as total')
            ->groupBy('metode')
            ->orderByDesc('total')
            ->get();

        // 10 produk terlaris (order non-cancelled)
        $produkTerlaris = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$filters['dari'], $filters['sampai']])
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->when($filters['status'], fn ($q) => $q->where('orders.status', $filters['status']))
            ->when($filters['metode'], fn ($q) => $q->where('orders.payment_method', $filters['metode']))
            ->selectRaw('order_items.produk, SUM(order_items.quantity) as total_qty, SUM(order_items.unit_price * order_items.quantity) as total_omzet')
            ->groupBy('order_items.produk')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        $metodeList = Order::query()
            ->whereNotNull('payment_method')
            ->distinct()
            ->orderBy('payment_method')
            ->pluck('payment_method');

        return view('laporan.index', [
            'dari'                => $filters['dari'],
            'sampai'              => $filters['sampai'],
            'status'              => $filters['status'],
            'metode'              => $filters['metode'],
            'orders'              => $orders,
            'totalPendapatan'     => (int) $totalPendapatan,
            'totalOrder'          => $totalOrder,
            'orderLunas'          => $orderLunas,
            'sisaTagihan'         => (int) $sisaTagihan,
            'pembayaranPerMetode' => $pembayaranPerMetode,
            'produkTerlaris'      => $produkTerlaris,
            'metodeList'          => $metodeList,
            'statuses'            => Order::STATUSES,
        ]);
    }

    public function exportCsv(Request $request)
    {
        $filters = $this->filters($request);
        $query   = $this->orderQuery($filters)->latest('id');

        $filename = 'laporan_penjualan_' . $filters['dari']->format('Ymd') . '_' . $filters['sampai']->format('Ymd') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID Order', 'Tanggal', 'Pelanggan', 'No HP', 'Status',
                'Metode', 'Grand Total', 'Total Dibayar', 'Sisa Tagihan', 'Status Pembayaran',
            ]);

            $query->chunk(500, function ($orders) use ($handle) {
                foreach ($orders as $order) {
                    $dibayar = (int) $order->payments->sum('jumlah');

                    fputcsv($handle, [
                        $order->id,
                        $order->created_at ? $order->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') : '-',
                        $order->nama_pelanggan ?: ($order->user->username ?? '-'),
                        $order->no_hp ?: '-',
                        $order->status_label,
                        $order->payment_method ?: '-',
                        (int) $order->grand_total,
                        $dibayar,
                        max(0, (int) $order->grand_total - $dibayar),
                        $order->payment_status_label,
                    ]);
                }
            });

            fclose($handle);
        };

        ActivityLogService::log(
            'export_csv',
            'laporan',
            'Export CSV laporan penjualan diunduh oleh ' . auth()->user()->username
        );

        return response()->stream($callback, 200, $headers);
    }
}
