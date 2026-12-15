<?php

namespace App\Http\Controllers;

use App\Models\produk;
use App\Models\Kategori;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Menampilkan daftar produk dengan opsi pencarian.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:kategoris,id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:relevance,price_asc,price_desc,newest,best_selling'],
        ]);

        $query = $filters['search'] ?? null;
        $productsQuery = produk::query()
            ->where('is_active', true)
            ->with('kategori')
            ->when($request->user(), fn ($builder, $user) => $builder->withExists([
                'wishlists as is_favorited' => fn ($wishlists) => $wishlists->where('user_id', $user->id),
            ]))
            ->when($query, fn ($builder) => $builder->where('nama_produk', 'like', "%{$query}%"))
            ->when($filters['category'] ?? null, fn ($builder, $category) => $builder->where('kategori_id', $category))
            ->when(isset($filters['min_price']), fn ($builder) => $builder->where('harga', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn ($builder) => $builder->where('harga', '<=', $filters['max_price']));
        if (! empty($filters['in_stock'])) {
            $productsQuery->where('stok', '>', 0);
        }

        match ($filters['sort'] ?? 'relevance') {
            'price_asc' => $productsQuery->orderBy('harga'),
            'price_desc' => $productsQuery->orderByDesc('harga'),
            'newest' => $productsQuery->latest(),
            'best_selling' => $productsQuery->orderByDesc('terjual'),
            default => $productsQuery->latest('id'),
        };

        $products = $productsQuery->paginate(16)->withQueryString();
        $categories = Kategori::orderBy('nama_kategori')->get(['id', 'nama_kategori']);

        return view('content', compact('products', 'query', 'categories', 'filters'));
    }

    /**
     * Menyediakan data autocomplete untuk input pencarian.
     */
    public function autocomplete(Request $request): JsonResponse
    {
        $query = $request->query('q', '');

        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        $products = produk::query()
            ->where('is_active', true)
            ->where('nama_produk', 'like', "%{$query}%")
            ->limit(5)
            ->get(['id', 'nama_produk']);

        return response()->json($products);
    }

    /**
     * Menampilkan halaman detail produk dan produk terkait.
     */
    public function show(string $id): View
    {
        $product = produk::query()
            ->where('is_active', true)
            ->with(['seller', 'kategori', 'images', 'variants', 'reviews.user'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->when(auth()->user(), fn ($query, $user) => $query->withExists([
                'wishlists as is_favorited' => fn ($wishlists) => $wishlists->where('user_id', $user->id),
            ]))
            ->findOrFail($id);
        $myReview = auth()->check() ? $product->reviews->firstWhere('user_id', auth()->id()) : null;
        $canReview = auth()->check() && Payment::where('user_id', auth()->id())
            ->where('status', 'settlement')->get(['items'])
            ->contains(fn (Payment $payment) => collect($payment->items ?? [])->contains(fn ($item) =>
                (string) ($item['id'] ?? '') === $product->id && ($item['fulfillment_status'] ?? null) === 'completed'
            ));

        $relatedProducts = $product->kategori_id
            ? produk::query()
                ->where('kategori_id', $product->kategori_id)
                ->where('id', '!=', $product->id)
                ->where('is_active', true)
                ->latest('id')
                ->limit(4)
                ->get()
            : collect();

        return view('product-detail', compact('product', 'relatedProducts', 'myReview', 'canReview'));
    }
}
