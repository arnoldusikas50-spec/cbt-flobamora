<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Nilai — {{ $namaMapel }} {{ $namaKelas }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, sans-serif; font-size: 10pt; color: #111; }
        .header { text-align: center; margin-bottom: 14px; border-bottom: 2px solid #000; padding-bottom: 8px; }
        .header h2 { margin: 0; font-size: 14pt; text-transform: uppercase; }
        .header h3 { margin: 4px 0 0; font-size: 11pt; }
        table.info { width: 100%; margin-bottom: 10px; font-size: 9.5pt; }
        table.info td { padding: 2px 0; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #333; padding: 4px 5px; }
        table.data th { background-color: #f0f0f0; text-align: center; font-size: 9pt; }
        table.data td.c { text-align: center; }
        .ttd { margin-top: 28px; text-align: right; font-size: 10pt; }
        .ttd .nama { margin-top: 42px; font-weight: bold; border-top: 1px solid #000; display: inline-block; padding-top: 3px; }
        .bar { display: flex; gap: 8px; margin-bottom: 12px; }
        .bar a, .bar span { font-size: 9pt; padding: 5px 10px; border: 1px solid #666; text-decoration: none; color: #111; }
        @if($forPdf ?? false)
        .bar { display: none; }
        @else
        @media print { .bar { display: none; } }
        @endif
    </style>
</head>
<body>
    <div class="bar">
        <a href="javascript:window.print()">Cetak</a>
        <a href="{{ route('cbt.guru.nilai.rekap_csv', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}">Unduh Excel (.xlsx)</a>
        <a href="{{ route('cbt.guru.nilai.index') }}">Kembali</a>
    </div>

    <div class="header">
        <h2>{{ $setting->school_name ?? 'Satuan Pendidikan' }}</h2>
        <h3>REKAPITULASI NILAI — {{ strtoupper($namaMapel) }} — {{ strtoupper($namaKelas) }}</h3>
    </div>

    <table class="info">
        <tr>
            <td width="20%">Guru Pengampu</td>
            <td width="3%">:</td>
            <td>{{ $guru->name }}{{ $guru->nip ? ' (NIP '.$guru->nip.')' : '' }}</td>
            <td width="20%">Tahun Ajaran</td>
            <td width="3%">:</td>
            <td>{{ $tahunAjaran ?? '-' }}</td>
        </tr>
        <tr>
            <td>Semester</td>
            <td>:</td>
            <td>{{ $semesterNama ?? '-' }}</td>
            <td>KKM</td>
            <td>:</td>
            <td>{{ $kkm }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th rowspan="2" width="4%">No</th>
                <th rowspan="2" width="14%">NISN</th>
                <th rowspan="2" width="22%">Nama Siswa</th>
                <th colspan="4">Komponen</th>
                <th rowspan="2" width="8%">Nilai Akhir</th>
                <th rowspan="2" width="8%">Predikat</th>
                <th rowspan="2" width="10%">Status</th>
            </tr>
            <tr>
                <th width="8%">Formatif</th>
                <th width="8%">STS</th>
                <th width="8%">SAS</th>
                <th width="8%">Praktik</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekap as $r)
                @php $na = $r['nilai_akhir']; @endphp
                <tr>
                    <td class="c">{{ $loop->iteration }}</td>
                    <td>{{ $r['siswa']->nisn ?? '-' }}</td>
                    <td>{{ $r['siswa']->name }}</td>
                    <td class="c">{{ $r['komponen']['proses'] ?? '-' }}</td>
                    <td class="c">{{ $r['komponen']['sts'] ?? '-' }}</td>
                    <td class="c">{{ $r['komponen']['sas'] ?? '-' }}</td>
                    <td class="c">{{ $r['komponen']['praktik'] ?? '-' }}</td>
                    <td class="c"><b>{{ $na ?? '-' }}</b></td>
                    <td class="c">{{ $r['predikat']['huruf'] ?? '-' }}</td>
                    <td class="c">{{ $na === null ? 'BELUM LENGKAP' : ($na >= $kkm ? 'TUNTAS' : 'BELUM TUNTAS') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="c">Belum ada siswa pada kelas ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="ttd">
        <div>{{ $setting->city ?? '................' }}, {{ now()->format('d M Y') }}</div>
        <div>Guru Mata Pelajaran,</div>
        <div class="nama">{{ $guru->name }}</div>
        @if($guru->nip)
            <div>NIP. {{ $guru->nip }}</div>
        @endif
    </div>
</body>
</html>
