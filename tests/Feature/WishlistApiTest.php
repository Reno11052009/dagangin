<?php

namespace Tests\Feature;

use App\Models\produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WishlistApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_adds_and_removes_a_product_from_favorites(): void
    {
        $token = Str::random(60);
        $user = User::factory()->create(['api_token' => hash('sha256', $token)]);
        $product = produk::create([
            'nama_produk' => 'Kipas Angin',
            'harga' => 150000,
            'stok' => 3,
            'terjual' => 0,
            'berat' => 2000,
        ]);

        $this->withToken($token)->postJson("/api/wishlists/{$product->id}")
            ->assertCreated()
            ->assertJsonPath('data.favorited', true);

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $this->withToken($token)->getJson('/api/wishlists/ids')
            ->assertOk()
            ->assertJsonPath('data.0', $product->id);

        $this->withToken($token)->postJson("/api/wishlists/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.favorited', false);

        $this->assertDatabaseCount('wishlists', 0);
    }

    public function test_wishlist_requires_authentication(): void
    {
        $product = produk::create([
            'nama_produk' => 'Kipas Angin',
            'harga' => 150000,
            'stok' => 3,
            'terjual' => 0,
            'berat' => 2000,
        ]);

        $this->postJson("/api/wishlists/{$product->id}")->assertUnauthorized();
    }
}
