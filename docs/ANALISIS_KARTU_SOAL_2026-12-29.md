# Analisis Mendalam Modul Kartu Soal

- **Tanggal analisis**: 29 Desember 2026
- **Cakupan**: analisis statis kode terkini + verifikasi perilaku lewat test suite yang ada.
- **Status**: laporan analisis; tidak ada perubahan kode aplikasi yang dilakukan.
- **Catatan**: nomor baris merujuk kondisi file saat analisis. Dokumen lama `docs/ANALISIS_MENDALAM_TP_KARTU_SOAL_BANK_SOAL.md` memiliki nomor baris usang dan beberapa klaim yang tidak lagi sesuai kode (lihat Bagian 8).

---

## 1. Ringkasan Eksekutif

Modul Kartu Soal sudah memiliki fondasi yang kuat: FormRequest dengan validasi periode, gerbang TP terpusat di `KartusoalValidasiService`, audit trail, soft delete, ekspor PDF/Word, integrasi bank soal, dan cakupan test yang cukup luas. Namun **workflow persetujuan belum benar-benar mengunci dokumen** dan **otorisasi antar-peran masih bocor di beberapa titik**. Dampak terbesarnya:

1. **Kartu berstatus `submitted` masih bisa diubah isinya** (item, urutan, generate AI) tanpa mengembalikan status ke draft — approver bisa menyetujui konten yang berbeda dari yang diajukan.
2. **Pemisahan tugas penyusun vs penyetuju tidak ditegakkan** — admin/panitia bisa menyetujui kartunya sendiri; `returnForRevision` bahkan bisa dipanggil guru pemilik.
3. **Admin bisa mengubah kartu `approved` tanpa membatalkan persetujuan**, sementara endpoint item justru memblokir admin; test yang mengharapkan `422` gagal.
4. **Bobot nilai bank hasil generate kartu berpotensi salah hitung** — `quotaConfigFromCounts()` memberi `bobot_* = 100` untuk setiap jenis yang hadir, sehingga semua jenis soal berbobot setara di `AgregasiNilaiService` (mis. 1 esai + 20 PG → esai 50% nilai).
5. **Gerbang approval `generateBank` bisa dilewati admin/panitia**, dan hapus paksa kartu memutus bank dari jadwal ujian aktif tanpa cek kunci.
6. **Endpoint AI tidak di-throttle** (termasuk `GET validate-coverage` yang memanggil Gemini) dan fallback template disajikan seolah hasil AI.
7. **Audit dan catatan revisi tidak lengkap** — `approval_note` tidak pernah ditulis, `updateItem` tidak tercatat di audit.
8. **Regresi test**: 5 test gagal di dua file, termasuk ekspektasi admin tidak boleh mengedit kartu approved dan tiga ekspektasi tampilan detail.

Prioritas perbaikan: **P0** kunci state machine & otorisasi workflow, bobot nilai, kebocoran error, throttle AI; **P1** integritas item/penomoran, konsistensi kepemilikan, cakupan TP, sinkronisasi bank; **P2** UI/test & kerapian.

---

## 2. Model Data & Siklus Hidup

### 2.1 Skema dan relasi inti

| Entitas | Poin penting |
|---|---|
| `cbt_kartu_soal` | `status` enum: `draft, submitted, approved, revision, rejected`; soft delete; `created_by`, `teacher_id`, `subject_id`, periode, `level`, `exam_type_id`, `submitted_at`, `approved_at`, `approval_note`. |
| `cbt_kartu_soal_item` | Blueprint kisi-kisi: `bank_id`/`soal_id` nullable (FK `nullOnDelete`), TP, nomor, materi, indikator, `butir_soal`, opsi/jawaban, `estimated_minutes`. Unique index `(kartu_soal_id, bank_id, soal_id)` — **tidak** mencakup `nomor` maupun baris blueprint murni (NULL ≠ NULL). |
| `cbt_kartu_soal_audit` | Tanpa soft delete; `waktu` diisi manual. |
| `question_banks.kartu_soal_id` | Satu kartu bisa dipakai banyak bank (multi-paket); `force` delete memutus relasi. |
| `v_cakupan_pembelajaran` | View TP untuk validasi `exists`; himpunan sah ditentukan `KartusoalValidasiService::tujuanQuery()` (aktif+approved, mapel/periode, guru pengampu/master, tingkat). |

### 2.2 Siklus hidup yang seharusnya vs sekarang

```
DRAFT ──submit──▶ SUBMITTED ──approve──▶ APPROVED ──cancel──▶ DRAFT
  ▲                    │
  │                    └─returnForRevision──▶ REVISION ──submit──▶ SUBMITTED
  └────────cancelApproval (dari submitted/approved)
```

