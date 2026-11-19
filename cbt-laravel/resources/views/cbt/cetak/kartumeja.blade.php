@extends('layouts.cbt_admin')

@section('title', 'Cetak Kartu Meja Peserta')
@section('page-title', 'Cetak Kartu Meja')
@section('page-icon', 'bi-person-workspace')
@section('page-subtitle', 'Generate dan cetak label meja ujian peserta CBT per kelas atau per ruang & sesi')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.admin.cetak') }}">Cetak</a></li>
    <li class="breadcrumb-item active">Kartu Meja</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    <!-- Filter Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark d-flex align-items-center">
                <i class="bi bi-funnel text-primary me-2"></i>Filter &amp; Opsi Tampilan Meja
            </h5>
            <a href="{{ route('cbt.admin.cetak') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Pusat Cetak
            </a>
        </div>
        <div class="card-body p-4">
            <div class="row g-3 justify-content-center">
                <div class="col-12 text-center mb-2">
                    <div class="btn-group shadow-sm" role="group" id="selector">
                        <button type="button" class="btn btn-primary active px-4" id="btn-by-kelas">
                            <i class="bi bi-collection me-1"></i> By Kelas
                        </button>
                        <button type="button" class="btn btn-outline-primary px-4" id="btn-by-ruang">
                            <i class="bi bi-door-open me-1"></i> By Ruang
                        </button>
                    </div>
                </div>

                <div class="col-md-5 col-lg-4">
                    <div id="filter-kelas-group">
                        <label class="form-label fw-bold small text-muted">Pilih Kelas</label>
                        <select id="select-kelas" class="form-select form-select-lg shadow-sm border-primary">
                            <option value="">— Pilih Kelas —</option>
                            @foreach ($classes as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->students()->count() }} siswa)</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="filter-ruang-group" class="d-none">
                        <label class="form-label fw-bold small text-muted">Pilih Ruang</label>
                        <select id="select-ruang" class="form-select form-select-lg shadow-sm border-primary">
                            <option value="">— Pilih Ruang —</option>
                            @foreach ($rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-5 col-lg-4 d-flex flex-column justify-content-center border-l border-slate-200 md:pl-4">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="toggle-qr" checked>
                        <label class="form-check-label fw-bold small text-dark ms-2" for="toggle-qr">
                            <i class="bi bi-qr-code text-primary me-1"></i> Tampilkan QR Code
                        </label>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="toggle-foto" checked>
                        <label class="form-check-label fw-bold small text-dark ms-2" for="toggle-foto">
                            <i class="bi bi-person-bounding-box text-success me-1"></i> Tampilkan Foto Profil
                        </label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="toggle-kredensial" checked>
                        <label class="form-check-label fw-bold small text-dark ms-2" for="toggle-kredensial">
                            <i class="bi bi-key text-warning me-1"></i> Tampilkan Username &amp; Password
                        </label>
                    </div>
                </div>

                <div class="col-12 text-center mt-3">
                    <button type="button" class="btn btn-success px-5 py-2 shadow fw-bold text-white" id="btn-print" disabled>
                        <i class="bi bi-printer-fill me-2 fs-5 align-middle"></i> Cetak Kartu Meja
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Preview Card -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark d-flex align-items-center">
                <i class="bi bi-eye-fill text-info me-2"></i>Live Print Preview (Standar A4)
            </h5>
            <span class="badge bg-light text-muted border px-2 py-1" id="preview-status">Menunggu pilihan filter</span>
        </div>
        <div class="card-body bg-light p-4 overflow-auto">
            <div class="d-flex justify-content-center">
                <div id="print-preview" class="bg-white shadow" style="min-width: 210mm; min-height: 297mm; padding: 2mm;">
                    <div class="text-center text-muted py-5 my-5">
                        <i class="bi bi-arrow-up-circle text-4xl text-primary d-block mb-3 animate-bounce"></i>
                        <h6 class="fw-bold text-dark">Pilih Kelas atau Ruang Ujian</h6>
                        <p class="small text-muted mb-0">Kartu meja peserta akan dirender di lembar A4 ini siap untuk ditempel pada bangku ujian.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
    /* Styling Kartu Meja CI4 Parity */
    .km-card {
        width: 6.2cm;
        min-height: 9.2cm;
        border: 1px solid #94a3b8;
        border-radius: 8px;
        background: #ffffff;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        margin: 4px;
        padding: 8px 10px;
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        position: relative;
    }

    .km-header {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        border-bottom: 2px solid #0f172a;
        padding-bottom: 4px;
        margin-bottom: 6px;
    }

    .km-logo {
        width: 32px;
        height: 32px;
        object-fit: contain;
    }

    .km-title-wrap {
        text-align: center;
    }

    .km-title-h1 {
        font-size: 7.5pt;
        font-weight: 800;
        text-transform: uppercase;
        color: #0f172a;
        margin: 0;
        line-height: 1.1;
    }

    .km-title-h2 {
        font-size: 5.5pt;
        font-weight: 600;
        color: #475569;
        margin: 0;
        line-height: 1.1;
    }

    .km-photo {
        width: 65px;
        height: 80px;
        object-fit: cover;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        margin: 3px 0;
        background: #f1f5f9;
    }

    .km-name {
        font-size: 8.5pt;
        font-weight: 800;
        color: #0f172a;
        margin: 4px 0 2px 0;
        line-height: 1.2;
        max-width: 100%;
        word-break: break-word;
    }

    .km-info-table {
        width: 100%;
        font-size: 7.5pt;
        margin-top: 2px;
        border-collapse: collapse;
        text-align: left;
    }

    .km-info-table td {
        padding: 1px 2px;
    }

    .km-label {
        font-weight: 600;
        color: #475569;
        width: 65px;
    }

    .km-val {
        font-weight: 700;
        color: #0f172a;
    }

    .km-seat-badge {
        display: inline-block;
        background: #0f172a;
        color: #ffffff;
        font-size: 9pt;
        font-weight: 800;
        padding: 2px 8px;
        border-radius: 4px;
        margin-top: 3px;
    }

    .km-qr-box {
        width: 50px;
        height: 50px;
        margin: 4px auto 2px auto;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        padding: 2px;
    }

    .km-creds {
        width: 100%;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 4px;
        padding: 3px 6px;
        font-size: 6.5pt;
        margin-top: 4px;
        text-align: left;
    }

    .km-cred-row {
        display: flex;
        justify-content: space-between;
    }

    .km-cred-val {
        font-family: monospace;
        font-weight: 700;
        color: #0f172a;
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
        .app-wrapper, .app-sidebar, .app-header, .cbt-page-header, .card, .btn {
            display: none !important;
        }
    }
</style>
@endsection

@section('scripts')
<script src="{{ asset('assets/app/js/qrcode.min.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        let printBy = 'kelas';
        let currentStudents = [];

        const btnByKelas = document.getElementById('btn-by-kelas');
        const btnByRuang = document.getElementById('btn-by-ruang');
        const filterKelasGroup = document.getElementById('filter-kelas-group');
        const filterRuangGroup = document.getElementById('filter-ruang-group');
        const selectKelas = document.getElementById('select-kelas');
        const selectRuang = document.getElementById('select-ruang');
        const btnPrint = document.getElementById('btn-print');
        const previewContainer = document.getElementById('print-preview');
        const previewStatus = document.getElementById('preview-status');

        const toggleQr = document.getElementById('toggle-qr');
        const toggleFoto = document.getElementById('toggle-foto');
        const toggleKredensial = document.getElementById('toggle-kredensial');

        const logoKiri = @json($app->urlBerkas('logo_left') ?? asset('assets/img/logo.png'));
        const namaSekolah = @json($app->namaSekolah());
        const appName = @json($app->app_name ?? 'CBT EXAMINATION');

        // Toggle selector
        btnByKelas.addEventListener('click', function () {
            printBy = 'kelas';
            btnByKelas.classList.add('btn-primary', 'active');
            btnByKelas.classList.remove('btn-outline-primary');
            btnByRuang.classList.remove('btn-primary', 'active');
            btnByRuang.classList.add('btn-outline-primary');

            filterKelasGroup.classList.remove('d-none');
            filterRuangGroup.classList.add('d-none');
            selectRuang.value = '';
            if (selectKelas.value) loadStudents({ kelas_id: selectKelas.value });
        });

        btnByRuang.addEventListener('click', function () {
            printBy = 'ruang';
            btnByRuang.classList.add('btn-primary', 'active');
            btnByRuang.classList.remove('btn-outline-primary');
            btnByKelas.classList.remove('btn-primary', 'active');
            btnByKelas.classList.add('btn-outline-primary');

            filterRuangGroup.classList.remove('d-none');
            filterKelasGroup.classList.add('d-none');
            selectKelas.value = '';
            if (selectRuang.value) loadStudents({ room_id: selectRuang.value });
        });

        selectKelas.addEventListener('change', function () {
            if (this.value) loadStudents({ kelas_id: this.value });
            else resetPreview();
        });

        selectRuang.addEventListener('change', function () {
            if (this.value) loadStudents({ room_id: this.value });
            else resetPreview();
        });

        [toggleQr, toggleFoto, toggleKredensial].forEach(sw => {
            sw.addEventListener('change', function () {
                if (currentStudents.length > 0) renderCards(currentStudents);
            });
        });

        function resetPreview() {
            previewContainer.innerHTML = `
                <div class="text-center text-muted py-5 my-5">
                    <i class="bi bi-arrow-up-circle text-4xl text-primary d-block mb-3"></i>
                    <h6 class="fw-bold text-dark">Pilih Kelas atau Ruang Ujian</h6>
                    <p class="small text-muted mb-0">Kartu meja peserta akan dirender di lembar A4 ini siap untuk ditempel pada bangku ujian.</p>
                </div>
            `;
            btnPrint.disabled = true;
            previewStatus.textContent = 'Menunggu pilihan filter';
            currentStudents = [];
        }

        function loadStudents(params) {
            previewStatus.textContent = 'Memuat data meja...';
            previewContainer.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="small text-muted mt-2">Memuat label meja peserta...</div></div>';

            const url = new URL('{{ route("cbt.admin.cetak.siswa_data") }}', window.location.origin);
            Object.keys(params).forEach(key => url.searchParams.append(key, params[key]));

            fetch(url)
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data && res.data.siswa && res.data.siswa.length > 0) {
                        currentStudents = res.data.siswa;
                        renderCards(currentStudents);
                        btnPrint.disabled = false;
                        previewStatus.textContent = `${currentStudents.length} meja siap dicetak`;
                    } else {
                        previewContainer.innerHTML = '<div class="alert alert-warning m-4 text-center">Tidak ada data siswa ditemukan untuk filter ini.</div>';
                        btnPrint.disabled = true;
                        previewStatus.textContent = '0 meja ditemukan';
                    }
                })
                .catch(err => {
                    console.error('Error fetching students:', err);
                    previewContainer.innerHTML = '<div class="alert alert-danger m-4 text-center">Gagal memuat data meja. Silahkan coba lagi.</div>';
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
            const showQr = toggleQr.checked;
            const showFoto = toggleFoto.checked;
            const showCred = toggleKredensial.checked;

            let html = '';
            const cardsPerPage = 9; // 3 columns x 3 rows fit on A4
            const totalPages = Math.ceil(students.length / cardsPerPage);

            for (let page = 0; page < totalPages; page++) {
                const start = page * cardsPerPage;
                const end = Math.min(start + cardsPerPage, students.length);

                html += `<div class="bg-white mb-4 p-2 shadow-sm" style="width: 210mm; min-height: 297mm; box-sizing: border-box; overflow: hidden; page-break-after: always;">`;
                html += `<div style="display: flex; flex-wrap: wrap; justify-content: flex-start; gap: 4px;">`;

                for (let i = start; i < end; i++) {
                    const s = students[i];
                    html += `
                        <div class="km-card">
                            <div class="km-header">
                                <img src="${logoKiri}" class="km-logo" onerror="this.style.visibility='hidden'">
                                <div class="km-title-wrap">
                                    <div class="km-title-h1">KARTU MEJA UJIAN</div>
                                    <div class="km-title-h2">${escapeHtml(namaSekolah)}</div>
                                </div>
                            </div>

                            ${showFoto ? `<img src="${s.foto}" class="km-photo" onerror="this.src='{{ asset('assets/img/profile-default.png') }}'">` : ''}

                            <div class="km-name truncate" title="${escapeHtml(s.nama)}">${escapeHtml(s.nama)}</div>

                            <table class="km-info-table">
                                <tr>
                                    <td class="km-label">No. Peserta</td>
                                    <td>:</td>
                                    <td class="km-val">${escapeHtml(s.nomor_peserta)}</td>
                                </tr>
                                <tr>
                                    <td class="km-label">NIS / NISN</td>
                                    <td>:</td>
                                    <td class="km-val">${escapeHtml(s.nis || '-')} / ${escapeHtml(s.nisn || '-')}</td>
                                </tr>
                                <tr>
                                    <td class="km-label">Kelas</td>
                                    <td>:</td>
                                    <td class="km-val">${escapeHtml(s.nama_kelas)}</td>
                                </tr>
                                <tr>
                                    <td class="km-label">Ruang / Sesi</td>
                                    <td>:</td>
                                    <td class="km-val">${escapeHtml(s.ruang_kelas)} / ${escapeHtml(s.sesi_kelas)}</td>
                                </tr>
                            </table>

                            <div class="km-seat-badge">MEJA ${escapeHtml(s.nomor_meja || '-')}</div>

                            ${showQr ? `<div class="km-qr-box" id="km-qr-${i}"></div>` : ''}

                            ${showCred ? `
                                <div class="km-creds">
                                    <div class="km-cred-row">
                                        <span>User: <strong class="km-cred-val">${escapeHtml(s.username)}</strong></span>
                                        <span>Pass: <strong class="km-cred-val">${escapeHtml(s.password)}</strong></span>
                                    </div>
                                </div>
                            ` : ''}
                        </div>
                    `;
                }

                html += `</div></div>`;
            }

            previewContainer.innerHTML = html;

            if (showQr) {
                setTimeout(() => {
                    for (let i = 0; i < students.length; i++) {
                        const el = document.getElementById('km-qr-' + i);
                        if (el && typeof QRCode !== 'undefined') {
                            el.innerHTML = '';
                            new QRCode(el, {
                                text: students[i].username || students[i].nomor_peserta || 'CBT',
                                width: 44,
                                height: 44,
                                colorDark: '#000000',
                                colorLight: '#ffffff',
                                correctLevel: QRCode.CorrectLevel.M
                            });
                        }
                    }
                }, 80);
            }
        }

        btnPrint.addEventListener('click', function () {
            window.print();
        });
    });
</script>
@endsection
