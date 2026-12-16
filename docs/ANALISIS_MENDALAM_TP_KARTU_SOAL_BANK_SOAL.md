# Analisis Mendalam Logika Bisnis & Relasi TP → Kartu Soal → Bank Soal

Dokumen ini adalah pendalaman dari `docs/ANALISIS_LOGIKA_BISNIS_TP_KARTU_SOAL.md`
(khusus TP ↔ Kartu Soal) dan koreksi atas bagian yang sudah usang di
`docs/ANALISIS_ALUR_TP_KARTU_BANK_AI.md`. Fokus di sini adalah **sisi Kartu Soal ↔
Bank Soal** dan **rantai penuh TP → item kisi-kisi → butir bank → penjadwalan
ujian**, termasuk semua jalur tulis yang dapat melewati gerbang.

Semua pernyataan di bawah dapat ditelusuri ke berkas dan nomor baris pada §9.

> **Status perbaikan:** seluruh temuan F1–F10 pada §7 sudah ditangani di kode
> (gerbang kartu tersimpan, kuota untuk semua role & jalur, kunci jadwal,
> sinkronisasi per nomor+bucket, validasi TP seragam, `QuestionBank::segarkanStatus()`,
> gerbang impor/restore/copy, dan konsistensi kepemilikan). Deskripsi di bawah
> mencerminkan kondisi **sebelum** perbaikan dan disimpan sebagai catatan analisis;
> lihat §8 untuk bentuk perbaikannya.

---

## 1. Ringkasan eksekutif

1. **Rantai data formalnya sederhana:** TP (atau master CP) → `KartusoalItem.tujuan_pembelajaran_id`
   → `Question.tujuan_pembelajaran_id` → bank soal. Bank juga menunjuk balik ke kartu
   lewat `question_banks.kartu_soal_id`.
2. **Tidak ada satu pun FK yang menjamin TP masih approved/aktif/cocok mapel-periode.**
   Semua invarian ada di aplikasi, dan tidak semua jalur tulis memanggil gerbang yang
   sama (lihat §6, §7).
3. **Ada dua sumber kuota yang tidak selalu sama:**
   - kuota penegakan untuk guru: `Kartusoal::plannedCountsByType()` (item kartu);
   - kuota tampil/status bank: `QuestionBank.quota_config` (kolom JSON bank).
   `QuestionBankController::store()` tidak menurunkan `quota_config` dari kartu; nilai
   itu bisa dikirim klien. Akibatnya aturan "bank mengikuti kartu" hanya ditegakkan
   sebagian.
4. **Beberapa jalur tulis besar melewati gerbang kuota/kunci/deadline/TP:**
   impor Word, restore backup, copy bank, `generateFromKartuItem()`, dan
   `paraphraseQuestion()`. `saveAiGenerated()` memeriksa kuota/deadline/TP tetapi
   **tidak** memeriksa kunci jadwal aktif.
5. **Sinkronisasi kartu → bank hanya berbasis nomor.** `syncKartu()` melewati nomor yang
   sudah terisi tanpa melihat tipe/isi/TP; `checkSyncStatus()` hanya membandingkan
   jumlah item dan jumlah soal, sehingga bank dengan isi/tipe/TP salah bisa dilaporkan
   "synced".
6. **Perbaikan `update()` header kartu belum cukup kuat:** perubahan mapel/periode kartu
   memeriksa `cocokUntuk()` (aktif/status/mapel/periode), tetapi tidak memeriksa
   kepemilikan guru (`dipakaiOleh`) maupun kesesuaian tingkat seperti gerbang tulis
   item.
7. **Risiko terbesar bukan pada validasi satu baris, melainkan pada konsistensi
   lintas jalur:** pemilik kartu diukur dari `created_by`, pemilik bank dari
   `teacher_id`, kelayakan TP dari `kartu.teacher_id`/`bank.teacher_id`, dan jalur
   update parsial dapat mengubah identitas bank tanpa memicu validasi kartu yang
   tertaut.

---

## 2. Batas cakupan dan koreksi dokumen lama

| Dokumen | Isi yang relevan | Catatan |
|---|---|---|
| `docs/ANALISIS_LOGIKA_BISNIS_TP_KARTU_SOAL.md` | Relasi TP–Kartu Soal, gerbang `validasiTujuanButir`, rumus cakupan, temuan 7.1–7.6 | Sudah diperbarui; dokumen ini tidak mengulang uraian tersebut kecuali yang diperlukan untuk rantai penuh |
| `docs/ANALISIS_ALUR_TP_KARTU_BANK_AI.md` | Gambaran alur TP → kartu → bank → ujian | ~~**Usang**~~ Sudah diperbarui: Kartu Soal kini punya AI (`generateItemsFromTp`, `validateCoverage`, `suggestImprovement`) dan Bank Soal punya `generateFromKartuItem`, `paraphraseQuestion`, `improveDistractors`, `validateQuestion` |

Dokumen ini membahas perilaku **kode saat ini**, bukan rencana.

---

## 3. Model data, relasi fisik, dan batasan skema

### 3.1 Entitas dan kardinalitas

```
CapaianPembelajaran (master CP, teacher_id NULL)
        └─ view union v_cakupan_pembelajaran
TujuanPembelajaran (TP guru, tabel tujuan_pembelajaran)
        │  1..N
        ▼
KartusoalItem (cbt_kartu_soal_item)
  tujuan_pembelajaran_id?  ──► TP/master CP
  bank_id?                 ──► QuestionBank (nullable)
  soal_id?                 ──► Question      (nullable)
  indikator_soal_id?       ──► IndikatorSoal (dual-write dari teks indikator)
        │  N..1
        ▼
Kartusoal (cbt_kartu_soal)
  subject_id?, teacher_id?, level, academic_year_id?, academic_semester_id?,
  exam_type_id?, created_by, status, submitted_at, approved_at
        │  1..N
        ▼
QuestionBank (question_banks)
  kartu_soal_id?  ←── hasil generate/manual link
  subject_id?, teacher_id?, academic_year_id?, academic_semester_id?,
  exam_type_id?, level, quota_config?, status_soal, total_questions,
  total_displayed
        │  1..N
        ▼
Question (questions)
  question_type?, number, content, options?, answer_key?,
  tujuan_pembelajaran_id?, tampilkan (default true), parent_id?
        │  N..1
        ▼
ExamSchedule (question_bank_id) → digunakan saat ujian
```

Poin skema yang penting untuk logika bisnis:

- `question_banks.code` unik; `kartu_soal_id` nullable dengan `nullOnDelete()`
  (`database/migrations/2026_10_22_000002_create_cbt_question_bank_tables.php:14`,
  `database/migrations/2026_10_25_000002_add_cbt_extended_fields_to_question_banks_and_questions.php:25`).
- `questions.tujuan_pembelajaran_id` dan `cbt_kartu_soal_item.tujuan_pembelajaran_id`
  awalnya FK ke `capaian_pembelajaran`, tetapi kedua FK itu **dilepas** saat view union
  dibuat; kolom tetap ada tanpa FK ke `tujuan_pembelajaran` maupun master CP
  (`database/migrations/2026_10_28_140000_extend_kartu_soal_relations_for_ci4_parity.php:39-40`, `:64`;
  `database/migrations/2026_12_10_000001_create_tujuan_pembelajaran_table.php:162-170`).
- `cbt_kartu_soal_item.bank_id` dan `soal_id` kini nullable dengan `nullOnDelete()` agar
  item blueprint murni bisa hidup tanpa bank/soal
  (`database/migrations/2026_10_28_160000_restore_kartu_soal_item_blueprint.php:21-40`).
