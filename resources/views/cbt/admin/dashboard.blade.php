@extends('layouts.cbt_admin')

{{-- Satu sumber untuk dua hal: peran yang boleh membuka Log Aktivitas dan
     KPI Mutu (cbt.role: admin, guru, panitia). Nilainya sudah dihitung di
     controller; di sini bar aksi di kepala halaman dan isi halaman memakai
     keputusan yang sama — tidak ada tombol yang berakhir 403. --}}
@php
    $bolehLihatLog = $bolehLihatLog ?? (auth()->user()?->hasRole(['admin', 'guru', 'panitia']) ?? false);
    $peran = $peran ?? \App\Support\StaffRole::of(auth()->user());

    // Subjudul kepala halaman mengikuti pekerjaan peran, bukan satu kalimat umum
    // yang menyebut modul yang tidak dimiliki perannya.
    $subjudulPeran = match ($peran) {
        'guru' => 'Bank soal, jadwal, dan aktivitas ujian yang Anda ampu',
        'panitia' => 'Kesiapan ujian sekolah: jadwal, ruang, pengawas, dan administrasi hari-H',
        'pengawas' => 'Penugasan pengawasan Anda: jadwal, ruang, sesi, dan peserta',
        default => 'Ringkasan operasional CBT: bank soal, jadwal ujian, peserta, dan aktivitas terbaru',
    };

    // Angka live sudah tersaring di kueri; labelnya harus mengatakan skop itu
    // supaya tidak terbaca sebagai angka seluruh sekolah.
    $labelRunningScope = match ($peran) {
        'guru' => 'pada bank soal Anda',
        'pengawas' => 'dalam penugasan Anda',
        default => '',
    };
@endphp

@section('title', 'Beranda CBT')
@section('page-title', 'Beranda Utama')
@section('page-icon', 'ri-layout-column-fill')
@section('page-subtitle')
    {{ $subjudulPeran }}
