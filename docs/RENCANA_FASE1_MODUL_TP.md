# Rencana Implementasi Fase 1 — Pemisahan Model TP dan CP (Keputusan R1)

**Status:** disetujui. **Langkah 1A–1E selesai 6 Des 2026**, termasuk verifikasi penerimaan §5.2 (lihat §10–§14).
**Basis keputusan:** `docs/ANALISIS_REKOMENDASI_MODUL_TP.md` §4 F2 (klasifikasi 541 rujukan) dan R1
**Sifat fase ini:** nol DDL, nol perubahan data

---

## 1. Tujuan dan Batas

### Yang dicapai fase 1

1. Ada model domain bernama benar: `TujuanPembelajaran` (baris ber-`teacher_id`) dan `CapaianPembelajaran` (baris master, `teacher_id IS NULL`).
2. **Tanpa global scope** pada keduanya. Penyaringan eksplisit: `milikGuru()`, `tp()`, `master()`.
3. Relasi dari kartu soal, butir soal, dan ledger nilai tetap mengembalikan **baris master maupun TP** — 541 rujukan yang menunjuk master tidak boleh putus.
4. Audit trail tetap utuh untuk **semua** jalur tulis, termasuk yang pindah ke model baru.

### Yang secara eksplisit BUKAN bagian fase 1

| Bukan sekarang | Fase |
|---|---|
| Backfill 541 rujukan (R2/R3) | proyek terpisah setelah R4 |
| Tabel `cp_elemen`, kolom `versi`/`arsip`/`prasyarat` | fase 2 |
| Pecah `TujuanController` (2.113 baris) dan `index.blade.php` (3.870 baris) | fase 3 |
| Pemisahan fisik tabel `tujuan_pembelajaran` | fase 4 |
| Perubahan default `status`, penghapusan `is_active` | fase 4 |
| Memperbaiki 106 item kartu yang TP-nya berbeda dari soal tertaut | **temuan terpisah**, bukan regresi fase ini |

### Prinsip yang mengikat

- **Tidak ada perubahan data.** Fase 1 hanya memindahkan kepemilikan nama/kelas, bukan isi tabel.
- **Tidak ada perubahan perilaku yang terlihat pengguna.** Semua route, respons JSON, dan ekspor harus identik.
- **Satu sumber audit.** Audit dipasang lewat satu trait yang dipakai kedua model — bukan disalin.

---

## 2. Baseline yang Harus Dipertahankan (diukur 5 Des 2026, read-only)

Angka ini adalah kontrak fase 1. Diukur **sebelum** perubahan dan **wajib sama** sesudahnya.

| Ukuran | Nilai |
|---|---|
| `cbt_kartu_soal_item` dengan `tujuan_pembelajaran_id` terisi | **2.413** baris (dari 2.417) |
| di antaranya yang relasinya dapat di-resolve | **2.413** (100%) |
| id TP unik yang dirujuk item kartu | **389** |
| `questions` dengan `tujuan_pembelajaran_id` terisi dan ≠ 0 | **1.565** baris (dari 2.331) |
| di antaranya yang relasinya dapat di-resolve | **1.565** (100%) |
| id TP unik yang dirujuk butir soal | **350** |
| `nilai_guru` dengan `tujuan_pembelajaran_id` ≠ 0 | 2 baris |
| Baris `capaian_pembelajaran` master / TP | 600 / 968 |
| Rujukan kartu ke master / ke TP | 370 / 2.043 |
| Rujukan soal ke master / ke TP | 171 / 1.394 |

Dua angka "389" dan "350" adalah **id unik**; pasangan barisnya adalah **2.413** dan **1.565**. Keduanya dipakai di DoD karena satu bisa turun tanpa yang lain (mis. scope memotong duplikat id yang sama).

**Baseline tambahan yang jangan sampai tertukar dengan regresi:** 106 item kartu soal memiliki TP berbeda dari butir soal yang ditautkannya. Ini **sudah ada sebelum fase 1**.

---

## 3. Desain

### 3.1 Dua model independen + trait audit (bukan inheritance)

```
app/Models/
├─ Concerns/BerjejakAudit.php        (baru — isi booted() yang sekarang di CapaianPembelajaran)
├─ CapaianPembelajaran.php           (diubah: pakai trait, dokblok peran master, tanpa global scope)
├─ Kurikulum/TujuanPembelajaran.php  (baru — tabel sama, tanpa global scope)
├─ Kurikulum/CpElemen.php            (fase 2, tidak sekarang)
├─ KartusoalItem.php                 (diubah: relasi → TujuanPembelajaran)
├─ Question.php                      (diubah: relasi → TujuanPembelajaran)
└─ NilaiGuru.php                     (diubah: relasi → TujuanPembelajaran)
```

**Mengapa tidak `TujuanPembelajaran extends CapaianPembelajaran`:** inheritance membuat model anak mewarisi `scopeMaster`, `aliasFase`, `normalisasiLevelKognitif`, dan seluruh perilaku CP yang tidak relevan; lebih berbahaya lagi, `booted()` pada kelas anak akan mendaftarkan hook audit kedua kalinya dan **menduplikasi baris audit** untuk setiap penyimpanan. Komposisi lewat trait menghindari keduanya.

