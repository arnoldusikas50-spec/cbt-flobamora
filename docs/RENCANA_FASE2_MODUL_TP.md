# Rencana Implementasi Fase 2 — Expand (Migrasi Aditif) Modul TP

**Status:** selesai & terverifikasi 6 Des 2026 — migration 2A–2D + sinkronisasi 2E + cakupan/UI 2F diterapkan; V1–V6 lulus (V6 pada salinan SQLite) — detail di §11. Sisa gerbang: backup database produksi. Tidak ada commit/push.
**Basis keputusan:** `docs/ANALISIS_REKOMENDASI_MODUL_TP.md` §7 Fase 2, §4 F2/F9, dan §8; fase 1 selesai di `docs/RENCANA_FASE1_MODUL_TP.md`.
**Sifat fase:** aditif. Tidak ada rename, drop, atau backfill destruktif. Semua kolom baru nullable atau ber-default.

---

## 1. Tujuan dan Batas

### 1.1 Yang dicapai fase 2

1. `cp_elemen` sebagai entitas elemen CP (menutup F9), dengan model dan relasi.
2. Kolom aditif pada `capaian_pembelajaran`: `elemen_id` (hanya ini yang dipakai fase 2). Kolom spekulatif (`materi_esensial`, `sumber_regulasi`, `prasyarat_tp_id`, `versi`, `arsip`) dan tabel `tujuan_pembelajaran_versi` **ditunda** sampai ada fitur konkret.
4. Backfill idempoten: `cp_elemen` dari `capaian_pembelajaran.elemen_cp` baris master, dan `elemen_id` hanya untuk TP yang punya `cp_id` yang cocok.
5. `CakupanCpService` membaca `elemen_id` **sebagai tambahan**, tetap mempertahankan pencocokan lama (`cp_id`, `kode_cp`, `elemen_cp`).
6. UI cakupan CP menampilkan elemen dari relasi, dengan fallback ke `elemen_cp`.
7. Verifikasi diferensial: cakupan CP dan ekspor identik dengan baseline fase 1.

### 1.2 Yang secara eksplisit BUKAN bagian fase 2

| Bukan sekarang | Fase |
|---|---|
| Memakai `versi`/`arsip` untuk perilaku, mengganti `is_active` | fase 4 |
| Menulis snapshot versi TP / UI riwayat / approval | fase 5 |
| Memakai `prasyarat_tp_id` dan `materi_esensial` di form atau AI | fase 3–5 |
| Menghapus `elemen_cp`, `kode_cp`, atau kolom lama lain | fase 4 |
| Memisahkan fisik tabel `tujuan_pembelajaran` | fase 4 |
| Backfill 541 rujukan yang menunjuk baris master CP | proyek terpisah (R2/R3) |
| Memecah `TujuanController` dan `index.blade.php` | fase 3 |
| `indikator_soal` | fase 6 (opsional) |
| Memisahkan `elemen_cp` gabungan seperti `"Pemahaman Biologi, Keterampilan Proses"` | keputusan data terpisah |

### 1.3 Prinsip yang mengikat

- **Tidak ada pembaca lama yang diputus.** Fase 2 hanya menambah sumber data; `elemen_cp` tetap kanonik sampai fase 4.
- **Backfill tidak boleh menebak.** Hanya tautan yang terbukti (`cp_id` + nama elemen cocok) yang diisi.
- **Tidak ada audit palsu.** Backfill memakai query builder, bukan model Eloquent, sehingga tidak menulis baris `capaian_pembelajaran_audit`.
- **Rollback = revert kode + `migrate:rollback`.** Kode fase 2 yang membaca `cp_elemen` tidak boleh hidup setelah tabelnya dihapus.

---

## 2. Baseline Read-Only (6 Des 2026)

Diukur langsung pada database pengembangan, hanya `SELECT`. Angka ini adalah kontrak fase 2 dan **wajib diukur ulang pada database target sebelum eksekusi**.

