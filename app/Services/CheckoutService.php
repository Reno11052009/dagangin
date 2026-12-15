<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\produk;
use App\Models\User;
use App\Models\Voucher;
use App\Notifications\AppNotification;
use App\Services\ShippingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private MidtransGateway $midtrans,
        private ShippingService $shippingService,
    ) {}

    /**
     * @param  array<int, array{product_id: string, quantity: int}>  $lines
     * @param  array{address_id?: int|null, courier?: string|null, voucher_code?: string|null}  $options
     */
    public function create(User $user, array $lines, array $callbacks = [], array $options = []): Payment
    {
        $lines = array_values(array_map(fn (array $line, $key) => [
            ...$line,
            'product_id' => $line['product_id'] ?? $line['id'] ?? $key,
            'quantity' => (int) ($line['quantity'] ?? 0),
            'variant_id' => $line['variant_id'] ?? null,
        ], $lines, array_keys($lines)));
        $quantities = $this->quantitiesByProduct($lines);

        return DB::transaction(function () use ($user, $lines, $quantities, $callbacks, $options) {
            $productIds = [];
            foreach (array_keys($quantities) as $key) {
                $parts = explode('_', $key);
                $productIds[] = $parts[0];
            }
            $productIds = array_unique($productIds);

            $products = produk::query()
                ->with(['variants', 'seller'])
                ->where('is_active', true)
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Kita asumsikan user tidak kirim ID produk yang salah, jika ya nanti error di bawah.
            
            $items = [];
            $subtotal = 0;

            foreach ($quantities as $key => $quantity) {
                $parts = explode('_', $key);
                $productId = $parts[0];
                $variantId = isset($parts[1]) ? (int) $parts[1] : null;

                $product = $products->get($productId);
                if (!$product) {
                    throw ValidationException::withMessages([
                        'items' => ['Salah satu produk sudah tidak tersedia.'],
                    ]);
                }

                $price = (float) $product->harga;
                $stock = $product->stok;
                $variantName = null;

                if ($variantId) {
                    $variant = $product->variants->firstWhere('id', $variantId);
                    if (!$variant) {
                        throw ValidationException::withMessages([
                            'items' => ["Varian produk {$product->nama_produk} tidak valid."],
                        ]);
                    }
                    $price += (float) $variant->price_adjustment;
                    $stock = $variant->stock;
                    $variantName = $variant->name;
                }

                if ($stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => ["Stok {$product->nama_produk} " . ($variantName ? "($variantName) " : "") . "tersisa {$stock}."],
                    ]);
                }

                $items[] = [
                    'id' => $product->id,
                    'variant_id' => $variantId,
                    'nama_produk' => $product->nama_produk . ($variantName ? " - $variantName" : ""),
                    'condition' => $product->condition,
                    'harga' => $price,
                    'quantity' => $quantity,
                    'gambar' => $product->gambar,
                    'seller_id' => $product->seller_id,
                    'seller_name' => $product->seller?->nama_toko,
                    'berat' => (int) ($product->berat ?? 1000),
                ];
                $subtotal += $price * $quantity;
            }

            if (! empty($options['address_id'])) {
                $user->addresses()->findOrFail($options['address_id']);
            }

            $shipping = null;
            $shippingCost = 0;
            $courier = null;
            if (! empty($options['shipping_selections'])) {
                $address = $user->addresses()->findOrFail($options['address_id'] ?? 0);
                if (! $address->city_id) {
                    throw ValidationException::withMessages([
                        'address_id' => ['Pilih ulang kota/kabupaten pada alamat pengiriman sebelum checkout.'],
                    ]);
                }
                $resolved = $this->shippingService->resolve($lines, (int) $address->city_id, $options['shipping_selections']);
                $shipping = $resolved['shipping'];
                $shippingCost = $resolved['shipping_cost'];
                $courier = collect($shipping)->pluck('courier')->unique()->implode(',');
            } elseif (config('rajaongkir.require_checkout_shipping', true)) {
                throw ValidationException::withMessages([
                    'shipping_selections' => ['Hitung ongkir dan pilih layanan untuk setiap toko sebelum checkout.'],
                ]);
            }

            $total = $subtotal + $shippingCost;

            // Terapkan voucher bila kode valid.
            $voucher = null;
            $discount = 0.0;
            if (! empty($options['voucher_code'])) {
                $voucher = Voucher::where('code', Str::upper($options['voucher_code']))->lockForUpdate()->first();

                if (! $voucher || ! $voucher->isUsable()) {
                    throw ValidationException::withMessages([
                        'voucher_code' => ['Kode voucher tidak valid atau sudah kedaluwarsa.'],
                    ]);
                }

                $eligibleSubtotal = $voucher->seller_id === null
                    ? $subtotal
                    : collect($items)->where('seller_id', $voucher->seller_id)->sum(fn ($item) => $item['harga'] * $item['quantity']);
                $discount = $voucher->discountFor($eligibleSubtotal);

                if ($discount <= 0) {
                    throw ValidationException::withMessages([
                        'voucher_code' => ['Minimal belanja untuk voucher ini belum terpenuhi.'],
                    ]);
                }
            }

            $total = max(0, $total - $discount);

            foreach ($quantities as $key => $quantity) {
                $parts = explode('_', $key);
                $productId = $parts[0];
                $variantId = isset($parts[1]) ? (int) $parts[1] : null;

                $product = $products->get($productId);
                
                if ($variantId) {
                    $variant = $product->variants->firstWhere('id', $variantId);
                    if ($variant) {
                        $variant->decrement('stock', $quantity);
                    }
                } else {
                    $product->decrement('stok', $quantity);
                }
            }

            if ($voucher) {
                $voucher->increment('used');
            }

            $invoiceNumber = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
            $payment = Payment::create([
                'user_id' => $user->id,
                'address_id' => $options['address_id'] ?? null,
                'voucher_id' => $voucher?->id,
                'voucher_code' => $voucher?->code,
                'invoice_number' => $invoiceNumber,
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'items' => $items,
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'shipping_cost' => $shippingCost,
                'courier' => $courier,
                'discount' => $discount,
                'total' => $total,
                'transaction_id' => 'pending-'.Str::uuid(),
                'status' => 'pending',
                'stock_reserved_at' => now(),
            ]);

            // Beri tahu setiap penjual bahwa ada pesanan baru masuk.
            $this->notifySellers($items, $invoiceNumber);

            $itemDetails = array_map(fn (array $item) => [
                'id' => (string) $item['id'],
                'price' => (int) round($item['harga']),
                'quantity' => $item['quantity'],
                'name' => Str::limit($item['nama_produk'], 50, ''),
            ], $items);

            if ($shippingCost > 0 && is_array($shipping)) {
                foreach ($shipping as $index => $option) {
                    $optionCost = (int) ($option['cost'] ?? 0);
                    if ($optionCost <= 0) {
                        continue;
                    }
                    $courierLabel = ($option['courier_name'] ?? '') ?: strtoupper((string) ($option['courier'] ?? 'Kurir'));
                    $itemDetails[] = [
                        'id' => 'shipping-'.$index,
                        'price' => $optionCost,
                        'quantity' => 1,
                        'name' => Str::limit(trim($courierLabel.' '.($option['service'] ?? '')), 50, ''),
                    ];
                }
            }

            if ($discount > 0) {
                $itemDetails[] = [
                    'id' => 'diskon',
                    'price' => -(int) round($discount),
                    'quantity' => 1,
                    'name' => Str::limit('Voucher '.$voucher?->code, 50, ''),
                ];
            }

            $transaction = [
                'transaction_details' => [
                    'order_id' => $invoiceNumber,
                    'gross_amount' => (int) round($total),
                ],
                'item_details' => $itemDetails,
                'customer_details' => [
                    'first_name' => $user->name,
                    'email' => $user->email,
                ],
                'enabled_payments' => [
                    'credit_card', 'echannel', 'permata_va', 'bca_va', 'bni_va',
                    'other_va', 'gopay', 'indomaret', 'alfamart', 'akulaku', 'qris',
                ],
                'expiry' => [
                    'start_time' => now()->format('Y-m-d H:i:s O'),
                    'unit' => 'minute',
                    'duration' => 60,
                ],
            ];

            if ($callbacks !== []) {
                $transaction['callbacks'] = $callbacks;
            }

            $snapToken = $this->midtrans->createSnapToken($transaction);

            if ($snapToken === '') {
                throw new \RuntimeException('Penyedia pembayaran tidak mengembalikan token transaksi.');
            }

            $payment->update(['transaction_id' => $snapToken]);

            return $payment->fresh();
        });
    }

    private function quantitiesByProduct(array $lines): array
    {
        $quantities = [];

        foreach ($lines as $key => $line) {
            $productId = (string) ($line['product_id'] ?? $line['id'] ?? $key);
            $quantity = (int) ($line['quantity'] ?? 0);
            $variantId = isset($line['variant_id']) ? (int) $line['variant_id'] : null;

            if (! Str::isUuid($productId) || $quantity < 1) {
                throw ValidationException::withMessages([
                    'items' => ['Produk dan jumlah belanja tidak valid.'],
                ]);
            }

            // Gunakan key kombinasi product_id dan variant_id
            $cacheKey = $variantId ? "{$productId}_{$variantId}" : (string)$productId;
            $quantities[$cacheKey] = ($quantities[$cacheKey] ?? 0) + $quantity;
        }

        if ($quantities === []) {
            throw ValidationException::withMessages([
                'items' => ['Keranjang masih kosong.'],
            ]);
        }

        return $quantities;
    }

    /**
     * Kirim notifikasi ke pemilik tiap toko yang produknya dipesan.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function notifySellers(array $items, string $invoiceNumber): void
    {
        $sellerIds = collect($items)->pluck('seller_id')->filter()->unique();

        if ($sellerIds->isEmpty()) {
            return;
        }

        $sellers = \App\Models\Seller::with('user')->whereIn('id', $sellerIds)->get();

        foreach ($sellers as $seller) {
            $seller->user?->notify(new AppNotification(
                title: 'Pesanan baru masuk',
                message: "Ada pesanan baru untuk toko {$seller->nama_toko}.",
                kind: 'order',
                payload: ['invoice_number' => $invoiceNumber],
            ));
        }
    }
}
