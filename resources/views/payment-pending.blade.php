@extends('app')

@section('title', 'Pembayaran Pending')

@section('main-content')
<div class="max-w-2xl mx-auto">
    <div class="mb-8">
        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg p-6 lg:p-8 border border-gray-200/50 text-center">
            <div class="mb-6">
                <div class="bg-yellow-100 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-12 h-12 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h1 class="text-3xl lg:text-4xl font-bold text-yellow-600 mb-2">
                    Pembayaran Menunggu Konfirmasi
                </h1>
                <p class="text-gray-600 text-lg">
                    Pembayaran Anda sedang diproses. Silakan tunggu konfirmasi dari sistem kami.
                </p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200">
        <div class="bg-yellow-600 px-6 py-4">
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
                    <p class="font-bold text-lg text-yellow-600">Rp {{ number_format($payment->total, 0, ',', '.') }}</p>
                </div>
                <div class="bg-gray-50 rounded-xl p-4">
                    <p class="text-sm text-gray-600 mb-2">Status</p>
                    <span class="inline-block px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm font-medium">
                        {{ ucfirst($payment->status) }}
                    </span>
                </div>
                <div class="bg-gray-50 rounded-xl p-4">
                    <p class="text-sm text-gray-600 mb-2">Nama Pelanggan</p>
                    <p class="font-bold text-gray-900">{{ $payment->customer_name }}</p>
                </div>
            </div>

            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-r-lg">
                <p class="text-blue-800 text-sm">
                    <strong>ℹ️ Catatan:</strong> Stok produk Anda telah dipesan dan menunggu konfirmasi pembayaran. Anda akan menerima notifikasi setelah pembayaran dikonfirmasi.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <a 
                    href="{{ route('orders.index', ['filter' => 'unpaid']) }}" 
                    class="flex-1 text-center bg-yellow-600 hover:bg-yellow-700 text-white font-semibold py-3 px-6 rounded-xl transition-all shadow-md hover:shadow-lg"
                >
                    Lihat Pesanan Saya
                </a>
                <a 
                    href="{{ route('products.index') }}" 
                    class="flex-1 text-center bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold py-3 px-6 rounded-xl transition-all"
                >
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
