# RUNBOOK CUTOVER & OPERASIONAL MIGRASI CBT
**Platform CBT: CodeIgniter 4 ke Laravel 13 (MariaDB)**

Dokumen ini adalah panduan resmi eksekusi *cutover* produksi dan prosedur operasional hari-H ujian berdasarkan rekomendasi **PRD.md** dan **SKILL.md**.

---

## 1. Arsitektur Transisi (Strangler Fig Pattern)

Selama masa transisi bertahap, aplikasi CI4 dan Laravel 13 berjalan berdampingan di balik reverse proxy (Nginx). Seluruh rute CBT diarahkan ke Laravel, sedangkan modul non-CBT (PPDB, rapor, e-learning) tetap dilayani oleh CI4.

```mermaid
flowchart TD
    Client["Klien Ujian (Siswa & Pengawas)"] --> Nginx["Reverse Proxy (Nginx)"]
    Nginx -->|/cbt/*, /api/v1/cbt/*| Laravel["Laravel 13 (CBT Core Engine)"]
    Nginx -->|/* (PPDB, Rapor, KBM)| CI4["CodeIgniter 4 (Legacy Modules)"]
    Laravel --> MariaDB[("MariaDB (sts_laravel)")]
    Laravel --> Redis[("Redis (Cache, Session, Queue, Rate Limit)")]
    CI4 --> LegacyDB[("Database Eksisting (sts1-2026)")]
```

---

## 2. Checklist Pra-Cutover (H-3 Ujian)

- [x] **Versi PHP & Ekstensi:** PHP 8.2+ dengan ekstensi `pdo_mysql`, `mysqli`, `pdo_sqlite`, `curl`, `mbstring`, `intl`, `gd`, `zip`.
- [x] **Koneksi MariaDB:** Database target `sts_laravel` telah disiapkan dengan charset `utf8mb4_unicode_ci`.
- [x] **Redis Aktif:** Port 6379 aktif untuk session, rate limiting, dan background worker queue.
- [x] **Pengujian Otomatis:** 108 berkas uji (1.126 tes, 7.108 assertion) lulus 100% pada Pest test runner.
- [x] **Standar Kode:** Formatted dengan Laravel Pint (PSR-12 compliant).

---

## 3. Eksekusi Migrasi Data (ETL)

### Langkah 3.1: Dry-Run Verifikasi Format
Jalankan simulasi tanpa mengubah database untuk memastikan seluruh format kunci jawaban lama (T6) dan kelas terserialisasi (T4) dapat dinormalisasi:
```bash
cd cbt-flobamora
php artisan cbt:migrate-legacy --sql-file="C:\path\to\backup.sql" --dry-run
```
*Periksa file rekonsiliasi yang dihasilkan di `storage/logs/cbt_migration_report.json`.*

### Langkah 3.2: Eksekusi Migrasi Nyata
Jalankan migrasi skema tabel baru dan impor data produksi:
```bash
php artisan migrate --force
php artisan storage:link
php artisan cbt:migrate-legacy --sql-file="C:\path\to\backup.sql"
```

---

## 4. Pengujian Beban & Penyelenggaraan Ujian (Hari-H)

### 4.1 Menjalankan Background Worker Antrean
Antrean scoring dan dokumen dijalankan terpisah agar tidak membebani transaksi autosave siswa:
```bash
php artisan queue:work --queue=scoring,documents,default --tries=3
```

### 4.1b Scheduler Otomatis (FR-EX-04)
Daftarkan scheduler berikut di cron server setiap 1 menit — meliputi port CI4 `Cron::auto_close_expired`:
```bash
* * * * * php /path/ke/cbt-flobamora/artisan schedule:run
```
Yang terjadwal (`routes/console.php`) — event harian memakai timezone `Asia/Jakarta`:
- `cbt:auto-close-expired` (tiap menit, `withoutOverlapping`) — menutup jadwal lewat jendela waktu + memfinalisasi attempt yang masih `in_progress` lewat batas waktunya, dijamin idempoten (tepat satu `exam_results` per siswa-jadwal) + jejak `EXAM_AUTO_CLOSED`.
- `cbt:proses-scoring-queue` (tiap menit, `withoutOverlapping`) — drain antrean `scoring` via `queue:work --stop-when-empty`; jaring pengaman bila worker permanen §4.1 mati.
- `cbt:hitung-nilai` (tiap 5 menit) — backfill `exam_results` yang hilang untuk attempt completed (dispatch ke `scoring`; `--sync` bila inline).
- `cbt:item-analysis` (harian 18:00 WIB) — analisis butir tingkat kesukaran & daya beda (FR-AN-01).
- `cbt:quality-maintenance` (harian 01:00 WIB) — rehash fingerprint + perapian kunci esai/isian warisan (dokumen HTML → teks polos, idempoten) + laporan duplikasi → `storage/logs/cbt_duplicate_report.json` (FR-QB-05).
- `cbt:laporan-harian-telegram` (harian 17:00 WIB) — laporan harian ke Telegram; lewat sukses bila belum dikonfigurasi (FR-OP-05).
- `dapodik:sync` (harian 02:00 WIB) — lewat sukses bila integrasi nonaktif; `--force` untuk memaksa (FR-MD-03).
- Recalculate nilai manual: `php artisan cbt:recalculate-jadwal {scheduleId}` (via antrean `scoring`) atau `--sync`.

