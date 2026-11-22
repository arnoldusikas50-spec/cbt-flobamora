# Roadmap: CBT Flobamora -> Standar Asesmen Nasional & STEM

Dokumen ini memetakan gap antara kondisi aplikasi saat ini dengan tuntutan

**Asesmen Nasional (AKM/ANBK)** dan **pembelajaran STEM**, beserta fase
implementasi yang disarakan. Status per 2026-11-20.

## 0. Kondisi saat ini (sudah ada)

- Tipe soal: PG, PG Kompleks, Benar/Salah (pgkk), Menjodohkan, Isian Singkat, Esai.
- Level kognitif Bloom (C1-C6), tingkat kesulitan, bobot.
- Tujuan Pembelajaran / Capaian Pembelajaran (TP/CP) dengan validasi mapel & periode.
- Kartu Soal (kisi-kisi) dengan workflow approval (draft -> submitted -> approved).
- Generate bank soal dari kartu soal approved, sinkronisasi bank <-> kartu.
- Penilaian otomatis + koreksi esai (opsional AI, persetujuan guru), remedial.
- Proctoring: monitor pelanggaran, tab-switch, reset login, tambah waktu, paksa selesai.
- Ujian praktik dengan rubrik & multi-penilai.
- Analisis butir: tingkat kesukaran (TK), daya beda (DB), distribusi.
- AI generator soal dengan stimulus (tabel, grafik SVG, narasi, fiksi, kasus).
- Import/ekspor Word/Excel, cetak PDF, laporan Telegram.

## 1. Gap vs. standar asesmen nasional

### A. Tipe butir AKM yang belum ada
- Soal berbasis stimulus majemuk (item set) dengan beberapa pertanyaan per stimulus.
- [OK] Drag & drop interaktif untuk menjodohkan: pool draggable + drop zone per baris (radio/checkbox), hapus chip.
- Soal bercabang (branching) & adaptif (CAT).
- Partial credit terstruktur per langkah.

### B. Psikometri
- [OK] TK, DB (sudah).
- [OK] Point-biserial, Cronbach's alpha, SEM, analisis distraktor, ekspor analisis butir (Excel).
- [OK] Filter bank soal berdasarkan parameter kalibrasi (calibrated, min/max facility, min discrimination, bloom, TP).
- [OK] DIF (differential item functioning) per kelompok -- ItemAnalysisService::analyzeDif().
- [OK] IRT Rasch 1PL, kalibrasi bank soal (persist param empiris) -- ItemAnalysisService::raschCalibration() / calibrateBank().
- [OK] IRT 2PL/3PL -- ItemAnalysisService::irtCalibration() + endpoint /quality/irt-calibration/{scheduleId}.
- [OK] Standar error per butir -- ItemAnalysisService::fitIrtItem (se_a, se_b, se_c per parameter).
- [X] Reliabilitas paralel / test-retest.

### C. Keamanan & integritas (ANBK)
- [OK] Lockdown browser (mode ujian aman): disable klik kanan, salin/tempel/cetak, paksa layar penuh, banner keluar fullscreen; flag di ExamSchedule.
- [X] Fullscreen enforcement, deteksi tab-switch (sudah) + deteksi VM/remote desktop.
- [X] Enkripsi butir soal di klien, watermark, randomisasi lanjutan.
- [X] Proctoring berbasis webcam (opsional).

### D. Aksesibilitas (WCAG 2.1)
- [X] Screen reader, keyboard navigation penuh, skip links, focus management.
- [X] High contrast, font scaling, dyslexia-friendly font, reduced motion.
- [X] Teks alternatif media, caption audio/video.

### E. Pelaporan standar
- [OK] Laporan standar: ekspor Excel + dashboard HTML rekap bank soal & psikometri.
- [X] Dashboard kualitas butir (sudah sebagian), analisis distraktor (Phase 1).

### F. Offline & sinkronisasi
- [!] Mode offline antrean lokal (sudah) -- perlu uji beban & service worker penuh.

## 2. Gap vs. STEM

- [X] Item bertipe simulasi interaktif (PhET-like, virtual lab, coding editor).
- [X] Engineering design process & rubrik kreativitas/kolaborasi.
- [X] Computational thinking (algoritma, pola, dekomposisi) sebagai dimensi.
- [X] Data science: analisis data nyata, visualisasi, interpretasi.
- [X] Integrasi media 3D/AR (opsional).

## 3. Fase implementasi

### Phase 1 - Psikometri standar (SELESAI sebagian)
- [OK] Point-biserial, Cronbach's alpha, SEM, analisis distraktor, DIF, Rasch 1PL, kalibrasi bank soal (persist param empiris), ekspor analisis butir (Excel).
- [OK] IRT Rasch (1PL) kalibrasi butir & peserta + endpoint /quality/rasch-calibration/{scheduleId}.
- [OK] DIF per kelompok (gender/kelas) + endpoint /quality/dif-analysis/{scheduleId}.

### Phase 2 - AKM item types
- [OK] Item set (stimulus majemuk): skema data + editor stimulus + render portal siswa (stimulus bersama) + API.
- [OK] Drag & drop interaktif untuk menjodohkan: pool draggable + drop zone per baris (radio/checkbox), hapus chip.
- [O] Partial credit terstruktur.

### Phase 3 - Keamanan (lockdown)
- [O] Lockdown browser (kiosk), disable copy/paste/print, fullscreen.
- [O] Deteksi VM/remote desktop, watermark.

### Phase 4 - Aksesibilitas
- [O] WCAG 2.1 AA pada portal siswa & admin.
- [O] Screen reader, keyboard nav, high contrast, font scaling.

### Phase 5 - STEM
- [O] Simulasi interaktif (PhET embed, virtual lab).
- [O] Coding editor (Python/Scratch) dengan auto-grading.
- [OK] Rubrik STEM (4C): seeder template publik (Berpikir Kritis, Kreativitas, Kolaborasi, Komunikasi) dengan 4 level tiap kriteria.

### Phase 6 - Pelaporan standar
- [OK] Laporan standar: ekspor Excel + dashboard HTML rekap bank soal & psikometri.

## 4. Prinsip implementasi

1. Setiap penambahan tipe butir wajib punya: skema data, editor, render siswa, penilaian, analisis.
2. Semua fitur baru harus punya tes (Pest) dan tidak merusak suite yang ada.
3. Aksesibilitas & keamanan adalah lintas fase, bukan akhir.
4. Jangan memutus kompatibilitas data lama (migrasi additif).

## 5. Status Phase 1 (implementasi saat ini)

- `ItemAnalysisService` diperluas: point-biserial, Cronbach's alpha, SEM, analisis distraktor.
- Endpoint `itemAnalysis` mengembalikan `reliability` dan `avg_point_biserial`.
- Suite tes lulus.
- File: `app/Services/ItemAnalysisService.php`, `app/Http/Controllers/QualityDashboardController.php`.

### AI Integrasi (lengkap)
- [OK] Generate kisi-kisi dari TP, generate butir dari kisi-kisi, validasi ketercakupan TP, paraphrase/variant, improve distraktor, laporan naratif.
