@extends('layouts.cbt_admin')

@section('title', 'Cetak Kartu Pengawas Ruang')
@section('page-title', 'Cetak Kartu Pengawas')
@section('page-icon', 'ri-id-card-fill')
@section('page-subtitle', 'Generate dan cetak tanda pengenal (ID card) pengawas ruang dan panitia ujian CBT')

@section('content')
<div class="space-y-4">
    {{-- Filter & Action Card --}}
    <div class="no-print rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-filter-3-line text-primary-600"></i>Filter &amp; Pengaturan ID Card Pengawas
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
            <div class="flex justify-center">
                <div class="text-center">
                    <button type="button" id="btn-load"
                            class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-primary-700">
                        <i class="ri ri-refresh-line text-base"></i> Muat Seluruh Guru &amp; Pengawas
                    </button>
                    <button type="button" id="btn-print"
                            class="hidden inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700">
                        <i class="ri ri-printer-fill text-base"></i> Cetak Kartu Pengawas
                    </button>
                    <button type="button" id="btn-pdf" class="hidden inline-flex items-center gap-2 rounded-lg bg-sky-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-sky-700">
                        <i class="ri ri-file-pdf-2-fill text-base"></i> Unduh PDF
                    </button>
                </div>
            </div>

            <div class="hidden mt-4 border-t border-slate-200 pt-3" id="selector-container">
                <div class="flex items-center justify-between mb-2">
                    <h6 class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                        <i class="ri ri-group-line text-primary-600"></i> Pilih Pengawas yang Dicetak:
                    </h6>
                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5" role="group">
                        <button type="button" id="btn-select-all"
                                class="rounded-md px-2.5 py-1 text-xs font-semibold text-primary-600 hover:bg-white transition">
                            Pilih Semua
                        </button>
                        <button type="button" id="btn-deselect-all"
                                class="rounded-md px-2.5 py-1 text-xs font-semibold text-slate-600 hover:bg-white transition">
                            Kosongkan
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2 overflow-auto max-h-36 p-1" id="proctor-selector-list"></div>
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
                Menunggu data dimuat
            </span>
        </div>
        <div class="print-preview-scroll overflow-auto bg-slate-100 p-4">
            <div class="print-preview-center flex justify-center">
                <div id="print-preview" class="bg-white p-3 shadow-md" style="width: 210mm; min-height: 297mm; box-sizing: border-box;">
                    <div class="my-5 py-5 text-center text-slate-400">
                        <i class="ri ri-id-card-line mb-3 block animate-bounce text-4xl text-primary-600"></i>
                        <h6 class="font-bold text-slate-700">Klik Tombol "Muat Guru &amp; Pengawas"</h6>
                        <p class="mb-0 text-sm text-slate-400">Tanda pengenal resmi pengawas ruang akan otomatis disusun di lembar A4 ini.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Setting Modal using Admin Modal Component --}}
<x-admin::modal id="settingModal" title="Pengaturan Kartu Pengawas" headerIcon="ri-settings-3-fill" size="modal-lg">
    <form id="form-setting-pengawas" class="space-y-3">
        @csrf
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-500">Header 1 (Judul)</label>
            <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" id="header_1" name="header_1" value="{{ $kop['header_1'] ?? 'KARTU PENGAWAS RUANG' }}" required>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-500">Header 2 (Jenis Asesmen)</label>
            <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" id="header_2" name="header_2" value="{{ $kop['header_2'] ?? strtoupper($app->app_name ?? 'SUMATIF AKHIR SEMESTER') }}" required>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-500">Header 3 (Tahun Pelajaran)</label>
            <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" id="header_3" name="header_3" value="{{ $kop['header_3'] ?? 'TAHUN PELAJARAN ' . date('Y') . '/' . (date('Y') + 1) }}" required>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-500">Header 4 (Nama Sekolah)</label>
            <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" id="header_4" name="header_4" value="{{ $kop['header_4'] ?? $app->namaSekolah() }}" required>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-500">Tanggal Kartu</label>
            <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" id="tanggal" name="tanggal" value="{{ $kop['tanggal'] ?? now()->translatedFormat('d F Y') }}" required>
        </div>
    </form>

    <x-slot:footer>
        <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50" @click="$store.modals.hide()">Batal</button>
        <button type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-primary-700" id="btn-save-setting">
            <i class="ri ri-save-line"></i> Simpan
        </button>
    </x-slot:footer>
