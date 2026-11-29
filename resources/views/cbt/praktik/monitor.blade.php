@extends('layouts.cbt_admin')

@section('title')Monitoring Praktik: {{ $praktik->judul ?? 'Ujian' }}@endsection
@section('page-title', 'Live Monitor Ujian Praktik')
@section('page-icon', 'ri-computer-line')
@section('page-subtitle'){{ $praktik->judul ?? '-' }} ({{ $praktik->mapel->name ?? 'Semua Mapel' }})@endsection

@section('content')
@php
    $inpSm = 'rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $inpCari = str_replace('px-2.5', 'px-4', $inpSm);
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-2.5 py-1.5 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnGhost = $btnBase.' border border-slate-300 bg-white px-2.5 py-1.5 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
    $badgePill = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $badgeNeutral = $badgePill.' border-slate-300 bg-slate-100 text-slate-600';
    $badgeSky = $badgePill.' border-sky-300 bg-sky-50 text-sky-700';
    $badgeStatus = 'status-badge inline-flex items-center rounded-full border px-2 py-1 text-[0.68rem] font-semibold uppercase';
    $badgeSelesai = $badgeStatus.' border-emerald-300 bg-emerald-50 text-emerald-700';
    $badgeKerja = $badgeStatus.' border-amber-300 bg-amber-50 text-amber-700';
    $badgeBelum = $badgeStatus.' border-slate-300 bg-slate-100 text-slate-600';
    $iconBtn = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border border-sky-300 bg-white text-xs text-sky-600 transition hover:bg-sky-600 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500';
    $avatar = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-600';
    $statCard = 'h-full';
    $statIcon = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] text-base';
    $th = 'px-3 py-2.5 text-left font-bold';
    $thC = 'px-3 py-2.5 text-center font-bold';
@endphp

<div class="mb-2 grid grid-cols-12 gap-6">
    <div class="col-span-12">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="{{ $badgeNeutral }}">{{ $praktik->judul }}</span>
                <span class="{{ $badgeSky }}">{{ $praktik->mapel->name ?? '-' }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('cbt.praktik.hasil.index', ['id' => $praktik->id, 'view' => 'html']) }}" class="{{ $btnPrimary }}">
                    <i class="ri ri-edit-box-line"></i> Penilaian
                </a>
                <a href="{{ route('cbt.praktik.index') }}" class="{{ $btnGhost }}">
                    <i class="ri ri-arrow-left-line"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Summary Stats --}}
<div class="mb-4 grid grid-cols-12 gap-4">
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="{{ $statCard }}" padding="p-3">
            <div class="flex items-center gap-3">
                <div class="{{ $statIcon }} bg-primary-50 text-primary-600">
                    <i class="ri ri-group-fill"></i>
                </div>
                <div>
                    <div class="text-[0.65rem] font-bold uppercase tracking-wider text-slate-500">Total Siswa</div>
                    <h4 class="mb-0 text-xl font-bold text-slate-800 counter-siswa">{{ $statistics->total_peserta ?? 0 }}</h4>
                </div>
            </div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="{{ $statCard }}" padding="p-3">
            <div class="flex items-center gap-3">
                <div class="{{ $statIcon }} bg-emerald-50 text-emerald-600">
                    <i class="ri ri-checkbox-circle-fill"></i>
                </div>
                <div>
                    <div class="text-[0.65rem] font-bold uppercase tracking-wider text-slate-500">Selesai</div>
                    <h4 class="mb-0 text-xl font-bold text-slate-800 counter-selesai">{{ $statistics->total_selesai ?? 0 }}</h4>
                </div>
            </div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="{{ $statCard }}" padding="p-3">
            <div class="flex items-center gap-3">
                <div class="{{ $statIcon }} bg-amber-50 text-amber-600">
                    <i class="ri ri-history-line"></i>
                </div>
                <div>
                    <div class="text-[0.65rem] font-bold uppercase tracking-wider text-slate-500">Sedang Kerja</div>
                    <h4 class="mb-0 text-xl font-bold text-slate-800 counter-kerja">{{ $statistics->total_sedang_mengerjakan ?? 0 }}</h4>
                </div>
            </div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="{{ $statCard }}" padding="p-3">
            <div class="flex items-center gap-3">
                <div class="{{ $statIcon }} bg-sky-50 text-sky-600">
                    <i class="ri ri-calculator-line"></i>
                </div>
                <div>
                    <div class="text-[0.65rem] font-bold uppercase tracking-wider text-slate-500">Rerata Nilai</div>
                    <h4 class="mb-0 text-xl font-bold text-slate-800 counter-rata">{{ number_format($statistics->rata_nilai ?? 0, 1) }}</h4>
                </div>
            </div>
        </x-admin::card>
    </div>
