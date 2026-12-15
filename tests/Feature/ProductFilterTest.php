<?php

namespace Tests\Feature;

use App\Models\produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductFilterTest extends TestCase
{
    use RefreshDatabase;

    private function seedProducts(): void
    {
        produk::create(['nama_produk' => 'Murah', 'harga' => 10000, 'stok' => 5, 'terjual' => 1, 'berat' => 500]);
        produk::create(['nama_produk' => 'Sedang', 'harga' => 50000, 'stok' => 5, 'terjual' => 9, 'berat' => 500]);
        produk::create(['nama_produk' => 'Mahal', 'harga' => 200000, 'stok' => 0, 'terjual' => 3, 'berat' => 500]);
    }

    public function test_products_can_be_sorted_by_price_ascending(): void
    {
        $this->seedProducts();

        $response = $this->getJson('/api/products?sort=price_asc');
        $response->assertOk();

        $names = array_map(
            fn (array $item) => $item['nama'],
            $response->json('data.items'),
        );

        $this->assertSame(['Murah', 'Sedang', 'Mahal'], $names);
    }

    public function test_products_can_be_sorted_by_best_selling(): void
    {
        $this->seedProducts();

        $response = $this->getJson('/api/products?sort=best_selling');
        $response->assertOk();

        $names = array_map(
            fn (array $item) => $item['nama'],
            $response->json('data.items'),
        );

        $this->assertSame(['Sedang', 'Mahal', 'Murah'], $names);
    }

    public function test_products_can_be_filtered_by_price_range_and_stock(): void
    {
        $this->seedProducts();

        $response = $this->getJson('/api/products?min_price=20000&max_price=100000&in_stock=1');
        $response->assertOk();

        $names = array_map(
            fn (array $item) => $item['nama'],
            $response->json('data.items'),
        );

        $this->assertSame(['Sedang'], $names);
    }
}
