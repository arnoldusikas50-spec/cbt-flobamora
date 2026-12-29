# Rencana Implementasi Teknis — Perbaikan P0 Modul Kartu Soal

- **Tanggal**: 29 Desember 2026
- **Dasar**: `docs/ANALISIS_KARTU_SOAL_2026-12-29.md`
- **Status**: rencana teknis; belum ada perubahan kode aplikasi.
- **Tujuan**: menutup celah kritis/tinggi yang berdampak pada kontrol workflow, otorisasi, kebocoran error, biaya AI, dan akurasi nilai.

---

## 1. Ruang Lingkup P0

| WP | Temuan | Ringkasan | File utama |
|---|---|---|---|
| WP-1 | WF-01, WF-02, WF-03, WF-04, WF-05, WF-06, WF-08 | State machine & guard terpusat, SoD approve, role peninjau, `approval_note`, larangan mutasi saat `submitted` | `KartusoalController.php`, service baru, `KartusoalActionRequest.php` |
| WP-2 | NL-01 | Perbaiki `bobot_*` pada `quotaConfigFromCounts()` agar nilai mengikuti bobot butir, bukan 100 seragam per jenis | `Kartusoal.php`, test agregasi |
| WP-3 | BK-01, BK-02, BK-05, OT-06 (+ error leak `generateIndikatorFromTp`) | Gate `generateBank`, validasi input bank, hilangkan `$e->getMessage()` dari respons, throttle & transaksi endpoint AI | `KartusoalController.php`, `routes/cbt.php`, `QuestionBankController.php`, `detail.blade.php` |
| WP-4 | BK-04 | Force delete kartu tidak memutus bank terkunci jadwal; transaksi; respons `bulkDestroy` jujur | `KartusoalController.php` |

**Di luar P0 (tetap di P1/P2)**: OT-01..05, IT-01..06, AU-01..02, BK-03/BK-06/BK-07, TP-01..03, WF-07/WF-09, UI-01..03. Rencana ini menyentuh test yang beririsan dengan P1 (mis. `workflowCheck`) hanya sebatas P0.

---

## 2. Keputusan yang Perlu Dikonfirmasi Sebelum Coding

| ID | Keputusan | Rekomendasi default | Dampak test |
|---|---|---|---|
| D1 | Apakah admin/panitia pembuat kartu boleh menyetujui kartunya sendiri? | **Tidak** untuk `approve` (SoD). `returnForRevision`/`cancelApproval` cukup wajib role peninjau (boleh pembuat admin/panitia, karena bukan persetujuan). | Test `KartusoalTest` 215-289 & `KartusoalTujuanIntegrasiTest` 597-619 harus diubah memakai reviewer kedua. |
| D2 | Skema katatan revisi: apakah `catatan` wajib saat `returnForRevision`? | **Wajib** (min 1 karakter, max 500) agar `approval_note` selalu terisi saat revisi. | Test baru + modal UI revisi harus mengirim catatan. |
| D3 | Perbaikan bobot: set `bobot_* = 0` (fallback `questions.weight`) atau hitung bobot proporsional eksplisit? | **Set 0** — sesuai docblock `AgregasiNilaiService` (semua 0 → fallback bobot per butir). Admin tetap bisa mengisi bobot eksplisit via editor bank. | `KartusoalBankRelasiTest.php:451` berubah dari `100` ke `0`; tambah test nilai campuran. |
| D4 | Apakah bank yang sudah terlanjur dibuat dengan `bobot_* = 100` perlu dikoreksi? | **Tidak otomatis** (berisiko menimpa bobot yang sengaja diatur admin). Forward-only; jika perlu, sediakan command terpisah dengan laporan dry-run. | Tidak ada test lama terdampak selain D3. |
| D5 | `generateBank` untuk admin/panitia: wajib `approved` juga? | **Ya, semua peran wajib `approved`.** Bila ada kebutuhan darurat, tambah flag eksplisit beralasan + audit `OVERRIDE`. | Cek test yang generate dari kartu non-approved (saat ini tidak ada untuk admin; tambah test penolakan admin/panitia). |
| D6 | `validate-coverage`: ubah GET → POST? | **Ya, POST** (memanggil Gemini = efek biaya). Update pemanggil di `detail.blade.php:1682`. | Test route/method + smoke test view. |
| D7 | Hapus kartu `submitted` oleh pemilik | **Tolak** (hanya `draft/revision` yang boleh dihapus), konsisten dengan penguncian dokumen. Admin harus `cancelApproval` dulu. | Tambah test; cek test lama yang menghapus submitted (tidak ditemukan). |

