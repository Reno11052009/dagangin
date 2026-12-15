@extends('app')

@section('title', 'Lacak Pengiriman · '.$payment->invoice_number)

@section('main-content')
<div class="mx-auto max-w-4xl">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm font-bold uppercase tracking-wide text-[#A6492D]">Pelacakan Pesanan</p>
            <h1 class="mt-1 text-3xl font-extrabold text-[#243128]">{{ $payment->invoice_number }}</h1>
        </div>
        <a href="{{ route('orders.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-[#d5d4ca] bg-white px-4 font-semibold text-[#243128] hover:bg-[#f2f0e9]">Kembali ke pesanan</a>
    </div>

    @if(session('success'))<p class="mb-5 rounded-lg bg-green-50 p-4 text-sm font-semibold text-green-800">{{ session('success') }}</p>@endif
    @if(session('error'))<p class="mb-5 rounded-lg bg-red-50 p-4 text-sm font-semibold text-red-800">{{ session('error') }}</p>@endif

    <div class="space-y-6">
        @foreach($shipments as $shipment)
            <section class="rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5] p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#e4e4db] pb-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-[#243128]">
                            @if($shipment['seller_id'])
                                <a href="{{ route('sellers.show', $shipment['seller_id']) }}" class="hover:text-[#245B45] hover:underline">{{ $shipment['seller_name'] }}</a>
                            @else
                                {{ $shipment['seller_name'] }}
                            @endif
                        </h2>
                        <p class="mt-1 text-sm text-[#526359]">
                            @if($shipment['courier']){{ $shipment['courier'] }}@endif
                            @if($shipment['resi']) · Resi: <strong>{{ $shipment['resi'] }}</strong>@else · Resi belum tersedia @endif
                        </p>
                    </div>
                    <span class="rounded-full bg-[#eef5f0] px-3 py-1 text-sm font-bold text-[#245B45]">{{ $shipment['status_label'] }}</span>
                </div>

                <ul class="mt-4 divide-y divide-[#e4e4db] text-sm">
                    @foreach($shipment['items'] as $item)
                        <li class="flex justify-between py-2">
                            <span class="font-semibold text-[#243128]">{{ $item['nama_produk'] }} × {{ $item['quantity'] }}</span>
                            <span class="text-[#526359]">Rp {{ number_format($item['harga'] * $item['quantity'], 0, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>

                @if(!empty($shipment['live_waybill']['manifest']))
                    <div class="mt-5 rounded-lg border border-[#d5e4da] bg-[#eef5f0] p-4">
                        <h3 class="text-sm font-extrabold text-[#245B45]">Riwayat Kurir ({{ $shipment['live_waybill']['status'] ?: 'Terpantau' }})</h3>
                        <ol class="mt-3 space-y-2 border-l-2 border-[#245B45] pl-4 text-sm">
                            @foreach($shipment['live_waybill']['manifest'] as $row)
                                <li>
                                    <p class="font-semibold text-[#243128]">{{ $row['description'] }}</p>
                                    <p class="text-xs text-[#526359]">{{ trim($row['date'].' '.$row['time']) }}@if($row['city']) · {{ $row['city'] }}@endif</p>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif

                <div class="mt-5">
                    <h3 class="text-sm font-bold text-[#243128]">Riwayat Status Pesanan</h3>
                    @if(empty($shipment['tracking_history']))
                        <p class="mt-2 text-sm text-[#526359]">Belum ada pembaruan status pengiriman.</p>
                    @else
                        <ol class="mt-3 space-y-2 border-l-2 border-[#d5d4ca] pl-4 text-sm">
                            @foreach(array_reverse($shipment['tracking_history']) as $entry)
                                <li>
                                    <p class="font-semibold text-[#243128]">{{ ['new' => 'Menunggu diproses', 'processed' => 'Sedang diproses', 'shipped' => 'Sudah dikirim', 'in_transit' => 'Dalam perjalanan', 'out_for_delivery' => 'Sedang diantar', 'completed' => 'Selesai'][$entry['status'] ?? ''] ?? ($entry['status'] ?? '-') }}</p>
                                    <p class="text-xs text-[#526359]">{{ !empty($entry['updated_at']) ? \Illuminate\Support\Carbon::parse($entry['updated_at'])->format('d M Y H:i') : '' }}@if(!empty($entry['resi'])) · Resi {{ $entry['resi'] }}@endif</p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>

                @if($payment->status === 'settlement' && in_array($shipment['status'], ['shipped', 'in_transit', 'out_for_delivery'], true))
                    <form action="{{ route('orders.confirm', $payment->invoice_number) }}" method="POST" class="mt-5 border-t border-[#e4e4db] pt-4" onsubmit="return confirm('Konfirmasi bahwa pesanan dari toko ini sudah diterima? Dana akan diteruskan ke penjual.')">
                        @csrf
                        @if($shipment['seller_id'])<input type="hidden" name="seller_id" value="{{ $shipment['seller_id'] }}">@endif
                        <button class="min-h-11 rounded-lg bg-[#245B45] px-5 font-bold text-white hover:bg-[#173D2F]">Konfirmasi Pesanan Diterima</button>
                    </form>
                @endif
            </section>
        @endforeach
    </div>
</div>
@endsection
