<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pratinjau: Kisi-Kisi - {{ $bank->name ?: $bank->code }}</title>
    @include('cbt.banksoal.cetak._styles')
    <style>
        @page { size: A4 landscape; margin: 12mm 14mm 14mm 14mm; }
        body { font-size: 9.5pt; }
        .sheet { width: 297mm; min-height: 210mm; padding: 12mm 14mm 14mm 14mm; }
        .doc-title { text-align: center; margin-bottom: 10px; }
        .doc-title h1 { margin: 0; font-size: 11.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; }
        .doc-title .sub { font-size: 9.5pt; font-weight: 700; margin-top: 2px; }
        .doc-title .kode { font-family: "Courier New", monospace; font-size: 9pt; font-weight: 700; margin-top: 2px; }
        .meta-table { width: 100%; border-collapse: collapse; margin: 6px 0 10px; font-size: 9.5pt; }
        .meta-table td { padding: 2px 5px; vertical-align: top; }
        .meta-label { width: 15%; font-weight: 700; white-space: nowrap; }
        .meta-colon { width: 2%; }
        .meta-val { width: 33%; }
        .kisi-table { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
        .kisi-table thead th {
            border: 1px solid #111; background: #eef2f6; padding: 7px 5px;
            font-weight: 700; text-align: center; vertical-align: middle;
        }
        .kisi-table tbody td {
            border: 1px solid #111; padding: 5px 6px; vertical-align: top;
        }
        .kisi-table tbody tr:nth-child(even) { background: #fafafa; }
        .kisi-table tbody tr { break-inside: avoid; page-break-inside: avoid; }
        .text-center { text-align: center; }
        .font-bold { font-weight: 700; }
        .ttd-wrap { width: 100%; margin-top: 22px; border-collapse: collapse; break-inside: avoid; page-break-inside: avoid; }
        .ttd-wrap td { width: 50%; text-align: center; vertical-align: top; font-size: 9.5pt; padding-top: 6px; }
        .ttd-space { height: 54px; }
        .ttd-name { font-weight: 700; text-decoration: underline; }
    </style>
</head>
<body>
    @include('cbt.banksoal.cetak._toolbar', [
        'embed' => $embed,
        'judulPreview' => 'Pratinjau: Kisi-Kisi - ' . ($bank->name ?: $bank->code),
        'urlTabBaru' => route('cbt.question_banks.cetak_kisi_kisi', $bank->id),
        'orientasi' => 'A4 Landscape',
        'aktifDoc' => 'kisi_kisi',
        'jumlahButir' => count($rows),
    ])

    <div class="preview-stage" id="cbtPreviewStage">
        <div class="sheet">
            @include('cbt.banksoal.cetak._kop')

            <div class="doc-title">
                <h1>KISI-KISI PENULISAN SOAL ASESMEN STANDAR KURIKULUM MERDEKA</h1>
                <div class="sub">JENIS ASESMEN: {{ $bank->examType?->code ?: ($bank->examType?->name ?: 'UJIAN') }}</div>
                <div class="kode">[ KODE NASKAH: {{ $bank->code }} ]</div>
            </div>

            <table class="meta-table">
                <tr>
                    <td class="meta-label">Satuan Pendidikan</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">{{ $setting->namaSekolah() }}</td>
                    <td class="meta-label">Alokasi Waktu</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">{{ $durasiMenit }} Menit</td>
                </tr>
                <tr>
                    <td class="meta-label">Mata Pelajaran</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">{{ $bank->subject?->name ?? '—' }}</td>
                    <td class="meta-label">Jumlah Soal</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">{{ count($rows) }} Butir Soal</td>
                </tr>
                <tr>
                    <td class="meta-label">Kelas / Fase</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">Kelas {{ $bank->level ?? 'Semua' }}{{ $fase !== '' ? ' / Fase ' . $fase : '' }}</td>
                    <td class="meta-label">Tahun Pelajaran</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">{{ $periode }}</td>
                </tr>
            </table>

            <table class="kisi-table">
                <thead>
                    <tr>
                        <th style="width:4%">No</th>
                        <th style="width:24%">Capaian Pembelajaran (CP)</th>
                        <th style="width:18%">Tujuan Pembelajaran (TP)</th>
                        <th style="width:13%">Lingkup Materi</th>
                        <th style="width:23%">Indikator Soal</th>
                        <th style="width:6%">Bentuk</th>
                        <th style="width:7%">Level</th>
                        <th style="width:5%">No. Soal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="text-center font-bold">{{ $row['no'] }}</td>
                            <td>{{ $row['cp'] }}</td>
                            <td>{{ $row['tp'] }}</td>
                            <td class="font-bold">{{ $row['lingkup_materi'] }}</td>
                            <td>{{ $row['indikator'] }}</td>
                            <td class="text-center">{{ $row['bentuk_kode'] }}</td>
                            <td class="text-center font-bold">{{ $row['level'] }}</td>
                            <td class="text-center font-bold">{{ $row['nomor_soal'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center" style="padding:36px; color:#6b7280; font-family:system-ui,sans-serif;">
                                Belum ada data kisi-kisi atau butir soal pada bank soal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <table class="ttd-wrap">
                <tr>
                    <td>
                        <div>Mengetahui,</div>
                        <div>Kepala Sekolah</div>
                        <div class="ttd-space"></div>
                        <div class="ttd-name">{{ $setting->headmaster_name ?: '—' }}</div>
                        <div>NIP. {{ $setting->headmaster_nip ?: '-' }}</div>
                    </td>
                    <td>
                        <div>{{ $setting->city ?: '—' }}, {{ now()->locale('id')->translatedFormat('d F Y') }}</div>
                        <div>Guru Mata Pelajaran</div>
                        <div class="ttd-space"></div>
                        <div class="ttd-name">{{ $bank->teacher?->name ?? '—' }}</div>
                        <div>NIP. {{ $bank->teacher?->nip ?? '-' }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
