@extends('layouts.cbt_admin')

@section('title', 'Alur Tujuan Pembelajaran (ATP)')
@section('page-title', 'Alur Tujuan Pembelajaran (ATP)')
@section('page-icon', 'ri-route-line')

@section('page-subtitle')
    <i class="ri ri-calendar-2-line mr-1"></i>{{ $activeYear?->year ?? '-' }} &mdash; Pemetaan Semester Ganjil/Genap &amp; Alokasi Kuota 80% JP
@endsection

@section('page-actions')
    <div class="flex flex-wrap items-center gap-2">
        @if($guru && $mapelSelected > 0)
            <a href="{{ route('cbt.guru.tujuan.alut_export', array_filter(['id_guru' => $idGuruSelected ?: null, 'mapel_id' => $mapelSelected])) }}"
               target="_blank"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50">
                <i class="ri ri-file-pdf-2-line text-rose-600"></i> Unduh PDF ATP
            </a>
            <a href="{{ route('cbt.guru.kurikulum.studio.export_excel', array_filter([
                'teacher_id' => $idGuruSelected ?: null,
                'mapel_id' => $mapelSelected,
                'tingkat' => $tingkatSelected ?: null,
                'fase' => $faseSelected ?: null,
                'tahun_id' => $tahunSelected ?: null,
            ])) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 shadow-xs transition hover:bg-emerald-100">
                <i class="ri ri-file-excel-2-line"></i> Paket 8-Sheet (.xlsx)
            </a>
            <a href="{{ route('cbt.guru.sebaran.index', array_filter([
                'mapel_id' => $mapelSelected,
                'tingkat' => $tingkatSelected ?: null,
                'fase' => $faseSelected ?: null,
                'open' => 1,
            ])) }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-primary-700">
                <i class="ri ri-calendar-check-line"></i> Lanjut Sebaran Materi
            </a>
        @endif
    </div>
@endsection

@section('content')
@php
    $romawiTingkat = [
        '7' => 'VII', '8' => 'VIII', '9' => 'IX',
        '10' => 'X', '11' => 'XI', '12' => 'XII', '13' => 'XIII',
    ];
    $tingkatLabel = static fn ($t): string => $romawiTingkat[(string) $t] ?? (string) $t;
    $inpSm = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $alurParams = array_filter([
        'id_guru' => $idGuruSelected ?: null,
        'mapel_id' => $mapelSelected ?: null,
        'tingkat' => $tingkatSelected ?: null,
        'fase' => $faseSelected ?: null,
        'tahun_id' => $tahunSelected ?: null,
        'semester_id' => $activeSemester?->id ?? ($periode['semester'] ?? null),
    ]);
    $totalJpAtp = $jpGanjil + $jpGenap;
    $persenTeralokasi = $totalApproved > 0 ? (int) round(($totalTeralokasi / $totalApproved) * 100) : 0;
@endphp