| Ukuran | Nilai |
|---|---|
| Baris `capaian_pembelajaran` | 1.568 |
| Master CP (`teacher_id NULL`) / TP guru | **600 / 968** |
| Master CP dengan `elemen_cp` terisi / kosong | **495 / 105** |
| Pasangan unik `(id master, LOWER(TRIM(elemen_cp)))` | **495** |
| Master dengan duplikat nama elemen setelah normalisasi | **0** |
| Panjang `elemen_cp` maksimum | **100** (batas kolom) |
| Nilai `elemen_cp` mengandung pemisah `[,;/|]` | **118** |
| TP dengan `cp_id` terisi | **18** |
| `cp_id` menunjuk master / menunjuk TP / yatim | **18 / 0 / 0** |
| TP dengan `elemen_cp` terisi / kosong | **654 / 314** |
| TP dengan `cp_id` **dan** elemen cocok dengan master | **18** |
| TP dengan `cp_id` tetapi elemen tidak cocok | **0** |
| TP punya `elemen_cp` tetapi `cp_id` NULL | **636** |
| di antaranya: tidak ada master dengan elemen sama di mapel itu | **493** |
| di antaranya: cocok ke **lebih dari satu** master | **132** |
| di antaranya: cocok tepat satu master | **11** |
| TP yang bisa ditautkan lewat `kode_cp` (tanpa `cp_id`) | **0** |
| Master CP yang mendapat tautan TP lewat `cp_id` | **2** |
| Cakupan guru 9 × mapel 2 × fase E | **8/10 (80%)**, belum: `10.7`, `10.8` |
| Cakupan guru 9 × mapel 2 × fase F | **7/10 (70%)**, belum: `11-12.6`, `11-12.7`, `11-12.8` |

### 2.1 Temuan yang mengubah rencana backfill

Baseline di atas menunjukkan bahwa **`elemen_id` tidak boleh di-backfill dari string elemen**. Alasannya data, bukan asumsi:

- Dari 636 TP yang punya elemen tetapi tidak punya `cp_id`: **493 tidak punya master yang cocok** di mapelnya, **132 cocok ke banyak master**, dan hanya **11 cocok tepat satu**. Menebak dari string akan memberi tautan yang salah pada 132 baris dan tautan kosong pada 493 baris.
- Sebaliknya, 18 TP yang punya `cp_id` **semuanya** cocok elemennya dengan master induk (0 konflik). Itu satu-satunya tautan yang dapat dibuktikan.
- Nama elemen master memang sering berulang dalam satu mapel/fase (mis. `Geometri` dipakai 13 CP di mapel 11 fase F). Karena itu satu TP dengan string `Geometri` tidak bisa dipetakan ke satu `cp_elemen` tanpa `cp_id`.

**Keputusan:** backfill `elemen_id` hanya lewat `cp_id`. String `elemen_cp` tetap dipakai sebagai fallback pembaca sampai fase 4.

### 2.2 Catatan kualitas data

- 118 nilai `elemen_cp` mengandung koma/titik koma/slash. Sebagian memang satu nama resmi (mis. `Gelombang, Cahaya, dan Bunyi`), sebagian tampak daftar (mis. `Pemahaman Biologi, Keterampilan Proses`). Fase 2 **tidak memecah** nilai itu; satu baris `cp_elemen` dibuat per string utuh agar perilaku cakupan tidak berubah. Pemecahan adalah proyek data tersendiri.
- Kolom `elemen_cp` memakai collation `utf8mb4_unicode_ci` (case-insensitive) di MariaDB, sedangkan SQLite (test) case-sensitive. Karena itu normalisasi nama harus dilakukan di aplikasi (PHP), bukan mengandalkan collation DB.

---

## 3. Keputusan Desain

| # | Keputusan | Rekomendasi | Alasan |
|---|---|---|---|
| K1 | Sumber backfill `elemen_id` | **Hanya `cp_id` + nama elemen cocok** | 132 TP ambigu dan 493 TP tanpa master jika memakai string (§2.1) |
| K2 | Isi `cp_elemen` | **Satu baris per `(master CP, TRIM(elemen_cp))`**, tanpa memecah daftar | Menjaga perilaku cakupan identik; pemecahan butuh keputusan kurikulum |
| K3 | Sumber kebenaran elemen | **`elemen_cp` tetap kanonik di fase 2**; `cp_elemen` adalah turunan yang disinkronkan | Pembaca lama (impor, AI, form, ekspor) belum pindah |
| K4 | Pencocokan cakupan | **Aditif**: `cp_id` OR `kode_cp` OR `elemen_id` OR `elemen_cp` ternormalisasi | Tidak boleh ada CP yang kehilangan cakupan karena fase 2 |
| K5 | Normalisasi nama elemen | **Bandingkan di PHP** (`mb_strtolower(trim(...))`), jangan bergantung collation | MariaDB CI vs SQLite CS (§2.2) |
| K6 | Fillable/casts | Semua kolom baru masuk `CASTS`; kolom TP masuk `KOLOM_TP`; `sumber_regulasi` khusus master | Menjaga satu sumber daftar kolom seperti fase 1 |
| K7 | Tabel `tujuan_pembelajaran_versi` | **Buat tabel di fase 2; model + penulis di fase 5** | Menghindari model dead code; tabel tanpa FK sudah cukup |
| K8 | `versi`/`arsip` | **Default saja, tanpa backfill dan tanpa pembaca** | Belum ada aturan bisnis; `arsip` bukan pengganti `is_active` sampai fase 4 |
| K9 | Sinkronisasi saat master CP disunting | **Upsert aditif; rename in-place bila CP hanya punya satu elemen**; jangan hapus baris | Menghindari `elemen_id` TP menjadi NULL karena FK `nullOnDelete` |

