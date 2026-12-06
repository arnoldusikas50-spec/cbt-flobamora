# Rencana Implementasi Fase 5 — Versi & Approval TP

**Status:** **terimplementasi & terverifikasi** (6 Des 2026) — migrasi `2026_12_11_000001`/`000002` sudah `Ran` di dev (`u392450898_tka2027`): 952 TP approved mendapat versi 1 `alasan='migrasi'`. Full suite pest **1.396 lulus / 0 gagal**. Belum di-deploy produksi. Lihat §7.
**Basis:** `docs/ANALISIS_REKOMENDASI_MODUL_TP.md` §8 baris fase 5, §7 DDL `tujuan_pembelajaran_versi`, §9–§11; `docs/RENCANA_FASE4_MODUL_TP.md` §5–§6 (keputusan tertunda).
**Sifat fase:** aditif — satu tabel baru + kolom yang sudah ada (`versi`, `arsip`) mulai dipakai. Tidak ada penghapusan data. DoD: *approve → ubah → pulihkan versi 1 menghasilkan PDF identik.*

---

## 1. Kondisi Aktual (hasil audit read-only)

### 1.1 Yang sudah ada

| Komponen | Status |
|---|---|
| Tabel `tujuan_pembelajaran` | sudah berisi kolom `versi` (smallint, default 1), `arsip` (bool), `prasyarat_tp_id`, `materi_esensial`, `sumber_regulasi` — **semuanya belum ada yang menulis** |
| Backfill fase 4 | `versi=1` untuk 968 TP; `arsip = NOT is_active` (36 TP `is_active=0` → `arsip=1`) |
| Transisi status | `SimpanTujuanAction` sudah mengembalikan `approved`→`draft` saat `bidangMateri` berubah (baris 70–90); `rejected`→`draft` pada edit apa pun |
| Approval | `TujuanApprovalController::approve/reject` — hanya admin/panitia (`kebijakan->menyetujui`), menulis `disetujui_oleh`/`disetujui_at` |
| Gerbang pakai | `TujuanPembelajaran::scopeSiapPakai` = `is_active AND status='approved'`; `CakupanCpService` juga mensyaratkan keduanya |
| Ekspor | `TujuanImportExportController::exportPdf` → view `guru.tujuan.export_pdf` + `DocumentPdfService` |

### 1.2 Jalur tulis konten TP (audit penelusuran)

| Jalur | File | Menyentuh konten materi? |
|---|---|---|
| Simpan/update tunggal | `SimpanTujuanAction::execute` | **ya** — satu-satunya pintu tulis materi (CRUD + impor CSV + duplikasi + salin semester semuanya lewat sini) |
| Buat baru | `SimpanTujuanAction` cabang insert | ya (TP baru → `versi=1`, belum perlu snapshot) |
| Approve/reject | `TujuanApprovalController` | status saja |
| Toggle aktif | `StatusTujuanAction` | `is_active` saja |
| Alokasi ATP massal | `TujuanAiController` ~L609, `TujuanAtpController` ~L101 | hanya `urutan`/`jp`/`atp_semester_id` — **bukan materi** |
| Hapus | `HapusTujuanAction` | — |

**Kesimpulan audit:** snapshot hook cukup dipasang di dua titik — `SimpanTujuanAction` (pra-update TP approved) dan `TujuanApprovalController::approve`. Jalur lain tidak mengubah materi.

### 1.3 Masalah yang fase ini pecahkan

1. **Tidak ada jejak versi TP.** Saat TP approved diubah, konten lama hilang permanen — padahal PDF/kisi-kisi yang pernah diserahkan bisa jadi masih merujuk rumusan lama. DoD menuntut pemulihan.
2. **`versi`/`arsip` kolom mati** — fase 4 menyiapkannya, fase 5 menghidupkan.
3. **`status` hanya 3 nilai** (`draft`/`approved`/`rejected`); rancangan menyebut `review`/`arsip` — keputusan enum ditunda (lihat §5.4).
4. **Default `status='approved'`** masih gerbang terbuka F7 — keputusan §9.1 analisis belum diambil; fase 5 kandidat menutupnya tapi berdampak beban review admin (§5.5).

