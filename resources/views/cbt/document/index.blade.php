@extends('layouts.cbt_admin')

@section('title', 'Manajemen Dokumen | Import & Export')
@section('page-title', 'Manajemen Dokumen')
@section('page-icon', 'bi-file-earmark-excel-fill')
@section('page-subtitle', 'Pusat pengelolaan berkas Excel dan Word untuk seluruh modul CBT')

@section('page-actions')
<div class="inline-flex items-center gap-2">
    <button type="button" class="btn btn-sm btn-primary text-xs font-bold inline-flex items-center gap-1.5 shadow-sm rounded-lg" @click="$store.modals.show('#importModal')">
        <i class="bi bi-cloud-arrow-up-fill"></i>
        <span>Impor Data</span>
    </button>
    <button type="button" class="btn btn-sm btn-outline-primary text-xs font-bold inline-flex items-center gap-1.5 shadow-sm rounded-lg" @click="$store.modals.show('#exportModal')">
        <i class="bi bi-cloud-arrow-down-fill"></i>
        <span>Ekspor Data</span>
    </button>
</div>
@endsection

@section('styles')
<style>
    .doc-table { font-size: 0.85rem; }
    .status-badge {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 4px 10px; border-radius: 9999px;
        font-size: 0.72rem; font-weight: 600; white-space: nowrap;
    }
    .status-pending   { background:#fef3c7; color:#92400e; border-color:#fcd34d; }
    .status-processing { background:#dbeafe; color:#1e40af; border-color:#bfdbfe; }
    .status-completed  { background:#d1fae5; color:#065f46; border-color:#6ee7b7; }
    .status-completed_with_errors { background:#fef3c7; color:#92400e; border-color:#fcd34d; }
    .status-failed     { background:#fee2e2; color:#991b1b; border-color:#fca5a5; }
    .format-xlsx   { background:#20c997; color:#fff; }
    .format-docx   { background:#2b5cb6; color:#fff; }
    .format-pdf    { background:#dc2626; color:#fff; }
    .doc-badge {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 2px 8px; border-radius: 6px;
        font-size: 0.68rem; font-weight: 600; color: #fff;
    }
    table.doc-table th { background:#f8fafc; color:#64748b; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.025em; }
    table.doc-table td { font-size:0.85rem; }
    .empty-state { text-align:center; padding:40px 20px; color:#64748b; }
</style>
@endsection

@section('content')

<div class="row g-4">
    <!-- Import Statistics Cards -->
    <div class="col-lg-3 col-md-6">
        <div class="card border-0 shadow-sm h-100 bg-blue-50">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-blue-600 font-bold mb-1">Total Impor</h6>
                        <p class="text-muted small mb-0">{{ $imports->total() }} berkas</p>
                    </div>
                    <div class="opacity-50"><i class="bi bi-cloud-arrow-up fs-4"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card border-0 shadow-sm h-100 bg-emerald-50">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-emerald-600 font-bold mb-1">Berhasil</h6>
                        <p class="text-muted small mb-0">{{ $imports->sum('success_rows') }} baris</p>
                    </div>
                    <div class="opacity-50"><i class="bi bi-check-circle fs-4"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card border-0 shadow-sm h-100 bg-orange-50">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-orange-600 font-bold mb-1">Total Ekspor</h6>
                        <p class="text-muted small mb-0">{{ $exports->total() }} berkas</p>
                    </div>
                    <div class="opacity-50"><i class="bi bi-cloud-arrow-down fs-4"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card border-0 shadow-sm h-100 bg-purple-50">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-purple-600 font-bold mb-1">Template</h6>
                        <p class="text-muted small mb-0">{{ count($templates) }} file</p>
                    </div>
                    <div class="opacity-50"><i class="bi bi-file-earmark-word fs-4"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-4">
    <!-- Import History -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="font-bold text-slate-800 mb-0"><i class="bi bi-clock-history me-2"></i>Riwayat Impor</h6>
            </div>
            <div class="card-body p-0">
                @if ($imports->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover doc-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width:20%;">Tanggal</th>
                                    <th style="width:18%;">Modul</th>
                                    <th style="width:22%;">Berkas</th>
                                    <th style="width:12%;">Status</th>
                                    <th style="width:14%;">Hasil</th>
                                    <th style="width:14%;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($imports as $imp)
                                    <tr>
                                        <td class="text-muted small">{{ $imp->created_at->format('d/m/Y H:i') }}</td>
                                        <td>
                                            <span class="doc-badge" style="background:#6366f1;">
                                                {{ ucfirst($imp->module) }}
                                            </span>
                                        </td>
                                        <td class="text-truncate" style="max-width:160px;">
                                            {{ $imp->file_name }}
                                        </td>
                                        <td>
                                            <span class="status-badge status-{{ str_replace('_', '-', $imp->status) }}">
                                                {{ ucfirst(str_replace('_', ' ', $imp->status)) }}
                                            </span>
                                        </td>
                                        <td class="small">
                                            <span class="text-success">{{ $imp->success_rows }}</span> /
                                            <span class="text-muted">{{ $imp->total_rows }}</span>
                                            @if ($imp->failed_rows > 0)
                                                <br><span class="text-danger">{{ $imp->failed_rows }} gagal</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('cbt.documents.import_detail', $import) }}" class="btn btn-sm btn-outline-secondary px-2">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $imports->links() }}
                @else
                    <div class="empty-state p-4">
                        <i class="bi bi-inbox fs-1 opacity-25"></i>
                        <p class="mt-2 mb-0">Belum ada riwayat impor.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Export History -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="font-bold text-slate-800 mb-0"><i class="bi bi-download me-2"></i>Riwayat Ekspor</h6>
            </div>
            <div class="card-body p-0">
                @if ($exports->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover doc-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width:20%;">Tanggal</th>
                                    <th style="width:18%;">Modul</th>
                                    <th style="width:12%;">Format</th>
                                    <th style="width:12%;">Status</th>
                                    <th style="width:26%;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($exports as $exp)
                                    <tr>
                                        <td class="text-muted small">{{ $exp->created_at->format('d/m/Y H:i') }}</td>
                                        <td>
                                            <span class="doc-badge" style="background:#6366f1;">
                                                {{ ucfirst(str_replace('_', ' ', $exp->module)) }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="doc-badge format-{{ $exp->format }}">
                                                {{ strtoupper($exp->format) }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-{{ str_replace('_', '-', $exp->status) }}">
                                                {{ ucfirst(str_replace('_', ' ', $exp->status)) }}
                                            </span>
                                        </td>
                                        <td>
                                            @if ($exp->status === 'completed' && $exp->file_path)
                                                <a href="{{ route('cbt.documents.download', $exp) }}" class="btn btn-sm btn-success px-3">
                                                    <i class="bi bi-download me-1"></i> Unduh
                                                </a>
                                            @else
                                                <button class="btn btn-sm btn-outline-secondary px-2" disabled>
                                                    <i class="bi bi-hourglass"></i>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $exports->links() }}
                @else
                    <div class="empty-state p-4">
                        <i class="bi bi-download fs-1 opacity-25"></i>
                        <p class="mt-2 mb-0">Belum ada riwayat ekspor.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Import Modal -->
<div class="modal" id="importModal" role="dialog" aria-modal="true" aria-labelledby="importModalTitle" tabindex="-1" x-show="$store.modals.open === '#importModal'" x-cloak x-transition.opacity :class="$store.modals.open === '#importModal' ? 'show' : ''" @click.self="$store.modals.hide()">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="importModalTitle"><i class="bi bi-cloud-arrow-up text-primary me-2"></i>Impor Data dari Excel</h5>
                <button type="button" class="btn-close" @click="$store.modals.hide()" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form action="{{ route('cbt.documents.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Modul Impor</label>
                        <select name="module" class="form-select" required>
                            @foreach ($importModules as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Pilih Berkas (.csv, .xls, .xlsx)</label>
                        <input type="file" name="file" class="form-control" accept=".csv,.xls,.xlsx" required>
                    </div>
                    <div class="form-text small text-slate-500">
                        Unduh template terlebih dahulu untuk memastikan format kolom sesuai.
                    </div>
                    <div class="modal-footer border-top-0 pt-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary" @click="$store.modals.hide()">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary fw-bold">
                            <i class="bi bi-cloud-arrow-up-fill me-1"></i> Proses Impor
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Export Modal -->
<div class="modal" id="exportModal" role="dialog" aria-modal="true" aria-labelledby="exportModalTitle" tabindex="-1" x-show="$store.modals.open === '#exportModal'" x-cloak x-transition.opacity :class="$store.modals.open === '#exportModal' ? 'show' : ''" @click.self="$store.modals.hide()">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="exportModalTitle"><i class="bi bi-cloud-arrow-down text-primary me-2"></i>Ekspor Data</h5>
                <button type="button" class="btn-close" @click="$store.modals.hide()" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form action="{{ route('cbt.documents.export') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Modul Ekspor</label>
                        <select name="module" class="form-select" required>
                            @foreach ($exportModules as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Format File</label>
                        <select name="format" class="form-select" required>
                            @foreach ($exportFormats as $fmt)
                                <option value="{{ $fmt }}">{{ strtoupper($fmt) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Filter (JSON opsional)</label>
                        <textarea name="filters" class="form-control" rows="3" placeholder='{"classroom_id": 1}'></textarea>
                        <div class="form-text small text-slate-500">Filter dalam format JSON, contoh: {"classroom_id": 1, "jenis": "akhir"}</div>
                    </div>
                    <div class="modal-footer border-top-0 pt-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary" @click="$store.modals.hide()">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary fw-bold">
                            <i class="bi bi-cloud-arrow-down-fill me-1"></i> Proses Ekspor
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
