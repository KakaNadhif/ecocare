# EcoCare – Sistem Pengaduan Lingkungan
## Panduan Instalasi & Penggunaan

---

## 📋 Tentang Proyek
EcoCare adalah sistem pengaduan masalah lingkungan berbasis web menggunakan PHP dan MySQL. Dibangun dengan desain modern dan fitur lengkap termasuk sistem login untuk pelapor dan panel admin.

---

## 🗄️ Struktur Database (6 Tabel)

| # | Tabel | Fungsi |
|---|-------|--------|
| 1 | `admin` | Data akun administrator |
| 2 | `users` | Akun pelapor (login sistem) |
| 3 | `kategori` | Kategori pengaduan lingkungan |
| 4 | `pengaduan` | Data laporan pengaduan utama |
| 5 | `tanggapan` | Riwayat tanggapan admin per laporan |
| 6 | `log_aktivitas` | Log perubahan status setiap laporan |

---

## ⚙️ Persyaratan Sistem
- PHP 7.4+ (direkomendasikan PHP 8.0+)
- MySQL 5.7+ atau MariaDB 10.3+
- Web server Apache (XAMPP/WAMP)
- Browser modern

---

## 🚀 Cara Instalasi

### 1. Salin Project
Ekstrak dan salin folder `ecocare` ke:
```
C:\xampp\htdocs\ecocare\       (Windows XAMPP)
/var/www/html/ecocare/          (Linux)
```

### 2. Import Database
1. Buka `http://localhost/phpmyadmin`
2. Klik **Import** → pilih file `config/setup.sql` → klik **Go**

### 3. Konfigurasi Database
Edit file `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // username MySQL
define('DB_PASS', '');          // password MySQL (kosong di XAMPP)
define('DB_NAME', 'db_ecocare');
```

### 4. Izin Folder Upload
Pastikan folder `uploads/pengaduan/` bisa ditulis:
- Windows XAMPP: biasanya otomatis
- Linux: `chmod 775 uploads/pengaduan/`

### 5. Akses Website
- **Halaman Publik**: `http://localhost/ecocare/`
- **Login User**: `http://localhost/ecocare/public/login.php`
- **Admin Panel**: `http://localhost/ecocare/admin/login.php`

---

## 🔑 Akun Default

### Admin Panel
```
Username : admin
Password : admin123
```

### Demo Pengguna
```
Email    : budi@email.com
Password : user123
```

> ⚠️ Segera ganti password setelah pertama kali login!

---

## 📁 Struktur Folder
```
ecocare/
├── index.php                    ← Halaman beranda
├── config/
│   ├── database.php             ← Konfigurasi DB
│   └── setup.sql                ← Script setup database (6 tabel)
├── includes/
│   └── functions.php            ← Fungsi helper
├── public/                      ← Halaman untuk pengguna
│   ├── login.php                ← Login pengguna
│   ├── register.php             ← Daftar akun baru
│   ├── logout.php               ← Logout pengguna
│   ├── dashboard.php            ← Dashboard pengguna
│   ├── buat-laporan.php         ← Form pengaduan
│   ├── cek-status.php           ← Cek status laporan
│   └── daftar-laporan.php       ← Daftar laporan publik
├── admin/                       ← Panel administrator
│   ├── login.php                ← Login admin
│   ├── logout.php               ← Logout admin
│   ├── dashboard.php            ← Dashboard + statistik
│   ├── pengaduan.php            ← Kelola semua laporan
│   ├── detail-pengaduan.php     ← Detail + update + tanggapan
│   ├── users.php                ← Kelola data pengguna
│   ├── kategori.php             ← CRUD kategori
│   └── profil.php               ← Profil & ganti password
├── assets/
│   ├── css/style.css            ← Stylesheet utama (tema hijau EcoCare)
│   └── js/main.js               ← JavaScript
└── uploads/pengaduan/           ← Penyimpanan file lampiran
```

---

## 👤 Panduan Penggunaan

### Pengguna (Pelapor)
1. Daftar akun di `/public/register.php`
2. Login di `/public/login.php`
3. Klik "Buat Laporan" dan isi formulir
4. Simpan kode laporan yang diberikan
5. Pantau status di "Cek Status Laporan"

### Tanpa Login
- Pengguna bisa membuat laporan tanpa login
- Bisa melihat daftar laporan publik
- Bisa cek status dengan kode laporan

### Administrator
1. Login di `/admin/login.php`
2. Dashboard menampilkan statistik laporan
3. Klik "Kelola Pengaduan" → pilih laporan
4. Update status dan tambah tanggapan
5. Kelola pengguna, kategori, dan profil

---

## 🔒 Keamanan
- Password di-hash dengan bcrypt (PHP `password_hash`)
- Input disanitasi mencegah XSS
- Prepared statements mencegah SQL Injection
- Session-based authentication
- Validasi file upload (tipe & ukuran)
- Nonaktifkan pengguna yang bermasalah

---

## 🎨 Desain
- **Warna utama**: Hijau EcoCare `#1A6B4A`
- **Font**: Inter (Google Fonts)
- **Tema**: Lingkungan/eco-friendly
- **Layout**: Responsive, modern clean

---

© 2024 EcoCare – Sistem Pengaduan Lingkungan
