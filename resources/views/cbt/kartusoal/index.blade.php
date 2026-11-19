@extends('layouts.cbt_admin')

@php
    $paginatorCards = $cards ?? $kartus;
    $currentPage   = $paginatorCards->currentPage();
    $totalItems    = $paginatorCards->total();
    $perPageVal    = $per_page ?? 15;
    $noStart       = $paginatorCards->firstItem() ?? 0;
    $noEnd         = $paginatorCards->lastItem()  ?? 0;
    $hasFilter     = (! empty($q) || ! empty($filter_mapel_id) || ! empty($filter_jenis_id)
                    || ! empty($filter_tp_id) || ! empty($filter_smt_id) || ! empty($filter_status));
@endphp

@section('title', 'Kartu Soal')
@section('page-title', 'Kartu Soal')
@section('page-icon', 'bi-collection-play')
@section('page-subtitle')
    <i class="bi bi-calendar3 me-1"></i>{{ $tp_active->year ?? '-' }} &mdash;
    Semester {{ $smt_active->semester ?? ($smt_active->name ?? '-') }} &bull; Kelola Kisi-kisi Kartu Soal dan Paket Butir Ujian
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item active">Kartu Soal</li>
@endsection

@section('styles')
<style>
.pagination-container .page-link {
    border-radius: 8px !important;
    padding: 0.35rem 0.7rem;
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
.pagination-container .page-link:hover:not(.disabled) {
    background-color: #eef2ff;
    border-color: #c7d2fe;
    color: #3730a3;
}
.pagination-container .page-item.active .page-link {
    background-color: #4f46e5 !important;
    border-color: #4f46e5 !important;
    color: #ffffff !important;
    box-shadow: 0 2px 6px rgba(79,70,229,.3);
}
.pagination-container .page-item.disabled .page-link {
    color: #94a3b8;
    background-color: #f8fafc;
    border-color: #e2e8f0;
    pointer-events: none;
}
#tableKartu th {
    font-size: 0.78rem;
    letter-spacing: 0.3px;
    text-transform: uppercase;
}
#tableKartu tr:hover { background-color: #f8fafc !important; }
.ks-revisi-hint { font-size: 0.78rem; }
</style>
@endsection