Kenyataan di kode:

- Hanya `submitForApproval` yang punya guard status ketat (`draft|revision`, minimal 1 item, cakupan TP ≥ 70%).
- **Mutasi item dan update master hanya memblokir `approved`** (sebagian hanya untuk non-admin), tidak memblokir `submitted`.
- `rejected` ada di enum dan UI index, tetapi **tidak ada satu pun transisi yang mengisinya**.
- `approval_note` hanya dibaca UI, tidak pernah ditulis controller.

---

## 3. Temuan Gap

Label keparahan: **Kritis** = merusak kontrol inti/data; **Tinggi** = pelanggaran aturan bisnis/keamanan/akurasi nilai; **Sedang** = inkonsistensi/logika rapuh; **Rendah** = kualitas/UX/maintainability.

### A. Workflow Persetujuan

| ID | Keparahan | Temuan | Bukti |
|---|---|---|---|
| **WF-01** | Kritis | **Kartu `submitted` masih bisa diubah.** `update`, `addItem`, `updateItem`, `removeItem`, `bulkRemoveItems`, `reorder`, `autoReorder`, `cloneItem`, `generateItemsFromTp`, `generateIndikatorFromTp` hanya menolak `approved`. Status tidak kembali ke draft, tidak ada audit pembatalan pengajuan. | `KartusoalController.php:409-414, 674-679, 830-835, 970, 994, 1023-1028, 1174-1179, 1249-1254, 1944-1946, 2287` |
| **WF-02** | Kritis | **Pemisahan tugas palsu.** Komentar `approve()` menyatakan penyusun tidak boleh menyetujui kartunya sendiri, tetapi kode hanya mengecek role `admin/panitia`; `canManageKartu()` mengembalikan `true` untuk semua admin/panitia. Admin/panitia pembuat kartu bisa `submit` lalu `approve` sendiri. `workflowCheck.can_approve` juga tidak mengecek `created_by`. | `KartusoalController.php:50-60, 1368-1376, 1532-1533` |
| **WF-03** | Tinggi | **`returnForRevision` tanpa cek role peninjau.** Guru pemilik (`canManageKartu`) bisa mengembalikan kartu `submitted` miliknya ke `revision` — aksi yang seharusnya milik reviewer. `submitted_at` tidak dikosongkan. | `KartusoalController.php:1473-1503` |
| **WF-04** | Tinggi | **Admin mengedit kartu `approved` tanpa membatalkan persetujuan.** `update()` mengecualikan admin dari blokir `approved`, tetapi tidak mereset `status`/`approved_at` dan tidak meminta approval ulang. Bertentangan dengan endpoint item (blokir semua), `destroy` (blokir approved), `workflowCheck.can_edit=false`, dan test yang mengharapkan `422` untuk admin. | `KartusoalController.php:407-414, 518-520, 1535`; test `tests/Feature/KartusoalTest.php:201-205` (gagal) |
| **WF-05** | Sedang | **`approval_note` tidak pernah ditulis.** Approve/revisi/cancel hanya menyimpan `catatan` di audit; UI detail & index membaca `approval_note` untuk banner revisi sehingga catatan reviewer tidak pernah tampil. `cancelApproval` juga tidak membersihkan note; `approve` tidak membersihkan `submitted_at`. | `KartusoalController.php:1416-1422, 1457-1464, 1491-1496`; `resources/views/cbt/kartusoal/detail.blade.php` (banner revisi), `index.blade.php:292` |
| **WF-06** | Sedang | **Kartu kosong bisa disetujui.** `submit` mensyaratkan ≥1 item, tetapi `removeItem`/`bulkRemoveItems` diizinkan saat `submitted`, sehingga item bisa menjadi 0. `approve()` hanya memeriksa cakupan TP; jika `subject_id` kosong (kartu Umum) gerbang TP dilewati → kartu 0 item bisa `approved`. | `KartusoalController.php:1322-1327, 1396-1414`; `KartusoalValidasiService.php:231-233` |
| **WF-07** | Sedang | **Status `rejected` adalah state mati.** Ditawarkan sebagai filter dan badge di UI index, tetapi tidak ada transisi/aksi yang pernah menetapkan `rejected`. | `resources/views/cbt/kartusoal/index.blade.php:193, 288`; tidak ada di controller/model |
| **WF-08** | Rendah | **`workflowCheck` tidak sinkron dengan guard server.** `can_submit` hanya cek status + jumlah item, tidak cek gerbang cakupan TP; UI bisa menawarkan submit yang kemudian ditolak 422. `can_revise` true untuk siapa pun yang `canManage` (mencerminkan bug WF-03). | `KartusoalController.php:1530-1534` |
| **WF-09** | Sedang | **Ambang mutu hanya peringatan, bukan gerbang.** `MINIMAL_ITEM=5`, HOTS ≥30%, materi dominan ≤40% hanya menghasilkan `warnings`; `submit`/`approve` hanya menegakkan cakupan TP. Perlu keputusan bisnis: dijadikan gerbang atau diberi mekanisme kesadaran risiko. | `KartusoalValidasiService.php:128-160, 18-24`; `KartusoalController.php:1340-1351, 1405-1414` |

