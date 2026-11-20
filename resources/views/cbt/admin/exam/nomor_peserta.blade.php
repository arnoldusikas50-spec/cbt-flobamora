@extends('layouts.cbt_admin')
@section('title', 'Generator Nomor Peserta')
@section('page-title', 'Generator Nomor Peserta Ujian')
@section('page-icon', 'bi-card-heading')
@section('page-subtitle', 'Penomoran peserta resmi berbasis template otomatis per rombel')

@section('content')
@php
    // ── Kosakata tombol & kendali — utility Tailwind apa adanya ─────────────
    // Bukan .btn/.form-control milik backend.css, supaya warna & bentuk tidak
    // bergantung pada stylesheet kompatibilitas Bootstrap.
    $btnDasar  = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-sm transition no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $btnNetral = $btnDasar.' border border-slate-300 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-slate-400';
    $btnUtama  = $btnDasar.' bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnBiru   = $btnDasar.' border border-primary-300 bg-white text-primary-700 hover:bg-primary-600 hover:text-white focus-visible:ring-primary-500';

    $kendali   = 'w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-xs font-medium text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $labelForm = 'mb-1 block text-[0.7rem] font-bold text-slate-700';
@endphp

<div x-data="{ generateModalOpen:false, editModalOpen:false, currentStudent:{id:null,name:'',participant_number:''} }">

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="mb-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
    {{-- Classroom selector --}}
    <form method="GET" action="{{ route('cbt.admin.exam.nomor_peserta.index') }}"
          class="flex items-center gap-2">
        <label for="classroom_id" class="mb-0 block text-[0.8rem] font-bold whitespace-nowrap text-slate-700">Pilih Kelas:</label>
        <select id="classroom_id" name="classroom_id" @change="$el.form.submit()" class="{{ $kendali }} w-[180px]">
            @foreach ($classrooms as $c)
                <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
        </select>
    </form>
    <button type="button" @click="generateModalOpen=true" class="{{ $btnUtama }} shrink-0">
        <i class="bi bi-hash" aria-hidden="true"></i> Generate Massal
    </button>
</div>

<x-admin::card class="mb-4 border-primary" padding="p-0">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="card-title"><i class="bi bi-card-heading"></i> Daftar Nomor Peserta</h4>
    </div>
    <div class="p-0">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="bg-slate-100 text-slate-700">
                    <tr class="border-b border-slate-200">
                        <th class="w-[22%] px-4 py-2 text-left font-bold">Nama Siswa</th>
                        <th class="w-[13%] px-3 py-2 text-left font-bold">NIS</th>
                        <th class="w-[13%] px-3 py-2 text-left font-bold">NISN</th>
                        <th class="w-[20%] px-3 py-2 text-left font-bold">Nomor Peserta Ujian</th>
                        <th class="w-[14%] px-3 py-2 text-center font-bold">Status</th>
                        <th class="w-[18%] px-4 py-2 text-center font-bold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $st)
                        <tr class="border-b border-slate-100 transition hover:bg-slate-50">
                            <td class="px-4 py-2 font-bold text-slate-800">{{ $st->name }}</td>
                            <td class="px-3 py-2 font-mono text-slate-600">{{ $st->nis }}</td>
                            <td class="px-3 py-2 font-mono text-slate-500">{{ $st->nisn ?? '—' }}</td>
                            <td class="px-3 py-2 font-mono text-[0.9rem] font-bold text-primary-600">
                                {{ $st->participant_number ?? '—' }}
                            </td>
                            <td class="px-3 py-2 text-center">
                                @if ($st->participant_number)
                                    <x-admin::badge variant="success"><i class="bi bi-check-circle-fill"></i> Tersedia</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger"><i class="bi bi-x-circle-fill"></i> Kosong</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-center">
                                <button type="button"
                                        @click="currentStudent={id:{{ $st->id }},name:'{{ addslashes($st->name) }}',participant_number:'{{ $st->participant_number }}'}; editModalOpen=true"
                                        class="{{ $btnBiru }}">
                                    <i class="bi bi-pencil" aria-hidden="true"></i> Edit Nomor
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-0">
                            <div class="empty-state"><i class="bi bi-people"></i><p>Tidak ada siswa di rombel ini.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if (method_exists($students, 'links') && $students->hasPages())
        <div class="border-t border-line px-4 py-3">{{ $students->links() }}</div>
    @endif
