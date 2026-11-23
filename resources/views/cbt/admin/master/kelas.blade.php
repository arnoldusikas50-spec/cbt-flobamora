@extends('layouts.cbt_admin')
@section('title', 'Kelas & Rombel')
@section('page-title', 'Manajemen Kelas & Rombel')
@section('page-icon', 'bi-building')
@section('page-subtitle', 'Kelola rombongan belajar dan tingkat kelas')

@section('content')
@php
    $pill = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $pillNeutral = $pill.' border-line bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300';
    $pillPrimary = $pill.' border-primary/30 bg-primary/10 text-primary';

    $cardHead = 'flex flex-wrap items-center justify-between gap-2 border-b border-line bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3';
    $cardHeadTitle = 'flex items-center gap-2 text-sm font-bold text-ink-strong';

    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-1 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary px-4 py-1.5 font-bold text-white shadow-xs hover:bg-primary-hover focus-visible:ring-primary';
    $btnGhost = $btnBase.' border border-line bg-surface px-3 py-1.5 text-slate-600 dark:text-slate-300 shadow-xs hover:bg-slate-50 dark:hover:bg-slate-800 focus-visible:ring-primary';
    $iconBtn = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border text-xs transition focus:outline-none focus-visible:ring-1';
    $iconEdit = $iconBtn.' border-line bg-surface text-primary hover:bg-primary/10 hover:border-primary/40 focus-visible:ring-primary';
    $iconDelete = $iconBtn.' border-line bg-surface text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 hover:border-red-300 focus-visible:ring-red-400';

    $lbl = 'mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400';
    $inp = 'rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';

    $modalOverlay = 'fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl';
    $modalHead = 'flex items-start justify-between gap-3 border-b border-line bg-slate-50/80 dark:bg-slate-850/80 px-5 py-3';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-line bg-slate-50/60 dark:bg-slate-850/60 px-5 py-3';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:text-ink-strong hover:bg-slate-100 dark:hover:bg-slate-800 transition focus:outline-none focus-visible:ring-1';
    $modalTitle = 'flex items-center gap-2 text-sm font-bold text-ink-strong';
@endphp

<div class="mb-3 flex justify-end">
    <button type="button" class="{{ $btnPrimary }}" id="btnTambahKelas"
            @click="$store.modals.open = '#modalKelas'">
        <i class="bi bi-diagram-3-fill"></i> Tambah Kelas
    </button>
</div>

<x-admin::card class="mb-5" padding="p-0">
    <div class="{{ $cardHead }}">
        <h4 class="{{ $cardHeadTitle }}"><i class="bi bi-building text-primary"></i>Daftar Kelas &amp; Rombel</h4>
        <span class="{{ $pillNeutral }}">{{ $classrooms->total() }} rombel</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                <tr>
                    <th class="w-[32%] px-4 py-2.5 text-left font-bold">Nama Kelas / Rombel</th>
                    <th class="w-[14%] px-4 py-2.5 text-center font-bold">Tingkat</th>
                    <th class="w-[22%] px-4 py-2.5 text-left font-bold">Jurusan</th>
                    <th class="w-[16%] px-4 py-2.5 text-center font-bold">Jumlah Siswa</th>
                    <th class="w-[16%] px-4 py-2.5 text-center font-bold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($classrooms as $c)
                    <tr class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                        <td class="px-4 py-2.5 font-semibold text-ink-strong">{{ $c->name }}</td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="{{ $pillPrimary }}">Kelas {{ $c->level }}</span>
                        </td>
                        <td class="px-4 py-2.5 text-slate-600 dark:text-slate-400">{{ $c->majorRelation?->name ?? $c->major ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="{{ $pillNeutral }}">{{ $c->students_count }} Siswa</span>
                        </td>
                        <td class="px-4 py-2.5 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <button type="button" class="{{ $iconEdit }} btn-edit-kelas"
                                        data-id="{{ $c->id }}"
                                        data-name="{{ addslashes($c->name) }}"
                                        data-level="{{ $c->level }}"
                                        data-major_id="{{ $c->major_id }}"
                                        title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('cbt.admin.master.kelas.destroy', $c->id) }}"
                                      class="inline-flex" data-confirm="Hapus rombel ini?">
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
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                            <i class="bi bi-building mb-2 block text-[2rem] text-slate-300 dark:text-slate-600"></i>
                            Belum ada kelas / rombel terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($classrooms->hasPages())
        <div class="flex justify-end border-t border-line px-4 py-2">{{ $classrooms->links() }}</div>
    @endif
</x-admin::card>

{{-- Modal --}}
<div id="modalKelas" role="dialog" aria-modal="true" aria-labelledby="modalKelasTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalKelas'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-2xl">
        <form id="formEditKelas" method="POST" action="{{ route('cbt.admin.master.kelas.store') }}">
            @csrf
            <input type="hidden" name="_method" id="kelas_method" value="POST">
            <input type="hidden" id="edit_kelas_id" name="id">
            <div class="{{ $modalHead }}">
                <h5 class="{{ $modalTitle }}">
                    <i class="bi bi-building text-primary"></i>
                    <span id="modalKelasTitle">Tambah Kelas Baru</span>
                </h5>
                <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="edit_kelas_level" class="{{ $lbl }}">Tingkat Kelas <span class="text-red-600">*</span></label>
                        <select name="level" id="edit_kelas_level" class="{{ $inp }} w-full" required>
                            <option value="10">Kelas 10</option>
                            <option value="11">Kelas 11</option>
                            <option value="12">Kelas 12</option>
                        </select>
                    </div>
                    <div>
                        <label for="edit_kelas_major_id" class="{{ $lbl }}">Jurusan</label>
                        <select name="major_id" id="edit_kelas_major_id" class="{{ $inp }} w-full">
                            <option value="">— Pilih Jurusan —</option>
                            @foreach ($majors as $m)
                                <option value="{{ $m->id }}">{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label for="edit_kelas_name" class="{{ $lbl }}">Nama Rombel / Kelas <span class="text-red-600">*</span></label>
                        <input type="text" name="name" id="edit_kelas_name" class="{{ $inp }} w-full"
                               placeholder="Contoh: X MIPA 1, XI RPL 2" required>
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
document.querySelectorAll('.btn-edit-kelas').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        document.getElementById('edit_kelas_id').value       = id;
        document.getElementById('edit_kelas_name').value     = this.dataset.name;
        document.getElementById('edit_kelas_level').value    = this.dataset.level;
        document.getElementById('edit_kelas_major_id').value = this.dataset.major_id || '';
        const form = document.getElementById('formEditKelas');
        form.action = "{{ route('cbt.admin.master.kelas.update', 0) }}".replace('/0', '/' + id);
        document.getElementById('kelas_method').value = 'PUT';
        document.getElementById('modalKelasTitle').textContent = 'Edit Kelas / Rombel';
        Alpine.store('modals').open = '#modalKelas';
    });
});
document.getElementById('btnTambahKelas').addEventListener('click', function () {
    document.getElementById('formEditKelas').reset();
    document.getElementById('formEditKelas').action = "{{ route('cbt.admin.master.kelas.store') }}";
    document.getElementById('kelas_method').value = 'POST';
    document.getElementById('edit_kelas_id').value = '';
    document.getElementById('modalKelasTitle').textContent = 'Tambah Kelas Baru';
});
</script>
@endpush
