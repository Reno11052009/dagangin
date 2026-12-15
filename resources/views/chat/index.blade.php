@extends('app')

@section('title', 'Pesan')

@section('main-content')
<div class="mx-auto max-w-3xl">
    <header class="mb-6 border-b border-[#e4e4db] pb-5"><h1 class="text-3xl font-extrabold">Pesan</h1><p class="mt-2 text-[#526359]">Percakapanmu dengan penjual.</p></header>
    <div class="divide-y divide-[#e4e4db] overflow-hidden rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5]">
        @forelse($contacts as $contact)
            <a href="{{ route('chat.show', $contact->id) }}" class="flex min-h-20 items-center gap-4 p-4 hover:bg-[#f7f6f1] focus-visible:relative">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-[#dcebe1] font-bold text-[#245B45]">{{ mb_strtoupper(mb_substr($contact->seller?->nama_toko ?? $contact->name, 0, 1)) }}</span>
                <span class="min-w-0 flex-1"><span class="block truncate font-bold text-[#243128]">{{ $contact->seller?->nama_toko ?? $contact->name }}</span><span class="mt-1 block text-sm text-[#526359]">Buka percakapan</span></span>
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-lg text-[#245B45]" aria-hidden="true"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 18l6-6-6-6" /></svg></span>
            </a>
        @empty
            <div class="px-6 py-12 text-center"><h2 class="font-bold text-[#243128]">Belum ada percakapan</h2><p class="mt-2 text-sm text-[#526359]">Hubungi penjual dari halaman produk untuk mulai bertanya.</p><a href="{{ route('products.index') }}" class="mt-5 inline-flex min-h-11 items-center rounded-lg bg-[#245B45] px-4 font-bold text-white hover:bg-[#1d4935]">Cari produk</a></div>
        @endforelse
    </div>
</div>
@endsection
