<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\produk;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistApiController extends Controller
{
    public function index(Request $request)
    {
        $items = $request->user()->wishlists()
            ->with('product')
            ->latest()
            ->get()
            ->map(function (Wishlist $wishlist) {
                $product = $wishlist->product;

                return [
                    'wishlist_id' => $wishlist->id,
                    'product' => $product ? [
                        'id' => $product->id,
                        'nama' => $product->nama_produk,
                        'harga' => (float) $product->harga,
                        'stok' => $product->stok,
                        'gambar' => $product->gambar_url ? url($product->gambar_url) : null,
                        'rating_average' => $product->rating_average,
                    ] : null,
                ];
            })
            ->filter(fn (array $item) => $item['product'] !== null)
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Daftar favorit',
            'data' => $items,
        ]);
    }

    /**
     * Tambah atau hapus produk dari favorit (toggle).
     */
    public function toggle(Request $request, string $productId)
    {
        produk::findOrFail($productId);

        $existing = $request->user()->wishlists()->where('product_id', $productId)->first();

        if ($existing) {
            $existing->delete();

            return response()->json([
                'success' => true,
                'message' => 'Dihapus dari favorit.',
                'data' => ['favorited' => false],
            ]);
        }

        $request->user()->wishlists()->create(['product_id' => $productId]);

        return response()->json([
            'success' => true,
            'message' => 'Ditambahkan ke favorit.',
            'data' => ['favorited' => true],
        ], 201);
    }

    /**
     * Daftar ID produk yang difavoritkan pembeli (untuk penanda di katalog).
     */
    public function ids(Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'ID produk favorit',
            'data' => $request->user()->wishlists()->pluck('product_id'),
        ]);
    }
}
