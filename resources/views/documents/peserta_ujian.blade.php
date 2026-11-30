<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Peserta Ujian</title>
    <style>
        @page { size: A4; margin: 15mm; }
        body { font-family: Arial, sans-serif; font-size: 10pt; color: #111; }
        table.info { width: 100%; margin-bottom: 12px; }
        table.info td { padding: 2px 0; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 5px; }
        table.data th, table.data td { border: 1px solid #333; padding: 5px; text-align: left; }
        table.data th { background-color: #f0f0f0; text-align: center; }
        .koordinator { margin-top: 30px; text-align: right; }
        .koordinator .nama { margin-top: 40px; font-weight: bold; border-top: 1px solid #000; display: inline-block; padding-top: 3px; }
    </style>
</head>
<body>
    @include('documents._kop', [
        'app' => $app,
        'judul' => 'DAFTAR PESERTA UJIAN',
        'subjudul' => $schedule->title,
    ])

    <table class="info">
        <tr>
            <td width="15%">Mata Pelajaran</td>
            <td width="2%">:</td>
            <td width="45%">{{ $schedule->questionBank?->name ?? '-' }}</td>
            <td width="15%">Ruang</td>
            <td width="2%">:</td>
            <td>{{ $room?->name ?? 'Semua Ruang' }}</td>
        </tr>
        <tr>
            <td>Sesi</td>
            <td>:</td>
            <td>{{ $session?->name ?? 'Semua Sesi' }}</td>
            <td>Jumlah Peserta</td>
            <td>:</td>
            <td>{{ count($peserta) }} Orang</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="20%">No. Peserta</th>
                <th width="12%">NIS</th>
                <th width="38%">Nama Peserta</th>
                <th width="10%">Sesi</th>
                <th width="7%">No. Meja</th>
                <th width="8%">Kelas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($peserta as $index => $p)
                <tr>
                    <td align="center">{{ $index + 1 }}</td>
                    <td>{{ $p['student']?->participant_number ?? '-' }}</td>
                    <td>{{ $p['student']?->nis ?? '-' }}</td>
                    <td>{{ $p['student']?->name ?? '-' }}</td>
                    <td align="center">{{ $p['session']?->name ?? '-' }}</td>
                    <td align="center">{{ $p['seat_number'] ?? '-' }}</td>
                    <td align="center">{{ $p['student']?->classroom?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" align="center">Belum ada data peserta.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="koordinator">
        {{ $tempatTanggal }}<br>
        Mengetahui,<br>
        Ketua Panitia Ujian<br><br>
        <div class="nama">{{ $koordinator['nama'] ?: '..................................' }}</div>
        @if ($koordinator['nip'])NIP. {{ $koordinator['nip'] }}@endif
    </div>
    @unless($forPdf ?? false)<script>window.print();</script>@endunless
</body>
</html>
