@extends('app')

@section('title', 'Pembayaran Berhasil')

@section('main-content')
<div class="max-w-2xl mx-auto">
    <div class="mb-8">
        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg p-6 lg:p-8 border border-gray-200/50 text-center">
            <div class="mb-6">
                <div class="bg-green-100 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-12 h-12 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h1 class="text-3xl lg:text-4xl font-bold text-green-600 mb-2">
                    Pembayaran Berhasil!
                </h1>
                <p class="text-gray-600 text-lg">
                    Terima kasih sudah berbelanja. Pesanan Anda telah dikonfirmasi.
                </p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200">
        <div class="bg-green-600 px-6 py-4">
            <h2 class="text-xl font-bold text-white">Detail Pesanan</h2>
        </div>
        
        <div class="p-6 lg:p-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="bg-gray-50 rounded-xl p-4">
                    <p class="text-sm text-gray-600 mb-2">Invoice Number</p>
                    <p class="font-bold text-lg text-gray-900">{{ $payment->invoice_number }}</p>
                </div>
                <div class="bg-gray-50 rounded-xl p-4">
                    <p class="text-sm text-gray-600 mb-2">Total Pembayaran</p>
                    <p class="font-bold text-lg text-green-600">Rp {{ number_format($payment->total, 0, ',', '.') }}</p>
                </div>
                <div class="bg-gray-50 rounded-xl p-4">
                    <p class="text-sm text-gray-600 mb-2">Nama Pelanggan</p>
                    <p class="font-bold text-gray-900">{{ $payment->customer_name }}</p>
                </div>
                <div class="bg-gray-50 rounded-xl p-4">
                    <p class="text-sm text-gray-600 mb-2">Email</p>
                    <p class="font-bold text-gray-900">{{ $payment->customer_email ?? '-' }}</p>
                </div>
            </div>

            @if($payment->paid_at)
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-r-lg">
                    <p class="text-blue-800 text-sm">
                        <strong>Waktu Pembayaran:</strong> {{ $payment->paid_at->format('d M Y, H:i') }}
                    </p>
                </div>
            @endif

            <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg">
                <p class="text-green-800 text-sm">
                    <strong>✓</strong> Kami telah mengirimkan detail pesanan ke email Anda. Silakan cek email untuk detail lebih lanjut.
                </p>
            </div>

            <div class="space-y-3">
                <a 
                    href="{{ route('payment.print-pdf', ['order_id' => $payment->invoice_number]) }}" 
                    target="_blank"
                    class="w-full flex items-center justify-center space-x-2 bg-red-600 hover:bg-red-700 text-white font-semibold py-3 px-6 rounded-xl transition-all shadow-md hover:shadow-lg"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                    </svg>
                    <span>Print PDF</span>
                </a>
                
                <div class="flex flex-col sm:flex-row gap-3">
                    <a 
                        href="{{ route('orders.index', ['filter' => 'paid']) }}" 
                        class="flex-1 text-center bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-xl transition-all shadow-md hover:shadow-lg"
                    >
                        Lihat Pesanan Saya
                    </a>
                    <a 
                        href="{{ route('products.index') }}" 
                        class="flex-1 text-center bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold py-3 px-6 rounded-xl transition-all"
                    >
                        Lanjut Belanja
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
