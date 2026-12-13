# Analisis: Kartu Soal (Kisi-kisi) & Integrasi AI — Kepatuhan Regulasi

Dokumen ini menganalisis modul **Kartu Soal (Kisi-kisi)** pada aplikasi CBT
Flobamora terhadap regulasi pendidikan, menemukan gap, dan memberi rekomendasi —
khususnya terkait integrasi AI.

## 1. Regulasi & Standar yang Berlaku

| Regulasi | Poin Relevan |
|---|---|
| **Permendikbudristek No. 16/2022** (Standar Proses) | Kisi-kisi harus memuat: kompetensi, materi, indikator, level kognitif, bentuk soal, jumlah soal. |
| **BNSP / Standar Penulisan Soal** | Kisi-kisi harus representatif (proporsional materi, cakupan TP ≥ 70%, distribusi kognitif). |
| **Kurikulum Merdeka** | Kisi-kisi harus selaras dengan CP/ATP/TP per fase & tingkat. |
| **Permendikbud No. 3/2020** (Penilaian) | Asesmen valid, reliabel, adil; kisi-kisi jadi dasar perakitan soal. |

## 2. Kondisi Modul Kartu Soal Saat Ini

### Struktur
- `Kartusoal` (header): judul, deskripsi, subject_id, teacher_id, level, academic_year_id, academic_semester_id, exam_type_id, status, submitted_at, approved_at.
- `KartusoalItem`: kartu_soal_id, bank_id?, soal_id?, question_type, tujuan_pembelajaran_id, nomor, materi, indikator_soal, level_kognitif, tingkat_kesulitan, estimated_minutes, catatan, butir_soal, opsi_json, jawaban_benar_json, pembahasan.
- `KartusoalAudit`: audit trail (aksi, detail, ip, user_agent, waktu).

### Fitur yang ada
- CRUD kartu soal (admin/panitia/guru, guru hanya miliknya).
- Item CRUD: tambah, edit, hapus, bulk remove, reorder, auto-reorder, clone, duplicate kartu.
- Workflow approval: draft → submitted → approved/revision/rejected.
- Validasi mutu: `KartusoalValidasiService` (materi dominan ≤40%, cakupan TP ≥70%, minimal 5 item).
- Cetak PDF (per kartu / per paket bank).
- Generate bank soal dari kartu approved.
- Sinkronisasi bank ↔ kartu (`syncKartu`, `checkSyncStatus`).
- Audit trail (KartusoalAudit).
- AI: `generateItemsFromTp` (generate kisi-kisi dari TP), `validateCoverage` (TP coverage + saran AI).

### Integrasi AI Kartu Soal
- ✅ Generate item kisi-kisi dari TP terpilih (Gemini).
- ✅ Validasi ketercakupan TP + saran AI untuk TP yang belum.
- ❌ Tidak ada validasi distribusi kognitif (Bloom) per kartu.
- ❌ Tidak ada validasi kesesuaian jenis soal dengan alokasi waktu.
- ❌ Tidak ada generate butir_soal blueprint dari indikator (hanya generate item kisi).
- ❌ Tidak ada saran perbaikan kisi (materi dominan, TP kurang).
- ❌ Tidak ada audit trail perubahan item (hanya aksi, bukan diff).

## 3. Gap vs. Regulasi

### A. Kepatuhan Struktural
| Aspek Regulasi | Status | Catatan |
|---|---|---|
| Kompetensi/materi/indikator | ✅ | Kolom materi, indikator_soal |
| Level kognitif (Bloom) | ✅ | Kolom level_kognitif (C1-C6) |
| Bentuk soal | ✅ | question_type (pg/pgk/jodohkan/isian/esai) |
| Jumlah soal | ✅ | nomor + total item |
| Proporsionalitas materi | ✅ | Validasi ≤40% dominan |
| Cakupan TP ≥70% | ✅ | Validasi + saran AI |
| Minimal item | ✅ | ≥5 item |
| Distribusi kognitif | ❌ | Tidak divalidasi (mis. HOTS ≥30%) |
| Kesesuaian jenis soal vs alokasi waktu | ❌ | estimated_minutes ada tapi tidak divalidasi |
| Kesesuaian dengan fase/tingkat | ⚠️ | level disimpan tapi tidak divalidasi terhadap fase |
| Approval workflow | ✅ | draft→submitted→approved/revision |
| Audit trail | ✅ | KartusoalAudit (aksi-level) |
| Versi kartu soal | ❌ | Tidak ada versioning |
| Multi-reviewer | ❌ | Satu approver (canManageKartu) |
| Cetak kisi-kisi | ✅ | PDF per kartu/per paket |

### B. Gap Integrasi AI
1. **Validasi distribusi kognitif**: AI belum mengecek apakah HOTS (C4-C6) ≥ 30%.
2. **Saran perbaikan kisi**: AI belum menyarankan perbaikan saat materi dominan / TP kurang (validateCoverage ada saran tapi hanya untuk TP).
3. **Generate butir_soal blueprint**: `generateItemsFromTp` membuat item kisi, tapi `butir_soal` dari AI; belum ada validasi kualitas butir.
4. **Generate kisi dari analisis butir**: setelah ujian, AI bisa sarankan perbaikan kisi berdasarkan analisis (TK, DB rendah).
5. **Tidak ada audit trail perubahan item**: KartusoalAudit mencatat aksi (ADD_ITEM, dll) tapi tidak diff nilai.

