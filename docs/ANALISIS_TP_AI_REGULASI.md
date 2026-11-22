# Analisis: Tujuan Pembelajaran (TP) & Integrasi AI — Kepatuhan Regulasi

Dokumen ini menganalisis modul **Tujuan Pembelajaran (TP)** pada aplikasi CBT
Flobamora terhadap regulasi pendidikan Indonesia, menemukan gap, dan memberi
rekomendasi — khususnya terkait integrasi AI untuk generate TP.

## 1. Regulasi & Standar yang Berlaku

| Regulasi | Poin Relevan |
|---|---|
| **Permendikbudristek No. 16/2022** (Standar Proses) | TP harus dirumuskan dari CP/ATP dengan KKO terukur, berorientasi hasil belajar, sesuai fase & tingkat. |
| **Kurikulum Merdeka** (ATP/CP/TP) | CP → ATP (alur) → TP; TP harus spesifik, terukur, achievable, relevant; level kognitif Taksonomi Bloom (C1–C6). |
| **Permendikbud No. 3/2020** (Penilaian) | Asesmen valid, reliabel, adil, transparan, edukatif; TP menjadi dasar asesmen. |
| **BNSP / Standar Penulisan Soal** | Soal harus sesuai TP; distraktor homogen; tidak bias. |
| **UU No. 20/2003** (Sisdiknas) | Pendidikan berbasis kompetensi; TP = kompetensi yang diharapkan. |

## 2. Kondisi Modul TP Saat Ini

### Model `CapaianPembelajaran` (tabel `capaian_pembelajaran`)
Kolom: kode, deskripsi, tingkat, mapel_id, teacher_id, academic_year_id, academic_semester_id,
kode_cp, elemen_cp, fase, tp_sikap, tp_keterampilan, level_kognitif, materi_pokok,
kriteria_ketercapaian, is_active.

Fitur yang ada:
- CRUD TP per guru (isolasi: guru hanya lihat/mengelola TP-nya + master sekolah).
- Validasi mapel & periode (`cocokUntuk`, `bolehUntuk`).
- Level kognitif C1–C6 dengan normalisasi (`normalisasiLevelKognitif`).
- Deteksi level Bloom dari KKO (`deteksiLevelKognitif`) — ada tapi tidak otomatis terpakai saat simpan.
- Fase otomatis dari tingkat (`faseDariTingkat`).
- Sanitasi kode CP.
- `isianKisiKisi`: sync perubahan TP ke KartusoalItem (hanya field kosong).
- AI: `GenerasiKktpAction` — generate KKTP dari TP via Gemini (KKTP = Kriteria Ketercapaian).

### Integrasi AI TP
- ✅ Generate KKTP (Kriteria Ketercapaian) dari TP.
- ❌ Tidak ada generate TP dari CP/elemen.
- ❌ Tidak ada validasi KKO vs level kognitif otomatis.
- ❌ Tidak ada generate indikator soal dari TP.
- ❌ Tidak ada audit trail perubahan TP.

## 3. Gap vs. Regulasi

### A. Kepatuhan Struktural
| Aspek Regulasi | Status | Catatan |
|---|---|---|
| TP dari CP/ATP | ⚠️ Parsial | `kode_cp`, `elemen_cp` disimpan tapi tidak divalidasi terhadap master CP |
| KKO terukur (Bloom C1–C6) | ⚠️ Parsial | Level kognitif opsional; `deteksiLevelKognitif` ada tapi tidak otomatis |
| Fase otomatis dari tingkat | ✅ | `faseDariTingkat` |
| TP spesifik & terukur | ⚠️ | Tidak ada validasi format (KKO + materi + kondisi) |
| KKTP (kriteria ketercapaian) | ✅ | Generate via AI + manual |
| Asesmen terkait TP | ⚠️ | TP dipakai di KartusoalItem & Question, tapi tidak ada rubrik per TP |
| Audit trail | ❌ | Tidak ada log perubahan TP |
| ATP (alur) | ❌ | TP flat, tidak ada sequencing |

