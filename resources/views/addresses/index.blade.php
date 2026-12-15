@extends('app')

@section('title', 'Alamat Pengiriman')

@section('main-content')
<div class="mx-auto max-w-4xl">
    <div class="mb-8 flex flex-col justify-between gap-4 border-b border-gray-300 pb-6 sm:flex-row sm:items-end">
        <div>
            <p class="mb-2 text-sm font-bold uppercase tracking-wide text-[#A6492D]">Akun</p>
            <h1 class="text-3xl font-extrabold text-gray-900">Alamat pengiriman</h1>
            <p class="mt-2 text-gray-600">Tambahkan dan perbarui alamat untuk pesananmu.</p>
        </div>
        <a href="{{ route('addresses.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#245B45] px-4 font-bold text-white hover:bg-[#173D2F]">Tambah alamat</a>
    </div>

    @if(session('success'))
        <p class="mb-5 rounded-lg bg-green-50 p-4 text-sm font-semibold text-green-800" role="status">{{ session('success') }}</p>
    @endif

    @if($addresses->isEmpty())
        <div class="rounded-xl border border-gray-300 bg-white p-6 text-gray-700">Kamu belum menyimpan alamat pengiriman.</div>
    @else
        <div class="space-y-4">
            @foreach($addresses as $address)
                <article class="rounded-xl border border-gray-300 bg-white p-5">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-extrabold">{{ $address->label }}</h2>
                                @if($address->is_default)
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-800">Alamat utama</span>
                                @endif
                            </div>
                            <p class="mt-2 font-semibold">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                            <p class="mt-1 text-gray-700">{{ $address->address }}</p>
                            <p class="text-gray-600">{{ $address->city_name }}, {{ $address->province_name }} {{ $address->postal_code }}</p>
                        </div>
                        <div class="flex flex-wrap items-start gap-2">
                            <a href="{{ route('addresses.edit', $address) }}" class="inline-flex min-h-10 items-center rounded-lg border border-gray-300 px-3 font-semibold text-gray-800 hover:bg-gray-50">Ubah</a>
                            @unless($address->is_default)
                                <form action="{{ route('addresses.default', $address) }}" method="POST">
                                    @csrf @method('PUT')
                                    <button class="min-h-10 rounded-lg border border-gray-300 px-3 font-semibold text-gray-800 hover:bg-gray-50">Jadikan utama</button>
                                </form>
                            @endunless
                            <form action="{{ route('addresses.destroy', $address) }}" method="POST" onsubmit="return confirm('Hapus alamat ini?')">
                                @csrf @method('DELETE')
                                <button class="min-h-10 rounded-lg border border-red-200 px-3 font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <a href="{{ route('checkout.show') }}" class="mt-6 inline-flex min-h-11 items-center font-bold text-[#245B45] hover:underline">Kembali ke checkout</a>
</div>
@endsection
