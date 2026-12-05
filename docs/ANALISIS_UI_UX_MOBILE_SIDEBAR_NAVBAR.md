# Analisis UI/UX Mobile — Sidebar & Navbar Backend Admin

**Subjek:** Chrome staf CBT Flobamora — `partials/sidebar.blade.php`,
`partials/navbar.blade.php`, dan shell `layouts/cbt_admin.blade.php`
**Tanggal:** 4 Desember 2026
**Sifat dokumen:** audit kode. Seluruh angka px dihitung dari CSS + markup
(lebar/tinggi hasil cascade), **bukan** dari render browser — lihat §9 untuk
daftar yang belum diuji secara visual.
**Cakupan:** hanya tampilan mobile — breakpoint ≤991.98px (drawer) dan toolbar
navbar di bawah 992px. Tema warna per peran, isi menu, dan dashboard di luar
cakupan (sudah dibahas di `ANALISIS_UI_UX_DASHBOARD_PERAN.md`).

---

## 0. Ringkasan Eksekutif

Drawer mobile dan navbar di port ini **secara struktural sudah benar**: satu
`<aside>` yang sama dipakai desktop dan mobile, `inert` dipasang saat tertutup,
fokus dipindahkan ke tombol buka/tutup, `Esc` menutup, backdrop menutup,
`aria-current` dan `aria-expanded` ada, safe-area navbar sudah dipikirkan, dan
target sentuh tombol navbar memang dinaikkan ke 44px di bawah 992px.

Yang **belum** selesai adalah lapisan detail mobile:

| # | Temuan | Dampak | Prioritas |
|---|---|---|---|
| 1 | Tombol tutup drawer ± 29.6px (bukan 44px) | salah tekan saat menutup | **P0** |
| 2 | Baris menu 30–37.6px, jarak 4px | mis-tap, terutama submenu | **P0** |
| 3 | Drawer tanpa `role="dialog"`/`aria-modal`; latar tidak `inert` | pembaca layar & Tab bisa keluar drawer | **P0** |
| 4 | `--navbar-height: 60px` vs `<nav>` 64px | 4px konten pertama tertutup header | **P1** |
| 5 | Tidak ada safe-area di sidebar (atas/bawah) | tombol Keluar di bawah home indicator iPhone | **P1** |
| 6 | Scroll lock mobile hanya `overflow-hidden` di `<body>` | latar tetap ikut bergulir di iOS Safari | **P1** |
| 7 | Notifikasi hilang total di bawah 640px | tidak ada kanal notifikasi di ponsel | **P1** |
| 8 | Breakpoint chrome bercampur 576/640/768/992/1024/1280/1536 | logo ganda di 992–1023px | **P2** |
| 9 | Blok CSS navbar/sidebar terduplikasi di `admin.css` | aturan mobile jatuh di dua tempat, nilai berbeda | **P2** |
| 10 | Lebar sidebar 250px (markup) vs 240px (CSS) + utilitas mati | sumber kebenaran ganda | **P2** |
| 11 | Kontras header seksi ≈ 3.5:1 | gagal WCAG 1.4.3 untuk teks 9.9px | **P2** |
| 12 | `prefers-reduced-motion` hanya untuk `.fade-in-up` | transisi drawer tetap jalan | **P3** |

Kesimpulan: tidak perlu menulis ulang chrome. Cukup **enam perbaikan bedah**
(§7 R1–R6) untuk menutup celah mobile yang paling terasa, plus dua pekerjaan
kebersihan CSS (§7 R7–R8).

---

## 1. Dasar Analisis

| Artefak | Lokasi | Yang dibuktikan |
|---|---|---|
| Shell staf | `resources/views/layouts/cbt_admin.blade.php` | State `mobileSidebarOpen`, `desktopSidebar`, focus trap, scroll lock, backdrop |
| Sidebar | `resources/views/partials/sidebar.blade.php` | Markup drawer, `<details>` native, tombol tutup, footer logout |
| Navbar | `resources/views/partials/navbar.blade.php` | Toolbar, panel notifikasi/pengguna, toggle, breakpoint utilitas |
| Gaya shell | `resources/css/admin.css` §SHELL (baris ~685–1200) dan §YNEX (~1689–1905) | Lebar, z-index, media query, target sentuh |
| Token | `admin.css` `:root` | `--sidebar-width: 240px`, `--navbar-height: 60px`, `--shell-gutter` |
| Guardrail chrome | `tests/Feature/SidebarChromeTest.php` | `title` wajib per baris, tanpa `href="#"`, `<details>` native, `aria-current` tunggal |
| Guardrail kosakata | `tests/Feature/AdminCssVocabularyTest.php` | Setiap kelas di Blade wajib punya aturan CSS |

