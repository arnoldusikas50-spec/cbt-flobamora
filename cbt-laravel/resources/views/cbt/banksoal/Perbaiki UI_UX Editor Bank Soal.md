**User**

cek logika bisnis dan relasi tujuan pembelajaran-kartu soal dan bank soal sepeti di ci4

**Assistant**

Saya cek dulu memori proyek lalu telusuri kedua sisi (CI4 legacy vs Laravel).

Saya akan melakukan riset komprehensif pada codebase CodeIgniter 4 tersebut. Mari saya mulai dengan mengeksplorasi struktur folder dan mencari file-file relevan.

Mari saya baca file-file kunci secara paralel untuk memahami struktur data dan logika bisnis:

Sekarang saya perlu membaca controller bank soal dan model CBT untuk melengkapi pemahaman:

Mari saya lanjutkan membaca file-file penting untuk memahami relasi antar entitas:

Saya telah menyelesaikan riset komprehensif pada codebase CodeIgniter 4 tersebut. Berikut adalah laporan detail tentang **LOGIKA BISNIS dan RELASI ANTAR ENTITAS** (Tujuan Pembelajaran, Kartu Soal, Bank Soal) pada sistem CBT.

---

## LAPORAN RISET: LOGIKA BISNIS & RELASI CBT

### 1. STRUKTUR DATA / TABEL

#### 1.1 Tabel `e_tujuan_pembelajaran` (Tujuan Pembelajaran)
**Path File Migration**: `c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Database\Migrations\2026-03-20-000002_CreateMasterDataTables.php` (implisit melalui TujuanPembelajaranModel)

**Kolom Utama**:
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id_tujuan` | BIGINT UNSIGNED | PRIMARY KEY, Auto Increment |
| `id_guru` | INT | Pemilik/kreator TP |
| `id_mapel` | INT | Relasi ke master_mapel |
| `id_tp` | INT | Tahun Pelajaran |
| `id_smt` | INT | Semester |
| `tingkat` | INT | Kelas (7, 8, 9, dst) |
| `fase` | VARCHAR(5) | Fase Kurikulum (D, E, F) |
| `kode` | VARCHAR(20) | Kode TP |
| `kode_cp` | VARCHAR(30) | Kode Capaian Pembelajaran |
| `elemen_cp` | VARCHAR(100) | Elemen CP |
| `tujuan` | TEXT | TP ranah pengetahuan (utama) |
| `tp_sikap` | TEXT | TP ranah sikap |
| `tp_keterampilan` | TEXT | TP ranah keterampilan |
| `level_kognitif` | VARCHAR(5) | C1-C6 Taksonomi Bloom |
| `materi_pokok` | VARCHAR(255) | Materi pokok |
| `kriteria_ketercapaian` | TEXT | KKTP |
| `is_active` | TINYINT | Status aktif/nonaktif |

**Model**: `c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Models\TujuanPembelajaranModel.php` (baris 14)

---

#### 1.2 Tabel `cbt_kartu_soal` (Kartu Soal)
**Path File Migration**: `c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Database\Migrations\2026-02-20-000001_CreateCbtKartuSoalTables.php`

**Kolom Utama**:
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id_kartu` | INT UNSIGNED | PRIMARY KEY, Auto Increment |
| `uuid` | CHAR(36) | UUID untuk referensi eksternal |
| `judul` | VARCHAR(150) | Judul kartu soal |
| `deskripsi` | TEXT | Deskripsi/keterangan |
| `mapel_id` | INT | Relasi ke master_mapel |
| `kelas_id` | INT | Relasi ke master_kelas |
| `kelas_ids` | TEXT | JSON array of kelas IDs (multi-kelas) |
| `id_jenis` | INT | Jenis ujian |
| `tp_id` | INT | Tahun Pelajaran |
| `smt_id` | INT | Semester |
| `status` | TINYINT | 1=draft, 2=final |
| `workflow_status` | VARCHAR(20) | draft, submitted, approved, revisi |
| `submitted_at` | DATETIME | Waktu submit untuk approval |
| `approved_at` | DATETIME | Waktu approval |
| `approved_by` | INT | User yang approve |
| `approval_note` | TEXT | Catatan approval/revisi |
| `created_by` | INT | User pembuat |
| `updated_by` | INT | User terakhir update |
| `created_at` | DATETIME | Timestamp |
| `updated_at` | DATETIME | Timestamp |
| `deleted_at` | DATETIME | Soft delete |

**Model**: `c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Models\CbtKartuSoalModel.php` (baris 7)

---

#### 1.3 Tabel `cbt_kartu_soal_item` (Item/Butir Kartu Soal)
**Path File Migration**: `c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Database\Migrations\2026-02-20-000001_CreateCbtKartuSoalTables.php`

