<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\produk;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CartSyncService
{
    public static function lineKey(string $productId, ?int $variantId = null): string
    {
        return $variantId ? "{$productId}_{$variantId}" : $productId;
    }

    /**
     * @return array{0: string, 1: ?int}
     */
    public static function parseKey(string $key): array
    {
        $parts = explode('_', $key, 2);

        return [$parts[0], isset($parts[1]) && ctype_digit($parts[1]) ? (int) $parts[1] : null];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function items(?User $user): array
    {
        if (! $user) {
            return session()->get('cart', []);
        }

        $rows = CartItem::query()
            ->with(['product', 'variant'])
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get();

        $cart = [];
        foreach ($rows as $row) {
            $product = $row->product;
            if (! $product || ! $product->is_active) {
                continue;
            }
            $variant = $row->variant;
            if ($row->variant_id && (! $variant || (string) $variant->product_id !== (string) $product->id)) {
                continue;
            }

            $price = (float) $product->harga + (float) ($variant?->price_adjustment ?? 0);
            $stock = $variant ? (int) $variant->stock : (int) $product->stok;
            $key = self::lineKey($product->id, $row->variant_id);

            $cart[$key] = [
                'key' => $key,
                'id' => $product->id,
                'product_id' => $product->id,
                'variant_id' => $row->variant_id,
                'variant_name' => $variant?->name,
                'nama_produk' => $product->nama_produk.($variant ? " - {$variant->name}" : ''),
                'harga' => $price,
                'quantity' => (int) $row->quantity,
                'stok' => $stock,
                'seller_id' => $product->seller_id,
            ];
        }

        return $cart;
    }

    public function add(?User $user, produk $product, int $quantity, ?int $variantId = null, bool $replace = false): void
    {
        [$price, $stock, $variantName] = $this->resolveProductSpec($product, $variantId);

        if ($stock <= 0) {
            throw ValidationException::withMessages(['quantity' => ['Stok '.$product->nama_produk.' sudah habis.']]);
        }

        if ($user) {
            if ($replace) {
                CartItem::where('user_id', $user->id)->delete();
            }

            $existing = CartItem::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->where('variant_id', $variantId)
                ->first();

            $targetQty = ($existing && ! $replace) ? $existing->quantity + $quantity : $quantity;
            if ($targetQty > $stock) {
                throw ValidationException::withMessages(['quantity' => ["Jumlah melebihi stok yang tersedia ({$stock})."]]);
            }

            if ($existing) {
                $existing->update(['quantity' => $targetQty]);
            } else {
                CartItem::create([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                    'variant_id' => $variantId,
                    'quantity' => $targetQty,
                ]);
            }

            return;
        }

        $cart = $replace ? [] : session()->get('cart', []);
        $key = self::lineKey($product->id, $variantId);
        $targetQty = isset($cart[$key]) && ! $replace ? ((int) $cart[$key]['quantity'] + $quantity) : $quantity;

        if ($targetQty > $stock) {
            throw ValidationException::withMessages(['quantity' => ["Jumlah melebihi stok yang tersedia ({$stock})."]]);
        }

        $cart[$key] = [
            'key' => $key,
            'id' => $product->id,
            'product_id' => $product->id,
            'variant_id' => $variantId,
            'variant_name' => $variantName,
            'nama_produk' => $product->nama_produk.($variantName ? " - {$variantName}" : ''),
            'harga' => $price,
            'quantity' => $targetQty,
            'stok' => $stock,
            'seller_id' => $product->seller_id,
        ];
        session()->put('cart', $cart);
    }

    public function updateQuantity(?User $user, string $key, int $quantity): bool
    {
        [$productId, $variantId] = self::parseKey($key);
        $product = produk::with('variants')->where('is_active', true)->find($productId);
        if (! $product) {
            return false;
        }
        [$price, $stock] = $this->resolveProductSpec($product, $variantId);

        if ($quantity > $stock) {
            throw ValidationException::withMessages(['quantity' => ["Jumlah melebihi stok yang tersedia ({$stock})."]]);
        }

        if ($user) {
            $item = CartItem::query()
                ->where('user_id', $user->id)
                ->where('product_id', $productId)
                ->where('variant_id', $variantId)
                ->first();
            if (! $item) {
                return false;
            }
            $item->update(['quantity' => $quantity]);

            return true;
        }

        $cart = session()->get('cart', []);
        if (! isset($cart[$key])) {
            return false;
        }
        $cart[$key]['quantity'] = $quantity;
        $cart[$key]['harga'] = $price;
        $cart[$key]['stok'] = $stock;
        session()->put('cart', $cart);

        return true;
    }

    public function remove(?User $user, string $key): bool
    {
        if ($user) {
            [$productId, $variantId] = self::parseKey($key);

            return CartItem::query()
                ->where('user_id', $user->id)
                ->where('product_id', $productId)
                ->where('variant_id', $variantId)
                ->delete() > 0;
        }

        $cart = session()->get('cart', []);
        if (! isset($cart[$key])) {
            return false;
        }
        unset($cart[$key]);
        session()->put('cart', $cart);

        return true;
    }

    public function clear(?User $user): void
    {
        if ($user) {
            CartItem::where('user_id', $user->id)->delete();
        }
        session()->forget('cart');
    }

    public function mergeSessionToDatabase(User $user): void
    {
        $sessionCart = session()->get('cart', []);
        if (! is_array($sessionCart) || $sessionCart === []) {
            return;
        }

        foreach ($sessionCart as $key => $line) {
            $productId = (string) ($line['product_id'] ?? $line['id'] ?? self::parseKey((string) $key)[0]);
            $variantId = isset($line['variant_id']) && $line['variant_id'] !== '' ? (int) $line['variant_id'] : self::parseKey((string) $key)[1];
            $quantity = max(1, (int) ($line['quantity'] ?? 1));

            $product = produk::with('variants')->where('is_active', true)->find($productId);
            if (! $product) {
                continue;
            }
            try {
                [, $stock] = $this->resolveProductSpec($product, $variantId);
            } catch (ValidationException) {
                continue;
            }
            if ($stock <= 0) {
                continue;
            }

            $existing = CartItem::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->where('variant_id', $variantId)
                ->first();

            $mergedQty = min($stock, ($existing?->quantity ?? 0) + $quantity);
            if ($existing) {
                $existing->update(['quantity' => $mergedQty]);
            } else {
                CartItem::create([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                    'variant_id' => $variantId,
                    'quantity' => $mergedQty,
                ]);
            }
        }

        session()->forget('cart');
    }

    /**
     * @return array{0: float, 1: int, 2: ?string}
     */
    private function resolveProductSpec(produk $product, ?int $variantId): array
    {
        $product->loadMissing('variants');
        if ($variantId !== null) {
            $variant = $product->variants->firstWhere('id', $variantId);
            if (! $variant) {
                throw ValidationException::withMessages(['variant_id' => ['Varian produk tidak valid.']]);
            }

            return [(float) $product->harga + (float) $variant->price_adjustment, (int) $variant->stock, $variant->name];
        }

        if ($product->variants->isNotEmpty()) {
            throw ValidationException::withMessages(['variant_id' => ['Pilih varian produk terlebih dahulu.']]);
        }

        return [(float) $product->harga, (int) $product->stok, null];
    }
}
