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
    <div class="deadline-header {{ $levelKepala }} {{ $kelasNada[$nadaKepala] }} relative flex items-center justify-between gap-3 px-4 py-3"
         id="deadline-header-bar">
        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xs">
                <i class="ri ri-history-line text-lg" aria-hidden="true"></i>
            </span>
            <div class="min-w-0">
                <span class="inline-flex items-center rounded-full bg-white/20 px-2 py-0.5 text-[0.62rem] font-bold uppercase tracking-wider backdrop-blur-xs">
                    <i class="ri ri-time-fill me-1" aria-hidden="true"></i> DEADLINE PENGISIAN SOAL
                </span>
                <span class="mt-0.5 block truncate text-sm font-bold" id="deadline-text">
                    {{ \Carbon\Carbon::parse($deadlineDate)->isoFormat('dddd, D MMMM Y HH:mm') }}
                </span>
            </div>
        </div>
        <i class="ri ri-alarm-line pointer-events-none text-3xl opacity-20 sm:text-4xl" aria-hidden="true"></i>
    </div>

    <div class="bg-surface p-4">
        <div id="countdown-container" @class(['hidden' => $isExpired])>
            <div class="flex items-stretch justify-center gap-2 sm:gap-3">
                <div class="min-w-[3.8rem] rounded-xl border border-line bg-slate-50/80 px-2 py-2 text-center shadow-xs dark:border-slate-700/80 dark:bg-slate-800">
                    <span class="block text-2xl font-black leading-none tracking-tight text-slate-800 dark:text-slate-100" id="days">00</span>
                    <span class="mt-1 block text-[0.58rem] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">HARI</span>
                </div>
                <span class="self-center text-xl font-bold text-slate-300 dark:text-slate-600" aria-hidden="true">:</span>
                <div class="min-w-[3.8rem] rounded-xl border border-line bg-slate-50/80 px-2 py-2 text-center shadow-xs dark:border-slate-700/80 dark:bg-slate-800">
                    <span class="block text-2xl font-black leading-none tracking-tight text-slate-800 dark:text-slate-100" id="hours">00</span>
                    <span class="mt-1 block text-[0.58rem] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">JAM</span>
                </div>
                <span class="self-center text-xl font-bold text-slate-300 dark:text-slate-600" aria-hidden="true">:</span>
                <div class="min-w-[3.8rem] rounded-xl border border-line bg-slate-50/80 px-2 py-2 text-center shadow-xs dark:border-slate-700/80 dark:bg-slate-800">
                    <span class="block text-2xl font-black leading-none tracking-tight text-slate-800 dark:text-slate-100" id="minutes">00</span>
                    <span class="mt-1 block text-[0.58rem] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">MENIT</span>
                </div>
                <span class="self-center text-xl font-bold text-slate-300 dark:text-slate-600" aria-hidden="true">:</span>
                <div class="min-w-[3.8rem] rounded-xl border border-line bg-slate-50/80 px-2 py-2 text-center shadow-xs dark:border-slate-700/80 dark:bg-slate-800">
                    <span class="block text-2xl font-black leading-none tracking-tight text-rose-600 dark:text-rose-400" id="seconds">00</span>
                    <span class="mt-1 block text-[0.58rem] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">DETIK</span>
                </div>
            </div>
        </div>

        <div id="expired-container" class="py-2 text-center {{ $isExpired ? '' : 'hidden' }}">
            <p class="mb-1 text-sm font-bold text-rose-600 dark:text-rose-400">
                <i class="ri ri-lock-fill me-1" aria-hidden="true"></i>Waktu Telah Habis
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400">Pengisian butir soal ditutup otomatis. Hubungi panitia untuk perpanjangan.</p>
        </div>

        <div class="mt-3 flex items-start gap-2.5 rounded-xl border border-primary-200/80 bg-primary-50/70 px-3.5 py-2.5 text-xs text-primary-700 shadow-xs dark:border-primary-900/60 dark:bg-primary-950/30 dark:text-primary-300"
             id="deadline-alert-msg" role="status">
            <i class="ri {{ $isExpired ? 'ri-lock-fill text-rose-600 dark:text-rose-400' : 'ri-information-fill text-primary-600 dark:text-primary-400' }} mt-0.5 text-sm" aria-hidden="true"></i>
            <span class="font-medium leading-relaxed" id="deadline-alert-text">
                @if ($isExpired)
                    Selesai! Tidak dapat ubah data.
                @elseif ($infoDeadline['warning_level'] === 'danger')
                    Segera finalisasi soal Anda!
                @elseif ($infoDeadline['warning_level'] === 'warning')
                    Kurang dari 3 hari. Ayo semangat!
                @else
                    Selesaikan dan finalisasi butir soal Anda sebelum batas waktu yang ditentukan panitia.
                @endif
            </span>
        </div>
    </div>

    <div class="h-1.5 w-full bg-slate-100 dark:bg-slate-800">
        <div id="deadline-progress" class="h-1.5 transition-all duration-300 {{ $isExpired ? 'bg-rose-600' : 'bg-primary-600' }}" style="width: 100%"></div>
    </div>
