@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Pengelolaan Nilai' }}@endsection
@section('page-title'){{ $judul ?? 'Pengelolaan Nilai' }}@endsection
@section('page-icon', 'ri-calculator-line')
@section('page-subtitle'){{ $subjudul ?? 'Penilaian Kurikulum Merdeka' }}@endsection

@section('page-meta')
    @if(!empty($tahunAjaran) || !empty($semesterNama))
        <span class="inline-flex items-center gap-1 rounded-full border border-primary-200 bg-primary-50 px-2.5 py-0.5 text-[0.7rem] font-semibold text-primary-700 dark:border-primary-800 dark:bg-primary-950/40 dark:text-primary-300">
            <i class="ri ri-calendar-2-line"></i>
            {{ $tahunAjaran ?? '-' }}{{ !empty($semesterNama) ? ' · '.$semesterNama : '' }}
        </span>
    @endif
    @if($guru)
        <span class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-muted px-2.5 py-0.5 text-[0.7rem] font-semibold text-ink-muted">
            <i class="ri ri-user-line"></i> {{ $guru->name }}
        </span>
    @endif
@endsection

@section('content')
@php
    $pillBase = 'inline-flex cursor-pointer select-none items-center gap-1 rounded-full px-3 py-1.5 text-xs font-semibold transition';
    $pillOn = $pillBase.' bg-primary-600 text-white shadow-xs';
    $pillOff = $pillBase.' border border-line bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink-strong';

    $actBase = 'inline-flex items-center justify-center gap-1 rounded-lg px-2.5 py-1.5 text-[11px] font-semibold transition focus:outline-none focus-visible:ring-2';
    $actLm = $actBase.' bg-sky-50 text-sky-700 hover:bg-sky-600 hover:text-white dark:bg-sky-950/40 dark:text-sky-300 dark:hover:bg-sky-600 dark:hover:text-white';
    $actSts = $actBase.' bg-amber-50 text-amber-700 hover:bg-amber-500 hover:text-white dark:bg-amber-950/40 dark:text-amber-300 dark:hover:bg-amber-500 dark:hover:text-white';
    $actAkhir = $actBase.' bg-primary-50 text-primary-700 hover:bg-primary-600 hover:text-white dark:bg-primary-950/40 dark:text-primary-300 dark:hover:bg-primary-600 dark:hover:text-white';
    $actIcon = $actBase.' border border-line bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink-strong px-2';

    // Daftar tingkat unik untuk filter exact match (cegah bug X mencocokkan XI / XII).
    $levels = $mapelKelas
        ->map(function ($mk) {
            $lvl = trim((string) ($mk->level ?? ''));
            if ($lvl !== '') {
                return ['key' => strtolower($lvl), 'label' => 'Kelas '.$lvl];
            }
            $prefix = trim((string) (preg_split('/[\s-]+/', trim((string) $mk->nama_kelas))[0] ?? $mk->nama_kelas));

            return ['key' => strtolower($prefix), 'label' => 'Kelas '.$prefix];
        })
        ->unique('key')
        ->sortBy('label')
        ->values();

    $barClass = fn (int $pct) => $pct >= 100 ? 'bg-emerald-500' : ($pct > 0 ? 'bg-amber-500' : 'bg-slate-300 dark:bg-slate-700');
    $dotClass = fn (int $pct) => $pct >= 100 ? 'text-emerald-500' : ($pct > 0 ? 'text-amber-500' : 'text-slate-300 dark:text-slate-600');
@endphp

<div class="space-y-4" x-data="{
    mode: localStorage.getItem('guru_nilai_mode') || 'list',
    filter: 'all',
    keyword: '',
    pillOnCls: '{{ $pillOn }}',
    pillOffCls: '{{ $pillOff }}',
    setMode(m) {
        this.mode = m;
        try { localStorage.setItem('guru_nilai_mode', m); } catch (e) {}
    },
    changeGuru(id) {
        const url = new URL(window.location.href);
        if (id) { url.searchParams.set('id_guru', id); } else { url.searchParams.delete('id_guru'); }
        window.location.href = url.toString();
    },
    matches(el) {
        const kw = this.keyword.toLowerCase().trim();
        const keywords = (el.dataset.keywords || '').toLowerCase();
        const lvl = (el.dataset.level || '').toLowerCase();
        return (kw === '' || keywords.includes(kw)) && (this.filter === 'all' || lvl === this.filter);
    },
}">

