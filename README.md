# Dagangin

Dagangin adalah aplikasi marketplace multi-penjual untuk mempertemukan pembeli dan penjual dalam satu platform. Proyek utama ini menyediakan storefront web, proses transaksi, pengelolaan toko dan pesanan, serta API yang dapat digunakan aplikasi Flutter.

## Gambaran aplikasi

- **Pembeli:** menelusuri dan mencari produk, melihat kategori/varian/ulasan, menyimpan wishlist, mengelola alamat, berkomunikasi dengan penjual, memakai voucher, checkout, membayar, melihat invoice dan status pesanan, serta mengajukan retur.
- **Penjual:** mendaftarkan toko, mengelola profil dan katalog, memproses pesanan dan nomor resi, melihat dashboard penjualan, mengelola voucher, dan mengajukan penarikan saldo.
- **Admin:** memoderasi akun dan produk, meninjau retur, serta memproses penarikan.
- **Kanal aplikasi:** halaman web Laravel/Blade untuk penggunaan langsung dan REST API untuk klien Flutter.

## Fitur utama

- Katalog marketplace dengan pencarian, kategori, kondisi barang, stok, berat, gambar, varian, rating, dan rekomendasi.
- Autentikasi, profil, alamat, wishlist, keranjang, dan notifikasi.
- Checkout multi-toko dengan pilihan pengiriman per toko, voucher, invoice PDF, dan pembayaran Midtrans.
- Pengelolaan pesanan, status pemenuhan, pelacakan/resi, pembatalan pembayaran tertunda, dan retur per barang.
- Chat pembeli-penjual serta notifikasi realtime melalui Laravel Reverb.
- Portal penjual dan admin berbasis web serta endpoint API untuk aplikasi Flutter.

## Teknologi

- PHP 8.2+ dan Laravel 12.
- Blade, Vite, Tailwind CSS 4, dan JavaScript untuk antarmuka web.
- Laravel Sanctum dan token API untuk autentikasi klien Flutter.
- Database yang didukung Laravel; `.env.example` menyiapkan PostgreSQL.
- Midtrans untuk pembayaran, RajaOngkir untuk data wilayah dan pilihan ongkos kirim, serta Laravel Reverb untuk broadcasting.

## Menjalankan secara lokal

### Prasyarat

- PHP 8.2+ dengan ekstensi yang dibutuhkan Laravel.
- Composer.
- Node.js dan npm.
- Server database yang sesuai konfigurasi `.env`.

### Instalasi

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Di PowerShell, salin konfigurasi dengan `Copy-Item .env.example .env`.

Atur koneksi database dan konfigurasi integrasi di `.env`, lalu jalankan:

```bash
php artisan migrate
php artisan storage:link
npm run build
php artisan serve
```

Untuk pengembangan dengan server web, Reverb, queue, dan Vite secara bersamaan:

```bash
composer run dev
```

Isi kredensial Midtrans dan RajaOngkir jika ingin menguji pembayaran dan pengiriman. Jangan commit `.env` atau kredensial rahasia. Untuk callback pembayaran, arahkan konfigurasi Midtrans ke `POST /payment/callback`.

## Integrasi dan proses latar

| Konfigurasi | Kegunaan |
| --- | --- |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi database aplikasi. |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION` | Pembayaran Midtrans (gunakan mode sandbox saat pengembangan). |
| `RAJAONGKIR_API_KEY`, `RAJAONGKIR_BASE_URL`, `RAJAONGKIR_TIMEOUT` | Sinkronisasi wilayah dan pengambilan pilihan ongkir. |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME` | Broadcasting realtime. |
| `MAIL_*` | Pengiriman email; konfigurasi contoh menggunakan log. |

Checkout memvalidasi stok dan membuat pesanan dalam transaksi database. Stok ditahan saat pesanan dibuat; pembayaran berstatus pending sampai callback Midtrans memperbarui hasilnya. Pastikan scheduler Laravel berjalan agar pembayaran pending yang kedaluwarsa diproses dan stok dilepas:

```bash
php artisan schedule:work
```

Sinkronisasi data wilayah RajaOngkir:

```bash
php artisan rajaongkir:sync
```

## Struktur proyek

- `app/Http/Controllers` — controller web dan API.
- `app/Models` — model pengguna, produk, toko, pesanan, pembayaran, dan data terkait.
- `app/Services` — layanan checkout, pembayaran, dan pengiriman.
- `app/Notifications` — notifikasi aplikasi.
- `resources/views` — tampilan Blade untuk pembeli, penjual, dan admin.
- `routes/web.php` dan `routes/api.php` — route aplikasi web dan API.
- `database/migrations` dan `database/seeders` — skema serta data awal.

## API untuk aplikasi Flutter

API tersedia dengan prefix `/api`. Route publik mencakup katalog, kategori, toko publik, ulasan, dan data wilayah. Route pengguna memerlukan token dan header berikut:

```http
Authorization: Bearer <token>
Accept: application/json
```

Area API meliputi autentikasi, katalog, keranjang, alamat, pengiriman, voucher, wishlist, rekomendasi, notifikasi, checkout, invoice, pesanan, retur, chat, serta operasi penjual dan admin. Daftar route lengkap dapat dilihat di [routes/api.php](routes/api.php); route web tersedia di [routes/web.php](routes/web.php).

## Perintah berguna

```bash
php artisan route:list
php artisan migrate:status
php artisan test
```
