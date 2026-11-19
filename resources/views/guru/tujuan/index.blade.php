@extends('layouts.cbt_admin')

@section('title', 'Tujuan Pembelajaran (TP)')
@section('page-title', 'Tujuan Pembelajaran (TP)')
@section('page-icon', 'bi-bullseye')

@section('page-subtitle')
    <i class="bi bi-calendar3 me-1"></i>{{ $activeYear?->year ?? ($periode['tahun'] ?? '-') }} &mdash; Semester {{ $activeSemester?->semester ?? ($periode['semester'] ?? '-') }}
@endsection

@if($isAdmin || $isPanitia)
@section('page-actions')
    <div class="input-group input-group-sm" style="max-width: 260px;">
        <span class="input-group-text bg-light text-primary border-slate-300"><i class="bi bi-person-workspace"></i></span>
        <select class="form-select shadow-none border-slate-300" id="id_guru_monitor" aria-label="Pantau guru" onchange="changeGuru(this.value)">
            <option value="">-- Pilih Guru --</option>
            @foreach ($gurus as $g)
                <option value="{{ $g->id }}" {{ (isset($idGuruSelected) && (int)$idGuruSelected === (int)$g->id) ? 'selected' : '' }}>
                    {{ $g->name }}
                </option>
            @endforeach
        </select>
    </div>
@endsection
@endif

@section('styles')
<style>
/* ============================================================
   TUJUAN PEMBELAJARAN â€” UI/UX Enhancements
   ============================================================ */

/* Sticky thead */
#tpTable thead th {
    position: sticky;
    top: 0;
    z-index: 5;
    background: #f8fafc;
    box-shadow: inset 0 -2px 0 #e2e8f0;
}
.card-body .table-responsive {
    max-height: 62vh;
    overflow-y: auto;
}

