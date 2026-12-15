<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Seller;
use App\Services\MidtransGateway;
use App\Services\OrderFulfillmentService;
use App\Services\PaymentStatusService;
use App\Services\RajaOngkirService;
use Illuminate\Http\Request;

class OrderHistoryApiController extends Controller
{
    public function confirm(Request $request, string $invoice, OrderFulfillmentService $fulfillment)
    {
        $validated = $request->validate([
            'seller_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $payment = Payment::query()
            ->where('user_id', $request->user()->id)
            ->where('invoice_number', $invoice)
            ->firstOrFail();

        $updated = $fulfillment->confirmReceipt(
            $payment,
            $request->user(),
            isset($validated['seller_id']) ? (int) $validated['seller_id'] : null,
        );

        return response()->json([
            'success' => true,
            'message' => 'Pesanan dikonfirmasi diterima.',
            'data' => [
                'invoice_number' => $updated->invoice_number,
                'items' => $updated->items,
            ],
        ]);
    }
    public function cancel(Request $request, string $invoice, MidtransGateway $midtrans, PaymentStatusService $statuses)
    {
        $payment = Payment::query()
            ->where('user_id', $request->user()->id)
            ->where('invoice_number', $invoice)
            ->firstOrFail();

        if ($payment->status !== 'pending' || collect($payment->items ?? [])->contains(fn ($item) => ($item['fulfillment_status'] ?? 'new') !== 'new')) {
            return response()->json(['success' => false, 'message' => 'Pesanan ini sudah tidak dapat dibatalkan.'], 422);
        }

        try {
            $midtrans->cancel($payment->invoice_number);
        } catch (\Throwable $exception) {
            report($exception);
            return response()->json(['success' => false, 'message' => 'Pembayaran tidak dapat dibatalkan saat ini.'], 502);
        }

        $statuses->fail($payment, 'cancel');
        $updated = $payment->fresh();
        if ($updated->status !== 'cancel') {
            return response()->json(['success' => false, 'message' => 'Pesanan sudah dibayar dan tidak dapat dibatalkan.'], 409);
        }

        return response()->json(['success' => true, 'message' => 'Pesanan dibatalkan.', 'data' => ['invoice_number' => $invoice, 'status' => $updated->status]]);
    }

    public function tracking(Request $request, string $invoice, RajaOngkirService $rajaOngkir)
    {
        $payment = Payment::query()
            ->where('user_id', $request->user()->id)
            ->where('invoice_number', $invoice)
            ->firstOrFail();

        $orderItems = collect($payment->items ?? []);
        $sellerNames = Seller::query()->whereIn('id', $orderItems->pluck('seller_id')->filter()->unique())->pluck('nama_toko', 'id');
        $shipments = $orderItems
            ->groupBy(fn (array $item) => $item['seller_id'] ?? 'unknown')
            ->map(function ($items, $sellerId) use ($sellerNames, $payment, $rajaOngkir) {
                $item = $items->first();
                $sellerShipping = collect($payment->shipping ?? [])
                    ->first(fn ($opt) => (int) ($opt['seller_id'] ?? 0) === (int) $sellerId);
                $courierCode = strtolower((string) ($sellerShipping['courier'] ?? $item['courier'] ?? ''));
                $resi = $item['resi'] ?? null;
                $liveWaybill = ($resi && $courierCode !== '' && $rajaOngkir->configured())
                    ? $rajaOngkir->waybill($resi, $courierCode)
                    : null;

                return [
                    'seller_id' => $sellerId === 'unknown' ? null : (int) $sellerId,
                    'seller_name' => $item['seller_name'] ?? $sellerNames->get((int) $sellerId),
                    'status' => $item['fulfillment_status'] ?? 'new',
                    'status_label' => [
                        'new' => 'Menunggu diproses',
                        'processed' => 'Sedang diproses',
                        'shipped' => 'Sudah dikirim',
                        'in_transit' => 'Dalam perjalanan',
                        'out_for_delivery' => 'Sedang diantar',
                        'completed' => 'Selesai',
                    ][$item['fulfillment_status'] ?? 'new'] ?? 'Menunggu diproses',
                    'courier' => $item['courier'] ?? ($sellerShipping['courier_name'] ?? null),
                    'resi' => $resi,
                    'tracking_history' => $item['tracking_history'] ?? [],
                    'live_waybill' => $liveWaybill,
                    'items' => $items->map(fn (array $line) => [
                        'product_id' => $line['id'] ?? null,
                        'product_name' => $line['nama_produk'] ?? null,
                        'quantity' => (int) ($line['quantity'] ?? 0),
                    ])->values(),
                ];
            })->values();

        return response()->json([
            'success' => true,
            'message' => 'Pelacakan pesanan',
            'data' => [
                'invoice_number' => $payment->invoice_number,
                'payment_status' => $payment->status,
                'shipments' => $shipments,
            ],
        ]);
    }

    public function index(Request $request)
    {
        // Batasi jumlah baris yang dikembalikan agar akun dengan riwayat panjang
        // tidak memuat seluruh data sekaligus. Kontrak data tetap berupa list.
        $limit = min(max((int) $request->get('limit', 50), 1), 100);

        $orders = Payment::with('address')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function (Payment $payment) {
                return [
                    'id' => $payment->id,
                    'invoice_number' => $payment->invoice_number,
                    'status' => $payment->status,
                    'subtotal' => (float) $payment->subtotal,
                    'shipping_cost' => (float) $payment->shipping_cost,
                    'courier' => $payment->courier,
                    'shipping' => $payment->shipping,
                    'total' => (float) $payment->total,
                    'created_at' => $payment->created_at->toIso8601String(),
                    'items' => $payment->items,
                    'address' => $payment->address ? [
                        'recipient_name' => $payment->address->recipient_name,
                        'phone' => $payment->address->phone,
                        'address' => $payment->address->address,
                        'city_name' => $payment->address->city_name,
                        'province_name' => $payment->address->province_name,
                        'postal_code' => $payment->address->postal_code,
                    ] : null,
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Riwayat pesanan',
            'data' => $orders,
        ]);
    }
}
