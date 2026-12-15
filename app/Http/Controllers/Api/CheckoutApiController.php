<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutApiController extends Controller
{
    public function __invoke(Request $request, CheckoutService $checkout): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'uuid', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'address_id' => ['required', 'integer', 'exists:addresses,id'],
            'shipping_selections' => ['required', 'array', 'min:1'],
            'shipping_selections.*.seller_id' => ['nullable', 'integer', 'min:1'],
            'shipping_selections.*.courier' => ['required', 'string', 'in:jne,pos,tiki'],
            'shipping_selections.*.service' => ['required', 'string', 'max:100'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
        ]);

        $payment = $checkout->create($request->user(), $validated['items'], [
            'finish' => route('payment.success'),
            'unfinish' => route('payment.pending'),
            'error' => route('payment.failed'),
        ], [
            'address_id' => $validated['address_id'],
            'shipping_selections' => $validated['shipping_selections'],
            'voucher_code' => $validated['voucher_code'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan siap dibayar.',
            'data' => [
                'payment_id' => $payment->id,
                'invoice_number' => $payment->invoice_number,
                'status' => $payment->status,
                'subtotal' => (float) $payment->subtotal,
                'shipping_cost' => (float) $payment->shipping_cost,
                'shipping' => $payment->shipping,
                'discount' => (float) $payment->discount,
                'voucher_code' => $payment->voucher_code,
                'total' => (float) $payment->total,
                'snap_token' => $payment->transaction_id,
                'client_key' => config('midtrans.client_key'),
                'payment_url' => config('midtrans.is_production')
                    ? 'https://app.midtrans.com/snap/v2/vtweb/'.$payment->transaction_id
                    : 'https://app.sandbox.midtrans.com/snap/v2/vtweb/'.$payment->transaction_id,
            ],
        ], 201);
    }
}
