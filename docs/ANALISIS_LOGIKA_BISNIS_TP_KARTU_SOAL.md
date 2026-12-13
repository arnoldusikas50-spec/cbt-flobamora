# Analisis Logika Bisnis & Relasi: Tujuan Pembelajaran ↔ Kartu Soal

Dokumen ini memetakan **apa yang sebenarnya dilakukan kode** antara Tujuan Pembelajaran
(TP) dan Kartu Soal (kisi-kisi), bukan rencana. Semua pernyataan di bawah dapat
ditelusuri ke berkas yang disebut pada §8.

Cakupan: entitas, relasi, aturan gerbang tulis/baca, mesin status, validasi mutu,
serta celah logika yang ditemukan.

---

## 1. Model data dan relasi

### 1.1 Dua tabel fisik, satu jalur baca

| Peran baris | Tabel fisik | Penanda |
|---|---|---|
| Master CP sekolah | `capaian_pembelajaran` | `teacher_id IS NULL` |
| TP milik guru | `tujuan_pembelajaran` | `teacher_id` terisi |

Keduanya dibaca lewat **VIEW union** `v_cakupan_pembelajaran`. Karena itu:

- `CapaianPembelajaran` memakai `$table = 'v_cakupan_pembelajaran'` dan **tanpa global
  scope**. Menambahkan `whereNotNull('teacher_id')` memutus ±541 rujukan lama ke baris
  master (kartu item, butir soal, nilai).
- `TujuanPembelajaran` memakai tabel fisik `tujuan_pembelajaran`; hanya berisi TP.
- Penyaringan peran bersifat **eksplisit** lewat scope: `master()`, `milik()`,
  `dipakaiOleh()`, `cocokUntuk()`, `berlakuPada()`, `tp()`, `milikGuru()`, `aktif()`.

Konsekuensi desain: tidak ada satu pun FK database yang menjamin TP yang dirujuk
kartu soal masih aktif, masih disetujui, atau cocok mapel/periode. Semua jaminan itu
ada di lapisan aplikasi. Ini sumber utama risiko di §7.

### 1.2 Relasi kartu soal

```
Kartusoal (cbt_kartu_soal)
  subject_id, teacher_id, level, academic_year_id, academic_semester_id,
  exam_type_id, created_by, status, submitted_at, approved_at, approval_note
    │ 1..N
    ├── KartusoalItem (cbt_kartu_soal_item)
    │     nomor, bank_id?, soal_id?, question_type, tujuan_pembelajaran_id?,
    │     materi, indikator_soal, level_kognitif, tingkat_kesulitan,
    │     butir_soal, opsi_json, jawaban_benar_json, pembahasan,
    │     indikator_soal_id  ← dual-write entitas indikator (fase 6)
    │        │
    │        └─ tujuan_pembelajaran_id  ──► v_cakupan_pembelajaran (TP atau master CP)
    │        └─ soal_id ──► Question.tujuan_pembelajaran_id (TP butir bank)
    │
    ├── KartusoalAudit (create/update/delete item, submit, approve, generate bank)
    └── QuestionBank (kartu_soal_id)  ← bank hasil generate / bank yang menaut
             └── Question[] (tujuan_pembelajaran_id ikut disalin)
```

Kardinalitas penting:

- Satu TP boleh dipakai **banyak** item dan banyak bank.
- Satu item menunjuk **paling banyak satu** TP (`tujuan_pembelajaran_id`).
- Item boleh **blueprint murni** (tanpa `bank_id`/`soal_id`), jadi TP pada item tidak
  bergantung pada bank soal.
- Bank hasil `generateBank()` tetap menyimpan `kartu_soal_id`, sehingga kuota butir
  bank dikendalikan rencana item kartu (`quotaViolation`).

---

## 2. Siklus hidup TP dan gerbangnya

| Status | Boleh dipakai kartu/bank? | Catatan |
|---|---|---|
| `draft` | Tidak | `cocokUntuk()` mensyaratkan `status = approved` |
| `approved`, `is_active = true` | Ya | Syarat normal |
| `approved`, `is_active = false` | Tidak | Dinonaktifkan guru/approver |
| `rejected` | Tidak | Hasil telaah reviewer |

