# TUNTAS — Sistem Manajemen Pelaporan & Penanganan Masalah Lingkungan RT/RW

**TUNTAS** adalah platform web terpadu untuk pelaporan masalah lingkungan warga, verifikasi berjenjang (RT & RW), pengelompokan kasus, penugasan multi-petugas lapangan, pemantauan peta lingkungan interaktif, hingga konfirmasi penyelesaian oleh warga.

---

## Fitur & Peran Pengguna

| Peran | Kemampuan Utama |
| --- | --- |
| **Warga** | Mengajukan laporan (lokasi GPS/peta, kategori, foto bukti), memantau linimasa progres, melihat peta lingkungan, membaca pengumuman, dan mengonfirmasi penyelesaian laporan. |
| **Admin RT** | Memverifikasi laporan masuk tingkat RT, mengelola kasus & menugaskan satu atau banyak petugas lapangan, melihat rekomendasi pengelompokan laporan, mengelola warga & petugas RT, serta menerbitkan pengumuman. |
| **Admin RW** | Memantau dashboard & analitik lintas RT, mendeteksi pola berulang, mengelola direktori RT, memverifikasi laporan & kasus lintas RT, serta mengelola warga dan petugas tingkat RW. |
| **Petugas Lapangan** | Menerima penugasan, melihat titik lokasi pada peta/rute Google Maps, melaporkan progres & foto bukti penanganan lapangan, serta melihat riwayat pekerjaan. |

---

## Prasyarat Sistem

Pastikan perangkat sudah terpasang:
- **PHP >= 8.3** (dengan ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `gd`/`exif`)
- **Composer**
- **Node.js & npm**

> Aplikasi ini secara default menggunakan **SQLite** (`.env.example`), sehingga tidak memerlukan konfigurasi MySQL/PostgreSQL tambahan untuk langsung dijalankan.

---

## Instalasi Cepat (Untuk Uji Coba Juri)

Jalankan perintah berikut secara berurutan di terminal:

### 1. Clone Repository & Masuk ke Folder Proyek
```bash
git clone https://github.com/apege/TUNTAS.git
cd TUNTAS
```

### 2. Install Dependency Backend & Frontend
```bash
composer install
npm install
```

### 3. Siapkan File Environment & App Key
**Linux / macOS / Git Bash:**
```bash
cp .env.example .env
php artisan key:generate
```

**Windows PowerShell:**
```powershell
Copy-Item .env.example .env
php artisan key:generate
```

### 4. Siapkan Database SQLite, Migrasi, Data Awal & Storage Link
**Linux / macOS / Git Bash:**
```bash
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
```

**Windows PowerShell:**
```powershell
New-Item -ItemType File -Path database/database.sqlite -Force | Out-Null
php artisan migrate --seed
php artisan storage:link
```

*(Opsional)* Jika ingin mengisi data simulasi skala lebih besar untuk menguji pagination, analitik, dan pola berulang:
```bash
php artisan db:seed --class=ProductionScaleSeeder
```

### 5. Build Asset & Jalankan Aplikasi
```bash
npm run build
php artisan serve
```

Buka browser dan akses:
👉 **http://127.0.0.1:8000**

---

## Akun Demo Siap Pakai

Setelah menjalankan `php artisan migrate --seed`, Anda dapat langsung login menggunakan akun berikut (**semua password: `password`**):

| Peran | Email | Password | Wilayah |
| --- | --- | --- | --- |
| **Admin RW** | `admin.rw@tuntas.id` | `password` | RW 05 |
| **Admin RT 01** | `admin.rt01@tuntas.id` | `password` | RT 01 / RW 05 |
| **Admin RT 02** | `admin.rt02@tuntas.id` | `password` | RT 02 / RW 05 |
| **Petugas Lapangan 1** | `petugas@tuntas.id` | `password` | RW 05 |
| **Petugas Lapangan 2** | `petugas2@tuntas.id` | `password` | RW 05 |
| **Warga 1** | `warga@tuntas.id` | `password` | RT 01 / RW 05 |
| **Warga 2** | `warga2@tuntas.id` | `password` | RT 02 / RW 05 |

---

## Skenario Uji Coba End-to-End

1. **Login sebagai Warga (`warga@tuntas.id`)** → Buka menu **Buat Laporan**, isi judul, pilih kategori & area, tandai titik di peta, lalu kirim laporan.
2. **Login sebagai Admin RT (`admin.rt01@tuntas.id`)** → Buka **Laporan Masuk**, verifikasi laporan tersebut, lalu buat/hubungkan ke **Kasus** dan tugaskan satu atau beberapa **Petugas Lapangan**.
3. **Login sebagai Petugas (`petugas@tuntas.id`)** → Buka **Tugas Saya**, klik **Terima** / buka detail tugas untuk melihat peta lokasi, lalu kirim pembaruan progres beserta **Foto Bukti**.
4. **Kembali sebagai Admin RT / Admin RW** → Pada menu **Kelola Kasus**, ubah status kasus dari *Menunggu Konfirmasi* menjadi **Verifikasi Selesai**.
5. **Kembali sebagai Warga (`warga@tuntas.id`)** → Cek notifikasi / **Laporan Saya** dan lihat status penanganan beserta dokumentasi penyelesaiannya.

---

## Menjalankan Automated Test

Untuk memverifikasi seluruh fitur dan keamanan melalui PHPUnit:
```bash
php artisan test
```
