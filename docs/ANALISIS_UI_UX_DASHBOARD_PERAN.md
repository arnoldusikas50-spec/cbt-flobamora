# Analisis UI/UX Dashboard Sistem Berbasis Peran

**Subjek:** Dashboard staf CBT Flobamora untuk empat peran — **Admin**, **Guru**,
**Panitia**, dan **Pengawas**
**Tanggal:** 1 Desember 2026
**Sifat dokumen:** analisis + rancangan. Bagian "kondisi saat ini" adalah hasil audit
kode; bagian "usulan" adalah rancangan. **Status:** tahap **P0** (identitas peran
visual + aksi cepat + grid KPI responsif), **P1** (skop data dashboard per peran),
**P2** (zona kesiapan hari-H panitia), tahap pertama **P3** (zona pengawasan
pengawas), perbaikan audit lanjutan (§12.11), dan **F5** (reorganisasi menu +
label, §12.12) dan **F6** (badge lintas modul, §12.14) sudah diterapkan —
lihat §12.7–§12.14. Yang masih terbuka: alert anomali admin, sisa komposisi
§7.3–§7.5, dan uji kegunaan §13 — rincian pemetaan fase di §12.5 dan status
per zona di §7.8.

---

## 0. Ringkasan Eksekutif

Sistem ini sudah memiliki **RBAC yang benar di lapisan rute** — empat peran staf
dipisah tegas di `routes/cbt.php`, menu sidebar dibangun dari `users.role` lewat
`app/Support/StaffMenu.php`, dan `tests/Feature/StaffMenuAccessTest.php` +
`tests/Feature/StaffRbacMatrixTest.php` menjaga agar menu tidak pernah menawarkan
tautan yang berakhir 403.

Namun **lapisan UI-nya belum membedakan peran sama sekali**:

| Dimensi | Kondisi saat ini |
|---|---|
| Layout | Satu layout (`layouts/cbt_admin.blade.php`) untuk keempat peran |
| Sidebar | Satu komponen, satu warna (`--sidebar-bg: #1b2234`), aksen `primary` `#0b5fef` untuk semua |
| Navbar | Identik; hanya jam akademik yang disembunyikan untuk pengawas |
| Halaman awal | Satu view `cbt/admin/dashboard.blade.php` untuk semua peran |
| KPI dashboard | 5 kartu institusional (bank soal, jumlah siswa, ruangan, jadwal aktif, ujian hari ini) untuk **semua** peran |
| Identitas peran | Hanya teks kecil `user-role` di dropdown navbar |

Akibatnya pengawas melihat jumlah seluruh siswa sekolah dan tombol "Kelola Data
Siswa" yang bukan wilayahnya; guru melihat angka institusional, bukan tumpukan
kartu soal yang menunggu revisinya; panitia tidak punya layar "hari-H" padahal
itulah pekerjaannya; dan tidak ada satu pun sinyal visual yang membuat keempat
dashboard bisa dibedakan dalam hitungan detik.

Rekomendasi dokumen ini: **satu sistem desain, empat dialek peran**.

1. **Shell tetap satu** (layout, navbar, sidebar, komponen) agar biaya
   pemeliharaan dan seluruh guardrail test yang ada tetap berlaku.
2. **Aksen peran** ditambahkan sebagai lapisan token berbasis atribut
   `data-role` di `<html>` — bukan empat layout baru.
3. **Dashboard dipecah menjadi empat komposisi** yang berbagi komponen yang
   sama, dengan data yang diskop sesuai tanggung jawab.
4. **Navigasi disusun ulang mengikuti pekerjaan**, bukan mengikuti tabel
   database.
5. **Setiap perbedaan punya alasan** yang bisa diuji (lihat §10 dan §13).

| Peran | Metafora dashboard | Warna aksen | Navigasi | Fokus informasi |
|---|---|---|---|---|
| Admin | **Ruang kendali institusi** | Indigo `#0b5fef` | 4 seksi, 39 tautan | Kesehatan data, pengguna, integritas sistem |
| Guru | **Meja kerja akademik** | Teal `#0f766e` | 3 seksi, 14 tautan | Tugas saya, bank/kartu soal, penilaian |
| Panitia | **Pos komando hari-H** | Amber `#b45309` | 3 seksi, 14 tautan | Jadwal hari ini, okupansi ruang, kesiapan logistik |
| Pengawas | **Konsol pengawasan ruang** | Rose `#be123c` | 2 seksi, 9 tautan | Ruang/sesi yang ditugaskan, pelanggaran, aksi darurat |

---

## 1. Dasar Analisis dan Bukti

Setiap klaim di dokumen ini dapat dilacak ke artefak berikut.

| Artefak | Lokasi | Yang dibuktikan |
|---|---|---|
| Definisi peran | `app/Support/StaffRole.php` | Empat peran staf + label tampilan; `isSupervisor()` khusus `pengawas` |
| Definisi menu | `app/Support/StaffMenu.php` | Struktur menu per peran, badge kartu soal, logika item aktif |
| Shell staf | `resources/views/layouts/cbt_admin.blade.php` | Satu layout, satu page-header slot, tema gelap, sidebar mini |
| Sidebar | `resources/views/partials/sidebar.blade.php` | Satu markup untuk semua peran |
| Navbar | `resources/views/partials/navbar.blade.php` | Hanya `@unless($isSupervisor)` yang membedakan pengawas |
| Dashboard | `resources/views/cbt/admin/dashboard.blade.php` | Satu dashboard, 5 KPI institusional, akses cepat seragam |
| Data dashboard | `AdminCbtController::dashboard()` | Kueri tanpa skop peran (kecuali log) |
| Matriks rute | `routes/cbt.php` | Sumber kebenaran kapabilitas per peran |
| Skop pengawas | `app/Services/ProctorScope.php` | Pembatasan ruang/sesi di server, bukan di UI |
| Token desain | `resources/css/admin.css` | `@theme`, `:root`, `html.dark`, kosakata kelas |
| Guardrail menu | `tests/Feature/StaffMenuAccessTest.php` | Setiap tautan yang dirender bisa dibuka perannya |
| Guardrail RBAC | `tests/Feature/StaffRbacMatrixTest.php` | Matriks modul × peran, termasuk penolakan 403 |
| Guardrail skop | `tests/Feature/ProctorScopeTest.php` | Pengawas hanya melihat ruang/sesi tugasnya |
| Guardrail chrome | `tests/Feature/PageChromeConsistencyTest.php` | Satu header, satu judul, slot aksi konsisten |
| Guardrail CSS | `tests/Feature/AdminCssVocabularyTest.php` | Setiap kelas di Blade punya aturan CSS |

---

## 2. Kondisi Saat Ini (as-is)

### 2.1 Satu shell, empat peran

```
layouts/cbt_admin.blade.php  ← satu-satunya layout staf
├── partials/navbar.blade.php      (identitas: nama + label peran kecil)
├── partials/sidebar.blade.php     (menu: StaffMenu::for($user))
└── <main class="app-main">
    ├── .cbt-page-header           (judul + subjudul + aksi)
    └── .app-content
        └── @yield('content')      ← dashboard semua peran = view yang sama
```

Fakta penting yang membatasi desain:

- **Satu page-header** per halaman. `PageChromeConsistencyTest` menolak halaman
  yang menggambar judul header dua kali, dan menolak judul halaman diulang
  sebagai heading di dalam konten.
- **Kelas di Blade harus punya aturan CSS** (`AdminCssVocabularyTest`). Karena
  itu pembedaan peran sebaiknya memakai **atribut** (`data-role`, `data-capability`)
  dan token CSS, bukan kelas baru per peran.
- **Sidebar memakai `<details>/<summary>` native**, bukan Alpine, supaya tetap
  bekerja tanpa JavaScript di lab sekolah.
- **Skop pengawas sudah ditegakkan di query** (`ProctorScope`), sehingga UI
  pengawas tidak perlu — dan tidak boleh — memfilter sendiri di sisi klien.

### 2.2 Yang sudah benar dan harus dipertahankan

1. **Tidak ada tautan mati per peran.** Menu dibangun dari peran nyata, bukan
   `session('role')` warisan CI4.
2. **Aksi yang tidak berhak disembunyikan di view**, misalnya
   `@if ($canManage)` pada `cbt/admin/jadwal.blade.php`.
3. **Badge beban kerja sudah ada** untuk kartu soal
   (`StaffMenu::kartuBadge()`): guru melihat `revision` miliknya, peran lain
   melihat `submitted`.
4. **Aksesibilitas dasar sudah ada**: skip-link, `aria-current="page"`,
   `aria-labelledby` pada seksi menu, trap fokus sidebar mobile, `x-cloak`.
5. **Tema gelap berbasis satu sakelar** `html.dark`, tanpa `dark:` berlebihan di
   markup.

### 2.3 Temuan (gap) dan tingkat keparahan

| ID | Temuan | Bukti | Dampak | Severity |
|---|---|---|---|---|
| G1 | Tidak ada identitas visual per peran | Semua peran memakai `--sidebar-bg` dan `primary` yang sama | Pengguna tidak tahu "saya sedang di area siapa" | Tinggi |
| G2 | Satu dashboard untuk semua peran | `cbt/admin/dashboard.blade.php` tanpa cabang peran | Informasi tidak relevan mendominasi | Tinggi |
| G3 | KPI institusional bocor ke peran sempit | `$totalStudents`, `$totalRoomCapacity` dirender untuk pengawas & guru | Pengawas melihat data di luar tanggung jawab | Tinggi |
| G4 | Akses cepat dashboard melampaui kebijakan menu | Quick link "Bank Soal" dirender untuk pengawas, padahal menu pengawas tidak memuatnya | Inkonsistensi mental model + jalan pintas ke modul asing | Sedang |
| G5 | Guru tidak melihat pekerjaannya lebih dulu | Dashboard guru = dashboard admin | Guru harus menebak ke mana harus pergi | Tinggi |
| G6 | Panitia tidak punya layar kesiapan hari-H | Dashboard panitia = dashboard admin | Kesiapan ruang/sesi/pengawas tidak terlihat sebagai satu gambar | Tinggi |
| G7 | Pengawas tidak mendapat konteks penugasan di beranda | `ProctorScope` hanya dipakai di halaman monitoring | Pengawas harus membuka monitoring untuk tahu ditugaskan di mana | Sedang |
| G8 | Tidak ada penanda peran selain teks kecil | `user-role` di dropdown navbar | Pembedaan tidak terlihat sekilas | Sedang |
| G9 | Grid KPI 5 kolom tidak responsif | `grid-cols-5` tanpa varian breakpoint di dashboard | Kartu terjepit di ponsel | Sedang |
| G10 | Istilah tidak konsisten | "HOME" untuk admin, "MENU UTAMA" untuk peran lain; "Beranda" vs "Beranda Utama" | Navigasi terasa berbeda tanpa alasan | Rendah |
| G11 | Label menu tidak sesuai persona | Guru mendapat item "Panduan Pengawas" | Guru yang juga proktor wajar, tetapi labelnya menyesatkan | Rendah |
| G12 | Tidak ada indikator beban kerja lintas modul | Badge hanya di Kartu Soal | Tugas menumpuk tidak terlihat di tempat pertama | Sedang |
| G13 | Warna status dan warna identitas berpotensi bertabrakan | `primary` dipakai untuk tombol, badge, tautan, dan status | Menambah aksen peran tanpa aturan akan membuat makna warna kabur | Sedang |

---

## 3. Prinsip Desain

Delapan prinsip berikut menjadi dasar semua keputusan di §5–§9.

**P1 — Satu sistem, empat dialek.** Kerangka, komponen, tipografi, dan pola
interaksi identik. Yang berbeda hanya *aksen, isi, dan susunan*.

**P2 — Peran terbaca dalam dua detik.** Setiap dashboard menyatakan peran lewat
**tiga kanal sekaligus**: warna aksen, label teks ("Area Guru"), dan ikon peran.
Warna saja tidak pernah menjadi satu-satunya pembeda (buta warna).

**P3 — Dashboard adalah daftar keputusan, bukan daftar angka.** Setiap kartu
harus menjawab "lalu saya harus apa?". Angka tanpa aksi diturunkan prioritasnya.

**P4 — Skop data mengikuti tanggung jawab.** Peran yang lebih sempit menerima
data yang lebih sempit, dan dashboard harus membuktikannya secara eksplisit
(misalnya "2 ruang · 1 sesi" untuk pengawas), bukan hanya menyembunyikan menu.

**P5 — Sembunyikan yang tidak berhak, nonaktifkan yang belum mungkin.**
Aksi yang ditolak peran **tidak dirender**. Aksi yang ditolak *state*
(misalnya "Paksa Selesai" saat ujian belum dimulai) **dirender nonaktif**
dengan alasan. Ini mencegah pengguna menebak-nebak dan mencegah 403 mendadak.

**P6 — Warna aksen ≠ warna status.** Aksen peran hanya boleh muncul di
permukaan identitas. Merah/hijau/kuning tetap eksklusif untuk status
(bahaya/sukses/peringatan).

**P7 — Hierarki lima tingkat yang sama di semua peran.** Bedanya isi, bukan
tangga visualnya (§9).

