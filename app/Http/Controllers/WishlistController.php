<?php

namespace App\Http\Controllers;

use App\Models\produk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $products = $request->user()->wishlists()->with('product')->latest()->get()
            ->pluck('product')->filter();

        return view('wishlist.index', compact('products'));
    }

    public function toggle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'uuid', 'exists:products,id'],
        ]);
        $product = $validated['product_id'];
        produk::findOrFail($product);
        $wishlist = $request->user()->wishlists()->where('product_id', $product)->first();

        if ($wishlist) {
            $wishlist->delete();
        } else {
            $request->user()->wishlists()->create(['product_id' => $product]);
        }

        return back()->with('success', $wishlist ? 'Produk dihapus dari favorit.' : 'Produk ditambahkan ke favorit.');
    }
}
