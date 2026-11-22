@extends('layouts.cbt_admin')
@section('title', 'Jenis Ujian')
@section('page-title', 'Manajemen Jenis Ujian')
@section('page-icon', 'bi-diagram-2')
@section('page-subtitle', 'Kelola tipe asesmen: STS, SAS, USBK, Tryout, dll.')

@section('content')
@php
    // ── Kosakata tombol & kendali — utility Tailwind apa adanya ─────────────
    // Bukan .btn/.form-control milik backend.css, supaya warna & bentuk tidak
    // bergantung pada stylesheet kompatibilitas Bootstrap.
    $btnDasar  = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-xs transition no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $btnNetral = $btnDasar.' border border-line bg-surface text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-slate-900 focus-visible:ring-slate-400';
    $btnUtama  = $btnDasar.' bg-primary text-white hover:opacity-90 focus-visible:ring-primary';

    $ikonDasar = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border text-[0.72rem] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $ikonBiru  = $ikonDasar.' border-sky-200 bg-sky-50 text-sky-600 hover:bg-sky-600 hover:text-white focus-visible:ring-sky-400';
    $ikonMerah = $ikonDasar.' border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white focus-visible:ring-red-400';

    $kendali   = 'w-full rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $labelForm = 'mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400';
@endphp

<div x-data="{ modalOpen: false, editMode: false, currentId: null, form: { code: '', name: '', is_active: true } }">

<div class="mb-3 flex justify-end">
    <button type="button" @click="editMode=false; currentId=null; form={code:'',name:'',is_active:true}; modalOpen=true"
            class="{{ $btnUtama }}">
        <i class="bi bi-plus-circle-fill" aria-hidden="true"></i> Tambah Jenis
    </button>
</div>

<x-admin::card padding="p-0" class="mb-5">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2"><i class="bi bi-diagram-2 text-primary"></i> Daftar Jenis Ujian</h4>
    </div>
    <div class="p-0">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="w-[16%] px-4 py-2.5 text-left">Kode Jenis</th>
                        <th class="px-3 py-2.5 text-left">Nama Jenis Asesmen</th>
                        <th class="w-[14%] px-3 py-2.5 text-center">Status</th>
                        <th class="w-[16%] px-3 py-2.5 text-center">Jadwal Terkait</th>
                        <th class="w-[14%] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($types as $t)
                        <tr class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2 font-mono font-bold text-primary">{{ $t->code }}</td>
                            <td class="px-3 py-2 font-bold text-slate-800 dark:text-slate-100">{{ $t->name }}</td>
                            <td class="px-3 py-2 text-center">
                                @if ($t->is_active)
                                    <x-admin::badge variant="success"><i class="bi bi-check-circle-fill"></i> Aktif</x-admin::badge>
                                @else
                                    <x-admin::badge variant="secondary">Nonaktif</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-center">
                                <x-admin::badge variant="info">{{ $t->schedules_count }} jadwal</x-admin::badge>
                            </td>
                            <td class="px-4 py-2 text-center">
                                <div class="btn-action-group">
                                    <button type="button"
                                            @click="editMode=true; currentId={{ $t->id }}; form={code:'{{ $t->code }}',name:'{{ addslashes($t->name) }}',is_active:{{ $t->is_active ? 'true':'false' }}}; modalOpen=true"
                                            class="{{ $ikonBiru }}" title="Edit" aria-label="Edit jenis ujian">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.exam.jenis.destroy', $t->id) }}"
                                          class="inline" data-confirm="Hapus jenis ujian ini?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="{{ $ikonMerah }}" title="Hapus" aria-label="Hapus jenis ujian">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-0">
                            <div class="py-8 text-center text-slate-400"><i class="bi bi-diagram-2 text-3xl block mb-2"></i><p class="text-sm">Belum ada jenis ujian terdaftar.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin::card>

{{-- Modal --}}
<div x-show="modalOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="judulFormJenis"
     @keydown.escape.window="modalOpen=false" @click.self="modalOpen=false">
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl">
        <div class="flex items-center justify-between border-b border-line px-5 py-3 bg-slate-50/90 dark:bg-slate-850/90">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2" id="judulFormJenis">
                <i class="bi bi-diagram-2 text-primary" aria-hidden="true"></i>
                <span x-text="editMode ? 'Edit Jenis Ujian' : 'Tambah Jenis Ujian'"></span>
            </h3>
            <button type="button" @click="modalOpen=false"
                    class="rounded-lg p-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition focus:outline-none"
                    aria-label="Tutup">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form :action="editMode ? '/cbt/admin/exam/jenis/'+currentId : '{{ route('cbt.admin.exam.jenis.store') }}'" method="POST">
            @csrf
            <template x-if="editMode"><input type="hidden" name="_method" value="PUT"></template>
            <div class="grid grid-cols-12 gap-4 p-5">
                <div class="col-span-12 md:col-span-6">
                    <label for="code" class="{{ $labelForm }}">Kode Jenis <span class="text-red-600">*</span></label>
                    <input id="code" type="text" name="code" x-model="form.code" required class="{{ $kendali }} font-mono" placeholder="STS, SAS, USBK">
                </div>
                <div class="col-span-12">
                    <label for="name" class="{{ $labelForm }}">Nama Lengkap <span class="text-red-600">*</span></label>
                    <input id="name" type="text" name="name" x-model="form.name" required class="{{ $kendali }}" placeholder="Sumatif Tengah Semester">
                </div>
                <div class="col-span-12">
                    <label for="jenis_active" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-400">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" id="jenis_active"
                               class="h-4 w-4 cursor-pointer rounded border-line text-primary focus:ring-1 focus:ring-primary">
                        Aktifkan untuk penjadwalan
                    </label>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-line bg-slate-50/70 dark:bg-slate-850/70 px-5 py-3">
                <button type="button" @click="modalOpen=false" class="{{ $btnNetral }}">Batal</button>
                <button type="submit" class="{{ $btnUtama }}">
                    <i class="bi bi-save" aria-hidden="true"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection
