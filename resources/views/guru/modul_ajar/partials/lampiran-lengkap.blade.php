@php
    $lampDiagnostik = (array) ($modul->lampiran->firstWhere('jenis', 'diagnostik')?->isi ?? []);
    $lampRubrik = (array) ($modul->lampiran->firstWhere('jenis', 'rubrik')?->isi ?? []);
    $lampSoal = (array) ($modul->lampiran->firstWhere('jenis', 'soal_sumatif')?->isi ?? []);
    $lampMateri = (array) ($modul->lampiran->firstWhere('jenis', 'materi')?->isi ?? []);
    $lampLkpd = (array) ($modul->lampiran->firstWhere('jenis', 'lkpd')?->isi ?? []);
    $lampRemedial = (array) ($modul->lampiran->firstWhere('jenis', 'remedial')?->isi ?? []);
    $lampMedia = (array) ($modul->lampiran->firstWhere('jenis', 'media')?->isi ?? []);

    $thLamp = 'border: 1px solid #1d4ed8; background-color: #2563eb; color: #ffffff; padding: 6px 8px; text-align: left; font-weight: bold;';
    $tdLamp = 'border: 1px solid #93c5fd; padding: 6px 8px; vertical-align: top;';
    $boxHeader = 'border: 2px solid #1e3a8a; background-color: #f8fafc; padding: 10px 14px; text-align: center; margin: 16px 0 12px 0;';
    $subHLamp = 'font-weight: bold; font-size: 9.5pt; color: #1e40af; margin: 10px 0 5px 0;';
@endphp

