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
    $inp = 'h-[34px] w-full rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong placeholder:text-ink-muted/70 shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';
    $totalRows = method_exists($students, 'total') ? $students->total() : $students->count();
    $adaFilter = ($search ?? '') !== '' || ($status ?? '') !== '';
    $judulTotal = $selectedClassId === 'all' ? 'Total Semua Siswa' : 'Total Siswa Rombel';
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
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 dark:border-rose-900/40 dark:bg-rose-950/30 dark:text-rose-300">
            <div class="mb-1 flex items-center gap-1.5 font-bold">
                <i class="ri ri-error-warning-fill" aria-hidden="true"></i> Gagal memproses nomor peserta:
            </div>
            <ul class="mb-0 list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ── Ringkasan Kelas ──────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <x-admin::stat-card
            :label="$judulTotal"
            :value="$totalSiswa ?? $totalRows"
            icon="ri-group-fill"
            tone="var(--ynex-primary, #0b5fef)"
            soft="color-mix(in srgb, var(--ynex-primary, #0b5fef) 12%, transparent)"
            compact
        />
        <x-admin::stat-card
            label="Sudah Punya Nomor"
            :value="$sudahAda ?? 0"
            icon="ri-checkbox-circle-fill"
            tone="var(--ynex-success, #26bf94)"
            soft="color-mix(in srgb, var(--ynex-success, #26bf94) 12%, transparent)"
            compact
        />
        <x-admin::stat-card
            label="Belum Punya Nomor"
            :value="$belumAda ?? 0"
            icon="ri-error-warning-fill"
            tone="var(--ynex-danger, #dc2626)"
            soft="color-mix(in srgb, var(--ynex-danger, #dc2626) 12%, transparent)"
            compact
        />
    </div>

    {{-- ── Filter Toolbar ───────────────────────────────────────────────────── --}}
    <x-admin::card padding="p-3">
        <form method="GET" action="{{ route('cbt.admin.exam.nomor_peserta.index') }}"
              class="flex flex-wrap items-end gap-2">
            <div class="w-full sm:w-52">
                <label for="classroom_id" class="{{ $lbl }}">Kelas / Rombel</label>
                <select id="classroom_id" name="classroom_id" onchange="this.form.submit()"
                        aria-label="Filter kelas / rombel" class="{{ $inp }} cursor-pointer">
                    <option value="all" {{ $selectedClassId === 'all' ? 'selected' : '' }}>Semua Kelas</option>
                    @foreach ($classrooms as $c)
                        <option value="{{ $c->id }}" {{ (string) $selectedClassId === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full sm:w-44">
                <label for="filter_status" class="{{ $lbl }}">Status Nomor</label>
                <select id="filter_status" name="status" onchange="this.form.submit()"
                        aria-label="Filter status nomor" class="{{ $inp }} cursor-pointer">
                    <option value="">Semua Status</option>
                    <option value="tersedia" @selected(($status ?? '') === 'tersedia')>Sudah Tersedia</option>
                    <option value="kosong" @selected(($status ?? '') === 'kosong')>Masih Kosong</option>
                </select>
            </div>
            <div class="w-full sm:min-w-[220px] sm:flex-1">
                <label for="filter_q" class="{{ $lbl }}">Cari Siswa / Nomor</label>
                <div class="relative">
                    <i class="ri ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                    <input type="search" id="filter_q" name="q" value="{{ $search ?? '' }}"
                           aria-label="Cari nama, NIS, NISN, atau nomor peserta"
                           placeholder="Nama, NIS, NISN, atau nomor peserta..."
                           class="{{ $inp }} pl-8">
                </div>
            </div>
            <div class="flex w-full items-center gap-2 sm:w-auto">
                <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-search-line" class="h-[34px] flex-1 sm:flex-none">Cari</x-admin::button>
                @if ($adaFilter)
                    <x-admin::button variant="secondary" size="sm"
                        href="{{ route('cbt.admin.exam.nomor_peserta.index', ['classroom_id' => $selectedClassId]) }}"
                        icon="ri ri-close-line" class="h-[34px]" title="Reset filter" aria-label="Reset filter">
                        <span class="sr-only">Reset</span>
                    </x-admin::button>
                @endif
            </div>
        </form>
    </x-admin::card>

    {{-- ── Daftar Nomor Peserta ─────────────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface px-4 py-3">
            <div class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-article-line text-sm text-primary-500" aria-hidden="true"></i>
                Daftar Nomor Peserta
                <x-admin::badge variant="secondary">{{ $totalRows }} siswa</x-admin::badge>
            </div>
            <div class="text-xs text-ink-muted">
                @if ($totalRows === 0)
                    Tidak ada entri
                @else
                    Menampilkan <strong class="text-ink-strong">{{ $students->firstItem() }}–{{ $students->lastItem() }}</strong>
                    dari <strong class="text-ink-strong">{{ $totalRows }}</strong> siswa
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead>
                    <tr class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold uppercase tracking-wider text-ink-muted">
                        <th scope="col" class="w-12 px-4 py-2.5 text-left">No.</th>
                        <th scope="col" class="min-w-[180px] px-3 py-2.5 text-left">Siswa</th>
                        <th scope="col" class="w-[11%] px-3 py-2.5 text-left">NIS</th>
                        <th scope="col" class="w-[11%] px-3 py-2.5 text-left">NISN</th>
                        <th scope="col" class="w-[20%] px-3 py-2.5 text-left">Nomor Peserta Ujian</th>
                        <th scope="col" class="w-[11%] px-3 py-2.5 text-center">Status</th>
                        <th scope="col" class="w-[76px] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($students as $idx => $st)
                        @php
                            $nomor = $students->firstItem() + $idx;
                            $inisial = strtoupper(substr((string) $st->name, 0, 1)) ?: '?';
                        @endphp
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 align-middle">
                                <span class="font-mono text-xs text-ink-muted">#{{ str_pad((string) $nomor, 2, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td class="px-3 py-2.5 align-middle">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-600 text-xs font-bold text-white">{{ $inisial }}</span>
                                    <div class="min-w-0">
                                        <div class="truncate text-sm font-semibold text-ink-strong">{{ $st->name }}</div>
                                        @if ($selectedClassId === 'all' && $st->classroom)
                                            <x-admin::badge variant="info" class="mt-0.5">{{ $st->classroom->name }}</x-admin::badge>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 align-middle font-mono text-ink-muted">{{ $st->nis ?: '—' }}</td>
                            <td class="px-3 py-2.5 align-middle font-mono text-ink-muted">{{ $st->nisn ?: '—' }}</td>
                            <td class="px-3 py-2.5 align-middle">
                                @if ($st->participant_number)
                                    <code class="font-mono text-sm font-bold text-primary">{{ $st->participant_number }}</code>
                                @else
                                    <span class="text-ink-muted">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if ($st->participant_number)
                                    <x-admin::badge variant="success"><i class="ri ri-checkbox-circle-fill" aria-hidden="true"></i> Tersedia</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger"><i class="ri ri-close-circle-fill" aria-hidden="true"></i> Kosong</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <button type="button"
                                        data-id="{{ $st->id }}"
                                        data-name="{{ $st->name }}"
                                        data-number="{{ $st->participant_number ?? '' }}"
                                        @click="openEdit($el.dataset)"
                                        title="Edit nomor peserta"
                                        aria-label="Edit nomor peserta {{ $st->name }}"
                                        class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border text-[0.82rem] no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6d28d9]/40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]">
                                    <i class="ri ri-edit-line" aria-hidden="true"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-group-line"
                                    title="Tidak Ada Siswa"
                                    text="Tidak ada siswa yang sesuai dengan filter pada rombel ini."
                                    size="sm" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($students, 'links'))
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface-muted px-4 py-3">
                <div class="text-xs font-semibold text-ink-muted">
                    @if ($totalRows === 0)
                        Tidak ada entri
                    @else
                        Halaman <strong class="text-ink-strong">{{ $students->currentPage() }}</strong>
                        dari <strong class="text-ink-strong">{{ $students->lastPage() }}</strong>
                        &nbsp;&bull;&nbsp; <strong class="text-ink-strong">{{ $totalRows }}</strong> total entri
                    @endif
                </div>
                <div>
                    {{ $students->links() }}
                </div>
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Generate Massal ────────────────────────────────────────────── --}}
    <x-admin::modal id="generateNomorModal" title="Generate Nomor Peserta Massal"
        subtitle="Nomor urut dibuat otomatis untuk siswa pada target terpilih"
        header-icon="ri ri-hashtag" size="modal-lg" :open="'generateModalOpen'">
        <x-slot:footer>
            <x-admin::button variant="secondary" size="sm" @click="generateModalOpen = false">Batal</x-admin::button>
            <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-flashlight-fill" form="generateNomorForm">Generate Sekarang</x-admin::button>
        </x-slot:footer>
        <form id="generateNomorForm" action="{{ route('cbt.admin.exam.nomor_peserta.generate') }}" method="POST">
            @csrf
            <div class="grid grid-cols-12 gap-3.5">
                <div class="col-span-12">
                    <label class="{{ $lbl }}">Target Penomoran</label>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition"
                               :class="gen.scope === 'semua' ? 'border-primary-500 bg-primary-50/50 text-primary-700 dark:bg-primary-500/10 dark:text-primary-300' : 'border-line bg-surface text-ink'">
                            <input type="radio" name="scope" value="semua" x-model="gen.scope" class="accent-primary">
                            <span>Semua Kelas</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition"
                               :class="gen.scope === 'kelas' ? 'border-primary-500 bg-primary-50/50 text-primary-700 dark:bg-primary-500/10 dark:text-primary-300' : 'border-line bg-surface text-ink'">
                            <input type="radio" name="scope" value="kelas" x-model="gen.scope" class="accent-primary">
                            <span>Kelas Terpilih Saja</span>
                        </label>
                    </div>
                </div>
                <div class="col-span-12" x-show="gen.scope === 'kelas'" x-cloak>
                    <label for="gen_classroom_id" class="{{ $lbl }}">Pilih Kelas Target <span class="text-rose-500">*</span></label>
                    <select id="gen_classroom_id" name="classroom_id" :disabled="gen.scope !== 'kelas'" class="{{ $inp }}">
                        <option value="" disabled {{ $classrooms->isEmpty() ? 'selected' : '' }}>— Pilih Kelas —</option>
                        @foreach ($classrooms as $c)
                            <option value="{{ $c->id }}" {{ (string) ($selectedClassId !== 'all' ? $selectedClassId : $classrooms->first()?->id) === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-12">
                    <label for="gen_prefix" class="{{ $lbl }}">Prefix / Awalan Nomor <span class="text-rose-500">*</span></label>
                    <input type="text" id="gen_prefix" name="prefix" x-model="gen.prefix" required maxlength="20"
                           class="{{ $inp }} font-mono font-bold" placeholder="Contoh: 24-01-0045">
                    <div class="mt-1 text-[0.72rem] text-ink-muted">Format umum: {tahun}-{jenjang}-{kode_sekolah}</div>
                </div>
                <div class="col-span-12 sm:col-span-6">
                    <label for="gen_start" class="{{ $lbl }}">Mulai Dari Nomor <span class="text-rose-500">*</span></label>
                    <input type="number" id="gen_start" name="start_number" x-model="gen.start_number" required min="1"
                           class="{{ $inp }} font-mono">
                </div>
                <div class="col-span-12 sm:col-span-6">
                    <label for="gen_digit" class="{{ $lbl }}">Panjang Digit Urut <span class="text-rose-500">*</span></label>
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
        </form>
    </x-admin::modal>

    {{-- ── Modal Edit Manual ────────────────────────────────────────────────── --}}
    <x-admin::modal id="editNomorModal" title="Edit Nomor Peserta"
        subtitle="Ubah nomor peserta untuk satu siswa"
        header-icon="ri ri-edit-line" size="modal-sm" :open="'editModalOpen'">
        <x-slot:footer>
            <x-admin::button variant="secondary" size="sm" @click="editModalOpen = false">Batal</x-admin::button>
            <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-save-line" form="editNomorForm">Simpan</x-admin::button>
        </x-slot:footer>
        <form id="editNomorForm" :action="updateUrlTemplate.replace('__ID__', currentStudent.id)" method="POST">
            @csrf @method('PUT')
            <div class="grid grid-cols-12 gap-3.5">
                <div class="col-span-12">
                    <p class="mb-0.5 text-xs text-ink-muted">Nama Siswa:</p>
                    <p class="mb-0 text-sm font-bold text-ink-strong" x-text="currentStudent.name"></p>
                </div>
                <div class="col-span-12">
                    <label for="edit_participant_number" class="{{ $lbl }}">Nomor Peserta Ujian <span class="text-rose-500">*</span></label>
                    <input type="text" id="edit_participant_number" name="participant_number"
                           x-ref="editInput"
                           x-model="currentStudent.participant_number" required maxlength="50"
                           class="{{ $inp }} font-mono font-bold" placeholder="Masukkan nomor peserta">
                </div>
            </div>
        </form>
    </x-admin::modal>

</div>
@endsection
