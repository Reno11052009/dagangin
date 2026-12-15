<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Review;
use App\Models\produk;
use App\Notifications\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, string $product): RedirectResponse
    {
        $productModel = produk::findOrFail($product);
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $eligible = Payment::where('user_id', $request->user()->id)
            ->where('status', 'settlement')->get()
            ->contains(fn (Payment $payment) => collect($payment->items ?? [])->contains(fn ($item) =>
                (string) ($item['id'] ?? '') === $productModel->id
                && ($item['fulfillment_status'] ?? null) === 'completed'
            ));

        abort_unless($eligible, 403, 'Ulasan hanya dapat diberikan setelah pesanan selesai.');

        Review::updateOrCreate(
            ['user_id' => $request->user()->id, 'product_id' => $productModel->id],
            ['rating' => $validated['rating'], 'comment' => $validated['comment'] ?? null],
        );

        return back()->with('success', 'Terima kasih atas ulasanmu.');
    }

    public function reply(Request $request, Review $review): RedirectResponse
    {
        $seller = $request->user()->seller;
        $review->loadMissing('product', 'user');
        abort_unless($seller && (int) $review->product?->seller_id === (int) $seller->id, 403);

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

        return back()->with('success', 'Balasan ulasan berhasil disimpan.');
    }
}
