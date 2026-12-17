@extends('layouts.cbt_admin')

@section('title', 'Alur Kurikulum')
@section('page-title', 'Alur Kurikulum')
@section('page-icon', 'ri-flow-chart')

@section('page-subtitle')
    <i class="ri ri-route-line mr-1"></i>CP &rarr; TP &rarr; ATP &rarr; Sebaran Materi
@endsection

@section('content')
@php
    $inpSel = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-500';

    $toneStatus = [
        'selesai' => ['border-emerald-200 bg-emerald-50', 'text-emerald-700', 'ri-checkbox-circle-line', 'Selesai'],
        'parsial' => ['border-sky-200 bg-sky-50', 'text-sky-700', 'ri-pie-chart-line', 'Sebagian'],
        'proses' => ['border-amber-200 bg-amber-50', 'text-amber-800', 'ri-time-line', 'Diproses'],
        'belum' => ['border-slate-200 bg-slate-50', 'text-slate-600', 'ri-moon-line', 'Belum'],
        'kosong' => ['border-slate-200 bg-slate-50', 'text-slate-500', 'ri-file-unknow-line', 'Kosong'],
    ];

    $labelStatusTp = [
        'draft' => 'Draf', 'approved' => 'Disetujui', 'rejected' => 'Ditolak',
        'revision' => 'Revisi', 'submitted' => 'Diajukan',
    ];
    $toneStatusTp = [
        'draft' => 'border-amber-200 bg-amber-50 text-amber-800',
        'approved' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'rejected' => 'border-rose-200 bg-rose-50 text-rose-700',
        'revision' => 'border-orange-200 bg-orange-50 text-orange-800',
        'submitted' => 'border-sky-200 bg-sky-50 text-sky-700',
    ];

    $paramsTujuan = $data ? array_filter([
        'mapel_id' => $data['subject_id'] ?: null,
        'tingkat' => $data['tingkat'] !== '' ? $data['tingkat'] : null,
        'semester' => $data['semester_id'] ?: null,
    ]) : [];
@endphp

