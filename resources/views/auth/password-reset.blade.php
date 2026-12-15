@extends('auth')

@section('title', 'Buat Kata Sandi Baru')
@section('auth-title', 'Buat kata sandi baru')
@section('auth-subtitle', 'Gunakan sedikitnya 8 karakter.')

@section('auth-form')
    <form action="{{ route('password.update') }}" method="POST" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div><label for="email" class="mb-1 block text-sm font-bold">Email</label><input id="email" type="email" name="email" required value="{{ old('email', $email) }}" class="min-h-12 w-full rounded-lg border border-gray-300 px-4">@error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="password" class="mb-1 block text-sm font-bold">Kata sandi baru</label><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="min-h-12 w-full rounded-lg border border-gray-300 px-4">@error('password')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="password_confirmation" class="mb-1 block text-sm font-bold">Ulangi kata sandi</label><input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="min-h-12 w-full rounded-lg border border-gray-300 px-4"></div>
        <button class="min-h-12 w-full rounded-lg bg-blue-600 px-4 font-bold text-white">Simpan kata sandi</button>
    </form>
@endsection
