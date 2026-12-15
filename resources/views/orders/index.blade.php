@extends('app')

@section('title', 'Pesanan Saya')

@section('main-content')
<div class="max-w-7xl mx-auto">
    <div class="mb-8">
        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg p-6 lg:p-8 border border-gray-200/50">
            <h1 class="text-3xl lg:text-4xl font-bold text-gray-800 mb-2">
                Pesanan Saya
            </h1>
            <p class="text-gray-600 text-lg">Kelola semua pesanan Anda di satu tempat</p>
        </div>
    </div>

    <!-- Tabs -->
    <div class="bg-white rounded-2xl shadow-lg border border-gray-200 mb-6">
        <div class="border-b border-gray-200">
            <nav class="flex -mb-px" aria-label="Tabs">
                <a 
                    href="{{ route('orders.index', ['filter' => 'all']) }}" 
                    class="flex-1 text-center py-4 px-6 border-b-2 font-medium text-sm transition-colors {{ $filter === 'all' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}"
                >
                    Semua Pesanan
                </a>
                <a 
                    href="{{ route('orders.index', ['filter' => 'unpaid']) }}" 
                    class="flex-1 text-center py-4 px-6 border-b-2 font-medium text-sm transition-colors relative {{ $filter === 'unpaid' ? 'border-yellow-500 text-yellow-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}"
                >
                    Belum Dibayar
                    @if($unpaidCount > 0)
                        <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                            {{ $unpaidCount }}
                        </span>
                    @endif
                </a>
                <a 
                    href="{{ route('orders.index', ['filter' => 'paid']) }}" 
                    class="flex-1 text-center py-4 px-6 border-b-2 font-medium text-sm transition-colors {{ $filter === 'paid' ? 'border-green-500 text-green-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}"
                >
                    Sudah Dibayar
                    @if($paidCount > 0)
                        <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            {{ $paidCount }}
                        </span>
                    @endif
                </a>
            </nav>
        </div>
    </div>

    @if($orders->count() > 0)
        <div class="space-y-4">
            @foreach($orders as $order)
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200 hover:shadow-xl transition-shadow">
                    <div class="p-6">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between mb-4">
                            <div class="mb-4 sm:mb-0">
                                <h3 class="text-xl font-bold text-gray-900 mb-1">
                                    Invoice: {{ $order->invoice_number }}
                                </h3>
                                <p class="text-sm text-gray-600">
                                    @if($order->status === 'settlement' && $order->paid_at)
                                        Dibayar pada: {{ $order->paid_at->format('d M Y, H:i') }}
                                    @else
                                        Tanggal: {{ $order->created_at->format('d M Y, H:i') }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center space-x-2">
                                @if($order->status === 'pending')
                                    <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm font-semibold">
                                        Menunggu Pembayaran
                                    </span>
                                @elseif($order->status === 'settlement')
                                    <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                                        Sudah Dibayar
                                    </span>
                                @else
                                    <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-semibold">
                                        {{ ucfirst($order->status) }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="mb-4">
                            <p class="text-sm text-gray-600 mb-1">
                                <span class="font-medium">Customer:</span> {{ $order->customer_name }}
                            </p>
                            @if($order->customer_email)
                                <p class="text-sm text-gray-600">
                                    <span class="font-medium">Email:</span> {{ $order->customer_email }}
                                </p>
                            @endif
                            @if($order->payment_method && $order->status === 'settlement')
                                <p class="text-sm text-gray-600">
                                    <span class="font-medium">Metode Pembayaran:</span> {{ ucfirst($order->payment_method) }}
                                </p>
                            @endif
                        </div>

                        <div class="border-t border-gray-200 pt-4 mb-4">
                            <h4 class="font-semibold text-gray-900 mb-3">Items:</h4>
                            <div class="space-y-2">
                                @foreach($order->items as $item)
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between text-sm">
                                        <div class="text-gray-700 mb-1 sm:mb-0">
                                            <p>{{ $item['nama_produk'] }} x{{ $item['quantity'] }}</p>
                                            @if($order->status === 'settlement')
                                                @php($fulfillment = $item['fulfillment_status'] ?? 'new')
                                                <p class="mt-1 text-xs font-semibold text-blue-700">Pengiriman: {{ ['new' => 'Menunggu diproses', 'processed' => 'Sedang diproses', 'shipped' => 'Sudah dikirim', 'in_transit' => 'Dalam perjalanan', 'out_for_delivery' => 'Sedang diantar', 'completed' => 'Selesai'][$fulfillment] ?? ucfirst($fulfillment) }}</p>
                                                @if(!empty($item['resi']))<p class="text-xs text-gray-600">Resi: {{ $item['resi'] }}</p>@endif
                                            @endif
                                        </div>
                                        <span class="text-gray-900 font-medium">
                                            Rp {{ number_format($item['harga'] * $item['quantity'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pt-4 border-t border-gray-200">
                            <div>
                                <p class="text-sm text-gray-600">Total</p>
                                <p class="text-2xl font-bold {{ $order->status === 'settlement' ? 'text-green-600' : 'text-blue-600' }}">
                                    Rp {{ number_format($order->total, 0, ',', '.') }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-stretch sm:items-center gap-2 mt-4 sm:mt-0">
                                @if($order->status === 'pending')
                                    <a
                                        href="{{ route('payment.show', $order->id) }}"
                                        class="px-4 py-2 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition-all shadow-md font-medium text-center"
                                    >
                                        Lanjutkan Pembayaran
                                    </a>
                                    <form action="{{ route('orders.cancel', $order->invoice_number) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?')">
                                        @csrf
                                        <button type="submit" class="min-h-10 w-full rounded-xl border border-red-300 px-4 py-2 font-medium text-red-700 hover:bg-red-50">Batalkan</button>
                                    </form>
                                @elseif($order->status === 'settlement')
                                    <a
                                        href="{{ route('orders.tracking', $order->invoice_number) }}"
                                        class="px-4 py-2 rounded-xl border border-gray-300 text-gray-800 hover:bg-gray-50 font-medium text-center"
                                    >
                                        Lacak Pengiriman
                                    </a>
                                    <a
                                        href="{{ route('payment.success', ['order_id' => $order->invoice_number]) }}"
                                        class="px-4 py-2 bg-green-600 text-white rounded-xl hover:bg-green-700 transition-all shadow-md font-medium text-center"
                                    >
                                        Lihat Detail
                                    </a>
                                @endif
                            </div>
                        </div>
                        @if($order->status === 'settlement')
                            @php($confirmableSellers = collect($order->items ?? [])->filter(fn ($i) => in_array($i['fulfillment_status'] ?? 'new', ['shipped', 'in_transit', 'out_for_delivery'], true))->groupBy(fn ($i) => (int) ($i['seller_id'] ?? 0)))
                            @if($confirmableSellers->isNotEmpty())
                                <div class="mt-4 flex flex-wrap gap-2 border-t border-gray-200 pt-4">
                                    @foreach($confirmableSellers as $sid => $sellerGroup)
                                        <form action="{{ route('orders.confirm', $order->invoice_number) }}" method="POST" onsubmit="return confirm('Konfirmasi bahwa pesanan telah diterima dengan baik?')">
                                            @csrf
                                            @if($sid > 0)<input type="hidden" name="seller_id" value="{{ $sid }}">@endif
                                            <button type="submit" class="min-h-11 rounded-lg bg-[#245B45] px-4 text-sm font-bold text-white hover:bg-[#173D2F]">
                                                Pesanan Diterima{{ $sellerGroup->first()['seller_name'] ? ' ('.$sellerGroup->first()['seller_name'].')' : '' }}
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                        @php($completedItems = collect($order->items ?? [])->filter(fn ($item) => ($item['fulfillment_status'] ?? null) === 'completed'))
                        @if($order->status === 'settlement' && $completedItems->isNotEmpty())
                            @if($order->returns->isNotEmpty())
                                <div class="mt-4 space-y-2 rounded-lg bg-gray-50 p-3 text-sm">
                                    <p class="font-bold text-gray-800">Riwayat Pengajuan Retur:</p>
                                    @foreach($order->returns as $ret)
                                        <p class="text-gray-700">
                                            Retur #{{ $ret->id }} ({{ $ret->quantity ?? 1 }} unit) · Status: <strong>{{ ucfirst($ret->status) }}</strong>
                                            @if($ret->refund_status) · Refund: <strong>{{ ucfirst($ret->refund_status) }}</strong> @if($ret->refund_amount) (Rp {{ number_format((float) $ret->refund_amount, 0, ',', '.') }}) @endif @endif
                                            @if($ret->admin_notes) · Catatan: {{ $ret->admin_notes }} @endif
                                        </p>
                                    @endforeach
                                </div>
                            @endif
                            <details class="mt-4 rounded-lg border border-gray-200 p-4">
                                <summary class="cursor-pointer font-semibold text-blue-700">Ajukan retur barang</summary>
                                <form action="{{ route('orders.return', $order->id) }}" method="POST" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-2">@csrf
                                    <label class="text-sm font-semibold">Pilih barang
                                        <select name="item_key" required class="mt-1 min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3">
                                            @foreach($completedItems as $cItem)
                                                @php($itemKey = !empty($cItem['variant_id']) ? $cItem['id'].'_'.$cItem['variant_id'] : $cItem['id'])
                                                <option value="{{ $itemKey }}">{{ $cItem['nama_produk'] }} (maks {{ $cItem['quantity'] }})</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="text-sm font-semibold">Jumlah retur<input type="number" name="quantity" min="1" value="1" required class="mt-1 min-h-11 w-full rounded-lg border border-gray-300 px-3"></label>
                                    <label class="text-sm font-semibold sm:col-span-2">Alasan retur<textarea name="reason" required maxlength="1000" rows="3" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2"></textarea></label>
                                    <label class="text-sm font-semibold">Foto bukti<input type="file" name="proof_image" required accept="image/*" class="mt-1 block w-full text-sm"></label>
                                    <button class="mt-auto min-h-11 rounded-lg border border-blue-600 px-4 font-bold text-blue-700">Kirim pengajuan</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-6">
            {{ $orders->appends(['filter' => $filter])->links() }}
        </div>
    @else
        <div class="bg-white rounded-2xl shadow-lg p-12 text-center border border-gray-200">
            <div class="bg-gray-200 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-6">
                <svg class="h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
            </div>
            <p class="text-gray-700 text-xl font-semibold mb-2">
                @if($filter === 'unpaid')
                    Tidak ada pesanan yang belum dibayar
                @elseif($filter === 'paid')
                    Belum ada pesanan yang dibayar
                @else
                    Belum ada pesanan
                @endif
            </p>
            <p class="text-gray-500 mb-6">
                @if($filter === 'unpaid')
                    Semua pesanan Anda sudah dibayar
                @else
                    Mulai belanja untuk melihat pesanan Anda di sini
                @endif
            </p>
            <a 
                href="{{ route('products.index') }}" 
                class="inline-flex items-center space-x-2 px-6 py-3 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition-all shadow-md hover:shadow-lg font-semibold"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                </svg>
                <span>Belanja Sekarang</span>
            </a>
        </div>
    @endif
</div>
@endsection