### 1.1 Breakpoint yang benar-benar dipakai

| Ambang | Sumber | Yang berubah |
|---|---|---|
| 575.98px | CSS | `.role-chip` disembunyikan |
| 640px (`sm`) | Tailwind di markup | notifikasi, pill periode, jarak aksi |
| 767.98px / 768px | CSS | `.navbar-period`, `.navbar-user-info` disembunyikan, `--shell-gutter: 1rem` |
| 991.98px | CSS | drawer ↔ rail permanen, logo navbar muncul, target sentuh 44px, close button muncul |
| 992px | Alpine `matchMedia` | `desktopSidebar`, mode mini aktif |
| 1024px (`lg`) | Tailwind di markup | logo `max-lg:flex`, close button `lg:hidden`, backdrop `lg:hidden` |
| 1280px (`xl`) | Tailwind | tombol layar penuh |
| 1536px (`2xl`) | Tailwind | jam langsung |

Tujuh ambang untuk satu chrome. Yang berbahaya: **dua ambang berbeda untuk
konsep yang sama** (992 CSS/JS vs 1024 Tailwind), lihat §5.2.

---

## 2. Sidebar Mobile (drawer)

### 2.1 Cara kerjanya sekarang

```
<aside id="app-sidebar" … z-40 w-[250px] … :class="{ 'mobile-open translate-x-0': mobileSidebarOpen,
                                                    '-translate-x-full lg:translate-x-0': !mobileSidebarOpen }"
       :inert="!desktopSidebar && !mobileSidebarOpen">
```

- Di ≤991.98px CSS memberi `.app-sidebar { transform: translateX(-100%) }` dan
  `.app-sidebar.mobile-open { transform: none }`; **aturan CSS unlayered menang**
  atas utilitas `translate-x-*` Tailwind, jadi animasi sebenarnya berasal dari
  `transition: transform .2s ease` di CSS — bukan `duration-300` di markup.
- Backdrop `div` dengan `z-index:1039` (inline) di bawah `aside` 1040, jadi
  drawer selalu di atas backdrop dan backdrop menutupi navbar (1030). Urutan
  z-index benar.
- Fokus: `x-init` memindahkan fokus ke `#sidebar-close` saat buka dan ke
  `#sidebar-toggle` saat tutup; `trapSidebarFocus()` melingkarkan Tab pada
  elemen `#app-sidebar`; `Esc` menutup; backdrop menutup.
- Saat tertutup, `inert` membuat seluruh drawer tidak bisa di-Tab.

Ini pola yang tepat dan **jangan diubah**. Yang perlu ditambah ada di §3 dan §7.

### 2.2 Dimensi terukur (≤991.98px)

| Elemen | Nilai efektif | Catatan |
|---|---|---|
| Lebar drawer | **240px** (`--sidebar-width`) | markup menulis `w-[250px]` — kalah, jadi 250px tidak pernah terjadi |
| Lebar di layar 375px | 64% viewport | backdrop 135px, masih nyaman di-tap |
| Lebar di layar 320px | 75% viewport | backdrop 80px |
| Brand (`sidebar-brand-wrap`) | 64px | markup `h-[64px]`, CSS `min-height:var(--navbar-height)=60px` → 64 menang |
| Kartu sekolah | ±50px (+8px padding) | memakan tinggi menu di ponsel lanskap |
| Baris menu level atas | **37.6px** (`min-height:2.35rem`) | di bawah 44px |
| Baris submenu | **±30px** (`padding .4rem` + 12.5px) | di bawah 44px |
| Jarak antar baris | 4px (`space-y-1`) | menambah risiko mis-tap |
| Tombol tutup | **±29.6px** (`1.85rem`) | markup `w-8 h-8` kalah dari CSS; jauh di bawah 44px |
| Tombol Keluar | ±34px | target sentuh kecil, tapi jarang dipakai |
| Area menu tersisa (375×667) | ≈ 667 − 64 − 58 − 50 = **495px** | cukup |
| Area menu tersisa (667×375 lanskap) | ≈ 375 − 64 − 58 − 50 = **203px** | hanya ±5 baris terlihat |