### B. Otorisasi & Kepemilikan

| ID | Keparahan | Temuan | Bukti |
|---|---|---|---|
| **OT-01** | Tinggi | **Guru tidak melihat kartu yang di-assign lewat `teacher_id`.** Index memfilter hanya `created_by = user.id`, sedangkan `canManageKartu()` dan view detail mengizinkan via `teacher_id`. Kartu "hilang" dari daftar tetapi bisa diakses lewat URL. Test ada yang justru mengunci perilaku lama. | `KartusoalController.php:143` vs `62-71`; `detail.blade.php:6-8`; test `KartusoalInteractiveTest.php:133-142` |
| **OT-02** | Tinggi | **`teacher_id` guru bisa `null` tanpa validasi.** `store()` memakai `$user?->teacher?->id`; guru tanpa record `Teacher` tetap bisa membuat kartu dengan `teacher_id=null` (kepemilikan efektif hanya `created_by`, TP query memakai guru null). Admin boleh memilih `teacher_id` mana pun yang ada di tabel `teachers`, tanpa cek akun aktif/role guru. | `KartusoalController.php:222-225, 231`; `StoreKartusoalRequest.php:61`; `KartusoalValidasiService.php:333-337`; `generateBank` gagal untuk kasus ini di `1729-1736` |
| **OT-03** | Sedang | **Penggantian guru pengampu (admin) tidak merekonsiliasi TP.** `$konteksBerubah` sengaja mengecualikan `teacher_id`. Setelah guru diganti, TP butir lama bisa tidak lagi sah untuk `tujuanUntukKartu()` (milik guru pengampu), tetapi tetap dihitung dalam cakupan karena `cakupan()` memasukkan TP tertaut di luar himpunan dasar ke penyebut & pembilang. Saat `generateBank`, TP tersebut dilepas diam-diam (hanya dicatat di audit). | `KartusoalController.php:434-440, 1802-1809`; `KartusoalValidasiService.php:200-215, 235-250` |
| **OT-04** | Sedang | **`duplicate()` menyalin `teacher_id` sumber tetapi `created_by` diisi user saat ini.** Untuk admin/panitia yang menduplikasi kartu milik guru, `created_by` dan `teacher_id` menunjuk orang berbeda (melanggar invarian F10 yang dikomentari di kode). Validasi periode hanya `exists` + selaras tahun/semester, tidak mengecek periode aktif. | `KartusoalController.php:1074-1101` |
| **OT-05** | Sedang | **Panitia diperlakukan setara admin untuk semua kartu.** `canManageKartu()` mengembalikan `true` untuk `admin` dan `panitia` tanpa memandang kepemilikan/status. Jika kebijakan hanya peninjau, panitia saat ini bisa mengedit/menghapus kartu draft siapa pun. Perlu konfirmasi kebijakan. | `KartusoalController.php:58-60` |
| **OT-06** | Sedang | **Tidak ada rate-limit pada endpoint AI/analisis**, termasuk `GET validate-coverage` yang memanggil Gemini (efek biaya pada request GET). Rute lain hanya memakai `auth, cbt.role`. | `routes/cbt.php:760-764`; `KartusoalController.php:2176-2185` |

### C. Integritas Item & Penomoran

