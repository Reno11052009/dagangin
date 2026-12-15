<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\produk;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SellerDashboardController extends Controller
{
    /**
     * Ringkasan performa toko penjual.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->startOfDay() : now()->startOfDay();
        $from = isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : $to->copy()->subDays(29);

        if ($from->gt($to) || $from->diffInDays($to) > 365) {
            return response()->json(['success' => false, 'message' => 'Rentang laporan maksimal 366 hari.'], 422);
        }

        $seller = $request->user()->seller;
        $payments = $this->paymentsForSeller($seller->id, $from, $to);

        $paidStatuses = ['settlement', 'capture'];
        $revenue = 0.0;
        $orderCount = 0;
        $pendingShipment = 0;
        $statusCounts = ['new' => 0, 'processed' => 0, 'shipped' => 0, 'in_transit' => 0, 'out_for_delivery' => 0, 'completed' => 0];
        $productSales = [];
        $daily = [];

        foreach ($payments as $payment) {
            $sellerItems = collect($payment->items ?? [])
                ->filter(fn ($item) => (int) ($item['seller_id'] ?? 0) === (int) $seller->id);

            if ($sellerItems->isEmpty()) {
                continue;
            }

            $day = $payment->created_at->toDateString();
            $daily[$day] ??= ['date' => $day, 'revenue' => 0.0, 'orders' => 0, 'units' => 0];
            $daily[$day]['orders']++;

            foreach ($sellerItems as $item) {
                if (in_array($payment->status, $paidStatuses, true)) {
                    $lineRevenue = $payment->sellerItemNetAmount($item, (int) $seller->id);
                    $revenue += $lineRevenue;
                    $daily[$day]['revenue'] += $lineRevenue;
                }
                $daily[$day]['units'] += (int) $item['quantity'];

                $status = $item['fulfillment_status'] ?? 'new';
                if (array_key_exists($status, $statusCounts)) {
                    $statusCounts[$status]++;
                }
                if ($status === 'new' || $status === 'processed') {
                    $pendingShipment++;
                }

                $productId = (string) ($item['id'] ?? '');
                $productSales[$productId] = ($productSales[$productId] ?? 0) + (int) $item['quantity'];
            }

            $orderCount++;
        }

        // Produk terlaris berdasarkan kuantitas pada pesanan.
        arsort($productSales);
        $topProductIds = array_slice(array_keys($productSales), 0, 5, true);
        $topProducts = produk::whereIn('id', $topProductIds)->get()->map(fn (produk $product) => [
            'id' => $product->id,
            'nama' => $product->nama_produk,
            'terjual_pesanan' => $productSales[$product->id] ?? 0,
            'stok' => $product->stok,
        ])->sortByDesc('terjual_pesanan')->values();

        $salesTrend = collect();
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $key = $date->toDateString();
            $salesTrend->push($daily[$key] ?? ['date' => $key, 'revenue' => 0.0, 'orders' => 0, 'units' => 0]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ringkasan toko',
            'data' => [
                'balance' => $seller->balance,
                'revenue' => $revenue,
                'order_count' => $orderCount,
                'pending_shipment' => $pendingShipment,
                'product_count' => $seller->products()->count(),
                'status_counts' => $statusCounts,
                'top_products' => $topProducts,
                'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
                'sales_trend' => $salesTrend,
            ],
        ]);
    }

    /**
     * Ambil seluruh pembayaran yang memuat item milik penjual ini.
     *
     * Memakai pencarian string JSON agar portabel di MySQL maupun SQLite
     * (JSON_CONTAINS di MySQL sensitif terhadap tipe data integer/string).
     *
     * @return \Illuminate\Support\Collection<int, Payment>
     */
    private function paymentsForSeller(int $sellerId, $from, $to)
    {
        return Payment::query()
            ->with('voucher')
            ->whereIn('status', ['settlement', 'capture'])
            ->whereBetween('created_at', [$from, $to->copy()->endOfDay()])
            ->where(function($q) use ($sellerId) {
                $q->where('items', 'like', '%"seller_id":'.$sellerId.',%')
                  ->orWhere('items', 'like', '%"seller_id":'.$sellerId.'}%');
            })
            ->get();
    }
}
