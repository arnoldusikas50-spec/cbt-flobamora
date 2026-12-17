@extends('layouts.cbt_admin')

@section('title', 'Capaian Pembelajaran (Master CP)')
@section('page-title', 'Capaian Pembelajaran')
@section('page-icon', 'ri-book-open-line')
@section('page-subtitle', 'Master CP Kurikulum Merdeka & Standar Capaian')

@section('content')
@php
    $pill = 'inline-flex items-center rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $pillNeutral = $pill.' border-slate-200 bg-slate-100 text-slate-600';
    $pillSky = $pill.' border-sky-300 bg-sky-50 text-sky-700';
    $pillPrimary = $pill.' border-primary-300 bg-primary-50 text-primary-700';
    $pillOk = $pill.' border-emerald-300 bg-emerald-50 text-emerald-700';

    $statCard = 'h-full text-center';
    $statNum = 'text-[2rem] font-bold leading-none';
    $cardHead = 'flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3';

    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnWarn = $btnBase.' border border-amber-300 bg-amber-50 px-2.5 py-1 text-amber-700 hover:bg-amber-100 focus-visible:ring-amber-400';
    $btnPrimary = $btnBase.' bg-primary-600 px-2.5 py-1 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnPrimaryLg = $btnBase.' bg-primary-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnIcon = $btnBase.' h-[34px] w-[34px] bg-primary-600 p-0 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnGhost = $btnBase.' h-[34px] border border-slate-300 bg-white px-3 py-1.5 text-slate-600 shadow-sm hover:bg-slate-50 focus-visible:ring-slate-400';
    $iconBtn = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border text-xs transition focus:outline-none focus-visible:ring-2';
    $iconEdit = $iconBtn.' border-primary-300 bg-primary-50 text-primary-700 hover:bg-primary-100 focus-visible:ring-primary-500';
    $iconDelete = $iconBtn.' border-red-300 bg-red-50 text-red-700 hover:bg-red-100 focus-visible:ring-red-400';

    $lbl = 'mb-1 block text-xs font-semibold text-slate-600';
    $inp = 'rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';

    $modalOverlay = 'fixed inset-0 z-[1055] flex items-start justify-center overflow-y-auto bg-slate-900/55 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl';
    $modalHead = 'flex items-start justify-between gap-3 border-b border-slate-200 bg-slate-50/90 px-5 py-3';
    $modalBody = 'p-5';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-3';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-200/70 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';
    $spinner = 'mr-1 hidden inline-block h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent align-[-2px]';
@endphp

<div class="mb-4 grid grid-cols-12 gap-4">
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="{{ $statCard }}" padding="p-4">
            <div class="{{ $statNum }} text-primary-600">{{ $stats['fase_d'] ?? 0 }}</div>
            <div class="mt-1 text-[0.875em] text-slate-500">Fase D (SMP)</div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="{{ $statCard }}" padding="p-4">
            <div class="{{ $statNum }} text-emerald-600">{{ $stats['fase_e'] ?? 0 }}</div>
            <div class="mt-1 text-[0.875em] text-slate-500">Fase E (SMA X)</div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="{{ $statCard }}" padding="p-4">
            <div class="{{ $statNum }} text-sky-600">{{ $stats['fase_f'] ?? 0 }}</div>
            <div class="mt-1 text-[0.875em] text-slate-500">Fase F (SMA XI-XII)</div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="{{ $statCard }}" padding="p-4">
            <div class="{{ $statNum }} text-slate-600">{{ $stats['total'] ?? $capaians->total() }}</div>
            <div class="mt-1 text-[0.875em] text-slate-500">Total CP</div>
            <div class="mt-2 flex justify-center gap-1">
                <button type="button" class="{{ $btnWarn }}" id="btn-seed" title="Isi data sampel CP">
                    <i class="ri ri-database-2-line"></i>Seed
                </button>
                <button type="button" class="{{ $btnPrimary }}" id="btn-tambah-cp">
                    <i class="ri ri-add-line"></i>Tambah
                </button>
            </div>
        </x-admin::card>
    </div>
</div>

