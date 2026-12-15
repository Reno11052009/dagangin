<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\Voucher;
use App\Models\produk;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VoucherApiController extends Controller
{
    /**
     * Validasi kode voucher untuk keranjang dan hitung potongannya.
     */
    public function check(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'uuid', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'courier' => ['nullable', 'string', 'in:jne,pos,tiki'],
        ]);

        $voucher = Voucher::where('code', Str::upper($validated['code']))->first();

        if (! $voucher || ! $voucher->isUsable()) {
            return response()->json([
                'success' => false,
                'message' => 'Kode voucher tidak valid atau sudah kedaluwarsa.',
            ], 422);
        }

        // Hitung subtotal berdasarkan harga server, bukan dari klien.
        $products = produk::whereIn('id', collect($validated['items'])->pluck('product_id')->unique())
            ->get()
            ->keyBy('id');
        $variants = ProductVariant::whereIn(
            'id',
            collect($validated['items'])->pluck('variant_id')->filter()->unique()
        )->get()->keyBy('id');

        $subtotal = 0;
        $eligibleSubtotal = 0;
        foreach ($validated['items'] as $item) {
            $product = $products->get($item['product_id']);
            if (! $product) {
                continue;
            }
            
            $price = (float) $product->harga;
            if (isset($item['variant_id'])) {
                $variant = $variants->get($item['variant_id']);
                if ($variant) {
                    $price += (float) $variant->price_adjustment;
                }
            }
            $lineTotal = $price * (int) $item['quantity'];
            $subtotal += $lineTotal;
            if ($voucher->seller_id === null || (int) $product->seller_id === (int) $voucher->seller_id) {
                $eligibleSubtotal += $lineTotal;
            }
        }

        if ($eligibleSubtotal < (float) $voucher->min_purchase) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal belanja Rp '.number_format($voucher->min_purchase, 0, ',', '.').' untuk memakai voucher ini.',
            ], 422);
        }

        $discount = $voucher->discountFor($eligibleSubtotal);

        return response()->json([
            'success' => true,
            'message' => 'Voucher dapat dipakai.',
            'data' => [
                'code' => $voucher->code,
                'type' => $voucher->type,
                'value' => (float) $voucher->value,
                'discount' => $discount,
                'subtotal' => $subtotal,
                'eligible_subtotal' => $eligibleSubtotal,
            ],
        ]);
    }
}