### 4.2 Endpoint Ujian Siswa (RESTful & Idempoten)
| Endpoint | Method | Fungsi | Rate Limit |
|---|:---:|---|:---:|
| `/cbt/start` | POST | Mulai / resume sesi ujian & timer server | 60/mnt |
| `/cbt/attempts/{id}/questions/{id}` | GET | Ambil butir soal (tanpa membocorkan kunci) | 120/mnt |
| `/cbt/save-answer` | POST | Autosave idempoten + scoring instan | 60/mnt |
| `/cbt/toggle-ragu` | POST | Toggle penanda ragu-ragu | 30/mnt |
| `/cbt/log-violation` | POST | Catat deteksi tab-switch / exit fullscreen | Bebas |
| `/cbt/save-signature` | POST | Tanda tangan pakta integritas (PNG base64 → disk publik, jejak audit) | 30/mnt |
| `/cbt/leavecbt` | POST | Audit keluar layar ujian (tanpa menghitung pelanggaran) | 60/mnt |
| `/cbt/absensi` | GET | Halaman absensi ujian siswa + status tanda tangan | Bebas |
| `/cbt/remedial/check` | POST | Cek kelayakan remedial + kuota (`nilai < KKM`, kuota > 0) | Bebas |
| `/cbt/remedial/start` | POST | Mulai sesi remedial (timer di-reset server, kuota -1) | Bebas |
| `/cbt/remedial/questions` | POST | Butir + status benar/salah (salah saja yang editable) | 120/mnt |
| `/cbt/remedial/save-answer` | POST | Simpan jawaban salah/kosong saja; kunci waktu server | 60/mnt |
| `/cbt/remedial/finish` | POST | Selesai remedial + re-hitung nilai penuh (idempoten) | Bebas |
| `/cbt/attempts/{id}/finish` | POST | Submit selesai ujian (idempoten) | Bebas |
## 4.6 Penilaian Esai Berbantuan AI + Riwayat (FR-SC-05 / FR-SC-06)

AI memberikan **nilai saran** saja; guru wajib meninjau & menyetujui sebelum nilai akhir tersimpan.
Setiap keputusan AI dicatat di `cbt_ai_grading_history` (jejak audit, FR-AU-01).

Endpoint (dalam grup `grades`, dilindungi `auth` + `cbt.role:admin,guru,panitia`):

| Endpoint | Method | Fungsi |
|---|:---:|---|
| `/cbt/grades/answers/{answerId}/ai-grade` | POST | Minta saran nilai AI (hanya tipe esai; fallback manual bila penyedia AI tidak tersedia / 429 / timeout) |
| `/cbt/grades/answers/{answerId}/ai-accept` | POST | Guru setujui saran AI atau tetapkan skor manual; nilai akhir peserta dihitung ulang |
| `/cbt/grades/answers/{answerId}/ai-history` | GET | Riwayat keputusan AI per jawaban (untuk audit) |

Konfigurasi: `config/ai.php` + `.env` (`AI_PROVIDER=gemini`, `AI_GEMINI_API_KEY`, `AI_GEMINI_MODEL`, `AI_GEMINI_TIMEOUT`, `AI_GEMINI_MAX_RETRIES`, `AI_PASSING_GRADE`). Kunci API **tidak pernah dikomit ke repo**.

Penanganan gagal penyedia AI (FR-SC-06): retry eksponensial dengan backoff; bila tetap gagal, mengembalikan `fallback: true` tanpa memblokir alur ujian — nilai harus diselesaikan manual oleh guru lewat `ai-accept` atau `koreksi-esai`.

Otorisasi: admin & panitia boleh menilai semua jawaban; guru hanya jawaban pada bank soal miliknya sendiri (Gate `grade-essay`).

