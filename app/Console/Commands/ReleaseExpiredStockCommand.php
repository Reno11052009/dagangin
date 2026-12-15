<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\MidtransGateway;
use App\Services\PaymentStatusService;
use Illuminate\Console\Command;

class ReleaseExpiredStockCommand extends Command
{
    protected $signature = 'stock:release-expired {--hours=24 : Batas umur pembayaran pending}';

    protected $description = 'Lepas kembali stok untuk pembayaran pending yang sudah kedaluwarsa.';

    public function handle(MidtransGateway $midtrans, PaymentStatusService $statuses): int
    {
        $cutoff = now()->subHours((int) $this->option('hours'));

        $payments = Payment::query()
            ->where('status', 'pending')
            ->whereNull('stock_released_at')
            ->where('stock_reserved_at', '<=', $cutoff)
            ->get();

        if ($payments->isEmpty()) {
            $this->info('Tidak ada pembayaran pending yang perlu dilepas.');

            return self::SUCCESS;
        }

        foreach ($payments as $payment) {
            try {
                $remote = $midtrans->status($payment->invoice_number);
                $remoteStatus = $remote->transaction_status ?? 'pending';
            } catch (\Throwable $exception) {
                report($exception);
                $this->warn("Lewati {$payment->invoice_number}: status tidak dapat dicek.");

                continue;
            }

            if (in_array($remoteStatus, ['settlement', 'capture'], true)) {
                $statuses->settle($payment, $remote->payment_type ?? null);
                $this->info("{$payment->invoice_number}: dibayar, stok dipertahankan.");

                continue;
            }

            if (in_array($remoteStatus, ['cancel', 'deny', 'expire'], true) || $remoteStatus === 'pending') {
                $statuses->fail($payment, $remoteStatus === 'pending' ? 'expire' : $remoteStatus);
                $this->info("{$payment->invoice_number}: dibatalkan, stok dikembalikan.");
            }
        }

        return self::SUCCESS;
    }
}