### 2.3 Temuan

**S-1 (P0) — target sentuh tombol tutup dan baris menu di bawah 44px.**
Tombol tutup 29.6px adalah satu-satunya jalan keluar selain backdrop/`Esc`.
Pada layar sentuh, 44px adalah ambang yang dipakai iOS HIG dan WCAG 2.5.8
(AA). Navbar sudah benar (2.75rem di ≤991.98px) — sidebar tidak ikut aturan itu.

**S-2 (P1) — tidak ada safe-area di sidebar.**
Navbar mendapat `padding-left/right: max(1rem, env(safe-area-inset-*))`, tetapi
`--sidebar-width: 240px` adalah lebar tetap dan `.sidebar-footer` memakai
`padding: .65rem .75rem` tanpa `env(safe-area-inset-bottom)`. Di iPhone dengan
home indicator, tombol **Keluar Sistem** duduk di area gesture — mudah
tersentuh tidak sengaja atau sulit ditekan. Drawer juga `top-0 bottom-0`
sehingga isi brand bisa masuk area status bar di PWA standalone.

**S-3 (P0) — drawer bukan dialog bagi pembaca layar.**
`<aside aria-label="Sidebar navigasi">` tetap sebuah landmark `complementary`
saat terbuka di mobile. Tidak ada `role="dialog"`, tidak ada `aria-modal="true"`,
dan **tidak ada `inert`/`aria-hidden` pada konten di belakangnya**. Tab
tertahan oleh `trapSidebarFocus`, tetapi:
- screen reader (swipe) tetap bisa masuk ke `main` dan navbar;
- `Ctrl+Tab`/shortcut browser dan mode "browse" tidak terpengaruh trap;
- backdrop hanya visual.

**S-4 (P1) — scroll lock tidak berlaku di iOS.**
`x-bind:class="{ 'overflow-hidden': mobileSidebarOpen }"` pada `<body>` ditolak
Safari iOS untuk mencegah rubber-band halaman di belakang drawer. Perlu
`position: fixed` + pemulihan `scrollY`, atau minimal `overscroll-behavior:
contain` pada `.sidebar-scroll` agar gesture di dalam menu tidak merambat ke
halaman.

**S-5 (P2) — menu lanskap sesak.**
Di 667×375 area menu tinggal ±203px sementara blok dekoratif (brand 64px +
kartu sekolah 58px) tetap mengambil 122px. Solusi murah: sembunyikan kartu
sekolah pada `@media (max-height: 480px)`.

**S-6 (P3) — tidak ada gesture.**
Tidak ada swipe-to-close maupun edge-swipe-to-open. Tidak wajib, tapi pengguna
ponsel mengharapkannya; catat sebagai peningkatan opsional, bukan cacat.

---

## 3. Navbar Mobile

### 3.1 Susunan per lebar

| Lebar | Yang tampil di kiri | Yang tampil di kanan | Yang hilang |
|---|---|---|---|
| ≥1536px | logo (tidak tampil), toggle, pill periode (TP + Smt), chip peran | tema, notifikasi, layar penuh, jam, pengguna+nama | — |
| 1280–1535px | sama | tema, notifikasi, layar penuh, pengguna+nama | jam |
| 1024–1279px | sama | tema, notifikasi, pengguna+nama | jam, layar penuh |
| 992–1023px | **logo + toggle** (logo muncul karena `max-lg:flex`) | tema, notifikasi, pengguna (nama tersembunyi <1024) | jam, layar penuh |
| 768–991px | logo + toggle + pill periode | tema, notifikasi, pengguna (avatar) | nama, jam, layar penuh |
| 640–767px | logo + toggle (pill disembunyikan CSS ≤768) | tema, notifikasi, pengguna (avatar) | nama, pill, jam, layar penuh |
| **320–639px** | logo + toggle | **tema, pengguna (avatar)** | **notifikasi**, chip peran (<576), nama, pill, jam, layar penuh |

