<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Review;
use App\Models\Seller;
use Illuminate\View\View;

class SellerStorefrontController extends Controller
{
    public function show(int $sellerId): View
    {
        $seller = Seller::query()->findOrFail($sellerId);
        $reviews = Review::query()->whereHas('product', fn ($q) => $q->where('seller_id', $seller->id));
        $ratingAverage = round((float) (clone $reviews)->avg('rating'), 1);
        $reviewCount = (clone $reviews)->count();

        $payments = Payment::query()
            ->where('status', 'settlement')
            ->where(fn ($q) => $q
                ->where('items', 'like', '%"seller_id":'.$seller->id.',%')
                ->orWhere('items', 'like', '%"seller_id":'.$seller->id.'}%'))
            ->get(['items']);
        $paidItems = $payments->flatMap(fn (Payment $payment) => $payment->items ?? [])
            ->filter(fn ($item) => (int) ($item['seller_id'] ?? 0) === $seller->id);
        $completedItems = $paidItems->filter(fn ($item) => ($item['fulfillment_status'] ?? null) === 'completed')->count();
        $completionRate = $paidItems->isEmpty() ? null : round($completedItems / $paidItems->count() * 100, 1);

        $products = $seller->products()
            ->where('is_active', true)
            ->with(['kategori', 'variants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->latest()
            ->paginate(16);

        return view('sellers.show', compact('seller', 'products', 'ratingAverage', 'reviewCount', 'completionRate'));
    }
}
