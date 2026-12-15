<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\produk;
use App\Models\Seller;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Kategori::query()->pluck('id', 'slug');
        $sellerId = Seller::query()->whereHas('user', fn ($query) => $query->where('email', 'seller@example.com'))->value('id');
        $products = [
            ['nama_produk' => 'Keyboard', 'kategori' => 'aksesori-komputer', 'stok' => 100, 'harga' => 100000, 'berat' => 700],
            ['nama_produk' => 'Mouse', 'kategori' => 'aksesori-komputer', 'stok' => 100, 'harga' => 100000, 'berat' => 200],
            ['nama_produk' => 'Monitor', 'kategori' => 'komputer-laptop', 'stok' => 30, 'harga' => 1500000, 'berat' => 5000],
            ['nama_produk' => 'Headset', 'kategori' => 'audio', 'stok' => 50, 'harga' => 250000, 'berat' => 400],
            ['nama_produk' => 'Mousepad', 'kategori' => 'aksesori-komputer', 'stok' => 80, 'harga' => 50000, 'berat' => 300],
            ['nama_produk' => 'Webcam', 'kategori' => 'aksesori-komputer', 'stok' => 25, 'harga' => 200000, 'berat' => 350],
            ['nama_produk' => 'Speaker', 'kategori' => 'audio', 'stok' => 30, 'harga' => 300000, 'berat' => 1200],
            ['nama_produk' => 'Flashdisk 32GB', 'kategori' => 'penyimpanan-data', 'stok' => 100, 'harga' => 80000, 'berat' => 50],
            ['nama_produk' => 'Harddisk 1TB', 'kategori' => 'penyimpanan-data', 'stok' => 20, 'harga' => 750000, 'berat' => 500],
            ['nama_produk' => 'Laptop Stand', 'kategori' => 'aksesori-komputer', 'stok' => 40, 'harga' => 150000, 'berat' => 900],
        ];

        foreach ($products as $product) {
            $categorySlug = $product['kategori'];
            unset($product['kategori']);

            $productModel = produk::firstOrCreate(
                ['nama_produk' => $product['nama_produk']],
                [
                    ...$product,
                    'kategori_id' => $categories[$categorySlug] ?? null,
                    'deskripsi' => 'Produk '.$product['nama_produk'].' untuk kebutuhan sehari-hari.',
                    'terjual' => 0,
                    'seller_id' => $sellerId,
                ],
            );

            if ($sellerId && !$productModel->seller_id) {
                $productModel->update(['seller_id' => $sellerId]);
            }
        }
    }
}
