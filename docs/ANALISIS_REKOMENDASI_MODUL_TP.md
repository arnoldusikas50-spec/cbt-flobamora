# Analisis Mendalam `Rancangan-Modul-CBT-Terpadu.md` & Rekomendasi Bangun Ulang Modul Tujuan Pembelajaran

**Status:** analisis arsitektur, bukan rencana implementasi yang sudah disetujui
**Cakupan kode yang diperiksa:** `app/Models`, `app/Actions/Tujuan`, `app/Services`, `app/Http/Controllers/Guru/TujuanController.php`, `routes/cbt.php`, `database/migrations`, `resources/views/guru/tujuan`, `tests/Feature`
**Basis:** Laravel 13 / PHP 8.4 / MariaDB, aplikasi `cbt-flobamora` (SMA Negeri 2 Amfoang Timur)

---

## 0. Ringkasan Eksekutif

Rancangan (`Rancangan-Modul-CBT-Terpadu.md`, 890 baris, Bagian I + Bagian II) ditulis **seolah modul ini dibangun dari nol**. Faktanya aplikasi sudah memiliki modul Tujuan Pembelajaran yang cukup matang: 11 kelas aksi, 3 service, generator TP berbasis Gemini, linter kaidah TP, alur persetujuan, audit trail, riwayat ATP, dan ±1.555 baris uji pada tiga berkas utama saja.

Karena itu **"bangun ulang" tidak boleh berarti "buat modul paralel"**. Tiga kesimpulan utama:

1. **Rancangan Bagian I sebagian besar sudah terimplementasi** — bukan sebagai `analisis_cp` + `fase` + `kelas` + `mata_pelajaran` + `penugasan_guru` seperti di rancangan, melainkan sebagai `capaian_pembelajaran` + `subjects` + `classrooms` + `academic_*` + `teachers.assignments`. Mengikuti rancangan secara harfiah berarti membuat **lima tabel duplikat**.
2. **Satu usulan rancangan justru berbahaya**: membuat tabel baru `tujuan_pembelajaran` sementara kolom `tujuan_pembelajaran_id` **sudah ada** di `cbt_kartu_soal_item`, `questions`, dan `nilai_guru` dan menunjuk ke `capaian_pembelajaran`. Nama yang sama untuk dua sasaran berbeda adalah sumber kesalahan migrasi paling mahal di proyek ini (lihat **F1**).
3. **Alasan sah untuk membangun ulang bukan skema, melainkan struktur kode dan kaburnya batas domain**: `TujuanController` 2.113 baris, `index.blade.php` 3.870 baris, satu tabel memikul dua peran, dan dua sumbu status yang saling bertentangan (`status` + `is_active`).

**Rekomendasi:** rebuild bertahap model *strangler* (expand → migrate → contract) dalam **6 fase**, dimulai dari pemisahan **domain model tanpa migrasi data** — bukan dari DDL baru. Fase 1 tidak menyentuh satu baris data pun dan bisa dibatalkan dengan hapus tiga berkas.

---

## 1. Metode & Cakupan Analisis

Yang benar-benar diperiksa (bukan diasumsikan):

| Area | Bukti yang dibaca |
|---|---|
| Rancangan | `Rancangan-Modul-CBT-Terpadu.md` (890 baris, Bagian I & II) |
| Model TP | `app/Models/CapaianPembelajaran.php` (514 baris), `CapaianPembelajaranAudit`, `AtpVersi` |
| Aksi tulis | `app/Actions/Tujuan/*` — 11 kelas (`AksiTujuan`, `SimpanTujuanAction`, `BatchSimpanTujuanAction`, `HapusTujuanAction`, `StatusTujuanAction`, `DuplikasiTujuanAction`, `SalinTujuanAction`, `ImporTujuanCsvAction`, `GenerasiTpDariCpAction`, `GenerasiKktpAction`, `GenerasiAlutDariTpAction`) |
| Service | `TujuanGuruService`, `CakupanCpService`, `GeminiClient`, `AiKeyResolver`, `BloomValidatorService` |
| HTTP | `Guru/TujuanController.php` (2.113 baris), `routes/cbt.php` baris 814–865 |
| View | `resources/views/guru/tujuan/index.blade.php` (3.870 baris), `export_pdf`, `alut_pdf` |
| Skema | 11 migrasi yang membentuk `capaian_pembelajaran` + `capaian_pembelajaran_audit` + `atp_versi` |
| Konsumen TP | `KartusoalItem`, `Question`, `NilaiGuru`, `KartusoalController`, `QuestionBankController`, `KartusoalValidasiService`, `NilaiGuruService` |
| Uji | `GuruTujuanTest` (856), `GenerateTpDariCpTest` (403), `TujuanCp046AlignmentTest` (296), `GuruTujuanInteractiveTest`, `KartusoalTujuanIntegrasiTest` |
| Dokumen lama | `docs/ANALISIS_TP_AI_REGULASI.md`, `docs/ANALISIS_ALUR_TP_KARTU_BANK_AI.md` |

Yang **tidak** diperiksa: isi database produksi, isi `tests/Feature/GuruTujuanInteractiveTest.php` dan `KartusoalTujuanIntegrasiTest.php` secara baris-per-baris, dan perilaku runtime (tidak ada server yang dijalankan).

---

## 2. Kondisi Nyata Modul TP

### 2.1 Satu tabel, dua peran

`capaian_pembelajaran` hari ini memikul dua entitas sekaligus, dan itu disengaja (lihat komentar migrasi `2026_10_31_000001_extend_capaian_pembelajaran_for_tp_parity.php`):

| Peran | Penanda | Isi kolom `deskripsi` |
|---|---|---|
| **CP master** (kelolaan admin/kurikulum) | `teacher_id IS NULL` | teks CP resmi (CP 046) |
| **TP guru** | `teacher_id` terisi | rumusan TP (`"Menganalisis ..."`) |

Konsekuensinya, kolom yang sama menyimpan **dua jenis teks yang berbeda tipenya**, dan scope `master()`/`milik()` menjadi satu-satunya pembeda. Relasi induk sudah benar: `cp_id` (self-FK, migrasi `2026_12_07_000001`) menunjuk baris master, dengan backfill dari `kode_cp`.

### 2.2 Kolom yang ada sekarang

```
capaian_pembelajaran
  id, teacher_id*, cp_id*, mapel_id*, academic_year_id*, academic_semester_id*,
  atp_semester_id, tingkat, fase, kode, kode_cp, elemen_cp,
  deskripsi, tp_sikap, tp_keterampilan, level_kognitif, materi_pokok,
  kriteria_ketercapaian, is_active, urutan, jp, status,
  disetujui_oleh, disetujui_at, created_at, updated_at
```

Plus: `capaian_pembelajaran_audit` (aksi, perubahan JSON, user, IP, UA, waktu) dan `atp_versi` (alur JSON, fase, tingkat, total_jp, status, user).

### 2.3 Kemampuan yang sudah jalan