- Unique index item adalah `(kartu_soal_id, bank_id, soal_id)`. Di MySQL/MariaDB,
  beberapa baris dengan `bank_id`/`soal_id` NULL tidak dianggap duplikat, sehingga
  keunikan nomor butir **tidak** dijamin database untuk blueprint murni; aplikasi
  memeriksanya lewat `nomorTerpakai()`
  (`database/migrations/2026_10_28_160000_restore_kartu_soal_item_blueprint.php:40`,
  `app/Http/Controllers/KartusoalController.php:672-679`).
- Tidak ada unique index untuk `(question_bank_id, number)` di tabel `questions`;
  nomor butir dapat sama antar tipe soal, dan jalur yang salah bisa membuat nomor
  ganda dalam satu tipe.
- Master CP dan TP guru dibaca lewat `v_cakupan_pembelajaran`
  (`database/migrations/2026_12_10_000001_create_tujuan_pembelajaran_table.php:149-156`),
  dengan `CapaianPembelajaran::$table = 'v_cakupan_pembelajaran'`
  (`app/Models/CapaianPembelajaran.php:46`).
- `KartusoalItem` menulis balik entitas `IndikatorSoal` setiap kali disimpan
  (`app/Models/KartusoalItem.php:47-59`); relasi ini paralel dengan kolom teks
  `indikator_soal` dan bukan pintu validasi TP.

### 3.2 Siapa memiliki apa?

Ini sumber beberapa ketidakcocokan yang perlu dipahami sebelum membaca temuan:

| Objek | Hak kelola tulis | Dasar |
|---|---|---|
| Kartu soal | admin/panitia semua; guru hanya kartu dengan `created_by = user.id` | `KartusoalController::canManageKartu()` (`app/Http/Controllers/KartusoalController.php:40-57`) |
| Item kartu | mengikuti hak kelola kartu; bank/soal yang ditaut juga harus terlihat user | `canManageKartu()` + `canUseBankMaterial()` (`:66-75`) |
| Bank soal | admin/panitia semua; guru hanya bank dengan `teacher_id = user.teacher.id` | `QuestionBankPolicy::milik()` (`app/Policies/QuestionBankPolicy.php:50-63`), `QuestionBank::scopeDapatDilihat()` (`app/Models/QuestionBank.php:133-140`) |
| TP yang sah untuk kartu | aktif + approved + mapel/periode kartu + milik `kartu.teacher_id` atau master CP + tingkat cocok | `KartusoalValidasiService::tujuanQuery()` (`app/Services/KartusoalValidasiService.php:274-292`) |
| TP yang sah untuk bank | aktif + approved + mapel/periode bank + milik `bank.teacher_id` atau master CP | `MenjagaBankSoal::tujuanValidForBank()` (`app/Http/Controllers/Concerns/MenjagaBankSoal.php:161-176`) |

Perhatikan: **kepemilikan kartu memakai `created_by` (user), sedangkan kepemilikan bank
dan pemilihan TP memakai `teacher_id` (guru).** Seorang guru dapat memiliki kartu
(`created_by`) yang `teacher_id`-nya menunjuk guru lain (mis. kartu buatan admin lalu
diedit/disalin), sehingga TP yang sah untuk kartu belum tentu sah untuk bank yang
dibuat guru tersebut.

---

## 4. Siklus hidup dan gerbang status

### 4.1 TP dan CP

Ringkasan yang relevan untuk rantai ke bank:

- `scopeCocokUntuk()` mensyaratkan `is_active = true` dan status `NULL`/`''`/`approved`;
  master CP lama berstatus NULL tetap dianggap approved
  (`app/Models/CapaianPembelajaran.php:204-242`, `:300-305`).
- `bolehUntuk()` memeriksa satu baris TP dengan aturan yang sama, mapel, dan periode
  (semester efektif = `COALESCE(atp_semester_id, academic_semester_id)`)
  (`app/Models/CapaianPembelajaran.php:310-339`).
- `scopeDipakaiOleh(teacherId)` = baris master CP (teacher_id NULL) + TP milik guru itu
  (`app/Models/CapaianPembelajaran.php:187-195`).
- Perlindungan TP terpakai (tidak bisa dinonaktifkan/dipindah mapel-periode) dijelaskan
  di dokumen TP–Kartu Soal §2; implikasinya bagi bank: TP yang sudah tertaut ke item
  kartu/soal tidak hilang otomatis saat TP diubah statusnya, sehingga **data lama bisa
  menyimpan rujukan TP yang saat ini tidak lagi `approved/aktif`**. Semua jalur baca
  bank harus memvalidasi ulang bila ingin menjamin kelayakan.

### 4.2 Kartu Soal

Status: `draft → submitted → approved`, dengan `revision` dan `rejected` sebagai cabang.

| Aksi | Gerbang utama | Efek relasi |
|---|---|---|
| `store()` | role admin/guru/panitia; guru dipaksa `teacher_id` sendiri | membuat kartu baru tanpa item |
| `update()` | bukan `approved`; `canManageKartu`; jika mapel/tahun/semester berubah, semua TP efektif item harus `cocokUntuk` peta baru | perubahan peta tidak memeriksa kepemilikan/tingkat TP, dan perubahan `teacher_id` oleh admin/panitia tidak memicu rekonsiliasi (lihat F6, F10) |
| `addItem()` / `updateItem()` | bukan `approved`; `canManageKartu`; bank/soal harus terlihat user; `validasiTujuanButir()` | TP efektif item = pilihan baru, atau TP soal bank bila kosong; `asQuestion()` memakai TP item lebih dulu |
| `duplicate()` | pemilik; semester selaras tahun; TP kolom item yang lolos `cocokUntuk()` (dan `dipakaiOleh()` untuk guru) disalin, sisanya dikosongkan | `bank_id`/`soal_id` dikosongkan; TP dari kolom item saja dan tanpa filter `tingkat` (lihat F6) |
| `submitForApproval()` | draft/revision; minimal 1 item; jika kartu bermapel dan `tp_total = 0` ditolak; cakupan TP ≥ 70% | mengubah status |
| `approve()` | hanya admin/panitia; status submitted; ulangi cek TP dan 70% | mengunci dokumen dalam praktik (kecuali `cancelApproval`) |
| `generateBank()` | guru wajib kartu approved; admin/panitia tidak wajib approved; minimal 1 item; kode bank unik | membuat `QuestionBank` + `Question[]` dari `asQuestion()` |
| `generateItemsFromTp()` | bukan approved; TP harus lolos `tujuanUntukKartu()` | membuat item blueprint baru (AI/fallback) |
| `validateCoverage()` | `canManageKartu` | laporan cakupan read-only |

Rujukan kode utama: `app/Http/Controllers/KartusoalController.php:312-388` (`update`),
`:557-647` (`addItem`), `:704-839` (`updateItem`), `:946-1044` (`duplicate`),
`:1193-1318` (`submit/approve`), `:1555-1719` (`generateBank`),
`:1743-1917` (`generateItemsFromTp`), `:1923-1989` (`validateCoverage`).

### 4.3 Bank Soal

Status `status_soal` adalah penanda selesai/belum, bukan state machine penuh:

- `0` = belum selesai, `1` = selesai
  (`database/migrations/2026_10_25_000002_add_cbt_extended_fields_to_question_banks_and_questions.php:27-28`).
- Bank terkait jadwal ujian aktif (`examSchedules.status = 'active'`) terkunci untuk
  update/hapus/simpan butir/ubah tampil/sinkron (tetapi tidak semua jalur memanggil
  pemeriksaan ini; lihat matriks §6).
- Bank dapat dihubungkan ke kartu lewat `kartu_soal_id`, atau lahir dari kartu lewat
  `generateBank()`.
- Butir memiliki flag `tampilkan` (default `true`); bank menyimpan target
  `tampil_*` di `quota_config` (`app/Models/QuestionBank.php:208-335`,
  `database/migrations/2026_11_02_000001_add_tampilkan_to_questions_table.php:24-35`).

