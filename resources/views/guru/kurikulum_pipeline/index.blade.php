@extends('layouts.cbt_admin')

@section('title', 'Alur Kurikulum & Studio Perangkat Ajar')
@section('page-title', 'Alur Kurikulum')
@section('page-icon', 'ri-flow-chart')

@section('page-subtitle')
    <i class="ri ri-route-line mr-1"></i>CP &rarr; TP &rarr; ATP &rarr; KKTP &rarr; Pengalaman Belajar PM &rarr; Sebaran &rarr; Modul Ajar
@endsection

@section('content')
@php
    $inpSel = 'w-full cursor-pointer rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $inp = 'w-full rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-xs font-medium text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';
    $btnPrimary = 'inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50';
    $btnSuccess = 'inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50';
    $btnOutline = 'inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink transition hover:bg-surface-muted disabled:cursor-not-allowed disabled:opacity-50';
    $btnSky = 'inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-sky-300 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-800 transition hover:bg-sky-100 disabled:cursor-not-allowed disabled:opacity-50';
    $btnNext = 'inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-primary-200 bg-primary-50 px-3 py-1.5 text-xs font-semibold text-primary-700 transition hover:bg-primary-100';
    $toolbar = 'flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line bg-surface-muted/50 px-3 py-2 text-xs';

    $toneStatus = [
        'selesai' => ['variant' => 'success', 'icon' => 'ri-checkbox-circle-line', 'label' => 'Selesai', 'dot' => 'bg-emerald-500'],
        'parsial' => ['variant' => 'info', 'icon' => 'ri-pie-chart-line', 'label' => 'Sebagian', 'dot' => 'bg-sky-500'],
        'proses' => ['variant' => 'warning', 'icon' => 'ri-time-line', 'label' => 'Diproses', 'dot' => 'bg-amber-500'],
        'belum' => ['variant' => 'secondary', 'icon' => 'ri-moon-line', 'label' => 'Belum', 'dot' => 'bg-slate-400'],
        'kosong' => ['variant' => 'secondary', 'icon' => 'ri-file-unknow-line', 'label' => 'Kosong', 'dot' => 'bg-slate-300'],
    ];

    $labelStatusTp = [
        'draft' => 'Draf', 'approved' => 'Disetujui', 'rejected' => 'Ditolak',
        'revision' => 'Revisi', 'submitted' => 'Diajukan',
    ];
    $variantStatusTp = [
        'draft' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        'revision' => 'warning',
        'submitted' => 'info',
    ];

    $paramsTujuan = $data ? array_filter([
        'mapel_id' => $data['subject_id'] ?: null,
        'tingkat' => $data['tingkat'] !== '' ? $data['tingkat'] : null,
        'semester' => $data['semester_id'] ?: null,
    ]) : [];

    $namaMapelScope = $data ? ($subjects->firstWhere('id', $data['subject_id'])?->name ?? '-') : null;
    $namaTahunScope = $data ? ($tahunList->firstWhere('id', $data['tahun_id'])?->year ?? $data['tahun_id']) : null;
    $namaSemesterScope = $data ? ($semesterList->firstWhere('id', $data['semester_id'])?->semester ?? $data['semester_id']) : null;
    $opsiFaseFilter = $opsiFaseAktif ?? ['D' => 'Fase D', 'E' => 'Fase E', 'F' => 'Fase F'];
@endphp

