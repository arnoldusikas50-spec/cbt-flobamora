@extends('layouts.cbt_admin')
@section('title', 'Data Jurusan')
@section('page-title', 'Manajemen Data Jurusan')
@section('page-icon', 'bi-diagram-3')
@section('page-subtitle', 'Kelola program keahlian / jurusan sekolah')

@section('content')
@php
    $pill = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $pillNeutral = $pill.' border-slate-200 bg-slate-100 text-slate-600';

    $cardHead = 'flex flex-wrap items-center justify-between gap-2 border-b border-line bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3';
    $cardHeadTitle = 'flex items-center gap-2 text-sm font-bold text-slate-800 dark:text-slate-100';

    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary px-4 py-1.5 font-bold text-white shadow-xs hover:opacity-90 focus-visible:ring-primary';
    $btnGhost = $btnBase.' border border-line bg-surface px-3 py-1.5 text-slate-600 dark:text-slate-300 shadow-xs hover:bg-slate-50 dark:hover:bg-slate-800 focus-visible:ring-slate-400';
    $iconBtn = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border text-xs transition focus:outline-none focus-visible:ring-2';
    $iconEdit = $iconBtn.' border-primary/30 bg-primary/5 text-primary hover:bg-primary/10 focus-visible:ring-primary';
    $iconDelete = $iconBtn.' border-red-200 bg-red-50 text-red-600 hover:bg-red-100 focus-visible:ring-red-400';

    $lbl = 'mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400';
    $inp = 'rounded-lg border border-line bg-surface px-2.5 py-1.5 text-sm text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';

    $modalOverlay = 'fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl';
    $modalHead = 'flex items-start justify-between gap-3 border-b border-line bg-slate-50/90 dark:bg-slate-850/90 px-5 py-3';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-line bg-slate-50/70 dark:bg-slate-850/70 px-5 py-3';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition focus:outline-none';
    $modalTitle = 'flex items-center gap-2 text-sm font-bold text-slate-800 dark:text-slate-100';
@endphp

<div class="mb-3 flex justify-end">
    <button type="button" class="{{ $btnPrimary }}" id="btnTambahJurusan"
            @click="$store.modals.open = '#modalJurusan'">
        <i class="bi bi-plus-circle-fill"></i> Tambah Jurusan
    </button>
</div>

<x-admin::card class="mb-5" padding="p-0">
    <div class="{{ $cardHead }}">
        <h4 class="{{ $cardHeadTitle }}"><i class="bi bi-diagram-3 text-primary"></i>Daftar Program Keahlian / Jurusan</h4>
        <span class="{{ $pillNeutral }}">{{ $majors->total() }} jurusan</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-[0.68rem] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="w-[18%] px-4 py-2.5 text-left font-semibold">Kode Jurusan</th>
                    <th class="px-4 py-2.5 text-left font-semibold">Nama Program Keahlian</th>
                    <th class="w-[15%] px-4 py-2.5 text-left font-semibold">Singkatan</th>
                    <th class="w-[14%] px-4 py-2.5 text-center font-semibold">Jumlah Rombel</th>
                    <th class="w-[16%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($majors as $m)
                    <tr class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                        <td class="px-4 py-2.5"><code class="font-mono text-[0.85rem] font-bold text-primary">{{ $m->code }}</code></td>
                        <td class="px-4 py-2.5 font-semibold text-slate-800 dark:text-slate-100">{{ $m->name }}</td>
                        <td class="px-4 py-2.5 text-slate-600 dark:text-slate-400">{{ $m->short_name ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="{{ $pillNeutral }}">{{ $m->classrooms_count ?? 0 }} rombel</span>
                        </td>
                        <td class="px-4 py-2.5 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <button type="button" class="{{ $iconEdit }} btn-edit-jurusan"
                                        data-id="{{ $m->id }}"
                                        data-code="{{ $m->code }}"
                                        data-name="{{ addslashes($m->name) }}"
                                        data-short_name="{{ $m->short_name }}"
                                        title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('cbt.admin.master.jurusan.destroy', $m->id) }}"
                                      class="inline-flex" data-confirm="Hapus jurusan ini?">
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
                            <i class="bi bi-diagram-3 mb-2 block text-3xl"></i>
                            Belum ada data jurusan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($majors->hasPages())
        <div class="flex justify-end border-t border-line px-4 py-2">{{ $majors->links() }}</div>
    @endif
</x-admin::card>

{{-- Modal --}}
<div id="modalJurusan" role="dialog" aria-modal="true" aria-labelledby="modalJurusanTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalJurusan'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-2xl">
        <form id="formEditJurusan" method="POST" action="{{ route('cbt.admin.master.jurusan.store') }}">
            @csrf
            <input type="hidden" name="_method" id="jurusan_method" value="POST">
            <input type="hidden" id="edit_jurusan_id" name="id">
            <div class="{{ $modalHead }}">
                <h5 class="{{ $modalTitle }}">
                    <i class="bi bi-diagram-3 text-primary-600"></i>
                    <span id="modalJurusanTitle">Tambah Jurusan Baru</span>
                </h5>
                <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="edit_jurusan_code" class="{{ $lbl }}">Kode Jurusan <span class="text-red-600">*</span></label>
                        <input type="text" name="code" id="edit_jurusan_code" class="{{ $inp }} w-full font-mono" required>
                    </div>
                    <div>
                        <label for="edit_jurusan_name" class="{{ $lbl }}">Nama Program Keahlian <span class="text-red-600">*</span></label>
                        <input type="text" name="name" id="edit_jurusan_name" class="{{ $inp }} w-full" required>
                    </div>
                    <div>
                        <label for="edit_jurusan_short_name" class="{{ $lbl }}">Singkatan <span class="text-slate-400">(opsional)</span></label>
                        <input type="text" name="short_name" id="edit_jurusan_short_name" class="{{ $inp }} w-full font-mono">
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
document.querySelectorAll('.btn-edit-jurusan').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        document.getElementById('edit_jurusan_id').value         = id;
        document.getElementById('edit_jurusan_code').value       = this.dataset.code;
        document.getElementById('edit_jurusan_name').value       = this.dataset.name;
        document.getElementById('edit_jurusan_short_name').value = this.dataset.short_name;
        const form = document.getElementById('formEditJurusan');
        form.action = "{{ route('cbt.admin.master.jurusan.update', 0) }}".replace('/0', '/' + id);
        document.getElementById('jurusan_method').value = 'PUT';
        document.getElementById('modalJurusanTitle').textContent = 'Edit Jurusan';
        Alpine.store('modals').open = '#modalJurusan';
    });
});
document.getElementById('btnTambahJurusan').addEventListener('click', function () {
    document.getElementById('formEditJurusan').reset();
    document.getElementById('formEditJurusan').action = "{{ route('cbt.admin.master.jurusan.store') }}";
    document.getElementById('jurusan_method').value = 'POST';
    document.getElementById('edit_jurusan_id').value = '';
    document.getElementById('modalJurusanTitle').textContent = 'Tambah Jurusan Baru';
});
</script>
@endpush
