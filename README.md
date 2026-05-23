# Bank Sampah Sadar Dosa

Sebuah aplikasi web manajemen bank sampah yang dibangun dengan PHP dan MySQL, mendukung sistem login admin dan nasabah, serta memiliki fitur pengelolaan data tabungan dan transaksi sampah.

---

## 🛠️ Teknologi yang Digunakan

- PHP 5.6+
- MySQL 5.7+
- Apache2 (via Docker)
- Docker & Docker Compose
- HTML, CSS, JavaScript (Basic)

---

## ⚙️ Struktur Direktori

```
.
├── app/                # Folder utama aplikasi (index.php, login.php, dll)
├── config.php          # Konfigurasi database dan helper
├── docker-compose.yml  # Docker Compose config
├── Dockerfile          # Dockerfile untuk Apache + PHP
├── sql/                # File SQL (struktur + data awal)
└── README.md           # Dokumentasi ini
```

---

## 🚀 Cara Menjalankan dengan Docker

### 1. Pastikan Docker dan Docker Compose sudah terinstal

- [Docker Install Guide](https://docs.docker.com/get-docker/)

### 2. Clone repository

```bash
git clone https://github.com/namauser/sadardosa.git
cd sadardosa
```

### 3. Jalankan Docker Compose

```bash
docker-compose up -d
```

### 4. Akses aplikasi

Buka browser dan kunjungi:

```
http://localhost:8080
```

---

## 🧩 Konfigurasi Database

File konfigurasi database berada di:

```php
// config.php
$db_host = 'localhost';
$db_username = 'root';
$db_password = '';
$db_name = 'sadardosa';
```

Jika menggunakan Docker, koneksi `host` diubah menjadi:

```php
$db_host = 'db'; // sesuai dengan service name di docker-compose.yml
```

---

## 🧪 Import Database Manual (Opsional)

Jika tidak menggunakan Docker, import file SQL berikut ke MySQL:

```bash
sql/sadardosa.sql
```

---

## 👤 Login Akun Default

| Role    | Username | Password |
| ------- | -------- | -------- |
| Admin   | admin    | admin123 |
| Nasabah | user1    | user123  |

---

## 📁 Fitur Utama

- Autentikasi (admin & nasabah)
- Manajemen data user
- Pengelolaan tabungan dan transaksi sampah
- Laporan dan pencatatan

---

## 🧹 Menghentikan Aplikasi

Untuk menghentikan container Docker:

```bash
docker-compose down
```

Untuk hanya menghentikan sementara:

```bash
docker-compose stop
```

---

## 📌 Catatan

- Aplikasi ini dibuat agar tetap kompatibel dengan PHP versi lama (5.2.6+), sehingga tidak menggunakan fitur modern seperti `password_hash()` secara langsung.
- Gunakan versi Docker image yang sesuai jika menggunakan PHP lawas.

---

## 📄 Lisensi

MIT License © 2025 - Tim Sadar Dosa
