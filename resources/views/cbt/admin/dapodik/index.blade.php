@extends('layouts.cbt_admin')
@section('title', 'Integrasi Dapodik')
@section('page-title', 'Integrasi Web Service Dapodik')
@section('page-icon', 'bi-cloud-arrow-down-fill')
@section('page-subtitle', 'Koneksi dan sinkronisasi data master dari aplikasi Dapodik')

@section('content')
<div x-data="{ testing:false, testResult:null }">

{{-- ── Status badge ───────────────────────────────────────────────────────────── --}}
<div class="flex justify-end mb-3">
    <span class="cbt-badge {{ $setting->is_active ? 'cbt-badge-success' : 'cbt-badge-secondary' }}">
        <span class="inline-block rounded-full mr-1" style="width:7px;height:7px;background:{{ $setting->is_active ? '#15803d' : '#94a3b8' }};"></span>
        {{ $setting->is_active ? 'Integrasi Aktif' : 'Integrasi Nonaktif' }}
    </span>
</div>

{{-- ── Stat cards ──────────────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-12 gap-3 mb-3">
    @foreach ([
        ['label'=>'Guru (GTK)',       'val'=>$stats['guru_dapo'].' / '.$stats['total_guru'],  'tone'=>'#1d4ed8','soft'=>'#dbeafe','icon'=>'bi-person-workspace'],
        ['label'=>'Peserta Didik',    'val'=>$stats['siswa_dapo'].' / '.$stats['total_siswa'],'tone'=>'#15803d','soft'=>'#dcfce7','icon'=>'bi-people-fill'],
        ['label'=>'Rombel & Kelas',   'val'=>$stats['kelas_dapo'].' / '.$stats['total_kelas'],'tone'=>'#a16207','soft'=>'#fef9c3','icon'=>'bi-diagram-3-fill'],
        ['label'=>'Mata Pelajaran',  'val'=>$stats['mapel_dapo'].' / '.$stats['total_mapel'], 'tone'=>'#7c3aed','soft'=>'#ede9fe','icon'=>'bi-book-fill'],
    ] as $s)
    <x-admin::stat-card
        label="{{ $s['label'] }}"
        :value="$s['val']"
        icon="{{ $s['icon'] }}"
        :tone="$s['tone']"
        :soft="$s['soft']"
    />
    @endforeach
</div>

<div class="grid grid-cols-12 gap-4">
    {{-- ── Config form --}}
    <div class="col-span-12 lg:col-span-8">
        <x-admin::card title="Konfigurasi Server Web Service" icon="bi bi-sliders" class="h-full" shadow>
            @if($setting->last_sync_at)
                <div class="text-slate-500 text-xs mb-3">
                    Sinkron terakhir: {{ $setting->last_sync_at->format('d/m/Y H:i') }}
                </div>
            @endif
            <form method="POST" action="{{ route('cbt.admin.dapodik.save_settings') }}">
                @csrf
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12">
                        <label class="form-label text-xs font-bold text-slate-600 mb-1 block">URL Server Web Service Dapodik <span class="text-red-600">*</span></label>
                        <input type="url" id="server_url" name="server_url" value="{{ old('server_url', $setting->server_url) }}"
                               required class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-xs font-mono text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" placeholder="http://localhost:5774">
                        <p class="text-[0.7rem] text-slate-500 mt-1">Contoh lokal: <code>http://localhost:5774</code> atau IP server dapodik sekolah.</p>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label text-xs font-bold text-slate-600 mb-1 block">NPSN Sekolah <span class="text-red-600">*</span></label>
                        <input type="text" id="npsn" name="npsn" value="{{ old('npsn', $setting->npsn) }}" required class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-xs font-mono text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label text-xs font-bold text-slate-600 mb-1 block">Semester ID <span class="text-red-600">*</span></label>
                        <input id="semester_id" type="text" name="semester_id" value="{{ old('semester_id', $setting->semester_id) }}" required class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-xs font-mono text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                    </div>
                    <div class="col-span-12">
                        <label class="form-label text-xs font-bold text-slate-600 mb-1 block">Token Web Service (Secret Key)</label>
                        <input type="password" id="secret_token" name="secret_token" value="" autocomplete="new-password"
                               placeholder="{{ $setting->secret_token ? 'Token tersimpan — kosongkan bila tidak diubah' : 'Token dari menu Web Service aplikasi Dapodik' }}"
                               class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-xs font-mono text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <p class="text-[0.7rem] text-slate-500 mt-1">Token tidak pernah ditampilkan kembali. Isi hanya bila ingin mengganti token.</p>
                    </div>
                    <div class="col-span-12">
                        <div class="flex flex-wrap gap-3">
                            <div class="flex items-center gap-2">
                                <input type="checkbox" name="is_active" value="1" {{ $setting->is_active ? 'checked':'' }} id="dapodik_active"
                                       class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                <label for="dapodik_active" class="text-sm text-slate-600">Aktifkan Modul Integrasi</label>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="checkbox" name="auto_sync" value="1" {{ $setting->auto_sync ? 'checked':'' }} id="dapodik_autosync"
                                       class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                <label for="dapodik_autosync" class="text-sm text-slate-600">Sinkronisasi Otomatis</label>
                            </div>
                        </div>
                    </div>

                    {{-- ── Test connection feedback --}}
                    <div class="col-span-12" x-show="testResult" x-cloak>
                        <div class="p-3 rounded-lg mb-3" :class="testResult && testResult.status ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200'">
                            <div class="flex items-start gap-2">
                                <i class="bi shrink-0 mt-0.5" :class="testResult && testResult.status ? 'bi-check-circle-fill text-green-600' : 'bi-x-circle-fill text-red-600'"></i>
                                <span class="text-sm">
                                    <strong x-text="testResult && testResult.status ? 'Tes Koneksi Berhasil' : 'Tes Koneksi Gagal'" class="font-semibold"></strong>
                                    — <span x-text="testResult ? testResult.message : ''"></span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-span-12 flex justify-between items-center pt-3 border-t border-slate-200">
                        <x-admin::button variant="outline" size="sm" icon="bi bi-broadcast" @click="testConnection()" x-bind:disabled="testing" x-text="testing ? 'Menguji…' : 'Uji Koneksi Dapodik'" />
                        <x-admin::button variant="primary" size="sm" icon="bi bi-save" type="submit">Simpan Pengaturan</x-admin::button>
                    </div>
                </div>
            </form>
        </x-admin::card>
    </div>

    {{-- ── Sync action --}}
    <div class="col-span-12 lg:col-span-4">
        <x-admin::card title="Tindakan Sinkronisasi" icon="bi bi-arrow-repeat" class="h-full" shadow>
            <p class="text-slate-500 mb-3 text-sm leading-relaxed">
                Tarik data terbaru dari server Dapodik langsung ke database CBT. Data yang sudah ada akan diperbarui jika terdapat perubahan.
            </p>
            <div class="flex flex-col gap-2">
                @foreach ([
                    ['entity'=>'all',             'label'=>'Tarik Semua Data (Full Sync)', 'icon'=>'bi-cloud-download-fill', 'primary'=>true],
                    ['entity'=>'gtk',              'label'=>'Sinkron Data GTK (Guru)',      'icon'=>'bi-person-workspace',   'primary'=>false],
                    ['entity'=>'pesertaDidik',    'label'=>'Sinkron Peserta Didik (Siswa)', 'icon'=>'bi-people',              'primary'=>false],
                    ['entity'=>'rombonganBelajar','label'=>'Sinkron Rombel & Kelas',       'icon'=>'bi-diagram-3',           'primary'=>false],
                    ['entity'=>'mapel',            'label'=>'Sinkron Mata Pelajaran',       'icon'=>'bi-book',                'primary'=>false],
                ] as $sync)
                    <form method="POST" action="{{ route('cbt.admin.dapodik.sync') }}">
                        @csrf
                        <input type="hidden" name="entity" value="{{ $sync['entity'] }}">
                        <x-admin::button
                            :variant="$sync['primary'] ? 'primary' : 'outline'"
                            size="sm"
                            icon="bi {{ $sync['icon'] }}"
                            type="submit"
                            class="w-full inline-flex justify-start">
                            {{ $sync['label'] }}
                        </x-admin::button>
                    </form>
                @endforeach
            </div>
        </x-admin::card>
    </div>
</div>

</div>
@endsection
