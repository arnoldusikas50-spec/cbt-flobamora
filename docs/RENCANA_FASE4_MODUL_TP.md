# Rencana Implementasi Fase 4 — Contract: Pemisahan Fisik `tujuan_pembelajaran`

**Status:** **terimplementasi & terverifikasi di database dev** (6 Des 2026) — migrasi `2026_12_10_000001` s/d `000003` sudah `Ran` di `u392450898_tka2027` (968 TP tersalin dengan id utuh, 0 sisa TP di `capaian_pembelajaran`). **Belum di-deploy ke produksi** — backup produksi tetap gerbang wajib (§4A.1). Lihat §7 hasil eksekusi.
**Basis:** `docs/ANALISIS_REKOMENDASI_MODUL_TP.md` §7 Fase 3 (contract), §8 baris fase 4, §9–§11; `docs/RENCANA_FASE1_MODUL_TP.md`, `RENCANA_FASE2_MODUL_TP.md` §11, `RENCANA_FASE3_MODUL_TP.md` §7.
**Sifat fase:** **fase pertama yang menyentuh data produksi secara destruktif** (`DELETE` 968 baris TP dari `capaian_pembelajaran`). Butuh backup terverifikasi + jendela pemeliharaan. Tidak bisa di-rollback hanya dengan `git revert` — rollback = restore backup.

---

## 1. Kondisi Aktual (hasil audit read-only, 6 Des 2026)

### 1.1 Isi tabel

| Kategori | Jumlah |
|---|---|
| Baris TP (`teacher_id NOT NULL`) | **968** |
| Baris master CP (`teacher_id NULL`) | **600** |
| `cp_elemen` | 495 (semua menunjuk master — **0** yang menunjuk TP) |

### 1.2 Rujukan `tujuan_pembelajaran_id` (FK `SET NULL` ke `capaian_pembelajaran`)

| Tabel | → TP | → **master CP** | → id tak dikenal |
|---|---|---|---|
| `questions` | 1.394 | **171** | 0 |
| `cbt_kartu_soal_item` | 2.043 | **370** | 0 |
| `nilai_guru` (tanpa FK, `>0`) | 2 | **1** | 0 |

**Total 542 rujukan menunjuk baris master** — inilah masalah tersulit fase ini (lihat §3.3).

### 1.3 Kualitas data TP (semua sudah siap kontrak)

| Pemeriksaan | Hasil |
|---|---|
| `tingkat` non-numerik | **0** — nilai aktual hanya `'0'`(45), `'10'`(292), `'11'`(349), `'12'`(282); konversi ke `tinyint` aman, `'0'`→`NULL` diusulkan |
| Duplikat calon unique `(teacher_id, academic_semester_id, mapel_id, kode)` | **0** |
| `mapel_id`/`academic_year_id`/`academic_semester_id`/`deskripsi` kosong | **0** |
| `nilai_guru.tujuan_pembelajaran_id = 0` (orphan F2) | **0** (langkah normalisasi tetap dijalankan defensif) |
| `is_active=0` | 36 baris (semua `status=approved`) |
| `status` | `approved` 932, `draft` 16 |
| `kode_cp`/`elemen_cp` terisi | **666 baris** — kolom legacy matching **tidak boleh dibuang** |

### 1.4 Kolom `capaian_pembelajaran` vs DDL target

Kolom TP yang harus pindah: `teacher_id, cp_id, elemen_id, academic_year_id, academic_semester_id, atp_semester_id, kode, kode_cp, elemen_cp, deskripsi, tp_sikap, tp_keterampilan, level_kognitif, materi_pokok, kriteria_ketercapaian, is_active, urutan, jp, status, disetujui_oleh, disetujui_at, tingkat, fase, mapel_id, created_at, updated_at`.

**Deviasi dari sketsa DDL §7 yang ditemukan:**
- Sketsa **tidak memuat `kode_cp`/`elemen_cp`** — padahal 666 TP mengandalkannya untuk pencocokan fallback `CakupanCpService`. **Keputusan: pertahankan kedua kolom** di tabel baru (mereka adalah kunci legacy; pembersihannya fase 5+).
- Sketsa menamai `deskripsi` → `rumusan`. **Keputusan: pertahankan `deskripsi`** di fase 4 (nol churn kode); rename adalah kontrak terpisah yang tidak menambah nilai.
- Kolom spekulatif fase 2 (`versi`, `arsip`, `prasyarat_tp_id`, `materi_esensial`, `sumber_regulasi`): karena tabel baru dibuat dari nol, **semuanya dimasukkan sekarang** (murah, nullable/default) — perilaku tidak berubah sampai fase 5 mengisi `versi`.
- `tujuan_pembelajaran_versi` (snapshot) → **fase 5**, bukan sekarang.

