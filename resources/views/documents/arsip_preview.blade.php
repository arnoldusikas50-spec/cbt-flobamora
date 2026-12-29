@extends('layouts.cbt_admin')

@php
    $isPakta = $report->document_type === \App\Models\ExamOfficialReport::TYPE_PAKTA_INTEGRITAS;
    $docHeading = $isPakta ? 'Pakta Integritas' : 'Berita Acara Pelaksanaan Ujian';
    $statusMap = [
        \App\Models\ExamOfficialReport::STATUS_CHECKING => ['label' => 'PENELAAHAN', 'class' => 'bg-amber-50 text-amber-800', 'icon' => 'ri-time-line', 'tag' => 'MENUNGGU VERIFIKASI', 'tagColor' => '#b45309'],
        \App\Models\ExamOfficialReport::STATUS_APPROVED => ['label' => 'DISETUJUI', 'class' => 'bg-emerald-50 text-emerald-700', 'icon' => 'ri-checkbox-circle-line', 'tag' => null, 'tagColor' => '#047857'],
        \App\Models\ExamOfficialReport::STATUS_CORRECTION => ['label' => 'PERLU PERBAIKAN', 'class' => 'bg-rose-50 text-rose-700', 'icon' => 'ri-error-warning-line', 'tag' => 'PERLU PERBAIKAN', 'tagColor' => '#e11d48'],
    ];
    $statusMeta = $statusMap[$report->status] ?? $statusMap[\App\Models\ExamOfficialReport::STATUS_CHECKING];
    $c = $report->content ?? [];
    $tglBadge = format_tanggal_id($c['date'] ?? $c['tanggal_pelaksanaan'] ?? $report->exam_date?->toDateString());

    $thStyle = 'border: 1px solid #1d4ed8; background-color: #2563eb; color: #ffffff; padding: 6px 10px; text-align: left; font-weight: 700;';
    $tdStyle = 'border: 1px solid #93c5fd; padding: 6px 10px; vertical-align: top;';
    $tdLabelStyle = 'border: 1px solid #93c5fd; background-color: #eff6ff; color: #1e3a8a; padding: 6px 10px; font-weight: 700; vertical-align: top;';
    $h4Style = 'color: #1e40af; font-size: 10.5pt; font-weight: 700; text-transform: uppercase; margin: 16px 0 8px 0; padding-bottom: 4px; border-bottom: 2px solid #1e40af;';
@endphp

@section('title')
{{ $docHeading }}
@endsection
@section('page-title')
{{ $report->title ?: $docHeading }}
@endsection
@section('page-icon', 'ri-file-list-3-line')

