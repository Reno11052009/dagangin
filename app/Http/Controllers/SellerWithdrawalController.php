<?php

namespace App\Http\Controllers;

use App\Models\Withdrawal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SellerWithdrawalController extends Controller
{
    public function index(Request $request): View
    {
        $seller = $request->user()->seller;
        abort_unless($seller, 403);
        $withdrawals = $seller->withdrawals()->latest()->paginate(15);

        return view('seller.withdrawals', compact('seller', 'withdrawals'));
    }

    public function store(Request $request): RedirectResponse
    {
        $seller = $request->user()->seller;
        abort_unless($seller, 403);
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:10000'],
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_name' => ['required', 'string', 'max:100'],
        ]);

        $created = DB::transaction(function () use ($seller, $validated) {
            $lockedSeller = $seller->newQuery()->lockForUpdate()->findOrFail($seller->id);
            if ((float) $lockedSeller->balance < (float) $validated['amount']) {
                return false;
            }

            $lockedSeller->decrement('balance', $validated['amount']);
            Withdrawal::create($validated + ['seller_id' => $seller->id, 'status' => 'pending']);

            return true;
        });

        if (! $created) {
            return back()->withErrors(['amount' => 'Saldo tidak mencukupi.'])->withInput();
        }

        return redirect()->route('seller.withdrawals')->with('success', 'Permintaan penarikan dana dikirim.');
    }
}
