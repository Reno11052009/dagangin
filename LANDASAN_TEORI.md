# Landasan Teori Dagangin

Dokumen ini merupakan draf landasan teori untuk laporan dan bahan presentasi proyek Dagangin. Sesuaikan gaya sitasi, nomor bab, serta format daftar pustaka dengan pedoman kampus.

## 1. Perdagangan Elektronik

Perdagangan elektronik (e-commerce) adalah kegiatan jual beli barang atau jasa yang dilakukan dengan dukungan jaringan dan sistem elektronik. Dalam marketplace, penyedia platform mempertemukan banyak penjual dengan pembeli, menyediakan fasilitas katalog dan transaksi, serta membantu pengelolaan informasi pesanan. Dagangin menerapkan pola marketplace multi-penjual: produk terhubung ke toko penjual, sedangkan pembeli dapat menjelajahi katalog dan bertransaksi melalui satu aplikasi.

## 2. Marketplace Multi-Penjual

Marketplace menyediakan ruang digital bagi beberapa penjual untuk menawarkan produk kepada calon pembeli. Platform umumnya memfasilitasi pencarian produk, identitas toko, informasi harga dan stok, komunikasi, transaksi, serta pemantauan pesanan. Pemisahan peran diperlukan agar pembeli, penjual, dan administrator memperoleh fungsi sesuai tanggung jawabnya.

Pada Dagangin, pembeli menggunakan katalog, keranjang, checkout, pembayaran, ulasan, dan retur. Penjual mengelola toko, produk, pesanan, voucher, dan penarikan. Administrator menangani moderasi akun/produk dan proses tertentu seperti retur dan penarikan.

## 3. Sistem Informasi Berbasis Web

Sistem informasi berbasis web mengolah data melalui komponen antarmuka, logika aplikasi, dan penyimpanan data yang diakses melalui jaringan. Browser mengirim permintaan ke server; server menjalankan aturan bisnis dan membaca atau memperbarui basis data, kemudian mengirimkan respons untuk ditampilkan kepada pengguna.

Dagangin menyediakan antarmuka web yang dibangun dengan Laravel Blade dan juga endpoint API. Dengan demikian, fungsi bisnis seperti katalog dan transaksi dapat digunakan melalui web, sementara API melayani aplikasi Flutter.

## 4. Arsitektur Client–Server dan REST API

Dalam arsitektur client–server, client mengirim permintaan layanan dan server memprosesnya. REST (Representational State Transfer) merupakan gaya arsitektur untuk layanan web yang menggunakan sumber daya dan metode HTTP. API memungkinkan dua aplikasi bertukar data tanpa harus menggunakan antarmuka yang sama.

API Dagangin menggunakan prefix `/api`, format respons untuk klien, dan autentikasi token pada operasi terlindungi. Klien Flutter dapat meminta data katalog atau mengirim operasi akun, keranjang, checkout, dan pesanan melalui endpoint yang didefinisikan di `routes/api.php`.

## 5. Framework Laravel dan Pola MVC

Laravel adalah framework aplikasi web berbasis PHP yang menyediakan routing, middleware, validasi, ORM, migrasi basis data, autentikasi, dan fasilitas pengujian. Aplikasi Dagangin menggunakan struktur yang mengikuti pola Model–View–Controller (MVC): model mewakili data dan relasi, view menyajikan halaman Blade, sedangkan controller menerima permintaan dan mengatur respons. Logika transaksi tertentu dipisah ke kelas service, misalnya layanan checkout dan pembayaran.

Pola ini membantu memisahkan tanggung jawab antarkomponen. Route mengarahkan permintaan, middleware membatasi akses berdasarkan kondisi pengguna/peran, model mengelola data melalui Eloquent, dan view menampilkan hasil untuk pengguna web.

## 6. Basis Data Relasional

Basis data relasional menyimpan data pada tabel yang saling terhubung melalui kunci. Relasi membantu menjaga konsistensi dan mengurangi duplikasi data. Pada marketplace, entitas umum mencakup pengguna, penjual, produk, kategori, alamat, pembayaran/pesanan, ulasan, voucher, dan retur.

