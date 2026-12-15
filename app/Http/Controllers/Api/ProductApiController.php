<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\produk;
use Illuminate\Http\Request;

class ProductApiController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'condition' => ['nullable', 'in:new,used'],
            'min_weight' => ['nullable', 'integer', 'min:1'],
            'max_weight' => ['nullable', 'integer', 'min:1', 'gte:min_weight'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
        ]);
        $query = produk::where('is_active', true)->with(['images', 'kategori', 'seller', 'variants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        if ($search = $request->get('search')) {
            $query->where('nama_produk', 'like', '%'.$search.'%');
        }

        if ($kategoriId = $request->get('kategori_id')) {
            $query->where('kategori_id', $kategoriId);
        }

        if ($request->filled('seller_id')) {
            $query->where('seller_id', $request->integer('seller_id'));
        }

        if ($request->filled('min_price')) {
            $query->where('harga', '>=', (float) $request->get('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('harga', '<=', (float) $request->get('max_price'));
        }

        if ($request->boolean('in_stock')) {
            $query->where(fn ($q) => $q->where('stok', '>', 0)->orWhereHas('variants', fn ($variants) => $variants->where('stock', '>', 0)));
        }

        if (isset($filters['condition'])) {
            $query->where('condition', $filters['condition']);
        }

        if (isset($filters['min_weight'])) {
            $query->where('berat', '>=', $filters['min_weight']);
        }

        if (isset($filters['max_weight'])) {
            $query->where('berat', '<=', $filters['max_weight']);
        }

        if (isset($filters['city_id'])) {
            $query->whereHas('seller', fn ($seller) => $seller->where('city_id', $filters['city_id']));
        }

        // Filter berdasarkan rating minimum (memakai agregat ulasan). groupBy
        // ditambahkan agar HAVING atas agregat valid di MySQL maupun SQLite.
        if ($request->filled('min_rating')) {
            $minRating = (float) $request->get('min_rating');
            $query->groupBy('products.id')
                ->havingRaw('COALESCE(reviews_avg_rating, 0) >= ?', [$minRating]);
        }

        $this->applySort($query, (string) $request->get('sort', 'newest'));

        $perPage = min(max((int) $request->get('per_page', 10), 1), 50);
        $products = $query->paginate(perPage: $perPage);

        return response()->json([
            'success' => true,
            'message' => 'List produk',
            'data' => [
                'items' => $products->getCollection()->map(function (produk $p) {
                    return $this->transformProduct($p);
                }),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                ],
            ],
        ]);
    }

    /**
     * Terapkan urutan produk sesuai pilihan pengguna.
     */
    private function applySort($query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderBy('harga', 'asc'),
            'price_desc' => $query->orderBy('harga', 'desc'),
            'best_selling' => $query->orderByDesc('terjual')->orderByDesc('id'),
            'rating' => $query->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count'),
            default => $query->orderBy('id', 'desc'),
        };
    }

    public function show($id)
    {
        $product = produk::where('is_active', true)
            ->with(['images', 'kategori', 'seller', 'variants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Detail produk',
            'data' => $this->transformProduct($product),
        ]);
    }

    public function search(Request $request)
    {
        $q = $request->get('q', '');

        if (mb_strlen(trim($q)) < 2) {
            return response()->json([
                'success' => true,
                'message' => 'Minimal 2 karakter',
                'data' => [],
            ]);
        }

        $products = produk::where('is_active', true)->where('nama_produk', 'like', '%'.$q.'%')
            ->limit(10)
            ->get(['id', 'nama_produk', 'harga']);

        return response()->json([
            'success' => true,
            'message' => 'Hasil pencarian',
            'data' => $products->map(function (produk $p) {
                return [
                    'id' => $p->id,
                    'nama' => $p->nama_produk,
                    'harga' => (float) $p->harga,
                ];
            }),
        ]);
    }

    public function similar(string $id)
    {
        $product = produk::query()->where('is_active', true)->findOrFail($id);
        $recommendations = $this->recommendationQuery()
            ->where('id', '!=', $product->id)
            ->when($product->kategori_id, fn ($query) => $query->where('kategori_id', $product->kategori_id))
            ->orderByDesc('terjual')
            ->limit(12)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Produk serupa',
            'data' => $recommendations->map(fn (produk $item) => $this->transformProduct($item)),
        ]);
    }

    public function recommendations(Request $request)
    {
        $categoryIds = $request->user()->wishlists()
            ->with('product:id,kategori_id')
            ->get()
            ->pluck('product.kategori_id')
            ->filter()
            ->countBy()
            ->sortDesc();
        $preferredCategoryId = $categoryIds->keys()->first();

        $query = $this->recommendationQuery();
        if ($preferredCategoryId) {
            $query->where('kategori_id', $preferredCategoryId);
        }

        $products = $query->orderByDesc('terjual')->limit(20)->get();

        return response()->json([
            'success' => true,
            'message' => 'Rekomendasi produk',
            'data' => $products->map(fn (produk $item) => $this->transformProduct($item)),
        ]);
    }

    private function recommendationQuery()
    {
        return produk::query()->where('is_active', true)
            ->with(['images', 'kategori', 'seller', 'variants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');
    }

    private function transformProduct(produk $p): array
    {
        // Pakai agregat yang sudah di-eager-load bila tersedia agar tidak N+1.
        $ratingAverage = $p->reviews_avg_rating !== null
            ? round((float) $p->reviews_avg_rating, 1)
            : $p->rating_average;
        $ratingCount = $p->reviews_count ?? $p->rating_count;

        return [
            'id' => $p->id,
            'nama' => $p->nama_produk,
            'condition' => $p->condition,
            'stok' => $p->stok,
            'harga' => (float) $p->harga,
            'berat' => (int) ($p->berat ?? 1000),
            'terjual' => $p->terjual,
            'deskripsi' => $p->deskripsi,
            'rating_average' => $ratingAverage,
            'rating_count' => $ratingCount,
            'gambar' => $p->gambar_url ? url($p->gambar_url) : null,
            'kategori' => $p->kategori ? [
                'id' => $p->kategori->id,
                'nama' => $p->kategori->nama_kategori,
                'slug' => $p->kategori->slug,
            ] : null,
            'seller' => $p->seller ? [
                'id' => $p->seller->id,
                'user_id' => $p->seller->user_id,
                'nama_toko' => $p->seller->nama_toko,
            ] : null,
            'images' => $p->images->map(function ($img) {
                return [
                    'id' => $img->id,
                    'url' => url('/storage/'.ltrim($img->image_path, '/')),
                    'order' => $img->order,
                ];
            }),
            'variants' => $p->variants->map(function ($variant) {
                return [
                    'id' => $variant->id,
                    'name' => $variant->name,
                    'price_adjustment' => (float) $variant->price_adjustment,
                    'stock' => $variant->stock,
                ];
            }),
        ];
    }
}
