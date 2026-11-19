@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Pengelolaan Nilai' }}@endsection
@section('page-title'){{ $judul ?? 'Pengelolaan Nilai' }}@endsection
@section('page-icon', 'bi-calculator')
@section('page-subtitle'){{ $subjudul ?? 'Penilaian Kurikulum Merdeka' }}@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item active">{{ $subjudul ?? 'Penilaian' }}</li>
@endsection

@section('styles')
<style>
    /* .btn-action-text / .btn-action-primary kini bagian dari backend.css:
       dulu halaman ini mendefinisikan ulang .btn-action-info dan .btn-action-warning
       dengan palet lain, jadi tombol yang sama tampil beda di tiap halaman. */
    .style-filter-pill {
        cursor: pointer;
        user-select: none;
    }
</style>
@endsection

@section('content')
        <!-- Main Outline Card with Legend & Controls -->
        <div class="card card-primary card-outline shadow-sm mb-4">
            <div class="card-header border-0 shadow-none flex items-center justify-between flex-wrap gap-2 py-3">
                <h5 class="card-title font-bold text-primary mb-0 flex items-center gap-2">
                    <i class="bi bi-mortarboard"></i>
                    <span>Penilaian Kurikulum Merdeka</span>
                </h5>
                <div class="card-tools ms-auto flex items-center gap-2">
                    @if($isAdmin || $isPanitia)
                        <div class="input-group input-group-sm" style="max-width: 220px;">
                            <span class="input-group-text bg-light"><i class="bi bi-person-workspace text-primary"></i></span>
                            <select class="form-select" id="id_guru_monitor" onchange="changeGuru(this.value)">
                                <option value="">-- Pilih Guru --</option>
                                @foreach($gurus as $g)
                                    <option value="{{ $g->id }}" {{ $idGuruSelected == $g->id ? 'selected' : '' }}>
                                        {{ $g->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <a href="javascript:location.reload()" class="btn btn-sm btn-warning">
                        <i class="bi bi-arrow-repeat me-1"></i> Reload
                    </a>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-primary active" id="btnModeList" onclick="switchViewMode('list')" title="Tampilan List/Tabel">
                            <i class="bi bi-list"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnModeGrid" onclick="switchViewMode('grid')" title="Tampilan Grid/Kartu">
                            <i class="bi bi-grid-fill"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body py-2 border-t">
                <!-- Color Code Legend -->
                <span class="badge bg-danger text-white mb-2">Kode Warna Status:</span>
                <div class="grid grid-cols-12 gap-x-4 text-sm">
                    <div class="md:col-span-6">
                        <table class="w-full table-sm text-sm">
                            <tr>
                                <td style="width: 25px"><i class="bi bi-square-fill text-secondary"></i></td>
                                <td>Belum Diisi / Nilai Kosong (0%)</td>
                            </tr>
                            <tr>
                                <td style="width: 25px"><i class="bi bi-square-fill text-warning"></i></td>
                                <td>Dalam Proses Pengisian / Belum Selesai</td>
                            </tr>
                        </table>
                    </div>
                    <div class="md:col-span-6">
                        <table class="w-full table-sm text-sm">
                            <tr>
                                <td style="width: 25px"><i class="bi bi-square-fill text-success"></i></td>
                                <td>Tuntas / Selesai (100%)</td>
                            </tr>
                            <tr>
                                <td style="width: 25px"><i class="bi bi-square-fill text-primary"></i></td>
                                <td>Formatif &amp; Sumatif Aktif</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="grid grid-cols-12 items-center mb-3 gap-2">
            <div class="md:col-span-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="searchMapelInput" class="form-control" placeholder="Cari mata pelajaran, kelas, atau kode..." onkeyup="filterItems()">
                </div>
            </div>
            <div class="md:col-span-7 flex md:justify-end items-center gap-1 flex-wrap" id="filterPills">
                <span class="badge bg-primary px-3 py-2 text-white style-filter-pill" data-filter="all" onclick="setFilterClass('all', this)">
                    <i class="bi bi-grid-fill me-1"></i>Semua Kelas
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
                    <span class="badge bg-secondary px-3 py-2 text-white style-filter-pill" data-filter="{{ strtolower($uc) }}" onclick="setFilterClass('{{ strtolower($uc) }}', this)">
                        Kelas {{ $uc }}
                    </span>
                @endforeach
            </div>
        </div>

        <!-- List Mode View -->
        <div id="viewListContainer">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light border-b py-3">
                    <h6 class="card-title font-bold text-dark mb-0 flex items-center gap-2">
                        <i class="bi bi-list-task text-primary"></i>
                        <span>Daftar Penugasan Penilaian</span>
                    </h6>
                </div>
                <div class="card-body p-0">
                    @if($mapelKelas->isEmpty())
                        <div class="alert alert-warning m-3" role="alert">
                            <i class="bi bi-exclamation-triangle me-1"></i> Belum ada penugasan kelas yang diampu pada semester ini.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 45px;">No.</th>
                                        <th>Mata Pelajaran</th>
                                        <th class="text-center" style="width: 120px;">Kelas</th>
                                        <th class="text-center" style="width: 100px;">Siswa</th>
                                        <th>Progress Harian</th>
                                        <th>Progress Rapor</th>
                                        <th class="text-center" style="min-width: 240px;">Aksi / Input Nilai</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($mapelKelas as $index => $mk)
                                        @php
                                            $progress = $mk->progress ?? ['persen' => 0, 'total_siswa' => 0, 'total_tp' => 0, 'persen_akhir' => 0, 'sudah_akhir' => 0];
                                            $harianPct = (int)($progress['persen'] ?? 0);
                                            $akhirPct = (int)($progress['persen_akhir'] ?? 0);
                                            $harianSquareColor = $harianPct >= 100 ? 'text-success' : ($harianPct > 0 ? 'text-warning' : 'text-secondary');
                                            $searchKeywords = strtolower($mk->nama_mapel . ' ' . $mk->nama_kelas . ' ' . ($mk->kode_mapel ?? ''));
                                            $parts = explode(' ', trim($mk->nama_kelas));
                                            $classPrefix = strtolower($parts[0] ?? $mk->nama_kelas);
                                        @endphp
                                        <tr class="mapel-item-row" data-keywords="{{ $searchKeywords }}" data-class-prefix="{{ $classPrefix }}">
                                            <td class="text-center font-bold text-muted">{{ $index + 1 }}</td>
                                            <td>
                                                <div class="flex items-center gap-1.5">
                                                    <i class="bi bi-square-fill me-1.5 {{ $harianSquareColor }}"></i>
                                                    <span class="badge bg-light text-secondary border font-mono me-1">{{ $mk->kode_mapel ?? '-' }}</span>
                                                    <b class="text-slate-800">{{ $mk->nama_mapel }}</b>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-info text-white">{{ $mk->nama_kelas }}</span>
                                            </td>
                                            <td class="text-center">
                                                <b>{{ $progress['total_siswa'] }}</b> Siswa
                                            </td>
                                            <td>
                                                <div class="flex items-center gap-2">
                                                    <div class="progress grow" style="height: 6px; min-width: 80px;">
                                                        <div class="progress-bar {{ $harianPct >= 100 ? 'bg-success' : ($harianPct > 0 ? 'bg-warning' : 'bg-primary') }}" style="width: {{ $harianPct }}%"></div>
                                                    </div>
                                                    <span class="text-[0.875em] font-bold">{{ $harianPct }}%</span>
                                                </div>
                                                <small class="text-muted"><i class="bi bi-bullseye me-1"></i>{{ $progress['total_tp'] }} TP Terdaftar</small>
                                            </td>
                                            <td>
                                                <div class="flex items-center gap-2">
                                                    <div class="progress grow" style="height: 6px; min-width: 80px;">
                                                        <div class="progress-bar {{ $akhirPct >= 100 ? 'bg-success' : ($akhirPct > 0 ? 'bg-warning' : 'bg-primary') }}" style="width: {{ $akhirPct }}%"></div>
                                                    </div>
                                                    <span class="text-[0.875em] font-bold">{{ $akhirPct }}%</span>
                                                </div>
                                                <small class="text-muted"><i class="bi bi-check2-circle me-1"></i>{{ $progress['sudah_akhir'] ?? 0 }}/{{ $progress['total_siswa'] }} Selesai</small>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <div class="inline-flex gap-1 justify-center">
                                                    <a href="{{ route('cbt.guru.nilai.proses', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                                        class="btn btn-action-text btn-action-info" title="Input Nilai Harian / Proses">
                                                        <i class="bi bi-pencil-fill me-1"></i> Harian
                                                    </a>
                                                    <a href="{{ route('cbt.guru.nilai.sts', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                                        class="btn btn-action-text btn-action-warning" title="Input Nilai STS">
                                                        <i class="bi bi-calendar-check-fill me-1"></i> STS
                                                    </a>
                                                    <a href="{{ route('cbt.guru.nilai.akhir', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                                        class="btn btn-action-text btn-action-primary" title="Input Nilai Akhir & Rapor">
                                                        <i class="bi bi-calculator-fill me-1"></i> Akhir
                                                    </a>
                                                    <a href="{{ route('cbt.guru.nilai.rekap', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                                        class="btn btn-action-text btn-outline-secondary" title="Cetak rekap">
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
                </div>
            </div>
        </div>

        <!-- Grid Mode View -->
        <div id="viewGridContainer" class="hidden">
            <div class="grid grid-cols-12 gap-4 mb-4">
                @foreach($mapelKelas as $mk)
                    @php
                        $progress = $mk->progress ?? ['persen' => 0, 'total_siswa' => 0, 'total_tp' => 0, 'persen_akhir' => 0, 'sudah_akhir' => 0];
                        $harianPct = (int)($progress['persen'] ?? 0);
                        $akhirPct = (int)($progress['persen_akhir'] ?? 0);
                        $harianSquareColor = $harianPct >= 100 ? 'text-success' : ($harianPct > 0 ? 'text-warning' : 'text-secondary');
                        $searchKeywords = strtolower($mk->nama_mapel . ' ' . $mk->nama_kelas . ' ' . ($mk->kode_mapel ?? ''));
                        $parts = explode(' ', trim($mk->nama_kelas));
                        $classPrefix = strtolower($parts[0] ?? $mk->nama_kelas);
                    @endphp
                    <div class="md:col-span-6 lg:col-span-4 mapel-item-grid" data-keywords="{{ $searchKeywords }}" data-class-prefix="{{ $classPrefix }}">
                        <div class="card border shadow-sm rounded-xl h-full p-3 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <h6 class="font-bold text-dark mb-0 overflow-hidden text-ellipsis whitespace-nowrap">
                                        <i class="bi bi-square-fill me-1 {{ $harianSquareColor }}"></i>
                                        {{ $mk->nama_mapel }}
                                    </h6>
                                    <span class="badge bg-info">{{ $mk->nama_kelas }}</span>
                                </div>
                                <div class="text-sm text-muted mb-2">
                                    Kode: <b>{{ $mk->kode_mapel ?? '-' }}</b> | Siswa: <b>{{ $progress['total_siswa'] }}</b>
                                </div>

                                <div class="mb-2">
                                    <div class="flex justify-between text-xs mb-1">
                                        <span>Progress Harian</span>
                                        <b>{{ $harianPct }}%</b>
                                    </div>
                                    <div class="progress" style="height: 5px;">
                                        <div class="progress-bar {{ $harianPct >= 100 ? 'bg-success' : ($harianPct > 0 ? 'bg-warning' : 'bg-primary') }}" style="width: {{ $harianPct }}%"></div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="flex justify-between text-xs mb-1">
                                        <span>Nilai Akhir Rapor</span>
                                        <b>{{ $akhirPct }}%</b>
                                    </div>
                                    <div class="progress" style="height: 5px;">
                                        <div class="progress-bar {{ $akhirPct >= 100 ? 'bg-success' : ($akhirPct > 0 ? 'bg-warning' : 'bg-primary') }}" style="width: {{ $akhirPct }}%"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex gap-1 justify-between border-t pt-2">
                                <a href="{{ route('cbt.guru.nilai.proses', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                    class="btn btn-action-text btn-action-info flex-1 justify-center">
                                    <i class="bi bi-pencil-fill me-1"></i> Harian
                                </a>
                                <a href="{{ route('cbt.guru.nilai.sts', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                    class="btn btn-action-text btn-action-warning flex-1 justify-center">
                                    <i class="bi bi-calendar-check-fill me-1"></i> STS
                                </a>
                                <a href="{{ route('cbt.guru.nilai.akhir', ['mapel' => $mk->id_mapel, 'kelas' => $mk->id_kelas, 'id_guru' => $idGuruSelected]) }}"
                                    class="btn btn-action-text btn-action-primary flex-1 justify-center">
                                    <i class="bi bi-calculator-fill me-1"></i> Akhir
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

    function switchViewMode(mode) {
        if (mode === 'grid') {
            $('#viewListContainer').addClass('hidden');
            $('#viewGridContainer').removeClass('hidden');
            $('#btnModeGrid').addClass('active btn-primary').removeClass('btn-outline-primary');
            $('#btnModeList').removeClass('active btn-primary').addClass('btn-outline-primary');
        } else {
            $('#viewGridContainer').addClass('hidden');
            $('#viewListContainer').removeClass('hidden');
            $('#btnModeList').addClass('active btn-primary').removeClass('btn-outline-primary');
            $('#btnModeGrid').removeClass('active btn-primary').addClass('btn-outline-primary');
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
        $('#filterPills .badge').removeClass('bg-primary').addClass('bg-secondary');
        $(el).removeClass('bg-secondary').addClass('bg-primary');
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
