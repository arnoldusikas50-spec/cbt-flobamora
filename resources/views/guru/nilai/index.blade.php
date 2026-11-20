@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Pengelolaan Nilai' }}@endsection
@section('page-title'){{ $judul ?? 'Pengelolaan Nilai' }}@endsection
@section('page-icon', 'bi-calculator')
@section('page-subtitle'){{ $subjudul ?? 'Penilaian Kurikulum Merdeka' }}@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item active">{{ $subjudul ?? 'Penilaian' }}</li>
@endsection

@section('content')
@php
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold shadow-sm transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnWarn = $btnBase.' bg-amber-500 px-2.5 py-1.5 text-white hover:bg-amber-600 focus-visible:ring-amber-400';
    $btnPrimary = $btnBase.' bg-primary-600 px-2.5 py-1.5 text-white hover:bg-primary-700 focus-visible:ring-primary-500';

    $pillBase = 'filter-pill inline-flex cursor-pointer select-none items-center gap-1 rounded-full px-3 py-1.5 text-xs font-semibold transition';
    $pillOn = $pillBase.' bg-primary-600 text-white shadow-sm';
    $pillOff = $pillBase.' bg-slate-100 text-slate-600 hover:bg-slate-200';

    $actionBase = 'inline-flex items-center justify-center gap-1 rounded-lg px-2.5 py-1.5 text-[0.72rem] font-semibold transition focus:outline-none focus-visible:ring-2';
    $actInfo = $actionBase.' bg-sky-50 text-sky-700 hover:bg-sky-600 hover:text-white focus-visible:ring-sky-500';
    $actWarn = $actionBase.' bg-amber-50 text-amber-700 hover:bg-amber-500 hover:text-white focus-visible:ring-amber-400';
    $actPrimary = $actionBase.' bg-primary-50 text-primary-700 hover:bg-primary-600 hover:text-white focus-visible:ring-primary-500';
    $actGhost = $actionBase.' border border-slate-300 bg-white text-slate-600 hover:bg-slate-700 hover:text-white focus-visible:ring-slate-400';

    $th = 'px-3 py-2.5 text-left font-bold';
    $thC = 'px-3 py-2.5 text-center font-bold';
    $toneInfo = 'inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[0.7rem] font-semibold text-sky-700';
    $toneMuted = 'inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-[0.7rem] font-semibold text-slate-600';
    $barBase = 'h-1.5 min-w-[80px] flex-1 overflow-hidden rounded-full bg-slate-200';
@endphp