## 4.7 Kartu Soal / Kisi-kisi (FR-QB-07)

Paket soal/kisi-kisi dengan alur persetujuan (`draft → submitted → approved/revision/rejected`) dan audit trail perubahan.

Endpoint (dilindungi `auth` + `cbt.role:admin,guru,panitia`):

| Endpoint | Method | Fungsi |
|---|:---:|---|
| `/cbt/kartu-soal` | GET | Daftar kartu soal |
| `/cbt/kartu-soal` | POST | Buat kartu soal baru |
| `/cbt/kartu-soal/{id}` | GET | Detail kartu + items + audit |
| `/cbt/kartu-soal/{id}` | PUT | Ubah judul/deskripsi (hanya draft/revision) |
| `/cbt/kartu-soal/{id}` | DELETE | Hapus (hanya draft/revision) |
| `/cbt/kartu-soal/{id}/items` | POST | Tambah item soal ke kartu |
| `/cbt/kartu-soal/{id}/items/{itemId}` | PUT | Ubah item |
| `/cbt/kartu-soal/{id}/items/{itemId}` | DELETE | Hapus item |
| `/cbt/kartu-soal/{id}/items/reorder` | POST | Urutkan ulang item |
| `/cbt/kartu-soal/{id}/submit` | POST | Ajukan approval |
| `/cbt/kartu-soal/{id}/approve` | POST | Setujui (panitia/admin) |
| `/cbt/kartu-soal/{id}/cancel-approval` | POST | Batalkan approval |
| `/cbt/kartu-soal/{id}/return-for-revision` | POST | Kembalikan untuk revisi |
| `/cbt/kartu-soal/{id}/workflow-check` | GET | Cek izin aksi per status |
| `/cbt/kartu-soal/{id}/print-pdf` | GET | Cetak kisi-kisi (data JSON) |

Otorisasi: admin & panitia dapat mengelola semua kartu; guru hanya kartu yang dibuatnya sendiri (`created_by`). Kartu yang statusnya `approved` tidak dapat diubah item/judulnya.

## 4.8 Ujian Praktik (MVP — FR-PR-01 / FR-PR-02)

Ujian praktik dengan rubrik, multi-penilai, dan file/portofolio. Implementasi MVP mencakup tabel utama; fitur lanjutan (presentasi, umpan balik real-time, analisis remedial) ditunda ke fase berikutnya.

Tabel baru: `cbt_praktik`, `cbt_praktik_rubrik`, `cbt_praktik_rubrik_level`, `cbt_praktik_hasil`, `cbt_praktik_multi_assessor`, `cbt_praktik_nilai_audit`, `cbt_praktik_file`, `cbt_praktik_portofolio`.

Endpoint (dilindungi `auth` + `cbt.role:admin,guru,panitia`):

| Endpoint | Method | Fungsi |
|---|:---:|---|
| `/cbt/praktik` | GET | Daftar ujian praktik |
| `/cbt/praktik` | POST | Buat ujian praktik baru |
| `/cbt/praktik/{id}` | GET | Detail praktik + rubrik + hasil |
| `/cbt/praktik/{id}` | PUT | Ubah praktik (hanya draft) |
| `/cbt/praktik/{id}` | DELETE | Hapus praktik (hanya draft) |
| `/cbt/praktik/{id}/activate` | POST | Ubah status (aktif/selesai/arsip) |
| `/cbt/praktik/references` | GET | Referensi mapel/kelas/tahun/semester/guru |
| `/cbt/praktik/{id}/rubriks` | GET/POST | Daftar/tambah rubrik penilaian |
| `/cbt/praktik/rubriks/{rubrikId}` | PUT/DELETE | Ubah/hapus rubrik |
| `/cbt/praktik/rubriks/{rubrikId}/levels` | POST | Tambah level rubrik |
| `/cbt/praktik/levels/{levelId}` | PUT/DELETE | Ubah/hapus level |
| `/cbt/praktik/{id}/hasil` | GET | Daftar hasil siswa |
| `/cbt/praktik/hasil/{hasilId}` | GET | Detail hasil siswa |
| `/cbt/praktik/hasil/{hasilId}/nilai` | POST | Guru memberikan nilai manual |
| `/cbt/praktik/hasil/{hasilId}/assessor` | POST | Multi-assessor penilaian |

Otorisasi: admin & panitia dapat mengelola semua praktik; guru hanya praktik yang dibuatnya sendiri (`created_by`). Praktik yang statusnya bukan `draft` tidak dapat diubah.

## 4.9 Batch pengaturan nilai (FR-G8)