Di ponsel, toolbar menyisakan logo + hamburger + tema + avatar: **cukup lega**
dan tidak ada tombol yang berdesakan. Target sentuh `#sidebar-toggle` dan
`.navbar-icon-btn` = 2.75rem (44px) di ≤991.98px — **sudah benar**.
Tooltip `hs-tooltip-content` disembunyikan pada `(hover: none), (pointer:
coarse)` — juga benar, karena tooltip hover memang meninggalkan sisa bayangan
setelah tap di layar sentuh.

### 3.2 Temuan

**N-1 (P1) — notifikasi tidak ada sama sekali di bawah 640px.**
`<li class="hidden sm:flex …">` membungkus tombol **dan** panelnya. Tidak ada
alternatif (tidak di drawer, tidak di menu pengguna). Kalau notifikasi kelak
diisi data nyata, satu-satunya kanal di ponsel hilang. Perbaikan termurah:
hapus `hidden sm:flex`, lalu batasi lebar panel
`w-[min(18rem,calc(100vw-2rem))]` supaya tidak melewati layar 320px.

**N-2 (P1) — `--navbar-height` 60px vs header 64px.**
`.app-header` tidak punya `height` di CSS, jadi `h-16` Tailwind (64px) yang
berlaku; `min-height: var(--navbar-height)` = 60px hanya lantai. Tetapi
`.app-main { padding-top: var(--navbar-height) }` = **60px**. Konsekuensinya
4px teratas konten berada di bawah header tetap — terlihat sebagai garis
terpotong pada kartu pertama halaman dan pada `.cbt-page-header` saat padding
konten sedang kecil. Nilai ini juga dipakai `sidebar-brand-wrap`, sehingga
brand (64) dan header (64) tidak sejajar dengan variabel yang sama.

**N-3 (P2) — `aria-pressed` salah konteks di mobile.**
`:aria-pressed="sidebarMini"` selalu dirender, padahal mode mini hanya ada di
≥992px. Di ponsel tombol pembaca layar mengumumkan "toggle button, pressed"
untuk preferensi yang tidak aktif. `aria-expanded` sudah benar (memakai
`desktopSidebar ? !sidebarMini : mobileSidebarOpen`); cukup batasi
`aria-pressed` ke desktop.

**N-4 (P3) — status tema awal salah sesaat.**
Markup mengirim `aria-pressed="false"`, lalu skrip di akhir partial memperbaiki
ke `dark` jika perlu. Hanya jendela singkat setelah parse, tetapi pada
navigasi penuh status itu berkedip untuk pembaca layar yang cepat.

**N-5 (P3) — dua jalur logout berbeda.**
Sidebar punya `<form>` sendiri (benar, lihat komentar di partial). Navbar
memakai `onclick="document.getElementById('navbar-logout-form').submit()"` yang
**melewati handler `submit` global** (guard submit ganda/spinner tidak jalan).
Tidak berbahaya, tetapi menyimpang dari jalur yang sama.

---

## 4. Aksesibilitas Mobile — Ringkasan Status

| Kriteria | Status | Bukti |
|---|---|---|
| 1.3.1 Struktur | Baik | `aria-labelledby` per seksi, `role="list"` pada `ul` |
| 1.4.3 Kontras (normal) | **Gagal di header seksi** | §6.1 |
| 1.4.4 Zoom | Baik | viewport tanpa `maximum-scale` |
| 1.4.10 Reflow (320px) | Baik | drawer 240px + backdrop, tidak ada scrolling horizontal |
| 2.1.1 Keyboard | Sebagian | Tab terperangkap, tetapi latar tidak `inert` saat drawer terbuka |
| 2.1.2 Tanpa jebakan fokus | Baik | `inert` saat tertutup, `Esc` & backdrop menutup |
| 2.4.1 Lewati blok | Baik | `.skip-link` |
| 2.4.7 Fokus terlihat | Baik | fokus dipindah ke tombol buka/tutup; `focus-visible:ring` di navbar |
| 2.5.8 Target minimum | **Gagal** | close 29.6px, baris menu 30–37.6px |
| 4.1.2 Nama/peran/nilai | Sebagian | drawer tanpa `role="dialog"`/`aria-modal` |
| Preferensi gerak | Sebagian | hanya `.fade-in-up` |

