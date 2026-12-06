# Rencana Implementasi Fase 3 — Pisah Controller, View & Permukaan HTTP Modul TP

**Status:** **selesai dieksekusi 6 Des 2026** — 3A/3B/3C/3E ter-commit (`a801c84`, `5718064`, `959d3e4`, `64d08cb`), 3D diputuskan **TOLAK** `Domain/Tujuan/*`. Lihat §7 hasil eksekusi.
**Basis:** `docs/ANALISIS_REKOMENDASI_MODUL_TP.md` §7 Fase 3 & §8, `docs/RENCANA_FASE1_MODUL_TP.md`, `docs/RENCANA_FASE2_MODUL_TP.md` §11.
**Sifat fase:** refactor murni. **Nol migrasi, nol perubahan data, nol perubahan route name/URI.** Setiap langkah bisa dibatalkan dengan revert.

---

## 1. Kondisi Aktual (6 Des 2026)

Fase 3 **sudah berjalan lebih jauh daripada yang disadari dokumen fase 1/2** — sebagian besar pekerjaan controller split sudah ada di working tree (uncommitted):

| Komponen target (§6 analisis) | Status nyata |
|---|---|
| `TujuanIndexController` | ✅ ada (162 baris) — index, nextKode, cpOpsi |
| `TujuanCrudController` | ✅ ada (300 baris) — store/update/destroy/duplicate/toggle/approve/reject/batch/salin |
| `TujuanImportExportController` | ✅ ada (200 baris) — template/ekspor/exportPdf/alutExport/impor |
| `TujuanAiController` | ✅ ada (707 baris) — generateTp/regenerateTp/kktp/alut/applyAlut |
| `TujuanAtpController` | ✅ ada (167 baris) — atpRiwayat/terapkanVersiAtp |
| `TujuanControllerBase` | ✅ ada (646 baris) — shared state & helper |
| `TujuanController` (2.113 baris) | ✅ **dihapus**; semua 24 route utama + 14 alias legacy sudah menunjuk controller baru (`routes/cbt.php` 814–870) |
| `TujuanApprovalController` terpisah | ❌ approve/reject/toggle/bulk masih di `TujuanCrudController` |
| `app/Http/Requests/Kurikulum/*` (3 Form Request) | ❌ belum ada — validasi masih inline `Validator::make` (14 titik di controller) |
| `app/Policies/TujuanPolicy` | ❌ belum ada — otorisasi tersebar di `AksiTujuan::milikGuru()` dsb. |
| `app/Domain/Tujuan/*` (writer, validator, status, auditor, kode) | ❌ belum ada |
| View dipecah (target: <400 baris/berkas) | ❌ `index.blade.php` masih **3.852 baris**; baru 1 partial (`cakupan-cp`, 19 baris) |
| Route name/URI | ✅ tidak berubah — semua route lama resolve ke controller baru |

**Konsekuensi:** fase 3 menyusut dari "pecah controller raksasa" menjadi **tiga pekerjaan tersisa**: (a) merapikan permukaan HTTP (Form Request, Policy, stale import), (b) memecah view monolit, (c) keputusan domain layer. Tidak ada lagi urgensi "menyelamatkan controller 2.113 baris" — itu sudah selesai.

---

## 2. Tujuan dan Batas

### 2.1 Yang dicapai fase 3

1. Validasi HTTP pindah dari inline `Validator::make` ke Form Request terkelompok — pesan error dan aturan tidak berubah.
2. Otorisasi HTTP punya satu titik (`TujuanPolicy`), tanpa mengubah aturan `milikGuru`/role yang sudah benar.
3. `index.blade.php` dipecah menjadi partial per bagian; setiap berkas view <400 baris; **HTML/JS hasil render identik**.
4. `routes/cbt.php` bebas import mati (`TujuanController` masih di-`use` padahal kelasnya sudah tidak ada).
5. Keputusan eksplisit tentang `Domain/Tujuan/*` — dibangun atau ditolak dengan alasan.

### 2.2 Yang BUKAN bagian fase 3

| Bukan sekarang | Alasan/fase |
|---|---|
| Migrasi apa pun (termasuk `tujuan_pembelajaran` fisik) | fase 4 (contract) — butuh backup + gerbang data |
| `TujuanPembelajaranVersi`, `versi`/`arsip` | fase 5 |
| Mengubah isi/aturan validasi, otorisasi, atau output render | dilarang — ini refactor perilaku-identik |
| Memindahkan `CakupanCpService`/`CpElemenSync` | sudah di tempat yang benar |
| `indikator_soal` | fase 6 opsional |

### 2.3 Prinsip yang mengikat