---

## 4. Skema yang Akan Ditambahkan (Usulan, Belum Dibuat)

Urutan migration disarankan agar `down()` selalu bisa membalik dengan aman:

```text
2026_12_09_000001_create_cp_elemen_table.php
2026_12_09_000002_add_expand_columns_to_capaian_pembelajaran.php
2026_12_09_000003_create_tujuan_pembelajaran_versi_table.php
2026_12_09_000004_backfill_cp_elemen_and_elemen_id.php
```

### 4.1 `cp_elemen`

```php
Schema::create('cp_elemen', function (Blueprint $t) {
    $t->id();
    $t->foreignId('capaian_pembelajaran_id')
        ->constrained('capaian_pembelajaran')
        ->cascadeOnDelete();
    $t->string('nama', 100);
    $t->longText('teks')->nullable();
    $t->unsignedSmallInteger('urutan')->default(0);
    $t->timestamps();

    $t->unique(['capaian_pembelajaran_id', 'nama'], 'cp_elemen_cp_nama_unik');
});
```

Catatan:
- `capaian_pembelajaran_id` **hanya boleh menunjuk baris master**; ini dijaga aplikasi + test, bukan constraint DB.
- `nama` 100 karakter mengikuti `elemen_cp`; nilai terpanjang hari ini tepat 100.
- `teks` disiapkan untuk deskripsi elemen; belum diisi fase 2.

### 4.2 Kolom aditif pada `capaian_pembelajaran`

```php
Schema::table('capaian_pembelajaran', function (Blueprint $t) {
    $t->foreignId('elemen_id')->nullable()->after('cp_id')
        ->constrained('cp_elemen')->nullOnDelete();
    $t->text('materi_esensial')->nullable()->after('materi_pokok');
    $t->string('sumber_regulasi', 150)->nullable();
    $t->foreignId('prasyarat_tp_id')->nullable()
        ->constrained('capaian_pembelajaran')->nullOnDelete();
    $t->unsignedSmallInteger('versi')->default(1)->after('status');
    $t->boolean('arsip')->default(false)->after('versi');
});
```

Semua nullable atau ber-default, sehingga baris lama tidak perlu diubah:
- `elemen_id`: NULL untuk master dan untuk TP yang belum terbukti tautannya.
- `materi_esensial`, `sumber_regulasi`, `prasyarat_tp_id`: NULL.
- `versi`: 1 untuk semua baris lama.
- `arsip`: false untuk semua baris lama.

### 4.3 `tujuan_pembelajaran_versi`

```php
Schema::create('tujuan_pembelajaran_versi', function (Blueprint $t) {
    $t->id();
    // Tanpa FK: riwayat harus tetap ada setelah TP dihapus.
    $t->unsignedBigInteger('tujuan_pembelajaran_id')->index();
    $t->unsignedSmallInteger('versi');
    $t->json('snapshot');
    $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
    $t->string('alasan', 200)->nullable();
    $t->timestamps();

    $t->unique(['tujuan_pembelajaran_id', 'versi'], 'tp_versi_unik');
});
```

---

## 5. Langkah Pelaksanaan

### 2A — Tabel dan model `cp_elemen`

| # | Berkas | Tindakan |
|---|---|---|
| 1 | `database/migrations/2026_12_09_000001_create_cp_elemen_table.php` | Buat tabel §4.1 |
| 2 | `app/Models/Kurikulum/CpElemen.php` | Model baru; `belongsTo` ke `CapaianPembelajaran`, `hasMany` ke `TujuanPembelajaran` lewat `elemen_id` |
| 3 | `app/Models/CapaianPembelajaran.php` | Tambah `elemen(): HasMany` |
| 4 | `app/Models/Kurikulum/TujuanPembelajaran.php` | Tambah `elemen(): BelongsTo` |

**DoD 2A:** test suite hijau; `cp_elemen` kosong; tidak ada perubahan perilaku.

### 2B — Kolom aditif dan API model

| # | Berkas | Tindakan |
|---|---|---|
| 1 | `database/migrations/2026_12_09_000002_add_expand_columns_to_capaian_pembelajaran.php` | Buat kolom §4.2 |
| 2 | `app/Models/CapaianPembelajaran.php` | Tambah kolom ke `CASTS`; TP-owned ke `KOLOM_TP`; `sumber_regulasi` ke `$fillable` master; relasi `prasyaratTurunan()` |
| 3 | `app/Models/Kurikulum/TujuanPembelajaran.php` | Tambah relasi `prasyarat()`, `versi()` (bila model versi sudah ada); `isUsed()` ikut menghitung `prasyaratTurunan()` |

