<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderReturn;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnApiController extends Controller
{
    public function index(Request $request)
    {
        $returns = OrderReturn::query()
            ->with(['payment:id,invoice_number', 'product:id,nama_produk'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(min(max($request->integer('per_page', 20), 1), 50));

        return response()->json(['success' => true, 'data' => $returns]);
    }

    public function store(Request $request, $paymentId)
    {
        $payment = Payment::where('id', $paymentId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validate([
            'product_id' => 'required|uuid|exists:products,id',
            'variant_id' => 'nullable|integer|exists:product_variants,id',
            'quantity' => 'required|integer|min:1|max:65535',
            'reason' => 'required|string|max:1000',
            'proof_image' => 'required|image|max:5120',
        ]);

        $path = $request->file('proof_image')->store('returns', 'public');

        $orderReturn = DB::transaction(function () use ($payment, $request, $validated, $path) {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $matchingItems = collect($lockedPayment->items ?? [])->filter(fn ($item) =>
                (string) ($item['id'] ?? '') === $validated['product_id']
                && (int) ($item['variant_id'] ?? 0) === (int) ($validated['variant_id'] ?? 0)
                && ($item['fulfillment_status'] ?? null) === 'completed'
            );

            if ($lockedPayment->status !== 'settlement' || $matchingItems->isEmpty()) {
                throw ValidationException::withMessages(['product_id' => ['Barang belum diterima atau tidak termasuk pesanan ini.']]);
            }

            $purchasedQuantity = $matchingItems->sum(fn ($item) => (int) ($item['quantity'] ?? 0));
            $alreadyReturned = OrderReturn::query()
                ->where('payment_id', $lockedPayment->id)
                ->where('product_id', $validated['product_id'])
                ->where('variant_id', $validated['variant_id'] ?? null)
                ->whereNotIn('status', ['rejected'])
                ->sum('quantity');

            if ($alreadyReturned + $validated['quantity'] > $purchasedQuantity) {
                throw ValidationException::withMessages(['quantity' => ['Jumlah retur melebihi jumlah barang yang dibeli.']]);
            }

            return OrderReturn::create([
                'payment_id' => $lockedPayment->id,
                'user_id' => $request->user()->id,
                'product_id' => $validated['product_id'],
                'variant_id' => $validated['variant_id'] ?? null,
                'quantity' => $validated['quantity'],
                'reason' => $validated['reason'],
                'proof_image' => $path,
                'status' => 'pending',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan retur berhasil dikirim.',
            'data' => $orderReturn,
        ], 201);
    }
}
