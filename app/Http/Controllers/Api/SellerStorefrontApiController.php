<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Seller;
use Illuminate\Http\Request;

class SellerStorefrontApiController extends Controller
{
    public function show(int $sellerId)
    {
        $seller = Seller::query()->findOrFail($sellerId);
        $reviews = Review::query()->whereHas('product', fn ($query) => $query->where('seller_id', $seller->id));
        $rating = (float) (clone $reviews)->avg('rating');
        $reviewCount = (clone $reviews)->count();

        $payments = Payment::query()
            ->where('status', 'settlement')
            ->where(fn ($query) => $query
                ->where('items', 'like', '%"seller_id":'.$seller->id.',%')
                ->orWhere('items', 'like', '%"seller_id":'.$seller->id.'}%'))
            ->get(['items']);
        $paidItems = $payments->flatMap(fn (Payment $payment) => $payment->items ?? [])
            ->filter(fn ($item) => (int) ($item['seller_id'] ?? 0) === $seller->id);
        $completedItems = $paidItems->filter(fn ($item) => ($item['fulfillment_status'] ?? null) === 'completed')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $seller->id,
                'name' => $seller->nama_toko,
                'avatar' => $seller->avatar_url,
                'city' => $seller->city_name,
                'joined_at' => $seller->created_at?->toDateString(),
                'product_count' => $seller->products()->where('is_active', true)->count(),
                'rating_average' => round($rating, 1),
                'review_count' => $reviewCount,
                'paid_line_count' => $paidItems->count(),
                'completed_line_count' => $completedItems,
                'completed_line_rate' => $paidItems->isEmpty() ? null : round($completedItems / $paidItems->count() * 100, 1),
            ],
        ]);
    }

    public function products(Request $request, int $sellerId)
    {
        $seller = Seller::query()->findOrFail($sellerId);
        $products = $seller->products()
            ->where('is_active', true)
            ->with(['images', 'variants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->latest()
            ->paginate(min(max($request->integer('per_page', 12), 1), 50));

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $products->getCollection()->map(fn ($product) => [
                    'id' => $product->id,
                    'name' => $product->nama_produk,
                    'condition' => $product->condition,
                    'price' => (float) $product->harga,
                    'stock' => (int) $product->stok,
                    'rating_average' => round((float) ($product->reviews_avg_rating ?? 0), 1),
                    'review_count' => (int) $product->reviews_count,
                    'image' => $product->gambar_url ? url($product->gambar_url) : null,
                    'images' => $product->images->map(fn ($image) => [
                        'url' => url('/storage/'.ltrim($image->image_path, '/')),
                        'order' => $image->order,
                    ])->values(),
                    'variants' => $product->variants->map(fn ($variant) => [
                        'id' => $variant->id,
                        'name' => $variant->name,
                        'price_adjustment' => (float) $variant->price_adjustment,
                        'stock' => (int) $variant->stock,
                    ])->values(),
                ]),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                ],
            ],
        ]);
    }
}
