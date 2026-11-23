@extends('layouts.cbt_admin')

@section('title', 'Cetak Jadwal Tugas Pengawas')
@section('page-title', 'Cetak Jadwal Pengawas')
@section('page-icon', 'bi-calendar-check')
@section('page-subtitle', 'Generate dan cetak jadwal penugasan pengawas ruang CBT dan pembagian ruang')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.admin.cetak') }}">Cetak</a></li>
    <li class="breadcrumb-item active">Jadwal Pengawas</li>
@endsection

@section('content')
<div class="space-y-4">
    {{-- Filter Card --}}
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="bi bi-funnel text-primary-600"></i>Filter Jadwal Penugasan Pengawas
            </h5>
            <div class="flex items-center gap-2">
                <button type="button" id="btn-print"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-sky-700">
                    <i class="bi bi-printer-fill"></i> Cetak / PDF
                </button>
                <a href="{{ route('cbt.admin.cetak') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 no-underline">
                    <i class="bi bi-arrow-left"></i> Kembali ke Pusat Cetak
                </a>
            </div>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Jadwal Asesmen</label>
                    <select id="select-jadwal"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Seluruh Jadwal Ujian —</option>
                        @foreach ($schedules as $sch)
                            <option value="{{ $sch->id }}">{{ $sch->title }} ({{ $sch->questionBank?->subject?->name ?? 'Mapel' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Ruang Ujian</label>
                    <select id="select-ruang"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Seluruh Ruang Ujian —</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Preview Card --}}
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="bi bi-eye-fill text-sky-500"></i>Live Print Preview (Standar A4)
            </h5>
            <x-admin::badge variant="success">Siap Cetak</x-admin::badge>
        </div>
        <div class="overflow-auto bg-slate-100 p-4">
            <div class="flex justify-center">
                <div id="print-preview" class="bg-white p-5 shadow-md" style="width: 210mm; min-height: 297mm; box-sizing: border-box;">
                    <table class="jp-header-table">
                        <tr>
                            <td style="width: 15%; text-align: center;">
                                <img src="{{ $app->urlBerkas('logo_left') ?? asset('assets/img/logo.png') }}" class="jp-logo" onerror="this.style.visibility='hidden'">
                            </td>
                            <td style="width: 70%; text-align: center;">
                                <h4 class="jp-school-name">{{ $app->namaSekolah() }}</h4>
                                <p class="jp-school-addr">{{ $app->address ?? 'Jalan Pendidikan No. 1' }} · NPSN: {{ $app->npsn ?? '-' }}</p>
                            </td>
                            <td style="width: 15%; text-align: center;">
                                <img src="{{ $app->urlBerkas('logo_right') ?? asset('assets/img/logo.png') }}" class="jp-logo" onerror="this.style.visibility='hidden'">
                            </td>
                        </tr>
                    </table>

                    <div class="jp-title">DAFTAR &amp; JADWAL PENGAWAS RUANG UJIAN ASESMEN</div>
                    <div class="text-center mb-3 text-muted small">Tahun Pelajaran {{ date('Y') . '/' . (date('Y') + 1) }}</div>

                    <table class="jp-table">
                        <thead>
                            <tr>
                                <th style="width: 35px;">No</th>
                                <th style="width: 120px;">Hari, Tanggal</th>
                                <th style="width: 90px;">Waktu</th>
                                <th>Mata Pelajaran</th>
                                <th style="width: 80px;">Ruang</th>
                                <th>Nama Pengawas</th>
                                <th style="width: 80px;">Tanda Tangan</th>
                            </tr>
                        </thead>
                        <tbody id="jp-table-body">
                            @forelse ($schedules as $idx => $sch)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $sch->start_time?->translatedFormat('l, d/m/Y') ?? '-' }}</td>
                                    <td class="text-center">{{ $sch->start_time?->format('H:i') ?? '08:00' }} - {{ $sch->end_time?->format('H:i') ?? '10:00' }}</td>
                                    <td><strong>{{ $sch->title }}</strong></td>
                                    <td class="text-center">Ruang 1</td>
                                    <td>{{ $app->proctor_name ?: 'Pengawas Ruang' }}</td>
                                    <td class="text-center text-muted small">{{ $idx + 1 }}. ......</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">Belum ada jadwal asesmen aktif.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <table style="width: 100%; margin-top: 40px; font-size: 9.5pt;">
                        <tr>
                            <td style="width: 60%;"></td>
                            <td style="width: 40%; text-align: center;">
                                <div>{{ $app->city ?? $app->district ?? 'Tempat' }}, {{ now()->translatedFormat('d F Y') }}</div>
                                <div style="font-weight: bold; margin-top: 2px;">Kepala Sekolah,</div>
                                <div style="height: 55px;"></div>
                                <div style="font-weight: bold; text-decoration: underline;">{{ $app->headmaster_name ?? '................................................' }}</div>
                                <div style="font-size: 8pt; color: #475569;">NIP. {{ $app->headmaster_nip ?? '-' }}</div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
    /* Styling Jadwal Pengawas CI4 Parity */
    .jp-header-table {
        width: 100%;
        border-bottom: 2px solid #000;
        padding-bottom: 8px;
        margin-bottom: 14px;
    }
    .jp-logo {
        width: 65px;
        height: 65px;
        object-fit: contain;
    }
    .jp-school-name {
        font-size: 14pt;
        font-weight: 800;
        text-transform: uppercase;
        margin: 0;
        line-height: 1.2;
    }
    .jp-school-addr {
        font-size: 8.5pt;
        color: #334155;
        margin: 2px 0 0 0;
    }
    .jp-title {
        font-size: 13pt;
        font-weight: 800;
        text-align: center;
        text-transform: uppercase;
        margin: 14px 0 4px 0;
    }
    .jp-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 8.5pt;
        margin-top: 10px;
    }
    .jp-table th, .jp-table td {
        border: 1px solid #334155;
        padding: 5px 6px;
    }
    .jp-table th {
        background-color: #f1f5f9;
        text-align: center;
        font-weight: 700;
        text-transform: uppercase;
    }

    /* Print Styles */
    @media print {
        body * {
            visibility: hidden;
        }
        #print-preview, #print-preview * {
            visibility: visible;
        }
        #print-preview {
            position: absolute;
            left: 0;
            top: 0;
            width: 100% !important;
            margin: 0 !important;
            padding: 10mm !important;
            box-shadow: none !important;
        }
        .app-wrapper, .app-sidebar, .app-header, .cbt-page-header, .card, .btn {
            display: none !important;
        }
    }
</style>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('btn-print').addEventListener('click', function () {
            window.print();
        });
    });
</script>
@endsection