@section('content')
        {{-- ── Filter Card ── --}}
        <div class="card card-default my-shadow mb-4 border-0 rounded-3 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h6 class="card-title fw-bold mb-0 text-dark">
                        <i class="bi bi-funnel text-primary me-2"></i>Filter Data Kartu Soal
                    </h6>
                    @if($hasFilter)
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle px-3 py-1 rounded-pill small">
                            <i class="bi bi-filter me-1"></i>Filter Aktif
                        </span>
                    @endif
                </div>
            </div>
            <div class="card-body bg-light bg-opacity-50 p-3">
                <form method="GET" action="{{ route('cbt.kartu_soal.index') }}" id="filterForm">
                    <input type="hidden" name="per_page" value="{{ (int) $perPageVal }}">
                    <div class="row g-2 align-items-center">

                        {{-- Search --}}
                        <div class="col-xl-3 col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white border-end-0 rounded-start-3">
                                    <i class="bi bi-search text-muted"></i>
                                </span>
                                <input class="form-control form-control-sm border-start-0 shadow-none rounded-end-3"
                                    name="q" id="inputSearch" value="{{ e($q ?? '') }}"
                                    placeholder="Cari judul, materi, atau guru...">
                            </div>
                        </div>

                        {{-- Mata Pelajaran --}}
                        <div class="col-xl-3 col-md-6">
                            <select class="form-select form-select-sm shadow-none rounded-3" name="mapel_id" onchange="this.form.submit()">
                                <option value="">— Semua Mata Pelajaran —</option>
                                @foreach($mapels ?? [] as $m)
                                    <option value="{{ $m->id }}" {{ (int)($filter_mapel_id ?? 0) == $m->id ? 'selected' : '' }}>
                                        {{ mb_strimwidth($m->name ?? '-', 0, 32, '...') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Jenis Ujian --}}
                        <div class="col-xl-2 col-md-4">
                            <select class="form-select form-select-sm shadow-none rounded-3" name="id_jenis" onchange="this.form.submit()">
                                <option value="">— Semua Jenis Ujian —</option>
                                @foreach($jenis_ujian ?? [] as $j)
                                    <option value="{{ $j->id }}" {{ (int)($filter_jenis_id ?? 0) == $j->id ? 'selected' : '' }}>
                                        {{ $j->name ?? '-' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Status --}}
                        <div class="col-xl-2 col-md-4">
                            <select class="form-select form-select-sm shadow-none rounded-3" name="status" onchange="this.form.submit()">
                                <option value="">— Semua Status —</option>
                                <option value="draft"     {{ ($filter_status ?? '') === 'draft'     ? 'selected' : '' }}>Draft</option>
                                <option value="submitted" {{ ($filter_status ?? '') === 'submitted' ? 'selected' : '' }}>Menunggu Review</option>
                                <option value="approved"  {{ ($filter_status ?? '') === 'approved'  ? 'selected' : '' }}>Disetujui</option>
                                <option value="revisi"    {{ ($filter_status ?? '') === 'revisi'    ? 'selected' : '' }}>Perlu Revisi</option>
                            </select>
                        </div>

                        {{-- Tahun + Semester --}}
                        <div class="col-xl-2 col-md-4 d-flex gap-1">
                            <select class="form-select form-select-sm shadow-none rounded-3" name="tp_id" onchange="this.form.submit()" title="Tahun Pelajaran">
                                <option value="">— Thn —</option>
                                @foreach($tp_options ?? [] as $tp)
                                    <option value="{{ $tp->id }}" {{ (int)($filter_tp_id ?? 0) == $tp->id ? 'selected' : '' }}>
                                        {{ $tp->year ?? '-' }}
                                    </option>
                                @endforeach
                            </select>
                            <select class="form-select form-select-sm shadow-none rounded-3" name="smt_id" onchange="this.form.submit()" style="max-width:85px" title="Semester">
                                <option value="">— Smt —</option>
                                @foreach($smt_options ?? [] as $smt)
                                    <option value="{{ $smt->id }}" {{ (int)($filter_smt_id ?? 0) == $smt->id ? 'selected' : '' }}>
                                        {{ $smt->semester ?? ($smt->name ?? '-') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Actions row --}}
                        <div class="col-12 d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                            <div class="small text-muted">
                                Ditemukan <strong class="text-dark">{{ $totalItems }}</strong> kartu soal
                            </div>
                            <div class="d-flex gap-2">
                                @if($hasFilter)
                                    <a href="{{ route('cbt.kartu_soal.index') }}" class="btn btn-sm btn-outline-danger rounded-pill px-3 d-inline-flex align-items-center shadow-xs" title="Hapus Filter">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                                    </a>
                                @endif
                                <button class="btn btn-sm btn-primary rounded-pill px-4 shadow-sm fw-bold d-inline-flex align-items-center" type="submit">
                                    <i class="bi bi-funnel-fill me-1"></i>Terapkan
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Main Card ── --}}
        <div class="card card-default my-shadow mb-4 border-0 rounded-3 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-circle bg-primary bg-opacity-10 text-primary p-2 d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px">
                        <i class="bi bi-list-columns-reverse fs-5"></i>
                    </span>
                    <div>
                        <h6 class="card-title fw-bold mb-0 text-dark">Daftar Kisi-kisi Kartu Soal</h6>
                        <small class="text-muted">Kelola butir soal dan kloning ke paket bank soal CBT</small>
                    </div>
                </div>

                <div class="card-tools ms-auto d-flex align-items-center gap-2 flex-wrap">
                    <a href="{{ route('cbt.guru.tujuan.index') }}" class="btn btn-outline-info btn-sm rounded-pill px-3 shadow-xs" title="Buka modul Tujuan Pembelajaran">
                        <i class="bi bi-bullseye me-1"></i>Tujuan Pembelajaran
                    </a>
                    <a href="{{ route('cbt.question_banks.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 shadow-xs" title="Buka modul Bank Soal CBT">
                        <i class="bi bi-box-seam me-1"></i>Bank Soal
                    </a>
                    @if($can_manage ?? false)
                        <a href="{{ route('cbt.kartu_soal.create') }}" class="btn btn-primary btn-sm fw-bold rounded-pill px-4 shadow-sm d-inline-flex align-items-center">
                            <i class="bi bi-plus-lg me-1"></i> Buat Kartu Soal Baru
                        </a>
                    @endif
                </div>
            </div>

            <div class="card-body p-0">

                {{-- Floating Bulk Action Bar --}}
                @if($can_manage ?? false)
                <div id="bulkBarKartu" class="d-none align-items-center justify-content-between gap-2 px-3 py-2 bg-warning bg-opacity-10 border-bottom">
                    <div class="small fw-bold text-dark">
                        <span id="bulkCountKartu">0</span> kartu dipilih
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="btnClearBulkKartu">Batalkan</button>
                        <button type="button" class="btn btn-sm btn-danger rounded-pill px-3 fw-bold shadow-sm" id="btnBulkDeleteKartu">
                            <i class="bi bi-trash me-1"></i>Hapus Terpilih
                        </button>
                    </div>
                </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="tableKartu" style="font-size:.875rem">
                        <thead>
                            <tr class="table-light text-nowrap" style="border-bottom:2px solid #e2e8f0">
                                @if($can_manage ?? false)
                                <th class="ps-3 py-3 text-center" style="width:44px">
                                    <input type="checkbox" class="form-check-input" id="checkAllKartu" title="Pilih semua">
                                </th>
                                @endif
                                <th class="ps-4 py-3 text-center text-secondary fw-bold" style="width:60px">No</th>
                                <th class="py-3 text-secondary fw-bold">Informasi Kartu Soal</th>
                                <th class="py-3 text-secondary fw-bold">Mata Pelajaran &amp; Kelas</th>
                                <th class="py-3 text-secondary fw-bold">Jenis &amp; Periode</th>
                                <th class="py-3 text-secondary fw-bold">Penyusun</th>
                                <th class="py-3 text-center text-secondary fw-bold">Estimasi &amp; Butir</th>
                                <th class="pe-4 py-3 text-center text-secondary fw-bold" style="min-width:190px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($cards as $noIdx => $c)
                            @php
                                $wf = strtolower($c->status ?? 'draft');
                                [$wfText,$wfBadge,$wfIcon] = match($wf) {
                                    'approved'  => ['Disetujui',         'bg-success', 'check-circle-fill'],
                                    'submitted' => ['Menunggu Validasi', 'bg-info',    'hourglass-split'],
                                    'revisi'    => ['Perlu Revisi',      'bg-warning', 'exclamation-triangle-fill'],
                                    default     => ['Draft',             'bg-secondary','pencil-fill'],
                                };
                                $bankUsage     = (int) ($c->total_bank_dipakai ?? 0);
                                $revisiNote    = $wf === 'revisi' ? trim((string)($c->approval_note ?? '')) : '';
                                $revisiNoteShort = $revisiNote !== '' ? mb_strimwidth($revisiNote, 0, 110, '…') : '';
                                $uuid          = $c->sync_uuid ?? $c->id;
                                $namaMapel     = $c->subject->name ?? '-';
                                $namaGuru      = $c->creator->name ?? ($c->teacher->name ?? 'Admin');
                                $namaJenis     = $c->examType->name ?? '-';
                                $tahun         = $c->academicYear->year ?? '-';
                                $namaSmt       = $c->academicSemester->semester ?? ($c->academicSemester->name ?? '-');
                                $totalItem     = (int)($c->total_item ?? 0);
                                $totalEst      = $c->items->sum('estimasi_waktu') ?? 0;
                                $no            = ($noStart ?? 1) + $noIdx;
                            @endphp
                            <tr>
                                @if($can_manage ?? false)
                                <td class="ps-3 text-center">
                                    <input type="checkbox" class="form-check-input kartu-check"
                                        value="{{ $uuid }}"
                                        data-locked="{{ $bankUsage > 0 ? '1' : '0' }}"
                                        title="{{ $bankUsage > 0 ? 'Dipakai '.$bankUsage.' bank aktif — hapus biasa dilewati, hapus paksa memutus relasi' : 'Pilih untuk hapus massal' }}">
                                </td>
                                @endif
                                <td class="ps-4 text-center text-muted fw-semibold font-monospace">#{{ str_pad($no, 2, '0', STR_PAD_LEFT) }}</td>

                                {{-- Informasi Kartu Soal --}}
                                <td>
                                    <div class="d-flex flex-column">
                                        <a href="{{ route('cbt.kartu_soal.show', ['id' => $c->id, 'view' => 'html']) }}"
                                            class="fw-bold text-dark text-decoration-none mb-1 text-truncate hover-primary"
                                            style="max-width:300px" title="{{ e($c->judul ?? '') }}">
                                            {{ e($c->judul ?? '') }}
                                        </a>
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            <span class="badge {{ $wfBadge }} bg-opacity-10 text-{{ str_replace('bg-','',$wfBadge) }} border px-2 py-1 rounded-pill" style="font-size:.7rem">
                                                <i class="bi bi-{{ $wfIcon }} me-1"></i>{{ $wfText }}
                                            </span>
                                            @if($bankUsage > 0)
                                                <span class="badge border px-2 py-1 rounded-pill" style="font-size:.7rem;background-color:#f3e8ff;color:#7e22ce;border-color:#e9d5ff" title="Telah dibuat menjadi {{ $bankUsage }} paket bank soal">
                                                    <i class="bi bi-box-seam me-1"></i>Paket Bank ({{ $bankUsage }})
                                                </span>
                                            @endif
                                        </div>
                                        @if($revisiNoteShort !== '')
                                            <div class="small text-warning-emphasis d-flex align-items-start gap-1 ks-revisi-hint mt-1" title="{{ e($revisiNote) }}">
                                                <i class="bi bi-chat-left-quote-fill mt-1 flex-shrink-0"></i>
                                                <span class="fw-semibold text-truncate" style="max-width:300px">{{ e($revisiNoteShort) }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                {{-- Mata Pelajaran & Kelas --}}
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle px-2 py-1 rounded-pill align-self-start fw-semibold" style="font-size:.75rem">
                                            <i class="bi bi-book me-1"></i>{{ e($namaMapel) }}
                                        </span>
                                        @if(!empty($c->level))
                                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle px-2 py-1 rounded-pill align-self-start" style="font-size:.7rem">
                                                <i class="bi bi-building me-1"></i>Kelas {{ e($c->level) }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Jenis & Periode --}}
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <span class="badge bg-light text-dark border px-2 py-1 rounded-pill align-self-start" style="font-size:.72rem">
                                            {{ e($namaJenis) }}
                                        </span>
                                        <small class="text-muted" style="font-size:.75rem">
                                            <i class="bi bi-calendar-event me-1"></i>{{ e($tahun) }} (Smt {{ e($namaSmt) }})
                                        </small>
                                    </div>
                                </td>

                                {{-- Penyusun --}}
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center fw-bold" style="width:32px;height:32px;font-size:.75rem">
                                            {{ strtoupper(substr($namaGuru, 0, 2)) }}
                                        </div>
                                        <div style="line-height:1.25">
                                            <div class="fw-semibold text-dark small">{{ e($namaGuru) }}</div>
                                            <small class="text-muted" style="font-size:.7rem">Penyusun</small>
                                        </div>
                                    </div>
                                </td>

                                {{-- Estimasi & Butir --}}
                                <td class="text-center">
                                    <div class="d-inline-flex flex-column align-items-center">
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle rounded-pill px-2 py-1 mb-1 fw-bold" style="font-size:.75rem">
                                            {{ $totalItem }} Soal
                                        </span>
                                        <span class="small text-muted" style="font-size:.7rem">
                                            <i class="bi bi-clock me-1"></i>{{ $totalEst }} menit
                                        </span>
                                    </div>
                                </td>

                                {{-- Aksi --}}
                                <td class="pe-4 text-center">
                                    <div class="btn-action-group justify-content-center">
                                        <a href="{{ route('cbt.kartu_soal.print_pdf', ['id' => $c->id]) }}"
                                            class="btn btn-action btn-action-status" target="_blank"
                                            title="Cetak PDF Kartu Soal">
                                            <i class="bi bi-printer-fill"></i>
                                        </a>
                                        <a href="{{ route('cbt.kartu_soal.show', ['id' => $c->id, 'view' => 'html']) }}"
                                            class="btn btn-action btn-action-magic"
                                            title="Kelola / Detail Butir Soal">
                                            <i class="bi bi-magic"></i>
                                        </a>
                                        <button type="button" class="btn btn-action btn-action-warning btnGenBankIndex"
                                            data-id="{{ (int)$c->id }}"
                                            data-clean="{{ e(preg_replace('/[^a-zA-Z0-9]/', '', $c->judul ?? 'SOAL')) }}"
                                            data-judul="{{ e($c->judul ?? '') }}"
                                            title="Generate Paket Bank Soal Baru">
                                            <i class="bi bi-box-seam-fill"></i>
                                        </button>
                                        @if($can_manage ?? false)
                                            <a href="{{ route('cbt.kartu_soal.edit', ['id' => $c->id]) }}"
                                                class="btn btn-action btn-action-edit"
                                                title="Edit Master Kartu">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                            <button type="button" class="btn btn-action btn-action-delete btnDeleteKartu"
                                                data-uuid="{{ e($uuid) }}"
                                                data-judul="{{ e($c->judul ?? '') }}"
                                                title="{{ $bankUsage > 0 ? 'Hapus (dipakai '.$bankUsage.' bank aktif)' : 'Hapus Kartu Soal' }}">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <div class="d-flex flex-column align-items-center">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center mb-3"
                                            style="width:72px;height:72px;background:linear-gradient(135deg,#e0e7ff,#c7d2fe)">
                                            <i class="bi bi-inbox text-primary" style="font-size:2rem"></i>
                                        </div>
                                        <h6 class="fw-bold text-dark mb-1">Belum ada data Kartu Soal</h6>
                                        <p class="text-muted small mb-3 mx-auto" style="max-width:380px">
                                            Silakan buat master kartu soal baru untuk mulai menyusun butir kisi-kisi dan paket ujian.
                                        </p>
                                        @if($can_manage ?? false)
                                            <a href="{{ route('cbt.kartu_soal.create') }}" class="btn btn-primary btn-sm rounded-pill px-4 shadow-sm">
                                                <i class="bi bi-plus-lg me-1"></i>Buat Kartu Soal
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ── Card Footer: Pagination ── --}}
            <div class="card-footer bg-white border-top py-3 px-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pagination-container">
                    <div class="d-flex align-items-center flex-wrap gap-2 small text-muted">
                        <div>
                            Menampilkan <span class="fw-bold text-dark">{{ $noStart ?: 0 }}</span>
                            – <span class="fw-bold text-dark">{{ $noEnd ?: 0 }}</span>
                            dari <span class="fw-bold text-dark">{{ $totalItems }}</span> data Kartu Soal
                        </div>
                        <div class="d-flex align-items-center ms-sm-2">
                            <span>Tampilkan</span>
                            <select id="selectPerPage" class="form-select form-select-sm d-inline-block w-auto mx-1 shadow-none rounded-2 border-secondary-subtle" onchange="changePerPage(this.value)">
                                @foreach([10,15,20,25,50,100] as $pp)
                                    <option value="{{ $pp }}" {{ (int)$perPageVal === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                                @endforeach
                            </select>
                            <span>baris</span>
                        </div>
                    </div>

                    @if($cards->lastPage() > 1)
                    <nav aria-label="Navigasi Halaman Kartu Soal">
                        <ul class="pagination pagination-sm mb-0 gap-1">
                            {{-- First & Prev --}}
                            <li class="page-item {{ $cards->onFirstPage() ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ $cards->url(1) }}" title="Halaman Pertama"><i class="bi bi-chevron-double-left"></i></a>
                            </li>
                            <li class="page-item {{ $cards->onFirstPage() ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ $cards->previousPageUrl() }}" title="Sebelumnya"><i class="bi bi-chevron-left"></i></a>
                            </li>
                            {{-- Smart window --}}
                            @php
                                $startPage = max(1, $currentPage - 2);
                                $endPage   = min($cards->lastPage(), $currentPage + 2);
                            @endphp
                            @if($startPage > 1)
                                <li class="page-item"><a class="page-link" href="{{ $cards->url(1) }}">1</a></li>
                                @if($startPage > 2)<li class="page-item disabled"><span class="page-link border-0">…</span></li>@endif
                            @endif
                            @for($p = $startPage; $p <= $endPage; $p++)
                                <li class="page-item {{ $p == $currentPage ? 'active' : '' }}">
                                    <a class="page-link" href="{{ $cards->url($p) }}">{{ $p }}</a>
                                </li>
                            @endfor
                            @if($endPage < $cards->lastPage())
                                @if($endPage < $cards->lastPage() - 1)<li class="page-item disabled"><span class="page-link border-0">…</span></li>@endif
                                <li class="page-item"><a class="page-link" href="{{ $cards->url($cards->lastPage()) }}">{{ $cards->lastPage() }}</a></li>
                            @endif
                            {{-- Next & Last --}}
                            <li class="page-item {{ $cards->hasMorePages() ? '' : 'disabled' }}">
                                <a class="page-link" href="{{ $cards->nextPageUrl() }}" title="Selanjutnya"><i class="bi bi-chevron-right"></i></a>
                            </li>
                            <li class="page-item {{ $cards->hasMorePages() ? '' : 'disabled' }}">
                                <a class="page-link" href="{{ $cards->url($cards->lastPage()) }}" title="Terakhir"><i class="bi bi-chevron-double-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                    @endif
                </div>
            </div>

            <div class="bg-light bg-opacity-50 border-top p-3 rounded-bottom-3">
                <small class="text-muted d-flex align-items-center gap-2">
                    <i class="bi bi-info-circle-fill text-primary"></i>
                    <span>Kartu Soal adalah kisi-kisi master yang dapat di-generate menjadi <strong>Paket Bank Soal CBT</strong> secara otomatis atau diekspor ke format dokumen cetak resmi.</span>
                </small>
            </div>
        </div>

{{-- ── Modal Generate Bank Soal Baru ── --}}
<div class="modal" id="modalIndexGenBank" role="dialog" aria-modal="true" tabindex="-1"
     x-show="$store.modals.open === '#modalIndexGenBank'" x-cloak x-transition.opacity
     :class="$store.modals.open === '#modalIndexGenBank' ? 'show' : ''"
     @click.self="$store.modals.hide()">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 my-shadow rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white py-3 px-4">
                <h5 class="modal-title fw-bold fs-6" id="modalIdxGenTitle">
                    <i class="bi bi-box-seam me-2"></i>Buat Paket Soal / Bank Soal Baru
                </h5>
                <button type="button" class="btn-close btn-close-white" @click="$store.modals.hide()" aria-label="Close"></button>
            </div>
            <form id="formIndexGenBank" onsubmit="submitIndexGenBank(event)">
                @csrf
                <input type="hidden" name="kartu_id" id="idx_kartu_id" value="">
                <div class="modal-body p-4">
                    <div class="alert alert-info bg-info bg-opacity-10 border-info border-opacity-25 rounded-3 small mb-3">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Fitur ini akan membuat <strong>Paket Soal Baru (Bank Soal)</strong> dan secara otomatis mengkloning butir soal dari Kisi-kisi Kartu Soal <strong id="idx_target_judul"></strong>.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">Kode Bank Soal / Paket <span class="text-danger">*</span></label>
                        <input type="text" name="bank_kode" id="idx_bank_kode" class="form-control rounded-3" placeholder="Contoh: PAS-MAT11-A" required>
                        <small class="text-muted">Kode unik paket soal ujian.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">Nama Paket Soal</label>
                        <input type="text" name="bank_nama" id="idx_bank_nama" class="form-control rounded-3" placeholder="Contoh: Paket Soal A - PAS Matematika Kelas 11">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">Jenis Sub-Tes</label>
                        <select name="subtes_code" id="idx_subtes_code" class="form-select rounded-3">
                            <option value="GENERAL">📘 General / Reguler (CBT biasa)</option>
                            <option value="BIN">🇮🇩 Bahasa Indonesia</option>
                            <option value="MTK">➗ Matematika</option>
                            <option value="BING">🇬🇧 Bahasa Inggris</option>
                            <option value="FIS">⚛️ Fisika</option>
                            <option value="KIM">🧪 Kimia</option>
                            <option value="BIO">🧬 Biologi</option>
                            <option value="GEO">🌍 Geografi</option>
                            <option value="EKO">📈 Ekonomi</option>
                            <option value="SEJ">🏛️ Sejarah</option>
                            <option value="SOS">👥 Sosiologi</option>
                            <option value="PPN">🛡️ Pendidikan Pancasila</option>
                            <option value="INF">💻 Informatika</option>
                            <option value="KEAHLIAN">🛠️ Mapel Keahlian SMK</option>
                            <option value="VERBAL">🧠 Penalaran Verbal</option>
                            <option value="KUANTITATIF">🧮 Penalaran Kuantitatif</option>
                            <option value="LOGIS">🔗 Penalaran Logis &amp; Spasial</option>
                            <option value="LITERASI">📖 Literasi Membaca</option>
                            <option value="NUMERASI">📊 Literasi Numerasi &amp; Data</option>
                        </select>
                        <small class="text-muted">Pilih sub-tes untuk pengelompokan bank soal.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">Pilihan Butir Soal yang Di-generate</label>
                        <select name="mode_soal" id="idx_mode_soal" class="form-select rounded-3">
                            <option value="all">🟢 Semua Soal (100% Butir Kisi-kisi)</option>
                            <option value="ganjil">🔵 Nomor Ganjil Sahaja (Paket A)</option>
                            <option value="genap">🟠 Nomor Genap Sahaja (Paket B)</option>
                        </select>
                    </div>

                    <div class="card bg-light border-0 p-3 mb-3 rounded-3">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="acak_opsi" id="idx_acak_opsi" value="1">
                            <label class="form-check-label small fw-bold text-dark ms-1" for="idx_acak_opsi">
                                Acak Urutan Pilihan Jawaban (A-E)
                            </label>
                        </div>
                    </div>

                    <div class="mb-0">
                        <input type="hidden" name="jumlah_paket" value="1">
                        <small class="text-muted">Paket A = kloning butir kartu. Untuk Paket B, generate lagi dengan mode Nomor Genap.</small>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4 border-top-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 fw-bold shadow-sm" id="btnSubmitIdxGenBank">
                        <i class="bi bi-box-seam me-1"></i>Buat Paket Soal Baru
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Overlay Progress Generate --}}
<div class="modal" id="modalIdxGenBankProgress" role="dialog" aria-modal="true" tabindex="-1"
     x-show="$store.modals.open === '#modalIdxGenBankProgress'" x-cloak x-transition.opacity
     :class="$store.modals.open === '#modalIdxGenBankProgress' ? 'show' : ''">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4 text-center p-4">
            <div class="spinner-border text-primary" style="width:3rem;height:3rem" role="status"></div>
            <h6 class="mt-3 mb-1 fw-bold">Membuat paket soal...</h6>
            <p class="text-muted small mb-2" id="idx_gen_bank_progress_txt">Menyiapkan paket...</p>
            <div class="progress" style="height:6px">
                <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width:100%"></div>
            </div>
            <p class="text-muted small mt-3 mb-0">Bisa memakan waktu beberapa menit. <strong>Jangan tutup halaman</strong> selama proses berjalan.</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function changePerPage(val) {
    const form = document.getElementById('filterForm');
    if (form) {
        form.querySelector('input[name="per_page"]').value = val;
        form.submit();
    } else {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', val);
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }
}