</x-admin::card>
@endif

{{-- ── 2. Bilah alat & legenda status ──────────────────────────────────────── --}}
<x-admin::card class="mb-4" padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 bg-surface">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600 dark:text-slate-300">
            <span class="inline-flex items-center gap-1 rounded-md bg-rose-50 px-2 py-1 text-[0.68rem] font-bold uppercase tracking-wider text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                <i class="ri ri-palette-fill" aria-hidden="true"></i> Kode Status
            </span>
            <span class="inline-flex items-center gap-1.5 font-medium">
                <i class="ri ri-checkbox-blank-fill text-slate-400 dark:text-slate-500" aria-hidden="true"></i> Tidak Digunakan
            </span>
            <span class="inline-flex items-center gap-1.5 font-medium">
                <i class="ri ri-checkbox-blank-fill text-primary-600 dark:text-primary-400" aria-hidden="true"></i> Terjadwal
            </span>
            <span class="inline-flex items-center gap-1.5 font-medium">
                <i class="ri ri-checkbox-blank-fill text-rose-500" aria-hidden="true"></i> Ujian Aktif
            </span>
        </div>

        <div class="ms-auto flex flex-wrap items-center gap-2">
            <x-admin::button variant="ghost" size="sm" icon="ri ri-refresh-line" onclick="location.reload()">Reload</x-admin::button>
            <x-admin::button variant="primary" size="sm" icon="ri ri-add-line" href="{{ route('cbt.question_banks.create') }}">Tambah Bank</x-admin::button>
            <x-admin::button variant="success" size="sm" icon="ri ri-file-copy-line" @click="copyModalOpen = true">Copy</x-admin::button>
            <x-admin::button variant="info" size="sm" icon="ri ri-file-zip-line" @click="restoreModalOpen = true">Restore</x-admin::button>
        </div>
    </div>
</x-admin::card>

