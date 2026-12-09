# Analisis UI/UX — TP → ATP → Sebaran Materi → Modul Ajar

Tanggal audit: 9 Desember 2026
Ruang lingkup: `guru/tujuan`, `guru/sebaran`, `guru/modul_ajar`, komponen layout admin, dan ekspor dokumen Sebaran.
Metode: audit statis Blade/controller/komponen + penelusuran alur peran guru, admin, dan panitia. Bukan usability test dengan pengguna.

---

## 1. Ringkasan eksekutif

Perubahan terakhir sudah menaikkan kualitas UI/UX secara nyata: relasi TP–Sebaran terlihat, TP stale bisa dideteksi, JP ATP bisa direkonsiliasi, status dokumen punya alur, dan versi lama tidak hilang. Namun audit menemukan **empat risiko kepercayaan** yang perlu ditutup sebelum fitur ini dipakai luas:

1. Dokumen yang sudah **disetujui masih bisa dihapus** dari daftar tanpa konfirmasi.
2. Guru masih bisa **memulihkan versi** dokumen yang sudah disetujui, sehingga approval bisa dibatalkan diam-diam.
3. **Ekspor PDF/Word tidak memuat kolom TP**, padahal TP adalah inti fitur baru; Word juga tidak memuat blok tanda tangan.
4. TP yang **sudah dipakai di Sebaran tidak terlihat** sebagai "terpakai" di daftar TP, sehingga tombol hapus/nonaktif terlihat aktif lalu baru gagal di server.

Prioritas berikutnya adalah mengurangi beban kognitif: antrean status, alasan penolakan, preflight jumlah TP sebelum generate, validasi form inline, dan penyeragaman dialog/notifikasi.

### Status implementasi P0 (9 Desember 2026)

- [x] Hapus dokumen: konfirmasi `cbtConfirm`, tombol disembunyikan untuk guru pada status selain `draft`/`ditolak`, dan guard server di `destroy()`.
- [x] Restore versi: guard server + tombol terkunci untuk guru pada dokumen `disetujui`.
- [x] Ekspor PDF/Word: kolom TP, ringkasan cakupan TP, dan blok tanda tangan yang setara.
- [x] Daftar TP: `sebaran_links_count` + badge “Dipakai di Sebaran · n unit”.
- [x] Regenerate pada dokumen disetujui: tombol diganti status terkunci untuk guru.
- [x] Dialog `confirm()` pada regenerate/restore diganti `cbtConfirm`.
- Pengujian: `php artisan test` → **1454 passed (9164 assertions)**.

### Status implementasi P1 (9 Desember 2026)

- [x] **Tab + filter status** di daftar Sebaran (`?status=draft|diajukan|disetujui|ditolak`) dengan angka per status, serta banner “Antrean persetujuan” untuk admin/panitia.
- [x] **Alasan penolakan wajib** saat status diubah ke `ditolak`; disimpan di `meta.status_meta` + `meta.catatan_revisi`, ditampilkan sebagai banner di detail dan ringkasan di daftar.
- [x] **Preflight TP** lewat `GET /cbt/sebaran/preflight`; modal menampilkan jumlah TP + JP ATP sebelum generate dan memperingatkan bila TP kosong.
- [x] **Validasi inline** per field pada modal pembuatan, termasuk pemetaan error 422 dari server.
- [x] **Hierarki aksi detail**: tautan kembali dipindah ke atas, ekspor Word/PDF digabung dalam dropdown “Unduh”.
- [x] **Tabel lebih nyaman di ponsel**: lebar minimum tabel daftar/detail ditetapkan agar kolom tidak gepeng dan scroll horizontal tetap tersedia.
- Pengujian: `SebaranRelasiTpTest` bertambah 3 skenario (filter status, alasan penolakan, preflight).

### Status implementasi P2 (9 Desember 2026)