</div>

{{-- Controls & Filter --}}
<div class="mb-4 flex flex-wrap items-center gap-4">
    <div class="shrink-0">
        <div class="flex items-center gap-3 rounded-full border border-slate-200 bg-white px-3 py-2 shadow-sm">
            <div class="flex items-center gap-1.5 text-[0.875em] font-bold text-slate-600"><span class="inline-block h-2 w-2 rounded-full bg-emerald-500"></span>SELESAI</div>
            <div class="flex items-center gap-1.5 text-[0.875em] font-bold text-slate-600"><span class="inline-block h-2 w-2 rounded-full bg-amber-500"></span>KERJA</div>
            <div class="flex items-center gap-1.5 text-[0.875em] font-bold text-slate-600"><span class="inline-block h-2 w-2 rounded-full bg-slate-400"></span>BELUM</div>
        </div>
    </div>
    @if (!empty($listKelas) && count($listKelas) > 1)
    <div class="shrink-0">
        <select id="filterKelas" class="{{ $inpSm }} h-[38px] w-[170px] font-bold text-primary-600">
            <option value="">Semua Kelas</option>
            @foreach ($listKelas as $kls)
                <option value="{{ $kls->id }}" {{ $id_kelas_selected == $kls->id ? 'selected' : '' }}>{{ $kls->name }}</option>
            @endforeach
        </select>
    </div>
    @endif
    <div class="min-w-0 flex-1">
        <input type="text" id="searchSiswa" class="{{ $inpCari }} h-[38px] w-full rounded-full" placeholder="Cari nama atau NIS siswa…">
    </div>
    <div class="shrink-0">
        <div class="flex gap-2">
            <div class="inline-flex overflow-hidden rounded-lg border border-slate-300 shadow-sm" role="group">
                <button type="button" class="inline-flex h-8 w-9 items-center justify-center border-r border-slate-300 bg-white text-slate-600 transition hover:bg-slate-50" id="viewGrid" title="Grid View"><i class="ri ri-grid-fill"></i></button>
                <button type="button" class="inline-flex h-8 w-9 items-center justify-center bg-primary-600 text-white transition hover:bg-primary-700" id="viewTable" title="Table View"><i class="ri ri-task-line"></i></button>
            </div>
            <button type="button" class="inline-flex items-center gap-1 rounded-[10px] border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-teal-700 hover:bg-teal-50 hover:text-teal-700" onclick="refreshData()">
                <i class="js-refresh-icon ri ri-refresh-line"></i> Refresh
            </button>
        </div>
    </div>
</div>

