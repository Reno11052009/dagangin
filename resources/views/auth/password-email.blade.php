@extends('auth')

@section('title', 'Lupa Kata Sandi')
@section('auth-title', 'Atur ulang kata sandi')
@section('auth-subtitle', 'Kami akan mengirim tautan reset ke email akunmu.')

@section('auth-form')
    @if(session('status'))<p class="mb-4 rounded-lg bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</p>@endif
    @if(session('error'))<p class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</p>@endif
    <form action="{{ route('password.email') }}" method="POST" class="space-y-5">
        @csrf
        <div><label for="email" class="mb-1 block text-sm font-bold">Email</label><input id="email" type="email" name="email" required value="{{ old('email') }}" class="min-h-12 w-full rounded-lg border border-gray-300 px-4">@error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <button class="min-h-12 w-full rounded-lg bg-blue-600 px-4 font-bold text-white">Kirim tautan reset</button>
        <p class="text-center text-sm"><a href="{{ route('login') }}" class="font-bold text-blue-700">Kembali ke masuk</a></p>
    </form>
@endsection
