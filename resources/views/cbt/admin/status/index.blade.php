@extends('layouts.cbt_admin')
@section('title', 'Monitoring Ujian — Pengawas')
@section('body_attrs', 'data-cbt-monitoring')
@section('page-title', 'Monitoring Ujian Realtime')
@section('page-icon', 'ri-briefcase-fill')
@section('page-subtitle', 'Pantau status peserta, tangani kendala, dan tegakkan integritas ujian')

@section('content')
<div x-data="proctorMonitor('{{ $isAllSchedules ? 'all' : ($selectedSchedule?->id ?? '') }}', '{{ $roomId }}', '{{ $sessionId }}')">

{{-- ── Toolbar ────────────────────────────────────────────────────────────── --}}
<x-admin::card padding="p-3.5" class="mb-4">
<div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
    <div class="flex items-center gap-2 flex-wrap">
        <form method="GET" action="{{ route('cbt.status.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="room_id" :value="roomId">
            <input type="hidden" name="session_id" :value="sessionId">
            <label for="schedule_id" class="text-xs font-semibold text-ink-muted whitespace-nowrap">Jadwal</label>
            <select id="schedule_id" name="schedule_id" onchange="this.form.submit()" class="h-[34px] rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 min-w-[220px]">
                @if ($hasSchedules)
                    <option value="all" {{ $isAllSchedules ? 'selected' : '' }}>
                        Semua Jadwal Aktif (Gabungan Mapel/Kelas)
                    </option>
                @endif
                @forelse ($schedules as $sch)
                    <option value="{{ $sch->id }}" {{ !$isAllSchedules && $selectedSchedule?->id == $sch->id ? 'selected' : '' }}>
                        {{ $sch->title }} ({{ $sch->status }})
                    </option>
                @empty
                    <option value="">— Tidak ada jadwal aktif —</option>
                @endforelse
            </select>
        </form>

        <select x-model="roomId" @change="fetchMonitorData()" class="h-[34px] w-full sm:w-auto min-w-[140px] text-xs rounded-lg border border-line-strong bg-surface px-3 text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20" aria-label="Filter ruang">
            <option value="">Semua Ruang</option>
            @foreach ($rooms as $r)
                <option value="{{ $r->id }}">{{ $r->code }} — {{ $r->name }}</option>
            @endforeach
        </select>

        <select x-model="sessionId" @change="fetchMonitorData()" class="h-[34px] w-full sm:w-auto min-w-[140px] text-xs rounded-lg border border-line-strong bg-surface px-3 text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20" aria-label="Filter sesi">
            <option value="">Semua Sesi</option>
            @foreach ($sessions as $ss)
                <option value="{{ $ss->id }}">{{ $ss->code }} — {{ $ss->name }}</option>
            @endforeach
        </select>
        <span class="rounded-full border border-line bg-surface-muted px-2.5 py-0.5 font-mono text-[11px] font-semibold text-ink-muted whitespace-nowrap hidden md:inline"
              x-text="filteredParticipants.length + ' peserta'"></span>
    </div>

    <div class="flex items-center gap-2">
        <span class="text-[0.68rem] font-mono text-ink-muted whitespace-nowrap hidden lg:inline"
              x-text="lastUpdated ? 'Update ' + lastUpdated : ''"></span>
        <x-admin::button variant="outline" size="sm" icon="ri ri-refresh-line" class="h-[34px]" x-bind:disabled="loading" @click="fetchMonitorData()">Segarkan</x-admin::button>
        <button type="button"
                class="inline-flex h-[34px] items-center gap-1.5 whitespace-nowrap rounded-lg font-semibold px-3 text-xs transition cursor-pointer"
                :class="autoRefresh ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-surface-muted text-ink-muted border border-line'"
                @click="autoRefresh=!autoRefresh"
                :aria-pressed="autoRefresh ? 'true' : 'false'"
                aria-label="Jeda atau lanjutkan pembaruan otomatis">
            <span class="w-2 h-2 rounded-full" :class="autoRefresh ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
            <span x-text="autoRefresh ? 'Live (5s)' : 'Pause'"></span>
        </button>
    </div>
</div>
</x-admin::card>

@if (! $hasSchedules)
    <x-admin::card padding="p-10" class="text-center">
        <i class="ri ri-calendar-close-line text-4xl text-slate-300 mb-3 block"></i>
        @if ($scopeLimited)
            <p class="text-slate-500 text-sm">Anda belum ditugaskan sebagai pengawas ruang pada jadwal aktif. Hubungi panitia untuk Pengawas Ruang.</p>
        @else
            <p class="text-slate-500 text-sm">Belum ada Jadwal Ujian Aktif. Aktifkan jadwal melalui menu Jadwal Ujian.</p>
        @endif
    </x-admin::card>