---

## 5. Logika TP → Kartu Soal → Bank Soal secara rinci

### 5.1 Mengikat bank ke kartu soal

Validasi ada di `StoreQuestionBankRequest` dan dipakai oleh `store()` dan `update()`:

1. `prepareForValidation()` mengambil kartu dari input `kartu_soal_id`. Jika ada kartu,
   field `academic_year_id`, `academic_semester_id`, `subject_id`, dan `exam_type_id`
   yang kosong diisi dari kartu (inheritance)
   (`app/Http/Requests/QuestionBank/StoreQuestionBankRequest.php:23-50`).
2. `withValidator()`:
   - guru non-staff: `subject_id` harus termasuk mapel yang diampu
     (`:69-75`);
   - jika `kartu_soal_id` dikirim dan kartu ditemukan:
     - guru harus pemilik kartu (`created_by`);
     - kartu harus `approved`;
     - kartu harus punya minimal 1 item;
     - `subject_id`, `exam_type_id`, `academic_year_id`, `academic_semester_id` bank
       harus sama dengan kartu (`:77-107`);
     - untuk guru (bukan admin/panitia), mapel kartu harus punya minimal satu TP
       yang `cocokUntuk(mapel, tahun, semester)` dan `dipakaiOleh(guru)`
       (`:109-127`).
3. `kartu_soal_id` sendiri hanya divalidasi `exists:cbt_kartu_soal,id`
   (`:150`).

**Celah penting:** `linkedKartu()` membaca `$this->input('kartu_soal_id')`, bukan
`$bank->kartu_soal_id` yang sudah tersimpan. Pada `update()` parsial yang tidak
mengirim `kartu_soal_id`, seluruh blok validasi kartu di atas **dilewati**, padahal
bank tetap menyimpan `kartu_soal_id` lama. Karena itu:

- update nama/kode/level memang tidak memicu validasi ulang (wajar),
- tetapi update `subject_id`, `exam_type_id`, `academic_year_id`, `academic_semester_id`,
  atau `teacher_id` (untuk admin/panitia) pada bank yang masih tertaut kartu juga tidak
  dicek terhadap kartu, sehingga peta bank dan kartu dapat menyimpang;
- mengirim `kartu_soal_id: null` melepaskan tautan tanpa rekonsiliasi TP butir yang
  sudah ada, dan setelah lepas seluruh gerbang kuota/TP bank hilang.

Selain itu `store()`/`update()` menerima `quota_config`, `total_questions`,
`total_displayed`, `status_soal`, `options_count` dari request; server hanya memaksa
`teacher_id` untuk non-staff, tidak menurunkan kuota dari kartu, dan tidak menolak
nilai counter/status dari klien
(`app/Http/Controllers/QuestionBankController.php:228-260`, `:322-361`;
`StoreQuestionBankRequest.php:156-161`). Untuk admin/panitia, pemeriksaan kepemilikan
kartu dan keberadaan TP juga dilewati, tetapi pemeriksaan `approved`, minimal item,
dan kecocokan mapel/jenis/periode tetap berlaku (`:87-107`, `:109`).

### 5.2 Dua sumber kuota

| Kebutuhan | Sumber data | Dipakai oleh |
|---|---|---|
| Menolak penambahan butir oleh guru | `Kartusoal::plannedCountsByType()` dari item kartu | `MenjagaBankSoal::quotaViolation()` (`app/Http/Controllers/Concerns/MenjagaBankSoal.php:123-155`) |
| Target total/jumlah butir per jenis bank | `question_banks.quota_config` (`jml_*`) | `QuestionBank::getPlannedQuotas()` / `getTotalTargetCount()` (`app/Models/QuestionBank.php:145-181`) |
| Target butir yang ditampilkan per kelompok | `question_banks.quota_config` (`tampil_*`) | `QuestionBank::targetTampil()`, `periksaKelengkapanTampil()` (`app/Models/QuestionBank.php:248-257`, `:301-335`) |

`quotaViolation()`:

- hanya berlaku jika `bank.kartu_soal_id` terisi **dan** user ber-role `guru`;
- memetakan `pgkk → pgk` lewat `Kartusoal::quotaKey()`
  (`app/Models/Kartusoal.php:246-253`);
- mengambil rencana dari item kartu, bukan dari `quota_config` bank;
- jika rencana bucket ≤ 0 → menolak ("belum memiliki item rencana");
- menolak bila jumlah butir tersimpan di bucket itu + permintaan > rencana.

Konsekuensi:

- `quota_config` bank bisa diisi angka berbeda dari rencana kartu; penegakan guru
  memakai rencana kartu, sedangkan status/tampil memakai `quota_config`. Bank yang
  dibuat manual via `store()` dengan `kartu_soal_id` tidak otomatis mendapat
  `quota_config` dari kartu. Tombol UI "Ambil Kuota dari Kartu Soal" hanya menyalin
  angka di browser ke input `quota_config`
  (`resources/views/cbt/banksoal/add.blade.php:302-303`, `:515-546`), dan server
  menerima nilai kiriman itu tanpa mencocokkannya dengan kartu. `generateBank()` memang
  mengisi `quota_config` dari jumlah item kartu
  (`app/Http/Controllers/KartusoalController.php:1688-1692`).
- Admin/panitia bebas melewati kuota.
- Jika bank dilepas dari kartu (`kartu_soal_id = null`) atau ditaut ke kartu yang
  direvisi setelah `cancelApproval`, kuota penegakan hilang/berubah tanpa rekonsiliasi
  butir atau `quota_config`.
- Kuota tidak diperiksa di semua jalur tulis (lihat matriks §6 dan F3).

### 5.3 Status selesai (`status_soal`) dan flag `tampilkan`

Ada dua cara berbeda menentukan "bank selesai":

1. **Jalur simpan butir manual/AI** (`saveSoalAjax`, `saveAiGenerated`):
   membandingkan jumlah soal (`total_questions` aktual) dengan
   `QuestionBank::getTotalTargetCount()`, yaitu jumlah `jml_*` di `quota_config`
   (`app/Http/Controllers/QuestionBankQuestionController.php:433-438`,
   `app/Http/Controllers/QuestionBankAiController.php:325-331`,
   `app/Models/QuestionBank.php:172-181`). `saveSoalAjax` hanya bisa menaikkan ke `1`,
   tidak pernah menurunkannya; `saveAiGenerated` mempertahankan nilai lama jika target
   belum terpenuhi.
2. **Jalur pilih butir tampil** (`saveTampilkan`):
   - memvalidasi semua id milik bank dan satu bucket jenis
     (`app/Http/Controllers/QuestionBankController.php:1095-1120`);
   - target per kelompok diambil dari `quota_config.tampil_*`
     (`:1126`, `QuestionBank::targetTampil()`);
   - bila target > 0, jumlah id terpilih harus **tepat** target dan tidak boleh
     melebihi butir tersimpan (`:1128-1140`);
   - bila target = 0, jumlah bebas;
   - proyeksi total tampil tidak boleh nol (`:1144-1154`);
   - menulis ulang `tampilkan` seluruh bucket lalu menandai pilihan `true` (`:1156-1166`);
   - menghitung `periksaKelengkapanTampil()`: `selesai` jika bank punya minimal satu
     soal dan setiap bucket dengan target `tampil_* > 0` memiliki jumlah tampil ≥ target
     (`app/Models/QuestionBank.php:301-335`).

Konsekuensi:

- Dua definisi "selesai" dapat bertabrakan: `status_soal = 1` bisa didapat dari
  pemenuhan `jml_*` walau belum ada pemilihan `tampilkan` sesuai `tampil_*`;
  sebaliknya `saveTampilkan()` dapat mengubah `status_soal` kembali ke `0`.