- [x] **Label & tone status satu sumber**: `SebaranMateri::labelStatus()`, `toneStatus()`, `iconStatus()`; “Draft” kini konsisten menjadi “Draf” di daftar, detail, dan ekspor.
- [x] **Riwayat versi ramah**: `SebaranMateriVersi::alasanLabel()` (“Disusun ulang”, “Sebelum dipulihkan”), ringkasan jumlah unit/TP/JP, dan modal ber-`role="dialog"`.
- [x] **Cakupan TP informatif**: badge menjelaskan “TP resmi”, peringatan eksplisit bila 0 TP, dan daftar TP yang belum tercakup bisa dibuka.
- [x] **Unifikasi dialog/notifikasi**: `confirm()`/`alert()` di Modul Ajar dan Master diganti `cbtConfirm`/`cbtAlert`/`cbtToast`; `tpToast` Tujuan kini mendelegasikan ke toast global.
- [x] **Aksesibilitas dasar**: modal Sebaran/Modul/Riwayat punya `role`, `aria-modal`, label, dan Escape; tombol ikon diberi `aria-label`; teks TP yang bisa dibentangkan menjadi `<button>`.
- [x] **Integrasi Modul ↔ Sebaran**: daftar Modul menampilkan badge “Dari Sebaran SEB-…” dengan tautan balik, dan tombol “Buat Modul Ajar Baru” kini mengarah ke generator (modal form kedua dihapus); Bank TP generator punya pencarian kode/isi.
- [x] **Konsistensi semester TP**: filter TP memakai `COALESCE(NULLIF(atp_semester_id,0), academic_semester_id)` seperti scope Sebaran.
- [x] **Focus trap dialog**: direktif Alpine `x-focus-trap` (tanpa dependensi baru) menjepit Tab/Shift+Tab di dalam dialog yang terbuka dan mengembalikan fokus ke pemicu saat ditutup; dipakai modal bersama, dialog global, dan modal Sebaran.
- [x] **Mode gelap**: utilitas literal yang paling sering dipakai (`text-slate-800/700/600`, `border-slate-200/100`, `divide-slate-*`, `bg-slate-50/100`, varian opacity `bg-slate-50/*` dan `bg-white/*`) dipetakan ke token gelap di `admin.css`; badge berwarna tetap memakai warnanya sendiri.
- Catatan: audit kontras visual menyeluruh untuk setiap halaman masih layak dilakukan manual; pemetaan di atas menutup penyebab struktural (teks gelap di atas permukaan gelap), bukan setiap kombinasi warna.

### Cek lanjutan relasi & logika bisnis (9 Desember 2026)

- [x] **Tautan unit tidak jatuh ke NULL bila kode masih sah**: `sinkronkanTp()` memakai kode snapshot sebagai jembatan saat id TP sudah tidak berlaku, sehingga TP yang sah tetap tertaut dan tidak salah dihitung stale.
- [x] **Cakupan dokumen lama**: dokumen tanpa tabel tautan kini menghitung TP dari `daftar_tp` (kode), bukan hanya `tp_ids`; ringkasan ekspor PDF/Word memakai fallback yang sama agar tidak menulis “0 TP tercatat”.
- [x] **Metadata status tidak menular**: salinan dokumen membuang `status_meta`/`catatan_revisi` asal, dan pemulihan versi tidak menghidupkan kembali metadata persetujuan/penolakan dari snapshot lama.
- [x] **Batas Modul Ajar ↔ Sebaran**: `sebaran_id` harus milik guru pengampu yang sama dan satu mapel; TP yang dipakai wajib berstatus approved + aktif. Prefill generator memakai scope TP yang sama dengan halaman Sebaran, karena kode TP tidak unik lintas semester/tahun.
- [x] **Satu ekspresi semester efektif**: `TujuanPembelajaran::scopeSemesterEfektif()` dipakai filter daftar, penomoran kode, cek duplikat, salin, dan batch; fase kini tetap dihormati ketika tingkat dikirim.
- [x] **Periode tidak boleh 0**: pembuatan Sebaran ditolak dengan pesan validasi bila semester yang dipilih belum terdaftar, alih-alih menyimpan periode 0 lalu membaca semester aktif yang berbeda saat periode berganti.
- [x] **Jejak Modul Ajar dijaga**: Sebaran yang masih menjadi sumber Modul Ajar tidak bisa dihapus; daftar menampilkan jumlah modul dan mengunci tombol hapus.
- [x] **TP prasyarat prompt**: `tpPrasyarat()` mengambil semester/tahun dari TP utama bila kolom modul masih 0, lalu memakai semester efektif.
- Pengujian: `SebaranRelasiTpTest`, `SebaranStoreTest`, `ModulAjarFeatureTest`, dan `GuruTujuanTest` bertambah 7 skenario.

