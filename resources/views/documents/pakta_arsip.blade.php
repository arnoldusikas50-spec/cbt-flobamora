<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pakta Integritas</title>
    @include('documents._arsip_preview_styles', ['orientation' => 'portrait'])
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            line-height: 1.5;
            color: #0f172a;
        }
        .paper-sheet {
            display: flex;
            flex-direction: column;
        }
        .pakta-header {
            text-align: center;
            margin-bottom: 18px;
        }
        .pakta-header h2 {
            margin: 0 0 4px;
            font-size: 13pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .3px;
        }
        .pakta-header h3 {
            margin: 2px 0 0;
            font-size: 11pt;
            font-weight: 700;
            text-transform: uppercase;
        }
        p { text-align: justify; margin: 8px 0; }
        .section-heading {
            font-weight: 700;
            margin: 12px 0 6px;
        }
        table.identitas {
            width: 100%;
            margin: 6px 0 10px;
            border-collapse: collapse;
        }
        table.identitas td {
            padding: 2px 0;
            vertical-align: top;
        }
        table.identitas td.label { width: 175px; }
        table.identitas td.sep { width: 14px; text-align: center; }
        ol {
            margin: 8px 0 14px 20px;
            padding: 0;
        }
        ol li {
            margin-bottom: 5px;
            text-align: justify;
            padding-left: 4px;
        }
        .ttd-wrap {
            width: 100%;
            margin-top: 20px;
            display: flex;
            justify-content: flex-end;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .ttd-box {
            width: 240px;
            text-align: center;
        }
        .ttd-space { height: 64px; }
        .pakta-footer {
            border-top: 1px solid #94a3b8;
            margin-top: auto;
            padding-top: 5px;
            display: flex;
            justify-content: space-between;
            font-size: 8pt;
            font-style: italic;
            color: #334155;
        }
    </style>
</head>
<body>
@php
    $c = $report->content ?? [];
    $namaUjian = $app->app_name ?: 'Sumatif Akhir Semester';
    $tahunPelajaran = $c['periode'] ?? ('Tahun Pelajaran '.date('Y').'/'.(date('Y') + 1));
    $tahunAngka = date('Y');
    $tglPelaksanaanRaw = $c['tanggal_pelaksanaan'] ?? null;
    $tglPelaksanaan = is_string($tglPelaksanaanRaw) && preg_match('/^\d{4}-\d{2}-\d{2}/', $tglPelaksanaanRaw)
        ? format_tanggal_id($tglPelaksanaanRaw)
        : ($tglPelaksanaanRaw ?: '-');
    if (is_string($tglPelaksanaanRaw) && preg_match('/^(\d{4})/', $tglPelaksanaanRaw, $m)) {
        $tahunAngka = $m[1];
    }
    $kotaTtd = $c['kota'] ?? $app->city ?? $app->district ?? 'Tempat';
    $tanggalTtd = !empty($c['tanggal_ttd'])
        ? format_tanggal_id($c['tanggal_ttd'], 'd F Y', $c['tanggal_ttd'])
        : format_tanggal_id(now());
    $jabatan = ucfirst((string) ($c['jabatan'] ?? 'Pengawas'));
@endphp

<div class="preview-toolbar no-print">
    <div class="preview-toolbar-title">Pratinjau Cetak — Pakta Integritas (Standar A4)</div>
    <div class="preview-toolbar-actions">
        <button type="button" class="btn-toolbar btn-toolbar-primary" onclick="window.print()">Cetak Dokumen</button>
        <button type="button" class="btn-toolbar" onclick="window.close()">Tutup</button>
    </div>
</div>

<div class="paper-wrap">
    <div class="paper-sheet">
        <div class="pakta-header">
            <h2>PAKTA INTEGRITAS</h2>
            <h3>PELAKSANAAN {{ strtoupper($namaUjian) }}</h3>
            <h3>{{ strtoupper($tahunPelajaran) }}</h3>
        </div>

        <p>Saya yang bertanda tangan di bawah ini :</p>

        <table class="identitas">
            <tr><td class="label">Nama</td><td class="sep">:</td><td>{{ $c['nama'] ?? '-' }}</td></tr>
            <tr><td class="label">NIP/NIK</td><td class="sep">:</td><td>{{ !empty($c['nip']) ? $c['nip'] : '-' }}</td></tr>
            <tr><td class="label">Tugas/Jabatan</td><td class="sep">:</td><td>{{ $jabatan }}</td></tr>
            <tr><td class="label">Asal Instansi</td><td class="sep">:</td><td>{{ $c['instansi'] ?? $app->namaSekolah() }}</td></tr>
            <tr><td class="label">No. Handphone</td><td class="sep">:</td><td>{{ !empty($c['no_hp']) ? $c['no_hp'] : '-' }}</td></tr>
            <tr><td class="label">Email</td><td class="sep">:</td><td>{{ !empty($c['email']) ? $c['email'] : '-' }}</td></tr>
        </table>

        <div class="section-heading">Bertugas di :</div>
        <table class="identitas">
            <tr><td class="label">Provinsi</td><td class="sep">:</td><td>{{ !empty($c['provinsi']) ? $c['provinsi'] : '-' }}</td></tr>
            <tr><td class="label">Kabupaten/Kota</td><td class="sep">:</td><td>{{ !empty($c['kota']) ? $c['kota'] : '-' }}</td></tr>
            <tr><td class="label">Tempat Pelaksanaan</td><td class="sep">:</td><td>{{ !empty($c['tempat']) ? $c['tempat'] : $app->namaSekolah() }}</td></tr>
            <tr><td class="label">Tanggal Pelaksanaan</td><td class="sep">:</td><td>{{ $tglPelaksanaan }}</td></tr>
        </table>

        <div class="section-heading">Dengan ini menyatakan bahwa :</div>
        <ol>
            <li>Sanggup meningkatkan kualitas, kredibilitas, dan akuntabilitas pelaksanaan Asesmen demi meningkatkan mutu pendidikan nasional.</li>
            <li>Sanggup melaksanakan tugas sesuai Prosedur Operasi Standar Penyelenggaraan Asesmen.</li>
            <li>Sanggup menjaga keamanan dan kerahasiaan bahan {{ $namaUjian }} Tahun {{ $tahunAngka }}</li>
            <li>Sanggup melaksanakan {{ $namaUjian }} {{ $tahunAngka }} secara jujur dan penuh tanggung jawab.</li>
        </ol>

        <p>Demikian pakta integritas ini saya buat dengan sebenar-benarnya tanpa ada unsur paksaan dari pihak manapun.</p>

        <p>Apabila saya melanggar hal-hal yang telah dinyatakan dalam pakta integritas ini, saya bersedia dikenakan sanksi sesuai dengan hukum dan ketentuan peraturan perundang-undangan yang berlaku.</p>

        <div class="ttd-wrap">
            <div class="ttd-box">
                <div>{{ $kotaTtd }}, {{ $tanggalTtd }}</div>
                <div>{{ $jabatan }},</div>
                <div class="ttd-space"></div>
                <div>( {{ $c['nama'] ?? '-' }} )</div>
                <div>NIP. {{ !empty($c['nip']) ? $c['nip'] : '-' }}</div>
            </div>
        </div>

        <div class="pakta-footer">
            <span>Dokumen ini ditandatangani secara digital</span>
            <span>dicetak pada : {{ format_tanggal_waktu_id(now(), 'd F Y H:i', false) }}</span>
        </div>
    </div>
</div>
</body>
</html>
