<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tujuan Pembelajaran - {{ $mapel_nama }}</title>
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
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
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
        .text-muted { color: #666; font-size: 8pt; }
        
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
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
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
        <h1 class="header-title">DAFTAR TUJUAN PEMBELAJARAN (TP)</h1>
        <h2 class="header-subtitle">{{ $sekolah->school_name ?? ($sekolah->nama_sekolah ?? 'NAMA SEKOLAH') }}</h2>
        <div style="font-size: 10pt;">Tahun Pelajaran: {{ $tp }} - Semester: {{ $smt }}</div>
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

    <table class="data-table">
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="16%">Mata Pelajaran</th>
                <th width="8%">Kelas</th>
                <th width="8%">Kode</th>
                <th>Rumusan Tujuan Pembelajaran</th>
            </tr>
        </thead>
        <tbody>
            @if($list->isEmpty())
                <tr>
                    <td colspan="5" class="text-center" style="padding: 20px;">
                        <em>Tidak ada rincian data Tujuan Pembelajaran yang ditemukan.</em>
                    </td>
                </tr>
            @else
                @foreach($list as $i => $item)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td>{{ $item->subject?->name ?? ($item->nama_mapel ?: '-') }}</td>
                        <td class="text-center">
                            {{ $item->tingkat ? 'Kls ' . $item->tingkat : '-' }}
                        </td>
                        <td class="text-center"><strong>{{ $item->kode ?: '-' }}</strong></td>
                        <td>
                            <div style="font-weight: bold;">
                                {!! nl2br(e($item->deskripsi ?? $item->tujuan)) !!}
                            </div>
                            @if(!empty($item->materi_pokok))
                                <div style="margin-top: 5px; font-size: 8pt;">
                                    <em>Topik/Materi: {{ $item->materi_pokok }}</em>
                                </div>
                            @endif
                            @if(!empty($item->kriteria_ketercapaian))
                                <div style="margin-top: 4px; font-size: 8pt; color: #4b5563;">
                                    <strong>KKTP:</strong> {!! nl2br(e($item->kriteria_ketercapaian)) !!}
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            @endif
        </tbody>
    </table>

    <div class="footer">
        <div class="signature-box">
            <div>{{ $sekolah->city ?? ($sekolah->kota ?? '.............................') }}, {{ date('d F Y') }}</div>
            <div>Guru Mata Pelajaran</div>
            <div class="signature-name">{{ $guru->name ?? ($guru->nama_guru ?? '_______________________') }}</div>
            <div class="signature-nip">NIP. {{ $guru->nip ?? '_______________________' }}</div>
        </div>
        <div style="clear: both;"></div>
    </div>

</body>
</html>