@else
    @if ($scopeLimited)
        <p class="text-slate-500 mb-3 text-xs">
            <i class="ri ri-shield-keyhole-line"></i>
            Tampilan ini dibatasi pada ruang dan sesi sesuai pembagian pengawas Anda.
        </p>
    @endif

    {{-- ── Stat Cards (klik untuk filter cepat status) ────────────────────── --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-4">
        @foreach ([
            ['key'=>'',            'label'=>'Total Terdaftar', 'expr'=>"summary.total_registered", 'tone'=>'#1d4ed8','soft'=>'#dbeafe','icon'=>'ri-group-fill'],
            ['key'=>'not_started', 'label'=>'Belum Mulai',     'expr'=>"summary.not_started",      'tone'=>'#475569','soft'=>'#e2e8f0','icon'=>'ri-timer-flash-line'],
            ['key'=>'in_progress', 'label'=>'Sedang Ujian',    'expr'=>"summary.in_progress",      'tone'=>'#0369a1','soft'=>'#e0f2fe','icon'=>'ri-computer-line'],
            ['key'=>'completed',   'label'=>'Selesai',         'expr'=>"summary.completed",        'tone'=>'#15803d','soft'=>'#dcfce7','icon'=>'ri-checkbox-circle-fill'],
            ['key'=>'issues',      'label'=>'Masalah/Kunci',   'expr'=>"issuesCount",              'tone'=>'#b91c1c','soft'=>'#fee2e2','icon'=>'ri-error-warning-fill'],
        ] as $sc)
        <button type="button"
                @click="filterStatus = (filterStatus === '{{ $sc['key'] }}' ? '' : '{{ $sc['key'] }}')"
                :class="filterStatus === '{{ $sc['key'] }}' && '{{ $sc['key'] }}' !== '' ? 'border-primary ring-2 ring-primary/20' : 'border-line hover:border-primary/40'"
                class="p-3 rounded-xl border bg-surface shadow-xs flex items-center gap-3 text-left transition cursor-pointer">
            <span class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0" style="background:{{ $sc['soft'] }};color:{{ $sc['tone'] }};">
                <i class="ri {{ $sc['icon'] }}"></i>
            </span>
            <div class="min-w-0">
                <span class="font-bold font-mono text-ink-strong text-lg block leading-none" x-text="{{ $sc['expr'] }}">—</span>
                <span class="text-[0.72rem] text-ink-muted mt-1 block truncate">{{ $sc['label'] }}</span>
            </div>
        </button>
        @endforeach
    </div>

    {{-- ── Distribusi status keseluruhan ──────────────────────────────────── --}}
    <div class="mb-5 rounded-xl border border-line bg-surface px-4 py-3 shadow-xs" x-cloak x-show="summary.total_registered > 0">
        <div class="flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800" role="img" aria-label="Distribusi status peserta">
            <template x-for="s in statusSegments" :key="s.key">
                <div class="h-full transition-all duration-500" :class="s.cls" :style="'width:' + s.pct + '%'" :title="s.label + ': ' + s.count + ' peserta'"></div>
            </template>
        </div>
        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
            <template x-for="s in statusSegments" :key="s.key">
                <span class="inline-flex items-center gap-1.5 text-[0.68rem] text-slate-500 dark:text-slate-400">
                    <span class="w-2 h-2 rounded-full" :class="s.cls"></span>
                    <span x-text="s.label"></span>
                    <span class="font-mono font-semibold text-slate-600 dark:text-slate-300" x-text="s.count"></span>
                </span>
            </template>
        </div>
    </div>

    {{-- ── Tabel Utama Monitoring — layout seperti screenshot ─────────────── --}}
    <x-admin::card padding="p-0" class="mb-5 overflow-hidden">
        {{-- Header kartu --}}
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-line">
            <div class="flex items-center gap-2 flex-wrap">
                <i class="ri ri-briefcase-fill text-primary"></i>
                @if ($isAllSchedules)
                    <span class="font-semibold text-sm text-ink-strong">Semua Jadwal Aktif (Gabungan Ruang / Mapel)</span>
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.68rem] font-semibold bg-primary/10 text-primary"
                          x-text="availableMapels.length + ' Mapel'"></span>
                @else
                    <span class="font-semibold text-sm text-ink-strong">{{ $selectedSchedule?->title }}</span>
                    <x-admin::badge variant="primary" class="font-mono">Token: {{ $selectedSchedule?->token ?? 'NONE' }}</x-admin::badge>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                {{-- Filter Mapel --}}
                <select x-model="filterMapel" x-show="availableMapels.length > 1" x-cloak
                        class="text-xs rounded-lg border border-line bg-surface py-1.5 px-2.5 text-ink-strong shadow-xs focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                        aria-label="Filter mapel">
                    <option value="">Semua Mapel</option>
                    <template x-for="m in availableMapels" :key="m">
                        <option :value="m" x-text="m"></option>
                    </template>
                </select>
                {{-- Filter Kelas --}}
                <select x-model="filterClass" x-show="availableClasses.length > 1" x-cloak
                        class="text-xs rounded-lg border border-line bg-surface py-1.5 px-2.5 text-ink-strong shadow-xs focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                        aria-label="Filter kelas">
                    <option value="">Semua Kelas</option>
                    <template x-for="c in availableClasses" :key="c">
                        <option :value="c" x-text="c"></option>
                    </template>
                </select>
                {{-- Cari siswa --}}
                <div class="relative">
                    <i class="ri ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                    <input type="text" x-model="searchQuery" placeholder="Cari nama / NIS / mapel…"
                           class="w-52 pl-9 pr-3 py-1.5 text-xs rounded-lg border border-line bg-surface text-ink-strong shadow-xs focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>
                {{-- Aksi massal (bulk) --}}
                <div class="flex flex-wrap items-center gap-1.5" x-show="bulkSelected.length > 0" x-cloak>
                    <span class="text-xs font-semibold text-slate-500">Massal (<span x-text="bulkSelected.length"></span>):</span>
                    <button type="button" @click="confirmBulkResetIzin()"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[0.7rem] font-semibold shadow-xs transition cursor-pointer">
                        <i class="ri ri-shield-keyhole-line"></i> Reset Izin
                    </button>
                    <button type="button" @click="confirmBulkForceFinish()"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-[0.7rem] font-semibold shadow-xs transition cursor-pointer">
                        <i class="ri ri-stop-circle-fill"></i> Paksa Selesai
                    </button>
                    @if ($canManageTimer)
                        <button type="button" @click="confirmBulkRetake()"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white text-[0.7rem] font-semibold shadow-xs transition cursor-pointer">
                            <i class="ri ri-loop-left-line"></i> Ulang Ujian
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="max-h-[65vh] overflow-auto">
            <table class="w-full border-collapse text-xs">
                <thead class="sticky top-0 z-10 border-b border-line bg-surface-muted text-[0.68rem] font-semibold text-ink-muted uppercase tracking-wider shadow-xs">
                    <tr class="border-b border-line/60">
                        <th rowspan="2" class="px-3 py-2.5 text-center w-10 align-middle">
                            <input type="checkbox" @change="toggleSelectAll($event)"
                                   class="w-3.5 h-3.5 rounded border-line text-primary focus:ring-primary" title="Pilih semua peserta aktif">
                        </th>
                        <th rowspan="2" class="px-3 py-2.5 text-center w-10 align-middle">NO.</th>
                        <th rowspan="2" class="px-3 py-2.5 text-left min-w-[200px] align-middle">DATA SISWA</th>
                        <th colspan="2" class="px-3 py-2 text-center border-l border-line/60">JADWAL UJIAN</th>
                        <th colspan="4" class="px-3 py-2 text-center border-l border-line/60">STATUS SISWA</th>
                        <th colspan="4" class="px-3 py-2 text-center border-l border-line/60">AKSI</th>
                    </tr>
                    <tr class="bg-slate-50/70 dark:bg-slate-800/30">
                        <th class="px-3 py-2 text-left border-l border-line/60">MAPEL</th>
                        <th class="px-3 py-2 text-left">KODE &amp; STATUS JADWAL</th>
                        <th class="px-3 py-2 text-center border-l border-line/60">MULAI</th>
                        <th class="px-3 py-2 text-center">DURASI</th>
                        <th class="px-3 py-2 text-center">FOULS</th>
                        <th class="px-3 py-2 text-center">JAWABAN</th>
                        <th class="px-3 py-2 text-center border-l border-line/60 whitespace-nowrap">RESET WAKTU/BLOKIR</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap">RESET IZIN</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap">PAKSA SELESAI</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap">ULANG UJIAN</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template x-for="(p, idx) in filteredParticipants" :key="p.attempt_id">
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors"
                            :class="p.status==='blocked' ? 'bg-red-50/40 dark:bg-red-950/20' : ''">

                            {{-- Checkbox --}}
                            <td class="border-l-2 px-3 py-2 text-center"
                                :class="{
                                    'border-l-emerald-500': p.status === 'completed',
                                    'border-l-sky-500': p.status === 'in_progress' && p.started_at,
                                    'border-l-rose-500': p.status === 'blocked',
                                    'border-l-amber-400': p.status === 'not_started' || p.status === 'reset' || (p.status === 'in_progress' && !p.started_at)
                                }">
                                <input type="checkbox"
                                       :value="String(p.attempt_id)"
                                       x-model="bulkSelected"
                                       :disabled="p.status==='not_started' || p.status==='reset' || (p.status==='in_progress' && !p.started_at)"
                                       class="w-3.5 h-3.5 rounded border-line text-primary focus:ring-primary disabled:opacity-30 cursor-pointer">
                            </td>

                            {{-- NO --}}
                            <td class="px-3 py-2 text-slate-400 font-mono text-[0.68rem]" x-text="idx+1"></td>

                            {{-- DATA SISWA --}}
                            <td class="px-3 py-2">
                                <div class="font-bold text-slate-800 dark:text-slate-100 text-xs" x-text="p.student_name"></div>
                                <div class="font-mono text-slate-400 text-[0.68rem]"
                                     x-text="(p.participant_number ? 'No. ' + p.participant_number + ' • ' : '') + (p.nis || '-')"></div>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    <span class="inline-flex items-center rounded-full px-1.5 py-0.5 text-[0.6rem] font-semibold bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400"
                                          x-text="p.class_name||'-'"></span>
                                    <template x-if="p.room_code">
                                        <span class="inline-flex items-center rounded-full px-1.5 py-0.5 text-[0.6rem] font-semibold bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400"
                                              x-text="p.room_code"></span>
                                    </template>
                                    <template x-if="p.session_code">
                                        <span class="inline-flex items-center rounded-full px-1.5 py-0.5 text-[0.6rem] font-semibold bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-400"
                                              x-text="p.session_code"></span>
                                    </template>
                                    <template x-if="p.extra_time_minutes > 0">
                                        <span class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[0.6rem] font-semibold bg-cyan-100 text-cyan-700 dark:bg-cyan-900/40 dark:text-cyan-400"
                                              :title="'Waktu tambahan: ' + p.extra_time_minutes + ' menit'">
                                            <i class="ri ri-alarm-add-line"></i><span x-text="'+' + p.extra_time_minutes + ' mnt'"></span>
                                        </span>
                                    </template>
                                    <template x-if="(p.attempt_number || 1) > 1">
                                        <span class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[0.6rem] font-semibold bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300"
                                              :title="'Peserta sedang/akan mengikuti ujian ke-' + p.attempt_number">
                                            <i class="ri ri-loop-left-line"></i><span x-text="'Ujian ke-' + p.attempt_number"></span>
                                        </span>
                                    </template>
                                    <template x-if="p.is_online && p.status !== 'completed'">
                                        <span class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[0.6rem] font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400"
                                              :title="p.ip_address ? 'IP: ' + p.ip_address : 'Sedang terhubung'">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>online
                                        </span>
                                    </template>
                                </div>
                            </td>

                            {{-- JADWAL: MAPEL --}}
                            <td class="px-3 py-2 border-l border-line/40">
                                <span class="font-semibold text-slate-700 dark:text-slate-200 text-xs" x-text="p.mapel||'—'"></span>
                            </td>

                            {{-- JADWAL: KODE & STATUS --}}
                            <td class="px-3 py-2">
                                <div class="flex items-center gap-1 flex-wrap">
                                    <span class="font-mono text-xs text-slate-700 dark:text-slate-200" x-text="p.schedule_token||'—'"></span>
                                    <span class="inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 text-[0.6rem] font-semibold"
                                          :class="p.schedule_status === 'active'
                                              ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400'
                                              : 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400'">
                                        <i class="ri ri-check-line text-[0.6rem]"></i>
                                        <span x-text="p.schedule_status || 'active'"></span>
                                    </span>
                                </div>
                            </td>

                            {{-- STATUS: MULAI --}}
                            <td class="px-3 py-2 text-center border-l border-line/40">
                                <template x-if="p.started_at">
                                    <span class="font-mono text-xs text-slate-700 dark:text-slate-300"
                                          x-text="fmtJam(p.started_at)"></span>
                                </template>
                                <template x-if="!p.started_at">
                                    <span class="text-slate-400 text-[0.68rem]">—</span>
                                </template>
                            </td>

                            {{-- STATUS: DURASI (sisa waktu) --}}
                            <td class="px-3 py-2 text-center">
                                <template x-if="p.status==='in_progress' && p.remaining_seconds!==null">
                                    <div class="flex flex-col items-center">
                                        <span class="inline-flex items-center gap-1 text-xs text-slate-700 dark:text-slate-300">
                                            <i class="ri ri-time-line text-amber-500"></i>
                                            <span x-text="fmtSisa(p.remaining_seconds)"></span>
                                        </span>
                                        <div class="mt-1 w-14 h-1 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden"
                                             :title="'Durasi alokasi: ' + (p.allocated_duration_minutes || '-') + ' menit'">
                                            <div class="h-full rounded-full transition-all"
                                                 :class="p.remaining_seconds < 300 ? 'bg-red-500' : (p.remaining_seconds < 900 ? 'bg-amber-500' : 'bg-primary')"
                                                 :style="'width:'+Math.min(100, (p.remaining_seconds / (p.allocated_duration_minutes*60||1))*100)+'%'"></div>
                                        </div>
                                        <span class="text-[0.6rem] text-slate-400 mt-0.5" x-text="(p.allocated_duration_minutes || '-') + ' mnt'"></span>
                                    </div>
                                </template>
                                <template x-if="p.status==='completed'">
                                    <span class="inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 text-[0.68rem] font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400">
                                        <i class="ri ri-check-double-line"></i>Selesai
                                    </span>
                                </template>
                                <template x-if="p.status==='blocked'">
                                    <span class="inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 text-[0.68rem] font-semibold bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400">
                                        <i class="ri ri-lock-fill"></i>Terkunci
                                    </span>
                                </template>
                                <template x-if="p.status==='not_started' || p.status==='reset' || (p.status==='in_progress' && !p.started_at)">
                                    <span class="inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 text-[0.68rem] font-semibold bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400"
                                          x-text="(p.attempt_number || 1) > 1 ? 'Siap Ulang (ke-' + p.attempt_number + ')' : 'Belum ujian'">
                                    </span>
                                </template>
                            </td>

                            {{-- STATUS: FOULS --}}
                            <td class="px-3 py-2 text-center">
                                <span class="inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 text-[0.68rem] font-bold leading-tight ring-1 ring-inset"
                                      :class="p.violations_count>0
                                          ? 'bg-red-50 text-red-700 ring-red-200 dark:bg-red-950/30 dark:text-red-400 dark:ring-red-800'
                                          : 'bg-slate-100 text-slate-500 ring-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-700'"
                                      x-text="p.violations_count+' x'"></span>
                                <div class="mt-1 font-mono text-[0.6rem] flex items-center justify-center gap-0.5" x-show="p.violations_count>0">
                                    <span class="text-lime-600 dark:text-lime-400" x-text="p.violations_ringan+'r'" title="Ringan"></span>
                                    <span class="text-slate-400">/</span>
                                    <span class="text-amber-600 dark:text-amber-400" x-text="p.violations_sedang+'s'" title="Sedang"></span>
                                    <span class="text-slate-400">/</span>
                                    <span class="text-red-700 dark:text-red-400" x-text="p.violations_berat+'b'" title="Berat"></span>
                                </div>
                            </td>

                            {{-- STATUS: JAWABAN --}}
                            <td class="px-3 py-2 text-center">
                                <template x-if="p.total_questions > 0">
                                    <div class="flex flex-col items-center gap-0.5">
                                        <span class="font-mono text-[0.7rem] font-semibold text-slate-600 dark:text-slate-300"
                                              x-text="p.answered_count + '/' + p.total_questions"></span>
                                        <div class="w-12 h-1 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                            <div class="h-full rounded-full bg-primary transition-all"
                                                 :style="'width:' + Math.min(100, (p.answered_count / p.total_questions) * 100) + '%'"></div>
                                        </div>
                                        <template x-if="p.doubtful_count > 0">
                                            <span class="text-[0.6rem] font-semibold text-amber-600 dark:text-amber-400"
                                                  x-text="'ragu ' + p.doubtful_count"></span>
                                        </template>
                                    </div>
                                </template>
                                <template x-if="!(p.total_questions > 0)">
                                    <span class="text-slate-300 dark:text-slate-600 text-[0.65rem]">—</span>
                                </template>
                            </td>

                            {{-- ===== AKSI: RESET WAKTU/BLOKIR ===== --}}
                            <td class="px-2.5 py-2 text-center border-l border-line/40 whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    {{-- Tombol reset timer — hanya tampil saat in_progress, hanya admin/panitia --}}
                                    @if ($canManageTimer)
                                        <template x-if="p.status==='in_progress' && p.started_at">
                                            <button type="button" @click="openResetTimer(p.attempt_id, p.student_name)"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[0.7rem] font-semibold shadow-xs transition cursor-pointer"
                                                    title="Reset Waktu Pengerjaan (mulai ulang timer dari awal)" aria-label="Reset waktu pengerjaan">
                                                <i class="ri ri-restart-line text-xs"></i>
                                                <span>Reset</span>
                                            </button>
                                        </template>
                                    @endif
                                    {{-- Tombol tambah waktu — tampil saat in_progress (semua peran proctor) --}}
                                    <template x-if="p.status==='in_progress' && p.started_at">
                                        <button type="button" @click="openAddTime(p.attempt_id, p.student_name)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-[0.7rem] font-semibold shadow-xs transition cursor-pointer"
                                                title="Tambah Waktu Pengerjaan" aria-label="Tambah waktu pengerjaan">
                                            <i class="ri ri-time-line text-xs"></i>
                                            <span>+Waktu</span>
                                        </button>
                                    </template>
                                    {{-- Tombol buka kunci — hanya tampil saat blocked --}}
                                    <template x-if="p.status==='blocked'">
                                        <button type="button" @click="unblock(p.attempt_id, p.student_name)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[0.7rem] font-semibold shadow-xs transition cursor-pointer"
                                                title="Buka Kunci Ujian" aria-label="Buka kunci ujian">
                                            <i class="ri ri-lock-unlock-fill text-xs"></i>
                                            <span>Buka Kunci</span>
                                        </button>
                                    </template>
                                    {{-- Jika sudah selesai atau belum mulai / sudah direset --}}
                                    <template x-if="p.status==='completed' || p.status==='not_started' || p.status==='reset' || (p.status==='in_progress' && !p.started_at)">
                                        <span class="text-slate-300 dark:text-slate-600 text-xs">—</span>
                                    </template>
                                </div>
                            </td>

                            {{-- ===== AKSI: RESET IZIN (login/device) ===== --}}
                            <td class="px-2.5 py-2 text-center whitespace-nowrap">
                                <template x-if="(p.status==='in_progress' && p.started_at) || p.status==='blocked'">
                                    <button type="button" @click="resetLogin(p.attempt_id, p.student_name)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[0.7rem] font-semibold shadow-xs transition cursor-pointer"
                                            title="Reset Sesi Login / Izin Perangkat" aria-label="Reset sesi login">
                                        <i class="ri ri-shield-keyhole-line text-xs"></i>
                                        <span>Reset Izin</span>
                                    </button>
                                </template>
                                <template x-if="p.status==='completed' || p.status==='not_started' || p.status==='reset' || (p.status==='in_progress' && !p.started_at)">
                                    <span class="text-slate-300 dark:text-slate-600 text-xs">—</span>
                                </template>
                            </td>

                            {{-- ===== AKSI: PAKSA SELESAI ===== --}}
                            <td class="px-2.5 py-2 text-center whitespace-nowrap">
                                <template x-if="(p.status==='in_progress' && p.started_at) || p.status==='blocked'">
                                    <button type="button" @click="forceFinish(p.attempt_id, p.student_name)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-[0.7rem] font-semibold shadow-xs transition cursor-pointer"
                                            title="Paksa Selesai Ujian" aria-label="Paksa selesaikan ujian">
                                        <i class="ri ri-stop-circle-fill text-xs"></i>
                                        <span>Paksa Selesai</span>
                                    </button>
                                </template>
                                <template x-if="p.status==='completed'">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[0.68rem] font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400">
                                        <i class="ri ri-check-line"></i> Selesai
                                    </span>
                                </template>
                                <template x-if="p.status==='not_started' || p.status==='reset' || (p.status==='in_progress' && !p.started_at)">
                                    <span class="text-slate-300 dark:text-slate-600 text-xs">—</span>
                                </template>
                            </td>

                            {{-- ===== AKSI: ULANG UJIAN ===== --}}
                            <td class="px-2.5 py-2 text-center whitespace-nowrap">
                                @if ($canManageTimer)
                                    <template x-if="p.status!=='not_started' && p.status!=='reset' && (p.status!=='in_progress' || p.started_at)">
                                        <button type="button" @click="ulangUjian(p.attempt_id, p.student_name)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white text-[0.7rem] font-semibold shadow-xs transition cursor-pointer"
                                                title="Ulang Ujian (hapus jawaban, reset status & waktu)" aria-label="Ulang ujian">
                                            <i class="ri ri-loop-left-line text-xs"></i>
                                            <span>Ulang</span>
                                        </button>
                                    </template>
                                    <template x-if="p.status==='not_started' || p.status==='reset' || (p.status==='in_progress' && !p.started_at)">
                                        <span class="text-slate-300 dark:text-slate-600 text-xs">—</span>
                                    </template>
                                @else
                                    <span class="text-slate-300 dark:text-slate-600 text-[0.65rem]" title="Hanya admin/panitia">—</span>
                                @endif
                            </td>
                        </tr>
                    </template>

                    {{-- Empty state --}}
                    <tr x-show="filteredParticipants.length===0">
                        <td colspan="13">
                            <div class="py-8 text-center text-slate-400">
                                <i class="ri ri-group-line text-3xl block mb-2"></i>
                                <p class="text-sm">Tidak ada data peserta atau belum ada yang memulai ujian.</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Legenda status & pelanggaran --}}
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2 border-t border-line bg-surface-muted/50 text-[0.65rem] text-slate-500 dark:text-slate-400">
            <span class="font-semibold text-slate-600 dark:text-slate-300">Keterangan:</span>
            <span class="inline-flex items-center gap-1">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>online
            </span>
            <span class="inline-flex items-center gap-1">
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>hampir habis waktu (&lt;15 mnt)
            </span>
            <span>Fouls: <span class="font-bold text-lime-600 dark:text-lime-400">r</span>=ringan,
                <span class="font-bold text-amber-500">s</span>=sedang,
                <span class="font-bold text-red-600 dark:text-red-400">b</span>=berat</span>
            <span class="ml-auto font-mono" x-text="filteredParticipants.length + ' / ' + participants.length + ' peserta'"></span>
        </div>
    </x-admin::card>

    {{-- ── Belum Mulai Ujian ───────────────────────────────────────────────── --}}
    <x-admin::card title="Belum Mulai Ujian" icon="ri ri-timer-flash-line" class="mb-5">
        <x-slot:actions>
            <x-admin::badge variant="secondary" size="xs" x-text="notStarted.length+' siswa'" />
            <button type="button" @click="showBelumUjian=!showBelumUjian"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-line bg-surface text-ink-muted text-[11px] font-semibold hover:bg-surface-muted hover:text-ink-strong transition cursor-pointer"
                    x-text="showBelumUjian ? 'Sembunyikan' : 'Tampilkan'"></button>
        </x-slot:actions>
        <div class="overflow-x-auto" x-show="showBelumUjian">
            <table class="w-full border-collapse mb-0 text-xs">
                <thead class="border-b border-line bg-surface-muted/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-2.5 text-left">No. Peserta</th>
                        <th class="px-4 py-2.5 text-left">Nama</th>
                        <th class="px-4 py-2.5 text-left">NIS</th>
                        <th class="px-4 py-2.5 text-left">Kelas</th>
                        <th class="px-4 py-2.5 text-left">Mapel</th>
                        <th class="px-4 py-2.5 text-left">Ruang</th>
                        <th class="px-4 py-2.5 text-left">Sesi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template x-for="s in filteredNotStarted" :key="(s.schedule_id||'0')+'-'+s.student_id">
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="px-4 py-2 font-mono" x-text="s.participant_number||'-'"></td>
                            <td class="px-4 py-2 font-bold text-slate-800 dark:text-slate-100" x-text="s.student_name"></td>
                            <td class="px-4 py-2 font-mono text-slate-500" x-text="s.nis||'-'"></td>
                            <td class="px-4 py-2" x-text="s.class_name||'-'"></td>
                            <td class="px-4 py-2 font-semibold text-slate-700 dark:text-slate-200" x-text="s.mapel||'—'"></td>
                            <td class="px-4 py-2" x-text="s.room_name||'-'"></td>
                            <td class="px-4 py-2" x-text="s.session_name||'-'"></td>
                        </tr>
                    </template>
                    <tr x-show="filteredNotStarted.length===0">
                        <td colspan="7">
                            <div class="py-6 text-center text-slate-400">
                                <i class="ri ri-checkbox-circle-line text-3xl block mb-2"></i>
                                <p class="text-sm" x-text="notStarted.length===0
                                    ? 'Semua peserta yang terdata sudah memulai ujian.'
                                    : 'Tidak ditemukan untuk kata kunci pencarian.'"></p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-admin::card>
