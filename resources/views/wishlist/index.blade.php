@extends('app')

@section('title', 'Favorit')

@section('main-content')
<div class="mb-7 border-b border-[#e4e4db] pb-5"><h1 class="text-3xl font-extrabold">Produk favorit</h1><p class="mt-2 text-[#526359]">Produk yang kamu simpan untuk dilihat lagi.</p></div>
@if($products->isEmpty())
    <section class="rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5] px-6 py-12 text-center"><h2 class="font-bold text-[#243128]">Belum ada produk favorit</h2><p class="mt-2 text-sm text-[#526359]">Simpan produk dari katalog agar mudah ditemukan kembali.</p><a href="{{ route('products.index') }}" class="mt-5 inline-flex min-h-11 items-center rounded-lg bg-[#245B45] px-4 font-bold text-white hover:bg-[#1d4935]">Buka katalog</a></section>
@else
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach($products as $product)
            <article class="overflow-hidden rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5]">
                <a href="{{ route('products.show', $product->id) }}" class="grid aspect-[4/3] place-items-center bg-[#f2f0e9]">@if($product->gambar)<img src="{{ Storage::disk('public')->url($product->gambar) }}" alt="{{ $product->nama_produk }}" class="h-full w-full object-cover">@else<span class="text-sm text-[#526359]">Foto belum tersedia</span>@endif</a>
                <div class="p-4"><a href="{{ route('products.show', $product->id) }}" class="line-clamp-2 min-h-12 font-bold text-[#243128] hover:text-[#245B45]">{{ $product->nama_produk }}</a><p class="mt-2 text-lg font-extrabold text-[#245B45]">Rp {{ number_format($product->harga, 0, ',', '.') }}</p><form action="{{ route('wishlist.toggle') }}" method="POST" class="mt-4">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}"><button type="submit" class="min-h-11 w-full rounded-lg border border-[#d5d4ca] px-3 font-semibold text-[#3d4940] hover:bg-[#f2f0e9]">Hapus dari favorit</button></form></div>
            </article>
        @endforeach
    </div>
@endif
@endsection
