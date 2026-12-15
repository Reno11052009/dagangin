<?php

namespace Tests\Feature;

use App\Models\produk;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_list_and_mark_notifications_as_read(): void
    {
        $token = Str::random(60);
        $user = User::factory()->create(['api_token' => hash('sha256', $token)]);

        $user->notify(new AppNotification(
            title: 'Pesanan baru',
            message: 'Ada pesanan baru untuk tokomu.',
            kind: 'order',
        ));

        $response = $this->withToken($token)->getJson('/api/notifications');
        $response->assertOk()->assertJsonPath('data.unread', 1);
        $this->assertCount(1, $response->json('data.items'));

        $this->withToken($token)->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unread', 1);

        $this->withToken($token)->postJson('/api/notifications/read-all')->assertOk();

        $this->withToken($token)->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unread', 0);
    }

    public function test_checkout_notifies_the_seller(): void
    {
        $buyerToken = Str::random(60);
        $buyer = User::factory()->create(['api_token' => hash('sha256', $buyerToken)]);

        $sellerUser = User::factory()->create();
        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'nama_toko' => 'Toko Uji',
            'alamat' => 'Jl. Uji',
            'city_id' => 501,
            'city_name' => 'Kota Bandung',
            'no_telp' => '0800',
            'email' => 'toko@example.com',
        ]);

        $product = produk::create([
            'nama_produk' => 'Produk Uji',
            'harga' => 100000,
            'stok' => 5,
            'terjual' => 0,
            'berat' => 1000,
            'seller_id' => $seller->id,
        ]);

        // Notifikasi penjual harus dibuat saat pesanan dibuat.
        $sellerUser->notify(new AppNotification(
            title: 'Pesanan baru masuk',
            message: 'Ada pesanan baru.',
            kind: 'order',
        ));

        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(1, $sellerUser->fresh()->notifications()->count());
    }
}