<div class="fade-in-up space-y-4">

    {{-- ── Filter Scope ──────────────────────────────────────────────────────── --}}
    <div class="rounded-card border border-line bg-surface p-3.5 shadow-card">
        <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-ink-muted">
                <i class="ri ri-filter-3-line text-primary-600" aria-hidden="true"></i>Scope Alur
            </span>
            <span class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted">
                <span><i class="ri ri-refresh-line mr-1" aria-hidden="true"></i>Perubahan filter langsung memuat ulang</span>
                <a href="{{ route('cbt.guru.kurikulum.index') }}" class="font-semibold text-primary hover:underline">
                    <i class="ri ri-restart-line mr-1" aria-hidden="true"></i>Atur Ulang
                </a>
            </span>
        </div>
        <form method="GET" action="{{ route('cbt.guru.kurikulum.index') }}" class="grid grid-cols-2 items-end gap-2.5 sm:grid-cols-3 {{ ($bebas ?? false) ? 'xl:grid-cols-6' : 'lg:grid-cols-5' }}" aria-label="Filter scope alur kurikulum">
            @if($bebas ?? false)
            <div>
                <label class="{{ $lbl }}" for="id_guru">Guru</label>
                <select id="id_guru" name="id_guru" class="{{ $inpSel }}" onchange="this.form.submit()">
                    <option value="">-- Pilih Guru --</option>
                    @foreach($gurus as $g)
                        <option value="{{ $g->id }}" {{ (int) $idGuruSelected === (int) $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div>
                <label class="{{ $lbl }}" for="mapel_id">Mata Pelajaran</label>
                <select id="mapel_id" name="mapel_id" class="{{ $inpSel }}" required onchange="this.form.submit()">
                    <option value="">-- Pilih Mapel --</option>
                    @foreach($subjects as $s)
                        <option value="{{ $s->id }}" {{ (int) $mapelSelected === (int) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $lbl }}" for="tingkat">Kelas</label>
                <select id="tingkat" name="tingkat" class="{{ $inpSel }}" onchange="this.form.submit()">
                    <option value="">-- Semua --</option>
                    @foreach($tingkatList as $t)
                        <option value="{{ $t }}" {{ (string) $tingkatSelected === (string) $t ? 'selected' : '' }}>Kelas {{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $lbl }}" for="fase">Fase</label>
                <select id="fase" name="fase" class="{{ $inpSel }}" onchange="this.form.submit()">
                    <option value="">Otomatis</option>
                    @foreach($opsiFaseFilter as $f => $fLabel)
                        <option value="{{ $f }}" {{ (string) $faseSelected === (string) $f ? 'selected' : '' }}>{{ $fLabel }}</option>
                    @endforeach
                    @if($faseSelected !== '' && ! isset($opsiFaseFilter[$faseSelected]))
                        <option value="{{ $faseSelected }}" selected>Fase {{ $faseSelected }}</option>
                    @endif
                </select>
            </div>
            <div>
                <label class="{{ $lbl }}" for="tahun_id">Tahun Ajaran</label>
                <select id="tahun_id" name="tahun_id" class="{{ $inpSel }}" onchange="this.form.submit()">
                    @foreach($tahunList as $th)
                        <option value="{{ $th->id }}" {{ (int) $tahunSelected === (int) $th->id ? 'selected' : '' }}>
                            {{ $th->year ?: $th->name }}{{ $th->is_active ? ' (aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $lbl }}" for="semester_id">Semester</label>
                <select id="semester_id" name="semester_id" class="{{ $inpSel }}" onchange="this.form.submit()">
                    @foreach($semesterList as $sm)
                        <option value="{{ $sm->id }}" {{ (int) $semesterSelected === (int) $sm->id ? 'selected' : '' }}>
                            {{ ucfirst((string) $sm->semester) }}{{ $sm->is_active ? ' (aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    @if($perluPilihGuru ?? false)
        <div class="flex items-start gap-3 rounded-card border border-sky-500/25 bg-sky-500/10 px-4 py-3.5 text-sm text-sky-800 dark:text-sky-300">
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-sky-500/15 text-base"><i class="ri ri-user-search-line" aria-hidden="true"></i></span>
            <div>
                <p class="font-bold">Pilih guru terlebih dahulu</p>
                <p class="mt-0.5 text-xs leading-relaxed">Setelah guru dipilih, atur mata pelajaran dan kelas pada filter di atas untuk melihat alur kurikulum dan membuka Studio Perangkat Ajar.</p>
            </div>
        </div>
    @elseif($perluPilihMapel ?? false)
        <div class="flex items-start gap-3 rounded-card border border-sky-500/25 bg-sky-500/10 px-4 py-3.5 text-sm text-sky-800 dark:text-sky-300">
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-sky-500/15 text-base"><i class="ri ri-book-open-line" aria-hidden="true"></i></span>
            <div>
                <p class="font-bold">Pilih mata pelajaran untuk memulai</p>
                <p class="mt-0.5 text-xs leading-relaxed">Alur CP &rarr; TP &rarr; ATP &rarr; KKTP &rarr; Pengalaman Belajar &rarr; Sebaran &rarr; Modul Ajar akan dimuat sesuai mata pelajaran, kelas, dan semester yang dipilih.</p>
            </div>
        </div>
    @elseif($data)
        @php
            $belumSelesai = collect($data['tahap'])->first(fn ($t) => $t['status'] !== 'selesai');
            $totalTahap = count($data['tahap']);
            $selesaiCount = collect($data['tahap'])->where('status', 'selesai')->count();
            $persenAlur = $totalTahap > 0 ? (int) round($selesaiCount / $totalTahap * 100) : 0;
            $tahapLinks = [
                'cp' => ($bebas ?? false) ? ['url' => route('cbt.quality.capaian.index', ['mapel_id' => $data['subject_id']]), 'label' => 'Kelola CP'] : null,
                'tp' => ['url' => route('cbt.guru.tujuan.index', $paramsTujuan), 'label' => 'Buka TP'],
                'atp' => ['url' => route('cbt.guru.atp.index', array_filter(['id_guru' => $idGuruSelected ?: null, 'mapel_id' => $data['subject_id'], 'tingkat' => $data['tingkat'] !== '' ? $data['tingkat'] : null, 'tahun_id' => $data['tahun_id']])), 'label' => 'Halaman ATP'],
                'sebaran' => ['url' => route('cbt.guru.sebaran.index', array_filter(['mapel_id' => $data['subject_id'], 'tingkat' => $data['tingkat'] !== '' ? $data['tingkat'] : null])), 'label' => 'Buka Sebaran'],
            ];
            $tahapValues = [
                'cp' => $data['cp']['total'].' CP',
                'tp' => $data['tp']['total'].' TP',
                'atp' => $data['atp']['atp_lengkap'].'/'.$data['atp']['tp_berlaku'],
                'sebaran' => $data['sebaran']['total'].' Dok',
            ];
        @endphp

        {{-- ── Ringkasan 4 Tahap Ringkas + Status Strip ──────────────────────────── --}}
        <div class="rounded-card border border-line bg-surface p-3.5 shadow-card space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-ink-strong">{{ $namaMapelScope }}</span>
                    @if($data['tingkat'] !== '')
                        <span class="rounded-full bg-surface-muted px-2 py-0.5 font-semibold text-ink">Kelas {{ $data['tingkat'] }}</span>
                    @endif
                    @if($data['fase'] !== '')
                        <span class="rounded-full bg-primary-50 px-2 py-0.5 font-semibold text-primary-700">Fase {{ $data['fase'] }}</span>
                    @endif
                    <span class="text-ink-muted">{{ ucfirst((string) $namaSemesterScope) }} · {{ $namaTahunScope }}</span>
                </div>
                @if($belumSelesai)
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[0.7rem] font-semibold text-amber-800">
                        <i class="ri ri-error-warning-line"></i>Tahap berikutnya: {{ $belumSelesai['nama'] }} ({{ $belumSelesai['ringkas'] }})
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-[0.7rem] font-semibold text-emerald-800">
                        <i class="ri ri-checkbox-circle-line"></i>Alur lengkap siap dipakai
                    </span>
                @endif
            </div>

            <div>
                <div class="h-1.5 overflow-hidden rounded-full bg-surface-muted" role="progressbar" aria-valuenow="{{ $persenAlur }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres alur kurikulum">
                    <div class="h-full rounded-full {{ $persenAlur === 100 ? 'bg-emerald-500' : 'bg-primary-500' }} transition-all" style="width: {{ $persenAlur }}%"></div>
                </div>
                <p class="mt-1 text-[0.7rem] text-ink-muted">{{ $selesaiCount }} dari {{ $totalTahap }} tahap selesai ({{ $persenAlur }}%). Studio di bawah melanjutkan tahap yang belum selesai.</p>
            </div>

            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-4">
                @foreach($data['tahap'] as $t)
                    @php
                        $key = $t['key'];
                        $tone = $toneStatus[$t['status']] ?? $toneStatus['belum'];
                        $tLink = $tahapLinks[$key] ?? null;
                    @endphp
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-line bg-surface-muted/40 px-3 py-2 transition hover:border-primary-300 hover:shadow-xs">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 text-[0.7rem] font-bold text-ink-strong">
                                <span class="h-2 w-2 shrink-0 rounded-full {{ $tone['dot'] }}"></span>
                                <span class="truncate">{{ $t['nama'] }}</span>
                                <span class="shrink-0 rounded-full bg-surface px-1.5 py-px text-[0.62rem] font-semibold text-ink-muted ring-1 ring-line">{{ $tone['label'] }}</span>
                            </div>
                            <div class="mt-0.5 flex items-center gap-1.5 text-[0.7rem] text-ink-muted">
                                <strong class="text-ink-strong">{{ $tahapValues[$key] ?? '-' }}</strong>
                                <span>·</span>
                                <span class="truncate">{{ $t['ringkas'] }}</span>
                            </div>
                        </div>
                        @if($tLink)
                            <a href="{{ $tLink['url'] }}" class="shrink-0 rounded-lg border border-line bg-surface px-2 py-1 text-[0.68rem] font-semibold text-primary transition hover:border-primary-300 hover:bg-primary-50">
                                {{ $tLink['label'] }}
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>

            @php
                $semuaBelumTercakup = collect($data['cp']['baris'] ?? [])->where('tercakup', false);
                $belumTercakup = $semuaBelumTercakup->take(3);
                $sisaBelumTercakup = max(0, $semuaBelumTercakup->count() - $belumTercakup->count());
            @endphp
            @if($belumTercakup->isNotEmpty() || $data['tp']['total'] > 0 || $data['sebaran']['daftar']->isNotEmpty())
                <details class="group rounded-lg border border-line bg-surface-muted/30 px-3 py-1.5 text-xs">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 font-semibold text-ink-muted hover:text-ink [&::-webkit-details-marker]:hidden">
                        <span>Lihat rincian ringkasan (CP belum tercakup, status TP &amp; dokumen Sebaran)</span>
                        <i class="ri ri-arrow-down-s-line shrink-0 transition-transform group-open:rotate-180" aria-hidden="true"></i>
                    </summary>
                    <div class="mt-2 grid grid-cols-1 gap-3 border-t border-line pt-2.5 md:grid-cols-3 text-xs">
                        <div>
                            <div class="mb-1 font-bold text-ink-strong">CP Belum Tercakup</div>
                            @forelse($belumTercakup as $baris)
                                <div class="text-ink-muted">• {{ $baris['cp']->kode }} — {{ \Illuminate\Support\Str::limit($baris['elemen'] ?: (string) $baris['cp']->deskripsi, 55) }}</div>
                            @empty
                                <div class="text-emerald-700">Seluruh CP pada scope tercakup.</div>
                            @endforelse
                            @if($sisaBelumTercakup > 0)
                                <div class="mt-1 font-semibold text-amber-700">+ {{ $sisaBelumTercakup }} CP lain belum tercakup — lengkapi lewat Studio atau halaman TP.</div>
                            @endif
                        </div>
                        <div>
                            <div class="mb-1 font-bold text-ink-strong">Ringkasan TP ({{ $data['tp']['total'] }})</div>
                            <div class="flex flex-wrap gap-1">
                                @if((int) $data['tp']['total'] === 0)
                                    <span class="text-ink-muted">Belum ada TP pada scope ini.</span>
                                @endif
                                @foreach(['draft' => 'Draf', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'revision' => 'Revisi', 'submitted' => 'Diajukan'] as $k => $label)
                                    @php $n = (int) ($data['tp']['status_counts'][$k] ?? 0); @endphp
                                    @if($n > 0)
                                        <x-admin::badge :variant="$variantStatusTp[$k] ?? 'secondary'" size="xs">{{ $label }} {{ $n }}</x-admin::badge>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <div class="mb-1 font-bold text-ink-strong">Dokumen Sebaran ({{ $data['sebaran']['total'] }})</div>
                            @forelse($data['sebaran']['daftar']->take(5) as $seb)
                                <div>
                                    <a href="{{ route('cbt.guru.sebaran.show', $seb) }}" class="font-semibold text-primary hover:underline">{{ $seb->kode_sebaran }}</a>
                                    <span class="text-ink-muted">· {{ $seb->labelStatus() }}</span>
                                </div>
                            @empty
                                <div class="text-ink-muted">Belum ada dokumen Sebaran.</div>
                            @endforelse
                            @if($data['sebaran']['daftar']->count() > 5)
                                <div class="mt-1 text-ink-muted">+ {{ $data['sebaran']['daftar']->count() - 5 }} dokumen lain — lihat semuanya di halaman Sebaran.</div>
                            @endif
                        </div>
                    </div>
                </details>
            @endif
        </div>

        {{-- ══════════════════════════════════════════════════════════════════════ --}}
        {{-- STUDIO PERANGKAT AJAR AI TERPADU (6 TAB RELASIONAL)                   --}}
        {{-- ══════════════════════════════════════════════════════════════════════ --}}
        @if(! empty($studio))
        <div id="kurikulumStudio" x-data="kurikulumStudio()" class="scroll-mt-16 rounded-card border border-line bg-surface shadow-card overflow-clip">
            {{-- Header Studio & Navigasi Tab (lengket di bawah navbar agar tab selalu terjangkau) --}}
            <div class="sticky top-16 z-20 border-b border-line bg-surface px-4 pt-3 pb-2.5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="grid size-7 place-items-center rounded-lg bg-primary-600/15 text-primary-600">
                            <i class="ri ri-sparkling-2-line text-sm" aria-hidden="true"></i>
                        </span>
                        <h3 class="text-sm font-bold text-ink-strong">Studio Perangkat Ajar AI Terpadu</h3>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <template x-if="busy">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-300 bg-sky-50 px-3 py-0.5 font-semibold text-sky-800">
                                <i class="ri ri-loader-4-line animate-spin" aria-hidden="true"></i>
                                <span x-text="busyLabel"></span>
                            </span>
                        </template>
                    </div>
                </div>

                {{-- 6 Tab Navigasi: geser horizontal di layar kecil, nomor langkah + tanda selesai --}}
                <div class="mt-2.5 flex gap-1.5 overflow-x-auto pb-1 lg:flex-wrap lg:overflow-visible" role="tablist" aria-label="Tahap Studio Perangkat Ajar">
                    @php
                        $tabsStudio = [
                            ['id' => 0, 'label' => 'Input & CP', 'title' => 'Input parameter dan pilih CP acuan', 'icon' => 'ri-book-open-line', 'badge' => 'cpRows.length', 'done' => 'cpRows.length > 0'],
                            ['id' => 1, 'label' => 'TP & ATP', 'title' => 'TP & ATP (kuota 80% JP)', 'icon' => 'ri-route-line', 'badge' => 'tpRows.length', 'done' => 'hasSavedTp()'],
                            ['id' => 2, 'label' => 'KKTP 4 Level', 'title' => 'KKTP rubrik 4 level', 'icon' => 'ri-scales-3-line', 'badge' => null, 'done' => "savedTpRows().some(t => t.kktp_rubrik && t.kktp_rubrik.mahir)"],
                            ['id' => 3, 'label' => 'Pengalaman PM', 'title' => 'Pengalaman Belajar Pembelajaran Mendalam', 'icon' => 'ri-mental-health-line', 'badge' => 'pbRows.length', 'done' => 'pbRows.length > 0'],
                            ['id' => 4, 'label' => 'Sebaran & Modul', 'title' => 'Sebaran Materi & Modul Ajar AI', 'icon' => 'ri-file-list-3-line', 'badge' => 'modulRows.length', 'done' => 'modulRows.length > 0'],
                            ['id' => 5, 'label' => 'Dimensi & Ekspor', 'title' => 'Dimensi Profil & Ekspor Excel 8-Sheet', 'icon' => 'ri-file-excel-2-line', 'badge' => null, 'done' => null],
                        ];
                    @endphp
                    @foreach($tabsStudio as $tb)
                        <button type="button" role="tab" id="studio-tab-{{ $tb['id'] }}" aria-controls="studio-panel-{{ $tb['id'] }}"
                                :aria-selected="tab === {{ $tb['id'] }}"
                                @click="goToTab({{ $tb['id'] }})"
                                @keydown.arrow-right.prevent="goToTab(Math.min(5, tab + 1), true)"
                                @keydown.arrow-left.prevent="goToTab(Math.max(0, tab - 1), true)"
                                :class="tab === {{ $tb['id'] }} ? 'bg-primary-600 text-white border-primary-600 shadow-xs' : 'bg-surface text-ink border-line hover:bg-surface-muted'"
                                class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition"
                                title="{{ $tb['title'] }}">
                            <span class="grid size-5 shrink-0 place-items-center rounded-full text-[0.65rem] font-bold"
                                  :class="tab === {{ $tb['id'] }} ? 'bg-white/20 text-white' : 'bg-surface-muted text-ink-muted'">{{ $tb['id'] + 1 }}</span>
                            <i class="{{ $tb['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $tb['label'] }}</span>
                            @if(!empty($tb['badge']))
                                <span x-show="{{ $tb['badge'] }} > 0"
                                      :class="tab === {{ $tb['id'] }} ? 'bg-white/20 text-white' : 'bg-surface-muted text-ink-muted'"
                                      class="rounded-full px-1.5 py-0.2 text-[0.65rem] font-bold"
                                      x-text="{{ $tb['badge'] }}"></span>
                            @endif
                            @if(!empty($tb['done']))
                                <span x-show="{{ $tb['done'] }} && tab !== {{ $tb['id'] }}" x-cloak
                                      class="inline-flex items-center gap-0.5 text-[0.65rem] font-bold text-emerald-600" title="Sudah ada isian">
                                    <i class="ri ri-checkbox-circle-fill" aria-hidden="true"></i>
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Status Banner --}}
            <template x-if="notice.text">
                <div role="status" aria-live="polite" class="mx-4 mt-3 flex items-start justify-between gap-2 rounded-lg border px-3.5 py-2 text-xs"
                     :class="notice.type === 'error' ? 'border-rose-300 bg-rose-50 text-rose-900' : (notice.type === 'success' ? 'border-emerald-300 bg-emerald-50 text-emerald-900' : 'border-sky-300 bg-sky-50 text-sky-900')">
                    <div class="flex items-start gap-2">
                        <i class="ri mt-0.5 shrink-0" :class="notice.type === 'error' ? 'ri-error-warning-line' : (notice.type === 'success' ? 'ri-checkbox-circle-line' : 'ri-information-line')"></i>
                        <span x-text="notice.text"></span>
                    </div>
                    <button type="button" class="cursor-pointer font-bold opacity-60 hover:opacity-100" @click="notice.text = ''" aria-label="Tutup pesan">&times;</button>
                </div>
            </template>

            <div class="p-4">

                {{-- ── TAB 1: INPUT & CP ACUAN ──────────────────────────────── --}}
                <section x-show="tab === 0" x-cloak id="studio-panel-0" role="tabpanel" aria-labelledby="studio-tab-0" class="space-y-3.5">
                    <div>
                        <h4 class="text-sm font-bold text-ink-strong">1. Input &amp; CP Acuan</h4>
                        <p class="mt-0.5 text-xs text-ink-muted">Atur kuota JP, lalu pilih Master CP yang akan diturunkan menjadi TP. Langkah berikutnya memakai CP terpilih ini.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4 items-end">
                        <div>
                            <label class="{{ $lbl }}" for="st_jp_minggu">JP / Minggu</label>
                            <input type="number" min="1" max="16" id="st_jp_minggu" x-model.number="jpPerMinggu" class="{{ $inp }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}" for="st_minggu_efektif">Minggu Efektif</label>
                            <input type="number" min="1" max="30" id="st_minggu_efektif" x-model.number="mingguEfektif" class="{{ $inp }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}" for="st_jumlah_tp">Target Jumlah TP</label>
                            <input type="number" min="0" max="30" id="st_jumlah_tp" x-model.number="jumlahTpRequest" placeholder="0 = otomatis" class="{{ $inp }}">
                        </div>
                        <div class="flex h-full items-center rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs text-sky-950">
                            <span><span class="font-bold">Kuota:</span> <strong x-text="jpTersedia()"></strong> JP · Maks TP (80%): <strong class="text-primary-700" x-text="jpMaksTp()"></strong> JP</span>
                        </div>
                    </div>

                    <div>
                        <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-ink-strong">Master CP Terdaftar (<span x-text="cpRows.length"></span>) <span class="font-normal text-ink-muted">· terpilih <span x-text="selectedCpIds.length"></span></span></span>
                            <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <button type="button" x-show="cpRows.length > 0"
                                        @click="selectedCpIds = (selectedCpIds.length === cpRows.length ? [] : cpRows.map(c => c.id))"
                                        class="cursor-pointer text-xs font-semibold text-primary hover:underline">
                                    <span x-text="selectedCpIds.length === cpRows.length ? 'Kosongkan Semua' : 'Pilih Semua'">Pilih Semua</span>
                                </button>
                                @if($bebas ?? false)
                                    <a href="{{ route('cbt.quality.capaian.index', ['view' => 'html', 'mapel_id' => $data['subject_id']]) }}" class="text-xs font-semibold text-primary hover:underline">
                                        + Kelola / Generate CP AI
                                    </a>
                                @endif
                            </span>
                        </div>

                        <template x-if="cpRows.length > 0">
                            <div class="max-h-52 space-y-1.5 overflow-y-auto rounded-lg border border-line bg-surface-muted/40 p-2">
                                <template x-for="cp in cpRows" :key="cp.id">
                                    <label class="flex cursor-pointer items-start gap-2 rounded-lg border p-2 text-xs transition hover:border-primary-400"
                                           :class="selectedCpIds.includes(cp.id) ? 'border-primary-400 bg-primary-50/70' : 'border-line bg-surface'">
                                        <input type="checkbox" :value="cp.id" x-model="selectedCpIds" class="mt-0.5 h-3.5 w-3.5 rounded border-line-strong text-primary-600">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <code class="font-mono font-bold text-primary" x-text="cp.kode"></code>
                                                <span class="rounded bg-surface-muted px-1.5 py-0.5 text-[0.68rem] font-semibold text-ink-muted" x-text="cp.elemen_cp || 'Umum'"></span>
                                            </div>
                                            <div class="mt-0.5 text-ink leading-snug line-clamp-2" x-text="cp.deskripsi"></div>
                                        </div>
                                    </label>
                                </template>
                            </div>
                        </template>
                        <template x-if="cpRows.length === 0">
                            <div class="flex items-start gap-2.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-900">
                                <i class="ri ri-error-warning-line mt-0.5 shrink-0 text-sm" aria-hidden="true"></i>
                                <span><strong>Belum ada Master CP</strong> untuk mapel &amp; fase ini. Tempel teks CP resmi pada opsi di bawah untuk menurunkan TP, atau kelola Master CP bila tersedia.</span>
                            </div>
                        </template>
                    </div>

                    <details :open="cpRows.length === 0" class="group rounded-lg border border-line bg-surface-muted/30 p-3">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-xs font-semibold text-ink-strong [&::-webkit-details-marker]:hidden">
                            <span>Opsi Teks CP Manual &amp; Catatan Konteks AI (opsional)</span>
                            <i class="ri ri-arrow-down-s-line shrink-0 transition-transform group-open:rotate-180" aria-hidden="true"></i>
                        </summary>
                        <div class="mt-2.5 grid grid-cols-1 gap-2.5 md:grid-cols-2">
                            <div>
                                <label class="{{ $lbl }}" for="st_cp_text">Teks CP Manual (menimpa pilihan Master CP jika diisi)</label>
                                <textarea id="st_cp_text" rows="2" x-model="cpText" class="{{ $inp }}" placeholder="Tempel teks CP resmi..."></textarea>
                            </div>
                            <div>
                                <label class="{{ $lbl }}" for="st_catatan_tp">Catatan / Fokus Konteks Lokal</label>
                                <textarea id="st_catatan_tp" rows="2" x-model="catatanTp" class="{{ $inp }}" placeholder="Misal: konteks sekolah atau penekanan materi..."></textarea>
                            </div>
                        </div>
                    </details>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                        <button type="button" @click="generateTpAi()" :disabled="busy" class="{{ $btnPrimary }}">
                            <i class="ri" :class="busy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'" aria-hidden="true"></i>
                            <span>Susun Draf TP + ATP dengan AI</span>
                        </button>
                        <button type="button" @click="goToTab(1)" class="{{ $btnNext }}">
                            <span>Lanjut: TP &amp; ATP</span><i class="ri ri-arrow-right-line" aria-hidden="true"></i>
                        </button>
                    </div>
                </section>

                {{-- ── TAB 2: TP & ATP (EDITABLE + KUOTA 80% JP) ─────────────── --}}
                <section x-show="tab === 1" x-cloak id="studio-panel-1" role="tabpanel" aria-labelledby="studio-tab-1" class="space-y-3.5">
                    <div>
                        <h4 class="text-sm font-bold text-ink-strong">2. TP &amp; ATP (80% JP)</h4>
                        <p class="mt-0.5 text-xs text-ink-muted">Periksa draf hasil AI atau tambah baris manual, atur urutan, dimensi, semester, dan JP — lalu simpan. Total JP TP tidak boleh melewati kuota 80%.</p>
                    </div>
                    <div class="{{ $toolbar }}">
                        <div class="flex flex-wrap items-center gap-3">
                            <span>TP: <strong x-text="tpRows.length"></strong></span>
                            <span>Tersedia: <strong x-text="jpTersedia()"></strong> JP</span>
                            <span :class="totalJpTp() > jpMaksTp() ? 'font-bold text-amber-700' : 'font-semibold text-primary-700'">
                                Terpakai: <strong x-text="totalJpTp()"></strong> / <span x-text="jpMaksTp()"></span> JP (80%)
                            </span>
                            <span :class="(jpTersedia() - totalJpTp()) < 0 ? 'font-bold text-rose-600' : 'text-emerald-700'">
                                Cadangan: <strong x-text="jpTersedia() - totalJpTp()"></strong> JP
                            </span>
                            <span class="basis-full">
                                <span class="block h-1.5 overflow-hidden rounded-full bg-surface" role="progressbar" aria-label="Pemakaian kuota JP TP"
                                      :aria-valuenow="jpMaksTp() > 0 ? Math.min(100, Math.round(totalJpTp() / jpMaksTp() * 100)) : 0" aria-valuemin="0" aria-valuemax="100">
                                    <span class="block h-full rounded-full transition-all"
                                          :class="totalJpTp() > jpMaksTp() ? 'bg-rose-500' : 'bg-primary-500'"
                                          :style="'width:' + (jpMaksTp() > 0 ? Math.min(100, totalJpTp() / jpMaksTp() * 100) : 0) + '%'"></span>
                                </span>
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="tambahBarisTp()" class="{{ $btnOutline }}">
                                <i class="ri ri-add-line" aria-hidden="true"></i> Tambah Baris
                            </button>
                            <button type="button" @click="susunAtpAi()" :disabled="busy || !hasSavedTp()" class="{{ $btnSky }}">
                                <i class="ri" :class="busy ? 'ri-loader-4-line animate-spin' : 'ri-route-line'" aria-hidden="true"></i> Susun ATP (AI)
                            </button>
                            <button type="button" @click="simpanTpAtp()" :disabled="busy || tpRows.length === 0" class="{{ $btnSuccess }}">
                                <i class="ri" :class="busy ? 'ri-loader-4-line animate-spin' : 'ri-save-3-line'" aria-hidden="true"></i> Simpan TP &amp; ATP
                            </button>
                        </div>
                    </div>

                    <div class="max-h-[65vh] overflow-auto rounded-lg border border-line">
                        <table class="w-full border-collapse text-xs">
                            <thead class="sticky top-0 z-10 border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted shadow-xs">
                                <tr>
                                    <th class="w-12 px-2 py-2 text-center">#</th>
                                    <th class="w-24 px-2 py-2 text-left">Kode</th>
                                    <th class="w-40 px-2 py-2 text-left">Elemen &amp; Materi</th>
                                    <th class="min-w-[240px] px-2 py-2 text-left">Tujuan Pembelajaran</th>
                                    <th class="w-48 px-2 py-2 text-left">Dimensi Profil</th>
                                    <th class="w-28 px-2 py-2 text-left">Semester</th>
                                    <th class="w-16 px-2 py-2 text-center">JP</th>
                                    <th class="w-10 px-2 py-2 text-center"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <template x-if="tpRows.length === 0">
                                    <tr><td colspan="8" class="px-4 py-10 text-center text-ink-muted">
                                        <i class="ri ri-route-line mb-1.5 block text-2xl text-ink-muted/60" aria-hidden="true"></i>
                                        <span class="font-semibold text-ink">Belum ada TP.</span><br>
                                        Susun draf dengan AI di langkah 1, atau klik <strong>Tambah Baris</strong> untuk menulis manual.
                                    </td></tr>
                                </template>
                                <template x-for="(tp, idx) in tpRows" :key="idx">
                                    <tr class="align-top hover:bg-surface-muted/40">
                                        <td class="px-1.5 py-1.5"><input type="number" min="1" x-model.number="tp.urutan" :aria-label="'Urutan TP ke-' + (idx + 1)" class="{{ $inp }} text-center"></td>
                                        <td class="px-1.5 py-1.5"><input type="text" maxlength="20" x-model="tp.kode" :aria-label="'Kode TP ' + (tp.kode || (idx + 1))" class="{{ $inp }} font-mono uppercase"></td>
                                        <td class="space-y-1 px-1.5 py-1.5">
                                            <input type="text" maxlength="100" x-model="tp.elemen_cp" placeholder="Elemen CP" :aria-label="'Elemen CP TP ' + (tp.kode || (idx + 1))" class="{{ $inp }}">
                                            <input type="text" maxlength="255" x-model="tp.materi_pokok" placeholder="Topik / Materi" :aria-label="'Topik materi TP ' + (tp.kode || (idx + 1))" class="{{ $inp }}">
                                        </td>
                                        <td class="px-1.5 py-1.5"><textarea rows="2" x-model="tp.deskripsi" :aria-label="'Tujuan Pembelajaran ' + (tp.kode || (idx + 1))" class="{{ $inp }} resize-y"></textarea></td>
                                        <td class="px-1.5 py-1.5">
                                            <div class="flex flex-wrap gap-1">
                                                <template x-for="dim in dimensiMaster" :key="dim">
                                                    <button type="button" @click="toggleDimensi(tp, dim)" :title="dim"
                                                            :class="hasDimensi(tp, dim) ? 'border-primary-500 bg-primary-600/15 text-primary-700 font-semibold' : 'border-line bg-surface text-ink-muted hover:border-primary-300'"
                                                            class="cursor-pointer rounded border px-1.5 py-0.5 text-left text-[0.64rem] leading-tight transition"
                                                            :aria-pressed="hasDimensi(tp, dim)" x-text="dim"></button>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="px-1.5 py-1.5">
                                            <select x-model.number="tp.atp_semester_id" :aria-label="'Semester ATP TP ' + (tp.kode || (idx + 1))" class="{{ $inpSel }}">
                                                <template x-for="sm in semestersTahun" :key="sm.id">
                                                    <option :value="sm.id" x-text="sm.semester"></option>
                                                </template>
                                            </select>
                                        </td>
                                        <td class="px-1.5 py-1.5"><input type="number" min="1" max="50" x-model.number="tp.jp" :aria-label="'JP TP ' + (tp.kode || (idx + 1))"
                                   :class="tpRows.slice(0, idx + 1).reduce((acc, r) => acc + Math.max(0, Number(r.jp || 0)), 0) > jpMaksTp() ? 'ring-2 ring-rose-400' : ''"
                                   :aria-invalid="tpRows.slice(0, idx + 1).reduce((acc, r) => acc + Math.max(0, Number(r.jp || 0)), 0) > jpMaksTp()"
                                   :title="tpRows.slice(0, idx + 1).reduce((acc, r) => acc + Math.max(0, Number(r.jp || 0)), 0) > jpMaksTp() ? 'Kumulatif JP sampai baris ini melewati kuota 80%' : null"
                                   class="{{ $inp }} text-center"></td>
                                        <td class="px-1.5 py-1.5 text-center">
                                            <button type="button" @click="hapusBarisTp(idx)" class="inline-flex size-7 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-600 hover:text-white" title="Hapus baris TP" aria-label="Hapus baris TP">
                                                <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5">
                        <button type="button" @click="goToTab(0)" class="{{ $btnOutline }}"><i class="ri ri-arrow-left-line" aria-hidden="true"></i> Input &amp; CP</button>
                        <button type="button" @click="goToTab(2)" class="{{ $btnNext }}">Lanjut: KKTP 4 Level<i class="ri ri-arrow-right-line" aria-hidden="true"></i></button>
                    </div>
                </section>

                {{-- ── TAB 3: KKTP RUBRIK 4 LEVEL ───────────────────────────── --}}
                <section x-show="tab === 2" x-cloak id="studio-panel-2" role="tabpanel" aria-labelledby="studio-tab-2" class="space-y-3.5">
                    <div>
                        <h4 class="text-sm font-bold text-ink-strong">3. KKTP Rubrik 4 Level</h4>
                        <p class="mt-0.5 text-xs text-ink-muted">Rubrik per TP: Belum Layak, Layak, Cakap, dan Mahir, dilengkapi Teknik Asesmen. Generate AI per batch, lalu periksa dan simpan.</p>
                    </div>
                    <div class="{{ $toolbar }}">
                        <span><strong>Rubrik 4 Level:</strong> Belum Layak · Layak · Cakap · Mahir + Teknik Asesmen.</span>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="generateKktpAi()" :disabled="busy || !hasSavedTp()" class="{{ $btnPrimary }}">
                                <i class="ri" :class="busy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'" aria-hidden="true"></i>
                                <span>Generate KKTP (AI Batch)</span>
                            </button>
                            <button type="button" @click="simpanKktp()" :disabled="busy || !hasSavedTp()" class="{{ $btnSuccess }}">
                                <i class="ri ri-save-3-line" aria-hidden="true"></i> Simpan Rubrik
                            </button>
                        </div>
                    </div>

                    <div class="max-h-[65vh] overflow-auto rounded-lg border border-line">
                        <table class="w-full border-collapse text-xs">
                            <thead class="sticky top-0 z-10 border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted shadow-xs">
                                <tr>
                                    <th class="w-48 px-2.5 py-2 text-left">Kode &amp; TP</th>
                                    <th class="min-w-[150px] px-2 py-2 text-left">Belum Layak</th>
                                    <th class="min-w-[150px] px-2 py-2 text-left">Layak</th>
                                    <th class="min-w-[150px] px-2 py-2 text-left">Cakap</th>
                                    <th class="min-w-[150px] px-2 py-2 text-left">Mahir</th>
                                    <th class="w-36 px-2 py-2 text-left">Asesmen</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <template x-if="!hasSavedTp()">
                                    <tr><td colspan="6" class="px-4 py-10 text-center text-ink-muted">
                                        <i class="ri ri-scales-3-line mb-1.5 block text-2xl text-ink-muted/60" aria-hidden="true"></i>
                                        <span class="font-semibold text-ink">Belum ada TP tersimpan.</span><br>
                                        Simpan TP pada langkah 2 (TP &amp; ATP) terlebih dahulu, lalu kembali ke sini.
                                    </td></tr>
                                </template>
                                <template x-for="tp in savedTpRows()" :key="tp.id">
                                    <tr class="align-top">
                                        <td class="px-2.5 py-2">
                                            <code class="font-mono font-bold text-primary" x-text="tp.kode"></code>
                                            <div class="mt-0.5 text-[0.7rem] leading-snug text-ink line-clamp-3" x-text="tp.deskripsi"></div>
                                        </td>
                                        <td class="px-1.5 py-1.5"><textarea rows="3" x-model="tp.kktp_rubrik.belum_layak" :aria-label="'KKTP Belum Layak ' + tp.kode" class="{{ $inp }} resize-y"></textarea></td>
                                        <td class="px-1.5 py-1.5"><textarea rows="3" x-model="tp.kktp_rubrik.layak" :aria-label="'KKTP Layak ' + tp.kode" class="{{ $inp }} resize-y"></textarea></td>
                                        <td class="px-1.5 py-1.5"><textarea rows="3" x-model="tp.kktp_rubrik.cakap" :aria-label="'KKTP Cakap ' + tp.kode" class="{{ $inp }} resize-y"></textarea></td>
                                        <td class="px-1.5 py-1.5"><textarea rows="3" x-model="tp.kktp_rubrik.mahir" :aria-label="'KKTP Mahir ' + tp.kode" class="{{ $inp }} resize-y"></textarea></td>
                                        <td class="px-1.5 py-1.5"><textarea rows="3" x-model="tp.kktp_rubrik.teknik_asesmen" :aria-label="'Teknik asesmen ' + tp.kode" class="{{ $inp }} resize-y"></textarea></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5">
                        <button type="button" @click="goToTab(1)" class="{{ $btnOutline }}"><i class="ri ri-arrow-left-line" aria-hidden="true"></i> TP &amp; ATP</button>
                        <button type="button" @click="goToTab(3)" class="{{ $btnNext }}">Lanjut: Pengalaman PM<i class="ri ri-arrow-right-line" aria-hidden="true"></i></button>
                    </div>
                </section>

                {{-- ── TAB 4: PENGALAMAN BELAJAR PM ─────────────────────────── --}}
                <section x-show="tab === 3" x-cloak id="studio-panel-3" role="tabpanel" aria-labelledby="studio-tab-3" class="space-y-3.5">
                    <div>
                        <h4 class="text-sm font-bold text-ink-strong">4. Pengalaman Belajar PM</h4>
                        <p class="mt-0.5 text-xs text-ink-muted">Pembelajaran Mendalam per topik: Memahami, Mengaplikasikan, Merefleksikan, dan Kemitraan. Hasil tersimpan disinkronkan ke Sebaran.</p>
                    </div>
                    <div class="{{ $toolbar }}">
                        <span><strong>Pembelajaran Mendalam:</strong> Memahami, Mengaplikasikan, Merefleksikan &amp; Kemitraan.</span>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="generatePengalamanAi()" :disabled="busy || !hasSavedTp()" class="{{ $btnPrimary }}">
                                <i class="ri" :class="busy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'" aria-hidden="true"></i>
                                <span>Generate PM (AI Batch)</span>
                            </button>
                            <button type="button" @click="simpanPengalaman()" :disabled="busy || pbRows.length === 0" class="{{ $btnSuccess }}">
                                <i class="ri ri-save-3-line" aria-hidden="true"></i> Simpan &amp; Sinkron
                            </button>
                        </div>
                    </div>

                    <div class="max-h-[65vh] overflow-auto rounded-lg border border-line">
                        <table class="w-full border-collapse text-xs">
                            <thead class="sticky top-0 z-10 border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted shadow-xs">
                                <tr>
                                    <th class="w-40 px-2.5 py-2 text-left">TP &amp; Topik</th>
                                    <th class="min-w-[180px] px-2 py-2 text-left">Memahami</th>
                                    <th class="min-w-[180px] px-2 py-2 text-left">Mengaplikasikan</th>
                                    <th class="min-w-[180px] px-2 py-2 text-left">Merefleksikan</th>
                                    <th class="min-w-[160px] px-2 py-2 text-left">Kemitraan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <template x-if="pbRows.length === 0">
                                    <tr><td colspan="5" class="px-4 py-10 text-center text-ink-muted">
                                        <i class="ri ri-mental-health-line mb-1.5 block text-2xl text-ink-muted/60" aria-hidden="true"></i>
                                        <span class="font-semibold text-ink">Belum ada pengalaman belajar.</span><br>
                                        Simpan TP pada langkah 2, lalu klik <strong>Generate PM</strong> pada bilah di atas.
                                    </td></tr>
                                </template>
                                <template x-for="(pb, idx) in pbRows" :key="idx">
                                    <tr class="align-top">
                                        <td class="px-2.5 py-2">
                                            <code class="font-mono font-bold text-primary" x-text="pb.kode_tp"></code>
                                            <div class="mt-0.5 font-semibold text-ink-strong" x-text="pb.topik"></div>
                                        </td>
                                        <td class="px-1.5 py-1.5"><textarea rows="3" x-model="pb.memahami" :aria-label="'Memahami ' + pb.kode_tp" class="{{ $inp }} resize-y"></textarea></td>
                                        <td class="px-1.5 py-1.5"><textarea rows="3" x-model="pb.mengaplikasikan" :aria-label="'Mengaplikasikan ' + pb.kode_tp" class="{{ $inp }} resize-y"></textarea></td>
                                        <td class="px-1.5 py-1.5"><textarea rows="3" x-model="pb.merefleksikan" :aria-label="'Merefleksikan ' + pb.kode_tp" class="{{ $inp }} resize-y"></textarea></td>
                                        <td class="px-1.5 py-1.5"><textarea rows="3" x-model="pb.kemitraan" :aria-label="'Kemitraan ' + pb.kode_tp" class="{{ $inp }} resize-y"></textarea></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5">
                        <button type="button" @click="goToTab(2)" class="{{ $btnOutline }}"><i class="ri ri-arrow-left-line" aria-hidden="true"></i> KKTP 4 Level</button>
                        <button type="button" @click="goToTab(4)" class="{{ $btnNext }}">Lanjut: Sebaran &amp; Modul<i class="ri ri-arrow-right-line" aria-hidden="true"></i></button>
                    </div>
                </section>

                {{-- ── TAB 5: SEBARAN MATERI & MODUL AJAR AI ─────────────────── --}}
                <section x-show="tab === 4" x-cloak id="studio-panel-4" role="tabpanel" aria-labelledby="studio-tab-4" class="space-y-4">
                    <div>
                        <h4 class="text-sm font-bold text-ink-strong">5. Sebaran &amp; Modul Ajar AI</h4>
                        <p class="mt-0.5 text-xs text-ink-muted">Susun Sebaran Materi (RPE) terlebih dahulu, lalu tautkan sebarannya saat menyusun Modul Ajar dari TP terpilih. Keduanya berjalan berdampingan.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="rounded-xl border border-line bg-surface-muted/30 p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-ink-strong">
                                    <i class="ri ri-calendar-check-line mr-1 text-primary-600"></i>1. Sebaran Materi (RPE)
                                </h4>
                                <a href="{{ route('cbt.guru.sebaran.index') }}" class="text-[0.72rem] font-semibold text-primary hover:underline">Semua Sebaran</a>
                            </div>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="{{ $lbl }}" for="st_seb_nama">Nama Dokumen (opsional)</label>
                                    <input type="text" id="st_seb_nama" x-model="sebaranForm.nama_dokumen" placeholder="Otomatis dari mapel &amp; semester" class="{{ $inp }}">
                                </div>
                                <div>
                                    <label class="{{ $lbl }}" for="st_seb_tot_m">Total Minggu</label>
                                    <input type="number" min="10" max="26" id="st_seb_tot_m" x-model.number="sebaranForm.total_minggu_semester" class="{{ $inp }}">
                                </div>
                                <div>
                                    <label class="{{ $lbl }}" for="st_seb_non_m">Non-Efektif</label>
                                    <input type="number" min="0" max="10" id="st_seb_non_m" x-model.number="sebaranForm.minggu_tidak_efektif" class="{{ $inp }}">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="{{ $lbl }}" for="st_seb_fokus">Fokus Materi (opsional)</label>
                                    <input type="text" id="st_seb_fokus" x-model="sebaranForm.fokus_materi" placeholder="Penekanan topik/proyek..." class="{{ $inp }}">
                                </div>
                                <p class="text-[0.7rem] text-ink-muted sm:col-span-2">
                                    <i class="ri ri-calculator-line mr-1" aria-hidden="true"></i>Minggu efektif: <strong class="text-ink-strong" x-text="Math.max(0, (Number(sebaranForm.total_minggu_semester) || 0) - (Number(sebaranForm.minggu_tidak_efektif) || 0))">16</strong>
                                    (= total minggu dikurangi minggu non-efektif)
                                </p>
                            </div>
                            <button type="button" @click="generateSebaranAi()" :disabled="busy || !hasSavedTp()" class="{{ $btnPrimary }}">
                                <i class="ri" :class="busy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'" aria-hidden="true"></i>
                                <span>Susun Sebaran Materi (AI)</span>
                            </button>

                            <template x-if="sebaranRows.length > 0">
                                <div class="space-y-1 border-t border-line pt-2 text-xs">
                                    <template x-for="sb in sebaranRows" :key="sb.id">
                                        <div class="flex items-center justify-between gap-2 rounded-lg border border-line bg-surface px-2.5 py-1.5">
                                            <span class="truncate font-semibold text-ink-strong" x-text="sb.kode_sebaran + ' · ' + sb.nama_dokumen"></span>
                                            <a :href="'{{ url('cbt/sebaran') }}/' + sb.id" class="shrink-0 font-semibold text-primary hover:underline">Detail</a>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <div class="rounded-xl border border-line bg-surface-muted/30 p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-ink-strong">
                                    <i class="ri ri-book-open-line mr-1 text-emerald-600"></i>2. Generate Modul Ajar AI
                                </h4>
                                <a href="{{ route('cbt.guru.modul_ajar.index', ['subject_id' => $data['subject_id']]) }}" class="text-[0.72rem] font-semibold text-primary hover:underline">Daftar Modul</a>
                            </div>

                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="{{ $lbl }}" for="st_mod_judul">Judul / Topik (opsional)</label>
                                    <input type="text" id="st_mod_judul" x-model="modulForm.judul" placeholder="Otomatis dari materi pokok TP" class="{{ $inp }}">
                                </div>
                                <div>
                                    <label class="{{ $lbl }}" for="st_mod_model">Model Pembelajaran</label>
                                    <select id="st_mod_model" x-model.number="modulForm.model_pembelajaran_id" class="{{ $inpSel }}">
                                        <template x-for="m in modelsMaster" :key="m.id"><option :value="m.id" x-text="m.nama"></option></template>
                                    </select>
                                </div>
                                <div>
                                    <label class="{{ $lbl }}" for="st_mod_tpl">Template Standar</label>
                                    <select id="st_mod_tpl" x-model.number="modulForm.modul_template_id" class="{{ $inpSel }}">
                                        <template x-for="tpl in templatesMaster" :key="tpl.id"><option :value="tpl.id" x-text="tpl.nama"></option></template>
                                    </select>
                                </div>
                                <div>
                                    <label class="{{ $lbl }}" for="st_mod_seb">Tautan Sebaran (opsional)</label>
                                    <select id="st_mod_seb" x-model="modulForm.sebaran_id" class="{{ $inpSel }}">
                                        <option value="">-- Tanpa Sebaran --</option>
                                        <template x-for="sb in sebaranRows" :key="sb.id"><option :value="sb.id" x-text="sb.kode_sebaran + ' - ' + sb.nama_dokumen"></option></template>
                                    </select>
                                </div>
                                <div>
                                    <label class="{{ $lbl }}" for="st_mod_pert">Pertemuan (1–6)</label>
                                    <input type="number" min="1" max="6" id="st_mod_pert" x-model.number="modulForm.jumlah_pertemuan" class="{{ $inp }}">
                                </div>
                            </div>

                            <div>
                                <div class="mb-1 flex items-center justify-between text-xs">
                                    <span class="font-semibold text-ink-muted">Pilih TP (<span x-text="modulForm.tp_ids.length"></span>):</span>
                                    <button type="button" @click="toggleSemuaTpModul()" class="cursor-pointer font-semibold text-primary hover:underline">
                                        <span x-text="(savedTpRows().length > 0 && modulForm.tp_ids.length === savedTpRows().length) ? 'Batal Semua' : 'Pilih Semua'">Pilih Semua</span>
                                    </button>
                                </div>
                                <div class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-line bg-surface p-2 text-xs">
                                    <template x-if="!hasSavedTp()"><div class="px-1 py-2 text-center text-ink-muted">Belum ada TP tersimpan — simpan TP pada langkah 2 terlebih dahulu.</div></template>
                                    <template x-for="tp in savedTpRows()" :key="tp.id">
                                        <label class="flex cursor-pointer items-start gap-2 rounded p-1.5 transition hover:bg-surface-muted"
                                               :class="modulForm.tp_ids.includes(tp.id) ? 'bg-primary-50/70 ring-1 ring-primary-200' : ''"
                                               :title="tp.deskripsi">
                                            <input type="checkbox" :value="tp.id" x-model="modulForm.tp_ids" class="mt-0.5 h-3.5 w-3.5 shrink-0 rounded border-line-strong text-primary-600">
                                            <span class="min-w-0 flex-1 line-clamp-2 leading-snug"><strong class="font-mono text-primary" x-text="tp.kode"></strong> — <span x-text="tp.materi_pokok || tp.deskripsi"></span></span>
                                        </label>
                                    </template>
                                </div>
                            </div>

                            <button type="button" @click="generateModulAi()" :disabled="busy || modulForm.tp_ids.length === 0" class="{{ $btnSuccess }}">
                                <i class="ri" :class="busy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-2-line'" aria-hidden="true"></i>
                                <span>Susun Modul Ajar Lengkap (AI)</span>
                            </button>

                            <template x-if="modulRows.length > 0">
                                <div class="space-y-1 border-t border-line pt-2 text-xs">
                                    <template x-for="md in modulRows" :key="md.id">
                                        <div class="flex items-center justify-between gap-2 rounded-lg border border-line bg-surface px-2.5 py-1.5">
                                            <span class="truncate font-semibold text-ink-strong" x-text="md.judul"></span>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <a :href="'{{ url('cbt/modul-ajar') }}/' + md.id" class="font-semibold text-primary hover:underline">Buka</a>
                                                <a :href="'{{ url('cbt/modul-ajar') }}/' + md.id + '/export/docx'" class="font-semibold text-sky-700 hover:underline">.docx</a>
                                                <a :href="'{{ url('cbt/modul-ajar') }}/' + md.id + '/export/pdf'" class="font-semibold text-rose-700 hover:underline">.pdf</a>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5">
                        <button type="button" @click="goToTab(3)" class="{{ $btnOutline }}"><i class="ri ri-arrow-left-line" aria-hidden="true"></i> Pengalaman PM</button>
                        <button type="button" @click="goToTab(5)" class="{{ $btnNext }}">Lanjut: Dimensi &amp; Ekspor<i class="ri ri-arrow-right-line" aria-hidden="true"></i></button>
                    </div>
                </section>

                {{-- ── TAB 6: DIMENSI & EKSPOR EXCEL 8-SHEET ────────────────── --}}
                <section x-show="tab === 5" x-cloak id="studio-panel-5" role="tabpanel" aria-labelledby="studio-tab-5" class="space-y-3.5">
                    <div>
                        <h4 class="text-sm font-bold text-ink-strong">6. Dimensi &amp; Ekspor Excel</h4>
                        <p class="mt-0.5 text-xs text-ink-muted">Periksa sebaran Dimensi Profil Lulusan pada TP, lalu unduh Paket Perangkat Ajar lengkap (8 sheet) untuk keperluan administrasi.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="overflow-x-auto rounded-lg border border-line">
                            <table class="w-full border-collapse text-xs">
                                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Dimensi Profil Lulusan</th>
                                        <th class="w-40 px-3 py-2 text-left">Sebaran</th>
                                        <th class="w-16 px-3 py-2 text-center">TP</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    <template x-if="dimensiMaster.length === 0">
                                        <tr><td colspan="3" class="px-3 py-6 text-center text-ink-muted">Belum ada master dimensi profil.</td></tr>
                                    </template>
                                    <template x-for="d in dimensiSummary()" :key="d.nama">
                                        <tr>
                                            <td class="px-3 py-1.5 font-medium text-ink-strong" x-text="d.nama"></td>
                                            <td class="px-3 py-1.5">
                                                <span class="block h-2 overflow-hidden rounded-full bg-surface-muted" role="img" :aria-label="d.nama + ': ' + d.count + ' TP'">
                                                    <span class="block h-full rounded-full transition-all" :class="d.count > 0 ? 'bg-primary-500' : 'bg-transparent'" :style="'width:' + (dimensiSummaryMax() > 0 ? Math.round(d.count / dimensiSummaryMax() * 100) : 0) + '%'"></span>
                                                </span>
                                            </td>
                                            <td class="px-3 py-1.5 text-center font-bold" :class="d.count > 0 ? 'text-primary-600' : 'text-ink-muted'" x-text="d.count"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <form method="POST" action="{{ route('cbt.guru.kurikulum.studio.export_excel') }}" class="space-y-3 rounded-xl border border-line bg-surface-muted/30 p-3.5">
                            @csrf
                            <input type="hidden" name="mapel_id" value="{{ $data['subject_id'] }}">
                            <input type="hidden" name="teacher_id" value="{{ $idGuruSelected }}">
                            <input type="hidden" name="tingkat" value="{{ $data['tingkat'] }}">
                            <input type="hidden" name="fase" value="{{ $data['fase'] }}">
                            <input type="hidden" name="tahun_id" value="{{ $data['tahun_id'] }}">
                            <input type="hidden" name="semester_id" value="{{ $data['semester_id'] }}">
                            <input type="hidden" name="jp_per_minggu" :value="jpPerMinggu">
                            <input type="hidden" name="minggu_efektif" :value="mingguEfektif">

                            <h4 class="text-xs font-bold uppercase tracking-wider text-ink-strong">
                                <i class="ri ri-file-excel-2-line mr-1 text-emerald-600"></i>Paket Perangkat Ajar (.xlsx — 8 Sheet)
                            </h4>
                            <p class="text-[0.72rem] text-ink-muted">
                                Berisi: <code>CP</code>, <code>TP</code>, <code>ATP</code> (<code>SUMIFS</code>), <code>KKTP</code>, <code>Pengalaman Belajar PM</code>, <code>Sebaran Dimensi</code> (<code>COUNTIF</code>), <code>Rekap KKTP</code>, dan <code>Catatan</code>.
                            </p>

                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div>
                                    <label class="{{ $lbl }}" for="st_xl_kelas">Daftar Siswa Kelas (opsional)</label>
                                    <select id="st_xl_kelas" name="classroom_id" class="{{ $inpSel }}">
                                        <option value="">-- Daftar manual --</option>
                                        @foreach(($studio['classrooms'] ?? []) as $cls)
                                            <option value="{{ $cls->id }}">{{ $cls->name }} (Kls {{ $cls->level }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="{{ $lbl }}" for="st_xl_thr">Level Minimal Tercapai</label>
                                    <select id="st_xl_thr" name="level_minimal" class="{{ $inpSel }}">
                                        <option value="1">1 = Belum Layak</option>
                                        <option value="2" selected>2 = Layak</option>
                                        <option value="3">3 = Cakap</option>
                                        <option value="4">4 = Mahir</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="{{ $lbl }}" for="st_xl_nama">Nama Siswa Manual (1 baris per nama)</label>
                                <textarea id="st_xl_nama" name="student_names" rows="3" class="{{ $inp }}" placeholder="Andi Pratama&#10;Budi Santoso"></textarea>
                                <p class="mt-1 text-[0.7rem] text-ink-muted">Daftar dari kelas terpilih dipakai bila berisi siswa; daftar manual hanya dipakai bila kelas tidak dipilih/kosong.</p>
                            </div>

                            <button type="submit" class="{{ $btnSuccess }}">
                                <i class="ri ri-download-2-line" aria-hidden="true"></i> Unduh Excel (.xlsx)
                            </button>
                        </form>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5">
                        <button type="button" @click="goToTab(4)" class="{{ $btnOutline }}"><i class="ri ri-arrow-left-line" aria-hidden="true"></i> Sebaran &amp; Modul</button>
                        <span class="text-xs text-ink-muted">Selesai — paket dapat diunduh dari kartu ringkasan di atas atau bilah Alur Kurikulum pada halaman TP/ATP/Sebaran.</span>
                    </div>
                </section>

            </div>
        </div>
        @endif
    @endif

</div>
@endsection

@if(! empty($data) && ! empty($studio))
@push('scripts')
<script>
function kurikulumStudio() {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const scopeCtx = {
        mapel_id: {{ (int) $data['subject_id'] }},
        teacher_id: {{ (int) $idGuruSelected }},
        tingkat: @json((string) $data['tingkat']),
        fase: @json((string) $data['fase']),
        tahun_id: {{ (int) $data['tahun_id'] }},
        semester_id: {{ (int) $data['semester_id'] }},
    };

    const normalizeTp = function (row, idx) {
        const kr = row.kktp_rubrik || {};
        const pb = row.pengalaman_belajar || {};
        return {
            id: row.id || null,
            urutan: row.urutan || (idx + 1),
            kode: row.kode || '',
            cp_id: row.cp_id || null,
            kode_cp: row.kode_cp || '',
            elemen_cp: row.elemen_cp || '',
            materi_pokok: row.materi_pokok || '',
            deskripsi: row.deskripsi || '',
            level_kognitif: row.level_kognitif || 'C2',
            dimensi_profil: Array.isArray(row.dimensi_profil) ? row.dimensi_profil : [],
            jp: Number(row.jp || 2),
            atp_semester_id: Number(row.atp_semester_id || scopeCtx.semester_id || 0),
            semester_label: row.semester_label || 'Ganjil',
            kktp_rubrik: {
                belum_layak: kr.belum_layak || '',
                layak: kr.layak || '',
                cakap: kr.cakap || '',
                mahir: kr.mahir || '',
                teknik_asesmen: kr.teknik_asesmen || '',
            },
            pengalaman_belajar: pb,
        };
    };

    const initialCpRows = @json($studio['cp_rows']);
    const initialTpRows = @json($studio['tp_rows']).map(normalizeTp);
    const initialModels = @json($studio['models']);
    const initialTemplates = @json($studio['templates']);

    return {
        tab: 0,
        busy: false,
        busyLabel: 'Memproses dengan AI...',
        notice: { type: 'info', text: '' },
        cpRows: initialCpRows,
        selectedCpIds: initialCpRows.map(c => c.id),
        cpText: '',
        catatanTp: '',
        jpPerMinggu: 3,
        mingguEfektif: 18,
        jumlahTpRequest: 0,
        tpRows: initialTpRows,
        pbRows: @json($studio['pb_rows']),
        sebaranRows: @json($studio['sebaran_rows']),
        modulRows: @json($studio['modul_rows']),
        modelsMaster: initialModels,
        templatesMaster: initialTemplates,
        semestersTahun: @json($studio['semesters_tahun']),
        dimensiMaster: @json($studio['dimensi_master']),
        sebaranForm: {
            nama_dokumen: '',
            total_minggu_semester: 18,
            minggu_tidak_efektif: 2,
            fokus_materi: '',
        },
        modulForm: {
            judul: '',
            sebaran_id: '',
            model_pembelajaran_id: initialModels[0]?.id || '',
            modul_template_id: initialTemplates[0]?.id || '',
            jumlah_pertemuan: 2,
            tp_ids: initialTpRows.filter(t => t.id).slice(0, 2).map(t => t.id),
        },

        jpTersedia() {
            return Math.max(1, Number(this.jpPerMinggu || 1)) * Math.max(1, Number(this.mingguEfektif || 1));
        },
        jpMaksTp() {
            return Math.max(1, Math.floor(this.jpTersedia() * 0.8));
        },
        totalJpTp() {
            return this.tpRows.reduce((acc, r) => acc + Math.max(0, Number(r.jp || 0)), 0);
        },
        savedTpRows() {
            return this.tpRows.filter(r => Boolean(r.id));
        },
        hasSavedTp() {
            return this.savedTpRows().length > 0;
        },
        hasDimensi(tp, dim) {
            return Array.isArray(tp.dimensi_profil) && tp.dimensi_profil.includes(dim);
        },
        toggleDimensi(tp, dim) {
            if (!Array.isArray(tp.dimensi_profil)) tp.dimensi_profil = [];
            const idx = tp.dimensi_profil.indexOf(dim);
            if (idx >= 0) tp.dimensi_profil.splice(idx, 1);
            else tp.dimensi_profil.push(dim);
        },
        dimensiSummary() {
            return this.dimensiMaster.map(nama => ({
                nama,
                count: this.tpRows.filter(tp => this.hasDimensi(tp, nama)).length,
            }));
        },
        dimensiSummaryMax() {
            return Math.max(0, ...this.dimensiSummary().map(d => d.count));
        },
        tambahBarisTp() {
            const next = this.tpRows.length + 1;
            const prefix = scopeCtx.fase || scopeCtx.tingkat || 'TP';
            this.tpRows.push(normalizeTp({
                urutan: next,
                kode: prefix + '.' + next,
                atp_semester_id: scopeCtx.semester_id,
                jp: 2,
            }, this.tpRows.length));
        },
        hapusBarisTp(idx) {
            this.tpRows.splice(idx, 1);
        },
        toggleSemuaTpModul() {
            const allIds = this.savedTpRows().map(t => t.id);
            this.modulForm.tp_ids = this.modulForm.tp_ids.length === allIds.length ? [] : allIds;
        },
        setNotice(type, text) {
            this.notice = { type, text };
        },
        goToTab(n, fokusTab = false) {
            this.tab = n;
            requestAnimationFrame(() => {
                document.getElementById('kurikulumStudio')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                if (fokusTab) document.getElementById('studio-tab-' + n)?.focus({ preventScroll: true });
            });
        },
        async konfirmasiTimpa(pesan, judul) {
            if (window.cbtConfirm) {
                return await window.cbtConfirm(pesan, { title: judul || 'Timpa hasil saat ini?', okText: 'Ya, generate ulang', icon: 'warning' });
            }
            return window.confirm(pesan);
        },
        async postJson(url, payload, label) {
            this.busy = true;
            this.busyLabel = label || 'Memproses...';
            this.setNotice('info', '');
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(Object.assign({}, scopeCtx, payload)),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || json.success === false) {
                    const errMsg = json.message || 'Permintaan gagal diproses.';
                    this.setNotice('error', errMsg);
                    return null;
                }
                return json;
            } catch (e) {
                this.setNotice('error', 'Terjadi kesalahan jaringan.');
                return null;
            } finally {
                this.busy = false;
            }
        },
        async generateTpAi() {
            if (this.tpRows.length > 0 && ! await this.konfirmasiTimpa('Draf TP saat ini akan diganti hasil AI baru. Perubahan yang belum disimpan ikut hilang. Lanjutkan?', 'Susun ulang draf TP?')) return;
            const res = await this.postJson('{{ route("cbt.guru.kurikulum.studio.generate_tp") }}', {
                cp_ids: this.selectedCpIds,
                cp_text: this.cpText,
                catatan: this.catatanTp,
                jp_per_minggu: this.jpPerMinggu,
                minggu_efektif: this.mingguEfektif,
                jumlah: this.jumlahTpRequest,
            }, 'Menyusun draf TP + ATP (maks 80% JP) dengan Gemini AI...');
            if (!res) return;
            this.tpRows = (res.data.items || []).map(normalizeTp);
            this.goToTab(1);
            this.setNotice('success', res.message + ' Periksa atau edit lalu klik "Simpan TP & ATP".');
        },
        async simpanTpAtp() {
            const res = await this.postJson('{{ route("cbt.guru.kurikulum.studio.simpan_tp") }}', {
                items: this.tpRows,
            }, 'Menyimpan TP & alokasi ATP...');
            if (!res) return;
            this.tpRows = (res.data.rows || []).map(normalizeTp);
            if (this.modulForm.tp_ids.length === 0) {
                this.modulForm.tp_ids = this.savedTpRows().slice(0, 2).map(t => t.id);
            }
            this.setNotice('success', res.message);
        },
        async susunAtpAi() {
            if (! await this.konfirmasiTimpa('Urutan ATP dan pembagian JP saat ini akan disusun ulang oleh AI. Perubahan yang belum disimpan ikut hilang. Lanjutkan?', 'Susun ulang ATP?')) return;
            const res = await this.postJson('{{ route("cbt.guru.kurikulum.studio.susun_atp") }}', {
                jp_per_minggu: this.jpPerMinggu,
                minggu_efektif: this.mingguEfektif,
            }, 'Mengurutkan ATP & membagi JP (80%) dengan AI...');
            if (!res) return;
            this.tpRows = (res.data.rows || []).map(normalizeTp);
            this.setNotice('success', res.message);
        },
        async generateKktpAi() {
            if (this.savedTpRows().some(t => t.kktp_rubrik && (t.kktp_rubrik.belum_layak || t.kktp_rubrik.layak || t.kktp_rubrik.cakap || t.kktp_rubrik.mahir)) && ! await this.konfirmasiTimpa('Rubrik KKTP yang sudah terisi akan diganti hasil AI baru. Lanjutkan?', 'Generate ulang KKTP?')) return;
            const res = await this.postJson('{{ route("cbt.guru.kurikulum.studio.generate_kktp") }}', {
                tp_ids: this.savedTpRows().map(t => t.id),
            }, 'Menyusun rubrik KKTP 4 level per batch 6 TP...');
            if (!res) return;
            this.tpRows = (res.data.rows || []).map(normalizeTp);
            this.setNotice('success', res.message);
        },
        async simpanKktp() {
            const items = this.savedTpRows().map(t => ({
                tp_id: t.id,
                belum_layak: t.kktp_rubrik.belum_layak,
                layak: t.kktp_rubrik.layak,
                cakap: t.kktp_rubrik.cakap,
                mahir: t.kktp_rubrik.mahir,
                teknik_asesmen: t.kktp_rubrik.teknik_asesmen,
            }));
            const res = await this.postJson('{{ route("cbt.guru.kurikulum.studio.simpan_kktp") }}', { items }, 'Menyimpan rubrik KKTP...');
            if (res) this.setNotice('success', res.message);
        },
        async generatePengalamanAi() {
            if (this.pbRows.length > 0 && ! await this.konfirmasiTimpa('Pengalaman Belajar PM yang sudah terisi akan diganti hasil AI baru. Lanjutkan?', 'Generate ulang Pengalaman PM?')) return;
            const res = await this.postJson('{{ route("cbt.guru.kurikulum.studio.generate_pengalaman") }}', {
                tp_ids: this.savedTpRows().map(t => t.id),
            }, 'Menyusun pengalaman belajar Pembelajaran Mendalam per batch 6 topik...');
            if (!res) return;
            this.pbRows = res.data.pb_rows || [];
            this.setNotice('success', res.message);
        },
        async simpanPengalaman() {
            const res = await this.postJson('{{ route("cbt.guru.kurikulum.studio.simpan_pengalaman") }}', {
                items: this.pbRows,
            }, 'Menyimpan pengalaman belajar PM & menyinkronkan ke Sebaran...');
            if (res) this.setNotice('success', res.message);
        },
        async generateSebaranAi() {
            const res = await this.postJson('{{ route("cbt.guru.kurikulum.studio.generate_sebaran") }}', {
                nama_dokumen: this.sebaranForm.nama_dokumen,
                jp_per_minggu: this.jpPerMinggu,
                total_minggu_semester: this.sebaranForm.total_minggu_semester,
                minggu_tidak_efektif: this.sebaranForm.minggu_tidak_efektif,
                fokus_materi: this.sebaranForm.fokus_materi,
                use_ai: true,
            }, 'Menyusun Sebaran Materi RPE dengan AI...');
            if (!res) return;
            this.sebaranRows.unshift(res.data.sebaran);
            this.modulForm.sebaran_id = res.data.sebaran.id;
            this.setNotice('success', res.message);
        },
        async generateModulAi() {
            const res = await this.postJson('{{ route("cbt.guru.kurikulum.studio.generate_modul") }}', {
                sebaran_id: this.modulForm.sebaran_id || null,
                model_pembelajaran_id: this.modulForm.model_pembelajaran_id,
                modul_template_id: this.modulForm.modul_template_id,
                judul: this.modulForm.judul,
                jumlah_pertemuan: this.modulForm.jumlah_pertemuan,
                tp_ids: this.modulForm.tp_ids,
                academic_year_id: scopeCtx.tahun_id,
                academic_semester_id: scopeCtx.semester_id,
            }, 'Menyusun Modul Ajar lengkap (Unit, Identifikasi, Desain, Kegiatan, Asesmen, Lampiran) dengan AI...');
            if (!res) return;
            this.modulRows.unshift(res.data.modul);
            this.setNotice('success', res.message);
        },
    };
}
</script>
@endpush
@endif