**Kolom Utama**:
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id_item` | INT UNSIGNED | PRIMARY KEY, Auto Increment |
| `kartu_id` | INT UNSIGNED | FK ke cbt_kartu_soal.id_kartu |
| `nomor` | INT UNSIGNED | Nomor urut soal |
| `bank_id` | INT UNSIGNED | FK ke cbt_bank_soal.id_bank (sumber) |
| `soal_id` | BIGINT UNSIGNED | FK ke cbt_soal.id_soal (sumber) |
| `jenis_soal` | TINYINT | 1=PG, 2=Kompleks, 3=Jodohkan, 4=Isian, 5=Essay, 6=Urutan, 7=Cloze |
| `id_tujuan` | BIGINT UNSIGNED | FK ke e_tujuan_pembelajaran.id_tujuan |
| `bentuk_soal` | VARCHAR(255) | Bentuk penulisan soal spesifik |
| `cp` | VARCHAR(255) | Capaian Pembelajaran |
| `materi` | VARCHAR(255) | Materi/Bahan Kajian |
| `tujuan` | TEXT | Tujuan Pembelajaran (teks) |
| `indikator_soal` | TEXT | Indikator Soal (kemampuan yang diukur) |
| `indikator_pencapaian` | TEXT | Indikator Pencapaian Kompetensi (IPK) |
| `tingkat_kesulitan` | VARCHAR(10) | mudah/sedang/sulit |
| `topik` | VARCHAR(255) | Topik materi soal |
| `level_kognitif` | VARCHAR(50) | C1-C6 atau Taksonomi Bloom |
| `estimasi_waktu` | INT | Dalam menit |
| `catatan` | TEXT | Catatan |
| `butir_soal` | LONGTEXT | Konten utama butir soal (HTML) |
| `opsi_json` | LONGTEXT | JSON opsi jawaban |
| `jawaban_benar_json` | LONGTEXT | JSON jawaban benar |
| `pembahasan` | LONGTEXT | Pembahasan soal |
| `created_at` | DATETIME | Timestamp |
| `updated_at` | DATETIME | Timestamp |

**Model**: `c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Models\CbtKartuSoalItemModel.php` (baris 7)

---

#### 1.4 Tabel `cbt_bank_soal` (Bank Soal)
**Path File Migration**: `c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Database\Migrations\2026-03-20-000003_CreateCbtCoreTables.php`

**Kolom Utama**:
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id_bank` | INT | PRIMARY KEY, Auto Increment |
| `bank_jenis_id` | INT | Jenis ujian |
| `bank_kode` | VARCHAR(255) | Kode unik bank soal |
| `bank_level` | VARCHAR(225) | Level soal |
| `bank_kelas` | LONGTEXT | JSON array kelas |
| `bank_mapel_id` | INT | FK ke master_mapel |
| `bank_guru_id` | INT | FK ke master_guru |
| `bank_nama` | VARCHAR(250) | Nama bank soal |
| `jml_soal` | INT | Jumlah soal |
| `tampil_pg` | INT | Jumlah soal PG yang ditampilkan |
| `bobot_pg` | INT | Bobot PG |
| `opsi` | INT | Jumlah opsi |
| `status` | INT | Status aktif/nonaktif |
| `subtes_code` | VARCHAR(50) | Kode subtes (TKA/TPA) |
| `subtes_nama` | VARCHAR(100) | Nama subtes |
| `kartu_soal_id` | INT UNSIGNED | FK ke cbt_kartu_soal.id_kartu |
| `id_tp` | INT | Tahun Pelajaran |
| `id_smt` | INT | Semester |
| `sync_uuid` | VARCHAR(36) | UUID untuk sync |
| `deleted_at` | DATETIME | Soft delete |

**Model**: `c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Models\CbtModel.php` (baris 13)

---

#### 1.5 Tabel `cbt_soal` (Butir Soal Aktual)
**Path File Migration**: `c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Database\Migrations\2026-03-20-000003_CreateCbtCoreTables.php` dan `2026-02-21-000001_AddTujuanIdToCbtSoal.php`

