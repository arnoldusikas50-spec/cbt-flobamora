@extends('layouts.cbt_admin')
@section('title', 'Alokasi Ruang & Sesi Siswa')
@section('page-title', 'Pembagian Ruang & Sesi Siswa')
@section('page-icon', 'ri-user-settings-line')
@section('page-subtitle', 'Atur ruang ujian, sesi, dan nomor meja peserta per siswa atau secara massal')

@section('content')
@php
    $siswaAwal = $students->map(function ($st) {
        $alloc = $st->studentExamAllocations->first();
        return [
            'id'                 => $st->id,
            'name'               => $st->name,
            'participant_number' => $st->participant_number ?? '',
            'nis'                => $st->nis ?? '',
            'exam_room_id'       => $alloc?->exam_room_id ? (string) $alloc->exam_room_id : '',
            'exam_session_id'    => $alloc?->exam_session_id ? (string) $alloc->exam_session_id : '',
            'seat_number'        => $alloc?->seat_number ?? '',
            'saving'             => false,
            'statusMsg'          => '',
            'statusType'         => '',
        ];
    })->values();

    $daftarRuang = $rooms->map(fn ($r) => [
        'id'       => (string) $r->id,
        'name'     => $r->name,
        'code'     => $r->code,
        'capacity' => (int) $r->capacity,
    ])->values();

    $fieldCls = 'h-[34px] rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
    $labelCls = 'mb-1 block text-[11px] font-semibold text-ink-muted';
    $totalSiswaKelas = $students->count();
@endphp

