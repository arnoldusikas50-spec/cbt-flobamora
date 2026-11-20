@extends('layouts.cbt_admin')
@section('title', 'Sesi Ujian')
@section('page-title', 'Manajemen Sesi Ujian')
@section('page-icon', 'bi-clock')
@section('page-subtitle', 'Atur shift pelaksanaan ujian harian beserta jam mulai dan selesai')

@section('content')
@php
    // ── Kosakata tombol & kendali — utility Tailwind apa adanya ─────────────
    // Bukan .btn/.form-control milik backend.css, supaya warna & bentuk tidak
    // bergantung pada stylesheet kompatibilitas Bootstrap.
    $btnDasar  = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-sm transition no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $btnNetral = $btnDasar.' border border-slate-300 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-slate-400';
    $btnUtama  = $btnDasar.' bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500';

    $ikonDasar = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border text-[0.72rem] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $ikonBiru  = $ikonDasar.' border-sky-200 bg-sky-50 text-sky-600 hover:bg-sky-600 hover:text-white focus-visible:ring-sky-400';
    $ikonMerah = $ikonDasar.' border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white focus-visible:ring-red-400';

    $kendali   = 'w-full rounded-lg border border-slate-300 bg-white py-1.5 px-2.5 text-xs font-medium text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $labelForm = 'mb-1 block text-[0.7rem] font-bold text-slate-700';
@endphp

<div x-data="{ modalOpen:false, editMode:false, currentId:null, form:{code:'',name:'',start_time:'07:30',end_time:'09:30'} }">

<div class="mb-3 flex justify-end">
    <button type="button" @click="editMode=false; currentId=null; form={code:'',name:'',start_time:'07:30',end_time:'09:30'}; modalOpen=true"
            class="{{ $btnUtama }}">
        <i class="bi bi-clock-fill" aria-hidden="true"></i> Tambah Sesi
    </button>
</div>

<x-admin::card class="mb-4 border-primary" padding="p-0">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="card-title"><i class="bi bi-clock"></i> Daftar Sesi Ujian</h4>
    </div>
    <div class="p-0">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="bg-slate-100 text-slate-700">
                    <tr class="border-b border-slate-200">
                        <th class="w-[16%] px-4 py-2 text-left font-bold">Kode Sesi</th>
                        <th class="px-3 py-2 text-left font-bold">Nama Sesi</th>
                        <th class="w-[22%] px-3 py-2 text-center font-bold">Waktu Pelaksanaan</th>
                        <th class="w-[18%] px-3 py-2 text-center font-bold">Siswa Dialokasikan</th>
                        <th class="w-[14%] px-4 py-2 text-center font-bold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sessions as $s)
                        <tr class="border-b border-slate-100 transition hover:bg-slate-50">
                            <td class="px-4 py-2 font-mono font-bold text-primary-600">{{ $s->code }}</td>
                            <td class="px-3 py-2 font-bold text-slate-800">{{ $s->name }}</td>
                            <td class="px-3 py-2 text-center">
                                <x-admin::badge variant="warning" class="font-mono">
                                    {{ substr($s->start_time,0,5) }} – {{ substr($s->end_time,0,5) }} WIB
                                </x-admin::badge>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <x-admin::badge variant="secondary">{{ $s->student_allocations_count }} siswa</x-admin::badge>
                            </td>
                            <td class="px-4 py-2 text-center">
                                <div class="btn-action-group">
                                    <button type="button"
                                            @click="editMode=true; currentId={{ $s->id }}; form={code:'{{ $s->code }}',name:'{{ addslashes($s->name) }}',start_time:'{{ substr($s->start_time,0,5) }}',end_time:'{{ substr($s->end_time,0,5) }}'}; modalOpen=true"
                                            class="{{ $ikonBiru }}" title="Edit" aria-label="Edit sesi ujian">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.exam.sesi.destroy', $s->id) }}"
                                          class="inline" data-confirm="Hapus sesi ujian ini?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="{{ $ikonMerah }}" title="Hapus" aria-label="Hapus sesi ujian">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-0">
                            <div class="empty-state"><i class="bi bi-clock"></i><p>Belum ada sesi ujian terdaftar.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin::card>

{{-- Modal --}}
<div x-show="modalOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="judulFormSesi"
     @keydown.escape.window="modalOpen=false" @click.self="modalOpen=false">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between bg-primary-600 px-4 py-3 text-white">
            <h3 class="card-title text-white" id="judulFormSesi">
                <i class="bi bi-clock" aria-hidden="true"></i>
                <span x-text="editMode ? 'Edit Sesi Ujian' : 'Tambah Sesi Ujian'"></span>
            </h3>
            <button type="button" @click="modalOpen=false"
                    class="rounded-lg p-1 text-white/80 transition hover:bg-white/20 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    aria-label="Tutup">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form :action="editMode ? '/cbt/admin/exam/sesi/'+currentId : '{{ route('cbt.admin.exam.sesi.store') }}'" method="POST">
            @csrf
            <template x-if="editMode"><input type="hidden" name="_method" value="PUT"></template>
            <div class="grid grid-cols-12 gap-4 p-4">
                <div class="col-span-12 md:col-span-5">
                    <label for="code" class="{{ $labelForm }}">Kode Sesi <span class="text-red-600">*</span></label>
                    <input id="code" type="text" name="code" x-model="form.code" required class="{{ $kendali }} font-mono" placeholder="SESI-1">
                </div>
                <div class="col-span-12">
                    <label for="name" class="{{ $labelForm }}">Nama Sesi <span class="text-red-600">*</span></label>
                    <input id="name" type="text" name="name" x-model="form.name" required class="{{ $kendali }}" placeholder="Sesi 1 (Pagi)">
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="start_time" class="{{ $labelForm }}">Jam Mulai <span class="text-red-600">*</span></label>
                    <input id="start_time" type="time" name="start_time" x-model="form.start_time" required class="{{ $kendali }}">
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="end_time" class="{{ $labelForm }}">Jam Selesai <span class="text-red-600">*</span></label>
                    <input id="end_time" type="time" name="end_time" x-model="form.end_time" required class="{{ $kendali }}">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-4 py-2.5">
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
