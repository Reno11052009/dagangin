@extends('app')

@section('title', $seller->nama_toko)

@section('main-content')
<div class="mx-auto max-w-6xl">
    <section class="mb-8 rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5] p-6" aria-labelledby="storefrontTitle">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                @if($seller->avatar_url)
                    <img src="{{ $seller->avatar_url }}" alt="Logo {{ $seller->nama_toko }}" class="h-20 w-20 rounded-[14px] border border-[#e4e4db] object-cover">
                @else
                    <span class="grid h-20 w-20 place-items-center rounded-[14px] bg-[#eef5f0] text-2xl font-extrabold text-[#245B45]">{{ mb_strtoupper(mb_substr($seller->nama_toko, 0, 1)) }}</span>
                @endif
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-[#A6492D]">Etalase Toko</p>
                    <h1 id="storefrontTitle" class="mt-1 text-2xl font-extrabold text-[#243128] sm:text-3xl">{{ $seller->nama_toko }}</h1>
                    <p class="mt-1 text-sm text-[#526359]">{{ $seller->city_name ?: $seller->alamat }} · Bergabung {{ $seller->created_at?->format('M Y') }}</p>
                </div>
            </div>
            @auth
                @if(auth()->id() !== $seller->user_id)
                    <a href="{{ route('chat.show', ['contact' => $seller->user_id]) }}" class="inline-flex min-h-11 items-center rounded-lg bg-[#245B45] px-5 font-bold text-white hover:bg-[#173D2F]">Chat Penjual</a>
                @endif
            @endauth
        </div>
        <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-[#e4e4db] pt-5 sm:grid-cols-4">
            <div><dt class="text-xs text-[#526359]">Produk Aktif</dt><dd class="text-lg font-extrabold text-[#243128]">{{ $products->total() }}</dd></div>
            <div><dt class="text-xs text-[#526359]">Rating Toko</dt><dd class="text-lg font-extrabold text-[#243128]">{{ $ratingAverage }} / 5</dd></div>
            <div><dt class="text-xs text-[#526359]">Total Ulasan</dt><dd class="text-lg font-extrabold text-[#243128]">{{ $reviewCount }}</dd></div>
            <div><dt class="text-xs text-[#526359]">Pesanan Selesai</dt><dd class="text-lg font-extrabold text-[#245B45]">{{ $completionRate !== null ? $completionRate.'%' : 'Baru' }}</dd></div>
        </dl>
    </section>

    <h2 class="mb-4 text-xl font-extrabold text-[#243128]">Katalog Produk</h2>
    @if($products->isEmpty())
        <div class="rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5] p-10 text-center text-[#526359]">Toko ini belum menayangkan produk.</div>
    @else
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($products as $product)
                <a href="{{ route('products.show', $product->id) }}" class="group overflow-hidden rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5] transition-colors hover:border-[#245B45]">
                    <div class="h-44 bg-[#f2f0e9]">
                        @if($product->gambar)
                            <img src="{{ '/storage/'.ltrim($product->gambar, '/') }}" alt="{{ $product->nama_produk }}" class="h-full w-full object-cover">
                        @else
                            <div class="grid h-full place-items-center text-sm font-semibold text-[#526359]">Tanpa Foto</div>
                        @endif
                    </div>
                    <div class="p-4">
                        <h3 class="line-clamp-2 font-bold text-[#243128] group-hover:text-[#245B45]">{{ $product->nama_produk }}</h3>
                        <p class="mt-2 text-lg font-extrabold text-[#245B45]">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</p>
                        <p class="mt-1 text-xs text-[#526359]">Stok {{ $product->stok }} · Terjual {{ $product->terjual ?? 0 }}@if($product->reviews_count > 0) · ★ {{ round((float) $product->reviews_avg_rating, 1) }}@endif</p>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-6">{{ $products->links() }}</div>
    @endif
</div>
@endsection