@section('styles')
<style>
.kop-image-wrap { width: 100%; margin-bottom: 10px; }
.kop-image-wrap img { display: block; width: 100%; height: auto; max-height: 150px; object-fit: contain; }
.kop-table { width: 100%; border-collapse: collapse; border-bottom: 3px double #1e3a8a; padding-bottom: 8px; margin-bottom: 14px; }
.kop-table td { padding: 0 4px 8px; vertical-align: middle; border: none !important; }
.kop-logo { width: 64px; height: 64px; object-fit: contain; }
.kop-school { font-size: 13pt; font-weight: 800; text-transform: uppercase; color: #1e3a8a; margin: 0; line-height: 1.2; }
.kop-addr { font-size: 8.5pt; color: #475569; margin: 2px 0 0; }
.sig-img { max-height: 44px; max-width: 130px; object-fit: contain; display: block; margin: 0 auto -22px; }
.sig-line { border-bottom: 1px solid #1e3a8a; width: 145px; margin: 26px auto 0; height: 1px; }

@media print {
    body * { visibility: hidden !important; }
    #a4-preview-canvas, #a4-preview-canvas * { visibility: visible !important; }
    #a4-preview-canvas {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 210mm !important;
        margin: 0 !important;
        padding: 15mm 20mm !important;
        box-shadow: none !important;
        border: none !important;
        transform: none !important;
    }
    @page { size: A4 portrait; margin: 0; }
}
</style>
@endsection

@section('content')
<div class="space-y-4" x-data="{ zoom: 1 }">
    {{-- Toolbar Sticky Pratinjau Kertas A4 (konsisten dengan /cbt/modul-ajar/{id}) --}}
    <div class="sticky top-2 z-20 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
        <div class="flex items-start gap-3 min-w-0">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 border border-blue-100">
                <i class="ri-file-list-3-line text-lg"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                    <a href="{{ route('cbt.admin.dashboard') }}" class="text-blue-600 hover:underline">DASHBOARD</a>
                    <span class="mx-1">/</span>
                    <a href="{{ route('cbt.laporan.index') }}" class="text-blue-600 hover:underline">ARSIP LAPORAN</a>
                    <span class="mx-1">/</span>
                    <span>PRATINJAU KERTAS A4</span>
                </div>
                <h2 class="truncate text-sm font-bold text-slate-800 max-w-md">{{ $report->title ?: $docHeading }}</h2>
                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-medium {{ $statusMeta['class'] }}">
                        <i class="{{ $statusMeta['icon'] }} text-[10px]"></i> {{ $statusMeta['label'] }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-0.5 font-medium text-blue-700">
                        <i class="ri-shield-check-line text-[10px]"></i> {{ strtoupper($report->document_type) }}
                    </span>
                    @if($tglBadge && $tglBadge !== '-')
                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">
                        <i class="ri-calendar-line text-[10px]"></i> {{ $tglBadge }}
                    </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-1 py-0.5">
                <button type="button" @click="zoom = Math.max(0.5, +(zoom - 0.1).toFixed(1))" class="px-2 py-1 text-slate-600 hover:text-slate-900 cursor-pointer">&minus;</button>
                <span class="px-2 font-semibold text-slate-700" x-text="Math.round(zoom * 100) + '%'"></span>
                <button type="button" @click="zoom = Math.min(1.5, +(zoom + 0.1).toFixed(1))" class="px-2 py-1 text-slate-600 hover:text-slate-900 cursor-pointer">+</button>
                <button type="button" @click="zoom = 1" class="border-l border-slate-200 px-2 py-1 font-medium text-slate-600 hover:text-slate-900 cursor-pointer">Fit</button>
            </div>

            <button type="button" @click="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                <i class="ri-printer-line"></i> Cetak
            </button>
            <a href="{{ route('cbt.laporan.cetak', ['id' => $report->id, 'format' => 'pdf']) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 font-medium text-rose-700 hover:bg-rose-100">
                <i class="ri-file-pdf-line"></i> PDF
            </a>
            <a href="{{ route('cbt.laporan.index') }}"
               class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50" title="Kembali">
                <i class="ri-arrow-left-line"></i>
            </a>
        </div>
    </div>

    {{-- Kanvas Pratinjau Kertas A4 --}}
    <div class="rounded-xl border border-slate-200 bg-slate-100 p-6 overflow-auto"
         style="min-height: 75vh; background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 16px 16px;">

        @if($report->status === \App\Models\ExamOfficialReport::STATUS_CORRECTION && $report->correction_reason)
            <div class="mx-auto mb-4 flex items-center justify-between gap-3 rounded-lg border border-rose-300 bg-rose-50 px-4 py-2.5 text-xs text-rose-900 print:hidden" style="max-width: 210mm;">
                <span><i class="ri-error-warning-line mr-1"></i> <strong>Catatan Perbaikan:</strong> {{ $report->correction_reason }}</span>
            </div>
        @endif

        <div class="flex justify-center">
            <div id="a4-preview-canvas"
                 class="relative bg-white text-slate-800 shadow-xl border border-slate-200"
                 style="width: 210mm; min-height: 297mm; padding: 18mm 20mm; box-sizing: border-box; font-family: 'Segoe UI', Calibri, Arial, sans-serif; font-size: 10pt; line-height: 1.45;"
                 :style="'width: 210mm; min-height: 297mm; padding: 18mm 20mm; box-sizing: border-box; font-family: \'Segoe UI\', Calibri, Arial, sans-serif; font-size: 10pt; line-height: 1.45; transform: scale(' + zoom + '); transform-origin: top center;'">

                @if(!empty($statusMeta['tag']))
                    <div style="text-align: right; font-size: 8pt; font-weight: 700; letter-spacing: 0.05em; color: {{ $statusMeta['tagColor'] }}; margin-bottom: 6px;">
                        {{ $statusMeta['tag'] }}
                    </div>
                @endif

                @if($isPakta)
                    @php
                        $namaUjian = $app->app_name ?: 'Sumatif Akhir Semester';
                        $tahunPelajaran = $c['periode'] ?? ('Tahun Pelajaran '.date('Y').'/'.(date('Y') + 1));
                        $tahunAngka = date('Y');
                        $tglPelaksanaanRaw = $c['tanggal_pelaksanaan'] ?? null;
                        $tglPelaksanaan = is_string($tglPelaksanaanRaw) && preg_match('/^\d{4}-\d{2}-\d{2}/', $tglPelaksanaanRaw)
                            ? format_tanggal_id($tglPelaksanaanRaw)
                            : ($tglPelaksanaanRaw ?: '-');
                        if (is_string($tglPelaksanaanRaw) && preg_match('/^(\d{4})/', $tglPelaksanaanRaw, $m)) {
                            $tahunAngka = $m[1];
                        }
                        $kotaTtd = $c['kota'] ?? $app->city ?? $app->district ?? 'Tempat';
                        $tanggalTtd = !empty($c['tanggal_ttd'])
                            ? format_tanggal_id($c['tanggal_ttd'], 'd F Y', $c['tanggal_ttd'])
                            : format_tanggal_id(now());
                        $jabatan = ucfirst((string) ($c['jabatan'] ?? 'Pengawas'));
                    @endphp

                    {{-- Header Dokumen (Format Resmi Pakta Integritas) --}}
                    <div style="font-family: Arial, Helvetica, sans-serif; color: #000000; font-size: 10pt; line-height: 1.5;">
                        <div style="text-align: center; margin-bottom: 18px;">
                            <div style="font-size: 13pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;">PAKTA INTEGRITAS</div>
                            <div style="font-size: 11pt; font-weight: 700; text-transform: uppercase; margin-top: 2px;">PELAKSANAAN {{ strtoupper($namaUjian) }}</div>
                            <div style="font-size: 11pt; font-weight: 700; text-transform: uppercase; margin-top: 2px;">{{ strtoupper($tahunPelajaran) }}</div>
                        </div>

                        <p style="margin: 8px 0; text-align: justify;">Saya yang bertanda tangan di bawah ini :</p>

                        <table style="width: 100%; border-collapse: collapse; margin: 6px 0 12px; font-size: 10pt;">
                            <tbody>
                                <tr><td style="width: 175px; padding: 2px 0; vertical-align: top;">Nama</td><td style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td><td style="padding: 2px 0; vertical-align: top;">{{ $c['nama'] ?? '-' }}</td></tr>
                                <tr><td style="width: 175px; padding: 2px 0; vertical-align: top;">NIP/NIK</td><td style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td><td style="padding: 2px 0; vertical-align: top;">{{ !empty($c['nip']) ? $c['nip'] : '-' }}</td></tr>
                                <tr><td style="width: 175px; padding: 2px 0; vertical-align: top;">Tugas/Jabatan</td><td style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td><td style="padding: 2px 0; vertical-align: top;">{{ $jabatan }}</td></tr>
                                <tr><td style="width: 175px; padding: 2px 0; vertical-align: top;">Asal Instansi</td><td style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td><td style="padding: 2px 0; vertical-align: top;">{{ $c['instansi'] ?? $app->namaSekolah() }}</td></tr>
                                <tr><td style="width: 175px; padding: 2px 0; vertical-align: top;">No. Handphone</td><td style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td><td style="padding: 2px 0; vertical-align: top;">{{ !empty($c['no_hp']) ? $c['no_hp'] : '-' }}</td></tr>
                                <tr><td style="width: 175px; padding: 2px 0; vertical-align: top;">Email</td><td style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td><td style="padding: 2px 0; vertical-align: top;">{{ !empty($c['email']) ? $c['email'] : '-' }}</td></tr>
                            </tbody>
                        </table>

                        <div style="font-weight: 700; margin: 14px 0 6px;">Bertugas di :</div>
                        <table style="width: 100%; border-collapse: collapse; margin: 6px 0 12px; font-size: 10pt;">
                            <tbody>
                                <tr><td style="width: 175px; padding: 2px 0; vertical-align: top;">Provinsi</td><td style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td><td style="padding: 2px 0; vertical-align: top;">{{ !empty($c['provinsi']) ? $c['provinsi'] : '-' }}</td></tr>
                                <tr><td style="width: 175px; padding: 2px 0; vertical-align: top;">Kabupaten/Kota</td><td style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td><td style="padding: 2px 0; vertical-align: top;">{{ !empty($c['kota']) ? $c['kota'] : '-' }}</td></tr>
                                <tr><td style="width: 175px; padding: 2px 0; vertical-align: top;">Tempat Pelaksanaan</td><td style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td><td style="padding: 2px 0; vertical-align: top;">{{ !empty($c['tempat']) ? $c['tempat'] : $app->namaSekolah() }}</td></tr>
                                <tr><td style="width: 175px; padding: 2px 0; vertical-align: top;">Tanggal Pelaksanaan</td><td style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td><td style="padding: 2px 0; vertical-align: top;">{{ $tglPelaksanaan }}</td></tr>
                            </tbody>
                        </table>

                        <div style="font-weight: 700; margin: 14px 0 6px;">Dengan ini menyatakan bahwa :</div>
                        <ol style="list-style-type: decimal; list-style-position: outside; margin: 6px 0 14px 20px; padding: 0; font-size: 10pt; text-align: justify;">
                            <li style="margin-bottom: 5px; padding-left: 4px;">Sanggup meningkatkan kualitas, kredibilitas, dan akuntabilitas pelaksanaan Asesmen demi meningkatkan mutu pendidikan nasional.</li>
                            <li style="margin-bottom: 5px; padding-left: 4px;">Sanggup melaksanakan tugas sesuai Prosedur Operasi Standar Penyelenggaraan Asesmen.</li>
                            <li style="margin-bottom: 5px; padding-left: 4px;">Sanggup menjaga keamanan dan kerahasiaan bahan {{ $namaUjian }} Tahun {{ $tahunAngka }}</li>
                            <li style="margin-bottom: 5px; padding-left: 4px;">Sanggup melaksanakan {{ $namaUjian }} {{ $tahunAngka }} secara jujur dan penuh tanggung jawab.</li>
                        </ol>

                        <p style="margin: 10px 0; text-align: justify;">
                            Demikian pakta integritas ini saya buat dengan sebenar-benarnya tanpa ada unsur paksaan dari pihak manapun.
                        </p>
                        <p style="margin: 10px 0 22px; text-align: justify;">
                            Apabila saya melanggar hal-hal yang telah dinyatakan dalam pakta integritas ini, saya bersedia dikenakan sanksi sesuai dengan hukum dan ketentuan peraturan perundang-undangan yang berlaku.
                        </p>

                        <div style="width: 100%; display: flex; justify-content: flex-end; margin-top: 24px; break-inside: avoid; page-break-inside: avoid;">
                            <div style="width: 240px; text-align: center; font-size: 10pt;">
                                <div>{{ $kotaTtd }}, {{ $tanggalTtd }}</div>
                                <div>{{ $jabatan }},</div>
                                <div style="height: 64px;"></div>
                                <div>( {{ $c['nama'] ?? '-' }} )</div>
                                <div>NIP. {{ !empty($c['nip']) ? $c['nip'] : '-' }}</div>
                            </div>
                        </div>
                    </div>
                @else
                    @php
                        $tglRaw = $c['date'] ?? $report->exam_date?->toDateString();
                        $hari = format_tanggal_id($tglRaw, 'l');
                        $tglAngka = format_tanggal_id($tglRaw, 'd');
                        $bulan = format_tanggal_id($tglRaw, 'F');
                        $tahun = format_tanggal_id($tglRaw, 'Y');
                        $jenisUjian = $c['exam_type'] ?: ($c['schedule_title'] ?? $report->title);
                        $mapel = $c['subject'] ?? '-';
                        $durasi = $report->schedule?->duration_minutes ? $report->schedule->duration_minutes.' menit' : '-';

                        $scopeIds = array_values(array_filter((array) ($report->schedule?->questionBank?->classrooms_scope ?? [])));
                        $kelasPeserta = $scopeIds !== []
                            ? \App\Models\Classroom::whereIn('id', $scopeIds)->orderBy('name')->pluck('name')->implode(', ')
                            : collect($c['absences'] ?? [])->pluck('class_name')->filter()->unique()->implode(', ');
                        if ($kelasPeserta === '') {
                            $kelasPeserta = '-';
                        }

                        $absences = (array) ($c['absences'] ?? []);
                        $absentListText = collect($absences)
                            ->map(fn ($a) => trim(($a['participant_number'] ?? $a['student_id'] ?? '-').' ('.($a['name'] ?? '-').')'))
                            ->implode(', ');

                        $supervisors = (array) ($c['supervisors'] ?? []);
                        $pengawasNama = collect($supervisors)->pluck('name')->filter()->implode(', ')
                            ?: ($c['proctor_name'] ?? $report->proctor_name ?? '-');
                        $pengawasNip = $supervisors[0]['nip'] ?? '-';
                        $proktorNama = $app->proctor_name ?: ($c['proctor_name'] ?? '-');
                        $proktorNip = $app->proctor_nip ?: '-';
                        $kepsekNama = $app->headmaster_name ?: '-';
                        $kepsekNip = $app->headmaster_nip ?: '-';
                        $ttdKepsek = $app->urlBerkas('headmaster_signature');

                        $catatanList = array_filter([
                            $c['obstacles'] ?? null,
                            $c['solutions'] ?? null,
                        ]);
                        $catatanText = $catatanList !== []
                            ? implode(' — ', $catatanList)
                            : 'Pelaksanaan ujian berjalan lancar, aman dan tertib.';
                    @endphp

                    @include('documents._arsip_preview_kop', ['app' => $app])

                    {{-- Header Dokumen --}}
                    <div style="text-align: center; padding-bottom: 6px; margin-bottom: 12px;">
                        <div style="font-size: 14pt; font-weight: 800; color: #1e3a8a; letter-spacing: 0.03em;">BERITA ACARA PELAKSANAAN UJIAN</div>
                        <div style="font-size: 10.5pt; font-weight: 700; color: #1e40af; margin-top: 2px;">{{ strtoupper($jenisUjian) }}@if($mapel && $mapel !== '-') &ndash; {{ strtoupper($mapel) }}@endif</div>
                    </div>

                    <p style="font-size: 9.5pt; text-align: justify; text-indent: 24px; margin: 0 0 12px 0;">
                        Pada hari ini <strong>{{ $hari }}</strong> tanggal <strong>{{ $tglAngka }}</strong> bulan <strong>{{ $bulan }}</strong> tahun <strong>{{ $tahun }}</strong>
                        telah diselenggarakan <strong>{{ $jenisUjian }}</strong> untuk Mata Pelajaran <strong>{{ $mapel }}</strong>
                        dari pukul <strong>{{ $c['start_time'] ?? '-' }}</strong> sampai dengan pukul <strong>{{ $c['end_time'] ?? '-' }}</strong>.
                    </p>

                    {{-- A. IDENTITAS & KEHADIRAN PELAKSANAAN --}}
                    <h4 style="{{ $h4Style }}">A. IDENTITAS DAN KEHADIRAN PELAKSANAAN</h4>
                    <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 14px;">
                        <tbody>
                            <tr>
                                <td style="{{ $tdLabelStyle }} width: 24%;">Satuan Pendidikan</td>
                                <td style="{{ $tdStyle }} width: 26%;">{{ $app->namaSekolah() }}</td>
                                <td style="{{ $tdLabelStyle }} width: 24%;">Ruang</td>
                                <td style="{{ $tdStyle }} width: 26%;">{{ $c['room'] ?? '-' }}{{ !empty($c['room_code']) ? ' ('.$c['room_code'].')' : '' }}</td>
                            </tr>
                            <tr>
                                <td style="{{ $tdLabelStyle }}">Sesi</td>
                                <td style="{{ $tdStyle }}">{{ $c['session'] ?? '-' }}{{ !empty($c['session_code']) ? ' ('.$c['session_code'].')' : '' }}</td>
                                <td style="{{ $tdLabelStyle }}">Durasi Ujian</td>
                                <td style="{{ $tdStyle }}">{{ $durasi }}</td>
                            </tr>
                            <tr>
                                <td style="{{ $tdLabelStyle }}">Kelas Peserta</td>
                                <td style="{{ $tdStyle }}" colspan="3">{{ $kelasPeserta }}</td>
                            </tr>
                            <tr>
                                <td style="{{ $tdLabelStyle }}">Pengawas Ujian</td>
                                <td style="{{ $tdStyle }}" colspan="3">{{ $pengawasNama }}</td>
                            </tr>
                            <tr>
                                <td style="{{ $tdLabelStyle }}">Peserta Seharusnya</td>
                                <td style="{{ $tdStyle }} font-weight: 700;">{{ $c['expected'] ?? 0 }} orang</td>
                                <td style="{{ $tdLabelStyle }}">Peserta Hadir</td>
                                <td style="{{ $tdStyle }} font-weight: 700; color: #047857;">{{ $c['present'] ?? 0 }} orang</td>
                            </tr>
                            <tr>
                                <td style="{{ $tdLabelStyle }}">Peserta Tidak Hadir</td>
                                <td style="{{ $tdStyle }} font-weight: 700; color: {{ ($c['absent'] ?? 0) > 0 ? '#b91c1c' : '#334155' }};">{{ $c['absent'] ?? 0 }} orang</td>
                                <td style="{{ $tdLabelStyle }}">No. Peserta Absen</td>
                                <td style="{{ $tdStyle }}">{{ $absentListText !== '' ? $absentListText : '-' }}</td>
                            </tr>
                        </tbody>
                    </table>

                    {{-- B. RINCIAN KETIDAKHADIRAN --}}
                    @if($absences !== [])
                        <h4 style="{{ $h4Style }}">B. RINCIAN KETIDAKHADIRAN PESERTA</h4>
                        <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 14px;">
                            <thead>
                                <tr>
                                    <th style="{{ $thStyle }} width: 34px; text-align: center;">No</th>
                                    <th style="{{ $thStyle }}">Nama Siswa</th>
                                    <th style="{{ $thStyle }} width: 105px; text-align: center;">No. Peserta</th>
                                    <th style="{{ $thStyle }} width: 72px; text-align: center;">Kelas</th>
                                    <th style="{{ $thStyle }} width: 78px; text-align: center;">Alasan</th>
                                    <th style="{{ $thStyle }} width: 140px;">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($absences as $i => $a)
                                    <tr>
                                        <td style="{{ $tdStyle }} text-align: center;">{{ $i + 1 }}</td>
                                        <td style="{{ $tdStyle }} font-weight: 600;">{{ $a['name'] ?? '-' }}</td>
                                        <td style="{{ $tdStyle }} text-align: center;">{{ $a['participant_number'] ?? $a['student_id'] ?? '-' }}</td>
                                        <td style="{{ $tdStyle }} text-align: center;">{{ $a['class_name'] ?? '-' }}</td>
                                        <td style="{{ $tdStyle }} text-align: center;">{{ $a['reason'] ?? '-' }}</td>
                                        <td style="{{ $tdStyle }}">{{ !empty($a['note']) ? $a['note'] : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    {{-- C. CATATAN PELAKSANAAN --}}
                    <h4 style="{{ $h4Style }}">{{ $absences !== [] ? 'C' : 'B' }}. CATATAN SELAMA {{ strtoupper($jenisUjian) }} BERLANGSUNG</h4>
                    <div style="border: 1px solid #93c5fd; border-left: 4px solid #2563eb; background-color: #f8fafc; min-height: 54px; padding: 10px 12px; margin-bottom: 16px; font-size: 9.5pt; color: #0f172a;">
                        {{ $catatanText }}
                    </div>

                    {{-- D. PENGESAHAN & TANDA TANGAN --}}
                    <h4 style="{{ $h4Style }}">{{ $absences !== [] ? 'D' : 'C' }}. PENGESAHAN DAN TANDA TANGAN</h4>
                    <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 16px; break-inside: avoid; page-break-inside: avoid;">
                        <thead>
                            <tr>
                                <th style="{{ $thStyle }} width: 34px; text-align: center;">No</th>
                                <th style="{{ $thStyle }} width: 22%;">Jabatan</th>
                                <th style="{{ $thStyle }}">Nama &amp; NIP</th>
                                <th style="{{ $thStyle }} width: 175px; text-align: center;">Tanda Tangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="{{ $tdStyle }} text-align: center; font-weight: 600;">1</td>
                                <td style="{{ $tdStyle }} font-weight: 600; background-color: #f8fafc;">Pengawas</td>
                                <td style="{{ $tdStyle }}">
                                    <div style="font-weight: 600;">{{ $pengawasNama }}</div>
                                    <div style="font-size: 8.5pt; color: #475569;">NIP. {{ $pengawasNip }}</div>
                                </td>
                                <td style="{{ $tdStyle }} text-align: center; vertical-align: bottom; height: 56px;">
                                    <div class="sig-line"></div>
                                </td>
                            </tr>
                            <tr>
                                <td style="{{ $tdStyle }} text-align: center; font-weight: 600;">2</td>
                                <td style="{{ $tdStyle }} font-weight: 600; background-color: #f8fafc;">Proktor</td>
                                <td style="{{ $tdStyle }}">
                                    <div style="font-weight: 600;">{{ $proktorNama }}</div>
                                    <div style="font-size: 8.5pt; color: #475569;">NIP. {{ $proktorNip }}</div>
                                </td>
                                <td style="{{ $tdStyle }} text-align: center; vertical-align: bottom; height: 56px;">
                                    <div class="sig-line"></div>
                                </td>
                            </tr>
                            <tr>
                                <td style="{{ $tdStyle }} text-align: center; font-weight: 600;">3</td>
                                <td style="{{ $tdStyle }} font-weight: 600; background-color: #f8fafc;">Kepala Sekolah</td>
                                <td style="{{ $tdStyle }}">
                                    <div style="font-weight: 600;">{{ $kepsekNama }}</div>
                                    <div style="font-size: 8.5pt; color: #475569;">NIP. {{ $kepsekNip }}</div>
                                </td>
                                <td style="{{ $tdStyle }} text-align: center; vertical-align: bottom; height: 56px;">
                                    @if ($ttdKepsek)
                                        <img src="{{ $ttdKepsek }}" alt="TTD Kepala Sekolah" class="sig-img" onerror="this.style.display='none'">
                                    @endif
                                    <div class="sig-line"></div>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    @if(!empty(array_filter($photoUrls)))
                        <h4 style="{{ $h4Style }}">{{ $absences !== [] ? 'E' : 'D' }}. DOKUMENTASI PELAKSANAAN</h4>
                        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px;">
                            @foreach ($photoUrls as $url)
                                <img src="{{ $url }}" alt="Dokumentasi pelaksanaan ujian" style="max-height: 140px; border: 1px solid #93c5fd; border-radius: 4px; padding: 2px; background: #fff;">
                            @endforeach
                        </div>
                    @endif

                    @if($attachmentUrl)
                        <p style="font-size: 8.5pt; color: #475569; margin: 8px 0;">
                            <strong>Lampiran:</strong> <a href="{{ $attachmentUrl }}" style="color: #2563eb; text-decoration: underline;">{{ $attachmentUrl }}</a>
                        </p>
                    @endif
                @endif

                <div style="margin-top: 20px; border-top: 1px solid #e2e8f0; padding-top: 6px; display: flex; justify-content: space-between; font-size: 8.5pt; color: #94a3b8;">
                    <span>Dokumen ini ditandatangani secara digital</span>
                    <span>ARSIP-LAP-{{ $report->id }} | Dicetak pada {{ format_tanggal_waktu_id(now(), 'd F Y H:i', false) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
