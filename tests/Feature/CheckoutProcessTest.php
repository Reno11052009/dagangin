<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\City;
use App\Models\Payment;
use App\Models\produk;
use App\Models\Province;
use App\Models\User;
use App\Services\MidtransGateway;
use App\Services\PaymentStatusService;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

class CheckoutProcessTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_checkout_with_server_prices(): void
    {
        $token = Str::random(60);
        $user = User::factory()->create(['api_token' => hash('sha256', $token)]);
        $product = produk::create([
            'nama_produk' => 'Keyboard Hangat',
            'harga' => 125000,
            'stok' => 10,
            'terjual' => 0,
            'berat' => 1000,
        ]);

        $address = $this->makeAddress($user, 501);

        $this->mock(MidtransGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('createSnapToken')
                ->once()
                ->withArgs(function (array $transaction) {
                    $itemsTotal = collect($transaction['item_details'])
                        ->sum(fn (array $item) => $item['price'] * $item['quantity']);
                    $shippingLines = collect($transaction['item_details'])
                        ->filter(fn (array $item) => str_starts_with($item['id'], 'shipping-') || $item['id'] === 'ongkir');

                    return $transaction['transaction_details']['gross_amount'] === 270000
                        && $itemsTotal === $transaction['transaction_details']['gross_amount']
                        && $shippingLines->count() === 1;
                })
                ->andReturn('snap-token-test');
        });

        $this->mock(ShippingService::class, function (MockInterface $mock) {
            $mock->shouldReceive('resolve')->once()->andReturn([
                'shipping' => [[
                    'seller_id' => null,
                    'seller_name' => null,
                    'origin_city_id' => 1,
                    'origin_city' => 'Kota Asal',
                    'weight' => 2000,
                    'courier' => 'jne',
                    'courier_name' => 'JNE',
                    'service' => 'REG',
                    'description' => 'Layanan Reguler',
                    'cost' => 20000,
                    'etd' => '2',
                ]],
                'shipping_cost' => 20000,
            ]);
        });

        $response = $this->withToken($token)->postJson('/api/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'address_id' => $address->id,
            'shipping_selections' => [[
                'seller_id' => null,
                'courier' => 'jne',
                'service' => 'REG',
            ]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.subtotal', 250000)
            ->assertJsonPath('data.shipping_cost', 20000)
            ->assertJsonPath('data.total', 270000)
            ->assertJsonPath('data.snap_token', 'snap-token-test');
        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'customer_email' => $user->email,
            'shipping_cost' => 20000,
            'total' => 270000,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stok' => 8]);
    }

    private function makeAddress(User $user, int $cityId): Address
    {
        $province = Province::create(['id' => 1, 'name' => 'Jawa Barat']);
        $city = City::create([
            'id' => $cityId,
            'province_id' => $province->id,
            'name' => 'Bandung',
            'type' => 'Kota',
            'postal_code' => '40111',
        ]);

        return Address::create([
            'user_id' => $user->id,
            'label' => 'Rumah',
            'recipient_name' => $user->name,
            'phone' => '08123456789',
            'address' => 'Jl. Merdeka No. 1',
            'province_id' => $province->id,
            'city_id' => $city->id,
            'province_name' => 'Jawa Barat',
            'city_name' => 'Kota Bandung',
            'is_default' => true,
        ]);
    }

    public function test_stock_changes_are_idempotent_across_payment_callbacks(): void
    {
        $user = User::factory()->create();
        $product = produk::create([
            'nama_produk' => 'Mouse Ramah',
            'harga' => 50000,
            'stok' => 8,
            'terjual' => 0,
        ]);
        $payment = Payment::create([
            'user_id' => $user->id,
            'invoice_number' => 'INV-TEST-001',
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'items' => [['id' => $product->id, 'nama_produk' => $product->nama_produk, 'harga' => 50000, 'quantity' => 2]],
            'subtotal' => 100000,
            'total' => 100000,
            'transaction_id' => 'snap-001',
            'status' => 'pending',
            'stock_reserved_at' => now(),
        ]);

        $service = app(PaymentStatusService::class);
        $service->settle($payment, 'qris');
        $service->settle($payment->fresh(), 'qris');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stok' => 8, 'terjual' => 2]);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'settlement']);
    }

    public function test_raw_api_token_is_matched_against_its_hash(): void
    {
        $token = Str::random(60);
        $user = User::factory()->create(['api_token' => hash('sha256', $token)]);

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_invoice_status_is_verified_and_limited_to_its_owner(): void
    {
        $token = Str::random(60);
        $owner = User::factory()->create(['api_token' => hash('sha256', $token)]);
        $otherToken = Str::random(60);
        User::factory()->create(['api_token' => hash('sha256', $otherToken)]);
        $product = produk::create([
            'nama_produk' => 'Headset Nyaman',
            'harga' => 75000,
            'stok' => 4,
            'terjual' => 0,
        ]);
        $payment = Payment::create([
            'user_id' => $owner->id,
            'invoice_number' => 'INV-TEST-STATUS',
            'customer_name' => $owner->name,
            'customer_email' => $owner->email,
            'items' => [['id' => $product->id, 'nama_produk' => $product->nama_produk, 'harga' => 75000, 'quantity' => 1]],
            'subtotal' => 75000,
            'total' => 75000,
            'transaction_id' => 'snap-status',
            'status' => 'pending',
            'stock_reserved_at' => now(),
        ]);

        $this->mock(MidtransGateway::class, function (MockInterface $mock) {
            $mock->shouldReceive('status')->once()->andReturn((object) [
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
            ]);
        });

        $this->withToken($token)->getJson('/api/invoices/'.$payment->invoice_number)
            ->assertOk()
            ->assertJsonPath('data.status', 'settlement')
            ->assertJsonPath('data.total', 75000);
        $this->withToken($otherToken)->getJson('/api/invoices/'.$payment->invoice_number)
            ->assertNotFound();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'terjual' => 1]);
    }
}