Aturan yang ditegakkan kode:

1. **Edit materi TP approved → kembali `draft`.** Persetujuan lama tidak berlaku untuk
   rumusan baru. Bila materi berubah, snapshot versi `approved` diarsipkan dulu
   (`TujuanVersiService::snapshot`).
2. **Mapel/periode TP terkunci bila TP sudah dipakai.** `SimpanTujuanAction` menolak
   memindah mapel/tahun/semester TP yang `isUsed()` (dipakai item kartu, soal, nilai,
   turunan, modul ajar, sebaran).
3. **Nonaktifkan TP yang sudah dipakai ditolak.** `StatusTujuanAction` memakai
   `isUsed()`; TP yang dilewati dilaporkan (`used`), bukan digagalkan diam-diam.
4. **Perubahan TP tidak menimpa kisi-kisi guru.** CI4 menyalin ulang tujuan/level/materi
   ke semua butir setiap TP diedit. Di sini hanya kolom butir yang **masih kosong**
   yang diisi (`isianKisiKisi()`). Ini perbaikan perilaku, bukan paritas.
5. **Audit wajib lewat model.** Update massal `whereIn(...)->update()` tidak memicu
   event `updated`, jadi aktif/nonaktif TP dilakukan satu per satu di dalam transaksi.

Implikasi untuk kartu soal: TP yang sudah dipakai kartu **tidak bisa dibersihkan
jejaknya**. Satu-satunya jalan adalah membuat TP baru atau membiarkan TP lama tetap
aktif. Ini disengaja agar rujukan butir dan nilai tidak yatim.

---

## 3. Siklus hidup kartu soal

```
draft ──submit──► submitted ──approve──► approved
  ▲                  │                      │
  │                  └──return──► revision  │
  └────────cancel-approval──────────────────┘
                    (revision ──submit──► submitted)
```

Gerbang per transisi:

| Aksi | Syarat | Efek samping |
|---|---|---|
| `store` | role guru/admin/panitia | `status = draft`, guru tidak bisa menitip `teacher_id` |
| `update` (header) | bukan `approved`; pemilik kartu | bila mapel/periode berubah, semua TP butir harus cocok dengan peta baru |
| `addItem` / `updateItem` | bukan `approved`; bank/soal boleh dilihat user | gerbang TP (§4) |
| `submit` | `draft`/`revision`, minimal 1 item, cakupan TP ≥ 70% | `submitted_at` |
| `approve` | `submitted`, cakupan TP ≥ 70% (diperiksa ulang) | `approved_at` |
| `returnForRevision` | `submitted` | `revision` |
| `cancelApproval` | `submitted`/`approved` | kembali `draft`, tanggal approval dikosongkan |
| `destroy` / `bulkDestroy` | bukan `approved`; bank aktif harus di-`force` | bank dilepas (`kartu_soal_id = null`), bukan dihapus |
| `duplicate` | pemilik; periode tujuan selaras tahun-semester | item disalin sebagai blueprint; TP yang tidak sah di periode tujuan dikosongkan |
| `generateBank` | admin/panitia bebas; guru wajib `approved` | butir blueprint menjadi `Question`; `tujuan_pembelajaran_id` ikut disalin |

Dua hal yang perlu dicatat dari tabel ini:

- Status `approved` **bukan kunci mati**. `cancelApproval` membuka kembali kartu yang
  sudah disetujui menjadi `draft`, sehingga "kartu approved tidak dapat diubah" hanya
  berlaku selama status itu tidak dibatalkan.
- `generateBank` untuk guru mensyaratkan `approved`, tetapi admin/panitia dapat
  menghasilkan bank dari kartu `draft` mana pun.

---

## 4. Gerbang penautan TP ke butir kartu (inti relasi)

Satu fungsi pusat: `KartusoalController::validasiTujuanButir()`. Dipakai `addItem` dan
`updateItem`. Pemeriksaan berlapis:

