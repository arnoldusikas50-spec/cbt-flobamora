@extends('layouts.cbt_admin')
@section('title', 'Tahun Pelajaran & Semester')
@section('page-title', 'Tahun Pelajaran & Semester')
@section('page-icon', 'bi-calendar-check')
@section('page-subtitle', 'Kelola tahun ajaran aktif dan periode semester')

@section('content')
@php
    $pill = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $pillNeutral = $pill.' border-slate-200 bg-slate-100 text-slate-600';
    $pillOk = $pill.' border-emerald-300 bg-emerald-50 text-emerald-700';

    $cardHead = 'flex flex-wrap items-center justify-between gap-2 border-b border-line bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3';
    $cardHeadTitle = 'flex items-center gap-2 text-sm font-bold text-slate-800 dark:text-slate-100';

    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary px-4 py-1.5 font-bold text-white shadow-xs hover:opacity-90 focus-visible:ring-primary';
    $btnGhost = $btnBase.' border border-line bg-surface px-3 py-1.5 text-slate-600 dark:text-slate-300 shadow-xs hover:bg-slate-50 dark:hover:bg-slate-800 focus-visible:ring-slate-400';
    $iconBtn = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border text-xs transition focus:outline-none focus-visible:ring-2';
    $iconEdit = $iconBtn.' border-primary/30 bg-primary/5 text-primary hover:bg-primary/10 focus-visible:ring-primary';
    $iconDelete = $iconBtn.' border-red-200 bg-red-50 text-red-600 hover:bg-red-100 focus-visible:ring-red-400';

    $lbl = 'mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400';
    $inp = 'rounded-lg border border-line bg-surface px-2.5 py-1.5 text-sm text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';

    $modalOverlay = 'fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl';
    $modalHead = 'flex items-start justify-between gap-3 border-b border-line bg-slate-50/90 dark:bg-slate-850/90 px-5 py-3';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-line bg-slate-50/70 dark:bg-slate-850/70 px-5 py-3';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition focus:outline-none';
    $modalTitle = 'flex items-center gap-2 text-sm font-bold text-slate-800 dark:text-slate-100';
@endphp

<div class="mb-3 flex justify-end">
    <button type="button" class="{{ $btnPrimary }}" id="btnTambahTahun"
            @click="$store.modals.open = '#modalTahun'">
        <i class="bi bi-calendar-plus"></i> Tambah Tahun Pelajaran
    </button>
</div>

<x-admin::card class="mb-5" padding="p-0">
    <div class="{{ $cardHead }}">
        <h4 class="{{ $cardHeadTitle }}"><i class="bi bi-calendar-check text-primary"></i>Daftar Tahun Pelajaran</h4>
        <span class="{{ $pillNeutral }}">{{ $academicYears->count() }} tahun</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-[0.68rem] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="w-[22%] px-4 py-2.5 text-left font-semibold">Tahun Pelajaran</th>
                    <th class="w-[22%] px-4 py-2.5 text-left font-semibold">Nama</th>
                    <th class="w-[28%] px-4 py-2.5 text-left font-semibold">Semester</th>
                    <th class="w-[14%] px-4 py-2.5 text-center font-semibold">Status</th>
                    <th class="w-[14%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($academicYears as $y)
                    <tr class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                        <td class="px-4 py-2.5 font-semibold text-slate-800 dark:text-slate-100">{{ $y->year }}</td>
                        <td class="px-4 py-2.5 text-slate-600 dark:text-slate-400">{{ $y->name ?? '—' }}</td>
                        <td class="px-4 py-2.5">
                            <div class="flex flex-wrap items-center gap-1">
                                @forelse ($y->semesters as $sem)
                                    <span class="{{ $sem->is_active ? $pillOk : $pillNeutral }}">
                                        @if ($sem->is_active)<i class="bi bi-check-circle-fill"></i>@endif
                                        Sem {{ ucfirst($sem->semester) }}
                                    </span>
                                @empty
                                    <span class="text-[0.78rem] text-slate-400">Belum ada semester</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-4 py-2.5 text-center">
                            @if ($y->is_active)
                                <span class="{{ $pillOk }}"><i class="bi bi-circle-fill text-[0.45rem]"></i> Aktif</span>
                            @else
                                <span class="{{ $pillNeutral }}">Tidak Aktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-2.5 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <button type="button" class="{{ $iconEdit }} btn-edit-tahun"
                                        data-id="{{ $y->id }}"
                                        data-year="{{ $y->year }}"
                                        data-name="{{ addslashes($y->name) }}"
                                        title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('cbt.admin.master.tahun.destroy', $y->id) }}"
                                      class="inline-flex" data-confirm="Hapus tahun pelajaran ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="{{ $iconDelete }}" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-400">
                            <i class="bi bi-calendar-check mb-2 block text-3xl"></i>
                            Belum ada data tahun pelajaran.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin::card>
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                            <i class="bi bi-calendar-x mb-2 block text-[2rem] text-slate-300"></i>
                            Belum ada data tahun pelajaran.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin::card>