@endif

{{-- ── Ringkasan live lintas jadwal ──────────────────────────────────────── --}}
<x-admin::card title="Ringkasan Pelaksanaan" icon="ri ri-line-chart-line" class="mt-3">
    <x-slot:actions>
        <x-admin::badge variant="secondary" x-show="liveEtag">cache 304</x-admin::badge>
    </x-slot:actions>
    <div class="flex items-center gap-2 mb-3">
        <span class="text-xs text-slate-600 dark:text-slate-400">Tanggal:</span>
        <input type="date" x-model="liveTanggal" @change="liveEtag=null; fetchLiveStats()"
               class="w-auto rounded-lg border border-line bg-surface py-1 px-2 text-xs text-ink-strong focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" aria-label="Tanggal ringkasan">
        <x-admin::button variant="outline" size="sm" icon="ri ri-radar-line"
            @click="livePolling = !livePolling; if (livePolling) { liveEtag = null; fetchLiveStats(); }"
            x-text="livePolling ? 'Pantau: ON' : 'Pantau: OFF'" />
    </div>
    <div class="overflow-x-auto -mx-4">
        <table class="w-full border-collapse mb-0 text-xs">
            <thead class="border-b border-line bg-surface-muted/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                <tr>
                    <th class="px-4 py-2.5 text-left">Jadwal</th>
                    <th class="px-4 py-2.5 text-center">Terdaftar</th>
                    <th class="px-4 py-2.5 text-center">Sedang</th>
                    <th class="px-4 py-2.5 text-center">Selesai</th>
                    <th class="px-4 py-2.5 text-center">Belum</th>
                    <th class="px-4 py-2.5 text-center">Kunci</th>
                    <th class="px-4 py-2.5 text-left w-[150px]">Progres</th>
                    <th class="px-4 py-2.5 text-center">Sisa waktu terlama</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <template x-for="j in liveJadwal" :key="j.schedule_id">
                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                        <td class="px-4 py-2.5">
                            <div class="font-bold text-slate-800 dark:text-slate-100" x-text="j.title"></div>
                            <div class="text-slate-400 text-[0.68rem]"
                                 x-text="(j.mapel||'-')+' • '+fmtJam(j.start_time)+'–'+fmtJam(j.end_time)"></div>
                            <template x-if="j.expired">
                                <span class="mt-0.5 inline-flex items-center rounded-full px-1.5 py-0.5 text-[0.6rem] font-semibold bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400">lewat jadwal</span>
                            </template>
                        </td>
                        <td class="px-4 py-2.5 text-center font-mono" x-text="j.terdaftar"></td>
                        <td class="px-4 py-2.5 text-center font-mono text-sky-700 dark:text-sky-400" x-text="j.sedang"></td>
                        <td class="px-4 py-2.5 text-center font-mono text-emerald-700 dark:text-emerald-400" x-text="j.selesai"></td>
                        <td class="px-4 py-2.5 text-center font-mono text-slate-500" x-text="j.belum"></td>
                        <td class="px-4 py-2.5 text-center font-mono text-red-700 dark:text-red-400" x-text="j.diblokir"></td>
                        <td class="px-4 py-2.5">
                            <div class="rounded-full overflow-hidden bg-slate-200 dark:bg-slate-700" style="height:6px;">
                                <div class="h-full rounded-full transition-all"
                                     :class="j.pct_selesai >= 100 ? 'bg-emerald-500' : 'bg-primary'"
                                     :style="'width:'+j.pct_selesai+'%'"></div>
                            </div>
                            <div class="text-slate-400 text-end text-[0.65rem]" x-text="j.pct_selesai+'%'"></div>
                        </td>
                        <td class="px-4 py-2.5 text-center font-mono text-[0.72rem]" x-text="formatSisaWaktu(j.sisa_waktu_terlama_detik)"></td>
                    </tr>
                </template>
                <tr class="border-t-2 border-line bg-surface-muted/60 font-bold" x-show="liveJadwal.length > 0">
                    <td class="px-4 py-2.5 text-slate-700 dark:text-slate-200">Total Keseluruhan</td>
                    <td class="px-4 py-2.5 text-center font-mono" x-text="liveTotals.terdaftar"></td>
                    <td class="px-4 py-2.5 text-center font-mono text-sky-700 dark:text-sky-400" x-text="liveTotals.sedang"></td>
                    <td class="px-4 py-2.5 text-center font-mono text-emerald-700 dark:text-emerald-400" x-text="liveTotals.selesai"></td>
                    <td class="px-4 py-2.5 text-center font-mono text-slate-500" x-text="liveTotals.belum"></td>
                    <td class="px-4 py-2.5 text-center font-mono text-red-700 dark:text-red-400" x-text="liveTotals.diblokir"></td>
                    <td class="px-4 py-2.5">
                        <div class="rounded-full overflow-hidden bg-slate-200 dark:bg-slate-700" style="height:6px;">
                            <div class="h-full rounded-full bg-emerald-500" :style="'width:' + liveTotals.pct + '%'"></div>
                        </div>
                        <div class="text-slate-500 text-end text-[0.65rem]" x-text="liveTotals.pct + '% selesai'"></div>
                    </td>
                    <td class="px-4 py-2.5 text-center font-mono text-[0.72rem]" x-text="formatSisaWaktu(liveTotals.sisa)"></td>
                </tr>
                <tr x-show="liveJadwal.length===0">
                    <td colspan="8">
                        <div class="py-6 text-center text-slate-400">
                            <i class="ri ri-inbox-line text-3xl block mb-2"></i>
                            <p class="text-sm">Tidak ada jadwal ujian pada tanggal tersebut.</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-admin::card>

