@extends('layouts.cbt_admin')
@section('title', 'Alokasi Ruang & Sesi Siswa')
@section('page-title', 'Pembagian Ruang & Sesi Siswa')
@section('page-icon', 'bi-person-workspace')
@section('page-subtitle', 'Atur alokasi shift dan nomor meja peserta ujian per rombel')

@section('content')
@php
    // ── Kosakata tombol & kendali — utility Tailwind apa adanya ─────────────
    // Bukan .btn/.form-control milik backend.css, supaya warna & bentuk tidak
    // bergantung pada stylesheet kompatibilitas Bootstrap.
    $btnDasar  = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-sm transition no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $btnNetral = $btnDasar.' border border-slate-300 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-slate-400';
    $btnUtama  = $btnDasar.' bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnSukses = $btnDasar.' bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-500';

    $kendali   = 'w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-xs font-medium text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $labelForm = 'mb-1 block text-[0.7rem] font-bold text-slate-700';
    $cek       = 'h-4 w-4 cursor-pointer rounded border-slate-300 accent-primary-600 focus:ring-2 focus:ring-primary-500';
@endphp

<div x-data="{ selectedStudents:[], autoModalOpen:false, manualModalOpen:false }">

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="mb-3 flex flex-col justify-between gap-3 md:flex-row md:items-center">
    <form method="GET" action="{{ route('cbt.admin.exam.sesi_siswa.index') }}"
          class="flex items-center gap-2">
        <label for="classroom_id" class="mb-0 block text-[0.8rem] font-bold whitespace-nowrap text-slate-700">Pilih Kelas:</label>
        <select id="classroom_id" name="classroom_id" @change="$el.form.submit()" class="{{ $kendali }} w-[180px]">
            @foreach ($classrooms as $c)
                <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
        </select>
    </form>
    <div class="flex shrink-0 gap-2">
        <button type="button" @click="autoModalOpen=true" class="{{ $btnSukses }}">
            <i class="bi bi-magic" aria-hidden="true"></i> Otomatisasi 1 Kelas
        </button>
        <button type="button" @click="manualModalOpen=true"
                :disabled="selectedStudents.length===0"
                :class="selectedStudents.length===0 ? 'cursor-not-allowed opacity-50' : ''"
                class="{{ $btnUtama }}">
            <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
            Tetapkan Terpilih (<span x-text="selectedStudents.length"></span>)
        </button>
    </div>
</div>

