<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\produk;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SellerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_dashboard_summarizes_revenue_and_orders(): void
    {
        $token = Str::random(60);
        $sellerUser = User::factory()->create(['api_token' => hash('sha256', $token)]);
        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'nama_toko' => 'Toko Maju',
            'alamat' => 'Jl. Maju',
            'city_id' => 501,
            'city_name' => 'Kota Bandung',
            'no_telp' => '0800',
            'email' => 'maju@example.com',
        ]);

        $product = produk::create([
            'nama_produk' => 'Produk Andalan',
            'harga' => 50000,
            'stok' => 10,
            'terjual' => 0,
            'berat' => 1000,
            'seller_id' => $seller->id,
        ]);

        Payment::create([
            'user_id' => User::factory()->create()->id,
            'invoice_number' => 'INV-SELLER-1',
            'customer_name' => 'Pembeli',
            'customer_email' => 'beli@example.com',
            'items' => [[
                'id' => $product->id,
                'nama_produk' => $product->nama_produk,
                'harga' => 50000,
                'quantity' => 2,
                'seller_id' => $seller->id,
                'fulfillment_status' => 'new',
            ]],
            'subtotal' => 100000,
            'total' => 100000,
            'transaction_id' => 'snap-seller-1',
            'status' => 'settlement',
        ]);

        $response = $this->withToken($token)->getJson('/api/seller/dashboard');
        $response->assertOk()
            ->assertJsonPath('data.order_count', 1)
            ->assertJsonPath('data.pending_shipment', 1)
            ->assertJsonPath('data.product_count', 1);

        $this->assertEquals(100000, $response->json('data.revenue'));
        $this->assertCount(1, $response->json('data.top_products'));
        $this->assertSame(2, $response->json('data.top_products.0.terjual_pesanan'));
    }

    public function test_non_seller_cannot_access_dashboard(): void
    {
        $token = Str::random(60);
        User::factory()->create(['api_token' => hash('sha256', $token)]);

        $this->withToken($token)->getJson('/api/seller/dashboard')->assertForbidden();
    }
}
