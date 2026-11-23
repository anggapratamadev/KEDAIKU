# 📊 Dokumentasi Perencanaan Agile & Sprint - Kedaiku Coffee Shop
**Mata Kuliah:** Praktikum Rekayasa Perangkat Lunak / Pemrograman Perangkat Lunak (PPL)  
**Metodologi Pengembangan:** Agile Framework (Scrum)

---

## 1. Gambaran Umum & Metodologi

Pengembangan sistem **Kedaiku Coffee Shop** menggunakan metodologi **Agile Scrum** yang bersifat iteratif dan inkremental. Pendekatan ini memungkinkan penambahan modul secara bertahap (mulai dari pemesanan pelanggan, operasional admin, manajemen gudang, hingga modul eksekutif owner) dengan umpan balik cepat dan fleksibilitas tinggi terhadap perubahan kebutuhan.

```mermaid
flowchart LR
    A["📋 Product Backlog<br/>(Daftar Kebutuhan)"] --> B["🎯 Sprint Planning<br/>(Pemisahan Task & Estimasi)"]
    B --> C["🏃 Sprint Backlog<br/>(Sprint 1 - 4)"]
    C --> D["⚡ Development & Daily Standup<br/>(Coding & Unit Testing)"]
    D --> E["📦 Shippable Product Increment<br/>(Fitur Siap Uji)"]
    E --> F["🔍 Sprint Review & Retrospective<br/>(Evaluasi & Perbaikan)"]
    F -.->|"Iterasi Berikutnya"| B
```

---

## 2. Struktur Tim Scrum

- **Product Owner:** Bertanggung jawab atas nilai bisnis aplikasi, memprioritaskan fitur modul owner (laporan keuangan, gudang, penggajian).
- **Scrum Master:** Memastikan prinsip Agile dijalankan, menghilangkan hambatan (blocker) teknis, dan mengawal timeline sprint.
- **Development Team (Fullstack Developer):** Mengimplementasikan kode backend (PHP 8.1, MySQLi Prepared Statements), database (`kopi_db`), serta frontend responsif (Bootstrap 5).

---

## 3. Product Backlog & User Stories

| ID Story | Aktor | Pernyataan Kebutuhan (User Story) | Prioritas | Story Points |
|---|---|---|:---:|:---:|
| **US-01** | Pengunjung/User | *Sebagai pelanggan, saya ingin melihat katalog menu kopi dan camilan agar dapat memilih produk yang ingin saya beli.* | High | 3 |
| **US-02** | Pengunjung/User | *Sebagai pelanggan, saya ingin mendaftar dan login akun agar riwayat transaksi saya tersimpan.* | High | 5 |
| **US-03** | User | *Sebagai pelanggan, saya ingin memesan menu dan mengunggah bukti bayar (Transfer/QRIS) agar pesanan dapat diproses.* | High | 8 |
| **US-04** | User | *Sebagai pelanggan, saya ingin mengunduh nota digital (PDF) agar dapat ditunjukkan saat mengambil pesanan di kedai.* | Medium | 5 |
| **US-05** | User | *Sebagai pelanggan, saya ingin melakukan reset password via OTP email jika lupa kata sandi.* | Medium | 5 |
| **US-06** | Admin | *Sebagai admin, saya ingin melihat dan memverifikasi pesanan masuk serta bukti transfer pelanggan.* | High | 5 |
| **US-07** | Admin | *Sebagai admin, saya ingin membatalkan pesanan palsu dan mengembalikan stok produk (auto restock).* | High | 5 |
| **US-08** | Admin & Owner | *Sebagai admin/owner, saya ingin mencatat pergerakan stok gudang (masuk/keluar) agar ketersediaan bahan selalu terpantau.* | High | 8 |
| **US-09** | Admin | *Sebagai admin, saya ingin menandai pesanan yang sudah diambil pelanggan di kasir.* | Medium | 3 |
| **US-10** | Owner | *Sebagai owner, saya ingin melihat laporan keuangan berdasarkan rentang tanggal agar mengetahui omset bersih transaksi lunas.* | High | 5 |
| **US-11** | Owner | *Sebagai owner, saya ingin menjadwalkan shift kerja karyawan (jam mulai dan selesai) agar operasional teratur.* | Medium | 5 |
| **US-12** | Owner | *Sebagai owner, saya ingin mengelola data gaji dan status karyawan secara privat tanpa bisa diakses/diedit oleh admin.* | High | 8 |

---

## 4. Rincian Perencanaan Sprint (Sprint Breakdown)

```mermaid
gantt
    title Timeline Perencanaan Sprint - Kedaiku Coffee Shop
    dateFormat  YYYY-MM-DD
    section Sprint 1: Katalog & User
    Katalog Produk & Autentikasi User       :done, s1, 2026-09-01, 14d
    section Sprint 2: Pemesanan & Nota
    Checkout, Upload Bukti & Nota Digital  :done, s2, 2026-09-15, 14d
    section Sprint 3: Operasional & Gudang
    Verifikasi Admin & Mutasi Gudang       :done, s3, 2026-09-29, 14d
    section Sprint 4: Modul Khusus Owner
    Keuangan, Jadwal & Kelola Gaji Owner   :done, s4, 2026-10-13, 14d
```