{{-- ── Modal Reset Waktu ──────────────────────────────────────────────────── --}}
<div x-show="timerTarget" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" @keydown.escape.window="timerTarget=null">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-line p-6">
        <div class="flex items-center gap-3 mb-4">
            <span class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-950/50 flex items-center justify-center text-amber-600 dark:text-amber-400">
                <i class="ri ri-restart-line text-lg"></i>
            </span>
            <div>
                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm">Reset Waktu Pengerjaan</h3>
                <p class="text-slate-500 text-xs" x-text="timerNama"></p>
            </div>
        </div>
        <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 mb-4 text-xs text-amber-700 dark:text-amber-400">
            <i class="ri ri-information-line"></i>
            Jawaban yang sudah tersimpan <strong>tidak dihapus</strong>. Timer dimulai ulang dengan durasi penuh jadwal dari sekarang.
        </div>
        <label class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1 block">Alasan (wajib)</label>
        <textarea x-model="timerAlasan" rows="2" class="w-full rounded-lg border border-line bg-surface py-1.5 px-2.5 text-xs text-ink-strong transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary mb-3" placeholder="Contoh: server mati 40 menit."></textarea>
        <label class="flex items-center gap-2 cursor-pointer mb-4">
            <input type="checkbox" x-model="timerResetPelanggaran" class="w-4 h-4 rounded border-line text-primary focus:ring-primary">
            <span class="text-sm text-slate-600 dark:text-slate-300">Sekaligus nolkan hitungan pelanggaran</span>
        </label>
        <div class="flex justify-end gap-2">
            <button @click="timerTarget=null" class="px-4 py-2 rounded-lg border border-line text-slate-600 dark:text-slate-300 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition">Batal</button>
            <button @click="submitResetTimer()" :disabled="timerLoading"
                    class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold disabled:opacity-50 transition"
                    x-text="timerLoading ? 'Memproses…' : 'Reset Waktu'"></button>
        </div>
    </div>
