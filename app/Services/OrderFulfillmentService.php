<?php

namespace App\Services;

use App\Models\OrderReturn;
use App\Models\Payment;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderFulfillmentService
{
    public const CONFIRMABLE_STATUSES = ['shipped', 'in_transit', 'out_for_delivery'];

    public function confirmReceipt(Payment $payment, User $buyer, ?int $sellerId = null): Payment
    {
        [$updated, $completedSellerIds] = DB::transaction(function () use ($payment, $buyer, $sellerId) {
            $locked = Payment::with('voucher')->lockForUpdate()->findOrFail($payment->id);
            abort_unless((string) $locked->user_id === (string) $buyer->id, 404);

            if ($locked->status !== 'settlement') {
                throw ValidationException::withMessages([
                    'payment' => ['Pesanan belum dibayar sehingga tidak dapat dikonfirmasi.'],
                ]);
            }

            $items = is_array($locked->items) ? $locked->items : [];
            if ($sellerId !== null) {
                $sellerItems = collect($items)->filter(fn ($i) => (int) ($i['seller_id'] ?? 0) === $sellerId);
                if ($sellerItems->isEmpty()) {
                    abort(404, 'Pengiriman toko tidak ditemukan pada pesanan ini.');
                }
                if ($sellerItems->every(fn ($i) => ($i['fulfillment_status'] ?? 'new') === 'completed')) {
                    return [$locked, []];
                }
                if (! $sellerItems->contains(fn ($i) => in_array($i['fulfillment_status'] ?? 'new', self::CONFIRMABLE_STATUSES, true))) {
                    throw ValidationException::withMessages([
                        'order' => ['Pesanan belum dikirim oleh penjual.'],
                    ]);
                }
                $targetSellerIds = [$sellerId];
            } else {
                $targetSellerIds = collect($items)
                    ->filter(fn ($i) => in_array($i['fulfillment_status'] ?? 'new', self::CONFIRMABLE_STATUSES, true))
                    ->map(fn ($i) => (int) ($i['seller_id'] ?? 0))
                    ->unique()
                    ->values()
                    ->all();

                if ($targetSellerIds === []) {
                    if ($items !== [] && collect($items)->every(fn ($i) => ($i['fulfillment_status'] ?? 'new') === 'completed')) {
                        return [$locked, []];
                    }

                    throw ValidationException::withMessages([
                        'order' => ['Belum ada pengiriman yang dapat dikonfirmasi diterima.'],
                    ]);
                }
            }

            $completedSellerIds = $this->completeTargetSellers($locked, $targetSellerIds);

            return [$locked->fresh(), $completedSellerIds];
        });

        $this->notifySellersCompleted($updated, $completedSellerIds, 'Pembeli mengonfirmasi pesanan diterima.');

        return $updated;
    }

    public function autoCompleteOverdue(int $days = 7): int
    {
        $cutoff = now()->subDays(max(1, $days));
        $completedShipments = 0;

        Payment::query()
            ->where('status', 'settlement')
            ->orderBy('id')
            ->chunkById(100, function ($payments) use ($cutoff, &$completedShipments) {
                foreach ($payments as $payment) {
                    $items = is_array($payment->items) ? $payment->items : [];
                    $candidateSellerIds = collect($items)
                        ->filter(fn ($i) => in_array($i['fulfillment_status'] ?? 'new', self::CONFIRMABLE_STATUSES, true))
                        ->groupBy(fn ($i) => (int) ($i['seller_id'] ?? 0))
                        ->filter(function ($group) use ($payment, $cutoff) {
                            $lastShippedAt = $this->latestConfirmableTimestamp($group->all(), $payment);
                            if (! $lastShippedAt || $lastShippedAt->gt($cutoff)) {
                                return false;
                            }

                            $productIds = $group->pluck('id')->filter()->values()->all();
                            if ($productIds === []) {
                                return true;
                            }

                            return ! OrderReturn::query()
                                ->where('payment_id', $payment->id)
                                ->whereIn('product_id', $productIds)
                                ->whereIn('status', ['pending', 'approved'])
                                ->exists();
                        })
                        ->keys()
                        ->map(fn ($id) => (int) $id)
                        ->values()
                        ->all();

                    if ($candidateSellerIds === []) {
                        continue;
                    }

                    [$updated, $completedSellerIds] = DB::transaction(function () use ($payment, $candidateSellerIds) {
                        $locked = Payment::with('voucher')->lockForUpdate()->find($payment->id);
                        if (! $locked || $locked->status !== 'settlement') {
                            return [null, []];
                        }

                        $done = $this->completeTargetSellers($locked, $candidateSellerIds);

                        return [$locked->fresh(), $done];
                    });

                    if ($updated && $completedSellerIds !== []) {
                        $completedShipments += count($completedSellerIds);
                        $this->notifySellersCompleted($updated, $completedSellerIds, 'Pesanan selesai otomatis karena melewati batas waktu konfirmasi.');
                        $updated->user?->notify(new AppNotification(
                            title: 'Pesanan selesai otomatis',
                            message: "Pesanan {$updated->invoice_number} otomatis ditandai selesai.",
                            kind: 'shipping',
                            payload: ['invoice_number' => $updated->invoice_number, 'status' => 'completed'],
                        ));
                    }
                }
            });

        return $completedShipments;
    }

    /**
     * @param  array<int, int>  $targetSellerIds
     * @return array<int, int>
     */
    private function completeTargetSellers(Payment $locked, array $targetSellerIds): array
    {
        $items = is_array($locked->items) ? $locked->items : [];
        $targetSet = array_flip($targetSellerIds);

        $previouslyCompleted = [];
        foreach ($targetSellerIds as $sid) {
            $previouslyCompleted[$sid] = collect($items)
                ->filter(fn ($i) => (int) ($i['seller_id'] ?? 0) === $sid)
                ->every(fn ($i) => ($i['fulfillment_status'] ?? 'new') === 'completed');
        }

        $balanceCredits = [];
        $nowIso = now()->toIso8601String();

        foreach ($items as &$item) {
            $sid = (int) ($item['seller_id'] ?? 0);
            if (! isset($targetSet[$sid])) {
                continue;
            }

            $oldStatus = $item['fulfillment_status'] ?? 'new';
            if (! in_array($oldStatus, self::CONFIRMABLE_STATUSES, true)) {
                continue;
            }

            $item['fulfillment_status'] = 'completed';
            $history = $item['tracking_history'] ?? [];
            $history[] = [
                'status' => 'completed',
                'courier' => $item['courier'] ?? null,
                'resi' => $item['resi'] ?? null,
                'updated_at' => $nowIso,
            ];
            $item['tracking_history'] = $history;

            if ($sid > 0) {
                $balanceCredits[$sid] = ($balanceCredits[$sid] ?? 0.0) + $locked->sellerItemNetAmount($item, $sid);
            }
        }
        unset($item);

        $completedSellerIds = [];
        foreach ($targetSellerIds as $sid) {
            $sellerItemsNow = collect($items)->filter(fn ($i) => (int) ($i['seller_id'] ?? 0) === $sid);
            $allNowCompleted = $sellerItemsNow->isNotEmpty()
                && $sellerItemsNow->every(fn ($i) => ($i['fulfillment_status'] ?? 'new') === 'completed');

            if (! ($previouslyCompleted[$sid] ?? true) && $allNowCompleted) {
                $completedSellerIds[] = $sid;
                if ($sid > 0) {
                    $sellerShipping = collect($locked->shipping ?? [])
                        ->first(fn ($option) => (int) ($option['seller_id'] ?? 0) === $sid);
                    $balanceCredits[$sid] = ($balanceCredits[$sid] ?? 0.0) + (float) ($sellerShipping['cost'] ?? 0);
                }
            }
        }

        foreach ($balanceCredits as $sid => $amount) {
            if ($amount > 0) {
                Seller::query()->whereKey($sid)->increment('balance', round($amount, 2));
            }
        }

        $locked->items = $items;
        $locked->save();

        return $completedSellerIds;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sellerItems
     */
    private function latestConfirmableTimestamp(array $sellerItems, Payment $payment): ?Carbon
    {
        $timestamps = [];
        foreach ($sellerItems as $item) {
            foreach ($item['tracking_history'] ?? [] as $entry) {
                if (in_array($entry['status'] ?? null, self::CONFIRMABLE_STATUSES, true) && ! empty($entry['updated_at'])) {
                    $timestamps[] = Carbon::parse($entry['updated_at']);
                }
            }
        }

        if ($timestamps !== []) {
            usort($timestamps, fn (Carbon $a, Carbon $b) => $b->getTimestamp() <=> $a->getTimestamp());

            return $timestamps[0];
        }

        return $payment->updated_at ? Carbon::parse($payment->updated_at) : null;
    }

    /**
     * @param  array<int, int>  $sellerIds
     */
    private function notifySellersCompleted(Payment $payment, array $sellerIds, string $reason): void
    {
        $ids = array_values(array_filter($sellerIds, fn ($id) => $id > 0));
        if ($ids === []) {
            return;
        }

        $sellers = Seller::with('user')->whereIn('id', $ids)->get();
        foreach ($sellers as $seller) {
            $seller->user?->notify(new AppNotification(
                title: 'Pesanan selesai',
                message: "Pesanan {$payment->invoice_number} selesai. {$reason} Dana telah ditambahkan ke saldo toko.",
                kind: 'order',
                payload: ['invoice_number' => $payment->invoice_number, 'status' => 'completed'],
            ));
        }
    }
}
