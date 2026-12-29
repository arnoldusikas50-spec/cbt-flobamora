# Catatan Implementasi P0 — Modul Kartu Soal

- **Tanggal**: 29 Desember 2026
- **Dasar**: `docs/RENCANA_PERBAIKAN_P0_KARTU_SOAL.md` dan `docs/ANALISIS_KARTU_SOAL_2026-12-29.md`
- **Status**: WP-1 s.d. WP-4 selesai diimplementasikan; seluruh test P0 lulus.

## Ringkasan Perubahan

### WP-1 — State machine & otorisasi workflow
- Baru: `app/Services/KartusoalWorkflowService.php` (`MUTABLE_STATUSES`, `dapatDiubah`, `peninjau`, `penyusun`, `dapatApprove`, `dapatRevisi`).
- `KartusoalController`:
  - Helper `tolakBilaTerkunci()` dipakai di `update`, `destroy`, `bulkDestroy`, `addItem`, `updateItem`, `removeItem`, `bulkRemoveItems`, `reorder`, `autoReorder`, `cloneItem`, `generateItemsFromTp`, `generateIndikatorFromTp`. Mutasi hanya untuk status `draft|revision`; pengecualian admin pada `update` dihapus.
  - `approve`: wajib peninjau, menolak penyusun/guru pengampu (SoD), menolak kartu 0 item, mengosongkan `submitted_at`, mengisi `approval_note`.
  - `submitForApproval`: mengosongkan `approved_at` & `approval_note` lama.
  - `cancelApproval`: membersihkan `approval_note`.
  - `returnForRevision`: wajib peninjau, wajib `catatan`, mengisi `approval_note`, mengosongkan `submitted_at`/`approved_at`.
  - `workflowCheck`: `can_submit` memakai gerbang cakupan TP, `can_approve`/`can_revise` memakai service, `can_edit` memakai `dapatDiubah`.
- `resources/views/cbt/kartusoal/detail.blade.php`: tombol Setujui/Revisi memakai flag service; tombol Buat Bank Soal hanya saat `approved`.

### WP-2 — Bobot nilai bank hasil kartu
- `app/Models/Kartusoal.php::quotaConfigFromCounts()`: `bobot_*` selalu `0` (agar `AgregasiNilaiService` memakai fallback bobot per butir `questions.weight`).

### WP-3 — Generate bank, validasi input, kebocoran error, AI
- `generateBank`: wajib status `approved` untuk semua peran; validasi `bank_kode` (string max 50, `[A-Za-z0-9._-]`), `bank_nama` (max 150), `subtes_code` (max 50); default kode `BANK-YmdHis-XXXX`; duplicate constraint → 409; `catch` mengembalikan pesan generik + `Log::error`.
- `generateItemsFromTp`: target per-TP > 60 ditolak 422 (tidak dipotong diam-diam); melacak `source=ai|template`, template tidak diklaim "via AI"; kode TP AI tak dikenal tidak di-round-robin; penulisan item dalam `DB::transaction` + `lockForUpdate`; audit `GENERATE_ITEMS_TEMPLATE` untuk fallback.
- Error leak dihapus di `generateIndikatorFromTp`, `suggestImprovement`, `QuestionBankController::syncKartu`.
- `routes/cbt.php`: throttle `generate-items-from-tp`, `generate-indikator-from-tp`, `suggest-improvement` (10/menit) dan `validate-coverage` (20/menit); `validate-coverage` diubah GET → POST (view & test disesuaikan).

### WP-4 — Force delete & bank terkunci
- `destroy`: mode `force` menolak (422) bila bank terkait dipakai jadwal ujian aktif (`QuestionBankPolicy::terkunci`), pemutusan relasi + audit + delete dalam transaksi.
- `bulkDestroy`: status non-mutable & bank terkunci (mode force) masuk `skipped_locked`/`skipped_forbidden`; tiap kartu dalam transaksi; respons `success/status=false` + 422 bila 0 kartu terhapus.

## Test
- Baru: `tests/Feature/KartusoalP0Test.php` (9 test, 57 assertion) — lulus.
- Disesuaikan: `KartusoalTest.php` (reviewer kedua + catatan revisi), `KartusoalTujuanIntegrasiTest.php` (`can_approve` + POST validate-coverage), `KartusoalBankRelasiTest.php` (bobot 0), `QuestionBankUiUxTest.php` (`bobot_pg` 0).
- Hasil gabungan Kartu Soal + Bank + Staff RBAC: 123 lulus, 4 gagal = baseline UI-01/UI-02 yang sudah ada sebelum P0 (3 test tampilan detail TP + 1 test kontrol detail).
- `QuestionBankGenerateFromKartuTest`, `QuestionBankSyncKartuTest`, `QuestionBankUiUxTest`, `QuestionBankHardeningTest`: 39 lulus.

## Catatan / Sisa
- Keputusan D1–D7 diterapkan sesuai rekomendasi default.
- UI-01/UI-02 (regresi tampilan detail) tetap menjadi baseline P2.
- Bank lama yang terlanjur dibuat dengan `bobot_* = 100` tidak dikoreksi otomatis (forward-only).
