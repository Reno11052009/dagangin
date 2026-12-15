@extends('auth')

@section('title', 'Verifikasi Email')
@section('auth-title', 'Verifikasi email')
@section('auth-subtitle', 'Konfirmasi alamat email untuk menjaga keamanan akunmu.')

@section('auth-form')
    @if(session('success') || session('status'))
        <p class="mb-4 rounded-lg bg-green-50 p-4 text-sm font-semibold text-green-800">{{ session('success') ?? session('status') }}</p>
    @endif
    <p class="mb-5 text-gray-700">Kami mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Buka tautan tersebut untuk mengaktifkan verifikasi.</p>
    <form action="{{ route('verification.send') }}" method="POST">@csrf<button class="min-h-12 w-full rounded-lg bg-blue-600 px-4 font-bold text-white hover:bg-blue-700">Kirim ulang tautan</button></form>
    <form action="{{ route('logout') }}" method="POST" class="mt-3">@csrf<button class="min-h-11 w-full font-semibold text-gray-700">Keluar</button></form>
@endsection
