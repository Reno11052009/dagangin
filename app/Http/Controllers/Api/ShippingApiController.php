<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ShippingApiController extends Controller
{
    /**
     * Hitung pilihan ongkos kirim untuk keranjang.
     */
    public function cost(Request $request, ShippingService $shipping)
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'uuid', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'address_id' => ['required', 'integer'],
            'couriers' => ['nullable', 'array', 'min:1'],
            'couriers.*' => ['required', 'string', 'in:jne,pos,tiki'],
        ]);

        $address = $request->user()->addresses()->findOrFail($validated['address_id']);
        if (! $address->city_id) {
            return response()->json([
                'success' => false,
                'message' => 'Kota tujuan alamat ini belum terhubung ke RajaOngkir. Perbarui alamat dan pilih kota/kabupaten.',
            ], 422);
        }

        try {
            $options = $shipping->options(
                $validated['items'],
                (int) $address->city_id,
                $validated['couriers'] ?? array_keys(config('rajaongkir.couriers')),
            );
        } catch (\Throwable $exception) {
            Log::warning('Gagal menghitung ongkir API', ['message' => $exception->getMessage()]);

            return response()->json(['success' => false, 'message' => 'Ongkos kirim belum dapat dihitung. '.$exception->getMessage()], 502);
        }

        return response()->json(['success' => true, 'message' => 'Pilihan ongkos kirim berhasil dihitung.', 'data' => [
            'options' => $options,
            'shipping_cost' => null,
            'grouped' => collect($options)->groupBy(fn ($option) => $option['seller_id'] ?? 0)->values(),
        ]]);
    }
}
