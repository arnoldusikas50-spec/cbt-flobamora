@extends('layouts.cbt_admin')
@section('title', 'Generator Nomor Peserta')
@section('page-title', 'Generator Nomor Peserta Ujian')
@section('page-icon', 'ri-article-line')
@section('page-subtitle', 'Penomoran peserta resmi berbasis template otomatis per rombel')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="ri ri-hashtag"
    @click="window.dispatchEvent(new CustomEvent('nomor-open-generate'))">
    Generate Massal
</x-admin::button>
@endsection

@section('content')
@php
    $inp = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs font-medium text-ink-strong placeholder:text-ink-muted/70 shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';
    $totalRows = method_exists($students, 'total') ? $students->total() : $students->count();
@endphp
<div x-data="{
    generateModalOpen: false,
    editModalOpen: false,
    updateUrlTemplate: @js(route('cbt.admin.exam.nomor_peserta.update', '__ID__')),
    currentStudent: { id: null, name: '', participant_number: '' },
    gen: { scope: 'semua', prefix: '{{ date('y') }}-01-0045', start_number: 1, digit_length: 3 },
    get previewNomor() {
        const p = (this.gen.prefix || '24-01-0045').trim();
        const s = Math.max(1, parseInt(this.gen.start_number, 10) || 1);
        const d = Math.min(6, Math.max(2, parseInt(this.gen.digit_length, 10) || 3));
        const fmt = (n) => `${p}-${String(n).padStart(d, '0')}`;
        return `${fmt(s)}, ${fmt(s + 1)}, ${fmt(s + 2)}`;
    },
    openEdit(dataset) {
        this.currentStudent = {
            id: dataset.id,
            name: dataset.name || '',
            participant_number: dataset.number || '',
        };
        this.editModalOpen = true;
        this.$nextTick(() => this.$refs.editInput?.focus());
    }
}" @nomor-open-generate.window="generateModalOpen = true" class="space-y-4">

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
            <div class="font-bold mb-1 flex items-center gap-1.5">
                <i class="ri ri-error-warning-fill"></i> Gagal memproses nomor peserta:
            </div>
            <ul class="list-disc pl-5 space-y-0.5 mb-0">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ── Ringkasan Kelas ──────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <x-admin::card padding="p-3.5">
            <div class="flex items-center justify-between text-xs text-ink-muted">
                <span>{{ $selectedClassId === 'all' ? 'Total Semua Siswa' : 'Total Siswa Rombel' }}</span>
                <i class="ri ri-group-line text-primary-500"></i>
            </div>
            <div class="mt-1 text-2xl font-bold text-ink-strong">{{ $totalSiswa ?? $totalRows }}</div>
        </x-admin::card>
        <x-admin::card padding="p-3.5">
            <div class="flex items-center justify-between text-xs text-ink-muted">
                <span>Sudah Punya Nomor</span>
                <i class="ri ri-checkbox-circle-line text-emerald-500"></i>
            </div>
            <div class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $sudahAda ?? 0 }}</div>
        </x-admin::card>
        <x-admin::card padding="p-3.5">
            <div class="flex items-center justify-between text-xs text-ink-muted">
                <span>Belum Punya Nomor</span>
                <i class="ri ri-error-warning-line text-rose-500"></i>
            </div>
            <div class="mt-1 text-2xl font-bold text-rose-600 dark:text-rose-400">{{ $belumAda ?? 0 }}</div>
        </x-admin::card>
    </div>

    {{-- ── Filter Toolbar ───────────────────────────────────────────────────── --}}
    <x-admin::card padding="p-4">
        <form method="GET" action="{{ route('cbt.admin.exam.nomor_peserta.index') }}"
              class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 items-end">
            <div class="lg:col-span-3">
                <label for="classroom_id" class="{{ $lbl }}">Pilih Kelas / Rombel</label>
                <select id="classroom_id" name="classroom_id" onchange="this.form.submit()" class="{{ $inp }}">
                    <option value="all" {{ $selectedClassId === 'all' ? 'selected' : '' }}>Semua Kelas</option>
                    @foreach ($classrooms as $c)
                        <option value="{{ $c->id }}" {{ (string) $selectedClassId === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-4">
                <label for="filter_q" class="{{ $lbl }}">Cari Siswa / Nomor</label>
                <div class="relative">
                    <i class="ri ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted"></i>
                    <input type="search" id="filter_q" name="q" value="{{ $search ?? '' }}"
                           placeholder="Nama, NIS, atau nomor peserta..."
                           class="{{ $inp }} pl-8">
                </div>
            </div>
            <div class="lg:col-span-3">
                <label for="filter_status" class="{{ $lbl }}">Status Nomor</label>
                <select id="filter_status" name="status" onchange="this.form.submit()" class="{{ $inp }}">
                    <option value="">Semua Status</option>
                    <option value="tersedia" @selected(($status ?? '') === 'tersedia')>Sudah Tersedia</option>
                    <option value="kosong" @selected(($status ?? '') === 'kosong')>Masih Kosong</option>
                </select>
            </div>
            <div class="lg:col-span-2 flex items-center gap-1.5">
                <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-search-line" class="flex-1">Cari</x-admin::button>
                @if(($search ?? '') !== '' || ($status ?? '') !== '')
                    <x-admin::button variant="secondary" size="sm" href="{{ route('cbt.admin.exam.nomor_peserta.index', ['classroom_id' => $selectedClassId]) }}" icon="ri ri-close-line" title="Reset filter">
                        <span class="sr-only">Reset</span>
                    </x-admin::button>
                @endif
            </div>
        </form>
    </x-admin::card>

    {{-- ── Daftar Nomor Peserta ─────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Nomor Peserta" icon="ri ri-article-line" padding="p-0">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $totalRows }} siswa</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="w-[24%] px-4 py-2.5 text-left">Nama Siswa</th>
                        <th scope="col" class="w-[13%] px-3 py-2.5 text-left">NIS</th>
                        <th scope="col" class="w-[13%] px-3 py-2.5 text-left">NISN</th>
                        <th scope="col" class="w-[22%] px-3 py-2.5 text-left">Nomor Peserta Ujian</th>
                        <th scope="col" class="w-[13%] px-3 py-2.5 text-center">Status</th>
                        <th scope="col" class="w-[15%] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($students as $st)
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 font-bold text-ink-strong">{{ $st->name }}</td>
                            <td class="px-3 py-2.5 font-mono text-ink-muted">{{ $st->nis }}</td>
                            <td class="px-3 py-2.5 font-mono text-ink-muted">{{ $st->nisn ?? '—' }}</td>
                            <td class="px-3 py-2.5 font-mono text-sm font-bold text-primary">
                                {{ $st->participant_number ?: '—' }}
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if ($st->participant_number)
                                    <x-admin::badge variant="success"><i class="ri ri-checkbox-circle-fill"></i> Tersedia</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger"><i class="ri ri-close-circle-fill"></i> Kosong</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <button type="button"
                                        data-id="{{ $st->id }}"
                                        data-name="{{ $st->name }}"
                                        data-number="{{ $st->participant_number ?? '' }}"
                                        @click="openEdit($el.dataset)"
                                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-line-strong bg-transparent px-3 py-1.5 text-xs font-semibold text-ink transition hover:bg-surface-muted hover:text-ink-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40">
                                    <i class="ri ri-edit-line" aria-hidden="true"></i>
                                    Edit Nomor
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-group-line" message="Tidak ada siswa yang sesuai pada rombel ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($students, 'links') && $students->hasPages())
            <div class="border-t border-line px-4 py-3">{{ $students->links() }}</div>
        @endif
    </x-admin::card>

    {{-- ── Modal Generate Massal ────────────────────────────────────────────── --}}
    <div x-show="generateModalOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="judulGenerateNomor"
         @keydown.escape.window="generateModalOpen = false" @click.self="generateModalOpen = false">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-show="generateModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between border-b border-line bg-surface-muted px-5 py-3">
                <h3 class="text-sm font-bold text-ink-strong flex items-center gap-2" id="judulGenerateNomor">
                    <i class="ri ri-hashtag text-primary" aria-hidden="true"></i> Generate Nomor Peserta Massal
                </h3>
                <button type="button" @click="generateModalOpen = false"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition focus:outline-none"
                        aria-label="Tutup">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
                </button>
            </div>
            <form action="{{ route('cbt.admin.exam.nomor_peserta.generate') }}" method="POST">
                @csrf
                <div class="grid grid-cols-12 gap-3.5 p-5">
                    <div class="col-span-12">
                        <label class="{{ $lbl }}">Target Penomoran</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition"
                                   :class="gen.scope === 'semua' ? 'border-primary-500 bg-primary-50/50 text-primary-700' : 'border-line bg-surface text-ink'">
                                <input type="radio" name="scope" value="semua" x-model="gen.scope" class="accent-primary">
                                <span>Semua Kelas</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition"
                                   :class="gen.scope === 'kelas' ? 'border-primary-500 bg-primary-50/50 text-primary-700' : 'border-line bg-surface text-ink'">
                                <input type="radio" name="scope" value="kelas" x-model="gen.scope" class="accent-primary">
                                <span>Kelas Terpilih Saja</span>
                            </label>
                        </div>
                    </div>
                    <div class="col-span-12" x-show="gen.scope === 'kelas'" x-cloak>
                        <label for="gen_classroom_id" class="{{ $lbl }}">Pilih Kelas Target <span class="text-red-500">*</span></label>
                        <select id="gen_classroom_id" name="classroom_id" :disabled="gen.scope !== 'kelas'" class="{{ $inp }}">
                            <option value="" disabled {{ $classrooms->isEmpty() ? 'selected' : '' }}>— Pilih Kelas —</option>
                            @foreach ($classrooms as $c)
                                <option value="{{ $c->id }}" {{ (string) ($selectedClassId !== 'all' ? $selectedClassId : $classrooms->first()?->id) === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12">
                        <label for="gen_prefix" class="{{ $lbl }}">Prefix / Awalan Nomor <span class="text-red-500">*</span></label>
                        <input type="text" id="gen_prefix" name="prefix" x-model="gen.prefix" required maxlength="20"
                               class="{{ $inp }} font-mono font-bold" placeholder="Contoh: 24-01-0045">
                        <div class="mt-1 text-[0.72rem] text-ink-muted">Format umum: {tahun}-{jenjang}-{kode_sekolah}</div>
                    </div>
                    <div class="col-span-12 sm:col-span-6">
                        <label for="gen_start" class="{{ $lbl }}">Mulai Dari Nomor <span class="text-red-500">*</span></label>
                        <input type="number" id="gen_start" name="start_number" x-model="gen.start_number" required min="1"
                               class="{{ $inp }} font-mono">
                    </div>
                    <div class="col-span-12 sm:col-span-6">
                        <label for="gen_digit" class="{{ $lbl }}">Panjang Digit Urut <span class="text-red-500">*</span></label>
                        <input type="number" id="gen_digit" name="digit_length" x-model="gen.digit_length" required min="2" max="6"
                               class="{{ $inp }} font-mono">
                    </div>
                    <div class="col-span-12">
                        <div class="rounded-lg border border-sky-200 bg-sky-50/60 px-3 py-2 text-xs text-sky-900 dark:border-sky-900/40 dark:bg-sky-950/30 dark:text-sky-200">
                            <span class="font-semibold">Preview hasil:</span>
                            <span class="ml-1 font-mono font-bold" x-text="previewNomor"></span>
                        </div>
                    </div>
                    <div class="col-span-12">
                        <label for="overwrite_check" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-muted">
                            <input type="checkbox" name="overwrite" value="1" id="overwrite_check"
                                   class="h-4 w-4 cursor-pointer rounded border-line accent-primary">
                            Timpa nomor peserta yang sudah ada
                        </label>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="generateModalOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" icon="ri ri-flashlight-fill">Generate Sekarang</x-admin::button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Modal Edit Manual ────────────────────────────────────────────────── --}}
    <div x-show="editModalOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="judulEditNomor"
         @keydown.escape.window="editModalOpen = false" @click.self="editModalOpen = false">
        <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-show="editModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between border-b border-line bg-surface-muted px-5 py-3">
                <h3 class="text-sm font-bold text-ink-strong flex items-center gap-2" id="judulEditNomor">
                    <i class="ri ri-edit-line text-primary" aria-hidden="true"></i> Edit Nomor Peserta
                </h3>
                <button type="button" @click="editModalOpen = false"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition focus:outline-none"
                        aria-label="Tutup">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="updateUrlTemplate.replace('__ID__', currentStudent.id)" method="POST">
                @csrf @method('PUT')
                <div class="grid grid-cols-12 gap-3.5 p-5">
                    <div class="col-span-12">
                        <p class="mb-0.5 text-xs text-ink-muted">Nama Siswa:</p>
                        <p class="mb-0 text-sm font-bold text-ink-strong" x-text="currentStudent.name"></p>
                    </div>
                    <div class="col-span-12">
                        <label for="edit_participant_number" class="{{ $lbl }}">Nomor Peserta Ujian <span class="text-red-500">*</span></label>
                        <input type="text" id="edit_participant_number" name="participant_number"
                               x-ref="editInput"
                               x-model="currentStudent.participant_number" required maxlength="50"
                               class="{{ $inp }} font-mono font-bold" placeholder="Masukkan nomor peserta">
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="editModalOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" icon="ri ri-save-line">Simpan</x-admin::button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