| # | Aturan | Pesan penolakan |
|---|---|---|
| 1 | TP harus ada di `v_cakupan_pembelajaran` | "Tujuan Pembelajaran tidak ditemukan." |
| 2 | `bolehUntuk(mapel, tahun, semester kartu)` — aktif + `approved` + mapel sama + periode cocok (0/NULL = berlaku umum, semester efektif `COALESCE(atp_semester_id, academic_semester_id)`) | "...tidak valid untuk mapel dan periode kartu soal ini." |
| 3 | TP harus termasuk himpunan `tujuanUntukKartu($kartu)` (satu baris per kode): milik guru pemilik kartu **atau** master CP, dan tingkatnya cocok. Admin/panitia tidak dikecualikan | "...bukan milik guru pemilik kartu, bukan master CP sekolah, atau tingkatnya tidak cocok..." |
| 4 | Bila item menaut soal bank ber-TP: TP efektif butir **harus sama** dengan TP soal | "Tujuan Pembelajaran butir berbeda dari tujuan pada soal bank yang ditaut." |

Aturan turunan yang mengurangi friksi:

- **Pewarisan**: item yang menaut soal ber-TP otomatis mengambil TP soal itu bila
  pengguna tidak mengirim TP (`$efektif = $dipilih ?: $soal->tujuan_pembelajaran_id`).
- **Konsistensi satu FK**: karena `asQuestion()` memakai "TP butir menang", butir dan
  soal tautan tidak boleh berbeda — aturan 4 mencegahnya.
- **Daftar pilihan di UI**, gerbang tulis, penyebut cakupan, generate item AI, dan
  `validateCoverage` memakai satu definisi: `KartusoalValidasiService::tujuanUntukKartu()`
  (`cocokUntuk` + `dipakaiOleh(teacher_id kartu)` + filter tingkat + deduplikasi kode),
  sehingga nilai yang ditawarkan tidak akan ditolak dan cakupan tidak bisa melebihi 100%.
- **Filter tingkat**: TP dengan `tingkat` sama dengan `level` kartu, atau TP tanpa
  tingkat. Ini konsisten dengan `TujuanScopeService` untuk Sebaran/Modul Ajar.

---

## 5. Peran TP dalam mutu dan penerbitan

### 5.1 Rumus cakupan

`KartusoalValidasiService::analisis()`:

```
tp_tercover = jumlah KODE unik TP efektif dari item (item.tujuan_pembelajaran_id
              atau, bila kosong, soal.tujuan_pembelajaran_id)
tp_total    = jumlah KODE unik TP aktif+disetujui yang cocok(mapel, tahun, semester)
              dan dipakaiOleh(kartu.teacher_id)  ← hanya TP kartu + master
              (status NULL/kosong = data master CP lama, tetap dihitung)
pct         = tp_tercover / tp_total × 100
```

**Deduplikasi per kode.** Master CP dan TP guru sering memakai kode yang sama
(mis. 10.1). Unit hitung adalah kode, bukan baris: satu kode hanya masuk penyebut dan
daftar pilihan sekali. `KartusoalValidasiService::tujuanUntukKartu()` memilih satu baris
per kode dengan urutan: TP milik guru pemilik kartu → baris lain (master CP) → id
terkecil. Kunci kode = kode tanpa spasi dan huruf besar; kode kosong memakai id.
Pembilang dihitung dari kode baris yang ditaut butir, jadi butir yang menaut baris master
tetap tertutup walau penyebut memakai baris guru. Satu fungsi `cakupan()` memberi
`covered`, `missing`, jumlah, dan persen untuk `analisis()` dan `validateCoverage()`.

Ambang: **70%** untuk `submit` dan `approve`; materi dominan **> 40%**; HOTS **< 30%**
diberi peringatan; item **< 5** hanya info; ketidaksesuaian tingkat TP vs `level` kartu
diberi peringatan.

Penting: ambang 70% **dilewati** bila `tp_total = 0` (kartu tanpa mapel, atau tidak ada
TP approved yang cocok). Kartu tanpa TP sama sekali tetap bisa diajukan dan disetujui.