| Kapasitas | Implementasi | Catatan |
|---|---|---|
| Generate TP dari CP | `GenerasiTpDariCpAction` | Gemini, prompt system/user terpisah, JSON schema, rujukan Kepka BSKAP 046/H/KR/2025 |
| Tahan output terpotong | `pecahPerElemen()` | fallback MAX_TOKENS → pecah per elemen (maks 5 panggilan/klik) |
| Perbaiki satu TP | `GenerasiTpDariCpAction::regenerate()` | instruksi bebas guru ("lebih sederhana", "naikkan ke C4") |
| Kaidah penulisan TP | `TujuanLinter` | KKO lemah, panjang >240, dua kompetensi, awalan non-KKO, level vs KKO |
| Deteksi level Bloom | `CapaianPembelajaran::deteksiLevelKognitif()` | KKO awal diutamakan, fallback kata utuh |
| KKTP | `GenerasiKktpAction` | — |
| ATP/ALUT | `GenerasiAlutDariTpAction` + `alut-apply` + `atp_versi` + `atp_semester_id` | versi per kelas, bisa diterapkan ulang |
| Alur persetujuan | `StatusTujuanAction`, `approve`, `reject` | `disetujui_oleh`/`disetujui_at` |
| Audit perubahan | model `booted()` → `CapaianPembelajaranAudit` | otomatis untuk create/update/delete |
| Ketercakupan CP | `CakupanCpService` | dihitung server, bukan dari kutipan AI |
| Proteksi rujukan | `isUsed()` | cek kartu soal, soal, nilai, turunan |
| Isolasi guru | `AksiTujuan::milikGuru()`, `scopeDipakaiOleh` | guru tidak bisa menyentuh TP guru lain |
| Impor/ekspor | `ImporTujuanCsvAction`, `xlsx`, `export-pdf`, `alut-export` | template xlsx tersedia |
| Log AI | `AiGenerationLog` + `AiKeyResolver` (key per guru) | biaya terlacak per pengguna |

**Artinya: sekitar 70% Bagian I rancangan sudah ada**, dengan plus yang tidak dirancang (linter lokal, fallback pemecahan elemen, proteksi rujukan, versi ATP per kelas).

### 2.4 Ukuran beban kode

| Berkas | Baris | Implikasi |
|---|---|---|
| `app/Http/Controllers/Guru/TujuanController.php` | 2.113 | 14 aksi + 20 route; satu kelas menangani CRUD, AI, ATP, impor, ekspor, approval |
| `resources/views/guru/tujuan/index.blade.php` | 3.870 | tabel editor + panel AI + cakupan CP + riwayat ATP dalam satu file |
| `app/Models/CapaianPembelajaran.php` | 514 | 10 scope + normalisasi + audit + aturan fase |
| `routes/cbt.php` baris 814–865 | ~50 | 24 route utama + 14 alias legacy CI4 |

Ini **bukan** masalah skema. Ini masalah pemisahan tanggung jawab. Rebuild yang benar menyasar ini lebih dulu.

---

## 3. Delta Rancangan vs Implementasi

### 3.1 Bagian I — yang diusulkan vs yang sudah ada

| Rancangan | Padanan nyata di aplikasi | Status | Tindakan |
|---|---|---|---|
| tabel `fase` | kolom `fase` + `CapaianPembelajaran::faseDariTingkat()` | ✅ setara | **jangan** buat tabel |
| tabel `kelas` | `classrooms` + kolom `tingkat` | ✅ ada | **jangan** buat |
| tabel `mata_pelajaran` | `subjects` (name, code) | ✅ ada | **jangan** buat |
| tabel `capaian_pembelajaran` (CP) | baris `teacher_id IS NULL` | ⚠️ bercampur | pisahkan peran |
| tabel `cp_elemen` (entitas elemen) | kolom string `elemen_cp` (100) | ❌ **gap nyata** | **adopsi** |
| kolom `rasional`, `tujuan`, `karakteristik`, `capaian_fase`, `sumber_regulasi` | tidak ada | ❌ gap | **adopsi** (minimal `sumber_regulasi`) |
| tabel `penugasan_guru` (relasional) | `teachers.assignments` **JSON** | ⚠️ inferior | adopsi selektif |
| tabel `analisis_cp` + `analisis_cp_baris` (dokumen analisis + finalisasi) | tidak ada; langsung TP | ❌ gap | **tunda** (lihat §13) |
| tabel `ai_generations` | `ai_generation_logs` | ✅ ada | **jangan** buat |
| `AiClient`/`AnthropicClient` | `GeminiClient` + `AiKeyResolver` | ✅ setara | **jangan** ganti provider |
| `GenerateAnalisisJob` (queue per elemen) | sinkron + throttled (`throttle:10,1`) | ⚠️ beda strategi | pertimbangkan (lihat §9) |

### 3.2 Bagian II — yang relevan ke modul TP

| Rancangan | Kondisi nyata | Status |
|---|---|---|
| tabel baru `tujuan_pembelajaran` (hasil finalisasi) | tabel `capaian_pembelajaran` sudah jadi induk soal | ⚠️ **konflik nama** (F1) |
| `versi` + `arsip` per TP | hanya `atp_versi` (versi ATP, bukan versi TP) | ❌ gap |
| `indikator_soal` sebagai entitas | hanya kolom teks `kartu_soal_item.indikator_soal` | ❌ gap |
| `paket_ujian` + `paket_ujian_butir` | `question_banks` + `exam_schedules` + `exam_attempts` | ✅ ekuivalen fungsional |
| `jawaban_murid` | `exam_answers` | ✅ ada |
| `bank_soal.p_value`/`daya_beda` | `questions.facility_index`, `discrimination_index`, `point_biserial`, `rasch_difficulty` | ✅ ada, bahkan lebih kaya (IRT 2PL/3PL) |
| Penelaah sejawat untuk TP | approval hanya admin/panitia | ❌ gap |

**Kesimpulan §3:** dari seluruh rancangan, yang benar-benar perlu dibangun untuk modul TP adalah **3 hal**: `cp_elemen` sebagai entitas, **versi/arsip TP**, dan **nama domain yang jujur**. Sisanya sudah ada atau ditolak.

---

## 4. Temuan Kritis (harus diselesaikan sebelum menulis DDL)

### F1 — Tabrakan nama `tujuan_pembelajaran` ⚠️ paling berbahaya

Rancangan Bagian II mendefinisikan:

```php
Schema::create('tujuan_pembelajaran', ...);              // tabel BARU
$t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajaran');
```

Sementara di aplikasi **sekarang**:

```php
// 2026_10_28_140000_extend_kartu_soal_relations_for_ci4_parity.php
$table->foreignId('tujuan_pembelajaran_id')->nullable()
      ->constrained('capaian_pembelajaran')->nullOnDelete();   // → capaian_pembelajaran
```

Kolom `tujuan_pembelajaran_id` sudah dipakai di **3 tabel** dan **±60 titik kode**: `cbt_kartu_soal_item`, `questions`, `nilai_guru`; plus `KartusoalController`, `QuestionBankController`, `KartusoalValidasiService`, `NilaiGuruService`, `SimpanNilaiProsesAction`, `question_bank` impor/ekspor, 4 view, dan 5 berkas uji.

**Risk:** setelah tabel `tujuan_pembelajaran` lahir, developer baru akan membaca `tujuan_pembelajaran_id` dan mengasumsikan FK-nya ke tabel bernama sama. Satu `->constrained()` yang salah = data soal menunjuk TP yang salah, dan nilai siswa ikut salah.

**Mitigasi wajib:** salah satu dari dua, diputuskan **sebelum** fase 3:

- **(a) Nama tabel baru: `tujuan_pembelajaran`, dan kolom lama tetap `tujuan_pembelajaran_id`** — konsisten setelah pemisahan fisik, karena kolom itu memang akan menunjuk tabel tersebut. Ini pilihan yang direkomendasikan **hanya jika** fase 1 (pemisahan model) sudah dijalankan lebih dulu.
- **(b) Nama tabel baru: `tp`** dan kolom baru `tp_id`, kolom lama dibiarkan sebagai legacy sampai dihapus. Lebih aman secara teknis, lebih buruk secara keterbacaan, dan menambah satu siklus migrasi.

