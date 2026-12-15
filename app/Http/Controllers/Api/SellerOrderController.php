<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SellerOrderController extends Controller
{
    public function index(Request $request)
    {
        $seller = $request->user()->seller;
        // Cari payment yang berisi item milik seller ini.
        $payments = Payment::whereIn('status', ['settlement', 'capture'])->where(function($q) use ($seller) {
            $q->where('items', 'like', '%"seller_id":'.$seller->id.',%')
              ->orWhere('items', 'like', '%"seller_id":'.$seller->id.'}%');
        })
            ->latest()
            ->get()
            ->map(function ($payment) use ($seller) {
                // Filter items hanya milik seller ini.
                $sellerItems = array_values(array_filter($payment->items, function ($item) use ($seller) {
                    return (int) ($item['seller_id'] ?? 0) === (int) $seller->id;
                }));

                $payment->items = $sellerItems;
                $payment->subtotal = collect($sellerItems)->sum(fn ($i) => $i['harga'] * $i['quantity']);
                $payment->total = $payment->subtotal;

                return $payment;
            })
            ->filter(fn ($payment) => count($payment->items) > 0);

        return response()->json([
            'success' => true,
            'data' => $payments->values(),
        ]);
    }

    /**
     * Perbarui status pemenuhan pesanan untuk toko ini.
     *
     * Status pengiriman disimpan per-penjual di dalam JSON items agar tidak
     * mengganti status pembayaran Midtrans pada kolom payments.status.
     */
    public function updateStatus(Request $request, $invoiceNumber)
    {
        $seller = $request->user()->seller;
        $validated = $request->validate([
            'fulfillment_status' => 'required|in:new,processed,shipped,in_transit,out_for_delivery',
            'resi' => 'required_if:fulfillment_status,shipped|nullable|string|max:100',
            'courier' => 'nullable|string|max:100',
        ]);

        [$payment, $courierName] = DB::transaction(function () use ($seller, $invoiceNumber, $validated) {
            $payment = Payment::where('invoice_number', $invoiceNumber)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'settlement') {
                throw ValidationException::withMessages(['payment' => ['Pesanan belum dibayar.']]);
            }

            $items = $payment->items;
            if (! is_array($items) || ! collect($items)->contains(fn ($i) => (int) ($i['seller_id'] ?? 0) === (int) $seller->id)) {
                abort(404, 'Pesanan tidak ditemukan untuk toko ini.');
            }

            $sellerShipping = collect($payment->shipping ?? [])->first(fn ($option) => (int) ($option['seller_id'] ?? 0) === (int) $seller->id);
            $courierName = $validated['courier'] ?? $sellerShipping['courier_name'] ?? strtoupper((string) ($sellerShipping['courier'] ?? ''));

            $positions = [
                'new' => 0,
                'processed' => 1,
                'shipped' => 2,
                'in_transit' => 3,
                'out_for_delivery' => 4,
                'completed' => 5,
            ];

            $items = collect($items)->map(function ($item) use ($seller, $validated, $courierName, $positions) {
                if ((int) ($item['seller_id'] ?? 0) === (int) $seller->id) {
                    $oldStatus = $item['fulfillment_status'] ?? 'new';
                    $newStatus = $validated['fulfillment_status'];
                    if (($positions[$newStatus] ?? -1) < ($positions[$oldStatus] ?? -1)
                        || ($positions[$newStatus] ?? -1) > ($positions[$oldStatus] ?? -1) + 1) {
                        throw ValidationException::withMessages(['fulfillment_status' => ['Status pesanan harus diperbarui bertahap dan tidak dapat dimundurkan.']]);
                    }

                    $statusChanged = $oldStatus !== $newStatus;
                    $trackingChanged = $newStatus === 'shipped'
                        && ((! empty($validated['resi']) && ($item['resi'] ?? null) !== $validated['resi'])
                            || (! empty($validated['courier']) && ($item['courier'] ?? null) !== $validated['courier']));

                    $item['fulfillment_status'] = $newStatus;
                    if ($newStatus === 'shipped' && ! empty($validated['resi'])) {
                        $item['resi'] = $validated['resi'];
                    }
                    if ($newStatus === 'shipped' && ! empty($validated['courier'])) {
                        $item['courier'] = $courierName;
                    } elseif ($newStatus === 'shipped' && $courierName !== '') {
                        $item['courier'] = $courierName;
                    }

                    if ($statusChanged || $trackingChanged) {
                        $history = $item['tracking_history'] ?? [];
                        $history[] = [
                            'status' => $newStatus,
                            'courier' => $item['courier'] ?? null,
                            'resi' => $item['resi'] ?? null,
                            'updated_at' => now()->toIso8601String(),
                        ];
                        $item['tracking_history'] = $history;
                    }
                }

                return $item;
            })->all();

            $payment->items = $items;
            $payment->save();

            return [$payment, $courierName];
        });

            $this->notifyBuyer($payment, $seller, $validated['fulfillment_status'], $validated['resi'] ?? null, $courierName);

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan diperbarui.',
            'data' => $payment,
        ]);
    }

    /**
     * Beri tahu pembeli saat status pesanannya berubah.
     */
    private function notifyBuyer(Payment $payment, $seller, string $status, ?string $resi, ?string $courier): void
    {
        $labels = [
            'processed' => 'sedang diproses',
            'shipped' => 'telah dikirim',
            'in_transit' => 'sedang dalam perjalanan',
            'out_for_delivery' => 'sedang diantar',
            'completed' => 'telah selesai',
        ];

        if (! isset($labels[$status])) {
            return;
        }

        $suffix = $status === 'shipped' && $resi ? " (resi: {$resi})" : '';

        $payment->user?->notify(new AppNotification(
            title: 'Status pesanan diperbarui',
            message: "Pesanan {$payment->invoice_number} dari {$seller->nama_toko} {$labels[$status]}{$suffix}.",
            kind: 'shipping',
            payload: [
                'invoice_number' => $payment->invoice_number,
                'status' => $status,
                'courier' => $courier,
                'resi' => $resi,
            ],
        ));
    }
}