- `periksaKelengkapanTampil()` mengabaikan bucket bertarget `0` dan hanya menolak bila
  `tampil < target`, bukan bila `tampil > target`; bank yang semua bucket targetnya 0
  dapat dianggap selesai jika memiliki pertanyaan (dan `saveTampilkan` dapat memilih
  nol butir untuk bucket target 0 selama bucket lain membuat proyeksi tampil > 0).
- `status_soal`, `total_questions`, `total_displayed`, dan `quota_config` juga dapat
  diubah langsung lewat `update()` bank (lihat §5.1), sehingga penanda selesai tidak
  dapat dipercaya sebagai cerminan isi tanpa membaca ulang butir.

### 5.4 Generate bank dari kartu (`generateBank`)

Alur (`app/Http/Controllers/KartusoalController.php:1555-1719`):

1. Ambil kartu beserta `items.soal`; cek `canManageKartu`.
2. Guru wajib kartu `approved`; admin/panitia tidak (`:1566-1572`).
3. Kartu harus punya item; kode bank harus unik; tidak ada validasi nama/format khusus.
4. `teacher_id` bank: admin/panitia memakai `kartu.teacher_id` (fallback guru pembuat);
   guru memakai `user.teacher.id` (`:1601-1613`).
5. Setiap item diubah lewat `asQuestion()` (kisi-kisi menang atas soal tautan untuk
   `content`, `options`, `answer_key`; `difficulty`, `bloom_level`,
   `competency_target`, `tujuan_pembelajaran_id` mengambil kolom item lebih dulu lalu
   fallback ke soal — `app/Models/KartusoalItem.php:100-129`).
6. Item tanpa konten (setelah strip tag) dilewati; nomor diambil dari `item.nomor`
   dengan resolusi tabrakan naik ke nomor berikutnya (`:1635-1648`).
7. `Question::create()` menyalin `question_type`, isi, audio, opsi, kunci, bobot,
   kesulitan, bloom, `competency_target` (maks 255), dan
   `tujuan_pembelajaran_id` **tanpa validasi ulang TP** (`:1652-1667`).
8. Jika item belum punya `soal_id`, item ditautkan ke bank/soal baru (`:1669-1673`).
9. `quota_config` dan `total_displayed` diisi dari jumlah butir hasil salinan;
   `status_soal = 1` (`:1688-1692`). Karena semua soal baru default `tampilkan = true`,
   target `tampil_*` sama dengan hasil salinan.

Catatan: jalur ini tidak memvalidasi TP terhadap `tujuanValidForBank()` bank yang baru.
Pada kasus normal TP kartu cocok dengan peta kartu; tetapi guru dapat memiliki kartu
(`created_by`) yang `teacher_id`-nya berbeda dari guru pembuat bank, atau TP master
berstatus NULL lama, sehingga salinan TP bisa tidak memenuhi
`bank`/`teacher_id`/kondisi terkini.

### 5.5 Sinkronisasi bank ↔ kartu (`checkSyncStatus`, `syncKartu`)

`checkSyncStatus()` (`app/Http/Controllers/QuestionBankController.php:827-860`):

- Hanya membandingkan `kartu.items.count()` dengan `bank.questions.count()`.
- Tidak memeriksa nomor, tipe, isi, opsi, kunci, TP, atau `tampilkan`.
- Bank dengan jumlah butir sama tetapi tipe/isi/TP salah dilaporkan `kartu_synced = true`.
- Soft-deleted question tidak dihitung (relasi `questions()` memakai `SoftDeletes`),
  sedangkan item kartu tidak memakai SoftDeletes.

`syncKartu()` (`QuestionBankController.php:865-975`):

- Cek kepemilikan (`bankBerwenang`), ada tidaknya kartu, kunci jadwal aktif, dan
  deadline (deadline hanya menolak guru).
- Untuk setiap item:
  - `asQuestion()`; item tanpa konten dilewati dan dihitung `tanpa_isi`;
  - `Question::firstOrNew(['question_bank_id' => bank.id, 'number' => nomor])` — hanya
    nomor, **bukan tipe**;
  - jika nomor sudah ada (tipe apa pun), dilewati dan dihitung `sudah_ada`; soal lama
    tidak diperbarui;
  - jika belum ada, salin field dari `asQuestion()` termasuk
    `tujuan_pembelajaran_id` tanpa `tujuanValidForBank()`;
  - item tanpa `soal_id` ditautkan ke bank/soal (`:936-938`);
  - `bank.total_questions` di-increment sebanyak butir baru (`:943-945`).
- Tidak memperbarui `quota_config`, `total_displayed`, atau `status_soal`.
- Jika sebelumnya ada baris soft-deleted pada nomor yang sama, `firstOrNew` tidak
  menemukannya karena global scope SoftDeletes, lalu membuat baris baru dengan nomor
  sama (tidak ada unique index nomor).

### 5.6 Jalur tulis bank/butir lain dan gerbangnya

| Jalur | Fungsi | Cek pemilik | Kunci jadwal | Deadline | Kuota | Validasi TP | Perbarui status/counter |
|---|---|---|---|---|---|---|---|
| `QuestionBankQuestionController::saveSoalAjax()` | editor butir manual | ya (`bankBerwenang`) | ya | ya | ya untuk guru, hanya saat menambah/mengganti bucket | ya, hanya jika `tujuan_pembelajaran_id` dikirim > 0 | `total_questions` +1 saat create; `status_soal` hanya naik bila `jml_*` tercapai |
| `storeQuestion()` | API tambah butir | ya | ya | ya | ya (guru) | ya, hanya jika `tujuan_pembelajaran_id` dikirim > 0 | `total_questions` +1; **tidak** update `status_soal` |
| `deleteQuestion()` | hapus butir | ya (via bank) | ya | ya | — | — | `total_questions` -1 jika > 0; **tidak** hitung ulang `status_soal` |
| `QuestionBankAiController::saveAiGenerated()` | simpan hasil AI | ya | **tidak** | ya | ya untuk guru | ya, hanya jika `tujuan_pembelajaran_id` request > 0 | `total_questions` = jumlah aktual; `status_soal` hanya dipertahankan/dinaikkan, tidak diturunkan |
| `generateFromKartuItem()` | buat 1 butir dari item kartu (salinan/AI) | ya (bank + kepemilikan item untuk guru) | ya | ya | **tidak** | ya untuk TP efektif, tetapi fallback AI menulis TP item saja | `total_questions` +1; tidak update `status_soal`; tidak cek duplikat/nomor untuk cabang salinan |
| `paraphraseQuestion()` | parafrase butir ke bank (bisa bank lain milik sendiri) | ya untuk kedua bank | **tidak** | **tidak** | **tidak** | **tidak** (menyalin TP sumber) | `total_questions` +1; tidak update `status_soal` |
| `QuestionBankImportController::importQuestions()` | impor Word | ya (`canAccessBank`) | **tidak** | ya | **tidak** | butir impor selalu tanpa TP | reset bila `replace`, lalu increment |
| `restoreBackup()` | pulihkan bank dari JSON | untuk guru: bank baru atas nama sendiri; mapel harus diampu | — (bank baru) | — | **tidak** (`quota_config` disalin mentah) | hanya `integer,min:1`, tanpa `exists`/domain | `total_questions = count`; `quota_config` dari backup; `status_soal` default 0 |
| `copyBank()` | salin bank + butir | ya (`bankBerwenang` view) | **tidak** | — | **tidak** | menyalin TP/`kartu_soal_id` apa adanya | menyalin semua atribut bank dan butir |
| `generateAi()` | pratinjau AI | `bankBerwenangJikaAda` | — (tidak menyimpan) | — | — | tidak perlu (berbasis topik) | — |
| `generateSimilarAi()` | pratinjau AI dari soal | ya | — | — | — | — | memanggil `generateAi()`, tidak menyimpan |
| `improveDistractors()` / `validateQuestion()` | saran AI | ya | — | — | — | — | read-only |

