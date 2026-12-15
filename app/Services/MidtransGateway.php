<?php

namespace App\Services;

use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransGateway
{
    public function createSnapToken(array $transaction): string
    {
        $this->configure();

        return Snap::getSnapToken($transaction);
    }

    public function status(string $invoiceNumber): object
    {
        $this->configure();

        return Transaction::status($invoiceNumber);
    }

    public function refund(string $orderId, array $parameters): object
    {
        $this->configure();

        return Transaction::refund($orderId, $parameters);
    }

    public function cancel(string $orderId): mixed
    {
        $this->configure();

        return Transaction::cancel($orderId);
    }

    private function configure(): void
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$clientKey = config('midtrans.client_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }
}
