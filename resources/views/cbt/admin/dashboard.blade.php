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
@section('page-icon', 'ri-layout-column-fill')
@section('page-subtitle', 'Ringkasan operasional CBT: bank soal, jadwal ujian, peserta, dan aktivitas terbaru')

@section('page-actions')
    <div class="flex flex-wrap items-center gap-2">
        @if ($bolehLihatLog)
            <x-admin::button variant="outline" size="sm" icon="ri ri-line-chart-line" href="{{ route('cbt.quality.summary') }}" title="Buka Dashboard KPI & Kualitas Bank Soal">Analisis KPI Mutu</x-admin::button>
        @endif
        <x-admin::button variant="primary" size="sm" icon="ri ri-computer-line" href="{{ route('cbt.status.index') }}" title="Monitoring realtime ujian">Live Monitor</x-admin::button>
    </div>
@endsection

@section('content')
@php
    // Data siswa & ruang ujian hanya bisa dikelola admin/panitia — guru dan
    // pengawas tetap melihat KPI-nya, tapi kartunya tanpa tautan (bukan 403).
    $bisaKelolaData = auth()->user()?->hasRole(['admin', 'panitia']) ?? false;

    $kartuStat = [
        [
            'label' => 'Bank Soal',
            'nilai' => $totalBanks ?? 0,
            'meta'  => ($totalBanks ?? 0) > 0
                ? number_format($totalQuestions ?? 0).' butir soal tersimpan'
                : 'Belum ada bank soal',
            'ikon'  => 'ri-file-text-line',
            'tone'  => 'var(--ynex-primary, #0b5fef)',
            'soft'  => 'color-mix(in srgb, var(--ynex-primary, #0b5fef) 12%, transparent)',
            'url'   => route('cbt.admin.bank_soal'),
            'aksi'  => 'Kelola Bank Soal',
        ],
        [
            'label' => 'Jumlah Siswa',
            'nilai' => $totalStudents ?? 0,
            'meta'  => ($totalStudents ?? 0) > 0
                ? 'Siswa terdaftar di sistem'
                : 'Belum ada data siswa',
            'ikon'  => 'ri-group-3-line',
            'tone'  => 'var(--ynex-success, #1baf7a)',
            'soft'  => 'color-mix(in srgb, var(--ynex-success, #1baf7a) 12%, transparent)',
            'url'   => $bisaKelolaData ? route('cbt.admin.master.siswa.index') : null,
            'aksi'  => $bisaKelolaData ? 'Kelola Data Siswa' : null,
        ],
        [
            'label' => 'Jumlah Ruangan',
            'nilai' => $totalRooms ?? 0,
            'meta'  => ($totalRoomCapacity ?? 0) > 0
                ? 'Total kapasitas '.number_format($totalRoomCapacity).' kursi'
                : 'Belum ada ruangan ujian',
            'ikon'  => 'ri-door-open-line',
            'tone'  => 'var(--ynex-secondary, #0ea5e9)',
            'soft'  => 'color-mix(in srgb, var(--ynex-secondary, #0ea5e9) 12%, transparent)',
            'url'   => $bisaKelolaData ? route('cbt.admin.exam.ruang.index') : null,
            'aksi'  => $bisaKelolaData ? 'Kelola Ruangan' : null,
        ],
        [
            'label' => 'Jadwal Aktif',
            'nilai' => $activeSchedules ?? 0,
            'meta'  => 'Dari total '.number_format($totalSchedules ?? 0).' jadwal ujian',
            'ikon'  => 'ri-calendar-check-line',
            'tone'  => 'var(--ynex-warning, #f5b849)',
            'soft'  => 'color-mix(in srgb, var(--ynex-warning, #f5b849) 12%, transparent)',
            'url'   => route('cbt.admin.jadwal'),
            'aksi'  => 'Monitor Jadwal',
        ],
        [
            'label' => 'Ujian Hari Ini',
            'nilai' => $todayAttempts ?? 0,
            'meta'  => number_format($completedToday ?? 0).' selesai · '.number_format($runningAttempts ?? 0).' sedang berjalan',
            'ikon'  => 'ri-group-fill',
            'tone'  => 'var(--ynex-danger, #e6533c)',
            'soft'  => 'color-mix(in srgb, var(--ynex-danger, #e6533c) 12%, transparent)',
            'url'   => route('cbt.status.index'),
            'aksi'  => 'Pantau Real-time',
        ],
    ];

    $ikonSapaan = match ($sapaan) {
        'Selamat pagi' => 'ri-sun-line',
        'Selamat siang' => 'ri-sun-fill',
        'Selamat sore' => 'ri-sun-cloudy-line',
        default => 'ri-moon-line',
    };

    $petaEvent = [
        'LOGIN_SUCCESS'     => ['ri-login-box-line', 'sukses'],
        'LOGIN_FAILED'      => ['ri-forbid-line', 'bahaya'],
        'LOGOUT'            => ['ri-logout-box-r-line', 'netral'],
        'EXAM_STARTED'      => ['ri-play-circle-line', 'info'],
        'ANSWER_SAVED'      => ['ri-save-line', 'brand'],
        'EXAM_COMPLETED'    => ['ri-checkbox-circle-line', 'sukses'],
        'EXAM_FINISHED'     => ['ri-checkbox-circle-line', 'sukses'],
        'SESSION_RESET'     => ['ri-arrow-go-back-line', 'peringatan'],
        'EXTRA_TIME_ADDED'  => ['ri-history-line', 'info'],
        'STUDENT_UNBLOCKED' => ['ri-lock-unlock-line', 'sukses'],
        'FORCE_COMPLETED'   => ['ri-stop-circle-line', 'bahaya'],
        'VIOLATION_LOGGED'  => ['ri-error-warning-line', 'bahaya'],
    ];
    $paletKategori = [
        'sukses'     => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
        'bahaya'     => 'bg-rose-500/15 text-rose-600 dark:text-rose-400',
        'info'       => 'bg-sky-500/15 text-sky-600 dark:text-sky-400',
        'peringatan' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
        'brand'      => 'bg-primary-500/15 text-primary-600 dark:text-primary-400',
        'netral'     => 'bg-ink/10 text-ink-muted',
    ];

    $deskripsiEvent = [
        'LOGIN_SUCCESS'     => 'Berhasil login ke aplikasi CBT',
        'LOGIN_FAILED'      => 'Gagal login',
        'LOGOUT'            => 'Keluar / logout dari aplikasi CBT',
        'EXAM_STARTED'      => 'Mulai mengerjakan ujian',
        'ANSWER_SAVED'      => 'Menyimpan jawaban butir soal',
        'EXAM_COMPLETED'    => 'Menyelesaikan ujian',
        'EXAM_FINISHED'     => 'Menyelesaikan ujian',
        'SESSION_RESET'     => 'Reset sesi login oleh pengawas / proktor',
        'EXTRA_TIME_ADDED'  => 'Penambahan waktu oleh proktor',
        'STUDENT_UNBLOCKED' => 'Buka blokir ujian peserta oleh proktor',
        'FORCE_COMPLETED'   => 'Paksa selesai ujian oleh proktor',
        'VIOLATION_LOGGED'  => 'Pelanggaran integritas',
    ];
