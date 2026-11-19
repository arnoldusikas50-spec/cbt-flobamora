@extends('layouts.cbt_admin')

@section('title', 'Cetak Daftar Nominasi Peserta Ujian')
@section('page-title', 'Cetak Data Peserta Ujian')
@section('page-icon', 'bi-people-fill')
@section('page-subtitle', 'Generate dan cetak daftar nominasi peserta ujian CBT per ruang/sesi atau per kelas')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.admin.cetak') }}">Cetak</a></li>
    <li class="breadcrumb-item active">Data Peserta Ujian</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    <!-- Filter Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark d-flex align-items-center">
                <i class="bi bi-funnel text-primary me-2"></i>Filter Data Nominasi Peserta
            </h5>
            <div class="d-flex align-items-center gap-2">
                <div class="btn-group shadow-sm me-2" role="group" id="selector">
                    <button type="button" class="btn btn-sm {{ $mode === '1' ? 'btn-primary active' : 'btn-outline-primary' }}" id="btn-by-ruang">
                        <i class="bi bi-door-open me-1"></i> By Ruang
                    </button>
                    <button type="button" class="btn btn-sm {{ $mode === '2' ? 'btn-primary active' : 'btn-outline-primary' }}" id="btn-by-kelas">
                        <i class="bi bi-collection me-1"></i> By Kelas
                    </button>
                </div>
                <button type="button" class="btn btn-sm btn-success px-3 shadow fw-bold text-white" id="btn-print" disabled>
                    <i class="bi bi-printer-fill me-1"></i> Cetak Dokumen
                </button>
                <a href="{{ route('cbt.admin.cetak') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6" id="filter-ruang-col">
                    <label class="form-label fw-bold small text-muted">Filter Ruang Ujian</label>
                    <select id="select-ruang" class="form-select border-primary shadow-sm">
                        <option value="">— Semua Ruang —</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6 d-none" id="filter-kelas-col">
                    <label class="form-label fw-bold small text-muted">Filter Kelas</label>
                    <select id="select-kelas" class="form-select border-primary shadow-sm">
                        <option value="">— Semua Kelas —</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold small text-muted">Jadwal Ujian (Opsional)</label>
                    <select id="select-jadwal" class="form-select border-primary shadow-sm">
                        <option value="">— Semua Jadwal / Umum —</option>
                        @foreach ($schedules as $sch)
                            <option value="{{ $sch->id }}">{{ $sch->title }} ({{ $sch->questionBank?->subject?->name ?? 'Mapel' }})</option>
                        @endforeach
                    </select>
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
                <div id="print-preview" class="bg-white shadow p-5" style="width: 210mm; min-height: 297mm; box-sizing: border-box;">
                    <div class="text-center text-muted py-5 my-5">
                        <i class="bi bi-arrow-up-circle text-4xl text-primary d-block mb-3 animate-bounce"></i>
                        <h6 class="fw-bold text-dark">Pilih Ruang atau Kelas Ujian</h6>
                        <p class="small text-muted mb-0">Daftar nominasi peserta ujian lengkap akan otomatis dirender di lembar ini.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
    /* Styling Peserta Ujian CI4 Parity */
    .pu-header-table {
        width: 100%;
        border-bottom: 2px solid #000;
        padding-bottom: 8px;
        margin-bottom: 12px;
    }
    .pu-logo {
        width: 65px;
        height: 65px;
        object-fit: contain;
    }
    .pu-school-name {
        font-size: 14pt;
        font-weight: 800;
        text-transform: uppercase;
        margin: 0;
        line-height: 1.2;
    }
    .pu-school-addr {
        font-size: 8.5pt;
        color: #334155;
        margin: 2px 0 0 0;
    }
    .pu-title {
        font-size: 13pt;
        font-weight: 800;
        text-align: center;
        text-transform: uppercase;
        margin: 12px 0 10px 0;
    }
    .pu-group-badge {
        display: inline-block;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        padding: 4px 10px;
        font-weight: bold;
        font-size: 9pt;
        margin-bottom: 8px;
        border-radius: 4px;
    }
    .pu-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 8.5pt;
        margin-bottom: 16px;
    }
    .pu-table th, .pu-table td {
        border: 1px solid #334155;
        padding: 5px 6px;
    }
    .pu-table th {
        background-color: #f1f5f9;
        text-align: center;
        font-weight: 700;
        text-transform: uppercase;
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
            padding: 10mm !important;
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
        let currentMode = @json($mode ?? '1'); // '1' = ruang, '2' = kelas

        const btnByRuang = document.getElementById('btn-by-ruang');
        const btnByKelas = document.getElementById('btn-by-kelas');
        const filterRuangCol = document.getElementById('filter-ruang-col');
        const filterKelasCol = document.getElementById('filter-kelas-col');
        const selectRuang = document.getElementById('select-ruang');
        const selectKelas = document.getElementById('select-kelas');
        const selectJadwal = document.getElementById('select-jadwal');
        const btnPrint = document.getElementById('btn-print');
        const previewContainer = document.getElementById('print-preview');
        const previewStatus = document.getElementById('preview-status');

        const logoKiri = @json($app->urlBerkas('logo_left') ?? asset('assets/img/logo.png'));
        const logoKanan = @json($app->urlBerkas('logo_right') ?? asset('assets/img/logo.png'));
        const namaSekolah = @json($app->namaSekolah());
        const alamatSekolah = @json($app->address ?? 'Jalan Pendidikan No. 1');
        const kota = @json($app->city ?? $app->district ?? 'Kota');
        const npsn = @json($app->npsn ?? '-');

        function setMode(mode) {
            currentMode = mode;
            if (mode === '1') {
                btnByRuang.classList.add('btn-primary', 'active');
                btnByRuang.classList.remove('btn-outline-primary');
                btnByKelas.classList.remove('btn-primary', 'active');
                btnByKelas.classList.add('btn-outline-primary');

                filterRuangCol.classList.remove('d-none');
                filterKelasCol.classList.add('d-none');
                selectKelas.value = '';
            } else {
                btnByKelas.classList.add('btn-primary', 'active');
                btnByKelas.classList.remove('btn-outline-primary');
                btnByRuang.classList.remove('btn-primary', 'active');
                btnByRuang.classList.add('btn-outline-primary');

                filterKelasCol.classList.remove('d-none');
                filterRuangCol.classList.add('d-none');
                selectRuang.value = '';
            }
            triggerLoad();
        }

        btnByRuang.addEventListener('click', () => setMode('1'));
        btnByKelas.addEventListener('click', () => setMode('2'));

        [selectRuang, selectKelas, selectJadwal].forEach(el => {
            el.addEventListener('change', triggerLoad);
        });

        // Trigger initial load if room or class exists
        triggerLoad();

        function triggerLoad() {
            const params = {};
            if (currentMode === '1') {
                if (selectRuang.value) params.room_id = selectRuang.value;
            } else {
                if (selectKelas.value) params.kelas_id = selectKelas.value;
            }
            loadStudents(params);
        }

        function loadStudents(params) {
            previewStatus.textContent = 'Memuat nominasi...';
            previewContainer.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="small text-muted mt-2">Menyiapkan daftar peserta...</div></div>';

            const url = new URL('{{ route("cbt.admin.cetak.siswa_data") }}', window.location.origin);
            Object.keys(params).forEach(k => { if (params[k]) url.searchParams.append(k, params[k]); });

            fetch(url)
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data && res.data.siswa) {
                        renderNominasi(res.data.siswa);
                        btnPrint.disabled = false;
                        previewStatus.textContent = `${res.data.siswa.length} peserta tercatat`;
                    }
                })
                .catch(err => {
                    console.error('Error fetching nominasi:', err);
                    previewContainer.innerHTML = '<div class="alert alert-danger m-4 text-center">Gagal memuat nominasi peserta.</div>';
                    btnPrint.disabled = true;
                });
        }

        function escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, function(m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
            });
        }

        function renderNominasi(students) {
            let tableRows = '';
            students.forEach((s, idx) => {
                tableRows += `
                    <tr>
                        <td class="text-center">${idx + 1}</td>
                        <td class="text-center font-mono">${escapeHtml(s.nomor_peserta)}</td>
                        <td class="text-center font-mono">${escapeHtml(s.nis || '-')}</td>
                        <td class="text-center font-mono">${escapeHtml(s.nisn || '-')}</td>
                        <td><strong>${escapeHtml(s.nama)}</strong></td>
                        <td class="text-center">${escapeHtml(s.nama_kelas)}</td>
                        <td class="text-center">${escapeHtml(s.ruang_kelas)}</td>
                        <td class="text-center">${escapeHtml(s.sesi_kelas)}</td>
                        <td class="text-center font-mono fw-bold">${escapeHtml(s.nomor_meja || '-')}</td>
                    </tr>
                `;
            });

            if (students.length === 0) {
                tableRows = '<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada peserta ditemukan untuk filter ini.</td></tr>';
            }

            const labelGroup = currentMode === '1'
                ? (selectRuang.options[selectRuang.selectedIndex].text)
                : (selectKelas.options[selectKelas.selectedIndex].text);

            const html = `
                <table class="pu-header-table">
                    <tr>
                        <td style="width: 15%; text-align: center;">
                            <img src="${logoKiri}" class="pu-logo" onerror="this.style.visibility='hidden'">
                        </td>
                        <td style="width: 70%; text-align: center;">
                            <h4 class="pu-school-name">${escapeHtml(namaSekolah)}</h4>
                            <p class="pu-school-addr">${escapeHtml(alamatSekolah)} · NPSN: ${escapeHtml(npsn)}</p>
                        </td>
                        <td style="width: 15%; text-align: center;">
                            <img src="${logoKanan}" class="pu-logo" onerror="this.style.visibility='hidden'">
                        </td>
                    </tr>
                </table>

                <div class="pu-title">DAFTAR NOMINASI PESERTA UJIAN ASESMEN</div>
                <div class="text-center mb-3">
                    <span class="pu-group-badge"><i class="bi bi-tag-fill me-1"></i> Cakupan: ${escapeHtml(labelGroup)}</span>
                </div>

                <table class="pu-table">
                    <thead>
                        <tr>
                            <th style="width: 35px;">No</th>
                            <th style="width: 110px;">No. Peserta</th>
                            <th style="width: 75px;">NIS</th>
                            <th style="width: 85px;">NISN</th>
                            <th>Nama Lengkap Peserta</th>
                            <th style="width: 75px;">Kelas</th>
                            <th style="width: 75px;">Ruang</th>
                            <th style="width: 65px;">Sesi</th>
                            <th style="width: 50px;">Meja</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${tableRows}
                    </tbody>
                </table>

                <table style="width: 100%; margin-top: 30px; font-size: 9.5pt;">
                    <tr>
                        <td style="width: 60%;">
                            <div>Total Terdaftar: <strong>${students.length}</strong> peserta</div>
                        </td>
                        <td style="width: 40%; text-align: center;">
                            <div>${escapeHtml(kota)}, ${new Date().toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'})}</div>
                            <div style="font-weight: bold; margin-top: 2px;">Ketua Panitia Ujian,</div>
                            <div style="height: 55px;"></div>
                            <div style="font-weight: bold; text-decoration: underline;">................................................</div>
                            <div style="font-size: 8pt; color: #475569;">NIP. ........................................</div>
                        </td>
                    </tr>
                </table>
            `;

            previewContainer.innerHTML = html;
        }

        btnPrint.addEventListener('click', function () {
            window.print();
        });
    });
</script>
@endsection