---

## 2. Yang sudah baik

- **Traceability TP**: badge cakupan TP, penanda TP stale agregat dan per unit, serta tautan unit → generator Modul Ajar sudah terlihat di detail Sebaran (`guru/sebaran/detail.blade.php:60-78, 209-218, 255-278`).
- **Rekonsiliasi JP**: badge “JP belum selaras ATP” dan “unit tanpa JP” memberi sinyal sebelum dokumen dicetak.
- **Workflow status**: tombol Ajukan/Setujui/Tolak/Kembalikan sudah mengikuti peran dan status.
- **Riwayat versi**: regenerate dan restore menyimpan snapshot; tidak ada kehilangan data diam-diam.
- **Pemilihan guru eksplisit** untuk admin/panitia dan validasi mapel yang diampu untuk guru.
- **Empty state** di daftar TP sudah menjelaskan langkah berikutnya, bukan sekadar “tidak ada data”.
- **Konsistensi visual dasar**: palet slate/indigo/emerald, badge status, dan kartu rounded sudah selaras dengan halaman admin lain.

---

## 3. Temuan dan rekomendasi

### P0 — Risiko kepercayaan data dan alur persetujuan

#### P0-1. Hapus dokumen tanpa konfirmasi, termasuk dokumen disetujui

**Bukti**
- Tombol hapus selalu tampil untuk semua status: `resources/views/guru/sebaran/index.blade.php:95-98`.
- Handler langsung memanggil `DELETE` tanpa dialog: `resources/views/guru/sebaran/index.blade.php:223-232`.
- Server tidak membatasi status: `app/Http/Controllers/Guru/SebaranMateriController.php:399-405`.

**Dampak**
- Salah klik = dokumen hilang permanen, termasuk dokumen yang sudah disetujui.
- Berbeda dengan halaman Modul Ajar yang setidaknya memakai `confirm()` (`guru/modul_ajar/index.blade.php:297-309`).

**Rekomendasi**
- Tampilkan hapus hanya untuk `draft`/`ditolak`; untuk admin tetap boleh, tetapi lewat menu aksi + konfirmasi.
- Gunakan `window.cbtConfirm` yang sudah tersedia (`resources/views/partials/_notifications.blade.php:176`) dengan judul, nama dokumen, dan status.
- Tambahkan guard server: tolak hapus `disetujui` kecuali admin dengan konfirmasi eksplisit (mis. parameter `force`).
- Tampilkan error di UI bila server menolak; saat ini kegagalan diabaikan (`index.blade.php:228-231`).

#### P0-2. Restore versi pada dokumen yang sudah disetujui

**Bukti**
- Tombol Pulihkan selalu aktif di modal riwayat: `resources/views/guru/sebaran/detail.blade.php:330-334`.
- Endpoint `pulihkanVersi` tidak memeriksa status maupun peran: `app/Http/Controllers/Guru/SebaranMateriController.php:429-457`.
- Berbeda dengan `regenerate` yang sudah memblokir guru pada dokumen disetujui (`:260-262`).

**Dampak**
- Guru dapat mengembalikan dokumen yang sudah disetujui menjadi `draft` tanpa jejak persetujuan yang terlihat di UI.
- Integritas approval dan audit menjadi lemah.

