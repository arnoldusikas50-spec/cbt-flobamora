@extends('layouts.cbt_admin')
@section('title', 'Alokasi Ruang & Sesi Siswa')
@section('page-title', 'Pembagian Ruang & Sesi Siswa')
@section('page-icon', 'ri-user-line')
@section('page-subtitle', 'Atur ruang ujian, sesi, dan nomor meja peserta langsung per siswa atau secara massal')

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
@endphp

<div class="fade-in-up" x-data="sesiSiswaPage()">

    {{-- ── Bilah kontrol kelas, filter, & aksi massal ──────────────────────── --}}
    <x-admin::card class="mb-4" padding="p-4">
        <div class="flex flex-col justify-between gap-3 xl:flex-row xl:items-center">
            <div class="flex flex-wrap items-center gap-2.5">
                <form method="GET" action="{{ route('cbt.admin.exam.sesi_siswa.index') }}" class="flex items-center gap-2">
                    <label for="classroom_id" class="whitespace-nowrap text-xs font-semibold text-ink-muted">Kelas:</label>
                    <select id="classroom_id" name="classroom_id" @change="$el.form.submit()"
                            class="w-44 rounded-lg border border-line bg-surface px-3 py-1.5 text-xs font-semibold text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        @forelse ($classrooms as $c)
                            <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @empty
                            <option value="" disabled selected>-- Belum ada kelas --</option>
                        @endforelse
                    </select>
                </form>

                <div class="relative w-full sm:w-52">
                    <label for="cari_siswa_sesi" class="sr-only">Cari siswa</label>
                    <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                    <input type="text" id="cari_siswa_sesi" x-model="search"
                           placeholder="Cari nama / NIS / no. peserta…"
                           class="w-full rounded-lg border border-line bg-surface py-1.5 pl-8 pr-2.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>

                <div>
                    <label for="filter_ruang_sesi" class="sr-only">Filter ruang</label>
                    <select id="filter_ruang_sesi" x-model="filterRoom"
                            class="w-full rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary sm:w-auto">
                        <option value="">Semua Ruang</option>
                        <option value="unassigned">Belum Diatur</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->code }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <x-admin::button type="button" variant="success" size="sm" icon="ri ri-magic-line" @click="autoModalOpen = true">
                    Otomatisasi 1 Kelas
                </x-admin::button>
                <x-admin::button type="button" variant="primary" size="sm" icon="ri ri-login-box-line"
                    @click="manualModalOpen = true" x-bind:disabled="selectedStudents.length === 0">
                    Tetapkan Terpilih (<span x-text="selectedStudents.length"></span>)
                </x-admin::button>
            </div>
        </div>

        {{-- Ringkasan distribusi ruang secara real-time --}}
        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-line pt-3 text-xs">
            <span class="font-semibold text-ink-muted">Distribusi di kelas ini:</span>
            <template x-for="item in distribusiRuang" :key="item.key">
                <button type="button"
                        @click="filterRoom = (filterRoom === item.key ? '' : item.key)"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[0.72rem] font-semibold transition"
                        :class="filterRoom === item.key ? 'border-primary bg-primary text-white' : (item.key === 'unassigned' ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-line bg-surface-muted text-ink hover:border-primary/40')">
                    <span x-text="item.label"></span>
                    <span class="rounded-full px-1.5 py-0.2 font-mono text-[0.68rem]"
                          :class="filterRoom === item.key ? 'bg-white/20 text-white' : 'bg-surface text-ink-strong'"
                          x-text="item.count"></span>
                </button>
            </template>
        </div>
    </x-admin::card>

    {{-- ── Tabel Alokasi Inline ─────────────────────────────────────────────── --}}
    <x-admin::card title="Alokasi Ruang & Sesi" icon="ri ri-user-line" padding="p-0" class="mb-5">
        <x-slot:actions>
            <span class="hidden text-[0.72rem] text-ink-muted sm:inline">
                <i class="ri ri-flashlight-fill text-amber-500" aria-hidden="true"></i> Perubahan per baris tersimpan otomatis saat ruang &amp; sesi dipilih
            </span>
            <x-admin::badge variant="secondary">
                <span x-text="filteredRows.length"></span> / {{ $students->count() }} siswa
            </x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-11 px-3 py-3 text-center">
                            <input type="checkbox"
                                   class="h-4 w-4 cursor-pointer rounded border-line accent-primary"
                                   :checked="allFilteredSelected"
                                   @change="toggleSelectAll($event.target.checked)"
                                   aria-label="Pilih semua siswa tampil">
                        </th>
                        <th scope="col" class="w-10 px-2 py-3 text-center">#</th>
                        <th scope="col" class="px-3 py-3 text-left">Siswa</th>
                        <th scope="col" class="min-w-[180px] px-3 py-3 text-left">Ruang Ujian</th>
                        <th scope="col" class="min-w-[180px] px-3 py-3 text-left">Sesi Ujian</th>
                        <th scope="col" class="w-24 px-3 py-3 text-center">No. Meja</th>
                        <th scope="col" class="w-32 px-3 py-3 text-center">Status / Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template x-for="(row, idx) in filteredRows" :key="row.id">
                        <tr class="transition hover:bg-surface-muted/60"
                            :class="selectedStudents.includes(String(row.id)) ? 'bg-primary/5' : ''">
                            <td class="px-3 py-2.5 text-center">
                                <input type="checkbox" :value="String(row.id)" x-model="selectedStudents"
                                       class="h-4 w-4 cursor-pointer rounded border-line accent-primary"
                                       :aria-label="'Pilih ' + row.name">
                            </td>
                            <td class="px-2 py-2.5 text-center font-mono text-ink-muted" x-text="idx + 1"></td>
                            <td class="px-3 py-2.5">
                                <div class="font-bold text-ink-strong" x-text="row.name"></div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[0.7rem] text-ink-muted">
                                    <span class="font-mono font-semibold text-primary" x-text="row.participant_number || '—'"></span>
                                    <span>&bull;</span>
                                    <span class="font-mono">NIS: <span x-text="row.nis || '—'"></span></span>
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <select x-model="row.exam_room_id"
                                        @change="onRowChange(row)"
                                        :disabled="row.saving"
                                        :aria-label="'Ruang ujian untuk ' + row.name"
                                        class="w-full rounded-lg border bg-surface px-2.5 py-1.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                                        :class="row.exam_room_id ? 'border-line' : 'border-amber-300'">
                                    <option value="">— Pilih Ruang —</option>
                                    @foreach ($rooms as $r)
                                        <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->code }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-2.5">
                                <select x-model="row.exam_session_id"
                                        @change="onRowChange(row)"
                                        :disabled="row.saving"
                                        :aria-label="'Sesi ujian untuk ' + row.name"
                                        class="w-full rounded-lg border bg-surface px-2.5 py-1.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                                        :class="row.exam_session_id ? 'border-line' : 'border-amber-300'">
                                    <option value="">— Pilih Sesi —</option>
                                    @foreach ($sessions as $s)
                                        <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <input type="text"
                                       x-model="row.seat_number"
                                       @change="onSeatChange(row)"
                                       maxlength="20"
                                       placeholder="01"
                                       :disabled="row.saving"
                                       :aria-label="'Nomor meja untuk ' + row.name"
                                       class="w-20 rounded-lg border border-line bg-surface px-2 py-1.5 text-center font-mono text-xs font-bold text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                            </td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <template x-if="row.saving">
                                        <span class="inline-flex items-center gap-1 text-[0.7rem] font-semibold text-primary">
                                            <i class="ri ri-refresh-line animate-spin" aria-hidden="true"></i> Simpan…
                                        </span>
                                    </template>
                                    <template x-if="!row.saving && row.statusType === 'saved'">
                                        <span class="inline-flex items-center gap-1 text-[0.7rem] font-semibold text-emerald-600">
                                            <i class="ri ri-checkbox-circle-fill" aria-hidden="true"></i> Tersimpan
                                        </span>
                                    </template>
                                    <template x-if="!row.saving && row.statusType === 'pending'">
                                        <span class="inline-flex items-center gap-1 text-[0.7rem] font-semibold text-amber-600" x-text="row.statusMsg"></span>
                                    </template>
                                    <template x-if="!row.saving && row.statusType === 'error'">
                                        <span class="inline-flex items-center gap-1 text-[0.7rem] font-semibold text-red-600" x-text="row.statusMsg"></span>
                                    </template>
                                    <template x-if="!row.saving && !row.statusType && row.exam_room_id && row.exam_session_id">
                                        <span class="inline-flex items-center gap-1 text-[0.7rem] font-medium text-ink-muted">
                                            <i class="ri ri-check-line text-emerald-600" aria-hidden="true"></i> Teratur
                                        </span>
                                    </template>
                                    <template x-if="!row.saving && !row.statusType && !row.exam_room_id && !row.exam_session_id">
                                        <span class="text-[0.7rem] italic text-ink-muted opacity-70">Belum</span>
                                    </template>

                                    <button type="button"
                                            x-show="row.exam_room_id || row.exam_session_id || row.seat_number"
                                            @click="clearRow(row)"
                                            :disabled="row.saving"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]"
                                            title="Kosongkan alokasi siswa ini">
                                        <i class="ri ri-close-line" aria-hidden="true"></i>
                                        <span class="sr-only">Kosongkan alokasi</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <tr x-show="filteredRows.length === 0" x-cloak>
                        <td colspan="7" class="px-4 py-10 text-center">
                            <x-admin::empty-state icon="ri-group-line" message="Tidak ada siswa yang sesuai filter." />
                        </td>
                    </tr>
                </tbody>
            </table>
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
            <div class="flex items-center justify-between border-b border-line bg-surface-muted px-5 py-3">
                <h3 class="flex items-center gap-2 text-sm font-bold text-ink-strong" id="judulAutoAlokasi">
                    <i class="ri ri-magic-line text-primary" aria-hidden="true"></i> Otomatisasi Alokasi 1 Rombel
                </h3>
                <button type="button" @click="autoModalOpen = false"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong focus:outline-none"
                        aria-label="Tutup">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
                </button>
            </div>
            <form action="{{ route('cbt.admin.exam.sesi_siswa.auto') }}" method="POST">
                @csrf
                <input type="hidden" name="classroom_id" value="{{ $selectedClassId }}">
                <div class="grid grid-cols-12 gap-4 p-5">
                    <div class="col-span-12">
                        <label for="exam_room_id" class="mb-1 block text-xs font-semibold text-ink-muted">Ruang Ujian Target <span class="text-red-500">*</span></label>
                        <select id="exam_room_id" name="exam_room_id" required
                                class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                            <option value="" disabled selected>— Pilih Ruang —</option>
                            @foreach ($rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->name }} (Kapasitas: {{ $r->capacity }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12">
                        <label for="exam_session_id" class="mb-1 block text-xs font-semibold text-ink-muted">Sesi Ujian Target <span class="text-red-500">*</span></label>
                        <select id="exam_session_id" name="exam_session_id" required
                                class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                            <option value="" disabled selected>— Pilih Sesi —</option>
                            @foreach ($sessions as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time, 0, 5) }} – {{ substr($s->end_time, 0, 5) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12">
                        <div class="flex items-start gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                            <i class="ri ri-information-fill mt-0.5 shrink-0" aria-hidden="true"></i>
                            <span>Seluruh siswa di rombel ini akan dialokasikan dengan nomor meja urut otomatis.</span>
                        </div>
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
            <div class="flex items-center justify-between border-b border-line bg-surface-muted px-5 py-3">
                <h3 class="flex items-center gap-2 text-sm font-bold text-ink-strong" id="judulTetapkanSiswa">
                    <i class="ri ri-login-box-line text-primary" aria-hidden="true"></i>
                    Tetapkan <span x-text="selectedStudents.length"></span> Siswa Terpilih
                </h3>
                <button type="button" @click="manualModalOpen = false"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong focus:outline-none"
                        aria-label="Tutup">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
                </button>
            </div>
            <form action="{{ route('cbt.admin.exam.sesi_siswa.store') }}" method="POST">
                @csrf
                <template x-for="id in selectedStudents" :key="id">
                    <input type="hidden" name="student_ids[]" :value="id">
                </template>
                <div class="grid grid-cols-12 gap-4 p-5">
                    <div class="col-span-12">
                        <label for="exam_room_id-2" class="mb-1 block text-xs font-semibold text-ink-muted">Ruang Ujian <span class="text-red-500">*</span></label>
                        <select id="exam_room_id-2" name="exam_room_id" required
                                class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                            <option value="" disabled selected>— Pilih Ruang —</option>
                            @foreach ($rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12">
                        <label for="exam_session_id-2" class="mb-1 block text-xs font-semibold text-ink-muted">Sesi Ujian <span class="text-red-500">*</span></label>
                        <select id="exam_session_id-2" name="exam_session_id" required
                                class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                            <option value="" disabled selected>— Pilih Sesi —</option>
                            @foreach ($sessions as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12">
                        <label for="seat_start" class="mb-1 block text-xs font-semibold text-ink-muted">Mulai Nomor Meja</label>
                        <input type="number" id="seat_start" name="seat_start" value="1" min="1" max="999"
                               class="w-full rounded-lg border border-line bg-surface px-3 py-2 font-mono text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        <p class="mt-1 text-[0.7rem] text-ink-muted">Nomor meja akan diisi berurutan mulai dari angka ini.</p>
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
        selectedStudents: [],
        autoModalOpen: false,
        manualModalOpen: false,

        get filteredRows() {
            const q = this.search.trim().toLowerCase();
            return this.rows.filter(r => {
                const matchSearch = !q
                    || r.name.toLowerCase().includes(q)
                    || (r.nis && r.nis.toLowerCase().includes(q))
                    || (r.participant_number && r.participant_number.toLowerCase().includes(q));
                const matchRoom = !this.filterRoom
                    || (this.filterRoom === 'unassigned' ? (!r.exam_room_id || !r.exam_session_id) : r.exam_room_id === this.filterRoom);
                return matchSearch && matchRoom;
            });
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
