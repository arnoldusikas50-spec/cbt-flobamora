<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SK Panitia — {{ $sk->judul_sk }}</title>
@php
    $isPdf = (bool) ($forPdf ?? true);
    $fontRegular = public_path('assets/fonts/bookman/BOOKOS.TTF');
    $fontBold = public_path('assets/fonts/bookman/BOOKOSB.TTF');
    $fontItalic = public_path('assets/fonts/bookman/BOOKOSI.TTF');
    $fontBoldItalic = public_path('assets/fonts/bookman/BOOKOSBI.TTF');
    $fontUrl = fn (string $file, string $path) => $isPdf
        ? 'file://'.str_replace('\\', '/', $path)
        : asset('assets/fonts/bookman/'.$file);
@endphp
    <style>
        @if(file_exists($fontRegular))
        @font-face {
            font-family: 'Bookman Old Style';
            src: url('{{ $fontUrl('BOOKOS.TTF', $fontRegular) }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        @endif
        @if(file_exists($fontBold))
        @font-face {
            font-family: 'Bookman Old Style';
            src: url('{{ $fontUrl('BOOKOSB.TTF', $fontBold) }}') format('truetype');
            font-weight: bold;
            font-style: normal;
        }
        @endif
        @if(file_exists($fontItalic))
        @font-face {
            font-family: 'Bookman Old Style';
            src: url('{{ $fontUrl('BOOKOSI.TTF', $fontItalic) }}') format('truetype');
            font-weight: normal;
            font-style: italic;
        }
        @endif
        @if(file_exists($fontBoldItalic))
        @font-face {
            font-family: 'Bookman Old Style';
            src: url('{{ $fontUrl('BOOKOSBI.TTF', $fontBoldItalic) }}') format('truetype');
            font-weight: bold;
            font-style: italic;
        }
        @endif

        /* Standar Tata Naskah Dinas A4 Portrait */
        @page {
            size: A4 portrait;
            margin: 1.5cm 2cm 2cm 2.5cm;
        }

        body {
            font-family: 'Bookman Old Style', 'DejaVu Serif', serif;
            font-size: 9.5pt;
            line-height: 1.38;
            color: #000000;
            margin: 0;
            padding: 0;
        }

        .kop-img-wrap {
            width: 100%;
            margin-bottom: 10pt;
            text-align: center;
        }
        .kop-img-wrap img {
            width: 100%;
            max-height: 120pt;
            height: auto;
            display: block;
        }

        .kop {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5pt double #000;
            padding-bottom: 5pt;
            margin-bottom: 10pt;
        }
        .kop td { vertical-align: middle; }
        .kop-logo { width: 62pt; text-align: center; }
        .kop-logo img { max-height: 58pt; max-width: 58pt; }
        .kop-text { text-align: center; }
        .kop-text .p1 { font-size: 10pt; text-transform: uppercase; letter-spacing: 0.3pt; }
        .kop-text .p2 { font-size: 10.5pt; text-transform: uppercase; font-weight: bold; }
        .kop-text .p3 { font-size: 13pt; font-weight: bold; text-transform: uppercase; }
        .kop-text .p4 { font-size: 8pt; font-style: italic; }

        .center { text-align: center; }
        .bold { font-weight: bold; }

        .title-sk {
            text-align: center;
            margin: 10pt 0 12pt 0;
            font-size: 10pt;
            line-height: 1.38;
        }
        .title-sk .utama { font-weight: bold; text-transform: uppercase; }

        .heading-kepala {
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10pt;
            margin: 10pt 0 6pt 0;
        }

        table.naskah {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            line-height: 1.36;
        }
        table.naskah td {
            vertical-align: top;
            padding: 2.5pt 2pt;
        }
        table.naskah td.label { width: 96pt; font-weight: normal; }
        table.naskah td.sep { width: 12pt; text-align: center; }
        table.naskah p { margin: 0 0 3pt 0; text-align: justify; }
        ol.sk-list, ol.sk-alpha { margin: 0; padding-left: 16pt; }
        ol.sk-alpha { list-style-type: lower-alpha; }
        ol.sk-list li, ol.sk-alpha li { margin-bottom: 2.5pt; text-align: justify; }

        table.lamp-head {
            margin: 2pt 0 10pt 0;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.32;
        }
        table.lamp-head td { padding: 1pt 3pt 1pt 0; vertical-align: top; }

        .lamp-title {
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10pt;
            line-height: 1.35;
            margin: 8pt 0 8pt 0;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            line-height: 1.28;
            margin-top: 4pt;
        }
        table.data th, table.data td {
            border: 0.75pt solid #000000;
            padding: 4pt 5.5pt;
            vertical-align: top;
        }
        table.data th {
            background: #e2e8f0;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: 8pt;
            letter-spacing: 0.2pt;
        }
        table.data tr { page-break-inside: avoid; }
        table.data td.no { text-align: center; width: 24pt; }
        table.data tr.subhead td {
            background: #cbd5e1;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: 8.2pt;
            padding: 4.5pt 5pt;
        }
        table.data p { margin: 0 0 2pt 0; text-align: justify; }
        ul.uraian, table.data ol { margin: 0; padding-left: 13pt; }
        ul.uraian li, table.data ol li { margin-bottom: 1.8pt; text-align: justify; }

        .ttd-wrap {
            width: 100%;
            margin-top: 18pt;
            page-break-inside: avoid;
        }
        .ttd-box {
            width: 215pt;
            margin-left: auto;
            font-size: 9pt;
            line-height: 1.32;
            position: relative;
        }
        .ttd-box table { border-collapse: collapse; margin-bottom: 3pt; }
        .ttd-box table td { padding: 0 3pt 0 0; vertical-align: top; }
        .ttd-box .jabatan { font-weight: bold; margin-bottom: 46pt; }
        .ttd-box .nama { font-weight: bold; text-decoration: underline; }
        .ttd-sign { position: absolute; top: 34pt; left: 8pt; height: 50pt; }
        .ttd-stamp { position: absolute; top: 20pt; left: -32pt; height: 74pt; opacity: 0.85; }

        .page-break { page-break-before: always; }

        @if(! $isPdf)
        @media screen {
            html { background: #e2e8f0; padding: 18px 12px; }
            body {
                width: 210mm;
                min-height: 297mm;
                margin: 0 auto;
                padding: 1.5cm 2cm 2cm 2.5cm;
                background: #ffffff;
                box-shadow: 0 4px 20px rgba(15, 23, 42, 0.14);
                box-sizing: border-box;
            }
            .page-break {
                margin: 28pt -2cm 24pt -2.5cm;
                border-top: 12pt solid #e2e8f0;
                border-bottom: 1pt dashed #94a3b8;
                padding-top: 20pt;
            }
        }
        @media print {
            html, body { background: #ffffff; padding: 0; margin: 0; box-shadow: none; width: auto; }
            .page-break { margin: 0; border: none; padding: 0; }
        }
        @endif
    </style>
</head>
<body>
@php
    $assetUrl = fn (?string $rel) => $rel ? ($isPdf ? public_path(ltrim($rel, '/')) : asset(ltrim($rel, '/'))) : null;
    $kopHeaderExists = $setting->school_header && file_exists(public_path(ltrim($setting->school_header, '/')));
    $kopHeaderPath = $kopHeaderExists ? $assetUrl($setting->school_header) : null;
    $hasKopImage = (bool) $kopHeaderPath;
    $logoLeftExists = $setting->logo_left && file_exists(public_path(ltrim($setting->logo_left, '/')));
    $logoLeftPath = $logoLeftExists ? $assetUrl($setting->logo_left) : null;
    $logoRightExists = $setting->logo_right && file_exists(public_path(ltrim($setting->logo_right, '/')));
    $logoRightPath = $logoRightExists ? $assetUrl($setting->logo_right) : null;
    $stampExists = $setting->stamp && file_exists(public_path(ltrim($setting->stamp, '/')));
    $stampPath = $stampExists ? $assetUrl($setting->stamp) : null;
    $signExists = $setting->signature && file_exists(public_path(ltrim($setting->signature, '/')));
    $signPath = $signExists ? $assetUrl($setting->signature) : null;
    $tahunPelajaran = $sk->academicYear?->year ?? date('Y').'/'.(date('Y') + 1);
    $tanggalSk = $sk->tanggal_ditetapkan
        ? format_tanggal_id($sk->tanggal_ditetapkan, 'd F Y')
        : format_tanggal_id(now(), 'd F Y');
    $schoolName = $setting->school_name ?: 'SEKOLAH';
    $provinceName = $setting->province ? 'PEMERINTAH PROVINSI '.mb_strtoupper($setting->province) : 'PEMERINTAH PROVINSI';
    $jabatanTtd = $sk->jabatan_penandatangan ?: ('Kepala '.$schoolName);
@endphp

{{-- ══ HELPER CLOSURE KOP SURAT ══ --}}
@php
    $renderKop = function () use ($hasKopImage, $kopHeaderPath, $logoLeftPath, $logoRightPath, $provinceName, $schoolName, $setting) {
        ob_start();
@endphp
@if ($hasKopImage)
    <div class="kop-img-wrap">
        <img src="{{ $kopHeaderPath }}" alt="Kop Surat">
    </div>
@else
<table class="kop">
    <tr>
        <td class="kop-logo">
            @if ($logoLeftPath)
                <img src="{{ $logoLeftPath }}" alt="Logo">
            @endif
        </td>
        <td class="kop-text">
            <div class="p1">{{ $provinceName }}</div>
            <div class="p2">DINAS PENDIDIKAN DAN KEBUDAYAAN</div>
            <div class="p3">{{ mb_strtoupper($schoolName) }}</div>
            <div class="p4">
                Alamat: {{ $setting->address ?? '-' }}
                @if($setting->postal_code), Kode Pos {{ $setting->postal_code }}@endif
                <br>
                @if($setting->website)Website: {{ $setting->website }}@endif
                @if($setting->email) &ndash; Email: {{ $setting->email }}@endif
            </div>
        </td>
        <td class="kop-logo">
            @if ($logoRightPath)
                <img src="{{ $logoRightPath }}" alt="Logo">
            @endif
        </td>
    </tr>
</table>
@endif
@php
        return ob_get_clean();
    };
@endphp

{{-- ══════════════════════════════════════════════════════════════════════ --}}
{{-- BAGIAN 1: BATANG TUBUH SURAT KEPUTUSAN                                 --}}
{{-- ══════════════════════════════════════════════════════════════════════ --}}
{!! $renderKop() !!}

<div class="title-sk">
    <div>SURAT KEPUTUSAN</div>
    <div class="utama">KEPALA {{ mb_strtoupper($schoolName) }}</div>
    <div>Nomor : {{ $sk->nomor_sk ?: '....../....../....../'.date('Y') }}</div>
    <div>TENTANG</div>
    <div class="utama">PEMBENTUKAN {{ mb_strtoupper($sk->judul_sk) }}</div>
    <div class="utama">{{ mb_strtoupper($schoolName) }}</div>
    <div class="utama">TAHUN PELAJARAN {{ $tahunPelajaran }}</div>
</div>

<div class="center bold" style="margin: 10px 0 6px 0;">KEPALA {{ mb_strtoupper($schoolName) }}</div>

<table class="naskah">
    <tr>
        <td class="label">Menimbang</td>
        <td class="sep">:</td>
        <td>
            @php $menimbangArr = (array) ($sk->menimbang ?? []); @endphp
            @if (count($menimbangArr) === 1 && str_contains((string) $menimbangArr[0], '<'))
                {!! $menimbangArr[0] !!}
            @else
                <ol class="sk-alpha">
                    @foreach ($menimbangArr as $m)
                        <li>{!! $m !!}</li>
                    @endforeach
                </ol>
            @endif
        </td>
    </tr>
    <tr>
        <td class="label" style="padding-top:8px;">Mengingat</td>
        <td class="sep" style="padding-top:8px;">:</td>
        <td style="padding-top:8px;">
            @php $mengingatArr = (array) ($sk->mengingat ?? []); @endphp
            @if (count($mengingatArr) === 1 && str_contains((string) $mengingatArr[0], '<'))
                {!! $mengingatArr[0] !!}
            @else
                <ol class="sk-list">
                    @foreach ($mengingatArr as $mg)
                        <li>{!! $mg !!}</li>
                    @endforeach
                </ol>
            @endif
        </td>
    </tr>
    @if ($sk->memperhatikan)
    <tr>
        <td class="label" style="padding-top:8px;">Memperhatikan</td>
        <td class="sep" style="padding-top:8px;">:</td>
        <td style="padding-top:8px; text-align:justify;">{!! $sk->memperhatikan !!}</td>
    </tr>
    @endif
</table>

<div class="center bold" style="margin: 14px 0 6px 0; font-size: 11px;">MEMUTUSKAN</div>

<table class="naskah">
    <tr>
        <td class="label">Menetapkan</td>
        <td class="sep">:</td>
        <td style="text-align:justify;">{!! $sk->menetapkan !!}</td>
    </tr>
    @foreach ((array) ($sk->diktum ?? []) as $dik)
        <tr>
            <td class="label">{{ $dik['label'] ?? '' }}</td>
            <td class="sep">:</td>
            <td style="text-align:justify;">{{ $dik['teks'] ?? '' }}</td>
        </tr>
    @endforeach
</table>

<div class="ttd-wrap">
    <div class="ttd-box">
        <table>
            <tr><td>Ditetapkan di</td><td>: {{ $sk->tempat_ditetapkan ?: 'Nunuanah' }}</td></tr>
            <tr><td>Pada tanggal</td><td>: {{ $tanggalSk }}</td></tr>
        </table>
        <div class="jabatan">{{ $jabatanTtd }}</div>
        @if ($stampPath)
            <img src="{{ $stampPath }}" class="ttd-stamp" alt="">
        @endif
        @if ($signPath)
            <img src="{{ $signPath }}" class="ttd-sign" alt="">
        @endif
        <div class="nama">{{ $sk->nama_penandatangan ?: $setting->headmaster_name }}</div>
        @if ($sk->pangkat_penandatangan)
            <div>{{ $sk->pangkat_penandatangan }}</div>
        @endif
        <div>NIP. {{ $sk->nip_penandatangan ?: $setting->headmaster_nip }}</div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════════ --}}
{{-- LAMPIRAN I: DAFTAR ANGGOTA PANITIA                                     --}}
{{-- ══════════════════════════════════════════════════════════════════════ --}}
<div class="page-break"></div>
{!! $renderKop() !!}

<table class="lamp-head">
    <tr><td colspan="3">LAMPIRAN I</td></tr>
    <tr><td colspan="3">SURAT KEPUTUSAN KEPALA {{ mb_strtoupper($schoolName) }}</td></tr>
    <tr><td style="width:90px;">NOMOR</td><td style="width:10px;">:</td><td>{{ $sk->nomor_sk ?: '-' }}</td></tr>
    <tr><td>TENTANG</td><td>:</td><td>{{ mb_strtoupper($sk->judul_sk) }}</td></tr>
    <tr><td>TANGGAL</td><td>:</td><td>{{ mb_strtoupper($tanggalSk) }}</td></tr>
</table>

<div class="center bold" style="margin: 10px 0 6px 0; text-transform: uppercase;">
    {{ $sk->judul_sk }}<br>{{ $schoolName }}<br>TAHUN PELAJARAN {{ $tahunPelajaran }}
</div>

<table class="data">
    <thead>
        <tr>
            <th style="width:28px;">NO</th>
            <th>NAMA PANITIA</th>
            <th style="width:140px;">NIP/NIPPPK/NUPTK</th>
            <th style="width:115px;">JABATAN KEDINASAN</th>
            <th style="width:55px;">KET</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($sk->anggota as $idx => $a)
            <tr>
                <td class="no">{{ $idx + 1 }}</td>
                <td>{{ $a->nama }}</td>
                <td class="center">{{ $a->nip_nuptk ?: '-' }}</td>
                <td class="center">{{ $a->jabatan_kedinasan ?: '-' }}</td>
                <td class="center">{{ $a->status_kepegawaian }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="center">Belum ada data anggota panitia.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="ttd-wrap">
    <div class="ttd-box">
        <table>
            <tr><td>Ditetapkan di</td><td>: {{ $sk->tempat_ditetapkan ?: 'Nunuanah' }}</td></tr>
            <tr><td>Pada tanggal</td><td>: {{ $tanggalSk }}</td></tr>
        </table>
        <div class="jabatan">{{ $jabatanTtd }}</div>
        @if ($stampPath)
            <img src="{{ $stampPath }}" class="ttd-stamp" alt="">
        @endif
        @if ($signPath)
            <img src="{{ $signPath }}" class="ttd-sign" alt="">
        @endif
        <div class="nama">{{ $sk->nama_penandatangan ?: $setting->headmaster_name }}</div>
        @if ($sk->pangkat_penandatangan)<div>{{ $sk->pangkat_penandatangan }}</div>@endif
        <div>NIP. {{ $sk->nip_penandatangan ?: $setting->headmaster_nip }}</div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════════ --}}
{{-- LAMPIRAN II: SUSUNAN PANITIA & URAIAN TUGAS                            --}}
{{-- ══════════════════════════════════════════════════════════════════════ --}}
<div class="page-break"></div>
{!! $renderKop() !!}

<table class="lamp-head">
    <tr><td colspan="3">LAMPIRAN II</td></tr>
    <tr><td colspan="3">SURAT KEPUTUSAN KEPALA {{ mb_strtoupper($schoolName) }}</td></tr>
    <tr><td style="width:90px;">NOMOR</td><td style="width:10px;">:</td><td>{{ $sk->nomor_sk ?: '-' }}</td></tr>
    <tr><td>TENTANG</td><td>:</td><td>SUSUNAN {{ mb_strtoupper($sk->judul_sk) }}</td></tr>
    <tr><td>TANGGAL</td><td>:</td><td>{{ mb_strtoupper($tanggalSk) }}</td></tr>
</table>

<div class="center bold" style="margin: 10px 0 6px 0; text-transform: uppercase;">
    SUSUNAN {{ $sk->judul_sk }}<br>{{ $schoolName }}<br>TAHUN PELAJARAN {{ $tahunPelajaran }}
</div>

<table class="data">
    <thead>
        <tr>
            <th style="width:28px;">NO</th>
            <th style="width:120px;">TUGAS KEPANITIAAN</th>
            <th style="width:160px;">NAMA</th>
            <th>URAIAN TUGAS</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($susunanInti as $idx => $s)
            @php
                $anggotaList = collect((array) ($s->anggota_ids ?? []))
                    ->map(fn ($aid) => $anggotaMap->get((int) $aid))
                    ->filter()
                    ->values();
            @endphp
            <tr>
                <td class="no">{{ $s->kode ?: ($idx + 1) }}</td>
                <td>{{ $s->tugas_kepanitiaan }}</td>
                <td>
                    @if ($anggotaList->count() === 1)
                        {{ $anggotaList[0]->nama }}<br>
                        <small>{{ $anggotaList[0]->status_kepegawaian === 'PPPK' ? 'NIPPPK' : ($anggotaList[0]->status_kepegawaian === 'PNS' ? 'NIP' : 'NUPTK') }} {{ $anggotaList[0]->nip_nuptk ?: '-' }}</small>
                    @elseif ($anggotaList->count() > 1)
                        <ol style="margin:0; padding-left:14px;">
                            @foreach ($anggotaList as $ag)
                                <li>
                                    {{ $ag->nama }}<br>
                                    <small>{{ $ag->nip_nuptk && $ag->nip_nuptk !== '-' ? $ag->nip_nuptk : '' }}</small>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        -
                    @endif
                </td>
                <td>
                    @php $uraianArr = (array) ($s->uraian_tugas ?? []); @endphp
                    @if (count($uraianArr) === 1 && str_contains((string) $uraianArr[0], '<'))
                        {!! $uraianArr[0] !!}
                    @else
                        <ul class="uraian">
                            @foreach ($uraianArr as $u)
                                <li>{!! $u !!}</li>
                            @endforeach
                        </ul>
                    @endif
                </td>
            </tr>
        @endforeach

        @if ($susunanKoordinator->isNotEmpty())
            <tr class="subhead">
                <td colspan="4">KOORDINATOR {{ mb_strtoupper($sk->judul_sk) }} ({{ $sk->singkatan_kegiatan }})</td>
            </tr>
            @foreach ($susunanKoordinator as $idx => $s)
                @php
                    $anggotaList = collect((array) ($s->anggota_ids ?? []))
                        ->map(fn ($aid) => $anggotaMap->get((int) $aid))
                        ->filter()
                        ->values();
                @endphp
                <tr>
                    <td class="no">{{ $s->kode ?: chr(65 + $idx) }}.</td>
                    <td>{{ $s->tugas_kepanitiaan }}</td>
                    <td>
                        @if ($anggotaList->count() === 1)
                            {{ $anggotaList[0]->nama }}<br>
                            <small>{{ $anggotaList[0]->nip_nuptk ?: '-' }}</small>
                        @elseif ($anggotaList->count() > 1)
                            <ol style="margin:0; padding-left:14px;">
                                @foreach ($anggotaList as $ag)
                                    <li>
                                        {{ $ag->nama }}
                                        @if ($ag->nip_nuptk && $ag->nip_nuptk !== '-')<br><small>{{ $ag->nip_nuptk }}</small>@endif
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        <ul class="uraian">
                            @foreach ((array) ($s->uraian_tugas ?? []) as $u)
                                <li>{{ $u }}</li>
                            @endforeach
                        </ul>
                    </td>
                </tr>
            @endforeach
        @endif
    </tbody>
</table>

<div class="ttd-wrap">
    <div class="ttd-box">
        <table>
            <tr><td>Ditetapkan di</td><td>: {{ $sk->tempat_ditetapkan ?: 'Nunuanah' }}</td></tr>
            <tr><td>Pada tanggal</td><td>: {{ $tanggalSk }}</td></tr>
        </table>
        <div class="jabatan">{{ $jabatanTtd }}</div>
        @if ($stampPath)
            <img src="{{ $stampPath }}" class="ttd-stamp" alt="">
        @endif
        @if ($signPath)
            <img src="{{ $signPath }}" class="ttd-sign" alt="">
        @endif
        <div class="nama">{{ $sk->nama_penandatangan ?: $setting->headmaster_name }}</div>
        @if ($sk->pangkat_penandatangan)<div>{{ $sk->pangkat_penandatangan }}</div>@endif
        <div>NIP. {{ $sk->nip_penandatangan ?: $setting->headmaster_nip }}</div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════════ --}}
{{-- LAMPIRAN III: PENGAWAS RUANG UJIAN                                     --}}
{{-- ══════════════════════════════════════════════════════════════════════ --}}
<div class="page-break"></div>
{!! $renderKop() !!}