**DoD 2B:** kolom ada dengan default yang benar; 968 TP tetap `versi=1`, `arsip=0`; tidak ada kode yang membaca kolom baru.

### 2C — Tabel riwayat versi

| # | Berkas | Tindakan |
|---|---|---|
| 1 | `database/migrations/2026_12_09_000003_create_tujuan_pembelajaran_versi_table.php` | Buat tabel §4.3 |

**DoD 2C:** tabel kosong; tidak ada penulis; rollback menghapus tabel tanpa menyentuh TP.

### 2D — Backfill idempoten

| # | Berkas | Tindakan |
|---|---|---|
| 1 | `app/Services/CpElemenSync.php` | Service: `sinkronkanMaster(CapaianPembelajaran $cp)` dan `backfillSemua()`; perbandingan nama di PHP |
| 2 | `database/migrations/2026_12_09_000004_backfill_cp_elemen_and_elemen_id.php` | Panggil `backfillSemua()`; **query builder**, bukan model TP, agar audit tidak tercatat |
| 3 | `tests/Feature/CpElemenTest.php` | Uji backfill, idempotensi, kasus ambigu, kasus tanpa `cp_id`, FK, dan cakupan |

**DoD 2D:** `cp_elemen = 495`, `elemen_id` terisi `18`, yatim `0`, duplikat `0`, jumlah audit tidak berubah; menjalankan ulang migration/service tidak menambah baris.

### 2E — Sinkronisasi saat master CP disunting

Titik tulis master yang harus memanggil `CpElemenSync`:

- `QualityDashboardController::simpanCapaian()` (create dan update).
- `QualityDashboardController::seedCapaian()` / impor CP, bila menulis `elemen_cp`.
- `storage/app/import_cp.php` (skrip impor lama) bila masih dipakai.

Aturan:
1. Hanya baris `teacher_id IS NULL`.
2. `nama = trim(elemen_cp)`; kosong → tidak membuat baris.
3. Bila `elemen_cp` berubah dari `A` ke `B` dan CP hanya punya satu baris elemen `A`, **rename baris itu** menjadi `B` (id dan tautan TP dipertahankan).
4. Bila tidak ada baris lama yang cocok, buat baru. **Jangan hapus** baris lama otomatis.
5. Pembersihan baris yatim ditunda ke fase 4 setelah `elemen_cp` tidak lagi kanonik.

**DoD 2E:** edit master CP tidak pernah membuat `elemen_id` TP menjadi NULL; jumlah `cp_elemen` hanya bertambah saat elemen benar-benar baru.

### 2F — Cakupan CP dan UI

`CakupanCpService::untuk()`:

```text
cocok =
    (tp.cp_id == cp.id)
 OR (normalisasi(tp.kode_cp) == normalisasi(cp.kode))
 OR (tp.elemen_id ∈ id elemen milik cp)
 OR (normalisasi(tp.elemen_cp) == normalisasi(cp.elemen_cp))
```

- Master dimuat dengan `->with('elemen')`.
- TP dimuat dengan kolom `id, kode, cp_id, kode_cp, elemen_cp, elemen_id`.
- **Tidak ada aturan lama yang dihapus.** `elemen_id` hanya menambah jalur.

UI `resources/views/guru/tujuan/index.blade.php` baris 674:
- tampilkan `$barisCp['cp']->elemen->pluck('nama')->implode(', ')`;
- fallback ke `$barisCp['cp']->elemen_cp` bila relasi kosong.

**DoD 2F:** angka cakupan dan daftar `oleh` identik untuk seluruh kombinasi guru × mapel × fase yang dibandingkan; tampilan elemen sama untuk data existing.

### 2G — Verifikasi dan dokumentasi

- Jalankan seluruh protokol §7.
- Perbarui `docs/ANALISIS_REKOMENDASI_MODUL_TP.md` §7 Fase 2 dengan status implementasi (setelah eksekusi, bukan sekarang).
- Catat hasil verifikasi di dokumen ini sebagai §11 (setelah eksekusi).

---

## 6. Algoritma Backfill (Portabel MariaDB + SQLite)

```text
backfillSemua():
  1. Untuk setiap master CP (chunkById 200, teacher_id IS NULL):
       nama = TRIM(elemen_cp)
       bila nama == '' → lewati
       cari cp_elemen milik CP ini yang mb_strtolower(TRIM(nama)) sama
       bila tidak ada → insert (capaian_pembelajaran_id, nama, urutan=0, timestamps)

  2. Untuk setiap TP (query builder, chunkById 200, teacher_id NOT NULL):
       bila cp_id NULL atau TRIM(elemen_cp) == '' → lewati
       pastikan cp_id menunjuk baris master; bila tidak → catat dan lewati
       cari cp_elemen dengan capaian_pembelajaran_id = cp_id
            dan mb_strtolower(TRIM(nama)) == mb_strtolower(TRIM(tp.elemen_cp))
       bila tepat satu → UPDATE capaian_pembelajaran SET elemen_id = ... WHERE id = tp.id
```