**Kolom Utama**:
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id_soal` | INT | PRIMARY KEY, Auto Increment |
| `bank_id` | INT | FK ke cbt_bank_soal.id_bank |
| `mapel_id` | INT | FK ke master_mapel |
| `jenis` | INT | 1=ganda, 2=kompleks, 3=jodohkan, 4=isian, 5=uraian |
| `nomor_soal` | INT | Nomor urut soal |
| `soal` | LONGTEXT | Konten soal |
| `opsi_a` s/d `opsi_e` | LONGTEXT | Opsi jawaban |
| `jawaban` | LONGTEXT | Kunci jawaban |
| `tampilkan` | INT | Status tampil |
| `tujuan_id` | INT UNSIGNED | **FK ke e_tujuan_pembelajaran.id_tujuan** (ditambahkan via migration 2026-02-21-000001) |
| `deleted_at` | DATETIME | Soft delete |

---

### 2. RELASI ANTAR ENTITAS (KARDINALITAS)

#### 2.1 Diagram Relasi Sederhana
```
┌──────────────────────┐         ┌────────────────────────┐         ┌──────────────────────┐
│ e_tujuan_pembelajaran│         │   cbt_kartu_soal     │         │   cbt_bank_soal      │
│         (TP)         │         │      (KARTU)         │         │      (BANK)          │
├──────────────────────┤         ├────────────────────────┤         ├──────────────────────┤
│ PK: id_tujuan        │◄────────┤ FK: mapel_id, tp_id  │         │ FK: kartu_soal_id ───┼──┐
│    id_mapel          │    1:N  │    smt_id, kelas_id  │         │    bank_mapel_id     │  │
│    id_guru           │         │                      │         │                      │  │
└──────────────────────┘         └───────────┬────────────┘         └──────────┬───────────┘  │
                                           │                                  │            │
                                           ▼                                  ▼            │
                             ┌─────────────────────────┐         ┌─────────────────────┐    │
                             │  cbt_kartu_soal_item    │         │    cbt_soal        │    │
                             │      (ITEM/BUTIR)       │         │   (BUTIR AKTUAL)   │◄───┘
                             ├─────────────────────────┤         ├────────────────────┤
                             │ PK: id_item             │         │ PK: id_soal        │
                             │ FK: kartu_id ───────────┼────────►FK: bank_id        │
                             │     bank_id ────────────┼────────►                     │
                             │     soal_id ────────────┼────────►                     │
                             │ FK: id_tujuan ──────────┼────────►                     │
                             │     (ke e_tujuan...)    │         │ FK: tujuan_id      │
                             └─────────────────────────┘         └────────────────────┘
```

#### 2.2 Kardinalitas Relasi

| Relasi | Dari | Ke | Kardinalitas | Foreign Key |
|--------|------|-----|--------------|-------------|
| TP → Kartu | `e_tujuan_pembelajaran` | `cbt_kartu_soal` | **N:M** (via mapel/tp/smt) | `mapel_id`, `tp_id`, `smt_id` |
| Kartu → Item | `cbt_kartu_soal` | `cbt_kartu_soal_item` | **1:N** | `kartu_id` |
| Item → TP | `cbt_kartu_soal_item` | `e_tujuan_pembelajaran` | **N:1** | `id_tujuan` |
| Item → Bank | `cbt_kartu_soal_item` | `cbt_bank_soal` | **N:1** | `bank_id` |
| Item → Soal | `cbt_kartu_soal_item` | `cbt_soal` | **1:1** | `soal_id` |
| Bank → Kartu | `cbt_bank_soal` | `cbt_kartu_soal` | **N:1** | `kartu_soal_id` |
| Soal → TP | `cbt_soal` | `e_tujuan_pembelajaran` | **N:1** | `tujuan_id` |

---

### 3. MODEL dan METHOD UTAMA

#### 3.1 CbtKartuSoalModel (`c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Models\CbtKartuSoalModel.php`)

**Method Relasi Kartu-Bank**:
- **Baris 562-565**: `findByUuid(string $uuid)` - Cari kartu soal berdasarkan UUID
- **Baris 567-570**: `getById(int $id)` - Cari kartu soal berdasarkan ID
- **Baris 572-589**: `getKartuByMapelKelas(int $mapelId, int $kelasId, ...)` - Ambil kartu berdasarkan mapel dan kelas
- **Baris 594-607**: `getApprovedKartuByMapel(int $mapelId, int $tpId, int $smtId, ...)` - Ambil kartu approved untuk mapel tertentu
- **Baris 613-644**: `isUsedInBankSoal(int $kartuId)` - Cek apakah kartu digunakan di bank soal
- **Baris 649-706**: `getBankSoalUsage(int $kartuId)` - Ambil daftar bank soal yang menggunakan kartu

#### 3.2 CbtKartuSoalItemModel (`c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Models\CbtKartuSoalItemModel.php`)

**Method Relasi Item-Tujuan**:
- **Baris 539-542**: `getItems(int $kartuId)` - Ambil semua item dalam kartu
- **Baris 576-581**: `getLinkedTujuanCount(int $kartuId)` - Hitung item yang terlink ke tujuan
- **Baris 587-596**: `getLinkedTujuanUniqueCount(int $kartuId)` - Hitung distinct tujuan yang terlink
- **Baris 644-724**: `baseItemsWithTujuanQuery(...)` - Base query dengan JOIN ke `e_tujuan_pembelajaran` dan `cbt_soal`
- **Baris 726-744**: `getItemsGroupedByTujuan(int $kartuId)` - Group item berdasarkan tujuan

**Query JOIN penting** (Baris 644-724):
```php
// JOIN ke cbt_soal untuk mendapatkan data bank soal
$builder->join('cbt_soal', '(cbt_soal.id_soal = cbt_kartu_soal_item.soal_id OR (...)))', 'left');

