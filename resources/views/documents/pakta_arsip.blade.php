<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pakta Integritas</title>
    <style>
        @page { size: A4; margin: 25mm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.6; color: #000; }
        .header { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header h2 { margin: 0; font-size: 15pt; text-transform: uppercase; letter-spacing: .5px; }
        .header h3 { margin: 4px 0 0; font-size: 12pt; }
        p { text-align: justify; margin: 8px 0; }
        table.identitas { width: 100%; margin: 14px 0 14px 0; }
        table.identitas td { padding: 2px 0; vertical-align: top; }
        table.identitas td.label { width: 26%; }
        table.identitas td.sep { width: 3%; }
        ol { margin: 10px 0 10px 22px; padding: 0; }
        ol li { margin-bottom: 6px; text-align: justify; }
        .ttd { width: 100%; margin-top: 30px; }
        .ttd td { text-align: center; vertical-align: top; width: 50%; }
        .space { height: 70px; }
        .note { font-size: 10pt; color: #444; }
    </style>
</head>
<body>
@php
    $c = $report->content ?? [];
    $tempatTanggal = trim(($c['tempat'] ?? $app->school_name ?? '').', '.($c['tanggal_ttd'] ?? now()->translatedFormat('d F Y')));
@endphp

<div class="header">
    <h2>Pakta Integritas</h2>
    <h3>Pelaksana Ujian Berbasis Komputer</h3>
</div>

<p>
    Yang bertanda tangan di bawah ini:
</p>

<table class="identitas">
    <tr><td class="label">Nama</td><td class="sep">:</td><td>{{ $c['nama'] ?? '-' }}</td></tr>
    <tr><td class="label">NIP</td><td class="sep">:</td><td>{{ $c['nip'] ?: '-' }}</td></tr>
    <tr><td class="label">Jabatan</td><td class="sep">:</td><td>{{ $c['jabatan'] ?? '-' }}</td></tr>
    <tr><td class="label">Instansi</td><td class="sep">:</td><td>{{ $c['instansi'] ?? ($app->school_name ?? '-') }}</td></tr>
    <tr><td class="label">No. HP / Email</td><td class="sep">:</td><td>{{ $c['no_hp'] ?: '-' }} / {{ $c['email'] ?: '-' }}</td></tr>
    <tr><td class="label">Provinsi / Kota</td><td class="sep">:</td><td>{{ ($c['provinsi'] ?? '-') }} / {{ ($c['kota'] ?? '-') }}</td></tr>
    <tr><td class="label">Periode</td><td class="sep">:</td><td>{{ $c['periode'] ?? '-' }}</td></tr>
</table>

<p>
    dalam rangka melaksanakan tugas pada ujian yang diselenggarakan tanggal
    <strong>{{ !empty($c['tanggal_pelaksanaan']) ? \Illuminate\Support\Carbon::parse($c['tanggal_pelaksanaan'])->translatedFormat('d F Y') : '-' }}</strong>,
    dengan ini menyatakan akan:
</p>

<ol>
    <li>menjalankan tugas pengawasan dan pelaksanaan ujian secara jujur, profesional, dan bertanggung jawab;</li>
    <li>mematuhi seluruh ketentuan dan tata tertib pelaksanaan ujian yang berlaku;</li>
    <li>tidak membocorkan soal, kunci jawaban, maupun data peserta ujian kepada pihak yang tidak berhak;</li>
    <li>tidak melakukan atau membantu tindakan kecurangan dalam bentuk apa pun, termasuk mengubah nilai dan dokumentasi pelaksanaan;</li>
    <li>mengisi Berita Acara pelaksanaan ujian sesuai keadaan sebenarnya di ruang ujian;</li>
    <li>menerima konsekuensi sesuai ketentuan apabila pernyataan dalam pakta ini terbukti tidak benar.</li>
</ol>

<p>Demikian pakta integritas ini dibuat dengan sesungguhnya, tanpa paksaan dari pihak mana pun.</p>

<table class="ttd">
    <tr>
        <td>
            Mengetahui,<br>Ketua Panitia Ujian
            <div class="space"></div>
            ( .................................... )<br>
            <span class="note">NIP.</span>
        </td>
        <td>
            {{ $tempatTanggal }}<br>Yang menyatakan,
            <div class="space"></div>
            ( <strong>{{ $c['nama'] ?? '-' }}</strong> )<br>
            <span class="note">NIP. {{ $c['nip'] ?: '-' }}</span>
        </td>
    </tr>
</table>

<p class="note">
    Arsip laporan #{{ $report->id }} — diunggah oleh {{ $report->uploader?->name ?? '-' }} dengan status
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
</body>
</html>
