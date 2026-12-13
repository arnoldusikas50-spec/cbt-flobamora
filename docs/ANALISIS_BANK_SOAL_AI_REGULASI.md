# Analisis: Bank Soal & Integrasi AI — Kepatuhan Regulasi

Dokumen ini menganalisis modul **Bank Soal** pada aplikasi CBT Flobamora terhadap
regulasi pendidikan, menemukan gap, dan memberi rekomendasi — khususnya terkait
integrasi AI.

## 1. Regulasi & Standar yang Berlaku

| Regulasi | Poin Relevan |
|---|---|
| **Permendikbudristek No. 16/2022** (Standar Proses) | Bank soal harus selaras dengan kisi-kisi/TP; butir harus valid, reliabel, tidak bias. |
| **BNSP / Standar Penulisan Soal** | Soal harus sesuai TP; distraktor homogen; tidak ada soal bocor; analisis butir (TK, DB) wajib. |
| **Kurikulum Merdeka** | Butir harus sesuai CP/ATP/TP per fase & tingkat; HOTS ≥ 30%. |
| **Permendikbud No. 3/2020** (Penilaian) | Asesmen valid, reliabel, adil, transparan, edukatif. |
| **UU No. 20/2003** (Sisdiknas) | Pendidikan berbasis kompetensi. |

## 2. Kondisi Modul Bank Soal Saat Ini

### Struktur
- `QuestionBank`: code, name, subject_id, teacher_id, academic_year_id, academic_semester_id, exam_type_id, kartu_soal_id, level, subtes_code, classrooms_scope, total_questions, total_displayed, weight_pg, kkm, options_count, quota_config, is_active, status_soal, sync_uuid.
- `Question`: question_bank_id, parent_id, question_type, number, display_order, tampilkan, stimulus, simulation_url, interaction_type, interaction_data, content, audio_file, options, answer_key, weight, difficulty, bloom_level, competency_target, tujuan_pembelajaran_id, facility_index, discrimination_index, point_biserial, rasch_difficulty, last_analyzed_at, analysis_schedule_id, soal_hash, sync_uuid.

### Fitur yang ada
- CRUD bank soal (admin/panitia/guru, guru hanya miliknya).
- Butir soal: 6 tipe (PG, PGK, pgkk, jodohkan, isian, esai) + interaktif (hotspot, number line) + item set (stimulus) + drag-drop.
- Seleksi butir ujian (tampilkan) sesuai kuota per jenis.
- AI generate butir (Gemini, 5 tipe, stimulus tabel/grafik/narasi/fiksi/kasus) + fallback template.
- Import (Word/Excel), export backup.
- AI paraphrase/variant (anti-kebocoran).
- AI improve distractors.
- AI generate dari kisi-kisi item.
- Sync bank ↔ kartu soal.
- Generate bank dari kartu soal approved.
- Analisis butir: TK, DB, point-biserial, Cronbach α, SEM, distraktor, DIF, Rasch 1PL.
- Kalibrasi bank soal (persist param empiris ke Question).
- Filter bank berbasis kalibrasi (min/max facility, min discrimination, bloom, TP, calibrated).
- BloomValidatorService (validasi sebaran Bloom per tipe ujian, HOTS target).
- DuplicateDetectorService (fingerprint).
- QualityDashboard (summary, item analysis, duplikasi, capaian pembelajaran).
- Akses: `dapatDilihat` (guru hanya bank miliknya).

### Integrasi AI Bank Soal
- ✅ Generate butir dari topik/tipe (Gemini).
- ✅ Generate butir dari kisi-kisi item (AI fallback).
- ✅ Paraphrase/variant (AI).
- ✅ Improve distractors (AI).
- ✅ Generate report naratif (AI).
- ❌ Tidak ada validasi kualitas butir otomatis (ambiguitas, kesesuaian TP).
- ❌ Tidak ada saran revisi butir dari analisis (suggestRevision ada di QualityDashboard? cek).

## 3. Gap vs. Regulasi