**P8 — Mobile-first untuk peran lapangan.** Panitia dan pengawas bekerja sambil
berdiri di ruang ujian; aksi utama mereka harus terjangkau ibu jari.

---

## 4. Profil Peran

### 4.1 Admin — "Ruang Kendali Institusi"

**Mandat:** menjaga agar seluruh sistem ujian utuh: data induk, akun, jadwal,
bank soal lintas guru, integritas audit, pencadangan, integrasi Dapodik.

**Pertanyaan pertama saat membuka dashboard:**
> "Apakah ada yang rusak, menumpuk, atau menunggu keputusan saya hari ini?"

**Jobs To Be Done**

| # | Ketika… | Saya ingin… | Supaya… |
|---|---|---|---|
| A1 | hari ujian dimulai | melihat status semua jadwal & peserta | bisa turun tangan sebelum siswa terblokir |
| A2 | ada kartu soal `submitted` | meninjau & menyetujui | bank soal siap dipakai |
| A3 | ada akun bermasalah | mereset login/sandi | peserta tidak kehilangan waktu ujian |
| A4 | ada kecurigaan kebocoran | membaca log & analisis butir | integritas ujian terjaga |
| A5 | akhir periode | mengarsipkan laporan & mencadangkan basis data | data aman dan dapat diaudit |
| A6 | ada perubahan data sekolah | menyinkronkan Dapodik | data induk tidak ganda |

**Alur kerja utama**

1. Masuk → dashboard memprioritaskan **anomali** (ujian macet, antrean review,
   backup kedaluwarsa).
2. Telusuri → *Data Ujian* atau *Pengguna*.
3. Bertindak → setujui, reset, jadwalkan, pulihkan.
4. Verifikasi → log aktivitas & arsip laporan.
5. Tutup hari → laporan harian, backup.

**Prioritas informasi**

| Tingkat | Isi |
|---|---|
| T1 (harus terlihat tanpa scroll) | alert sistem, jadwal aktif/macet, antrean review kartu soal |
| T2 | KPI institusi (bank soal, siswa, ruang, jadwal), aktivitas hari ini |
| T3 | log aktivitas, pengumuman, tautan pengelolaan |
| T4 | pengaturan, backup, Dapodik, pembersihan data |

**Anti-kebutuhan (jangan tampilkan):** tutorial langkah-demi-langkah; daftar
siswa mentah; detail butir soal di beranda.

---

### 4.2 Guru — "Meja Kerja Akademik"

**Mandat:** menyusun bank soal & kartu soal, mengajar, menilai, dan bila
ditugaskan ikut mengawasi ruang.

**Pertanyaan pertama saat membuka dashboard:**
> "Apa yang menunggu saya kerjakan, dan kelas mana yang perlu perhatian?"

**Jobs To Be Done**

| # | Ketika… | Saya ingin… | Supaya… |
|---|---|---|---|
| T1 | masuk pagi | melihat kartu soal berstatus `revision` milik saya | tidak ada tugas yang tertinggal |
| T2 | menyiapkan ujian | melihat bank soal saya & kelengkapannya | ujian tidak kekurangan butir |
| T3 | selesai ujian | melihat kelengkapan nilai kelas saya | rapor tidak tertunda |
| T4 | ditugaskan mengawas | melihat jadwal & ruang pengawasan saya | datang ke ruang yang benar |
| T5 | ada siswa tertinggal | melihat siapa yang belum menyelesaikan | bisa menindaklanjuti |

**Alur kerja utama**

1. Masuk → dashboard membuka dengan **Tugas Saya** (revisi kartu soal, draft
   bank, kelengkapan nilai).
2. Kerjakan → Bank Soal / Kartu Soal / Ujian Praktik.
3. Nilai → Pengelolaan Nilai (proses, STS, sumatif, akhir).
4. Pantau → Status Siswa (hanya kelas/mapel yang diampu).
5. Tutup → pengumuman & profil.

**Prioritas informasi**

| Tingkat | Isi |
|---|---|
| T1 | tugas menunggu (kartu soal revisi, bank draft, nilai belum lengkap) |
| T2 | jadwal mengajar/mengawas saya hari ini & pekan ini |
| T3 | ringkasan performa kelas saya (rata-rata, ketuntasan) |
| T4 | bank soal saya, pengumuman, panduan |

**Anti-kebutuhan:** total siswa sekolah, total ruangan, kapasitas kursi
sekolah, log audit global, pengaturan sistem.

---

### 4.3 Panitia — "Pos Komando Hari-H"

**Mandat:** menyiapkan dan melancarkan pelaksanaan: jadwal, sesi, ruang,
alokasi peserta, pembagian pengawas, administrasi cetak, verifikasi laporan.

**Pertanyaan pertama saat membuka dashboard:**
> "Apakah ujian hari ini siap, dan di mana ada kekurangan?"

**Jobs To Be Done**

| # | Ketika… | Saya ingin… | Supaya… |
|---|---|---|---|
| P1 | pagi hari ujian | melihat timeline sesi hari ini | tahu apa yang harus siap kapan |
| P2 | satu jam sebelum sesi | melihat okupansi ruang vs kapasitas | tidak ada siswa tanpa kursi |
| P3 | ada siswa belum teralokasi | menempatkan mereka | tidak ada yang tertinggal |
| P4 | pengawas belum lengkap | melihat celah penugasan | setiap ruang punya pengawas |
| P5 | butuh dokumen | mencetak kartu/absen/berita acara | administrasi lengkap |
| P6 | sesi selesai | memverifikasi berita acara & pakta | arsip sah |

**Alur kerja utama**

1. Masuk → dashboard menampilkan **hari ini**: sesi berjalan, sesi berikutnya,
   ruang terisi, celah pengawas, siswa belum teralokasi.
2. Siapkan → Jadwal, Sesi, Ruang, Ruang/Sesi, Pembagian Pengawas.
3. Cetak → Administrasi Ujian.
4. Pantau → Monitoring Ujian.
5. Tutup → verifikasi laporan, arsip.

**Prioritas informasi**

| Tingkat | Isi |
|---|---|
| T1 | timeline sesi hari ini, ruang terisi/kapasitas, celah pengawas, siswa belum teralokasi |
| T2 | aksi cepat cetak (kartu, absen, berita acara), monitoring live |
| T3 | nilai ujian, analisis TP, arsip |
| T4 | data induk (bila diberi izin), pengumuman |

**Anti-kebutuhan:** log audit global, pengaturan aplikasi (tulis), backup basis
data, detail butir soal.

---

### 4.4 Pengawas — "Konsol Pengawasan Ruang"

**Mandat:** mengawasi pelaksanaan di ruang & sesi yang **ditugaskan**, menjaga
integritas, dan menangani kendala peserta secara langsung.

**Pertanyaan pertama saat membuka dashboard:**
> "Saya bertugas di mana, berapa peserta di ruang saya, dan ada masalah apa?"

**Jobs To Be Done**

| # | Ketika… | Saya ingin… | Supaya… |
|---|---|---|---|
| W1 | datang ke sekolah | tahu ruang & sesi tugas saya hari ini | langsung ke lokasi yang benar |
| W2 | sesi berjalan | melihat peserta aktif, selesai, terblokir | tahu siapa yang perlu dibantu |
| W3 | peserta lupa token/terkunci | membuka kunci & reset login | siswa bisa lanjut |
| W4 | peserta butuh waktu tambahan | menambah waktu | tidak ada yang kehilangan waktu |
| W5 | ada pelanggaran | mencatat & melihat jejaknya | integritas terdokumentasi |
| W6 | sesi selesai | melihat rekap ruang saya | laporan cepat |

**Alur kerja utama**

1. Masuk → dashboard menampilkan **penugasan saya** (ruang/sesi/jadwal) dan
   status live-nya.
2. Masuk monitoring → daftar peserta ruang saya.
3. Tangani → reset login, buka kunci, tambah waktu, paksa selesai.
4. Catat → pelanggaran.
5. Selesai → rekap ruang saya.

**Prioritas informasi**

| Tingkat | Isi |
|---|---|
| T1 | penugasan hari ini (jadwal · ruang · sesi), hitungan live ruang saya |
| T2 | daftar peserta bermasalah (terblokir, pelanggaran, waktu habis) |
| T3 | aksi darurat per peserta |
| T4 | panduan pengawas, pengumuman, jam server |

**Anti-kebutuhan:** jumlah seluruh siswa sekolah, daftar bank soal, data induk,
pengaturan, backup, analisis butir, dan nilai **di luar** jadwal penugasannya.
("Nilai Ujian" tetap ada di menu pendukung — lihat §6.5 — tetapi hanya memuat
jadwal pada `ProctorScope`-nya, sesuai baris "r" di §8.1.)

---

## 5. Skema Warna

### 5.1 Aturan dasar

- **Netral tetap netral.** Permukaan (`--surface`), garis (`--line`), tinta
  (`--ink`) tidak berubah per peran.
- **Aksen hanya untuk identitas.** Definisi permukaan identitas:
  - garis aksen 4px di puncak sidebar,
  - item navigasi aktif,
  - chip peran di navbar/page-header,
  - ikon page-header,
  - aksen kartu KPI prioritas-1,
  - grafik yang mewakili peran (opsional).
- **Aksen tidak boleh dipakai untuk status.** Merah/hijau/kuning tetap milik
  `danger/success/warning`.

### 5.2 Token aksen per peran

| Token | Admin | Guru | Panitia | Pengawas |
|---|---|---|---|---|
| `--role-accent` | `#0b5fef` | `#0f766e` | `#b45309` | `#be123c` |
| `--role-accent-strong` | `#0943aa` | `#115e59` | `#92400e` | `#9f1239` |
| `--role-accent-soft` | `#e1edff` | `#ccfbf1` | `#fef3c7` | `#ffe4e6` |
| `--role-accent-on-dark` | `#5a95ff` | `#2dd4bf` | `#fbbf24` | `#fb7185` |
| `--role-accent-rail` | `#90b9ff` | `#5eead4` | `#fcd34d` | `#fda4af` |
| Nama peran | Administrator | Guru | Panitia | Pengawas |
| Ikon peran | `ri-shield-star-fill` | `ri-book-open-fill` | `ri-community-fill` | `ri-eye-fill` |

Alasan pemilihan (bukan sekadar dekorasi):

| Peran | Warna | Alasan |
|---|---|---|
| Admin | Indigo/biru | Warna institusi & otoritas; sudah menjadi `primary` sistem, sehingga tidak menambah bahasa warna baru |
| Guru | Teal | Asosiasi pertumbuhan/pembelajaran; jauh dari merah (bahaya) dan dari biru admin |
| Panitia | Amber | Warna koordinasi/logistik dan kewaspadaan ringan; khas "harian acara" |
| Pengawas | Rose | Warna kewaspadaan/integritas; paling dekat dengan semantik "pantau" tanpa menabrak merah status (`#dc2626`) |

### 5.3 Kontras terukur (WCAG 2.1)

Rasio dihitung terhadap latar yang benar-benar dipakai di sistem.

| Aksen | di atas `#ffffff` | di atas `#f8fafc` (page) | teks putih di atas aksen | di atas sidebar `#1b2234` (varian rail) |
|---|---|---|---|---|
| Admin `#0b5fef` | 5.39:1 | 5.15:1 | 5.39:1 | 7.98:1 |
| Guru `#0f766e` | 5.47:1 | 5.23:1 | 5.47:1 | 10.71:1 |
| Panitia `#b45309` | 5.02:1 | 4.80:1 | 5.02:1 | 10.99:1 |
| Pengawas `#be123c` | 6.29:1 | 6.01:1 | 6.29:1 | 8.38:1 |

Semua lolos **AA untuk teks normal (≥ 4.5:1)**. Varian gelap:

| Aksen gelap | di atas `#111827` (surface) | di atas `#030712` (page) |
|---|---|---|
| `#5a95ff` | 6.06:1 | 6.88:1 |
| `#2dd4bf` | 9.53:1 | 10.82:1 |
| `#fbbf24` | 10.63:1 | 12.06:1 |
| `#fb7185` | 6.59:1 | 7.48:1 |

### 5.4 Penerapan teknis (atribut, bukan kelas)

`AdminCssVocabularyTest` menuntut setiap kelas di Blade punya aturan CSS. Karena
itu aksen peran diterapkan lewat atribut di `<html>`, bukan kelas baru per view:

```blade
{{-- layouts/cbt_admin.blade.php --}}
<html lang="id" data-role="{{ \App\Support\StaffRole::of(auth()->user()) }}">
```

```css
/* resources/css/admin.css — token runtime, di luar @theme */
[data-role="admin"]   { --role-accent:#0b5fef; --role-accent-soft:#e1edff; --role-accent-on-dark:#5a95ff; --role-accent-rail:#90b9ff; }
[data-role="guru"]    { --role-accent:#0f766e; --role-accent-soft:#ccfbf1; --role-accent-on-dark:#2dd4bf; --role-accent-rail:#5eead4; }
[data-role="panitia"] { --role-accent:#b45309; --role-accent-soft:#fef3c7; --role-accent-on-dark:#fbbf24; --role-accent-rail:#fcd34d; }
[data-role="pengawas"]{ --role-accent:#be123c; --role-accent-soft:#ffe4e6; --role-accent-on-dark:#fb7185; --role-accent-rail:#fda4af; }

/* default aman bila atribut tidak ada */
html { --role-accent:#0b5fef; --role-accent-soft:#e1edff; --role-accent-on-dark:#5a95ff; --role-accent-rail:#90b9ff; }
```

