# Analisis Ulang Modul Bank Soal (Desember 2026)

Dokumen ini adalah analisis ulang modul bank soal terhadap kode yang berjalan
saat ini (commit `0ff75f3`), bukan terhadap dokumen CI4 lama. Semua angka dan
temuan berasal dari pembacaan kode dan hasil uji di mesin lokal.

## 1. Ringkasan Eksekutif

Modul bank soal sudah matang dan terpisah dari controller raksasa lama: empat
controller, satu trait penjaga, satu policy, layanan nomor/aset/duplikasi, dan
modul JS editor terpisah. Seluruh 147 test khusus `QuestionBank*` lulus.

Masih ada masalah nyata:

1. **Konflik aturan penomoran** (tinggi). Migrasi `2026_12_28_000001` membuat
   nomor aktif unik per bank, tetapi editor, sinkronisasi kartu, dan test
   masih mengasumsikan nomor boleh sama antar jenis soal atau antara induk
   dan anak item set. Akibatnya 7 test di luar direktori `QuestionBank*` gagal.
2. **Batas laju bisa dilewati** lewat alias warisan `/cbtbanksoal/*`.
3. **Controller AI (2.296 baris) dan Bank (1.871 baris)** masih sangat besar;
   sebagian JS editor masih tertinggal di Blade dan logika Alpine (~2.100
   baris) belum dimodularkan.
4. **Endpoint warisan tanpa pemakai** sudah ditutup (`soal_by_number`,
   `get_detail`, `check_duplicate`, `validate_bloom`). `detail_json` tetap ada
   karena dipakai ekspor Word (`cbt-word-export.js`).

## 2. Peta Modul

| Bagian | File | Baris | Tugas |
|---|---|---:|---|
| Controller bank | `QuestionBankController.php` | 1.871 | CRUD bank, editor view, sinkron kartu, urutan, tampilkan, salin, hapus massal, backup/restore, cetak |
| Controller butir | `QuestionBankQuestionController.php` | 993 | Simpan AJAX, tambah/hapus butir, duplikat, Bloom, unggah gambar/audio, bersihkan berkas |
| Controller AI | `QuestionBankAiController.php` | 2.296 | Generate AI, simpan hasil AI, soal mirip, generate dari kartu, parafrase, pengecoh, validasi butir |
| Controller impor | `QuestionBankImportController.php` | 475 | Impor Word (.docx), ekstrak gambar, kunci menjodohkan |
| Penjaga bersama | `Concerns/MenjagaBankSoal.php` | 360 | Kepemilikan, kunci jadwal, deadline, kuota kartu, TP sah, tautan item kartu |
| Policy | `Policies/QuestionBankPolicy.php` | 64 | Kepemilikan bank (admin/panitia bebas, guru hanya miliknya) |
| Model | `QuestionBank.php`, `Question.php` | 650 | Kuota, kelompok tampil, kelengkapan status, bentuk butir |
| Request | `Requests/QuestionBank/*` | 571 | Validasi store/update bank, butir, impor |
| Layanan | `QuestionNumberingService`, `QuestionAssetService`, `DuplicateDetectorService`, `BloomValidatorService`, `AiKeyResolver`, `KunciMenjodohkan`, `KunciBenarSalah` | - | Nomor, aset unggahan, duplikasi, Bloom, kunci AI, normalisasi kunci |
| Aksi | `Actions/QuestionBank/BersihkanBerkasSoalAction.php` | 93 | Hapus berkas yatim terverifikasi |
| JS editor | `resources/js/cbt/banksoal/*.js` | 1.200 | `editor.js`, `state.js`, `tinymce-editor.js`, `ai.js`, `config.js` |
| View utama | `resources/views/cbt/banksoal/*.blade.php` | ~5.900 | tambah, detail, editor, impor, pembersihan |
| View cetak | `resources/views/cbt/banksoal/cetak/*` | ~960 | naskah, kisi-kisi, kartu soal, pratinjau, kop, gaya |
| Rute | `routes/cbt.php` | 44 rute | Grup `/cbt/question-banks` |
| Alias | `routes/web.php` | 6 rute | Alias warisan `/cbtbanksoal/*` |
| Test | `tests/Feature/QuestionBank*.php` + unit label | 13 file | 147 test, 754 assertion |

## 3. Alur dan Aturan yang Sudah Ditegakkan

- **Akses**: semua rute memakai `auth` + `cbt.role:admin,guru,panitia`; guru
  dibatasi pada bank miliknya lewat `bankBerwenang()`; daftar bank memakai
  `dapatDilihat`. Pembersihan berkas khusus admin/panitia.
- **Gerbang tulis**: kunci jadwal aktif (`isBankLockedBySchedule`), deadline
  pengisian guru (`tolakLewatiDeadline`), kuota rencana kartu
  (`quotaViolation`), kecocokan TP dengan mapel/periode/pemilik/level bank
  (`tujuanValidForBank`), dan deduplikasi konten punya satu jalur bersama.
- **Penomoran**: `QuestionNumberingService` menjadi satu sumber nomor bebas dan
  pencarian duplikat; dipakai editor, impor, sinkron, generate kartu, dan AI.
- **Simpan butir**: validasi di klien (`validasiSebelumSimpan`) disalin dari
  server; peringatan duplikasi memakai konfirmasi ulang; audit
  `QuestionAudit` dicatat hanya di `saveSoalAjax`.
- **Sinkron kartu**: idempoten lewat `soal_id` dan isi, memulihkan baris
  soft-deleted pada slot yang sama, melepas TP yang tidak sah.
- **Tampilkan butir**: jumlah terpilih harus tepat sesuai target, hanya butir
  sejenis, dan bank tidak boleh menjadi nol butir tampil.
- **Aset**: unggahan gambar divalidasi dari isi berkas (bukan nama), SVG
  ditolak, gambar dikompres sampai 1600 px; unduhan gambar eksternal memakai
  pemeriksaan host publik dan redirect manual (anti-SSRF).
- **Backup/restore**: restore memvalidasi seluruh kolom yang dibaca, memeriksa
  kuota kartu, menolak nomor ganda, dan memetakan ulang `parent_id`.
- **AI**: kunci pribadi guru lalu kunci sistem (`AiKeyResolver`); tanpa kunci
  atau saat gagal, generator template dipakai dan alasannya dikembalikan ke
  editor; setiap panggilan dicatat di `AiGenerationLog`; hasil AI melewati
  cek kualitas, kuota, TP, dan sidik jari duplikat sebelum disimpan.
- **Editor JS**: TinyMCE 15 editor (soal, stimulus, opsi, rubrik, pasangan),
  unggah gambar lewat endpoint yang sama, gambar tempelan eksternal diunduh
  ulang, tombol Math KaTeX, peringatan perubahan belum tersimpan.

## 4. Temuan

### Tinggi

**T1. Aturan nomor unik per bank bertentangan dengan kode dan test lain.**
*(Sudah diperbaiki: migrasi merapikan nomor ganda lebih dulu, sinkron dan impor
memakai nomor aktif unik lintas jenis, test item set, sinkron, impor, dan nomor
diselaraskan. Empat kegagalan lain di `KartusoalBankRelasiTest` bukan soal
nomor: perilaku blueprint dan teks tampilan.)*
Migrasi `2026_12_28_000001_add_unique_active_number_to_questions_table`
menambah indeks unik aktif `(question_bank_id, number)` (MariaDB: kolom virtual
`active_number`; SQLite/PostgreSQL: indeks parsial `deleted_at IS NULL`).

- Test yang gagal saat ini:
  - `QuestionItemSetTest` (1): induk dan anak item set memakai nomor sama.
  - `KartusoalBankRelasiTest` (6): dua di antaranya karena nomor bentrok
    (menjodohkan, benar/salah), satu karena perilaku generate, tiga karena
    teks/markup halaman berubah.
- Kode yang masih mengasumsikan nomor boleh sama lintas jenis:
  - Kunci sinkron `(nomor, bucket jenis)` di `syncKartu` dan `checkSyncStatus`.
  - Slot editor `{jenis}_{nomor}` dan `getSoalByNumber`.
  - Komentar di `syncKartu` menyatakan "PG #1 dan Esai #1 boleh hidup
    berdampingan".
- Impor memakai nomor kiriman lalu `allocateAvailableNumber` (bisa bergeser)
  padahal penanda slot masih memakai nomor asli kiriman.
- **Risiko migrasi**: tidak ada pembersihan nomor ganda aktif sebelum indeks
  dibuat. Di basis data produksi yang sudah berisi nomor ganda, migrasi akan
  gagal di tengah jalan.

Keputusan yang perlu diambil: (a) satu nomor global per bank, lalu perbaiki
test dan kunci slot; atau (b) unik per `(bank, nomor, kelompok jenis)` dengan
kolom turunan baru. Item set (anak bernomor sendiri) juga harus ikut diputuskan.

### Sedang

**T2. Throttle bisa dilewati lewat alias `/cbtbanksoal/*`.**
*(Sudah diperbaiki: alias `generate_ai`, `save_ai_generated`, dan
`generate_similar_ai` di `routes/web.php` kini memakai `throttle:15,1` /
`30,1`, sama dengan rute kanonik. Diuji di `QuestionBankHardeningTest`.)*
`routes/web.php` (baris 98-105) menunjuk ke `generateAi`, `saveAiGenerated`,
`generateSimilarAi`, `syncKartu`, `checkSyncStatus`. Rute kanonik AI memakai
`throttle:15,1` / `30,1`.