| ID | Keparahan | Temuan | Bukti |
|---|---|---|---|
| **IT-01** | Tinggi | **`updateItem` bisa mengosongkan item total.** Validasi inline (bukan FormRequest); invariant "minimal indikator/butir/soal" hanya dicek di dalam blok `if ($request->has('bank_id') \|\| $request->has('soal_id'))`. Item blueprint murni yang dikirimi `indikator_soal:''` dan `butir_soal:''` lolos dan menjadi item kosong. `updateItem` juga tidak mencatat audit. | `KartusoalController.php:818-956` (cek invariant `855-892`, simpan `935-949`) |
| **IT-02** | Tinggi | **Pelanggaran unique `(kartu, bank, soal)` berujung 500.** `addItem` dan `updateItem` tidak mengecek bentrok sebelum insert/save; hanya `cloneItem` yang mengecek manual (1187-1197). Menautkan soal yang sudah ada di kartu yang sama memicu QueryException. | `KartusoalController.php:723-740, 855-892`; migrasi `2026_10_24_000003_create_cbt_kartu_soal_tables.php` |
| **IT-03** | Tinggi | **Keunikan `nomor` hanya di level aplikasi, rawan race.** `nomorTerpakai()` adalah check-then-act tanpa transaksi/lock; DB tidak punya unique index `(kartu_soal_id, nomor)` (komentar kode mengakui). `reorder()` menerima daftar item/nomor arbitrer tanpa memastikan seluruh item tercakup, tanpa cek duplikat/gap, dan item milik kartu lain diabaikan diam-diam. `cloneItem` memakai `max(nomor)+1`; `generateItemsFromTp` menghitung `nextNomor` sekali tanpa transaksi/lock. | `KartusoalController.php:714-721, 786-793, 922-933, 1012-1050, 1205, 2097-2101` |
| **IT-04** | Sedang | **Tautan soal tanpa bank bisa tersimpan.** Jika `soal_id` dikirim tanpa `bank_id` dan bank sumber sudah soft-deleted, `$soal->questionBank` null → `bank_id = null` sementara `soal_id` terisi. Unique index tidak melindungi baris dengan bank NULL; relasi kartu→bank menjadi tidak konsisten. | `KartusoalController.php:681-698, 723-726` |
| **IT-05** | Sedang | **Field nullable tidak bisa dikosongkan lewat `update()`.** `subject_id`, `academic_year_id`, `academic_semester_id`, `exam_type_id` memakai `?: $kartu->...`, sehingga kartu tidak bisa dikembalikan ke "Umum" atau dikosongkan jenis ujiannya. `StoreKartusoalRequest::prepareForValidation` mengisi ulang periode kosong dari kartu/AppSetting. Sebaliknya `level` memakai `input('level', ...)` sehingga bisa dikosongkan — semantik tidak konsisten. | `KartusoalController.php:421-424, 478-483`; `StoreKartusoalRequest.php:26-36` |
| **IT-06** | Rendah | **`paketRows()` fallback berdasarkan `nomor`.** Saat satu kartu dipakai beberapa bank, item milik bank lain dengan nomor sama bisa dipakai sebagai metadata (TP/indikator/materi) untuk soal paket ini. Disengaja menurut komentar, tetapi rawan salah metadata di cetak paket. | `Kartusoal.php:179-203` (khusus 184, 191) |

### D. Audit Trail

| ID | Keparahan | Temuan | Bukti |
|---|---|---|---|
| **AU-01** | Sedang | **Audit tidak lengkap.** `updateItem` tanpa audit; `update` hanya pesan generik tanpa diff before/after; `reorder` tidak mencatat urutan lama/baru; `bulkRemoveItems` hanya jumlah; tidak ada audit untuk cetak/unduh/lihat. | `KartusoalController.php:487, 818-956, 1004, 1044` |
| **AU-02** | Rendah | **Soft delete menyisakan item & audit tanpa jalur restore.** Tidak ada rute restore/purge; `sync_uuid` lookup memakai `firstOrFail` tanpa jaminan unik di level aplikasi. | `KartusoalController.php:504-509, 541, 601` |

### E. Generate Bank, Sinkronisasi, Ekspor & AI

