<header class="sticky top-0 z-40 border-b border-[#e4e4db] bg-[#FFFCF5]">
    <nav class="container mx-auto px-4 py-3 lg:px-6" aria-label="Navigasi utama">
        <div class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3">
            <button id="sitebarToggle" type="button" class="grid h-11 w-11 place-items-center rounded-lg border border-[#d5d4ca] bg-white text-[#243128] hover:bg-[#f2f0e9]" aria-label="Buka menu" aria-controls="sitebar" aria-expanded="false">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
            </button>
            <a href="{{ route('products.index') }}" class="inline-flex min-h-11 min-w-0 items-center gap-2 text-[#245B45] sm:gap-3">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-[14px] bg-[#245B45] text-white" aria-hidden="true">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 0 0-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                </span>
                <span class="hidden truncate text-xl font-extrabold sm:block">Dagangin</span>
            </a>
            <div class="flex items-center justify-end gap-2">
                @auth
                    <div class="relative" id="notificationMenuRoot">
                        <a id="notificationButton" href="{{ route('notifications.index') }}" class="relative grid h-11 w-11 place-items-center rounded-lg border border-[#d5d4ca] bg-white text-[#243128] hover:bg-[#f2f0e9]" aria-haspopup="dialog" aria-controls="notificationPopup" aria-expanded="false" aria-label="Notifikasi{{ auth()->user()->unreadNotifications()->count() ? ', '.auth()->user()->unreadNotifications()->count().' belum dibaca' : '' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0" /></svg>
                            @if(auth()->user()->unreadNotifications()->count())<span class="absolute -right-1 -top-1 grid min-h-5 min-w-5 place-items-center rounded-full bg-[#A6492D] px-1 text-xs font-bold text-white" aria-hidden="true">{{ auth()->user()->unreadNotifications()->count() }}</span>@endif
                        </a>
                        <section id="notificationPopup" class="absolute right-0 top-full z-50 mt-2 hidden w-[min(22rem,calc(100vw-1.5rem))] overflow-hidden rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5]" role="dialog" aria-labelledby="notificationPopupTitle" tabindex="-1">
                            <div class="flex items-center justify-between border-b border-[#e4e4db] px-4 py-3"><h2 id="notificationPopupTitle" class="font-bold text-[#243128]">Notifikasi terbaru</h2><span class="text-xs text-[#526359]">{{ auth()->user()->unreadNotifications()->count() }} belum dibaca</span></div>
                            <div class="max-h-80 divide-y divide-[#e4e4db] overflow-y-auto">
                                @forelse(auth()->user()->notifications()->latest()->take(5)->get() as $notification)
                                    <div class="px-4 py-3 {{ $notification->read_at ? '' : 'bg-[#eef5f0]' }}"><p class="text-sm font-bold text-[#243128]">{{ $notification->data['title'] ?? 'Notifikasi' }}</p><p class="mt-1 line-clamp-2 text-sm text-[#526359]">{{ $notification->data['message'] ?? '' }}</p><time class="mt-1 block text-xs text-[#667168]">{{ $notification->created_at->diffForHumans() }}</time></div>
                                @empty
                                    <p class="px-4 py-8 text-center text-sm text-[#526359]">Belum ada notifikasi.</p>
                                @endforelse
                            </div>
                            <a href="{{ route('notifications.index') }}" class="flex min-h-11 items-center justify-center border-t border-[#e4e4db] px-4 text-sm font-bold text-[#245B45] hover:bg-[#eef5f0]">Lihat semua notifikasi</a>
                        </section>
                    </div>
                @endauth
                <div class="relative" id="cartMenuRoot">
                    @php($headerCart = $webCart ?? session('cart', []))
                    <a id="cartButton" href="{{ route('cart.show') }}" class="relative inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-lg border border-[#d5d4ca] bg-white px-3 text-[#243128] hover:bg-[#f2f0e9]" aria-haspopup="dialog" aria-controls="cartPopup" aria-expanded="false" aria-label="Keranjang{{ count($headerCart) > 0 ? ', '.count($headerCart).' jenis produk' : '' }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13 5.4 5M7 13l-2.3 2.3c-.63.63-.18 1.7.71 1.7H17m0 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-8 2a2 2 0 1 1-4 0 2 2 0 0 1 4 0z" /></svg>
                        <span class="hidden md:inline">Keranjang</span>
                        @if(count($headerCart) > 0)<span class="grid min-h-5 min-w-5 place-items-center rounded-full bg-[#A6492D] px-1 text-xs font-bold text-white" aria-hidden="true">{{ count($headerCart) }}</span>@endif
                    </a>
                    <section id="cartPopup" class="fixed inset-x-3 bottom-3 top-20 z-50 hidden flex-col overflow-hidden rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5] md:absolute md:inset-auto md:right-0 md:top-full md:mt-2 md:max-h-[70vh] md:w-96" role="dialog" aria-modal="true" aria-labelledby="cartTitle" tabindex="-1">
                        <div class="flex items-center justify-between border-b border-[#e4e4db] px-4 py-3">
                            <h2 id="cartTitle" class="text-lg font-bold text-[#243128]">Keranjang belanja</h2>
                            <button id="closeCartButton" type="button" class="grid h-11 w-11 place-items-center rounded-lg text-[#243128] hover:bg-[#f2f0e9]" aria-label="Tutup keranjang"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" /></svg></button>
                        </div>
                        <div class="flex-1 overflow-y-auto p-4">
                            @if(count($headerCart) > 0)
                                @php($total = 0)
                                <ul class="divide-y divide-[#e4e4db]">
                                    @foreach($headerCart as $id => $item)
                                        @php($subtotal = $item['harga'] * $item['quantity'])
                                        @php($total += $subtotal)
                                        <li class="py-4 first:pt-0">
                                            <div class="flex items-start gap-3"><div class="min-w-0 flex-1"><h3 class="font-semibold text-[#243128]">{{ $item['nama_produk'] }}</h3><p class="mt-1 text-sm text-[#526359]">Rp {{ number_format($item['harga'], 0, ',', '.') }}</p></div><form action="{{ route('cart.remove', $id) }}" method="POST">@csrf @method('DELETE')<button type="submit" class="grid h-11 w-11 place-items-center rounded-lg text-red-700 hover:bg-red-50" aria-label="Hapus {{ $item['nama_produk'] }}"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 7-.87 12.14A2 2 0 0 1 16.14 21H7.86a2 2 0 0 1-1.99-1.86L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16" /></svg></button></form></div>
                                            <div class="mt-3 flex items-center justify-between gap-3"><form action="{{ route('cart.update', $id) }}" method="POST" class="flex items-center gap-2">@csrf @method('PUT')<label for="cart-quantity-{{ $id }}" class="text-sm text-[#3d4940]">Jumlah</label><input id="cart-quantity-{{ $id }}" type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="{{ $item['stok'] }}" class="h-11 w-20 rounded-lg border border-[#d5d4ca] px-2 text-center" onchange="this.form.submit()"></form><p class="font-semibold text-[#243128]">Rp {{ number_format($subtotal, 0, ',', '.') }}</p></div>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="grid min-h-56 place-items-center text-center"><div><p class="font-semibold text-[#243128]">Keranjang masih kosong</p><p class="mt-1 text-sm text-[#526359]">Pilih produk yang kamu butuhkan.</p><a href="{{ route('products.index') }}" class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-[#245B45] px-4 font-bold text-white hover:bg-[#1d4935]">Cari produk</a></div></div>
                            @endif
                        </div>
                        @if(count($headerCart) > 0)
                            <div class="border-t border-[#e4e4db] bg-[#f7f6f1] p-4"><div class="mb-4 flex items-center justify-between gap-4"><span class="font-semibold">Total sementara</span><span class="text-lg font-extrabold text-[#245B45]">Rp {{ number_format($total, 0, ',', '.') }}</span></div><a href="{{ route('checkout.show') }}" class="flex min-h-12 w-full items-center justify-center rounded-lg bg-[#245B45] px-4 font-bold text-white hover:bg-[#1d4935]">Lanjut ke checkout</a></div>
                        @endif
                    </section>
                </div>
                <div class="relative" id="profileMenuRoot">
                    <button id="profileMenuToggle" type="button" class="grid h-11 w-11 place-items-center overflow-hidden rounded-full border border-[#d5d4ca] bg-[#eef5f0] text-sm font-bold text-[#245B45] hover:ring-2 hover:ring-[#91b6a0]" aria-label="Menu akun" aria-haspopup="true" aria-expanded="false" aria-controls="profileMenu">
                        @auth @if(auth()->user()->avatar_url)<img src="{{ auth()->user()->avatar_url }}" alt="" class="h-full w-full object-cover">@else{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}@endif @else<svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 21a8 8 0 1 0-16 0m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8z" /></svg>@endauth
                    </button>
                    <div id="profileMenu" class="absolute right-0 top-full z-50 mt-2 hidden w-64 overflow-hidden rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5] p-2" role="menu" aria-labelledby="profileMenuToggle">
                        @auth
                            <div class="border-b border-[#e4e4db] px-3 py-3"><p class="truncate font-bold text-[#243128]">{{ auth()->user()->name }}</p><p class="truncate text-sm text-[#526359]">{{ auth()->user()->email }}</p></div>
                            <a href="{{ route('account.show') }}" role="menuitem" class="mt-2 flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-[#3d4940] hover:bg-[#eef5f0]">Informasi akun</a>
                            @if(auth()->user()->seller)<a href="{{ route('seller.dashboard') }}" role="menuitem" class="flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-[#3d4940] hover:bg-[#eef5f0]">Kelola toko</a>@endif
                            <form action="{{ route('logout') }}" method="POST" class="mt-1 border-t border-[#e4e4db] pt-1">@csrf<button type="submit" role="menuitem" class="flex min-h-11 w-full items-center rounded-lg px-3 text-left text-sm font-semibold text-red-700 hover:bg-red-50">Keluar</button></form>
                        @else
                            <div class="px-3 py-3"><p class="font-bold text-[#243128]">Selamat datang</p><p class="mt-1 text-sm text-[#526359]">Masuk untuk mengelola pesanan dan menyimpan produk.</p></div>
                            <a href="{{ route('login') }}" role="menuitem" class="mt-1 flex min-h-11 items-center justify-center rounded-lg bg-[#245B45] px-3 text-sm font-bold text-white hover:bg-[#1d4935]">Masuk</a>
                            <a href="{{ route('register') }}" role="menuitem" class="mt-2 flex min-h-11 items-center justify-center rounded-lg border border-[#d5d4ca] px-3 text-sm font-bold text-[#243128] hover:bg-[#f2f0e9]">Buat akun</a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
        @if(request()->routeIs('products.index', 'products.show'))
        <div class="relative mt-3">
            <form action="{{ route('products.index') }}" method="GET" id="searchForm" role="search">
                <label for="searchInput" class="sr-only">Cari produk</label>
                <div class="relative"><svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-6-6m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0z" /></svg><input type="search" name="search" id="searchInput" value="{{ request('search') }}" placeholder="Cari nama produk atau kategori" autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="suggestionsList" aria-expanded="false" class="min-h-11 w-full rounded-lg border border-[#d5d4ca] bg-white py-2.5 pl-10 pr-4 text-[#243128] placeholder:text-[#667168]"></div>
            </form>
            <div id="suggestionsDropdown" class="absolute top-full z-50 mt-2 hidden w-full overflow-hidden rounded-xl border border-[#e4e4db] bg-[#FFFCF5]" role="presentation"><div id="suggestionsList" class="max-h-64 overflow-y-auto py-1" role="listbox" aria-label="Saran produk"></div><p id="searchStatus" class="sr-only" aria-live="polite"></p></div>
        </div>
        @endif
    </nav>
</header>

<div id="sitebarBackdrop" class="fixed inset-0 z-40 hidden bg-black/40" aria-hidden="true"></div>
<aside id="sitebar" class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] -translate-x-full flex-col border-r border-[#e4e4db] bg-[#FFFCF5] transition-transform duration-200" aria-label="Menu situs" aria-hidden="true">
    <div class="flex min-h-16 items-center justify-between border-b border-[#e4e4db] px-5"><span class="text-lg font-extrabold text-[#243128]">Menu</span><button id="sitebarClose" type="button" class="grid h-11 w-11 place-items-center rounded-lg text-[#243128] hover:bg-[#f2f0e9]" aria-label="Tutup menu"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" /></svg></button></div>
    <nav class="flex-1 overflow-y-auto p-4" aria-label="Menu utama"><div class="space-y-1">
        <a href="{{ route('products.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-[#243128] hover:bg-[#eef5f0] hover:text-[#245B45]"><svg class="h-5 w-5 shrink-0 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m3 9 9-6 9 6v10a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2z" /></svg><span>Produk</span></a>
        @auth
            <a href="{{ route('account.show') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-[#243128] hover:bg-[#eef5f0] hover:text-[#245B45]"><svg class="h-5 w-5 shrink-0 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 21a8 8 0 1 0-16 0m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8z" /></svg><span>Informasi akun</span></a>
            <a href="{{ route('chat.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-[#243128] hover:bg-[#eef5f0] hover:text-[#245B45]"><svg class="h-5 w-5 shrink-0 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 11.5a8.5 8.5 0 0 1-12.3 7.6L3 21l1.9-5.7A8.5 8.5 0 1 1 21 11.5Z" /></svg><span>Pesan</span></a>
            <a href="{{ route('notifications.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-[#243128] hover:bg-[#eef5f0] hover:text-[#245B45]"><svg class="h-5 w-5 shrink-0 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0" /></svg><span>Notifikasi</span>@if(auth()->user()->unreadNotifications()->count())<span class="ml-auto rounded-full bg-[#A6492D] px-2 py-0.5 text-xs font-bold text-white">{{ auth()->user()->unreadNotifications()->count() }}</span>@endif</a>
            <a href="{{ route('orders.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-[#243128] hover:bg-[#eef5f0] hover:text-[#245B45]"><svg class="h-5 w-5 shrink-0 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 4h14v17l-7-4-7 4V4Zm4 5h6m-6 4h6" /></svg><span>Pesanan</span></a>
            <a href="{{ route('wishlist.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-[#243128] hover:bg-[#eef5f0] hover:text-[#245B45]"><svg class="h-5 w-5 shrink-0 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z" /></svg><span>Favorit</span></a>
            @if(auth()->user()->seller)<a href="{{ route('seller.dashboard') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-[#243128] hover:bg-[#eef5f0] hover:text-[#245B45]"><svg class="h-5 w-5 shrink-0 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18l-1.5 11h-15L3 10Zm2-6h14l2 6H3l2-6Zm4 10v7m6-7v7" /></svg><span>Kelola toko</span></a>@else<a href="{{ route('seller.register') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-[#243128] hover:bg-[#eef5f0] hover:text-[#245B45]"><svg class="h-5 w-5 shrink-0 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18l-1.5 11h-15L3 10Zm2-6h14l2 6H3l2-6Zm7 7v8m-4-4h8" /></svg><span>Daftar menjadi penjual</span></a>@endif
            @if(auth()->user()->is_admin)<a href="{{ route('admin.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-[#243128] hover:bg-[#eef5f0] hover:text-[#245B45]"><svg class="h-5 w-5 shrink-0 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3 4 6v5c0 5 3.4 8.4 8 10 4.6-1.6 8-5 8-10V6l-8-3Zm-3 9 2 2 4-4" /></svg><span>Panel admin</span></a>@endif
            <form action="{{ route('logout') }}" method="POST" class="mt-3 border-t border-[#e4e4db] pt-3">@csrf<button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-left font-semibold text-red-700 hover:bg-red-50"><svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7" /></svg><span>Keluar</span></button></form>
        @else
            <a href="{{ route('login') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-[#243128] hover:bg-[#eef5f0] hover:text-[#245B45]"><svg class="h-5 w-5 shrink-0 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7" /></svg><span>Masuk</span></a>
            <a href="{{ route('register') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-[#243128] hover:bg-[#eef5f0] hover:text-[#245B45]"><svg class="h-5 w-5 shrink-0 text-[#526359]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m7-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13-1v6m-3-3h6" /></svg><span>Buat akun</span></a>
        @endauth
    </div></nav>
</aside>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const sitebar = document.getElementById('sitebar');
    const sitebarToggle = document.getElementById('sitebarToggle');
    const sitebarBackdrop = document.getElementById('sitebarBackdrop');
    const sitebarClose = document.getElementById('sitebarClose');
    const cartButton = document.getElementById('cartButton');
    const cartMenuRoot = document.getElementById('cartMenuRoot');
    const cartPopup = document.getElementById('cartPopup');
    const closeCartButton = document.getElementById('closeCartButton');
    const notificationButton = document.getElementById('notificationButton');
    const notificationMenuRoot = document.getElementById('notificationMenuRoot');
    const notificationPopup = document.getElementById('notificationPopup');
    const profileMenuRoot = document.getElementById('profileMenuRoot');
    const profileMenuToggle = document.getElementById('profileMenuToggle');
    const profileMenu = document.getElementById('profileMenu');
    const searchInput = document.getElementById('searchInput');
    const searchForm = document.getElementById('searchForm');
    const suggestionsDropdown = document.getElementById('suggestionsDropdown');
    const suggestionsList = document.getElementById('suggestionsList');
    const searchStatus = document.getElementById('searchStatus');
    let debounceTimer;
    let activeSuggestion = -1;

    const closeProfileMenu = (restoreFocus = false) => {
        profileMenu.classList.add('hidden');
        profileMenuToggle.setAttribute('aria-expanded', 'false');
        if (restoreFocus) profileMenuToggle.focus();
    };
    profileMenuToggle.addEventListener('click', () => {
        const opening = profileMenu.classList.contains('hidden');
        profileMenu.classList.toggle('hidden', !opening);
        profileMenuToggle.setAttribute('aria-expanded', String(opening));
    });

    const closeSitebar = (restoreFocus = true) => {
        sitebar.classList.add('-translate-x-full');
        sitebarBackdrop.classList.add('hidden');
        sitebar.setAttribute('aria-hidden', 'true');
        sitebarToggle.setAttribute('aria-expanded', 'false');
        if (restoreFocus) sitebarToggle.focus();
    };
    sitebarToggle.addEventListener('click', () => {
        sitebar.classList.remove('-translate-x-full');
        sitebarBackdrop.classList.remove('hidden');
        sitebar.setAttribute('aria-hidden', 'false');
        sitebarToggle.setAttribute('aria-expanded', 'true');
        sitebarClose.focus();
    });
    sitebarClose.addEventListener('click', () => closeSitebar());
    sitebarBackdrop.addEventListener('click', () => closeSitebar());
    sitebar.querySelectorAll('a').forEach(link => link.addEventListener('click', () => closeSitebar(false)));

    const closeCart = (restoreFocus = true) => {
        cartPopup.classList.add('hidden');
        cartPopup.classList.remove('flex');
        cartButton.setAttribute('aria-expanded', 'false');
        if (restoreFocus) cartButton.focus();
    };
    let cartHoverTimer;
    const openCartPreview = () => {
        clearTimeout(cartHoverTimer);
        cartPopup.classList.remove('hidden');
        cartPopup.classList.add('flex');
        cartButton.setAttribute('aria-expanded', 'true');
    };
    cartMenuRoot.addEventListener('mouseenter', openCartPreview);
    cartMenuRoot.addEventListener('mouseleave', () => {
        cartHoverTimer = setTimeout(() => closeCart(false), 180);
    });
    cartButton.addEventListener('focus', openCartPreview);
    closeCartButton.addEventListener('click', () => closeCart());

    if (notificationButton && notificationMenuRoot && notificationPopup) {
        let notificationHoverTimer;
        const closeNotificationPreview = () => {
            notificationPopup.classList.add('hidden');
            notificationButton.setAttribute('aria-expanded', 'false');
        };
        const openNotificationPreview = () => {
            clearTimeout(notificationHoverTimer);
            notificationPopup.classList.remove('hidden');
            notificationButton.setAttribute('aria-expanded', 'true');
        };
        notificationMenuRoot.addEventListener('mouseenter', openNotificationPreview);
        notificationMenuRoot.addEventListener('mouseleave', () => {
            notificationHoverTimer = setTimeout(closeNotificationPreview, 180);
        });
        notificationButton.addEventListener('focus', openNotificationPreview);
        document.addEventListener('click', event => {
            if (!notificationMenuRoot.contains(event.target)) closeNotificationPreview();
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeNotificationPreview();
        });
    }

    const closeSuggestions = () => {
        suggestionsDropdown.classList.add('hidden');
        searchInput.setAttribute('aria-expanded', 'false');
        searchInput.removeAttribute('aria-activedescendant');
        activeSuggestion = -1;
    };
    const chooseSuggestion = product => {
        searchInput.value = product.nama_produk;
        closeSuggestions();
        searchForm.submit();
    };
    const showSuggestions = products => {
        suggestionsList.replaceChildren();
        activeSuggestion = -1;
        if (!products.length) {
            const empty = document.createElement('p');
            empty.className = 'px-4 py-3 text-sm text-[#526359]';
            empty.textContent = 'Produk tidak ditemukan.';
            suggestionsList.append(empty);
        } else {
            products.forEach((product, index) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.id = `suggestion-${index}`;
                option.setAttribute('role', 'option');
                option.className = 'block min-h-11 w-full px-4 py-2 text-left hover:bg-[#eef5f0] focus:bg-[#eef5f0]';
                option.textContent = product.nama_produk;
                option.addEventListener('click', () => chooseSuggestion(product));
                suggestionsList.append(option);
            });
        }
        suggestionsDropdown.classList.remove('hidden');
        searchInput.setAttribute('aria-expanded', 'true');
        searchStatus.textContent = `${products.length} saran tersedia.`;
    };
    searchInput.addEventListener('input', event => {
        clearTimeout(debounceTimer);
        const query = event.target.value.trim();
        if (query.length < 2) return closeSuggestions();
        debounceTimer = setTimeout(async () => {
            try {
                const response = await fetch(`{{ route('products.autocomplete') }}?q=${encodeURIComponent(query)}`, {headers: {Accept: 'application/json'}});
                if (!response.ok) throw new Error('Pencarian gagal');
                showSuggestions(await response.json());
            } catch (_) {
                closeSuggestions();
                searchStatus.textContent = 'Saran produk belum dapat dimuat.';
            }
        }, 250);
    });
    searchInput.addEventListener('keydown', event => {
        const options = [...suggestionsList.querySelectorAll('[role="option"]')];
        if (event.key === 'Escape') closeSuggestions();
        if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && options.length) {
            event.preventDefault();
            activeSuggestion = event.key === 'ArrowDown' ? (activeSuggestion + 1) % options.length : (activeSuggestion - 1 + options.length) % options.length;
            options.forEach((option, index) => option.setAttribute('aria-selected', String(index === activeSuggestion)));
            searchInput.setAttribute('aria-activedescendant', options[activeSuggestion].id);
        }
        if (event.key === 'Enter' && activeSuggestion >= 0) {
            event.preventDefault();
            options[activeSuggestion].click();
        }
    });
    document.addEventListener('click', event => {
        if (!profileMenuRoot.contains(event.target)) closeProfileMenu();
        if (!cartButton.contains(event.target) && !cartPopup.contains(event.target) && !cartPopup.classList.contains('hidden')) closeCart(false);
        if (!searchInput.contains(event.target) && !suggestionsDropdown.contains(event.target)) closeSuggestions();
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        if (!profileMenu.classList.contains('hidden')) closeProfileMenu(true);
        if (!sitebar.classList.contains('-translate-x-full')) closeSitebar();
        if (!cartPopup.classList.contains('hidden')) closeCart();
    });
});
</script>
@endpush