// JOIN ke e_tujuan_pembelajaran untuk mendapatkan data tujuan
$builder->join('e_tujuan_pembelajaran', 'e_tujuan_pembelajaran.id_tujuan = cbt_kartu_soal_item.id_tujuan', 'left');
```

#### 3.3 TujuanPembelajaranModel (`c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Models\TujuanPembelajaranModel.php`)

**Method Utama**:
- **Baris 132-237**: `getTujuanByGuru(int $id_guru, ...)` - Ambil TP berdasarkan guru dengan **subquery untuk menghitung penggunaan di kartu soal dan bank soal**:
  ```php
  // Hitung penggunaan di kartu soal
  $builder->select("(SELECT COUNT(*) FROM cbt_kartu_soal_item ksi 
      INNER JOIN cbt_kartu_soal ks ON ksi.kartu_id = ks.id_kartu 
      WHERE ksi.id_tujuan = t.id_tujuan AND ks.deleted_at IS NULL 
      AND ks.workflow_status IN ('submitted','approved')) as used_in_kartu");
  
  // Hitung penggunaan di cbt_soal
  $builder->select("(SELECT COUNT(*) FROM cbt_soal WHERE tujuan_id = t.id_tujuan) as used_in_soal");
  ```

- **Baris 434-461**: `isUsed(int $id_tujuan)` - Cek apakah TP digunakan di kartu soal atau bank soal

#### 3.4 CbtModel (`c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Models\CbtModel.php`)

**Method Relasi Bank-Kartu**:
- **Baris 607-632**: Query dengan JOIN ke `cbt_kartu_soal`:
  ```php
  $builder = $this->db->table('cbt_bank_soal a');
  $builder->join('cbt_kartu_soal k', 'a.kartu_soal_id = k.id_kartu', "left");
  ```

- **Baris 1834-1836**: Query soal dengan JOIN ke tujuan:
  ```php
  $builder->join('cbt_kartu_soal_item b', 'a.id_soal = b.soal_id', 'left');
  $builder->join('cbt_kartu_soal c', 'b.kartu_id = c.id_kartu', 'left');
  $builder->join('e_tujuan_pembelajaran d', 'COALESCE(b.id_tujuan, a.tujuan_id) = d.id_tujuan', 'left');
  ```

---

### 4. CONTROLLER / ALUR BISNIS

#### 4.1 Cbtbanksoal Controller (`c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Controllers\Cbtbanksoal.php`)

**Method Utama untuk Relasi Kartu-Bank**:

**A. `saveBank()` - Baris 723-950**: Menyimpan/memperbarui bank soal dengan validasi workflow kartu soal
```php
// Baris 733: Ambil kartu_soal_id dari POST
$kartuSoalId = (int) ($this->request->getPost('kartu_soal') ?: 0);

// Baris 753-766: Validasi workflow untuk guru
$workflowStatus = $this->getWorkflowStatusForGuru($mapelId, $kartuSoalId > 0 ? $kartuSoalId : null);
if (($workflowStatus['tujuan_count'] ?? 0) <= 0) {
    return $this->response->setJSON([
        'status' => false,
        'message' => 'Mapel ini belum memiliki Tujuan Pembelajaran. Lengkapi alur: Tujuan Pembelajaran -> Kartu Soal -> Bank Soal.',
        ...
    ]);
}

// Baris 768-798: Validasi kartu soal harus approved dan punya item
if ($kartuSoalId > 0) {
    $kartu = $this->kartu->find($kartuSoalId);
    // Validasi: mapel, tp/smt, jenis, dan workflow_status == 'approved'
    $plannedItems = $this->kartuItems->where('kartu_id', $kartuSoalId)->countAllResults();
    if ($plannedItems <= 0) {
        return $this->response->setJSON(['status' => false, 'message' => 'Kartu Soal belum memiliki item rencana soal.']);
    }
}

// Baris 882: Simpan kartu_soal_id ke data bank
'kartu_soal_id' => $kartuSoalId > 0 ? $kartuSoalId : null,
```

**B. `generateSoalFromKartu()` - Baris 2341-2474**: Generate butir soal dari kisi-kisi kartu soal
```php
// Baris 2377-2382: Ambil item kisi-kisi
$item = $db->table('cbt_kartu_soal_item')
    ->where('id_item', $itemId)
    ->get()->getRow();

// Baris 2386-2397: Validasi silang kartu <-> bank (mapel harus sama)
$kartuItem = $db->table('cbt_kartu_soal')
    ->where('id_kartu', (int) ($item->kartu_id ?? 0))
    ->get()->getRow();
if ((int) ($kartuItem->mapel_id ?? 0) !== (int) ($bankInfo->bank_mapel_id ?? 0)) {
    return $this->response->setJSON(['status' => false, 'message' => 'Mapel kartu soal tidak sama dengan mapel bank soal.']);
}

// Baris 2443: Simpan tujuan_id ke data soal
'tujuan_id'   => !empty($item->id_tujuan) ? (int) $item->id_tujuan : null,