Kemudian sidebar membaca satu variabel yang sama:

```blade
{{-- sidebar: garis puncak identitas --}}
<div class="h-1 w-full shrink-0" style="background: var(--role-accent-rail)"></div>
```

dan item aktif:

```blade
class="... {{ $itemAktif ? 'text-white' : 'text-slate-300' }}"
style="{{ $itemAktif ? 'background: color-mix(in srgb, var(--role-accent) 38%, transparent)' : '' }}"
```

> Catatan: nilai `style` sebaris sudah menjadi pola yang diterima di repo ini
> (lihat `x-admin::stat-card` yang mengoper `--tone`/`--soft`), sehingga tidak
> menambah kosakata kelas.

### 5.5 Buta warna

Empat aksen tidak boleh menjadi satu-satunya pembeda:

- Admin (biru) vs Panitia (amber) aman untuk deuteranopia.
- Guru (teal) vs Pengawas (rose) tetap berbeda kecerahan (5.47 vs 6.29) dan
  dibedakan oleh **label teks** serta **ikon**.
- Label peran selalu hadir di chip header: `Administrator`, `Guru`, `Panitia`,
  `Pengawas`.

---

## 6. Struktur Navigasi

### 6.1 Aturan informasi-arstitektur

1. **Maksimal 2 tingkat.** Submenu hanya untuk admin dan guru. Panitia dan
   pengawas memakai item tunggal.
2. **Maksimal 4 seksi** per peran; pengawas maksimal 2.
3. **Item pertama = pekerjaan utama**, bukan "Beranda".
4. **Label mengikuti kata kerja pekerjaan**, bukan nama tabel.
5. **Badge hanya untuk beban kerja yang dapat ditindaklanjuti.**
6. **Konsistensi istilah:** "Dashboard" untuk halaman ringkasan, "Beranda"
   dihapus dari menu staf (istilah "Beranda" disimpan untuk portal siswa).

### 6.2 Admin — 4 seksi, 39 tautan

```
RINGKASAN
  Dashboard                (anomali & antrean review tampil di zona 1)
DATA & UJIAN
  Data Umum ▸ (Tahun, Mapel, Jurusan, Kelas, Siswa, Guru)
  Data Ujian ▸ (Jenis, Sesi, Ruang, Nomor Peserta, Ruang/Sesi,
                Pembagian Pengawas, TP, Kartu Soal, Bank Soal, Nilai)
PELAKSANAAN
  Manajemen Ujian ▸ (Jadwal, Ujian Praktik, Template Rubrik, Alokasi,
                     Cetak Adm, Aktivasi, Status Siswa, Hasil Ujian,
                     Analisis TP, Arsip Laporan, Laporan Harian)
  Pengumuman
SISTEM
  Profil Sekolah
  Data User ▸ (Administrator, Guru, Panitia, Siswa)
  Database ▸ (Backup, Data Manager, Cleanup Images)
  Integrasi Dapodik
  Log Aktivitas
  Profil Saya
```

Alasan: admin adalah satu-satunya peran yang wajar memiliki semua modul, jadi
yang dioptimalkan adalah **pengelompokan**, bukan pemangkasan. "Anomali &
Tugas" tidak dijadikan menu tersendiri (agar tidak menambah satu tujuan
navigasi yang belum punya rute), melainkan **zona 1 di dashboard**: pertanyaan
admin adalah "apa yang rusak hari ini", bukan "apa saja modul".

### 6.3 Guru — 3 seksi, 14 tautan

```
TUGAS SAYA
  Dashboard                  (badge: jumlah tugas menunggu)
  Kartu Soal                 (badge: revision milik saya)
  Pengelolaan Nilai          (badge: kelas belum lengkap) ← badge baru
BANK & PERANGKAT SOAL
  Bank Soal
  Ujian Praktik
  Template Rubrik
  Tujuan Pembelajaran
PENGAWASAN & JADWAL
  Jadwal Ujian
  Status Siswa
  Hasil Ujian
  Panduan Pengawasan        ← ganti label dari "Panduan Pengawas"
  Log Aktivitas
  Pengumuman
  Profil Saya
```

Alasan: guru punya dua pekerjaan besar — **menyusun soal** dan **menilai** —
serta satu pekerjaan kondisional — **mengawas**. Urutan menu mengikuti urutan
beban, bukan urutan modul.

### 6.4 Panitia — 3 seksi, 14 tautan

```
HARI INI
  Dashboard                  (timeline sesi + kesiapan)
  Monitoring Ujian
  Jadwal Ujian
PELAKSANAAN
  Pembagian Pengawas
  Ruang/Sesi                 ← dipindah ke atas: inti pekerjaan panitia
  Administrasi Ujian
  Data Siswa (Reset Login)
  Data Panitia
PELAPORAN
  Nilai Ujian
  Analisis TP
  Arsip Laporan
  Laporan Harian
  Panduan Pengawasan
  Profil Saya
```

Alasan: panitia bekerja dalam **siklus hari**, bukan siklus data. Karena itu
"Jadwal" dan "Monitoring" naik, sementara "Nilai" turun ke pelaporan.

### 6.5 Pengawas — 2 seksi, 9 tautan

```
PENGAWASAN SAYA
  Dashboard                  (penugasan hari ini)
  Monitoring Ujian
  Jadwal Ujian
  Administrasi Ujian
PENDUKUNG
  Panduan Pengawasan
  Pengumuman
  Profil Saya
  Nilai Ujian
  Arsip Laporan
```

Alasan: pengawas tidak mengelola apa pun. Menu harus berhenti di "apa yang saya
awasi" dan "apa yang membantu saya mengawasi". Setiap item tambahan menambah
beban kognitif tanpa menambah kemampuan. "Nilai Ujian" dan "Arsip Laporan" di
seksi PENDUKUNG bukan pengecualian: keduanya read-only dan terskop penugasan
(§8.1), jadi tetap berada di bawah "apa yang membantu saya mengawasi".

### 6.6 Perbandingan bentuk

| Aspek | Admin | Guru | Panitia | Pengawas |
|---|---|---|---|---|
| Seksi | 4 | 3 | 3 | 2 |
| Item teratas | 1 | 3 | 3 | 1 |
| Grup submenu | 4 | 1 | 0 | 0 |
| Kedalaman | 2 | 2 | 1 | 1 |
| Tautan total | 39 | 14 | 14 | 9 |
| Badge | kartu soal masuk | tugas sendiri | — | — |

### 6.7 Aksi cepat (command bar) per peran

Aksi cepat dashboard **wajib berasal dari himpunan kapabilitas peran yang sama
dengan menu** (memperbaiki G4).

| Peran | Aksi cepat (maks. 4) |
|---|---|
| Admin | Monitoring · Bank Soal · Data User · Backup |
| Guru | Bank Soal · Kartu Soal · Pengelolaan Nilai · Jadwal |
| Panitia | Monitoring · Pembagian Pengawas · Administrasi Ujian · Jadwal |
| Pengawas | Monitoring · Panduan Pengawasan · Jadwal |

> Catatan historis: "Ruang/Sesi" baru masuk menu panitia pada F5 (§12.12).
> Daftar aksi cepat di atas sengaja tidak memuatnya — quick link mengikuti
> prioritas harian, bukan seluruh himpunan menu.
>
> Istilah "aksi cepat" di dokumen ini **selalu** berarti tautan cepat dashboard
> (quick link) seperti tabel di atas. Tombol cetak pada panel kesiapan panitia
> (§7.4) adalah komponen navigasi ke modul Administrasi Ujian — namanya di sana
> "Aksi cetak" agar tidak tertukar dengan quick link dashboard.

### 6.8 Aturan label & istilah

| Sebelum | Sesudah | Alasan |
|---|---|---|
| `HOME` | `RINGKASAN` | Campuran bahasa Inggris dalam UI Indonesia |
| `MENU UTAMA` | `TUGAS SAYA` / `PENGAWASAN SAYA` | Menyatakan isi, bukan posisi |
| `Beranda` | `Dashboard` | Konsisten dengan judul halaman "Beranda Utama" |
| `Panduan Pengawas` | `Panduan Pengawasan` | Berlaku juga untuk guru proktor |
| `Administrasi Ujian` | tetap | Sudah berupa kata kerja benda yang jelas |

---

## 7. Tata Letak Dashboard per Peran

### 7.1 Kerangka bersama

```
┌──────────────────────────────────────────────────────────────┐
│ NAVBAR: [☰] [logo] [chip peran] [periode]      [🔔][🌙][👤]  │
├───────────┬──────────────────────────────────────────────────┤
│ SIDEBAR   │ PAGE HEADER (satu-satunya judul halaman)         │
│ ▔▔▔ aksen │ [ikon] Beranda …            [aksi halaman]        │
│ menu      ├──────────────────────────────────────────────────┤
│           │ ZONA 1 — Prioritas (di atas lipatan)             │
│           │ ZONA 2 — Angka pendukung                         │
│           │ ZONA 3 — Daftar & detail                         │
│           │ ZONA 4 — Tautan lanjutan                         │
└───────────┴──────────────────────────────────────────────────┘
```

Grid: `grid-cols-12`, gutter `gap-5 sm:gap-6`, kartu `rounded-card`,
`border-line`, `bg-surface`, `shadow-card`.

Kendala test: dashboard **tidak boleh** mengulang judul halaman sebagai heading
di dalam konten. Karena itu zona 1 memakai kalimat sapaan/ringkasan, bukan
`<h1>Beranda Utama`.

### 7.2 Admin

```
ZONA 1 ── Alert bar (hanya bila ada anomali)
          [⚠ 2 kartu soal menunggu review] [⚠ backup 9 hari] [⏱ 3 sesi bermasalah]

ZONA 1 ── Hero kendali (7/12)            │ Jadwal berikutnya (5/12)
          "Selamat pagi, Admin."          │ 08:00–09:30 · TL-01 · token 4F2A
          hari/tanggal · 12 peserta aktif │ mulai dalam 18 menit
          [Monitoring] [Data User]        │ [Pantau]

ZONA 2 ── 5 KPI institusional (grid 2/3/5 kolom responsif)
          Bank Soal | Siswa | Ruang | Jadwal Aktif | Ujian Hari Ini

ZONA 3 ── Jadwal terkini (tabel, 7/12)   │ Antrean review (5/12)
                                             kartu soal submitted
ZONA 4 ── Log aktivitas (7/12)           │ Pengumuman (5/12)
```

Perubahan kunci dibanding kondisi sekarang:
- Tambah **alert bar anomali** di atas semuanya.
- KPI turun dari zona 1 ke zona 2 — angka tidak lagi menjadi hal pertama.
- Grid KPI menjadi `grid-cols-2 sm:grid-cols-3 xl:grid-cols-5` (memperbaiki G9).

### 7.3 Guru

```
ZONA 1 ── "Tugas Saya" (8/12)            │ Jadwal saya (4/12)
          ┌ 4 kartu tugas ────────────┐   │ Hari ini
          │ Revisi kartu soal   3     │   │ 07:30  XII TKJ · Mapel A · R-2
          │ Bank soal draft     57    │   │ 10:00  XI AKL · Mapel B · R-1
          │ Nilai belum lengkap 2 kls │   │ [Lihat jadwal]
          │ Ujian belum dinilai  14   │   │
          └──────────────────────────┘   │

ZONA 2 ── Ringkasan pekerjaan (4 kartu, skala kecil)
          Bank Soal Saya | Butir Soal Saya | Kartu Soal Approved | Kelas Diampu

ZONA 3 ── Performa kelas saya (8/12)     │ Status kartu soal (4/12)
          tabel: kelas · rata-rata ·     │ donat: draft/revision/
          ketuntasan · belum selesai     │ submitted/approved

ZONA 4 ── Pengumuman (12/12, ringkas)
```

Prinsip: **guru tidak melihat satu pun angka tingkat sekolah**. Semua kueri
disaring `teacher_id`/kelas yang diampu.

### 7.4 Panitia

```
ZONA 1 ── "Kesiapan Hari Ini" (strip 4 metrik)
          [Sesi hari ini 3] [Ruang terisi 18/20] [Pengawas 6/8] [Belum teralokasi 4]

ZONA 1 ── Timeline sesi hari ini (8/12)  │ Panel kesiapan (4/12)
          08:00 ● Sesi 1 — berjalan       │ ✔ Ruang lengkap
          10:00 ○ Sesi 2 — 24 menit lagi  │ ✖ 2 ruang tanpa pengawas
          13:00 ○ Sesi 3 — belum           │ ✖ 4 siswa belum dapat kursi
          [Pantau] [Cetak absen]          │ [Lengkapi penugasan]

ZONA 2 ── Okupansi ruang (6/12)          │ Aksi cetak (6/12)
          bar per ruang: 24/30, 30/30…    │ [Cetak Kartu Peserta]
                                          │ [Cetak Daftar Hadir]
                                          │ [Berita Acara]
                                          │ [Pakta Integritas]

ZONA 3 ── Verifikasi laporan terbaru     │ Pengumuman
```

