<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Notifications\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SellerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $seller = $request->user()->seller;
        abort_unless($seller, 403);

        $payments = Payment::query()->where('status', 'settlement')->latest()->paginate(30)->withQueryString();
        $payments->setCollection($payments->getCollection()
            ->map(function (Payment $payment) use ($seller) {
                $items = collect($payment->items ?? [])->filter(fn ($item) => (int) ($item['seller_id'] ?? 0) === $seller->id)->values();

                return $items->isEmpty() ? null : ['payment' => $payment, 'items' => $items];
            })->filter()->values());

        return view('seller.orders', compact('payments', 'seller'));
    }

    public function update(Request $request, string $invoice): RedirectResponse
    {
        $seller = $request->user()->seller;
        abort_unless($seller, 403);
        $validated = $request->validate([
            'fulfillment_status' => ['required', 'in:processed,shipped,in_transit,out_for_delivery'],
            'resi' => ['nullable', 'string', 'max:100'],
        ]);
        if ($validated['fulfillment_status'] === 'shipped' && empty($validated['resi'])) {
            throw ValidationException::withMessages(['resi' => 'Nomor resi wajib diisi saat pesanan dikirim.']);
        }

        $payment = DB::transaction(function () use ($seller, $invoice, $validated) {
            $payment = Payment::where('invoice_number', $invoice)->lockForUpdate()->firstOrFail();
            abort_unless($payment->status === 'settlement', 422, 'Pesanan belum dibayar.');
            $items = $payment->items ?? [];
            $hasSellerItems = is_array($items) && collect($items)->contains(fn ($i) => (int) ($i['seller_id'] ?? 0) === (int) $seller->id);
            abort_unless($hasSellerItems, 404, 'Pesanan tidak ditemukan untuk toko ini.');

            $sellerShipping = collect($payment->shipping ?? [])->first(fn ($option) => (int) ($option['seller_id'] ?? 0) === (int) $seller->id);
            $courierName = $sellerShipping['courier_name'] ?? strtoupper((string) ($sellerShipping['courier'] ?? ''));
            $changed = false;

            foreach ($items as &$item) {
                if ((int) ($item['seller_id'] ?? 0) !== (int) $seller->id) {
                    continue;
                }
                $oldStatus = $item['fulfillment_status'] ?? 'new';
                $newStatus = $validated['fulfillment_status'];
                if (! $this->canTransition($oldStatus, $newStatus)) {
                    throw ValidationException::withMessages(['fulfillment_status' => 'Status pesanan tidak dapat mundur atau dilewati.']);
                }
                $trackingChanged = $newStatus === 'shipped'
                    && ! empty($validated['resi'])
                    && ($item['resi'] ?? null) !== $validated['resi'];

                if ($oldStatus !== $newStatus) {
                    $changed = true;
                    $item['fulfillment_status'] = $newStatus;
                    if ($newStatus === 'shipped') {
                        $item['resi'] = $validated['resi'];
                        if ($courierName !== '') {
                            $item['courier'] = $courierName;
                        }
                    }
                } elseif ($trackingChanged) {
                    $item['resi'] = $validated['resi'];
                }

                if ($oldStatus !== $newStatus || $trackingChanged) {
                    $history = $item['tracking_history'] ?? [];
                    $history[] = [
                        'status' => $newStatus,
                        'courier' => $item['courier'] ?? ($courierName !== '' ? $courierName : null),
                        'resi' => $item['resi'] ?? null,
                        'updated_at' => now()->toIso8601String(),
                    ];
                    $item['tracking_history'] = $history;
                }
            }
            unset($item);

            $payment->items = $items;
            $payment->save();

            if ($changed && $payment->user) {
                    $label = [
                        'processed' => 'sedang diproses',
                        'shipped' => 'telah dikirim',
                        'in_transit' => 'sedang dalam perjalanan',
                        'out_for_delivery' => 'sedang diantar',
                        'completed' => 'telah selesai',
                    ][$validated['fulfillment_status']];
                $payment->user->notify(new AppNotification(
                    title: 'Status pesanan diperbarui',
                    message: "Pesanan {$payment->invoice_number} dari {$seller->nama_toko} {$label}.",
                    kind: 'shipping',
                    payload: ['invoice_number' => $payment->invoice_number, 'status' => $validated['fulfillment_status'], 'resi' => $validated['resi'] ?? null],
                ));
            }

            return $payment;
        });

        return redirect()->route('seller.orders')->with('success', "Status {$payment->invoice_number} diperbarui.");
    }

    private function canTransition(string $current, string $next): bool
    {
        $allowed = [
            'new' => 'processed',
            'processed' => 'shipped',
            'shipped' => 'in_transit',
            'in_transit' => 'out_for_delivery',
        ];

        return $current === $next || ($allowed[$current] ?? null) === $next;
    }
}