| ID | Keparahan | Temuan | Bukti |
|---|---|---|---|
| **BK-01** | Tinggi | **Gerbang approval `generateBank` dilewati admin/panitia.** Guru wajib kartu `approved`; admin/panitia boleh dari `draft/revision/submitted`. Tidak ada batas/persetujuan ulang saat kartu yang sudah approved kemudian ditautkan ke bank baru. | `KartusoalController.php:1689-1695, 1837-1840` |
| **BK-02** | Tinggi | **Race kode bank + kebocoran pesan error internal.** Cek `code` unik (termasuk trashed) lalu create dalam transaksi tanpa lock; default `BANK-YmdHis` bisa bentrok dalam detik yang sama. `bank_kode`, `bank_nama`, `subtes_code` tidak divalidasi panjang/format. Blok `catch` mengembalikan `$e->getMessage()` ke klien (potensi bocor SQL/informasi internal), sama seperti di `syncKartu`. | `KartusoalController.php:1704-1717, 1738-1750, 1907-1911`; `QuestionBankController.php:1371-1377` |
| **BK-03** | Tinggi | **Dedup konten mengabaikan TP.** Hash hanya `jenis + konten ternormalisasi`; dua butir dengan isi sama untuk TP berbeda akan dilewati salah satu. Nomor yang sudah terpakai digeser diam-diam (divergen dari penomoran kartu). Item yang sudah tertaut soal dari bank lain tetap `soal_id`-nya (tidak ditautkan ke bank baru), sehingga butir bank baru tidak punya item kartu yang cocok → cetak paket jatuh ke fallback nomor dan status sinkron bisa menyesatkan. | `KartusoalController.php:1791-1815, 1836-1840` |
| **BK-04** | Tinggi | **Force delete memutus bank tanpa cek kunci jadwal ujian.** `destroy`/`bulkDestroy` dengan `force` langsung `update(['kartu_soal_id' => null])` tanpa `QuestionBankPolicy::terkunci()` (padahal `syncKartu` dan `reorderQuestions` memakainya). Tidak transaksional: jika delete gagal, relasi bank sudah terlanjur diputus. `bulkDestroy` selalu `success: true` walau 0 kartu terhapus. | `KartusoalController.php:522-543, 579-614`; `QuestionBankController.php:1199-1204`; `MenjagaBankSoal.php:26-29` |
| **BK-05** | Tinggi | **AI generate: fallback senyap, cap 60 vs janji per-TP, non-transaksional.** Jika API key kosong / Gemini gagal / JSON tidak valid, sistem diam-diam membuat template dan tetap merespons "Berhasil generate ... via AI". `jumlah_per_tp × jumlah TP` dipotong ke 60 padahal prompt menuntut tiap TP tepat N butir → distribusi meleset. `tp_kode` tak dikenal jatuh ke round-robin sehingga TP bisa salah taut. Penulisan item di loop tanpa transaksi. | `KartusoalController.php:1981-1988, 2015-2016, 2067-2084, 2100-2146` |
| **BK-06** | Sedang | **`syncKartu` tidak memeriksa status kartu dan tidak memperbarui butir tertaut.** Hanya cek kunci jadwal & deadline; item dari kartu draft/revisi tetap bisa dibuatkan butir bank. Item yang `soal_id`-nya masih hidup di bank langsung dilewati, jadi perubahan kisi-kisi pasca-taut tidak pernah tersinkron (hanya dilaporkan konflik oleh `checkSyncStatus`), dan tidak ada audit di sisi kartu. | `QuestionBankController.php:1187-1208, 1246-1256, 1343-1377` |
| **BK-07** | Rendah | **Pemetaan cetak kartu dari bank memakai fallback berlapis** (`soal_id` → `tipe_nomor` → urutan ordinal). Bila bank memuat soal yang tidak berasal dari item kartu, metadata kisi-kisi bisa tidak akurat. Cetak/unduh juga tanpa audit. | `QuestionBankController.php:1648-1705` |

### F. Dampak ke Nilai (Integrasi Bank → Ujian)

| ID | Keparahan | Temuan | Bukti |
|---|---|---|---|
| **NL-01** | Tinggi | **`quota_config` hasil generate kartu membobot semua jenis yang hadir secara sama.** `quotaConfigFromCounts()` menetapkan `bobot_* = 100` untuk setiap jenis dengan jumlah > 0. `AgregasiNilaiService` membaca `quota_config` mentah dan menormalkan terhadap total bobot jenis, sehingga komposisi nilai mengikuti "jenis yang hadir" (50:50 untuk dua jenis), bukan proporsi jumlah/bobot butir. Contoh: 1 esai + 20 PG → esai menyumbang 50% nilai. Padahal dokumentasi `AgregasiNilaiService` menyatakan bila semua bobot jenis 0, agregasi jatuh ke bobot per butir (`questions.weight`). | `Kartusoal.php:259-279`; `AgregasiNilaiService.php:11-23, 117-149, 182-200`; dipakai di `KartusoalController.php:1861-1864` |

### G. Validasi TP & Cakupan