### 5.2 Dari kisi-kisi ke bank soal

`generateBank()` menyalin `asQuestion()` tiap item. `asQuestion()` memakai kolom
kisi-kisi lebih dulu, lalu isian dari soal tautan:

```
content/options/answer_key  : kisi-kisi bila terisi, jika tidak dari soal
difficulty                  : item.tingkat_kesulitan ?: soal.difficulty
bloom_level                 : item.level_kognitif ?: soal.bloom_level
competency_target           : item.indikator_soal ?: soal.competency_target
tujuan_pembelajaran_id      : item.tujuan_pembelajaran_id ?: soal.tujuan_pembelajaran_id
```

Jadi TP mengalir: **TP → item kartu → soal bank → analisis butir/nilai**. Kuota per jenis
soal bank diturunkan dari jumlah item (`quotaConfigFromItems`), dan `quotaViolation`
menolak guru menambah butir melebihi rencana kartu.

### 5.3 Naik/turun tingkat peran

| Peran | Lihat kartu | Kelola item | Pilih TP | Setujui kartu |
|---|---|---|---|---|
| Guru | miliknya (`created_by`) | miliknya | miliknya + master | **miliknya sendiri** (lihat §7.1) |
| Admin/Panitia | semua | semua | semua TP | semua |
| Siswa | tidak | tidak | tidak | tidak |

---

## 6. Matriks keterlacakan aturan → kode

| Aturan bisnis | Lokasi |
|---|---|
| TP aktif+approved+mapel+periode | `CapaianPembelajaran::scopeCocokUntuk()` / `bolehUntuk()` |
| TP milik guru atau master | `scopeDipakaiOleh()` |
| Semester efektif TP (ATP) | `semesterEfektif()`, `COALESCE(atp_semester_id, academic_semester_id)` |
| TP–butir: kecocokan mapel/periode/kepemilikan/kesamaan soal | `KartusoalController::validasiTujuanButir()` |
| Warisan TP dari soal bank | `addItem()` (`$efektif`), `updateItem()` blok `! $adaTujuan` |
| Kunci peta kartu (mapel/periode) | `KartusoalController::update()` |
| Pengosongan TP di luar periode saat duplikasi | `KartusoalController::duplicate()` |
| Isian materi/level butir yang kosong dari TP | `SimpanTujuanAction::isianKisiKisi()` |
| Larangan nonaktif/pidah TP terpakai | `StatusTujuanAction`, `SimpanTujuanAction`, `isUsed()` |
| Cakupan TP, HOTS, materi dominan | `KartusoalValidasiService::analisis()` |
| Gerbang 70% saat submit/approve | `KartusoalController::submitForApproval()/approve()` |
| Kuota butir bank dari rencana kartu | `Kartusoal::plannedCountsByType()`, `MenjagaBankSoal::quotaViolation()` |
| Validasi TP pada butir bank | `MenjagaBankSoal::tujuanValidForBank()` |
| Generate item kisi dari TP (AI + fallback) | `KartusoalController::generateItemsFromTp()` |
| Cek TP belum tercakup | `KartusoalController::validateCoverage()` |

---

## 7. Temuan dan risiko logika bisnis

Diurutkan menurut dampak. Semua bersifat analisis kode; tidak ada yang sudah diuji
lewat aplikasi berjalan.

Status tindak lanjut (lihat §7.1–§7.6):

| Temuan | Status | Perbaikan |
|---|---|---|
| 7.1 Persetujuan sendiri | Selesai | `approve`/`cancelApproval` kini hanya untuk `admin`/`panitia` |
| 7.2 Penyebut cakupan tidak seragam | Selesai | Satu `tujuanQuery()` untuk penyebut, daftar detail, gerbang tulis, generate AI, dan validateCoverage; TP tertaut tetap masuk penyebut |
| 7.3 Invariant TP butir = TP soal bocor | Selesai | Pengosongan TP ditolak bila soal tautan ber-TP |
| 7.4 Kartu tanpa TP lolos gerbang 70% | Selesai | Kartu bermapel dengan 0 TP approved ditolak saat submit/approve; TP master lama berstatus NULL/kosong tetap dihitung |
| 7.5 Nama filter `tp_id` | Selesai | Alias `academic_year_id` ditambahkan |
| 7.6 Dua definisi cakupan | Selesai | `workflowCheck()` memakai `analisis()`; kunci `linked_tujuan_count` diganti `linked_item_count` |