{{-- Modal --}}
<div id="modalTahun" role="dialog" aria-modal="true" aria-labelledby="modalTahunTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalTahun'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-2xl">
        <form id="formEditTahun" method="POST" action="{{ route('cbt.admin.master.tahun.store') }}">
            @csrf
            <input type="hidden" name="_method" id="tahun_method" value="POST">
            <input type="hidden" id="edit_tahun_id" name="id">
            <div class="{{ $modalHead }}">
                <h5 class="{{ $modalTitle }}">
                    <i class="bi bi-calendar-check text-primary-600"></i>
                    <span id="modalTahunTitle">Tambah Tahun Pelajaran</span>
                </h5>
                <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="edit_tahun_year" class="{{ $lbl }}">Tahun Pelajaran <span class="text-red-600">*</span></label>
                        <input type="text" name="year" id="edit_tahun_year" class="{{ $inp }} w-full font-mono"
                               placeholder="Contoh: 2025/2026" required>
                    </div>
                    <div>
                        <label for="edit_tahun_name" class="{{ $lbl }}">Nama <span class="text-slate-400">(opsional)</span></label>
                        <input type="text" name="name" id="edit_tahun_name" class="{{ $inp }} w-full"
                               placeholder="Contoh: Tahun Pelajaran 2025/2026">
                    </div>
                    <div class="md:col-span-2">
                        <label for="edit_tahun_is_active" class="inline-flex items-center gap-2 text-[0.82rem] text-slate-600">
                            <input class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                   type="checkbox" name="is_active" id="edit_tahun_is_active" value="1">
                            Tetapkan sebagai Tahun Pelajaran Aktif
                        </label>
                    </div>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}">
                    <i class="bi bi-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.btn-edit-tahun').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        document.getElementById('edit_tahun_id').value   = id;
        document.getElementById('edit_tahun_year').value = this.dataset.year;
        document.getElementById('edit_tahun_name').value = this.dataset.name;
        const form = document.getElementById('formEditTahun');
        form.action = "{{ route('cbt.admin.master.tahun.update', 0) }}".replace('/0', '/' + id);
        document.getElementById('tahun_method').value = 'PUT';
        document.getElementById('modalTahunTitle').textContent = 'Edit Tahun Pelajaran';
        Alpine.store('modals').open = '#modalTahun';
    });
});
document.getElementById('btnTambahTahun').addEventListener('click', function () {
    document.getElementById('formEditTahun').reset();
    document.getElementById('formEditTahun').action = "{{ route('cbt.admin.master.tahun.store') }}";
    document.getElementById('tahun_method').value = 'POST';
    document.getElementById('edit_tahun_id').value = '';
    document.getElementById('modalTahunTitle').textContent = 'Tambah Tahun Pelajaran';
});
</script>
@endpush