Batch update nilai manual, pelanggaran/blokir, dan mark-all untuk multiple siswa dalam satu jadwal (port CI4 Cbtnilai::simpanNilaiInput, save_katrol, save_pengurangan, mark_all).

Endpoint (dalam grup `grades`, dilindungi `auth` + `cbt.role:admin,guru,panitia`):

| Endpoint | Method | Fungsi |
|---|:---:|---|
| `/cbt/grades/{scheduleId}/batch-score` | POST | Batch update nilai manual + feedback untuk multiple siswa |
| `/cbt/grades/{scheduleId}/batch-violations` | POST | Batch update violations_count + blokir status + alasan |
| `/cbt/grades/{scheduleId}/batch-mark` | POST | Batch mark-all (tandai selesai/dikoreksi atau belum) untuk semua atau attempt yang dipilih |

Otorisasi: admin & panitia dapat mengatur semua; guru hanya nilai pada jadwal yang mapelnya miliknya. Semua perubahan dicatat di `exam_activity_logs` untuk jejak audit.

## 4.10 Telegram + Mode Pemeliharaan (FR-G11)

Port dari CI4 `App\Services\TelegramService`, `App\Services\MaintenanceService`, dan `App\Filters\MaintenanceFilter`.

### Telegram (notifikasi ke grup/channel)

Endpoint (dalam grup `setting`, dilindungi `auth` + `cbt.role:admin,guru,panitia`):

| Endpoint | Method | Fungsi |
|---|:---:|---|
| `POST /cbt/admin/setting/telegram/test` | POST | Kirim pesan tes ke grup Telegram untuk verifikasi konfigurasi |

Konfigurasi disimpan di `app_settings` (`telegram_bot_token`, `telegram_chat_id`) melalui form pengaturan umum. Kunci API tidak pernah dikomit ke repo.

### Maintenance mode

Mode pemeliharaan blokir seluruh aplikasi untuk pengguna non-admin. Admin, guru, panitia, dan pengawas tetap berakses penuh.

Endpoint (dalam grup `setting`, dilindungi `auth` + `cbt.role:admin,guru,panitia`):

| Field | Keterangan |
|---|---|
| `maintenance_aktif` | boolean, nyalakan/matikan maintenance |
| `maintenance_pesan` | teks pesan yang ditampilkan kepada pengguna |
| `maintenance_sampai` | datetime, batas waktu maintenance (opsional) |

Middleware `maintenance` terdaftar di `bootstrap/app.php` dan berjalan pada semua rute web. Route API (`/api/*`, `/cbt/api/*`), login, dan halaman maintenance dikecualikan. Saat maintenance aktif, API mengembalikan HTTP 503 dengan `Retry-After`, sedangkan web mengembalikan halaman maintenance Blade.

## 4.12 Aktivasi Siswa Massal (FR-G13)

Port dari CI4 `Cbtactivate`. Mengaktifkan / menonaktifkan akun siswa secara massal. Siswa yang belum punak akun `User` akan didaftarkan otomatis (dengan password default dan email placeholder).

Endpoint (dilindungi `auth` + `cbt.role:admin,guru,panitia`):

| Endpoint | Method | Fungsi |
|---|:---:|---|
| `/cbt/activation/siswa?ruang_id=&session_id=` | GET | Daftar siswa per ruang + sesi, dengan status akun & aktif |
| `/cbt/activation/activate` | POST | Aktifkan/nonaktifkan siswa berdasarkan ID array (`ids[]` + `active`) |
| `/cbt/activation/session` | POST | Aktifkan/nonaktifkan semua siswa dalam ruang + sesi (`ruang_id` + `session_id` + `active`) |

Otorisasi: admin, guru, dan panitia dapat mengaktifkan siswa manapun (tidak dibatasi kepemilikan ruang). Jika siswa belum punak akun & diaktifkan, akun `User` baru dibuat otomatis dengan role `siswa` dan password default.

Endpoint: **`POST /cbt/question-banks/{bankId}/questions/import`**
Middleware: `auth` + `cbt.role:admin,guru,panitia`.
Body: `multipart/form-data`, port 1:1 dari CI4 `Cbtbanksoal::uploadSoal`:

| Field | Keterangan |
|---|---|
| `id_bank` | ID bank soal tujuan (wajib, harus milik guru atau admin/panitia) |
| `replace` | `1` = hapus semua soal lama sebelum impor, default `0` (tambah) |
| `soal[<jenis>][<nomor>][soal]` | Konten soal (HTML) |
| `soal[<jenis>][<nomor>][opsi][A..E]` | Opsi (jenis 1 & 2) |
| `soal[<jenis>][<nomor>][kunci][]` | Kunci jawaban |
| `soal[<jenis>][<nomor>][baris][..]` | Baris tabel (jenis 3 menjodohkan) |
| `soal[<jenis>][<nomor>][kolom][..]` | Kolom tabel (jenis 3) |

