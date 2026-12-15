<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WithdrawalApiController extends Controller
{
    public function index(Request $request)
    {
        $seller = $request->user()->seller;
        $withdrawals = Withdrawal::where('seller_id', $seller->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $withdrawals,
        ]);
    }

    public function store(Request $request)
    {
        $seller = $request->user()->seller;
        $validated = $request->validate([
            'amount' => 'required|numeric|min:10000',
            'bank_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:50',
            'account_name' => 'required|string|max:100',
        ]);

        $withdrawal = DB::transaction(function () use ($seller, $validated) {
            $lockedSeller = $seller->newQuery()->lockForUpdate()->findOrFail($seller->id);
            if ((float) $lockedSeller->balance < (float) $validated['amount']) {
                return null;
            }

            $lockedSeller->decrement('balance', $validated['amount']);

            return Withdrawal::create([
                'seller_id' => $seller->id,
                'amount' => $validated['amount'],
                'bank_name' => $validated['bank_name'],
                'account_number' => $validated['account_number'],
                'account_name' => $validated['account_name'],
                'status' => 'pending',
            ]);
        });

        if (! $withdrawal) {
            return response()->json(['success' => false, 'message' => 'Saldo tidak mencukupi.'], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Penarikan dana berhasil diajukan.',
            'data' => $withdrawal,
        ], 201);
    }
}
