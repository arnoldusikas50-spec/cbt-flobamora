@extends('layouts.cbt_admin')
@section('title', 'Backup & Restore Database')
@section('page-title', 'Backup & Restore Database')
@section('page-icon', 'bi-database')
@section('page-subtitle', 'Cadangkan struktur dan data CBT ke arsip SQL/ZIP atau pulihkan dari cadangan')

@section('content')
<div x-data="{ restoreModalOpen: false }">

@php $overlayStyle="position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);"; @endphp

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
    <div class="flex gap-2">
        <form method="POST" action="{{ route('cbt.admin.backup.create') }}" class="inline">
            @csrf
            <x-admin::button variant="primary" size="sm" icon="bi bi-cloud-arrow-down-fill" type="submit">Cadangkan Database</x-admin::button>
        </form>
        <x-admin::button variant="danger" size="sm" icon="bi bi-arrow-counterclockwise" @click="restoreModalOpen=true">Restore Database</x-admin::button>
    </div>
</div>

{{-- ── Info metric cards ──────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-12 gap-4 mb-3">
    @foreach ([
        ['label'=>'Basis Data',       'val'=>$databaseName,  'tone'=>'#1d4ed8','soft'=>'#dbeafe','icon'=>'bi-database'],
        ['label'=>'Driver Mesin',    'val'=>$dbDriver,       'tone'=>'#15803d','soft'=>'#dcfce7','icon'=>'bi-hdd-network'],
        ['label'=>'Total Cadangan',  'val'=>count($backups).' berkas', 'tone'=>'#7c3aed','soft'=>'#ede9fe','icon'=>'bi-files'],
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

{{-- ── Backup list table ──────────────────────────────────────────────────────── --}}
<x-admin::card title="Daftar Berkas Cadangan" icon="bi bi-database" class="mb-4 border-primary" shadow>
    <div class="text-slate-500 text-xs mb-3">Lokasi: storage/app/backups/</div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse mb-0 cbt-admin-table">
            <thead>
                <tr>
                    <th>Nama Berkas</th>
                    <th style="width:12%">Ukuran</th>
                    <th style="width:18%">Tanggal Dibuat</th>
                    <th class="text-center" style="width:10%">Format</th>
                    <th class="text-center pe-4" style="width:22%">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($backups as $b)
                    <tr>
                        <td>
                            <i class="bi bi-file-earmark-zip" style="color:var(--cbt-blue-light);"></i>
                            <span class="font-mono font-semibold text-slate-800 ms-1">{{ $b['filename'] }}</span>
                        </td>
                        <td class="text-slate-600">{{ $b['size'] }}</td>
                        <td class="text-slate-500">{{ $b['created_at'] }}</td>
                        <td class="text-center">
                            <x-admin::badge :variant="$b['extension'] === 'zip' ? 'primary' : 'secondary'" size="xs">{{ $b['extension'] }}</x-admin::badge>
                        </td>
                        <td class="text-center pe-4">
                            <div class="btn-action-group">
                                <a href="{{ route('cbt.admin.backup.download', ['filename' => $b['filename']]) }}"
                                   class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-600 hover:bg-sky-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-400"
                                   title="Unduh">
                                    <i class="bi bi-download"></i>
                                </a>
                                <form method="POST" action="{{ route('cbt.admin.backup.destroy', ['filename' => $b['filename']]) }}"
                                      class="inline" data-confirm="Hapus berkas cadangan ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400"
                                            title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">
                        <x-admin::empty-state icon="bi bi-database-slash" title="Belum Ada Cadangan" text="Klik &quot;Cadangkan Database&quot; di atas." size="sm" />
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin::card>

{{-- ── Restore Modal ──────────────────────────────────────────────────────── --}}
<div x-show="restoreModalOpen" x-cloak style="{{ $overlayStyle }}" @keydown.escape.window="restoreModalOpen=false">
    <x-admin::modal id="modalRestore" title="Peringatan: Pemulihan Database" header-icon="bi bi-exclamation-octagon-fill" open="restoreModalOpen">
        <x-slot:body>
            <div class="cbt-alert cbt-alert-warning mb-3">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>Restore akan <strong>menimpa</strong> struktur dan isi tabel saat ini dengan data dari file backup.</span>
            </div>
            <label class="form-label text-xs font-bold text-slate-600 mb-1 block">Pilih File Cadangan (.sql atau .zip) <span class="text-red-600">*</span></label>
            <input id="backup_file" type="file" name="backup_file" required accept=".sql,.zip"
                   class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
            <label class="form-label text-xs font-bold text-slate-600 mt-3 mb-1 block">Ketik <span class="font-mono font-bold" style="color:#b91c1c;">RESTORE</span> untuk konfirmasi <span class="text-red-600">*</span></label>
            <input id="confirm_restore" type="text" name="confirm_restore" required placeholder="RESTORE"
                   class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-xs font-mono font-bold text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25 uppercase">
        </x-slot:body>
        <x-slot:footer>
            <x-admin::button variant="outline" size="sm" @click="restoreModalOpen=false">Batal</x-admin::button>
            <x-admin::button variant="danger" size="sm" icon="bi bi-arrow-counterclockwise" type="submit" class="inline-flex items-center gap-1">Mulai Restore Data</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>
</div>

</div>{{-- /x-data --}}
@endsection