### 7.1 Tinggi — Persetujuan sendiri dan pembukaan kunci sendiri

`approve()` hanya memeriksa `canManageKartu()`, yaitu kepemilikan kartu
(`created_by`). Rute `/kartu-soal/{id}/approve` memakai middleware
`cbt.role:admin,guru,panitia`. Akibatnya **guru dapat menyetujui kartu soalnya
sendiri**, dan `cancelApproval()` mengizinkan pemilik yang sama mengembalikan kartu
`approved` menjadi `draft` lalu mengeditnya. Pemisahan tugas (penyusun ≠ penyetuju)
tidak ada di lapisan ini.

Dampak: gerbang mutu 70% dan status "approved = terkunci" hanya sekuat niat pengguna.

Saran: batasi `approve`/`cancelApproval` ke `admin|panitia` (atau peninjau yang bukan
`created_by`), dan catat identitas penyetuju pada `KartusoalAudit`.

### 7.2 Tinggi — Penyebut cakupan TP tidak sama dengan daftar pilihan admin

`tujuanUntukKartu()` menghitung TP dengan `dipakaiOleh($kartu->teacher_id)`: hanya TP
guru pemilik kartu + master. Namun daftar `daftarTujuan` di halaman detail untuk
admin/panitia **tidak** memakai `dipakaiOleh`, jadi semua TP mapel+periode ditawarkan.
`generateItemsFromTp()` juga melewatkan filter kepemilikan untuk admin.

Akibat: `tp_tercover` bisa lebih besar dari `tp_total`, sehingga `pct_tp_cover` **lebih
dari 100%**, laporan mutu menyesatkan, dan gerbang 70% bisa lolos dengan TP yang tidak
diperhitungkan penyebutnya.

Saran: satu definisi penyebut dipakai bersama oleh denominator, daftar pilihan, dan
validator — atau batasi admin pada TP guru pemilik saat menaut butir.

### 7.3 Sedang — Invariant "TP butir = TP soal" bocor saat pengosongan

`updateItem()` menghitung `$efektif = null` bila klien mengirim
`tujuan_pembelajaran_id` kosong. `validasiTujuanButir()` hanya membandingkan bila
`$efektif` truthy, sehingga pengosongan **tidak** ditolak walaupun soal tautan ber-TP.
Butir lalu menyimpan NULL sementara soal tetap ber-TP.

Dampak: `asQuestion()` memakai TP soal (menang), cakupan menghitung TP soal, tetapi
kisi-kisi yang dicetak dan data butir menampilkan "tanpa TP" — dua sumber kebenaran
untuk hal yang sama.

Saran: saat pengosongan pada item yang menaut soal ber-TP, tolak atau kosongkan
keduanya secara eksplisit; atau jadikan TP soal sebagai fallback tampilan yang selalu
disinkronkan.

### 7.4 Sedang — Kartu tanpa TP lolos gerbang 70%

Gerbang hanya aktif bila `tp_total > 0`. Kartu tanpa `subject_id`, atau yang mapelnya
tidak punya TP approved, dapat diajukan dan disetujui dengan cakupan 0%. Ini masuk akal
untuk kartu "Umum", tetapi tidak dibedakan dari kartu mapel yang datanya belum lengkap.

Saran: bedakan "Umum" (tanpa mapel, sengaja) dari "mapel ada tetapi TP belum disetujui"
— yang terakhir sebaiknya ditolak atau diberi peringatan wajib.

### 7.5 Rendah — Penamaan filter `tp_id` berarti tahun ajaran