**Rekomendasi**
- Samakan guard `pulihkanVersi` dengan `regenerate`: guru tidak boleh pada status `disetujui`; admin/panitia boleh dengan konfirmasi.
- Sembunyikan/disable tombol Pulihkan untuk guru pada dokumen disetujui, beri tooltip alasan.
- Catat alasan restore + user + status asal di `sebaran_materi_versi` atau meta agar bisa diaudit.

#### P0-3. Ekspor kehilangan TP dan tidak konsisten antara PDF dan Word

**Bukti**
- PDF hanya menampilkan unit, kesulitan, JP, pertemuan — tanpa kolom TP: `resources/views/guru/sebaran/export_pdf.blade.php:55-69`.
- Word juga tanpa kolom TP: `app/Http/Controllers/Guru/SebaranMateriController.php:522-535`.
- PDF punya blok tanda tangan (`export_pdf.blade.php:71-78`), Word berhenti setelah tabel tanpa blok tanda tangan (`SebaranMateriController.php:536-541`).

**Dampak**
- Dokumen resmi yang diunduh tidak memuat informasi yang justru menjadi nilai utama Sebaran.
- Guru bisa mengira TP sudah tercantum karena di layar terlihat, lalu mencetak dokumen yang berbeda.
- Dua format ekspor menghasilkan dokumen yang tidak setara.

**Rekomendasi**
- Tambahkan kolom “TP” (kode + rumusan, dipisah baris) pada PDF dan Word.
- Tambahkan ringkasan cakupan TP dan status JP di header dokumen.
- Samakan struktur: RPE → Sebaran unit + TP → rekap JP/cakupan → tanda tangan, di kedua format.
- Pertimbangkan satu template/export service bersama agar PDF dan Word tidak divergen.

#### P0-4. TP yang dipakai Sebaran tidak terlihat “terpakai” di daftar TP

**Bukti**
- Model sudah menghitung `sebaranLinks()` sebagai pemakaian: `app/Models/Kurikulum/TujuanPembelajaran.php:171-179`.
- Query daftar hanya menghitung kartu soal dan bank soal: `app/Services/TujuanGuruService.php:43`.
- UI hanya memakai dua hitungan itu: `resources/views/guru/tujuan/partials/tabel-tp.blade.php:69`.
- Akibatnya tombol hapus/nonaktif terlihat normal, lalu server menolak lewat `HapusTujuanAction`/`StatusTujuanAction`.

**Dampak**
- Pengguna mengira TP bebas dihapus, klik, lalu mendapat penolakan yang tidak terduga.
- Guru tidak tahu TP mana yang sudah masuk dokumen Sebaran dan unit mana.

**Rekomendasi**
- Tambahkan `withCount(['sebaranLinks as sebaran_links_count'])` dan tampilkan badge “Dipakai di Sebaran (n)”.
- Badge bisa diklik menuju dokumen/unit terkait (filter `sebaran_id`), atau minimal tooltip daftar kode dokumen.
- Samakan aturan visual “terkunci” dengan kartu soal/bank soal: ikon link, warna netral, tooltip alasan.

---

### P1 — Alur kerja inti

#### P1-1. Tidak ada antrean/filter status di daftar Sebaran

**Bukti**
- Daftar hanya punya pencarian teks: `resources/views/guru/sebaran/index.blade.php:15-21`.
- Status hanya badge, bukan filter: `:52-61`.
- Admin/panitia tidak punya tampilan “menunggu persetujuan”.

**Dampak**
- Admin harus membuka dokumen satu per satu untuk menemukan yang `diajukan`.
- Guru sulit menemukan dokumen `ditolak` yang perlu diperbaiki.

**Rekomendasi**
- Tambahkan tab/chip status dengan jumlah: Semua, Draft, Diajukan, Disetujui, Ditolak.
- Untuk admin/panitia, default ke “Diajukan”; untuk guru, default ke “Semua” atau “Perlu tindakan”.
- Tambahkan filter semester/tahun ajaran dan (untuk admin) guru.
- Sertakan `withQueryString()` pada pagination (sudah ada di controller, pastikan filter baru ikut).

