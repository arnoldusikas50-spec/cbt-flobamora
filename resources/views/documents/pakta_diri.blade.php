<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pakta Integritas</title>
    <style>
        @page { size: A4; margin: 20mm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.6; color: #000; }
        .header { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header h2 { margin: 0; font-size: 15pt; text-transform: uppercase; }
        .header h3 { margin: 4px 0 0; font-size: 12pt; }
        p { text-align: justify; margin: 8px 0; }
        table.identitas { width: 100%; margin: 14px 0; }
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
    $tempatTanggal = trim(($app->city ?: $app->district ?: 'Tempat').', '.now()->translatedFormat('d F Y'));
@endphp

<div class="header">
    <h2>PAKTA INTEGRITAS</h2>
    <h3>PELAKSANAAN {{ strtoupper($app->app_name ?? 'ASESMEN BERBASIS KOMPUTER') }}</h3>
    <h3 style="font-size:11pt;">TAHUN PELAJARAN {{ date('Y') . '/' . (date('Y') + 1) }}</h3>
</div>

<p>Saya yang bertanda tangan di bawah ini:</p>

<table class="identitas">
    <tr><td class="label">Nama Lengkap</td><td class="sep">:</td><td><strong>{{ $user->name ?? '-' }}</strong></td></tr>
    <tr><td class="label">NIP / NIK</td><td class="sep">:</td><td>{{ $user->nip ?? '-' }}</td></tr>
    <tr><td class="label">Tugas / Jabatan</td><td class="sep">:</td><td>{{ ucfirst((string) ($user->role ?? 'Pengawas Ruang')) }}</td></tr>
    <tr><td class="label">Unit Kerja / Sekolah</td><td class="sep">:</td><td>{{ $app->namaSekolah() }}</td></tr>
</table>

<p>Dengan ini menyatakan dengan sungguh-sungguh bahwa saya:</p>

<ol>
    <li>Sanggup meningkatkan kualitas, integritas, dan kredibilitas pelaksanaan Ujian / Asesmen Berbasis Komputer (CBT).</li>
    <li>Sanggup melaksanakan tugas pengawasan dan kepanitiaan sesuai dengan Prosedur Operasional Standar (POS) yang telah ditetapkan.</li>
    <li>Menjaga kerahasiaan dan keamanan naskah soal serta seluruh instrumen ujian yang dipercayakan kepada saya.</li>
    <li>Tidak akan membantu memberikan kunci jawaban, petunjuk, atau isyarat dalam bentuk apa pun kepada peserta ujian.</li>
    <li>Melaporkan segala bentuk pelanggaran atau kecurangan yang terjadi selama pelaksanaan ujian secara objektif dan jujur.</li>
</ol>

<p>Demikian Pakta Integritas ini saya buat dan tanda tangani dengan penuh kesadaran dan rasa tanggung jawab tanpa ada paksaan dari pihak mana pun.</p>

<table class="ttd">
    <tr>
        <td>
            Mengetahui,<br>Panitia Ujian
            <div class="space"></div>
            ( .................................... )<br>
            <span class="note">NIP.</span>
        </td>
        <td>
            {{ $tempatTanggal }}<br>Yang Membuat Pernyataan,
            <div class="space"></div>
            <strong>{{ $user->name ?? '................................................' }}</strong><br>
            <span class="note">NIP. {{ $user->nip ?? '-' }}</span>
        </td>
    </tr>
</table>
</body>
</html>
