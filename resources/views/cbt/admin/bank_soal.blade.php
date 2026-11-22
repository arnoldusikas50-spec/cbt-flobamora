@extends('layouts.cbt_admin')

@section('title', 'Manajemen Bank Soal')
@section('page-title', 'Manajemen Bank Soal')
@section('page-icon', 'bi-folder2-open')
@section('page-subtitle', 'Kelola paket bank soal, distribusi butir soal, dan komposisi kisi-kisi')

@php
    // ── Kosakata tombol & kendali form ──────────────────────────────────────
    $btnDasar  = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $btnNetral = $btnDasar.' border border-line bg-surface text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 focus-visible:ring-slate-400';
    $btnUtama  = $btnDasar.' bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnKuning = $btnDasar.' bg-amber-500 text-amber-950 hover:bg-amber-600 focus-visible:ring-amber-400';
    $btnHijau  = $btnDasar.' bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-500';
    $btnCyan   = $btnDasar.' bg-cyan-600 text-white hover:bg-cyan-700 focus-visible:ring-cyan-500';
    $btnMerah  = $btnDasar.' bg-rose-600 text-white hover:bg-rose-700 focus-visible:ring-rose-500';

    $kendali = 'rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-7 text-xs font-medium text-default shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
@endphp

@section('content')
<div class="fade-in-up" x-data="{
    viewMode: localStorage.getItem('cbt_bank_view_mode') || 'table',
    selectedBanks: [],
    selectAll: false,
    copyModalOpen: false,
    copyBankId: null,
    restoreModalOpen: false,
    filterType: @js(request('filter_type', 'all')),
    setView(mode) {
        this.viewMode = mode;
        localStorage.setItem('cbt_bank_view_mode', mode);
    },
    toggleSelectAll(checked) {
        this.selectAll = checked;
        this.selectedBanks = checked
            ? Array.from(document.querySelectorAll('.check-bank-item')).map(el => el.value)
            : [];
    }
}">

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
<div class="cbt-card mb-4 overflow-hidden border border-line shadow-xs dark:border-slate-800" id="card-countdown" data-deadline="{{ $setting->deadlineBankSoal()?->utc()->toIso8601String() }}">
    <div class="deadline-header {{ $levelKepala }} {{ $kelasNada[$nadaKepala] }} relative flex items-center justify-between gap-3 px-4 py-3"
         id="deadline-header-bar">
        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xs">
                <i class="bi bi-clock-history text-lg" aria-hidden="true"></i>
            </span>
            <div class="min-w-0">
                <span class="inline-flex items-center rounded-full bg-white/20 px-2 py-0.5 text-[0.62rem] font-bold uppercase tracking-wider backdrop-blur-xs">
                    <i class="bi bi-clock-fill me-1" aria-hidden="true"></i> DEADLINE PENGISIAN SOAL
                </span>
                <span class="mt-0.5 block truncate text-sm font-bold" id="deadline-text">
                    {{ \Carbon\Carbon::parse($deadlineDate)->isoFormat('dddd, D MMMM Y HH:mm') }}
                </span>
            </div>
        </div>
        <i class="bi bi-alarm pointer-events-none text-3xl opacity-20 sm:text-4xl" aria-hidden="true"></i>
    </div>

    <div class="bg-surface p-4 dark:bg-slate-850">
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
                <i class="bi bi-lock-fill me-1" aria-hidden="true"></i>Waktu Telah Habis
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400">Pengisian butir soal ditutup otomatis. Hubungi panitia untuk perpanjangan.</p>
        </div>

        <div class="mt-3 flex items-start gap-2.5 rounded-xl border border-primary-200/80 bg-primary-50/70 px-3.5 py-2.5 text-xs text-primary-800 shadow-xs dark:border-primary-900/60 dark:bg-primary-950/30 dark:text-primary-300"
             id="deadline-alert-msg" role="status">
            <i class="bi {{ $isExpired ? 'bi-lock-fill text-rose-600 dark:text-rose-400' : 'bi-info-circle-fill text-primary-600 dark:text-primary-400' }} mt-0.5 text-sm" aria-hidden="true"></i>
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
</div>
@endif