Jika D1 dipilih "boleh", hilangkan pengecekan `penyusun()` pada `dapatApprove`; sisa rencana tetap berlaku.

---

## 3. WP-1 — State Machine & Otorisasi Workflow

### 3.1 Service baru: `app/Services/KartusoalWorkflowService.php`

Satu sumber aturan, dipakai controller, `workflowCheck`, dan view bila perlu:

```php
<?php

namespace App\Services;

use App\Models\Kartusoal;
use App\Models\User;

final class KartusoalWorkflowService
{
    /** Status yang mengizinkan perubahan master/butir/penghapusan. */
    public const MUTABLE_STATUSES = ['draft', 'revision'];

    public static function dapatDiubah(Kartusoal $kartu): bool
    {
        return in_array(strtolower((string) ($kartu->status ?? 'draft')), self::MUTABLE_STATUSES, true);
    }

    public static function peninjau(?User $user): bool
    {
        return (bool) $user?->hasRole(['admin', 'panitia']);
    }

    /** Penyusun = pembuat kartu atau guru pengampu kartu. */
    public static function penyusun(?User $user, Kartusoal $kartu): bool
    {
        if (! $user) {
            return false;
        }

        if ((int) $kartu->created_by === (int) $user->id) {
            return true;
        }

        $teacherId = $user->teacher?->id;

        return $teacherId !== null && (int) $kartu->teacher_id === (int) $teacherId;
    }

    public static function dapatApprove(?User $user, Kartusoal $kartu): bool
    {
        return $kartu->status === 'submitted'
            && self::peninjau($user)
            && ! self::penyusun($user, $kartu);
    }

    public static function dapatRevisi(?User $user, Kartusoal $kartu): bool
    {
        return $kartu->status === 'submitted' && self::peninjau($user);
    }
}
```

Catatan:
- `penyusun()` untuk guru memakai `$user->teacher?->id`; pastikan relasi `teacher` sudah di-eager-load atau murah (sudah dipakai `canManageKartu`).
- `canManageKartu()` tetap di controller untuk kepemilikan; service ini khusus aturan status & review.

### 3.2 Helper controller

Tambahkan di `KartusoalController`:

```php
private function tolakBilaTerkunci(Kartusoal $kartu): ?JsonResponse
{
    if (KartusoalWorkflowService::dapatDiubah($kartu)) {
        return null;
    }

    $status = $kartu->status ?: 'draft';

    return response()->json([
        'success' => false,
        'message' => "Kartu soal berstatus '{$status}' tidak dapat diubah. Hanya status Draft atau Perlu Revisi yang dapat diubah; batalkan pengajuan/persetujuan terlebih dahulu.",
    ], 422);
}
```

### 3.3 Peta penggantian guard

Ganti setiap blok `if ($kartu->status === 'approved') { ... 422 ... }` dengan:

```php
if ($tolak = $this->tolakBilaTerkunci($kartu)) {
    return $tolak;
}
```

| Method | Lokasi lama | Perubahan |
|---|---|---|
| `update()` | 407-414 | Hapus pengecualian `! hasRole('admin')`; pakai `tolakBilaTerkunci()` setelah `canManageKartu`. |
| `destroy()` | 518-520 | Blokir semua status non-mutable (termasuk `submitted`), bukan hanya `approved`. |
| `bulkDestroy()` | 584-587 | Sama; kartu non-mutable masuk `skipped_forbidden`. |
| `addItem()` | 674-679 | Ganti guard. |
| `updateItem()` | 830-835 | Ganti guard. |
| `removeItem()` | ~970 | Ganti guard. |
| `bulkRemoveItems()` | ~994 | Ganti guard. |
| `reorder()` | 1023-1028 | Ganti guard. |
| `cloneItem()` | 1174-1179 | Ganti guard. |
| `autoReorder()` | 1249-1254 | Ganti guard. |
| `generateItemsFromTp()` | 1944-1946 | Ganti guard. |
| `generateIndikatorFromTp()` | 2287-2289 | Ganti guard. |

Catatan: `submitForApproval`, `approve`, `cancelApproval`, `returnForRevision`, `duplicate`, `generateBank` **tidak** memakai `tolakBilaTerkunci` karena masing-masing punya aturan status/transisi sendiri. `duplicate` selalu membuat kartu draft baru (sumber boleh status apa pun yang boleh dikelola) — tidak diubah di P0.

