<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Meja Ujian</title>
    <style>
        @page { size: A4; margin: 10mm; }
        body { font-family: Arial, sans-serif; font-size: 11pt; color: #111; }
        .grid { display: flex; flex-wrap: wrap; gap: 6mm; }
        .kartu {
            width: 90mm; height: 54mm; box-sizing: border-box;
            border: 2px solid #000; padding: 6px 10px; text-align: center;
            page-break-inside: avoid;
        }
        .kartu .judul { font-size: 9pt; letter-spacing: 1px; margin-bottom: 6px; }
        .kartu .nomor { font-size: 20pt; font-weight: bold; margin: 2px 0; }
        .kartu .nama { font-size: 11pt; margin-top: 2px; }
        .kartu .meja { font-size: 10pt; margin-top: 4px; }
        .kartu .ruang { font-size: 9pt; margin-top: 2px; color: #333; }
        @if($forPdf ?? false)
        /* Dompdf tidak mendukung flex: kartu mengalir inline. */
        .grid { display: block; }
        .kartu { display: inline-block; margin: 0 3mm 6mm 0; vertical-align: top; }
        @endif
    </style>
</head>
<body>
    <div class="grid">
        @forelse($peserta as $p)
            <div class="kartu">
                @include('documents._kop', ['app' => $app, 'mode' => 'kartu'])
                <div class="judul">KARTU MEJA UJIAN</div>
                <div class="nomor">{{ $p['seat_number'] ? 'MEJA ' . $p['seat_number'] : ($p['student']?->participant_number ?? '-') }}</div>
                <div class="nama">{{ $p['student']?->name ?? '-' }}</div>
                <div class="meja">No. Peserta: {{ $p['student']?->participant_number ?? '-' }}</div>
                <div class="ruang">{{ $p['room']?->name ?? 'Ruang: -' }} @if($p['seat_number'])&middot; Meja: {{ $p['seat_number'] }}@endif</div>
            </div>
        @empty
            <p>Belum ada data peserta yang teralokasi.</p>
        @endforelse
    </div>
    @unless($forPdf ?? false)<script>window.print();</script>@endunless
</body>
</html>