#### P1-2. Tidak ada alasan penolakan yang terlihat

**Bukti**
- Validasi update hanya `nama_dokumen` dan `status`: `app/Http/Controllers/Guru/SebaranMateriController.php:341-344`.
- Detail tidak menampilkan catatan review; badge hanya “Ditolak”.

**Dampak**
- Guru tahu dokumen ditolak, tetapi tidak tahu apa yang harus diperbaiki.
- Komunikasi berpindah ke luar aplikasi.

**Rekomendasi**
- Tambahkan `catatan_review` (nullable) saat admin menolak, wajib untuk status `ditolak`.
- Tampilkan banner di detail: siapa menolak, kapan, alasan, dan tombol “Perbaiki & Ajukan Ulang”.
- Simpan riwayat transisi status di tabel/meta agar bisa ditelusuri.

#### P1-3. Tidak ada preflight jumlah TP sebelum generate

**Bukti**
- Form membuat Sebaran tidak menampilkan berapa TP yang akan dipakai: `resources/views/guru/sebaran/index.blade.php:130-180`.
- Server mengambil TP setelah submit: `app/Http/Controllers/Guru/SebaranMateriController.php:114-130`.
- Generator tetap bisa menghasilkan unit tanpa TP; UI baru memberi sinyal setelah dokumen jadi (`detail.blade.php:60-78`).

**Dampak**
- Pengguna menunggu proses AI, lalu mendapatkan dokumen tanpa TP atau dengan cakupan rendah.
- Kombinasi mapel/kelas/semester yang salah baru diketahui di akhir.

**Rekomendasi**
- Setelah mapel + fase + tingkat + semester dipilih, panggil endpoint ringan `tp-scope-preview` dan tampilkan: “12 TP disetujui tersedia · 8 punya JP ATP”.
- Jika 0 TP: nonaktifkan tombol generate atau tampilkan peringatan dengan tautan ke menu TP/ATP.
- Jika ada TP tanpa JP: tampilkan catatan bahwa bobot JP akan memakai fallback.
- Simpan pilihan “hanya pakai TP tertentu” (opsional) untuk dokumen yang sengaja fokus.

#### P1-4. Validasi modal belum inline

**Bukti**
- Submit form memakai `fetch` dan hanya melempar toast dari `d.message`: `resources/views/guru/sebaran/index.blade.php:206-221`.
- Error 422 Laravel bisa berisi `errors` per field, tetapi tidak dipetakan ke input.
- Modal juga tidak punya status loading per field atau indikator field wajib yang konsisten.

**Dampak**
- Pengguna hanya melihat “The given data was invalid” atau pesan umum, tanpa tahu field mana yang salah.
- Form panjang harus dicari manual.

**Rekomendasi**
- Petakan `d.errors` ke `formErrors` Alpine dan tampilkan teks merah di bawah field.
- Fokuskan field pertama yang error.
- Tandai field wajib dengan `*` dan `aria-required`; bedakan error validasi vs error server.
- Nonaktifkan tombol submit selama request dan tampilkan progres yang jelas.

#### P1-5. Hierarki aksi detail terlalu ramai

**Bukti**
- Detail menampilkan hingga 9 aksi sejajar: setujui/tolak/ajukan/kembalikan, susun ulang, riwayat, Word, PDF, duplikat, kembali (`resources/views/guru/sebaran/detail.blade.php:81-130`).
- Layout sudah punya tombol “Kembali” global (`layouts/cbt_admin.blade.php:265-268`), sementara detail menambah “Kembali” sendiri (`detail.blade.php:126-129`).

**Dampak**
- Aksi destruktif/sekunder punya bobot visual hampir sama dengan aksi utama.
- Di layar sempit tombol melipat menjadi beberapa baris dan sulit dipindai.