{{-- ── Toolbar & Filter ────────────────────────────────────────────────────── --}}
<x-admin::card padding="p-0" class="overflow-hidden">
    <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-1 flex-wrap items-center gap-2">
            <div class="relative min-w-[220px] flex-1 sm:max-w-xs">
                <i class="ri ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted"></i>
                <input type="search" x-model="keyword"
                       class="h-[34px] w-full rounded-lg border border-line-strong bg-surface pl-8 pr-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                       placeholder="Cari mata pelajaran, kelas, atau kode...">
            </div>

            <div class="flex flex-wrap items-center gap-1">
                <button type="button" :class="filter === 'all' ? pillOnCls : pillOffCls" @click="filter = 'all'">
                    Semua ({{ $mapelKelas->count() }})
                </button>
                @foreach($levels as $lv)
                    <button type="button"
                            :class="filter === '{{ $lv['key'] }}' ? pillOnCls : pillOffCls"
                            @click="filter = '{{ $lv['key'] }}'">
                        {{ $lv['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($isAdmin || $isPanitia)
                <div class="flex h-[34px] items-center gap-1.5 rounded-lg border border-line-strong bg-surface px-2.5">
                    <i class="ri ri-user-line text-xs text-primary"></i>
                    <select id="id_guru_monitor" @change="changeGuru($event.target.value)"
                            class="max-w-[200px] border-0 bg-transparent pr-1 text-xs font-medium text-ink-strong focus:outline-none">
                        <option value="">-- Pilih Guru --</option>
                        @foreach($gurus as $g)
                            <option value="{{ $g->id }}" {{ $idGuruSelected == $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="inline-flex overflow-hidden rounded-lg border border-line-strong shadow-xs">
                <button type="button" @click="setMode('list')" title="Tampilan Tabel"
                        class="inline-flex h-[34px] w-9 items-center justify-center border-r border-line transition"
                        :class="mode === 'list' ? 'bg-primary-600 text-white' : 'bg-surface text-ink-muted hover:bg-surface-muted'">
                    <i class="ri ri-list-unordered text-sm"></i>
                </button>
                <button type="button" @click="setMode('grid')" title="Tampilan Kartu"
                        class="inline-flex h-[34px] w-9 items-center justify-center transition"
                        :class="mode === 'grid' ? 'bg-primary-600 text-white' : 'bg-surface text-ink-muted hover:bg-surface-muted'">
                    <i class="ri ri-grid-fill text-sm"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-line bg-surface-muted/50 px-4 py-2 text-[11px] text-ink-muted">
        <span class="font-semibold text-ink-strong">Status:</span>
        <span class="inline-flex items-center gap-1"><i class="ri ri-checkbox-blank-circle-fill text-[9px] text-slate-300 dark:text-slate-600"></i> Belum diisi (0%)</span>
        <span class="inline-flex items-center gap-1"><i class="ri ri-checkbox-blank-circle-fill text-[9px] text-amber-500"></i> Sebagian (1–99%)</span>
        <span class="inline-flex items-center gap-1"><i class="ri ri-checkbox-blank-circle-fill text-[9px] text-emerald-500"></i> Lengkap (100%)</span>
    </div>
</x-admin::card>

{{-- ── List Mode View ──────────────────────────────────────────────────────── --}}
<div x-show="mode === 'list'">
    <x-admin::card padding="p-0" class="overflow-hidden">
        <div class="flex items-center justify-between border-b border-line bg-surface-muted px-4 py-3">
            <h6 class="m-0 flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-task-line text-primary"></i> Daftar Penugasan Penilaian
            </h6>
            <span class="rounded-full border border-line bg-surface px-2.5 py-0.5 font-mono text-[11px] font-semibold text-ink-muted">
                {{ $mapelKelas->count() }} Kelas
            </span>
        </div>

        @if($mapelKelas->isEmpty())
            <div class="m-4 flex items-center gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/30 dark:text-amber-300">
                <i class="ri ri-error-warning-fill text-base"></i>
                <span>Belum ada penugasan kelas yang diampu pada semester ini.</span>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-line bg-surface-muted/70 text-[0.68rem] font-semibold uppercase tracking-wider text-ink-muted">
                            <th class="w-11 px-3 py-2.5 text-center">No</th>
                            <th class="min-w-[190px] px-3 py-2.5 text-left">Mata Pelajaran</th>
                            <th class="w-24 px-3 py-2.5 text-center">Kelas</th>
                            <th class="w-20 px-3 py-2.5 text-center">Siswa</th>
                            <th class="min-w-[155px] px-3 py-2.5 text-left">Sumatif LM (TP)</th>
                            <th class="w-24 px-3 py-2.5 text-center">STS / SAS</th>
                            <th class="min-w-[140px] px-3 py-2.5 text-left">Nilai Akhir</th>
                            <th class="min-w-[260px] px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($mapelKelas as $index => $mk)
                            @php
                                $p = $mk->progress;
                                $lmPct = (int) ($p['persen'] ?? 0);
                                $stsPct = (int) ($p['persen_sts'] ?? 0);
                                $sasPct = (int) ($p['persen_sas'] ?? 0);
                                $akhirPct = (int) ($p['persen_akhir'] ?? 0);
                                $lvlKey = trim((string) ($mk->level ?? '')) !== ''
                                    ? strtolower(trim((string) $mk->level))
                                    : strtolower(trim((string) (preg_split('/[\s-]+/', trim((string) $mk->nama_kelas))[0] ?? $mk->nama_kelas)));
                                $searchKeywords = strtolower($mk->nama_mapel.' '.$mk->nama_kelas.' '.($mk->kode_mapel ?? ''));
                            @endphp
                            <tr class="transition hover:bg-surface-muted/60"
                                data-keywords="{{ $searchKeywords }}"
                                data-level="{{ $lvlKey }}"
                                x-show="matches($el)">
                                <td class="px-3 py-2.5 text-center font-mono font-bold text-ink-muted">{{ $index + 1 }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <i class="ri ri-checkbox-blank-circle-fill text-[9px] {{ $dotClass($akhirPct) }}"></i>
                                        <div>
                                            <div class="font-bold text-ink-strong">{{ $mk->nama_mapel }}</div>
                                            <div class="font-mono text-[10px] text-ink-muted">{{ $mk->kode_mapel ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                                        {{ $mk->nama_kelas }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-center font-mono font-semibold text-ink-strong">{{ $p['total_siswa'] }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-muted">
                                            <div class="h-full rounded-full {{ $barClass($lmPct) }}" style="width: {{ $lmPct }}%"></div>
                                        </div>
                                        <span class="w-9 text-right font-mono text-[11px] font-bold text-ink-strong">{{ $lmPct }}%</span>
                                    </div>
                                    <div class="mt-0.5 text-[10px] text-ink-muted">
                                        {{ $p['sel_proses'] }}/{{ $p['target_sel_proses'] }} nilai &middot; {{ $p['total_tp'] }} TP
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <div class="inline-flex flex-col gap-0.5 font-mono text-[10px] font-bold">
                                        <span class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 {{ $stsPct >= 100 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : ($stsPct > 0 ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300' : 'bg-surface-muted text-ink-muted') }}">
                                            STS {{ $stsPct }}%
                                        </span>
                                        <span class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 {{ $sasPct >= 100 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : ($sasPct > 0 ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300' : 'bg-surface-muted text-ink-muted') }}">
                                            SAS {{ $sasPct }}%
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-muted">
                                            <div class="h-full rounded-full {{ $barClass($akhirPct) }}" style="width: {{ $akhirPct }}%"></div>
                                        </div>
                                        <span class="w-9 text-right font-mono text-[11px] font-bold text-ink-strong">{{ $akhirPct }}%</span>
                                    </div>
                                    <div class="mt-0.5 text-[10px] text-ink-muted">{{ $p['sudah_akhir'] }}/{{ $p['total_siswa'] }} siswa</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('cbt.guru.nilai.proses', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                           class="{{ $actLm }}" title="Input Sumatif LM (TP)">
                                            <i class="ri ri-edit-fill"></i> LM
                                        </a>
                                        <a href="{{ route('cbt.guru.nilai.sts', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                           class="{{ $actSts }}" title="Input Nilai STS">
                                            <i class="ri ri-calendar-check-fill"></i> STS
                                        </a>
                                        <a href="{{ route('cbt.guru.nilai.akhir', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                           class="{{ $actAkhir }}" title="Kalkulasi Nilai Akhir & e-Rapor">
                                            <i class="ri ri-calculator-fill"></i> Akhir
                                        </a>
                                        <a href="{{ route('cbt.guru.nilai.rekap', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                           class="{{ $actIcon }}" title="Pratinjau Rekap & PDF">
                                            <i class="ri ri-file-pdf-2-line text-rose-600"></i>
                                        </a>
                                        <a href="{{ route('cbt.guru.nilai.akhir_erapor', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                           class="{{ $actIcon }}" title="Unduh Excel e-Rapor">
                                            <i class="ri ri-file-excel-2-line text-emerald-600"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin::card>
</div>

{{-- ── Grid Mode View ──────────────────────────────────────────────────────── --}}
<div x-show="mode === 'grid'" x-cloak>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($mapelKelas as $mk)
            @php
                $p = $mk->progress;
                $lmPct = (int) ($p['persen'] ?? 0);
                $stsPct = (int) ($p['persen_sts'] ?? 0);
                $sasPct = (int) ($p['persen_sas'] ?? 0);
                $akhirPct = (int) ($p['persen_akhir'] ?? 0);
                $lvlKey = trim((string) ($mk->level ?? '')) !== ''
                    ? strtolower(trim((string) $mk->level))
                    : strtolower(trim((string) (preg_split('/[\s-]+/', trim((string) $mk->nama_kelas))[0] ?? $mk->nama_kelas)));
                $searchKeywords = strtolower($mk->nama_mapel.' '.$mk->nama_kelas.' '.($mk->kode_mapel ?? ''));
            @endphp
            <div class="overflow-hidden rounded-xl border border-line bg-surface shadow-xs transition hover:border-primary/40"
                 data-keywords="{{ $searchKeywords }}"
                 data-level="{{ $lvlKey }}"
                 x-show="matches($el)">
                <div class="flex items-start justify-between gap-2 border-b border-line bg-surface-muted/60 px-4 py-3">
                    <div class="min-w-0">
                        <h6 class="m-0 truncate text-sm font-bold text-ink-strong">{{ $mk->nama_mapel }}</h6>
                        <p class="mt-0.5 font-mono text-[10px] text-ink-muted">{{ $mk->kode_mapel ?? '-' }} &middot; {{ $p['total_siswa'] }} siswa</p>
                    </div>
                    <span class="shrink-0 rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                        {{ $mk->nama_kelas }}
                    </span>
                </div>
                <div class="space-y-2.5 p-4 text-xs">
                    <div>
                        <div class="mb-1 flex justify-between text-[11px]">
                            <span class="text-ink-muted">Sumatif LM ({{ $p['total_tp'] }} TP)</span>
                            <span class="font-mono font-bold text-ink-strong">{{ $lmPct }}%</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-surface-muted">
                            <div class="h-full rounded-full {{ $barClass($lmPct) }}" style="width: {{ $lmPct }}%"></div>
                        </div>
                    </div>
                    <div class="flex gap-2 font-mono text-[10px] font-bold">
                        <span class="flex-1 rounded-md py-1 text-center {{ $stsPct >= 100 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-surface-muted text-ink-muted' }}">STS {{ $stsPct }}%</span>
                        <span class="flex-1 rounded-md py-1 text-center {{ $sasPct >= 100 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-surface-muted text-ink-muted' }}">SAS {{ $sasPct }}%</span>
                        <span class="flex-1 rounded-md py-1 text-center {{ $akhirPct >= 100 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-surface-muted text-ink-muted' }}">Akhir {{ $akhirPct }}%</span>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-1 border-t border-line bg-surface-muted/40 px-3 py-2">
                    <div class="flex gap-1">
                        <a href="{{ route('cbt.guru.nilai.proses', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}" class="{{ $actLm }}">LM</a>
                        <a href="{{ route('cbt.guru.nilai.sts', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}" class="{{ $actSts }}">STS</a>
                        <a href="{{ route('cbt.guru.nilai.akhir', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}" class="{{ $actAkhir }}">Akhir</a>
                    </div>
                    <div class="flex gap-1">
                        <a href="{{ route('cbt.guru.nilai.rekap', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}" class="{{ $actIcon }}" title="Pratinjau Rekap & PDF"><i class="ri ri-file-pdf-2-line text-rose-600"></i></a>
                        <a href="{{ route('cbt.guru.nilai.akhir_erapor', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}" class="{{ $actIcon }}" title="Unduh Excel e-Rapor"><i class="ri ri-file-excel-2-line text-emerald-600"></i></a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

</div>
@endsection
