<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\produk;
use App\Models\Voucher;
use App\Services\CartSyncService;
use App\Services\CheckoutService;
use App\Services\MidtransGateway;
use App\Services\PaymentStatusService;
use App\Services\ShippingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function show(Request $request, CartSyncService $cartSync)
    {
        $cart = $cartSync->items($request->user());

        if ($cart === []) {
            return redirect()->route('products.index')->with('error', 'Keranjang masih kosong.');
        }

        $subtotal = collect($cart)->sum(fn (array $item) => $item['harga'] * $item['quantity']);
        $total = $subtotal;
        $user = $request->user();
        $addresses = $user->addresses()->orderByDesc('is_default')->get();
        $defaultAddressId = $addresses->firstWhere('is_default', true)?->id;

        return view('checkout', compact('cart', 'subtotal', 'total', 'user', 'addresses', 'defaultAddressId'));
    }

    public function updateQuantity(Request $request, CartSyncService $cartSync)
    {
        $validated = $request->validate([
            'line_key' => ['nullable', 'string', 'max:100'],
            'product_id' => ['required_without:line_key', 'nullable', 'uuid', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $key = $validated['line_key'] ?? CartSyncService::lineKey(
            (string) $validated['product_id'],
            isset($validated['variant_id']) ? (int) $validated['variant_id'] : null,
        );

        try {
            $updated = $cartSync->updateQuantity($request->user(), $key, (int) $validated['quantity']);
        } catch (ValidationException $exception) {
            return redirect()->route('checkout.show')->with('error', collect($exception->errors())->flatten()->first() ?? 'Jumlah melebihi stok yang tersedia.');
        }

        if (! $updated) {
            return redirect()->route('checkout.show')->with('error', 'Produk tidak ditemukan di keranjang.');
        }

        return redirect()->route('checkout.show')->with('success', 'Jumlah produk diperbarui.');
    }

    public function checkVoucher(Request $request, CartSyncService $cartSync)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ]);

        $cart = $cartSync->items($request->user());
        if ($cart === []) {
            return response()->json(['success' => false, 'message' => 'Keranjang kosong.'], 422);
        }

        $voucher = Voucher::where('code', Str::upper(trim($validated['code'])))->first();
        if (! $voucher || ! $voucher->isUsable()) {
            return response()->json(['success' => false, 'message' => 'Kode voucher tidak valid atau sudah kedaluwarsa.'], 422);
        }

        $subtotal = collect($cart)->sum(fn (array $item) => $item['harga'] * $item['quantity']);
        $eligibleSubtotal = $voucher->seller_id === null
            ? $subtotal
            : collect($cart)->where('seller_id', $voucher->seller_id)->sum(fn (array $item) => $item['harga'] * $item['quantity']);

        $discount = $voucher->discountFor((float) $eligibleSubtotal);
        if ($discount <= 0) {
            return response()->json(['success' => false, 'message' => 'Minimal belanja untuk voucher ini belum terpenuhi.'], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Voucher berhasil diterapkan.',
            'data' => [
                'code' => $voucher->code,
                'discount' => (float) $discount,
            ],
        ]);
    }

    /**
     * Hitung ongkos kirim untuk keranjang web memakai alamat terpilih.
     */
    public function shippingCost(Request $request, ShippingService $shipping, CartSyncService $cartSync)
    {
        $cart = $cartSync->items($request->user());

        if ($cart === []) {
            return response()->json(['success' => false, 'message' => 'Keranjang kosong.'], 422);
        }

        $validated = $request->validate([
            'address_id' => ['required', 'integer'],
            'couriers' => ['nullable', 'array', 'min:1'],
            'couriers.*' => ['required', 'string', 'in:jne,pos,tiki'],
        ]);

        $address = $request->user()->addresses()->findOrFail($validated['address_id']);
        if (! $address->city_id) {
            return response()->json([
                'success' => false,
                'message' => 'Kota tujuan alamat ini belum terhubung ke RajaOngkir. Edit alamat, pilih kota/kabupaten, lalu simpan.',
            ], 422);
        }

        try {
            $options = $shipping->options(
                array_map(fn ($item, $key) => [
                    'product_id' => $item['id'] ?? $item['product_id'] ?? $key,
                    'variant_id' => $item['variant_id'] ?? null,
                    'quantity' => $item['quantity'],
                ], $cart, array_keys($cart)),
                (int) $address->city_id,
                $validated['couriers'] ?? array_keys(config('rajaongkir.couriers')),
            );
        } catch (\Throwable $exception) {
            Log::warning('Gagal menghitung ongkir checkout web', ['message' => $exception->getMessage()]);

            return response()->json(['success' => false, 'message' => 'Ongkos kirim belum dapat dihitung. '.$exception->getMessage()], 502);
        }

        return response()->json([
            'success' => true,
            'data' => collect($options)->groupBy(fn ($option) => $option['seller_id'] ?? 0)->values(),
            'options' => $options,
        ]);
    }

    public function process(Request $request, CheckoutService $checkout, CartSyncService $cartSync)
    {
        $cart = $cartSync->items($request->user());

        if ($cart === []) {
            return redirect()->route('products.index')->with('error', 'Keranjang masih kosong.');
        }

        $validated = $request->validate([
            'address_id' => ['required', 'integer', 'exists:addresses,id'],
            'shipping_selections' => ['required', 'array', 'min:1'],
            'shipping_selections.*.seller_id' => ['nullable', 'integer', 'min:1'],
            'shipping_selections.*.courier' => ['required', 'string', 'in:jne,pos,tiki'],
            'shipping_selections.*.service' => ['required', 'string', 'max:100'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            $payment = $checkout->create($request->user(), $cart, [
                'finish' => route('payment.success'),
                'unfinish' => route('payment.pending'),
                'error' => route('payment.failed'),
            ], [
                'address_id' => $validated['address_id'],
                'shipping_selections' => $validated['shipping_selections'],
                'voucher_code' => $validated['voucher_code'] ?? null,
            ]);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Checkout gagal', ['message' => $exception->getMessage()]);

            return back()->withInput()->with('error', 'Pesanan belum dapat dibuat. Periksa stok lalu coba lagi.');
        }

        session([
            'payment_id' => $payment->id,
            'snap_token' => $payment->transaction_id,
            'invoice_number' => $payment->invoice_number,
        ]);
        $cartSync->clear($request->user());

        return redirect()->route('payment.show', $payment);
    }

    public function showPayment(int $id)
    {
        $payment = Payment::where('user_id', auth()->id())->findOrFail($id);

        if (! $payment->transaction_id || str_starts_with($payment->transaction_id, 'pending-')) {
            return redirect()->route('checkout.show')->with('error', 'Token pembayaran belum tersedia.');
        }

        if (! config('midtrans.client_key')) {
            Log::error('Midtrans client key belum dikonfigurasi');

            return redirect()->route('checkout.show')->with('error', 'Layanan pembayaran belum siap.');
        }

        return view('payment', [
            'payment' => $payment,
            'snap_token' => $payment->transaction_id,
            'client_key' => config('midtrans.client_key'),
        ]);
    }

    public function paymentSuccess(
        Request $request,
        MidtransGateway $midtrans,
        PaymentStatusService $statuses,
    ) {
        $payment = $this->refreshStatus($this->paymentFromRequest($request), $midtrans, $statuses);

        if ($payment->status !== 'settlement') {
            return view('payment-pending', ['payment' => $payment]);
        }

        return view('payment-success', ['payment' => $payment]);
    }

    public function paymentPending(
        Request $request,
        MidtransGateway $midtrans,
        PaymentStatusService $statuses,
    ) {
        $payment = $this->refreshStatus($this->paymentFromRequest($request), $midtrans, $statuses);

        if ($payment->status === 'settlement') {
            return redirect()->route('payment.success', ['order_id' => $payment->invoice_number]);
        }

        return view('payment-pending', ['payment' => $payment]);
    }

    public function paymentFailed(
        Request $request,
        MidtransGateway $midtrans,
        PaymentStatusService $statuses,
    ) {
        $payment = $this->refreshStatus($this->paymentFromRequest($request), $midtrans, $statuses);

        if ($payment->status === 'pending') {
            return view('payment-pending', ['payment' => $payment]);
        }

        return view('payment-failed', ['payment' => $payment]);
    }

    public function printPaymentPdf(Request $request)
    {
        $payment = $this->paymentFromRequest($request);
        $invoiceData = [
            'invoiceNumber' => $payment->invoice_number,
            'invoiceDate' => $payment->created_at->format('d F Y H:i'),
            'items' => $payment->items,
            'subtotal' => $payment->subtotal,
            'total' => $payment->total,
            'customer_name' => $payment->customer_name,
            'customer_email' => $payment->customer_email,
        ];

        return Pdf::loadView('invoice', $invoiceData)
            ->stream('invoice-'.$payment->invoice_number.'.pdf');
    }

    private function paymentFromRequest(Request $request): Payment
    {
        return Payment::where('invoice_number', $request->query('order_id'))
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }

    private function refreshStatus(
        Payment $payment,
        MidtransGateway $midtrans,
        PaymentStatusService $statuses,
    ): Payment {
        if ($payment->status !== 'pending') {
            return $payment;
        }

        try {
            $remote = $midtrans->status($payment->invoice_number);
            $status = $remote->transaction_status ?? 'pending';

            if (in_array($status, ['settlement', 'capture'], true)) {
                return $statuses->settle($payment, $remote->payment_type ?? null);
            }

            if (in_array($status, ['cancel', 'deny', 'expire'], true)) {
                return $statuses->fail($payment, $status);
            }
        } catch (\Throwable $exception) {
            Log::warning('Status pembayaran belum dapat diperbarui', [
                'invoice' => $payment->invoice_number,
                'message' => $exception->getMessage(),
            ]);
        }

        return $payment->fresh();
    }
}