Skema Dagangin dikelola menggunakan migrasi Laravel. Model seperti `User`, `Seller`, `produk`, `Payment`, `Address`, dan `Review` merepresentasikan entitas serta relasinya. Identitas produk dan pengguna menggunakan UUID pada implementasi saat ini, sementara beberapa tabel terkait memakai ID numerik.

## 7. Autentikasi, Otorisasi, dan Peran Pengguna

Autentikasi memverifikasi identitas pengguna, sedangkan otorisasi menentukan tindakan yang boleh dilakukan identitas tersebut. Sistem berbasis peran membatasi fungsi berdasarkan tugas pengguna. Praktik keamanan juga mencakup validasi masukan, pembatasan percobaan pada endpoint sensitif, dan perlindungan kredensial.

Dagangin membedakan pengguna pembeli, penjual, dan admin melalui middleware serta status akun. API menggunakan token untuk mengidentifikasi klien yang telah masuk; halaman web menggunakan sesi. Operasi seperti pengelolaan produk penjual dan moderasi admin dilindungi sesuai peran.

## 8. Keranjang, Checkout, dan Konsistensi Transaksi

Keranjang menampung pilihan barang sebelum pesanan dikonfirmasi. Checkout mengubah pilihan tersebut menjadi transaksi dengan memeriksa ketersediaan produk, jumlah, harga, alamat, ongkos kirim, dan voucher. Konsistensi penting agar beberapa permintaan bersamaan tidak menyebabkan stok terjual melebihi jumlah yang tersedia.

Pada Dagangin, proses pembuatan pesanan dijalankan dalam transaksi basis data. Produk dan stok dikunci saat validasi, stok dikurangi ketika pesanan dibuat, dan pembayaran dimulai dalam status pending. Stok dapat dilepas ketika pembayaran gagal atau kedaluwarsa melalui proses status pembayaran dan scheduler.

## 9. Payment Gateway dan Pembayaran Daring

Payment gateway adalah layanan perantara yang menghubungkan aplikasi penjual dengan metode pembayaran dan memproses informasi transaksi. Integrasi ini memungkinkan aplikasi membuat transaksi dan menerima pembaruan status dari penyedia pembayaran. Status transaksi harus diverifikasi agar sistem dapat membedakan pembayaran tertunda, berhasil, gagal, atau kedaluwarsa.

Dagangin mengintegrasikan Midtrans untuk pembuatan transaksi pembayaran dan menerima callback pada endpoint backend. Aplikasi menyimpan invoice, total, rincian barang, dan status pembayaran. Konfigurasi sandbox disarankan selama pengembangan; penggunaan produksi memerlukan kredensial dan konfigurasi yang sesuai.

## 10. Pengiriman dan Perhitungan Ongkos Kirim

Perhitungan pengiriman membutuhkan data alamat tujuan dan atribut barang seperti berat. Pada marketplace multi-penjual, barang dapat berasal dari beberapa toko sehingga pilihan layanan dan biaya dapat dihitung untuk masing-masing toko atau asal pengiriman.

Dagangin mengintegrasikan RajaOngkir untuk data wilayah dan pilihan layanan pengiriman. Data provinsi dan kota dapat disimpan di basis data lokal, sementara proses checkout menggunakan pilihan pengiriman untuk menyusun rincian ongkir pesanan.

## 11. Ulasan dan Rekomendasi Produk

Ulasan pengguna dapat menyampaikan pengalaman terhadap produk dan membantu calon pembeli menilai produk. Rating agregat merangkum penilaian menjadi ukuran yang lebih mudah dibandingkan. Wishlist merekam minat pengguna dan dapat menjadi salah satu sumber sinyal untuk menyarankan produk.

Dagangin menyediakan ulasan dan rating produk, wishlist, produk serupa, serta rekomendasi yang menggunakan kategori wishlist. Fitur rekomendasi yang dijelaskan di sini adalah berbasis aturan/kategori sebagaimana terlihat pada cakupan endpoint, bukan klaim sistem pembelajaran mesin.

