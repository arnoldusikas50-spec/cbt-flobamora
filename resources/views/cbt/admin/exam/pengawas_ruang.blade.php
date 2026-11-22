@extends('layouts.cbt_admin')
@section('title', 'Pembagian Pengawas Ruang')
@section('page-title', 'Pembagian Pengawas Ruang')
@section('page-icon', 'bi-person-badge-fill')
@section('page-subtitle', 'Plotting guru pengawas per mata pelajaran, ruang, dan sesi ujian')

@section('content')
@php
    // ── Kosakata tombol & kendali — utility Tailwind apa adanya ─────────────
    // Bukan .btn/.form-control milik backend.css, supaya warna & bentuk tidak
    // bergantung pada stylesheet kompatibilitas Bootstrap.
    $btnDasar  = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-xs transition no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $btnNetral = $btnDasar.' border border-line bg-surface text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-slate-900 focus-visible:ring-slate-400';
    $btnUtama  = $btnDasar.' bg-primary text-white hover:opacity-90 focus-visible:ring-primary';
    $btnMerah  = $btnDasar.' border border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white focus-visible:ring-red-400';

    $kendali   = 'w-full rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $labelForm = 'mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400';
@endphp

<div x-data="{ modalOpen:false }">

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="mb-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
    <form method="GET" action="{{ route('cbt.admin.exam.pengawas_ruang.index') }}"
          class="flex items-center gap-2">
        <label for="schedule_id" class="mb-0 block text-xs font-semibold whitespace-nowrap text-slate-600 dark:text-slate-400">Pilih Jadwal:</label>
        <select id="schedule_id" name="schedule_id" @change="$el.form.submit()" class="{{ $kendali }} w-[220px]">
            @foreach ($schedules as $sch)
                <option value="{{ $sch->id }}" {{ $selectedSchedule?->id == $sch->id ? 'selected' : '' }}>
                    {{ $sch->title }} — {{ $sch->questionBank?->name ?? 'Bank Soal' }}
                </option>
            @endforeach
        </select>
    </form>
    <button type="button" @click="modalOpen=true"
            @if(! $selectedSchedule) disabled @endif
            class="{{ $btnUtama }} shrink-0 {{ ! $selectedSchedule ? 'cursor-not-allowed opacity-50' : '' }}">
        <i class="bi bi-person-badge-fill" aria-hidden="true"></i> Tugaskan Pengawas
    </button>
</div>

<x-admin::card padding="p-0" class="mb-5">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold justify-between">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2"><i class="bi bi-person-badge-fill text-primary"></i> Daftar Penugasan Pengawas</h4>
        @if ($selectedSchedule)
            <x-admin::badge variant="info">{{ $selectedSchedule->title }}</x-admin::badge>
        @endif
    </div>
    <div class="p-0">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="w-[25%] px-4 py-2.5 text-left">Ruang Ujian</th>
                        <th class="w-[18%] px-3 py-2.5 text-left">Sesi</th>
                        <th class="w-[25%] px-3 py-2.5 text-left">Nama Guru Pengawas</th>
                        <th class="w-[18%] px-3 py-2.5 text-left">NIP</th>
                        <th class="w-[14%] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($allocations as $al)
                        <tr class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2 font-bold text-slate-800 dark:text-slate-100">
                                {{ $al->examRoom->name }}
                                <x-admin::badge variant="secondary" class="ml-1">{{ $al->examRoom->code }}</x-admin::badge>
                            </td>
                            <td class="px-3 py-2">
                                <x-admin::badge variant="warning">{{ $al->examSession->name }}</x-admin::badge>
                            </td>
                            <td class="px-3 py-2 font-bold text-primary">{{ $al->teacher->name }}</td>
                            <td class="px-3 py-2 font-mono text-slate-600 dark:text-slate-400">{{ $al->teacher->nip ?? '—' }}</td>
                            <td class="px-4 py-2 text-center">
                                <form method="POST" action="{{ route('cbt.admin.exam.pengawas_ruang.destroy', $al->id) }}"
                                      class="inline" data-confirm="Hapus penugasan pengawas ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="{{ $btnMerah }}" title="Hapus" aria-label="Hapus penugasan pengawas">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-0">
                            <div class="py-8 text-center text-slate-400"><i class="bi bi-person-badge text-3xl block mb-2"></i><p class="text-sm">Belum ada pengawas yang ditugaskan untuk jadwal ini.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin::card>

{{-- Modal Assign Proctor --}}
@if ($selectedSchedule)
<div x-show="modalOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="judulTugaskanPengawas"
     @keydown.escape.window="modalOpen=false" @click.self="modalOpen=false">
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl">
        <div class="flex items-center justify-between border-b border-line px-5 py-3 bg-slate-50/90 dark:bg-slate-850/90">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2" id="judulTugaskanPengawas">
                <i class="bi bi-person-badge-fill text-primary" aria-hidden="true"></i> Tugaskan Pengawas Ruang
            </h3>
            <button type="button" @click="modalOpen=false"
                    class="rounded-lg p-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition focus:outline-none"
                    aria-label="Tutup">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form action="{{ route('cbt.admin.exam.pengawas_ruang.store') }}" method="POST">
            @csrf
            <input type="hidden" name="exam_schedule_id" value="{{ $selectedSchedule->id }}">
            <div class="grid grid-cols-12 gap-4 p-5">
                <div class="col-span-12">
                    <label for="teacher_id" class="{{ $labelForm }}">Guru Pengawas <span class="text-red-600">*</span></label>
                    <select id="teacher_id" name="teacher_id" required class="{{ $kendali }}">
                        <option value="">— Pilih Guru —</option>
                        @foreach ($teachers as $tch)
                            <option value="{{ $tch->id }}">{{ $tch->name }} ({{ $tch->nip ?? 'No NIP' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="exam_room_id" class="{{ $labelForm }}">Ruang Ujian <span class="text-red-600">*</span></label>
                    <select id="exam_room_id" name="exam_room_id" required class="{{ $kendali }}">
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="exam_session_id" class="{{ $labelForm }}">Sesi Ujian <span class="text-red-600">*</span></label>
                    <select id="exam_session_id" name="exam_session_id" required class="{{ $kendali }}">
                        @foreach ($sessions as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-line bg-slate-50/70 dark:bg-slate-850/70 px-5 py-3">
                <button type="button" @click="modalOpen=false" class="{{ $btnNetral }}">Batal</button>
                <button type="submit" class="{{ $btnUtama }}">
                    <i class="bi bi-save" aria-hidden="true"></i> Simpan Penugasan
                </button>
            </div>
        </form>
    </div>
</div>
@endif

</div>{{-- /x-data --}}
@endsection