---

## 2. Desain yang Diusulkan

### 2.1 Tabel `tujuan_pembelajaran_versi`

Mengikuti sketsa DDL §7 analisis (sudah direvisi untuk dunia pasca-fase-4):

```php
Schema::create('tujuan_pembelajaran_versi', function (Blueprint $t) {
    $t->id();
    $t->unsignedBigInteger('tujuan_pembelajaran_id')->index(); // TANPA FK — riwayat harus tahan hapus TP
    $t->unsignedSmallInteger('versi');
    $t->json('snapshot');        // seluruh kolom konten TP saat snapshot
    $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
    $t->string('alasan', 200)->nullable();  // 'approve', 'perubahan_materi', 'restore', dst
    $t->boolean('arsip')->default(false);   // versi yang sudah digantikan
    $t->timestamps();
    $t->unique(['tujuan_pembelajaran_id', 'versi']);
```

Catatan deviasi dari sketsa: tambah `arsip` bool di baris versi (kolom `arsip` di TP adalah status arsip TP, bukan penanda versi usang — jangan dicampur). FK sengaja tidak dipasang sesuai catatan sketsa ("riwayat harus tahan hapus").

### 2.2 Snapshot = JSON penuh baris TP

`snapshot` menampung **seluruh atribut termaterialisasi** TP (semua kolom `KOLOM_TP` kecuali `id`, `created_at`, `updated_at`), bukan hanya `bidangMateri` — alasan: PDF ekspor dan laporan dapat membaca kolom di luar daftar materi (`is_active`, `status`, `disetujui_*`, alokasi ATP), dan "PDF identik" mensyaratkan state lengkap. JSON juga tahan evolusi skema tanpa migrasi.

### 2.3 Kapan snapshot dibuat (dua pemicu)

1. **`approve`** — sebelum/ sesudah status berubah? **Setelah** update status berhasil, snapshot konten *approved* dengan `alasan='approve'`, `versi = tp.versi + 1`, lalu `tp.versi++`. Versi 1 TP existing yang sudah approved di-backfill saat migrasi (lihat §3.4).
2. **Perubahan materi pada TP approved** — di `SimpanTujuanAction`, ketika `$berubahMateri && status==='approved'`, snapshot konten *pra-update* (masih approved) dengan `alasan='perubahan_materi'`, `arsip=true` — inilah "pengarsipan otomatis saat materi berubah". Lalu update berjalan seperti biasa (status→draft).

Dedup: snapshot `perubahan_materi` dan `approve` bisa berisi konten identik bila guru approve → edit → approve lagi tanpa ubah materi. Cegah dengan hash konten: lewati insert bila hash snapshot terakhir sama (kolom `hash` char(64) opsional — atau bandingkan JSON decode; putuskan di §5.2).

### 2.4 Restore

Endpoint baru `POST /tujuan/{id}/versi/{versi}/pulihkan` (policy: pemilik TP atau admin/panitia). Mekanisme:

1. Ambil baris versi → `snapshot`.
2. Tulis ulang atribut konten ke TP (via `SimpanTujuanAction`-setara atau update langsung — **bukan** lewat `SimpanTujuanAction` karena restore bukan input guru; gunakan aksi khusus `PulihkanVersiTujuanAction` di `Actions/Tujuan`).
3. Status hasil restore → `draft` (konsisten dengan aturan "perubahan isi membatalkan persetujuan"); `disetujui_*` dikosongkan.
4. Snapshot state pra-restore ikut dicatat (`alasan='restore'`) agar restore sendiri bisa di-undo.

UI: minimal — daftar versi + tombol pulihkan di modal TP (partial `modal-tp`), plus endpoint JSON untuk uji.

### 2.5 Hal yang sengaja TIDAK di fase ini

