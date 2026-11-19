@extends('layouts.cbt_admin')

@section('title')Monitoring Praktik: {{ $praktik->judul ?? 'Ujian' }}@endsection
@section('page-title', 'Live Monitor Ujian Praktik')
@section('page-icon', 'bi-display')
@section('page-subtitle'){{ $praktik->judul ?? '-' }} ({{ $praktik->mapel->name ?? 'Semua Mapel' }})@endsection

@section('styles')
<style>
    .km-table-card {
        background: #fff;
        border-radius: 16px;
        border: 1px solid rgba(0,0,0,0.06);
        box-shadow: 0 2px 12px rgba(0,0,0,0.04);
    }
    .km-tips-icon {
        width: 36px; height: 36px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.1rem; flex-shrink: 0;
    }
    .status-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 5px; }
    .pulse { animation: pulse-anim 2s infinite; }
    @keyframes pulse-anim { 0% { opacity: 1; } 50% { opacity: 0.4; } 100% { opacity: 1; } }
    .btn-refresh-minimal {
        border: 1.5px solid #e2e8f0; background: #fff; color: #64748b;
        border-radius: 10px; padding: 0.4rem 0.8rem; font-weight: 600; font-size: 0.8rem;
    }
    .btn-refresh-minimal:hover { border-color: #00695c; color: #00695c; background: #f0fdfa; }
    .avatar-mini {
        width: 32px; height: 32px; border-radius: 8px;
        background: #f1f5f9; color: #475569;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 0.75rem;
    }
    .grid-card-siswa {
        border: 1px solid #f1f5f9; border-radius: 12px; padding: 1rem;
        background: #fff; transition: all 0.2s;
    }
    .grid-card-siswa:hover { transform: translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.08); }
</style>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-6">
    <div class="col-span-12">
        <div class="flex flex-wrap justify-between items-center gap-2 mb-2">
            <div>
                <span class="badge bg-dark me-1">{{ $praktik->judul }}</span>
                <span class="badge bg-secondary">{{ $praktik->mapel->name ?? '-' }}</span>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('cbt.praktik.hasil.index', ['id' => $praktik->id, 'view' => 'html']) }}" class="btn btn-primary btn-sm rounded-full px-3 shadow-sm">
                    <i class="bi bi-pencil-square me-1"></i> Penilaian
                </a>
                <a href="{{ route('cbt.praktik.index') }}" class="btn btn-outline-secondary btn-sm rounded-full px-3">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Summary Stats --}}