$(function () {
    const deleteUrl   = @json(route('cbtkartusoal.delete'));
    const bulkDeleteUrl = @json(route('cbtkartusoal.bulk_delete'));
    const generateUrl = @json(route('cbtkartusoal.generate_bank_from_kartu'));

    // ── Bulk bar logic ──────────────────────────────────────────────────────
    function updateBulkBar() {
        const checked = $('.kartu-check:checked');
        const n = checked.length;
        $('#bulkCountKartu').text(n);
        const bar = $('#bulkBarKartu');
        n > 0 ? bar.removeClass('d-none').addClass('d-flex') : bar.addClass('d-none').removeClass('d-flex');
        const total = $('.kartu-check').length;
        $('#checkAllKartu').prop('checked', total > 0 && n === total);
    }

    $(document).on('change', '#checkAllKartu', function () {
        $('.kartu-check').prop('checked', $(this).is(':checked'));
        updateBulkBar();
    });
    $(document).on('change', '.kartu-check', updateBulkBar);
    $(document).on('click', '#btnClearBulkKartu', function () {
        $('.kartu-check').prop('checked', false);
        updateBulkBar();
    });

    // ── Bulk Delete ─────────────────────────────────────────────────────────
    $(document).on('click', '#btnBulkDeleteKartu', function () {
        const uuids = $('.kartu-check:checked').map(function () { return $(this).val(); }).get();
        if (!uuids.length) { showError('Pilih minimal satu kartu soal.'); return; }

        const proceed = (force) => {
            $.ajax({
                url: bulkDeleteUrl,
                type: 'POST',
                dataType: 'json',
                data: { uuids: uuids, force: force ? 1 : 0, _token: $('meta[name="csrf-token"]').attr('content') },
                success(res) {
                    if (res && res.status) {
                        let detail = res.message || 'Bulk delete selesai.';
                        const skipLocked  = (res.data?.skipped_locked  || []).length;
                        const skipForbid  = (res.data?.skipped_forbidden || []).length;
                        if (skipLocked || skipForbid) {
                            detail += `<br><small class="text-muted">${skipLocked} terkunci bank soal, ${skipForbid} ditolak.</small>`;
                        }
                        if (skipLocked > 0 && !force && typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'info', title: 'Sebagian Terkunci',
                                html: detail + `<br><br>Hapus paksa ${skipLocked} kartu terkunci? Relasi kartu-bank akan diputus.`,
                                showCancelButton: true,
                                confirmButtonColor: '#ef4444', confirmButtonText: 'Ya, Hapus Paksa',
                                cancelButtonText: 'Tidak', reverseButtons: true
                            }).then(r => r.isConfirmed ? proceed(true) : window.location.reload());
                            return;
                        }
                        typeof Swal !== 'undefined'
                            ? Swal.fire({ icon: 'success', title: 'Selesai', html: detail, timer: 2500, showConfirmButton: false }).then(() => window.location.reload())
                            : window.location.reload();
                    } else {
                        showError(res?.message || 'Gagal menghapus massal.');
                    }
                },
                error(xhr) { showError(xhr?.responseJSON?.message || 'Gagal menghapus massal.'); }
            });
        };

        typeof Swal !== 'undefined'
            ? Swal.fire({ title: `Hapus ${uuids.length} Kartu Soal?`, text: 'Kartu yang dipakai bank soal aktif akan dilewati otomatis.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#64748b', confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal', reverseButtons: true }).then(r => { if (r.isConfirmed) proceed(); })
            : (confirm(`Hapus ${uuids.length} kartu soal?`) && proceed());
    });

    // ── Single Delete ────────────────────────────────────────────────────────
    $(document).on('click', '.btnDeleteKartu', function () {
        const uuid  = String($(this).data('uuid') || '');
        const judul = String($(this).data('judul') || '');
        if (!uuid) { showError('UUID kartu tidak valid.'); return; }

        const proceed = (force) => {
            $.ajax({
                url: deleteUrl, type: 'POST', dataType: 'json',
                data: { uuid, force: force ? 1 : 0, _token: $('meta[name="csrf-token"]').attr('content') },
                success(res) {
                    if (res?.status) {
                        typeof Swal !== 'undefined'
                            ? Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message || 'Kartu soal berhasil dihapus.', timer: 1500, showConfirmButton: false }).then(() => window.location.reload())
                            : window.location.reload();
                    } else {
                        showError(res?.message || 'Gagal menghapus kartu soal.');
                    }
                },
                error(xhr) {
                    const resp = xhr?.responseJSON;
                    if (xhr?.status === 422 && resp?.data?.can_force && typeof Swal !== 'undefined') {
                        const n = resp.data.bank_count || 0;
                        Swal.fire({
                            title: `Dipakai ${n} Bank Aktif`,
                            html: (resp.message || '') + '<br><br>Hapus paksa akan <b>memutus relasi</b> kartu-bank (bank tetap ada, kolom kartu_soal_id dikosongkan). Lanjutkan?',
                            icon: 'warning', showCancelButton: true,
                            confirmButtonColor: '#ef4444', confirmButtonText: 'Ya, Hapus Paksa',
                            cancelButtonColor: '#64748b', cancelButtonText: 'Batal', reverseButtons: true
                        }).then(r => r.isConfirmed && proceed(true));
                    } else {
                        showError(resp?.message || 'Gagal menghapus kartu soal.');
                    }
                }
            });
        };

        typeof Swal !== 'undefined'
            ? Swal.fire({ title: 'Hapus Kartu Soal?', text: judul ? `Kartu "${judul}" akan dihapus permanen.` : 'Data kartu soal akan dihapus permanen.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#64748b', confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal', reverseButtons: true }).then(r => r.isConfirmed && proceed())
            : (confirm('Hapus kartu soal ini?') && proceed());
    });

    // ── Open Generate Modal ──────────────────────────────────────────────────
    $(document).on('click', '.btnGenBankIndex', function () {
        const idKartu   = $(this).data('id');
        const cleanJudul = String($(this).data('clean') || 'SOAL');
        const rawJudul  = String($(this).data('judul') || 'Kartu Soal');

        $('#idx_kartu_id').val(idKartu);
        $('#idx_target_judul').text(rawJudul);
        $('#idx_bank_kode').val(cleanJudul + '-A');
        $('#idx_bank_nama').val('Paket Soal A - ' + rawJudul);
        $('#idx_mode_soal').val('all');
        $('#idx_acak_opsi').prop('checked', false);

        Alpine.store('modals').show('#modalIndexGenBank');
    });

    function showError(msg) {
        typeof Swal !== 'undefined'
            ? Swal.fire('Gagal', msg || 'Terjadi kesalahan sistem.', 'error')
            : alert(msg || 'Terjadi kesalahan sistem.');
    }
});

