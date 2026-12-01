@extends('layouts.cbt_admin')

@section('title', 'Cetak Pakta Integritas')
@section('page-title', 'Cetak Pakta Integritas')
@section('page-icon', 'ri-shield-check-line')
@section('page-subtitle', 'Generate surat pernyataan dan pakta integritas pengawas dan panitia ujian CBT')

@section('content')
<div class="space-y-4">
    {{-- Top Action Card --}}
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-shield-keyhole-fill text-primary-600"></i>Komitmen Kejujuran &amp; Integritas Pengawas
            </h5>
            <div class="flex items-center gap-2">
                <button type="button" id="btn-print"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700">
                    <i class="ri ri-printer-fill"></i> Cetak Dokumen
                </button>
                <a href="{{ route('cbt.documents.pakta_diri', ['format' => 'pdf']) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-sky-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-sky-700 no-underline">
                    <i class="ri ri-file-pdf-2-fill"></i> Unduh PDF
                </a>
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
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-eye-fill text-sky-500"></i>Live Print Preview (Standar A4)
            </h5>
            <x-admin::badge variant="success">Siap Cetak</x-admin::badge>
        </div>
        <div class="overflow-auto bg-slate-100 p-4">
            <div class="flex justify-center">
                <div id="print-preview" class="bg-white p-5 shadow-md" style="width: 210mm; min-height: 297mm; box-sizing: border-box; font-family: 'Times New Roman', serif;">
                    <div style="text-align: center; margin-bottom: 25px;">
                        <h4 style="font-size: 15pt; font-weight: bold; margin-bottom: 4px; text-transform: uppercase;">PAKTA INTEGRITAS</h4>
                        <h5 style="font-size: 13pt; font-weight: bold; margin-bottom: 4px; text-transform: uppercase;">PELAKSANAAN {{ strtoupper($app->app_name ?? 'ASESMEN BERBASIS KOMPUTER') }}</h5>
                        <h5 style="font-size: 12pt; font-weight: bold; margin-bottom: 0;">TAHUN PELAJARAN {{ date('Y') . '/' . (date('Y') + 1) }}</h5>
                    </div>

                    <p style="font-size: 11pt; line-height: 1.6; text-align: justify; margin-bottom: 15px;">
                        Saya yang bertanda tangan di bawah ini :
                    </p>

                    <table style="width: 100%; font-size: 11pt; margin-bottom: 20px; line-height: 1.6;">
                        <tr>
                            <td style="width: 25px;"></td>
                            <td style="width: 150px;">Nama Lengkap</td>
                            <td style="width: 15px;">:</td>
                            <td style="font-weight: bold;">{{ $user->name ?? '.................................................................' }}</td>
                        </tr>
                        <tr>
                            <td></td>
                            <td>NIP / NIK</td>
                            <td>:</td>
                            <td>{{ $user->nip ?? '.................................................................' }}</td>
                        </tr>
                        <tr>
                            <td></td>
                            <td>Tugas / Jabatan</td>
                            <td>:</td>
                            <td>{{ ucfirst($user->role ?? 'Pengawas Ruang') }}</td>
                        </tr>
                        <tr>
                            <td></td>
                            <td>Unit Kerja / Sekolah</td>
                            <td>:</td>
                            <td>{{ $app->namaSekolah() }}</td>
                        </tr>
                    </table>

                    <p style="font-size: 11pt; line-height: 1.6; text-align: justify; margin-bottom: 12px;">
                        Dengan ini menyatakan dengan sungguh-sungguh bahwa saya :
                    </p>

                    <ol style="font-size: 11pt; line-height: 1.8; text-align: justify; margin-bottom: 25px; padding-left: 30px;">
                        <li>Sanggup meningkatkan kualitas, integritas, dan kredibilitas pelaksanaan Ujian / Asesmen Berbasis Komputer (CBT).</li>
                        <li>Sanggup melaksanakan tugas pengawasan dan kepanitiaan sesuai dengan Prosedur Operasional Standar (POS) yang telah ditetapkan.</li>
                        <li>Menjaga kerahasiaan dan keamanan naskah soal serta seluruh instrumen ujian yang dipercayakan kepada saya.</li>
                        <li>Tidak akan membantu memberikan kunci jawaban, petunjuk, atau isyarat dalam bentuk apa pun kepada peserta ujian.</li>
                        <li>Melaporkan segala bentuk pelanggaran atau kecurangan yang terjadi selama pelaksanaan ujian secara objektif dan jujur.</li>
                    </ol>

                    <p style="font-size: 11pt; line-height: 1.6; text-align: justify; margin-bottom: 35px;">
                        Demikian Pakta Integritas ini saya buat dan tanda tangani dengan penuh kesadaran dan rasa tanggung jawab tanpa ada paksaan dari pihak mana pun.
                    </p>

                    <table style="width: 100%; font-size: 11pt;">
                        <tr>
                            <td style="width: 50%;"></td>
                            <td style="width: 50%; text-align: center;">
                                <div>{{ $app->city ?? $app->district ?? 'Tempat' }}, {{ now()->translatedFormat('d F Y') }}</div>
                                <div style="margin-top: 4px;">Yang Membuat Pernyataan,</div>
                                <div style="height: 70px;"></div>
                                <div style="font-weight: bold; text-decoration: underline;">{{ $user->name ?? '................................................' }}</div>
                                <div style="font-size: 9.5pt; color: #475569;">NIP. {{ $user->nip ?? '-' }}</div>
                            </td>
                        </tr>
                    </table>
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
        body * {
            visibility: hidden;
        }
        #print-preview, #print-preview * {
            visibility: visible;
        }
        #print-preview {
            position: absolute;
            left: 0;
            top: 0;
            width: 100% !important;
            margin: 0 !important;
            padding: 15mm 20mm !important;
            box-shadow: none !important;
        }
        .app-wrapper, .app-sidebar, .app-header, .cbt-page-header, .card, .btn {
            display: none !important;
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