</div>

{{-- ── Modal Ulang Ujian ───────────────────────────────────────────────────── --}}
<div x-show="retakeTarget" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" @keydown.escape.window="retakeTarget=null">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-line p-6">
        <div class="flex items-center gap-3 mb-4">
            <span class="w-10 h-10 rounded-xl bg-violet-100 dark:bg-violet-950/50 flex items-center justify-center text-violet-600 dark:text-violet-400">
                <i class="ri ri-loop-left-line text-lg"></i>
            </span>
            <div>
                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm">Ulang Ujian</h3>
                <p class="text-slate-500 text-xs" x-text="retakeNama"></p>
            </div>
        </div>
        <div class="p-3 rounded-lg bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 mb-4 text-xs text-red-700 dark:text-red-400">
            <i class="ri ri-error-warning-line"></i>
            <strong>Peringatan!</strong> Semua jawaban peserta akan <strong>dihapus permanen</strong> dan timer direset ke nol. Peserta harus login ulang dan mengerjakan dari awal. Aksi ini tidak dapat dibatalkan.
        </div>
        <label class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1 block">Alasan (wajib)</label>
        <textarea x-model="retakeAlasan" rows="2" class="w-full rounded-lg border border-line bg-surface py-1.5 px-2.5 text-xs text-ink-strong transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary mb-4" placeholder="Contoh: peserta salah masuk jadwal."></textarea>
        <div class="flex justify-end gap-2">
            <button @click="retakeTarget=null" class="px-4 py-2 rounded-lg border border-line text-slate-600 dark:text-slate-300 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition">Batal</button>
            <button @click="submitUlangUjian()" :disabled="retakeLoading"
                    class="px-4 py-2 rounded-lg bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold disabled:opacity-50 transition"
                    x-text="retakeLoading ? 'Memproses…' : 'Ya, Ulang Ujian'"></button>
        </div>
    </div>