### 3.4 Perubahan per aksi workflow

#### `submitForApproval()` (1304-1366)
- Guard status tetap `draft|revision`.
- Validasi tambahan: `KartusoalWorkflowService::dapatDiubah($kartu)` (ekuivalen); minimal 1 item; gerbang TP tetap.
- Saat update: `status=submitted`, `submitted_at=now()`, `approved_at=null`, `approval_note=null` (catatan revisi lama sudah selesai; riwayat ada di audit), `updated_by`.
- Audit `SUBMIT` (tetap).

#### `approve()` (1368-1429)
Urutan cek:
1. `KartusoalWorkflowService::peninjau($user)` → jika gagal 403 `'Hanya admin atau panitia yang dapat menyetujui kartu soal.'`
2. `canManageKartu($kartu)` → 403 (admin/panitia selalu true).
3. Status harus `submitted` → 422.
4. **SoD**: `if (KartusoalWorkflowService::penyusun($user, $kartu))` → 403 `'Penyusun atau guru pengampu kartu tidak dapat menyetujui kartu soalnya sendiri.'`
5. **Item count**: `if ($kartu->items()->count() === 0)` → 422 `'Kartu soal tidak memiliki item; kembalikan ke revisi.'`
6. Gerbang TP seperti sekarang (1396-1414).
7. Update: `status=approved`, `approved_at=now()`, `submitted_at=null`, `approval_note=trim((string)$request->input('catatan')) ?: null`, `updated_by`.
8. Audit `APPROVE` dengan catatan.

#### `returnForRevision()` (1473-1503)
1. `if (! KartusoalWorkflowService::peninjau($user))` → 403 `'Hanya admin atau panitia yang dapat mengembalikan kartu untuk revisi.'`
2. `canManageKartu` → 403 (redundan untuk peninjau, tetap dipertahankan untuk konsistensi).
3. Status harus `submitted` → 422.
4. (D2) `$catatan = trim((string) $request->input('catatan')); if ($catatan === '')` → 422 `'Catatan revisi wajib diisi.'` (tambahkan `required` di `KartusoalActionRequest` lewat aturan khusus atau cek controller; rekomendasi cek controller agar `submit`/`approve` tetap opsional).
5. Update: `status=revision`, `submitted_at=null`, `approved_at=null`, `approval_note=$catatan`, `updated_by`.
6. Audit `REVISION` dengan catatan.

#### `cancelApproval()` (1431-1471)
- Role peninjau (sudah ada 1434-1439); `canManage` (sudah ada).
- Status `submitted|approved` (sudah ada).
- Update tambah: `approval_note=null` (selain `status=draft`, `submitted_at=null`, `approved_at=null` yang sudah ada).
- Audit `CANCEL_APPROVAL`.

#### `workflowCheck()` (1505-1540)
Ganti perhitungan flag:

```php
$user = auth()->user();
$dapatDiubah = KartusoalWorkflowService::dapatDiubah($kartu);
$gerbangSubmitTerpenuhi = $kartu->items->count() > 0
    && (! $kartu->subject_id || ($validasi['tp_total'] > 0 && $validasi['pct_tp_cover'] >= KartusoalValidasiService::AMBANG_CAKUPAN_TP));

'can_submit'  => $dapatDiubah && $gerbangSubmitTerpenuhi,
'can_approve' => KartusoalWorkflowService::dapatApprove($user, $kartu),
'can_revise'  => KartusoalWorkflowService::dapatRevisi($user, $kartu),
'can_edit'    => $dapatDiubah && $this->canManageKartu($kartu),
```

`can_edit` untuk admin pada kartu approved kini `false` (konsisten dengan WP-1). `can_revise` untuk guru menjadi `false`. `can_approve` untuk pembuat admin/panitia menjadi `false`.

#### `KartusoalActionRequest`
- Tetap `catatan` opsional (`sometimes|string|max:500`); aturan wajib khusus revisi ditegakkan di controller `returnForRevision()` agar tidak memengaruhi `submit`/`approve`/`cancel`.

#### UI terkait
- `detail.blade.php`: pastikan aksi setuju/revisi mengirim `catatan` (catatan revisi wajib di modal), dan tombol approve/revisi hanya tampil bila `can_approve`/`can_revise` (cek bagaimana view saat ini memutuskan; sesuaikan dengan `workflowCheck`/variabel blade). Jika tombol memakai kondisi role saja, tambahkan `! penyusun` di sisi view atau kirim flag dari controller `show`.
- Tidak ada perubahan skema/migrasi diperlukan; kolom `approval_note`, `submitted_at`, `approved_at` sudah ada.