Rujukan baris: `QuestionBankQuestionController.php:53-506` (`saveSoalAjax`), `:511-559`
(`storeQuestion`), `:564-598` (`deleteQuestion`); `QuestionBankAiController.php:167-344`
(`saveAiGenerated`), `:1246-1416` (`generateFromKartuItem`), `:1557-1634`
(`paraphraseQuestion`), `:477-494` (`generateSimilarAi`), `:1424-1485`, `:1490-1552`;
`QuestionBankImportController.php:60-202`; `QuestionBankController.php:474-598`
(`restoreBackup`), `:388-410` (`copyBank`).

---

## 6. Matriks gerbang per operasi bank

Legenda: ✓ = diperiksa; ✗ = tidak diperiksa; "guru" = hanya berlaku untuk role guru
(bukan admin/panitia).

| Operasi | Pemilik | Kartu approved / item | Kunci jadwal | Deadline | Kuota | TP bank | Konsistensi counter/status |
|---|---|---|---|---|---|---|---|
| `store()` bank | guru dipaksa `teacher_id` sendiri | ✓ jika `kartu_soal_id` dikirim | — | — | tidak ada | ✓ hanya guru | menerima `total_*`, `status_soal`, `quota_config` dari klien |
| `update()` bank | ✓ | ✓ **hanya jika `kartu_soal_id` dikirim** | ✓ | — | tidak ada | ✓ hanya guru, jika kartu dikirim | menerima `quota_config`/counter/status dari klien |
| `destroy()` / `bulkDelete()` | ✓ | — | ✓ | — | — | — | — |
| `copyBank()` | ✓ | tidak dicek ulang | ✗ | — | ✗ | menyalin | menyalin counter/status/`kartu_soal_id` |
| `restoreBackup()` | guru dipaksa pemilik; staff bebas | tidak ada tautan kartu | — | — | ✗ | ✗ (hanya integer ≥ 1) | `total_questions = count`; status default 0 |
| `syncKartu()` | ✓ | tidak cek approved (bank hanya butuh kartu ada) | ✓ | guru | ✗ | ✗ (salin mentah) | increment `total_questions`; tidak sentuh kuota/status |
| `saveTampilkan()` | ✓ | — | ✓ | guru | target `tampil_*` divalidasi tepat | — | set `tampilkan`; set `status_soal` dari `periksaKelengkapanTampil` |
| `saveSoalAjax()` | ✓ | — | ✓ | guru | ✓ guru | ✓ | increment; status hanya naik berdasarkan `jml_*` |
| `storeQuestion()` | ✓ | — | ✓ | guru | ✓ guru | ✓ | increment; tidak set status |
| `deleteQuestion()` | ✓ | — | ✓ | guru | — | — | decrement; tidak hitung ulang status/tampil |
| `saveAiGenerated()` | ✓ | — | **✗** | guru | ✓ guru | ✓ | set total aktual; status hanya naik/pertahankan |
| `generateFromKartuItem()` | ✓ + item | — | ✓ | guru | **✗** | ✓ (kecuali fallback AI) | increment; tidak set status |
| `paraphraseQuestion()` | ✓ | — | **✗** | **✗** | **✗** | **✗** | increment; tidak set status |
| `importQuestions()` | ✓ | — | **✗** | guru | **✗** | — (tidak mengisi TP) | reset/ increment; tidak set status |
| `generateBank()` | kartu | guru wajib approved; staff bebas | — | — | — (bank baru) | menyalin mentah | set kuota/total/status=1 |

Rujukan aturan bersama: `MenjagaBankSoal::isBankLockedBySchedule()` (`:22-27`),
`tolakLewatiDeadline()` (`:94-116`), `quotaViolation()` (`:123-155`),
`tujuanValidForBank()` (`:161-176`); rute semua berada di grup middleware
`auth, cbt.role:admin,guru,panitia` (`routes/cbt.php:593-648`, `:709-746`).

---

## 7. Temuan dan risiko logika bisnis

Diurutkan menurut dampak pada integritas rantai TP → kartu → bank. Semua adalah hasil
analisis kode statis, bukan hasil uji aplikasi berjalan.

### F1 — Tinggi: update parsial bank dapat memutus sinkronisasi peta dengan kartu

`StoreQuestionBankRequest::linkedKartu()` hanya membaca input `kartu_soal_id`
(`app/Http/Requests/QuestionBank/StoreQuestionBankRequest.php:131-136`). Saat
`QuestionBankController::update()` dipanggil tanpa `kartu_soal_id`, blok validasi kartu
(approved, kecocokan mapel/jenis ujian/tahun/semester, TP guru) dilewati
(`:60-129`), padahal relasi `kartu_soal_id` di bank tetap ada. `prepareForValidation()`
pun memakai `bankTersimpan()` sebagai sumber warisan tahun/semester, bukan kartu
(`:23-50`).

Dampak:

- bank tertaut dapat berubah mapel/jenis ujian/periode/`teacher_id` (admin) tanpa
  dicek terhadap kartu;
- TP butir yang sudah ada tidak direkonsiliasi terhadap peta baru;
- mengirim `kartu_soal_id: null` melepaskan bank tanpa mengubah/memvalidasi TP butir,
  dan menghilangkan kuota penegakan guru.

Saran: validasi selalu terhadap **kartu tersimpan** bila `kartu_soal_id` bank ada
(bukan hanya bila field dikirim), tolak perubahan peta/perubahan tautan bila butir
sudah ada dan TP-nya tidak lagi sah, serta lakukan rekonsiliasi eksplisit saat
link/unlink.

### F2 — Tinggi: dua sumber kuota dan field status/counter yang dikendalikan klien

Penegakan kuota guru membaca rencana item kartu lewat
`quotaViolation()` (`MenjagaBankSoal.php:123-155`), sedangkan target total/tampil dan
`status_soal` membaca `question_banks.quota_config`
(`QuestionBank.php:145-181`, `:248-257`, `:301-335`). `store()`/`update()` bank
menerima `quota_config`, `total_questions`, `total_displayed`, `status_soal` dari
request dan tidak menurunkannya dari kartu (`QuestionBankController.php:228-260`,
`:322-361`; `StoreQuestionBankRequest.php:156-161`).

Dampak: bank yang tertaut kartu dapat memiliki kuota tampil/status yang tidak
mencerminkan rencana kartu; guru/klien dapat mengubah angka ringkasan tanpa
mengubah butir; keputusan "bank selesai" dan "butir yang dikirim ke ujian" dapat
berbeda dari rencana kartu.

Saran: jadikan rencana kartu satu-satunya sumber kuota untuk bank tertaut (atau
turunkan `quota_config` secara server-side saat link/store/update), tolak field
counter/status dari klien non-staff, dan hitung ulang `total_questions` dari tabel
`questions`.

### F3 — Tinggi: kuota hanya ditegakkan sebagian

`quotaViolation()` hanya aktif untuk role `guru` dan hanya dipanggil di
`saveSoalAjax()`, `storeQuestion()`, `saveAiGenerated()` (dan tidak di semua tempat
lain). Jalur berikut dapat menambah butir melewati rencana kartu:

- `generateFromKartuItem()`: tidak memanggil `quotaViolation()`
  (`QuestionBankAiController.php:1246-1416`);
- `paraphraseQuestion()`: tidak memanggil kuota, kunci jadwal, deadline, atau validasi
  TP (`:1557-1634`);
