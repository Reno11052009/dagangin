<form action="{{ $product->exists ? route('seller.products.update', $product->id) : route('seller.products.store') }}" method="POST" enctype="multipart/form-data" class="mt-7 space-y-5">
    @csrf
    @if($product->exists) @method('PUT') @endif
    <div><label for="nama_produk" class="mb-1 block font-semibold">Nama Produk</label><input id="nama_produk" name="nama_produk" required maxlength="255" value="{{ old('nama_produk', $product->nama_produk) }}" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">@error('nama_produk')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
    <div><label for="deskripsi" class="mb-1 block font-semibold">Deskripsi</label><textarea id="deskripsi" name="deskripsi" rows="4" class="w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('deskripsi', $product->deskripsi) }}</textarea>@error('deskripsi')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
    <div><label for="condition" class="mb-1 block font-semibold">Kondisi produk</label><select id="condition" name="condition" required class="min-h-11 w-full rounded-lg border border-gray-300 px-3"><option value="new" @selected(old('condition', $product->condition ?? 'new') === 'new')>Baru</option><option value="used" @selected(old('condition', $product->condition ?? 'new') === 'used')>Bekas</option></select>@error('condition')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div><label for="harga" class="mb-1 block font-semibold">Harga (Rp)</label><input id="harga" name="harga" type="number" min="0" step="1" required value="{{ old('harga', $product->harga) }}" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">@error('harga')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="stok" class="mb-1 block font-semibold">Stok</label><input id="stok" name="stok" type="number" min="0" required value="{{ old('stok', $product->stok ?? 0) }}" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">@error('stok')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="berat" class="mb-1 block font-semibold">Berat (gram)</label><input id="berat" name="berat" type="number" min="1" max="100000" required value="{{ old('berat', $product->berat ?? 1000) }}" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">@error('berat')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="kategori_id" class="mb-1 block font-semibold">Kategori</label><div class="flex gap-2"><select id="kategori_id" name="kategori_id" class="min-h-11 min-w-0 flex-1 rounded-lg border border-gray-300 px-3"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('kategori_id', session('category_created', $product->kategori_id)) == $category->id)>{{ $category->nama_kategori }}</option>@endforeach</select>@if($categoryManagerEnabled ?? false)<button type="button" id="manageCategoriesButton" class="min-h-11 rounded-lg border border-blue-600 px-3 font-semibold text-blue-700">Kelola</button>@endif</div>@error('kategori_id')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
    </div>
    <div><label for="gambar" class="mb-1 block font-semibold">Foto Utama Produk</label><input id="gambar" name="gambar" type="file" accept="image/jpeg,image/png,image/webp" class="block min-h-11 w-full rounded-lg border border-gray-300 p-2"><p class="mt-1 text-sm text-gray-600">Opsional. JPG, PNG, atau WebP, maksimal 2 MB.</p>@if($product->gambar)<img src="{{ '/storage/' . ltrim($product->gambar, '/') }}" alt="Foto utama {{ $product->nama_produk }}" class="mt-3 h-28 rounded-lg object-cover">@endif @error('gambar')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
    <div><label for="images" class="mb-1 block font-semibold">Foto Galeri (maksimal 6 gambar)</label><input id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple class="block min-h-11 w-full rounded-lg border border-gray-300 p-2"><p class="mt-1 text-sm text-gray-600">Pilih beberapa gambar sekaligus. Setiap gambar maksimal 2 MB.</p>@foreach($errors->get('images.*') as $messages)@foreach($messages as $message)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@endforeach @endforeach @if($product->exists && $product->images->isNotEmpty())<div class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-6">@foreach($product->images as $image)<img src="{{ '/storage/' . ltrim($image->image_path, '/') }}" alt="Foto galeri {{ $loop->iteration }}" class="h-20 w-full rounded-lg object-cover">@endforeach</div><p class="mt-2 text-sm text-gray-600">Foto yang sudah ada tetap tersimpan saat menambahkan foto baru.</p>@endif</div>
    @php($initialVariants = old('variants', $product->exists ? $product->variants->map(fn ($v) => ['name' => $v->name, 'price_adjustment' => $v->price_adjustment, 'stock' => $v->stock])->all() : []))
    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
        <input type="hidden" name="variants_submitted" value="1">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div><p class="font-semibold">Varian Produk (opsional)</p><p class="text-xs text-gray-600">Tambahkan ukuran, warna, atau kapasitas dengan penyesuaian harga & stok sendiri.</p></div>
            <button type="button" id="addVariantRowBtn" class="min-h-10 rounded-lg border border-blue-600 px-3 text-sm font-semibold text-blue-700">+ Tambah varian</button>
        </div>
        <div id="variantRows" class="mt-3 space-y-2">
            @foreach($initialVariants as $vIdx => $vRow)
                <div class="variant-row grid gap-2 sm:grid-cols-[1fr_10rem_7rem_auto]">
                    <input name="variants[{{ $vIdx }}][name]" value="{{ $vRow['name'] ?? '' }}" maxlength="100" placeholder="Nama varian (mis. Merah / 128GB)" class="min-h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm">
                    <input name="variants[{{ $vIdx }}][price_adjustment]" type="number" step="1" value="{{ $vRow['price_adjustment'] ?? 0 }}" placeholder="+/- Harga (Rp)" class="min-h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm">
                    <input name="variants[{{ $vIdx }}][stock]" type="number" min="0" value="{{ $vRow['stock'] ?? 0 }}" placeholder="Stok" class="min-h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm">
                    <button type="button" onclick="this.closest('.variant-row').remove()" class="min-h-10 rounded-lg px-3 text-sm font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                </div>
            @endforeach
        </div>
    </div>
    <div class="flex flex-wrap gap-3"><button class="min-h-12 rounded-lg bg-blue-600 px-5 font-bold text-white">{{ $product->exists ? 'Simpan Perubahan' : 'Simpan Produk' }}</button>@if($product->exists)<a href="{{ route('seller.dashboard', ['tab' => 'product']) }}" class="inline-flex min-h-12 items-center rounded-lg border border-gray-300 px-5 font-semibold">Kembali</a>@endif</div>
</form>
<script>
(() => {
    const btn = document.getElementById('addVariantRowBtn');
    const container = document.getElementById('variantRows');
    if (!btn || !container) return;
    let idx = container.querySelectorAll('.variant-row').length;
    btn.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'variant-row grid gap-2 sm:grid-cols-[1fr_10rem_7rem_auto]';
        row.innerHTML = `<input name="variants[${idx}][name]" maxlength="100" placeholder="Nama varian (mis. Merah / 128GB)" class="min-h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm"><input name="variants[${idx}][price_adjustment]" type="number" step="1" value="0" placeholder="+/- Harga (Rp)" class="min-h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm"><input name="variants[${idx}][stock]" type="number" min="0" value="0" placeholder="Stok" class="min-h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm"><button type="button" onclick="this.closest('.variant-row').remove()" class="min-h-10 rounded-lg px-3 text-sm font-semibold text-red-700 hover:bg-red-50">Hapus</button>`;
        container.appendChild(row);
        idx++;
    });
})();
</script>
