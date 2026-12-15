<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SellerProductController extends Controller
{
    public function index(Request $request)
    {
        $seller = $request->user()->seller;
        $products = $seller->products()->with(['images', 'kategori', 'variants'])->latest()->get();

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    public function store(Request $request)
    {
        $seller = $request->user()->seller;
        $validated = $request->validate([
            'nama_produk' => 'required|string|max:255',
            'condition' => 'nullable|in:new,used',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'berat' => 'nullable|integer|min:1|max:100000',
            'deskripsi' => 'nullable|string',
            'kategori_id' => 'nullable|exists:kategoris,id',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'images' => 'nullable|array|max:6',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'variants' => 'nullable|string', // JSON string from frontend
        ]);

        $variants = $this->validatedVariants($validated['variants'] ?? null);

        $validated['berat'] = $validated['berat'] ?? 1000;
        $validated['condition'] = $validated['condition'] ?? 'new';

        if ($request->hasFile('gambar')) {
            $path = $request->file('gambar')->store('products', 'public');
            $validated['gambar'] = $path;
        }

        $validated['seller_id'] = $seller->id;
        $product = DB::transaction(function () use ($validated, $request, $variants) {
            $product = produk::create($validated);
            $this->storeGallery($request, $product);
            if ($variants !== null) {
                $product->variants()->createMany($variants);
            }

            return $product;
        });

        return response()->json([
            'success' => true,
            'data' => $product->load(['images', 'variants']),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $seller = $request->user()->seller;
        $product = produk::where('id', $id)->where('seller_id', $seller->id)->firstOrFail();

        $validated = $request->validate([
            'nama_produk' => 'sometimes|string|max:255',
            'condition' => 'sometimes|in:new,used',
            'harga' => 'sometimes|numeric|min:0',
            'stok' => 'sometimes|integer|min:0',
            'berat' => 'nullable|integer|min:1|max:100000',
            'deskripsi' => 'nullable|string',
            'kategori_id' => 'nullable|exists:kategoris,id',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'images' => 'nullable|array|max:6',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'variants' => 'nullable|string', // JSON string from frontend
        ]);

        $variants = $this->validatedVariants($validated['variants'] ?? null);

        if ($request->hasFile('gambar')) {
            if ($product->gambar) {
                Storage::disk('public')->delete($product->gambar);
            }
            $validated['gambar'] = $request->file('gambar')->store('products', 'public');
        }

        DB::transaction(function () use ($product, $validated, $variants, $request) {
            $product->update($validated);

            if ($variants !== null) {
                $product->variants()->delete();
                $product->variants()->createMany($variants);
            }

            $this->storeGallery($request, $product);
        });

        return response()->json(['success' => true, 'data' => $product->load(['images', 'variants'])]);
    }

    /**
     * Hapus satu gambar galeri milik produk penjual.
     */
    public function destroyImage(Request $request, string $id, int $imageId)
    {
        $seller = $request->user()->seller;
        [$imagePath, $product] = DB::transaction(function () use ($seller, $id, $imageId) {
            $product = $seller->products()->lockForUpdate()->findOrFail($id);
            $image = $product->images()->lockForUpdate()->findOrFail($imageId);
            $imagePath = $image->image_path;

            $image->delete();

            return [$imagePath, $product];
        });

        try {
            Storage::disk('public')->delete($imagePath);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return response()->json([
            'success' => true,
            'message' => 'Gambar dihapus.',
            'data' => $product->fresh()->load('images'),
        ]);
    }

    private function storeGallery(Request $request, produk $product): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        // Batas total galeri 6 gambar, termasuk gambar yang sudah tersimpan.
        $existing = $product->images()->count();
        $remaining = max(0, 6 - $existing);

        if ($remaining === 0) {
            return;
        }

        $order = (int) $product->images()->max('order');

        foreach (array_slice($request->file('images'), 0, $remaining) as $file) {
            $path = $file->store('products', 'public');
            $product->images()->create([
                'image_path' => $path,
                'order' => ++$order,
            ]);
        }
    }

    /**
     * Parse and strictly validate the variant JSON before writing product data.
     * A null return means the client did not submit variants; an empty array
     * means the client explicitly submitted an empty variant list.
     *
     * @return array<int, array{name: string, price_adjustment: float|int, stock: int}>|null
     */
    private function validatedVariants(?string $json): ?array
    {
        if ($json === null) {
            return null;
        }

        try {
            $variants = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages([
                'variants' => ['Format JSON varian tidak valid.'],
            ]);
        }

        if (! is_array($variants) || ! array_is_list($variants) || count($variants) > 100) {
            throw ValidationException::withMessages([
                'variants' => ['Varian harus berupa daftar dengan maksimal 100 item.'],
            ]);
        }

        $validated = [];
        foreach ($variants as $index => $variant) {
            if (! is_array($variant) || array_is_list($variant)) {
                throw ValidationException::withMessages([
                    "variants.{$index}" => ['Setiap varian harus berupa objek.'],
                ]);
            }

            $unknown = array_diff(array_keys($variant), ['name', 'price_adjustment', 'stock']);
            if ($unknown !== []) {
                throw ValidationException::withMessages([
                    "variants.{$index}" => ['Varian berisi field yang tidak diizinkan.'],
                ]);
            }

            $name = $variant['name'] ?? null;
            $adjustment = $variant['price_adjustment'] ?? 0;
            $stock = $variant['stock'] ?? 0;

            if (! is_string($name) || trim($name) === '' || mb_strlen($name) > 255) {
                throw ValidationException::withMessages([
                    "variants.{$index}.name" => ['Nama varian wajib berupa teks maksimal 255 karakter.'],
                ]);
            }

            if (! is_numeric($adjustment) || ! is_finite((float) $adjustment)
                || (float) $adjustment < -9999999999.99 || (float) $adjustment > 9999999999.99) {
                throw ValidationException::withMessages([
                    "variants.{$index}.price_adjustment" => ['Penyesuaian harga tidak valid.'],
                ]);
            }

            if (! is_int($stock) || $stock < 0 || $stock > 2147483647) {
                throw ValidationException::withMessages([
                    "variants.{$index}.stock" => ['Stok varian harus bilangan bulat nonnegatif.'],
                ]);
            }

            $validated[] = [
                'name' => trim($name),
                'price_adjustment' => $adjustment,
                'stock' => $stock,
            ];
        }

        return $validated;
    }

    public function destroy(Request $request, string $id)
    {
        $seller = $request->user()->seller;
        $files = DB::transaction(function () use ($seller, $id) {
            $product = $seller->products()
                ->with('images')
                ->lockForUpdate()
                ->findOrFail($id);

            $files = $product->images->pluck('image_path')->all();
            if ($product->gambar) {
                $files[] = $product->gambar;
            }

            $product->delete();

            return $files;
        });

        try {
            Storage::disk('public')->delete($files);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return response()->json(['success' => true, 'message' => 'Product deleted']);
    }
}