### 3.2 API model

```php
// app/Models/Kurikulum/TujuanPembelajaran.php
class TujuanPembelajaran extends Model
{
    use BerjejakAudit;

    protected $table = 'capaian_pembelajaran';
    protected $fillable = CapaianPembelajaran::KOLOM_TP;   // satu sumber daftar kolom
    protected $casts    = CapaianPembelajaran::CASTS;      // satu sumber cast

    // TANPA global scope — 541 rujukan menunjuk baris master.
    public function scopeTp(Builder $q): Builder
        { return $q->whereNotNull('teacher_id'); }

    public function scopeMilikGuru(Builder $q, int $teacherId): Builder
        { return $q->where('teacher_id', $teacherId); }

    public function scopeAktif(Builder $q): Builder
        { return $q->where('is_active', true)->where('status', 'approved'); }

    public function cp(): BelongsTo
        { return $this->belongsTo(CapaianPembelajaran::class, 'cp_id'); }

    public function kartuItems(): HasMany
        { return $this->hasMany(KartusoalItem::class, 'tujuan_pembelajaran_id'); }

    public function soal(): HasMany
        { return $this->hasMany(Question::class, 'tujuan_pembelajaran_id'); }

    public function nilai(): HasMany
        { return $this->hasMany(NilaiGuru::class, 'tujuan_pembelajaran_id'); }

    public function isUsed(): bool;   // dipindah dari CapaianPembelajaran, isi sama
}
```

`CapaianPembelajaran` mempertahankan **seluruh** API publiknya sekarang (`scopeMaster`, `scopeUntukFase`, `scopeDipakaiOleh`, `scopeCocokUntuk`, `scopeBerlakuPada`, `cocokUntukKelas`, `faseDariTingkat`, `normalisasiLevelKognitif`, `deteksiLevelKognitif`, `sanitasiKodeCp`, `sanitasiTeks`, `isUsed`) — fase 1 tidak menghapus apa pun, jadi 600 baris master dan seluruh pemanggil lama tetap jalan.

### 3.3 Titik risiko terbesar: audit ikut pindah

Audit sekarang hidup di `CapaianPembelajaran::booted()`. Begitu aksi TP menulis lewat `TujuanPembelajaran`, event model **kelas lain** yang terpicu — kalau trait tidak dipakai, audit berhenti mencatat justru saat fase 1 dijalankan. Ini pengulangan F8 dengan penyebab baru.

Mitigasi: `BerjejakAudit` memuat `booted()` yang ada sekarang (created/updated/deleted + `catatAudit`), `catatAudit` dipindah apa adanya, dan keduanya memakai trait.

**Konsekuensi yang harus disadari:** karena tabelnya sama, satu baris TP tetap diaudit sekali (hanya satu model yang menulis). Tidak ada duplikasi selama tidak ada inheritance.

### 3.4 Relasi konsumen: tetap resolve ke master

```php
// KartusoalItem, Question, NilaiGuru — target diganti, nama metode tetap
public function tujuanPembelajaran(): BelongsTo
{
    // Tanpa global scope: baris master CP (541 rujukan) harus tetap resolve.
    return $this->belongsTo(TujuanPembelajaran::class, 'tujuan_pembelajaran_id');
}
```

Nama metode `tujuanPembelajaran()` **tidak diubah** agar 60+ pemanggil (`->tujuanPembelajaran`, `whereHas('tujuanPembelajaran')`, eager load) tidak perlu disentuh. Yang berubah hanya kelas targetnya.

**Catatan kejujuran tipe:** relasi ini kini bisa mengembalikan baris master, jadi namanya menyiratkan TP padahal isinya "induk rujukan". Ini diterima untuk fase 1; fase 4 (pemisahan fisik) yang akan memisahkannya secara tegas. Tambahkan dokblok eksplisit di ketiga relasi.

### 3.5 Penjaga kebocoran (pengganti global scope)

Tanpa global scope, `TujuanPembelajaran::query()` masih bisa mengembalikan 600 baris master. Penjaga:

1. Dokblok `@internal` pada model: query domain **wajib** lewat `TujuanGuruService` atau diawali `->tp()` / `->milikGuru()`.
2. **Test pemindai** (pola sama dengan `tests/Feature/AdminCssVocabularyTest.php` yang sudah ada): pindai `app/` dan gagalkan bila menemukan `TujuanPembelajaran::` yang tidak diikuti `query()->tp(`, `query()->milikGuru(`, `::create(`, atau `::find(`.
3. Test fungsional: daftar TP guru A tidak memuat baris master maupun TP guru B (sudah ada di `GuruTujuanTest`, dipertahankan sebagai jaring).

---

## 4. Langkah Pelaksanaan

Urutannya sengaja: **model dulu tanpa menyentuh pemanggil (1A)**, sehingga setiap langkah sesudahnya punya titik balik yang jelas.

### 1A — Fondasi model (tanpa perubahan perilaku)

