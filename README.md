# Gym Management System

Sistem manajemen gym berbasis **PHP Native + MySQL** dengan template **SB Admin 2 Bootstrap**.

## Fitur
- Login & Logout (`password_hash` / `password_verify`)
- Dashboard (statistik + Chart.js, reminder membership 7 hari)
- CRUD Member, Trainer, Membership, Paket Gym, Pembayaran, Jadwal Latihan, User
- Absensi Member & Trainer (Check In/Out)
- Laporan (filter tanggal, Export Excel, Print/PDF)
- Validasi form (required, email, nomor HP, upload gambar)
- Prepared statement (mysqli) → aman dari SQL Injection
- Role: admin, kasir, trainer, owner

## Instalasi

1. **Salin folder** `gym-management/` ke `htdocs/` (XAMPP) atau document root web server.
2. **Buat database** dengan import file:
   ```
   database/gym.sql
   ```
   melalui phpMyAdmin (URL: http://localhost/phpmyadmin).
3. **Konfigurasi koneksi** di `config/database.php` jika perlu:
   ```php
   $host='localhost'; $user='root'; $pass=''; $dbname='db_gym';
   ```
4. **Buka di browser**:
   ```
   http://localhost/gym-management/
   ```
5. **Generate password user awal**: buka sekali
   ```
   http://localhost/gym-management/install.php
   ```
   Setelah berhasil, **hapus file `install.php`** untuk keamanan.
6. **Login**:
   - Username: `admin` / Password: `admin123`
   - Username: `kasir` / Password: `admin123`
   - Username: `owner` / Password: `admin123`

## Struktur Folder
```
gym-management/
├── assets/              (SB Admin 2 css/js/vendor/img + uploads/)
├── config/database.php  (koneksi MySQL + helper)
├── config/auth.php      (cek session login)
├── layouts/             (header, sidebar, navbar, footer)
├── auth/                (login, logout)
├── dashboard/
├── member/  trainer/  membership/  package/
├── payment/ attendance/ trainer_attendance/
├── schedule/  user/  reports/
└── database/gym.sql
```

## Catatan
- Pastikan folder `assets/uploads/` writable (chmod 755/777).
- Browser modern, PHP 7.4+ / 8.x.
- Semua query menggunakan **prepared statement (`mysqli`)**.
