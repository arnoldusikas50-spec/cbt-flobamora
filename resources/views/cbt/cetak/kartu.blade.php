@extends('layouts.cbt_admin')

@section('title', 'Cetak Kartu Peserta Ujian')
@section('page-title', 'Cetak Kartu Peserta')
@section('page-icon', 'ri-id-card-fill')
@section('page-subtitle', 'Generate dan cetak kartu tanda peserta ujian CBT dengan QR code dan kredensial login')

@section('content')
<div x-data="{
    printBy: 'kelas',
    filterKelasVisible: true,
    filterRuangVisible: false,
    switchTo(mode) {
        this.printBy = mode;
        this.filterKelasVisible = (mode === 'kelas');
        this.filterRuangVisible = (mode === 'ruang');
        if (mode === 'kelas') {
            document.getElementById('select-ruang').value = '';
            const val = document.getElementById('select-kelas').value;
            if (val) window.triggerKartuLoad({ kelas_id: val });
            else window.resetKartuPreview();
        } else {
            document.getElementById('select-kelas').value = '';
            const val = document.getElementById('select-ruang').value;
            if (val) window.triggerKartuLoad({ room_id: val });
            else window.resetKartuPreview();
        }
    }
}" class="space-y-4">
    {{-- Filter & Action Card --}}
    <div class="no-print rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-filter-3-line text-primary-600"></i>Filter &amp; Pengaturan Cetak
            </h5>
            <div class="flex items-center gap-2">
                <button type="button" @click="$store.modals.show('#settingModal')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100">
                    <i class="ri ri-settings-3-fill text-amber-600"></i> Setting Kartu
                </button>
                <a href="{{ route('cbt.admin.cetak') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 no-underline">
                    <i class="ri ri-arrow-left-line"></i> Kembali ke Pusat Cetak
                </a>
            </div>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6 justify-center">
                <div class="col-span-full flex justify-center mb-1">
                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1 shadow-xs" role="group">
                        <button type="button" @click="switchTo('kelas')"
                                :class="printBy === 'kelas' ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                                class="inline-flex items-center gap-1.5 rounded-md px-4 py-1.5 text-sm font-semibold transition">
                            <i class="ri ri-stack-line"></i> By Kelas
                        </button>
                        <button type="button" @click="switchTo('ruang')"
                                :class="printBy === 'ruang' ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                                class="inline-flex items-center gap-1.5 rounded-md px-4 py-1.5 text-sm font-semibold transition">
                            <i class="ri ri-door-open-line"></i> By Ruang
                        </button>
                    </div>
                </div>

                <div class="col-span-full sm:col-span-2 sm:col-start-2 lg:col-span-4 lg:col-start-2">
                    <div x-show="filterKelasVisible" id="filter-kelas-group">
                        <label class="mb-1 block text-xs font-semibold text-slate-500">Pilih Kelas</label>
                        <select id="select-kelas"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                            <option value="">— Pilih Kelas —</option>
                            @foreach ($classes as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->students()->count() }} siswa)</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="filterRuangVisible" id="filter-ruang-group">
                        <label class="mb-1 block text-xs font-semibold text-slate-500">Pilih Ruang</label>
                        <select id="select-ruang"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                            <option value="">— Pilih Ruang —</option>
                            @foreach ($rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-span-full text-center mt-2 flex items-center justify-center gap-3">
                    <button type="button" id="btn-print" disabled
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <i class="ri ri-printer-fill text-lg"></i> Cetak Kartu Peserta
                    </button>
                    <button type="button" id="btn-pdf"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-sky-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-sky-700">
                        <i class="ri ri-file-pdf-2-fill text-lg"></i> Unduh PDF
                    </button>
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
            <span id="preview-status"
                  class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2 py-1 text-xs text-slate-500">
                Menunggu pilihan filter
            </span>
        </div>
        <div class="print-preview-scroll overflow-auto bg-slate-100 p-4">
            <div class="print-preview-center flex justify-center">
                <div id="print-preview" class="bg-white p-2 shadow-md" style="min-width: 210mm; min-height: 297mm; box-sizing: border-box;">
                    <div class="my-5 py-5 text-center text-slate-400">
                        <i class="ri ri-arrow-up-circle-line mb-3 block animate-bounce text-4xl text-primary-600"></i>
                        <h6 class="font-bold text-slate-700">Pilih Kelas atau Ruang Ujian</h6>
                        <p class="mb-0 text-sm text-slate-400">Kartu peserta akan dirender di lembar A4 ini lengkap dengan foto, QR code, dan tanda tangan.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Setting Modal using Admin Modal Component --}}
