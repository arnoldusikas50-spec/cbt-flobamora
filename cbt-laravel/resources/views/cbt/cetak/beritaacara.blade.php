@extends('layouts.cbt_admin')

@section('title', 'Cetak Berita Acara Pelaksanaan Ujian')
@section('page-title', 'Cetak Berita Acara')
@section('page-icon', 'bi-file-earmark-text-fill')
@section('page-subtitle', 'Generate dan cetak dokumen resmi berita acara pelaksanaan sesi ujian CBT')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.admin.cetak') }}">Cetak</a></li>
    <li class="breadcrumb-item active">Berita Acara</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    <!-- Filter Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark d-flex align-items-center">
                <i class="bi bi-funnel text-primary me-2"></i>Filter Berita Acara Pelaksanaan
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
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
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
                        <i class="bi bi-printer-fill me-1"></i> Cetak Berita Acara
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
                        <p class="small text-muted mb-0">Format resmi berita acara pelaksanaan sesi ujian akan otomatis dirender di lembar ini.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
    /* Styling Berita Acara CI4 Parity */
    .ba-header-table {
        width: 100%;
        border-bottom: 2px solid #000;
        padding-bottom: 8px;
        margin-bottom: 15px;
    }
    .ba-logo {
        width: 70px;
        height: 70px;
        object-fit: contain;
    }
    .ba-school-name {
        font-size: 14pt;
        font-weight: 800;
        text-transform: uppercase;
        margin: 0;
        line-height: 1.2;
    }
    .ba-school-addr {
        font-size: 8.5pt;
        color: #334155;
        margin: 2px 0 0 0;
    }
    .ba-title {
        font-size: 13pt;
        font-weight: 800;
        text-align: center;
        text-transform: uppercase;
        margin: 14px 0 12px 0;
        letter-spacing: 0.5px;
    }
    .ba-narrative {
        font-size: 9.5pt;
        line-height: 1.6;
        text-align: justify;
        margin-bottom: 12px;
    }
    .ba-table {
        width: 100%;
        font-size: 9pt;
        margin-bottom: 12px;
    }
    .ba-table td {
        padding: 3px 4px;
        vertical-align: top;
    }
    .ba-box-catatan {
        border: 1px solid #334155;
        border-radius: 4px;
        padding: 8px 10px;
        font-size: 9pt;
        min-height: 50px;
        margin: 8px 0 16px 0;
        background: #f8fafc;
    }
    .ba-footer-table {
        width: 100%;
        font-size: 9.5pt;
        margin-top: 25px;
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
            padding: 12mm !important;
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

            loadBerita(params);
        }

        function resetPreview() {
            previewContainer.innerHTML = `
                <div class="text-center text-muted py-5 my-5">
                    <i class="bi bi-arrow-up-circle text-4xl text-primary d-block mb-3"></i>
                    <h6 class="fw-bold text-dark">Pilih Jadwal Ujian dan Ruang/Kelas</h6>
                    <p class="small text-muted mb-0">Format resmi berita acara pelaksanaan sesi ujian akan otomatis dirender di lembar ini.</p>
                </div>
            `;
            btnPrint.disabled = true;
            previewStatus.textContent = 'Menunggu pilihan filter';
        }

        function loadBerita(params) {
            previewStatus.textContent = 'Memuat berita acara...';
            previewContainer.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="small text-muted mt-2">Menyiapkan berita acara...</div></div>';

            const url = new URL('{{ route("cbt.admin.cetak.berita_data") }}', window.location.origin);
            Object.keys(params).forEach(k => { if (params[k]) url.searchParams.append(k, params[k]); });

            fetch(url)
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        renderBerita(res.data);
                        btnPrint.disabled = false;
                        previewStatus.textContent = 'Berita acara siap dicetak';
                    }
                })
                .catch(err => {
                    console.error('Error fetching berita:', err);
                    previewContainer.innerHTML = '<div class="alert alert-danger m-4 text-center">Gagal memuat berita acara. Silahkan periksa filter Anda.</div>';
                    btnPrint.disabled = true;
                });
        }

        function escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, function(m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
            });
        }

        function renderBerita(data) {
            const sch = data.schedule || {};

            const html = `
                <table class="ba-header-table">
                    <tr>
                        <td style="width: 15%; text-align: center;">
                            <img src="${logoKiri}" class="ba-logo" onerror="this.style.visibility='hidden'">
                        </td>
                        <td style="width: 70%; text-align: center;">
                            <h4 class="ba-school-name">${escapeHtml(namaSekolah)}</h4>
                            <p class="ba-school-addr">${escapeHtml(alamatSekolah)} · NPSN: ${escapeHtml(npsn)}</p>
                        </td>
                        <td style="width: 15%; text-align: center;">
                            <img src="${logoKanan}" class="ba-logo" onerror="this.style.visibility='hidden'">
                        </td>
                    </tr>
                </table>

                <div class="ba-title">BERITA ACARA PELAKSANAAN UJIAN ASESMEN</div>

                <div class="ba-narrative">
                    Pada hari ini <strong>${escapeHtml(sch.day || 'Senin')}</strong> tanggal <strong>${escapeHtml(sch.date || now())}</strong>, di <strong>${escapeHtml(namaSekolah)}</strong> telah diselenggarakan pelaksanaan ujian Asesmen Berbasis Komputer (CBT) dengan rincian sebagai berikut:
                </div>

                <table class="ba-table">
                    <tr>
                        <td style="width: 30%;">1. Mata Pelajaran</td>
                        <td style="width: 3%;">:</td>
                        <td><strong>${escapeHtml(sch.subject || sch.title || '-')}</strong></td>
                    </tr>
                    <tr>
                        <td>2. Ruang Ujian / Sesi</td>
                        <td>:</td>
                        <td>${escapeHtml(data.room)} / ${escapeHtml(data.session)}</td>
                    </tr>
                    <tr>
                        <td>3. Waktu Pelaksanaan</td>
                        <td>:</td>
                        <td>Pukul ${escapeHtml(sch.start_time || '08:00')} s/d ${escapeHtml(sch.end_time || '10:00')} WIB</td>
                    </tr>
                    <tr>
                        <td>4. Jumlah Peserta Terdaftar</td>
                        <td>:</td>
                        <td><strong>${data.total_registered}</strong> orang</td>
                    </tr>
                    <tr>
                        <td>5. Jumlah Peserta Hadir</td>
                        <td>:</td>
                        <td><strong>${data.total_present}</strong> orang</td>
                    </tr>
                    <tr>
                        <td>6. Jumlah Peserta Tidak Hadir</td>
                        <td>:</td>
                        <td><strong>${data.total_absent}</strong> orang</td>
                    </tr>
                    <tr>
                        <td>7. Nomor Peserta Tidak Hadir</td>
                        <td>:</td>
                        <td>${data.absent_students && data.absent_students.length > 0 ? data.absent_students.join(', ') : '— Tidak ada —'}</td>
                    </tr>
                </table>

                <div style="font-size: 9pt; font-weight: bold; margin-top: 10px;">Catatan Pelaksanaan Ujian:</div>
                <div class="ba-box-catatan">
                    Pelaksanaan asesmen berlangsung secara tertib, aman, lancar, dan seluruh sistem ujian berbasis komputer beroperasi normal tanpa kendala teknis berarti.
                </div>

                <div class="ba-narrative">
                    Demikian Berita Acara ini dibuat dengan sebenar-benarnya untuk dipergunakan sebagaimana mestinya.
                </div>

                <table class="ba-footer-table">
                    <tr>
                        <td style="width: 50%; text-align: center;">
                            <div>Mengetahui,</div>
                            <div style="font-weight: bold;">Proktor Ujian</div>
                            <div style="height: 55px;"></div>
                            <div style="font-weight: bold; text-decoration: underline;">${escapeHtml(data.proctor_name)}</div>
                            <div style="font-size: 8pt; color: #475569;">NIP. ${escapeHtml(data.proctor_nip)}</div>
                        </td>
                        <td style="width: 50%; text-align: center;">
                            <div>${escapeHtml(kota)}, ${escapeHtml(sch.date || '')}</div>
                            <div style="font-weight: bold;">Pengawas Ruang</div>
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
