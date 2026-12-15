@extends('app')

@section('title', 'Panel Admin')

@section('main-content')
<div class="mx-auto max-w-6xl">
    <div class="mb-6"><p class="text-sm font-bold uppercase tracking-wide text-red-700">Operasional</p><h1 class="mt-1 text-3xl font-extrabold">Panel admin</h1></div>
    @if(session('success'))<p class="mb-4 rounded-lg bg-green-50 p-4 text-sm font-semibold text-green-800">{{ session('success') }}</p>@endif
    @if(session('error'))<p class="mb-4 rounded-lg bg-red-50 p-4 text-sm font-semibold text-red-800">{{ session('error') }}</p>@endif
    @if($errors->any())<div class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <nav class="mb-5 flex flex-wrap gap-2" aria-label="Bagian panel admin">
        @foreach(['products' => 'Produk', 'users' => 'Pengguna', 'transactions' => 'Transaksi', 'withdrawals' => 'Penarikan', 'returns' => 'Retur', 'vouchers' => 'Voucher Platform'] as $key => $label)
            <a href="{{ route('admin.index', ['tab' => $key]) }}" class="inline-flex min-h-10 items-center rounded-lg px-4 font-bold {{ $tab === $key ? 'bg-gray-900 text-white' : 'border border-gray-300 bg-white text-gray-800' }}">{{ $label }}</a>
        @endforeach
    </nav>

    @if($tab === 'products')
        <div class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-300 bg-white">
            @forelse($products as $product)
                <article class="flex flex-wrap items-center justify-between gap-3 p-4"><div><h2 class="font-bold">{{ $product->nama_produk }}</h2><p class="text-sm text-gray-600">{{ $product->seller?->nama_toko ?? 'Tanpa toko' }} · Rp {{ number_format($product->harga, 0, ',', '.') }}</p><p class="text-xs font-semibold {{ $product->is_active ? 'text-green-700' : 'text-red-700' }}">{{ $product->is_active ? 'Tayang' : 'Disembunyikan' }}</p></div><form action="{{ route('admin.products.toggle', $product) }}" method="POST">@csrf @method('PUT')<button class="min-h-10 rounded-lg border border-gray-300 px-4 font-semibold">{{ $product->is_active ? 'Sembunyikan' : 'Tayangkan' }}</button></form></article>
            @empty<p class="p-5 text-gray-600">Belum ada produk.</p>@endforelse
        </div>
        <div class="mt-4">{{ $products->links() }}</div>
    @elseif($tab === 'users')
        <div class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-300 bg-white">
            @forelse($users as $user)
                <article class="flex flex-wrap items-center justify-between gap-3 p-4"><div><h2 class="font-bold">{{ $user->name }}</h2><p class="text-sm text-gray-600">{{ $user->email }} · {{ $user->seller?->nama_toko ?? 'Pembeli' }}</p><p class="text-xs font-semibold {{ $user->is_blocked ? 'text-red-700' : 'text-green-700' }}">{{ $user->is_blocked ? 'Diblokir' : 'Aktif' }}</p></div>@unless($user->is_admin)<form action="{{ route('admin.users.toggle', $user) }}" method="POST">@csrf @method('PUT')<button class="min-h-10 rounded-lg border border-gray-300 px-4 font-semibold">{{ $user->is_blocked ? 'Buka blokir' : 'Blokir' }}</button></form>@endunless</article>
            @empty<p class="p-5 text-gray-600">Belum ada pengguna.</p>@endforelse
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    @elseif($tab === 'transactions')
        <div class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-300 bg-white">
            @forelse($transactions as $payment)
                <article class="flex flex-wrap items-center justify-between gap-3 p-4"><div><h2 class="font-bold">{{ $payment->invoice_number }}</h2><p class="text-sm text-gray-600">{{ $payment->user?->name ?? $payment->customer_name }} · {{ $payment->created_at->format('d M Y H:i') }}</p><p class="text-xs text-gray-500">{{ $payment->payment_method ?? 'Metode belum tercatat' }}</p></div><div class="text-right"><p class="font-extrabold">Rp {{ number_format($payment->total, 0, ',', '.') }}</p><p class="text-sm font-semibold">{{ ucfirst($payment->status) }}</p></div></article>
            @empty<p class="p-5 text-gray-600">Belum ada transaksi.</p>@endforelse
        </div>
        <div class="mt-4">{{ $transactions->links() }}</div>
    @elseif($tab === 'withdrawals')
        <div class="space-y-3">
            @forelse($withdrawals as $withdrawal)
                <article class="rounded-xl border border-gray-300 bg-white p-4"><h2 class="font-bold">{{ $withdrawal->seller?->nama_toko }} · Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</h2><p class="text-sm text-gray-600">{{ $withdrawal->bank_name }} · {{ $withdrawal->account_number }} · {{ $withdrawal->account_name }}</p><form action="{{ route('admin.withdrawals.update', $withdrawal) }}" method="POST" class="mt-3 flex flex-wrap gap-2">@csrf @method('PUT')<input name="notes" maxlength="1000" placeholder="Catatan" class="min-h-10 flex-1 rounded-lg border border-gray-300 px-3"><button name="status" value="approved" class="min-h-10 rounded-lg bg-green-700 px-4 font-bold text-white">Setujui</button><button name="status" value="rejected" class="min-h-10 rounded-lg bg-red-700 px-4 font-bold text-white">Tolak</button></form></article>
            @empty<div class="rounded-xl border border-gray-300 bg-white p-5 text-gray-600">Tidak ada permintaan penarikan menunggu.</div>@endforelse
        </div>
        <div class="mt-4">{{ $withdrawals->links() }}</div>
    @elseif($tab === 'vouchers')
        <section class="mb-6 rounded-xl border border-gray-300 bg-white p-5">
            <h2 class="text-lg font-extrabold">Buat Voucher Platform</h2>
            <form action="{{ route('admin.vouchers.store') }}" method="POST" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @csrf
                <label class="text-sm font-semibold">Kode<input name="code" required maxlength="50" value="{{ old('code') }}" placeholder="PROMO2026" class="mt-1 min-h-10 w-full rounded-lg border border-gray-300 px-3 uppercase"></label>
                <label class="text-sm font-semibold">Tipe<select name="type" required class="mt-1 min-h-10 w-full rounded-lg border border-gray-300 bg-white px-3"><option value="fixed">Nominal (Rp)</option><option value="percent">Persentase (%)</option></select></label>
                <label class="text-sm font-semibold">Nilai<input name="value" type="number" step="0.01" min="0.01" required value="{{ old('value') }}" class="mt-1 min-h-10 w-full rounded-lg border border-gray-300 px-3"></label>
                <label class="text-sm font-semibold">Min. Belanja<input name="min_purchase" type="number" min="0" value="{{ old('min_purchase', 0) }}" class="mt-1 min-h-10 w-full rounded-lg border border-gray-300 px-3"></label>
                <label class="text-sm font-semibold">Maks. Diskon<input name="max_discount" type="number" min="1" value="{{ old('max_discount') }}" class="mt-1 min-h-10 w-full rounded-lg border border-gray-300 px-3"></label>
                <label class="text-sm font-semibold">Kuota<input name="quota" type="number" min="1" value="{{ old('quota') }}" class="mt-1 min-h-10 w-full rounded-lg border border-gray-300 px-3"></label>
                <label class="text-sm font-semibold">Mulai<input name="starts_at" type="datetime-local" value="{{ old('starts_at') }}" class="mt-1 min-h-10 w-full rounded-lg border border-gray-300 px-3"></label>
                <label class="text-sm font-semibold">Berakhir<input name="expires_at" type="datetime-local" value="{{ old('expires_at') }}" class="mt-1 min-h-10 w-full rounded-lg border border-gray-300 px-3"></label>
                <div class="flex items-end"><button class="min-h-10 w-full rounded-lg bg-gray-900 px-4 font-bold text-white">Simpan Voucher</button></div>
            </form>
        </section>
        <div class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-300 bg-white">
            @forelse($vouchers as $voucher)
                <article class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div>
                        <h3 class="font-bold">{{ $voucher->code }}</h3>
                        <p class="text-sm text-gray-600">{{ $voucher->type === 'percent' ? ((float) $voucher->value.'%') : ('Rp '.number_format((float) $voucher->value, 0, ',', '.')) }} · Min. Rp {{ number_format((float) $voucher->min_purchase, 0, ',', '.') }} · Terpakai {{ $voucher->used }}@if($voucher->quota)/{{ $voucher->quota }}@endif</p>
                        <p class="text-xs font-semibold {{ $voucher->is_active ? 'text-green-700' : 'text-red-700' }}">{{ $voucher->is_active ? 'Aktif' : 'Nonaktif' }}</p>
                    </div>
                    <form action="{{ route('admin.vouchers.toggle', $voucher) }}" method="POST">@csrf @method('PUT')<button class="min-h-10 rounded-lg border border-gray-300 px-4 font-semibold">{{ $voucher->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                </article>
            @empty
                <p class="p-5 text-gray-600">Belum ada voucher platform.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $vouchers->links() }}</div>
    @else
        <div class="space-y-3">
            @forelse($returns as $orderReturn)
                <article class="rounded-xl border border-gray-300 bg-white p-4">
                    <div class="flex flex-wrap justify-between gap-3">
                        <div>
                            <h2 class="font-bold">Invoice {{ $orderReturn->payment?->invoice_number }} · {{ $orderReturn->user?->name }}</h2>
                            @if($orderReturn->product)<p class="text-sm font-semibold text-gray-800">{{ $orderReturn->product->nama_produk }} × {{ $orderReturn->quantity ?? 1 }}</p>@endif
                            <p class="mt-1 text-sm text-gray-700">{{ $orderReturn->reason }}</p>
                            @if($orderReturn->proof_image)<a class="mt-1 inline-block text-sm font-semibold text-blue-700" href="{{ Storage::disk('public')->url($orderReturn->proof_image) }}" target="_blank" rel="noopener">Lihat bukti</a>@endif
                        </div>
                        <span class="h-fit rounded-full bg-gray-100 px-3 py-1 text-sm font-semibold">{{ ucfirst($orderReturn->status) }}</span>
                    </div>
                    @if($orderReturn->status === 'pending')
                        <form action="{{ route('admin.returns.update', $orderReturn) }}" method="POST" class="mt-3 flex flex-wrap gap-2">@csrf @method('PUT')<input name="notes" maxlength="1000" value="{{ $orderReturn->admin_notes }}" placeholder="Catatan" class="min-h-10 flex-1 rounded-lg border border-gray-300 px-3"><button name="status" value="approved" class="min-h-10 rounded-lg bg-green-700 px-4 font-bold text-white">Setujui</button><button name="status" value="rejected" class="min-h-10 rounded-lg bg-red-700 px-4 font-bold text-white">Tolak</button></form>
                    @elseif($orderReturn->status === 'approved' && !$orderReturn->refunded_at)
                        <form action="{{ route('admin.returns.refund', $orderReturn) }}" method="POST" class="mt-3 grid gap-2 rounded-lg bg-gray-50 p-3 sm:grid-cols-[10rem_10rem_1fr_auto]">
                            @csrf
                            <select name="method" required class="min-h-10 rounded-lg border border-gray-300 bg-white px-2 text-sm">
                                <option value="manual">Transfer Manual</option>
                                <option value="midtrans">Refund Midtrans</option>
                            </select>
                            <input name="amount" type="number" step="1" min="1" placeholder="Nominal (default penuh)" class="min-h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm">
                            <input name="reference" maxlength="255" placeholder="Referensi transfer (wajib utk manual)" class="min-h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm">
                            <button class="min-h-10 rounded-lg bg-[#245B45] px-4 text-sm font-bold text-white">Proses Refund</button>
                        </form>
                    @endif
                </article>
            @empty<div class="rounded-xl border border-gray-300 bg-white p-5 text-gray-600">Tidak ada pengajuan retur menunggu atau siap refund.</div>@endforelse
        </div>
        <div class="mt-4">{{ $returns->links() }}</div>
    @endif
</div>
@endsection