</div>

{{-- ── Modal Tambah Waktu ──────────────────────────────────────────────────── --}}
<div x-show="addTimeTarget" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" @keydown.escape.window="addTimeTarget=null">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-line p-6">
        <div class="flex items-center gap-3 mb-4">
            <span class="w-10 h-10 rounded-xl bg-cyan-100 dark:bg-cyan-950/50 flex items-center justify-center text-cyan-600 dark:text-cyan-400">
                <i class="ri ri-alarm-add-line text-lg"></i>
            </span>
            <div>
                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm">Tambah Waktu Pengerjaan</h3>
                <p class="text-slate-500 text-xs" x-text="addTimeNama"></p>
            </div>
        </div>
        <div class="p-3 rounded-lg bg-cyan-50 dark:bg-cyan-950/30 border border-cyan-200 dark:border-cyan-800 mb-4 text-xs text-cyan-700 dark:text-cyan-400">
            <i class="ri ri-information-line"></i>
            Menambah durasi pengerjaan <strong>tanpa menghapus jawaban</strong>. Jam peserta diperpanjang sesuai menit yang diinput.
        </div>
        <label class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1 block">Menit tambahan (1–180)</label>
        <input type="number" x-model.number="addTimeMinutes" min="1" max="180" step="1"
               class="w-full rounded-lg border border-line bg-surface py-1.5 px-2.5 text-xs text-ink-strong transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary mb-3">
        <label class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1 block">Alasan (wajib)</label>
        <textarea x-model="addTimeAlasan" rows="2" class="w-full rounded-lg border border-line bg-surface py-1.5 px-2.5 text-xs text-ink-strong transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary mb-4" placeholder="Contoh: pemadaman listrik 20 menit."
                  @keydown.enter.ctrl="submitAddTime()" @keydown.enter.meta="submitAddTime()"></textarea>
        <div class="flex justify-end gap-2">
            <button @click="addTimeTarget=null" class="px-4 py-2 rounded-lg border border-line text-slate-600 dark:text-slate-300 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition">Batal</button>
            <button @click="submitAddTime()" :disabled="addTimeLoading"
                    class="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-sm font-semibold disabled:opacity-50 transition"
                    x-text="addTimeLoading ? 'Memproses…' : 'Tambah Waktu'"></button>
        </div>
    </div>
</div>

{{-- ── Modal Buka Kunci ────────────────────────────────────────────────────── --}}
<div x-show="unblockTarget" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" @keydown.escape.window="unblockTarget=null">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-line p-6">
        <div class="flex items-center gap-3 mb-4">
            <span class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-950/50 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                <i class="ri ri-lock-unlock-fill text-lg"></i>
            </span>
            <div>
                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm">Buka Kunci Ujian</h3>
                <p class="text-slate-500 text-xs" x-text="unblockNama"></p>
            </div>
        </div>
        <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 mb-4 text-xs text-emerald-700 dark:text-emerald-400">
            <i class="ri ri-information-line"></i>
            Jika peserta terkunci otomatis karena batas pelanggaran, centang reset pelanggaran agar tidak langsung terkunci kembali saat melanjutkan ujian.
        </div>
        <label class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1 block">Alasan (opsional)</label>
        <textarea x-model="unblockAlasan" rows="2" class="w-full rounded-lg border border-line bg-surface py-1.5 px-2.5 text-xs text-ink-strong transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary mb-3" placeholder="Dibuka oleh pengawas"></textarea>
        <label class="flex items-center gap-2 cursor-pointer mb-4">
            <input type="checkbox" x-model="unblockResetViolations" class="w-4 h-4 rounded border-line text-primary focus:ring-primary">
            <span class="text-sm text-slate-600 dark:text-slate-300">Nolkan hitungan pelanggaran (cegah blokir ulang otomatis)</span>
        </label>
        <div class="flex justify-end gap-2">
            <button @click="unblockTarget=null" class="px-4 py-2 rounded-lg border border-line text-slate-600 dark:text-slate-300 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition">Batal</button>
            <button @click="submitUnblock()" :disabled="unblockLoading"
                    class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold disabled:opacity-50 transition"
                    x-text="unblockLoading ? 'Memproses…' : 'Ya, Buka Kunci'"></button>
        </div>
    </div>
</div>

</div>{{-- /x-data --}}

@push('styles')
<style>
[x-cloak] { display: none !important; }
@keyframes spin { to { transform: rotate(360deg); } }
.spin-icon { animation: spin .7s linear infinite; }
</style>
@endpush

@push('scripts')
@php
    $endpoints = [
        'liveStats'   => route('cbt.proctor.live_stats'),
        'monitor'     => route('cbt.proctor.monitor', ['scheduleId' => '__ID__']),
        'resetLogin'  => route('cbt.proctor.reset_login', ['attemptId' => '__ID__']),
        'addTime'     => route('cbt.proctor.add_time', ['attemptId' => '__ID__']),
        'resetTimer'  => route('cbt.proctor.reset_timer', ['attemptId' => '__ID__']),
        'unblock'     => route('cbt.proctor.unblock', ['attemptId' => '__ID__']),
        'forceFinish' => route('cbt.proctor.force_finish', ['attemptId' => '__ID__']),
        'retake'      => route('cbt.proctor.retake', ['attemptId' => '__ID__']),
    ];
    $scheduleCode  = $selectedSchedule?->token ?? '—';
    $scheduleMapel = $selectedSchedule?->questionBank?->subject?->name
        ?? $selectedSchedule?->questionBank?->name
        ?? '—';
@endphp
<script>
const MONITOR_EP    = @json($endpoints);
const SCHEDULE_CODE = @json($scheduleCode);
const SCHEDULE_MAPEL = @json($scheduleMapel);

const monitorUrl = (key, id) => MONITOR_EP[key].replace('__ID__', id);