**Rekomendasi**
- Satu aksi primer sesuai status (Ajukan / Setujui / Perbaiki).
- Kelompokkan aksi sekunder dalam dropdown “Aksi lainnya”: Susun Ulang, Duplikat, Riwayat.
- Ekspor menjadi split button “Unduh ▾” (Word/PDF).
- Hapus tombol “Kembali” lokal atau set `@section('hide-global-back')`.
- Beri konfirmasi berbeda untuk aksi yang mengubah status/isi.

#### P1-6. Tabel belum responsif dan target sentuh kecil

**Bukti**
- Daftar Sebaran dan Modul Ajar berupa tabel lebar dengan `overflow-x-auto` (`guru/sebaran/index.blade.php:30-31`, `guru/modul_ajar/index.blade.php:44-45`).
- Tombol aksi `h-8 w-8` (32 px): `guru/sebaran/index.blade.php:83-98`.
- Tooltip hanya `title`, sebagian tanpa `aria-label`.

**Dampak**
- Di ponsel, pengguna harus scroll horizontal dan sulit menekan ikon.
- Pengguna pembaca layar tidak mendapat nama aksi yang jelas.

**Rekomendasi**
- Di bawah `md`, ubah baris tabel menjadi kartu ringkas (judul, status, mapel/kelas, menu aksi).
- Naikkan target sentuh minimal 36–40 px atau gunakan menu “⋯”.
- Tambahkan `aria-label` pada semua tombol ikon dan pastikan fokus terlihat.
- Pertahankan sticky header untuk tabel TP; untuk Sebaran/Modul tambahkan `min-w` yang wajar.

---

### P2 — Polish dan konsistensi

#### P2-1. Istilah status belum seragam
- Sebaran memakai `ucfirst($status)` sehingga muncul “Draft” (`guru/sebaran/index.blade.php:60`), sedangkan TP memakai “Draf” (`guru/tujuan/partials/tabel-tp.blade.php:119`).
- Rekomendasi: satu peta label + tone warna (`statusMeta()`), mis. `draft => ['Draf','amber']`, `diajukan => ['Diajukan','sky']`, `disetujui => ['Disetujui','emerald']`, `ditolak => ['Ditolak','rose']`. Pakai di daftar, detail, dan ekspor.

#### P2-2. Cakupan TP bisa menyesatkan
- `tpTotal` adalah seluruh TP sah dalam scope, bukan TP yang relevan dengan dokumen (`SebaranMateriController.php:226`; `detail.blade.php:209-214`).
- Jika guru punya 30 TP dan dokumen sengaja memuat 10, badge “33%” terlihat seperti kegagalan.
- Rekomendasi:
  - Bedakan “TP resmi semester ini” vs “TP yang direncanakan dokumen”.
  - Tampilkan daftar TP yang belum tercakup, bisa dibuka.
  - Jika dokumen tidak memuat TP sama sekali, tampilkan peringatan eksplisit di header, bukan hanya menyembunyikan badge.

#### P2-3. Riwayat versi belum ramah pengguna
- `alasan` masih nilai mentah seperti `sebelum_regenerate` (`SebaranMateriController.php:416-424`; `detail.blade.php:326-327`).
- Belum ada pratinjau perbedaan sebelum restore.
- Rekomendasi: label manusiawi (“Disusun ulang”, “Dipulihkan”), ringkasan perubahan (jumlah unit/JP/TP), dan dialog konfirmasi yang menjelaskan bahwa kondisi saat ini akan disimpan sebagai versi baru.

#### P2-4. Dua sistem notifikasi dan dialog tidak konsisten
- Global: `window.cbtToast` / `cbtAlert` / `cbtConfirm` (`resources/views/partials/_notifications.blade.php:145-207`).
- Tujuan punya toast sendiri (`guru/tujuan/partials/styles.blade.php:58-110`, `scripts-4.blade.php:413-425`).
- Sebaran/Modul memakai `confirm()`/`alert()`/`Swal.fire` langsung (`sebaran/detail.blade.php:380,440`; `modul_ajar/index.blade.php:272-275,298`).
- Rekomendasi: standarkan pada `cbtToast`/`cbtConfirm`/`cbtAlert`; hapus sistem toast duplikat agar tema gelap dan aksesibilitas konsisten.

