@extends('layouts.cbt_admin')

@section('title', 'Monitoring Status Ujian Siswa')
@section('body_attrs', 'data-cbt-monitoring')
@section('page-title', 'Status Ujian Real-time')
@section('page-icon', 'bi-display')
@section('page-subtitle', 'Pantau aktivitas pengerjaan ujian, token, dan kendala login siswa')

@section('content')
<div x-data="{ activeTab:'status' }">

{{-- ── Filter toolbar ── --}}
<x-admin::card class="mb-5" padding="p-4">
    <form method="GET" action="{{ route('cbt.status.index') }}"
          class="flex flex-wrap items-center justify-between gap-3">

        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[280px]">
            {{-- ── Filter Hari Pelaksanaan ── --}}
            <div class="relative min-w-[170px]">
                <select name="tgl" class="w-full text-xs rounded-lg border border-line bg-surface py-2 pl-3 pr-8 text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                    <option value="">Hari Pelaksanaan</option>
                    @foreach (($jadwals ?? collect())->pluck('start_time')->filter()->map(fn ($t) => $t->format('Y-m-d'))->unique()->sort() as $tgl)
                        <option value="{{ $tgl }}" {{ request('tgl') === $tgl ? 'selected' : '' }}>{{ \Illuminate\Support\Carbon::parse($tgl)->translatedFormat('d M Y') }}</option>
                    @endforeach
                </select>
            </div>

            {{-- ── Filter Ruang ── --}}
            <div class="relative min-w-[150px]">
                <select name="ruang_id" class="w-full text-xs rounded-lg border border-line bg-surface py-2 pl-3 pr-8 text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                    <option value="">Semua Ruang</option>
                    @foreach ($ruangs ?? [] as $r)
                        <option value="{{ $r->id }}" {{ (string) request('ruang_id') === (string) $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- ── Filter Sesi ── --}}
            <div class="relative min-w-[150px]">
                <select name="sesi_id" class="w-full text-xs rounded-lg border border-line bg-surface py-2 pl-3 pr-8 text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                    <option value="">Semua Sesi</option>
                    @foreach ($sesis ?? [] as $s)
                        <option value="{{ $s->id }}" {{ (string) request('sesi_id') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- ── Input Pencarian ── --}}
            <div class="relative flex-1 min-w-[190px] max-w-[300px]">
                <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                <input type="text" name="q" value="{{ request('q') }}"
                       placeholder="Cari nama, NIS, token…"
                       class="w-full pl-9 pr-3 py-2 text-xs rounded-lg border border-line bg-surface text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
            </div>

            <x-admin::button variant="primary" size="sm" icon="bi bi-funnel" type="submit" class="px-3.5">Filter</x-admin::button>

            @if (request()->filled('tgl') || request()->filled('ruang_id') || request()->filled('sesi_id') || request()->filled('q'))
                <x-admin::button variant="outline" size="sm" icon="bi bi-x-circle" href="{{ route('cbt.status.index') }}" title="Reset filter">Reset</x-admin::button>
            @endif
        </div>

        {{-- ── Ringkasan ── --}}
        <div class="text-xs text-slate-500 font-medium shrink-0 flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-100 dark:bg-slate-800 border border-line text-slate-600 dark:text-slate-300">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>Total: <strong class="text-slate-800 dark:text-slate-100 font-bold">{{ number_format($total ?? 0) }}</strong> peserta</span>
            </span>
        </div>
    </form>
</x-admin::card>

{{-- ── Status Cards ── --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <x-admin::stat-card
        label="Sedang Ujian"
        :value="$sedangUjian ?? 0"
        icon="bi bi-pc-display"
        tone="#0369a1"
        soft="#e0f2fe"
    />
    <x-admin::stat-card
        label="Selesai"
        :value="$selesai ?? 0"
        icon="bi bi-check-circle-fill"
        tone="#15803d"
        soft="#dcfce7"
    />
    <x-admin::stat-card
        label="Belum Mulai"
        :value="$belumMulai ?? 0"
        icon="bi bi-hourglass-split"
        tone="#475569"
        soft="#e2e8f0"
    />
    <x-admin::stat-card
        label="Masalah / Kunci"
        :value="$masalah ?? 0"
        icon="bi bi-exclamation-triangle-fill"
        tone="#b91c1c"
        soft="#fee2e2"
    />
</div>

{{-- ── Tabel Status ── --}}
<x-admin::card title="Daftar Status Peserta" icon="bi bi-display" padding="p-0" class="mb-5">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <th class="ps-5 py-3 w-2/5">Peserta</th>
                    <th class="px-4 py-3 text-center w-32">Status</th>
                    <th class="px-4 py-3 text-center w-28">Token</th>
                    <th class="px-4 py-3 text-center w-28">Waktu</th>
                    <th class="pe-5 py-3 text-center w-24">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($peserta ?? [] as $p)
                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                        <td class="ps-5 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center shrink-0 text-xs">
                                    {{ strtoupper(substr($p->nama_siswa ?? $p->name ?? '-', 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-sm block truncate">{{ $p->nama_siswa ?? $p->name ?? '-' }}</span>
                                    <div class="text-xs text-slate-500 font-mono mt-0.5">
                                        NIS: {{ $p->nis ?? '-' }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <x-admin::badge
                                :variant="$p->status === 'in_progress' ? 'success' : ($p->status === 'completed' ? 'info' : ($p->status === 'blocked' ? 'danger' : 'secondary'))"
                                size="xs">{{ ucfirst($p->status ?? '—') }}</x-admin::badge>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="font-mono text-xs text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded">{{ $p->token ?? '—' }}</span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="font-mono text-xs text-slate-600 dark:text-slate-400">{{ $p->waktu ?? '—' }}</span>
                        </td>
                        <td class="pe-5 py-3 text-center">
                            <button type="button"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-line bg-surface text-slate-500 hover:text-primary hover:border-primary/40 hover:bg-primary/5 transition focus:outline-none"
                                    title="Detail">
                                <i class="bi bi-eye"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-10 text-center">
                            <x-admin::empty-state icon="bi bi-display" title="Tidak Ada Data Peserta" text="Tidak ada data peserta ujian untuk filter yang dipilih." size="sm" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin::card>

</div>
@endsection
