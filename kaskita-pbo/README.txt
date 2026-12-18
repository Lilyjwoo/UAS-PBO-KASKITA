=========================================================
KASKITA - MINI PROJECT PEMROGRAMAN BERORIENTASI OBJEK
Kelompok 6 - Teknik Informatika UMMI (2026)
=========================================================

CARA MENJALANKAN APLIKASI DI XAMPP:
1. Salin folder 'kaskita-pbo' ke dalam direktori:
   C:\xampp\htdocs\kaskita-pbo
2. Buka XAMPP Control Panel, lalu jalankan service Apache dan MySQL.
3. Buka phpMyAdmin melalui browser: http://localhost/phpmyadmin
4. Buat/impor database dengan menjalankan file:
   kaskita-pbo/database/schema.sql
   (Database otomatis bernama 'db_kaskita_pbo' beserta 3 tabel dan data uji awal).
5. Sesuaikan pengaturan koneksi di 'config/Database.php' jika port/user MySQL berbeda
   (default: host 127.0.0.1, user 'root', password kosong).
6. Buka aplikasi utama melalui browser:
   http://localhost/kaskita-pbo/
7. Untuk melihat pembuktian seluruh konsep PBO secara terpisah, buka:
   http://localhost/kaskita-pbo/demo_konsep.php

FITUR UTAMA (v2):
- Tambah Mahasiswa baru & Jenis Tagihan Kas baru langsung dari halaman utama
- Status Lunas / Belum Lunas dihitung otomatis berdasarkan akumulasi bayar vs nominal tagihan
- CRUD Pembayaran lengkap (Tambah, Daftar, Cari/Filter, Ubah, Detail Sisa Tunggakan, Hapus)
- Proteksi CSRF token pada semua operasi POST, prepared statement PDO, & validasi server-side
