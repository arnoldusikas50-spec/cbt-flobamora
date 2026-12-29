@extends('layouts.cbt_admin')

@php
    $paginatorCards = $cards ?? $kartus;
    $currentPage   = $paginatorCards->currentPage();
    $totalItems    = $paginatorCards->total();
    $perPageVal    = $per_page ?? 15;
    $noStart       = $paginatorCards->firstItem() ?? 0;
    $noEnd         = $paginatorCards->lastItem()  ?? 0;
    $hasFilter     = (! empty($q) || ! empty($filter_mapel_id) || ! empty($filter_jenis_id)
                    || ! empty($filter_tp_id) || ! empty($filter_smt_id) || ! empty($filter_status));
    $colCount      = ($can_manage ?? false) ? 8 : 7;

    // ── Pengurutan kolom: arah aktif + panah + tooltip tiap kolom ────────
    $sortNow = $sort ?? '';
    $dirNow  = ($dir ?? 'desc') === 'asc' ? 'asc' : 'desc';
    $sortMeta = function (string $key) use ($sortNow, $dirNow): array {
        $active = $sortNow === $key;

        return [
            'aria'  => $active ? ($dirNow === 'asc' ? 'ascending' : 'descending') : 'none',
            'arrow' => $active ? ($dirNow === 'asc' ? '▲' : '▼') : '',
            'title' => $active
                ? ('Diurutkan ' . ($dirNow === 'asc' ? 'menaik' : 'menurun') . ' — klik untuk membalik')
                : 'Klik untuk mengurutkan kolom ini',
        ];
    };
    $smJudul    = $sortMeta('judul');
    $smMapel    = $sortMeta('mapel');
    $smPenyusun = $sortMeta('penyusun');
    $smButir    = $sortMeta('butir');

    $inp = 'h-9 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $inpSel = 'h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';
    $btnBase = 'inline-flex items-center justify-center gap-1.5 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnGhost = $btnBase . ' border border-line-strong bg-surface px-3 py-1.5 text-ink-strong hover:bg-surface-muted focus-visible:ring-slate-400';
    $btnPrimary = $btnBase . ' bg-primary-600 px-3.5 py-1.5 text-white shadow-xs hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnDanger = $btnBase . ' bg-rose-600 px-3 py-1.5 text-white shadow-xs hover:bg-rose-700 focus-visible:ring-rose-500';
    $badgePill = 'inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[0.65rem] font-semibold';
    $modalOverlay = 'fixed inset-0 z-[1055] flex items-start justify-center overflow-y-auto bg-slate-900/55 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl';
    $modalHead = 'flex items-start justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3';
    $modalBody = 'p-5';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3';
    $modalTitle = 'flex items-center gap-2 text-sm font-bold text-ink-strong';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';
@endphp

@section('title', 'Kartu Soal')
@section('page-title', 'Kartu Soal')
@section('page-icon', 'ri-movie-line')
@section('page-subtitle')
    <i class="ri ri-calendar-2-line mr-1"></i>{{ $tp_active->year ?? '-' }} &mdash;
    Semester {{ $smt_active->semester ?? ($smt_active->name ?? '-') }} &bull; Kelola Kisi-kisi Kartu Soal dan Paket Butir Ujian
@endsection

@section('styles')
<style>
/* Sticky thead + area gulir tabel */
.ks-table-wrap {
    max-height: 62vh;
    overflow: auto;
    -webkit-overflow-scrolling: touch;
}
#tableKartu thead th {
    position: sticky;
    top: 0;
    z-index: 5;
    font-size: 0.68rem;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}
.ks-revisi-hint { font-size: 0.78rem; }