---

## 5. Konsistensi Sistem

### 5.1 Lebar sidebar dua sumber

Markup: `w-[250px]`. CSS: `--sidebar-width: 240px` pada `.app-sidebar`, dan
`.app-main { margin-left: var(--sidebar-width) }`. Karena CSS unlayered menang,
lebar nyata **240px**; angka 250 di markup adalah dead code yang menyesatkan
(dan `App\...` mana pun yang mengandalkan 250 akan salah). Utilitas lain yang
juga kalah dan sebaiknya dibuang dari markup drawer: `transition-all
duration-300`, `z-40`, dan `-translate-x-full lg:translate-x-0` (semuanya
ditimpa aturan unlayered). Menyisakan `app-sidebar` + binding `mobile-open`
membuat satu sumber kebenaran.

### 5.2 Breakpoint 992 vs 1024

Shell berpindah ke rail permanen pada **992px**, tetapi utilitas Tailwind
memakai `lg` = **1024px**. Di rentang 992–1023px (tablet lanskap, jendela
desktop sempit):
- `.navbar-logo-link` ber-`max-lg:flex` tetap tampil ⇒ **logo muncul dua kali**
  secara konseptual (logo brand sudah ada di rail sidebar 240px di kiri);
- `.sidebar-close-btn` ber-`lg:hidden` sebenarnya sudah `display:none` dari CSS
  (992), jadi aman — tetapi kebetulan, bukan karena desain;
- backdrop ber-`lg:hidden` masih dirender penuh di DOM tanpa pernah dipakai.

Pilih satu: ubah shell ke 1023.98/1024 agar sejalan dengan `lg`, atau ganti
utilitas `max-lg:*`/`lg:*` pada chrome menjadi `max-[991px]:*`/`min-[992px]:*`.

### 5.3 CSS terduplikasi

`admin.css` memuat **dua** set aturan navbar/sidebar: blok §SHELL (≈685–1200)
dan blok §YNEX (≈1689–1905). Nilainya berbeda:

| Selektor | §SHELL | §YNEX | Pemenang |
|---|---|---|---|
| `.navbar-logo` height | 30px | 32px | 32px (nanti) |
| `.navbar-icon-btn` | 2.25rem | 2.25rem (identik) | — |
| `.navbar-logo-link` display | none + media 991 | none + media 991 (identik) | — |
| `.navbar-active-pill` | ukuran font/box | varian token | campuran |

Blok §YNEX juga yang memuat perbaikan mobile penting (target 44px, safe-area,
tooltip sentuh). Artinya: perubahan pada blok pertama untuk navbar **diam-diam
dibatalkan** oleh blok kedua. Ini alasan struktural mengapa aturan mobile
tersebar dan sulit diaudit.

---

## 6. Visual & Keterbacaan

### 6.1 Kontras (perhitungan manual)

| Elemen | Warna efektif | Latar | Rasio | Ambang | Status |
|---|---|---|---|---|---|
| `.sidebar-section-header` (9.9px bold) | `rgba(255,255,255,.38)` → ≈ `#717682` | `#1b2234` | **≈3.5:1** | 4.5:1 | **Gagal** |
| `.school-label` (9.3px bold) | `rgba(255,255,255,.42)` | `#1b2234` + 4% putih | ≈3.7:1 | 4.5:1 | **Gagal** |
| `.sidebar-nav-link` (13px) | `rgba(255,255,255,.75)` | `#1b2234` | ≈8:1 | 4.5:1 | Lulus |
| `.sidebar-badge` (10.4px) | `#fff` | `#0b5fef` | ≈5.4:1 | 4.5:1 | Lulus |
| `.role-chip` | aksen per peran | permukaan aksen | ≥4.5:1 (token `-strong`) | 4.5:1 | Lulus |

Header seksi ("DATA & UJIAN", "SISTEM") adalah pemandu navigasi utama di daftar
39 tautan admin; membuatnya gagal kontras berarti struktur menu hilang bagi
pengguna low-vision dan di layar ponsel yang kena matahari.

### 6.2 Hal yang sudah baik dan harus dipertahankan