### B. Gap Integrasi AI
1. **Tidak ada generate TP dari CP**: guru harus menulis TP manual; AI bisa generate dari CP/elemen.
2. **KKTP generation butuh API key**: tidak ada fallback template.
3. **deteksiLevelKognitif tidak otomatis**: fungsi ada tapi tidak dipanggil saat simpan TP.
4. **Tidak ada validasi KKO vs level**: guru bisa set level C6 tapi rumusan KKO-nya C2.
5. **Tidak ada saran materi pokok / indikator soal dari TP**.

### C. Gap Regulasi Lain
6. **Tidak ada validasi bahwa TP sesuai fase/tingkat**: fase otomatis tapi tidak dicek terhadap Kurikulum Merdeka (mis. TP kelas 10 harus Fase E).
7. **Tidak ada multi-guru review**: TP milik satu guru, tidak ada verifikasi antar guru.
8. **Tidak ada versi TP**: edit langsung menimpa, tidak ada history.
9. **KKTP tidak terstruktur**: teks bebas, tidak ada rubrik per level.

## 4. Rekomendasi

### Prioritas Tinggi
1. **Auto-generate TP dari CP**: endpoint `generateTpFromCp` (mapel, CP/elemen) → output TP (tujuan, sikap, keterampilan, level kognitif, materi pokok). AI Gemini, fallback template.
2. **Auto-detect level kognitif**: panggil `deteksiLevelKognitif` saat simpan TP (prefill, guru bisa override).
3. **Validasi KKO vs level**: warning bila KKO tidak sesuai level (mis. "menganalisis" tapi level C2).

### Prioritas Sedang
4. **Audit trail TP**: tabel `tujuan_pembelajaran_audit` (aksi, detail, user, waktu) — paritas dengan `KartusoalAudit`.
5. **Validasi CP**: cek `kode_cp` terhadap master CP sekolah (tabel `capaian_pembelajaran` master).
6. **Fallback KKTP**: bila AI gagal, gunakan template KKTP berbasis level kognitif.
7. **ATP (alur)**: tambah kolom `urutan`/`prasyarat` untuk sequencing TP antar semester.

### Prioritas Rendah
8. **Rubrik per TP**: struktur KKTP menjadi level (1-4) dengan indikator.
9. **Multi-guru review**: status review oleh guru lain (paritas approval workflow kartu soal).
10. **Versi TP**: simpan history perubahan.

## 5. Titik Integrasi AI yang Disarankan

| Fitur | Lokasi | Input | Output |
|---|---|---|---|
| Generate TP dari CP | `Guru\TujuanController` | mapel, CP/elemen, tingkat | TP (tujuan, sikap, keterampilan, level, materi) |
| Generate KKTP | ✅ Sudah ada | TP, level, materi | KKTP teks |
| Auto-detect level Bloom | `SimpanTujuanAction` | tujuan | level_kognitif (prefill) |
| Validasi KKO vs level | `SimpanTujuanAction` | tujuan, level | warning |
| Saran materi pokok | `Guru\TujuanController` | TP | materi_pokok |

## 6. Prinsip Kepatuhan

1. TP harus **traceable** ke CP (kode_cp, elemen_cp) — sudah ada kolom, perlu validasi.
2. Level kognitif harus **konsisten** dengan KKO — perlu validasi otomatis.
3. Fase harus **sesuai tingkat** (Fase E untuk kelas 10, Fase F untuk 11-12) — sudah otomatis.
4. KKTP harus **terukur & operasional** — AI generate, guru validasi.
5. Audit trail untuk **transparansi** — perlu ditambahkan.
6. AI = asisten, guru = penanggung jawab — output AI harus dapat diedit.

## 7. Status Saat Ini

- AI hanya di KKTP (GenerasiKktpAction). Gap terbesar: **generate TP dari CP belum ada**.
- `deteksiLevelKognitif` ada tapi tidak otomatis terpakai.
- Tidak ada audit trail, ATP, rubrik per TP, multi-guru review.

## 8. Rekomendasi Prioritas

1. **Tinggi**: Auto-generate TP dari CP + auto-detect level Bloom.
2. **Tinggi**: Validasi KKO vs level kognitif.
3. **Sedang**: Audit trail TP + fallback KKTP template.
4. **Sedang**: ATP (sequencing) + validasi CP.
5. **Rendah**: Rubrik per TP + multi-guru review + versi TP.
