@extends('layouts.cbt_admin')

@php
    $hasils = $paginator ?? collect();
    $totalPeserta = $hasils->total();
    $sudahKumpul = $hasils->filter(fn ($h) => ($h->status_pengerjaan ?? '') === \App\Models\PraktikHasil::STATUS_SELESAI)->count();
    // 'dinilai' bukan nilai kolomnya (belum_dinilai/sudah_dinilai), jadi metrik ini selalu 0.
    $sudahNilai = $hasils->filter(fn ($h) => ($h->status_penilaian ?? '') === \App\Models\PraktikHasil::PENILAIAN_SUDAH)->count();
    $avgNilai = $sudahNilai > 0
        ? round($hasils->where('status_penilaian', \App\Models\PraktikHasil::PENILAIAN_SUDAH)->avg('nilai_akhir'), 1)
        : '-';
    // Unduhan dan cetakan memakai penyaring yang sedang aktif di layar ini.
    $tautanLaporan = ['id' => $praktik->id] + request()->only(['status_pengerjaan', 'status_penilaian']);
@endphp

@section('title')Penilaian Ujian Praktik - {{ $praktik->judul }}@endsection
@section('page-title', 'Penilaian Ujian Praktik')
@section('page-icon', 'bi-check2-square')
@section('page-subtitle')
    {{ $praktik->judul }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.praktik.index') }}">Ujian Praktik</a></li>
    <li class="breadcrumb-item active">Penilaian</li>
@endsection

@section('content')
@php
    $inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $lbl = 'mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-2.5 py-1.5 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnGhost = $btnBase.' border border-slate-300 bg-white px-2.5 py-1.5 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
    $btnSoft = $btnBase.' border border-primary-500/40 bg-white px-2.5 py-1.5 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500';
    $btnWarnSoft = $btnBase.' border border-amber-400/60 bg-white px-2.5 py-1.5 text-amber-700 hover:bg-amber-50 focus-visible:ring-amber-400';
    $iconBtn = 'inline-flex h-8 w-8 items-center justify-center rounded-lg border transition focus:outline-none focus-visible:ring-2';
    $badgePill = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $badgeOk = $badgePill.' border-emerald-300 bg-emerald-50 text-emerald-700';
    $badgeWarn = $badgePill.' border-amber-300 bg-amber-50 text-amber-700';
    $badgeNeutral = $badgePill.' border-slate-300 bg-slate-100 text-slate-600';
    $modalOverlay = 'fixed inset-0 z-[1055] flex items-start justify-center overflow-y-auto bg-slate-900/55 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-white/80 transition hover:bg-white/20 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-3';
@endphp

<!-- Info Card -->
<x-admin::card class="mb-4" padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
        <div>
            <h5 class="mb-1 text-base font-bold text-slate-800">{{ $praktik->judul }}</h5>
            <div class="flex flex-wrap items-center gap-2">
                <span class="{{ $badgePill }} border-primary-300 bg-primary-50 text-primary-700">{{ $praktik->mapel->name ?? 'Semua Mapel' }}</span>
                <span class="{{ $badgeNeutral }}">{{ ucwords(str_replace('_', ' ', $praktik->jenis_praktik ?? 'praktik')) }}</span>
                <span class="{{ $badgeNeutral }}">{{ $praktik->tahunAjaran->tahun ?? '-' }}</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('cbt.praktik.index') }}" class="{{ $btnGhost }}">
                <i class="bi bi-arrow-left"></i> Kembali ke Daftar
            </a>
            <a href="{{ route('cbt.praktik.audit.index', ['id' => $praktik->id, 'view' => 'html']) }}" class="{{ $btnWarnSoft }}">
                <i class="bi bi-clock-history"></i> Audit Nilai
            </a>
            <a href="{{ route('cbt.praktik.hasil.cetak', $tautanLaporan) }}"
                target="_blank" rel="noopener" class="{{ $btnSoft }}">
                <i class="bi bi-printer"></i> Cetak Laporan
            </a>
            <a href="{{ route('cbt.praktik.hasil.export', $tautanLaporan) }}" class="{{ $btnPrimary }}">
                <i class="bi bi-file-earmark-spreadsheet"></i> Unduh CSV
            </a>
        </div>
    </div>
</x-admin::card>

