<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\produk;
use App\Models\Review;
use App\Notifications\AppNotification;
use Illuminate\Http\Request;

class ReviewApiController extends Controller
{
    /**
     * Daftar ulasan untuk sebuah produk beserta ringkasan rating.
     */
    public function index(string $productId)
    {
        $product = produk::query()
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->findOrFail($productId);

        $reviews = $product->reviews()
            ->with('user:id,name,avatar')
            ->latest()
            ->get()
            ->map(fn (Review $review) => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'seller_reply' => $review->seller_reply,
                'seller_replied_at' => $review->seller_replied_at?->toIso8601String(),
                'user_name' => $review->user?->name,
                'user_avatar' => $review->user?->avatar_url,
                'created_at' => $review->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Daftar ulasan produk',
            'data' => [
                'average' => $product->rating_average,
                'count' => $product->rating_count,
                'seller_id' => $product->seller_id,
                'reviews' => $reviews,
            ],
        ]);
    }

    public function reply(Request $request, Review $review)
    {
        $seller = $request->user()->seller;
        $review->loadMissing('product', 'user');

        if (! $seller || (int) $review->product?->seller_id !== (int) $seller->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda hanya dapat membalas ulasan produk milik toko Anda.',
            ], 403);
        }

        $validated = $request->validate([
            'seller_reply' => ['required', 'string', 'max:1000'],
        ]);

        $review->update([
            'seller_reply' => trim($validated['seller_reply']),
            'seller_replied_at' => now(),
        ]);

        $review->user?->notify(new AppNotification(
            title: 'Balasan ulasan penjual',
            message: "{$seller->nama_toko} membalas ulasanmu untuk {$review->product->nama_produk}.",
            kind: 'info',
            payload: ['product_id' => $review->product_id, 'review_id' => $review->id],
        ));

        return response()->json([
            'success' => true,
            'message' => 'Balasan ulasan disimpan.',
            'data' => [
                'id' => $review->id,
                'seller_reply' => $review->seller_reply,
                'seller_replied_at' => $review->seller_replied_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Simpan ulasan. Hanya pembeli yang pernah menyelesaikan pesanan
     * untuk produk ini yang boleh mengulas.
     */
    public function store(Request $request, string $productId)
    {
        $product = produk::findOrFail($productId);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $this->hasCompletedPurchase($request, $productId)) {
            return response()->json([
                'success' => false,
                'message' => 'Ulasan hanya dapat diberikan setelah pesanan selesai.',
            ], 403);
        }

        $review = Review::updateOrCreate(
            ['user_id' => $request->user()->id, 'product_id' => $productId],
            ['rating' => $validated['rating'], 'comment' => $validated['comment'] ?? null],
        );

        $product = produk::query()
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->findOrFail($productId);

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih atas ulasanmu.',
            'data' => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'average' => $product->rating_average,
                'count' => $product->rating_count,
            ],
        ], 201);
    }

    /**
     * Cek apakah pembeli punya item produk ini dengan status pesanan selesai.
     */
    private function hasCompletedPurchase(Request $request, string $productId): bool
    {
        return Payment::where('user_id', $request->user()->id)
            ->where('status', 'settlement')
            ->get()
            ->contains(function (Payment $payment) use ($productId) {
                foreach ($payment->items ?? [] as $item) {
                    if ((string) ($item['id'] ?? '') === $productId
                        && ($item['fulfillment_status'] ?? null) === 'completed') {
                        return true;
                    }
                }

                return false;
            });
    }
}