{{-- Content --}}
<x-admin::card class="mb-4" padding="p-0">
    <div id="monitoringTableContent">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm" id="mainTable">
                <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="{{ $thC }} w-[50px]">No</th>
                        <th class="{{ $th }}">Peserta</th>
                        <th class="{{ $thC }} w-[140px]">Kelas</th>
                        <th class="{{ $thC }} w-[140px]">Status</th>
                        <th class="{{ $thC }} w-[120px]">Mulai</th>
                        <th class="{{ $thC }} w-[120px]">Nilai</th>
                        <th class="{{ $thC }} w-[100px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($siswa as $idx => $s)
                    @php
                        $res = $progress[$s->id] ?? null;
                        $status = $res->status_pengerjaan ?? 'belum_mulai';
                        $badgeClass = match($status) {
                            'selesai' => $badgeSelesai,
                            'sedang_mengerjakan' => $badgeKerja,
                            default => $badgeBelum
                        };
                        $kkmMnt = (float)($praktik->kkm ?: 70);
                    @endphp
                    <tr class="siswa-row align-middle transition hover:bg-slate-50/70" data-siswa-id="{{ $s->id }}" data-nama="{{ strtolower($s->name) }}" data-nis="{{ $s->nis ?? '' }}">
                        <td class="px-3 py-2.5 text-center text-xs text-slate-500">{{ $idx + 1 }}</td>
                        <td class="px-3 py-2.5">
                            <div class="flex items-center gap-2">
                                <div class="{{ $avatar }}">{{ strtoupper(substr($s->name, 0, 1)) }}</div>
                                <div>
                                    <div class="text-[0.875em] font-bold text-slate-800">{{ $s->name }}</div>
                                    <div class="text-[0.68rem] text-slate-500">NIS: {{ $s->nis ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 text-center text-[0.875em]">{{ $s->classroom->name ?? '-' }}</td>
                        <td class="px-3 py-2.5 text-center">
                            <span class="{{ $badgeClass }}">
                                {{ str_replace('_', ' ', $status) }}
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-center text-[0.875em] text-slate-500">
                            {{ !empty($res->waktu_mulai) ? date('H:i:s', strtotime($res->waktu_mulai)) : '—' }}
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            @if ($status === 'selesai' && $res->nilai_akhir !== null)
                                @php $lulus = (float)$res->nilai_akhir >= $kkmMnt; @endphp
                                <span class="font-bold {{ $lulus ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ number_format($res->nilai_akhir, 1) }}
                                </span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            @if ($res && $res->id)
                            <a href="{{ route('cbt.praktik.hasil.show', ['hasilId' => $res->id, 'view' => 'html']) }}" class="{{ $iconBtn }}" title="Lihat Hasil">
                                <i class="ri ri-eye-line"></i>
                            </a>
                            @else
                            <span class="text-[0.875em] text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-3 py-5 text-center text-slate-500">
                            <i class="ri ri-inbox-line mb-2 block text-[2.5rem] text-slate-300"></i>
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
                $avatarTone = match($status) {
                    'selesai' => 'bg-emerald-100 text-emerald-700',
                    'sedang_mengerjakan' => 'bg-amber-100 text-amber-700',
                    default => 'bg-slate-100 text-slate-600',
                };
                $dotTone = match($status) {
                    'selesai' => 'bg-emerald-500',
                    'sedang_mengerjakan' => 'bg-amber-500 animate-pulse',
                    default => 'bg-slate-400',
                };
                $kkmMnt = (float)($praktik->kkm ?: 70);
            @endphp
            <div class="siswa-card col-span-6 md:col-span-4 lg:col-span-3 xl:col-span-2" data-siswa-id="{{ $s->id }}" data-nama="{{ strtolower($s->name) }}" data-nis="{{ $s->nis ?? '' }}">
                <div class="h-full rounded-xl border border-slate-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="mb-2 flex items-start justify-between">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg text-xs font-bold {{ $avatarTone }}">
                            {{ strtoupper(substr($s->name, 0, 1)) }}
                        </div>
                        <span class="mt-1 inline-block h-2 w-2 rounded-full {{ $dotTone }}"></span>
                    </div>
                    <div class="mb-1 truncate text-[0.875em] font-bold text-slate-800">{{ $s->name }}</div>
                    <div class="mb-2 text-[0.65rem] text-slate-500">{{ $s->classroom->name ?? '-' }}</div>

                    @if ($status === 'selesai' && $res->nilai_akhir !== null)
                        @php $lulus = (float)$res->nilai_akhir >= $kkmMnt; @endphp
                        <div class="rounded-lg bg-slate-50 p-1 text-center">
                            <span class="text-[0.85rem] font-bold {{ $lulus ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ number_format($res->nilai_akhir, 1) }}
                            </span>
                        </div>
                    @elseif ($status === 'sedang_mengerjakan')
                        <div class="h-1 w-full overflow-hidden rounded-full bg-amber-100">
                            <div class="h-full w-full animate-pulse rounded-full bg-amber-500"></div>
                        </div>
                    @else
                        <div class="text-center text-[0.65rem] text-slate-500">Belum mulai</div>
                    @endif

                    @if ($res && $res->id)
                    <div class="mt-2 text-center">
                        <a href="{{ route('cbt.praktik.hasil.show', ['hasilId' => $res->id, 'view' => 'html']) }}" class="text-[0.875em] font-semibold text-primary-600 no-underline hover:underline">Detail</a>
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</x-admin::card>
@endsection

@push('scripts')
<script>
    const MONITOR_KKM = {{ (float)($praktik->kkm ?: 70) }};

    function refreshData() {
        const icon = document.querySelector('.js-refresh-icon');
        if (icon) icon.classList.add('animate-spin');

        const kelas = document.getElementById('filterKelas');
        const url = "{{ route('cbt.praktik.monitor_data', $praktik->id) }}" +
            (kelas && kelas.value ? '?kelas=' + encodeURIComponent(kelas.value) : '');

        fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then(function(res) {
                return res.json().catch(function() { return {}; }).then(function(json) {
                    if (!res.ok) throw json;
                    return json;
                });
            })
            .then(function(res) {
                if (res.status && res.progress) {
                    updateProgressTable(res.progress);
                    if (res.statistics) {
                        document.querySelectorAll('.counter-siswa').forEach(el => el.textContent = res.statistics.total_peserta);
                        document.querySelectorAll('.counter-selesai').forEach(el => el.textContent = res.statistics.total_selesai);
                        document.querySelectorAll('.counter-kerja').forEach(el => el.textContent = res.statistics.total_sedang_mengerjakan);
                        document.querySelectorAll('.counter-rata').forEach(el => el.textContent = res.statistics.rata_nilai);
                    }
                }
            })
            .catch(function() {})
            .finally(function() {
                setTimeout(function() {
                    if (icon) icon.classList.remove('animate-spin');
                }, 400);
            });
    }

    function updateProgressTable(progress) {
        document.querySelectorAll('.siswa-row').forEach(function(row) {
            const siswaId = row.dataset.siswaId;
            const data = progress[siswaId];
            if (!data) return;
            const status = data.status_pengerjaan;
            const base = "status-badge inline-flex items-center rounded-full border px-2 py-1 text-[0.68rem] font-semibold uppercase ";
            const badgeClass = status === 'selesai' ? base + 'border-emerald-300 bg-emerald-50 text-emerald-700' :
                (status === 'sedang_mengerjakan' ? base + 'border-amber-300 bg-amber-50 text-amber-700' : base + 'border-slate-300 bg-slate-100 text-slate-600');
            const badge = row.querySelector('.status-badge');
            if (badge) { badge.className = badgeClass; badge.textContent = status.replace('_', ' '); }
            if (data.waktu_mulai) {
                const td5 = row.querySelector('td:nth-child(5)');
                if (td5) td5.textContent = data.waktu_mulai;
            }
            if (status === 'selesai' && data.nilai_akhir !== null) {
                const score = parseFloat(data.nilai_akhir);
                const isPass = score >= MONITOR_KKM;
                const td6 = row.querySelector('td:nth-child(6)');
                if (td6) td6.innerHTML = `<span class="font-bold ${isPass ? 'text-emerald-600' : 'text-red-600'}">${score.toFixed(1)}</span>`;
            }
        });
    }

    document.getElementById('filterKelas').addEventListener('change', function() {
        const kelasId = this.value;
        let url = '{{ route("cbt.praktik.monitor", $praktik->id) }}';
        if (kelasId) url += '?kelas=' + encodeURIComponent(kelasId);
        window.location.href = url;
    });

    document.getElementById('searchSiswa').addEventListener('keyup', function() {
        const val = this.value.toLowerCase();
        document.querySelectorAll('.siswa-card, .siswa-row').forEach(function(el) {
            const name = String(el.dataset.nama || '');
            const nis = String(el.dataset.nis || '');
            el.style.display = (name.includes(val) || nis.includes(val)) ? '' : 'none';
        });
    });

    const ON = 'bg-primary-600 text-white hover:bg-primary-700';
    const OFF = 'bg-white text-slate-600 hover:bg-slate-50';
    const setView = function(mode) {
        const grid = document.getElementById('viewGrid');
        const table = document.getElementById('viewTable');
        const gridContent = document.getElementById('monitoringGridContent');
        const tableContent = document.getElementById('monitoringTableContent');
        if (mode === 'grid') {
            grid.className = grid.className.replace(OFF, '').trim() + ' ' + ON;
            table.className = table.className.replace(ON, '').trim() + ' ' + OFF;
            gridContent.classList.remove('hidden');
            tableContent.classList.add('hidden');
        } else {
            table.className = table.className.replace(OFF, '').trim() + ' ' + ON;
            grid.className = grid.className.replace(ON, '').trim() + ' ' + OFF;
            gridContent.classList.add('hidden');
            tableContent.classList.remove('hidden');
        }
    };
    document.getElementById('viewGrid').addEventListener('click', function() { setView('grid'); });
    document.getElementById('viewTable').addEventListener('click', function() { setView('table'); });

    setInterval(refreshData, 15000);
</script>
@endpush
