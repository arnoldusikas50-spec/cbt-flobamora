# Rencana Fase 6 — `indikator_soal` Expand + Cleanup 4D.2

**Status:** selesai — migrasi 4D.2 + fase 6A dieksekusi dan terverifikasi di dev DB (MariaDB) 12 Des 2026; menunggu commit.
**Basis:** `docs/ANALISIS_REKOMENDASI_MODUL_TP.md` §7 Fase 4 (indikator), §8 baris fase 6, §11 butir 6; `docs/RENCANA_FASE4_MODUL_TP.md` §6 (4D.2 ditunda); `docs/RENCANA_FASE5_MODUL_TP.md` §6.
**Sifat:** dua jalur independen dalam satu fase — (A) expand aditif `indikator_soal`, (B) penyusutan kolom TP-sisa di `capaian_pembelajaran`. Keduanya non-destruktif terhadap data TP.

---

## A. `indikator_soal` sebagai entitas (expand saja)

### A.1 Kondisi aktual (audit dev, 6 Des 2026)

| Fakta | Angka |
|---|---|
| `cbt_kartu_soal_item` total | 2.417 |
| `indikator_soal` teks terisi | **2.417 (100%)** |
| Pasangan `(tujuan_pembelajaran_id, indikator_soal)` distinct | 2.417 — tidak ada duplikat |
| Item → TP (`peran='tp'`) | 2.043 |
| Item → master CP (`peran='cp'`) | **370 — mustahil di-FK-kan ke `tujuan_pembelajaran`** |

Implikasi: backfill menghasilkan ~2.043 entitas (bukan 2.417); 370 item ber-rujukan master tetap teks-saja sampai kontrak memutuskan nasib rujukan master (masalah R5 yang sama dengan fase 4). Generator AI menulis placeholder `'Indikator soal '.$i` — `disetujui` default false sudah tepat.

### A.2 Desain expand

```php
Schema::create('indikator_soal', function (Blueprint $t) {
    $t->id();
    $t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajaran')->cascadeOnDelete();
    $t->text('rumusan');
    $t->string('level_kognitif', 4)->nullable();   // dari item.level_kognitif saat backfill
    $t->string('bentuk_disarankan', 20)->nullable();
    $t->string('asal', 10)->default('guru');       // guru|ai|impor|backfill
    $t->boolean('disetujui')->default(false);
    $t->timestamps();
    $t->unique(['tujuan_pembelajaran_id', 'rumusan'], 'indikator_tp_rumusan_unik');
});

Schema::table('cbt_kartu_soal_item', function (Blueprint $t) {
    $t->foreignId('indikator_soal_id')->nullable()->after('indikator_soal')
      ->constrained('indikator_soal')->nullOnDelete();
});
```

- Kolom teks `indikator_soal` **dipertahankan** — semua reads tetap jalan (kontrak beku); `indikator_soal_id` adalah jalur entity paralel.
- Backfill idempoten: `INSERT` distinct `(tp_id, trim(indikator_soal))` untuk item yang `peran='tp'` → lalu `UPDATE item.indikator_soal_id` per pasangan. `asal='backfill'`, `level_kognitif` dari item pertama, `disetujui=false`.
- **Dual-write** di titik tulis item (bukan baca): `KartusoalController` create/update item + generator AI — upsert indikator per `(tp_id, rumusan)` lalu isi `indikator_soal_id`; teks `indikator_soal` tetap ditulis seperti sekarang.
- `StoreKartusoalItemRequest` + rule `exists:indikator_soal,id` untuk `indikator_soal_id` (nullable).

### A.3 Yang TIDAK di fase ini

- Migrasi reads ke entitas (contract fase tersendiri), UI manajemen indikator, `disetujui` workflow, item ber-rujukan master (370) — menunggu keputusan R5/master-CP.

---

## B. Cleanup 4D.2 — kolom TP-sisa di `capaian_pembelajaran`

### B.1 Hasil audit kolom

| Kolom | Nilai non-kosong di 600 master | Pemakaian di luar domain TP |
|---|---|---|
| `cp_id`, `elemen_id` | 0 | hanya `CapaianPembelajaran`, `CakupanCpService`, `CpElemenSync` — semua sudah TP-aware |
| `atp_semester_id` | 0 | hanya `AtpAlurHelpers` (alokasi ATP = domain TP) |
| `urutan`, `jp` | 0 | hit `StudentController`/`TeacherController` dsb. adalah kolom tabel lain, bukan ini |
| `disetujui_oleh`, `disetujui_at` | 0 | hanya definisi model |
| **`teacher_id`** | — | **dipertahankan** — diskriminator view union & routing tulis `tabelFisik()` |

Sebaliknya kolom yang terlihat "TP" tetapi **dipakai master** (jangan disentuh): `tp_sikap` (173), `tp_keterampilan` (173), `level_kognitif` (306), `materi_pokok` (276), `kriteria_ketercapaian` (263), `status`/`is_active`/`tingkat`/`fase`/`academic_*`/`mapel_id`/`kode*`/`deskripsi`.

### B.2 Masalah view union

`v_cakupan_pembelajaran` me-SELECT semua kolom dari kedua tabel. Menghapus kolom dari `capaian_pembelajaran` memutus view → harus dibuat ulang dalam migrasi yang sama: **cabang master mengeluarkan literal `NULL`** untuk 7 kolom tersebut, cabang TP tetap membaca nilai nyata. Kontrak baca view tidak berubah — baris TP tetap resolve `cp_id`/`urutan`/`disetujui_*` lewat cabang TP.