### 3.5 Test yang harus diubah/ditambah (WP-1)

**Test lama yang perlu disesuaikan (D1/D2):**
- `tests/Feature/KartusoalTest.php`
  - `workflow: submit → approve → cancel → revise flow` (215-271): buat user reviewer kedua (mis. `panitia` atau admin kedua) untuk langkah `approve`; admin pembuat tetap untuk `submit`, `cancel`, `return_revision`. `return_revision` kini wajib `catatan` → kirim `['catatan' => 'Perbaiki butir 1']`.
  - `workflow check returns correct permissions` (273-289): `can_approve` untuk admin pembuat = `false`; tambah request sebagai reviewer kedua → `true`.
  - `approved kartu cannot be edited or items changed` (193-213): sekarang harus lulus tanpa diubah.
  - Cek test lain yang memanggil `return_revision` tanpa catatan (mis. di file lain) → tambahkan `catatan`.
- `tests/Feature/KartusoalTujuanIntegrasiTest.php`
  - `workflow check mengekspos cakupan tp dan peringatan` (597-619): kartu dibuat `created_by => $this->admin->id`; ubah `created_by/updated_by` ke `$this->guru->id` agar admin objek peninjau (expected `can_approve` true), atau ubah ekspektasi menjadi false dan tambah cek reviewer. Rekomendasi: ubah `created_by` ke guru.

**Test baru (file baru `tests/Feature/KartusoalWorkflowP0Test.php` atau tambahan di `KartusoalTest.php`):**
1. `submitted card rejects all mutations` — data provider: `update`, `items.store`, `items.update`, `items.destroy`, `items.bulk_delete`, `items.reorder`, `items.auto_reorder`, `items.clone`, `generate_items_from_tp`, `generate_indikator_from_tp`, `destroy`, `bulk_deleted` → semua 422/403 sesuai, status tetap `submitted`, item tidak berubah.
2. `approve rejects creator and teacher owner` — admin pembuat → 403; panitia pembuat → 403; guru `created_by` → 403; guru `teacher_id` → 403; reviewer lain → 200.
3. `approve rejects empty submitted card` — kartu `submitted`, `subject_id=null`, 0 item → 422; status tetap submitted.
4. `approve clears submitted_at and stores approval_note` — assert kolom.
5. `returnForRevision only reviewer and stores note` — guru → 403; admin tanpa catatan → 422; admin dengan catatan → 200, `status=revision`, `submitted_at=null`, `approval_note` terisi; detail HTML menampilkan catatan.
6. `submit clears stale revision note and cancel clears note` — assert.
7. `admin must cancel approval before editing approved card` — update → 422; cancel → 200 (draft); update → 200.
8. `workflow check can_submit respects TP gate` — draft dengan item tanpa TP pada kartu bermapel → `can_submit` false; setelah TP memenuhi → true.

---

## 4. WP-2 — Bobot Nilai Bank dari Kartu

### 4.1 Perubahan kode

`app/Models/Kartusoal.php:259-279` (`quotaConfigFromCounts`):

```php
foreach ($labels as $type => $label) {
    $count = (int) ($counts[$type] ?? 0);
    $quota["jml_{$label}"] = $count;
    $quota["tampil_{$label}"] = $count;
    // Jangan memberi bobot 100 seragam: bobot jenis 0 membuat
    // AgregasiNilaiService memakai fallback bobot per butir (questions.weight).
    $quota["bobot_{$label}"] = 0;
}
```

Konsekuensi yang sudah diverifikasi:
- `AgregasiNilaiService::bobotJenisDariQuotas()` mengembalikan `0.0` untuk semua jenis → `totalBobotKelompok == 0` → jalur fallback `questions.weight` lintas butir (baris 150-168).
- `QuestionBank::getPlannedQuotas()` melakukan `array_merge($default, $this->quota_config)` → `bobot_* = 0` menimpa default `bobot_pg = 100`, sehingga tidak ada bobot palsu di UI bank.
- Pemanggil lain (`QuestionBankController` 223, 273, 391, 477, 752; `generateBank` 1863) otomatis ikut.
- Bobot eksplisit yang diatur admin lewat editor bank tidak tersentuh (hanya `quotaConfigFromCounts` yang berubah).

