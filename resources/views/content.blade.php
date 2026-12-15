@extends('app')

@section('title', 'Produk')

@section('main-content')
<section aria-labelledby="catalogTitle">
    {{-- <div class="relative mb-8 overflow-hidden rounded-[2rem] border border-[#dce7dc] bg-[linear-gradient(115deg,#eaf1e9_0%,#f6f3e9_58%,#f3e7d8_100%)] px-6 py-9 sm:px-10 sm:py-12">
        <div class="pointer-events-none absolute -right-10 -top-24 h-72 w-72 rounded-full border-[36px] border-white/35"></div>
        <div class="pointer-events-none absolute -bottom-28 right-36 h-56 w-56 rounded-full bg-[#d6e4d5]/55 blur-2xl"></div>
        <div class="relative max-w-2xl">
            <p class="mb-3 text-xs font-bold uppercase tracking-[.22em] text-[#397858]">Dagangin · marketplace pilihan</p>
            <h1 id="catalogTitle" class="max-w-xl text-3xl font-extrabold leading-tight tracking-tight text-gray-900 sm:text-4xl lg:text-5xl">
                {{ isset($query) && $query ? 'Hasil pencarian' : 'Temukan kebutuhanmu' }}
            </h1>
            <p class="mt-3 max-w-xl text-base leading-relaxed text-gray-600 sm:text-lg">
                @if(isset($query) && $query)
                    {{ $products->total() }} produk ditemukan untuk “{{ $query }}”.
                @else
                    Temukan barang yang tepat dari penjual lokal, dengan pengalaman belanja yang mudah dan nyaman.
                @endif
            </p>
        </div>
    </div> --}}

    <div class="grid items-start gap-6 lg:grid-cols-[260px_minmax(0,1fr)] xl:grid-cols-[280px_minmax(0,1fr)]">
    <form method="GET" action="{{ route('products.index') }}" class="grid gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-[0_8px_24px_rgba(30,43,35,.04)] sm:grid-cols-2 sm:p-5 lg:sticky lg:top-6 lg:grid-cols-1">
        <h2 class="text-lg font-bold text-gray-900 sm:col-span-2 lg:col-span-1">Filter produk</h2>
        <label class="text-sm font-semibold text-gray-700">Kategori
            <select name="category" class="mt-1 min-h-11 w-full rounded-xl border border-gray-200 bg-white px-3 font-normal">
                <option value="">Semua kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->nama_kategori }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-gray-700">Harga minimum
            <input type="number" name="min_price" min="0" value="{{ request('min_price') }}" class="mt-1 min-h-11 w-full rounded-xl border border-gray-200 px-3 font-normal">
        </label>
        <label class="text-sm font-semibold text-gray-700">Harga maksimum
            <input type="number" name="max_price" min="0" value="{{ request('max_price') }}" class="mt-1 min-h-11 w-full rounded-xl border border-gray-200 px-3 font-normal">
        </label>
        <label class="text-sm font-semibold text-gray-700">Urutkan
            <select name="sort" class="mt-1 min-h-11 w-full rounded-xl border border-gray-200 bg-white px-3 font-normal">
                <option value="relevance" @selected(request('sort', 'relevance') === 'relevance')>Relevansi</option>
                <option value="price_asc" @selected(request('sort') === 'price_asc')>Harga terendah</option>
                <option value="price_desc" @selected(request('sort') === 'price_desc')>Harga tertinggi</option>
                <option value="newest" @selected(request('sort') === 'newest')>Produk terbaru</option>
                <option value="best_selling" @selected(request('sort') === 'best_selling')>Terlaris</option>
            </select>
        </label>
        <div class="flex flex-wrap items-end gap-3 sm:col-span-2 lg:col-span-1">
            <label class="flex min-h-11 items-center gap-2 text-sm font-semibold text-gray-700"><input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock')) class="size-4 rounded border-gray-300">Stok tersedia</label>
            @if($query)<input type="hidden" name="search" value="{{ $query }}">@endif
            <div class="flex w-full gap-2">
                <button class="min-h-11 flex-1 rounded-xl bg-blue-600 px-4 font-bold text-white transition hover:bg-blue-700">Terapkan</button>
                <a href="{{ route('products.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-gray-200 px-3 font-semibold text-gray-700 transition hover:bg-gray-50">Reset</a>
            </div>
        </div>
    </form>

    <div class="min-w-0">
    <nav class="mb-6" aria-label="Pilih kategori produk">
        <h2 class="mb-3 text-sm font-bold text-gray-700">Jelajahi kategori</h2>
        <div class="flex gap-2 overflow-x-auto pb-2">
            <a href="{{ route('products.index', request()->except(['page', 'category'])) }}" @class(['shrink-0 rounded-lg border px-4 py-2 text-sm font-semibold transition', 'border-[#245B45] bg-[#245B45] text-white' => !request('category'), 'border-gray-200 bg-white text-gray-700 hover:border-[#245B45] hover:text-[#245B45]' => request('category')])>Semua produk</a>
            @foreach($categories as $category)
                <a href="{{ route('products.index', array_merge(request()->except(['page', 'category']), ['category' => $category->id])) }}" @class(['shrink-0 rounded-lg border px-4 py-2 text-sm font-semibold transition', 'border-[#245B45] bg-[#245B45] text-white' => (string) request('category') === (string) $category->id, 'border-gray-200 bg-white text-gray-700 hover:border-[#245B45] hover:text-[#245B45]' => (string) request('category') !== (string) $category->id])>{{ $category->nama_kategori }}</a>
            @endforeach
        </div>
    </nav>
    @if($products->count() > 0)
        <div class="mb-4 flex items-end justify-between gap-4">
            <div><p class="text-xs font-bold uppercase tracking-[.18em] text-gray-500">Pilihan untukmu</p><h2 class="mt-1 text-xl font-bold tracking-tight text-gray-900">Produk pilihan</h2></div>
            <p class="text-sm text-gray-600">{{ $products->total() }} produk</p>
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($products as $product)
                <article class="group relative flex overflow-hidden rounded-2xl border border-gray-200/90 bg-white transition duration-200 hover:-translate-y-1 hover:border-[#cbd9ce] hover:shadow-[0_18px_38px_rgba(30,43,35,.10)] sm:flex-col">
                    <a href="{{ route('products.show', $product->id) }}" class="relative block h-32 w-32 shrink-0 overflow-hidden bg-[#f0f1eb] sm:h-56 sm:w-full" aria-label="Lihat {{ $product->nama_produk }}">
                        @if($product->gambar)
                            <img src="{{ '/storage/' . ltrim($product->gambar, '/') }}" alt="{{ $product->nama_produk }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.04]">
                        @else
                            <span class="grid h-full min-h-32 place-items-center text-gray-400 sm:min-h-56" aria-hidden="true">
                                <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                            </span>
                        @endif
                    </a>
                    @auth
                        <form action="{{ route('wishlist.toggle') }}" method="POST" class="absolute right-3 top-3 z-10">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}"><button type="submit" class="grid size-10 place-items-center rounded-full border border-white/70 bg-white/90 text-lg text-blue-700 shadow-sm backdrop-blur transition hover:scale-105" aria-label="{{ $product->is_favorited ? 'Hapus dari favorit' : 'Simpan ke favorit' }}">{{ $product->is_favorited ? '♥' : '♡' }}</button></form>
                    @endauth
                    <div class="flex min-w-0 flex-1 flex-col p-4 sm:p-5">
                        <span class="w-fit rounded-full bg-[#eef5f0] px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-[#286044]">{{ $product->condition === 'used' ? 'Bekas' : 'Baru' }}</span>
                        <a href="{{ route('products.show', $product->id) }}" class="mt-3 line-clamp-2 min-h-12 text-base font-bold leading-snug text-gray-900 transition group-hover:text-blue-700">{{ $product->nama_produk }}</a>
                        <p class="mt-2 text-xl font-extrabold tracking-tight text-blue-700">Rp {{ number_format($product->harga, 0, ',', '.') }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-x-2 text-xs text-gray-600">
                            <span>{{ $product->stok > 0 ? $product->stok . ' tersedia' : 'Stok habis' }}</span><span aria-hidden="true">·</span><span>{{ $product->terjual ?? 0 }} terjual</span>
                        </div>
                        <div class="mt-auto grid gap-2 pt-5">
                            <button type="button" class="quantity-trigger min-h-11 rounded-xl bg-blue-600 px-3 font-bold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-gray-400" data-product-id="{{ $product->id }}" data-product-name="{{ $product->nama_produk }}" data-stock="{{ $product->stok }}" data-action="buy" {{ $product->stok <= 0 ? 'disabled' : '' }}>{{ $product->stok > 0 ? 'Beli sekarang' : 'Stok habis' }}</button>
                            <button type="button" class="quantity-trigger min-h-11 rounded-xl border border-gray-200 px-3 font-bold text-gray-800 transition hover:border-blue-300 hover:bg-blue-50 disabled:cursor-not-allowed disabled:border-gray-400 disabled:text-gray-600" data-product-id="{{ $product->id }}" data-product-name="{{ $product->nama_produk }}" data-stock="{{ $product->stok }}" data-action="add" {{ $product->stok <= 0 ? 'disabled' : '' }}>Tambah ke keranjang</button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-8">{{ $products->links() }}</div>
    @else
        <div class="rounded-2xl border border-gray-200 bg-white px-6 py-14 text-center shadow-sm">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            <h2 class="mt-4 text-xl font-bold">{{ isset($query) && $query ? 'Produk tidak ditemukan' : 'Belum ada produk' }}</h2>
            <p class="mt-2 text-gray-600">{{ isset($query) && $query ? 'Coba kata kunci lain atau lihat seluruh katalog.' : 'Produk baru akan tampil di sini.' }}</p>
            @if(isset($query) && $query)<a href="{{ route('products.index') }}" class="mt-6 inline-flex min-h-11 items-center rounded-xl bg-blue-600 px-5 font-bold text-white hover:bg-blue-700">Lihat semua produk</a>@endif
        </div>
    @endif
    </div>
    </div>
</section>

<div id="quantityModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/55 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="modalTitle" aria-describedby="modalProductName">
    <div class="w-full max-w-md rounded-3xl border border-gray-200 bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between gap-4"><h2 id="modalTitle" class="text-xl font-extrabold">Pilih jumlah</h2><button id="closeQuantityButton" type="button" class="grid h-11 w-11 place-items-center rounded-xl hover:bg-gray-100" aria-label="Tutup pilihan jumlah"><svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button></div>
        <p id="modalProductName" class="mt-2 text-gray-600"></p>
        <label for="quantityInput" class="mt-6 block text-sm font-bold">Jumlah</label>
        <input id="quantityInput" type="number" value="1" min="1" max="1" class="mt-2 min-h-12 w-full rounded-xl border border-gray-200 px-4 text-center text-lg font-bold">
        <p class="mt-2 text-sm text-gray-600">Stok tersedia: <span id="modalStock" class="font-semibold"></span></p>
        <p id="quantityError" class="mt-2 hidden text-sm font-semibold text-red-700" role="alert">Jumlah melebihi stok yang tersedia.</p>
        <div class="mt-6 flex gap-3"><button id="cancelQuantityButton" type="button" class="min-h-12 flex-1 rounded-xl border border-gray-200 font-semibold hover:bg-gray-50">Batal</button><button id="submitQuantityButton" type="button" class="min-h-12 flex-1 rounded-xl bg-blue-600 px-4 font-bold text-white hover:bg-blue-700">Tambahkan</button></div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('quantityModal');
        const title = document.getElementById('modalTitle');
        const productName = document.getElementById('modalProductName');
        const stockLabel = document.getElementById('modalStock');
        const quantityInput = document.getElementById('quantityInput');
        const error = document.getElementById('quantityError');
        const submit = document.getElementById('submitQuantityButton');
        let productId, action, maxStock = 1, opener;
        const closeModal = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); opener?.focus(); };

        document.querySelectorAll('.quantity-trigger').forEach((button) => button.addEventListener('click', () => {
            opener = button; productId = button.dataset.productId; action = button.dataset.action; maxStock = Number(button.dataset.stock);
            title.textContent = action === 'buy' ? 'Beli sekarang' : 'Tambah ke keranjang';
            productName.textContent = button.dataset.productName; stockLabel.textContent = maxStock;
            quantityInput.value = 1; quantityInput.max = maxStock; error.classList.add('hidden');
            submit.textContent = action === 'buy' ? 'Lanjut bayar' : 'Tambahkan';
            modal.classList.remove('hidden'); modal.classList.add('flex'); quantityInput.focus();
        }));

        document.getElementById('closeQuantityButton').addEventListener('click', closeModal);
        document.getElementById('cancelQuantityButton').addEventListener('click', closeModal);
        modal.addEventListener('click', (event) => event.target === modal && closeModal());
        document.addEventListener('keydown', (event) => event.key === 'Escape' && !modal.classList.contains('hidden') && closeModal());
        submit.addEventListener('click', () => {
            const quantity = Number(quantityInput.value);
            if (!Number.isInteger(quantity) || quantity < 1 || quantity > maxStock) { error.classList.remove('hidden'); quantityInput.focus(); return; }
            const form = document.createElement('form'); form.method = 'POST';
            form.action = action === 'buy' ? @json(route('cart.buy-now')) : @json(route('cart.add'));
            Object.entries({ _token: @json(csrf_token()), product_id: productId, quantity }).forEach(([name, value]) => {
                const input = document.createElement('input'); input.type = 'hidden'; input.name = name; input.value = value; form.appendChild(input);
            });
            document.body.appendChild(form); form.submit();
        });
    });
</script>
@endpush
@endsection
