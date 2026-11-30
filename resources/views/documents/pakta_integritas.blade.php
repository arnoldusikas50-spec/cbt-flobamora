<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pakta Integritas Peserta Ujian</title>
    <style>
        @page { size: A4; margin: 15mm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.5; color: #000; }
        p { text-align: justify; margin: 8px 0; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #333; padding: 5px; }
        table.data th { background: #f0f0f0; }
        .sign { width: 110px; }
        .koordinator { margin-top: 25px; text-align: right; }
        .koordinator .nama { margin-top: 45px; font-weight: bold; border-top: 1px solid #000; display: inline-block; padding-top: 3px; }
    </style>
</head>
<body>
    @include('documents._kop', [
        'app' => $app,
        'judul' => 'PAKTA INTEGRITAS PESERTA UJIAN',
        'subjudul' => $schedule->title,
    ])

    <p>Yang bertanda tangan di bawah ini, peserta {{ $schedule->questionBank?->name ? 'Ujian ' . $schedule->questionBank->name : 'Ujian Berbasis Komputer (CBT)' }}
    pada tanggal <strong>{{ $tanggal }}</strong>, dengan ini menyatakan dengan sadar dan tanpa paksaan:</p>

    <ol>
        <li>Akan mematuhi seluruh tata tertib pelaksanaan ujian yang berlaku;</li>
        <li>Tidak menyebarkan, mencatat, atau memperbanyak soal ujian dalam bentuk apa pun;</li>
        <li>Tidak melakukan tindakan kecurangan beserta turunannya (Arithmetic, penjajakan, kolusi, dsb.);</li>
        <li>Memahami konsekuensi pembatalan hasil ujian jika melanggar duat (2) butir perjanjian diatas.</li>
    </ol>

    <table class="data">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="22%">No. Peserta</th>
                <th width="48%">Nama Peserta</th>
                <th width="25%">Tanda Tangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($peserta as $index => $p)
                <tr>
                    <td align="center">{{ $index + 1 }}</td>
                    <td>{{ $p['student']?->participant_number ?? '-' }}</td>
                    <td>{{ $p['student']?->name }}</td>
                    <td class="sign">&nbsp;</td>
                </tr>
            @empty
                <tr><td colspan="4" align="center">Belum ada data peserta.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p>Demikian pakta integritas ini dibuat dengan sesungguhnya untuk dapat dipergunakan sebagaimana mestinya.</p>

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
