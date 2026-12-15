<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Kategori;
use App\Models\Payment;
use App\Models\ProductImage;
use App\Models\produk;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SellerStoreController extends Controller
{
    public function updateProfile(Request $request): RedirectResponse
    {
        $seller = $request->user()->seller;
        $validated = $request->validate([
            'nama_toko' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:2000'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'no_telp' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', Rule::unique('sellers', 'email')->ignore($seller->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $city = City::query()->with('province')->findOrFail($validated['city_id']);
        $validated['city_name'] = $city->full_name;

        $seller->fill(collect($validated)->except('avatar')->all());
        if ($request->hasFile('avatar')) {
            if ($seller->avatar) Storage::disk('public')->delete($seller->avatar);
            $seller->avatar = $request->file('avatar')->store('seller-avatars', 'public');
        }
        $seller->save();

        return redirect()->route('seller.dashboard', ['tab' => 'profile'])->with('success', 'Profil toko berhasil diperbarui.');
    }

    public function index(Request $request): View
    {
        $seller = $request->user()->seller;
        $products = produk::with('variants')->where('seller_id', $seller->id)->latest()->get();
        $cities = City::query()->with('province')->orderBy('name')->get();
        $tab = in_array($request->query('tab'), ['profile', 'product', 'vouchers'], true) ? $request->query('tab') : 'product';
        $categories = Kategori::orderBy('nama_kategori')->get();
        $vouchers = Voucher::query()->where('seller_id', $seller->id)->latest()->get();

        $payments = Payment::query()
            ->where('status', 'settlement')
            ->where(fn ($q) => $q
                ->where('items', 'like', '%"seller_id":'.$seller->id.',%')
                ->orWhere('items', 'like', '%"seller_id":'.$seller->id.'}%'))
            ->get(['items']);

        $revenue = 0.0;
        $orderCount = 0;
        $pendingShipment = 0;
        $soldByProduct = [];
        foreach ($payments as $payment) {
            $sellerItems = collect($payment->items ?? [])->filter(fn ($i) => (int) ($i['seller_id'] ?? 0) === (int) $seller->id);
            if ($sellerItems->isEmpty()) {
                continue;
            }
            $orderCount++;
            foreach ($sellerItems as $item) {
                $qty = (int) ($item['quantity'] ?? 0);
                $revenue += (float) ($item['harga'] ?? 0) * $qty;
                if (in_array($item['fulfillment_status'] ?? 'new', ['new', 'processed'], true)) {
                    $pendingShipment++;
                }
                $key = (string) ($item['id'] ?? '');
                if ($key !== '') {
                    $soldByProduct[$key] = [
                        'name' => $item['nama_produk'] ?? 'Produk',
                        'qty' => ($soldByProduct[$key]['qty'] ?? 0) + $qty,
                    ];
                }
            }
        }
        usort($soldByProduct, fn ($a, $b) => $b['qty'] <=> $a['qty']);
        $analytics = [
            'revenue' => round($revenue, 2),
            'order_count' => $orderCount,
            'pending_shipment' => $pendingShipment,
            'product_count' => $products->count(),
            'top_products' => array_slice($soldByProduct, 0, 5),
        ];

        return view('seller.dashboard', compact('products', 'cities', 'categories', 'tab', 'vouchers', 'analytics'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('seller.dashboard', ['tab' => 'product']);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $images = $validated['images'] ?? [];
        $variants = $this->extractVariants($request);
        unset($validated['images'], $validated['variants']);

        $product = new produk($validated);
        $product->seller_id = $request->user()->seller->id;
        if ($request->hasFile('gambar')) {
            $product->gambar = $request->file('gambar')->store('products', 'public');
        }

        DB::transaction(function () use ($product, $images, $variants) {
            $product->save();
            $this->storeGallery($product, $images);
            if ($variants !== []) {
                $product->variants()->createMany($variants);
            }
        });

        return redirect()->route('seller.dashboard', ['tab' => 'product'])->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Request $request, string $product): View
    {
        return view('seller.product-form', [
            'product' => produk::with(['images', 'variants'])->where('seller_id', $request->user()->seller->id)->findOrFail($product),
            'categories' => Kategori::orderBy('nama_kategori')->get(),
        ]);
    }

    public function update(Request $request, string $product): RedirectResponse
    {
        $product = produk::where('seller_id', $request->user()->seller->id)->findOrFail($product);
        $validated = $this->validated($request);
        $images = $validated['images'] ?? [];
        $variantsSubmitted = $request->boolean('variants_submitted');
        $variants = $this->extractVariants($request);
        unset($validated['images'], $validated['variants']);

        $product->fill($validated);
        if ($request->hasFile('gambar')) {
            if ($product->gambar) Storage::disk('public')->delete($product->gambar);
            $product->gambar = $request->file('gambar')->store('products', 'public');
        }

        DB::transaction(function () use ($product, $images, $variantsSubmitted, $variants) {
            $product->save();
            $this->storeGallery($product, $images);
            if ($variantsSubmitted) {
                $product->variants()->delete();
                if ($variants !== []) {
                    $product->variants()->createMany($variants);
                }
            }
        });

        return redirect()->route('seller.dashboard', ['tab' => 'product'])->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Request $request, string $product): RedirectResponse
    {
        $product = produk::where('seller_id', $request->user()->seller->id)->findOrFail($product);
        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->image_path);
        }
        if ($product->gambar) Storage::disk('public')->delete($product->gambar);
        $product->delete();

        return redirect()->route('seller.dashboard', ['tab' => 'product'])->with('success', 'Produk berhasil dihapus.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:255', 'unique:kategoris,nama_kategori'],
            'deskripsi_kategori' => ['nullable', 'string', 'max:2000'],
        ]);

        $category = Kategori::create([
            'nama_kategori' => $validated['nama_kategori'],
            'deskripsi' => $validated['deskripsi_kategori'] ?? null,
        ]);

        return redirect()->route('seller.dashboard', ['tab' => 'product'])->with('category_created', $category->id)->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, int $category): RedirectResponse
    {
        $category = Kategori::findOrFail($category);
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:255', Rule::unique('kategoris', 'nama_kategori')->ignore($category->id)],
            'deskripsi_kategori' => ['nullable', 'string', 'max:2000'],
        ]);
        $category->update([
            'nama_kategori' => $validated['nama_kategori'],
            'deskripsi' => $validated['deskripsi_kategori'] ?? null,
            'slug' => null,
        ]);

        return redirect()->route('seller.dashboard', ['tab' => 'product'])->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroyCategory(int $category): RedirectResponse
    {
        Kategori::findOrFail($category)->delete();

        return redirect()->route('seller.dashboard', ['tab' => 'product'])->with('success', 'Kategori berhasil dihapus. Produk terkait tidak dihapus.');
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/'],
            'type' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'numeric', 'min:0.01', 'max:1000000000'],
            'min_purchase' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'max_discount' => ['nullable', 'numeric', 'min:0.01', 'max:1000000000'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        if ($validated['type'] === 'percent' && (float) $validated['value'] > 100) {
            return back()->withErrors(['value' => 'Diskon persentase maksimal 100%.'])->withInput();
        }

        $code = Str::upper($validated['code']);
        if (Voucher::query()->whereRaw('UPPER(code) = ?', [$code])->exists()) {
            return back()->withErrors(['code' => 'Kode voucher sudah digunakan.'])->withInput();
        }

        Voucher::create([
            ...$validated,
            'code' => $code,
            'seller_id' => $request->user()->seller->id,
            'min_purchase' => $validated['min_purchase'] ?? 0,
            'is_active' => true,
        ]);

        return redirect()->route('seller.dashboard', ['tab' => 'vouchers'])->with('success', "Voucher {$code} berhasil dibuat.");
    }

    public function destroyVoucher(Request $request, int $voucher): RedirectResponse
    {
        $record = Voucher::query()
            ->where('seller_id', $request->user()->seller->id)
            ->findOrFail($voucher);
        $record->update(['is_active' => false]);

        return redirect()->route('seller.dashboard', ['tab' => 'vouchers'])->with('success', 'Voucher dinonaktifkan.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'nama_produk' => 'required|string|max:255',
            'condition' => 'required|in:new,used',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'berat' => 'required|integer|min:1|max:100000',
            'deskripsi' => 'nullable|string',
            'kategori_id' => 'nullable|exists:kategoris,id',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'images' => 'nullable|array|max:6',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'variants' => 'nullable|array|max:30',
            'variants.*.name' => 'nullable|string|max:100',
            'variants.*.price_adjustment' => 'nullable|numeric',
            'variants.*.stock' => 'nullable|integer|min:0',
        ]);
    }

    /**
     * @return array<int, array{name: string, price_adjustment: float, stock: int}>
     */
    private function extractVariants(Request $request): array
    {
        $raw = $request->input('variants', []);
        if (! is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $clean[] = [
                'name' => $name,
                'price_adjustment' => (float) ($row['price_adjustment'] ?? 0),
                'stock' => max(0, (int) ($row['stock'] ?? 0)),
            ];
        }

        return $clean;
    }

    private function storeGallery(produk $product, array $files): void
    {
        $order = (int) $product->images()->max('order');

        foreach ($files as $file) {
            $path = $file->store('products', 'public');
            $product->images()->create([
                'image_path' => $path,
                'order' => ++$order,
            ]);
        }
    }
}
