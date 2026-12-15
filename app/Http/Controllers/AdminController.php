<?php

namespace App\Http\Controllers;

use App\Models\OrderReturn;
use App\Models\Payment;
use App\Models\produk;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Withdrawal;
use App\Notifications\AppNotification;
use App\Services\ReturnRefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'products');
        abort_unless(in_array($tab, ['products', 'users', 'transactions', 'withdrawals', 'returns', 'vouchers'], true), 404);
        $products = $tab === 'products' ? produk::with('seller')->latest()->paginate(20)->withQueryString() : collect();
        $users = $tab === 'users' ? User::with('seller')->latest()->paginate(20)->withQueryString() : collect();
        $transactions = $tab === 'transactions' ? Payment::with('user')->latest()->paginate(20)->withQueryString() : collect();
        $withdrawals = $tab === 'withdrawals' ? Withdrawal::with('seller')->where('status', 'pending')->latest()->paginate(20)->withQueryString() : collect();
        $returns = $tab === 'returns'
            ? OrderReturn::with(['user', 'payment', 'product'])->whereIn('status', ['pending', 'approved'])->latest()->paginate(20)->withQueryString()
            : collect();
        $vouchers = $tab === 'vouchers' ? Voucher::query()->whereNull('seller_id')->latest()->paginate(20)->withQueryString() : collect();

        return view('admin.index', compact('tab', 'products', 'users', 'transactions', 'withdrawals', 'returns', 'vouchers'));
    }

    public function toggleProduct(produk $product): RedirectResponse
    {
        $product->is_active = ! $product->is_active;
        $product->save();

        return back()->with('success', $product->is_active ? 'Produk ditayangkan.' : 'Produk disembunyikan.');
    }

    public function toggleUser(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user) || $user->is_admin, 403);
        $user->is_blocked = ! $user->is_blocked;
        $user->save();
        if ($user->is_blocked) {
            $user->forceFill(['api_token' => null])->save();
        }

        return back()->with('success', $user->is_blocked ? 'Akun diblokir.' : 'Blokir akun dibuka.');
    }

    public function updateWithdrawal(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', 'in:approved,rejected'], 'notes' => ['nullable', 'string', 'max:1000']]);

        DB::transaction(function () use ($withdrawal, $validated) {
            $lockedWithdrawal = Withdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);

            if ($lockedWithdrawal->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => ['Penarikan ini sudah diproses dan statusnya tidak dapat diubah lagi.'],
                ]);
            }

            $lockedWithdrawal->status = $validated['status'];
            $lockedWithdrawal->notes = $validated['notes'] ?? null;
            $lockedWithdrawal->save();
        });

        return back()->with('success', 'Status penarikan diperbarui.');
    }

    public function updateReturn(Request $request, OrderReturn $orderReturn): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', 'in:approved,rejected'], 'notes' => ['nullable', 'string', 'max:1000']]);
        if ($orderReturn->status !== 'pending') {
            throw ValidationException::withMessages(['status' => ['Pengajuan retur ini sudah diproses.']]);
        }

        $orderReturn->status = $validated['status'];
        $orderReturn->admin_notes = $validated['notes'] ?? null;
        $orderReturn->save();
        $noteText = trim((string) ($validated['notes'] ?? ''));
        $orderReturn->user?->notify(new AppNotification(
            title: 'Pengajuan retur diperbarui',
            message: "Status retur invoice {$orderReturn->payment?->invoice_number} menjadi {$validated['status']}.".($noteText !== '' ? " Catatan: {$noteText}" : ''),
            kind: 'return',
            payload: ['return_id' => $orderReturn->id, 'status' => $validated['status'], 'notes' => $validated['notes'] ?? null],
        ));

        return back()->with('success', 'Status retur diperbarui.');
    }

    public function refundReturn(Request $request, OrderReturn $orderReturn, ReturnRefundService $refunds): RedirectResponse
    {
        $validated = $request->validate([
            'method' => ['required', 'in:midtrans,manual'],
            'amount' => ['nullable', 'numeric', 'min:1'],
            'reference' => ['required_if:method,manual', 'nullable', 'string', 'max:255'],
        ]);

        try {
            $refunds->process($orderReturn, $validated);
        } catch (\RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Refund retur berhasil diproses dan saldo penjual telah disesuaikan.');
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/'],
            'type' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'numeric', 'min:0.01', 'max:1000000000'],
            'min_purchase' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'max_discount' => ['nullable', 'numeric', 'min:0.01', 'max:1000000000'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        if ($validated['type'] === 'percent' && (float) $validated['value'] > 100) {
            return back()->withErrors(['value' => 'Diskon persentase maksimal 100%.'])->withInput();
        }

        $code = Str::upper($validated['code']);
        if (Voucher::query()->whereRaw('UPPER(code) = ?', [$code])->exists()) {
            return back()->withErrors(['code' => 'Kode voucher sudah digunakan.'])->withInput();
        }

        Voucher::create([
            ...$validated,
            'code' => $code,
            'seller_id' => null,
            'min_purchase' => $validated['min_purchase'] ?? 0,
            'is_active' => true,
        ]);

        return redirect()->route('admin.index', ['tab' => 'vouchers'])->with('success', "Voucher platform {$code} berhasil dibuat.");
    }

    public function toggleVoucher(Voucher $voucher): RedirectResponse
    {
        abort_unless($voucher->seller_id === null, 404);
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return back()->with('success', $voucher->is_active ? 'Voucher diaktifkan.' : 'Voucher dinonaktifkan.');
    }
}
