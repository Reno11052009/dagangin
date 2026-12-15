@extends('app')

@section('title', 'Informasi Akun')

@section('main-content')
<div class="mx-auto max-w-4xl">
    <div class="mb-8 border-b border-gray-300 pb-6">
        <p class="mb-2 text-sm font-bold uppercase tracking-wide text-[#A6492D]">Akun saya</p>
        <h1 class="text-3xl font-extrabold text-gray-900">Informasi akun</h1>
        <p class="mt-2 text-gray-600">Perbarui informasi pribadi dan alamat pengirimanmu.</p>
    </div>

    @if(!$user->hasVerifiedEmail())
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="status">
            <p class="font-semibold">Email <strong>{{ $user->email }}</strong> belum diverifikasi.</p>
            <form action="{{ route('verification.send') }}" method="POST">
                @csrf
                <button class="min-h-10 rounded-lg bg-[#245B45] px-4 font-bold text-white hover:bg-[#173D2F]">Kirim ulang verifikasi</button>
            </form>
        </div>
    @endif

    @if(session('success'))
        <p class="mb-5 rounded-lg bg-green-50 p-4 text-sm font-semibold text-green-800" role="status">{{ session('success') }}</p>
    @endif
    @if($errors->any())
        <div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
            <p class="font-bold">Periksa kembali informasi:</p>
            <ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="mb-8 rounded-xl border border-gray-300 bg-white p-5 sm:p-7" aria-labelledby="personalInfoTitle">
        <h2 id="personalInfoTitle" class="mb-5 text-xl font-extrabold">Data pribadi</h2>
        <form action="{{ route('account.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')
            <div class="flex flex-wrap items-center gap-5 rounded-2xl bg-gray-50 p-4">
                @if($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="Foto profil {{ $user->name }}" class="h-20 w-20 rounded-full border-2 border-white object-cover shadow-sm">
                @else
                    <span class="grid h-20 w-20 place-items-center rounded-full bg-blue-100 text-2xl font-bold text-blue-700">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                @endif
                <div class="min-w-48 flex-1"><label for="avatar" class="mb-1 block text-sm font-bold">Foto profil</label><input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-2 file:font-semibold file:text-gray-800"> <p class="mt-1 text-xs text-gray-500">JPG, PNG, atau WebP · maksimal 2 MB</p>@error('avatar')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            </div>
            <div>
                <label for="name" class="mb-1 block text-sm font-bold">Nama</label>
                <input id="name" name="name" required maxlength="255" value="{{ old('name', $user->name) }}" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
            </div>
            <div>
                <label for="email" class="mb-1 block text-sm font-bold">Email</label>
                <input id="email" type="email" name="email" required maxlength="255" value="{{ old('email', $user->email) }}" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
            </div>
            <div>
                <label for="phone" class="mb-1 block text-sm font-bold">Nomor telepon</label>
                <input id="phone" name="phone" maxlength="20" value="{{ old('phone', $user->phone) }}" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
            </div>
            <div class="border-t border-gray-200 pt-5">
                <h3 class="font-bold">Ganti kata sandi (opsional)</h3>
                <p class="mt-1 text-sm text-gray-600">Masukkan kata sandi saat ini untuk menetapkan kata sandi baru.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="current_password" class="mb-1 block text-sm font-bold">Kata sandi saat ini</label>
                        <input id="current_password" type="password" name="current_password" autocomplete="current-password" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
                    </div>
                    <div>
                        <label for="password" class="mb-1 block text-sm font-bold">Kata sandi baru</label>
                        <input id="password" type="password" name="password" autocomplete="new-password" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
                    </div>
                    <div>
                        <label for="password_confirmation" class="mb-1 block text-sm font-bold">Ulangi kata sandi baru</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
                    </div>
                </div>
            </div>
            <button class="min-h-11 rounded-lg bg-[#245B45] px-5 font-bold text-white hover:bg-[#173D2F]">Simpan informasi</button>
        </form>
    </section>

    <section class="mb-8 flex flex-col justify-between gap-4 rounded-xl border border-gray-300 bg-white p-5 sm:flex-row sm:items-center sm:p-6" aria-labelledby="sessionsTitle">
        <div><h2 id="sessionsTitle" class="font-extrabold">Keamanan sesi</h2><p class="mt-1 text-sm text-gray-600">Keluar dari perangkat lain dan cabut token aplikasi yang sedang aktif.</p></div>
        <form action="{{ route('account.sessions.revoke') }}" method="POST" onsubmit="return confirm('Cabut semua sesi lain dan token aplikasi?')">@csrf @method('DELETE')<button class="min-h-11 rounded-lg border border-red-300 px-4 font-bold text-red-700">Cabut sesi lain</button></form>
    </section>

    <section class="rounded-xl border border-gray-300 bg-white p-5 sm:p-7" aria-labelledby="addressesTitle">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="addressesTitle" class="text-xl font-extrabold">Alamat pengiriman</h2>
                <p class="mt-1 text-sm text-gray-600">Pilih alamat utama atau ubah detail alamat.</p>
            </div>
            <a href="{{ route('addresses.create') }}" class="inline-flex min-h-10 items-center rounded-lg bg-[#245B45] px-4 font-bold text-white hover:bg-[#173D2F]">Tambah alamat</a>
        </div>

        @forelse($addresses as $address)
            <article class="border-t border-gray-200 py-4 first:border-t-0">
                <div class="flex flex-col justify-between gap-3 sm:flex-row">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-extrabold">{{ $address->label }}</h3>
                            @if($address->is_default)<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-800">Alamat utama</span>@endif
                        </div>
                        <p class="mt-1 text-sm font-semibold">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                        <p class="text-sm text-gray-700">{{ $address->address }}, {{ $address->city_name }}, {{ $address->province_name }} {{ $address->postal_code }}</p>
                    </div>
                    <a href="{{ route('addresses.edit', $address) }}" class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-gray-300 px-4 font-semibold text-gray-800 hover:bg-gray-50">Ubah alamat</a>
                </div>
            </article>
        @empty
            <p class="border-t border-gray-200 py-4 text-gray-600">Belum ada alamat tersimpan. Tambahkan alamat agar bisa checkout melalui website.</p>
        @endforelse
        <a href="{{ route('addresses.index') }}" class="mt-2 inline-flex min-h-10 items-center font-bold text-[#245B45] hover:underline">Kelola semua alamat</a>
    </section>
</div>
@endsection
