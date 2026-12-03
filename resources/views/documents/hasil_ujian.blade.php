<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Hasil Ujian</title>
    <style>
        @page { size: A4; margin: 20mm; }
        body { font-family: Arial, sans-serif; font-size: 11pt; color: #111; }
        .header { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 18px; }
        .header h2 { margin: 0; font-size: 15pt; text-transform: uppercase; }
        .header h3 { margin: 4px 0 0; font-size: 12pt; }
        .skor { text-align: center; margin: 20px 0; }
        .skor .angka { font-size: 42pt; font-weight: bold; }
        .skor .status { display: inline-block; border: 2px solid #000; padding: 4px 18px; font-weight: bold; margin-top: 6px; }
        table { width: 100%; border-collapse: collapse; margin: 14px 0; }
        table.info td { padding: 4px 0; font-size: 10.5pt; vertical-align: top; }
        table.stat { margin-top: 10px; }
        table.stat th, table.stat td { border: 1px solid #333; padding: 6px; text-align: center; }
        table.stat th { background: #f0f0f0; font-size: 9.5pt; }
        .ttd { width: 100%; margin-top: 40px; }
        .ttd td { text-align: center; vertical-align: top; width: 50%; }
        .ttd .nama { margin-top: 55px; font-weight: bold; border-top: 1px solid #000; display: inline-block; padding: 0 30px 3px; }
        .catatan { font-size: 9pt; color: #444; margin-top: 18px; }
    </style>
</head>
<body>
@php
    $result   = $attempt->result ?? null;
    $nilai    = $result ? (float) $result->final_score : null;
    $kkm      = $attempt->examSchedule?->kkmEfektif() ?? (float) config('cbt.nilai.kkm', 75);
    $isLulus  = $result ? (bool) $result->is_passed : false;
    $totalSoal   = $result ? (int) $result->total_questions : 0;
    $jumlahBenar = $result ? (int) $result->total_correct : 0;
    $jumlahJawab = $result ? (int) $result->total_answered : 0;
    $showResult  = (bool) $attempt->examSchedule?->show_results;
    $examBank    = $attempt->examSchedule?->questionBank;
    $subjectName = $examBank?->subject?->name ?? $examBank?->name ?? $attempt->examSchedule?->title ?? 'Ujian';
@endphp

<div class="header">
    <h2>{{ $app->namaSekolah() }}</h2>
    @if($app->npsn)<div style="font-size:10pt;">NPSN {{ $app->npsn }}</div>@endif
    <h3>Bukti Hasil Ujian Berbasis Komputer</h3>
</div>

<table class="info">
    <tr>
        <td width="22%">Mata Pelajaran</td><td width="3%">:</td><td>{{ $subjectName }}</td>
        <td width="22%">Jenis Ujian</td><td width="3%">:</td><td>{{ $attempt->examSchedule?->examType?->name ?? '-' }}</td>
    </tr>
    <tr>
        <td>Nama Peserta</td><td>:</td><td><strong>{{ $attempt->student?->name ?? '-' }}</strong></td>
        <td>No. Peserta</td><td>:</td><td>{{ $attempt->student?->participant_number ?? '-' }}</td>
    </tr>
    <tr>
        <td>Kelas</td><td>:</td><td>{{ $attempt->student?->classroom?->name ?? '-' }}</td>
        <td>Waktu Selesai</td><td>:</td><td>{{ format_tanggal_waktu_id($attempt->completed_at, 'd/m/Y H:i') }}</td>
    </tr>
</table>

@if($showResult && $result)
    <div class="skor">
        <div class="angka">{{ number_format($nilai, 1) }}</div>
        <div class="status">{{ $isLulus ? 'TUNTAS' : 'PERLU REMEDIAL' }} (KKM {{ $kkm }})</div>
    </div>

    <table class="stat">
        <tr>
            <th>Total Soal</th><th>Terjawab</th><th>Benar</th><th>Salah</th><th>Kosong</th>
        </tr>
        <tr>
            <td>{{ $totalSoal }}</td>
            <td>{{ $jumlahJawab }}</td>
            <td>{{ $jumlahBenar }}</td>
            <td>{{ max(0, $jumlahJawab - $jumlahBenar) }}</td>
            <td>{{ max(0, $totalSoal - $jumlahJawab) }}</td>
        </tr>
    </table>
@else
    <p style="text-align:center;margin:30px 0;">
        Hasil ujian tidak ditampilkan langsung dan akan diumumkan secara resmi oleh guru / panitia ujian.
    </p>
@endif

<table class="ttd">
    <tr>
        <td>
            {{ $app->city ? $app->city.', ' : '' }}{{ format_tanggal_id(now()) }}<br>
            Peserta Didik,
            <div class="nama">{{ $attempt->student?->name ?? '..............................' }}</div>
        </td>
        <td>
            {{ $app->city ? $app->city.', ' : '' }}{{ format_tanggal_id(now()) }}<br>
            Guru / Panitia Ujian,
            <div class="nama">{{ $app->headmaster_name ?? '..............................' }}</div>
            @if($app->headmaster_nip)NIP. {{ $app->headmaster_nip }}@endif
        </td>
    </tr>
</table>

<p class="catatan">
    Dokumen ini dicetak dari Sistem CBT pada {{ format_tanggal_waktu_id(now(), 'd/m/Y H:i') }}.
    Nomor bukti: HASIL-{{ $attempt->id }}.
</p>
</body>
</html>
