@extends('layouts.cbt_admin')

@section('title')
{{ $sebaran->nama_dokumen }}
@endsection
@section('page-title')
{{ $sebaran->nama_dokumen }}
@endsection
@section('page-icon', 'ri-calendar-check-line')

@section('content')
<div class="space-y-5" x-data="sebaranDetail()">
    <a href="{{ route('cbt.guru.sebaran.index') }}"
       class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-primary-600">
        <i class="ri-arrow-left-line"></i> Daftar Sebaran Materi
    </a>

    @if(!empty($alur))
        @php
            $alurParams = array_filter([
                'id_guru' => $sebaran->teacher_id ?: null,
                'mapel_id' => $sebaran->subject_id ?: null,
                'tingkat' => $sebaran->tingkat ?: null,
                'fase' => $sebaran->fase ?: null,
                'tahun_id' => $sebaran->academic_year_id ?: null,
                'semester_id' => $sebaran->academic_semester_id ?: null,
            ]);
        @endphp
        @include('guru.kurikulum_pipeline.stepper', ['alurTahap' => $alur['tahap'], 'alurParams' => $alurParams])
    @endif

    {{-- Top Action & Metadata Card --}}
    @php
        $status = (string) $sebaran->status;
        $statusClass = $sebaran->toneStatus();
        $statusLabel = $sebaran->labelStatus();
    @endphp
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 font-semibold {{ $statusClass }}">
                        <i class="ri-flag-line"></i> {{ $statusLabel }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 font-bold text-indigo-700">
                        <i class="ri-barcode-line"></i> {{ $sebaran->kode_sebaran }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-1 font-semibold text-sky-700">
                        <i class="ri-pie-chart-line"></i> Semester {{ $sebaran->labelSemester() }}
                    </span>
                    @if($sebaran->ai_generated)
                        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700">
                            <i class="ri-sparkling-line"></i> AI
                        </span>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="ri-book-2-line text-slate-400"></i> Mapel: <strong class="text-slate-900">{{ $sebaran->subject?->name ?? '-' }}</strong>
                    </span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="ri-graduation-cap-line text-slate-400"></i> Kelas <strong class="text-slate-900">{{ $sebaran->tingkat }}</strong> (Fase {{ $sebaran->fase }})
                    </span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="ri-user-line text-indigo-500"></i> Pengampu: <strong class="text-slate-900">{{ $sebaran->teacher?->name ?? '-' }}</strong>
                    </span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="ri-time-line text-emerald-600"></i> Beban: <strong class="text-slate-900">{{ $sebaran->jp_per_minggu }} JP/Pekan</strong> &middot; <strong class="text-emerald-700">{{ $sebaran->jp_efektif }} JP Efektif</strong> ({{ $sebaran->minggu_efektif }}/{{ $sebaran->total_minggu_semester }} Pekan)
                    </span>
                </div>
                @if($tpStale > 0 || (($meta['jp_selisih'] ?? null) !== null && (int) $meta['jp_selisih'] !== 0) || (($meta['unit_tanpa_jp'] ?? 0) > 0))
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    @if($tpStale > 0)
                        <span class="rounded-full border border-rose-200 bg-rose-50 px-2.5 py-1 font-semibold text-rose-700" title="TP source sudah dihapus atau keluar dari scope semester/tingkat/status">
                            <i class="ri-link-unlink"></i> {{ $tpStale }} TP snapshot tidak valid lagi
                        </span>
                    @endif
                    @if(($meta['jp_selisih'] ?? null) !== null && (int) $meta['jp_selisih'] !== 0)
                        <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 font-semibold text-amber-800" title="JP hasil ATP berbeda dari JP efektif dokumen">
                            <i class="ri-scales-3-line"></i> JP ATP {{ $meta['jp_atp'] }} &middot; JP sebaran {{ $sebaran->jp_efektif }} &middot; selisih {{ (int) $meta['jp_selisih'] }}
                        </span>
                    @endif
                    @if(($meta['unit_tanpa_jp'] ?? 0) > 0)
                        <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 font-semibold text-amber-800">
                            <i class="ri-error-warning-line"></i> {{ $meta['unit_tanpa_jp'] }} unit tanpa JP
                        </span>
                    @endif
                </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
                @if($bebas && $sebaran->status === 'diajukan')
                    <button type="button" @click="ubahStatus('disetujui')" :disabled="busyStatus"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 font-semibold text-emerald-700 hover:bg-emerald-100 disabled:opacity-60">
                        <i class="ri-check-line"></i> Setujui
                    </button>
                    <button type="button" @click="ubahStatus('ditolak')" :disabled="busyStatus"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 font-semibold text-rose-700 hover:bg-rose-100 disabled:opacity-60">
                        <i class="ri-close-line"></i> Tolak
                    </button>
                @endif
                @if(!$bebas && in_array($sebaran->status, ['draft', 'ditolak'], true))
                    <button type="button" @click="ubahStatus('diajukan')" :disabled="busyStatus"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2 font-semibold text-sky-700 hover:bg-sky-100 disabled:opacity-60">
                        <i class="ri-send-plane-line"></i> Ajukan
                    </button>
                @endif
                @if($bebas && $sebaran->status === 'disetujui')
                    <button type="button" @click="ubahStatus('draft')" :disabled="busyStatus"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 font-semibold text-amber-800 hover:bg-amber-100 disabled:opacity-60">
                        <i class="ri-arrow-go-back-line"></i> Kembalikan
                    </button>
                @endif
                @if($bebas || $sebaran->status !== 'disetujui')
                <button type="button" @click="regenerate()" :disabled="regenerating"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-violet-200 bg-violet-50 px-3.5 py-2 font-semibold text-violet-700 hover:bg-violet-100 disabled:opacity-60">
                    <i :class="regenerating ? 'ri-loader-4-line animate-spin' : 'ri-refresh-line'"></i>
                    <span x-text="regenerating ? 'Menyusun...' : 'Susun Ulang'"></span>
                </button>
                @else
                <span class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 font-semibold text-slate-400"
                      title="Dokumen yang sudah disetujui hanya dapat disusun ulang oleh admin/panitia.">
                    <i class="ri-lock-2-line"></i> Susun Ulang
                </span>
                @endif
                <button type="button" @click="bukaRiwayat()"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-semibold text-slate-700 hover:bg-slate-50">
                    <i class="ri-history-line"></i> Riwayat
                </button>
                <details class="relative">
                    <summary class="inline-flex list-none cursor-pointer items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50/80 px-3.5 py-2 font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                        <i class="ri-download-2-line"></i> Unduh
                        <i class="ri-arrow-down-s-line text-[10px]"></i>
                    </summary>
                    <div class="absolute right-0 z-20 mt-2 w-44 overflow-hidden rounded-xl border border-slate-200 bg-white text-xs shadow-lg">
                        <a href="{{ route('cbt.guru.sebaran.export_word', $sebaran) }}"
                           class="flex items-center gap-2 px-3 py-2 font-semibold text-slate-700 hover:bg-slate-50">
                            <i class="ri-file-word-2-line text-blue-600"></i> Word (.docx)
                        </a>
                        <a href="{{ route('cbt.guru.sebaran.export_pdf', $sebaran) }}"
                           class="flex items-center gap-2 px-3 py-2 font-semibold text-slate-700 hover:bg-slate-50">
                            <i class="ri-printer-line text-slate-600"></i> PDF
                        </a>
                        <a href="{{ route('cbt.guru.kurikulum.studio.export_excel', array_filter([
                            'mapel_id' => $sebaran->subject_id,
                            'teacher_id' => $sebaran->teacher_id,
                            'tingkat' => $sebaran->tingkat,
                            'fase' => $sebaran->fase,
                            'semester_id' => $sebaran->academic_semester_id,
                            'jp_per_minggu' => $sebaran->jp_per_minggu,
                            'minggu_efektif' => $sebaran->minggu_efektif,
                        ])) }}"
                           class="flex items-center gap-2 px-3 py-2 font-semibold text-emerald-700 hover:bg-emerald-50 border-t border-slate-100">
                            <i class="ri-file-excel-2-line text-emerald-600"></i> Paket 8-Sheet (.xlsx)
                        </a>
                    </div>
                </details>
                <button type="button" @click="duplikat()" :disabled="duplicating"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50/80 px-3.5 py-2 font-semibold text-amber-800 hover:bg-amber-100 disabled:opacity-60 transition cursor-pointer">
                    <i :class="duplicating ? 'ri-loader-4-line animate-spin' : 'ri-file-copy-line'"></i>
                    <span x-text="duplicating ? 'Menduplikat...' : 'Duplikat'"></span>
                </button>
            </div>
        </div>
    </div>

    @if($status === 'ditolak' && !empty($catatanRevisi))
    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-xs text-rose-800">
        <div class="flex items-start gap-2.5">
            <i class="ri-error-warning-line mt-0.5 text-lg text-rose-600"></i>
            <div class="space-y-1">
                <p class="font-bold">Dokumen ditolak — perlu revisi</p>
                <p class="leading-relaxed">{{ $catatanRevisi }}</p>
                @if(!empty($statusMeta['oleh']))
                    <p class="text-[11px] text-rose-600">
                        Oleh {{ $statusMeta['oleh'] }}
                        @if(!empty($statusMeta['pada']))
                            &middot; {{ \Illuminate\Support\Carbon::parse($statusMeta['pada'])->translatedFormat('d M Y H:i') }}
                        @endif
                    </p>
                @endif
                <p class="text-[11px]">Perbaiki dokumen lewat <strong>Susun Ulang</strong>, lalu ajukan kembali.</p>
            </div>
        </div>
    </div>
    @endif

    {{-- SECTION 1: RINCIAN PEKAN EFEKTIF PER BULAN (RPE) --}}
    @if(!empty($rpeData))
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <button type="button" @click="showRpe = !showRpe"
                :class="showRpe ? 'border-b border-slate-100' : ''"
                class="w-full px-5 py-3.5 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 hover:bg-slate-100/70 transition text-left cursor-pointer">
            <h4 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="ri-calendar-check-line text-indigo-600"></i> Rincian Pekan Efektif per Bulan (RPE)
            </h4>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-600 border border-slate-200">
                    Jam Kotor: <strong class="text-slate-800">{{ $sebaran->jp_total }} JP</strong>
                </span>
                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 font-medium text-rose-700 border border-rose-200">
                    Non-Efektif: <strong>{{ $sebaran->minggu_tidak_efektif }} Pekan</strong> ({{ $sebaran->jp_tidak_efektif }} JP)
                </span>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-700 border border-emerald-200">
                    Efektif: {{ $sebaran->minggu_efektif }} Pekan ({{ $sebaran->jp_efektif }} JP)
                </span>
                <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-2.5 py-0.5 font-semibold text-slate-600 ml-1">
                    <span x-text="showRpe ? 'Sembunyikan' : 'Rincian'"></span>
                    <i class="ri-arrow-down-s-line transition-transform duration-200" :class="showRpe ? 'rotate-180' : ''"></i>
                </span>
            </div>
        </button>
        <div class="overflow-x-auto" x-show="showRpe" x-cloak>
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">No</th>
                        <th class="px-4 py-3">Nama Bulan</th>
                        <th class="px-4 py-3 text-center w-36">Jumlah Minggu</th>
                        <th class="px-4 py-3 text-center w-36">Minggu Efektif</th>
                        <th class="px-4 py-3">Keterangan Agenda / Non-Efektif</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($rpeData as $idx => $r)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-2.5 text-center font-bold text-slate-400">{{ $idx + 1 }}</td>
                        <td class="px-4 py-2.5 font-semibold text-slate-800">{{ $r['bulan'] ?? '-' }}</td>
                        <td class="px-4 py-2.5 text-center text-slate-600">{{ (int)($r['total_minggu'] ?? 0) }} Minggu</td>
                        <td class="px-4 py-2.5 text-center font-bold text-indigo-600 bg-indigo-50/30">{{ (int)($r['minggu_efektif'] ?? 0) }} Minggu</td>
                        <td class="px-4 py-2.5 text-slate-500">{{ $r['kegiatan_non_efektif'] ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50/80 border-t border-slate-200 font-bold text-slate-700">
                    <tr>
                        <td colspan="2" class="px-4 py-2.5 text-right uppercase tracking-wider text-[11px] text-slate-500">Total Semester {{ $sebaran->labelSemester() }}</td>
                        <td class="px-4 py-2.5 text-center">{{ $sebaran->total_minggu_semester }} Minggu</td>
                        <td class="px-4 py-2.5 text-center text-emerald-700 bg-emerald-50/50">{{ $sebaran->minggu_efektif }} Minggu</td>
                        <td class="px-4 py-2.5 text-slate-500 font-medium">Total {{ $sebaran->jp_efektif }} JP Efektif Pembelajaran</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    @endif

    {{-- SECTION 2: MATRIKS SEBARAN MATERI, TP & ALOKASI WAKTU --}}
    @php
        $totalAlokasiJp = collect($materiUnits)->sum(fn ($u) => (int) ($u['alokasi_jp'] ?? 0));
        $totalPertemuan = collect($materiUnits)->sum(fn ($u) => (int) ($u['jumlah_pertemuan'] ?? 0));
    @endphp
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 bg-slate-50/60">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100"><i class="ri-node-tree text-base"></i></span>
                <div>
                    <h4 class="text-sm font-bold text-slate-800">Peta Distribusi Lingkup Materi, Dekomposisi TP &amp; Alokasi Pertemuan</h4>
                    <p class="text-xs text-slate-500">Alokasi jam proporsional berbasis tingkat kesulitan kompetensi; unit mengacu pada TP resmi hasil ATP/ALUT.</p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-xs">
                @if($tpTotal > 0)
                    @php $covPct = min(100, (int) round(($tpCovered / $tpTotal) * 100)); @endphp
                    <span class="rounded-full border px-3 py-1 font-bold {{ $covPct >= 80 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}"
                          title="Dari {{ $tpTotal }} TP resmi yang sah untuk mapel, kelas, dan semester ini">
                        <i class="ri-focus-2-line"></i> Cakupan TP: {{ $tpCovered }}/{{ $tpTotal }} resmi ({{ $covPct }}%)
                    </span>
                    @if($tpCovered === 0)
                        <span class="rounded-full border border-rose-200 bg-rose-50 px-3 py-1 font-bold text-rose-700"
                              title="Dokumen ini belum menautkan satu pun TP resmi">
                            <i class="ri-link-unlink"></i> Belum memuat TP
                        </span>
                    @endif
                @endif
                <span class="rounded-full bg-indigo-600 px-3 py-1 font-bold text-white">
                    Total: {{ count($materiUnits) }} Unit Materi
                </span>
            </div>
        </div>

        @if(($tpBelumTercakup ?? collect())->isNotEmpty())
        <details class="border-b border-slate-100 bg-amber-50/40">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-5 py-2.5 text-[11px] font-semibold text-amber-800 hover:bg-amber-50">
                <span><i class="ri-information-line"></i> {{ $tpBelumTercakup->count() }} TP resmi belum masuk dokumen ini — cakupan di bawah 100% bisa disengaja.</span>
                <span class="inline-flex items-center gap-1 text-amber-700">Lihat daftar <i class="ri-arrow-down-s-line"></i></span>
            </summary>
            <ul class="max-h-48 space-y-1 overflow-y-auto px-5 py-3 text-[11px] text-slate-600">
                @foreach($tpBelumTercakup as $tp)
                    <li class="flex items-start gap-1.5">
                        <span class="shrink-0 rounded bg-white px-1.5 py-0.5 font-mono font-bold text-amber-700 border border-amber-200">{{ $tp['kode'] }}</span>
                        <span>{{ $tp['deskripsi'] }}</span>
                    </li>
                @endforeach
            </ul>
        </details>
        @endif

        <div class="overflow-x-auto">
            <table class="min-w-[900px] w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-3 py-3 text-center w-10">No</th>
                        <th class="px-4 py-3 w-64">Lingkup Materi / Unit</th>
                        <th class="px-3 py-3 text-center w-28">Kesulitan</th>
                        <th class="px-4 py-3">Tujuan Pembelajaran (TP)</th>
                        <th class="px-3 py-3 text-center w-24 whitespace-nowrap">Alokasi</th>
                        <th class="px-3 py-3 text-center w-32 whitespace-nowrap">Pertemuan</th>
                        <th class="px-4 py-3 text-center w-44 whitespace-nowrap">Aksi Hilir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($materiUnits as $idx => $unit)
                    @php
                        $diff = strtolower($unit['tingkat_kesulitan'] ?? 'sedang');
                        $diffClass = match($diff) {
                            'tinggi' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'rendah' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/60 align-top">
                        <td class="px-3 py-3.5 text-center font-bold text-slate-400">{{ $idx + 1 }}</td>
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-slate-800 leading-snug">{{ $unit['nama_unit'] ?? '-' }}</div>
                            @if(!empty($unit['lingkup_materi']))
                                <div class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">{{ $unit['lingkup_materi'] }}</div>
                            @endif
                            @if(!empty($unit['dimensi_profil']) && is_array($unit['dimensi_profil']))
                                <div class="mt-1.5 flex flex-wrap gap-1">
                                    @foreach($unit['dimensi_profil'] as $dim)
                                        <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700">{{ $dim }}</span>
                                    @endforeach
                                </div>
                            @endif
                            @php
                                $pmUnit = is_array($unit['pengalaman_belajar'] ?? null) ? $unit['pengalaman_belajar'] : [];
                                $hasPmUnit = !empty($pmUnit['memahami']) || !empty($pmUnit['mengaplikasikan']) || !empty($pmUnit['merefleksikan']);
                            @endphp
                            @if($hasPmUnit)
                                <details class="mt-2 rounded-lg border border-emerald-200 bg-emerald-50/50 px-2.5 py-1.5 text-[10px] text-slate-700">
                                    <summary class="cursor-pointer font-semibold text-emerald-800">
                                        <i class="ri-sparkling-2-line mr-0.5"></i>Pengalaman Belajar PM
                                    </summary>
                                    <div class="mt-1.5 space-y-1 leading-relaxed">
                                        @if(!empty($pmUnit['memahami']))<div><strong class="text-emerald-900">Memahami:</strong> {{ $pmUnit['memahami'] }}</div>@endif
                                        @if(!empty($pmUnit['mengaplikasikan']))<div><strong class="text-emerald-900">Mengaplikasikan:</strong> {{ $pmUnit['mengaplikasikan'] }}</div>@endif
                                        @if(!empty($pmUnit['merefleksikan']))<div><strong class="text-emerald-900">Merefleksikan:</strong> {{ $pmUnit['merefleksikan'] }}</div>@endif
                                        @if(!empty($pmUnit['kemitraan']))<div><strong class="text-emerald-900">Kemitraan:</strong> {{ $pmUnit['kemitraan'] }}</div>@endif
                                    </div>
                                </details>
                            @elseif(!empty($unit['tp_ids']))
                                <div class="mt-2">
                                    <button type="button"
                                            @click="generatePmUnit({{ $idx }}, @js(array_values(array_map('intval', (array) ($unit['tp_ids'] ?? [])))))"
                                            :disabled="generatingPmUnit === {{ $idx }}"
                                            class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-semibold text-emerald-700 hover:bg-emerald-100 disabled:opacity-60 cursor-pointer">
                                        <i :class="generatingPmUnit === {{ $idx }} ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-2-line'"></i>
                                        <span x-text="generatingPmUnit === {{ $idx }} ? 'Menyusun PM AI...' : 'Susun Pengalaman PM (AI)'"></span>
                                    </button>
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-3.5 text-center">
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $diffClass }}">{{ ucfirst($diff) }}</span>
                        </td>
                        <td class="px-4 py-3.5 space-y-1.5">
                            @forelse((array)($unit['daftar_tp'] ?? []) as $tpItem)
                                <div class="text-[11px] text-slate-700 leading-relaxed flex items-start gap-1.5">
                                    <span class="shrink-0 rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 border border-indigo-100">{{ $tpItem['kode'] ?? 'TP' }}</span>
                                    <span>{{ $tpItem['deskripsi'] ?? '' }}</span>
                                </div>
                            @empty
                                <span class="text-slate-400 italic">-</span>
                            @endforelse
                            @if(($stalePerUnit[$idx] ?? 0) > 0)
                                <div class="inline-flex items-center gap-1 rounded border border-rose-200 bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700"
                                     title="TP sumber unit ini sudah dihapus atau keluar dari scope semester/tingkat/status">
                                    <i class="ri-link-unlink"></i> {{ $stalePerUnit[$idx] }} TP tidak valid lagi
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-3.5 text-center font-bold text-slate-800 whitespace-nowrap">{{ $unit['alokasi_jp'] ?? 0 }} JP</td>
                        <td class="px-3 py-3.5 text-center font-semibold text-indigo-700 whitespace-nowrap">{{ $unit['jumlah_pertemuan'] ?? 1 }} Pertemuan</td>
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            <div class="flex flex-col items-center gap-1.5">
                                <a href="{{ route('cbt.guru.modul_ajar.generator', ['sebaran_id' => $sebaran->id, 'unit' => $idx]) }}"
                                   class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-indigo-700 transition">
                                    <i class="ri-sparkling-line"></i> Buat Modul Ajar
                                </a>
                                @if(!empty($unit['tp_ids']))
                                <button type="button"
                                        @click="buatModulLangsung({{ $idx }}, @js($unit['nama_unit'] ?? ('Unit ' . ($idx + 1))), @js(array_values(array_map('intval', (array) ($unit['tp_ids'] ?? [])))), {{ max(1, (int) ($unit['jumlah_pertemuan'] ?? 1)) }})"
                                        :disabled="generatingUnit === {{ $idx }}"
                                        class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700 hover:bg-emerald-100 disabled:opacity-60 cursor-pointer"
                                        title="Susun &amp; simpan Modul Ajar AI langsung dari unit ini">
                                    <i :class="generatingUnit === {{ $idx }} ? 'ri-loader-4-line animate-spin' : 'ri-robot-2-line'"></i>
                                    <span x-text="generatingUnit === {{ $idx }} ? 'Menyusun AI...' : 'Generate AI Langsung'"></span>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada rincian unit materi.</td></tr>
                    @endforelse
                </tbody>
                @if(!empty($materiUnits))
                <tfoot class="bg-slate-50/80 border-t border-slate-200 font-bold text-slate-700">
                    <tr>
                        <td colspan="4" class="px-4 py-2.5 text-right uppercase tracking-wider text-[11px] text-slate-500">Total Alokasi Sebaran Materi</td>
                        <td class="px-3 py-2.5 text-center text-slate-900 whitespace-nowrap">{{ $totalAlokasiJp }} JP</td>
                        <td class="px-3 py-2.5 text-center text-indigo-700 whitespace-nowrap">{{ $totalPertemuan }} Pertemuan</td>
                        <td class="px-4 py-2.5"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Riwayat versi dokumen --}}
    <div x-show="riwayatTerbuka" x-cloak role="dialog" aria-modal="true" aria-labelledby="modal-riwayat-title" x-focus-trap
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
         @keydown.escape.window="riwayatTerbuka = false">
        <div class="w-full max-w-2xl rounded-2xl bg-white shadow-xl" @click.outside="riwayatTerbuka = false">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                <h4 id="modal-riwayat-title" class="flex items-center gap-2 text-sm font-bold text-slate-800">
                    <i class="ri-history-line text-indigo-600"></i> Riwayat Versi Dokumen
                </h4>
                <button type="button" @click="riwayatTerbuka = false" aria-label="Tutup riwayat" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                    <i class="ri-close-line text-lg"></i>
                </button>
            </div>
            <div class="max-h-[60vh] overflow-y-auto p-5">
                <template x-if="memuatRiwayat">
                    <p class="py-8 text-center text-xs text-slate-500"><i class="ri-loader-4-line animate-spin"></i> Memuat riwayat...</p>
                </template>
                <template x-if="!memuatRiwayat && riwayat.length === 0">
                    <p class="py-8 text-center text-xs text-slate-500">Belum ada versi tersimpan. Versi dibuat otomatis setiap kali dokumen disusun ulang atau dipulihkan.</p>
                </template>
                <ul class="space-y-2">
                    <template x-for="v in riwayat" :key="v.id">
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 px-3.5 py-2.5">
                            <div class="text-xs">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-semibold text-slate-800" x-text="v.nama_dokumen"></span>
                                    <span class="rounded-full border border-violet-200 bg-violet-50 px-2 py-0.5 text-[10px] font-semibold text-violet-700" x-text="v.alasan_label"></span>
                                </div>
                                <div class="mt-0.5 text-[11px] text-slate-500">
                                    <span x-text="v.created_at"></span> &middot;
                                    <span x-text="v.jumlah_unit + ' unit / ' + v.jumlah_tp + ' TP / ' + v.total_jp + ' JP'"></span>
                                    <template x-if="v.user"><span> &middot; <span x-text="v.user"></span></span></template>
                                </div>
                            </div>
                            @if($bebas || $sebaran->status !== 'disetujui')
                            <button type="button" @click="pulihkan(v.id)" :disabled="memulihkan === v.id"
                                    class="rounded-lg border border-violet-200 bg-violet-50 px-3 py-1.5 text-[11px] font-semibold text-violet-700 hover:bg-violet-100 disabled:opacity-60">
                                <i class="ri-arrow-go-back-line"></i>
                                <span x-text="memulihkan === v.id ? 'Memulihkan...' : 'Pulihkan'"></span>
                            </button>
                            @else
                            <span class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-[11px] font-semibold text-slate-400"
                                  title="Dokumen yang sudah disetujui hanya dapat dipulihkan oleh admin/panitia.">
                                <i class="ri-lock-2-line"></i> Terkunci
                            </span>
                            @endif
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
function sebaranDetail() {
    return {
        showRpe: false,
        duplicating: false,
        regenerating: false,
        busyStatus: false,
        generatingUnit: null,
        generatingPmUnit: null,
        riwayatTerbuka: false,
        memuatRiwayat: false,
        memulihkan: null,
        riwayat: [],
        notify(type, title, message) {
            window.dispatchEvent(new CustomEvent('toast', { detail: { type, title, message } }));
        },
        async generatePmUnit(idx, tpIds) {
            if (this.generatingPmUnit !== null) return;
            if (!Array.isArray(tpIds) || tpIds.length === 0) {
                this.notify('warning', 'TP belum tertaut', 'Unit ini belum memiliki TP resmi.');
                return;
            }
            this.generatingPmUnit = idx;
            try {
                const res = await fetch('{{ route("cbt.guru.kurikulum.studio.generate_pengalaman") }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({
                        mapel_id: {{ (int) $sebaran->subject_id }},
                        teacher_id: {{ (int) $sebaran->teacher_id }},
                        tingkat: '{{ $sebaran->tingkat }}',
                        fase: '{{ $sebaran->fase }}',
                        tahun_id: {{ (int) $sebaran->academic_year_id }},
                        semester_id: {{ (int) $sebaran->academic_semester_id }},
                        tp_ids: tpIds,
                    })
                });
                const d = await res.json().catch(() => ({}));
                if (!res.ok || !d.success) {
                    this.notify('error', 'Gagal', d.message || 'Gagal menyusun Pengalaman Belajar PM.');
                    return;
                }
                this.notify('success', 'PM Tersimpan', d.message || 'Pengalaman Belajar PM berhasil disusun AI.');
                setTimeout(() => window.location.reload(), 650);
            } catch (e) {
                this.notify('error', 'Kesalahan', 'Gagal menghubungi server.');
            } finally {
                this.generatingPmUnit = null;
            }
        },
        async buatModulLangsung(idx, judulUnit, tpIds, pertemuan) {
            if (this.generatingUnit !== null) return;
            if (!Array.isArray(tpIds) || tpIds.length === 0) {
                this.notify('warning', 'TP belum tertaut', 'Unit ini belum memiliki TP resmi.');
                return;
            }
            this.generatingUnit = idx;
            try {
                const res = await fetch('{{ route("cbt.guru.kurikulum.studio.generate_modul") }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({
                        mapel_id: {{ (int) $sebaran->subject_id }},
                        teacher_id: {{ (int) $sebaran->teacher_id }},
                        sebaran_id: {{ (int) $sebaran->id }},
                        judul: 'Modul Ajar ' + String(judulUnit || ''),
                        tingkat: '{{ $sebaran->tingkat }}',
                        fase: '{{ $sebaran->fase }}',
                        academic_year_id: {{ (int) $sebaran->academic_year_id }},
                        academic_semester_id: {{ (int) $sebaran->academic_semester_id }},
                        jumlah_pertemuan: pertemuan || 1,
                        tp_ids: tpIds,
                    })
                });
                const d = await res.json().catch(() => ({}));
                if (!res.ok || !d.success) {
                    this.notify('error', 'Gagal', d.message || 'Gagal menyusun Modul Ajar AI.');
                    return;
                }
                this.notify('success', 'Modul Ajar Selesai', d.message || 'Modul Ajar berhasil disusun AI.');
                if (d.data && d.data.show_url) {
                    setTimeout(() => window.location.href = d.data.show_url, 700);
                }
            } catch (e) {
                this.notify('error', 'Kesalahan', 'Gagal menghubungi server.');
            } finally {
                this.generatingUnit = null;
            }
        },
        async duplikat() {
            if (this.duplicating) return;
            this.duplicating = true;
            try {
                const res = await fetch('{{ route("cbt.guru.sebaran.duplicate", $sebaran) }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const d = await res.json();
                if (!res.ok) {
                    this.notify('error', 'Gagal', d.message || 'Gagal menduplikat');
                    return;
                }
                this.notify('success', 'Diduplikat', 'Salinan dokumen sebaran berhasil dibuat.');
                setTimeout(() => window.location.href = `{{ url('/cbt/sebaran') }}/${d.sebaran.id}`, 600);
            } catch (e) {
                this.notify('error', 'Kesalahan', 'Gagal menghubungi server.');
            } finally {
                this.duplicating = false;
            }
        },
        async regenerate() {
            if (this.regenerating) return;
            const pesan = 'Susun ulang sebaran dari TP yang sah saat ini? Versi lama otomatis disimpan ke riwayat.';
            const setuju = window.cbtConfirm
                ? await window.cbtConfirm(pesan, { title: 'Susun ulang sebaran?', okText: 'Ya, susun ulang', icon: 'question' })
                : confirm(pesan);
            if (!setuju) return;
            this.regenerating = true;
            try {
                const res = await fetch('{{ route("cbt.guru.sebaran.regenerate", $sebaran) }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ use_ai: true })
                });
                const d = await res.json();
                if (!res.ok) {
                    this.notify('error', 'Gagal', d.message || 'Gagal menyusun ulang sebaran.');
                    return;
                }
                this.notify('success', 'Disusun Ulang', d.message || 'Sebaran berhasil disusun ulang.');
                setTimeout(() => window.location.reload(), 700);
            } catch (e) {
                this.notify('error', 'Kesalahan', 'Gagal menghubungi server.');
            } finally {
                this.regenerating = false;
            }
        },
        async ubahStatus(status) {
            if (this.busyStatus) return;

            let catatan = null;
            if (status === 'ditolak') {
                const alasan = window.cbtPrompt
                    ? await window.cbtPrompt('Tuliskan alasan penolakan atau bagian yang perlu direvisi. Catatan ini akan tampil kepada guru.', {
                        title: 'Tolak dokumen?',
                        placeholder: 'Contoh: JP pekan 3–4 belum sesuai kalender akademik.',
                        inputType: 'textarea',
                        okText: 'Tolak dokumen',
                        icon: 'warning',
                    })
                    : prompt('Alasan penolakan:');
                catatan = (alasan === null || alasan === undefined) ? '' : String(alasan).trim();
                if (!catatan) {
                    this.notify('info', 'Dibatalkan', 'Penolakan membutuhkan alasan revisi.');
                    return;
                }
            }

            this.busyStatus = true;
            try {
                const payload = catatan !== null ? { status, catatan } : { status };
                const res = await fetch('{{ route("cbt.guru.sebaran.update", $sebaran) }}', {
                    method: 'PUT',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify(payload)
                });
                const d = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const pesan = d.errors && d.errors.catatan
                        ? (Array.isArray(d.errors.catatan) ? d.errors.catatan[0] : d.errors.catatan)
                        : (d.message || 'Status gagal diubah.');
                    this.notify('error', 'Gagal', pesan);
                    return;
                }
                this.notify('success', 'Status Diubah', 'Status dokumen kini: ' + status + '.');
                setTimeout(() => window.location.reload(), 600);
            } catch (e) {
                this.notify('error', 'Kesalahan', 'Gagal menghubungi server.');
            } finally {
                this.busyStatus = false;
            }
        },
        async bukaRiwayat() {
            this.riwayatTerbuka = true;
            this.memuatRiwayat = true;
            try {
                const res = await fetch('{{ route("cbt.guru.sebaran.versi", $sebaran) }}', {
                    headers: { 'Accept': 'application/json' }
                });
                const d = await res.json();
                this.riwayat = d.data || [];
            } catch (e) {
                this.notify('error', 'Kesalahan', 'Gagal memuat riwayat.');
            } finally {
                this.memuatRiwayat = false;
            }
        },
        async pulihkan(id) {
            if (this.memulihkan) return;
            const pesan = 'Pulihkan versi ini? Kondisi saat ini akan disimpan sebagai versi baru.';
            const setuju = window.cbtConfirm
                ? await window.cbtConfirm(pesan, { title: 'Pulihkan versi?', okText: 'Ya, pulihkan', icon: 'warning' })
                : confirm(pesan);
            if (!setuju) return;
            this.memulihkan = id;
            try {
                const res = await fetch(`{{ url('/cbt/sebaran') }}/{{ $sebaran->id }}/versi/${id}/pulihkan`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const d = await res.json();
                if (!res.ok) {
                    this.notify('error', 'Gagal', d.message || 'Versi gagal dipulihkan.');
                    return;
                }
                this.notify('success', 'Dipulihkan', d.message || 'Versi berhasil dipulihkan.');
                setTimeout(() => window.location.reload(), 700);
            } catch (e) {
                this.notify('error', 'Kesalahan', 'Gagal menghubungi server.');
            } finally {
                this.memulihkan = null;
            }
        }
    };
}
</script>
@endsection
