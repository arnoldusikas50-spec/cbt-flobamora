@extends('layouts.cbt_admin')
@section('title', 'Generator Nomor Peserta')
@section('page-title', 'Generator Nomor Peserta Ujian')
@section('page-icon', 'bi-card-heading')
@section('page-subtitle', 'Penomoran peserta resmi berbasis template otomatis per rombel')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="bi bi-hash"
    @click="window.dispatchEvent(new CustomEvent('nomor-open-generate'))">
    Generate Massal
</x-admin::button>
@endsection

@section('content')
<div x-data="{
    generateModalOpen: false,
    editModalOpen: false,
    currentStudent: { id: null, name: '', participant_number: '' }
}" @nomor-open-generate.window="generateModalOpen = true">

    {{-- ── Toolbar ──────────────────────────────────────────────────────────── --}}
    <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <form method="GET" action="{{ route('cbt.admin.exam.nomor_peserta.index') }}" class="flex items-center gap-2">
            <label for="classroom_id" class="mb-0 block text-xs font-semibold whitespace-nowrap text-ink-muted">Pilih Kelas:</label>
            <select id="classroom_id" name="classroom_id" @change="$el.form.submit()"
                    class="w-[180px] rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                @foreach ($classrooms as $c)
                    <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- ── Daftar Nomor Peserta ─────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Nomor Peserta" icon="bi bi-card-heading" padding="p-0" class="mb-5">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $students->count() }} siswa</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="w-[22%] px-4 py-2.5 text-left">Nama Siswa</th>
                        <th scope="col" class="w-[13%] px-3 py-2.5 text-left">NIS</th>
                        <th scope="col" class="w-[13%] px-3 py-2.5 text-left">NISN</th>
                        <th scope="col" class="w-[20%] px-3 py-2.5 text-left">Nomor Peserta Ujian</th>
                        <th scope="col" class="w-[14%] px-3 py-2.5 text-center">Status</th>
                        <th scope="col" class="w-[18%] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($students as $st)
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 font-bold text-ink-strong">{{ $st->name }}</td>
                            <td class="px-3 py-2.5 font-mono text-ink-muted">{{ $st->nis }}</td>
                            <td class="px-3 py-2.5 font-mono text-ink-muted">{{ $st->nisn ?? '—' }}</td>
                            <td class="px-3 py-2.5 font-mono text-sm font-bold text-primary">
                                {{ $st->participant_number ?? '—' }}
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if ($st->participant_number)
                                    <x-admin::badge variant="success"><i class="bi bi-check-circle-fill"></i> Tersedia</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger"><i class="bi bi-x-circle-fill"></i> Kosong</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <x-admin::button type="button" variant="outline" size="sm" icon="bi bi-pencil"
                                    @click="currentStudent = { id: {{ $st->id }}, name: @js($st->name), participant_number: @js($st->participant_number ?? '') }; editModalOpen = true">
                                    Edit Nomor
                                </x-admin::button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="bi-people" message="Tidak ada siswa di rombel ini." />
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
                    <i class="bi bi-hash text-primary" aria-hidden="true"></i> Generate Nomor Peserta Massal
                </h3>
                <button type="button" @click="generateModalOpen = false"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition focus:outline-none"
                        aria-label="Tutup">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <form action="{{ route('cbt.admin.exam.nomor_peserta.generate') }}" method="POST">
                @csrf
                <input type="hidden" name="classroom_id" value="{{ $selectedClassId }}">
                <div class="grid grid-cols-12 gap-4 p-5">
                    <div class="col-span-12">
                        <label for="prefix" class="mb-1 block text-xs font-semibold text-ink-muted">Prefix / Awalan Nomor <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="prefix" name="prefix" required value="24-01-0045" class="font-mono font-bold" placeholder="Contoh: 24-01-0045" />
                        <div class="mt-1 text-[0.72rem] text-ink-muted">Format: {tahun}-{jenjang}-{kode_sekolah}</div>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="start_number" class="mb-1 block text-xs font-semibold text-ink-muted">Mulai Dari Nomor <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="start_number" type="number" name="start_number" required value="1" min="1" />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="digit_length" class="mb-1 block text-xs font-semibold text-ink-muted">Panjang Digit Urut <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="digit_length" type="number" name="digit_length" required value="3" min="2" max="5" />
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
                    <x-admin::button type="submit" variant="primary" icon="bi bi-lightning-fill">Generate Sekarang</x-admin::button>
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
                    <i class="bi bi-pencil text-primary" aria-hidden="true"></i> Edit Nomor Peserta
                </h3>
                <button type="button" @click="editModalOpen = false"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition focus:outline-none"
                        aria-label="Tutup">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="'/cbt/admin/exam/nomor-peserta/' + currentStudent.id" method="POST">
                @csrf @method('PUT')
                <div class="grid grid-cols-12 gap-4 p-5">
                    <div class="col-span-12">
                        <p class="mb-1 text-xs text-ink-muted">Nama Siswa:</p>
                        <p class="mb-0 font-bold text-ink-strong" x-text="currentStudent.name"></p>
                    </div>
                    <div class="col-span-12">
                        <label for="participant_number" class="mb-1 block text-xs font-semibold text-ink-muted">Nomor Peserta Ujian <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="participant_number" name="participant_number" x-model="currentStudent.participant_number" required class="font-mono font-bold" />
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="editModalOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" icon="bi bi-save">Simpan</x-admin::button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
