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
<div class="container-fluid px-0">
    <!-- Filter & Action Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark d-flex align-items-center">
                <i class="bi bi-funnel text-primary me-2"></i>Filter &amp; Pengaturan ID Card Pengawas
            </h5>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-warning text-dark fw-semibold" @click="$store.modals.show('#settingModal')">
                    <i class="bi bi-gear-fill me-1 text-warning"></i> Setting Kartu
                </button>
                <a href="{{ route('cbt.admin.cetak') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Pusat Cetak
                </a>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="row g-3 justify-content-center">
                <div class="col-md-6 text-center">
                    <button type="button" class="btn btn-primary px-4 py-2 shadow-sm fw-bold" id="btn-load">
                        <i class="bi bi-arrow-clockwise me-1"></i> Muat Seluruh Guru &amp; Pengawas
                    </button>
                    <button type="button" class="btn btn-success px-4 py-2 shadow fw-bold text-white d-none" id="btn-print">
                        <i class="bi bi-printer-fill me-1"></i> Cetak Kartu Pengawas
                    </button>
                </div>
            </div>

            <div class="border-t border-slate-200 mt-4 pt-3 d-none" id="selector-container">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold mb-0 text-dark small"><i class="bi bi-people me-1 text-primary"></i>Pilih Pengawas yang Dicetak:</h6>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-primary py-0 px-2" id="btn-select-all">Pilih Semua</button>
                        <button type="button" class="btn btn-outline-secondary py-0 px-2" id="btn-deselect-all">Kosongkan</button>
                    </div>
                </div>
                <div class="row gap-2 overflow-auto p-1" style="max-height: 140px;" id="proctor-selector-list"></div>
            </div>
        </div>
    </div>

    <!-- Preview Card -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark d-flex align-items-center">
                <i class="bi bi-eye-fill text-info me-2"></i>Live Print Preview (Standar A4)
            </h5>
            <span class="badge bg-light text-muted border px-2 py-1" id="preview-status">Menunggu data dimuat</span>
        </div>
        <div class="card-body bg-light p-4 overflow-auto">
            <div class="d-flex justify-content-center">
                <div id="print-preview" class="bg-white shadow p-3" style="width: 210mm; min-height: 297mm; box-sizing: border-box;">
                    <div class="text-center text-muted py-5 my-5">
                        <i class="bi bi-person-badge text-4xl text-primary d-block mb-3 animate-bounce"></i>
                        <h6 class="fw-bold text-dark">Klik Tombol "Muat Guru &amp; Pengawas"</h6>
                        <p class="small text-muted mb-0">Tanda pengenal resmi pengawas ruang akan otomatis disusun di lembar A4 ini.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Setting Modal -->
<div class="modal" id="settingModal" role="dialog" aria-modal="true" tabindex="-1" aria-labelledby="settingModalLabel"
     x-show="$store.modals.open === '#settingModal'" x-cloak x-transition.opacity
     :class="$store.modals.open === '#settingModal' ? 'show' : ''"
     @click.self="$store.modals.hide()">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="settingModalLabel"><i class="bi bi-gear-fill me-2"></i>Pengaturan Kartu Pengawas</h5>
                <button type="button" class="btn-close btn-close-white" @click="$store.modals.hide()" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="form-setting-pengawas">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Header 1 (Judul)</label>
                        <input type="text" class="form-control" id="header_1" name="header_1" value="{{ $kop['header_1'] ?? 'KARTU PENGAWAS RUANG' }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Header 2 (Jenis Asesmen)</label>
                        <input type="text" class="form-control" id="header_2" name="header_2" value="{{ $kop['header_2'] ?? strtoupper($app->app_name ?? 'SUMATIF AKHIR SEMESTER') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Header 3 (Tahun Pelajaran)</label>
                        <input type="text" class="form-control" id="header_3" name="header_3" value="{{ $kop['header_3'] ?? 'TAHUN PELAJARAN ' . date('Y') . '/' . (date('Y') + 1) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Header 4 (Nama Sekolah)</label>
                        <input type="text" class="form-control" id="header_4" name="header_4" value="{{ $kop['header_4'] ?? $app->namaSekolah() }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Tanggal Kartu</label>
                        <input type="text" class="form-control" id="tanggal" name="tanggal" value="{{ $kop['tanggal'] ?? now()->translatedFormat('d F Y') }}" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary px-3" @click="$store.modals.hide()">Batal</button>
                <button type="button" class="btn btn-primary px-4 fw-bold" id="btn-save-setting">
                    <i class="bi bi-save me-1"></i> Simpan
                </button>
            </div>
        </div>
    </div>
</div>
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
                        btnLoad.classList.add('d-none');
                        btnPrint.classList.remove('d-none');
                        selectorContainer.classList.remove('d-none');
                        previewStatus.textContent = `${allProctors.length} pengawas siap dicetak`;
                    }
                });
        });

        function renderSelector() {
            let html = '';
            allProctors.forEach(p => {
                html += `
                    <div class="col-sm-6 col-md-4 col-lg-3">
                        <div class="form-check">
                            <input class="form-check-input proctor-chk" type="checkbox" value="${p.id}" id="pchk-${p.id}" checked>
                            <label class="form-check-label truncate small" for="pchk-${p.id}" title="${p.name}">
                                ${p.name}
                            </label>
                        </div>
                    </div>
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
                previewContainer.innerHTML = '<div class="alert alert-warning m-4 text-center">Silahkan pilih minimal satu pengawas untuk dicetak.</div>';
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