- Enum `TujuanStatus` + status `review`/`arsip` — butuh migrasi nilai status + perubahan gate `scopeSiapPakai`; diputuskan terpisah (§5.4).
- Peran penelaah sejawat — keputusan kebijakan sekolah, bukan teknis (§9.3 analisis); reviewer tetap admin/panitia.
- `prasyarat_tp_id`, `materi_esensial`, `sumber_regulasi` — tetap kolom mati; `prasyarat` butuh UI relasi tersendiri.
- Kolom sisa TP di `capaian_pembelajaran` (4D.2 fase 4) — audit terpisah.
- Default `status` — lihat §5.5.

---

## 3. Langkah Pelaksanaan

### 5A — Migrasi + model (non-destruktif)

- `2026_12_11_000001_create_tujuan_pembelajaran_versi_table.php` — tabel + index.
- `2026_12_11_000002_backfill_versi_tp_approved.php` — untuk tiap TP `status='approved'`: insert versi 1 (`snapshot` = state sekarang, `alasan='migrasi'`, `user_id=NULL`) **hanya bila belum ada baris versi**; set `tp.versi = jumlah snapshot` (umumnya 1). TP draft/rejected tidak di-backfill (belum punya "versi approved" yang bermakna).
- `App\Models\Kurikulum\TujuanPembelajaranVersi` — `$table`, `$fillable`, `casts` (`snapshot`→array, `arsip`→bool), relasi `belongsTo(TujuanPembelajaran::class, 'tujuan_pembelajaran_id')` dan `user()`.
- Uji migrasi di sqlite via test file temporer (pola fase 4).

### 5B — Snapshot service

- `App\Services\TujuanVersiService` (atau method di `AksiTujuan`):
  - `snapshot(TujuanPembelajaran $tp, string $alasan, ?User $user, bool $arsip=false): ?TujuanPembelajaranVersi` — hitung `versi = max(versi_tersimpan)+1`, bangun snapshot JSON, hormati dedup hash.
  - `riwayat(int $tpId)` — daftar versi untuk UI/API.
  - `pulihkan(TujuanPembelajaran $tp, int $versi, User $aktor): TujuanPembelajaranVersi` — dipakai `PulihkanVersiTujuanAction`.
- Pindahkan konstanta `bidangMateri` dari `SimpanTujuanAction` ke `TujuanPembelajaran::BIDANG_MATERI` (dipakai bersama snapshot-diff dan logika revert) — atau biarkan duplikat bila terasa mengganggu; putuskan kecil ini saat implementasi.

### 5C — Wiring pemicu

- `SimpanTujuanAction`: sebelum `$tp->update($kolom)` pada cabang TP approved + `$berubahMateri`, panggil `snapshot($tp->fresh(), 'perubahan_materi', user, arsip: true)` — **dalam transaksi yang sama**.
- `TujuanApprovalController::approve`: setelah update status, `snapshot(..., 'approve', $request->user())`.
- `reject`: tidak snapshot (konten tidak berubah; status reject sendiri tercatat audit).
- Pastikan `TujuanAiController`/`TujuanAtpController` (hanya alokasi) **tidak** memicu snapshot — verifikasi lewat uji bahwa update `urutan/jp/atp_semester_id` tidak menambah baris versi.

### 5D — Restore + UI minimal

- `PulihkanVersiTujuanAction` + route `POST guru/tujuan/{id}/versi/{versi}/pulihkan` + `GET guru/tujuan/{id}/versi` (daftar).
- `TujuanPolicy::pulihkanVersi` — pemilik TP (`milikGuru`) atau `menyetujui`.
- Partial blade: section "Riwayat Versi" di modal TP — tabel versi (no, alasan, waktu, oleh) + tombol pulihkan + konfirmasi.

### 5E — Verifikasi

