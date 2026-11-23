@extends('layouts.cbt_admin')

@section('title', 'Cetak Kartu Pengawas Ruang')
@section('page-title', 'Cetak Kartu Pengawas')
@section('page-icon', 'bi-person-badge-fill')
@section('page-subtitle', 'Generate dan cetak tanda pengenal (ID card) pengawas ruang dan panitia ujian CBT')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.admin.cetak') }}">Cetak</a></li>
    <li class="breadcrumb-item active">Kartu Pengawas</li>
@endsection

@section('content')
<div class="space-y-4">
    {{-- Filter & Action Card --}}
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="bi bi-funnel text-primary-600"></i>Filter &amp; Pengaturan ID Card Pengawas
            </h5>
            <div class="flex items-center gap-2">
                <button type="button" @click="$store.modals.show('#settingModal')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100">
                    <i class="bi bi-gear-fill text-amber-600"></i> Setting Kartu
                </button>
                <a href="{{ route('cbt.admin.cetak') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 no-underline">
                    <i class="bi bi-arrow-left"></i> Kembali ke Pusat Cetak
                </a>
            </div>
        </div>
        <div class="p-4">
            <div class="flex justify-center">
                <div class="text-center">
                    <button type="button" id="btn-load"
                            class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-primary-700">
                        <i class="bi bi-arrow-clockwise text-base"></i> Muat Seluruh Guru &amp; Pengawas
                    </button>
                    <button type="button" id="btn-print"
                            class="hidden inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700">
                        <i class="bi bi-printer-fill text-base"></i> Cetak Kartu Pengawas
                    </button>
                </div>
            </div>

            <div class="hidden mt-4 border-t border-slate-200 pt-3" id="selector-container">
                <div class="flex items-center justify-between mb-2">
                    <h6 class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                        <i class="bi bi-people text-primary-600"></i> Pilih Pengawas yang Dicetak:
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
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="bi bi-eye-fill text-sky-500"></i>Live Print Preview (Standar A4)
            </h5>
            <span id="preview-status"
                  class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2 py-1 text-xs text-slate-500">
                Menunggu data dimuat
            </span>
        </div>
        <div class="overflow-auto bg-slate-100 p-4">
            <div class="flex justify-center">
                <div id="print-preview" class="bg-white p-3 shadow-md" style="width: 210mm; min-height: 297mm; box-sizing: border-box;">
                    <div class="my-5 py-5 text-center text-slate-400">
                        <i class="bi bi-person-badge mb-3 block animate-bounce text-4xl text-primary-600"></i>
                        <h6 class="font-bold text-slate-700">Klik Tombol "Muat Guru &amp; Pengawas"</h6>
                        <p class="mb-0 text-sm text-slate-400">Tanda pengenal resmi pengawas ruang akan otomatis disusun di lembar A4 ini.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Setting Modal using Admin Modal Component --}}
<x-admin::modal id="settingModal" title="Pengaturan Kartu Pengawas" headerIcon="bi-gear-fill" size="modal-lg">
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
            <i class="bi bi-save"></i> Simpan
        </button>
    </x-slot:footer>
</x-admin::modal>
@endsection

