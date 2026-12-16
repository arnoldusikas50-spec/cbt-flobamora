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
- AI: `KartusoalController::generateItemsFromTp` — generate item kisi dari TP terpilih (Gemini); `validateCoverage` — cek ketercakupan TP terhadap himpunan `tujuanUntukKartu()`; `suggestImprovement` — saran perbaikan kisi-kisi.

### Tahap 3 — Bank Soal
- Dibuat langsung (manual/import/AI) atau di-generate dari kartu soal approved.
- Kuota per jenis (pg, pgk, jodohkan, isian, esai) diset; butir dipilih (tampilkan) sesuai kuota.
- AI: `QuestionBankAiController::generateAi`/`saveAiGenerated` — generate butir soal dengan Gemini (5 tipe, stimulus tabel/grafik/narasi/fiksi/kasus), fallback template.
- AI dari kisi-kisi: `generateFromKartuItem` — menyalin blueprint item kartu atau fallback generate AI dari materi/indikator item; `generateFromKartu` — pengisian massal seluruh item kartu (blueprint langsung, item kosong via AI dengan `batas_ai` per panggilan).
- AI lainnya: `paraphraseQuestion` (variant anti-kebocoran), `improveDistractors` (saran perbaikan pengecoh), `validateQuestion` (cek kualitas butir).
- Sinkronisasi bank ↔ kartu: `syncKartu` menyalin butir dari kisi-kisi ke bank (kunci slot = nomor + bucket jenis).

### Tahap 4 — Pelaksanaan Ujian
- Jadwal ujian (ExamSchedule) menunjuk bank soal.
- Siswa mengerjakan; penilaian otomatis + koreksi esai (opsional AI dengan persetujuan guru).
- Analisis butir: TK, DB, point-biserial, Cronbach α, SEM, distraktor, DIF, Rasch.
- Kalibrasi: parameter empiris disimpan ke Question.

## 3. Gap AI di Alur Saat Ini

| Tahap | AI yang ada | Gap |
|---|---|---|
| TP | Generate KKTP (Gemini) | Generate TP dari CP/elemen; saran materi pokok |
| Kartu Soal | Generate item dari TP, validasi ketercakupan TP, saran perbaikan (`generateItemsFromTp`, `validateCoverage`, `suggestImprovement`) | Generate butir_soal blueprint langsung dari TP (saat ini blueprint dihasilkan per item); saran alokasi jumlah butir per jenis |
| Bank Soal | Generate butir (Gemini), generate dari item kartu (per item & massal), paraphrase, saran distraktor, validasi kualitas, laporan naratif bank (`bank-report`) | Validasi kualitas batch |
| Ujian | Koreksi esai (opsional), saran revisi butir (`suggestRevision`), laporan naratif jadwal (`generate-report`), kalibrasi bank (`calibrate-bank`) | Suggest remedial |

## 4. Rencana Integrasi AI per Tahap

### Tahap 1 — TP (sudah sebagian)
- ✅ Generate KKTP dari TP terpilih.
- ➕ Generate TP dari Capaian Pembelajaran (CP): input CP → output TP (tujuan, sikap, keterampilan, level kognitif).
- ➕ Deteksi level Bloom otomatis dari rumusan tujuan (sudah ada `deteksiLevelKognitif`).
- ➕ Saran materi pokok & kriteria ketercapaian.

### Tahap 2 — Kartu Soal (sudah ada AI)
- ✅ **Generate kisi-kisi dari TP**: `generateItemsFromTp` — input (kartu_id, tp_ids, jumlah butir) → output item kisi (materi, indikator soal, level kognitif, kesulitan). TP wajib lolos `tujuanUntukKartu()` (mapel/periode/tingkat/pemilik).
- ✅ **Validasi ketercakupan TP**: `validateCoverage` + `KartusoalValidasiService::cakupan()` — satu definisi himpunan TP dengan halaman detail.
- ➕ Saran jumlah butir per jenis: berdasarkan alokasi waktu & level.
- ➕ Generate butir_soal blueprint langsung dari TP tanpa item perantara.
- ➕ Saran perbaikan kisi-kisi: `suggestImprovement`.

### Tahap 3 — Bank Soal (sudah ada, perlu perluasan)
- ✅ Generate butir dari topik/tipe.
- ✅ Generate dari kisi-kisi item: `generateFromKartuItem` — blueprint `asQuestion()` dulu, fallback AI dari materi/indikator.
- ✅ Paraphrase/variant: `paraphraseQuestion` (anti-kebocoran).
- ✅ Saran distraktor: `improveDistractors`.
- ✅ Validasi kualitas: `validateQuestion`.
- ✅ Generate massal seluruh item kartu sekaligus: `generateFromKartu` — blueprint disalin langsung, item tanpa isi diisi AI per `batas_ai`, sisa dilaporkan untuk panggilan berikutnya.
- ➕ Validasi kualitas butir baru secara batch.