Jika D3 memilih bobot proporsional, ganti dengan porsi yang berjumlah 100 berdasarkan `count * rata-rata weight` atau jumlah butir; namun rekomendasi tetap opsi 0 + fallback per butir agar bobot butir individual tetap dihormati.

### 4.2 Test

- `tests/Feature/KartusoalBankRelasiTest.php:451`: ubah `expect($bank->quota_config['bobot_pg'])->toBe(100)` → `->toBe(0)` dan tambah `bobot_esai` = 0, `bobot_jodohkan` = 0.
- Test baru unit/feature untuk `Kartusoal::quotaConfigFromCounts(['pg' => 2, 'esai' => 1])` memastikan `jml_*`/`tampil_*` tetap dan semua `bobot_*` = 0.
- Test baru `AgregasiNilaiService`: bank dengan `quota_config = Kartusoal::quotaConfigFromCounts(['pg' => 2, 'esai' => 1])` (3 butir, weight 1 semua). Skenario 2 PG benar + esai salah → raw_score = 66.67 (bukan 50/33); 1 PG benar + esai benar → 66.67. Ikuti pola test agregasi yang sudah ada untuk membuat attempt/answers.

---

## 5. WP-3 — Generate Bank, Validasi Input, Kebocoran Error, AI

### 5.1 Gate `generateBank()` (`KartusoalController.php:1689-1695`)

```php
if ($kartu->status !== 'approved') {
    return response()->json([
        'success' => false,
        'message' => 'Kartu Soal harus berstatus Disetujui (approved) sebelum dapat di-generate menjadi Bank Soal.',
        'status_kartu' => $kartu->status,
    ], 422);
}
```

- Hapus pengecualian `hasRole(['admin', 'panitia'])` (D5).
- Test baru: admin & panitia dari kartu `draft`/`submitted`/`revision` → 422 dengan `status_kartu`; kartu `approved` → 200.
- Audit & respons existing tidak berubah.

### 5.2 Validasi input & race kode bank

Ganti bagian 1704-1717:

```php
$validated = $request->validate([
    'bank_kode'  => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/'],
    'bank_nama'  => ['nullable', 'string', 'max:150'],
    'subtes_code'=> ['nullable', 'string', 'max:50'],
]);

$code = trim((string) ($validated['bank_kode'] ?? ''));
if ($code === '') {
    $code = 'BANK-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
}
$name = trim((string) ($validated['bank_nama'] ?? '')) ?: $kartu->judul;
$subtes = trim((string) ($validated['subtes_code'] ?? '')) ?: 'GENERAL';
```

- Cek `QuestionBank::withTrashed()->where('code', $code)->exists()` tetap ada untuk pesan 409 ramah.
- Di blok `catch (\Throwable $e)` (1907-1911): `Log::error('generateBank gagal', ['kartu_id' => $kartu->id, 'exception' => $e]);` lalu respons generik:
  `['success' => false, 'message' => 'Gagal membuat bank soal. Silakan coba lagi atau hubungi admin.']` 500.
- Untuk menangani race unique constraint secara ramah: bungkus create dalam `try/catch (QueryException $e)` dan jika `$e->errorInfo[1]`/SQLSTATE menandakan duplicate 1062/23505 → 409 `'Kode Bank Soal sudah digunakan.'` sebelum fallback 500. Alternatif: `Cache::lock("bank-code:{$code}", 5)->block(3, fn () => ...)` sebelum cek+create. Rekomendasi: lock + tetap tangkap QueryException duplicate.
- Test: `bank_kode` > 50 / karakter terlarang → 422; default kode unik saat dua request berurutan; kode duplikat → 409 (existing).

### 5.3 Error leak lain

| Lokasi | Perubahan |
|---|---|
| `KartusoalController.php:2397-2404` (`generateIndikatorFromTp` catch) | `Log::warning(...)`; respons `'Gagal menghubungi layanan AI. Silakan coba lagi.'` tanpa `$e->getMessage()`. |
| `QuestionBankController.php:1371-1377` (`syncKartu` catch) | `Log::error(...)`; respons `'Gagal sinkronisasi kartu soal. Silakan coba lagi.'` tanpa `$e->getMessage()`. |
| `KartusoalController.php:1907-1911` (`generateBank` catch) | Seperti 5.2. |

Cari juga pola lain `$e->getMessage()` di controller terkait kartu sebelum merge (grep) — semua respons klien harus generik.

Test: `Http::fake` melempar exception/response gagal pada endpoint AI → pesan respons tidak memuat detail exception; assert `Log` dipanggil (opsional).

