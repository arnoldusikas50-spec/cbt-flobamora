<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Hadir Peserta Ujian</title>
    <style>
        @page { size: A4; margin: 15mm; }
        body { font-family: Arial, sans-serif; font-size: 10pt; color: #111; }
        table.info { width: 100%; margin-bottom: 12px; }
        table.info td { padding: 2px 0; font-size: 10pt; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 5px; }
        table.data th, table.data td { border: 1px solid #333; padding: 6px; text-align: left; }
        table.data th { background-color: #f0f0f0; text-align: center; }
        .sign { height: 35px; width: 120px; }
        .signatures { margin-top: 30px; display: flex; justify-content: space-between; }
        .sig-box { width: 220px; text-align: center; }
    </style>
</head>
<body>
    @include('documents._kop', [
        'app' => $app,
        'judul' => 'DAFTAR HADIR PESERTA UJIAN',
        'subjudul' => $schedule->title,
    ])

    <table class="info">
        <tr>
            <td width="15%">Mata Pelajaran</td>
            <td width="2%">:</td>
            <td width="40%">{{ $schedule->questionBank?->name ?? '-' }}</td>
            <td width="15%">{{ !empty($classroom) ? 'Kelas' : 'Ruang' }}</td>
            <td width="2%">:</td>
            <td>{{ !empty($classroom) ? $classroom->name : ($room?->name ?? 'Semua Ruang') }}</td>
        </tr>
        <tr>
            <td>Waktu Pelaksanaan</td>
            <td>:</td>
            <td>{{ format_tanggal_waktu_id($schedule->start_time, 'd/m/Y H:i', false) }} - {{ format_waktu_id($schedule->end_time) }}</td>
            <td>Sesi</td>
            <td>:</td>
            <td>{{ $session?->name ?? 'Semua Sesi' }}</td>
        </tr>
        <tr>
            <td>Durasi</td>
            <td>:</td>
            <td>{{ $schedule->duration_minutes }} Menit</td>
            <td>Jumlah Peserta</td>
            <td>:</td>
            <td>{{ $attempts->count() }} Orang</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="22%">No. Peserta</th>
                <th width="40%">Nama Peserta</th>
                <th width="15%">Status</th>
                <th width="18%">Tanda Tangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attempts as $index => $attempt)
                <tr>
                    <td align="center">{{ $index + 1 }}</td>
                    <td>{{ $attempt->student?->participant_number ?? '-' }}</td>
                    <td>{{ $attempt->student?->name }}</td>
                    <td align="center">
                        @if($attempt->status === 'completed')
                            Hadir (Selesai)
                        @elseif($attempt->status === 'in_progress')
                            Hadir (Mengerjakan)
                        @else
                            {{ ucfirst($attempt->status) }}
                        @endif
                    </td>
                    <td class="sign">
                        {{ $index + 1 }}. ....................
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" align="center">Belum ada data peserta untuk sesi/ruang ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table width="100%" style="margin-top: 40px;">
        <tr>
            <td width="60%"></td>
            <td width="40%" align="center">
                {{ $tempatTanggal }}<br>
                Pengawas Ruang,<br><br><br><br>
                ( <strong>{{ $pengawas['nama'] ?: '....................................................' }}</strong> )<br>
                NIP. {{ $pengawas['nip'] ?: '......................' }}
            </td>
        </tr>
    </table>
</body>
</html>
