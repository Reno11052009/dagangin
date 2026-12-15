<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use Illuminate\Http\Request;

class CartApiController extends Controller
{
    public function index(Request $request)
    {
        $cartItems = CartItem::with(['product', 'product.seller', 'variant'])
            ->where('user_id', $request->user()->id)
            ->get();

        $data = $cartItems->map(function ($item) {
            $price = (float) $item->product->harga;
            $stock = $item->product->stok;
            $name = $item->product->nama_produk;
            
            if ($item->variant) {
                $price += (float) $item->variant->price_adjustment;
                $stock = $item->variant->stock;
            }
            
            return [
                'id' => $item->id,
                'quantity' => $item->quantity,
                'variant_id' => $item->variant_id,
                'variant_name' => $item->variant->name ?? null,
                'product' => [
                    'id' => $item->product->id,
                    'nama_produk' => $name,
                    'condition' => $item->product->condition,
                    'harga' => $price,
                    'stok' => $stock,
                    'berat' => (int) ($item->product->berat ?? 1000),
                    'gambar' => $item->product->gambar_url,
                    'seller_id' => $item->product->seller_id,
                    'seller_name' => $item->product->seller->nama_toko ?? null,
                ]
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Isi keranjang',
            'data' => $data,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|uuid|exists:products,id',
            'variant_id' => 'nullable|integer|exists:product_variants,id',
            'quantity' => 'required|integer|min:1'
        ]);

        $item = CartItem::firstOrNew([
            'user_id' => $request->user()->id,
            'product_id' => $validated['product_id'],
            'variant_id' => $validated['variant_id'] ?? null,
        ]);

        $item->quantity = $item->exists ? $item->quantity + $validated['quantity'] : $validated['quantity'];
        $item->save();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil ditambahkan ke keranjang.',
            'data' => $item,
        ]);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1'
        ]);

        $item = CartItem::where('user_id', $request->user()->id)->findOrFail($id);
        $item->quantity = $validated['quantity'];
        $item->save();

        return response()->json([
            'success' => true,
            'message' => 'Kuantitas keranjang diperbarui.',
            'data' => $item,
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $item = CartItem::where('user_id', $request->user()->id)->findOrFail($id);
        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk dihapus dari keranjang.',
        ]);
    }

    public function clear(Request $request)
    {
        CartItem::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Keranjang dibersihkan.',
        ]);
    }
}