Prinsip: panitia melihat **kesiapan**, bukan pencapaian. Setiap metrik merah
harus dapat diklik menuju layar perbaikannya.

### 7.5 Pengawas

```
ZONA 1 ── "Penugasan Saya Hari Ini" (12/12, satu baris besar)
          [08:00–09:30]  Ujian Matematika · Ruang R-2 · Sesi 1
          [Buka Monitoring]

ZONA 2 ── Live ruang saya (4 kartu)
          Aktif 18 | Selesai 6 | Terblokir 2 | Pelanggaran 3

ZONA 3 ── Peserta perlu perhatian (8/12)
          ⛔ Budi S. — terkunci 4 mnt  [Buka Kunci] [Reset Login]
          ⏱  Sari W. — 2 pelanggaran   [Tambah 10 mnt]
          ✔  Andi P. — selesai

ZONA 3 ── Jejak pelanggaran (4/12)       │ Panduan singkat (4/12)
```

Prinsip: pengawas hanya melihat **satu jadwal** (yang sedang/berikutnya pada
penugasannya). Bila tidak ada penugasan, tampilkan keadaan kosong yang
menjelaskan hal itu — bukan angka sekolah.

### 7.6 Perilaku responsif

| Breakpoint | Admin | Guru | Panitia | Pengawas |
|---|---|---|---|---|
| `< 576px` | KPI 2 kolom; tabel → kartu ringkas; log 1 kolom | Tugas 1 kolom; jadwal di bawah | Timeline vertikal; aksi cepat grid 2 | Aksi peserta jadi tombol lebar penuh |
| `576–991px` | KPI 3 kolom; hero 1 kolom | Tugas 2 kolom | Kesiapan 2 kolom | KPI 2 kolom |
| `≥ 992px` | Tata letak penuh | Tata letak penuh | Tata letak penuh | Tata letak penuh |

Aksi pengawas memakai tinggi minimum **44px** dan jarak antar-target **≥ 8px**
(§11).

### 7.7 Komponen bersama

Karena keempat dashboard memakai komponen yang sama, tidak ada duplikasi gaya:

| Komponen | Dipakai | Catatan |
|---|---|---|
| `x-admin::card` | semua | satu radius/border/shadow |
| `x-admin::stat-card` | semua | `tone` diisi aksen peran untuk kartu prioritas-1 |
| `x-admin::badge` | semua | varian semantik tidak diubah |
| `x-admin::button` | semua | varian `primary` mengikuti aksen peran |
| `x-admin::empty-state` | semua | menjelaskan alasan kosong, bukan "tidak ada data" |

### 7.8 Status penerapan terhadap tata letak §7

§7.2–§7.5 di atas adalah **target akhir**, bukan dokumentasi kondisi berjalan.
Dashboard yang live hari ini adalah satu view dengan hero + KPI adaptif + zona
per peran (lihat §12); tabel ini memetakan seberapa jauh tiap peran dari
tata letaknya sendiri, agar backlog tidak tersimpan implisit.

| Peran | Sudah live | Backlog menuju §7 |
|---|---|---|
| Admin (§7.2) | Hero sapaan + jadwal berikutnya, alert bar anomali + umur backup + sesi bermasalah (§12.15/§12.18/§12.19), **KPI 4** (tanpa "Ujian Dimulai", §12.22), jadwal terkini **full-width** + antrean review, log aktivitas, pengumuman | — (§7.2 lengkap) |
| Guru (§7.3) | Hero, **Tugas Saya** 4 kartu (§12.15), **Status Kartu Soal** + **Performa Kelas** (§12.18/§12.21), KPI 4 terskop, jadwal, log miliknya, pengumuman | Ringkasan 4 KPI kecil (non-esensial) |
| Panitia (§7.4) | Hero, **strip Kesiapan Hari Ini** (§12.15), **Timeline Sesi** + **Okupansi Ruang** + **Aksi Cetak** (§12.17), **Verifikasi Laporan** (§12.21), panel Kesiapan Hari-H, jadwal, log, pengumuman | — (§7.4 lengkap) |
| Pengawas (§7.5) | Hero, **bar Penugasan Berikutnya** (§12.15), **Konsol Ruang** live per ruang+sesi (§12.16), **Perlu Perhatian** + **aksi darurat** (§12.16/§12.21), KPI 3, Zona Pengawasan per jadwal, jadwal, pengumuman | — (§7.5 lengkap) |

Backlog di atas belum memiliki fase tersendiri di §12.5; ia merupakah sisa
pekerjaan F2–F4 yang ditandai ✅ karena irisan fungsionalnya (skop data + zona
kunci) sudah hijau — status ✅ di sana tidak berarti komposisi §7 sudah tercapai.

---

## 8. Set Fitur & Matriks Kapabilitas

Notasi: **C** baca, **U** ubah, **D** hapus, **—** tidak terlihat, **r** hanya
baca dengan skop.

### 8.1 Matriks modul × peran

| Modul | Admin | Guru | Panitia | Pengawas |
|---|---|---|---|---|
| Dashboard institusional | C | — | — | — |
| Dashboard tugas pribadi | C | C | — | — |
| Dashboard kesiapan hari-H | C | — | C | — |
| Dashboard konsol ruang | C | — | C | C |
| Data induk (tahun/mapel/jurusan/kelas/siswa/guru) | CUD | — | CUD | — |
| Organisasi ujian (jenis/sesi/ruang/nomor) | CUD | — | CUD | — |
| Alokasi ruang-sesi peserta | CUD | — | CUD | — |
| Pembagian pengawas | CUD | — | CUD | — |
| Jadwal ujian | CUD | r (bank sendiri) | CUD | r |
| Bank soal | CUD | CUD (milik sendiri) | CUD | — |
| Kartu soal | CUD + review | CUD (milik sendiri) | CUD + review | — |
| Ujian praktik & rubrik | CUD | CUD (milik sendiri) | CUD | — |
| Tujuan pembelajaran | CUD | CUD (mapel diampu) | CUD | — |
| Pengelolaan nilai | CUD | CUD (kelas diampu) | CUD | r |
| Monitoring ujian | penuh | skop penugasan | penuh | skop penugasan |
| Aksi proktor (reset/unblock/tambah waktu/paksa selesai) | ✓ | ✓ (penugasan) | ✓ | ✓ (penugasan) |
| Administrasi cetak | ✓ | ✓ | ✓ | ✓ |
| Verifikasi berita acara/pakta | CUD | — | CUD | r (hanya milik penugasannya) |
| Log aktivitas | C + D | C | C + D | — |
| Pengumuman | CUD | C | CUD | C |
| Manajemen pengguna | CUD | — | CUD | — |
| Pengaturan aplikasi | CUD | — | r | — |
| Backup & pemulihan | CUD | — | — | — |
| Pembersihan data | CUD | — | — | — |
| Integrasi Dapodik | CUD | — | CUD | — |
| Analisis butir / KPI mutu | C | C (bank sendiri) | C | — |
| Arsip & laporan harian | C | — | C | r |
| Profil sendiri | CU | CU | CU | CU |

### 8.2 Kebijakan sembunyikan vs nonaktifkan

| Situasi | Perlakuan | Contoh |
|---|---|---|
| Peran tidak berhak | **Tidak dirender** | tombol "Hapus Pengguna" untuk guru |
| Peran berhak, state memblokir | **Dirender nonaktif + alasan** | "Paksa Selesai" saat ujian belum mulai |
| Peran berhak, data kosong | **Empty state + CTA** | "Belum ada jadwal — buat jadwal" |
| Peran berhak, aksi berisiko | **Konfirmasi + alasan** | "Pulihkan basis data akan menimpa data" |

### 8.3 Aksi berisiko

Aksi berikut tidak boleh berada di dashboard tanpa konfirmasi eksplisit, dan
tidak boleh berada di zona 1 untuk peran mana pun:

- pemulihan basis data,
- pembersihan data ujian,
- penghapusan log audit,
- penghapusan akun,
- paksa selesai peserta,
- pengulangan ujian.

Alasan: dashboard dibuka puluhan kali sehari; aksi ireversibel di sana
meningkatkan peluang salah klik secara kuadratik.

---

## 9. Hierarki Visual

### 9.1 Tangga lima tingkat (sama di semua peran)

| Level | Peran visual | Ukuran | Token |
|---|---|---|---|
| L0 Identitas peran | garis aksen sidebar + chip peran | 4px / 11px | `--role-accent` |
| L1 Judul & aksi halaman | page-header | 20px / semibold | `text-ink-strong` |
| L2 Prioritas kerja | kartu tugas, alert, panel kesiapan | 18–24px angka | `--role-accent` |
| L3 Angka pendukung | KPI, tabel, daftar | 14–16px | `text-ink` |
| L4 Tautan lanjutan | "Lihat semua", arsip | 12px | `text-ink-muted` |

Yang berbeda antar peran adalah **isi tiap tingkat**, bukan ukurannya. Ini
menjaga konsistensi sambil tetap membuat dashboard terasa berbeda.

### 9.2 Isi tiap tingkat per peran

| Level | Admin | Guru | Panitia | Pengawas |
|---|---|---|---|---|
| L2 (paling menonjol) | alert anomali | tugas menunggu | kesiapan sesi | penugasan ruang |
| L3 | KPI institusi | jadwal & performa kelas | okupansi ruang | hitungan live ruang |
| L4 | log, arsip | bank soal, pengumuman | verifikasi, cetak | panduan, pengumuman |

### 9.3 Tipografi

| Peran teks | Kelas | Catatan |
|---|---|---|
| Judul halaman (satu-satunya) | `text-xl font-extrabold font-heading` | dari page-header layout |
| Angka utama KPI | `text-lg` (compact) / `text-2xl` | dari `stat-card` |
| Judul kartu | `text-sm font-semibold` | dari `x-admin::card` |
| Isi | `text-xs`/`text-sm` | tidak di bawah 12px |
| Metadata | `text-[0.68rem] uppercase tracking-wider` | hanya untuk label, bukan isi |

### 9.4 Warna dalam hierarki

- **Aksen peran**: hanya L0 dan L2.
- **Netral**: L1, L3, L4.
- **Semantik** (`emerald/rose/amber/sky`): hanya status, dan hanya bila status
  itu benar-benar bermakna bagi peran tersebut.

Contoh aturan praktis: di dashboard pengawas, "Terblokir" memakai rose; di
dashboard guru, tidak ada kartu "Terblokir" sama sekali.

### 9.5 Elevasi

| Elemen | Bayangan |
|---|---|
| Kartu biasa | `shadow-card` |
| Kartu prioritas (L2) | `shadow-card` + border aksen |
| Panel mengambang, dropdown, modal | `shadow-pop` |

Tidak menambah level elevasi baru per peran.

---

## 10. Alasan Desain (Rationale Matrix)

| # | Perbedaan | Alasan | Bukti / kendala | Risiko bila diabaikan |
|---|---|---|---|---|
| R1 | Aksen warna per peran | Pengguna harus tahu "saya di area siapa" tanpa membaca | Tidak ada identitas visual saat ini (G1) | Salah peran → salah asumsi wewenang |
| R2 | Shell tetap satu | Empat layout = empat kali perbaikan bug aksesibilitas | `PageChromeConsistencyTest`, `SidebarChromeTest` | Regresi chrome, biaya perawatan naik |
| R3 | Atribut `data-role`, bukan kelas per peran | `AdminCssVocabularyTest` mengunci kosakata kelas | Test memindai kelas di Blade | Test gagal / kelas mati |
| R4 | Dashboard dipecah per peran | Angka institusional tidak menjawab pertanyaan peran sempit (G2/G3) | Dashboard tunggal saat ini | Dashboard diabaikan; pengguna membuka menu manual |
| R5 | Guru melihat "Tugas Saya" lebih dulu | Pekerjaan guru bersifat antrean, bukan pemantauan | Badge `revision` hanya di sidebar | Tugas revisi tertinggal |
| R6 | Panitia mendapat layar kesiapan hari-H | Panitia bekerja dalam siklus hari (G6) | Menu panitia sudah berorientasi pelaksanaan | Kekurangan ruang/pengawas ditemukan terlambat |
| R7 | Pengawas hanya melihat penugasan | `ProctorScope` sudah membatasi data di server | `ProctorScopeTest` 9 skenario | UI menampilkan angka yang tidak boleh dipakai |
| R8 | Aksi cepat = subset menu | Quick link saat ini melampaui menu (G4) | Dashboard merender Bank Soal untuk pengawas | Jalan pintas ke modul asing |
| R9 | Warna aksen ≠ warna status | Menjaga makna merah/hijau/kuning | `badge` semantik sudah dipakai luas | Status tidak terbaca; salah tafsir bahaya |
| R10 | Navigasi maksimal 2 tingkat | Pengawas/panitia bekerja cepat di lapangan | Sidebar saat ini punya grup dalam | Klik berlebih saat jam ujian |
| R11 | Sembunyikan aksi tak berhak, nonaktifkan aksi terblokir state | 403 mendadak merusak kepercayaan | `StaffMenuAccessTest` sudah menjaga menu | Pengguna mengira sistem rusak |
| R12 | Badge diperluas ke nilai & bank soal | Beban kerja lintas modul tidak terlihat (G12) | Badge hanya di kartu soal | Tugas menumpuk tanpa sinyal |
| R13 | KPI responsif 2/3/5 | `grid-cols-5` memaksa 5 kolom di ponsel (G9) | `dashboard.blade.php` baris 209 | Kartu tak terbaca di perangkat lapangan |
| R14 | Label peran di chip header | Warna saja tidak cukup untuk buta warna | WCAG 1.4.1 (jangan hanya warna) | Sebagian pengguna tetap tidak bisa membedakan |
| R15 | Istilah "Dashboard" seragam | "Beranda/HOME/MENU UTAMA" membingungkan (G10) | Menu saat ini | Orientasi pengguna terganggu |