/* Header kolom yang bisa diurutkan */
.ks-th-sort { white-space: nowrap; }
.ks-sort-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.15rem;
    font: inherit;
    font-weight: inherit;
    letter-spacing: inherit;
    text-transform: inherit;
    color: inherit;
    background: none;
    border: 0;
    padding: 0;
    cursor: pointer;
}
.ks-sort-btn:hover { color: #4f46e5; }
.ks-sort-btn:focus-visible {
    outline: 2px solid #0b5fef;
    outline-offset: 2px;
    border-radius: 4px;
}
.ks-sort-ind { font-size: 0.68rem; color: #4f46e5; }
</style>
@endsection

@section('content')
        {{-- ── Kartu Utama: Toolbar, Filter & Daftar Kartu Soal ── --}}
        <x-admin::card class="mb-4 overflow-hidden" padding="p-0">
            {{-- Toolbar atas --}}
            <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-line bg-surface-muted/40 px-4 py-2.5">
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-primary-500/10 text-primary-600 dark:text-primary-400">
                        <i class="ri ri-layout-column-line text-sm" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h6 class="text-sm font-bold text-ink-strong leading-tight">Daftar Kisi-kisi Kartu Soal</h6>
                        <small class="text-[0.68rem] text-ink-muted">Ditemukan <strong class="text-ink-strong">{{ $totalItems }}</strong> kartu soal</small>
                    </div>
                </div>

                <div class="ms-auto flex flex-wrap items-center gap-2">
                    <a href="{{ route('cbt.guru.tujuan.index') }}"
                        class="{{ $btnGhost }}"
                        title="Buka modul Tujuan Pembelajaran">
                        <i class="ri ri-focus-3-line text-sky-600" aria-hidden="true"></i>Tujuan Pembelajaran
                    </a>
                    <a href="{{ route('cbt.admin.bank_soal') }}"
                        class="{{ $btnGhost }}"
                        title="Buka modul Bank Soal CBT">
                        <i class="ri ri-archive-line text-ink-muted" aria-hidden="true"></i>Bank Soal
                    </a>
                    @if($can_manage ?? false)
                        <a href="{{ route('cbt.kartu_soal.create') }}" class="{{ $btnPrimary }}">
                            <i class="ri ri-add-line" aria-hidden="true"></i>Buat Kartu Soal
                        </a>
                    @endif
                </div>
            </div>

            {{-- Filter bar kompak --}}
            <div class="border-b border-line bg-surface px-4 py-3">
                <form method="GET" action="{{ route('cbt.kartu_soal.index') }}" id="filterForm">
                    <input type="hidden" name="per_page" value="{{ (int) $perPageVal }}">
                    <input type="hidden" name="sort" value="{{ $sortNow }}">
                    <input type="hidden" name="dir" value="{{ $dirNow }}">
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-12">

                        {{-- Search --}}
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label for="inputSearch" class="sr-only">Pencarian</label>
                            <div class="relative">
                                <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-ink-muted"></i>
                                <input class="{{ $inpSel }} pl-8 pr-8" name="q" id="inputSearch" value="{{ e($q ?? '') }}"
                                    placeholder="Cari judul, materi, atau guru...">
                                <button type="button" id="ksClearSearch" title="Hapus pencarian" aria-label="Hapus pencarian"
                                    class="absolute right-1.5 top-1/2 hidden -translate-y-1/2 rounded-full p-1 text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong">
                                    <i class="ri ri-close-circle-fill"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Mata Pelajaran --}}
                        <div class="lg:col-span-2">
                            <label for="filterMapel" class="sr-only">Mata Pelajaran</label>
                            <select id="filterMapel" class="{{ $inpSel }}" name="mapel_id" onchange="this.form.submit()" aria-label="Mata pelajaran">
                                <option value="">Semua Mapel</option>
                                @foreach($mapels ?? [] as $m)
                                    <option value="{{ $m->id }}" {{ (int)($filter_mapel_id ?? 0) == $m->id ? 'selected' : '' }}>
                                        {{ mb_strimwidth($m->name ?? '-', 0, 32, '...') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Jenis Ujian --}}
                        <div class="lg:col-span-2">
                            <label for="filterJenis" class="sr-only">Jenis Ujian</label>
                            <select id="filterJenis" class="{{ $inpSel }}" name="id_jenis" onchange="this.form.submit()" aria-label="Jenis ujian">
                                <option value="">Semua Jenis</option>
                                @foreach($jenis_ujian ?? [] as $j)
                                    <option value="{{ $j->id }}" {{ (int)($filter_jenis_id ?? 0) == $j->id ? 'selected' : '' }}>
                                        {{ $j->optionLabel() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Status --}}
                        <div class="lg:col-span-2">
                            <label for="filterStatus" class="sr-only">Status</label>
                            <select id="filterStatus" class="{{ $inpSel }}" name="status" onchange="this.form.submit()" aria-label="Status">
                                <option value="">Semua Status</option>
                                <option value="draft"     {{ ($filter_status ?? '') === 'draft'     ? 'selected' : '' }}>Draft</option>
                                <option value="submitted" {{ ($filter_status ?? '') === 'submitted' ? 'selected' : '' }}>Menunggu Review</option>
                                <option value="approved"  {{ ($filter_status ?? '') === 'approved'  ? 'selected' : '' }}>Disetujui</option>
                                <option value="revision"  {{ ($filter_status ?? '') === 'revision'  ? 'selected' : '' }}>Perlu Revisi</option>
                                <option value="rejected"  {{ ($filter_status ?? '') === 'rejected'  ? 'selected' : '' }}>Ditolak</option>
                            </select>
                        </div>

                        {{-- Tahun + Semester --}}
                        <div class="lg:col-span-2">
                            <div class="grid grid-cols-2 gap-1.5">
                                <select class="{{ $inpSel }}" name="tp_id" onchange="this.form.submit()" title="Tahun Pelajaran" aria-label="Tahun pelajaran">
                                    <option value="">Thn</option>
                                    @foreach($tp_options ?? [] as $tp)
                                        <option value="{{ $tp->id }}" {{ (int)($filter_tp_id ?? 0) == $tp->id ? 'selected' : '' }}>
                                            {{ $tp->year ?? '-' }}
                                        </option>
                                    @endforeach
                                </select>
                                <select class="{{ $inpSel }}" name="smt_id" onchange="this.form.submit()" title="Semester" aria-label="Semester">
                                    <option value="">Smt</option>
                                    @foreach($smt_options ?? [] as $smt)
                                        <option value="{{ $smt->id }}" {{ (int)($filter_smt_id ?? 0) == $smt->id ? 'selected' : '' }}>
                                            {{ $smt->semester ?? ($smt->name ?? '-') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Terapkan & Reset --}}
                        <div class="flex items-center justify-end gap-1.5 lg:col-span-1">
                            @if($hasFilter)
                                <a href="{{ route('cbt.kartu_soal.index') }}"
                                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-rose-300 bg-surface text-rose-600 transition hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-950/30"
                                    title="Reset Filter" aria-label="Reset Filter">
                                    <i class="ri ri-close-circle-line"></i>
                                </a>
                            @endif
                            <button class="inline-flex h-9 flex-1 items-center justify-center gap-1 rounded-lg bg-primary-600 px-3 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-700" type="submit" title="Terapkan Filter">
                                <i class="ri ri-filter-3-line" aria-hidden="true"></i>
                                <span class="lg:sr-only">Terapkan</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="p-0">

                {{-- Floating Bulk Action Bar --}}
                @if($can_manage ?? false)
                <div id="bulkBarKartu" class="hidden items-center justify-between gap-2 border-b border-amber-200 bg-amber-50 px-4 py-2 dark:border-amber-900/60 dark:bg-amber-950/30">
                    <div class="text-xs font-bold text-ink-strong">
                        <span id="bulkCountKartu">0</span> kartu dipilih
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" class="{{ $btnGhost }}" id="btnClearBulkKartu">Batalkan</button>
                        <button type="button" class="{{ $btnDanger }}" id="btnBulkDeleteKartu">
                            <i class="ri ri-delete-bin-line"></i>Hapus Terpilih
                        </button>
                    </div>
                </div>
                @endif

                <div class="ks-table-wrap">
                    <table class="w-full border-collapse text-xs" id="tableKartu">
                        <thead>
                            <tr class="border-b border-line bg-surface-muted text-ink-muted">
                                @if($can_manage ?? false)
                                <th scope="col" class="w-10 bg-surface-muted px-3 py-2.5 text-center">
                                    <input type="checkbox" class="h-4 w-4 rounded border-line-strong accent-primary-600" id="checkAllKartu" title="Pilih semua">
                                </th>
                                @endif
                                <th scope="col" class="w-12 bg-surface-muted px-3 py-2.5 text-center font-bold">No</th>
                                <th scope="col" class="bg-surface-muted px-3 py-2.5 text-left font-bold ks-th-sort" aria-sort="{{ $smJudul['aria'] }}">
                                    <button type="button" class="ks-sort-btn" onclick="kartuSort('judul')" title="{{ $smJudul['title'] }}">Informasi Kartu Soal<span class="ks-sort-ind" aria-hidden="true">{{ $smJudul['arrow'] }}</span></button>
                                </th>
                                <th scope="col" class="bg-surface-muted px-3 py-2.5 text-left font-bold ks-th-sort" aria-sort="{{ $smMapel['aria'] }}">
                                    <button type="button" class="ks-sort-btn" onclick="kartuSort('mapel')" title="{{ $smMapel['title'] }}">Mata Pelajaran<span class="ks-sort-ind" aria-hidden="true">{{ $smMapel['arrow'] }}</span></button>
                                </th>
                                <th scope="col" class="bg-surface-muted px-3 py-2.5 text-left font-bold">Jenis &amp; Periode</th>
                                <th scope="col" class="bg-surface-muted px-3 py-2.5 text-left font-bold ks-th-sort" aria-sort="{{ $smPenyusun['aria'] }}">
                                    <button type="button" class="ks-sort-btn" onclick="kartuSort('penyusun')" title="{{ $smPenyusun['title'] }}">Penyusun<span class="ks-sort-ind" aria-hidden="true">{{ $smPenyusun['arrow'] }}</span></button>
                                </th>
                                <th scope="col" class="bg-surface-muted px-3 py-2.5 text-center font-bold ks-th-sort" aria-sort="{{ $smButir['aria'] }}">
                                    <button type="button" class="ks-sort-btn" onclick="kartuSort('butir')" title="{{ $smButir['title'] }}">Butir<span class="ks-sort-ind" aria-hidden="true">{{ $smButir['arrow'] }}</span></button>
                                </th>
                                <th scope="col" class="w-40 bg-surface-muted px-3 py-2.5 text-center font-bold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                        @forelse($cards as $noIdx => $c)
                            @php
                                $wf = strtolower($c->status ?? 'draft');
                                [$wfText, $wfBadge, $wfIcon, $borderKiri] = match($wf) {
                                    'approved'  => ['Disetujui',         'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300', 'checkbox-circle-fill', 'border-l-2 border-l-emerald-500'],
                                    'submitted' => ['Menunggu Validasi', 'border-sky-300 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',                         'timer-flash-line',     'border-l-2 border-l-sky-500'],
                                    'revision', 'revisi' => ['Perlu Revisi', 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',           'error-warning-fill',   'border-l-2 border-l-amber-500'],
                                    'rejected'  => ['Ditolak',           'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',                     'close-circle-fill',    'border-l-2 border-l-rose-500'],
                                    default     => ['Draft',             'border-line bg-surface-muted text-ink-muted',                                                                               'edit-fill',            'border-l-2 border-l-transparent'],
                                };
                                $bankUsage     = (int) ($c->total_bank_dipakai ?? 0);
                                $revisiNote    = in_array($wf, ['revision', 'revisi', 'rejected'], true) ? trim((string)($c->approval_note ?? '')) : '';
                                $revisiNoteShort = $revisiNote !== '' ? mb_strimwidth($revisiNote, 0, 110, '…') : '';
                                $uuid          = $c->sync_uuid ?? $c->id;
                                $namaMapel     = $c->subject->name ?? '-';
                                $namaGuru      = $c->creator->name ?? ($c->teacher->name ?? 'Admin');
                                $kodeJenis     = $c->examType?->code;
                                $namaJenis     = $c->examType->name ?? '-';
                                $tahun         = $c->academicYear->year ?? '-';
                                $namaSmt       = $c->academicSemester->semester ?? ($c->academicSemester->name ?? '-');
                                $totalItem     = (int)($c->total_item ?? 0);
                                $totalEst      = $c->items->sum('estimasi_waktu') ?? 0;
                                $no            = ($noStart ?? 1) + $noIdx;
                            @endphp
                            <tr class="transition hover:bg-surface-muted/60 {{ $borderKiri }}">
                                @if($can_manage ?? false)
                                <td class="px-3 py-2.5 text-center">
                                    <input type="checkbox" class="kartu-check h-4 w-4 rounded border-line-strong accent-primary-600"
                                        value="{{ $uuid }}"
                                        data-locked="{{ $bankUsage > 0 ? '1' : '0' }}"
                                        title="{{ $bankUsage > 0 ? 'Dipakai '.$bankUsage.' bank aktif — hapus biasa dilewati, hapus paksa memutus relasi' : 'Pilih untuk hapus massal' }}">
                                </td>
                                @endif
                                <td class="px-3 py-2.5 text-center font-mono text-[0.7rem] font-semibold text-ink-muted">{{ $no }}</td>

                                {{-- Informasi Kartu Soal --}}
                                <td class="px-3 py-2.5">
                                    <div class="flex min-w-0 flex-col">
                                        <a href="{{ route('cbt.kartu_soal.show', ['id' => $c->id, 'view' => 'html']) }}"
                                            class="mb-1 block max-w-[280px] truncate text-xs font-bold text-ink-strong transition hover:text-primary-600 dark:hover:text-primary-400"
                                            title="{{ e($c->judul ?? '') }}">
                                            {{ e($c->judul ?? '') }}
                                        </a>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="{{ $badgePill }} {{ $wfBadge }}">
                                                <i class="ri ri-{{ $wfIcon }}"></i>{{ $wfText }}
                                            </span>
                                            @if($bankUsage > 0)
                                                <span class="inline-flex items-center gap-1 text-[0.66rem] font-semibold text-purple-700 dark:text-purple-400" title="Telah dibuat menjadi {{ $bankUsage }} paket bank soal">
                                                    <i class="ri ri-archive-line"></i>{{ $bankUsage }} bank
                                                </span>
                                            @endif
                                        </div>
                                        @if($revisiNoteShort !== '')
                                            <div class="ks-revisi-hint mt-1 flex items-start gap-1 {{ $wf === 'rejected' ? 'text-rose-700 dark:text-rose-400' : 'text-amber-700 dark:text-amber-400' }}" title="{{ e($revisiNote) }}">
                                                <i class="ri {{ $wf === 'rejected' ? 'ri-close-circle-fill' : 'ri-chat-quote-fill' }} mt-0.5 shrink-0"></i>
                                                <span class="max-w-[280px] truncate font-medium">{{ e($revisiNoteShort) }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                {{-- Mata Pelajaran & Kelas (teks bersih tanpa badge berlebihan) --}}
                                <td class="px-3 py-2.5">
                                    <div class="text-xs font-semibold text-ink-strong leading-snug">{{ e($namaMapel) }}</div>
                                    @if(!empty($c->level))
                                        <div class="mt-0.5 text-[0.68rem] text-ink-muted">Kelas {{ e($c->level) }}</div>
                                    @endif
                                </td>

                                {{-- Jenis & Periode --}}
                                <td class="px-3 py-2.5">
                                    <div class="flex flex-col items-start gap-0.5">
                                        @if($kodeJenis)
                                            <span class="inline-flex items-center rounded bg-primary-500/10 px-1.5 py-0.5 font-mono text-[0.65rem] font-semibold text-primary-700 dark:text-primary-400" title="{{ e($namaJenis) }}">{{ e($kodeJenis) }}</span>
                                        @else
                                            <span class="text-[0.7rem] text-ink-muted">{{ e($namaJenis) }}</span>
                                        @endif
                                        <span class="text-[0.68rem] text-ink-muted whitespace-nowrap">
                                            {{ e($tahun) }} · Smt {{ e($namaSmt) }}
                                        </span>
                                    </div>
                                </td>

                                {{-- Penyusun --}}
                                <td class="px-3 py-2.5">
                                    <div class="text-xs font-medium text-ink-strong leading-snug">{{ e($namaGuru) }}</div>
                                </td>

                                {{-- Estimasi & Butir --}}
                                <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                    <div class="font-mono text-xs font-bold text-ink-strong">{{ $totalItem }} soal</div>
                                    <div class="text-[0.66rem] text-ink-muted">{{ $totalEst }} mnt</div>
                                </td>

                                {{-- Aksi (seragam dengan bank_soal & ruang) --}}
                                <td class="whitespace-nowrap px-3 py-2.5 text-center">
                                    <div class="inline-flex flex-nowrap items-center justify-center gap-1.5" x-data="{ menuOpen: false }">
                                        @if($can_manage ?? false)
                                            <a href="{{ route('cbt.kartu_soal.edit', ['id' => $c->id]) }}"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]"
                                                title="Edit Master Kartu" aria-label="Edit kartu soal">
                                                <i class="ri ri-edit-line" aria-hidden="true"></i>
                                            </a>
                                        @endif

                                        <a href="{{ route('cbt.kartu_soal.show', ['id' => $c->id, 'view' => 'html']) }}"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#0b5fef_22%,transparent)] bg-[color-mix(in_srgb,#0b5fef_12%,transparent)] text-[#0a53d3] hover:border-[#0a53d3] hover:bg-[#0a53d3]"
                                            title="Kelola / Detail Butir Soal" aria-label="Detail kartu soal">
                                            <i class="ri ri-search-line" aria-hidden="true"></i>
                                        </a>

                                        @if($can_manage ?? false)
                                            <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626] btnDeleteKartu"
                                                data-uuid="{{ e($uuid) }}"
                                                data-judul="{{ e($c->judul ?? '') }}"
                                                title="{{ $bankUsage > 0 ? 'Hapus (dipakai '.$bankUsage.' bank aktif)' : 'Hapus Kartu Soal' }}" aria-label="Hapus kartu soal">
                                                <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                            </button>
                                        @endif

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
                                                <a href="{{ route('cbt.kartu_soal.print_pdf', ['id' => $c->id]) }}" target="_blank"
                                                   @click="menuOpen = false"
                                                   class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-ink-strong no-underline transition hover:bg-surface-muted">
                                                    <i class="ri ri-printer-line text-teal-600" aria-hidden="true"></i>
                                                    Cetak PDF Kartu Soal
                                                </a>
                                                <button type="button"
                                                    @click="menuOpen = false"
                                                    class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-medium text-ink-strong transition hover:bg-surface-muted btnGenBankIndex"
                                                    data-id="{{ (int)$c->id }}"
                                                    data-clean="{{ e(preg_replace('/[^a-zA-Z0-9]/', '', $c->judul ?? 'SOAL')) }}"
                                                    data-judul="{{ e($c->judul ?? '') }}">
                                                    <i class="ri ri-archive-line text-amber-600" aria-hidden="true"></i>
                                                    Generate Bank Soal
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $colCount }}" class="px-4 py-12 text-center text-slate-500">
                                    <div class="flex flex-col items-center">
                                        <div class="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-primary-100">
                                            <i class="ri ri-inbox-line text-2xl text-primary-600"></i>
                                        </div>
                                        <h6 class="mb-1 text-sm font-bold text-slate-800">Belum ada data Kartu Soal</h6>
                                        <p class="mx-auto mb-3 max-w-[380px] text-xs text-slate-500">
                                            Silakan buat master kartu soal baru untuk mulai menyusun butir kisi-kisi dan paket ujian.
                                        </p>
                                        @if($can_manage ?? false)
                                            <a href="{{ route('cbt.kartu_soal.create') }}" class="{{ $btnPrimary }}">
                                                <i class="ri ri-add-line"></i>Buat Kartu Soal
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ── Card Footer: Pagination ── --}}
            <div class="border-t border-slate-200 px-3 py-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <div>
                            Menampilkan <span class="font-bold text-slate-800">{{ $noStart ?: 0 }}</span>
                            – <span class="font-bold text-slate-800">{{ $noEnd ?: 0 }}</span>
                            dari <span class="font-bold text-slate-800">{{ $totalItems }}</span> data Kartu Soal
                        </div>
                        <div class="flex items-center gap-1">
                            <span>Tampilkan</span>
                            <select id="selectPerPage" class="{{ $inpSel }} w-auto" onchange="changePerPage(this.value)" aria-label="Baris per halaman">
                                @foreach([10,15,20,25,50,100] as $pp)
                                    <option value="{{ $pp }}" {{ (int)$perPageVal === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                                @endforeach
                            </select>
                            <span>baris</span>
                        </div>
                    </div>

                    @if($paginatorCards->lastPage() > 1)
                    <nav aria-label="Navigasi Halaman Kartu Soal">
                        <ul class="flex flex-wrap items-center gap-1">
                            @php
                                $pgBase = 'inline-flex h-8 min-w-[32px] items-center justify-center rounded-lg border px-2 text-xs font-semibold no-underline transition';
                                $pgLive = 'border-slate-200 bg-white text-primary-600 hover:border-primary-400 hover:bg-primary-50';
                                $pgDead = 'pointer-events-none border-slate-200 bg-slate-50 text-slate-400';
                            @endphp
                            {{-- First & Prev --}}
                            <li>
                                <a class="{{ $pgBase }} {{ $paginatorCards->onFirstPage() ? $pgDead : $pgLive }}" href="{{ $paginatorCards->url(1) }}" title="Halaman Pertama"><i class="ri ri-arrow-left-double-line"></i></a>
                            </li>
                            <li>
                                <a class="{{ $pgBase }} {{ $paginatorCards->onFirstPage() ? $pgDead : $pgLive }}" href="{{ $paginatorCards->previousPageUrl() }}" title="Sebelumnya"><i class="ri ri-arrow-left-s-line"></i></a>
                            </li>
                            {{-- Smart window --}}
                            @php
                                $startPage = max(1, $currentPage - 2);
                                $endPage   = min($paginatorCards->lastPage(), $currentPage + 2);
                            @endphp
                            @if($startPage > 1)
                                <li><a class="{{ $pgBase }} {{ $pgLive }}" href="{{ $paginatorCards->url(1) }}">1</a></li>
                                @if($startPage > 2)<li><span class="{{ $pgBase }} {{ $pgDead }}">…</span></li>@endif
                            @endif
                            @for($p = $startPage; $p <= $endPage; $p++)
                                <li>
                                    <a class="{{ $pgBase }} {{ $p == $currentPage ? 'border-primary-600 bg-primary-600 text-white shadow-sm' : $pgLive }}"
                                        href="{{ $paginatorCards->url($p) }}">{{ $p }}</a>
                                </li>
                            @endfor
                            @if($endPage < $paginatorCards->lastPage())
                                @if($endPage < $paginatorCards->lastPage() - 1)<li><span class="{{ $pgBase }} {{ $pgDead }}">…</span></li>@endif
                                <li><a class="{{ $pgBase }} {{ $pgLive }}" href="{{ $paginatorCards->url($paginatorCards->lastPage()) }}">{{ $paginatorCards->lastPage() }}</a></li>
                            @endif
                            {{-- Next & Last --}}
                            <li>
                                <a class="{{ $pgBase }} {{ $paginatorCards->hasMorePages() ? $pgLive : $pgDead }}" href="{{ $paginatorCards->nextPageUrl() }}" title="Selanjutnya"><i class="ri ri-arrow-right-s-line"></i></a>
                            </li>
                            <li>
                                <a class="{{ $pgBase }} {{ $paginatorCards->hasMorePages() ? $pgLive : $pgDead }}" href="{{ $paginatorCards->url($paginatorCards->lastPage()) }}" title="Terakhir"><i class="ri ri-arrow-right-double-line"></i></a>
                            </li>
                        </ul>
                    </nav>
                    @endif
                </div>
            </div>

            <div class="rounded-b-2xl border-t border-slate-200 bg-slate-50/70 p-3">
                <small class="flex items-center gap-2 text-xs text-slate-500">
                    <i class="ri ri-information-fill text-primary-600"></i>
                    <span>Kartu Soal adalah kisi-kisi master yang dapat di-generate menjadi <strong>Paket Bank Soal CBT</strong> secara otomatis atau diekspor ke format dokumen cetak resmi.</span>
                </small>
            </div>
        </x-admin::card>

{{-- ── Modal Generate Bank Soal Baru ── --}}
<div id="modalIndexGenBank" role="dialog" aria-modal="true" aria-labelledby="modalIdxGenTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalIndexGenBank'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-xl">
        <form id="formIndexGenBank" onsubmit="submitIndexGenBank(event)">
            @csrf
            <input type="hidden" name="kartu_id" id="idx_kartu_id" value="">
            <div class="flex items-start justify-between gap-3 bg-primary-600 px-5 py-3 text-white">
                <h5 class="flex items-center gap-2 text-sm font-bold" id="modalIdxGenTitle">
                    <i class="ri ri-archive-line"></i>Buat Paket Soal / Bank Soal Baru
                </h5>
                <button type="button" class="-mr-2 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-primary-100 transition hover:bg-white/15 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70" @click="$store.modals.hide()" aria-label="Close"><i class="ri ri-close-line"></i></button>
            </div>
            <div class="max-h-[75vh] overflow-y-auto {{ $modalBody }}">
                <div class="mb-3 flex items-start gap-2 rounded-xl border border-sky-300 bg-sky-50 px-3 py-2 text-xs text-sky-800">
                    <i class="ri ri-information-fill mt-0.5 shrink-0"></i>
                    <span>Fitur ini akan membuat <strong>Paket Soal Baru (Bank Soal)</strong> dan secara otomatis mengkloning butir soal dari Kisi-kisi Kartu Soal <strong id="idx_target_judul"></strong>.</span>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Kode Bank Soal / Paket <span class="text-red-600">*</span></label>
                    <input type="text" name="bank_kode" id="idx_bank_kode" class="{{ $inp }}" placeholder="Contoh: PAS-MAT11-A" required>
                    <small class="mt-1 block text-[0.7rem] text-slate-500">Kode unik paket soal ujian.</small>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Nama Paket Soal</label>
                    <input type="text" name="bank_nama" id="idx_bank_nama" class="{{ $inp }}" placeholder="Contoh: Paket Soal A - PAS Matematika Kelas 11">
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Jenis Sub-Tes</label>
                    <select name="subtes_code" id="idx_subtes_code" class="{{ $inp }}">
                        @foreach (\App\Models\QuestionBank::subtesOptionGroups() as $groupLabel => $groupItems)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach ($groupItems as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <small class="mt-1 block text-[0.7rem] text-slate-500">Pilih sub-tes untuk pengelompokan bank soal.</small>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Pilihan Butir Soal yang Di-generate</label>
                    <select name="mode_soal" id="idx_mode_soal" class="{{ $inp }}">
                        <option value="all">🟢 Semua Soal (100% Butir Kisi-kisi)</option>
                        <option value="ganjil">🔵 Nomor Ganjil Sahaja (Paket A)</option>
                        <option value="genap">🟠 Nomor Genap Sahaja (Paket B)</option>
                    </select>
                </div>

                <div class="mb-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500" type="checkbox" name="acak_opsi" id="idx_acak_opsi" value="1">
                        Acak Urutan Pilihan Jawaban (A-E)
                    </label>
                </div>

                <div>
                    <input type="hidden" name="jumlah_paket" value="1">
                    <small class="text-[0.7rem] text-slate-500">Paket A = kloning butir kartu. Untuk Paket B, generate lagi dengan mode Nomor Genap.</small>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}" id="btnSubmitIdxGenBank">
                    <i class="ri ri-archive-line"></i>Buat Paket Soal Baru
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Overlay Progress Generate --}}
<div id="modalIdxGenBankProgress" role="dialog" aria-modal="true" aria-labelledby="idxGenProgressTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalIdxGenBankProgress'" x-cloak x-transition.opacity
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-sm p-5 text-center">
        <span class="mx-auto inline-block h-12 w-12 animate-spin rounded-full border-[3px] border-primary-500 border-t-transparent" role="status"></span>
        <h6 class="mt-3 mb-1 text-sm font-bold text-slate-800" id="idxGenProgressTitle">Membuat paket soal...</h6>
        <p class="mb-2 text-xs text-slate-500" id="idx_gen_bank_progress_txt">Menyiapkan paket...</p>
        <div class="h-1.5 overflow-hidden rounded-full bg-slate-200">
            <div class="h-full w-full animate-pulse rounded-full bg-primary-500"></div>
        </div>
        <p class="mt-3 text-xs text-slate-500">Bisa memakan waktu beberapa menit. <strong>Jangan tutup halaman</strong> selama proses berjalan.</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
