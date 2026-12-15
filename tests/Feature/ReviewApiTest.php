<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReviewApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): array
    {
        $token = Str::random(60);
        $user = User::factory()->create(['api_token' => hash('sha256', $token)]);

        return [$user, $token];
    }

    public function test_user_cannot_review_before_completing_an_order(): void
    {
        [$user, $token] = $this->makeUser();
        $product = produk::create([
            'nama_produk' => 'Lampu Meja',
            'harga' => 90000,
            'stok' => 5,
            'terjual' => 0,
            'berat' => 500,
        ]);

        $this->withToken($token)->postJson("/api/products/{$product->id}/reviews", [
            'rating' => 5,
            'comment' => 'Bagus',
        ])->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_user_can_review_after_order_is_completed(): void
    {
        [$user, $token] = $this->makeUser();
        $product = produk::create([
            'nama_produk' => 'Lampu Meja',
            'harga' => 90000,
            'stok' => 5,
            'terjual' => 0,
            'berat' => 500,
        ]);

        Payment::create([
            'user_id' => $user->id,
            'invoice_number' => 'INV-REVIEW-1',
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'items' => [[
                'id' => $product->id,
                'nama_produk' => $product->nama_produk,
                'harga' => 90000,
                'quantity' => 1,
                'fulfillment_status' => 'completed',
            ]],
            'subtotal' => 90000,
            'total' => 90000,
            'transaction_id' => 'snap-review',
            'status' => 'settlement',
        ]);

        $this->withToken($token)->postJson("/api/products/{$product->id}/reviews", [
            'rating' => 4,
            'comment' => 'Sesuai deskripsi',
        ])->assertCreated()->assertJsonPath('data.rating', 4);

        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => 4,
        ]);

        // Ringkasan publik menampilkan rata-rata terbaru.
        $this->getJson("/api/products/{$product->id}/reviews")
            ->assertOk()
            ->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.average', 4);
    }
}
