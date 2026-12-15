<?php

namespace Tests\Feature;

use App\Models\produk;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VoucherApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_voucher_check_computes_percentage_discount_with_cap(): void
    {
        $token = Str::random(60);
        User::factory()->create(['api_token' => hash('sha256', $token)]);
        $product = produk::create([
            'nama_produk' => 'Monitor',
            'harga' => 100000,
            'stok' => 5,
            'terjual' => 0,
            'berat' => 3000,
        ]);

        Voucher::create([
            'code' => 'HEMAT10',
            'type' => 'percent',
            'value' => 10,
            'min_purchase' => 50000,
            'max_discount' => 25000,
            'is_active' => true,
        ]);

        // 10% dari 200.000 = 20.000 (di bawah cap 25.000).
        $this->withToken($token)->postJson('/api/vouchers/check', [
            'code' => 'hemat10',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertOk()
            ->assertJsonPath('data.code', 'HEMAT10')
            ->assertJsonPath('data.discount', 20000);
    }

    public function test_voucher_rejects_below_minimum_purchase(): void
    {
        $token = Str::random(60);
        User::factory()->create(['api_token' => hash('sha256', $token)]);
        $product = produk::create([
            'nama_produk' => 'Monitor',
            'harga' => 10000,
            'stok' => 5,
            'terjual' => 0,
            'berat' => 3000,
        ]);

        Voucher::create([
            'code' => 'BESAR',
            'type' => 'fixed',
            'value' => 5000,
            'min_purchase' => 100000,
            'is_active' => true,
        ]);

        $this->withToken($token)->postJson('/api/vouchers/check', [
            'code' => 'BESAR',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422);
    }

    public function test_expired_voucher_is_rejected(): void
    {
        $token = Str::random(60);
        User::factory()->create(['api_token' => hash('sha256', $token)]);
        $product = produk::create([
            'nama_produk' => 'Monitor',
            'harga' => 100000,
            'stok' => 5,
            'terjual' => 0,
            'berat' => 3000,
        ]);

        Voucher::create([
            'code' => 'KADALUARSA',
            'type' => 'fixed',
            'value' => 10000,
            'is_active' => true,
            'expires_at' => now()->subDay(),
        ]);

        $this->withToken($token)->postJson('/api/vouchers/check', [
            'code' => 'KADALUARSA',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422);
    }
}