function proctorMonitor(scheduleId, roomId = '', sessionId = '') {
    return {
        scheduleId,
        roomId,
        sessionId,
        loading: false,
        autoRefresh: true,
        searchQuery: '',
        filterMapel: '',
        filterClass: '',
        filterStatus: '',
        showBelumUjian: true,

        participants: [],
        notStarted: [],
        summary: {
            total_registered: 0,
            total_participants: 0,
            in_progress: 0,
            completed: 0,
            blocked: 0,
            not_started: 0,
        },

        // Computed getters
        get scheduleCode()  { return SCHEDULE_CODE; },
        get scheduleMapel() { return SCHEDULE_MAPEL; },

        // Bulk select
        bulkSelected: [],

        // Modal reset timer
        timerTarget: null,
        timerNama: '',
        timerAlasan: '',
        timerResetPelanggaran: false,
        timerLoading: false,

        // Modal ulang ujian
        retakeTarget: null,
        retakeNama: '',
        retakeAlasan: '',
        retakeLoading: false,

        // Modal tambah waktu
        addTimeTarget: null,
        addTimeNama: '',
        addTimeMinutes: 15,
        addTimeAlasan: '',
        addTimeLoading: false,

        // Modal buka kunci
        unblockTarget: null,
        unblockNama: '',
        unblockAlasan: 'Dibuka oleh pengawas',
        unblockResetViolations: true,
        unblockLoading: false,

        lastUpdated: null,

        // Live stats
        intervalId: null,
        liveInterval: null,
        liveJadwal: [],
        liveTanggal: '{{ now()->toDateString() }}',
        liveEtag: null,
        livePolling: true,
        activityDebounce: null,

        init() {
            if (this.scheduleId) {
                this.fetchMonitorData();
                this.intervalId = setInterval(() => { if (this.autoRefresh) this.fetchMonitorData(); }, 5000);
            }
            this.fetchLiveStats();
            this.liveInterval = setInterval(() => { if (this.livePolling) this.fetchLiveStats(); }, 30000);

            // Sinyal Reverb (echo.js) → event DOM 'cbt:exam-activity'. Setiap jawaban
            // yang tersimpan memicu sinyal ini; debounce agar lonjakan save massal
            // tidak membanjiri endpoint. Tabel detail tetap mengandalkan polling 5 dtk.
            this._onExamActivity = () => {
                if (this.activityDebounce) return;
                this.activityDebounce = setTimeout(() => {
                    this.activityDebounce = null;
                    this.fetchLiveStats();
                }, 2000);
            };
            document.addEventListener('cbt:exam-activity', this._onExamActivity);
        },

        destroy() {
            if (this.intervalId)   clearInterval(this.intervalId);
            if (this.liveInterval) clearInterval(this.liveInterval);
            if (this.activityDebounce) clearTimeout(this.activityDebounce);
            if (this._onExamActivity) document.removeEventListener('cbt:exam-activity', this._onExamActivity);
        },

        get issuesCount() {
            return this.participants.filter(p => p.status === 'blocked' || p.violations_count > 0).length;
        },

        // Segmen untuk stacked progress bar distribusi status
        get statusSegments() {
            const t = this.summary.total_registered || 0;
            if (!t) return [];
            return [
                { key: 'not_started', label: 'Belum Mulai',  count: this.summary.not_started || 0, cls: 'bg-slate-400 dark:bg-slate-500' },
                { key: 'in_progress', label: 'Sedang Ujian', count: this.summary.in_progress || 0, cls: 'bg-sky-500' },
                { key: 'completed',   label: 'Selesai',      count: this.summary.completed   || 0, cls: 'bg-emerald-500' },
                { key: 'blocked',     label: 'Terkunci',     count: this.summary.blocked     || 0, cls: 'bg-red-500' },
            ].map(s => ({ ...s, pct: Math.round((s.count / t) * 1000) / 10 }));
        },

        // Total seluruh jadwal untuk baris ringkasan live
        get liveTotals() {
            const t = { terdaftar: 0, sedang: 0, selesai: 0, belum: 0, diblokir: 0, sisa: 0 };
            this.liveJadwal.forEach(j => {
                t.terdaftar += j.terdaftar || 0;
                t.sedang    += j.sedang    || 0;
                t.selesai   += j.selesai   || 0;
                t.belum     += j.belum     || 0;
                t.diblokir  += j.diblokir  || 0;
                if ((j.sisa_waktu_terlama_detik || 0) > t.sisa) t.sisa = j.sisa_waktu_terlama_detik;
            });
            t.pct = t.terdaftar ? Math.round((t.selesai / t.terdaftar) * 100) : 0;
            return t;
        },

        get availableMapels() {
            const set = new Set();
            this.participants.forEach(p => p.mapel && p.mapel !== '—' && set.add(p.mapel));
            this.notStarted.forEach(s => s.mapel && s.mapel !== '—' && set.add(s.mapel));
            return [...set].sort();
        },

        get availableClasses() {
            const set = new Set();
            this.participants.forEach(p => p.class_name && set.add(p.class_name));
            this.notStarted.forEach(s => s.class_name && set.add(s.class_name));
            return [...set].sort();
        },

        get filteredParticipants() {
            const q = (this.searchQuery || '').toLowerCase();
            return this.participants.filter(p => {
                if (this.filterStatus === 'issues') {
                    if (p.status !== 'blocked' && !(p.violations_count > 0)) return false;
                } else if (this.filterStatus === 'not_started') {
                    if (!(p.status === 'not_started' || p.status === 'reset' || (p.status === 'in_progress' && !p.started_at))) return false;
                } else if (this.filterStatus === 'in_progress') {
                    if (!(p.status === 'in_progress' && p.started_at)) return false;
                } else if (this.filterStatus === 'completed') {
                    if (p.status !== 'completed') return false;
                }
                if (this.filterMapel && p.mapel !== this.filterMapel) return false;
                if (this.filterClass && p.class_name !== this.filterClass) return false;
                if (!q) return true;
                return (p.student_name || '').toLowerCase().includes(q) ||
                    (p.nis || '').toLowerCase().includes(q) ||
                    (p.participant_number || '').toLowerCase().includes(q) ||
                    (p.class_name || '').toLowerCase().includes(q) ||
                    (p.mapel || '').toLowerCase().includes(q);
            });
        },

        get filteredNotStarted() {
            const q = (this.searchQuery || '').toLowerCase();
            return this.notStarted.filter(s => {
                if (this.filterMapel && s.mapel !== this.filterMapel) return false;
                if (this.filterClass && s.class_name !== this.filterClass) return false;
                if (!q) return true;
                return (s.student_name || '').toLowerCase().includes(q) ||
                    (s.nis || '').toLowerCase().includes(q) ||
                    (s.participant_number || '').toLowerCase().includes(q) ||
                    (s.class_name || '').toLowerCase().includes(q) ||
                    (s.mapel || '').toLowerCase().includes(q);
            });
        },

        toggleSelectAll(e) {
            if (e.target.checked) {
                this.bulkSelected = this.filteredParticipants
                    .filter(p => !(p.status === 'not_started' || p.status === 'reset' || (p.status === 'in_progress' && !p.started_at)))
                    .map(p => String(p.attempt_id));
            } else {
                this.bulkSelected = [];
            }
        },

        // ── Fetch ──────────────────────────────────────────────────────────────
        async fetchMonitorData() {
            if (!this.scheduleId) return;
            this.loading = true;
            try {
                const qs = new URLSearchParams();
                if (this.roomId)    qs.set('room_id', this.roomId);
                if (this.sessionId) qs.set('session_id', this.sessionId);
                const url = monitorUrl('monitor', this.scheduleId) + (qs.toString() ? `?${qs}` : '');
                const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (r.ok) {
                    const d = await r.json();
                    this.participants = d.participants || [];
                    this.notStarted  = d.not_started  || [];
                    this.summary     = { ...this.summary, ...(d.summary || {}) };
                    this.lastUpdated = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                }
            } catch(e) { console.error(e); } finally { this.loading = false; }
        },

        // ── HTTP helper ────────────────────────────────────────────────────────
        async _post(url, body = {}) {
            try {
                const r = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_HASH,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(body),
                });
                const d = await r.json();
                if (r.ok && d.success) return { ok: true, message: d.message || 'Aksi berhasil.' };
                const first = d.errors ? Object.values(d.errors)[0][0] : null;
                return { ok: false, message: first || d.message || 'Aksi gagal.' };
            } catch(e) {
                return { ok: false, message: 'Terjadi kesalahan jaringan.' };
            }
        },

        // ── Aksi Individual ────────────────────────────────────────────────────

        // RESET IZIN — reset session_token & device_fingerprint
        async resetLogin(id, name) {
            const reason = await window.cbtPrompt(`Alasan reset izin perangkat untuk ${name}?`, {
                title: 'Reset Izin Perangkat',
                defaultValue: 'Peserta ganti perangkat / gagal login',
                okText: 'Reset Izin',
            });
            if (reason === null) return;
            const res = await this._post(monitorUrl('resetLogin', id), {
                reason: reason.trim() || 'Reset izin oleh pengawas',
            });
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) this.fetchMonitorData();
        },

        // RESET WAKTU/BLOKIR — open modal timer
        openResetTimer(id, name) {
            this.timerTarget          = id;
            this.timerNama            = name;
            this.timerAlasan          = '';
            this.timerResetPelanggaran = false;
        },

        async submitResetTimer() {
            if (!this.timerAlasan.trim()) {
                cbtToast('error', 'Alasan reset waktu wajib diisi.');
                return;
            }
            this.timerLoading = true;
            const res = await this._post(monitorUrl('resetTimer', this.timerTarget), {
                reason:           this.timerAlasan.trim(),
                reset_violations: this.timerResetPelanggaran,
            });
            this.timerLoading = false;
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) {
                this.timerTarget = null;
                this.fetchMonitorData();
            }
        },

        // RESET WAKTU/BLOKIR — unblock (buka kunci)
        unblock(id, name) {
            this.unblockTarget          = id;
            this.unblockNama            = name;
            this.unblockAlasan          = 'Dibuka oleh pengawas';
            this.unblockResetViolations = true;
        },

        async submitUnblock() {
            this.unblockLoading = true;
            const res = await this._post(monitorUrl('unblock', this.unblockTarget), {
                reason:           this.unblockAlasan.trim() || 'Dibuka oleh pengawas',
                reset_violations: Boolean(this.unblockResetViolations),
            });
            this.unblockLoading = false;
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) {
                this.unblockTarget = null;
                this.fetchMonitorData();
            }
        },

        // PAKSA SELESAI
        async forceFinish(id, name) {
            if (!await window.cbtConfirm(
                `Paksa selesaikan ujian ${name}?`,
                { okText: 'Ya, Paksa Selesai', variant: 'danger' }
            )) return;
            const res = await this._post(monitorUrl('forceFinish', id), {
                reason: 'Diselesaikan paksa oleh pengawas',
            });
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) this.fetchMonitorData();
        },

        // ULANG UJIAN — open modal
        ulangUjian(id, name) {
            this.retakeTarget = id;
            this.retakeNama   = name;
            this.retakeAlasan = '';
        },

        async submitUlangUjian() {
            if (!this.retakeAlasan.trim()) {
                cbtToast('error', 'Alasan ulang ujian wajib diisi.');
                return;
            }
            this.retakeLoading = true;
            const res = await this._post(monitorUrl('retake', this.retakeTarget), {
                reason: this.retakeAlasan.trim(),
            });
            this.retakeLoading = false;
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) {
                this.retakeTarget = null;
                this.fetchMonitorData();
            }
        },

        // TAMBAH WAKTU — perpanjang durasi tanpa menghapus jawaban
        openAddTime(id, name) {
            this.addTimeTarget  = id;
            this.addTimeNama    = name;
            this.addTimeMinutes = 15;
            this.addTimeAlasan  = '';
        },

        async submitAddTime() {
            const m = parseInt(this.addTimeMinutes, 10);
            if (!m || m < 1 || m > 180) {
                cbtToast('error', 'Menit tambahan harus antara 1–180.');
                return;
            }
            if (!this.addTimeAlasan.trim()) {
                cbtToast('error', 'Alasan tambah waktu wajib diisi.');
                return;
            }
            this.addTimeLoading = true;
            const res = await this._post(monitorUrl('addTime', this.addTimeTarget), {
                minutes: m,
                reason:  this.addTimeAlasan.trim(),
            });
            this.addTimeLoading = false;
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) {
                this.addTimeTarget = null;
                this.fetchMonitorData();
            }
        },

        // ── Aksi Massal (Bulk) ─────────────────────────────────────────────────

        _selectedParticipants() {
            const selectedSet = new Set(this.bulkSelected.map(String));
            return this.participants.filter(p => selectedSet.has(String(p.attempt_id)));
        },

        async confirmBulkResetIzin() {
            const targets = this._selectedParticipants().filter(
                p => (p.status === 'in_progress' && p.started_at) || p.status === 'blocked'
            );
            if (targets.length === 0) {
                cbtToast('warning', 'Tidak ada peserta terpilih yang sedang ujian atau terkunci untuk Reset Izin.');
                return;
            }
            if (!await window.cbtConfirm(
                `Reset izin perangkat untuk ${targets.length} peserta terpilih?`,
                { okText: 'Ya, Reset Semua', variant: 'warning' }
            )) return;

            let ok = 0, fail = 0;
            for (const p of targets) {
                const res = await this._post(monitorUrl('resetLogin', p.attempt_id), { reason: 'Reset izin massal oleh pengawas' });
                res.ok ? ok++ : fail++;
            }
            cbtToast(fail === 0 ? 'success' : 'warning', `${ok} berhasil direset izinnya, ${fail} gagal.`);
            this.bulkSelected = [];
            this.fetchMonitorData();
        },

        async confirmBulkForceFinish() {
            const targets = this._selectedParticipants().filter(
                p => (p.status === 'in_progress' && p.started_at) || p.status === 'blocked'
            );
            if (targets.length === 0) {
                cbtToast('warning', 'Tidak ada peserta terpilih yang sedang ujian atau terkunci untuk Paksa Selesai.');
                return;
            }
            if (!await window.cbtConfirm(
                `Paksa selesaikan ujian ${targets.length} peserta terpilih?`,
                { okText: `Ya, Paksa Selesai (${targets.length})`, variant: 'danger' }
            )) return;

            let ok = 0, fail = 0;
            for (const p of targets) {
                const res = await this._post(monitorUrl('forceFinish', p.attempt_id), { reason: 'Paksa selesai massal oleh pengawas' });
                res.ok ? ok++ : fail++;
            }
            cbtToast(fail === 0 ? 'success' : 'warning', `${ok} berhasil diselesaikan, ${fail} gagal.`);
            this.bulkSelected = [];
            this.fetchMonitorData();
        },

        async confirmBulkRetake() {
            const targets = this._selectedParticipants().filter(
                p => p.status !== 'not_started' && p.status !== 'reset' && (p.status !== 'in_progress' || p.started_at)
            );
            if (targets.length === 0) {
                cbtToast('warning', 'Tidak ada peserta terpilih yang memenuhi syarat untuk Ulang Ujian.');
                return;
            }
            const reason = await window.cbtPrompt(`Alasan ulang ujian massal untuk ${targets.length} peserta? Semua jawaban & waktu mereka akan dihapus.`, {
                title: 'Ulang Ujian Massal',
                defaultValue: 'Reset massal oleh panitia',
                okText: `Ulang ${targets.length} Peserta`,
            });
            if (reason === null) return;

            let ok = 0, fail = 0;
            for (const p of targets) {
                const res = await this._post(monitorUrl('retake', p.attempt_id), { reason: reason.trim() || 'Reset massal' });
                res.ok ? ok++ : fail++;
            }
            cbtToast(fail === 0 ? 'success' : 'warning', `${ok} berhasil diulang, ${fail} gagal.`);
            this.bulkSelected = [];
            this.fetchMonitorData();
        },

        // ── Live Stats ─────────────────────────────────────────────────────────
        async fetchLiveStats() {
            const qs = new URLSearchParams({ tanggal: this.liveTanggal });
            const headers = { 'Accept': 'application/json' };
            if (this.liveEtag) headers['If-None-Match'] = this.liveEtag;
            try {
                const r = await fetch(`${MONITOR_EP.liveStats}?${qs}`, { headers });
                const etag = r.headers.get('ETag');
                if (etag) this.liveEtag = etag;
                if (r.status === 304) return;
                if (r.ok) {
                    const d = await r.json();
                    this.liveJadwal = d.jadwal || [];
                }
            } catch(e) { console.error(e); }
        },

        // ── Format Helpers ─────────────────────────────────────────────────────
        fmtJam(iso) {
            if (!iso) return '-';
            const d = new Date(iso);
            return Number.isNaN(d.getTime())
                ? String(iso).slice(11, 16)
                : d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },

        fmtSisa(detik) {
            if (!detik || detik <= 0) return '0m';
            const j = Math.floor(detik / 3600);
            const m = Math.floor((detik % 3600) / 60);
            const s = detik % 60;
            if (j > 0) return `${j}j ${m}m`;
            if (m > 0) return `${m}m ${s}s`;
            return `${s}s`;
        },

        formatSisaWaktu(detik) {
            if (!detik || detik <= 0) return '—';
            const j = Math.floor(detik / 3600);
            const m = Math.floor((detik % 3600) / 60);
            return j > 0 ? `${j} jam ${m} mnt` : `${m} mnt`;
        },
    };
}
</script>
@endpush
@endsection