### A. Kepatuhan Struktural
| Aspek Regulasi | Status | Catatan |
|---|---|---|
| Selaras dengan kisi-kisi/TP | ✅ | kartu_soal_id, tujuan_pembelajaran_id |
| Butir valid & reliabel | ✅ | Analisis butir (TK, DB, α, SEM) |
| Tidak bias | ⚠️ | Tidak ada validasi bias (gender, kelas) — DIF ada tapi perlu lebih |
| Analisis butir (TK, DB) | ✅ | ItemAnalysisService |
| Distraktor homogen | ⚠️ | Improve distractors ada (AI), tapi tidak otomatis |
| Anti-kebocoran (variant) | ✅ | Paraphrase/variant |
| HOTS ≥ 30% | ✅ | BloomValidatorService |
| Akses isolasi guru | ✅ | dapatDilihat |
| Versi butir | ❌ | Tidak ada versioning |
| Audit trail butir | ❌ | Tidak ada audit perubahan Question |
| Status butir (aktif/retired) | ❌ | Tidak ada kolom status |
| Item exposure control | ❌ | Tidak ada tracking penggunaan butir |

### B. Gap Integrasi AI
1. **Validasi kualitas butir otomatis**: AI belum mengecek ambiguitas, kesesuaian dengan TP, level kognitif.
2. **Saran revisi butir dari analisis**: `suggestRevision` belum ada (hanya `generateReport` naratif).
3. **Generate butir dari kisi-kisi**: sudah ada, tapi tidak ada validasi kualitas output AI.
4. **Paraphrase/variant**: sudah ada, tapi tidak ada cek kesamaan dengan asli (anti-plagiat).
5. **Improve distractors**: sudah ada, tapi tidak otomatis (guru harus trigger).

### C. Gap Regulasi Lain
6. **Tidak ada versioning butir**: edit langsung menimpa.
7. **Tidak ada audit trail butir**: tidak ada log perubahan Question.
8. **Tidak ada status butir** (aktif/retired/draft): semua butir aktif.
9. **Tidak ada item exposure control**: butir bisa dipakai berulang tanpa tracking.
10. **Tidak ada validasi kesesuaian dengan fase Kurikulum Merdeka**: level disimpan tapi tidak dicek.

## 4. Rekomendasi

### Prioritas Tinggi
1. **Validasi kualitas butir otomatis (AI)**: cek ambiguitas, kesesuaian TP, level kognitif; endpoint `validateQuestion`.
2. **Saran revisi butir dari analisis**: endpoint `suggestRevision` (schedule_id) → saran perbaikan butir dengan TK/DB rendah.
3. **Audit trail butir**: tabel `question_audit` (aksi, detail, user, waktu).

### Prioritas Sedang
4. **Status butir** (aktif/retired/draft) + filter.
5. **Item exposure control**: tracking penggunaan butir (berapa kali dipakai, kapan).
6. **Validasi kesesuaian fase**: cek level vs fase Kurikulum Merdeka.

### Prioritas Rendah
7. **Versioning butir**: simpan history perubahan.
8. **Validasi output AI**: cek kualitas butir hasil AI sebelum simpan.
9. **Anti-plagiat**: cek kesamaan paraphrase dengan asli.

## 5. Titik Integrasi AI yang Disarankan

| Fitur | Lokasi | Input | Output |
|---|---|---|---|
| Generate butir dari topik | ✅ Sudah ada | bank_id, tipe, topik, jumlah | butir soal |
| Generate butir dari kisi-kisi | ✅ Sudah ada | bank_id, item_id | butir soal |
| Paraphrase/variant | ✅ Sudah ada | question_id, bank_id | butir serupa |
| Improve distractors | ✅ Sudah ada | question_id | saran distraktor |
| Laporan naratif | ✅ Sudah ada | schedule_id | laporan naratif |
| Validasi kualitas butir | QuestionBankController | question_id | cek kualitas (ambiguitas, kesesuaian TP) |
| Saran revisi butir | QualityDashboardController | schedule_id | saran perbaikan butir |

## 6. Prinsip Kepatuhan

1. Butir harus **traceable** ke TP (tujuan_pembelajaran_id) — sudah ada.
2. Butir harus **valid & reliabel** — analisis butir ada (TK, DB, α, SEM).
3. Butir harus **tidak bias** — DIF ada, perlu perluasan.
4. Butir harus **selaras dengan fase** — perlu validasi.
5. Audit trail untuk **transparansi** — perlu ditambahkan.
6. AI = asisten, guru = penanggung jawab.

## 7. Status Saat Ini