### 5.4 Throttle & `validate-coverage`

`routes/cbt.php:760-764` — tambahkan `->middleware('throttle:10,1')` untuk endpoint AI per user (angka dapat disesuaikan; existing route group tidak punya throttle):

```php
Route::post('/{id}/generate-items-from-tp', [KartusoalController::class, 'generateItemsFromTp'])
    ->middleware('throttle:10,1')->name('generate_items_from_tp');
Route::post('/{id}/generate-indikator-from-tp', [KartusoalController::class, 'generateIndikatorFromTp'])
    ->middleware('throttle:10,1')->name('generate_indikator_from_tp');
Route::post('/{id}/validate-coverage', [KartusoalController::class, 'validateCoverage'])
    ->middleware('throttle:20,1')->name('validate_coverage');
Route::post('/{id}/suggest-improvement', [KartusoalController::class, 'suggestImprovement'])
    ->middleware('throttle:10,1')->name('suggest_improvement');
```

- Ubah `validate-coverage` dari `GET` ke `POST` (D6); update `resources/views/cbt/kartusoal/detail.blade.php:1682` dari `'GET'` ke `'POST'`.
- Route name tetap `validate_coverage`; cari referensi lain di test/view dengan grep `validate_coverage`/`validate-coverage`.
- Pastikan CSRF: `apiJson` view sudah mengirim token (dipakai POST lain di file yang sama).
- Test: route methods via `Route::getRoutes()` atau feature test GET → 405, POST → 200 (fake Http jika AI key kosong).

### 5.5 `generateItemsFromTp` — fallback jujur, batas per-TP, transaksi

`KartusoalController.php:1936-2147`:
1. **Cap vs per-TP**: ganti 1981-1988:
   ```php
   if ($jumlahPerTp > 0) {
       $targetTotal = $jumlahPerTp * $tps->count();
       if ($targetTotal > 60) {
           return response()->json([
               'success' => false,
               'message' => "Jumlah yang diminta ({$targetTotal} butir) melebihi batas 60 butir per generate. Kurangi jumlah per TP atau pilih TP lebih sedikit.",
           ], 422);
       }
   } else {
       $targetTotal = $jumlah;
   }
   ```
   (Alternatif: naikkan batas; yang penting tidak memotong diam-diam dan janji per-TP terpenuhi.)
2. **Sumber hasil**: lacak `$sumber = 'ai'` vs `'template'`. Saat fallback (2067-2084) set `$sumber = 'template'`. Respons tambah `'source' => $sumber` dan pesan:
   - AI: `"Berhasil generate {$created} indikator kisi-kisi dari X TP via AI."`
   - Template: `"Layanan AI tidak tersedia; {$created} indikator dibuat dari template. Periksa dan sesuaikan sebelum diajukan."`
   - Pertimbangkan juga menandai audit `GENERATE_ITEMS_AI` vs `GENERATE_ITEMS_TEMPLATE`.
3. **Pemetaan TP**: hapus fallback round-robin 2106. Hanya terima `tp_kode` yang cocok dengan `$tpByKode`; jika tidak cocok, lewati item dan hitung `$unmatched++`; sertakan `'unmatched' => $unmatched` di respons. Bila semua tidak cocok, jangan buat item dan kembalikan 422/pesan.
4. **Transaksi**: bungkus loop `KartusoalItem::create` (2100-2137) dalam `DB::transaction(function () use (...) { ... })` dan hitung ulang `nextNomor` di dalam transaksi; jika ada error, rollback total. Pertimbangkan lock kartu (`Kartusoal::whereKey($kartu->id)->lockForUpdate()->first()`) di awal transaksi untuk mencegah race nomor dengan request lain.
5. **Test**:
   - API key kosong → item dibuat dari template, respons `source=template`, pesan tidak mengandung "via AI".
   - `jumlah_per_tp=10` dengan 7 TP → 422 (bukan 60 item).
   - AI mengembalikan `tp_kode` tak dikenal → item tidak dibuat dengan TP round-robin; `unmatched` > 0.
   - AI mengembalikan JSON valid → `source=ai`, jumlah sesuai.
   - Rollback: paksa kegagalan di item kedua (mis. mock/model event) → 0 item tersimpan.

---

## 6. WP-4 — Force Delete Kartu & Bank Terkunci

### 6.1 `destroy()` (496-544)

