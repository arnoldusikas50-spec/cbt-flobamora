# Analisis Alur: Tujuan Pembelajaran → Kartu Soal → Bank Soal

Dokumen ini memetakan keterkaitan antara **Tujuan Pembelajaran (TP)**,
**Kartu Soal (kisi-kisi)**, dan **Bank Soal**, serta titik integrasi
**AI (Gemini)** di setiap tahap agar proses pembuatan soal terarah dan terukur.

## 1. Entitas & Relasi

```
CapaianPembelajaran (TP)
  id, mapel_id, teacher_id, academic_year_id, academic_semester_id,
  tingkat, fase, kode, kode_cp, elemen_cp, tujuan, tp_sikap, tp_keterampilan,
  level_kognitif (C1-C6), materi_pokok, kriteria_ketercapaian (KKTP), is_active
        │
        ├──► KartusoalItem.tujuan_pembelajaran_id  (kisi-kisi per butir)
        └──► Question.tujuan_pembelajaran_id       (butir soal final)

Kartusoal (kisi-kisi / blueprint)
  judul, deskripsi, subject_id, level, academic_year_id, academic_semester_id,
  exam_type_id, status (draft/submitted/approved/revision/rejected)
        │
        └── KartusoalItem[]  (nomor, bank_id?, soal_id?, question_type,
                              tujuan_pembelajaran_id, materi, indikator_soal,
                              level_kognitif, tingkat_kesulitan, butir_soal,
                              opsi_json, jawaban_benar_json, pembahasan)
        │
        └── generateBank() ──► QuestionBank (kartu_soal_id)
                                  │
                                  └── Question[] (butir soal final, tampilkan flag)

QuestionBank (bank soal)
  code, name, subject_id, teacher_id, academic_year_id, academic_semester_id,
  exam_type_id, kartu_soal_id, level, total_questions, total_displayed,
  quota_config (per jenis), kkm, options_count, status_soal, is_active
        │
        └── Question[] (question_type, number, tampilkan, content, options,
                        answer_key, weight, difficulty, bloom_level,
                        competency_target, tujuan_pembelajaran_id,
                        facility_index, discrimination_index, point_biserial,
                        rasch_difficulty, last_analyzed_at, stimulus,
                        simulation_url, interaction_type, interaction_data)
        │
        └── ExamSchedule (question_bank_id) ──► ExamAttempt ──► ExamAnswer
```

## 2. Alur Proses Pembuatan Soal (yang ada)

### Tahap 1 — Tujuan Pembelajaran (TP)
- Guru/admin membuat TP per mapel & periode (tahun ajaran, semester, tingkat).
- TP membawa: tujuan (ranah pengetahuan), TP sikap/keterampilan, level kognitif (C1–C6), materi pokok, KKTP.
- AI: `TujuanController::generateKktp` — generate KKTP dengan Gemini dari TP yang dipilih.
- Validasi: `cocokUntuk` (mapel + periode), `dipakaiOleh` (isolasi guru).

### Tahap 2 — Kartu Soal (Kisi-kisi)
- Guru membuat kartu soal: judul, mapel, level, periode, jenis ujian.
- Menambahkan item (butir kisi): nomor, TP, materi, indikator soal, level kognitif, kesulitan, estimated minutes, butir_soal (HTML), opsi, kunci, pembahasan.
- Item bisa blueprint murni (tanpa tautan bank/soal) atau menaut ke butir bank soal.
- Workflow approval: draft → submitted → approved/revision/rejected.
- Kartu approved tidak bisa diedit (terkunci).
- **Belum ada AI** di tahap ini.

### Tahap 3 — Bank Soal
- Dibuat langsung (manual/import/AI) atau di-generate dari kartu soal approved.
- Kuota per jenis (pg, pgk, jodohkan, isian, esai) diset; butir dipilih (tampilkan) sesuai kuota.
- AI: `QuestionBankController::generateAi` — generate butir soal dengan Gemini (5 tipe, stimulus tabel/grafik/narasi/fiksi/kasus), fallback template.
- Sinkronisasi bank ↔ kartu: `syncKartu` menyalin butir dari kisi-kisi ke bank.

### Tahap 4 — Pelaksanaan Ujian
- Jadwal ujian (ExamSchedule) menunjuk bank soal.
- Siswa mengerjakan; penilaian otomatis + koreksi esai (opsional AI dengan persetujuan guru).
- Analisis butir: TK, DB, point-biserial, Cronbach α, SEM, distraktor, DIF, Rasch.
- Kalibrasi: parameter empiris disimpan ke Question.

## 3. Gap AI di Alur Saat Ini

| Tahap | AI yang ada | Gap |
|---|---|---|
| TP | Generate KKTP (Gemini) | Generate TP dari CP/elemen; deteksi level Bloom otomatis (sudah ada `deteksiLevelKognitif`); saran materi pokok |
| Kartu Soal | ❌ Tidak ada | Generate kisi-kisi dari TP (indikator soal, materi, level kognitif); saran jumlah butir per jenis; validasi ketercakupan TP |
| Bank Soal | Generate butir (Gemini) + import | Generate dari kisi-kisi item (bukan hanya dari topik); paraphrase/variant soal; saran distraktor |
| Ujian | Koreksi esai (opsional) | Suggest remedial; analisis distraktor → saran revisi butir |

## 4. Rencana Integrasi AI per Tahap

### Tahap 1 — TP (sudah sebagian)
- ✅ Generate KKTP dari TP terpilih.
- ➕ Generate TP dari Capaian Pembelajaran (CP): input CP → output TP (tujuan, sikap, keterampilan, level kognitif).
- ➕ Deteksi level Bloom otomatis dari rumusan tujuan (sudah ada `deteksiLevelKognitif`).
- ➕ Saran materi pokok & kriteria ketercapaian.