<x-admin::card padding="p-0">
    <div class="{{ $cardHead }}">
        <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800">
            <i class="ri ri-book-open-line text-primary-600"></i>Daftar Capaian Pembelajaran
        </h6>
        <form method="GET" action="{{ route('cbt.quality.capaian.index') }}" class="flex flex-wrap items-center gap-2" id="filter-form">
            <input type="hidden" name="view" value="html">
            <input type="text" name="q" value="{{ request('q', request('search')) }}" placeholder="Cari kode/deskripsi…"
                   class="{{ $inp }} w-[200px]">
            <select name="fase" class="{{ $inp }} w-[160px]">
                <option value="">Semua Fase</option>
                <option value="D" {{ in_array(request('fase', request('tingkat')), ['D']) ? 'selected' : '' }}>Fase D (SMP)</option>
                <option value="10" {{ in_array(request('fase', request('tingkat')), ['10', 'E']) ? 'selected' : '' }}>Fase E (SMA X)</option>
                <option value="11" {{ request('fase', request('tingkat')) == '11' ? 'selected' : '' }}>Fase F (Kelas 11)</option>
                <option value="12" {{ request('fase', request('tingkat')) == '12' ? 'selected' : '' }}>Fase F (Kelas 12)</option>
            </select>
            <button type="submit" class="{{ $btnIcon }}" title="Cari"><i class="ri ri-search-line"></i></button>
            <a href="{{ route('cbt.quality.capaian.index', ['view' => 'html']) }}" class="{{ $btnGhost }}">Reset</a>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="w-[130px] px-4 py-2.5 text-left font-bold">Kode CP</th>
                    <th class="px-4 py-2.5 text-left font-bold">Mata Pelajaran</th>
                    <th class="w-[100px] px-4 py-2.5 text-center font-bold">Fase / Tingkat</th>
                    <th class="px-4 py-2.5 text-left font-bold">Deskripsi</th>
                    <th class="w-[100px] px-4 py-2.5 text-center font-bold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($capaians as $cp)
                @php
                    $faseNilai = strtoupper((string) ($cp->fase ?: ''));
                    $tingkatNilai = strtoupper((string) ($cp->tingkat ?: ''));
                    $faseLabel = $faseNilai !== '' ? $faseNilai
                        : (in_array($tingkatNilai, ['D', '7', '8', '9'], true) ? 'D'
                        : (in_array($tingkatNilai, ['E', '10'], true) ? 'E'
                        : (in_array($tingkatNilai, ['F', '11', '12', '13'], true) ? 'F'
                        : (in_array($tingkatNilai, ['A', '1', '2'], true) ? 'A'
                        : (in_array($tingkatNilai, ['B', '3', '4'], true) ? 'B'
                        : (in_array($tingkatNilai, ['C', '5', '6'], true) ? 'C' : ''))))));
                    $faseText = $faseLabel !== '' ? 'Fase '.$faseLabel : ($cp->tingkat ? 'Kls '.$cp->tingkat : '-');
                    $faseBadge = match ($faseLabel) {
                        'D' => $pillSky,
                        'E' => $pillPrimary,
                        'F' => $pillOk,
                        default => $pillNeutral,
                    };
                @endphp
                <tr class="transition hover:bg-slate-50/70">
                    <td class="px-4 py-2.5"><code class="font-mono text-[0.85rem] font-bold text-primary-600">{{ $cp->kode }}</code></td>
                    <td class="px-4 py-2.5 font-semibold text-slate-800">{{ $cp->subject->name ?? 'Semua / Umum' }}</td>
                    <td class="px-4 py-2.5 text-center">
                        <span class="{{ $faseBadge }}">{{ $faseText }}</span>
                    </td>
                    <td class="max-w-[320px] whitespace-normal px-4 py-2.5 text-[0.875em] text-slate-500">
                        {{ Str::limit($cp->deskripsi, 140) }}
                    </td>
                    <td class="px-4 py-2.5 text-center">
                        <button type="button" class="{{ $iconEdit }} btn-edit-cp"
                            data-id="{{ $cp->id }}"
                            data-kode="{{ $cp->kode }}"
                            data-mapel="{{ $cp->mapel_id }}"
                            data-tingkat="{{ $cp->tingkat }}"
                            data-fase="{{ $cp->fase }}"
                            data-elemen="{{ $cp->elemen_cp }}"
                            data-sumber="{{ $cp->sumber_regulasi }}"
                            data-deskripsi="{{ $cp->deskripsi }}"
                            title="Edit">
                            <i class="ri ri-edit-fill"></i>
                        </button>
                        <button type="button" class="{{ $iconDelete }} btn-delete-cp"
                            data-id="{{ $cp->id }}"
                            data-kode="{{ $cp->kode }}"
                            title="Hapus">
                            <i class="ri ri-delete-bin-line"></i>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                        <i class="ri ri-file-close-line mb-2 block text-[2rem] text-slate-300"></i>
                        Belum ada data Capaian Pembelajaran. Klik <strong>Tambah</strong> atau <strong>Seed Sampel</strong>.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($capaians->hasPages())
    <div class="flex justify-end border-t border-slate-200 px-4 py-2">
        {{ $capaians->links() }}
    </div>
    @endif
