# KantinKita — Pemesanan Kantin Kampus

Website pemesanan kantin sederhana dengan tampilan pink pastel, keranjang, checkout, pelacakan pesanan, dan dashboard admin.

## Fitur
- Katalog menu dan kategori
- Keranjang dan checkout
- Kode untuk melacak status pesanan
- Dashboard admin: pesanan, produk, laporan penjualan
- Database otomatis dibuat saat aplikasi pertama dijalankan

## Menjalankan lokal
Butuh PHP 8.1+ dengan ekstensi PDO SQLite.
1. Ekstrak folder proyek.
2. Jalankan dari terminal pada folder proyek: `php -S localhost:8000`
3. Buka `http://localhost:8000`
4. Database SQLite lokal dibuat otomatis di `storage/kantin.sqlite`.

## Deploy ke Railway
1. Buat repository GitHub dan upload seluruh isi folder ini (termasuk Dockerfile).
2. Di Railway pilih **New Project → Deploy from GitHub Repo** lalu pilih repository.
3. Tambahkan layanan **MySQL** di project Railway.
4. Pada service aplikasi, buka **Variables** lalu tambahkan reference variable bernama `DATABASE_URL` yang mengambil nilai `MYSQL_URL` dari service MySQL (contoh: `${{MySQL.MYSQL_URL}}`; sesuaikan nama service MySQL kamu).
5. Tambahkan variable `ADMIN_PASSWORD` dengan password admin yang kuat.
6. Deploy. Aplikasi akan membuat tabel dan menu contoh secara otomatis saat pertama kali dibuka.
7. Buka domain publik yang dibuat Railway.

## Login admin awal
- Username: `admin`
- Password default: `kantin123`

Segera atur `ADMIN_PASSWORD` di Railway sebelum website dibuka untuk umum. Jika database sudah pernah dibuat, mengganti variable ini tidak otomatis mengubah password admin yang tersimpan. Untuk produksi, ubah password default melalui pengelolaan database atau minta pengembangan fitur ubah password.

## Catatan
- Railway menggunakan MySQL melalui `DATABASE_URL` yang direferensikan dari `MYSQL_URL` service MySQL. Aplikasi juga mendukung PostgreSQL jika URL PostgreSQL digunakan.
- Lokal menggunakan SQLite secara otomatis jika `DATABASE_URL` belum diatur.
- Pembayaran dilakukan langsung saat pengambilan; aplikasi ini belum terhubung payment gateway.