{{-- Filter scope --}}
<x-admin::card class="mb-4" padding="p-4">
    <form method="GET" action="{{ route('cbt.guru.kurikulum.index') }}" class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        @if($bebas ?? false)
        <div>
            <label class="{{ $lbl }}" for="id_guru">Guru</label>
            <select id="id_guru" name="id_guru" class="{{ $inpSel }}">
                <option value="">-- Pilih Guru --</option>
                @foreach($gurus as $g)
                    <option value="{{ $g->id }}" {{ (int) $idGuruSelected === (int) $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div>
            <label class="{{ $lbl }}" for="mapel_id">Mata Pelajaran</label>
            <select id="mapel_id" name="mapel_id" class="{{ $inpSel }}" required>
                <option value="">-- Pilih Mapel --</option>
                @foreach($subjects as $s)
                    <option value="{{ $s->id }}" {{ (int) $mapelSelected === (int) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}" for="tingkat">Kelas</label>
            <select id="tingkat" name="tingkat" class="{{ $inpSel }}">
                <option value="">-- Semua Kelas --</option>
                @foreach($tingkatList as $t)
                    <option value="{{ $t }}" {{ (string) $tingkatSelected === (string) $t ? 'selected' : '' }}>Kelas {{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}" for="fase">Fase</label>
            <select id="fase" name="fase" class="{{ $inpSel }}">
                <option value="">-- Otomatis --</option>
                @foreach(['A','B','C','D','E','F'] as $f)
                    <option value="{{ $f }}" {{ (string) $faseSelected === $f ? 'selected' : '' }}>Fase {{ $f }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}" for="tahun_id">Tahun Ajaran</label>
            <select id="tahun_id" name="tahun_id" class="{{ $inpSel }}">
                @foreach($tahunList as $th)
                    <option value="{{ $th->id }}" {{ (int) $tahunSelected === (int) $th->id ? 'selected' : '' }}>
                        {{ $th->year ?: $th->name }}{{ $th->is_active ? ' (aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}" for="semester_id">Semester</label>
            <select id="semester_id" name="semester_id" class="{{ $inpSel }}">
                @foreach($semesterList as $sm)
                    <option value="{{ $sm->id }}" {{ (int) $semesterSelected === (int) $sm->id ? 'selected' : '' }}>
                        {{ ucfirst((string) $sm->semester) }}{{ $sm->is_active ? ' (aktif)' : '' }}{{ $sm->academicYear?->year ? ' · '.$sm->academicYear->year : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-span-2 flex items-end md:col-span-3 xl:col-span-6">
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-primary-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-primary-700">
                <i class="ri-filter-3-line"></i> Terapkan Scope
            </button>
            @if($data)
                <span class="ml-3 text-[11px] text-slate-500">
                    Scope: <strong>{{ $subjects->firstWhere('id', $data['subject_id'])?->name ?? '-' }}</strong>
                    @if($data['tingkat'] !== '') · Kelas {{ $data['tingkat'] }} @endif
                    @if($data['fase'] !== '') · Fase {{ $data['fase'] }} @endif
                    · Tahun {{ $tahunList->firstWhere('id', $data['tahun_id'])?->year ?? $data['tahun_id'] }}
                    · Semester {{ $semesterList->firstWhere('id', $data['semester_id'])?->semester ?? $data['semester_id'] }}
                </span>
            @endif
        </div>
    </form>
</x-admin::card>

@if($perluPilihGuru ?? false)
    <x-admin::card class="mb-4">
        <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-800">
            <i class="ri-information-line"></i> Pilih <strong>guru</strong> terlebih dahulu untuk melihat alur kurikulumnya.
        </div>
    </x-admin::card>
@elseif($perluPilihMapel ?? false)
    <x-admin::card class="mb-4">
        <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-800">
            <i class="ri-information-line"></i> Pilih <strong>mata pelajaran</strong> untuk memuat alur CP &rarr; TP &rarr; ATP &rarr; Sebaran.
        </div>
    </x-admin::card>
@elseif($data)
    @php
        $belumSelesai = collect($data['tahap'])->first(fn ($t) => $t['status'] !== 'selesai');
    @endphp

    @if($belumSelesai)
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            <i class="ri-error-warning-line"></i>
            <strong>Tahap berikutnya:</strong> {{ $belumSelesai['nama'] }} — {{ $belumSelesai['ringkas'] }}.
        </div>
    @else
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800">
            <i class="ri-checkbox-circle-line"></i>
            <strong>Alur lengkap.</strong> CP tercakup, TP disetujui, ATP teralokasi, dan ada dokumen Sebaran disetujui untuk scope ini.
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        {{-- Tahap 1: CP --}}
        @php $t = $data['tahap'][0]; $tone = $toneStatus[$t['status']]; @endphp
        <div class="rounded-2xl border {{ $tone[0] }} bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i class="{{ $t['icon'] }} text-lg"></i></span>
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Tahap 1</div>
                        <div class="text-sm font-bold text-slate-800">{{ $t['nama'] }}</div>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $tone[1] }} {{ $tone[0] }}">
                    <i class="{{ $tone[2] }}"></i>{{ $tone[3] }}
                </span>
            </div>
            <div class="mt-3 text-2xl font-extrabold text-slate-800">{{ $data['cp']['total'] }}</div>
            <div class="text-[11px] text-slate-500">{{ $t['ringkas'] }}</div>
            @php $belumTercakup = collect($data['cp']['baris'] ?? [])->where('tercakup', false)->take(3); @endphp
            @if($belumTercakup->isNotEmpty())
                <ul class="mt-2 space-y-1 text-[11px] text-slate-600">
                    @foreach($belumTercakup as $baris)
                        <li class="flex items-start gap-1"><i class="ri-error-warning-line mt-0.5 text-amber-500"></i><span>{{ $baris['cp']->kode }} — {{ \Illuminate\Support\Str::limit($baris['elemen'] ?: (string) $baris['cp']->deskripsi, 60) }}</span></li>
                    @endforeach
                </ul>
            @endif
            <div class="mt-3 border-t border-slate-100 pt-2 text-[11px]">
                @if($bebas ?? false)
                    <a href="{{ route('cbt.quality.capaian.index', ['mapel_id' => $data['subject_id']]) }}" class="font-semibold text-primary-600 hover:underline">Kelola CP &rarr;</a>
                @else
                    <span class="text-slate-400">Master CP dikelola administrator</span>
                @endif
            </div>
        </div>

        {{-- Tahap 2: TP --}}
        @php $t = $data['tahap'][1]; $tone = $toneStatus[$t['status']]; @endphp
        <div class="rounded-2xl border {{ $tone[0] }} bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i class="{{ $t['icon'] }} text-lg"></i></span>
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Tahap 2</div>
                        <div class="text-sm font-bold text-slate-800">{{ $t['nama'] }}</div>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $tone[1] }} {{ $tone[0] }}">
                    <i class="{{ $tone[2] }}"></i>{{ $tone[3] }}
                </span>
            </div>
            <div class="mt-3 text-2xl font-extrabold text-slate-800">{{ $data['tp']['total'] }}</div>
            <div class="text-[11px] text-slate-500">{{ $t['ringkas'] }}</div>
            @if($data['tp']['total'] > 0)
                <div class="mt-2 flex flex-wrap gap-1">
                    @foreach(['draft' => 'Draf', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'revision' => 'Revisi'] as $k => $label)
                        @php $n = (int) ($data['tp']['status_counts'][$k] ?? 0); @endphp
                        @if($n > 0)
                            <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $toneStatusTp[$k] ?? 'border-slate-200 bg-slate-50 text-slate-600' }}">{{ $label }} {{ $n }}</span>
                        @endif
                    @endforeach
                </div>
                <ul class="mt-2 space-y-1 text-[11px] text-slate-600">
                    @foreach($data['tp']['contoh'] as $tp)
                        <li class="flex items-start gap-1.5">
                            <span class="shrink-0 font-mono font-semibold text-primary-700">{{ $tp['kode'] }}</span>
                            <span class="min-w-0 flex-1 truncate">{{ $tp['deskripsi'] }}</span>
                            <span class="shrink-0 rounded border px-1 py-px text-[9px] font-bold {{ $toneStatusTp[$tp['status']] ?? 'border-slate-200 bg-slate-50 text-slate-600' }}">{{ $labelStatusTp[$tp['status']] ?? $tp['status'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="mt-3 border-t border-slate-100 pt-2 text-[11px]">
                <a href="{{ route('cbt.guru.tujuan.index', $paramsTujuan) }}" class="font-semibold text-primary-600 hover:underline">Buka TP &rarr;</a>
            </div>
        </div>

        {{-- Tahap 3: ATP --}}
        @php $t = $data['tahap'][2]; $tone = $toneStatus[$t['status']]; @endphp
        <div class="rounded-2xl border {{ $tone[0] }} bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i class="{{ $t['icon'] }} text-lg"></i></span>
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Tahap 3</div>
                        <div class="text-sm font-bold text-slate-800">{{ $t['nama'] }}</div>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $tone[1] }} {{ $tone[0] }}">
                    <i class="{{ $tone[2] }}"></i>{{ $tone[3] }}
                </span>
            </div>
            <div class="mt-3 text-2xl font-extrabold text-slate-800">{{ $data['atp']['atp_lengkap'] }}/{{ $data['atp']['tp_berlaku'] }}</div>
            <div class="text-[11px] text-slate-500">{{ $t['ringkas'] }}</div>
            <ul class="mt-2 space-y-1 text-[11px] text-slate-600">
                <li class="flex justify-between"><span>TP dialokasikan semester</span><strong>{{ $data['atp']['dialokasikan'] }}</strong></li>
                <li class="flex justify-between"><span>TP dengan JP</span><strong>{{ $data['atp']['dengan_jp'] }}</strong></li>
                <li class="flex justify-between"><span>Total JP ATP</span><strong>{{ $data['atp']['jp_total'] }}</strong></li>
                <li class="flex justify-between"><span>Riwayat versi</span><strong>{{ $data['atp']['versi_total'] }}</strong></li>
            </ul>
            @if($data['atp']['versi_terakhir'])
                <div class="mt-2 rounded-lg border border-slate-100 bg-slate-50 px-2 py-1.5 text-[10px] text-slate-600">
                    Terakhir: <strong>{{ \Illuminate\Support\Str::limit($data['atp']['versi_terakhir']->nama, 50) }}</strong>
                    <span class="text-slate-400">({{ $data['atp']['versi_terakhir']->status }})</span>
                </div>
            @endif
            <div class="mt-3 border-t border-slate-100 pt-2 text-[11px]">
                <a href="{{ route('cbt.guru.tujuan.index', $paramsTujuan) }}" class="font-semibold text-primary-600 hover:underline">Susun ATP di menu TP &rarr;</a>
            </div>
        </div>

        {{-- Tahap 4: Sebaran --}}
        @php $t = $data['tahap'][3]; $tone = $toneStatus[$t['status']]; @endphp
        <div class="rounded-2xl border {{ $tone[0] }} bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i class="{{ $t['icon'] }} text-lg"></i></span>
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Tahap 4</div>
                        <div class="text-sm font-bold text-slate-800">{{ $t['nama'] }}</div>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $tone[1] }} {{ $tone[0] }}">
                    <i class="{{ $tone[2] }}"></i>{{ $tone[3] }}
                </span>
            </div>
            <div class="mt-3 text-2xl font-extrabold text-slate-800">{{ $data['sebaran']['total'] }}</div>
            <div class="text-[11px] text-slate-500">{{ $t['ringkas'] }}</div>
            @if($data['sebaran']['daftar']->isNotEmpty())
                <ul class="mt-2 space-y-1 text-[11px]">
                    @foreach($data['sebaran']['daftar'] as $seb)
                        <li>
                            <a href="{{ route('cbt.guru.sebaran.show', $seb) }}" class="flex items-center gap-1.5 font-semibold text-slate-700 hover:text-primary-600">
                                <i class="ri-file-text-line text-slate-400"></i>
                                <span class="min-w-0 flex-1 truncate">{{ $seb->nama_dokumen }}</span>
                            </a>
                            <div class="ml-5 mt-0.5 flex items-center gap-1 text-[10px] text-slate-400">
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
            <div class="mt-3 border-t border-slate-100 pt-2 text-[11px]">
                <a href="{{ route('cbt.guru.sebaran.index') }}" class="font-semibold text-primary-600 hover:underline">Buka Sebaran &rarr;</a>
            </div>
        </div>
    </div>
@endif
@endsection