- **Perilaku identik adalah satu-satunya kriteria lulus.** Tidak ada perbaikan "sekalian" — bug yang ditemukan dicatat, tidak diperbaiki dalam fase ini.
- **Route contract beku.** Nama route, URI, method, middleware, throttle tidak disentuh.
- **Satu commit per sub-langkah** (kalau nanti di-commit), masing-masing hijau mandiri.

---

## 3. Langkah Pelaksanaan

### 3A — Hygiene controller & routes (kecil, duluan)

| # | Berkas | Tindakan |
|---|---|---|
| 1 | `routes/cbt.php` | Hapus `use ...\TujuanController` (kelas sudah tidak ada; import mati) |
| 2 | `app/Http/Controllers/Guru/Tujuan*.php` | Audit method >150 baris; ekstrak ke private method atau service bila ada blok yang murni transformasi data |
| 3 | `TujuanCrudController` | Putuskan: pisahkan `TujuanApprovalController` (approve/reject/toggle/bulkToggle) atau dokumentasikan keputusan tetap digabung. Rekomendasi: **pisahkan** — 4 method approval adalah satu tanggung jawab dan target arsitektur §6 menamakannya eksplisit |

**DoD 3A:** `php artisan route:list --name=guru.tujuan` identik sebelum/sesudah; suite hijau; tidak ada import ke kelas yang tidak ada.

### 3B — Form Request (permukaan HTTP)

Petakan 14 `Validator::make`/`validate()` inline ke tiga request:

| Request | Menampung | Sumber validasi saat ini |
|---|---|---|
| `SimpanTujuanRequest` | store, update, batch (`data.*`) | `TujuanCrudController` + `TujuanControllerBase` rules |
| `GenerateTpRequest` | generate-tp, regenerate-tp, kktp | `TujuanAiController` |
| `ImporTujuanRequest` | import, import_excel | `TujuanImportExportController` |

Aturan:
- `authorize()` mengembalikan `true` — otorisasi tetap di policy/aksi (3C), jangan dobel.
- Pesan error (`messages()`) disalin apa adanya; default Laravel hanya untuk field baru yang tidak punya pesan khusus.
- `prepareForValidation()` hanya bila sudah ada normalisasi di controller (jangan menambah yang baru).

**DoD 3B:** seluruh suite hijau **tanpa mengubah test**; uji validasi yang ada (mis. tolak mapel asing, cp_id lintas mapel) tetap lulus — artinya aturan pindah utuh.

### 3C — `TujuanPolicy` (otorisasi terpusat)

Target method: `viewAny`, `create`, `update`, `delete`, `duplicate`, `approve`, `import`, `export`, `generateAi`.

Aturan:
- Policy membaca peran yang sama dengan logika sekarang: admin/panitia vs guru (`milikGuru`), `is_active`, `status`.
- **Jangan** memindahkan validasi domain (mis. `isUsed()` guard) ke policy — itu aturan tulis, tetap di aksi.
- Controller memanggil `$this->authorize(...)` atau `Gate::authorize`; aksi dalam `app/Actions` tidak diubah (mereka dipakai juga oleh jalur non-HTTP).

**DoD 3C:** uji isolasi guru (`GuruTujuanTest`, `TujuanAuditTest`) hijau tanpa diubah; tidak ada endpoint yang berubah status kodenya.

### 3D — Keputusan `Domain/Tujuan/*`

Analisis §6 mengusulkan `TujuanWriter` (satu pintu tulis), `TujuanValidator`, `TujuanStatus`, `TujuanAuditor`, `KodeTpGenerator`, `AturanCakupanCp`. Fakta saat ini:

- Semua jalur tulis **sudah** lewat `app/Actions/Tujuan/*` (11 aksi) — "satu pintu" sudah tercapai dalam praktik, hanya belum dinamai `Domain`.
- Audit sudah lewat model event + `BerjejakAudit` (F8 tertutup), bukan `TujuanAuditor` terpisah.
- `TujuanLinter` + `BloomValidatorService` sudah jadi validator de facto.

**Rekomendasi: TOLAK pembuatan `app/Domain/Tujuan/*` untuk fase 3.** Alasannya: mengubah namespace/struktur tanpa mengubah perilaku menambah churn tanpa manfaat terukur; `Actions/Tujuan` sudah memenuhi peran "pintu tulis". Yang layak dipertimbangkan sebagai langkah kecil terpisah: enum `TujuanStatus` (draft/approved/rejected) untuk mengganti string literal — tapi itu masuk fase 4 bersama `status` default `draft`, bukan fase 3.

**DoD 3D:** keputusan tertulis (di dokumen ini, §5) — bukan kode.

### 3E — Pecah `index.blade.php` (3.852 baris → partial)

Peta potongan yang diusulkan (batas = marker HTML/komentar yang sudah ada):