</x-admin::modal>
@endsection

@section('styles')
<style>
    /* ==========================================
       KARTU PENGAWAS — Ukuran Standar ID Card B2
       Insert B2: 65mm x 105mm (Portrait)
       Layout A4 Portrait: 3 kolom x 2 baris = 6 kartu/halaman (195mm x 210mm)
       ========================================== */

    .kpg-page {
        width: 210mm;
        min-height: 297mm;
        padding: 6mm;
        box-sizing: border-box;
        overflow: hidden;
        page-break-after: always;
        break-after: page;
    }

    .kpg-page:last-child {
        page-break-after: auto;
        break-after: auto;
    }

    .kpg-grid {
        display: grid !important;
        grid-template-columns: repeat(3, 65mm) !important;
        gap: 0;
        width: fit-content;
        margin: 0 auto;
        border-top: 1px dashed #94a3b8;
        border-left: 1px dashed #94a3b8;
    }

    /* Ukuran exact B2: 65mm x 105mm */
    .kpg-card {
        width: 65mm;
        height: 105mm;
        border-right: 1px dashed #94a3b8;
        border-bottom: 1px dashed #94a3b8;
        background-color: #ffffff;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='180' height='320' viewBox='0 0 180 320'%3E%3Cpolygon points='180,0 110,55 180,110' fill='%230ea5e9' fill-opacity='0.10'/%3E%3Cpolygon points='180,110 110,55 110,165' fill='%230284c7' fill-opacity='0.07'/%3E%3Cpolygon points='180,110 110,165 180,220' fill='%230ea5e9' fill-opacity='0.12'/%3E%3Cpolygon points='110,165 50,220 110,275' fill='%23e0f2fe' fill-opacity='0.45'/%3E%3Cpolygon points='180,220 110,165 110,275' fill='%230284c7' fill-opacity='0.09'/%3E%3Cpolygon points='180,220 110,275 180,320' fill='%230ea5e9' fill-opacity='0.12'/%3E%3C/svg%3E");
        background-position: right center;
        background-repeat: no-repeat;
        background-size: 62% 100%;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        box-sizing: border-box;
        display: flex;
        flex-direction: row;
        align-items: stretch;
        position: relative;
        overflow: hidden;
        break-inside: avoid;
    }

    /* ---- Left blue strip ---- */
    .kpg-side-strip {
        width: 11mm;
        flex-shrink: 0;
        background: linear-gradient(180deg, #0ea5e9 0%, #0284c7 65%, #0369a1 100%);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        padding: 3.5mm 1mm 5mm 1mm;
        box-sizing: border-box;
    }

    .kpg-side-logo {
        width: 7.5mm;
        height: 7.5mm;
        object-fit: contain;
        background: #ffffff;
        border-radius: 50%;
        padding: 0.6mm;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
    }

    .kpg-side-text {
        writing-mode: vertical-rl;
        transform: rotate(180deg);
        color: #ffffff;
        font-size: 11.5pt;
        font-weight: 900;
        letter-spacing: 3.5px;
        text-transform: uppercase;
        line-height: 1;
        margin: auto 0;
        user-select: none;
        white-space: nowrap;
    }

    /* ---- Right main area (54mm) ---- */
    .kpg-main {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 3.5mm 3mm 3mm 3mm;
        box-sizing: border-box;
        text-align: center;
    }

    /* ---- Title block ---- */
    .kpg-title-block {
        width: 100%;
        margin-bottom: 3mm;
    }

    .kpg-h1 {
        font-size: 8.2pt;
        font-weight: 900;
        text-transform: uppercase;
        color: #0f172a;
        margin: 0 0 1mm 0;
        line-height: 1.15;
        letter-spacing: 0.2px;
    }

    .kpg-h2 {
        font-size: 6.2pt;
        font-weight: 800;
        text-transform: uppercase;
        color: #1e293b;
        margin: 0;
        line-height: 1.2;
    }

    .kpg-h3 {
        font-size: 5.6pt;
        font-weight: 700;
        text-transform: uppercase;
        color: #475569;
        margin: 0.5mm 0 0 0;
        line-height: 1.15;
    }

    /* ---- Portrait photo (3x4 proporsional) ---- */
    .kpg-photo-wrap {
        width: 24mm;
        height: 31mm;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        overflow: hidden;
        margin: 1mm 0 3.5mm 0;
        flex-shrink: 0;
    }

    .kpg-photo {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    /* ---- Identity table ---- */
    .kpg-identity {
        width: 100%;
        text-align: left;
        font-size: 6.4pt;
        color: #0f172a;
        border-collapse: collapse;
        margin-bottom: 2mm;
    }

    .kpg-identity td {
        padding: 0.5mm 0.3mm;
        vertical-align: top;
        line-height: 1.25;
    }

    .kpg-id-label {
        width: 9mm;
        font-weight: 800;
        text-transform: uppercase;
        color: #0f172a;
    }

    .kpg-id-sep {
        width: 2.5mm;
        text-align: center;
        font-weight: 700;
    }

    .kpg-id-val {
        font-weight: 700;
        word-break: break-word;
        color: #0f172a;
    }

    /* ---- Bottom brand (centered) ---- */
    .kpg-bottom-brand {
        margin-top: auto;
        padding-top: 1.5mm;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        gap: 2px;
    }

    .kpg-bottom-logo {
        max-height: 6.5mm;
        max-width: 18mm;
        object-fit: contain;
    }

    .kpg-bottom-tag {
        font-size: 6pt;
        font-weight: 800;
        letter-spacing: 0.5px;
        color: #0284c7;
        text-transform: uppercase;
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
        .kpg-page {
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
<script>
    document.addEventListener('DOMContentLoaded', function () {
        let allProctors = [];
        let selectedIds = new Set();

        const btnLoad = document.getElementById('btn-load');
        const btnPrint = document.getElementById('btn-print');
        const selectorContainer = document.getElementById('selector-container');
        const proctorSelectorList = document.getElementById('proctor-selector-list');
        const previewContainer = document.getElementById('print-preview');
        const previewStatus = document.getElementById('preview-status');

        let kop = {
            header_1: @json($kop['header_1'] ?? 'KARTU PENGAWAS RUANG'),
            header_2: @json($kop['header_2'] ?? 'SUMATIF AKHIR SEMESTER'),
            header_3: @json($kop['header_3'] ?? 'TAHUN PELAJARAN ' . date('Y') . '/' . (date('Y') + 1)),
            header_4: @json($kop['header_4'] ?? $app->namaSekolah()),
            tanggal: @json($kop['tanggal'] ?? now()->translatedFormat('d F Y')),
        };

        const logoKiri = @json($app->urlBerkas('logo_left') ?? asset('assets/img/logo.png'));
        const logoKanan = @json($app->urlBerkas('logo_right') ?? '');
        const appSingkatan = @json($app->app_name ?? 'CBT');
        const kepsek = @json($app->headmaster_name ?? 'Kepala Sekolah');
        const kota = @json($app->city ?? $app->district ?? 'Kota');

        btnLoad.addEventListener('click', function () {
            previewStatus.textContent = 'Memuat pengawas...';
            fetch('{{ route("cbt.admin.cetak.pengawas_data") }}')
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        allProctors = res.data;
                        selectedIds = new Set(allProctors.map(p => p.id));
                        renderSelector();
                        renderCards();
                        btnLoad.classList.add('hidden');
                        btnPrint.classList.remove('hidden');
                        document.getElementById('btn-pdf').classList.remove('hidden');
                        selectorContainer.classList.remove('hidden');
                        previewStatus.textContent = `${allProctors.length} pengawas siap dicetak`;
                    }
                });
        });

        function renderSelector() {
            let html = '';
            allProctors.forEach(p => {
                html += `
                    <label class="inline-flex items-center gap-2 p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer text-xs font-medium text-slate-700">
                        <input class="proctor-chk h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500" type="checkbox" value="${p.id}" id="pchk-${p.id}" checked>
                        <span class="truncate" title="${p.name}">${p.name}</span>
                    </label>
                `;
            });
            proctorSelectorList.innerHTML = html;

            document.querySelectorAll('.proctor-chk').forEach(chk => {
                chk.addEventListener('change', function () {
                    const id = parseInt(this.value);
                    if (this.checked) selectedIds.add(id);
                    else selectedIds.delete(id);
                    renderCards();
                });
            });
        }

        document.getElementById('btn-select-all').addEventListener('click', function () {
            allProctors.forEach(p => selectedIds.add(p.id));
            document.querySelectorAll('.proctor-chk').forEach(c => c.checked = true);
            renderCards();
        });

        document.getElementById('btn-deselect-all').addEventListener('click', function () {
            selectedIds.clear();
            document.querySelectorAll('.proctor-chk').forEach(c => c.checked = false);
            renderCards();
        });

        function escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, function(m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
            });
        }

        function renderCards() {
            const list = allProctors.filter(p => selectedIds.has(p.id));

            if (list.length === 0) {
                previewContainer.innerHTML = '<div class="m-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3 text-center">Silahkan pilih minimal satu pengawas untuk dicetak.</div>';
                btnPrint.disabled = true;
                return;
            }

            btnPrint.disabled = false;
            let html = '';
            const cardsPerPage = 6; // 3 kolom x 2 baris ukuran B2 (65x105mm) per halaman A4
            const totalPages = Math.ceil(list.length / cardsPerPage);

            for (let page = 0; page < totalPages; page++) {
                const start = page * cardsPerPage;
                const end = Math.min(start + cardsPerPage, list.length);

                html += `<div class="kpg-page bg-white mb-4 shadow-sm">`;
                html += `<div class="kpg-grid">`;

                for (let i = start; i < end; i++) {
                    const p = list[i];
                    html += `
                        <div class="kpg-card">
                            <div class="kpg-side-strip">
                                <img src="${logoKiri}" class="kpg-side-logo" onerror="this.style.visibility='hidden'">
                                <div class="kpg-side-text">PENGAWAS</div>
                            </div>
                            <div class="kpg-main">
                                <div class="kpg-title-block">
                                    <div class="kpg-h1">${escapeHtml(kop.header_2 || kop.header_1)}</div>
                                    <div class="kpg-h2">${escapeHtml(kop.header_4)}</div>
                                    <div class="kpg-h3">${escapeHtml(kop.header_3)}</div>
                                </div>

                                <div class="kpg-photo-wrap">
                                    <img src="${p.photo}" class="kpg-photo" onerror="this.src='{{ asset('assets/img/profile-default.png') }}'">
                                </div>

                                <table class="kpg-identity">
                                    <tr>
                                        <td class="kpg-id-label">NAMA</td>
                                        <td class="kpg-id-sep">:</td>
                                        <td class="kpg-id-val">${escapeHtml(p.name)}</td>
                                    </tr>
                                    <tr>
                                        <td class="kpg-id-label">NIP</td>
                                        <td class="kpg-id-sep">:</td>
                                        <td class="kpg-id-val">${escapeHtml(p.nip || '-')}</td>
                                    </tr>
                                </table>

                                <div class="kpg-bottom-brand">
                                    ${logoKanan
                                        ? `<img src="${logoKanan}" class="kpg-bottom-logo" onerror="this.style.display='none'">`
                                        : `<span class="kpg-bottom-tag">${escapeHtml(appSingkatan)}</span>`}
                                </div>
                            </div>
                        </div>
                    `;
                }

                html += `</div></div>`;
            }

            previewContainer.innerHTML = html;
        }

        // Unduh PDF: kartu pengawas untuk daftar yang sedang dipilih.
        document.getElementById('btn-pdf').addEventListener('click', function () {
            if (selectedIds.size === 0) { alert('Pilih minimal satu pengawas.'); return; }
            const params = new URLSearchParams({ format: 'pdf' });
            selectedIds.forEach(id => params.append('ids[]', id));
            window.location.href = '{{ route('cbt.documents.kartu_pengawas_pilih') }}?' + params.toString();
        });

        btnPrint.addEventListener('click', function () {
            window.print();
        });

        document.getElementById('btn-save-setting').addEventListener('click', function () {
            kop.header_1 = document.getElementById('header_1').value;
            kop.header_2 = document.getElementById('header_2').value;
            kop.header_3 = document.getElementById('header_3').value;
            kop.header_4 = document.getElementById('header_4').value;
            kop.tanggal = document.getElementById('tanggal').value;

            if (window.Alpine && Alpine.store('modals')) {
                Alpine.store('modals').hide();
            }

            renderCards();
        });
    });
</script>
@endsection