#### P2-5. Mode gelap dan aksesibilitas
- Hampir tidak ada `dark:` di view Sebaran/TP/Modul; sebagian tertolong override global `html.dark .bg-white`, tetapi badge dan border terang berisiko tetap terang.
- Elemen `div` yang bisa diklik untuk membentangkan TP tidak bisa diakses keyboard (`tabel-tp.blade.php:129`).
- Modal Sebaran memakai overlay manual tanpa `role="dialog"`, `aria-modal`, atau focus trap (`sebaran/index.blade.php:114-115`).
- Rekomendasi: gunakan `<x-admin::modal>` (`resources/views/components/admin/modal.blade.php`) yang sudah punya escape/overlay/aria; jadikan expand TP sebagai `<button>`; audit kontras badge di mode gelap.

#### P2-6. Integrasi hulu–hilir belum terasa
- Generator Modul Ajar sudah menampilkan asal Sebaran dan peringatan TP hilang (`guru/modul_ajar/generator.blade.php:12-35`) — ini bagus.
- Tetapi daftar Modul Ajar tidak menampilkan asal Sebaran/TP secara ringkas, dan “Buat Modul Ajar Baru” menduplikasi form generator (`modul_ajar/index.blade.php:177-254`).
- Bank TP di generator tidak punya pencarian dan hanya `max-h-36` (`generator.blade.php:65-79`).
- Rekomendasi:
  - Di daftar Modul, tampilkan badge “Dari Sebaran SEB-…” dan tautan balik.
  - Arahkan “Buat Modul Ajar Baru” ke generator dengan prefill, bukan modal form kedua.
  - Tambahkan pencarian/filter mapel-kelas di Bank TP generator.

#### P2-7. Konsistensi data yang memengaruhi tampilan
- Filter semester TP memakai `COALESCE(atp_semester_id, academic_semester_id)` (`TujuanGuruService.php:47`), sedangkan scope Sebaran memakai `COALESCE(NULLIF(atp_semester_id,0), ...)` (`TujuanScopeService.php:44`).
- TP dengan `atp_semester_id = 0` bisa muncul/hilang berbeda antara halaman TP dan generator Sebaran.
- Rekomendasi: satukan ekspresi semester efektif di satu helper/scope agar angka yang dilihat pengguna konsisten.

---

## 4. Matriks prioritas

| Prioritas | Perbaikan | Dampak | Perkiraan usaha |
|---|---|---|---|
| P0 | Konfirmasi + guard hapus dokumen | Mencegah kehilangan dokumen disetujui | S |
| P0 | Guard restore versi pada dokumen disetujui | Menjaga integritas approval | S |
| P0 | TP + tanda tangan di ekspor PDF/Word | Dokumen resmi sesuai layar | M |
| P0 | Badge “Dipakai di Sebaran” di daftar TP | Menghindari penolakan tak terduga | S–M |
| P1 | Tab/filter status + antrean admin | Mempercepat review | M |
| P1 | Alasan penolakan + banner revisi | Loop revisi jelas | M |
| P1 | Preflight jumlah TP sebelum generate | Mengurangi generate sia-sia | M |
| P1 | Validasi inline modal | Mengurangi gagal submit | S |
| P1 | Hierarki aksi + dropdown | Layar lebih tenang | S–M |
| P1 | Tabel responsif + target sentuh | Layak dipakai di ponsel | M |
| P2 | Peta label status | Konsistensi bahasa | S |
| P2 | Cakupan TP informatif | Menghindari salah tafsir | S–M |
| P2 | Riwayat versi ramah + diff | Kepercayaan restore | M |
| P2 | Unifikasi toast/dialog | Konsistensi & aksesibilitas | S |
| P2 | Dark mode + a11y | Kualitas jangka panjang | M |
| P2 | Integrasi daftar Modul ↔ Sebaran | Alur hulu-hilir terasa | M |