### F2 — Satu tabel dua peran menyembunyikan bug

Karena CP master dan TP berbagi tabel:

- `deskripsi` bertipe teks CP untuk master, rumusan TP untuk TP. Validasi panjang minimum 10 karakter (`AksiTujuan`) masuk akal untuk TP, **tidak** untuk master.
- `kode` master adalah rujukan teks (`kode_cp` → `kode`), sementara `kode` TP adalah nomor urut per guru (`"10.1"`). Dua semantik di satu kolom.
- `is_active` dipakai master (CP aktif) **dan** TP (TP tidak dipakai lagi) dengan arti berbeda.
- `cp_id` hanya bermakna untuk TP, `rasional/karakteristik` (bila ditambahkan) hanya bermakna untuk master — tabel akan penuh kolom nullable yang bergantung peran.

**Audit pra-migrasi wajib** sebelum memisahkan fisik — jalankan dulu untuk mengetahui berapa banyak penunjuk yang akan yatim:

```sql
-- Butir soal yang menunjuk baris MASTER, bukan TP. Setelah pemisahan, ini yatim.
SELECT 'questions' AS tabel, COUNT(*) FROM questions q
  JOIN capaian_pembelajaran c ON c.id = q.tujuan_pembelajaran_id
 WHERE c.teacher_id IS NULL
UNION ALL
SELECT 'cbt_kartu_soal_item', COUNT(*) FROM cbt_kartu_soal_item i
  JOIN capaian_pembelajaran c ON c.id = i.tujuan_pembelajaran_id
 WHERE c.teacher_id IS NULL;

-- Penunjuk yatim: id terisi tetapi baris induknya tidak ada. WAJIB LEFT JOIN —
-- dengan INNER JOIN, predikat `c.id IS NULL` tidak pernah benar dan hasilnya
-- selalu 0, sehingga query yang salah akan tampak "bersih".
SELECT 'nilai_guru' AS tabel, COUNT(*) FROM nilai_guru n
  LEFT JOIN capaian_pembelajaran c ON c.id = n.tujuan_pembelajaran_id
 WHERE n.tujuan_pembelajaran_id <> 0 AND c.id IS NULL;
SELECT 'questions', COUNT(*) FROM questions q
  LEFT JOIN capaian_pembelajaran c ON c.id = q.tujuan_pembelajaran_id
 WHERE q.tujuan_pembelajaran_id IS NOT NULL AND q.tujuan_pembelajaran_id <> 0 AND c.id IS NULL;
SELECT 'cbt_kartu_soal_item', COUNT(*) FROM cbt_kartu_soal_item i
  LEFT JOIN capaian_pembelajaran c ON c.id = i.tujuan_pembelajaran_id
 WHERE i.tujuan_pembelajaran_id IS NOT NULL AND i.tujuan_pembelajaran_id <> 0 AND c.id IS NULL;
```

Penunjuk yatim perlu dihitung karena `nilai_guru.tujuan_pembelajaran_id` dibuat `default(0)` **tanpa FK** (migrasi `2026_10_29_000006`), dan `SimpanNilaiSumatifAction`/`SimpanNilaiAkhirAction`/`ImporNilaiCbtAction` menulis `0` sebagai penanda "bukan TP".

#### Hasil audit pada database lokal (5 Des 2026)

Database: `u392450898_tka2027` (mariadb). Query di atas dijalankan read-only.

| Ukuran | Nilai |
|---|---|
| Baris master CP (`teacher_id NULL`) | 600 |
| Baris TP guru (`teacher_id NOT NULL`) | 968 |
| `questions` menunjuk baris **master** | **171** |
| `cbt_kartu_soal_item` menunjuk baris **master** | **370** |
| Penunjuk yatim (`questions` / `kartu_soal_item` / `nilai_guru`) | 0 / 0 / 0 |
| `nilai_guru` dengan penanda `0` | 0 (tabel hanya berisi 2 baris) |

Rincian penunjuk ke baris master per mapel:

| Mapel | Butir soal | Item kartu soal |
|---|---|---|
| Sejarah | 66 | 150 |
| Matematika (Umum) | 90 | 120 |
| Geografi | 15 | 50 |
| Pendidikan Agama Kristen dan Budi Pekerti | 0 | 50 |

**Ini mengubah rencana fase 1.** F2 bukan risiko teoretis: **541 rujukan (171 butir soal + 370 item kartu soal) menunjuk baris CP master, bukan TP.** Jika global scope `whereNotNull('teacher_id')` dipasang pada model `TujuanPembelajaran` tanpa penanganan, semua rujukan itu akan mengembalikan `null` — kisi-kisi kehilangan tujuan dan laporan ketercapaian TP per murid kosong untuk 4 mapel tersebut.

#### Klasifikasi 541 rujukan (read-only, 5 Des 2026)

| Kategori | Rujukan | Master |
|---|---|---|
| **A. Master punya TP turunan** (via `cp_id`) | **0** | 0 |
| **B. Master tanpa TP turunan** | **541** | 44 |
| Total | 541 | 44 |

**Tidak ada satu pun rujukan yang bisa di-backfill otomatis.** Diperiksa dengan dua jalur, keduanya kosong:

1. **Relasional** (`t.cp_id = c.id`): 0 kandidat — dan memang hanya **18 dari 968 TP** yang punya `cp_id` terisi, jadi tautan ini praktis belum dipakai.
2. **Tekstual** (`TRIM(UPPER(t.kode_cp)) = TRIM(UPPER(c.kode))`, mapel sama): **0 dari 541**. Kode master yang dirujuk (`11.1`, `12.3-2068`, `10:5`) tidak berpadanan dengan `kode_cp` TP mana pun, meski 612 TP menyimpan `kode_cp` sebagai teks.

**Kepemilikan rujukan juga kosong:** 541/541 rujukan digantung pada bank soal / kartu soal ber-`teacher_id` NULL. `cbt_kartu_soal`: 178 dari 220 tanpa guru dan **219 dari 220 tanpa `created_by`**; `question_banks`: 6 dari 49 tanpa guru (dan keenamnya menampung seluruh 171 butir). Artinya aturan "TP milik guru yang sama" saat ini **tidak bisa dievaluasi** — tidak ada guru acuan yang tersimpan.

Sebaran per mapel:

| Mapel | Rujukan | Master | TP di mapel itu |
|---|---|---|---|
| Sejarah | 216 | 7 | 8 TP (1 guru), fase tidak cocok dengan master |
| **Matematika (Umum)** | 210 | 24 | **0 TP** |
| Geografi | 65 | 6 | 16 TP (1 guru) |
| Pendidikan Agama Kristen | 50 | 7 | 20 TP (1 guru) |

**24 dari 44 master (210 rujukan) berada di mapel yang tidak punya TP sama sekali** — Matematika (Umum) tampaknya mapel legacy; TP matematika kini hidup di baris mapel lain. Backfill untuk kelompok ini mustahil bahkan secara konsep, bukan hanya secara data. Sebagian besar kode master juga sudah rusak bentuknya (`10:5`, `11.1.2`, `12.3-2068`) dan banyak `elemen_cp` kosong — jejak impor yang tidak konsisten, bukan master CP rapi.

> **Koreksi angka sebelumnya:** laporan awal menyebut "35 master tanpa turunan". Itu menghitung master yang dirujuk **butir soal saja**; setelah item kartu soal ikut dihitung, angkanya **44 master**, dan **seluruh 541 rujukan** (bukan sebagian) berada di kategori tanpa turunan.

