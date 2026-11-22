@extends('layouts.cbt_admin')
@section('title', 'Integrasi Web Service Dapodik')
@section('page-title', 'Integrasi Web Service Dapodik')
@section('page-icon', 'bi-cloud-arrow-down-fill')
@section('page-subtitle', 'Koneksi real-time dan sinkronisasi data master dari aplikasi Dapodik lokal sekolah')

@section('content')
<div x-data="dapodikManager({
    configured: {{ ($setting->server_url && $setting->npsn) ? 'true' : 'false' }},
    serverUrl: @js($setting->server_url ?? ''),
    npsn: @js($setting->npsn ?? ''),
    checkUrl: @js(route('cbt.admin.dapodik.test_connection')),
    csrfToken: @js(csrf_token()),
})" x-init="initAutoCheck()">

    {{-- ── Auto Connection Status Banner ────────────────────────────────────────── --}}
    <div class="mb-5">
        {{-- State: Checking --}}
        <div x-show="connStatus === 'checking'" x-cloak
             class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-2xl border border-blue-200 dark:border-blue-900/50 bg-blue-50/70 dark:bg-blue-950/30 text-blue-900 dark:text-blue-200 shadow-xs transition-all">
            <div class="flex items-center gap-3">
                <div class="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400">
                    <div class="h-4 w-4 animate-spin rounded-full border-2 border-blue-600 border-t-transparent dark:border-blue-400"></div>
                </div>
                <div>
                    <h5 class="text-sm font-bold text-default">Memeriksa Koneksi ke Server Dapodik...</h5>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Menghubungi endpoint Web Service pada <code class="px-1.5 py-0.5 rounded bg-surface border border-line text-xs font-mono" x-text="serverUrl || '{{ $setting->server_url ?: 'http://localhost:5774' }}'"></code></p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300">
                    <span class="h-2 w-2 rounded-full bg-blue-500 animate-pulse"></span>
                    Menghubungi...
                </span>
            </div>
        </div>

        {{-- State: Connected (Online) --}}
        <div x-show="connStatus === 'connected'" x-cloak
             class="flex flex-wrap items-center justify-between gap-4 p-4 rounded-2xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/80 dark:bg-emerald-950/30 text-emerald-950 dark:text-emerald-200 shadow-xs transition-all">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-xl">
                    <i class="bi bi-cloud-check-fill"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h5 class="text-sm font-bold text-default">Server Dapodik Terhubung &amp; Siap Sinkronisasi</h5>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[0.7rem] font-bold bg-emerald-500 text-white shadow-xs">
                            <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
                            ONLINE
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed" x-text="connMessage || 'Koneksi ke server Web Service Dapodik berhasil (HTTP 200 OK).'"></p>
                    <div class="flex items-center gap-3 mt-1.5 text-[0.7rem] text-slate-500 dark:text-slate-400 flex-wrap">
                        <span><i class="bi bi-hdd-network mr-1"></i>URL: <code class="font-mono" x-text="serverUrl"></code></span>
                        <span><i class="bi bi-clock mr-1"></i>Dicek: <span class="font-medium" x-text="lastCheckedTime"></span></span>
                        <template x-if="schoolName">
                            <span><i class="bi bi-building mr-1"></i>Sekolah: <strong class="text-default" x-text="schoolName"></strong></span>
                        </template>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="testConnection(true)"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-emerald-300 dark:border-emerald-800 bg-surface hover:bg-emerald-100 dark:hover:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 transition shadow-xs focus:outline-none focus:ring-1 focus:ring-emerald-500">
                    <i class="bi bi-arrow-repeat"></i> Periksa Ulang
                </button>
            </div>
        </div>

        {{-- State: Disconnected (Offline / Error) --}}
        <div x-show="connStatus === 'disconnected'" x-cloak
             class="flex flex-wrap items-center justify-between gap-4 p-4 rounded-2xl border border-rose-200 dark:border-rose-900/50 bg-rose-50/80 dark:bg-rose-950/30 text-rose-950 dark:text-rose-200 shadow-xs transition-all">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-500/15 text-rose-600 dark:text-rose-400 text-xl">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h5 class="text-sm font-bold text-default">Tidak Dapat Terhubung ke Server Dapodik</h5>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[0.7rem] font-bold bg-rose-600 text-white shadow-xs">
                            <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                            OFFLINE
                        </span>
                    </div>
                    <p class="text-xs text-rose-700 dark:text-rose-300 mt-1 leading-relaxed" x-text="connMessage || 'Gagal menyambung ke server Web Service.'"></p>
                    <p class="text-[0.7rem] text-slate-500 dark:text-slate-400 mt-1">
                        Tips: Pastikan aplikasi Dapodik di komputer/server aktif, port <code>5774</code> dapat diakses, dan Web Service sudah dibuatkan Key Token.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="testConnection(true)"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-rose-300 dark:border-rose-800 bg-surface hover:bg-rose-100 dark:hover:bg-rose-950/40 text-rose-700 dark:text-rose-300 transition shadow-xs focus:outline-none focus:ring-1 focus:ring-rose-500">
                    <i class="bi bi-arrow-repeat"></i> Coba Hubungkan Lagi
                </button>
            </div>
        </div>

        {{-- State: Unconfigured --}}
        <div x-show="connStatus === 'unconfigured'" x-cloak
             class="flex flex-wrap items-center justify-between gap-4 p-4 rounded-2xl border border-amber-200 dark:border-amber-900/50 bg-amber-50/80 dark:bg-amber-950/30 text-amber-950 dark:text-amber-200 shadow-xs transition-all">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-600 dark:text-amber-400 text-xl">
                    <i class="bi bi-info-circle-fill"></i>
                </div>
                <div>
                    <h5 class="text-sm font-bold text-default">Integrasi Dapodik Belum Dikonfigurasi</h5>
                    <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">
                        Masukkan URL Server Web Service, NPSN, dan Token Web Service pada formulir di bawah ini untuk menghubungkan CBT dengan database Dapodik sekolah.
                    </p>
                </div>
            </div>
            <div>
                <a href="#formConfig" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-amber-500 text-white hover:bg-amber-600 transition shadow-xs">
                    <i class="bi bi-gear-fill"></i> Lengkapi Konfigurasi
                </a>
            </div>
        </div>
    </div>

    {{-- ── Stat Cards ───────────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        @php
            $syncMetrics = [
                [
                    'label' => 'Guru (GTK)',
                    'dapo' => $stats['guru_dapo'],
                    'total' => $stats['total_guru'],
                    'icon' => 'bi-person-workspace',
                    'color' => 'blue',
                    'tone' => '#2563eb',
                    'soft' => 'rgba(37, 99, 235, 0.12)',
                ],
                [
                    'label' => 'Peserta Didik (Siswa)',
                    'dapo' => $stats['siswa_dapo'],
                    'total' => $stats['total_siswa'],
                    'icon' => 'bi-people-fill',
                    'color' => 'emerald',
                    'tone' => '#059669',
                    'soft' => 'rgba(5, 150, 105, 0.12)',
                ],
                [
                    'label' => 'Rombel & Kelas',
                    'dapo' => $stats['kelas_dapo'],
                    'total' => $stats['total_kelas'],
                    'icon' => 'bi-diagram-3-fill',
                    'color' => 'amber',
                    'tone' => '#d97706',
                    'soft' => 'rgba(217, 119, 6, 0.12)',
                ],
                [
                    'label' => 'Mata Pelajaran',
                    'dapo' => $stats['mapel_dapo'],
                    'total' => $stats['total_mapel'],
                    'icon' => 'bi-book-fill',
                    'color' => 'purple',
                    'tone' => '#7c3aed',
                    'soft' => 'rgba(124, 58, 237, 0.12)',
                ],
            ];
        @endphp

        @foreach ($syncMetrics as $m)
            @php
                $pct = $m['total'] > 0 ? min(100, round(($m['dapo'] / $m['total']) * 100)) : 0;
            @endphp
            <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs transition-all hover:shadow-md">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $m['label'] }}</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl text-base" style="background-color: {{ $m['soft'] }}; color: {{ $m['tone'] }};">
                        <i class="bi {{ $m['icon'] }}"></i>
                    </span>
                </div>
                <div class="flex items-baseline justify-between gap-2 mb-2">
                    <div class="text-xl font-extrabold text-default font-heading tracking-tight">
                        {{ $m['dapo'] }} <span class="text-xs font-normal text-slate-400">/ {{ $m['total'] }}</span>
                    </div>
                    <span class="text-[0.7rem] font-bold px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                        {{ $pct }}%
                    </span>
                </div>
                <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-1.5 overflow-hidden">
                    <div class="h-1.5 rounded-full transition-all duration-500" style="width: {{ $pct }}%; background-color: {{ $m['tone'] }};"></div>
                </div>
                <div class="flex justify-between items-center text-[0.65rem] text-slate-400 mt-2">
                    <span>Terhubung Dapodik</span>
                    <span>Total CBT</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ── Main Grid: Configuration Form & Sync Actions ─────────────────────────── --}}
    <div class="grid grid-cols-12 gap-5 mb-5" id="formConfig">
        {{-- Left: Configuration Form (8 cols) --}}
        <div class="col-span-12 lg:col-span-8">
            <x-admin::card title="Konfigurasi Server Web Service Dapodik" icon="bi bi-sliders" class="h-full">
                <x-slot:actions>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $setting->is_active ? 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 border border-line' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $setting->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            {{ $setting->is_active ? 'Integrasi Aktif' : 'Integrasi Nonaktif' }}
                        </span>
                    </div>
                </x-slot:actions>

                @if($setting->last_sync_at)
                    <div class="mb-4 flex items-center gap-2 p-2.5 rounded-xl border border-line bg-slate-50/60 dark:bg-slate-850/60 text-xs text-slate-500">
                        <i class="bi bi-clock-history text-primary"></i>
                        <span>Waktu sinkronisasi terakhir: <strong class="text-default">{{ $setting->last_sync_at->format('d/m/Y H:i:s') }}</strong> ({{ $setting->last_sync_at->diffForHumans() }})</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('cbt.admin.dapodik.save_settings') }}">
                    @csrf
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12">
                            <label for="server_url" class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 block">
                                URL Server Web Service Dapodik <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-xs font-mono">
                                    <i class="bi bi-link-45deg text-base"></i>
                                </span>
                                <input type="url" id="server_url" name="server_url"
                                       value="{{ old('server_url', $setting->server_url) }}"
                                       @input="serverUrl = $event.target.value"
                                       required
                                       class="w-full rounded-lg border border-line bg-surface py-2 pl-9 pr-3 text-xs font-mono text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                                       placeholder="http://localhost:5774 atau http://192.168.1.100:5774">
                            </div>
                            <p class="text-[0.7rem] text-slate-400 mt-1">Gunakan alamat IP lokal komputer Dapodik beserta port <code>5774</code>.</p>
                        </div>

                        <div class="col-span-12 md:col-span-6">
                            <label for="npsn" class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 block">
                                NPSN Sekolah <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <i class="bi bi-building"></i>
                                </span>
                                <input type="text" id="npsn" name="npsn"
                                       value="{{ old('npsn', $setting->npsn) }}"
                                       @input="npsn = $event.target.value"
                                       required
                                       class="w-full rounded-lg border border-line bg-surface py-2 pl-9 pr-3 text-xs font-mono text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                                       placeholder="Contoh: 12345678">
                            </div>
                        </div>

                        <div class="col-span-12 md:col-span-6">
                            <label for="semester_id" class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 block">
                                Semester ID Dapodik <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <i class="bi bi-calendar3"></i>
                                </span>
                                <input type="text" id="semester_id" name="semester_id"
                                       value="{{ old('semester_id', $setting->semester_id ?? '20261') }}"
                                       required
                                       class="w-full rounded-lg border border-line bg-surface py-2 pl-9 pr-3 text-xs font-mono text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                                       placeholder="Contoh: 20261 (Ganjil) / 20262 (Genap)">
                            </div>
                        </div>

                        <div class="col-span-12">
                            <label for="secret_token" class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 block">
                                Token Web Service (Secret Key)
                            </label>
                            <div class="relative" x-data="{ showToken: false }">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <i class="bi bi-key-fill"></i>
                                </span>
                                <input :type="showToken ? 'text' : 'password'" id="secret_token" name="secret_token" value="" autocomplete="new-password"
                                       placeholder="{{ $setting->secret_token ? '•••••••••••••••••••••••••••••••• (Token tersimpan)' : 'Masukkan token dari menu Web Service aplikasi Dapodik' }}"
                                       class="w-full rounded-lg border border-line bg-surface py-2 pl-9 pr-10 text-xs font-mono text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                                <button type="button" @click="showToken = !showToken"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-default transition"
                                        title="Tampilkan / Sembunyikan Token">
                                    <i class="bi" :class="showToken ? 'bi-eye-slash-fill' : 'bi-eye-fill'"></i>
                                </button>
                            </div>
                            <p class="text-[0.7rem] text-slate-400 mt-1">Token tersimpan dienkripsi. Kosongkan kolom jika Anda tidak ingin mengubah token yang sudah aktif.</p>
                        </div>

                        <div class="col-span-12">
                            <div class="flex flex-wrap gap-4 pt-1 border-t border-line">
                                <label for="dapodik_active" class="flex items-center gap-2 cursor-pointer text-xs font-medium text-default">
                                    <input type="checkbox" name="is_active" value="1" {{ $setting->is_active ? 'checked':'' }} id="dapodik_active"
                                           class="w-4 h-4 rounded border-line text-primary focus:ring-primary">
                                    <span>Aktifkan Integrasi Dapodik</span>
                                </label>
                                <label for="dapodik_autosync" class="flex items-center gap-2 cursor-pointer text-xs font-medium text-default">
                                    <input type="checkbox" name="auto_sync" value="1" {{ $setting->auto_sync ? 'checked':'' }} id="dapodik_autosync"
                                           class="w-4 h-4 rounded border-line text-primary focus:ring-primary">
                                    <span>Sinkronisasi Otomatis Terjadwal (Background Sync)</span>
                                </label>
                            </div>
                        </div>

                        <div class="col-span-12 flex flex-wrap justify-between items-center gap-2 pt-3 border-t border-line">
                            <button type="button" @click="testConnection(true)" :disabled="connStatus === 'checking'"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-line bg-surface hover:bg-slate-50 dark:hover:bg-slate-800 text-default transition shadow-xs focus:outline-none focus:ring-1 focus:ring-primary disabled:opacity-50">
                                <i class="bi bi-broadcast"></i>
                                <span x-text="connStatus === 'checking' ? 'Menguji...' : 'Uji Koneksi Dapodik'"></span>
                            </button>
                            <x-admin::button variant="primary" size="sm" icon="bi bi-save" type="submit">
                                Simpan Konfigurasi
                            </x-admin::button>
                        </div>
                    </div>
                </form>
            </x-admin::card>
        </div>

        {{-- Right: Sync Actions (4 cols) --}}
        <div class="col-span-12 lg:col-span-4">
            <x-admin::card title="Tindakan Sinkronisasi" icon="bi bi-cloud-arrow-down" class="h-full">
                <p class="text-slate-500 dark:text-slate-400 mb-4 text-xs leading-relaxed">
                    Tarik dan selaraskan data master dari Dapodik ke database CBT. Data lokal siswa dan guru akan otomatis terhubung dengan ID Dapodik resmi.
                </p>

                <div class="space-y-2.5">
                    {{-- Full Sync Button --}}
                    <form method="POST" action="{{ route('cbt.admin.dapodik.sync') }}"
                          @submit.prevent="confirmSync($event, 'Tarik Semua Data (Full Sync)')">
                        @csrf
                        <input type="hidden" name="entity" value="all">
                        <button type="submit"
                                class="w-full group flex items-center justify-between p-3 rounded-xl border border-primary/40 bg-primary/5 hover:bg-primary/10 text-primary transition shadow-xs">
                            <div class="flex items-center gap-2.5 text-left">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-white text-base shadow-xs group-hover:scale-105 transition-transform">
                                    <i class="bi bi-cloud-download-fill"></i>
                                </span>
                                <div>
                                    <div class="text-xs font-bold leading-tight">Tarik Semua Data (Full Sync)</div>
                                    <div class="text-[0.65rem] text-slate-500 dark:text-slate-400">GTK, Siswa, Rombel, &amp; Mapel</div>
                                </div>
                            </div>
                            <i class="bi bi-chevron-right text-xs opacity-60 group-hover:translate-x-0.5 transition-transform"></i>
                        </button>
                    </form>

                    <div class="border-t border-line my-2"></div>
                    <span class="text-[0.7rem] font-bold text-slate-400 uppercase tracking-wider block mb-1">Sinkronisasi Parsial</span>

                    @php
                        $syncItems = [
                            ['entity'=>'gtk',              'label'=>'Sinkron Guru (GTK)',      'desc'=>'Data tenaga pendidik',      'icon'=>'bi-person-workspace', 'stat'=>$stats['guru_dapo']],
                            ['entity'=>'pesertaDidik',    'label'=>'Sinkron Peserta Didik',    'desc'=>'Data siswa & NISN',         'icon'=>'bi-people',           'stat'=>$stats['siswa_dapo']],
                            ['entity'=>'rombonganBelajar','label'=>'Sinkron Rombel & Kelas',   'desc'=>'Rombongan belajar aktif',   'icon'=>'bi-diagram-3',        'stat'=>$stats['kelas_dapo']],
                            ['entity'=>'mapel',            'label'=>'Sinkron Mata Pelajaran',  'desc'=>'Daftar mata pelajaran',    'icon'=>'bi-book',             'stat'=>$stats['mapel_dapo']],
                        ];
                    @endphp

                    @foreach ($syncItems as $item)
                        <form method="POST" action="{{ route('cbt.admin.dapodik.sync') }}"
                              @submit.prevent="confirmSync($event, '{{ $item['label'] }}')">
                            @csrf
                            <input type="hidden" name="entity" value="{{ $item['entity'] }}">
                            <button type="submit"
                                    class="w-full flex items-center justify-between p-2.5 rounded-xl border border-line bg-surface hover:bg-slate-50 dark:hover:bg-slate-800 text-default transition shadow-xs text-left group">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg border border-line bg-slate-50/80 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs">
                                        <i class="bi {{ $item['icon'] }}"></i>
                                    </span>
                                    <div>
                                        <div class="text-xs font-semibold leading-tight text-default">{{ $item['label'] }}</div>
                                        <div class="text-[0.65rem] text-slate-400">{{ $item['desc'] }}</div>
                                    </div>
                                </div>
                                <span class="text-[0.7rem] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                    {{ $item['stat'] }}
                                </span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </x-admin::card>
        </div>
    </div>

    {{-- ── Sync History Log ─────────────────────────────────────────────────────── --}}
    <x-admin::card title="Riwayat Sinkronisasi Terakhir" icon="bi bi-clock-history" padding="p-0">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-slate-500 font-semibold uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 text-left">Waktu &amp; Tanggal</th>
                        <th class="px-4 py-3 text-left">Modul Entitas</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center">Data Diproses</th>
                        <th class="px-4 py-3 text-left">Catatan / Respon</th>
                        <th class="px-4 py-3 text-right">Operator</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($logs as $log)
                        @php
                            $entityLabels = [
                                'all' => 'Semua Data (Full Sync)',
                                'gtk' => 'Guru (GTK)',
                                'pesertaDidik' => 'Peserta Didik (Siswa)',
                                'rombonganBelajar' => 'Rombel & Kelas',
                                'mapel' => 'Mata Pelajaran',
                            ];
                            $entityName = $entityLabels[$log->entity] ?? $log->entity;
                            $isSuccess = strtolower($log->status) === 'success' || strtolower($log->status) === 'sukses';
                        @endphp
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                            <td class="px-4 py-3 whitespace-nowrap text-default">
                                <div class="font-medium">{{ $log->created_at->format('d/m/Y H:i') }}</div>
                                <div class="text-[0.68rem] text-slate-400">{{ $log->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="font-semibold text-default">{{ $entityName }}</span>
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[0.7rem] font-semibold {{ $isSuccess ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800' }}">
                                    <i class="bi {{ $isSuccess ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }}"></i>
                                    {{ $isSuccess ? 'Berhasil' : 'Gagal' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap font-mono text-default">
                                <span class="font-bold">{{ $log->processed_count }}</span>
                                <span class="text-slate-400 text-[0.7rem]">(+{{ $log->added_count }} / ~{{ $log->updated_count }})</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300 max-w-xs truncate" title="{{ $log->note }}">
                                {{ $log->note ?: '—' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap text-slate-500">
                                {{ $log->user?->name ?? 'Sistem (Auto)' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400">
                                <i class="bi bi-clock-history text-2xl block mb-1 opacity-50"></i>
                                Belum ada riwayat aktivitas sinkronisasi Dapodik.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin::card>

</div>
@endsection

@push('scripts')
<script>
function dapodikManager(config) {
    return {
        configured: config.configured,
        serverUrl: config.serverUrl,
        npsn: config.npsn,
        checkUrl: config.checkUrl,
        csrfToken: config.csrfToken,

        connStatus: 'idle', // 'idle' | 'checking' | 'connected' | 'disconnected' | 'unconfigured'
        connMessage: '',
        schoolName: '',
        lastCheckedTime: '',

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

        confirmSync(event, label) {
            Swal.fire({
                title: 'Mulai Sinkronisasi?',
                html: `Anda akan menjalankan <strong>${label}</strong> dari server Dapodik.<br><small class="text-muted">Data lokal yang sudah ada akan diselaraskan dengan data Dapodik.</small>`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="bi bi-cloud-arrow-down-fill me-1"></i> Ya, Jalankan Sinkron',
                cancelButtonText: 'Batal',
            }).then((result) => {
                if (result.isConfirmed) {
                    event.target.submit();
                }
            });
        }
    };
}
</script>
@endpush
