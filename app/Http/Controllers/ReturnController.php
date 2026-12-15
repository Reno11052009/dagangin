<?php

namespace App\Http\Controllers;

use App\Models\OrderReturn;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnController extends Controller
{
    public function store(Request $request, int $payment): RedirectResponse
    {
        $order = Payment::where('user_id', $request->user()->id)->findOrFail($payment);

        $validated = $request->validate([
            'item_key' => ['nullable', 'string', 'max:120'],
            'product_id' => ['required_without:item_key', 'nullable', 'uuid', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'min:1'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'reason' => ['required', 'string', 'max:1000'],
            'proof_image' => ['required', 'image', 'max:5120'],
        ]);

        if (! empty($validated['item_key'])) {
            $parts = explode('_', $validated['item_key'], 2);
            $productId = $parts[0];
            $variantId = isset($parts[1]) && ctype_digit($parts[1]) && (int) $parts[1] > 0 ? (int) $parts[1] : null;
        } else {
            $productId = (string) $validated['product_id'];
            $variantId = isset($validated['variant_id']) && $validated['variant_id'] !== '' ? (int) $validated['variant_id'] : null;
        }
        $quantity = max(1, (int) ($validated['quantity'] ?? 1));

        $path = $request->file('proof_image')->store('returns', 'public');

        DB::transaction(function () use ($order, $request, $productId, $variantId, $quantity, $validated, $path) {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($order->id);
            $matchingItems = collect($lockedPayment->items ?? [])->filter(fn ($item) =>
                (string) ($item['id'] ?? '') === $productId
                && (int) ($item['variant_id'] ?? 0) === (int) ($variantId ?? 0)
                && ($item['fulfillment_status'] ?? null) === 'completed'
            );

            if ($lockedPayment->status !== 'settlement' || $matchingItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'product_id' => ['Barang belum diterima atau tidak termasuk pesanan ini.'],
                ]);
            }

            $purchasedQuantity = $matchingItems->sum(fn ($item) => (int) ($item['quantity'] ?? 0));
            $alreadyReturned = OrderReturn::query()
                ->where('payment_id', $lockedPayment->id)
                ->where('product_id', $productId)
                ->where('variant_id', $variantId)
                ->whereNotIn('status', ['rejected'])
                ->sum('quantity');

            if ($alreadyReturned + $quantity > $purchasedQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => ['Jumlah retur melebihi jumlah barang yang dibeli.'],
                ]);
            }

            OrderReturn::create([
                'payment_id' => $lockedPayment->id,
                'user_id' => $request->user()->id,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'reason' => $validated['reason'],
                'proof_image' => $path,
                'status' => 'pending',
            ]);
        });

        return back()->with('success', 'Pengajuan retur dikirim untuk ditinjau.');
    }
}