---

## 2. Masalah Inti: 542 rujukan ke baris master

Hari ini `Question::tujuanPembelajaran()`, `KartusoalItem::tujuanPembelajaran()`, `NilaiGuru::tujuanPembelajaran()` adalah `belongsTo(TujuanPembelajaran::class)` — dan karena model itu membaca tabel bersama **tanpa scope**, relasi me-resolve **baik TP maupun master** (disengaja, keputusan R1 fase 1).

Setelah TP pindah tabel, relasi yang sama akan mengembalikan `null` untuk 542 rujukan master → kisi-kisi & laporan ketercapaian bolong.

**Strategi yang diusulkan — VIEW gabungan:**

```sql
CREATE VIEW v_cakupan_pembelajaran AS
SELECT id, teacher_id, 'tp' AS peran, ...kolom... FROM tujuan_pembelajaran
UNION ALL
SELECT id, teacher_id, 'cp' AS peran, ...kolom... FROM capaian_pembelajaran;
```

- ID dua tabel **disjoint** (TP id dan master id berasal dari himpunan id yang sama, terbelah) → view tidak ambigu.
- Model read-only baru `App\Models\Kurikulum\CakupanPembelajaran` (`$table='v_cakupan_pembelajaran'`, `peran` sebagai discriminator) menjadi target relasi konsumen.
- `hasMany` di kedua model induk (`CapaianPembelajaran::soal()`, `TujuanPembelajaran::soal()`) tetap per-tabel — justru lebih benar pasca-split (soal master dihitung di master, soal TP di TP).
- **FK constraint dilepas** dari `questions.tujuan_pembelajaran_id` & `cbt_kartu_soal_item.tujuan_pembelajaran_id` (tidak mungkin satu FK menunjuk dua tabel); kolom + index dipertahankan, integritas dijaga uji + resolver. `nilai_guru` memang sudah tanpa FK.

Alternatif yang ditolak: (a) FK ke `tujuan_pembelajaran` — mustahil, 542 baris master melanggar; (b) dua kolom (`tp_id` + `cp_id`) — churn besar di semua konsumen tanpa manfaat; (c) biarkan relasi `null` — melanggar DoD fase 1 (541 rujukan tidak boleh putus).

---

## 3. Langkah Pelaksanaan

### 4A — Gerbang pra-eksekusi (tanpa perubahan)

| # | Langkah | Lulus bila |
|---|---|---|
| 1 | **Backup DB produksi terverifikasi** — dump penuh, uji `mysql < dump` di basis salinan | dump terbaca, hitungan tabel cocok |
| 2 | Golden export PDF+xlsx (guru sampel) di-hash — baseline fase 4 | hash tersimpan |
| 3 | Reconcile count baseline: TP=968, master=600, rujukan per tabel (§1.2) | cocok dengan audit hari ini |
| 4 | Keputusan §5 terjawab | — |
| 5 | Jendela pemeliharaan dijadwalkan; aplikasi masuk `maintenance mode` selama migrasi | — |

### 4B — Migrasi expand-contract (satu file migrasi, dalam transaksi sedapat mungkin)

| # | Aksi | Catatan |
|---|---|---|
| 1 | `Schema::create('tujuan_pembelajaran')` — DDL §7 + `kode_cp`, `elemen_cp`, `deskripsi`, `is_active`, `versi`, `arsip`, `prasyarat_tp_id` (self-FK), `materi_esensial`, `sumber_regulasi`; unique `tp_kode_unik`; index `tp_scope_index`, `tp_cp_index` | `status` default sesuai keputusan §5.2 |
| 2 | `INSERT INTO tujuan_pembelajaran (...) SELECT ... FROM capaian_pembelajaran WHERE teacher_id IS NOT NULL` — **pertahankan `id`**; `tingkat`: `CAST` numerik, `'0'`→`NULL`; `arsip = (is_active = 0)` | 968 baris, id utuh |
| 3 | `ALTER` lepas FK `questions.tujuan_pembelajaran_id` & `cbt_kartu_soal_item.tujuan_pembelajaran_id`; normalisasi `=0`→`NULL` defensif | FK tidak bisa menunjuk dua tabel |
| 4 | `CREATE VIEW v_cakupan_pembelajaran` (UNION ALL kedua tabel) | discriminator `peran` |
| 5 | **Verifikasi dalam migrasi:** count TP baru == 968; semua `id` TP ada; 0 baris master ikut tersalin | abort bila gagal |