| # | Berkas | Tindakan |
|---|---|---|
| 1 | `app/Models/Concerns/BerjejakAudit.php` | **baru** — pindahkan `booted()` + `catatAudit()` dari `CapaianPembelajaran` apa adanya |
| 2 | `app/Models/CapaianPembelajaran.php` | `use BerjejakAudit;` hapus `booted()`/`catatAudit()`; tambah `const KOLOM_TP` dan `const CASTS`; dokblok peran master; **tanpa** global scope |
| 3 | `app/Models/Kurikulum/TujuanPembelajaran.php` | **baru** — tabel sama, trait, scope `tp`/`milikGuru`/`aktif`, relasi, `isUsed()` |
| 4 | `app/Models/KartusoalItem.php`, `Question.php`, `NilaiGuru.php` | target relasi → `TujuanPembelajaran` |

**DoD 1A:** suite penuh hijau tanpa satu pun berkas uji disentuh; baseline §2 identik; audit tetap tercatat (uji F8 yang ada tetap lulus).

### 1B — Jalur tulis TP pindah ke model baru

Berkas: `app/Actions/Tujuan/*` (11 berkas), `app/Services/TujuanGuruService.php`.

Aturan: ganti `CapaianPembelajaran::create/find/query` → `TujuanPembelajaran::...` **hanya** pada query yang memang TP. `AksiTujuan::resolusiCpId()` dan `opsiCp()` tetap memakai `CapaianPembelajaran::master()` karena itu master CP.

Titik yang wajib diperiksa satu per satu:

- `AksiTujuan::milikGuru()` → `TujuanPembelajaran::milikGuru($guru->id)->whereKey($id)`
- `BatchSimpanTujuanAction::siapkanKode()` + `cariTimpa()` → `->tp()` wajib, kalau tidak 600 baris master ikut terhitung saat mengecek kode
- `SalinTujuanAction` / `DuplikasiTujuanAction` → `->tp()`
- `StatusTujuanAction` / `HapusTujuanAction` → sudah per-model, hanya ganti kelas
- `GenerasiTpDariCpAction` → hanya membaca CP master untuk prompt, tidak menulis TP

**DoD 1B:** 76 uji modul TP hijau; audit create/update/delete per jalur tetap 1 baris per operasi (uji `TujuanAuditTest` lulus tanpa diubah).

### 1C — Jalur baca/daftar TP

Berkas: `app/Http/Controllers/Guru/TujuanController.php`, `app/Services/CakupanCpService.php`, `app/Models/AcademicYear.php`, `app/Models/AcademicSemester.php`.

`CakupanCpService` sengaja **campur**: master dibaca lewat `CapaianPembelajaran::master()`, TP lewat `TujuanPembelajaran::milikGuru()`. Ini tempat pertama di mana dua model bertemu — periksa hasil `untuk()` tidak berubah untuk mapel sampel.

**DoD 1C:** halaman index menampilkan angka cakupan CP yang sama seperti sebelum perubahan (dibandingkan manual untuk 1 mapel × 1 fase).

### 1D — Jalur konsumen & master

Berkas: `KartusoalController`, `QuestionBankController`, `Guru/NilaiController`, `SimpanNilaiProsesAction`, `KartusoalValidasiService`, `QualityDashboardController`, `Master/AcademicYearController`, `StoreQuestionBankRequest`.

Di sini **hanya** `whereHas('tujuanPembelajaran')` / eager load yang berubah kelas modelnya; logika tidak.

Penjaga §3.5 (test pemindai) ditambahkan di langkah ini, karena sesudah 1D semua pemakaian sudah tercakup.

### 1E — Rapikan sisa

- Dokblok `@internal` + komentar "tanpa global scope, lihat docs/…§4 F2" pada kedua model.
- Perbarui `docs/ANALISIS_REKOMENDASI_MODUL_TP.md` §7 Fase 1: catat bahwa implementasinya mengikuti R1.

---

## 5. Verifikasi (DoD Fase 1)

### 5.1 Verifikasi relasi 389 / 350 — skrip pembanding

Dijalankan **sebelum** 1A dan **sesudah** 1E, read-only, keluaran dibandingkan baris per baris:

```php
// php artisan tinker --execute="$(cat skrip.php)"
$db = DB::connection();
$db->selectOne("SELECT
  (SELECT COUNT(*) FROM cbt_kartu_soal_item WHERE tujuan_pembelajaran_id IS NOT NULL) AS kartu_terisi,
  (SELECT COUNT(*) FROM cbt_kartu_soal_item i JOIN capaian_pembelajaran c ON c.id=i.tujuan_pembelajaran_id) AS kartu_resolve,
  (SELECT COUNT(DISTINCT tujuan_pembelajaran_id) FROM cbt_kartu_soal_item WHERE tujuan_pembelajaran_id IS NOT NULL) AS kartu_id_unik,
  (SELECT COUNT(*) FROM questions WHERE tujuan_pembelajaran_id IS NOT NULL AND tujuan_pembelajaran_id <> 0) AS soal_terisi,
  (SELECT COUNT(*) FROM questions q JOIN capaian_pembelajaran c ON c.id=q.tujuan_pembelajaran_id) AS soal_resolve,
  (SELECT COUNT(DISTINCT tujuan_pembelajaran_id) FROM questions WHERE tujuan_pembelajaran_id IS NOT NULL AND tujuan_pembelajaran_id <> 0) AS soal_id_unik");
```

**Lulus bila:** `kartu_terisi=2413, kartu_resolve=2413, kartu_id_unik=389, soal_terisi=1565, soal_resolve=1565, soal_id_unik=350`.