- `QuestionBankImportController::importQuestions()`: tidak memanggil kuota atau kunci
  jadwal (`QuestionBankImportController.php:60-202`);
- `restoreBackup()`: tidak memeriksa kuota (`QuestionBankController.php:474-598`);
- `copyBank()`: menyalin bank yang tertaut kartu beserta `kartu_soal_id` dan seluruh
  butirnya tanpa memeriksa kuota (`:388-410`);
- admin/panitia memang dikecualikan oleh `quotaViolation()` (`MenjagaBankSoal.php:125`).

Dampak: rencana kartu tidak dapat dipercaya sebagai batas jumlah butir bank; laporan
kepatuhan kuota bisa lolos dari jalur impor/AI/salin.

Saran: pusatkan gerbang kuota di satu service yang dipanggil semua jalur penambahan
butir (termasuk impor, salin, restore, dan endpoint AI), atau dokumentasikan eksplisit
bahwa admin/panitia memang boleh melanggar kuota dan pastikan laporan membedakannya.

### F4 — Tinggi: kunci jadwal aktif dan deadline bocor di beberapa jalur AI/impor

`isBankLockedBySchedule()` hanya dipanggil di controller bank/butir untuk update,
hapus, editor, reorder, saveTampilkan, syncKartu, dan `generateFromKartuItem()`. Tidak
dipanggil di:

- `QuestionBankAiController::saveAiGenerated()` (`:167-344` — hanya deadline);
- `QuestionBankImportController::importQuestions()` (`:60-202` — hanya deadline);
- `QuestionBankAiController::paraphraseQuestion()` (`:1557-1634` — tidak keduanya);
- `QuestionBankController::copyBank()` (`:388-410` — tidak ada kunci jadwal).

Dampak: saat bank sedang dipakai jadwal ujian aktif (yang seharusnya mengunci isi),
pengguna yang lolos deadline (admin/panitia selalu lolos `tolakLewatiDeadline()`,
`MenjagaBankSoal.php:98`) masih dapat menambah/mengganti butir lewat simpan AI,
impor, parafrase, atau membuat salinan. Ini dapat mengubah bank yang sedang diujikan.

Saran: panggil `isBankLockedBySchedule()` di semua jalur yang menulis `Question` atau
relasinya, tanpa pengecualian role.

### F5 — Sedang: `syncKartu()`/`checkSyncStatus()` hanya berbasis nomor/jumlah

- `checkSyncStatus()` membandingkan jumlah item kartu dan jumlah soal bank saja
  (`QuestionBankController.php:845-847`).
- `syncKartu()` memakai `firstOrNew` dengan kunci `(question_bank_id, number)` tanpa
  tipe (`:909-912`), melewati nomor yang sudah ada tanpa memperbaiki tipe/isi/TP
  (`:916-920`), menyalin TP mentah tanpa `tujuanValidForBank()` (`:933`), serta tidak
  memperbarui `quota_config`, `total_displayed`, atau `status_soal` (`:943-945`).

Dampak: bank dapat dilaporkan tersinkron padahal butirnya berbeda isi/tipe/TP; item
kartu yang tipenya berbeda dari soal di nomor yang sama tidak akan pernah dibuat;
bank hasil sinkron dapat memiliki rencana tampil yang tidak cocok dengan isinya.
Soft-deleted question pada nomor yang sama juga tidak terdeteksi karena `firstOrNew`
mengikuti global SoftDeletes, sehingga baris baru bernomor sama bisa dibuat.

Saran: kunci sinkron berdasarkan `(bank, number, question_type)` atau id item, laporkan
perbedaan isi/TP sebagai konflik yang dapat ditindaklanjuti, panggil validasi TP, dan
setelah sinkron hitung ulang kuota/status dari komposisi aktual.

### F6 — Sedang: validasi TP tidak seragam antar jalur tulis/pemetaan

Semua gerbang yang ada:

- `addItem()`/`updateItem()` → `validasiTujuanButir()`: `bolehUntuk()` +
  keanggotaan `tujuanUntukKartu()` + konsistensi TP item vs TP soal
  (`KartusoalController.php:526-555`).
- `saveSoalAjax()`, `storeQuestion()`, `saveAiGenerated()`, `generateFromKartuItem()` →
  `tujuanValidForBank()` (`MenjagaBankSoal.php:161-176`).
- `KartusoalController::update()` (peta kartu berubah) → hanya `cocokUntuk()` untuk TP
  efektif item (`KartusoalController.php:330-362`), **tidak** memeriksa
  `dipakaiOleh(kartu.teacher_id)` maupun kecocokan `tingkat`; padahal `tujuanQuery()`
  dan gerbang item mensyaratkan keduanya (`KartusoalValidasiService.php:274-292`).
- `duplicate()` mengambil `tujuanIds` hanya dari kolom `item.tujuan_pembelajaran_id`
  (`KartusoalController.php:972`), tidak memasukkan TP dari soal tautan seperti
  `analisis()`/`asQuestion()`. Item yang TP-nya hanya ada di soal bank tautan akan
  kehilangan TP saat disalin sebagai blueprint (karena `bank_id`/`soal_id` dikosongkan,
  `:1006-1023`). Untuk admin/panitia, validasi kepemilikan TP juga dilewati (`:978-984`),
  dan filter TP di sini hanya `cocokUntuk()` (mapel/periode) ditambah `dipakaiOleh()`
  untuk non-staff, tanpa pencocokan `tingkat`.
- `generateBank()` dan `syncKartu()` menyalin `tujuan_pembelajaran_id` mentah tanpa
  memanggil `tujuanValidForBank()` (`:1666`, `QuestionBankController.php:933`).
- `restoreBackup()` hanya memvalidasi `integer,min:1` untuk `tujuan_pembelajaran_id`
  tanpa `exists`, mapel/periode, atau kepemilikan
  (`QuestionBankController.php:507`, `:578`).
- `paraphraseQuestion()` menyalin TP soal sumber ke bank target tanpa memeriksa apakah
  TP itu sah untuk mapel/periode/pemilik bank target
  (`QuestionBankAiController.php:1623`).
- `generateFromKartuItem()` memvalidasi TP efektif (item atau soal tautan) di awal
  (`:1270-1276`), tetapi cabang fallback AI hanya menulis
  `$item->tujuan_pembelajaran_id` (`:1401`), sehingga bila TP hanya ada di soal tautan,
  butir hasil fallback kehilangan TP.

Saran: panggil satu fungsi validasi TP yang sama (`tujuanValidForBank` atau
`validasiTujuanButir`) di semua jalur di atas; untuk `duplicate()`, hitung TP efektif
dari `asQuestion()`/soal tautan sebelum menyalin; untuk fallback AI gunakan TP efektif,
bukan kolom item mentah.

### F7 — Sedang: `status_soal` dan counter dapat menyimpang dari isi aktual

- `saveSoalAjax()` dan `saveAiGenerated()` memakai `getTotalTargetCount()` (`jml_*`),
  sedangkan `saveTampilkan()` memakai `tampil_*` (`QuestionBank.php:172-181` vs
  `:301-335`). Dua definisi "selesai" ini bisa menghasilkan status yang berbeda.
- `storeQuestion()` tidak memperbarui `status_soal`; `deleteQuestion()` hanya
  me-soft-delete butir dan menurunkan `total_questions` (jika > 0), tanpa menghitung
  ulang `status_soal` maupun memeriksa ulang `tampilkan` butir lain
  (`QuestionBankQuestionController.php:551-552`, `:589-592`).
- `saveAiGenerated()` tidak menurunkan `status_soal` ke 0 bila target tidak lagi
  terpenuhi (`QuestionBankAiController.php:326-331`); `generateFromKartuItem()` dan
  `paraphraseQuestion()` juga tidak menyentuh status.
