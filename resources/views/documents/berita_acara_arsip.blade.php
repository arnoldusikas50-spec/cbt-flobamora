<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Pelaksanaan Ujian</title>
    @include('documents._arsip_preview_styles', ['orientation' => 'portrait'])
    <style>
        p { text-align: justify; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        table.meta td { padding: 3px 0; vertical-align: top; }
        table.meta td.label { width: 32%; }
        table.meta td.sep { width: 3%; }
        table.data th, table.data td { border: 1px solid #000; padding: 5px 7px; font-size: 10.5pt; }
        table.data th { background: #f1f5f9; text-align: left; }
        .nomor { width: 6%; text-align: center; }
        .ttd { width: 100%; margin-top: 24px; break-inside: avoid; page-break-inside: avoid; }
        .ttd td { text-align: center; vertical-align: top; width: 50%; padding: 0 10px; }
        .ttd .space { height: 62px; }
        .foto { margin-top: 14px; }
        .foto img { max-height: 160px; margin-right: 6px; }
        .note { font-size: 9.5pt; color: #475569; }
    </style>
</head>
<body>
@php
    $c = $report->content ?? [];
    $tanggal = format_hari_tanggal_id($c['date'] ?? null);
@endphp

<div class="preview-toolbar no-print">
    <div class="preview-toolbar-title">Pratinjau Cetak — Berita Acara Pelaksanaan Ujian (Standar A4)</div>
    <div class="preview-toolbar-actions">
        <button type="button" class="btn-toolbar btn-toolbar-primary" onclick="window.print()">Cetak Dokumen</button>
        <button type="button" class="btn-toolbar" onclick="window.close()">Tutup</button>
    </div>
</div>

<div class="paper-wrap">
    <div class="paper-sheet">
        @include('documents._arsip_preview_kop', ['app' => $app])

        <div class="doc-title">
            <h2>Berita Acara Pelaksanaan Ujian</h2>
        </div>

<p>
    Yang bertanda tangan di bawah ini, pengawas ruang pelaksanaan
    <strong>{{ $c['schedule_title'] ?? $report->title }}</strong>
    {{ $c['exam_type'] ? '('.$c['exam_type'].')' : '' }} pada:
</p>

<table class="meta">
    <tr><td class="label">Hari / Tanggal</td><td class="sep">:</td><td>{{ $tanggal }}</td></tr>
    <tr><td class="label">Mata Pelajaran</td><td class="sep">:</td><td>{{ $c['subject'] ?? '-' }}</td></tr>
    <tr><td class="label">Ruang</td><td class="sep">:</td><td>{{ $c['room'] ?? '-' }}{{ !empty($c['room_code']) ? ' ('.$c['room_code'].')' : '' }}</td></tr>
    <tr><td class="label">Sesi</td><td class="sep">:</td><td>{{ $c['session'] ?? '-' }}{{ !empty($c['session_code']) ? ' ('.$c['session_code'].')' : '' }}</td></tr>
    <tr><td class="label">Waktu Pelaksanaan</td><td class="sep">:</td><td>{{ $c['start_time'] ?? '-' }} s.d. {{ $c['end_time'] ?? '-' }} {{ zona_waktu_id() }}</td></tr>
</table>

<p>Dengan rincian kehadiran sebagai berikut:</p>

<table class="data">
    <tr>
        <th style="width:40%">Uraian</th>
        <th style="width:20%" class="nomor">Jumlah</th>
        <th style="width:40%">Keterangan</th>
    </tr>
    <tr>
        <td>Peserta seharusnya hadir</td>
        <td class="nomor">{{ $c['expected'] ?? 0 }}</td>
        <td>Sesuai alokasi ruang dan sesi</td>
    </tr>
    <tr>
        <td>Peserta hadir</td>
        <td class="nomor">{{ $c['present'] ?? 0 }}</td>
        <td>Dihitung dari jumlah absen pada daftar hadir</td>
    </tr>
    <tr>
        <td>Peserta tidak hadir</td>
        <td class="nomor">{{ $c['absent'] ?? 0 }}</td>
        <td>&nbsp;</td>
    </tr>
</table>

@if(!empty($c['absences']))
    <p>Peserta yang tidak hadir:</p>
    <table class="data">
        <thead>
            <tr>
                <th class="nomor">No.</th>
                <th>No. Peserta</th>
                <th>Nama</th>
                <th>Kelas</th>
                <th style="width:28%">Alasan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($c['absences'] as $i => $a)
                <tr>
                    <td class="nomor">{{ $i + 1 }}</td>
                    <td>{{ $a['participant_number'] ?? $a['student_id'] ?? '-' }}</td>
                    <td>{{ $a['name'] ?? '-' }}</td>
                    <td>{{ $a['class_name'] ?? '-' }}</td>
                    <td>{{ $a['reason'] ?? '-' }}{{ !empty($a['note']) ? ' ('.$a['note'].')' : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <p>Seluruh peserta yang teralokasi pada ruang dan sesi ini hadir.</p>
@endif

<p>Kendala pelaksanaan dan tindak lanjut:</p>
<table class="data">
    <tr>
        <td style="width:22%">Kendala</td>
        <td>: {{ $c['obstacles'] ?: 'Tidak ada kendala berarti selama pelaksanaan ujian.' }}</td>
    </tr>
    <tr>
        <td>Tindak lanjut</td>
        <td>: {{ $c['solutions'] ?: 'Pelaksanaan ujian berjalan tertib, aman, dan lancar.' }}</td>
    </tr>
</table>

@if(!empty($c['supervisors']))
    <p>Pengawas bertugas:</p>
    <table class="data">
        <thead>
            <tr><th class="nomor">No.</th><th>Nama</th><th style="width:28%">NIP</th></tr>
        </thead>
        <tbody>
            @foreach ($c['supervisors'] as $i => $s)
                <tr>
                    <td class="nomor">{{ $i + 1 }}</td>
                    <td>{{ $s['name'] ?? '-' }}</td>
                    <td>{{ $s['nip'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<table class="ttd">
    <tr>
        <td>
            Mengetahui,<br>Ketua Panitia / koordinator
            <div class="space"></div>
            <strong>{{ $report->supervisor_nip ?: '(............................)' }}</strong><br>
            <span class="note">NIP: {{ $report->supervisor_nip ?: '-' }}</span>
        </td>
        <td>
            {{ $c['room'] ?? '-' }}, {{ $tanggal }}<br>Pengawas Ruang
            <div class="space"></div>
            <strong>{{ $c['proctor_name'] ?? $report->proctor_name ?? '(............................)' }}</strong><br>
            <span class="note">Arsip laporan #{{ $report->id }}</span>
        </td>
    </tr>
</table>

@if(!empty(array_filter($photoUrls)))
    <div class="foto">
        <p class="note">Dokumentasi pelaksanaan:</p>
        @foreach ($photoUrls as $url)
            <img src="{{ $url }}" alt="Dokumentasi pelaksanaan ujian">
        @endforeach
    </div>
@endif

@if($attachmentUrl)
    <p class="note">Lampiran: <a href="{{ $attachmentUrl }}">{{ $attachmentUrl }}</a></p>
@endif

<p class="note">
    Dokumen ini merupakan arsip isian
    {{ $report->uploader?->name ?? '-' }}
    dan tercatat dengan status
    @switch($report->status)
        @case(\App\Models\ExamOfficialReport::STATUS_APPROVED) Disetujui @break
        @case(\App\Models\ExamOfficialReport::STATUS_CORRECTION) Perlu Perbaikan @break
        @default Dalam Penelaahan
    @endswitch
    @if($report->approver)
        oleh {{ $report->approver->name }} pada {{ $report->approved_at?->format('d/m/Y H:i') }}
    @endif
    .
</p>
    </div>
</div>
</body>
</html>
