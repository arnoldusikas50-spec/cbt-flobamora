@extends('layouts.cbt_admin')

@section('title', 'Manajemen Bank Soal')
@section('page-title', 'Manajemen Bank Soal')
@section('page-icon', 'ri-folder-open-line')
@section('page-subtitle', 'Kelola paket bank soal, distribusi butir soal, dan komposisi kisi-kisi')

@section('content')
<div class="fade-in-up" x-data="bankSoalPage()">

{{-- ── 1. Kartu hitung mundur batas pengisian soal ─────────────────────────── --}}
@php
    // Sumber: app_settings.ba_waktu (kolom `setting` CI4). Tanpa kolom ini kartu
    // tidak pernah tampil, dan gerbang tulis guru tidak punya batas yang dibaca server.
    $infoDeadline = $setting->infoDeadlineBankSoal();
    $deadlineDate = $infoDeadline['deadline_waktu'];
    $hasDeadline  = $infoDeadline['has_deadline'];
    $isExpired    = $infoDeadline['is_expired'];
    $levelKepala  = $isExpired ? 'is-expired' : match ($infoDeadline['warning_level']) {
        'danger' => 'is-danger',
        'warning' => 'is-warning',
        default => '',
    };

    // Nada bilah kepala: kelas Tailwind ditukar oleh skrip hitung mundur, jadi
    // tidak ada satu pun aturan CSS khusus halaman yang perlu dirawat.
    $nadaKepala = $isExpired ? 'habis' : match ($infoDeadline['warning_level']) {
        'danger' => 'bahaya',
        'warning' => 'waspada',
        default => 'tenang',
    };
    $kelasNada = [
        'tenang'  => 'bg-gradient-to-r from-primary-600 to-primary-700 text-white',
        'bahaya'  => 'bg-gradient-to-r from-orange-500 to-orange-600 text-white',
        'waspada' => 'bg-gradient-to-r from-amber-400 to-amber-500 text-amber-950',
        'habis'   => 'bg-gradient-to-r from-red-600 to-red-700 text-white',
    ];
@endphp
@if($hasDeadline)
<x-admin::card class="mb-4 overflow-hidden" id="card-countdown" data-deadline="{{ $setting->deadlineBankSoal()?->utc()->toIso8601String() }}" padding="p-0">
    <div class="deadline-header {{ $levelKepala }} {{ $kelasNada[$nadaKepala] }} flex flex-col gap-3 px-4 py-3 md:flex-row md:items-center md:justify-between"
         id="deadline-header-bar">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xs">
                <i class="ri {{ $isExpired ? 'ri-lock-fill' : 'ri-time-fill' }} text-lg" aria-hidden="true"></i>
            </span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[0.65rem] font-bold uppercase tracking-wider opacity-90">Deadline Pengisian Soal</span>
                    <span class="text-xs font-bold" id="deadline-text">
                        {{ \Carbon\Carbon::parse($deadlineDate)->isoFormat('dddd, D MMMM Y HH:mm') }}
                    </span>
                </div>
                <div class="mt-0.5 text-[0.72rem] opacity-90" id="deadline-alert-msg" role="status">
                    <span id="deadline-alert-text">
                        @if ($isExpired)
                            Waktu habis — pengisian butir soal ditutup otomatis. Hubungi panitia untuk perpanjangan.
                        @elseif ($infoDeadline['warning_level'] === 'danger')
                            Segera finalisasi soal Anda!
                        @elseif ($infoDeadline['warning_level'] === 'warning')
                            Kurang dari 3 hari lagi. Selesaikan dan finalisasi soal Anda.
                        @else
                            Selesaikan dan finalisasi butir soal sebelum batas waktu panitia.
                        @endif
                    </span>
                </div>
            </div>
        </div>

        <div class="shrink-0">
            <div id="countdown-container" @class(['hidden' => $isExpired])>
                <div class="flex items-center gap-1.5">
                    <div class="min-w-[2.9rem] rounded-lg bg-white/15 px-2 py-1 text-center backdrop-blur-xs">
                        <span class="block text-base font-black leading-none tracking-tight" id="days">00</span>
                        <span class="mt-0.5 block text-[0.55rem] font-bold uppercase tracking-wider opacity-85">Hari</span>
                    </div>
                    <span class="text-sm font-bold opacity-60" aria-hidden="true">:</span>
                    <div class="min-w-[2.9rem] rounded-lg bg-white/15 px-2 py-1 text-center backdrop-blur-xs">
                        <span class="block text-base font-black leading-none tracking-tight" id="hours">00</span>
                        <span class="mt-0.5 block text-[0.55rem] font-bold uppercase tracking-wider opacity-85">Jam</span>
                    </div>
                    <span class="text-sm font-bold opacity-60" aria-hidden="true">:</span>
                    <div class="min-w-[2.9rem] rounded-lg bg-white/15 px-2 py-1 text-center backdrop-blur-xs">
                        <span class="block text-base font-black leading-none tracking-tight" id="minutes">00</span>
                        <span class="mt-0.5 block text-[0.55rem] font-bold uppercase tracking-wider opacity-85">Mnt</span>
                    </div>
                    <span class="text-sm font-bold opacity-60" aria-hidden="true">:</span>
                    <div class="min-w-[2.9rem] rounded-lg bg-white/20 px-2 py-1 text-center backdrop-blur-xs">
                        <span class="block text-base font-black leading-none tracking-tight" id="seconds">00</span>
                        <span class="mt-0.5 block text-[0.55rem] font-bold uppercase tracking-wider opacity-85">Dtk</span>
                    </div>
                </div>
            </div>

            <div id="expired-container" class="rounded-lg bg-white/20 px-3 py-1.5 text-xs font-bold {{ $isExpired ? '' : 'hidden' }}">
                <i class="ri ri-lock-fill me-1" aria-hidden="true"></i>Waktu Telah Habis
            </div>
        </div>
    </div>

    <div class="h-1 w-full bg-slate-100 dark:bg-slate-800">
        <div id="deadline-progress" class="h-1 transition-all duration-300 {{ $isExpired ? 'bg-rose-600' : 'bg-primary-600' }}" style="width: 100%"></div>
    </div>