function changePerPage(val) {
    const form = document.getElementById('filterForm');
    if (form) {
        form.querySelector('input[name="per_page"]').value = val;
        form.submit();
    } else {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', val);
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }
}

/* Klik header kolom: kolom sama membalik arah, kolom lain mulai dari menaik. */
function kartuSort(key) {
    const form = document.getElementById('filterForm');
    if (!form) return;
    const sortEl = form.querySelector('input[name="sort"]');
    const dirEl  = form.querySelector('input[name="dir"]');
    const curSort = sortEl ? sortEl.value : '';
    const curDir  = dirEl ? dirEl.value : '';
    const nextDir = (curSort === key && curDir === 'asc') ? 'desc' : 'asc';
    if (sortEl) sortEl.value = key;
    if (dirEl)  dirEl.value = nextDir;
    form.submit();
}

document.addEventListener('DOMContentLoaded', function () {
    const deleteUrl   = @json(route('cbtkartusoal.delete'));
    const bulkDeleteUrl = @json(route('cbtkartusoal.bulk_delete'));
    const csrfToken   = document.querySelector('meta[name="csrf-token"]').content;

    function apiPost(url, params) {
        const body = new URLSearchParams();
        Object.keys(params || {}).forEach(function (k) {
            const v = params[k];
            if (Array.isArray(v)) {
                v.forEach(function (item) { body.append(k + '[]', item); });
            } else {
                body.set(k, v);
            }
        });
        body.set('_token', csrfToken);
        return fetch(url, {
            method: 'POST',
            body: body,
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                return { ok: res.ok, status: res.status, json: json };
            });
        });
    }

    // ── Pencarian langsung (debounce submit) ────────────────────────────────
    let ksSearchTimer = null;
    const ksInput = document.getElementById('inputSearch');
    const ksClear = document.getElementById('ksClearSearch');
    const ksSyncClear = function () {
        if (ksClear) ksClear.classList.toggle('hidden', !(ksInput && ksInput.value.trim().length));
    };
    ksSyncClear();
    // Kembalikan fokus ke kotak cari setelah halaman dimuat ulang oleh pencarian.
    if (ksInput && ksInput.value.trim().length) {
        ksInput.focus();
        const end = ksInput.value.length;
        try { ksInput.setSelectionRange(end, end); } catch (e) { /* diabaikan */ }
    }
    if (ksInput) {
        ksInput.addEventListener('input', function () {
            ksSyncClear();
            clearTimeout(ksSearchTimer);
            ksSearchTimer = setTimeout(function () {
                const form = document.getElementById('filterForm');
                if (form) form.submit();
            }, 450);
        });
    }
    if (ksClear) {
        ksClear.addEventListener('click', function () {
            if (ksInput) ksInput.value = '';
            ksSyncClear();
            const form = document.getElementById('filterForm');
            if (form) form.submit();
        });
    }

    // ── Bulk bar logic ──────────────────────────────────────────────────────
    const checks = function () { return Array.from(document.querySelectorAll('.kartu-check')); };
    const checkedChecks = function () { return checks().filter(function (c) { return c.checked; }); };

    function updateBulkBar() {
        const n = checkedChecks().length;
        const countEl = document.getElementById('bulkCountKartu');
        if (countEl) countEl.textContent = n;
        const bar = document.getElementById('bulkBarKartu');
        if (bar) {
            n > 0 ? bar.classList.remove('hidden') : bar.classList.add('hidden');
            n > 0 ? bar.classList.add('flex') : bar.classList.remove('flex');
        }
        const total = checks().length;
        const all = document.getElementById('checkAllKartu');
        if (all) all.checked = total > 0 && n === total;
    }

    const checkAll = document.getElementById('checkAllKartu');
    if (checkAll) {
        checkAll.addEventListener('change', function () {
            checks().forEach(function (c) { c.checked = checkAll.checked; });
            updateBulkBar();
        });
    }
    document.addEventListener('change', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('kartu-check')) updateBulkBar();
    });
    const btnClearBulk = document.getElementById('btnClearBulkKartu');
    if (btnClearBulk) {
        btnClearBulk.addEventListener('click', function () {
            checks().forEach(function (c) { c.checked = false; });
            updateBulkBar();
        });
    }
    updateBulkBar();

    // ── Bulk Delete ─────────────────────────────────────────────────────────
    const btnBulkDel = document.getElementById('btnBulkDeleteKartu');
    if (btnBulkDel) {
        btnBulkDel.addEventListener('click', function () {
            const uuids = checkedChecks().map(function (c) { return c.value; });
            if (!uuids.length) { showError('Pilih minimal satu kartu soal.'); return; }

            const proceed = (force) => {
                apiPost(bulkDeleteUrl, { uuids: uuids, force: force ? 1 : 0 }).then(function (res) {
                    const data = res.json;
                    if (data && data.status) {
                        let detail = data.message || 'Bulk delete selesai.';
                        const skipLocked  = (data.data?.skipped_locked  || []).length;
                        const skipForbid  = (data.data?.skipped_forbidden || []).length;
                        if (skipLocked || skipForbid) {
                            detail += `<br><small class="text-slate-500">${skipLocked} terkunci bank soal, ${skipForbid} ditolak.</small>`;
                        }
                        if (skipLocked > 0 && !force && typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'info', title: 'Sebagian Terkunci',
                                html: detail + `<br><br>Hapus paksa ${skipLocked} kartu terkunci? Relasi kartu-bank akan diputus.`,
                                showCancelButton: true,
                                confirmButtonColor: '#ef4444', confirmButtonText: 'Ya, Hapus Paksa',
                                cancelButtonText: 'Tidak', reverseButtons: true
                            }).then(r => r.isConfirmed ? proceed(true) : window.location.reload());
                            return;
                        }
                        typeof Swal !== 'undefined'
                            ? Swal.fire({ icon: 'success', title: 'Selesai', html: detail, timer: 2500, showConfirmButton: false }).then(() => window.location.reload())
                            : window.location.reload();
                    } else {
                        showError(data?.message || 'Gagal menghapus massal.');
                    }
                }).catch(function () {
                    showError('Gagal menghapus massal.');
                });
            };

            window.cbtConfirm(`Hapus ${uuids.length} kartu soal? Kartu yang dipakai bank soal aktif akan dilewati otomatis.`, {
                title: `Hapus ${uuids.length} Kartu Soal?`,
                icon: 'warning',
                okText: 'Ya, Hapus',
            }).then(ok => { if (ok) proceed(); });
        });
    }

    // ── Single Delete (delegasi untuk baris dinamis) ─────────────────────────
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btnDeleteKartu');
        if (!btn) return;
        const uuid  = String(btn.dataset.uuid || '');
        const judul = String(btn.dataset.judul || '');
        if (!uuid) { showError('UUID kartu tidak valid.'); return; }

        const proceed = (force) => {
            apiPost(deleteUrl, { uuid: uuid, force: force ? 1 : 0 }).then(function (res) {
                const data = res.json;
                if (res.status === 422 && data?.data?.can_force && typeof Swal !== 'undefined' && !force) {
                    const n = data.data.bank_count || 0;
                    Swal.fire({
                        title: `Dipakai ${n} Bank Aktif`,
                        html: (data.message || '') + '<br><br>Hapus paksa akan <b>memutus relasi</b> kartu-bank (bank tetap ada, kolom kartu_soal_id dikosongkan). Lanjutkan?',
                        icon: 'warning', showCancelButton: true,
                        confirmButtonColor: '#ef4444', confirmButtonText: 'Ya, Hapus Paksa',
                        cancelButtonColor: '#64748b', cancelButtonText: 'Batal', reverseButtons: true
                    }).then(r => r.isConfirmed && proceed(true));
                    return;
                }
                if (data?.status) {
                    typeof Swal !== 'undefined'
                        ? Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message || 'Kartu soal berhasil dihapus.', timer: 1500, showConfirmButton: false }).then(() => window.location.reload())
                        : window.location.reload();
                } else {
                    showError(data?.message || 'Gagal menghapus kartu soal.');
                }
            }).catch(function () {
                showError('Gagal menghapus kartu soal.');
            });
        };

        window.cbtConfirm(judul ? `Kartu "${judul}" akan dihapus permanen.` : 'Data kartu soal akan dihapus permanen.', {
            title: 'Hapus Kartu Soal?',
            icon: 'warning',
            okText: 'Ya, Hapus',
        }).then(ok => { if (ok) proceed(); });
    });

    // ── Open Generate Modal ──────────────────────────────────────────────────
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btnGenBankIndex');
        if (!btn) return;
        const idKartu    = btn.dataset.id;
        const cleanJudul = String(btn.dataset.clean || 'SOAL');
        const rawJudul   = String(btn.dataset.judul || 'Kartu Soal');

        document.getElementById('idx_kartu_id').value = idKartu;
        document.getElementById('idx_target_judul').textContent = rawJudul;
        document.getElementById('idx_bank_kode').value = cleanJudul + '-A';
        document.getElementById('idx_bank_nama').value = 'Paket Soal A - ' + rawJudul;
        document.getElementById('idx_mode_soal').value = 'all';
        document.getElementById('idx_acak_opsi').checked = false;

        Alpine.store('modals').show('#modalIndexGenBank');
    });

    window.showError = function (msg) {
        window.cbtAlert(msg || 'Terjadi kesalahan sistem.', { title: 'Gagal', icon: 'error' });
    };
});