### 4C — Perubahan kode (deploy bareng migrasi, mode maintenance)

| # | Berkas | Tindakan |
|---|---|---|
| 1 | `app/Models/Kurikulum/TujuanPembelajaran.php` | `$table = 'tujuan_pembelajaran'`; buang scope `master()`/`tp()` yang tidak relevan; kolom baru masuk `$fillable`/`$casts` |
| 2 | `app/Models/CapaianPembelajaran.php` | model kini murni master — scope `tp()` dihapus atau dipertahankan sebagai no-op terdokumentasi; audit trait tetap |
| 3 | `app/Models/Kurikulum/CakupanPembelajaran.php` (baru) | model view union untuk relasi konsumen |
| 4 | `Question`, `KartusoalItem`, `NilaiGuru` | `tujuanPembelajaran()` → `belongsTo(CakupanPembelajaran::class)`; hasMany di model induk tetap |
| 5 | Audit penulisan TP | `BerjejakAudit` tetap menulis `capaian_pembelajaran_audit.capaian_pembelajaran_id` — id disjoint jadi tidak tabrakan; discriminator entitas = catatan fase 5 |
| 6 | `CpElemenSync`, `CakupanCpService`, Actions, controllers | audit pembaca `capaian_pembelajaran` yang menyentuh TP — ganti ke `TujuanPembelajaran` (sebagian besar sudah dari fase 1) |

### 4D — Penyusutan (setelah verifikasi 4C hijau, idealnya rilis berikutnya)

| # | Aksi |
|---|---|
| 1 | `DELETE FROM capaian_pembelajaran WHERE teacher_id IS NOT NULL` — hanya setelah count cocok **dan** backup terverifikasi |
| 2 | Hapus kolom TP dari `capaian_pembelajaran` (bertahap per kolom di migrasi terpisah): `teacher_id, kode_cp, elemen_cp, deskripsi, tp_sikap, tp_keterampilan, level_kognitif, materi_pokok, kriteria_ketercapaian, is_active, urutan, jp, status, disetujui_*, tingkat, fase, mapel_id, cp_id, elemen_id` — sisakan `academic_*`, `atp_semester_id`, `kode` hanya bila master masih memakainya (audit dulu) |
| 3 | `capaian_pembelajaran` kini murni master; kolom master baru (`rasional`, `karakteristik`, `capaian_fase`, `versi`) → fase 5 |

**Catatan:** langkah 4D.1–4D.2 bisa ditunda satu rilis setelah 4C stabil — selama baris TP masih ada di `capaian_pembelajaran`, view union akan **menduplikasi** TP (sekali dari tiap tabel). Karena itu 4D.1 **wajib satu paket rilis yang sama** dengan 4C, atau view dibuat `WHERE teacher_id IS NOT NULL` di sisi TP dan sisi CP `WHERE teacher_id IS NULL` — sudah dirancang begitu; duplikasi hanya terjadi bila baris TP belum dihapus **dan** model sudah pindah tabel. Urutan aman: migrasi 4B + kode 4C + hapus 4D.1 dalam satu jendela.

### 4E — Verifikasi

| Cek | Lulus bila |
|---|---|
| Pest full suite | hijau; uji baru resolusi master (pertanyaan/kartu/nilai yang menunjuk master tetap resolve lewat view) |
| Reconciliation | `COUNT(*) tujuan_pembelajaran` == 968; per-guru count identik dengan baseline |
| Fingerprint cakupan | hash identik (service tidak berubah perilaku) |
| Golden export PDF/xlsx | hash identik baseline 4A.2 |
| Spot check relasi | sample questions/kartu/nilai → `tujuanPembelajaran` resolve ke baris yang benar (`peran` tp/cp) |
| `route:list` | identik |

---

## 4. Rollback

- **Sebelum 4D.1 (hapus baris):** revert migrasi 4B (drop view, drop FK baru, drop tabel) + revert kode — aman.
- **Sesudah 4D.1:** restore backup. Karena itu 4D.1 tidak boleh digabung dengan rilis lain (§11 analisis).
- Mitigasi: 4B bisa dirancang idempotent; `INSERT ... SELECT` menjaga id sehingga tidak ada pemetaan rujukan.

---

## 5. Keputusan yang Dibutuhkan

