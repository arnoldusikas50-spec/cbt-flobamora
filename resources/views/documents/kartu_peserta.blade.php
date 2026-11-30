<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Peserta Ujian</title>
    <style>
        @page { size: A4; margin: 10mm; }
        body { font-family: Arial, sans-serif; font-size: 11pt; color: #111; margin: 0; padding: 0; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12mm; }
        .card { border: 2px solid #222; border-radius: 6px; padding: 12px; page-break-inside: avoid; }
        .judul { text-align: center; font-size: 12pt; font-weight: bold; text-transform: uppercase; border-bottom: 2px double #333; padding-bottom: 6px; margin-bottom: 8px; }
        table.meta { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.meta td { padding: 3px 0; font-size: 10pt; vertical-align: top; }
        .photo-box { width: 60px; height: 75px; border: 1px dashed #666; display: flex; align-items: center; justify-content: center; font-size: 8pt; color: #777; float: right; margin-top: 5px; }
        .footer { margin-top: 10px; font-size: 8pt; text-align: right; }
        @if($forPdf ?? false)
        /* Dompdf tidak mendukung grid/flex: kartu mengalir inline 2 kolom. */
        .grid { display: block; }
        .card { display: inline-block; width: 47%; margin: 0 1.5% 10px 0; vertical-align: top; box-sizing: border-box; }
        .photo-box { display: block; text-align: center; line-height: 70px; }
        @endif
    </style>
</head>
<body>
    <div class="grid">
        @forelse($peserta as $p)
            <div class="card">
                @include('documents._kop', ['app' => $app, 'mode' => 'kartu'])
                <div class="judul">KARTU PESERTA UJIAN</div>
                <div class="photo-box">Foto 2x3</div>
                <table class="meta">
                    <tr>
                        <td width="35%">No. Peserta</td>
                        <td width="5%">:</td>
                        <td><strong>{{ $p['student']->participant_number ?? '-' }}</strong></td>
                    </tr>
                    <tr>
                        <td>Nama Peserta</td>
                        <td>:</td>
                        <td>{{ $p['student']->name }}</td>
                    </tr>
                    <tr>
                        <td>NIS / NISN</td>
                        <td>:</td>
                        <td>{{ $p['student']->nis ?? '-' }} / {{ $p['student']->nisn ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Kelas</td>
                        <td>:</td>
                        <td>{{ $p['student']->classroom?->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Ruang / Sesi</td>
                        <td>:</td>
                        <td>{{ $p['room']?->name ?? '-' }} / {{ $p['session']?->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>No. Meja</td>
                        <td>:</td>
                        <td><strong>{{ $p['seat_number'] ?? '-' }}</strong></td>
                    </tr>
                    <tr>
                        <td>Username</td>
                        <td>:</td>
                        <td>{{ $p['student']->user?->username ?? '-' }}</td>
                    </tr>
                </table>
                <div style="clear: both;"></div>
                <div class="footer">
                    Dicetak otomatis oleh Sistem CBT
                </div>
            </div>
        @empty
            <p>Pilih kelas atau ruang &amp; sesi terlebih dahulu, atau cetak lewat Pusat Cetak
                ({{ route('cbt.admin.cetak') }}) agar nomor peserta, meja, dan ruang pada kartu sesuai alokasi siswa.</p>
        @endforelse
    </div>
    @unless($forPdf ?? false)<script>window.print();</script>@endunless
</body>
</html>
