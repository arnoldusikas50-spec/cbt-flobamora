<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Hasil Ujian Praktik</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        body { font-family: Arial, sans-serif; font-size: 10pt; color: #000; margin: 0; padding: 0; }
        h4 { font-size: 11pt; margin: 14px 0 6px; text-transform: uppercase; letter-spacing: .3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #000; padding: 3px 6px; font-size: 9pt; vertical-align: top; }
        th { background: #eee; text-align: left; }
        .c { text-align: center; }
        .r { text-align: right; }
        .info td { border: none; padding: 2px 8px 2px 0; font-size: 10pt; }
        .info td.nilai { font-weight: bold; }
        .kosong { font-style: italic; color: #555; }
        .catatan { font-size: 8.5pt; color: #444; margin-top: 4px; }
        .ttd { width: 100%; margin-top: 20px; }
        .ttd td { border: none; text-align: center; vertical-align: top; width: 50%; }
        .space { height: 60px; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
@include('documents._kop', [
    'app' => $app,
    'judul' => 'Laporan Hasil Ujian Praktik',
    'subjudul' => $praktik->judul,
    'mode' => 'resmi',
])

<h4>A. Identitas Ujian Praktik</h4>
<table class="info">
    <tr>
        <td width="16%">Judul</td><td width="3%">:</td><td class="nilai" width="31%">{{ $praktik->judul }}</td>
        <td width="16%">Jenis</td><td width="3%">:</td><td class="nilai">{{ ucwords(str_replace('_', ' ', (string) $praktik->jenis_praktik)) }}</td>
    </tr>
    <tr>
        <td>Mata Pelajaran</td><td>:</td><td class="nilai">{{ $praktik->mapel?->name ?? '-' }}</td>
        <td>Kelas</td><td>:</td><td class="nilai">{{ $praktik->kelas?->name ?? '-' }}</td>
    </tr>
    <tr>
        <td>Penyusun</td><td>:</td><td class="nilai">{{ $praktik->creator?->name ?? '-' }}</td>
        <td>KKM</td><td>:</td><td class="nilai">{{ $statistik['kkm'] }}</td>
    </tr>
    <tr>
        <td>Waktu Pelaksanaan</td><td>:</td><td class="nilai">{{ $praktik->tanggal_mulai?->format('d/m/Y H:i') ?? '-' }}</td>
        <td>Batas Akhir</td><td>:</td><td class="nilai">{{ $praktik->tanggal_selesai?->format('d/m/Y H:i') ?? '-' }}</td>
    </tr>
    <tr>
        <td>Penyaring</td><td>:</td><td class="nilai">{{ $filters === [] ? 'tanpa filter' : collect($filters)->map(fn ($label, $key) => str_replace('_', ' ', $key).': '.$label)->implode(', ') }}</td>
        <td>Dicetak</td><td>:</td><td class="nilai">{{ $tanggal_cetak }}</td>
    </tr>
</table>

<h4>B. Ringkasan Nilai</h4>
<table class="info">
    <tr>
        <td width="16%">Total Baris</td><td width="3%">:</td><td class="nilai" width="31%">{{ $statistik['total'] }}</td>
        <td width="16%">Sudah Mengumpulkan</td><td width="3%">:</td><td class="nilai">{{ $statistik['sudah_kumpul'] }}</td>
    </tr>
    <tr>
        <td>Sudah Dinilai</td><td>:</td><td class="nilai">{{ $statistik['sudah_nilai'] }}</td>
        <td>Rata-rata Nilai</td><td>:</td><td class="nilai">{{ $statistik['rata_rata'] === null ? '-' : number_format($statistik['rata_rata'], 2) }}</td>
    </tr>
    <tr>
        <td>Nilai Tertinggi</td><td>:</td><td class="nilai">{{ $statistik['tertinggi'] === null ? '-' : number_format($statistik['tertinggi'], 2) }}</td>
        <td>Nilai Terendah</td><td>:</td><td class="nilai">{{ $statistik['terendah'] === null ? '-' : number_format($statistik['terendah'], 2) }}</td>
    </tr>
    <tr>
        <td>Tuntas (≥ KKM)</td><td>:</td><td class="nilai">{{ $statistik['tuntas'] }}</td>
        <td>Belum Tuntas</td><td>:</td><td class="nilai">{{ $statistik['belum_tuntas'] }}</td>
    </tr>
</table>

<h4>C. Sebaran Predikat KKTP</h4>
<table>
    <thead>
        <tr>
            <th class="c" style="width:12%">Predikat</th>
            <th style="width:38%">Label</th>
            <th class="c" style="width:12%">Jumlah</th>
            <th class="c">Persentase</th>
        </tr>
    </thead>
    <tbody>
        @foreach($distribusi as $d)
            <tr>
                <td class="c">{{ $d['predikat'] }}</td>
                <td>{{ $d['label'] }}</td>
                <td class="c">{{ $d['jumlah'] }}</td>
                <td class="c">{{ $statistik['total'] === 0 ? '-' : round($d['jumlah'] / $statistik['total'] * 100, 1) }}%</td>
            </tr>
        @endforeach
    </tbody>
</table>
<p class="catatan">
    KKTP = 86–100 Mahir, 66–85 Cakap, 41–65 Layak, 0–40 Baru Berkembang; predikat setiap baris
    dihitung dari nilai akhir dengan ambang yang sama seperti penilaian otomatis sistem.
</p>

<h4>D. Data Hasil Per Peserta</h4>
@if($baris === [])
    <p class="kosong">Belum ada hasil pengerjaan pada ujian praktik ini dengan penyaring tersebut.</p>
@else
    <table>
        <thead>
            <tr>
                <th class="c" style="width:4%">No.</th>
                <th style="width:9%">NIS</th>
                <th style="width:9%">NISN</th>
                <th style="width:18%">Nama</th>
                <th style="width:10%">Kelas</th>
                <th class="c" style="width:11%">Status Kerja</th>
                <th class="c" style="width:11%">Status Nilai</th>
                <th class="r" style="width:8%">Nilai</th>
                <th class="c" style="width:6%">KKTP</th>
                <th class="c" style="width:9%">Tuntas</th>
                <th class="c" style="width:8%">Durasi</th>
                <th class="c" style="width:12%">Waktu Submit</th>
                <th>Umpan Balik Guru</th>
            </tr>
        </thead>
        <tbody>
            @foreach($baris as $r)
                <tr>
                    <td class="c">{{ $r['no'] }}</td>
                    <td>{{ $r['nis'] }}</td>
                    <td>{{ $r['nisn'] }}</td>
                    <td>{{ $r['nama'] }}</td>
                    <td>{{ $r['kelas'] }}</td>
                    <td class="c">{{ $r['status_pengerjaan'] }}</td>
                    <td class="c">{{ $r['status_penilaian'] }}</td>
                    <td class="r">{{ $r['nilai'] }}</td>
                    <td class="c">{{ $r['predikat'] }}</td>
                    <td class="c">{{ $r['tuntas'] }}</td>
                    <td class="c">{{ $r['durasi'] }}</td>
                    <td class="c">{{ $r['waktu_submit'] }}</td>
                    <td>{{ $r['feedback'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<table class="ttd">
    <tr>
        <td>
            <div>Mengetahui,</div>
            <div>Guru Pengampu</div>
            <div class="space"></div>
            <div><strong>{{ $praktik->creator?->name ?? '-' }}</strong></div>
        </td>
        <td>
            <div>Peserta Didik,</div>
            <div>Ketua Panitia CBT</div>
            <div class="space"></div>
            <div><strong>( .................................... )</strong></div>
            <div>NIP. ....................................</div>
        </td>
    </tr>
</table>

<p class="catatan">
    Dokumen ini memuat {{ $statistik['total'] }} baris hasil. Alamat IP, penjelajah web, dan
    jawaban mentah peserta tidak disertakan.
</p>
</body>
</html>