function submitIndexGenBank(e) {
    e.preventDefault();
    const kode = String(document.getElementById('idx_bank_kode').value || '').trim();
    if (!kode) { Swal.fire('Kode Belum Diisi', 'Isi kode bank soal / paket terlebih dahulu.', 'warning'); return; }

    const btn = document.getElementById('btnSubmitIdxGenBank');
    btn.disabled = true;
    showIdxGenBankProgress('Menyiapkan paket kloning...');

    const controller = new AbortController();
    const timer = setTimeout(function () { controller.abort(); }, 600000);

    fetch(@json(route('cbtkartusoal.generate_bank_from_kartu')), {
        method: 'POST',
        body: new FormData(document.getElementById('formIndexGenBank')),
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        credentials: 'same-origin',
        signal: controller.signal,
    })
        .then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                return { ok: res.ok, status: res.status, json: json };
            });
        })
        .then(function (res) {
            hideIdxGenBankProgress();
            btn.disabled = false;
            const resp = res.json;
            if (res.ok && (resp.status || resp.success)) {
                Alpine.store('modals').hide();
                Swal.fire({
                    icon: 'success', title: 'Paket Soal Terbuat!',
                    html: resp.message || 'Paket soal berhasil dibuat.',
                    showCancelButton: true,
                    confirmButtonText: '<i class="ri ri-folder-line mr-1"></i>Buka Bank Soal',
                    cancelButtonText: 'Tetap di Sini',
                    confirmButtonColor: '#4f46e5'
                }).then(r => {
                    const url = resp.data?.url_detail || resp.redirect;
                    if (r.isConfirmed && url) window.location.href = url;
                });
            } else {
                Swal.fire('Gagal Membuat Paket', resp.message || 'Terjadi kesalahan.', 'error');
            }
        })
        .catch(function (err) {
            hideIdxGenBankProgress();
            btn.disabled = false;
            const timedOut = err && err.name === 'AbortError';
            const msg = timedOut ? 'Proses terlalu lama.' : 'Gagal menghubungi server.';
            Swal.fire('Error', msg, 'error');
        })
        .finally(function () {
            clearTimeout(timer);
        });
}

function showIdxGenBankProgress(txt) {
    document.getElementById('idx_gen_bank_progress_txt').textContent = txt || 'Menyiapkan paket...';
    Alpine.store('modals').show('#modalIdxGenBankProgress');
}
function hideIdxGenBankProgress() {
    if (window.Alpine && Alpine.store('modals').open === '#modalIdxGenBankProgress') {
        Alpine.store('modals').hide();
    }
}
</script>
@endpush