### Tahap 4 — Ujian & Analisis (sebagian)
- ✅ Koreksi esai (opsional, persetujuan guru).
- ➕ Suggest remedial: dari hasil ujian, AI sarankan butir remedial.
- ➕ Analisis distraktor → saran revisi butir (butir dengan distraktor tidak berfungsi).
- ✅ Generate laporan naratif: `generateReport` (per jadwal ujian) dan `generateBankReport` (per bank, tanpa perlu ujian) — keduanya lewat helper `tanyaGemini`.

## 5. Titik Integrasi AI yang Disarankan (konkret)

### A. TP Controller (`Guru\TujuanController`)
- Tambah endpoint `generateTpFromCp`: input (mapel, CP/elemen) → output TP (tujuan, sikap, keterampilan, level kognitif, materi pokok).
- Sudah ada `generateKktp`.

### B. Kartu Soal Controller (`KartusoalController`)
- ✅ `generateItemsFromTp`: input (kartu_id, tp_ids, jumlah butir) → output item kisi.
- ✅ `validateCoverage`: input (kartu_id) → output TP tercakup + saran.
- ➕ `generateBlueprint`: input (item_id/TP) → output butir_soal + opsi + kunci (blueprint) — saat ini blueprint lahir lewat `asQuestion()` dari item, belum ada generate AI langsung ke `butir_soal`.
- ➕ `suggestImprovement` sudah ada; bisa diperluas ke saran alokasi jenis soal.

### C. Bank Soal Controller (`QuestionBankAiController`)
- ✅ `generateAi`, `generateSimilarAi`, `saveAiGenerated`.
- ✅ `generateFromKartuItem`: butir dari kisi-kisi (blueprint atau fallback AI).
- ✅ `generateFromKartu`: pengisian massal seluruh item kartu — `POST cbt/question-banks/generate-from-kartu` (bank_id, batas_ai opsional).
- ✅ `improveDistractors`: saran perbaikan pengecoh.
- ✅ `validateQuestion`: cek kualitas butir.
- ✅ `paraphraseQuestion`: variant anti-kebocoran.

### D. Analisis (QualityDashboardController)
- ✅ `suggestRevision`: saran revisi butir dari analisis.
- ✅ `generateReport`: laporan naratif kualitas butir per jadwal ujian.
- ✅ `generateBankReport`: laporan naratif kualitas bank soal (struktur, taksonomi, kuota, duplikasi, kalibrasi, TP) — `POST cbt/quality/bank-report`.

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

1. ~~**Tinggi**: Generate kisi-kisi dari TP (Tahap 2)~~ — ✅ terimplementasi (`generateItemsFromTp`).
2. ~~**Tinggi**: Generate butir dari kisi-kisi item (Tahap 3)~~ — ✅ terimplementasi (`generateFromKartuItem`).
3. ~~**Sedang**: Validasi ketercakupan TP (Tahap 2)~~ — ✅ terimplementasi (`validateCoverage`).
4. ~~**Sedang**: Paraphrase/variant (anti-kebocoran)~~ — ✅ terimplementasi (`paraphraseQuestion`).
5. ~~**Sedang**: Generate massal butir dari seluruh item kartu~~ — ✅ terimplementasi (`generateFromKartu`). Sisa: validasi kualitas batch.
6. ~~**Rendah**: Laporan naratif kualitas (Tahap 4)~~ — ✅ terimplementasi (`generateReport` per jadwal, `generateBankReport` per bank). Sisa: saran remedial.

## 9. Status Saat Ini

- AI sudah terintegrasi di: generate KKTP, generate TP dari CP (`generateTpFromCp`), generate item kisi dari TP, validasi ketercakupan TP, saran perbaikan kisi, generate butir soal (topik, dari item kartu, massal dari seluruh kartu), paraphrase, saran distraktor, validasi butir, koreksi esai (opsional), saran revisi butir, laporan naratif kualitas (per jadwal `generateReport` & per bank `generateBankReport`), kalibrasi bank (`calibrateBank`).
- Gap terbesar yang tersisa: **saran remedial** dari hasil ujian; validasi kualitas batch butir baru.
- Integritas rantai TP → Kartu → Bank diperketat (lihat `ANALISIS_MENDALAM_TP_KARTU_SOAL_BANK_SOAL.md`): validasi TP seragam di semua jalur tulis, kuota & kunci jadwal ditegakkan, counter/status dihitung dari isi aktual.
