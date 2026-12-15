@extends('layout')

@section('content')
<main class="grid min-h-screen place-items-center px-4 py-10">
    <div class="w-full max-w-md">
        <a href="{{ route('products.index') }}" class="mb-8 inline-flex min-h-11 items-center gap-3 text-blue-700">
            <span class="grid h-12 w-12 place-items-center rounded-[14px] bg-blue-600 text-white" aria-hidden="true">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
            </span>
            <span class="text-xl font-extrabold">Dagangin</span>
        </a>
        <div class="rounded-[14px] border border-gray-300 bg-white p-6 sm:p-8">
            <h1 class="text-3xl font-extrabold text-gray-900">@yield('auth-title')</h1>
            <p class="mt-2 text-gray-600">@yield('auth-subtitle')</p>
            <div class="mt-7">@yield('auth-form')</div>
        </div>
    </div>
</main>
<script>
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            if (!input) return;

            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.textContent = visible ? 'Sembunyikan' : 'Tampilkan';
            button.setAttribute('aria-pressed', String(visible));
            button.setAttribute('aria-label', `${visible ? 'Sembunyikan' : 'Tampilkan'} ${input.id === 'password_confirmation' ? 'ulangi kata sandi' : 'kata sandi'}`);
        });
    });
</script>
@endsection
