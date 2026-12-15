@extends('app')

@section('title', $product->exists ? 'Ubah Produk' : 'Tambah Produk')

@section('main-content')
<div class="mx-auto max-w-2xl rounded-2xl border border-gray-200 bg-white p-6 sm:p-8">
    <h1 class="text-2xl font-extrabold">{{ $product->exists ? 'Ubah Produk' : 'Tambah Produk' }}</h1>
    @include('seller._product-form')
</div>
@endsection