- **V1 Skema:** tabel ada, unique key benar, FK `user_id` benar, tidak ada FK ke `tujuan_pembelajaran` (tahan hapus).
- **V2 Backfill:** jumlah baris versi = jumlah TP `approved` di DB dev (target ~932); `versi=1`; snapshot berisi `status='approved'` saat migrasi.
- **V3 DoD PDF:** uji feature — buat TP → approve → catat HTML `export_pdf` (atau field kunci) → edit materi → assert versi baru ada (`perubahan_materi`) → pulihkan versi 1 → assert field identik dengan state approve → render `export_pdf` identik (assert via view data/HTML snapshot, bukan binary PDF).
- **V4 Regresi:** full pest suite; uji khusus bahwa alokasi ATP massal tidak membuat versi; approve→edit→approve menghasilkan tepat 2–3 baris versi dengan dedup benar.
- **V5 Idempotensi migrasi:** `migrate` ulang tidak menggandakan backfill (guard `whereNotExists`).
- **V6 Rollback:** `migrate:rollback` di sqlite throwaway — tabel hilang, data TP utuh, perilaku kembali seperti pra-fase-5 (kolom `versi`/`arsip` tetap ada, tidak berbahaya).

---

## 4. Rollback

Fase 5 aditif: `migrate:rollback --step=N` menghapus tabel versi + (opsional) mengembalikan `tp.versi`. Tidak ada data TP yang diubah oleh migrasi. Perubahan kode di-revert via git. **Risiko rendah** — tidak ada jendela maintenance wajib seperti fase 4, tapi tetap deploy bareng migrasi.

---

## 5. Keputusan yang Dibutuhkan

| # | Pertanyaan | Opsi | Rekomendasi |
|---|---|---|---|
| 5.1 | Pemicu snapshot | (a) approve + perubahan materi approved; (b) setiap save; (c) hanya approve | **(a)** — sesuai bunyi §8 ("snapshot saat approve; pengarsipan otomatis saat materi berubah") dan DoD; (b) membanjiri tabel untuk edit typo |
| 5.2 | Dedup snapshot identik | (a) kolom `hash` char(64); (b) bandingkan JSON; (c) tanpa dedup | **(a)** — murah, index-friendly, menghindari versi kembar approve→edit→approve |
| 5.3 | Semantik `versi` | (a) counter per TP, +1 tiap snapshot; (b) versi = nomor approve saja | **(a)** — restore butuh nomor stabil; `arsip` di TP tetap bayangan `is_active` (bukan penanda versi) |
| 5.4 | Enum `TujuanStatus` + `review`/`arsip` | (a) ikut fase 5; (b) tunda | **(b)** — menambah nilai status mengubah `scopeSiapPakai`, UI badge, dan semua gate; layak fase tersendiri |
| 5.5 | Default `status='approved'` (F7) | (a) ubah ke `draft`; (b) pertahankan | **(b) untuk fase 5** — mengubah default memindahkan 16 draft existing? tidak, hanya tulisan baru, tapi membebani antrean review admin; keputusan kebijakan (§9.1 analisis) sebaiknya diambil eksplisit terpisah |
| 5.6 | Peran penelaah | (a) tambah role; (b) tunda | **(b)** — butuh keputusan kebijakan sekolah (§9.3); reviewer tetap admin/panitia |
| 5.7 | Siapa boleh restore | (a) pemilik TP saja; (b) pemilik + admin/panitia | **(b)** — selaras `approve` yang juga reviewer-facing; guru tetap bisa pulihkan TP-nya sendiri |

---

## 6. Yang Tidak Termasuk Fase 5

- Fase 6 (`indikator_soal` opsional) — keputusan terpisah.
- Pembersihan kolom sisa TP di `capaian_pemb_learning` (4D.2) — audit terpisah.
- Perubahan gate `is_active`/`arsip`/`status` menjadi enum — lihat 5.4–5.6.
- Snapshot untuk master CP — versi master adalah concern `capaian_fase`/`versi` master (fase 2 analisis), belum dijadwalkan.

---

## 7. Hasil Eksekusi (6 Des 2026)

### 7.1 Yang dikerjakan