### B.3 Langkah

1. Migrasi `2026_12_12_000001_bersihkan_kolom_tp_dari_capaian_pembelajaran.php`:
   - `DROP VIEW v_cakupan_pembelajaran`
   - `Schema::table('capaian_pembelajaran')` drop 7 kolom + FK `disetujui_oleh`
   - `CREATE VIEW` ulang: master branch `SELECT ..., NULL AS cp_id, NULL AS elemen_id, ...` ; TP branch seperti sekarang
   - `down()`: kembalikan kolom (nullable/default) + view lama — restore backup tetap jalur resmi
2. Cek `CakupanCpService`/`CpElemenSync` tidak query `capaian_pembelajaran.cp_id/elemen_id` langsung (harus lewat view/model).
3. Verifikasi: fingerprint cakupan 455 kombinasi harus identik (kolom yang dibuang tidak dibaca service), full pest, spot-check view.

---

## C. Verifikasi gabungan

- **V1** migrasi sqlite throwaway hijau (create+drop view dalam satu file migrasi — urutan kritis).
- **V2** backfill indikator: jumlah entitas = distinct `(tp_id, rumusan)` ≈ 2.043; `item.indikator_soal_id` terisi untuk semua item ber-TP; 370 item master `indikator_soal_id=NULL`.
- **V3** fingerprint cakupan identik pra/pasca cleanup kolom.
- **V4** full pest + uji baru: dual-write membuat/memakai `indikator_soal_id`; item master tidak ikut ter-backfill.
- **V5** rollback sqlite: kedua migrasi `down()` bersih.
- **V6** dev DB: jalankan migrate, verifikasi view + counts.

## D. Rollback

Keduanya aditif/expand-contract: indikator = tabel + kolom nullable baru; cleanup = drop kolom master (data master tidak pernah mengisinya — kehilangannya nol informasi). Rollback formal = `migrate:rollback` atau restore backup.

## E. Keputusan yang diusulkan (ikuti kecuali keberatan)

| # | Usulan |
|---|---|
| E1 | Backfill indikator hanya untuk item ber-rujukan TP; 370 item master tetap teks-saja |
| E2 | Dedup indikator per `(tujuan_pembelajaran_id, rumusan)` — unique index |
| E3 | Dual-write sinkron: upsert entitas + teks `indikator_soal` tetap ditulis; reads tidak diubah |
| E4 | Drop 7 kolom (bukan `teacher_id`); view dibuat ulang dengan literal NULL di cabang master, dalam migrasi yang sama |
| E5 | `asal='backfill'` untuk hasil migrasi; `disetujui=false` semua |

---

## F. Hasil eksekusi (12 Des 2026)

### Deviasi dari rencana

| Rencana | Aktual | Alasan |
|---|---|---|
| `rumusan` `text` + unique | `string(500)` + unique | Unique index pada TEXT tidak diizinkan InnoDB tanpa prefix length; data existing maks 191 char |
| Dual-write di controller + generator AI | Hook `KartusoalItem::saving` → `IndikatorSoal::untukItem()` | Satu titik mencakup SEMUA jalur tulis (store, update, clone, generator AI, massal) tanpa menyentuh ~10 call site; `indikator_soal_id` sengaja tidak masuk `$fillable` (server-derived) |
| Rule `exists:indikator_soal` di `StoreKartusoalItemRequest` | Tidak ditambahkan | Form belum mengirim `indikator_soal_id`; reads tidak berubah — masuk kontrak fase tersendiri |

### Bug yang tertangkap verifikasi

`chunk()` offset-pagination + `WHERE indikator_soal_id IS NULL` yang menyusut saat update → **hanya ~separuh item tertaut** (1.043/2.043). Diperbaiki: kandidat ditarik penuh dulu (`->get()`, ~2rb baris) baru di-update. Migrasi di-rollback + re-run untuk membuktikan perbaikan end-to-end.

### Hasil dev DB (MariaDB)

| Metrik | Nilai |
|---|---|
| Migrasi 4D.2 (`000001`) | DONE — 7 kolom TP-sisa dibuang dari `capaian_pembelajaran`, view union dibangun ulang |
| Migrasi `000002` (tabel + kolom) | DONE |
| Migrasi `000003` (backfill) | DONE ~4–6 mnt |
| Entitas `indikator_soal` | **1.488** (dedup dari 2.043 pasangan unik `(tp_id, rumusan)` — 555 item berbagi entitas) |
| Item TP tertaut | **2.043/2.043** — 0 sisa null |
| Item master CP | 370 — `indikator_soal_id` NULL, tidak ada entitas (sesuai E1) |
| Item tujuan NULL | 4 — tidak tertaut (benar) |
| Item dengan teks ≠ entitas | 0 |

### Verifikasi lain

- `tests/Feature/IndikatorSoalTest.php` — 7 uji baru, semua hijau (dedup, master-CP negatif, update memindahkan tautan, id yatim).
- Uji kartu soal regresi (`KartusoalTujuanIntegrasiTest` + `KartusoalTest`) — 41 lulus.
- Migrasi 4D.2 sebelumnya sudah lolos siklus up→down→up di sqlite throwaway.
- **V5 rollback (dev MariaDB, data nyata):** `migrate:rollback --step=2` menghapus tabel + kolom FK dengan 2.417 item & teks indikator utuh → `migrate` ulang mereproduksi state **identik** (1.488 entitas `asal=backfill`, 2.043 item tertaut, 0 master-CP).