---

## 11. Aksesibilitas

Target: **WCAG 2.2 level AA**.

| Kriteria | Ketentuan | Cara verifikasi |
|---|---|---|
| 1.4.1 Penggunaan warna | Peran ditandai warna **+** label **+** ikon | Pemeriksaan manual + screenshot grayscale |
| 1.4.3 Kontras teks | ≥ 4.5:1 | Tabel §5.3 |
| 1.4.4 Ubah ukuran teks | Zoom 200% tanpa kehilangan konten | Uji browser |
| 1.4.10 Reflow | Tanpa scroll horizontal pada 320px | Uji viewport |
| 2.1.1 Keyboard | Semua aksi pengawas dapat dijangkau Tab | Uji keyboard-only |
| 2.4.1 Lewati blok | `skip-link` dipertahankan | Sudah ada |
| 2.4.3 Urutan fokus | Header → sidebar → konten | Uji Tab |
| 2.4.7 Fokus terlihat | `focus-visible:ring-2` pada target aksen | Uji visual |
| 2.5.8 Target Size (Minimum, AA) | ≥ 24×24px, atau pengecualian spasi; aksi lapangan memakai standar internal ≥ 44×44px dengan jarak ≥ 8px | Uji ponsel |
| 2.5.5 Target Size (Enhanced, AAA — di luar target AA) | ≥ 44×44px | Opsional |
| 3.3.1 Identifikasi galat | Pesan galat menyebut field | Sudah ada di form |
| 4.1.2 Nama/peran/nilai | `aria-current`, `aria-expanded`, `role` | Audit ARIA |

Tambahan:

- **`prefers-reduced-motion`**: animasi `fade-in-up` dinonaktifkan.
- **Jam server**: pengawas melihat jam server (bukan jam perangkat) karena
  perangkat ruang ujian bisa berbeda zona/waktu.
- **Bahasa**: `lang="id"` dipertahankan; istilah asing baru tidak ditambahkan.

---

## 12. Implementasi (P0 & P1 sudah diterapkan)

Bagian ini disusun agar dapat dieksekusi tanpa merombak arsitektur.

### 12.1 Lapisan identitas peran

1. Tambahkan `data-role` pada `<html>` di `layouts/cbt_admin.blade.php`.
2. Tambahkan blok token `[data-role=…]` di `resources/css/admin.css` (di luar
   `@theme`, di dekat blok `:root` runtime).
3. Ganti `bg-primary-600/35` pada item aktif sidebar dengan
   `color-mix(in srgb, var(--role-accent) 38%, transparent)`.
4. Tambahkan garis aksen 4px di puncak area brand sidebar.

Dampak test: tidak ada kelas baru di Blade → `AdminCssVocabularyTest` tetap
hijau. `SidebarChromeTest` hanya memeriksa keberadaan elemen, bukan warna.

### 12.2 Chip peran di navbar

```blade
@php($peran = \App\Support\StaffRole::of(auth()->user()))
<span class="role-chip inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold"
      style="background: var(--role-accent-soft); color: var(--role-accent)"
      title="Anda masuk sebagai {{ \App\Support\StaffRole::label(auth()->user()) }}">
    <i class="ri ri-{{ $peran === 'admin' ? 'shield-star-fill' : ($peran === 'guru' ? 'book-open-fill' : ($peran === 'panitia' ? 'community-fill' : 'eye-fill')) }}" aria-hidden="true"></i>
    {{ \App\Support\StaffRole::label(auth()->user()) }}
</span>
```

### 12.3 Dashboard resolver

Jangan membuat empat rute. Satu rute, satu controller, satu view; perbedaan
peran datang dari **kueri yang sudah terskop** dan zona yang dirender bersyarat.

> **Catatan implementasi.** Rancangan awal memecah view menjadi empat berkas
> (`admin/guru/panitia/pengawas.blade.php`). Saat diterapkan, lima zona dashboard
> (hero, KPI, tabel jadwal, log, pengumuman) masih ~90% identik; menyalinnya
> empat kali akan membuat setiap perbaikan chrome harus disunting di empat
> tempat dan justru menambah risiko `PageChromeConsistencyTest`. P1 karena itu
> menegakkan pemisahan di **lapisan data** (controller) dan **daftar kartu**
> (view), bukan di struktur berkas. Pemecahan fisik baru bernilai ketika isi
> zona benar-benar berbeda (P2: zona kesiapan panitia, P3: zona pengawasan).
>
> ```php
> // AdminCbtController::dashboard(Request $request)
> $peran = StaffRole::of($user);
> // bankQuery / scheduleQuery / attemptQuery dibatasi teacher_id (guru)
> // atau ProctorScope (pengawas) sebelum angka agregat dihitung.
> ```

### 12.4 Skop data per peran

| Peran | Sumber data yang **boleh** | Sumber data yang **tidak boleh** |
|---|---|---|
| Admin | `QuestionBank::count()`, `Student::count()`, `ExamRoom::sum('capacity')`, `ExamActivityLog`, `Announcement`, `DatabaseBackupService` | — |
| Guru | `QuestionBank::where('teacher_id', …)`, `Kartusoal::where('created_by', …)`, `NilaiGuru` kelas diampu, `ExamProctorAllocation` miliknya | total siswa sekolah, total ruangan, log global, backup |
| Panitia | `ExamSchedule` hari ini, `ExamRoom`+kapasitas, `StudentExamAllocation` belum teralokasi, `ExamProctorAllocation` celah, `ExamOfficialReport` status | log global, pengaturan tulis, backup |
| Pengawas | `ProctorScope` (jadwal/ruang/sesi), `ExamAttempt` terbatas, `ExamActivityLog` jenis `VIOLATION_LOGGED` pada penugasannya | data induk, bank soal, nilai lintas jadwal, analisis butir |

Contoh implementasi skop pengawas:

```php
$scope = ProctorScope::resolve($user);

$attempts = ExamAttempt::query()
    ->whereIn('exam_schedule_id', $scope->scheduleIds())
    ->whereIn('exam_room_id', $scope->roomIds())
    ->whereIn('exam_session_id', $scope->sessionIds());
```

> Perhatikan: `whereIn` pada tiga kolom sekaligus dapat membuka kombinasi
> silang. Gunakan pola `pairClause` yang sudah ada di `ProctorScope`
> (`constrainAttempts` / `constrainAttemptsAcrossSchedules`).

### 12.5 Fase migrasi

| Fase | Isi | Risiko | Uji | Status |
|---|---|---|---|---|
| F0 | `data-role` + token + garis aksen sidebar | Rendah | `AdminCssVocabularyTest`, `SidebarChromeTest` | ✅ P0 |
| F1 | Chip peran + judul tab per peran | Rendah | `PageChromeConsistencyTest` | ✅ P0 |
| F2 | Dashboard guru (paling berdampak, skop jelas) | Sedang | Test baru `DashboardPeranTest` | ✅ P1 |
| F3 | Dashboard pengawas (pakai `ProctorScope`) | Sedang | `ProctorScopeTest` + test baru | ✅ P1 |
| F4 | Dashboard panitia (kesiapan hari-H) | Sedang–tinggi | test baru | ✅ P2 |
| F5 | Reorganisasi menu + label | Sedang | `StaffMenuAccessTest` (tautan tetap harus terbuka) | ✅ §12.12 |
| F6 | Badge nilai & bank soal | Rendah | test badge | ✅ §12.14 |

Urutan ini sengaja menaruh **perubahan visual murah** lebih dulu, lalu peran
dengan skop paling jelas (guru, pengawas), baru peran dengan logika kesiapan
yang paling kompleks (panitia).

**Pemetaan F ↔ roadmap §15.** F0–F6 (fase teknis) dan P0–P3 (prioritas roadmap)
adalah dua enumerasi yang berbeda; jangan dibaca sebagai skema yang sama:

| Fase teknis | Prioritas roadmap | Status |
|---|---|---|
| F0–F1 (identitas, chip, KPI responsif, aksi cepat ⊆ menu) | P0 | ✅ selesai |
| F2–F3 (skop guru & pengawas + zona kunci) | P1 — dashboard guru/pengawas | ✅ irisan fungsional; komposisi §7.3/§7.5 backlog |
| F4 (panel kesiapan panitia) | P2 — dashboard panitia | ✅ panel; timeline/okupansi §7.4 backlog |
| F5 (reorganisasi menu + label) | P1 — reorganisasi menu | ✅ §12.12 |
| F6 (badge nilai & bank soal) | P2 — badge | ✅ §12.14 |
| — (alert anomali admin §7.2) | P2 — dashboard admin | ⏳ belum ada fase teknis |
| — (uji kegunaan §13) | P3 | ⏳ menunggu baseline (§13.3) |

### 12.6 Guardrail test yang perlu ditambah

Status: butir 1, 2, 3, dan 4 sudah ada sebagai `DashboardPeranTest`,
`RoleVisualIdentityTest`, dan `PengawasZoneTest` (lihat §12.7–§12.10).

1. `DashboardPeranTest` ✓
   - guru tidak menerima angka siswa/ruangan dan hanya melihat jadwal sendiri;
   - pengawas hanya melihat jadwal pada `ProctorScope`-nya;
   - pengawas tanpa penugasan tidak melihat jadwal mana pun;
   - kartu KPI yang modulnya tidak dimiliki peran tidak dirender.
2. `RoleVisualIdentityTest` ✓
   - setiap tautan aksi cepat ada di `StaffMenu::sections($user)`;
   - `data-role` ter-render di `<html>`, chip peran memuat label;
   - angka peserta sekolah tidak muncul untuk pengawas.
3. `DashboardScopeTest` ✓ (digabung ke `DashboardPeranTest`)
   - query guru selalu mengandung `teacher_id`;
   - query pengawas selalu melalui `ProctorScope`.

### 12.7 Status implementasi P0 (sudah diterapkan)

P0 mengubah **lapisan identitas**, bukan arsitektur. Tidak ada layout atau rute
baru; yang ditambahkan hanyalah dua kelas identitas bersama (`.role-chip`,
`.role-page-icon`) di `admin.css`, dan seluruh guardrail lama tetap hijau.

| Item | Berkas | Perubahan |
|---|---|---|
| `data-role` di `<html>` | `resources/views/layouts/cbt_admin.blade.php` | Atribut dirender server dari `StaffRole::of(auth()->user())`; tanpa kedip dan tanpa empat layout |
| Token aksen peran | `resources/css/admin.css` | Blok `html[data-role="…"]` untuk admin/guru/panitia/pengawas + fallback `html` |
| Rel identitas sidebar | `resources/css/admin.css` | `.app-sidebar::before` 4px memakai `--role-accent-rail` (pseudo-element, bukan markup baru) |
| Item aktif sidebar | `resources/css/admin.css` | `html[data-role] .sidebar-nav-link.is-active` memakai `color-mix()` dari `--role-accent` |
| Chip peran navbar | `resources/views/partials/navbar.blade.php` + `.role-chip` | Warna + ikon + **label teks**; di bawah 576px disembunyikan agar navbar tidak mendesak |
| Ikon judul halaman | `resources/views/layouts/cbt_admin.blade.php` + `.role-page-icon` | Memakai `--role-accent-soft` / `--role-accent`, dengan varian gelap `--role-accent-on-dark` |
| Aksi cepat ⊆ menu | `resources/views/cbt/admin/dashboard.blade.php` | Kandidat per peran difilter terhadap `StaffMenu::sections()`; pengawas tidak lagi menerima tautan Bank Soal |
| KPI responsif | `resources/views/cbt/admin/dashboard.blade.php` | `grid-cols-2 sm:grid-cols-3 lg:grid-cols-5` (sebelumnya `grid-cols-5` tetap) |
| Total siswa tidak bocor | `resources/views/cbt/admin/dashboard.blade.php` | Kalimat "siswa terdaftar" hanya untuk admin/panitia |
| Guardrail baru | `tests/Feature/RoleVisualIdentityTest.php` | `data-role`, chip+label, aksi cepat ⊆ menu, dan tidak ada angka peserta sekolah untuk pengawas |

Verifikasi: `npm run build` lalu `php artisan test` untuk `RoleVisualIdentityTest`,
`SidebarChromeTest`, `PageChromeConsistencyTest`, `AdminCssVocabularyTest`,
`YnexThemePortTest`, `StaffMenuAccessTest`, `StaffRbacMatrixTest`,
`ProctorScopeTest`, `DeadSelectorScanTest`, dan `PhantomColumnScanTest` — semua
hijau. Tahap P1 (skop data per peran) diterapkan pada §12.8.

