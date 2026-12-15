<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Voucher;
use App\Models\produk;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentStatusService
{
    public function settle(Payment $payment, ?string $method = null): Payment
    {
        return DB::transaction(function () use ($payment, $method) {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->status === 'settlement') {
                return $locked;
            }

            if ($locked->stock_released_at) {
                $this->reserveAgain($locked);
            }

            foreach ($locked->items as $item) {
                produk::query()->whereKey($item['id'])->increment('terjual', (int) $item['quantity']);
            }

            $locked->update([
                'status' => 'settlement',
                'payment_method' => $method,
                'paid_at' => now(),
                'stock_released_at' => null,
            ]);

            $locked->user?->notify(new AppNotification(
                title: 'Pembayaran diterima',
                message: "Pembayaran untuk invoice {$locked->invoice_number} berhasil.",
                kind: 'payment',
                payload: ['invoice_number' => $locked->invoice_number],
            ));

            return $locked->fresh();
        });
    }

    public function fail(Payment $payment, string $status): Payment
    {
        return DB::transaction(function () use ($payment, $status) {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->status === 'settlement' || $locked->stock_released_at) {
                return $locked;
            }

            foreach ($locked->items as $item) {
                if (isset($item['variant_id'])) {
                    \App\Models\ProductVariant::query()->whereKey($item['variant_id'])->increment('stock', (int) $item['quantity']);
                } else {
                    produk::query()->whereKey($item['id'])->increment('stok', (int) $item['quantity']);
                }
            }

            $locked->update([
                'status' => $status,
                'stock_released_at' => now(),
            ]);

            if ($locked->voucher_id) {
                Voucher::query()->whereKey($locked->voucher_id)->where('used', '>', 0)->decrement('used');
            }

            return $locked->fresh();
        });
    }

    private function reserveAgain(Payment $payment): void
    {
        foreach ($payment->items as $item) {
            $quantity = (int) $item['quantity'];
            
            if (isset($item['variant_id'])) {
                $variant = \App\Models\ProductVariant::query()->lockForUpdate()->findOrFail($item['variant_id']);
                if ($variant->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'payment' => ["Stok varian {$item['nama_produk']} tidak cukup untuk menyelesaikan pembayaran."],
                    ]);
                }
                $variant->decrement('stock', $quantity);
            } else {
                $product = produk::query()->lockForUpdate()->findOrFail($item['id']);
                if ($product->stok < $quantity) {
                    throw ValidationException::withMessages([
                        'payment' => ["Stok {$product->nama_produk} tidak cukup untuk menyelesaikan pembayaran."],
                    ]);
                }
                $product->decrement('stok', $quantity);
            }
        }
    }
}
