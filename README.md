# ☕ Kedaiku Coffee Shop - Web Application

Sistem Informasi Pemesanan & Manajemen Operasional Coffee Shop berbasis PHP & MySQL. Dirancang untuk memudahkan pelanggan dalam memesan produk kopi secara online/takeaway serta memfasilitasi admin dan owner dalam mengelola pesanan, stok bahan baku/gudang, keuangan, dan karyawan secara terintegrasi.

---

## 🚀 Fitur Utama

### 1. Pelanggan (Customer / User)
- **Katalog Produk:** Menampilkan pilihan minuman kopi, non-kopi, dan camilan dengan informasi harga dan ketersediaan stok secara real-time.
- **Pemesanan & Checkout:** Keranjang belanja dengan opsi Transfer Bank atau QRIS, serta pilihan pickup atau delivery.
- **Upload Bukti Pembayaran:** Upload bukti transfer dengan validasi format file dan MIME-type.
- **Alamat Akun:** Email dan alamat tersimpan saat pendaftaran, lalu digunakan untuk mengisi checkout. Provinsi/kota dipilih berantai dengan default Jawa Timur/Kabupaten Tuban.
- **Pelacakan Pesanan:** Pelanggan dapat melihat status pembayaran/pesanan dan mengonfirmasi pesanan delivery sudah sampai.
- **Nota Digital (Siap Cetak):** Halaman nota digital yang dapat dicetak langsung (Print/PDF).
- **Manajemen Akun & Profil:** Ubah nama, nomor telepon, dan foto profil.
- **Lupa Password via OTP Email:** Pengiriman kode verifikasi 6 digit ke email pengguna menggunakan PHPMailer SMTP.

### 2. Administrator (Admin)
- **Dashboard Ringkasan:** Statistik pendapatan lunas, total pesanan masuk, pesanan menunggu verifikasi, dan menu terlaris.
- **Verifikasi Pesanan:** Bukti pembayaran yang valid mengubah status dari `pending` menjadi `diproses`.
- **Pembatalan Pesanan:** Pembatalan mengembalikan stok produk secara otomatis.
- **Penyerahan Pesanan:** Pickup langsung menjadi `selesai` saat admin menekan **Serahkan**. Delivery berubah menjadi `dikirim`, lalu menunggu konfirmasi pelanggan.
- **Kelola Produk:** Tambah, perbarui informasi, stok, harga, serta foto produk dengan validasi upload yang aman.

### 3. Pemilik (Owner)
- **Dashboard Eksekutif:** Visualisasi omset, performa operasional kedai, dan laporan transaksi.
- **Laporan Keuangan:** Rekapitulasi arus kas masuk dan pengeluaran.
- **Manajemen Gudang & Logistik:** Stok berkurang otomatis saat pesanan dibuat dan dikembalikan saat pesanan dibatalkan; halaman gudang menampilkan stok terkini.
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
- Laragon: `C:\laragon\www\KEDAIKU`
- XAMPP: `C:\xampp\htdocs\KEDAIKU`

### 3. Import Database
1. Buka `phpMyAdmin` (misal: `http://localhost/phpmyadmin`).
2. Buat database baru bernama `kopi_db`.
3. Import file `database/kopi_db.sql` ke dalam database `kopi_db`.
4. Pastikan MySQL Event Scheduler aktif (`SHOW VARIABLES LIKE 'event_scheduler';`). Event `ev_auto_alpa_karyawan` memproses status Alpa, sedangkan `ev_auto_selesaikan_pesanan` menyelesaikan pickup yang sudah diserahkan dan delivery yang belum dikonfirmasi setelah 3 hari.
5. Untuk database lama yang gagal mendaftar dengan error `Unknown column 'email'`, jalankan `database/migrations/20261202_sync_users_registration_schema.sql` satu kali.
6. Untuk database lama yang menampilkan error `Unknown column 'user_id'` pada riwayat pesanan atau checkout, jalankan `database/migrations/20261202_add_order_user_id.sql` satu kali. Pesanan lama akan tetap tersimpan, tetapi tidak akan otomatis dikaitkan ke akun karena pemiliknya tidak bisa dipastikan.
7. Jalankan `database/migrations/20261210_order_lifecycle.sql` satu kali untuk menambahkan timestamp status dan event penyelesaian otomatis, lalu `database/migrations/20261210_pickup_complete_on_handover.sql` untuk menyelaraskan penyelesaian pickup pada database lama.
8. Alur pesanan: `pending` (menunggu verifikasi pembayaran) -> `diproses` (pembayaran diverifikasi). Pickup menjadi `selesai` saat admin menekan **Serahkan**. Delivery menjadi `dikirim` sampai pelanggan mengonfirmasi sudah sampai, atau otomatis menjadi `selesai` setelah 3 hari.
9. Jangan import ulang seluruh dump ke database yang sudah berisi data.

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

## 🔑 Akun Awal & Data Demo

Dump database tidak menyertakan akun login atau kata sandi bawaan. Daftarkan akun pelanggan melalui halaman registrasi. Akun Owner harus disiapkan terpisah dengan role `owner` dan kata sandi yang disimpan sebagai hash `password_hash()` PHP. Setelah masuk sebagai Owner, buat **satu akun Admin bersama** melalui menu **Kelola Akun Admin**; karyawan menggunakan akun Admin yang sama, bukan akun login masing-masing.

Daftar karyawan demo yang digunakan:
- Angga
- Fifi
- Salwa
- Aisyah
- Sofia

Nama-nama tersebut adalah data karyawan demo, bukan username. File `database/kopi_db.sql` tidak menambahkan data karyawan ini secara otomatis. Setelah menyiapkan akun Owner, tambahkan karyawan yang belum ada melalui menu **Jadwal Karyawan**. Atur gaji mereka melalui menu **Data Gaji**. Jangan menyimpan kata sandi atau kredensial login di README maupun Git.

---

## 🔒 Peningkatan Keamanan Terpasang

1. **Prepared Statements:** Mengeliminasi celah SQL Injection pada alur login, lupa password OTP, checkout/pemesanan, verifikasi status, restock pembatalan, profil, dan pengelolaan produk.
2. **Kalkulasi Total Tagihan Sisi Server:** Mencegah manipulasi harga/total belanja dari inspect element client.
3. **Validasi File Upload:** Membatasi ekstensi file yang diperbolehkan (`jpg`, `jpeg`, `png`, `webp`) dan memeriksa integritas MIME type server-side.
4. **Isolasi Folder Upload:** Penambahan aturan `.htaccess` di direktori `assets/gambar/` dan `assets/foto/` untuk memblokir eksekusi skrip PHP backdoor.
5. **Pencegahan Path Traversal & XSS:** Sanitasi parameter `$_GET['file']` pada halaman peninjauan bukti transfer (`admin/lihat_bukti.php`) dengan `basename()` dan `realpath()`.
6. **Perlindungan Kredensial:** Pemisahan file credential email ke `config_mail.php` yang diabaikan oleh `.gitignore`.
7. **Isolasi Sesi Portal:** User, Admin, dan Owner memakai cookie sesi berbeda agar sesi login/logout antar-portal tidak saling menimpa. Setelah pembaruan pertama, setiap role perlu login kembali satu kali.

## Lisensi

Proyek ini menggunakan lisensi MIT. Lihat file [LICENSE](LICENSE) untuk ketentuannya.