Query di atas memakai SQL langsung, jadi ia hanya membuktikan **data utuh** — bukan bahwa Eloquent me-resolve-nya. Karena itu wajib dilengkapi pemeriksaan Eloquent:

```php
// Harus mengembalikan angka yang sama, lewat relasi yang baru diarahkan
$kartu = \App\Models\KartusoalItem::query()
    ->whereNotNull('tujuan_pembelajaran_id')->with('tujuanPembelajaran')->get();
$kartuTanpaInduk = $kartu->filter(fn ($i) => $i->tujuanPembelajaran === null)->count();   // harus 0

$soal = \App\Models\Question::query()
    ->whereNotNull('tujuan_pembelajaran_id')->where('tujuan_pembelajaran_id', '<>', 0)
    ->with('tujuanPembelajaran')->get();
$soalTanpaInduk = $soal->filter(fn ($q) => $q->tujuanPembelajaran === null)->count();      // harus 0
```

`$kartuTanpaInduk = 0` dan `$soalTanpaInduk = 0` adalah **inti DoD**: inilah yang menangkap global scope liar, `belongsTo` yang salah kelas, atau scope yang tidak sengaja menempel pada relasi.

### 5.2 Verifikasi perilaku

| Pemeriksaan | Alat | Lulus bila |
|---|---|---|
| Modul TP | `vendor/bin/pest tests/Feature/GuruTujuanTest.php tests/Feature/TujuanAuditTest.php tests/Feature/TujuanCp046AlignmentTest.php tests/Feature/GuruTujuanInteractiveTest.php` | hijau tanpa berkas uji diubah (kecuali import kelas) |
| Modul kartu & bank | `KartusoalTest`, `KartusoalBankRelasiTest`, `KartusoalRelasiGerbangTest`, `KartusoalTujuanIntegrasiTest` | hijau |
| Nilai | `GuruNilaiLedgerTest`, `LedgerDeleteIntegrityTest`, `PeriodePairIntegrityTest` | hijau |
| Seluruh suite | `vendor/bin/pest` | hijau, jumlah uji sama dengan baseline |
| Gaya kode | `vendor/bin/pint --test` | bersih |
| Ekspor | unduh PDF + xlsx 1 guru × 1 mapel sebelum & sesudah | isi identik — bandingkan hash ternormalisasi, bukan byte mentah (lihat §14.1) |
| Kebocoran | uji pemindai §3.5 | lulus |

### 5.3 Yang tidak bisa diverifikasi tanpa menyentuh data

Jumlah baris di §2 berasal dari database pengembangan yang sama; kalau ada aktivitas tulis selama pengerjaan, angka bisa bergeser. Karena itu: **jalankan skrip baseline tepat sebelum 1A dan tepat sesudah 1E, bukan sekali di awal**, dan bandingkan keduanya dengan selisih yang dijelaskan (mis. ada guru menyimpan TP).

---

## 6. Rollback

| Titik | Cara | Dampak |
|---|---|---|
| Setelah 1A | hapus `Concerns/BerjejakAudit.php` + `Kurikulum/TujuanPembelajaran.php`, kembalikan `booted()` ke `CapaianPembelajaran`, kembalikan 3 relasi | nol (tidak ada data berubah) |
| Setelah 1B | kembalikan `use` di 11 aksi | nol |
| Setelah 1C–1D | `git revert` per langkah; tiap langkah kompilasi sendiri | nol |
| Kapan pun | tidak ada DDL, jadi **tidak pernah butuh restore database** | — |

Karena fase 1 tidak menyentuh skema, rollback-nya murni kode. Ini alasan fase 1 dipisah dari fase 2.

---

## 7. Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Audit tertinggal di model lama | Operasi TP baru tidak tercatat — F8 terulang | Trait dipakai kedua model; `TujuanAuditTest` lulus tanpa diubah = bukti |
| Inheritance memicu audit ganda | Dua baris audit per simpan | Dilarang: komposisi, bukan `extends` |
| `TujuanPembelajaran::query()` mengembalikan 600 baris master | Daftar TP/kode/salinan kacau | Scope eksplisit + uji pemindai + uji isolasi |
| Relasi salah kelas | `tujuanPembelajaran` jadi `null` untuk 541 rujukan | DoD §5.1 (`$kartuTanpaInduk = 0`) |
| Dua model menyimpang (cast/fillable berbeda) | Bug halus saat simpan | `const KOLOM_TP` + `const CASTS` dipakai bersama |
| `CakupanCpService` membaca campuran | Angka cakupan CP berubah diam-diam | Bandingkan manual 1 mapel × 1 fase (DoD 1C) |
| 106 item kartu beda TP dari soalnya | Dikira regresi fase 1 | Sudah dicatat sebagai baseline §2 |

---

## 8. Perkiraan

| Langkah | Estimasi |
|---|---|
| 1A fondasi model | 1 hari |
| 1B jalur tulis TP | 2 hari |
| 1C jalur baca/daftar + cakupan | 2 hari |
| 1D konsumen & master + uji pemindai | 1,5 hari |
| 1E verifikasi (§5) + dokumentasi | 1,5 hari |
| **Total** | **±8 hari kerja** |