#### Usulan aturan backfill (untuk diputuskan)

**R0 — Jangan sentuh 541 rujukan itu di fase 1–2.** Perbaikan skema tidak boleh mengubah data rujukan; rujukan dipertahankan apa adanya sampai aturan R2/R3 diputuskan.

**R1 — Global scope pada relasi DIBATALKAN.** Ini konsekuensi langsung dari data: relasi `KartusoalItem::tujuan()` dan `Question::tujuan()` harus tetap mengembalikan baris master, jadi keduanya **tidak boleh** memakai model ber-global-scope. Ganti dengan `CapaianPembelajaran` tanpa scope (dipakai relasi) + scope eksplisit (`milikGuru`, `master`) hanya di jalur baca/daftar. Tanpa penyesuaian ini, fase 1 sebagaimana ditulis sebelumnya akan memutus 541 kisi-kisi.

**R2 — Backfill otomatis hanya bila kandidatnya tepat satu dan lolos dua uji:** mapel sama **dan** (`kode_cp` sama **atau** `elemen_cp` sama), dengan `status='approved'` dan `is_active=true`. Hari ini hasilnya **0 baris** yang memenuhi — jadi tidak ada migrasi otomatis yang layak dijalankan. Aturan ini disimpan untuk TP yang dibuat kemudian, bukan untuk data sekarang.

**R3 — Sisa 44 master diputuskan per baris**, tiga pilihan:

| Pilihan | Kapan dipakai | Akibat |
|---|---|---|
| (a) **Pertahankan sebagai CP** (default) | Master jelas CP 046 dan gurunya belum menyusun TP | Model harus menerima induk bertipe CP; tambah penanda `tujuan_level` (`cp`/`tp`) yang **dihitung**, bukan disimpan |
| (b) **Buat TP lalu re-point** | Ada guru pemilik yang jelas dan CP-nya memang perlu dipecah | Butuh guru acuan — lihat R4 |
| (c) **Nul-kan** | Hanya bila laporan ketercapaian TP untuk butir itu sudah tidak dipakai | Traceability kisi-kisi hilang permanen |

**R4 — Lengkapi kepemilikan sebelum pilihan (b).** Tanpa `teacher_id`/`created_by` pada kartu soal, tidak ada dasar menetapkan "TP milik siapa" yang harus dipasang. Ini pekerjaan data tersendiri, dan harus selesai **sebelum** aturan per-guru bisa dijalankan.

**R5 — Matematika (Umum) diselesaikan sebagai keputusan kurikulum, bukan migrasi.** 24 master dan 210 rujukan di mapel tanpa TP: pilihannya memindahkan ke mapel matematika yang benar, atau mengarsipkan mapel beserta rujukannya. Jangan membuat TP baru di mapel legacy hanya agar backfill "berhasil".

Catatan konteks lain dari database yang sama: `tingkat` non-numerik **0 baris** (F4 belum terwujud sebagai data, tetapi tetap risiko kode), status TP `approved` 952 dan `draft` 16 (F7: mayoritas baris berstatus approved, jadi mengubah default ke `draft` hanya berdampak pada tulisan baru — aman).

### F3 — Dua sumbu status yang saling bertentangan

Hari ini ada tiga penanda "keberlakuan" TP:

| Kolom | Nilai | Arti |
|---|---|---|
| `status` | `draft` / `approved` / `rejected` | alur persetujuan |
| `is_active` | bool | dipakai/tidak dipakai lagi |
| `atp_semester_id` | null / id | sudah dialokasikan ke semester |

Kombinasi yang tidak punya arti jelas tetap mungkin tersimpan: `status=approved, is_active=false`, atau `status=draft` tapi sudah dipakai 20 butir soal. Gerbang `scopeCocokUntuk` mensyaratkan **keduanya** (`is_active=true` **dan** `status='approved'`), jadi TP `draft` yang sudah dipakai soal akan **hilang dari pilihan** tanpa penjelasan ke guru.

**Rekomendasi:** satu state machine eksplisit, `is_active` diturunkan (derived) atau dihapus:

```
draft → review → approved → arsip
                 ↓
              rejected → draft
```

### F4 — `tingkat` memikul dua makna

`tingkat` (string 50) menyimpan **tingkat kelas** (`"10"`) untuk data baru **dan** **level kognitif** (`"C3"`) untuk data lama. Kode harus selalu memeriksa `ctype_digit()` (`CapaianPembelajaran::cocokUntukKelas`, `aliasFase`). Ini defensif tetapi rapuh: setiap query baru berpotensi salah tafsir.

**Rekomendasi:** `tingkat` → `unsignedTinyInteger` nullable pada fase 2, dan nilai non-numerik lama dipindahkan ke `level_kognitif` (backfill `UPDATE ... WHERE NOT tingkat REGEXP '^[0-9]+$'`).

### F5 — `teachers.assignments` JSON, bukan relasi

Rancangan mengusulkan tabel `penugasan_guru` relasional dengan `unique(['user_id','mata_pelajaran_id','kelas_id','tahun_ajaran'])`. Aplikasi memakai kolom **JSON** `teachers.assignments` berisi `mapel_kelas`, dibaca lewat `Teacher::mapelDiampuIds()`.

Konsekuensi nyata: penugasan **tidak bisa di-join, tidak bisa di-unique-kan di level DB, dan tidak punya riwayat per tahun ajaran**. Untuk satu sekolah dengan 30–60 guru ini masih tertahankan; untuk audit kurikulum ("siapa mengajar Fisika kelas XI di 2025/2026?") jawabannya tidak tersedia secara historis karena JSON ditimpa.

**Rekomendasi:** ini **di luar** lingkup rebuild modul TP (menyentuh penugasan, nilai, kartu soal), tetapi rancangan benar di sini. Catat sebagai backlog terpisah: `penugasan_guru` relasional + migrasi dari JSON, jangan digabung ke sprint TP.

### F6 — Beban kode, bukan beban skema

`TujuanController` 2.113 baris dan `index.blade.php` 3.870 baris. Setiap perubahan aturan TP (mis. menambah `versi`) menyentuh file raksasa dengan 14 aksi dan 24 route. **Ini alasan teknis terkuat untuk rebuild**, dan tidak ada hubungannya dengan tabel baru.

### F7 — `status` default `'approved'` adalah gerbang terbuka

Migrasi `2026_12_06_000002` memberi `$table->string('status',10)->default('approved')` — disengaja agar data lama tidak berubah perilaku, tetapi jalur tulis **baru** yang tidak melewati `SimpanTujuanAction` (batch, impor CSV, duplikasi, salin semester) dapat melahirkan TP `approved` tanpa penyetuju. Kontroler sudah memaksa `draft` untuk guru (`TujuanController::store`), tetapi jaminannya ada di HTTP layer, bukan di domain.

**Rekomendasi:** default `'draft'` + `CHECK`/validasi domain, setelah seluruh jalur tulis melewati satu `TujuanWriter` (lihat §6).

### F8 — Audit trail bocor pada operasi massal (terkonfirmasi di dua aksi)

Audit dipasang di **model events** (`CapaianPembelajaran::booted()`). Eloquent **tidak** memicu event model untuk mass update/delete lewat query builder. Dua aksi melakukan tepat itu:

```php
// StatusTujuanAction — toggle aktif/nonaktif (tunggal & massal)
DB::transaction(fn () => CapaianPembelajaran::query()
    ->whereIn('id', $boleh)->where('teacher_id', $guru->id)
    ->update(['is_active' => $aktif]));

// HapusTujuanAction — hapus (tunggal & massal)
CapaianPembelajaran::query()
    ->whereIn('id', $bolehHapus)
    ->where('teacher_id', $guru->id)
    ->delete();
```