<!-- Metric Statistics Cards (CI4 Parity) -->
<div class="mb-4 grid grid-cols-12 gap-4">
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="h-full text-center" padding="p-0">
            <div class="px-4 py-3">
                <div class="text-[2rem] font-bold text-primary-600">{{ $totalPeserta }}</div>
                <div class="text-xs text-slate-500">Total Peserta</div>
            </div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="h-full text-center" padding="p-0">
            <div class="px-4 py-3">
                <div class="text-[2rem] font-bold text-sky-600">{{ $sudahKumpul }}</div>
                <div class="text-xs text-slate-500">Sudah Mengumpulkan</div>
            </div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="h-full text-center" padding="p-0">
            <div class="px-4 py-3">
                <div class="text-[2rem] font-bold text-emerald-600">{{ $sudahNilai }}</div>
                <div class="text-xs text-slate-500">Sudah Dinilai</div>
            </div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="h-full text-center" padding="p-0">
            <div class="px-4 py-3">
                <div class="text-[2rem] font-bold text-amber-600">{{ $avgNilai }}</div>
                <div class="text-xs text-slate-500">Rata-rata Nilai</div>
            </div>
        </x-admin::card>
    </div>
</div>

<!-- Tabel Hasil Siswa -->
<x-admin::card padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
        <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800">
            <i class="bi bi-people text-primary-600"></i>
            <span>Daftar Pengumpulan &amp; Penilaian Siswa</span>
        </h6>
        <span class="{{ $badgeNeutral }}">{{ $hasils->count() }} Ditampilkan</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="w-[50px] px-3 py-2.5 text-center font-bold">No.</th>
                    <th class="w-[140px] px-3 py-2.5 text-left font-bold">NIS</th>
                    <th class="px-3 py-2.5 text-left font-bold">Nama Siswa</th>
                    <th class="w-[140px] px-3 py-2.5 text-center font-bold">Status Kerja</th>
                    <th class="w-[110px] px-3 py-2.5 text-center font-bold">Nilai Akhir</th>
                    <th class="w-[140px] px-3 py-2.5 text-center font-bold">Status Nilai</th>
                    <th class="w-[150px] px-3 py-2.5 text-center font-bold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($hasils as $index => $h)
                <tr class="align-middle transition hover:bg-slate-50/70">
                    <td class="px-3 py-2.5 text-center font-bold text-slate-500">{{ $hasils->firstItem() + $index }}</td>
                    <td class="px-3 py-2.5 font-mono text-slate-600">{{ $h->siswa->nis ?? '-' }}</td>
                    <td class="px-3 py-2.5 font-semibold text-slate-800">{{ $h->siswa->name ?? '-' }}</td>
                    <td class="px-3 py-2.5 text-center">
                        @if(($h->status_pengerjaan ?? '') === \App\Models\PraktikHasil::STATUS_SELESAI)
                            <span class="{{ $badgeOk }}">Selesai</span>
                        @elseif(in_array($h->status_pengerjaan ?? '', [
                            \App\Models\PraktikHasil::STATUS_SEDANG_MENGERJAKAN,
                            \App\Models\PraktikHasil::STATUS_TERLAMBAT,
                        ], true))
                            <span class="{{ $badgeWarn }}">{{ ucwords(str_replace('_', ' ', (string) $h->status_pengerjaan)) }}</span>
                        @else
                            <span class="{{ $badgeNeutral }}">Belum</span>
                        @endif
                    </td>
                    <td class="px-3 py-2.5 text-center text-base font-bold text-primary-700">
                        {{ $h->nilai_akhir !== null ? number_format($h->nilai_akhir, 1) : '—' }}
                    </td>
                    <td class="px-3 py-2.5 text-center">
                        @if(($h->status_penilaian ?? '') === \App\Models\PraktikHasil::PENILAIAN_SUDAH)
                            <span class="{{ $badgeOk }}">Sudah Dinilai</span>
                        @else
                            <span class="{{ $badgeWarn }}">Menunggu Nilai</span>
                        @endif
                    </td>
                    <td class="px-3 py-2.5">
                        <div class="inline-flex items-center gap-1">
                            <a href="{{ route('cbt.praktik.hasil.show', ['hasilId' => $h->id, 'view' => 'html']) }}" class="{{ $iconBtn }} border-sky-300 text-sky-600 hover:bg-sky-50 focus-visible:ring-sky-400" title="Lihat Hasil Lengkap">
                                <i class="bi bi-eye"></i>
                            </a>
                            <button type="button" class="{{ $iconBtn }} border-slate-300 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400 btn-riwayat-nilai"
                                data-hasil-id="{{ $h->id }}"
                                data-siswa="{{ $h->siswa->name ?? 'Siswa' }}"
                                title="Riwayat perubahan nilai">
                                <i class="bi bi-clock-history"></i>
                            </button>
                            <button type="button" class="{{ $btnPrimary }}"
                                onclick="bukaModalNilai({{ $h->id }}, '{{ addslashes($h->siswa->name ?? 'Siswa') }}', '{{ $h->nilai_akhir ?? 85 }}')"
                                title="Input Nilai">
                                <i class="bi bi-pencil-square"></i> Nilai
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-3 py-5 text-center text-slate-500">
                        <i class="bi bi-inbox mb-2 block text-[2.5rem] text-slate-300"></i>
                        Belum ada hasil pengerjaan siswa untuk ujian praktik ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($hasils->hasPages())
    <div class="flex justify-end border-t border-slate-200 px-4 py-2">
        {{ $hasils->links() }}
    </div>
    @endif
