@extends('app')

@section('title', match ($tab) { 'profile' => 'Edit Profil Toko', 'vouchers' => 'Voucher Toko', default => 'Kelola Toko' })

@section('main-content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div><p class="text-sm font-bold uppercase tracking-wide text-blue-700">{{ auth()->user()->seller->nama_toko }}</p><h1 class="mt-1 text-3xl font-extrabold">Kelola Toko</h1></div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('sellers.show', auth()->user()->seller->id) }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-4 font-bold">Lihat etalase</a>
        <a href="{{ route('seller.orders') }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-4 font-bold">Pesanan toko</a>
        <a href="{{ route('seller.withdrawals') }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-4 font-bold">Saldo & penarikan</a>
        <a href="{{ route('seller.dashboard', ['tab' => 'vouchers']) }}" @class(['inline-flex min-h-11 items-center rounded-lg px-4 font-bold', 'bg-blue-600 text-white' => $tab === 'vouchers', 'border border-gray-300' => $tab !== 'vouchers']) aria-current="{{ $tab === 'vouchers' ? 'page' : 'false' }}">Voucher Toko</a>
        <a href="{{ route('seller.dashboard', ['tab' => 'profile']) }}" @class(['inline-flex min-h-11 items-center rounded-lg px-4 font-bold', 'bg-blue-600 text-white' => $tab === 'profile', 'border border-gray-300' => $tab !== 'profile']) aria-current="{{ $tab === 'profile' ? 'page' : 'false' }}">Edit Profil Toko</a>
        <a href="{{ route('seller.dashboard', ['tab' => 'product']) }}" @class(['inline-flex min-h-11 items-center rounded-lg px-4 font-bold', 'bg-blue-600 text-white' => $tab === 'product', 'border border-gray-300' => $tab !== 'product']) aria-current="{{ $tab === 'product' ? 'page' : 'false' }}">Produk</a>
    </div>
</div>
<section class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan performa toko">
    <div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Total Omzet</p><p class="mt-1 text-2xl font-extrabold text-[#245B45]">Rp {{ number_format($analytics['revenue'], 0, ',', '.') }}</p></div>
    <div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pesanan Dibayar</p><p class="mt-1 text-2xl font-extrabold text-gray-900">{{ $analytics['order_count'] }}</p></div>
    <div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Perlu Dikirim</p><p class="mt-1 text-2xl font-extrabold text-amber-700">{{ $analytics['pending_shipment'] }}</p></div>
    <div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Saldo Tersedia</p><p class="mt-1 text-2xl font-extrabold text-gray-900">Rp {{ number_format((float) auth()->user()->seller->balance, 0, ',', '.') }}</p></div>
</section>
@if(!empty($analytics['top_products']))
<section class="mt-4 rounded-xl border border-gray-200 bg-white p-4" aria-label="Produk terlaris toko">
    <h2 class="text-sm font-bold text-gray-800">Produk terlaris</h2>
    <div class="mt-2 flex flex-wrap gap-2">
        @foreach($analytics['top_products'] as $top)
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-800">{{ $top['name'] }} · {{ $top['qty'] }} terjual</span>
        @endforeach
    </div>
</section>
@endif
@if($tab === 'vouchers')
<section class="mt-6 rounded-2xl border border-gray-200 bg-white p-5 sm:p-6" aria-labelledby="sellerVoucherTitle">
    <h2 id="sellerVoucherTitle" class="text-xl font-extrabold">Buat Voucher Toko</h2>
    <p class="mt-1 text-sm text-gray-600">Voucher toko hanya berlaku untuk produk dari tokomu.</p>
    <form action="{{ route('seller.vouchers.store') }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @csrf
        <label class="text-sm font-semibold">Kode voucher<input name="code" required maxlength="50" value="{{ old('code') }}" placeholder="HEMAT10" class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 px-3 uppercase">@error('code')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-sm font-semibold">Tipe diskon<select name="type" required class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 bg-white px-3"><option value="fixed" @selected(old('type') === 'fixed')>Nominal (Rp)</option><option value="percent" @selected(old('type') === 'percent')>Persentase (%)</option></select></label>
        <label class="text-sm font-semibold">Nilai diskon<input name="value" type="number" step="0.01" min="0.01" required value="{{ old('value') }}" class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 px-3">@error('value')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-sm font-semibold">Minimal belanja (Rp)<input name="min_purchase" type="number" min="0" value="{{ old('min_purchase', 0) }}" class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 px-3"></label>
        <label class="text-sm font-semibold">Maks. diskon (Rp, opsional)<input name="max_discount" type="number" min="1" value="{{ old('max_discount') }}" class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 px-3"></label>
        <label class="text-sm font-semibold">Kuota (opsional)<input name="quota" type="number" min="1" value="{{ old('quota') }}" class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 px-3"></label>
        <label class="text-sm font-semibold">Mulai (opsional)<input name="starts_at" type="datetime-local" value="{{ old('starts_at') }}" class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 px-3"></label>
        <label class="text-sm font-semibold">Berakhir (opsional)<input name="expires_at" type="datetime-local" value="{{ old('expires_at') }}" class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 px-3"></label>
        <div class="flex items-end"><button class="min-h-11 w-full rounded-xl bg-[#245B45] px-5 font-bold text-white">Simpan voucher</button></div>
    </form>
</section>
<div class="mt-6 divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white">
    @forelse($vouchers as $voucher)
        <article class="flex flex-wrap items-center justify-between gap-3 p-4">
            <div>
                <p class="font-extrabold">{{ $voucher->code }} <span class="ml-2 rounded-full px-2 py-0.5 text-xs font-bold {{ $voucher->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600' }}">{{ $voucher->is_active ? 'Aktif' : 'Nonaktif' }}</span></p>
                <p class="mt-1 text-sm text-gray-600">{{ $voucher->type === 'percent' ? ((float) $voucher->value.'%') : ('Rp '.number_format((float) $voucher->value, 0, ',', '.')) }} · Min. Rp {{ number_format((float) $voucher->min_purchase, 0, ',', '.') }} · Terpakai {{ $voucher->used }}@if($voucher->quota)/{{ $voucher->quota }}@endif</p>
            </div>
            @if($voucher->is_active)
                <form action="{{ route('seller.vouchers.destroy', $voucher->id) }}" method="POST" onsubmit="return confirm('Nonaktifkan voucher ini?')">@csrf @method('DELETE')<button class="min-h-10 rounded-lg border border-red-300 px-4 text-sm font-semibold text-red-700">Nonaktifkan</button></form>
            @endif
        </article>
    @empty
        <p class="p-6 text-center text-gray-600">Belum ada voucher toko.</p>
    @endforelse
</div>
@elseif($tab === 'profile')
<section class="mt-6 rounded-2xl border border-gray-200 bg-white p-5 sm:p-6" aria-labelledby="storeProfileTitle">
    <div class="mb-5"><h2 id="storeProfileTitle" class="text-xl font-extrabold">Profil toko</h2><p class="mt-1 text-sm text-gray-600">Perbarui informasi dan foto yang ditampilkan sebagai identitas tokomu.</p></div>
    @if(!auth()->user()->seller->city_id)<p class="mb-5 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="status">Pilih dan simpan kota asal pengiriman agar ongkos kirim dapat dihitung. Profil lama belum menyimpan ID kota RajaOngkir.</p>@endif
    <form action="{{ route('seller.profile.update') }}" method="POST" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2">
        @csrf @method('PUT')
        <div class="flex items-center gap-4 sm:col-span-2">
            @if(auth()->user()->seller->avatar_url)<img src="{{ auth()->user()->seller->avatar_url }}" alt="Logo {{ auth()->user()->seller->nama_toko }}" class="h-20 w-20 rounded-2xl border border-gray-200 object-cover">@else<span class="grid h-20 w-20 place-items-center rounded-2xl bg-blue-50 text-2xl font-bold text-blue-700">{{ mb_strtoupper(mb_substr(auth()->user()->seller->nama_toko, 0, 1)) }}</span>@endif
            <div class="flex-1"><label for="store_avatar" class="mb-1 block text-sm font-bold">Foto/logo toko</label><input id="store_avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:font-semibold"> <p class="mt-1 text-xs text-gray-500">JPG, PNG, atau WebP · maksimal 2 MB</p>@error('avatar')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        </div>
        <label class="text-sm font-semibold">Nama toko<input name="nama_toko" required maxlength="255" value="{{ old('nama_toko', auth()->user()->seller->nama_toko) }}" class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 px-3">@error('nama_toko')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-sm font-semibold">Email toko<input name="email" type="email" required maxlength="255" value="{{ old('email', auth()->user()->seller->email) }}" class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 px-3">@error('email')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-sm font-semibold">Nomor telepon<input name="no_telp" required maxlength="20" value="{{ old('no_telp', auth()->user()->seller->no_telp) }}" class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 px-3">@error('no_telp')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-sm font-semibold sm:col-span-2">Alamat toko<textarea name="alamat" required rows="3" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2">{{ old('alamat', auth()->user()->seller->alamat) }}</textarea>@error('alamat')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-sm font-semibold sm:col-span-2">Kota asal pengiriman
            <select name="city_id" required class="mt-1 min-h-11 w-full rounded-xl border border-gray-300 bg-white px-3">
                <option value="">Pilih kota/kabupaten</option>
                @foreach($cities as $city)
                    <option value="{{ $city->id }}" @selected((string) old('city_id', auth()->user()->seller->city_id) === (string) $city->id)>{{ $city->full_name }}{{ $city->province ? ', '.$city->province->name : '' }}</option>
                @endforeach
            </select>
            <span class="mt-1 block text-xs font-normal text-gray-600">Kota ini dipakai untuk menghitung ongkos kirim dari tokomu.</span>
            @error('city_id')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror
        </label>
        <div class="sm:col-span-2"><button class="min-h-11 rounded-xl bg-blue-600 px-5 font-bold text-white hover:bg-blue-700">Simpan profil toko</button></div>
    </form>
</section>
@else
<section class="mt-6 rounded-2xl border border-gray-200 bg-white p-5 sm:p-6" aria-labelledby="addProductTitle">
    <h2 id="addProductTitle" class="text-xl font-extrabold">Tambah Produk</h2>
    <p class="mt-1 text-sm text-gray-600">Isi detail produk yang akan ditampilkan di tokomu.</p>
    @include('seller._product-form', ['product' => new \App\Models\produk(), 'categoryManagerEnabled' => true])
</section>
<dialog id="categoriesDialog" class="w-[min(42rem,calc(100%-2rem))] rounded-2xl border border-gray-200 p-0 shadow-xl backdrop:bg-black/50">
    <div class="border-b border-gray-200 p-5"><div class="flex items-center justify-between"><h2 class="text-xl font-extrabold">Kelola Kategori</h2><button type="button" id="closeCategoriesButton" class="grid h-11 w-11 place-items-center rounded-lg hover:bg-gray-100" aria-label="Tutup">✕</button></div></div>
    <div class="max-h-[65vh] space-y-5 overflow-y-auto p-5">
        <form action="{{ route('seller.categories.store') }}" method="POST" class="space-y-3 rounded-xl bg-gray-50 p-4">@csrf<h3 class="font-bold">Tambah kategori</h3><input name="nama_kategori" required maxlength="255" placeholder="Nama kategori" class="min-h-11 w-full rounded-lg border border-gray-300 px-3"><textarea name="deskripsi_kategori" rows="2" placeholder="Deskripsi (opsional)" class="w-full rounded-lg border border-gray-300 px-3 py-2"></textarea><button class="min-h-11 rounded-lg bg-blue-600 px-4 font-bold text-white">Tambah</button></form>
        @foreach($categories as $category)<div class="rounded-xl border border-gray-200 p-4"><form action="{{ route('seller.categories.update', $category->id) }}" method="POST" class="space-y-3">@csrf @method('PUT')<input name="nama_kategori" value="{{ $category->nama_kategori }}" required maxlength="255" class="min-h-11 w-full rounded-lg border border-gray-300 px-3"><textarea name="deskripsi_kategori" rows="2" placeholder="Deskripsi (opsional)" class="w-full rounded-lg border border-gray-300 px-3 py-2">{{ $category->deskripsi }}</textarea><div class="flex flex-wrap gap-2"><button class="min-h-10 rounded-lg border border-gray-300 px-4 font-semibold">Simpan perubahan</button></form><form action="{{ route('seller.categories.destroy', $category->id) }}" method="POST" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button class="min-h-10 rounded-lg px-4 font-semibold text-red-700">Hapus</button></form></div></div>@endforeach
        @if($categories->isEmpty())<p class="text-sm text-gray-600">Belum ada kategori.</p>@endif
    </div>
</dialog>
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => { const dialog = document.getElementById('categoriesDialog'); document.getElementById('manageCategoriesButton')?.addEventListener('click', () => dialog.showModal()); document.getElementById('closeCategoriesButton')?.addEventListener('click', () => dialog.close()); dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); }); });</script>
@endpush
<div class="mt-6 overflow-hidden rounded-xl border border-gray-200 bg-white">
    @forelse($products as $product)
        <article class="flex flex-wrap items-center gap-4 border-b border-gray-200 p-4 last:border-0">
            @if($product->gambar)<img src="{{ '/storage/' . ltrim($product->gambar, '/') }}" alt="" class="h-20 w-20 rounded-lg object-cover">@else<div class="grid h-20 w-20 place-items-center rounded-lg bg-gray-100 text-gray-600">Foto</div>@endif
            <div class="min-w-48 flex-1"><h2 class="font-bold">{{ $product->nama_produk }}</h2><p class="mt-1 text-sm text-gray-600">Rp {{ number_format($product->harga, 0, ',', '.') }} · Stok {{ $product->stok }}</p></div>
            <a href="{{ route('seller.products.edit', $product->id) }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-4 font-semibold">Ubah</a>
            <form action="{{ route('seller.products.destroy', $product->id) }}" method="POST" onsubmit="return confirm('Hapus produk ini?')">@csrf @method('DELETE')<button class="min-h-11 rounded-lg px-4 font-semibold text-red-700">Hapus</button></form>
        </article>
    @empty
        <div class="p-10 text-center"><p class="font-semibold">Belum ada produk di toko.</p></div>
    @endforelse
</div>
@endif
@endsection
