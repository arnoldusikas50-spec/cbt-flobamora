<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $sebaran->nama_dokumen }}</title>
    <style>
        @page { size: A4 portrait; margin: 18mm 20mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9.5pt; color: #1e293b; }
        .header { text-align: center; margin-bottom: 14px; border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; }
        h3 { margin: 0; color: #1e3a8a; font-size: 13pt; }
        h4 { color: #1e40af; font-size: 10.5pt; margin: 14px 0 6px 0; border-bottom: 1.5px solid #1e40af; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 9pt; }
        th { border: 1px solid #1d4ed8; background: #2563eb; color: #fff; padding: 5px 8px; text-align: left; }
        td { border: 1px solid #93c5fd; padding: 5px 8px; vertical-align: top; }
        .lbl { background: #eff6ff; color: #1e3a8a; font-weight: bold; }
    </style>
</head>
<body>
<div class="header">
    <h3>SEBARAN MATERI &amp; RINCIAN PEKAN EFEKTIF (RPE)</h3>
    <div><strong>{{ $sebaran->nama_dokumen }}</strong></div>
</div>

<table>
    <tbody>
        <tr>
            <td class="lbl" style="width:20%;">Satuan Pendidikan</td><td style="width:30%;">{{ $namaSekolah }}</td>
            <td class="lbl" style="width:20%;">Kode Sebaran</td><td style="width:30%;">{{ $sebaran->kode_sebaran }}</td>
        </tr>
        <tr>
            <td class="lbl">Mata Pelajaran</td><td>{{ $sebaran->subject?->name ?? '-' }}</td>
            <td class="lbl">Fase / Kelas</td><td>Fase {{ $sebaran->fase }} / {{ $sebaran->tingkat }}</td>
        </tr>
        <tr>
            <td class="lbl">Guru Pengampu</td><td>{{ $sebaran->teacher?->name ?? '-' }}</td>
            <td class="lbl">Jam Efektif</td><td>{{ $sebaran->jp_efektif }} JP ({{ $sebaran->minggu_efektif }} Pekan &times; {{ $sebaran->jp_per_minggu }} JP)</td>
        </tr>
        <tr>
            <td class="lbl">Cakupan TP</td>
            <td>
                @if(($ringkasan['tp_total'] ?? 0) > 0)
                    {{ $ringkasan['tp_tercakup'] ?? 0 }}/{{ $ringkasan['tp_total'] }} TP resmi semester ini
                @else
                    {{ $ringkasan['tp_tercatat'] ?? 0 }} TP tercatat di unit materi
                @endif
            </td>
            <td class="lbl">Status</td><td>{{ ucfirst((string) $sebaran->status) }}</td>
        </tr>
    </tbody>
</table>

<h4>1. RINCIAN PEKAN EFEKTIF PER BULAN (RPE)</h4>
<table>
    <thead><tr><th>No</th><th>Bulan</th><th>Jml Minggu</th><th>Minggu Efektif</th><th>Keterangan Non-Efektif</th></tr></thead>
    <tbody>
        @foreach($rpeData as $i => $r)
        <tr>
            <td>{{ $i + 1 }}</td><td>{{ $r['bulan'] ?? '-' }}</td>
            <td>{{ (int)($r['total_minggu'] ?? 0) }}</td><td><strong>{{ (int)($r['minggu_efektif'] ?? 0) }}</strong></td>
            <td>{{ $r['kegiatan_non_efektif'] ?? '-' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<h4>2. PETA DISTRIBUSI LINGKUP MATERI, TP &amp; ALOKASI PERTEMUAN</h4>
<table style="table-layout: fixed;">
    <colgroup>
        <col style="width:5%">
        <col style="width:23%">
        <col style="width:9%">
        <col style="width:35%">
        <col style="width:12%">
        <col style="width:16%">
    </colgroup>
    <thead><tr><th>No</th><th>Unit Materi</th><th>Kesulitan</th><th>Tujuan Pembelajaran (TP)</th><th>Alokasi</th><th>Pertemuan</th></tr></thead>
    <tbody>
        @foreach($materiUnits as $i => $u)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td><strong>{{ $u['nama_unit'] ?? '-' }}</strong><br><small>{{ $u['lingkup_materi'] ?? '' }}</small></td>
            <td>{{ ucfirst($u['tingkat_kesulitan'] ?? 'sedang') }}</td>
            <td>
                @forelse((array)($u['daftar_tp'] ?? []) as $tp)
                    <div style="margin-bottom:3px;"><strong>{{ $tp['kode'] ?? 'TP' }}</strong> &mdash; {{ $tp['deskripsi'] ?? '' }}</div>
                @empty
                    <span>-</span>
                @endforelse
            </td>
            <td>{{ $u['alokasi_jp'] ?? 0 }} JP</td>
            <td>{{ $u['jumlah_pertemuan'] ?? 1 }} Pertemuan</td>
        </tr>
        @endforeach
    </tbody>
</table>

<table>
    <tbody>
        <tr>
            <td style="width:50%;padding:10px;">Mengetahui,<br>Kepala {{ $namaSekolah }}<br><br><br><br><strong><u>{{ $kepalaSekolah }}</u></strong><br>NIP. {{ $nipKepala }}</td>
            <td style="width:50%;padding:10px;">{{ $kotaTtd }}, {{ now()->translatedFormat('d F Y') }}<br>Guru Mata Pelajaran<br><br><br><br><strong><u>{{ $sebaran->teacher?->name ?? '-' }}</u></strong><br>NIP. {{ $sebaran->teacher?->nip ?? '-' }}</td>
        </tr>
    </tbody>
</table>
</body>
</html>
