@extends('app')

@section('title', $product->nama_produk)

@section('main-content')
<div class="mb-8">
    <a href="{{ route('products.index') }}" class="text-blue-600 hover:text-blue-700 font-semibold flex items-center space-x-2 mb-6">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
        </svg>
        <span>Kembali ke Daftar Produk</span>
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-12">
    <!-- Gambar Produk -->
    <div class="flex flex-col gap-4">
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100">
            <!-- Main Image -->
            <div class="h-96 bg-gray-200 flex items-center justify-center overflow-hidden relative">
                @php
                    $images = $product->images;
                    $mainImage = $product->gambar ?: $images->first()?->image_path;
                @endphp
                
                @if($mainImage)
                    <img id="mainImage" src="{{ '/storage/' . ltrim($mainImage, '/') }}" alt="{{ $product->nama_produk }}" class="w-full h-full object-cover">
                @else
                    <svg class="w-24 h-24 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                @endif
            </div>

            <!-- Thumbnails -->
            @if($images->count() > 0)
                <div class="p-4 bg-white border-t border-gray-100">
                    <div class="flex gap-3 overflow-x-auto pb-2">
                        @foreach($images as $index => $image)
                            <button
                                type="button"
                                class="shrink-0 rounded-lg border-2 p-0 transition-all hover:border-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 {{ $index === 0 ? 'border-blue-500' : 'border-gray-300' }}"
                                aria-label="Tampilkan gambar {{ $index + 1 }} dari {{ $images->count() }}"
                                aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                                onclick="changeImage(@js('/storage/' . ltrim($image->image_path, '/')), this)"
                            >
                                <img
                                    src="{{ '/storage/' . ltrim($image->image_path, '/') }}"
                                    alt=""
                                    class="h-20 w-20 rounded-lg object-cover"
                                >
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <script>
        function changeImage(imageSrc, button) {
            document.getElementById('mainImage').src = imageSrc;
            if (!button) return;
            button.parentElement.querySelectorAll('button').forEach((el) => {
                el.classList.remove('border-blue-500');
                el.classList.add('border-gray-300');
                el.setAttribute('aria-current', 'false');
            });
            button.classList.remove('border-gray-300');
            button.classList.add('border-blue-500');
            button.setAttribute('aria-current', 'true');
        }
    </script>

    <!-- Detail Produk -->
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-4xl font-bold text-gray-800 mb-2">{{ $product->nama_produk }}</h1>
            @if($product->seller)
                <p class="mt-2 text-sm text-gray-600">Toko: <a href="{{ route('sellers.show', $product->seller->id) }}" class="font-bold text-[#245B45] hover:underline">{{ $product->seller->nama_toko }}</a>@if($product->seller->city_name) · {{ $product->seller->city_name }}@endif</p>
            @endif
            @if($product->seller && auth()->id() === $product->seller->user_id)
                <span class="mt-3 inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-4 font-semibold text-gray-600">Ini produk toko Anda</span>
            @elseif($product->seller)
                @auth
                    <a href="{{ route('chat.show', ['contact' => $product->seller->user_id, 'product_id' => $product->id]) }}" class="mt-3 inline-flex min-h-11 items-center rounded-lg border border-blue-600 px-4 font-semibold text-blue-700 hover:bg-blue-50">Chat Penjual</a>
                @else
                    <a href="{{ route('login', ['redirect' => route('chat.show', ['contact' => $product->seller->user_id, 'product_id' => $product->id])]) }}" class="mt-3 inline-flex min-h-11 items-center rounded-lg border border-blue-600 px-4 font-semibold text-blue-700 hover:bg-blue-50">Masuk untuk chat penjual</a>
                @endauth
            @else
                <span class="mt-3 inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-4 font-semibold text-gray-600">Penjual belum terhubung</span>
            @endif
            @auth
                <form action="{{ route('wishlist.toggle') }}" method="POST" class="mt-3">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}"><button class="min-h-11 rounded-lg border border-gray-300 px-4 font-semibold text-blue-700">{{ $product->is_favorited ? '♥ Hapus dari favorit' : '♡ Simpan ke favorit' }}</button></form>
            @endauth
            @if($product->kategori)
                <div class="flex items-center gap-2 mt-3">
                    <span class="text-xs font-semibold uppercase tracking-wide text-gray-500">Kategori:</span>
                    <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-700 font-semibold text-sm">
                        {{ $product->kategori->nama_kategori }}
                    </span>
                </div>
            @endif
            <div class="mt-3 flex items-center gap-2">
                <span class="text-sm font-medium text-gray-600">Kondisi:</span>
                <span class="rounded-full bg-gray-100 px-3 py-1 text-sm font-semibold text-gray-700">{{ $product->condition === 'used' ? 'Bekas' : 'Baru' }}</span>
            </div>
            <div class="flex items-center gap-4 mt-4">
                <span class="text-sm font-medium text-gray-600">Terjual:</span>
                <span class="px-4 py-2 rounded-full bg-blue-100 text-blue-700 font-semibold">
                    {{ $product->terjual ?? 0 }} unit
                </span>
            </div>
        </div>
        <!-- Deskripsi Produk -->
        @if($product->deskripsi)
            <div class="bg-white rounded-xl border border-gray-100 p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-3">Deskripsi Produk</h3>
                <p class="text-gray-600 leading-relaxed whitespace-pre-wrap">{{ $product->deskripsi }}</p>
            </div>
        @endif
        <!-- Info Stok & Harga -->
        @php
            $firstVariant = $product->variants->first();
            $initialPrice = (float) $product->harga + (float) ($firstVariant?->price_adjustment ?? 0);
            $initialStock = $firstVariant ? (int) $firstVariant->stock : (int) $product->stok;
        @endphp
        <div class="bg-gradient-to-r from-blue-50 to-gray-50 rounded-2xl p-8 border border-blue-200">
            <div class="space-y-6">
                @if($product->variants->isNotEmpty())
                    <div>
                        <p class="text-sm font-medium text-gray-600 mb-2">Pilih Varian</p>
                        <div class="flex flex-wrap gap-2" id="variantPicker" role="radiogroup" aria-label="Pilihan varian produk">
                            @foreach($product->variants as $idx => $variant)
                                @php($vPrice = (float) $product->harga + (float) $variant->price_adjustment)
                                <button
                                    type="button"
                                    data-variant-id="{{ $variant->id }}"
                                    data-variant-name="{{ $variant->name }}"
                                    data-variant-price="{{ (int) round($vPrice) }}"
                                    data-variant-stock="{{ (int) $variant->stock }}"
                                    onclick="selectVariant(this)"
                                    class="variant-pill min-h-11 rounded-lg border px-4 py-2 text-sm font-semibold transition-all {{ $idx === 0 ? 'border-[#245B45] bg-[#eef5f0] text-[#245B45]' : 'border-gray-300 bg-white text-gray-800' }}"
                                    aria-checked="{{ $idx === 0 ? 'true' : 'false' }}"
                                    role="radio"
                                >
                                    {{ $variant->name }} · Stok {{ $variant->stock }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div>
                    <p class="text-sm font-medium text-gray-600 mb-2">Stok Tersedia</p>
                    <p id="displayStock" class="text-2xl font-bold {{ $initialStock > 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ $initialStock > 0 ? $initialStock . ' unit' : 'Stok Habis' }}
                    </p>
                </div>
                <div class="border-t border-blue-200 pt-6">
                    <p class="text-sm font-medium text-gray-600 mb-2">Harga</p>
                    <p id="displayPrice" class="text-3xl font-bold text-blue-600">
                        Rp {{ number_format($initialPrice, 0, ',', '.') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Tombol Action -->
        <div class="flex flex-col gap-3">
            <div class="flex gap-3">
                <button 
                    type="button"
                    id="addToCartBtn"
                    onclick="openQuantityModal(@js((string) $product->id), 'add', @js($product->nama_produk), currentProductStock, this)"
                    class="flex-1 bg-blue-600 text-white py-3 px-6 rounded-lg hover:bg-blue-700 transition-all shadow-md hover:shadow-lg font-semibold flex items-center justify-center gap-2 disabled:bg-gray-400 disabled:cursor-not-allowed"
                    {{ $initialStock <= 0 ? 'disabled' : '' }}
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <span id="addToCartLabel">{{ $initialStock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis' }}</span>
                </button>
                <button 
                    type="button"
                    id="buyNowBtn"
                    class="flex-1 bg-green-600 text-white py-3 px-6 rounded-lg hover:bg-green-700 transition-all shadow-md hover:shadow-lg font-semibold flex items-center justify-center gap-2 disabled:bg-gray-400 disabled:cursor-not-allowed"
                    {{ $initialStock <= 0 ? 'disabled' : '' }}
                    onclick="document.getElementById('buyNowForm').requestSubmit()"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                    </svg>
                    <span id="buyNowLabel">{{ $initialStock > 0 ? 'Beli Sekarang' : 'Stok Habis' }}</span>
                </button>
            </div>
            <form id="buyNowForm" action="{{ route('cart.buy-now') }}" method="POST" class="hidden">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="variant_id" id="buyNowVariantId" value="{{ $firstVariant?->id ?? '' }}">
                <input type="hidden" name="quantity" value="1">
            </form>
        </div>

        <!-- Info Tambahan -->
        <div class="bg-white rounded-xl border border-gray-100 p-6 space-y-4">
            <div class="flex items-start gap-3">
                <svg class="w-6 h-6 text-green-500 flex-shrink-0 mt-1" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"></path>
                </svg>
                <div>
                    <p class="font-semibold text-gray-800">Produk dari database</p>
                    <p class="text-sm text-gray-600">Informasi produk sesuai data yang tersimpan di toko.</p>
                </div>
            </div>
            <div class="flex items-start gap-3">
                <svg class="w-6 h-6 text-blue-500 flex-shrink-0 mt-1" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm3.5-9c.83 0 1.5-.67 1.5-1.5S16.33 8 15.5 8 14 8.67 14 9.5s.67 1.5 1.5 1.5zm-7 0c.83 0 1.5-.67 1.5-1.5S9.33 8 8.5 8 7 8.67 7 9.5 7.67 11 8.5 11zm3.5 6.5c2.33 0 4.31-1.46 5.11-3.5H6.89c.8 2.04 2.78 3.5 5.11 3.5z"></path>
                </svg>
                <div>
                    <p class="font-semibold text-gray-800">Belanja aman</p>
                    <p class="text-sm text-gray-600">Periksa nama, harga, dan stok produk sebelum membeli.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<section class="mb-12 rounded-xl border border-gray-200 bg-white p-6" aria-labelledby="reviewsTitle">
    <div class="flex flex-wrap items-baseline justify-between gap-3">
        <h2 id="reviewsTitle" class="text-2xl font-extrabold">Ulasan pembeli</h2>
        <p class="font-semibold text-gray-700">{{ $product->rating_average }} / 5 · {{ $product->rating_count }} ulasan</p>
    </div>
    @if(session('success'))<p class="mt-4 rounded-lg bg-green-50 p-3 text-sm font-semibold text-green-800">{{ session('success') }}</p>@endif
    @if($errors->any())<p class="mt-4 rounded-lg bg-red-50 p-3 text-sm font-semibold text-red-800">{{ $errors->first() }}</p>@endif
    @if($canReview)
        <form action="{{ route('products.reviews.store', $product->id) }}" method="POST" class="mt-5 grid gap-3 rounded-lg bg-gray-50 p-4 sm:grid-cols-[12rem_1fr_auto]">
            @csrf
            <label class="text-sm font-semibold">Rating
                <select name="rating" required class="mt-1 min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3">
                    @for($rating = 5; $rating >= 1; $rating--)
                        <option value="{{ $rating }}" @selected((int) old('rating', $myReview?->rating ?? 5) === $rating)>{{ $rating }} / 5</option>
                    @endfor
                </select>
            </label>
            <label class="text-sm font-semibold">Ulasan
                <textarea name="comment" maxlength="1000" rows="2" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2" placeholder="Bagikan pengalamanmu">{{ old('comment', $myReview?->comment) }}</textarea>
            </label>
            <button class="mt-auto min-h-11 rounded-lg bg-blue-600 px-4 font-bold text-white">{{ $myReview ? 'Perbarui ulasan' : 'Kirim ulasan' }}</button>
        </form>
    @elseif(auth()->check())
        <p class="mt-4 text-sm text-gray-600">Ulasan tersedia setelah pesanan produk ini selesai.</p>
    @else
        <p class="mt-4 text-sm text-gray-600"><a href="{{ route('login') }}" class="font-bold text-blue-700 hover:underline">Masuk</a> untuk melihat akses ulasan setelah pembelian selesai.</p>
    @endif
    <div class="mt-5 divide-y divide-gray-200">
        @php($isProductOwner = auth()->check() && auth()->user()->seller && (int) auth()->user()->seller->id === (int) $product->seller_id)
        @forelse($product->reviews as $review)
            <article class="py-4 first:pt-0">
                <div class="flex flex-wrap items-center justify-between gap-2"><h3 class="font-bold">{{ $review->user?->name ?? 'Pembeli' }}</h3><span class="text-sm font-semibold text-amber-700">{{ $review->rating }} / 5</span></div>
                <p class="mt-1 whitespace-pre-line text-gray-700">{{ $review->comment }}</p>
                <time class="mt-2 block text-xs text-gray-500">{{ $review->created_at->format('d M Y') }}</time>
                @if($review->seller_reply)
                    <div class="mt-3 rounded-lg border border-[#d5e4da] bg-[#eef5f0] p-3 text-sm">
                        <p class="font-bold text-[#245B45]">Balasan {{ $product->seller?->nama_toko ?? 'Penjual' }}</p>
                        <p class="mt-1 whitespace-pre-line text-gray-700">{{ $review->seller_reply }}</p>
                        @if($review->seller_replied_at)<time class="mt-1 block text-xs text-gray-500">{{ $review->seller_replied_at->format('d M Y H:i') }}</time>@endif
                    </div>
                @endif
                @if($isProductOwner)
                    <form action="{{ route('seller.reviews.reply', $review->id) }}" method="POST" class="mt-3 flex flex-wrap gap-2">
                        @csrf
                        <input name="seller_reply" required maxlength="1000" value="{{ old('seller_reply', $review->seller_reply) }}" placeholder="Tulis balasan penjual..." class="min-h-10 flex-1 rounded-lg border border-gray-300 px-3 text-sm">
                        <button class="min-h-10 rounded-lg bg-[#245B45] px-4 text-sm font-bold text-white">{{ $review->seller_reply ? 'Perbarui balasan' : 'Balas' }}</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="border-t border-gray-200 py-4 text-gray-600">Belum ada ulasan untuk produk ini.</p>
        @endforelse
    </div>
</section>

<!-- Produk Terkait -->
@if($relatedProducts->count() > 0)
<div class="mb-12">
    <h2 class="text-2xl font-bold text-gray-800 mb-6">Produk Terkait</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @foreach($relatedProducts as $related)
            <a href="{{ route('products.show', $related->id) }}" class="group bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1 border border-gray-100">
                @if($related->gambar)
                    <div class="w-full h-40 bg-gray-200 overflow-hidden">
                        <img src="{{ '/storage/' . ltrim($related->gambar, '/') }}" alt="{{ $related->nama_produk }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300">
                    </div>
                @else
                    <div class="w-full h-40 bg-gradient-to-br from-blue-100 to-blue-50 flex items-center justify-center">
                        <svg class="w-12 h-12 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                @endif
                <div class="p-4">
                    <h3 class="text-lg font-bold text-gray-800 mb-2 group-hover:text-blue-600 transition-colors">{{ $related->nama_produk }}</h3>
                    <div class="flex items-center justify-between">
                        <span class="text-lg font-bold text-blue-600">
                            Rp {{ number_format($related->harga, 0, ',', '.') }}
                        </span>
                        <span class="text-xs font-semibold {{ $related->stok > 0 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }} px-2 py-1 rounded-full">
                            {{ $related->stok > 0 ? 'Ada' : 'Habis' }}
                        </span>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</div>
@endif

<div id="quantityModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black bg-opacity-50 p-4" role="dialog" aria-modal="true" aria-labelledby="modalTitle" aria-describedby="modalProductName">
    <div class="w-full max-w-md rounded-[14px] border border-gray-300 bg-white p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-gray-800" id="modalTitle">Pilih Jumlah</h3>
            <button type="button" onclick="closeQuantityModal()" class="grid h-11 w-11 place-items-center text-gray-600 hover:bg-gray-100" aria-label="Tutup pilihan jumlah">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        <p class="text-gray-600 mb-4" id="modalProductName"></p>
        <div class="mb-6">
            <label for="quantityInput" class="block text-sm font-medium text-gray-700 mb-2">Jumlah:</label>
            <input 
                type="number" 
                id="quantityInput" 
                value="1" 
                min="1" 
                max="1"
                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-center text-lg font-semibold"
            >
            <p class="text-xs text-gray-500 mt-2">Stok tersedia: <span id="modalStock" class="font-semibold"></span></p>
            <p id="quantityError" class="mt-2 hidden text-sm font-semibold text-red-600" role="alert"></p>
        </div>
        <div class="flex gap-3">
            <button 
                type="button"
                onclick="closeQuantityModal()" 
                class="flex-1 bg-gray-200 text-gray-700 py-3 px-4 rounded-xl hover:bg-gray-300 transition-all font-semibold"
            >
                Batal
            </button>
            <button 
                type="button"
                onclick="submitQuantity()" 
                id="submitQuantityBtn"
                class="flex-1 bg-blue-600 text-white py-3 px-4 rounded-xl hover:bg-blue-700 transition-all shadow-md hover:shadow-lg font-semibold"
            >
                Tambah ke Keranjang
            </button>
        </div>
    </div>
</div>

<script>
    let currentProductId = null;
    let currentVariantId = @js($firstVariant?->id);
    let currentProductStock = {{ $initialStock }};
    let currentAction = 'add';
    let currentMaxStock = {{ $initialStock }};
    let modalOpener = null;

    function selectVariant(button) {
        currentVariantId = button.dataset.variantId || null;
        currentProductStock = parseInt(button.dataset.variantStock || '0', 10);
        const price = parseInt(button.dataset.variantPrice || '0', 10);

        document.querySelectorAll('.variant-pill').forEach((el) => {
            el.classList.remove('border-[#245B45]', 'bg-[#eef5f0]', 'text-[#245B45]');
            el.classList.add('border-gray-300', 'bg-white', 'text-gray-800');
            el.setAttribute('aria-checked', 'false');
        });
        button.classList.remove('border-gray-300', 'bg-white', 'text-gray-800');
        button.classList.add('border-[#245B45]', 'bg-[#eef5f0]', 'text-[#245B45]');
        button.setAttribute('aria-checked', 'true');

        document.getElementById('displayPrice').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(price);
        const stockEl = document.getElementById('displayStock');
        stockEl.textContent = currentProductStock > 0 ? `${currentProductStock} unit` : 'Stok Habis';
        stockEl.className = `text-2xl font-bold ${currentProductStock > 0 ? 'text-green-600' : 'text-red-600'}`;

        const addBtn = document.getElementById('addToCartBtn');
        const buyBtn = document.getElementById('buyNowBtn');
        addBtn.disabled = currentProductStock <= 0;
        buyBtn.disabled = currentProductStock <= 0;
        document.getElementById('addToCartLabel').textContent = currentProductStock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis';
        document.getElementById('buyNowLabel').textContent = currentProductStock > 0 ? 'Beli Sekarang' : 'Stok Habis';
        document.getElementById('buyNowVariantId').value = currentVariantId || '';
    }

    function openQuantityModal(productId, action, productName, maxStock, opener) {
        currentProductId = productId;
        currentAction = action;
        currentMaxStock = maxStock;
        modalOpener = opener;
        
        document.getElementById('modalProductName').textContent = productName;
        document.getElementById('modalStock').textContent = maxStock;
        document.getElementById('quantityInput').value = 1;
        document.getElementById('quantityInput').max = maxStock;
        
        const modal = document.getElementById('quantityModal');
        const submitBtn = document.getElementById('submitQuantityBtn');
        
        if (action === 'buy') {
            document.getElementById('modalTitle').textContent = 'Beli Sekarang';
            submitBtn.textContent = 'Beli Sekarang';
            submitBtn.className = 'flex-1 bg-green-600 text-white py-3 px-4 rounded-xl hover:bg-green-700 transition-all shadow-md hover:shadow-lg font-semibold';
        } else {
            document.getElementById('modalTitle').textContent = 'Tambah ke Keranjang';
            submitBtn.textContent = 'Tambah ke Keranjang';
            submitBtn.className = 'flex-1 bg-blue-600 text-white py-3 px-4 rounded-xl hover:bg-blue-700 transition-all shadow-md hover:shadow-lg font-semibold';
        }
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.getElementById('quantityInput').focus();
    }

    function closeQuantityModal() {
        const modal = document.getElementById('quantityModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.getElementById('quantityError').classList.add('hidden');
        modalOpener?.focus();
    }

    function submitQuantity() {
        const quantity = parseInt(document.getElementById('quantityInput').value);
        const errorEl = document.getElementById('quantityError');

        if (quantity < 1 || quantity > currentMaxStock) {
            errorEl.textContent = `Masukkan jumlah antara 1 dan ${currentMaxStock}.`;
            errorEl.classList.remove('hidden');
            return;
        }
        errorEl.classList.add('hidden');

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = currentAction === 'buy' ? '{{ route("cart.buy-now") }}' : '{{ route("cart.add") }}';
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        form.appendChild(csrfToken);
        
        const productIdInput = document.createElement('input');
        productIdInput.type = 'hidden';
        productIdInput.name = 'product_id';
        productIdInput.value = currentProductId;
        form.appendChild(productIdInput);

        if (currentVariantId) {
            const variantInput = document.createElement('input');
            variantInput.type = 'hidden';
            variantInput.name = 'variant_id';
            variantInput.value = currentVariantId;
            form.appendChild(variantInput);
        }

        const quantityInput = document.createElement('input');
        quantityInput.type = 'hidden';
        quantityInput.name = 'quantity';
        quantityInput.value = quantity;
        form.appendChild(quantityInput);
        
        document.body.appendChild(form);
        form.submit();
    }

    document.getElementById('quantityModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeQuantityModal();
        }
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !document.getElementById('quantityModal').classList.contains('hidden')) {
            closeQuantityModal();
        }
    });
</script>

@endsection
