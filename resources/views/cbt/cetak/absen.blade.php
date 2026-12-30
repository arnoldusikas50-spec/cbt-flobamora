@extends('layouts.cbt_admin')

@section('title', 'Cetak Daftar Hadir Peserta')
@section('page-title', 'Cetak Daftar Hadir')
@section('page-icon', 'ri-checkbox-multiple-line')
@section('page-subtitle', 'Generate dan cetak lembar daftar hadir / presensi peserta ujian CBT fisik per ruang & sesi')

@section('content')
@include('cbt.cetak._font_bookman')
<div id="absen-filter-root" x-data="{
    printBy: 'ruang',
    filterRuangVisible: true,
    filterKelasVisible: false,
    switchTo(mode) {
        this.printBy = mode;
        this.filterRuangVisible = (mode === 'ruang');
        this.filterKelasVisible = (mode === 'kelas');
        if (mode === 'ruang') document.getElementById('select-kelas').value = '';
        else document.getElementById('select-ruang').value = '';
        window.triggerAbsenLoad();
    }
}" class="space-y-4">
    {{-- Filter Card --}}
    <div class="no-print rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-filter-3-line text-primary-600"></i>Filter Presensi Harian Ujian
            </h5>
            <a href="{{ route('cbt.admin.cetak') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 no-underline">
                <i class="ri ri-arrow-left-line"></i> Kembali ke Pusat Cetak
            </a>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                {{-- Toggle By Ruang / By Kelas --}}
                <div class="col-span-full flex justify-center">
                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1 shadow-xs" role="group">
                        <button type="button"
                                @click="switchTo('ruang')"
                                :class="printBy === 'ruang'
                                    ? 'bg-primary-600 text-white shadow-sm'
                                    : 'text-slate-600 hover:bg-slate-100'"
                                class="inline-flex items-center gap-1.5 rounded-md px-4 py-1.5 text-sm font-semibold transition">
                            <i class="ri ri-door-open-line"></i> By Ruang
                        </button>
                        <button type="button"
                                @click="switchTo('kelas')"
                                :class="printBy === 'kelas'
                                    ? 'bg-primary-600 text-white shadow-sm'
                                    : 'text-slate-600 hover:bg-slate-100'"
                                class="inline-flex items-center gap-1.5 rounded-md px-4 py-1.5 text-sm font-semibold transition">
                            <i class="ri ri-stack-line"></i> By Kelas
                        </button>
                    </div>
                </div>

                <div x-show="filterRuangVisible" class="lg:col-span-1" id="filter-ruang-col">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Ruang Ujian</label>
                    <select id="select-ruang" @change="window.triggerAbsenLoad()"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Semua Ruang —</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="filterKelasVisible" class="lg:col-span-1" id="filter-kelas-col">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Kelas</label>
                    <select id="select-kelas" @change="window.triggerAbsenLoad()"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Semua Kelas —</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-1">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Sesi Ujian</label>
                    <select id="select-sesi" @change="window.triggerAbsenLoad()"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Semua Sesi —</option>
                        @foreach ($sessions as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->start_time }} - {{ $s->end_time }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Jadwal / Mata Pelajaran</label>
                    <select id="select-jadwal" @change="window.triggerAbsenLoad()"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Pilih Jadwal Ujian —</option>
                        @foreach ($schedules as $sch)
                            <option value="{{ $sch->id }}"
                                    data-scope='@json(array_values(array_map("intval", array_filter((array) ($sch->questionBank?->classrooms_scope ?? [])))))'>
                                {{ $sch->title }} ({{ $sch->questionBank?->subject?->name ?? 'Mapel' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end lg:col-span-1">
                    <button type="button" id="btn-print" disabled
                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <i class="ri ri-printer-fill"></i> Cetak Presensi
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
                <div id="print-preview" class="bg-white p-5 shadow-md" style="width: 210mm; min-height: 297mm; box-sizing: border-box;">
                    <div class="my-5 py-5 text-center text-slate-400">
                        <i class="ri ri-arrow-up-circle-line mb-3 block animate-bounce text-4xl text-primary-600"></i>
                        <h6 class="font-bold text-slate-700">Pilih Jadwal Ujian dan Ruang/Kelas</h6>
                        <p class="mb-0 text-sm text-slate-400">Daftar presensi fisik dengan kolom tanda tangan peserta akan otomatis dirender di sini.</p>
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
        width: 100px;
        height: 36px;
        font-size: 8pt;
        color: #334155;
        vertical-align: top;
        padding: 4px 8px !important;
    }
    .dh-ttd-left {
        border-right: none !important;
    }
    .dh-ttd-right {
        border-left: none !important;
    }
    .dh-footer-table {
        width: 100%;
        font-size: 9pt;
        margin-top: 15px;
    }

    /* Print Styles */
    @media print {
        @page {
            size: A4 portrait;
            margin: 10mm;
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
        .dh-grid-table thead {
            display: table-header-group;
        }
        .dh-grid-table tr, .dh-footer-table {
            break-inside: avoid;
            page-break-inside: avoid;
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
        const selectRuang = document.getElementById('select-ruang');
        const selectKelas = document.getElementById('select-kelas');
        const selectSesi = document.getElementById('select-sesi');
        const selectJadwal = document.getElementById('select-jadwal');
        const btnPrint = document.getElementById('btn-print');
        const previewContainer = document.getElementById('print-preview');
        const previewStatus = document.getElementById('preview-status');

        const logoKiri = @json($app->urlBerkas('logo_left') ?? asset('assets/img/logo.png'));
        const logoKanan = @json($app->urlBerkas('logo_right') ?? asset('assets/img/logo.png'));
        const kopSekolah = @json($app->urlBerkas('school_header'));
        const namaSekolah = @json($app->namaSekolah());
        const alamatSekolah = @json($app->address ?? 'Jalan Pendidikan No. 1');
        const kota = @json($app->city ?? $app->district ?? 'Kota');
        const npsn = @json($app->npsn ?? '-');

        function getPrintBy() {
            const alpineRoot = document.getElementById('absen-filter-root');
            return alpineRoot && window.Alpine ? Alpine.$data(alpineRoot).printBy : 'ruang';
        }

        function syncClassOptionsBySchedule() {
            const selectedOpt = selectJadwal.options[selectJadwal.selectedIndex];
            let scope = [];
            try {
                scope = selectedOpt && selectedOpt.dataset.scope ? JSON.parse(selectedOpt.dataset.scope) : [];
            } catch (e) {
                scope = [];
            }

            const hasScope = Array.isArray(scope) && scope.length > 0;
            const scopeSet = new Set(scope.map(String));

            Array.from(selectKelas.options).forEach(opt => {
                if (!opt.value) {
                    opt.hidden = false;
                    opt.disabled = false;
                    return;
                }
                const allowed = !hasScope || scopeSet.has(String(opt.value));
                opt.hidden = !allowed;
                opt.disabled = !allowed;
            });

            if (hasScope && selectKelas.value && !scopeSet.has(String(selectKelas.value))) {
                selectKelas.value = '';
            }
        }

        // Fungsi dipanggil dari Alpine x-data (switchTo & @change)
        window.triggerAbsenLoad = function () {
            syncClassOptionsBySchedule();

            const jadwalId = selectJadwal.value;
            const printBy = getPrintBy();
            const roomId = printBy === 'ruang' ? selectRuang.value : '';
            const kelasId = printBy === 'kelas' ? selectKelas.value : '';
            const sessionId = selectSesi.value;

            if (!jadwalId && !roomId && !kelasId && !sessionId) {
                resetPreview();
                return;
            }

            const params = { schedule_id: jadwalId, session_id: sessionId };
            if (roomId) params.room_id = roomId;
            if (kelasId) params.kelas_id = kelasId;
            loadAbsen(params);
        };

        function resetPreview() {
            previewContainer.innerHTML = `
                <div class="my-5 py-5 text-center text-slate-400">
                    <i class="ri ri-arrow-up-circle-line mb-3 block animate-bounce text-4xl text-primary-600"></i>
                    <h6 class="font-bold text-slate-700">Pilih Jadwal Ujian dan Ruang/Kelas</h6>
                    <p class="mb-0 text-sm text-slate-400">Daftar presensi fisik dengan kolom tanda tangan peserta akan otomatis dirender di sini.</p>
                </div>
            `;
            btnPrint.disabled = true;
            previewStatus.textContent = 'Menunggu pilihan filter';
        }

        function loadAbsen(params) {
            previewStatus.textContent = 'Memuat daftar hadir...';
            previewContainer.innerHTML = '<div class="flex flex-col items-center justify-center py-10 text-slate-400"><svg class="animate-spin h-8 w-8 text-primary-600 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg><div class="text-sm">Menyiapkan lembar presensi...</div></div>';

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
                    previewContainer.innerHTML = '<div class="m-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm px-4 py-3 text-center">Gagal memuat presensi. Silahkan periksa filter Anda.</div>';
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
                        <td class="text-center font-mono">${escapeHtml(s.nisn || '-')}</td>
                        <td><strong>${escapeHtml(s.nama)}</strong></td>
                        <td class="text-center">${escapeHtml(s.kelas)}</td>
                        <td class="dh-ttd-col dh-ttd-left">${isOdd ? (idx + 1) + '.' : ''}</td>
                        <td class="dh-ttd-col dh-ttd-right">${!isOdd ? (idx + 1) + '.' : ''}</td>
                    </tr>
                `;
            });

            if (students.length === 0) {
                tableRows = '<tr><td colspan="6" class="text-center py-4 text-muted">Belum ada peserta teralokasi pada sesi/ruang ini.</td></tr>';
            }

            const p1 = proctors[0] || { nama: '....................................', nip: '-' };
            const p2 = proctors[1] || { nama: '....................................', nip: '-' };

            const headerHtml = kopSekolah
                ? `<div style="width:100%;margin-bottom:8px;"><img src="${escapeHtml(kopSekolah)}" style="display:block;width:100%;height:auto;max-height:180px;object-fit:contain;" onerror="this.style.visibility='hidden'"></div>`
                : `<table class="dh-header-table">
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
                </table>`;

            const html = `
                ${headerHtml}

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
                        <td style="font-weight: bold;">${data.classroom ? 'Kelas / Sesi' : 'Ruang / Sesi'}</td>
                        <td>:</td>
                        <td>${escapeHtml(data.classroom ? data.classroom : data.room)} / ${escapeHtml(data.session)}</td>
                        <td style="font-weight: bold;">Waktu Ujian</td>
                        <td>:</td>
                        <td>${escapeHtml(sch.start_time || '08:00')} - ${escapeHtml(sch.end_time || '10:00')} {{ zona_waktu_id() }}</td>
                    </tr>
                </table>

                <table class="dh-grid-table">
                    <thead>
                        <tr>
                            <th style="width: 35px;">No</th>
                            <th style="width: 100px;">NISN</th>
                            <th>Nama Lengkap Peserta</th>
                            <th style="width: 75px;">Kelas</th>
                            <th colspan="2" style="width: 200px;">Tanda Tangan</th>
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
