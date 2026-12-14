# VINStyle Marketplace

Aplikasi PHP + MySQL sederhana untuk marketplace fashion multi-role. Folder VINStyle di luar `fashionstyle/` tetap terpisah dan tidak diubah oleh aplikasi ini.

## Menjalankan di XAMPP

1. Buka XAMPP Control Panel, lalu nyalakan **Apache** dan **MySQL**.
2. Buka `http://localhost/website_informasi_toko_baju/fashionstyle/`.
3. Database `fashionstyle_marketplace` dan tabel dibuat otomatis saat halaman pertama diakses. Sesuaikan variabel environment `FASHIONSTYLE_DB_HOST`, `FASHIONSTYLE_DB_PORT`, `FASHIONSTYLE_DB_NAME`, `FASHIONSTYLE_DB_USER`, dan `FASHIONSTYLE_DB_PASS` jika konfigurasi MySQL berbeda.

Akun demo dibuat otomatis pada inisialisasi database pertama:

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Admin | `admin@vinstyle.test` | `admin123` |
| Penjual | `seller@vinstyle.test` | `seller123` |
| Pembeli | `buyer@vinstyle.test` | `buyer123` |

Ganti kata sandi demo sebelum aplikasi dipakai di lingkungan publik. Pendaftaran publik hanya menerima pembeli dan penjual; admin dikelola oleh admin yang sudah masuk.

## Modul

- Katalog, pencarian, kategori, dan detail produk beserta ukuran/warna/stok.
- Registrasi/login berbasis peran dan dashboard admin/penjual.
- Produk baru penjual masuk antrean moderasi admin. Setelah disetujui, penjual mengaktifkan listing agar produk tampil untuk pembeli.
- Upload produk JPG, PNG, atau WEBP maksimum 5 MB.
- Keranjang, checkout transaksional, pengurangan stok, riwayat pesanan, dan pembaruan status seller per item toko.
- Status seller berjalan berurutan: menunggu, diproses, dikirim, selesai. Pembeli dapat membatalkan pesanan yang masih menunggu; stok dikembalikan otomatis.
- Admin dapat mengelola akun, moderasi produk, dan status pesanan.