{{-- Outline Card with Legend & Controls --}}
<x-admin::card class="mb-4" padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3">
        <h5 class="flex items-center gap-2 text-base font-bold text-primary-600">
            <i class="bi bi-mortarboard"></i>
            <span>Penilaian Kurikulum Merdeka</span>
        </h5>
        <div class="flex flex-wrap items-center gap-2">
            @if($isAdmin || $isPanitia)
                <div class="flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2">
                    <i class="bi bi-person-workspace text-primary-600"></i>
                    <select id="id_guru_monitor" onchange="changeGuru(this.value)"
                        class="h-[32px] max-w-[190px] border-0 bg-transparent pr-1 text-sm text-slate-700 focus:outline-none">
                        <option value="">-- Pilih Guru --</option>
                        @foreach($gurus as $g)
                            <option value="{{ $g->id }}" {{ $idGuruSelected == $g->id ? 'selected' : '' }}>
                                {{ $g->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            <a href="javascript:location.reload()" class="{{ $btnWarn }}">
                <i class="bi bi-arrow-repeat"></i> Reload
            </a>
            <div class="inline-flex overflow-hidden rounded-lg border border-slate-300 shadow-sm">
                <button type="button" id="btnModeList" onclick="switchViewMode('list')" title="Tampilan List/Tabel"
                    class="inline-flex h-8 w-9 items-center justify-center border-r border-slate-300 bg-primary-600 text-white transition hover:bg-primary-700">
                    <i class="bi bi-list"></i>
                </button>
                <button type="button" id="btnModeGrid" onclick="switchViewMode('grid')" title="Tampilan Grid/Kartu"
                    class="inline-flex h-8 w-9 items-center justify-center bg-white text-slate-600 transition hover:bg-slate-50">
                    <i class="bi bi-grid-fill"></i>
                </button>
            </div>
        </div>
    </div>
    <div class="border-t border-slate-200 px-4 py-2">
        {{-- Color Code Legend --}}
        <span class="mb-2 inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">Kode Warna Status:</span>
        <div class="grid grid-cols-12 gap-x-4 text-sm text-slate-600">
            <div class="col-span-12 md:col-span-6">
                <ul class="space-y-1">
                    <li class="flex items-center gap-2"><i class="bi bi-square-fill text-slate-400"></i> Belum Diisi / Nilai Kosong (0%)</li>
                    <li class="flex items-center gap-2"><i class="bi bi-square-fill text-amber-500"></i> Dalam Proses Pengisian / Belum Selesai</li>
                </ul>
            </div>
            <div class="col-span-12 md:col-span-6">
                <ul class="space-y-1">
                    <li class="flex items-center gap-2"><i class="bi bi-square-fill text-emerald-500"></i> Tuntas / Selesai (100%)</li>
                    <li class="flex items-center gap-2"><i class="bi bi-square-fill text-primary-600"></i> Formatif &amp; Sumatif Aktif</li>
                </ul>
            </div>
        </div>
    </div>
</x-admin::card>

{{-- Filter Bar --}}
<div class="mb-3 grid grid-cols-12 items-center gap-2">
    <div class="col-span-12 md:col-span-5">
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400"><i class="bi bi-search"></i></span>
            <input type="text" id="searchMapelInput" class="h-[34px] w-full rounded-lg border border-slate-300 bg-white pl-8 pr-3 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" placeholder="Cari mata pelajaran, kelas, atau kode..." onkeyup="filterItems()">
        </div>
    </div>
    <div class="col-span-12 flex flex-wrap items-center gap-1 md:col-span-7 md:justify-end" id="filterPills">
        <span class="{{ $pillOn }}" data-filter="all" onclick="setFilterClass('all', this)">
            <i class="bi bi-grid-fill"></i>Semua Kelas
        </span>
        @php
            $uniqueClasses = [];
            foreach ($mapelKelas as $mk) {
                $parts = explode(' ', trim($mk->nama_kelas));
                $prefix = $parts[0] ?? $mk->nama_kelas;
                if (!in_array($prefix, $uniqueClasses)) {
                    $uniqueClasses[] = $prefix;
                }
            }
            sort($uniqueClasses);
        @endphp
        @foreach($uniqueClasses as $uc)
            <span class="{{ $pillOff }}" data-filter="{{ strtolower($uc) }}" onclick="setFilterClass('{{ strtolower($uc) }}', this)">
                Kelas {{ $uc }}
            </span>
        @endforeach
    </div>
</div>

{{-- List Mode View --}}
<div id="viewListContainer">
    <x-admin::card class="mb-4" padding="p-0">
        <div class="flex items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3">
            <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                <i class="bi bi-list-task text-primary-600"></i>
                <span>Daftar Penugasan Penilaian</span>
            </h6>
        </div>
        @if($mapelKelas->isEmpty())
            <div class="cbt-alert cbt-alert-warning m-3" role="alert">
                <i class="bi bi-exclamation-triangle mr-1"></i> Belum ada penugasan kelas yang diampu pada semester ini.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="{{ $thC }} w-[45px]">No.</th>
                            <th class="{{ $th }}">Mata Pelajaran</th>
                            <th class="{{ $thC }} w-[120px]">Kelas</th>
                            <th class="{{ $thC }} w-[100px]">Siswa</th>
                            <th class="{{ $th }}">Progress Harian</th>
                            <th class="{{ $th }}">Progress Rapor</th>
                            <th class="{{ $thC }} min-w-[240px]">Aksi / Input Nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($mapelKelas as $index => $mk)
                            @php
                                $progress = $mk->progress ?? ['persen' => 0, 'total_siswa' => 0, 'total_tp' => 0, 'persen_akhir' => 0, 'sudah_akhir' => 0];
                                $harianPct = (int)($progress['persen'] ?? 0);
                                $akhirPct = (int)($progress['persen_akhir'] ?? 0);
                                $harianSquareColor = $harianPct >= 100 ? 'text-emerald-500' : ($harianPct > 0 ? 'text-amber-500' : 'text-slate-400');
                                $searchKeywords = strtolower($mk->nama_mapel . ' ' . $mk->nama_kelas . ' ' . ($mk->kode_mapel ?? ''));
                                $parts = explode(' ', trim($mk->nama_kelas));
                                $classPrefix = strtolower($parts[0] ?? $mk->nama_kelas);
                            @endphp
                            <tr class="mapel-item-row align-middle transition hover:bg-slate-50/70" data-keywords="{{ $searchKeywords }}" data-class-prefix="{{ $classPrefix }}">
                                <td class="px-3 py-2.5 text-center font-bold text-slate-500">{{ $index + 1 }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-1.5">
                                        <i class="bi bi-square-fill {{ $harianSquareColor }}"></i>
                                        <span class="{{ $toneMuted }}">{{ $mk->kode_mapel ?? '-' }}</span>
                                        <b class="text-slate-800">{{ $mk->nama_mapel }}</b>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="{{ $toneInfo }}">{{ $mk->nama_kelas }}</span>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <b class="text-slate-800">{{ $progress['total_siswa'] }}</b> <span class="text-slate-500">Siswa</span>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="{{ $barBase }}">
                                            <div class="h-full rounded-full {{ $harianPct >= 100 ? 'bg-emerald-500' : ($harianPct > 0 ? 'bg-amber-500' : 'bg-primary-500') }}" style="width: {{ $harianPct }}%"></div>
                                        </div>
                                        <span class="text-[0.875em] font-bold text-slate-700">{{ $harianPct }}%</span>
                                    </div>
                                    <small class="text-[0.72rem] text-slate-500"><i class="bi bi-bullseye mr-1"></i>{{ $progress['total_tp'] }} TP Terdaftar</small>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="{{ $barBase }}">
                                            <div class="h-full rounded-full {{ $akhirPct >= 100 ? 'bg-emerald-500' : ($akhirPct > 0 ? 'bg-amber-500' : 'bg-primary-500') }}" style="width: {{ $akhirPct }}%"></div>
                                        </div>
                                        <span class="text-[0.875em] font-bold text-slate-700">{{ $akhirPct }}%</span>
                                    </div>
                                    <small class="text-[0.72rem] text-slate-500"><i class="bi bi-check2-circle mr-1"></i>{{ $progress['sudah_akhir'] ?? 0 }}/{{ $progress['total_siswa'] }} Selesai</small>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <div class="inline-flex flex-wrap justify-center gap-1">
                                        <a href="{{ route('cbt.guru.nilai.proses', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                            class="{{ $actInfo }}" title="Input Nilai Harian / Proses">
                                            <i class="bi bi-pencil-fill"></i> Harian
                                        </a>
                                        <a href="{{ route('cbt.guru.nilai.sts', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                            class="{{ $actWarn }}" title="Input Nilai STS">
                                            <i class="bi bi-calendar-check-fill"></i> STS
                                        </a>
                                        <a href="{{ route('cbt.guru.nilai.akhir', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                            class="{{ $actPrimary }}" title="Input Nilai Akhir & Rapor">
                                            <i class="bi bi-calculator-fill"></i> Akhir
                                        </a>
                                        <a href="{{ route('cbt.guru.nilai.rekap', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                            class="{{ $actGhost }}" title="Cetak rekap">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin::card>
</div>

{{-- Grid Mode View --}}
<div id="viewGridContainer" class="hidden">
    <div class="mb-4 grid grid-cols-12 gap-4">
        @foreach($mapelKelas as $mk)
            @php
                $progress = $mk->progress ?? ['persen' => 0, 'total_siswa' => 0, 'total_tp' => 0, 'persen_akhir' => 0, 'sudah_akhir' => 0];
                $harianPct = (int)($progress['persen'] ?? 0);
                $akhirPct = (int)($progress['persen_akhir'] ?? 0);
                $harianSquareColor = $harianPct >= 100 ? 'text-emerald-500' : ($harianPct > 0 ? 'text-amber-500' : 'text-slate-400');
                $searchKeywords = strtolower($mk->nama_mapel . ' ' . $mk->nama_kelas . ' ' . ($mk->kode_mapel ?? ''));
                $parts = explode(' ', trim($mk->nama_kelas));
                $classPrefix = strtolower($parts[0] ?? $mk->nama_kelas);
            @endphp
            <div class="mapel-item-grid col-span-12 md:col-span-6 lg:col-span-4" data-keywords="{{ $searchKeywords }}" data-class-prefix="{{ $classPrefix }}">
                <div class="flex h-full flex-col justify-between rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                    <div>
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <h6 class="truncate text-sm font-bold text-slate-800">
                                <i class="bi bi-square-fill mr-1 {{ $harianSquareColor }}"></i>
                                {{ $mk->nama_mapel }}
                            </h6>
                            <span class="{{ $toneInfo }}">{{ $mk->nama_kelas }}</span>
                        </div>
                        <div class="mb-2 text-sm text-slate-500">
                            Kode: <b class="text-slate-700">{{ $mk->kode_mapel ?? '-' }}</b> | Siswa: <b class="text-slate-700">{{ $progress['total_siswa'] }}</b>
                        </div>

                        <div class="mb-2">
                            <div class="mb-1 flex justify-between text-xs text-slate-600">
                                <span>Progress Harian</span>
                                <b class="text-slate-800">{{ $harianPct }}%</b>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full {{ $harianPct >= 100 ? 'bg-emerald-500' : ($harianPct > 0 ? 'bg-amber-500' : 'bg-primary-500') }}" style="width: {{ $harianPct }}%"></div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="mb-1 flex justify-between text-xs text-slate-600">
                                <span>Nilai Akhir Rapor</span>
                                <b class="text-slate-800">{{ $akhirPct }}%</b>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full {{ $akhirPct >= 100 ? 'bg-emerald-500' : ($akhirPct > 0 ? 'bg-amber-500' : 'bg-primary-500') }}" style="width: {{ $akhirPct }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-between gap-1 border-t border-slate-200 pt-2">
                        <a href="{{ route('cbt.guru.nilai.proses', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                            class="{{ $actInfo }} flex-1">
                            <i class="bi bi-pencil-fill"></i> Harian
                        </a>
                        <a href="{{ route('cbt.guru.nilai.sts', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                            class="{{ $actWarn }} flex-1">
                            <i class="bi bi-calendar-check-fill"></i> STS
                        </a>
                        <a href="{{ route('cbt.guru.nilai.akhir', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                            class="{{ $actPrimary }} flex-1">
                            <i class="bi bi-calculator-fill"></i> Akhir
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
    let currentFilterClass = 'all';

    const MODE_ON = 'bg-primary-600 text-white hover:bg-primary-700';
    const MODE_OFF = 'bg-white text-slate-600 hover:bg-slate-50';
    const PILL_ON = 'bg-primary-600 text-white shadow-sm';
    const PILL_OFF = 'bg-slate-100 text-slate-600 hover:bg-slate-200';

    function switchViewMode(mode) {
        if (mode === 'grid') {
            $('#viewListContainer').addClass('hidden');
            $('#viewGridContainer').removeClass('hidden');
            $('#btnModeGrid').removeClass(MODE_OFF).addClass(MODE_ON);
            $('#btnModeList').removeClass(MODE_ON).addClass(MODE_OFF);
        } else {
            $('#viewGridContainer').addClass('hidden');
            $('#viewListContainer').removeClass('hidden');
            $('#btnModeList').removeClass(MODE_OFF).addClass(MODE_ON);
            $('#btnModeGrid').removeClass(MODE_ON).addClass(MODE_OFF);
        }
    }

    function changeGuru(guruId) {
        let url = new URL(window.location.href);
        if (guruId) {
            url.searchParams.set('id_guru', guruId);
        } else {
            url.searchParams.delete('id_guru');
        }
        window.location.href = url.toString();
    }

    function setFilterClass(prefix, el) {
        currentFilterClass = prefix;
        $('#filterPills .filter-pill').removeClass(PILL_ON).addClass(PILL_OFF);
        $(el).removeClass(PILL_OFF).addClass(PILL_ON);
        filterItems();
    }

    function filterItems() {
        let keyword = $('#searchMapelInput').val().toLowerCase().trim();

        $('.mapel-item-row, .mapel-item-grid').each(function () {
            let itemKeywords = $(this).data('keywords') || '';
            let itemClass = $(this).data('class-prefix') || '';

            let matchKeyword = keyword === '' || itemKeywords.includes(keyword);
            let matchClass = currentFilterClass === 'all' || itemClass.includes(currentFilterClass);

            if (matchKeyword && matchClass) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    }
</script>
@endpush