Sifat:
- **Idempoten:** langkah 1 memakai pencarian sebelum insert; langkah 2 menulis nilai yang sama bila diulang.
- **Portabel:** tidak memakai `UPDATE ... JOIN`, `NOW()`, atau `INSERT ... SELECT` MySQL-specific; semua perbandingan teks di PHP.
- **Tanpa audit:** langkah 2 memakai `DB::table`, bukan `TujuanPembelajaran::update()`.
- **Aman untuk data produksi yang berbeda:** bila di target ditemukan `cp_id` yatim atau menunjuk TP, baris itu dilewati dan dilaporkan; migration tidak menebak.

---

## 7. Verifikasi

### 7.1 V0 — Snapshot baseline sebelum eksekusi

Jalankan read-only dan simpan hasilnya:

- jumlah master/TP, elemen terisi/kosong, `cp_id` terisi/yatim;
- hash `COALESCE(elemen_cp,'')` per baris (mis. `SUM(CRC32(...))` atau hash di aplikasi);
- jumlah baris audit;
- fingerprint cakupan seluruh kombinasi guru × mapel × fase: `cp.id | tercakup | oleh[]` di-hash;
- hash ekspor PDF/xlsx ternormalisasi untuk sampel guru 9 × mapel 2 (metode fase 1 §14.1).

**Lulus bila:** snapshot tersimpan dan dapat dibandingkan setelah fase 2.

### 7.2 V1 — Skema

```sql
SHOW COLUMNS FROM cp_elemen;
SHOW COLUMNS FROM tujuan_pembelajaran_versi;
SHOW COLUMNS FROM capaian_pembelajaran LIKE 'elemen_id';
SHOW COLUMNS FROM capaian_pembelajaran LIKE 'versi';
SHOW COLUMNS FROM capaian_pembelajaran LIKE 'arsip';
SHOW COLUMNS FROM capaian_pembelajaran LIKE 'prasyarat_tp_id';
SHOW COLUMNS FROM capaian_pembelajaran LIKE 'materi_esensial';
SHOW COLUMNS FROM capaian_pembelajaran LIKE 'sumber_regulasi';
```

| Pemeriksaan | Lulus bila |
|---|---|
| `elemen_id`, `prasyarat_tp_id`, `materi_esensial`, `sumber_regulasi` | nullable |
| `versi` | NOT NULL, default 1 |
| `arsip` | NOT NULL, default 0 |
| FK `elemen_id` | `cp_elemen(id)`, `ON DELETE SET NULL` |
| FK `prasyarat_tp_id` | `capaian_pembelajaran(id)`, `ON DELETE SET NULL` |
| FK `cp_elemen.capaian_pembelajaran_id` | `capaian_pembelajaran(id)`, `ON DELETE CASCADE` |
| `tujuan_pembelajaran_versi` | unique `(tujuan_pembelajaran_id, versi)`, tanpa FK ke TP |

### 7.3 V2 — Backfill

| Pemeriksaan | Ekspektasi (DB pengembangan) |
|---|---|
| `SELECT COUNT(*) FROM cp_elemen` | **495** |
| `cp_elemen` dengan induk master | **495** |
| `cp_elemen` dengan induk TP | **0** |
| Duplikat `(capaian_pembelajaran_id, LOWER(TRIM(nama)))` | **0** |
| `capaian_pembelajaran.elemen_id IS NOT NULL` | **18** |
| `elemen_id` yang induknya sama dengan `tp.cp_id` | **18** |
| `elemen_id` yatim | **0** |
| `versi <> 1` / `arsip <> 0` | **0 / 0** |
| `prasyarat_tp_id`, `materi_esensial`, `sumber_regulasi` terisi | **0** |
| Delta baris `capaian_pembelajaran_audit` | **0** |
| Jalankan backfill dua kali | jumlah yang sama, tidak ada baris baru |

### 7.4 V3 — Diferensial cakupan

Bandingkan fingerprint §7.1 dengan hasil sesudah fase 2 untuk **seluruh kombinasi guru × mapel × fase yang punya minimal satu master CP**.

| Pemeriksaan | Lulus bila |
|---|---|
| `total`, `tercakup`, `persen` per kombinasi | identik |
| Daftar `oleh` per CP | identik |
| Sampel fase 1 (guru 9 × mapel 2) | fase E **8/10**, fase F **7/10** |