Jenis soal (port 1:1 CI4): `1` = pilihan ganda, `2` = kompleks, `3` = menjodohkan, `4` = isian singkat, `5` = uraian/esai.
Gambar `data:` URL dalam diekstrak otomatis ke `storage/app/public/uploads/bank_soal/`.

Halaman UI impor tersedia di `GET /cbt/question-banks/{bankId}/import` (menggunakan mammoth.js di sisi klien untuk parsing .docx → tabel HTML).

Path kompatibel dengan CI4 lama: **`/cbt/api/*`** (FR-API-01). Autentikasi statis
dengan `Authorization: Bearer <token>` (token sama dengan `/api/v1/auth`,
disimpan sebagai `sha256` pada `users.api_token`); tiada sesi web, tiada CSRF.

| Endpoint | Method | Fungsi | Auth | Rate Limit |
|---|:---:|---|:---:|:---:|
| `/cbt/api/login` | POST | Login, kembalikan Bearer token | — | 5/min per identifier |
| `/cbt/api/logout` | POST | Cabut token | Bearer | — |
| `/cbt/api/jadwal` | GET | Daftar jadwal aktif tersedia peserta | Bearer | 60/mnt |
| `/cbt/api/soal` | GET | Butir soal per jadwal (**tanpa kunci jawaban**) | Bearer | 120/mnt |
| `/cbt/api/save-jawaban` | POST | Simpan satu jawaban idempoten (upsert) | Bearer | 60/mnt |
| `/cbt/api/submit` | POST | Finalisasi ujian + antrekan scoring | Bearer | — |
| `/cbt/api/audit` | POST | Batch flush log aktivitas klien | Bearer | 60/mnt |
| `/cbt/api/ping` | GET | Health check (DB) | Bearer | — |

Catatan: kunci jawaban **tidak pernah** disertakan dalam respons `/soal` (PRD 9.3).
Skoring hitung-ulang dikirim ke antrean `scoring` pada submit, bukan diproses sinkron,
agar endpoint simpan jawaban tetap ringan.


**Dokumen cetak lengkap (FR-OP-03), seluruhnya wajib login oleh panitia/guru:**
| Endpoint | Format |
|---|---|
| `/cbt/documents/kartu-peserta` | Kartu peserta per siswa/jumlah |
| `/cbt/documents/daftar-hadir/{scheduleId}` | Daftar hadir (ops. `room_id`) |
| `/cbt/documents/berita-acara/{scheduleId}` | Berita acara (ops. `proctor_name`, `supervisor_nip`, `notes`) |
| `/cbt/documents/kartu-meja/{scheduleId}` | Kartu meja (ops. `room_id`, memakai `seat_number` alokasi) |
| `/cbt/documents/pakta-integritas/{scheduleId}` | Pakta integritas + kolom tanda tangan |
| `/cbt/documents/kartu-pengawas/{scheduleId}` | Kartu pengawas dari data penugasan |
| `/cbt/documents/peserta-ujian/{scheduleId}` | Daftar peserta per ruang/sesi (ops. `room_id`, `session_id`) |

### 4.3 Beranda & Aksi Pengawas Ruang
- **Monitor Realtime:** `GET /cbt/proctor/monitor/{scheduleId}`
- **Reset Login Siswa:** `POST /cbt/proctor/attempts/{id}/reset-login`
- **Tambah Waktu Ekstra:** `POST /cbt/proctor/attempts/{id}/add-time`
- **Buka Kunci Siswa:** `POST /cbt/proctor/attempts/{id}/unblock`
- **Selesaikan Paksa:** `POST /cbt/proctor/attempts/{id}/force-finish`

---

## 5. Rencana Rollback Darurat (Rollback Plan)

Jika terjadi kendala infrastruktur kritis selama jendela cutover:
1. **Database Lama Utuh:** Database CI4 (`sts1-2026`) tetap berstatus *read-only* atau aktif paralel.
2. **Pengalihan Proxy Instan:** Kembalikan konfigurasi proxy Nginx `location /cbt` mengarah kembali ke server CI4 (downtime < 1 menit).
3. **Rekonsiliasi Jawaban:** Jawaban siswa yang tersimpan di `exam_answers` Laravel dapat diekspor kapan saja via command Artisan rekonsiliasi.