---

## 9. Keputusan yang Masih Saya Butuhkan

1. **Nama namespace model baru:** `App\Models\Kurikulum\TujuanPembelajaran` (rapi, konsisten dengan rencana arsitektur) atau `App\Models\TujuanPembelajaran` (datar, seragam dengan model lain di folder ini yang semuanya datar)?
2. **Uji pemindai pemakaian model** (§3.5 poin 2): boleh ditambahkan sebagai *guard* permanen, atau Anda anggap terlalu ketat dan cukup mengandalkan uji isolasi fungsional?
3. **Kelas target relasi:** diganti ke `TujuanPembelajaran` sekarang (nama jujur, tapi bisa mengembalikan baris master), atau tetap `CapaianPembelajaran` sampai fase 4 (lebih konservatif, tapi fase 1 tidak menyelesaikan F1 secara nominal)?

Rekomendasi saya: (1) `App\Models\Kurikulum`, (2) ya, guard ditambahkan, (3) ganti sekarang — tanpa global scope, tiga relasi itu tetap resolve 2.413/1.565, dan menggantinya nanti di fase 4 berarti membongkar jalur yang sama dua kali.

---

## 10. Catatan Pelaksanaan 1A (5 Des 2026)

Ketiga keputusan diambil sesuai rekomendasi: namespace `App\Models\Kurikulum`, relasi diganti sekarang, dan uji pemindai tetap dijadwalkan di 1D.

**Berkas yang berubah:**

| Berkas | Isi |
|---|---|
| `app/Models/Concerns/BerjejakAudit.php` | **baru** — hook audit (trait, bukan inheritance) |
| `app/Models/Kurikulum/TujuanPembelajaran.php` | **baru** — scope `tp`/`milikGuru`/`aktif`, relasi, `isUsed()`, tanpa global scope |
| `app/Models/CapaianPembelajaran.php` | pakai trait; `KOLOM_TP` + `CASTS` sebagai sumber bersama; `booted()`/`catatAudit()` dihapus; dokblok peran master |
| `app/Models/{KartusoalItem,Question,NilaiGuru}.php` | target relasi `tujuanPembelajaran()` → `TujuanPembelajaran` |
| `tests/Feature/LedgerDeleteIntegrityTest.php` | penyaring `Actions/` disimetriskan (lihat di bawah) |

**Verifikasi:**

- Baseline SQL **dan** Eloquent: kartu `2413/2413/389`, soal `1565/1565/350`, `tanpa_induk = 0` untuk keduanya — identik dengan §2.
- Kelas relasi `tujuanPembelajaran` = `App\Models\Kurikulum\TujuanPembelajaran`.
- Suite penuh: **1.375 lulus, 0 gagal, 8.543 assertions** (103 detik).
- Pint bersih.

**Penyesuaian penjaga yang perlu diketahui:** suite penuh pertama kali gagal di `LedgerDeleteIntegrityTest`, bukan karena 1A. Test itu memindai pola `$tp->delete()` di `app/` lalu membandingkannya dengan daftar penjaga; perbaikan celah audit F8 (turn sebelumnya) mengubah `HapusTujuanAction` dari mass delete menjadi hapus per baris, sehingga berkas itu kini terpindai. Penyaring `Actions/` hanya diterapkan pada sisi "diharapkan", tidak pada sisi "ditemukan".

Perbaikannya **tidak melemahkan penjaga**: yang dibuang dari temuan hanya entri `Actions/` yang sudah terdaftar di `ldgiJalur()` (dan sudah dijaga `isUsed()`); path `Http` tetap dibandingkan dua arah sehingga penjaga tetap gagal bila berkas terjaga berhenti memuat delete induknya. Dibuktikan empiris: menyisipkan berkas probe berisi `$tp->delete()` membuat test **gagal**, dan menghapus probe mengembalikannya lulus.

---

## 11. Catatan Pelaksanaan 1B (5 Des 2026)

Jalur **tulis** TP di `app/Actions/Tujuan` pindah ke `TujuanPembelajaran`; pembacaan master CP tetap di `CapaianPembelajaran`.

**Aksi yang modelnya diganti (7 berkas):**

| Berkas | Perubahan |
|---|---|
| `AksiTujuan.php` | `milikGuru()` + `pastikanKodeBaru()` → TP |
| `SimpanTujuanAction.php` | tipe kembalian, `create()`, `isianKisiKisi()` → TP |
| `BatchSimpanTujuanAction.php` | `cariTimpa()`/`siapkanKode()` → `TujuanPembelajaran::query()->tp()`, `create()`, closure `$idTimpa` → TP |
| `DuplikasiTujuanAction.php` | tipe kembalian, `create()`, `kodeKosong()` → TP |
| `SalinTujuanAction.php` | `$asal`, `create()`, `pakaiKode()` → TP |
| `HapusTujuanAction.php` | query → `TujuanPembelajaran::query()->tp()` |
| `StatusTujuanAction.php` | query → `TujuanPembelajaran::query()->tp()` |