<div class="grid grid-cols-12 gap-4 mb-4">
    <div class="md:col-span-3 col-span-6">
        <div class="card border-0 shadow-sm rounded-2xl h-full p-3">
            <div class="flex items-center">
                <div class="km-tips-icon me-3 bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <div class="uppercase text-muted font-bold" style="font-size: 0.65rem;">Total Siswa</div>
                    <h4 class="font-bold mb-0 text-dark counter-siswa">{{ $statistics->total_peserta ?? 0 }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="md:col-span-3 col-span-6">
        <div class="card border-0 shadow-sm rounded-2xl h-full p-3">
            <div class="flex items-center">
                <div class="km-tips-icon me-3 bg-success bg-opacity-10 text-success">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div>
                    <div class="uppercase text-muted font-bold" style="font-size: 0.65rem;">Selesai</div>
                    <h4 class="font-bold mb-0 text-dark counter-selesai">{{ $statistics->total_selesai ?? 0 }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="md:col-span-3 col-span-6">
        <div class="card border-0 shadow-sm rounded-2xl h-full p-3">
            <div class="flex items-center">
                <div class="km-tips-icon me-3 bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <div class="uppercase text-muted font-bold" style="font-size: 0.65rem;">Sedang Kerja</div>
                    <h4 class="font-bold mb-0 text-dark counter-kerja">{{ $statistics->total_sedang_mengerjakan ?? 0 }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="md:col-span-3 col-span-6">
        <div class="card border-0 shadow-sm rounded-2xl h-full p-3">
            <div class="flex items-center">
                <div class="km-tips-icon me-3 bg-info bg-opacity-10 text-info">
                    <i class="bi bi-calculator"></i>
                </div>
                <div>
                    <div class="uppercase text-muted font-bold" style="font-size: 0.65rem;">Rerata Nilai</div>
                    <h4 class="font-bold mb-0 text-dark counter-rata">{{ number_format($statistics->rata_nilai ?? 0, 1) }}</h4>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Controls & Filter --}}
<div class="flex flex-wrap gap-4 mb-4 items-center">
    <div class="shrink-0">
        <div class="bg-white p-2 px-3 rounded-full shadow-xs border flex gap-3 items-center">
            <div class="text-[0.875em] font-bold"><span class="status-dot bg-success"></span>SELESAI</div>
            <div class="text-[0.875em] font-bold"><span class="status-dot bg-warning"></span>KERJA</div>
            <div class="text-[0.875em] font-bold"><span class="status-dot bg-secondary"></span>BELUM</div>
        </div>
    </div>
    @if (!empty($listKelas) && count($listKelas) > 1)
    <div class="shrink-0">
        <select id="filterKelas" class="form-select form-select-sm rounded-full border px-3 font-bold text-primary" style="width: 170px; height: 38px;">
            <option value="">Semua Kelas</option>
            @foreach ($listKelas as $kls)
                <option value="{{ $kls->id }}" {{ $id_kelas_selected == $kls->id ? 'selected' : '' }}>{{ $kls->name }}</option>
            @endforeach
        </select>
    </div>
    @endif
    <div class="flex-1 min-w-0">
        <div class="relative">
            <input type="text" id="searchSiswa" class="form-control rounded-full px-4" style="height: 38px; font-size: 0.85rem;" placeholder="Cari nama atau NIS siswa…">
        </div>
    </div>
    <div class="shrink-0">
        <div class="flex gap-2">
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" id="viewGrid" title="Grid View"><i class="bi bi-grid-fill"></i></button>
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 active" id="viewTable" title="Table View"><i class="bi bi-list-task"></i></button>
            </div>
            <button type="button" class="btn-refresh-minimal" onclick="refreshData()">
                <i class="bi bi-arrow-repeat me-1"></i> Refresh
            </button>
        </div>
    </div>
</div>

{{-- Content --}}
<div class="km-table-card mb-4">
    <div id="monitoringTableContent">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="mainTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;" class="text-center">No</th>
                        <th>Peserta</th>
                        <th class="text-center" style="width: 140px;">Kelas</th>
                        <th class="text-center" style="width: 140px;">Status</th>
                        <th class="text-center" style="width: 120px;">Mulai</th>
                        <th class="text-center" style="width: 120px;">Nilai</th>
                        <th class="text-center" style="width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswa as $idx => $s)
                    @php
                        $res = $progress[$s->id] ?? null;
                        $status = $res->status_pengerjaan ?? 'belum_mulai';
                        $badgeClass = match($status) {
                            'selesai' => 'bg-success-subtle text-success border border-success border-opacity-25',
                            'sedang_mengerjakan' => 'bg-warning-subtle text-warning border border-warning border-opacity-25',
                            default => 'bg-light text-muted border'
                        };
                        $kkmMnt = (float)($praktik->kkm ?: 70);
                    @endphp
                    <tr class="siswa-row" data-siswa-id="{{ $s->id }}" data-nama="{{ strtolower($s->name) }}" data-nis="{{ $s->nis ?? '' }}">
                        <td class="text-center text-muted text-[0.875em]">{{ $idx + 1 }}</td>
                        <td>
                            <div class="flex items-center">
                                <div class="avatar-mini me-2">{{ strtoupper(substr($s->name, 0, 1)) }}</div>
                                <div>
                                    <div class="font-bold text-dark text-[0.875em]">{{ $s->name }}</div>
                                    <div class="text-muted" style="font-size: 0.68rem;">NIS: {{ $s->nis ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-center text-[0.875em]">{{ $s->classroom->name ?? '-' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $badgeClass }} rounded-full px-2 py-1" style="font-size: 0.68rem; text-transform: uppercase;">
                                {{ str_replace('_', ' ', $status) }}
                            </span>
                        </td>
                        <td class="text-center text-[0.875em] text-muted">
                            {{ !empty($res->waktu_mulai) ? date('H:i:s', strtotime($res->waktu_mulai)) : '—' }}
                        </td>
                        <td class="text-center">
                            @if ($status === 'selesai' && $res->nilai_akhir !== null)
                                @php $lulus = (float)$res->nilai_akhir >= $kkmMnt; @endphp
                                <span class="font-bold {{ $lulus ? 'text-success' : 'text-danger' }}">
                                    {{ number_format($res->nilai_akhir, 1) }}
                                </span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($res && $res->id)
                            <a href="{{ route('cbt.praktik.hasil.show', ['hasilId' => $res->id, 'view' => 'html']) }}" class="btn btn-outline-info btn-sm rounded-full px-2 py-1" title="Lihat Hasil">
                                <i class="bi bi-eye"></i>
                            </a>
                            @else
                            <span class="text-muted text-[0.875em]">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox text-[2.5rem] block mb-2 opacity-50"></i>
                            Tidak ada data siswa terdaftar.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Grid View --}}
    <div id="monitoringGridContent" class="hidden p-4">
        <div class="grid grid-cols-12 gap-4">
            @foreach ($siswa as $s)
            @php
                $res = $progress[$s->id] ?? null;
                $status = $res->status_pengerjaan ?? 'belum_mulai';
                $color = match($status) { 'selesai' => 'success', 'sedang_mengerjakan' => 'warning', default => 'secondary' };
                $kkmMnt = (float)($praktik->kkm ?: 70);
            @endphp
            <div class="xl:col-span-2 lg:col-span-3 md:col-span-4 sm:col-span-6 siswa-card" data-siswa-id="{{ $s->id }}" data-nama="{{ strtolower($s->name) }}" data-nis="{{ $s->nis ?? '' }}">
                <div class="grid-card-siswa">
                    <div class="flex justify-between items-start mb-2">
                        <div class="avatar-mini bg-{{ $color }} bg-opacity-10 text-{{ $color }}">
                            {{ strtoupper(substr($s->name, 0, 1)) }}
                        </div>
                        <span class="status-dot bg-{{ $color }} {{ $status === 'sedang_mengerjakan' ? 'pulse' : '' }}"></span>
                    </div>
                    <div class="font-bold text-dark text-[0.875em] overflow-hidden text-ellipsis whitespace-nowrap mb-1">{{ $s->name }}</div>
                    <div class="text-muted mb-2" style="font-size: 0.65rem;">{{ $s->classroom->name ?? '-' }}</div>

                    @if ($status === 'selesai' && $res->nilai_akhir !== null)
                        @php $lulus = (float)$res->nilai_akhir >= $kkmMnt; @endphp
                        <div class="text-center p-1 rounded bg-light border-0">
                            <span class="font-bold {{ $lulus ? 'text-success' : 'text-danger' }}" style="font-size: 0.85rem;">
                                {{ number_format($res->nilai_akhir, 1) }}
                            </span>
                        </div>
                    @elseif ($status === 'sedang_mengerjakan')
                        <div class="progress" style="height: 4px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-warning" style="width: 100%"></div>
                        </div>
                    @else
                        <div class="text-center text-[0.875em] text-muted" style="font-size: 0.65rem;">Belum mulai</div>
                    @endif

                    @if ($res && $res->id)
                    <div class="mt-2 text-center">
                        <a href="{{ route('cbt.praktik.hasil.show', ['hasilId' => $res->id, 'view' => 'html']) }}" class="no-underline text-[0.875em] text-primary">Detail</a>
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const MONITOR_KKM = {{ (float)($praktik->kkm ?: 70) }};

    function refreshData() {
        const $btn = $('.btn-refresh-minimal');
        $btn.find('i').addClass('spinner-border spinner-border-sm border-0').removeClass('bi-arrow-repeat');

        $.get("{{ route('cbt.praktik.monitor_data', $praktik->id) }}", {
            kelas: $('#filterKelas').val()
        }, function(res) {
            if (res.status && res.progress) {
                updateProgressTable(res.progress);
                if (res.statistics) {
                    $('.counter-siswa').text(res.statistics.total_peserta);
                    $('.counter-selesai').text(res.statistics.total_selesai);
                    $('.counter-kerja').text(res.statistics.total_sedang_mengerjakan);
                    $('.counter-rata').text(res.statistics.rata_nilai);
                }
            }
        }, 'json').always(() => {
            setTimeout(() => {
                $btn.find('i').removeClass('spinner-border spinner-border-sm border-0').addClass('bi-arrow-repeat');
            }, 400);
        });
    }

    function updateProgressTable(progress) {
        $('.siswa-row').each(function() {
            const siswaId = $(this).data('siswa-id');
            const data = progress[siswaId];
            if (data) {
                const status = data.status_pengerjaan;
                const badgeClass = status === 'selesai' ? 'bg-success-subtle text-success border border-success border-opacity-25' :
                    (status === 'sedang_mengerjakan' ? 'bg-warning-subtle text-warning border border-warning border-opacity-25' : 'bg-light text-muted border');
                $(this).find('.badge').first().attr('class', 'badge rounded-full px-2 py-1' + badgeClass).text(status.replace('_', ' '));
                if (data.waktu_mulai) $(this).find('td:nth-child(5)').text(data.waktu_mulai);
                if (status === 'selesai' && data.nilai_akhir !== null) {
                    const score = parseFloat(data.nilai_akhir);
                    const isPass = score >= MONITOR_KKM;
                    $(this).find('td:nth-child(6)').html(`<span class="font-bold ${isPass ? 'text-success' 'text-danger'}">${score.toFixed(1)}</span>`);
                }
            }
        });
    }

    $('#filterKelas').change(function() {
        const kelasId = $(this).val();
        let url = '{{ route("cbt.praktik.monitor", $praktik->id) }}';
        if (kelasId) url += '?kelas=' + kelasId;
        window.location.href = url;
    });

    $('#searchSiswa').on('keyup', function() {
        const val = $(this).val().toLowerCase();
        $('.siswa-card, .siswa-row').each(function() {
            const name = String($(this).data('nama') || '');
            const nis = String($(this).data('nis') || '');
            if (name.includes(val) || nis.includes(val)) $(this).show();
            else $(this).hide();
        });
    });

    $('#viewGrid').on('click', function() {
        $(this).addClass('active');
        $('#viewTable').removeClass('active');
        $('#monitoringGridContent').removeClass('hidden');
        $('#monitoringTableContent').addClass('hidden');
    });

    $('#viewTable').on('click', function() {
        $(this).addClass('active');
        $('#viewGrid').removeClass('active');
        $('#monitoringGridContent').addClass('hidden');
        $('#monitoringTableContent').removeClass('hidden');
    });

    $(document).ready(function() {
        setInterval(refreshData, 15000);
    });
</script>
@endpush
