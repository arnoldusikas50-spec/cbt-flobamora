@extends('layouts.cbt_admin')

@section('title', 'Cetak Kartu Meja Peserta')
@section('page-title', 'Cetak Kartu Meja')
@section('page-icon', 'ri-user-line')
@section('page-subtitle', 'Generate dan cetak label meja ujian peserta CBT per kelas atau per ruang & sesi')

@section('content')
@include('cbt.cetak._font_bookman')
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
            if (val) window.triggerMejaLoad({ kelas_id: val });
            else window.resetMejaPreview();
        } else {
            document.getElementById('select-kelas').value = '';
            const val = document.getElementById('select-ruang').value;
            if (val) window.triggerMejaLoad({ room_id: val });
            else window.resetMejaPreview();
        }
    }
}" class="space-y-4">
    {{-- Filter Card --}}
    <div class="no-print rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-filter-3-line text-primary-600"></i>Filter &amp; Opsi Tampilan Meja
            </h5>
            <a href="{{ route('cbt.admin.cetak') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 no-underline">
                <i class="ri ri-arrow-left-line"></i> Kembali ke Pusat Cetak
            </a>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12 justify-center">
                <div class="md:col-span-12 flex justify-center mb-1">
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

                <div class="md:col-span-6 lg:col-span-5 md:col-start-1 lg:col-start-2">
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

                <div class="md:col-span-6 lg:col-span-5 flex flex-col justify-center border-t border-slate-200 pt-3 md:border-t-0 md:border-l md:pt-0 md:pl-6 space-y-2.5">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                        <input type="checkbox" id="toggle-qr" checked class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        <span><i class="ri ri-qr-code-line text-primary-600 mr-1"></i> Tampilkan QR Code</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                        <input type="checkbox" id="toggle-foto" checked class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        <span><i class="ri ri-user-line text-emerald-600 mr-1"></i> Tampilkan Foto Profil</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                        <input type="checkbox" id="toggle-kredensial" checked class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        <span><i class="ri ri-key-line text-amber-600 mr-1"></i> Tampilkan Username &amp; Password</span>
                    </label>
                </div>

                <div class="md:col-span-12 text-center mt-2 flex items-center justify-center gap-3">
                    <button type="button" id="btn-print" disabled
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <i class="ri ri-printer-fill text-lg"></i> Cetak Kartu Meja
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
                <div id="print-preview" class="bg-white shadow-md p-1" style="min-width: 210mm; min-height: 297mm; box-sizing: border-box;">
                    <div class="my-5 py-5 text-center text-slate-400">
                        <i class="ri ri-arrow-up-circle-line mb-3 block animate-bounce text-4xl text-primary-600"></i>
                        <h6 class="font-bold text-slate-700">Pilih Kelas atau Ruang Ujian</h6>
                        <p class="mb-0 text-sm text-slate-400">Kartu meja peserta akan dirender di lembar A4 ini siap untuk ditempel pada bangku ujian.</p>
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
    .km-page {
        width: 210mm;
        min-height: 297mm;
        box-sizing: border-box;
        overflow: hidden;
        page-break-after: always;
        break-after: page;
    }

    .km-page:last-child {
        page-break-after: auto;
        break-after: auto;
    }

    .km-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
        align-items: stretch;
    }

    .km-card {
        width: 100%;
        height: auto;
        min-height: 0;
        border: 1px solid #94a3b8;
        border-radius: 8px;
        background: #ffffff;
        font-family: 'Bookman Old Style', 'DejaVu Serif', serif;
        padding: 8px 10px;
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        position: relative;
        break-inside: avoid;
    }

    .km-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        width: 100%;
        border-bottom: 2px solid #0f172a;
        padding-bottom: 4px;
        margin-bottom: 6px;
    }

    .km-logo {
        width: 28px;
        height: 28px;
        object-fit: contain;
        flex-shrink: 0;
    }

    .km-title-wrap {
        flex: 1;
        min-width: 0;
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
        font-size: 7.5pt;
        font-weight: 800;
        padding: 2px 6px;
        border-radius: 4px;
        white-space: nowrap;
        flex-shrink: 0;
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
        margin-top: auto;
        padding-top: 3px;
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
        .km-page {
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
        let printBy = 'kelas';
        let currentStudents = [];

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

        window.triggerMejaLoad = loadStudents;
        window.resetMejaPreview = resetPreview;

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
                <div class="my-5 py-5 text-center text-slate-400">
                    <i class="ri ri-arrow-up-circle-line mb-3 block animate-bounce text-4xl text-primary-600"></i>
                    <h6 class="font-bold text-slate-700">Pilih Kelas atau Ruang Ujian</h6>
                    <p class="mb-0 text-sm text-slate-400">Kartu meja peserta akan dirender di lembar A4 ini siap untuk ditempel pada bangku ujian.</p>
                </div>
            `;
            btnPrint.disabled = true;
            previewStatus.textContent = 'Menunggu pilihan filter';
            currentStudents = [];
        }

        function loadStudents(params) {
            previewStatus.textContent = 'Memuat data meja...';
            previewContainer.innerHTML = '<div class="flex flex-col items-center justify-center py-10 text-slate-400"><svg class="animate-spin h-8 w-8 text-primary-600 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg><div class="text-sm">Memuat label meja peserta...</div></div>';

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
                        previewContainer.innerHTML = '<div class="m-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3 text-center">Tidak ada data siswa ditemukan untuk filter ini.</div>';
                        btnPrint.disabled = true;
                        previewStatus.textContent = '0 meja ditemukan';
                    }
                })
                .catch(err => {
                    console.error('Error fetching students:', err);
                    previewContainer.innerHTML = '<div class="m-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm px-4 py-3 text-center">Gagal memuat data meja. Silahkan coba lagi.</div>';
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
            const cardsPerPage = showFoto ? 9 : (showQr ? 12 : 15);
            const totalPages = Math.ceil(students.length / cardsPerPage);

            for (let page = 0; page < totalPages; page++) {
                const start = page * cardsPerPage;
                const end = Math.min(start + cardsPerPage, students.length);

                html += `<div class="km-page bg-white mb-4 p-2 shadow-sm">`;
                html += `<div class="km-grid">`;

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
                                <div class="km-seat-badge">MEJA ${escapeHtml(s.nomor_meja || '-')}</div>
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

        // Unduh PDF: dokumen resmi kartu meja dengan filter kelas/ruang yang sama.
        document.getElementById('btn-pdf').addEventListener('click', function () {
            const params = new URLSearchParams({ format: 'pdf' });
            if (selectKelas.value) params.set('kelas_id', selectKelas.value);
            if (selectRuang.value) params.set('room_id', selectRuang.value);
            if (!params.get('kelas_id') && !params.get('room_id')) {
                alert('Pilih kelas atau ruang ujian terlebih dahulu.');
                return;
            }
            window.location.href = '{{ route('cbt.documents.kartu_meja_peserta') }}?' + params.toString();
        });

        btnPrint.addEventListener('click', function () {
            window.print();
        });
    });
</script>
@endsection