1. `data-role` dirender server di `<html>` — tidak ada kedip identitas.
2. `<details>/<summary>` native: submenu bekerja tanpa JavaScript, penting
   untuk lab tanpa internet.
3. `inert` saat drawer tertutup + pemulihan fokus ke tombol pemicu.
4. `aria-current="page"` tepat satu, grup induk otomatis `open`.
5. Target sentuh navbar 44px di mobile dan penekanan tooltip pada pointer kasar.
6. `--shell-gutter` mengecil ke 1rem di ≤768px sehingga padding halaman tidak
   memakan lebar ponsel.
7. Skip-link, `Esc` global, dan backdrop bersama untuk modal.

---

## 7. Rekomendasi

Diurutkan berdasarkan rasio manfaat/biaya. Semua perubahan menyentuh **satu
sumber** (partial atau `admin.css` blok §YNEX yang sudah memuat aturan mobile),
bukan menambah blok baru.

### P0 — wajib untuk mobile yang layak

**R1. Naikkan target sentuh drawer ke 44px** (`admin.css`, media ≤991.98px):

```css
@media (max-width: 991.98px) {
    .sidebar-close-btn { width: 2.75rem; height: 2.75rem; }        /* dari 1.85rem */
    .sidebar-nav-link { min-height: 2.75rem; }                     /* 44px */
    .sidebar-submenu .sidebar-nav-link { min-height: 2.5rem; }     /* 40px, submenu */
    .sidebar-scroll ul[role="list"] { row-gap: .375rem; }          /* 6px, dari 4px */
}
```
Kelas tidak baru ⇒ `AdminCssVocabularyTest` tetap hijau.

**R2. Beri drawer semantik dialog saat terbuka mobile.** Tambahkan pada
`<aside>` di `partials/sidebar.blade.php`:

```blade
:role="(!desktopSidebar && mobileSidebarOpen) ? 'dialog' : 'complementary'"
:aria-modal="(!desktopSidebar && mobileSidebarOpen) ? 'true' : null"
```
lalu di `layouts/cbt_admin.blade.php`, kunci latar saat drawer terbuka:

```blade
x-effect="const kunci = !desktopSidebar && mobileSidebarOpen;
          document.getElementById('main-content').inert = kunci;
          document.querySelector('.app-header').inert = kunci;"
```
`aria-modal` hanya sah bersama `role="dialog"`, jadi keduanya harus berpasangan.

**R3. Scroll lock yang berlaku di iOS.** Tambah di `admin.css`:

```css
@media (max-width: 991.98px) {
    .sidebar-scroll { overscroll-behavior: contain; -webkit-overflow-scrolling: touch; }
}
```
`overscroll-behavior` mencegah gesture di menu merambat ke halaman. Bila masih
terasa "melar" di Safari, langkah kedua (lebih invasif) adalah
`position: fixed` pada `<body>` saat terbuka sambil menyimpan `scrollY` — catat
sebagai pekerjaan terpisah karena menyentuh Alpine shell.

### P1 — kesalahan yang terlihat

**R4. Satukan tinggi navbar.** Di `admin.css` `:root`: `--navbar-height: 64px;`
dan hapus `min-h-[64px]` dari `<nav>` (biarkan `h-16` + variabel). Ini sekaligus
menyejajarkan `sidebar-brand-wrap` dengan header.

**R5. Safe-area sidebar** (`admin.css`, media ≤991.98px):

```css
@media (max-width: 991.98px) {
    .sidebar-brand-wrap { padding-top: calc(.65rem + env(safe-area-inset-top, 0px)); }
    .sidebar-footer     { padding-bottom: calc(.65rem + env(safe-area-inset-bottom, 0px)); }
}
```

**R6. Notifikasi tersedia di ponsel** (`partials/navbar.blade.php`): ubah
`<li class="hidden sm:flex items-center relative">` menjadi
`<li class="flex items-center relative">` dan panel
`w-72` → `w-[min(18rem,calc(100vw-2rem))]`. Panel memang masih kosong
("Belum ada notifikasi baru"), jadi ini menyiapkan kanal sebelum datanya diisi.

### P2 — kebersihan dan konsistensi