<x-admin::card class="mb-4 border-primary" padding="p-0">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="card-title"><i class="bi bi-person-workspace"></i> Alokasi Ruang &amp; Sesi</h4>
    </div>
    <div class="p-0">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="bg-slate-100 text-slate-700">
                    <tr class="border-b border-slate-200">
                        <th class="w-[46px] px-4 py-2 text-center font-bold">
                            <input type="checkbox" class="{{ $cek }}"
                                   @change="selectedStudents=$event.target.checked ? {{ json_encode($students->pluck('id')) }} : []">
                        </th>
                        <th class="w-[20%] px-3 py-2 text-left font-bold">Nama Siswa</th>
                        <th class="w-[15%] px-3 py-2 text-left font-bold">No. Peserta</th>
                        <th class="w-[10%] px-3 py-2 text-left font-bold">NIS</th>
                        <th class="w-[20%] px-3 py-2 text-center font-bold">Ruang Ujian</th>
                        <th class="w-[20%] px-3 py-2 text-center font-bold">Sesi Ujian</th>
                        <th class="w-[10%] px-4 py-2 text-center font-bold">No. Meja</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $st)
                        @php $alloc = $st->studentExamAllocations->first(); @endphp
                        <tr class="border-b border-slate-100 transition hover:bg-slate-50">
                            <td class="px-4 py-2 text-center">
                                <input type="checkbox" :value="{{ $st->id }}" x-model="selectedStudents" class="{{ $cek }}">
                            </td>
                            <td class="px-3 py-2 font-bold text-slate-800">{{ $st->name }}</td>
                            <td class="px-3 py-2 font-mono font-bold text-primary-600">{{ $st->participant_number }}</td>
                            <td class="px-3 py-2 font-mono text-slate-600">{{ $st->nis }}</td>
                            <td class="px-3 py-2 text-center">
                                @if ($alloc?->examRoom)
                                    <x-admin::badge variant="primary">{{ $alloc->examRoom->name }} ({{ $alloc->examRoom->code }})</x-admin::badge>
                                @else
                                    <em class="text-[0.75rem] text-slate-400">Belum diatur</em>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-center">
                                @if ($alloc?->examSession)
                                    <x-admin::badge variant="secondary">{{ $alloc->examSession->name }}</x-admin::badge>
                                @else
                                    <em class="text-[0.75rem] text-slate-400">Belum diatur</em>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-center font-mono font-bold text-slate-700">
                                {{ $alloc?->seat_number ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-0">
                            <div class="empty-state"><i class="bi bi-people"></i><p>Tidak ada siswa di kelas ini.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin::card>

{{-- Modal Otomatisasi --}}
<div x-show="autoModalOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="judulAutoAlokasi"
     @keydown.escape.window="autoModalOpen=false" @click.self="autoModalOpen=false">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between bg-primary-600 px-4 py-3 text-white">
            <h3 class="card-title text-white" id="judulAutoAlokasi">
                <i class="bi bi-magic" aria-hidden="true"></i> Otomatisasi Alokasi 1 Rombel
            </h3>
            <button type="button" @click="autoModalOpen=false"
                    class="rounded-lg p-1 text-white/80 transition hover:bg-white/20 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    aria-label="Tutup">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form action="{{ route('cbt.admin.exam.sesi_siswa.auto') }}" method="POST">
            @csrf
            <input type="hidden" name="classroom_id" value="{{ $selectedClassId }}">
            <div class="grid grid-cols-12 gap-4 p-4">
                <div class="col-span-12">
                    <label for="exam_room_id" class="{{ $labelForm }}">Ruang Ujian Target <span class="text-red-600">*</span></label>
                    <select id="exam_room_id" name="exam_room_id" required class="{{ $kendali }}">
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}">{{ $r->name }} (Kapasitas: {{ $r->capacity }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-12">
                    <label for="exam_session_id" class="{{ $labelForm }}">Sesi Ujian Target <span class="text-red-600">*</span></label>
                    <select id="exam_session_id" name="exam_session_id" required class="{{ $kendali }}">
                        @foreach ($sessions as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time,0,5) }} – {{ substr($s->end_time,0,5) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-12">
                    <div class="flex items-start gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-[0.78rem] text-sky-700">
                        <i class="bi bi-info-circle-fill shrink-0" aria-hidden="true"></i>
                        <span>Seluruh siswa di rombel ini akan dialokasikan dengan nomor meja urut otomatis.</span>
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-4 py-2.5">
                <button type="button" @click="autoModalOpen=false" class="{{ $btnNetral }}">Batal</button>
                <button type="submit" class="{{ $btnSukses }}">
                    <i class="bi bi-check2-all" aria-hidden="true"></i> Proses Alokasi
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Manual --}}
<div x-show="manualModalOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="judulTetapkanSiswa"
     @keydown.escape.window="manualModalOpen=false" @click.self="manualModalOpen=false">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between bg-primary-600 px-4 py-3 text-white">
            <h3 class="card-title text-white" id="judulTetapkanSiswa">
                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Tetapkan Siswa Terpilih
            </h3>
            <button type="button" @click="manualModalOpen=false"
                    class="rounded-lg p-1 text-white/80 transition hover:bg-white/20 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    aria-label="Tutup">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form action="{{ route('cbt.admin.exam.sesi_siswa.store') }}" method="POST">
            @csrf
            <template x-for="id in selectedStudents" :key="id">
                <input type="hidden" name="student_ids[]" :value="id">
            </template>
            <div class="grid grid-cols-12 gap-4 p-4">
                <div class="col-span-12">
                    <label for="exam_room_id-2" class="{{ $labelForm }}">Ruang Ujian <span class="text-red-600">*</span></label>
                    <select id="exam_room_id-2" name="exam_room_id" required class="{{ $kendali }}">
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-12">
                    <label for="exam_session_id-2" class="{{ $labelForm }}">Sesi Ujian <span class="text-red-600">*</span></label>
                    <select id="exam_session_id-2" name="exam_session_id" required class="{{ $kendali }}">
                        @foreach ($sessions as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-4 py-2.5">
                <button type="button" @click="manualModalOpen=false" class="{{ $btnNetral }}">Batal</button>
                <button type="submit" class="{{ $btnUtama }}">
                    <i class="bi bi-check2" aria-hidden="true"></i> Terapkan
                </button>
            </div>
        </form>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection
