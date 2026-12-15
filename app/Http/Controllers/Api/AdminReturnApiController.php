<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderReturn;
use App\Notifications\AppNotification;
use App\Services\ReturnRefundService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminReturnApiController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => OrderReturn::query()->with(['payment:id,invoice_number', 'user:id,name', 'product:id,nama_produk'])
                ->latest()->paginate(30),
        ]);
    }

    public function update(Request $request, OrderReturn $orderReturn)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($orderReturn->status !== 'pending') {
            throw ValidationException::withMessages(['status' => ['Pengajuan ini sudah diproses.']]);
        }

        $orderReturn->update(['status' => $validated['status'], 'admin_notes' => $validated['notes'] ?? null]);
        $orderReturn->user?->notify(new AppNotification(
            title: 'Pengajuan retur diperbarui',
            message: "Status retur invoice {$orderReturn->payment?->invoice_number} menjadi {$validated['status']}.",
            kind: 'return',
            payload: ['return_id' => $orderReturn->id, 'status' => $validated['status']],
        ));

        return response()->json(['success' => true, 'data' => $orderReturn->fresh()]);
    }

    public function refund(Request $request, OrderReturn $orderReturn, ReturnRefundService $refunds)
    {
        $validated = $request->validate([
            'method' => ['required', 'in:midtrans,manual'],
            'amount' => ['nullable', 'numeric', 'min:1'],
            'reference' => ['required_if:method,manual', 'nullable', 'string', 'max:255'],
        ]);

        try {
            $processed = $refunds->process($orderReturn, $validated);
        } catch (\RuntimeException $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 502);
        }

        return response()->json(['success' => true, 'data' => $processed]);
    }
}