→ **perubahan aktif/nonaktif dan penghapusan TP tidak tercatat di `capaian_pembelajaran_audit`.** Ini celah audit nyata, bukan hipotetis, dan bertentangan dengan klaim "semua jalur tulis melewati model ini" pada komentar `booted()`. Yang justru paling perlu diaudit — TP yang dinonaktifkan atau dihapus — adalah yang paling tidak tercatat.

Jalur tulis massal lain diperiksa satu per satu (5 Des 2026):

| Aksi | Cara menulis | Audit |
|---|---|---|
| `StatusTujuanAction` | mass `update(['is_active'])` | ❌ **bolong** |
| `HapusTujuanAction` | mass `delete()` | ❌ **bolong** |
| `BatchSimpanTujuanAction` (mode timpa) | mass `delete()` untuk TP lama | ❌ **bolong** — jalur paling destruktif |
| `BatchSimpanTujuanAction` (mode tambah) | `create()` per baris | ✅ aman |
| `SalinTujuanAction` | `create()` per baris | ✅ aman |
| `DuplikasiTujuanAction` | `create()` | ✅ aman |
| `ImporTujuanCsvAction` | delegasi ke batch | ✅ aman **setelah** batch diperbaiki |
| `SimpanTujuanAction` / `approve` / `reject` | `$tp->update()` | ✅ aman |

Tiga aksi memakai `create()`, yang selalu memicu event `created`; hanya jalur yang memakai query builder untuk update/delete yang kehilangan audit. `ImporTujuanCsvAction` tidak punya tulis sendiri — nasibnya mengikuti `BatchSimpanTujuanAction`, jadi perbaikan batch sekaligus menutup impor.

**Rekomendasi:** audit dipindah ke layer aksi (satu `TujuanAuditor`) atau mass-update diganti `each(fn ($tp) => $tp->update(...))` di dalam transaksi.

> **Status: DIPERBAIKI (5 Des 2026).** Opsi kedua diambil agar tetap satu sumber audit (model event), tanpa menambah layer baru. Ketiga aksi bolong kini mengiterasi model di dalam `DB::transaction` (`$tp->update(...)` / `$tp->delete()`), sehingga event `updated` dan `deleted` terpicu dan baris audit tertulis. Pemeriksaan kepemilikan tetap ada di dalam loop hapus; transaksi ditambahkan karena satu `DELETE` massal menjadi N delete yang harus tetap atomik.
>
> **Catatan desain yang tersisa:** perbaikan ini menambah N query per operasi (satu `DELETE`/`UPDATE` per baris). Pada skala satu sekolah (ratusan TP per guru) tidak terasa, tetapi untuk mode timpa satu mapel penuh, `BatchSimpanTujuanAction` kini menghasilkan satu statement per baris. Jika kelak ada batch ribuan baris, ganti dengan audit eksplisit di layer aksi (satu `insert` massal ke `capaian_pembelajaran_audit`) alih-alih kembali ke mass operation yang senyap.
>
> **Dikunci oleh `tests/Feature/TujuanAuditTest.php` (10 uji):** toggle tunggal, toggle massal, hapus tunggal, hapus massal campur guru lain, batch mode timpa (DELETE + CREATE), batch mode tambah, duplikasi, salin semester, impor CSV, kontrol approve. Dua uji — mode timpa dan toggle/hapus — **terbukti gagal pada kode lama** (dijalankan ulang terhadap versi `HEAD`, lalu perbaikan dipasang kembali dan dicek identik). Regresi modul TP hijau: **76 uji** (`GuruTujuanTest`, `GuruTujuanInteractiveTest`, `TujuanCp046AlignmentTest`, `TujuanAuditTest`).

### F9 — Elemen CP hanya string

`elemen_cp` adalah `string(100)`. CP 046 punya elemen bernama per mapel ("Bilangan", "Aljabar", "Geometri"), dan ketercakupan dihitung dengan **membandingkan string** (`CakupanCpService` menormalisasi case + trim). Satu variasi penulisan ("Aljabar " vs "Aljabar") atau rename elemen di master memutus perhitungan cakupan secara diam-diam.

**Rekomendasi:** tabel `cp_elemen` (id, capaian_pembelajaran_id, nama, teks, urutan), `tujuan_pembelajaran.elemen_id` FK. Ini satu-satunya bagian skema Bagian I yang **layak diadopsi apa adanya**.

---

## 5. Prinsip Bangun Ulang

1. **Strangler, bukan greenfield.** Modul lama tetap hidup sampai pengganti terbukti; setiap fase bisa dibatalkan.
2. **Nama dulu, data kemudian.** Pisahkan **model domain** sebelum memisahkan **tabel**. Fase 1 nol risiko data dan langsung memperbaiki F1/F2 di level keterbacaan.
3. **Satu pintu tulis.** Semua mutasi TP lewat satu writer sehingga validasi, audit, dan transisi status tidak bisa dilewati jalur impor/batch.
4. **Rancangan bukan kontrak.** Adopsi hanya yang menutup gap nyata (§3); tolak yang menduplikasi.
5. **Tidak ada migrasi destruktif dalam satu langkah.** Rename kolom = fase terpisah setelah semua pembaca diperbarui.

---

## 6. Arsitektur Target

```
app/
├─ Models/
│  └─ Kurikulum/
│     ├─ CapaianPembelajaran.php      // CP master saja (teacher_id NULL)
│     ├─ CpElemen.php                 // elemen CP (baru, fase 2)
│     ├─ TujuanPembelajaran.php       // TP guru saja (teacher_id NOT NULL)
│     ├─ TujuanPembelajaranVersi.php  // snapshot TP (baru, fase 2)
│     └─ AtpVersi.php
├─ Domain/Tujuan/                     // aturan murni, tanpa HTTP
│  ├─ TujuanWriter.php                // SATU pintu tulis (create/update/batch/impor)
│  ├─ TujuanValidator.php             // gabungan TujuanLinter + KKO/level + fase
│  ├─ TujuanStatus.php                // enum: draft|review|approved|rejected|arsip
│  ├─ TujuanAuditor.php               // audit eksplisit (tidak bergantung model event)
│  ├─ KodeTpGenerator.php             // "10.4" per guru×mapel×semester×tingkat
│  └─ AturanCakupanCp.php             // ketercakupan via elemen_id, bukan string
├─ Services/
│  ├─ TujuanGuruService.php           // baca: daftar/filter/statistik
│  ├─ CakupanCpService.php            // dipertahankan, sumber data diganti elemen_id
│  └─ Ai/TujuanAiService.php          // bungkus GenerasiTpDariCp/Kktp/Alut
├─ Http/Controllers/Kurikulum/
│  ├─ TujuanIndexController.php       // index + statistik + cakupan
│  ├─ TujuanCrudController.php        // store/update/destroy/duplicate/salin
│  ├─ TujuanImportExportController.php
│  ├─ TujuanAiController.php          // generate-tp, regenerate-tp, kktp
│  ├─ TujuanApprovalController.php    // approve/reject/toggle/bulk
│  ├─ AtpController.php               // generate, apply, riwayat, terapkan versi
│  └─ CpMasterController.php          // kelola CP + elemen (admin)
├─ Http/Requests/Kurikulum/
│  ├─ SimpanTujuanRequest.php
│  ├─ GenerateTpRequest.php
│  └─ ImporTujuanRequest.php
└─ Policies/TujuanPolicy.php          // otorisasi terpusat (kini tersebar di aksi)

resources/views/kurikulum/tujuan/
├─ index.blade.php                    // kerangka + filter saja
├─ partials/
│  ├─ tabel-tp.blade.php
│  ├─ panel-ai.blade.php
│  ├─ panel-cakupan-cp.blade.php
│  ├─ drawer-atp.blade.php
│  └─ modal-tp.blade.php
```

