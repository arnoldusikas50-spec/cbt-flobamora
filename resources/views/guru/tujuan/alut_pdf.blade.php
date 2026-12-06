<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ATP/Sebaran Materi - {{ $mapel_nama }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 10pt;
            color: #333;
            margin: 0;
            padding: 20px;
            background: #fff;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header-title {
            font-size: 16pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 5px 0;
        }
        .header-subtitle {
            font-size: 12pt;
            margin: 0 0 5px 0;
        }
        .info-table {
            width: 100%;
            margin-bottom: 15px;
            font-size: 10pt;
        }
        .info-table td {
            vertical-align: top;
            padding: 2px 5px;
        }
        .semester-title {
            font-size: 11pt;
            font-weight: bold;
            margin: 14px 0 6px 0;
            text-transform: uppercase;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 9pt;
        }
        .data-table th, .data-table td {
            border: 1px solid #777;
            padding: 6px 8px;
            vertical-align: top;
        }
        .data-table th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }
        .text-center { text-align: center; }
        .text-nowrap { white-space: nowrap; }
        .total-row td {
            font-weight: bold;
            background-color: #fafafa;
        }
        .footer {
            margin-top: 30px;
            width: 100%;
        }
        .signature-box {
            float: right;
            width: 250px;
            text-align: center;
        }
        .signature-name {
            margin-top: 60px;
            font-weight: bold;
            text-decoration: underline;
        }
        .signature-nip {
            margin-top: 5px;
        }
        .print-btn-bar {
            margin-bottom: 20px;
            text-align: right;
        }
        .print-btn {
            background: #4f46e5;
            color: #fff;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(0,0,0,0.15);
        }
        .print-btn:hover {
            background: #4338ca;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            @page {
                size: A4 landscape;
                margin: 15mm;
            }
        }
    </style>
</head>
<body>

    @unless($forPdf ?? false)
    <div class="print-btn-bar no-print">
        <button type="button" class="print-btn" onclick="window.print()">
            🖨️ Cetak Dokumen / Simpan PDF
        </button>
    </div>
    @endunless

    <div class="header">
        <h1 class="header-title">ATP / SEBARAN MATERI (Alur Tujuan Pembelajaran)</h1>
        <h2 class="header-subtitle">{{ $sekolah->school_name ?? ($sekolah->nama_sekolah ?? 'NAMA SEKOLAH') }}</h2>
        <div style="font-size: 10pt;">Tahun Pelajaran: {{ $tp }}</div>
    </div>

    <table class="info-table">
        <tr>
            <td width="15%"><strong>Mata Pelajaran</strong></td>
            <td width="2%">:</td>
            <td width="33%">{{ $mapel_nama }}</td>

            <td width="15%"><strong>Nama Guru</strong></td>
            <td width="2%">:</td>
            <td width="33%">{{ $guru->name ?? ($guru->nama_guru ?? '-') }}</td>
        </tr>
    </table>

    @php
        $grup = $list->groupBy(function ($tp) {
            $smt = ($tp->atpSemester ?? $tp->academicSemester)?->semester;
            $mapel = $tp->subject?->name ?? 'Umum';
            return trim(($smt ? ucfirst($smt) : 'Tanpa Semester').'|'.$mapel);
        })->sortKeys();
    @endphp

    @foreach ($grup as $kunci => $items)
        @php [$smtLabel, $mapelGrup] = array_pad(explode('|', $kunci, 2), 2, ''); @endphp
        <div class="semester-title">
            {{ $mapelGrup !== '' ? $mapelGrup.' — ' : '' }}Semester {{ $smtLabel }}
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:4%">No</th>
                    <th style="width:8%">Kode TP</th>
                    <th>Tujuan Pembelajaran</th>
                    <th style="width:7%">Level</th>
                    <th style="width:7%">JP</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items->sortBy([['urutan', 'asc'], ['kode', 'asc']]) as $i => $tp)
                    <tr>
                        <td class="text-center text-nowrap">{{ $i + 1 }}</td>
                        <td class="text-center text-nowrap">{{ $tp->kode ?: '-' }}</td>
                        <td>{{ $tp->deskripsi }}</td>
                        <td class="text-center text-nowrap">{{ $tp->level_kognitif ?: '-' }}</td>
                        <td class="text-center text-nowrap">{{ $tp->jp ?: '-' }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="4" class="text-right">Total JP Semester {{ $smtLabel }}</td>
                    <td class="text-center">{{ $items->sum('jp') }}</td>
                </tr>
            </tbody>
        </table>
    @endforeach

    <div class="footer">
        <div class="signature-box">
            <div>{{ $sekolah->city ?? ($sekolah->kota ?? '.............................') }}, {{ date('d F Y') }}</div>
            <div>Guru Mata Pelajaran,</div>
            <div class="signature-name">{{ $guru->name ?? ($guru->nama_guru ?? '-') }}</div>
            <div class="signature-nip">NIP. {{ $guru->nip ?? '-' }}</div>
        </div>
        <div style="clear:both;"></div>
    </div>

</body>
</html>
