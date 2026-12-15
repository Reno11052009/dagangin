@extends('app')

@section('title', 'Pembayaran Gagal')

@section('main-content')
<div class="max-w-2xl mx-auto">
    <div class="mb-8">
        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg p-6 lg:p-8 border border-gray-200/50 text-center">
            <div class="mb-6">
                <div class="bg-red-100 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-12 h-12 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </div>
                <h1 class="text-3xl lg:text-4xl font-bold text-red-600 mb-2">
                    Pembayaran Gagal
                </h1>
                <p class="text-gray-600 text-lg">
                    Pembayaran Anda tidak dapat diproses. Silakan coba lagi atau hubungi customer service kami.
                </p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200">
        <div class="bg-red-600 px-6 py-4">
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
                    <p class="font-bold text-lg text-red-600">Rp {{ number_format($payment->total, 0, ',', '.') }}</p>
                </div>
                <div class="bg-gray-50 rounded-xl p-4">
                    <p class="text-sm text-gray-600 mb-2">Status</p>
                    <span class="inline-block px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-medium">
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
                    <strong>ℹ️ Informasi:</strong> Stok produk telah dikembalikan ke persediaan awal. Anda dapat mencoba melakukan pembayaran lagi.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <a 
                    href="{{ route('orders.index', ['filter' => 'unpaid']) }}" 
                    class="flex-1 text-center bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-xl transition-all shadow-md hover:shadow-lg"
                >
                    Coba Lagi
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