{{-- ── 3. Filter & aksi massal ─────────────────────────────────────────────── --}}
<x-admin::card class="mb-5" padding="p-0">
    <div class="flex items-center gap-2 border-b border-line bg-surface px-4 py-3 font-semibold flex-wrap gap-3 dark:border-slate-800">
        <form method="GET" action="{{ route('cbt.admin.bank_soal') }}" id="filterForm"
              class="flex w-full flex-wrap items-center justify-between gap-3">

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
                        @foreach ($subtesOptions ?? [] as $code => $label)
                            <option value="{{ $code }}" {{ request('subtes') == $code ? 'selected' : '' }}>{{ $label }}</option>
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
                @if (request()->anyFilled(['search', 'level', 'guru', 'mapel', 'subtes']))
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
                <thead>
                    <tr class="border-b border-line bg-slate-50/80 text-[0.68rem] font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        <th scope="col" class="w-10 px-3 py-3 text-center">No.</th>
                        <th scope="col" class="w-[22%] px-3 py-3 text-left">Kode &amp; Nama Bank</th>
                        <th scope="col" class="w-[20%] px-3 py-3 text-left">Mata Pelajaran / Guru</th>
                        <th scope="col" class="w-[14%] px-3 py-3 text-left">Kelas Peserta</th>
                        <th scope="col" class="w-[7%] px-3 py-3 text-center">KKM</th>
                        <th scope="col" class="w-[10%] px-3 py-3 text-center">Status</th>
                        <th scope="col" class="w-[20%] px-3 py-3 text-center">Aksi</th>
                            <th scope="col" class="w-10 px-3 py-3 text-center">
                                <input type="checkbox" class="check-all h-[17px] w-[17px] cursor-pointer rounded border-line align-middle accent-primary-600 dark:border-slate-600"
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
                            $warnaTitik = $adaAktif ? 'text-rose-600 dark:text-rose-400' : ($adaJadwal ? 'text-primary-600 dark:text-primary-400' : 'text-slate-400 dark:text-slate-500');
                            $judulTitik = $adaAktif ? 'Sedang dipakai siswa (Ujian Aktif)' : ($adaJadwal ? 'Digunakan dalam jadwal terdaftar' : 'Belum digunakan dalam jadwal');

                            $targetButir = $bank->getTotalTargetCount();
                            $butirNyata  = $bank->questions_count;
                            $persen      = $targetButir > 0 ? min(100, round(($butirNyata / $targetButir) * 100)) : 100;
                            $warnaBar    = $persen < 40 ? 'bg-rose-500' : ($persen < 80 ? 'bg-amber-500' : 'bg-emerald-500');

                            $kelasTerpilih = is_array($bank->classrooms_scope) ? $bank->classrooms_scope : [];
                        @endphp
                        <tr class="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                            <td class="px-3 py-3 text-center font-semibold text-slate-400 dark:text-slate-500">{{ $banks->firstItem() + $idx }}</td>

                            <td class="px-3 py-3">
                                <div class="flex items-start gap-2.5">
                                    <i class="ri ri-checkbox-blank-fill mt-1 shrink-0 text-sm {{ $warnaTitik }}" title="{{ $judulTitik }}" aria-hidden="true"></i>
                                    <div class="min-w-0">
                                        <a href="{{ route('cbt.question_banks.detail', $bank->id) }}" class="font-mono text-sm font-bold leading-tight text-primary-700 hover:underline dark:text-primary-400">{{ $bank->code }}</a>
                                        @if ($bank->name && $bank->name !== $bank->code)
                                            <div class="mt-0.5 text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $bank->name }}</div>
                                        @endif

                                        @if ($targetButir > 0)
                                            <div class="mt-1.5 flex items-center gap-2">
                                                <span class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                                    <span class="block h-1.5 rounded-full transition-all {{ $warnaBar }}" style="width: {{ $persen }}%"></span>
                                                </span>
                                                <span class="shrink-0 text-[0.62rem] font-bold text-slate-500 dark:text-slate-400">{{ $butirNyata }}/{{ $targetButir }} ({{ $persen }}%)</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="px-3 py-3">
                                <x-admin::badge variant="warning"><i class="ri ri-bookmark-line" aria-hidden="true"></i> {{ $bank->subject?->name ?? '—' }}</x-admin::badge>
                                <div class="mt-1 text-[0.72rem] font-medium text-slate-600 dark:text-slate-300">
                                    <i class="ri ri-user-line me-1 text-slate-400 dark:text-slate-500" aria-hidden="true"></i>{{ $bank->teacher?->name ?? 'Admin / Umum' }}
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-1">
                                    <x-admin::badge variant="success">{{ $bank->soal_agama ?: 'Umum' }}</x-admin::badge>
                                    @if ($bank->kartuSoal)
                                        <a href="{{ route('cbt.kartu_soal.show', ['id' => $bank->kartuSoal->id, 'view' => 'html']) }}" title="Buka Kisi-kisi Kartu Soal" class="no-underline hover:opacity-85">
                                            <x-admin::badge variant="danger"><i class="ri ri-bank-card-line" aria-hidden="true"></i> {{ $bank->kartuSoal->judul }}</x-admin::badge>
                                        </a>
                                    @endif
                                    @if ($bank->subtes_code && $bank->subtes_code !== 'GENERAL')
                                        <x-admin::badge variant="primary"><i class="ri ri-flow-chart" aria-hidden="true"></i> {{ $bank->subtes_code }}</x-admin::badge>
                                    @endif
                                </div>
                            </td>

                            <td class="px-3 py-3">
                                @if (!empty($kelasTerpilih))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($classrooms->whereIn('id', $kelasTerpilih) as $cls)
                                            <x-admin::badge variant="primary">{{ $cls->name }}</x-admin::badge>
                                        @endforeach
                                    </div>
                                @else
                                    <x-admin::badge variant="secondary">Level {{ $bank->level ?? 'Semua' }}</x-admin::badge>
                                @endif
                            </td>

                            <td class="px-3 py-3 text-center text-sm font-bold text-slate-800 dark:text-slate-200">{{ $bank->kkm ?? 75 }}</td>

                            <td class="px-3 py-3 text-center">
                                <x-admin::badge :variant="$bank->status_soal == 1 ? 'success' : 'secondary'">
                                    {{ $bank->status_soal == 1 ? 'Selesai' : 'Belum Selesai' }}
                                </x-admin::badge>
                            </td>

                            <td class="whitespace-nowrap px-3 py-3">
                                <div class="inline-flex flex-wrap items-center gap-1.5 flex-nowrap justify-center">
                                    <a href="{{ route('cbt.question_banks.edit', $bank->id) }}"
                                       class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9] {{ $adaAktif ? 'pointer-events-none opacity-40' : '' }}"
                                       title="Edit konfigurasi bank soal" aria-label="Edit bank soal">
                                        <i class="ri ri-edit-fill" aria-hidden="true"></i>
                                    </a>

                                    <a href="{{ route('cbt.question_banks.questions.import', $bank->id) }}"
                                       class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#d97706_24%,transparent)] bg-[color-mix(in_srgb,#d97706_14%,transparent)] text-[#d97706] hover:border-[#d97706] hover:bg-[#d97706] {{ $adaAktif ? 'pointer-events-none opacity-40' : '' }}"
                                       title="Import soal dari Word (.docx)" aria-label="Import soal Word">
                                        <i class="ri ri-upload-line" aria-hidden="true"></i>
                                    </a>

                                    <a href="{{ route('cbt.question_banks.detail', $bank->id) }}"
                                       class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#0b5fef_24%,transparent)] bg-[color-mix(in_srgb,#0b5fef_14%,transparent)] text-[#0a53d3] hover:border-[#0a53d3] hover:bg-[#0a53d3]"
                                       title="Kelola &amp; detail butir soal" aria-label="Kelola butir soal">
                                        <i class="ri {{ $butirNyata == 0 ? 'ri-add-line' : 'ri-magic-line' }}" aria-hidden="true"></i>
                                    </a>

                                    <a href="{{ route('cbt.question_banks.export_backup', $bank->id) }}"
                                       class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#0284c7_22%,transparent)] bg-[color-mix(in_srgb,#0284c7_12%,transparent)] text-[#0284c7] hover:border-[#0284c7] hover:bg-[#0284c7]"
                                       title="Backup bank soal (JSON)" aria-label="Backup bank soal">
                                        <i class="ri ri-file-zip-line" aria-hidden="true"></i>
                                    </a>

                                    <button type="button" onclick="exportBankSoalToWord({{ $bank->id }})"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#0d9488_22%,transparent)] bg-[color-mix(in_srgb,#0d9488_12%,transparent)] text-[#0d9488] hover:border-[#0d9488] hover:bg-[#0d9488]"
                                            title="Download naskah soal Word (.docx)" aria-label="Download naskah Word">
                                        <i class="ri ri-download-line" aria-hidden="true"></i>
                                    </button>

                                    <button type="button" @click="quickCopy({{ $bank->id }})"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#16a34a_22%,transparent)] bg-[color-mix(in_srgb,#16a34a_12%,transparent)] text-[#16a34a] hover:border-[#16a34a] hover:bg-[#16a34a]"
                                            title="Duplikasi bank soal ini" aria-label="Duplikasi bank soal">
                                        <i class="ri ri-file-copy-line" aria-hidden="true"></i>
                                    </button>

                                    <button type="button"
                                            @click="deleteSingleBank({{ $bank->id }}, $el.dataset.name)"
                                            data-name="{{ $bank->name }}"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626] {{ $adaAktif ? 'pointer-events-none opacity-40' : '' }}"
                                            title="Hapus bank soal" aria-label="Hapus bank soal">
                                        <i class="ri ri-delete-bin-fill" aria-hidden="true"></i>
                                    </button>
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
                <option value="{{ $b->id }}">{{ $b->code }} - {{ $b->name }} ({{ $b->questions_count }} Soal)</option>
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