## 12. Komunikasi dan Notifikasi Realtime

Komunikasi langsung membantu pembeli dan penjual membahas produk atau transaksi. Notifikasi memberi tahu pengguna tentang peristiwa yang relevan, misalnya pesanan baru atau perubahan status. Broadcasting realtime menyebarkan peristiwa ke klien yang terhubung tanpa pengguna harus memuat ulang halaman secara manual.

Dagangin menyediakan chat dan notifikasi aplikasi. Laravel Reverb digunakan sebagai layanan broadcasting untuk mendukung pembaruan realtime; queue Laravel juga digunakan untuk pekerjaan latar sesuai konfigurasi aplikasi.

## 13. Pengujian Perangkat Lunak

Pengujian perangkat lunak memeriksa apakah sistem berperilaku sesuai kebutuhan. Pengujian dapat dilakukan pada unit logika, integrasi antarkomponen, dan alur fungsional dari sudut pandang pengguna. Kasus uji marketplace dapat mencakup autentikasi, validasi stok, checkout, callback pembayaran, otorisasi peran, serta perubahan status pesanan.

> **Catatan penulisan:** bagian ini adalah dasar teori umum dan pemetaan terhadap fitur yang ditemukan dalam kode, bukan hasil evaluasi kualitas atau bukti bahwa setiap skenario sudah lulus pengujian. Sajikan hasil pengujian berdasarkan pelaksanaan aktual.

## Ringkasan untuk Slide PPT

### Slide 1 — Konsep Dagangin

- Marketplace multi-penjual yang menghubungkan pembeli dengan toko.
- Akses melalui storefront web dan aplikasi Flutter melalui API.
- Peran utama: pembeli, penjual, dan administrator.

### Slide 2 — Teknologi dan Arsitektur

- Laravel 12 dan PHP sebagai aplikasi sisi server.
- Blade untuk antarmuka web; REST API untuk klien Flutter.
- Basis data relasional dikelola melalui Eloquent dan migrasi.
- Autentikasi menggunakan sesi web dan token API.

### Slide 3 — Alur Transaksi

1. Pembeli memilih produk dan menyimpannya di keranjang.
2. Sistem memvalidasi stok, alamat, voucher, dan pilihan pengiriman.
3. Sistem membuat invoice dan menahan stok dalam transaksi basis data.
4. Midtrans memproses pembayaran dan mengirim callback status.
5. Penjual memproses pesanan; pembeli dapat melacak pesanan dan mengajukan retur.

### Slide 4 — Dukungan Marketplace

- Penjual mengelola toko, katalog, pesanan, voucher, dan penarikan.
- Admin memoderasi produk/akun dan menangani retur serta penarikan.
- Ulasan, wishlist, rekomendasi kategori, chat, dan notifikasi mendukung pengalaman pengguna.
- RajaOngkir menyediakan data wilayah dan layanan pengiriman.

## Rujukan Awal

Gunakan edisi yang benar-benar dijadikan acuan dan sesuaikan format bibliografi dengan pedoman institusi.

1. Laudon, K. C., & Traver, C. G. *E-commerce: Business, Technology, Society*. Pearson. (Pilih edisi yang digunakan.)
2. Pressman, R. S., & Maxim, B. R. *Software Engineering: A Practitioner's Approach*. McGraw-Hill. (Pilih edisi yang digunakan.)
3. Sommerville, I. *Software Engineering*. Pearson. (Pilih edisi yang digunakan.)
4. Laravel. *Laravel Documentation*. https://laravel.com/docs
5. Fielding, R. T. (2000). *Architectural Styles and the Design of Network-based Software Architectures*. Doctoral dissertation, University of California, Irvine.
6. Midtrans. *Midtrans Documentation*. https://docs.midtrans.com/
7. RajaOngkir. *Dokumentasi API RajaOngkir*. https://rajaongkir.com/