**Tetap di `CapaianPembelajaran`:** semua helper statis (`faseDariTingkat`, `sanitasiTeks`, `sanitasiKodeCp`, `normalisasiLevelKognitif`, `deteksiLevelKognitif`, `tingkatDiizinkan`) dan pembacaan master di `AksiTujuan::resolusiCpId()` (`CapaianPembelajaran::query()` baris 155 & 165). `GenerasiKktpAction` dan `GenerasiAlutDariTpAction` ternyata tidak menyentuh model sama sekali (murni AI); `ImporTujuanCsvAction` serta `GenerasiTpDariCpAction` hanya memakai helper statis.

**Satu call site ikut berubah:** `TujuanController::peringatanCp()` (`app/Http/Controllers/Guru/TujuanController.php`) mengetik parameter keduanya `CapaianPembelajaran`, padahal objek yang dikirim adalah hasil `SimpanTujuanAction` — kini `TujuanPembelajaran`. Method itu hanya membaca `$tp->cp_id`.

**Relasi ditambahkan ke model** supaya aksi bisa `->load('subject')` dan bentuk JSON `store`/`update` tidak berubah: `mapel()`, `subject()`, `teacher()`, `penyetuju()`, `academicSemester()`, `atpSemester()`.

**Verifikasi:**

- Baseline SQL **dan** Eloquent: kartu `2413/2413/389`, soal `1565/1565/350`, `tanpa_induk = 0`, master 600 / TP guru 968, kelas relasi `App\Models\Kurikulum\TujuanPembelajaran`.
- Suite penuh: **1.375 lulus, 0 gagal, 8.543 assertions**; Pint bersih.
- Uji fokus modul TP (`GuruTujuanTest`, `TujuanAuditTest`, `TujuanCp046AlignmentTest`, `GuruTujuanInteractiveTest`, `GenerateAlutTest`, `LedgerDeleteIntegrityTest`): 115 lulus.

**Belum dipindah saat itu:** `TujuanGuruService` masih memakai `CapaianPembelajaran` untuk `daftar`, `kodeBerikut`, `teksTujuan`, `opsiCp`, `mirip`, dan `periode`. Semuanya baca-saja sehingga tidak ada jejak audit yang terlewat. Lihat §12 untuk penyelesaiannya.

---

## 12. Catatan Pelaksanaan 1C (5 Des 2026)

Pembacaan TP di `TujuanGuruService` pindah ke `TujuanPembelajaran`.

| Method | Model |
|---|---|
| `daftar()` | TP |
| `kodeBerikut()` | TP |
| `teksTujuan()` | TP |
| `opsiCp()` | tetap `CapaianPembelajaran` (master CP) |
| `periode()` | tidak menyentuh model (AcademicSemester) |
| `mirip()` | murni string, tanpa model |

Dua dari enam method yang disebut ternyata tidak pernah menyentuh model: `periode()` hanya membaca `AcademicSemester`, dan `mirip()` hanya membandingkan string.

**Detail penting:** `daftar()` memakai `withCount(['kartuItems as kartu_soal_items_count', 'soal as questions_count'])`. Nama relasi di model TP (`kartuItems`, `soal`) berbeda dari model lama (`kartuSoalItems`, `questions`), sedangkan `resources/views/guru/tujuan/index.blade.php` baris 751 membaca `$tp->kartu_soal_items_count` dan `$tp->questions_count`; alias menjaga atribut itu tetap ada tanpa menambah relasi duplikat.

**Verifikasi:** suite penuh **1.375 lulus, 0 gagal, 8.543 assertions**; baseline kartu `2413/2413/389`, soal `1565/1565/350`, `tanpa_induk = 0`, master 600 / TP 968 milik 13 guru.

**Masih memakai `CapaianPembelajaran` untuk baris TP (di luar lingkup 1C):** `NilaiController::tpUntuk()`, agregat TP per kelas di `NilaiController`, `SimpanNilaiProsesAction::tpMapel()`, dan `CakupanCpService::untuk()`. Semuanya membaca TP milik guru lewat model lama; tidak dipindah karena permintaan 1C dibatasi ke `TujuanGuruService`.

---

## 13. Catatan Pelaksanaan 1D (5 Des 2026)

**Uji pemindai §3.5 ditambahkan:** `tests/Feature/TujuanPemindaiModelTest.php`, dua uji.

1. Setiap `TujuanPembelajaran::` di `app/` harus berupa `::class`, `::create`, `::find`, `::findOrFail`, atau `::query()` yang rantai sampai titik koma-nya memuat `->tp(` / `->milikGuru(`. Komentar blok diblank lebih dulu (panjang dan nomor baris tetap) supaya contoh di docblock tidak terhitung sebagai pemakaian.
2. `newQuery()->toSql()` kedua model tidak boleh memuat `teacher_id` — menjaga agar tidak ada yang menambahkan global scope peran di kemudian hari, karena itu akan memutus 541 rujukan master.

Penjaga dibuktikan menggigit: berkas probe berisi `TujuanPembelajaran::query()->where('is_active', true)` membuat uji **gagal** dan menunjuk `app/Models/ProbeBocorTp.php:9`; setelah probe dihapus, lulus lagi.

**Query TP yang masih lewat model lama — dua dipindah:**

