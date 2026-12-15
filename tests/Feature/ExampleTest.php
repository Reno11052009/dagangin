<?php

namespace Tests\Feature;

use App\Models\produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_loads_with_an_empty_catalog(): void
    {
        $this->get('/')->assertOk()->assertSee('Belum ada produk');
    }

    public function test_storefront_exposes_accessible_custom_controls(): void
    {
        produk::create([
            'nama_produk' => 'Laptop Ringan',
            'harga' => 9000000,
            'stok' => 3,
            'terjual' => 0,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('role="combobox"', false)
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('role="dialog" aria-modal="true"', false)
            ->assertSee('Beli sekarang');
    }
}