**T3. Ukuran controller dan sisa logika di Blade.** *(Sudah diperbaiki:
prompt/normalisasi/fallback AI pindah ke `App\Services\BankSoal`; JS inline
`detail`, `add`, `import`, `cleanup`, dan toolbar cetak pindah ke modul Vite;
komponen Alpine editor pindah ke `resources/js/cbt/banksoal/editor-component.js`
(factory `buatKomponenEditorSoal`) dan state awal dikirim Blade lewat `@js`;
unggah gambar hotspot pindah ke `resources/js/cbt/banksoal/hotspot.js`.)*
- `QuestionBankAiController` 2.296 baris, `QuestionBankController` 1.871 baris.
  Sebagian besar method privat (prompt, normalisasi, fallback) bisa menjadi
  layanan tersendiri.
- Komponen Alpine di `soal.blade.php` sekitar 2.100 baris (editor, pencocokan,
  hotspot, AI modal state) dan satu `fetch` unggah gambar hotspot masih inline.
- JS inline masih ada di `detail.blade.php` (~350 baris), `add.blade.php`
  (~200), `import.blade.php` (parser .docx), `cleanup.blade.php`, dan toolbar
  cetak. Editor butir sudah modular; halaman lain belum.

**T4. Endpoint warisan tanpa pemakai di sisi tampilan.**
`GET /{id}/soal-by-number`, `POST /get-detail`, `POST /check-duplicate`, dan
`GET /{id}/validate-bloom` sudah dihapus beserta method controller, alias
`/cbtbanksoal/get_detail`, dan entri test-nya. `GET /{id}/detail-json` tetap
dipertahankan karena dipakai ekspor Word (`public/assets/app/js/cbt-word-export.js`).

### Rendah

**T5. Jejak audit tidak konsisten.** *(Sudah diperbaiki: satu helper
`catatAuditButir()` di trait `MenjagaBankSoal` dipakai `saveSoalAjax`, tambah
butir API, simpan hasil AI, generate dari kartu, parafrase, impor, sinkron
kartu, dan restore.)* Hanya `saveSoalAjax` menulis `QuestionAudit`.

**T6. Duplikasi aturan kecil.** *(Sudah diperbaiki: `isBankLockedBySchedule()`
mendelegasikan ke `QuestionBankPolicy::terkunci()`; gerbang 403 disatukan di
`pastikanBolehAkses()`; komentar kosong di akhir trait dan docblock ganda
`generateAi` dihapus.)* Catatan: `canAccessBank` (cek boolean) dan
`bankBerwenang` (cari bank + 403) tetap terpisah karena dipakai untuk dua
kebutuhan berbeda; keduanya kini lewat gerbang yang sama.

**T7. Filter kalibrasi di daftar bank.** *(Sudah diperbaiki: migrasi
`2026_12_29_000001_add_calibration_indexes_to_questions_table` menambah indeks
komposit `(question_bank_id, bloom_level)`, `(question_bank_id,
tujuan_pembelajaran_id)`, `(question_bank_id, facility_index)`, dan
`(question_bank_id, discrimination_index)`.)* Filter `min_facility`,
`max_facility`, `min_discrimination`, `calibrated`, `bloom_level`, `tujuan_id`
memakai `whereHas` berulang pada `questions`; sebelumnya belum ada indeks yang
jelas untuk kolom-kolom itu di `questions`.

## 5. Verifikasi yang Dijalankan

```
php artisan test tests/Feature/QuestionBank*.php tests/Unit/QuestionBankLabelTest.php
  -> 147 passed (754 assertions)

php artisan test ... QuestionItemSetTest, QuestionTampilkanTest, QuestionAssetUploadTest,
  KartusoalBankRelasiTest, BankSoalDeadlineTest, BankLabelConsistencyTest
  -> 211 passed, 7 failed (1 QuestionItemSetTest, 6 KartusoalBankRelasiTest)
```

Catatan lingkungan (bukan cacat kode):

- `.env` menunjuk MariaDB `192.168.1.100` yang tidak terjangkau dari mesin
  ini; verifikasi runtime memakai basis data SQLite lokal.
- `public/storage` harus dibuat dengan `php artisan storage:link` agar gambar
  unggahan bisa dibuka (sudah dibuat di mesin ini, tidak masuk git).
- Tidak ada kunci Gemini di `.env`; modal AI berjalan dengan generator
  template dan menampilkan alasannya.

## 6. Rekomendasi Berurutan

1. Putuskan aturan nomor (T1), lalu selaraskan migrasi, test item set,
   `KartusoalBankRelasiTest`, kunci slot sinkron, dan impor. Tambahkan
   pembersihan nomor ganda sebelum indeks unik dibuat.
2. Tambahkan `throttle` pada alias `/cbtbanksoal/*` atau hapus alias yang tidak
   dipakai (T2).
3. Hapus atau tutup endpoint warisan yang tidak dipanggil UI (T4).
4. Pecah layanan AI (prompt, normalisasi, fallback) dari controller (T3).
5. Pindahkan JS halaman detail/tambah/impor/pembersihan ke modul Vite seperti
   editor butir, lalu ringkas komponen Alpine di `soal.blade.php` (T3).
6. Samakan cakupan audit butir di semua jalur tulis dan bersihkan duplikasi
   kecil (T5, T6).
7. Uji migrasi pada salinan basis data produksi sebelum deploy (T1).