</x-admin::card>

<!-- Modal Input Nilai Siswa -->
<div class="{{ $modalOverlay }}" id="modalInputNilai" role="dialog" aria-modal="true" aria-labelledby="modalInputNilaiTitle" x-show="$store.modals.open === '#modalInputNilai'" x-cloak x-transition.opacity @click.self="$store.modals.hide()" tabindex="-1">
    <div class="{{ $modalPanel }} my-8 max-w-[520px]">
        <div class="flex items-center justify-between gap-2 bg-primary-600 px-5 py-3 text-white">
            <h5 class="flex items-center gap-1 text-base font-bold" id="modalInputNilaiTitle">
                <i class="bi bi-award" aria-hidden="true"></i> Input Nilai Praktik Siswa
            </h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="formInputNilai">
            @csrf
            <input type="hidden" id="modal_hasil_id" value="">
            <div class="space-y-4 p-4">
                <div>
                    <label class="{{ $lbl }}">Nama Siswa</label>
                    <div class="text-base font-bold text-slate-800" id="modal_siswa_name">—</div>
                </div>

                <div>
                    <label class="{{ $lbl }}">Nilai Akhir (0 - 100) <span class="text-red-600">*</span></label>
                    <input type="number" step="0.1" min="0" max="100" id="modal_nilai_input" name="nilai_manual" class="{{ $inp }}" required>
                </div>

                <div>
                    <label class="{{ $lbl }}">Catatan Evaluasi / Umpan Balik</label>
                    <textarea name="feedback_guru" id="modal_catatan" rows="3" class="{{ $inp }}" placeholder="Catatan untuk siswa terkait pelaksanaan praktik..."></textarea>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" id="btnSubmitNilai" class="{{ $btnPrimary }}">
                    <i class="bi bi-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Riwayat Perubahan Nilai -->