</x-admin::card>

<!-- Modal Tambah/Edit CP -->
<div id="modalCp" role="dialog" aria-modal="true" aria-labelledby="modal-cp-title" tabindex="-1"
     x-show="$store.modals.open === '#modalCp'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-3xl">
        <form id="form-cp">
            @csrf
            <div class="{{ $modalHead }}">
                <h5 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                    <i class="ri ri-book-open-line text-primary-600"></i>
                    <span id="modal-cp-title">Tambah Capaian Pembelajaran</span>
                </h5>
                <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line"></i></button>
            </div>
            <div class="max-h-[75vh] overflow-y-auto {{ $modalBody }}">
                <input type="hidden" id="cp_id" name="id" value="0">
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}" for="cp_kode">Kode CP <span class="text-red-600">*</span></label>
                        <input type="text" class="{{ $inp }} w-full font-mono uppercase" id="cp_kode" name="kode"
                               placeholder="Contoh: MAT.D.1 / CP-001" maxlength="30" required>
                        <p class="mt-1 text-[0.7rem] text-slate-500">Unik per mata pelajaran &amp; fase.</p>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}" for="cp_mapel_id">Mata Pelajaran</label>
                        <select class="{{ $inp }} w-full" id="cp_mapel_id" name="mapel_id">
                            <option value="">-- Semua / Umum (Lintas Mapel) --</option>
                            @foreach($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}" for="cp_fase">Fase CP 046</label>
                        <select class="{{ $inp }} w-full" id="cp_fase" name="fase">
                            <option value="">-- Pilih Fase --</option>
                            <option value="A">A (Kelas 1-2 SD)</option>
                            <option value="B">B (Kelas 3-4 SD)</option>
                            <option value="C">C (Kelas 5-6 SD)</option>
                            <option value="D">D (Kelas 7-9 SMP)</option>
                            <option value="E">E (Kelas 10 SMA/SMK)</option>
                            <option value="F">F (Kelas 11-12 SMA/SMK)</option>
                        </select>
                    </div>
                    <div class="col-span-12">
                        <label class="{{ $lbl }}" for="cp_elemen_cp">Elemen CP</label>
                        <input type="text" class="{{ $inp }} w-full" id="cp_elemen_cp" name="elemen_cp"
                               placeholder="Contoh: Bilangan dan Operasi / Menyimak dan Berbicara" maxlength="100">
                    </div>
                    <div class="col-span-12">
                        <label class="{{ $lbl }}" for="cp_sumber_regulasi">Sumber Regulasi</label>
                        <input type="text" class="{{ $inp }} w-full" id="cp_sumber_regulasi" name="sumber_regulasi"
                               placeholder="Contoh: Permendikbudristek No. 56 Tahun 2022 (Capaian Pembelajaran Fase F)" maxlength="500">
                        <p class="mt-1 text-[0.7rem] text-slate-500">Ditampilkan sebagai “(Mengacu pada …)” di dokumen modul ajar.</p>
                    </div>
                    <div class="col-span-12">
                        <label class="{{ $lbl }}" for="cp_deskripsi">Deskripsi CP <span class="text-red-600">*</span></label>
                        <textarea class="{{ $inp }} w-full" id="cp_deskripsi" name="deskripsi" rows="4"
                                  placeholder="Deskripsi lengkap Capaian Pembelajaran sesuai kurikulum..." required></textarea>
                    </div>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnPrimaryLg }}" id="btn-simpan-cp">
                    <span class="{{ $spinner }}" id="spinner-cp"></span>
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const byId = function (id) { return document.getElementById(id); };

    function apiSend(url, method, data) {
        let body;
        if (data instanceof FormData) {
            body = data;
            if (!body.has('_token')) body.append('_token', CSRF);
        } else {
            body = new URLSearchParams(data || {});
            body.set('_token', CSRF);
        }
        return fetch(url, {
            method: method,
            body: body,
            headers: {
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                return { ok: res.ok, status: res.status, json: json };
            });
        });
    }

    // --- Buka modal tambah ---
    byId('btn-tambah-cp').addEventListener('click', function () {
        byId('modal-cp-title').textContent = 'Tambah Capaian Pembelajaran';
        byId('form-cp').reset();
        byId('cp_id').value = 0;
        Alpine.store('modals').open = '#modalCp';
    });

    // --- Buka modal edit ---
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-edit-cp');
        if (!btn) return;
        const b = btn.dataset;
        byId('modal-cp-title').textContent = 'Edit CP: ' + b.kode;
        byId('cp_id').value = b.id;
        byId('cp_kode').value = b.kode;
        byId('cp_mapel_id').value = b.mapel || '';
        const faseDariTingkat = { 'D': 'D', '7': 'D', '8': 'D', '9': 'D', '10': 'E', 'E': 'E', '11': 'F', '12': 'F', '13': 'F', 'F': 'F', 'A': 'A', 'B': 'B', 'C': 'C' };
        byId('cp_fase').value = b.fase || faseDariTingkat[b.tingkat] || '';
        byId('cp_elemen_cp').value = b.elemen || '';
        byId('cp_sumber_regulasi').value = b.sumber || '';
        byId('cp_deskripsi').value = b.deskripsi;
        Alpine.store('modals').open = '#modalCp';
    });

    // --- Simpan CP (Insert / Update) ---
    byId('form-cp').addEventListener('submit', function (e) {
        e.preventDefault();
        byId('spinner-cp').classList.remove('hidden');
        byId('btn-simpan-cp').disabled = true;

        apiSend('{{ route('cbt.quality.capaian.store') }}', 'POST', new FormData(this)).then(function (res) {
            const body = res.json;
            if (res.ok && body.success) {
                Alpine.store('modals').hide();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: body.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(function () {
                    location.reload();
                });
            } else {
                var errHtml = '';
                if (body && body.errors) {
                    Object.values(body.errors).forEach(function (v) { v.forEach(function (m) { errHtml += '<li>' + m + '</li>'; }); });
                } else {
                    errHtml = (body && body.message) || 'Terjadi kesalahan sistem.';
                }
                Swal.fire({ icon: 'error', title: 'Validasi Gagal', html: '<ul>' + errHtml + '</ul>' });
            }
        }).catch(function () {
            Swal.fire({ icon: 'error', title: 'Validasi Gagal', html: '<ul><li>Terjadi kesalahan sistem.</li></ul>' });
        }).finally(function () {
            byId('spinner-cp').classList.add('hidden');
            byId('btn-simpan-cp').disabled = false;
        });
    });

    // --- Hapus CP ---
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-delete-cp');
        if (!btn) return;
        var id = btn.dataset.id, kode = btn.dataset.kode;
        Swal.fire({
            icon: 'warning',
            title: 'Hapus CP?',
            text: 'Kode "' + kode + '" akan dihapus permanen.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            confirmButtonColor: '#d33',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            apiSend('{{ url('cbt/quality/capaian-pembelajaran') }}/' + encodeURIComponent(id), 'DELETE').then(function (res) {
                const body = res.json;
                if (res.ok && body.success) {
                    Swal.fire({ icon: 'success', text: body.message, timer: 1500, showConfirmButton: false })
                        .then(function () { location.reload(); });
                } else {
                    Swal.fire({ icon: 'error', title: 'Tidak dapat dihapus', text: body.message });
                }
            }).catch(function () {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan jaringan.' });
            });
        });
    });

    // --- Seed data sampel ---
    byId('btn-seed').addEventListener('click', function () {
        Swal.fire({
            icon: 'question',
            title: 'Seed Data Sampel CP?',
            text: 'Menambahkan 10 template sampel Capaian Pembelajaran standar.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Seed',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            apiSend('{{ route('cbt.quality.capaian.seed') }}', 'POST', { jumlah: 10 }).then(function (res) {
                const body = res.json;
                Swal.fire({ icon: body.success ? 'success' : 'info', text: body.message })
                    .then(function () { if (body.success) location.reload(); });
            }).catch(function () {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal melakukan seed.' });
            });
        });
    });
});
</script>
@endpush
