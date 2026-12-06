<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $modul->judul }}</title>
    <style>
        @page { size: A4 portrait; margin: 18mm 20mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9.5pt; line-height: 1.45; color: #1e293b; margin: 0; }
        .draft-mark { text-align: right; font-size: 8pt; font-weight: bold; color: #e11d48; margin-bottom: 6px; }
        .header { text-align: center; padding-bottom: 6px; margin-bottom: 14px; }
        .header-title { font-size: 14pt; font-weight: bold; color: #1e3a8a; letter-spacing: 0.03em; }
        .header-sub { font-size: 11pt; font-weight: bold; color: #1e40af; margin-top: 2px; }
        .header-topic { font-size: 10.5pt; font-weight: bold; color: #0f172a; margin-top: 4px; }
        .header-ubd { font-size: 9.5pt; font-style: italic; color: #475569; margin-top: 2px; }
        h4 { color: #1e40af; font-size: 11pt; font-weight: bold; text-transform: uppercase; margin: 16px 0 8px 0; padding-bottom: 4px; border-bottom: 2px solid #1e40af; }
        .sub-h { font-weight: bold; font-size: 9.5pt; color: #1e3a8a; margin: 8px 0 4px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 9.5pt; }
        th { border: 1px solid #1d4ed8; background-color: #2563eb; color: #ffffff; padding: 6px 10px; text-align: left; font-weight: bold; }
        td { border: 1px solid #93c5fd; padding: 6px 10px; vertical-align: top; }
        .lbl { background-color: #eff6ff; color: #1e3a8a; font-weight: bold; }
        .sub-cell { background-color: #f8fafc; }
        ul, ol { margin: 2px 0; padding-left: 16px; }
        .footer { margin-top: 16px; border-top: 1px solid #e2e8f0; padding-top: 6px; text-align: right; font-size: 8.5pt; color: #94a3b8; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
@php
    $bagian = (array) ($modul->bagian ?? []);
    $ident = (array) ($bagian['identifikasi'] ?? []);
    $desain = (array) ($bagian['desain'] ?? []);
    $refleksi = (array) ($bagian['refleksi'] ?? []);
    $glosarium = (array) ($bagian['glosarium'] ?? []);

    $lampDiagnostik = $modul->lampiran->firstWhere('jenis', 'diagnostik')?->isi ?? [];
    $lampMedia = $modul->lampiran->firstWhere('jenis', 'media')?->isi ?? [];

    $kar = (array) ($ident['karakteristik'] ?? []);
    $dimensi = (array) ($ident['dimensi'] ?? []);
    $appSetting = \App\Models\AppSetting::instance();
    $namaSekolah = $sekolah?->name ?: ($appSetting->namaSekolah() ?: '-');
    $kepalaSekolah = $sekolah?->headmaster_name ?: ($appSetting->headmaster_name ?: '.........................');
    $nipKepala = $sekolah?->headmaster_nip ?: ($appSetting->headmaster_nip ?: '.........................');
    $kotaTtd = $sekolah?->kota_tanda_tangan ?: ($appSetting->village ?: 'Nunuanah');
@endphp

@if(!in_array($modul->status, ['final', 'dicetak', 'disahkan'], true))
    <div class="draft-mark">DRAFT - BELUM DISAHKAN</div>
@endif

<div class="header">
    <div class="header-title">MODUL AJAR</div>
    <div class="header-sub">{{ strtoupper($modul->subject?->name ?? '-') }} &ndash; FASE {{ $modul->fase ?: 'E' }}</div>
    <div class="header-topic">Topik : {{ $modul->judul }}</div>
    <div class="header-ubd">Disusun dengan Pendekatan Understanding by Design (UbD)</div>
</div>

<h4>A. IDENTITAS MODUL AJAR</h4>
<table>
    <tbody>
        <tr>
            <td class="lbl" style="width:20%;">Satuan Pendidikan</td><td style="width:30%;">{{ $namaSekolah }}</td>
            <td class="lbl" style="width:20%;">Tahun Pelajaran</td><td style="width:30%;">{{ $modul->academic_year_id ?: '2026/2027' }}</td>
        </tr>
        <tr>
            <td class="lbl">Mata Pelajaran</td><td>{{ $modul->subject?->name ?? '-' }}</td>
            <td class="lbl">Fase / Kelas</td><td>Fase {{ $modul->fase ?: '-' }} / {{ $modul->classroom?->name ?: ($modul->tingkat ?: '-') }}</td>
        </tr>
        <tr>
            <td class="lbl">Materi / Topik</td><td><strong>{{ $modul->kode_topik ? $modul->kode_topik.' ' : '' }}{{ $modul->judul }}</strong></td>
            <td class="lbl">Alokasi Waktu</td><td>{{ $identitasAlokasi }}</td>
        </tr>
        <tr>
            <td class="lbl">Guru Pengampu</td><td>{{ $modul->teacher?->name ?? '-' }}</td>
            <td class="lbl">Model Pembelajaran</td><td>{{ $modul->modelPembelajaran?->nama ?? '-' }}</td>
        </tr>
    </tbody>
</table>

<h4>B. IDENTIFIKASI</h4>
<div class="sub-h">1. Karakteristik Murid dan Materi Pelajaran</div>
<table>
    <thead><tr><th style="width:25%;">Aspek</th><th>Deskripsi</th></tr></thead>
    <tbody>
        <tr><td class="sub-cell"><strong>Pengetahuan Awal</strong></td><td>{{ $kar['pengetahuan_awal'] ?? '-' }}</td></tr>
        <tr><td class="sub-cell"><strong>Karakteristik</strong></td><td>{{ $kar['karakteristik_murid'] ?? '-' }}</td></tr>
        <tr><td class="sub-cell"><strong>Tingkat Kesulitan</strong></td><td>{{ $kar['tingkat_kesulitan'] ?? '-' }}</td></tr>
        <tr><td class="sub-cell"><strong>Struktur Materi</strong></td><td>{{ $kar['struktur_materi'] ?? '-' }}</td></tr>
    </tbody>
</table>

<div class="sub-h">2. Dimensi Profil Lulusan yang Relevan</div>
<table>
    <thead><tr><th style="width:22%;">Dimensi</th><th style="width:32%;">Indikator Pemilihan</th><th>Alasan Pemilihan</th></tr></thead>
    <tbody>
        @forelse($dimensi as $d)
            <tr><td><strong>{{ $d['dimensi'] ?? '' }}</strong></td><td>{{ $d['indikator_pemilihan'] ?? '' }}</td><td>{{ $d['alasan'] ?? '' }}</td></tr>
        @empty
            <tr><td colspan="3">Belum ada dimensi profil.</td></tr>
        @endforelse
    </tbody>
</table>

<h4>C. DESAIN PEMBELAJARAN</h4>
<table>
    <tbody>
        <tr>
            <td class="lbl" style="width:25%;">Capaian Pembelajaran</td>
            <td>
                @php $cpList = $modul->modulTp->map(fn($m) => $m->tujuanPembelajaran?->cp)->filter()->unique('id'); @endphp
                @forelse($cpList as $cp)
                    <div><strong>{{ $cp->kode_cp ?: 'CP' }}:</strong> {{ strip_tags((string) $cp->deskripsi) }}</div>
                @empty
                    Sesuai Capaian Pembelajaran Fase {{ $modul->fase ?: '-' }} Mata Pelajaran {{ $modul->subject?->name ?? '-' }}.
                @endforelse
            </td>
        </tr>
        <tr>
            <td class="lbl">Lintas Disiplin Ilmu</td>
            <td>
                @forelse((array)($desain['lintas_disiplin'] ?? []) as $ld)
                    <div><strong>{{ $ld['mapel'] ?? '' }}</strong> &ndash; {{ $ld['keterkaitan'] ?? '' }}</div>
                @empty - @endforelse
            </td>
        </tr>
        <tr>
            <td class="lbl">Tujuan Pembelajaran</td>
            <td><ol>@foreach($modul->modulTp as $item)<li>{{ $item->tujuanPembelajaran?->deskripsi }}</li>@endforeach</ol></td>
        </tr>
        <tr>
            <td class="lbl">Topik Pembelajaran</td>
            <td>
                @forelse($modul->pertemuan as $p)
                    <div><strong>Pertemuan {{ $p->nomor }} ({{ $p->jp }} JP):</strong> {{ $p->judul }}</div>
                @empty - @endforelse
            </td>
        </tr>
        <tr>
            <td class="lbl">Praktik Pedagogis</td>
            <td>
                Model <strong>{{ $modul->modelPembelajaran?->nama }}</strong> dengan sintaks:
                {{ collect((array)($modul->modelPembelajaran?->sintaks ?? []))->map(fn($s) => "({$s['urutan']}) {$s['nama']}")->implode(', ') }}.
                @if(!empty($desain['alasan_pemilihan_model']))<br><strong>Alasan pemilihan:</strong> {{ $desain['alasan_pemilihan_model'] }}@endif
            </td>
        </tr>
        <tr>
            <td class="lbl">Kemitraan Pembelajaran</td>
            <td>
                @forelse((array)($desain['kemitraan'] ?? []) as $km)
                    <div><strong>{{ $km['mitra'] ?? '' }}</strong> &ndash; {{ $km['peran'] ?? '' }}</div>
                @empty - @endforelse
            </td>
        </tr>
        <tr>
            <td class="lbl">Lingkungan Pembelajaran</td>
            <td>
                @if(!empty($desain['lingkungan']))
                    <strong>Fisik:</strong> {{ $desain['lingkungan']['fisik'] ?? '-' }}<br>
                    <strong>Virtual:</strong> {{ $desain['lingkungan']['virtual'] ?? '-' }}<br>
                    <strong>Budaya:</strong> {{ $desain['lingkungan']['budaya'] ?? '-' }}
                @else
                    {{ $sekolah?->lingkungan_belajar ?? '-' }}
                @endif
            </td>
        </tr>
        <tr>
            <td class="lbl">Pemanfaatan Digital</td>
            <td>@forelse((array)($desain['pemanfaatan_digital'] ?? []) as $pd)<div>&bull; {{ $pd }}</div>@empty - @endforelse</td>
        </tr>
        <tr>
            <td class="lbl">Integrasi Potensi Lokal</td>
            <td>
                @if(!empty($desain['integrasi_potensi_lokal']))
                    {{ implode('; ', (array)($desain['integrasi_potensi_lokal']['fenomena_contoh'] ?? [])) }}
                @else
                    {{ $sekolah?->potensi_lokal ?? '-' }}
                @endif
            </td>
        </tr>
    </tbody>
</table>

<h4>D. PENGALAMAN BELAJAR</h4>
<p style="font-style:italic;color:#475569;margin:0 0 8px 0;">
    Pengalaman belajar dirancang berdasarkan prinsip <strong>Mindful</strong>, <strong>Meaningful</strong>, dan <strong>Joyful</strong> dengan model {{ $modul->modelPembelajaran?->nama }}.
</p>
@foreach($modul->pertemuan as $p)
    <div style="background-color:#1e3a8a;color:#ffffff;padding:6px 10px;font-weight:bold;font-size:9.5pt;margin-top:10px;">
        PERTEMUAN {{ $p->nomor }}: {{ strtoupper($p->judul) }}
        <span style="float:right;font-style:italic;font-weight:normal;">(Alokasi: {{ $p->jp * ($modul->menit_per_jp ?: 45) }} Menit)</span>
    </div>
    <table>
        <thead><tr><th style="width:20%;">Tahap</th><th>Kegiatan</th><th style="width:12%;text-align:center;">Waktu</th></tr></thead>
        <tbody>
            @foreach($p->kegiatan as $k)
                @php
                    $isi = (array) $k->isi;
                    $bgStage = match($k->jenis) { 'inti' => '#ecfdf5', 'selingan' => '#fffbeb', default => '#eff6ff' };
                    $colorStage = match($k->jenis) { 'inti' => '#047857', 'selingan' => '#b45309', default => '#1e40af' };
                @endphp
                <tr>
                    <td style="background-color:{{ $bgStage }};"><strong style="color:{{ $colorStage }};">{{ $k->jenis === 'inti' ? 'Kegiatan Inti' : ucfirst($k->jenis) }}</strong><br><span style="color:{{ $colorStage }};">{{ $k->tahap }}</span></td>
                    <td>
                        @if($k->jenis === 'inti')
                            <strong style="color:#047857;">{{ $k->tahap }}</strong><br>
                            <strong>Aktivitas Guru:</strong><ul>@foreach((array)($isi['aktivitas_guru'] ?? []) as $ag)<li>{{ $ag }}</li>@endforeach</ul>
                            <strong>Aktivitas Murid:</strong><ul>@foreach((array)($isi['aktivitas_murid'] ?? []) as $am)<li>{{ $am }}</li>@endforeach</ul>
                            @if(!empty($isi['pertanyaan_pemandu']))<div><strong>Pertanyaan Pemandu:</strong> &ldquo;{{ $isi['pertanyaan_pemandu'] }}&rdquo;</div>@endif
                            @if(!empty($isi['produk']))<div><strong>Produk/Output:</strong> {{ $isi['produk'] }}</div>@endif
                            @if(!empty($isi['strategi_diferensiasi']))<div><strong>Strategi Diferensiasi:</strong> {{ $isi['strategi_diferensiasi'] }}</div>@endif
                        @elseif($k->jenis === 'selingan')
                            <strong>{{ $isi['nama'] ?? 'Ice Breaking' }}</strong><br>{{ $isi['deskripsi'] ?? '' }}
                        @else
                            <ul>@foreach((array)($isi['butir'] ?? []) as $b)<li>{{ $b }}</li>@endforeach</ul>
                            @if(!empty($isi['pertanyaan_pemantik']))<div><strong>Pertanyaan pemantik:</strong> &ldquo;{{ $isi['pertanyaan_pemantik'] }}&rdquo;</div>@endif
                        @endif
                    </td>
                    <td style="text-align:center;font-weight:bold;">{{ $k->menit }} menit</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endforeach

<h4>E. ASESMEN PEMBELAJARAN</h4>
<table>
    <thead><tr><th style="width:25%;">Jenis Asesmen</th><th style="width:25%;">Teknik</th><th>Instrumen</th></tr></thead>
    <tbody>
        <tr><td><strong>Asesmen Awal (Diagnostik)</strong></td><td>Tanya jawab lisan</td><td>Soal pemantik lisan (lihat Lampiran 1.a).</td></tr>
        <tr><td><strong>Asesmen Proses (Formatif)</strong></td><td>Observasi &amp; diskusi kelompok</td><td>Rubrik sikap, pengetahuan, keterampilan skala 1-4 (lihat Lampiran 1.b).</td></tr>
        <tr><td><strong>Asesmen Produk/Proyek</strong></td><td>Penilaian laporan &amp; presentasi</td><td>Rubrik penilaian produk proyek (lihat Lampiran 1.b).</td></tr>
        <tr><td><strong>Asesmen Akhir (Sumatif)</strong></td><td>Tes tertulis / CBT</td><td>Butir soal terintegrasi Bank Soal &amp; kisi-kisi (lihat Lampiran 1.c).</td></tr>
    </tbody>
</table>

<h4>F. REFLEKSI GURU DAN PESERTA DIDIK</h4>
<table>
    <thead><tr><th style="width:50%;">Refleksi Guru</th><th style="width:50%;">Refleksi Peserta Didik (Murid)</th></tr></thead>
    <tbody>
        <tr>
            <td><ol>@forelse((array)($refleksi['guru'] ?? []) as $rg)<li>{{ $rg }}</li>@empty<li>-</li>@endforelse</ol></td>
            <td><ol>@forelse((array)($refleksi['murid'] ?? []) as $rm)<li>{{ $rm }}</li>@empty<li>-</li>@endforelse</ol></td>
        </tr>
    </tbody>
</table>

@if(!empty($glosarium))
<h4>G. GLOSARIUM</h4>
<table>
    <thead><tr><th style="width:25%;">Istilah</th><th>Penjelasan</th></tr></thead>
    <tbody>
        @foreach($glosarium as $g)
            <tr><td><strong>{{ $g['istilah'] ?? '' }}</strong></td><td>{{ $g['definisi'] ?? '' }}</td></tr>
        @endforeach
    </tbody>
</table>
@endif

<h4>H. DAFTAR PUSTAKA</h4>
<ul>
    @forelse($referensi as $r)<li>{{ $r->sitasi }}</li>@empty<li>Belum ada referensi terverifikasi.</li>@endforelse
</ul>

<table>
    <tbody>
        <tr>
            <td style="width:50%;padding:12px;">
                Mengetahui,<br>Kepala {{ $namaSekolah }}<br><br><br><br>
                <strong><u>{{ $kepalaSekolah }}</u></strong><br>
                NIP. {{ $nipKepala }}
            </td>
            <td style="width:50%;padding:12px;">
                {{ $kotaTtd }}, {{ now()->translatedFormat('d F Y') }}<br>
                Guru Mata Pelajaran {{ $modul->subject?->name ?? '' }}<br><br><br><br>
                <strong><u>{{ $modul->teacher?->name ?? '.........................' }}</u></strong><br>
                NIP. {{ $modul->teacher?->nip ?? '.........................' }}
            </td>
        </tr>
    </tbody>
</table>

@include('guru.modul_ajar.partials.lampiran-lengkap')

<div class="footer">{{ $modul->kode_dokumen ?: "DRAFT-MA-{$modul->id}" }} | Versi {{ $modul->versi }}</div>
</body>
</html>