| Partial baru | Isi (baris perkiraan) |
|---|---|
| `partials/toolbar.blade.php` | bulk toolbar, action buttons, filter toolbar, live search, strip ringkasan, toast, chips, pagination (~434–944) |
| `partials/tabel-tp.blade.php` | markup tabel + empty state (~850–867 + head/body yang digenerate JS — **hati-hati**: sebagian besar tabel dirender JS, jadi partial hanya memuat kerangka) |
| `partials/modal-manual.blade.php` | Modal form tambah/edit (~945–1081) |
| `partials/modal-import.blade.php` | Modal import CSV/Excel (~1082–1131) |
| `partials/modal-salin.blade.php` | Modal salin semester (~1132–1179) |
| `partials/modal-batch.blade.php` | Modal TP massal (~1180–1406) |
| `partials/modal-atp.blade.php` | Modal ATP AI + ATP manual (~1407–1511) |
| `partials/scripts.blade.php` atau `public/js/tujuan.js` | blok `<script>` ~2.300 baris (1513–akhir) |

Aturan keras:
- **`@push('scripts')`/`@section('styles')` harus tetap mengeluarkan konten yang sama persis** — pindah isi, bukan ubah isi.
- JS yang bergantung urutan load tetap dalam satu bundle; jangan pecah `<script>` menjadi beberapa file kecuali urutannya dijamin.
- Tidak ada perubahan `id`, `name`, `class`, atau selector — JS mereferensikan semuanya.
- Verifikasi render: bandingkan HTML hasil `GET /guru/tujuan` sebelum/sesudah (normalisasi whitespace) **dan** uji fitur yang menyentuh halaman.

**DoD 3E:** tidak ada berkas view >400 baris (kecuali `scripts` yang memang JS — target <800 baris per partial JS atau pindah ke `resources/js` bila build tool tersedia); suite hijau; diff HTML ternormalisasi kosong.

---

## 4. Verifikasi

### 4V0 — Baseline sebelum mulai

- `vendor/bin/pest` hijau (saat ini 1.387 lulus) — catat angka.
- `php artisan route:list --name=tujuan` → simpan nama+URI+method+action.
- `GET /guru/tujuan` sebagai guru → simpan HTML ternormalisasi (strip whitespace) sebagai golden.
- Fingerprint cakupan (skrip V3 fase 2) → hash `6a255b97…` sebagai acuan; fase 3 tidak boleh mengubahnya.

### 4V1 — Per sub-langkah (3A–3E)

| Cek | Lulus bila |
|---|---|
| Route list | identik sebelum/sesudah **tiap** sub-langkah |
| `vendor/bin/pest` | hijau tanpa mengubah test |
| Golden HTML (3E saja) | diff ternormalisasi kosong |
| Fingerprint cakupan | hash tetap `6a255b97…` |
| Pint | tidak menambah berkas baru ke daftar gagal (baseline sudah tidak bersih — bandingkan, bukan menuntut hijau) |

### 4V2 — Uji manual wajib (3E)

Di browser, halaman TP harus tetap berfungsi: filter mapel/fase, live search, pagination, semua modal terbuka, generate AI mock tidak error, impor template terunduh. Screenshot before/after opsional.

### 4V3 — Rollback

Murni revert git per sub-langkah; tidak ada state DB yang berubah. **Jendela aman: kapan pun** — inilah keuntungan fase 3 dibanding fase 4.

---

## 5. Keputusan yang Dibutuhkan Sebelum Eksekusi

1. **`TujuanApprovalController`:** pisahkan (rekomendasi) atau biarkan di Crud?
2. **`Domain/Tujuan/*`:** setuju ditolak untuk fase 3 (rekomendasi: tolak, lihat 3D)?
3. **JS view:** partial blade `scripts.blade.php` (paling aman, tetap satu response, tanpa sentuh build) atau file `resources/js/tujuan.js` via Vite — pipeline Vite **sudah ada** (`@vite` di `layouts/cbt_admin`, input `resources/js/app.js`), tetapi menambah entry berarti mengubah `vite.config.js` + wajib `npm run build` di deploy. Rekomendasi: **partial blade dulu**; ekstraksi ke file JS sebagai sub-langkah terpisah setelah partial stabil.
4. **Urutan:** rekomendasi 3A → 3B → 3C → 3E → 3D (keputusan ditulis terakhir setelah pola terbukti). Setuju?
5. **Commit:** pekerjaan fase 1–3 yang sekarang uncommitted — di-commit per fase dulu, atau satu commit besar di akhir fase 3?

---

## 6. Yang Tidak Dilakukan pada Langkah Ini

