@extends('layouts.cbt_admin')

@section('title', 'Cetak Daftar Hadir Peserta')
@section('page-title', 'Cetak Daftar Hadir')
@section('page-icon', 'bi-card-checklist')
@section('page-subtitle', 'Generate dan cetak lembar daftar hadir / presensi peserta ujian CBT fisik per ruang & sesi')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.admin.cetak') }}">Cetak</a></li>
    <li class="breadcrumb-item active">Daftar Hadir</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    <!-- Filter Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark d-flex align-items-center">
                <i class="bi bi-funnel text-primary me-2"></i>Filter Presensi Harian Ujian
            </h5>
            <a href="{{ route('cbt.admin.cetak') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Pusat Cetak
            </a>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12 text-center mb-2">
                    <div class="btn-group shadow-sm" role="group" id="selector">
                        <button type="button" class="btn btn-primary active px-4" id="btn-by-ruang">
                            <i class="bi bi-door-open me-1"></i> By Ruang
                        </button>
                        <button type="button" class="btn btn-outline-primary px-4" id="btn-by-kelas">
                            <i class="bi bi-collection me-1"></i> By Kelas
                        </button>
                    </div>
                </div>

                <div class="col-md-3" id="filter-ruang-col">
                    <label class="form-label fw-bold small text-muted">Ruang Ujian</label>
                    <select id="select-ruang" class="form-select border-primary shadow-sm">
                        <option value="">— Semua Ruang —</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3 d-none" id="filter-kelas-col">
                    <label class="form-label fw-bold small text-muted">Kelas</label>
                    <select id="select-kelas" class="form-select border-primary shadow-sm">
                        <option value="">— Semua Kelas —</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold small text-muted">Sesi Ujian</label>
                    <select id="select-sesi" class="form-select border-primary shadow-sm">
                        <option value="">— Semua Sesi —</option>
                        @foreach ($sessions as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->start_time }} - {{ $s->end_time }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold small text-muted">Jadwal / Mata Pelajaran</label>
                    <select id="select-jadwal" class="form-select border-primary shadow-sm">
                        <option value="">— Pilih Jadwal Ujian —</option>
                        @foreach ($schedules as $sch)
                            <option value="{{ $sch->id }}">
                                {{ $sch->title }} ({{ $sch->questionBank?->subject?->name ?? 'Mapel' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 d-flex items-end">
                    <button type="button" class="btn btn-success w-100 shadow fw-bold text-white py-2" id="btn-print" disabled>
                        <i class="bi bi-printer-fill me-1"></i> Cetak Presensi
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
                <div id="print-preview" class="bg-white shadow p-5" style="width: 210mm; min-height: 297mm; box-sizing: border-box;">
                    <div class="text-center text-muted py-5 my-5">
                        <i class="bi bi-arrow-up-circle text-4xl text-primary d-block mb-3 animate-bounce"></i>
                        <h6 class="fw-bold text-dark">Pilih Jadwal Ujian dan Ruang/Kelas</h6>
                        <p class="small text-muted mb-0">Daftar presensi fisik dengan kolom tanda tangan peserta akan otomatis dirender di sini.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
    /* Styling Daftar Hadir CI4 Parity */
    .dh-header-table {
        width: 100%;
        border-bottom: 2px solid #000;
        padding-bottom: 8px;
        margin-bottom: 12px;
    }
    .dh-logo {
        width: 70px;
        height: 70px;
        object-fit: contain;
    }
    .dh-school-name {
        font-size: 14pt;
        font-weight: 800;
        text-transform: uppercase;
        margin: 0;
        line-height: 1.2;
    }
    .dh-school-addr {
        font-size: 8pt;
        color: #334155;
        margin: 2px 0 0 0;
    }
    .dh-title {
        font-size: 13pt;
        font-weight: 800;
        text-align: center;
        text-transform: uppercase;
        margin: 12px 0 10px 0;
        letter-spacing: 0.5px;
    }
    .dh-meta-table {
        width: 100%;
        font-size: 9pt;
        margin-bottom: 12px;
    }
    .dh-meta-table td {
        padding: 2px 4px;
    }
    .dh-grid-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 8.5pt;
        margin-bottom: 16px;
    }
    .dh-grid-table th, .dh-grid-table td {
        border: 1px solid #000;
        padding: 5px 6px;
    }
    .dh-grid-table th {
        background-color: #f1f5f9;
        text-align: center;
        font-weight: 700;
        text-transform: uppercase;
    }
    .dh-ttd-col {
        width: 90px;
        height: 32px;
        font-size: 7.5pt;
        color: #475569;
        vertical-align: top;
    }
    .dh-footer-table {
        width: 100%;
        font-size: 9pt;
        margin-top: 15px;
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
        let printBy = 'ruang';

        const btnByRuang = document.getElementById('btn-by-ruang');
        const btnByKelas = document.getElementById('btn-by-kelas');
        const filterRuangCol = document.getElementById('filter-ruang-col');
        const filterKelasCol = document.getElementById('filter-kelas-col');
        const selectRuang = document.getElementById('select-ruang');
        const selectKelas = document.getElementById('select-kelas');
        const selectSesi = document.getElementById('select-sesi');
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

        btnByRuang.addEventListener('click', function () {
            printBy = 'ruang';
            btnByRuang.classList.add('btn-primary', 'active');
            btnByRuang.classList.remove('btn-outline-primary');
            btnByKelas.classList.remove('btn-primary', 'active');
            btnByKelas.classList.add('btn-outline-primary');

            filterRuangCol.classList.remove('d-none');
            filterKelasCol.classList.add('d-none');
            selectKelas.value = '';
            triggerLoad();
        });

        btnByKelas.addEventListener('click', function () {
            printBy = 'kelas';
            btnByKelas.classList.add('btn-primary', 'active');
            btnByKelas.classList.remove('btn-outline-primary');
            btnByRuang.classList.remove('btn-primary', 'active');
            btnByRuang.classList.add('btn-outline-primary');

            filterKelasCol.classList.remove('d-none');
            filterRuangCol.classList.add('d-none');
            selectRuang.value = '';
            triggerLoad();
        });

        [selectRuang, selectKelas, selectSesi, selectJadwal].forEach(el => {
            el.addEventListener('change', triggerLoad);
        });

        function triggerLoad() {
            const jadwalId = selectJadwal.value;
            if (!jadwalId) {
                resetPreview();
                return;
            }

            const params = {
                schedule_id: jadwalId,
                session_id: selectSesi.value,
            };

            if (printBy === 'ruang' && selectRuang.value) {
                params.room_id = selectRuang.value;
            } else if (printBy === 'kelas' && selectKelas.value) {
                params.kelas_id = selectKelas.value;
            }

            loadAbsen(params);
        }

        function resetPreview() {
            previewContainer.innerHTML = `
                <div class="text-center text-muted py-5 my-5">
                    <i class="bi bi-arrow-up-circle text-4xl text-primary d-block mb-3"></i>
                    <h6 class="fw-bold text-dark">Pilih Jadwal Ujian dan Ruang/Kelas</h6>
                    <p class="small text-muted mb-0">Daftar presensi fisik dengan kolom tanda tangan peserta akan otomatis dirender di sini.</p>
                </div>
            `;
            btnPrint.disabled = true;
            previewStatus.textContent = 'Menunggu pilihan filter';
        }

        function loadAbsen(params) {
            previewStatus.textContent = 'Memuat daftar hadir...';
            previewContainer.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="small text-muted mt-2">Menyiapkan lembar presensi...</div></div>';

            const url = new URL('{{ route("cbt.admin.cetak.absen_data") }}', window.location.origin);
            Object.keys(params).forEach(k => { if (params[k]) url.searchParams.append(k, params[k]); });

            fetch(url)
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        renderAbsen(res.data);
                        btnPrint.disabled = false;
                        previewStatus.textContent = `${res.data.total} peserta tercatat`;
                    }
                })
                .catch(err => {
                    console.error('Error fetching absen:', err);
                    previewContainer.innerHTML = '<div class="alert alert-danger m-4 text-center">Gagal memuat presensi. Silahkan periksa filter Anda.</div>';
                    btnPrint.disabled = true;
                });
        }

        function escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, function(m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
            });
        }

        function renderAbsen(data) {
            const sch = data.schedule || {};
            const students = data.students || [];
            const proctors = data.proctors || [];

            let tableRows = '';
            students.forEach((s, idx) => {
                const isOdd = (idx % 2 === 0);
                tableRows += `
                    <tr>
                        <td class="text-center">${idx + 1}</td>
                        <td class="text-center font-mono">${escapeHtml(s.nomor_peserta)}</td>
                        <td class="text-center font-mono">${escapeHtml(s.nis || '-')}</td>
                        <td><strong>${escapeHtml(s.nama)}</strong></td>
                        <td class="text-center">${escapeHtml(s.kelas)}</td>
                        <td class="dh-ttd-col">${isOdd ? (idx + 1) + '. .........' : ''}</td>
                        <td class="dh-ttd-col">${!isOdd ? (idx + 1) + '. .........' : ''}</td>
                    </tr>
                `;
            });

            if (students.length === 0) {
                tableRows = '<tr><td colspan="7" class="text-center py-4 text-muted">Belum ada peserta teralokasi pada sesi/ruang ini.</td></tr>';
            }

            const p1 = proctors[0] || { nama: '....................................', nip: '-' };
            const p2 = proctors[1] || { nama: '....................................', nip: '-' };

            const html = `
                <table class="dh-header-table">
                    <tr>
                        <td style="width: 15%; text-align: center;">
                            <img src="${logoKiri}" class="dh-logo" onerror="this.style.visibility='hidden'">
                        </td>
                        <td style="width: 70%; text-align: center;">
                            <h4 class="dh-school-name">${escapeHtml(namaSekolah)}</h4>
                            <p class="dh-school-addr">${escapeHtml(alamatSekolah)} · NPSN: ${escapeHtml(npsn)}</p>
                        </td>
                        <td style="width: 15%; text-align: center;">
                            <img src="${logoKanan}" class="dh-logo" onerror="this.style.visibility='hidden'">
                        </td>
                    </tr>
                </table>

                <div class="dh-title">DAFTAR HADIR PESERTA UJIAN ASESMEN</div>

                <table class="dh-meta-table">
                    <tr>
                        <td style="width: 18%; font-weight: bold;">Mata Pelajaran</td>
                        <td style="width: 2%;">:</td>
                        <td style="width: 38%;">${escapeHtml(sch.subject || sch.title || '-')}</td>
                        <td style="width: 15%; font-weight: bold;">Hari, Tanggal</td>
                        <td style="width: 2%;">:</td>
                        <td style="width: 25%;">${escapeHtml(sch.date || '-')}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Ruang / Sesi</td>
                        <td>:</td>
                        <td>${escapeHtml(data.room)} / ${escapeHtml(data.session)}</td>
                        <td style="font-weight: bold;">Waktu Ujian</td>
                        <td>:</td>
                        <td>${escapeHtml(sch.start_time || '08:00')} - ${escapeHtml(sch.end_time || '10:00')} WIB</td>
                    </tr>
                </table>

                <table class="dh-grid-table">
                    <thead>
                        <tr>
                            <th style="width: 35px;">No</th>
                            <th style="width: 120px;">No. Peserta</th>
                            <th style="width: 90px;">NIS</th>
                            <th>Nama Lengkap Peserta</th>
                            <th style="width: 75px;">Kelas</th>
                            <th colspan="2" style="width: 180px;">Tanda Tangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${tableRows}
                    </tbody>
                </table>

                <div style="margin-top: 10px; font-size: 8.5pt;">
                    <strong>Rekapitulasi Kehadiran:</strong>
                    Jumlah Peserta: <u>${students.length}</u> orang &nbsp;|&nbsp;
                    Hadir: <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u> orang &nbsp;|&nbsp;
                    Tidak Hadir: <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u> orang
                </div>

                <table class="dh-footer-table">
                    <tr>
                        <td style="width: 50%; text-align: center;">
                            <div>Mengetahui,</div>
                            <div style="font-weight: bold;">Pengawas 1</div>
                            <div style="height: 50px;"></div>
                            <div style="font-weight: bold; text-decoration: underline;">${escapeHtml(p1.nama)}</div>
                            <div style="font-size: 8pt; color: #475569;">NIP. ${escapeHtml(p1.nip)}</div>
                        </td>
                        <td style="width: 50%; text-align: center;">
                            <div>${escapeHtml(kota)}, ${escapeHtml(sch.date || '')}</div>
                            <div style="font-weight: bold;">Pengawas 2 / Proktor</div>
                            <div style="height: 50px;"></div>
                            <div style="font-weight: bold; text-decoration: underline;">${escapeHtml(p2.nama)}</div>
                            <div style="font-size: 8pt; color: #475569;">NIP. ${escapeHtml(p2.nip)}</div>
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
