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
    <div class="mb-4 space-y-3" aria-live="polite">
        {{-- State: Checking --}}
        <div x-show="connStatus === 'checking'" x-cloak
             class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-info-500/30 bg-info-500/10 p-4 text-ink shadow-card transition-all">
            <div class="flex items-center gap-3">
                <div class="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-info-500/15 text-info-500">
                    <div class="h-4 w-4 animate-spin rounded-full border-2 border-info-500 border-t-transparent"></div>
                </div>
                <div>
                    <h5 class="text-sm font-bold text-ink-strong">Memeriksa Koneksi ke Server Dapodik...</h5>
                    <p class="mt-0.5 text-xs text-ink-muted">Menghubungi endpoint Web Service pada <code class="rounded border border-line bg-surface px-1.5 py-0.5 font-mono text-xs" x-text="serverUrl || '{{ $setting->server_url ?: 'http://localhost:5774' }}'"></code></p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-info-500/15 px-3 py-1 text-xs font-semibold text-info-500">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-info-500"></span>
                    Menghubungi...
                </span>
            </div>
        </div>

        {{-- State: Connected (Online) --}}
        <div x-show="connStatus === 'connected'" x-cloak
             class="flex flex-wrap items-center justify-between gap-4 rounded-card border border-success-500/30 bg-success-500/10 p-4 text-ink shadow-card transition-all">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-success-500/15 text-success-500 text-xl">
                    <i class="bi bi-cloud-check-fill"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h5 class="text-sm font-bold text-ink-strong">Server Dapodik Terhubung &amp; Siap Sinkronisasi</h5>
                        <span class="inline-flex items-center gap-1 rounded-full bg-success-500 px-2.5 py-0.5 text-[0.7rem] font-bold text-white shadow-xs">
                            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-white"></span>
                            ONLINE
                        </span>
                    </div>
                    <p class="mt-1 text-xs leading-relaxed text-ink-muted" x-text="connMessage || 'Koneksi ke server Web Service Dapodik berhasil (HTTP 200 OK).'"></p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-3 text-[0.7rem] text-ink-muted">
                        <span><i class="bi bi-hdd-network mr-1"></i>URL: <code class="font-mono" x-text="serverUrl"></code></span>
                        <span><i class="bi bi-clock mr-1"></i>Dicek: <span class="font-medium" x-text="lastCheckedTime"></span></span>
                        <template x-if="schoolName">
                            <span><i class="bi bi-building mr-1"></i>Sekolah: <strong class="text-ink-strong" x-text="schoolName"></strong></span>
                        </template>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="testConnection(true)"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink transition shadow-xs hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-success-500">
                    <i class="bi bi-arrow-repeat"></i> Periksa Ulang
                </button>
            </div>
        </div>

        {{-- State: Disconnected (Offline / Error) --}}
        <div x-show="connStatus === 'disconnected'" x-cloak
             class="flex flex-wrap items-center justify-between gap-4 rounded-card border border-danger-500/30 bg-danger-500/10 p-4 text-ink shadow-card transition-all">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-danger-500/15 text-danger-500 text-xl">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h5 class="text-sm font-bold text-ink-strong">Tidak Dapat Terhubung ke Server Dapodik</h5>
                        <span class="inline-flex items-center gap-1 rounded-full bg-danger-500 px-2.5 py-0.5 text-[0.7rem] font-bold text-white shadow-xs">
                            <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                            OFFLINE
                        </span>
                    </div>
                    <p class="mt-1 text-xs leading-relaxed text-danger-500" x-text="connMessage || 'Gagal menyambung ke server Web Service.'"></p>
                    <p class="mt-1 text-[0.7rem] text-ink-muted">
                        Tips: Pastikan aplikasi Dapodik di komputer/server aktif, port <code>5774</code> dapat diakses, dan Web Service sudah dibuatkan Key Token.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="testConnection(true)"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink transition shadow-xs hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-danger-500">
                    <i class="bi bi-arrow-repeat"></i> Coba Hubungkan Lagi
                </button>
            </div>
        </div>

        {{-- State: Unconfigured --}}
        <div x-show="connStatus === 'unconfigured'" x-cloak
             class="flex flex-wrap items-center justify-between gap-4 rounded-card border border-warning-500/30 bg-warning-500/10 p-4 text-ink shadow-card transition-all">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-warning-500/15 text-warning-500 text-xl">
                    <i class="bi bi-info-circle-fill"></i>
                </div>
                <div>
                    <h5 class="text-sm font-bold text-ink-strong">Integrasi Dapodik Belum Dikonfigurasi</h5>
                    <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                        Masukkan URL Server Web Service, NPSN, dan Token Web Service pada formulir di bawah ini untuk menghubungkan CBT dengan database Dapodik sekolah.
                    </p>
                </div>
            </div>
            <div>
                <a href="#formConfig" class="inline-flex items-center gap-1.5 rounded-lg bg-warning-500 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:brightness-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-warning-500">
                    <i class="bi bi-gear-fill"></i> Lengkapi Konfigurasi
                </a>
            </div>
        </div>
    </div>

    {{-- ── Stat Cards ───────────────────────────────────────────────────────────── --}}
    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @php
            $syncMetrics = [
                [
                    'label' => 'Guru (GTK)',
                    'dapo' => $stats['guru_dapo'],
                    'total' => $stats['total_guru'],
                    'icon' => 'bi-person-workspace',
                    'iconBg' => 'bg-info-500/10',
                    'iconTone' => 'text-info-500',
                    'bar' => 'bg-info-500',
                ],
                [
                    'label' => 'Peserta Didik (Siswa)',
                    'dapo' => $stats['siswa_dapo'],
                    'total' => $stats['total_siswa'],
                    'icon' => 'bi-people-fill',
                    'iconBg' => 'bg-success-500/10',
                    'iconTone' => 'text-success-500',
                    'bar' => 'bg-success-500',
                ],
                [
                    'label' => 'Rombel & Kelas',
                    'dapo' => $stats['kelas_dapo'],
                    'total' => $stats['total_kelas'],
                    'icon' => 'bi-diagram-3-fill',
                    'iconBg' => 'bg-warning-500/10',
                    'iconTone' => 'text-warning-500',
                    'bar' => 'bg-warning-500',
                ],
                [
                    'label' => 'Mata Pelajaran',
                    'dapo' => $stats['mapel_dapo'],
                    'total' => $stats['total_mapel'],
                    'icon' => 'bi-book-fill',
                    'iconBg' => 'bg-primary-500/10',
                    'iconTone' => 'text-primary-600',
                    'bar' => 'bg-primary-500',
                ],
            ];
        @endphp

        @foreach ($syncMetrics as $m)
            @php
                $pct = $m['total'] > 0 ? min(100, round(($m['dapo'] / $m['total']) * 100)) : 0;
            @endphp
            <div class="rounded-card border border-line bg-surface p-4 shadow-card transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-ink-muted">{{ $m['label'] }}</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl text-base {{ $m['iconBg'] }} {{ $m['iconTone'] }}">
                        <i class="bi {{ $m['icon'] }}" aria-hidden="true"></i>
                    </span>
                </div>
                <div class="mb-2 flex items-baseline justify-between gap-2">
                    <div class="font-heading text-xl font-extrabold tracking-tight text-ink-strong">
                        {{ number_format($m['dapo']) }} <span class="text-xs font-normal text-ink-muted">/ {{ number_format($m['total']) }}</span>
                    </div>
                    <span class="rounded-md bg-surface-muted px-1.5 py-0.5 text-[0.7rem] font-bold text-ink-muted">
                        {{ $pct }}%
                    </span>
                </div>
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-muted"
                     role="progressbar" aria-label="Persentase data {{ $m['label'] }} yang terhubung"
                     aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct }}">
                    <div class="h-full rounded-full transition-all duration-500 {{ $m['bar'] }}" style="width: {{ $pct }}%"></div>
                </div>
                <div class="mt-2 flex items-center justify-between text-[0.65rem] text-ink-muted">
                    <span>Terhubung Dapodik</span>
                    <span>Total CBT</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ── Main Grid: Configuration Form & Sync Actions ─────────────────────────── --}}
    <div class="mb-4 grid grid-cols-12 gap-4" id="formConfig">
        {{-- Left: Configuration Form (8 cols) --}}
        <div class="col-span-12 lg:col-span-8">
            <x-admin::card title="Konfigurasi Server Web Service Dapodik" icon="bi bi-sliders" class="h-full">
                <x-slot:actions>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $setting->is_active ? 'border-success-500/30 bg-success-500/10 text-success-500' : 'border-line bg-surface-muted text-ink-muted' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $setting->is_active ? 'bg-success-500' : 'bg-ink-muted' }}"></span>
                            {{ $setting->is_active ? 'Integrasi Aktif' : 'Integrasi Nonaktif' }}
                        </span>
                    </div>
                </x-slot:actions>

                @if($setting->last_sync_at)
                    <div class="mb-4 flex items-center gap-2 rounded-lg border border-line bg-surface-muted px-3 py-2.5 text-xs text-ink-muted">
                        <i class="bi bi-clock-history text-primary-500" aria-hidden="true"></i>
                        <span>Sinkronisasi terakhir: <strong class="text-ink-strong">{{ $setting->last_sync_at->format('d/m/Y H:i:s') }}</strong> ({{ $setting->last_sync_at->diffForHumans() }})</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-danger-500/30 bg-danger-500/10 p-3 text-xs text-ink" role="alert">
                        <p class="mb-1 font-bold text-danger-500">Konfigurasi belum tersimpan. Periksa kembali:</p>
                        <ul class="list-inside list-disc space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('cbt.admin.dapodik.save_settings') }}">
                    @csrf
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12">
                            <label for="server_url" class="mb-1.5 block text-xs font-semibold text-ink-strong">
                                URL Server Web Service Dapodik <span class="text-danger-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 font-mono text-xs text-ink-muted">
                                    <i class="bi bi-link-45deg text-base" aria-hidden="true"></i>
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
                                    <i class="bi bi-building" aria-hidden="true"></i>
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
                                    <i class="bi bi-calendar3" aria-hidden="true"></i>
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
                                    <i class="bi bi-key-fill" aria-hidden="true"></i>
                                </span>
                                <input :type="showToken ? 'text' : 'password'" id="secret_token" name="secret_token" value="" autocomplete="new-password"
                                       placeholder="{{ $setting->secret_token ? '•••••••••••••••••••••••••••••••• (Token tersimpan)' : 'Masukkan token dari menu Web Service aplikasi Dapodik' }}"
                                       class="w-full rounded-lg border border-line-strong bg-surface py-2 pl-9 pr-10 font-mono text-xs text-ink shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                                <button type="button" @click="showToken = !showToken"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted transition hover:text-ink-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                        title="Tampilkan / Sembunyikan Token">
                                    <i class="bi" :class="showToken ? 'bi-eye-slash-fill' : 'bi-eye-fill'" aria-hidden="true"></i>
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
                                <i class="bi bi-broadcast" aria-hidden="true"></i>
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
            <x-admin::card title="Tindakan Sinkronisasi" subtitle="Tarik data secara manual" icon="bi bi-cloud-arrow-down" class="h-full">
                <p class="mb-3 text-xs leading-relaxed text-ink-muted">
                    Tarik dan selaraskan data master dari Dapodik ke database CBT. Data lokal siswa dan guru akan otomatis terhubung dengan ID Dapodik resmi.
                </p>

                <div class="space-y-2">
                    {{-- Full Sync Button --}}
                    <form method="POST" action="{{ route('cbt.admin.dapodik.sync') }}"
                          @submit.prevent="confirmSync($event, 'Tarik Semua Data (Full Sync)')">
                        @csrf
                        <input type="hidden" name="entity" value="all">
                        <button type="submit"
                                class="group flex w-full items-center justify-between rounded-xl border border-primary-500/30 bg-primary-500/10 p-3 text-left text-primary-600 shadow-xs transition hover:border-primary-500/50 hover:bg-primary-500/15 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-600 text-base text-white shadow-xs transition-transform group-hover:scale-105">
                                    <i class="bi bi-cloud-download-fill" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <div class="text-xs font-bold leading-tight">Tarik Semua Data (Full Sync)</div>
                                    <div class="mt-0.5 text-[0.65rem] text-ink-muted">GTK, Siswa, Rombel, &amp; Mapel</div>
                                </div>
                            </div>
                            <i class="bi bi-chevron-right text-xs opacity-60 transition-transform group-hover:translate-x-0.5" aria-hidden="true"></i>
                        </button>
                    </form>

                    <div class="my-3 border-t border-line"></div>
                    <span class="mb-1 block text-[0.7rem] font-bold uppercase tracking-wider text-ink-muted">Sinkronisasi Parsial</span>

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
                                    class="group flex w-full items-center justify-between rounded-xl border border-line bg-surface p-2.5 text-left text-ink shadow-xs transition hover:border-line-strong hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg border border-line bg-surface-muted text-xs text-primary-600">
                                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                                    </span>
                                    <div>
                                        <div class="text-xs font-semibold leading-tight text-ink-strong">{{ $item['label'] }}</div>
                                        <div class="mt-0.5 text-[0.65rem] text-ink-muted">{{ $item['desc'] }}</div>
                                    </div>
                                </div>
                                <span class="rounded bg-surface-muted px-2 py-0.5 font-mono text-[0.7rem] text-ink-muted">
                                    {{ number_format($item['stat']) }}
                                </span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </x-admin::card>
        </div>
    </div>

    {{-- ── Sync History Log ─────────────────────────────────────────────────────── --}}
    <x-admin::card title="Riwayat Sinkronisasi Terakhir" subtitle="20 aktivitas terbaru" icon="bi bi-clock-history" padding="p-0">
        <div class="overflow-x-auto">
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
                                'rombonganBelajar' => 'Rombel & Kelas',
                                'mapel' => 'Mata Pelajaran',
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
                                <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[0.7rem] font-semibold {{ $isSuccess ? 'border-success-500/30 bg-success-500/10 text-success-500' : 'border-danger-500/30 bg-danger-500/10 text-danger-500' }}">
                                    <i class="bi {{ $isSuccess ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }}" aria-hidden="true"></i>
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
                                <i class="bi bi-clock-history mb-2 block text-2xl opacity-50" aria-hidden="true"></i>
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