**Aturan dependensi:** `Http → Domain → Models`. Domain tidak boleh `use Illuminate\Http\*`. Ini yang membuat aturan TP bisa diuji tanpa HTTP (sekarang hanya bisa lewat feature test 856 baris).

---

## 7. Skema Target per Fase

### Fase 1 — nol migrasi (pemisahan model)

Tidak ada DDL. Dua model pada tabel yang sama, dibedakan **scope eksplisit — bukan global scope**:

```php
// app/Models/Kurikulum/TujuanPembelajaran.php
class TujuanPembelajaran extends Model
{
    protected $table = 'capaian_pembelajaran';

    // SENGAJA tanpa global scope: 541 rujukan existing menunjuk baris master CP
    // (§4 F2), jadi relasi dari kartu soal dan butir soal harus tetap dapat
    // mengembalikan baris master. Penyaringan dilakukan eksplisit di jalur baca.
    public function scopeMilikGuru(Builder $q, int $teacherId): Builder
    {
        return $q->where('teacher_id', $teacherId);
    }

    public function cp(): BelongsTo { return $this->belongsTo(CapaianPembelajaran::class, 'cp_id'); }
    public function elemen(): BelongsTo { return $this->belongsTo(CpElemen::class, 'elemen_id'); }
    public function kartuItems(): HasMany { return $this->hasMany(KartusoalItem::class, 'tujuan_pembelajaran_id'); }
    public function soal(): HasMany { return $this->hasMany(Question::class, 'tujuan_pembelajaran_id'); }
    public function nilai(): HasMany { return $this->hasMany(NilaiGuru::class, 'tujuan_pembelajaran_id'); }
}

// app/Models/Kurikulum/CapaianPembelajaran.php
class CapaianPembelajaran extends Model
{
    protected $table = 'capaian_pembelajaran';

    // Juga tanpa global scope; master() tetap dipakai eksplisit seperti sekarang.
    public function scopeMaster(Builder $q): Builder
    {
        return $q->whereNull('teacher_id');
    }

    public function elemen(): HasMany { return $this->hasMany(CpElemen::class); }
    public function turunanTp(): HasMany { return $this->hasMany(TujuanPembelajaran::class, 'cp_id'); }
}
```

**Mengapa bukan global scope:** rancangan awal fase ini memakai global scope `whereNotNull('teacher_id')`. Hasil audit F2 membatalkannya — 541 rujukan akan menjadi `null` dan **tidak dapat di-backfill** (kategori A kosong). Penyaringan pindah ke scope eksplisit sehingga relasi tetap utuh dan perilaku baca lama tidak berubah.

**Verifikasi fase 1 (harus sama sebelum & sesudah):** jumlah item kartu soal yang `tujuan_pembelajaran_id`-nya terisi dan relasinya dapat di-resolve tetap **389 id TP unik**, dan jumlah id TP unik yang dirujuk butir soal tetap **350**. Kalau angka ini turun, ada rujukan yang diputus scope — batalkan fase.

**Keuntungan langsung:** nama kolom `tujuan_pembelajaran_id` akhirnya **jujur** — ia menunjuk model bernama `TujuanPembelajaran`. F1 selesai tanpa satu pun perubahan data.

**Status implementasi (5 Des 2026):** fase 1 dikerjakan mengikuti **R1** — model `App\Models\Kurikulum\TujuanPembelajaran` dan `App\Models\CapaianPembelajaran` hidup berdampingan di tabel `capaian_pembelajaran` tanpa global scope, dan tidak ada DDL maupun perubahan data. Catatan pelaksanaan ada di `docs/RENCANA_FASE1_MODUL_TP.md` §10–§14.

- Pemisahan peran lewat scope eksplisit: `tp()`/`milikGuru()`/`aktif()` pada model TP, `master()`/`dipakaiOleh()`/`cocokUntuk()`/`berlakuPada()` pada model CP. Query yang menurut desain mencakup master **dan** TP (pemasangan TP pada kartu/bank soal, agregat nilai) tetap di `CapaianPembelajaran`.
- Tidak ada global scope di kedua model. Aturan ini dipasang sebagai dokblok `@internal` pada masing-masing model dan sebagai **penjaga otomatis** di `tests/Feature/TujuanPemindaiModelTest.php`: `newQuery()->toSql()` tidak boleh memuat `teacher_id`, dan setiap `TujuanPembelajaran::` di `app/` wajib diikuti `->tp(`/`->milikGuru(` atau berupa `create`/`find`.
- Jejak audit dipasang lewat trait `App\Models\Concerns\BerjejakAudit` (komposisi, bukan inheritance) supaya hook tidak terdaftar dua kali untuk satu penyimpanan.
- Kontrak rujukan terverifikasi sesudah perubahan: `kartu_terisi/resolve/id_unik = 2413/2413/389`, `soal = 1565/1565/350`, `tanpa_induk = 0` pada kedua relasi Eloquent.

### Fase 2 — expand (migrasi aditif, semua nullable)

```php
// cp_elemen (ADOPT dari rancangan Bagian I)
Schema::create('cp_elemen', function (Blueprint $t) {
    $t->id();
    $t->foreignId('capaian_pembelajaran_id')->constrained('capaian_pembelajaran')->cascadeOnDelete();
    $t->string('nama', 100);
    $t->longText('teks')->nullable();
    $t->unsignedSmallInteger('urutan')->default(0);
    $t->timestamps();
    $t->unique(['capaian_pembelajaran_id', 'nama']);
});

// versi & arsip TP (ADOPT dari rancangan Bagian II, §2)
Schema::table('capaian_pembelajaran', function (Blueprint $t) {
    $t->unsignedSmallInteger('versi')->default(1)->after('status');
    $t->boolean('arsip')->default(false)->after('versi');
    $t->foreignId('elemen_id')->nullable()->after('cp_id')->constrained('cp_elemen')->nullOnDelete();
    $t->text('materi_esensial')->nullable()->after('materi_pokok');
    $t->string('sumber_regulasi', 150)->nullable();
    $t->foreignId('prasyarat_tp_id')->nullable()->constrained('capaian_pembelajaran')->nullOnDelete();
});

// snapshot versi TP
Schema::create('tujuan_pembelajaran_versi', function (Blueprint $t) {
    $t->id();
    $t->unsignedBigInteger('tujuan_pembelajaran_id')->index(); // tanpa FK: riwayat harus tahan hapus
    $t->unsignedSmallInteger('versi');
    $t->json('snapshot');
    $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
    $t->string('alasan', 200)->nullable();
    $t->timestamps();
    $t->unique(['tujuan_pembelajaran_id', 'versi']);
});
```

Backfill elemen (idempoten, aman diulang):

```sql
INSERT INTO cp_elemen (capaian_pembelajaran_id, nama, urutan, created_at, updated_at)
SELECT id, TRIM(elemen_cp), 0, NOW(), NOW()
  FROM capaian_pembelajaran
 WHERE teacher_id IS NULL AND elemen_cp IS NOT NULL AND TRIM(elemen_cp) <> ''
GROUP BY id, TRIM(elemen_cp);
```

