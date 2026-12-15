@extends('auth')

@section('title', 'Masuk')
@section('auth-title', 'Selamat datang')
@section('auth-subtitle', 'Masuk untuk melanjutkan belanja dengan akunmu.')

@section('auth-form')
<form class="space-y-5" action="{{ route('login') }}" method="POST">
    @csrf
    <div>
        <label for="email" class="mb-1 block text-sm font-bold text-gray-700">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" required value="{{ old('email') }}" class="min-h-12 w-full rounded-lg border border-gray-300 px-4 focus:border-blue-600 focus:ring-2 focus:ring-blue-600 @error('email') border-red-600 @enderror">
        @error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password" class="mb-1 block text-sm font-bold text-gray-700">Kata sandi</label>
        <div class="relative">
            <input id="password" name="password" type="password" autocomplete="current-password" required class="min-h-12 w-full rounded-lg border border-gray-300 px-4 pr-24 focus:border-blue-600 focus:ring-2 focus:ring-blue-600 @error('password') border-red-600 @enderror">
            <button type="button" aria-controls="password" aria-label="Tampilkan kata sandi" aria-pressed="false" data-password-toggle class="absolute right-2 top-1/2 min-h-10 -translate-y-1/2 rounded-md px-3 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600">Tampilkan</button>
        </div>
        @error('password')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-gray-700">
        <input name="remember" type="checkbox" class="h-5 w-5 rounded border-gray-300 text-blue-600 focus:ring-blue-600">
        Ingat saya
    </label>
    <p class="text-right text-sm"><a href="{{ route('password.request') }}" class="font-semibold text-blue-700 hover:underline">Lupa kata sandi?</a></p>
    <button type="submit" class="min-h-12 w-full rounded-lg bg-blue-600 px-4 font-bold text-white hover:bg-blue-700">Masuk</button>
    <p class="text-center text-sm text-gray-600">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-blue-700 hover:underline">Daftar</a></p>
</form>
@endsection
