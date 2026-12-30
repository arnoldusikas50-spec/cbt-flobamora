@extends('layouts.cbt_admin')

@section('title', 'Cetak Pakta Integritas')
@section('page-title', 'Cetak Pakta Integritas')
@section('page-icon', 'ri-shield-check-line')
@section('page-subtitle', 'Generate surat pernyataan dan pakta integritas pengawas dan panitia ujian CBT')

@section('content')
@include('cbt.cetak._font_bookman')
<div class="space-y-4">
    {{-- Top Action Card --}}
    <div class="no-print rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-shield-keyhole-fill text-primary-600"></i>Komitmen Kejujuran &amp; Integritas Pengawas
            </h5>
            <div class="flex items-center gap-2">
                <button type="button" id="btn-print"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700">
                    <i class="ri ri-printer-fill"></i> Cetak Dokumen
                </button>
                <a href="{{ route('cbt.admin.cetak') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 no-underline">
                    <i class="ri ri-arrow-left-line"></i> Kembali ke Pusat Cetak
                </a>
            </div>
        </div>
        <div class="p-4">
            <div class="flex items-center gap-3 rounded-lg bg-sky-50 border border-sky-200 p-3 text-sky-800">
                <i class="ri ri-information-fill text-2xl text-sky-600 shrink-0"></i>
                <div class="text-xs">
                    Pakta Integritas ini merupakan pernyataan resmi kesanggupan mematuhi tata tertib, menjaga kerahasiaan soal, serta menjunjung tinggi objektivitas pelaksanaan asesmen.
                </div>
            </div>
        </div>
    </div>

    {{-- Preview Card --}}
    <div class="print-preview-card rounded-xl border border-line bg-surface shadow-card">
        <div class="no-print flex items-center justify-between border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-eye-fill text-sky-500"></i>Live Print Preview (Standar A4)
            </h5>
            <x-admin::badge variant="success">Siap Cetak</x-admin::badge>
        </div>
        <div class="print-preview-scroll overflow-auto bg-slate-100 p-4">
            <div class="print-preview-center flex justify-center">
                @php
                    $namaUjian = $app->app_name ?: 'Sumatif Akhir Semester';
                    $tahunPelajaran = 'Tahun Pelajaran '.date('Y').'/'.(date('Y') + 1);
                    $tahunAngka = date('Y');
                    $kotaTtd = $app->city ?? $app->district ?? 'Tempat';
                    $jabatan = ucfirst((string) ($user->role ?? 'Pengawas'));
                @endphp
                <div id="print-preview" class="bg-white shadow-md" style="width: 210mm; min-height: 297mm; padding: 15mm 18mm; box-sizing: border-box; font-family: 'Bookman Old Style', 'DejaVu Serif', serif; font-size: 10pt; line-height: 1.5; color: #0f172a; display: flex; flex-direction: column;">
                    <div style="text-align: center; margin-bottom: 18px;">
                        <h4 style="font-size: 13pt; font-weight: 700; margin: 0 0 4px; text-transform: uppercase; letter-spacing: .3px;">PAKTA INTEGRITAS</h4>
                        <h5 style="font-size: 11pt; font-weight: 700; margin: 2px 0 0; text-transform: uppercase;">PELAKSANAAN {{ strtoupper($namaUjian) }}</h5>
                        <h5 style="font-size: 11pt; font-weight: 700; margin: 2px 0 0; text-transform: uppercase;">{{ strtoupper($tahunPelajaran) }}</h5>
                    </div>

                    <p style="text-align: justify; margin: 8px 0;">
                        Saya yang bertanda tangan di bawah ini :
                    </p>

                    <table style="width: 100%; margin: 6px 0 10px; border-collapse: collapse;">
                        <tr><td style="width: 175px; padding: 2px 0;">Nama</td><td style="width: 14px; text-align: center;">:</td><td>{{ $user->name ?? '-' }}</td></tr>
                        <tr><td style="padding: 2px 0;">NIP/NIK</td><td style="text-align: center;">:</td><td>{{ !empty($user->nip) ? $user->nip : '-' }}</td></tr>
                        <tr><td style="padding: 2px 0;">Tugas/Jabatan</td><td style="text-align: center;">:</td><td>{{ $jabatan }}</td></tr>
                        <tr><td style="padding: 2px 0;">Asal Instansi</td><td style="text-align: center;">:</td><td>{{ $app->namaSekolah() }}</td></tr>
                        <tr><td style="padding: 2px 0;">No. Handphone</td><td style="text-align: center;">:</td><td>{{ !empty($user->phone) ? $user->phone : '-' }}</td></tr>
                        <tr><td style="padding: 2px 0;">Email</td><td style="text-align: center;">:</td><td>{{ !empty($user->email) ? $user->email : '-' }}</td></tr>
                    </table>

                    <div style="font-weight: 700; margin: 12px 0 6px;">Bertugas di :</div>
                    <table style="width: 100%; margin: 6px 0 10px; border-collapse: collapse;">
                        <tr><td style="width: 175px; padding: 2px 0;">Provinsi</td><td style="width: 14px; text-align: center;">:</td><td>{{ $app->province ?? '-' }}</td></tr>
                        <tr><td style="padding: 2px 0;">Kabupaten/Kota</td><td style="text-align: center;">:</td><td>{{ $kotaTtd }}</td></tr>
                        <tr><td style="padding: 2px 0;">Tempat Pelaksanaan</td><td style="text-align: center;">:</td><td>{{ $app->namaSekolah() }}</td></tr>
                        <tr><td style="padding: 2px 0;">Tanggal Pelaksanaan</td><td style="text-align: center;">:</td><td>{{ format_tanggal_id(now()) }}</td></tr>
                    </table>

                    <div style="font-weight: 700; margin: 12px 0 6px;">Dengan ini menyatakan bahwa :</div>
                    <ol style="margin: 8px 0 14px 20px; padding: 0; text-align: justify;">
                        <li style="margin-bottom: 5px; padding-left: 4px;">Sanggup meningkatkan kualitas, kredibilitas, dan akuntabilitas pelaksanaan Asesmen demi meningkatkan mutu pendidikan nasional.</li>
                        <li style="margin-bottom: 5px; padding-left: 4px;">Sanggup melaksanakan tugas sesuai Prosedur Operasi Standar Penyelenggaraan Asesmen.</li>
                        <li style="margin-bottom: 5px; padding-left: 4px;">Sanggup menjaga keamanan dan kerahasiaan bahan {{ $namaUjian }} Tahun {{ $tahunAngka }}</li>
                        <li style="margin-bottom: 5px; padding-left: 4px;">Sanggup melaksanakan {{ $namaUjian }} {{ $tahunAngka }} secara jujur dan penuh tanggung jawab.</li>
                    </ol>

                    <p style="text-align: justify; margin: 8px 0;">
                        Demikian pakta integritas ini saya buat dengan sebenar-benarnya tanpa ada unsur paksaan dari pihak manapun.
                    </p>
                    <p style="text-align: justify; margin: 8px 0;">
                        Apabila saya melanggar hal-hal yang telah dinyatakan dalam pakta integritas ini, saya bersedia dikenakan sanksi sesuai dengan hukum dan ketentuan peraturan perundang-undangan yang berlaku.
                    </p>

                    <div style="width: 100%; margin-top: 20px; display: flex; justify-content: flex-end;">
                        <div style="width: 240px; text-align: center;">
                            <div>{{ $kotaTtd }}, {{ format_tanggal_id(now()) }}</div>
                            <div>{{ $jabatan }},</div>
                            <div style="height: 64px;"></div>
                            <div>( {{ $user->name ?? '-' }} )</div>
                            <div>NIP. {{ !empty($user->nip) ? $user->nip : '-' }}</div>
                        </div>
                    </div>

                    <div style="border-top: 1px solid #94a3b8; margin-top: auto; padding-top: 5px; display: flex; justify-content: space-between; font-size: 8pt; font-style: italic; color: #334155;">
                        <span>Dokumen ini ditandatangani secara digital</span>
                        <span>dicetak pada : {{ format_tanggal_waktu_id(now(), 'd F Y H:i', false) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
    /* Print Styles */
    @media print {
        @page {
            size: A4 portrait;
            margin: 15mm 18mm;
        }
        .no-print, .app-sidebar, .app-header, header, aside, nav, footer, .cbt-page-header, .modal, .modal-backdrop {
            display: none !important;
        }
        html, body, .app-wrapper, .app-main, .app-content, .print-preview-card, .print-preview-scroll, .print-preview-center {
            display: block !important;
            position: static !important;
            width: 100% !important;
            min-width: 0 !important;
            height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
            border: none !important;
            box-shadow: none !important;
            overflow: visible !important;
        }
        #print-preview {
            display: flex !important;
            flex-direction: column !important;
            width: 100% !important;
            min-width: 0 !important;
            min-height: 265mm !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
        }
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('btn-print').addEventListener('click', function () {
            window.print();
        });
    });
</script>
@endsection