{{-- LAMPIRAN 1 — ASESMEN --}}
@if(!empty($lampDiagnostik) || !empty($lampRubrik) || !empty($lampSoal))
<div style="page-break-before: always;">
    <div style="{{ $boxHeader }}">
        <div id="lampiran-1" style="color: #1e40af; font-size: 11.5pt; font-weight: bold; text-transform: uppercase;">LAMPIRAN 1: ASESMEN PEMBELAJARAN LENGKAP</div>
        <div style="font-size: 8.5pt; font-style: italic; color: #475569; margin-top: 2px;">Instrumen Diagnostik, Rubrik 4-Level, Kisi-kisi, dan Evaluasi</div>
    </div>

    @if(!empty($lampDiagnostik))
        <div style="{{ $subHLamp }}">a. Asesmen Awal (Lisan)</div>
        <table style="width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 10px;">
            <thead><tr><th style="{{ $thLamp }} width: 50%;">Pertanyaan</th><th style="{{ $thLamp }}">Kunci / Arah Jawaban</th></tr></thead>
            <tbody>
                @foreach($lampDiagnostik as $dg)
                    <tr><td style="{{ $tdLamp }}">{{ $dg['pertanyaan'] ?? '' }}</td><td style="{{ $tdLamp }}">{{ $dg['kunci'] ?? '' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(!empty($lampRubrik))
        <div style="{{ $subHLamp }}">b. Asesmen Proses &ndash; Rubrik Penilaian (Skala 1&ndash;4)</div>
        @foreach(['sikap' => 'Rubrik Sikap', 'pengetahuan' => 'Rubrik Pengetahuan', 'keterampilan' => 'Rubrik Keterampilan'] as $rKey => $rLabel)
            @if(!empty($lampRubrik[$rKey]))
                <div style="font-weight: bold; font-size: 9pt; margin: 6px 0 3px 0;">{{ $rLabel }}</div>
                <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-bottom: 8px;">
                    <thead>
                        <tr>
                            <th style="{{ $thLamp }} width: 18%;">Aspek</th>
                            <th style="{{ $thLamp }}">Skor 1</th>
                            <th style="{{ $thLamp }}">Skor 2</th>
                            <th style="{{ $thLamp }}">Skor 3</th>
                            <th style="{{ $thLamp }}">Skor 4</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lampRubrik[$rKey] as $rb)
                            <tr>
                                <td style="{{ $tdLamp }} font-weight: bold;">{{ $rb['aspek'] ?? '' }}</td>
                                <td style="{{ $tdLamp }}">{{ $rb['skor1'] ?? '' }}</td>
                                <td style="{{ $tdLamp }}">{{ $rb['skor2'] ?? '' }}</td>
                                <td style="{{ $tdLamp }}">{{ $rb['skor3'] ?? '' }}</td>
                                <td style="{{ $tdLamp }}">{{ $rb['skor4'] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endforeach
    @endif

    @if(!empty($lampSoal['kisi_kisi']))
        <div style="{{ $subHLamp }}">c. Asesmen Akhir (Sumatif) &ndash; Kisi-Kisi Soal</div>
        <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-bottom: 10px;">
            <thead>
                <tr>
                    <th style="{{ $thLamp }} width: 6%;">No</th>
                    <th style="{{ $thLamp }} width: 14%;">Kode TP</th>
                    <th style="{{ $thLamp }}">Materi</th>
                    <th style="{{ $thLamp }} width: 14%;">Bentuk</th>
                    <th style="{{ $thLamp }} width: 10%;">Level</th>
                </tr>
            </thead>
            <tbody>
                @foreach($lampSoal['kisi_kisi'] as $kk)
                    <tr>
                        <td style="{{ $tdLamp }} text-align: center;">{{ $kk['nomor'] ?? '' }}</td>
                        <td style="{{ $tdLamp }}">{{ $kk['kode_tp'] ?? '' }}</td>
                        <td style="{{ $tdLamp }}">{{ $kk['materi'] ?? '' }}</td>
                        <td style="{{ $tdLamp }}">{{ $kk['bentuk'] ?? '' }}</td>
                        <td style="{{ $tdLamp }} text-align: center;">{{ $kk['level_bloom'] ?? '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endif

{{-- LAMPIRAN 2 — MATERI AJAR --}}
@if(!empty($lampMateri['bagian']))
<div style="page-break-before: always;">
    <div style="{{ $boxHeader }}">
        <div id="lampiran-2" style="color: #1e40af; font-size: 11.5pt; font-weight: bold; text-transform: uppercase;">LAMPIRAN 2: BAHAN AJAR SISWA (RINGKASAN MATERI LENGKAP)</div>
        <div style="font-size: 8.5pt; font-style: italic; color: #475569; margin-top: 2px;">BAHAN AJAR SISWA: {{ $modul->judul }}</div>
    </div>
    @foreach((array) $lampMateri['bagian'] as $mb)
        <div style="{{ $subHLamp }}">{{ $mb['judul'] ?? '' }}</div>
        @foreach((array) ($mb['paragraf'] ?? []) as $pText)
            <p style="margin: 0 0 6px 0; font-size: 9.5pt;">{{ $pText }}</p>
        @endforeach
        @foreach((array) ($mb['tabel'] ?? []) as $tbl)
            @if(!empty($tbl['kolom']))
                <table style="width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 8px;">
                    <thead>
                        <tr>@foreach((array) $tbl['kolom'] as $col)<th style="{{ $thLamp }}">{{ $col }}</th>@endforeach</tr>
                    </thead>
                    <tbody>
                        @foreach((array) ($tbl['baris'] ?? []) as $row)
                            <tr>@foreach((array) $row as $cell)<td style="{{ $tdLamp }}">{{ $cell }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endforeach
    @endforeach
</div>
@endif

{{-- LAMPIRAN 3 — LKPD --}}
@if(!empty($lampLkpd))
<div style="page-break-before: always;">
    <div style="{{ $boxHeader }}">
        <div id="lampiran-3" style="color: #1e40af; font-size: 11.5pt; font-weight: bold; text-transform: uppercase;">LAMPIRAN 3: LEMBAR KERJA PESERTA DIDIK (LKPD)</div>
        <div style="font-size: 8.5pt; font-style: italic; color: #475569; margin-top: 2px;">Aktivitas Pembelajaran Kolaboratif Berbasis {{ $modul->modelPembelajaran?->nama ?? 'Model Pembelajaran' }}</div>
    </div>
    @foreach($lampLkpd as $lk)
        <div style="{{ $subHLamp }}">LKPD Pertemuan {{ $lk['pertemuan'] ?? $loop->iteration }}: {{ $lk['judul'] ?? '' }}</div>
        <table style="width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 8px;">
            <tbody>
                <tr><td style="{{ $tdLamp }} width: 25%; font-weight: bold; background-color: #eff6ff;">Nama Kelompok</td><td style="{{ $tdLamp }}">......................................................................</td></tr>
                <tr><td style="{{ $tdLamp }} font-weight: bold; background-color: #eff6ff;">Kelas / Fase</td><td style="{{ $tdLamp }}">{{ $modul->classroom?->name ?: ($modul->tingkat ?: '-') }} / Fase {{ $modul->fase ?: '-' }}</td></tr>
                <tr><td style="{{ $tdLamp }} font-weight: bold; background-color: #eff6ff;">Tujuan</td><td style="{{ $tdLamp }}">{{ $lk['tujuan'] ?? '-' }}</td></tr>
            </tbody>
        </table>
        @if(!empty($lk['petunjuk']))
            <div style="font-size: 9pt; margin-bottom: 6px;">
                <strong>Petunjuk Pengerjaan:</strong>
                <ol style="margin: 2px 0; padding-left: 16px;">
                    @foreach((array) $lk['petunjuk'] as $pt)<li>{{ $pt }}</li>@endforeach
                </ol>
            </div>
        @endif
        @if(!empty($lk['tugas_tahap']))
            <table style="width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 12px;">
                <thead><tr><th style="{{ $thLamp }} width: 22%;">Tahap</th><th style="{{ $thLamp }}">Instruksi Kerja</th><th style="{{ $thLamp }} width: 25%;">Produk / Output</th></tr></thead>
                <tbody>
                    @foreach((array) $lk['tugas_tahap'] as $tt)
                        <tr>
                            <td style="{{ $tdLamp }} font-weight: bold;">{{ $tt['tahap'] ?? '' }}</td>
                            <td style="{{ $tdLamp }}">{{ $tt['instruksi'] ?? '' }}</td>
                            <td style="{{ $tdLamp }}">{{ $tt['produk'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach
</div>
@endif

{{-- LAMPIRAN 4 — REMEDIAL DAN PENGAYAAN --}}
@if(!empty($lampRemedial))
<div style="page-break-before: always;">
    <div style="{{ $boxHeader }}">
        <div style="color: #1e40af; font-size: 11.5pt; font-weight: bold; text-transform: uppercase;">LAMPIRAN 4: PROGRAM REMEDIAL DAN PENGAYAAN</div>
        <div style="font-size: 8.5pt; font-style: italic; color: #475569; margin-top: 2px;">Strategi Pembinaan Ketuntasan Belajar &amp; Akselerasi Penalaran HOTS</div>
    </div>
    <table style="width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 10px;">
        <tbody>
            <tr><td style="{{ $tdLamp }} width: 30%; font-weight: bold; background-color: #eff6ff;">KKTP Mata Pelajaran</td><td style="{{ $tdLamp }}">{{ $modul->kktp ?: 75 }}</td></tr>
            <tr><td style="{{ $tdLamp }} font-weight: bold; background-color: #eff6ff;">Butir Soal Remedial (Bank Soal)</td><td style="{{ $tdLamp }}">{{ count((array) ($lampRemedial['remedial_ids'] ?? [])) }} butir (Level C1&ndash;C2)</td></tr>
            <tr><td style="{{ $tdLamp }} font-weight: bold; background-color: #eff6ff;">Butir Soal Pengayaan (Bank Soal)</td><td style="{{ $tdLamp }}">{{ count((array) ($lampRemedial['pengayaan_ids'] ?? [])) }} butir (Level C4&ndash;C6 HOTS)</td></tr>
        </tbody>
    </table>
</div>
@endif

{{-- LAMPIRAN 5 — MEDIA PEMBELAJARAN --}}
@if(!empty($lampMedia))
<div style="page-break-before: always;">
    <div style="{{ $boxHeader }}">
        <div id="lampiran-5" style="color: #1e40af; font-size: 11.5pt; font-weight: bold; text-transform: uppercase;">LAMPIRAN 5: MEDIA PEMBELAJARAN DIGITAL DAN NON-DIGITAL</div>
        <div style="font-size: 8.5pt; font-style: italic; color: #475569; margin-top: 2px;">Matriks Integrasi Media Teknologi dan Alat Peraga Pembelajaran</div>
    </div>
    <table style="width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 10px;">
        <thead><tr><th style="{{ $thLamp }} width: 14%;">Jenis</th><th style="{{ $thLamp }} width: 24%;">Nama Media</th><th style="{{ $thLamp }}">Fungsi Penggunaan</th><th style="{{ $thLamp }} width: 22%;">Tahap Kegiatan</th></tr></thead>
        <tbody>
            @foreach($lampMedia as $md)
                <tr>
                    <td style="{{ $tdLamp }}">{{ ucfirst($md['jenis'] ?? '') }}</td>
                    <td style="{{ $tdLamp }} font-weight: bold;">{{ $md['nama'] ?? '' }}</td>
                    <td style="{{ $tdLamp }}">{{ $md['fungsi'] ?? '' }}</td>
                    <td style="{{ $tdLamp }}">{{ $md['tahap_kegiatan'] ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