| ID | Keparahan | Temuan | Bukti |
|---|---|---|---|
| **TP-01** | Sedang | **TP tidak sah tetap dihitung dalam cakupan.** `cakupan()` memakai `tujuanUntukKartu($kartu, $tertaut)` yang menyertakan TP tertaut di luar himpunan dasar ke penyebut dan pembilang. TP nonaktif/belum approved/milik guru lain/di luar periode tetap dihitung "tercover", sehingga gerbang 70% bisa lolos dengan TP tidak sah. | `KartusoalValidasiService.php:194-215, 227-258` |
| **TP-02** | Sedang | **TP warisan dari soal bank tidak divalidasi terhadap konteks kartu saat ditaut.** `validasiTujuanButir()` hanya memeriksa `$dipilih`; `$efektif` yang diwarisi dari soal tidak diuji terhadap mapel/periode/guru/tingkat kartu (hanya cek kesamaan dengan TP soal). Ini membuka jalur TP "di luar dasar" yang lalu dihitung oleh TP-01. | `KartusoalController.php:632-660, 707-712` |
| **TP-03** | Rendah | **`fase_mismatch` tidak memakai TP efektif.** Hanya memeriksa `$item->tujuanPembelajaran`, padahal analisis lain (HOTS, cakupan) memakai fallback `$item->soal->tujuanPembelajaran`. Mismatch lewat soal tertaut tidak terhitung. | `KartusoalValidasiService.php:95-104` vs `50-53, 89-92` |

### H. UI & Test

| ID | Keparahan | Temuan | Bukti |
|---|---|---|---|
| **UI-01** | Sedang | **Regresi tampilan detail:** test mengharapkan teks `Cakupan TP 100%`, `beda dari tujuan soal bank`, dan `Kartu soal ini belum memiliki mapel`, tetapi view tidak lagi menampilkannya. | `tests/Feature/KartusoalTujuanIntegrasiTest.php:644-690` (3 test gagal) |
| **UI-02** | Sedang | **Ekspektasi test vs kode tidak selaras** untuk admin mengedit kartu approved (`422` diharapkan, `200` diterima). Selain itu test "detail view exposes duplicate, clone, and auto reorder controls" gagal — perlu investigasi. | `tests/Feature/KartusoalTest.php:201-205, 613-640` |
| **UI-03** | Rendah | **Test index guru mengunci perilaku filter `created_by` saja**, bertentangan dengan `canManageKartu()` yang kini juga mengenali `teacher_id`. Test perlu diubah bersamaan dengan perbaikan OT-01. | `KartusoalInteractiveTest.php:133-142` |

---

## 4. Yang Sudah Baik / Sudah Ditutup

- FormRequest `StoreKartusoalRequest` sudah memvalidasi `PeriodeSelaras` dan membatasi guru ke mapel yang diampu; `StoreKartusoalItemRequest` mensyaratkan minimal salah satu dari soal/butir/indikator serta `tujuan_pembelajaran_id` ada di `v_cakupan_pembelajaran`.
- Gerbang TP terpusat: `tujuanQuery()`, `tujuanUntukKartu()`, `validasiTujuanButir()`, `generateItemsFromTp`, `duplicate()` memakai definisi himpunan yang sama; siswa/soal tertaut dicek TP-nya sama.
- `canManageKartu()` sudah mengenali `created_by` **dan** `teacher_id` (dokumen lama yang menyebut hanya `created_by` sudah usang).
- `canUseBankMaterial()` mencegah menautkan bank/soal yang tidak terlihat oleh user (`QuestionBank::dapatDilihat`).
- `syncKartu` dan `reorderQuestions` di bank sudah memeriksa bank terkunci jadwal dan deadline pengisian; `syncKartu` idempoten lewat `soal_id`/hash konten dan memulihkan baris soft-deleted.
- Audit tersedia untuk CREATE/UPDATE/DELETE/ADD/REMOVE/REORDER/DUPLICATE/CLONE/AUTO_REORDER/SUBMIT/APPROVE/CANCEL/REVISION/GENERATE_BANK/GENERATE_ITEMS_AI, dan sudah ada `KartusoalAudit`.
- Ekspor PDF (DomPDF), Word (PhpWord), dan cetak paket sudah berfungsi; test `KartusoalInteractiveTest`, `KartusoalRelasiGerbangTest`, `KartusoalBankRelasiTest` lulus.
- Test integrasi TP (`KartusoalTujuanIntegrasiTest`) cukup kaya untuk aturan lintas mapel/periode/kepemilikan/tingkat/inheritensi TP.

---

## 5. Rekomendasi Perbaikan Berprioritas

### P0 — Wajib sebelum modul dianggap aman

1. **State machine & guard terpusat** (mis. `KartusoalWorkflowService` atau policy):
   - Transisi sah: `draft|revision → submitted`, `submitted → approved|revision|draft`, `approved → draft` (via `cancelApproval`).
   - Semua mutasi isi/master **hanya boleh saat `draft|revision`**; hapus pengecualian admin pada `update()`; selaraskan `workflowCheck.can_edit`, `destroy`, dan test `KartusoalTest.php:201-205`.
   - Saat `revision` dan `approve`, kosongkan `submitted_at` (simpan `approved_at`).