### 🔹 Sprint 1: Pondasi Sistem, Katalog & Autentikasi Pengguna
- **Tujuan (Sprint Goal):** Menyediakan portal katalog menu kopi yang menarik dan sistem autentikasi pengguna.
- **Sprint Backlog:**
  - Desain skema database dasar (`users`, `produk`).
  - Pembuatan halaman beranda [user/index.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/user/index.php) dan katalog [user/produk.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/user/produk.php).
  - Pendaftaran akun [user/register.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/user/register.php) dan login aman [user/login.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/user/login.php).
- **Hasil/Deliverable:** Pengunjung dapat mendaftar, login, dan melihat daftar biji kopi serta minuman.

---

### 🔹 Sprint 2: Keranjang Belanja, Checkout & Nota Digital
- **Tujuan (Sprint Goal):** Menyelesaikan alur transaksi pelanggan mulai dari pemesanan hingga penerbitan nota.
- **Sprint Backlog:**
  - Fitur keranjang & halaman checkout [user/checkout.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/user/checkout.php).
  - Skrip pemrosesan transaksi aman [user/proses_pesanan.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/user/proses_pesanan.php) dengan validasi berkas upload dan kalkulasi harga server-side.
  - Halaman nota siap cetak [user/cetak_pdf.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/user/cetak_pdf.php).
  - Fitur lupa password via OTP email [user/proses_lupa_password.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/user/proses_lupa_password.php).
- **Hasil/Deliverable:** Pelanggan dapat bertransaksi penuh, mengunggah bukti transfer, dan mencetak nota.

---

### 🔹 Sprint 3: Operasional Admin & Manajemen Gudang
- **Tujuan (Sprint Goal):** Memfasilitasi admin kedai dalam verifikasi order harian dan pencatatan logistik stok.
- **Sprint Backlog:**
  - Dashboard admin [admin/admin.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/admin/admin.php) dengan ringkasan pesanan pending dan menu terlaris.
  - Verifikasi pesanan [admin/verifikasi_pesanan.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/admin/verifikasi_pesanan.php) dan peninjauan bukti [admin/lihat_bukti.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/admin/lihat_bukti.php).
  - Pembatalan pesanan otomatis restock [admin/batal_pesanan.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/admin/batal_pesanan.php).
  - Modul mutasi stok gudang [admin/gudang.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/admin/gudang.php) dan [owner/gudang.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/owner/gudang.php) (tabel `mutasi_gudang`).
- **Hasil/Deliverable:** Admin dapat memverifikasi pembayaran dan mengontrol inventaris barang masuk/keluar.

---

### 🔹 Sprint 4: Modul Eksekutif Owner (Keuangan, Karyawan & Gaji)
- **Tujuan (Sprint Goal):** Pemisahan hak akses ketat (RBAC) di mana Owner memiliki kendali penuh atas finansial, jadwal, dan penggajian karyawan, sedangkan Admin tidak memiliki akses.
- **Sprint Backlog:**
  - Dashboard Owner [owner/dashboard.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/owner/dashboard.php).
  - Laporan Keuangan berbasis tanggal [owner/keuangan.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/owner/keuangan.php) untuk menghitung omset transaksi lunas.
  - Modul penjadwalan shift karyawan [owner/jadwal.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/owner/jadwal.php).
  - Modul kelola gaji & status karyawan [owner/gaji.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/owner/gaji.php) dengan proteksi sesi hanya untuk `owner`.
  - Manajemen akun staf admin [owner/akun_admin.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/owner/akun_admin.php).
- **Hasil/Deliverable:** Sistem terisolasi dengan aman; Owner dapat mengelola finansial dan gaji tanpa kekhawatiran intervensi admin.

---

## 5. Ringkasan Kesesuaian Kriteria Penilaian

```mermaid
classDiagram
    class User {
        +Katalog Produk()
        +Checkout Pesanan()
        +Upload Bukti Bayar()
        +Cetak Nota Digital()
        +Reset Password OTP()
    }
    class Admin {
        +Verifikasi Pesanan()
        +Batalkan & Restock()
        +Penyerahan Pesanan()
        +Catat Mutasi Gudang()
        +Kelola Produk()
    }
    class Owner {
        +Laporan Keuangan()
        +Manajemen Gudang()
        +Penjadwalan Karyawan()
        +Kelola Gaji Karyawan()
        +Kelola Akun Admin()
    }
    User <|-- Admin : RBAC
    Admin <|-- Owner : Akses Khusus Keuangan & Gaji
```

1. **Laporan Keuangan:** Terpenuhi di [owner/keuangan.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/owner/keuangan.php).
2. **Sistem Gudang:** Terpenuhi di [owner/gudang.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/owner/gudang.php) & [admin/gudang.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/admin/gudang.php) (tabel `mutasi_gudang`).
3. **Penjadwalan Karyawan:** Terpenuhi di [owner/jadwal.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/owner/jadwal.php) (tabel `jadwal_karyawan`).
4. **Owner Edit Gaji (Admin Gabisa):** Terpenuhi di [owner/gaji.php](file:///c:/laragon/www/matkul%20semester%205/PPL/PPL-KEDAIKU/owner/gaji.php) dengan session guard role `owner`.
5. **Agile (Gambar & Perencanaan Sprint):** Terdokumentasi lengkap dalam dokumen ini dan siap dijadikan lampiran laporan praktikum PPL.