<x-admin::modal id="settingModal" title="Pengaturan Kop Kartu Peserta" headerIcon="ri-settings-3-fill" size="modal-lg">
    <form id="form-setting-kartu" class="space-y-3">
        @csrf
        <input type="hidden" name="type" value="kartu">
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-500">Header Baris 1 (Judul)</label>
            <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" id="header_1" name="header_1" value="{{ $kop['header_1'] ?? 'KARTU PESERTA ASESMEN' }}" required>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-500">Header Baris 2 (Jenis Ujian)</label>
            <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" id="header_2" name="header_2" value="{{ $kop['header_2'] ?? strtoupper($app->app_name ?? 'SUMATIF AKHIR SEMESTER') }}" required>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-500">Header Baris 3 (Tahun Pelajaran)</label>
            <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" id="header_3" name="header_3" value="{{ $kop['header_3'] ?? 'TAHUN PELAJARAN ' . date('Y') . '/' . (date('Y') + 1) }}" required>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-500">Header Baris 4 (Identitas Sekolah)</label>
            <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" id="header_4" name="header_4" value="{{ $kop['header_4'] ?? $app->namaSekolah() }}" required>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-500">Tanggal Cetak Dokumen</label>
            <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" id="tanggal" name="tanggal" value="{{ $kop['tanggal'] ?? format_tanggal_id(now()) }}" required>
        </div>
    </form>

    <x-slot:footer>
        <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50" @click="$store.modals.hide()">Batal</button>
        <button type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-primary-700" id="btn-save-setting">
            <i class="ri ri-save-line"></i> Simpan Pengaturan
        </button>
    </x-slot:footer>
</x-admin::modal>
@endsection

