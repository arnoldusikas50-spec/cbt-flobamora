<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Nilai — {{ $namaMapel }} {{ $namaKelas }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm 12mm 14mm 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #1e293b;
            margin: 0;
            padding: {{ ($forPdf ?? false) ? '0' : '16px 20px' }};
            background: {{ ($forPdf ?? false) ? '#ffffff' : '#f1f5f9' }};
        }
        .sheet {
            background: #ffffff;
            margin: 0 auto;
            @if(!($forPdf ?? false))
                max-width: 1120px;
                padding: 24px 28px;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
            @endif
        }
        .toolbar {
            max-width: 1120px;
            margin: 0 auto 12px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .toolbar-title {
            font-size: 10pt;
            font-weight: bold;
            color: #0f172a;
        }
        .toolbar-actions { display: flex; flex-wrap: wrap; gap: 6px; }
        .btn {
            display: inline-block;
            font-size: 8.5pt;
            font-weight: bold;
            padding: 6px 12px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            text-decoration: none;
        }
        .btn:hover { background: #f8fafc; }
        .btn-pdf { background: #dc2626; border-color: #dc2626; color: #ffffff; }
        .btn-pdf:hover { background: #b91c1c; }
        .btn-primary { background: #4f46e5; border-color: #4f46e5; color: #ffffff; }
        .btn-primary:hover { background: #4338ca; }
        .btn-excel { background: #059669; border-color: #059669; color: #ffffff; }
        .btn-excel:hover { background: #047857; }

        .kop {
            text-align: center;
            padding-bottom: 8px;
            margin-bottom: 12px;
            border-bottom: 2.5px solid #0f172a;
        }
        .kop-line {
            border-top: 1px solid #0f172a;
            margin-top: 2px;
        }
        .kop h2 {
            margin: 0;
            font-size: 13pt;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #0f172a;
        }
        .kop .alamat {
            margin: 2px 0 0;
            font-size: 8pt;
            color: #475569;
        }
        .kop h3 {
            margin: 6px 0 0;
            font-size: 10.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #1e293b;
        }

        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.5pt;
        }
        table.meta td { padding: 2px 4px; vertical-align: top; }
        table.meta td.lbl { width: 15%; font-weight: bold; color: #334155; }
        table.meta td.sep { width: 2%; text-align: center; }
        table.meta td.val { width: 33%; color: #0f172a; }

        table.data {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }
        table.data th, table.data td {
            border: 1px solid #cbd5e1;
            padding: 5px 5px;
            vertical-align: middle;
        }
        table.data thead th {
            text-align: center;
            font-weight: bold;
            color: #ffffff;
            background-color: #4f46e5;
            font-size: 8pt;
        }
        table.data thead th.grp-komp { background-color: #e0e7ff; color: #1e1b4b; }
        table.data thead th.sub-komp { background-color: #eef2ff; color: #1e293b; font-size: 7.5pt; }
        table.data thead th.col-final { background-color: #059669; color: #ffffff; }
        table.data tbody tr.zebra { background-color: #f8fafc; }
        table.data td.c { text-align: center; }
        table.data td.nama { font-weight: bold; color: #0f172a; }
        table.data td.mono { font-family: DejaVu Sans Mono, monospace; font-size: 7.5pt; }
        table.data td.final {
            text-align: center;
            font-weight: bold;
            font-size: 8.5pt;
            background-color: #ecfdf5;
            color: #047857;
        }
        table.data td.final-low {
            text-align: center;
            font-weight: bold;
            font-size: 8.5pt;
            background-color: #fef2f2;
            color: #b91c1c;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 7pt;
            font-weight: bold;
        }
        .badge-ok { background: #dcfce7; color: #15803d; }
        .badge-low { background: #fee2e2; color: #b91c1c; }
        .badge-na { background: #f1f5f9; color: #64748b; }

        table.data tfoot td {
            background-color: #e2e8f0;
            font-weight: bold;
            color: #0f172a;
            font-size: 8pt;
        }

        .catatan {
            margin-top: 8px;
            font-size: 7.5pt;
            color: #64748b;
            font-style: italic;
        }

        table.ttd-wrap {
            width: 100%;
            margin-top: 22px;
            border-collapse: collapse;
        }
        table.ttd-wrap td {
            width: 50%;
            vertical-align: top;
            font-size: 8.5pt;
            padding: 0 8px;
        }
        .ttd-box { text-align: left; width: 230px; margin-left: auto; }
        .ttd-space { height: 52px; }
        .ttd-name {
            font-weight: bold;
            border-bottom: 1px solid #0f172a;
            display: inline-block;
            padding-bottom: 1px;
        }

        @if($forPdf ?? false)
            .toolbar { display: none !important; }
        @else
            @media print {
                body { background: #ffffff; padding: 0; }
                .toolbar { display: none !important; }
                .sheet { border: none; box-shadow: none; padding: 0; max-width: none; }
            }
        @endif
    </style>
</head>
<body>
@php
    $bobotAktif = $bobot ?? ['proses' => 40, 'sts' => 20, 'sas' => 20, 'praktik' => 20];
    $kkmVal = (float) ($kkm ?? 75);
    $angka = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');

    $nilaiList = collect($rekap)->map(fn ($r) => $r['nilai_rapor'] ?? ($r['nilai_akhir'] === null ? null : (int) round((float) $r['nilai_akhir'], 0)))
        ->filter(fn ($v) => $v !== null);
    $jmlTuntas = $nilaiList->filter(fn ($v) => $v >= $kkmVal)->count();
    $avgKelas = $nilaiList->isNotEmpty() ? round($nilaiList->avg(), 1) : null;
    $maxKelas = $nilaiList->isNotEmpty() ? $nilaiList->max() : null;
    $minKelas = $nilaiList->isNotEmpty() ? $nilaiList->min() : null;
    $alamat = method_exists($setting, 'alamatLengkap') ? $setting->alamatLengkap() : ($setting->address ?? '');
    $tahunTampil = $tahunAjaran !== null ? (trim((string) preg_replace('/^Tahun Pelajaran\s*/i', '', (string) $tahunAjaran)) ?: '-') : '-';
    $semesterTampil = $semesterNama !== null && trim((string) $semesterNama) !== '' ? ucfirst(strtolower(trim((string) $semesterNama))) : '-';
@endphp

@if(!($forPdf ?? false))
    <div class="toolbar">
        <div class="toolbar-title">Rekap Nilai — {{ $namaMapel }} ({{ $namaKelas }})</div>
        <div class="toolbar-actions">
            <a class="btn btn-pdf" href="{{ route('cbt.guru.nilai.rekap', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected, 'format' => 'pdf']) }}">
                Unduh PDF
            </a>
            <a class="btn btn-primary" target="_blank" href="{{ route('cbt.guru.nilai.rekap', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected, 'format' => 'stream']) }}">
                Buka PDF (DomPDF)
            </a>
            <a class="btn" href="javascript:window.print()">Cetak</a>
            <a class="btn btn-excel" href="{{ route('cbt.guru.nilai.akhir_erapor', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}">
                Excel e-Rapor
            </a>
            <a class="btn" href="{{ route('cbt.guru.nilai.akhir', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}">
                Kembali
            </a>
        </div>
    </div>
@endif

<div class="sheet">
    <div class="kop">
        <h2>{{ $setting->namaSekolah() }}</h2>
        @if($alamat !== '')
            <div class="alamat">{{ $alamat }}</div>
        @endif
        <div class="kop-line"></div>
        <h3>Rekapitulasi Nilai Akhir (e-Rapor) — {{ strtoupper($namaMapel) }}</h3>
    </div>

    <table class="meta">
        <tr>
            <td class="lbl">Mata Pelajaran</td>
            <td class="sep">:</td>
            <td class="val">{{ $namaMapel }}</td>
            <td class="lbl">Tahun Pelajaran</td>
            <td class="sep">:</td>
            <td class="val">{{ $tahunTampil }}</td>
        </tr>
        <tr>
            <td class="lbl">Kelas</td>
            <td class="sep">:</td>
            <td class="val">{{ $namaKelas }}</td>
            <td class="lbl">Semester</td>
            <td class="sep">:</td>
            <td class="val">{{ $semesterTampil }}</td>
        </tr>
        <tr>
            <td class="lbl">Guru Pengampu</td>
            <td class="sep">:</td>
            <td class="val">{{ $guru->name }}{{ $guru->nip ? ' (NIP '.$guru->nip.')' : '' }}</td>
            <td class="lbl">KKTP / Bobot</td>
            <td class="sep">:</td>
            <td class="val">
                {{ $angka($kkmVal) }} &nbsp;|&nbsp;
                LM {{ $bobotAktif['proses'] }}%, STS {{ $bobotAktif['sts'] }}%, SAS {{ $bobotAktif['sas'] }}%, Praktik {{ $bobotAktif['praktik'] }}%
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th rowspan="2" width="4%">No</th>
                <th rowspan="2" width="12%">NISN</th>
                <th rowspan="2" width="24%">Nama Siswa</th>
                <th colspan="4" class="grp-komp">Komponen Nilai</th>
                <th rowspan="2" width="10%" class="col-final">Nilai Akhir<br>(e-Rapor)</th>
                <th rowspan="2" width="11%">Status</th>
                <th rowspan="2" width="15%">Keterangan</th>
            </tr>
            <tr>
                <th width="6%" class="sub-komp">LM</th>
                <th width="6%" class="sub-komp">STS</th>
                <th width="6%" class="sub-komp">SAS</th>
                <th width="6%" class="sub-komp">Praktik</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekap as $r)
                @php
                    $na = $r['nilai_akhir'];
                    $bulat = $r['nilai_rapor'] ?? ($na === null ? null : (int) round((float) $na, 0));
                    $tuntas = $bulat !== null && $bulat >= $kkmVal;
                @endphp
                <tr class="{{ $loop->even ? 'zebra' : '' }}">
                    <td class="c">{{ $loop->iteration }}</td>
                    <td class="c mono">{{ $r['siswa']->nisn ?? '—' }}</td>
                    <td class="nama">{{ $r['siswa']->name }}</td>
                    <td class="c">{{ $angka($r['komponen']['proses'] ?? null) }}</td>
                    <td class="c">{{ $angka($r['komponen']['sts'] ?? null) }}</td>
                    <td class="c">{{ $angka($r['komponen']['sas'] ?? null) }}</td>
                    <td class="c">{{ $angka($r['komponen']['praktik'] ?? null) }}</td>
                    <td class="{{ $bulat !== null && !$tuntas ? 'final-low' : 'final' }}">{{ $bulat ?? '—' }}</td>
                    <td class="c">
                        @if($bulat === null)
                            <span class="badge badge-na">BELUM LENGKAP</span>
                        @elseif($tuntas)
                            <span class="badge badge-ok">TUNTAS</span>
                        @else
                            <span class="badge badge-low">BELUM TUNTAS</span>
                        @endif
                    </td>
                    <td style="font-size: 7pt; color: #475569;">
                        @if(!empty($r['deskripsi_tinggi']))
                            {{ \Illuminate\Support\Str::limit($r['deskripsi_tinggi'], 65) }}
                        @elseif(!empty($r['deskripsi_rendah']))
                            {{ \Illuminate\Support\Str::limit($r['deskripsi_rendah'], 65) }}
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="c" style="padding: 16px; color: #64748b;">Belum ada siswa terdaftar pada kelas ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if($nilaiList->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="7" style="text-align: right;">RINGKASAN KELAS (Rata-Rata / Min–Max / Tuntas)</td>
                    <td class="c">{{ $avgKelas }}</td>
                    <td class="c">{{ $jmlTuntas }}/{{ $nilaiList->count() }}</td>
                    <td class="c" style="font-weight: normal; font-size: 7.5pt;">Min {{ $minKelas }} · Max {{ $maxKelas }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="catatan">
        * Nilai Akhir (e-Rapor) merupakan pembulatan bilangan bulat dari perhitungan tertimbang komponen yang terisi.
    </div>

    <table class="ttd-wrap">
        <tr>
            <td>
                &nbsp;
            </td>
            <td>
                <div class="ttd-box">
                    <div>{{ $setting->city ?? '................' }}, {{ now()->translatedFormat('d F Y') }}</div>
                    <div>Guru Mata Pelajaran,</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-name">{{ $guru->name }}</div>
                    @if($guru->nip)
                        <div>NIP. {{ $guru->nip }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