- Tambah guard status via `tolakBilaTerkunci()` (D7) — kartu `submitted` dan `approved` tidak bisa dihapus.
- Sebelum memutus bank: muat `questionBanks` dan cek lock tiap bank:
  ```php
  $policy = app(\App\Policies\QuestionBankPolicy::class);
  foreach ($kartu->questionBanks as $bank) {
      if ($policy->terkunci($bank)) {
          return response()->json([
              'success' => false,
              'status' => false,
              'message' => "Kartu tidak dapat dihapus paksa karena Bank Soal '{$bank->code}' sedang dipakai jadwal ujian aktif.",
              'data' => ['locked_bank_id' => $bank->id, 'locked_bank_code' => $bank->code],
          ], 422);
      }
  }
  ```
- Bungkus pemutusan relasi + `catatAudit` + `delete()` dalam `DB::transaction(function () use ($kartu, $force) { ... })`.
- Pertahankan pesan `can_force` yang sudah ada untuk kasus bank tidak terkunci.
- Muat relasi: `$kartu->loadMissing('questionBanks')` atau gunakan `$kartu->questionBanks()->get()` agar tidak query berulang.

### 6.2 `bulkDestroy()` (550-615)

- Guard status pakai `KartusoalWorkflowService::dapatDiubah($kartu)` (non-mutable → `skipped_forbidden`).
- Untuk mode `force`, cek lock tiap bank; bank terkunci → masukkan kartu ke `skippedLocked` (atau key baru `skippedActiveSchedule`) dan jangan hapus/putus bank.
- Bungkus pemrosesan dalam `DB::transaction`; bila satu kartu gagal, rollback (atau putuskan per-kartu; rekomendasi: seluruh batch atomik untuk konsistensi).
- Respons jujur:
  ```php
  $success = $deleted > 0;
  return response()->json([
      'success' => $success,
      'status' => $success,
      'message' => $deleted > 0
          ? "{$deleted} kartu soal berhasil dihapus."
          : 'Tidak ada kartu soal yang dapat dihapus.',
      'data' => [
          'deleted' => $deleted,
          'skipped_locked' => $skippedLocked,
          'skipped_forbidden' => $skippedForbid,
      ],
  ], $success ? 200 : 422);
  ```
  (Jika klien lama mengharapkan 200 untuk 0 terhapus, minimal `success=false` + 200; cek pemakai endpoint di view sebelum memilih kode status. Rekomendasi 422 agar konsisten dengan `bulkDestroy` kosong yang sudah 422 saat uuids kosong.)

### 6.3 Test WP-4

- Kartu draft dengan bank yang punya `ExamSchedule` status `active`:
  - `destroy` dengan `force=1` → 422, `kartu_soal_id` bank tetap terisi, kartu tidak terhapus.
  - tanpa `force` → 422 `can_force` (existing behavior).
  - tanpa jadwal aktif + `force=1` → 200, bank `kartu_soal_id = null`, kartu soft-deleted.
- `bulkDestroy` campuran (1 terhapus, 1 terkunci, 1 tidak berhak) → `success=true` dengan rincian; semua terkunci → `success=false`, tidak ada perubahan.
- Kartu `submitted`/`approved` tidak dapat dihapus (single & bulk).

---

## 7. Urutan Implementasi & Estimasi

| Tahap | Isi | Estimasi |
|---|---|---|
| 1 | WP-1 service + guard + workflow + update test lama | ± 1 hari |
| 2 | WP-1 test baru (matriks status × aksi × role) | ± 0,5 hari |
| 3 | WP-2 bobot + test agregasi + sesuaikan test bank | ± 0,5 hari |
| 4 | WP-3 generateBank gate/validasi/error, endpoint AI, route | ± 1 hari |
| 5 | WP-4 force delete/transaksi/bulk | ± 0,5 hari |
| 6 | Regression seluruh test Kartu Soal + Bank + Agregasi + smoke UI | ± 0,5 hari |

Total estimasi: **± 4 hari kerja** pengembangan + review/QA.

Verifikasi per tahap (PowerShell):
```powershell
php artisan test tests/Feature/KartusoalTest.php
php artisan test tests/Feature/KartusoalWorkflowP0Test.php
php artisan test tests/Feature/KartusoalTujuanIntegrasiTest.php
php artisan test tests/Feature/KartusoalBankRelasiTest.php
php artisan test tests/Feature/KartusoalInteractiveTest.php
php artisan test --filter="Agregasi"
```
Catatan: test view detail yang saat ini gagal (UI-01/UI-02) berada di luar P0; jadikan baseline terpisah agar tidak menutupi regresi P0. Jika memungkinkan, perbaiki sekalian bila penyebabnya sepele, atau tandai `->skip` dengan tiket — jangan diamkan.