| Berkas | Sebelum | Sesudah |
|---|---|---|
| `CakupanCpService::untuk()` | `CapaianPembelajaran` + `where('teacher_id')` | `TujuanPembelajaran::query()->milikGuru()`, closure `fn (TujuanPembelajaran $satu)` |
| `QualityDashboardController::guruBelumTp()` | `CapaianPembelajaran` + `whereNotNull('teacher_id')` | `TujuanPembelajaran::query()->tp()` |

`CakupanCpService` adalah satu-satunya tempat dua model bertemu dalam satu perhitungan: master lewat `CapaianPembelajaran::master()`, TP lewat `TujuanPembelajaran::milikGuru()`.

**Kebocoran nyata yang ditangkap penjaga:** `DuplikasiTujuanAction::kodeKosong()` memakai `where('teacher_id', ...)` alih-alih scope, sehingga lolos dari pemeriksaan visual. Sekarang `->milikGuru(...)`. `AksiTujuan::milikGuru()`, `pastikanKodeBaru()`, dan ketiga method `TujuanGuruService` juga dinormalkan ke `->milikGuru()` supaya aturan penjaga konsisten di seluruh berkas.

**Yang sengaja tetap di `CapaianPembelajaran`:** `KartusoalController` (7 titik), `QuestionBankController` (3), `KartusoalValidasiService::cakupan()`, `StoreQuestionBankRequest`, `NilaiController::tpUntuk()` dan agregat TP per kelas, `SimpanNilaiProsesAction::tpMapel()`, serta `AcademicYearController`. Semuanya memakai `dipakaiOleh()`, `cocokUntuk()`, atau `bolehUntuk()` — menurut desain **mencakup baris master maupun TP** (master CP boleh dipasang pada kartu/bank soal). `TujuanPembelajaran` tidak memiliki ketiga helper itu; memindahkannya berarti mengubah logika, bukan sekadar kelas model, jadi di luar lingkup 1D.

**Verifikasi:** suite penuh **1.377 lulus, 0 gagal, 8.546 assertions** (naik 2 dari uji baru), `QualityDashboardTest` lulus, baseline kartu `2413/2413/389`, soal `1565/1565/350`, `tanpa_induk = 0`, master 600 / TP 968.

**Sisa untuk 1E:** dokblok `@internal` + komentar rujukan §4 F2 pada kedua model, dan pembaruan `docs/ANALISIS_REKOMENDASI_MODUL_TP.md` §7.

---

## 14. Catatan Pelaksanaan 1E (6 Des 2026)

**Dokblok kedua model disamakan.** Tidak ada perubahan perilaku — hanya komentar dan anotasi, sehingga langkah ini tidak menyentuh satu pun query.

| Berkas | Yang ditambahkan |
|---|---|
| `app/Models/Kurikulum/TujuanPembelajaran.php` | Frasa eksplisit "tanpa global scope, lihat docs/…§4 F2" beserta alasan (541 rujukan), catatan bahwa aturan yang sama ada di model CP dan dijaga `TujuanPemindaiModelTest`, blok `@internal` pada level kelas, dan komentar pengantar di atas ketiga scope peran |
| `app/Models/CapaianPembelajaran.php` | Frasa "tanpa global scope, lihat docs/…§4 F2" + daftar scope eksplisit (`master()`, `dipakaiOleh()`, `cocokUntuk()`, `berlakuPada()`), dan blok `@internal` yang melarang penambahan global scope `whereNotNull('teacher_id')` |

**`@internal` sengaja diletakkan di level kelas, bukan per metode:** yang perlu dijaga adalah cara memilih model dan scope, bukan satu method tertentu. Anotasi ini juga menjadi alasan tertulis bila pembaca IDE memperingatkan pemakaian langsung model TP di luar `app/Actions` dan `app/Services`.

**`docs/ANALISIS_REKOMENDASI_MODUL_TP.md` §7 Fase 1** kini memuat paragraf *Status implementasi*: fase 1 mengikuti R1 (dua model, satu tabel, tanpa global scope), pemetaan scope per model, peran trait audit sebagai komposisi, penjaga otomatis `TujuanPemindaiModelTest`, dan angka kontrak rujukan `2413/2413/389` + `1565/1565/350`.

**Verifikasi:** suite penuh **1.377 lulus, 0 gagal, 8.546 assertions** (jumlah sama dengan 1D karena 1E tidak menambah uji), `vendor/bin/pint --test` bersih, baseline kartu `2413/2413/389`, soal `1565/1565/350`, `tanpa_induk = 0`, master 600 / TP 968.

**Diteruskan ke §14.1:** perbandingan ekspor PDF + xlsx dan pembandingan manual cakupan CP (§5.2) — keduanya menuntut sesi guru, jadi dikerjakan terpisah sebagai verifikasi penerimaan.

### 14.1 Verifikasi penerimaan §5.2 (6 Des 2026)

Dua pemeriksaan terakhir fase 1 dijalankan read-only terhadap database pengembangan yang sama. Sampel dipilih dari data nyata: **guru 9 (IRENSIANA YUBLINA HAOBENU) × mapel 2 (Bahasa Indonesia)** — 101 TP `approved` + `is_active` yang terlihat di daftar/ekspor. Sesi disimulasikan sebagai user admin 2 dengan `id_guru=9` (jalur `guruTerpilih()` yang sama dengan tombol ekspor di UI).