- `periksaKelengkapanTampil()` mengabaikan bucket bertarget 0 dan hanya memeriksa
  `aktual >= target`, bukan apakah komposisi aktual masih sesuai rencana
  (`QuestionBank.php:313-331`). `saveTampilkan()` mengizinkan jumlah bebas untuk
  bucket target 0 (`QuestionBankController.php:1126-1140`).
- Nilai counter/status dapat ditulis langsung lewat `update()` bank.

Dampak: bank dapat ditandai selesai (`status_soal = 1`) saat butir yang benar-benar
ditampilkan belum memenuhi target atau setelah butir dihapus; sebaliknya bank yang
lengkap bisa berstatus 0 karena `quota_config` tidak diisi.

Saran: satu fungsi `segarkanStatusBank()` yang menghitung ulang `total_questions`,
komposisi per bucket, dan `status_soal` dari isi aktual + rencana `tampil_*`, dipanggil
di semua jalur mutasi; larang penulisan langsung field ringkasan dari klien.

### F8 — Sedang: impor Word dan restore backup melewati invarian relasi

`QuestionBankImportController::importQuestions()`:

- tidak memeriksa kunci jadwal aktif (hanya `tolakLewatiDeadline` guru,
  `:60-75`);
- tidak memeriksa kuota meskipun bank tertaut kartu;
- `Question::create($data)` tidak mengisi `tujuan_pembelajaran_id` (`:127-135`,
  `:185`), sehingga butir impor selalu tanpa TP;
- jika `replace = true`, seluruh soal lama di-soft-delete dan `total_questions` direset
  ke 0, lalu di-increment oleh jumlah butir baru (`:82-85`, `:190`);
- nomor diambil mentah dari kunci array `soal[jenis][nomor]` tanpa cek tabrakan dengan
  butir lama bila `replace = false`;
- tidak memperbarui `status_soal`/`quota_config`.

`restoreBackup()`:

- menerima `questions.*.tujuan_pembelajaran_id` sebagai integer polos tanpa validasi
  domain (`QuestionBankController.php:507`, `:578`);
- `validated()` membuang field yang tidak dicantumkan aturan, sehingga `parent_id`,
  `stimulus`, `tampilkan`, `display_order`, `interaction_*`, dan `kartu_soal_id` dari
  backup tidak dipulihkan (bandingkan aturan `:479-508` dengan `Question::create`
  `:566-579`);
- untuk guru hanya memaksa pemilik dan mapel yang diampu (`:523-541`), tanpa memeriksa
  TP mapel/periode atau kuota;
- `status_soal` tidak disetel (default 0) dan `total_questions` dihitung dari jumlah
  array (`:562`, `:582`).

Saran: gunakan service/action yang sama dengan `saveSoalAjax()`/`syncKartu()` untuk
setiap butir impor/restore (validasi TP, kuota, kunci jadwal, hitung ulang status),
sertakan field relasi yang diperlukan dalam aturan restore, dan validasi
`tujuan_pembelajaran_id` dengan `exists` + domain.

### F9 — Sedang: `copyBank()` menyalin relasi secara mentah

`QuestionBankController::copyBank()` (`:388-410`):

- `$bank->replicate()` menyalin `kartu_soal_id`, `teacher_id`, `quota_config`,
  `status_soal`, dan counter; bank salinan tetap dianggap tertaut ke kartu yang sama
  sehingga ikut terkena kuota rencana kartu tanpa pernah divalidasi terhadap kartu;
- kode baru `kode-COPY-xxxx` memakai 4 karakter terakhir `uniqid()` tanpa pengecekan
  bentrok unique maupun retry (`:394`);
- setiap `Question` direplikasi tanpa memetakan ulang `parent_id`; butir anak di bank
  salinan masih menunjuk induk di bank asli (`:398-402`);
- `tujuan_pembelajaran_id` dan `tampilkan` ikut tersalin apa adanya;
- tidak memeriksa kunci jadwal aktif.

Saran: putuskan apakah salinan harus melepas `kartu_soal_id` (dan menghitung ulang
kuota sendiri) atau mempertahankan tautan dengan validasi ulang; petakan ulang
`parent_id`; buat kode dengan retry/unique yang aman; hormati kunci jadwal.

### F10 — Rendah/Sedang: pemilik kartu vs pemilik TP/bank tidak selalu orang yang sama

`canManageKartu()` memakai `created_by` (`KartusoalController.php:52-54`), sedangkan
`tujuanUntukKartu()`/`tujuanQuery()` memakai `kartu.teacher_id`
(`KartusoalValidasiService.php:274-292`) dan `generateBank()` memaksa `bank.teacher_id`
= `user.teacher.id` untuk guru (`KartusoalController.php:1601-1604`). Jika
`created_by` seorang guru berbeda dari `kartu.teacher_id` (mis. kartu buatan admin
dengan guru pengampu lain, atau data lama), TP yang sah untuk kartu bisa tidak sah
untuk bank buatan guru tersebut, dan sebaliknya. `validasiTujuanButir()` juga
mengizinkan TP milik `kartu.teacher_id` atau master tanpa mengecek apakah user guru
adalah `kartu.teacher_id`.

Saran: tetapkan satu identitas kepemilikan (guru = `teacher_id` diselaraskan dengan
`created_by` saat pembuatan kartu), atau validasi konsistensi keduanya saat membuat/
menyimpan kartu dan bank.

---

## 8. Rekomendasi prioritas

> **Status: kelima rekomendasi sudah diimplementasikan** (lihat catatan status di
> bagian atas). Ringkasan bentuk perbaikannya:
>
> 1. **F1 & F4** — `StoreQuestionBankRequest::validasiPetaTerhadapKartuTersimpan()`
>    memvalidasi kartu tersimpan saat update parsial; `isBankLockedBySchedule()`
>    dipasang di `saveAiGenerated`, `importQuestions`, `paraphraseQuestion`,
>    `copyBank`, `generateFromKartuItem`, `syncKartu`.
> 2. **F2, F3, F7** — `quota_config`/`total_displayed` bank tertaut kartu diturunkan
>    dari `Kartusoal::quotaConfigFromItems()`; `quotaViolation()` berlaku untuk semua
>    role di semua jalur tambah butir (impor menghitung kuota per bucket dalam
>    transaksi); `QuestionBank::segarkanStatus()` menjadi satu-satunya penulis
>    `total_questions`/`status_soal` dari isi aktual + `periksaKelengkapanTampil()`.
> 3. **F6** — `MenjagaBankSoal::tujuanValidForBank()` dipakai di generateBank,
>    syncKartu, duplicate, paraphrase, restoreBackup, generateFromKartuItem,
>    saveAiGenerated, saveSoalAjax, storeQuestion; `KartusoalController::update()`
>    merekonsiliasi TP butir terhadap kartu ber-peta baru.
> 4. **F5** — `checkSyncStatus()`/`syncKartu()` memakai kunci `(nomor, bucket jenis)`,
>    melaporkan `nomor_kosong`/`isi_berbeda`, memulihkan baris soft-deleted, dan
>    memanggil `segarkanStatus()`.
> 5. **F8–F10** — impor/restore lewat gerbang yang sama (kunci jadwal, kuota, TP,
>    kartu approved); `restoreBackup` memulihkan `parent_id`/`tampilkan`/
>    `display_order` dan memetakan `parent_id` lama→baru; `copyBank` menurunkan
>    ulang kuota dari kartu, memetakan ulang `parent_id`, dan memakai kode unik
>    berefresh; guru tidak dapat menitipkan kartu ke guru lain dan bank hasil
>    generate/restore menjadi milik guru yang bertindak.

Rekomendasi asli (untuk catatan):

