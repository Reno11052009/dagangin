<?php

namespace Tests\Feature;

use App\Models\OrderReturn;
use App\Models\Payment;
use App\Models\produk;
use App\Models\Seller;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SellerBalanceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejected_withdrawal_refunds_seller_balance_once(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $sellerUser = User::factory()->create();
        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'nama_toko' => 'Toko Saldo',
            'alamat' => 'Jl. Saldo',
            'city_id' => 501,
            'city_name' => 'Kota Bandung',
            'no_telp' => '0800',
            'email' => 'saldo@example.com',
            'balance' => 100000,
        ]);

        $this->actingAs($sellerUser)
            ->post(route('seller.withdrawals.store'), [
                'amount' => 40000,
                'bank_name' => 'BCA',
                'account_number' => '1234567890',
                'account_name' => 'Pemilik Toko',
            ])
            ->assertRedirect(route('seller.withdrawals'));

        $this->assertEquals(60000.0, (float) $seller->fresh()->balance);
        $withdrawal = Withdrawal::firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update', $withdrawal), [
                'status' => 'rejected',
                'notes' => 'Rekening tidak sesuai',
            ])
            ->assertSessionHasNoErrors();

        $this->assertEquals(100000.0, (float) $seller->fresh()->balance);
        $this->assertSame('rejected', $withdrawal->fresh()->status);

        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update', $withdrawal), [
                'status' => 'rejected',
            ])
            ->assertSessionHasErrors('status');

        $this->assertEquals(100000.0, (float) $seller->fresh()->balance);
    }

    public function test_seller_cannot_self_complete_and_buyer_api_confirmation_releases_net_and_shipping_once(): void
    {
        $sellerToken = Str::random(60);
        $sellerUser = User::factory()->create(['api_token' => hash('sha256', $sellerToken)]);
        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'nama_toko' => 'Toko Multi API',
            'alamat' => 'Jl. Multi',
            'city_id' => 501,
            'city_name' => 'Kota Bandung',
            'no_telp' => '0800',
            'email' => 'multi-api@example.com',
            'balance' => 0,
        ]);

        $buyerToken = Str::random(60);
        $buyer = User::factory()->create(['api_token' => hash('sha256', $buyerToken)]);

        $voucher = Voucher::create([
            'code' => 'TOKO10K',
            'seller_id' => $seller->id,
            'type' => 'fixed',
            'value' => 10000,
            'min_purchase' => 50000,
            'is_active' => true,
        ]);

        $p1 = produk::create(['nama_produk' => 'Barang A', 'harga' => 50000, 'stok' => 5, 'terjual' => 1, 'seller_id' => $seller->id]);
        $p2 = produk::create(['nama_produk' => 'Barang B', 'harga' => 30000, 'stok' => 5, 'terjual' => 2, 'seller_id' => $seller->id]);

        $payment = Payment::create([
            'user_id' => $buyer->id,
            'voucher_id' => $voucher->id,
            'voucher_code' => $voucher->code,
            'invoice_number' => 'INV-MULTI-API',
            'customer_name' => $buyer->name,
            'customer_email' => $buyer->email,
            'items' => [
                ['id' => $p1->id, 'nama_produk' => $p1->nama_produk, 'harga' => 50000, 'quantity' => 1, 'seller_id' => $seller->id, 'fulfillment_status' => 'out_for_delivery'],
                ['id' => $p2->id, 'nama_produk' => $p2->nama_produk, 'harga' => 30000, 'quantity' => 2, 'seller_id' => $seller->id, 'fulfillment_status' => 'out_for_delivery'],
            ],
            'subtotal' => 110000,
            'shipping' => [[
                'seller_id' => $seller->id,
                'courier' => 'jne',
                'courier_name' => 'JNE',
                'service' => 'REG',
                'cost' => 20000,
            ]],
            'shipping_cost' => 20000,
            'discount' => 10000,
            'total' => 120000,
            'transaction_id' => 'snap-multi-api',
            'status' => 'settlement',
        ]);

        // Escrow: seller tidak bisa menyelesaikan pesanan sendiri.
        $this->withToken($sellerToken)
            ->postJson("/api/seller/orders/{$payment->invoice_number}/status", ['fulfillment_status' => 'completed'])
            ->assertStatus(422);
        $this->assertEquals(0.0, (float) $seller->fresh()->balance);

        // Pembeli mengonfirmasi pesanan diterima -> saldo toko bertambah bersih + ongkir sekali.
        $this->withToken($buyerToken)
            ->postJson("/api/orders/{$payment->invoice_number}/confirm", ['seller_id' => $seller->id])
            ->assertOk();

        $this->assertEquals(120000.0, (float) $seller->fresh()->balance);

        // Idempoten bila dipanggil ulang.
        $this->withToken($buyerToken)
            ->postJson("/api/orders/{$payment->invoice_number}/confirm", ['seller_id' => $seller->id])
            ->assertOk();

        $this->assertEquals(120000.0, (float) $seller->fresh()->balance);
    }

    public function test_web_buyer_confirmation_and_auto_complete_command_release_balance(): void
    {
        $sellerUser = User::factory()->create();
        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'nama_toko' => 'Toko Multi Web',
            'alamat' => 'Jl. Multi Web',
            'city_id' => 501,
            'city_name' => 'Kota Bandung',
            'no_telp' => '0800',
            'email' => 'multi-web@example.com',
            'balance' => 0,
        ]);

        $buyer = User::factory()->create();

        $voucher = Voucher::create([
            'code' => 'WEB10K',
            'seller_id' => $seller->id,
            'type' => 'fixed',
            'value' => 10000,
            'min_purchase' => 50000,
            'is_active' => true,
        ]);

        $p1 = produk::create(['nama_produk' => 'Barang Web A', 'harga' => 50000, 'stok' => 5, 'terjual' => 1, 'seller_id' => $seller->id]);
        $p2 = produk::create(['nama_produk' => 'Barang Web B', 'harga' => 30000, 'stok' => 5, 'terjual' => 2, 'seller_id' => $seller->id]);

        $payment = Payment::create([
            'user_id' => $buyer->id,
            'voucher_id' => $voucher->id,
            'voucher_code' => $voucher->code,
            'invoice_number' => 'INV-MULTI-WEB',
            'customer_name' => $buyer->name,
            'customer_email' => $buyer->email,
            'items' => [
                ['id' => $p1->id, 'nama_produk' => $p1->nama_produk, 'harga' => 50000, 'quantity' => 1, 'seller_id' => $seller->id, 'fulfillment_status' => 'shipped'],
                ['id' => $p2->id, 'nama_produk' => $p2->nama_produk, 'harga' => 30000, 'quantity' => 2, 'seller_id' => $seller->id, 'fulfillment_status' => 'shipped'],
            ],
            'subtotal' => 110000,
            'shipping' => [[
                'seller_id' => $seller->id,
                'courier' => 'jne',
                'courier_name' => 'JNE',
                'service' => 'REG',
                'cost' => 20000,
            ]],
            'shipping_cost' => 20000,
            'discount' => 10000,
            'total' => 120000,
            'transaction_id' => 'snap-multi-web',
            'status' => 'settlement',
        ]);

        // Seller web tidak bisa langsung menandai completed.
        $this->actingAs($sellerUser)
            ->put(route('seller.orders.update', $payment->invoice_number), ['fulfillment_status' => 'completed'])
            ->assertSessionHasErrors('fulfillment_status');

        $this->actingAs($buyer)
            ->post(route('orders.confirm', $payment->invoice_number), ['seller_id' => $seller->id])
            ->assertSessionHasNoErrors();

        $this->assertEquals(120000.0, (float) $seller->fresh()->balance);

        // Uji auto-complete command: pesanan yang dikirim 8 hari lalu otomatis selesai jika tanpa retur aktif.
        $overduePayment = Payment::create([
            'user_id' => $buyer->id,
            'invoice_number' => 'INV-OVERDUE-1',
            'customer_name' => $buyer->name,
            'customer_email' => $buyer->email,
            'items' => [[
                'id' => $p1->id,
                'nama_produk' => $p1->nama_produk,
                'harga' => 50000,
                'quantity' => 1,
                'seller_id' => $seller->id,
                'fulfillment_status' => 'shipped',
                'tracking_history' => [['status' => 'shipped', 'updated_at' => now()->subDays(8)->toIso8601String()]],
            ]],
            'subtotal' => 50000,
            'shipping' => [['seller_id' => $seller->id, 'courier' => 'jne', 'service' => 'REG', 'cost' => 10000]],
            'shipping_cost' => 10000,
            'total' => 60000,
            'transaction_id' => 'snap-overdue',
            'status' => 'settlement',
        ]);

        // Pesanan dengan retur pending tidak boleh auto-complete.
        $returnPayment = Payment::create([
            'user_id' => $buyer->id,
            'invoice_number' => 'INV-OVERDUE-RET',
            'customer_name' => $buyer->name,
            'customer_email' => $buyer->email,
            'items' => [[
                'id' => $p1->id,
                'nama_produk' => $p1->nama_produk,
                'harga' => 50000,
                'quantity' => 1,
                'seller_id' => $seller->id,
                'fulfillment_status' => 'shipped',
                'tracking_history' => [['status' => 'shipped', 'updated_at' => now()->subDays(9)->toIso8601String()]],
            ]],
            'subtotal' => 50000,
            'shipping' => [['seller_id' => $seller->id, 'courier' => 'jne', 'service' => 'REG', 'cost' => 10000]],
            'shipping_cost' => 10000,
            'total' => 60000,
            'transaction_id' => 'snap-overdue-ret',
            'status' => 'settlement',
        ]);
        OrderReturn::create([
            'payment_id' => $returnPayment->id,
            'user_id' => $buyer->id,
            'product_id' => $p1->id,
            'quantity' => 1,
            'reason' => 'Rusak',
            'proof_image' => 'returns/proof.jpg',
            'status' => 'pending',
        ]);

        $this->artisan('orders:auto-complete', ['--days' => 7])->assertSuccessful();

        $this->assertSame('completed', $overduePayment->fresh()->items[0]['fulfillment_status']);
        $this->assertSame('shipped', $returnPayment->fresh()->items[0]['fulfillment_status']);
        $this->assertEquals(180000.0, (float) $seller->fresh()->balance);
    }
}