### 12.8 Status implementasi P1 (sudah diterapkan)

P1 memindahkan batas pandang dari Blade ke **kueri controller**. Angka agregat
dihitung setelah kueri dibatasi, sehingga tidak ada data peran lain yang sempat
dikirim ke browser.

| Peran | Bank soal & butir | Jadwal & attempt | Log aktivitas | Kartu KPI |
|---|---|---|---|---|
| Admin | Seluruh sekolah | Seluruh sekolah | Global | 5 kartu (bank, siswa, ruang, jadwal, peserta) |
| Panitia | Seluruh sekolah | Seluruh sekolah | Global | 5 kartu yang sama |
| Guru | `teacher_id` miliknya | Hanya bank miliknya | Hanya ujian miliknya | 4 kartu (bank, butir soal, jadwal, peserta) |
| Pengawas | Tidak dihitung | `ProctorScope` (jadwal+ruang+sesi) | Tidak ada | 3 kartu (ruang tugas, jadwal, peserta) |

| Item | Berkas | Perubahan |
|---|---|---|
| Kueri terskop | `app/Http/Controllers/AdminCbtController.php` | `$bankQuery`, `$scheduleQuery`, `$attemptQuery` dibatasi sebelum `count()`/`get()` |
| Log terskop | `app/Http/Controllers/AdminCbtController.php` | Guru hanya menerima jejak ujian yang bank soalnya miliknya |
| Kartu KPI per peran | `resources/views/cbt/admin/dashboard.blade.php` | Kartu dibangun kondisional; modul yang tidak dimiliki peran tidak dirender sebagai "0" |
| Grid KPI adaptif | `resources/views/cbt/admin/dashboard.blade.php` | 3/4/5 kolom mengikuti jumlah kartu |
| Subjudul per peran | `resources/views/cbt/admin/dashboard.blade.php` | Mengikuti pekerjaan peran; ditulis bentuk blok agar ter-escape |
| Rute Beranda | `routes/web.php` | Meneruskan `request()` ke `dashboard()` agar `Request $request` terisi |
| Guardrail baru | `tests/Feature/DashboardPeranTest.php` | 5 kasus: skop guru, skop pengawas, pengawas tanpa tugas, admin, panitia |

Verifikasi: seluruh guardrail P0 tetap hijau ditambah `DashboardPeranTest` dan
`AdminCbtViewsTest`.

### 12.9 Status implementasi P2 (sudah diterapkan)

Panel **Kesiapan Hari-H** hanya dirender untuk panitia. Panel ini tidak mengubah
tata letak shell: satu kartu penuh selebar konten, diletakkan setelah KPI dan
sebelum tabel jadwal. Isinya enam jadwal terdekat (aktif/draft yang belum
berakhir), masing-masing diperiksa terhadap empat syarat:

| Syarat | Lulus bila | Tampilan gagal |
|---|---|---|
| Butir soal | Bank soal jadwal berisi ≥ 1 butir | Badge merah **Kosong** |
| Ruang & sesi | Ada alokasi pengawas (ruang+sesi) untuk jadwal | Badge merah **Belum** |
| Pengawas | Alokasi memiliki `teacher_id` | Badge merah **Belum** |
| Token | `require_token = false` atau token terisi | Badge merah **Kosong** (atau abu **Tidak wajib**) |

Ringkasan di atas tabel menyebut jumlah jadwal terdekat, berapa yang **siap**,
dan berapa yang **perlu tindakan** — sehingga panitia tahu apakah ada yang harus
dibereskan sebelum hari-H tanpa membuka menu satu per satu.

| Item | Berkas | Perubahan |
|---|---|---|
| Metrik kesiapan | `app/Http/Controllers/AdminCbtController.php` | Hanya dihitung bila peran `panitia`; `withCount` butir soal, alokasi, dan pengawas |
| Panel | `resources/views/cbt/admin/dashboard.blade.php` | Kartu "Kesiapan Hari-H" + tabel syarat + aksi ke Pembagian Pengawas dan Administrasi Ujian |
| Guardrail baru | `tests/Feature/PanitiaReadinessTest.php` | 3 kasus: status per syarat, panel tidak bocor ke peran lain, syarat dicabut menurunkan status |

Verifikasi: `npm run build`; `PanitiaReadinessTest`, `DashboardPeranTest`,
`AdminCbtViewsTest`, `PageChromeConsistencyTest`, `AdminCssVocabularyTest`,
`RoleVisualIdentityTest`, `SidebarChromeTest`, dan `YnexThemePortTest` — semua
hijau.

### 12.10 Status implementasi P3 tahap pertama — zona pengawasan (sudah diterapkan)

Panel **Zona Pengawasan** adalah panel khusus pengawas kedua setelah Kesiapan
Hari-H untuk panitia. Berbeda dari rancangan §7.5, implementasi pertama ini
sengaja minimal: ia **tidak menambah kueri agregat baru**, melainkan memakai
ulang `$scheduleQuery` yang sudah terskop `ProctorScope` dan menghitung angka
per pasangan ruang+sesi lewat `pairsForSchedule()`, `constrainStudents()`, dan
`constrainAttempts()` — metode yang sama dengan halaman monitoring, sehingga
dashboard tidak pernah menampilkan angka yang lebih besar daripada yang bisa
dipantau pengawas.

Isi panel: hingga 6 jadwal penugasan yang belum berakhir, masing-masing dengan
jumlah pasangan ruang/sesi, peserta terdaftar, sedang berjalan, dan belum mulai,
plus tombol "Pantau" ke `cbt.status.index` yang sudah terskop. Strip KPI juga
mendapat kartu "Ruang Tugas" (`$ruangTugas`/`$sesiTugas`/`$jadwalTugas` dari
`ProctorScope`). Empty state-nya bukan "tidak ada data" melainkan arahan
("Hubungi panitia untuk pembagian ruang dan sesi ujian").

| Item | Berkas | Perubahan |
|---|---|---|
| Metrik penugasan | `app/Http/Controllers/AdminCbtController.php` | `ruangTugas`, `sesiTugas`, `jadwalTugas` dihitung dari `ProctorScope::roomIds()/sessionIds()/scheduleIds()` |
| Ringkasan per jadwal | `app/Http/Controllers/AdminCbtController.php` | `pengawasan`, `pengawasanTerdaftar`, `pengawasanBerjalan` via `pairsForSchedule` + `constrainStudents`/`constrainAttempts` |
| Panel | `resources/views/cbt/admin/dashboard.blade.php` | `@if ($peran === 'pengawas')` — tidak dirender untuk peran lain |
| Guardrail baru | `tests/Feature/PengawasZoneTest.php` | 3 kasus: angka hanya dari penugasan (bukan sekolah), panel tidak bocor ke peran lain, empty state tanpa penugasan |

Yang **belum** dari §7.5 dan tetap backlog P3 lanjutan: bar penugasan "satu
baris besar", hitungan live per ruang, dan daftar "peserta perlu perhatian"
dengan aksi darurat (buka kunci, reset login, tambah waktu) — aksi tersebut
sudah tersedia di halaman monitoring, bukan di dashboard.

Verifikasi: `PengawasZoneTest`, `DashboardPeranTest`, `RoleVisualIdentityTest`
— hijau.

### 12.11 Audit lanjutan `/dashboard` — perbaikan diterapkan

Audit UI/UX halaman `/dashboard` pasca-P3 menemukan delapan masalah yang
diperbaiki langsung (detail temuan U1–U15 tidak dicatat terpisah):

| Temuan | Perbaikan | Berkas |
|---|---|---|
| `.fade-in-up` mereferensikan keyframes yang tidak pernah didefinisikan (kelas mati di ~20 view) dan tanpa guard gerak | `@keyframes cbt-fade-in-up` + `@media (prefers-reduced-motion: reduce)` | `resources/css/admin.css` |
| Kolom "Peserta" tabel jadwal tidak terskop untuk pengawas (`withCount('attempts')` lintas ruang) | `attempts_count` dihitung ulang per jadwal via `constrainAttemptsAcrossSchedules` | `AdminCbtController.php` |
| Empty state buta peran: CTA "Buat/Kelola Jadwal" dirender untuk guru & pengawas yang tidak bisa membuat jadwal | Empty state hero & tabel mengikuti peran (teks, CTA, tujuan) | `dashboard.blade.php` |
| Tombol "Pantau" kehilangan `schedule_id` untuk non-admin | Semua peran menerima konteks jadwal; admin tetap ke `cbt.admin.pengawas` | `dashboard.blade.php` |
| Nama aksesibel "Pantau" identik di setiap baris tabel | `aria-label` memuat judul jadwal | `dashboard.blade.php` |
| Angka terskop berlabel generik (P4) | Meta KPI & hero menyebut "bank Anda"/"penugasan Anda"; label "Dimulai Hari Ini" menggantikan "Hari Ini" yang ambigu | `dashboard.blade.php` |
| Teks empty log "pada hari ini" padahal kueri tidak filter tanggal | "Belum ada rekaman aktivitas yang tercatat" | `dashboard.blade.php` |
| Badge audiens pengumuman `variant="success"` (bias semantik status) | `variant="info"` | `dashboard.blade.php` |
| Kartu pengumuman tidak bisa diklik ke detail | Body menjadi tautan ke `cbt.pengumuman.show` | `dashboard.blade.php` |

`PengawasZoneTest` ditambah assertion `data-attempts` (1 attempt dalam
penugasan vs 2 lintas ruang) sebagai guardrail kebocoran kolom Peserta.
Verifikasi: 82 test hijau + `npm run build`.

Backlog audit yang belum dikerjakan: target sentuh <44px (S2), cadangan kartu
untuk tabel <576px (L9), dan triple CTA monitoring (L3) — backlog §7.8.
Pola N+1 zona pengawasan (S4) diselesaikan di §12.13.

### 12.12 F5 — Reorganisasi menu + label (selesai)

Struktur seksi dan label pada §6.2–§6.5 kini diterapkan di `StaffMenu.php`:

| Peran | Struktur baru | Tautan |
|---|---|---|
| Admin | `RINGKASAN` · `DATA & UJIAN` · `PELAKSANAAN` · `SISTEM` | 40 |
| Guru | `TUGAS SAYA` · `BANK & PERANGKAT SOAL` · `PENGAWASAN & JADWAL` | 14 |
| Panitia | `HARI INI` · `PELAKSANAAN` · `PELAPORAN` | 14 |
| Pengawas | `PENGAWASAN SAYA` · `PENDUKUNG` | 9 |

Perubahan substantif:

- **Label**: `HOME`→`RINGKASAN`, `MENU UTAMA`→nama seksi per peran,
  `Beranda`→`Dashboard`, `Panduan Pengawas`→`Panduan Pengawasan`,
  `Profile/Profile Sekolah`→`Profil …` (aturan §6.8).
- **Admin**: item diregrup — `Pengumuman` ke `PELAKSANAAN`, `Log Aktivitas` +
  `Profil Saya` ke `SISTEM`; tidak ada tautan yang berubah.
- **Guru**: grup `CBT / Ujian` dipecah menjadi item datar per §6.3; badge tugas
  (jumlah kartu `revision`) kini tampil juga pada `Dashboard` di samping
  `Kartu Soal` — badge `Pengelolaan Nilai` diimplementasikan pada F6 (§12.14).
- **Panitia**: `Ruang/Sesi` (`cbt.admin.exam.sesi_siswa.index`) ditambahkan —
  rute sudah dalam cakupan `cbt.role:admin,panitia`, jadi `StaffMenuAccessTest`
  memverifikasi langsung.
- **Pengawas**: dua seksi; tautan tidak berubah.

Deviasi dari §6 yang dicatat jujur:

- Jumlah tautan admin aktual **40**, bukan 39 seperti tabel §6.6 — tabel itu
  juga menyebut guru punya 1 grup submenu, padahal target §6.3 datar (0 grup).
  Struktur §6.2–§6.5 yang diikuti; selisih §6.6 adalah salah hitung dokumen.
- Aksi cepat dashboard tidak berubah — `RoleVisualIdentityTest` menjamin
  himpunan ⊆ menu tetap berlaku.

Verifikasi: 76 test hijau (`StaffMenuAccessTest`, `StaffRbacMatrixTest`,
`SidebarChromeTest`, `RoleVisualIdentityTest`, `DashboardPeranTest`,
`PanitiaReadinessTest`, `PengawasZoneTest`, `PageChromeConsistencyTest`).

### 12.13 S4 — Agregasi zona pengawasan (selesai)

`ProctorScope::zoneSummary()` menghitung `terdaftar`/`berjalan`/`belum` untuk
semua jadwal dalam **tiga kueri total**, menggantikan tiga kueri per jadwal
(±18 kueri untuk enam jadwal):

- Pasangan `(jadwal, ruang, sesi)` dibangun sebagai derived table `UNION`
  dari memori — tanpa kueri tambahan untuk memetakannya.
- `terdaftar`/`belum` meng-join `student_exam_allocations` + `students`
  (`whereNull deleted_at` eksplisit, menggantikan global scope SoftDeletes).