</x-admin::card>
@endif

{{-- ── 2. Kartu Utama: Bilah Alat, Filter & Daftar Bank Soal ──────────────── --}}
<x-admin::card class="mb-5 overflow-hidden" padding="p-0">
    {{-- Toolbar atas: legenda status & aksi utama --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-surface-muted/40 px-4 py-2.5">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[0.72rem] text-ink-muted">
            <span class="inline-flex items-center gap-1 font-bold uppercase tracking-wider text-ink-strong">
                <i class="ri ri-palette-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i> Status
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-xs bg-slate-400" aria-hidden="true"></span> Tidak Digunakan
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-xs bg-primary-600" aria-hidden="true"></span> Terjadwal
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-xs bg-rose-500" aria-hidden="true"></span> Ujian Aktif
            </span>
        </div>

        <div class="ms-auto flex flex-wrap items-center gap-2">
            <x-admin::button variant="ghost" size="sm" icon="ri ri-refresh-line" onclick="location.reload()">Reload</x-admin::button>
            <x-admin::button variant="primary" size="sm" icon="ri ri-add-line" href="{{ route('cbt.question_banks.create') }}">Tambah Bank</x-admin::button>
            <x-admin::button variant="success" size="sm" icon="ri ri-file-copy-line" @click="copyModalOpen = true">Copy</x-admin::button>
            <x-admin::button variant="info" size="sm" icon="ri ri-file-zip-line" @click="restoreModalOpen = true">Restore</x-admin::button>
        </div>
    </div>

    {{-- Bar filter & aksi massal --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-line bg-surface px-4 py-2.5">
        <form method="GET" action="{{ route('cbt.admin.bank_soal') }}" id="filterForm"
              class="flex w-full flex-wrap items-center justify-between gap-2.5">

            <div class="flex flex-wrap items-center gap-2">
                <span class="me-1 inline-flex items-center text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    <i class="ri ri-filter-fill me-1 text-primary-600 dark:text-primary-400" aria-hidden="true"></i>Filter
                </span>

                <label class="sr-only" for="filter_type">Kategori filter</label>
                <select name="filter_type" id="filter_type" x-model="filterType"
                        class="rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-7 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 w-auto min-w-[9rem]">
                    <option value="all">Semua Kategori</option>
                    <option value="guru">Per Guru Pengampu</option>
                    <option value="mapel">Per Mata Pelajaran</option>
                    <option value="level">Per Tingkat Kelas</option>
                    <option value="subtes">Per Sub-tes</option>
                    <option value="jenis">Per Jenis Ujian</option>
                    <option value="kategori">Per Kategori Bank</option>
                </select>

                {{-- Filter yang tersembunyi ikut disabled: tanpa ini nilainya masih ikut
                     terkirim dan hasil daftar terfilter oleh kriteria yang tidak terlihat. --}}
                <div x-show="filterType === 'guru'" x-cloak>
                    <label class="sr-only" for="filter_guru">Filter guru pengampu</label>
                    <select name="guru" id="filter_guru" :disabled="filterType !== 'guru'"
                            onchange="this.form.submit()" class="rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-7 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 w-auto min-w-[10.5rem]">
                        <option value="">— Pilih Guru —</option>
                        @foreach ($teachers ?? [] as $t)
                            <option value="{{ $t->id }}" {{ request('guru') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="filterType === 'mapel'" x-cloak>
                    <label class="sr-only" for="filter_mapel">Filter mata pelajaran</label>
                    <select name="mapel" id="filter_mapel" :disabled="filterType !== 'mapel'"
                            onchange="this.form.submit()" class="rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-7 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 w-auto min-w-[10.5rem]">
                        <option value="">— Pilih Mapel —</option>
                        @foreach ($subjects ?? [] as $s)
                            <option value="{{ $s->id }}" {{ request('mapel') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="filterType === 'level'" x-cloak>
                    <label class="sr-only" for="filter_level">Filter tingkat kelas</label>
                    <select name="level" id="filter_level" :disabled="filterType !== 'level'"
                            onchange="this.form.submit()" class="rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-7 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 w-auto min-w-[8rem]">
                        <option value="">— Pilih Level —</option>
                        @foreach ($levels ?? ['10', '11', '12'] as $l)
                            <option value="{{ $l }}" {{ request('level') == $l ? 'selected' : '' }}>Kelas {{ $l }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="filterType === 'subtes'" x-cloak>
                    <label class="sr-only" for="filter_subtes">Filter sub-tes</label>
                    <select name="subtes" id="filter_subtes" :disabled="filterType !== 'subtes'"
                            onchange="this.form.submit()" class="rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-7 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 w-auto min-w-[11.5rem]">
                        <option value="">— Pilih Sub-tes —</option>
                        @foreach (\App\Models\QuestionBank::subtesOptionGroups() as $groupLabel => $groupItems)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach ($groupItems as $code => $label)
                                    <option value="{{ $code }}" {{ request('subtes') == $code ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div x-show="filterType === 'jenis'" x-cloak>
                    <label class="sr-only" for="filter_jenis">Filter jenis ujian</label>
                    <select name="jenis" id="filter_jenis" :disabled="filterType !== 'jenis'"
                            onchange="this.form.submit()" class="rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-7 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 w-auto min-w-[12rem]">
                        <option value="">— Pilih Jenis Ujian —</option>
                        @foreach ($examTypes ?? [] as $et)
                            <option value="{{ $et->id }}" {{ request('jenis') == $et->id ? 'selected' : '' }}>{{ $et->optionLabel() }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="filterType === 'kategori'" x-cloak>
                    <label class="sr-only" for="filter_kategori">Filter kategori bank</label>
                    <select name="kategori" id="filter_kategori" :disabled="filterType !== 'kategori'"
                            onchange="this.form.submit()" class="rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-7 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 w-auto min-w-[12rem]">
                        <option value="">— Pilih Kategori Bank —</option>
                        @foreach (\App\Support\SurveiDimensi::kategoriOptions() as $kodeKat => $labelKat)
                            <option value="{{ $kodeKat }}" {{ request('kategori') === $kodeKat ? 'selected' : '' }}>{{ $labelKat }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="relative">
                    <label class="sr-only" for="filter_search">Cari kode atau nama bank soal</label>
                    <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500" aria-hidden="true"></i>
                    <input type="text" name="search" id="filter_search" value="{{ request('search') }}"
                           placeholder="Cari kode atau nama..."
                           class="w-52 rounded-lg border border-line bg-surface py-1.5 pl-8 pr-2.5 text-xs text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                </div>

                <x-admin::button variant="primary" size="sm" icon="ri ri-filter-3-line" type="submit">Terapkan</x-admin::button>
                @if (request()->anyFilled(['search', 'level', 'guru', 'mapel', 'subtes', 'jenis', 'kategori']))
                    <x-admin::button variant="secondary" size="sm" icon="ri ri-close-circle-line" href="{{ route('cbt.admin.bank_soal') }}" title="Reset filter">Reset</x-admin::button>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <x-admin::button variant="danger" size="sm" icon="ri ri-delete-bin-fill" x-bind:disabled="selectedBanks.length === 0" x-bind:class="selectedBanks.length === 0 ? 'cursor-not-allowed opacity-50' : ''" @click="bulkDeleteAction()">Hapus Terpilih (<span x-text="selectedBanks.length"></span>)</x-admin::button>
            </div>
        </form>
    </div>

    {{-- ── 4. Daftar bank soal (tabel) ─────────────────────────────────────── --}}
    <div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead class="sticky top-0 z-10">
                    <tr class="border-b border-line bg-surface-muted text-[0.68rem] font-bold uppercase tracking-wider text-ink-muted">
                        <th scope="col" class="w-10 px-3 py-2.5 text-center">No.</th>
                        <th scope="col" class="px-3 py-2.5 text-left">Kode &amp; Nama Bank</th>
                        <th scope="col" class="px-3 py-2.5 text-left">Mata Pelajaran / Guru</th>
                        <th scope="col" class="px-3 py-2.5 text-left">Kelas</th>
                        <th scope="col" class="w-16 px-3 py-2.5 text-center">KKM</th>
                        <th scope="col" class="w-28 px-3 py-2.5 text-center">Status</th>
                        <th scope="col" class="w-36 px-3 py-2.5 text-center">Aksi</th>
                        <th scope="col" class="w-10 px-3 py-2.5 text-center">
                            <input type="checkbox" class="check-all h-4 w-4 cursor-pointer rounded border-line align-middle accent-primary-600 dark:border-slate-600"
                                   :checked="selectAll"
                                   @change="toggleSelectAll($event.target.checked)" aria-label="Pilih semua bank soal">
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line dark:divide-slate-800">
                    @forelse ($banks as $idx => $bank)
                        @php
                            $adaAktif   = $bank->examSchedules->where('status', 'active')->count() > 0;
                            $adaJadwal  = $bank->examSchedules->count() > 0;
                            $borderKiri = $adaAktif ? 'border-l-2 border-l-rose-500' : ($adaJadwal ? 'border-l-2 border-l-primary-600' : 'border-l-2 border-l-transparent');
                            $warnaTitik = $adaAktif ? 'bg-rose-500' : ($adaJadwal ? 'bg-primary-600' : 'bg-slate-400');
                            $judulTitik = $adaAktif ? 'Sedang dipakai siswa (Ujian Aktif)' : ($adaJadwal ? 'Digunakan dalam jadwal terdaftar' : 'Belum digunakan dalam jadwal');

                            $targetButir = $bank->getTotalTargetCount();
                            $butirNyata  = $bank->questions_count;
                            $persen      = $targetButir > 0 ? min(100, round(($butirNyata / $targetButir) * 100)) : 100;
                            $warnaBar    = $persen < 40 ? 'bg-rose-500' : ($persen < 80 ? 'bg-amber-500' : 'bg-emerald-500');

                            $kelasTerpilih = is_array($bank->classrooms_scope) ? $bank->classrooms_scope : [];
                        @endphp
                        <tr class="transition-colors hover:bg-surface-muted/60 {{ $borderKiri }}">
                            <td class="px-3 py-2.5 text-center font-semibold text-ink-muted">{{ $banks->firstItem() + $idx }}</td>

                            <td class="px-3 py-2.5">
                                <div class="flex items-start gap-2">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-xs {{ $warnaTitik }}" title="{{ $judulTitik }}" aria-hidden="true"></span>
                                    <div class="min-w-0">
                                        <a href="{{ route('cbt.question_banks.detail', $bank->id) }}" class="font-mono text-xs font-bold leading-tight text-primary-700 hover:underline dark:text-primary-400">{{ $bank->code }}</a>
                                        @if ($bank->name && $bank->name !== $bank->code)
                                            <div class="mt-0.5 text-[0.72rem] font-medium text-ink-strong">{{ $bank->name }}</div>
                                        @endif

                                        @if ($targetButir > 0)
                                            <div class="mt-1.5 flex items-center gap-2">
                                                <span class="h-1.5 w-24 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                                    <span class="block h-1.5 rounded-full transition-all {{ $warnaBar }}" style="width: {{ $persen }}%"></span>
                                                </span>
                                                <span class="shrink-0 text-[0.65rem] font-semibold text-ink-muted">{{ $butirNyata }}/{{ $targetButir }} ({{ $persen }}%)</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="px-3 py-2.5">
                                <div class="text-xs font-semibold text-ink-strong leading-snug">{{ $bank->subject?->name ?? '—' }}</div>
                                <div class="mt-0.5 flex items-center gap-1 text-[0.7rem] text-ink-muted">
                                    <i class="ri ri-user-line" aria-hidden="true"></i>
                                    <span class="truncate">{{ $bank->teacher?->name ?? 'Admin / Umum' }}</span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[0.68rem]">
                                    @if ($bank->examType)
                                        <span class="inline-flex items-center rounded bg-primary-500/10 px-1.5 py-0.5 font-mono font-semibold text-primary-700 dark:text-primary-400" title="{{ $bank->examType->name }}">{{ $bank->examType->code }}</span>
                                    @endif
                                    @if ($bank->soal_agama)
                                        <span class="font-medium text-emerald-700 dark:text-emerald-400">{{ $bank->soal_agama }}</span>
                                    @else
                                        <span class="text-ink-muted">Umum</span>
                                    @endif
                                    @if ($bank->isSurvey())
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-500/25 dark:text-emerald-300">
                                            <i class="ri ri-survey-line" aria-hidden="true"></i>{{ $bank->kategori_bank === 'sulingjar' ? 'Sulingjar' : 'Survei Karakter' }}
                                        </span>
                                    @endif
                                    @if ($bank->subtes_code && $bank->subtes_code !== 'GENERAL')
                                        <span class="inline-flex items-center rounded bg-surface-muted px-1.5 py-0.5 font-mono font-semibold text-ink-strong">{{ $bank->subtes_code }}</span>
                                    @endif
                                    @if ($bank->kartuSoal)
                                        <a href="{{ route('cbt.kartu_soal.show', ['id' => $bank->kartuSoal->id, 'view' => 'html']) }}"
                                           title="Buka Kisi-kisi: {{ $bank->kartuSoal->judul }}"
                                           class="inline-flex max-w-full items-center gap-1 truncate text-ink-muted hover:text-primary-600 hover:underline dark:hover:text-primary-400">
                                            <i class="ri ri-bank-card-line shrink-0" aria-hidden="true"></i>
                                            <span class="truncate">{{ $bank->kartuSoal->judul }}</span>
                                        </a>
                                    @endif
                                </div>
                            </td>

                            <td class="px-3 py-2.5">
                                @if ($bank->isSurvey())
                                    <x-admin::badge variant="success" size="xs">Semua Siswa</x-admin::badge>
                                @elseif (!empty($kelasTerpilih))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($classrooms->whereIn('id', $kelasTerpilih) as $cls)
                                            <x-admin::badge variant="primary" size="xs">{{ $cls->name }}</x-admin::badge>
                                        @endforeach
                                    </div>
                                @else
                                    <x-admin::badge variant="secondary" size="xs">Level {{ $bank->level ?? 'Semua' }}</x-admin::badge>
                                @endif
                            </td>

                            <td class="px-3 py-2.5 text-center text-xs font-bold text-ink-strong">
                                @if ($bank->isSurvey())
                                    <span class="text-[11px] font-medium text-ink-muted" title="Survei reflektif tidak memakai KKM">—</span>
                                @else
                                    {{ $bank->kkm ?? 75 }}
                                @endif
                            </td>

                            <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                <x-admin::badge :variant="$bank->status_soal == 1 ? 'success' : 'secondary'" size="xs">
                                    {{ $bank->status_soal == 1 ? 'Selesai' : 'Belum Selesai' }}
                                </x-admin::badge>
                            </td>

                            <td class="whitespace-nowrap px-3 py-2.5 text-center">
                                <div class="inline-flex flex-nowrap items-center justify-center gap-1.5" x-data="{ menuOpen: false }">
                                    <a href="{{ route('cbt.question_banks.edit', $bank->id) }}"
                                       class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9] {{ $adaAktif ? 'pointer-events-none opacity-40' : '' }}"
                                       title="Edit konfigurasi bank soal" aria-label="Edit bank soal">
                                        <i class="ri ri-edit-line" aria-hidden="true"></i>
                                    </a>

                                    <a href="{{ route('cbt.question_banks.detail', $bank->id) }}"
                                       class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#0b5fef_22%,transparent)] bg-[color-mix(in_srgb,#0b5fef_12%,transparent)] text-[#0a53d3] hover:border-[#0a53d3] hover:bg-[#0a53d3]"
                                       title="Kelola &amp; detail butir soal" aria-label="Kelola butir soal">
                                        <i class="ri {{ $butirNyata == 0 ? 'ri-add-line' : 'ri-search-line' }}" aria-hidden="true"></i>
                                    </a>

                                    <button type="button"
                                            @click="deleteSingleBank({{ $bank->id }}, $el.dataset.name)"
                                            data-name="{{ $bank->name }}"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626] {{ $adaAktif ? 'pointer-events-none opacity-40' : '' }}"
                                            title="Hapus bank soal" aria-label="Hapus bank soal">
                                        <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                    </button>

                                    {{-- Menu lainnya (titik 3) --}}
                                    <div class="relative inline-flex">
                                        <button type="button"
                                                @click="menuOpen = !menuOpen"
                                                @click.outside="menuOpen = false"
                                                @keydown.escape.window="menuOpen = false"
                                                :aria-expanded="menuOpen"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 border-[color-mix(in_srgb,#0d9488_22%,transparent)] bg-[color-mix(in_srgb,#0d9488_12%,transparent)] text-[#0d9488] hover:border-[#0d9488] hover:bg-[#0d9488]"
                                                title="Menu lainnya" aria-label="Menu lainnya">
                                            <i class="ri ri-more-2-fill" aria-hidden="true"></i>
                                        </button>

                                        <div x-show="menuOpen" x-cloak x-transition.opacity
                                             class="absolute right-0 top-full z-30 mt-1 w-48 overflow-hidden rounded-xl border border-line-strong bg-surface p-1 text-left shadow-lg">
                                            <a href="{{ route('cbt.question_banks.questions.import', $bank->id) }}"
                                               @click="menuOpen = false"
                                               class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-ink-strong no-underline transition hover:bg-surface-muted {{ $adaAktif ? 'pointer-events-none opacity-40' : '' }}">
                                                <i class="ri ri-upload-line text-amber-600" aria-hidden="true"></i>
                                                Import Word (.docx)
                                            </a>
                                            <a href="{{ route('cbt.question_banks.export_backup', $bank->id) }}"
                                               @click="menuOpen = false"
                                               class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-ink-strong no-underline transition hover:bg-surface-muted">
                                                <i class="ri ri-file-zip-line text-sky-600" aria-hidden="true"></i>
                                                Backup JSON
                                            </a>
                                            <button type="button"
                                                    onclick="exportBankSoalToWord({{ $bank->id }})"
                                                    @click="menuOpen = false"
                                                    class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-medium text-ink-strong transition hover:bg-surface-muted">
                                                <i class="ri ri-download-line text-teal-600" aria-hidden="true"></i>
                                                Download Word (.docx)
                                            </button>
                                            <div class="my-1 border-t border-line"></div>
                                            <a href="{{ route('cbt.question_banks.cetak_naskah', $bank->id) }}"
                                               @click="menuOpen = false"
                                               class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-ink-strong no-underline transition hover:bg-surface-muted">
                                                <i class="ri ri-file-text-line text-indigo-600" aria-hidden="true"></i>
                                                Pratinjau Naskah Soal
                                            </a>
                                            <a href="{{ route('cbt.question_banks.cetak_kisi_kisi', $bank->id) }}"
                                               @click="menuOpen = false"
                                               class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-ink-strong no-underline transition hover:bg-surface-muted">
                                                <i class="ri ri-table-line text-violet-600" aria-hidden="true"></i>
                                                Pratinjau Kisi-Kisi
                                            </a>
                                            <a href="{{ route('cbt.question_banks.cetak_kartu_soal', $bank->id) }}"
                                               @click="menuOpen = false"
                                               class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-ink-strong no-underline transition hover:bg-surface-muted">
                                                <i class="ri ri-bank-card-line text-rose-600" aria-hidden="true"></i>
                                                Pratinjau Kartu Soal
                                            </a>
                                            <div class="my-1 border-t border-line"></div>
                                            <button type="button"
                                                    @click="menuOpen = false; quickCopy({{ $bank->id }})"
                                                    class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-medium text-ink-strong transition hover:bg-surface-muted">
                                                <i class="ri ri-file-copy-line text-emerald-600" aria-hidden="true"></i>
                                                Duplikasi Bank Soal
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-3 py-3 text-center">
                                <input type="checkbox" value="{{ $bank->id }}"
                                       class="check-bank-item h-[17px] w-[17px] cursor-pointer rounded border-line align-middle accent-primary-600 dark:border-slate-600"
                                       x-model="selectedBanks" aria-label="Pilih bank soal {{ $bank->code }}">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="flex flex-col items-center justify-center gap-2 px-4 py-12 text-center">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                        <i class="ri ri-folder-line text-2xl" aria-hidden="true"></i>
                                    </div>
                                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Belum ada paket bank soal yang sesuai filter pencarian.</p>
                                    <p class="text-xs text-slate-400">Silakan sesuaikan kriteria filter atau buat paket baru.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($banks->hasPages())
        <div class="border-t border-line bg-slate-50/80 px-4 py-3 text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400 flex flex-wrap items-center justify-between gap-3">
            <span>Menampilkan {{ $banks->firstItem() }} s/d {{ $banks->lastItem() }} dari {{ $banks->total() }} bank soal</span>
            <div>{{ $banks->withQueryString()->links() }}</div>
        </div>
    @endif
</x-admin::card>

{{-- ── 5. Modal duplikasi bank soal ────────────────────────────────────────── --}}
<x-admin::modal id="modalCopyBank" open="copyModalOpen" title="Salin / Duplikasi Bank Soal" headerIcon="ri-file-copy-line" size="modal-lg">
    <form id="formCopyBank" @submit.prevent="submitCopyBank()" class="text-xs">
        <label for="copy_source_bank" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-200">
            Pilih Paket Bank Soal Asal <span class="text-rose-600">*</span>
        </label>
        <select name="source_bank_id" id="copy_source_bank" required x-model="copyBankId"
                class="rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-7 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 w-full">
            <option value="">— Pilih Paket yang Akan Disalin —</option>
            @foreach ($banks as $b)
                <option value="{{ $b->id }}">{{ $b->labelTampil(' - ') }} ({{ $b->questions_count }} Soal)</option>
            @endforeach
        </select>
        <p class="mt-2.5 flex items-start gap-1.5 text-[0.72rem] leading-relaxed text-slate-500 dark:text-slate-400">
            <i class="ri ri-information-line mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
            <span>Semua butir soal, opsi jawaban, gambar, dan bobot akan disalin secara otomatis ke paket baru dengan kode unik.</span>
        </p>
    </form>

    <x-slot:footer>
        <x-admin::button variant="secondary" size="sm" @click="copyModalOpen = false">Batal</x-admin::button>
        <x-admin::button variant="success" size="sm" icon="ri ri-file-copy-line" type="submit" form="formCopyBank" id="btnSubmitCopy" x-bind:disabled="isCopying">Duplikasi Sekarang</x-admin::button>
    </x-slot:footer>
</x-admin::modal>

{{-- ── 6. Modal restore bank soal ──────────────────────────────────────────── --}}
<x-admin::modal id="modalRestoreBank" open="restoreModalOpen" title="Restore Bank Soal (JSON)" headerIcon="ri-file-zip-line" size="modal-lg">
    <form id="formRestoreBank" @submit.prevent="submitRestoreBank()" class="text-xs">
        <label for="restore_file_input" class="mb-2 block text-xs font-bold text-slate-700 dark:text-slate-200">
            File Backup (.json) <span class="text-rose-600">*</span>
        </label>
        <div class="rounded-xl border-2 border-dashed border-line bg-slate-50/50 p-6 text-center transition-colors hover:border-cyan-500 hover:bg-cyan-50/20 dark:border-slate-700 dark:hover:border-cyan-400">
            <i class="ri ri-upload-cloud-2-line text-4xl text-cyan-600 dark:text-cyan-400" aria-hidden="true"></i>
            <p class="mb-1 mt-2 font-semibold text-slate-700 dark:text-slate-200">Pilih file backup hasil ekspor bank soal</p>
            <p class="mb-3 text-[0.72rem] leading-relaxed text-slate-500 dark:text-slate-400">
                Bank beserta seluruh butir soalnya ikut dipulihkan dengan kode unik baru.
            </p>
            <input type="file" name="backup_file" id="restore_file_input" accept=".json,application/json"
                   required class="rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-7 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 mx-auto w-full max-w-xs">
        </div>
    </form>

    <x-slot:footer>
        <x-admin::button variant="secondary" size="sm" @click="restoreModalOpen = false">Batal</x-admin::button>
        <x-admin::button variant="info" size="sm" icon="ri ri-upload-line" type="submit" form="formRestoreBank" id="btnSubmitRestore" x-bind:disabled="isRestoring">Restore Paket</x-admin::button>
    </x-slot:footer>
</x-admin::modal>

</div>{{-- /x-data --}}
@endsection

@push('scripts')
<script src="{{ asset('assets/app/js/docx_7.1.10.js') }}"></script>
<script src="{{ asset('assets/app/js/FileSaver.min.js') }}"></script>
<script src="{{ asset('assets/app/js/html-docx.js') }}"></script>
<script src="{{ asset('assets/app/js/convert-area.js') }}"></script>
<script src="{{ asset('assets/app/js/cbt-word-export.js') }}"></script>
<script>
    window.BASE_URL = "{{ url('/') }}";

    // URL aksi selalu dari route() (dikirim controller), tidak dirakit dengan string.
    const BANK_EP = @json($endpoints);
    const bankUrl = (key, id) => BANK_EP[key].replace('__ID__', id);

    // ── Hitung mundur batas pengisian soal ──────────────────────────────────
    @if($hasDeadline)
    (function initCountdown() {
        // Batas dibaca dari data-deadline (ISO 8601 ber-offset), bukan string naif
        // "Y-m-d H:i:s": app berjalan UTC sehingga tanggal tanpa zona ditafsirkan
        // browser sebagai waktu lokal dan hitungan mundurnya meleset beberapa jam.
        const kartu = document.getElementById('card-countdown');
        const deadlineTime = kartu ? new Date(kartu.dataset.deadline).getTime() : NaN;
        const daysEl = document.getElementById('days');
        const hoursEl = document.getElementById('hours');
        const minsEl = document.getElementById('minutes');
        const secsEl = document.getElementById('seconds');
        const progressBar = document.getElementById('deadline-progress');
        const headerBar = document.getElementById('deadline-header-bar');
        const alertMsg = document.getElementById('deadline-alert-msg');
        const countdownBox = document.getElementById('countdown-container');
        const expiredBox = document.getElementById('expired-container');
        const alertText = document.getElementById('deadline-alert-text');

        if (!deadlineTime) return;

        // Nada bilah kepala ditukar memakai utility Tailwind, bukan kelas gaya khusus
        // halaman: utility-nya ikut ter-scan dari berkas ini saat bundel di-build.
        const nada = {
            tenang : ['bg-gradient-to-r', 'from-primary-600', 'to-primary-700', 'text-white'],
            bahaya : ['bg-gradient-to-r', 'from-orange-500', 'to-orange-600', 'text-white'],
            waspada: ['bg-gradient-to-r', 'from-amber-400', 'to-amber-500', 'text-amber-950'],
            habis  : ['bg-gradient-to-r', 'from-red-600', 'to-red-700', 'text-white']
        };
        const semuaNada = Object.values(nada).reduce((semua, satu) => semua.concat(satu), []);
        let nadaAktif = '{{ $nadaKepala }}';

        function pakaiNada(nama) {
            if (!headerBar || nama === nadaAktif) return;
            semuaNada.forEach((k) => headerBar.classList.remove(k));
            nada[nama].forEach((k) => headerBar.classList.add(k));
            nadaAktif = nama;
        }

        function updateTimer() {
            const diff = deadlineTime - new Date().getTime();

            if (diff <= 0) {
                if (daysEl) daysEl.innerText = '00';
                if (hoursEl) hoursEl.innerText = '00';
                if (minsEl) minsEl.innerText = '00';
                if (secsEl) secsEl.innerText = '00';
                if (progressBar) progressBar.style.width = '0%';
                if (countdownBox) countdownBox.classList.add('hidden');
                if (expiredBox) expiredBox.classList.remove('hidden');
                if (headerBar) {
                    headerBar.classList.remove('is-warning', 'is-danger');
                    headerBar.classList.add('is-expired');
                }
                pakaiNada('habis');
                if (alertMsg) {
                    alertMsg.className = 'mt-2 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700';
                    // Server menolak tulis guru setelah ba_waktu lewat
                    // (QuestionBankController::tolakLewatiDeadline), jadi pesan boleh
                    // menjanjikan penguncian. Teks ditulis ulang lewat #deadline-alert-text,
                    // bukan innerHTML pada wadahnya: mengganti seluruh anak akan menghapus
                    // jangkar label yang dibuat markup server.
                    const ikon = alertMsg.querySelector('i');
                    if (ikon) ikon.className = 'ri ri-lock-fill mt-0.5';
                    if (alertText) alertText.textContent = 'Selesai! Tidak dapat ubah data. Simpan butir ditolak server sampai panitia menggeser batas waktu.';
                }
                return;
            }

            const d = Math.floor(diff / (1000 * 60 * 60 * 24));
            const h = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const m = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const s = Math.floor((diff % (1000 * 60)) / 1000);

            if (daysEl) daysEl.innerText = String(d).padStart(2, '0');
            if (hoursEl) hoursEl.innerText = String(h).padStart(2, '0');
            if (minsEl) minsEl.innerText = String(m).padStart(2, '0');
            if (secsEl) secsEl.innerText = String(s).padStart(2, '0');

            if (d < 1) {
                if (headerBar) {
                    headerBar.classList.remove('is-warning');
                    headerBar.classList.add('is-danger');
                }
                pakaiNada('bahaya');
                if (progressBar) progressBar.className = 'h-1 bg-red-600 transition-all duration-300';
            } else if (d < 3) {
                if (headerBar) {
                    headerBar.classList.remove('is-danger');
                    headerBar.classList.add('is-warning');
                }
                pakaiNada('waspada');
                if (progressBar) progressBar.className = 'h-1 bg-amber-500 transition-all duration-300';
            } else {
                pakaiNada('tenang');
            }
        }

        updateTimer();
        setInterval(updateTimer, 1000);
    })();
    @endif

    // ── Komponen Alpine.js halaman Bank Soal ────────────────────────────────
    document.addEventListener('alpine:init', () => {
        Alpine.data('bankSoalPage', () => ({
            selectedBanks: [],
            selectAll: false,
            copyModalOpen: false,
            copyBankId: '',
            restoreModalOpen: false,
            filterType: @js(request('filter_type', 'all')),
            isCopying: false,
            isRestoring: false,

            init() {
                this.$watch('selectedBanks', (val) => {
                    const total = document.querySelectorAll('.check-bank-item').length;
                    this.selectAll = total > 0 && val.length === total;
                });
            },

            toggleSelectAll(checked) {
                this.selectAll = checked;
                this.selectedBanks = checked
                    ? Array.from(document.querySelectorAll('.check-bank-item')).map((el) => el.value)
                    : [];
            },

            quickCopy(bankId) {
                cbtConfirm('Seluruh butir soal dan konfigurasi bank akan disalin menjadi paket baru.', {
                    title: 'Duplikasi Bank Soal?', okText: 'Ya, Duplikasi', icon: 'question'
                }).then((setuju) => {
                    if (setuju) this.doCopy(bankId);
                });
            },

            doCopy(bankId) {
                this.isCopying = true;
                cbtToast('info', 'Menyalin bank soal, mohon tunggu...');

                fetch(bankUrl('copyBank', bankId), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then((res) => res.json().then((data) => ({ ok: res.ok, data })))
                .then(({ ok, data }) => {
                    this.isCopying = false;
                    if (ok && data.success) {
                        cbtToast('success', data.message || 'Bank soal berhasil diduplikasi.');
                        setTimeout(() => location.reload(), 900);
                    } else {
                        cbtToast('error', data.message || 'Terjadi kesalahan saat menyalin bank soal.');
                    }
                })
                .catch(() => {
                    this.isCopying = false;
                    cbtToast('error', 'Gagal berkomunikasi dengan server.');
                });
            },

            submitCopyBank() {
                if (!this.copyBankId) {
                    cbtToast('warning', 'Silakan pilih paket bank soal yang ingin disalin.');
                    return;
                }
                this.doCopy(this.copyBankId);
            },

            deleteSingleBank(id, nama = '') {
                cbtConfirm('Paket "' + nama + '" beserta seluruh butir soal di dalamnya akan dihapus permanen.', {
                    title: 'Hapus Bank Soal?', okText: 'Ya, Hapus', icon: 'warning'
                }).then((setuju) => {
                    if (!setuju) return;

                    fetch(bankUrl('destroyBank', id), {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    })
                    .then((r) => r.json().then((data) => ({ ok: r.ok, data })))
                    .then(({ ok, data }) => {
                        if (ok && data.success) {
                            cbtToast('success', data.message || 'Bank soal berhasil dihapus.');
                            setTimeout(() => location.reload(), 900);
                        } else {
                            cbtToast('error', data.message || 'Gagal menghapus bank soal.');
                        }
                    })
                    .catch(() => cbtToast('error', 'Gagal berkomunikasi dengan server.'));
                });
            },

            bulkDeleteAction() {
                if (this.selectedBanks.length === 0) return;

                cbtConfirm(this.selectedBanks.length + ' bank soal terpilih akan dihapus. Paket yang sedang dipakai ujian aktif otomatis dilewati.', {
                    title: 'Hapus Bank Soal Terpilih?', okText: 'Ya, Hapus Terpilih', icon: 'warning'
                }).then((setuju) => {
                    if (!setuju) return;

                    fetch(BANK_EP.bulkDelete, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ ids: this.selectedBanks })
                    })
                    .then((r) => r.json())
                    .then((data) => {
                        if (data.success) {
                            cbtToast('success', data.message || 'Penghapusan massal selesai.');
                            setTimeout(() => location.reload(), 900);
                        } else {
                            cbtToast('error', data.message || 'Gagal memproses penghapusan massal.');
                        }
                    })
                    .catch(() => cbtToast('error', 'Gagal memproses penghapusan massal.'));
                });
            },

            submitRestoreBank() {
                const inputBerkas = document.getElementById('restore_file_input');
                if (!inputBerkas || !inputBerkas.files.length) {
                    cbtToast('warning', 'Silakan pilih file backup terlebih dahulu.');
                    return;
                }

                const berkas = inputBerkas.files[0];
                const pembaca = new FileReader();

                pembaca.onload = (e) => {
                    let json;
                    try {
                        json = JSON.parse(e.target.result);
                        if (!json.bank || !json.bank.code) {
                            throw new Error('Format file backup tidak valid.');
                        }
                    } catch (err) {
                        cbtToast('error', 'File backup tidak dapat diproses: ' + err.message);
                        return;
                    }

                    // Seluruh isi berkas dikirim: endpoint restore membuat bank BESERTA butirnya.
                    // Dulu hanya header yang dikirim, jadi setiap butir hilang diam-diam
                    // sementara UI menjanjikan "Restore Berhasil".
                    const butir = Array.isArray(json.questions) ? json.questions : [];
                    const kode = (json.bank.code + '-RS-' + Math.floor(1000 + Math.random() * 9000)).slice(0, 100);

                    this.isRestoring = true;
                    cbtToast('info', 'Memulihkan bank soal, mohon tunggu...');

                    fetch(BANK_EP.restore, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            bank: Object.assign({}, json.bank, {
                                code: kode,
                                name: (json.bank.name || json.bank.code) + ' (Restored)'
                            }),
                            questions: butir
                        })
                    })
                    .then((r) => r.json().then((data) => ({ ok: r.ok, data })))
                    .then(({ ok, data }) => {
                        this.isRestoring = false;

                        if (!ok || !data.success) {
                            const pesan = data.message
                                || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal restore data.');
                            cbtToast('error', pesan);
                            return;
                        }

                        cbtToast('success', data.message || 'Bank soal berhasil dipulihkan.');
                        setTimeout(() => location.reload(), 900);
                    })
                    .catch(() => {
                        this.isRestoring = false;
                        cbtToast('error', 'Gagal memproses restore ke server.');
                    });
                };

                pembaca.readAsText(berkas);
            }
        }));
    });
</script>
@endpush