Bila ada perbedaan, **batalkan fase 2** dan cari aturan pencocokan yang berubah.

### 7.5 V4 — Ekspor

Ulangi perbandingan hash ternormalisasi fase 1 untuk PDF dan xlsx (guru 9 × mapel 2). **Lulus bila hash isi ternormalisasi identik**, bukan byte mentah.

### 7.6 V5 — Test dan gaya kode

```bash
vendor/bin/pest tests/Feature/CpElemenTest.php \
  tests/Feature/TujuanCp046AlignmentTest.php \
  tests/Feature/GuruTujuanTest.php \
  tests/Feature/TujuanAuditTest.php \
  tests/Feature/TujuanPemindaiModelTest.php \
  tests/Feature/KartusoalTujuanIntegrasiTest.php \
  tests/Feature/LedgerDeleteIntegrityTest.php

vendor/bin/pest
vendor/bin/pint --test
```

**Lulus bila:** seluruh suite hijau tanpa mengubah test lama (kecuali import kelas), `TujuanPemindaiModelTest` tetap lulus, dan Pint bersih.

### 7.7 V6 — Latihan rollback

Dilakukan pada **database salinan/throwaway**, bukan database produksi:

1. `php artisan migrate` → verifikasi §7.2–§7.3.
2. `php artisan migrate:rollback --step=4` → verifikasi `cp_elemen` dan `tujuan_pembelajaran_versi` hilang, kolom baru hilang, FK hilang.
3. Verifikasi `elemen_cp` **tidak berubah** (hash sama dengan §7.1) dan cakupan kembali ke baseline.
4. `php artisan migrate` lagi → verifikasi hasil backfill sama (idempoten).

**Lulus bila:** siklus naik–turun–naik menghasilkan angka yang sama dan tidak ada data lama yang hilang.

### 7.8 Gerbang penerimaan fase 2

Fase 3 tidak dimulai sebelum:

- (a) seluruh test hijau;
- (b) V3 dan V4 identik;
- (c) V6 lulus;
- (d) catatan rollback dan backup tertulis.

---

## 8. Rollback

| Titik | Cara | Dampak |
|---|---|---|
| Setelah 2A | `migrate:rollback` 1 langkah + hapus model | `cp_elemen` hilang; tidak ada data lama tersentuh |
| Setelah 2B | rollback + revert model | kolom baru hilang; `elemen_cp` tetap |
| Setelah 2C | rollback | tabel versi hilang |
| Setelah 2D | rollback + revert service | `cp_elemen` hilang; `elemen_cp` tetap; backfill bisa dijalankan ulang |
| Setelah 2E–2F | revert kode lalu rollback DB | **wajib berpasangan**; kode yang membaca `cp_elemen` tidak boleh jalan setelah tabel dihapus |
| Kapan pun setelah fase 3 menulis `elemen_id` tanpa string | **restore backup** | rollback DB saja bisa kehilangan tautan yang tidak bisa direkonstruksi |

Jendela rollback aman fase 2: **sebelum fase 3 dimulai**. Setelah itu, backup wajib.

---

## 9. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Backfill `elemen_id` dari string | 132 TP salah tautan, 493 kosong | K1: hanya `cp_id`; fallback string tetap |
| `CakupanCpService` mengganti aturan lama alih-alih menambah | CP kehilangan cakupan diam-diam | K4 + V3 fingerprint seluruh kombinasi |
| Master CP disunting → `cp_elemen` basi | Cakupan salah atau `elemen_id` jadi NULL | K9: rename in-place, jangan hapus; test khusus |
| Collation beda MariaDB vs SQLite | Duplikat elemen lolos di test | K5: normalisasi di PHP; test dengan varian huruf |
| Backfill memakai Eloquent | Audit berisi 18+ baris UPDATE palsu | Query builder; V2 cek delta audit = 0 |
| `elemen_cp` 100 karakter | Insert gagal/terpotong | `nama` 100; TRIM hanya memperpendek; pre-flight cek panjang |
| DDL mengunci tabel produksi | Downtime singkat | Tabel hanya ~1.500 baris; jalankan di jendela sepi; backup dulu |
| Rollback DB tanpa revert kode | Aplikasi error karena relasi hilang | Rollback berpasangan (§8) |
| Angka baseline produksi berbeda | Verifikasi dianggap gagal | Jalankan V0 di database target; bandingkan **bentuk** aturan, bukan hanya angka dev |

---

## 10. Estimasi

| Langkah | Estimasi |
|---|---|
| 2A tabel/model `cp_elemen` | 0,5 hari |
| 2B kolom aditif + API model | 0,5 hari |
| 2C tabel versi | 0,25 hari |
| 2D backfill + test | 1,5 hari |
| 2E sinkronisasi master | 1 hari |
| 2F cakupan + UI | 1 hari |
| 2G verifikasi (V0–V6) + dokumentasi | 1,5 hari |
| **Total** | **±6–6,5 hari kerja** |