- AI sudah terintegrasi di: generate butir, generate dari kisi-kisi, paraphrase, improve distractors, laporan naratif.
- Gap terbesar: **validasi kualitas butir otomatis belum ada**; **saran revisi butir dari analisis belum ada**; **audit trail butir belum ada**; **status butir belum ada**.

## 8. Rekomendasi Prioritas

1. **Tinggi**: Validasi kualitas butir otomatis (AI) + saran revisi butir dari analisis.
2. **Sedang**: Audit trail butir + status butir (aktif/retired/draft).
3. **Sedang**: Validasi kesesuaian fase Kurikulum Merdeka.
4. **Rendah**: Item exposure control + versioning + validasi output AI.

## 9. Tindak lanjut prompt `generateAi()`

Prompt generate soal kini diselaraskan dengan panduan kurikulum:

- Menyebut rujukan **Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025**.
- Fase diturunkan dari `level` bank (10 → Fase E, 11–12 → Fase F) dan dikirim ke
  prompt, bukan dari kiriman klien. Prompt menyatakan soal harus di dalam lingkup CP
  fase tersebut.
- `bloom_level` hanya disimpan bila bernilai C1–C6; nilai lain diabaikan.
- `difficulty` dibatasi 1–3.
- `tujuan_pembelajaran_id` pada `saveAiGenerated()` diperiksa dengan
  `tujuanValidForBank()`; TP dari mapel, periode, atau guru lain ditolak 422.

Setiap pemanggilan AI di `QuestionBankAiController` kini dicatat ke `ai_generation_logs`
lewat `catatAi()`: prompt, respons, model, `status` (`ok`, `fallback`, `gagal`), dan
`item_count` (jumlah butir yang dihasilkan; 0 untuk validasi dan saran distraktor).

Kunci jawaban hasil AI kini disilangkan dengan opsi yang dihasilkan:

- `kunciPgSah()` hanya menerima huruf yang opsinya terisi. Bila AI menyebut huruf di
  luar opsi terisi, butir dibuang dari pratinjau (`normalizeAiItems`) atau ditolak saat
  simpan (`mapAiItemForStorage`).
- `kunciPgkSah()` hanya meloloskan huruf beropsi terisi dan mewajibkan minimal dua
  kunci; di bawah itu butir tidak disimpan.
- Benar/Salah hanya memberi kunci pada pernyataan yang opsinya terisi, dan butir dengan
  kurang dari dua pernyataan terisi ditolak.
- Bila semua butir ditolak, respons simpan AI membalas 422; bila sebagian, respons
  menyebut jumlah butir yang dilewati beserta ringkasan alasannya.
- `generateFromKartuItem()` memakai cek yang sama lewat `kunciPgSah()`. Kunci AI yang
  tidak menunjuk opsi terisi membalas 422 dan tidak menyimpan butir; log dicatat `gagal`.
  Jalur non-AI (tanpa kunci API/hasil AI) tidak berubah: placeholder tetap disimpan
  dengan kunci `A`.

Kualitas butir kini diperiksa otomatis lewat `cekKualitasButirAi()` sebelum disimpan.
Ceknya deterministik dan tanpa panggilan AI baru: teks soal/stimulus tidak kosong,
minimal 3 opsi terisi untuk PG/PGK dan 2 pernyataan untuk Benar/Salah, opsi tidak duplikat
(mengabaikan kapital dan spasi berlebih), pasangan kiri menjodohkan tidak duplikat
dan minimal 2 pasangan, jawaban isian/esai tidak kosong, serta fingerprint soal
tidak sama dengan butir yang sudah ada di bank. Fingerprint memakai
`DuplicateDetectorService::fingerprint()` yang sama dengan cek duplikat kualitas, dan
sudah termasuk butir yang baru disimpan pada permintaan yang sama. Pada mode
`replaceActive`, butir lama yang diganti tidak dihitung sebagai duplikat. Butir yang
gagal cek dilewati; bila semua gagal, respons 422 dengan ringkasan alasan per jenis.
`generateFromKartuItem()` memakai cek yang sama untuk hasil AI saja.

## 10. Catatan skema

`ai_generation_logs.item_count` ditambahkan lewat migrasi
`2026_12_14_000002_add_item_count_to_ai_generation_logs`.