S = < 0,5 hari, M = 0,5–2 hari, per item.

---

## 5. Aturan desain yang disarankan

1. **Satu aksi primer per layar.** Aksi status (Ajukan/Setujui) menjadi primer; sisanya sekunder di dropdown.
2. **Gunakan komponen yang sudah ada.** `x-admin::card`, `x-admin::badge`, `x-admin::button`, `x-admin::empty-state`, `x-admin::modal` sudah tersedia dan mendukung tema gelap.
3. **Gunakan dialog global.** `cbtConfirm` untuk aksi destruktif, `cbtAlert` untuk informasi, `cbtToast` untuk hasil non-blokir.
4. **Status punya satu sumber label dan tone.** Jangan menyusun `match` status di banyak view.
5. **Error selalu dekat field.** Jangan hanya toast untuk validasi form.
6. **Angka penting harus punya konteks.** “10/30 TP” perlu penjelasan “TP resmi semester ini”; “JP belum selaras” perlu arah selisih.
7. **Mobile-first untuk tabel operasional.** Kartu ringkas di bawah `md`, menu aksi, target sentuh ≥ 36 px.
8. **Aksesibilitas minimum.** `aria-label` untuk ikon, fokus terlihat, dialog dengan `role`/escape/focus trap, elemen interaktif berupa `button`/`a`.

---

## 6. Quick wins (bisa dikerjakan lebih dulu)

- [ ] Hapus dokumen: `cbtConfirm` + sembunyikan untuk `disetujui` (non-admin) + guard server.
- [ ] Restore versi: guard status `disetujui` + sembunyikan tombol untuk guru.
- [ ] Tambah kolom TP di `export_pdf.blade.php` dan `exportWord()`; samakan blok tanda tangan.
- [ ] Tambah `sebaran_links_count` + badge “Dipakai di Sebaran” di daftar TP.
- [ ] Ganti `confirm()`/`alert()` di Sebaran/Modul dengan `cbtConfirm`/`cbtAlert`.
- [ ] Sembunyikan tombol “Kembali” lokal di detail Sebaran (layout sudah menyediakan).
- [ ] Tambah `aria-label` pada tombol ikon di daftar Sebaran/Modul.
- [ ] Seragamkan label “Draf” dan peta tone status.

---

## 7. Metrik keberhasilan yang disarankan

- **Task success rate** membuat Sebaran sampai status diajukan tanpa bantuan.
- **Waktu** dari buka form sampai dokumen siap (target turun setelah preflight TP).
- **Error rate** submit form (422 per field) dan generate tanpa TP.
- **Antrean review**: waktu rata-rata dari `diajukan` ke `disetujui/ditolak`.
- **Rework rate**: dokumen yang dikembalikan ke draft/ditolak berulang.
- **Aksesibilitas**: jumlah tombol ikon tanpa `aria-label`, jumlah dialog tanpa `role`.
- **Mobile**: proporsi sesi yang memakai lebar < 768 px dan berhasil menyelesaikan task.

---

## 8. Referensi file utama

- `resources/views/guru/sebaran/index.blade.php`
- `resources/views/guru/sebaran/detail.blade.php`
- `resources/views/guru/sebaran/export_pdf.blade.php`
- `app/Http/Controllers/Guru/SebaranMateriController.php`
- `app/Services/Kurikulum/SebaranGeneratorService.php`
- `app/Services/Kurikulum/TujuanScopeService.php`
- `app/Services/TujuanGuruService.php`
- `app/Models/Kurikulum/TujuanPembelajaran.php`
- `resources/views/guru/tujuan/partials/tabel-tp.blade.php`
- `resources/views/guru/tujuan/partials/kartu-atas.blade.php`
- `resources/views/guru/modul_ajar/index.blade.php`
- `resources/views/guru/modul_ajar/generator.blade.php`
- `resources/views/components/admin/modal.blade.php`
- `resources/views/partials/_notifications.blade.php`
