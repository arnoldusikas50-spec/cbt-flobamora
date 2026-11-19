@extends('layouts.cbt_admin')

{{-- Satu sumber untuk dua hal: peran yang boleh membuka Log Aktivitas dan
     KPI Mutu (cbt.role: admin, guru, panitia). Nilainya sudah dihitung di
     controller; di sini bar aksi di kepala halaman dan isi halaman memakai
     keputusan yang sama — tidak ada tombol yang berakhir 403. --}}
@php
    $bolehLihatLog = $bolehLihatLog ?? (auth()->user()?->hasRole(['admin', 'guru', 'panitia']) ?? false);
@endphp

@section('title', 'Dasbor CBT')
@section('page-title', 'Dasbor Utama')
@section('page-icon', 'bi-grid-1x2-fill')
@section('page-subtitle', 'Ringkasan operasional CBT: bank soal, jadwal ujian, peserta, dan aktivitas terbaru')

@section('page-actions')
    @if ($bolehLihatLog)
        <a href="{{ route('cbt.quality.summary') }}"
           class="btn btn-sm btn-outline-primary inline-flex items-center gap-1.5"
           title="Buka Dashboard KPI & Kualitas Bank Soal">
            <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
            <span>Analisis KPI Mutu</span>
        </a>
    @endif
    <a href="{{ route('cbt.status.index') }}"
       class="btn btn-sm btn-primary inline-flex items-center gap-1.5"
       title="Monitoring realtime ujian">
        <i class="bi bi-display" aria-hidden="true"></i>
        <span>Live Monitor</span>
    </a>
@endsection

