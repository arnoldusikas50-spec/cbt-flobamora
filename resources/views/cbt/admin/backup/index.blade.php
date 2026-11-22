@extends('layouts.cbt_admin')
@section('title', 'Backup & Restore Database')
@section('page-title', 'Backup & Restore Database')
@section('page-icon', 'bi-database')
@section('page-subtitle', 'Cadangkan struktur dan data CBT ke arsip SQL/ZIP atau pulihkan dari cadangan')

@section('content')
<div x-data="{ restoreModalOpen: false }">

@php $overlayStyle="position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);"; @endphp

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <div class="flex items-center gap-2">
        <form method="POST" action="{{ route('cbt.admin.backup.create') }}" class="inline">
            @csrf
            <x-admin::button variant="primary" size="sm" icon="bi bi-cloud-arrow-down-fill" type="submit">Cadangkan Database</x-admin::button>
        </form>
        <x-admin::button variant="danger" size="sm" icon="bi bi-arrow-counterclockwise" @click="restoreModalOpen=true">Restore Database</x-admin::button>
    </div>
</div>

{{-- ── Info metric cards ──────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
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
<x-admin::card title="Daftar Berkas Cadangan" icon="bi bi-database" class="mb-5" padding="p-0">
    <div class="px-5 py-2.5 text-slate-500 text-xs border-b border-line bg-slate-50/50 dark:bg-slate-850/50">
        Lokasi penyimpanan: <span class="font-mono text-slate-700 dark:text-slate-300">storage/app/backups/</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <th class="ps-5 py-3">Nama Berkas</th>
                    <th class="px-4 py-3 w-28">Ukuran</th>
                    <th class="px-4 py-3 w-44">Tanggal Dibuat</th>
                    <th class="px-4 py-3 text-center w-24">Format</th>
                    <th class="pe-5 py-3 text-center w-28">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($backups as $b)
                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                        <td class="ps-5 py-3">
                            <div class="flex items-center gap-2">
                                <i class="bi bi-file-earmark-zip text-primary text-base"></i>
                                <span class="font-mono font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $b['filename'] }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600 dark:text-slate-400">{{ $b['size'] }}</td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $b['created_at'] }}</td>
                        <td class="px-4 py-3 text-center">
                            <x-admin::badge :variant="$b['extension'] === 'zip' ? 'primary' : 'secondary'" size="xs">{{ $b['extension'] }}</x-admin::badge>
                        </td>
                        <td class="pe-5 py-3 text-center">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('cbt.admin.backup.download', ['filename' => $b['filename']]) }}"
                                   class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-line bg-surface text-slate-500 hover:text-primary hover:border-primary/40 hover:bg-primary/5 transition"
                                   title="Unduh">
                                    <i class="bi bi-download text-xs"></i>
                                </a>
                                <form method="POST" action="{{ route('cbt.admin.backup.destroy', ['filename' => $b['filename']]) }}"
                                      class="inline" data-confirm="Hapus berkas cadangan ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-line bg-surface text-slate-500 hover:text-rose-600 hover:border-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/20 transition"
                                            title="Hapus">
                                        <i class="bi bi-trash text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-10 text-center">
                            <x-admin::empty-state icon="bi bi-database-slash" title="Belum Ada Cadangan" text="Klik &quot;Cadangkan Database&quot; di atas untuk membuat cadangan pertama." size="sm" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin::card>

{{-- ── Restore Modal ──────────────────────────────────────────────────────── --}}
<div x-show="restoreModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" @keydown.escape.window="restoreModalOpen=false">
    <x-admin::modal id="modalRestore" title="Peringatan: Pemulihan Database" header-icon="bi bi-exclamation-octagon-fill" open="restoreModalOpen">
        <x-slot:body>
            <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 text-xs flex items-start gap-2 mb-4">
                <i class="bi bi-exclamation-triangle-fill text-amber-500 text-sm shrink-0 mt-0.5"></i>
                <span>Restore akan <strong>menimpa</strong> seluruh struktur dan isi tabel saat ini dengan data dari file backup. Pastikan cadangan Anda valid.</span>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 block">Pilih File Cadangan (.sql atau .zip) <span class="text-rose-500">*</span></label>
                    <input id="backup_file" type="file" name="backup_file" required accept=".sql,.zip"
                           class="w-full text-xs rounded-lg border border-line bg-surface file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 text-default">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 block">Ketik <span class="font-mono font-bold text-rose-600">RESTORE</span> untuk konfirmasi <span class="text-rose-500">*</span></label>
                    <input id="confirm_restore" type="text" name="confirm_restore" required placeholder="RESTORE"
                           class="w-full text-xs font-mono font-bold uppercase rounded-lg border border-line bg-surface px-3 py-2 text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>
            </div>
        </x-slot:body>
        <x-slot:footer>
            <x-admin::button variant="outline" size="sm" @click="restoreModalOpen=false">Batal</x-admin::button>
            <x-admin::button variant="danger" size="sm" icon="bi bi-arrow-counterclockwise" type="submit">Mulai Restore Data</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>
</div>

</div>{{-- /x-data --}}
@endsection