<table class="lamp-head">
    <tr><td colspan="3">LAMPIRAN III</td></tr>
    <tr><td colspan="3">SURAT KEPUTUSAN KEPALA {{ mb_strtoupper($schoolName) }}</td></tr>
    <tr><td style="width:90px;">NOMOR</td><td style="width:10px;">:</td><td>{{ $sk->nomor_sk ?: '-' }}</td></tr>
    <tr><td>TENTANG</td><td>:</td><td>PENGAWAS {{ mb_strtoupper($sk->judul_sk) }}</td></tr>
    <tr><td>TANGGAL</td><td>:</td><td>{{ mb_strtoupper($tanggalSk) }}</td></tr>
</table>

<div class="center bold" style="margin: 10px 0 6px 0; text-transform: uppercase;">
    PENGAWAS {{ $sk->judul_sk }}<br>{{ $schoolName }}<br>TAHUN PELAJARAN {{ $tahunPelajaran }}
</div>

<table class="data">
    <thead>
        <tr>
            <th style="width:28px;">NO</th>
            <th>NAMA PENGAWAS</th>
            <th style="width:150px;">NIP/NIPPPK/NUPTK</th>
            <th style="width:140px;">KET</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($sk->pengawas as $idx => $p)
            <tr>
                <td class="no">{{ $idx + 1 }}</td>
                <td>{{ $p->nama }}</td>
                <td class="center">{{ $p->nip_nuptk ?: '-' }}</td>
                <td class="center">{{ $p->keterangan ?: 'Pengawas Ruang Ujian' }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="center">Belum ada data pengawas ujian.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="ttd-wrap">
    <div class="ttd-box">
        <table>
            <tr><td>Ditetapkan di</td><td>: {{ $sk->tempat_ditetapkan ?: 'Nunuanah' }}</td></tr>
            <tr><td>Pada tanggal</td><td>: {{ $tanggalSk }}</td></tr>
        </table>
        <div class="jabatan">{{ $jabatanTtd }}</div>
        @if ($stampPath)
            <img src="{{ $stampPath }}" class="ttd-stamp" alt="">
        @endif
        @if ($signPath)
            <img src="{{ $signPath }}" class="ttd-sign" alt="">
        @endif
        <div class="nama">{{ $sk->nama_penandatangan ?: $setting->headmaster_name }}</div>
        @if ($sk->pangkat_penandatangan)<div>{{ $sk->pangkat_penandatangan }}</div>@endif
        <div>NIP. {{ $sk->nip_penandatangan ?: $setting->headmaster_nip }}</div>
    </div>
</div>
</body>
</html>
