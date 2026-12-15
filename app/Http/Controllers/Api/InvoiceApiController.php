<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\MidtransGateway;
use App\Services\PaymentStatusService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InvoiceApiController extends Controller
{
    public function show(
        Request $request,
        string $invoice,
        MidtransGateway $midtrans,
        PaymentStatusService $statuses,
    ): JsonResponse {
        $payment = Payment::query()
            ->with('address')
            ->where('invoice_number', $invoice)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($payment->status === 'pending') {
            try {
                $remote = $midtrans->status($payment->invoice_number);
                $remoteStatus = $remote->transaction_status ?? 'pending';

                if (in_array($remoteStatus, ['settlement', 'capture'], true)) {
                    $payment = $statuses->settle($payment, $remote->payment_type ?? null);
                } elseif (in_array($remoteStatus, ['cancel', 'deny', 'expire'], true)) {
                    $payment = $statuses->fail($payment, $remoteStatus);
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $payment->id,
                'payment_id' => $payment->id,
                'invoice_number' => $payment->invoice_number,
                'status' => $payment->status,
                'subtotal' => (float) $payment->subtotal,
                'shipping_cost' => (float) $payment->shipping_cost,
                'shipping' => $payment->shipping,
                'courier' => $payment->courier,
                'discount' => (float) $payment->discount,
                'voucher_code' => $payment->voucher_code,
                'total' => (float) $payment->total,
                'items' => $payment->items,
                'address' => $payment->address ? [
                    'label' => $payment->address->label,
                    'recipient_name' => $payment->address->recipient_name,
                    'phone' => $payment->address->phone,
                    'address' => $payment->address->address,
                    'city_name' => $payment->address->city_name,
                    'province_name' => $payment->address->province_name,
                    'postal_code' => $payment->address->postal_code,
                ] : null,
                'customer' => [
                    'name' => $payment->customer_name,
                    'email' => $payment->customer_email,
                ],
                'created_at' => $payment->created_at?->toIso8601String(),
                'paid_at' => $payment->paid_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Unduh invoice sebagai PDF. Pemilik invoice saja yang boleh mengakses.
     */
    public function downloadPdf(Request $request, string $invoice): Response
    {
        $payment = Payment::query()
            ->with('address')
            ->where('invoice_number', $invoice)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $pdf = Pdf::loadView('invoice', [
            'invoiceNumber' => $payment->invoice_number,
            'invoiceDate' => $payment->created_at->format('d F Y H:i'),
            'items' => $payment->items,
            'subtotal' => $payment->subtotal,
            'shippingCost' => $payment->shipping_cost,
            'courier' => $payment->courier,
            'total' => $payment->total,
            'customer_name' => $payment->customer_name,
            'customer_email' => $payment->customer_email,
        ]);

        return $pdf->download('invoice-'.$payment->invoice_number.'.pdf');
    }
}
