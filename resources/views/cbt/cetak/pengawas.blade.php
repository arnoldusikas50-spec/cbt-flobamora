@extends('layouts.cbt_admin')

@section('title', 'Cetak Jadwal Tugas Pengawas')
@section('page-title', 'Cetak Jadwal Pengawas')
@section('page-icon', 'ri-calendar-check-line')
@section('page-subtitle', 'Generate dan cetak jadwal penugasan pengawas ruang CBT dan pembagian ruang')

@section('content')
@include('cbt.cetak._font_bookman')
<div class="space-y-4">
    {{-- Filter Card --}}
    <div class="no-print rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-filter-3-line text-primary-600"></i>Filter Jadwal Penugasan Pengawas
            </h5>
            <div class="flex items-center gap-2">
                <button type="button" id="btn-print"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-sky-700">
                    <i class="ri ri-printer-fill"></i> Cetak Jadwal
                </button>
                <a href="{{ route('cbt.admin.cetak') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 no-underline">
                    <i class="ri ri-arrow-left-line"></i> Kembali ke Pusat Cetak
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
    <div class="print-preview-card rounded-xl border border-line bg-surface shadow-card">
        <div class="no-print flex items-center justify-between border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-eye-fill text-sky-500"></i>Live Print Preview (Standar A4)
            </h5>
            <x-admin::badge variant="success">Siap Cetak</x-admin::badge>
        </div>
        <div class="print-preview-scroll overflow-auto bg-slate-100 p-4">
            <div class="print-preview-center flex justify-center">
                <div id="print-preview" class="bg-white p-5 shadow-md" style="width: 210mm; min-height: 297mm; box-sizing: border-box;">
                    @if ($kopSekolah = $app->urlBerkas('school_header'))
                        <div style="width:100%;margin-bottom:8px;">
                            <img src="{{ $kopSekolah }}" style="display:block;width:100%;height:auto;max-height:180px;object-fit:contain;" onerror="this.style.visibility='hidden'">
                        </div>
                    @else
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
                    @endif

                    <div class="jp-title">DAFTAR &amp; JADWAL PENGAWAS RUANG UJIAN ASESMEN</div>
                    <div class="text-center mb-3 text-muted text-sm">Tahun Pelajaran {{ date('Y') . '/' . (date('Y') + 1) }}</div>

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
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Memuat data penugasan…</td>
                            </tr>
                        </tbody>
                    </table>

                    <table style="width: 100%; margin-top: 40px; font-size: 9.5pt;">
                        <tr>
                            <td style="width: 60%;"></td>
                            <td style="width: 40%; text-align: center;">
                                <div>{{ $app->city ?? $app->district ?? 'Tempat' }}, {{ format_tanggal_id(now()) }}</div>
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
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        .no-print, .app-sidebar, .app-header, header, aside, nav, footer, .cbt-page-header, .modal, .modal-backdrop {
            display: none !important;
        }
        html, body, .app-wrapper, .app-main, .app-content, .print-preview-card, .print-preview-scroll, .print-preview-center {
            display: block !important;
            position: static !important;
            width: 100% !important;
            min-width: 0 !important;
            height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
            border: none !important;
            box-shadow: none !important;
            overflow: visible !important;
        }
        #print-preview {
            width: 100% !important;
            min-width: 0 !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
        }
        .jp-table thead {
            display: table-header-group;
        }
        .jp-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var rows = [];
        var tbody = document.getElementById('jp-table-body');
        var selectJadwal = document.getElementById('select-jadwal');
        var selectRuang = document.getElementById('select-ruang');

        function esc(s) {
            var d = document.createElement('div');
            d.appendChild(document.createTextNode(s || ''));
            return d.innerHTML;
        }

        function render() {
            var jadwal = selectJadwal.value;
            var ruang = selectRuang.value;
            var filtered = rows.filter(function (r) {
                return (!jadwal || String(r.schedule_id) === jadwal)
                    && (!ruang || String(r.room_id) === ruang);
            });

            if (filtered.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">'
                    + (rows.length === 0 ? 'Belum ada penugasan pengawas pada jadwal aktif.' : 'Tidak ada penugasan yang cocok dengan filter.')
                    + '</td></tr>';
                return;
            }

            // Satu baris per penugasan; nama pengawas digabung bila satu orang
            // ditugaskan beberapa sesi pada ruang yang sama.
            var tbody_html = '';
            filtered.forEach(function (r, i) {
                tbody_html += '<tr>'
                    + '<td class="text-center">' + (i + 1) + '</td>'
                    + '<td>' + esc(r.date || '-') + '</td>'
                    + '<td class="text-center">' + esc((r.start_time || '-') + ' - ' + (r.end_time || '-')) + '</td>'
                    + '<td><strong>' + esc(r.subject || r.schedule_title) + '</strong>'
                    + '<div class="text-muted" style="font-size:7.5pt">' + esc(r.schedule_title) + '</div></td>'
                    + '<td class="text-center">' + esc(r.room_name) + '<div class="text-muted" style="font-size:7.5pt">' + esc(r.session_name) + '</div></td>'
                    + '<td>' + esc(r.nama) + (r.nip ? '<div class="text-muted" style="font-size:7.5pt">NIP ' + esc(r.nip) + '</div>' : '') + '</td>'
                    + '<td class="text-center text-muted text-sm">' + (i + 1) + '. ......</td>'
                    + '</tr>';
            });
            tbody.innerHTML = tbody_html;
        }

        fetch('{{ route('cbt.admin.cetak.jadwal_pengawas') }}', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                rows = (json && json.data) || [];
                render();
            })
            .catch(function () {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Gagal memuat data penugasan. Coba refresh halaman.</td></tr>';
            });

        selectJadwal.addEventListener('change', render);
        selectRuang.addEventListener('change', render);

        document.getElementById('btn-print').addEventListener('click', function () {
            window.print();
        });
    });
</script>
@endsection
