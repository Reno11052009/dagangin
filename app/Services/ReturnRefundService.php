<?php

namespace App\Services;

use App\Models\OrderReturn;
use App\Models\Seller;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnRefundService
{
    public function __construct(private readonly MidtransGateway $midtrans) {}

    /**
     * Proses refund untuk retur yang sudah disetujui (Midtrans atau manual).
     *
     * @param  array{method: string, amount?: float|int|null, reference?: string|null}  $input
     */
    public function process(OrderReturn $orderReturn, array $input): OrderReturn
    {
        $orderReturn->loadMissing('payment.voucher', 'user');
        $payment = $orderReturn->payment;

        if (! $payment || $orderReturn->status !== 'approved' || $payment->status !== 'settlement') {
            throw ValidationException::withMessages([
                'return' => ['Retur harus disetujui dan pembayarannya harus berhasil.'],
            ]);
        }

        if ($orderReturn->refunded_at || $orderReturn->refund_status === 'processing') {
            throw ValidationException::withMessages([
                'refund' => ['Refund sudah diproses atau sedang berjalan.'],
            ]);
        }

        $line = collect($payment->items ?? [])->first(fn ($item) =>
            (string) ($item['id'] ?? '') === (string) $orderReturn->product_id
            && (int) ($item['variant_id'] ?? 0) === (int) ($orderReturn->variant_id ?? 0)
        );

        if (! $line) {
            throw ValidationException::withMessages([
                'return' => ['Item retur tidak ditemukan pada data pesanan.'],
            ]);
        }

        $quantity = max(1, (int) ($orderReturn->quantity ?? 1));
        $lineTotal = (float) $line['harga'] * $quantity;
        $lineSellerId = (int) ($line['seller_id'] ?? 0);
        $maximum = $lineSellerId > 0
            ? $payment->sellerItemNetAmount($line, $lineSellerId, $quantity)
            : round($lineTotal, 2);

        $amount = round((float) ($input['amount'] ?? $maximum), 2);
        if ($amount <= 0 || $amount > $maximum) {
            throw ValidationException::withMessages([
                'amount' => ['Jumlah refund harus lebih dari nol dan tidak melebihi nilai barang setelah diskon.'],
            ]);
        }

        $method = $input['method'];
        $reference = $input['reference'] ?? null;

        $locked = DB::transaction(function () use ($orderReturn, $method, $amount, $reference) {
            $lockedReturn = OrderReturn::query()->lockForUpdate()->findOrFail($orderReturn->id);
            if ($lockedReturn->status !== 'approved' || $lockedReturn->refunded_at || $lockedReturn->refund_status === 'processing') {
                throw ValidationException::withMessages([
                    'refund' => ['Pengajuan ini sudah diproses atau sedang berjalan.'],
                ]);
            }

            $lockedReturn->update([
                'refund_status' => $method === 'manual' ? 'succeeded' : 'processing',
                'refund_method' => $method,
                'refund_amount' => $amount,
                'refund_reference' => $method === 'manual' ? $reference : 'return-'.$lockedReturn->id,
                'refunded_at' => $method === 'manual' ? now() : null,
                'status' => $method === 'manual' ? 'completed' : 'approved',
            ]);

            return $lockedReturn;
        });

        if ($method === 'midtrans') {
            try {
                $result = $this->midtrans->refund($payment->invoice_number, [
                    'refund_key' => 'return-'.$locked->id,
                    'amount' => $amount,
                    'reason' => 'Customer return '.$locked->id,
                ]);
                if ((string) ($result->status_code ?? '') !== '200') {
                    throw new \RuntimeException('Penyedia pembayaran menolak permintaan refund.');
                }
                $locked->update([
                    'refund_status' => 'succeeded',
                    'refund_reference' => $result->refund_key ?? $result->refund_id ?? 'return-'.$locked->id,
                    'refunded_at' => now(),
                    'status' => 'completed',
                ]);
            } catch (\Throwable $exception) {
                report($exception);
                $locked->update(['refund_status' => 'failed']);

                throw new \RuntimeException('Refund belum berhasil. Periksa status di Midtrans sebelum mencoba lagi.', 0, $exception);
            }
        }

        if ($lineSellerId > 0) {
            Seller::query()->whereKey($lineSellerId)->decrement('balance', min($amount, $maximum));
        }

        $locked->user?->notify(new AppNotification(
            title: 'Refund diproses',
            message: "Refund retur untuk invoice {$payment->invoice_number} sebesar Rp ".number_format($amount, 0, ',', '.').' telah dicatat.',
            kind: 'return',
            payload: ['return_id' => $locked->id, 'refund_amount' => $amount, 'status' => 'completed'],
        ));

        return $locked->fresh();
    }
}
