@extends('app')

@section('title', 'Saldo dan Penarikan')

@section('main-content')
<div class="mx-auto max-w-4xl">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div><p class="text-sm font-bold uppercase tracking-wide text-blue-700">{{ $seller->nama_toko }}</p><h1 class="mt-1 text-3xl font-extrabold">Saldo dan penarikan</h1></div>
        <a href="{{ route('seller.dashboard') }}" class="font-semibold text-blue-700 hover:underline">Kembali ke toko</a>
    </div>
    @if(session('success'))<p class="mb-5 rounded-lg bg-green-50 p-4 text-sm font-semibold text-green-800">{{ session('success') }}</p>@endif
    @if($errors->any())<div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    <section class="mb-6 rounded-xl border border-gray-300 bg-white p-5">
        <p class="text-sm font-semibold text-gray-600">Saldo tersedia</p>
        <p class="mt-1 text-3xl font-extrabold text-green-700">Rp {{ number_format($seller->balance, 0, ',', '.') }}</p>
    </section>

    <form action="{{ route('seller.withdrawals.store') }}" method="POST" class="mb-8 grid gap-4 rounded-xl border border-gray-300 bg-white p-5 sm:grid-cols-2">
        @csrf
        <h2 class="text-xl font-extrabold sm:col-span-2">Ajukan penarikan</h2>
        <label class="text-sm font-semibold">Jumlah (minimum Rp 10.000)<input type="number" name="amount" required min="10000" max="{{ (float) $seller->balance }}" value="{{ old('amount') }}" class="mt-1 min-h-11 w-full rounded-lg border border-gray-300 px-3"></label>
        <label class="text-sm font-semibold">Nama bank<input name="bank_name" required maxlength="100" value="{{ old('bank_name') }}" class="mt-1 min-h-11 w-full rounded-lg border border-gray-300 px-3"></label>
        <label class="text-sm font-semibold">Nomor rekening<input name="account_number" required maxlength="50" value="{{ old('account_number') }}" class="mt-1 min-h-11 w-full rounded-lg border border-gray-300 px-3"></label>
        <label class="text-sm font-semibold">Nama pemilik rekening<input name="account_name" required maxlength="100" value="{{ old('account_name') }}" class="mt-1 min-h-11 w-full rounded-lg border border-gray-300 px-3"></label>
        <button class="min-h-11 rounded-lg bg-blue-600 px-5 font-bold text-white sm:col-span-2 sm:justify-self-start">Kirim permintaan</button>
    </form>

    <h2 class="mb-3 text-xl font-extrabold">Riwayat penarikan</h2>
    <div class="overflow-hidden rounded-xl border border-gray-300 bg-white">
        @forelse($withdrawals as $withdrawal)
            <div class="flex flex-wrap justify-between gap-3 border-b border-gray-200 p-4 last:border-0">
                <div><p class="font-bold">Rp {{ number_format($withdrawal->amount, 0, ',', '.') }} · {{ $withdrawal->bank_name }}</p><p class="text-sm text-gray-600">{{ $withdrawal->account_number }} · {{ $withdrawal->created_at->format('d M Y H:i') }}</p>@if($withdrawal->notes)<p class="mt-1 text-sm text-gray-600">{{ $withdrawal->notes }}</p>@endif</div>
                <span class="h-fit rounded-full px-3 py-1 text-sm font-bold {{ $withdrawal->status === 'approved' ? 'bg-green-100 text-green-800' : ($withdrawal->status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">{{ ucfirst($withdrawal->status) }}</span>
            </div>
        @empty
            <p class="p-5 text-gray-600">Belum ada permintaan penarikan.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $withdrawals->links() }}</div>
</div>
@endsection