{{-- ── 2. Bilah alat & legenda status ──────────────────────────────────────── --}}
<div class="cbt-card mb-4 border border-line shadow-xs dark:border-slate-800">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 bg-surface dark:bg-slate-850">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600 dark:text-slate-300">
            <span class="inline-flex items-center gap-1 rounded-md bg-rose-50 px-2 py-1 text-[0.68rem] font-bold uppercase tracking-wider text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                <i class="bi bi-palette-fill" aria-hidden="true"></i> Kode Status
            </span>
            <span class="inline-flex items-center gap-1.5 font-medium">
                <i class="bi bi-square-fill text-slate-400 dark:text-slate-500" aria-hidden="true"></i> Tidak Digunakan
            </span>
            <span class="inline-flex items-center gap-1.5 font-medium">
                <i class="bi bi-square-fill text-primary-600 dark:text-primary-400" aria-hidden="true"></i> Terjadwal
            </span>
            <span class="inline-flex items-center gap-1.5 font-medium">
                <i class="bi bi-square-fill text-rose-500" aria-hidden="true"></i> Ujian Aktif
            </span>
        </div>

        <div class="ms-auto flex flex-wrap items-center gap-2">
            {{-- Pengalih mode tampilan --}}
            <div class="inline-flex overflow-hidden rounded-lg border border-line shadow-xs dark:border-slate-700" role="group" aria-label="Mode tampilan daftar">
                <button type="button" @click="setView('table')" title="Tampilan tabel" aria-label="Tampilan tabel"
                        class="px-2.5 py-1.5 text-xs transition"
                        :class="viewMode === 'table' ? 'bg-primary-600 text-white font-semibold' : 'bg-surface text-slate-600 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'">
                    <i class="bi bi-table" aria-hidden="true"></i>
                </button>
                <button type="button" @click="setView('grid')" title="Tampilan kartu" aria-label="Tampilan kartu"
                        class="border-s border-line px-2.5 py-1.5 text-xs transition dark:border-slate-700"
                        :class="viewMode === 'grid' ? 'bg-primary-600 text-white font-semibold' : 'bg-surface text-slate-600 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'">
                    <i class="bi bi-grid-fill" aria-hidden="true"></i>
                </button>
            </div>

            <x-admin::button variant="ghost" size="sm" icon="bi bi-arrow-repeat" onclick="location.reload()">Reload</x-admin::button>
            <x-admin::button variant="primary" size="sm" icon="bi bi-plus-lg" href="{{ route('cbt.question_banks.create') }}">Tambah Bank</x-admin::button>
            <x-admin::button variant="success" size="sm" icon="bi bi-copy" @click="copyModalOpen = true">Copy</x-admin::button>
            <x-admin::button variant="info" size="sm" icon="bi bi-file-earmark-zip" @click="restoreModalOpen = true">Restore</x-admin::button>
            <x-admin::button variant="secondary" size="sm" icon="bi bi-trash3" href="{{ route('cbt.question_banks.cleanup') }}" title="Bersihkan gambar yatim yang tidak terpakai">Cleanup Gambar</x-admin::button>
        </div>
    </div>
</div>