### Tahap 2 — Kartu Soal (belum ada AI)
- **Generate kisi-kisi dari TP**: input (mapel, TP terpilih, jumlah butir) → output item kisi (materi, indikator soal, level kognitif, kesulitan, estimated minutes).
- **Validasi ketercakupan TP**: AI mengecek apakah semua TP tercakup; saran butir tambahan.
- **Saran jumlah butir per jenis**: berdasarkan alokasi waktu & level.
- **Generate butir_soal blueprint** dari indikator soal (stimulus + pertanyaan) yang bisa diisi manual nanti.

### Tahap 3 — Bank Soal (sudah ada, perlu perluasan)
- ✅ Generate butir dari topik/tipe.
- ➕ Generate dari kisi-kisi item: input item kisi (materi, indikator, level, kesulitan) → butir soal lengkap (stimulus, opsi, kunci).
- ➕ Paraphrase/variant: buat soal serupa dengan stimulus berbeda (anti-kebocoran).
- ➕ Saran distraktor: perbaiki pengecoh berdasarkan analisis (butir dengan daya beda rendah).
- ➕ Validasi kualitas: AI cek ambiguitas, kesesuaian dengan TP, level kognitif.

### Tahap 4 — Ujian & Analisis (sebagian)
- ✅ Koreksi esai (opsional, persetujuan guru).
- ➕ Suggest remedial: dari hasil ujian, AI sarankan butir remedial.
- ➕ Analisis distraktor → saran revisi butir (butir dengan distraktor tidak berfungsi).
- ➕ Generate laporan naratif: ringkasan kualitas butir & rekomendasi.

## 5. Titik Integrasi AI yang Disarankan (konkret)

### A. TP Controller (`Guru\TujuanController`)
- Tambah endpoint `generateTpFromCp`: input (mapel, CP/elemen) → output TP (tujuan, sikap, keterampilan, level kognitif, materi pokok).
- Sudah ada `generateKktp`.

### B. Kartu Soal Controller (`KartusoalController`)
- Tambah endpoint `generateItemsFromTp`: input (kartu_id, tp_ids, jumlah butir) → output item kisi (materi, indikator, level, kesulitan).
- Tambah endpoint `validateCoverage`: input (kartu_id) → output TP tercakup + saran.
- Tambah endpoint `generateBlueprint`: input (item_id) → output butir_soal + opsi + kunci (blueprint).

### C. Bank Soal Controller (`QuestionBankController`)
- Sudah ada `generateAi`, `generateSimilarAi`.
- ➕ Tambah `generateFromKartuItem`: input (kartu_id, item_id) → butir soal dari kisi.
- ➕ Tambah `improveDistractors`: input (question_id) → saran perbaikan pengecoh.
- ➕ Tambah `validateQuestion`: input (question_id) → cek kualitas (ambiguitas, kesesuaian TP).

### D. Analisis (QualityDashboardController)
- ➕ Tambah `suggestRevision`: input (schedule_id) → saran revisi butir (dari analisis distraktor & daya beda).
- ➕ Tambah `generateReport`: input (schedule_id/bank_id) → laporan naratif kualitas.

## 6. Alur Terarah yang Diusulkan

```
[CP/Elemen] 
   │
   ▼ (AI: generate TP)
[Tujuan Pembelajaran] ──► generate KKTP (AI, sudah ada)
   │
   ▼ (AI: generate kisi-kisi dari TP)
[Kartu Soal: kisi-kisi] ──► validasi ketercakupan TP (AI)
   │
   ▼ (AI: generate butir dari kisi-kisi)
[Bank Soal: butir soal] ──► validasi kualitas (AI) ──► perbaikan distraktor (AI)
   │
   ▼ (AI: paraphrase/variant)
[Bank Soal: variant] ──► anti-kebocoran
   │
   ▼
[ExamSchedule] ──► ujian
   │
   ▼ (analisis butir)
[Analisis: TK, DB, point-biserial, α, SEM, distraktor, DIF, Rasch]
   │
   ▼ (AI: saran revisi + laporan naratif)
[Revisi butir / laporan kualitas]
   │
   ▼ (AI: suggest remedial)
[Remedial]
```

## 7. Prinsip Implementasi

1. AI adalah **asisten**, bukan pengganti guru: semua output AI harus dapat diedit & disetujui guru.
2. Setiap output AI harus **terukur**: skor kualitas (kesesuaian TP, level kognitif, kejelasan).
3. **Audit trail**: simpan prompt & respons AI (seperti `KartusoalAudit`) untuk transparansi.
4. **Fallback**: bila AI gagal, fallback ke template (sudah ada di `generateAi`).
5. **Isolasi**: guru hanya melihat TP/bank/kartu miliknya; AI tidak boleh membocorkan data guru lain.

## 8. Prioritas Implementasi

1. **Tinggi**: Generate kisi-kisi dari TP (Tahap 2) — belum ada, gap terbesar.
2. **Tinggi**: Generate butir dari kisi-kisi item (Tahap 3) — mempercepat alur.
3. **Sedang**: Validasi ketercakupan TP (Tahap 2).
4. **Sedang**: Paraphrase/variant (anti-kebocoran).
5. **Rendah**: Laporan naratif (Tahap 4).

## 9. Status Saat Ini

- AI sudah terintegrasi di: generate butir soal (Gemini), generate KKTP, koreksi esai (opsional).
- Gap terbesar: **Kartu Soal (kisi-kisi) tidak punya AI sama sekali**; **Bank Soal AI hanya dari topik, bukan dari kisi-kisi**.
- Rekomendasi: implementasi prioritas 1 & 2 terlebih dahulu.
