@extends('layouts.cbt_admin')
@section('title', 'Integrasi Web Service Dapodik')
@section('page-title', 'Integrasi Web Service Dapodik')
@section('page-icon', 'ri-download-cloud-2-fill')
@section('page-subtitle', 'Koneksi real-time dan sinkronisasi data master dari aplikasi Dapodik lokal sekolah')

@section('content')
<div x-data="dapodikManager({
    configured: {{ ($setting->server_url && $setting->npsn) ? 'true' : 'false' }},
    initialTab: @js($errors->any() ? 'settings' : 'sync'),
    serverUrl: @js($setting->server_url ?? ''),
    npsn: @js($setting->npsn ?? ''),
    checkUrl: @js(route('cbt.admin.dapodik.test_connection')),
    syncUrl: @js(route('cbt.admin.dapodik.sync')),
    csrfToken: @js(csrf_token()),
})" x-init="initAutoCheck()">

    {{-- ── Stat Cards ───────────────────────────────────────────────────────────── --}}
    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @php
            $syncMetrics = [
                [
                    'label' => 'Guru / GTK',
                    'dapo' => $stats['guru_dapo'],
                    'total' => $stats['total_guru'],
                    'icon' => 'ri-id-card-line',
                    'iconBg' => 'bg-primary-500/10',
                    'iconTone' => 'text-primary-600 dark:text-primary-400',
                    'bar' => 'bg-primary-500',
                    'pctTone' => 'text-primary-600 dark:text-primary-400',
                ],
                [
                    'label' => 'Peserta Didik',
                    'dapo' => $stats['siswa_dapo'],
                    'total' => $stats['total_siswa'],
                    'icon' => 'ri-team-line',
                    'iconBg' => 'bg-emerald-500/10',
                    'iconTone' => 'text-emerald-600 dark:text-emerald-400',
                    'bar' => 'bg-emerald-500',
                    'pctTone' => 'text-emerald-600 dark:text-emerald-400',
                ],
                [
                    'label' => 'Rombel / Kelas',
                    'dapo' => $stats['kelas_dapo'],
                    'total' => $stats['total_kelas'],
                    'icon' => 'ri-building-line',
                    'iconBg' => 'bg-cyan-500/10',
                    'iconTone' => 'text-cyan-600 dark:text-cyan-400',
                    'bar' => 'bg-cyan-500',
                    'pctTone' => 'text-cyan-600 dark:text-cyan-400',
                ],
                [
                    'label' => 'Mata Pelajaran',
                    'dapo' => $stats['mapel_dapo'],
                    'total' => $stats['total_mapel'],
                    'icon' => 'ri-book-open-line',
                    'iconBg' => 'bg-amber-500/10',
                    'iconTone' => 'text-amber-600 dark:text-amber-400',
                    'bar' => 'bg-amber-500',
                    'pctTone' => 'text-amber-600 dark:text-amber-400',
                ],
            ];
        @endphp

        @foreach ($syncMetrics as $m)
            @php
                $pct = $m['total'] > 0 ? min(100, ($m['dapo'] / $m['total']) * 100) : 0;
                $pctLabel = rtrim(rtrim(number_format($pct, 1, '.', ''), '0'), '.');
            @endphp
            <div class="rounded-card border border-line bg-surface p-4 shadow-card transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center gap-3.5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-xl {{ $m['iconBg'] }} {{ $m['iconTone'] }}">
                        <i class="ri {{ $m['icon'] }}" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="text-[0.68rem] font-bold uppercase tracking-wider text-ink-muted">{{ $m['label'] }}</div>
                        <div class="font-heading text-2xl font-extrabold leading-tight tracking-tight text-ink-strong">
                            {{ number_format($m['dapo']) }} <span class="text-sm font-medium text-ink-muted">/ {{ number_format($m['total']) }}</span>
                        </div>
                    </div>
                </div>
                <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-surface-muted"
                     role="progressbar" aria-label="Persentase data {{ $m['label'] }} yang terhubung"
                     aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($pct) }}">
                    <div class="h-full rounded-full transition-all duration-500 {{ $m['bar'] }}" style="width: {{ $pct }}%"></div>
                </div>
                <div class="mt-1.5 flex items-center gap-1 text-xs font-semibold {{ $m['pctTone'] }}">
                    <i class="ri ri-checkbox-circle-fill" aria-hidden="true"></i>
                    <span>{{ $pctLabel }}% Terhubung</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ── Tab Card: Live Sync / Pengaturan / Riwayat ─────────────────────────── --}}
    @php
        $tabBase = 'inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary';
        $tabOn = 'border-primary/30 bg-primary/10 text-primary';
        $tabOff = 'border-transparent text-ink-muted hover:bg-surface-muted hover:text-ink-strong';
    @endphp
    <div class="overflow-hidden rounded-card border border-line bg-surface shadow-card">

        {{-- Tab Bar --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-line px-3 py-2.5 sm:px-4" role="tablist" aria-label="Integrasi Dapodik">
            <button type="button" role="tab" id="dapodik-tab-sync" aria-controls="dapodik-panel-sync"
                    :aria-selected="activeTab === 'sync' ? 'true' : 'false'"
                    :class="activeTab === 'sync' ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                    class="{{ $tabBase }}" @click="activeTab = 'sync'">
                <i class="ri ri-refresh-line" aria-hidden="true"></i> Live Direct Sync (API)
            </button>
            <button type="button" role="tab" id="dapodik-tab-settings" aria-controls="dapodik-panel-settings"
                    :aria-selected="activeTab === 'settings' ? 'true' : 'false'"
                    :class="activeTab === 'settings' ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                    class="{{ $tabBase }}" @click="activeTab = 'settings'">
                <i class="ri ri-settings-3-line" aria-hidden="true"></i> Pengaturan Web Service
            </button>
            <button type="button" role="tab" id="dapodik-tab-logs" aria-controls="dapodik-panel-logs"
                    :aria-selected="activeTab === 'logs' ? 'true' : 'false'"
                    :class="activeTab === 'logs' ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                    class="{{ $tabBase }}" @click="activeTab = 'logs'">
                <i class="ri ri-history-line" aria-hidden="true"></i> Riwayat &amp; Log
                <span class="rounded-full bg-surface-muted px-1.5 py-0.5 text-[0.65rem] font-bold leading-none text-ink-muted">{{ $logs->count() }}</span>
            </button>

            {{-- Status koneksi ringkas (detailnya di tab Pengaturan) --}}
            <div class="ml-auto flex items-center gap-2" aria-live="polite">
                <span x-show="connStatus === 'checking'" x-cloak class="inline-flex items-center gap-1.5 rounded-full bg-info-500/10 px-2.5 py-1 text-[0.7rem] font-bold text-info-600 dark:text-info-400">
                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-info-500"></span> Menghubungi...
                </span>
                <span x-show="connStatus === 'connected'" x-cloak class="inline-flex items-center gap-1.5 rounded-full bg-success-500/10 px-2.5 py-1 text-[0.7rem] font-bold text-success-600 dark:text-success-400">
                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-success-500"></span> ONLINE
                </span>
                <button type="button" x-show="connStatus === 'disconnected'" x-cloak @click="activeTab = 'settings'"
                        class="inline-flex items-center gap-1.5 rounded-full bg-danger-500/10 px-2.5 py-1 text-[0.7rem] font-bold text-danger-600 dark:text-danger-400 transition hover:bg-danger-500/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger-500">
                    <span class="h-1.5 w-1.5 rounded-full bg-danger-500"></span> OFFLINE
                </button>
                <button type="button" x-show="connStatus === 'unconfigured'" x-cloak @click="activeTab = 'settings'"
                        class="inline-flex items-center gap-1.5 rounded-full bg-warning-500/10 px-2.5 py-1 text-[0.7rem] font-bold text-warning-600 dark:text-warning-400 transition hover:bg-warning-500/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-warning-500">
                    <span class="h-1.5 w-1.5 rounded-full bg-warning-500"></span> Belum Diatur
                </button>
                <button type="button" @click="testConnection(true)" :disabled="connStatus === 'checking' || connStatus === 'unconfigured'"
                        title="Periksa ulang koneksi"
                        class="inline-flex cursor-pointer items-center justify-center rounded-lg border border-line bg-surface p-1.5 text-xs text-ink-muted shadow-xs transition hover:bg-surface-muted hover:text-ink-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:pointer-events-none disabled:opacity-40">
                    <i class="ri ri-refresh-line" :class="connStatus === 'checking' ? 'animate-spin' : ''" aria-hidden="true"></i>
                    <span class="sr-only">Periksa ulang koneksi</span>
                </button>
            </div>
        </div>

        {{-- ── Panel: Live Direct Sync ──────────────────────────────────────────── --}}
        <div x-show="activeTab === 'sync'" x-cloak role="tabpanel" id="dapodik-panel-sync" aria-labelledby="dapodik-tab-sync" class="p-4 sm:p-5">
            <div class="flex items-center gap-2">
                <i class="ri ri-refresh-line text-base text-primary-500" aria-hidden="true"></i>
                <h5 class="text-sm font-bold text-ink-strong">Sinkronisasi Langsung via Web Service API</h5>
            </div>
            <p class="mt-1 text-xs text-ink-muted">Pilih entitas data yang ingin ditarik real-time dari Web Service Dapodik lokal ke database sekolah.</p>

            @php
                $syncEntities = [
                    [
                        'entity' => 'gtk', 'syncKey' => 'gtk', 'title' => 'Guru / GTK',
                        'desc' => 'NUPTK, NIP, NIK, biodata & kepegawaian.',
                        'icon' => 'ri-id-card-line', 'badge' => number_format($stats['guru_dapo']).' / '.number_format($stats['total_guru']),
                        'btnLabel' => 'Sync Guru / GTK',
                        'btnClass' => 'bg-primary-600 hover:bg-primary-700 focus-visible:ring-primary-500',
                        'iconClass' => 'bg-primary-500/10 text-primary-600 dark:text-primary-400',
                        'enabled' => true,
                    ],
                    [
                        'entity' => 'pesertaDidik', 'syncKey' => 'pesertaDidik', 'title' => 'Peserta Didik',
                        'desc' => 'NISN, NIS, NIK, ortu & alamat.',
                        'icon' => 'ri-team-line', 'badge' => number_format($stats['siswa_dapo']).' / '.number_format($stats['total_siswa']),
                        'btnLabel' => 'Sync Peserta Didik',
                        'btnClass' => 'bg-emerald-600 hover:bg-emerald-700 focus-visible:ring-emerald-500',
                        'iconClass' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                        'enabled' => true,
                    ],
                    [
                        'entity' => 'rombonganBelajar', 'syncKey' => 'rombonganBelajar', 'title' => 'Rombel / Kelas',
                        'desc' => 'Nama kelas, tingkat & wali kelas.',
                        'icon' => 'ri-building-line', 'badge' => number_format($stats['kelas_dapo']).' / '.number_format($stats['total_kelas']),
                        'btnLabel' => 'Sync Rombel / Kelas',
                        'btnClass' => 'bg-cyan-600 hover:bg-cyan-700 focus-visible:ring-cyan-500',
                        'iconClass' => 'bg-cyan-500/10 text-cyan-600 dark:text-cyan-400',
                        'enabled' => true,
                    ],
                    [
                        'entity' => 'mapel', 'syncKey' => 'mapel', 'title' => 'Mata Pelajaran',
                        'desc' => 'Direktori mapel & kelompok mapel.',
                        'icon' => 'ri-book-open-line', 'badge' => number_format($stats['mapel_dapo']).' / '.number_format($stats['total_mapel']),
                        'btnLabel' => 'Sync Mata Pelajaran',
                        'btnClass' => 'bg-amber-600 hover:bg-amber-700 focus-visible:ring-amber-500',
                        'iconClass' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                        'enabled' => true,
                    ],
                    [
                        // Pembelajaran tidak punya endpoint sendiri: penugasan guru-mapel
                        // dibaca dari larik pembelajaran pada respons rombel (sync mapel).
                        'entity' => 'mapel', 'syncKey' => 'pembelajaran', 'title' => 'Pembelajaran',
                        'desc' => 'Penugasan mapel & jadwal mengajar dari data rombel.',
                        'icon' => 'ri-calendar-schedule-line', 'badge' => 'Jadwal',
                        'btnLabel' => 'Sync Pembelajaran',
                        'btnClass' => 'bg-slate-700 hover:bg-slate-800 focus-visible:ring-slate-500',
                        'iconClass' => 'bg-slate-500/10 text-slate-600 dark:text-slate-300',
                        'enabled' => true,
                    ],
                    [
                        // Web Service Dapodik yang dipakai saat ini belum menarik data ruang.
                        'entity' => null, 'syncKey' => 'ruang', 'title' => 'Ruang / Sarpras',
                        'desc' => 'Gedung, ruang kelas & lab.',
                        'icon' => 'ri-door-open-line', 'badge' => 'Sarpras',
                        'btnLabel' => 'Sync Ruang / Sarpras',
                        'btnClass' => 'bg-rose-600',
                        'iconClass' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
                        'enabled' => false,
                    ],
                ];
            @endphp

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($syncEntities as $item)
                    <div class="flex flex-col rounded-xl border border-line bg-surface p-4 shadow-xs transition hover:-translate-y-0.5 hover:shadow-card">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-base {{ $item['iconClass'] }}">
                                <i class="ri {{ $item['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <h6 class="text-sm font-bold leading-tight text-ink-strong">{{ $item['title'] }}</h6>
                                <p class="mt-0.5 text-xs leading-relaxed text-ink-muted">{{ $item['desc'] }}</p>
                            </div>
                            <span class="shrink-0 rounded-full border border-line bg-surface-muted px-2 py-0.5 text-[0.7rem] font-semibold text-ink-muted">{{ $item['badge'] }}</span>
                        </div>

                        <div class="mt-auto pt-4">
                            @if ($item['enabled'])
                                <form method="POST" action="{{ route('cbt.admin.dapodik.sync') }}"
                                      @submit.prevent="startSync('{{ $item['entity'] }}', '{{ $item['btnLabel'] }}', '{{ $item['syncKey'] }}')">
                                    @csrf
                                    <input type="hidden" name="entity" value="{{ $item['entity'] }}">
                                    <button type="submit"
                                            :disabled="isSyncing"
                                            class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-xs font-bold text-white shadow-xs transition hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-60 {{ $item['btnClass'] }}">
                                        <template x-if="isSyncing && activeSyncEntity === '{{ $item['syncKey'] }}'">
                                            <span class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white border-t-transparent" aria-hidden="true"></span>
                                        </template>
                                        <template x-if="!(isSyncing && activeSyncEntity === '{{ $item['syncKey'] }}')">
                                            <i class="ri ri-refresh-line" aria-hidden="true"></i>
                                        </template>
                                        <span x-text="(isSyncing && activeSyncEntity === '{{ $item['syncKey'] }}') ? 'Menyinkronkan...' : '{{ $item['btnLabel'] }}'"></span>
                                        <span x-show="isSyncing && activeSyncEntity === '{{ $item['syncKey'] }}'" x-cloak class="font-mono text-[0.65rem] font-semibold opacity-80" x-text="'(' + syncElapsedTime + ')'"></span>
                                    </button>
                                </form>
                            @else
                                <button type="button" disabled title="Sinkronisasi ruang belum tersedia pada Web Service saat ini"
                                        class="inline-flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-xs font-bold text-white opacity-50 shadow-xs {{ $item['btnClass'] }}">
                                    <i class="ri ri-lock-line" aria-hidden="true"></i>
                                    <span>{{ $item['btnLabel'] }}</span>
                                </button>
                                <p class="mt-2 text-center text-[0.65rem] text-ink-muted">Belum tersedia — data ruang belum termasuk dalam sinkronisasi saat ini.</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Sync All Banner --}}
            <div class="mt-4 rounded-2xl bg-slate-900 px-4 py-6 text-center shadow-card dark:bg-slate-950 dark:ring-1 dark:ring-line">
                <h5 class="flex items-center justify-center gap-2 text-sm font-bold text-white">
                    <i class="ri ri-rocket-fill text-amber-400" aria-hidden="true"></i>
                    Sinkronisasi Seluruh Data Sekaligus
                </h5>
                <p class="mx-auto mt-1.5 max-w-2xl text-xs leading-relaxed text-slate-300">
                    Tarik dan perbarui berurutan: Sekolah, GTK, Siswa, Rombel, Mapel &amp; Pembelajaran dalam 1 proses otomatis.
                </p>
                <form method="POST" action="{{ route('cbt.admin.dapodik.sync') }}"
                      class="mt-4 inline-block"
                      @submit.prevent="startSync('all', 'Tarik Semua Data (Full Sync)', 'all')">
                    @csrf
                    <input type="hidden" name="entity" value="all">
                    <button type="submit"
                            :disabled="isSyncing"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-amber-400 px-5 py-2.5 text-xs font-extrabold text-slate-900 shadow-xs transition hover:bg-amber-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 disabled:pointer-events-none disabled:opacity-60">
                        <template x-if="isSyncing && activeSyncEntity === 'all'">
                            <span class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-slate-900 border-t-transparent" aria-hidden="true"></span>
                        </template>
                        <template x-if="!(isSyncing && activeSyncEntity === 'all')">
                            <i class="ri ri-rocket-fill" aria-hidden="true"></i>
                        </template>
                        <span x-text="(isSyncing && activeSyncEntity === 'all') ? 'Menyinkronkan Semua Data...' : 'Jalankan Sinkronisasi Lengkap (Sync All)'"></span>
                        <span x-show="isSyncing && activeSyncEntity === 'all'" x-cloak class="font-mono text-[0.65rem] font-semibold" x-text="'(' + syncElapsedTime + ')'"></span>
                    </button>
                </form>
            </div>
        </div>

        {{-- ── Panel: Pengaturan Web Service ────────────────────────────────────── --}}
        <div x-show="activeTab === 'settings'" x-cloak role="tabpanel" id="dapodik-panel-settings" aria-labelledby="dapodik-tab-settings" class="p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="flex items-center gap-2">
                        <i class="ri ri-settings-3-line text-base text-primary-500" aria-hidden="true"></i>
                        <h5 class="text-sm font-bold text-ink-strong">Konfigurasi Server Web Service Dapodik</h5>
                    </div>
                    <p class="mt-1 text-xs text-ink-muted">Alamat server, NPSN, semester, dan token untuk terhubung ke aplikasi Dapodik lokal.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $setting->is_active ? 'border-success-500/30 bg-success-500/10 text-success-600 dark:text-success-400' : 'border-line bg-surface-muted text-ink-muted' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $setting->is_active ? 'bg-success-500' : 'bg-ink-muted' }}"></span>
                    {{ $setting->is_active ? 'Integrasi Aktif' : 'Integrasi Nonaktif' }}
                </span>
            </div>

            {{-- Status koneksi detail --}}
            <div class="mt-4 space-y-3" aria-live="polite">
                {{-- State: Checking --}}
                <div x-show="connStatus === 'checking'" x-cloak class="flex flex-wrap items-center gap-3 rounded-xl border border-info-500/30 bg-info-500/10 p-3.5 text-ink">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-info-500/15 text-info-500">
                        <span class="h-4 w-4 animate-spin rounded-full border-2 border-info-500 border-t-transparent"></span>
                    </span>
                    <div>
                        <h6 class="text-sm font-bold text-ink-strong">Memeriksa Koneksi ke Server Dapodik...</h6>
                        <p class="mt-0.5 text-xs text-ink-muted">Menghubungi endpoint Web Service pada <code class="rounded border border-line bg-surface px-1.5 py-0.5 font-mono text-xs" x-text="serverUrl || '{{ $setting->server_url ?: 'http://localhost:5774' }}'"></code></p>
                    </div>
                </div>

                {{-- State: Connected (Online) --}}
                <div x-show="connStatus === 'connected'" x-cloak class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-success-500/30 bg-success-500/10 p-3.5 text-ink">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-success-500/15 text-lg text-success-500">
                            <i class="ri ri-cloud-fill" aria-hidden="true"></i>
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h6 class="text-sm font-bold text-ink-strong">Server Dapodik Terhubung &amp; Siap Sinkronisasi</h6>
                                <span class="inline-flex items-center gap-1 rounded-full bg-success-500 px-2 py-0.5 text-[0.65rem] font-bold text-white">
                                    <span class="h-1 w-1 animate-pulse rounded-full bg-white"></span> ONLINE
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs leading-relaxed text-ink-muted" x-text="connMessage || 'Koneksi ke server Web Service Dapodik berhasil (HTTP 200 OK).'"></p>
                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[0.7rem] text-ink-muted">
                                <span><i class="ri ri-server-line mr-1" aria-hidden="true"></i>URL: <code class="font-mono" x-text="serverUrl"></code></span>
                                <span><i class="ri ri-time-line mr-1" aria-hidden="true"></i>Dicek: <span class="font-medium" x-text="lastCheckedTime"></span></span>
                                <template x-if="schoolName">
                                    <span><i class="ri ri-building-line mr-1" aria-hidden="true"></i>Sekolah: <strong class="text-ink-strong" x-text="schoolName"></strong></span>
                                </template>
                            </div>
                        </div>
                    </div>
                    <button type="button" @click="testConnection(true)"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink shadow-xs transition hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-success-500">
                        <i class="ri ri-refresh-line" aria-hidden="true"></i> Periksa Ulang
                    </button>
                </div>

                {{-- State: Disconnected (Offline / Error) --}}
                <div x-show="connStatus === 'disconnected'" x-cloak class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-danger-500/30 bg-danger-500/10 p-3.5 text-ink">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-danger-500/15 text-lg text-danger-500">
                            <i class="ri ri-error-warning-fill" aria-hidden="true"></i>
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h6 class="text-sm font-bold text-ink-strong">Tidak Dapat Terhubung ke Server Dapodik</h6>
                                <span class="inline-flex items-center gap-1 rounded-full bg-danger-500 px-2 py-0.5 text-[0.65rem] font-bold text-white">
                                    <span class="h-1 w-1 rounded-full bg-white"></span> OFFLINE
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs leading-relaxed text-danger-600 dark:text-danger-400" x-text="connMessage || 'Gagal menyambung ke server Web Service.'"></p>
                            <p class="mt-0.5 text-[0.7rem] text-ink-muted">
                                Tips: Pastikan aplikasi Dapodik di komputer/server aktif, port <code>5774</code> dapat diakses, dan Web Service sudah dibuatkan Key Token.
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="testConnection(true)"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink shadow-xs transition hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-danger-500">
                        <i class="ri ri-refresh-line" aria-hidden="true"></i> Coba Hubungkan Lagi
                    </button>
                </div>

                {{-- State: Unconfigured --}}
                <div x-show="connStatus === 'unconfigured'" x-cloak class="flex items-start gap-3 rounded-xl border border-warning-500/30 bg-warning-500/10 p-3.5 text-ink">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-warning-500/15 text-lg text-warning-500">
                        <i class="ri ri-information-fill" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h6 class="text-sm font-bold text-ink-strong">Integrasi Dapodik Belum Dikonfigurasi</h6>
                        <p class="mt-0.5 text-xs leading-relaxed text-ink-muted">
                            Masukkan URL Server Web Service, NPSN, dan Token Web Service pada formulir di bawah ini untuk menghubungkan CBT dengan database Dapodik sekolah.
                        </p>
                    </div>
                </div>
            </div>

            @if($setting->last_sync_at)
                <div class="mt-3 flex items-center gap-2 rounded-lg border border-line bg-surface-muted px-3 py-2.5 text-xs text-ink-muted">
                    <i class="ri ri-history-line text-primary-500" aria-hidden="true"></i>
                    <span>Sinkronisasi terakhir: <strong class="text-ink-strong">{{ $setting->last_sync_at->format('d/m/Y H:i:s') }}</strong> ({{ $setting->last_sync_at->diffForHumans() }})</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-3 rounded-lg border border-danger-500/30 bg-danger-500/10 p-3 text-xs text-ink" role="alert">
                    <p class="mb-1 font-bold text-danger-600 dark:text-danger-400">Konfigurasi belum tersimpan. Periksa kembali:</p>
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('cbt.admin.dapodik.save_settings') }}" class="mt-4" id="formConfig">
                @csrf
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12">
                        <label for="server_url" class="mb-1.5 block text-xs font-semibold text-ink-strong">
                            URL Server Web Service Dapodik <span class="text-danger-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 font-mono text-xs text-ink-muted">
                                <i class="ri ri-link text-base" aria-hidden="true"></i>
                            </span>
                            <input type="url" id="server_url" name="server_url"
                                   value="{{ old('server_url', $setting->server_url) }}"
                                   @input="serverUrl = $event.target.value"
                                   required
                                   @error('server_url') aria-invalid="true" @enderror
                                   class="w-full rounded-lg border {{ $errors->has('server_url') ? 'border-danger-500' : 'border-line-strong' }} bg-surface py-2 pl-9 pr-3 font-mono text-xs text-ink shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20"
                                   placeholder="http://localhost:5774 atau http://192.168.1.100:5774">
                        </div>
                        <p class="mt-1 text-[0.7rem] text-ink-muted">Gunakan alamat IP lokal komputer Dapodik beserta port <code>5774</code>.</p>
                        @error('server_url') <p class="mt-1 text-xs font-medium text-danger-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="col-span-12 md:col-span-6">
                        <label for="npsn" class="mb-1.5 block text-xs font-semibold text-ink-strong">
                            NPSN Sekolah <span class="text-danger-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-muted">
                                <i class="ri ri-building-line" aria-hidden="true"></i>
                            </span>
                            <input type="text" id="npsn" name="npsn"
                                   value="{{ old('npsn', $setting->npsn) }}"
                                   @input="npsn = $event.target.value"
                                   required
                                   @error('npsn') aria-invalid="true" @enderror
                                   class="w-full rounded-lg border {{ $errors->has('npsn') ? 'border-danger-500' : 'border-line-strong' }} bg-surface py-2 pl-9 pr-3 font-mono text-xs text-ink shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20"
                                   placeholder="Contoh: 12345678">
                        </div>
                        @error('npsn') <p class="mt-1 text-xs font-medium text-danger-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="col-span-12 md:col-span-6">
                        <label for="semester_id" class="mb-1.5 block text-xs font-semibold text-ink-strong">
                            Semester ID Dapodik <span class="text-danger-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-muted">
                                <i class="ri ri-calendar-2-line" aria-hidden="true"></i>
                            </span>
                            <input type="text" id="semester_id" name="semester_id"
                                   value="{{ old('semester_id', $setting->semester_id ?? '20261') }}"
                                   required
                                   @error('semester_id') aria-invalid="true" @enderror
                                   class="w-full rounded-lg border {{ $errors->has('semester_id') ? 'border-danger-500' : 'border-line-strong' }} bg-surface py-2 pl-9 pr-3 font-mono text-xs text-ink shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20"
                                   placeholder="Contoh: 20261 (Ganjil) / 20262 (Genap)">
                        </div>
                        @error('semester_id') <p class="mt-1 text-xs font-medium text-danger-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="col-span-12">
                        <label for="secret_token" class="mb-1.5 block text-xs font-semibold text-ink-strong">
                            Token Web Service (Secret Key)
                        </label>
                        <div class="relative" x-data="{ showToken: false }">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-muted">
                                <i class="ri ri-key-fill" aria-hidden="true"></i>
                            </span>
                            <input :type="showToken ? 'text' : 'password'" id="secret_token" name="secret_token" value="" autocomplete="new-password"
                                   placeholder="{{ $setting->secret_token ? '•••••••••••••••••••••••••••••••• (Token tersimpan)' : 'Masukkan token dari menu Web Service aplikasi Dapodik' }}"
                                   class="w-full rounded-lg border border-line-strong bg-surface py-2 pl-9 pr-10 font-mono text-xs text-ink shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                            <button type="button" @click="showToken = !showToken"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted transition hover:text-ink-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                    title="Tampilkan / Sembunyikan Token">
                                <i class="ri" :class="showToken ? 'ri-eye-close-fill' : 'ri-eye-fill'" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p class="mt-1 text-[0.7rem] text-ink-muted">Token tersimpan dienkripsi. Kosongkan kolom jika Anda tidak ingin mengubah token yang sudah aktif.</p>
                    </div>

                    <div class="col-span-12">
                        <div class="flex flex-wrap gap-x-5 gap-y-2 border-t border-line pt-3">
                            <label for="dapodik_active" class="flex cursor-pointer items-center gap-2 text-xs font-medium text-ink">
                                <input type="checkbox" name="is_active" value="1" {{ $setting->is_active ? 'checked':'' }} id="dapodik_active"
                                       class="h-4 w-4 rounded border-line-strong accent-primary-600 focus:ring-primary-500">
                                <span>Aktifkan Integrasi Dapodik</span>
                            </label>
                            <label for="dapodik_autosync" class="flex cursor-pointer items-center gap-2 text-xs font-medium text-ink">
                                <input type="checkbox" name="auto_sync" value="1" {{ $setting->auto_sync ? 'checked':'' }} id="dapodik_autosync"
                                       class="h-4 w-4 rounded border-line-strong accent-primary-600 focus:ring-primary-500">
                                <span>Sinkronisasi Otomatis Terjadwal (Background Sync)</span>
                            </label>
                        </div>
                    </div>

                    <div class="col-span-12 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                        <button type="button" @click="testConnection(true)" :disabled="connStatus === 'checking'"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink shadow-xs transition hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:pointer-events-none disabled:opacity-50">
                            <i class="ri ri-signal-tower-line" aria-hidden="true"></i>
                            <span x-text="connStatus === 'checking' ? 'Menguji...' : 'Uji Koneksi Dapodik'"></span>
                        </button>
                        <x-admin::button variant="primary" size="sm" icon="ri ri-save-line" type="submit">
                            Simpan Konfigurasi
                        </x-admin::button>
                    </div>
                </div>
            </form>
        </div>

        {{-- ── Panel: Riwayat & Log ─────────────────────────────────────────────── --}}
        <div x-show="activeTab === 'logs'" x-cloak role="tabpanel" id="dapodik-panel-logs" aria-labelledby="dapodik-tab-logs">
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3.5 sm:px-5">
                <div>
                    <div class="flex items-center gap-2">
                        <i class="ri ri-history-line text-base text-primary-500" aria-hidden="true"></i>
                        <h5 class="text-sm font-bold text-ink-strong">Riwayat Sinkronisasi Terakhir</h5>
                    </div>
                    <p class="mt-0.5 text-xs text-ink-muted">20 aktivitas terbaru</p>
                </div>
                @if(auth()->user()?->hasRole('admin') && $logs->isNotEmpty())
                    <form method="POST" action="{{ route('cbt.admin.dapodik.logs.destroy') }}" class="inline"
                          @submit.prevent="confirmDeleteLogs($event)">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-danger-500/30 bg-danger-500/10 px-3 py-1.5 text-xs font-semibold text-danger-600 dark:text-danger-400 shadow-xs transition hover:bg-danger-500/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger-500">
                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i> Hapus Riwayat
                        </button>
                    </form>
                @endif
            </div>
            <div class="overflow-x-auto border-t border-line">
                <table class="w-full min-w-[850px] border-collapse text-xs">
                    <thead class="border-b border-line bg-surface-muted font-semibold uppercase tracking-wider text-ink-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-left">Waktu &amp; Tanggal</th>
                            <th scope="col" class="px-4 py-3 text-left">Modul Entitas</th>
                            <th scope="col" class="px-4 py-3 text-center">Status</th>
                            <th scope="col" class="px-4 py-3 text-center">Data Diproses</th>
                            <th scope="col" class="px-4 py-3 text-left">Catatan / Respon</th>
                            <th scope="col" class="px-4 py-3 text-right">Operator</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($logs as $log)
                            @php
                                $entityLabels = [
                                    'all' => 'Semua Data (Full Sync)',
                                    'gtk' => 'Guru (GTK)',
                                    'pesertaDidik' => 'Peserta Didik (Siswa)',
                                    'pesertadidik' => 'Peserta Didik (Siswa)',
                                    'rombonganBelajar' => 'Rombel & Kelas',
                                    'rombonganbelajar' => 'Rombel & Kelas',
                                    'mapel' => 'Mata Pelajaran',
                                    'matapelajaran' => 'Mata Pelajaran',
                                    'pembelajaran' => 'Pembelajaran',
                                ];
                                $entityName = $entityLabels[$log->entity] ?? $log->entity;
                                $isSuccess = strtolower($log->status) === 'success' || strtolower($log->status) === 'sukses';
                            @endphp
                            <tr class="transition hover:bg-surface-muted">
                                <td class="whitespace-nowrap px-4 py-3 text-ink">
                                    <div class="font-medium">{{ $log->created_at->format('d/m/Y H:i') }}</div>
                                    <div class="text-[0.68rem] text-ink-muted">{{ $log->created_at->diffForHumans() }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="font-semibold text-ink-strong">{{ $entityName }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[0.7rem] font-semibold {{ $isSuccess ? 'border-success-500/30 bg-success-500/10 text-success-600 dark:text-success-400' : 'border-danger-500/30 bg-danger-500/10 text-danger-600 dark:text-danger-400' }}">
                                        <i class="ri {{ $isSuccess ? 'ri-checkbox-circle-fill' : 'ri-close-circle-fill' }}" aria-hidden="true"></i>
                                        {{ $isSuccess ? 'Berhasil' : 'Gagal' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center font-mono text-ink">
                                    <span class="font-bold">{{ number_format($log->processed_count) }}</span>
                                    <span class="text-[0.7rem] text-ink-muted">(+{{ number_format($log->added_count) }} / ~{{ number_format($log->updated_count) }})</span>
                                </td>
                                <td class="max-w-xs truncate px-4 py-3 text-ink-muted" title="{{ $log->note }}">
                                    {{ $log->note ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-ink-muted">
                                    {{ $log->user?->name ?? 'Sistem (Auto)' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-ink-muted">
                                    <i class="ri ri-history-line mb-2 block text-2xl opacity-50" aria-hidden="true"></i>
                                    Belum ada riwayat aktivitas sinkronisasi Dapodik.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ── Full-Screen Loading Overlay during Sync ─────────────────────────────── --}}
    <div x-show="isSyncing" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 transition-opacity"
         role="dialog" aria-modal="true" aria-labelledby="sync-loading-title">
        <div class="relative w-full max-w-md rounded-2xl border border-line bg-surface p-6 shadow-2xl text-center">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-primary-500/10 text-primary-600 ring-8 ring-primary-500/5">
                <div class="h-8 w-8 animate-spin rounded-full border-3 border-primary-500 border-t-transparent"></div>
            </div>
            <h4 id="sync-loading-title" class="text-base font-bold text-ink-strong" x-text="'Sedang Menyinkronkan ' + activeSyncLabel"></h4>
            <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">
                Sistem sedang berkomunikasi dengan Web Service Dapodik, mengunduh data, dan memperbarui database CBT.
            </p>
            <div class="my-5 rounded-xl border border-line bg-surface-muted p-3">
                <div class="h-2 w-full overflow-hidden rounded-full bg-line-strong">
                    <div class="h-full w-full animate-pulse bg-gradient-to-r from-primary-600 via-primary-400 to-primary-600"></div>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-xs text-ink-muted">
                    <span class="flex items-center gap-1.5">
                        <i class="ri ri-history-line"></i> Waktu: <strong class="font-mono text-ink-strong" x-text="syncElapsedTime">0s</strong>
                    </span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-primary-600">
                        <span class="h-2 w-2 animate-ping rounded-full bg-primary-600"></span> Memproses data...
                    </span>
                </div>
            </div>
            <div class="rounded-xl border border-amber-500/20 bg-amber-500/5 p-3 text-left">
                <div class="flex items-start gap-2.5">
                    <i class="ri ri-error-warning-fill text-amber-500 text-sm mt-0.5 shrink-0"></i>
                    <p class="text-[0.72rem] text-ink-muted leading-relaxed">
                        Harap <strong>jangan menutup atau me-refresh tab peramban</strong> ini agar proses penyimpanan transaksi database tidak terputus.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Sync Result Modal ───────────────────────────────────────────────────── --}}
    <div x-show="syncResultModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
         role="dialog" aria-modal="true">
        <div class="relative w-full max-w-lg rounded-2xl border border-line bg-surface p-6 shadow-2xl">
            <div class="flex items-start gap-3.5">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-2xl"
                     :class="syncResultData.isPartial ? 'bg-amber-500/15 text-amber-500' : (syncResultData.status ? 'bg-success-500/15 text-success-500' : 'bg-danger-500/15 text-danger-500')">
                    <i class="ri" :class="syncResultData.isPartial ? 'ri-error-warning-fill' : (syncResultData.status ? 'ri-checkbox-circle-fill' : 'ri-close-circle-fill')"></i>
                </div>
                <div class="flex-1">
                    <div class="flex items-center justify-between">
                        <h4 class="text-base font-bold text-ink-strong" x-text="syncResultData.title"></h4>
                        <span class="rounded-full px-2.5 py-0.5 text-[0.7rem] font-bold"
                              :class="syncResultData.isPartial ? 'bg-amber-500/10 text-amber-600' : (syncResultData.status ? 'bg-success-500/10 text-success-600' : 'bg-danger-500/10 text-danger-600')"
                              x-text="syncResultData.isPartial ? 'SEBAGIAN' : (syncResultData.status ? 'SUKSES' : 'GAGAL')"></span>
                    </div>

                    <p class="mt-2 text-xs leading-relaxed text-ink" x-text="syncResultData.message"></p>

                    {{-- Metrics pill when any data was processed --}}
                    <template x-if="syncResultData.processed > 0">
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            <span class="inline-flex items-center gap-1 rounded-md border border-line bg-surface-muted px-2.5 py-1 text-ink-strong font-mono">
                                <strong>Diproses:</strong> <span x-text="syncResultData.processed"></span>
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-md border border-success-500/30 bg-success-500/10 px-2.5 py-1 text-success-600 font-mono">
                                <strong>Baru:</strong> +<span x-text="syncResultData.added"></span>
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-md border border-info-500/30 bg-info-500/10 px-2.5 py-1 text-info-600 font-mono">
                                <strong>Diperbarui:</strong> ~<span x-text="syncResultData.updated"></span>
                            </span>
                        </div>
                    </template>

                    {{-- Contextual Tips for Rombel 403 error --}}
                    <template x-if="syncResultData.hasRombelError">
                        <div class="mt-3.5 rounded-xl border border-primary-500/25 bg-primary-500/5 p-3.5 text-xs">
                            <div class="font-bold text-primary-600 flex items-center gap-1.5">
                                <i class="ri ri-lightbulb-fill"></i> Solusi Permasalahan Rombel &amp; Mapel:
                            </div>
                            <ul class="mt-2 list-disc pl-4 space-y-1.5 text-[0.75rem] leading-relaxed text-ink-muted">
                                <li>
                                    <strong>Periksa Semester ID Dapodik</strong>: Pastikan isian <code class="rounded bg-surface px-1 py-0.5 font-mono text-[0.7rem] border border-line">Semester ID</code> pada konfigurasi cocok dengan semester aktif rombel di Dapodik sekolah (contoh: <code>20241</code>, <code>20242</code>, atau <code>20251</code>).
                                </li>
                                <li>
                                    <strong>Cek Rombongan Belajar di Aplikasi Dapodik</strong>: Buka menu <em>Rombongan Belajar &gt; Reguler</em> di aplikasi Dapodik lokal dan pastikan rombel sudah dibuat serta memiliki anggota dan pembelajaran.
                                </li>
                            </ul>
                        </div>
                    </template>

                    <div class="mt-5 flex items-center justify-end gap-2.5">
                        <button type="button" @click="syncResultModal = false"
                                class="rounded-lg border border-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink transition hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                            Tutup
                        </button>
                        <button type="button" @click="window.location.reload()"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-primary-700 shadow-xs focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                            <i class="ri ri-refresh-line"></i> Muat Ulang Halaman
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function dapodikManager(config) {
    return {
        configured: config.configured,
        activeTab: config.initialTab || 'sync',
        serverUrl: config.serverUrl,
        npsn: config.npsn,
        checkUrl: config.checkUrl,
        syncUrl: config.syncUrl,
        csrfToken: config.csrfToken,

        connStatus: 'idle', // 'idle' | 'checking' | 'connected' | 'disconnected' | 'unconfigured'
        connMessage: '',
        schoolName: '',
        lastCheckedTime: '',

        // Sync state
        isSyncing: false,
        activeSyncEntity: null,
        activeSyncLabel: '',
        syncElapsedTime: '0s',
        syncStartTime: null,
        syncTimer: null,
        syncResultModal: false,
        syncResultData: {
            status: true,
            isPartial: false,
            title: '',
            message: '',
            processed: 0,
            added: 0,
            updated: 0,
            hasRombelError: false,
        },

        initAutoCheck() {
            if (!this.configured || !this.serverUrl || !this.npsn) {
                this.connStatus = 'unconfigured';
                return;
            }
            // Auto check connection silently on page load
            this.testConnection(false);
        },

        testConnection(manual = false) {
            this.connStatus = 'checking';
            const payload = {
                server_url: document.getElementById('server_url')?.value || this.serverUrl,
                npsn: document.getElementById('npsn')?.value || this.npsn,
                secret_token: document.getElementById('secret_token')?.value || '',
            };

            fetch(this.checkUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                body: JSON.stringify(payload),
            })
            .then(res => res.json())
            .then(data => {
                const now = new Date();
                this.lastCheckedTime = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });

                if (data.status) {
                    this.connStatus = 'connected';
                    this.connMessage = data.message || 'Koneksi ke server Web Service Dapodik berhasil (HTTP 200 OK).';
                    if (data.data && data.data.nama) {
                        this.schoolName = data.data.nama;
                    }
                    if (manual) {
                        cbtToast('success', 'Server Dapodik terhubung dan siap digunakan.');
                    }
                } else {
                    this.connStatus = 'disconnected';
                    this.connMessage = data.message || 'Gagal menyambung ke server Dapodik.';
                    if (manual) {
                        cbtToast('error', this.connMessage, 'Koneksi Gagal');
                    }
                }
            })
            .catch(err => {
                const now = new Date();
                this.lastCheckedTime = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                this.connStatus = 'disconnected';
                this.connMessage = 'Tidak dapat terhubung ke server Dapodik: ' + (err && err.message ? err.message : 'Koneksi terputus');
                if (manual) {
                    cbtToast('error', this.connMessage, 'Koneksi Gagal');
                }
            });
        },

        startSync(entity, label, syncKey = null) {
            if (this.isSyncing) return;
            cbtConfirm(`Anda akan menjalankan ${label} dari server Dapodik. Data lokal yang sudah ada akan diselaraskan dengan data Dapodik.`, {
                title: 'Mulai Sinkronisasi?',
                icon: 'question',
                okText: 'Ya, Jalankan Sinkron'
            }).then((ok) => {
                if (!ok) return;
                this.executeSync(entity, label, syncKey);
            });
        },

        executeSync(entity, label, syncKey = null) {
            this.isSyncing = true;
            this.activeSyncEntity = syncKey || entity;
            this.activeSyncLabel = label;
            this.syncStartTime = Date.now();
            this.syncElapsedTime = '0s';

            if (this.syncTimer) clearInterval(this.syncTimer);
            this.syncTimer = setInterval(() => {
                const s = Math.floor((Date.now() - this.syncStartTime) / 1000);
                this.syncElapsedTime = s + 's';
            }, 1000);

            fetch(this.syncUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                body: JSON.stringify({ entity: entity }),
            })
            .then(async (res) => {
                const data = await res.json().catch(() => null);
                if (!res.ok && !data) {
                    throw new Error('Server mengembalikan kode status HTTP ' + res.status);
                }
                return data || { status: false, message: 'Respon tidak valid dari server.' };
            })
            .then((data) => {
                clearInterval(this.syncTimer);
                this.isSyncing = false;
                this.activeSyncEntity = null;

                const msg = data.message || (data.status ? 'Sinkronisasi berhasil diselesaikan.' : 'Gagal menyinkronkan data.');
                const isPartial = typeof msg === 'string' && msg.includes('Sebagian gagal');
                const hasRombelErr = typeof msg === 'string' && (msg.includes('getRombonganBelajar') || msg.includes('Rombongan Belajar tidak ditemukan'));

                this.syncResultData = {
                    status: !!data.status,
                    isPartial: isPartial,
                    title: isPartial ? 'Sinkronisasi Selesai Sebagian' : (data.status ? 'Sinkronisasi Berhasil' : 'Sinkronisasi Gagal'),
                    message: msg,
                    processed: data.processed || 0,
                    added: data.added || 0,
                    updated: data.updated || 0,
                    hasRombelError: hasRombelErr,
                };
                this.syncResultModal = true;

                if (data.status) {
                    cbtToast('success', msg);
                } else if (isPartial) {
                    cbtToast('warning', msg, 'Selesai Sebagian');
                } else {
                    cbtToast('error', msg, 'Sinkronisasi Gagal');
                }
            })
            .catch((err) => {
                clearInterval(this.syncTimer);
                this.isSyncing = false;
                this.activeSyncEntity = null;
                const errMessage = (err && err.message) ? err.message : 'Koneksi terputus atau batas waktu habis.';

                this.syncResultData = {
                    status: false,
                    isPartial: false,
                    title: 'Gagal Menyambung ke Server',
                    message: errMessage,
                    processed: 0,
                    added: 0,
                    updated: 0,
                    hasRombelError: false,
                };
                this.syncResultModal = true;
                cbtToast('error', errMessage, 'Koneksi Gagal');
            });
        },

        confirmDeleteLogs(event) {
            const form = event.target;
            cbtConfirm('Seluruh riwayat log sinkronisasi akan dihapus permanen. Data master hasil sinkronisasi tidak terpengaruh.', {
                title: 'Hapus Riwayat Sinkronisasi?',
                icon: 'warning',
                okText: 'Ya, Hapus'
            }).then((ok) => {
                if (ok) form.submit();
            });
        },

        // Fallback untuk standard form submit jika diperlukan
        confirmSync(event, label) {
            this.startSync(event.target.querySelector('input[name="entity"]')?.value || 'all', label);
        }
    };
}
</script>
@endpush
