<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Seller;
use App\Services\MidtransGateway;
use App\Services\OrderFulfillmentService;
use App\Services\PaymentStatusService;
use App\Services\RajaOngkirService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderHistoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $filter = $request->get('filter', 'all');
        $baseQuery = Payment::with('returns')->where('user_id', $user->id);

        if ($filter === 'unpaid') {
            $baseQuery->where('status', 'pending');
            $orders = $baseQuery->orderBy('created_at', 'desc')->paginate(10);
        } elseif ($filter === 'paid') {
            $baseQuery->where('status', 'settlement');
            $orders = $baseQuery->orderBy('paid_at', 'desc')->orderBy('updated_at', 'desc')->paginate(10);
        } else {
            $orders = $baseQuery->orderBy('created_at', 'desc')->paginate(10);
        }

        $counts = Payment::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'settlement'])
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $unpaidCount = (int) ($counts['pending'] ?? 0);
        $paidCount = (int) ($counts['settlement'] ?? 0);

        return view('orders.index', compact('orders', 'filter', 'unpaidCount', 'paidCount'));
    }

    public function cancel(
        Request $request,
        string $invoice,
        MidtransGateway $midtrans,
        PaymentStatusService $statuses,
    ): RedirectResponse {
        $payment = Payment::query()
            ->where('user_id', $request->user()->id)
            ->where('invoice_number', $invoice)
            ->firstOrFail();

        if ($payment->status !== 'pending'
            || collect($payment->items ?? [])->contains(fn ($item) => ($item['fulfillment_status'] ?? 'new') !== 'new')) {
            return back()->with('error', 'Pesanan ini sudah tidak dapat dibatalkan.');
        }

        try {
            $midtrans->cancel($payment->invoice_number);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', 'Pembayaran tidak dapat dibatalkan saat ini.');
        }

        $statuses->fail($payment, 'cancel');
        if ($payment->fresh()->status !== 'cancel') {
            return back()->with('error', 'Pesanan sudah dibayar dan tidak dapat dibatalkan.');
        }

        return back()->with('success', "Pesanan {$invoice} berhasil dibatalkan.");
    }

    public function confirm(
        Request $request,
        string $invoice,
        OrderFulfillmentService $fulfillment,
    ): RedirectResponse {
        $validated = $request->validate([
            'seller_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $payment = Payment::query()
            ->where('user_id', $request->user()->id)
            ->where('invoice_number', $invoice)
            ->firstOrFail();

        $fulfillment->confirmReceipt(
            $payment,
            $request->user(),
            isset($validated['seller_id']) ? (int) $validated['seller_id'] : null,
        );

        return back()->with('success', "Pesanan {$invoice} dikonfirmasi diterima. Terima kasih!");
    }

    public function tracking(Request $request, string $invoice, RajaOngkirService $rajaOngkir): View
    {
        $payment = Payment::query()
            ->where('user_id', $request->user()->id)
            ->where('invoice_number', $invoice)
            ->firstOrFail();

        $orderItems = collect($payment->items ?? []);
        $sellerNames = Seller::query()
            ->whereIn('id', $orderItems->pluck('seller_id')->filter()->unique())
            ->pluck('nama_toko', 'id');

        $statusLabels = [
            'new' => 'Menunggu diproses',
            'processed' => 'Sedang diproses',
            'shipped' => 'Sudah dikirim',
            'in_transit' => 'Dalam perjalanan',
            'out_for_delivery' => 'Sedang diantar',
            'completed' => 'Selesai',
        ];

        $shipments = $orderItems
            ->groupBy(fn (array $item) => $item['seller_id'] ?? 'unknown')
            ->map(function ($items, $sellerId) use ($sellerNames, $statusLabels, $payment, $rajaOngkir) {
                $item = $items->first();
                $status = $item['fulfillment_status'] ?? 'new';
                $sellerShipping = collect($payment->shipping ?? [])
                    ->first(fn ($opt) => (int) ($opt['seller_id'] ?? 0) === (int) $sellerId);
                $courierCode = strtolower((string) ($sellerShipping['courier'] ?? $item['courier'] ?? ''));
                $resi = $item['resi'] ?? null;
                $liveWaybill = ($resi && $courierCode !== '' && $rajaOngkir->configured())
                    ? $rajaOngkir->waybill($resi, $courierCode)
                    : null;

                return [
                    'seller_id' => $sellerId === 'unknown' ? null : (int) $sellerId,
                    'seller_name' => $item['seller_name'] ?? $sellerNames->get((int) $sellerId) ?? 'Toko',
                    'status' => $status,
                    'status_label' => $statusLabels[$status] ?? 'Menunggu diproses',
                    'courier' => $item['courier'] ?? ($sellerShipping['courier_name'] ?? null),
                    'resi' => $resi,
                    'tracking_history' => $item['tracking_history'] ?? [],
                    'live_waybill' => $liveWaybill,
                    'items' => $items->values()->all(),
                ];
            })->values();

        return view('orders.tracking', compact('payment', 'shipments'));
    }
}