// Baris 2456-2462: Tautkan butir soal ke item kisi-kisi
$db->table('cbt_kartu_soal_item')
    ->where('id_item', $itemId)
    ->update([
        'soal_id'    => $insertedId,
        'bank_id'    => $bankId,
        'updated_at' => date('Y-m-d H:i:s'),
    ]);
```

**C. `getKartuOptions()` - Baris 284-355**: Ambil opsi kartu soal untuk dropdown bank soal
```php
// Baris 291-293: Parameter filter
$mapelId = (int) ($this->request->getGet('mapel_id') ?? 0);
$jenisId = (int) ($this->request->getGet('jenis_id') ?? 0);
$currentKartuId = (int) ($this->request->getGet('current_kartu_id') ?? 0);

// Baris 315-330: Query kartu soal yang approved dengan count item
$kartuList = $this->kartu
    ->where('mapel_id', $mapelId)
    ->where('tp_id', $tp->id_tp)
    ->where('smt_id', $smt->id_smt)
    ->where('workflow_status', 'approved')
    ->where('deleted_at', null)
    ->findAll();

foreach ($kartuList as $k) {
    $itemCount = $this->kartuItems->where('kartu_id', $k->id_kartu)->countAllResults();
    $linkedTujuan = $this->kartuItems->getLinkedTujuanUniqueCount($k->id_kartu);
}
```

**D. Workflow dan Validasi - Baris 1206-1410**: Sistem workflow kartu soal
```php
// Baris 1206-1253: getKartuSoalForCurrentScope() - Ambil kartu soal untuk scope guru saat ini
private function getKartuSoalForCurrentScope(?int $createdByUserId = null): array {
    $tp = $this->dashboard->getTahunActive();
    $smt = $this->dashboard->getSemesterActive();
    $guru = $this->getCurrentGuruProfile();
    
    // Jika guru, hanya ambil kartu soal yang dibuat oleh guru tersebut atau yang sudah approved
    if ($this->isGuru()) {
        return $this->kartu->getApprovedKartuByMapel((int)$mapel->id_mapel, (int)$tp->id_tp, (int)$smt->id_smt);
    }
}

// Baris 1254-1316: validateBankWorkflowForGuru() - Validasi workflow untuk pembuatan bank soal
private function validateBankWorkflowForGuru(?object $bankInfo, ?int $jenis = null): array {
    $kartuId = (int) ($bankInfo->kartu_soal_id ?? 0);
    $mapelId = (int) ($bankInfo->bank_mapel_id ?? 0);
    
    // Cek status kartu soal
    if ($kartuId > 0) {
        $kartu = $this->kartu->find($kartuId);
        $workflowStatus = strtolower(trim((string) ($kartu->workflow_status ?? 'draft')));
        
        // Bank soal hanya bisa dibuat dari kartu dengan status approved
        if ($workflowStatus !== 'approved') {
            return [false, 'Kartu Soal belum disetujui. Status saat ini: ' . $workflowStatus];
        }
    }
}