@section('styles')
<style>
    /* Styling Kartu Pengawas CI4 Parity */
    .kpg-card {
        width: 9.5cm;
        height: 13.5cm;
        border: 2px solid #0f172a;
        border-radius: 10px;
        background: #ffffff;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        margin: 6px;
        padding: 10px 12px;
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .kpg-header {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        border-bottom: 2px solid #0f172a;
        padding-bottom: 6px;
        margin-bottom: 10px;
    }
    .kpg-logo {
        width: 42px;
        height: 42px;
        object-fit: contain;
    }
    .kpg-title-box {
        text-align: center;
    }
    .kpg-h1 {
        font-size: 8pt;
        font-weight: 800;
        text-transform: uppercase;
        color: #0f172a;
        margin: 0;
        line-height: 1.1;
    }
    .kpg-h2 {
        font-size: 6.5pt;
        font-weight: 600;
        color: #1e40af;
        margin: 0;
        line-height: 1.15;
    }
    .kpg-h3 {
        font-size: 6pt;
        color: #475569;
        margin: 0;
    }
    .kpg-badge-title {
        background: #0f172a;
        color: #ffffff;
        font-size: 10pt;
        font-weight: 800;
        padding: 4px 14px;
        border-radius: 20px;
        margin: 8px 0;
        letter-spacing: 0.5px;
    }
    .kpg-photo {
        width: 85px;
        height: 110px;
        object-fit: cover;
        border: 2px solid #cbd5e1;
        border-radius: 6px;
        margin: 6px 0;
        background: #f1f5f9;
    }
    .kpg-name {
        font-size: 11pt;
        font-weight: 800;
        color: #0f172a;
        margin: 8px 0 2px 0;
        text-transform: uppercase;
        max-width: 100%;
        word-break: break-word;
    }
    .kpg-nip {
        font-size: 8.5pt;
        color: #475569;
        font-weight: 600;
        margin-bottom: 8px;
    }
    .kpg-role {
        font-size: 9pt;
        font-weight: 700;
        color: #1e40af;
        background: #dbeafe;
        padding: 2px 10px;
        border-radius: 4px;
        display: inline-block;
        margin-bottom: 12px;
    }
    .kpg-footer {
        width: 100%;
        margin-top: auto;
        font-size: 7.5pt;
        border-top: 1px dashed #cbd5e1;
        padding-top: 6px;
    }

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
            padding: 0 !important;
            box-shadow: none !important;
        }
        .app-wrapper, .app-sidebar, .app-header, .cbt-page-header, .card, .btn, .modal {
            display: none !important;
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
            const cardsPerPage = 4; // 2x2 cards per A4 page
            const totalPages = Math.ceil(list.length / cardsPerPage);

            for (let page = 0; page < totalPages; page++) {
                const start = page * cardsPerPage;
                const end = Math.min(start + cardsPerPage, list.length);

                html += `<div class="bg-white mb-4 p-3 shadow-sm" style="width: 210mm; min-height: 297mm; box-sizing: border-box; overflow: hidden; page-break-after: always;">`;
                html += `<div style="display: flex; flex-wrap: wrap; justify-content: space-around;">`;

                for (let i = start; i < end; i++) {
                    const p = list[i];
                    html += `
                        <div class="kpg-card">
                            <div class="kpg-header">
                                <img src="${logoKiri}" class="kpg-logo" onerror="this.style.visibility='hidden'">
                                <div class="kpg-title-box">
                                    <div class="kpg-h1">${escapeHtml(kop.header_1)}</div>
                                    <div class="kpg-h2">${escapeHtml(kop.header_2)}</div>
                                    <div class="kpg-h3">${escapeHtml(kop.header_3)} · ${escapeHtml(kop.header_4)}</div>
                                </div>
                            </div>

                            <div class="kpg-badge-title">PENGAWAS RUANG</div>

                            <img src="${p.photo}" class="kpg-photo" onerror="this.src='{{ asset('assets/img/profile-default.png') }}'">

                            <div class="kpg-name">${escapeHtml(p.name)}</div>
                            <div class="kpg-nip">NIP. ${escapeHtml(p.nip)}</div>
                            <div class="kpg-role">${escapeHtml(p.role)}</div>

                            <div class="kpg-footer">
                                <div>${escapeHtml(kota)}, ${escapeHtml(kop.tanggal)}</div>
                                <div style="font-weight: bold; margin-top: 1px;">Kepala Sekolah,</div>
                                <div style="height: 38px;"></div>
                                <div style="font-weight: bold; text-decoration: underline;">${escapeHtml(kepsek)}</div>
                            </div>
                        </div>
                    `;
                }

                html += `</div></div>`;
            }

            previewContainer.innerHTML = html;
        }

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