@section('styles')
<style>
    /* Styling Kartu Peserta */
    .kp-grid {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 8px;
        align-items: start;
        width: 100%;
    }

    .kp-card {
        width: 100%;
        height: 6.8cm;
        min-height: 6.8cm;
        border: 1px solid #475569;
        background: #ffffff;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        color: #0f172a;
        box-sizing: border-box;
        border-radius: 6px;
        padding: 6px 10px;
        break-inside: avoid;
    }

    .kp-header {
        display: flex;
        align-items: center;
        padding: 0 0 4px 0;
        background: #ffffff;
        min-height: 48px;
    }

    .kp-logo {
        width: 42px;
        height: 42px;
        object-fit: contain;
        flex-shrink: 0;
    }

    .kp-header-text {
        flex: 1;
        text-align: center;
        padding: 0 6px;
    }

    .kp-h1 {
        font-size: 7pt;
        font-weight: 500;
        color: #1e293b;
        margin: 0;
        line-height: 1.15;
        text-transform: uppercase;
        letter-spacing: 0.2px;
    }

    .kp-h2 {
        font-size: 7.5pt;
        font-weight: 600;
        color: #1e293b;
        margin: 0;
        line-height: 1.15;
    }

    .kp-h3 {
        font-size: 8.5pt;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.2;
        text-transform: uppercase;
    }

    .kp-h4 {
        font-size: 6pt;
        font-weight: 400;
        color: #64748b;
        margin: 1px 0 0 0;
        line-height: 1.15;
    }

    .kp-body {
        display: flex;
        align-items: flex-start;
        padding: 4px 0;
        flex: 1;
        position: relative;
    }

    .kp-content {
        flex: 1;
        min-width: 0;
        margin-right: 8px;
    }

    .kp-row {
        display: flex;
        align-items: flex-start;
        margin-bottom: 3px;
        font-size: 8pt;
        line-height: 1.25;
    }

    .kp-label {
        width: 68px;
        font-weight: 500;
        color: #64748b;
        flex-shrink: 0;
    }

    .kp-sep {
        width: 10px;
        text-align: center;
        color: #64748b;
        font-weight: 500;
        flex-shrink: 0;
    }

    .kp-value {
        flex: 1;
        min-width: 0;
        font-weight: 700;
        color: #0f172a;
        word-break: break-word;
    }

    .kp-value-name {
        color: #1d4ed8;
    }

    .kp-sidebar {
        width: 66px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        flex-shrink: 0;
    }

    .kp-photo {
        width: 64px;
        height: 78px;
        object-fit: cover;
        border-radius: 4px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
    }

    .kp-footer {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        padding: 2px 0 0 0;
        background: #ffffff;
        height: 68px;
        box-sizing: border-box;
        gap: 8px;
    }

    .kp-qr-box {
        width: 58px;
        height: 58px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        flex-shrink: 0;
    }

    .kp-creds {
        flex: 1;
        min-width: 0;
        padding: 0 4px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 2px;
    }

    .kp-cred-item {
        display: flex;
        flex-direction: column;
        line-height: 1.1;
    }

    .kp-cred-label {
        font-size: 6.5pt;
        color: #64748b;
        font-weight: 500;
    }

    .kp-cred-val {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        font-weight: 800;
        font-size: 10pt;
        color: #1d4ed8;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .kp-signature {
        width: 135px;
        text-align: center;
        font-size: 6.5pt;
        line-height: 1.15;
        flex-shrink: 0;
    }

    .kp-sig-city {
        font-size: 6pt;
        color: #475569;
    }

    .kp-sig-title {
        font-weight: 500;
        color: #475569;
        margin-bottom: 2px;
    }

    .kp-sig-img {
        max-height: 44px;
        max-width: 110px;
        object-fit: contain;
        display: block;
        margin: -6px auto -12px auto;
        position: relative;
        z-index: 1;
    }

    .kp-sig-name {
        font-weight: 700;
        text-decoration: underline;
        color: #0f172a;
        margin-top: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
        font-size: 6.2pt;
        position: relative;
        z-index: 2;
    }

    .kp-sig-nip {
        font-size: 5.8pt;
        color: #475569;
    }

    .kp-page {
        width: 210mm;
        min-height: 297mm;
        box-sizing: border-box;
        overflow: hidden;
        page-break-after: always;
        break-after: page;
    }

    .kp-page:last-child {
        page-break-after: auto;
        break-after: auto;
    }

    /* Print Styles */
    @media print {
        @page {
            size: A4 portrait;
            margin: 6mm;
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
            width: 100% !important;
            min-width: 0 !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
        }
        .kp-page {
            width: 100% !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            overflow: visible !important;
        }
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>
@endsection

@section('scripts')
<script src="{{ asset('assets/app/js/qrcode.min.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        let printBy = 'kelas'; // 'kelas' or 'ruang'
        let currentStudents = [];

        const selectKelas = document.getElementById('select-kelas');
        const selectRuang = document.getElementById('select-ruang');
        const btnPrint = document.getElementById('btn-print');
        const previewContainer = document.getElementById('print-preview');
        const previewStatus = document.getElementById('preview-status');

        let kop = {
            header_1: @json($kop['header_1'] ?? 'KARTU PESERTA ASESMEN'),
            header_2: @json($kop['header_2'] ?? 'SUMATIF AKHIR SEMESTER'),
            header_3: @json($kop['header_3'] ?? 'TAHUN PELAJARAN ' . date('Y') . '/' . (date('Y') + 1)),
            header_4: @json($kop['header_4'] ?? $app->namaSekolah()),
            tanggal: @json($kop['tanggal'] ?? format_tanggal_id(now())),
        };

        const logoKiri = @json($app->urlBerkas('logo_left') ?? asset('assets/img/logo.png'));
        const logoKanan = @json($app->urlBerkas('logo_right') ?? asset('assets/img/logo.png'));
        const tandaTangan = @json($app->urlBerkas('signature') ?? '');
        const kepsek = @json($app->headmaster_name ?? 'Kepala Sekolah');
        const nipKepsek = @json($app->headmaster_nip ?? '-');
        const kota = @json($app->city ?? $app->district ?? 'Kota');

        selectKelas.addEventListener('change', function () {
            if (this.value) {
                loadStudents({ kelas_id: this.value });
            } else {
                resetPreview();
            }
        });

        selectRuang.addEventListener('change', function () {
            if (this.value) {
                loadStudents({ room_id: this.value });
            } else {
                resetPreview();
            }
        });

        window.triggerKartuLoad = loadStudents;
        window.resetKartuPreview = resetPreview;

        function resetPreview() {
            previewContainer.innerHTML = `
                <div class="my-5 py-5 text-center text-slate-400">
                    <i class="ri ri-arrow-up-circle-line mb-3 block animate-bounce text-4xl text-primary-600"></i>
                    <h6 class="font-bold text-slate-700">Pilih Kelas atau Ruang Ujian</h6>
                    <p class="mb-0 text-sm text-slate-400">Kartu peserta akan dirender di lembar A4 ini lengkap dengan foto, QR code, dan tanda tangan.</p>
                </div>
            `;
            btnPrint.disabled = true;
            previewStatus.textContent = 'Menunggu pilihan filter';
            currentStudents = [];
        }

        function loadStudents(params) {
            previewStatus.textContent = 'Memuat data peserta...';
            previewContainer.innerHTML = '<div class="flex flex-col items-center justify-center py-10 text-slate-400"><svg class="animate-spin h-8 w-8 text-primary-600 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg><div class="text-sm">Memuat daftar peserta ujian...</div></div>';

            const url = new URL('{{ route("cbt.admin.cetak.siswa_data") }}', window.location.origin);
            Object.keys(params).forEach(key => url.searchParams.append(key, params[key]));

            fetch(url)
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data && res.data.siswa && res.data.siswa.length > 0) {
                        currentStudents = res.data.siswa;
                        renderCards(currentStudents);
                        btnPrint.disabled = false;
                        previewStatus.textContent = `${currentStudents.length} siswa siap dicetak`;
                    } else {
                        previewContainer.innerHTML = '<div class="m-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3 text-center">Tidak ada data siswa ditemukan untuk filter ini.</div>';
                        btnPrint.disabled = true;
                        previewStatus.textContent = '0 siswa ditemukan';
                    }
                })
                .catch(err => {
                    console.error('Error fetching students:', err);
                    previewContainer.innerHTML = '<div class="m-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm px-4 py-3 text-center">Gagal memuat data siswa. Silahkan coba lagi.</div>';
                    btnPrint.disabled = true;
                    previewStatus.textContent = 'Gagal memuat';
                });
        }

        function escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, function(m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
            });
        }

        function renderCards(students) {
            let html = '';
            const cardsPerPage = 8;
            const totalPages = Math.ceil(students.length / cardsPerPage);

            for (let page = 0; page < totalPages; page++) {
                const start = page * cardsPerPage;
                const end = Math.min(start + cardsPerPage, students.length);

                html += `<div class="kp-page bg-white mb-4 p-2 shadow-sm">`;
                html += `<div class="kp-grid">`;

                for (let i = start; i < end; i++) {
                    const s = students[i];
                    html += `
                        <div class="kp-card">
                            <div class="kp-header">
                                <img src="${logoKiri}" class="kp-logo" onerror="this.style.visibility='hidden'">
                                <div class="kp-header-text">
                                    <div class="kp-h1">${escapeHtml(kop.header_1)}</div>
                                    <div class="kp-h2">${escapeHtml(kop.header_2)}</div>
                                    <div class="kp-h3">${escapeHtml(kop.header_3)}</div>
                                    <div class="kp-h4">${escapeHtml(kop.header_4)}</div>
                                </div>
                                <img src="${logoKanan}" class="kp-logo" onerror="this.style.visibility='hidden'">
                            </div>
                            <div class="kp-body">
                                <div class="kp-content">
                                    <div class="kp-row">
                                        <div class="kp-label">No. Peserta</div>
                                        <div class="kp-sep">:</div>
                                        <div class="kp-value">${escapeHtml(s.nomor_peserta)}</div>
                                    </div>
                                    <div class="kp-row">
                                        <div class="kp-label">Nama</div>
                                        <div class="kp-sep">:</div>
                                        <div class="kp-value kp-value-name truncate" title="${escapeHtml(s.nama)}">${escapeHtml(s.nama)}</div>
                                    </div>
                                    <div class="kp-row">
                                        <div class="kp-label">NIS / NISN</div>
                                        <div class="kp-sep">:</div>
                                        <div class="kp-value">${escapeHtml(s.nis || '-')} / ${escapeHtml(s.nisn || '-')}</div>
                                    </div>
                                    <div class="kp-row">
                                        <div class="kp-label">Kelas</div>
                                        <div class="kp-sep">:</div>
                                        <div class="kp-value">${escapeHtml(s.nama_kelas)}</div>
                                    </div>
                                    <div class="kp-row">
                                        <div class="kp-label">Ruang/Sesi</div>
                                        <div class="kp-sep">:</div>
                                        <div class="kp-value">${escapeHtml(s.ruang_kelas)} / ${escapeHtml(s.sesi_kelas)}</div>
                                    </div>
                                </div>
                                <div class="kp-sidebar">
                                    <img src="${s.foto}" class="kp-photo" onerror="this.src='{{ asset('assets/img/profile-default.png') }}'">
                                </div>
                            </div>
                            <div class="kp-footer">
                                <div class="kp-qr-box" id="qr-${i}"></div>
                                <div class="kp-creds">
                                    <div class="kp-cred-item">
                                        <span class="kp-cred-label">username</span>
                                        <span class="kp-cred-val">${escapeHtml(s.username)}</span>
                                    </div>
                                    <div class="kp-cred-item">
                                        <span class="kp-cred-label">password</span>
                                        <span class="kp-cred-val">${escapeHtml(s.password)}</span>
                                    </div>
                                </div>
                                <div class="kp-signature">
                                    <div class="kp-sig-city">${escapeHtml(kota)}, ${escapeHtml(kop.tanggal)}</div>
                                    <div class="kp-sig-title">Kepala Sekolah</div>
                                    ${tandaTangan ? `<img src="${tandaTangan}" class="kp-sig-img" onerror="this.style.display='none'">` : '<div style="height:32px;"></div>'}
                                    <div class="kp-sig-name">${escapeHtml(kepsek)}</div>
                                    ${nipKepsek && nipKepsek !== '-' ? `<div class="kp-sig-nip">NIP. ${escapeHtml(nipKepsek)}</div>` : ''}
                                </div>
                            </div>
                        </div>
                    `;
                }

                html += `</div></div>`;
            }

            previewContainer.innerHTML = html;

            // Generate QR Codes
            setTimeout(() => {
                for (let i = 0; i < students.length; i++) {
                    const el = document.getElementById('qr-' + i);
                    if (el && typeof QRCode !== 'undefined') {
                        el.innerHTML = '';
                        new QRCode(el, {
                            text: students[i].username || students[i].nomor_peserta || 'CBT',
                            width: 52,
                            height: 52,
                            colorDark: '#000000',
                            colorLight: '#ffffff',
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    }
                }
            }, 80);
        }

        // Print handler
        btnPrint.addEventListener('click', function () {
            window.print();
        });

        // Unduh PDF: dokumen resmi documents.kartu_peserta dengan filter yang sama.
        document.getElementById('btn-pdf').addEventListener('click', function () {
            const params = new URLSearchParams({ format: 'pdf' });
            if (selectKelas.value) params.set('kelas_id', selectKelas.value);
            if (selectRuang.value) params.set('room_id', selectRuang.value);
            if (!params.get('kelas_id') && !params.get('room_id')) {
                alert('Pilih kelas atau ruang ujian terlebih dahulu.');
                return;
            }
            window.location.href = '{{ route('cbt.documents.kartu_peserta') }}?' + params.toString();
        });

        // Save setting handler
        document.getElementById('btn-save-setting').addEventListener('click', function () {
            const f1 = document.getElementById('header_1').value;
            const f2 = document.getElementById('header_2').value;
            const f3 = document.getElementById('header_3').value;
            const f4 = document.getElementById('header_4').value;
            const ft = document.getElementById('tanggal').value;

            fetch('{{ route("cbt.admin.cetak.save_kop") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    type: 'kartu',
                    header_1: f1,
                    header_2: f2,
                    header_3: f3,
                    header_4: f4,
                    tanggal: ft
                })
            })
            .then(res => res.json())
            .then(res => {
                kop = { header_1: f1, header_2: f2, header_3: f3, header_4: f4, tanggal: ft };
                if (window.Alpine && Alpine.store('modals')) {
                    Alpine.store('modals').hide();
                }

                if (currentStudents.length > 0) {
                    renderCards(currentStudents);
                }
            });
        });
    });
</script>
@endsection