<div class="space-y-4" x-data="sesiSiswaPage()">

    {{-- ── Bilah Kontrol, Filter & Distribusi Ruang ────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        <div class="flex flex-col gap-3 p-4 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('cbt.admin.exam.sesi_siswa.index') }}" class="flex items-center gap-2">
                    <label for="classroom_id" class="whitespace-nowrap text-xs font-semibold text-ink-muted">Kelas</label>
                    <select id="classroom_id" name="classroom_id" @change="$el.form.submit()"
                            class="{{ $fieldCls }} w-40 font-semibold">
                        @forelse ($classrooms as $c)
                            <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @empty
                            <option value="" disabled selected>— Belum ada kelas —</option>
                        @endforelse
                    </select>
                </form>

                <div class="relative w-full sm:w-56">
                    <label for="cari_siswa_sesi" class="sr-only">Cari siswa</label>
                    <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                    <input type="search" id="cari_siswa_sesi" x-model="search"
                           placeholder="Cari nama / NIS / no. peserta…"
                           class="{{ $fieldCls }} w-full pl-8">
                </div>

                <select id="filter_ruang_sesi" x-model="filterRoom" aria-label="Filter ruang ujian"
                        class="{{ $fieldCls }} w-full sm:w-auto">
                    <option value="">Semua Ruang</option>
                    <option value="unassigned">Belum Diatur</option>
                    @foreach ($rooms as $r)
                        <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->code }})</option>
                    @endforeach
                </select>

                <select id="filter_sesi_siswa" x-model="filterSession" aria-label="Filter sesi ujian"
                        class="{{ $fieldCls }} w-full sm:w-auto">
                    <option value="">Semua Sesi</option>
                    @foreach ($sessions as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>

                <button type="button"
                        x-show="search || filterRoom || filterSession" x-cloak
                        @click="resetFilters()"
                        class="inline-flex h-[34px] cursor-pointer items-center gap-1 rounded-lg border border-line bg-surface-muted px-2.5 text-xs font-semibold text-ink-muted transition hover:text-ink-strong"
                        title="Reset semua filter">
                    <i class="ri ri-close-line"></i> Reset
                </button>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <x-admin::button type="button" variant="success" size="sm" icon="ri ri-magic-line"
                                 @click="autoModalOpen = true"
                                 :disabled="$students->isEmpty() || $rooms->isEmpty() || $sessions->isEmpty()">
                    Otomatisasi 1 Kelas
                </x-admin::button>
                <x-admin::button type="button" variant="primary" size="sm" icon="ri ri-login-box-line"
                                 @click="manualModalOpen = true"
                                 x-bind:disabled="selectedStudents.length === 0">
                    Tetapkan Terpilih (<span x-text="selectedStudents.length"></span>)
                </x-admin::button>
            </div>
        </div>

        {{-- Progres & Distribusi Ruang --}}
        <div class="flex flex-col gap-2.5 border-t border-line bg-surface-muted/50 px-4 py-2.5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="mr-0.5 text-[11px] font-semibold text-ink-muted">Distribusi:</span>
                <template x-for="item in distribusiRuang" :key="item.key">
                    <button type="button"
                            @click="filterRoom = (filterRoom === item.key ? '' : item.key)"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold transition"
                            :class="filterRoom === item.key
                                ? 'border-primary bg-primary text-white shadow-xs'
                                : (item.key === 'unassigned'
                                    ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300'
                                    : 'border-line bg-surface text-ink-strong hover:border-primary/40')">
                        <span x-text="item.label"></span>
                        <span class="rounded-full px-1.5 py-0.2 font-mono text-[10px]"
                              :class="filterRoom === item.key ? 'bg-white/20 text-white' : 'bg-surface-muted text-ink-strong'"
                              x-text="item.count"></span>
                    </button>
                </template>
                <span x-show="rows.length === 0" class="text-[11px] italic text-ink-muted">Belum ada siswa di kelas ini.</span>
            </div>

            <div class="flex shrink-0 items-center gap-2.5 text-[11px]" x-show="rows.length > 0">
                <div class="h-1.5 w-24 overflow-hidden rounded-full bg-surface-muted ring-1 ring-inset ring-line">
                    <div class="h-full rounded-full transition-all duration-300"
                         :class="assignedPercent >= 100 ? 'bg-emerald-500' : (assignedPercent > 0 ? 'bg-amber-500' : 'bg-slate-300')"
                         :style="'width: ' + assignedPercent + '%'"></div>
                </div>
                <span class="whitespace-nowrap font-mono font-bold text-ink-strong">
                    <span x-text="assignedCount"></span>/<span x-text="rows.length"></span> diatur (<span x-text="assignedPercent"></span>%)
                </span>
            </div>
        </div>
    </x-admin::card>

    {{-- ── Bilah Aksi Seleksi Aktif ────────────────────────────────────────── --}}
    <div x-show="selectedStudents.length > 0" x-cloak x-transition
         class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-primary/30 bg-primary/5 px-4 py-2.5 text-xs">
        <div class="flex items-center gap-2 font-semibold text-ink-strong">
            <i class="ri ri-checkbox-multiple-line text-base text-primary"></i>
            <span><span class="font-mono font-bold text-primary" x-text="selectedStudents.length"></span> siswa dipilih</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="selectedStudents = []"
                    class="rounded-lg border border-line bg-surface px-2.5 py-1 text-[11px] font-semibold text-ink-muted transition hover:text-ink-strong">
                Batalkan Pilihan
            </button>
            <button type="button" @click="manualModalOpen = true"
                    class="inline-flex items-center gap-1 rounded-lg bg-primary px-3 py-1 text-[11px] font-bold text-white shadow-xs transition hover:bg-primary-dark">
                <i class="ri ri-login-box-line"></i> Tetapkan Ruang &amp; Sesi
            </button>
        </div>
    </div>

    {{-- ── Tabel Alokasi Inline ─────────────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted px-4 py-3">
            <div class="flex items-center gap-2">
                <i class="ri ri-group-line text-primary"></i>
                <h6 class="m-0 text-sm font-bold text-ink-strong">Daftar Alokasi Ruang &amp; Sesi</h6>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 text-[11px] text-ink-muted">
                <span class="hidden items-center gap-1 sm:inline-flex">
                    <i class="ri ri-flashlight-fill text-amber-500"></i> Tersimpan otomatis saat ruang &amp; sesi dipilih
                </span>
                <span class="rounded-full border border-line bg-surface px-2.5 py-0.5 font-mono font-semibold text-ink-strong">
                    <span x-text="filteredRows.length"></span> / {{ $totalSiswaKelas }} siswa
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-11 px-3 py-2.5 text-center">
                            <input type="checkbox"
                                   class="h-4 w-4 cursor-pointer rounded border-line accent-primary"
                                   :checked="allFilteredSelected"
                                   @change="toggleSelectAll($event.target.checked)"
                                   aria-label="Pilih semua siswa tampil">
                        </th>
                        <th scope="col" class="w-10 px-2 py-2.5 text-center">No</th>
                        <th scope="col" class="min-w-[200px] px-3 py-2.5 text-left">Siswa</th>
                        <th scope="col" class="min-w-[190px] px-3 py-2.5 text-left">Ruang Ujian</th>
                        <th scope="col" class="min-w-[195px] px-3 py-2.5 text-left">Sesi Ujian</th>
                        <th scope="col" class="w-24 px-3 py-2.5 text-center">No. Meja</th>
                        <th scope="col" class="w-36 px-3 py-2.5 text-center">Status / Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template x-for="(row, idx) in filteredRows" :key="row.id">
                        <tr class="transition hover:bg-surface-muted/60"
                            :class="selectedStudents.includes(String(row.id)) ? 'bg-primary/5' : ''">
                            <td class="border-l-2 px-3 py-2 text-center"
                                :class="row.exam_room_id && row.exam_session_id
                                    ? 'border-l-emerald-500'
                                    : (row.exam_room_id || row.exam_session_id ? 'border-l-amber-400' : 'border-l-transparent')">
                                <input type="checkbox" :value="String(row.id)" x-model="selectedStudents"
                                       class="h-4 w-4 cursor-pointer rounded border-line accent-primary"
                                       :aria-label="'Pilih ' + row.name">
                            </td>
                            <td class="px-2 py-2 text-center font-mono text-ink-muted" x-text="idx + 1"></td>
                            <td class="px-3 py-2">
                                <div class="font-bold text-ink-strong" x-text="row.name"></div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[10.5px] text-ink-muted">
                                    <span class="font-mono font-semibold text-primary" x-text="row.participant_number || '—'"></span>
                                    <span>&bull;</span>
                                    <span class="font-mono">NIS: <span x-text="row.nis || '—'"></span></span>
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                <select x-model="row.exam_room_id"
                                        @change="onRowChange(row)"
                                        :disabled="row.saving"
                                        :aria-label="'Ruang ujian untuk ' + row.name"
                                        class="h-[34px] w-full rounded-lg border bg-surface px-2.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        :class="row.exam_room_id ? 'border-line-strong' : 'border-amber-300 dark:border-amber-700'">
                                    <option value="">— Pilih Ruang —</option>
                                    @foreach ($rooms as $r)
                                        <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->code }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-2">
                                <select x-model="row.exam_session_id"
                                        @change="onRowChange(row)"
                                        :disabled="row.saving"
                                        :aria-label="'Sesi ujian untuk ' + row.name"
                                        class="h-[34px] w-full rounded-lg border bg-surface px-2.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        :class="row.exam_session_id ? 'border-line-strong' : 'border-amber-300 dark:border-amber-700'">
                                    <option value="">— Pilih Sesi —</option>
                                    @foreach ($sessions as $s)
                                        <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <input type="text"
                                       x-model="row.seat_number"
                                       :data-seat-idx="idx"
                                       @change="onSeatChange(row)"
                                       @keydown="onSeatKeydown($event, idx)"
                                       maxlength="20"
                                       placeholder="01"
                                       :disabled="row.saving"
                                       :aria-label="'Nomor meja untuk ' + row.name"
                                       class="h-[34px] w-20 rounded-lg border border-line-strong bg-surface px-2 text-center font-mono text-xs font-bold text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            </td>
                            <td class="whitespace-nowrap px-3 py-2 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <template x-if="row.saving">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-semibold text-primary">
                                            <i class="ri ri-refresh-line animate-spin" aria-hidden="true"></i> Simpan…
                                        </span>
                                    </template>
                                    <template x-if="!row.saving && row.statusType === 'saved'">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                            <i class="ri ri-checkbox-circle-fill" aria-hidden="true"></i> Tersimpan
                                        </span>
                                    </template>
                                    <template x-if="!row.saving && row.statusType === 'pending'">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-950/40 dark:text-amber-300" x-text="row.statusMsg"></span>
                                    </template>
                                    <template x-if="!row.saving && row.statusType === 'error'">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:bg-rose-950/40 dark:text-rose-300" x-text="row.statusMsg"></span>
                                    </template>
                                    <template x-if="!row.saving && !row.statusType && row.exam_room_id && row.exam_session_id">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50/70 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-300">
                                            <i class="ri ri-check-line" aria-hidden="true"></i> Teratur
                                        </span>
                                    </template>
                                    <template x-if="!row.saving && !row.statusType && !row.exam_room_id && !row.exam_session_id">
                                        <span class="rounded-full bg-surface-muted px-2 py-0.5 text-[11px] font-medium text-ink-muted">Belum</span>
                                    </template>

                                    <button type="button"
                                            x-show="row.exam_room_id || row.exam_session_id || row.seat_number"
                                            @click="clearRow(row)"
                                            :disabled="row.saving"
                                            class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-xs text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white disabled:pointer-events-none disabled:opacity-40 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400 dark:hover:bg-rose-600 dark:hover:text-white"
                                            title="Kosongkan alokasi siswa ini">
                                        <i class="ri ri-close-line" aria-hidden="true"></i>
                                        <span class="sr-only">Kosongkan alokasi</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <tr x-show="filteredRows.length === 0" x-cloak>
                        <td colspan="7" class="px-4 py-12 text-center">
                            <x-admin::empty-state icon="ri-group-line" message="Tidak ada siswa yang sesuai filter." />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Ringkasan Bawah Tabel --}}
        <div class="flex flex-col gap-2 border-t border-line bg-surface-muted/50 px-4 py-2.5 text-[11px] text-ink-muted sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <span>Menampilkan <strong class="font-mono text-ink-strong" x-text="filteredRows.length"></strong> dari <strong class="font-mono text-ink-strong">{{ $totalSiswaKelas }}</strong> siswa</span>
                <span class="hidden text-line-strong sm:inline">&bull;</span>
                <span><strong class="font-mono text-emerald-600 dark:text-emerald-400" x-text="assignedCount"></strong> sudah diatur</span>
                <span class="hidden text-line-strong sm:inline">&bull;</span>
                <span><strong class="font-mono text-amber-600 dark:text-amber-400" x-text="Math.max(0, rows.length - assignedCount)"></strong> belum diatur</span>
            </div>
            <div class="hidden items-center gap-1.5 sm:inline-flex">
                <i class="ri ri-keyboard-line" aria-hidden="true"></i>
                <span>Tekan <kbd class="rounded border border-line bg-surface px-1 py-0.5 font-mono text-[10px] text-ink-strong">Enter</kbd> / <kbd class="rounded border border-line bg-surface px-1 py-0.5 font-mono text-[10px] text-ink-strong">&uarr;</kbd> <kbd class="rounded border border-line bg-surface px-1 py-0.5 font-mono text-[10px] text-ink-strong">&darr;</kbd> pada No. Meja untuk navigasi cepat</span>
            </div>
        </div>
    </x-admin::card>

    {{-- ── Modal Otomatisasi 1 Kelas ────────────────────────────────────────── --}}
    <div x-show="autoModalOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
         role="dialog" aria-modal="true" aria-labelledby="judulAutoAlokasi"
         @keydown.escape.window="autoModalOpen = false" @click.self="autoModalOpen = false">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between border-b border-line bg-surface-muted px-5 py-3.5">
                <h3 class="m-0 flex items-center gap-2 text-sm font-bold text-ink-strong" id="judulAutoAlokasi">
                    <i class="ri ri-magic-line text-emerald-600" aria-hidden="true"></i> Otomatisasi Alokasi 1 Rombel
                </h3>
                <button type="button" @click="autoModalOpen = false"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong"
                        aria-label="Tutup">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
                </button>
            </div>
            <form action="{{ route('cbt.admin.exam.sesi_siswa.auto') }}" method="POST">
                @csrf
                <input type="hidden" name="classroom_id" value="{{ $selectedClassId }}">
                <div class="space-y-4 p-5">
                    <div>
                        <label for="exam_room_id" class="{{ $labelCls }}">Ruang Ujian Target <span class="text-rose-500">*</span></label>
                        <select id="exam_room_id" name="exam_room_id" x-model="autoRoomId" required
                                class="{{ $fieldCls }} w-full">
                            <option value="" disabled selected>— Pilih Ruang —</option>
                            @foreach ($rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->name }} (Kapasitas: {{ $r->capacity }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="exam_session_id" class="{{ $labelCls }}">Sesi Ujian Target <span class="text-rose-500">*</span></label>
                        <select id="exam_session_id" name="exam_session_id" required
                                class="{{ $fieldCls }} w-full">
                            <option value="" disabled selected>— Pilih Sesi —</option>
                            @foreach ($sessions as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time, 0, 5) }} – {{ substr($s->end_time, 0, 5) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="autoRoomOverCapacity" x-cloak
                         class="flex items-start gap-2 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                        <i class="ri ri-error-warning-fill mt-0.5 shrink-0"></i>
                        <span>Jumlah siswa di kelas ini (<strong x-text="rows.length"></strong>) melebihi kapasitas ruang terpilih (<strong x-text="autoRoomCapacity"></strong>). Pertimbangkan membagi menjadi 2 sesi atau gunakan seleksi sebagian.</span>
                    </div>

                    <div class="flex items-start gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                        <i class="ri ri-information-fill mt-0.5 shrink-0" aria-hidden="true"></i>
                        <span>Seluruh <strong>{{ $totalSiswaKelas }}</strong> siswa di rombel ini akan dialokasikan dengan nomor meja urut otomatis mulai 01.</span>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" size="sm" @click="autoModalOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="success" size="sm" icon="ri ri-check-double-line">Proses Alokasi</x-admin::button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Modal Tetapkan Terpilih (Batch Subset Siswa) ────────────────────── --}}
    <div x-show="manualModalOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
         role="dialog" aria-modal="true" aria-labelledby="judulTetapkanSiswa"
         @keydown.escape.window="manualModalOpen = false" @click.self="manualModalOpen = false">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between border-b border-line bg-surface-muted px-5 py-3.5">
                <h3 class="m-0 flex items-center gap-2 text-sm font-bold text-ink-strong" id="judulTetapkanSiswa">
                    <i class="ri ri-login-box-line text-primary" aria-hidden="true"></i>
                    Tetapkan <span x-text="selectedStudents.length"></span> Siswa Terpilih
                </h3>
                <button type="button" @click="manualModalOpen = false"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong"
                        aria-label="Tutup">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
                </button>
            </div>
            <form action="{{ route('cbt.admin.exam.sesi_siswa.store') }}" method="POST">
                @csrf
                <template x-for="id in selectedStudents" :key="id">
                    <input type="hidden" name="student_ids[]" :value="id">
                </template>
                <div class="space-y-4 p-5">
                    <div>
                        <label for="exam_room_id-2" class="{{ $labelCls }}">Ruang Ujian <span class="text-rose-500">*</span></label>
                        <select id="exam_room_id-2" name="exam_room_id" required
                                class="{{ $fieldCls }} w-full">
                            <option value="" disabled selected>— Pilih Ruang —</option>
                            @foreach ($rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->code }} · Kap. {{ $r->capacity }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="exam_session_id-2" class="{{ $labelCls }}">Sesi Ujian <span class="text-rose-500">*</span></label>
                        <select id="exam_session_id-2" name="exam_session_id" required
                                class="{{ $fieldCls }} w-full">
                            <option value="" disabled selected>— Pilih Sesi —</option>
                            @foreach ($sessions as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="seat_start" class="{{ $labelCls }}">Mulai Nomor Meja</label>
                        <input type="number" id="seat_start" name="seat_start" value="1" min="1" max="999"
                               class="{{ $fieldCls }} w-full font-mono font-bold">
                        <p class="mt-1 text-[11px] text-ink-muted">Nomor meja akan diisi berurutan mulai dari angka ini.</p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" size="sm" @click="manualModalOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-check-line">Terapkan</x-admin::button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function sesiSiswaPage() {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const inlineSaveUrl = @json(route('cbt.admin.exam.sesi_siswa.inline_save'));
    const rooms = @json($daftarRuang);

    return {
        rows: @json($siswaAwal),
        search: '',
        filterRoom: '',
        filterSession: '',
        selectedStudents: [],
        autoModalOpen: false,
        manualModalOpen: false,
        autoRoomId: '',

        get filteredRows() {
            const q = this.search.trim().toLowerCase();
            return this.rows.filter(r => {
                const matchSearch = !q
                    || r.name.toLowerCase().includes(q)
                    || (r.nis && r.nis.toLowerCase().includes(q))
                    || (r.participant_number && r.participant_number.toLowerCase().includes(q));
                const matchRoom = !this.filterRoom
                    || (this.filterRoom === 'unassigned' ? (!r.exam_room_id || !r.exam_session_id) : r.exam_room_id === this.filterRoom);
                const matchSession = !this.filterSession || r.exam_session_id === this.filterSession;
                return matchSearch && matchRoom && matchSession;
            });
        },

        get assignedCount() {
            return this.rows.filter(r => r.exam_room_id && r.exam_session_id).length;
        },

        get assignedPercent() {
            return this.rows.length > 0 ? Math.round((this.assignedCount / this.rows.length) * 100) : 0;
        },

        get autoRoomCapacity() {
            const rm = rooms.find(x => x.id === this.autoRoomId);
            return rm ? rm.capacity : 0;
        },

        get autoRoomOverCapacity() {
            return this.autoRoomCapacity > 0 && this.rows.length > this.autoRoomCapacity;
        },

        get allFilteredSelected() {
            const visibleIds = this.filteredRows.map(r => String(r.id));
            return visibleIds.length > 0 && visibleIds.every(id => this.selectedStudents.includes(id));
        },

        get distribusiRuang() {
            const counts = {};
            let unassigned = 0;
            this.rows.forEach(r => {
                if (!r.exam_room_id || !r.exam_session_id) {
                    unassigned++;
                } else {
                    counts[r.exam_room_id] = (counts[r.exam_room_id] || 0) + 1;
                }
            });

            const list = rooms
                .filter(rm => (counts[rm.id] || 0) > 0)
                .map(rm => ({ key: rm.id, label: rm.name, count: counts[rm.id] }));

            if (unassigned > 0) {
                list.push({ key: 'unassigned', label: 'Belum diatur', count: unassigned });
            }
            return list;
        },

        resetFilters() {
            this.search = '';
            this.filterRoom = '';
            this.filterSession = '';
        },

        toggleSelectAll(checked) {
            const visibleIds = this.filteredRows.map(r => String(r.id));
            if (checked) {
                const set = new Set([...this.selectedStudents, ...visibleIds]);
                this.selectedStudents = Array.from(set);
            } else {
                this.selectedStudents = this.selectedStudents.filter(id => !visibleIds.includes(id));
            }
        },

        suggestSeat(row) {
            if (row.seat_number || !row.exam_room_id) return;
            const sameRoomSeats = this.rows
                .filter(r => r.id !== row.id && r.exam_room_id === row.exam_room_id && r.seat_number)
                .map(r => parseInt(r.seat_number, 10))
                .filter(n => !isNaN(n));
            const next = sameRoomSeats.length > 0 ? Math.max(...sameRoomSeats) + 1 : 1;
            row.seat_number = String(next).padStart(2, '0');
        },

        onRowChange(row) {
            if (!row.exam_room_id && !row.exam_session_id) {
                this.saveRow(row);
                return;
            }
            if (!row.exam_room_id) {
                row.statusType = 'pending';
                row.statusMsg = 'Pilih ruang';
                return;
            }
            if (!row.exam_session_id) {
                row.statusType = 'pending';
                row.statusMsg = 'Pilih sesi';
                return;
            }
            this.suggestSeat(row);
            this.saveRow(row);
        },

        onSeatChange(row) {
            if (row.exam_room_id && row.exam_session_id) {
                this.saveRow(row);
            }
        },

        onSeatKeydown(e, idx) {
            if (e.key === 'Enter' || e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                const target = idx + (e.key === 'ArrowUp' ? -1 : 1);
                const el = document.querySelector('input[data-seat-idx="' + target + '"]');
                if (el) {
                    el.focus();
                    el.select();
                }
            }
        },

        clearRow(row) {
            row.exam_room_id = '';
            row.exam_session_id = '';
            row.seat_number = '';
            this.saveRow(row);
        },

        async saveRow(row) {
            row.saving = true;
            row.statusType = '';
            row.statusMsg = '';

            try {
                const res = await fetch(inlineSaveUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        student_id: row.id,
                        exam_room_id: row.exam_room_id || null,
                        exam_session_id: row.exam_session_id || null,
                        seat_number: row.seat_number || null,
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    row.statusType = 'saved';
                    window.setTimeout(() => {
                        if (row.statusType === 'saved') row.statusType = '';
                    }, 2000);
                } else {
                    row.statusType = 'error';
                    row.statusMsg = 'Gagal';
                    cbtToast('error', data.message || 'Gagal menyimpan alokasi.');
                }
            } catch (e) {
                row.statusType = 'error';
                row.statusMsg = 'Error';
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                row.saving = false;
            }
        }
    };
}
</script>
@endpush