`KartusoalController::index()` membaca `tp_id` lalu menyaring `academic_year_id`;
`tp_options` di view berisi `AcademicYear`. Warisan CI4 ini mudah disalahpahami
sebagai filter TP dan menyulitkan pemeliharaan.

Saran: tambah alias `academic_year_id` dan pertahankan `tp_id` hanya untuk kompatibilitas.

### 7.6 Rendah — Dua definisi "cakupan" di UI dan layanan

`workflowCheck()` melaporkan `linked_tujuan_count` (hanya kolom butir, tanpa fallback
soal), sedangkan `analisis()` memakai TP efektif (butir atau soal). Angka pada layar
bisa berbeda dari angka gerbang.

Saran: turunkan angka `workflowCheck()` dari hasil `analisis()`.

Tindak lanjut: `workflowCheck()` kini memakai `analisis()`, dan `validateCoverage()`
memakai TP efektif (kolom butir, lalu fallback TP soal bank) serta menambahkan TP
tersebut ke total, sehingga `covered_count`, `total_tp`, dan `coverage_pct` sama dengan
`tp_tercover`, `tp_total`, dan `pct_tp_cover`.

Kunci `linked_tujuan_count` juga diganti `linked_item_count`, karena isinya jumlah
**butir** yang punya TP efektif, bukan jumlah TP. Lima butir pada satu TP menghasilkan
`linked_item_count = 5`, sedangkan `tp_tercover = 1`. Jumlah TP unik tertaut tidak
perlu kunci sendiri: setiap TP tertaut selalu masuk penyebut, jadi angkanya sama dengan
`tp_tercover`.

---

## 8. Sumber yang diperiksa

- `app/Models/CapaianPembelajaran.php`, `app/Models/Kurikulum/TujuanPembelajaran.php`
- `app/Models/Kartusoal.php`, `app/Models/KartusoalItem.php`, `app/Models/Question.php`
- `app/Http/Controllers/KartusoalController.php` (CRUD, gerbang TP, workflow, generate bank, AI)
- `app/Services/KartusoalValidasiService.php`, `app/Services/TujuanGuruService.php`
- `app/Services/Kurikulum/TujuanScopeService.php`
- `app/Actions/Tujuan/SimpanTujuanAction.php`, `app/Actions/Tujuan/StatusTujuanAction.php`
- `app/Http/Requests/QuestionBank/StoreKartusoalItemRequest.php`, `KartusoalActionRequest.php`
- `app/Http/Controllers/Concerns/MenjagaBankSoal.php` (validasi TP bank, kuota)
- `routes/cbt.php` (middleware rute kartu soal)
- Uji: `tests/Feature/KartusoalTujuanIntegrasiTest.php`, `KartusoalRelasiGerbangTest.php`

Catatan: `docs/ANALISIS_ALUR_TP_KARTU_BANK_AI.md` menyebut Kartu Soal "belum punya AI".
Itu sudah tidak berlaku: `generateItemsFromTp` dan `validateCoverage` ada di
`KartusoalController`.

---

## 9. Ringkasan

Logika bisnis TP–kartu soal bertumpu pada satu rantai: **TP approved+aktif dan cocok
peta → item kartu → soal bank → analisis/nilai**, dengan gerbang tunggal
`validasiTujuanButir()` dan pengukur tunggal `KartusoalValidasiService`.

Rantai itu kuat pada validasi mapel/periode/kepemilikan dan pada perlindungan data
terpakai (TP tidak bisa dinonaktifkan atau dipindah setelah dipakai). Dua kelemahan
utamanya bukan pada validasi data, melainkan pada **tata kelola** dan **keseragaman
ukuran**: penyusun dapat menyetujui karyanya sendiri, dan cakupan TP dihitung dengan
definisi yang berbeda antara penyebut, daftar pilihan, dan laporan.

Keduanya sudah diperbaiki (§7 status tindak lanjut). Persetujuan kini hanya oleh
peninjau, dan TP yang sudah tertaut selalu ikut dihitung sebagai penyebut sehingga
angka cakupan tidak pernah melebihi 100% maupun berbeda antar layar.
