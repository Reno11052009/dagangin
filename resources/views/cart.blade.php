@extends('app')

@section('title', 'Keranjang Belanja')

@section('main-content')
<div class="mx-auto max-w-5xl">
    <header class="mb-7 border-b border-[#e4e4db] pb-5">
        <h1 class="text-3xl font-extrabold">Keranjang belanja</h1>
        <p class="mt-2 text-[#526359]">Periksa barang dan jumlahnya sebelum checkout.</p>
    </header>

    @if(count($cart) > 0)
        @php($total = 0)
        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_19rem]">
            <ul class="divide-y divide-[#e4e4db] overflow-hidden rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5]">
                @foreach($cart as $id => $item)
                    @php($subtotal = $item['harga'] * $item['quantity'])
                    @php($total += $subtotal)
                    <li class="p-4 sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0 flex-1"><h2 class="break-words font-bold text-[#243128]">{{ $item['nama_produk'] }}</h2><p class="mt-1 text-sm text-[#526359]">Harga satuan Rp {{ number_format($item['harga'], 0, ',', '.') }}</p></div>
                            <p class="shrink-0 font-extrabold text-[#243128]">Rp {{ number_format($subtotal, 0, ',', '.') }}</p>
                        </div>
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <form action="{{ route('cart.update', $id) }}" method="POST" class="flex items-center gap-3">
                                @csrf @method('PUT')
                                <label for="quantity-{{ $id }}" class="text-sm font-semibold text-[#3d4940]">Jumlah</label>
                                <input id="quantity-{{ $id }}" type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="{{ $item['stok'] }}" class="min-h-11 w-20 rounded-lg border border-[#d5d4ca] bg-white px-2 text-center" onchange="this.form.submit()">
                                <span class="text-xs text-[#526359]">Stok {{ $item['stok'] }}</span>
                            </form>
                            <form action="{{ route('cart.remove', $id) }}" method="POST" onsubmit="return confirm('Hapus produk ini dari keranjang?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="min-h-11 rounded-lg px-3 font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>

            <aside class="rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5] p-5 lg:sticky lg:top-28" aria-labelledby="cartSummaryTitle">
                <h2 id="cartSummaryTitle" class="text-lg font-extrabold">Ringkasan belanja</h2>
                <div class="mt-4 flex justify-between gap-3 border-t border-[#e4e4db] pt-4"><span class="text-[#526359]">Subtotal</span><span class="text-right font-extrabold text-[#245B45]">Rp {{ number_format($total, 0, ',', '.') }}</span></div>
                <p class="mt-2 text-sm text-[#526359]">Ongkos kirim dihitung saat checkout.</p>
                <a href="{{ route('checkout.show') }}" class="mt-5 flex min-h-12 w-full items-center justify-center rounded-lg bg-[#245B45] px-4 text-center font-bold text-white hover:bg-[#1d4935]">Lanjut ke checkout</a>
                <a href="{{ route('products.index') }}" class="mt-2 flex min-h-11 items-center justify-center rounded-lg border border-[#d5d4ca] px-4 text-center font-semibold text-[#243128] hover:bg-[#f2f0e9]">Lanjut belanja</a>
            </aside>
        </div>
    @else
        <section class="rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5] px-5 py-12 text-center" aria-labelledby="emptyCartTitle">
            <svg class="mx-auto h-12 w-12 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13 5.4 5M7 13l-2.3 2.3c-.63.63-.18 1.7.71 1.7H17" /></svg>
            <h2 id="emptyCartTitle" class="mt-4 text-xl font-bold text-[#243128]">Keranjang masih kosong</h2>
            <p class="mt-2 text-[#526359]">Pilih produk dari katalog untuk mulai berbelanja.</p>
            <a href="{{ route('products.index') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-lg bg-[#245B45] px-5 font-bold text-white hover:bg-[#1d4935]">Buka katalog</a>
        </section>
    @endif
</div>
@endsection