2. **Otorisasi aksi peninjau & pemisahan tugas**:
   - `approve`, `cancelApproval`, `returnForRevision` wajib role peninjau (`admin/panitia`); tolak `approve` jika `created_by === user.id` atau user adalah guru pengampu kartu.
   - `workflowCheck.can_approve` memakai aturan yang sama; `returnForRevision` hanya peninjau.
   - Tulis `approval_note` di `returnForRevision`/`approve`/`cancelApproval` (dan bersihkan saat transisi), tampilkan di detail/index.
3. **Tutup celah `approve()` kartu kosong**: cek `items()->count() > 0`; blokir penghapusan item saat `submitted`.
4. **Perbaiki bobot nilai (NL-01)**: jangan isi `bobot_* = 100` seragam. Pilihan: (a) set 0 agar fallback ke `questions.weight`, atau (b) hitung bobot proporsional yang berjumlah 100. Tambahkan test `AgregasiNilaiService` untuk bank campuran.
5. **Tutup bypass & kebocoran jalur bank**:
   - `generateBank` wajibkan status `approved` untuk semua peran, atau override beralasan + audit khusus.
   - Validasi `bank_kode`/`bank_nama`/`subtes_code`; tangani unique violation menjadi 409; default kode tidak hanya berbasis detik.
   - Ganti respons `catch` yang memuat `$e->getMessage()` dengan pesan generik + `Log::error`.
   - `destroy`/`bulkDestroy` mode `force`: tolak jika bank terkunci jadwal aktif, bungkus transaksi, dan `success: false` bila 0 terhapus.
6. **Amankan endpoint AI**:
   - Tambahkan `throttle` per user untuk endpoint AI; ubah `validate-coverage` menjadi POST atau pisahkan analisis lokal dari saran AI.
   - Bedakan respons AI vs fallback template; jangan klaim "via AI" saat fallback; jangan potong diam-diam; validasi `tp_kode` ketat; bungkus pembuatan item dalam transaksi.

### P1 — Integritas data & konsistensi

7. **Index guru**: filter `created_by = user.id OR teacher_id = user.teacher.id`; perbarui test `KartusoalInteractiveTest.php:133-142`.
8. **Kepemilikan guru**: `store()` validasi guru punya record `Teacher`; `teacher_id` admin divalidasi ke guru aktif; putuskan rekonsiliasi TP saat guru diganti; tampilkan peringatan TP dilepas saat `generateBank`.
9. **Item**: `updateItem` memakai FormRequest/aturan setara; invariant minimal konten di luar cabang `bank_id/soal_id`; cek bentrok `(kartu, bank, soal)` ramah; pertimbangkan unique index `(kartu_soal_id, nomor)` + `reorder` dua fase; transaksi/lock untuk `cloneItem`/`autoReorder`/`generateItems`; field nullable bisa dikosongkan eksplisit.
10. **Cakupan TP**: hitung TP tidak sah terpisah dan jangan masukkan ke pembilang/penyebut, atau blokir submit/approve bila ada; validasi TP warisan dari soal bank; `fase_mismatch` pakai TP efektif.
11. **Sinkronisasi bank**: `syncKartu` cek status kartu dan kecocokan `bank_id`; definisikan arah sinkron & resolusi konflik; audit di kartu; hilangkan kebocoran `$e->getMessage()`.
12. **Audit**: catat `updateItem`; diff before/after pada `update`; urutan lama/baru pada `reorder`.

### P2 — Kerapian & UX

13. Putuskan nasib status `rejected` (implementasikan transisi + catatan, atau hapus dari enum/UI).
14. Perbaiki `paketRows()` dan pemetaan cetak bank: cocokkan `(bank_id, soal_id)` dulu, fallback terbatas.
15. Perbaiki tampilan detail yang diuji atau perbarui test secara sadar.
16. Ekstrak guard berulang ke service/policy; tambahkan test matriks `status × role × aksi`.

---

## 6. Matriks Aturan → Kode → Status