</x-admin::card>

{{-- Modal Generate Massal --}}
<div x-show="generateModalOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="judulGenerateNomor"
     @keydown.escape.window="generateModalOpen=false" @click.self="generateModalOpen=false">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between bg-primary-600 px-4 py-3 text-white">
            <h3 class="card-title text-white" id="judulGenerateNomor">
                <i class="bi bi-hash" aria-hidden="true"></i> Generate Nomor Peserta Massal
            </h3>
            <button type="button" @click="generateModalOpen=false"
                    class="rounded-lg p-1 text-white/80 transition hover:bg-white/20 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    aria-label="Tutup">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form action="{{ route('cbt.admin.exam.nomor_peserta.generate') }}" method="POST">
            @csrf
            <input type="hidden" name="classroom_id" value="{{ $selectedClassId }}">
            <div class="grid grid-cols-12 gap-4 p-4">
                <div class="col-span-12">
                    <label for="prefix" class="{{ $labelForm }}">Prefix / Awalan Nomor <span class="text-red-600">*</span></label>
                    <input id="prefix" type="text" name="prefix" required value="24-01-0045"
                           class="{{ $kendali }} font-mono font-bold" placeholder="Contoh: 24-01-0045">
                    <div class="mt-1 text-[0.72rem] text-slate-400">Format: {tahun}-{jenjang}-{kode_sekolah}</div>
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="start_number" class="{{ $labelForm }}">Mulai Dari Nomor <span class="text-red-600">*</span></label>
                    <input id="start_number" type="number" name="start_number" required value="1" min="1" class="{{ $kendali }}">
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="digit_length" class="{{ $labelForm }}">Panjang Digit Urut <span class="text-red-600">*</span></label>
                    <input id="digit_length" type="number" name="digit_length" required value="3" min="2" max="5" class="{{ $kendali }}">
                </div>
                <div class="col-span-12">
                    <label for="overwrite_check" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600">
                        <input type="checkbox" name="overwrite" value="1" id="overwrite_check"
                               class="h-4 w-4 cursor-pointer rounded border-slate-300 accent-primary-600 focus:ring-2 focus:ring-primary-500">
                        Timpa nomor peserta yang sudah ada
                    </label>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-4 py-2.5">
                <button type="button" @click="generateModalOpen=false" class="{{ $btnNetral }}">Batal</button>
                <button type="submit" class="{{ $btnUtama }}">
                    <i class="bi bi-lightning-fill" aria-hidden="true"></i> Generate Sekarang
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Manual --}}
<div x-show="editModalOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="judulEditNomor"
     @keydown.escape.window="editModalOpen=false" @click.self="editModalOpen=false">
    <div class="w-full max-w-sm overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between bg-primary-600 px-4 py-3 text-white">
            <h3 class="card-title text-white" id="judulEditNomor">
                <i class="bi bi-pencil" aria-hidden="true"></i> Edit Nomor Peserta
            </h3>
            <button type="button" @click="editModalOpen=false"
                    class="rounded-lg p-1 text-white/80 transition hover:bg-white/20 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    aria-label="Tutup">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form :action="'/cbt/admin/exam/nomor-peserta/'+currentStudent.id" method="POST">
            @csrf @method('PUT')
            <div class="grid grid-cols-12 gap-4 p-4">
                <div class="col-span-12">
                    <p class="mb-1 text-[0.75rem] text-slate-500">Nama Siswa:</p>
                    <p class="mb-0 font-bold text-slate-800" x-text="currentStudent.name"></p>
                </div>
                <div class="col-span-12">
                    <label for="participant_number" class="{{ $labelForm }}">Nomor Peserta Ujian <span class="text-red-600">*</span></label>
                    <input id="participant_number" type="text" name="participant_number" x-model="currentStudent.participant_number"
                           required class="{{ $kendali }} font-mono font-bold">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-4 py-2.5">
                <button type="button" @click="editModalOpen=false" class="{{ $btnNetral }}">Batal</button>
                <button type="submit" class="{{ $btnUtama }}">
                    <i class="bi bi-save" aria-hidden="true"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection
