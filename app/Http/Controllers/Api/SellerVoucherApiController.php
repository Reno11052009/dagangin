<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class SellerVoucherApiController extends Controller
{
    public function index(Request $request)
    {
        $vouchers = Voucher::query()
            ->where('seller_id', $request->user()->seller->id)
            ->latest()
            ->paginate(min(max($request->integer('per_page', 20), 1), 50));

        return response()->json(['success' => true, 'data' => $vouchers]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:vouchers,code'],
            'type' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'numeric', 'min:0.01', 'max:1000000000'],
            'min_purchase' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'max_discount' => ['nullable', 'numeric', 'min:0.01', 'max:1000000000'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        if ($validated['type'] === 'percent' && (float) $validated['value'] > 100) {
            return response()->json(['success' => false, 'message' => 'Diskon persentase maksimal 100%.'], 422);
        }

        if (Voucher::query()->whereRaw('UPPER(code) = ?', [Str::upper($validated['code'])])->exists()) {
            return response()->json(['success' => false, 'message' => 'Kode voucher sudah digunakan.'], 422);
        }

        $voucher = Voucher::create([
            ...$validated,
            'code' => Str::upper($validated['code']),
            'seller_id' => $request->user()->seller->id,
            'min_purchase' => $validated['min_purchase'] ?? 0,
            'is_active' => true,
        ]);

        return response()->json(['success' => true, 'data' => $voucher], 201);
    }

    public function destroy(Request $request, int $id)
    {
        $voucher = Voucher::query()
            ->where('seller_id', $request->user()->seller->id)
            ->findOrFail($id);
        $voucher->update(['is_active' => false]);

        return response()->json(['success' => true, 'message' => 'Voucher dinonaktifkan.']);
    }
}