<div class="{{ $modalOverlay }}" id="modalRiwayatNilai" role="dialog" aria-modal="true" aria-labelledby="modalRiwayatNilaiTitle" x-show="$store.modals.open === '#modalRiwayatNilai'" x-cloak x-transition.opacity @click.self="$store.modals.hide()" tabindex="-1">
    <div class="{{ $modalPanel }} my-8 max-w-[960px]">
        <div class="flex items-center justify-between gap-2 bg-amber-400 px-5 py-3 text-slate-900">
            <h5 class="flex items-center gap-1 text-base font-bold" id="modalRiwayatNilaiTitle">
                <i class="bi bi-clock-history" aria-hidden="true"></i> Riwayat Perubahan Nilai
            </h5>
            <button type="button" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-900/70 transition hover:bg-slate-900/10 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-900/40" @click="$store.modals.hide()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="p-4">
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <div>
                    <label class="{{ $lbl }}">Siswa</label>
                    <div class="text-base font-bold text-slate-800" id="riwayat_siswa">—</div>
                </div>
                <div>
                    <label class="{{ $lbl }}">Nilai sekarang</label>
                    <div class="text-base font-bold text-primary-700" id="riwayat_nilai_akhir">—</div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse border border-slate-200 text-sm" id="tabelRiwayatNilai">
                    <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="border-b border-slate-200 px-3 py-2 text-left font-bold">Waktu</th>
                            <th class="border-b border-slate-200 px-3 py-2 text-left font-bold">Penilai</th>
                            <th class="border-b border-slate-200 px-3 py-2 text-left font-bold">Aksi</th>
                            <th class="border-b border-slate-200 px-3 py-2 text-center font-bold">Lama</th>
                            <th class="border-b border-slate-200 px-3 py-2 text-center font-bold">Baru</th>
                            <th class="border-b border-slate-200 px-3 py-2 text-center font-bold">Selisih</th>
                            <th class="border-b border-slate-200 px-3 py-2 text-left font-bold">Alasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr><td colspan="7" class="px-3 py-4 text-center text-slate-500">Memuat riwayat...</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="mb-0 mt-3 text-xs text-slate-500">
                Hanya selisih di atas {{ \App\Services\PraktikAuditService::AMBANG_ANOMALI }} poin yang ditandai; ambang ini sama dengan yang dipakai halaman Audit Nilai.
            </p>
        </div>
        <div class="{{ $modalFoot }}">
            <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Tutup</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const byId = function (id) { return document.getElementById(id); };

    byId('formInputNilai').addEventListener('submit', function (e) {
        e.preventDefault();
        const hasilId = byId('modal_hasil_id').value;
        const btn = byId('btnSubmitNilai');
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Menyimpan...';

        fetch('{{ url('cbt/praktik/hasil') }}/' + encodeURIComponent(hasilId) + '/nilai', {
            method: 'POST',
            body: new FormData(this),
            headers: {
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    return { ok: res.ok, json: json };
                });
            })
            .then(function (res) {
                Alpine.store('modals').hide();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.json.message || 'Nilai siswa berhasil disimpan.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(function () {
                    location.reload();
                });
            })
            .catch(function () {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-save mr-1"></i> Simpan';
                Swal.fire('Gagal', 'Gagal menyimpan nilai.', 'error');
            });
    });

    // Riwayat perubahan nilai per siswa. Isi sel ditulis lewat textContent, bukan
    // rangkaian HTML, supaya nilai/alasan yang tersimpan di tabel audit tidak pernah jadi markup.
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-riwayat-nilai');
        if (!btn) return;
        const hasilId = btn.dataset.hasilId;
        const tbody = document.querySelector('#tabelRiwayatNilai tbody');

        byId('riwayat_siswa').textContent = btn.dataset.siswa || '—';
        byId('riwayat_nilai_akhir').textContent = '—';
        const loadingRow = document.createElement('tr');
        const loadingTd = document.createElement('td');
        loadingTd.colSpan = 7;
        loadingTd.className = 'text-center text-slate-500 py-4';
        loadingTd.textContent = 'Memuat riwayat...';
        loadingRow.appendChild(loadingTd);
        tbody.replaceChildren(loadingRow);
        Alpine.store('modals').open = '#modalRiwayatNilai';

        fetch('{{ url('cbt/praktik/hasil') }}/' + encodeURIComponent(hasilId) + '/audit', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    return { ok: res.ok, json: json };
                });
            })
            .then(function (res) {
                const data = res.json.data || {};
                const riwayat = data.riwayat || [];

                byId('riwayat_nilai_akhir').textContent = data.nilai_akhir === null || data.nilai_akhir === undefined
                    ? 'belum dinilai'
                    : Number(data.nilai_akhir).toFixed(1);

                tbody.replaceChildren();

                if (riwayat.length === 0) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = 7;
                    td.className = 'text-center text-slate-500 py-4';
                    td.textContent = 'Belum ada perubahan nilai yang tercatat untuk siswa ini.';
                    tr.appendChild(td);
                    tbody.appendChild(tr);
                    return;
                }

                riwayat.forEach(function (r) {
                    const tr = document.createElement('tr');
                    const sel = function (teks, cls) {
                        const td = document.createElement('td');
                        td.className = cls || 'px-3 py-2';
                        td.textContent = teks;
                        return td;
                    };

                    const angka = Number(r.selisih || 0);
                    const selisih = (r.selisih === null || r.selisih === undefined)
                        ? ''
                        : (angka > 0 ? '+' : '') + angka.toFixed(1);

                    const tdSelisih = document.createElement('td');
                    tdSelisih.className = 'px-3 py-2 text-center';
                    tdSelisih.textContent = selisih;
                    if (selisih !== '') {
                        tdSelisih.classList.add(Math.abs(angka) > {{ \App\Services\PraktikAuditService::AMBANG_ANOMALI }}
                            ? 'font-bold text-red-600'
                            : (angka >= 0 ? 'text-emerald-600' : 'text-red-600'));
                    }

                    tr.appendChild(sel(r.waktu || '-'));
                    tr.appendChild(sel(r.penilai || 'Sistem'));
                    tr.appendChild(sel(r.aksi || '-'));
                    tr.appendChild(sel(r.nilai_lama === null ? '—' : Number(r.nilai_lama).toFixed(1), 'px-3 py-2 text-center'));
                    tr.appendChild(sel(r.nilai_baru === null ? '—' : Number(r.nilai_baru).toFixed(1), 'px-3 py-2 text-center'));
                    tr.appendChild(tdSelisih);
                    tr.appendChild(sel(r.alasan || '-'));
                    tbody.appendChild(tr);
                });
            })
            .catch(function () {
                const msg = 'Gagal memuat riwayat perubahan nilai.';
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 7;
                td.className = 'text-center text-red-600 py-4';
                td.textContent = msg;
                tr.appendChild(td);
                tbody.replaceChildren(tr);
            });
    });
});

function bukaModalNilai(hasilId, siswaName, currentVal) {
    document.getElementById('modal_hasil_id').value = hasilId;
    document.getElementById('modal_siswa_name').textContent = siswaName;
    document.getElementById('modal_nilai_input').value = currentVal;
    Alpine.store('modals').open = '#modalInputNilai';
}
</script>
@endpush