{{-- ── 3. Filter & aksi massal ─────────────────────────────────────────────── --}}
<div class="cbt-card mb-5 border border-line shadow-xs dark:border-slate-800">
    <div class="cbt-card-header flex-wrap gap-3 border-b border-line bg-surface px-4 py-3 dark:border-slate-800 dark:bg-slate-850">
        <form method="GET" action="{{ route('cbt.admin.bank_soal') }}" id="filterForm"
              class="flex w-full flex-wrap items-center justify-between gap-3">

            <div class="flex flex-wrap items-center gap-2">
                <span class="me-1 inline-flex items-center text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    <i class="bi bi-funnel-fill me-1 text-primary-600 dark:text-primary-400" aria-hidden="true"></i>Filter
                </span>

                <label class="sr-only" for="filter_type">Kategori filter</label>
                <select name="filter_type" id="filter_type" x-model="filterType"
                        class="{{ $kendali }} w-auto min-w-[9rem]">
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
                            onchange="this.form.submit()" class="{{ $kendali }} w-auto min-w-[10.5rem]">
                        <option value="">— Pilih Guru —</option>
                        @foreach ($teachers ?? [] as $t)
                            <option value="{{ $t->id }}" {{ request('guru') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="filterType === 'mapel'" x-cloak>
                    <label class="sr-only" for="filter_mapel">Filter mata pelajaran</label>
                    <select name="mapel" id="filter_mapel" :disabled="filterType !== 'mapel'"
                            onchange="this.form.submit()" class="{{ $kendali }} w-auto min-w-[10.5rem]">
                        <option value="">— Pilih Mapel —</option>
                        @foreach ($subjects ?? [] as $s)
                            <option value="{{ $s->id }}" {{ request('mapel') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="filterType === 'level'" x-cloak>
                    <label class="sr-only" for="filter_level">Filter tingkat kelas</label>
                    <select name="level" id="filter_level" :disabled="filterType !== 'level'"
                            onchange="this.form.submit()" class="{{ $kendali }} w-auto min-w-[8rem]">
                        <option value="">— Pilih Level —</option>
                        @foreach ($levels ?? ['10', '11', '12'] as $l)
                            <option value="{{ $l }}" {{ request('level') == $l ? 'selected' : '' }}>Kelas {{ $l }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="filterType === 'subtes'" x-cloak>
                    <label class="sr-only" for="filter_subtes">Filter sub-tes</label>
                    <select name="subtes" id="filter_subtes" :disabled="filterType !== 'subtes'"
                            onchange="this.form.submit()" class="{{ $kendali }} w-auto min-w-[11.5rem]">
                        <option value="">— Pilih Sub-tes —</option>
                        @foreach ($subtesOptions ?? [] as $code => $label)
                            <option value="{{ $code }}" {{ request('subtes') == $code ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="relative">
                    <label class="sr-only" for="filter_search">Cari kode atau nama bank soal</label>
                    <i class="bi bi-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500" aria-hidden="true"></i>
                    <input type="text" name="search" id="filter_search" value="{{ request('search') }}"
                           placeholder="Cari kode atau nama..."
                           class="w-52 rounded-lg border border-line bg-surface py-1.5 pl-8 pr-2.5 text-xs text-default shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                </div>

                <x-admin::button variant="primary" size="sm" icon="bi bi-funnel" type="submit">Terapkan</x-admin::button>
                @if (request()->anyFilled(['search', 'level', 'guru', 'mapel', 'subtes']))
                    <x-admin::button variant="secondary" size="sm" icon="bi bi-x-circle" href="{{ route('cbt.admin.bank_soal') }}" title="Reset filter">Reset</x-admin::button>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <x-admin::button variant="danger" size="sm" icon="bi bi-trash-fill" x-bind:disabled="selectedBanks.length === 0" x-bind:class="selectedBanks.length === 0 ? 'cursor-not-allowed opacity-50' : ''" @click="bulkDeleteAction()">Hapus Terpilih (<span x-text="selectedBanks.length"></span>)</x-admin::button>
            </div>
        </form>
    </div>

    {{-- ── 4. Area isi: mode tabel vs mode kartu ───────────────────────────── --}}

    {{-- A. Mode tabel --}}
    <div x-show="viewMode === 'table'">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="border-b border-line bg-slate-50/80 text-[0.68rem] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-750 dark:bg-slate-800 dark:text-slate-400">
                        <th scope="col" class="w-10 px-3 py-3 text-center">No.</th>
                        <th scope="col" class="w-[22%] px-3 py-3 text-left">Kode &amp; Nama Bank</th>
                        <th scope="col" class="w-[20%] px-3 py-3 text-left">Mata Pelajaran / Guru</th>
                        <th scope="col" class="w-[14%] px-3 py-3 text-left">Kelas Peserta</th>
                        <th scope="col" class="w-[7%] px-3 py-3 text-center">KKM</th>
                        <th scope="col" class="w-[10%] px-3 py-3 text-center">Status</th>
                        <th scope="col" class="w-[20%] px-3 py-3 text-center">Aksi</th>
                        <th scope="col" class="w-10 px-3 py-3 text-center">
                            <input type="checkbox" class="check-all h-[17px] w-[17px] cursor-pointer rounded border-line align-middle accent-primary-600 dark:border-slate-600"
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
                                    <i class="bi bi-square-fill mt-1 shrink-0 text-sm {{ $warnaTitik }}" title="{{ $judulTitik }}" aria-hidden="true"></i>
                                    <div class="min-w-0">
                                        <div class="font-mono text-sm font-bold leading-tight text-primary-700 dark:text-primary-400">{{ $bank->code }}</div>
                                        <div class="mt-0.5 text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $bank->name }}</div>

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
                                <span class="cbt-badge cbt-badge-warning">
                                    <i class="bi bi-journal-bookmark" aria-hidden="true"></i> {{ $bank->subject?->name ?? '—' }}
                                </span>
                                <div class="mt-1 text-[0.72rem] font-medium text-slate-600 dark:text-slate-300">
                                    <i class="bi bi-person me-1 text-slate-400 dark:text-slate-500" aria-hidden="true"></i>{{ $bank->teacher?->name ?? 'Admin / Umum' }}
                                </div>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    <span class="cbt-badge cbt-badge-success">{{ $bank->soal_agama ?: 'Umum' }}</span>
                                    @if ($bank->kartuSoal)
                                        <span class="cbt-badge cbt-badge-danger" title="Kisi-kisi Kartu Soal">
                                            <i class="bi bi-credit-card" aria-hidden="true"></i> {{ $bank->kartuSoal->judul }}
                                        </span>
                                    @endif
                                    @if ($bank->subtes_code && $bank->subtes_code !== 'GENERAL')
                                        <span class="cbt-badge cbt-badge-primary">
                                            <i class="bi bi-diagram-2" aria-hidden="true"></i> {{ $bank->subtes_code }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-3 py-3">
                                @if (!empty($kelasTerpilih))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($classrooms->whereIn('id', $kelasTerpilih) as $cls)
                                            <span class="cbt-badge cbt-badge-primary">{{ $cls->name }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="cbt-badge cbt-badge-secondary">Level {{ $bank->level ?? 'Semua' }}</span>
                                @endif
                            </td>

                            <td class="px-3 py-3 text-center text-sm font-bold text-slate-800 dark:text-slate-200">{{ $bank->kkm ?? 75 }}</td>

                            <td class="px-3 py-3 text-center">
                                <span class="cbt-badge {{ $bank->status_soal == 1 ? 'cbt-badge-success' : 'cbt-badge-secondary' }}">
                                    {{ $bank->status_soal == 1 ? 'Selesai' : 'Belum Selesai' }}
                                </span>
                            </td>

                            <td class="px-3 py-3">
                                <div class="btn-action-group justify-center">
                                    <a href="{{ route('cbt.question_banks.edit', $bank->id) }}"
                                       class="btn-action btn-action-edit {{ $adaAktif ? 'pointer-events-none opacity-40' : '' }}"
                                       title="Edit konfigurasi bank soal" aria-label="Edit bank soal">
                                        <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                                    </a>

                                    <a href="{{ route('cbt.question_banks.questions.import', $bank->id) }}"
                                       class="btn-action btn-action-warning {{ $adaAktif ? 'pointer-events-none opacity-40' : '' }}"
                                       title="Import soal dari Word (.docx)" aria-label="Import soal Word">
                                        <i class="bi bi-upload" aria-hidden="true"></i>
                                    </a>

                                    <a href="{{ route('cbt.question_banks.detail', $bank->id) }}"
                                       class="btn-action btn-action-magic"
                                       title="Kelola &amp; detail butir soal" aria-label="Kelola butir soal">
                                        <i class="bi {{ $butirNyata == 0 ? 'bi-plus-lg' : 'bi-magic' }}" aria-hidden="true"></i>
                                    </a>

                                    <a href="{{ route('cbt.question_banks.export_backup', $bank->id) }}"
                                       class="btn-action btn-action-info"
                                       title="Backup bank soal (JSON)" aria-label="Backup bank soal">
                                        <i class="bi bi-file-earmark-zip" aria-hidden="true"></i>
                                    </a>

                                    <button type="button" onclick="exportBankSoalToWord({{ $bank->id }})"
                                            class="btn-action btn-action-status"
                                            title="Download naskah soal Word (.docx)" aria-label="Download naskah Word">
                                        <i class="bi bi-download" aria-hidden="true"></i>
                                    </button>

                                    <button type="button" @click="quickCopy({{ $bank->id }})"
                                            class="btn-action btn-action-success"
                                            title="Duplikasi bank soal ini" aria-label="Duplikasi bank soal">
                                        <i class="bi bi-copy" aria-hidden="true"></i>
                                    </button>

                                    <button type="button"
                                            onclick="deleteSingleBank({{ $bank->id }}, this)"
                                            data-name="{{ $bank->name }}"
                                            class="btn-action btn-action-delete {{ $adaAktif ? 'pointer-events-none opacity-40' : '' }}"
                                            title="Hapus bank soal" aria-label="Hapus bank soal">
                                        <i class="bi bi-trash-fill" aria-hidden="true"></i>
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
                                        <i class="bi bi-folder-x text-2xl" aria-hidden="true"></i>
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

    {{-- B. Mode kartu --}}
    <div x-show="viewMode === 'grid'" x-cloak class="p-4 bg-surface dark:bg-slate-850">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($banks as $bank)
                @php
                    $adaAktif    = $bank->examSchedules->where('status', 'active')->count() > 0;
                    $adaJadwal   = $bank->examSchedules->count() > 0;
                    $warnaKepala = $adaAktif ? 'bg-rose-600' : ($adaJadwal ? 'bg-primary-600' : 'bg-slate-600');
                    $targetButir = $bank->getTotalTargetCount();
                    $butirNyata  = $bank->questions_count;
                @endphp
                <div class="cbt-card flex h-full flex-col overflow-hidden rounded-xl border border-line shadow-xs transition-shadow hover:shadow-md dark:border-slate-750 dark:bg-slate-800">
                    <div class="{{ $warnaKepala }} flex items-center justify-between gap-2 px-3.5 py-2.5 text-white">
                        <span class="truncate font-mono text-sm font-bold" title="{{ $bank->code }}">
                            <i class="bi bi-folder2-open me-1" aria-hidden="true"></i> {{ $bank->code }}
                        </span>
                        <input type="checkbox" value="{{ $bank->id }}"
                               class="check-bank-item h-4 w-4 shrink-0 cursor-pointer rounded border-white/40 accent-white"
                               x-model="selectedBanks" aria-label="Pilih bank soal {{ $bank->code }}">
                    </div>

                    <div class="flex-1 p-3.5 text-xs">
                        <div class="mb-2.5 truncate text-sm font-bold text-slate-800 dark:text-slate-100">{{ $bank->name }}</div>
                        <dl class="divide-y divide-line dark:divide-slate-700/60">
                            <div class="flex items-center justify-between gap-2 py-1.5">
                                <dt class="text-slate-500 dark:text-slate-400">Mata Pelajaran</dt>
                                <dd class="font-semibold text-slate-800 dark:text-slate-200">{{ $bank->subject?->name ?? '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 py-1.5">
                                <dt class="text-slate-500 dark:text-slate-400">Guru Pengampu</dt>
                                <dd class="font-semibold text-slate-800 dark:text-slate-200">{{ $bank->teacher?->name ?? 'Admin / Umum' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 py-1.5">
                                <dt class="text-slate-500 dark:text-slate-400">Tingkat / KKM</dt>
                                <dd class="font-bold text-slate-800 dark:text-slate-200">Kelas {{ $bank->level ?? '-' }} / KKM {{ $bank->kkm ?? 75 }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 py-1.5">
                                <dt class="text-slate-500 dark:text-slate-400">Total Soal</dt>
                                <dd class="font-bold text-primary-700 dark:text-primary-400">{{ $butirNyata }} / {{ $targetButir }} Butir</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 py-1.5">
                                <dt class="text-slate-500 dark:text-slate-400">Status</dt>
                                <dd>
                                    <span class="cbt-badge {{ $bank->status_soal == 1 ? 'cbt-badge-success' : 'cbt-badge-secondary' }}">
                                        {{ $bank->status_soal == 1 ? 'Selesai' : 'Belum Selesai' }}
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-1.5 border-t border-line bg-slate-50/80 p-2.5 dark:border-slate-750 dark:bg-slate-850">
                        <a href="{{ route('cbt.question_banks.edit', $bank->id) }}"
                           class="btn-action btn-action-edit {{ $adaAktif ? 'pointer-events-none opacity-40' : '' }}"
                           title="{{ $adaAktif ? 'Tidak bisa diubah: dipakai jadwal ujian aktif' : 'Edit bank' }}" aria-label="Edit bank soal">
                            <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                        </a>
                        <a href="{{ route('cbt.question_banks.questions.import', $bank->id) }}"
                           class="btn-action btn-action-warning {{ $adaAktif ? 'pointer-events-none opacity-40' : '' }}"
                           title="{{ $adaAktif ? 'Tidak bisa diimpor: dipakai jadwal ujian aktif' : 'Import Word' }}" aria-label="Import soal Word">
                            <i class="bi bi-upload" aria-hidden="true"></i>
                        </a>
                        <a href="{{ route('cbt.question_banks.editor', $bank->id) }}" class="btn-action btn-action-magic"
                           title="Buka editor soal" aria-label="Buka editor soal">
                            <i class="bi bi-magic" aria-hidden="true"></i>
                        </a>
                        <a href="{{ route('cbt.question_banks.export_backup', $bank->id) }}" class="btn-action btn-action-info"
                           title="Backup bank soal (JSON)" aria-label="Backup bank soal">
                            <i class="bi bi-file-earmark-zip" aria-hidden="true"></i>
                        </a>
                        <button type="button" onclick="exportBankSoalToWord({{ $bank->id }})" class="btn-action btn-action-status"
                                title="Download Word (.docx)" aria-label="Download naskah Word">
                            <i class="bi bi-download" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-span-12 flex flex-col items-center justify-center gap-2 px-4 py-12 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                        <i class="bi bi-folder-x text-2xl" aria-hidden="true"></i>
                    </div>
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Belum ada paket bank soal.</p>
                </div>
            @endforelse
        </div>
    </div>

    @if ($banks->hasPages())
        <div class="cbt-card-footer flex flex-wrap items-center justify-between gap-3 border-t border-line bg-slate-50/80 px-4 py-3 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-850 dark:text-slate-400">
            <span>Menampilkan {{ $banks->firstItem() }} s/d {{ $banks->lastItem() }} dari {{ $banks->total() }} bank soal</span>
            <div>{{ $banks->withQueryString()->links() }}</div>
        </div>
    @endif
</div>

{{-- ── 5. Modal duplikasi bank soal ────────────────────────────────────────── --}}
<div x-show="copyModalOpen" x-cloak class="fixed inset-0 z-[1050]"
     @keydown.escape.window="copyModalOpen = false">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" x-show="copyModalOpen" x-transition.opacity
         @click="copyModalOpen = false" aria-hidden="true"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div id="modalCopyBank" role="dialog" aria-modal="true" aria-labelledby="judulModalCopy"
             class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl dark:border-slate-700 dark:bg-slate-800"
             x-show="copyModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-3">
            <div class="flex items-center justify-between gap-3 bg-emerald-600 px-4 py-3 text-white">
                <h2 class="text-sm font-bold flex items-center" id="judulModalCopy">
                    <i class="bi bi-copy me-2" aria-hidden="true"></i> Salin / Duplikasi Bank Soal
                </h2>
                <button type="button" class="text-lg leading-none text-white/80 transition hover:text-white"
                        @click="copyModalOpen = false" aria-label="Tutup">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <form id="formCopyBank" @submit.prevent="submitCopyBank()">
                <div class="p-4 text-xs">
                    <label for="copy_source_bank" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Pilih Paket Bank Soal Asal <span class="text-rose-600">*</span>
                    </label>
                    <select name="source_bank_id" id="copy_source_bank" required x-model="copyBankId"
                            class="{{ $kendali }} w-full">
                        <option value="">— Pilih Paket yang Akan Disalin —</option>
                        @foreach ($banks as $b)
                            <option value="{{ $b->id }}">{{ $b->code }} - {{ $b->name }} ({{ $b->questions_count }} Soal)</option>
                        @endforeach
                    </select>
                    <p class="mt-2.5 flex items-start gap-1.5 text-[0.72rem] leading-relaxed text-slate-500 dark:text-slate-400">
                        <i class="bi bi-info-circle mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                        <span>Semua butir soal, opsi jawaban, gambar, dan bobot akan disalin secara otomatis ke paket baru dengan kode unik.</span>
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-line bg-slate-50/70 px-4 py-3 dark:border-slate-700 dark:bg-slate-850">
                    <x-admin::button variant="secondary" size="sm" @click="copyModalOpen = false">Batal</x-admin::button>
                    <x-admin::button variant="success" size="sm" icon="bi bi-copy" type="submit" id="btnSubmitCopy">Duplikasi Sekarang</x-admin::button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── 6. Modal restore bank soal ──────────────────────────────────────────── --}}
<div x-show="restoreModalOpen" x-cloak class="fixed inset-0 z-[1050]"
     @keydown.escape.window="restoreModalOpen = false">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" x-show="restoreModalOpen" x-transition.opacity
         @click="restoreModalOpen = false" aria-hidden="true"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div id="modalRestoreBank" role="dialog" aria-modal="true" aria-labelledby="judulModalRestore"
             class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl dark:border-slate-700 dark:bg-slate-800"
             x-show="restoreModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-3">
            <div class="flex items-center justify-between gap-3 bg-cyan-600 px-4 py-3 text-white">
                <h2 class="text-sm font-bold flex items-center" id="judulModalRestore">
                    <i class="bi bi-file-earmark-zip me-2" aria-hidden="true"></i> Restore Bank Soal (JSON)
                </h2>
                <button type="button" class="text-lg leading-none text-white/80 transition hover:text-white"
                        @click="restoreModalOpen = false" aria-label="Tutup">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <form id="formRestoreBank" @submit.prevent="submitRestoreBank()">
                <div class="p-4 text-xs">
                    <label for="restore_file_input" class="mb-2 block text-xs font-bold text-slate-700 dark:text-slate-200">File Backup (.json) <span class="text-rose-600">*</span></label>
                    <div class="rounded-xl border-2 border-dashed border-line bg-slate-50/50 p-6 text-center transition-colors hover:border-cyan-500 hover:bg-cyan-50/20 dark:border-slate-700 dark:bg-slate-850/50 dark:hover:border-cyan-400">
                        <i class="bi bi-cloud-arrow-up text-4xl text-cyan-600 dark:text-cyan-400" aria-hidden="true"></i>
                        <p class="mb-1 mt-2 font-semibold text-slate-700 dark:text-slate-200">Pilih file backup hasil ekspor bank soal</p>
                        <p class="mb-3 text-[0.72rem] leading-relaxed text-slate-500 dark:text-slate-400">
                            Bank beserta seluruh butir soalnya ikut dipulihkan dengan kode unik baru.
                        </p>
                        <input type="file" name="backup_file" id="restore_file_input" accept=".json,application/json"
                               required class="{{ $kendali }} mx-auto w-full max-w-xs">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-line bg-slate-50/70 px-4 py-3 dark:border-slate-700 dark:bg-slate-850">
                    <x-admin::button variant="secondary" size="sm" @click="restoreModalOpen = false">Batal</x-admin::button>
                    <x-admin::button variant="info" size="sm" icon="bi bi-upload" type="submit" id="btnSubmitRestore">Restore Paket</x-admin::button>
                </div>
            </form>
        </div>
    </div>
</div>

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
                    if (ikon) ikon.className = 'bi bi-lock-fill mt-0.5';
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

    // ── Duplikasi bank soal ─────────────────────────────────────────────────
    function quickCopy(bankId) {
        cbtConfirm('Seluruh butir soal dan konfigurasi bank akan disalin menjadi paket baru.', {
            title: 'Duplikasi Bank Soal?', okText: 'Ya, Duplikasi', icon: 'question'
        }).then((setuju) => {
            if (setuju) doCopy(bankId);
        });
    }

    function doCopy(bankId) {
        const tombol = document.getElementById('btnSubmitCopy');
        if (tombol) tombol.disabled = true;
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
            if (tombol) tombol.disabled = false;

            if (ok && data.success) {
                cbtToast('success', data.message || 'Bank soal berhasil diduplikasi.');
                setTimeout(() => location.reload(), 900);
            } else {
                cbtToast('error', data.message || 'Terjadi kesalahan saat menyalin bank soal.');
            }
        })
        .catch(() => {
            if (tombol) tombol.disabled = false;
            cbtToast('error', 'Gagal berkomunikasi dengan server.');
        });
    }

    function submitCopyBank() {
        const pilihan = document.getElementById('copy_source_bank');
        if (!pilihan.value) {
            cbtToast('warning', 'Silakan pilih paket bank soal yang ingin disalin.');
            return;
        }
        doCopy(pilihan.value);
    }

    // ── Hapus satu bank soal ────────────────────────────────────────────────
    // Nama paket dibaca dari data-name, bukan dari argumen onclick: nilai berisi
    // kutipan merusak markup atribut kalau hanya di-addslashes().
    function deleteSingleBank(id, tombolEl) {
        const nama = tombolEl && tombolEl.dataset ? tombolEl.dataset.name : '';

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
    }

    // ── Hapus massal ────────────────────────────────────────────────────────
    function bulkDeleteAction() {
        const terpilih = Array.from(document.querySelectorAll('.check-bank-item:checked')).map((el) => el.value);
        if (terpilih.length === 0) return;

        cbtConfirm(terpilih.length + ' bank soal terpilih akan dihapus. Paket yang sedang dipakai ujian aktif otomatis dilewati.', {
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
                body: JSON.stringify({ ids: terpilih })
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
    }

    // ── Restore dari berkas backup ──────────────────────────────────────────
    function submitRestoreBank() {
        const inputBerkas = document.getElementById('restore_file_input');
        if (!inputBerkas.files.length) {
            cbtToast('warning', 'Silakan pilih file backup terlebih dahulu.');
            return;
        }

        const tombol = document.getElementById('btnSubmitRestore');
        const berkas = inputBerkas.files[0];
        const pembaca = new FileReader();

        pembaca.onload = function (e) {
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

            if (tombol) tombol.disabled = true;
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
                if (tombol) tombol.disabled = false;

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
                if (tombol) tombol.disabled = false;
                cbtToast('error', 'Gagal memproses restore ke server.');
            });
        };

        pembaca.readAsText(berkas);
    }
</script>
@endpush