@section('styles')
<style>
    /* ═══════════════════════════════════════════════════════════════════════
       KOMPONEN DASBOR
       Semua warna diambil dari token desain (ynex-theme.css), bukan hex mentah:
       hex mentah tidak ikut ditukar di mode gelap, jadi kartunya akan tetap
       terang di atas latar #252729 — dulu inilah yang terjadi pada kartu
       statistik lama (background: #ffffff).
       ═══════════════════════════════════════════════════════════════════════ */

    /* ── Hero ringkasan ──────────────────────────────────────────────────── */
    .cbt-dash-hero {
        position: relative;
        overflow: hidden;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 1.25rem;
        padding: 1.35rem 1.5rem;
        background: var(--surface);
        border: 1px solid var(--card-border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }
    .cbt-dash-hero::before {
        content: '';
        position: absolute;
        inset: 0 auto 0 0;
        width: 4px;
        background: linear-gradient(180deg, var(--ynex-primary), var(--ynex-secondary));
    }
    .cbt-dash-hero__isi {
        flex: 1 1 22rem;
        min-width: 0;
    }
    .cbt-dash-hero__sapaan {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        padding: .25rem .6rem;
        border-radius: 999px;
        background: var(--brand-soft);
        color: var(--brand-ink);
        font-size: .68rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
    }
    .cbt-dash-hero__judul {
        margin: .55rem 0 .2rem;
        font-family: var(--font-heading);
        font-size: 1.3rem;
        font-weight: 800;
        color: var(--ink-strong);
        line-height: 1.2;
    }
    .cbt-dash-hero__deskripsi {
        margin: 0;
        font-size: .8rem;
        color: var(--ink-muted);
    }
    .cbt-dash-akses {
        display: flex;
        flex-wrap: wrap;
        gap: .45rem;
        margin-top: .9rem;
    }
    .cbt-dash-akses__item {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        padding: .38rem .7rem;
        border-radius: 10px;
        border: 1px solid var(--line);
        background: var(--surface-muted);
        color: var(--ink-soft);
        font-size: .74rem;
        font-weight: 600;
        text-decoration: none;
        transition: background .15s ease, color .15s ease, border-color .15s ease, transform .15s ease;
    }
    .cbt-dash-akses__item:hover {
        background: var(--brand-soft);
        border-color: var(--brand-line);
        color: var(--brand-ink);
        transform: translateY(-1px);
        text-decoration: none;
    }
    .cbt-dash-akses__item i {
        color: var(--ynex-primary);
        font-size: .85rem;
    }
    .cbt-dash-hero__sisi {
        flex: 0 1 17rem;
        min-width: 0;
        padding: .9rem 1rem;
        border: 1px solid var(--line);
        border-radius: .65rem;
        background: var(--surface-muted);
    }
    .cbt-dash-hero__sisi-judul {
        display: flex;
        align-items: center;
        gap: .35rem;
        font-size: .66rem;
        font-weight: 700;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: var(--ink-faint);
    }
    .cbt-dash-hero__sisi-judul i {
        color: var(--ynex-primary);
    }
    .cbt-dash-hero__sisi-judul-teks {
        margin: .4rem 0 .1rem;
        font-size: .85rem;
        font-weight: 700;
        color: var(--ink-strong);
        line-height: 1.35;
    }
    .cbt-dash-hero__sisi-meta {
        margin: 0;
        font-size: .72rem;
        color: var(--ink-muted);
    }

    /* ── Kartu statistik ────────────────────────────────────────────────────
       .cbt-stat-* milik sistem desain (ynex-theme.css); kelas di bawah hanya
       menambah struktur, aksen, dan tautan kaki. */
    .cbt-dash-stat {
        display: flex;
        flex-direction: column;
        height: 100%;
        overflow: hidden;
        text-decoration: none;
        color: inherit;
        cursor: pointer;
    }
    .cbt-dash-stat:focus-visible {
        outline: 2px solid var(--ynex-primary);
        outline-offset: 2px;
    }
    .cbt-dash-stat__aksen {
        height: 4px;
        background: var(--tone);
    }
    .cbt-dash-stat__badan {
        display: flex;
        align-items: center;
        gap: .85rem;
        padding: 1rem 1.1rem .55rem;
        flex: 1;
    }
    .cbt-dash-stat__ikon {
        width: 2.9rem;
        height: 2.9rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: var(--soft);
        color: var(--tone);
        font-size: 1.3rem;
        transition: transform .2s ease;
    }
    .cbt-dash-stat:hover .cbt-dash-stat__ikon {
        transform: scale(1.07);
    }
    .cbt-dash-stat__nilai {
        font-size: 1.6rem;
    }
    .cbt-dash-stat__info {
        min-width: 0;
    }
    .cbt-dash-stat__meta {
        margin: 0;
        padding: 0 1.1rem .85rem;
        font-size: .72rem;
        color: var(--ink-faint);
    }
    .cbt-dash-stat__kaki {
        margin-top: auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        padding: .55rem 1.1rem;
        background: var(--surface-muted);
        border-top: 1px solid var(--card-border);
        font-size: .72rem;
        font-weight: 700;
        color: var(--tone);
    }
    .cbt-dash-stat__kaki i {
        transition: transform .2s ease;
    }
    .cbt-dash-stat:hover .cbt-dash-stat__kaki i {
        transform: translateX(3px);
    }

    /* ── Panel grafik ────────────────────────────────────────────────────── */
    .cbt-dash-meta {
        font-size: .72rem;
        color: var(--ink-muted);
    }
    .cbt-dash-legenda {
        display: flex;
        flex-direction: column;
        gap: .2rem;
        margin-top: .85rem;
    }
    .cbt-dash-legenda__item {
        display: flex;
        align-items: center;
        gap: .45rem;
        font-size: .74rem;
        color: var(--ink-soft);
    }
    .cbt-dash-legenda__titik {
        width: .55rem;
        height: .55rem;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .cbt-dash-legenda__nilai {
        margin-left: auto;
        font-family: var(--font-mono);
        font-size: .72rem;
        font-weight: 600;
        color: var(--ink-strong);
    }
    /* Teks alternatif grafik: dibaca screen reader, tidak terlihat mata. */
    .cbt-dash-sr {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    /* ── Tabel jadwal ────────────────────────────────────────────────────── */
    .cbt-dash-table thead th {
        padding: .6rem .9rem;
        background: var(--surface-muted);
        color: var(--ink-muted);
        font-size: .68rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        white-space: nowrap;
        border-bottom: 1px solid var(--card-border);
    }
    .cbt-dash-table tbody td {
        padding: .7rem .9rem;
        font-size: .8rem;
        color: var(--ink-soft);
        vertical-align: middle;
        border-bottom: 1px solid var(--line);
    }
    .cbt-dash-table tbody tr:last-child td {
        border-bottom: 0;
    }
    .cbt-dash-table tbody tr:hover {
        background: var(--surface-muted);
    }
    .cbt-dash-table__judul {
        font-size: .84rem;
        font-weight: 700;
        color: var(--ink-strong);
        text-decoration: none;
        display: inline-block;
    }
    .cbt-dash-table__judul:hover {
        color: var(--ynex-primary);
    }
    .cbt-dash-table__sub {
        display: flex;
        align-items: center;
        gap: .3rem;
        margin-top: .15rem;
        font-size: .72rem;
        color: var(--ink-faint);
    }

    /* ── Linimasa log aktivitas ──────────────────────────────────────────── */
    .cbt-dash-log {
        display: flex;
        flex-direction: column;
    }
    .cbt-dash-log__item {
        display: flex;
        gap: .8rem;
        padding: .8rem 1.25rem;
        transition: background .15s ease;
    }
    .cbt-dash-log__item + .cbt-dash-log__item {
        border-top: 1px solid var(--line);
    }
    .cbt-dash-log__item:hover {
        background: var(--surface-muted);
    }
    .cbt-dash-log__ikon {
        width: 2rem;
        height: 2rem;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: .55rem;
        background: var(--soft);
        color: var(--tone);
        font-size: .9rem;
    }
    .cbt-dash-log__isi {
        min-width: 0;
        flex: 1;
    }
    .cbt-dash-log__nama {
        font-size: .83rem;
        font-weight: 700;
        color: var(--ink-strong);
        line-height: 1.3;
    }
    .cbt-dash-log__desc {
        margin: .1rem 0 0;
        font-size: .77rem;
        color: var(--ink-muted);
        line-height: 1.45;
    }
    .cbt-dash-log__meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .4rem;
        margin-top: .35rem;
        font-size: .64rem;
        color: var(--ink-faint);
    }
    .cbt-dash-log__meta code {
        font-family: var(--font-mono);
        font-size: .66rem;
    }

    /* ── Panel pengumuman ────────────────────────────────────────────────── */
    .cbt-dash-pengumuman {
        padding: .9rem 1.25rem;
        transition: background .15s ease;
    }
    .cbt-dash-pengumuman:hover {
        background: var(--surface-muted);
    }
    .cbt-dash-pengumuman__judul {
        margin: .35rem 0 0;
        font-size: .84rem;
        font-weight: 700;
        line-height: 1.4;
        color: var(--ink-strong);
    }
    .cbt-dash-pengumuman__meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        margin-top: .55rem;
        font-size: .7rem;
        color: var(--ink-faint);
    }
    .cbt-dash-pengumuman__penulis {
        display: flex;
        align-items: center;
        gap: .4rem;
        min-width: 0;
    }
    .cbt-dash-avatar {
        width: 1.5rem;
        height: 1.5rem;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: var(--surface-soft);
        color: var(--ink-muted);
        font-size: .66rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    /* ── Keadaan kosong ──────────────────────────────────────────────────── */
    .cbt-dash-kosong {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: .4rem;
        padding: 2.25rem 1rem;
        text-align: center;
        color: var(--ink-faint);
    }
    .cbt-dash-kosong i {
        font-size: 2rem;
        opacity: .3;
    }
    .cbt-dash-kosong p {
        margin: 0;
        font-size: .8rem;
    }
</style>
@endsection

@section('content')
@php
    // ── Data turunan untuk tampilan ─────────────────────────────────────────
    // Seluruh angka dihitung di server (controller) supaya halaman tetap utuh
    // di lab tanpa jalur internet — tidak ada endpoint AJAX di dasbor ini.
    $bisaAnalisisMutu = $bolehLihatLog;

    $totalTren = (int) ($trenUjian->sum('jumlah'));
    $rataTren = $totalTren > 0 ? round($totalTren / max($trenUjian->count(), 1), 1) : 0;
    $puncakTren = $trenUjian->max('jumlah') ?? 0;
    $hariPuncak = $trenUjian->firstWhere('jumlah', $puncakTren)['label'] ?? '—';

    // Pembanding periode: naik/turun dari tujuh hari sebelumnya.
    $selisihTren = $totalTren - (int) $periodeLalu;
    $trenNaik = $selisihTren >= 0;

    // Palet status jadwal dipakai DUA kali: di legenda HTML dan di grafik
    // donat. Satu sumber, supaya warna titik dan warna irisan tidak
    // pernah berbeda.
    $warnaStatus = [
        'active'   => ['label' => 'Aktif',      'warna' => '#26bf94'],
        'draft'    => ['label' => 'Draft',       'warna' => '#8c9097'],
        'finished' => ['label' => 'Selesai',     'warna' => '#23b7e5'],
        'archived' => ['label' => 'Diarsipkan',  'warna' => '#f5b849'],
    ];

    $kartuStat = [
        [
            'label' => 'Bank Soal',
            'nilai' => $totalBanks ?? 0,
            'meta'  => $totalBanks > 0
                ? number_format($totalQuestions ?? 0).' butir soal tersimpan'
                : 'Belum ada bank soal',
            'ikon'  => 'bi-journal-text',
            'tone'  => 'var(--brand-ink)',
            'soft'  => 'var(--brand-soft)',
            'url'   => route('cbt.admin.bank_soal'),
            'aksi'  => 'Kelola Bank Soal',
            'judul' => 'Kelola Bank Soal',
        ],
        [
            'label' => 'Total Butir Soal',
            'nilai' => $totalQuestions ?? 0,
            'meta'  => $totalBanks > 0
                ? 'Rata-rata '.number_format(($totalQuestions ?? 0) / $totalBanks, 1).' butir per bank'
                : 'Belum ada butir soal',
            'ikon'  => 'bi-question-circle',
            'tone'  => 'var(--info-ink)',
            'soft'  => 'var(--info-soft)',
            'url'   => $bisaAnalisisMutu ? route('cbt.quality.summary') : route('cbt.admin.bank_soal'),
            'aksi'  => $bisaAnalisisMutu ? 'Analisis Mutu & KPI' : 'Lihat Detail Soal',
            'judul' => 'Lihat Analisis Mutu & Butir Soal',
        ],
        [
            'label' => 'Jadwal Aktif',
            'nilai' => $activeSchedules ?? 0,
            'meta'  => 'Dari total '.number_format($totalSchedules ?? 0).' jadwal ujian',
            'ikon'  => 'bi-calendar2-check',
            'tone'  => 'var(--warning-ink)',
            'soft'  => 'var(--warning-soft)',
            'url'   => route('cbt.admin.jadwal'),
            'aksi'  => 'Monitor Jadwal',
            'judul' => 'Pantau & Monitor Jadwal Ujian',
        ],
        [
            'label' => 'Ujian Hari Ini',
            'nilai' => $todayAttempts ?? 0,
            'meta'  => number_format($completedToday ?? 0).' selesai · '.number_format($runningAttempts ?? 0).' sedang berjalan',
            'ikon'  => 'bi-people-fill',
            'tone'  => 'var(--danger-ink)',
            'soft'  => 'var(--danger-soft)',
            'url'   => route('cbt.status.index'),
            'aksi'  => 'Pantau Real-time',
            'judul' => 'Pantau Monitoring Status Ujian Real-time',
        ],
    ];

    // Peta event log → ikon + kategori warna. Kategori memakai pasangan token
    // (soft/ink) sehingga chip-nya tetap terbaca di mode gelap.
    // Ikon tren: nama lengkapnya dihitung di sini, bukan dirakit dari potongan
    // kelas di dalam HTML — nama_icon parser hanya bisa memeriksa glyph yang
    // tertulis utuh.
    $ikonTren = $trenNaik ? 'bi-arrow-up-right' : 'bi-arrow-down-right';

    // Ikon sapaan ikut ditulis utuh supaya peneriksa glyph lokal bisa memastikan
    // setiap ikon benar-benar ada di salinan bootstrap-icons lokal.
    $ikonSapaan = match ($sapaan) {
        'Selamat pagi' => 'bi-sun',
        'Selamat siang' => 'bi-sun-fill',
        'Selamat sore' => 'bi-cloud-sun',
        default => 'bi-moon-stars',
    };

    $petaEvent = [
        'LOGIN_SUCCESS'     => ['bi-box-arrow-in-right', 'sukses'],
        'LOGIN_FAILED'      => ['bi-slash-circle', 'bahaya'],
        'LOGOUT'            => ['bi-box-arrow-right', 'netral'],
        'EXAM_STARTED'      => ['bi-play-circle', 'info'],
        'ANSWER_SAVED'      => ['bi-save', 'brand'],
        'EXAM_COMPLETED'    => ['bi-check-circle', 'sukses'],
        'EXAM_FINISHED'     => ['bi-check-circle', 'sukses'],
        'SESSION_RESET'     => ['bi-arrow-counterclockwise', 'peringatan'],
        'EXTRA_TIME_ADDED'  => ['bi-clock-history', 'info'],
        'STUDENT_UNBLOCKED' => ['bi-unlock', 'sukses'],
        'FORCE_COMPLETED'   => ['bi-stop-circle', 'bahaya'],
        'VIOLATION_LOGGED'  => ['bi-exclamation-triangle', 'bahaya'],
    ];
    $paletKategori = [
        'sukses'     => ['var(--success-ink)', 'var(--success-soft)'],
        'bahaya'     => ['var(--danger-ink)', 'var(--danger-soft)'],
        'info'       => ['var(--info-ink)', 'var(--info-soft)'],
        'peringatan' => ['var(--warning-ink)', 'var(--warning-soft)'],
        'brand'      => ['var(--brand-ink)', 'var(--brand-soft)'],
        'netral'     => ['var(--ink-muted)', 'var(--surface-soft)'],
    ];

    $deskripsiEvent = [
        'LOGIN_SUCCESS' => 'Berhasil login ke aplikasi CBT',
        'LOGIN_FAILED'  => 'Gagal login',
        'LOGOUT'        => 'Keluar / logout dari aplikasi CBT',
        'EXAM_STARTED'  => 'Mulai mengerjakan ujian',
        'ANSWER_SAVED'  => 'Menyimpan jawaban butir soal',
        'EXAM_COMPLETED' => 'Menyelesaikan ujian',
        'EXAM_FINISHED' => 'Menyelesaikan ujian',
        'SESSION_RESET' => 'Reset sesi login oleh pengawas / proktor',
        'EXTRA_TIME_ADDED' => 'Penambahan waktu oleh proktor',
        'STUDENT_UNBLOCKED' => 'Buka blokir ujian peserta oleh proktor',
        'FORCE_COMPLETED' => 'Paksa selesai ujian oleh proktor',
        'VIOLATION_LOGGED' => 'Pelanggaran integritas',
    ];
@endphp

<div class="grid grid-cols-12 gap-4">

    {{-- ══ Hero: sapaan, akses cepat, jadwal berikutnya ═════════════════════ --}}
    <div class="col-span-12 fade-in-up">
        <section class="cbt-dash-hero" aria-labelledby="cbt-dash-hero-judul">
            <div class="cbt-dash-hero__isi">
                <span class="cbt-dash-hero__sapaan">
                    <i class="bi {{ $ikonSapaan }}" aria-hidden="true"></i>
                    {{ $sapaan }}
                </span>

                <p class="cbt-dash-hero__judul" id="cbt-dash-hero-judul">
                    Halo, {{ \Illuminate\Support\Str::before(auth()->user()?->name ?? 'Admin', ' ') }}!
                </p>
                <p class="cbt-dash-hero__deskripsi">
                    {{ now()->translatedFormat('l, d F Y') }} ·
                    {{ number_format($runningAttempts ?? 0) }} peserta sedang mengerjakan ujian ·
                    {{ number_format($totalStudents ?? 0) }} siswa terdaftar.
                </p>

                <nav class="cbt-dash-akses" aria-label="Akses cepat">
                    <a class="cbt-dash-akses__item" href="{{ route('cbt.admin.jadwal') }}">
                        <i class="bi bi-calendar2-week" aria-hidden="true"></i> Jadwal Ujian
                    </a>
                    <a class="cbt-dash-akses__item" href="{{ route('cbt.status.index') }}">
                        <i class="bi bi-display" aria-hidden="true"></i> Live Monitor
                    </a>
                    <a class="cbt-dash-akses__item" href="{{ route('cbt.admin.bank_soal') }}">
                        <i class="bi bi-journal-text" aria-hidden="true"></i> Bank Soal
                    </a>
                    <a class="cbt-dash-akses__item" href="{{ route('cbt.admin.pengawas') }}">
                        <i class="bi bi-person-badge" aria-hidden="true"></i> Pengawas
                    </a>
                    <a class="cbt-dash-akses__item" href="{{ route('cbt.admin.nilai') }}">
                        <i class="bi bi-clipboard-check" aria-hidden="true"></i> Nilai
                    </a>
                    <a class="cbt-dash-akses__item" href="{{ route('cbt.pengumuman.index') }}">
                        <i class="bi bi-megaphone" aria-hidden="true"></i> Pengumuman
                    </a>
                </nav>
            </div>

            {{-- Jadwal aktif berikutnya: memberi konteks "kapan kerjaan berikutnya" --}}
            <div class="cbt-dash-hero__sisi">
                <span class="cbt-dash-hero__sisi-judul">
                    <i class="bi bi-alarm" aria-hidden="true"></i> Ujian Aktif Berikutnya
                </span>
                @if ($nextSchedule)
                    <p class="cbt-dash-hero__sisi-judul-teks">{{ $nextSchedule->title }}</p>
                    <p class="cbt-dash-hero__sisi-meta">
                        <span class="cbt-badge cbt-badge-indigo font-mono">{{ $nextSchedule->token ?? 'Tanpa token' }}</span>
                        <span class="ms-1">
                            {{ $nextSchedule->start_time?->format('d M H:i') }}
                            &ndash; {{ $nextSchedule->end_time?->format('H:i') }}
                        </span>
                    </p>
                    <p class="cbt-dash-hero__sisi-meta mt-1">
                        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                        {{ \Carbon\Carbon::now()->diffForHumans($nextSchedule->start_time, true) ?: 'berlangsung sekarang' }}
                    </p>
                @else
                    <p class="cbt-dash-hero__sisi-judul-teks">Tidak ada jadwal aktif</p>
                    <p class="cbt-dash-hero__sisi-meta">
                        Buat jadwal baru agar peserta dapat mulai ujian.
                    </p>
                    <a href="{{ route('cbt.admin.jadwal') }}"
                       class="btn btn-sm btn-primary inline-flex items-center gap-1 mt-2">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> Kelola Jadwal
                    </a>
                @endif
            </div>
        </section>
    </div>

    {{-- ══ Kartu statistik ═══════════════════════════════════════════════ --}}
    @foreach ($kartuStat as $kartu)
        <div class="col-span-12 md:col-span-6 xl:col-span-3 fade-in-up">
            <a href="{{ $kartu['url'] }}"
               class="cbt-stat-card cbt-dash-stat"
               style="--tone: {{ $kartu['tone'] }}; --soft: {{ $kartu['soft'] }};"
               title="{{ $kartu['judul'] }}">
                <span class="cbt-dash-stat__aksen" aria-hidden="true"></span>

                <div class="cbt-dash-stat__badan">
                    <span class="cbt-stat-icon cbt-dash-stat__ikon" aria-hidden="true">
                        <i class="bi {{ $kartu['ikon'] }}"></i>
                    </span>
                    <span class="cbt-dash-stat__info">
                        <span class="cbt-stat-value cbt-dash-stat__nilai d-block">
                            {{ number_format($kartu['nilai']) }}
                        </span>
                        <span class="cbt-stat-label d-block">{{ $kartu['label'] }}</span>
                    </span>
                </div>

                <p class="cbt-dash-stat__meta">{{ $kartu['meta'] }}</p>

                <span class="cbt-dash-stat__kaki">
                    <span>{{ $kartu['aksi'] }}</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </span>
            </a>
        </div>
    @endforeach

    {{-- ══ Grafik ════════════════════════════════════════════════════════ --}}
    <div class="col-span-12 xl:col-span-8 fade-in-up">
        <div class="cbt-card h-full">
            <div class="cbt-card-header">
                <h4 class="card-title">
                    <i class="ri-line-chart-line" aria-hidden="true"></i>
                    Aktivitas Ujian 7 Hari Terakhir
                </h4>
                <div class="flex items-center gap-2 flex-wrap justify-end">
                    <span class="cbt-badge {{ $trenNaik ? 'cbt-badge-success' : 'cbt-badge-danger' }}">
                        <i class="bi {{ $ikonTren }}" aria-hidden="true"></i>
                        {{ $trenNaik ? '+' : '' }}{{ number_format($selisihTren) }} vs periode lalu
                    </span>
                    <span class="cbt-dash-meta">Total {{ number_format($totalTren) }} sesi</span>
                </div>
            </div>
            <div class="cbt-card-body">
                <div id="chart-tren-ujian" role="img"
                     aria-label="Grafik jumlah sesi ujian tujuh hari terakhir"></div>
                <p class="cbt-dash-sr">
                    Rata-rata {{ $rataTren }} sesi per hari. Puncak pada {{ $hariPuncak }} dengan
                    {{ $puncakTren }} sesi. Total tujuh hari terakhir {{ $totalTren }} sesi.
                </p>
                <div class="cbt-dash-legenda">
                    <div class="cbt-dash-legenda__item">
                        <span class="cbt-dash-legenda__titik" style="background: var(--ynex-primary);"></span>
                        Rata-rata harian
                        <span class="cbt-dash-legenda__nilai">{{ $rataTren }}/hari</span>
                    </div>
                    <div class="cbt-dash-legenda__item">
                        <span class="cbt-dash-legenda__titik" style="background: var(--ynex-secondary);"></span>
                        Hari tersibuk ({{ $hariPuncak }})
                        <span class="cbt-dash-legenda__nilai">{{ $puncakTren }} sesi</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-span-12 xl:col-span-4 fade-in-up">
        <div class="cbt-card h-full">
            <div class="cbt-card-header">
                <h4 class="card-title">
                    <i class="ri-donut-chart-line" aria-hidden="true"></i>
                    Status Jadwal Ujian
                </h4>
                <a href="{{ route('cbt.admin.jadwal') }}"
                   class="btn btn-sm btn-outline-primary inline-flex items-center gap-1">
                    <i class="bi bi-list-ul" aria-hidden="true"></i> Lihat Semua
                </a>
            </div>
            <div class="cbt-card-body">
                <div id="chart-status-jadwal" role="img"
                     aria-label="Grafik komposisi status jadwal ujian"></div>

                {{-- Legenda HTML: titik warnanya sama persis dengan irisan grafik,
                     dan angkanya tetap terbaca tanpa perlu menghitung lewat mata. --}}
                <div class="cbt-dash-legenda">
                    @foreach ($warnaStatus as $kunci => $meta)
                        @php $jumlahStatus = (int) ($statusJadwal[$kunci] ?? 0); @endphp
                        @if ($jumlahStatus > 0)
                            <div class="cbt-dash-legenda__item">
                                <span class="cbt-dash-legenda__titik" style="background: {{ $meta['warna'] }};"></span>
                                {{ $meta['label'] }}
                                <span class="cbt-dash-legenda__nilai">{{ number_format($jumlahStatus) }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- ══ Jadwal ujian terkini ═══════════════════════════════════════════ --}}
    <div class="col-span-12 fade-in-up">
        <div class="cbt-card border-primary">
            <div class="cbt-card-header">
                <h4 class="card-title">
                    <i class="bi bi-calendar3-range" aria-hidden="true"></i>
                    Jadwal Ujian Terkini
                </h4>
                <a href="{{ route('cbt.admin.jadwal') }}"
                   class="btn btn-sm btn-outline-primary inline-flex items-center gap-1">
                    <i class="bi bi-list-ul" aria-hidden="true"></i> Lihat Semua
                </a>
            </div>

            <div class="cbt-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 cbt-dash-table">
                        <caption class="cbt-dash-sr">Lima jadwal ujian terakhir beserta waktu, token, jumlah peserta, dan statusnya.</caption>
                        <thead>
                            <tr>
                                <th scope="col">Nama Ujian</th>
                                <th scope="col" class="text-center">Waktu Pelaksanaan</th>
                                <th scope="col" class="text-center">Token</th>
                                <th scope="col" class="text-center">Peserta</th>
                                <th scope="col" class="text-center">Status</th>
                                <th scope="col" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentSchedules ?? [] as $schedule)
                                @php
                                    $sedangBerlangsung = $schedule->status === 'active'
                                        && $schedule->start_time?->isPast()
                                        && $schedule->end_time?->isFuture();
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('cbt.admin.jadwal', ['q' => $schedule->token]) }}"
                                           class="cbt-dash-table__judul">
                                            {{ $schedule->title }}
                                        </a>
                                        <span class="cbt-dash-table__sub">
                                            <i class="bi bi-book" aria-hidden="true"></i>
                                            {{ $schedule->questionBank?->name ?? 'Tanpa bank soal' }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="d-block font-bold text-slate-700">
                                            {{ $schedule->start_time?->format('d M Y') }}
                                        </span>
                                        <span class="d-block font-mono text-slate-500" style="font-size:.72rem;">
                                            {{ $schedule->start_time?->format('H:i') }}
                                            &ndash; {{ $schedule->end_time?->format('H:i') }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="cbt-badge cbt-badge-indigo font-mono">
                                            {{ $schedule->token ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="font-mono font-bold text-slate-700">
                                            {{ number_format($schedule->attempts_count ?? 0) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if ($sedangBerlangsung)
                                            <span class="cbt-badge cbt-badge-success">
                                                <i class="bi bi-broadcast-pin" aria-hidden="true"></i> Berlangsung
                                            </span>
                                        @elseif ($schedule->status === 'active')
                                            <span class="cbt-badge cbt-badge-success">
                                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i> Aktif
                                            </span>
                                        @elseif ($schedule->status === 'draft')
                                            <span class="cbt-badge cbt-badge-secondary">
                                                <i class="bi bi-pause-circle-fill" aria-hidden="true"></i> Draft
                                            </span>
                                        @elseif ($schedule->status === 'archived')
                                            <span class="cbt-badge cbt-badge-warning">
                                                <i class="bi bi-archive-fill" aria-hidden="true"></i> Diarsipkan
                                            </span>
                                        @else
                                            <span class="cbt-badge cbt-badge-danger">
                                                <i class="bi bi-x-circle-fill" aria-hidden="true"></i> Selesai
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="inline-flex items-center justify-center gap-2">
                                            @php
                                                $pantauUrl = auth()->user()?->hasRole('admin')
                                                    ? route('cbt.admin.pengawas', ['schedule_id' => $schedule->id])
                                                    : route('cbt.status.index');
                                            @endphp
                                            <a href="{{ $pantauUrl }}"
                                               class="btn btn-primary btn-sm inline-flex items-center gap-1"
                                               title="Pantau ujian {{ $schedule->title }}">
                                                <i class="bi bi-display" aria-hidden="true"></i>
                                                <span>Pantau</span>
                                            </a>
                                            @if ($schedule->token)
                                                <button type="button"
                                                        class="btn btn-outline-secondary btn-sm inline-flex items-center"
                                                        data-copy-token="{{ $schedule->token }}"
                                                        title="Salin token {{ $schedule->token }}"
                                                        aria-label="Salin token {{ $schedule->token }}">
                                                    <i class="bi bi-clipboard" aria-hidden="true"></i>
                                                </button>
                                            @endif
                                            <a href="{{ route('cbt.admin.jadwal', ['q' => $schedule->token]) }}"
                                               class="btn btn-outline-secondary btn-sm inline-flex items-center"
                                               title="Detail dan edit {{ $schedule->title }}"
                                               aria-label="Detail dan edit {{ $schedule->title }}">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="cbt-dash-kosong">
                                            <i class="bi bi-calendar-x" aria-hidden="true"></i>
                                            <p>Belum ada jadwal ujian. Buat jadwal pertama untuk memulai ujian.</p>
                                            <a href="{{ route('cbt.admin.jadwal') }}"
                                               class="btn btn-sm btn-primary inline-flex items-center gap-1 mt-1">
                                                <i class="bi bi-plus-lg" aria-hidden="true"></i> Kelola Jadwal Ujian
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ══ Log aktivitas & pengumuman ═════════════════════════════════════ --}}
    @if ($bolehLihatLog)
        <div class="col-span-12 lg:col-span-7 fade-in-up">
            <div class="cbt-card h-full border-primary">
                <div class="cbt-card-header">
                    <h4 class="card-title">
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        Log Aktivitas Terkini
                    </h4>
                    <a href="{{ route('cbt.admin.logs.index') }}"
                       class="btn btn-sm btn-outline-primary inline-flex items-center gap-1">
                        <i class="bi bi-list-ul" aria-hidden="true"></i> Lihat Semua
                    </a>
                </div>

            <div class="cbt-card-body p-0">
                @if ($recentLogs->isEmpty())
                    <div class="cbt-dash-kosong">
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        <p>Belum ada rekaman aktivitas pada hari ini.</p>
                    </div>
                @else
                    {{-- Wrapper gulir: tingginya dipatok di ynex-theme.css, lalu SimpleBar
                         (data-simplebar) menggambar thumb yang sama dengan menu samping. --}}
                    <div class="cbt-scroll-panel" data-simplebar>
                        <div class="cbt-dash-log">
                            @foreach ($recentLogs as $log)
                                @php
                                    $peta = $petaEvent[$log->event_type] ?? ['bi-dot', 'netral'];
                                    [$ikonEvent, $kategori] = $peta;
                                    // Palet dipisah dari warnanya: nama yang sama dipakai
                                    // untuk dua hal akan menimpa diri sendiri di baris
                                    // kedua loop ("cannot access offset on string").
                                    [$warnaEvent, $warnaSoft] = $paletKategori[$kategori] ?? $paletKategori['netral'];

                                    $namaPeserta = $log->student?->name
                                        ?? (data_get($log->payload, 'username') ?? (data_get($log->payload, 'name') ?? 'Administrator'));

                                    $keterangan = match ($log->event_type) {
                                        'LOGIN_FAILED' => 'Gagal login ('.(data_get($log->payload, 'reason') ?? 'kredensial tidak valid').')',
                                        'EXAM_STARTED' => 'Mulai mengerjakan ujian: '.($log->examAttempt?->examSchedule?->title ?? 'Ujian CBT'),
                                        'ANSWER_SAVED' => 'Menyimpan jawaban butir soal No. '.(data_get($log->payload, 'number') ?? '—'),
                                        'EXAM_COMPLETED', 'EXAM_FINISHED' => 'Menyelesaikan ujian: '.($log->examAttempt?->examSchedule?->title ?? 'Ujian CBT'),
                                        'EXTRA_TIME_ADDED' => 'Penambahan waktu ('.(data_get($log->payload, 'minutes') ?? 15).' menit) oleh proktor',
                                        'VIOLATION_LOGGED' => 'Pelanggaran integritas: '.(data_get($log->payload, 'reason') ?? 'pindah tab / layar ujian'),
                                        default => $deskripsiEvent[$log->event_type] ?? ucfirst(str_replace('_', ' ', strtolower($log->event_type))),
                                    };
                                @endphp
                                <div class="cbt-dash-log__item">
                                    <span class="cbt-dash-log__ikon"
                                          style="--tone: {{ $warnaEvent }}; --soft: {{ $warnaSoft }};"
                                          aria-hidden="true">
                                        <i class="bi {{ $ikonEvent }}"></i>
                                    </span>

                                    <div class="cbt-dash-log__isi">
                                        <div class="flex items-start justify-between gap-2">
                                            <span class="cbt-dash-log__nama">{{ $namaPeserta }}</span>
                                            <span class="cbt-dash-log__meta shrink-0">
                                                {{ $log->occurred_at?->diffForHumans() ?? '—' }}
                                            </span>
                                        </div>
                                        <p class="cbt-dash-log__desc">{{ $keterangan }}</p>
                                        <div class="cbt-dash-log__meta">
                                            <span class="font-bold uppercase tracking-wider">{{ $log->event_type }}</span>
                                            <span aria-hidden="true">·</span>
                                            <code>IP: {{ $log->ip_address ?? '127.0.0.1' }}</code>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            @if ($recentLogs->isNotEmpty())
                <div class="cbt-card-footer">
                    <a href="{{ route('cbt.admin.logs.index') }}"
                       class="btn btn-link btn-sm text-primary font-bold p-0 no-underline"
                       style="font-size:.78rem;">
                        Buka Log Aktivitas Lengkap <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </a>
                </div>
            @endif
            </div>
        </div>
    @endif

    {{-- Panel pengumuman memakai lebar penuh kalau panel log tidak ditampilkan. --}}
    <div class="col-span-12 {{ $bolehLihatLog ? 'lg:col-span-5' : '' }} fade-in-up">
        <div class="cbt-card h-full border-success">
            <div class="cbt-card-header">
                <h4 class="card-title">
                    <i class="bi bi-megaphone-fill" aria-hidden="true"></i>
                    Pengumuman
                </h4>
                <a href="{{ route('cbt.pengumuman.index') }}"
                   class="btn btn-sm btn-outline-primary inline-flex items-center gap-1">
                    <i class="bi bi-list-ul" aria-hidden="true"></i> Lihat Semua
                </a>
            </div>

            <div class="cbt-card-body p-0">
                @if ($recentAnnouncements->isEmpty())
                    <div class="cbt-dash-kosong">
                        <i class="bi bi-megaphone" aria-hidden="true"></i>
                        <p>Belum ada pengumuman.</p>
                    </div>
                @else
                    <div class="cbt-scroll-panel" data-simplebar>
                        @foreach ($recentAnnouncements as $post)
                            @php
                                $labelTujuan = $post->audienceLabels();
                                $tujuan = empty($labelTujuan) ? 'Semua Warga' : \Illuminate\Support\Str::limit(implode(', ', $labelTujuan), 30);
                            @endphp
                            <article class="cbt-dash-pengumuman">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="cbt-badge cbt-badge-success">{{ $tujuan }}</span>
                                    <span class="cbt-dash-log__meta">
                                        {{ $post->created_at?->diffForHumans() ?? '' }}
                                    </span>
                                </div>

                                <p class="cbt-dash-pengumuman__judul line-clamp-2">
                                    {{ \Illuminate\Support\Str::limit($post->body, 120) }}
                                </p>

                                <div class="cbt-dash-pengumuman__meta">
                                    <span class="cbt-dash-pengumuman__penulis">
                                        <span class="cbt-dash-avatar" aria-hidden="true">
                                            {{ substr($post->author?->name ?? 'A', 0, 1) }}
                                        </span>
                                        <span class="truncate">{{ $post->author?->name ?? 'Administrator' }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <i class="bi bi-chat-dots" aria-hidden="true"></i>
                                        {{ $post->comments_count ?? 0 }}
                                    </span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($recentAnnouncements->isNotEmpty())
                <div class="cbt-card-footer">
                    <a href="{{ route('cbt.pengumuman.index') }}"
                       class="btn btn-link btn-sm text-primary font-bold p-0 no-underline"
                       style="font-size:.78rem;">
                        Lihat Seluruh Pengumuman <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </a>
                </div>
            @endif
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
(function () {
    // ApexCharts dimuat layout admin dari salinan lokal (assets/plugins/apexcharts).
    // Dijaga: kalau pustakanya tidak termuat, dasbor tetap utuh — hanya tanpa grafik.
    if (typeof ApexCharts === 'undefined') { return; }

    // Warna mengikuti tema. Kelas html.dark sudah dipasang skrip <head> sebelum
    // halaman digambar, jadi nilainya final saat blok ini berjalan.
    function temaGrafik() {
        var gelap = document.documentElement.classList.contains('dark');
        return {
            foreColor: gelap ? '#94a3b8' : '#64748b',
            grid: { borderColor: gelap ? '#334155' : '#e2e8f0' },
            tooltip: { theme: gelap ? 'dark' : 'light' }
        };
    }

    // Warna brand diambil dari token CSS supaya grafik ikut tema, bukan hex
    // yang tertinggal dari palet lama.
    function token(nama, cadangan) {
        var nilai = getComputedStyle(document.documentElement).getPropertyValue(nama).trim();
        return nilai || cadangan;
    }

    var grafikTren = null;
    var grafikStatus = null;

    // ── Tren sesi ujian tujuh hari terakhir ─────────────────────────────────
    var elTren = document.getElementById('chart-tren-ujian');
    if (elTren) {
        var tren = @json($trenUjian);
        var tema = temaGrafik();
        var warnaTren = token('--ynex-primary', '#845adf');

        grafikTren = new ApexCharts(elTren, {
            chart: { type: 'area', height: 260, toolbar: { show: false }, fontFamily: 'inherit', animations: { enabled: false } },
            series: [{ name: 'Sesi Ujian', data: tren.map(function (t) { return t.jumlah; }) }],
            xaxis: {
                categories: tren.map(function (t) { return t.label; }),
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: { min: 0, forceNiceScale: true, labels: { formatter: function (v) { return Math.round(v); } } },
            colors: [warnaTren],
            stroke: { curve: 'smooth', width: 2.5 },
            fill: {
                type: 'gradient',
                gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.02, stops: [0, 95, 100] }
            },
            markers: { size: 0, hover: { size: 5 } },
            dataLabels: { enabled: false },
            legend: { show: false },
            foreColor: tema.foreColor,
            grid: Object.assign({ strokeDashArray: 4 }, tema.grid),
            tooltip: Object.assign({
                y: { formatter: function (v) { return v + ' sesi'; } }
            }, tema.tooltip)
        });
        grafikTren.render();
    }

    // ── Komposisi status jadwal ujian ───────────────────────────────────────
    var elStatus = document.getElementById('chart-status-jadwal');
    if (elStatus) {
        var statusMentah = @json($statusJadwal);
        var paletStatus = @json($warnaStatus);

        var seri = [];
        var labelSeri = [];
        var warnaSeri = [];

        Object.keys(paletStatus).forEach(function (kunci) {
            var jumlah = parseInt(statusMentah[kunci] || 0, 10);
            if (jumlah > 0) {
                seri.push(jumlah);
                labelSeri.push(paletStatus[kunci].label);
                warnaSeri.push(paletStatus[kunci].warna);
            }
        });

        if (seri.length === 0) {
            elStatus.innerHTML = '<div class="flex flex-col items-center justify-center text-slate-400" style="height:220px;">'
                + '<i class="ri-calendar-close-line text-4xl mb-2 opacity-20" aria-hidden="true"></i>'
                + '<p class="text-sm mb-0">Belum ada jadwal ujian.</p></div>';
        } else {
            grafikStatus = new ApexCharts(elStatus, {
                chart: { type: 'donut', height: 220, fontFamily: 'inherit', animations: { enabled: false } },
                series: seri,
                labels: labelSeri,
                colors: warnaSeri,
                stroke: { width: 0 },
                legend: { show: false },
                dataLabels: { enabled: false },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '70%',
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: 'Total Jadwal',
                                    formatter: function (w) {
                                        return w.globals.seriesTotals.reduce(function (a, b) { return a + b; }, 0);
                                    }
                                }
                            }
                        }
                    }
                },
                tooltip: Object.assign({
                    y: { formatter: function (v) { return v + ' jadwal'; } }
                }, temaGrafik().tooltip),
                foreColor: temaGrafik().foreColor
            });
            grafikStatus.render();
        }
    }

    // ── Ikut berganti warna saat tema terang/gelap ditukar ──────────────────
    // Sakelar tema proyek ini adalah kelas .dark pada <html> (lihat partials/navbar).
    // Yang dipantau adalah kelas itu langsung, jadi grafik tetap sinkron apa pun
    // tombol yang dipakai — sakelar navbar, panel pengaturan, atau pemanggilan
    // window.cbtThemeSet() dari skrip lain.
    if (typeof MutationObserver !== 'undefined') {
        new MutationObserver(function () {
            var tema = temaGrafik();
            if (grafikTren) { grafikTren.updateOptions(tema); }
            if (grafikStatus) { grafikStatus.updateOptions(tema); }
        }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    }

    // ── Salin token ujian ke papan klip ─────────────────────────────────────
    document.querySelectorAll('[data-copy-token]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var token = tombol.getAttribute('data-copy-token');
            if (!token) { return; }

            var selesai = function () {
                if (typeof window.cbtToast === 'function') {
                    window.cbtToast('success', 'Token "' + token + '" disalin ke papan klip.');
                }
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(token).then(selesai).catch(function () {
                    window.cbtToast('warning', 'Token: ' + token);
                });
            } else {
                // Browser lama / konteks non-HTTPS: salin lewat textarea sementara.
                var sementara = document.createElement('textarea');
                sementara.value = token;
                sementara.setAttribute('readonly', '');
                sementara.style.position = 'fixed';
                sementara.style.opacity = '0';
                document.body.appendChild(sementara);
                sementara.select();
                try {
                    document.execCommand('copy');
                    selesai();
                } catch (e) {
                    window.cbtToast('warning', 'Token: ' + token);
                }
                document.body.removeChild(sementara);
            }
        });
    });
})();
</script>
@endpush