**R7. Satu ambang untuk shell.** Ganti utilitas `max-lg:*`/`lg:*` pada chrome
(logo navbar, `.sidebar-close-btn`, backdrop) menjadi `max-[991px]:*` /
`min-[992px]:*`, atau ubah media shell ke 1023.98/1024. Jangan dua-duanya.
Dampak langsung: logo tidak lagi dobel pada 992–1023px.

**R8. Hapus duplikasi `admin.css`.** Pertahankan satu blok (disarankan §YNEX,
karena di sanalah perbaikan mobile berada), hapus salinan §SHELL untuk
`.navbar-logo`, `.navbar-logo-link`, `.navbar-icon-btn`, `.navbar-active-pill`,
`.navbar-user-*`. Verifikasi dengan `AdminCssVocabularyTest` bahwa tidak ada
kelas Blade yang kehilangan aturannya.

**R9. Hapus utilitas mati pada drawer.** Buang `w-[250px]`,
`transition-all duration-300`, `z-40`, `-translate-x-full lg:translate-x-0`
dari `<aside>`; sisakan `app-sidebar` + binding `mobile-open`. Bila 250px
memang dikehendaki, ubah `--sidebar-width` menjadi 250px di satu tempat.

**R10. Naikkan kontras header seksi.** `.sidebar-section-header` dari
`rgba(255,255,255,.38)` → `.58`–`.62` (≈ 4.7–5.0:1) dan `.school-label` dari
`.42` → `.62`; pertahankan ukuran/huruf besar. Ukur ulang dengan DevTools
sebelum merge.

### P3 — opsional

**R11. `aria-pressed` hanya di desktop:**
`:aria-pressed="desktopSidebar ? sidebarMini : null"`.

**R12. `prefers-reduced-motion` untuk chrome:**
```css
@media (prefers-reduced-motion: reduce) {
    .app-sidebar, .app-header, .app-main, .navbar-panel { transition: none; }
}
```

**R13. Gesture (opsional, terpisah):** swipe-to-close pada drawer dengan
`touchstart/touchmove` dan guard `matchMedia('(pointer: coarse)')`; jangan
sampai mengganggu scroll `sidebar-scroll`.

**R14. Lanskap:** sembunyikan `.sidebar-school-info` pada
`@media (max-height: 480px)` untuk mengembalikan ±58px menu.

---

## 8. Rencana Uji

Guardrail yang sudah ada harus tetap hijau; tambahkan yang belum tercakup.

| Uji | Jenis | Yang diperiksa |
|---|---|---|
| `SidebarChromeTest` | ada | `title` per baris, tanpa `href="#"`, `<details>` native, `aria-current` tunggal, rujukan `aria-*` valid |
| `AdminCssVocabularyTest` | ada | kelas Blade baru (jika ada) punya aturan CSS |
| Baru: drawer dialog | feature | Saat dirender mobile, `<aside>` punya binding `role`/`aria-modal`; `#main-content` mendapat `inert` saat `mobileSidebarOpen` |
| Baru: tinggi navbar | feature/CSS | `--navbar-height` = tinggi `<nav>` efektif (hindari regresi 60 vs 64) |
| Baru: target sentuh | CSS statis | Blok `≤991.98px` memuat `2.75rem` untuk `.sidebar-close-btn` dan `.sidebar-nav-link` |
| Manual visual | manual | 320×568, 375×667, 667×375 (lanskap), 768×1024, 992×768, 1024×768 — buka drawer, cek fokus, `Esc`, backdrop, logout, dan kontras |

---

## 9. Batasan Dokumen Ini

- Semua ukuran dihitung dari **cascade CSS + markup**, bukan dari pengukuran
  browser. Belum ada render di 320/375/667px, jadi klaim seperti "4px konten
  tertutup" (§N-2) dan rasio kontras §6.1 harus diverifikasi sekali di
  DevTools sebelum dikerjakan.
- Perilaku `inert` dan `aria-modal` belum diuji dengan pembaca layar nyata
  (NVDA/TalkBack/VoiceOver).
- Scroll lock iOS (§S-4) adalah perilaku Safari yang diketahui, bukan hasil uji
  perangkat.
- Dokumen ini **tidak mengubah kode**. Semua rekomendasi di §7 masih usulan.