- **Migrasi:** `2026_12_11_000001` membuat `tujuan_pembelajaran_versi` (tanpa FK ke TP — tahan hapus; `hash` char(64) untuk dedup; `arsip` bool penanda versi arsip); `2026_12_11_000002` backfill versi 1 `alasan='migrasi'` untuk semua TP `approved`, idempoten (guard per-baris), `tp.versi` = jumlah snapshot.
- **Model:** `TujuanPembelajaranVersi` (`snapshot`→array, relasi `tujuan()`/`user()`), `hashSnapshot()` kanonik (ksort + json).
- **Service:** `TujuanVersiService` — `snapshot()` (dedup hash **hanya untuk baris non-arsip**: baris `arsip` adalah penanda event dan selalu tercatat), `pulihkan()` (snapshot pra-restore `alasan='pra_pulihkan'` dalam transaksi yang sama, restore → `draft` + `disetujui_*` null), `riwayat()`.
- **Pemicu:** `SimpanTujuanAction` — snapshot `perubahan_materi` (`arsip=true`) pra-update bila `bidangMateri` berubah pada TP approved; `TujuanApprovalController::approve` — snapshot `approve` pasca-update. Dedup mencegah versi kembar.
- **Restore:** `PulihkanVersiTujuanAction` + `TujuanVersiController` (`GET {id}/versi`, `POST {id}/versi/{versi}/pulihkan`) + `tpUntukVersi` (guru terpilih + `TujuanPolicy::milik` + relasi `teacher_id`).
- **UI:** section "Riwayat Versi" (collapsible) di `modal-manual` — tampil hanya mode edit, diisi `muatRiwayatVersi()`; tombol Pulihkan dengan konfirmasi SweetAlert lalu reload.

### 7.2 Deviasi dari rencana

- **Dedup tidak berlaku untuk snapshot `arsip`:** rencana mengira hash konten approved pra-update selalu beda dari snapshot approve; kenyataannya identik → tanpa pengecualian ini event arsip tidak pernah tercatat. Baris `arsip` selalu di-insert.
- **`versi` tidak ikut view union:** kolom TP-only, jadi assertion uji dan pembaca `CapaianPembelajaran` tidak melihatnya — konsisten dengan kolom spekulatif lain; `tp.versi` tetap ditulis benar.
- **`pulihkan` memakai `forceFill`:** snapshot memuat kolom di luar `KOLOM_TP` fillable (`prasyarat_tp_id`, `materi_esensial`, `sumber_regulasi`, `arsip`, `versi`).

### 7.3 Hasil verifikasi

| Cek | Hasil |
|---|---|
| V1 Skema | ✅ tabel + unique `(tujuan_pembelajaran_id, versi)` + index hash; tanpa FK ke TP; FK `user_id` `nullOnDelete` |
| V2 Backfill dev | ✅ **952 baris** = tepat jumlah TP `approved`; `alasan='migrasi'`; `tp.versi=1` |
| V3 DoD | ✅ uji `pulihkan versi approved mereproduksi konten semula` — 15 kolom konten identik, status `draft` (by design), `pra_pulihkan` tercatat |
| V4 Regresi | ✅ **full pest 1.396 lulus / 0 gagal** (8.769 assertions), termasuk 9 uji `TujuanVersiTest` baru |
| V5 Idempotensi | ✅ guard `whereNotExists` per baris di backfill; dedup hash di service |
| V6 Rollback | ✅ `migrate:rollback --step=2` di SQLite throwaway: tabel versi hilang, `tujuan_pembelajaran` utuh |

### 7.4 Catatan operasional

- Backfill dev butuh **±4 menit** (952 baris × query count per chunk) — di produksi dengan data lebih besar bisa lebih lama; tetap dalam jendela maintenance biasa, bukan yang darurat.
- Bug yang tertangkap uji: destructuring `[$tp]` keliru mengambil `$guru` di `TujuanVersiController::index`; scanner `TujuanPemindaiModelTest` menandai 2 query tanpa `->tp()` — keduanya diperbaiki.
- Keputusan §5 yang ditunda tetap terbuka: enum `TujuanStatus` (`review`/`arsip`), default `status='approved'` (F7), peran penelaah — ketiganya butuh keputusan kebijakan, bukan teknis.
