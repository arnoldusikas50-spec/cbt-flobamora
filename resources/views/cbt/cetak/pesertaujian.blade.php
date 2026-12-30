@extends('layouts.cbt_admin')

@section('title', 'Cetak Daftar Nominasi Peserta Ujian')
@section('page-title', 'Cetak Data Peserta Ujian')
@section('page-icon', 'ri-group-fill')
@section('page-subtitle', 'Generate dan cetak daftar nominasi peserta ujian CBT per ruang/sesi atau per kelas')

@section('content')
@include('cbt.cetak._font_bookman')
<div x-data="{
    mode: '{{ $mode ?? '1' }}',
    setMode(m) {
        this.mode = m;
        window.triggerPesertaMode(m);
    }
}" class="space-y-4">
    {{-- Filter Card --}}
    <div class="no-print rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-filter-3-line text-primary-600"></i>Filter Data Nominasi Peserta
            </h5>
            <div class="flex items-center gap-2">
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 shadow-xs" role="group">
                    <button type="button" @click="setMode('1')"
                            :class="mode === '1' ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1 text-xs font-semibold transition">
                        <i class="ri ri-door-open-line"></i> By Ruang
                    </button>
                    <button type="button" @click="setMode('2')"
                            :class="mode === '2' ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1 text-xs font-semibold transition">
                        <i class="ri ri-stack-line"></i> By Kelas
                    </button>
                </div>
                <button type="button" id="btn-print" disabled
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                    <i class="ri ri-printer-fill"></i> Cetak Dokumen
                </button>
                <a href="{{ route('cbt.admin.cetak') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 no-underline">
                    <i class="ri ri-arrow-left-line"></i> Kembali
                </a>
            </div>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div x-show="mode === '1'" id="filter-ruang-col">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Filter Ruang Ujian</label>
                    <select id="select-ruang"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Semua Ruang —</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="mode === '2'" id="filter-kelas-col">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Filter Kelas</label>
                    <select id="select-kelas"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Semua Kelas —</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Jadwal Ujian (Opsional)</label>
                    <select id="select-jadwal"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Semua Jadwal / Umum —</option>
                        @foreach ($schedules as $sch)
                            <option value="{{ $sch->id }}"
                                    data-scope='@json(array_values(array_map("intval", array_filter((array) ($sch->questionBank?->classrooms_scope ?? [])))))'>
                                {{ $sch->title }} ({{ $sch->questionBank?->subject?->name ?? 'Mapel' }})
                            </option>
                        @endforeach
                    </select>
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
                        <h6 class="font-bold text-slate-700">Pilih Ruang atau Kelas Ujian</h6>
                        <p class="mb-0 text-sm text-slate-400">Daftar nominasi peserta ujian lengkap akan otomatis dirender di lembar ini.</p>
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
        .pu-table thead {
            display: table-header-group;
        }
        .pu-table tr {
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
        let currentMode = @json($mode ?? '1'); // '1' = ruang, '2' = kelas

        const selectRuang = document.getElementById('select-ruang');
        const selectKelas = document.getElementById('select-kelas');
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

        window.triggerPesertaMode = function (mode) {
            currentMode = mode;
            if (mode === '1') {
                selectKelas.value = '';
            } else {
                selectRuang.value = '';
            }
            triggerLoad();
        };

        [selectRuang, selectKelas, selectJadwal].forEach(el => {
            el.addEventListener('change', triggerLoad);
        });

        // Trigger initial load if room or class exists
        triggerLoad();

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

        function triggerLoad() {
            syncClassOptionsBySchedule();

            const params = {};
            if (selectJadwal.value) params.schedule_id = selectJadwal.value;
            if (currentMode === '1') {
                if (selectRuang.value) params.room_id = selectRuang.value;
            } else {
                if (selectKelas.value) params.kelas_id = selectKelas.value;
            }
            loadStudents(params);
        }

        function loadStudents(params) {
            previewStatus.textContent = 'Memuat nominasi...';
            previewContainer.innerHTML = '<div class="flex flex-col items-center justify-center py-10 text-slate-400"><svg class="animate-spin h-8 w-8 text-primary-600 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg><div class="text-sm">Menyiapkan daftar peserta...</div></div>';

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
                    previewContainer.innerHTML = '<div class="m-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm px-4 py-3 text-center">Gagal memuat nominasi peserta.</div>';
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
                        <td class="text-center font-mono">${escapeHtml(s.nisn || '-')}</td>
                        <td><strong>${escapeHtml(s.nama)}</strong></td>
                        <td class="text-center">${escapeHtml(s.nama_kelas)}</td>
                        <td class="text-center">${escapeHtml(s.ruang_kelas)}</td>
                        <td class="text-center">${escapeHtml(s.sesi_kelas)}</td>
                        <td class="text-center font-mono font-bold">${escapeHtml(s.nomor_meja || '-')}</td>
                    </tr>
                `;
            });

            if (students.length === 0) {
                tableRows = '<tr><td colspan="7" class="text-center py-4 text-muted">Belum ada peserta ditemukan untuk filter ini.</td></tr>';
            }

            const labelGroup = currentMode === '1'
                ? (selectRuang.options[selectRuang.selectedIndex].text)
                : (selectKelas.options[selectKelas.selectedIndex].text);

            const headerHtml = kopSekolah
                ? `<div style="width:100%;margin-bottom:8px;"><img src="${escapeHtml(kopSekolah)}" style="display:block;width:100%;height:auto;max-height:180px;object-fit:contain;" onerror="this.style.visibility='hidden'"></div>`
                : `<table class="pu-header-table">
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
                </table>`;

            const html = `
                ${headerHtml}

                <div class="pu-title">DAFTAR NOMINASI PESERTA UJIAN ASESMEN</div>
                <div class="text-center mb-3">
                    <span class="pu-group-badge"><i class="ri ri-price-tag-3-fill me-1"></i> Cakupan: ${escapeHtml(labelGroup)}</span>
                </div>

                <table class="pu-table">
                    <thead>
                        <tr>
                            <th style="width: 35px;">No</th>
                            <th style="width: 100px;">NISN</th>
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
