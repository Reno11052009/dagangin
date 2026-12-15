<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['nama_kategori' => 'Komputer & Laptop', 'deskripsi' => 'Perangkat komputer dan aksesorinya.'],
            ['nama_kategori' => 'Aksesori Komputer', 'deskripsi' => 'Aksesori untuk komputer dan laptop.'],
            ['nama_kategori' => 'Audio', 'deskripsi' => 'Perangkat audio dan headset.'],
            ['nama_kategori' => 'Penyimpanan Data', 'deskripsi' => 'Media penyimpanan digital.'],
            ['nama_kategori' => 'Ponsel & Tablet', 'deskripsi' => 'Ponsel, tablet, dan perangkat pendukungnya.'],
            ['nama_kategori' => 'Aksesori Ponsel', 'deskripsi' => 'Pelindung, kabel, charger, dan aksesori ponsel.'],
            ['nama_kategori' => 'Kamera & Fotografi', 'deskripsi' => 'Kamera, lensa, dan perlengkapan fotografi.'],
            ['nama_kategori' => 'Gaming', 'deskripsi' => 'Konsol, permainan, dan aksesori gaming.'],
            ['nama_kategori' => 'Elektronik Rumah', 'deskripsi' => 'Peralatan elektronik untuk kebutuhan rumah.'],
            ['nama_kategori' => 'Peralatan Rumah Tangga', 'deskripsi' => 'Perlengkapan rumah dan kebutuhan sehari-hari.'],
            ['nama_kategori' => 'Fashion Pria', 'deskripsi' => 'Pakaian, alas kaki, dan aksesori pria.'],
            ['nama_kategori' => 'Fashion Wanita', 'deskripsi' => 'Pakaian, alas kaki, dan aksesori wanita.'],
            ['nama_kategori' => 'Kesehatan & Kecantikan', 'deskripsi' => 'Produk perawatan diri, kesehatan, dan kecantikan.'],
            ['nama_kategori' => 'Olahraga & Outdoor', 'deskripsi' => 'Peralatan olahraga dan aktivitas luar ruang.'],
            ['nama_kategori' => 'Buku & Alat Tulis', 'deskripsi' => 'Buku, perlengkapan sekolah, dan alat tulis.'],
            ['nama_kategori' => 'Makanan & Minuman', 'deskripsi' => 'Makanan kemasan dan minuman.'],
            ['nama_kategori' => 'Otomotif', 'deskripsi' => 'Suku cadang dan aksesori kendaraan.'],
            ['nama_kategori' => 'Lainnya', 'deskripsi' => 'Produk yang belum sesuai kategori lainnya.'],
        ];

        foreach ($categories as $category) {
            Kategori::firstOrCreate(
                ['slug' => Str::slug($category['nama_kategori'])],
                $category,
            );
        }
    }
}
