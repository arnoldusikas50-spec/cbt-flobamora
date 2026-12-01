<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal Tugas Pengawas</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, sans-serif; font-size: 9.5pt; color: #111; }
        .header { text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 14px; }
        .header h2 { margin: 0; font-size: 14pt; text-transform: uppercase; }
        .header h3 { margin: 3px 0 0; font-size: 11pt; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #333; padding: 5px 6px; text-align: left; }
        table.data th { background-color: #f0f0f0; text-align: center; font-size: 9pt; }
        .ttd { width: 100%; margin-top: 30px; }
        .ttd td { border: none; text-align: center; vertical-align: top; width: 33.33%; }
        .ttd .nama { margin-top: 50px; font-weight: bold; border-top: 1px solid #000; display: inline-block; padding: 0 30px 3px; }
        .catatan { font-size: 8.5pt; color: #444; margin-top: 10px; }
    </style>
</head>
<body>
@php $total = $rows->count(); @endphp

<div class="header">
    <h2>{{ $app->namaSekolah() }}</h2>
    @if($app->npsn)<div style="font-size:9.5pt;">NPSN {{ $app->npsn }}</div>@endif
    <h3>JADWAL TUGAS PENGAWAS RUANG UJIAN</h3>
    <div style="font-size:9.5pt;">{{ now()->translatedFormat('l, d F Y') }} — {{ $total }} penugasan</div>
</div>

<table class="data">
    <thead>
        <tr>
            <th style="width:4%">No</th>
            <th>Mata Pelajaran / Jadwal</th>
            <th style="width:14%">Tanggal</th>
            <th style="width:11%" class="c">Waktu</th>
            <th style="width:11%">Ruang</th>
            <th style="width:11%">Sesi</th>
            <th>Pengawas</th>
            <th style="width:14%">NIP</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $i => $r)
            <tr>
                <td align="center">{{ $i + 1 }}</td>
                <td><strong>{{ $r['subject'] }}</strong><div style="font-size:8.5pt;color:#444;">{{ $r['schedule_title'] }}</div></td>
                <td>{{ $r['date'] }}</td>
                <td align="center">{{ $r['start_time'] }} - {{ $r['end_time'] }}</td>
                <td>{{ $r['room_name'] }}</td>
                <td>{{ $r['session_name'] }}</td>
                <td>{{ $r['nama'] }}</td>
                <td>{{ $r['nip'] ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" align="center">Belum ada penugasan pengawas pada jadwal aktif.</td></tr>
        @endforelse
    </tbody>
</table>

<table class="ttd">
    <tr>
        <td>
            {{ $app->city ? $app->city.', ' : '' }}{{ now()->translatedFormat('d F Y') }}<br>
            Panitia Ujian,
            <div class="nama">{{ $app->proctor_name ?? $app->headmaster_name ?? '..............................' }}</div>
        </td>
        <td>
            {{ $app->city ? $app->city.', ' : '' }}{{ now()->translatedFormat('d F Y') }}<br>
            Pengawas Koordinator,
            <div class="nama">{{ $app->headmaster_name ?? '..............................' }}</div>
        </td>
    </tr>
</table>

<p class="catatan">Dicetak otomatis oleh Sistem CBT pada {{ now()->format('d/m/Y H:i') }} WIB.</p>
</body>
</html>
