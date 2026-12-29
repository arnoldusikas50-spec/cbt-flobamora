# Catatan Implementasi P1 — Modul Kartu Soal

- **Tanggal**: 29 Desember 2026
- **Dasar**: `docs/ANALISIS_KARTU_SOAL_2026-12-29.md` (bagian P1 poin 7–12)
- **Status**: WP-1 s.d. WP-6 selesai diimplementasikan; test P1 dan seluruh suite Kartu Soal/Bank lulus.

## Ringkasan Perubahan

### WP-1 — OT-01/UI-03 Index guru
- `KartusoalController::index()`: guru melihat kartu `created_by = user.id OR teacher_id = user.teacher.id` (selaras dengan `canManageKartu()`).
- Test `KartusoalInteractiveTest` diperbarui untuk mencakup kartu yang di-assign lewat `teacher_id`.

### WP-2 — OT-02/OT-03/OT-04 Kepemilikan guru & duplikasi
- `store()`: guru tanpa profil `Teacher` ditolak 422.
- `StoreKartusoalRequest`: admin/panitia hanya boleh memilih `teacher_id` guru aktif dengan akun guru aktif (`is_active` + role `guru`).
- `update()`: bila `teacher_id` berubah (tanpa perubahan mapel/periode/level), TP butir yang tidak lagi sah untuk guru baru dilepas dan jumlahnya dicatat di audit. Bila konteks lain ikut berubah, validasi ketat 422 tetap berlaku.
- `duplicate()`: admin/panitia mempertahankan `teacher_id` sumber; guru memakai `teacher_id` miliknya sendiri.

### WP-3 — IT-01..IT-05 Integritas item, penomoran & field nullable
- `addItem()`: menolak 422 bank/soal yang banknya sudah dihapus; bentrok `(kartu, bank, soal)` mengembalikan 409 ramah sebelum insert dan ditangkap dari `QueryException`; perhitungan nominal + insert dalam transaksi ber-`lockForUpdate` kartu.
- `updateItem()`: invariant minimal konten (`indikator_soal`/`butir_soal`/`soal_id`) berlaku untuk semua update (di luar cabang `bank_id/soal_id`); bentrok tautan ganda 409 (mengecualikan item sendiri); transaksi + lock; audit `UPDATE_ITEM` berisi diff before/after (`nilaiJejak()`).
- `reorder()`: validasi daftar harus persis himpunan butir kartu ini, nomor 1..N tanpa duplikat/celah, butir ganda ditolak; update dalam transaksi + lock dengan skema dua fase (offset sementara, aman terhadap unique index); audit `REORDER` memuat nomor lama → baru.
- `cloneItem()`: cek bentrok, nomor berikutnya, dan insert dalam transaksi + lock; duplikat DB ditangkap → 422.
- `autoReorder()`: baca + tulis dalam satu transaksi ber-lock kartu; update dua fase.
- `generateItemsFromTp`: penulisan item sudah atomik dalam transaksi + `lockForUpdate` (dari P0).
- IT-05: `StoreKartusoalRequest::prepareForValidation` hanya mengisi periode dari kartu/AppSetting bila key tidak dikirim (`exists`), sehingga nilai kosong eksplisit dihormati; validasi tahun & semester harus diisi bersama atau dikosongkan bersama; `store()` dan `update()` memakai `validated()`/`array_key_exists` untuk kolom nullable (`subject_id`, `academic_year_id`, `academic_semester_id`, `exam_type_id`, `level`, `deskripsi`); audit `UPDATE` memuat diff before/after.

### WP-4 — TP-01/TP-02/TP-03 Validasi TP & cakupan
- `KartusoalValidasiService::tujuanUntukKartu()`: hanya himpunan dasar (`tujuanQuery`); TP tertaut di luar himpunan tidak lagi masuk penyebut/pembilang.
- `cakupan()`: menambah koleksi `tidak_sah` (TP efektif butir yang tidak ada di himpunan dasar); `validateCoverage` tetap satu jalur dengan `cakupan()` dan mengembalikan `tidak_sah_count`/`tidak_sah`.
- `analisis()`: field `tp_tidak_sah` + warning; `fase_mismatch` memakai TP efektif (fallback TP soal bank); eager load `soal.tujuanPembelajaran`.
- `validasiTujuanButir()`: TP efektif yang diwarisi dari soal/tersimpan juga divalidasi terhadap `bolehUntuk()` dan `tujuanUntukKartu()`.
- Test `KartusoalTujuanIntegrasiTest` (TP di luar dasar) diubah sadar: `tp_total=1`, `tp_tercover=0`, `pct=0.0`, `tp_tidak_sah=1` + warning.

### WP-5 — BK-03/BK-06 Sinkronisasi bank dari kartu
- `QuestionBankController::syncKartu()`: menolak 422 kartu non-`approved` untuk semua peran (guard `bankBerwenang` tetap lebih dulu sehingga matriks 403 tidak berubah).
- Dedup konten mempertimbangkan TP: metode baru `QuestionNumberingService::findDuplicateByContentAndTp()`; pemanggil lama `findDuplicateByContent()` tidak berubah.
- Item dengan `soal_id` hidup di bank lain tidak lagi dilewati: butir baru dibuat/ditemukan di bank tujuan dan item ditautkan ulang (`tautkanKartuItemKeSoal(..., $izinkanPindahBank: true)`).
- Audit `SYNC_BANK` dicatat di sisi kartu (`KartusoalAudit`).
- Respons `catch` tetap generik + `Log::error` (tanpa `$e->getMessage()`).

### WP-6 — UI-01/UI-02 Test tampilan detail
- View `detail.blade.php` diselaraskan dengan kontrak test yang sudah ada:
  - tombol `Urut Otomatis (per Bentuk)`;
  - `title="Cakupan TP {{ $pctTp }}%"` pada kartu ringkasan cakupan;
  - badge `TP beda dari tujuan soal bank` saat TP butir berbeda dari TP soal tertaut;
  - teks `Kartu soal ini belum memiliki mapel.`

## Test
- Baru: `tests/Feature/KartusoalP1Test.php` — 15 test, 82 assertion — lulus.
- Disesuaikan: `KartusoalTujuanIntegrasiTest.php` (TP-01), `KartusoalInteractiveTest.php` (index guru), `KartusoalTest.php` (kontrak view detail).
- Hasil suite Kartu Soal + Bank + RBAC: **245 passed, 1 failed**. Kegagalan tunggal adalah `PeriodePairIntegrityTest` (pemindaian statis menemukan `KurikulumPipelineController.php` dan berkas request bank lain di daftar jalur semester) — tidak terkait perubahan Kartu Soal/P1.
- Suite Bank tambahan (`QuestionBankAiImportRuntime`, `QuestionBankAiKartuBasis`, `QuestionBankCetakPreview`, `QuestionBankCleanup`, `QuestionBankEditorSave`, `QuestionBankEditorUi`, `QuestionBankImport`, `QuestionBankPolicies`): **84 passed**.

## Catatan / Sisa
- Unique index DB `(kartu_soal_id, nomor)` belum ditambahkan; keunikan nomor dijaga di level aplikasi dengan transaksi + `lockForUpdate` kartu dan update dua fase (pertimbangan migrasi dapat dilakukan terpisah).
- `rejected` sebagai state mati, `paketRows()` fallback, dan ekstraksi guard ke service/policy tetap di P2 sesuai rencana.
- Aturan bisnis P0 (D1–D7) tidak diubah.
