<?php

namespace App\Console\Commands;

use App\Services\OrderFulfillmentService;
use Illuminate\Console\Command;

class AutoCompleteOrdersCommand extends Command
{
    protected $signature = 'orders:auto-complete {--days=7 : Jumlah hari setelah dikirim sebelum selesai otomatis}';

    protected $description = 'Selesaikan pesanan terkirim yang melewati batas konfirmasi pembeli dan cairkan saldo toko.';

    public function handle(OrderFulfillmentService $fulfillment): int
    {
        $days = max(1, (int) $this->option('days'));
        $count = $fulfillment->autoCompleteOverdue($days);
        $this->info("Selesai otomatis: {$count} pengiriman.");

        return self::SUCCESS;
    }
}
