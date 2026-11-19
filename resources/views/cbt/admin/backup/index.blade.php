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
            <button type="submit" class="btn btn-sm btn-primary inline-flex items-center gap-1">
                <i class="bi bi-cloud-arrow-down-fill"></i> Cadangkan Database
            </button>
        </form>
        <button @click="restoreModalOpen=true"
                class="btn btn-sm btn-danger inline-flex items-center gap-1">
            <i class="bi bi-arrow-counterclockwise"></i> Restore Database
        </button>
    </div>
</div>

{{-- ── Info metric cards ──────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-12 gap-4 mb-3">
    @foreach ([
        ['label'=>'Basis Data',       'val'=>$databaseName,  'color'=>'#1d4ed8','bg'=>'#dbeafe','icon'=>'bi-database'],
        ['label'=>'Driver Mesin',    'val'=>$dbDriver,       'color'=>'#15803d','bg'=>'#dcfce7','icon'=>'bi-hdd-network'],
        ['label'=>'Total Cadangan',  'val'=>count($backups).' berkas', 'color'=>'#7c3aed','bg'=>'#ede9fe','icon'=>'bi-files'],
    ] as $s)
    <div class="col-span-12 md:col-span-4">
        <div class="cbt-card flex items-center gap-3 p-3">
            <div class="rounded-lg flex items-center justify-center shrink-0"
                 style="width:40px;height:40px;background:{{ $s['bg'] }};color:{{ $s['color'] }};font-size:1.15rem;">
                <i class="bi {{ $s['icon'] }}"></i>
            </div>
            <div>
                <p class="text-slate-500 mb-0" style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">{{ $s['label'] }}</p>
                <p class="font-black mb-0" style="font-size:1.1rem;color:{{ $s['color'] }};">{{ $s['val'] }}</p>
            </div>
        </div>
    </div>
    @endforeach
</div>


{{-- ── Backup list table ──────────────────────────────────────────────────────── --}}
<div class="cbt-card mb-4 border-primary">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-database"></i> Daftar Berkas Cadangan</h4>
        <span class="text-slate-500" style="font-size:.75rem;">Lokasi: storage/app/backups/</span>
    </div>
    <div class="cbt-card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Nama Berkas</th>
                        <th style="width:12%">Ukuran</th>
                        <th style="width:18%">Tanggal Dibuat</th>
                        <th class="text-center" style="width:10%">Format</th>
                        <th class="text-center pe-4" style="width:22%">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($backups as $b)
                        <tr>
                            <td class="ps-4">
                                <i class="bi bi-file-earmark-zip" style="color:var(--cbt-blue-light);"></i>
                                <span class="font-mono font-semibold text-slate-800 ms-1">{{ $b['filename'] }}</span>
                            </td>
                            <td class="text-slate-600">{{ $b['size'] }}</td>
                            <td class="text-slate-500">{{ $b['created_at'] }}</td>
                            <td class="text-center">
                                <span class="cbt-badge {{ $b['extension'] === 'zip' ? 'cbt-badge-indigo' : 'cbt-badge-secondary' }}">
                                    {{ $b['extension'] }}
                                </span>
                            </td>
                            <td class="text-center pe-4">
                                <div class="btn-action-group">
                                    <a href="{{ route('cbt.admin.backup.download', ['filename' => $b['filename']]) }}"
                                       class="btn btn-sm btn-primary" title="Unduh">
                                        <i class="bi bi-download"></i>
                                    </a>
                                    <form method="POST" action="{{ route('cbt.admin.backup.destroy', ['filename' => $b['filename']]) }}"
                                          class="inline" data-confirm="Hapus berkas cadangan ini?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">
                            <div class="empty-state"><i class="bi bi-database-slash"></i><p>Belum ada berkas cadangan. Klik "Cadangkan Database" di atas.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ── Restore Modal ──────────────────────────────────────────────────────── --}}
<div x-show="restoreModalOpen" x-cloak style="{{ $overlayStyle }}">
    <div @click.away="restoreModalOpen=false" class="cbt-card" style="width:100%;max-width:460px;">
        <div class="cbt-card-header" style="background:linear-gradient(135deg,#b91c1c,#dc2626);border-radius:var(--card-radius) var(--card-radius) 0 0;">
            <h4 class="card-title text-white">
                <i class="bi bi-exclamation-octagon-fill"></i> Peringatan: Pemulihan Database
            </h4>
            <button type="button" @click="restoreModalOpen=false" class="btn-close btn-close-white" aria-label="Tutup"></button>
        </div>
        <form method="POST" action="{{ route('cbt.admin.backup.restore') }}" enctype="multipart/form-data">
            @csrf
            <div class="cbt-card-body">
                <div class="cbt-alert cbt-alert-warning mb-3">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>Restore akan <strong>menimpa</strong> struktur dan isi tabel saat ini dengan data dari file backup.</span>
                </div>
                <div class="mb-3">
                    <label for="backup_file" class="form-label">Pilih File Cadangan (.sql atau .zip) <span class="text-danger">*</span></label>
                    <input id="backup_file" type="file" name="backup_file" required accept=".sql,.zip" class="form-control">
                </div>
                <div>
                    <label for="confirm_restore" class="form-label">Ketik <span class="font-mono font-bold" style="color:#b91c1c;">RESTORE</span> untuk konfirmasi <span class="text-danger">*</span></label>
                    <input id="confirm_restore" type="text" name="confirm_restore" required placeholder="RESTORE"
                           class="form-control font-mono font-bold" style="text-transform:uppercase;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" @click="restoreModalOpen=false" class="btn btn-sm btn-outline-secondary">Batal</button>
                <button type="submit" class="btn btn-sm btn-danger inline-flex items-center gap-1">
                    <i class="bi bi-arrow-counterclockwise"></i> Mulai Restore Data
                </button>
            </div>
        </form>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection
