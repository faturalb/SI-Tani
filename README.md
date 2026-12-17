# Si-Tani — Sistem Informasi Pertanian Terpadu

Aplikasi web pencatatan usaha tani dan tata kelola kelompok tani berbasis **PHP 8+ Native (PDO)** dan **MySQL/MariaDB**.

> **Catatan Penting tentang GitHub:**  
> GitHub adalah tempat menyimpan kode sumber (*repository*), sedangkan **GitHub Pages hanya mendukung situs statis (HTML/CSS/JS)**. Untuk menjalankan PHP & MySQL secara online, unggah kode ke GitHub lalu deploy ke **Shared Hosting (cPanel/hPanel)**, **VPS**, atau **Cloud PaaS (Railway/Render dengan Docker + MySQL)**.

---

## Fitur Utama (Versi 1)

- **Petani (`petani`)**
  - Beranda operasional, status keanggotaan & panduan verifikasi ERDKK manual
  - Manajemen lahan (`m²` & `Ha`), Hub Detail Lahan, dan proteksi hapus cerdas
  - Manajemen siklus penanaman lintas musim
  - Catatan panen (`kg`, `kuintal`, `ton`) dengan opsi Panen Bertahap vs Panen Selesai serta ekspor CSV
  - Evaluasi usaha tani obyektif + grafik Chart.js
  - Profil, ubah kata sandi, pengajuan ulang verifikasi, dan riwayat aktivitas pribadi

- **Ketua Kelompok Tani (`ketua_poktan`)**
  - Ringkasan eksekutif kelompok (khusus anggota berstatus `terverifikasi`)
  - Verifikasi anggota dengan panduan pencocokan manual arsip fisik ERDKK (Setujui / Tolak wajib alasan)
  - Direktori anggota & bantu reset kata sandi anggota
  - Pemantauan penanaman & estimasi panen lintas anggota
  - Rekapitulasi produksi resmi, ekspor CSV (UTF-8 BOM), dan halaman Cetak Laporan Resmi (Print-to-PDF)
  - Pengaturan profil sekretariat kelompok & linimasa riwayat aktivitas

---

## Instalasi Lokal (XAMPP / Laragon)

1. Salin folder proyek ke `C:\xampp\htdocs\si-tani` (atau `C:\laragon\www\si-tani`).
2. Jalankan **Apache** dan **MySQL** dari XAMPP/Laragon Control Panel.
3. Buka `http://localhost/phpmyadmin`, lalu impor berkas `database/si_tani.sql`.
4. Buka `http://localhost/si-tani/` di browser.

---

## Menyiapkan untuk Hosting (cPanel / Shared Hosting / Cloud)

1. **Basis Data Hosting**
   - Buat database & user MySQL baru melalui panel hosting (misal menu *MySQL Databases*).
   - Sebelum mengimpor `database/si_tani.sql` di phpMyAdmin hosting, hapus atau beri komentar pada baris `CREATE DATABASE IF NOT EXISTS ...` dan `USE \`si-tani\`;` di bagian atas berkas SQL.
   - Pastikan paket hosting mengizinkan `TRIGGER` dan `VIEW` MySQL.

2. **Konfigurasi Koneksi (`config/database.local.php` atau Environment Variable)**
   - Untuk shared hosting: salin `config/database.local.example.php` menjadi `config/database.local.php` dan isi `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` sesuai kredensial hosting Anda. Berkas `config/database.local.php` sudah diabaikan oleh `.gitignore`.
   - Untuk cloud/Docker: atur *environment variable* `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, dan `APP_ENV=production`.

3. **Keamanan Sebelum Produksi Publik**
   - Hapus atau nonaktifkan panel **Akun Uji Coba Lokal** beserta tombol reset sandi demo pada `auth/login.php`.
   - Aktifkan SSL/HTTPS di panel hosting Anda.
   - Berkas `.htaccess` sudah disertakan pada root, `config/`, dan `database/` untuk memblokir akses langsung ke berkas sensitif.

---

## Akun Uji Coba Lokal (Sandi: `password123`)

- **Ketua Poktan:** `ketua@sitani.id`
- **Petani Terverifikasi:** `petani@sitani.id`
- **Petani Menunggu Verifikasi:** `siti@sitani.id`
- **Petani Ditolak:** `dedi@sitani.id`
