<footer class="mt-auto border-t border-[#e4e4db] bg-[#FFFCF5]">
    <div class="container mx-auto flex flex-col gap-3 px-4 py-5 sm:flex-row sm:items-center sm:justify-between lg:px-6">
        <p class="text-sm text-[#526359]">&copy; {{ date('Y') }} <span class="font-semibold text-[#243128]">Dagangin</span></p>
        <nav class="flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-[#245B45]" aria-label="Tautan bantuan">
            <a href="{{ route('products.index') }}" class="min-h-11 inline-flex items-center hover:underline">Katalog</a>
            @auth<a href="{{ route('orders.index') }}" class="min-h-11 inline-flex items-center hover:underline">Pesanan saya</a>@else<a href="{{ route('login') }}" class="min-h-11 inline-flex items-center hover:underline">Masuk</a>@endauth
        </nav>
    </div>
</footer>
