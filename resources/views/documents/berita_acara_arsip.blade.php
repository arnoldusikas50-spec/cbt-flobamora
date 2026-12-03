<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Pelaksanaan Ujian</title>
    @include('documents._arsip_preview_styles', ['orientation' => 'portrait'])
    <style>
        body { font-size: 10.5pt; line-height: 1.45; }
        p { text-align: justify; margin: 6px 0; }
        .ba-title {
            text-align: center;
            font-size: 12.5pt;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 10px 0 12px;
        }
        table.ba-meta {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 10px;
        }
        table.ba-meta td {
            padding: 1.5px 2px;
            vertical-align: top;
            font-size: 10pt;
        }
        table.ba-meta td.num { width: 18px; }
        table.ba-meta td.label { width: 175px; }
        table.ba-meta td.sep { width: 12px; text-align: center; }
        table.ba-data {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 12px;
        }
        table.ba-data th, table.ba-data td {
            border: 1px solid #000;
            padding: 4px 6px;
            font-size: 9.5pt;
            vertical-align: middle;
        }
        table.ba-data th {
            background: #f8fafc;
            text-align: center;
            font-weight: 700;
        }
        .ba-notes-box {
            border: 1px solid #000;
            min-height: 54px;
            padding: 8px 10px;
            margin: 6px 0 16px;
            font-size: 10pt;
            text-transform: uppercase;
        }
        table.ba-sig {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        table.ba-sig td {
            padding: 3px 4px;
            vertical-align: bottom;
            font-size: 9.5pt;
        }
        table.ba-sig td.sig-num { width: 18px; vertical-align: top; }
        table.ba-sig td.sig-role { width: 110px; vertical-align: top; }
        table.ba-sig td.sig-sep { width: 10px; vertical-align: top; }
        table.ba-sig td.sig-name { vertical-align: top; }
        table.ba-sig td.sig-ttd { width: 180px; text-align: center; vertical-align: bottom; padding-bottom: 6px; }
        .sig-line {
            border-bottom: 1px solid #000;
            width: 145px;
            margin: 26px auto 0;
            height: 1px;
        }
        .sig-img {
            max-height: 44px;
            max-width: 130px;
            object-fit: contain;
            display: block;
            margin: 0 auto -22px;
        }
        .ba-footer {
            border-top: 1px solid #94a3b8;
            margin-top: 18px;
            padding-top: 4px;
            display: flex;
            justify-content: space-between;
            font-size: 8pt;
            font-style: italic;
            color: #334155;
        }
        .foto { margin-top: 14px; }
        .foto img { max-height: 140px; margin-right: 6px; border: 1px solid #cbd5e1; }
        .note { font-size: 9pt; color: #475569; }
    </style>
</head>
<body>
@php
    $c = $report->content ?? [];
    $tglRaw = $c['date'] ?? $report->exam_date?->toDateString();
    $hari = format_tanggal_id($tglRaw, 'l');
    $tglAngka = format_tanggal_id($tglRaw, 'd');
    $bulan = format_tanggal_id($tglRaw, 'F');
    $tahun = format_tanggal_id($tglRaw, 'Y');
    $jenisUjian = $c['exam_type'] ?: ($c['schedule_title'] ?? $report->title);
    $mapel = $c['subject'] ?? '-';
    $durasi = $report->schedule?->duration_minutes ? $report->schedule->duration_minutes.' menit' : '-';

    $scopeIds = array_values(array_filter((array) ($report->schedule?->questionBank?->classrooms_scope ?? [])));
    $kelasPeserta = $scopeIds !== []
        ? \App\Models\Classroom::whereIn('id', $scopeIds)->orderBy('name')->pluck('name')->implode(', ')
        : collect($c['absences'] ?? [])->pluck('class_name')->filter()->unique()->implode(', ');
    if ($kelasPeserta === '') {
        $kelasPeserta = '-';
    }

    $absences = (array) ($c['absences'] ?? []);
    $absentListText = collect($absences)
        ->map(fn ($a) => trim(($a['participant_number'] ?? $a['student_id'] ?? '-').' ('.($a['name'] ?? '-').')'))
        ->implode(', ');

    $supervisors = (array) ($c['supervisors'] ?? []);
    $pengawasNama = collect($supervisors)->pluck('name')->filter()->implode(', ')
        ?: ($c['proctor_name'] ?? $report->proctor_name ?? '-');
    $pengawasNip = $supervisors[0]['nip'] ?? '-';
    $proktorNama = $app->proctor_name ?: ($c['proctor_name'] ?? '-');
    $proktorNip = $app->proctor_nip ?: '-';
    $kepsekNama = $app->headmaster_name ?: '-';
    $kepsekNip = $app->headmaster_nip ?: '-';
    $ttdKepsek = $app->urlBerkas('headmaster_signature');

    $catatanList = array_filter([
        $c['obstacles'] ?? null,
        $c['solutions'] ?? null,
    ]);
    $catatanText = $catatanList !== []
        ? implode(' — ', $catatanList)
        : 'Pelaksanaan ujian berjalan lancar, aman dan tertib.';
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

        <div class="ba-title">BERITA ACARA</div>

        <p style="text-indent: 24px;">
            Pada hari ini <strong>{{ $hari }}</strong> tanggal <strong>{{ $tglAngka }}</strong> bulan <strong>{{ $bulan }}</strong> tahun <strong>{{ $tahun }}</strong>
            telah diselenggarakan <strong>{{ $jenisUjian }}</strong> untuk Mata Pelajaran <strong>{{ $mapel }}</strong>
            dari pukul <strong>{{ $c['start_time'] ?? '-' }}</strong> sampai dengan pukul <strong>{{ $c['end_time'] ?? '-' }}</strong>
        </p>

        <table class="ba-meta">
            <tr><td class="num">1.</td><td class="label">Pada Sekolah</td><td class="sep">:</td><td>{{ $app->namaSekolah() }}</td></tr>
            <tr><td></td><td class="label">Ruang</td><td class="sep">:</td><td>{{ $c['room'] ?? '-' }}{{ !empty($c['room_code']) ? ' ('.$c['room_code'].')' : '' }}</td></tr>
            <tr><td></td><td class="label">Sesi</td><td class="sep">:</td><td>{{ $c['session'] ?? '-' }}{{ !empty($c['session_code']) ? ' ('.$c['session_code'].')' : '' }}</td></tr>
            <tr><td></td><td class="label">Kelas Peserta</td><td class="sep">:</td><td>{{ $kelasPeserta }}</td></tr>
            <tr><td></td><td class="label">Durasi Ujian</td><td class="sep">:</td><td>{{ $durasi }}</td></tr>
            <tr><td></td><td class="label">Jumlah Peserta Seharusnya</td><td class="sep">:</td><td>{{ $c['expected'] ?? 0 }} orang</td></tr>
            <tr><td></td><td class="label">Jumlah Peserta Hadir</td><td class="sep">:</td><td>{{ $c['present'] ?? 0 }} orang</td></tr>
            <tr><td></td><td class="label">Jumlah Peserta Tidak Hadir</td><td class="sep">:</td><td>{{ $c['absent'] ?? 0 }} orang</td></tr>
            <tr><td></td><td class="label">Nomor Peserta Tidak Hadir</td><td class="sep">:</td><td>{{ $absentListText !== '' ? $absentListText : '-' }}</td></tr>
            <tr><td></td><td class="label">Rincian Ketidakhadiran</td><td class="sep">:</td><td>{{ $absences !== [] ? '' : '...........................................................' }}</td></tr>
            <tr><td></td><td class="label">Pengawas Ujian</td><td class="sep">:</td><td>{{ $pengawasNama }}</td></tr>
        </table>

        @if($absences !== [])
            <table class="ba-data">
                <thead>
                    <tr>
                        <th style="width: 34px;">No</th>
                        <th>Nama Siswa</th>
                        <th style="width: 110px;">Nomor Peserta</th>
                        <th style="width: 75px;">Kelas</th>
                        <th style="width: 85px;">Alasan</th>
                        <th style="width: 165px;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($absences as $i => $a)
                        <tr>
                            <td style="text-align: center;">{{ $i + 1 }}</td>
                            <td>{{ $a['name'] ?? '-' }}</td>
                            <td style="text-align: center;">{{ $a['participant_number'] ?? $a['student_id'] ?? '-' }}</td>
                            <td style="text-align: center;">{{ $a['class_name'] ?? '-' }}</td>
                            <td style="text-align: center;">{{ $a['reason'] ?? '-' }}</td>
                            <td>{{ !empty($a['note']) ? $a['note'] : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <p style="margin-top: 8px;">
            2. &nbsp;Catatan selama <strong>{{ $jenisUjian }}</strong> berlangsung :
        </p>
        <div class="ba-notes-box">{{ $catatanText }}</div>

        <table class="ba-sig">
            <tr>
                <td colspan="4"></td>
                <td class="sig-ttd" style="font-weight: 700; padding-bottom: 2px;">TTD</td>
            </tr>
            <tr>
                <td class="sig-num">1.</td>
                <td class="sig-role">Pengawas</td>
                <td class="sig-sep">:</td>
                <td class="sig-name">
                    <div>{{ $pengawasNama }}</div>
                    <div style="margin-top: 2px;">NIP. &nbsp;&nbsp;: {{ $pengawasNip }}</div>
                </td>
                <td class="sig-ttd">
                    <div class="sig-line"></div>
                </td>
            </tr>
            <tr>
                <td class="sig-num">2.</td>
                <td class="sig-role">Proktor</td>
                <td class="sig-sep">:</td>
                <td class="sig-name">
                    <div>{{ $proktorNama }}</div>
                    <div style="margin-top: 2px;">NIP. &nbsp;&nbsp;: {{ $proktorNip }}</div>
                </td>
                <td class="sig-ttd">
                    <div class="sig-line"></div>
                </td>
            </tr>
            <tr>
                <td class="sig-num">3.</td>
                <td class="sig-role">Kepala Sekolah</td>
                <td class="sig-sep">:</td>
                <td class="sig-name">
                    <div>{{ $kepsekNama }}</div>
                    <div style="margin-top: 2px;">NIP. &nbsp;&nbsp;: {{ $kepsekNip }}</div>
                </td>
                <td class="sig-ttd">
                    @if ($ttdKepsek)
                        <img src="{{ $ttdKepsek }}" alt="TTD Kepala Sekolah" class="sig-img" onerror="this.style.display='none'">
                    @endif
                    <div class="sig-line"></div>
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

        <div class="ba-footer">
            <span>Dokumen ini ditandatangani secara digital</span>
            <span>dicetak pada : {{ format_tanggal_waktu_id(now(), 'd F Y H:i', false) }}</span>
        </div>
    </div>
</div>
</body>
</html>
