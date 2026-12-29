# Catatan Implementasi P2 — Modul Kartu Soal

- **Tanggal**: 29 Desember 2026
- **Dasar**: `docs/ANALISIS_KARTU_SOAL_2026-12-29.md` (bagian P2 poin 13–16)
- **Status**: P2 selesai diimplementasikan; test P2, matriks workflow, dan seluruh suite Kartu Soal/Bank lulus.
- **Aturan P0 (D1–D7) tidak diubah.**

## Ringkasan Perubahan

### WP-1 — Poin 13: Status `rejected` diaktifkan penuh
- `KartusoalWorkflowService`:
  - `MUTABLE_STATUSES = ['draft', 'revision', 'rejected']` — kartu `rejected` dapat diperbaiki, dihapus, dan diajukan ulang.
  - `CANCELLABLE_STATUSES = ['submitted', 'approved']`.
  - Metode baru: `dapatMengelola()`, `dapatUbah()`, `dapatDiajukan()`, `dapatTolak()`, `dapatBatalkanPersetujuan()`.
  - Aturan `dapatTolak()`: hanya peninjau (`admin`/`panitia`), status `submitted`, dan bukan penyusun/pengampu kartu (pemisahan tugas sama dengan `approve`).
- `KartusoalController::reject()`:
  - Guard berurutan: peninjau (403) → hak kelola (403) → status `submitted` (422) → bukan penyusun (403) → `catatan` wajib diisi (422).
  - Transisi ke `rejected`, `submitted_at`/`approved_at` dikosongkan, `approval_note` menyimpan catatan penolakan, audit `REJECT` dengan catatan.
- Rute baru `POST /kartu-soal/{id}/reject` (`cbt.kartu_soal.reject`).
- `workflowCheck` mengembalikan `can_reject`; `can_submit` diperbaiki memakai `dapatDiajukan()` (sebelumnya tidak memeriksa hak kelola secara eksplisit).
- UI:
  - `detail.blade.php`: badge `Ditolak`, tombol `Tolak` untuk peninjau yang bukan penyusun, panel `Catatan penolakan:`, tombol `Batalkan Pengajuan`/`Batal Setujui` memakai `dapatBatalkanPersetujuan()`, `$isEditable` memakai `dapatUbah()`.
  - `index.blade.php`: catatan penolakan tampil pada kartu `rejected` dengan warna rose; filter status `Ditolak` sudah tersedia.
  - `form.blade.php`: peta status `rejected` → `Ditolak`.
  - JS `tolakKartu()` meminta catatan wajib dan memanggil rute `reject`.
- Transisi keluar dari `rejected`: penyusun/pengelola dapat mengubah master/butir lalu `submit` (kembali ke `submitted`, `approval_note` dibersihkan, tercatat audit `SUBMIT`).

### WP-2 — Poin 14: `paketRows()` dan pemetaan cetak bank
- `Kartusoal::paketRows(int $bankId)`:
  1. Cocokkan `(bank_id, soal_id)` eksak untuk bank paket yang dicetak.
  2. Fallback `soal_id` untuk item tanpa bank atau item bank non-paket (data lama/impor); item milik paket lain dalam kartu yang sama tidak dipakai.
  3. Cocokkan nomor hanya untuk item milik bank ini yang belum tertaut `soal_id`.
  4. Fallback nomor terbatas untuk paket salinan: hanya item yang `bank_id`-nya kosong atau bukan bank paket lain milik kartu ini. Metadata paket A tidak bocor ke paket B yang kebetulan bernomor sama.
- `QuestionBankController::siapkanDataCetakBank()`:
  - Peta baru `$kartuByBankSoal`, `$kartuByBankNomorTipe`, `$kartuByBankOrdinal` untuk item milik bank yang dicetak.
  - Fallback `soal_id`/nomor/ordinal dibatasi pada item bank sumber (bukan paket lain milik kartu yang sama).
  - Urutan lookup: `(bank, soal_id)` → `soal_id` sumber → nomor bank → ordinal bank → nomor fallback → ordinal fallback.
- Berlaku untuk cetak naskah/kisi-kisi/kartu soal bank, `printPdfPaket`, dan `downloadPdfPaket`.

### WP-3 — Poin 15: UI-01/UI-02
- Sudah diselesaikan di P1 (tombol `Urut Otomatis (per Bentuk)`, `title="Cakupan TP {{ $pctTp }}%"`, badge `TP beda dari tujuan soal bank`, teks `Kartu soal ini belum memiliki mapel.`).
- P2 melengkapi konsistensi tampilan status `rejected` dan tombol pembatalan persetujuan/pengajuan yang memakai service.

### WP-4 — Poin 16: Ekstraksi guard & test matriks workflow
- `KartusoalController::canManageKartu()` menjadi delegasi ke `KartusoalWorkflowService::dapatMengelola()`.
- Guard inline di `submitForApproval`, `approve`, `cancelApproval`, `returnForRevision`, `reject`, dan `workflowCheck` memakai metode service; urutan status HTTP dipertahankan agar kontrak P0 tetap sama.
- View `detail.blade.php` tidak lagi menduplikasi perhitungan hak kelola/approve/revisi/tolak/batal; seluruhnya dari service.
- Test matriks `tests/Feature/KartusoalWorkflowMatrixTest.php` menguji 5 status (`draft`, `revision`, `rejected`, `submitted`, `approved`) × 6 peran (`admin_penyusun`, `admin_peninjau`, `panitia_peninjau`, `guru_penyusun`, `guru_pengampu`, `guru_lain`) × 7 aksi (`update`, `delete`, `submit`, `approve`, `revise`, `reject`, `cancel_approval`) = 210 kombinasi status HTTP, perubahan status kartu, dan efek hapus.

## Test
- Baru:
  - `tests/Feature/KartusoalP2Test.php` — 4 test (alur reject + UI + resubmit, reject status lain 422, isolasi `paketRows`, isolasi pemetaan cetak bank).
  - `tests/Feature/KartusoalWorkflowMatrixTest.php` — 1 test matriks 210 kombinasi.
- Suite Kartu Soal + Bank + RBAC (16 file, termasuk 2 file P2 baru): **218 passed** (2036 assertions).
- Suite Bank tambahan (`QuestionBankAiImportRuntime`, `QuestionBankAiKartuBasis`, `QuestionBankCetakPreview`, `QuestionBankCleanup`, `QuestionBankEditorSave`, `QuestionBankEditorUi`, `QuestionBankImport`, `QuestionBankPolicies`): **84 passed** (449 assertions).
- `PeriodePairIntegrityTest`: **32 passed, 1 failed** — kegagalan statis yang sama dengan sebelumnya (`KurikulumPipelineController.php` dan daftar request bank lain pada `ppriJalur()`), di luar cakupan Kartu Soal/P2.

## Catatan / Sisa
- Unique index DB `(kartu_soal_id, nomor)` masih belum ditambahkan (dijaga di aplikasi dengan transaksi + `lockForUpdate` + update dua fase).
- Kandidat lanjutan opsional di luar P2: audit cetak/unduh (AU-01/BK-07), restore item terhapus (AU-02), kebijakan panitia (OT-05), serta perapian `PeriodePairIntegrityTest`.
