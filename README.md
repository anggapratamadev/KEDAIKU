# ☕ Kedaiku Coffee Shop - Web Application

Sistem Informasi Pemesanan & Manajemen Operasional Coffee Shop berbasis PHP & MySQL. Dirancang untuk memudahkan pelanggan dalam memesan produk kopi secara online/takeaway serta memfasilitasi admin dan owner dalam mengelola pesanan, stok bahan baku/gudang, keuangan, dan karyawan secara terintegrasi.

---

## 🚀 Fitur Utama

### 1. Pelanggan (Customer / User)
- **Katalog Produk:** Menampilkan pilihan minuman kopi, non-kopi, dan camilan dengan informasi harga dan ketersediaan stok secara real-time.
- **Pemesanan & Checkout:** Keranjang belanja interaktif dengan opsi pembayaran Transfer Bank atau QRIS.
- **Upload Bukti Pembayaran:** Upload bukti transfer dengan validasi format file dan MIME-type.
- **Nota Digital (Siap Cetak):** Halaman nota digital berdesain rapi yang dapat dicetak langsung (Print/PDF) untuk verifikasi pengambilan pesanan di kedai.
- **Manajemen Akun & Profil:** Ubah nama, nomor telepon, dan foto profil.
- **Lupa Password via OTP Email:** Pengiriman kode verifikasi 6 digit ke email pengguna menggunakan PHPMailer SMTP.

### 2. Administrator (Admin)
- **Dashboard Ringkasan:** Statistik pendapatan lunas, total pesanan masuk, pesanan menunggu verifikasi, dan menu terlaris.
- **Verifikasi Pesanan:** Verifikasi bukti pembayaran pelanggan dengan proteksi path traversal.
- **Restock Otomatis:** Fitur pembatalan pesanan yang secara otomatis mengembalikan stok produk ke database, dan verifikasi ulang jika diperlukan.
- **Penyerahan Pesanan:** Menandai pesanan yang telah diambil/diserahkan kepada pelanggan.
- **Kelola Produk:** Tambah, perbarui informasi, stok, harga, serta foto produk dengan validasi upload yang aman.

### 3. Pemilik (Owner)
- **Dashboard Eksekutif:** Visualisasi omset, performa operasional kedai, dan laporan transaksi.
- **Laporan Keuangan:** Rekapitulasi arus kas masuk dan pengeluaran.
- **Manajemen Gudang & Logistik:** Pemantauan mutasi stok biji kopi, susu, sirup, dan kemasan.
- **Manajemen Karyawan:** Penjadwalan shift barista/staff dan perhitungan gaji karyawan.
- **Kelola Akun Admin:** Kontrol hak akses tim administrator kedai.

---

## 🛠️ Teknologi yang Digunakan

- **Backend:** PHP 8.1+ (Procedural & Object-Oriented MySQLi dengan Prepared Statements)
- **Database:** MySQL / MariaDB (`kopi_db`)
- **Frontend:** HTML5, CSS3, Bootstrap 5.3, FontAwesome 6, Google Fonts (Poppins & Playfair Display)
- **Email Service:** PHPMailer 6.x (SMTP TLS/SSL)
- **Server:** Apache / Laragon
- **Metodologi Pengembangan:** Agile Scrum (Lihat dokumen lengkap: [AGILE_SPRINT_PLANNING.md](AGILE_SPRINT_PLANNING.md))

---

## ⚙️ Panduan Instalasi & Konfigurasi

### 1. Prasyarat
- Web server lokal seperti **Laragon** atau **XAMPP** dengan PHP versi 8.1 ke atas.
- MySQL server aktif.

### 2. Clone atau Letakkan Folder Project
Letakkan folder project di direktori web server Anda:
- Laragon: `C:\laragon\www\PPL-KEDAIKU`
- XAMPP: `C:\xampp\htdocs\PPL-KEDAIKU`

### 3. Import Database
1. Buka `phpMyAdmin` (misal: `http://localhost/phpmyadmin`).
2. Buat database baru bernama `kopi_db`.
3. Import file `database/kopi_db.sql` ke dalam database `kopi_db`.

### 4. Konfigurasi Database
Salin `config.database.example.php` menjadi `config.database.php`, lalu sesuaikan host, port, username, password, dan nama database. File `config.database.php` tidak masuk Git.

### 5. Konfigurasi Email SMTP (`config_mail.php`)
Salin file template `config_mail.example.php` menjadi `config_mail.php`:
```bash
cp config_mail.example.php config_mail.php
```
Buka file `config_mail.php` dan sesuaikan dengan akun Gmail atau SMTP Anda:
```php
return [
    'smtp_host'   => 'smtp.gmail.com',
    'smtp_user'   => 'your_email@gmail.com',
    'smtp_pass'   => 'your_gmail_app_password', // Buat Google App Password
    'smtp_port'   => 587,
    'smtp_secure' => 'tls',
    'from_email'  => 'no-reply@kedaiku.com',
    'from_name'   => 'Kedaiku Coffee Shop',
];
```

---

## 🔑 Akun Awal

Dump database tidak menyertakan akun pengguna atau kata sandi bawaan. Setelah mengimpor database, daftarkan akun pelanggan melalui halaman registrasi. Untuk membuka fitur owner dan admin, buat akun dengan role yang sesuai di tabel `users`; simpan kata sandi sebagai hash dari `password_hash()` PHP, bukan teks biasa. Jangan gunakan kredensial demo yang dibagikan secara publik.

---

## 🔒 Peningkatan Keamanan Terpasang

1. **Prepared Statements:** Mengeliminasi celah SQL Injection pada alur login, lupa password OTP, checkout/pemesanan, verifikasi status, restock pembatalan, profil, dan pengelolaan produk.
2. **Kalkulasi Total Tagihan Sisi Server:** Mencegah manipulasi harga/total belanja dari inspect element client.
3. **Validasi File Upload:** Membatasi ekstensi file yang diperbolehkan (`jpg`, `jpeg`, `png`, `webp`) dan memeriksa integritas MIME type server-side.
4. **Isolasi Folder Upload:** Penambahan aturan `.htaccess` di direktori `assets/gambar/` dan `assets/foto/` untuk memblokir eksekusi skrip PHP backdoor.
5. **Pencegahan Path Traversal & XSS:** Sanitasi parameter `$_GET['file']` pada halaman peninjauan bukti transfer (`admin/lihat_bukti.php`) dengan `basename()` dan `realpath()`.
6. **Perlindungan Kredensial:** Pemisahan file credential email ke `config_mail.php` yang diabaikan oleh `.gitignore`.

## Lisensi

Proyek ini menggunakan lisensi MIT. Lihat file [LICENSE](LICENSE) untuk ketentuannya.