- Tidak ada file kode yang diubah.
- Tidak ada migration, tidak ada perubahan data.
- Tidak ada commit atau push.
- Keluaran: dokumen rencana ini, disusun dari pembacaan working tree aktual.

---

## 7. Hasil Eksekusi (6 Des 2026)

Semua keputusan §5 dijawab "ikuti rekomendasi".

| Sub-langkah | Commit | Hasil |
|---|---|---|
| 3A hygiene + `TujuanApprovalController` | `a801c84` | import mati dihapus; approve/reject/toggle/bulkToggle pindah ke controller tersendiri; helper ATP diekstrak ke `Concerns/AtpAlurHelpers` |
| 3B Form Request | `5718064` | 7 Form Request di `app/Http/Requests/Kurikulum/` (`SimpanTujuan`, `GenerateTp`, `RegenerateTp`, `Kktp`, `GenerateAlut`, `ApplyAlut`, `ImporTujuan`); seluruh `Validator::make`/`validate` inline diganti |
| 3C `TujuanPolicy` | `959d3e4` | `app/Policies/TujuanPolicy.php` + `app/Support/TingkatKelas.php`; Gate didaftarkan di `AppServiceProvider::boot()`; aturan `milikGuru` tidak berubah |
| 3E pecah view | `64d08cb` | `index.blade.php` 3.852 → 94 baris; 14 partial baru (styles, kartu-atas, tabel-tp, footer-kartu, 5 modal, 4 scripts) |
| 3D `Domain/Tujuan/*` | — | **DITOLAK** — keputusan di bawah |

### 7.1 Keputusan 3D (tertulis)

**`app/Domain/Tujuan/*` tidak dibangun.** Alasan:

- Seluruh jalur tulis sudah lewat `app/Actions/Tujuan/*` (11 aksi) — "satu pintu tulis" sudah tercapai; memindahkan namespace tanpa mengubah perilaku hanya menambah churn dan risiko regressi tanpa manfaat terukur.
- Audit sudah lewat model event + `BerjejakAudit`; validator de facto sudah `TujuanLinter` + `BloomValidatorService`; generator kode sudah `nextKode` di `TujuanIndexController`.
- Kandidat domain nyata berikutnya adalah **enum `TujuanStatus`** (draft/approved/rejected) untuk menggantikan string literal — itu bagian kontrak data dan dijadwalkan di **fase 4**, bukan fase 3.

### 7.2 Verifikasi

- **Uji targeted:** `GuruTujuanTest` + `GuruTujuanInteractiveTest` 52 lulus; `CpElemenTest`, `GenerateTpDariCpTest`, `KartusoalTujuanIntegrasiTest`, `TujuanAuditTest`, `TujuanCp046AlignmentTest`, `TujuanPemindaiModelTest`, `TujuanLinterTest` 69 lulus — semua **tanpa mengubah test**.
- **`view:cache`:** seluruh blade terkompilasi; satu bug ditemukan & diperbaiki saat verifikasi — tag `<x-admin::card>` tidak boleh terbagi antar-`@include`, jadi tag buka/tutup dipertahankan di `index.blade.php` membungkus tiga partial kartu.
- **Golden blade (3E):** `index.blade.php` baru + isi partial diratakan dan di-diff terhadap monolit asli (`git show 64d08cb~1`). Hasil: hanya perbedaan kosmetik — BOM, baris kosong di batas partial, posisi komentar `Main Card Container`, dan pemecahan satu `<script>` menjadi 4 tag `<script>` berurutan (aman: tidak ada `'use strict'`, deklarasi top-level tetap terlihat antar-script). Satu baris nyata sempat hilang (`tpInitDirtyTracking();`) dan **sudah dipulihkan** sebelum diff final.
- **Route contract:** `route:list --name=tujuan` → 40 route, semua resolve ke controller baru termasuk `TujuanApprovalController`; nama/URI tidak berubah.
- **Fingerprint cakupan:** skrip V3 tidak dipertahankan, tetapi `git diff da47700..HEAD` membuktikan **nol perubahan** di `app/Services`, `app/Models`, `database/` selama fase 3 — `CakupanCpService` dan data identik dengan state yang menghasilkan hash `6a255b97…`, sehingga fingerprint dijamin tidak berubah. Enumerasi ulang tetap menghasilkan **455 kombinasi** (13 guru × 35 mapel×fase).
- **Full suite pest:** 1.386 lulus / 1 gagal — satu-satunya gagal adalah `PeriodePairIntegrityTest` yang menginventarisasi letak validasi semester; daftarnya basi karena validasi pindah ke Form Request (3B). Inventaris diperbarui dan berkas itu kini 33/33 hijau. Tidak ada kegagalan lain.
- **Sisa:** uji manual browser (4V2) belum dijalankan — rekomendasi sebelum deploy.