// Baris 1317-1343: getPlannedQuotaByJenis() - Ambil kuota yang direncanakan per jenis soal
private function getPlannedQuotaByJenis(?object $bankInfo, int $jenis): array {
    $kartuId = (int) ($bankInfo->kartu_soal_id ?? 0);
    
    // Hitung jumlah item yang direncanakan di kartu soal per jenis
    $planned = $this->kartuItems
        ->where('kartu_id', $kartuId)
        ->where('jenis_soal', $jenis)
        ->countAllResults();
    
    // Hitung jumlah soal yang sudah ada di bank soal per jenis
    $actual = $this->cbt->countSoalByBankAndJenis((int)$bankInfo->id_bank, $jenis);
    
    return ['planned' => $planned, 'actual' => $actual, 'remaining' => max(0, $planned - $actual)];
}
```

---

### 4. VIEW (TAMPILAN)

#### 4.1 Form Kartu Soal (`c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Views\cbt\kartusoal\form.php`)

**Field yang Ditampilkan**:
- **Baris 99-111**: Dropdown Mapel (`mapel_id`)
- **Baris 121-124**: Multi-select Kelas (`kelas_ids[]`)
- **Baris 132-140**: Dropdown Jenis Ujian (`id_jenis`)
- **Baris 146-157**: Dropdown Tahun Pelajaran (`tp_id`)
- **Baris 163-174**: Dropdown Semester (`smt_id`)
- **Baris 177-188**: Input Judul Kartu Soal (`judul`)

**Status Workflow** (Baris 16-22):
```php
$wfProps = [
    'approved' => ['Disetujui', 'success', 'check-circle-fill'],
    'submitted' => ['Menunggu Validasi', 'info', 'hourglass-split'],
    'revisi' => ['Perlu Revisi', 'warning', 'exclamation-circle-fill'],
    'draft' => ['Draft', 'secondary', 'pencil-fill']
];
```

---

### 5. ROUTES (ENDPOINT)

**File**: `c:\Users\USER\Downloads\sts.ikas.my.id (1)\app\Config\Routes.php`

#### 5.1 Routes untuk Kartu Soal
```php
// Group Kartu Soal - Filtered by auth
$routes->group('cbtkartusoal', ['filter' => 'auth'], function ($routes) {
    $routes->get('/', 'Cbtkartusoal::index');
    $routes->get('detail/(:segment)', 'Cbtkartusoal::detail/$1');
    $routes->get('create', 'Cbtkartusoal::create');
    $routes->get('edit/(:segment)', 'Cbtkartusoal::edit/$1');
    $routes->post('save', 'Cbtkartusoal::save');
    $routes->post('delete', 'Cbtkartusoal::delete');
    $routes->post('bulkDelete', 'Cbtkartusoal::bulkDelete');
    $routes->post('addItem', 'Cbtkartusoal::addItem');
    $routes->post('updateItem', 'Cbtkartusoal::updateItem');
    $routes->post('cloneItem', 'Cbtkartusoal::cloneItem');
    $routes->post('removeItem', 'Cbtkartusoal::removeItem');
    $routes->post('reorder', 'Cbtkartusoal::reorder');
    $routes->post('autoReorder', 'Cbtkartusoal::autoReorder');
    $routes->post('generateAiItems', 'Cbtkartusoal::generateAiItems');
    $routes->post('generateItemSoalContent', 'Cbtkartusoal::generateItemSoalContent');
    $routes->post('saveGeneratedItems', 'Cbtkartusoal::saveGeneratedItems');
    $routes->post('workflowCheck', 'Cbtkartusoal::workflowCheck');
    $routes->get('tujuanByMapel', 'Cbtkartusoal::tujuanByMapel');
    $routes->post('submitForApproval', 'Cbtkartusoal::submitForApproval');
    $routes->post('approve', 'Cbtkartusoal::approve');
    $routes->post('returnForRevision', 'Cbtkartusoal::returnForRevision');
    $routes->post('cancelApproval', 'Cbtkartusoal::cancelApproval');
    $routes->post('apiKelasByMapel', 'Cbtkartusoal::apiKelasByMapel');
    $routes->get('apiGetItems/(:segment)', 'Cbtkartusoal::apiGetItems/$1');
    $routes->get('apiGetKartu/(:segment)', 'Cbtkartusoal::apiGetKartu/$1');
    $routes->get('apiGetTujuan/(:segment)', 'Cbtkartusoal::apiGetTujuan/$1');
    $routes->get('apiBanks', 'Cbtkartusoal::apiBanks');
    $routes->get('apiSoalByBank/(:num)', 'Cbtkartusoal::apiSoalByBank/$1');
    $routes->get('apiSoalFull/(:num)', 'Cbtkartusoal::apiSoalFull/$1');
    $routes->get('apiSoalByNomor/(:num)/(:num)', 'Cbtkartusoal::apiSoalByNomor/$1/$2');
    $routes->get('apiSearchBankSoal/(:segment)', 'Cbtkartusoal::apiSearchBankSoal/$1');
    $routes->post('importFromBank', 'Cbtkartusoal::importFromBank');
    $routes->get('printPdf/(:segment)', 'Cbtkartusoal::printPdf/$1');
    $routes->get('printPdfPaket/(:segment)/(:num)', 'Cbtkartusoal::printPdfPaket/$1/$2');
    $routes->post('apiGenerateKisiSekolah', 'Cbtkartusoal::apiGenerateKisiSekolah');
    $routes->post('apiDistribusiTarget', 'Cbtkartusoal::apiDistribusiTarget');
    $routes->post('apiDashboardKisiSekolah', 'Cbtkartusoal::apiDashboardKisiSekolah');
    $routes->post('apiValidasiKurikulum', 'Cbtkartusoal::apiValidasiKurikulum');
    $routes->post('apiGeneratePerKelas', 'Cbtkartusoal::apiGeneratePerKelas');
    $routes->post('apiAnalisisDistribusi/(:segment)', 'Cbtkartusoal::apiAnalisisDistribusi/$1');
    $routes->post('apiValidasiMateri/(:segment)', 'Cbtkartusoal::apiValidasiMateri/$1');
    $routes->post('duplicate', 'Cbtkartusoal::duplicate');
    $routes->post('approveKepsek', 'Cbtkartusoal::approveKepsek');
    $routes->post('resyncItemsFromTp/(:num)', 'Cbtkartusoal::resyncItemsFromTp/$1');
    $routes->post('generateBankFromKartu', 'Cbtkartusoal::generateBankFromKartu');
});
```

#### 5.2 Routes untuk Bank Soal
```php
// Group Bank Soal - Filtered by auth
$routes->group('cbtbanksoal', ['filter' => 'auth'], function ($routes) {
    $routes->get('/', 'Cbtbanksoal::index');
    $routes->get('getMapelGuru', 'Cbtbanksoal::getMapelGuru');
    $routes->get('getKelasLevel', 'Cbtbanksoal::getKelasLevel');
    $routes->get('getKartuOptions', 'Cbtbanksoal::getKartuOptions');
    $routes->get('checkWorkflow', 'Cbtbanksoal::checkWorkflow');
    $routes->get('apiGetKartuSummary', 'Cbtbanksoal::apiGetKartuSummary');
    $routes->post('addBank', 'Cbtbanksoal::addBank');
    $routes->get('checkBankStatus/(:num)', 'Cbtbanksoal::checkBankStatus/$1');
    $routes->get('editBank/(:num)', 'Cbtbanksoal::editBank/$1');
    $routes->post('saveBank', 'Cbtbanksoal::saveBank');
    $routes->post('deleteBank', 'Cbtbanksoal::deleteBank');
    $routes->post('copyBankSoal/(:num)', 'Cbtbanksoal::copyBankSoal/$1');
    $routes->post('deleteAllBank', 'Cbtbanksoal::deleteAllBank');
    $routes->post('import/(:num)', 'Cbtbanksoal::import/$1');
    $routes->post('uploadSoal', 'Cbtbanksoal::uploadSoal');
    $routes->post('uploadSoalImage', 'Cbtbanksoal::uploadSoalImage');
    $routes->post('resetNumber', 'Cbtbanksoal::resetNumber');
    $routes->get('get_detail', 'Cbtbanksoal::get_detail');
    $routes->get('detail/(:num)', 'Cbtbanksoal::detail/$1');
    $routes->get('buatsoal/(:num)', 'Cbtbanksoal::buatsoal/$1');
    $routes->post('getSoalByNomor', 'Cbtbanksoal::getSoalByNomor');
    $routes->post('tambahSoal', 'Cbtbanksoal::tambahSoal');
    $routes->post('generateSoalFromKartu', 'Cbtbanksoal::generateSoalFromKartu');
    $routes->post('saveSoal', 'Cbtbanksoal::saveSoal');
    $routes->post('save_soal_ajax', 'Cbtbanksoal::save_soal_ajax');
    $routes->post('hapusSoal', 'Cbtbanksoal::hapusSoal');
    $routes->post('saveSelected', 'Cbtbanksoal::saveSelected');
    $routes->post('do_pindah_bank', 'Cbtbanksoal::do_pindah_bank');
    $routes->post('cleanup_images', 'Cbtbanksoal::cleanup_images');
    $routes->get('getGuruMapel', 'Cbtbanksoal::getGuruMapel');
    $routes->post('generate_ai', 'Cbtbanksoal::generate_ai');
    $routes->post('save_ai_generated', 'Cbtbanksoal::save_ai_generated');
    $routes->post('generate_similar_ai', 'Cbtbanksoal::generate_similar_ai');
    $routes->post('paraphrase_ai', 'Cbtbanksoal::paraphrase_ai');
    $routes->post('tidy_ai', 'Cbtbanksoal::tidy_ai');
    $routes->post('tidy_manual', 'Cbtbanksoal::tidy_manual');
    $routes->get('apiGetKartuItems', 'Cbtbanksoal::apiGetKartuItems');
    $routes->get('apiGetTujuanByMapel', 'Cbtbanksoal::apiGetTujuanByMapel');
    $routes->post('generate_image', 'Cbtbanksoal::generate_image');
    $routes->get('checkDeadline', 'Cbtbanksoal::checkDeadline');
    $routes->post('exportBackup/(:num)', 'Cbtbanksoal::exportBackup/$1');
    $routes->post('doRestore', 'Cbtbanksoal::doRestore');
});
```

---

### 6. ATURAN BISNIS (BUSINESS RULES)

#### 6.1 Alur Workflow (Tujuan → Kartu → Bank)

```
┌─────────────────────────────────────────────────────────────────────────────┐
│  STEP 1: TUJUAN PEMBELAJARAN (e_tujuan_pembelajaran)                        │
│  - Guru membuat Tujuan Pembelajaran (TP) per mapel                         │
│  - TP berisi: kode CP, elemen CP, tujuan (ranah pengetahuan),               │
│    tp_sikap, tp_keterampilan, level_kognitif (C1-C6), materi_pokok        │
└─────────────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  STEP 2: KARTU SOAL (cbt_kartu_soal)                                       │
│  - Guru membuat Kartu Soal berdasarkan TP yang sudah ada                   │
│  - Kartu Soal berisi: judul, mapel_id, kelas_ids, jenis ujian, tp/smt      │
│  - Workflow status: draft → submitted → approved/revisi                    │
│  - Kartu Soal harus di-APPROVE sebelum bisa digunakan di Bank Soal        │
└─────────────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  STEP 3: ITEM KARTU SOAL (cbt_kartu_soal_item)                             │
│  - Guru mengisi butir-butir kisi-kisi di dalam Kartu Soal                  │
│  - Setiap item berisi: nomor, id_tujuan (relasi ke TP), jenis_soal,        │
│    materi, indikator_soal, level_kognitif, tingkat_kesulitan, dst          │
│  - Item bisa di-generate oleh AI atau diisi manual                         │
└─────────────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  STEP 4: BANK SOAL (cbt_bank_soal)                                           │
│  - Guru membuat Bank Soal dan mengaitkannya ke Kartu Soal (kartu_soal_id)  │
│  - Validasi: Kartu Soal harus approved dan punya item                      │
│  - Alur pembuatan soal:                                                    │
│    a. generateSoalFromKartu() → buat butir soal dari item kisi-kisi       │
│    b. Item kisi-kisi di-link ke soal via soal_id dan bank_id                │
│    c. tujuan_id dari item kisi-kisi disalin ke cbt_soal.tujuan_id           │
└─────────────────────────────────────────────────────────────────────────────┘
```

#### 6.2 Aturan Validasi Utama

| Aturan | Lokasi Kode | Deskripsi |
|--------|-------------|-----------|
| TP harus ada sebelum buat kartu | `Cbtkartusoal.php:754-761` | Mapel harus punya Tujuan Pembelajaran sebelum bisa buat Kartu Soal |
| Kartu harus approved | `Cbtbanksoal.php:785-792` | Bank soal hanya bisa diikat ke Kartu Soal dengan status `approved` |
| Mapel harus sama | `Cbtbanksoal.php:776-778` | Mapel di Kartu Soal harus sama dengan mapel di Bank Soal |
| Periode harus sama | `Cbtbanksoal.php:779-781` | TP dan Semester di Kartu Soal harus sama dengan Bank Soal |
| Item tidak boleh kosong | `Cbtbanksoal.php:794-797` | Kartu Soal harus memiliki item rencana soal sebelum bisa digunakan |
| Quota jenis soal | `Cbtbanksoal.php:1317-1343` | Jumlah soal per jenis tidak boleh melebihi yang direncanakan di kartu |

---

### 7. KESIMPULAN

Berdasarkan riset yang dilakukan pada codebase CodeIgniter 4 di `c:\Users\USER\Downloads\sts.ikas.my.id (1)\app`, ditemukan arsitektur **CBT (Computer Based Test)** dengan relasi **Tiga Entitas Utama**:

1. **Tujuan Pembelajaran** (`e_tujuan_pembelajaran`) - Master data kompetensi/CP
2. **Kartu Soal** (`cbt_kartu_soal`) - Blueprint/kisi-kisi ujian dengan workflow approval
3. **Bank Soal** (`cbt_bank_soal`) - Wadah soal aktual yang diikat ke kartu

**Relasi kunci**:
- **Kartu → Tujuan**: N:M via `mapel_id`, `tp_id`, `smt_id`
- **Kartu → Item**: 1:N via `kartu_id` di `cbt_kartu_soal_item`
- **Item → Tujuan**: N:1 via `id_tujuan`
- **Item → Bank/Soal**: 1:1 via `bank_id` dan `soal_id`
- **Bank → Kartu**: N:1 via `kartu_soal_id`

**Alur bisnis utama**: Tujuan Pembelajaran → Kartu Soal (dibuat, diisi item, di-submit, di-approve) → Bank Soal (dibuat dan diikat ke kartu approved) → Generate Soal dari item kisi-kisi.

**Sistem tidak ditemukan** tabel `cbt_tujuan_pembelajaran` yang terpisah, melainkan menggunakan tabel `e_tujuan_pembelajaran` yang dikelola oleh `TujuanPembelajaranModel`.

Sekarang audit sisi Laravel.

Saya akan melakukan riset komprehensif pada codebase Laravel 11 untuk memetakan logika bisnis dan relasi antar entitas. Mari saya mulai dengan eksplorasi struktur dan pencarian file-file relevan.

<tool_code>
LS:0<|tool_call_argument_begin|>{"path": "c:\\Users\\USER\\Downloads\\sts.ikas.my.id (1)\\cbt-laravel"}
LS:1<|tool_call_argument_begin|>{"path": "c:\\Users\\USER\\Downloads\\sts.ikas.my.id (1)\\cbt-laravel\\database\\migrations"}
Glob:2<|tool_call_argument_begin|>{"pattern": "**/*{Kartu,kartu,QuestionBank,Question}*.php", "path": "c:\\Users\\USER\\Downloads\\sts.ikas.my.id (1)\\cbt-laravel\\app\\Models"}
Glob:3<|tool_call_argument_begin|>{"pattern": "**/*{tujuan,objective}*.php", "path": "c:\\Users\\USER\\Downloads\\sts.ikas.my.id (1)\\cbt-laravel"}
</tool_code>

---

