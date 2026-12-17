@extends('layouts.cbt_admin')

@section('title', 'Alur Kurikulum')
@section('page-title', 'Alur Kurikulum')
@section('page-icon', 'ri-flow-chart')

@section('page-subtitle')
    <i class="ri ri-route-line mr-1"></i>CP &rarr; TP &rarr; ATP &rarr; Sebaran Materi
@endsection

@section('content')
@php
    $inpSel = 'w-full cursor-pointer rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';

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
@endphp

<div class="fade-in-up">

    {{-- ── Filter Scope ─────────────────────────────────────────────────────── --}}
    <x-admin::card title="Filter Scope" icon="ri ri-filter-3-line" class="mb-4">
        <form method="GET" action="{{ route('cbt.guru.kurikulum.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6">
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
                    <option value="">-- Semua Kelas --</option>
                    @foreach($tingkatList as $t)
                        <option value="{{ $t }}" {{ (string) $tingkatSelected === (string) $t ? 'selected' : '' }}>Kelas {{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $lbl }}" for="fase">Fase</label>
                <select id="fase" name="fase" class="{{ $inpSel }}" onchange="this.form.submit()">
                    <option value="">-- Otomatis --</option>
                    @foreach(['A','B','C','D','E','F'] as $f)
                        <option value="{{ $f }}" {{ (string) $faseSelected === $f ? 'selected' : '' }}>Fase {{ $f }}</option>
                    @endforeach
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
                            {{ ucfirst((string) $sm->semester) }}{{ $sm->is_active ? ' (aktif)' : '' }}{{ $sm->academicYear?->year ? ' · '.$sm->academicYear->year : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap items-center gap-2 sm:col-span-2 md:col-span-3 xl:col-span-6">
                <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-filter-3-line">Terapkan Scope</x-admin::button>
                @if($data)
                    <span class="inline-flex flex-wrap items-center gap-1.5 text-xs text-ink-muted">
                        <span class="font-semibold text-ink">Scope:</span>
                        <x-admin::badge variant="primary" size="xs" icon="ri-book-line">{{ $namaMapelScope }}</x-admin::badge>
                        @if($data['tingkat'] !== '')
                            <x-admin::badge variant="secondary" size="xs" icon="ri-building-line">Kelas {{ $data['tingkat'] }}</x-admin::badge>
                        @endif
                        @if($data['fase'] !== '')
                            <x-admin::badge variant="info" size="xs">Fase {{ $data['fase'] }}</x-admin::badge>
                        @endif
                        <x-admin::badge variant="secondary" size="xs" icon="ri-calendar-2-line">Tahun {{ $namaTahunScope }}</x-admin::badge>
                        <x-admin::badge variant="secondary" size="xs" icon="ri-time-line">Semester {{ $namaSemesterScope }}</x-admin::badge>
                    </span>
                @endif
            </div>
        </form>
    </x-admin::card>

    @if($perluPilihGuru ?? false)
        <x-admin::card class="mb-4">
            <div class="flex items-start gap-2.5 rounded-xl border border-sky-500/25 bg-sky-500/10 px-4 py-3 text-sm text-sky-800 dark:text-sky-300">
                <i class="ri ri-information-line mt-0.5 shrink-0 text-base"></i>
                <span>Pilih <strong>guru</strong> terlebih dahulu untuk melihat alur kurikulumnya.</span>
            </div>
        </x-admin::card>
    @elseif($perluPilihMapel ?? false)
        <x-admin::card class="mb-4">
            <div class="flex items-start gap-2.5 rounded-xl border border-sky-500/25 bg-sky-500/10 px-4 py-3 text-sm text-sky-800 dark:text-sky-300">
                <i class="ri ri-information-line mt-0.5 shrink-0 text-base"></i>
                <span>Pilih <strong>mata pelajaran</strong> untuk memuat alur CP &rarr; TP &rarr; ATP &rarr; Sebaran.</span>
            </div>
        </x-admin::card>
    @elseif($data)
        @php
            $belumSelesai = collect($data['tahap'])->first(fn ($t) => $t['status'] !== 'selesai');
        @endphp

        @if($belumSelesai)
            <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-warning-500/30 bg-warning-500/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-300">
                <i class="ri ri-error-warning-line mt-0.5 shrink-0 text-base"></i>
                <span><strong>Tahap berikutnya:</strong> {{ $belumSelesai['nama'] }} — {{ $belumSelesai['ringkas'] }}.</span>
            </div>
        @else
            <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-success-500/30 bg-success-500/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300">
                <i class="ri ri-checkbox-circle-line mt-0.5 shrink-0 text-base"></i>
                <span><strong>Alur lengkap.</strong> CP tercakup, TP disetujui, ATP teralokasi, dan ada dokumen Sebaran disetujui untuk scope ini.</span>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">

            {{-- Tahap 1: CP --}}
            @php
                $t = $data['tahap'][0];
                $tone = $toneStatus[$t['status']] ?? $toneStatus['belum'];
            @endphp
            <div class="flex h-full flex-col rounded-card border border-line bg-surface p-4 shadow-card">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-surface-muted text-ink-muted">
                            <i class="{{ $t['icon'] }} text-base" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="text-[0.68rem] font-bold uppercase tracking-wider text-ink-muted">Tahap 1</div>
                            <div class="truncate text-sm font-bold text-ink-strong">{{ $t['nama'] }}</div>
                        </div>
                    </div>
                    <x-admin::badge :variant="$tone['variant']" size="xs" :icon="$tone['icon']">{{ $tone['label'] }}</x-admin::badge>
                </div>
                <div class="mt-3 text-2xl font-extrabold leading-none text-ink-strong">{{ $data['cp']['total'] }}</div>
                <div class="mt-1 text-xs text-ink-muted">{{ $t['ringkas'] }}</div>
                @php $belumTercakup = collect($data['cp']['baris'] ?? [])->where('tercakup', false)->take(3); @endphp
                @if($belumTercakup->isNotEmpty())
                    <ul class="mt-2 space-y-1 text-xs text-ink">
                        @foreach($belumTercakup as $baris)
                            <li class="flex items-start gap-1.5">
                                <i class="ri ri-error-warning-line mt-0.5 shrink-0 text-amber-500" aria-hidden="true"></i>
                                <span>{{ $baris['cp']->kode }} — {{ \Illuminate\Support\Str::limit($baris['elemen'] ?: (string) $baris['cp']->deskripsi, 60) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="mt-auto border-t border-line pt-2.5 text-xs" style="margin-top: auto;">
                    <div class="mt-2">
                        @if($bebas ?? false)
                            <a href="{{ route('cbt.quality.capaian.index', ['mapel_id' => $data['subject_id']]) }}" class="inline-flex items-center gap-1 font-semibold text-primary hover:underline">
                                Kelola CP <i class="ri ri-arrow-right-line" aria-hidden="true"></i>
                            </a>
                        @else
                            <span class="text-ink-muted">Master CP dikelola administrator</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Tahap 2: TP --}}
            @php
                $t = $data['tahap'][1];
                $tone = $toneStatus[$t['status']] ?? $toneStatus['belum'];
            @endphp
            <div class="flex h-full flex-col rounded-card border border-line bg-surface p-4 shadow-card">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-surface-muted text-ink-muted">
                            <i class="{{ $t['icon'] }} text-base" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="text-[0.68rem] font-bold uppercase tracking-wider text-ink-muted">Tahap 2</div>
                            <div class="truncate text-sm font-bold text-ink-strong">{{ $t['nama'] }}</div>
                        </div>
                    </div>
                    <x-admin::badge :variant="$tone['variant']" size="xs" :icon="$tone['icon']">{{ $tone['label'] }}</x-admin::badge>
                </div>
                <div class="mt-3 text-2xl font-extrabold leading-none text-ink-strong">{{ $data['tp']['total'] }}</div>
                <div class="mt-1 text-xs text-ink-muted">{{ $t['ringkas'] }}</div>
                @if($data['tp']['total'] > 0)
                    <div class="mt-2 flex flex-wrap gap-1">
                        @foreach(['draft' => 'Draf', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'revision' => 'Revisi', 'submitted' => 'Diajukan'] as $k => $label)
                            @php $n = (int) ($data['tp']['status_counts'][$k] ?? 0); @endphp
                            @if($n > 0)
                                <x-admin::badge :variant="$variantStatusTp[$k] ?? 'secondary'" size="xs">{{ $label }} {{ $n }}</x-admin::badge>
                            @endif
                        @endforeach
                    </div>
                    <ul class="mt-2 space-y-1 text-xs text-ink">
                        @foreach($data['tp']['contoh'] as $tp)
                            <li class="flex items-start gap-1.5">
                                <span class="shrink-0 font-mono font-semibold text-primary">{{ $tp['kode'] }}</span>
                                <span class="min-w-0 flex-1 truncate" title="{{ $tp['deskripsi'] }}">{{ $tp['deskripsi'] }}</span>
                                <x-admin::badge :variant="$variantStatusTp[$tp['status']] ?? 'secondary'" size="xs">{{ $labelStatusTp[$tp['status']] ?? $tp['status'] }}</x-admin::badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="border-t border-line pt-2.5" style="margin-top: auto;">
                    <div class="mt-2">
                        <a href="{{ route('cbt.guru.tujuan.index', $paramsTujuan) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                            Buka TP <i class="ri ri-arrow-right-line" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Tahap 3: ATP --}}
            @php
                $t = $data['tahap'][2];
                $tone = $toneStatus[$t['status']] ?? $toneStatus['belum'];
            @endphp
            <div class="flex h-full flex-col rounded-card border border-line bg-surface p-4 shadow-card">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-surface-muted text-ink-muted">
                            <i class="{{ $t['icon'] }} text-base" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="text-[0.68rem] font-bold uppercase tracking-wider text-ink-muted">Tahap 3</div>
                            <div class="truncate text-sm font-bold text-ink-strong">{{ $t['nama'] }}</div>
                        </div>
                    </div>
                    <x-admin::badge :variant="$tone['variant']" size="xs" :icon="$tone['icon']">{{ $tone['label'] }}</x-admin::badge>
                </div>
                <div class="mt-3 text-2xl font-extrabold leading-none text-ink-strong">{{ $data['atp']['atp_lengkap'] }}/{{ $data['atp']['tp_berlaku'] }}</div>
                <div class="mt-1 text-xs text-ink-muted">{{ $t['ringkas'] }}</div>
                <ul class="mt-2 space-y-1 text-xs text-ink">
                    <li class="flex justify-between gap-2"><span>TP dialokasikan semester</span><strong class="text-ink-strong">{{ $data['atp']['dialokasikan'] }}</strong></li>
                    <li class="flex justify-between gap-2"><span>TP dengan JP</span><strong class="text-ink-strong">{{ $data['atp']['dengan_jp'] }}</strong></li>
                    <li class="flex justify-between gap-2"><span>Total JP ATP</span><strong class="text-ink-strong">{{ $data['atp']['jp_total'] }}</strong></li>
                    <li class="flex justify-between gap-2"><span>Riwayat versi</span><strong class="text-ink-strong">{{ $data['atp']['versi_total'] }}</strong></li>
                </ul>
                @if($data['atp']['versi_terakhir'])
                    <div class="mt-2 rounded-lg border border-line bg-surface-muted px-2.5 py-1.5 text-[0.7rem] text-ink-muted">
                        Terakhir: <strong class="text-ink">{{ \Illuminate\Support\Str::limit($data['atp']['versi_terakhir']->nama, 50) }}</strong>
                        <span>({{ $data['atp']['versi_terakhir']->status }})</span>
                    </div>
                @endif
                <div class="border-t border-line pt-2.5" style="margin-top: auto;">
                    <div class="mt-2">
                        <a href="{{ route('cbt.guru.tujuan.index', $paramsTujuan) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                            Susun ATP di menu TP <i class="ri ri-arrow-right-line" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Tahap 4: Sebaran --}}
            @php
                $t = $data['tahap'][3];
                $tone = $toneStatus[$t['status']] ?? $toneStatus['belum'];
            @endphp
            <div class="flex h-full flex-col rounded-card border border-line bg-surface p-4 shadow-card">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-surface-muted text-ink-muted">
                            <i class="{{ $t['icon'] }} text-base" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="text-[0.68rem] font-bold uppercase tracking-wider text-ink-muted">Tahap 4</div>
                            <div class="truncate text-sm font-bold text-ink-strong">{{ $t['nama'] }}</div>
                        </div>
                    </div>
                    <x-admin::badge :variant="$tone['variant']" size="xs" :icon="$tone['icon']">{{ $tone['label'] }}</x-admin::badge>
                </div>
                <div class="mt-3 text-2xl font-extrabold leading-none text-ink-strong">{{ $data['sebaran']['total'] }}</div>
                <div class="mt-1 text-xs text-ink-muted">{{ $t['ringkas'] }}</div>
                @if($data['sebaran']['daftar']->isNotEmpty())
                    <ul class="mt-2 space-y-1.5 text-xs">
                        @foreach($data['sebaran']['daftar'] as $seb)
                            <li>
                                <a href="{{ route('cbt.guru.sebaran.show', $seb) }}" class="flex items-center gap-1.5 font-semibold text-ink transition hover:text-primary">
                                    <i class="ri ri-file-text-line shrink-0 text-ink-muted" aria-hidden="true"></i>
                                    <span class="min-w-0 flex-1 truncate" title="{{ $seb->nama_dokumen }}">{{ $seb->nama_dokumen }}</span>
                                </a>
                                <div class="ml-5 mt-0.5 flex flex-wrap items-center gap-1 text-[0.7rem] text-ink-muted">
                                    <span>{{ $seb->kode_sebaran }}</span>
                                    <span>·</span>
                                    <span>{{ $seb->labelStatus() }}</span>
                                    @if((int) ($seb->modul_ajar_count ?? 0) > 0)
                                        <span>· {{ $seb->modul_ajar_count }} modul</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="border-t border-line pt-2.5" style="margin-top: auto;">
                    <div class="mt-2">
                        <a href="{{ route('cbt.guru.sebaran.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                            Buka Sebaran <i class="ri ri-arrow-right-line" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    @endif

</div>
@endsection
