<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\City;
use App\Models\OrderReturn;
use App\Models\Payment;
use App\Models\produk;
use App\Models\ProductVariant;
use App\Models\Province;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use App\Models\Voucher;
use App\Services\MidtransGateway;
use App\Services\ShippingService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

class MarketplaceFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(string $name = 'Toko Uji'): array
    {
        $token = Str::random(60);
        $user = User::factory()->create(['api_token' => hash('sha256', $token)]);
        $seller = Seller::create([
            'user_id' => $user->id,
            'nama_toko' => $name,
            'alamat' => 'Jl. Merdeka',
            'city_id' => 501,
            'city_name' => 'Kota Bandung',
            'no_telp' => '081234',
            'email' => Str::slug($name).'@example.com',
            'balance' => 200000,
        ]);

        return [$user, $seller, $token];
    }

    public function test_seller_can_reply_to_own_product_review_and_other_seller_is_forbidden(): void
    {
        [$sellerUser, $seller, $sellerToken] = $this->makeSeller('Toko Pemilik');
        [, , $otherToken] = $this->makeSeller('Toko Lain');
        $buyer = User::factory()->create();

        $product = produk::create([
            'nama_produk' => 'Headset Studio',
            'harga' => 150000,
            'stok' => 5,
            'seller_id' => $seller->id,
        ]);
        $review = Review::create([
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'Suara jernih!',
        ]);

        $this->withToken($otherToken)
            ->postJson("/api/seller/reviews/{$review->id}/reply", ['seller_reply' => 'Bukan produk saya'])
            ->assertForbidden();

        $this->withToken($sellerToken)
            ->postJson("/api/seller/reviews/{$review->id}/reply", ['seller_reply' => 'Terima kasih kak!'])
            ->assertOk()
            ->assertJsonPath('data.seller_reply', 'Terima kasih kak!');

        $this->getJson("/api/products/{$product->id}/reviews")
            ->assertOk()
            ->assertJsonPath('data.reviews.0.seller_reply', 'Terima kasih kak!');

        $this->assertSame(1, $buyer->fresh()->notifications()->count());

        // Web reply juga bekerja untuk pemilik toko.
        $this->actingAs($sellerUser)
            ->post(route('seller.reviews.reply', $review->id), ['seller_reply' => 'Balasan dari web'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Balasan dari web', $review->fresh()->seller_reply);
    }

    public function test_email_verification_tracks_real_status_and_fulfills_signed_link(): void
    {
        Notification::fake();

        $res = $this->postJson('/api/auth/register', [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'password123',
        ])->assertCreated();

        $res->assertJsonPath('data.user.email_verified', false);
        $token = $res->json('data.token');
        $user = User::where('email', 'budi@example.com')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class);

        $this->withToken($token)
            ->postJson('/api/auth/email/resend')
            ->assertOk();

        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)->get($verifyUrl)->assertRedirect(route('products.index'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email_verified', true);
    }

    public function test_admin_and_seller_can_manage_vouchers_and_web_cart_syncs_variants_with_voucher_checkout(): void
    {
        $adminToken = Str::random(60);
        $admin = User::factory()->create(['api_token' => hash('sha256', $adminToken)]);
        $admin->forceFill(['is_admin' => true])->save();

        [$sellerUser, $seller] = $this->makeSeller('Toko Varian');

        // Admin membuat voucher platform via API & Web.
        $this->withToken($adminToken)->postJson('/api/admin/vouchers', [
            'code' => 'PLAT15K',
            'type' => 'fixed',
            'value' => 15000,
            'min_purchase' => 50000,
        ])->assertCreated()->assertJsonPath('data.code', 'PLAT15K');

        $this->actingAs($admin)->post(route('admin.vouchers.store'), [
            'code' => 'WEBPLAT10',
            'type' => 'percent',
            'value' => 10,
            'min_purchase' => 50000,
            'max_discount' => 25000,
        ])->assertRedirect(route('admin.index', ['tab' => 'vouchers']));

        // Seller membuat produk dengan varian dan voucher toko di Web.
        $this->actingAs($sellerUser)->post(route('seller.products.store'), [
            'nama_produk' => 'Kaos Dagangin',
            'condition' => 'new',
            'harga' => 100000,
            'stok' => 10,
            'berat' => 300,
            'variants' => [
                ['name' => 'Hitam L', 'price_adjustment' => 10000, 'stock' => 5],
            ],
        ])->assertRedirect(route('seller.dashboard', ['tab' => 'product']));

        $product = produk::with('variants')->where('seller_id', $seller->id)->firstOrFail();
        $this->assertCount(1, $product->variants);
        $variant = $product->variants->first();

        $this->actingAs($sellerUser)->post(route('seller.vouchers.store'), [
            'code' => 'TOKO5K',
            'type' => 'fixed',
            'value' => 5000,
            'min_purchase' => 50000,
        ])->assertRedirect(route('seller.dashboard', ['tab' => 'vouchers']));

        // Pembeli login menambah produk bervarian di Web -> tersimpan di tabel cart_items (sinkron Flutter).
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        // Cek voucher web AJAX.
        $this->actingAs($buyer)->postJson(route('checkout.voucher'), ['code' => 'PLAT15K'])
            ->assertOk()
            ->assertJsonPath('data.discount', 15000);

        // Checkout web dengan voucher & varian.
        $province = Province::create(['id' => 1, 'name' => 'Jawa Barat']);
        $city = City::create(['id' => 501, 'province_id' => $province->id, 'name' => 'Bandung', 'type' => 'Kota', 'postal_code' => '40111']);
        $address = Address::create([
            'user_id' => $buyer->id,
            'label' => 'Rumah',
            'recipient_name' => $buyer->name,
            'phone' => '0812',
            'address' => 'Jl. Asia Afrika',
            'province_id' => $province->id,
            'city_id' => $city->id,
            'province_name' => 'Jawa Barat',
            'city_name' => 'Kota Bandung',
            'is_default' => true,
        ]);

        $this->mock(MidtransGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('createSnapToken')->once()->andReturn('snap-web-voucher');
        });
        $this->mock(ShippingService::class, function (MockInterface $mock) use ($seller) {
            $mock->shouldReceive('resolve')->once()->andReturn([
                'shipping' => [[
                    'seller_id' => $seller->id,
                    'seller_name' => $seller->nama_toko,
                    'courier' => 'jne',
                    'courier_name' => 'JNE',
                    'service' => 'REG',
                    'cost' => 10000,
                    'etd' => '2',
                ]],
                'shipping_cost' => 10000,
            ]);
        });

        $this->actingAs($buyer)->post(route('checkout.process'), [
            'address_id' => $address->id,
            'shipping_selections' => [[
                'seller_id' => $seller->id,
                'courier' => 'jne',
                'service' => 'REG',
            ]],
            'voucher_code' => 'PLAT15K',
        ])->assertRedirect();

        // Harga 100k + adj 10k + ongkir 10k - voucher 15k = 105k, cart_items kosong.
        $this->assertDatabaseHas('payments', [
            'user_id' => $buyer->id,
            'voucher_code' => 'PLAT15K',
            'discount' => 15000,
            'total' => 105000,
        ]);
        $this->assertSame(0, CartItem::where('user_id', $buyer->id)->count());
    }

    public function test_web_item_scoped_return_admin_refund_storefront_and_tracking(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        [, $seller] = $this->makeSeller('Toko Retur');
        $buyerToken = Str::random(60);
        $buyer = User::factory()->create(['api_token' => hash('sha256', $buyerToken)]);

        $product = produk::create([
            'nama_produk' => 'Speaker Mini',
            'harga' => 80000,
            'stok' => 5,
            'seller_id' => $seller->id,
        ]);

        // Halaman etalase publik toko web.
        $this->get(route('sellers.show', $seller->id))
            ->assertOk()
            ->assertSee('Toko Retur')
            ->assertSee('Speaker Mini');

        $payment = Payment::create([
            'user_id' => $buyer->id,
            'invoice_number' => 'INV-RET-WEB',
            'customer_name' => $buyer->name,
            'customer_email' => $buyer->email,
            'items' => [[
                'id' => $product->id,
                'nama_produk' => $product->nama_produk,
                'harga' => 80000,
                'quantity' => 2,
                'seller_id' => $seller->id,
                'seller_name' => $seller->nama_toko,
                'fulfillment_status' => 'completed',
                'resi' => 'JNE999999',
                'courier' => 'JNE',
                'tracking_history' => [['status' => 'completed', 'updated_at' => now()->toIso8601String()]],
            ]],
            'subtotal' => 160000,
            'total' => 160000,
            'transaction_id' => 'snap-ret-web',
            'status' => 'settlement',
        ]);

        // Halaman tracking web & API.
        $this->actingAs($buyer)->get(route('orders.tracking', $payment->invoice_number))
            ->assertOk()
            ->assertSee('JNE999999');
        $this->withToken($buyerToken)->getJson("/api/orders/{$payment->invoice_number}/tracking")
            ->assertOk()
            ->assertJsonPath('data.shipments.0.resi', 'JNE999999');

        // Retur per item lewat web.
        $this->actingAs($buyer)->post(route('orders.return', $payment->id), [
            'item_key' => $product->id,
            'quantity' => 1,
            'reason' => 'Suara pecah',
            'proof_image' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHas('success');

        $orderReturn = OrderReturn::firstOrFail();
        $this->assertSame($product->id, $orderReturn->product_id);
        $this->assertSame(1, (int) $orderReturn->quantity);

        // Admin menyetujui lalu memproses refund manual lewat web -> saldo seller terpotong 80.000.
        $this->actingAs($admin)->put(route('admin.returns.update', $orderReturn), [
            'status' => 'approved',
            'notes' => 'Disetujui',
        ])->assertSessionHas('success');

        $this->actingAs($admin)->post(route('admin.returns.refund', $orderReturn), [
            'method' => 'manual',
            'reference' => 'TRF-001',
        ])->assertSessionHas('success');

        $this->assertSame('completed', $orderReturn->fresh()->status);
        $this->assertSame('succeeded', $orderReturn->fresh()->refund_status);
        $this->assertEquals(120000.0, (float) $seller->fresh()->balance);
    }
}
