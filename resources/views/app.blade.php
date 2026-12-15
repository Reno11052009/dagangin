@extends('layout')

@section('content')
<div class="flex min-h-screen flex-col overflow-x-hidden bg-[#f7f6f1]">
    @include('header')
    
    <main class="container mx-auto w-full max-w-7xl grow px-4 py-7 sm:px-6 lg:px-8 lg:py-10">
        @yield('main-content')
    </main>
    
    @include('footer')
</div>
@endsection