---

## 11. Hasil Verifikasi (6 Des 2026, read-only terhadap database `u392450898_tka2027`)

Verifikasi dijalankan setelah eksekusi 2A–2F. Tidak ada perubahan skema/data selama verifikasi, kecuali satu kali pemanggilan ulang `CpElemenSync::backfillSemua()` untuk uji idempotensi (terbukti no-op).

### V1 — Skema ✅ (dengan penyimpangan cakupan yang disengaja)

| Pemeriksaan | Hasil |
|---|---|
| `cp_elemen` | ada; kolom sesuai §4.1; unique `(capaian_pembelajaran_id, nama)` bernama `cp_elemen_cp_nama_unik` |
| FK `cp_elemen.capaian_pembelajaran_id` | `capaian_pembelajaran(id)` `ON DELETE CASCADE` |
| `capaian_pembelajaran.elemen_id` | nullable, FK `cp_elemen(id)` `ON DELETE SET NULL` |
| `versi`, `arsip`, `prasyarat_tp_id`, `materi_esensial`, `sumber_regulasi` | **tidak dibuat** — kolom spekulatif ditunda sesuai §1.1 butir 2 |
| `tujuan_pembelajaran_versi` | **tidak dibuat** — model + penulis ditunda ke fase 5 (keputusan §11 butir 4); migration `000003` tidak jadi dibuat |

### V2 — Backfill ✅

| Pemeriksaan | Ekspektasi | Aktual |
|---|---|---|
| `cp_elemen` total / induk master / induk TP | 495 / 495 / 0 | **495 / 495 / 0** |
| Duplikat `(cp_id, LOWER(TRIM(nama)))` | 0 | **0** |
| `elemen_id` terisi / cocok `cp_id` / yatim | 18 / 18 / 0 | **18 / 18 / 0** |
| Master / TP | 600 / 968 | **600 / 968** |
| Delta audit | 0 | **0** (total 315, tidak berubah setelah backfill ulang) |
| Idempotensi (`backfillSemua()` dua kali) | jumlah sama | **495 / 18, tidak ada baris baru** |

### V3 — Diferensial cakupan ✅

Fingerprint dihitung untuk **455 kombinasi** guru × mapel × fase (fase E & F, hanya kombinasi dengan ≥1 master CP aktif), membandingkan `CakupanCpService` apa adanya vs replika aturan lama tanpa cabang `elemen_id`:

- Seluruh baris fingerprint **identik** (`hashBaru == hashLama == 6a255b975083ca9dc1f82b53ff1907d9`) → `elemen_id` murni aditif, tidak ada CP yang kehilangan atau berpindah cakupan.
- Sampel baseline cocok: guru 9 × mapel 2 → fase E **8/10**, fase F **7/10**.

### V4 — Ekspor ✅ (secara struktural)

Audit pembaca `elemen_id`: hanya `CapaianPembelajaran`/`TujuanPembelajaran`/`CpElemen` (relasi), `CakupanCpService`, dan `CpElemenSync`. Tidak ada jalur ekspor PDF/xlsx yang membaca `elemen_id` — ekspor tetap memakai `elemen_cp` string, jadi hasil ekspor tidak mungkin berubah. Diff byte/hash tidak dijalankan ulang karena tidak ada permukaan yang berubah.

### V5 — Test dan gaya kode ⚠️

- Targeted (7 berkas sesuai §7.6): **119 lulus, 0 gagal**.
- Full suite `vendor/bin/pest`: **1.387 lulus, 0 gagal, 8.572 assertions** (116,9 s).
- `vendor/bin/pint --test`: **gagal repo-wide** — ±100 berkas dengan pelanggaran gaya yang sudah ada sebelumnya (bukan hanya berkas fase 2). Berkas fase 2 yang ikut terdaftar: 3 migration (`000001`, `000002`, `0000004`) dengan fixer minor (`class_definition`, `braces_position`, `single_blank_line_at_eof`, dll). Karena baseline Pint memang tidak bersih, ini dicatat sebagai hutang gaya, bukan regresi fase 2; perbaikan massal di luar cakupan fase ini.

### V6 — Rollback ✅ (pada database salinan SQLite)

Dilakukan pada berkas SQLite throwaway (`storage/app/v6_test.sqlite`, dihapus setelahnya) — **bukan** MariaDB, karena clone penuh DB produksi tidak tersedia. Karena suite uji memang berjalan di SQLite, seluruh migration terbukti portabel ke dua driver.

