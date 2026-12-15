@extends('app')

@section('title', 'Pesanan Toko')

@section('main-content')
<div class="mx-auto max-w-5xl">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div><p class="text-sm font-bold uppercase tracking-wide text-blue-700">{{ $seller->nama_toko }}</p><h1 class="mt-1 text-3xl font-extrabold">Pesanan toko</h1></div>
        <a href="{{ route('seller.dashboard') }}" class="font-semibold text-blue-700 hover:underline">Kembali ke toko</a>
    </div>
    @if(session('success'))<p class="mb-5 rounded-lg bg-green-50 p-4 text-sm font-semibold text-green-800">{{ session('success') }}</p>@endif
    @if($errors->any())<div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    <div class="space-y-4">
        @forelse($payments as $entry)
            <article class="rounded-xl border border-gray-300 bg-white p-5">
                <div class="mb-4 flex flex-wrap justify-between gap-2 border-b border-gray-200 pb-3">
                    <div><h2 class="font-extrabold">{{ $entry['payment']->invoice_number }}</h2><p class="text-sm text-gray-600">{{ $entry['payment']->customer_name }} · {{ $entry['payment']->created_at->format('d M Y H:i') }}</p></div>
                    <span class="h-fit rounded-full bg-green-100 px-3 py-1 text-sm font-bold text-green-800">Pembayaran diterima</span>
                </div>
                @foreach($entry['items'] as $item)
                    <div class="border-b border-gray-100 py-3 last:border-0">
                        <p class="font-semibold">{{ $item['nama_produk'] }} × {{ $item['quantity'] }}</p>
                        <p class="text-sm text-gray-600">Status: {{ ['new' => 'Menunggu diproses', 'processed' => 'Sedang diproses', 'shipped' => 'Sudah dikirim', 'in_transit' => 'Dalam perjalanan', 'out_for_delivery' => 'Sedang diantar', 'completed' => 'Selesai'][$item['fulfillment_status'] ?? 'new'] ?? 'Menunggu diproses' }}@if(!empty($item['resi'])) · Resi: {{ $item['resi'] }}@endif</p>
                    </div>
                @endforeach
                @php($statuses = collect($entry['items'])->pluck('fulfillment_status')->map(fn ($status) => $status ?? 'new'))
                @php($statusOrder = ['new', 'processed', 'shipped', 'in_transit', 'out_for_delivery', 'completed'])
                @php($status = $statuses->sortBy(fn ($itemStatus) => array_search($itemStatus, $statusOrder, true) ?: 0)->first() ?? 'new')
                @if($status === 'out_for_delivery')
                    <p class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">Pesanan sedang diantar. Menunggu pembeli mengonfirmasi pesanan diterima untuk pencairan dana.</p>
                @elseif($status !== 'completed')
                    <form action="{{ route('seller.orders.update', $entry['payment']->invoice_number) }}" method="POST" class="mt-4 grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                        @csrf @method('PUT')
                        <label class="text-sm font-semibold">Perbarui status
                            <select name="fulfillment_status" required class="mt-1 min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3">
                                @if($status === 'new')<option value="processed">Sedang diproses</option>@endif
                                @if($status === 'processed')<option value="shipped">Sudah dikirim</option>@endif
                                @if($status === 'shipped')<option value="in_transit">Dalam perjalanan</option>@endif
                                @if($status === 'in_transit')<option value="out_for_delivery">Sedang diantar</option>@endif
                            </select>
                        </label>
                        <label class="text-sm font-semibold">Nomor resi
                            <input name="resi" value="{{ collect($entry['items'])->pluck('resi')->filter()->first() }}" maxlength="100" class="mt-1 min-h-11 w-full rounded-lg border border-gray-300 px-3" placeholder="Wajib saat dikirim">
                        </label>
                        <button class="mt-auto min-h-11 rounded-lg bg-blue-600 px-4 font-bold text-white">Simpan</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="rounded-xl border border-gray-300 bg-white p-8 text-center text-gray-600">Belum ada pesanan yang sudah dibayar.</div>
        @endforelse
    </div>
    <div class="mt-5">{{ $payments->links() }}</div>
</div>
@endsection