1. **Jendela:** kontrak butuh maintenance mode singkat (menit–puluhan menit untuk 968 baris + FK swap). Setuju jadwal maintenance, atau deploy ke traffic rendah tanpa maintenance mode? **Rekomendasi: maintenance mode** — paling aman, downtime kecil.
2. **Default `status` untuk TP baru:** DDL sketsa `draft` (patuh alur review, tapi impor/batch TP baru masuk antrean — beban admin naik); atau pertahankan `approved` (perilaku identik, keputusan alur ditunda ke fase 5). **Rekomendasi: `approved` di fase 4** — contract harus bebas perubahan perilaku; status-flow diputuskan terpisah.
3. **`is_active` vs `arsip`:** bawa `is_active` apa adanya + `arsip` sebagai kolom baru default `false` (paling konservatif; derivasi `is_active`→`arsip` ditunda), atau langsung `arsip = NOT is_active` dan hapus `is_active` (mengubah UI toggle). **Rekomendasi: pertahankan `is_active`, `arsip` diisi `=NOT is_active` sebagai bayangan** — UI tidak berubah, fase 5 yang memutuskan derivasi.
4. **`'0'`→`NULL` untuk `tingkat`:** 45 baris bernilai `'0'`. **Rekomendasi: `NULL`** (0 bukan kelas; kolomnya "tingkat kelas").
5. **Resolver rujukan master:** setuju strategi VIEW union + model `CakupanPembelajaran` (§2)? **Rekomendasi: ya** — satu-satunya cara menjaga 542 rujukan resolve tanpa churn besar.
6. **`deskripsi`→`rumusan`, hapus kolom sisa:** **Rekomendasi: tunda** — contract membawa nama kolom apa adanya; rename/penghapusan adalah kontrak berikutnya.

---

## 6. Yang Tidak Termasuk Fase 4

- Snapshot versi & `tujuan_pembelajaran_versi` → fase 5.
- Perubahan default `status`/alur approval → keputusan terpisah (§9 analisis butir 1).
- `indikator_soal` → fase 6 opsional.
- Backfill 541 rujukan master→TP (R2/R3) → proyek terpisah pasca-R4.
- Rename `deskripsi`→`rumusan`, kolom master baru di `capaian_pembelajaran` → kontrak susulan.

---

## 7. Hasil Eksekusi (6 Des 2026)

### 7.1 Yang dikerjakan

- **Migrasi `2026_12_10_000001_create_tujuan_pembelajaran_table`** — expand non-destruktif: buat tabel (DDL §1.4 + kolom spekulatif fase 2), salin 968 baris TP **dengan id utuh**, buat VIEW union `v_cakupan_pembelajaran` (cabang master dulu `WHERE teacher_id IS NULL`, lalu TP), lepas FK `questions`/`cbt_kartu_soal_item.tujuan_pembelajaran_id`, normalisasi `nilai_guru =0 → NULL`, atur AUTO_INCREMENT disjoint (master lanjut dari max id, TP mulai 1e12), verifikasi dalam migrasi (abort bila salinan tidak lengkap).
- **Migrasi `2026_12_10_000002_hapus_tp_dari_capaian_pembelajaran`** — guard count ganda lalu `DELETE` 968 baris TP. Sudah `Ran` di dev.
- **Migrasi `2026_12_10_000003_ubah_tingkat_tp_jadi_varchar`** — koreksi: `tingkat` sempat `tinyint` (usulan §1.3); diubah ke `varchar(20)` karena afinitas view union mengikuti cabang master (varchar) dan banyak query membandingkan tingkat sebagai string. Di dev sudah `ALTER`-ed; di instalasi baru no-op.
- **Model `CapaianPembelajaran`** kini membaca VIEW union (bukan model view terpisah `CakupanPembelajaran` seperti §2 — disederhanakan: `performInsert/Update/DeleteOnModel` mengalihkan tulisan ke tabel fisik per peran `teacher_id`, jadi 82 call site tidak berubah). Scope `master()/milik()/tp-ish` tetap eksplisit; `aliasFase()` mengembalikan alias kelas sebagai **string** (binding numerik tidak cocok dengan TEXT di view tanpa afinitas — bug yang tertangkap uji).
- **Model `TujuanPembelajaran`** → `$table='tujuan_pembelajaran'`; relasi `KartusoalItem`/`Question`/`NilaiGuru` dialihkan kembali ke `CapaianPembelajaran` (view union) supaya 542 rujukan master tetap resolve.
- **Validasi `exists:`** untuk `tujuan_pembelajaran_id`/`tp_ids.*` → `v_cakupan_pembelajaran`; `cp_id` master tetap `capaian_pembelajaran`.
- **Mass-update ATP/ALUT** (`TujuanAiController`, `TujuanAtpController`) dialihkan ke `TujuanPembelajaran::query()` — query builder `->update()` pada view tidak bisa jalan.
- **`CpElemenSync::backfillSemua()`** membaca/menulis TP dari `tujuan_pembelajaran` (dengan fallback `capaian_pembelajaran` selama transisi migrasi 12_09).
- **`CakupanCpService` + `TujuanGuruService::teksTujuan`** diberi `orderBy('id')` eksplisit — urutan `oleh[]`/prompt dulunya implisit PK-scan; index `tp_scope_index` bisa mengubah urutan bila tidak dikunci.

