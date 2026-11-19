@extends('layouts.cbt_admin')

@section('title', 'Monitoring Status Ujian Siswa')
@section('body_attrs', 'data-cbt-monitoring')
@section('page-title', 'Status Ujian Real-time')
@section('page-icon', 'bi-display')
@section('page-subtitle', 'Pantau aktivitas pengerjaan ujian, token, dan kendala login siswa')

@section('content')
<div x-data="{ activeTab:'status' }">

{{-- ── Filter toolbar ── --}}
<x-admin::card class="mb-4 border-0 shadow-sm" style="border-radius: 12px;">
    <div class="p-3">
        <form method="GET" action="{{ route('cbt.status.index') }}"
              class="flex flex-wrap items-center justify-between gap-3">

            <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[280px]">
                {{-- ── Filter Hari Pelaksanaan ── --}}
                <div class="relative min-w-[170px]">
                    <select name="tgl" class="w-full h-[34px] text-xs rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">Hari Pelaksanaan</option>
                        @foreach (($jadwals ?? collect())->pluck('start_time')->filter()->map(fn ($t) => $t->format('Y-m-d'))->unique()->sort() as $tgl)
                            <option value="{{ $tgl }}" {{ request('tgl') === $tgl ? 'selected' : '' }}>{{ \Illuminate\Support\Carbon::parse($tgl)->translatedFormat('d M Y') }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- ── Filter Ruang ── --}}
                <div class="relative min-w-[150px]">
                    <select name="ruang_id" class="w-full h-[34px] text-xs rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">Semua Ruang</option>
                        @foreach ($ruangs ?? [] as $r)
                            <option value="{{ $r->id }}" {{ (string) request('ruang_id') === (string) $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- ── Filter Sesi ── --}}
                <div class="relative min-w-[150px]">
                    <select name="sesi_id" class="w-full h-[34px] text-xs rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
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
                           class="w-full h-[34px] pl-9 pr-3 text-xs rounded-lg border border-slate-300 bg-white shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                </div>

                <x-admin::button variant="primary" size="sm" icon="bi bi-funnel" type="submit" class="h-[34px] px-3.5">Filter</x-admin::button>

                @if (request()->filled('tgl') || request()->filled('ruang_id') || request()->filled('sesi_id') || request()->filled('q'))
                    <x-admin::button variant="outline" size="sm" icon="bi bi-x-circle" href="{{ route('cbt.status.index') }}" class="h-[34px]" title="Reset filter">Reset</x-admin::button>
                @endif
            </div>

            {{-- ── Ringkasan ── --}}
            <div class="text-xs text-slate-500 font-medium shrink-0 flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-600">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Total: <strong class="text-slate-800 font-bold">{{ number_format($total ?? 0) }}</strong> peserta</span>
                </span>
            </div>
        </form>
    </div>
</x-admin::card>

{{-- ── Status Cards ── --}}
<div class="grid grid-cols-12 gap-3 mb-4">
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
        label="Masalah/Kunci"
        :value="$masalah ?? 0"
        icon="bi bi-exclamation-triangle-fill"
        tone="#b91c1c"
        soft="#fee2e2"
    />
</div>

{{-- ── Tabel Status ── --}}
<x-admin::card title="Daftar Status Peserta" icon="bi bi-display" class="mb-4 border-0 shadow-sm" style="border-radius: 14px; overflow: hidden;">
    <div class="overflow-x-auto">
        <table class="w-full border-collapse mb-0 cbt-admin-table text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[0.7rem]">
                    <th class="ps-4" style="width:22%">Peserta</th>
                    <th class="text-center" style="width:14%">Status</th>
                    <th class="text-center" style="width:13%">Token</th>
                    <th class="text-center" style="width:12%">Waktu</th>
                    <th class="text-center pe-4" style="width:14%">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($peserta ?? [] as $p)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="ps-4">
                            <div class="flex items-center gap-3">
                                <div class="avatar-circle" style="background:var(--tone, var(--ynex-primary))">
                                    <span>{{ strtoupper(substr($p->nama_siswa ?? $p->name ?? '-', 0, 1)) }}</span>
                                </div>
                                <div class="min-w-0">
                                    <span class="font-bold text-slate-800 text-sm">{{ $p->nama_siswa ?? $p->name ?? '-' }}</span>
                                    <div class="text-[0.7rem] text-slate-500 mt-0.5">
                                        NIS: <span class="font-mono text-slate-700 font-semibold">{{ $p->nis ?? '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="text-center">
                            <x-admin::badge
                                :variant="$p->status === 'in_progress' ? 'success' : ($p->status === 'completed' ? 'info' : ($p->status === 'blocked' ? 'danger' : 'secondary'))"
                                size="xs">{{ ucfirst($p->status ?? '—') }}</x-admin::badge>
                        </td>
                        <td class="text-center">
                            <span class="font-mono text-xs text-slate-600">{{ $p->token ?? '—' }}</span>
                        </td>
                        <td class="text-center">
                            <span class="font-mono text-xs text-slate-600">{{ $p->waktu ?? '—' }}</span>
                        </td>
                        <td class="text-center pe-4">
                            <div class="btn-action-group">
                                <button type="button"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
                                        title="Detail">
                                    <i class="bi bi-eye-fill"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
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
