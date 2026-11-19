@extends('layouts.cbt_admin')

@section('title')
    Detail Impor | {{ $import->file_name }}
@endsection
@section('page-title', 'Detail Impor')
@section('page-icon', 'bi bi-file-earmark-text')
@section('page-subtitle', 'Lihat hasil validasi dan rincian baris yang gagal diimpor')

@section('content')

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="font-bold text-slate-800 mb-0">{{ $import->file_name }}</h6>
            <p class="text-muted small mb-0">{{ ucfirst($import->module) }} · {{ $import->created_at->format('d/m/Y H:i') }}</p>
        </div>
        <span class="status-badge status-{{ str_replace('_', '-', $import->status) }}">
            {{ ucfirst(str_replace('_', ' ', $import->status)) }}
        </span>
    </div>

    <div class="card-body p-4">
        <div class="row g-4">
            <div class="col-md-3">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-center">
                    <div class="text-muted small uppercase font-bold">Total Baris</div>
                    <div class="h4 font-bold text-slate-800">{{ $import->total_rows }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 text-center">
                    <div class="text-emerald-600 small uppercase font-bold">Berhasil</div>
                    <div class="h4 font-bold text-emerald-600">{{ $import->success_rows }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 bg-orange-50 rounded-xl border border-orange-200 text-center">
                    <div class="text-orange-600 small uppercase font-bold">Gagal</div>
                    <div class="h4 font-bold text-orange-600">{{ $import->failed_rows }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 bg-blue-50 rounded-xl border border-blue-200 text-center">
                    <div class="text-blue-600 small uppercase font-bold">Success Rate</div>
                    <div class="h4 font-bold text-blue-600">{{ $import->success_rate }}%</div>
                </div>
            </div>
        </div>

        @if ($import->error_summary && count($import->error_summary) > 0)
            <div class="mt-4">
                <h6 class="font-bold text-slate-800 mb-3">Rincian Kesalahan</h6>
                <div class="table-responsive">
                    <table class="table table-sm doc-table align-middle">
                        <thead>
                            <tr>
                                <th style="width:10%;">Baris</th>
                                <th style="width:25%;">Kolom</th>
                                <th>Pesan Kesalahan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($import->error_summary as $error)
                                <tr>
                                    <td class="font-monospace text-muted">{{ $error['row'] ?? '-' }}</td>
                                    <td class="text-muted small">{{ $error['field'] ?? '-' }}</td>
                                    <td class="text-danger small">{{ $error['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="mt-4">
            <a href="{{ route('cbt.documents.index') }}" class="btn btn-sm btn-outline-secondary px-4">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>
</div>

@endsection