Lalu `UPDATE capaian_pembelajaran tp JOIN cp_elemen e ON e.capaian_pembelajaran_id = tp.cp_id AND e.nama = TRIM(tp.elemen_cp) SET tp.elemen_id = e.id`.

### Fase 3 — contract (pemisahan fisik, hanya setelah semua pembaca pindah)

```php
// 1) tabel baru menyalin TP
Schema::create('tujuan_pembelajaran', function (Blueprint $t) {
    $t->id();
    $t->foreignId('teacher_id')->constrained('teachers');
    $t->foreignId('cp_id')->nullable()->constrained('capaian_pembelajaran')->nullOnDelete();
    $t->foreignId('elemen_id')->nullable()->constrained('cp_elemen')->nullOnDelete();
    $t->foreignId('mapel_id')->constrained('subjects');
    $t->unsignedBigInteger('academic_year_id');
    $t->unsignedBigInteger('academic_semester_id');
    $t->unsignedBigInteger('atp_semester_id')->nullable();
    $t->unsignedTinyInteger('tingkat')->nullable();      // F4: numerik saja
    $t->string('fase', 5)->nullable();
    $t->string('kode', 20);
    $t->text('rumusan');                                  // eksplisit, bukan "deskripsi"
    $t->text('tp_sikap')->nullable();
    $t->text('tp_keterampilan')->nullable();
    $t->string('level_kognitif', 5)->nullable();
    $t->string('materi_pokok', 255)->nullable();
    $t->text('materi_esensial')->nullable();
    $t->text('kriteria_ketercapaian')->nullable();
    $t->unsignedSmallInteger('urutan')->nullable();
    $t->unsignedTinyInteger('jp')->nullable();
    $t->foreignId('prasyarat_tp_id')->nullable()->constrained('tujuan_pembelajaran')->nullOnDelete();
    $t->string('status', 10)->default('draft');           // F7
    $t->unsignedSmallInteger('versi')->default(1);
    $t->boolean('arsip')->default(false);
    $t->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
    $t->timestamp('disetujui_at')->nullable();
    $t->timestamps();
    $t->unique(['teacher_id', 'academic_semester_id', 'mapel_id', 'kode'], 'tp_kode_unik');
    $t->index(['teacher_id', 'mapel_id', 'academic_semester_id'], 'tp_scope_index');
    $t->index(['cp_id', 'elemen_id'], 'tp_cp_index');
});
```

Urutan contract (tidak boleh dibalik):

1. `INSERT INTO tujuan_pembelajaran (...) SELECT ... FROM capaian_pembelajaran WHERE teacher_id IS NOT NULL` — **pertahankan `id`** agar tidak perlu memetakan rujukan.
2. `ALTER TABLE cbt_kartu_soal_item|questions|nilai_guru DROP FOREIGN KEY` → `UPDATE ... SET tujuan_pembelajaran_id = NULL WHERE tujuan_pembelajaran_id = 0` (F2 orphans) → `ADD CONSTRAINT ... REFERENCES tujuan_pembelajaran(id)`.
3. `DELETE FROM capaian_pembelajaran WHERE teacher_id IS NOT NULL` — **hanya setelah** verifikasi jumlah cocok dan backup.
4. `capaian_pembelajaran` kini murni master CP; tambahkan `rasional`, `karakteristik`, `capaian_fase`, `versi` (adopsi rancangan, sekarang aman karena tidak lagi bercampur dengan TP).

### Fase 4 — `indikator_soal` (opsional, keputusan terpisah)

Rancangan Bagian II §3 benar bahwa indikator soal sebaiknya entitas, bukan kolom teks. Namun ini **menyentuh kartu soal dan bank soal** (bukan hanya TP), jadi harus diputuskan setelah fase 1–3 stabil:

```php
Schema::create('indikator_soal', function (Blueprint $t) {
    $t->id();
    $t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajaran')->cascadeOnDelete();
    $t->text('rumusan');
    $t->string('level_kognitif', 4);
    $t->string('bentuk_disarankan', 20)->nullable();
    $t->string('asal', 10)->default('guru');
    $t->boolean('disetujui')->default(false);
    $t->timestamps();
});
// backfill: satu indikator per distinct (tujuan_pembelajaran_id, indikator_soal) dari kartu_soal_item
```

---

## 8. Rencana 6 Fase

| Fase | Isi | Keluaran | DoD | Estimasi |
|---|---|---|---|---|
| **0. Pagar** | Audit F2 dijalankan; snapshot ekspor PDF/xlsx sebagai *golden file*; 5 berkas uji dijadikan baseline hijau; route legacy didokumentasikan | laporan audit + baseline hijau | `vendor/bin/pest` hijau & tercatat; tidak ada perubahan kode | 2–3 hari |
| **1. Pisah domain** | Model `Kurikulum\{CapaianPembelajaran,TujuanPembelajaran}`, relasi konsumen dipindah, `Domain/Tujuan/*` (writer, validator, status, auditor, kode) | 0 migrasi data | seluruh uji lama hijau **tanpa** diubah; audit toggle (F8) tertutup; differensial PDF identik | 1–1,5 minggu |
| **2. Expand** | `cp_elemen`, `elemen_id`; backfill elemen (kolom spekulatif `versi`/`arsip`/`prasyarat_tp_id`/`materi_esensial` dan tabel `tujuan_pembelajaran_versi` ditunda) | migrasi aditif + UI cakupan via elemen | cakupan CP identik dengan hasil lama untuk sampel mapel; rollback 1 perintah | 1–1,5 minggu |
| **3. Pisah controller & view** | 7 controller + 3 Form Request + `TujuanPolicy`; view dipecah 5 partial | `TujuanController` dihapus, view <400 baris/berkas | 24 route lama tetap 200/302 dengan URL sama; feature test tanpa perubahan | 2 minggu |
| **4. Contract** | Tabel `tujuan_pembelajaran` fisik, FK direpoint, `tingkat` numerik, `status` default `draft`, `is_active` → derivasi `arsip` | satu tabel satu peran | semua uji hijau; jumlah baris cocok; backup terverifikasi | 1–1,5 minggu |
| **5. Versi & approval** | Snapshot `versi` saat approve; pengarsipan otomatis saat materi berubah; peran penelaah (opsional) | riwayat TP bisa dipulihkan | approve → ubah → pulihkan versi 1 menghasilkan PDF identik | 1 minggu |
| **6. Indikator soal** (opsional) | Entitas `indikator_soal` + backfill dari `kartu_soal_item` | indikator traceable | uji kartu soal & bank soal hijau | 1,5 minggu |

Total inti (fase 0–4): **±6–8 minggu**. Fase 5–6 terpisah, bisa ditunda tanpa menghambat.

**Aturan gerbang antar-fase:** fase N+1 tidak dimulai sebelum fase N menghasilkan (a) uji hijau, (b) differensial ekspor identik, (c) catatan rollback tertulis.

---

## 9. Perubahan Perilaku yang Perlu Keputusan

| # | Sekarang | Usulan | Dampak |
|---|---|---|---|
| 1 | `status` default `approved` | `draft` | TP hasil impor/batch masuk antrean review — **mengubah beban kerja admin**. Perlu persetujuan kurikulum. |
| 2 | `is_active` boolean terpisah | turunan dari `status` (`arsip`) | Guru kehilangan tombol "nonaktifkan" cepat; perlu UI pengganti |
| 3 | Approval hanya admin/panitia | tambah peran penelaah sejawat | Perlu keputusan kebijakan sekolah, bukan teknis |
| 4 | Generate AI sinkron (throttle 10/menit) | queue per elemen (seperti `GenerateAnalisisJob` rancangan) | Request HTTP lebih cepat, tetapi butuh worker aktif + UI polling. Hari ini queue tersedia (Horizon). |
| 5 | AMBANG_DUPLIKAT 85% (`similar_text`) | tetap | `similar_text` O(n²) terhadap seluruh TP guru; aman pada skala 1 sekolah, catat sebagai batas |