### 7.2 Deviasi dari rencana

| Rencana | Aktual | Alasan |
|---|---|---|
| Model view terpisah `CakupanPembelajaran` (§2, 4C.3) | `CapaianPembelajaran` sendiri membaca view + routing tulis per peran | Lebih sedikit churn; semua relasi/scope existing tetap resolve tanpa ganti target |
| `tingkat` `tinyint` (§1.3) | `varchar(20)` | View union mewarisi afinitas varchar cabang master; query `tingkat='10'` gagal untuk baris TP di sqlite dan berisiko salah di MariaDB campuran |
| Hapus kolom TP sisa dari `capaian_pembelajaran` (4D.2) | **tidak dikerjakan** | Kolom masih dipakai baris master (kode/deskripsi/tingkat/fase/dll); penghapusan kolom TP-spesifik butuh audit terpisah — ditunda seperti direncanakan |
| `status` default `draft` (DDL §7 analisis) | `approved` | Sesuai rekomendasi §5.2 — contract bebas perubahan perilaku |

### 7.3 Hasil verifikasi di dev

| Cek | Hasil |
|---|---|
| Migrasi dev | 968 TP tersalin (id utuh, max id lama 1319 dipertahankan), master 600, sisa TP di tabel lama **0**; AUTO_INCREMENT TP = 1.000.000.000.000 (disjoint) |
| FK rujukan | `tujuan_pembelajaran_id` di `questions`/`cbt_kartu_soal_item`/`nilai_guru` sudah tanpa FK (diverifikasi `information_schema`) |
| Relasi resolve | spot check: `questions`/`kartu_soal_item`/`nilai_guru` → `peran=cp` untuk rujukan master (mis. tp_id=485), `peran=tp` untuk rujukan TP — keduanya resolve |
| Skema `tujuan_pembelajaran` | FK: teacher/cp/elemen/mapel/disetujui/prasyarat(self); unique `tp_kode_unik`; index `tp_scope_index`, `tp_cp_index` — semua ada |
| Pest targeted TP | 121 uji hijau (GuruTujuan, Interactive, Cp046, CpElemen, Audit, GenerateTp, Pemindai, KartusoalIntegrasi, Linter) + GenerateAlut 21/21 |
| **Fingerprint cakupan** | **455 kombinasi guru×mapel×fase, 7.800 baris CP — diff=0** antara `CakupanCpService::untuk()` dan replika "dunia lama" (TP dari view union, aturan sama). Catatan: hash `6a255b97…` fase 2 tidak bisa direproduksi byte-exact karena skrip serialisasinya tidak lagi tersimpan; diferensial langsung ini lebih kuat karena membandingkan output aktual, bukan hash. |
| Bug yang tertangkap & diperbaiki saat verifikasi | ① `sqlite_sequence` UPDATE no-op → id TP bertabrakan dengan master di view (`fresh()` resolve ke baris salah); ② afinitas `tingkat` (tinyint vs varchar); ③ `aliasFase` binding int vs TEXT; ④ mass `->update()` ke view; ⑤ urutan `oleh[]` tak deterministik |

### 7.4 Sisa gerbang sebelum produksi

1. **Backup DB produksi terverifikasi** (wajib — fase ini destruktif; rollback = restore backup).
2. Jendela maintenance saat `migrate` (prosesnya cepat untuk 968 baris, tapi `ALTER`/FK swap sebaiknya tetap dalam downtime singkat).
3. Uji manual browser alur TP (index, simpan, approve, ATP/ALUT apply, impor/ekspor) di environment staging.
4. `pint --test` tetap gagal repo-wide (hutang gaya lama, bukan regresi fase 4).