| Aturan bisnis yang diharapkan | Implementasi saat ini | Status |
|---|---|---|
| Kartu hanya bisa diedit saat `draft/revision` | `update` hanya blokir approved non-admin; endpoint item hanya blokir approved | ❌ Bocor (WF-01/04) |
| `submitted` terkunci sampai keputusan peninjau | Tidak ada guard `submitted` di mutasi item | ❌ |
| Penyusun tidak menyetujui kartu sendiri | Hanya cek role; tidak cek `created_by`/`teacher_id` | ❌ (WF-02) |
| Revisi/penolakan hanya oleh peninjau | `returnForRevision` tanpa cek role; `rejected` tidak pernah tercapai | ❌ (WF-03/07) |
| Catatan peninjau tersimpan & tampil | `approval_note` tidak pernah ditulis | ❌ (WF-05) |
| Submit butuh item & cakupan TP ≥ 70% | Ada di `submitForApproval`; `approve` tidak cek item; `workflowCheck` tidak cek cakupan | ⚠️ Sebagian |
| TP butir sesuai mapel/periode/guru/tingkat | Ada untuk TP yang dipilih & konteks berubah; TP warisan & perubahan guru tidak tervalidasi | ⚠️ Sebagian (OT-03, TP-02) |
| Guru hanya mengelola & melihat kartunya | `canManage` via `created_by`/`teacher_id`; index hanya `created_by` | ⚠️ Sebagian (OT-01) |
| Nomor butir unik per kartu | Cek aplikasi tanpa unique DB/transaksi; reorder bebas | ⚠️ Rapuh (IT-03) |
| Satu soal hanya sekali per kartu | Unique DB ada, tetapi aplikasi tidak mengecek ramah → 500 | ⚠️ (IT-02) |
| Bank hanya dari kartu approved | Guru ya; admin/panitia bisa bypass | ❌ (BK-01) |
| Bank terkunci jadwal tidak bisa diubah | Dicek di `syncKartu`/`reorderQuestions`; tidak dicek di force delete kartu | ⚠️ (BK-04) |
| Nilai mengikuti bobot jenis/butir | `bobot_* = 100` seragam per jenis hadir | ❌ (NL-01) |
| Audit semua perubahan | `updateItem` tidak diaudit; update/reorder tanpa diff | ⚠️ (AU-01) |

---

## 7. Hasil Verifikasi Test Saat Ini

Dijalankan 5 file test Kartu Soal:

| File | Hasil |
|---|---|
| `KartusoalInteractiveTest.php` | PASS |
| `KartusoalRelasiGerbangTest.php` | PASS |
| `KartusoalBankRelasiTest.php` | PASS |
| `KartusoalTest.php` | FAIL — `approved kartu cannot be edited or items changed` (expected 422, got 200 untuk admin); `detail view exposes duplicate, clone, and auto reorder controls` |
| `KartusoalTujuanIntegrasiTest.php` | FAIL — 3 test tampilan detail: `Cakupan TP 100%` (baris 647), `beda dari tujuan soal bank` (674), `Kartu soal ini belum memiliki mapel` (690) |

Kegagalan ini konsisten dengan temuan WF-04 dan UI-01/UI-02, dan menunjukkan bahwa sebagian kontrak tampilan/otorisasi sudah tidak sinkron dengan kode terkini.

---

## 8. Catatan Dokumen Lama

`docs/ANALISIS_MENDALAM_TP_KARTU_SOAL_BANK_SOAL.md` sudah tidak sepenuhnya akurat: nomor barisnya usang, klaim bahwa `canManageKartu()` hanya memakai `created_by` tidak lagi benar (kini juga `teacher_id`), dan beberapa rekomendasi yang ditandai "sudah diimplementasikan" masih menyisakan celah seperti diuraikan di atas. Jangan menyalin status "selesai" dari dokumen tersebut tanpa verifikasi ulang terhadap kode.

---

### Lampiran: File Kunci yang Ditinjau

- `app/Http/Controllers/KartusoalController.php` (2419 baris)
- `app/Http/Controllers/QuestionBankController.php` (`syncKartu`, `checkSyncStatus`, `cetakKartuSoal`)
- `app/Http/Controllers/Concerns/MenjagaBankSoal.php`
- `app/Services/KartusoalValidasiService.php`, `app/Services/KartusoalExportService.php`, `app/Services/AgregasiNilaiService.php`
- `app/Models/Kartusoal.php`, `KartusoalItem.php`, `KartusoalAudit.php`, `IndikatorSoal.php`
- `app/Http/Requests/QuestionBank/StoreKartusoalRequest.php`, `StoreKartusoalItemRequest.php`, `KartusoalActionRequest.php`
- `app/Http/Middleware/CbtRoleMiddleware.php`, `app/Rules/PeriodeSelaras.php`
- `routes/cbt.php:722-767`, `routes/web.php:145-155`
- Migrasi kartu soal & TP (`2026_10_24_000003`, `2026_10_28_140000`, `2026_10_28_160000`, `2026_12_10_000001`)
- `resources/views/cbt/kartusoal/{index,form,detail,print_pdf*,_print_butir}.blade.php`
- `tests/Feature/Kartusoal*.php`
