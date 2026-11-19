<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Pelaksanaan Ujian</title>
    <style>
        @page { size: A4; margin: 20mm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.5; color: #000; }
        p { text-align: justify; margin: 8px 0; }
        table.meta { width: 100%; margin: 15px 0; }
        table.meta td { padding: 4px 0; vertical-align: top; }
        .box-catatan { border: 1px solid #000; padding: 10px; min-height: 80px; margin-top: 10px; }
    </style>
</head>
<body>
    @include('documents._kop', [
        'app' => $app,
        'judul' => 'BERITA ACARA PELAKSANAAN UJIAN',
        'subjudul' => $schedule->title,
    ])

    <p>Pada hari ini, tanggal <strong>{{ $schedule->start_time?->translatedFormat('d F Y') ?? date('d F Y') }}</strong>, telah diselenggarakan Ujian Berbasis Komputer (CBT) untuk mata pelajaran <strong>{{ $schedule->questionBank?->name ?? '-' }}</strong> dengan rincian pelaksanaan sebagai berikut:</p>

    <table class="meta">
        <tr>
            <td width="30%">1. Ruang / Sesi</td>
            <td width="3%">:</td>
            <td>{{ $room?->name ?? 'Semua Ruang' }} / {{ $session?->name ?? 'Semua Sesi' }}</td>
        </tr>
        <tr>
            <td>2. Waktu Pelaksanaan</td>
            <td>:</td>
            <td>{{ $schedule->start_time?->format('H:i') }} s.d. {{ $schedule->end_time?->format('H:i') }} WIB</td>
        </tr>
        <tr>
            <td>3. Jumlah Peserta Terdaftar</td>
            <td>:</td>
            <td>{{ $presentCount + $absentCount }} Orang</td>
        </tr>
        <tr>
            <td>4. Jumlah Peserta Hadir</td>
            <td>:</td>
            <td>{{ $presentCount }} Orang</td>
        </tr>
        <tr>
            <td>5. Jumlah Peserta Tidak Hadir</td>
            <td>:</td>
            <td>{{ $absentCount }} Orang</td>
        </tr>
    </table>

    <p><strong>Catatan Selama Pelaksanaan Ujian:</strong></p>
    <div class="box-catatan">
        {{ $notes }}
    </div>

    <p>Demikian Berita Acara ini dibuat dengan sesungguhnya untuk dapat dipergunakan sebagaimana mestinya.</p>

    <table width="100%" style="margin-top: 50px;">
        <tr>
            <td width="50%" align="center">
                {{ $tempatTanggal }}<br>
                Mengetahui,<br>
                Kepala Sekolah<br><br><br>
                @if ($app->urlBerkas('signature'))
                    <img src="{{ $app->urlBerkas('signature') }}" alt="Tanda tangan" style="max-height:60px;max-width:150px;"><br>
                @else
                    <br><br>
                @endif
                ( <strong>{{ $kepala['nama'] ?: '....................................................' }}</strong> )<br>
                NIP. {{ $kepala['nip'] ?: '......................' }}
            </td>
            <td width="50%" align="center">
                {{ $tempatTanggal }}<br>
                Pengawas Ruang,<br><br><br><br><br>
                ( <strong>{{ $proctorName ?: '....................................................' }}</strong> )<br>
                NIP. {{ $supervisorNip ?: '......................' }}
            </td>
        </tr>
    </table>
</body>
</html>
