<?php

namespace App\Http\Controllers;

use App\Models\produk;
use App\Services\CartSyncService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function add(Request $request, CartSyncService $cartSync)
    {
        $validated = $request->validate([
            'product_id' => 'required|uuid|exists:products,id',
            'variant_id' => 'nullable|integer|min:1',
            'quantity' => 'nullable|integer|min:1',
        ]);

        $product = produk::with('variants')->where('is_active', true)->findOrFail($validated['product_id']);
        $quantity = (int) ($validated['quantity'] ?? 1);
        $variantId = isset($validated['variant_id']) && $validated['variant_id'] !== '' ? (int) $validated['variant_id'] : null;

        try {
            $cartSync->add($request->user(), $product, $quantity, $variantId);
        } catch (ValidationException $exception) {
            return redirect()->back()->with('error', collect($exception->errors())->flatten()->first() ?? 'Gagal menambah ke keranjang.');
        }

        return redirect()->back()
            ->with('success', $product->nama_produk.' ditambahkan ke keranjang.');
    }

    public function buyNow(Request $request, CartSyncService $cartSync)
    {
        $validated = $request->validate([
            'product_id' => 'required|uuid|exists:products,id',
            'variant_id' => 'nullable|integer|min:1',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = produk::with('variants')->where('is_active', true)->findOrFail($validated['product_id']);
        $variantId = isset($validated['variant_id']) && $validated['variant_id'] !== '' ? (int) $validated['variant_id'] : null;

        try {
            $cartSync->add($request->user(), $product, (int) $validated['quantity'], $variantId, replace: true);
        } catch (ValidationException $exception) {
            return redirect()->back()->with('error', collect($exception->errors())->flatten()->first() ?? 'Tidak dapat memproses beli sekarang.');
        }

        if (! auth()->check()) {
            session()->put('url.intended', route('checkout.show'));

            return redirect()->route('login')
                ->with('info', 'Silakan login terlebih dahulu untuk melanjutkan pembayaran.');
        }

        return redirect()->route('checkout.show');
    }

    public function show(Request $request, CartSyncService $cartSync)
    {
        $cart = $cartSync->items($request->user());

        return view('cart', compact('cart'));
    }

    public function update(Request $request, string $id, CartSyncService $cartSync)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        try {
            $updated = $cartSync->updateQuantity($request->user(), $id, (int) $request->quantity);
        } catch (ValidationException $exception) {
            return redirect()->back()->with('error', collect($exception->errors())->flatten()->first() ?? 'Jumlah melebihi stok.');
        }

        return $updated
            ? redirect()->back()->with('success', 'Jumlah produk diperbarui.')
            : redirect()->back();
    }

    public function remove(Request $request, string $id, CartSyncService $cartSync)
    {
        $removed = $cartSync->remove($request->user(), $id);

        return $removed
            ? redirect()->back()->with('success', 'Produk dihapus dari keranjang.')
            : redirect()->back();
    }
}