1. **Tutup F1 dan F4 lebih dulu**: validasi kartu tersimpan pada setiap update bank,
   dan panggil `isBankLockedBySchedule()` di semua jalur tulis butir (termasuk simpan
   AI, impor, parafrase, copy).
2. **Satukan kuota dan status (F2, F3, F7)**: turunkan `quota_config` dari kartu untuk
   bank tertaut, jadikan satu service penambah butir yang memeriksa kuota untuk semua
   role/jalur (atau catat pelanggaran admin secara eksplisit), dan satu fungsi
   segarkan status/kounter dari isi aktual + rencana tampil.
3. **Satukan validasi TP (F6)**: semua jalur yang menyalin/menulis
   `tujuan_pembelajaran_id` memakai `tujuanValidForBank()`/`validasiTujuanButir()`
   yang sama; perkuat rekonsiliasi `update()` header dan `duplicate()` agar memakai TP
   efektif.
4. **Perbaiki sinkronisasi (F5)**: jangan cocokkan hanya nomor; laporkan konflik
   tipe/isi/TP; hitung ulang kuota/status setelah sinkron.
5. **Rapikan impor/restore/copy (F8, F9)** melalui action yang sama dengan jalur
   manual, sertakan field relasi yang hilang, dan hindari tautan `parent_id`/kartu yang
   menggantung.

---

## 9. Keterlacakan aturan → kode

| Aturan / perilaku | Lokasi |
|---|---|
| Skema bank, kode unik, `kartu_soal_id`, `status_soal`, `quota_config` | `database/migrations/2026_10_22_000002_create_cbt_question_bank_tables.php:14-40`; `database/migrations/2026_10_25_000002_add_cbt_extended_fields_to_question_banks_and_questions.php:25-31` |
| Skema item kartu, nullable bank/soal, unique (kartu,bank,soal) | `database/migrations/2026_10_24_000003_create_cbt_kartu_soal_tables.php:34-40`; `database/migrations/2026_10_28_160000_restore_kartu_soal_item_blueprint.php:21-40` |
| View union TP/master CP & pelepasan FK TP | `database/migrations/2026_12_10_000001_create_tujuan_pembelajaran_table.php:149-170`; `app/Models/CapaianPembelajaran.php:46` |
| Flag `tampilkan` + index bank/tampilkan/nomor | `database/migrations/2026_11_02_000001_add_tampilkan_to_questions_table.php:24-35` |
| Kepemilikan kartu (`created_by`) | `app/Http/Controllers/KartusoalController.php:40-57` |
| Kepemilikan bank (`teacher_id`) | `app/Policies/QuestionBankPolicy.php:24-63`; `app/Models/QuestionBank.php:133-140` |
| TP cocok mapel/periode/aktif/approved | `app/Models/CapaianPembelajaran.php:187-242`, `:300-339` |
| TP efektif untuk kartu (owner + tingkat + dedup kode) | `app/Services/KartusoalValidasiService.php:188-210`, `:274-292` |
| Cakupan TP kartu | `app/Services/KartusoalValidasiService.php:39-59`, `:221-252` |
| Validasi TP butir kartu | `app/Http/Controllers/KartusoalController.php:526-555` |
| Transformasi item → soal efektif (`asQuestion`) | `app/Models/KartusoalItem.php:100-129` |
| Dual-write indikator item | `app/Models/KartusoalItem.php:47-59` |
| Inheritance & validasi bank ke kartu | `app/Http/Requests/QuestionBank/StoreQuestionBankRequest.php:23-50`, `:60-136`, `:138-163` |
| Update/link bank (termasuk bypass update parsial) | `app/Http/Controllers/QuestionBankController.php:228-260`, `:322-361` |
| Kuota guru dari item kartu | `app/Http/Controllers/Concerns/MenjagaBankSoal.php:123-155`; `app/Models/Kartusoal.php:229-253` |
| Kuota/target tampil bank | `app/Models/QuestionBank.php:145-181`, `:208-335` |
| Validasi TP bank | `app/Http/Controllers/Concerns/MenjagaBankSoal.php:161-176` |
| Simpan butir manual & status | `app/Http/Controllers/QuestionBankQuestionController.php:53-506`, `:511-559`, `:564-598` |
| Simpan hasil AI | `app/Http/Controllers/QuestionBankAiController.php:167-344` |
| Generate butir dari item kartu | `app/Http/Controllers/QuestionBankAiController.php:1246-1416` |
| Parafrase butir | `app/Http/Controllers/QuestionBankAiController.php:1557-1634` |
| Generate bank dari kartu | `app/Http/Controllers/KartusoalController.php:1555-1719` |
| Sinkronisasi kartu ↔ bank | `app/Http/Controllers/QuestionBankController.php:827-860`, `:865-975` |
| Pilih butir tampil / status selesai | `app/Http/Controllers/QuestionBankController.php:1064-1182`; `app/Models/QuestionBank.php:301-335` |
| Impor Word | `app/Http/Controllers/QuestionBankImportController.php:60-202` |
| Backup/restore bank | `app/Http/Controllers/QuestionBankController.php:474-598` |
| Copy bank | `app/Http/Controllers/QuestionBankController.php:388-410` |
| Duplikasi kartu | `app/Http/Controllers/KartusoalController.php:946-1044` |
| AI kartu dari TP & validasi cakupan | `app/Http/Controllers/KartusoalController.php:1743-1917`, `:1923-1989` |
| Middleware rute bank/kartu | `routes/cbt.php:593-648`, `:709-746` |
| Model butir soal (SoftDeletes, `tampilkan`, relasi TP) | `app/Models/Question.php:15-120` |

---

## 10. Sumber yang diperiksa

- Model: `CapaianPembelajaran`, `Kurikulum/TujuanPembelajaran`, `Kartusoal`,
  `KartusoalItem`, `QuestionBank`, `Question`
- Controller: `KartusoalController`, `QuestionBankController`,
  `QuestionBankQuestionController`, `QuestionBankAiController`,
  `QuestionBankImportController`, `Concerns/MenjagaBankSoal`
- Service & request: `KartusoalValidasiService`, `StoreQuestionBankRequest`,
  `StoreQuestionRequest`, `ImportQuestionsRequest`, `QuestionBankPolicy`
- Migrasi: tabel bank/soal, kartu/item, ekstensi kolom bank/soal, blueprint item,
  flag `tampilkan`, tabel TP + view union
- Rute: `routes/cbt.php`
- Dokumen pembanding: `docs/ANALISIS_LOGIKA_BISNIS_TP_KARTU_SOAL.md`,
  `docs/ANALISIS_ALUR_TP_KARTU_BANK_AI.md`

---

## 11. Ringkasan

Secara konsep, alur TP → Kartu Soal → Bank Soal sudah lengkap: TP menjadi dasar
kisi-kisi, item kartu menjadi blueprint butir bank, TP ikut tersalin ke butir, dan
kuota guru mengacu pada rencana item kartu. Namun secara implementasi, **invarian
utama hanya dijaga oleh sebagian jalur**:

- peta bank–kartu dapat menyimpang lewat update parsial;
- kuota memiliki dua sumber (rencana kartu vs `quota_config` bank) dan ditegakkan
  hanya di sebagian jalur/role;
- validasi TP tidak seragam di seluruh jalur salin/impor/AI/restore;
- status selesai dan counter dapat menyimpang dari isi karena dua definisi target
  dan beberapa jalur yang tidak menghitung ulang;
- kunci jadwal aktif belum dipasang di jalur simpan AI, impor, parafrase, dan copy.

Perbaikan yang paling mengangkat keandalan logika bisnis adalah **menyatukan gerbang**
(kepemilikan, kunci jadwal, kuota, validasi TP, dan penyegaran status) dalam satu
service bersama yang dipakai oleh semua jalur tulis, bukan menambah pemeriksaan
terpisah di tiap controller.
