<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Pengawas Ruang Ujian</title>
    <style>
        @page { size: A4; margin: 12mm; }
        body { font-family: Arial, sans-serif; font-size: 10pt; color: #111; }
        .grid { display: flex; flex-wrap: wrap; gap: 6mm; }
        .kartu {
            width: 88mm; height: 58mm; box-sizing: border-box;
            border: 2px solid #000; padding: 8px 10px; page-break-inside: avoid;
        }
        .kartu .judul { text-align: center; font-size: 9pt; letter-spacing: 1px; margin-bottom: 8px; font-weight: bold; }
        .kartu table { width: 100%; font-size: 9.5pt; }
        .kartu table td { padding: 2px 0; vertical-align: top; }
        .kartu .ttd { text-align: center; margin-top: 8px; font-size: 9pt; }
        .kartu .ttd .area { margin-top: 30px; border-top: 1px dotted #555; display: inline-block; padding-top: 2px; }
        @if($forPdf ?? false)
        /* Dompdf tidak mendukung flex: kartu mengalir inline. */
        .grid { display: block; }
        .kartu { display: inline-block; margin: 0 3mm 6mm 0; vertical-align: top; }
        @endif
    </style>
</head>
<body>
    <div class="grid">
        @forelse($pengawas as $p)
            <div class="kartu">
                @include('documents._kop', ['app' => $app, 'mode' => 'kartu'])
                <div class="judul">KARTU PENGAWAS RUANG</div>
                <table>
                    <tr>
                        <td width="34%">Nama</td>
                        <td width="3%">:</td>
                        <td>{{ $p->teacher?->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>NIP</td>
                        <td>:</td>
                        <td>{{ $p->teacher?->nip ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td>Ruang</td>
                        <td>:</td>
                        <td>{{ $p->examRoom?->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Sesi</td>
                        <td>:</td>
                        <td>{{ $p->examSession?->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Mata Ujian</td>
                        <td>:</td>
                        <td>{{ $schedule->questionBank?->name ?? $schedule->title }}</td>
                    </tr>
                    <tr>
                        <td>Tanggal</td>
                        <td>:</td>
                        <td>{{ $schedule->start_time?->translatedFormat('d F Y') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Juknis / Waktu</td>
                        <td>:</td>
                        <td>{{ $schedule->start_time?->format('H:i') }} - {{ $schedule->end_time?->format('H:i') }}</td>
                    </tr>
                </table>
                <div class="ttd">Tanda Tangan Pengawas<div class="area">{{ $p->teacher?->name ?: '..............................' }}</div></div>
            </div>
        @empty
            <p>Belum ada pengawas yang ditugaskan pada jadwal ini.</p>
        @endforelse
    </div>
    @unless($forPdf ?? false)<script>window.print();</script>@endunless
</body>
</html>