function submitIndexGenBank(e) {
    e.preventDefault();
    const kode = String($('#idx_bank_kode').val() || '').trim();
    if (!kode) { Swal.fire('Kode Belum Diisi', 'Isi kode bank soal / paket terlebih dahulu.', 'warning'); return; }

    const btn = $('#btnSubmitIdxGenBank');
    btn.prop('disabled', true);
    showIdxGenBankProgress('Menyiapkan paket kloning...');

    $.ajax({
        url: @json(route('cbtkartusoal.generate_bank_from_kartu')),
        type: 'POST',
        data: $('#formIndexGenBank').serialize(),
        dataType: 'json',
        timeout: 600000,
        success(resp) {
            hideIdxGenBankProgress();
            btn.prop('disabled', false);
            if (resp.status || resp.success) {
                Alpine.store('modals').hide();
                Swal.fire({
                    icon: 'success', title: 'Paket Soal Terbuat!',
                    html: resp.message || 'Paket soal berhasil dibuat.',
                    showCancelButton: true,
                    confirmButtonText: '<i class="bi bi-folder-symlink me-1"></i>Buka Bank Soal',
                    cancelButtonText: 'Tetap di Sini',
                    confirmButtonColor: '#4f46e5'
                }).then(r => {
                    const url = resp.data?.url_detail || resp.redirect;
                    if (r.isConfirmed && url) window.location.href = url;
                });
            } else {
                Swal.fire('Gagal Membuat Paket', resp.message || 'Terjadi kesalahan.', 'error');
            }
        },
        error(xhr, status) {
            hideIdxGenBankProgress();
            btn.prop('disabled', false);
            const msg = xhr?.responseJSON?.message || (status === 'timeout' ? 'Proses terlalu lama.' : 'Gagal menghubungi server.');
            Swal.fire('Error', msg, 'error');
        }
    });
}

function showIdxGenBankProgress(txt) {
    $('#idx_gen_bank_progress_txt').text(txt || 'Menyiapkan paket...');
    Alpine.store('modals').show('#modalIdxGenBankProgress');
}
function hideIdxGenBankProgress() {
    if (window.Alpine && Alpine.store('modals').open === '#modalIdxGenBankProgress') {
        Alpine.store('modals').hide();
    }
}
</script>
@endpush
