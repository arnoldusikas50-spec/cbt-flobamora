<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Harian Pelaksanaan Ujian</title>
    @include('documents._arsip_preview_styles', ['orientation' => 'landscape'])
    <style>
        body { font-size: 11pt; line-height: 1.45; }
        h4 { font-size: 11.5pt; margin: 16px 0 6px; text-transform: uppercase; letter-spacing: .3px; }
        p { margin: 6px 0; text-align: justify; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #000; padding: 3px 6px; font-size: 10pt; vertical-align: top; }
        th { background: #f1f5f9; text-align: left; }
        .c { text-align: center; }
        .ringkasan td { border: none; padding: 2px 8px 2px 0; font-size: 11pt; }
        .ringkasan td.nilai { font-weight: bold; }
        .ttd { width: 100%; margin-top: 22px; break-inside: avoid; page-break-inside: avoid; }
        .ttd td { border: none; text-align: center; vertical-align: top; width: 33.33%; }
        .space { height: 66px; }
        .kosong { font-style: italic; color: #555; }
    </style>
</head>
<body>
@php
    $total = $laporan['total'];
    $rentang = $laporan['rentang_waktu'];
    $statusLaporan = [0 => 'Penelaahan', 1 => 'Disetujui', 2 => 'Perlu perbaikan'];
@endphp

<div class="preview-toolbar no-print">
    <div class="preview-toolbar-title">Pratinjau Cetak — Laporan Harian Pelaksanaan Ujian (Standar A4 Landscape)</div>
    <div class="preview-toolbar-actions">
        <button type="button" class="btn-toolbar btn-toolbar-primary" onclick="window.print()">Cetak Dokumen</button>
        <button type="button" class="btn-toolbar" onclick="window.close()">Tutup</button>
    </div>
</div>

<div class="paper-wrap">
    <div class="paper-sheet">
        @include('documents._arsip_preview_kop', ['app' => $app])

        <div class="doc-title">
            <h2>Laporan Harian Pelaksanaan Ujian</h2>
            <h3>Tanggal {{ $laporan['tanggal_indonesia'] }}</h3>
        </div>

<h4>A. Ringkasan Kehadiran</h4>
<table class="ringkasan">
    <tr>
        <td>Jumlah seharusnya hadir</td><td class="nilai">{{ $total['total_seharusnya'] }}</td>
        <td>Peserta hadir</td><td class="nilai">{{ $total['total_hadir'] }}</td>
        <td>Tidak hadir</td><td class="nilai">{{ $total['total_tidak_hadir'] }}</td>
    </tr>
    <tr>
        <td>Peserta mulai ujian (sistem)</td><td class="nilai">{{ $total['total_mulai'] }}</td>
        <td>Kehadiran</td>
        <td class="nilai">{{ $total['persentase_hadir'] === null ? '-' : $total['persentase_hadir'].'%' }}</td>
        <td>Sesi belum dilaporkan</td><td class="nilai">{{ $total['sesi_kosong'] }}</td>
    </tr>
    <tr>
        <td>Waktu</td><td class="nilai">{{ ($rentang['jam_mulai'] ?? '-') }} – {{ ($rentang['jam_selesai'] ?? '-') }} {{ zona_waktu_id() }}</td>
        <td>Ruang</td><td class="nilai">{{ empty($rentang['ruang']) ? '-' : implode(', ', $rentang['ruang']) }}</td>
        <td>Jenis ujian</td><td class="nilai">{{ empty($rentang['jenis_ujian']) ? '-' : implode(', ', $rentang['jenis_ujian']) }}</td>
    </tr>
</table>
<p>
    <strong>Catatan sistem:</strong> {{ $laporan['catatan'] }}
    @if($total['selisih'] !== 0)
        <span class="kosong">Terdapat selisih {{ $total['selisih'] }} antara (hadir + tidak hadir) dengan jumlah seharusnya.</span>
    @endif
</p>

<h4>B. Rekap per Mata Pelajaran</h4>
<table>
    <thead>
        <tr>
            <th style="width:6%" class="c">No.</th>
            <th>Mata Pelajaran</th>
            <th class="c" style="width:10%">Terdaftar</th>
            <th class="c" style="width:12%">Seharusnya</th>
            <th class="c" style="width:8%">Hadir</th>
            <th class="c" style="width:12%">Tidak Hadir</th>
            <th class="c" style="width:14%">Sesi dilaporkan</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($laporan['per_mapel'] as $i => $m)
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td>{{ $m['subject'] }}</td>
                <td class="c">{{ $m['peserta'] }}</td>
                <td class="c">{{ $m['seharusnya'] }}</td>
                <td class="c">{{ $m['hadir'] }}</td>
                <td class="c">{{ $m['tidak_hadir'] }}</td>
                <td class="c">{{ $m['jml_terisi'] }} / {{ $m['jml_sesi'] }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="kosong">Tidak ada jadwal ujian pada tanggal ini.</td></tr>
        @endforelse
    </tbody>
</table>

<h4>C. Rinci per Sesi</h4>
<table>
    <thead>
        <tr>
            <th style="width:4%" class="c">No.</th>
            <th>Mata Pelajaran</th>
            <th style="width:12%">Ruang</th>
            <th style="width:12%">Sesi</th>
            <th style="width:12%" class="c">Waktu</th>
            <th style="width:8%" class="c">Seharusnya</th>
            <th style="width:6%" class="c">Hadir</th>
            <th style="width:6%" class="c">Absen</th>
            <th style="width:14%">Berita Acara</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($laporan['unit'] as $i => $u)
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td>{{ $u['subject'] }}</td>
                <td>{{ $u['room_name'] }}</td>
                <td>{{ $u['session_name'] }}</td>
                <td class="c">{{ ($u['jam_mulai'] ?? '-') }} – {{ ($u['jam_selesai'] ?? '-') }}</td>
                <td class="c">{{ $u['expected'] }}</td>
                <td class="c">{{ $u['present'] }}</td>
                <td class="c">{{ $u['absent'] }}</td>
                <td>
                    @if($u['ada_berita_acara'])
                        {{ $u['lengkap'] ? 'Lengkap' : 'Perlu dicek' }}
                        <span class="kosong">({{ $statusLaporan[$u['status_report'] ?? 0] ?? '-' }})</span>
                        @if($u['selisih'] !== 0)
                            (selisih {{ $u['selisih'] }})
                        @endif
                    @else
                        <span class="kosong">Belum diisi</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="kosong">Belum ada sesi teralokasi pada tanggal ini.</td></tr>
        @endforelse
    </tbody>
</table>

<h4>D. Peserta Tidak Hadir</h4>
<table>
    <thead>
        <tr>
            <th style="width:5%" class="c">No.</th>
            <th style="width:16%">No. Peserta</th>
            <th>Nama</th>
            <th style="width:12%">Kelas</th>
            <th style="width:14%">Alasan</th>
            <th style="width:28%">Mata Pelajaran / Ruang / Sesi</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($laporan['absen_rinci'] as $i => $a)
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td>{{ $a['participant_number'] ?? $a['student_id'] ?? '-' }}</td>
                <td>{{ $a['name'] ?? '-' }}</td>
                <td>{{ $a['class_name'] ?? '-' }}</td>
                <td>{{ $a['reason'] ?? '-' }}{{ !empty($a['note']) ? ' ('.$a['note'].')' : '' }}</td>
                <td>{{ $a['subject'] }} / {{ $a['room_name'] }} / {{ $a['session_name'] }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="kosong">Seluruh peserta tercatat hadir.</td></tr>
        @endforelse
    </tbody>
</table>

<h4>E. Pengawas Bertugas</h4>
<table>
    <thead>
        <tr>
            <th style="width:5%" class="c">No.</th>
            <th>Nama</th>
            <th style="width:18%">NIP</th>
            <th style="width:22%">Ruang / Sesi</th>
            <th style="width:24%">Mata Pelajaran</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($laporan['pengawas'] as $i => $p)
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td>{{ $p['name'] ?? '-' }}</td>
                <td>{{ $p['nip'] ?: '-' }}</td>
                <td>{{ ($p['room_name'] ?? '-') }} / {{ ($p['session_name'] ?? '-') }}</td>
                <td>{{ $p['subject'] ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="kosong">Belum ada data pengawas dari Berita Acara.</td></tr>
        @endforelse
    </tbody>
</table>

<h4>F. Kendala dan Tindak Lanjut</h4>
<table>
    <thead>
        <tr>
            <th style="width:5%" class="c">No.</th>
            <th style="width:26%">Sesi</th>
            <th>Kendala</th>
            <th style="width:32%">Tindak lanjut</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($laporan['kendala'] as $i => $k)
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td>{{ $k['subject'] }} · {{ $k['room_name'] }} / {{ $k['session_name'] }}</td>
                <td>{{ $k['obstacles'] }}</td>
                <td>{{ $k['solutions'] ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="kosong">Tidak ada kendala dilaporkan.</td></tr>
        @endforelse
    </tbody>
</table>

@if(!empty($laporan['berita_acara_luar_jadwal']))
    <h4>G. Berita Acara yang Tidak Cocok dengan Jadwal Hari Ini</h4>
    <table>
        <thead>
            <tr>
                <th style="width:5%" class="c">No.</th>
                <th>Judul</th>
                <th style="width:22%">Ruang / Sesi</th>
                <th class="c" style="width:16%">Hadir / Seharusnya</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($laporan['berita_acara_luar_jadwal'] as $i => $b)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td>{{ $b['title'] }} (arsip #{{ $b['report_id'] }})</td>
                    <td>{{ ($b['room_name'] ?? '-') }} / {{ ($b['session_name'] ?? '-') }}</td>
                    <td class="c">{{ $b['present'] ?? 0 }} / {{ $b['expected'] ?? 0 }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<table class="ttd">
    <tr>
        <td>
            Mengetahui,<br>Koordinator Pengawas
            <div class="space"></div>
            ( .................................... )<br>NIP.
        </td>
        <td>
            <div class="space"></div>
            ( .................................... )<br>NIP.
        </td>
        <td>
            {{ $app->school_name ?? '' }}, {{ format_tanggal_id($laporan['tanggal']) }}<br>
            Ketua Panitia Ujian
            <div class="space"></div>
            ( .................................... )<br>NIP.
        </td>
    </tr>
</table>
    </div>
</div>
</body>
</html>
