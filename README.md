# CBT Portal — SMA Negeri 2 Amfoang Timur

Aplikasi Computer Based Test (CBT) berbasis Laravel 13 untuk pelaksanaan ujian sekolah. Dirancang untuk jaringan lokal (LAN) sekolah: **tidak ada ketergantungan CDN** — seluruh CSS, JavaScript, font, dan plugin ikut di-host dari `public/assets/`.

## Fitur Utama

- Manajemen bank soal (pilihan ganda, kompleks, menjodohkan, isian singkat, esai) + impor/ekspor Word.
- Penjadwalan ujian, alokasi peserta/ruang/sesi, kartu peserta, berita acara, daftar hadir.
- Pelaksanaan ujian siswa: autosave idempoten, mode offline (antrean lokal + sinkronisasi otomatis), kunci waktu server, penanda ragu-ragu, pelanggaran tab-switch.
- Monitor pengawas realtime, reset login, tambah waktu, selesaikan paksa.
- Penilaian otomatis + koreksi esai (termasuk saran AI opsional dengan persetujuan guru), remedial, analisis butir soal.
- Ujian praktik dengan rubrik dan multi-penilai.
- Absensi, pengumuman, tanda tangan pakta integritas, laporan harian Telegram (opsional).

## Kebutuhan Sistem

- PHP 8.4 dengan ekstensi `mbstring`, `intl`, `gd`, `zip`, `pdo_mysql`/`pdo_sqlite`, `curl`.
- Composer 2, Node.js 20+ (hanya untuk membangun ulang aset front-end).
- MySQL/MariaDB `utf8mb4_unicode_ci` untuk produksi; SQLite didukung untuk pengembangan.
- Redis opsional (cache/queue produksi).

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan `.env` (database, `APP_URL`, `APP_TIMEZONE=Asia/Jakarta`), lalu:

```bash
php artisan migrate --seed
php artisan storage:link   # foto siswa/guru, gambar soal, tanda tangan
npm install
npm run build        # bundel Vite (public/build)
php artisan serve    # atau arahkan document root web server ke folder public/
```

Seeder `CbtUserSeeder` membuat akun percobaan (password semuanya `password123`):

| Username | Role     |
|----------|----------|
| `admin`  | admin    |
| `guru`   | guru     |
| `pengawas` | pengawas |
| `10001`  | siswa    |

> **Ganti password akun seeder sebelum dipakai di produksi.**

## Aset Tema (tanpa CDN)

Seluruh aset runtime berada di `public/assets/`:

- `app/css/backend.css` — bundel tema. **Dihasilkan**, jangan diedit langsung.
- `app/css/backend-custom.css` — sumber kustomisasi; edit di sini.
- `app/css/backend-base.css` — subset Bootstrap/reset sebagai lapisan dasar.
- `app/css/ynex-theme.css` — salinan dari `ynex-theme.manual.css` (sumber tema gelap).
- `plugins/`, `app/js/`, `fonts/` — salinan lokal jQuery, SweetAlert2, KaTeX, Tribute, html-docx, FileSaver, Bootstrap Icons, dan font.

Regenerasi bundel setelah mengubah CSS:

```bash
npm run build:css
```

## Antrean & Scheduler (Produksi)

```bash
php artisan queue:work --queue=scoring,documents,default --tries=3
* * * * * php /path/ke/cbt-flobamora/artisan schedule:run
```

Daftar lengkap tugas terjadwal, endpoint, dan prosedur cutover ada di [`CUTOVER_RUNBOOK.md`](CUTOVER_RUNBOOK.md).

## Pengujian

```bash
vendor/bin/pest
```

Menjalankan seluruh suite: alur ujian, API, penilaian, dokumen, keamanan, serta penjaga kosakata CSS (`tests/Feature/AdminCssVocabularyTest.php`) yang memastikan setiap kelas di Blade punya aturan CSS dan tidak ada aset dari host jarak jauh.

## Struktur Ringkas

```
app/Actions        aksi domain (ujian, nilai, praktik, proctor)
app/Http           controller web + API
app/Models         model Eloquent
app/Services       logika lintas domain (scoring, remedial, telegram)
resources/views    Blade (cbt admin, siswa, cetak, pengumuman)
public/assets      aset runtime lokal (tema, plugin, font)
scripts/           skrip build aset (backend.css)
tests/             Pest (Feature + Unit)
```
