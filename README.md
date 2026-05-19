# 📚 Sistem Perpustakaan Digital - PHP Native

Sistem Perpustakaan Digital berbasis **PHP Native** yang digunakan untuk membantu proses pengelolaan perpustakaan secara digital dan efisien.  
Aplikasi ini memiliki fitur lengkap untuk pengelolaan buku, anggota, peminjaman, pengembalian, hingga sistem denda keterlambatan.

Project ini memiliki **2 role utama**, yaitu:

- 👨‍💼 Admin
- 👤 User / Anggota

---

# ✨ Features

## 👨‍💼 Admin Features
- Dashboard Admin
- CRUD Data Buku
- CRUD Data Anggota
- Manajemen Kategori Buku
- Kelola Peminjaman Buku
- Kelola Pengembalian Buku
- Sistem Denda Keterlambatan
- Search & Filter Data
- Riwayat Transaksi
- Login Authentication
- Manajemen Role User

## 👤 User Features
- Registrasi & Login
- Melihat daftar buku
- Detail buku
- Meminjam buku
- Melihat status peminjaman
- Riwayat peminjaman
- Update profile akun

---

# 🛠️ Tech Stack

- **Language:** PHP Native
- **Frontend:** HTML, CSS, JavaScript, Bootstrap
- **Database:** MySQL
- **Server:** XAMPP / Laragon

---

# 📂 Project Structure

```bash
project-root/
│
├── admin/
├── assets/
├── config/
├── database/
├── includes/
├── pages/
├── user/
├── index.php
├── login.php
└── register.php
```

---

# ⚙️ Installation

## 1. Clone Repository

```bash
git clone https://github.com/username/php-native-library.git
```

## 2. Pindahkan Folder ke htdocs

Contoh lokasi:

```bash
C:/xampp/htdocs/php-native-library
```

---

## 3. Import Database

- Buka **phpMyAdmin**
- Buat database baru dengan nama:

```bash
perpustakaan
```

- Import file SQL yang tersedia di folder:

```bash
/database/perpustakaan.sql
```

---

## 4. Konfigurasi Database

Buka file:

```bash
/config/koneksi.php
```

Lalu ubah konfigurasi sesuai database:

```php
<?php

$conn = mysqli_connect(
    "localhost",
    "root",
    "",
    "perpustakaan"
);

?>
```

---

## 5. Jalankan Project

Buka browser dan akses:

```bash
http://localhost/php-native-library
```

---

# 🔐 Roles & Permissions

| Role | Access |
|------|---------|
| Admin | Mengelola seluruh sistem |
| User | Meminjam & melihat buku |

---

# 📖 Modules

## 📚 Book Management
Admin dapat:
- Menambah buku
- Mengedit buku
- Menghapus buku
- Mengatur stok buku
- Upload cover buku

---

## 👥 Member Management
Admin dapat:
- Menambah anggota
- Mengedit data anggota
- Menghapus anggota
- Melihat data peminjaman user

---

## 🔄 Borrowing System
User dapat:
- Meminjam buku
- Melihat status peminjaman
- Mengembalikan buku

Admin dapat:
- Memverifikasi peminjaman
- Mengelola pengembalian
- Mengubah status transaksi

---

## 💸 Fine System
Sistem otomatis menghitung jumlah denda jika user terlambat mengembalikan buku.

---

# 🖼️ Screenshots

## Admin Dashboard

```bash
/assets/screenshots/admin-dashboard.png
```

## User Dashboard

```bash
/assets/screenshots/user-dashboard.png
```

---

# 🚀 Future Improvements

- Export PDF laporan
- QR Code buku
- Email notification
- Multi-role system
- Responsive mobile UI
- Dark mode

---

# 🤝 Contributing

Kontribusi sangat terbuka untuk pengembangan project ini.

Cara berkontribusi:

1. Fork repository
2. Create new branch
3. Commit changes
4. Push branch
5. Open Pull Request

---

# 📄 License

Project ini menggunakan lisensi **MIT License**.

---

# 👨‍💻 Author

Developed with ❤️ by **Your Name**
