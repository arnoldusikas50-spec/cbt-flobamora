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
        <x-admin::button variant="outline" size="sm" icon="bi bi-graph-up-arrow" href="{{ route('cbt.quality.summary') }}" title="Buka Dashboard KPI & Kualitas Bank Soal">Analisis KPI Mutu</x-admin::button>
    @endif
    <x-admin::button variant="primary" size="sm" icon="bi bi-display" href="{{ route('cbt.status.index') }}" title="Monitoring realtime ujian">Live Monitor</x-admin::button>
@endsection

@section('styles')
<style>
    /* ═══════════════════════════════════════════════════════════════════════
       KOMPONEN DASBOR
       Semua warna diambil dari token desain (ynex-theme.css), bukan hex mentah.
       ═══════════════════════════════════════════════════════════════════════ */

    /* ── Hero ringkasan ──────────────────────────────────────────────────── */
    .cbt-dash-hero {
        position: relative;
        overflow: hidden;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 1.5rem;
        padding: 1.5rem 1.75rem;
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
        padding-left: .25rem;
    }
    .cbt-dash-hero__sapaan {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        padding: .28rem .7rem;
        border-radius: 999px;
        background: var(--brand-soft);
        color: var(--brand-ink);
        font-size: .68rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
    }
    .cbt-dash-hero__judul {
        margin: .6rem 0 .25rem;
        font-family: var(--font-heading);
        font-size: 1.4rem;
        font-weight: 800;
        color: var(--ink-strong);
        line-height: 1.2;
    }
    .cbt-dash-hero__deskripsi {
        margin: 0;
        font-size: .82rem;
        color: var(--ink-muted);
        line-height: 1.5;
    }
    .cbt-dash-akses {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
        margin-top: 1rem;
    }
    .cbt-dash-akses__item {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        padding: .42rem .8rem;
        border-radius: 10px;
        border: 1px solid var(--line);
        background: var(--surface-muted);
        color: var(--ink-soft);
        font-size: .75rem;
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
        font-size: .88rem;
    }
    .cbt-dash-hero__sisi {
        flex: 0 1 18rem;
        min-width: 0;
        padding: 1rem 1.1rem;
        border: 1px solid var(--line);
        border-radius: .75rem;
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
        margin: .45rem 0 .15rem;
        font-size: .88rem;
        font-weight: 700;
        color: var(--ink-strong);
        line-height: 1.35;
    }
    .cbt-dash-hero__sisi-meta {
        margin: 0;
        font-size: .74rem;
        color: var(--ink-muted);
        line-height: 1.5;
    }

    /* ── Kartu statistik ─────────────────────────────────────────────────── */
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
        gap: 1rem;
        padding: 1.1rem 1.25rem .6rem;
        flex: 1;
    }
    .cbt-dash-stat__ikon {
        width: 3rem;
        height: 3rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: var(--soft);
        color: var(--tone);
        font-size: 1.35rem;
        border-radius: .65rem;
        transition: transform .2s ease;
    }
    .cbt-dash-stat:hover .cbt-dash-stat__ikon {
        transform: scale(1.07);
    }
    .cbt-dash-stat__nilai {
        font-size: 1.7rem;
        font-weight: 800;
        line-height: 1;
    }
    .cbt-dash-stat__info {
        min-width: 0;
    }
    .cbt-dash-stat__label {
        font-size: .77rem;
        color: var(--ink-muted);
        margin-top: .15rem;
    }
    .cbt-dash-stat__meta {
        margin: 0;
        padding: 0 1.25rem .9rem;
        font-size: .73rem;
        color: var(--ink-faint);
        line-height: 1.4;
    }
    .cbt-dash-stat__kaki {
        margin-top: auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        padding: .6rem 1.25rem;
        background: var(--surface-muted);
        border-top: 1px solid var(--card-border);
        font-size: .73rem;
        font-weight: 700;
        color: var(--tone);
    }
    .cbt-dash-stat__kaki i {
        transition: transform .2s ease;
    }
    .cbt-dash-stat:hover .cbt-dash-stat__kaki i {
        transform: translateX(3px);
    }

    /* ── Teks alternatif: hanya untuk screen reader ──────────────────────── */
    .cbt-dash-sr {
        position: absolute;
        width: 1px; height: 1px;
        padding: 0; margin: -1px;
        overflow: hidden;
        clip: rect(0,0,0,0);
        white-space: nowrap;
        border: 0;
    }

    /* ── Tabel jadwal ────────────────────────────────────────────────────── */
    .cbt-dash-table thead th {
        padding: .7rem 1rem;
        background: var(--surface-muted);
        color: var(--ink-muted);
        font-size: .69rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        white-space: nowrap;
        border-bottom: 1px solid var(--card-border);
    }
    .cbt-dash-table tbody td {
        padding: .85rem 1rem;
        font-size: .82rem;
        color: var(--ink-soft);
        vertical-align: middle;
        border-bottom: 1px solid var(--line);
    }
    .cbt-dash-table tbody tr:last-child td { border-bottom: 0; }
    .cbt-dash-table tbody tr:hover { background: var(--surface-muted); }
    .cbt-dash-table__judul {
        font-size: .86rem;
        font-weight: 700;
        color: var(--ink-strong);
        text-decoration: none;
        display: inline-block;
    }
    .cbt-dash-table__judul:hover { color: var(--ynex-primary); }
    .cbt-dash-table__sub {
        display: flex;
        align-items: center;
        gap: .3rem;
        margin-top: .2rem;
        font-size: .73rem;
        color: var(--ink-faint);
    }

    /* ── Linimasa log aktivitas ──────────────────────────────────────────── */
    .cbt-dash-log { display: flex; flex-direction: column; }
    .cbt-dash-log__item {
        display: flex;
        align-items: flex-start;
        gap: .9rem;
        padding: 1rem 1.25rem;
        transition: background .15s ease;
    }
    .cbt-dash-log__item + .cbt-dash-log__item {
        border-top: 1px solid var(--line);
    }
    .cbt-dash-log__item:hover { background: var(--surface-muted); }
    .cbt-dash-log__ikon {
        width: 2.1rem;
        height: 2.1rem;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: .6rem;
        background: var(--soft);
        color: var(--tone);
        font-size: .95rem;
        margin-top: .05rem;
    }
    .cbt-dash-log__isi { min-width: 0; flex: 1; }
    .cbt-dash-log__nama {
        font-size: .85rem;
        font-weight: 700;
        color: var(--ink-strong);
        line-height: 1.3;
    }
    .cbt-dash-log__desc {
        margin: .2rem 0 0;
        font-size: .78rem;
        color: var(--ink-muted);
        line-height: 1.5;
    }
    .cbt-dash-log__meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .4rem;
        margin-top: .4rem;
        font-size: .66rem;
        color: var(--ink-faint);
    }
    .cbt-dash-log__meta code {
        font-family: var(--font-mono);
        font-size: .67rem;
    }

    /* ── Panel pengumuman ────────────────────────────────────────────────── */
    .cbt-dash-pengumuman {
        padding: 1rem 1.25rem;
        transition: background .15s ease;
    }
    .cbt-dash-pengumuman + .cbt-dash-pengumuman {
        border-top: 1px solid var(--line);
    }
    .cbt-dash-pengumuman:hover { background: var(--surface-muted); }
    .cbt-dash-pengumuman__judul {
        margin: .4rem 0 0;
        font-size: .86rem;
        font-weight: 700;
        line-height: 1.45;
        color: var(--ink-strong);
    }
    .cbt-dash-pengumuman__meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        margin-top: .6rem;
        font-size: .71rem;
        color: var(--ink-faint);
    }
    .cbt-dash-pengumuman__penulis {
        display: flex;
        align-items: center;
        gap: .45rem;
        min-width: 0;
    }
    .cbt-dash-avatar {
        width: 1.6rem;
        height: 1.6rem;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: var(--brand-soft);
        color: var(--brand-ink);
        font-size: .68rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    /* ── Keadaan kosong ──────────────────────────────────────────────────── */
    .cbt-dash-kosong {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: .5rem;
        padding: 3rem 1.5rem;
        text-align: center;
        color: var(--ink-faint);
    }
    .cbt-dash-kosong i { font-size: 2.4rem; opacity: .25; }
    .cbt-dash-kosong p { margin: 0; font-size: .82rem; }

    /* ── Panel gulir SimpleBar ───────────────────────────────────────────── */
    .cbt-scroll-panel { max-height: 380px; }
</style>
@endsection

@section('content')
@php
    // ── Data turunan untuk tampilan ─────────────────────────────────────────
    // Seluruh angka dihitung di server (controller) supaya halaman tetap utuh
    // di lab tanpa jalur internet — tidak ada endpoint AJAX di dasbor ini.
    $bisaAnalisisMutu = $bolehLihatLog;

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
    // Ikon sapaan ditulis utuh supaya peneriksa glyph lokal bisa memastikan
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

<div class="grid grid-cols-12 gap-5 sm:gap-6">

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
                        <x-admin::badge variant="primary" class="font-mono">{{ $nextSchedule->token ?? 'Tanpa token' }}</x-admin::badge>
                        <span class="ml-1">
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
                    <x-admin::button variant="primary" size="sm" icon="bi bi-plus-lg" href="{{ route('cbt.admin.jadwal') }}" class="mt-2">Kelola Jadwal</x-admin::button>
                @endif
            </div>
        </section>
    </div>

    {{-- ══ Kartu statistik ═══════════════════════════════════════════════ --}}
    @foreach ($kartuStat as $kartu)
        <div class="col-span-12 md:col-span-6 xl:col-span-3 fade-in-up">
            <x-admin::stat-card
                :label="$kartu['label']"
                :value="number_format($kartu['nilai'])"
                :subtitle="$kartu['meta']"
                :icon="$kartu['ikon']"
                :tone="$kartu['tone']"
                :soft="$kartu['soft']"
                :url="$kartu['url']"
                :action-label="$kartu['aksi']"
            />
        </div>
    @endforeach

    {{-- ══ Jadwal ujian terkini ═══════════════════════════════════════════ --}}
    <div class="col-span-12 fade-in-up">
        <x-admin::card title="Jadwal Ujian Terkini" icon="bi bi-calendar3-range" shadow padding="p-0">
            <x-slot:actions>
                <x-admin::button variant="outline" size="sm" icon="bi bi-list-ul" href="{{ route('cbt.admin.jadwal') }}">Lihat Semua</x-admin::button>
            </x-slot:actions>

            @if ($recentSchedules && $recentSchedules->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs cbt-dash-table">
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
                            @foreach ($recentSchedules as $schedule)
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
                                        <span class="block font-bold text-slate-700">
                                            {{ $schedule->start_time?->format('d M Y') }}
                                        </span>
                                        <span class="block font-mono text-slate-500" style="font-size:.72rem;">
                                            {{ $schedule->start_time?->format('H:i') }}
                                            &ndash; {{ $schedule->end_time?->format('H:i') }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <x-admin::badge variant="primary" class="font-mono">
                                            {{ $schedule->token ?? '-' }}
                                        </x-admin::badge>
                                    </td>
                                    <td class="text-center">
                                        <span class="font-mono font-bold text-slate-700">
                                            {{ number_format($schedule->attempts_count ?? 0) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if ($sedangBerlangsung)
                                            <x-admin::badge variant="success">
                                                <i class="bi bi-broadcast-pin" aria-hidden="true"></i> Berlangsung
                                            </x-admin::badge>
                                        @elseif ($schedule->status === 'active')
                                            <x-admin::badge variant="success">
                                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i> Aktif
                                            </x-admin::badge>
                                        @elseif ($schedule->status === 'draft')
                                            <x-admin::badge variant="secondary">
                                                <i class="bi bi-pause-circle-fill" aria-hidden="true"></i> Draft
                                            </x-admin::badge>
                                        @elseif ($schedule->status === 'archived')
                                            <x-admin::badge variant="warning">
                                                <i class="bi bi-archive-fill" aria-hidden="true"></i> Diarsipkan
                                            </x-admin::badge>
                                        @else
                                            <x-admin::badge variant="danger">
                                                <i class="bi bi-x-circle-fill" aria-hidden="true"></i> Selesai
                                            </x-admin::badge>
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
                                               class="inline-flex items-center gap-1 rounded-lg bg-primary-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                               title="Pantau ujian {{ $schedule->title }}">
                                                <i class="bi bi-display" aria-hidden="true"></i>
                                                <span>Pantau</span>
                                            </a>
                                            @if ($schedule->token)
                                                <button type="button"
                                                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
                                                        data-copy-token="{{ $schedule->token }}"
                                                        title="Salin token {{ $schedule->token }}"
                                                        aria-label="Salin token {{ $schedule->token }}">
                                                    <i class="bi bi-clipboard" aria-hidden="true"></i>
                                                </button>
                                            @endif
                                            <a href="{{ route('cbt.admin.jadwal', ['q' => $schedule->token]) }}"
                                               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
                                               title="Detail dan edit {{ $schedule->title }}"
                                               aria-label="Detail dan edit {{ $schedule->title }}">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="py-10 px-4">
                    <x-admin::empty-state icon="bi bi-calendar-x" title="Belum Ada Jadwal Ujian" text="Buat jadwal pertama untuk memulai ujian." size="sm">
                        <x-slot:action>
                            <x-admin::button variant="primary" size="sm" icon="bi bi-plus-lg" href="{{ route('cbt.admin.jadwal') }}">Kelola Jadwal Ujian</x-admin::button>
                        </x-slot:action>
                    </x-admin::empty-state>
                </div>
            @endif
        </x-admin::card>
    </div>

    {{-- ══ Log aktivitas & pengumuman ═════════════════════════════════════ --}}
    @if ($bolehLihatLog)
        <div class="col-span-12 md:col-span-6 lg:col-span-7 fade-in-up">
            <x-admin::card title="Log Aktivitas Terkini" icon="bi bi-clock-history" class="h-full flex flex-col" shadow padding="p-0">
                <x-slot:actions>
                    <x-admin::button variant="outline" size="sm" icon="bi bi-list-ul" href="{{ route('cbt.admin.logs.index') }}">Lihat Semua</x-admin::button>
                </x-slot:actions>

                <div class="flex-1">
                    @if ($recentLogs->isEmpty())
                        <div class="cbt-dash-kosong py-12">
                            <i class="bi bi-clock-history text-3xl opacity-30 text-ink-muted" aria-hidden="true"></i>
                            <p class="text-sm text-ink-muted mt-2">Belum ada rekaman aktivitas pada hari ini.</p>
                        </div>
                    @else
                        {{-- Wrapper gulir: tingginya dipatok oleh .cbt-scroll-panel di styles, lalu SimpleBar
                             (data-simplebar) menggambar thumb yang sama dengan menu samping. --}}
                        <div class="cbt-scroll-panel" data-simplebar>
                            <div class="cbt-dash-log">
                                @foreach ($recentLogs as $log)
                                    @php
                                        $peta = $petaEvent[$log->event_type] ?? ['bi-dot', 'netral'];
                                        [$ikonEvent, $kategori] = $peta;
                                        [$warnaEvent, $warnaSoft] = $paletKategori[$kategori] ?? $paletKategori['netral'];

                                        $namaPeserta = $log->student?->name
                                            ?? (data_get($log->payload, 'username') ?? (data_get($log->payload, 'identifier') ?? (data_get($log->payload, 'name') ?? 'Administrator')));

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
                    <div class="border-t border-line px-4 py-3 bg-surface-muted/30">
                        <x-admin::button variant="ghost" size="sm" href="{{ route('cbt.admin.logs.index') }}">Buka Log Aktivitas Lengkap <i class="bi bi-chevron-right ml-1" aria-hidden="true"></i></x-admin::button>
                    </div>
                @endif
            </x-admin::card>
        </div>
    @endif

    {{-- Panel pengumuman memakai lebar penuh kalau panel log tidak ditampilkan. --}}
    <div class="col-span-12 {{ $bolehLihatLog ? 'md:col-span-6 lg:col-span-5' : '' }} fade-in-up">
        <x-admin::card title="Pengumuman" icon="bi bi-megaphone-fill" class="h-full flex flex-col" shadow padding="p-0">
            <x-slot:actions>
                <x-admin::button variant="outline" size="sm" icon="bi bi-list-ul" href="{{ route('cbt.pengumuman.index') }}">Lihat Semua</x-admin::button>
            </x-slot:actions>

            <div class="flex-1">
                @if ($recentAnnouncements->isEmpty())
                    <div class="cbt-dash-kosong py-12">
                        <i class="bi bi-megaphone text-3xl opacity-30 text-ink-muted" aria-hidden="true"></i>
                        <p class="text-sm text-ink-muted mt-2 font-medium">Belum ada pengumuman.</p>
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
                                    <x-admin::badge variant="success">{{ $tujuan }}</x-admin::badge>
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
                <div class="border-t border-line px-4 py-3 bg-surface-muted/30">
                    <x-admin::button variant="ghost" size="sm" href="{{ route('cbt.pengumuman.index') }}">Lihat Seluruh Pengumuman <i class="bi bi-chevron-right ml-1" aria-hidden="true"></i></x-admin::button>
                </div>
            @endif
        </x-admin::card>
    </div>

</div>
@endsection

@push('scripts')
<script>
(function () {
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