@endsection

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
    // Nilai utama datang dari controller yang sudah men-skop kueri per peran;
    // fallback di sini hanya untuk render langsung view (mis. test komponen).
    $bisaKelolaData = $bisaKelolaData ?? (auth()->user()?->hasRole(['admin', 'panitia']) ?? false);
    $peran = $peran ?? \App\Support\StaffRole::of(auth()->user());

    // ── Aksi cepat per peran ─────────────────────────────────────────────────
    // Sumbernya menu peran itu sendiri: setiap tautan aksi cepat wajib ada di
    // StaffMenu::sections($user). Dulu "Bank Soal" dirender untuk pengawas
    // padahal menu pengawas tidak memuatnya — jalan pintas ke modul asing.
    $menuTautan = \App\Support\StaffMenu::tautan(\App\Support\StaffMenu::sections(auth()->user()));

    $kandidatAksi = [
        // L3: chip "Monitoring" dihapus — tujuannya sama dengan tombol
        // "Live Monitor" di header dan "Pantau" per baris jadwal. Yang
        // tersisa adalah pintu yang masing-masing punya konteks berbeda.
        'admin' => [
            ['cbt.admin.bank_soal', 'ri-file-text-line', 'Bank Soal'],
            ['cbt.admin.users.admin.index', 'ri-admin-line', 'Data User'],
            ['cbt.admin.backup.index', 'ri-database-2-line', 'Backup'],
        ],
        'guru' => [
            ['cbt.admin.bank_soal', 'ri-file-text-line', 'Bank Soal'],
            ['cbt.kartu_soal.index', 'ri-stack-line', 'Kartu Soal'],
            ['cbt.guru.nilai.index', 'ri-calculator-line', 'Pengelolaan Nilai'],
            ['cbt.admin.jadwal', 'ri-calendar-line', 'Jadwal Ujian'],
        ],
        'panitia' => [
            ['cbt.admin.exam.pengawas_ruang.index', 'ri-id-card-line', 'Pengawas'],
            ['cbt.admin.cetak', 'ri-printer-line', 'Administrasi Ujian'],
            ['cbt.admin.jadwal', 'ri-calendar-line', 'Jadwal Ujian'],
        ],
        'pengawas' => [
            ['cbt.admin.cetak', 'ri-file-text-line', 'Administrasi Ujian'],
            ['cbt.panduan.pengawas', 'ri-book-open-line', 'Panduan Pengawasan'],
            ['cbt.admin.jadwal', 'ri-calendar-line', 'Jadwal Ujian'],
        ],
    ][$peran] ?? [];

    $aksesCepat = [];
    foreach ($kandidatAksi as [$namaRute, $ikon, $label]) {
        if (! \Illuminate\Support\Facades\Route::has($namaRute)) {
            continue;
        }
        $url = route($namaRute);
        if (! in_array($url, $menuTautan, true)) {
            continue;
        }
        $aksesCepat[] = ['url' => $url, 'icon' => $ikon, 'label' => $label];
    }

    // Angka peserta sekolah hanya relevan bagi peran yang mengelola data peserta.
    $tampilkanTotalSiswa = $bisaKelolaData;

    // ── KPI per peran ────────────────────────────────────────────────────────
    // Kartu yang tidak relevan tidak dirender sama sekali, bukan dirender "0":
    // angka nol palsu pada modul yang tidak dimiliki peran justru menyesatkan.
    $kartuStat = [];

    if ($peran !== 'pengawas') {
        $kartuStat[] = [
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
        ];
    }

    if ($peran === 'guru') {
        $kartuStat[] = [
            'label' => 'Butir Soal',
            'nilai' => $totalQuestions ?? 0,
            'meta'  => ($totalQuestions ?? 0) > 0
                ? 'Di bank soal yang Anda ampu'
                : 'Belum ada butir soal',
            'ikon'  => 'ri-question-line',
            'tone'  => 'var(--ynex-info, #2563eb)',
            'soft'  => 'color-mix(in srgb, var(--ynex-info, #2563eb) 12%, transparent)',
            'url'   => route('cbt.admin.bank_soal'),
            'aksi'  => 'Buka Bank Soal',
        ];
    }

    if ($bisaKelolaData) {
        $kartuStat[] = [
            'label' => 'Jumlah Siswa',
            'nilai' => $totalStudents ?? 0,
            'meta'  => ($totalStudents ?? 0) > 0
                ? 'Siswa terdaftar di sistem'
                : 'Belum ada data siswa',
            'ikon'  => 'ri-group-3-line',
            'tone'  => 'var(--ynex-success, #1baf7a)',
            'soft'  => 'color-mix(in srgb, var(--ynex-success, #1baf7a) 12%, transparent)',
            'url'   => route('cbt.admin.master.siswa.index'),
            'aksi'  => 'Kelola Data Siswa',
        ];
        $kartuStat[] = [
            'label' => 'Jumlah Ruangan',
            'nilai' => $totalRooms ?? 0,
            'meta'  => ($totalRoomCapacity ?? 0) > 0
                ? 'Total kapasitas '.number_format($totalRoomCapacity).' kursi'
                : 'Belum ada ruangan ujian',
            'ikon'  => 'ri-door-open-line',
            'tone'  => 'var(--ynex-secondary, #0ea5e9)',
            'soft'  => 'color-mix(in srgb, var(--ynex-secondary, #0ea5e9) 12%, transparent)',
            'url'   => route('cbt.admin.exam.ruang.index'),
            'aksi'  => 'Kelola Ruangan',
        ];
    }

    if ($peran === 'pengawas') {
        $kartuStat[] = [
            'label' => 'Ruang Tugas',
            'nilai' => $ruangTugas ?? 0,
            'meta'  => ($ruangTugas ?? 0) > 0
                ? number_format($sesiTugas ?? 0).' sesi · '.number_format($jadwalTugas ?? 0).' jadwal'
                : 'Belum ada penugasan pengawasan',
            'ikon'  => 'ri-door-open-line',
            'tone'  => 'var(--ynex-secondary, #0ea5e9)',
            'soft'  => 'color-mix(in srgb, var(--ynex-secondary, #0ea5e9) 12%, transparent)',
            'url'   => route('cbt.panduan.pengawas'),
            'aksi'  => 'Baca Panduan',
        ];
    }

    $kartuStat[] = [
        'label' => 'Jadwal Aktif',
        'nilai' => $activeSchedules ?? 0,
        'meta'  => 'Dari total '.number_format($totalSchedules ?? 0).' jadwal ujian',
        'ikon'  => 'ri-calendar-check-line',
        'tone'  => 'var(--ynex-warning, #f5b849)',
        'soft'  => 'color-mix(in srgb, var(--ynex-warning, #f5b849) 12%, transparent)',
        'url'   => route('cbt.admin.jadwal'),
        'aksi'  => 'Monitor Jadwal',
    ];

    // Angka ini menghitung attempt yang DIBUAT hari ini (bukan semua aktivitas
    // hari itu), jadi labelnya "Dimulai". Guru/pengawas menerima angka dalam
    // skopnya — meta menyebutnya supaya tidak terbaca sebagai angka sekolah.
    // Admin cukup 4 kartu — "Ujian Dimulai Hari Ini" dihapus dari dasarnya
    // karena hero sudah menampilkan jadwal berikutnya secara lebih kaya.
    // Peran lain tetap memilikinya.
    if ($peran !== 'admin') {
        $kartuStat[] = [
            'label' => $peran === 'pengawas' ? 'Peserta Tugas Hari Ini' : 'Ujian Dimulai Hari Ini',
            'nilai' => $todayAttempts ?? 0,
            'meta'  => number_format($completedToday ?? 0).' selesai · '.number_format($runningAttempts ?? 0).' sedang berjalan'
                .($peran === 'guru' ? ' · bank Anda' : ($peran === 'pengawas' ? ' · penugasan Anda' : '')),
            'ikon'  => 'ri-group-fill',
            'tone'  => 'var(--ynex-danger, #e6533c)',
            'soft'  => 'color-mix(in srgb, var(--ynex-danger, #e6533c) 12%, transparent)',
            'url'   => route('cbt.status.index'),
            'aksi'  => 'Pantau Real-time',
        ];
    }

    // Kolom mengikuti jumlah kartu supaya tiga kartu tidak berdesakan di grid 5.
    $kelasGridKpi = match (count($kartuStat)) {
        3 => 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-3',
        4 => 'grid-cols-2 sm:grid-cols-2 lg:grid-cols-4',
        default => 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5',
    };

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

    {{-- ══ Alert bar anomali (khusus admin, hanya bila ada) ══════════════ --}}
    @if (($alertAdmin ?? collect())->isNotEmpty())
        <div class="col-span-12 fade-in-up">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 rounded-xl border border-warning/40 bg-warning/10 px-4 py-2.5" role="status">
                <span class="inline-flex items-center gap-1.5 text-[0.7rem] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">
                    <i class="ri ri-alarm-warning-line" aria-hidden="true"></i> Perlu Tindakan
                </span>
                @foreach ($alertAdmin as $alert)
                    <a href="{{ $alert['url'] }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink no-underline transition hover:text-primary-700 dark:hover:text-primary-400">
                        <i class="ri {{ $alert['ikon'] }}" aria-hidden="true"></i>
                        <span>{{ $alert['teks'] }}</span>
                        <i class="ri ri-arrow-right-s-line" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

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
                        {{ format_hari_tanggal_id(now()) }} ·
                        <strong class="text-ink-strong">{{ number_format($runningAttempts ?? 0) }}</strong> peserta sedang mengerjakan ujian{{ $labelRunningScope !== '' ? ' '.$labelRunningScope : '' }}{{ $tampilkanTotalSiswa ? ' · ' : '.' }}
                        @if ($tampilkanTotalSiswa)
                            <strong class="text-ink-strong">{{ number_format($totalStudents ?? 0) }}</strong> siswa terdaftar.
                        @endif
                    </p>

                    <nav class="mt-4 flex flex-wrap gap-2" aria-label="Akses cepat">
                        @foreach ($aksesCepat as $item)
                            <a class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-line bg-surface-muted px-3.5 py-2 text-xs font-semibold text-ink no-underline transition hover:-translate-y-0.5 hover:border-primary-500/40 hover:bg-primary-500/10 hover:text-primary-700 dark:hover:text-primary-400"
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
                            @if ($peran === 'guru')
                                Belum ada jadwal yang sedang berjalan pada bank soal Anda.
                            @elseif ($peran === 'pengawas')
                                Belum ada jadwal berjalan dalam penugasan Anda.
                            @else
                                Buat jadwal baru agar peserta dapat mulai ujian.
                            @endif
                        </p>
                        @if (in_array($peran, ['admin', 'panitia'], true))
                            <x-admin::button variant="primary" size="sm" icon="ri ri-add-line" href="{{ route('cbt.admin.jadwal') }}">Kelola Jadwal</x-admin::button>
                        @elseif ($peran === 'guru')
                            <x-admin::button variant="outline" size="sm" icon="ri ri-calendar-line" href="{{ route('cbt.admin.jadwal') }}">Lihat Jadwal</x-admin::button>
                        @else
                            <x-admin::button variant="outline" size="sm" icon="ri ri-computer-line" href="{{ route('cbt.status.index') }}">Buka Monitoring</x-admin::button>
                        @endif
                    @endif
                </div>
            </section>
        </x-admin::card>
    </div>

    @if ($peran === 'guru' && ($tugasGuru ?? collect())->isNotEmpty())
        {{-- ══ Tugas Saya (khusus guru, §7.3) ══════════════════════════════ --}}
        {{-- Empat antrean kerja yang bisa langsung ditindaklanjuti — badge menu
             memakai angka yang sama, jadi sidebar dan kartu tidak pernah
             berbeda pendapat. --}}
        <div class="col-span-12 fade-in-up">
            <x-admin::card title="Tugas Saya" icon="ri ri-task-line" shadow padding="p-0" class="overflow-hidden">
                <div class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-4 sm:p-5">
                    @foreach ($tugasGuru as $tugas)
                        <a href="{{ $tugas['url'] }}"
                           class="group flex flex-col gap-1.5 rounded-xl border border-line bg-surface-muted p-3.5 no-underline transition hover:-translate-y-0.5 hover:border-primary-500/40 hover:bg-primary-500/5">
                            <span class="flex items-center justify-between gap-2">
                                <i class="ri {{ $tugas['ikon'] }} text-base text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                                <span class="text-xl font-extrabold leading-none text-ink-strong">{{ number_format($tugas['jumlah']) }}</span>
                            </span>
                            <span class="text-[0.7rem] font-semibold leading-snug text-ink-muted group-hover:text-ink-strong">{{ $tugas['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </x-admin::card>
        </div>

        @php
            // Status kartu soal guru (§7.3) — donut/segmented bar dari kartu
            // miliknya sendiri (created_by), scope yang sama dengan daftar.
            $petaStatusKartu = [
                'draft'     => ['Draft', 'bg-slate-400'],
                'submitted' => ['Menunggu Review', 'bg-amber-500'],
                'revision'  => ['Perlu Revisi', 'bg-orange-500'],
                'approved'  => ['Disetujui', 'bg-emerald-500'],
            ];
            // Hanya empat status alur review — status lain (bila ada) tidak
            // dihitung supaya lebar batang selalu berjumlah 100%.
            $totalKartu = collect(array_keys($petaStatusKartu))->sum(fn ($s) => (int) ($statusKartuGuru[$s] ?? 0));
        @endphp
        @if ($totalKartu > 0)
            <div class="col-span-12 fade-in-up">
                <x-admin::card title="Status Kartu Soal Saya" icon="ri ri-stack-line" :subtitle="$totalKartu.' kartu dalam tindak lanjut'" shadow padding="p-4">
                    <div class="flex h-2.5 w-full overflow-hidden rounded-full bg-surface-muted" role="img" aria-label="Sebaran status kartu soal">
                        @foreach ($petaStatusKartu as $status => [$label, $warna])
                            @php $jumlah = (int) ($statusKartuGuru[$status] ?? 0); @endphp
                            @if ($jumlah > 0)
                                <div class="{{ $warna }} h-full" style="width: {{ round($jumlah / $totalKartu * 100, 2) }}%" title="{{ $label }}: {{ $jumlah }}"></div>
                            @endif
                        @endforeach
                    </div>
                    <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-1.5">
                        @foreach ($petaStatusKartu as $status => [$label, $warna])
                            @php $jumlah = (int) ($statusKartuGuru[$status] ?? 0); @endphp
                            <li class="flex items-center gap-1.5 text-xs text-ink-muted">
                                <span class="inline-block size-2.5 rounded-full {{ $warna }}" aria-hidden="true"></span>
                                {{ $label }}: <span class="font-bold tabular-nums text-ink-strong">{{ $jumlah }}</span>
                            </li>
                        @endforeach
                    </ul>
                </x-admin::card>
            </div>
        @endif

        {{-- ══ Performa Kelas (khusus guru, §7.3) ════════════════════════ --}}
        {{-- % kelulusan per mapel×kelas; "lulus" = exam_results.is_passed
             yang sudah dinilai terhadap KKM efektif jadwal. --}}
        @if (($performaKelas ?? collect())->isNotEmpty())
            <div class="col-span-12 fade-in-up">
                <x-admin::card title="Performa Kelas" icon="ri ri-bar-chart-grouped-line" subtitle="Persentase kelulusan per mapel dan kelas" shadow padding="p-0" class="overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <caption class="sr-only">Persentase kelulusan siswa per mapel dan kelas</caption>
                            <thead>
                                <tr class="border-b border-line text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">
                                    <th scope="col" class="px-4 py-2.5">Mapel</th>
                                    <th scope="col" class="px-3 py-2.5">Kelas</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">Lulus</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">Rata-rata</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">% Lulus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($performaKelas as $baris)
                                    @php
                                        $pctLulus = $baris->total > 0 ? (int) round($baris->lulus / $baris->total * 100) : 0;
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-2.5 font-semibold text-ink-strong">{{ $baris->mapel }}</td>
                                        <td class="px-3 py-2.5 text-ink-muted">{{ $baris->kelas }}</td>
                                        <td class="px-3 py-2.5 text-right tabular-nums text-ink-strong">{{ $baris->lulus }}/{{ $baris->total }}</td>
                                        <td class="px-3 py-2.5 text-right tabular-nums text-ink-muted">{{ number_format((float) $baris->rata, 1) }}</td>
                                        <td class="px-3 py-2.5 text-right">
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="hidden h-1.5 w-16 overflow-hidden rounded-full bg-surface-muted sm:inline-block" aria-hidden="true">
                                                    <span class="block h-full rounded-full {{ $pctLulus >= 75 ? 'bg-emerald-500' : ($pctLulus >= 50 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ $pctLulus }}%"></span>
                                                </span>
                                                <span class="font-bold tabular-nums {{ $pctLulus >= 75 ? 'text-emerald-600 dark:text-emerald-400' : ($pctLulus >= 50 ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400') }}">{{ $pctLulus }}%</span>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-admin::card>
            </div>
        @endif
    @endif

    @if ($peran === 'pengawas' && ($pengawasan->first() ?? null))
        {{-- ══ Penugasan Saya (khusus pengawas, §7.5) ══════════════════════ --}}
        {{-- Satu baris besar: jadwal terdekat dalam penugasan, bukan angka sekolah. --}}
        @php $tugas = $pengawasan->first(); @endphp
        <div class="col-span-12 fade-in-up">
            <x-admin::card class="border-primary-500/30" padding="p-4 sm:p-5" shadow>
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <span class="inline-flex items-center gap-1.5 text-[0.68rem] font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400">
                            <i class="ri ri-map-pin-user-line" aria-hidden="true"></i> Penugasan Berikutnya
                        </span>
                        <p class="mb-0 mt-1.5 truncate text-base font-extrabold text-ink-strong">{{ $tugas['judul'] }}</p>
                        <p class="mb-0 mt-1 text-xs text-ink-muted">
                            {{ $tugas['mulai'] }} · {{ $tugas['ruang'] }} ruang/sesi · {{ $tugas['terdaftar'] }} peserta terdaftar
                        </p>
                    </div>
                    <x-admin::button variant="primary" size="sm" icon="ri ri-computer-line" href="{{ $tugas['url'] }}">Buka Monitoring</x-admin::button>
                </div>
            </x-admin::card>
        </div>

        @if ($konsolRuang->isNotEmpty())
            {{-- ══ Konsol Ruang (khusus pengawas, §7.5) ════════════════════ --}}
            {{-- Satu baris per pasangan ruang+sesi dalam penugasan — angka live
                 dari ProctorScope::roomSummary, bukan estimasi. --}}
            <div class="col-span-12 fade-in-up">
                <x-admin::card title="Konsol Ruang" icon="ri ri-door-open-line" subtitle="Live per ruang &amp; sesi penugasan Anda" shadow padding="p-0" class="overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <caption class="sr-only">Ringkasan live peserta per ruang dan sesi</caption>
                            <thead>
                                <tr class="border-b border-line text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">
                                    <th scope="col" class="px-4 py-2.5">Jadwal</th>
                                    <th scope="col" class="px-3 py-2.5">Ruang</th>
                                    <th scope="col" class="px-3 py-2.5">Sesi</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">Terdaftar</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">Berjalan</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">Belum</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($konsolRuang as $baris)
                                    <tr>
                                        <td class="max-w-40 truncate px-4 py-2.5 font-semibold text-ink-strong" title="{{ $baris['jadwal'] }}">{{ $baris['jadwal'] }}</td>
                                        <td class="px-3 py-2.5 text-ink-muted">{{ $baris['ruang'] }}</td>
                                        <td class="px-3 py-2.5 text-ink-muted">
                                            {{ $baris['sesi'] }}
                                            @if ($baris['sesi_jam'] !== '')
                                                <span class="block text-[0.65rem] text-ink-muted/70">{{ $baris['sesi_jam'] }}</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 text-right tabular-nums text-ink-strong">{{ number_format($baris['terdaftar']) }}</td>
                                        <td class="px-3 py-2.5 text-right tabular-nums font-bold text-primary-600 dark:text-primary-400">{{ number_format($baris['berjalan']) }}</td>
                                        <td class="px-3 py-2.5 text-right tabular-nums text-ink-muted">{{ number_format($baris['belum']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-admin::card>
            </div>
        @endif

        @if ($perhatian->isNotEmpty())
            {{-- ══ Perlu Perhatian (khusus pengawas, §7.5) ══════════════════ --}}
            {{-- Attempt dengan pelanggaran tercatat atau status diblokir. --}}
            <div class="col-span-12 fade-in-up">
                <x-admin::card title="Perlu Perhatian" icon="ri ri-error-warning-line" subtitle="Pelanggaran tercatat atau attempt diblokir dalam penugasan Anda" shadow padding="p-0" class="overflow-hidden">
                    <ul class="divide-y divide-line">
                        @foreach ($perhatian as $attempt)
                            <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-bold text-ink-strong">{{ $attempt->student?->name ?? 'Siswa #'.$attempt->student_id }}</span>
                                    <span class="block truncate text-xs text-ink-muted">
                                        {{ $attempt->examSchedule?->title ?? 'Jadwal #'.$attempt->exam_schedule_id }}
                                        · {{ $attempt->examRoom?->name ?? 'Ruang #'.$attempt->exam_room_id }}
                                    </span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold">
                                    @if ((int) $attempt->violations_count > 0)
                                        <span class="rounded-full bg-amber-500/15 px-2 py-0.5 text-amber-600 dark:text-amber-400">{{ $attempt->violations_count }} pelanggaran</span>
                                    @endif
                                    @if ($attempt->status === 'blocked')
                                        <span class="rounded-full bg-red-500/15 px-2 py-0.5 text-red-600 dark:text-red-400">Diblokir</span>
                                    @endif
                                </span>
                                {{-- Aksi darurat (§7.5): endpoint proctor yang sama
                                     dengan monitoring, ter-scope ProctorScope.
                                     Alasan wajib diisi lewat prompt. --}}
                                <span class="inline-flex items-center gap-1.5">
                                    @if ($attempt->status === 'blocked')
                                        <button type="button"
                                                class="inline-flex min-h-11 items-center rounded-lg border border-emerald-500/40 px-3 text-xs font-bold text-emerald-600 transition hover:bg-emerald-500/10 dark:text-emerald-400"
                                                data-proctor-action="unblock"
                                                data-attempt-id="{{ $attempt->id }}"
                                                data-siswa="{{ $attempt->student?->name ?? 'Siswa #'.$attempt->student_id }}">
                                            Buka Kunci
                                        </button>
                                    @elseif ($attempt->status === 'in_progress')
                                        <button type="button"
                                                class="inline-flex min-h-11 items-center rounded-lg border border-red-500/40 px-3 text-xs font-bold text-red-600 transition hover:bg-red-500/10 dark:text-red-400"
                                                data-proctor-action="force_finish"
                                                data-attempt-id="{{ $attempt->id }}"
                                                data-siswa="{{ $attempt->student?->name ?? 'Siswa #'.$attempt->student_id }}">
                                            Paksa Selesai
                                        </button>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </x-admin::card>
            </div>
        @endif
    @endif

    @if ($peran === 'panitia' && $kesiapanHariIni)
        {{-- ══ Kesiapan Hari Ini (khusus panitia, §7.4) ═════════════════════ --}}
        <div class="col-span-12 fade-in-up">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <x-admin::stat-card label="Jadwal Hari Ini" :value="number_format($kesiapanHariIni['jadwal'])" subtitle="Sedang berlangsung" icon="ri-calendar-check-line" tone="var(--ynex-primary, #0b5fef)" :soft="'color-mix(in srgb, var(--ynex-primary, #0b5fef) 12%, transparent)'" compact />
                <x-admin::stat-card label="Ruang Ditugaskan" :value="number_format($kesiapanHariIni['ruang'])" subtitle="Ruang/sesi pada jadwal hari ini" icon="ri-door-open-line" tone="var(--ynex-secondary, #0ea5e9)" :soft="'color-mix(in srgb, var(--ynex-secondary, #0ea5e9) 12%, transparent)'" compact />
                <x-admin::stat-card label="Pengawas Ditugaskan" :value="number_format($kesiapanHariIni['pengawas'])" subtitle="Alokasi bertanda pengawas" icon="ri-user-follow-line" tone="var(--ynex-success, #1baf7a)" :soft="'color-mix(in srgb, var(--ynex-success, #1baf7a) 12%, transparent)'" compact />
                <x-admin::stat-card label="Siswa Belum Dialokasikan" :value="number_format($kesiapanHariIni['belum_alokasi'])" :subtitle="$kesiapanHariIni['belum_alokasi'] > 0 ? 'Perlu ruang & sesi' : 'Semua siswa teralokasi'" icon="ri-user-unfollow-line" tone="var(--ynex-danger, #e6533c)" :soft="'color-mix(in srgb, var(--ynex-danger, #e6533c) 12%, transparent)'" url="{{ route('cbt.admin.users.siswa.index') }}" compact />
            </div>
        </div>

        {{-- ══ Timeline Sesi & Okupansi Ruang (khusus panitia, §7.4) ══════ --}}
        @if ($timelineSesi->isNotEmpty())
            <div class="col-span-12 fade-in-up lg:col-span-7">
                <x-admin::card title="Timeline Sesi Hari Ini" icon="ri ri-time-line" subtitle="Jadwal berlangsung beserta sesi &amp; ruangnya" shadow padding="p-0" class="overflow-hidden">
                    <ul class="divide-y divide-line">
                        @foreach ($timelineSesi as $baris)
                            <li class="flex flex-wrap items-baseline gap-x-3 gap-y-1 px-4 py-3">
                                <span class="w-16 shrink-0 text-xs font-bold tabular-nums text-primary-600 dark:text-primary-400">{{ $baris['jam'] ?: '—' }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-bold text-ink-strong">{{ $baris['judul'] }}</span>
                                    <span class="block truncate text-xs text-ink-muted">
                                        @if ($baris['sesi']->isNotEmpty()) Sesi {{ $baris['sesi']->implode(', ') }} · @endif
                                        @if ($baris['ruang']->isNotEmpty()) {{ $baris['ruang']->count() }} ruang @endif
                                    </span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </x-admin::card>
            </div>
        @endif

        @if ($okupansiRuang->isNotEmpty())
            <div class="{{ $timelineSesi->isNotEmpty() ? 'col-span-12 lg:col-span-5' : 'col-span-12' }} fade-in-up">
                <x-admin::card title="Okupansi Ruang" icon="ri ri-door-line" subtitle="Kursi terisi dari alokasi siswa hari ini" shadow padding="p-0" class="overflow-hidden">
                    <ul class="divide-y divide-line">
                        @foreach ($okupansiRuang as $ruang)
                            @php $pct = $ruang['kapasitas'] > 0 ? min(100, (int) round($ruang['terisi'] / $ruang['kapasitas'] * 100)) : 0; @endphp
                            <li class="px-4 py-3">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="min-w-0 flex-1 truncate text-sm font-bold text-ink-strong">{{ $ruang['nama'] }}</span>
                                    <span class="shrink-0 text-xs tabular-nums text-ink-muted">{{ $ruang['terisi'] }}/{{ $ruang['kapasitas'] }}</span>
                                </div>
                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-surface-muted" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Okupansi {{ $ruang['nama'] }}">
                                    <div class="h-full rounded-full {{ $pct >= 90 ? 'bg-red-500' : ($pct >= 70 ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-admin::card>
            </div>
        @endif

        {{-- ══ Aksi Cetak (khusus panitia, §7.4) ══════════════════════════ --}}
        {{-- Kertas kerja lapangan: semua tujuan langsung ke halaman cetak,
             tanpa harus membuka hub dulu. --}}
        <div class="col-span-12 fade-in-up">
            <x-admin::card title="Aksi Cetak" icon="ri ri-printer-line" subtitle="Dokumen yang biasa disiapkan panitia" shadow padding="p-4">
                <div class="flex flex-wrap gap-2">
                    <x-admin::button variant="outline" size="sm" icon="ri ri-id-card-line" href="{{ route('cbt.admin.cetak.kartu_peserta') }}">Kartu Peserta</x-admin::button>
                    <x-admin::button variant="outline" size="sm" icon="ri ri-list-check" href="{{ route('cbt.admin.cetak.absen_peserta') }}">Daftar Absen</x-admin::button>
                    <x-admin::button variant="outline" size="sm" icon="ri ri-file-list-3-line" href="{{ route('cbt.admin.cetak.berita_acara') }}">Berita Acara</x-admin::button>
                    <x-admin::button variant="outline" size="sm" icon="ri ri-shield-check-line" href="{{ route('cbt.admin.cetak.pakta_integritas') }}">Pakta Integritas</x-admin::button>
                    <x-admin::button variant="outline" size="sm" icon="ri ri-user-follow-line" href="{{ route('cbt.admin.cetak.kartu_pengawas') }}">Kartu Pengawas</x-admin::button>
                </div>
            </x-admin::card>
        </div>
    @endif

    {{-- ══ Kartu statistik ═══════════════════════════════════════════════ --}}
    {{-- 2 kolom di ponsel, lalu mengikuti jumlah kartu per peran: 3 (pengawas),
         4 (guru), atau 5 (admin/panitia). `grid-cols-5` tetap membuat kartu
         terjepit tak terbaca di perangkat lapangan. --}}
    <div class="col-span-12 grid {{ $kelasGridKpi }} gap-3 fade-in-up sm:gap-4">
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

    @if ($peran === 'panitia')
        {{-- ══ Kesiapan hari-H (khusus panitia) ═══════════════════════════ --}}
        {{-- Empat syarat minimum per jadwal. Badge merah menandai satu hal yang
             harus dibereskan sebelum peserta masuk; bukan sekadar informasi. --}}
        <div class="col-span-12 fade-in-up">
            <x-admin::card title="Kesiapan Hari-H" icon="ri ri-checkbox-multiple-line" shadow padding="p-0" class="overflow-hidden">
                <x-slot:actions>
                    <x-admin::button variant="outline" size="sm" icon="ri ri-id-card-line" href="{{ route('cbt.admin.exam.pengawas_ruang.index') }}">Bagi Pengawas</x-admin::button>
                    <x-admin::button variant="outline" size="sm" icon="ri ri-printer-line" href="{{ route('cbt.admin.cetak') }}">Administrasi Ujian</x-admin::button>
                </x-slot:actions>

                <div class="border-b border-line bg-surface-muted px-5 py-3">
                    <p class="m-0 text-xs sm:text-[0.82rem] text-ink-muted">
                        {{ $kesiapan->count() }} jadwal terdekat · {{ $kesiapanSiap }} siap · {{ $kesiapanPerlu }} perlu tindakan
                    </p>
                </div>

                @if ($kesiapan->isEmpty())
                    <div class="px-4 py-8">
                        <x-admin::empty-state icon="ri ri-calendar-check-line" title="Belum Ada Jadwal Terdekat" text="Jadwal aktif atau draft yang belum berakhir akan muncul di sini." size="sm" />
                    </div>
                @else
                    {{-- L9: tabel ≥sm, kartu ringkas <sm. --}}
                    <div class="hidden overflow-x-auto sm:block">
                        <table class="w-full border-collapse text-sm">
                            <caption class="sr-only">Kesiapan jadwal terdekat: butir soal, pembagian ruang dan sesi, pengawas, dan token.</caption>
                            <thead class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold uppercase tracking-wider text-ink-muted">
                                <tr>
                                    <th scope="col" class="px-4 py-2.5 text-left">Jadwal</th>
                                    <th scope="col" class="px-4 py-2.5 text-center whitespace-nowrap">Mulai</th>
                                    <th scope="col" class="px-4 py-2.5 text-center">Soal</th>
                                    <th scope="col" class="px-4 py-2.5 text-center whitespace-nowrap">Ruang &amp; Sesi</th>
                                    <th scope="col" class="px-4 py-2.5 text-center">Pengawas</th>
                                    <th scope="col" class="px-4 py-2.5 text-center">Token</th>
                                    <th scope="col" class="px-4 py-2.5 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($kesiapan as $jadwal)
                                    <tr class="transition hover:bg-surface-muted">
                                        <td class="px-4 py-3 align-middle">
                                            <a href="{{ route('cbt.admin.jadwal', ['q' => $jadwal->token]) }}"
                                               class="inline-block font-bold text-ink-strong no-underline transition hover:text-primary-600 dark:hover:text-primary-400">
                                                {{ $jadwal->title }}
                                            </a>
                                            <div class="mt-0.5 text-xs text-ink-muted">{{ $jadwal->questionBank?->name ?? 'Tanpa bank soal' }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-center align-middle whitespace-nowrap font-mono text-[0.72rem] text-ink-muted">
                                            {{ $jadwal->start_time?->format('d M H:i') ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-center align-middle">
                                            @if ($jadwal->cek_soal > 0)
                                                <x-admin::badge variant="success" icon="ri ri-checkbox-circle-fill">{{ $jadwal->cek_soal }} butir</x-admin::badge>
                                            @else
                                                <x-admin::badge variant="danger" icon="ri ri-error-warning-fill">Kosong</x-admin::badge>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center align-middle">
                                            @if ($jadwal->cek_pembagian)
                                                <x-admin::badge variant="success" icon="ri ri-checkbox-circle-fill">Dibagi</x-admin::badge>
                                            @else
                                                <x-admin::badge variant="danger" icon="ri ri-error-warning-fill">Belum</x-admin::badge>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center align-middle">
                                            @if ($jadwal->cek_pengawas)
                                                <x-admin::badge variant="success" icon="ri ri-checkbox-circle-fill">Ada</x-admin::badge>
                                            @else
                                                <x-admin::badge variant="danger" icon="ri ri-error-warning-fill">Belum</x-admin::badge>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center align-middle">
                                            @if (! $jadwal->require_token)
                                                <x-admin::badge variant="secondary">Tidak wajib</x-admin::badge>
                                            @elseif ($jadwal->cek_token)
                                                <x-admin::badge variant="success" class="font-mono">{{ $jadwal->token }}</x-admin::badge>
                                            @else
                                                <x-admin::badge variant="danger" icon="ri ri-error-warning-fill">Kosong</x-admin::badge>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center align-middle">
                                            @if ($jadwal->siap)
                                                <x-admin::badge variant="success" icon="ri ri-check-double-line">Siap</x-admin::badge>
                                            @else
                                                <x-admin::badge variant="warning" icon="ri ri-tools-line">Perlu tindakan</x-admin::badge>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Versi kartu untuk <sm: judul + mulai + 4 cek + status. --}}
                    <ul class="divide-y divide-line sm:hidden">
                        @foreach ($kesiapan as $jadwal)
                            <li class="px-4 py-3.5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('cbt.admin.jadwal', ['q' => $jadwal->token]) }}"
                                           class="inline-block truncate text-sm font-bold text-ink-strong no-underline">
                                            {{ $jadwal->title }}
                                        </a>
                                        <p class="m-0 mt-0.5 font-mono text-[0.72rem] text-ink-muted">
                                            {{ $jadwal->start_time?->format('d M H:i') ?? '-' }}
                                        </p>
                                    </div>
                                    @if ($jadwal->siap)
                                        <x-admin::badge variant="success" icon="ri ri-check-double-line">Siap</x-admin::badge>
                                    @else
                                        <x-admin::badge variant="warning" icon="ri ri-tools-line">Perlu tindakan</x-admin::badge>
                                    @endif
                                </div>
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    @if ($jadwal->cek_soal > 0)
                                        <x-admin::badge variant="success" icon="ri ri-checkbox-circle-fill">{{ $jadwal->cek_soal }} butir</x-admin::badge>
                                    @else
                                        <x-admin::badge variant="danger" icon="ri ri-error-warning-fill">Soal kosong</x-admin::badge>
                                    @endif
                                    <x-admin::badge :variant="$jadwal->cek_pembagian ? 'success' : 'danger'" :icon="$jadwal->cek_pembagian ? 'ri ri-checkbox-circle-fill' : 'ri ri-error-warning-fill'">{{ $jadwal->cek_pembagian ? 'Ruang/sesi dibagi' : 'Belum dibagi' }}</x-admin::badge>
                                    <x-admin::badge :variant="$jadwal->cek_pengawas ? 'success' : 'danger'" :icon="$jadwal->cek_pengawas ? 'ri ri-checkbox-circle-fill' : 'ri ri-error-warning-fill'">{{ $jadwal->cek_pengawas ? 'Pengawas ada' : 'Pengawas belum' }}</x-admin::badge>
                                    @if (! $jadwal->require_token)
                                        <x-admin::badge variant="secondary">Token tidak wajib</x-admin::badge>
                                    @elseif ($jadwal->cek_token)
                                        <x-admin::badge variant="success" class="font-mono">{{ $jadwal->token }}</x-admin::badge>
                                    @else
                                        <x-admin::badge variant="danger" icon="ri ri-error-warning-fill">Token kosong</x-admin::badge>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-admin::card>
        </div>

        {{-- ══ Verifikasi Laporan (khusus panitia, §7.4) ══════════════════ --}}
        {{-- "Laporan siap" = jadwal sudah berakhir dan semua attempt
             completed; attempt non-completed berarti nilai belum final. --}}
        @if ($verifikasiLaporan->isNotEmpty())
            <div class="col-span-12 fade-in-up">
                <x-admin::card title="Verifikasi Laporan" icon="ri ri-file-chart-line" subtitle="Jadwal selesai — kesiapan laporan nilai" shadow padding="p-0" class="overflow-hidden">
                    <ul class="divide-y divide-line">
                        @foreach ($verifikasiLaporan as $laporan)
                            <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-bold text-ink-strong">{{ $laporan['judul'] }}</span>
                                    <span class="block text-xs text-ink-muted">
                                        Selesai {{ $laporan['selesai'] }} · {{ $laporan['total'] }} attempt
                                        @if ($laporan['total'] - $laporan['belum'] > 0) · {{ $laporan['total'] - $laporan['belum'] }} dinilai @endif
                                    </span>
                                </span>
                                @if ($laporan['siap'])
                                    <x-admin::badge variant="success" icon="ri ri-checkbox-circle-fill">Laporan siap</x-admin::badge>
                                @else
                                    <x-admin::badge variant="warning" icon="ri ri-time-line">{{ $laporan['belum'] }} belum selesai</x-admin::badge>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-admin::card>
            </div>
        @endif
    @endif

    @if ($peran === 'pengawas')
        {{-- ══ Zona pengawasan (khusus pengawas) ══════════════════════════ --}}
        {{-- Hanya jadwal, ruang, dan sesi pada ProctorScope. Angka di sini
             mengikuti batas yang sama dengan halaman monitoring. --}}
        <div class="col-span-12 fade-in-up">
            <x-admin::card title="Zona Pengawasan" icon="ri ri-eye-line" shadow padding="p-0" class="overflow-hidden">
                <x-slot:actions>
                    <x-admin::button variant="outline" size="sm" icon="ri ri-book-open-line" href="{{ route('cbt.panduan.pengawas') }}">Panduan Pengawasan</x-admin::button>
                </x-slot:actions>

                <div class="border-b border-line bg-surface-muted px-5 py-3">
                    <p class="m-0 text-xs sm:text-[0.82rem] text-ink-muted">
                        {{ $pengawasan->count() }} jadwal dalam penugasan Anda · {{ $pengawasanTerdaftar }} peserta terdaftar · {{ $pengawasanBerjalan }} sedang mengerjakan
                    </p>
                </div>

                @if ($pengawasan->isEmpty())
                    <div class="px-4 py-8">
                        <x-admin::empty-state icon="ri ri-user-follow-line" title="Belum Ada Penugasan Pengawasan" text="Hubungi panitia untuk pembagian ruang dan sesi ujian." size="sm" />
                    </div>
                @else
                    <div class="divide-y divide-line">
                        @foreach ($pengawasan as $baris)
                            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-surface-muted">
                                <div class="min-w-0 flex-1">
                                    <p class="m-0 truncate text-sm font-bold text-ink-strong">{{ $baris['judul'] }}</p>
                                    <p class="m-0 mt-0.5 text-xs text-ink-muted">
                                        {{ $baris['mulai'] }} · {{ $baris['ruang'] }} ruang/sesi · {{ $baris['terdaftar'] }} terdaftar · {{ $baris['berjalan'] }} berjalan · {{ $baris['belum'] }} belum mulai
                                    </p>
                                </div>
                                <x-admin::button variant="primary" size="sm" icon="ri ri-computer-line" href="{{ $baris['url'] }}">Pantau</x-admin::button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-admin::card>
        </div>
    @endif

    {{-- ══ Jadwal ujian terkini ═══════════════════════════════════════════ --}}
    {{-- Jadwal tampil penuh untuk semua peran — tabel 6 kolom butuh lebar;
         antrean review admin turun ke barisnya sendiri di bawah. --}}
    <div class="col-span-12 fade-in-up">
        <x-admin::card title="Jadwal Ujian Terkini" icon="ri ri-calendar-2-line" shadow padding="p-0" class="overflow-hidden h-full">
            <x-slot:actions>
                <x-admin::button variant="outline" size="sm" icon="ri ri-list-unordered" href="{{ route('cbt.admin.jadwal') }}">Lihat Semua</x-admin::button>
            </x-slot:actions>

            @if ($recentSchedules && $recentSchedules->isNotEmpty())
                {{-- L9: tabel ≥sm, kartu ringkas <sm — 6 kolom tidak terbaca
                     di perangkat lapangan. --}}
                <div class="hidden overflow-x-auto sm:block">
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
                                        {{-- data-attempts diekspos agar test bisa
                                             memastikan angka mengikuti skop peran. --}}
                                        <span class="font-mono text-xs font-bold text-ink-strong" data-attempts="{{ $schedule->attempts_count ?? 0 }}">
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
                                                // Semua peran menerima konteks jadwal yang diklik:
                                                // admin punya layar monitoring khusus, peran lain
                                                // memakai status index yang juga menerima
                                                // schedule_id (tetap tersaring ProctorScope).
                                                $pantauUrl = $peran === 'admin'
                                                    ? route('cbt.admin.pengawas', ['schedule_id' => $schedule->id])
                                                    : route('cbt.status.index', ['schedule_id' => $schedule->id]);
                                            @endphp
                                            <x-admin::button variant="primary" size="xs" class="min-h-11" icon="ri ri-computer-line" href="{{ $pantauUrl }}" title="Pantau ujian {{ $schedule->title }}" aria-label="Pantau ujian {{ $schedule->title }}">
                                                Pantau
                                            </x-admin::button>
                                            @if ($schedule->token)
                                                <button type="button"
                                                        class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-line-strong bg-surface text-xs text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                                        data-copy-token="{{ $schedule->token }}"
                                                        title="Salin token {{ $schedule->token }}"
                                                        aria-label="Salin token {{ $schedule->token }}">
                                                    <i class="ri ri-clipboard-line" aria-hidden="true"></i>
                                                </button>
                                            @endif
                                            <a href="{{ route('cbt.admin.jadwal', ['q' => $schedule->token]) }}"
                                               class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9] size-11!"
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

                {{-- Versi kartu untuk <sm: informasi yang sama, aksi tetap 44px. --}}
                <ul class="divide-y divide-line sm:hidden">
                    @foreach ($recentSchedules as $schedule)
                        @php
                            $sedangBerlangsung = $schedule->status === 'active'
                                && $schedule->start_time?->isPast()
                                && $schedule->end_time?->isFuture();
                            $pantauUrl = $peran === 'admin'
                                ? route('cbt.admin.pengawas', ['schedule_id' => $schedule->id])
                                : route('cbt.status.index', ['schedule_id' => $schedule->id]);
                        @endphp
                        <li class="px-4 py-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('cbt.admin.jadwal', ['q' => $schedule->token]) }}"
                                       class="inline-block truncate text-sm font-bold text-ink-strong no-underline">
                                        {{ $schedule->title }}
                                    </a>
                                    <p class="m-0 mt-0.5 truncate text-xs text-ink-muted">
                                        {{ $schedule->questionBank?->name ?? 'Tanpa bank soal' }} ·
                                        {{ $schedule->start_time?->format('d M H:i') }}–{{ $schedule->end_time?->format('H:i') }} ·
                                        <span data-attempts="{{ $schedule->attempts_count ?? 0 }}">{{ number_format($schedule->attempts_count ?? 0) }} peserta</span>
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    @if ($sedangBerlangsung)
                                        <x-admin::badge variant="success" icon="ri ri-map-pin-2-line">Berlangsung</x-admin::badge>
                                    @elseif ($schedule->status === 'active')
                                        <x-admin::badge variant="success" icon="ri ri-checkbox-circle-fill">Aktif</x-admin::badge>
                                    @elseif ($schedule->status === 'draft')
                                        <x-admin::badge variant="secondary" icon="ri ri-pause-circle-fill">Draft</x-admin::badge>
                                    @elseif ($schedule->status === 'archived')
                                        <x-admin::badge variant="warning" icon="ri ri-archive-fill">Arsip</x-admin::badge>
                                    @else
                                        <x-admin::badge variant="danger" icon="ri ri-close-circle-fill">Selesai</x-admin::badge>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                @if ($schedule->token)
                                    <x-admin::badge variant="primary" class="font-mono">{{ $schedule->token }}</x-admin::badge>
                                @endif
                                <span class="flex-1"></span>
                                <x-admin::button variant="primary" size="xs" class="min-h-11" icon="ri ri-computer-line" href="{{ $pantauUrl }}" aria-label="Pantau ujian {{ $schedule->title }}">Pantau</x-admin::button>
                                @if ($schedule->token)
                                    <button type="button"
                                            class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-line-strong bg-surface text-xs text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                            data-copy-token="{{ $schedule->token }}"
                                            title="Salin token {{ $schedule->token }}"
                                            aria-label="Salin token {{ $schedule->token }}">
                                        <i class="ri ri-clipboard-line" aria-hidden="true"></i>
                                    </button>
                                @endif
                                <a href="{{ route('cbt.admin.jadwal', ['q' => $schedule->token]) }}"
                                   class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9] size-11!"
                                   title="Detail dan edit {{ $schedule->title }}"
                                   aria-label="Detail dan edit {{ $schedule->title }}">
                                    <i class="ri ri-edit-line" aria-hidden="true"></i>
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="py-10 px-4">
                    @php
                        // Empty state mengikuti kemampuan peran: guru dan pengawas
                        // tidak bisa membuat jadwal, dan untuk pengawas "kosong"
                        // berarti belum ada penugasan — bukan sekolah belum punya jadwal.
                        [$judulKosong, $teksKosong, $labelKosong, $urlKosong, $varianKosong, $ikonKosong] = match ($peran) {
                            'guru' => ['Belum Ada Jadwal Ujian', 'Belum ada jadwal ujian pada bank soal yang Anda ampu.', 'Lihat Jadwal', route('cbt.admin.jadwal'), 'outline', 'ri ri-calendar-line'],
                            'pengawas' => ['Belum Ada Penugasan', 'Anda belum ditugaskan pada ruang dan sesi ujian mana pun.', 'Buka Monitoring', route('cbt.status.index'), 'outline', 'ri ri-computer-line'],
                            default => ['Belum Ada Jadwal Ujian', 'Buat jadwal pertama untuk memulai ujian.', 'Kelola Jadwal Ujian', route('cbt.admin.jadwal'), 'primary', 'ri ri-add-line'],
                        };
                    @endphp
                    <x-admin::empty-state icon="ri ri-calendar-close-line" :title="$judulKosong" :text="$teksKosong" size="sm">
                        <x-slot:action>
                            <x-admin::button :variant="$varianKosong" size="sm" :icon="$ikonKosong" :href="$urlKosong">{{ $labelKosong }}</x-admin::button>
                        </x-slot:action>
                    </x-admin::empty-state>
                </div>
            @endif
        </x-admin::card>
    </div>

    @if ($peran === 'admin' && ($antreanReview ?? collect())->isNotEmpty())
        {{-- ══ Antrean review kartu soal (khusus admin, §7.2) ═════════════ --}}
        {{-- Jadwal sudah full-width, jadi antrean ikut full-width di baris
             berikutnya — 5/12 akan menggantung dengan 7 kolom kosong. --}}
        <div class="col-span-12 fade-in-up">
            <x-admin::card title="Antrean Review Kartu Soal" icon="ri ri-inbox-archive-line" class="h-full flex flex-col overflow-hidden" shadow padding="p-0">
                <x-slot:actions>
                    <x-admin::button variant="outline" size="sm" icon="ri ri-list-unordered" href="{{ route('cbt.kartu_soal.index') }}">Lihat Semua</x-admin::button>
                </x-slot:actions>

                <div class="flex-1 divide-y divide-line">
                    @foreach ($antreanReview as $kartu)
                        <a href="{{ route('cbt.kartu_soal.index') }}" class="flex items-start gap-3 px-5 py-3 transition hover:bg-surface-muted no-underline">
                            <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-lg bg-primary-500/15 text-primary-600 dark:text-primary-400"><i class="ri ri-stack-line" aria-hidden="true"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-bold text-ink-strong">{{ \Illuminate\Support\Str::limit($kartu->judul, 60) }}</span>
                                <span class="mt-0.5 block text-xs text-ink-muted">{{ $kartu->creator?->name ?? 'Tidak diketahui' }} · {{ $kartu->created_at?->diffForHumans() ?? '' }}</span>
                            </span>
                            <i class="ri ri-arrow-right-s-line mt-1 shrink-0 text-ink-muted" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </div>
            </x-admin::card>
        </div>
    @endif

    {{-- ══ Log aktivitas & pengumuman ═════════════════════════════════════ --}}
    @if ($bolehLihatLog)
        <div class="col-span-12 md:col-span-6 lg:col-span-7 fade-in-up">
            <x-admin::card title="Log Aktivitas Terkini" icon="ri ri-history-line" class="h-full flex flex-col overflow-hidden" shadow padding="p-0">
                <x-slot:actions>
                    <x-admin::button variant="outline" size="sm" icon="ri ri-list-unordered" href="{{ route('cbt.admin.logs.index') }}">Lihat Semua</x-admin::button>
                </x-slot:actions>

                <div class="flex-1">
                    @if ($recentLogs->isEmpty())
                        <x-admin::empty-state icon="ri-history-line" title="Belum Ada Aktivitas" text="Belum ada rekaman aktivitas yang tercatat." size="sm" />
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
                                    <x-admin::badge variant="info" size="xs">{{ $tujuan }}</x-admin::badge>
                                    <span class="text-[0.68rem] text-ink-muted">
                                        {{ $post->created_at?->diffForHumans() ?? '' }}
                                    </span>
                                </div>

                                <a href="{{ route('cbt.pengumuman.show', $post->id) }}"
                                   class="mt-1.5 mb-0 block text-sm font-semibold leading-snug text-ink-strong line-clamp-2 no-underline transition hover:text-primary-600 dark:hover:text-primary-400">
                                    {{ \Illuminate\Support\Str::limit($post->body, 120) }}
                                </a>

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

    // ── Aksi darurat pengawas (§7.5) ──────────────────────────────────────
    // POST ke endpoint proctor yang sama dengan monitoring — scope
    // ProctorScope tetap ditegakkan di server. Alasan wajib (server-side
    // validation), diambil lewat prompt agar jejak audit terisi.
    var petaAksi = {
        unblock: @json(route('cbt.proctor.unblock', ['attemptId' => '__ID__'])),
        force_finish: @json(route('cbt.proctor.force_finish', ['attemptId' => '__ID__']))
    };
    var labelAksi = { unblock: 'Buka kunci', force_finish: 'Paksa selesai' };

    document.querySelectorAll('[data-proctor-action]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var aksi = tombol.getAttribute('data-proctor-action');
            var id = tombol.getAttribute('data-attempt-id');
            var siswa = tombol.getAttribute('data-siswa') || 'peserta';
            var alasan = window.prompt('Alasan ' + (labelAksi[aksi] || aksi) + ' untuk ' + siswa + ':');
            if (alasan === null) { return; }
            alasan = alasan.trim();
            if (alasan === '') {
                if (typeof window.cbtToast === 'function') window.cbtToast('warning', 'Alasan wajib diisi.');
                return;
            }

            tombol.disabled = true;
            fetch(petaAksi[aksi].replace('__ID__', id), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ reason: alasan })
            }).then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
              .then(function (hasil) {
                  if (hasil.ok && hasil.data && hasil.data.success) {
                      if (typeof window.cbtToast === 'function') window.cbtToast('success', hasil.data.message || 'Tindakan tercatat.');
                      setTimeout(function () { window.location.reload(); }, 800);
                  } else {
                      tombol.disabled = false;
                      var pesan = (hasil.data && (hasil.data.message || hasil.data.error)) || 'Tindakan gagal.';
                      if (typeof window.cbtToast === 'function') window.cbtToast('danger', pesan);
                  }
              }).catch(function () {
                  tombol.disabled = false;
                  if (typeof window.cbtToast === 'function') window.cbtToast('danger', 'Gagal terhubung ke server.');
              });
        });
    });
})();
</script>
@endpush