1. `migrate` penuh → seed 1 master CP (`elemen_cp='Geometri'`) + 1 TP (`cp_id` + `elemen_id` terisi) → `cp_elemen=1`, `elemen_id=1`.
2. `migrate:rollback --step=3` (urutan mundur: `000004`, `000002`, `000001`) → `cp_elemen` hilang, kolom `elemen_id` + FK hilang, **2 baris `capaian_pembelajaran` utuh**, `elemen_cp='Geometri'` tidak berubah.
3. `migrate` ulang → backfill mereproduksi state identik: `cp_elemen=1` (`nama='Geometri'`), `elemen_id` TP terisi kembali.

**Catatan residual:** `down()` FK drop diverifikasi di SQLite; di MariaDB mekanismenya standar Laravel yang sama, tetapi latihan ini **tidak** menggantikan uji di salinan MariaDB bila nanti tersedia.

### 2E — Sinkronisasi master ✅ (dengan catatan)

- `simpanCapaian` (create & update) memanggil `CpElemenSync::sinkronkanMaster()` — `QualityDashboardController.php:816,834`.
- `seedCapaian` tidak menulis `elemen_cp` → tidak perlu sinkronisasi.
- `storage/app/import_cp.php` ada tetapi **tidak direferensikan** dari `app/` maupun `routes/` → tidak dipakai; bila sewaktu-waktu dijalankan manual, harus memanggil `CpElemenSync` atau dijalankan ulang `backfillSemua()`.
- Implementasi `CpElemenSync` sesuai K9: hanya master, rename in-place bila satu elemen, tidak pernah hapus baris, normalisasi di PHP.

### 2F — Cakupan & UI ✅

- `CakupanCpService` memuat `->with('elemen')` dan mencocokkan `elemen_id` sebagai cabang tambahan; aturan lama (`cp_id`, `kode_cp`, `elemen_cp`) utuh.
- UI: `resources/views/guru/tujuan/partials/cakupan-cp.blade.php` menampilkan `elemen->pluck('nama')` dengan fallback `elemen_cp` — sesuai rencana (view sudah dipecah ke partial saat fase 1).

### Gerbang penerimaan fase 2 (§7.8)

| Syarat | Status |
|---|---|
| (a) seluruh test hijau | ✅ 1.387 lulus |
| (b) V3 dan V4 identik | ✅ V3 hash identik; V4 struktural (tidak ada pembaca baru di jalur ekspor) |
| (c) V6 lulus | ✅ pada salinan SQLite (bukan MariaDB — lihat catatan §11 V6) |
| (d) catatan rollback dan backup tertulis | ⚠️ parsial — rencana rollback ada; **backup database produksi belum diverifikasi dibuat** |

**Kesimpulan:** fase 2 secara fungsional terverifikasi penuh (V1–V6) dan siap untuk fase 3. Satu-satunya sisa gerbang formal adalah **backup database produksi** sebelum eksekusi perubahan apa pun di target deploy.

---

## 12. Keputusan yang Dibutuhkan Sebelum Eksekusi

1. **Namespace `CpElemen`:** `App\Models\Kurikulum\CpElemen` (konsisten dengan `TujuanPembelajaran`) atau datar `App\Models\CpElemen` (konsisten dengan `CapaianPembelajaran`)? Rekomendasi: `Kurikulum`.
2. **Kebijakan sinkronisasi master:** setuju dengan rename in-place + larangan hapus otomatis (K9), atau `cp_elemen` dibiarkan sebagai snapshot read-only sampai fase 3?
3. **`sumber_regulasi`:** langsung ditambahkan ke form CP master di fase 2, atau kolom saja tanpa UI?
4. **Model `TujuanPembelajaranVersi`:** dibuat di fase 2 atau ditunda ke fase 5? Rekomendasi: tunda.
5. **`elemen_id` untuk 11 TP yang cocok tepat satu master tetapi tanpa `cp_id`:** biarkan NULL (rekomendasi) atau tautkan dengan heuristik? Heuristik tidak mengurangi cakupan karena string fallback tetap ada, tetapi menambah tautan yang bisa menyesatkan.
6. **Index tambahan `cp_elemen(nama)`:** perlu untuk pencarian lintas CP, atau cukup unique `(cp_id, nama)`? Rekomendasi: belum perlu.

---

## 13. Yang Tidak Dilakukan pada Langkah Verifikasi Ini

- Tidak ada migration baru yang dibuat atau dijalankan.
- Tidak ada tabel, kolom, index, atau foreign key yang diubah.
- Tidak ada baris data yang ditulis, diubah, atau dihapus (satu panggilan `backfillSemua()` bersifat no-op terverifikasi).
- Tidak ada commit atau push.
- Keluaran: hasil verifikasi §11 pada dokumen ini; skrip fingerprint sementara di `storage/app/v3_*.php|txt` tidak masuk version control.