- `belum` memakai `LEFT JOIN exam_attempts` pada `(jadwal, siswa)` — mirror
  `whereDoesntHave('attempts')` yang tidak peduli ruang/sisi attempt.
- `berjalan` tetap lewat `constrainAttemptsAcrossSchedules` + `groupBy`,
  karena attempt membawa `exam_schedule_id` sendiri.

Guardrail baru di `PengawasZoneTest`: jumlah kueri dashboard pengawas
dibatasi ≤28 (aktual 26) agar pola N+1 tidak kembali. Catatan §13.5 P5
(≤12 kueri/peran) masih di atas angka ini — butuh optimasi dashboard lain
di luar zona, belum dijadwalkan.

### 12.14 F6 — Badge lintas modul (selesai)

`StaffMenu` kini menghitung tiga badge per halaman, semua hanya untuk beban
yang dapat ditindaklanjuti (aturan §9 butir 5):

| Badge | Peran | Semantik | Penempatan |
|---|---|---|---|
| Kartu soal (lama) | semua staf | `revision` milik guru / `submitted` menunggu review | item Kartu Soal |
| Bank soal kosong (baru) | admin, guru | bank dalam scope `dapatDilihat` tanpa butir | item Bank Soal |
| Nilai belum lengkap (baru) | guru | pasangan mapel×kelas dengan cakupan `akhir` < jumlah siswa | item Pengelolaan Nilai |

Keputusan implementasi:

- **Bank soal** memakai scope `dapatDilihat` yang sama dengan halaman Bank
  Soal, jadi angka badge selalu cocok dengan daftar yang bisa dibuka.
- **Nilai** diagregasi dua kueri (distinct siswa ber-`akhir` per
  mapel×kelas + jumlah siswa per kelas), bukan satu kueri per pasangan.
  Badge `null` bila guru tanpa `Teacher`, tanpa penugasan, atau belum ada
  periode akademik aktif — tidak ada badge palsu.
- `PenugasanGuruService::sumber()` kini di-memoize per guru; sebelumnya
  `kelasDicapai()` memuat ulang bank+kartu untuk setiap mapel, dan badge
  menu ikut memperberat itu di setiap halaman.

Guardrail: dua test baru di `StaffMenuAccessTest` mengunci scope badge
(bank kosong guru ≠ bank admin; badge nilai muncul lalu hilang saat
lengkap). Verifikasi: 129 test hijau.

### 12.15 Komposisi §7 tahap pertama — zona prioritas per peran (sebagian selesai)

Empat zona prioritas dari §7.2–§7.5 mulai diisi, semuanya dari data yang
sudah terskop benar:

| Zona | Peran | Isi | Sumber data |
|---|---|---|---|
| Alert bar anomali | admin | kartu soal `submitted` + bank soal kosong, hanya bila >0 | `Kartusoal`, `QuestionBank` |
| Antrean review | admin | 5 kartu `submitted` terbaru di panel 5/12 di samping jadwal 7/12 | `Kartusoal::with('creator')` |
| Tugas Saya | guru | 4 kartu antrean: revisi kartu, bank kosong, nilai belum lengkap, ujian selesai belum dinilai | query terskop `teacher_id`; angka nilai memakai `StaffMenu::nilaiBadge` yang sama dengan sidebar |
| Kesiapan Hari Ini | panitia | strip 4 metrik: jadwal berlangsung hari ini, ruang & pengawas ditugaskan, siswa belum dialokasikan | `ExamSchedule` overlap hari ini + `ExamProctorAllocation` + `Student::whereDoesntHave` |
| Penugasan Berikutnya | pengawas | satu baris besar: jadwal terdekat dalam penugasan + tautan monitoring | item pertama `$pengawasan` (sudah `zoneSummary`) |

Catatan Deviasi:

- Alert bar admin baru memuat dua sinyal yang bisa dihitung andal; "umur
  backup" dan "sesi bermasalah" butuh sumber data yang belum ada di model.
- Strip panitia memakai metrik yang jujur (bukan target §7.4 persis):
  timeline sesi butuh makna "sesi hari ini" yang belum didefinisikan skema.
- Zona guru memakai kartu tautan ringkas, bukan tabel/donat §7.3 —
  performa kelas menunggu definisi "ketuntasan" yang disepakati.

Backlog §7.8 diperbarui; sisa detail per zona tercatat di sana.
Verifikasi: 34 test hijau (`DashboardPeranTest`, `PengawasZoneTest`,
`PanitiaReadinessTest`, `RoleVisualIdentityTest`, `AdminCbtViewsTest`).

### 12.16 Konsol Ruang & Perlu Perhatian pengawas (§7.5 — sebagian selesai)

Dua zona terakhir §7.5 diisi lewat method baru di `ProctorScope`:

- **`roomSummary($scheduleIds)`** — `zoneSummary` versi per-RUANG: angka
  terdaftar/berjalan/belum yang sama, diagregasi per triple
  (jadwal, ruang, sesi) dengan pola UNION derived table yang sama —
  tetap 3 kueri agregat untuk semua jadwal, tanpa N+1.
- **`attentionAttempts($scheduleIds, $limit)`** — attempt dengan
  `violations_count > 0` atau `status = 'blocked'` dalam scope, diurut
  pelanggaran terbanyak; eager-load student/jadwal/ruang/sesi.

Keduanya hanya berjalan untuk scope terbatas (pengawas); baris konsol
diambil maksimal 10 pasangan pertama dari jadwal zona.

Catatan Deviasi:

- Panel "Perlu Perhatian" bersifat baca-saja — aksi darurat (catatan
  pengawas, blokir) belum ada endpointnya di dashboard.
- Angka per ruang memakai status attempt `in_progress`/`completed`/
  `blocked` yang sama dengan `LiveExamStatsService`; status lain
  (mis. paused) belum dipetakan.

Guardrail: `PengawasZoneTest` kini 5 test (termasuk assertion
Konsol Ruang tidak membocorkan `Lab Zona Dua` dan perhatian tidak
memuat attempt luar penugasan); batas kueri dashboard pengawas
diselaraskan ke ≤36 (aktual 32 — penambahan agregat, bukan N+1).
Verifikasi: 21 test hijau.

### 12.17 Timeline Sesi, Okupansi Ruang & Aksi Cetak panitia (§7.4 — sebagian selesai)

Tiga zona §7.4 diisi untuk panitia, semuanya dari alokasi yang sudah
tersedia — tanpa method scope baru karena panitia unrestricted:

- **Timeline Sesi Hari Ini** — jadwal `active` yang overlap hari ini,
  diurut `start_time`; tiap baris memuat jam, judul, nama sesi, dan
  jumlah ruang dari `exam_proctor_allocations` (satu query eager-load
  `examSession`+`examRoom` untuk semua jadwal).
- **Okupansi Ruang** — per ruang yang dipakai jadwal hari ini:
  `terisi/kapasitas` dengan batang progres berwarna (≥90% merah,
  ≥70% amber) dan `role="progressbar"` + `aria-label`.
- **Aksi Cetak** — lima tautan langsung ke halaman cetak (Kartu
  Peserta, Daftar Absen, Berita Acara, Pakta Integritas, Kartu
  Pengawas), tanpa melewati hub cetak.

Catatan Deviasi:

- "Kursi terisi" menghitung `COUNT(DISTINCT student_id)` per ruang
  dari `student_exam_allocations` — alokasi siswa tidak per-jadwal,
  jadi angka adalah cakupan ruang hari ini, bukan per sesi.
- Timeline menampilkan sesi/ruang dari alokasi pengawas; jadwal tanpa
  alokasi tampil dengan daftar kosong (bukan disembunyikan).
- "Verifikasi laporan" sengaja tidak diisi — belum ada definisi
  laporan yang dianggap lengkap.

Guardrail: `PanitiaReadinessTest` mengunci render timeline/okupansi/
cetak untuk panitia dan ketiadaannya untuk admin/guru/pengawas.
Verifikasi: 8 test hijau.

### 12.18 Umur backup admin & status kartu guru (§7.2/§7.3 — sebagian selesai)

- **Alert admin: umur backup** — `DatabaseBackupService::getBackupsList()`
  (sudah ada, file-based) memberi backup terbaru; alert muncul bila
  belum ada backup sama sekali atau yang terakhir >24 jam, dengan tautan
  ke `cbt.admin.backup.index`.
- **Status Kartu Soal (guru)** — segmented bar 4 status
  (draft/submitted/revision/approved) dari `Kartusoal::created_by =
  user->id` — scope yang sama dengan `KartuSoalController::index` untuk
  guru. Hanya status alur review yang dihitung supaya lebar batang
  selalu 100%; panel tidak render bila total 0.

Perbaikan bug yang ditemukan saat implementasi: kartu "Kartu soal
perlu revisi" di Tugas Saya semula memfilter `created_by = teacher_id`
— padahal `created_by` menyimpan **user id**, sehingga hitungan selalu
salah (hampir selalu 0). Diperbaiki ke `$user->id`.

Catatan Deviasi:

- "Sesi bermasalah" admin belum diisi — `ExamSession` hanya punya
  code/name/jam; belum ada status "bermasalah" yang bisa dihitung.
- Performa kelas guru masih menunggu definisi ketuntasan yang
  disepakati (KKM per jadwal sudah ada, tapi agregasinya lintas
  mapel×kelas belum diputuskan).

Verifikasi: 27 test hijau (`AdminCbtViewsTest`, `DashboardPeranTest`,
`RoleVisualIdentityTest`).

### 12.19 Sinyal sesi bermasalah admin (§7.2 — lengkap)

Alert bar admin kini memuat sinyal operasional ketiga dengan definisi
yang disepakati: jadwal `active` yang `start_time`-nya sudah >15 menit
lalu dan `end_time`-nya belum lewat, tetapi **nol** attempt
`in_progress` (`whereDoesntHave`). Alert menampilkan jumlah sesi —
atau judulnya bila hanya satu — dan menaut ke monitoring
`cbt.status.index`.

Ambang 15 menit dipilih karena lebih panjang dari jeda masuk peserta
tipikal tetapi masih cukup awal untuk intervensi panitia. Jadwal yang
sah-sah saja tanpa peserta (mis. alokasi belum dibagi) akan ikut
memicu — itu memang tujuannya: admin perlu tahu sebelum hari-H.

Dengan ini seluruh zona §7.2 admin terisi; sisa §7 hanya menunggu
definisi produk (performa kelas guru, verifikasi laporan panitia,
aksi darurat pengawas) dan backlog audit non-dashboard.

Verifikasi: 18 test hijau (`AdminCbtViewsTest`, `DashboardPeranTest`).

### 12.20 Backlog audit UI/UX — S2, L9, L3 selesai

Tiga temuan audit `/dashboard` (§12.11) ditutup:

- **S2 target sentuh ≥44px** — aksi baris jadwal kini 44px: tombol
  Pantau `min-h-11`, salin token `h-11 w-11`, edit `size-11!`
  (important karena `.btn-action` global tetap 32px untuk halaman
  lain); chip akses cepat `min-h-11`. Berlaku juga di kartu mobile.
- **L9 tabel → kartu <sm** — tabel Jadwal Ujian Terkini dan Kesiapan
  Hari-H mendapat versi kartu `sm:hidden` dengan informasi setara
  (judul, bank/waktu, token, peserta, status, aksi); tabel asli
  `hidden sm:block`. `data-attempts` tetap diekspos di kartu agar
  guardrail skop tidak berubah.
- **L3 triple CTA monitoring** — chip "Monitoring" generik dihapus
  dari aksi cepat admin/panitia/pengawas; yang tersisa "Live Monitor"
  (header, generik) + "Pantau"/"Buka Monitoring" (kontekstual per
  jadwal/penugasan). Pengawas mendapat chip "Administrasi Ujian"
  pengganti — route `cbt.admin.cetak` memang terbuka untuk keempat
  peran.

Catatan Deviasi:

- `.btn-action` **tidak** dinaikkan global — bump 44px diterapkan
  per-halaman di dashboard dulu; keputusan globalmenunggu audit halaman
  lain yang memakai kelas yang sama.
- Versi kartu mobile menduplikasi badge status (bukan include) —
  disengaja agar tiap baris mandiri; bila logika status berubah, dua
  tempat harus disunting.

Verifikasi: 58 test hijau + `npm run build` (`size-11!` dan `min-h-11`
terkonfirmasi di bundle).

### 12.21 Definisi produk sisa §7 — ketiga peran lengkap

Tiga zona terakhir diisi setelah definisi disepakati:

- **Performa Kelas (guru, §7.3)** — "% lulus" didefinisikan sebagai
  `exam_results.is_passed`, yang sudah dinilai terhadap KKM efektif
  jadwal oleh `ScoringRecalculator` — dashboard tidak menghitung ulang
  ambang. Agregasi `GROUP BY` mapel (subject bank, fallback nama bank)
  × kelas dari `students.classroom_id`, 6 baris teratas, lengkap dengan
  rata-rata `final_score` dan mini progress bar per baris.
- **Verifikasi Laporan (panitia, §7.4)** — "laporan siap" = jadwal yang
  `end_time`-nya sudah lewat dan **semua** attempt `completed`
  (`withCount` attempts + attempts non-completed, 5 jadwal terbaru).
  Badge "Laporan siap" vs "N belum selesai".
