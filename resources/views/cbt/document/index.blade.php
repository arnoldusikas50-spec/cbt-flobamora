@extends('layouts.cbt_admin')

@section('title', 'Manajemen Dokumen | Import & Export')
@section('page-title', 'Manajemen Dokumen')
@section('page-icon', 'ri-file-excel-2-fill')
@section('page-subtitle', 'Pusat pengelolaan berkas Excel dan Word untuk seluruh modul CBT')

@section('page-actions')
<div class="inline-flex items-center gap-2">
    <button type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-primary-700" @click="$store.modals.show('#importModal')">
        <i class="ri ri-upload-cloud-2-fill"></i>
        <span>Impor Data</span>
    </button>
    <button type="button" class="inline-flex items-center gap-1.5 rounded-lg border border-primary-600 bg-white px-3 py-1.5 text-xs font-bold text-primary-600 shadow-sm transition hover:bg-primary-50" @click="$store.modals.show('#exportModal')">
        <i class="ri ri-download-cloud-2-fill"></i>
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

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <!-- Import Statistics Cards -->
    <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 shadow-xs">
        <div class="flex items-center justify-between">
            <div>
                <h6 class="text-xs font-bold uppercase tracking-wider text-blue-600 mb-1">Total Impor</h6>
                <p class="text-2xl font-bold text-slate-800 mb-0">{{ $imports->total() }} <span class="text-xs font-normal text-slate-500">berkas</span></p>
            </div>
            <div class="text-blue-500 opacity-60"><i class="ri ri-upload-cloud-2-line text-3xl"></i></div>
        </div>
    </div>

    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 shadow-xs">
        <div class="flex items-center justify-between">
            <div>
                <h6 class="text-xs font-bold uppercase tracking-wider text-emerald-600 mb-1">Berhasil</h6>
                <p class="text-2xl font-bold text-emerald-700 mb-0">{{ $imports->sum('success_rows') }} <span class="text-xs font-normal text-slate-500">baris</span></p>
            </div>
            <div class="text-emerald-500 opacity-60"><i class="ri ri-checkbox-circle-line text-3xl"></i></div>
        </div>
    </div>

    <div class="rounded-xl border border-orange-200 bg-orange-50/70 p-4 shadow-xs">
        <div class="flex items-center justify-between">
            <div>
                <h6 class="text-xs font-bold uppercase tracking-wider text-orange-600 mb-1">Total Ekspor</h6>
                <p class="text-2xl font-bold text-slate-800 mb-0">{{ $exports->total() }} <span class="text-xs font-normal text-slate-500">berkas</span></p>
            </div>
            <div class="text-orange-500 opacity-60"><i class="ri ri-download-cloud-2-line text-3xl"></i></div>
        </div>
    </div>

    <div class="rounded-xl border border-purple-200 bg-purple-50/70 p-4 shadow-xs">
        <div class="flex items-center justify-between">
            <div>
                <h6 class="text-xs font-bold uppercase tracking-wider text-purple-600 mb-1">Template</h6>
                <p class="text-2xl font-bold text-slate-800 mb-0">{{ count($templates) }} <span class="text-xs font-normal text-slate-500">file</span></p>
            </div>
            <div class="text-purple-500 opacity-60"><i class="ri ri-file-word-2-line text-3xl"></i></div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
    <!-- Import History -->
    <div class="rounded-xl border border-line bg-surface shadow-card overflow-hidden">
        <div class="border-b border-line px-4 py-3 bg-surface">
            <h6 class="font-bold text-sm text-ink-strong flex items-center gap-2">
                <i class="ri ri-history-line text-primary-600"></i> Riwayat Impor
            </h6>
        </div>
        <div>
            @if ($imports->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700 divide-y divide-slate-200">
                        <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2.5" style="width:20%;">Tanggal</th>
                                <th class="px-3 py-2.5" style="width:18%;">Modul</th>
                                <th class="px-3 py-2.5" style="width:22%;">Berkas</th>
                                <th class="px-3 py-2.5" style="width:12%;">Status</th>
                                <th class="px-3 py-2.5" style="width:14%;">Hasil</th>
                                <th class="px-3 py-2.5" style="width:14%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($imports as $imp)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-3 py-2 text-slate-500">{{ $imp->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-3 py-2">
                                        <span class="inline-flex items-center rounded-md bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700">
                                            {{ ucfirst($imp->module) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 font-medium text-slate-800 truncate max-w-[140px]" title="{{ $imp->file_name }}">
                                        {{ $imp->file_name }}
                                    </td>
                                    <td class="px-3 py-2">
                                        <span class="status-badge status-{{ str_replace('_', '-', $imp->status) }}">
                                            {{ ucfirst(str_replace('_', ' ', $imp->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2">
                                        <span class="text-emerald-600 font-semibold">{{ $imp->success_rows }}</span> /
                                        <span class="text-slate-500">{{ $imp->total_rows }}</span>
                                        @if ($imp->failed_rows > 0)
                                            <br><span class="text-rose-600 font-semibold">{{ $imp->failed_rows }} gagal</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">
                                        <a href="{{ route('cbt.documents.import_detail', $imp) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white p-1 text-slate-600 hover:bg-slate-50 transition" title="Lihat detail">
                                            <i class="ri ri-eye-line"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-t border-slate-100">
                    {{ $imports->links() }}
                </div>
            @else
                <div class="flex flex-col items-center justify-center gap-2 px-6 py-12 text-center text-ink-muted [&_i]:mb-2 [&_i]:text-[2.5rem] [&_i]:opacity-40 p-8 text-center text-slate-400">
                    <i class="ri ri-inbox-line text-4xl opacity-40 mb-2 block"></i>
                    <p class="mb-0 text-sm">Belum ada riwayat impor.</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Export History -->
    <div class="rounded-xl border border-line bg-surface shadow-card overflow-hidden">
        <div class="border-b border-line px-4 py-3 bg-surface">
            <h6 class="font-bold text-sm text-ink-strong flex items-center gap-2">
                <i class="ri ri-download-line text-primary-600"></i> Riwayat Ekspor
            </h6>
        </div>
        <div>
            @if ($exports->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700 divide-y divide-slate-200">
                        <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2.5" style="width:20%;">Tanggal</th>
                                <th class="px-3 py-2.5" style="width:18%;">Modul</th>
                                <th class="px-3 py-2.5" style="width:12%;">Format</th>
                                <th class="px-3 py-2.5" style="width:12%;">Status</th>
                                <th class="px-3 py-2.5" style="width:26%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($exports as $exp)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-3 py-2 text-slate-500">{{ $exp->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-3 py-2">
                                        <span class="inline-flex items-center rounded-md bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700">
                                            {{ ucfirst(str_replace('_', ' ', $exp->module)) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2">
                                        <span class="doc-badge format-{{ $exp->format }}">
                                            {{ strtoupper($exp->format) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2">
                                        <span class="status-badge status-{{ str_replace('_', '-', $exp->status) }}">
                                            {{ ucfirst(str_replace('_', ' ', $exp->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2">
                                        @if ($exp->status === 'completed' && $exp->file_path)
                                            <a href="{{ route('cbt.documents.download', $exp) }}" class="inline-flex items-center gap-1 rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 transition">
                                                <i class="ri ri-download-line"></i> Unduh
                                            </a>
                                        @else
                                            <button class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-400 cursor-not-allowed" disabled>
                                                <i class="ri ri-timer-line"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-t border-slate-100">
                    {{ $exports->links() }}
                </div>
            @else
                <div class="flex flex-col items-center justify-center gap-2 px-6 py-12 text-center text-ink-muted [&_i]:mb-2 [&_i]:text-[2.5rem] [&_i]:opacity-40 p-8 text-center text-slate-400">
                    <i class="ri ri-download-line text-4xl opacity-40 mb-2 block"></i>
                    <p class="mb-0 text-sm">Belum ada riwayat ekspor.</p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Import Modal using Admin Modal Component -->
<x-admin::modal id="importModal" title="Impor Data dari Excel" headerIcon="ri-upload-cloud-2-line" size="modal-lg">
    <form action="{{ route('cbt.documents.import') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
        @csrf
        <div>
            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Modul Impor</label>
            <select name="module" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" required>
                @foreach ($importModules as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Pilih Berkas (.csv, .xls, .xlsx)</label>
            <input type="file" name="file" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm shadow-sm transition file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100" accept=".csv,.xls,.xlsx" required>
        </div>
        <div class="text-xs text-slate-500">
            Unduh template terlebih dahulu untuk memastikan format kolom sesuai.
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
            <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50" @click="$store.modals.hide()">Batal</button>
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-primary-700">
                <i class="ri ri-upload-cloud-2-fill"></i> Proses Impor
            </button>
        </div>
    </form>
</x-admin::modal>

<!-- Export Modal using Admin Modal Component -->
<x-admin::modal id="exportModal" title="Ekspor Data" headerIcon="ri-download-cloud-2-line" size="modal-lg">
    <form action="{{ route('cbt.documents.export') }}" method="POST" class="space-y-3">
        @csrf
        <div>
            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Modul Ekspor</label>
            <select name="module" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" required>
                @foreach ($exportModules as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Format File</label>
            <select name="format" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" required>
                @foreach ($exportFormats as $fmt)
                    <option value="{{ $fmt }}">{{ strtoupper($fmt) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Filter (JSON opsional)</label>
            <textarea name="filters" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" rows="3" placeholder='{"classroom_id": 1}'></textarea>
            <div class="text-xs text-slate-400 mt-1">Filter dalam format JSON, contoh: {"classroom_id": 1, "jenis": "akhir"}</div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
            <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50" @click="$store.modals.hide()">Batal</button>
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-primary-700">
                <i class="ri ri-download-cloud-2-fill"></i> Proses Ekspor
            </button>
        </div>
    </form>
</x-admin::modal>

@endsection
