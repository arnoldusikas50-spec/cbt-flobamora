# CBTAps — SMA Negeri 2 Amfoang Timur

Aplikasi Computer Based Test (CBT) berbasis Laravel 13 untuk pelaksanaan ujian sekolah. Dirancang untuk jaringan lokal (LAN) sekolah: **tidak ada ketergantungan CDN** — seluruh CSS, JavaScript, font, dan plugin ikut di-host dari `public/assets/`.

[![PHP Version](https://img.shields.io/badge/PHP-8.4+-blue.svg)](https://www.php.net/)
[![Laravel Version](https://img.shields.io/badge/Laravel-13.0+-red.svg)](https://laravel.com/)
[![Version](https://img.shields.io/badge/Version-v4.3.1-indigo.svg)](config/cbt.php)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![Status](https://img.shields.io/badge/Status-Active-brightgreen.svg)]()

## 📋 Daftar Isi

- [Fitur Utama](#-fitur-utama)
- [Catatan Perubahan](#-catatan-perubahan)
- [Teknologi](#-teknologi)
- [Struktur Proyek](#-struktur-proyek)
- [Persyaratan Sistem](#-persyaratan-sistem)
- [Instalasi](#-instalasi)
- [Konfigurasi](#-konfigurasi)
- [Aset Tema](#-aset-tema)
- [Antrean & Scheduler](#-antrean--scheduler)
- [Pengujian](#-pengujian)
- [Dokumentasi](#-dokumentasi)
- [Lisensi](#-lisensi)

## ✨ Fitur Utama

### Manajemen Soal & Bank Soal
- Manajemen bank soal (pilihan ganda, kompleks, menjodohkan, isian singkat, esai)
- Impor/ekspor soal dari Word
- Analisis butir soal

### Penjadwalan & Pengelolaan Ujian
- Penjadwalan ujian
- Alokasi peserta, ruang, dan sesi
- Kartu peserta
- Berita acara
- Daftar hadir

### Pelaksanaan Ujian Siswa
- Autosave idempoten
- Mode offline (antrean lokal + sinkronisasi otomatis)
- Kunci waktu server
- Penanda ragu-ragu
- Pelanggaran tab-switch

### Pengawasan & Penilaian
- Monitor pengawas realtime
- Reset login
- Tambah waktu
- Selesaikan paksa
- Penilaian otomatis + koreksi esai (termasuk saran AI opsional dengan persetujuan guru)
- Remedial
- Ujian praktik dengan rubrik dan multi-penilai

### Fitur Lainnya
- Absensi
- Pengumuman
- Tanda tangan pakta integritas
- Laporan harian Telegram (opsional)

## 📝 Catatan Perubahan

### v4.3.1 — 2026-12-29

#### Buku Nilai Guru — Penarikan Nilai CBT (STS & SAS)
- **Wajib sudah dikoreksi**: Penarikan nilai CBT ke buku nilai STS (`/cbt/guru/nilai/sts`) dan SAS (`/cbt/guru/nilai/akhir`) hanya mengambil hasil ujian yang sudah selesai dikoreksi (`graded_at` terisi dan tidak ada butir esai/isian singkat salah yang belum dikoreksi manual). Hasil yang belum selesai dikoreksi dilewati dan dilaporkan pada pesan respons.
- **Pilihan Nilai Asli vs Nilai Katrol**: Guru dapat memilih sumber skor yang akan ditarik melalui toggle 1 klik:
  - **Nilai Katrol** (`final_score`, default)
  - **Nilai Asli** (`raw_score`)
- **Validasi jenis ujian ketat**:
  - Halaman dan penarikan nilai **STS** hanya menampilkan serta menerima jadwal ujian berjenis **STS**.
  - Halaman dan penarikan nilai **SAS** hanya menampilkan serta menerima jadwal ujian berjenis **SAS**.
  - Endpoint `GET /cbt/guru/nilai/jadwal-cbt` kini mendukung filter query `?jenis=sts` / `?jenis=sas`.
- **Penyempurnaan UI/UX**:
  - Panel **Ambil Nilai Ujian CBT** di halaman STS dan SAS dirapikan dengan tombol aksi **Tarik Nilai CBT** sejajar kontrol, badge **Khusus Ujian STS / Khusus Ujian SAS**, dan badge status koreksi dinamis (`X/Y siap ditarik` atau `X/Y dikoreksi (Z menunggu)`).
  - Pratinjau nilai CBT pada tabel STS langsung berubah saat toggle **Nilai Katrol / Nilai Asli** diganti, dengan badge ringkas `Belum dikoreksi` / `Katrol +X` dan ikon sinkronisasi yang rapi.
  - Label antarmuka dan dialog konfirmasi dibersihkan dari istilah nama kolom database (`final_score` / `raw_score`).
  - Menambahkan tampilan empty-state yang informatif bila belum ada jadwal ujian STS/SAS pada mapel & kelas terkait.
- **Pengujian**: Menambahkan test cakupan di `tests/Feature/GuruNilaiLedgerTest.php` untuk filter wajib koreksi, pilihan `asli`/`katrol`, pembatasan jenis ujian STS & SAS, serta tampilan halaman.
- **Versi Aplikasi**: Menaikkan versi default aplikasi di `config/cbt.php` dari `4.2.0` ke `4.3.1`.

### v4.2.0
- Rilis baseline sebelumnya sebelum pembaruan logika bisnis dan UI/UX penarikan nilai CBT STS & SAS.

## 🛠️ Teknologi

### Backend
- **Framework**: Laravel 13.0
- **PHP**: 8.4+
- **Database**: MariaDB (kompatibel MySQL)
- **Queue**: Laravel Horizon
- **Cache**: Redis (opsional)
- **Real-time**: Laravel Reverb

### Frontend
- **Build Tool**: Vite
- **CSS Framework**: Tailwind CSS 4.0
- **JavaScript**: Alpine.js 3.17
- **Charts**: ApexCharts
- **Real-time**: Laravel Echo + Pusher
- **Editor**: TinyMCE

### Testing & Quality
- **Testing**: Pest PHP 4.0
- **Code Style**: Laravel Pint
- **Mocking**: Mockery

## 📁 Struktur Proyek

```
cbt-flobamora/
├── app/
│   ├── Actions/          # Aksi domain (ujian, nilai, praktik, proctor)
│   ├── Http/
│   │   ├── Controllers/  # Controller web + API
│   │   └── Middleware/   # Middleware kustom
│   ├── Models/           # Model Eloquent
│   └── Services/         # Logika lintas domain (scoring, remedial, telegram)
├── config/               # Konfigurasi aplikasi
├── database/
│   ├── factories/        # Model factories
│   ├── migrations/       # Database migrations
│   └── seeders/          # Database seeders
├── docs/                 # Dokumentasi analisis dan roadmap
├── public/
│   ├── assets/           # Aset runtime lokal (tema, plugin, font)
│   └── index.php         # Entry point
├── resources/
│   ├── views/            # Blade templates (cbt admin, siswa, cetak, pengumuman)
│   └── css/              # Source CSS
├── routes/               # Route definitions
├── storage/              # File storage
├── tests/                # Pest tests (Feature + Unit)
├── vendor/               # Composer dependencies
├── .env.example          # Contoh environment variables
├── composer.json         # Composer dependencies
├── package.json          # Node.js dependencies
├── phpunit.xml           # PHPUnit configuration
├── vite.config.js        # Vite configuration
└── README.md             # Dokumentasi ini
```

## 💻 Persyaratan Sistem

### Software
- **PHP**: 8.4 dengan ekstensi:
  - `mbstring`
  - `intl`
  - `gd`
  - `zip`
  - `pdo_mysql`
  - `curl`
- **Composer**: 2.x
- **Node.js**: 20+ (hanya untuk membangun ulang aset front-end)
- **Database**: MariaDB 10.3+ atau MySQL 8.0+
- **Redis**: Opsional (untuk cache/queue di produksi)

### Hardware (Rekomendasi untuk Produksi)
- **CPU**: 4 cores atau lebih
- **RAM**: 8GB atau lebih
- **Storage**: 50GB atau lebih
- **Network**: Koneksi LAN stabil untuk jaringan sekolah

## 🚀 Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/username/cbt-flobamora.git
cd cbt-flobamora
```

### 2. Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

### 3. Konfigurasi Environment

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

Edit file `.env` sesuai kebutuhan:

```env
APP_NAME="CBTAps"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cbt_database
DB_USERNAME=root
DB_PASSWORD=your_password

QUEUE_CONNECTION=redis
CACHE_STORE=redis
BROADCAST_CONNECTION=reverb
```

### 4. Database Setup

```bash
# Jalankan migrations
php artisan migrate

# Jalankan seeders (opsional)
php artisan db:seed
```

### 5. Storage Link

```bash
php artisan storage:link
```

### 6. Build Assets

```bash
# Build Vite assets (Tailwind admin.css/app.css + app.js)
npm run build
```

### 7. Jalankan Aplikasi

```bash
# Development server
php artisan serve

# Atau gunakan composer dev (menjalankan server, queue, logs, dan vite bersamaan)
composer dev
```

Aplikasi akan tersedia di `http://localhost:8000`

## ⚙️ Konfigurasi

### Variabel Environment Penting

| Variabel | Deskripsi | Default |
|----------|-----------|---------|
| `APP_ENV` | Environment (local, production) | `local` |
| `APP_DEBUG` | Mode debug | `true` |
| `APP_URL` | URL aplikasi | `http://localhost` |
| `APP_TIMEZONE` | Timezone aplikasi | `Asia/Jakarta` |
| `DB_CONNECTION` | Database connection | `mariadb` |
| `QUEUE_CONNECTION` | Queue connection | `database` |
| `CACHE_STORE` | Cache store | `database` |
| `BROADCAST_CONNECTION` | Real-time broadcast | `reverb` |

### Database

- **Produksi & Pengembangan**: Gunakan MariaDB/MySQL dengan charset `utf8mb4_unicode_ci`

### Queue & Scheduler (Produksi)

```bash
# Jalankan queue worker
php artisan queue:work --queue=scoring,documents,default --tries=3

# Setup cron job untuk scheduler
* * * * * php /path/ke/cbt-flobamora/artisan schedule:run
```

Daftar lengkap tugas terjadwal, endpoint, dan prosedur cutover ada di [`CUTOVER_RUNBOOK.md`](CUTOVER_RUNBOOK.md).

### Real-time Broadcasting (Laravel Reverb)

```bash
# Jalankan Reverb server
php artisan reverb:start
```

Konfigurasi di `.env`:

```env
REVERB_APP_ID=your-app-id
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

## 🎨 Aset Tema

Seluruh aset runtime berada di `public/assets/`:

- Tema admin dibangun dari `resources/css/admin.css` + `resources/css/app.css` via Vite (`npm run build`); bundel lama `backend.css`/`ynex-theme.css` sudah dipensiunkan (lihat `resources/views/layouts/cbt_admin.blade.php`).
- `plugins/`, `app/js/`, `fonts/` — salinan lokal jQuery, SweetAlert2, KaTeX, Tribute, html-docx, FileSaver, Bootstrap Icons, dan font.

### Regenerasi Bundel CSS

Setelah mengubah file CSS di `resources/css/` (admin.css/app.css sumber tema admin):

```bash
npm run build
```

## 🧪 Pengujian

### Menjalankan Tests

```bash
# Jalankan semua tests
vendor/bin/pest

# Jalankan tests dengan coverage
vendor/bin/pest --coverage

# Jalankan tests spesifik
vendor/bin/pest tests/Feature/AdminCssVocabularyTest.php
```

### Test Suite

Suite test mencakup:
- Alur ujian lengkap
- API endpoints
- Penilaian
- Dokumen
- Keamanan
- Penjaga kosakata CSS (`tests/Feature/AdminCssVocabularyTest.php`) — memastikan setiap kelas di Blade punya aturan CSS dan tidak ada aset dari host jarak jauh

### Code Style

```bash
# Format code dengan Laravel Pint
vendor/bin/pint

# Cek code style
vendor/bin/pint --test
```

## 📚 Dokumentasi

Dokumentasi lengkap tersedia di folder `docs/`:

- [Analisis Alur TP Kartu Bank AI](docs/ANALISIS_ALUR_TP_KARTU_BANK_AI.md)
- [Analisis Bank Soal AI Regulasi](docs/ANALISIS_BANK_SOAL_AI_REGULASI.md)
- [Analisis Kartu Soal AI Regulasi](docs/ANALISIS_KARTU_SOAL_AI_REGULASI.md)
- [Analisis TP AI Regulasi](docs/ANALISIS_TP_AI_REGULASI.md)
- [Analisis & Rekomendasi Bangun Ulang Modul TP](docs/ANALISIS_REKOMENDASI_MODUL_TP.md)
- [Rencana Implementasi Fase 1 Modul TP](docs/RENCANA_FASE1_MODUL_TP.md)
- [Analisis UI/UX Dashboard Peran](docs/ANALISIS_UI_UX_DASHBOARD_PERAN.md)
- [Analisis Mendalam TP Kartu Soal Bank Soal](docs/ANALISIS_MENDALAM_TP_KARTU_SOAL_BANK_SOAL.md)
- [Roadmap Asesmen Nasional STEM](docs/ROADMAP_ASESMEN_NASIONAL_STEM.md)
- [Rencana Perbaikan UI/UX Editor Bank Soal](docs/Rencana%20Perbaikan%20UI_UX%20Editor%20Bank%20Soal.md)

Cutover runbook dan prosedur deployment: [`CUTOVER_RUNBOOK.md`](CUTOVER_RUNBOOK.md)

## 🔧 Maintenance

### Update Dependencies

```bash
# Update PHP dependencies
composer update

# Update Node.js dependencies
npm update

# Update database
php artisan migrate
```

### Backup

```bash
# Backup database
mysqldump -u username -p database_name > backup.sql

# Backup files
php artisan backup:run  # jika menggunakan package backup
```

### Monitoring

- **Queue**: Pantau dengan Laravel Horizon (`php artisan horizon`)
- **Logs**: Cek `storage/logs/laravel.log`
- **Real-time**: Monitor dengan Laravel Reverb

## 🐛 Troubleshooting

### Permission Issues

```bash
# Berikan permission ke storage dan bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

### Cache Issues

```bash
# Clear semua cache
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan optimize:clear
```

### Database Issues

```bash
# Rollback migration
php artisan migrate:rollback

# Reset database (development only)
php artisan migrate:fresh --seed
```

### Windows (PHP lokal)

- Aktifkan ekstensi `pdo_mysql`, `pdo_sqlite`, dan `sqlite3` di `php.ini` (hapus tanda `;` di depan baris `extension=...`). Untuk MariaDB/MySQL, `pdo_mysql` wajib aktif.
- Ekstensi `pcntl` dan `posix` tidak tersedia di PHP untuk Windows. Karena itu `composer.json` memakai `config.platform` (`php` 8.4.99, `ext-pcntl`, `ext-posix`) agar `composer install` tetap jalan tanpa flag tambahan.
- Horizon membutuhkan `pcntl`, jadi tidak bisa dijalankan di Windows. Jalankan worker biasa di Windows:

```bash
php artisan queue:work --queue=scoring,documents,default --tries=3
```

Jalankan Horizon hanya di server Linux/WSL/produksi. Di Windows, `config.platform.php` juga dipatok ke 8.4.x karena `phpoffice/phpspreadsheet` belum mendukung PHP 8.5.

## 🤝 Kontribusi

Kami menyambut kontribusi! Silakan ikuti langkah-langkah berikut:

1. Fork repository
2. Buat branch untuk fitur baru (`git checkout -b feature/nama-fitur`)
3. Commit perubahan (`git commit -m 'Tambah fitur X'`)
4. Push ke branch (`git push origin feature/nama-fitur`)
5. Buat Pull Request

### Coding Standards

- Ikuti Laravel coding standards
- Gunakan Pest untuk testing
- Format code dengan Laravel Pint
- Tulis komentar untuk kode yang kompleks

## 📄 Lisensi

Proyek ini dilisensikan di bawah lisensi MIT. Lihat file [LICENSE](LICENSE) untuk detail.

## 👥 Penulis & Kontributor

- **SMA Negeri 2 Amfoang Timur** - Development Team

## 📞 Kontak & Dukungan

Untuk pertanyaan, bug report, atau feature request, silakan:

- Buat issue di GitHub repository
- Hubungi tim development sekolah
- Email: [email-sekolah@example.com]

## 🙏 Terima Kasih

Terima kasih telah menggunakan CBTAps. Semoga aplikasi ini bermanfaat untuk proses pembelajaran dan evaluasi di sekolah.

---

**Dibuat dengan ❤️ untuk SMA Negeri 2 Amfoang Timur**

*Last updated: December 29, 2026*