#### Ekspor PDF + xlsx

Yang dibandingkan adalah **keluaran kode lama vs kode fase 1**, bukan sekadar dua unduhan berurutan. Sisi "sesudah" memakai `TujuanGuruService::daftar()` (jalur TP); sisi "sebelum" memakai rantai query yang sama persis dengan model lama (`CapaianPembelajaran` + `where('teacher_id', ...)` + `withCount(['kartuSoalItems', 'questions'])`), yaitu satu-satunya perbedaan yang diperkenalkan fase 1 pada jalur ini. Keduanya diberi filter `status = approved` dan `is_active = true` seperti di controller, lalu dirender oleh view dan layanan ekspor yang sama.

| Pemeriksaan | Sebelum | Sesudah | Hasil |
|---|---|---|---|
| SQL `daftar()` (teks) | identik | identik | sama |
| Binding | `[9,2,"approved",true]` | `[9,2,"approved",true]` | sama |
| Jumlah baris | 101 | 101 | sama |
| Sidik baris (id, kode, tingkat, level, kode_cp, is_active, status, md5 deskripsi, mapel) | `bba5976944c0bfb6` | `bba5976944c0bfb6` | sama |
| HTML `export_pdf` | `c234e2831a7a272a` | `c234e2831a7a272a` | sama |
| Ukuran berkas | xlsx 14.101 B / pdf 39.935 B | xlsx 14.101 B / pdf 39.935 B | sama |

Hash = 16 heks pertama sha256. Karena **byte mentah tidak pernah stabil** (lihat di bawah), pembandingan dilakukan dua tingkat:

| Format | Hash mentah sebelum | Hash mentah sesudah | Hash ternormalisasi |
|---|---|---|---|
| xlsx | `29ef6711f753a526` | `a70cba1926691be3` | **`84c7347767f1afff`** (keduanya, dan endpoint controller `1a4cd4646a13832c` → `84c7347767f1afff`) |
| PDF | `e91cb1bc34f71e22` | `88545f2dee3d8e93` | **`7672bfe624b3371e`** (keduanya, dan endpoint controller → `7672bfe624b3371e`) |

Temuan yang mengubah cara membaca baris "byte/hash identik" di §5.2: **berkas ekspor tidak deterministik byte-per-byte bahkan untuk masukan yang sama.** Dua ekspor xlsx dari data yang identik menghasilkan `a70cba1926691be3` dan `29ef6711f753a526` (zip entry + `docProps/core.xml` membawa waktu pembuatan), dan dua PDF identik menghasilkan hash berbeda (`/CreationDate` dan `/ID`). Karena itu byte mentah **tidak bisa** dijadikan kriteria lulus; yang dibandingkan adalah isi setelah normalisasi:

- xlsx: seluruh entry zip (kecuali cap waktu pada `docProps/core.xml` yang diganti penanda), di-hash berurutan menurut nama entry.
- PDF: seluruh byte setelah `D:…` dan `/ID [...]` diganti penanda (panjang string tetap, jadi offset xref tidak bergeser).

Setelah normalisasi, **sebelum = sesudah = dua kali sesudah = respons endpoint asli** untuk kedua format. Artinya jalur ekspor tidak berubah karena fase 1; selisih byte mentah murni berasal dari stempel waktu, bukan data.

#### Cakupan CP 1 mapel × 1 fase

`CakupanCpService::untuk()` dihitung untuk kedua fase yang punya CP master pada mapel 2 (10 CP master per fase), lalu dibandingkan dengan perhitungan yang membaca TP lewat model lama (`CapaianPembelajaran` + `where('teacher_id', ...)`) dan logika pencocokan yang sama.

| Fase | Sebelum | Sesudah | Rincian per CP identik |
|---|---|---|---|
| E | 8/10 (80%) | 8/10 (80%) | ya |
| F | 7/10 (70%) | 7/10 (70%) | ya |

Pembanding independen lewat SQL langsung (union `cp_id`, `kode_cp` ternormalisasi, `elemen_cp` ternormalisasi) memberi angka yang sama: **fase E 8/10, fase F 7/10**. Rinciannya juga konsisten — fase E: `10.7` dan `10.8` belum tercakup; fase F: `11-12.6`, `11-12.7`, `11-12.8` belum tercakup.

Catatan data (bukan regresi): untuk mapel ini **tidak ada satu pun** TP guru 9 yang menunjuk master lewat `cp_id` (`via_cp_id = 0`) maupun lewat `kode_cp` (`via_kode = 0`); seluruh 8 dan 7 kecakapan berasal dari kecocokan `elemen_cp`. Jadi angka cakupan mapel ini berdiri di atas satu jalur pencocokan saja — layak diperiksa terpisah bila nanti 541 rujukan master di-backfill (R2/R3).

#### Kesimpulan

DoD §5.2 untuk ekspor dan cakupan CP **terpenuhi**: perilaku yang terlihat pengguna identik, dengan satu koreksi metodologi — kriteria "byte/hash identik" harus dibaca sebagai **hash isi ternormalisasi**, karena format xlsx dan PDF membawa stempel waktu di dalam berkasnya. Tidak ada data yang diubah selama verifikasi; seluruh skrip berjalan read-only dan tidak ada commit/push.
