@extends('auth')

@section('title', 'Daftar')
@section('auth-title', 'Buat akun')
@section('auth-subtitle', 'Simpan pesanan dan lanjutkan belanja dengan lebih mudah.')

@section('auth-form')
<form class="space-y-5" action="{{ route('register') }}" method="POST">
    @csrf
    <div>
        <label for="name" class="mb-1 block text-sm font-bold text-gray-700">Nama</label>
        <input id="name" name="name" type="text" autocomplete="name" required value="{{ old('name') }}" class="min-h-12 w-full rounded-lg border border-gray-300 px-4 focus:border-blue-600 focus:ring-2 focus:ring-blue-600 @error('name') border-red-600 @enderror">
        @error('name')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="email" class="mb-1 block text-sm font-bold text-gray-700">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" required value="{{ old('email') }}" class="min-h-12 w-full rounded-lg border border-gray-300 px-4 focus:border-blue-600 focus:ring-2 focus:ring-blue-600 @error('email') border-red-600 @enderror">
        @error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password" class="mb-1 block text-sm font-bold text-gray-700">Kata sandi</label>
        <div class="relative">
            <input id="password" name="password" type="password" autocomplete="new-password" required class="min-h-12 w-full rounded-lg border border-gray-300 px-4 pr-24 focus:border-blue-600 focus:ring-2 focus:ring-blue-600 @error('password') border-red-600 @enderror">
            <button type="button" aria-controls="password" aria-label="Tampilkan kata sandi" aria-pressed="false" data-password-toggle class="absolute right-2 top-1/2 min-h-10 -translate-y-1/2 rounded-md px-3 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600">Tampilkan</button>
        </div>
        <p class="mt-1 text-sm text-gray-600">Minimal 8 karakter.</p>
        @error('password')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password_confirmation" class="mb-1 block text-sm font-bold text-gray-700">Ulangi kata sandi</label>
        <div class="relative">
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="min-h-12 w-full rounded-lg border border-gray-300 px-4 pr-24 focus:border-blue-600 focus:ring-2 focus:ring-blue-600">
            <button type="button" aria-controls="password_confirmation" aria-label="Tampilkan ulangi kata sandi" aria-pressed="false" data-password-toggle class="absolute right-2 top-1/2 min-h-10 -translate-y-1/2 rounded-md px-3 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600">Tampilkan</button>
        </div>
    </div>
    <button type="submit" class="min-h-12 w-full rounded-lg bg-blue-600 px-4 font-bold text-white hover:bg-blue-700">Daftar</button>
    <p class="text-center text-sm text-gray-600">Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-blue-700 hover:underline">Masuk</a></p>
</form>
@endsection