- **Aksi darurat (pengawas, §7.5)** — baris Perlu Perhatian kini punya
  tombol **Buka Kunci** (status `blocked`) dan **Paksa Selesai**
  (status `in_progress`), memanggil endpoint `cbt.proctor.unblock` /
  `force_finish` yang sudah ada — scope `ProctorScope` tetap ditegakkan
  server-side. Alasan wajib diisi via `prompt()` karena kedua endpoint
  memvalidasi `reason`; sukses → toast + reload.

Catatan Deviasi:

- Aksi darurat memakai `prompt()` native — fungsional dan jejak audit
  terisi, tetapi UX-nya lebih kasar dari modal alasan yang ideal;
  kandidat perbaikan berikutnya.
- "Ringkasan pekerjaan" guru (4 KPI kecil non-esensial) sengaja tidak
  diisi — Tugas Saya + Status Kartu + Performa Kelas sudah mencakup
  informasi yang sama tanpa pengulangan.

Verifikasi: 26 test hijau (`AdminCbtViewsTest`, `DashboardPeranTest`,
`PanitiaReadinessTest`, `PengawasZoneTest`).

### 12.22 Penataan KPI & lebar jadwal admin (permintaan UX)

- **Kartu KPI admin 5→4** — "Ujian Dimulai Hari Ini" tidak lagi
  dirender untuk admin (hero sudah menampilkan jadwal berikutnya
  secara lebih kaya); peran lain tetap memilikinya. Grid KPI admin
  kini `lg:grid-cols-4`.
- **Jadwal Ujian Terkini full-width** — lebar 7/12 dihapus untuk semua
  peran; tabel 6 kolom butuh lebar penuh. Antrean Review Kartu Soal
  admin ikut `col-span-12` di baris berikutnya (5/12 akan menggantung
  dengan 7 kolom kosong).

Verifikasi: 18 test hijau (`AdminCbtViewsTest`, `DashboardPeranTest`).

---

## 13. Kriteria Keberhasilan

Kriteria dibagi lima dimensi. Target ditulis sebagai angka agar dapat
diverifikasi.

### 13.1 Fungsional (wajib lulus)

| # | Kriteria | Target | Cara ukur |
|---|---|---|---|
| F1 | Tidak ada tautan menu per peran yang menghasilkan 403 | 0 | `StaffMenuAccessTest` (sudah ada) |
| F2 | Matriks modul × peran tidak berubah tanpa sengaja | 100% | `StaffRbacMatrixTest` (sudah ada) |
| F3 | Dashboard guru hanya memuat data milik guru | 0 kebocoran | `DashboardPeranTest` |
| F4 | Dashboard pengawas hanya memuat penugasan | 0 kebocoran | `ProctorScopeTest` + `DashboardPeranTest` |
| F5 | Aksi cepat ⊆ menu | 100% | `RoleVisualIdentityTest` |
| F6 | Aksi tidak berhak tidak dirender | 0 tombol 403 | audit view |

### 13.2 Pembedaan visual

| # | Kriteria | Target | Cara ukur |
|---|---|---|---|
| V1 | Pengguna dapat menebak peran dashboard dalam < 3 detik | ≥ 90% benar | uji 5 detik, 12 responden (3/peran) |
| V2 | Dashboard dapat dibedakan dalam mode grayscale | ≥ 80% benar | uji screenshot abu-abu |
| V3 | Perbedaan warna aksen terukur | ΔE ≥ 20 antar peran | konversi Lab |
| V4 | Kontras aksen | ≥ 4.5:1 | tabel §5.3 |
| V5 | Chip peran selalu terlihat di viewport ≥ 992px | 100% | uji visual |

### 13.3 Kegunaan (UX)

> **Baseline wajib dicatat sebelum F5 dikerjakan.** U4, U5, dan U6 tidak punya
> arti tanpa angka "sebelum": waktu penyelesaian tugas utama per peran, skor
> SUS awal, dan jumlah 403/klik-salah per sesi Observasi. Tanpa baseline,
> target di bawah hanya bisa diukur secara nominal, bukan perbaikan.

| # | Kriteria | Target | Cara ukur |
|---|---|---|---|
| U1 | Guru mencapai "kartu soal perlu revisi" | ≤ 2 klik | uji tugas |
| U2 | Pengawas mengetahui ruang/sesi tugas | ≤ 1 layar, ≤ 5 detik | uji tugas |
| U3 | Panitia menemukan ruang tanpa pengawas | ≤ 2 klik | uji tugas |
| U4 | Waktu menyelesaikan tugas utama | turun ≥ 30% dari baseline | uji before/after |
| U5 | Tingkat galat (klik salah/403) | ≤ 2% | log + observasi |
| U6 | Skor SUS | ≥ 80 | kuesioner 10 item |
| U7 | Pengguna dapat menyebutkan 3 aksi utama perannya | ≥ 90% | wawancara singkat |

### 13.4 Aksesibilitas

| # | Kriteria | Target |
|---|---|---|
| A1 | Pelanggaran axe (serius/kritis) | 0 |
| A2 | Semua alur dapat diselesaikan dengan keyboard | 100% |
| A3 | Reflow pada 320px tanpa scroll horizontal | 100% |
| A4 | Zoom 200% tanpa konten terpotong | 100% |
| A5 | Target sentuh ≥ 44px pada aksi lapangan (standar internal; AA 2.5.8 mewajibkan ≥ 24px) | 100% |
| A6 | `prefers-reduced-motion` dihormati | 100% |

### 13.5 Performa

| # | Kriteria | Target |
|---|---|---|
| P1 | LCP dashboard (3G cepat) | ≤ 2.5 s |
| P2 | CLS | ≤ 0.1 |
| P3 | INP | ≤ 200 ms |
| P4 | Berat CSS tambahan | ≤ 3 KB gzip |
| P5 | Jumlah kueri dashboard | ≤ 12 per peran |

### 13.6 Guardrail regresi

Suite berikut **wajib hijau** sebelum dan sesudah setiap fase:

```
php artisan test --filter=StaffMenuAccessTest
php artisan test --filter=StaffRbacMatrixTest
php artisan test --filter=ProctorScopeTest
php artisan test --filter=PageChromeConsistencyTest
php artisan test --filter=SidebarChromeTest
php artisan test --filter=AdminCssVocabularyTest
php artisan test --filter=DeadSelectorScanTest
php artisan test --filter=PhantomColumnScanTest
```

---

## 14. Risiko & Mitigasi

| Risiko | Kemungkinan | Dampak | Mitigasi |
|---|---|---|---|
| Empat dashboard menyimpang gayanya | Tinggi | Tinggi | Wajib memakai `_zona.blade.php` + komponen `x-admin::*`; review visual per PR |
| Aksen peran bertabrakan dengan status | Sedang | Tinggi | Aturan P6 + uji grayscale; aksen tidak dipakai di badge status |
| Test kosakata CSS gagal karena kelas baru | Sedang | Sedang | Gunakan atribut/token, bukan kelas; jalankan `AdminCssVocabularyTest` per fase |
| Judul ganda di dashboard | Sedang | Sedang | Patuhi satu page-header; `PageChromeConsistencyTest` menangkap |
| Kueri guru/pengawas bocor | Sedang | Tinggi | Skop di controller/service, bukan di Blade; test kebocoran |
| Menu reorganisasi memutus tautan | Sedang | Tinggi | `StaffMenuAccessTest` dijalankan sebelum merge |
| Beban kognitif pengawas bertambah | Rendah | Tinggi | Maksimal 2 seksi, 9 tautan; heuristik "satu jadwal" |
| Warna aksen sulit dibedakan buta warna | Sedang | Sedang | Label + ikon wajib; uji grayscale |
| Mobile tetap padat | Sedang | Sedang | KPI 2 kolom, tabel → kartu; uji 320px |

---

## 15. Roadmap Prioritas

| Prioritas | Pekerjaan | Dampak | Usaha |
|---|---|---|---|
| **P0** | `data-role` + token + garis aksen + chip peran | Identitas peran segera terasa | S |
| **P0** | Perbaiki grid KPI responsif | Dashboard terpakai di ponsel | XS |
| **P0** | Samakan aksi cepat dengan menu | Hilangkan jalan pintas 403 | XS |
| **P1** | Dashboard guru (Tugas Saya) | Produktivitas guru | M |
| **P1** | Dashboard pengawas (Konsol Ruang) | Keselamatan pelaksanaan | M |
| **P1** | Reorganisasi menu + label | Orientasi per peran | S |
| **P2** | Dashboard panitia (Kesiapan Hari-H) | Kualitas hari-H | L |
| **P2** | Dashboard admin (Alert anomali) | Deteksi dini | M |
| **P2** | Badge nilai & bank soal | Sinyal beban kerja | S |
| **P3** | Uji kegunaan & SUS | Validasi kriteria §13 | M |

Estimasi usaha: XS < 0,5 hari; S = 0,5–1 hari; M = 2–3 hari; L = 4–5 hari.

---

## Lampiran A — Matriks Rute → Peran (kondisi saat ini)

Diambil dari `routes/cbt.php`.

| Grup rute | Admin | Guru | Panitia | Pengawas |
|---|---|---|---|---|
| `/dashboard` | ✓ | ✓ | ✓ | ✓ |
| `/cbt/admin/bank-soal` | ✓ | ✓ | ✓ | ✓ |
| `/cbt/admin/jadwal` (baca) | ✓ | ✓ | ✓ | ✓ |
| `/cbt/admin/jadwal/tambah` dan `/ubah` | ✓ | — | ✓ | — |
| `/cbt/admin/pengawas` (alias monitoring) | ✓ | ✓ | ✓ | ✓ |
| `/cbt/admin/nilai`, `/cetak` | ✓ | ✓ | ✓ | ✓ |
| `/cbt/admin/master/*` | ✓ | — | ✓ | — |
| `/cbt/admin/exam/*` | ✓ | — | ✓ | — |
| `/cbt/admin/setting` (baca) | ✓ | — | ✓ | — |
| `/cbt/admin/setting` (tulis) | ✓ | — | — | — |
| `/cbt/admin/backup/*` | ✓ | — | — | — |
| `/cbt/admin/dapodik/*` | ✓ | — | ✓ | — |
| `/cbt/admin/users/*` | ✓ | — | ✓ | — |
| `/cbt/admin/logs` (baca) | ✓ | ✓ | ✓ | — |
| `/cbt/admin/logs` (hapus) | ✓ | — | ✓ | — |
| `/cbt/admin/cleanup/*` | ✓ | — | — | — |
| `/cbt/status/*` | ✓ | ✓ | ✓ | ✓ |
| `/cbt/proctor/*` | ✓ | ✓ | ✓ | ✓ |
| `/cbt/laporan/*` | ✓ | ✓ | ✓ | ✓ |
| `/cbt/documents/*` | ✓ | ✓ | ✓ | ✓ |
| `/cbt/question-banks/*` | ✓ | ✓ | ✓ | — |
| `/cbt/kartu-soal/*` | ✓ | ✓ | ✓ | — |
| `/cbt/praktik/*` | ✓ | ✓ | ✓ | — |
| `/cbt/learning-objectives/*` | ✓ | ✓ | ✓ | — |
| `/cbt/guru/nilai/*` | ✓ | ✓ | ✓ | — |
| `/cbt/quality/*` (ringkasan) | ✓ | ✓ | ✓ | — |
| `/cbt/quality/item-analysis` | ✓ | — | ✓ | — |
| `/cbt/activation/*` | ✓ | ✓ | ✓ | — |
| `/cbt/profil/*` | ✓ | ✓ | ✓ | ✓ |
| `/cbt/panduan/pengawas` | ✓ | ✓ | ✓ | ✓ |
| `/cbt/pengumuman/*` | ✓ | ✓ | ✓ | ✓ |
| `/cbt/siswa/*` (delivery) | — | — | — | — |

> Perhatikan: pengawas **memperoleh** rute `/cbt/status`, `/cbt/proctor`,
> `/cbt/laporan`, dan `/cbt/documents` di server, tetapi menunya hanya
> menautkan sebagian. Ini sengaja — pintu masuk harus melalui menu, dan
> dashboard tidak boleh memperkenalkan pintu lain.

---

## Lampiran B — Glosarium

| Istilah | Arti dalam dokumen ini |
|---|---|
| **Shell** | Kerangka UI: layout + navbar + sidebar + area konten |
| **Aksen peran** | Warna identitas satu peran; bukan warna status |
| **Permukaan identitas** | Area yang boleh diwarnai aksen (rail sidebar, item aktif, chip, ikon) |
| **Dialek** | Variasi isi/susunan di atas sistem yang sama |
| **Zona** | Lapisan prioritas pada dashboard (Z1–Z4) |
| **Kapabilitas** | Izin peran atas sebuah aksi (C/U/D/r) |
| **Skop** | Batas data yang boleh dilihat (mis. ruang/sesi pengawas) |
| **State-blocked** | Aksi yang diizinkan peran tetapi terhalang status data |
| **Empty state** | Tampilan saat data kosong, wajib menjelaskan sebab + CTA |