<div class="space-y-4">
    @if(!empty($peringatanGuru))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs text-amber-800">
            <i class="ri ri-alert-line mr-1"></i>{{ $peringatanGuru }}
        </div>
    @endif

    {{-- Stepper Alur Kurikulum --}}
    @if(!empty($alur))
        @include('guru.kurikulum_pipeline.stepper', ['alurTahap' => $alur['tahap'], 'alurParams' => $alurParams])
    @else
        <div class="rounded-card border border-line bg-surface px-4 py-3 shadow-card">
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-2 text-xs">
                <span class="font-bold uppercase tracking-wider text-ink-muted"><i class="ri ri-flow-chart mr-1"></i>Alur Kurikulum</span>
                @if($bebas)
                    <a href="{{ route('cbt.quality.capaian.index') }}" class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-muted px-2.5 py-1 font-semibold text-ink hover:border-primary-300 hover:bg-primary-50">1. Master CP</a>
                    <i class="ri ri-arrow-right-s-line text-ink-muted"></i>
                @endif
                <a href="{{ route('cbt.guru.tujuan.index', array_filter(['id_guru' => $idGuruSelected ?: null, 'mapel_id' => $mapelSelected ?: null])) }}" class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-muted px-2.5 py-1 font-semibold text-ink hover:border-primary-300 hover:bg-primary-50">2. Tujuan Pembelajaran</a>
                <i class="ri ri-arrow-right-s-line text-ink-muted"></i>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-primary-300 bg-primary-50 px-2.5 py-1 font-bold text-primary-700">
                    <span class="h-2 w-2 rounded-full bg-primary-600"></span>3. Alur Tujuan Pembelajaran (ATP)
                </span>
                <i class="ri ri-arrow-right-s-line text-ink-muted"></i>
                <a href="{{ route('cbt.guru.sebaran.index') }}" class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-muted px-2.5 py-1 font-semibold text-ink hover:border-primary-300 hover:bg-primary-50">4. Sebaran Materi</a>
                <i class="ri ri-arrow-right-s-line text-ink-muted"></i>
                <a href="{{ route('cbt.guru.modul_ajar.index') }}" class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-muted px-2.5 py-1 font-semibold text-ink hover:border-primary-300 hover:bg-primary-50">5. Modul Ajar</a>
                <a href="{{ route('cbt.guru.kurikulum.index', $alurParams) }}" class="ml-auto font-semibold text-primary hover:underline">Studio 6-Tab &rarr;</a>
            </div>
        </div>
    @endif

    {{-- Filter Scope ATP --}}
    <x-admin::card title="Ruang Lingkup ATP (Per Mapel &amp; Kelas / Tahun Ajaran)" icon="ri ri-filter-3-line" padding="p-4">
        <form method="GET" action="{{ route('cbt.guru.atp.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5 items-end">
            @if($bebas)
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600" for="atp-guru">Guru Pengampu</label>
                    <select name="id_guru" id="atp-guru" class="{{ $inpSm }}" onchange="this.form.submit()">
                        <option value="">-- Pilih Guru --</option>
                        @foreach($gurus as $g)
                            <option value="{{ $g->id }}" {{ $idGuruSelected === (int) $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600" for="atp-mapel">Mata Pelajaran</label>
                <select name="mapel_id" id="atp-mapel" class="{{ $inpSm }}" onchange="this.form.submit()">
                    <option value="">-- Pilih Mapel --</option>
                    @foreach($subjects as $sub)
                        <option value="{{ $sub->id }}" {{ $mapelSelected === (int) $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600" for="atp-tingkat">Kelas / Tingkat</label>
                <select name="tingkat" id="atp-tingkat" class="{{ $inpSm }}" onchange="this.form.submit()">
                    <option value="">Semua Tingkat</option>
                    @foreach($tingkatList as $t)
                        <option value="{{ $t }}" {{ (string) $tingkatSelected === (string) $t ? 'selected' : '' }}>
                            Kelas {{ $tingkatLabel($t) }} (Fase {{ $faseKelasMap[(string) $t] ?? '-' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600" for="atp-tahun">Tahun Ajaran</label>
                <select name="tahun_id" id="atp-tahun" class="{{ $inpSm }}" onchange="this.form.submit()">
                    @foreach($tahunList as $y)
                        <option value="{{ $y->id }}" {{ $tahunSelected === (int) $y->id ? 'selected' : '' }}>{{ $y->year ?? $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-900">
                    <i class="ri ri-search-line"></i> Muat Data
                </button>
            </div>
        </form>
    </x-admin::card>

    @if($bebas && $guru === null)
        <div class="rounded-2xl border border-sky-200 bg-sky-50 px-5 py-6 text-center text-xs text-sky-900">
            <i class="ri ri-user-search-line mb-1 text-2xl text-sky-600"></i>
            <p class="font-bold">Pilih Guru Pengampu terlebih dahulu</p>
            <p class="mt-0.5 text-sky-700">Gunakan pemilih Guru di atas untuk meninjau atau menyusun ATP guru yang bersangkutan.</p>
        </div>
    @elseif($mapelSelected <= 0)
        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-8 text-center text-xs text-slate-600 shadow-xs">
            <i class="ri ri-route-line mb-2 text-3xl text-violet-500"></i>
            <p class="text-sm font-bold text-slate-800">Pilih Mata Pelajaran untuk Menyusun ATP</p>
            <p class="mt-1 text-slate-500">ATP memetakan urutan TP yang sudah disetujui ke Semester Ganjil &amp; Genap beserta alokasi JP (aturan 80% materi / 20% asesmen).</p>
        </div>
    @else
        {{-- KPI Ringkasan ATP & Peringatan Draft --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Ketuntasan TP Masuk ATP</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-xl font-extrabold text-slate-800">{{ $totalTeralokasi }} / {{ $totalApproved }}</span>
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $persenTeralokasi >= 100 && $totalApproved > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $persenTeralokasi }}%</span>
                </div>
                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full {{ $persenTeralokasi >= 100 ? 'bg-emerald-500' : 'bg-violet-500' }}" style="width: {{ min(100, $persenTeralokasi) }}%"></div>
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Alokasi JP Setahun</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-extrabold text-violet-700" id="kpiTotalJpAtp">{{ $totalJpAtp }} JP</span>
                    <span class="text-[11px] text-slate-500">Ganjil {{ $jpGanjil }} · Genap {{ $jpGenap }}</span>
                </div>
                <div class="mt-1.5 text-[11px] text-slate-500">Maksimal disarankan 80% dari total JP efektif tahunan.</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">TP Belum Teralokasi</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-extrabold {{ $tpBelum->count() > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $tpBelum->count() }} TP</span>
                    @if($draftCount > 0)
                        <a href="{{ route('cbt.guru.tujuan.index', array_filter(['id_guru' => $idGuruSelected ?: null, 'mapel_id' => $mapelSelected, 'tingkat' => $tingkatSelected ?: null, 'status' => 'draft'])) }}"
                           class="rounded-full border border-orange-200 bg-orange-50 px-2 py-0.5 text-[10px] font-semibold text-orange-700 hover:bg-orange-100">
                            + {{ $draftCount }} masih Draf
                        </a>
                    @endif
                </div>
                <div class="mt-1.5 text-[11px] text-slate-500">Hanya TP berstatus Disetujui &amp; Aktif yang masuk ATP.</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Versi ATP Tercatat</div>
                @php $lastVer = $riwayatAtp->first(); @endphp
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-extrabold text-slate-800">{{ $riwayatAtp->count() }}</span>
                    @if($lastVer)
                        <span class="rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">
                            Terbaru: {{ strtoupper($lastVer->status) }} ({{ $lastVer->total_jp }} JP)
                        </span>
                    @endif
                </div>
                <div class="mt-1.5 text-[11px] text-slate-500">Setiap penerapan otomatis mengarsipkan versi sebelumnya.</div>
            </div>
        </div>

        @if($tingkatSelected === '' && $approvedTps->pluck('tingkat')->filter()->unique()->count() > 1)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                <i class="ri ri-information-line mr-1"></i>
                <strong>Pilih satu Tingkat/Kelas</strong> pada filter di atas sebelum menyusun atau menerapkan ATP: aturan Kurikulum Nasional menyusun ATP terpisah per tingkat kelas (misal Kelas X saja atau Kelas XI saja).
            </div>
        @endif

        {{-- Panel Generator AI ATP (80% JP / 20% Cadangan Asesmen) --}}
        <x-admin::card title="Penyusun ATP Otomatis AI (Aturan Kuota 80% JP TP · 20% Cadangan Asesmen)" icon="ri ri-sparkling-2-line" padding="p-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-5 items-end">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600" for="atpJpMinggu">JP / Minggu</label>
                    <input type="number" id="atpJpMinggu" min="1" max="16" value="3" oninput="hitungKuotaAtpHalaman(true)" class="{{ $inpSm }}">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600" for="atpMingguEfektif">Minggu Efektif / Tahun</label>
                    <input type="number" id="atpMingguEfektif" min="1" max="52" value="36" oninput="hitungKuotaAtpHalaman(true)" class="{{ $inpSm }}">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600" for="atpJpTarget">Kuota JP Alokasi TP (80%)</label>
                    <input type="number" id="atpJpTarget" min="2" max="300" value="86" class="{{ $inpSm }} font-bold text-violet-700">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600" for="atpCatatan">Catatan Penyusunan AI</label>
                    <input type="text" id="atpCatatan" placeholder="mis. Ganjil fokus konsep dasar..." class="{{ $inpSm }}">
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" id="btnAtpAiGenerate" onclick="generateAtpAiHalaman()"
                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-violet-600 px-3.5 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-violet-700 disabled:opacity-60 cursor-pointer">
                        <i class="ri ri-sparkling-line"></i> Susun ATP dengan AI
                    </button>
                </div>
            </div>
            <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-violet-200 bg-violet-50/70 px-3 py-2 text-xs text-violet-900">
                <span id="atpKuotaInfoText">Total JP Efektif: 108 JP · Kuota Maks TP (80%): 86 JP · Cadangan Asesmen &amp; Proyek (20%): 22 JP</span>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="pilihSemuaTpAtp(true)" class="rounded border border-violet-300 bg-white px-2 py-0.5 text-[11px] font-semibold text-violet-700 hover:bg-violet-100">Centang Semua</button>
                    <button type="button" onclick="pilihSemuaTpAtp(false)" class="rounded border border-slate-300 bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-100">Kosongkan</button>
                </div>
            </div>

            {{-- Preview Hasil AI --}}
            <div id="atpAiPreviewBox" class="mt-3 hidden space-y-3 rounded-xl border border-violet-200 bg-white p-4"></div>
        </x-admin::card>

        {{-- Matriks & Editor ATP Interaktif (Ganjil / Genap / Belum Teralokasi) --}}
        <x-admin::card title="Matriks &amp; Editor Urutan ATP per Semester" icon="ri ri-table-line" padding="p-0">
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                        Terpilih: <strong id="atpSelectedCount">{{ $approvedTps->count() }}</strong> TP · <strong id="atpDraftTotalJp">{{ $totalJpAtp }}</strong> JP
                    </span>
                    <button type="button" onclick="applyAtpTabelManual(true)"
                            class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 cursor-pointer">
                        <i class="ri ri-draft-line"></i> Simpan Draft ATP
                    </button>
                    <button type="button" onclick="applyAtpTabelManual(false)"
                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 cursor-pointer">
                        <i class="ri ri-save-line"></i> Terapkan Perubahan ATP
                    </button>
                </div>
            </x-slot:actions>

            @if($approvedTps->isEmpty())
                <div class="px-5 py-10 text-center text-xs text-slate-500">
                    <i class="ri ri-focus-3-line mb-2 text-3xl text-slate-300"></i>
                    <p class="font-bold text-slate-700">Belum ada Tujuan Pembelajaran berstatus Disetujui pada scope ini.</p>
                    <p class="mt-1">Buat atau setujui TP di halaman Tujuan Pembelajaran terlebih dahulu.</p>
                    <a href="{{ route('cbt.guru.tujuan.index', array_filter(['id_guru' => $idGuruSelected ?: null, 'mapel_id' => $mapelSelected, 'tingkat' => $tingkatSelected ?: null])) }}"
                       class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-1.5 font-semibold text-white hover:bg-primary-700">
                        <i class="ri ri-arrow-left-line"></i> Buka Tujuan Pembelajaran
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[820px] divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="w-10 px-3 py-3 text-center">
                                    <input type="checkbox" id="atpCheckAll" checked onchange="pilihSemuaTpAtp(this.checked)" class="h-4 w-4 rounded border-slate-300 text-primary-600">
                                </th>
                                <th class="w-24 px-3 py-3">Kode</th>
                                <th class="w-20 px-2 py-3 text-center">Kelas</th>
                                <th class="px-3 py-3">Rumusan Tujuan Pembelajaran &amp; Dimensi</th>
                                <th class="w-36 px-3 py-3">Semester ATP</th>
                                <th class="w-28 px-2 py-3 text-center">Urutan</th>
                                <th class="w-24 px-3 py-3 text-center">Alokasi JP</th>
                            </tr>
                        </thead>
                        <tbody id="atpEditorBody" class="divide-y divide-slate-100">
                            @foreach(['ganjil' => ['Semester Ganjil', $tpGanjil], 'genap' => ['Semester Genap', $tpGenap], 'belum' => ['Belum Teralokasi ke ATP', $tpBelum]] as $semKey => [$semJudul, $semRows])
                                @if($semRows->isNotEmpty())
                                    <tr class="bg-slate-100/80">
                                        <td colspan="7" class="px-4 py-2 text-[11px] font-bold uppercase tracking-wider text-slate-700">
                                            <i class="ri {{ $semKey === 'belum' ? 'ri-time-line text-amber-600' : 'ri-bookmark-3-line text-violet-600' }} mr-1"></i>
                                            {{ $semJudul }} ({{ $semRows->count() }} TP &middot; {{ $semRows->sum(fn ($t) => (int) ($t->jp ?? 0)) }} JP)
                                        </td>
                                    </tr>
                                    @foreach($semRows as $idx => $tp)
                                        @php
                                            $semVal = $semKey === 'genap' ? 'Genap' : 'Ganjil';
                                            $urutanVal = ($tp->urutan !== null && (int) $tp->urutan > 0) ? (int) $tp->urutan : ($idx + 1);
                                            $jpVal = ((int) ($tp->jp ?? 0) > 0) ? (int) $tp->jp : 4;
                                            $dimList = $tp->dimensiProfilList();
                                        @endphp
                                        <tr class="atp-tp-row hover:bg-slate-50/70 align-top"
                                            data-tp-id="{{ $tp->id }}"
                                            data-tp-kode="{{ $tp->kode ?: ('TP-'.$tp->id) }}"
                                            data-tp-tingkat="{{ $tp->tingkat ?? '' }}">
                                            <td class="px-3 py-3 text-center">
                                                <input type="checkbox" class="atp-row-check h-4 w-4 rounded border-slate-300 text-primary-600" checked onchange="recalcAtpManualTotals()">
                                            </td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono font-bold text-slate-700">{{ $tp->kode ?: '-' }}</span>
                                                @if($tp->level_kognitif)
                                                    <span class="mt-1 inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">{{ $tp->level_kognitif }}</span>
                                                @endif
                                            </td>
                                            <td class="px-2 py-3 text-center text-slate-600">
                                                {{ $tp->tingkat ? 'Kls ' . $tp->tingkat : ($tp->fase ? 'Fase ' . $tp->fase : '-') }}
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="font-medium leading-relaxed text-slate-800">{{ $tp->deskripsi }}</div>
                                                @if($tp->elemen_cp || $tp->materi_pokok)
                                                    <div class="mt-1 text-[11px] text-slate-500">
                                                        @if($tp->elemen_cp)<span><strong>Elemen:</strong> {{ $tp->elemen_cp }}</span>@endif
                                                        @if($tp->elemen_cp && $tp->materi_pokok) &middot; @endif
                                                        @if($tp->materi_pokok)<span><strong>Materi:</strong> {{ $tp->materi_pokok }}</span>@endif
                                                    </div>
                                                @endif
                                                @if($dimList !== [])
                                                    <div class="mt-1.5 flex flex-wrap gap-1">
                                                        @foreach($dimList as $dim)
                                                            <span class="inline-flex rounded-full border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700">{{ $dim }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="px-3 py-3">
                                                <select class="atp-row-semester {{ $inpSm }}" onchange="recalcAtpManualTotals()">
                                                    <option value="Ganjil" {{ $semVal === 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                                                    <option value="Genap" {{ $semVal === 'Genap' ? 'selected' : '' }}>Genap</option>
                                                </select>
                                            </td>
                                            <td class="px-2 py-3 text-center">
                                                <div class="inline-flex items-center gap-1">
                                                    <input type="number" min="1" max="200" value="{{ $urutanVal }}" class="atp-row-urutan w-14 rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-xs font-semibold text-slate-700">
                                                    <div class="flex flex-col gap-0.5">
                                                        <button type="button" onclick="geserRowAtp(this, -1)" class="rounded border border-slate-200 px-1 text-[10px] text-slate-500 hover:bg-slate-100" title="Naikkan"><i class="ri ri-arrow-up-s-line"></i></button>
                                                        <button type="button" onclick="geserRowAtp(this, 1)" class="rounded border border-slate-200 px-1 text-[10px] text-slate-500 hover:bg-slate-100" title="Turunkan"><i class="ri ri-arrow-down-s-line"></i></button>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-3 py-3 text-center">
                                                <input type="number" min="1" max="60" value="{{ $jpVal }}" oninput="recalcAtpManualTotals()" class="atp-row-jp w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-xs font-bold text-violet-700">
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin::card>

        {{-- Riwayat Versi ATP --}}
        <x-admin::card title="Riwayat Versi &amp; Draf ATP" icon="ri ri-history-line" padding="p-4">
            @if($riwayatAtp->isEmpty())
                <p class="text-xs text-slate-500">Belum ada versi ATP tersimpan untuk ruang lingkup ini. Simpan Draft atau Terapkan ATP untuk mencatat versi.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-3 py-2">Versi / Nama</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="px-3 py-2">Kelas / Fase</th>
                                <th class="px-3 py-2">Total JP</th>
                                <th class="px-3 py-2">Disusun Oleh</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($riwayatAtp as $v)
                                @php
                                    $vTone = match($v->status) {
                                        'applied' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                        'draft' => 'border-amber-200 bg-amber-50 text-amber-800',
                                        default => 'border-slate-200 bg-slate-100 text-slate-600',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-3 py-2.5">
                                        <div class="font-semibold text-slate-800">{{ $v->nama ?: ('Versi ATP #' . $v->id) }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $v->created_at?->format('d M Y H:i') }}</div>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase {{ $vTone }}">{{ $v->status }}</span>
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600">
                                        {{ $v->tingkat ? 'Kelas ' . $v->tingkat : '-' }} {{ $v->fase ? '· Fase ' . $v->fase : '' }}
                                    </td>
                                    <td class="px-3 py-2.5 font-bold text-violet-700">{{ $v->total_jp }} JP</td>
                                    <td class="px-3 py-2.5 text-slate-600">{{ $v->user?->name ?? '-' }}</td>
                                    <td class="px-3 py-2.5 text-right">
                                        <button type="button" onclick="pulihkanVersiAtpHalaman({{ $v->id }})"
                                                class="inline-flex items-center gap-1 rounded-lg border border-violet-200 bg-violet-50 px-2.5 py-1 text-[11px] font-semibold text-violet-700 hover:bg-violet-100 cursor-pointer">
                                            <i class="ri ri-history-line"></i> Terapkan Versi
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin::card>
    @endif
</div>

<script>
const ATP_CFG = {
    csrf: '{{ csrf_token() }}',
    mapelId: {{ (int) $mapelSelected }},
    idGuru: '{{ $idGuruSelected ?: '' }}',
    tingkat: '{{ $tingkatSelected }}',
    fase: '{{ $faseSelected }}',
    routes: {
        alut: '{{ route("cbt.guru.tujuan.alut") }}',
        alutApply: '{{ route("cbt.guru.tujuan.alut_apply") }}',
        terapkanVersi: '{{ route("cbt.guru.tujuan.atp_terapkan_versi", ["versi" => "__ID__"]) }}'
    }
};

let atpAiResult = null;

function escAtp(s) {
    return String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function hitungKuotaAtpHalaman(updateTargetInput) {
    const jpM = parseInt(document.getElementById('atpJpMinggu')?.value || '0', 10);
    const mEf = parseInt(document.getElementById('atpMingguEfektif')?.value || '0', 10);
    const info = document.getElementById('atpKuotaInfoText');
    if (!(jpM > 0 && mEf > 0)) return 0;
    const totalTersedia = jpM * mEf;
    const kuota80 = Math.max(2, Math.round(totalTersedia * 0.8));
    const cadangan20 = Math.max(0, totalTersedia - kuota80);
    if (info) {
        info.textContent = 'Total JP Efektif: ' + totalTersedia + ' JP · Kuota Maks TP (80%): ' + kuota80 + ' JP · Cadangan Asesmen & Proyek (20%): ' + cadangan20 + ' JP';
    }
    const targetEl = document.getElementById('atpJpTarget');
    if (updateTargetInput && targetEl) targetEl.value = String(kuota80);
    return totalTersedia;
}

function pilihSemuaTpAtp(checked) {
    document.querySelectorAll('.atp-row-check').forEach(function(cb) { cb.checked = !!checked; });
    const checkAll = document.getElementById('atpCheckAll');
    if (checkAll) checkAll.checked = !!checked;
    recalcAtpManualTotals();
}

function recalcAtpManualTotals() {
    let count = 0;
    let totalJp = 0;
    document.querySelectorAll('.atp-tp-row').forEach(function(tr) {
        const cb = tr.querySelector('.atp-row-check');
        if (cb && cb.checked) {
            count++;
            totalJp += parseInt(tr.querySelector('.atp-row-jp')?.value || '0', 10) || 0;
        }
    });
    const cntEl = document.getElementById('atpSelectedCount');
    const jpEl = document.getElementById('atpDraftTotalJp');
    if (cntEl) cntEl.textContent = String(count);
    if (jpEl) jpEl.textContent = String(totalJp);
}

function geserRowAtp(btn, delta) {
    const tr = btn.closest('tr.atp-tp-row');
    if (!tr) return;
    const inp = tr.querySelector('.atp-row-urutan');
    if (!inp) return;
    const cur = parseInt(inp.value || '1', 10) || 1;
    inp.value = String(Math.max(1, cur + delta));
}

async function generateAtpAiHalaman() {
    const rows = Array.from(document.querySelectorAll('.atp-tp-row')).filter(tr => tr.querySelector('.atp-row-check')?.checked);
    if (rows.length < 2) {
        Swal.fire('Peringatan', 'Centang minimal 2 TP Disetujui untuk menyusun ATP dengan AI.', 'warning');
        return;
    }
    const tpIds = rows.map(tr => parseInt(tr.dataset.tpId, 10)).filter(n => n > 0);
    const jpTarget = parseInt(document.getElementById('atpJpTarget')?.value || '0', 10);
    const jpTersedia = hitungKuotaAtpHalaman(false);
    if (!(jpTarget >= 2 && jpTarget <= 300)) {
        Swal.fire('Peringatan', 'Kuota JP ATP harus antara 2 dan 300 JP.', 'warning');
        return;
    }

    const btn = document.getElementById('btnAtpAiGenerate');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent"></span>Menyusun AI...';

    try {
        const res = await fetch(ATP_CFG.routes.alut, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': ATP_CFG.csrf },
            body: JSON.stringify({
                tp_ids: tpIds,
                mapel_id: ATP_CFG.mapelId,
                jp_total: jpTarget,
                jp_tersedia: jpTersedia > 0 ? jpTersedia : null,
                tingkat: ATP_CFG.tingkat || null,
                fase: ATP_CFG.fase || null,
                catatan: (document.getElementById('atpCatatan')?.value || '').trim(),
                id_guru: ATP_CFG.idGuru || null,
            })
        });
        const d = await res.json().catch(() => ({}));
        if (!res.ok || !d.success || !d.data) {
            Swal.fire('Gagal', d.message || 'AI gagal menyusun ATP.', 'error');
            return;
        }
        atpAiResult = d.data;
        renderAtpAiPreviewHalaman(d.data);
    } catch (e) {
        Swal.fire('Error', 'Gagal menghubungi layanan AI.', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = orig;
    }
}

function renderAtpAiPreviewHalaman(data) {
    const box = document.getElementById('atpAiPreviewBox');
    if (!box) return;
    box.classList.remove('hidden');

    let html = '<div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5 text-xs">'
        + '<div><span class="font-bold text-violet-800">Preview Hasil AI (' + escAtp(data.total_jp || 0) + ' JP)</span>'
        + (data.catatan ? '<p class="mt-0.5 text-[11px] text-slate-600">' + escAtp(data.catatan) + '</p>' : '')
        + '</div>'
        + '<div class="flex gap-2">'
        + '<button type="button" onclick="terapkanAtpAiHalaman(true)" class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 cursor-pointer"><i class="ri ri-draft-line mr-1"></i>Simpan Draft</button>'
        + '<button type="button" onclick="terapkanAtpAiHalaman(false)" class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer"><i class="ri ri-save-line mr-1"></i>Terapkan ATP</button>'
        + '</div></div>';

    (data.alur || []).forEach(function(sem) {
        html += '<div class="rounded-xl border border-slate-200 overflow-hidden">'
            + '<div class="flex items-center justify-between bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-800">'
            + '<span>Semester ' + escAtp(sem.semester || '-') + '</span>'
            + '<span class="text-violet-700">' + escAtp(sem.total_jp || 0) + ' JP</span></div>'
            + '<table class="w-full text-left text-xs"><thead><tr class="border-b border-slate-100 text-[10px] uppercase text-slate-400">'
            + '<th class="px-3 py-1.5">#</th><th class="px-2 py-1.5">Kode</th><th class="px-2 py-1.5">TP</th><th class="px-2 py-1.5 text-center">JP</th><th class="px-3 py-1.5">Alasan Urutan</th></tr></thead><tbody>';
        (sem.items || []).forEach(function(it) {
            html += '<tr class="border-b border-slate-50 align-top">'
                + '<td class="px-3 py-1.5 text-slate-400">' + escAtp(it.urutan) + '</td>'
                + '<td class="px-2 py-1.5 font-mono font-semibold text-slate-700">' + escAtp(it.kode) + '</td>'
                + '<td class="px-2 py-1.5 text-slate-700">' + escAtp(it.tujuan) + '</td>'
                + '<td class="px-2 py-1.5 text-center font-bold text-violet-700">' + escAtp(it.jp) + '</td>'
                + '<td class="px-3 py-1.5 text-slate-500">' + escAtp(it.alasan) + '</td></tr>';
        });
        html += '</tbody></table></div>';
    });

    box.innerHTML = html;
}

async function kirimApplyAtp(alur, totalJp, draft, allowPartial) {
    Swal.fire({ title: draft ? 'Menyimpan Draft ATP...' : 'Menerapkan ATP...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    try {
        const res = await fetch(ATP_CFG.routes.alutApply, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': ATP_CFG.csrf },
            body: JSON.stringify({
                mapel_id: ATP_CFG.mapelId,
                alur: alur,
                jp_total: totalJp,
                allow_partial: !!allowPartial,
                mode: draft ? 'draft' : 'apply',
                id_guru: ATP_CFG.idGuru || null,
            })
        });
        const d = await res.json().catch(() => ({}));
        if (res.status === 422 && d.data && Array.isArray(d.data.tp_belum_masuk) && d.data.tp_belum_masuk.length > 0 && !allowPartial) {
            const c = await Swal.fire({
                title: 'ATP Parsial?',
                text: d.message || 'Sebagian TP belum masuk alur. Tetap terapkan parsial?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Terapkan Parsial',
                cancelButtonText: 'Batal'
            });
            if (c.isConfirmed) return kirimApplyAtp(alur, totalJp, draft, true);
            return;
        }
        if (!res.ok || !d.success) {
            Swal.fire('Gagal', d.message || 'Gagal menyimpan ATP.', 'error');
            return;
        }
        Swal.fire({ icon: 'success', title: 'Berhasil', text: d.message || 'ATP tersimpan.', timer: 1400, showConfirmButton: false })
            .then(() => location.reload());
    } catch (e) {
        Swal.fire('Error', 'Gagal menghubungi server.', 'error');
    }
}

function terapkanAtpAiHalaman(draft) {
    if (!atpAiResult || !(atpAiResult.alur || []).length) return;
    kirimApplyAtp(atpAiResult.alur, parseInt(atpAiResult.total_jp || 0, 10), !!draft, false);
}

function applyAtpTabelManual(draft) {
    const rows = Array.from(document.querySelectorAll('.atp-tp-row')).filter(tr => tr.querySelector('.atp-row-check')?.checked);
    if (!rows.length) {
        Swal.fire('Peringatan', 'Centang minimal 1 TP terlebih dahulu.', 'warning');
        return;
    }
    const perSemester = { Ganjil: [], Genap: [] };
    let totalJp = 0;
    let invalid = false;

    rows.forEach(function(tr) {
        const sem = tr.querySelector('.atp-row-semester')?.value === 'Genap' ? 'Genap' : 'Ganjil';
        const urutan = parseInt(tr.querySelector('.atp-row-urutan')?.value || '0', 10);
        const jp = parseInt(tr.querySelector('.atp-row-jp')?.value || '0', 10);
        if (!(jp >= 1 && jp <= 60) || !(urutan >= 1)) {
            invalid = true;
            return;
        }
        perSemester[sem].push({
            tp_id: parseInt(tr.dataset.tpId, 10),
            kode: tr.dataset.tpKode || '',
            jp: jp,
            urutan: urutan,
        });
        totalJp += jp;
    });

    if (invalid || totalJp < 2) {
        Swal.fire('Peringatan', 'Isi urutan (>=1), JP (1–60) per TP, dan total JP minimal 2.', 'warning');
        return;
    }

    ['Ganjil', 'Genap'].forEach(function(k) {
        perSemester[k].sort((a, b) => a.urutan - b.urutan);
    });

    const alur = ['Ganjil', 'Genap']
        .filter(k => perSemester[k].length > 0)
        .map(k => ({ semester: k, items: perSemester[k] }));

    kirimApplyAtp(alur, totalJp, !!draft, false);
}

async function pulihkanVersiAtpHalaman(versiId) {
    const resC = await Swal.fire({
        title: 'Terapkan Versi ATP Ini?',
        text: 'Urutan, JP, dan semester ATP pada TP terkait akan diperbarui sesuai versi ini.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Terapkan',
        cancelButtonText: 'Batal'
    });
    if (!resC.isConfirmed) return;

    Swal.fire({ title: 'Memulihkan Versi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    try {
        const res = await fetch(ATP_CFG.routes.terapkanVersi.replace('__ID__', versiId), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': ATP_CFG.csrf },
            body: JSON.stringify({ id_guru: ATP_CFG.idGuru || null })
        });
        const d = await res.json().catch(() => ({}));
        if (!res.ok || !d.success) {
            Swal.fire('Gagal', d.message || 'Gagal menerapkan versi ATP.', 'error');
            return;
        }
        Swal.fire({ icon: 'success', title: 'Dipulihkan', text: d.message || 'Versi ATP diterapkan.', timer: 1400, showConfirmButton: false })
            .then(() => location.reload());
    } catch (e) {
        Swal.fire('Error', 'Gagal menghubungi server.', 'error');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    hitungKuotaAtpHalaman(false);
    recalcAtpManualTotals();
});
</script>
@endsection