---

## 10. Test Plan

**Yang harus ada sebelum fase 1 (baseline, tanpa menulis ulang):**

1. **Golden export** — PDF & xlsx untuk 1 guru × 1 mapel × 12 TP, di-hash. Setiap fase membandingkan hasil.
2. **Kontrak rujukan** — uji bahwa `KartusoalItem`, `Question`, `NilaiGuru` tetap menemukan TP-nya, termasuk baris lama yang menunjuk ke baris master (kasus F2).
3. **Audit completeness** — uji baru: setelah `toggle`/`bulkToggle`, baris `capaian_pembelajaran_audit` **bertambah**. **Uji ini akan gagal hari ini** (F8) — itulah gunanya.
4. **Isolasi** — guru A tidak bisa membaca/menulis TP guru B (sudah ada di `GuruTujuanTest`, dipertahankan).
5. **Fase 4** — uji rekonsiliasi: sebelum hapus, `SELECT COUNT(*) tujuan_pembelajaran` == `SELECT COUNT(*) capaian_pembelajaran WHERE teacher_id IS NOT NULL` per guru.

**Yang tidak perlu diuji ulang:** aturan CP 046 (sudah 296 baris `TujuanCp046AlignmentTest`), prompt AI (403 baris `GenerateTpDariCpTest`).

---

## 11. Risiko & Rollback

| Risiko | Dampak | Mitigasi |
|---|---|---|
| F1 salah `constrained()` | Soal & nilai menunjuk TP salah | Fase 1 dulu; larang `Schema::create('tujuan_pembelajaran')` sebelum pemisahan model |
| Data menunjuk baris master (F2) | 541 rujukan jadi `null` bila relasi memakai global scope | Keputusan sudah diambil: **tanpa global scope** (§4 F2, R1); verifikasi hitungan relasi di fase 1 |
| `nilai_guru.tujuan_pembelajaran_id = 0` | FK add gagal / yatim | Normalisasi ke `NULL` sebelum `ADD CONSTRAINT` |
| Hapus TP setelah salin (`DELETE ... WHERE teacher_id IS NOT NULL`) | Kehilangan data produksi | Backup + verifikasi jumlah + dry-run di salinan; hapus hanya setelah 1 siklus rilis stabil |
| Perubahan default `status` | Beban review melonjak | Beri notifikasi & rekap antrean *sebelum* rilis |
| Controller dipecah, route berubah | Tautan lama 404 | Alias route lama dipertahankan 1 siklus (pola yang sudah dipakai: `guru.tujuan.legacy.*`) |

**Rollback per fase:** fase 1 = hapus 3 berkas + revert relasi; fase 2 = `migrate:rollback` (semua kolom nullable, tidak ada yang dihapus); fase 3 = route sama, revert ke controller lama (keduanya hidup selama transisi); fase 4 = **butuh restore backup**, karena itu jangan digabung dengan rilis lain.

---

## 12. Bagian Rancangan yang Sebaiknya **Tidak** Diadopsi

| Usulan rancangan | Alasan ditolak |
|---|---|
| `Schema::create('fase')`, `('kelas')`, `('mata_pelajaran')` | `fase` sudah derivasi (`faseDariTingkat`), `classrooms` & `subjects` sudah ada. Tiga tabel master duplikat = dua sumber kebenaran. |
| `AiClient`/`AnthropicClient` | Aplikasi memakai `GeminiClient` + `AiKeyResolver` (key **per guru**), dengan log `ai_generation_logs`. Menambah provider = biaya, dua jalur prompt, dua format error. |
| `ai_generations` | `ai_generation_logs` sudah mencatat prompt, response, token, model, status. |
| `paket_ujian`/`paket_ujian_butir`/`jawaban_murid` | Ekuivalennya ada (`question_banks`, `exam_schedules`, `exam_attempts`, `exam_answers`) dan bahkan lebih lengkap (IRT, DIF, Rasch). |
| `bank_soal.p_value`/`daya_beda` | Sudah ada di `questions` (`facility_index`, `discrimination_index`, `point_biserial`, `rasch_difficulty`) dengan `ItemAnalysisService`. |
| Tabel `analisis_cp` + `analisis_cp_baris` sebagai dokumen wajib sebelum TP | Menambah satu dokumen antara CP dan TP. Nilainya adalah **jejak analisis** (materi esensial + alasan pengurutan), bukan alur. Bisa ditambahkan sebagai **field** (`materi_esensial`, `prasyarat_tp_id`) tanpa tabel header/baris baru. |
| Level kognitif L1–L3 (AKM) sebagai alternatif C1–C6 | Aplikasi konsisten C1–C6 (`LEVEL_KOGNITIF`, `BloomValidatorService`). Mengganti taksonomi = migrasi data + ubah semua laporan. Jika perlu AKM, tambahkan **pemetaan**, bukan penggantian. |

---

## 13. Kesimpulan

**Rancangan ini layak dibaca, tidak layak dieksekusi apa adanya.** Kekuatannya ada pada disiplin konsep: CP sebagai data master yang tidak dikarang AI, TP sebagai turunan terukur, rantai ketertelusuran sampai butir soal. Kelemahannya: ia menulis seolah tabelnya belum ada, dan mengusulkan nama tabel yang **bertabrakan langsung** dengan kolom yang sudah menjadi tulang punggung relasi soal–nilai.

**Bangun ulang yang direkomendasikan** menyasar tiga hal nyata, berurutan:

1. **Keterbacaan domain** — pisahkan model CP dan TP pada tabel yang sama (0 migrasi, menutup F1 & F2).
2. **Struktur kode** — pecah `TujuanController` 2.113 baris dan view 3.870 baris menjadi 7 controller, 1 policy, 5 partial, dengan satu `TujuanWriter` sebagai pintu tulis tunggal (menutup F6, F7, F8).
3. **Skema yang benar-benar kurang** — `cp_elemen` sebagai entitas (F9) dan versi/arsip TP.

Yang **tidak** perlu dibangun: tabel master baru, provider AI baru, bank soal/paket ujian baru, atau mesin nilai baru. Semuanya sudah ada dan sebagian lebih matang daripada rancangan.

---

## 14. Keputusan yang Dibutuhkan Sebelum Fase 1

1. **Nama tabel tujuan akhir:** `tujuan_pembelajaran` (dengan kolom `tujuan_pembelajaran_id` yang sudah ada) atau `tp` + `tp_id`? Rekomendasi: `tujuan_pembelajaran`, **hanya** setelah fase 1.
2. **Default status TP baru:** tetap `approved` (tanpa beban review) atau `draft` (patuh alur)? Menentukan desain fase 4.
3. **Peran penelaah TP:** apakah waka kurikulum/guru senior perlu menyetujui TP, atau cukup admin seperti sekarang?
4. **Kebijakan `is_active`:** dipertahankan sebagai sumbu terpisah, atau diganti `arsip`?
5. **Lingkup fase 4 (contract):** boleh digabung dengan rilis semester, atau harus jendela pemeliharaan khusus?
6. **`indikator_soal`:** masuk lingkup rebuild TP atau proyek kartu soal terpisah?