### C. Gap Regulasi Lain
6. **Tidak ada validasi kesesuaian jenis soal dengan alokasi waktu**: estimated_minutes ada tapi tidak divalidasi total vs durasi ujian.
7. **Tidak ada validasi kesesuaian dengan fase Kurikulum Merdeka**: level disimpan tapi tidak dicek (Fase E untuk kelas 10).
8. **Tidak ada multi-reviewer**: approval hanya satu user.
9. **Tidak ada versioning**: edit langsung menimpa.

## 4. Rekomendasi

### Prioritas Tinggi
1. **Validasi distribusi kognitif**: tambah ambang HOTS ≥30% (C4-C6) di KartusoalValidasiService + saran AI.
2. **Generate butir_soal blueprint dari indikator**: AI generate butir soal lengkap dari item kisi (sudah ada generateItemsFromTp, perlu perbaikan kualitas).
3. **Validasi kesesuaian fase/tingkat**: cek level vs fase Kurikulum Merdeka.

### Prioritas Sedang
4. **Audit trail perubahan item**: simpan diff (old vs new) di KartusoalAudit.
5. **Validasi alokasi waktu**: total estimated_minutes vs durasi ujian.
6. **Saran perbaikan kisi**: AI sarankan perbaikan saat validasi gagal (materi dominan, TP kurang, HOTS kurang).

### Prioritas Rendah
7. **Multi-reviewer**: approval workflow dengan beberapa reviewer.
8. **Versioning**: simpan history kartu soal.
9. **Generate kisi dari analisis butir**: AI sarankan perbaikan kisi berdasarkan hasil analisis ujian.

## 5. Titik Integrasi AI yang Disarankan

| Fitur | Lokasi | Input | Output |
|---|---|---|---|
| Generate kisi-kisi dari TP | ✅ Sudah ada | kartu_id, tp_ids, jumlah | item kisi |
| Validasi ketercakupan TP | ✅ Sudah ada | kartu_id | covered/missing + saran |
| Validasi distribusi kognitif | KartusoalValidasiService | kartu_id | warning HOTS < 30% |
| Saran perbaikan kisi | KartusoalController | kartu_id | saran AI |
| Generate butir_soal dari indikator | QuestionBankController | item_id | butir soal |
| Generate kisi dari analisis butir | QualityDashboardController | schedule_id | saran perbaikan kisi |

## 6. Prinsip Kepatuhan

1. Kisi-kisi harus **representatif** (proporsional materi, cakupan TP ≥70%, HOTS ≥30%).
2. Kisi-kisi harus **selaras** dengan CP/ATP/TP per fase & tingkat.
3. Kisi-kisi harus **terukur** (level kognitif, kesulitan, estimated minutes).
4. Audit trail untuk **transparansi**.
5. AI = asisten, guru = penanggung jawab.

## 7. Status Saat Ini

- Validasi mutu: materi dominan, cakupan TP, minimal item ✅.
- AI: generate kisi-kisi dari TP, validasi ketercakupan TP + saran ✅.
- Gap terbesar: **validasi distribusi kognitif (HOTS) belum ada**; **validasi kesesuaian fase/tingkat belum ada**; **audit trail perubahan item belum ada**.

## 8. Rekomendasi Prioritas

1. **Tinggi**: Validasi distribusi kognitif (HOTS ≥30%) + saran AI.
2. **Tinggi**: Validasi kesesuaian fase/tingkat Kurikulum Merdeka.
3. **Sedang**: Audit trail perubahan item + validasi alokasi waktu.
4. **Sedang**: Saran perbaikan kisi dari validasi.
5. **Rendah**: Multi-reviewer + versioning + generate kisi dari analisis butir.

## 9. Tindak lanjut `generateItemsFromTp()`

Prompt generate kisi kini diselaraskan dengan panduan Kurikulum Merdeka:

- Menyebut rujukan **Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025**.
- Mengirim **kelas, fase** (dari `kartu.level`) dan **kode/elemen CP** milik TP terpilih,
  sehingga butir tidak melebar keluar TP.
- Meminta `tp_kode` per item, agar relasi butir mengikuti TP yang ditulis AI, bukan
  hanya giliran urutan. Kode tak dikenal jatuh ke giliran seperti sebelumnya.
- Menetapkan kaidah: indikator berformat "Disajikan [stimulus], murid dapat [KKO]
  [materi]", level kognitif selaras KKO dan tidak di bawah level TP, sekurang-kurangnya
  30% HOTS bila meminta 3 item atau lebih, jenis soal terbatas pada enum yang dipakai
  aplikasi, serta `estimated_minutes` 5–15 dan kunci ada di opsi.
- Hasil AI dipangkas tepat sejumlah `jumlah` dan nilai di luar kaidah dibersihkan
  (level C1–C6, jenis soal, kesulitan 1–3, menit 5–15).

Gap yang masih terbuka: hasil AI belum dicatat ke `ai_generation_logs`, belum ada
validasi silang kunci jawaban terhadap opsi, dan kualitas butir belum diperiksa otomatis
sebelum disimpan.
