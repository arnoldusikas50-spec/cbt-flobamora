@extends('layouts.cbt_admin')

@section('title', 'Cetak Berita Acara Pelaksanaan Ujian')
@section('page-title', 'Cetak Berita Acara')
@section('page-icon', 'ri-file-text-fill')
@section('page-subtitle', 'Generate dan cetak dokumen resmi berita acara pelaksanaan sesi ujian CBT')

@section('content')
@include('cbt.cetak._font_bookman')
<div id="berita-filter-root" x-data="{
    printBy: 'ruang',
    filterRuangVisible: true,
    filterKelasVisible: false,
    switchTo(mode) {
        this.printBy = mode;
        this.filterRuangVisible = (mode === 'ruang');
        this.filterKelasVisible = (mode === 'kelas');
        if (mode === 'ruang') document.getElementById('select-kelas').value = '';
        else document.getElementById('select-ruang').value = '';
        window.triggerBeritaLoad();
    }
}" class="space-y-4">
    {{-- Filter Card --}}
    <div class="no-print rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-filter-3-line text-primary-600"></i>Filter Berita Acara Pelaksanaan
            </h5>
            <a href="{{ route('cbt.admin.cetak') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 no-underline">
                <i class="ri ri-arrow-left-line"></i> Kembali ke Pusat Cetak
            </a>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div class="col-span-full flex justify-center">
                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1 shadow-xs" role="group">
                        <button type="button" @click="switchTo('ruang')"
                                :class="printBy === 'ruang' ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                                class="inline-flex items-center gap-1.5 rounded-md px-4 py-1.5 text-sm font-semibold transition">
                            <i class="ri ri-door-open-line"></i> By Ruang
                        </button>
                        <button type="button" @click="switchTo('kelas')"
                                :class="printBy === 'kelas' ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                                class="inline-flex items-center gap-1.5 rounded-md px-4 py-1.5 text-sm font-semibold transition">
                            <i class="ri ri-stack-line"></i> By Kelas
                        </button>
                    </div>
                </div>

                <div x-show="filterRuangVisible" class="lg:col-span-1" id="filter-ruang-col">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Ruang Ujian</label>
                    <select id="select-ruang" @change="window.triggerBeritaLoad()"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Semua Ruang —</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="filterKelasVisible" class="lg:col-span-1" id="filter-kelas-col">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Kelas</label>
                    <select id="select-kelas" @change="window.triggerBeritaLoad()"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Semua Kelas —</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-1">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Sesi Ujian</label>
                    <select id="select-sesi" @change="window.triggerBeritaLoad()"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Semua Sesi —</option>
                        @foreach ($sessions as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Jadwal / Mata Pelajaran</label>
                    <select id="select-jadwal" @change="window.triggerBeritaLoad()"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">— Pilih Jadwal Ujian —</option>
                        @foreach ($schedules as $sch)
                            <option value="{{ $sch->id }}">
                                {{ $sch->title }} ({{ $sch->questionBank?->subject?->name ?? 'Mapel' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end lg:col-span-1">
                    <button type="button" id="btn-print" disabled
                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <i class="ri ri-printer-fill"></i> Cetak Berita Acara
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
                <div id="print-preview" class="bg-white shadow-md" style="width: 210mm; min-height: 297mm; padding: 15mm 18mm; box-sizing: border-box; display: flex; flex-direction: column;">
                    <div class="my-5 py-5 text-center text-slate-400">
                        <i class="ri ri-arrow-up-circle-line mb-3 block animate-bounce text-4xl text-primary-600"></i>
                        <h6 class="font-bold text-slate-700">Pilih Jadwal Ujian dan Ruang/Kelas</h6>
                        <p class="mb-0 text-sm text-slate-400">Format resmi berita acara pelaksanaan sesi ujian akan otomatis dirender di lembar ini.</p>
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
        @page {
            size: A4 portrait;
            margin: 15mm 18mm;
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
            display: flex !important;
            flex-direction: column !important;
            width: 100% !important;
            min-width: 0 !important;
            min-height: 265mm !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
        }
        .ba-sig-table {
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
        const kepsekNama = @json($app->headmaster_name ?? '-');
        const kepsekNip = @json($app->headmaster_nip ?? '-');
        const ttdKepsek = @json($app->urlBerkas('headmaster_signature'));
        const dicetakPada = @json(format_tanggal_waktu_id(now(), 'd F Y H:i', false));

        window.triggerBeritaLoad = function () {
            const jadwalId = selectJadwal.value;
            if (!jadwalId) { resetPreview(); return; }
            const alpineRoot = document.getElementById('berita-filter-root');
            const printBy = alpineRoot ? Alpine.$data(alpineRoot).printBy : 'ruang';
            const params = { schedule_id: jadwalId, session_id: selectSesi.value };
            if (printBy === 'ruang' && selectRuang.value) params.room_id = selectRuang.value;
            else if (printBy === 'kelas' && selectKelas.value) params.kelas_id = selectKelas.value;
            loadBerita(params);
        };

        function resetPreview() {
            previewContainer.innerHTML = `
                <div class="my-5 py-5 text-center text-slate-400">
                    <i class="ri ri-arrow-up-circle-line mb-3 block animate-bounce text-4xl text-primary-600"></i>
                    <h6 class="font-bold text-slate-700">Pilih Jadwal Ujian dan Ruang/Kelas</h6>
                    <p class="mb-0 text-sm text-slate-400">Format resmi berita acara pelaksanaan sesi ujian akan otomatis dirender di lembar ini.</p>
                </div>
            `;
            btnPrint.disabled = true;
            previewStatus.textContent = 'Menunggu pilihan filter';
        }

        function loadBerita(params) {
            previewStatus.textContent = 'Memuat berita acara...';
            previewContainer.innerHTML = '<div class="flex flex-col items-center justify-center py-10 text-slate-400"><svg class="animate-spin h-8 w-8 text-primary-600 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg><div class="text-sm">Menyiapkan berita acara...</div></div>';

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
                    previewContainer.innerHTML = '<div class="m-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm px-4 py-3 text-center">Gagal memuat berita acara. Silahkan periksa filter Anda.</div>';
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
            const proctors = data.proctor_list || [];
            const pengawasNama = proctors.length > 0 ? proctors.map(p => p.nama).join(', ') : '....................................';
            const pengawasNip = (proctors[0] && proctors[0].nip) ? proctors[0].nip : '-';
            const absentText = (data.absent_students && data.absent_students.length > 0) ? data.absent_students.join(', ') : '-';

            const headerHtml = kopSekolah
                ? `<div style="width:100%;margin-bottom:10px;"><img src="${escapeHtml(kopSekolah)}" style="display:block;width:100%;height:auto;max-height:180px;object-fit:contain;" onerror="this.style.visibility='hidden'"></div>`
                : `<table class="ba-header-table">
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
                </table>`;

            const html = `
                <div style="font-family: 'Bookman Old Style', 'DejaVu Serif', serif; font-size: 10pt; line-height: 1.45; color: #0f172a; flex: 1; display: flex; flex-direction: column;">
                    ${headerHtml}

                    <div style="text-align: center; font-size: 12.5pt; font-weight: 700; text-transform: uppercase; text-decoration: underline; margin: 10px 0 12px;">BERITA ACARA</div>

                    <p style="text-align: justify; text-indent: 24px; margin: 6px 0;">
                        Pada hari ini <strong>${escapeHtml(sch.day || 'Senin')}</strong> tanggal <strong>${escapeHtml(sch.tgl || '01')}</strong> bulan <strong>${escapeHtml(sch.month || 'Januari')}</strong> tahun <strong>${escapeHtml(sch.year || '')}</strong>
                        telah diselenggarakan <strong>${escapeHtml(sch.title || 'Asesmen')}</strong> untuk Mata Pelajaran <strong>${escapeHtml(sch.subject || sch.title || '-')}</strong>
                        dari pukul <strong>${escapeHtml(sch.start_time || '08:00')}</strong> sampai dengan pukul <strong>${escapeHtml(sch.end_time || '10:00')}</strong>
                    </p>

                    <table style="width: 100%; border-collapse: collapse; margin: 6px 0 10px; font-size: 10pt;">
                        <tr><td style="width: 18px;">1.</td><td style="width: 175px;">Pada Sekolah</td><td style="width: 12px; text-align: center;">:</td><td>${escapeHtml(namaSekolah)}</td></tr>
                        <tr><td></td><td>Ruang</td><td style="text-align: center;">:</td><td>${escapeHtml(data.room)}</td></tr>
                        <tr><td></td><td>Sesi</td><td style="text-align: center;">:</td><td>${escapeHtml(data.session)}</td></tr>
                        <tr><td></td><td>Kelas Peserta</td><td style="text-align: center;">:</td><td>${escapeHtml(sch.class_names || '-')}</td></tr>
                        <tr><td></td><td>Durasi Ujian</td><td style="text-align: center;">:</td><td>${escapeHtml(sch.duration_minutes || 60)} menit</td></tr>
                        <tr><td></td><td>Jumlah Peserta Seharusnya</td><td style="text-align: center;">:</td><td>${data.total_registered} orang</td></tr>
                        <tr><td></td><td>Jumlah Peserta Hadir</td><td style="text-align: center;">:</td><td>${data.total_present} orang</td></tr>
                        <tr><td></td><td>Jumlah Peserta Tidak Hadir</td><td style="text-align: center;">:</td><td>${data.total_absent} orang</td></tr>
                        <tr><td></td><td>Nomor Peserta Tidak Hadir</td><td style="text-align: center;">:</td><td>${escapeHtml(absentText)}</td></tr>
                        <tr><td></td><td>Rincian Ketidakhadiran</td><td style="text-align: center;">:</td><td>...........................................................</td></tr>
                        <tr><td></td><td>Pengawas Ujian</td><td style="text-align: center;">:</td><td>${escapeHtml(pengawasNama)}</td></tr>
                    </table>

                    <p style="margin: 8px 0 4px;">2. &nbsp;Catatan selama <strong>${escapeHtml(sch.title || 'Asesmen')}</strong> berlangsung :</p>
                    <div style="border: 1px solid #000; min-height: 54px; padding: 8px 10px; margin: 4px 0 16px; font-size: 10pt; text-transform: uppercase;">
                        PELAKSANAAN ASESMEN BERJALAN LANCAR, AMAN DAN TERTIB.
                    </div>

                    <table class="ba-sig-table" style="width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 9.5pt;">
                        <tr>
                            <td colspan="4"></td>
                            <td style="width: 180px; text-align: center; font-weight: 700; padding-bottom: 2px;">TTD</td>
                        </tr>
                        <tr>
                            <td style="width: 18px; vertical-align: top;">1.</td>
                            <td style="width: 110px; vertical-align: top;">Pengawas</td>
                            <td style="width: 10px; vertical-align: top;">:</td>
                            <td style="vertical-align: top;">
                                <div>${escapeHtml(pengawasNama)}</div>
                                <div style="margin-top: 2px;">NIP. &nbsp;&nbsp;: ${escapeHtml(pengawasNip)}</div>
                            </td>
                            <td style="width: 180px; text-align: center; vertical-align: bottom; padding-bottom: 6px;">
                                <div style="border-bottom: 1px solid #000; width: 145px; margin: 26px auto 0; height: 1px;"></div>
                            </td>
                        </tr>
                        <tr>
                            <td style="vertical-align: top;">2.</td>
                            <td style="vertical-align: top;">Proktor</td>
                            <td style="vertical-align: top;">:</td>
                            <td style="vertical-align: top;">
                                <div>${escapeHtml(data.proctor_name)}</div>
                                <div style="margin-top: 2px;">NIP. &nbsp;&nbsp;: ${escapeHtml(data.proctor_nip)}</div>
                            </td>
                            <td style="width: 180px; text-align: center; vertical-align: bottom; padding-bottom: 6px;">
                                <div style="border-bottom: 1px solid #000; width: 145px; margin: 26px auto 0; height: 1px;"></div>
                            </td>
                        </tr>
                        <tr>
                            <td style="vertical-align: top;">3.</td>
                            <td style="vertical-align: top;">Kepala Sekolah</td>
                            <td style="vertical-align: top;">:</td>
                            <td style="vertical-align: top;">
                                <div>${escapeHtml(kepsekNama)}</div>
                                <div style="margin-top: 2px;">NIP. &nbsp;&nbsp;: ${escapeHtml(kepsekNip)}</div>
                            </td>
                            <td style="width: 180px; text-align: center; vertical-align: bottom; padding-bottom: 6px;">
                                ${ttdKepsek ? `<img src="${escapeHtml(ttdKepsek)}" alt="TTD Kepala Sekolah" style="max-height:44px;max-width:130px;object-fit:contain;display:block;margin:0 auto -22px;" onerror="this.style.display='none'">` : ''}
                                <div style="border-bottom: 1px solid #000; width: 145px; margin: 26px auto 0; height: 1px;"></div>
                            </td>
                        </tr>
                    </table>

                    <div style="border-top: 1px solid #94a3b8; margin-top: auto; padding-top: 5px; display: flex; justify-content: space-between; font-size: 8pt; font-style: italic; color: #334155;">
                        <span>Dokumen ini ditandatangani secara digital</span>
                        <span>dicetak pada : ${escapeHtml(dicetakPada)}</span>
                    </div>
                </div>
            `;

            previewContainer.innerHTML = html;
        }

        btnPrint.addEventListener('click', function () {
            window.print();
        });
    });
</script>
@endsection