---

## 8. Risiko & Mitigasi

| Risiko | Mitigasi |
|---|---|
| Test lama yang mengandalkan admin self-approve gagal (D1) | Sudah dipetakan di 3.5; ubah test memakai reviewer kedua, bukan melonggarkan aturan. |
| UI tombol approve/revisi tidak sinkron dengan flag baru | Update controller `show`/`workflowCheck` dan view; tambah test HTML `assertDontSee` untuk tombol approve pada pembuat. |
| `return_revision` tanpa `catatan` di test/view lain | Grep semua pemanggil `return_revision`/`return-for-revision`; update modal & test. |
| Bobot 0 mengubah nilai bank lama yang sudah terlanjur dibuat | Forward-only (D4); dokumentasikan di changelog/rilis; jika perlu command koreksi terpisah dengan dry-run. |
| Lock/validasi kode bank menolak kode lama yang mengandung karakter lain | Regex `[A-Za-z0-9._-]` longgar; cek data existing; bila ada kode dengan karakter lain, longgarkan regex (cukup max length + string) sesuai data nyata. |
| `bulkDestroy` 0 terhapus mengubah kode status ke 422 dan memutus klien | Cek pemakai frontend (`index.blade.php` bulk delete) sebelum mengubah status; minimal `success=false`. |
| Transaksi AI generate menahan lock lama saat panggilan AI | Panggil AI di luar transaksi; transaksi hanya membungkus penulisan item (seperti rencana 5.5). |
| Throttle mengganggu penggunaan wajar | Batas 10/menit per user (auth key); pesan 429 standar Laravel; dokumentasikan. |

---

## 9. Definition of Done P0

1. Semua guard mutasi memakai `KartusoalWorkflowService::dapatDiubah()`; tidak ada lagi `status === 'approved'` sebagai satu-satunya blokir di method mutasi (grep memastikan).
2. `approve` menolak penyusun/guru pengampu; `returnForRevision` menolak non-peninjau; `approval_note`/`submitted_at`/`approved_at` konsisten di semua transisi.
3. Admin tidak bisa `update` kartu approved tanpa `cancelApproval`; test lama `approved kartu cannot be edited` lulus.
4. `quotaConfigFromCounts()` tidak lagi memberi `bobot_* = 100`; test agregasi nilai campuran lulus.
5. `generateBank` menolak semua peran untuk kartu non-approved; input bank tervalidasi; tidak ada `$e->getMessage()` di respons JSON endpoint kartu/bank/AI.
6. Endpoint AI ber-throttle; `validate-coverage` POST; fallback template jujur; batas per-TP tidak dipotong diam-diam; penulisan item transaksional.
7. Force delete/bulk delete menolak bank terkunci jadwal aktif, transaksional, dan respons `bulkDestroy` tidak mengklaim sukses saat 0 terhapus.
8. Seluruh test Kartu Soal/Bank/Agregasi yang relevan lulus (kecuali kegagalan view UI-01/UI-02 yang didokumentasikan terpisah).

---

## 10. Daftar File yang Akan Disentuh

**Kode aplikasi**
- `app/Services/KartusoalWorkflowService.php` (baru)
- `app/Http/Controllers/KartusoalController.php`
- `app/Http/Controllers/QuestionBankController.php` (hanya catch `syncKartu`/error leak)
- `app/Models/Kartusoal.php`
- `routes/cbt.php`
- `resources/views/cbt/kartusoal/detail.blade.php` (catatan revisi wajib, validate-coverage POST, tombol aksi)

**Test**
- `tests/Feature/KartusoalWorkflowP0Test.php` (baru)
- `tests/Feature/KartusoalTest.php` (sesuaikan workflow & reviewer)
- `tests/Feature/KartusoalTujuanIntegrasiTest.php` (sesuaikan `can_approve` creator)
- `tests/Feature/KartusoalBankRelasiTest.php` (bobot 0 + gate admin)
- Tambahan test agregasi nilai (file yang sesuai pola test agregasi yang ada)

**Dokumen**
- `docs/ANALISIS_KARTU_SOAL_2026-12-29.md` (laporan analisis)
- `docs/RENCANA_PERBAIKAN_P0_KARTU_SOAL.md` (dokumen ini)