@endphp

<div class="grid grid-cols-12 gap-5 sm:gap-6">

    {{-- ══ Hero: sapaan, akses cepat, jadwal berikutnya ═════════════════════ --}}
    <div class="col-span-12 fade-in-up">
        <x-admin::card class="relative overflow-hidden" padding="p-5 sm:p-6">
            <section class="flex flex-wrap items-center justify-between gap-6" aria-labelledby="cbt-dash-hero-judul">
                <div class="min-w-0 flex-1 basis-[22rem]">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-primary-500/15 px-3 py-1 text-[0.68rem] font-bold uppercase tracking-wider text-primary-700 dark:text-primary-400">
                        <i class="ri {{ $ikonSapaan }}" aria-hidden="true"></i>
                        {{ $sapaan }}
                    </span>

                    <h4 class="mt-2.5 mb-1 font-heading text-xl sm:text-2xl font-extrabold leading-tight text-ink-strong" id="cbt-dash-hero-judul">
                        Halo, {{ \Illuminate\Support\Str::before(auth()->user()?->name ?? 'Admin', ' ') }}!
                    </h4>
                    <p class="m-0 text-xs sm:text-[0.82rem] leading-relaxed text-ink-muted">
                        {{ now()->translatedFormat('l, d F Y') }} ·
                        <strong class="text-ink-strong">{{ number_format($runningAttempts ?? 0) }}</strong> peserta sedang mengerjakan ujian ·
                        <strong class="text-ink-strong">{{ number_format($totalStudents ?? 0) }}</strong> siswa terdaftar.
                    </p>

                    <nav class="mt-4 flex flex-wrap gap-2" aria-label="Akses cepat">
                        @php
                            $aksesCepat = [
                                ['url' => route('cbt.admin.jadwal'), 'icon' => 'ri-calendar-line', 'label' => 'Jadwal Ujian'],
                                ['url' => route('cbt.status.index'), 'icon' => 'ri-computer-line', 'label' => 'Live Monitor'],
                                ['url' => route('cbt.admin.bank_soal'), 'icon' => 'ri-file-text-line', 'label' => 'Bank Soal'],
                                ['url' => route('cbt.admin.pengawas'), 'icon' => 'ri-id-card-line', 'label' => 'Pengawas'],
                                ['url' => route('cbt.admin.nilai'), 'icon' => 'ri-clipboard-line', 'label' => 'Nilai'],
                                ['url' => route('cbt.pengumuman.index'), 'icon' => 'ri-megaphone-line', 'label' => 'Pengumuman'],
                            ];
                        @endphp
                        @foreach ($aksesCepat as $item)
                            <a class="inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface-muted px-3 py-1.5 text-xs font-semibold text-ink no-underline transition hover:-translate-y-0.5 hover:border-primary-500/40 hover:bg-primary-500/10 hover:text-primary-700 dark:hover:text-primary-400"
                               href="{{ $item['url'] }}">
                                <i class="ri {{ $item['icon'] }} text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                </div>

                {{-- Jadwal aktif berikutnya --}}
                <div class="w-full sm:w-72 shrink-0 rounded-xl border border-line bg-surface-muted p-4">
                    <span class="flex items-center gap-1.5 text-[0.68rem] font-bold uppercase tracking-wider text-ink-muted">
                        <i class="ri ri-alarm-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i> Ujian Aktif Berikutnya
                    </span>
                    @if ($nextSchedule)
                        <p class="mt-2 mb-1.5 text-sm font-bold leading-snug text-ink-strong">{{ $nextSchedule->title }}</p>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                            <x-admin::badge variant="primary" class="font-mono">{{ $nextSchedule->token ?? 'Tanpa token' }}</x-admin::badge>
                            <span>
                                {{ $nextSchedule->start_time?->format('d M H:i') }}
                                &ndash; {{ $nextSchedule->end_time?->format('H:i') }}
                            </span>
                        </div>
                        <p class="mt-2 mb-0 flex items-center gap-1.5 text-xs text-ink-muted">
                            <i class="ri ri-timer-flash-line text-primary-500" aria-hidden="true"></i>
                            <span>{{ \Carbon\Carbon::now()->diffForHumans($nextSchedule->start_time, true) ?: 'berlangsung sekarang' }}</span>
                        </p>
                    @else
                        <p class="mt-2 mb-1 text-sm font-bold text-ink-strong">Tidak ada jadwal aktif</p>
                        <p class="mb-3 text-xs leading-relaxed text-ink-muted">
                            Buat jadwal baru agar peserta dapat mulai ujian.
                        </p>
                        <x-admin::button variant="primary" size="sm" icon="ri ri-add-line" href="{{ route('cbt.admin.jadwal') }}">Kelola Jadwal</x-admin::button>
                    @endif
                </div>
            </section>
        </x-admin::card>
    </div>

    {{-- ══ Kartu statistik ═══════════════════════════════════════════════ --}}
    <div class="col-span-12 grid grid-cols-5 gap-3 fade-in-up sm:gap-4">
        @foreach ($kartuStat as $kartu)
            <x-admin::stat-card
                :label="$kartu['label']"
                :value="number_format($kartu['nilai'])"
                :subtitle="$kartu['meta']"
                :icon="$kartu['ikon']"
                :tone="$kartu['tone']"
                :soft="$kartu['soft']"
                :url="$kartu['url']"
                :action-label="$kartu['aksi']"
                compact
                class="min-w-0"
            />
        @endforeach
    </div>

    {{-- ══ Jadwal ujian terkini ═══════════════════════════════════════════ --}}
    <div class="col-span-12 fade-in-up">
        <x-admin::card title="Jadwal Ujian Terkini" icon="ri ri-calendar-2-line" shadow padding="p-0" class="overflow-hidden">
            <x-slot:actions>
                <x-admin::button variant="outline" size="sm" icon="ri ri-list-unordered" href="{{ route('cbt.admin.jadwal') }}">Lihat Semua</x-admin::button>
            </x-slot:actions>

            @if ($recentSchedules && $recentSchedules->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <caption class="sr-only">Lima jadwal ujian terakhir beserta waktu, token, jumlah peserta, dan statusnya.</caption>
                        <thead class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 text-left">Nama Ujian</th>
                                <th scope="col" class="px-4 py-2.5 text-center whitespace-nowrap">Waktu Pelaksanaan</th>
                                <th scope="col" class="px-4 py-2.5 text-center">Token</th>
                                <th scope="col" class="px-4 py-2.5 text-center">Peserta</th>
                                <th scope="col" class="px-4 py-2.5 text-center">Status</th>
                                <th scope="col" class="px-4 py-2.5 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($recentSchedules as $schedule)
                                @php
                                    $sedangBerlangsung = $schedule->status === 'active'
                                        && $schedule->start_time?->isPast()
                                        && $schedule->end_time?->isFuture();
                                @endphp
                                <tr class="transition hover:bg-surface-muted">
                                    <td class="px-4 py-3 align-middle">
                                        <a href="{{ route('cbt.admin.jadwal', ['q' => $schedule->token]) }}"
                                           class="inline-block font-bold text-ink-strong no-underline transition hover:text-primary-600 dark:hover:text-primary-400">
                                            {{ $schedule->title }}
                                        </a>
                                        <div class="mt-0.5 flex items-center gap-1.5 text-xs text-ink-muted">
                                            <i class="ri ri-book-line" aria-hidden="true"></i>
                                            <span>{{ $schedule->questionBank?->name ?? 'Tanpa bank soal' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-center align-middle whitespace-nowrap">
                                        <span class="block text-xs font-bold text-ink-strong">
                                            {{ $schedule->start_time?->format('d M Y') }}
                                        </span>
                                        <span class="block font-mono text-[0.72rem] text-ink-muted">
                                            {{ $schedule->start_time?->format('H:i') }}
                                            &ndash; {{ $schedule->end_time?->format('H:i') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center align-middle">
                                        <x-admin::badge variant="primary" class="font-mono">
                                            {{ $schedule->token ?? '-' }}
                                        </x-admin::badge>
                                    </td>
                                    <td class="px-4 py-3 text-center align-middle">
                                        <span class="font-mono text-xs font-bold text-ink-strong">
                                            {{ number_format($schedule->attempts_count ?? 0) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center align-middle">
                                        @if ($sedangBerlangsung)
                                            <x-admin::badge variant="success" icon="ri ri-map-pin-2-line">Berlangsung</x-admin::badge>
                                        @elseif ($schedule->status === 'active')
                                            <x-admin::badge variant="success" icon="ri ri-checkbox-circle-fill">Aktif</x-admin::badge>
                                        @elseif ($schedule->status === 'draft')
                                            <x-admin::badge variant="secondary" icon="ri ri-pause-circle-fill">Draft</x-admin::badge>
                                        @elseif ($schedule->status === 'archived')
                                            <x-admin::badge variant="warning" icon="ri ri-archive-fill">Diarsipkan</x-admin::badge>
                                        @else
                                            <x-admin::badge variant="danger" icon="ri ri-close-circle-fill">Selesai</x-admin::badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center align-middle">
                                        <div class="inline-flex items-center justify-center gap-1.5">
                                            @php
                                                $pantauUrl = auth()->user()?->hasRole('admin')
                                                    ? route('cbt.admin.pengawas', ['schedule_id' => $schedule->id])
                                                    : route('cbt.status.index');
                                            @endphp
                                            <x-admin::button variant="primary" size="xs" icon="ri ri-computer-line" href="{{ $pantauUrl }}" title="Pantau ujian {{ $schedule->title }}">
                                                Pantau
                                            </x-admin::button>
                                            @if ($schedule->token)
                                                <button type="button"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-line-strong bg-surface text-xs text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                                        data-copy-token="{{ $schedule->token }}"
                                                        title="Salin token {{ $schedule->token }}"
                                                        aria-label="Salin token {{ $schedule->token }}">
                                                    <i class="ri ri-clipboard-line" aria-hidden="true"></i>
                                                </button>
                                            @endif
                                            <a href="{{ route('cbt.admin.jadwal', ['q' => $schedule->token]) }}"
                                               class="btn-action btn-action-edit"
                                               title="Detail dan edit {{ $schedule->title }}"
                                               aria-label="Detail dan edit {{ $schedule->title }}">
                                                <i class="ri ri-edit-line" aria-hidden="true"></i>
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
                    <x-admin::empty-state icon="ri ri-calendar-close-line" title="Belum Ada Jadwal Ujian" text="Buat jadwal pertama untuk memulai ujian." size="sm">
                        <x-slot:action>
                            <x-admin::button variant="primary" size="sm" icon="ri ri-add-line" href="{{ route('cbt.admin.jadwal') }}">Kelola Jadwal Ujian</x-admin::button>
                        </x-slot:action>
                    </x-admin::empty-state>
                </div>
            @endif
        </x-admin::card>
    </div>

    {{-- ══ Log aktivitas & pengumuman ═════════════════════════════════════ --}}
    @if ($bolehLihatLog)
        <div class="col-span-12 md:col-span-6 lg:col-span-7 fade-in-up">
            <x-admin::card title="Log Aktivitas Terkini" icon="ri ri-history-line" class="h-full flex flex-col overflow-hidden" shadow padding="p-0">
                <x-slot:actions>
                    <x-admin::button variant="outline" size="sm" icon="ri ri-list-unordered" href="{{ route('cbt.admin.logs.index') }}">Lihat Semua</x-admin::button>
                </x-slot:actions>

                <div class="flex-1">
                    @if ($recentLogs->isEmpty())
                        <x-admin::empty-state icon="ri-history-line" title="Belum Ada Aktivitas" text="Belum ada rekaman aktivitas pada hari ini." size="sm" />
                    @else
                        <div class="max-h-[380px] overflow-y-auto divide-y divide-line">
                            @foreach ($recentLogs as $log)
                                @php
                                    $peta = $petaEvent[$log->event_type] ?? ['ri-circle-fill', 'netral'];
                                    [$ikonEvent, $kategori] = $peta;
                                    $kelasIkon = $paletKategori[$kategori] ?? $paletKategori['netral'];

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
                                <div class="flex items-start gap-3.5 px-5 py-3.5 transition hover:bg-surface-muted">
                                    <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-lg text-sm {{ $kelasIkon }}" aria-hidden="true">
                                        <i class="ri {{ $ikonEvent }}"></i>
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <span class="text-sm font-bold leading-snug text-ink-strong truncate">{{ $namaPeserta }}</span>
                                            <span class="shrink-0 text-[0.68rem] text-ink-muted">
                                                {{ $log->occurred_at?->diffForHumans() ?? '—' }}
                                            </span>
                                        </div>
                                        <p class="mt-0.5 mb-0 text-xs leading-relaxed text-ink-muted">{{ $keterangan }}</p>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[0.68rem] text-ink-muted">
                                            <span class="font-bold uppercase tracking-wider">{{ $log->event_type }}</span>
                                            <span aria-hidden="true">·</span>
                                            <code class="font-mono">IP: {{ $log->ip_address ?? '127.0.0.1' }}</code>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($recentLogs->isNotEmpty())
                    <div class="border-t border-line px-4 py-2.5 bg-surface-muted/50">
                        <x-admin::button variant="ghost" size="sm" href="{{ route('cbt.admin.logs.index') }}">Buka Log Aktivitas Lengkap <i class="ri ri-arrow-right-s-line ml-1" aria-hidden="true"></i></x-admin::button>
                    </div>
                @endif
            </x-admin::card>
        </div>
    @endif

    {{-- Panel pengumuman memakai lebar penuh kalau panel log tidak ditampilkan. --}}
    <div class="col-span-12 {{ $bolehLihatLog ? 'md:col-span-6 lg:col-span-5' : '' }} fade-in-up">
        <x-admin::card title="Pengumuman" icon="ri ri-megaphone-fill" class="h-full flex flex-col overflow-hidden" shadow padding="p-0">
            <x-slot:actions>
                <x-admin::button variant="outline" size="sm" icon="ri ri-list-unordered" href="{{ route('cbt.pengumuman.index') }}">Lihat Semua</x-admin::button>
            </x-slot:actions>

            <div class="flex-1">
                @if ($recentAnnouncements->isEmpty())
                    <x-admin::empty-state icon="ri-megaphone-line" title="Belum Ada Pengumuman" text="Belum ada pengumuman yang diterbitkan." size="sm" />
                @else
                    <div class="max-h-[380px] overflow-y-auto divide-y divide-line">
                        @foreach ($recentAnnouncements as $post)
                            @php
                                $labelTujuan = $post->audienceLabels();
                                $tujuan = empty($labelTujuan) ? 'Semua Warga' : \Illuminate\Support\Str::limit(implode(', ', $labelTujuan), 30);
                            @endphp
                            <article class="px-5 py-3.5 transition hover:bg-surface-muted">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <x-admin::badge variant="success" size="xs">{{ $tujuan }}</x-admin::badge>
                                    <span class="text-[0.68rem] text-ink-muted">
                                        {{ $post->created_at?->diffForHumans() ?? '' }}
                                    </span>
                                </div>

                                <p class="mt-1.5 mb-0 text-sm font-semibold leading-snug text-ink-strong line-clamp-2">
                                    {{ \Illuminate\Support\Str::limit($post->body, 120) }}
                                </p>

                                <div class="mt-2.5 flex items-center justify-between gap-2 text-xs text-ink-muted">
                                    <span class="flex items-center gap-2 min-w-0">
                                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-primary-500/15 text-[0.65rem] font-bold uppercase text-primary-700 dark:text-primary-400" aria-hidden="true">
                                            {{ substr($post->author?->name ?? 'A', 0, 1) }}
                                        </span>
                                        <span class="truncate">{{ $post->author?->name ?? 'Administrator' }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 shrink-0">
                                        <i class="ri ri-chat-3-line" aria-hidden="true"></i>
                                        {{ $post->comments_count ?? 0 }}
                                    </span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($recentAnnouncements->isNotEmpty())
                <div class="border-t border-line px-4 py-2.5 bg-surface-muted/50">
                    <x-admin::button variant="ghost" size="sm" href="{{ route('cbt.pengumuman.index') }}">Lihat Seluruh Pengumuman <i class="ri ri-arrow-right-s-line ml-1" aria-hidden="true"></i></x-admin::button>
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
                    if (typeof window.cbtToast === 'function') window.cbtToast('warning', 'Token: ' + token);
                });
            } else {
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
                    if (typeof window.cbtToast === 'function') window.cbtToast('warning', 'Token: ' + token);
                }
                document.body.removeChild(sementara);
            }
        });
    });
})();
</script>
@endpush
