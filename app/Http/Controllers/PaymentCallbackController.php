<?php

namespace App\Http\Controllers;

use App\Mail\checkoutmail;
use App\Models\Payment;
use App\Services\PaymentStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentCallbackController extends Controller
{
    public function handle(Request $request, PaymentStatusService $statuses)
    {
        $signature = hash(
            'sha512',
            $request->order_id.$request->status_code.$request->gross_amount.config('midtrans.server_key')
        );

        if (! hash_equals($signature, (string) $request->signature_key)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $payment = Payment::where('invoice_number', $request->order_id)->first();

        if (! $payment) {
            return response()->json(['message' => 'Pembayaran tidak ditemukan.'], 404);
        }

        $previousStatus = $payment->status;
        $transactionStatus = $request->transaction_status;

        if ($transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && $request->fraud_status === 'accept')) {
            $payment = $statuses->settle($payment, $request->payment_type);
        } elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'], true)) {
            $payment = $statuses->fail($payment, $transactionStatus);
        }

        if ($previousStatus !== 'settlement' && $payment->status === 'settlement' && $payment->customer_email) {
            try {
                Mail::to($payment->customer_email)->send(new checkoutmail((object) $payment->toArray()));
            } catch (\Throwable $exception) {
                Log::warning('Email pembayaran gagal dikirim', ['message' => $exception->getMessage()]);
            }
        }

        return response()->json(['message' => 'Notifikasi diterima.']);
    }
}