/* Mobile table scroll */
.tp-table-wrap {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

/* Filter chips â€” badges for active filters with remove */
.tp-filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.72rem;
    font-weight: 600;
    color: #1e293b;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    padding: 0.15rem 0.6rem 0.15rem 0.35rem;
    margin: 0.2rem 0.3rem 0.2rem 0;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.tp-filter-chip:hover {
    background: #e0e7ff;
    border-color: #c7d2fe;
    color: #3730a3;
}
.tp-filter-chip-remove {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #64748b;
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.65rem;
    line-height: 1;
    cursor: pointer;
    transition: background 0.15s;
}
.tp-filter-chip-remove:hover { background: #ef4444; }

/* Toast notification system */
#tp-toast-container {
    position: fixed;
    top: 1.5rem;
    right: 1.5rem;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    pointer-events: none;
}
.tp-toast {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.85rem 1rem;
    border-radius: 10px;
    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1);
    min-width: 300px;
    max-width: 450px;
    animation: tpSlideIn 0.3s ease-out, tpSlideOut 0.3s ease-in 2.7s forwards;
    pointer-events: auto;
    font-size: 0.85rem;
}
.tp-toast-info { background: #dbeafe; border-left: 4px solid #2563eb; color: #1e3a8a; }
.tp-toast-success { background: #dcfce7; border-left: 4px solid #16a34a; color: #14532d; }
.tp-toast-warning { background: #fef3c7; border-left: 4px solid #d97706; color: #92400e; }
.tp-toast-error { background: #fee2e2; border-left: 4px solid #dc2626; color: #991b1b; }
.tp-toast-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.85rem;
    flex: none;
}
.tp-toast-info .tp-toast-icon { background: #bfdbfe; color: #2563eb; }
.tp-toast-success .tp-toast-icon { background: #bbf7d0; color: #16a34a; }
.tp-toast-warning .tp-toast-icon { background: #fde68a; color: #d97706; }
.tp-toast-error .tp-toast-icon { background: #fecaca; color: #dc2626; }
.tp-toast-msg { font-weight: 600; }
.tp-toast-close {
    background: none;
    border: 0;
    cursor: pointer;
    padding: 0.2rem;
    margin-left: auto;
    opacity: 0.6;
    transition: opacity 0.15s;
}
.tp-toast-close:hover { opacity: 1; }

@keyframes tpSlideIn {
    from { transform: translateX(120%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
@keyframes tpSlideOut {
    to { transform: translateX(120%); opacity: 0; }

/* Empty state enhancements */
.tp-empty-illustration {
    width: 96px; height: 96px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
}
.tp-empty-actions .btn {
    font-size: 0.85rem;
    padding: 0.5rem 1rem;
}

/* Keyboard shortcut hint */
.tp-kbd-hint {
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    padding: 0.1rem 0.4rem;
    font-size: 0.7rem;
    color: #475569;
    font-family: ui-monospace, SFMono-Regular, monospace;
}
.tp-kbd-hint kbd {
    background: #e2e8f0;
    border-radius: 3px;
    padding: 0.05rem 0.25rem;
    font-size: 0.65rem;
    font-weight: 700;
}

/* Dirty form indicator */
.dirty-indicator {
    position: absolute;
    top: -8px; right: -8px;
    width: 16px; height: 16px;
    background: #f59e0b;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.6rem;
    color: #fff;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
}

/* Enhanced modal close with dirty warning support */
.modal-content .tp-dirty-badge {
    position: absolute;
    top: 1rem; right: 1rem;
    font-size: 0.7rem;
    background: #f59e0b;
    color: #fff;
    padding: 0.2rem 0.5rem;
    border-radius: 999px;
    animation: tpPulse 2s infinite;
}
@keyframes tpPulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.6; }
}

/* Keyboard shortcut help modal */
.tp-shortcut-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 0.75rem;
}
.tp-shortcut-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0.75rem;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 0.85rem;
}
.tp-shortcut-item .tp-kbd-hint { font-size: 0.65rem; }

/* Row status visual indicators */
.tp-row[data-status="nonaktif"] {
    opacity: 0.7;
    filter: grayscale(0.3);
}
.tp-row.locked {
    position: relative;
}
.tp-row.locked::after {
    content: "ðŸ”’";
    position: absolute;
    top: 0.5rem; right: 0.5rem;
    font-size: 0.9rem;
    opacity: 0.5;
}

/* Action button group */
.tp-btn-action-group {
    display: flex;
    gap: 0.2rem;
    justify-content: center;
}
.tp-btn-action {
    width: 34px; height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    border: 1px solid transparent;
    background: #f1f5f9;
    color: #64748b;
    cursor: pointer;
    transition: all 0.15s;
    font-size: 0.85rem;
}
.tp-btn-action:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
}
.tp-btn-action-magic:hover { background: #dbeafe; color: #2563eb; border-color: #bfdbfe; }
.tp-btn-action-edit:hover { background: #dcfce7; color: #16a34a; border-color: #bbf7d0; }
.tp-btn-action-delete:hover { background: #fee2e2; color: #dc2626; border-color: #fecaca; }
.tp-btn-action.opacity-50 { opacity: 0.5; cursor: not-allowed; }

/* Filter bar enhancements */
.tp-filter-bar .form-select {
    background: #fff;
}
.tp-filter-bar input::placeholder { color: #94a3b8; }

/* Bulk actions slide-in */
@keyframes tpSlideDown {
    from { transform: translateY(-10px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
#bulk-actions {
    animation: tpSlideDown 0.2s ease-out;
}
</style>

/* Status switch tunggal: satu kontrol jelas */
.tp-switch {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    cursor: pointer;
    user-select: none;
    border: 0;
    background: transparent;
    padding: 0.25rem 0.2rem;
    border-radius: 999px;
}
.tp-switch:focus-visible {
    outline: 2px solid #4f46e5;
    outline-offset: 2px;
}
.tp-switch .track {
    position: relative;
    width: 44px;
    height: 24px;
    border-radius: 999px;
    background: #cbd5e1;
    transition: background 0.2s ease;
    flex: none;
}
.tp-switch .track::after {
    content: "";
    position: absolute;
    top: 3px;
    left: 3px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 3px rgba(0,0,0,0.25);
    transition: transform 0.2s ease;
}
.tp-switch[aria-checked="true"] .track { background: linear-gradient(135deg, #22c55e, #16a34a); }
.tp-switch[aria-checked="true"] .track::after { transform: translateX(20px); }
.tp-switch .lbl { font-size: 0.75rem; font-weight: 600; color: #475569; min-width: 58px; text-align: left; }
.tp-switch[aria-checked="true"] .lbl { color: #15803d; }
.tp-switch.is-locked { cursor: not-allowed; opacity: 0.65; }
.tp-switch.is-busy { pointer-events: none; opacity: 0.6; }

/* Rumusan panjang: clamp 3 baris, klik untuk bentang */
.tp-text {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    cursor: pointer;
}
.tp-row.expanded .tp-text {
    -webkit-line-clamp: unset;
    display: block;
}
.tp-more {
    font-size: 0.72rem;
    font-weight: 600;
    color: #4f46e5;
    background: none;
    border: 0;
    padding: 0;
    margin-top: 2px;
}
.tp-more:hover { text-decoration: underline; }

/* Baris terpilih */
.tp-row.row-selected { background-color: #eef2ff !important; }
.tp-row.row-selected:hover { background-color: #e0e7ff !important; }

/* Strip ringkasan per mapel */
#tp-stats-strip { scrollbar-width: thin; }
.tp-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    white-space: nowrap;
    font-size: 0.75rem;
    font-weight: 600;
    color: #475569;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    padding: 0.25rem 0.7rem;
    transition: all 0.15s ease;
    cursor: pointer;
}
.tp-chip:hover { background: #e0e7ff; border-color: #c7d2fe; color: #3730a3; }
.tp-chip.active { background: #4f46e5; border-color: #4f46e5; color: #fff; }
.tp-chip-n {
    font-size: 0.7rem;
    font-weight: 700;
    background: rgba(0,0,0,0.08);
    border-radius: 999px;
    padding: 0 0.45rem;
    line-height: 1.5;
}
.tp-chip.active .tp-chip-n { background: rgba(255,255,255,0.25); }

/* Header sortir */
.th-sort { cursor: pointer; user-select: none; }
.th-sort:hover { color: #4f46e5 !important; }
.sort-ind { font-size: 0.7rem; color: #4f46e5; margin-left: 2px; }

/* Salin rumusan */
.tp-copy {
    font-size: 0.72rem;
    font-weight: 600;
    color: #64748b;
    background: none;
    border: 0;
    padding: 0 2px;
    opacity: 0;
    transition: opacity 0.15s ease;
}
.tp-row:hover .tp-copy, .tp-row:focus-within .tp-copy { opacity: 1; }
.tp-copy:hover { color: #4f46e5; }
@media (hover: none) { .tp-copy { opacity: 1; } }

.kko-pick { font-size: 0.72rem; padding: 0.15rem 0.7rem; }

/* Pagination Custom Styles */
#tp-pagination-nav .page-link {
    border-radius: 8px !important;
    padding: 0.3rem 0.65rem;
    font-size: 0.825rem;
    font-weight: 600;
    color: #4f46e5;
    background-color: #ffffff;
    border: 1px solid #e2e8f0;
    transition: all 0.15s ease-in-out;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    text-decoration: none;
}
#tp-pagination-nav .page-link:hover:not(.disabled) {
    background-color: #eef2ff;
    border-color: #c7d2fe;
    color: #3730a3;
}
#tp-pagination-nav .page-item.active .page-link {
    background-color: #4f46e5 !important;
    border-color: #4f46e5 !important;
    color: #ffffff !important;
    box-shadow: 0 2px 6px rgba(79, 70, 229, 0.3);
}
#tp-pagination-nav .page-item.disabled .page-link {
    color: #94a3b8;
    background-color: #f8fafc;
    border-color: #e2e8f0;
    pointer-events: none;
}

#tpTable th {
    font-size: 0.78rem;
    letter-spacing: 0.3px;
    text-transform: uppercase;
}
.tp-row:hover {
    background-color: #f8fafc !important;
}
</style>
@endsection

@section('content')
@php
    $mapelSelected = request('mapel_id') ?: request('mapel');
    $tingkatSelected = request('tingkat');
    $semesterSelected = request('semester');
    $statusSelected = request('status');

    $exportParams = [];
    if ($idGuruSelected > 0) $exportParams['id_guru'] = $idGuruSelected;
    if ($mapelSelected) $exportParams['mapel_id'] = $mapelSelected;
    if (!empty($tingkatSelected)) $exportParams['tingkat'] = $tingkatSelected;
    if (!empty($statusSelected)) $exportParams['status'] = $statusSelected;
    if (!empty($semesterSelected)) $exportParams['semester'] = $semesterSelected;
    $exportQs = $exportParams ? '?' . http_build_query($exportParams) : '';
@endphp

<!-- Main Card Container -->
<div class="card card-default my-shadow mb-4 border-0 rounded-3 overflow-hidden shadow-sm">
    <div class="card-header bg-white border-bottom py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="d-flex align-items-center">
                    <span class="rounded-circle bg-primary bg-opacity-10 text-primary p-2 me-2 d-inline-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="bi bi-journal-plus fs-5"></i>
                    </span>
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">Data Tujuan Pembelajaran</h5>
                        <small class="text-muted">Rumuskan TP yang terukur sesuai pembelajaran mendalam</small>
                    </div>
                </div>

                <!-- Bulk Actions Toolbar (Muncul saat ada checkbox terpilih) -->
                <div id="bulk-actions" class="d-none ms-sm-3 d-flex align-items-center gap-2 p-1 bg-light border rounded-pill px-3 animate__animated animate__fadeIn">
                    <span class="small fw-semibold text-muted me-1">
                        <span id="count-checked" class="text-primary fw-bold">0</span> dipilih:
                    </span>
                    <button type="button" class="btn btn-sm btn-success rounded-pill px-2.5 py-1 text-nowrap" onclick="bulkToggleStatus('aktif')" title="Aktifkan TP Terpilih">
                        <i class="bi bi-check-circle me-1"></i>Aktifkan
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-2.5 py-1 text-nowrap" onclick="bulkToggleStatus('nonaktif')" title="Nonaktifkan TP Terpilih">
                        <i class="bi bi-x-circle me-1"></i>Nonaktifkan
                    </button>
                    <button id="btn-bulk-delete" type="button" class="btn btn-sm btn-danger rounded-pill px-2.5 py-1 text-nowrap" onclick="bulkDelete()" title="Hapus TP Terpilih">
                        <i class="bi bi-trash me-1"></i>Hapus
                    </button>
                    <button type="button" class="btn btn-sm btn-link text-muted text-decoration-none px-1 text-nowrap" onclick="clearTpSelection()" title="Batalkan pilihan">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="d-flex flex-wrap gap-2 align-items-center ms-auto">
                <!-- Dropdown Ekspor & Impor -->
                <div class="dropdown position-relative" x-data="{ open: false }">
                    <button class="btn btn-sm btn-outline-secondary rounded-pill px-3 dropdown-toggle d-inline-flex align-items-center gap-1 shadow-xs" type="button" @click="open = !open" @click.outside="open = false" :aria-expanded="open.toString()">
                        <i class="bi bi-arrow-down-up me-1"></i>Ekspor / Impor
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 py-2" :class="{ 'show': open }" x-show="open" style="display: none; font-size: 0.85rem;">
                        <li><h6 class="dropdown-header text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Ekspor Data</h6></li>
                        <li>
                            <a class="dropdown-item py-1.5" href="{{ route('cbt.guru.tujuan.export_pdf') }}{{ $exportQs }}" target="_blank">
                                <i class="bi bi-file-earmark-pdf text-danger me-2"></i>Ekspor Dokumen PDF
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-1.5" href="{{ route('cbt.guru.tujuan.export') }}{{ $exportQs }}" target="_blank">
                                <i class="bi bi-file-earmark-excel text-success me-2"></i>Ekspor File CSV / Excel
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li><h6 class="dropdown-header text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Impor &amp; Template</h6></li>
                        <li>
                            <a class="dropdown-item py-1.5" href="javascript:void(0)" onclick="openImportModal()">
                                <i class="bi bi-upload text-primary me-2"></i>Impor TP dari CSV / Excel
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-1.5" href="{{ route('cbt.guru.tujuan.template') }}">
                                <i class="bi bi-download text-muted me-2"></i>Unduh Format Template CSV
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Salin TP -->
                <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 d-inline-flex align-items-center shadow-xs" onclick="openCopyModal()" title="Salin TP dari Semester Lain">
                    <i class="bi bi-copy me-1.5"></i>Salin TP
                </button>

                <!-- Tambah Massal -->
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 d-inline-flex align-items-center shadow-xs" onclick="openBatchModal()" title="Tambah TP Massal">
                    <i class="bi bi-list-columns me-1.5"></i>Tambah Massal
                </button>

                <!-- Tambah TP Utama -->
                <button type="button" class="btn btn-sm btn-primary fw-bold rounded-pill px-3.5 shadow-sm d-inline-flex align-items-center" onclick="modalAdd()" id="btn-tambah-tp">
                    <i class="bi bi-plus-lg me-1.5"></i>Tambah TP
                </button>
            </div>
        </div>
    </div>

    <!-- Filter Toolbar & Live Search -->
    <div class="border-bottom bg-light bg-opacity-75 px-3 py-2.5">
        <form action="{{ route('cbt.guru.tujuan.index') }}" method="get" id="filter-form" class="row g-2 align-items-center">
            @if ($isAdmin || $isPanitia)
            <div class="col-auto">
                <select name="id_guru" id="filter-guru" aria-label="Filter guru" class="form-select form-select-sm border-primary-subtle shadow-none rounded-3" onchange="this.form.submit()" style="min-width:180px;">
                    <option value="">â€” Semua Guru â€”</option>
                    @foreach ($gurus as $g)
                        <option value="{{ $g->id }}" {{ ((int)$idGuruSelected === (int)$g->id) ? 'selected' : '' }}>{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="col-auto">
                <select name="mapel_id" id="filter-mapel" aria-label="Filter mata pelajaran" class="form-select form-select-sm shadow-none rounded-3" onchange="this.form.submit()" style="min-width:160px;">
                    <option value="">â€” Semua Mapel â€”</option>
                    @foreach ($subjects as $sub)
                        <option value="{{ $sub->id }}" {{ (string)$mapelSelected === (string)$sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-auto">
                <select name="tingkat" id="filter-tingkat" aria-label="Filter kelas" class="form-select form-select-sm shadow-none rounded-3" onchange="this.form.submit()" style="min-width:110px;">
                    <option value="">â€” Semua Kelas â€”</option>
                    @foreach ($tingkatList as $t)
                        <option value="{{ $t }}" {{ (string)$tingkatSelected === (string)$t ? 'selected' : '' }}>Kls {{ $t }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-auto">
                <select name="semester" id="filter-semester" aria-label="Filter semester" class="form-select form-select-sm shadow-none rounded-3" onchange="this.form.submit()" style="min-width:125px;">
                    <option value="">â€” Semua Semester â€”</option>
                    @foreach ($semesters as $s)
                        <option value="{{ $s->id }}" {{ (string)$semesterSelected === (string)$s->id ? 'selected' : '' }}>
                            {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-auto">
                <select name="status" id="filter-status" aria-label="Filter status" class="form-select form-select-sm shadow-none rounded-3" onchange="this.form.submit()" style="min-width:110px;">
                    <option value="">â€” Status â€”</option>
                    <option value="aktif" {{ $statusSelected === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ $statusSelected === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <!-- Live Search Input -->
            <div class="col-auto">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 rounded-start-3"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="live-search-tp" aria-label="Cari tujuan pembelajaran" class="form-control form-control-sm border-start-0 border-end-0 shadow-none" placeholder="Cari TP, kode, mapel... ( / )" oninput="onLiveSearchInput()" style="min-width:180px;" autocomplete="off">
                    <button class="btn btn-outline-secondary bg-white border-start-0 text-muted rounded-end-3 d-none" type="button" id="btn-clear-search" onclick="clearLiveSearch()" title="Hapus pencarian (Esc)">
                        <i class="bi bi-x-circle-fill"></i>
                    </button>
                </div>
            </div>

            @php
                $hasActiveFilter = (!empty($mapelSelected) || !empty($tingkatSelected) || ($semesterSelected !== '' && $semesterSelected !== null) || !empty($statusSelected) || (!empty($idGuruSelected) && ($isAdmin || $isPanitia)));
            @endphp
            @if ($hasActiveFilter)
            <div class="col-auto">
                <a href="{{ route('cbt.guru.tujuan.index', ($isAdmin || $isPanitia) && $idGuruSelected > 0 ? ['id_guru' => $idGuruSelected] : []) }}" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 d-inline-flex align-items-center" title="Reset Semua Filter">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                </a>
            </div>
            @endif
            
            <div class="col-auto ms-auto d-flex align-items-center gap-2">
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-semibold" style="font-size: 0.8rem;" id="filterActiveBadge">
                    <i class="bi bi-filter-circle-fill me-1"></i><span id="tp-count-badge">{{ $tujuanList->total() }}</span> TP Ditemukan
                </span>
            </div>
        </form>
    </div>

    @if (!empty($stats))
    <!-- Strip ringkasan: sebaran TP per mapel + filter cepat -->
    <div class="px-3 py-2 border-bottom bg-white d-flex align-items-center gap-2 overflow-auto" id="tp-stats-strip">
        <small class="text-muted fw-semibold text-nowrap"><i class="bi bi-pie-chart me-1"></i>Ringkasan:</small>
        <button type="button" class="tp-chip {{ empty($mapelSelected) ? 'active' : '' }}" onclick="filterByMapel('')" title="Tampilkan semua mapel">
            Semua <span class="tp-chip-n">{{ $tujuanList->total() }}</span>
        </button>
        @foreach ($stats as $mid => $s)
            <button type="button" class="tp-chip {{ ((string)$mapelSelected === (string)$mid) ? 'active' : '' }}" onclick="filterByMapel('{{ $mid }}')" title="Tampilkan TP {{ $s['nama'] }}">
                {{ $s['nama'] }} <span class="tp-chip-n">{{ $s['count'] }}</span>
            </button>
        @endforeach
    </div>
    @endif

    <div class="card-body p-0">
        <div class="table-responsive mb-0 p-0 border-0">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;" id="tpTable">
            <thead>
                <tr class="table-light text-nowrap" style="border-bottom: 2px solid #e2e8f0;">
                    <th width="40" class="text-center py-3">
                        <input type="checkbox" class="form-check-input" id="check-all" title="Pilih semua di halaman ini">
                    </th>
                    <th width="5%" class="text-center fw-bold text-secondary">No</th>
                    <th width="14%" class="fw-bold text-secondary th-sort" onclick="toggleTpSort('nama')" title="Klik untuk mengurutkan berdasar mapel">Mata Pelajaran<span class="sort-ind" id="sort-ind-nama"></span></th>
                    <th width="9%" class="fw-bold text-secondary">Kelas</th>
                    <th width="9%" class="fw-bold text-secondary th-sort" onclick="toggleTpSort('kode')" title="Klik untuk mengurutkan berdasar kode">Kode TP<span class="sort-ind" id="sort-ind-kode"></span></th>
                    <th class="fw-bold text-secondary">Rumusan Tujuan Pembelajaran</th>
                    <th width="10%" class="text-center fw-bold text-secondary">Status</th>
                    <th width="12%" class="text-center fw-bold text-secondary">Aksi</th>
                </tr>
            </thead>
            <tbody id="tpTableBody">
                @if ($tujuanList->isEmpty())
                    <tr id="tp-empty-initial">
                        <td colspan="8" class="text-center text-muted py-5">
                            <div class="d-flex flex-column align-items-center">
                                <div class="rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px; background: linear-gradient(135deg, #e0e7ff, #c7d2fe);">
                                    <i class="bi bi-clipboard-x text-primary" style="font-size: 2rem;"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">
                                    @if($idGuruSelected === 0 && ($isAdmin || $isPanitia))
                                        Belum ada guru yang dipilih
                                    @else
                                        Belum ada data Tujuan Pembelajaran
                                    @endif
                                </h6>
                                <p class="text-muted small mb-3 mx-auto" style="max-width: 380px;">
                                    @if($idGuruSelected === 0 && ($isAdmin || $isPanitia))
                                        Pilih salah satu guru pada bilah pemantauan guru di kanan atas untuk mengelola data Tujuan Pembelajarannya.
                                    @else
                                        Rumuskan TP yang terukur: diawali kata kerja operasional + konten/materi yang jelas, sesuai pembelajaran mendalam (berkesadaran, bermakna, menggembirakan).
                                    @endif
                                </p>
                                @if(!($idGuruSelected === 0 && ($isAdmin || $isPanitia)))
                                <div class="d-flex gap-2">
                                    <button onclick="modalAdd()" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                        <i class="bi bi-plus-lg me-1"></i>Tambah Manual
                                    </button>
                                </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @else
                    @foreach ($tujuanList as $i => $tp)
                        @php
                            $isActive = (bool) $tp->is_active;
                            $isUsed = ((int)($tp->kartu_soal_items_count ?? 0) > 0 || (int)($tp->questions_count ?? 0) > 0);
                            $mapelNama = $tp->subject?->name ?? 'Umum';
                            $searchHaystack = mb_strtolower(($tp->kode ?? '') . ' ' . $tp->deskripsi . ' ' . ($tp->materi_pokok ?? '') . ' ' . $mapelNama);
                        @endphp
                        <tr class="tp-row {{ $isUsed ? 'bg-light bg-opacity-25' : '' }}"
                            data-id="{{ $tp->id }}"
                            data-mapel="{{ $tp->mapel_id }}"
                            data-tingkat="{{ $tp->tingkat }}"
                            data-status="{{ $isActive ? 'aktif' : 'nonaktif' }}"
                            data-nama="{{ e(mb_strtolower($mapelNama)) }}"
                            data-kode="{{ e(mb_strtolower($tp->kode ?? '')) }}"
                            data-search="{{ e($searchHaystack) }}">
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input check-item" value="{{ $tp->id }}" {{ $isUsed ? 'data-used="1" title="Sudah digunakan di Kartu Soal / Bank Soal"' : '' }}>
                            </td>
                            <td class="text-center fw-semibold text-muted font-monospace tp-num">{{ $i + 1 }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $mapelNama }}</div>
                                @if (!empty($tp->materi_pokok))
                                    <small class="text-muted d-block text-truncate" style="max-width: 170px;" title="{{ $tp->materi_pokok }}">
                                        <i class="bi bi-tag me-1"></i>{{ $tp->materi_pokok }}
                                    </small>
                                @endif
                            </td>
                            <td>
                                @if ($tp->tingkat)
                                    <span class="badge bg-light text-dark border rounded-pill" style="font-size: 0.7rem;">Kls {{ $tp->tingkat }}</span>
                                @else
                                    <span class="text-muted" style="font-size: 0.75rem;">â€”</span>
                                @endif
                                @if ($tp->fase)
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle rounded-pill" style="font-size: 0.65rem;">{{ $tp->fase }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1 font-monospace" style="font-size: 0.75rem;">{{ $tp->kode ?: '-' }}</span>
                                @if ($tp->level_kognitif)
                                    <span class="badge bg-warning bg-opacity-10 text-warning-emphasis border border-warning-subtle rounded-pill" style="font-size: 0.65rem;">{{ $tp->level_kognitif }}</span>
                                @endif
                            </td>
                            <td class="small">
                                <div class="fw-medium text-dark tp-text" style="line-height: 1.45;" onclick="this.closest('tr').classList.toggle('expanded');syncMoreLabel(this)" title="Klik untuk membentangkan/menciutkan">
                                    @if ($isUsed)
                                        <i class="bi bi-link-45deg text-info me-1" title="Terdapat di Kartu Soal / Bank Soal (masih bisa diedit)"></i>
                                    @endif
                                    {{ $tp->deskripsi }}
                                </div>
                                <div class="d-flex align-items-center gap-2 mt-1">
                                    <button type="button" class="tp-more d-none" onclick="this.closest('tr').classList.toggle('expanded');syncMoreLabel(this.closest('tr').querySelector('.tp-text'))">Selengkapnya</button>
                                    <button type="button" class="tp-copy" onclick="copyTpText(this)" title="Salin rumusan TP" aria-label="Salin rumusan TP"><i class="bi bi-clipboard"></i></button>
                                </div>
                            </td>
                            <td class="text-center">
                                @if ($isUsed && $isActive)
                                    <button type="button" class="tp-switch is-locked" aria-checked="true" aria-disabled="true" title="Terkunci: sudah digunakan di Kartu Soal / Bank Soal" onclick="Swal.fire('Informasi', 'TP yang sudah digunakan di Kartu Soal / Bank Soal tidak dapat dinonaktifkan.', 'info')">
                                        <span class="track"></span><span class="lbl">Aktif</span>
                                    </button>
                                @else
                                    <button type="button" class="tp-switch" role="switch" aria-checked="{{ $isActive ? 'true' : 'false' }}" aria-label="Ubah status TP {{ $tp->kode ?: $tp->id }}" title="{{ $isActive ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan' }}" onclick="toggleStatusSwitch(this, {{ $tp->id }})">
                                        <span class="track"></span><span class="lbl">{{ $isActive ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="tp-btn-action-group justify-content-center">
                                    <button type="button" onclick="duplicateTp({{ $tp->id }})" class="btn tp-btn-action tp-btn-action-magic" title="Duplikat TP" aria-label="Duplikat TP {{ $tp->kode ?: $tp->id }}">
                                        <i class="bi bi-files"></i>
                                    </button>

                                    <button type="button" onclick='editTp(@json($tp))' class="btn tp-btn-action tp-btn-action-edit" title="Edit TP" aria-label="Edit TP {{ $tp->kode ?: $tp->id }}">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>

                                    @if ($isUsed)
                                        <button type="button" class="btn tp-btn-action tp-btn-action-delete" style="cursor: not-allowed;" onclick="Swal.fire('Informasi', 'Tujuan Pembelajaran yang sudah digunakan di Kartu Soal / Bank Soal tidak dapat dihapus.', 'info')" title="Terkunci (Sudah Digunakan)" aria-label="Hapus dikunci">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    @else
                                        <button type="button" onclick="hapus({{ $tp->id }})" class="btn tp-btn-action tp-btn-action-delete" title="Hapus TP" aria-label="Hapus TP {{ $tp->kode ?: $tp->id }}">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @endif

                <!-- Empty state row untuk live search -->
                <tr id="tp-empty-search" style="display: none;">
                    <td colspan="8" class="text-center text-muted py-5">
                        <div class="d-flex flex-column align-items-center">
                            <i class="bi bi-search text-muted mb-2" style="font-size: 2.2rem; opacity: 0.5;"></i>
                            <h6 class="fw-bold text-dark mb-1">Tidak ada Tujuan Pembelajaran yang cocok</h6>
                            <p class="text-muted small mb-2">Coba kata kunci pencarian lain atau bersihkan pencarian.</p>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="clearLiveSearch()">
                                <i class="bi bi-x-circle me-1"></i>Bersihkan pencarian
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>

    <!-- Toast Notification Container -->
    <div id="tp-toast-container"></div>

    <!-- Filter Chips â€” active filters shown as removable badges -->
    <div class="px-3 py-2 d-flex align-items-center gap-2 overflow-auto bg-white border-bottom" id="tp-filter-chips" style="display:none;">
        <small class="text-muted fw-semibold text-nowrap">Aktif:</small>
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('all')" title="Hapus semua filter">
            Semua <span class="tp-filter-chip-remove" aria-label="Hapus filter semua">Ã—</span>
        </button>
        @if (!empty($mapelSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('mapel')" title="Hapus filter mata pelajaran">
            Mapel: {{ $mapelNama ?? '' }} <span class="tp-filter-chip-remove" aria-label="Hapus filter mapel">Ã—</span>
        </button>
        @endif
        @if (!empty($tingkatSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('tingkat')" title="Hapus filter kelas">
            Kelas {{ $tingkatSelected }} <span class="tp-filter-chip-remove" aria-label="Hapus filter kelas">Ã—</span>
        </button>
        @endif
        @if (!empty($semesterSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('semester')" title="Hapus filter semester">
            Semester {{ $semesterSelected }} <span class="tp-filter-chip-remove" aria-label="Hapus filter semester">Ã—</span>
        </button>
        @endif
        @if (!empty($statusSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('status')" title="Hapus filter status">
            {{ $statusSelected === 'aktif' ? 'Aktif' : 'Nonaktif' }} <span class="tp-filter-chip-remove" aria-label="Hapus filter status">Ã—</span>
        </button>
        @endif
        @if ($idGuruSelected > 0 && ($isAdmin || $isPanitia))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('guru')" title="Hapus filter guru">
            Guru: {{ App\Models\Teacher::find($idGuruSelected)?->name ?? '' }} <span class="tp-filter-chip-remove" aria-label="Hapus filter guru">Ã—</span>
        </button>
        @endif
    </div>

    <!-- Card Footer: Pagination Controls & Information -->
    <div class="card-footer bg-white border-top py-3 px-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3" id="tp-pagination-container">
            <!-- Showing info + Rows per page -->
            <div class="d-flex align-items-center flex-wrap gap-2 small text-muted">
                <div>
                    Menampilkan <span id="pagination-from" class="fw-bold text-dark">0</span> â€“ <span id="pagination-to" class="fw-bold text-dark">0</span> dari <span id="pagination-total" class="fw-bold text-dark">{{ $tujuanList->total() }}</span> data TP
                </div>
                <div class="d-flex align-items-center ms-sm-2">
                    <span>Tampilkan</span>
                    <select id="tp-per-page" aria-label="Jumlah baris per halaman" class="form-select form-select-sm d-inline-block w-auto mx-1 shadow-none rounded-2 border-secondary-subtle" onchange="changeTpPageSize(this.value)">
                        <option value="10">10</option>
                        <option value="15" selected>15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="-1">Semua</option>
                    </select>
                    <span>baris</span>
                </div>
            </div>

            <!-- Pagination Navigation Buttons -->
            <nav aria-label="Navigasi Halaman Tujuan Pembelajaran">
                <ul class="pagination pagination-sm mb-0 gap-1" id="tp-pagination-nav">
                    <!-- Populated dynamically via JS -->
                </ul>
            </nav>
        </div>
    </div>

    <div class="bg-light bg-opacity-50 border-top p-3 rounded-bottom-3">
        <small class="text-muted d-flex align-items-center gap-2">
            <i class="bi bi-info-circle-fill text-primary"></i>
            <span>
                Rumuskan TP yang <strong>terukur</strong> (KKO + materi jelas) sesuai <strong>pembelajaran mendalam</strong>: berkesadaran, bermakna, menggembirakan.
            </span>
        </small>
    </div>
</div>

<!-- Modal Manual Form (Tambah / Edit TP) -->
<div class="modal" id="modalTp" role="dialog" aria-modal="true" tabindex="-1"
     x-show="$store.modals.open === '#modalTp'" x-cloak x-transition.opacity
     :class="$store.modals.open === '#modalTp' ? 'show' : ''"
     @click.self="$store.modals.hide()">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="formTp" action="{{ route('cbt.guru.tujuan.store') }}" method="post">
                @csrf
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalTitle">Tambah Tujuan Pembelajaran</h5>
                    <button type="button" class="btn-close" @click="$store.modals.hide()" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="id_tujuan" id="id_tujuan">
                    <input type="hidden" name="id_guru" value="{{ $idGuruSelected ?: '' }}">

                    <!-- Informasi Dasar -->
                    <div class="alert alert-success bg-success bg-opacity-10 border-success border-opacity-25 rounded-3 mb-3 py-2 px-3">
                        <small><i class="bi bi-lightbulb me-1"></i><strong>TP terukur + pembelajaran mendalam:</strong> awali dengan kata kerja operasional (mis. <em>menganalisis, menjelaskan, menerapkan</em>), tulis konten/materi yang jelas, dan pastikan bermakna bagi peserta didik â€” <strong>berkesadaran, bermakna, menggembirakan</strong>.</small>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-muted">Mata Pelajaran <span class="text-danger">*</span></label>
                            <select name="mapel_id" id="id_mapel" class="form-select rounded-3" required>
                                <option value="">â€” Pilih Mapel â€”</option>
                                @foreach ($subjects as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-muted">Kelas</label>
                            <select name="tingkat" id="tingkat" class="form-select rounded-3" onchange="autoGenerateNextKode()">
                                <option value="">â€” Umum â€”</option>
                                @foreach ($tingkatList as $t)
                                    <option value="{{ $t }}" {{ $t == '10' ? 'selected' : '' }}>Kelas {{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-muted">Semester</label>
                            <select name="academic_semester_id" id="id_smt" class="form-select rounded-3">
                                <option value="">â€” Pilih â€”</option>
                                @foreach ($semesters as $s)
                                    <option value="{{ $s->id }}" {{ $s->is_active ? 'selected' : '' }}>
                                        {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold text-muted d-flex justify-content-between align-items-center">
                                Kode TP
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:0.72rem;" onclick="autoGenerateNextKode()"><i class="bi bi-magic me-1"></i>Auto Kode</button>
                            </label>
                            <input type="text" name="kode" id="kode" class="form-control rounded-3" placeholder="Contoh: 10.1">
                        </div>
                    </div>

                    <!-- Inti: Rumusan TP -->
                    <div class="mb-1">
                        <label class="form-label small fw-semibold text-dark d-flex justify-content-between align-items-center" for="tujuan">
                            <span>Rumusan Tujuan Pembelajaran (TP) <span class="text-danger">*</span></span>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:0.72rem;" onclick="fillContohTp()" title="Isi dengan contoh rumusan">Lihat contoh</button>
                        </label>
                        <textarea name="deskripsi" id="tujuan" class="form-control rounded-3" rows="3"
                            placeholder="Contoh: Menganalisis struktur teks eksplanasi dan menentukan hubungan kausalitas antar paragraf melalui diskusi kelompok" required oninput="hintKkoTp()"></textarea>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <div class="form-text mb-0" id="tujuan-hint">Tips: KKO + materi jelas + dapat diamati/diukur.</div>
                            <small class="text-muted"><span id="tujuan-count">0</span> karakter</small>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                            <small class="text-muted me-1">Awalan cepat:</small>
                            <button type="button" class="btn btn-outline-primary rounded-pill kko-pick" onclick="pickKko('Menganalisis')">Menganalisis</button>
                            <button type="button" class="btn btn-outline-primary rounded-pill kko-pick" onclick="pickKko('Menjelaskan')">Menjelaskan</button>
                            <button type="button" class="btn btn-outline-primary rounded-pill kko-pick" onclick="pickKko('Menerapkan')">Menerapkan</button>
                            <button type="button" class="btn btn-outline-primary rounded-pill kko-pick" onclick="pickKko('Mengidentifikasi')">Mengidentifikasi</button>
                            <button type="button" class="btn btn-outline-primary rounded-pill kko-pick" onclick="pickKko('Menilai')">Menilai</button>
                            <button type="button" class="btn btn-outline-primary rounded-pill kko-pick" onclick="pickKko('Merancang')">Merancang</button>
                        </div>
                    </div>

                    <!-- Opsi lanjutan -->
                    <details class="mt-3 border rounded-3 px-3 py-2 bg-light bg-opacity-50">
                        <summary class="small fw-semibold text-muted" style="cursor:pointer;">Opsi lanjutan (Fase, CP, materi, KKTP â€” opsional)</summary>
                        <div class="row g-3 py-3">
                            <input type="hidden" name="fase" id="fase" value="E">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Kode CP Acuan</label>
                                <input type="text" name="kode_cp" id="kode_cp" class="form-control rounded-3" placeholder="Opsional">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Elemen CP</label>
                                <input type="text" name="elemen_cp" id="elemen_cp" class="form-control rounded-3" placeholder="Opsional">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Level Kognitif</label>
                                <select name="level_kognitif" id="level_kognitif" class="form-select rounded-3">
                                    <option value="">Otomatis dari KKO</option>
                                    @foreach ($levels as $lv)
                                        <option value="{{ $lv }}">{{ $lv }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Materi Pokok</label>
                                <input type="text" name="materi_pokok" id="materi_pokok" class="form-control rounded-3" placeholder="Opsional: topik/materi yang diajarkan">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold text-muted">TP Sikap (opsional)</label>
                                <textarea name="tp_sikap" id="tp_sikap" class="form-control rounded-3" rows="1" placeholder="Opsional"></textarea>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold text-muted">TP Keterampilan (opsional)</label>
                                <textarea name="tp_keterampilan" id="tp_keterampilan" class="form-control rounded-3" rows="1" placeholder="Opsional"></textarea>
                            </div>
                            <div class="col-md-12">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label small fw-semibold text-muted mb-0">KKTP (opsional)</label>
                                    <button type="button" class="btn btn-outline-info btn-sm py-0 rounded-pill" onclick="generateKktpAi(this)">
                                        <i class="bi bi-stars me-1"></i> Susun dengan AI
                                    </button>
                                </div>
                                <textarea name="kriteria_ketercapaian" id="kriteria_ketercapaian" class="form-control rounded-3" rows="2" placeholder="Opsional"></textarea>
                            </div>
                        </div>
                    </details>
                </div>
                <div class="modal-footer border-top-0 d-flex justify-content-between align-items-center">
                    <small class="text-muted d-none d-sm-block"><kbd>Ctrl</kbd> + <kbd>Enter</kbd> untuk simpan</small>
                    <div class="d-flex gap-2 ms-auto">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" @click="$store.modals.hide()">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4" id="btn-save-tp">Simpan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import CSV / Excel -->
<div class="modal" id="modalImport" role="dialog" aria-modal="true" tabindex="-1"
     x-show="$store.modals.open === '#modalImport'" x-cloak x-transition.opacity
     :class="$store.modals.open === '#modalImport' ? 'show' : ''"
     @click.self="$store.modals.hide()">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="formImport" enctype="multipart/form-data">
                @csrf
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-excel text-success me-2"></i>Import TP dari CSV / Excel</h5>
                    <button type="button" class="btn-close" @click="$store.modals.hide()" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-light border rounded-3 mb-3 p-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-1 text-dark" style="font-size:0.85rem;">Template CSV Resmi</h6>
                                <small class="text-muted">Gunakan format template agar import berjalan lancar</small>
                            </div>
                            <a href="{{ route('cbt.guru.tujuan.template') }}" class="btn btn-sm btn-outline-success rounded-pill">
                                <i class="bi bi-download me-1"></i>Unduh Template
                            </a>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mata Pelajaran Target <span class="text-danger">*</span></label>
                        <select name="mapel_id" id="import-id-mapel" class="form-select rounded-3" required>
                            <option value="">â€” Pilih Mapel â€”</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih File CSV (.csv / .txt) <span class="text-danger">*</span></label>
                        <input type="file" name="file_csv" id="file_csv" class="form-control rounded-3" accept=".csv, .txt" required>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm rounded-pill px-4" id="btn-submit-import">
                        <i class="bi bi-upload me-1"></i>Mulai Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Salin TP dari Semester Lain -->
<div class="modal" id="modalCopy" role="dialog" aria-modal="true" tabindex="-1"
     x-show="$store.modals.open === '#modalCopy'" x-cloak x-transition.opacity
     :class="$store.modals.open === '#modalCopy' ? 'show' : ''"
     @click.self="$store.modals.hide()">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="formCopy">
                @csrf
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-copy text-info me-2"></i>Salin TP dari Semester Lain</h5>
                    <button type="button" class="btn-close" @click="$store.modals.hide()" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info bg-info bg-opacity-10 border-info border-opacity-25 rounded-3 mb-3 p-3">
                        <small><i class="bi bi-info-circle me-1"></i>Fitur ini akan menyalin seluruh TP pada Mapel & Semester asal ke <strong>Semester aktif</strong> Anda.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih Mata Pelajaran <span class="text-danger">*</span></label>
                        <select name="mapel_id" id="copy-id-mapel" class="form-select rounded-3" required>
                            <option value="">â€” Pilih Mapel â€”</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Salin Dari Semester <span class="text-danger">*</span></label>
                        <select name="semester_asal" id="copy-id-smt-source" class="form-select rounded-3" required>
                            @foreach ($semesters as $s)
                                <option value="{{ $s->id }}" {{ !$s->is_active ? 'selected' : '' }}>
                                    {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" class="btn btn-info text-white btn-sm rounded-pill px-4" id="btn-submit-copy">
                        <i class="bi bi-copy me-1"></i>Proses Salin
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah TP Massal -->
<div class="modal" id="modalBatchTP" role="dialog" aria-modal="true" tabindex="-1"
     x-show="$store.modals.open === '#modalBatchTP'" x-cloak x-transition.opacity
     :class="$store.modals.open === '#modalBatchTP' ? 'show' : ''"
     @click.self="$store.modals.hide()">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="formBatch">
                @csrf
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-list-columns text-primary me-2"></i>Tambah TP Massal</h5>
                    <button type="button" class="btn-close" @click="$store.modals.hide()" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-muted">Mata Pelajaran <span class="text-danger">*</span></label>
                            <select id="batchMapel" class="form-select rounded-3" required>
                                <option value="">â€” Pilih Mapel â€”</option>
                                @foreach ($subjects as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-muted">Tingkat</label>
                            <select id="batchTingkat" class="form-select rounded-3">
                                <option value="">â€” Umum â€”</option>
                                @foreach ($tingkatList as $t)
                                    <option value="{{ $t }}">Kelas {{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-muted">Semester</label>
                            <select id="batchSemester" class="form-select rounded-3">
                                @foreach ($semesters as $s)
                                    <option value="{{ $s->id }}" {{ $s->is_active ? 'selected' : '' }}>
                                        {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Rumusan TP <small class="text-muted">(satu rumusan per baris)</small></label>
                        <textarea id="batchTeks" class="form-control rounded-3 font-monospace" rows="8" placeholder="Menganalisis struktur teks eksplanasi dan kausalitas&#10;Merancang prosedur percobaan ilmiah sederhana"></textarea>
                    </div>
                    <div class="d-flex flex-wrap gap-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="batchSkip" value="1" checked>
                            <label class="form-check-label small" for="batchSkip">Lewati rumusan yang sudah ada (&gt; 85% mirip)</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="batchReplace" value="1">
                            <label class="form-check-label small text-danger" for="batchReplace">
                                Timpa TP lama pada tingkat ini (TP terpakai tetap dilindungi)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4" id="btn-submit-batch">
                        <i class="bi bi-save me-1"></i>Simpan Massal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// State Management untuk Pagination dan Search
let currentTpPage = 1;
let tpPageSize = parseInt(localStorage.getItem('tp_page_size')) || 15;
let filteredTpRows = [];
let tpSortKey = '';
let tpSortDir = 1;

const ROUTES = {
    store: '{{ route('cbt.guru.tujuan.store') }}',
    update: '{{ url('/cbt/learning-objectives') }}/__ID__',
    destroy: '{{ url('/cbt/learning-objectives') }}/__ID__',
    bulkDestroy: '{{ route('cbt.guru.tujuan.bulk_destroy') }}',
    toggle: '{{ url('/cbt/learning-objectives') }}/__ID__/toggle',
    bulkToggle: '{{ route('cbt.guru.tujuan.bulk_toggle') }}',
    duplicate: '{{ url('/cbt/learning-objectives') }}/__ID__/duplicate',
    copyFrom: '{{ route('cbt.guru.tujuan.copy_from') }}',
    import: '{{ route('cbt.guru.tujuan.import') }}',
    batch: '{{ route('cbt.guru.tujuan.batch') }}',
    kktp: '{{ route('cbt.guru.tujuan.kktp') }}',
    nextKode: '{{ route('cbt.guru.tujuan.next_kode') }}',
};
const CSRF_TOKEN = '{{ csrf_token() }}';
const ID_GURU_SELECTED = '{{ $idGuruSelected ?: '' }}';

function toggleTpSort(key) {
    if (tpSortKey !== key) {
        tpSortKey = key;
        tpSortDir = 1;
    } else if (tpSortDir === 1) {
        tpSortDir = -1;
    } else {
        tpSortKey = '';
        tpSortDir = 1;
    }
    updateSortIndicators();
    renderTpTable();
}

function updateSortIndicators() {
    const map = { nama: 'sort-ind-nama', kode: 'sort-ind-kode' };
    Object.keys(map).forEach(function(k) {
        const el = document.getElementById(map[k]);
        if (!el) return;
        el.textContent = (tpSortKey === k) ? (tpSortDir === 1 ? ' â–²' : ' â–¼') : '';
    });
}

function filterByMapel(mid) {
    const sel = document.getElementById('filter-mapel');
    if (sel) {
        sel.value = mid;
        sel.form.submit();
    } else {
        const url = new URL(window.location.href);
        if (mid) url.searchParams.set('mapel_id', mid);
        else url.searchParams.delete('mapel_id');
        window.location.href = url.toString();
    }
}

function showModalById(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (window.Alpine && Alpine.store('modals')) {
        Alpine.store('modals').show('#' + id);
    }
}

function hideModalById(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (window.Alpine && Alpine.store('modals')) {
        Alpine.store('modals').hide();
    }
}

function getFaseFromTingkat(tingkat) {
    const t = parseInt(tingkat);
    if (t === 1 || t === 2) return 'A';
    if (t === 3 || t === 4) return 'B';
    if (t === 5 || t === 6) return 'C';
    if (t === 7 || t === 8 || t === 9) return 'D';
    if (t === 10) return 'E';
    if (t === 11 || t === 12) return 'F';
    return '';
}

$(document).ready(function() {
    $('#tp-per-page').val(tpPageSize.toString());
    renderTpTable();

    $(document).on('change', '#tingkat', function() {
        const val = $(this).val();
        const fase = getFaseFromTingkat(val);
        if (fase) {
            $('#fase').val(fase);
        }
    });

    $(document).on('change', '#id_mapel', function() {
        if (!$('#kode').val()) {
            const mapel = $(this).val();
            const tingkat = $('#tingkat').val();
            if (!mapel) return;
            $.get(ROUTES.nextKode, { mapel_id: mapel, tingkat: tingkat, id_guru: ID_GURU_SELECTED }, function(res) {
                if ((res.status || res.success) && res.kode && !$('#kode').val()) {
                    $('#kode').val(res.kode);
                }
            });
        }
    });

    const modalTpEl = document.getElementById('modalTp');
    if (modalTpEl) {
        modalTpEl.addEventListener('shown.bs.modal', function() {
            const isEdit = !!$('#id_tujuan').val();
            setTimeout(function() {
                if (isEdit) {
                    $('#tujuan').trigger('focus');
                } else if (!$('#id_mapel').val()) {
                    $('#id_mapel').trigger('focus');
                } else {
                    $('#tujuan').trigger('focus');
                }
            }, 60);
        });
    }

    $(document).on('keydown', '#tujuan', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            e.preventDefault();
            $('#formTp').trigger('submit');
        }
    });

    $(document).on('keydown', function(e) {
        const tag = (e.target.tagName || '').toLowerCase();
        const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
        if (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
            $('#live-search-tp').trigger('focus');
        } else if (e.key === 'Escape' && document.activeElement && document.activeElement.id === 'live-search-tp') {
            clearLiveSearch();
            $('#live-search-tp').trigger('blur');
        }
    });

    // Submit form Tambah / Edit TP
    $('#formTp').submit(function(e) {
        e.preventDefault();
        const tujuanTxt = ($('#tujuan').val() || '').trim();
        if (tujuanTxt.length < 10) {
            Swal.fire('Belum lengkap', 'Tulis rumusan TP minimal 10 karakter: diawali kata kerja operasional + materi yang jelas.', 'warning');
            return;
        }

        const idTujuan = $('#id_tujuan').val();
        let targetUrl = ROUTES.store;
        let method = 'POST';

        if (idTujuan) {
            targetUrl = ROUTES.update.replace('__ID__', idTujuan);
            method = 'POST'; // Laravel route can receive PUT or POST with _method
        }

        const formData = $(this).serializeArray();
        if (idTujuan) {
            formData.push({ name: '_method', value: 'PUT' });
        }

        Swal.fire({ title: 'Menyimpan...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

        $.ajax({
            url: targetUrl,
            type: 'POST',
            data: $.param(formData),
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            success: function(res) {
                if (res.status || res.success) {
                    tpClearDirty();
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message || 'Data berhasil disimpan', timer: 1400, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire('Gagal', res.message || 'Terjadi kesalahan', 'error');
                }
            },
            error: function(xhr) {
                let msg = 'Gagal menyimpan data';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                }
                Swal.fire('Error', msg, 'error');
            }
        });
    });

    // Check All Checkbox Handler
    $(document).on('change', '#check-all', function() {
        const isChecked = this.checked;
        $('.tp-row:visible .check-item').prop('checked', isChecked);
        updateBulkState();
    });

    $(document).on('change', '.check-item', function() {
        updateBulkState();
    });

    // Handler Form Import CSV
    $('#formImport').submit(function(e) {
        e.preventDefault();
        const btn = $('#btn-submit-import');
        const origText = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Mengimpor...');

        const formData = new FormData(this);
        if (ID_GURU_SELECTED) formData.append('id_guru', ID_GURU_SELECTED);

        $.ajax({
            url: ROUTES.import,
            type: 'POST',
            data: formData,
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            processData: false,
            contentType: false,
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status || res.success) {
                    tpToast('success', 'Import Berhasil', res.message || 'Data berhasil diimpor');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal Import', res.message || 'Import gagal dilakukan', 'error');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(origText);
                const msg = xhr.responseJSON?.message || 'Gagal menghubungi server saat import.';
                Swal.fire('Error', msg, 'error');
            }
        });
    });

    // Handler Form Salin TP
    $('#formCopy').submit(function(e) {
        e.preventDefault();
        const btn = $('#btn-submit-copy');
        const origText = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Menyalin...');

        $.ajax({
            url: ROUTES.copyFrom,
            type: 'POST',
            data: {
                mapel_id: $('#copy-id-mapel').val(),
                semester_asal: $('#copy-id-smt-source').val(),
                id_guru: ID_GURU_SELECTED,
                _token: CSRF_TOKEN
            },
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status || res.success) {
                    tpToast('success', 'Berhasil Menyalin', res.message || 'TP berhasil disalin');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal Menyalin', res.message || 'Gagal menyalin TP', 'error');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(origText);
                const msg = xhr.responseJSON?.message || 'Gagal menghubungi server.';
                Swal.fire('Error', msg, 'error');
            }
        });
    });

    // Handler Form Tambah Massal
    $('#formBatch').submit(function(e) {
        e.preventDefault();
        const mapelId = $('#batchMapel').val();
        const tingkat = $('#batchTingkat').val();
        const semesterId = $('#batchSemester').val();
        const teks = $('#batchTeks').val() || '';

        const baris = teks.split('\n').map(s => s.trim()).filter(s => s.length > 0);
        if (baris.length === 0) {
            Swal.fire('Peringatan', 'Tuliskan minimal satu rumusan TP pada kotak isian.', 'warning');
            return;
        }

        const dataArray = baris.map((deskripsi, idx) => ({
            mapel_id: mapelId,
            tingkat: tingkat || null,
            academic_semester_id: semesterId || null,
            deskripsi: deskripsi
        }));

        const btn = $('#btn-submit-batch');
        const origText = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...');

        $.ajax({
            url: ROUTES.batch,
            type: 'POST',
            data: JSON.stringify({
                data: dataArray,
                skip_duplicates: $('#batchSkip').is(':checked'),
                replace: $('#batchReplace').is(':checked'),
                id_guru: ID_GURU_SELECTED
            }),
            contentType: 'application/json',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status || res.success) {
                    tpToast('success', 'Berhasil!', res.message || 'Data massal berhasil disimpan');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menyimpan massal', 'error');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(origText);
                const msg = xhr.responseJSON?.message || 'Terjadi kesalahan sistem.';
                Swal.fire('Error', msg, 'error');
            }
        });
    });
});

let tpSearchTimer = null;
function onLiveSearchInput() {
    clearTimeout(tpSearchTimer);
    tpSearchTimer = setTimeout(function() {
        const q = ($('#live-search-tp').val() || '').trim();
        if (q.length > 0) {
            $('#btn-clear-search').removeClass('d-none');
        } else {
            $('#btn-clear-search').addClass('d-none');
        }
        currentTpPage = 1;
        renderTpTable();
    }, 180);
}

function clearLiveSearch() {
    $('#live-search-tp').val('');
    $('#btn-clear-search').addClass('d-none');
    currentTpPage = 1;
    renderTpTable();
}

function renderTpTable() {
    const q = ($('#live-search-tp').val() || '').toLowerCase().trim();
    const allRows = $('.tp-row');
    
    if (allRows.length === 0) {
        $('#tp-pagination-container').hide();
        return;
    }

    filteredTpRows = [];
    allRows.each(function() {
        const searchText = $(this).attr('data-search') || '';
        if (q === '' || searchText.indexOf(q) !== -1) {
            filteredTpRows.push(this);
        }
    });

    if (tpSortKey) {
        const attr = tpSortKey === 'nama' ? 'nama' : 'kode';
        filteredTpRows.sort(function(a, b) {
            const va = ($(a).data(attr) || '').toString();
            const vb = ($(b).data(attr) || '').toString();
            return va.localeCompare(vb, 'id', { numeric: true, sensitivity: 'base' }) * tpSortDir;
        });
    }

    const totalMatches = filteredTpRows.length;
    $('#tp-count-badge').text(totalMatches);

    if (totalMatches === 0) {
        allRows.hide();
        $('#tp-empty-search').show();
        $('#pagination-from').text('0');
        $('#pagination-to').text('0');
        $('#pagination-total').text('0');
        $('#tp-pagination-nav').html('');
        $('#tp-pagination-container').hide();
        updateBulkState();
        return;
    } else {
        $('#tp-empty-search').hide();
        $('#tp-pagination-container').show();
    }

    let effectivePageSize = tpPageSize;
    if (effectivePageSize === -1) {
        effectivePageSize = totalMatches;
    }

    const totalPages = Math.ceil(totalMatches / effectivePageSize) || 1;
    if (currentTpPage > totalPages) currentTpPage = totalPages;
    if (currentTpPage < 1) currentTpPage = 1;

    const startIndex = (currentTpPage - 1) * effectivePageSize;
    const endIndex = Math.min(startIndex + effectivePageSize, totalMatches);

    allRows.hide();

    for (let i = startIndex; i < endIndex; i++) {
        const row = filteredTpRows[i];
        $(row).show();
        $(row).find('.tp-num').text(i + 1);
        syncMoreLabel($(row).find('.tp-text')[0]);
    }

    $('#pagination-from').text(startIndex + 1);
    $('#pagination-to').text(endIndex);
    $('#pagination-total').text(totalMatches);

    buildPaginationNav(totalPages, currentTpPage);
    updateBulkState();
}

function buildPaginationNav(totalPages, page) {
    const $nav = $('#tp-pagination-nav');
    $nav.empty();

    if (totalPages <= 1) return;

    const prevDisabled = page <= 1 ? 'disabled' : '';
    $nav.append(`
        <li class="page-item ${prevDisabled}">
            <a class="page-link" href="javascript:void(0)" onclick="goToTpPage(1)" title="Halaman Pertama"><i class="bi bi-chevron-double-left"></i></a>
        </li>
        <li class="page-item ${prevDisabled}">
            <a class="page-link" href="javascript:void(0)" onclick="goToTpPage(${page - 1})" title="Halaman Sebelumnya"><i class="bi bi-chevron-left"></i></a>
        </li>
    `);

    let startPage = Math.max(1, page - 2);
    let endPage = Math.min(totalPages, page + 2);

    if (startPage > 1) {
        $nav.append(`<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="goToTpPage(1)">1</a></li>`);
        if (startPage > 2) {
            $nav.append(`<li class="page-item disabled"><span class="page-link border-0">â€¦</span></li>`);
        }
    }

    for (let p = startPage; p <= endPage; p++) {
        const activeClass = p === page ? 'active' : '';
        $nav.append(`
            <li class="page-item ${activeClass}">
                <a class="page-link" href="javascript:void(0)" onclick="goToTpPage(${p})">${p}</a>
            </li>
        `);
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            $nav.append(`<li class="page-item disabled"><span class="page-link border-0">â€¦</span></li>`);
        }
        $nav.append(`<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="goToTpPage(${totalPages})">${totalPages}</a></li>`);
    }

    const nextDisabled = page >= totalPages ? 'disabled' : '';
    $nav.append(`
        <li class="page-item ${nextDisabled}">
            <a class="page-link" href="javascript:void(0)" onclick="goToTpPage(${page + 1})" title="Halaman Selanjutnya"><i class="bi bi-chevron-right"></i></a>
        </li>
        <li class="page-item ${nextDisabled}">
            <a class="page-link" href="javascript:void(0)" onclick="goToTpPage(${totalPages})" title="Halaman Terakhir"><i class="bi bi-chevron-double-right"></i></a>
        </li>
    `);
}

function goToTpPage(page) {
    currentTpPage = page;
    renderTpTable();

    const tableEl = document.getElementById('tpTable');
    if (tableEl) {
        const rect = tableEl.getBoundingClientRect();
        if (rect.top < 0) {
            tableEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}

function changeTpPageSize(size) {
    tpPageSize = parseInt(size);
    localStorage.setItem('tp_page_size', size);
    currentTpPage = 1;
    renderTpTable();
}

function updateBulkState() {
    const checkedItems = $('.check-item:checked');
    const count = checkedItems.length;
    const totalVisible = $('.tp-row:visible .check-item').length;

    $('#count-checked').text(count);

    const $bulkActions = $('#bulk-actions');
    if (count > 0) {
        $bulkActions.removeClass('d-none');
    } else {
        $bulkActions.addClass('d-none');
    }

    $('.tp-row').removeClass('row-selected');
    checkedItems.each(function() {
        $(this).closest('tr').addClass('row-selected');
    });

    const checkedVisibleCount = $('.tp-row:visible .check-item:checked').length;
    if (totalVisible > 0 && checkedVisibleCount === totalVisible) {
        $('#check-all').prop('checked', true).prop('indeterminate', false);
    } else if (checkedVisibleCount > 0) {
        $('#check-all').prop('checked', false).prop('indeterminate', true);
    } else {
        $('#check-all').prop('checked', false).prop('indeterminate', false);
    }
}

function hintKkoTp() {
    const txt = ($('#tujuan').val() || '').trim();
    $('#tujuan-count').text(txt.length);
    const kko = ['menyebutkan','mengidentifikasi','menjelaskan','membandingkan','mengklasifikasikan','merangkum','menghitung','menerapkan','menggunakan','melaksanakan','menganalisis','membedakan','menghubungkan','menilai','menyimpulkan','membuktikan','mengevaluasi','merancang','merumuskan','menciptakan','menyusun','membuat','mendeskripsikan','menguraikan','memecahkan'];
    const lower = txt.toLowerCase();
    const found = kko.find(k => lower.startsWith(k) || lower.includes(' ' + k + ' '));
    const hint = $('#tujuan-hint');
    if (!txt) {
        hint.text('Tips: KKO + materi jelas + dapat diamati/diukur.');
    } else if (!found) {
        hint.html('<span class="text-warning">Belum terdeteksi kata kerja operasional di awal kalimat. Contoh: <em>Menganalisis ..., Menjelaskan ..., Menerapkan ...</em></span>');
    } else if (txt.length < 20) {
        hint.html('<span class="text-warning">Tambahkan konten/materi yang jelas agar terukur. Contoh: <em>"... struktur teks eksplanasi melalui diskusi kelompok"</em></span>');
    } else {
        hint.html('<span class="text-success">Bagus â€” TP diawali KKO (' + found + ') dan cukup spesifik.</span>');
    }
}

function autoGenerateNextKode() {
    const mapel = $('#id_mapel').val();
    const tingkat = $('#tingkat').val();

    if (!mapel) {
        Swal.fire('Pemberitahuan', 'Pilih Mata Pelajaran terlebih dahulu.', 'info');
        return;
    }

    $.get(ROUTES.nextKode, { mapel_id: mapel, tingkat: tingkat, id_guru: ID_GURU_SELECTED }, function(res) {
        if ((res.status || res.success) && res.kode) {
            $('#kode').val(res.kode);
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Kode disarankan: ' + res.kode, timer: 1500, showConfirmButton: false });
        }
    });
}

function duplicateTp(id) {
    Swal.fire({
        title: 'Duplikat TP Ini?',
        text: 'Salinan TP baru akan dibuat secara otomatis.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Duplikat!',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#4f46e5'
    }).then((res) => {
        if (res.isConfirmed) {
            Swal.fire({ title: 'Menduplikasi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            $.ajax({
                url: ROUTES.duplicate.replace('__ID__', id),
                type: 'POST',
                data: { id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                success: function(resp) {
                    if (resp.status || resp.success) {
                        tpToast('success', 'Berhasil', resp.message || 'TP berhasil diduplikasi');
                        setTimeout(() => location.reload(), 1200);
                    } else {
                        Swal.fire('Gagal', resp.message || 'Gagal menduplikasi TP', 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menduplikasi TP.', 'error');
                }
            });
        }
    });
}

function modalAdd() {
    $('#formTp')[0].reset();
    $('#id_tujuan').val('');
    $('#tingkat').val('10').trigger('change');
    $('#id_smt').val('{{ $periode['semester'] ?? '' }}');
    $('#fase').val(getFaseFromTingkat('10'));
    $('#modalTitle').text('Tambah Tujuan Pembelajaran');
    hintKkoTp();
    showModalById('modalTp');
}

function editTp(data) {
    $('#formTp')[0].reset();
    $('#id_tujuan').val(data.id || data.id_tujuan || '');
    $('#id_mapel').val(data.mapel_id || data.id_mapel || '');
    $('#tingkat').val(data.tingkat || '');
    $('#id_smt').val(data.academic_semester_id || data.id_smt || '');
    $('#fase').val(data.fase || getFaseFromTingkat(data.tingkat || '10'));
    $('#kode').val(data.kode || '');
    $('#kode_cp').val(data.kode_cp || '');
    $('#elemen_cp').val(data.elemen_cp || '');
    $('#level_kognitif').val(data.level_kognitif || '');
    $('#materi_pokok').val(data.materi_pokok || '');
    $('#tujuan').val(data.deskripsi || data.tujuan || '');
    $('#tp_sikap').val(data.tp_sikap || '');
    $('#tp_keterampilan').val(data.tp_keterampilan || '');
    $('#kriteria_ketercapaian').val(data.kriteria_ketercapaian || '');
    $('#modalTitle').text('Edit Tujuan Pembelajaran');
    hintKkoTp();
    showModalById('modalTp');
}

function hapus(id) {
    Swal.fire({
        title: 'Hapus Tujuan Pembelajaran?',
        text: 'Data yang dihapus tidak dapat dikembalikan!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((res) => {
        if (res.isConfirmed) {
            $.ajax({
                url: ROUTES.destroy.replace('__ID__', id),
                type: 'POST',
                data: { _method: 'DELETE', id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                success: function(resp) {
                    if (resp.status || resp.success) {
                        tpToast('success', 'Terhapus', resp.message || 'TP berhasil dihapus');
                        setTimeout(() => location.reload(), 1200);
                    } else {
                        Swal.fire('Gagal', resp.message || 'Gagal menghapus', 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menghapus TP', 'error');
                }
            });
        }
    });
}

function bulkDelete() {
    let selected = [];
    let usedItems = 0;
    $('.check-item:checked').each(function() {
        if ($(this).data('used')) {
            usedItems++;
        } else {
            selected.push($(this).val());
        }
    });

    if (selected.length === 0) {
        if (usedItems > 0) {
            Swal.fire('Informasi', 'Semua TP yang dipilih sedang digunakan dan tidak dapat dihapus.', 'info');
        } else {
            Swal.fire('Peringatan', 'Silakan pilih data yang akan dihapus.', 'warning');
        }
        return;
    }

    let warningText = `Anda akan menghapus ${selected.length} data Tujuan Pembelajaran.`;
    if (usedItems > 0) {
        warningText += ` (${usedItems} data lainnya diabaikan karena sedang digunakan)`;
    }
    warningText += " Tindakan ini tidak dapat dikembalikan!";

    Swal.fire({
        title: 'Hapus Terpilih?',
        text: warningText,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus Semua!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((res) => {
        if (res.isConfirmed) {
            $.ajax({
                url: ROUTES.bulkDestroy,
                type: 'POST',
                data: { ids: selected, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                success: function(resp) {
                    if (resp.status || resp.success) {
                        tpToast('success', 'Terhapus', resp.message || 'Data berhasil dihapus');
                        setTimeout(() => location.reload(), 1200);
                    } else {
                        Swal.fire('Gagal', resp.message || 'Gagal menghapus', 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan sistem saat menghapus data.', 'error');
                }
            });
        }
    });
}

function toggleStatusSwitch(el, id) {
    const btn = $(el);
    const tr = btn.closest('tr');
    const currentlyOn = btn.attr('aria-checked') === 'true';
    const newStatus = currentlyOn ? 'nonaktif' : 'aktif';
    const willBeOn = !currentlyOn;

    btn.attr('aria-checked', willBeOn ? 'true' : 'false');
    btn.find('.lbl').text(willBeOn ? 'Aktif' : 'Nonaktif');
    btn.attr('title', willBeOn ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan');
    btn.addClass('is-busy');
    tr.attr('data-status', newStatus);

    function rollback() {
        btn.attr('aria-checked', currentlyOn ? 'true' : 'false');
        btn.find('.lbl').text(currentlyOn ? 'Aktif' : 'Nonaktif');
        btn.attr('title', currentlyOn ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan');
        tr.attr('data-status', currentlyOn ? 'aktif' : 'nonaktif');
    }

    $.ajax({
        url: ROUTES.toggle.replace('__ID__', id),
        type: 'POST',
        data: { status: newStatus, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN },
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        success: function(resp) {
            btn.removeClass('is-busy');
            if (resp.status || resp.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: resp.message || 'Status TP diperbarui',
                    timer: 1200,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            } else {
                rollback();
                Swal.fire('Gagal', resp.message || 'Gagal mengubah status', 'error');
            }
        },
        error: function(xhr) {
            btn.removeClass('is-busy');
            rollback();
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal mengubah status', 'error');
        }
    });
}

function clearTpSelection() {
    $('.check-item').prop('checked', false);
    updateBulkState();
}

function syncMoreLabel(textEl) {
    if (!textEl) return;
    const moreBtn = textEl.parentElement.querySelector('.tp-more');
    if (!moreBtn) return;
    const expanded = textEl.closest('tr').classList.contains('expanded');
    const clamped = textEl.scrollHeight > textEl.clientHeight + 2;
    if (expanded) {
        moreBtn.classList.remove('d-none');
        moreBtn.textContent = 'Ciutkan';
    } else if (clamped) {
        moreBtn.classList.remove('d-none');
        moreBtn.textContent = 'Selengkapnya';
    } else {
        moreBtn.classList.add('d-none');
    }
}

function fillContohTp() {
    const contoh = 'Menganalisis struktur teks eksplanasi dan menentukan hubungan kausalitas antar paragraf melalui diskusi kelompok';
    const cur = ($('#tujuan').val() || '').trim();
    if (cur) {
        Swal.fire({
            title: 'Ganti dengan contoh?',
            text: 'Isi rumusan saat ini akan diganti dengan contoh.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, ganti',
            cancelButtonText: 'Batal'
        }).then((res) => {
            if (res.isConfirmed) {
                $('#tujuan').val(contoh);
                hintKkoTp();
                $('#tujuan').trigger('focus');
            }
        });
    } else {
        $('#tujuan').val(contoh);
        hintKkoTp();
    }
}

function pickKko(word) {
    const ta = $('#tujuan');
    const cur = (ta.val() || '').trim();
    const known = ['menyebutkan','mengidentifikasi','mendaftar','mengenali','memilih','menjelaskan','membandingkan','mengklasifikasikan','merangkum','menguraikan','mendeskripsikan','menafsirkan','menghitung','menerapkan','menggunakan','melaksanakan','melakukan','memecahkan','mengoperasikan','menganalisis','membedakan','mengorganisasikan','menghubungkan','mengkategorikan','menilai','mengkritisi','menyimpulkan','membuktikan','mempertahankan','mengevaluasi','mengkritik','merancang','menghasilkan','merumuskan','menciptakan','membangun','mengembangkan','menyusun','membuat'];
    if (!cur) {
        ta.val(word + ' ');
    } else {
        const parts = cur.split(/\s+/);
        if (known.includes(parts[0].toLowerCase())) {
            parts[0] = word;
            ta.val(parts.join(' '));
        } else {
            ta.val(word + ' ' + cur.charAt(0).toLowerCase() + cur.slice(1));
        }
    }
    hintKkoTp();
    ta.trigger('focus');
}

function copyTpText(btn) {
    const textEl = btn.closest('tr').querySelector('.tp-text');
    const txt = (textEl ? textEl.innerText : '').trim();
    if (!txt) return;
    function done() {
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = 'bi bi-check-lg text-success';
            setTimeout(function() { icon.className = 'bi bi-clipboard'; }, 1200);
        }
        Swal.fire({ icon: 'success', title: 'Disalin', text: 'Rumusan TP disalin ke clipboard.', timer: 1000, showConfirmButton: false, toast: true, position: 'top-end' });
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(done, function() { fallbackCopyTp(txt); done(); });
    } else {
        fallbackCopyTp(txt);
        done();
    }
}

function fallbackCopyTp(txt) {
    const tmp = document.createElement('textarea');
    tmp.value = txt;
    tmp.style.position = 'fixed';
    tmp.style.opacity = '0';
    document.body.appendChild(tmp);
    tmp.select();
    try { document.execCommand('copy'); } catch (e) {}
    document.body.removeChild(tmp);
}

function bulkToggleStatus(status) {
    const statusText = status === 'aktif' ? 'mengaktifkan' : 'menonaktifkan';
    const statusLabel = status === 'aktif' ? 'Aktifkan' : 'Nonaktifkan';

    let selected = [];
    let usedItems = 0;
    $('.check-item:checked').each(function() {
        if (status === 'nonaktif' && $(this).data('used')) {
            usedItems++;
        } else {
            selected.push($(this).val());
        }
    });

    if (selected.length === 0) {
        if (usedItems > 0) {
            Swal.fire('Informasi', 'Semua TP yang dipilih sedang digunakan dan tidak dapat dinonaktifkan.', 'info');
        } else {
            Swal.fire('Peringatan', 'Silakan pilih data yang akan diubah statusnya.', 'warning');
        }
        return;
    }

    let warningText = `Anda akan ${statusText} ${selected.length} data Tujuan Pembelajaran.`;
    if (status === 'nonaktif' && usedItems > 0) {
        warningText += ` (${usedItems} data lainnya diabaikan karena sedang digunakan)`;
    }

    Swal.fire({
        title: `${statusLabel} Terpilih?`,
        text: warningText,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: status === 'aktif' ? '#22c55e' : '#64748b',
        cancelButtonColor: '#64748b',
        confirmButtonText: `Ya, ${statusLabel}!`,
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((res) => {
        if (res.isConfirmed) {
            Swal.fire({
                title: 'Memproses...',
                text: `Sedang ${statusText} ${selected.length} TP`,
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: ROUTES.bulkToggle,
                type: 'POST',
                data: { ids: selected, status: status, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                success: function(resp) {
                    Swal.close();
                    if (resp.status || resp.success) {
                        tpToast('success', 'Berhasil!', resp.message || 'Status berhasil diperbarui');
                        setTimeout(() => location.reload(), 1200);
                    } else {
                        Swal.fire('Gagal', resp.message || 'Gagal mengubah status', 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan sistem saat mengubah status.', 'error');
                }
            });
        }
    });
}

function openImportModal() {
    $('#formImport')[0].reset();
    showModalById('modalImport');
}

function openCopyModal() {
    $('#formCopy')[0].reset();
    showModalById('modalCopy');
}

function openBatchModal() {
    $('#formBatch')[0].reset();
    showModalById('modalBatchTP');
}

function generateKktpAi(btn) {
    const deskripsi = ($('#tujuan').val() || '').trim();
    if (deskripsi.length < 10) {
        Swal.fire('Peringatan', 'Isi rumusan TP terlebih dahulu (minimal 10 karakter) sebelum menyusun KKTP.', 'warning');
        return;
    }

    const $b = $(btn);
    const orig = $b.html();
    $b.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Menyusun AI...');

    $.ajax({
        url: ROUTES.kktp,
        type: 'POST',
        data: {
            deskripsi: deskripsi,
            level_kognitif: $('#level_kognitif').val(),
            materi_pokok: $('#materi_pokok').val(),
            id_guru: ID_GURU_SELECTED,
            _token: CSRF_TOKEN
        },
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        success: function(res) {
            $b.prop('disabled', false).html(orig);
            if ((res.status || res.success) && res.kktp) {
                $('#kriteria_ketercapaian').val(res.kktp);
                Swal.fire({ icon: 'success', title: 'KKTP Tersusun', text: 'KKTP berhasil disusun dengan AI.', timer: 1500, showConfirmButton: false });
            } else {
                Swal.fire('Pemberitahuan', res.message || 'Tidak ada respons dari AI', 'info');
            }
        },
        error: function(xhr) {
            $b.prop('disabled', false).html(orig);
            const msg = xhr.responseJSON?.message || 'Gagal menghubungi generator AI.';
            Swal.fire('Error AI', msg, 'error');
        }
    });
}

function changeGuru(idGuru) {
    const url = new URL(window.location.href);
    if (idGuru) {
        url.searchParams.set('id_guru', idGuru);
    } else {
        url.searchParams.delete('id_guru');
    }
    window.location.href = url.toString();
}

/* ============================================================
   UI/UX Enhancements â€” Toast, Dirty Forms, Keyboard Shortcuts
   ============================================================ */

let tpDirtyForm = false;

/* ---------- Toast Notification ---------- */
function tpToast(type, title, msg, duration = 3000) {
    const container = document.getElementById('tp-toast-container');
    if (!container) return;
    const el = document.createElement('div');
    el.className = `tp-toast tp-toast-${type}`;
    const iconMap = { info: 'â„¹ï¸', success: 'âœ…', warning: 'âš ï¸', error: 'âŒ' };
    el.innerHTML = `
        <div class="tp-toast-icon">${iconMap[type] || 'â„¹ï¸'}</div>
        <div>
            <div class="tp-toast-msg">${title}</div>
            <div style="font-size:0.78rem;opacity:0.85;">${msg}</div>
        </div>
        <button class="tp-toast-close" onclick="this.parentElement.remove()" aria-label="Tutup">âœ•</button>
    `;
    container.appendChild(el);
    setTimeout(() => el.remove(), duration);
}

/* ---------- Dirty Form Tracking ---------- */
function tpMarkDirty() {
    tpDirtyForm = true;
    const badge = document.querySelector('.tp-dirty-badge');
    if (badge) badge.style.display = 'flex';
    const title = document.querySelector('#modalTp .modal-title');
    if (title && !title.textContent.includes('â—')) {
        title.textContent = 'â— ' + title.textContent;
    }
    window.onbeforeunload = (e) => {
        e.preventDefault();
        e.returnValue = 'Ada perubahan yang belum disimpan. Yakin ingin meninggalkan halaman ini?';
    };
}
function tpClearDirty() {
    tpDirtyForm = false;
    const badge = document.querySelector('.tp-dirty-badge');
    if (badge) badge.style.display = 'none';
    const title = document.querySelector('#modalTp .modal-title');
    if (title) title.textContent = title.textContent.replace('â— ', '');
    window.onbeforeunload = null;
}
function tpInitDirtyTracking() {
    const modal = document.getElementById('modalTp');
    if (!modal) return;
    modal.querySelectorAll('input, select, textarea').forEach(input => {
        input.addEventListener('input', tpMarkDirty);
        input.addEventListener('change', tpMarkDirty);
    });
    const form = document.getElementById('formTp');
    if (form) {
        form.addEventListener('submit', tpClearDirty);
    }
    modal.querySelectorAll('.btn-close').forEach(btn => {
        btn.addEventListener('click', (e) => {
            if (tpDirtyForm) {
                e.preventDefault();
                Swal.fire({
                    title: 'Ada perubahan yang belum disimpan',
                    text: 'Yakin ingin membatalkan? Perubahan akan hilang.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, buang perubahan',
                    cancelButtonText: 'Tetap edit',
                    confirmButtonColor: '#ef4444',
                }).then(res => {
                    if (res.isConfirmed) {
                        tpClearDirty();
                        hideModalById('modalTp');
                    }
                });
            }
        });
    });
}

/* ---------- Keyboard Shortcuts ---------- */
document.addEventListener('keydown', (e) => {
    const tag = (e.target.tagName || '').toLowerCase();
    const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
    if (e.key === '?' && !typing && !e.ctrlKey && !e.metaKey && !e.altKey) {
        e.preventDefault();
        showShortcutHelp();
    }
    if ((e.ctrlKey || e.metaKey) && e.key === 'k' && !typing) {
        e.preventDefault();
        const el = document.getElementById('live-search-tp');
        if (el) el.focus();
    }
});

function showShortcutHelp() {
    const html = `
    <div class="tp-shortcut-list">
        <div class="tp-shortcut-item"><span>Cari TP</span><span class="tp-kbd-hint"><kbd>/</kbd></span></div>
        <div class="tp-shortcut-item"><span>Fokus pencarian</span><span class="tp-kbd-hint"><kbd>âŒ˜K</kbd> / <kbd>CtrlK</kbd></span></div>
        <div class="tp-shortcut-item"><span>Simpan TP (dalam modal)</span><span class="tp-kbd-hint"><kbd>âŒ˜Enter</kbd> / <kbd>CtrlEnter</kbd></span></div>
        <div class="tp-shortcut-item"><span>Bersihkan pencarian</span><span class="tp-kbd-hint"><kbd>Esc</kbd></span></div>
        <div class="tp-shortcut-item"><span>Buka bantuan ini</span><span class="tp-kbd-hint"><kbd>?</kbd></span></div>
    </div>
    `;
    Swal.fire({
        title: 'Pintasan Keyboard',
        html: html,
        icon: 'info',
        confirmButtonText: 'Tutup',
        confirmButtonColor: '#4f46e5',
        width: '520px',
    });
}

/* ---------- Filter Chips ---------- */
function updateFilterChips() {
    const chips = document.getElementById('tp-filter-chips');
    if (!chips) return;
    const mapel = document.getElementById('filter-mapel');
    const tingkat = document.getElementById('filter-tingkat');
    const semester = document.getElementById('filter-semester');
    const status = document.getElementById('status');
    const guru = document.getElementById('filter-guru');
    const hasMapel = mapel && mapel.value;
    const hasTingkat = tingkat && tingkat.value;
    const hasSemester = semester && semester.value;
    const hasStatus = status && status.value;
    const hasGuru = guru && guru.value;
    const anyActive = hasMapel || hasTingkat || hasSemester || hasStatus || hasGuru;
    chips.style.display = anyActive ? 'flex' : 'none';
}

function removeTpFilter(type) {
    const url = new URL(window.location.href);
    if (type === 'all') {
        url.searchParams.delete('mapel_id');
        url.searchParams.delete('tingkat');
        url.searchParams.delete('semester');
        url.searchParams.delete('status');
        url.searchParams.delete('id_guru');
    } else if (type === 'mapel') {
        url.searchParams.delete('mapel_id');
    } else if (type === 'tingkat') {
        url.searchParams.delete('tingkat');
    } else if (type === 'semester') {
        url.searchParams.delete('semester');
    } else if (type === 'status') {
        url.searchParams.delete('status');
    } else if (type === 'guru') {
        url.searchParams.delete('id_guru');
    }
    window.location.href = url.toString();
}

/* ---------- Hook into existing $(document).ready ---------- */
$(document).ready(function() {
    updateFilterChips();
    tpInitDirtyTracking();
    const modalTp = document.getElementById('modalTp');
    if (modalTp) {
        modalTp.addEventListener('shown.bs.modal', tpInitDirtyTracking);
    }
});
</script>
@endpush
