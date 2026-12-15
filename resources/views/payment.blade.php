@extends('app')

@section('title', 'Pembayaran')

@section('main-content')
<div class="mx-auto max-w-3xl">
    <div class="mb-8 border-b border-gray-300 pb-6">
        <p class="mb-2 text-sm font-bold uppercase tracking-wide text-[#A6492D]">Pembayaran</p>
        <h1 class="text-3xl font-extrabold text-gray-900 lg:text-4xl">Pesanan siap dibayar</h1>
        <p class="mt-2 text-gray-600">Pilih metode pembayaran melalui jendela Midtrans.</p>
    </div>

    <section class="rounded-[14px] border border-gray-300 bg-white p-5 sm:p-7" aria-labelledby="paymentTitle">
        <div class="flex flex-col justify-between gap-4 border-b border-gray-300 pb-5 sm:flex-row sm:items-start">
            <div>
                <h2 id="paymentTitle" class="text-xl font-extrabold">{{ $payment->invoice_number }}</h2>
                <p class="mt-1 text-sm text-gray-600">{{ $payment->customer_name }} · {{ $payment->customer_email }}</p>
            </div>
            <span class="w-fit rounded-md bg-yellow-100 px-3 py-1 text-sm font-bold text-yellow-900">Menunggu pembayaran</span>
        </div>

        <ul class="divide-y divide-gray-200">
            @foreach ($payment->items as $item)
                <li class="flex items-start justify-between gap-4 py-4">
                    <div>
                        <h3 class="font-bold">{{ $item['nama_produk'] }}</h3>
                        <p class="mt-1 text-sm text-gray-600">{{ $item['quantity'] }} × Rp {{ number_format($item['harga'], 0, ',', '.') }}</p>
                    </div>
                    <p class="shrink-0 font-bold">Rp {{ number_format($item['harga'] * $item['quantity'], 0, ',', '.') }}</p>
                </li>
            @endforeach
        </ul>

        <div class="flex items-center justify-between gap-4 border-t border-gray-300 pt-5 text-lg font-extrabold">
            <span>Total</span>
            <span class="text-blue-700">Rp {{ number_format($payment->total, 0, ',', '.') }}</span>
        </div>

        <div id="paymentError" class="mt-5 hidden rounded-lg border border-red-300 bg-red-50 p-4 text-sm font-semibold text-red-800" role="alert"></div>
        <button type="button" id="payButton" class="mt-6 min-h-12 w-full rounded-lg bg-blue-600 px-5 font-bold text-white hover:bg-blue-700 disabled:cursor-wait disabled:bg-gray-400">Pilih metode pembayaran</button>
        <a href="{{ route('products.index') }}" class="mt-3 flex min-h-11 items-center justify-center font-bold text-blue-700 hover:underline">Bayar nanti</a>
    </section>
</div>

@php
    $snapUrl = config('midtrans.is_production')
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js';
@endphp
<script src="{{ $snapUrl }}" data-client-key="{{ $client_key }}" id="midtransSnap"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const button = document.getElementById('payButton');
        const errorBox = document.getElementById('paymentError');
        const token = @json($snap_token);
        const invoice = @json($payment->invoice_number);
        const successUrl = @json(route('payment.success'));
        const pendingUrl = @json(route('payment.pending'));

        const showError = (message) => {
            errorBox.textContent = message;
            errorBox.classList.remove('hidden');
            button.disabled = false;
            button.textContent = 'Coba lagi';
        };

        button.addEventListener('click', () => {
            errorBox.classList.add('hidden');
            if (!token || typeof window.snap === 'undefined') {
                showError('Layanan pembayaran belum dapat dimuat. Periksa koneksi lalu coba lagi.');
                return;
            }

            button.disabled = true;
            button.textContent = 'Membuka pembayaran...';
            window.snap.pay(token, {
                onSuccess: () => window.location.assign(`${successUrl}?order_id=${encodeURIComponent(invoice)}`),
                onPending: () => window.location.assign(`${pendingUrl}?order_id=${encodeURIComponent(invoice)}`),
                onError: () => showError('Pembayaran belum berhasil. Pilih metode lain atau coba kembali.'),
                onClose: () => {
                    button.disabled = false;
                    button.textContent = 'Pilih metode pembayaran';
                }
            });
        });
    });
</script>
@endsection
