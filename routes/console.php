<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Lepas kembali stok pembayaran pending yang kedaluwarsa setiap jam.
Schedule::command('stock:release-expired')->hourly()->withoutOverlapping();

// Selesaikan otomatis pesanan terkirim setelah 7 hari tanpa konfirmasi atau retur aktif.
Schedule::command('orders:auto-complete')->daily()->withoutOverlapping();
