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
    $btnDasar  = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-xs transition no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $btnNetral = $btnDasar.' border border-line bg-surface text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-slate-900 focus-visible:ring-slate-400';
    $btnUtama  = $btnDasar.' bg-primary text-white hover:opacity-90 focus-visible:ring-primary';
    $btnBiru   = $btnDasar.' border border-primary/40 bg-surface text-primary hover:bg-primary/10 focus-visible:ring-primary';

    $kendali   = 'w-full rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $labelForm = 'mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400';
@endphp

<div x-data="{ generateModalOpen:false, editModalOpen:false, currentStudent:{id:null,name:'',participant_number:''} }">

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="mb-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
    {{-- Classroom selector --}}
    <form method="GET" action="{{ route('cbt.admin.exam.nomor_peserta.index') }}"
          class="flex items-center gap-2">
        <label for="classroom_id" class="mb-0 block text-xs font-semibold whitespace-nowrap text-slate-600 dark:text-slate-400">Pilih Kelas:</label>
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

<x-admin::card padding="p-0" class="mb-5">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2"><i class="bi bi-card-heading text-primary"></i> Daftar Nomor Peserta</h4>
    </div>
    <div class="p-0">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="w-[22%] px-4 py-2.5 text-left">Nama Siswa</th>
                        <th class="w-[13%] px-3 py-2.5 text-left">NIS</th>
                        <th class="w-[13%] px-3 py-2.5 text-left">NISN</th>
                        <th class="w-[20%] px-3 py-2.5 text-left">Nomor Peserta Ujian</th>
                        <th class="w-[14%] px-3 py-2.5 text-center">Status</th>
                        <th class="w-[18%] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($students as $st)
                        <tr class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2 font-bold text-slate-800 dark:text-slate-100">{{ $st->name }}</td>
                            <td class="px-3 py-2 font-mono text-slate-600 dark:text-slate-400">{{ $st->nis }}</td>
                            <td class="px-3 py-2 font-mono text-slate-500">{{ $st->nisn ?? '—' }}</td>
                            <td class="px-3 py-2 font-mono text-sm font-bold text-primary">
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
                            <div class="py-8 text-center text-slate-400"><i class="bi bi-people text-3xl block mb-2"></i><p class="text-sm">Tidak ada siswa di rombel ini.</p></div>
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
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="judulGenerateNomor"
     @keydown.escape.window="generateModalOpen=false" @click.self="generateModalOpen=false">
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl">
        <div class="flex items-center justify-between border-b border-line px-5 py-3 bg-slate-50/90 dark:bg-slate-850/90">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2" id="judulGenerateNomor">
                <i class="bi bi-hash text-primary" aria-hidden="true"></i> Generate Nomor Peserta Massal
            </h3>
            <button type="button" @click="generateModalOpen=false"
                    class="rounded-lg p-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition focus:outline-none"
                    aria-label="Tutup">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form action="{{ route('cbt.admin.exam.nomor_peserta.generate') }}" method="POST">
            @csrf
            <input type="hidden" name="classroom_id" value="{{ $selectedClassId }}">
            <div class="grid grid-cols-12 gap-4 p-5">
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
                    <label for="overwrite_check" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-400">
                        <input type="checkbox" name="overwrite" value="1" id="overwrite_check"
                               class="h-4 w-4 cursor-pointer rounded border-line text-primary focus:ring-1 focus:ring-primary">
                        Timpa nomor peserta yang sudah ada
                    </label>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-line bg-slate-50/70 dark:bg-slate-850/70 px-5 py-3">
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
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="judulEditNomor"
     @keydown.escape.window="editModalOpen=false" @click.self="editModalOpen=false">
    <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl">
        <div class="flex items-center justify-between border-b border-line px-5 py-3 bg-slate-50/90 dark:bg-slate-850/90">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2" id="judulEditNomor">
                <i class="bi bi-pencil text-primary" aria-hidden="true"></i> Edit Nomor Peserta
            </h3>
            <button type="button" @click="editModalOpen=false"
                    class="rounded-lg p-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition focus:outline-none"
                    aria-label="Tutup">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form :action="'/cbt/admin/exam/nomor-peserta/'+currentStudent.id" method="POST">
            @csrf @method('PUT')
            <div class="grid grid-cols-12 gap-4 p-5">
                <div class="col-span-12">
                    <p class="mb-1 text-xs text-slate-500">Nama Siswa:</p>
                    <p class="mb-0 font-bold text-slate-800 dark:text-slate-100" x-text="currentStudent.name"></p>
                </div>
                <div class="col-span-12">
                    <label for="participant_number" class="{{ $labelForm }}">Nomor Peserta Ujian <span class="text-red-600">*</span></label>
                    <input id="participant_number" type="text" name="participant_number" x-model="currentStudent.participant_number"
                           required class="{{ $kendali }} font-mono font-bold">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-line bg-slate-50/70 dark:bg-slate-850/70 px-5 py-3">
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
